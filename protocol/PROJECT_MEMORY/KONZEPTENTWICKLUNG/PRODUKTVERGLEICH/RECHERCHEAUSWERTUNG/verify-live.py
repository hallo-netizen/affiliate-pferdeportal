"""Compare live report with known original source; exercise only identical method bodies."""
import hashlib,json,pathlib,re,subprocess,sys,tempfile
report,original,text_contract=map(pathlib.Path,sys.argv[1:4])
d=json.loads(report.read_text()); n=0
def check(b,label):
 global n
 if not b: raise RuntimeError(label)
 n+=1; print('PASS '+label,flush=True)
def method(file,name):
 s=file.read_bytes().decode('utf-8'); m=re.search(r'^    private function '+name+r'\(.*?^    }\r?\n',s,re.M|re.S)
 if not m: raise RuntimeError(name)
 return m.group()
def sha(v):return hashlib.sha256(v).hexdigest()
iface=d['affiliate_interfaces']['Portal_Affiliate_Router'];
check(d['original_report_matches'] and d['external_requests']==0 and d['writes_by_inspector']==0,'live report preserves source and reports no external requests/writes')
check(any(x['file']=='produktvergleich-recherche/produktvergleich-recherche.php' and x['version']=='0.2.1' for x in d['active_plugins']),'live installed version 0.2.1 (report schema version 0.2.0)')
check(sha(text_contract.read_bytes())==d['text_type_contract']['file_sha256'],'live text capability file exactly matches original')
check('Produktvergleich' not in json.loads(text_contract.read_text())['article_types'],'new type absent from identical original capability file')
trait=original/'trait-ppar-article-plans.php';main=original/'pferdeportal-affiliate-router.php'
a=method(trait,'article_plan_exact_product_requirements');b=method(main,'affiliate_campaign_matches_exact_identifiers')
check(sha(a.encode())==iface['requirements']['method_sha256'],'live exact requirements method identical')
check(sha(b.encode())==iface['identifier_match']['method_sha256'],'live exact match method identical')
check(not iface['choose_products']['present'],'live chooser NOT established; do not infer fallback or maximum')
# Known original helpers are exercised but not claimed identical to live, since report did not hash them.
helpers=''.join(method(main,m) for m in ['affiliate_normalize_product_identifiers','affiliate_campaign_product_identifiers'])
code='''<?php
function absint($v){return abs((int)$v);}function sanitize_text_field($s){return trim((string)$s);}
function apply_filters($hook,$default,...$args){if($hook!=='ppar_affiliate_exact_product_requirements')throw new RuntimeException('unexpected hook');$GLOBALS['args']=$args;return $GLOBALS['req'];}
class Fixture {const ARTICLE_PLAN_SCHEMA='fixture';private function ranked_campaign_sanitize_text_request_cached($s){return trim($s);}public function requirements(){return $this->article_plan_exact_product_requirements(99,['fixture'=>true]);}public function match($c,$i){return $this->affiliate_campaign_matches_exact_identifiers($c,$i);}
'''+a+b+helpers+'''}
$n=0;function ck($b,$s){global $n;if(!$b)throw new RuntimeException('FAIL '.$s);echo "PASS $s\\n";$n++;}
$f=new Fixture;$GLOBALS['req']=[['subject_id'=>'fixture_a','identifiers'=>[['type'=>'EAN','value'=>'4895252500899']]],['subject_id'=>'fixture_b','identifiers'=>[]]];$r=$f->requirements();
ck(count($r)===2&&$r[1]['identifiers']===[],'requirements keeps empty subject instead of inventing identity');ck($GLOBALS['args'][0]===99,'requirements uses requested post ID');
ck($f->match(['product_gtins'=>['4895252500899']],$r[0]['identifiers']),'matching GTIN accepted by original matcher');
ck(!$f->match(['product_gtins'=>['4895252500898']],$r[0]['identifiers']),'different GTIN rejected');
ck(!$f->match(['title'=>'same product name'],$r[0]['identifiers']),'title alone not enough');
ck(!$f->match(['product_gtins'=>['4895252500899']],[]),'empty identifiers not matched');
ck(!$f->match([], [['type'=>'GTIN','value'=>'4895252500899']]),'empty campaign not matched');
ck($f->match(['product_identifiers'=>[['type'=>'MPN','value'=>'AB 123']]], [['type'=>'MPN','value'=>'ab123']]),'known helper normalizes MPN; no real code verified');
echo "TOTAL $n PASS (isolated original methods, helper environment simulated)\\n";
'''
with tempfile.TemporaryDirectory() as tmp:
 p=pathlib.Path(tmp)/'methods.php';p.write_text(code);subprocess.run(['php',str(p)],check=True)
print(f'TOTAL {n} PASS (live report and source equality checks)')
