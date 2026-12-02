<?php
require __DIR__.'/comparison.php';require __DIR__.'/identity.php';$d=json_decode(file_get_contents(__DIR__.'/hab_demand_result.json'),true,512,JSON_THROW_ON_ERROR);$q=json_decode(file_get_contents(__DIR__.'/hab_knowledge.json'),true,512,JSON_THROW_ON_ERROR);$k=$q['knowledge'];$c=$q['criteria'];$count=0;
function draft(array $d,array $k,array $c): array{return PV_Comparison::draft($d,$k,$c,PV_Identity::prepare($k,'2026-12-02'));}
function ok($b,$s){global $count;if(!$b)throw new RuntimeException('FAIL '.$s);echo 'PASS '.$s.PHP_EOL;$count++;}
$r=draft($d,$k,$c);
ok(count($r['products'])===3,'three manufacturer variants with positive family demand');
ok($r['recommendations'][0]['model_ids']===['eufy_s340_t81703w1'],'included solar panel conditional result');
ok($r['recommendations'][2]['distinguishes']===false&&count($r['recommendations'][2]['model_ids'])===3,'no subscription all three, no artificial winner');
ok($r['recommendations'][3]['model_ids']===['tapo_c425_spec_current','reolink_argus3pro_5mp'],'replaceable storage condition');
ok(!in_array('battery_claim',array_column($r['recommendations'],'criterion'),true),'no incomparable battery-runtime winner');
ok($r['publish_allowed']===false,'no publication without integration or offer proof');
$t=$k;array_pop($t['products']);$a=draft($d,$t,$c);ok(count($a['products'])===2,'two-product comparison');
$t=$k;$t['products'][0]['identity_state']='UNKNOWN';$a=draft($d,$t,$c);ok(count($a['products'])===2&&isset($a['unresolved']['tapo_c425_spec_current']),'unknown identity excluded');
$t=$k;$t['products'][0]['group']='indoor';$a=draft($d,$t,$c);ok(count($a['products'])===2,'different use excluded');
$t=$d;$t['signals']['model_eufy']['max_observed_volume']=null;$a=draft($t,$k,$c);ok(count($a['products'])===2,'unmeasured model not treated as popular');
$t=$k;unset($t['products'][0]['facts']['solar_bundle']);$a=draft($d,$t,$c);ok(!in_array('solar_bundle',array_column($a['recommendations'],'criterion'),true),'missing evidence prevents unsupported recommendation');
$t=$d;$t['signals']['solar']['max_observed_volume']=null;$a=draft($t,$k,$c);ok(!in_array('solar_bundle',array_column($a['recommendations'],'criterion'),true),'no demand signal no recommendation on that need');
$t=$k;$p=$t['products'][0];$p['id']='other_revision';$t['products'][]=$p;try{draft($d,$t,$c);throw new LogicException('not rejected');}catch(InvalidArgumentException $e){ok($e->getMessage()==='DUPLICATE_MODEL_FAMILY','no duplicate family or variant multiplication');}
ok($r===draft($d,$k,$c),'repeat identical comparison, no side effects');
foreach([4,5,6] as $n){$t=$k;$u=$d;while(count($t['products'])<$n){$i=count($t['products']);$p=$t['products'][0];$p['id']='synthetic_'.$i;$p['demand_signal']='synthetic_'.$i;$u['signals'][$p['demand_signal']]=['type'=>'model','max_observed_volume'=>1000];$t['products'][]=$p;}$a=draft($u,$t,$c);ok($n<=5?count($a['products'])===$n&&$a['status']==='PILOT_DOSSIER_NOT_RELEASED':$a['status']==='REVIEW_GROUP_SIZE','synthetic group size '.$n);}
file_put_contents(__DIR__.'/hab_comparison_draft.json',json_encode($r,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);echo "TOTAL $count PASS\n";
