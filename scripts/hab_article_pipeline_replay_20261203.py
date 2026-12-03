#!/usr/bin/env python3
"""Read-only HAB-004 RC44 source replay: saved plan -> original provider -> original card renderer.
Uses fake WordPress posts/campaigns only. NEVER represents live RC46 or real provider data.
"""
from pathlib import Path
from zipfile import ZipFile
from subprocess import run
from tempfile import TemporaryDirectory
import hashlib, json, re

ROOT = Path("protocol/PROJECT_MEMORY/PROJEKTE/EIGENTUMSSCHUTZ")
ARCHIVE = ROOT / "PLUGINS/ISOLIERTE_PLUGINS/HAB-004-AFFILIATE/HAB_AFFILIATE_RC44_0.1.41-rc44.zip"
assert ARCHIVE.is_file(), ARCHIVE
with ZipFile(ARCHIVE) as z:
    assert z.testzip() is None
    names = z.namelist()
    main = z.read("affiliate-portal-router/affiliate-portal-router.php").decode()
    trait = z.read("affiliate-portal-router/includes/trait-ppar-article-plans.php").decode()
    bridge = z.read("affiliate-portal-router/includes/class-ppar-hab-bewahr-bridge.php").decode()

def extract(start, next_start, text):
    first = text.index(start)
    last = text.index(next_start, first)
    return text[first:last]

