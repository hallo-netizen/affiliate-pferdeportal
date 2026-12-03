"""Extract exact methods from previously inspected original affiliate ZIP for an isolated test.
Only two method bodies have live Hab fingerprints; helpers are from the archived Pferdeatelier original.
"""
import zipfile,re,hashlib,json,sys,pathlib
z=zipfile.ZipFile(sys.argv[1]); report=json.load(open(sys.argv[2])); output=pathlib.Path(sys.argv[3]); root='affiliate-portal-router/'
main=z.read(root+'pferdeportal-affiliate-router.php').decode(); trait=z.read(root+'includes/trait-ppar-article-plans.php').decode()
def method(src,name):
    m=re.search(r'^    private function '+re.escape(name)+r'\([^\n]*\) \{\n.*?^    \}\n',src,re.S|re.M)
    assert m, name
    return m.group(0)
names=['affiliate_normalize_product_identifiers','affiliate_campaign_product_identifiers','affiliate_campaign_matches_exact_identifiers']
methods=[method(main,n) for n in names]+[method(trait,'article_plan_exact_product_requirements')]
record=report['affiliate_interfaces']['Portal_Affiliate_Router']
for m,k in [(methods[-2],'identifier_match'),(methods[-1],'requirements')]:
    assert hashlib.sha256(m.encode()).hexdigest()==record[k]['method_sha256'],f'Original live fingerprint mismatch: {k}'
# WordPress sanitizer and cache are deliberately mocked; no other plugin code called outside isolated test.
output.write_text('<?php\nclass OriginalMatcherFixture {\n const ARTICLE_PLAN_SCHEMA="fixture";\n private function ranked_campaign_sanitize_text_request_cached($s){return trim((string)$s);}\n'+''.join(methods)+'\n public function requirements(){return $this->article_plan_exact_product_requirements(123,[]);}\n public function matches($c,$ids){return $this->affiliate_campaign_matches_exact_identifiers($c,$ids);}\n}\n')
print('PASS: original exact requirement and matching method fingerprints match actual Hab inspection; helper methods from archived Pferdeatelier; isolated fixture, not live integration.')
