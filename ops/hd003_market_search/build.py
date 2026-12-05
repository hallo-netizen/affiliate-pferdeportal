from pathlib import Path
import zipfile,hashlib,subprocess
src=Path('protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS/HD-003-DESIGN-TEMPLATE-KIT/CURRENT.zip')
hab=Path('protocol/PROJECT_MEMORY/PROJEKTE/EIGENTUMSSCHUTZ/PLUGINS/ISOLIERTE_PLUGINS/HAB-001-DESIGN/CURRENT.zip')
out=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.831.zip')
root='affiliate-portal-template-kit/'
profile=root+'includes/class-hobby-depot-profile-v150709.php'
main=root+'pferde-template-kit.php'
js=root+'assets/hd-market-live-v150831.js'
assert hashlib.sha256(src.read_bytes()).hexdigest()=='a0d4585974b29cee754d79373fe7d86f491e5dfec3861eac4b8d26c7b4e93cc8'
with zipfile.ZipFile(src) as z:
 infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
s=data[profile].decode()
def replace(a,b):
 global s
 assert s.count(a)==1,a
 s=s.replace(a,b)
hook="        add_action('pre_get_posts', [__CLASS__, 'scope_market_search_v150744'], 19);"
replace(hook,hook+"\n        add_action('wp_ajax_hd_market_search_v150831', [__CLASS__, 'market_ajax_v150831']);\n        add_action('wp_ajax_nopriv_hd_market_search_v150831', [__CLASS__, 'market_ajax_v150831']);\n        add_action('wp_enqueue_scripts', [__CLASS__, 'market_live_assets_v150831'], 110);")
replace('    private static function render_market_search_v150743($category_id = 0) {',Path('ops/hd003_market_search/market.php').read_text()+'\n    private static function render_market_search_v150743($category_id = 0) {')
replace('<form class="hd-market-search-v150743" method="get"','<form class="hd-market-search-v150743" data-hd-market-search method="get"')
replace('placeholder="Anzeigen durchsuchen …" autocomplete="off"','placeholder="Anzeigen durchsuchen …" autocomplete="off" aria-controls="hd-market-preview-v150831" aria-expanded="false"')
replace('<button type="submit">Suchen</button></form>', '<button type="submit">Suchen</button><div id="hd-market-preview-v150831" class="hd-market-suggest-v150831" role="region" aria-label="Anzeigen-Suchvorschau" aria-live="polite" hidden></div></form>')
old="""        $marker = isset($_GET['hd_market_search']) ? sanitize_key(wp_unslash((string)$_GET['hd_market_search'])) : '';
        if ($marker !== '1') { return; }
        $query->set('post_type', 'hp_listing');
        $query->set('post_status', 'publish');"""
new="""        if (($_GET['hd_market_search']??null)!=='1' || ($_GET['post_type']??null)!=='hp_listing') return;
        $path=trim((string)wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/');
        $root=trim((string)wp_parse_url(self::hivepress_listings_url_v150742(),PHP_URL_PATH),'/');
        if ($root==='' || $path!==$root) return;
        $q=self::market_search_phrase_v150831($_GET['s']??'');
        $category=absint(is_scalar($_GET['_category']??0)?($_GET['_category']??0):0);
        $args=self::market_search_args_v150831($q,$category,-1);
        foreach (['post_type','post_status','has_password','s'] as $key) $query->set($key,$args[$key]);
        if ($category) $query->set('tax_query',$args['tax_query']);"""
replace(old,new)
data[profile]=s.encode()
m=data[main].decode();assert '1.50.828' in m
data[main]=m.replace('1.50.828','1.50.831').encode()
with zipfile.ZipFile(hab) as z:
 j=z.read('hab-bewahr-design-vorschau/assets/market-live.js').decode()
for a,b in [('data-hbdp-market-search','data-hd-market-search'),('hbdpMarketAjax','hdMarketAjax'),('hbdp_market_search','hd_market_search_v150831'),('.hbdp-market-suggest','.hd-market-suggest-v150831'),('q:q});','q:q,category:(form.querySelector(\'input[name="_category"]\')||{}).value||"0"});'),("if(e.key==='Escape'){close();field.blur();}","if(e.key==='Escape'){clearTimeout(timer);++seq;abort();close();}"),("if(!form.contains(e.target))close();","if(!form.contains(e.target)){clearTimeout(timer);++seq;abort();close();}")]:
 assert a in j,a
 j=j.replace(a,b)
data[js]=j.encode()
with zipfile.ZipFile(out,'w') as z:
 for i in infos:z.writestr(i,data[i.filename])
 z.writestr(js,data[js],compress_type=zipfile.ZIP_DEFLATED)
 z.comment=comment
with zipfile.ZipFile(src) as a,zipfile.ZipFile(out) as b:
 assert b.testzip() is None
 assert set(b.namelist())-set(a.namelist())=={js}
 assert {n for n in a.namelist() if a.read(n)!=b.read(n)}=={profile,main}
 b.extractall('/tmp/hd003_150831')
 for n in b.namelist():
  if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150831/'+n],check=True)
subprocess.run(['node','--check','/tmp/hd003_150831/'+js],check=True)
print('COMPLETE PACKAGE',len(infos)+1,hashlib.sha256(out.read_bytes()).hexdigest())
