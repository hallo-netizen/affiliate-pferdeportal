<?php
require __DIR__.'/comparison.php';require __DIR__.'/identity.php';
$e=json_decode(file_get_contents(__DIR__.'/hab_market_evidence.json'),true,64,JSON_THROW_ON_ERROR);$q=json_decode(file_get_contents(__DIR__.'/hab_knowledge.json'),true,64,JSON_THROW_ON_ERROR);$k=$q['knowledge'];$i=PV_Identity::prepare($k,'2026-12-02');$d=PV_Comparison::draft($e,$k,$q['criteria'],$i);
$n=0;function ck($b,$s){global $n;if(!$b)throw new RuntimeException('FAIL '.$s);echo 'PASS '.(++$n).' '.$s.PHP_EOL;}
ck(count($i['products'])===6,'six product knowledge records, one per known candidate');
ck(count($d['products'])===3&&count($d['unresolved'])===3,'family-only candidates stay unresolved, old pilot comparison preserved');
ck($e['market_sample']['models']['model_reolink_argus4pro']['rank']===1&&isset($d['unresolved']['reolink_argus4pro_family']),'top demand not a substitute for identity evidence');
ck(count(array_filter($i['products'],fn($p)=>$p['identifiers']))===0,'no guessed affiliate identifiers');
ck(!isset($d['products']['reolink_argus4pro_family'])&&$d['publish_allowed']===false,'no premature comparison publication');
ck($d===PV_Comparison::draft($e,$k,$q['criteria'],$i),'deterministic same comparison owner');
echo "TOTAL $n PASS\n";
