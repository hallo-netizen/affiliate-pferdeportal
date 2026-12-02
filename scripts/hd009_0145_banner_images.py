from pathlib import Path
from zipfile import ZipFile
import re,json,hashlib,subprocess
src=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.44.zip')
out=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.45.zip')
design=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.824.zip')
assert hashlib.sha256(src.read_bytes()).hexdigest()=='43b0564cebdc5d7a2bb068126b025bed327765026eabeec26525622ee69fe636'
root='affiliate-portal-router/'
main=root+'hobby-depot-affiliate-router.php'
css=root+'assets/hdar-amazon-start.css'
start=root+'includes/class-hdar-amazon-start.php'
asset=root+'assets/hdar-amazon-search-targets-v0143.json'
with ZipFile(src) as z:
    infos=z.infolist();data={i.filename:z.read(i) for i in infos}
# Inspect exact Hab original: verified world motif, photo, title, badge in one link.
hab=next(Path('/tmp').glob('HAB*RC44*.zip'))
with ZipFile(hab) as z:
    for n in z.namelist():
        if n.endswith('trait-ppar-hb-amazon.php'):
            h=z.read(n).decode()
            assert 'ppar-hb-amazon-house-photo' in h and 'hb-amazon-world-' in h
        if n.endswith('.css'):
            h=z.read(n).decode()
            for l in h.splitlines():
                if 'ppar-hb-amazon-house' in l:print('HAB_REFERENCE_CSS',l[:400])
owners=json.loads(data[asset])
# Existing original design photos only. Exact hobby identity first, original group
# motif second, Hab-style fixed world motif last. Never use an unrelated article
# photograph or provider product photo; no new images or remote requests.
with ZipFile(design) as z:
    names=set(z.namelist())
    candidates={}
    for n in names:
        m=re.fullmatch(r'affiliate-portal-template-kit/assets/(hobby-depot-v(\d+)/hobby-masters/([^/]+)\.webp)',n)
        if m:candidates.setdefault(m[3],[]).append((int(m[2]),m[1]))
    counts={'hobby':0,'group':0,'world':0}
    for owner,row in owners.items():
        world,group,*_=row['path'].split('/')
        paths=sorted(candidates.get(owner,[]),reverse=True)
        choices=[]
        for _,p in paths:
            choices.append(['design',p,'hobby'])
        p='hobby-depot-v150617/hero-masters-v150684/'+group+'.webp'
        if 'affiliate-portal-template-kit/assets/'+p in names:choices.append(['design',p,'group'])
        p='hdar-world-'+world+'.webp'
        assert root+'assets/'+p in data,(owner,p)
        choices.append(['affiliate',p,'world'])
        row['banner_images']=choices
        counts[choices[0][2]]+=1
    print('IMAGE_COVERAGE',counts,'OF',len(owners))
    print('AIRBRUSH_IMAGE',owners['airbrush']['banner_images'])
    assert len(owners)==381 and owners['airbrush']['banner_images'][0][2] in ('hobby','group')
    # Confirm source file is a real existing WebP for all mapped images.
    for row in owners.values():
        for source,path,level in row['banner_images']:
            b=z.read('affiliate-portal-template-kit/assets/'+path) if source=='design' else data[root+'assets/'+path]
            assert b[:4]==b'RIFF' and b[8:12]==b'WEBP',(source,path)
data[asset]=json.dumps(owners,ensure_ascii=False,separators=(',',':')).encode()
s=data[main].decode()
def once(s,a,b):
    assert s.count(a)==1,(a[:120],s.count(a))
    return s.replace(a,b,1)
s=once(s,"return array('status'=>'ready','query'=>$query,'label'=>$query,'owner'=>$owner);","return array('status'=>'ready','query'=>$query,'label'=>$query,'owner'=>$owner,'banner_images'=>$owners[$owner]['banner_images']??array());")
s=once(s,"        // Register square: use the approved topic photo with a different crop.",r'''        // Article house ads follow Hab's fixed thematic photo concept, with
        // exact Hobby Depot master/group assets before the original world fallback.
        if ($article_slot) {
            $photo='';
            foreach((array)($target['banner_images']??array()) as $candidate){
                list($source,$relative,$level)=$candidate;
                if(strpos($relative,'..')!==false || !preg_match('~^[a-zA-Z0-9/_-]+\.webp$~D',$relative))continue;
                if($source==='design' && defined('WP_PLUGIN_DIR') && is_file(WP_PLUGIN_DIR.'/affiliate-portal-template-kit/assets/'.$relative)){
                    $photo=plugins_url('affiliate-portal-template-kit/assets/'.$relative);
                } elseif($source==='affiliate' && is_file(__DIR__.'/assets/'.$relative)){
                    $photo=plugins_url('assets/'.$relative,__FILE__);
                }
                if($photo!=='')break;
            }
            if($photo==='')return '';
        }
        // Register square: use the approved topic photo with a different crop.''')
