<?php
error_reporting(E_ALL);
$enabled=true;$singular=true;$loop=true;$main=true;$admin=false;$feed=false;$preview=false;$post_id=101;$password=false;$raw='';$render=true;
function is_singular($x){global $singular;return $singular;}
function in_the_loop(){global $loop;return $loop;}
function is_main_query(){global $main;return $main;}
function is_admin(){global $admin;return $admin;}
function is_feed(){global $feed;return $feed;}
function is_preview(){global $preview;return $preview;}
function get_the_ID(){global $post_id;return $post_id;}
function absint($x){return abs((int)$x);}
function post_password_required($x){global $password;return $password;}
function get_post_field($x,$id){global $raw;return $raw;}
function has_shortcode($s,$tag){return strpos($s,'['.$tag)!==false;}
$old=<<<'METHOD'
private function hdar_ci_article_empty_banner($content) {
        if (!$this->is_enabled() ||
            !function_exists('is_singular') || !is_singular('post') ||
            !in_the_loop() || !is_main_query() || is_admin() || is_feed() || is_preview()) {
            return $content;
        }
        $post_id = absint(get_the_ID());
        if (!$post_id || post_password_required($post_id)) { return $content; }
        $raw = (string)get_post_field('post_content',$post_id);
        if (has_shortcode($raw,'pp_affiliate_slot') ||
            has_shortcode($raw,'affiliate_portal_slot') ||
            has_shortcode($raw,'affiliate_rechner')) { return $content; }
        if (preg_match('~data-ppar-slot\s*=\s*["\x27]post_inline_banner["\x27]~i',(string)$content)) {
            return $content;
        }
        $banner = $this->render_affiliate_slot($post_id,'post_inline_banner','portal_context','');
        if (strpos((string)$banner,'ppar-affiliate-slot') === false) { return $content; }
        $paragraphs = substr_count(strtolower((string)$content),'</p>');
        if ($paragraphs < 1) { return $content."\n".$banner; }
        return $this->insert_after_paragraph((string)$content,$banner,min(2,$paragraphs));
    }
METHOD;
$from=<<<'OLD'
        $raw = (string)get_post_field('post_content',$post_id);
        if (has_shortcode($raw,'pp_affiliate_slot') ||
            has_shortcode($raw,'affiliate_portal_slot') ||
            has_shortcode($raw,'affiliate_rechner')) { return $content; }
        if (preg_match('~data-ppar-slot\s*=\s*["\x27]post_inline_banner["\x27]~i',(string)$content)) {
OLD;
$to=<<<'NEW'
        // Only an already rendered Amazon search banner satisfies this placement.
        // Unrelated product slots, calculators and manual shortcodes are not an opt-out.
        if (preg_match('~class\s*=\s*["\x27][^"\x27]*\bhdar-ci-amazon-slot\b[^"\x27]*["\x27]~i',(string)$content)) {
NEW;
$new=str_replace($from,$to,$old,$count);if($count!==1)throw new Exception('Replacement mismatch');
$banner='<div class="ppar-affiliate-slot hdar-ci-amazon-slot hdar-ci-amazon-slot-wide" data-ppar-slot="post_inline_banner"><a href="https://www.amazon.de/s?k=Modellbau&amp;tag=test-21">Modellbau</a></div>';
$stub=<<<'STUB'
public function is_enabled(){global $enabled;return $enabled;}
public function run($content){return $this->hdar_ci_article_empty_banner($content);}
public function render_affiliate_slot(...$args){global $render,$banner;return $render?$banner:'';}
public function insert_after_paragraph($content,$banner,$n){$p=0;for($i=0;$i<$n;$i++){$p=stripos($content,'</p>',$p)+4;}return substr($content,0,$p).$banner.substr($content,$p);}
STUB;
$cases=[['ordinary','',true],['calculator','[affiliate_rechner]',true],['manual_product','[pp_affiliate_slot type="post_bottom_products"]',true],['manual_other','[affiliate_portal_slot]',true],['existing_amazon','',true],['other_inline_slot','',true],['disabled','',false],['not_post','',false],['not_loop','',false],['not_main','',false],['admin','',false],['feed','',false],['preview','',false],['password','',false],['provider_off','',false],['explicit_opt_out','',false],['empty','',true],['no_post','',false]];
$results=[];foreach(['0.1.50'=>$old,'0.1.51'=>$new] as $v=>$method){$cls='HD'.str_replace('.','',$v);eval('class '.$cls.'{'.$stub.$method.'}');$r=new $cls();foreach($cases as [$case,$raw,$expected]){$enabled=$singular=$loop=$main=$render=true;$admin=$feed=$preview=$password=false;$post_id=101;$body='<p>One</p><p>Two</p><div class="product"><a href="https://www.amazon.de/dp/B000123456">Product</a></div>';
 switch($case){case 'existing_amazon':$body.=$banner;break;case 'other_inline_slot':$body.='<div class="ppar-affiliate-slot other" data-ppar-slot="post_inline_banner">Other partner</div>';break;case 'disabled':$enabled=false;break;case 'not_post':$singular=false;break;case 'not_loop':$loop=false;break;case 'not_main':$main=false;break;case 'admin':$admin=true;break;case 'feed':$feed=true;break;case 'preview':$preview=true;break;case 'password':$password=true;break;case 'provider_off':case 'explicit_opt_out':$render=false;break;case 'empty':$body='';break;case 'no_post':$post_id=0;break;}
 $out=$r->run($body);$n=substr_count($out,'hdar-ci-amazon-slot hdar-ci-amazon-slot-wide');$unchanged=$out===$body||str_replace($banner,'',$out)===$body||($case==='empty'&&trim($out)===$banner);$pass=$n===($expected?1:0)&&$unchanged;$results[]=['version'=>$v,'case'=>$case,'pass'=>$pass,'banner_count'=>$n,'existing_content_unchanged'=>$unchanged];}}
$summary=[];foreach($results as $r){$v=$r['version'];$summary[$v]??=['pass'=>0,'fail'=>0];$summary[$v][$r['pass']?'pass':'fail']++;}echo json_encode($summary)."\n";file_put_contents('/mnt/data/HOBBY_DEPOT_0151_BANNERREST_PRUEFBERICHT_20261209.json',json_encode(['scope'=>'Exact isolated empty-banner method from archived 0.1.50 with WordPress and central rendering simulated; no full WordPress, no live test','summary'=>$summary,'cases'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));file_put_contents('/mnt/data/amazon_work/hd_old_method.txt',$old);file_put_contents('/mnt/data/amazon_work/hd_new_method.txt',$new);assert($summary['0.1.51']['fail']===0);
