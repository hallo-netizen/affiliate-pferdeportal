from pathlib import Path
import zipfile,hashlib,subprocess
src=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.831.zip')
out=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.832.zip')
root='affiliate-portal-template-kit/'
profile=root+'includes/class-hobby-depot-profile-v150709.php'
main=root+'pferde-template-kit.php'
assert hashlib.sha256(src.read_bytes()).hexdigest()=='159435cd2cd0e45ef389b781fe5062f1e56d7c6d8b85868f7a0da6698e14747d'
with zipfile.ZipFile(src) as z:
 infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
s=data[profile].decode()
def replace(a,b):
 global s
 assert s.count(a)==1,a
 s=s.replace(a,b)
hook="        add_action('wp_body_open', [__CLASS__, 'render_market_category_top_v150798'], 26);"
replace(hook,hook+"\n        add_action('wp_body_open', [__CLASS__, 'render_market_search_categories_v150832'], 27);")
replace('    public static function market_ajax_v150831() {',Path('ops/hd003_market_categories/market.php').read_text()+'\n    public static function market_ajax_v150831() {')
old="""        $html='';
        if ($rows) {
            $html='<ul class="hd-market-suggest-list">';
            foreach ($rows as $row) $html.='<li><a href="'.esc_url($row['url']).'">'.esc_html($row['title']).'<span aria-hidden="true"> →</span></a></li>';
            $html.='</ul>';
        } else $html='<p>Keine passenden Anzeigen gefunden.</p>';
        wp_send_json_success(['html'=>$html,'count'=>count($rows)]);"""
new="""        $categories=self::market_category_matches_v150832($q,$category,8);
        $html=self::market_match_group_v150832('Kategorien',$categories).self::market_match_group_v150832('Anzeigen',$rows);
        if (!$rows) $html.='<p>Keine passenden Anzeigen gefunden.</p>';
        if (!$categories && !$rows) $html='<p>Keine passenden Anzeigen oder Anzeigenmarktkategorien gefunden.</p>';
        wp_send_json_success(['html'=>$html,'count'=>count($rows),'category_count'=>count($categories)]);"""
replace(old,new)
# Use the same small stylesheet on the marked results route, even if the native root guard excludes search requests.
old="        if (!self::is_hivepress_market_root_v150742() && !self::is_hivepress_market_category_v150798()) return;"
new="""        $marked=($_GET['hd_market_search']??null)==='1' && ($_GET['post_type']??null)==='hp_listing' &&
            trim((string)wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/')===trim((string)wp_parse_url(self::hivepress_listings_url_v150742(),PHP_URL_PATH),'/');
        if (!self::is_hivepress_market_root_v150742() && !self::is_hivepress_market_category_v150798() && !$marked) return;"""
replace(old,new)
data[profile]=s.encode()
m=data[main].decode();assert '1.50.831' in m
data[main]=m.replace('1.50.831','1.50.832').encode()
with zipfile.ZipFile(out,'w') as z:
 for i in infos:z.writestr(i,data[i.filename])
 z.comment=comment
with zipfile.ZipFile(src) as a,zipfile.ZipFile(out) as b:
 assert b.namelist()==a.namelist() and b.testzip() is None
 assert {n for n in a.namelist() if a.read(n)!=b.read(n)}=={profile,main}
 b.extractall('/tmp/hd003_150832')
subprocess.run(['php','-l','/tmp/hd003_150832/'+profile],check=True)
subprocess.run(['php','-l','/tmp/hd003_150832/'+main],check=True)
print('COMPLETE PACKAGE',len(infos),hashlib.sha256(out.read_bytes()).hexdigest())
