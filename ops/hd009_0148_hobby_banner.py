from pathlib import Path
import zipfile, json, hashlib, subprocess, re, tempfile
ROOT=Path("protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS/HD-009-AFFILIATE-ZENTRALE")
src=ROOT/"CURRENT.zip"
assert hashlib.sha256(src.read_bytes()).hexdigest()=="09d88ff09982a86630fb3adc9cd80e5ac88cc583644a1b12ad470d43ed2cd1f0"
out=Path("/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.48.zip")
router="affiliate-portal-router/hobby-depot-affiliate-router.php"
asset="affiliate-portal-router/assets/hdar-amazon-search-targets-v0143.json"
with zipfile.ZipFile(src) as z:
    assert z.testzip() is None
    infos=z.infolist(); data={i.filename:z.read(i) for i in infos}; comment=z.comment
old=data[router].decode()
owners=json.loads(data[asset])
assert len(owners)==381
a=old.index("    private function hdar_ci_search_target_v0143(")
b=old.index("    private function hdar_ci_amazon_banner(",a)
method=old[a:b]
assert "Existing article owner: use the already approved WordPress editorial" in method
# The existing catalogue is the only source of Amazon article topics.
# No article keyword, location, title fragment or free text can become the query.
x=method.index("        if($type==='post'){")
y=method.index("        }elseif($type==='category_archive'||$type==='page'){",x)
method=method[:x]+r'''        if($type==='post'){
            $id=absint($context['post_id']??0);
            if(!$id || get_post_status($id)!=='publish')return $review;
            $fallback=array('status'=>'ready','query'=>'Hobby-Ausrüstung','label'=>'Hobby-Ausrüstung','owner'=>'','banner_images'=>array());
            $terms=get_the_terms($id,'category');
            if(!is_wp_error($terms)&&is_array($terms)){
                foreach($terms as $term){
                    $slug=(string)$term->slug;
                    $name=html_entity_decode((string)$term->name,ENT_QUOTES|ENT_HTML5,'UTF-8');
                    if(isset($slugs[$slug])){
                        $candidate=$slugs[$slug]['owner'];
                        if(isset($names[$name])&&!isset($names[$name][$candidate])){
                            foreach($names[$name] as $alternative=>$unused)$found[$alternative]=true;
                            $found[$candidate]=true;
                        }elseif(count(explode('-', $slug))!==1 || $name===$slugs[$slug]['name']){
                            $found[$candidate]=true;
                        }
                    }elseif(isset($owners[$slug]) && $name===($owners[$slug]['title']??'')){
                        $found[$slug]=true;
                    }elseif(isset($names[$name]) && count($names[$name])===1){
                        $found[(string)key($names[$name])]=true;
                    }
                }
            }
            // Magazine/uncategorized or conflicting assignment: use only an
            // exact canonical hobby name in the article title to resolve it.
            // A longer nested name supersedes its shorter generic name.
            // An unresolved tie never authorizes an arbitrary hobby.
            if(count($found)!==1){
                $fold=static function($v){
                    $v=remove_accents(html_entity_decode((string)$v,ENT_QUOTES|ENT_HTML5,'UTF-8'));
                    $v=function_exists('mb_strtolower')?mb_strtolower($v,'UTF-8'):strtolower($v);
                    $v=str_replace('ß','ss',$v);
                    return trim(preg_replace('~[^\p{L}\p{N}]+~u',' ',$v));
                };
                $title=' '.$fold(wp_strip_all_tags((string)get_the_title($id))).' ';
                $hits=array();
                foreach($owners as $key=>$row){
                    if($found&&!isset($found[$key]))continue;
                    $label=$fold($row['title']??'');
                    if($label!==''&&strpos($title,' '.$label.' ')!==false)$hits[$key]=$label;
                }
                $specific=$hits;
                foreach($hits as $key=>$label){
                    foreach($hits as $other=>$longer){
                        if($key!==$other&&$label!==$longer&&strpos(' '.$longer.' ',' '.$label.' ')!==false){
                            unset($specific[$key]);break;
                        }
                    }
                }
                if(count($specific)!==1)return $fallback;
                $found=array((string)key($specific)=>true);
            }
            $owner=(string)key($found);
            $hobby=trim((string)($owners[$owner]['title']??''));
            if($hobby==='')return $fallback;
            return array('status'=>'ready','query'=>$hobby,'label'=>$hobby,'owner'=>$owner,'banner_images'=>$owners[$owner]['banner_images']??array());
''' + method[y:]
x=method.index("        if($type==='post'){",method.index("        $query=trim((string)($owners[$owner]['query']??''));"))
y=method.index("        return array('status'=>'ready','query'=>$query,'label'=>$query,'owner'=>$owner,'banner_images'",x)
method=method[:x]+method[y:]
assert "get_post_meta(" not in method
new=old[:a]+method+old[b:]
# Keep original visual/photo hierarchy; if missing, use the actual article
# photograph or the existing text creative, rather than suppressing the ad.
start=new.index("    private function hdar_ci_amazon_banner(")
end=new.index("    private function get_content_context(",start)
renderer=new[start:end]
anchor="            if($photo==='')return '';\n        }"
assert renderer.count(anchor)==1
renderer=renderer.replace(anchor,"""            if($photo==='' && $post_id>0 && function_exists('get_the_post_thumbnail_url')){
                $photo=(string)get_the_post_thumbnail_url($post_id,'large');
            }
        }""",1)
