
    public static function market_category_matches_v150832($q,$category=0,$limit=8) {
        $length=function_exists('mb_strlen')?mb_strlen($q,'UTF-8'):strlen($q);
        if ($length<2 || !taxonomy_exists('hp_listing_category')) return [];
        $args=['taxonomy'=>'hp_listing_category','hide_empty'=>false,'search'=>$q,'number'=>$limit,'orderby'=>'name','order'=>'ASC'];
        if ($category) $args['child_of']=$category;
        $terms=get_terms($args);
        if (is_wp_error($terms) || !is_array($terms)) return [];
        $rows=[];
        foreach ($terms as $term) {
            if (!($term instanceof WP_Term) || $term->taxonomy!=='hp_listing_category') continue;
            if ($category && !term_is_ancestor_of($category,$term->term_id,'hp_listing_category')) continue;
            $url=get_term_link($term);
            if (!is_wp_error($url) && is_string($url) && $url!=='') $rows[]=['title'=>$term->name,'url'=>$url];
        }
        return $rows;
    }

    private static function market_match_group_v150832($title,$rows) {
        if (!$rows) return '';
        $html='<p><strong>'.esc_html($title).'</strong></p><ul class="hd-market-suggest-list">';
        foreach ($rows as $row) $html.='<li><a href="'.esc_url($row['url']).'">'.esc_html($row['title']).'<span aria-hidden="true"> →</span></a></li>';
        return $html.'</ul>';
    }

    public static function render_market_search_categories_v150832() {
        if (is_admin() || ($_GET['hd_market_search']??null)!=='1' || ($_GET['post_type']??null)!=='hp_listing') return;
        $path=trim((string)wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/');
        $root=trim((string)wp_parse_url(self::hivepress_listings_url_v150742(),PHP_URL_PATH),'/');
        if ($root==='' || $path!==$root) return;
        $q=self::market_search_phrase_v150831($_GET['s']??'');
        $category=absint(is_scalar($_GET['_category']??0)?($_GET['_category']??0):0);
        if ($category && !term_exists($category,'hp_listing_category')) return;
        $rows=self::market_category_matches_v150832($q,$category,24);
        if ($rows) echo '<div class="hd-market-shell-v150743"><section class="hd-market-suggest-v150831" aria-label="Passende Anzeigenmarktkategorien">'.self::market_match_group_v150832('Passende Kategorien',$rows).'</section></div>';
    }

