from pathlib import Path
import hashlib,zipfile,subprocess,sys
root=Path('protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS')
base=root/'HD-003-DESIGN-TEMPLATE-KIT/CURRENT.zip'
assert hashlib.sha256(base.read_bytes()).hexdigest()=='3a0e7bca6a7d95eb6f79b3e875be7b78b944eb8a06837dd4805b693944b441a9'
hero='affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php'
main='affiliate-portal-template-kit/pferde-template-kit.php'
with zipfile.ZipFile(base) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
    z.extractall('/tmp/hd003_150819')
s=data[hero].decode()
marker="</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);"
assert s.count(marker)==1
css=r'''
/* 1.50.820: normalize both ORIGINAL article-product rendering paths in the
   narrow article product area. Native 1/2/3 cards and generic post_bottom_products
   fallback share one vertical geometry. Do not change product selection, links,
   banner format, card backgrounds, or other page types. */
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-block,.ppar-article-product-grid,.ppar-article-product-card,.ppar-affiliate-slot,.ppar-affiliate-content,.hdar-amazon-product){
 box-sizing:border-box!important;width:100%!important;min-width:0!important;max-width:100%!important;height:auto!important;min-height:0!important;max-height:none!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid{
 grid-template-columns:minmax(0,1fr)!important;grid-auto-rows:auto!important;align-items:start!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid>.ppar-article-product-card{
 grid-column:1!important;justify-self:stretch!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-link,.ppar-banner-link){
 box-sizing:border-box!important;display:flex!important;flex-direction:column!important;align-items:stretch!important;justify-content:flex-start!important;gap:0!important;width:100%!important;min-width:0!important;max-width:100%!important;height:auto!important;min-height:0!important;max-height:none!important;grid-template-columns:minmax(0,1fr)!important;grid-template-rows:auto auto!important;overflow:visible!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-media,.ppar-banner-image-wrap,.hdar-amazon-photo-link){
 box-sizing:border-box!important;display:flex!important;flex:0 0 auto!important;align-items:center!important;justify-content:center!important;width:100%!important;min-width:0!important;max-width:100%!important;height:175px!important;min-height:0!important;max-height:none!important;padding:10px!important;margin:0!important;overflow:hidden!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-media,.ppar-banner-image-wrap,.hdar-amazon-photo-link) img{
 display:block!important;box-sizing:border-box!important;width:auto!important;height:auto!important;min-width:0!important;min-height:0!important;max-width:100%!important;max-height:100%!important;object-fit:contain!important;margin:0 auto!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-body,.ppar-banner-text){
 box-sizing:border-box!important;display:flex!important;flex:0 0 auto!important;flex-direction:column!important;align-items:stretch!important;justify-content:flex-start!important;gap:7px!important;width:100%!important;min-width:0!important;max-width:100%!important;height:auto!important;min-height:0!important;max-height:none!important;padding:10px!important;margin:0!important;overflow:visible!important;white-space:normal!important;word-break:normal!important;overflow-wrap:anywhere!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-title,.ppar-banner-title,.ppar-article-product-description,.ppar-banner-description,.ppar-article-product-meta,.ppar-banner-meta,.ppar-article-product-seller,.ppar-banner-seller){
 display:block!important;box-sizing:border-box!important;width:100%!important;min-width:0!important;max-width:100%!important;height:auto!important;max-height:none!important;white-space:normal!important;word-break:normal!important;overflow-wrap:anywhere!important;overflow:visible!important;-webkit-line-clamp:unset!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-actions,.ppar-banner-actions){
 display:grid!important;grid-template-columns:minmax(0,1fr)!important;width:100%!important;min-width:0!important;max-width:100%!important;gap:6px!important;margin:0!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-cta,.ppar-banner-button,.ppar-banner-offer-button,.ppar-article-product-offer-button,.hdar-amazon-button){
 box-sizing:border-box!important;display:flex!important;align-items:center!important;justify-content:center!important;width:100%!important;min-width:0!important;max-width:100%!important;min-height:34px!important;height:auto!important;max-height:none!important;margin:0!important;padding:7px 8px!important;border:1px solid #00777d!important;border-radius:0!important;background:#00777d!important;color:#fff!important;font-size:13px!important;font-weight:700!important;line-height:1.3!important;text-align:center!important;white-space:normal!important;word-break:normal!important;overflow-wrap:normal!important;overflow:visible!important;text-decoration:none!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-article-product-link,.ppar-banner-link):is(:hover,:focus-visible) :is(.ppar-article-product-cta,.ppar-banner-button),
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-banner-offer-button,.ppar-article-product-offer-button,.hdar-amazon-button):is(:hover,:focus-visible){
 background:#086d72!important;border-color:#086d72!important;color:#fff!important
}
'''
s=s.replace(marker,css+marker)
data[hero]=s.encode()
h=data[main].decode();assert '1.50.819' in h
data[main]=h.replace('1.50.819','1.50.820').encode()
out=Path(sys.argv[1])
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with zipfile.ZipFile(base) as old,zipfile.ZipFile(out) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    assert {n for n in z.namelist() if z.read(n)!=old.read(n)}=={hero,main}
    z.extractall('/tmp/hd003_150820')
    for n in z.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150820/'+n],check=True)
# Existing real article-rendering regressions, with original and new styles kept separately.
t=Path('ops/hd003_150817_source/test.php').read_text()
for version in ['150819','150820']:
    path=Path('/tmp/hd003-'+version+'-test.php')
    path.write_text(t.replace('/tmp/hd003_150817/','/tmp/hd003_'+version+'/'))
    subprocess.run(['php',str(path)],check=True)
    Path('/tmp/hd003-'+version+'.html').write_bytes(Path('/tmp/hd003-817-fixture.html').read_bytes())
# Test the ACTUAL affiliate stylesheet (not a homemade substitute).
with zipfile.ZipFile(root/'HD-009-AFFILIATE-ZENTRALE/CURRENT.zip') as z:
    paths=[n for n in z.namelist() if n.endswith('/frontend.css')]
    assert len(paths)==1,paths
    Path('/tmp/hd009-frontend.css').write_bytes(z.read(paths[0]))
    # Assert both original HTML paths are still in the source and match fixture structure.
    router=next(n for n in z.namelist() if n.endswith('/hobby-depot-affiliate-router.php'))
    a=z.read(router).decode()
    for k in ['ppar-banner-link','ppar-banner-image-wrap','ppar-banner-text','ppar-banner-button']:assert k in a
    native=next(n for n in z.namelist() if n.endswith('/trait-ppar-article-plans.php'))
    a=z.read(native).decode()
    for k in ['ppar-article-product-link','ppar-article-product-media','ppar-article-product-body','ppar-article-product-cta','ppar-article-product-count-']:assert k in a
print('ZIP PASS 1291; article CSS and version only',hashlib.sha256(out.read_bytes()).hexdigest())
