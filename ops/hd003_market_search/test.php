<?php
define('ABSPATH','/');
class WP_Post {public $ID,$post_type,$post_status,$post_password;function __construct($id,$type='hp_listing',$status='publish',$pw=''){$this->ID=$id;$this->post_type=$type;$this->post_status=$status;$this->post_password=$pw;}}
class WP_Query {public $posts; function __construct($args){$GLOBALS['args']=$args;$this->posts=$GLOBALS['fixtures'];}}
function add_action(...$a){}
function add_filter(...$a){}
function check_ajax_referer(...$a){return $GLOBALS['nonce'];}
function wp_send_json_error($d,$status){$GLOBALS['result']=['error'=>$status];}
function wp_send_json_success($d){$GLOBALS['result']=$d;}
function wp_unslash($s){return $s;}
function sanitize_text_field($s){return strip_tags($s);}
function absint($s){return abs((int)$s);}
function term_exists($i,$t){return $i===42;}
function post_type_exists($t){return $t==='hp_listing';}
function get_permalink($i){return '/anzeige/'.$i;}
function get_the_title($i){return 'Bogen '.$i;}
function esc_url($s){return htmlspecialchars($s,ENT_QUOTES);}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES);}
require '/tmp/hd003_150831/affiliate-portal-template-kit/includes/class-hobby-depot-profile-v150709.php';
function ok($c,$name){if(!$c)throw new Exception($name);echo "PASS $name\n";}
$c='Hobby_Depot_Profile_V150709';
$nonce=true;$fixtures=[new WP_Post(1),new WP_Post(2,'post'),new WP_Post(3,'page'),new WP_Post(4,'hp_listing','draft'),new WP_Post(5,'hp_listing','publish','secret'),new WP_Post(6,'hp_listing','private')];
$_POST=['q'=>'bogen','category'=>42];$c::market_ajax_v150831();
ok($result['count']===1&&strpos($result['html'],'/anzeige/1')!==false,'only public listing even with foreign records');
ok($args['post_type']==='hp_listing'&&$args['post_status']==='publish'&&$args['has_password']===false&&$args['tax_query'][0]['terms']===[42],'query scope and category');
$_POST=['q'=>'bogen','category'=>0];$fixtures=[];$c::market_ajax_v150831();ok($result['count']===0&&strpos($result['html'],'Keine passenden Anzeigen')!==false&&!isset($args['tax_query']),'empty and root');
$_POST=['q'=>'bogen','category'=>99];$c::market_ajax_v150831();ok($result['error']===400,'invalid category rejected');
$nonce=false;$c::market_ajax_v150831();ok($result['error']===403,'invalid nonce rejected');
$nonce=true;$_POST=['q'=>'b'];$c::market_ajax_v150831();ok($result['count']===0,'short input');
