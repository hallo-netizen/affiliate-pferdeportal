
    public static function market_search_args_v150831($q,$category,$limit=8) {
        $args=['post_type'=>'hp_listing','post_status'=>'publish','has_password'=>false,'s'=>$q,'posts_per_page'=>$limit,'orderby'=>'relevance','order'=>'DESC','ignore_sticky_posts'=>true,'no_found_rows'=>true];
        if ($category) $args['tax_query']=[['taxonomy'=>'hp_listing_category','field'=>'term_id','terms'=>[$category],'include_children'=>true]];
        return $args;
    }

    private static function market_search_phrase_v150831($raw) {
        return is_string($raw) ? trim(sanitize_text_field(wp_unslash($raw))) : '';
    }

    public static function market_ajax_v150831() {
        if (!check_ajax_referer('hd_market_search_v150831','nonce',false)) { wp_send_json_error([],403); return; }
        $q=self::market_search_phrase_v150831($_POST['q']??'');
        $category=absint(is_scalar($_POST['category']??0)?($_POST['category']??0):0);
        if ($category && !term_exists($category,'hp_listing_category')) { wp_send_json_error([],400); return; }
        $length=function_exists('mb_strlen')?mb_strlen($q,'UTF-8'):strlen($q);
        $rows=[];
        if ($length>=2 && post_type_exists('hp_listing')) {
            $query=new WP_Query(self::market_search_args_v150831($q,$category));
            foreach ($query->posts as $post) {
                if (!($post instanceof WP_Post) || $post->post_type!=='hp_listing' || $post->post_status!=='publish' || $post->post_password!=='') continue;
                $url=get_permalink($post->ID);
                if ($url) $rows[]=['title'=>get_the_title($post->ID),'url'=>$url];
            }
        }
        $html='';
        if ($rows) {
            $html='<ul class="hd-market-suggest-list">';
            foreach ($rows as $row) $html.='<li><a href="'.esc_url($row['url']).'">'.esc_html($row['title']).'<span aria-hidden="true"> →</span></a></li>';
            $html.='</ul>';
        } else $html='<p>Keine passenden Anzeigen gefunden.</p>';
        wp_send_json_success(['html'=>$html,'count'=>count($rows)]);
    }

    public static function market_live_assets_v150831() {
        if (!self::is_hivepress_market_root_v150742() && !self::is_hivepress_market_category_v150798()) return;
        $url=plugin_dir_url(__DIR__). 'assets/';
        wp_enqueue_script('hd-market-live-v150831',$url.'hd-market-live-v150831.js',[],'1.50.831',true);
        wp_localize_script('hd-market-live-v150831','hdMarketAjax',['endpoint'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('hd_market_search_v150831')]);
        wp_register_style('hd-market-live-v150831',false,[],'1.50.831');
        wp_enqueue_style('hd-market-live-v150831');
        wp_add_inline_style('hd-market-live-v150831','.hd-market-suggest-v150831[hidden]{display:none!important}.hd-market-suggest-v150831{grid-column:1/-1;background:white;border:1px solid #d5dddd;border-radius:4px;padding:8px 14px;color:#17313c}.hd-market-suggest-v150831 p{margin:6px 0}.hd-market-suggest-list{list-style:none;padding:0;margin:0}.hd-market-suggest-list li+li{border-top:1px solid #e3e7e7}.hd-market-suggest-list a{display:flex;justify-content:space-between;padding:10px 0;color:#17313c}.hd-market-suggest-list a:focus-visible{outline:2px solid #00777d}');
    }

