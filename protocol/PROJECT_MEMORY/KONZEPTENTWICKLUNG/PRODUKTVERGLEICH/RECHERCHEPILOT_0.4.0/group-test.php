<?php
require __DIR__.'/demand.php';require __DIR__.'/identity.php';require __DIR__.'/comparison.php';
function loadJson($path){return json_decode(file_get_contents($path),true,64,JSON_THROW_ON_ERROR);}
function digest($v){return hash('sha256',json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));}
$n=0;function ck($b,$s){global $n;if(!$b)throw new RuntimeException('FAIL '.$s);echo 'PASS '.(++$n).' '.$s.PHP_EOL;}
function reject($f,$code){try{$f();throw new LogicException('not rejected '.$code);}catch(InvalidArgumentException $e){ck($e->getMessage()===$code,$code);}}
$r=loadJson($argv[1]);$s=loadJson($argv[2]);$cam=loadJson(__DIR__.'/market-profile.json');$profiles=loadJson(__DIR__.'/hab-group-profiles.json');$knowledge=loadJson(__DIR__.'/hab-group-knowledge.json');$ctx=['portal'=>'hab_und_bewahr','location'=>'Germany','language'=>'German'];$e=PV_Demand_Evidence::evaluate($r,$cam,$s);$camName=$cam['group'];$oldTerms=array_merge($r['requests'][1]['params']['keywords'],$s['request']['params']['keywords']);
$groups=[['profile'=>$cam,'terms'=>$oldTerms,'evidence'=>$e,'evidence_valid'=>true]];
foreach($profiles as $name=>$p)$groups[]=['profile'=>$p,'terms'=>array_merge(...array_column($p['signals'],'terms'))];
function batch($groups,$ctx,$budget=15000,$limit=30){return PV_Demand_Evidence::planGroupBatch($groups,$ctx,$limit,$budget,12000,120);}
$p=batch($groups,$ctx);ck(count($p['groups'])===3&&count($p['keywords'])===22,'three new groups, 22 phrases in one planned task');
ck(count($p['reused'][$camName])===16&&!array_intersect($p['keywords'],$oldTerms),'16 attempted camera queries excluded from paid request');
ck($p['estimated_max_micros']===14640,'one task base price, 22 items');ck(count($p['deferred'])===0,'all new groups fit budget');
ck($p===batch($groups,$ctx),'repeat same plan');$q=batch($groups,$ctx,12960);ck(count($q['groups'])===1&&count($q['keywords'])===8&&count($q['deferred'])===2,'bounded budget defers complete groups');
$q=batch($groups,$ctx,12000);ck($q['estimated_max_micros']===0&&count($q['keywords'])===0&&count($q['deferred'])===3,'no purchase without item budget');
$q=batch($groups,$ctx,15000,7);ck(count($q['groups'])===1&&count($q['keywords'])===6,'item cap and no split groups');
$x=$groups;$x[0]['evidence_valid']=false;reject(fn()=>batch($x,$ctx),'EVIDENCE_VALIDITY_REQUIRED');
$x=$groups;$x[1]['profile']['portal']='pferdeatelier';reject(fn()=>batch($x,$ctx),'CONTEXT_MISMATCH');
$x=$groups;$x[]=$x[1];reject(fn()=>batch($x,$ctx),'GROUP_INVALID');
$x=$groups;$x[1]['terms'][]='wrong unbound term';reject(fn()=>batch($x,$ctx),'UNBOUND_GROUP_TERM');
$x=$groups;$x[2]['profile']['signals']['duplicate']=['type'=>'context','scope'=>'fixture','terms'=>[$x[1]['terms'][0]]];$x[2]['terms'][]=$x[1]['terms'][0];reject(fn()=>batch($x,$ctx),'CROSS_GROUP_TERM');
$x=$groups;$x[0]['profile']['signals']['future']=['type'=>'model','scope'=>'model_family','terms'=>['new exact model']];$x[0]['terms'][]='new exact model';$q=batch($x,$ctx);ck($q['deferred'][$camName]['reason']==='EXISTING_GROUP_REFRESH_NOT_IN_THIS_BATCH'&&!in_array('new exact model',$q['keywords'],true),'existing group extension not overwritten or lost');
// All following provider values are synthetic fixtures, never evidence of live demand.
$rows=[];foreach($p['keywords'] as $i=>$t){if($i===1)continue;$rows[]=['keyword'=>$t,'search_volume'=>$i===0?0:100+$i,'intent'=>'commercial','source'=>'keyword_overview','metrics_updated'=>'2026-11-25','monthly_searches'=>array_map(fn($m)=>['year'=>2026,'month'=>$m,'volume'=>100+$m],range(5,10))];}
$rec=['contract'=>'PV_GROUP_BATCH_RECEIPT_V1','status'=>'ERLEDIGT','plan_sha256'=>digest($p),'completed_utc'=>'2026-12-02T00:00:00Z','request'=>['source'=>'keyword_overview','status'=>'ERHALTEN','cost_usd'=>.01452,'params'=>['location_name'=>'Germany','language_name'=>'German','keywords'=>$p['keywords'],'include_serp_info'=>false,'include_clickstream_data'=>false],'rows'=>$rows]];
$a=PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$rec);$names=array_keys($profiles);ck(count($a['groups'])===3&&abs($a['cost_usd']-.01452)<1e-10,'single cost recorded once');
ck($a['groups'][$names[0]]['signals']['model_ei650']['max_observed_volume']===0.0,'explicit zero kept');ck($a['groups'][$names[0]]['signals']['model_abus150']['terms'][0]['state']==='NOT_RETURNED','unreturned model unknown');
ck(count($a['groups'][$names[1]]['signals'])===8&&$a['groups'][$names[1]]['unassigned_terms']===[],'water group receives its own rows only');
ck($a['groups'][$names[1]]['cost_usd']===null&&$a['groups'][$names[1]]['cost_scope']==='SHARED_BATCH_NOT_ALLOCATED','no invented group charge');
ck($a['groups'][$names[1]]['market_sample']['measured_count']===3&&$a['groups'][$names[1]]['market_sample']['models']['model_t300']['trend']!==null,'same market trend logic across new groups');
ck($a===PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$rec),'repeat identical evidence');
$x=$rec;$x['plan_sha256']='bad';reject(fn()=>PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$x),'GROUP_RECEIPT_CONTEXT');
$x=$rec;$x['request']['cost_usd']=.1;reject(fn()=>PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$x),'GROUP_RECEIPT_COST');
$x=$rec;$x['request']['rows'][0]['keyword']='tapo c425';reject(fn()=>PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$x),'GROUP_RECEIPT_TERM');
$x=$rec;$x['request']['rows'][1]=$x['request']['rows'][0];reject(fn()=>PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$x),'GROUP_RECEIPT_TERM');
$x=$rec;$x['request']['params']['language_name']='English';reject(fn()=>PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$x),'GROUP_RECEIPT_REQUEST');
$x=$profiles;$x[$names[0]]['scope_note']='changed';reject(fn()=>PV_Demand_Evidence::evaluateGroupBatch($p,$x,$rec),'GROUP_PROFILE_CHANGED');
$x=$rec;$x['request']['rows']=[];$z=PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$x);ck($z['groups'][$names[0]]['market_sample']['measured_count']===0,'empty provider rows not zero demand');
foreach($knowledge as $name=>$k){$id=PV_Identity::prepare($k['knowledge'],'2026-12-02');$d=PV_Comparison::draft($a['groups'][$name],$k['knowledge'],$k['criteria'],$id);ck($d['publish_allowed']===false,'same comparison owner stays non-public '.$name);if($name===$names[1]){ck(count($id['products']['hmip_swd2_160017a0']['identifiers'])>0,'manufacturer-listed HmIP-SWD-2 EAN passes exact identity checks');ck(count($d['products'])===2&&isset($d['unresolved']['aqara_water_family']),'family-only model excluded even with simulated demand');}if($name===$names[2])ck($id['products']['eboxx_e634_s_w']['identifiers']===[],'official EAN with unknown trade status held back');}
// Other portal contexts remain isolated (only synthetic examples, no actual market values).
foreach(['hobby_depot','pferdeatelier'] as $portal){$q=$groups[1];$q['profile']['portal']=$portal;$cc=$ctx;$cc['portal']=$portal;$z=batch([$q],$cc);ck($z['context']['portal']===$portal&&count($z['keywords'])===8,'same core synthetic portal context '.$portal);}
// Save plan only. No synthetic data in any production input file.
file_put_contents(__DIR__.'/hab-group-plan.json',json_encode($p,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
$start=hrtime(true);$mem=memory_get_usage(true);for($i=0;$i<500;$i++){if(batch($groups,$ctx)!==$p)throw new Exception('non deterministic');}echo 'LOCAL_BENCHMARK 500 plans ms='.(hrtime(true)-$start)/1000000 .' peak_bytes='.memory_get_peak_usage(true).' memory_delta_bytes='.(memory_get_usage(true)-$mem).PHP_EOL;
echo "TOTAL $n PASS\n";
