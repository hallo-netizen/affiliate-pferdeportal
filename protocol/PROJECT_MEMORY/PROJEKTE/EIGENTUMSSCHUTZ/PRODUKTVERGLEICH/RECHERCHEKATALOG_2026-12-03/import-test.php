<?php
error_reporting(E_ALL);define('ABSPATH',__DIR__);$GLOBALS['admin']=false;$GLOBALS['host']='hab-und-bewahr.de';$GLOBALS['can']=true;$GLOBALS['hooks']=[];$GLOBALS['calls']=[];$GLOBALS['scenario']='normal';$GLOBALS['cred']=true;
function is_admin(){return $GLOBALS['admin'];}function current_user_can($c){return $GLOBALS['can']&&$c==='manage_options';}function add_action($n,$cb){$GLOBALS['hooks'][$n]=$cb;}function wp_parse_url($u,$p){return parse_url($u,$p);}function home_url(){return 'https://'.$GLOBALS['host'];}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}function esc_attr($s){return esc_html($s);}function esc_textarea($s){return esc_html($s);}function esc_url($s){return esc_html($s);}function admin_url($s){return 'https://hab-und-bewahr.de/wp-admin/'.$s;}function wp_nonce_url($url,$action){return $url.'&nonce=fixture';}function wp_nonce_field($action){echo '<input type="hidden" name="nonce" value="fixture">';}function submit_button($s){echo '<button>'.esc_html($s).'</button>';}
function add_menu_page(...$args){$GLOBALS['menu']=$args;}function wp_unslash($s){return $s;}function get_posts($x){return [(object)['ID'=>61,'post_title'=>'Fenstersicherungen']];}function get_terms($x){return [(object)['term_id'=>51,'name'=>'Tresore & Kassetten']];}
class PSTE_Credentials {static function resolve(){if(!$GLOBALS['cred'])throw new Exception('secret');return ['login'=>'test-login','password'=>'test-password'];}}
class DB {public $options='wp_options',$last_error='',$rows=[],$reads=0,$writes=0,$race=false,$failSave=false,$failReserve=false,$afterRemote=false;function prepare($sql,...$p){return [$sql,$p];}function get_var($q){$this->reads++;if(!in_array($q[1][0],[PV_Research_Pilot::KEY,PV_Research_Pilot::MARKET_KEY,PV_Research_Pilot::GROUP_KEY,PV_Workspace::KEY],true))throw new Exception('foreign read');return $this->rows[$q[1][0]]??null;}function query($q){$this->writes++;[$sql,$p]=$q;if(str_starts_with($sql,'INSERT IGNORE')){if($p[0]!==PV_Workspace::KEY)throw new Exception('foreign insert');if($this->failReserve)return false;if(isset($this->rows[$p[0]])||$this->race)return 0;$this->rows[$p[0]]=$p[1];return 1;}if(str_starts_with($sql,'UPDATE')){if($p[1]!==PV_Workspace::KEY)throw new Exception('foreign update');if(($this->rows[$p[1]]??null)!==$p[2]||$this->failReserve||($this->afterRemote&&$this->failSave)||$this->race)return 0;$this->rows[$p[1]]=$p[0];return 1;}throw new Exception('foreign SQL');}}
$GLOBALS['wpdb']=new DB;
function is_wp_error($r){return $r===false;}function wp_remote_retrieve_response_code($r){return $r['code'];}function wp_remote_retrieve_body($r){return $r['body'];}
function item($kw,$volume=0){return ['keyword'=>$kw,'keyword_info'=>['search_volume'=>$volume,'cpc'=>0.23,'competition'=>0.4,'monthly_searches'=>array_map(fn($m)=>['year'=>2026,'month'=>$m,'search_volume'=>100+$m],range(1,10))],'keyword_properties'=>['keyword_difficulty'=>15],'search_intent_info'=>['main_intent'=>'commercial']];}
function wp_remote_post($url,$args){$GLOBALS['calls'][]=[$url,$args];$GLOBALS['wpdb']->afterRemote=true;$p=json_decode($args['body'],true)[0];$rows=[];if(str_contains($url,'keyword_ideas')){$rows=[item($p['keywords'][0].' test',100),item('unrelated ikea test',9000),item($p['keywords'][0].' vergleich',200)];$rows=array_slice($rows,0,$p['limit']);}else foreach($p['keywords'] as $i=>$t)$rows[]=item($t,$i===0?0:100+$i);$cost=.012+.00012*count($rows);switch($GLOBALS['scenario']){case 'timeout':return false;case 'missing':array_splice($rows,0,1);$cost-=.00012;break;case 'empty':$rows=[];$cost=.012;break;case 'foreign':$rows[0]['keyword']='tapo c425';break;case 'duplicate':$rows[1]=$rows[0];break;case 'cost':$cost=.1;break;case 'invalid':return ['code'=>200,'body'=>'not json'];}return ['code'=>200,'body'=>json_encode(['status_code'=>20000,'tasks'=>[['id'=>'fixture-task-'.count($GLOBALS['calls']),'status_code'=>20000,'cost'=>$cost,'result'=>[['items_count'=>count($rows),'items'=>$rows]]]]])];}
require $argv[1];
$count=0;function ck($b,$s){global $count;if(!$b)throw new RuntimeException('FAIL '.$s);echo 'PASS '.(++$count).' '.$s.PHP_EOL;}
ck(!$GLOBALS['hooks']&&!$GLOBALS['wpdb']->reads&&!$GLOBALS['wpdb']->writes&&!$GLOBALS['calls']&&!class_exists('PV_Workspace',false),'frontend: no hooks, reads, writes, requests or workspace load');
$GLOBALS['admin']=true;PV_Research_Pilot::boot();ck(count($GLOBALS['hooks'])===7&&!isset($GLOBALS['hooks']['admin_post_pv_group_run'],$GLOBALS['hooks']['admin_post_pv_market_run'],$GLOBALS['hooks']['admin_post_pv_research_run']),'only new generic paid path, four legacy exports retained');PV_Research_Pilot::menu();ck($GLOBALS['menu'][1]==='Produktvergleich'&&$GLOBALS['menu'][3]==='pv-research-pilot','top-level menu unchanged');
$raw=file_get_contents($argv[2]);$supp=file_get_contents($argv[3]);
function reset_case($scenario='normal'){$GLOBALS['wpdb']=new DB;$GLOBALS['wpdb']->rows=[PV_Research_Pilot::KEY=>$GLOBALS['raw'],PV_Research_Pilot::MARKET_KEY=>$GLOBALS['supp']];$GLOBALS['host']='hab-und-bewahr.de';$GLOBALS['can']=true;$GLOBALS['calls']=[];$GLOBALS['cred']=true;$GLOBALS['scenario']=$scenario;}
function state(){return PV_Workspace::read()[0];}function untouched(){return $GLOBALS['wpdb']->rows[PV_Research_Pilot::KEY]===$GLOBALS['raw']&&$GLOBALS['wpdb']->rows[PV_Research_Pilot::MARKET_KEY]===$GLOBALS['supp'];}
function reject($f,$reason){try{$f();throw new LogicException('not rejected');}catch(RuntimeException $e){ck($e->getMessage()===$reason,$reason);}}
function budget($monthly=500000,$run=25000){PV_Workspace::settings(['monthly_micros'=>$monthly,'run_micros'=>$run,'task_micros'=>12000,'item_micros'=>120]);}
function execute($mode='measure',$group='all',$approved=true){$p=PV_Workspace::preview($mode,$group);return PV_Workspace::run($mode,$group,PV_Workspace::planToken($p),$approved);}
function group($name,$seed,$models,$needs='',$comparisons=''){$g=PV_Workspace::fromFields($name,$seed,['model'=>$models,'need'=>$needs,'comparison'=>$comparisons],null);PV_Workspace::saveGroup($g);return 'g_'.substr(hash('sha256',strtolower($name)),0,24);}
function mutate($f){$s=state();$f($s);$GLOBALS['wpdb']->rows[PV_Workspace::KEY]=json_encode($s,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}

// Metadata/structure fixture uses the existing Hab category-owner keys, not a fictional live export.
define('ARRAY_A','ARRAY_A');
function get_taxonomies($a,$b){return ['category'=>'category','product_cat'=>'product_cat'];}
class InventoryDB extends DB {
 public $term_taxonomy='wp_term_taxonomy',$terms='wp_terms',$posts='wp_posts',$termmeta='wp_termmeta',$postmeta='wp_postmeta',$catalog=[],$pages=[],$termMeta=[],$postMeta=[],$scanReads=0,$scanFail=false;
 function get_results($q,$type){$this->scanReads++;[$sql,$p]=$q;if($this->scanFail){$this->last_error='fixture failure';return null;}
  if(str_contains($sql,'JOIN wp_terms')){$rows=$this->catalog;$cursor=$p[0];$limit=end($p);return array_slice(array_values(array_filter($rows,fn($r)=>$r['cursor_id']>$cursor&&in_array($r['source'],array_slice($p,1,-1),true))),0,$limit);}
  if(str_contains($sql,'FROM wp_posts WHERE'))return array_slice(array_values(array_filter($this->pages,fn($r)=>$r['cursor_id']>$p[0])),0,end($p));
  if(str_contains($sql,'FROM wp_termmeta')||str_contains($sql,'FROM wp_postmeta')){$meta=str_contains($sql,'FROM wp_termmeta')?$this->termMeta:$this->postMeta;return array_slice(array_values(array_filter($meta,fn($r)=>in_array($r['object_id'],array_slice($p,0,-1),true)&&in_array($r['meta_key'],array_slice($p,0,-1),true))),0,end($p));}
  throw new Exception('foreign query');
 }
}
$live=json_decode(file_get_contents($argv[4]),true,64,JSON_THROW_ON_ERROR);
function actual($n=1200){global $live;reset_case();$db=new InventoryDB;$db->rows=$GLOBALS['wpdb']->rows;$db->rows[PV_Workspace::KEY]=json_encode($live['workspace'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);$GLOBALS['wpdb']=$db;
 for($i=1;$i<=$n;$i++)$db->catalog[]=['cursor_id'=>$i,'object_id'=>$i,'parent_id'=>0,'source'=>'category','label'=>$i===1?'Eigenständige Rauchwarnmelder':('Sachthema '.$i)];
 foreach([[1,0,'R1'],[2,1,'R2'],[3,2,'R3'],[4,0,'Weitere Seite']] as [$id,$parent,$label])$db->pages[]=['cursor_id'=>$id,'object_id'=>$id,'parent_id'=>$parent,'source'=>'page','label'=>$label];
 foreach([1=>'r1',2=>'r2',3=>'r3'] as $id=>$v)$db->postMeta[]=['object_id'=>$id,'meta_key'=>'_apkw_target_node_id','meta_value'=>$v];
 foreach([1,2,3,4,5] as $id)if($id<=$n){$m=['_apkw_target_node_id'=>'c'.$id,'_apkw_target_pillar'=>$id===3?'editorial':'product','_apkw_target_active'=>$id===4?'0':'1','_apkw_parent_concept_id'=>$id===5?'unknown':'r3'];foreach($m as $k=>$v)$db->termMeta[]=['object_id'=>$id,'meta_key'=>$k,'meta_value'=>$v];}return $db;
}
function nextwork(){return PV_Workspace::nextWork(state(),PV_Workspace::legacy());}
function nextgo($approved=true){$p=nextwork();return PV_Workspace::continueWork(PV_Workspace::planToken($p),$approved);}
function html($get=[]){$_GET=$get;ob_start();PV_Research_Pilot::page();return ob_get_clean();}
$db=actual(0);$initial=state();$baseRows=$db->rows;$batch=file_get_contents($argv[5]);$batches=json_decode(file_get_contents($argv[6]),true,64,JSON_THROW_ON_ERROR);
PV_Workspace::import($batch);$s=state();ck(count(PV_Workspace::groups($s))===16,'12 new topics plus 4 old groups in unchanged 0.6.0');
foreach($initial['groups'] as $id=>$g)ck($s['groups'][$id]===$g,'existing group unchanged '.$g['profile']['group']);
$check=$s;$check['groups']=$initial['groups'];ck($check===$initial&&untouched(),'inventory, observations, costs, budget and all old report bytes unchanged');
ck(count($GLOBALS['calls'])===0,'import has no paid requests');
$before=$db->rows;$writes=$db->writes;PV_Workspace::import($batch);ck($before===$db->rows&&$writes===$db->writes,'repeat import does not write or order');
$p=nextwork();ck($p['kind']==='research'&&$p['plan']['mode']==='measure'&&count($p['plan']['keywords'])===24&&$p['plan']['estimated_micros']===14880,'same automatic planner batches 24 new terms at estimated 0.01488 USD');
$terms=array_keys($initial['observations']);ck(!array_intersect($p['plan']['keywords'],$terms),'none of 22 previous observations ordered again');
$exp=PV_Workspace::exportData();ck(count($exp['editorial_preparation'])===16&&!$exp['publish_allowed']&&!array_filter($exp['editorial_preparation'],fn($e)=>$e['handoff_allowed']),'no invented article handoff');
$bad=json_decode($batch,true);$bad['groups'][0]['profile']['portal']='wrong';reject(fn()=>PV_Workspace::import(json_encode($bad)),'GRUPPENKONTEXT');ck($db->rows===$before,'bad context unchanged');
$bad=json_decode($batch,true);$bad['groups'][0]['profile']['signals']['topic_context']['terms']=['tapo c425'];reject(fn()=>PV_Workspace::import(json_encode($bad)),'BEGRIFF_IN_MEHREREN_GRUPPEN');ck($db->rows===$before,'cross-group duplicate rejected without change');
$bad=json_decode($batch,true);$bad['groups'][]=$bad['groups'][0];reject(fn()=>PV_Workspace::import(json_encode($bad)),'IMPORT_FORMAT');
foreach($batches as $n=>$b){$db=actual(0);$initial=state();PV_Workspace::import(json_encode($b,JSON_UNESCAPED_UNICODE));ck(count(PV_Workspace::groups(state()))===4+count($b['groups'])&&!$GLOBALS['calls'],'independent batch '.($n+1).' accepted by same plugin');}
$db=actual(0);$initial=state();foreach(array_slice($batches,0,8) as $b)PV_Workspace::import(json_encode($b,JSON_UNESCAPED_UNICODE));ck(count(PV_Workspace::groups(state()))===100,'100 active group limit respected with actual inventory');
echo '100_GROUP_STATE_BYTES '.strlen($db->rows[PV_Workspace::KEY]).PHP_EOL;
$before=$db->rows;reject(fn()=>PV_Workspace::import(json_encode($batches[8],JSON_UNESCAPED_UNICODE)),'GRUPPENGRENZE');ck($db->rows===$before&&!$GLOBALS['calls'],'over-limit blocked; no state corruption or purchase');
$p=nextwork();ck($p['kind']==='research'&&count($p['plan']['keywords'])<=60&&$p['plan']['estimated_micros']<=25000,'bounded planner at group cap');
echo 'TOTAL '.$count.' PASS'.PHP_EOL;
