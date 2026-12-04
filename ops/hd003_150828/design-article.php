<?php
/**
 * Hobby Depot: exactly one article header template for published/draft previews.
 * Rendered by the existing HD-003 profile between breadcrumb and article text.
 * A featured image wins; otherwise the first real content image is used.
 * All type, fonts, fades and text live in the template, not in image files.
 * Later text production may provide _hd_article_hero_claim (plain text only).
 */
if (!defined('ABSPATH')) { exit; }

function hd003_article_hero_data_v150789($post) {
    if (!$post instanceof WP_Post || (string)$post->post_type !== 'post') { return []; }
    $src = '';
    $from_inline = false;
    if (function_exists('get_the_post_thumbnail_url')) {
        $src = (string)get_the_post_thumbnail_url((int)$post->ID, 'full');
    }
    if ($src === '') {
        // Gutenberg image is a real content image. Never invent a substitute picture.
        $raw = (string)$post->post_content;
        if (preg_match('~<figure\b[^>]*\bclass=["\'][^"\']*\bwp-block-image\b[^"\']*["\'][^>]*>\s*(?:<a\b[^>]*>)?\s*<img\b[^>]*\bsrc=["\']([^"\']+)["\']~is', $raw, $m)) {
            $src = html_entity_decode((string)$m[1], ENT_QUOTES, 'UTF-8');
            $from_inline = true;
        }
    }
    if ($src === '') {
        // Legacy WordPress image blocks may not use a figure wrapper.
        if (preg_match('~<img\b[^>]*\bsrc=["\']([^"\']+)["\']~is', (string)$post->post_content, $m)) {
            $src = html_entity_decode((string)$m[1], ENT_QUOTES, 'UTF-8');
            $from_inline = true;
        }
    }
    // Trust only a WordPress upload or the site's own image address; never allow
    // data: or javascript: values to be interpolated into a visible image.
    $src = $src !== '' ? esc_url_raw($src, ['http','https']) : '';
    $claim = trim(wp_strip_all_tags((string)get_post_meta((int)$post->ID, '_hd_article_hero_claim', true)));
    if ($claim === '' && (string)get_post_meta((int)$post->ID, '_hddemo_layout_key', true) === 'hddemo-zw-vl-20261101') {
        $claim = 'Zwei oder vier Leinen? Finde deinen Flugstil.';
    }
    if ($claim === '') {
        $excerpt = trim(wp_strip_all_tags((string)$post->post_excerpt));
        if ($excerpt !== '' && stripos($excerpt,'Designvorschau') === false) {
            $claim = wp_trim_words($excerpt, 11, '…');
        }
    }
    if ($claim === '') {
        $claim = 'Wissen, das dein Hobby weiterbringt.';
    }
    if (function_exists('mb_substr')) { $claim = mb_substr($claim, 0, 104, 'UTF-8'); }
    else { $claim = substr($claim, 0, 104); }
    return ['src'=>$src, 'claim'=>$claim, 'inline'=>$from_inline];
}

function hd003_article_hero_markup_v150789($post) {
    if (!$post instanceof WP_Post || (string)$post->post_type !== 'post') { return ''; }
    $data = hd003_article_hero_data_v150789($post);
    $title = trim((string)get_the_title($post));
    $html = '<div class="hd-article-top-v150789"><div class="hd-article-heading-v150789">'
      . '<h1>' . esc_html($title) . '</h1></div>';
    if (!empty($data['src'])) {
        $html .= '<figure class="hd-article-photo-hero-v150789" data-hd-hero-source="' . esc_attr($data['src']) . '">'
           . '<img src="' . esc_url($data['src']) . '" alt="' . esc_attr($title) . '" decoding="async" fetchpriority="high">'
           . '</figure>';
    }
    return $html . '</div>';
}

function hd003_article_hero_body_classes_v150789($classes) {
    if (!is_admin() && function_exists('is_singular') && is_singular('post')) {
        $classes[] = 'hd-article-hero-v150789';
        $post = function_exists('get_queried_object') ? get_queried_object() : null;
        $data = hd003_article_hero_data_v150789($post);
        if (!empty($data['inline']) && !empty($data['src'])) {
            $classes[] = 'hd-article-inline-image-v150789';
        }
    }
    return $classes;
}
add_filter('body_class', 'hd003_article_hero_body_classes_v150789', 25);

