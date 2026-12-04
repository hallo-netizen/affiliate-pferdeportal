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
# retains its URL and label. Keep the existing approved Amazon partner badge.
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
 display:block!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;
 overflow-wrap:normal!important;word-break:normal!important;margin:0!important;padding:10px 9px!important;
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
/** Hab & Bewahr 0.1.208 article banner layout, adapted to original HD009 output.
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
        // Keep the actual original provider-supplied advertising mark, not a newly invented logo.
        $badge=html_entity_decode($mark_src[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
        // Hab presentation uses the actual article image; no unrelated fallback.
        $photo=(string)get_the_post_thumbnail_url($post->ID,'medium_large');
        $opening=preg_replace('~\bclass="[^"]*"~i','class="hd-article-hab-amazon-v150828"',$m[1],1);
        $image=$photo!==''?'<img class="hd-hab-banner-image-v150828" src="'.esc_url($photo).'" alt="" loading="lazy" decoding="async">':'';
        return $opening.'<strong class="hd-hab-banner-title-v150828">'.$title[1].'</strong>'
           .'<span class="hd-hab-banner-visual-v150828">'.$image
           .'<span class="hd-hab-banner-mark-row-v150828"><img class="hd-hab-banner-mark-v150828" src="'.esc_url($badge).'" alt="Erhältlich bei Amazon" loading="lazy" decoding="async"></span></span></a>';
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
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with zipfile.ZipFile(src) as a,zipfile.ZipFile(out) as b:
    assert a.namelist()==b.namelist() and b.testzip() is None
    assert {n for n in a.namelist() if a.read(n)!=b.read(n)}=={article,main}
    b.extractall('/tmp/hd003_150828')
    for n in b.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150828/'+n],check=True)
print('COMPLETE ZIP',len(infos),'only design article renderer/CSS and version changed',hashlib.sha256(out.read_bytes()).hexdigest())