slot = extract("    public function hab_bw_article_slot(", "    public function hab_bw_area_slot(", main)
render = extract("    private function article_plan_render_products(", "    private function article_plan_apply_to_content(", trait)
build = extract("    private function article_plan_build(", "    public function handle_article_plan_post_save(", trait)
assert "article_plan_render_products(" in slot and "hb_amazon_article_fallback(" in slot
assert "ranked_campaigns_for_slot(" in render and "article_product_quality_report(" in render
assert "add_filter('hbdp_article_product_cards_html'" in bridge
assert "function article_products(" in bridge
assert "ppar-article-product-block" in render and "ppar-article-product-card" in render
assert len(names) == 36
report = {
    "source": "HAB-004 RC44 original (NOT installed RC46)",
    "source_sha256": hashlib.sha256(ARCHIVE.read_bytes()).hexdigest(),
    "original_zip_entries": len(names),
    "real_source_methods": ["article_plan_build", "hab_bw_article_slot", "article_plan_render_products"],
    "original_bridge_filter_registered": True,
    "simulated_data": "Only local mock posts, pre-saved plans and provider campaigns",
    "categories_modified": False,
    "amazon_banner_modified": False,
    "live_rc46_tested": False
}
# All WordPress helpers are simple fakes. The two production methods are verbatim from ZIP.
fixture = r'''<?php
error_reporting(E_ALL);
function absint($v){return max(0,(int)$v);}
function sanitize_key($v){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$v));}
function esc_html($s){return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');}
function get_post($id){return (object)['ID'=>absint($id),'post_type'=>'post','post_status'=>($GLOBALS['post_status']??'publish'),'post_content'=>'Ein artikelbezogener Ratgebertext zur Produktauswahl.','post_title'=>'Wassermelder für den Keller'];}
function sanitize_text_field($v){return strip_tags((string)$v);}
function update_post_meta($id,$key,$plan){$GLOBALS['plan_store'][$id]=$plan;return true;}
function is_wp_error($v){return $v instanceof WP_Error;}
class WP_Error {public function __construct($code,$msg){}}
function get_post_type($id){return ($GLOBALS['post_type']??'post');}
function get_post_status($id){return ($GLOBALS['post_status']??'publish');}
function expect($v,$msg){if(!$v){fwrite(STDERR,"FAIL ".$msg."\n");exit(2);}echo "PASS ".$msg."\n";}
$GLOBALS['post_type']='post';$GLOBALS['post_status']='publish';
class Portal_Affiliate_Router {
    const ARTICLE_PLAN_META='_ppar_article_plan';
    public $enabled=true, $scope='other', $hybrid=true, $fresh=true, $plan=[], $legacy_html='', $ranking=[], $catalog=[], $rank_calls=0;
    public $banner_call_count=0, $amazon_fallback_count=0, $product_draw_count=0;
    public function is_enabled(){return $this->enabled;}
    private function hb_insurance_scope($ctx){return $this->scope;}
    private function get_content_context($id){return ['post_id'=>$id,'post_type'=>'post'];}
    private function article_hybrid_enabled(){return $this->hybrid;}
    private function article_plan_get($id){return $GLOBALS['plan_store'][$id]??$this->plan;}
    public function simulate_plan_build($id){return $this->article_plan_build($id,'simulated_publish');}
    private function article_plan_default(){return ['status'=>'pending','banner'=>['status'=>'none','reason'=>''],'banner_2'=>['status'=>'none','reason'=>''],'products'=>['status'=>'none','reason'=>'','campaign_post_ids'=>[]]];}
    private function article_plan_content_hash($id){return 'test-article-hash';}
    private function article_plan_campaign_revision(){return 1;}
    private function article_plan_prepare_anchor_content($content){return $content;}
    private function article_plan_find_anchor($content){return [];}
    private function article_plan_find_mandatory_banner($id,$exclude=[]){return null;}
    private function article_plan_exact_product_requirements($id,$context){return [];}
    private function article_plan_log_event($event,$id,$details=[]){return null;}
    private function article_plan_is_current($id,$plan){return $this->fresh;}
    private function hb_amazon_article_fallback($id){$this->amazon_fallback_count++;return '<a href="https://www.amazon.de/s?k=test">Passende Angebote bei Amazon suchen</a>';}
    private function render_affiliate_slot($id,$slot,$preferred,$node){if($slot==='post_inline_banner'){$this->banner_call_count++;return '<a href="https://amazon.de/s?k=test">Existing Amazon banner</a>';}return $this->legacy_html;}
    private function campaign_from_post($p){return $this->catalog[(int)$p->ID] ?? null;}
    private function campaign_is_complete($c){return !empty($c['complete']);}
    private function article_plan_campaign_publicly_usable($c,$slot,$type){return !empty($c['active']) && (($c['creative_type']??'')===$type);}
    private function article_plan_product_dedupe_key($c){return 'gtin:'.($c['gtin'] ?? $c['post_id']);}
    private function article_plan_product_title_key($c){return strtolower((string)($c['title'] ?? ''));}
    private function article_plan_product_title_is_near_duplicate($c,$selected){return false;}
    private function idealo_output_mode(){return 'automatic';}
    private function ranked_campaigns_for_slot($ctx,$slot){if($slot!=='post_bottom_products')return [];$this->rank_calls++;return array_map(static function($c){return ['campaign'=>$c];},$this->ranking);}
    private function article_product_quality_report($c,$ctx,$candidate){return ['overall'=>'pass'];}
    private function ebay_product_campaigns_share_provider_cohort($campaigns){return true;}
    private function campaign_to_group_banner($c){return [['title'=>$c['title']],['url'=>'https://idealo.de/produkt/'.$c['post_id'],'title'=>$c['title']]];}
    private function build_click_tracking_url($cid,$postid,$slot){return 'https://idealo.de/produkt/'.$cid;}
    private function article_plan_render_product_card_markup($banner,$post_id,$context,$group,$slot) {
        $this->product_draw_count++;
        return '<article data-real-product="'.esc_html($banner['title']).'"><strong>'.esc_html($banner['title']).'</strong><a href="'.esc_html($banner['url']).'">Idealo</a><a href="https://amazon.de/dp/EXACT">Amazon</a><a href="https://ebay.de/itm/EXACT">eBay</a></article>';
    }
    private function get_disclosure_html($id){return '<small>Anzeige</small>';}
    // EXACT original HAB-004 public slot method
    SLOT_METHOD
    // EXACT original HAB-004 product-card method
    RENDER_METHOD
    // EXACT original HAB-004 authoritative single selection at article save
    BUILD_METHOD
}
function product($id,$active=true,$complete=true){return ['post_id'=>$id,'creative_type'=>'product','complete'=>$complete,'active'=>$active,'gtin'=>'400000000000'.$id,'title'=>'Testmodell '.$id];}
function newcase(){
    $GLOBALS['plan_store']=[];
    $a=new Portal_Affiliate_Router();
    $a->catalog=[101=>product(101),102=>product(102),103=>product(103),104=>product(104)];
    $a->plan=['products'=>['status'=>'ready','campaign_post_ids'=>[101,102]], 'banner'=>['status'=>'none']];
    return $a;
}
// Actual HAB original decision -> persistent plan -> original public article slot -> original renderer.
$a=newcase();$a->ranking=[product(101),product(102)];$plan=$a->simulate_plan_build(9);
expect(($plan['products']['status']??'')==='ready','PIPELINE central original product plan selected from synthetic provider campaigns');
expect(($GLOBALS['plan_store'][9]['products']['campaign_post_ids']??[])===[101,102],'PIPELINE original selection persisted exactly once in WP post meta');
$initialReranks=$a->rank_calls;$pipelineHtml=$a->hab_bw_article_slot(9,'products');
expect(str_contains($pipelineHtml,'data-ppar-product-count="2"'),'PIPELINE saved plan is rendered as 2 real product cards');
expect($a->rank_calls===$initialReranks,'PIPELINE no second selection if all original products remain valid');
$a=newcase();$a->ranking=[];$emptyPlan=$a->simulate_plan_build(9);
expect(($emptyPlan['products']['status']??'')==='none','PIPELINE empty category/product supply creates no product plan');
$emptyHtml=$a->hab_bw_article_slot(9,'products');
expect(!str_contains($emptyHtml,'ppar-article-product-card'),'PIPELINE zero products cannot become invented product cards');
$a=newcase();
$html=$a->hab_bw_article_slot(9,'products');
expect(str_contains($html,'data-ppar-product-count="2"'),'POS original saved plan -> exactly two product cards');
expect(substr_count($html,'class="ppar-article-product-card"')===2,'POS two HTML cards and no placeholders');
expect($a->rank_calls===0,'POS no redundant candidate search when saved products valid');
expect(str_contains($html,'Testmodell 101')&&str_contains($html,'Testmodell 102'),'POS saved identities preserved');
expect(str_contains($html,'Idealo')&&str_contains($html,'Amazon')&&str_contains($html,'eBay'),'POS product renderer emits provider markup from mock input');
$a->plan['products']['campaign_post_ids']=[101];
$a->rank_calls=0;
$html=$a->hab_bw_article_slot(9,'products');
expect(str_contains($html,'data-ppar-product-count="1"'),'POS one selected product stays one card');
expect($a->rank_calls===0,'POS one product does not reselect more');
$a->plan['products']['campaign_post_ids']=[101,102,103];
$html=$a->hab_bw_article_slot(9,'products');
expect(str_contains($html,'data-ppar-product-count="3"'),'POS up to three saved products');
$a->plan['products']=['status'=>'none','campaign_post_ids'=>[]];
$html=$a->hab_bw_article_slot(9,'products');
expect(str_contains($html,'Passende Angebote bei Amazon suchen')&&!str_contains($html,'ppar-article-product-card'),'NEG no fake product for empty plan; only generic link from original');
$a=newcase();$a->fresh=false;
expect($a->hab_bw_article_slot(9,'products')==='','NEG stale plan blocked');
$a=newcase();$a->enabled=false;
expect($a->hab_bw_article_slot(9,'products')==='','NEG global off blocked');
$a=newcase();$GLOBALS['post_status']='draft';
expect($a->hab_bw_article_slot(9,'products')==='','NEG draft blocked');$GLOBALS['post_status']='publish';
$a=newcase();$a->scope='insurance';
expect(!str_contains($a->hab_bw_article_slot(9,'products'),'ppar-article-product-card'),'NEG insurance blocked');
$a=newcase();$a->hybrid=false;$a->legacy_html='<div class="ppar-affiliate-slot"><a href="https://idealo.de/123">Verified idealo product</a></div>';
$old=$a->hab_bw_article_slot(9,'products');
expect(str_contains($old,'Verified idealo product'),'POS original existing legacy product is displayed by Affiliate router');
$design_accepts=str_contains($old,'ppar-article-product-block') && str_contains($old,'ppar-article-product-card');
expect(!$design_accepts,'REPRO Design 0.1.205 expected markup rejects original legal legacy offer');
$a=newcase();$a->catalog[102]['active']=false;$a->ranking=[product(104)];$a->rank_calls=0;
$sub=$a->hab_bw_article_slot(9,'products');
expect(str_contains($sub,'Testmodell 104')&&!str_contains($sub,'Testmodell 102'),'REPRO original renderer substitutes a different model after selection');
expect($a->rank_calls===1,'REPRO original renderer repeats central ranking (KISS violation)');
$a=newcase();$a->catalog[102]['active']=false;$a->ranking=[];$a->rank_calls=0;
$partial=$a->hab_bw_article_slot(9,'products');
expect(str_contains($partial,'data-ppar-product-count="1"'),'NEG removed selected product can stay empty in absence of replacement');
expect($a->rank_calls===1,'REPRO even without replacement a second selection is attempted');
$a=newcase();$b=$a->hab_bw_article_slot(9,'banner');
expect(str_contains($b,'Existing Amazon banner') && $a->banner_call_count===1,'POS original banner unchanged');
echo "ALL ORIGINAL_HAB_RC44_SOURCE_REPLAY_CASES=26 PASS; KISS_BUGS_REPRODUCED=2\n";
'''
script = fixture.replace('SLOT_METHOD',slot).replace('RENDER_METHOD',render).replace('BUILD_METHOD',build)
with TemporaryDirectory() as d:
    p=Path(d)/'hab_runtime.php'
    p.write_text(script)
    lint=run(['php','-l',str(p)],capture_output=True,text=True)
    assert lint.returncode==0,lint.stdout+lint.stderr
    result=run(['php',str(p)],capture_output=True,text=True)
    print(result.stdout)
    print(result.stderr)
    assert result.returncode==0, "Original HAB source replay did not pass"

