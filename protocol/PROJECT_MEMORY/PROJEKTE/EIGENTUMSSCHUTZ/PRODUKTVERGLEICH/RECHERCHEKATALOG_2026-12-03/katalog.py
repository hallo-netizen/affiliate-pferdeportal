"""Reproducible compilation of reviewed topic proposals from the actual Hab inventory.
Does not infer product identities, demand, category assignment or publication permission.
No network. Only one source of topic proposals (gruppen.tsv/offen.tsv).
"""
import collections, hashlib, html, json, pathlib, re, sys
DIR=pathlib.Path(__file__).parent
REPORT=pathlib.Path(sys.argv[1]) if len(sys.argv)>1 else pathlib.Path('/mnt/data/Hab-und-Bewahr-Produktvergleich-Gesamtbericht.json')
BESTAND=pathlib.Path(sys.argv[2]) if len(sys.argv)>2 else pathlib.Path('/mnt/data/pv-live-060/Bestandsauswertung.json')
OUT=pathlib.Path(sys.argv[3]) if len(sys.argv)>3 else DIR

def require(ok,msg):
    if not ok: raise ValueError(msg)

def lines(p):return [l.split('|') for l in p.read_text().splitlines() if l.strip() and not l.startswith('#')]
def norm(x):return ' '.join(x.lower().split())
def compile_catalog(raw, old, proposals, open_items):
    d=json.loads(raw); w=d['workspace']; inv=w['inventory']
    sha=hashlib.sha256(raw).hexdigest(); require(old['source_sha256']==sha,'SOURCE_MISMATCH')
    require(inv['status']=='COMPLETE','INVENTORY_INCOMPLETE')
    entries={(x[0],x[1]):x for x in inv['entries']}; require(len(entries)==len(inv['entries']),'DUPLICATE_INVENTORY')
    sections={s['owner_page_id']:s for s in old['sections']}; require(len(sections)==333,'SECTION_COUNT')
    physical={i for i,s in sections.items() if s['world']!='Versicherungen'}
    require(len(physical)==287,'PHYSICAL_SCOPE')
    base={g['profile']['group']:g for g in w['groups'].values()}
    groups={}; refs=collections.defaultdict(list); seeds=set(); names=set(); terms=set()
    known={t for g in base.values() for s in g['profile']['signals'].values() for t in s['terms']}
    for name,seed,owners,scope in proposals:
        k=norm(name); seed=norm(seed); ids=[int(x) for x in owners.split()]
        require(k not in names and seed not in seeds,'GROUP_DUPLICATE')
        require(ids and len(ids)==len(set(ids)) and set(ids)<=physical,'UNKNOWN_OR_DUPLICATE_OWNER')
        names.add(k); seeds.add(seed); existing=name in base
        if existing:require(seed==base[name]['seed'],'EXISTING_SEED_CHANGED')
        else:
            for term in (seed,seed+' vergleich'):
                require(term not in known and term not in terms,'DUPLICATE_TERM')
                require(len(term)<=80 and len(term.split())<=10,'TERM_LIMIT');terms.add(term)
        gid='g_'+hashlib.sha256(k.encode()).hexdigest()[:24];require(gid not in groups,'ID_DUPLICATE')
        groups[gid]={'name':name,'seed':seed,'scope_note':scope,'state':'EXISTING_PROFILE_REUSED' if existing else 'TOPIC_PROPOSAL_NOT_DEMAND_OR_MODEL_VERIFIED','owner_page_refs':ids,'may_order_automatically':False,'publish_allowed':False}
        for i in ids: refs[i].append(gid)
    require({g['name'] for g in groups.values() if g['state']=='EXISTING_PROFILE_REUSED'}==set(base),'OLD_GROUPS_NOT_PRESERVED')
    unresolved={int(i):reason for i,reason in open_items};require(len(unresolved)==len(open_items),'DUPLICATE_OPEN')
    require(set(unresolved).isdisjoint(refs) and set(unresolved)|set(refs)==physical,'UNACCOUNTED_SECTIONS')
    result=[]
    for i,s in sorted(sections.items()):
        page=entries['page',i];require(all(('category',j) in entries for j in s['category_ids']),'MISSING_CATEGORY')
        state='INSURANCE_OUTSIDE_PHYSICAL_PRODUCT_SCOPE' if i not in physical else 'PRODUCT_TOPIC_PROPOSALS_PARTIAL_SCOPE' if i in refs else 'REVIEW_REQUIRED'
        result.append({'owner_page_id':i,'owner_title':html.unescape(page[3]),'world':s['world'],'state':state,'group_refs':refs.get(i,[]),'review_reason':unresolved.get(i),'source_comparison_categories':s['comparison_hint_ids'],'source_category_ids':s['category_ids']})
    return {'contract':'PV_HAB_RESEARCH_TOPIC_PROPOSALS_V1','source_sha256':sha,'source_exported_utc':d['exported_utc'],'scope':'PHYSICAL_PRODUCT_RESEARCH_PROPOSALS_NOT_FINAL_GROUP_ELIGIBILITY_OR_CATEGORY_ASSIGNMENT','groups':groups,'sections':result,'unmanaged_category_ids':old['unmanaged_category_ids'],'publish_allowed':False}

