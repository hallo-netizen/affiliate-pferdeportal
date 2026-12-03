#!/usr/bin/env python3
"""Build a test-only KISS patch against the exact saved HAB-004 RC44 ZIP.
Never label it as RC46, never automatically install, and never modify category slots.
"""
import json,hashlib,re
from pathlib import Path
from zipfile import ZipFile
root=Path("protocol/PROJECT_MEMORY/PROJEKTE/EIGENTUMSSCHUTZ/PLUGINS/ISOLIERTE_PLUGINS/HAB-004-AFFILIATE")
source=root/"HAB_AFFILIATE_RC44_0.1.41-rc44.zip"
out=root/"CANDIDATES/HAB_AFFILIATE_RC44_ARTIKELPRODUKTE_KISS_NUR_TEST.zip"
report=root/"CANDIDATES/HAB_RC44_ARTIKELPRODUKTE_KISS_TEST_REPORT.json"
sha=lambda b:hashlib.sha256(b).hexdigest()
SOURCE_SHA="2a9701c465fdf4ac1830a6b02b9329f5613337587c65379f09be94c20b00e681"
assert source.is_file()
assert sha(source.read_bytes())==SOURCE_SHA,"Unexpected baseline: abort, no blind patch"
main="affiliate-portal-router/affiliate-portal-router.php"
trait="affiliate-portal-router/includes/trait-ppar-article-plans.php"
with ZipFile(source) as z:
    assert z.testzip() is None
    infos=z.infolist()
    old={i.filename:z.read(i.filename) for i in infos}
assert len(infos)==36 and main in old and trait in old
new=dict(old)
s=old[main].decode()
start=s.index("    public function hab_bw_article_slot(")
end=s.index("    public function hab_bw_area_slot(",start)
method=s[start:end]
assert method.count("return $this->hb_amazon_article_fallback($post_id);")==1
method=method.replace("return $this->hb_amazon_article_fallback($post_id);","return '';",1)
legacy="            $amazon=$this->hb_amazon_article_fallback($post_id);\n            return $amazon!=='' ? $amazon : $existing;"
assert method.count(legacy)==1
method=method.replace(legacy,"            return '';",1)
s=s[:start]+method+s[end:]
# This is a TEST candidate, not an update to installed 0.1.43-rc46!
assert s.count(" * Version: 0.1.41-rc44")==1
s=s.replace(" * Version: 0.1.41-rc44"," * Version: 0.1.41-rc44-kiss-test",1)
new[main]=s.encode()
t=old[trait].decode()
start=t.index("    private function article_plan_render_products(")
end=t.index("    private function article_plan_apply_to_content(",start)
method=t[start:end]
first=method.index("        if (!$admin_test && count($campaigns) < $desired_count) {")
last=method.index("        if (!$admin_test && method_exists($this, 'ebay_product_campaigns_share_provider_cohort')",first)
method=method[:first]+"        // HAB KISS: the existing saved plan is authoritative. Never reselect substitutes at page render.\n"+method[last:]
assert "ranked_campaigns_for_slot(" not in method
assert method.count("article_plan_render_product_card_markup(")==1
t=t[:start]+method+t[end:]
new[trait]=t.encode()
changed=[p for p in old if old[p]!=new[p]]
assert changed==[main,trait],changed
assert len([n for n in old if n.endswith(".php")])==25
# Hard-negative guards: category matching, source intake and generic banners untouched.
for n in old:
    if n not in changed: assert new[n]==old[n],n
for method in ("category_product_slot_index(","category_product_grid_markup(","slot_required_creative_type("):
    if method in old[main].decode():
        assert old[main].decode().split(method,1)[1].split("\n    private function",1)[0]==s.split(method,1)[1].split("\n    private function",1)[0],method
out.parent.mkdir(parents=True,exist_ok=True)
with ZipFile(out,"w") as z:
    for info in infos:z.writestr(info,new[info.filename])
with ZipFile(out) as z:
    assert z.testzip() is None and z.namelist()==list(old)
    assert all(z.read(n)==new[n] for n in old)
proof={
 "scope":"HAB only; article products, not category products or general Amazon banner",
 "baseline_version":"0.1.41-rc44","installed_version_claimed":"0.1.43-rc46",
 "baseline_sha256":SOURCE_SHA,"candidate_sha256":sha(out.read_bytes()),
 "changed_files":changed,"unchanged_files":34,"zip_members":36,"php_files":25,
 "no_runtime_rerank":True,"no_generic_search_as_article_product":True,
 "provider_matching_engine_unchanged":True,"category_placements_unchanged":True,
 "general_amazon_banner_unchanged":True,"source_rc46_available":False,
 "install_approved":False,"status":"TEST ONLY: DO NOT INSTALL ON LIVE RC46"}
report.write_text(json.dumps(proof,indent=2,ensure_ascii=False)+"\n")
print("PACKAGE_SOURCE_CHECK_PASS",json.dumps(proof,ensure_ascii=False))