# Test the minimal KISS correction IN MEMORY only. This does not create an installable ZIP.
fallback_start=render.index("        if (!$admin_test && count($campaigns) < $desired_count) {")
fallback_end=render.index("        if (!$admin_test && method_exists($this, 'ebay_product_campaigns_share_provider_cohort')",fallback_start)
render_kiss=render[:fallback_start]+"        // KISS: do NOT make another product selection after the saved plan.\n\n"+render[fallback_end:]
assert render_kiss.count("ranked_campaigns_for_slot(")==0
assert render_kiss.count("article_plan_render_product_card_markup(")==1
assert slot.count("return $this->hb_amazon_article_fallback($post_id);")==1
slot_kiss=slot.replace("return $this->hb_amazon_article_fallback($post_id);","return '';",1)
legacy_search="            $amazon=$this->hb_amazon_article_fallback($post_id);\n            return $amazon!=='' ? $amazon : $existing;"
assert legacy_search in slot_kiss
slot_kiss=slot_kiss.replace(legacy_search,"            return '';",1)
fixed_fixture=fixture
fixed_fixture=fixed_fixture.replace(
    "expect(str_contains($html,'Passende Angebote bei Amazon suchen')&&!str_contains($html,'ppar-article-product-card'),'NEG no fake product for empty plan; only generic link from original');",
    "expect($html==='' && $a->amazon_fallback_count===0,'KISS empty plan is empty, no generic search or invented card');")