function hd003_article_hero_style_v150789() {
    if (is_admin() || !function_exists('is_singular') || !is_singular('post')) { return; }
    ?>
<style id="hd003-article-hero-v150789">
/* An article has ONE breadcrumb, ONE h1 and ONE hero picture, if image exists. */
body.pftk-design-profile-hobby-depot.single-post .hd-universal-top-v150616{padding-bottom:0!important}
body.pftk-design-profile-hobby-depot.single-post .hd-universal-top-v150616 .hd-breadcrumb-wrap{margin-top:16px!important;margin-bottom:12px!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-top-v150789{width:min(calc(100% - 72px),1200px);margin:0 auto 12px!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-heading-v150789{padding:9px 0 18px!important;max-width:100%;border:0!important;background:#fff!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-kicker-v150789{display:block;margin:0 0 9px;color:#0d8c84;font:800 11px/1.3 -apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;letter-spacing:.14em;text-transform:uppercase}
body.pftk-design-profile-hobby-depot.single-post .hd-article-heading-v150789 h1{display:block!important;margin:0!important;padding:0!important;max-width:1080px!important;border:0!important;background:transparent!important;color:#18363b!important;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif!important;font-size:clamp(32px,3.25vw,49px)!important;font-weight:800!important;line-height:1.13!important;letter-spacing:-.033em!important;text-align:left!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-photo-hero-v150789{position:relative!important;isolation:isolate!important;display:block!important;width:100%!important;max-width:none!important;height:clamp(280px,29vw,395px)!important;margin:0!important;padding:0!important;overflow:hidden!important;border:0!important;border-radius:2px!important;background:#f4f1e9!important;box-shadow:none!important;transform:none!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-photo-hero-v150789>img{position:absolute!important;z-index:0!important;inset:0!important;display:block!important;width:100%!important;height:100%!important;min-height:0!important;max-width:none!important;object-fit:cover!important;object-position:66% center!important;margin:0!important;border:0!important;border-radius:0!important;transform:none!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-hero-shade-v150789{position:absolute!important;z-index:1!important;inset:0!important;pointer-events:none!important;background:linear-gradient(90deg,#f5f1e9 0%,rgba(245,241,233,.98) 15%,rgba(245,241,233,.91) 29%,rgba(245,241,233,.56) 48%,rgba(245,241,233,.03) 67%,transparent 81%)!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-hero-claim-v150789{position:absolute!important;z-index:2!important;top:50%!important;left:clamp(20px,4.5vw,60px)!important;width:min(48%,520px)!important;max-width:520px!important;margin:0!important;padding:0 0 20px!important;transform:translateY(-50%)!important;white-space:normal!important;overflow:visible!important;color:#2b8a6c!important;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif!important;font-size:clamp(25px,2.55vw,37px)!important;font-weight:750!important;line-height:1.22!important;letter-spacing:-.025em!important;text-overflow:clip!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-hero-claim-v150789>span{position:relative!important;z-index:2!important;display:block!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-hero-claim-v150789::after{content:""!important;position:absolute!important;z-index:1!important;left:0!important;bottom:4px!important;width:72%!important;height:13px!important;border:0!important;border-radius:55% 37% 54% 36%!important;background:linear-gradient(96deg,rgba(35,151,140,.18),rgba(26,133,137,.39) 55%,rgba(197,162,112,.08))!important;filter:blur(4px)!important;transform:rotate(-1.4deg)!important;pointer-events:none!important}
body.pftk-design-profile-hobby-depot.single-post .hd-article-no-photo-v150789{color:#2b8a6c;font-size:22px;margin:0 0 18px}
/* Legacy Pferde single title and separate featured photograph are not Hobby Depot's design. */
html body.pftk-design-profile-hobby-depot.single-post #content article.post .entry-header,
html body.pftk-design-profile-hobby-depot.single-post #content article.post .ast-single-post-featured-section,
html body.pftk-design-profile-hobby-depot.single-post #content article.post .post-thumb,
html body.pftk-design-profile-hobby-depot.single-post #content article.post .post-thumb-img-content,
html body.pftk-design-profile-hobby-depot.single-post #content article.post .ast-blog-featured-section{display:none!important}
/* One Hero, no duplicate in content: enforced on the real post HTML by HD003 1.50.806. */
/* No legacy horse-article intro picture frame or card around the first paragraph. */
html body.pftk-design-profile-hobby-depot.single-post #content article.post .entry-content{width:min(calc(100vw - 72px),880px)!important;max-width:880px!important;margin:26px auto 70px!important;padding:0!important;transform:none!important;background:#fff!important}
html body.pftk-design-profile-hobby-depot.single-post #content article.post .entry-content>.pa-photo-intro-frame,
html body.pftk-design-profile-hobby-depot.single-post #content article.post .entry-content>.pa-article-intro{background:transparent!important;border:0!important;border-radius:0!important;padding:0!important;box-shadow:none!important}
@media(max-width:760px){
  body.pftk-design-profile-hobby-depot.single-post .hd-article-top-v150789{width:calc(100% - 24px)!important}
  body.pftk-design-profile-hobby-depot.single-post .hd-article-heading-v150789{padding:8px 0 14px!important}
  body.pftk-design-profile-hobby-depot.single-post .hd-article-heading-v150789 h1{font-size:clamp(28px,7vw,37px)!important}
  body.pftk-design-profile-hobby-depot.single-post .hd-article-photo-hero-v150789{height:330px!important}
  body.pftk-design-profile-hobby-depot.single-post .hd-article-photo-hero-v150789>img{object-position:62% center!important}
  body.pftk-design-profile-hobby-depot.single-post .hd-article-hero-shade-v150789{background:linear-gradient(90deg,rgba(245,241,233,.98),rgba(245,241,233,.89) 38%,rgba(245,241,233,.1) 95%)!important}
  body.pftk-design-profile-hobby-depot.single-post .hd-article-hero-claim-v150789{left:18px!important;max-width:75%!important;width:75%!important;font-size:clamp(23px,5vw,30px)!important}
  html body.pftk-design-profile-hobby-depot.single-post #content article.post .entry-content{width:calc(100% - 24px)!important;margin:18px auto 54px!important}
}

/* HD003 1.50.804 – Hab & Bewahr article reading pattern, translated to
   Hobby Depot. Intentionally confined to the already-published design test.
   No global cascade to categories, register or unrelated single posts. */
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-kicker-v150789{
 display:none!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-heading-v150789{
 padding:9px 0 17px!important;
 background:transparent!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-heading-v150789 h1{
 font-family:Montserrat,"Segoe UI",Arial,sans-serif!important;
 font-size:clamp(30px,2.55vw,36px)!important;
 font-weight:800!important;
 line-height:1.23!important;
 letter-spacing:-.025em!important;
 max-width:930px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-photo-hero-v150789{
 height:clamp(240px,25vw,345px)!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content.site-content{
 padding-top:20px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .row > main.col-sm-8.col-sm-offset-2{
 float:none!important;
 flex:0 0 100%!important;
 width:100%!important;
 max-width:100%!important;
 margin-left:0!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .post--single{
 width:100%!important;
 max-width:none!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .post__text{
 width:100%!important;
 max-width:none!important;
 color:#27434a!important;
 margin:0!important;
 padding:0!important;
 font-family:Montserrat,"Segoe UI",Arial,sans-serif!important;
 font-size:16px!important;
 line-height:1.7!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-body-grid-v150804{
 display:grid!important;
 grid-template-columns:minmax(0,1fr) minmax(265px,292px)!important;
 gap:32px!important;
 align-items:start!important;
 width:100%!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804{min-width:0!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804>p.hddemo-kicker{
 display:none!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 p{
 font-family:inherit!important;
 font-size:16px!important;
 line-height:1.72!important;
 margin:0 0 1.13em!important;
 letter-spacing:0!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804>p.has-large-font-size{
 font-size:18px!important;
 font-weight:500!important;
 line-height:1.6!important;
 margin:0 0 21px!important;
 color:#345056!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h2,
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h2.wp-block-heading{
 font-family:Montserrat,"Segoe UI",Arial,sans-serif!important;
 position:relative!important;
 font-size:23px!important;
 line-height:1.32!important;
 font-weight:750!important;
 color:#173b40!important;
 letter-spacing:-.015em!important;
 padding:13px 0 0!important;
 margin:32px 0 13px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h2::before{
 content:""!important;
 position:absolute!important;
 top:0!important;
 left:0!important;
 width:38px!important;
 height:3px!important;
 border-radius:2px!important;
 background:#2f9a9a!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h3{
 font-family:Montserrat,"Segoe UI",Arial,sans-serif!important;
 font-size:19px!important;
 line-height:1.35!important;
 font-weight:750!important;
 margin:26px 0 12px!important;
 padding:0!important;
 color:#1c4148!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 .wp-block-group h3{
 margin:0 0 12px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 ul,
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 ol{
 margin:12px 0 22px!important;
 padding-left:25px!important;
 font-size:16px!important;
 line-height:1.65!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 li{margin-bottom:8px!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 .wp-block-quote{
 margin:23px 0!important;
 padding:17px 20px!important;
 background:#edf5f3!important;
 border-left:4px solid #479e93!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 .wp-block-image,
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 .wp-block-table{
 max-width:100%!important;
 margin:22px 0!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 table{
 width:100%!important;
 border-collapse:collapse!important;
 font-size:14px!important;
 line-height:1.45!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 th{
 background:#214d54!important;
 color:#fff!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 th,
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 td{
 padding:10px 12px!important;
 border:1px solid #d7e2de!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 .wp-block-table{
 overflow-x:auto!important;
 -webkit-overflow-scrolling:touch!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-v150804{
 min-width:0!important;
 display:flex!important;
 flex-direction:column!important;
 gap:18px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804{
 border:1px solid #dce8e5!important;
 background:#f4f8f6!important;
 border-radius:5px!important;
 padding:20px 20px 22px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804 h2{
 margin:0 0 12px!important;
 padding:0!important;
 color:#1d4146!important;
 font-family:Montserrat,"Segoe UI",Arial,sans-serif!important;
 font-size:19px!important;
 font-weight:750!important;
 line-height:1.3!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804 a{
 color:#166b77!important;
 font-size:14px!important;
 line-height:1.48!important;
 font-weight:650!important;
 text-decoration:none!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804 a:hover{
 text-decoration:underline!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804 ul{
 list-style:none!important;
 margin:0!important;
 padding:0!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804 li{
 margin:0!important;
 border-top:1px solid #e0e9e5!important;
 padding:10px 0!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804 li:first-child{border-top:0!important;padding-top:0!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804 li:last-child{padding-bottom:0!important}
@media(max-width:767px){
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-body-grid-v150804{
  grid-template-columns:minmax(0,1fr)!important;
  gap:20px!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-v150804{
  display:grid!important;
  grid-template-columns:repeat(auto-fit,minmax(230px,1fr))!important;
  gap:14px!important;
 }
}
@media(max-width:760px){
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-heading-v150789 h1{
  font-size:clamp(24px,6.2vw,29px)!important;
  line-height:1.25!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 .hd-article-photo-hero-v150789{
  height:275px!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content.site-content{
  padding-top:12px!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 p{
  font-size:16px!important;line-height:1.65!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804>p.has-large-font-size{
  font-size:17px!important;line-height:1.57!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h2,
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h2.wp-block-heading{
  font-size:21px!important;margin-top:28px!important;padding-top:12px!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-reading-v150804 h3{
  font-size:18px!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-v150804{
  display:flex!important;flex-direction:column!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-sidebar-card-v150804{
  padding:18px!important;
 }
}


/* Only as a defensive fallback for cached older design-test HTML.
   Server-side filter removes the same obsolete sections from WP output. */
body.hd-article-hab-preview-v150804 .hddemo-product-grid,
body.hd-article-hab-preview-v150804 #hddemo-produkte,
body.hd-article-hab-preview-v150804 #hddemo-produkte + p,
body.hd-article-hab-preview-v150804 .hddemo-related,
body.hd-article-hab-preview-v150804 aside[aria-label="Bannerplatz Testartikel"]{
 display:none!important;
}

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

/* 1.50.820: article product rail uses the same vertical card at every count.
   Override native wide article-bottom count-specific layouts only in this box. */
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-block,
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid{
 width:100%!important;max-width:100%!important;min-width:0!important;box-sizing:border-box!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid{
 display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:14px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid .ppar-article-product-card{
 display:flex!important;flex-direction:column!important;align-items:stretch!important;
 width:100%!important;min-width:0!important;max-width:100%!important;box-sizing:border-box!important;
 grid-template-columns:minmax(0,1fr)!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid .ppar-article-product-card .ppar-article-product-link{
 display:flex!important;flex-direction:column!important;align-items:stretch!important;
 grid-template-columns:minmax(0,1fr)!important;grid-template-rows:auto!important;
 width:100%!important;min-width:0!important;max-width:100%!important;box-sizing:border-box!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card :is(.ppar-article-product-media,.ppar-article-product-body,.ppar-article-product-content,.ppar-article-product-text,.ppar-article-product-info,.ppar-article-product-main,.ppar-article-product-copy){
 display:flex!important;flex-direction:column!important;align-items:stretch!important;
 grid-area:auto!important;width:100%!important;max-width:100%!important;min-width:0!important;flex:0 0 auto!important;box-sizing:border-box!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-media{
 aspect-ratio:4/3!important;height:auto!important;overflow:hidden!important;justify-content:center!important;align-items:center!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-media img{
 display:block!important;width:100%!important;height:100%!important;max-width:100%!important;max-height:100%!important;object-fit:contain!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-body{padding:10px!important;gap:7px!important;}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-title{display:block!important;width:100%!important;}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-meta{display:flex!important;flex-wrap:wrap!important;gap:5px!important;min-width:0!important;width:100%!important;}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card :is(.ppar-article-product-title,.ppar-article-product-price,.ppar-article-product-availability,.ppar-article-product-cta,.ppar-banner-offer-button,.ppar-banner-button){
 min-width:0!important;max-width:100%!important;word-break:normal!important;overflow-wrap:break-word!important;white-space:normal!important;box-sizing:border-box!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card :is(.ppar-article-product-cta,.ppar-banner-offer-button,.ppar-banner-button){
 display:block!important;width:100%!important;text-align:center!important;background:#00777d!important;color:#fff!important;border-color:#00777d!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card :is(.ppar-banner-offer-button,.ppar-banner-button):is(:hover,:focus-visible),
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-link:is(:hover,:focus-visible) .ppar-article-product-cta{background:#086d72!important;color:#fff!important;border-color:#086d72!important}

/* HD003 1.50.821 – approved white editorial list, no nested card frames.
   Keep the proven vertical arrangement when the actual rail is narrow. */
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817{
 background:#fff!important;border:0!important;border-radius:0!important;box-shadow:none!important;
 padding:0!important;container-type:inline-size;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 > h2{
 margin:0 0 8px!important;padding:0 0 8px!important;border:0!important;
 border-bottom:1px solid #dce4e5!important;line-height:1.35!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-block{
 margin:0!important;padding:0!important;border:0!important;box-shadow:none!important;background:#fff!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid{
 gap:0!important;margin:0!important;padding:0!important;border:0!important;background:#fff!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid .ppar-article-product-card{
 margin:0!important;padding:10px 0!important;background:#fff!important;
 border:0!important;border-bottom:1px solid #dce4e5!important;border-radius:0!important;box-shadow:none!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid .ppar-article-product-card .ppar-article-product-link{
 padding:0!important;margin:0!important;border:0!important;border-radius:0!important;
 background:#fff!important;box-shadow:none!important;gap:8px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card :is(.ppar-article-product-media,.ppar-article-product-body){
 background:#fff!important;border:0!important;border-radius:0!important;box-shadow:none!important;
 padding:0!important;margin:0!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-media{
 aspect-ratio:auto!important;max-height:140px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-media img{
 height:auto!important;max-height:140px!important;object-fit:contain!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-body{gap:5px!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-title{
 color:#243e43!important;text-decoration:none!important;line-height:1.4!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-link:is(:hover,:focus-visible) .ppar-article-product-title{
 color:#00777d!important;text-decoration:underline!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-cta{
 margin:2px 0 0!important;padding:7px 5px!important;line-height:1.35!important;border-radius:3px!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-meta{margin:0!important;line-height:1.35!important}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card :is(.ppar-article-product-description,.ppar-article-product-seller){
 min-width:0!important;max-width:100%!important;overflow-wrap:break-word!important;word-break:normal!important;
}
body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 :is(.ppar-disclosure,.ppar-affiliate-disclosure){margin:0 0 5px!important;padding:0!important}
@container (min-width:260px){
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-grid .ppar-article-product-card .ppar-article-product-link:has(.ppar-article-product-media){
  display:grid!important;grid-template-columns:minmax(0,30%) minmax(0,1fr)!important;align-items:start!important;gap:10px!important;
 }
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-media{max-height:120px!important;align-self:start!important}
 body.pftk-design-profile-hobby-depot.single-post.hd-article-hab-preview-v150804 #content .hd-article-products-v150817 .ppar-article-product-card .ppar-article-product-media img{max-height:120px!important}
}
</style>
<?php
}
add_action('wp_head', 'hd003_article_hero_style_v150789', 999999);

/* HD003 1.50.804 – article only, no additional plugin or duplicate template. */
function hd003_hab_article_preview_v150804($post = null) {
    if (!function_exists('is_singular') || !is_singular('post') ||
        !function_exists('get_post_meta')) { return false; }
    if (!($post instanceof WP_Post)) {
        $post = function_exists('get_queried_object') ? get_queried_object() : null;
    }
    return $post instanceof WP_Post && (string)$post->post_type === 'post';
}
function hd003_hab_article_body_class_v150804($classes) {
    if (!is_admin() && hd003_hab_article_preview_v150804()) {
        $classes[]='hd-article-hab-preview-v150804';
    }
    return $classes;
}
add_filter('body_class','hd003_hab_article_body_class_v150804',100);

/** Published editorial posts only; explicit related links first, then same category, then same hobby. */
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
function hd003_hab_article_content_v150804($content) {
    if (is_admin() || is_feed() || !hd003_hab_article_preview_v150804() ||
        !in_the_loop() || !is_main_query() || !is_string($content)) { return $content; }
    if (strpos($content,'hd-article-body-grid-v150804') !== false) { return $content; }
    $post=get_queried_object();
    if (!($post instanceof WP_Post) || post_password_required($post)) { return $content; }
    if ((string)get_post_meta($post->ID,'_hddemo_layout_key',true) === 'hddemo-zw-vl-20261101') {
    // The design-test's 1–5 table of contents is duplicative for a short
    // article. Numbered instructions inside the text remain untouched.
    $content=preg_replace('~<nav\b(?=[^>]*aria-label=["\']Inhaltsverzeichnis des Testartikels["\'])[^>]*>.*?</nav>~is','',$content,1);
    // Remove only the obsolete demo product section (no product photos,
    // no live prices, no provider feed). Keep actual WordPress articles,
    // numbered safety steps, real HD009 Affiliate links and real content.
    $content=preg_replace('~<h2\b[^>]*\bid=["\']hddemo-produkte["\'][^>]*>.*?(?=<h2\b[^>]*>)~is','',$content,1);
    // This extra block linked back into the same article rather than to
    // actual related categories. The genuine category card is now at right.
    $content=preg_replace('~<h2\b[^>]*>\s*Passende Themen bei Hobby Depot\s*</h2>.*?(?=<h2\b[^>]*>)~is','',$content,1);
    $content=preg_replace('~<aside\b(?=[^>]*aria-label=["\']Bannerplatz Testartikel["\'])[^>]*>.*?</aside>~is','',$content,1);
    }
    // Read the Affiliate-Zentrale's already-rendered product block before photo cleanup.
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
    // Independently request a valid article banner, even if a native slot was empty or a placeholder.
    // Existing Affiliate-Zentrale remains the sole authority, including explicit suppressions.
    if($banner===''){
        $slot=hd003_article_existing_slot_v150817('post_inline_banner');
        if($slot!=='')$banner='<div class="hd-article-affiliate-v150816">'.$slot.'</div>';
    }
    if($products===''&&!$native_products)$products=hd003_article_existing_slot_v150817('post_bottom_products');
    $content=hd003_article_single_hero_clean_v150806($content);
    $content=hd003_article_format_v150816($content);
    if($extra)$content.=implode('',$extra);
    $sidebar=hd003_hab_article_sidebar_v150804($post,$banner,$products);
    return '<div class="hd-article-body-grid-v150804"><div class="hd-article-main-v150817">'
      .hd003_article_hero_markup_v150789($post).'<div class="hd-article-reading-v150804">'
      .$content.'</div></div>'.$sidebar.'</div>';

}
add_filter('the_content','hd003_hab_article_content_v150804',9600);


/**
 * HD003 1.50.806 – one-Hero article guarantee, independent of theme classes.
 * Hab & Bewahr pattern: normal reading content and links at right, no
 * second photo and no generic affiliate creative without a real image.
 * Runs on public post main loop only, after the old template and ad filter.
 */
function hd003_article_image_key_v150816($url) {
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



function hd003_article_format_v150816($html) {
    $html=preg_replace_callback('~<table\b[^>]*>.*?</table\s*>~is',static function($m){
        return '<div class="hd-article-table-scroll-v150816">'.$m[0].'</div>';
    },$html);
    // Only explicit editorial Merksatz labels, never occurrences in prose.
    $html=preg_replace('~(<(?:p|h[2-6])\b[^>]*>\s*(?:<strong\b[^>]*>\s*)?Merksatz\s*:?\s*(?:</strong>\s*)?</(?:p|h[2-6])>\s*<p\b[^>]*>.*?</p>)~isu','<div class="hd-article-merksatz-v150816">$1</div>',$html,1,$count);
    if(!$count)$html=preg_replace('~(<p\b[^>]*>\s*(?:<strong\b[^>]*>\s*)?Merksatz\s*(?:</strong>\s*)?:\s*(?=\S).*?</p>)~isu','<div class="hd-article-merksatz-v150816">$1</div>',$html,1);
    // Hab & Bewahr sequence: products after section one; banner after section three.
    $n=0;
    $html=preg_replace_callback('~<h2\b[^>]*>~i',static function($m) use(&$n){
        $n++;
        if($n===2)return '<span class="hd-mobile-products-target-v150817" hidden aria-hidden="true"></span>'.$m[0];
        if($n===4)return '<span class="hd-mobile-banner-target-v150816" hidden aria-hidden="true"></span>'.$m[0];
        return $m[0];
    },$html);
    if($n<2)$html.='<span class="hd-mobile-products-target-v150817" hidden aria-hidden="true"></span>';
    if($n<4)$html.='<span class="hd-mobile-banner-target-v150816" hidden aria-hidden="true"></span>';
    return $html;
}
function hd003_article_mobile_banner_v150816() {
    if(is_admin() || !is_singular('post'))return;
    ?>
<script id="hd003-mobile-banner-v150816">
(function(){
 function init(){
  var root=document.querySelector('.hd-article-body-grid-v150804');if(!root)return;
  var moves=[];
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

 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
</script>
<?php
}
add_action('wp_footer','hd003_article_mobile_banner_v150816',100);


function hd003_hide_listinghive_adjacent_navigation_v150827() {
    if (is_admin() || is_feed() || !hd003_hab_article_preview_v150804()) return;
    echo '<style id="hd003-listinghive-adjacent-navigation-v150827">body.single-post .post--single > .post-navbar{display:none!important;}</style>';
}
add_action('wp_head','hd003_hide_listinghive_adjacent_navigation_v150827',1000002);
