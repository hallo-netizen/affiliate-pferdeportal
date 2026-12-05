
/** One decision: null = no benefit, true = general market, string = explicit provider type.
 *  Existing editorial terms are shared with the related-articles renderer.
 */
function hd003_market_intent_v150830($title,$terms) {
    $title=trim(wp_strip_all_tags(html_entity_decode((string)$title,ENT_QUOTES|ENT_HTML5,'UTF-8')));
    $terms=array_values(array_filter($terms,static function($t){
        return $t instanceof WP_Term&&in_array($t->taxonomy,['category','journal_cat'],true)
          && !in_array($t->slug,['uncategorized','allgemein'],true);
    }));
    if($title===''||!$terms)return null;
    if(preg_match('~^(?:was (?:ist|sind|bedeutet)|warum|seit wann|ist |sind |darf |dürfen |welche (?:regeln|gesetze)|geschichte)\b~iu',$title))return null;
    // These are intent-to-provider rules, not a second taxonomy. Exact names come
    // from the existing eight main categories in the original market renderer.
    $rules=[
      'Kurse & Workshops'=>'(?:kurs(?:e|en)?|workshops?|seminare?|schulung(?:en)?)',
      'Trainer & Coaches'=>'(?:trainer(?:in|innen)?|coaches?|coach)',
      'Vereine & Gruppen'=>'(?:verein(?:e|en)?|gruppen?|clubs?)',
      'Werkstätten & Studios'=>'(?:werkstatt|werkstätten|studios?)',
      'Fachgeschäfte'=>'(?:fachgeschäfte?|fachgeschäft|fachhändler|fachhandel)',
      'Verleih'=>'(?:verleih|ausleihen|mieten|leihen)',
      'Reparatur & Service'=>'(?:reparaturservice|reparaturdienst|reparaturbetriebe?)',
      'Events & Reisen'=>'(?:events?|veranstaltungen?|reisen|reiseveranstalter)',
    ];
    $matches=[];
    foreach($rules as $name=>$pattern){
        if(preg_match('~\b(?:[\p{L}]+-?)?'.$pattern.'\b~iu',$title))$matches[]=$name;
    }
    $learning=(bool)preg_match('~^wie (?:lernt|lerne|lernen)\b|^wo\b.*\blernen\b~iu',$title);
    $seeking=(bool)preg_match('~\b(?:wo|finden|findet|finde|suche|suchen|buchen|bucht|auswählen|auswahl|in der nähe)\b~iu',$title);
    if($learning){$matches[]='Kurse & Workshops';$seeking=true;}
    if($seeking&&$matches){
        $matches=array_values(array_unique($matches));
        return count($matches)===1?$matches[0]:true;
    }
    if($seeking&&preg_match('~\b(?:anbieter|dienstleister|fachbetriebe?|bogenparcours|parcours|reitställe|installateure)\b~iu',$title))return true;
    if(preg_match('~^wo (?:kann|können|lernt|lerne)\b~iu',$title)){
        foreach($terms as $term){
            if(preg_match('~(?:parcours|training|kurse?|lernen|vereine?|anlaufstellen|veranstaltungen|orte)~iu',(string)$term->name))return true;
        }
    }
    return null;
}
function hd003_market_target_v150830($post,$terms) {
    if(!($post instanceof WP_Post)||get_post_status($post->ID)!=='publish')return null;
    $intent=hd003_market_intent_v150830(get_the_title($post->ID),$terms);
    if($intent===null)return null;
    // Real published market root, independent of listing count.
    $page=get_page_by_path('anzeigenmarkt',OBJECT,'page');
    if(!($page instanceof WP_Post)||get_post_status($page->ID)!=='publish'||post_password_required($page))return null;
    $home=get_permalink($page->ID);
    $local=static function($url){
        return is_string($url)&&$url!==''&&in_array(wp_parse_url($url,PHP_URL_SCHEME),['http','https'],true)
          &&strcasecmp((string)wp_parse_url($url,PHP_URL_HOST),(string)wp_parse_url(home_url('/'),PHP_URL_HOST))===0;
    };
    if(!$local($home))return null;
    $fallback=['url'=>$home,'label'=>'Zum Anzeigenmarkt','kind'=>'root'];
    if($intent===true||!class_exists('Hobby_Depot_Profile_V150709'))return $fallback;
    // Existing market category owner, not a second category registry or lookup.
    $item=Hobby_Depot_Profile_V150709::market_notice_category_v150830($intent);
    if(!$item||!$local($item['url']))return $fallback;
    return ['url'=>$item['url'],'label'=>'Anzeigenmarkt: '.html_entity_decode($item['name'],ENT_QUOTES|ENT_HTML5,'UTF-8'),'kind'=>'category'];
}
function hd003_market_notice_v150830($target){
    if(!$target)return '';
    return '<nav class="hd-article-sidebar-card-v150804 hd-article-market-v150829" aria-label="Anzeigenmarkt"><h2>Anzeigenmarkt</h2><p>Weitere Möglichkeiten und Anbieter entdecken.</p><a class="hd-market-link-v150829" href="'.esc_url($target['url']).'"><img src="'.esc_url(plugin_dir_url(__DIR__).'__ORIGINAL_MARKET_HERO__').'" alt="" loading="lazy" decoding="async"><span>'.esc_html($target['label']).'</span></a></nav>';
}