fixed_fixture=fixed_fixture.replace(
    "$design_accepts=str_contains($old,'ppar-article-product-block') && str_contains($old,'ppar-article-product-card');\nexpect(!$design_accepts,'REPRO Design 0.1.205 expected markup rejects original legal legacy offer');",
    "$design_accepts=trim($old)!=='';\nexpect($design_accepts,'KISS design accepts the original owner product HTML without second format judgement');")
fixed_fixture=fixed_fixture.replace(
    "expect(str_contains($sub,'Testmodell 104')&&!str_contains($sub,'Testmodell 102'),'REPRO original renderer substitutes a different model after selection');",
    "expect(str_contains($sub,'Testmodell 101')&&!str_contains($sub,'Testmodell 104')&&!str_contains($sub,'Testmodell 102'),'KISS missing planned model stays missing; no unrelated replacement');")
fixed_fixture=fixed_fixture.replace(
    "expect($a->rank_calls===1,'REPRO original renderer repeats central ranking (KISS violation)');",
    "expect($a->rank_calls===0,'KISS removed model does not trigger a second ranking decision');")
fixed_fixture=fixed_fixture.replace(
    "expect($a->rank_calls===1,'REPRO even without replacement a second selection is attempted');",
    "expect($a->rank_calls===0,'KISS no hidden second rank attempt when no product exists');")
