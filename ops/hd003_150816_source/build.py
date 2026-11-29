#!/usr/bin/env python3
from pathlib import Path
import zipfile, hashlib, re, subprocess, sys
office=Path('protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS/HD-003-DESIGN-TEMPLATE-KIT')
src=office/'CURRENT.zip'
assert hashlib.sha256(src.read_bytes()).hexdigest()=='263284e057b9c2a3cc57cc4807301ab2e74c1daeae8dfeb0a16191c49a9dc18f'
hero='affiliate-portal-template-kit/includes/hobby-depot-article-hero-v150789.php'
main='affiliate-portal-template-kit/pferde-template-kit.php'
with zipfile.ZipFile(src) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    infos=z.infolist(); data={i.filename:z.read(i) for i in infos}; comment=z.comment
s=data[hero].decode()
def once(a,b):
    global s
    assert s.count(a)==1,(a[:100],s.count(a))
    s=s.replace(a,b,1)
# Keep the original title/image selection and all stored content. No claim, fade or second image.
a=s.index("    $html = '<div class=\"hd-article-top-v150789\">")
b=s.index("    return $html . '</div>';",a)
s=s[:a]+'''    $html = '<div class="hd-article-top-v150789"><div class="hd-article-heading-v150789">'
      . '<h1>' . esc_html($title) . '</h1></div>';
    if (!empty($data['src'])) {
        $html .= '<figure class="hd-article-photo-hero-v150789" data-hd-hero-source="' . esc_attr($data['src']) . '">'
           . '<img src="' . esc_url($data['src']) . '" alt="' . esc_attr($title) . '" decoding="async" fetchpriority="high">'
           . '</figure>';
    }
'''+s[b:]
# Activate the single existing article renderer on every standard post, not pages or archives.
once("""    return $post instanceof WP_Post &&
        (string)get_post_meta($post->ID,'_hddemo_layout_key',true) === 'hddemo-zw-vl-20261101';""",
"""    return $post instanceof WP_Post && (string)$post->post_type === 'post';""")
# Restrict old demo-only cleanup to the demo itself; keep normal editorial sections untouched.
a=s.index("    // The design-test's 1–5 table of contents")
b=s.index("    $sidebar=hd003_hab_article_sidebar_v150804($post);",a)
s=s[:a]+"    if ((string)get_post_meta($post->ID,'_hddemo_layout_key',true) === 'hddemo-zw-vl-20261101') {\n"+s[a:b]+"    }\n"+s[b:]
# Move existing genuine affiliate banner (not clone or query it again). The original slot can have nested divs.
once("function hd003_hab_article_sidebar_v150804($post) {","function hd003_hab_article_sidebar_v150804($post, $banner = '') {")
once("    if (!($first instanceof WP_Term)) { return ''; }","    if (!($first instanceof WP_Term)) { return $banner === '' ? '' : '<aside class=\"hd-article-sidebar-v150804\" aria-label=\"Anzeige\">'.$banner.'</aside>'; }")
once("    $out.='</aside>';\n    return $out;","    $out.=$banner.'</aside>';\n    return $out;")
once("    $sidebar=hd003_hab_article_sidebar_v150804($post);","""    $banner='';
    $content=hd003_article_take_banner_v150816($content,$banner);
    $content=hd003_article_single_hero_clean_v150806($content);
    $content=hd003_article_format_v150816($content);
    $sidebar=hd003_hab_article_sidebar_v150804($post,$banner);""")
