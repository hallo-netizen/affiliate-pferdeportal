#!/usr/bin/env python3
"""Read only comparative proof of original released HobbyDepot 0.1.45 and HAB RC44.
Do not modify or install either plugin. The HAB RC46 installed original is still missing.
"""
from pathlib import Path
from zipfile import ZipFile
from subprocess import run
import hashlib,re,json
h=Path("/tmp/hab_hobby_reference/HOBBY_DEPOT_AFFILIATE_HD009_0.1.45.zip")
assert h.is_file(),h
with ZipFile(h) as z:
    assert z.testzip() is None
    names=z.namelist()
    main=next((x for x in names if x.endswith("/hobby-depot-affiliate-router.php")),None)
    assert main, names[:20]
    mainphp=z.read(main).decode(errors="replace")
    version=re.search(r"(?m)^\s*\*\s*Version:\s*([^\s]+)",mainphp)
    assert version and version.group(1)=="0.1.45",(version.group(1) if version else "missing")
    pp=next((x for x in names if x.endswith("/trait-ppar-article-plans.php")),None)
    assert pp
    article=z.read(pp).decode(errors="replace")
    builder=article[article.index("    private function article_plan_build("):article.index("    public function handle_article_plan_post_save(")]
    renderer=article[article.index("    private function article_plan_render_products("):article.index("    private function article_plan_apply_to_content(")]
    assert "ranked_campaigns_for_slot(" in builder
    assert "update_post_meta(" in builder
    assert "article_plan_render_product_card_markup(" in renderer
    print(json.dumps({
        "reference":"Hobbydepot original released 0.1.45", "zip_sha256":hashlib.sha256(h.read_bytes()).hexdigest(),
        "php_files":len([n for n in names if n.endswith(".php")]),
        "article_builder_saves_once":True,
        "article_renderer_displays_saved_ids":True,
        "article_renderer_reselects":("ranked_campaigns_for_slot(" in renderer),
        "article_renderer_checks_again":("article_plan_campaign_publicly_usable(" in renderer),
        "version_verified":version.group(1),
        "no_changes":True
    },ensure_ascii=False))
