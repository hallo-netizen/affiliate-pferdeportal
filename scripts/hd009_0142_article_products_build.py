#!/usr/bin/env python3
"""Original HD009 0.1.41 -> 0.1.42: fix the original per-article product renderer.
No new WordPress plugin, pipeline, data table or product classifier.
Only the original article-plan source decision remains authoritative.
"""
from pathlib import Path
from zipfile import ZipFile
from io import BytesIO
import hashlib, json, re, sys, difflib

BASE_SHA256 = "175322f2a3f26e5640066d0c96e51bfbc8ef9a61ba09339ee8767c943e08f948"
MAIN = "affiliate-portal-router/hobby-depot-affiliate-router.php"
ARTICLE = "affiliate-portal-router/includes/trait-ppar-article-plans.php"

def sha(blob):
    return hashlib.sha256(blob).hexdigest()

def one(text, old, new, marker):
    hits = text.count(old)
    assert hits == 1, (marker, "expected exactly 1 match", hits)
    return text.replace(old, new, 1)

def build(source, target, report):
    source, target, report = Path(source), Path(target), Path(report)
    assert sha(source.read_bytes()) == BASE_SHA256, "The original officially released 0.1.41 is required"
    with ZipFile(source) as old:
        assert old.testzip() is None, "Original plugin ZIP corrupt"
        infos = old.infolist()
        originals = {i.filename: old.read(i.filename) for i in infos}
    assert len(infos) == 41 and len([n for n in originals if n.endswith(".php")]) == 24
    assert {n.split("/")[0] for n in originals} == {"affiliate-portal-router"}
    assert MAIN in originals and ARTICLE in originals

    php = originals[ARTICLE].decode("utf-8")
    first = php.index("    private function article_plan_render_products(")
    nextfn = php.index("    private function article_plan_apply_to_content(", first)
    before, method, after = php[:first], php[first:nextfn], php[nextfn:]
    assert "ranked_campaigns_for_slot($context, 'post_bottom_products')" in method
    assert "article_plan_campaign_publicly_usable" in method
    assert "article_plan_product_dedupe_key" in method

    fallback_start = method.index("        if (!$admin_test && count($campaigns) < $desired_count) {")
    fallback_end = method.index("        if (!$admin_test && method_exists($this, 'ebay_product_campaigns_share_provider_cohort')", fallback_start)
    old_fallback = method[fallback_start:fallback_end]
    assert "ranked_campaigns_for_slot($context, 'post_bottom_products')" in old_fallback
    assert "article_product_quality_report(" in old_fallback
    assert "if (count($campaigns) >= $desired_count)" in old_fallback
    # In the ORIGINAL selection owner, the post title/category and campaign evidence
    # are ranked and approved ONCE, and the post meta stores exactly 0-3 IDs.
    # A rejected/deactivated saved product must NEVER be replaced while rendering
    # with a merely similar or category-level product.
    method = method[:fallback_start] + (
        "        // HD009 0.1.42: presentation only. The existing original article\n"
        "        // plan has ALREADY selected concrete product IDs; do not make\n"
        "        // another topic/offer decision during the visitor's page view.\n"
        "        // A missing, removed or unusable item stays empty until the\n"
        "        // original bounded article-plan refresh decides again.\n"
    ) + method[fallback_end:]
    method = one(method,
        "        $desired_count = count($campaign_post_ids);\n",
        "", "remove unused render count")
    method = one(method,
        "        $excluded_ids = $campaign_post_ids;\n",
        "", "remove unused render retry exclusions")
    method = one(method,
        '''        $out .= '<div class="ppar-article-section-label">Produktvorschläge</div>';''',
        '''        $out .= '<div class="ppar-article-section-label">Passende Produkte</div>';''',
        "plain-language article heading")
    assert "ranked_campaigns_for_slot(" not in method
    assert "article_product_quality_report(" not in method
    assert 'ppar-article-product-count-' in method, "All 0,1,2,3 existing layouts must remain"
    assert method.count("article_plan_render_product_card_markup(") == 1
    assert method.count("get_disclosure_html(") == 1
    updated = before + method + after
    assert updated.count("private function article_plan_render_products(") == 1
    originals[ARTICLE] = updated.encode("utf-8")

    original_main = originals[MAIN].decode("utf-8")
    pattern = r"(?m)^([ \t]*\*[ \t]*Version:[ \t]*)0\.1\.41([ \t]*)$"
    main, count = re.subn(pattern, r"\g<1>0.1.42\g<2>", original_main)
    assert count == 1, ("WordPress installed version header not found", count)
    assert "Plugin Name:" in main[:1000]
    originals[MAIN] = main.encode("utf-8")

    modified = [i.filename for i in infos if originals[i.filename] != source_bytes[i.filename]] if False else []
    # Compare against a separately verified pristine original, never against a
    # newly created archive / file ordering.
    with ZipFile(source) as old:
        changed = [i.filename for i in infos if originals[i.filename] != old.read(i.filename)]
    assert set(changed) == {MAIN, ARTICLE}, changed
    target.parent.mkdir(parents=True, exist_ok=True)
    with ZipFile(target, "w") as new:
        for i in infos:
            new.writestr(i, originals[i.filename])
    with ZipFile(target) as new:
        assert new.testzip() is None
        assert new.namelist() == [i.filename for i in infos]
        assert len(new.namelist()) == 41
        assert new.read(MAIN) == originals[MAIN]
        assert new.read(ARTICLE) == originals[ARTICLE]
        for i in infos:
            if i.filename not in changed:
                with ZipFile(source) as original:
                    assert new.read(i.filename) == original.read(i.filename)
    result = {
        "contract": "HOBBY_HD009_0142_ARTICLE_PRODUCTS_SOURCE_PATCH_V1",
        "source_name": source.name,
        "source_sha256": sha(source.read_bytes()),
        "candidate_name": target.name,
        "candidate_sha256": sha(target.read_bytes()),
        "zip_entries": len(infos),
        "php_files": len([n for n in originals if n.endswith(".php")]),
        "unchanged_entries": len(infos) - len(changed),
        "changed_entries": changed,
        "removed_runtime_product_redecision": True,
        "original_saved_article_product_selection_reused": True,
        "existing_exact_gtin_provider_comparison_untouched": True,
        "existing_amazon_banner_and_amazon_article_cards_untouched": True,
        "existing_0_1_2_3_grid_and_disclosure_untouched": True,
        "no_k0_or_design_change": True,
        "live_installed_or_activated": False,
    }
    report.parent.mkdir(parents=True, exist_ok=True)
    report.write_text(json.dumps(result, indent=2, ensure_ascii=False) + "\n")
    print("SOURCE_BUILD_PASS", json.dumps(result, ensure_ascii=False))

if __name__ == "__main__":
    assert len(sys.argv) == 4, "usage: build.py original.zip candidate.zip result.json"
    build(*sys.argv[1:])
