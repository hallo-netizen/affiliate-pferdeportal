from pathlib import Path
import zipfile,hashlib,subprocess,sys,re
office=Path('protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS')
src=office/'HD-003-DESIGN-TEMPLATE-KIT/CURRENT.zip'
assert hashlib.sha256(src.read_bytes()).hexdigest()=='3a0e7bca6a7d95eb6f79b3e875be7b78b944eb8a06837dd4805b693944b441a9'
hero='affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php'
main='affiliate-portal-template-kit/pferde-template-kit.php'
with zipfile.ZipFile(src) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    infos=z.infolist();data={i.filename:z.read(i.filename) for i in infos};comment=z.comment
with zipfile.ZipFile(office/'HD-009-AFFILIATE-ZENTRALE/CURRENT.zip') as z:
    for n in z.namelist():
        if n.endswith('trait-ppar-article-plans.php'):
            t=z.read(n).decode();a=t.index('private function article_plan_render_product_card_markup');b=t.index('\n    private function ',a+20);print('NATIVE PRODUCT MARKUP',t[a:b])
        if n.endswith(('.css','.php')):
            t=z.read(n).decode(errors='replace')
            for m in re.finditer(r'[^{}\n]*(?:ppar-article-product-count-1|ppar-article-product-count-2)[^{}\n]*\{[^{}]*\}',t):
                print('ORIGINAL COUNT RULE',n,m.group()[:1500])
s=data[hero].decode()
marker="</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);"
assert s.count(marker)==1
scope='body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817'
css=r'''
/* 1.50.820: article product rail uses the same vertical card at every count.
   Override native wide article-bottom count-specific layouts only in this box. */
S .ppar-article-product-block,
S .ppar-article-product-grid{
 width:100%!important;max-width:100%!important;min-width:0!important;box-sizing:border-box!important;
}
S .ppar-article-product-grid{
 display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:14px!important;
}
S .ppar-article-product-grid .ppar-article-product-card{
 display:flex!important;flex-direction:column!important;align-items:stretch!important;
 width:100%!important;min-width:0!important;max-width:100%!important;box-sizing:border-box!important;
 grid-template-columns:minmax(0,1fr)!important;
}
S .ppar-article-product-grid .ppar-article-product-card .ppar-article-product-link{
 display:flex!important;flex-direction:column!important;align-items:stretch!important;
 grid-template-columns:minmax(0,1fr)!important;grid-template-rows:auto!important;
 width:100%!important;min-width:0!important;max-width:100%!important;box-sizing:border-box!important;
}
S .ppar-article-product-card :is(.ppar-article-product-media,.ppar-article-product-body,.ppar-article-product-content,.ppar-article-product-text,.ppar-article-product-info,.ppar-article-product-main,.ppar-article-product-copy){
 display:flex!important;flex-direction:column!important;align-items:stretch!important;
 grid-area:auto!important;width:100%!important;max-width:100%!important;min-width:0!important;flex:0 0 auto!important;box-sizing:border-box!important;
}
S .ppar-article-product-card .ppar-article-product-media{
 aspect-ratio:4/3!important;height:auto!important;overflow:hidden!important;justify-content:center!important;align-items:center!important;
}
S .ppar-article-product-card .ppar-article-product-media img{
 display:block!important;width:100%!important;height:100%!important;max-width:100%!important;max-height:100%!important;object-fit:contain!important;
}
S .ppar-article-product-card .ppar-article-product-body{padding:10px!important;gap:7px!important;}
S .ppar-article-product-card .ppar-article-product-title{display:block!important;width:100%!important;}
S .ppar-article-product-card .ppar-article-product-meta{display:flex!important;flex-wrap:wrap!important;gap:5px!important;min-width:0!important;width:100%!important;}
S .ppar-article-product-card :is(.ppar-article-product-title,.ppar-article-product-price,.ppar-article-product-availability,.ppar-article-product-cta,.ppar-banner-offer-button,.ppar-banner-button){
 min-width:0!important;max-width:100%!important;word-break:normal!important;overflow-wrap:break-word!important;white-space:normal!important;box-sizing:border-box!important;
}
S .ppar-article-product-card :is(.ppar-article-product-cta,.ppar-banner-offer-button,.ppar-banner-button){
 display:block!important;width:100%!important;text-align:center!important;background:#00777d!important;color:#fff!important;border-color:#00777d!important;
}
S .ppar-article-product-card :is(.ppar-banner-offer-button,.ppar-banner-button):is(:hover,:focus-visible),
S .ppar-article-product-link:is(:hover,:focus-visible) .ppar-article-product-cta{background:#086d72!important;color:#fff!important;border-color:#086d72!important}
'''.replace('S ',scope+' ')
s=s.replace(marker,css+marker)
data[hero]=s.encode()
h=data[main].decode();assert '1.50.819' in h
data[main]=h.replace('1.50.819','1.50.820').encode()
out=Path(sys.argv[1])
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with zipfile.ZipFile(src) as old,zipfile.ZipFile(out) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    assert {n for n in z.namelist() if z.read(n)!=old.read(n)}=={hero,main}
    z.extractall('/tmp/hd003_150820')
    for n in z.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150820/'+n],check=True)
t=Path('ops/hd003_150817_source/test.php').read_text().replace('/tmp/hd003_150817/','/tmp/hd003_150820/')
Path('/tmp/hd003-820-test.php').write_text(t)
subprocess.run(['php','/tmp/hd003-820-test.php'],check=True)
print('ZIP PASS 1291, existing functions retained',hashlib.sha256(out.read_bytes()).hexdigest())