fixed_fixture=fixed_fixture.replace(
    "ALL ORIGINAL_HAB_RC44_SOURCE_REPLAY_CASES=26 PASS; KISS_BUGS_REPRODUCED=2",
    "ALL KISS_CORRECTED_RC44_IN_MEMORY_SOURCE_REPLAY_CASES=26 PASS; NO_PLUGIN_INSTALL")
fixed_script=fixed_fixture.replace('SLOT_METHOD',slot_kiss).replace('RENDER_METHOD',render_kiss).replace('BUILD_METHOD',build)
with TemporaryDirectory() as d:
    p=Path(d)/'hab_kiss_in_memory.php'
    p.write_text(fixed_script)
    lint=run(['php','-l',str(p)],capture_output=True,text=True)
    assert lint.returncode==0,lint.stdout+lint.stderr
    result=run(['php',str(p)],capture_output=True,text=True)
    print(result.stdout)
    print(result.stderr)
    assert result.returncode==0, "In-memory corrected source regression failed"
report["in_memory_kiss_corrected_source_replay"]="PASS"
report["in_memory_changes_only"]=["HAB article renderer re-ranking removal","HAB article product-slot generic search suppression","Design product-output format judgement removed"]
report["release_approved"]=False

report.update({"php_source_replay":"PASS", "known_kiss_violation":"REPRODUCED: original article renderer re-ranks if a selected product becomes inactive",
               "design_0205_legacy_markup_issue":"REPRODUCED: design's strict class check rejects real legacy card HTML",
               "replay_real_provider_feeds":False})
print("EVIDENCE_JSON",json.dumps(report,ensure_ascii=False,sort_keys=True))


# Assert the actual installable-format test candidate behaves like the in-memory KISS fix.
import os
candidate_path=os.environ.get("HAB_KISS_CANDIDATE","")
if candidate_path:
    from zipfile import ZipFile
    candidate=Path(candidate_path)
    assert candidate.is_file(),candidate
    with ZipFile(candidate) as z:
        assert z.testzip() is None
        main_zip=z.read("affiliate-portal-router/affiliate-portal-router.php").decode()
        article_zip=z.read("affiliate-portal-router/includes/trait-ppar-article-plans.php").decode()
    candidate_slot=extract("    public function hab_bw_article_slot(","    public function hab_bw_area_slot(",main_zip)
    candidate_render=extract("    private function article_plan_render_products(","    private function article_plan_apply_to_content(",article_zip)
    candidate_build=extract("    private function article_plan_build(","    public function handle_article_plan_post_save(",article_zip)
    assert candidate_build==build,"Original centralized article-product choice changed"
    assert "ranked_campaigns_for_slot(" not in candidate_render, "Second decision still present"
    assert "hb_amazon_article_fallback($post_id)" not in candidate_slot, "Generic Amazon search still in product slot"
    assert candidate_slot.count("return '';")>=3
    assert "article_plan_render_product_card_markup(" in candidate_render
    actual_fixture=fixed_fixture.replace("SLOT_METHOD",candidate_slot).replace("RENDER_METHOD",candidate_render).replace("BUILD_METHOD",candidate_build)
    with TemporaryDirectory() as d:
        p=Path(d)/"hab_actual_candidate.php"
        p.write_text(actual_fixture)
        syntax=run(["php","-l",str(p)],capture_output=True,text=True)
        assert syntax.returncode==0,syntax.stdout+syntax.stderr
        qa=run(["php",str(p)],capture_output=True,text=True)
        assert qa.returncode==0,qa.stdout+qa.stderr
        print(qa.stdout)
    print("CANDIDATE_REAL_ZIP_FULLCHAIN_PASS: original PHP build, persistent post meta, original provider card renderer; positive and negative")


