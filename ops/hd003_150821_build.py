from pathlib import Path
import zipfile,hashlib,subprocess,sys
office=Path('protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS/HD-003-DESIGN-TEMPLATE-KIT')
src=office/'CANDIDATES/HOBBY_DEPOT_DESIGN_HD003_1.50.820.zip'
assert hashlib.sha256(src.read_bytes()).hexdigest()=='53e68438d032e4b32263b0c2b2ee81b3c3548d3ce24048286626dc4ce752c79a'
hero='affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php'
main='affiliate-portal-template-kit/pferde-template-kit.php'
with zipfile.ZipFile(src) as z:
 assert z.testzip() is None and len(z.namelist())==1291
 infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
s=data[hero].decode()
marker="</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);"
assert s.count(marker)==1
scope='body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817'
css=r'''
/* HD003 1.50.821 – approved white editorial list, no nested card frames.
   Keep the proven vertical arrangement when the actual rail is narrow. */
S{
 background:#fff!important;border:0!important;border-radius:0!important;box-shadow:none!important;
 padding:0!important;container-type:inline-size;
}
S > h2{
 margin:0 0 8px!important;padding:0 0 8px!important;border:0!important;
 border-bottom:1px solid #dce4e5!important;line-height:1.35!important;
}
S .ppar-article-product-block{
 margin:0!important;padding:0!important;border:0!important;box-shadow:none!important;background:#fff!important;
}
S .ppar-article-product-grid{
 gap:0!important;margin:0!important;padding:0!important;border:0!important;background:#fff!important;
}
S .ppar-article-product-grid .ppar-article-product-card{
 margin:0!important;padding:10px 0!important;background:#fff!important;
 border:0!important;border-bottom:1px solid #dce4e5!important;border-radius:0!important;box-shadow:none!important;
}
S .ppar-article-product-grid .ppar-article-product-card .ppar-article-product-link{
 padding:0!important;margin:0!important;border:0!important;border-radius:0!important;
 background:#fff!important;box-shadow:none!important;gap:8px!important;
}
S .ppar-article-product-card :is(.ppar-article-product-media,.ppar-article-product-body){
 background:#fff!important;border:0!important;border-radius:0!important;box-shadow:none!important;
 padding:0!important;margin:0!important;
}
S .ppar-article-product-card .ppar-article-product-media{
 aspect-ratio:auto!important;max-height:140px!important;
}
S .ppar-article-product-card .ppar-article-product-media img{
 height:auto!important;max-height:140px!important;object-fit:contain!important;
}
S .ppar-article-product-card .ppar-article-product-body{gap:5px!important}
S .ppar-article-product-card .ppar-article-product-title{
 color:#243e43!important;text-decoration:none!important;line-height:1.4!important;
}
S .ppar-article-product-card .ppar-article-product-link:is(:hover,:focus-visible) .ppar-article-product-title{
 color:#00777d!important;text-decoration:underline!important;
}
S .ppar-article-product-card .ppar-article-product-cta{
 margin:2px 0 0!important;padding:7px 5px!important;line-height:1.35!important;border-radius:3px!important;
}
S .ppar-article-product-card .ppar-article-product-meta{margin:0!important;line-height:1.35!important}
S .ppar-article-product-card :is(.ppar-article-product-description,.ppar-article-product-seller){
 min-width:0!important;max-width:100%!important;overflow-wrap:break-word!important;word-break:normal!important;
}
S :is(.ppar-disclosure,.ppar-affiliate-disclosure){margin:0 0 5px!important;padding:0!important}
@container (min-width:260px){
 S .ppar-article-product-grid .ppar-article-product-card .ppar-article-product-link:has(.ppar-article-product-media){
  display:grid!important;grid-template-columns:minmax(0,30%) minmax(0,1fr)!important;align-items:start!important;gap:10px!important;
 }
 S .ppar-article-product-card .ppar-article-product-media{max-height:120px!important;align-self:start!important}
 S .ppar-article-product-card .ppar-article-product-media img{max-height:120px!important}
}
'''.replace('S ',scope+' ').replace('S{',scope+'{')
s=s.replace(marker,css+marker)
data[hero]=s.encode()
h=data[main].decode();assert '1.50.820' in h
data[main]=h.replace('1.50.820','1.50.821').encode()
out=Path(sys.argv[1])
with zipfile.ZipFile(out,'w') as z:
 for i in infos:z.writestr(i,data[i.filename])
 z.comment=comment
with zipfile.ZipFile(src) as old,zipfile.ZipFile(out) as z:
 assert z.testzip() is None and len(z.namelist())==1291
 assert {n for n in z.namelist() if z.read(n)!=old.read(n)}=={hero,main}
 z.extractall('/tmp/hd003_150821')
 for n in z.namelist():
  if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150821/'+n],check=True)
t=Path('ops/hd003_150817_source/test.php').read_text().replace('/tmp/hd003_150817/','/tmp/hd003_150821/')
Path('/tmp/hd003-821-test.php').write_text(t)
subprocess.run(['php','/tmp/hd003-821-test.php'],check=True)
print('ZIP PASS 1291, only article product styling and version changed',hashlib.sha256(out.read_bytes()).hexdigest())
