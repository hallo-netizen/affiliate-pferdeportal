<?php
// Genuine WordPress, actual installed ListingHive theme, exact plugin article file.
// No substitute navbar markup and no simulated WP functions.
function ck($v,$s){if(!$v)throw new RuntimeException('FAIL '.$s);echo "PASS $s\n";}
$version=getenv('HD_QA_VERSION');$theme=getenv('HD_QA_THEME');
ck(in_array($version,['826','827'],true),'Known design version');
ck(get_template()==='listinghive' && wp_get_theme()->get('Version')===$theme,'Actual ListingHive '.$theme.' active');
$native=get_template_directory().'/templates/post/single/post-navigation.php';
ck(is_file($native),'Official theme navigation source exists');
$source=file_get_contents($native);
ck(str_contains($source,'post-navbar')&&str_contains($source,'get_previous_post()')&&str_contains($source,'get_next_post()'),'Native ListingHive bypasses core link filters');
echo 'THEME_TEMPLATE_SHA '.hash('sha256',$source)."\n";
require '/tmp/hd003_150'.$version.'/affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php';
$ids=json_decode(file_get_contents('/tmp/hd-nav-ids.json'),true);
function query_post($id){$q=new WP_Query(['p'=>$id,'post_type'=>'post']);$GLOBALS['wp_query']=$q;$GLOBALS['wp_the_query']=$q;$q->the_post();}
function render_native($id){
 query_post($id);
 ob_start();do_action('wp_head');$head=ob_get_clean();
 ob_start();get_template_part('templates/post-single');$body=ob_get_clean();
 ck(str_contains($body,'post-navbar'),'Real ListingHive native navigation generated for '.$id);
 ck(str_contains($body,'hd-article-related-v150817'),'Real design related articles generated for '.$id);
 ck(str_contains($body,'EditorialLinkFixture'),'Original editorial link retained '.$id);
 $classes=esc_attr(implode(' ',get_body_class()));
 ck(str_contains($classes,'single-post'),'Real WP body class '.$id);
 return '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.file_get_contents(get_stylesheet_directory().'/style.css').'</style>'.$head.'</head><body class="'.$classes.'"><div id="content" class="site-content"><div class="container"><div class="row"><main class="col-sm-8 col-sm-offset-2 col-xs-12">'.$body.'</main></div></div></div><footer><nav class="footer-navbar"><a href="/footer-control">Footer link</a></nav></footer></body></html>';
}
foreach($ids as $i=>$id){
 $html=render_native($id);
 ck(substr_count($html,'class="post-navbar__link"')===($i===1?2:1),'Actual adjacent link count '.$i);
 if($version==='827')ck(str_contains($html,'id="hd003-listinghive-adjacent-navigation-v150827"'),'Actual candidate style hook emitted');
 file_put_contents('/tmp/nav-'.$theme.'-'.$version.'-'.$i.'.html',$html);
}
// Negative test: actual page and archive query do not receive the rule.
// The genuine previous/next post lookup is also unchanged.
query_post($ids[1]);
ck((int)get_previous_post()->ID===$ids[0]&&(int)get_next_post()->ID===$ids[2],'Core adjacent queries unchanged');
if($version==='827'){
 $page=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Static page']);
 $q=new WP_Query(['page_id'=>$page]);$GLOBALS['wp_query']=$q;$GLOBALS['wp_the_query']=$q;$q->the_post();
 ob_start();hd003_hide_listinghive_adjacent_navigation_v150827();$style=ob_get_clean();
 ck($style==='','Negative static page no suppression');
 $q=new WP_Query(['post_type'=>'post']);$GLOBALS['wp_query']=$q;$GLOBALS['wp_the_query']=$q;
 ob_start();hd003_hide_listinghive_adjacent_navigation_v150827();$style=ob_get_clean();
 ck($style==='','Negative archive no suppression');
}
echo "REAL_LISTINGHIVE_RENDER_PASS $theme $version\n";
