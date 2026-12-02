<?php
// Only run against extracted, unmodified original source files, in CLI.
if(PHP_SAPI!=='cli')exit(1);
$dir=$argv[1];define('ABSPATH',__DIR__);define('PSTE_DIR',$dir.'/');define('PSTE_RESEARCH_PARKED_PREFIX','fixture_');
$GLOBALS['opts']=[];$GLOBALS['reads']=0;$GLOBALS['writes']=0;$GLOBALS['network']=0;
function wp_json_encode($v,$flags=0){return json_encode($v,$flags);}
function get_option($key,$default=false){$GLOBALS['reads']++;return $GLOBALS['opts'][$key]??$default;}
function update_option(...$x){$GLOBALS['writes']++;throw new RuntimeException('Unexpected write');}
function delete_option(...$x){$GLOBALS['writes']++;throw new RuntimeException('Unexpected deletion');}
function wp_remote_request(...$x){$GLOBALS['network']++;throw new RuntimeException('Unexpected network');}
function canonical($v){if(!is_array($v)||$v===[])return $v;if(array_is_list($v))return array_map('canonical',$v);ksort($v,SORT_STRING);foreach($v as $k=>$x)$v[$k]=canonical($x);return $v;}
function seal($v){unset($v['sha256']);$v['sha256']=hash('sha256',json_encode(canonical($v),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION));return $v;}
function check($b,$s){if(!$b)throw new RuntimeException('FAIL '.$s);echo "PASS $s\n";}
require $dir.'/includes/class-pste-storage-codec.php';require $dir.'/includes/class-pste-research-archive.php';require $dir.'/includes/class-pste-article-type-extension-registry.php';
$id='11111111-2222-3333-4444-555555555555';$key='fixture_'.$id;
$job=['job_uuid'=>$id,'synthetic'=>true,'items'=>array_fill(0,100,['keyword'=>'synthetic test term','search_volume'=>10])];
$base=['contract'=>PSTE_Research_Archive::CONTRACT,'job_uuid'=>$id];
$GLOBALS['opts'][$key]=seal($base+['job'=>$job]);
check(PSTE_Research_Archive::get($id)['job']===$job && $GLOBALS['reads']===1,'legacy archived job read exactly once');
$pack=PSTE_Storage_Codec::packArray($job);check(is_array($pack),'fixture compressed');
$GLOBALS['opts'][$key]=seal($base+['job_codec'=>$pack['codec'],'job_blob_b64'=>$pack['blob_b64'],'job_sha256'=>$pack['sha256']]);
check(PSTE_Research_Archive::get($id)['job']===$job && $GLOBALS['reads']===2,'packed archived job read exactly once');
$GLOBALS['opts'][$key]['job_sha256']=str_repeat('0',64);$bad=$GLOBALS['opts'][$key];
try{PSTE_Research_Archive::get($id);throw new LogicException('corruption accepted');}catch(RuntimeException $e){check($e->getMessage()==='PSTE_RESEARCH_ARCHIVE_INVALID','corrupt record rejected');}
check($GLOBALS['opts'][$key]===$bad,'corrupt original remains unchanged');
check(PSTE_Research_Archive::get('99999999-2222-3333-4444-555555555555')===null,'missing job not reconstructed');
$manifest=PSTE_Article_Type_Extension_Registry::verifiedManifest();$expected=$argv[2]??'';check($expected==='valid'?$manifest['ok']===true:(!$manifest['ok']&&in_array('PSTE_EXTENSION_MANIFEST_MISSING',$manifest['reason_codes'],true)), 'bundled manifest expected state '.$expected);
check(PSTE_Article_Type_Extension_Registry::extension('Produktvergleich')===[],'new type not in signed original manifest');
check($GLOBALS['writes']===0&&$GLOBALS['network']===0,'no original writes or network');
