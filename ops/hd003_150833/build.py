from pathlib import Path
import hashlib,zipfile,subprocess
src=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.832.zip')
out=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.833.zip')
assert hashlib.sha256(src.read_bytes()).hexdigest()=='7610550a5e14144864977b5303a416e6f434b6bd053ed458365cc2a801a7787b'
root='affiliate-portal-template-kit/'
article=root+'includes/hobby-depot-article-hero-v150789.php'
main=root+'pferde-template-kit.php'
with zipfile.ZipFile(src) as z:
 infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment

# Find the original market hero in the accepted package, not a new image.
import re,json
profile=root+'includes/class-hobby-depot-profile-v150709.php'
ps=data[profile].decode()
images=[n for n in data if n.lower().endswith(('.webp','.jpg','.jpeg','.png','.avif')) and re.search(r'anzeigenmarkt|(?:^|[/_-])market(?:[/_.-]|$)',n,re.I)]
sources={n:v.decode(errors='replace') for n,v in data.items() if n.endswith(('.php','.css','.json'))}
evidence=[]
for n in images:
 basename=n.rsplit('/',1)[-1]
 for path,source in sources.items():
  for line in source.splitlines():
   if basename in line and re.search(r'anzeigenmarkt|market',line,re.I):
    evidence.append((n,path,line.strip()[:500]))
print('MARKET IMAGE SOURCE EVIDENCE',json.dumps(evidence,ensure_ascii=False))
print('MARKET IMAGE ASSETS',images)
primary=set(n for n,p,l in evidence if re.search(r"""['"](?:anzeigenmarkt|market)['"]\s*=>""",l,re.I))
if not primary:
 primary=set(n for n,p,l in evidence if 'hero' in n.lower() and re.search(r'anzeigenmarkt|market',n.rsplit('/',1)[-1],re.I))
if not primary:
 primary=set(n for n,p,l in evidence if re.fullmatch(r'anzeigenmarkt\.(?:webp|jpg|jpeg|png|avif)',n.rsplit('/',1)[-1],re.I))
assert len(primary)==1,('Original market hero not uniquely established',primary,evidence)
hero=primary.pop()
assert data[hero] and hero.startswith(root+'assets/')
hero_rel=hero[len(root):]
print('ORIGINAL MARKET HERO',hero,hashlib.sha256(data[hero]).hexdigest())
Path('/tmp/hd003-market-hero.json').write_text(json.dumps({'asset':hero_rel,'sha256':hashlib.sha256(data[hero]).hexdigest()}))

s=data[article].decode()
def replace(old,new):
 global s
 assert s.count(old)==1,old
 s=s.replace(old,new)
helper=Path('ops/hd003_150833/market.php').read_text().replace('__ORIGINAL_MARKET_HERO__',hero_rel)
at="function hd003_hab_article_sidebar_v150804($post,$banner='',$products='') {"
replace(at,helper+'\n'+at)
replace('function hd003_article_related_v150817($post) {','function hd003_article_related_v150817($post,$editorial_terms=null) {')
replace('foreach((array)get_the_category($post->ID) as $term) {','foreach((array)($editorial_terms??get_the_category($post->ID)) as $term) {')
replace('    $links=hd003_article_related_v150817($post);', '''    $editorial_terms=(array)get_the_category($post->ID);
    $market_terms=$editorial_terms;
    if(taxonomy_exists('journal_cat')){
        $journal=get_the_terms($post->ID,'journal_cat');
        if(is_array($journal))$market_terms=array_merge($market_terms,$journal);
    }
    $out.=hd003_market_notice_v150830(hd003_market_target_v150830($post,$market_terms));
    $links=hd003_article_related_v150817($post,$editorial_terms);''')
marker="</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);"
css='''body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-market-v150829 p{font-size:14px;line-height:1.45;margin:0 0 9px;color:#243e43}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-market-v150829 a.hd-market-link-v150829{display:block;box-sizing:border-box;width:100%;padding:10px 12px;border:1px solid #00777d;border-radius:4px;text-align:center;color:#166b77!important;overflow-wrap:anywhere}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-market-v150829 a:focus-visible{outline:2px solid #00777d;outline-offset:3px}
'''
css+='''body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-market-v150829 a.hd-market-link-v150829{padding:0 0 10px;overflow:hidden}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-market-link-v150829 img{display:block;width:100%;height:auto;margin:0 0 8px;border:0}
'''
replace(marker,css+marker)
data[article]=s.encode()
h=data[main].decode();assert '1.50.832' in h
data[main]=h.replace('1.50.832','1.50.833').encode()

# Reuse the real provider category owner. Its eight category names and original
# normal market rendering remain authoritative; optional selection only for notice.
profile=root+'includes/class-hobby-depot-profile-v150709.php'
ps=data[profile].decode()
old='    private static function market_top_categories_v150743() {'
assert ps.count(old)==1
ps=ps.replace(old,'''    public static function market_notice_category_v150830($name) {
        $items=self::market_top_categories_v150743((string)$name);
        return count($items)===1?$items[0]:null;
    }

    private static function market_top_categories_v150743($only_name=null) {''')
old="""        foreach ($defs as $name => $asset) {
            $term = get_term_by('name', $name, 'hp_listing_category');
            if (!$term instanceof WP_Term) { continue; }"""
new="""        foreach ($defs as $name => $asset) {
            if ($only_name !== null) {
                if ($only_name !== $name) { continue; }
                $matches = get_terms(['taxonomy'=>'hp_listing_category','name'=>$name,'parent'=>0,'hide_empty'=>false]);
                if (is_wp_error($matches) || !is_array($matches) || count($matches)!==1) { continue; }
                $term = $matches[0];
                if (!$term instanceof WP_Term || $term->taxonomy!=='hp_listing_category'
                    || (int)$term->parent!==0 || html_entity_decode($term->name,ENT_QUOTES|ENT_HTML5,'UTF-8')!==$name) { continue; }
            } else {
                $term = get_term_by('name', $name, 'hp_listing_category');
                if (!$term instanceof WP_Term) { continue; }
            }"""
assert ps.count(old)==1
ps=ps.replace(old,new)
data[profile]=ps.encode()
with zipfile.ZipFile(out,'w') as z:
 for i in infos:z.writestr(i,data[i.filename])
 z.comment=comment
with zipfile.ZipFile(src) as a,zipfile.ZipFile(out) as b:
 assert b.namelist()==a.namelist() and b.testzip() is None
 assert {n for n in a.namelist() if a.read(n)!=b.read(n)}=={article,main,profile}
 assert a.read(hero)==b.read(hero)
 assert a.read(root+'assets/hd-market-live-v150831.js')==b.read(root+'assets/hd-market-live-v150831.js')
 b.extractall('/tmp/hd003_150833')
 for n in b.namelist():
  if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150833/'+n],check=True)
 mapname=root+'assets/hobby-depot-v150750/leaf-category-map-v150750.json'
 if mapname in b.namelist():
  import json
  d=json.loads(b.read(mapname)); print('EXISTING_MAP',len(d), str(d.get('3d-bogenschiessen-einstieg-parcours'))[:1000])
 else: print('EXISTING_MAP_NOT_IN_ARCHIVE')
print('COMPLETE PACKAGE',len(infos),hashlib.sha256(out.read_bytes()).hexdigest())