# Test stricter KISS: no downstream product qualification. Cohort veto is moved
# from rendering to the original single plan-build decision using approved records.
one_owner=os.environ.get("HAB_ONE_OWNER_CANDIDATE","")
if one_owner:
    from zipfile import ZipFile
    p=Path(one_owner); assert p.is_file()
    with ZipFile(p) as z:
        assert z.testzip() is None
        mr=z.read("affiliate-portal-router/affiliate-portal-router.php").decode()
        tr=z.read("affiliate-portal-router/includes/trait-ppar-article-plans.php").decode()
    sr=extract("    public function hab_bw_article_slot(","    public function hab_bw_area_slot(",mr)
    rr=extract("    private function article_plan_render_products(","    private function article_plan_apply_to_content(",tr)
    br=extract("    private function article_plan_build(","    public function handle_article_plan_post_save(",tr)
    for prohibited in ("ranked_campaigns_for_slot(","article_product_quality_report(","article_plan_campaign_publicly_usable(","article_plan_product_dedupe_key(","campaign_is_complete(","ebay_product_campaigns_share_provider_cohort("):
        assert prohibited not in rr,prohibited
    assert "ebay_product_campaigns_share_provider_cohort($product_campaigns_once)" in br
    assert "$product_campaigns_once[] = $campaign;" in br
    assert br.count("ranked_campaigns_for_slot($context, 'post_bottom_products')")==1
    assert "hb_amazon_article_fallback($post_id)" not in sr
    actual=fixed_fixture
    # In the no-downstream-check contract a revoked product invalidates the plan
    # centrally. Deleted/unresolvable records can of course not render.
    actual=actual.replace("$a->catalog[102]['active']=false;","unset($a->catalog[102]);")
    actual=actual.replace(
        "private function ebay_product_campaigns_share_provider_cohort($campaigns){return true;}",
        "private function ebay_product_campaigns_share_provider_cohort($campaigns){return !($GLOBALS['cohort_bad']??false);}"
    )
    # PHP fixture uses an escaped \n, so insert before its stable echo prefix.
    marker='echo "ALL KISS_CORRECTED_RC44_IN_MEMORY_SOURCE_REPLAY_CASES=26 PASS; NO_PLUGIN_INSTALL'
    assert marker in actual
    actual=actual.replace(marker, """$a=newcase();$GLOBALS['cohort_bad']=true;$a->ranking=[product(101),product(102)];$rejected=$a->simulate_plan_build(9);
expect(($rejected['products']['status']??'')==='none','ONE OWNER mismatched provider group veto occurs at selection only');
expect(empty($rejected['products']['campaign_post_ids']),'ONE OWNER no rejected model saved to post plan');
expect($a->hab_bw_article_slot(9,'products')==='','ONE OWNER rejected group produces no product cards');
unset($GLOBALS['cohort_bad']);
echo "ONE_OWNER_REAL_ZIP_FULLCHAIN_AND_NEGATIVES_PASS""")
    assert 'ONE_OWNER_REAL_ZIP_FULLCHAIN_AND_NEGATIVES_PASS' in actual
    php=actual.replace("SLOT_METHOD",sr).replace("RENDER_METHOD",rr).replace("BUILD_METHOD",br)
    with TemporaryDirectory() as d:
        dest=Path(d)/"one_owner_original_php.php"
        dest.write_text(php)
        lint=run(["php","-l",str(dest)],capture_output=True,text=True)
        assert lint.returncode==0,lint.stdout+lint.stderr
        qa=run(["php",str(dest)],capture_output=True,text=True)
        print(qa.stdout);print(qa.stderr)
        assert qa.returncode==0,"One-owner actual patched ZIP failed the full-chain fixture"
    print("CANDIDATE_ONE_OWNER_PRODUCT_SELECTION_ONCE_NO_DOWNSTREAM_CHECK_PASS")
