from pathlib import Path
import zipfile,hashlib,re,json,subprocess
src=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.821.zip')
out=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.823.zip')
assert hashlib.sha256(src.read_bytes()).hexdigest()=='86c392b43057a477eb7fead9354e997822ec5a46ecad104f2455ed7c890034f8'
root='affiliate-portal-template-kit/'
profile=root+'includes/class-hobby-depot-profile-v150709.php'
main=root+'pferde-template-kit.php'
with zipfile.ZipFile(src) as z:
    assert z.testzip() is None
    infos=z.infolist(); data={i.filename:z.read(i) for i in infos}; comment=z.comment
s=data[profile].decode()
h=data[main].decode()
assert '1.50.821' in h
# Inspect original rendered card snippets, not generic guessed template classes.
for n,line in enumerate(s.splitlines(),1):
    if 'Weiterlesen' in line or 'hd-post-card' in line and '<article' in line or 'hd-mag-post-copy-v150719' in line and '<div' in line:
        print('ORIGINAL_MARKUP',n,line.strip()[:1800])
for name in ['hd-post-card','hd-post-grid','hd-mag-post-copy-v150719']:
    assert name in s,name
# Existing cards use a direct inner div for copy. Magazine has a named copy wrapper.
# Identify the original magazine card class rather than inventing a new wrapper.
mag=re.findall(r'<article class="([^"]*hd-mag[^"]*)"',s)
magclasses=sorted(set(x.split()[0] for x in mag if re.fullmatch(r'hd-mag-[a-zA-Z0-9-]+',x.split()[0])))
print('MAGAZINE_CARD_CLASSES',magclasses)
assert magclasses,'No original magazine card class detected'
assert re.search(r'<article class="hd-post-card"',s)
scope='body.pftk-design-profile-hobby-depot.pftk-design-profile-hobby-depot.pftk-design-profile-hobby-depot '
cards=','.join(scope+x for x in ['.hd-post-card']+['.'+x for x in magclasses])
copy=','.join(scope+x for x in ['.hd-post-card > div','.hd-mag-post-copy-v150719'])
css=f"""
/* HD003 1.50.823: editorial preview readability and aligned CTA, only Hobby Depot. */
{scope}.hd-post-grid{{align-items:stretch!important;}}
{cards}{{display:flex!important;flex-direction:column!important;align-self:stretch!important;min-width:0;}}
{copy}{{display:flex!important;flex-direction:column!important;flex:1 1 auto!important;min-width:0;height:auto!important;}}
"""
# Do not alter image layout, title size of actual articles, product cards, or other sites.
for x in ['.hd-post-card > div','.hd-mag-post-copy-v150719']:
    q=scope+x
    css+=f"""
{q} h3{{font-size:18px!important;line-height:1.35!important;overflow-wrap:anywhere;}}
{q} p{{font-size:14px!important;line-height:1.55!important;overflow-wrap:anywhere;}}
{q} > :is(a.hd-post-more,a.hd-mag-read-v150719,span.hd-post-more):last-child{{margin-top:auto!important;align-self:flex-start!important;font-size:14px!important;line-height:1.4!important;}}
{q} > p:last-of-type{{margin-bottom:10px!important;}}
"""
# Add styling through the existing profile, only to frontend head; no existing logic removed.
assert not s.rstrip().endswith('?>')
assert 'hd003_post_card_readability_v150823' not in s
addition="\n\nfunction hd003_post_card_readability_v150823() {\n    echo '<style id=\"hd003-post-card-readability-v150823\">' . " + repr(css).replace("\\n"," ") + " . '</style>';\n}\nadd_action('wp_head', 'hd003_post_card_readability_v150823', 1000001);\n"
# repr() uses single quotes here, but use safe PHP single-quoted string explicitly.
escaped=css.replace('\\','\\\\').replace("'","\\'")
addition="\n\nfunction hd003_post_card_readability_v150823() {\n    echo '<style id=\"hd003-post-card-readability-v150823\">" + escaped + "</style>';\n}\nadd_action('wp_head', 'hd003_post_card_readability_v150823', 1000001);\n"
data[profile]=(s+addition).encode()
data[main]=h.replace('1.50.821','1.50.823').encode()
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with zipfile.ZipFile(src) as a,zipfile.ZipFile(out) as b:
    assert b.testzip() is None and a.namelist()==b.namelist()
    assert {n for n in a.namelist() if a.read(n)!=b.read(n)}=={profile,main}
    assert b.read(profile).decode().removesuffix(addition)==s
    b.extractall('/tmp/hd003_150823')
    for n in b.namelist():
        if n.endswith('.php'): subprocess.run(['php','-l','/tmp/hd003_150823/'+n],check=True)
print('PACKAGE_PASS',len(infos),'entries, only profile CSS hook and version changed')
# Test actual old CSS rules for the two render families plus exact new CSS.
# Print original selector declarations for audit, retain the original card text/link markup.
rules=[]
for m in re.finditer(r'([^{}]+)\{([^{}]+)\}',s):
    sel=m.group(1).strip()
    if any(x in sel for x in ['.hd-post-card','.hd-post-grid','.hd-mag-post-copy-v150719']+['.'+x for x in magclasses]) and len(sel)<1500 and len(m.group(2))<3000 and not any(x in sel for x in ['<?','=>','$','<','>\\n']) and not any(x in m.group(2) for x in ['<?','=>','$','<']):
        rules.append(sel+'{'+m.group(2)+'}')
print('ORIGINAL_CARD_CSS_RULES',len(rules))
for r in rules[:50]:print(r[:500])
Path('/tmp/hd003-card-original.css').write_text('\n'.join(rules))
Path('/tmp/hd003-card-new.css').write_text(css)
Path('/tmp/hd003-card-classes.json').write_text(json.dumps(magclasses))
print('SHA256',hashlib.sha256(out.read_bytes()).hexdigest())
