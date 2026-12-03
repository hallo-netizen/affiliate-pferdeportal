#!/usr/bin/env python3
"""KISS article-products single owner RC44 source experiment. NOT for installed RC46."""
from pathlib import Path
from zipfile import ZipFile
import hashlib,json
root=Path("protocol/PROJECT_MEMORY/PROJEKTE/EIGENTUMSSCHUTZ/PLUGINS/ISOLIERTE_PLUGINS/HAB-004-AFFILIATE")
source=root/"HAB_AFFILIATE_RC44_0.1.41-rc44.zip"
out=root/"CANDIDATES/HAB_AFFILIATE_RC44_ARTIKELPRODUKTE_KATEGORIE_REUSE_NUR_TEST.zip"
report=root/"CANDIDATES/HAB_RC44_ARTIKELPRODUKTE_KATEGORIE_REUSE_BERICHT.json"
sha=lambda b:hashlib.sha256(b).hexdigest()
SOURCE_SHA="2a9701c465fdf4ac1830a6b02b9329f5613337587c65379f09be94c20b00e681"
assert sha(source.read_bytes())==SOURCE_SHA
main="affiliate-portal-router/affiliate-portal-router.php"
trait="affiliate-portal-router/includes/trait-ppar-article-plans.php"
with ZipFile(source) as z:
    assert z.testzip() is None
    infos=z.infolist()
    old={i.filename:z.read(i.filename) for i in infos}
assert len(infos)==36
modified=dict(old)
s=old[main].decode()
start=s.index("    public function hab_bw_article_slot(")
end=s.index("    public function hab_bw_area_slot(",start)
method=s[start:end]
assert method.count("return $this->hb_amazon_article_fallback($post_id);")==1
method=method.replace("return $this->hb_amazon_article_fallback($post_id);","return '';",1)
fallback="            $amazon=$this->hb_amazon_article_fallback($post_id);\n            return $amazon!=='' ? $amazon : $existing;"
assert method.count(fallback)==1
method=method.replace(fallback,"            return '';",1)
s=s[:start]+method+s[end:]
# The article selection reuses the already approved category-product pool,
# WITHOUT changing any category slot or doing a second lookup.
needle="        $groups = array(\n"
assert s.count(needle)==1,"Original equivalent_slot_names function changed: fail closed"
# Insert a special branch before the existing grouping, only for article PRODUCTS.
article_alias="""        // HAB only: the article plan's ONE central selection may reuse the existing
        // category product campaigns for the article's already assigned WP category.
        // Category slot behavior, assignments and banner groups remain unchanged.
        if ($slot_type === 'post_bottom_products') {
            return $cache[$raw] = array(
                'post_bottom_products', 'post_bottom_recommendation',
                'bottom_recommendation', 'category_product',
                'category_product_1', 'category_product_2', 'category_product_3'
            );
        }
"""
# Restrict insertion to the actual existing equivalent_slot_names function.
alias_start=s.index("private function equivalent_slot_names(")
alias_end=s.index("    private function allowed_match_modes(",alias_start)
before_equivalent=s[alias_start:alias_end]
assert before_equivalent.count(needle)==1
equivalent=before_equivalent.replace(needle,article_alias+needle,1)
s=s[:alias_start]+equivalent+s[alias_end:]
assert s.count("if ($slot_type === 'post_bottom_products') {")==1

