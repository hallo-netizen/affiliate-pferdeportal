<?php
define('ABSPATH','/tmp/');
class WP_Post {public $ID,$post_type='post',$post_content='',$post_excerpt='';function __construct($id){$this->ID=$id;}}
class WP_Term {public $term_id=9,$taxonomy='category',$name='FAQ Bogenschießen';}
$p=new WP_Post(1);$p->post_content='<a data-link-role="parent_category" href="https://hobby-depot.de/faq-bogenschiessen/">FAQ Bogenschießen</a><a data-link-role="semantic_related" href="https://hobby-depot.de/ratgeber-2">Verwandt</a>';
$admin=false;$editor=false;$singular=true;$feed=false;$main=true;$loop=true;$password=false;$same=[1,2,3,4];$search=[5,6];$sc=[];$slots=[];$demo=false;
$titles=[1=>'Ist Bogenschießen ein teures Hobby?',2=>'Bogenschießen: erste Übungen',3=>'Bogenschießen im Verein',4=>'Unveröffentlicht',5=>'Bogenschießen lernen',6=>'Kochen für Einsteiger'];
function add_filter(...$a){} function add_action(...$a){}
function is_admin(){return $GLOBALS['admin'];}function is_feed(){return $GLOBALS['feed'];}
function is_singular($t){return $GLOBALS['singular']&&$t==='post';}
function in_the_loop(){return $GLOBALS['loop'];}function is_main_query(){return $GLOBALS['main'];}
function get_queried_object(){return $GLOBALS['p'];}function post_password_required($p){return $GLOBALS['password'];}
function get_the_post_thumbnail_url($id,$size){return $id===1?'https://hobby-depot.de/wp-content/uploads/a.jpg':($id===2?'https://hobby-depot.de/wp-content/uploads/related.jpg':'');}
function get_post_meta($id,$key,$single){return $id===1&&$key==='_hddemo_layout_key'&&$GLOBALS['demo']?'hddemo-zw-vl-20261101':'';}
function wp_strip_all_tags($v){return strip_tags($v);}function wp_trim_words($v,...$a){return $v;}
function esc_url_raw($v,...$a){return preg_match('~^https?://~',$v)?$v:'';}
function esc_html($v){return htmlspecialchars($v,ENT_QUOTES);}function esc_attr($v){return esc_html($v);}function esc_url($v){return esc_html($v);}
function get_the_title($id){if(is_object($id))$id=$id->ID;return $GLOBALS['titles'][$id]??'';}
function get_the_category($id){return [new WP_Term];}
function get_posts($a){if($a['post_status']!=='publish'||$a['post_type']!=='post'||$a['fields']!=='ids')throw new Exception('wrong related query');return isset($a['category__in'])?$GLOBALS['same']:$GLOBALS['search'];}
function get_permalink($id){return 'https://hobby-depot.de/ratgeber-'.$id;}
function get_post_type($id){return $id===9?'category':'post';}
function get_post_status($id){return $id===4?'draft':'publish';}
function remove_accents($s){return strtr($s,['ß'=>'ss','ä'=>'a','ö'=>'o','ü'=>'u','Ä'=>'A','Ö'=>'O','Ü'=>'U']);}
function wp_parse_url($s,$c){return parse_url($s,$c);}
function home_url($path){return 'https://hobby-depot.de'.$path;}
function url_to_postid($url){return preg_match('~/ratgeber-(\d+)$~',$url,$m)?(int)$m[1]:0;}
function current_user_can($s){return $GLOBALS['editor']&&$s==='manage_options';}
function shortcode_exists($s){return $s==='pp_affiliate_slot';}
function do_shortcode($s){preg_match('/type="([^"]+)"/',$s,$m);$GLOBALS['sc'][]=$m[1];return $GLOBALS['slots'][$m[1]]??'';}
require '/tmp/hd003_150817/affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php';
$n=0;function check($v,$label){global $n;if(!$v){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "PASS $label\n";$n++;}
$banner='<div class="ppar-affiliate-slot" data-ppar-slot="post_inline_banner"><div><a href="https://www.amazon.de/s?k=bogen&amp;tag=test-21">Bei Amazon ansehen</a></div></div>';
$prod='<section class="ppar-article-product-block" data-ppar-product-count="3"><div class="ppar-article-product-grid"><div class="ppar-article-product-card"><a href="https://www.amazon.de/dp/test?tag=test-21"><img src="https://hobby-depot.de/wp-content/uploads/a.jpg">Bogen</a></div><div class="ppar-article-product-card"><a href="https://www.idealo.de/test">Pfeil</a></div><div class="ppar-article-product-card"><a href="https://www.ebay.de/test">Köcher</a></div></div></section>';
$body='<p>Einführung.</p><figure class="wp-block-image"><img src="https://hobby-depot.de/wp-content/uploads/a-800x600.jpg"></figure><h2>Kosten</h2><p>100 Euro.</p><h2>Ausrüstung</h2><p>Material.</p><h2>Verein</h2><p>Infos.</p><h2>Fazit</h2><p><a href="https://hobby-depot.de/faq-bogenschiessen/">FAQ Bogenschießen</a></p><p><strong>Merksatz</strong></p><p>Erst testen.</p><table><tr><th>Begriff</th><td>Inhalt</td></tr></table><p><a href="https://example.org">Quelle</a></p>';
$html=hd003_hab_article_content_v150804($body.$prod.$banner);
check(substr_count($html,'<h1>')===1&&substr_count($html,'hd-article-photo-hero-v150789"')===1,'one title and hero');
check(strpos($html,'hd-article-main-v150817')<strpos($html,'hd-article-photo-hero-v150789')&&strpos($html,'hd-article-photo-hero-v150789')<strpos($html,'hd-article-reading-v150804'),'title and photo inside same left column');
check(!str_contains($html,'archery-800x600.jpg')&&!str_contains($html,'a-800x600.jpg'),'duplicate removed');
check(str_contains($html,$prod)&&str_contains($html,$banner),'all native product links and text-only Amazon banner unchanged');
check(!$sc,'no shortcode fallback when native placements present');
check(substr_count($html,'data-ppar-product-count="3"')===1&&substr_count($html,'data-ppar-slot="post_inline_banner"')===1,'one original of each advertising block');
check(strpos($html,'hd-article-products-v150817')<strpos($html,'hd-article-related-v150817')&&strpos($html,'hd-article-related-v150817')<strpos($html,'hd-article-affiliate-v150816'),'Hab sidebar order');
check(substr_count($html,'faq-bogenschiessen/')===1&&!str_contains($html,'Mehr zum Thema'),'no category links added, editorial link kept');
check(str_contains($html,'ratgeber-2')&&str_contains($html,'ratgeber-3')&&!str_contains($html,'ratgeber-1')&&!str_contains($html,'ratgeber-4'),'real related posts no self or drafts');
check(str_contains($html,'hd-mobile-products-target-v150817" hidden aria-hidden="true"></span><h2>Ausrüstung'),'products after first section');
check(str_contains($html,'hd-mobile-banner-target-v150816" hidden aria-hidden="true"></span><h2>Fazit'),'banner after third section');
check(str_contains($html,'hd-article-table-scroll-v150816')&&str_contains($html,'hd-article-merksatz-v150816')&&str_contains($html,'https://example.org'),'tables merksatz source retained');
check(hd003_hab_article_content_v150804($html)===$html,'idempotent');
$same=[1,4];$p->post_content='';$h=hd003_hab_article_content_v150804($body);
check(str_contains($h,'ratgeber-5')&&!str_contains($h,'ratgeber-6')&&!str_contains($h,'ratgeber-4'),'single FAQ fallback only same hobby and published');
check($sc===['post_bottom_products','post_inline_banner'],'exact existing post slots requested only once');
check(!str_contains($h,'hd-article-slot-preview-v150817'),'public does not see empty ads');
$editor=true;$h=hd003_hab_article_content_v150804($body);
check(str_contains($h,'3 Produktplätze')&&str_contains($h,'Affiliate-Banner / Amazon'),'compact admin-only free slot status');
$editor=false;$slots=['post_bottom_products'=>$prod,'post_inline_banner'=>$banner];$sc=[];
$h=hd003_hab_article_content_v150804($body);
check($sc===['post_bottom_products','post_inline_banner']&&str_contains($h,$prod)&&str_contains($h,$banner),'existing shortcode results displayed when native missing');
$slots=['post_bottom_products'=>'<div data-ppar-placeholder="1"><a href="https://example.org">Placeholder</a></div>'];
$h=hd003_hab_article_content_v150804($body);check(!str_contains($h,'Placeholder'),'placeholder rejected');
foreach(['admin','feed','password'] as $g){$GLOBALS[$g]=true;check(hd003_hab_article_content_v150804($body)===$body,$g.' untouched');$GLOBALS[$g]=false;}
foreach(['main','loop','singular'] as $g){$GLOBALS[$g]=false;check(hd003_hab_article_content_v150804($body)===$body,$g.' excluded');$GLOBALS[$g]=true;}
$profile=file_get_contents('/tmp/hd003_150817/affiliate-portal-template-kit/includes/class-hobby-depot-profile-v150709.php');
check(str_contains($profile,"!hd003_hab_article_preview_v150804(\$obj) || post_password_required(\$obj)"),'original outer title only fallback; profile gates no duplication');
ob_start();hd003_article_hero_style_v150789();$css=ob_get_clean();
ob_start();hd003_article_mobile_banner_v150816();$js=ob_get_clean();
file_put_contents('/tmp/hd003-817-fixture.html','<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*{box-sizing:border-box}body{margin:0}#content{width:calc(100% - 48px);max-width:1200px;margin:auto}img{max-width:100%}</style>'.$css.'</head><body class="pftk-design-profile-hobby-depot single-post hd-article-hab-preview-v150804"><div class="hd-universal-top-v150616"><div class="hd-breadcrumb-wrap">Startseite / FAQ / Artikel</div></div><main id="content" class="site-content"><div class="row"><main class="col-sm-8 col-sm-offset-2"><article class="post--single"><div class="post__text">'.$html.'</div></article></main></div></main>'.$js.'</body></html>');
echo "PHP CHECKS $n PASS\n";
