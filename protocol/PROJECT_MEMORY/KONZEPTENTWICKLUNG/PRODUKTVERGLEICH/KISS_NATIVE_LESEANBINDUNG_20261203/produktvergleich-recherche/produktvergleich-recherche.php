<?php
/**
 * Plugin Name: Produktvergleich
 * Description: Wiederverwendbare Produktgruppen-, Modell- und Bedarfsrecherche für Hab & Bewahr. Keine Artikelproduktion, keine Änderungen an anderen Plugins.
 * Version: 0.7.0-dev
 * Requires at least: 6.4
 * Requires PHP: 8.0
 */
if (!defined('ABSPATH')) { exit; }
final class PV_Research_Pilot {
    const KEY = 'pv_research_pilot_hab_v1';
    const MARKET_KEY = 'pv_research_pilot_hab_market_v1';
    const GROUP_KEY = 'pv_research_pilot_hab_groups_v1';
    const HOST = 'hab-und-bewahr.de';
    const MAX_BYTES = 65536;
    const IDEAS = '/v3/dataforseo_labs/google/keyword_ideas/live';
    const OVERVIEW = '/v3/dataforseo_labs/google/keyword_overview/live';
    public static function boot(): void {
        // No data access on visitor requests. Native REST auth handles this one read route.
        add_action('rest_api_init', [self::class,'packageRoute']);
        if (!is_admin()) return;
        require_once __DIR__.'/workspace.php';
        add_action('admin_menu', [self::class,'menu']);
        add_action('admin_post_pv_research_export', [self::class,'download']);
        add_action('admin_post_pv_inspection_export', [self::class,'inspection']);
        add_action('admin_post_pv_market_export', [self::class,'marketExport']);
        add_action('admin_post_pv_group_export', [self::class,'groupExport']);
        add_action('admin_post_pv_workspace', [PV_Workspace::class,'handle']);
        add_action('admin_post_pv_workspace_export', [PV_Workspace::class,'download']);
    }
    public static function packageRoute(): void {
        register_rest_route('produktvergleich/v1','/fachpaket/(?P<group>g_[0-9a-f]{24})',[
            'methods'=>'GET','permission_callback'=>[self::class,'packagePermission'],
            'callback'=>[self::class,'readPackage']]);
    }
    public static function packagePermission(): bool {
        // No account or capability is created by this plugin. A narrowly scoped
        // native WordPress service account must be explicitly configured first.
        return is_ssl()&&self::allowed()&&current_user_can('pv_read_approved_packages');
    }
    public static function readPackage($request) {
        require_once __DIR__.'/workspace.php';
        try {
            $gid=$request['group'];
            [$s]=PV_Workspace::read();
            $item=PV_Workspace::editorialPreparation($s,$gid)[$gid]??null;
            if(!is_array($item)||!isset($item['packet_json']))return new WP_Error('pv_package_missing','Fachpaket nicht vorhanden.',['status'=>404]);
            // Consume the existing decision only. Never release a preview here.
            if(($item['handoff_allowed']??false)!==true)return new WP_Error('pv_package_held','Fachpaket nicht freigegeben.',['status'=>409]);
            $raw=$item['packet_json'];
            if(strlen($raw)>131072)return new WP_Error('pv_package_too_large','Fachpaket zu groß.',['status'=>413]);
            $response=new WP_REST_Response(['contract'=>'PV_WORKSPACE_EXPORT_V1','context'=>PV_Workspace::CTX,
                'editorial_preparation'=>[$gid=>['packet_json'=>$raw]],'publish_allowed'=>false],200);
            $response->header('Cache-Control','private, no-store');return $response;
        }catch(Throwable $e){return new WP_Error('pv_package_unavailable','Fachpaket nicht verfügbar.',['status'=>503]);}
    }
    public static function allowed(): bool { return strtolower(preg_replace('/^www\./i','',(string)wp_parse_url(home_url(),PHP_URL_HOST))) === self::HOST; }
    public static function menu(): void { add_menu_page('Produktvergleich – Recherche','Produktvergleich','manage_options','pv-research-pilot',[self::class,'page'],'dashicons-chart-bar'); }
    private static function authorize(string $action): void {
        if (!current_user_can('manage_options') || !self::allowed()) wp_die('Nicht freigegeben.', '', ['response'=>403]);
        check_admin_referer($action);
    }
    public static function credentials(): array {
        // Only the existing read-only credential resolver; never save, migrate or run its research.
        if (!is_callable(['PSTE_Credentials','resolve'])) throw new RuntimeException('ZUGANG_NICHT_VERFUEGBAR');
        try { $c=PSTE_Credentials::resolve(); } catch (Throwable $e) { throw new RuntimeException('ZUGANG_NICHT_LESBAR'); }
        if (!is_array($c)||!is_string($c['login']??null)||!is_string($c['password']??null)||$c['login']===''||$c['password']===''||strlen($c['login'])>255||strlen($c['password'])>1024) throw new RuntimeException('ZUGANG_NICHT_VERFUEGBAR');
        return $c;
    }
    public static function read(string $key=self::KEY): ?array {
        if(!in_array($key,[self::KEY,self::MARKET_KEY,self::GROUP_KEY],true))throw new RuntimeException('SPEICHERKEY_UNGUELTIG');
        global $wpdb;
        $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",$key));
        if ($wpdb->last_error) throw new RuntimeException('SPEICHER_LESEN_FEHLER');
        if ($raw===null) return null;
        $s=json_decode($raw,true);
        if (!is_array($s)||($s['contract']??'')!==match($key){self::KEY=>'PV_RESEARCH_PILOT_V1',self::MARKET_KEY=>'PV_MARKET_SUPPLEMENT_V1',self::GROUP_KEY=>'PV_GROUP_BATCH_RECEIPT_V1'}||strlen($raw)>($key===self::MARKET_KEY?16384:self::MAX_BYTES)) throw new RuntimeException('SPEICHER_UNGUELTIG');
        return $s;
    }
    private static function encode(array $s): string {
        $v=json_encode($s,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        if(strlen($v)>(($s['contract']??'')==='PV_MARKET_SUPPLEMENT_V1'?16384:self::MAX_BYTES)) throw new RuntimeException('SPEICHERGRENZE');
        return $v;
    }
    private static function normalize(string $s): string {
        $s=trim(preg_replace('/\s+/u',' ',$s)??'');
        return function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower($s);
    }
    private static function number($v): ?float { return is_numeric($v)&&is_finite((float)$v)&&(float)$v>=0?(float)$v:null; }
    private static function short($v,int $n=120): ?string { return is_string($v)&&strlen($v)<=$n&&!preg_match('/[\x00-\x1f\x7f]/',$v)?$v:null; }
    public static function compact(array $item,string $source): array {
        $kw=self::short($item['keyword']??null,250);
        if($kw===null||self::normalize($kw)==='') throw new RuntimeException('ANBIETER_KEYWORD_UNGUELTIG');
        $info=$item['keyword_info']??[]; $props=$item['keyword_properties']??[]; $intent=$item['search_intent_info']??[];
        if(!is_array($info)||!is_array($props)||!is_array($intent)) throw new RuntimeException('ANBIETER_FORMAT_UNGUELTIG');
        $months=[];foreach(array_slice((array)($info['monthly_searches']??[]),0,12) as $m) {
            if(is_array($m)&&is_int($m['year']??null)&&is_int($m['month']??null)&&$m['month']>=1&&$m['month']<=12) $months[]=['year'=>$m['year'],'month'=>$m['month'],'volume'=>self::number($m['search_volume']??null)];
        }
        return ['keyword'=>$kw,'search_volume'=>self::number($info['search_volume']??null),'cpc'=>self::number($info['cpc']??null),'ads_competition'=>self::number($info['competition']??null),'keyword_difficulty'=>self::number($props['keyword_difficulty']??null),'intent'=>self::short($intent['main_intent']??null,30),'metrics_updated'=>self::short($info['last_updated_time']??null,60),'monthly_searches'=>$months,'source'=>$source];
    }
    public static function decode(string $body,int $limit,string $source): array {
        if(strlen($body)>1048576) throw new RuntimeException('ANTWORT_ZU_GROSS');
        $j=json_decode($body,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($j)||($j['status_code']??0)!==20000||!is_array($j['tasks']??null)||count($j['tasks'])!==1) throw new RuntimeException('ANBIETER_AUFGABE_UNKLAR');
        $t=$j['tasks'][0];$cost=self::number($t['cost']??null);
        if(($t['status_code']??0)!==20000||$cost===null||!is_array($t['result']??null)||count($t['result'])!==1) throw new RuntimeException('ANBIETER_ERGEBNIS_UNKLAR');
        $result=$t['result'][0];$items=$result['items']??null;
        if($items===null&&($result['items_count']??null)===0) $items=[];
        if(!is_array($items)||count($items)>$limit) throw new RuntimeException('ANBIETER_MENGENGRENZE');
        $rows=[];foreach($items as $item){if(!is_array($item))throw new RuntimeException('ANBIETER_FORMAT_UNGUELTIG');$rows[]=self::compact($item,$source);}
        return ['task_id'=>self::short($t['id']??null,80),'cost_usd'=>$cost,'rows'=>$rows];
    }
    public static function request(string $endpoint,array $params,array $c,int $limit,string $source): array {
        if(!in_array($endpoint,[self::IDEAS,self::OVERVIEW],true)||$limit<1||$limit>60)throw new RuntimeException('ABRUF_UNGUELTIG');
        $r=wp_remote_post('https://api.dataforseo.com'.$endpoint,['headers'=>['Authorization'=>'Basic '.base64_encode($c['login'].':'.$c['password']),'Content-Type'=>'application/json'],'body'=>json_encode([$params],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'timeout'=>12,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>1048576]);
        if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200) throw new RuntimeException('ABRUFSTATUS_UNKLAR');
        return self::decode(wp_remote_retrieve_body($r),$limit,$source);
    }
    public static function page(): void {
        if(!current_user_can('manage_options'))return;
        echo '<div class="wrap"><h1>Produktvergleich</h1>';
        if(!self::allowed()){echo '<p>Diese Version ist nur für Hab &amp; Bewahr freigegeben.</p></div>';return;}
        try{PV_Workspace::page();}catch(Throwable $e){echo '<p>Die gespeicherten Daten konnten nicht gelesen werden. Es wurde keine Recherche gestartet.</p>';}
        echo '</div>';
    }
    public static function marketExport(): void {
        self::authorize('pv_market_export');$s=self::read(self::MARKET_KEY);if($s===null)wp_die('Kein Ergänzungsbericht.');
        nocache_headers();header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="Hab-und-Bewahr-Produktvergleich-Ergaenzungsbericht.json"');echo self::encode($s);exit;
    }
    public static function groupExport(): void {
        self::authorize('pv_group_export');$s=self::read(self::GROUP_KEY);if($s===null)wp_die('Kein Gruppenbericht.');
        nocache_headers();header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="Hab-und-Bewahr-Produktvergleich-Gruppenbericht.json"');echo self::encode($s);exit;
    }
    public static function inspection(): void {
        self::authorize('pv_inspection_export');
        $s=self::read();if($s===null||($s['status']??'')!=='ERLEDIGT')wp_die('Kein abgeschlossener Bericht.');
        require_once __DIR__.'/inspection.php';
        try{$summary=json_decode(file_get_contents(__DIR__.'/data/analysis-summary.json'),true,64,JSON_THROW_ON_ERROR);$result=PV_Inspection::collect($s,$summary);$out=json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);if(strlen($out)>131072)throw new RuntimeException('BERICHT_ZU_GROSS');}catch(Throwable $e){wp_die('Anschlussbericht konnte nicht erstellt werden. Keine neue Recherche ausgelöst.');}
        nocache_headers();header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="Hab-und-Bewahr-Produktvergleich-Anschlussbericht.json"');echo $out;exit;
    }
    public static function download(): void {
        self::authorize('pv_research_export');$s=self::read();if($s===null)wp_die('Noch kein Ergebnis.');
        nocache_headers();header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="Hab-und-Bewahr-Produktvergleich-Recherchepilot.json"');echo self::encode($s);exit;
    }
}
PV_Research_Pilot::boot();
