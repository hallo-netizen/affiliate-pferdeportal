from pathlib import Path
import hashlib,zipfile,subprocess
src=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.833.zip')
out=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.834.zip')
assert hashlib.sha256(src.read_bytes()).hexdigest()=='c5e10b2ca38fc37d35e90ab091e5ad101871708cecd69590d012b0558da08626'
root='affiliate-portal-template-kit/'
article=root+'includes/hobby-depot-article-hero-v150789.php'
main=root+'pferde-template-kit.php'
with zipfile.ZipFile(src) as z:
 infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
s=data[article].decode()
start=s.index('function hd003_hab_article_sidebar_v150804(')
end=s.index('function hd003_hab_article_content_v150804(',start)
f=s[start:end]
a=f.index("    if($banner!=='')$out.=hd003_article_hab_amazon_layout_v150828($banner,$post);")
b=f.index("    return $out.'</aside>';",a)
block=f[a:b]
assert 'Affiliate-Banner / Amazon' in block
insert=f.index('    $editorial_terms=(array)get_the_category($post->ID);')
assert insert<a
changed=f[:insert]+block+f[insert:a]+f[b:]
assert changed.replace(block,'',1)==f[:a]+f[b:]
data[article]=(s[:start]+changed+s[end:]).encode()
m=data[main].decode();assert '1.50.833' in m
data[main]=m.replace('1.50.833','1.50.834').encode()
with zipfile.ZipFile(out,'w') as z:
 for i in infos:z.writestr(i,data[i.filename])
 z.comment=comment
with zipfile.ZipFile(src) as a,zipfile.ZipFile(out) as b:
 assert a.namelist()==b.namelist() and b.testzip() is None
 assert {n for n in a.namelist() if a.read(n)!=b.read(n)}=={article,main}
 b.extractall('/tmp/hd003_150834')
for n in [article,main]:subprocess.run(['php','-l','/tmp/hd003_150834/'+n],check=True)
print('COMPLETE PACKAGE',len(infos),hashlib.sha256(out.read_bytes()).hexdigest())
print('Only sidebar block moved; all other source and assets unchanged.')
