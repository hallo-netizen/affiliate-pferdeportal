from pathlib import Path
import re
root=Path('/tmp/hd009_0144/affiliate-portal-router')
main=(root/'hobby-depot-affiliate-router.php').read_text()
plans=(root/'includes/trait-ppar-article-plans.php').read_text()
def method(s,n):
    m=re.search(r'^    (?:private|public|protected) function '+re.escape(n)+r'\(',s,re.M);assert m,n
    e=re.search(r'^    (?:private|public|protected) function ',s[m.end():],re.M)
    return s[m.start():m.end()+e.start()] if e else s[m.start():]
route=method(main,'render_affiliate_slot_for_context')
card=method(plans,'article_plan_render_product_card_markup')
products=method(plans,'article_plan_render_products')
t=r'''<?php
// The three exact production functions execute inside real WP.
// Only the private external product inventory is represented by controlled test rows.
class OriginalArticleProductFixture {
 ROUTE
 CARD
 PRODUCTS
 public $campaigns=array(),$context=array();
 public function __construct($ids,$ctx){
  $this->context=$ctx;
  foreach($ids as $i=>$id){
    $this->campaigns[$id]=array('post_id'=>$id,'network'=>'idealo','creative_type'=>'product','mode'=>'image_link','title'=>array('Airbrushpistole 0,3 mm','Airbrush Kompressor','Airbrush Farben Set')[$i],'price'=>'38.24','currency'=>'EUR','availability'=>'available','button_text'=>'Bei idealo vergleichen','image_url'=>'http://localhost/fixture.png','url'=>'http://localhost/?fixture_product='.$id);
  }
 }
 private function is_enabled(){return true;}
 private function assignment_selection_for_slot($ctx,$slot){return array('handled'=>false);}
 private function select_campaign_for_slot($ctx,$slot,$g){return array('campaign'=>reset($this->campaigns));}
 private function hdar_launch_public_campaign_allowed($c){return true;}
 private function campaign_to_group_banner($c){return array(array('id'=>'fixture'),$c);}
 private function campaign_from_post($p){return $this->campaigns[$p->ID]??null;}
 private function campaign_is_complete($c){return true;}
 private function article_plan_campaign_publicly_usable($c,$slot,$type){return true;}
 private function article_plan_product_dedupe_key($c){return 'id:'.$c['post_id'];}
 private function article_plan_product_title_key($c){return $c['title'];}
 private function article_plan_product_title_is_near_duplicate($c,$titles){return false;}
 private function ranked_campaigns_for_slot($ctx,$slot){return array();}
 private function get_content_context($id){return $this->context;}
 private function build_click_tracking_url($id,$pid,$slot){return 'http://localhost/?fixture_product='.$id.'&amp;slot='.$slot;}
 private function get_disclosure_html($id){return '<div class="ppar-affiliate-disclosure">Werbelink</div>';}
 private function build_subid(...$a){return '';}
 private function apply_subid_to_url($url,...$a){return $url;}
 private function render_banner(...$a){throw new RuntimeException('Wrong generic product renderer');}
 public function fallback($id){return $this->render_affiliate_slot_for_context($id,$this->context,'post_bottom_products','portal_context');}
 public function native($id,$ids){return $this->article_plan_render_products($id,$ids);}
}
query_post($id);
$ctx=invoke_original($router,'get_content_context',$id);
$first=do_shortcode('[pp_affiliate_slot type="post_inline_banner" intent="portal_context"]');
$ids=array();
for($i=0;$i<3;$i++)$ids[]=wp_insert_post(array('post_title'=>'Fixture product '.$i,'post_status'=>'publish','post_type'=>'post'));
$mock=new OriginalArticleProductFixture($ids,$ctx);
$one=$mock->fallback($id);
ck(substr_count($one,'class="ppar-article-product-card"')===1&&str_contains($one,'ppar-article-product-count-1')&&str_contains($one,'ppar-article-product-cta')&&str_contains($one,'fixture_product='.$ids[0]),'Exact single-campaign fallback uses original article product markup and tracked link');
foreach(array(1,2,3) as $count){
 $p=$count===1?$one:$mock->native($id,array_slice($ids,0,$count));
 ck(substr_count($p,'class="ppar-article-product-card"')===$count,'Original native product count '.$count);
 ck(!str_contains($p,'class="ppar-banner-link"')&&str_contains($p,'Verfügbar'),'Original native product format and German availability '.$count);
 $article=hd003_hab_article_content_v150804($body.$p.$first);
 ck(house_count($article)===1&&str_contains($article,$p)&&str_contains($article,'hd-article-products-v150817'),'Actual design keeps product block and one banner '.$count);
 $article=str_replace('src="http://localhost/fixture.png"','src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22150%22 height=%22150%22%3E%3Crect width=%22150%22 height=%22150%22 fill=%22%23dddddd%22/%3E%3C/svg%3E"',$article);
 $article=preg_replace('~(src=")[^"]*hdar-amazon-available-at-amazon-de-official\.png"~','$1'.$badge.'"',$article);
 file_put_contents('/tmp/hd009-real-wp-browser-'.$count.'.html','<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>*{box-sizing:border-box}body{margin:0}#content{width:calc(100% - 48px);max-width:1200px;margin:auto}img{max-width:100%}</style>'.$css.'</head><body class="pftk-design-profile-hobby-depot single-post hd-article-hab-preview-v150804"><main id="content" class="site-content"><div class="row"><main class="col-sm-8 col-sm-offset-2"><article class="post--single"><div class="post__text">'.$article.'</div></article></main></div></main>'.$js.'</body></html>');
}
echo "ORIGINAL_PRODUCT_FALLBACK_AND_NATIVE_OUTPUT_PASS\n";
'''
t=t.replace(' ROUTE\n',route+'\n').replace(' CARD\n',card+'\n').replace(' PRODUCTS\n',products+'\n')
# Run after the real WordPress full-filter test in the same process, retaining original functions.
p=Path('/tmp/hd009-wp-qa.php')
p.write_text(p.read_text()+'\n'+t.removeprefix('<?php\n'))
