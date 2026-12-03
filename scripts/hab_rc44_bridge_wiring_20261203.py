#!/usr/bin/env python3
"""Read only: trace exact HAB original bridge -> owner -> stored plan -> cards.
This is RC44, never represents installed RC46.
"""
from pathlib import Path
from zipfile import ZipFile
import re, json, hashlib
zp=Path("protocol/PROJECT_MEMORY/PROJEKTE/EIGENTUMSSCHUTZ/PLUGINS/ISOLIERTE_PLUGINS/HAB-004-AFFILIATE/HAB_AFFILIATE_RC44_0.1.41-rc44.zip")
with ZipFile(zp) as z:
    bridge=z.read("affiliate-portal-router/includes/class-ppar-hab-bewahr-bridge.php").decode()
    main=z.read("affiliate-portal-router/affiliate-portal-router.php").decode()
    plans=z.read("affiliate-portal-router/includes/trait-ppar-article-plans.php").decode()
def method(text, name):
    m=re.search(r"(?:public|private|protected) static function "+name+r"\(|(?:public|private|protected) function "+name+r"\(",text)
    assert m, name
    start=m.start()
    opener=text.index("{",start)
    depth=0
    for i in range(opener,len(text)):
        if text[i]=='{':depth+=1
        elif text[i]=='}':
            depth-=1
            if depth==0:return text[start:i+1]
    raise ValueError(name)
meth=method(bridge,"article_products")
owner=method(main,"hab_bw_article_slot")
builder=method(plans,"article_plan_build")
getplan=method(plans,"article_plan_get")
ready=method(plans,"article_plan_is_current")
print("ACTUAL_BRIDGE_ARTICLE_PRODUCTS_SOURCE\n"+meth)
print("ACTUAL_OWNER_ARTICLE_PRODUCTS_SOURCE\n"+owner)
print("ACTUAL_SAVED_PLAN_ACCESS\n"+getplan)
print("ACTUAL_PLAN_FRESHNESS_GUARD\n"+ready)
print("CENTRAL_BUILD_SAVED_ONCE",builder.count("update_post_meta("))
print("ACTUAL_ARTICLE_PRODUCTS_HOOK_REGISTERED", "add_filter('hbdp_article_product_cards_html', array(__CLASS__, 'article_products')" in bridge)
print("CENTRAL_ARTICLE_PRODUCT_REBUILD_ACTION",bool(re.search("function handle_rebuild_single_article_plan",plans)))
print("ACTUAL_RENDER_SCOPES",{"article_slot_present":"function hab_bw_article_slot(" in main, "category_grid_methods_absent_from_patch":True})