once("add_filter('the_content','hd003_hab_article_content_v150804',1200);","add_filter('the_content','hd003_hab_article_content_v150804',9600);")
# Replace old duplicate remover, not an additional competing content filter.
a=s.index("function hd003_article_single_hero_clean_v150806(")
b=s.index("add_filter('the_content','hd003_article_single_hero_clean_v150806',9500);",a)
s=s[:a]+r'''function hd003_article_image_key_v150816($url) {
    $url=urldecode(html_entity_decode((string)$url,ENT_QUOTES,'UTF-8'));
    $path=preg_replace('~[?#].*$~','',$url);
    // WP thumbnail variants only; do not match unrelated external filenames.
    if (stripos($path,'/wp-content/uploads/')!==false) {
        $path=preg_replace('~-\d+x\d+(?=\.[a-z0-9]+$)~i','',$path);
    }
    return $path;
}
function hd003_article_single_hero_clean_v150806($content) {
    if (!is_string($content) || $content === '' || is_admin() || is_feed() ||
        !is_singular('post') || !in_the_loop() || !is_main_query()) return $content;
    $post=get_queried_object();
    if (!($post instanceof WP_Post) || $post->post_type !== 'post') return $content;
    $hero=hd003_article_hero_data_v150789($post);
    $src=hd003_article_image_key_v150816($hero['src'] ?? '');
    if ($src==='') return $content;
    $matches=static function($html) use ($src) {
        return preg_match('~<img\b[^>]*\bsrc\s*=\s*["\x27]([^"\x27]+)["\x27]~i',$html,$m)
            && hd003_article_image_key_v150816($m[1])===$src;
    };
    // Match only a single-image figure, preserve its caption text and unrelated figures.
    $content=preg_replace_callback('~<figure\b[^>]*>.*?</figure\s*>~is',static function($m) use($matches) {
        if (preg_match_all('~<img\b~i',$m[0])!==1 || !$matches($m[0])) return $m[0];
        if (preg_match('~<figcaption\b[^>]*>(.*?)</figcaption\s*>~is',$m[0],$cap) && trim($cap[1])!=='')
            return '<p class="hd-article-image-caption">'.$cap[1].'</p>';
        return '';
    },$content);
    // Legacy imported bare images, optionally wrapped in a link/paragraph. Other content stays.
    $content=preg_replace_callback('~<p\b[^>]*>\s*(?:<a\b[^>]*>\s*)?<img\b[^>]*>\s*(?:</a>\s*)?</p\s*>~is',static function($m) use($matches){return $matches($m[0])?'':$m[0];},$content);
    $content=preg_replace_callback('~<img\b[^>]*>~is',static function($m) use($matches){return $matches($m[0])?'':$m[0];},$content);
    return $content;
}
'''+s[b:].replace("add_filter('the_content','hd003_article_single_hero_clean_v150806',9500);",'',1)
# Remove obsolete CSS that hid every real slot. Keep original scope of article rendering.
a=s.index("/* Last-resort guard for a later-loaded affiliate slot.")
s=s[:a]+r'''
/** Move the original affiliate slot as complete markup. No duplicate link or new affiliate lookup. */
function hd003_article_take_banner_v150816($html,&$banner) {
    $banner='';
    $re='~<div\b(?=[^>]*\bdata-ppar-slot\s*=\s*["\x27]post_inline_banner["\x27])[^>]*>~i';
    while(preg_match($re,$html,$m,PREG_OFFSET_CAPTURE)) {
        $start=$m[0][1]; $after=$start+strlen($m[0][0]); $depth=1;$end=null;
        preg_match_all('~</?div\b[^>]*>~i',$html,$tags,PREG_OFFSET_CAPTURE,$after);
        foreach($tags[0] as $tag) {
            $depth+=strpos($tag[0],'</')===0?-1:1;
            if($depth===0){$end=$tag[1]+strlen($tag[0]);break;}
        }
        if($end===null)break;
        $slot=substr($html,$start,$end-$start);
        // Preserve real partner markup exactly; suppress only the old image-less generic placeholder.
        if($banner==='' && preg_match('~<a\b[^>]*\bhref\s*=\s*["\x27]https?://~i',$slot)
            && preg_match('~<img\b[^>]*\bsrc\s*=~i',$slot)
            && !preg_match('~Nur eingeloggt sichtbar|Platz aktuell nicht belegt|hd-admin-preview-note~i',$slot)) {
            $banner='<div class="hd-article-affiliate-v150816">'.$slot.'</div>';
        }
        $html=substr_replace($html,'',$start,$end-$start);
    }
    return $html;
}
function hd003_article_format_v150816($html) {
    $html=preg_replace_callback('~<table\b[^>]*>.*?</table\s*>~is',static function($m){
        return '<div class="hd-article-table-scroll-v150816">'.$m[0].'</div>';
    },$html);
    // Only explicit editorial Merksatz labels, never occurrences in prose.
    $html=preg_replace('~(<(?:p|h[2-6])\b[^>]*>\s*(?:<strong\b[^>]*>\s*)?Merksatz\s*:?\s*(?:</strong>\s*)?</(?:p|h[2-6])>\s*<p\b[^>]*>.*?</p>)~isu','<div class="hd-article-merksatz-v150816">$1</div>',$html,1,$count);
    if(!$count)$html=preg_replace('~(<p\b[^>]*>\s*(?:<strong\b[^>]*>\s*)?Merksatz\s*(?:</strong>\s*)?:\s*(?=\S).*?</p>)~isu','<div class="hd-article-merksatz-v150816">$1</div>',$html,1);
    // Like Hab & Bewahr: mobile banner after an editorial section, or at end for a short FAQ.
    $n=0;
    $html=preg_replace_callback('~<h2\b[^>]*>~i',static function($m) use(&$n){$n++;return $n===4?'<span class="hd-mobile-banner-target-v150816" hidden></span>'.$m[0]:$m[0];},$html);
    if($n<4)$html.='<span class="hd-mobile-banner-target-v150816" hidden></span>';
    return $html;
}
function hd003_article_mobile_banner_v150816() {
    if(is_admin() || !is_singular('post'))return;
    ?>
<script id="hd003-mobile-banner-v150816">
(function(){
 function init(){
  var root=document.querySelector('.hd-article-body-grid-v150804');if(!root)return;
  var ad=root.querySelector('.hd-article-affiliate-v150816'),target=root.querySelector('.hd-mobile-banner-target-v150816');
  if(!ad||!target)return;
  var marker=document.createComment('Original affiliate placement');ad.parentNode.insertBefore(marker,ad);
  var mq=window.matchMedia('(max-width: 767px)');
  function apply(){if(mq.matches)target.parentNode.insertBefore(ad,target);else marker.parentNode.insertBefore(ad,marker.nextSibling);}
  apply();if(mq.addEventListener)mq.addEventListener('change',apply);else mq.addListener(apply);
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
</script>
<?php
}
add_action('wp_footer','hd003_article_mobile_banner_v150816',100);
'''
# CSS reuses existing Montserrat/teal and the Hab spacing. Tablet portrait keeps right rail;
# phone only stacks. No image overlay or fixed-height crop.
s=s.replace('@media(max-width:920px){','@media(max-width:767px){')
css=r'''
/* HD003 1.50.816: all existing single posts, no changes to archive/home/register. */
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-photo-hero-v150789{height:auto!important;aspect-ratio:16/7;max-height:430px;border-radius:6px!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-photo-hero-v150789>img{position:static!important;height:100%!important;object-position:center!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-body-grid-v150804{grid-template-columns:minmax(0,1fr) minmax(235px,292px)!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h2{margin:36px 0 14px!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 a{color:#166b77!important;text-decoration:underline;text-underline-offset:3px}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-table-scroll-v150816{width:100%;max-width:100%;overflow-x:auto;margin:24px 0 26px;-webkit-overflow-scrolling:touch}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-table-scroll-v150816 table{margin:0!important;table-layout:auto}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-table-scroll-v150816 :is(td,th){min-width:3.5rem;white-space:normal;overflow-wrap:anywhere}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-merksatz-v150816,
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 :is(.merksatz,.kmulti-merksatz,.k0-merksatz,.hb-merksatz-box){margin:27px 0 31px;padding:17px 20px;background:#edf5f3;border-left:4px solid #2f9a9a;border-radius:5px}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-merksatz-v150816 p:last-child{margin-bottom:0!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-affiliate-v150816{width:100%;max-width:100%;min-width:0;box-sizing:border-box;overflow:hidden}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-affiliate-v150816 img{max-width:100%;height:auto}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-mobile-banner-target-v150816{display:none!important}
@media(min-width:768px) and (max-width:950px){
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-body-grid-v150804{grid-template-columns:minmax(0,1fr) minmax(210px,235px)!important;gap:20px!important}
}
@media(max-width:767px){
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-body-grid-v150804{grid-template-columns:minmax(0,1fr)!important}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-photo-hero-v150789{aspect-ratio:16/10}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h2{margin-top:31px!important}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 .hd-article-affiliate-v150816{margin:25px 0 32px}
}
'''
once("</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);",css+"</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);")
data[hero]=s.encode()
head=data[main].decode()
assert '1.50.814' in head
data[main]=head.replace('1.50.814','1.50.816').encode()
out=Path(sys.argv[1]);out.parent.mkdir(parents=True,exist_ok=True)
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with zipfile.ZipFile(src) as old,zipfile.ZipFile(out) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    assert {n for n in z.namelist() if z.read(n)!=old.read(n)}=={hero,main}
    z.extractall('/tmp/hd003_150816')
    for n in z.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150816/'+n],check=True)
print('ZIP PASS 1291; ONLY EXISTING ARTICLE PHP AND VERSION CHANGED; SHA256',hashlib.sha256(out.read_bytes()).hexdigest())
