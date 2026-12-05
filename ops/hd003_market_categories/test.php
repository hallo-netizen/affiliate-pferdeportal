<?php
define('ABSPATH','/');
class WP_Post {public $ID,$post_type,$post_status,$post_password;function __construct($id,$type='hp_listing',$status='publish',$pw=''){$this->ID=$id;$this->post_type=$type;$this->post_status=$status;$this->post_password=$pw;}}
class WP_Term {public $term_id,$name,$taxonomy,$count=0;function __construct($id,$name,$tax='hp_listing_category'){$this->term_id=$id;$this->name=$name;$this->taxonomy=$tax;}}
class WP_Query {public $posts; function __construct($args){$GLOBALS['args']=$args;$this->posts=$GLOBALS['fixtures'];}}
function add_action(...$a){}
function add_filter(...$a){}
function check_ajax_referer(...$a){return true;}
function wp_send_json_error($d,$status){$GLOBALS['result']=['error'=>$status];}
function wp_send_json_success($d){$GLOBALS['result']=$d;}
function wp_unslash($s){return $s;}
function sanitize_text_field($s){return strip_tags($s);}
function absint($s){return abs((int)$s);}
function term_exists($i,$t){return $i===42;}
function post_type_exists($t){return $t==='hp_listing';}
function taxonomy_exists($t){return $t==='hp_listing_category';}
function get_terms($a){$GLOBALS['term_args']=$a;return $GLOBALS['terms'];}
function term_is_ancestor_of($a,$b,$t){return $a===42&&$b===43;}
function get_term_link($t){return '/anzeigen-kategorie/'.$t->term_id;}
function is_wp_error($v){return false;}
function get_permalink($i){return '/anzeige/'.$i;}
function get_the_title($i){return 'Bogen '.$i;}
function esc_url($s){return htmlspecialchars($s,ENT_QUOTES);}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES);}
require '/tmp/hd003_150832/affiliate-portal-template-kit/includes/class-hobby-depot-profile-v150709.php';
function ok($c,$name){if(!$c)throw new Exception($name);echo "PASS $name\n";}
$c='Hobby_Depot_Profile_V150709';
$fixtures=[];$terms=[new WP_Term(43,'Bogenschießen'),new WP_Term(44,'Bogenbau'),new WP_Term(45,'Bogen Magazin','category')];
$_POST=['q'=>'bogen','category'=>0];$c::market_ajax_v150831();
ok($result['count']===0&&$result['category_count']===2&&str_contains($result['html'],'/anzeigen-kategorie/43')&&str_contains($result['html'],'/anzeigen-kategorie/44')&&!str_contains($result['html'],'Magazin'),'empty real market categories are returned; editorial category excluded');
ok($term_args['taxonomy']==='hp_listing_category'&&$term_args['hide_empty']===false&&$term_args['search']==='bogen','search only market taxonomy including empty terms');
$_POST=['q'=>'bogen','category'=>42];$fixtures=[new WP_Post(1),new WP_Post(2,'post'),new WP_Post(3,'hp_listing','draft'),new WP_Post(4,'hp_listing','publish','secret')];$c::market_ajax_v150831();
ok($result['count']===1&&$result['category_count']===1&&str_contains($result['html'],'Kategorien')&&str_contains($result['html'],'Anzeigen')&&!str_contains($result['html'],'/anzeigen-kategorie/44')&&!str_contains($result['html'],'/anzeige/2'),'both groups; category branch and public listings only');
ok($term_args['child_of']===42&&$args['tax_query'][0]['terms']===[42],'same branch for categories and listings');
file_put_contents('/tmp/hd003-market-category-response.json',json_encode(['success'=>true,'data'=>$result]));
$fixtures=[];$terms=[];$c::market_ajax_v150831();ok($result['category_count']===0&&str_contains($result['html'],'Keine passenden Anzeigen oder Anzeigenmarktkategorien'),'zero results');
$_POST=['q'=>'bogen','category'=>99];$c::market_ajax_v150831();ok($result['error']===400,'invalid branch rejected');
