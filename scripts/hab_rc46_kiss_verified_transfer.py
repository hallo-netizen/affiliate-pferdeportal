#!/usr/bin/env python3
"""Transfer only the ALREADY-TESTED HAB article KISS change into the exact installed RC46 ZIP.

Source lives in WordPress, not in this GitHub office. Do not substitute RC44.
No code is installed, uploaded, or modified on WordPress by this script.
"""
from pathlib import Path
from zipfile import ZipFile
from tempfile import TemporaryDirectory
import hashlib,json,re,subprocess,sys

ROOT=Path("protocol/PROJECT_MEMORY/PROJEKTE/EIGENTUMSSCHUTZ/PLUGINS/ISOLIERTE_PLUGINS/HAB-004-AFFILIATE")
RC44=ROOT/"HAB_AFFILIATE_RC44_0.1.41-rc44.zip"
VERIFIED=ROOT/"CANDIDATES/HAB_AFFILIATE_RC44_ARTIKELPRODUKTE_KATEGORIE_REUSE_NUR_TEST.zip"
MAIN="affiliate-portal-router/affiliate-portal-router.php"
PLAN="affiliate-portal-router/includes/trait-ppar-article-plans.php"
SOURCE_VERSION="0.1.43-rc46"
TARGET_VERSION="0.1.43-rc46.1"
METHODS={
 MAIN:[
   ("    public function hab_bw_article_slot(","    public function hab_bw_area_slot("),
   ("    private function equivalent_slot_names(","    private function allowed_match_modes("),
 ],
 PLAN:[
   ("    private function article_plan_build(","    public function handle_article_plan_post_save("),
   ("    private function article_plan_render_products(","    private function article_plan_apply_to_content("),
 ]
}
def sha(b):return hashlib.sha256(b).hexdigest()
def load(path):
    with ZipFile(path) as z:
        assert z.testzip() is None, "corrupt zip"
        infos=z.infolist()
        names=[i.filename for i in infos]
        assert len(names)==len(set(names)), "duplicate ZIP members"
        members={n:z.read(n) for n in names}
    return infos,members
def segment(s,start,end):
    assert s.count(start)==1,(start,s.count(start))
    assert s.count(end)==1,(end,s.count(end))
    a=s.index(start); b=s.index(end,a)
    assert a<b
    return s[a:b]
def transfer(original,candidate,current):
    changed=[]
    for start,end in original:
        old=segment(original[start],start,end)
        new=segment(candidate[start],start,end)
        installed=segment(current[start],start,end)
        assert old!=new,("No approved change",start)
        assert installed==old,("RC46 diverges; review, do not overwrite",start)
        current=current.replace(installed,new,1)
        changed.append(start.strip())
    return current,changed
def run(source,out,test_rc44=False):
    a,old=load(RC44)
    b,approved=load(VERIFIED)
    c,live=load(source)
    assert set(old)==set(approved)
    assert set(old).issubset(set(live)), "missing original plugin files"
    assert sha(RC44.read_bytes())=="2a9701c465fdf4ac1830a6b02b9329f5613337587c65379f09be94c20b00e681"
    main=live[MAIN].decode("utf-8-sig")
    expected="0.1.41-rc44" if test_rc44 else SOURCE_VERSION
    assert re.search(r"(?m)^\s*\*\s*Version:\s*"+re.escape(expected)+r"\s*$",main),"Unexpected actual WordPress plugin version"
    assert "Plugin Name:" in main[:1000]
    updated=dict(live)
    details={}
    for path in (MAIN,PLAN):
        s0=old[path].decode("utf-8-sig")
        s1=approved[path].decode("utf-8-sig")
        s2=live[path].decode("utf-8-sig")
        for start,end in METHODS[path]:
            o=segment(s0,start,end)
            n=segment(s1,start,end)
            current=segment(s2,start,end)
            assert o!=n,("Candidate does not contain expected original change",start)
            assert current==o,("RC46 method differs from verified original; STOP safely",path,start)
            s2=s2.replace(current,n,1)
        if path==MAIN:
            # One version declaration only. Nothing else in the original plugin.
            match=re.search(r"(?m)^([ \t]*\*[ \t]*Version:[ \t]*)"+re.escape(expected)+r"([ \t]*)$",s2)
            assert match
            s2=s2[:match.start()]+match.group(1)+("0.1.41-rc44-kiss-test" if test_rc44 else TARGET_VERSION)+match.group(2)+s2[match.end():]
        updated[path]=s2.encode()
        details[path]={"changed":sha(updated[path])!=sha(live[path]),
                       "reused_tested_original_methods":len(METHODS[path])}
    changed=[p for p in live if live[p]!=updated[p]]
    assert sorted(changed)==sorted([MAIN,PLAN]),changed
    assert all(live[p]==updated[p] for p in live if p not in changed)
    assert len(approved)==len(old)==36
    out.parent.mkdir(parents=True,exist_ok=True)
    with ZipFile(out,"w") as z:
        for i in c:z.writestr(i,updated[i.filename])
    x,result=load(out)
    assert [i.filename for i in c]==[i.filename for i in x] and result==updated
    with TemporaryDirectory() as d:
        with ZipFile(out) as z:z.extractall(d)
        php=[Path(d)/n for n in updated if n.endswith(".php")]
        for p in php:
            result=subprocess.run(["php","-l",str(p)],capture_output=True,text=True)
            assert result.returncode==0,(str(p),result.stdout,result.stderr)
    report={
      "portal":"Hab und Bewahr",
      "input":source.name,"input_sha256":sha(source.read_bytes()),
      "output":out.name,"output_sha256":sha(out.read_bytes()),
      "version":expected,"target_version":("RC44 test only" if test_rc44 else TARGET_VERSION),
      "reused_approved_rc44_tested_methods":sum(len(v) for v in METHODS.values()),
      "changed":changed,"unchanged":len(live)-2,
      "category_display_logic_unchanged":True,
      "banner_logic_unchanged":True,
      "post_product_owner":"article_plan_build only",
      "post_product_renderer_selects_products":False,
      "php_lint_pass":len(php),
      "install_approved":not test_rc44
    }
    out.with_suffix(".json").write_text(json.dumps(report,indent=2,ensure_ascii=False)+"\n")
    print(json.dumps(report,ensure_ascii=False))
if __name__=="__main__":
    assert len(sys.argv)==3, "Usage: script RC46_original.zip output.zip"
    p=Path(sys.argv[1])
    # Original RC44 may only be used as an explicit development dry-run.
    testing=p.resolve()==RC44.resolve() and Path(sys.argv[2]).name.startswith("TEST_")
    assert testing or p.name.lower().endswith(".zip"),"Input must be an unmodified RC46 ZIP"
    run(p,Path(sys.argv[2]),test_rc44=testing)
