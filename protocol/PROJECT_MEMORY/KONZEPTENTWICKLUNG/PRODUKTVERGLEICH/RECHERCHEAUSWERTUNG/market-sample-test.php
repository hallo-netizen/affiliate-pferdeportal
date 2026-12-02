<?php
require __DIR__.'/demand.php';
$r=json_decode(file_get_contents($argv[1]),true,64,JSON_THROW_ON_ERROR);
$s=json_decode(file_get_contents($argv[2]),true,64,JSON_THROW_ON_ERROR);
$p=json_decode(file_get_contents(__DIR__.'/market-profile.json'),true,64,JSON_THROW_ON_ERROR);
$n=0;function ck($b,$msg){global $n;if(!$b)throw new RuntimeException('FAIL '.$msg);echo 'PASS '.(++$n).' '.$msg.PHP_EOL;}
function evalr($r,$p,$s){return PV_Demand_Evidence::evaluate($r,$p,$s);}
$a=evalr($r,$p,$s);$m=$a['market_sample'];$models=$m['models'];
ck($a['rows']===56&&$a['unique_terms']===56,'56 actual distinct observations');
ck(abs($a['cost_usd']-.04272)<.00000001,'actual combined cost');
ck($m['candidate_count']===7&&$m['measured_count']===6,'seven candidates six measured');
ck($models['model_reolink_argus4pro']['rank']===1&&$models['model_eufy']['rank']===1&&$models['model_reolink']['rank']===1,'tied highest observations');
ck($models['model_tapo']['rank']===4&&$models['model_tapo_c410']['rank']===5&&$models['model_eufy_s220']['rank']===6,'remaining relative ranks');
ck($models['model_arlo_essential2']['rank']===null&&$models['model_arlo_essential2']['volume']===null,'unreturned is unranked');
ck($models['model_tapo']['relative_to_max_pct']===66.7,'relative to measured max, not market share');
ck($models['model_reolink_argus4pro']['trend']['change_pct']>0&&$models['model_reolink']['trend']['change_pct']<0,'different trends despite equal average volume');
ck($models['model_reolink_argus4pro']['trend']['recent_period']===['2026-08','2026-10'],'last three available months');
ck($a===evalr($r,$p,$s),'repeat exact result');
$ctx=array_intersect_key($a,array_flip(['portal','group','location','language']));$terms=$s['request']['params']['keywords'];$plan=PV_Demand_Evidence::planOverview($a,$ctx,$terms,4,12480,12000,120);ck($plan['status']==='NOTHING_TO_FETCH'&&$plan['keywords']===[],'all four attempted terms not reordered');
$t=$s;$t['total_cost_usd']=0;try{evalr($r,$p,$t);throw new LogicException('not rejected');}catch(InvalidArgumentException $e){ck($e->getMessage()==='SUPPLEMENT_COST_MISMATCH','inconsistent cost rejected');}
$t=$s;$t['report_sha256']=str_repeat('0',64);try{evalr($r,$p,$t);throw new LogicException('not rejected');}catch(InvalidArgumentException $e){ck($e->getMessage()==='SUPPLEMENT_CONTEXT','wrong original rejected');}
$t=$s;$t['request']['rows'][1]['monthly_searches'][1]['month']=10;$b=evalr($r,$p,$t);ck($b['market_sample']['models']['model_reolink_argus4pro']['trend']===null,'duplicate month no trend');
$t=$s;$t['request']['rows'][1]['monthly_searches']=[];$b=evalr($r,$p,$t);ck($b['market_sample']['models']['model_reolink_argus4pro']['trend']===null&&$b['market_sample']['models']['model_reolink_argus4pro']['volume']===2400.0,'missing trend retains known volume');
$t=$s;$t['request']['rows'][1]['search_volume']=0;$b=evalr($r,$p,$t);ck($b['market_sample']['models']['model_reolink_argus4pro']['volume']===0.0&&$b['market_sample']['models']['model_reolink_argus4pro']['rank']===6,'measured zero ranked separately from unknown');
ck(!isset(PV_Demand_Evidence::evaluate($r,$p)['market_sample']),'original-only output stays unchanged in shape');
file_put_contents(__DIR__.'/hab_market_evidence.json',json_encode($a,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
echo "TOTAL $n PASS\n";
