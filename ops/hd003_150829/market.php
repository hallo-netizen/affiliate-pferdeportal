
/** One shared decision. Native editorial assignment; no listing counts, no external requests. */
function hd003_market_intent_v150829($title,$terms) {
    $title=trim(wp_strip_all_tags(html_entity_decode((string)$title,ENT_QUOTES|ENT_HTML5,'UTF-8')));
    if($title===''||!$terms)return false;
    // Explicit intent only. Information, legal permission and definitions are not provider search.
    if(preg_match('~^(?:was (?:ist|sind|bedeutet)|warum|seit wann|ist |sind |darf |dürfen |welche (?:regeln|gesetze))~iu',$title))return false;
    if(preg_match('~^wie (?:lernt|lerne|lernen)\b~iu',$title))return true;
    $service='(?:anbieter|dienstleister|fachbetriebe?|fachhändler|vereine?|kurse?|seminare?|trainer|trainingsplätze|bogenparcours|parcours|reitställe|werkstätten|reparaturservice|installateure)';
    if(preg_match('~\b'.$service.'\b~iu',$title)&&preg_match('~\b(?:wo|finden|findet|finde|suche|suchen|buchen|bucht|auswählen|auswahl|in der nähe)\b~iu',$title))return true;
    if(preg_match('~^wo (?:kann|können|lernt|lerne)\b~iu',$title)){
        foreach($terms as $term){
            if(preg_match('~(?:parcours|training|kurse?|lernen|vereine?|anlaufstellen|veranstaltungen|orte)~iu',(string)$term->name))return true;
        }
    }
    return false;
}
function hd003_market_target_v150829($post,$terms) {
    if(!($post instanceof WP_Post)||get_post_status($post->ID)!=='publish'||!hd003_market_intent_v150829(get_the_title($post->ID),$terms))return null;
    // The existing market page is the only fallback; never manufacture a URL.
    $page=get_page_by_path('anzeigenmarkt',OBJECT,'page');
    if(!($page instanceof WP_Post)||get_post_status($page->ID)!=='publish'||post_password_required($page))return null;
    $home=get_permalink($page->ID);
    $local=static function($url){
        return is_string($url)&&$url!==''&&in_array(wp_parse_url($url,PHP_URL_SCHEME),['http','https'],true)
          &&wp_parse_url($url,PHP_URL_HOST)===wp_parse_url(home_url('/'),PHP_URL_HOST);
    };
    if(!$local($home))return null;
    $fallback=['url'=>$home,'label'=>'Zum Anzeigenmarkt','kind'=>'root'];
    if(!taxonomy_exists('hp_listing_category'))return $fallback;
    // Read the already installed portal path map, never create a second editorial map.
    static $map=null;
    if($map===null){
        $map=[];$path=dirname(__DIR__).'/assets/breadcrumb-portal-map-v150310.json';
        if(is_readable($path)){
            $data=json_decode(file_get_contents($path),true);
            if(is_array($data['categories']??null))$map=$data['categories'];
        }
    }
    $paths=[];
    foreach($terms as $term){
        if(!($term instanceof WP_Term)||!in_array($term->taxonomy,['category','journal_cat'],true))continue;
        $keys=[];
        // Flat native WordPress category plus its existing portal page path.
        if(!empty($term->slug))$keys[]=(string)$term->slug;
        $entry=$term->taxonomy==='category'?($map[$term->slug]??[]):[];
        foreach(array_reverse((array)($entry['pages']??[])) as $node){
            if(!is_array($node))continue;
            $slug=(string)($node['slug']??'');
            if($slug===''&&!empty($node['title']))$slug=sanitize_title($node['title']);
            if($slug!=='')$keys[]=$slug;
        }
        foreach((array)get_ancestors($term->term_id,$term->taxonomy,'taxonomy') as $id){
            $ancestor=get_term($id,$term->taxonomy);
            if($ancestor instanceof WP_Term)$keys[]=$ancestor->slug;
        }
        $keys=array_values(array_unique(array_filter($keys)));
        if($keys)$paths[]=$keys;
    }
    $keys=[];foreach($paths as $path)$keys=array_merge($keys,$path);
    if(!$keys)return $fallback;
    $found=get_terms(['taxonomy'=>'hp_listing_category','parent'=>0,'hide_empty'=>false,'slug'=>array_values(array_unique($keys))]);
    if(is_wp_error($found)||!is_array($found))return $fallback;
    $bySlug=[];
    foreach($found as $term){
        if($term instanceof WP_Term&&$term->taxonomy==='hp_listing_category'&&(int)$term->parent===0)$bySlug[$term->slug][]=$term;
    }
    $choices=[];
    foreach($paths as $path){
        $choice=null;
        foreach($path as $key){
            if(!isset($bySlug[$key]))continue;
            if(count($bySlug[$key])!==1)return $fallback;
            $choice=$bySlug[$key][0];break;
        }
        if($choice===null)return $fallback;
        $choices[$choice->term_id]=$choice;
    }
    if(count($choices)!==1)return $fallback;
    $term=reset($choices);$url=get_term_link($term);
    if(is_wp_error($url)||!$local($url))return $fallback;
    return ['url'=>$url,'label'=>'Anzeigenmarkt: '.html_entity_decode($term->name,ENT_QUOTES|ENT_HTML5,'UTF-8'),'kind'=>'category'];
}
function hd003_market_notice_v150829($target){
    if(!$target)return '';
    return '<nav class="hd-article-sidebar-card-v150804 hd-article-market-v150829" aria-label="Anzeigenmarkt"><h2>Anzeigenmarkt</h2><p>Weitere Möglichkeiten und Anbieter entdecken.</p><a class="hd-market-link-v150829" href="'.esc_url($target['url']).'">'.esc_html($target['label']).'</a></nav>';
}
