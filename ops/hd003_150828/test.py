from pathlib import Path
import zipfile,re,hashlib,subprocess
a=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.45.zip')
assert hashlib.sha256(a.read_bytes()).hexdigest()=='11a23dfdffd0747f95b5f8223ea805add65115bb927bff36d0f6a6ae1245b17a'
with zipfile.ZipFile(a) as z:
 z.extractall('/tmp/hd003_150828')
 source=z.read('affiliate-portal-router/hobby-depot-affiliate-router.php').decode()
 native_css=z.read('affiliate-portal-router/assets/hdar-amazon-start.css').decode()
 Path('/tmp/hd003-native-amazon.css').write_text(native_css)
def method(name):
 m=re.search(r'^    (?:private|public|protected) function '+name+r'\(',source,re.M)
 assert m,name
 e=re.search(r'^    (?:private|public|protected) function ',source[m.end():],re.M)
 return source[m.start():m.end()+e.start()] if e else source[m.start():]
native=r'''<?php
class HDAR_Amazon_Start {static function launch_active(){return true;}}
class OriginalHD009Banner {
 TARGET
 RENDER
 private function is_enabled(){return true;}
 public function provider_channel_pause_gate($p){return true;}
 private function amazon_settings(){return ['enabled'=>true,'tracking_id'=>'fixture-21'];}
 private function amazon_tracking_id_valid($tag){return $tag==='fixture-21';}
 private function overview_wide_banner_slot($v){return false;}
 private function hdar_ci_banner_world($v,$r){return '';}
 private function hdar_ci_category_photo_meta($v){return [];}
 public function target($v){return $this->hdar_ci_search_target_v0143($v);}
 public function banner($v){return $this->hdar_ci_amazon_banner($v,'post_inline_banner',$v['post_id']);}
}
'''.replace('TARGET',method('hdar_ci_search_target_v0143')).replace('RENDER',method('hdar_ci_amazon_banner'))
Path('/tmp/hd003_150828/affiliate-portal-router/qa_native.php').write_text(native)
source=Path('/tmp/hd009_0147/affiliate-portal-router/hobby-depot-affiliate-router.php').read_text()
Path('/tmp/hd009_0147/affiliate-portal-router/qa_native.php').write_text(native.replace('class HDAR_Amazon_Start {static function launch_active(){return true;}}','').replace('OriginalHD009Banner','CorrectedHD009Banner').replace(native[native.index('    private function hdar_ci_search_target_v0143('):native.index('    private function hdar_ci_amazon_banner(')],method('hdar_ci_search_target_v0143')))
# Use only the original test suite already saved, with the 824 known shortcode order.
t=Path('ops/hd003_150817_source/test.php').read_text().replace('/tmp/hd003_150817/','/tmp/hd003_150828/').replace("['post_bottom_products','post_inline_banner']","['post_inline_banner','post_bottom_products']")
# Test function signature supports both URL components and the original full parse.
t=t.replace("function get_post_meta($id,$key,$single){return", "function get_post_meta($id,$key,$single){if($key==='_yoast_wpseo_focuskw'||$key==='_pserc_system4_target_keyword')return $GLOBALS['kw'][$id][$key]??'';return")
t=t.replace('function wp_parse_url($s,$c){return parse_url($s,$c);}', 'function wp_parse_url($s,$c=-1){return parse_url($s,$c);}')
extra=r'''
define('WP_PLUGIN_DIR','/tmp/hd003_150828');
function sanitize_key($v){return preg_replace('/[^a-z0-9_-]/','',strtolower($v));}
function sanitize_text_field($v){return trim(strip_tags($v));}
function sanitize_title($v){return sanitize_key(str_replace(' ','-',$v));}
function absint($v){return abs((int)$v);}
function is_wp_error($v){return false;}
function get_ancestors($id,$tax){return [];}
function get_the_terms($id,$tax){return $GLOBALS['terms'];}
function plugin_dir_path($v){return dirname($v).'/';}
function plugins_url($v,$f=null){return 'https://hobby-depot.de/wp-content/plugins/'.($f?basename(dirname($f)).'/':'').$v;}
require '/tmp/hd003_150828/affiliate-portal-router/qa_native.php';
$terms=[(object)['term_id'=>123,'slug'=>'airbrush-ausruestung','name'=>'Anschaffung Airbrush']];
$ctx=['post_type'=>'post','post_id'=>1,'primary_name'=>'Anschaffung Airbrush','title'=>'Airbrush Absauganlage für den Hobbyarbeitsplatz auswählen','target_keyword'=>'airbrush absauganlage'];
$native=new OriginalHD009Banner;
$target=$native->target($ctx);
check($target['query']==='Airbrushpistolen'&&$target['label']==='Airbrushpistolen','REPRODUCED original affiliate 0.1.45 ignores article keyword and uses owner target');
$ctx2=$ctx;$ctx2['title']='Airbrush Sets für den Modellbau auswählen';$ctx2['target_keyword']='airbrush modellbau set';
check($native->target($ctx2)===$target,'different article intent in same category gets identical original banner target');
$original=$native->banner($ctx);
check(str_contains($original,'https://www.amazon.de/s?k=Airbrushpistolen&amp;tag=fixture-21'),'actual original PHP emits wrong Amazon destination with intact tracking');
check(str_contains($original,'hdar-ci-title')&&str_contains($original,'Airbrushpistolen</strong>'),'actual original PHP emits the same wrong visible label');
$reformatted=hd003_article_hab_amazon_layout_v150828($original,$p);
check(str_contains($reformatted,'class="hd-article-hab-amazon-v150828"'),'actual native ad receives Hab structure');
preg_match('~href="([^"]+)"~',$original,$a);preg_match('~href="([^"]+)"~',$reformatted,$b);
check($a[1]===$b[1],'exact original affiliate URL and tag preserved, no second assignment in design');
check(str_contains($reformatted,'Airbrushpistolen</strong>'),'source title preserved; no cosmetic masking of the assignment defect');
check(str_contains($reformatted,'hd-hab-banner-image-v150828" src="https://hobby-depot.de/wp-content/uploads/a.jpg"'),'Hab actual article image reused');
check(str_contains($reformatted,'amazon-wordmark-hab-original.svg')&&substr_count($reformatted,'<a ')===1,'original Hab wordmark and one clickable block');
check(str_contains($reformatted,'Anzeige')&&str_contains($reformatted,'rel="sponsored nofollow noopener noreferrer"'),'advertising disclosure and rel preserved');
check(!str_contains($reformatted,'hdar-ci-amazon-arrow')&&!str_contains($reformatted,'hdar-ci-button'),'old orange overlay removed');
check(hd003_article_hab_amazon_layout_v150828($banner,$p)===$banner,'non-house/native external ads unchanged');
$foreign=str_replace('www.amazon.de','amazon.de.example.org',$original);
check(hd003_article_hab_amazon_layout_v150828($foreign,$p)===$foreign,'foreign host never relabeled Amazon');
check(hd003_article_hab_amazon_layout_v150828($reformatted,$p)===$reformatted,'reformat idempotent');
check(hd003_article_hab_amazon_layout_v150828('',$p)==='','no banner fabricated');
$no_image=hd003_article_hab_amazon_layout_v150828($original,new WP_Post(3));
check(!str_contains($no_image,'class="hd-hab-banner-image-v150828"')&&str_contains($no_image,'amazon-wordmark-hab-original.svg'),'missing photo no unrelated substitute');
$terms=[(object)['term_id'=>123,'slug'=>'airbrush-ausruestung','name'=>'Anschaffung Airbrush'],(object)['term_id'=>125,'slug'=>'unknown','name'=>'Unbekannt']];
check($native->target($ctx)['status']==='review','original central ambiguity rule preserved');
require '/tmp/hd009_0147/affiliate-portal-router/qa_native.php';
$fixed=new CorrectedHD009Banner;
$terms=[(object)['term_id'=>123,'slug'=>'airbrush-ausruestung','name'=>'Anschaffung Airbrush']];
$kw=[1=>['_yoast_wpseo_focuskw'=>'airbrush absauganlage']];
$titles[1]='Airbrush Absauganlage für den Hobbyarbeitsplatz auswählen';
$correct=$fixed->target($ctx);
check($correct['query']==='airbrush absauganlage'&&$correct['label']==='airbrush absauganlage','correct exact original editorial keyword');
$correct_html=$fixed->banner($ctx);
check(str_contains($correct_html,'k=airbrush%20absauganlage&amp;tag=fixture-21')&&!str_contains($correct_html,'Airbrushpistolen</strong>'),'correct actual Amazon URL, tracking and label');
$titles[1]='Airbrush Sets für den Modellbau auswählen';$kw[1]['_yoast_wpseo_focuskw']='airbrush modellbau set';
check($fixed->target($ctx)['query']==='airbrush modellbau set','same category different article exact search');
$titles[1]='Airbrush Absauganlage für den Hobbyarbeitsplatz auswählen';$kw[1]['_yoast_wpseo_focuskw']='kinder rucksack';
check($fixed->target($ctx)['status']==='review','unrelated keyword rejected');
$kw[1]['_yoast_wpseo_focuskw']='';$kw[1]['_pserc_system4_target_keyword']='airbrush absauganlage';
check($fixed->target($ctx)['query']==='airbrush absauganlage','existing import metadata fallback');
$kw[1]=[];check($fixed->target($ctx)['status']==='review','missing keyword no broad fallback');
$titles[1]='Airbrushpistolen auswählen';check($fixed->target($ctx)['query']==='Airbrushpistolen','explicit matching approved product family preserved');
$titles[1]='Wie reinigt man eine Airbrush?';$kw[1]['_yoast_wpseo_focuskw']='airbrush reinigen';
check($fixed->target($ctx)['status']==='review','informational keyword no unrelated ad');
$category=['post_type'=>'category_archive','primary_slug'=>'airbrush-ausruestung'];
check($fixed->target($category)===$native->target($category),'category target unchanged');
$terms[]=(object)['term_id'=>125,'slug'=>'unknown','name'=>'Unbekannt'];
check($fixed->target($ctx)['status']==='review','ambiguous owner still blocked');
$terms=[(object)['term_id'=>123,'slug'=>'airbrush-ausruestung','name'=>'Anschaffung Airbrush']];
$titles[1]='Airbrush Absauganlage für den Hobbyarbeitsplatz auswählen';$kw[1]['_yoast_wpseo_focuskw']='airbrush absauganlage';
$same=[2,3];$search=[];$sc=[];$slots=[];$editor=false;
$html=hd003_hab_article_content_v150804($body.$prod.$correct_html);
check(str_contains($html,$prod)&&str_contains($html,'hd-article-hab-amazon-v150828')&&$sc===[],'complete article renderer: native products unchanged and banner transferred once');
check(substr_count($html,'data-ppar-slot="post_inline_banner"')===1,'single actual banner across article and sidebar');
check(strpos($html,'hd-article-related-v150817')<strpos($html,'hd-article-hab-amazon-v150828'),'sidebar section order retained');
'''
t=t.replace('ob_start();hd003_article_hero_style_v150789();',extra+'\nob_start();hd003_article_hero_style_v150789();')
Path('/tmp/hd003-828-qa.php').write_text(t)
subprocess.run(['php','/tmp/hd003-828-qa.php'],check=True)