s=once(s,"(string)($context['post_type'] ?? '') !== 'post';\n        if ($use_photo)", "($article_slot || (string)($context['post_type'] ?? '') !== 'post');\n        if ($use_photo)")
s=once(s,"        $category_class = $category_banner ? ' hdar-ci-amazon-banner-category' : '';","        $category_class = $category_banner ? ' hdar-ci-amazon-banner-category' : '';\n        if ($article_slot) $category_class.=' hdar-ci-amazon-banner-article-v0145';")
s=once(s,'Version: 0.1.44','Version: 0.1.45')
data[main]=s.encode()
t=data[start].decode()
t=once(t,"array(), '0.1.44');","array(), '0.1.45');")
data[start]=t.encode()
# Existing article banner only. Photo is the full square/wide area with a light
# title band; black official Amazon mark stays unchanged on a warm orange CTA.
# Higher specificity than existing HD003 sidebar CTA hover, without affecting
# idealo, eBay, category banners, or any other placement.
c=data[css].decode()+r'''
/* HD009 0.1.45 – HAB thematic photo layout, existing Hobby banner only. */
body #content .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] a.hdar-ci-amazon-banner.hdar-ci-amazon-banner-article-v0145{
 position:relative!important;display:block!important;isolation:isolate;overflow:hidden!important;
}
body #content .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] .hdar-ci-amazon-banner-article-v0145 .hdar-ci-photo{
 position:absolute!important;inset:0!important;width:100%!important;height:100%!important;z-index:0!important;
}
body #content .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] .hdar-ci-amazon-banner-article-v0145 .hdar-ci-photo>img{
 position:absolute!important;inset:0!important;display:block!important;width:100%!important;height:100%!important;max-width:none!important;max-height:none!important;object-fit:cover!important;object-position:center!important;opacity:1!important;filter:none!important;
}
body #content .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] .hdar-ci-amazon-banner-article-v0145 .hdar-ci-content{
 position:absolute!important;top:0!important;left:0!important;right:0!important;bottom:auto!important;width:100%!important;height:auto!important;min-height:0!important;max-height:none!important;padding:9px 10px 12px!important;background:linear-gradient(180deg,rgba(255,255,255,.97),rgba(255,255,255,.86) 78%,rgba(255,255,255,0))!important;z-index:2!important;
}
body #content .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] .hdar-ci-amazon-banner-article-v0145 .hdar-ci-title{
 color:#193a3e!important;text-shadow:none!important;font-size:clamp(17px,2vw,24px)!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-affiliate-v150816 .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] .hdar-ci-amazon-banner-article-v0145 .hdar-ci-button,
body #content .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] .hdar-ci-amazon-banner-article-v0145 .hdar-ci-button{
 position:absolute!important;z-index:3!important;left:4.2%!important;right:auto!important;bottom:7%!important;top:auto!important;
 display:inline-flex!important;align-items:center!important;gap:6px!important;padding:7px 9px!important;
 background:#ffb13b!important;color:#171717!important;border:1px solid #a95000!important;border-radius:4px!important;box-shadow:0 2px 6px #0005!important;
 width:auto!important;max-width:90%!important;height:auto!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-affiliate-v150816 .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] .hdar-ci-amazon-banner-article-v0145:is(:hover,:focus-visible) .hdar-ci-button{
 background:#f49a17!important;color:#171717!important;
}
body #content .hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] .hdar-ci-amazon-banner-article-v0145 .hdar-ci-button img.hdar-ci-amazon-official{
 position:static!important;display:block!important;width:104px!important;height:auto!important;max-width:100%!important;max-height:24px!important;object-fit:contain!important;filter:none!important;opacity:1!important;
}
'''
data[css]=c.encode()
with ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
with ZipFile(src) as a,ZipFile(out) as b:
    assert a.namelist()==b.namelist() and b.testzip() is None
    changed={n for n in a.namelist() if a.read(n)!=b.read(n)}
    assert changed=={main,start,css,asset},changed
    b.extractall('/tmp/hd009_0145')
    for n in b.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd009_0145/'+n],check=True)
print('COMPLETE_PACKAGE',len(infos),'no added or removed files')
print('FINAL_SHA',hashlib.sha256(out.read_bytes()).hexdigest())
