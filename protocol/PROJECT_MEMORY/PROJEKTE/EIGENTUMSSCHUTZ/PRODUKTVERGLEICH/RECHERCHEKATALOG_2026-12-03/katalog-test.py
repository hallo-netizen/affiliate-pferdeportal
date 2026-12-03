import copy,json,hashlib,time,collections
import katalog as k
raw=k.REPORT.read_bytes(); old=json.loads(k.BESTAND.read_bytes());p=k.lines(k.DIR/'gruppen.tsv');o=k.lines(k.DIR/'offen.tsv');start=time.perf_counter();count=0

def ck(ok,name):
 global count
 if not ok: raise AssertionError(name)
 count+=1;print(f'PASS {count} {name}')

def reject(f,reason):
 try:f()
 except ValueError as e:ck(str(e)==reason,reason)
 else:raise AssertionError('not rejected '+reason)

c=k.compile_catalog(raw,old,p,o);d=json.loads(raw);w=d['workspace'];states=collections.Counter(s['state'] for s in c['sections'])
ck(len(c['sections'])==333 and states=={'PRODUCT_TOPIC_PROPOSALS_PARTIAL_SCOPE':228,'REVIEW_REQUIRED':59,'INSURANCE_OUTSIDE_PHYSICAL_PRODUCT_SCOPE':46},'all original owners accounted for, proposal is not coverage')
ck(len(c['groups'])==126 and len({g['seed'] for g in c['groups'].values()})==126,'one distinct seed per proposed group')
ck({gid for gid,g in c['groups'].items() if g['state']=='EXISTING_PROFILE_REUSED'}==set(w['groups']),'all four original identifiers and seeds retained')
ck(sum(len(g['owner_page_refs'])>1 for g in c['groups'].values())==104 and sum(len(g['owner_page_refs']) for g in c['groups'].values())==380,'shared group references, not duplicate research tasks')
ck(all(not g['may_order_automatically'] and not g['publish_allowed'] for g in c['groups'].values()) and not c['publish_allowed'],'no paid or publication permission from proposals')
ck(sum(len(s['source_category_ids']) for s in c['sections'])==2128 and len({i for s in c['sections'] for i in s['source_category_ids']})==2128,'all 2128 original category refs preserved once')
ck(c['unmanaged_category_ids']==old['unmanaged_category_ids'] and len(c['unmanaged_category_ids'])==71,'70 uncertain categories and default category remain visible')
ck(c==k.compile_catalog(raw,old,p,o),'deterministic same input')
ck(hashlib.sha256(raw).hexdigest()==c['source_sha256'],'exact source binding')
reject(lambda:k.compile_catalog(raw,old,p+[p[0]],o),'GROUP_DUPLICATE')
bad=copy.deepcopy(p);bad[0][2]='999999';reject(lambda:k.compile_catalog(raw,old,bad,o),'UNKNOWN_OR_DUPLICATE_OWNER')
reject(lambda:k.compile_catalog(raw,old,p,o[:-1]),'UNACCOUNTED_SECTIONS')
reject(lambda:k.compile_catalog(raw+b'\n',old,p,o),'SOURCE_MISMATCH')
bad=copy.deepcopy(p);bad[0][1]='changed';reject(lambda:k.compile_catalog(raw,old,bad,o),'EXISTING_SEED_CHANGED')
bad=copy.deepcopy(p);bad[-1][1]='tapo c425';reject(lambda:k.compile_catalog(raw,old,bad,o),'DUPLICATE_TERM')
b=k.import_batch(c,k.FIRST);ck(len(b['groups'])==12 and all(len(g['profile']['signals'])==2 and all(s['type']!='model' for s in g['profile']['signals'].values()) and 'knowledge' not in g for g in b['groups']),'initial data only: no unverified model names or facts')
reject(lambda:k.import_batch(c,k.FIRST+['Wildschutz-Zäune']),'BATCH_LIMIT')
reject(lambda:k.import_batch(c,['Akku-Außenüberwachungskameras']),'DO_NOT_OVERWRITE_EXISTING')
ck(k.REPORT.read_bytes()==raw and json.loads(k.BESTAND.read_bytes())==old,'originals unchanged')
print(f'TOTAL {count} PASS; local elapsed {round((time.perf_counter()-start)*1000,1)} ms')
