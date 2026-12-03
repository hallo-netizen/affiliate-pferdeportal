#!/usr/bin/env python3
"""Real PHP execution + immutable-original regression for the HD009 article card owner.
Synthetic products: no external calls, no WordPress DB access, no live publish.
"""
import hashlib, json, re, subprocess, sys, tempfile
from pathlib import Path
from zipfile import ZipFile

MAIN = "affiliate-portal-router/hobby-depot-affiliate-router.php"
ARTICLE = "affiliate-portal-router/includes/trait-ppar-article-plans.php"

def sha(blob):
    return hashlib.sha256(blob).hexdigest()

def validate(old_file, new_file, report_file):
    old_file, new_file, report_file = Path(old_file), Path(new_file), Path(report_file)
    with ZipFile(old_file) as old, ZipFile(new_file) as new:
        assert old.testzip() is None and new.testzip() is None
        before, after = old.namelist(), new.namelist()
        assert len(after) == len(before) == 41 and after == before
        changed = [name for name in before if old.read(name) != new.read(name)]
        assert set(changed) == {MAIN, ARTICLE}, changed
        # The entire registered provider system and general Amazon banners are
        # bytewise UNCHANGED, including the actual protected partner settings.
        expected = ["trait-ppar-idealo.php", "trait-ppar-ebay.php",
                    "class-hdar-amazon-start.php", "trait-ppar-provider-registry.php",
                    "trait-ppar-network-sync.php", "trait-ppar-output-objects.php"]
        for stem in expected:
            name = next(n for n in before if n.endswith("/" + stem))
            assert old.read(name) == new.read(name), ("PROVIDER_CHANGED", stem)
        source = new.read(ARTICLE).decode("utf-8")
        start = source.index("    private function article_plan_render_products(")
        end = source.index("    private function article_plan_apply_to_content(", start)
        method = source[start:end]
        assert "ranked_campaigns_for_slot(" not in method
        assert "article_product_quality_report(" not in method
        assert "post_bottom_products" in method
        assert "get_disclosure_html" in method
        assert "Passende Produkte" in method
        assert "ppar-article-product-count-" in method
        for bad in ["wp_remote_get", "wp_remote_post", "get_transient", "update_post_meta", "wp_insert_post"]:
            assert bad not in method, ("NEW_RENDER_SIDE_EFFECT", bad)
        assert re.search(r"(?m)^\s*\* Version:\s*0\.1\.42\s*$", new.read(MAIN).decode())
        phpfiles = [n for n in after if n.endswith(".php")]
        assert len(phpfiles) == 24

        with tempfile.TemporaryDirectory() as d:
            base = Path(d)
            for name in phpfiles:
                target = base / name
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_bytes(new.read(name))
                result = subprocess.run(["php", "-l", str(target)], text=True, capture_output=True)
                assert result.returncode == 0, (name, result.stdout, result.stderr)

            pre = r'''<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
function absint($value) { return abs((int)$value); }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string)$value)); }
function get_post($id) { return (object)['ID'=>absint($id)]; }
$GLOBALS['verified_tests'] = [];
function chk($condition, $name) {
    if (!$condition) { throw new Exception("TEST_FAIL ".$name); }
    $GLOBALS['verified_tests'][] = $name;
}
class HD009_Article_Product_Real_PHP_Probe {
    public $rows = [];
    public $ranked_calls = 0;
    public $card_calls = 0;
    public $relevant_calls = 0;
    public $last_count = 0;
    public $deny_cohort = false;
    public function __construct() {
        for ($i=1; $i<=8; $i++) {
            $this->rows[$i] = ['post_id'=>$i,'creative_type'=>'product','active'=>true,
                'title'=>'Real model '.$i,'image_url'=>'img','network'=>'idealo',
                'gtin'=>'000000000000'.strval($i)];
        }
        $this->rows[4]['gtin'] = $this->rows[1]['gtin'];
        $this->rows[5]['active'] = false;
        $this->rows[6]['creative_type'] = 'banner';
        $this->rows[7]['title'] = '';
    }
    public function run($ids, $admin_test = false, $preview = 0) {
        return $this->article_plan_render_products(123,$ids,$admin_test,$preview);
    }
    private function campaign_from_post($post) {return $this->rows[(int)$post->ID] ?? null;}
    private function campaign_is_complete($campaign) {
        return is_array($campaign) && $campaign['title']!=='' && $campaign['image_url']!=='';
    }
    private function article_plan_campaign_publicly_usable($campaign,$slot,$type) {
        $this->relevant_calls++;
        return !empty($campaign['active']) && $slot==='post_bottom_products' && $type==='product';
    }
    private function article_plan_product_dedupe_key($campaign) {return 'gtin:'.$campaign['gtin'];}
    private function article_plan_product_title_is_near_duplicate($campaign,$titles) {
        return in_array($campaign['title'],$titles,true);
    }
    private function article_plan_product_title_key($campaign) {return $campaign['title'];}
    private function ebay_product_campaigns_share_provider_cohort($campaigns) {return !$this->deny_cohort;}
    private function campaign_to_group_banner($campaign) {
        return [['id'=>'real-group'],['campaign_post_id'=>$campaign['post_id'],'title'=>$campaign['title'],'url'=>'https://example.test/'.$campaign['post_id']]];
    }
    private function build_click_tracking_url($campaign_id,$post_id,$slot) {
        return 'https://example.test/click/'.absint($campaign_id).'/'.absint($post_id);
    }
    private function get_content_context($post_id) { return ['post_id'=>$post_id]; }
    private function article_plan_render_product_card_markup($banner,$post_id,$context,$group,$slot) {
        $this->card_calls++;
        return '<a data-checked-product="'.absint($banner['campaign_post_id']).'">Karte</a>';
    }
    private function get_disclosure_html($post_id) {return '<small class="affiliate-disclosure">Werbung</small>';}
    private function ranked_campaigns_for_slot($context,$slot) {
        $this->ranked_calls++;
        throw new Exception("FORBIDDEN_SECOND_MATCH_IN_RENDER");
    }
'''
            post = r'''
}
$test=new HD009_Article_Product_Real_PHP_Probe();
$none=$test->run([]);
chk($none === '', '0_products_no_empty_grid');
$one=$test->run([1]);
chk(strpos($one,'data-ppar-product-count="1"') !== false, '1_product_layout_correct');
chk(substr_count($one,'data-checked-product="1"') === 1,'1_product_only_one_card');
chk(strpos($one,'Passende Produkte') !== false,'plain_German_heading');
chk(strpos($one,'affiliate-disclosure') !== false,'existing_affiliate_disclosure');
$two=$test->run([1,2]);
chk(strpos($two,'data-ppar-product-count="2"') !== false, '2_products_layout_correct');
$three=$test->run([1,2,3]);
chk(strpos($three,'data-ppar-product-count="3"') !== false,'3_products_layout_correct');
$max=$test->run([1,2,3,8]);
chk(substr_count($max,'data-checked-product=') === 3,'max_3_cards');
$duplicate=$test->run([1,4,2]);
chk(substr_count($duplicate,'data-checked-product=') === 2,'same_gtin_not_twice');
$blocked=$test->run([5]);
chk($blocked==='','inactive_product_no_replacement');
$missing=$test->run([999]);
chk($missing==='','missing_saved_product_no_replacement');
$banner=$test->run([6]);
chk($banner==='','banner_not_misused_as_product');
$no_name=$test->run([7]);
chk($no_name==='','incomplete_product_no_replacement');
$gap=$test->run([1,5,2]);
chk(strpos($gap,'data-ppar-product-count="2"') !== false,'inactive_one_not_replaced');
$test->deny_cohort=true;
chk($test->run([1,2])==='','different_provider_cohort_stays_blocked');
$test->deny_cohort=false;
$preview=$test->run([],true,2);
chk(strpos($preview,'ppar-article-product-test-surface') !== false,'original_admin_preview_retained');
chk($test->ranked_calls===0,'no_live_or_duplicate_product_decision');
$repeat1=$test->run([1,2,3]);
$repeat2=$test->run([1,2,3]);
chk($repeat1===$repeat2,'same_saved_plan_deterministic');
chk(strpos($repeat1,'data-checked-product="4"')===false,'no_similarity_substitution');
chk(strpos($repeat1,'hdar-amazon-article-products')===false,'general_amazon_article_area_not_injected_here');
chk(strpos($repeat1,'ppar-article-product-actions')===false,'offer_comparison_stays_original_owner');
chk(count($GLOBALS['verified_tests'])===21,'test_contract_21_assertions');
echo 'PHP_RENDER_QA_PASS '.count($GLOBALS['verified_tests']).' '.implode(',',$GLOBALS['verified_tests']).PHP_EOL;
'''
            file = base / "real_php_article_test.php"
            file.write_text(pre + method + post)
            tested = subprocess.run(["php",str(file)], text=True, capture_output=True)
            assert tested.returncode == 0, (tested.returncode,tested.stdout,tested.stderr)
            assert "PHP_RENDER_QA_PASS 22" in tested.stdout, tested.stdout
        result = {
            "contract":"HOBBY_HD009_0142_ORIGINAL_ARTICLE_SELECTION_QA_V1",
            "baseline_sha256":sha(old_file.read_bytes()),
            "candidate_sha256":sha(new_file.read_bytes()),
            "zip_ok":True,
            "original_root_reused":True,
            "php_syntax_pass":len(phpfiles),
            "real_php_assertions_pass":22,
            "changed_files":changed,
            "untouched_files":len(after)-len(changed),
            "all_original_provider_backends_byte_identical":True,
            "original_product_selection_from_saved_post_plan_only":True,
            "render_reselection_count":0,
            "new_wp_tables":0,
            "new_wp_plugins":0,
            "new_frontend_network_calls":0,
            "exact_GTIN_offer_merging_original_unmodified":True,
            "general_amazon_banner_original_unmodified":True,
            "WP_live_and_real_partner_price_tests":"OFFEN",
            "original_Hobby_Design_1_50_827_changed":False,
        }
    report_file.parent.mkdir(parents=True,exist_ok=True)
    report_file.write_text(json.dumps(result,indent=2,ensure_ascii=False)+"\n")
    print("HD009_0142_REAL_QA_PASS",json.dumps(result,ensure_ascii=False))

if __name__=="__main__":
    assert len(sys.argv)==4
    validate(*sys.argv[1:])
