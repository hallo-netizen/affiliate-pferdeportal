<?php
/**
 * Plugin Name: Produktvergleich – Recherchepilot
 * Description: Begrenzte DataForSEO-Nachfragestichprobe für Hab & Bewahr. Keine Artikelproduktion, keine Änderungen an anderen Plugins.
 * Version: 0.4.0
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
    const LIMIT = 50;
    const IDEAS = '/v3/dataforseo_labs/google/keyword_ideas/live';
    const OVERVIEW = '/v3/dataforseo_labs/google/keyword_overview/live';
    const SEEDS = ['akku überwachungskamera außen','überwachungskamera außen ohne abo','akku überwachungskamera vergleich'];
    const TERMS = ['tapo c425','reolink argus 3 pro','eufy solocam s340','tapo c425 vs reolink argus 3 pro','reolink argus 3 pro vs eufy solocam s340','akku überwachungskamera außen vergleich','akku überwachungskamera außen ohne abo','akku überwachungskamera außen mit solar','akku überwachungskamera außen mit lokaler speicherung','akku überwachungskamera außen nachts','akku überwachungskamera außen lange akkulaufzeit','akku überwachungskamera außen kaufen'];
    public static function boot(): void {
        if (!is_admin()) return;
        add_action('admin_menu', [self::class,'menu']);
        add_action('admin_post_pv_research_run', [self::class,'handle']);
        add_action('admin_post_pv_research_export', [self::class,'download']);
        add_action('admin_post_pv_inspection_export', [self::class,'inspection']);
        add_action('admin_post_pv_market_run', [self::class,'marketHandle']);
        add_action('admin_post_pv_market_export', [self::class,'marketExport']);
        add_action('admin_post_pv_group_run', [self::class,'groupHandle']);
        add_action('admin_post_pv_group_export', [self::class,'groupExport']);
    }
    public static function allowed(): bool { return strtolower(preg_replace('/^www\./i','',(string)wp_parse_url(home_url(),PHP_URL_HOST))) === self::HOST; }
    public static function menu(): void { add_menu_page('Produktvergleich – Recherchepilot','Produktvergleich','manage_options','pv-research-pilot',[self::class,'page'],'dashicons-chart-bar'); }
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
    private static function reserve(array $s,string $key=self::KEY): bool {
        global $wpdb;
        // Atomic insert; a duplicate request cannot reserve or overwrite the one existing row.
        $n=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",$key,self::encode($s)));
        if ($n===false||$wpdb->last_error) throw new RuntimeException('SPEICHER_RESERVIERUNG_FEHLER');
        return $n===1;
    }
    private static function save(array $old,array $new,string $key=self::KEY): void {
        global $wpdb;
        $n=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",self::encode($new),$key,self::encode($old)));
        if ($n!==1||$wpdb->last_error) throw new RuntimeException('SPEICHER_AKTUALISIERUNG_FEHLER');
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
    private static function request(string $endpoint,array $params,array $c,int $limit,string $source): array {
        $r=wp_remote_post('https://api.dataforseo.com'.$endpoint,['headers'=>['Authorization'=>'Basic '.base64_encode($c['login'].':'.$c['password']),'Content-Type'=>'application/json'],'body'=>json_encode([$params],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'timeout'=>12,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>1048576]);
        if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200) throw new RuntimeException('ABRUFSTATUS_UNKLAR');
        return self::decode(wp_remote_retrieve_body($r),$limit,$source);
    }
    public static function missing(array $rows): array {
        $seen=[];foreach($rows as $r)if($r['search_volume']!==null&&$r['intent']!==null&&$r['keyword_difficulty']!==null)$seen[self::normalize($r['keyword'])]=true;
        return array_values(array_filter(self::TERMS,static fn($k)=>!isset($seen[self::normalize($k)])));
    }
    public static function run(bool $approved): string {
        if(!self::allowed()||!$approved) return 'NICHT_FREIGEGEBEN';
        if(self::read()!==null) return 'BEREITS_GESTARTET';
        $c=self::credentials();
        $s=['contract'=>'PV_RESEARCH_PILOT_V1','version'=>'0.1.0','portal'=>'hab_und_bewahr','group'=>'Akku-Außenüberwachungskameras','location'=>'Germany','language'=>'German','status'=>'RESERVIERT','created_utc'=>gmdate('c'),'planned_max_requests'=>2,'estimated_max_usd'=>0.03144,'requests'=>[],'model_sources'=>['Tapo C425'=>'https://www.tp-link.com/de/home-networking/cloud-camera/tapo-c425/','Reolink Argus 3 Pro'=>'https://reolink.com/de/product/argus-3-pro/','eufy SoloCam S340'=>'https://de.eufy.com/products/t81703w1']];
        if(!self::reserve($s)) return 'BEREITS_GESTARTET';
        $common=['location_name'=>'Germany','language_name'=>'German','include_serp_info'=>false,'include_clickstream_data'=>false];
        $plan=[['endpoint'=>self::IDEAS,'params'=>$common+['keywords'=>self::SEEDS,'limit'=>self::LIMIT],'limit'=>self::LIMIT,'source'=>'keyword_ideas']];
        foreach($plan as $p) {
            $next=$s;$next['status']='ABRUF_UNKLAR';$next['requests'][]=['source'=>$p['source'],'params'=>$p['params'],'status'=>'RESERVIERT'];self::save($s,$next);$s=$next;$idx=count($s['requests'])-1;
            try{$out=self::request($p['endpoint'],$p['params'],$c,$p['limit'],$p['source']);}catch(Throwable $e){$next=$s;$next['requests'][$idx]['status']='ABRUF_UNKLAR';$next['status']='ABRUF_UNKLAR';$next['error']='Keine automatische Wiederholung; Anbieterstatus prüfen.';self::save($s,$next);return $next['status'];}
            $next=$s;$next['requests'][$idx]=array_merge($next['requests'][$idx],$out,['status'=>'ERHALTEN']);$next['status']='TEILERGEBNIS';self::save($s,$next);$s=$next;
        }
        $missing=self::missing($s['requests'][0]['rows']);
        if($missing!==[]){
            // No second request after unexpected pricing or unresolved first request.
            if($s['requests'][0]['cost_usd']>0.018001){$next=$s;$next['status']='KOSTEN_ABWEICHUNG';self::save($s,$next);return $next['status'];}
            $params=$common+['keywords'=>$missing];$next=$s;$next['status']='ABRUF_UNKLAR';$next['requests'][]=['source'=>'keyword_overview','params'=>$params,'status'=>'RESERVIERT'];self::save($s,$next);$s=$next;
            try{$out=self::request(self::OVERVIEW,$params,$c,count($missing),'keyword_overview');}catch(Throwable $e){$next=$s;$next['error']='Keine automatische Wiederholung; Anbieterstatus prüfen.';self::save($s,$next);return $next['status'];}
            $next=$s;$next['requests'][1]=array_merge($next['requests'][1],$out,['status'=>'ERHALTEN']);$next['status']='TEILERGEBNIS';self::save($s,$next);$s=$next;
        }
        $next=$s;$next['status']='ERLEDIGT';$next['completed_utc']=gmdate('c');$next['actual_cost_usd']=array_sum(array_column($s['requests'],'cost_usd'));if($next['actual_cost_usd']>0.031441)$next['status']='KOSTEN_ABWEICHUNG';self::save($s,$next);return $next['status'];
    }
    public static function handle(): void {
        self::authorize('pv_research_run');
        if(($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('POST erforderlich.');
        try { self::run(isset($_POST['approved'])&&$_POST['approved']==='1'); } catch(Throwable $e) { wp_die('Recherche konnte nicht abgeschlossen werden. Bitte Status prüfen; nicht erneut bestellen.'); }
        wp_safe_redirect(admin_url('admin.php?page=pv-research-pilot'));exit;
    }
    public static function page(): void {
        if(!current_user_can('manage_options'))return;
        echo '<div class="wrap"><h1>Produktvergleich – Recherchepilot 0.4.0</h1>';
        if(!self::allowed()){echo '<p>Diese Pilotphase ist nur für Hab &amp; Bewahr freigegeben.</p></div>';return;}
        try{$s=self::read();}catch(Throwable $e){echo '<p>Der gespeicherte Status konnte nicht gelesen werden. Keine neue Abfrage.</p></div>';return;}
        echo '<p>Einmalige Nachfrageprobe: Akku-Außenüberwachungskameras. Keine Artikel, keine Cronjobs, keine Änderung an anderen Plugins.</p>';
        if($s===null){
            try{self::credentials();$ready=true;}catch(Throwable $e){$ready=false;}
            echo '<p>DataForSEO-Zugang aus der bestehenden WordPress-Konfiguration: '.($ready?'verfügbar':'nicht lesbar').'.</p>';
            if($ready){echo '<p>Bis zu zwei Abfragen, 50 Ideen und 12 konkrete Suchbegriffe. Erwartete Höchstkosten: 0,032 US-Dollar nach dokumentiertem Tarif; keine Preisgarantie.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="pv_research_run">';wp_nonce_field('pv_research_run');echo '<p><label><input type="checkbox" required name="approved" value="1"> Ich bestätige die einmalige kostenpflichtige Stichprobe.</label></p>';submit_button('Recherche starten');echo '</form>';}
        }else{
            echo '<p>Status: <strong>'.esc_html($s['status']).'</strong></p><p>Gespeicherte Abfragen: '.count($s['requests']).'. Keine erneute Bestellung möglich.</p>';
            if($s['status']!=='ERLEDIGT')echo '<p>Bei Unterbrechung oder Preisabweichung den Bericht herunterladen. Keine automatische Wiederholung.</p>';
            echo '<p><a class="button button-primary" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=pv_research_export'),'pv_research_export')).'">Ergebnis herunterladen</a></p>';
            if(($s['status']??'')==='ERLEDIGT')echo '<p><a class="button button-primary" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=pv_inspection_export'),'pv_inspection_export')).'">Auswertung und Anschlussbericht herunterladen</a></p><p>Kostenfrei. Bestehende Recherche wird wiederverwendet; keine Artikel oder Pluginänderungen.</p>';
            if(($s['status']??'')==='ERLEDIGT'){self::marketPanel($s);self::groupPanel($s);}
        }echo '</div>';
    }
    private static function marketPlan(array $base): array {
        $p=json_decode(file_get_contents(__DIR__.'/data/market-plan.json'),true,64,JSON_THROW_ON_ERROR);
        if(($base['status']??null)!=='ERLEDIGT'||!hash_equals($p['report_sha256'],hash('sha256',self::encode($base)))||($p['status']??null)!=='PLANNED_NOT_DISPATCHED'||count($p['keywords'])<1||count($p['keywords'])>12||$p['estimated_max_micros']!==12000+120*count($p['keywords'])||$p['estimated_max_micros']>15000)throw new RuntimeException('PLAN_NICHT_PASSEND');
        return $p;
    }
    public static function marketRun(bool $approved): string {
        if(!self::allowed()||!$approved)return 'NICHT_FREIGEGEBEN';
        if(self::read(self::MARKET_KEY)!==null)return 'BEREITS_GESTARTET';
        $base=self::read();if($base===null)throw new RuntimeException('ORIGINAL_FEHLT');$p=self::marketPlan($base);
        $c=self::credentials();$params=['location_name'=>'Germany','language_name'=>'German','include_serp_info'=>false,'include_clickstream_data'=>false,'keywords'=>$p['keywords']];
        $s=['contract'=>'PV_MARKET_SUPPLEMENT_V1','status'=>'ABRUF_UNKLAR','report_sha256'=>$p['report_sha256'],'created_utc'=>gmdate('c'),'estimated_max_micros'=>$p['estimated_max_micros'],'request'=>['source'=>'keyword_overview','status'=>'RESERVIERT','params'=>$params],'publish_allowed'=>false];
        if(!self::reserve($s,self::MARKET_KEY))return 'BEREITS_GESTARTET';
        try{$out=self::request(self::OVERVIEW,$params,$c,count($p['keywords']),'keyword_overview');}catch(Throwable $e){return 'ABRUF_UNKLAR';}
        $next=$s;$next['request']=array_merge($s['request'],$out,['status'=>'ERHALTEN']);$next['completed_utc']=gmdate('c');$next['status']='ERLEDIGT';
        if($out['cost_usd']>($p['estimated_max_micros']/1000000+0.000001)){$next['status']='KOSTEN_ABWEICHUNG';}
        else{
            try{
                require_once __DIR__.'/demand.php';$profile=json_decode(file_get_contents(__DIR__.'/data/market-profile.json'),true,64,JSON_THROW_ON_ERROR);
                $e=PV_Demand_Evidence::evaluate($base,$profile,$next);$next['new_signals']=[];
                foreach($e['signals'] as $id=>$signal){if($signal['type']!=='model')continue;foreach($signal['terms'] as $term){if(in_array($term['keyword'],$p['keywords'],true)){$next['new_signals'][$id]=['state'=>$term['state'],'keyword'=>$term['keyword'],'volume'=>$term['volume']];}}}
                $next['total_cost_usd']=$e['cost_usd'];
            }catch(Throwable $e){$next['status']='AUSWERTUNG_OFFEN';}
        }
        self::save($s,$next,self::MARKET_KEY);return $next['status'];
    }
    public static function marketHandle(): void {
        self::authorize('pv_market_run');if(($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('POST erforderlich.');
        try{self::marketRun(isset($_POST['approved'])&&$_POST['approved']==='1');}catch(Throwable $e){wp_die('Ergänzung nicht möglich. Kein erneuter Abruf.');}
        wp_safe_redirect(admin_url('admin.php?page=pv-research-pilot'));exit;
    }
    private static function marketPanel(array $base): void {
        echo '<hr><h2>Weitere Modellkandidaten</h2>';
        try{$p=self::marketPlan($base);$s=self::read(self::MARKET_KEY);}catch(Throwable $e){echo '<p>Ergänzung für diesen Originalbericht nicht freigegeben.</p>';return;}
        if($s===null){echo '<p>Einmalige Ergänzung der bisherigen Recherche: '.esc_html(implode(', ',$p['keywords'])).'. Erwartete Höchstkosten: '.esc_html(number_format($p['estimated_max_micros']/1000000,5,',','.')).' US-Dollar nach dokumentiertem Tarif. Keine Preisgarantie.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="pv_market_run">';wp_nonce_field('pv_market_run');echo '<p><label><input type="checkbox" required name="approved" value="1"> Ich bestätige diesen einmaligen kostenpflichtigen Abruf.</label></p>';submit_button('Modellnachfrage ergänzen');echo '</form>';}
        else{echo '<p>Status: '.esc_html($s['status']).'. Keine Wiederholung möglich.</p><p><a class="button button-primary" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=pv_market_export'),'pv_market_export')).'">Ergänzungsbericht herunterladen</a></p>';}
    }
    public static function marketExport(): void {
        self::authorize('pv_market_export');$s=self::read(self::MARKET_KEY);if($s===null)wp_die('Kein Ergänzungsbericht.');
        nocache_headers();header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="Hab-und-Bewahr-Produktvergleich-Ergaenzungsbericht.json"');echo self::encode($s);exit;
    }
    private static function groupConfig(array $base,array $supp): array {
        $binding=json_decode(file_get_contents(__DIR__.'/data/group-plan.json'),true,64,JSON_THROW_ON_ERROR);
        $p=$binding['plan']??[];
        if(($base['status']??null)!=='ERLEDIGT'||($supp['status']??null)!=='ERLEDIGT'||($binding['contract']??null)!=='PV_GROUP_PLAN_BINDING_V1'||!hash_equals((string)($binding['original_sha256']??''),hash('sha256',self::encode($base)))||!hash_equals((string)($binding['supplement_sha256']??''),hash('sha256',self::encode($supp)))||($p['contract']??null)!=='PV_GROUP_BATCH_PLAN_V1'||($p['status']??null)!=='PLANNED_NOT_DISPATCHED'||($p['context']??null)!==['portal'=>'hab_und_bewahr','location'=>'Germany','language'=>'German']||count($p['keywords']??[])<1||count($p['keywords'])>60||$p['estimated_max_micros']!==12000+120*count($p['keywords'])||$p['estimated_max_micros']>15000)throw new RuntimeException('GRUPPENPLAN_NICHT_PASSEND');
        $profiles=json_decode(file_get_contents(__DIR__.'/data/hab-group-profiles.json'),true,64,JSON_THROW_ON_ERROR);
        $knowledgeRaw=file_get_contents(__DIR__.'/data/hab-group-knowledge.json');if(!is_string($knowledgeRaw)||!hash_equals((string)($binding['knowledge_sha256']??''),hash('sha256',$knowledgeRaw)))throw new RuntimeException('GRUPPENWISSEN_NICHT_PASSEND');
        $knowledge=json_decode($knowledgeRaw,true,64,JSON_THROW_ON_ERROR);
        foreach($p['groups'] as $name=>$g){
            if(!isset($profiles[$name],$knowledge[$name])||!hash_equals($g['profile_sha256'],hash('sha256',json_encode($profiles[$name],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))))throw new RuntimeException('GRUPPENPROFIL_NICHT_PASSEND');
            $date=$knowledge[$name]['knowledge']['checked_on']??'';$checked=strtotime($date.'T00:00:00Z');
            // A stale or future manufacturer dossier must be reviewed before buying a new demand sample.
            if($checked===false||$checked>time()||time()-$checked>180*86400)throw new RuntimeException('PRODUKTWISSEN_PRUEFEN');
        }
        return [$p,$profiles,$knowledge];
    }
    public static function groupRun(bool $approved): string {
        if(!self::allowed()||!$approved)return 'NICHT_FREIGEGEBEN';
        if(self::read(self::GROUP_KEY)!==null)return 'BEREITS_GESTARTET';
        $base=self::read();$supp=self::read(self::MARKET_KEY);
        if($base===null||$supp===null)throw new RuntimeException('VORHANDENE_RECHERCHE_FEHLT');
        [$p,$profiles,$knowledge]=self::groupConfig($base,$supp);
        $c=self::credentials();$params=['location_name'=>'Germany','language_name'=>'German','include_serp_info'=>false,'include_clickstream_data'=>false,'keywords'=>$p['keywords']];
        $s=['contract'=>'PV_GROUP_BATCH_RECEIPT_V1','status'=>'ABRUF_UNKLAR','plan_sha256'=>hash('sha256',json_encode($p,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)),'created_utc'=>gmdate('c'),'original_sha256'=>hash('sha256',self::encode($base)),'supplement_sha256'=>hash('sha256',self::encode($supp)),'estimated_max_micros'=>$p['estimated_max_micros'],'request'=>['source'=>'keyword_overview','status'=>'RESERVIERT','params'=>$params],'publish_allowed'=>false];
        if(!self::reserve($s,self::GROUP_KEY))return 'BEREITS_GESTARTET';
        try{$out=self::request(self::OVERVIEW,$params,$c,count($p['keywords']),'keyword_overview');}catch(Throwable $e){return 'ABRUF_UNKLAR';}
        $next=$s;$next['request']=array_merge($s['request'],$out,['status'=>'ERHALTEN']);$next['completed_utc']=gmdate('c');$next['status']='ERLEDIGT';
        if(round($out['cost_usd']*1000000)>$p['estimated_max_micros'])$next['status']='KOSTEN_ABWEICHUNG';
        else{
            try{
                require_once __DIR__.'/demand.php';require_once __DIR__.'/identity.php';require_once __DIR__.'/comparison.php';
                $e=PV_Demand_Evidence::evaluateGroupBatch($p,$profiles,$next);$next['groups']=[];
                foreach($e['groups'] as $name=>$evidence){
                    try{
                    $k=$knowledge[$name];$id=PV_Identity::prepare($k['knowledge'],$k['knowledge']['checked_on']);
                    $d=PV_Comparison::draft($evidence,$k['knowledge'],$k['criteria'],$id);
                    // Store compact decision/evidence references only, not copies of raw monthly rows or product facts.
                    $signals=[];foreach($evidence['signals'] as $signalId=>$signal){$signals[$signalId]=['type'=>$signal['type'],'scope'=>$signal['scope'],'volume'=>$signal['max_observed_volume'],'states'=>array_column($signal['terms'],'state','keyword')];}
                    $next['groups'][$name]=['signals'=>$signals,'market_sample'=>$evidence['market_sample'],'comparison_status'=>$d['status'],'selected_ids'=>array_keys($d['products']),'unresolved'=>$d['unresolved'],'recommendations'=>$d['recommendations'],'identity_status'=>array_map(static fn($v)=>$v['identity_state'],$id['products']),'publish_allowed'=>false];
                    }catch(Throwable $ex){$next['groups'][$name]=['comparison_status'=>'GROUP_REVIEW_REQUIRED','publish_allowed'=>false];$next['status']='TEILWEISE';}
                }
                $next['total_cost_usd']=(float)$supp['total_cost_usd']+$e['cost_usd'];
            }catch(Throwable $ex){unset($next['groups']);$next['status']='AUSWERTUNG_OFFEN';}
        }
        // If a valid provider response exceeds the local storage bound, retain a small receipt and block repeat.
        try{self::encode($next);}catch(RuntimeException $ex){$next=$s;$next['status']='ERGEBNIS_ZU_GROSS';$next['completed_utc']=gmdate('c');$next['request']['cost_usd']=$out['cost_usd'];$next['request']['task_id']=$out['task_id'];}
        self::save($s,$next,self::GROUP_KEY);return $next['status'];
    }
    public static function groupHandle(): void {
        self::authorize('pv_group_run');if(($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('POST erforderlich.');
        try{self::groupRun(isset($_POST['approved'])&&$_POST['approved']==='1');}catch(Throwable $e){wp_die('Gruppenrecherche nicht möglich. Kein erneuter Abruf.');}
        wp_safe_redirect(admin_url('admin.php?page=pv-research-pilot'));exit;
    }
    private static function groupPanel(array $base): void {
        echo '<hr><h2>Weitere Produktgruppen</h2>';
        try{$s=self::read(self::GROUP_KEY);$supp=self::read(self::MARKET_KEY);}catch(Throwable $e){echo '<p>Gespeicherter Gruppenbericht nicht lesbar.</p>';return;}
        if($s!==null){echo '<p>Status: '.esc_html($s['status']).'. Keine Wiederholung möglich.</p><p><a class="button button-primary" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=pv_group_export'),'pv_group_export')).'">Gruppenbericht herunterladen</a></p>';return;}
        if($supp===null||($supp['status']??null)!=='ERLEDIGT'){echo '<p>Vorhandene Kamerarecherche zuerst vollständig abschließen.</p>';return;}
        try{[$p]=self::groupConfig($base,$supp);}catch(Throwable $e){echo '<p>Gruppenplan noch nicht freigegeben. Keine Bestellung.</p>';return;}
        echo '<p>Ein gemeinsamer Abruf für '.esc_html(implode(', ',array_keys($p['groups']))).'. '.count($p['keywords']).' neue Suchbegriffe. Erwartete Höchstkosten: '.esc_html(number_format($p['estimated_max_micros']/1000000,5,',','.')).' US-Dollar nach dokumentiertem Tarif (keine Preisgarantie). Bisherige Daten bleiben erhalten.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="pv_group_run">';wp_nonce_field('pv_group_run');echo '<p><label><input type="checkbox" required name="approved" value="1"> Ich bestätige diesen einmaligen kostenpflichtigen Abruf.</label></p>';submit_button('Produktgruppen gemeinsam recherchieren');echo '</form>';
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
