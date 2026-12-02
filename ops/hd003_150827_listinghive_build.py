from zipfile import ZipFile
from pathlib import Path
import hashlib,subprocess,re
a=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.824.zip')
old=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.826.zip')
b=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.827.zip')
assert hashlib.sha256(a.read_bytes()).hexdigest()=='d3165ed23481b39b976e62cffd05ffbe881245e1ed14f0b796375e88d0897055'
assert hashlib.sha256(old.read_bytes()).hexdigest()=='5d9071ec90acf003e364346b091e4dc371053c9b1b481b2d539cb95e586902be'
root='affiliate-portal-template-kit/'
article=root+'includes/hobby-depot-article-hero-v150789.php'
main=root+'pferde-template-kit.php'
with ZipFile(a) as z:
    infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
# Demonstrate theme identity from actual accepted design source.
for n in data:
    if n.endswith(('.php','.css')):
        for i,l in enumerate(data[n].decode(errors='replace').splitlines(),1):
            if re.search(r'listinghive|post-navbar|post--single|post__text',l,re.I):
                print('THEME_SOURCE',n,i,l[:300])
s=data[article].decode()
assert 'hd003_hab_article_preview_v150804' in s and not s.rstrip().endswith('?>')
assert 'hd003_remove_redundant_adjacent_post_nav' not in s
# ListingHive's exact theme template produces .post-navbar directly as the
# child of .post--single, not WordPress's post-navigation markup or filters.
# Use the last live-confirmed design as base: remove the two rejected changes.
addition=r'''

function hd003_hide_listinghive_adjacent_navigation_v150827() {
    if (is_admin() || is_feed() || !hd003_hab_article_preview_v150804()) return;
    echo '<style id="hd003-listinghive-adjacent-navigation-v150827">body.single-post .post--single > .post-navbar{display:none!important;}</style>';
}
add_action('wp_head','hd003_hide_listinghive_adjacent_navigation_v150827',1000002);
'''
data[article]=(s+addition).encode()
h=data[main].decode();assert '1.50.824' in h
data[main]=h.replace('1.50.824','1.50.827').encode()
with ZipFile(b,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with ZipFile(a) as x,ZipFile(b) as y:
    assert x.namelist()==y.namelist() and y.testzip() is None
    assert {n for n in x.namelist() if x.read(n)!=y.read(n)}=={article,main}
    assert y.read(article).decode().removesuffix(addition)==s
    y.extractall('/tmp/hd003_150827')
    for n in y.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150827/'+n],check=True)
with ZipFile(old) as z:
    z.extract(article,'/tmp/hd003_150826')
print('COMPLETE_PACKAGE',len(infos),'only exact theme CSS and version, no deleted files')
t=Path('/tmp/hd-test.php').read_text().replace('/tmp/hd003_150817/','/tmp/hd003_150827/').replace("['post_bottom_products','post_inline_banner']","['post_inline_banner','post_bottom_products']")
Path('/tmp/hd-test.php').write_text(t)
print('FINAL_SHA',hashlib.sha256(b.read_bytes()).hexdigest())
