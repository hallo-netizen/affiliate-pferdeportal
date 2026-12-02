<?php
require __DIR__.'/demand.php';
$r=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);$p=json_decode(file_get_contents(__DIR__.'/hab_profile.json'),true,512,JSON_THROW_ON_ERROR);$count=0;
function ok($b,$s){global $count;if(!$b)throw new RuntimeException('FAIL '.$s);echo 'PASS '.$s.PHP_EOL;$count++;}
function reject($r,$p,$reason){try{PV_Demand_Evidence::evaluate($r,$p);throw new LogicException('not rejected');}catch(InvalidArgumentException $e){ok($e->getMessage()===$reason,$reason);}}
$a=PV_Demand_Evidence::evaluate($r,$p);$s=$a['signals'];
ok($a['rows']===53&&$a['unique_terms']===53,'actual report 53 unique rows');
ok(abs($a['cost_usd']-.03036)<.00000001,'actual cost reconciled');
ok(count($a['unreturned_requested_terms'])===9,'nine requested queries without returned data');
ok($s['model_tapo']['max_observed_volume']===1600.0&&$s['model_reolink']['max_observed_volume']===2400.0&&$s['model_eufy']['max_observed_volume']===2400.0,'three measured model families');
ok($s['direct_pair_1']['terms'][0]['state']==='NOT_RETURNED'&&$s['direct_pair_1']['max_observed_volume']===null,'missing direct demand not zero');
ok($s['wireless']['max_observed_volume']===4400.0,'related variants not summed');
ok($s['no_subscription']['max_observed_volume']===390.0,'subscription need kept separate');
ok($s['local_storage']['max_observed_volume']===null,'no cloud not falsely promoted to local storage');
ok($s['other_network']['type']==='other'&&$s['dashcam']['type']==='other','different uses not candidate demand');
ok($a['unassigned_terms']===[],'all real rows explicitly assigned once');
ok($a===PV_Demand_Evidence::evaluate($r,$p),'repeat identical evidence');
$t=$r;$t['status']='ABRUF_UNKLAR';reject($t,$p,'RESEARCH_NOT_COMPLETE');
$t=$r;$t['location']='Austria';reject($t,$p,'CONTEXT_MISMATCH');
$t=$r;$t['requests'][0]['params']['language_name']='English';reject($t,$p,'REQUEST_CONTEXT_MISMATCH');
$t=$p;$t['signals']['local_storage']['terms'][]='tapo c425';reject($r,$t,'DUPLICATE_OWNERSHIP');
$t=$r;$t['actual_cost_usd']=0;reject($t,$p,'COST_MISMATCH');
$t=$r;$t['requests'][1]['rows'][0]['search_volume']=0;$z=PV_Demand_Evidence::evaluate($t,$p);ok($z['signals']['model_eufy']['max_observed_volume']===0.0,'explicit measured zero preserved');
$t=$r;$t['requests'][1]['rows'][0]['search_volume']=null;$z=PV_Demand_Evidence::evaluate($t,$p);ok($z['signals']['model_eufy']['terms'][0]['state']==='VALUE_MISSING','returned but missing volume distinct');
$t=$r;$t['requests'][1]['rows'][0]['keyword']='unexpected';reject($t,$p,'UNREQUESTED_OVERVIEW');
$t=$r;$t['requests'][1]['rows'][0]['search_volume']=-1;reject($t,$p,'VOLUME_INVALID');
$t=$r;$t['requests'][0]['rows'][49]=array_merge($t['requests'][1]['rows'][0],['source'=>'keyword_ideas']);$z=PV_Demand_Evidence::evaluate($t,$p);ok($z['signals']['model_eufy']['max_observed_volume']===2400.0,'duplicate identical observation not summed');
$t['requests'][0]['rows'][49]['search_volume']=3000;$z=PV_Demand_Evidence::evaluate($t,$p);ok($z['signals']['model_eufy']['terms'][0]['state']==='CONFLICT'&&$z['signals']['model_eufy']['max_observed_volume']===null,'conflicting observations not silently reconciled');
$t=$r;$t['requests'][0]['rows'][0]['keyword']='unclassified term';$z=PV_Demand_Evidence::evaluate($t,$p);ok(in_array('unclassified term',$z['unassigned_terms'],true),'unassigned preserved, not silently accepted');
// Portal-neutral processing with a different context, no fake actual evidence.
foreach(['hobby_depot','pferdeatelier'] as $portal){$t=$r;$q=$p;$t['portal']=$q['portal']=$portal;$z=PV_Demand_Evidence::evaluate($t,$q);ok($z['portal']===$portal&&$z['rows']===53,'synthetic context routing '.$portal);}
file_put_contents(__DIR__.'/hab_demand_result.json',json_encode($a,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
echo "TOTAL $count PASS\n";
