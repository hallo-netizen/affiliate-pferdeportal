<?php
// This is an isolated WordPress database with the original plugin and real taxonomy.
function ck($v,$s){if(!$v)throw new RuntimeException('FAIL '.$s);echo "PASS $s\n";}
$router=$GLOBALS['shortcode_tags']['pp_affiliate_slot'][0]??null;
ck(is_object($router),'Actual plugin registered original shortcode');
$r=new ReflectionClass($router);
$enabled=$r->getConstant('OPTION_ENABLED');
ck(is_string($enabled)&&$enabled!=='','Original enabled option');
update_option($enabled,'1',false);
update_option('ppar_amazon_search_v1',array('enabled'=>true,'tracking_id'=>'fixture_test-21'),false);
update_option('hdar_launch_partners_v1','off',false);
$path=WP_PLUGIN_DIR.'/affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php';
require_once $path;
function invoke_original($o,$method,...$args){$m=new ReflectionMethod($o,$method);$m->setAccessible(true);return $m->invokeArgs($o,$args);}
function term($name,$slug,$parent=0){$x=wp_insert_term($name,'category',array('slug'=>$slug,'parent'=>$parent));if(is_wp_error($x))throw new RuntimeException($x->get_error_message());return (int)$x['term_id'];}
$world=term('Gestalten','gestalten');
$group=term('Malen & Zeichnen','malen-zeichnen',$world);
$hobby=term('Airbrush','airbrush',$group);
$a=term('Anschaffung Airbrush','airbrush-ausruestung',$hobby);
$f=term('FAQ Airbrush','airbrush-faq',$hobby);
$alias=term('Einstieg Airbrush','einstieg-airbrush',$hobby);
$wrong=term('Anschaffung Buchbinden','buchbinden-ausruestung');
$unknown=term('Nicht zugeordnet','unbekannt');
$body='<p>Einführung Airbrush.</p><h2>Farbe</h2><p>Absatz.</p><h2>Gerät</h2><p>Absatz.</p><h2>Pflege</h2><p>Absatz.</p><h2>Fazit</h2><p>Absatz.</p>';
function article($name,$categories,$body){$id=wp_insert_post(array('post_title'=>$name,'post_name'=>sanitize_title($name),'post_status'=>'publish','post_type'=>'post','post_content'=>$body,'post_category'=>$categories),true);if(is_wp_error($id))throw new RuntimeException($id->get_error_message());return $id;}
$id=article('Airbrushpistolen für Modellbau und Malerei auswählen',array($a),$body);
$id2=article('Airbrush FAQ',array($f),$body);
$id3=article('Airbrush Einstieg',array($alias,$hobby),$body);
$id4=article('Widersprüchliche Zuordnung',array($a,$wrong),$body);
$id5=article('Unbekannte Zuordnung',array($a,$unknown),$body);
function query_post($id){$q=new WP_Query(array('p'=>$id,'post_type'=>'post'));$GLOBALS['wp_query']=$q;$GLOBALS['wp_the_query']=$q;$q->the_post();return $GLOBALS['post'];}
function house_count($html){return substr_count($html,'class="hdar-ci-amazon-banner ');}
$tag='fixture_test-21';
function link_ok($html){return str_contains($html,'k=Airbrushpistolen')&&str_contains($html,'tag=fixture_test-21')&&str_contains($html,'rel="sponsored nofollow noopener noreferrer"');}
foreach(array($id,$id2,$id3) as $pid){
    query_post($pid);
    $first=do_shortcode('[pp_affiliate_slot type="post_inline_banner" intent="portal_context"]');
    $second=do_shortcode('[pp_affiliate_slot type="post_inline_banner" intent="portal_context"]');
    ck(house_count($first)===1&&$first===$second&&link_ok($first),'Actual shortcode repeated lookup preserves banner '.$pid);
    // Simulate prior preview/shortcode read, then full normal WordPress content pipeline.
    $html=apply_filters('the_content',$body);
    ck(house_count($html)===1&&link_ok($html),'Actual WordPress filter chain outputs one banner '.$pid);
    ck(str_contains($html,'hd-article-sidebar-v150804')&&str_contains($html,'hd-article-affiliate-v150816'),'Original accepted design owns banner mount '.$pid);
    if($pid===$id)file_put_contents('/tmp/hd009-real-wp-article.html',$html);
}
foreach(array($id4,$id5) as $pid){
    query_post($pid);$ctx=invoke_original($router,'get_content_context',$pid);
    ck(invoke_original($router,'hdar_ci_search_target_v0143',$ctx)['status']==='review','Actual conflicting or unknown WP categories remain blocked '.$pid);
    ck(house_count(do_shortcode('[pp_affiliate_slot type="post_inline_banner" intent="portal_context"]'))===0,'No invented banner '.$pid);
}
query_post($id);
HDAR_Amazon_Start::enqueue();
ck(wp_style_is('hdar-amazon-start','enqueued'),'Actual stylesheet enqueued when launch mode is off');
update_option('ppar_amazon_search_v1',array('enabled'=>false,'tracking_id'=>$tag),false);
ck(house_count(do_shortcode('[pp_affiliate_slot type="post_inline_banner" intent="portal_context"]'))===0,'Explicit Amazon off preserved');
update_option('ppar_amazon_search_v1',array('enabled'=>true,'tracking_id'=>'invalid'),false);
ck(house_count(do_shortcode('[pp_affiliate_slot type="post_inline_banner" intent="portal_context"]'))===0,'Invalid tag blocked');
update_option('ppar_amazon_search_v1',array('enabled'=>true,'tracking_id'=>$tag),false);
update_option($enabled,'0',false);
ck(house_count(do_shortcode('[pp_affiliate_slot type="post_inline_banner" intent="portal_context"]'))===0,'Global stop preserved');
update_option($enabled,'1',false);
query_post($id);
ob_start();hd003_article_hero_style_v150789();$css=ob_get_clean();
ob_start();hd003_article_mobile_banner_v150816();$js=ob_get_clean();
$assets=WP_PLUGIN_DIR.'/affiliate-portal-router/assets/';
$css.='<style>'.file_get_contents($assets.'frontend.css').file_get_contents($assets.'hdar-amazon-start.css').'</style>';
$html=file_get_contents('/tmp/hd009-real-wp-article.html');
$badge='data:image/png;base64,'.base64_encode(file_get_contents($assets.'hdar-amazon-available-at-amazon-de-official.png'));
$html=preg_replace('~(src=")[^"]*hdar-amazon-available-at-amazon-de-official\.png"~','$1'.$badge.'"',$html);
file_put_contents('/tmp/hd009-real-wp-browser.html','<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*{box-sizing:border-box}body{margin:0}#content{width:calc(100% - 48px);max-width:1200px;margin:auto}img{max-width:100%}</style>'.$css.'</head><body class="pftk-design-profile-hobby-depot single-post hd-article-hab-preview-v150804"><main id="content" class="site-content"><div class="row"><main class="col-sm-8 col-sm-offset-2"><article class="post--single"><div class="post__text">'.$html.'</div></article></main></div></main>'.$js.'</body></html>');
echo "REAL_WORDPRESS_FULL_FILTER_AND_SHORTCODE_PASS\n";
