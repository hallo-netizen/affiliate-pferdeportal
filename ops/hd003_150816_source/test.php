<?php
define('ABSPATH','/tmp/');
class WP_Post {public $ID,$post_type='post',$post_content='',$post_excerpt='';function __construct($id){$this->ID=$id;}}
class WP_Term {public $term_id=9,$taxonomy='category',$name='Bogenschießen';}
$p=new WP_Post(1); $p->post_content='<figure class="wp-block-image"><img src="https://hobby-depot.de/wp-content/uploads/2026/11/archery-800x600.jpg"></figure>';
$singular=true;$admin=false;$feed=false;$loop=true;$main=true;$thumb='https://hobby-depot.de/wp-content/uploads/2026/11/archery.jpg';$demo=false;$cats=true;$hooks=[];
function add_filter(...$a){global $hooks;$hooks[]=$a;} function add_action(...$a){}
function is_admin(){return $GLOBALS['admin'];} function is_feed(){return $GLOBALS['feed'];}
function is_singular($type){return $GLOBALS['singular']&&$type==='post';}
function in_the_loop(){return $GLOBALS['loop'];} function is_main_query(){return $GLOBALS['main'];}
function get_queried_object(){return $GLOBALS['p'];}
function get_the_post_thumbnail_url(...$a){return $GLOBALS['thumb'];}
function get_post_meta($id,$key,$single){return $key==='_hddemo_layout_key'&&$id===1&&$GLOBALS['demo']?'hddemo-zw-vl-20261101':'';}
function wp_strip_all_tags($v){return strip_tags($v);} function wp_trim_words($v,...$a){return $v;}
function esc_url_raw($v,...$a){return preg_match('~^https?://~',$v)?$v:'';}
function esc_html($v){return htmlspecialchars($v,ENT_QUOTES);}function esc_attr($v){return esc_html($v);}function esc_url($v){return esc_html($v);}
function get_the_title($p){return is_object($p)?'Ist Bogenschießen ein teures Hobby?':'Passender Ratgeber';}
function get_the_category($id){return $GLOBALS['cats']?[new WP_Term]:[];}
function get_posts($a){if($a['post_status']!=='publish'||$a['category__in']!==[9])throw new Exception('wrong relation query');return [new WP_Post(2)];}
function get_permalink($id){return 'https://hobby-depot.de/ratgeber-'.$id;}function get_category_link($id){return 'https://hobby-depot.de/bogenschiessen/';}
function is_wp_error($v){return false;}
require '/tmp/hd003_150816/affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php';
$n=0;function check($condition,$label){global $n;if(!$condition){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "PASS $label\n";$n++;}
$banner='<div class="ppar-affiliate-slot hdar-ci-amazon-slot" data-ppar-slot="post_inline_banner"><a href="https://www.amazon.de/s?k=bogen&amp;tag=test"><div><img src="https://hobby-depot.de/wp-content/uploads/2026/11/archery.jpg"><span>Anzeige</span></div></a></div>';
$body='<p>Einführung.</p>'.$p->post_content.'<p><img src="https://hobby-depot.de/wp-content/uploads/2026/11/archery.jpg"></p><h2>Kosten</h2><p>100 Euro.</p><h2>Ausrüstung</h2><figure class="wp-block-image"><img src="https://hobby-depot.de/wp-content/uploads/2026/11/other.jpg"></figure><h2>Verein</h2><p>Informationen.</p><h2>Fazit</h2><p>Text.</p><p><strong>Merksatz</strong></p><p>Erst testen.</p><table><tr><th>Begriff</th><td>Inhalt</td></tr></table><p><a href="https://example.org">Quelle</a></p>'.$banner;
$header=hd003_article_hero_markup_v150789($p);$html=hd003_hab_article_content_v150804($body);
check(substr_count($header,'<img ')===1,'one header picture');
check(!str_contains($header,'figcaption')&&!str_contains($header,'Wissen, das dein Hobby'),'no claim or overlay markup');
check(str_contains($html,'hd-article-body-grid-v150804'),'ordinary non-demo article two columns');
check(str_contains($html,'Weiterlesen')&&str_contains($html,'ratgeber-2'),'real related link');
check(str_contains($html,$banner),'original affiliate banner exact bytes preserved, including article-photo asset');
check(substr_count($html,'data-ppar-slot="post_inline_banner"')===1,'one banner');
check(strpos($html,'hd-article-sidebar-v150804')<strpos($html,$banner),'banner in sidebar');
check(!str_contains($html,'archery-800x600.jpg')&&substr_count($html,'archery.jpg')===1,'sized and bare duplicate removed; affiliate image preserved');
check(str_contains($html,'other.jpg'),'different content picture preserved');
check(str_contains($html,'https://example.org'),'source link preserved');
check(str_contains($html,'hd-article-table-scroll-v150816'),'responsive table wrapper');
check(str_contains($html,'hd-article-merksatz-v150816'),'Merksatz recognized');
check(str_contains($html,'hd-mobile-banner-target-v150816" hidden></span><h2>Fazit'),'mobile placement before fourth section');
check(str_contains(hd003_hab_article_content_v150804('<p>Kurze FAQ.</p>'.$banner),'Kurze FAQ.</p><span class="hd-mobile-banner-target-v150816"'),'short FAQ fallback');
check(!str_contains(hd003_hab_article_content_v150804('<p>Ohne Werbung.</p>'),'hd-article-affiliate-v150816'),'no fake empty ad');
check(!str_contains(hd003_hab_article_content_v150804('<p>Merksatz ist ein Wort.</p>'),'hd-article-merksatz-v150816'),'ordinary prose not styled');
check(hd003_hab_article_content_v150804($html)===$html,'idempotent');
$singular=false;check(hd003_hab_article_content_v150804($body)===$body,'archive untouched');$singular=true;
$admin=true;check(hd003_hab_article_content_v150804($body)===$body,'admin untouched');$admin=false;
$loop=false;check(hd003_hab_article_content_v150804($body)===$body,'secondary loop untouched');$loop=true;
$main=false;check(hd003_hab_article_content_v150804($body)===$body,'secondary query untouched');$main=true;
$feed=true;check(hd003_hab_article_content_v150804($body)===$body,'feed untouched');$feed=false;
$p->post_type='page';check(hd003_hab_article_content_v150804($body)===$body,'page untouched');$p->post_type='post';
$cats=false;check(str_contains(hd003_hab_article_content_v150804('<p>FAQ</p>'.$banner),$banner),'uncategorized post retains real banner');$cats=true;
$thumb='';check(str_contains(hd003_article_hero_markup_v150789($p),'archery-800x600.jpg'),'inline image fallback');$p->post_content='';check(!str_contains(hd003_article_hero_markup_v150789($p),'<img'),'no fabricated photo');$thumb='https://hobby-depot.de/wp-content/uploads/2026/11/archery.jpg';
$demo=true;check(str_contains(hd003_hab_article_content_v150804('<p>Demo.</p>'),'hd-article-body-grid-v150804'),'previous demo still works');$demo=false;
check(str_contains(hd003_hab_article_content_v150804('<h2>Passende Themen bei Hobby Depot</h2><p>Keep</p><h2>Fazit</h2>'),'Keep'),'normal editorial section not removed');
ob_start();hd003_article_hero_style_v150789();$css=ob_get_clean();
ob_start();hd003_article_mobile_banner_v150816();$js=ob_get_clean();
file_put_contents('/tmp/hd003-article-fixture.html','<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*{box-sizing:border-box}body{margin:0}#content{width:calc(100% - 32px);max-width:1200px;margin:auto}img{max-width:100%}</style>'.$css.'</head><body class="pftk-design-profile-hobby-depot single-post hd-article-hab-preview-v150804">'.$header.'<main id="content" class="site-content"><div class="post__text">'.$html.'</div></main>'.$js.'</body></html>');
echo "PHP ORIGINAL RENDERER CHECKS $n PASS\n";
