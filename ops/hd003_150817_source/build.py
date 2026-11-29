#!/usr/bin/env python3
from pathlib import Path
import zipfile,hashlib,subprocess,sys
office=Path('protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS/HD-003-DESIGN-TEMPLATE-KIT')
src=office/'CANDIDATES/HOBBY_DEPOT_DESIGN_HD003_1.50.816_BEITRAGSDESIGN.zip'
assert hashlib.sha256(src.read_bytes()).hexdigest()=='1b5f08cd470f63c6f3e2bbf769a11a6cc796350b823282736939872beabca338'
root='affiliate-portal-template-kit/'
hero=root+'includes/hobby-depot-article-hero-v150789.php'
profile=root+'includes/class-hobby-depot-profile-v150709.php'
main=root+'pferde-template-kit.php'
with zipfile.ZipFile(src) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
s=data[hero].decode();p=data[profile].decode()
def once(text,a,b):
    assert text.count(a)==1,(a[:150],text.count(a))
    return text.replace(a,b,1)
# The same existing header is emitted inside the article's left grid column.
# A password-protected or nonstandard view keeps the original header.
p=once(p,". (function_exists('hd003_article_hero_markup_v150789') ? hd003_article_hero_markup_v150789($obj) : '')",
""". (function_exists('hd003_article_hero_markup_v150789') && (!function_exists('hd003_hab_article_preview_v150804') || !hd003_hab_article_preview_v150804($obj) || post_password_required($obj)) ? hd003_article_hero_markup_v150789($obj) : '')""")
a=s.index('function hd003_hab_article_sidebar_v150804(')
b=s.index('function hd003_hab_article_content_v150804(',a)
s=s[:a]+r'''/** Published editorial posts only; explicit related links first, then same category, then same hobby. */
function hd003_article_related_v150817($post) {
    $picked=[];$seen=[(int)$post->ID=>true];$cats=[];$topics=[];
    $tokens=static function($text) {
        $text=remove_accents(wp_strip_all_tags((string)$text));
        $text=function_exists('mb_strtolower')?mb_strtolower($text,'UTF-8'):strtolower($text);
        preg_match_all('/[a-z0-9]{3,}/u',$text,$m);
        $stop=['faq','fragen','antworten','hobby','hobbys','magazin','ratgeber','wissen','tipps','ideen','thema','themen','kategorie','kategorien','grundlagen','einstieg','anfanger','zubehor','ausrustung','kosten','kaufberatung','vergleich','pflege','sicherheit','allgemein','weitere','sonstiges','und','oder','fur','mit','zum','zur','der','die','das','ein','eine','was','wie','ist','sind','bei','aus','auf','nach'];
        return array_values(array_unique(array_diff($m[0],$stop)));
    };
    $append=static function($id) use(&$picked,&$seen) {
        $id=(int)$id;
        if($id<=0||isset($seen[$id])||count($picked)>=2)return;
        if(get_post_type($id)!=='post'||get_post_status($id)!=='publish'||get_post_meta($id,'_hddemo_layout_key',true))return;
        $url=get_permalink($id);$title=get_the_title($id);
        if(!$url||!$title)return;
        $seen[$id]=true;
        $picked[]=['url'=>$url,'title'=>$title,'image'=>(string)get_the_post_thumbnail_url($id,'medium_large')];
    };
    foreach((array)get_the_category($post->ID) as $term) {
        if(!($term instanceof WP_Term)||$term->taxonomy!=='category')continue;
        $cats[]=(int)$term->term_id;
        $topics=array_merge($topics,$tokens($term->name));
    }
    // Never send a sidebar reader to a category/archive; resolve existing editorial links to posts.
    $raw=(string)$post->post_content;
    if(preg_match_all('~<a\b[^>]*>~i',$raw,$tags)){
        foreach($tags[0] as $tag){
            if(!preg_match('~data-link-role\s*=\s*["\x27](semantic_related|further_information)["\x27]~i',$tag))continue;
            if(!preg_match('~href\s*=\s*["\x27]([^"\x27]+)["\x27]~i',$tag,$m))continue;
            $href=html_entity_decode($m[1],ENT_QUOTES,'UTF-8');
            $host=wp_parse_url($href,PHP_URL_HOST);$home=wp_parse_url(home_url('/'),PHP_URL_HOST);
            if($host&&strcasecmp($host,$home)!==0)continue;
            $path=wp_parse_url($href,PHP_URL_PATH);
            if(!$path)continue;
            $append(url_to_postid(home_url('/'.ltrim($path,'/'))));
        }
    }
    if($cats&&count($picked)<2){
        $ids=get_posts(['post_type'=>'post','post_status'=>'publish','category__in'=>array_values(array_unique($cats)),
            'post__not_in'=>array_keys($seen),'posts_per_page'=>6,'fields'=>'ids','orderby'=>'date','order'=>'DESC','ignore_sticky_posts'=>true,'no_found_rows'=>true]);
        foreach((array)$ids as $id)$append($id);
    }
    // A single FAQ leaf may have no second article. Only titles sharing the specific hobby term qualify.
    $topics=array_values(array_unique($topics));
    usort($topics,static function($a,$b){return strlen($b)<=>strlen($a);});
    if(count($picked)<2&&$topics){
        $topic=$topics[0];
        if(strlen($topic)>=4){
            $ids=get_posts(['post_type'=>'post','post_status'=>'publish','s'=>$topic,'post__not_in'=>array_keys($seen),
                'posts_per_page'=>24,'fields'=>'ids','orderby'=>'date','order'=>'DESC','ignore_sticky_posts'=>true,'no_found_rows'=>true]);
            foreach((array)$ids as $id){
                if(in_array($topic,$tokens(get_the_title($id)),true))$append($id);
                if(count($picked)>=2)break;
            }
        }
    }
    return $picked;
}
/** Read original rendered placements; no second affiliate selection when native output exists. */
function hd003_article_extract_v150817($html,$element,$attribute_pattern,&$found) {
    $found=[];
    $pattern='~<'.$element.'\b(?=[^>]*'.$attribute_pattern.')[^>]*>~i';
    $offset=0;
    while(preg_match($pattern,$html,$m,PREG_OFFSET_CAPTURE,$offset)){
        $start=$m[0][1];$after=$start+strlen($m[0][0]);$depth=1;$end=null;
        preg_match_all('~</?'.$element.'\b[^>]*>~i',$html,$tags,PREG_OFFSET_CAPTURE,$after);
        foreach($tags[0] as $tag){
            $depth+=strpos($tag[0],'</')===0?-1:1;
            if($depth===0){$end=$tag[1]+strlen($tag[0]);break;}
        }
        if($end===null)break;
        $found[]=substr($html,$start,$end-$start);
        $html=substr_replace($html,'',$start,$end-$start);$offset=$start;
    }
    return $html;
}
function hd003_article_real_affiliate_v150817($html) {
    if(!is_string($html)||trim($html)==='')return false;
    if(preg_match('~data-ppar-placeholder|ppar-placeholder-slot|pftk-affiliate-slot-debug|pftk-affiliate-placeholder|Nur eingeloggt sichtbar|Platz aktuell nicht belegt|hd-admin-preview-note|ppar-article-product-test-surface~i',$html))return false;
    return (bool)preg_match('~<a\b[^>]*\bhref\s*=\s*["\x27](?:https?://|/[^/])~i',$html);
}
function hd003_article_existing_slot_v150817($slot) {
    if(!function_exists('shortcode_exists')||!shortcode_exists('pp_affiliate_slot'))return '';
    $html=(string)do_shortcode('[pp_affiliate_slot type="'.esc_attr($slot).'" intent="portal_context"]');
    return hd003_article_real_affiliate_v150817($html)?$html:'';
}
function hd003_hab_article_sidebar_v150804($post,$banner='',$products='') {
    if(!($post instanceof WP_Post))return '';
    $out='<aside class="hd-article-sidebar-v150804" aria-label="Passende Angebote und weiterführende Beiträge">';
    $admin=function_exists('current_user_can')&&current_user_can('manage_options');
    if($products!==''){
        $out.='<section class="hd-article-sidebar-card-v150804 hd-article-products-v150817" aria-label="Passende Produkte"><h2>Passende Produkte</h2>'.$products.'</section>';
    }elseif($admin){
        $out.='<section class="hd-article-sidebar-card-v150804 hd-article-products-v150817 hd-article-slot-preview-v150817"><h2>Passende Produkte</h2><p>3 Produktplätze · noch keine passenden freigegebenen Angebote. Nur für Administratoren sichtbar.</p></section>';
    }
    $links=hd003_article_related_v150817($post);
    if($links){
        $out.='<nav class="hd-article-sidebar-card-v150804 hd-article-related-v150817" aria-label="Weiterführende Beiträge"><h2>Weiterführende Beiträge</h2><ul>';
        foreach($links as $item){
            $out.='<li><a href="'.esc_url($item['url']).'">';
            if($item['image']!=='')$out.='<img src="'.esc_url($item['image']).'" alt="" loading="lazy" decoding="async">';
            $out.=esc_html($item['title']).'</a></li>';
        }
        $out.='</ul></nav>';
    }
    if($banner!=='')$out.=$banner;
    elseif($admin)$out.='<section class="hd-article-sidebar-card-v150804 hd-article-affiliate-v150816 hd-article-slot-preview-v150817"><h2>Affiliate-Banner / Amazon</h2><p>Werbeplatz · aktuell kein freigegebener Banner. Nur für Administratoren sichtbar.</p></section>';
    return $out.'</aside>';
}
'''+s[b:]
s=once(s,"    if (!($post instanceof WP_Post)) { return $content; }\n    if ((string)get_post_meta",
"    if (!($post instanceof WP_Post) || post_password_required($post)) { return $content; }\n    if ((string)get_post_meta")
a=s.index("    $banner='';\n    $content=hd003_article_take_banner_v150816",s.index('function hd003_hab_article_content_v150804'))
b=s.index("\n}\nadd_filter('the_content','hd003_hab_article_content_v150804'",a)
s=s[:a]+r'''    // Read the Affiliate-Zentrale's already-rendered product block before photo cleanup.
    $native_products=[];$native_banners=[];
    $content=hd003_article_extract_v150817($content,'section','\bclass\s*=\s*["\x27][^"\x27]*\bppar-article-product-block\b[^"\x27]*["\x27]',$native_products);
    $content=hd003_article_extract_v150817($content,'div','\bdata-ppar-slot\s*=\s*["\x27]post_inline_banner["\x27]',$native_banners);
    $products='';$banner='';$extra=[];
    foreach($native_products as $item)if(hd003_article_real_affiliate_v150817($item)){$products=$item;break;}
    foreach(array_unique($native_banners) as $item){
        if(!hd003_article_real_affiliate_v150817($item))continue;
        if($banner==='')$banner='<div class="hd-article-affiliate-v150816">'.$item.'</div>';
        else $extra[]=$item;
    }
    // Existing original shortcode for the ARTICLE slots; never use arbitrary category products.
    if($products===''&&!$native_products)$products=hd003_article_existing_slot_v150817('post_bottom_products');
    if($banner===''&&!$native_banners){
        $slot=hd003_article_existing_slot_v150817('post_inline_banner');
        if($slot!=='')$banner='<div class="hd-article-affiliate-v150816">'.$slot.'</div>';
    }
    $content=hd003_article_single_hero_clean_v150806($content);
    $content=hd003_article_format_v150816($content);
    if($extra)$content.=implode('',$extra);
    $sidebar=hd003_hab_article_sidebar_v150804($post,$banner,$products);
    return '<div class="hd-article-body-grid-v150804"><div class="hd-article-main-v150817">'
      .hd003_article_hero_markup_v150789($post).'<div class="hd-article-reading-v150804">'
      .$content.'</div></div>'.$sidebar.'</div>';
'''+s[b:]
# Replace obsolete 816 banner extraction rather than retaining two competing implementations.
a=s.index('/** Move the original affiliate slot as complete markup.')
b=s.index('function hd003_article_format_v150816(',a)
s=s[:a]+s[b:]
a=s.index('    // Like Hab & Bewahr: mobile banner')
b=s.index('    return $html;',a)
s=s[:a]+r'''    // Hab & Bewahr sequence: products after section one; banner after section three.
    $n=0;
    $html=preg_replace_callback('~<h2\b[^>]*>~i',static function($m) use(&$n){
        $n++;
        if($n===2)return '<span class="hd-mobile-products-target-v150817" hidden aria-hidden="true"></span>'.$m[0];
        if($n===4)return '<span class="hd-mobile-banner-target-v150816" hidden aria-hidden="true"></span>'.$m[0];
        return $m[0];
    },$html);
    if($n<2)$html.='<span class="hd-mobile-products-target-v150817" hidden aria-hidden="true"></span>';
    if($n<4)$html.='<span class="hd-mobile-banner-target-v150816" hidden aria-hidden="true"></span>';
'''+s[b:]
a=s.index('  var ad=root.querySelector(')
b=s.index('\n }\n if(document.readyState',a)
s=s[:a]+r'''  var moves=[];
  [['.hd-article-products-v150817','.hd-mobile-products-target-v150817'],
   ['.hd-article-affiliate-v150816','.hd-mobile-banner-target-v150816']].forEach(function(pair){
      var node=root.querySelector(pair[0]),target=root.querySelector(pair[1]);
      if(!node||!target||!node.parentNode)return;
      var marker=document.createComment('Original affiliate placement');node.parentNode.insertBefore(marker,node);
      moves.push({node:node,target:target,marker:marker});
  });
  if(!moves.length)return;
  var mq=window.matchMedia('(max-width: 767px)');
  function apply(){moves.forEach(function(m){
    if(mq.matches)m.target.parentNode.insertBefore(m.node,m.target);
    else m.marker.parentNode.insertBefore(m.node,m.marker.nextSibling);
  });}
  apply();if(mq.addEventListener)mq.addEventListener('change',apply);else mq.addListener(apply);
'''+s[b:]
css=r'''
/* 1.50.817: the same two-column structure as Hab & Bewahr, including title and picture. */
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-main-v150817{min-width:0;width:100%}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-main-v150817 .hd-article-top-v150789{width:100%!important;max-width:none!important;margin:0 0 25px!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-main-v150817 .hd-article-heading-v150789{padding:0 0 20px!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-main-v150817 .hd-article-photo-hero-v150789{width:100%!important;margin:0!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-body-grid-v150804{margin:0 auto;max-width:1200px}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-v150804{gap:21px!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-v150804:empty{display:none!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-related-v150817 img{display:block;width:100%;max-height:140px;object-fit:cover;margin:0 0 8px;border-radius:4px}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817{min-width:0;max-width:100%;box-sizing:border-box;overflow-wrap:anywhere}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:14px!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card{min-width:0;max-width:100%}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 img{max-width:100%;height:auto;object-fit:contain}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-section-label{display:none!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-slot-preview-v150817{background:#f5f7f7!important;border:1px dashed #9cb4b6!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-slot-preview-v150817 p{margin:0!important;font-size:13px!important;line-height:1.5!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-mobile-products-target-v150817{display:none!important}
@media(max-width:767px){
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 .hd-article-products-v150817{margin:25px 0 32px}
}
'''
s=once(s,"</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);",css+"</style>\n<?php\n}\nadd_action('wp_head', 'hd003_article_hero_style_v150789', 999999);")
data[hero]=s.encode();data[profile]=p.encode()
h=data[main].decode();assert '1.50.816' in h
data[main]=h.replace('1.50.816','1.50.817').encode()
out=Path(sys.argv[1]);out.parent.mkdir(parents=True,exist_ok=True)
with zipfile.ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.comment=comment
with zipfile.ZipFile(src) as old,zipfile.ZipFile(out) as z:
    assert z.testzip() is None and len(z.namelist())==1291
    assert {n for n in z.namelist() if z.read(n)!=old.read(n)}=={hero,profile,main}
    z.extractall('/tmp/hd003_150817')
    for n in z.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd003_150817/'+n],check=True)
print('ZIP PASS 1291; ONLY EXISTING HEADER, ARTICLE RENDERER AND VERSION CHANGED',hashlib.sha256(out.read_bytes()).hexdigest())