# First bounded batch, chosen for specific original themes and test breadth, not unmeasured demand rankings.
FIRST=['Bügel-Fahrradschlösser','Profil-Schließzylinder','Fenster-Zusatzsicherungen','Kohlenmonoxidmelder für Wohnräume','Rauchwarnmelder mit Funkvernetzung','USV für Router und Heimnetz','Stromausfallmelder','Sicherheitsfolien für Fensterglas','Elektrische Luftentfeuchter','Eigenständige Wassermelder','Mobile Hochwasserbarrieren','Hagelschutzdecken für Autos']
def import_batch(c,names):
    require(1<=len(names)<=12 and len(names)==len(set(names)),'BATCH_LIMIT')
    by_name={g['name']:g for g in c['groups'].values()}; out=[]
    for name in names:
        g=by_name[name];require(g['state']=='TOPIC_PROPOSAL_NOT_DEMAND_OR_MODEL_VERIFIED','DO_NOT_OVERWRITE_EXISTING')
        # No model names, no manufacturer facts: only research proposals and an exact topic/comparison phrase.
        scope='operator_defined_group';seed=g['seed']
        profile={'portal':'hab_und_bewahr','location':'Germany','language':'German','group':name,'signals':{'topic_context':{'type':'context','scope':scope,'terms':[seed]},'topic_comparison':{'type':'comparison','scope':scope,'terms':[seed+' vergleich']}},'scope_note':g['scope_note']}
        out.append({'seed':seed,'profile':profile})
    return {'contract':'PV_GROUP_IMPORT_V1','groups':out}

def main():
    raw=REPORT.read_bytes(); old=json.loads(BESTAND.read_bytes()); p=lines(DIR/'gruppen.tsv'); o=lines(DIR/'offen.tsv'); c=compile_catalog(raw,old,p,o)
    b=import_batch(c,FIRST);OUT.mkdir(exist_ok=True,parents=True)
    def save(name,data): (OUT/name).write_text(json.dumps(data,ensure_ascii=False,separators=(',',':'))+'\n')
    save('Hab_Produktgruppen_Recherchevorschlaege.json',c);save('Hab_Recherchethemen_Startpaket.json',b)
    new=[g['name'] for g in c['groups'].values() if g['state']!='EXISTING_PROFILE_REUSED']; new=FIRST+[n for n in new if n not in FIRST]
    save('Testpakete.json',[import_batch(c,new[i:i+12]) for i in range(0,len(new),12)])
    print('GROUPS',len(c['groups']),'REUSED',sum(g['state']=='EXISTING_PROFILE_REUSED' for g in c['groups'].values()));print('SECTIONS',dict(collections.Counter(s['state'] for s in c['sections'])))
    print('CROSS_REFERENCES',sum(len(g['owner_page_refs']) for g in c['groups'].values()),'GROUPS_MULTI',sum(len(g['owner_page_refs'])>1 for g in c['groups'].values()))
    print('BATCH_GROUPS',len(b['groups']),'BATCH_BYTES',len((OUT/'Hab_Recherchethemen_Startpaket.json').read_bytes()))
if __name__=='__main__':main()
