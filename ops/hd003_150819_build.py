from pathlib import Path
import hashlib,zipfile,subprocess,re,sys
base=Path('protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS/HD-003-DESIGN-TEMPLATE-KIT/CURRENT.zip')
assert hashlib.sha256(base.read_bytes()).hexdigest()=='2cfd01f3d66c28b579e2b2a647bcbde765110c856ea1018210c3c5913a5f5eea'
hero='affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php'
main='affiliate-portal-template-kit/pferde-template-kit.php'
with zipfile.ZipFile(base) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
s=data[hero].decode()
marker="</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);"
assert s.count(marker)==1
css=r'''
/* HD003 1.50.819: align the sidebar with the picture, not the title.
   The title row sizes naturally, including titles that wrap. Mobile remains unchanged. */
@media(min-width:768px){
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-body-grid-v150804{
  grid-template-rows:auto auto 1fr!important;row-gap:0!important
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-main-v150817,
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-main-v150817 .hd-article-top-v150789{display:contents!important}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-heading-v150789{grid-column:1;grid-row:1;min-width:0}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-photo-hero-v150789{grid-column:1;grid-row:2;align-self:start}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804{grid-column:1;grid-row:3;padding-top:25px!important}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-v150804{grid-column:2;grid-row:2 / 4;align-self:start;margin-top:0!important}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-body-grid-v150804:not(:has(.hd-article-photo-hero-v150789)) .hd-article-reading-v150804{grid-row:2;padding-top:0!important}
}
/* Existing Hobby Depot turquoise (#00777D). Only advertising CTAs, never product titles,
   related article links, card backgrounds or official Amazon artwork. */
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content :is(.hd-article-products-v150817,.hd-article-affiliate-v150816) :is(a,button):is(.ppar-banner-button,.ppar-banner-offer-button,.ppar-article-product-button,.ppar-article-product-cta,.hdar-amazon-button,.hdar-ci-button,.button,.btn,[class*="-button"],[class*="-cta"]){
 background:#00777d!important;color:#fff!important;border-color:#00777d!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content :is(.hd-article-products-v150817,.hd-article-affiliate-v150816) :is(a,button):is(.ppar-banner-button,.ppar-banner-offer-button,.ppar-article-product-button,.ppar-article-product-cta,.hdar-amazon-button,.hdar-ci-button,.button,.btn,[class*="-button"],[class*="-cta"]):is(:hover,:focus-visible){
 background:#086d72!important;color:#fff!important;border-color:#086d72!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-affiliate-v150816 .hdar-ci-button{
 background:#00777d!important;color:#fff!important;border-color:#00777d!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-affiliate-v150816 .hdar-ci-amazon-banner:is(:hover,:focus-visible) .hdar-ci-button{
 background:#086d72!important;color:#fff!important;border-color:#086d72!important
}

/* Actual HD009 article CTA is a span inside the product link, not an anchor. */
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-cta{
 background:#00777d!important;color:#fff!important;border-color:#00777d!important
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-link:is(:hover,:focus-visible) .ppar-article-product-cta{
 background:#086d72!important;color:#fff!important;border-color:#086d72!important
}
'''
s=s.replace(marker,css+marker)
data[hero]=s.encode()
h=data[main].decode();assert '1.50.817' in h
data[main]=h.replace('1.50.817','1.50.819').encode()
out=Path(sys.argv[1])
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with zipfile.ZipFile(base) as old,zipfile.ZipFile(out) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    assert {n for n in z.namelist() if z.read(n)!=old.read(n)}=={hero,main}
    z.extractall('/tmp/hd003_150819')
    for n in z.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150819/'+n],check=True)
# Reuse the exact previous functional tests and fixture with new package.
t=Path('ops/hd003_150817_source/test.php').read_text().replace('/tmp/hd003_150817/','/tmp/hd003_150819/')
Path('/tmp/hd003-819-test.php').write_text(t)
subprocess.run(['php','/tmp/hd003-819-test.php'],check=True)
print('ZIP PASS 1291, only article styles and version changed',hashlib.sha256(out.read_bytes()).hexdigest())
