from pathlib import Path
import zipfile,hashlib,subprocess,re,sys,zlib,base64
src=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.827.zip')
out=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.828.zip')
assert hashlib.sha256(src.read_bytes()).hexdigest()=='e996408ace763d3c324c9a8ba6183df000241e677a518850818c350e814fd16b'
root='affiliate-portal-template-kit/'
article=root+'includes/hobby-depot-article-hero-v150789.php'
main=root+'pferde-template-kit.php'
with zipfile.ZipFile(src) as z:
    infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
s=data[article].decode()
# Reference: exact Hab Design 0.1.208 article-page.php and article-design.css.
# Transfer the layout, not its title-to-keywords helper. The original source
# retains its URL and label. Transfer the exact existing Hab 0.1.208 local mark.
# Use the existing native HD009 house banner markup; no second slot request.
marker="</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);"
assert s.count(marker)==1
scope='body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content'
css=r'''
/* HD003 1.50.828 – Hab & Bewahr 0.1.208 white article side column.
   Only single-article surfaces, not category, register, editorial or selection. */
S .hd-article-sidebar-v150804,
S .hd-article-sidebar-v150804 .hd-article-sidebar-card-v150804,
S .hd-article-sidebar-v150804 .hd-article-affiliate-v150816{
 background:#fff!important;box-shadow:none!important;border-radius:0!important;
}
S .hd-article-sidebar-v150804 .hd-article-sidebar-card-v150804:not(.hd-article-slot-preview-v150817){
 border:0!important;padding:0!important;margin:0!important;
}
S .hd-article-sidebar-v150804 .hd-article-related-v150817 h2{
 margin:0 0 8px!important;padding:0 0 8px!important;border-bottom:1px solid #dce4e5!important;
}
S .hd-article-sidebar-v150804 .hd-article-related-v150817 li{
 background:#fff!important;box-shadow:none!important;border:0!important;
 border-bottom:1px solid #dce4e5!important;padding:8px 0!important;margin:0!important;
}
S .hd-article-sidebar-v150804 .hd-article-related-v150817 li:first-child{padding-top:0!important}
S .hd-article-sidebar-v150804 .hd-article-related-v150817 li:last-child{border-bottom:0!important;padding-bottom:0!important}
S .hd-article-sidebar-v150804 .hd-article-related-v150817 a{background:#fff!important}
S .hd-article-sidebar-v150804 .hd-article-related-v150817 img{margin:0 0 6px!important}
S .hd-article-sidebar-v150804 .hd-article-slot-preview-v150817{background:#fff!important}
S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828{
 display:block!important;position:static!important;width:100%!important;max-width:100%!important;
 min-width:0!important;min-height:0!important;height:auto!important;aspect-ratio:auto!important;
 box-sizing:border-box!important;margin:0!important;padding:0!important;border:1px solid #e3e7e2!important;
 border-radius:4px!important;overflow:hidden!important;background:#fff!important;color:#243e43!important;
 text-decoration:none!important;box-shadow:none!important;container-type:inline-size;
}
S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828 .hd-hab-banner-title-v150828{
 display:block!important;white-space:normal!important;overflow:visible!important;text-overflow:clip!important;
 overflow-wrap:break-word!important;word-break:normal!important;margin:0!important;padding:10px 9px!important;
 background:#fff!important;color:#193a3e!important;font-family:inherit!important;font-size:16px!important;
 font-weight:700!important;line-height:1.25!important;text-shadow:none!important;
}
S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828 .hd-hab-banner-visual-v150828{
 display:flex!important;flex-direction:column!important;align-items:stretch!important;
 width:100%!important;min-height:0!important;margin:0!important;padding:0!important;background:#fff!important;
}
S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828 .hd-hab-banner-image-v150828{
 display:block!important;position:static!important;width:100%!important;height:155px!important;
 max-height:none!important;object-fit:cover!important;filter:none!important;opacity:1!important;transform:none!important;
}
S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828 .hd-hab-banner-mark-row-v150828{
 display:flex!important;position:static!important;align-items:center!important;justify-content:center!important;
 min-width:0!important;width:100%!important;height:auto!important;min-height:0!important;max-width:100%!important;
 margin:0!important;padding:7px 8px!important;box-sizing:border-box!important;border:0!important;
 border-radius:0!important;background:#fff!important;box-shadow:none!important;
}
S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828 .hd-hab-banner-mark-v150828{
 display:block!important;position:static!important;flex:0 1 auto!important;width:116px!important;
 min-width:0!important;max-width:100%!important;height:auto!important;max-height:none!important;
 margin:0!important;object-fit:contain!important;filter:none!important;opacity:1!important;
}
S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828:is(:hover,:focus-visible){
 border-color:#c5d1c8!important;box-shadow:0 2px 6px rgba(0,0,0,.07)!important;
}
S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828:focus-visible{
 outline:2px solid #00777d;outline-offset:3px;
}
@media(max-width:600px){
 S .hd-article-affiliate-v150816 .hd-article-hab-amazon-v150828 .hd-hab-banner-image-v150828{height:180px!important}
}
'''.replace('S ',scope+' ')
s=s.replace(marker,css+marker)
# Only reformat the exact original native house advertisement. Preserve the
# original opening tag (href, tracking, target, rel, aria-label) apart from
# its design class. The central label is not derived from the article title.
helper=r'''
/** Hab & Bewahr 0.1.209 article banner layout, adapted to original HD009 output.
 *  Presentation only: one existing URL and label, no additional decision. */
function hd003_article_hab_amazon_layout_v150828($html,$post) {
    if (!($post instanceof WP_Post) || !is_string($html)) return $html;
    return preg_replace_callback('~(<a\b[^>]*\bclass="[^"]*\bhdar-ci-amazon-banner\b[^"]*"[^>]*>)(.*?)</a>~is',static function($m) use($post){
        if(!preg_match('~\bhref="([^"]+)"~i',$m[1],$u))return $m[0];
        $url=html_entity_decode($u[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
        $parts=parse_url($url);
        if(!is_array($parts)||strtolower((string)($parts['scheme']??''))!=='https'||!preg_match('~(?:^|\.)amazon\.de$~i',(string)($parts['host']??'')))return $m[0];
        if(!preg_match('~<strong\b[^>]*\bclass="[^"]*\bhdar-ci-title\b[^"]*"[^>]*>(.*?)</strong>~is',$m[2],$title))return $m[0];
        if(!preg_match('~<img\b[^>]*\bclass="hdar-ci-amazon-official"[^>]*>~is',$m[2],$mark))return $m[0];
        if(!preg_match('~\bsrc="([^"]+)"~i',$mark[0],$mark_src))return $m[0];
        // Reuse the exact local Hab 0.1.208 mark, not a redrawn logo.
        $badge=plugins_url('assets/amazon-wordmark-hab-original.svg',dirname(__DIR__).'/pferde-template-kit.php');
        // Hab presentation uses the actual article image; no unrelated fallback.
        $photo=(string)get_the_post_thumbnail_url($post->ID,'medium_large');
        $opening=preg_replace('~\bclass="[^"]*"~i','class="hd-article-hab-amazon-v150828"',$m[1],1);
        $image=$photo!==''?'<img class="hd-hab-banner-image-v150828" src="'.esc_url($photo).'" alt="" loading="lazy" decoding="async">':'';
        return $opening.'<strong class="hd-hab-banner-title-v150828">'.$title[1].'</strong>'
           .'<span class="hd-hab-banner-visual-v150828">'.$image
           .'<span class="hd-hab-banner-mark-row-v150828"><img class="hd-hab-banner-mark-v150828" src="'.esc_url($badge).'" alt="Amazon" loading="lazy" decoding="async"></span></span></a>';
    },$html);
}
'''
at='function hd003_hab_article_sidebar_v150804($post,$banner=\'\',$products=\'\') {'
assert s.count(at)==1
s=s.replace(at,helper+'\n'+at)
old="    if($banner!=='')$out.=$banner;"
assert s.count(old)==1
s=s.replace(old,"    if($banner!=='')$out.=hd003_article_hab_amazon_layout_v150828($banner,$post);")
data[article]=s.encode()
h=data[main].decode();assert '1.50.827' in h
data[main]=h.replace('1.50.827','1.50.828').encode()
asset='affiliate-portal-template-kit/assets/amazon-wordmark-hab-original.svg'
logo=zlib.decompress(base64.b64decode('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'))
assert hashlib.sha256(logo).hexdigest()=='afb46da68a7b99df8011613d2c96943a38bd665313e62e701b5a6b6395f5f7fc'
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.writestr(asset,logo,compress_type=zipfile.ZIP_DEFLATED)
    z.comment=comment
with zipfile.ZipFile(src) as a,zipfile.ZipFile(out) as b:
    assert b.namelist()==a.namelist()+[asset] and b.testzip() is None
    assert {n for n in a.namelist() if a.read(n)!=b.read(n)}=={article,main}
    b.extractall('/tmp/hd003_150828')
    for n in b.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150828/'+n],check=True)
print('COMPLETE ZIP',len(infos),'only design article renderer/CSS, version and exact Hab mark',hashlib.sha256(out.read_bytes()).hexdigest())