new=new[:start]+renderer+new[end:]
assert "Version: 0.1.47" in new
new=new.replace("0.1.47","0.1.48")
data[router]=new.encode()
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with zipfile.ZipFile(src) as original,zipfile.ZipFile(out) as candidate:
    assert candidate.testzip() is None
    assert candidate.namelist()==original.namelist()
    assert [n for n in candidate.namelist() if candidate.read(n)!=original.read(n)]==[router]
    with tempfile.TemporaryDirectory() as d:
        path=Path(d)
        candidate.extractall(path)
        phps=[n for n in candidate.namelist() if n.endswith(".php")]
        for n in phps:subprocess.run(["php","-l",str(path/n)],check=True,stdout=subprocess.DEVNULL)
        # Execute both actual methods from the completed plugin with minimal
        # WordPress stubs. The real original catalogue and assets are used.
        pre=r'''<?php
error_reporting(E_ALL);
set_error_handler(function($errno,$msg){throw new Exception($msg);});
function absint($v){return abs((int)$v);}
function get_post_status($id){return $GLOBALS['status'];}
function get_the_terms($id,$tax){return $GLOBALS['terms'];}
function get_the_title($id){return $GLOBALS['title'];}
function is_wp_error($v){return false;}
function remove_accents($v){return strtr($v,['ä'=>'a','ö'=>'o','ü'=>'u','Ä'=>'A','Ö'=>'O','Ü'=>'U','ß'=>'ss','é'=>'e','è'=>'e']);}
function wp_strip_all_tags($v){return strip_tags($v);}
function sanitize_key($v){return preg_replace('/[^a-z0-9_-]/','',strtolower($v));}
function sanitize_text_field($v){return trim(strip_tags($v));}
function sanitize_title($v){return sanitize_key(str_replace(' ','-',remove_accents($v)));}
function get_the_post_thumbnail_url($id,$size){return $GLOBALS['photo'];}
function wp_parse_url($v,$part){return parse_url($v,$part);}
function plugin_dir_path($f){return dirname($f).'/';}
function plugins_url($v,$f=null){return 'https://example.test/plugins/'.$v;}
function esc_url($v){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
function esc_attr($v){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
function esc_html($v){return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
class HDAR_Amazon_Start{static function launch_active(){return true;}}
class Probe{
 public function target($ctx){return $this->hdar_ci_search_target_v0143($ctx);}
 public function banner($ctx){return $this->hdar_ci_amazon_banner($ctx,'post_inline_banner',1);}
 private function is_enabled(){return true;}
 private function provider_channel_pause_gate($p){return true;}
 private function overview_wide_banner_slot($p){return false;}
 private function hdar_ci_banner_world($a,$b){return '';}
 private function hdar_ci_category_photo_meta($a){return [];}
 private function amazon_settings(){return ['enabled'=>true,'tracking_id'=>'fixture-21'];}
 private function amazon_tracking_id_valid($tag){return $tag==='fixture-21';}
'''
        post=r'''
}
function ck($v,$msg){if(!$v)throw new Exception($msg);}
function term($s,$n){return (object)['slug'=>$s,'name'=>$n,'term_id'=>1];}
function expect($probe,$ctx,$topic,$why){
 $t=$probe->target($ctx);
 ck($t['status']==='ready'&&$t['query']===$topic&&$t['label']===$topic,$why.' '.json_encode($t,JSON_UNESCAPED_UNICODE));
}
function expect_banner($probe,$ctx,$topic,$why){
 $html=$probe->banner($ctx);
 ck(strpos($html,'https://www.amazon.de/s?k='.rawurlencode($topic).'&amp;tag=fixture-21')!==false,$why.' URL '.$html);
 ck(strpos($html,'>'.esc_html($topic).'</strong>')!==false,$why.' label');
 ck(substr_count($html,'data-ppar-slot="post_inline_banner"')===1,$why.' one banner');
}
$owners=json_decode(file_get_contents(__DIR__.'/assets/hdar-amazon-search-targets-v0143.json'),true);
$probe=new Probe;
$ctx=['post_type'=>'post','post_id'=>1,'primary_name'=>'Irrelevant'];
$status='publish';$photo='https://example.test/article.jpg';$checks=0;
foreach($owners as $key=>$row){
 $title=$row['title'].' – regionale Kurse, Termine und Erfahrungen';
 foreach($row['leaves'] as $slug=>$name){
  $terms=[term($slug,$name)];
  expect($probe,$ctx,$row['title'],$key.'/'.$slug);$checks++;
 }
 $terms=[term($key,$row['title'])];
 expect($probe,$ctx,$row['title'],$key.' canonical');$checks++;
 expect_banner($probe,$ctx,$row['title'],$key.' actual render');$checks++;
 // Existing category and page behavior retained, including review-only.
 $p=$probe->target(['post_type'=>'page','primary_slug'=>$key]);
 ck($p['query']===trim($row['query']??''),$key.' existing page');$checks++;
}
$terms=[term('3d-bogenschiessen-einstieg-parcours','Einstieg & Parcours')];
foreach(['3D-Bogenschießen Frankfurt','3D Bogenschiessen Thüringen','3D-Bogenschießen frnkfurt','Wo kann ich 3D-Bogenschießen lernen?'] as $title){
 expect_banner($probe,$ctx,'3D-Bogenschießen','location / question');$checks++;
}
$terms=[term('airbrush-ausruestung','Anschaffung Airbrush')];
$title='Airbrush Absauganlage auswählen';
expect_banner($probe,$ctx,'Airbrush','uniform hobby rule replaces free keyword');$checks++;
$terms=[term('magazin','Magazin')];$title='3D-Bogenschießen Frankfurt';
expect_banner($probe,$ctx,'3D-Bogenschießen','magazine canonical match');$checks++;
$terms=[];$title='Ein allgemeiner Überblick ohne Hobbyname';$photo='';
expect_banner($probe,$ctx,'Hobby-Ausrüstung','neutral fallback, no photo');$checks++;
$terms=[term('airbrush-ausruestung','Anschaffung Airbrush'),term('magazin','Magazin')];
$title='Airbrush in Frankfurt';expect_banner($probe,$ctx,'Airbrush','extra magazine category');$checks++;
$terms=[term('airbrush-ausruestung','Anschaffung Airbrush'),term('3d-bogenschiessen-einstieg-parcours','Einstieg & Parcours')];
$title='Airbrush für Anfänger';expect_banner($probe,$ctx,'Airbrush','resolve competing owners by canonical title');$checks++;
$title='Airbrush und 3D-Bogenschießen';expect_banner($probe,$ctx,'Hobby-Ausrüstung','ambiguous without arbitrary choice');$checks++;
$status='draft';ck($probe->target($ctx)['status']==='review','draft stays hidden');$checks++;
echo "PASS actual PHP checks: ".$checks." / 381 canonical hobbies\n";
'''
        m0=new.index("    private function hdar_ci_search_target_v0143(")
        m1=new.index("    private function hdar_ci_amazon_banner(",m0)
        m2=new.index("    private function get_content_context(",m1)
        test=path/router
        test=test.parent/"qa_0148.php"
        test.write_text(pre+new[m0:m1]+new[m1:m2]+post)
        result=subprocess.run(["php",str(test)],check=True,text=True,capture_output=True)
        print(result.stdout)
        report={"status":"PASS","version":"0.1.48","hobbies":len(owners),"php_files":len(phps),"test_output":result.stdout.strip(),"changed_files":[router],"source_sha256":hashlib.sha256(src.read_bytes()).hexdigest(),"candidate_sha256":hashlib.sha256(out.read_bytes()).hexdigest(),"live":"OFFEN"}
        Path("/tmp/HD009_0148_TEST.json").write_text(json.dumps(report,ensure_ascii=False,indent=2))
        print(json.dumps(report,ensure_ascii=False))
