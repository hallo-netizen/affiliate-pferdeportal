<?php
/** Execute original affiliate trait against bounded synthetic dependencies, never WordPress or merchant network. */
define('ABSPATH',__DIR__);function absint($v){return abs((int)$v);}function sanitize_text_field($s){return trim((string)$s);}function sanitize_key($s){return strtolower(preg_replace('/[^a-zA-Z0-9_-]/','',$s));}function apply_filters($hook,$default,...$args){if($hook!=='ppar_affiliate_exact_product_requirements')throw new RuntimeException('unexpected hook');return $GLOBALS['req'];}function get_option($key,$default){return $default;}
require __DIR__.'/original-affiliate/trait-ppar-article-plans.php';
class Fixture {
 use PPAR_Article_Plans_Trait;
 const ARTICLE_PLAN_SCHEMA='fixture';const OPTION_NETWORK_IDEALO='fixture';public $calls=0;
 private function article_plan_default(){return ['products'=>[]];}
 private function article_plan_idealo_state_hash(){return 'fixture';}
 private function affiliate_normalize_product_identifiers($v){return $v;}
 private function ranked_campaigns_for_slot($ctx,$slot){$this->calls++;if(empty($ctx['exact_product_identifiers']))return []; $v=(int)$ctx['exact_product_identifiers'][0]['value'];return [['campaign'=>['post_id'=>$v,'title'=>'fixture '.$v]]];}
 private function article_product_quality_report($campaign,$ctx,$candidate){return ['overall'=>'pass','checks'=>[]];}
 private function article_plan_product_publicly_renderable($c){return true;}
 private function article_plan_product_dedupe_key($c){return 'id:'.$c['post_id'];}
 private function article_plan_product_title_key($c){return $c['title'];}
 private function article_plan_product_title_is_near_duplicate($c,$t){return false;}
 private function multiprovider_prefer_shared_offer_cards($c,$s){return $c;}
 public function plan(){return $this->article_plan_choose_products_only(1,[]);}
}
$count=0;function ok($b,$s){global $count;if(!$b)throw new RuntimeException('FAIL '.$s);echo 'PASS '.$s.PHP_EOL;$count++;}
$GLOBALS['req']=[];for($i=1;$i<=5;$i++)$GLOBALS['req'][]=['subject_id'=>'fixture_'.$i,'identifiers'=>[['type'=>'GTIN','value'=>(string)$i]],'position'=>$i];
$f=new Fixture;$p=$f->plan();ok($p['campaign_post_ids']===[1,2,3]&&$f->calls===3,'original exact branch caps five requested products at three (synthetic dependencies)');
$GLOBALS['req']=[['subject_id'=>'missing_1','identifiers'=>[]],['subject_id'=>'missing_2','identifiers'=>[]]];$f=new Fixture;$p=$f->plan();ok($p['exact_requirements']===true&&$p['status']==='none'&&$f->calls===0,'original exact branch empty identifiers: no substitute search');
$GLOBALS['req']=[];$f=new Fixture;$p=$f->plan();ok($p['exact_requirements']===false&&$f->calls===1,'empty overall list triggers normal generic selection');
echo "TOTAL $count PASS\n";
