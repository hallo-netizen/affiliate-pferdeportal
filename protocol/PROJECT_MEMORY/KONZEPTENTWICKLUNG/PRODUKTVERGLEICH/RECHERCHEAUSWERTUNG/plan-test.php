<?php
require __DIR__.'/demand.php';
$r=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);$p=json_decode(file_get_contents(__DIR__.'/hab_profile.json'),true,512,JSON_THROW_ON_ERROR);$e=PV_Demand_Evidence::evaluate($r,$p);$c=array_intersect_key($p,array_flip(['portal','group','location','language']));
$n=0;function ck($b,$s){global $n;if(!$b)throw new RuntimeException('FAIL '.$s);echo "PASS $s\n";$n++;}
function plan($e,$c,$q,$budget=20000,$limit=12){return PV_Demand_Evidence::planOverview($e,$c,$q,$limit,$budget,12000,120);}
$q=$r['requests'][1]['params']['keywords'];$x=plan($e,$c,$q);ck($x['status']==='NOTHING_TO_FETCH'&&count($x['already_observed_or_attempted'])===12&&$x['estimated_max_micros']===0,'real completed pilot does not reorder any of 12 requested terms');
$q=array_column($r['requests'][0]['rows'],'keyword');$x=plan($e,$c,$q);ck($x['keywords']===[]&&count($x['already_observed_or_attempted'])===50,'all 50 real observed phrases reused');
$x=plan($e,$c,['Tapo C425','  tapo   c425 ','Neuer Modellname A','neuer modellname a','Neuer Modellname B']);ck($x['keywords']===['neuer modellname a','neuer modellname b']&&$x['estimated_max_micros']===12240,'only missing unique terms planned, one task');
$x=plan($e,$c,['neuer begriff a','neuer begriff b','neuer begriff c'],12240);ck(count($x['keywords'])===2&&$x['deferred']===['neuer begriff c']&&$x['estimated_max_micros']===12240,'budget truncates batch without discarding remainder');
$x=plan($e,$c,['neuer begriff a'],12000);ck($x['status']==='BUDGET_INSUFFICIENT'&&$x['estimated_max_micros']===0,'no paid task without result budget');
$x=plan($e,$c,['neuer begriff a','neuer begriff b'],20000,1);ck(count($x['keywords'])===1&&count($x['deferred'])===1,'item cap enforced');
$t=$r;$t['requests'][0]['rows'][0]['keyword']='unassigned fixture';$a=PV_Demand_Evidence::evaluate($t,$p);$x=plan($a,$c,['unassigned fixture']);ck($x['keywords']===[],'unassigned existing search value not reordered');
$t=$r;$t['requests'][1]['rows'][0]['search_volume']=null;$a=PV_Demand_Evidence::evaluate($t,$p);$x=plan($a,$c,['eufy solocam s340']);ck($x['keywords']===[],'returned missing volume not automatically reordered');
$q=$c;$q['portal']='pferdeatelier';try{plan($e,$q,['a']);throw new LogicException('not rejected');}catch(InvalidArgumentException $ex){ck($ex->getMessage()==='CONTEXT_MISMATCH','cross-portal evidence not silently reused');}
try{plan($e,$c,[str_repeat('a',81)]);throw new LogicException('not rejected');}catch(InvalidArgumentException $ex){ck($ex->getMessage()==='KEYWORD_INVALID','overlength keyword rejected');}
try{plan($e,$c,['a'],20000,61);throw new LogicException('not rejected');}catch(InvalidArgumentException $ex){ck($ex->getMessage()==='PLAN_LIMIT_INVALID','hard batch limit');}
$x=plan($e,$c,['neuer begriff']);ck($x===plan($e,$c,['neuer begriff'])&&$x['status']==='PLANNED_NOT_DISPATCHED','deterministic planning only, no execution');
echo "TOTAL $n PASS\n";
