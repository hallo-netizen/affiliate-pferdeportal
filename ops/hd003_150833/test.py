from pathlib import Path
import subprocess
t=Path('ops/hd003_150817_source/test.php').read_text().replace('/tmp/hd003_150817/','/tmp/hd003_150833/').replace("['post_bottom_products','post_inline_banner']","['post_inline_banner','post_bottom_products']")
t=t.replace("class WP_Term {public $term_id=9,$taxonomy='category',$name='FAQ Bogenschießen';}","class WP_Term {public $term_id=9,$taxonomy='category',$name='FAQ Bogenschießen',$slug='bogenschiessen-faq',$parent=0,$count=0;}")
t=t.replace("function get_the_category($id){return [new WP_Term];}","function get_the_category($id){return $GLOBALS['editorial_terms']??[new WP_Term];}")
t=t.replace("function get_permalink($id){return 'https://hobby-depot.de/ratgeber-'.$id;}","function get_permalink($id){return $id===903223?'https://hobby-depot.de/anzeigenmarkt/':'https://hobby-depot.de/ratgeber-'.$id;}")
t=t.replace("function get_post_status($id){return $id===4?'draft':'publish';}","function get_post_status($id){return $id===4||($id===903223&&!$GLOBALS['market_open'])?'draft':'publish';}")
t=t.replace("function wp_parse_url($s,$c){return parse_url($s,$c);}","function wp_parse_url($s,$c=-1){return parse_url($s,$c);}")
stubs=r'''
define('OBJECT','OBJECT');
$market_open=true;$market_tax=true;$market_terms=[];$market_queries=0;
function get_page_by_path($s,$out,$type){if(!$GLOBALS['market_open'])return null;$p=new WP_Post(903223);$p->post_type='page';return $p;}
function taxonomy_exists($s){return $s==='hp_listing_category'&&$GLOBALS['market_tax'];}
function get_terms($a){$GLOBALS['market_queries']++;if($a['hide_empty']!==false||$a['parent']!==0)throw new Exception('must not inspect counts');return array_values(array_filter($GLOBALS['market_terms'],fn($v)=>$v->name===$a['name']));}
function get_ancestors(...$a){return [];}
function get_term($id,$tax){return null;}
function is_wp_error($v){return false;}
function sanitize_title($v){return strtolower(str_replace(' ','-',remove_accents($v)));}
function get_term_link($t,$tax=null){return 'https://hobby-depot.de/anzeige-kategorie/'.$t->slug.'/';}
function plugin_dir_url($p){return 'https://hobby-depot.de/wp-content/plugins/affiliate-portal-template-kit/';}
function get_option($k,$d=false){return $d;}
function trailingslashit($p){return rtrim($p,'/').'/';}
'''
t=t.replace("require '/tmp/hd003_150833/",stubs+"\nrequire '/tmp/hd003_150833/affiliate-portal-template-kit/includes/class-hobby-depot-profile-v150709.php';\nrequire '/tmp/hd003_150833/",1)
# Original baseline test relies on legacy 817 layout assumptions. Run only the original assertions
# up to the profile checks, preserving original PHP renderer and native blocks.
pos=t.index("$profile=file_get_contents(")
t=t[:pos]+r'''
$slots=[];$sc=[];$same=[2,3];$search=[];
$editorial_terms=[new WP_Term];
$editorial_terms[0]->name='Einstieg & Parcours';$editorial_terms[0]->slug='3d-bogenschiessen-einstieg-parcours';
$market_terms=[];$market_queries=0;
$cases=[
 ['Wo kann man in Thüringen 3D-Bogenschießen?',true],
 ['Wo kann man in Köln 3D-Bogenschießen?',true],
 ['Ist Bogenschießen auf dem eigenen Grundstück erlaubt?',false],
 ['Ist Bogenschießen im Wald erlaubt?',false],
 ['Wo kann man in Hessen 3D-Bogenschießen?',true],
 ['Wo kann man in Frankfurt 3D-Bogenschießen?',true],
 ['Was ist 3D-Bogenschießen?',false],
 ['Wo kann man im Schwarzwald 3D-Bogenschießen?',true],
 ['Wo findet man einen Bogenparcours in der Nähe?',true],
 ['Wie lernt man Bogenschießen?',true],
 ['Wo kann man in WordPress die Einstellung ändern?',false],
];
foreach($cases as $i=>$c){
 $editorial_terms[0]->name=$i===10?'Technik':(in_array($i,[2,3,6,8])?'FAQ Bogenschießen':'Einstieg & Parcours');
 $titles[1]=$c[0];$before=$market_queries;
 $h=hd003_hab_article_content_v150804($body.$prod.$banner);
 check(substr_count($h,'class="hd-article-sidebar-card-v150804 hd-article-market-v150829"')===($c[1]?1:0),$c[0]);
 if($c[1])check(str_contains($h,'https://hobby-depot.de/anzeigenmarkt/'),'valid root fallback with no listing categories');
 else check($market_queries===$before,'no market query for information only');
 check(str_contains($h,$prod)&&str_contains($h,$banner),'native advertisements unaffected');
}
$titles[1]='Wo findet man einen Bogenschießverein in der Nähe?';
$editorial_terms[0]->name='FAQ Bogenschießen';$editorial_terms[0]->slug='bogenschiessen-faq';
$m=new WP_Term;$m->taxonomy='hp_listing_category';$m->slug='vereine-gruppen';$m->name='Vereine & Gruppen';$m->term_id=100;$m->parent=0;$m->count=0;$market_terms=[$m];
$target=hd003_market_target_v150830($p,$editorial_terms);
check($target['kind']==='category'&&$target['url']==='https://hobby-depot.de/anzeige-kategorie/vereine-gruppen/','empty main category explicitly allowed');
$m->count=0;$titles[1]='Wo kann man in Frankfurt 3D-Bogenschießen?';$editorial_terms[0]->name='Einstieg & Parcours';$editorial_terms[0]->slug='3d-bogenschiessen-einstieg-parcours';$before=$market_queries;
check(hd003_market_target_v150830($p,$editorial_terms)['kind']==='root'&&$market_queries===$before,'real location article without explicit provider type -> root even if club category exists');
$titles[1]='Wo findet man einen Bogenschießverein in der Nähe?';$editorial_terms[0]->name='FAQ Bogenschießen';$editorial_terms[0]->slug='bogenschiessen-faq';
$m->count=22;check(hd003_market_target_v150830($p,$editorial_terms)===$target,'listing count irrelevant');
$m->parent=42;check(hd003_market_target_v150830($p,$editorial_terms)['kind']==='root','child category must not be used');
$m->parent=0;$m2=clone $m;$m2->term_id=101;$market_terms=[$m,$m2];
check(hd003_market_target_v150830($p,$editorial_terms)['kind']==='root','ambiguous exact match -> root');
$market_terms=[];check(hd003_market_target_v150830($p,$editorial_terms)['kind']==='root','empty market -> root');
$course=clone $m;$course->term_id=102;$course->name='Kurse & Workshops';$course->slug='kurse-workshops';$course->count=0;$market_terms=[$m,$course];
$titles[1]='Wo findet man einen Bogenschießkurs?';check(hd003_market_target_v150830($p,$editorial_terms)['url']==='https://hobby-depot.de/anzeige-kategorie/kurse-workshops/','exact native course category');
$titles[1]='Wo findet man Kurse oder Vereine zum Bogenschießen?';check(hd003_market_target_v150830($p,$editorial_terms)['kind']==='root','multiple provider types -> root');
$titles[1]='Was ist ein Bogenschießkurs?';check(hd003_market_target_v150830($p,$editorial_terms)===null,'definition of course not a booking intent');
$titles[1]='Wo findet man einen Bogenschießverein in der Nähe?';$market_terms=[];
$market_tax=false;check(hd003_market_target_v150830($p,$editorial_terms)['kind']==='root','missing market taxonomy -> existing published page');
$market_tax=true;$market_open=false;check(hd003_market_target_v150830($p,$editorial_terms)===null,'unavailable market page -> no link');$market_open=true;
$h=hd003_hab_article_content_v150804($body.$prod.$banner);
check(hd003_hab_article_content_v150804($h)===$h,'repeat renderer does not duplicate notice');
$asset=json_decode(file_get_contents('/tmp/hd003-market-hero.json'),true);
$hero_url='https://hobby-depot.de/wp-content/plugins/affiliate-portal-template-kit/'.$asset['asset'];
check(str_contains($h,'<img src="'.$hero_url.'"'),'original market hero included');
check(preg_match('~<a class="hd-market-link-v150829"[^>]*><img src="[^"]+"~',$h)===1,'image inside the single target link');
check(str_contains(hd003_market_notice_v150830($target),$hero_url),'same original image for explicit provider category');
ob_start();hd003_article_hero_style_v150789();$css=ob_get_clean();
file_put_contents('/tmp/hd003-market-fixture.html','<!doctype html><meta charset="utf-8">'.$css.'<body class="pftk-design-profile-hobby-depot single-post hd-article-hab-preview-v150804"><main id="content" class="site-content">'.$h.'</main></body>');
echo "TOTAL ASSERTIONS ".$n."\n";
'''
Path('/tmp/hd003-market-qa.php').write_text(t)
subprocess.run(['php','/tmp/hd003-market-qa.php'],check=True)
