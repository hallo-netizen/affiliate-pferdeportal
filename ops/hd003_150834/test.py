from pathlib import Path
import subprocess
t=Path('ops/hd003_150817_source/test.php').read_text().replace('/tmp/hd003_150817/','/tmp/hd003_150834/').replace("['post_bottom_products','post_inline_banner']","['post_inline_banner','post_bottom_products']")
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
t=t.replace("require '/tmp/hd003_150834/",stubs+"\nrequire '/tmp/hd003_150834/affiliate-portal-template-kit/includes/class-hobby-depot-profile-v150709.php';\nrequire '/tmp/hd003_150834/",1)

t=t[:t.index('$html=hd003_hab_article_content_v150804($body.$prod.$banner);')]+r'''
$editorial_terms=[new WP_Term];$editorial_terms[0]->name='Einstieg & Parcours';
$editorial_terms[0]->slug='3d-bogenschiessen-einstieg-parcours';
$titles[1]='Wo kann man in Frankfurt 3D-Bogenschießen?';
function order_check($h,$expected,$label){
 $sidebar=substr($h,strpos($h,'<aside class="hd-article-sidebar-v150804"'));
 $names=['products'=>'hd-article-products-v150817','amazon'=>'hd-article-affiliate-v150816','market'=>'hd-article-market-v150829','related'=>'hd-article-related-v150817'];
 $found=[];foreach($names as $k=>$v){$i=strpos($sidebar,$v);if($i!==false)$found[$k]=$i;}
 asort($found);check(array_keys($found)===$expected,$label);
}
$h=hd003_hab_article_content_v150804($body.$prod.$banner);
order_check($h,['products','amazon','market','related'],'Frankfurt: products Amazon market related');
check(str_contains($h,$prod)&&str_contains($h,$banner),'actual affiliate markup retained');
check(substr_count($h,'hd-article-market-v150829"')===1,'one market card');
check(str_contains($h,'anzeigenmarkt-hero-v150744.webp'),'original market hero retained');
ob_start();hd003_article_hero_style_v150789();$css=ob_get_clean();
ob_start();hd003_article_mobile_banner_v150816();$js=ob_get_clean();
file_put_contents('/tmp/hd003-order.html','<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'.$css.'<body class="pftk-design-profile-hobby-depot single-post hd-article-hab-preview-v150804"><main id="content" class="site-content">'.$h.'</main>'.$js.'</body>');
$titles[1]='Was ist 3D-Bogenschießen?';
order_check(hd003_hab_article_content_v150804($body.$prod.$banner),['products','amazon','related'],'informational article no market');
$titles[1]='Wo kann man in Frankfurt 3D-Bogenschießen?';
order_check(hd003_hab_article_content_v150804($body),['market','related'],'missing public ads do not create placeholders');
$editor=true;
order_check(hd003_hab_article_content_v150804($body),['products','amazon','market','related'],'admin previews same order');
echo "ORDER CHECKS $n PASS\n";
'''
Path('/tmp/hd003-order.php').write_text(t)
subprocess.run(['php','/tmp/hd003-order.php'],check=True)
