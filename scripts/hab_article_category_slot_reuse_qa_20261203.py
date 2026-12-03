#!/usr/bin/env python3
"""Real original PHP methods: show why category cards don't enter the article pool,
then validate an article-only reuse mapping; no new matching/inspection."""
from pathlib import Path
from zipfile import ZipFile
from subprocess import run
from tempfile import TemporaryDirectory
import hashlib,re
root=Path("protocol/PROJECT_MEMORY/PROJEKTE/EIGENTUMSSCHUTZ/PLUGINS/ISOLIERTE_PLUGINS/HAB-004-AFFILIATE")
old=root/"HAB_AFFILIATE_RC44_0.1.41-rc44.zip"
new=root/"CANDIDATES/HAB_AFFILIATE_RC44_ARTIKELPRODUKTE_KATEGORIE_REUSE_NUR_TEST.zip"
assert old.exists() and new.exists()
p="affiliate-portal-router/affiliate-portal-router.php"
with ZipFile(old) as z: origin=z.read(p).decode()
with ZipFile(new) as z: patched=z.read(p).decode()
def find_method(s,name):
    hit=re.search(r"private function "+re.escape(name)+r"\(",s)
    assert hit,name
    start=hit.start();opening=s.index("{",hit.end());depth=0
    for i in range(opening,len(s)):
        if s[i]=="{":depth+=1
        elif s[i]=="}":
            depth-=1
            if depth==0:return s[start:i+1].replace("private function","public function",1)
    raise RuntimeError(name)
get_old=find_method(origin,"equivalent_slot_names")
get_new=find_method(patched,"equivalent_slot_names")
allowed_old=find_method(origin,"campaign_slot_allowed")
allowed_new=find_method(patched,"campaign_slot_allowed")
assert allowed_old==allowed_new,"Original campaign admissibility must stay byte-identical"
assert origin.count("private function equivalent_slot_names(")==1
assert patched.count("private function equivalent_slot_names(")==1
assert "category_product_3" not in get_old and "category_product_3" in get_new
fixture=String.raw if False else ''
stub=r'''<?php
function sanitize_key($v){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$v));}
function passed($truth,$name){if(!$truth){fwrite(STDERR,"FAIL ".$name."\n");exit(2);}echo "PASS ".$name."\n";}
class OldRules {
    private function slot_required_creative_type($slot) {
        return $slot==='post_bottom_products' || strpos($slot,'category_product')===0 ? 'product' : 'banner';
    }
    private function campaign_matches_contract_slot_rule($c,$slot){return false;}
    __ORIGINAL_METHODS__
}
class NewRules {
    private function slot_required_creative_type($slot) {
        return $slot==='post_bottom_products' || strpos($slot,'category_product')===0 ? 'product' : 'banner';
    }
    private function campaign_matches_contract_slot_rule($c,$slot){return false;}
    __UPDATED_METHODS__
}
$old=new OldRules();$new=new NewRules();
$categoryProduct=['creative_type'=>'product','placements'=>['category_product']];
$articleProduct=['creative_type'=>'product','placements'=>['post_bottom_products']];
$banner=['creative_type'=>'banner','placements'=>['post_inline_banner']];
passed(!$old->campaign_slot_allowed($categoryProduct,'post_bottom_products'),
       'ORIGINAL REPRO: existing category product rejected at article product slot');
passed($new->campaign_slot_allowed($categoryProduct,'post_bottom_products'),
       'KISS FIX: exact same existing category product admitted into ARTICLE product selection');
passed($new->campaign_slot_allowed($articleProduct,'post_bottom_products'),
       'UNCHANGED: original article product still admitted');
passed(!$new->campaign_slot_allowed($banner,'post_bottom_products'),
       'NEGATIVE: banner cannot be reclassified as article product');
foreach (['category_product_1','category_product_2','category_product_3'] as $slot) {
    $o=$old->equivalent_slot_names($slot);$n=$new->equivalent_slot_names($slot);
    passed($o===$n,'UNCHANGED original category product slot map '.$slot);
    passed($new->campaign_slot_allowed($categoryProduct,$slot) ===
           $old->campaign_slot_allowed($categoryProduct,$slot),
           'UNCHANGED category product campaign eligibility '.$slot);
}
passed($new->equivalent_slot_names('post_inline_banner')===$old->equivalent_slot_names('post_inline_banner'),
       'UNCHANGED general banner placement map');
passed(!$new->campaign_slot_allowed($categoryProduct,'post_inline_banner'),
       'NEGATIVE category product cannot be general Amazon banner');
passed($new->equivalent_slot_names('post_bottom_products')!==$old->equivalent_slot_names('post_bottom_products'),
       'ONLY the ARTICLE product placement list is expanded');
passed(count(array_intersect($new->equivalent_slot_names('post_bottom_products'),['category_product','category_product_1','category_product_2','category_product_3']))===4,
       'ALL four existing category product formats are reused by the one article decision');
echo "ALL_ARTICLE_ONLY_CATEGORY_POOL_QA_PASS\n";
'''
script=stub.replace("__ORIGINAL_METHODS__",get_old+"\n"+allowed_old).replace("__UPDATED_METHODS__",get_new+"\n"+allowed_new)
with TemporaryDirectory() as d:
    p=Path(d)/"article_reuse_real_methods.php"
    p.write_text(script)
    r=run(["php","-l",str(p)],capture_output=True,text=True)
    assert r.returncode==0,r.stdout+r.stderr
    q=run(["php",str(p)],capture_output=True,text=True)
    print(q.stdout,q.stderr)
    assert q.returncode==0, "Original PHP placement regression failed"
print("PASS ONLY article product placement logic changed; category and banner stay identical")
