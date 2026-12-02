<?php
require __DIR__.'/identity.php';require __DIR__.'/comparison.php';
$count=0;function ok($b,$s){global $count;if(!$b)throw new RuntimeException('FAIL '.$s);echo 'PASS '.$s.PHP_EOL;$count++;}
$k=json_decode(file_get_contents(__DIR__.'/hab_knowledge.json'),true,512,JSON_THROW_ON_ERROR)['knowledge'];
$d=json_decode(file_get_contents(__DIR__.'/hab_demand_result.json'),true,512,JSON_THROW_ON_ERROR);
$c=json_decode(file_get_contents(__DIR__.'/hab_knowledge.json'),true,512,JSON_THROW_ON_ERROR)['criteria'];$date='2026-12-02';
$identity=PV_Identity::prepare($k,$date);$draft=PV_Comparison::draft($d,$k,$c,$identity);$h=PV_Identity::requirements($draft,$identity);
ok(count($h['requirements'])===3&&$h['resolved_identity_count']===0,'real three-model dossier: no guessed trade identifiers');
ok(count($identity['products']['eufy_s340_t81703w1']['candidate_identifiers'])===2,'manufacturer SKU and merchant EAN are candidates only');
ok(count($identity['products']['tapo_c425_spec_current']['candidate_identifiers'])===1,'Tapo revision not guessed');
ok($h['publish_allowed']===false&&$draft['publish_allowed']===false,'no publication');
ok($identity===PV_Identity::prepare($k,$date),'deterministic identity');
$t=$k;$p=&$t['products'][0];$p['market_evidence']=['state'=>'CURRENT','source'=>'manufacturer','source_kind'=>'MANUFACTURER','checked_on'=>$date];$p['trade_evidence']=[['type'=>'GTIN','value'=>'4006381333931','source'=>'manufacturer','source_kind'=>'MANUFACTURER','scope'=>'EXACT_PACKAGE','product_id'=>$p['id'],'status'=>'VERIFIED_EXACT_PACKAGE','checked_on'=>$date]];unset($p);
$i=PV_Identity::prepare($t,$date);$id=$t['products'][0]['id'];ok($i['products'][$id]['identity_state']==='EXACT_PACKAGE_VERIFIED'&&in_array(['type'=>'GTIN','value'=>'4006381333931'],$i['products'][$id]['identifiers'],true),'synthetic source-bound GTIN accepted');
ok(in_array(['type'=>'GTIN','value'=>'04006381333931'],$i['products'][$id]['identifiers'],true),'same GTIN zero-padded alias');
foreach(['bad_checksum','wrong_variant','unverified_source','stale','wrong_scope','unknown_market','discontinued','mpn'] as $case){$x=$t;$p=&$x['products'][0];switch($case){case 'bad_checksum':$p['trade_evidence'][0]['value']='4006381333932';break;case 'wrong_variant':$p['trade_evidence'][0]['product_id']='other';break;case 'unverified_source':$p['trade_evidence'][0]['source_kind']='MERCHANT';break;case 'stale':$p['trade_evidence'][0]['checked_on']='2026-01-01';break;case 'wrong_scope':$p['trade_evidence'][0]['scope']='MODEL_FAMILY';break;case 'unknown_market':$p['market_evidence']['state']='UNKNOWN';break;case 'discontinued':$p['market_evidence']['state']='DISCONTINUED';break;case 'mpn':$p['trade_evidence'][0]['type']='MPN';$p['trade_evidence'][0]['value']='GENERIC-MODEL';break;}unset($p);$a=PV_Identity::prepare($x,$date);ok($a['products'][$id]['identifiers']===[],$case.' not handed to Affiliate');if($case==='discontinued'){$b=PV_Comparison::draft($d,$x,$c,$a);ok(!isset($b['products'][$id])&&$b['unresolved'][$id]==='PRODUCT_DISCONTINUED','comparison excludes known discontinued product at its owner');}}
$x=$t;$x['products'][1]['market_evidence']=$x['products'][0]['market_evidence'];$x['products'][1]['trade_evidence']=$x['products'][0]['trade_evidence'];$x['products'][1]['trade_evidence'][0]['product_id']=$x['products'][1]['id'];$a=PV_Identity::prepare($x,$date);ok($a['products'][$id]['identity_state']==='CONFLICT'&&$a['products'][$x['products'][1]['id']]['identity_state']==='CONFLICT','shared GTIN blocks both identities');
file_put_contents(__DIR__.'/hab_identity_result.json',json_encode($identity,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
file_put_contents(__DIR__.'/hab_affiliate_handoff.json',json_encode($h,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
echo "TOTAL $count PASS\n";