assert s.count(" * Version: 0.1.41-rc44")==1
s=s.replace(" * Version: 0.1.41-rc44"," * Version: 0.1.41-rc44-ein-owner-nur-test",1)
modified[main]=s.encode()
t=old[trait].decode()
bs=t.index("    private function article_plan_build(")
be=t.index("    public function handle_article_plan_post_save(",bs)
build=t[bs:be]
# Collect already-approved campaigns AT the central decision; no extra provider query.
sel="        $product_ids = array();"
assert build.count(sel)==1
build=build.replace(sel,sel+"\n        $product_campaigns_once = array();",1)
push="$product_ids[] = absint($campaign['post_id'] ?? 0);"
assert build.count(push)==2,"Expected both exact and normal original product-selection branches"
build=build.replace(push,push+"\n                    $product_campaigns_once[] = $campaign;")
# Legacy render-time provider cohort decision is executed once at selection, using approved records already in memory.
report_line="        $plan['products']['reports'] = array_slice($reports, 0, 20);"
assert build.count(report_line)==1
gate="""        // HAB KISS: one provider-cohort decision in the original article plan owner.
        if ($product_ids && method_exists($this, 'ebay_product_campaigns_share_provider_cohort')
            && !$this->ebay_product_campaigns_share_provider_cohort($product_campaigns_once)) {
            $product_ids = array();
            $reports[] = array('overall'=>'fail','reason'=>'Gespeicherte Produktgruppe verletzt Anbieterzuordnung; keine Ausgabe.');
        }
"""
build=build.replace(report_line,gate+report_line,1)
t=t[:bs]+build+t[be:]
rs=t.index("    private function article_plan_render_products(")
re=t.index("    private function article_plan_apply_to_content(",rs)
render=t[rs:re]
first=render.index("        $campaign_post_ids =")
last=render.index("        $cards = array();",first)
replacement="""        // HAB KISS: only read the centrally selected IDs. No candidate search,
        // new ranking, second quality check, second dedupe or cohort veto.
        $campaign_post_ids = array_slice(array_values(array_unique(array_filter(array_map('absint', (array)$campaign_post_ids)))), 0, 3);
        $campaigns = array();
        foreach ($campaign_post_ids as $campaign_post_id) {
            $campaign = $this->campaign_from_post(get_post($campaign_post_id));
            if (!is_array($campaign) || sanitize_key((string)($campaign['creative_type'] ?? '')) !== 'product') { continue; }
            $campaigns[] = $campaign;
        }

"""
render=render[:first]+replacement+render[last:]
for forbidden in ["ranked_campaigns_for_slot(","article_product_quality_report(","article_plan_campaign_publicly_usable(","article_plan_product_dedupe_key(","ebay_product_campaigns_share_provider_cohort(","campaign_is_complete("]:
    assert forbidden not in render,forbidden
assert render.count("article_plan_render_product_card_markup(")==1
assert "$admin_test && $preview_count > count($cards)" in render
t=t[:rs]+render+t[re:]
modified[trait]=t.encode()
changed=[n for n in old if old[n]!=modified[n]]
assert changed==[main,trait],changed
assert len([n for n in old if n.endswith(".php")])==25
# Unaffected category matcher, category mappings, and Amazon banner branches byte-identical.
for name in old:
    if name not in changed: assert old[name]==modified[name],name
for anchor in ["    private function campaign_slot_allowed(","    private function ranked_campaigns_for_slot(","    private function category_product_slot_index("]:
    if anchor in old[main].decode():
        before=old[main].decode().split(anchor,1)[1]
        after=s.split(anchor,1)[1]
        assert before==after or before.split("\n    private function",1)[0]==after.split("\n    private function",1)[0],anchor
out.parent.mkdir(parents=True,exist_ok=True)
with ZipFile(out,"w") as z:
    for info in infos:z.writestr(info,modified[info.filename])
with ZipFile(out) as z:
    assert z.testzip() is None and z.namelist()==list(old)
    assert all(z.read(n)==modified[n] for n in old)
proof={
  "portal":"Hab und Bewahr", "origin":"Original RC44 ZIP, not the live RC46",
  "source_sha256":SOURCE_SHA,"result_sha256":sha(out.read_bytes()),
  "changed_files":changed,"unchanged_files":34,"php_files":25,"zip_entries":36,
  "category_product_placement_alias_article_only":True,"single_central_choice":True,"central_provider_cohort_check":True,
  "product_renderer_has_no_matching_quality_or_duplicate_checks":True,
  "product_renderer_does_not_replace_products":True,
  "category_product_logic_untouched":True,"no_second_selection_or_fallback":True,"general_amazon_banner_untouched":True,
  "live_installed_rc46_source_compared":False,"installation_approved":False
}
report.write_text(json.dumps(proof,indent=2,ensure_ascii=False)+"\n")
print("HAB_ONE_OWNER_TEST_ZIP_BUILT",json.dumps(proof,ensure_ascii=False))
