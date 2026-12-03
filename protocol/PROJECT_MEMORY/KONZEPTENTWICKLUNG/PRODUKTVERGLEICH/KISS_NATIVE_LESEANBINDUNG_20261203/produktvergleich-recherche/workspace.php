<?php
/** Reusable research workspace. All paid requests go through the existing provider client. */
if(!defined('ABSPATH'))exit;
require_once __DIR__.'/demand.php';
require_once __DIR__.'/identity.php';
require_once __DIR__.'/comparison.php';
final class PV_Workspace {
    const KEY='pv_research_workspace_hab_v1';
    const CONTRACT='PV_RESEARCH_WORKSPACE_V1';
    const MAX_BYTES=1048576;
    const MAX_GROUPS=100;
    const MAX_TERMS=1200;
    const MAX_ROW=2300;
    const MAX_DISCOVERIES=100;
    const MAX_ARCHIVE_MARKERS=10000;
    const FRESH_DAYS=30;
    const CTX=['portal'=>'hab_und_bewahr','location'=>'Germany','language'=>'German'];
    private static function fail(string $s): void {throw new RuntimeException($s);}
    private static function authorized(): bool {return is_admin()&&current_user_can('manage_options')&&PV_Research_Pilot::allowed();}
    private static function json($v): string {return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
    private static function hash($v): string {return hash('sha256',self::json($v));}
    private static function key(string $s): string {
        return strtolower(strtr(trim(preg_replace('/\s+/u',' ',$s)??''),['Ä'=>'ä','Ö'=>'ö','Ü'=>'ü','ẞ'=>'ß']));
    }
    private static function word($v,int $limit=80): string {
        if(!is_string($v)||strlen($v)>4*$limit||preg_match('/[\x00-\x1f\x7f]/',$v)||!preg_match('//u',$v))self::fail('TEXT_UNGUELTIG');
        $s=self::key($v);if($s===''||preg_match_all('/./us',$s)>$limit||count(explode(' ',$s))>10)self::fail('TEXT_UNGUELTIG');return $s;
    }
    private static function groupId(string $name): string {return 'g_'.substr(hash('sha256',self::key($name)),0,24);}
    private static function file(string $name): array {static $files=[];return $files[$name]??=json_decode(file_get_contents(__DIR__.'/data/'.$name),true,64,JSON_THROW_ON_ERROR);}
    private static function initial(): array {
        return ['contract'=>self::CONTRACT,'settings'=>['monthly_micros'=>0,'run_micros'=>25000,'task_micros'=>12000,'item_micros'=>120],'month'=>gmdate('Y-m'),'spent_micros'=>0,'reserved_unknown_micros'=>0,'lifetime_known_micros'=>0,'lifetime_unknown_micros'=>0,'price_hold'=>false,'groups'=>[],'archived_groups'=>[],'observations'=>[],'retired_terms'=>[],'discoveries'=>[],'retired_discoveries'=>[],'pending'=>null,'last'=>null];
    }
    public static function read(): array {
        global $wpdb;$raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",self::KEY));
        if($wpdb->last_error)self::fail('SPEICHER_LESEN_FEHLER');if($raw===null)return [self::initial(),null];
        if(!is_string($raw)||strlen($raw)>self::MAX_BYTES)self::fail('SPEICHERGRENZE');$s=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($s)||($s['contract']??null)!==self::CONTRACT||!is_array($s['groups']??null)||!is_array($s['observations']??null)||!is_array($s['discoveries']??null)||!is_array($s['settings']??null))self::fail('SPEICHER_UNGUELTIG');return [$s,$raw];
    }
    private static function serialize(array $s): string {
        $v=self::json($s);if(strlen($v)>self::MAX_BYTES||count($s['groups'])>self::MAX_GROUPS||count($s['observations'])>self::MAX_TERMS||count($s['discoveries'])>self::MAX_DISCOVERIES||count($s['retired_terms']??[])>self::MAX_ARCHIVE_MARKERS||count($s['archived_groups']??[])>self::MAX_ARCHIVE_MARKERS||count($s['retired_discoveries']??[])>self::MAX_ARCHIVE_MARKERS||count($s['catalog']['rows']??[])>self::CATALOG_ROWS||count($s['catalog_auto']??[])>self::CATALOG_ROWS||count($s['catalog_parked']??[])>self::CATALOG_ROWS)self::fail('SPEICHERGRENZE');return $v;
    }
    private static function save(?string $old,array $s): string {
        global $wpdb;$v=self::serialize($s);if($old===$v)return $v;
        if($old===null)$n=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",self::KEY,$v));
        else $n=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = %s",$v,self::KEY,$old));
        if($n!==1||$wpdb->last_error)self::fail('SPEICHER_KONFLIKT');return $v;
    }
    private static function ready(array $s): void {if($s['pending']!==null)self::fail('ABRUF_RESERVIERT');}
    public static function groups(array $s): array {
        $profiles=self::file('hab-group-profiles.json');$camera=self::file('market-profile.json');$profiles=[$camera['group']=>$camera]+$profiles;
        $out=[];foreach($profiles as $name=>$profile){$id=self::groupId($name);$seeds=['Akku-Außenüberwachungskameras'=>'akku überwachungskamera außen','Eigenständige Rauchwarnmelder'=>'rauchmelder','Vernetzte Wasserleckmelder'=>'wassermelder smart home','Mechanische Paketempfangsboxen'=>'paketbox für zuhause'];if(isset($s['archived_groups'][$id]))continue;$out[$id]=['profile'=>$profile,'seed'=>$seeds[$name]??self::key($name),'active'=>true,'knowledge_ref'=>$name,'summary'=>null];}
        foreach($s['groups'] as $id=>$g)$out[$id]=$g;
        if(count($out)>self::MAX_GROUPS)self::fail('GRUPPENGRENZE');return $out;
    }
    /** Read previously paid observations in the original options without copying them into this store. */
    public static function legacy(): array {
        $out=[];$tasks=[];$discoverySeeds=[];$total=0;$unknown=0;$today=gmdate('Y-m');$month=0;$monthUnknown=0;
        foreach([PV_Research_Pilot::KEY,PV_Research_Pilot::MARKET_KEY,PV_Research_Pilot::GROUP_KEY] as $key){
            $report=PV_Research_Pilot::read($key);if(!$report)continue;
            $date=$report['completed_utc']??$report['created_utc']??''; $t=strtotime($date);if($t===false)self::fail('ALTER_BERICHT_DATUM');
            $requests=$key===PV_Research_Pilot::KEY?($report['requests']??[]):[($report['request']??[])];
            foreach($requests as $req){if(!$req)continue;$p=$req['params']??[];if(($p['location_name']??null)!=='Germany'||($p['language_name']??null)!=='German')self::fail('ALTER_BERICHT_KONTEXT');
                $status=($req['status']??'')==='ERHALTEN';$cost=$req['cost_usd']??null;
                if(($req['source']??null)==='keyword_ideas')foreach($p['keywords']??[] as $seed)$discoverySeeds[hash('sha256',self::key($seed))]=['state'=>$status?'ERHALTEN':'ABRUF_UNKLAR','at'=>$t];
                $fingerprint=$req['task_id']??null;if(is_string($fingerprint)&&isset($tasks[$fingerprint]))continue;if(is_string($fingerprint))$tasks[$fingerprint]=true;
                if(is_numeric($cost)&&is_finite((float)$cost)&&$cost>=0){$micro=(int)round($cost*1000000);$total+=$micro;if(gmdate('Y-m',$t)===$today)$month+=$micro;}
                elseif(!$status){$micro=12000+120*(int)($p['limit']??count($p['keywords']??[]));$unknown+=$micro;if(gmdate('Y-m',$t)===$today)$monthUnknown+=$micro;}
                $rows=[];foreach($req['rows']??[] as $r){$k=self::key($r['keyword']);if(isset($rows[$k])&&$rows[$k]!==$r){$rows[$k]=false;continue;}$rows[$k]=$r;}
                foreach($p['keywords']??[] as $k){$k=self::key($k);if(!isset($rows[$k])&&!isset($out[$k]))$out[$k]=['state'=>$status?'NOT_RETURNED':'UNCLEAR','row'=>null,'at'=>$t,'ref'=>$key];}
                foreach($rows as $k=>$r){if($r===false){$out[$k]=['state'=>'CONFLICT','row'=>null,'at'=>$t,'ref'=>$key];continue;}
                    if(isset($out[$k]['row'])&&($out[$k]['row']['search_volume']??null)!==($r['search_volume']??null)){$out[$k]=['state'=>'CONFLICT','row'=>null,'at'=>$t,'ref'=>$key];continue;}
                    if(($out[$k]['state']??null)==='CONFLICT')continue;
                    $out[$k]=['state'=>$r['search_volume']===null?'VALUE_MISSING':'MEASURED','row'=>$r,'at'=>$t,'ref'=>$key];}
            }
        }return ['observations'=>$out,'discovery_seeds'=>$discoverySeeds,'known_micros'=>$total,'unknown_micros'=>$unknown,'month_micros'=>$month,'month_unknown_micros'=>$monthUnknown];
    }
    private static function observations(array $s,array $old): array {
        $out=array_replace($old['observations'],$s['observations']);
        // Compact markers represent previous paid attempts. Recover only the keywords relevant to current profiles.
        $terms=array_fill_keys(array_keys($out),true);foreach(self::groups($s) as $g)foreach(self::terms($g['profile']) as $t)$terms[$t]=true;
        foreach($s['catalog']['rows']??[] as $row){$terms[$row[1]]=true;$terms[$row[2]]=true;}
        foreach($terms as $t=>$_){$m=$s['retired_terms'][hash('sha256',$t)]??null;if($m&&!isset($s['observations'][$t]))$out[$t]=['state'=>$m[0],'at'=>$m[1],'row'=>null,'ref'=>'ARCHIVE_MARKER'];}return $out;
    }
    private static function roll(array $s): array {if($s['month']!==gmdate('Y-m')){$s['month']=gmdate('Y-m');$s['spent_micros']=0;$s['reserved_unknown_micros']=0;}return $s;}
    public static function settings(array $v,bool $clearHold=false): void {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();self::ready($s);$s=self::roll($s);
        foreach(['monthly_micros'=>[0,5000000],'run_micros'=>[0,250000],'task_micros'=>[1,200000],'item_micros'=>[1,10000]] as $k=>[$min,$max]){if(!is_int($v[$k]??null)||$v[$k]<$min||$v[$k]>$max)self::fail('KOSTENGRENZE_UNGUELTIG');}
        $s['settings']=$v;if($clearHold)$s['price_hold']=false;self::save($raw,$s);
    }
    /** Profile ownership is explicitly assigned by the operator. New arbitrary groups need no code change. */
    private static function validateProfile(array $p): array {
        foreach(self::CTX as $k=>$v)if(($p[$k]??null)!==$v)self::fail('GRUPPENKONTEXT');
        $name=$p['group']??null;self::word($name,120);$signals=$p['signals']??null;if(!is_array($signals)||count($signals)>60)self::fail('GRUPPENPROFIL');
        $owner=[];foreach($signals as $id=>$sig){if(!is_string($id)||!preg_match('/^[a-z0-9_]{1,60}$/D',$id)||!is_array($sig)||!in_array($sig['type']??null,['model','need','comparison','context','other'],true)||!is_string($sig['scope']??null)||strlen($sig['scope'])>150||!is_array($sig['terms']??null)||!$sig['terms']||count($sig['terms'])>12)self::fail('GRUPPENPROFIL');
            foreach($sig['terms'] as $term){$k=self::word($term);if(isset($owner[$k]))self::fail('BEGRIFF_DOPPELT');$owner[$k]=true;}}
        if(count($owner)>74||strlen(self::json($p))>16000)self::fail('GRUPPENPROFIL_GRENZE');PV_Demand_Evidence::assignDiscovered($p,[]);return $p;
    }
    private static function terms(array $p): array {$out=[];foreach($p['signals'] as $sig)foreach($sig['terms'] as $t)$out[self::key($t)]=true;return array_keys($out);}
    private static function validateRegistry(array $groups): void {
        $owned=[];foreach($groups as $id=>$g){if(!$g['active'])continue;foreach(self::terms($g['profile']) as $t){if(isset($owned[$t])&&$owned[$t]!==$id)self::fail('BEGRIFF_IN_MEHREREN_GRUPPEN');$owned[$t]=$id;}}
    }
    public static function fromFields(string $name,string $seed,array $fields,?array $previous): array {
        self::word($name,120);$p=self::CTX+['group'=>trim($name),'signals'=>[]];$old=[];
        foreach($previous['profile']['signals']??[] as $id=>$sig){if(!in_array($sig['type'],['model','need','comparison'],true)){$p['signals'][$id]=$sig;continue;}$old[$sig['type'].':'.self::key($sig['terms'][0])]=[$id,$sig];}
        foreach(['model','need','comparison'] as $type){$input=$fields[$type]??'';if(!is_string($input)||strlen($input)>12000)self::fail('GRUPPENPROFIL_GRENZE');foreach(preg_split('/\R/u',$input) as $line){if(trim($line)==='')continue;$terms=array_map([self::class,'word'],explode('|',$line));$match=$old[$type.':'.$terms[0]]??null;$id=$match[0]??($type.'_'.substr(hash('sha256',$terms[0]),0,18));$sig=$match[1]??['type'=>$type,'scope'=>$type==='model'?'model_family':'operator_defined_group'];if(($sig['terms']??null)!==$terms){unset($sig['rules']);$sig['terms']=$terms;}if(isset($p['signals'][$id]))self::fail('BEGRIFF_DOPPELT');$p['signals'][$id]=$sig;}}
        if($previous===null){$seed=self::word($seed);$owned=self::terms($p);if(!in_array($seed,$owned,true))$p['signals']['topic_context']=['type'=>'context','scope'=>'operator_defined_group','terms'=>[$seed]];$compare=$seed.' vergleich';if(preg_match_all('/./us',$compare)<=80&&count(explode(' ',$compare))<=10&&!in_array($compare,$owned,true))$p['signals']['topic_comparison']=['type'=>'comparison','scope'=>'operator_defined_group','terms'=>[$compare]];}
        return ['profile'=>self::validateProfile($p),'seed'=>self::word($seed),'active'=>true,'knowledge_ref'=>$previous['knowledge_ref']??null,'summary'=>null]+(isset($previous['knowledge'])?['knowledge'=>$previous['knowledge']]:[]);
    }
    public static function saveGroup(array $g): void {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();self::ready($s);$old=self::legacy();$groups=self::groups($s);$p=self::validateProfile($g['profile']);$id=self::groupId($p['group']);$previous=$groups[$id]??null;
        $g=['profile'=>$p,'seed'=>self::word($g['seed']),'active'=>($g['active']??true)===true,'knowledge_ref'=>$previous['knowledge_ref']??null,'summary'=>$previous['summary']??null]+(isset($previous['knowledge'])?['knowledge'=>$previous['knowledge']]:[])+(isset($previous['identity_result'])?['identity_result'=>$previous['identity_result']]:[]);
        $groups[$id]=$g;self::validateRegistry($groups);unset($s['archived_groups'][$id],$s['catalog_auto'][$id],$s['catalog_parked'][$id]);$s['groups'][$id]=$g;$s=self::summaries($s,$old,[$id]);self::save($raw,$s);
    }
    /** Import reviewed group profiles and optional manufacturer dossiers, not a new program. */
    public static function import(string $json): void {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');if(strlen($json)>65536)self::fail('IMPORT_ZU_GROSS');$j=json_decode($json,true,64,JSON_THROW_ON_ERROR);
        if(($j['contract']??null)==='PV_TOPIC_CATALOG_V1'){self::importCatalog($json);return;}
        if(($j['contract']??null)!=='PV_GROUP_IMPORT_V1'||!is_array($j['groups']??null)||count($j['groups'])<1||count($j['groups'])>12)self::fail('IMPORT_FORMAT');
        [$s,$raw]=self::read();self::ready($s);$old=self::legacy();$groups=self::groups($s);$changed=[];
        foreach($j['groups'] as $g){$p=self::validateProfile($g['profile']??[]);$id=self::groupId($p['group']);if(isset($changed[$id]))self::fail('GRUPPE_DOPPELT');$prev=$groups[$id]??null;$record=['profile'=>$p,'seed'=>self::word($g['seed']??null),'active'=>true,'knowledge_ref'=>$prev['knowledge_ref']??null,'summary'=>$prev['summary']??null];
            if(isset($g['knowledge'])){$k=$g['knowledge'];if(!is_array($k)||($k['knowledge']['group']??null)!==$p['group']||!is_array($k['knowledge']['products']??null)||count($k['knowledge']['products'])>20||!is_array($k['criteria']??null)||count($k['criteria'])>30||strlen(self::json($k))>40000)self::fail('WISSEN_FORMAT');$date=$k['knowledge']['checked_on']??'';if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||strtotime($date.'T00:00:00Z')===false||strtotime($date.'T00:00:00Z')>time())self::fail('WISSEN_DATUM');$record['knowledge']=$k;if(isset($prev['identity_result']))$record['identity_result']=$prev['identity_result'];self::identityResult($record,$k['knowledge'],$date);}
            else{if(isset($prev['knowledge']))$record['knowledge']=$prev['knowledge'];if(isset($prev['identity_result']))$record['identity_result']=$prev['identity_result'];}
            $groups[$id]=$record;unset($s['archived_groups'][$id],$s['catalog_auto'][$id],$s['catalog_parked'][$id]);$s['groups'][$id]=$record;$changed[$id]=true;
        }self::validateRegistry($groups);$s=self::summaries($s,$old,array_keys($changed));self::save($raw,$s);
    }
    /** Bounded read-only proposals from actual WordPress structure; no final category assignment. */
    public static function candidates(string $search): array {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');if(strlen($search)>80||preg_match('/[\x00-\x1f\x7f]/',$search))self::fail('SUCHTEXT_UNGUELTIG');
        $out=[];$tax=['category'];if(function_exists('get_taxonomies'))$tax=array_values(array_unique(array_merge($tax,array_slice(array_values(get_taxonomies(['public'=>true,'hierarchical'=>true],'names')),0,5))));
        if(function_exists('get_terms')){$items=get_terms(['taxonomy'=>$tax,'hide_empty'=>false,'childless'=>true,'number'=>30,'search'=>$search,'orderby'=>'name']);if(is_array($items))foreach(array_slice($items,0,30) as $t){if(!is_string($t->name??null))continue;$id='term_'.(int)($t->term_id??0);if($id==='term_0')continue;$out[$id]=['name'=>$t->name,'source'=>'Kategorie'];}}
        // Some portal category structures use hierarchical pages instead of post categories.
        if(function_exists('get_posts')){$items=get_posts(['post_type'=>'page','post_status'=>'publish','post_parent__not_in'=>[0],'posts_per_page'=>30,'s'=>$search,'orderby'=>'title','order'=>'ASC','no_found_rows'=>true,'update_post_meta_cache'=>false,'update_post_term_cache'=>false,'suppress_filters'=>true]);foreach(array_slice($items,0,30) as $p)if(is_string($p->post_title??null)&&!empty($p->ID))$out['page_'.(int)$p->ID]=['name'=>$p->post_title,'source'=>'Unterseite (Themenvorschlag)'];}
        return $out;
    }
    public static function addCandidates(string $search,array $ids): int {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');if(count($ids)<1||count($ids)>30)self::fail('AUSWAHL_GRENZE');$available=self::candidates($search);[$s,$raw]=self::read();self::ready($s);$old=self::legacy();$groups=self::groups($s);$changed=[];
        foreach(array_unique($ids) as $id){if(!is_string($id)||!isset($available[$id]))self::fail('VORSCHLAG_GEAENDERT');$name=trim($available[$id]['name']);$key=self::groupId($name);if(isset($groups[$key]))continue;try{$g=self::fromFields($name,$name,[],null);$test=$groups;$test[$key]=$g;self::validateRegistry($test);}catch(Throwable $e){continue;}if(count($groups)>=self::MAX_GROUPS)break;$groups[$key]=$g;unset($s['archived_groups'][$key]);$s['groups'][$key]=$g;$changed[]=$key;}
        if($changed){$s=self::summaries($s,$old,$changed);self::save($raw,$s);}return count($changed);
    }
    private static function current(array $o,int $now): array {if(in_array($o['state']??null,['MEASURED','VALUE_MISSING'],true)&&$now-($o['at']??0)>=self::FRESH_DAYS*86400){$o['state']='STALE';}return $o;}
    private static function knowledge(array $g): ?array {
        if(isset($g['knowledge']))return $g['knowledge'];$ref=$g['knowledge_ref']??null;if($ref==='Akku-Außenüberwachungskameras')return self::file('camera-knowledge.json');if($ref!==null)return self::file('hab-group-knowledge.json')[$ref]??null;return null;
    }
    /** Only the product identity owner decides; reuse its result for unchanged evidence. */
    private static function identityResult(array &$g,array $knowledge,string $date): array {
        $key=PV_Identity::inputKey($knowledge,$date);$saved=$g['identity_result']??null;
        if(is_array($saved)&&($saved['key']??null)===$key&&($saved['result']['contract']??null)==='PV_PRODUCT_IDENTITY_V1')return $saved['result'];
        $result=PV_Identity::prepare($knowledge,$date);$g['identity_result']=['key'=>$key,'result'=>$result];return $result;
    }
    private static function summaries(array $s,array $legacy,?array $only=null,bool $migrate=false): array {
        $obs=self::observations($s,$legacy);$now=time();foreach(self::groups($s) as $id=>$g){if($only!==null&&!in_array($id,$only,true))continue;if(!$g['active'])continue;
            $part=[];foreach(self::terms($g['profile']) as $term)if(isset($obs[$term]))$part[$term]=self::current($obs[$term],$now);$k=self::knowledge($g);$date=$k['knowledge']['checked_on']??null;$valid=is_string($date)&&($t=strtotime($date.'T00:00:00Z'))!==false&&$t<=$now&&$now-$t<=180*86400;
            $digest=self::hash([$g['profile'],$part,$k,$valid]);if(($g['summary']['digest']??null)===$digest){
                // Migrate only the missing hold decision from already stored owner output.
                // No repetition of demand, identity, model selection or recommendations.
                if(($migrate||$only!==null)&&!isset($g['summary']['release_reasons'])){$g['summary']['release_reasons']=PV_Comparison::releaseReasons($g['summary']);$s['groups'][$id]=$g;}
                continue;
            }
            try{$demandKey=self::hash(['PV_DEMAND_EVIDENCE_V1',$g['profile'],$part]);$previous=$g['summary']??[];
                if(($previous['demand_key']??null)===$demandKey&&isset($previous['signals'],$previous['market_sample'])){
                    // Existing compact owner output suffices for comparison; no duplicate evaluation or extra search data.
                    $signals=$previous['signals'];$e=['contract'=>'PV_DEMAND_EVIDENCE_V1','group'=>$g['profile']['group'],'market_sample'=>$previous['market_sample'],'signals'=>[]];
                    foreach($signals as $key=>$sig)$e['signals'][$key]=['type'=>$sig['type'],'scope'=>$g['profile']['signals'][$key]['scope']??'unresolved','max_observed_volume'=>$sig['volume']];
                }else{$e=PV_Demand_Evidence::evaluateStored($g['profile'],$part);$signals=[];foreach($e['signals'] as $key=>$sig)$signals[$key]=['type'=>$sig['type'],'volume'=>$sig['max_observed_volume'],'states'=>array_column($sig['terms'],'state','keyword')];}
                $sum=['digest'=>$digest,'demand_key'=>$demandKey,'signals'=>$signals,'market_sample'=>$e['market_sample'],'comparison_status'=>$valid?'REVIEW_REQUIRED':'PRODUCT_FACTS_REQUIRED_OR_STALE','publish_allowed'=>false];
                if($valid){$identity=self::identityResult($g,$k['knowledge'],$date);$d=PV_Comparison::draft($e,$k['knowledge'],$k['criteria'],$identity);$sum['comparison_status']=$d['status'];$sum['selected_ids']=array_keys($d['products']);$sum['unresolved']=$d['unresolved'];$sum['recommendations']=$d['recommendations'];if(($d['contract']??null)==='PV_COMPARISON_DRAFT_V1'){$sum['affiliate_preview']=PV_Identity::requirements($d,$identity);$sum['criteria']=$d['criteria'];$sum['knowledge_checked_on']=$date;}}
            }catch(Throwable $ex){$sum=['digest'=>$digest,'comparison_status'=>'GROUP_REVIEW_REQUIRED','publish_allowed'=>false];}
            $sum['release_reasons']=PV_Comparison::releaseReasons($sum);
            // Store only the derived output; references to the original evidence stay in the profile and cache.
            if(strlen(self::json($sum))>24000)$sum=['digest'=>$digest,'comparison_status'=>'GROUP_REVIEW_REQUIRED_SIZE','release_reasons'=>['COMPARISON_NOT_READY','ORIGINAL_EDITORIAL_HANDOFF_NOT_VERIFIED'],'publish_allowed'=>false];
            $g['summary']=$sum;$s['groups'][$id]=$g;
        }return $s;
    }
    public static function evaluateAll(): void {if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();self::ready($s);$s=self::summaries($s,self::legacy(),null,true);self::save($raw,$s);}
    /** Free planning on saved topics. One request per execution, no hidden loop. */
    public static function plan(array $s,array $legacy,string $mode,string $group='all',int $now=0): array {
        $now=$now?:time();$s=self::roll($s);$groups=self::groups($s);$obs=self::observations($s,$legacy);$cfg=$s['settings'];$available=max(0,min($cfg['run_micros'],$cfg['monthly_micros']-$s['spent_micros']-$s['reserved_unknown_micros']-$legacy['month_micros']-$legacy['month_unknown_micros']));
        $limit=$available<$cfg['task_micros']?0:min(60,intdiv($available-$cfg['task_micros'],$cfg['item_micros']));$all=[];$deferred=0;$reused=0;$owner=[];$catalogCurrent=isset($s['catalog'])&&self::catalogBound($s,$s['catalog']);
        if(!in_array($mode,['measure','refresh','discover','discover_refresh'],true)||($group!=='all'&&!isset($groups[$group])))self::fail('AUFTRAG_UNGUELTIG');
        if($s['pending']!==null||$s['price_hold'])return ['status'=>'GESPERRT','mode'=>$mode,'group'=>$group,'keywords'=>[],'estimated_micros'=>0,'available_micros'=>$available];
        if(in_array($mode,['discover','discover_refresh'],true)){
            foreach($groups as $id=>$g){if(!$g['active']||($group!=='all'&&$group!==$id)||(isset($s['catalog_auto'][$id])&&!$catalogCurrent))continue;$seed=$g['seed'];$dk=hash('sha256',$seed);$prior=$s['discoveries'][$dk]??$s['retired_discoveries'][$dk]??$legacy['discovery_seeds'][$dk]??null;$eligible=$mode==='discover'?$prior===null:($prior!==null&&($prior['state']??null)==='ERHALTEN'&&$now-$prior['at']>=self::FRESH_DAYS*86400);if(!$eligible){$reused++;continue;}$all=[$seed];$group=$id;break;}
            $max=min(30,$limit);if((count($s['discoveries'])>=self::MAX_DISCOVERIES&&(!isset($dk)||!isset($s['discoveries'][$dk])))||count($s['observations'])+$max>self::MAX_TERMS||strlen(self::json($s))+($max*self::MAX_ROW)+100000>self::MAX_BYTES)$max=0;
            if(!$all||$max<1)$all=[];$count=$all?$max:0;
        }else{
            self::validateRegistry($groups);
            foreach($groups as $id=>$g){if(!$g['active']||($group!=='all'&&$group!==$id)||(isset($s['catalog_auto'][$id])&&!$catalogCurrent))continue;foreach(self::terms($g['profile']) as $term){$o=$obs[$term]??null;$eligible=$mode==='measure'?$o===null:($o!==null&&in_array($o['state']??null,['MEASURED','ARCHIVED'],true)&&$now-$o['at']>=self::FRESH_DAYS*86400);if(!$eligible){$reused++;continue;}$all[$term]=$term;$owner[$term]=$id;}}
            if($mode==='measure'&&$group==='all')foreach(self::catalogPending($s,$obs,$groups) as $term=>$id){$all[$term]=$term;$owner[$term]=$id;}
            $max=max(0,min($limit,self::MAX_TERMS-count($s['observations']),intdiv(max(0,self::MAX_BYTES-strlen(self::json($s))-100000),self::MAX_ROW)));$deferred=max(0,count($all)-$max);$all=array_slice(array_values($all),0,$max);$count=count($all);
        }
        $estimate=$all?$cfg['task_micros']+$count*$cfg['item_micros']:0;
        return ['status'=>$all?'BEREIT':'NICHTS_ODER_GRENZE','mode'=>$mode,'group'=>$group,'keywords'=>$all,'owners'=>array_intersect_key($owner,array_fill_keys($all,true)),'limit'=>$count,'estimated_micros'=>$estimate,'available_micros'=>$available,'deferred'=>$deferred,'reused'=>$reused,'month'=>$s['month']];
    }
    /** Portal inventory: all published pages and public hierarchical taxonomies, read only. */
    const INVENTORY_BYTES=524288;
    const INVENTORY_ROWS=10000;
    const INVENTORY_BATCH=250;
    private static function newInventory(int $now): array {
        $tax=['category'];if(function_exists('get_taxonomies'))$tax=array_values(array_unique(array_merge($tax,array_values(get_taxonomies(['public'=>true,'hierarchical'=>true],'names')))));
        sort($tax,SORT_STRING);foreach($tax as $t)if(!is_string($t)||!preg_match('/^[a-zA-Z0-9_-]{1,32}$/D',$t))self::fail('PORTALSTRUKTUR_NICHT_LESBAR');
        if(count($tax)>30)self::fail('PORTALSTRUKTUR_NICHT_LESBAR');
        return ['status'=>'RUNNING','phase'=>'terms','cursor'=>0,'started_at'=>$now,'completed_at'=>null,'taxonomies'=>$tax,'entries'=>[]];
    }
    private static function inventoryRows(array $i): array {
        global $wpdb;$cursor=(int)$i['cursor'];$limit=self::INVENTORY_BATCH;
        if($i['phase']==='terms'){
            $placeholders=implode(',',array_fill(0,count($i['taxonomies']),'%s'));
            $q=$wpdb->prepare("SELECT tt.term_taxonomy_id AS cursor_id, tt.term_id AS object_id, tt.parent AS parent_id, tt.taxonomy AS source, t.name AS label FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->terms} t ON t.term_id=tt.term_id WHERE tt.term_taxonomy_id > %d AND tt.taxonomy IN ($placeholders) ORDER BY tt.term_taxonomy_id ASC LIMIT %d",$cursor,...array_merge($i['taxonomies'],[$limit]));
        }else{
            $q=$wpdb->prepare("SELECT ID AS cursor_id, ID AS object_id, post_parent AS parent_id, 'page' AS source, post_title AS label FROM {$wpdb->posts} WHERE ID > %d AND post_type='page' AND post_status='publish' AND post_password='' ORDER BY ID ASC LIMIT %d",$cursor,$limit);
        }
        $rows=$wpdb->get_results($q,ARRAY_A);if($wpdb->last_error||!is_array($rows)||count($rows)>$limit)self::fail('PORTALSTRUKTUR_NICHT_LESBAR');return $rows;
    }
    private static function inventoryMeta(array $rows,string $phase): array {
        if(!$rows)return [];global $wpdb;$ids=array_values(array_unique(array_map(static fn($r)=>(int)$r['object_id'],$rows)));
        $keys=$phase==='terms'?['_apkw_target_node_id','_apkw_target_pillar','_apkw_target_active','_apkw_parent_concept_id']:['_apkw_target_node_id'];
        $table=$phase==='terms'?$wpdb->termmeta:$wpdb->postmeta;$idcol=$phase==='terms'?'term_id':'post_id';
        $a=implode(',',array_fill(0,count($ids),'%d'));$b=implode(',',array_fill(0,count($keys),'%s'));
        // Bounded metadata only, never private content, no calls into another plugin's write path.
        $q=$wpdb->prepare("SELECT $idcol AS object_id, meta_key, meta_value FROM $table WHERE $idcol IN ($a) AND meta_key IN ($b) ORDER BY $idcol, meta_key LIMIT %d",...array_merge($ids,$keys,[count($ids)*count($keys)+1]));
        $meta=$wpdb->get_results($q,ARRAY_A);if($wpdb->last_error||!is_array($meta)||count($meta)>count($ids)*count($keys))self::fail('PORTALSTRUKTUR_NICHT_LESBAR');
        $out=[];foreach($meta as $m){$id=(int)($m['object_id']??0);$k=$m['meta_key']??null;$v=$m['meta_value']??null;if(!in_array($id,$ids,true)||!in_array($k,$keys,true)||!is_string($v)||strlen($v)>180||!preg_match('//u',$v))self::fail('PORTALSTRUKTUR_NICHT_LESBAR');if(isset($out[$id][$k])&&$out[$id][$k]!==$v){$out[$id]['conflict']=true;continue;}$out[$id][$k]=$v;}
        return $out;
    }
    /** One bounded local scan step, no provider request, only own option written. */
    private static function scanInventory(array $s,?string $raw,int $now,bool $restart=false): string {
        self::ready($s);$i=$s['inventory']??null;
        if($restart||!is_array($i)||($i['status']??null)!=='RUNNING')$i=self::newInventory($now);
        // Bounded local work; stop after 12 row batches or the soft 2-second time limit. No offset drift.
        $started=hrtime(true);
        for($batch=0;$batch<12&&$i['status']==='RUNNING'&&($batch===0||hrtime(true)-$started<2000000000);$batch++){
            $rows=self::inventoryRows($i);$meta=self::inventoryMeta($rows,$i['phase']);$bytes=strlen(self::json($i));
            foreach($rows as $r){$cursor=(int)($r['cursor_id']??0);$id=(int)($r['object_id']??0);$parent=(int)($r['parent_id']??0);$source=$r['source']??null;$name=$r['label']??null;
                if($cursor<=$i['cursor']||$id<=0||$parent<0||!is_string($source)||!is_string($name)||strlen($name)>1024||!preg_match('//u',$name)||($i['phase']==='terms'?!in_array($source,$i['taxonomies'],true):$source!=='page'))self::fail('PORTALSTRUKTUR_NICHT_LESBAR');
                // No classification based merely on a page title. Store identity, relationship and label once.
                $m=$meta[$id]??[];$entry=[$source,$id,$parent,$name];
                // Preserve original owner relations, not an invented product classification.
                if($m)$entry[]=[$m['_apkw_target_node_id']??'', $m['_apkw_target_pillar']??'', $m['_apkw_target_active']??'', $m['_apkw_parent_concept_id']??'', ($m['conflict']??false)?1:0];
                $bytes+=strlen(self::json($entry))+2;
                if(count($i['entries'])>=self::INVENTORY_ROWS||$bytes>self::INVENTORY_BYTES-256){$i['status']='LIMIT';break;}
                $i['entries'][]=$entry;$i['cursor']=$cursor;
            }
            if($i['status']!=='RUNNING')break;
            if(count($rows)<self::INVENTORY_BATCH){if($i['phase']==='terms'){$i['phase']='pages';$i['cursor']=0;}else{$i['status']='COMPLETE';$i['completed_at']=$now;}}
        }
        if(strlen(self::json($i))>self::INVENTORY_BYTES)self::fail('SPEICHERGRENZE');$s['inventory']=$i;self::save($raw,$s);return $i['status']==='COMPLETE'?'PORTAL_ERFASST':($i['status']==='LIMIT'?'PORTAL_TEILWEISE_ERFASST':'PORTAL_WIRD_ERFASST');
    }
    /** Inventory counts are not a claim of suitability or complete market coverage. */
    public static function inventorySummary(array $s): array {
        $i=$s['inventory']??null;$groups=self::groups($s);$names=[];
        foreach($groups as $g){$names[self::key($g['profile']['group'])]=true;$names[self::key($g['seed'])]=true;}
        $parents=[];$nodes=[];$duplicates=[];$pages=[];foreach($i['entries']??[] as $r){if($r[2]>0)$parents[$r[0].':'.$r[2]]=true;if($r[0]==='page'&&($node=$r[4][0]??'')!==''&&!($r[4][4]??false)){if(isset($nodes[$node]))$duplicates[$node]=true;$nodes[$node]=$r[1];$pages[$r[1]]=$r;}}
        $count=0;$leaves=0;$matches=0;$unknown=0;$managed=0;$managedUnknown=0;$excluded=0;$broken=0;
        foreach($i['entries']??[] as $r){$count++;$nameMatch=isset($names[self::key($r[3])]);if(!isset($parents[$r[0].':'.$r[1]])){$leaves++;if($nameMatch)$matches++;else $unknown++;}
            if($r[0]!=='category')continue;$m=$r[4]??[];if(($m[0]??'')==='')continue;
            if(($m[1]??'')==='editorial'||($m[2]??'')!=='1'){$excluded++;continue;}
            $owner=$m[3]??'';$r3=$pages[$nodes[$owner]??0]??null;$r2=$pages[$r3[2]??0]??null;$r1=$pages[$r2[2]??0]??null;if(($m[4]??false)||$owner===''||isset($duplicates[$owner])||!$r3||!$r2||!$r1||$r1[2]!==0){$broken++;continue;}
            $managed++;if(!$nameMatch)$managedUnknown++;
        }
        return ['status'=>$i['status']??'NOT_STARTED','entries'=>$count,'leaf_nodes'=>$leaves,'name_matches'=>$matches,'unclassified_leaf_nodes'=>$unknown,'managed_active_topics'=>$managed,'managed_topics_without_name_match'=>$managedUnknown,'managed_excluded'=>$excluded,'managed_owner_unresolved'=>$broken,'checked_at'=>$i['completed_at']??null,'scope'=>'PUBLIC_HIERARCHICAL_TAXONOMIES_AND_PUBLISHED_UNPROTECTED_PAGES_ONLY'];
    }
    /** A catalogue is a queue of research proposals, not a second registry of products or article decisions. */
    const CATALOG_ROWS=500;
    const CATALOG_BYTES=65536;
    const CATALOG_ACTIVE=12;
    private static function catalogBound(array $s,array $c): bool {
        return ($s['inventory']['status']??null)==='COMPLETE'&&($c['inventory_sha256']??null)===self::hash($s['inventory']['entries']);
    }
    private static function catalogProfile(array $row): array {
        return self::CTX+['group'=>$row[0],'signals'=>['topic_context'=>['type'=>'context','scope'=>'operator_defined_group','terms'=>[$row[1]]],'topic_comparison'=>['type'=>'comparison','scope'=>'operator_defined_group','terms'=>[$row[2]]]],'scope_note'=>$row[3]];
    }
    private static function validateCatalog(array $s,array $c): array {
        if(($c['contract']??null)!=='PV_TOPIC_CATALOG_V1'||($c['context']??null)!==self::CTX||!is_string($c['source_sha256']??null)||!preg_match('/^[a-f0-9]{64}$/D',$c['source_sha256'])||!is_array($c['rows']??null)||count($c['rows'])<1||count($c['rows'])>self::CATALOG_ROWS||strlen(self::json($c))>self::CATALOG_BYTES)self::fail('KATALOG_FORMAT');
        if(!self::catalogBound($s,$c))self::fail('KATALOG_BESTAND_GEAENDERT');
        $pages=[];foreach($s['inventory']['entries'] as $r)if($r[0]==='page'&&($r[4][0]??'')!==''&&!($r[4][4]??false))$pages[$r[1]]=true;
        $owned=[];foreach($c['rows'] as $id=>$row){
            if(!is_array($row)||count($row)!==5||array_keys($row)!==range(0,4)||!is_string($row[0])||self::groupId($row[0])!==$id||self::word($row[1])!==$row[1]||self::word($row[2])!==$row[2]||!is_string($row[3])||strlen($row[3])>1000||!is_array($row[4])||!$row[4]||count($row[4])>100)self::fail('KATALOG_FORMAT');
            foreach($row[4] as $ref)if(!is_int($ref)||!isset($pages[$ref]))self::fail('KATALOG_BEZUG_FEHLT');
            self::validateProfile(self::catalogProfile($row));foreach([$row[1],$row[2]] as $term){if(isset($owned[$term]))self::fail('BEGRIFF_DOPPELT');$owned[$term]=$id;}
        }
        // Existing definitions may have been enriched; never overwrite them from a catalogue.
        return $c;
    }
    public static function importCatalog(string $json): void {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');if(strlen($json)>self::CATALOG_BYTES)self::fail('IMPORT_ZU_GROSS');[$s,$raw]=self::read();self::ready($s);$c=self::validateCatalog($s,json_decode($json,true,64,JSON_THROW_ON_ERROR));
        // Keep all previously registered entries. Removal or changed definitions must be resolved at source.
        foreach($s['catalog']['rows']??[] as $id=>$row)if(($c['rows'][$id]??null)!==$row)self::fail('KATALOG_AENDERUNG_OFFEN');
        $s['catalog']=$c;self::save($raw,$s);
    }
    private static function catalogPending(array $s,array $obs,array $groups): array {
        $c=$s['catalog']??null;if(!$c||!self::catalogBound($s,$c))return [];
        $owned=[];foreach($groups as $id=>$g)foreach(self::terms($g['profile']) as $term)$owned[$term]=$id;
        $out=[];foreach($c['rows'] as $id=>$row){if(isset($groups[$id])||isset($s['archived_groups'][$id]))continue;
            if(isset($owned[$row[1]])||isset($owned[$row[2]]))continue;
            foreach([$row[1],$row[2]] as $term)if(!isset($obs[$term]))$out[$term]=$id;
        }return $out;
    }
    /** One saved source of demand. Display catalogue status without redoing selection or storing copies. */
    public static function catalogSummary(array $s,array $legacy): array {
        $c=$s['catalog']??null;$groups=self::groups($s);$obs=self::observations($s,$legacy);$out=['status'=>!$c?'NOT_REGISTERED':(self::catalogBound($s,$c)?'CURRENT':'STRUCTURE_CHANGED'),'total'=>count($c['rows']??[]),'waiting'=>0,'screened'=>0,'with_comparison_signal'=>0,'needs_review'=>0,'linked'=>0,'archived'=>0,'conflicts'=>0,'rows'=>[]];
        $owned=[];foreach($groups as $id=>$g)foreach(self::terms($g['profile']) as $term)$owned[$term]=$id;
        foreach($c['rows']??[] as $id=>$row){$a=$obs[$row[1]]??null;$b=$obs[$row[2]]??null;$state='WAITING';if($a!==null&&$b!==null)$out['screened']++;
            if(isset($groups[$id])){$state='ACTIVE';$out['linked']++;}
            elseif(isset($s['archived_groups'][$id])){$state=isset($s['catalog_parked'][$id])?'PRODUCT_RESEARCH_OPEN':'ARCHIVED';$out['archived']++;}
            elseif(isset($owned[$row[1]])||isset($owned[$row[2]])){$state='OVERLAP_REVIEW';$out['conflicts']++;}
            elseif($a===null||$b===null){$out['waiting']++;}
            else{if(($b['state']??null)==='MEASURED'&&time()-($b['at']??0)<self::FRESH_DAYS*86400&&is_numeric($b['row']['search_volume']??null)&&$b['row']['search_volume']>0){$state='COMPARISON_SIGNAL';$out['with_comparison_signal']++;}else{$state='FURTHER_EVIDENCE_NEEDED';$out['needs_review']++;}}
            $out['rows'][$id]=['name'=>$row[0],'state'=>$state,'topic_state'=>$a['state']??'NOT_MEASURED','comparison_state'=>$b['state']??'NOT_MEASURED','topic_volume'=>$a['row']['search_volume']??null,'comparison_volume'=>$b['row']['search_volume']??null,'discovery_state'=>$s['discoveries'][hash('sha256',$row[1])]['state']??$s['retired_discoveries'][hash('sha256',$row[1])]['state']??null];
        }return $out;
    }
    /** Positive comparison demand only prioritises further work, never decides product suitability. */
    private static function catalogActivation(array $s,array $legacy): array {
        $summary=self::catalogSummary($s,$legacy);if($summary['status']!=='CURRENT')return [];
        $free=min(self::CATALOG_ACTIVE-$summary['linked'],self::MAX_GROUPS-count(self::groups($s)));if($free<=0)return [];
        $ids=[];if(strlen(self::json($s))+100000>self::MAX_BYTES)return [];foreach($summary['rows'] as $id=>$r)if($r['state']==='COMPARISON_SIGNAL'){$ids[]=$id;if(count($ids)>=$free)break;}
        return $ids;
    }
    private static function activateCatalog(array $s,?string $raw,array $legacy,array $ids): string {
        $groups=self::groups($s);foreach($ids as $id){$row=$s['catalog']['rows'][$id];$p=self::validateProfile(self::catalogProfile($row));$g=['profile'=>$p,'seed'=>$row[1],'active'=>true,'knowledge_ref'=>null,'summary'=>null];$groups[$id]=$g;$s['groups'][$id]=$g;$s['catalog_auto'][$id]=true;}
        self::validateRegistry($groups);$s=self::summaries($s,$legacy,$ids);self::save($raw,$s);return 'KATALOG_GRUPPEN_UEBERNOMMEN';
    }
    /** One visible action; delegates to the existing planner and reservation. No paid auto-loop. */
    public static function nextWork(array $s,array $legacy,int $now=0): array {
        $now=$now?:time();$i=$s['inventory']??null;
        if($s['pending']!==null)return ['kind'=>'blocked','reason'=>'ABRUF_RESERVIERT'];
        if($s['price_hold'])return ['kind'=>'blocked','reason'=>'KOSTEN_ABWEICHUNG'];
        if($i===null||($i['status']??null)==='RUNNING'||(($i['status']??null)==='COMPLETE'&&$now-($i['completed_at']??0)>=self::FRESH_DAYS*86400))return ['kind'=>'inventory','fingerprint'=>self::hash($i),'estimated_micros'=>0];
        // Register the existing data catalogue only if its source inventory still matches.
        if(!isset($s['catalog'])&&$i&&self::catalogBound($s,$seed=self::file('hab-topic-catalog.json')))return ['kind'=>'catalog_load','fingerprint'=>self::hash($seed),'estimated_micros'=>0];
        $p=self::plan($s,$legacy,'measure','all',$now);if($p['status']==='BEREIT')return ['kind'=>'research','plan'=>$p,'estimated_micros'=>$p['estimated_micros']];
        $ids=self::catalogActivation($s,$legacy);if($ids)return ['kind'=>'catalog_activate','ids'=>$ids,'fingerprint'=>self::hash([$s['catalog'],$s['groups'],$s['observations']]),'estimated_micros'=>0];
        // Existing exact measurements first, then new ideas, then dated refresh. No speculative model matching.
        foreach(['discover','refresh','discover_refresh'] as $mode){$p=self::plan($s,$legacy,$mode,'all',$now);if($p['status']==='BEREIT')return ['kind'=>'research','plan'=>$p,'estimated_micros'=>$p['estimated_micros']];}
        if(isset($s['catalog'])&&self::catalogBound($s,$s['catalog'])&&self::catalogPending($s,self::observations($s,$legacy),self::groups($s)))return ['kind'=>'idle','reason'=>'KATALOG_KOSTEN_ODER_SPEICHERGRENZE'];
        return ['kind'=>'idle','reason'=>'KEIN_AUSFUEHRBARER_AUFTRAG'];
    }
    public static function continueWork(string $token,bool $approved): string {
        if(!self::authorized()||!$approved)return 'NICHT_FREIGEGEBEN';[$s,$raw]=self::read();$legacy=self::legacy();$p=self::nextWork($s,$legacy);
        if(!hash_equals(self::planToken($p),$token))return 'PLAN_GEAENDERT';
        if($p['kind']==='inventory')return self::scanInventory($s,$raw,time());
        if($p['kind']==='catalog_load'){$s['catalog']=self::validateCatalog($s,self::file('hab-topic-catalog.json'));self::save($raw,$s);return 'KATALOG_UEBERNOMMEN';}
        if($p['kind']==='catalog_activate')return self::activateCatalog($s,$raw,$legacy,$p['ids']);
        if($p['kind']==='research'){$r=$p['plan'];return self::run($r['mode'],'all',self::planToken($r),true);}
        return $p['reason'];
    }
    public static function restartInventory(): string {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();return self::scanInventory($s,$raw,time(),true);
    }
    /** Presentation of existing decisions only. Never a second writer or editorial queue. */
    public static function editorialPreparation(array $s,?string $only=null): array {
        $out=[];foreach(self::groups($s) as $id=>$g){if($only!==null&&$id!==$only)continue;$sum=$g['summary']??[];$selected=$sum['selected_ids']??[];$reasons=$sum['release_reasons']??['ORIGINAL_COMPARISON_DECISION_MISSING'];$selectionSize=count($selected);
            if(!$g['active'])array_unshift($reasons,'PAUSED');
            // Export never repeats the comparison owner's decision. Old or
            // incomplete states must be renewed at that owner before export.
            $sizeOk=isset($sum['affiliate_preview']);
            $out[$id]=['group'=>$g['profile']['group'],'requested_article_type'=>'Produktvergleich','model_ids'=>$selected,'summary_digest'=>$sum['digest']??null,'source'=>'group_definitions / editable_import_template','blocking_reasons'=>$reasons,'handoff_allowed'=>false];
            // Transport only. Serialize the existing decisions ONCE, never persist a duplicate.
            // Exact JSON bytes are bound, avoiding cross-language rounding or re-encoding.
            if($sizeOk&&is_string($sum['digest']??null)){
                $k=self::knowledge($g);$facts=$k['knowledge']??null;
                if(is_array($facts)&&is_array($facts['products']??null)){
                    $models=array_column($facts['products'],null,'id');$chosen=[];
                    foreach($selected as $mid){if(!isset($models[$mid]))break;$chosen[]=$models[$mid];}
                    if(count($chosen)===$selectionSize){
                        $packet=self::json(['portal'=>self::CTX['portal'],'group_id'=>$id,'editorial'=>$out[$id],
                            'checked_on'=>$facts['checked_on'],'scope'=>$facts['scope']??null,'products'=>$chosen,
                            'criteria'=>$sum['criteria']??[],'recommendations'=>$sum['recommendations']??[],
                            'affiliate_preview'=>$sum['affiliate_preview']??null]);
                        $out[$id]['product_package_ref']=['group_id'=>$id,'package_digest'=>hash('sha256',$packet)];
                        $out[$id]['packet_json']=$packet;
                    }
                }
            }
        }return $out;
    }
    public static function preview(string $mode,string $group='all'): array {[$s]=self::read();return self::plan($s,self::legacy(),$mode,$group);}
    public static function planToken(array $p): string {return self::hash($p);}
    /** One atomic reservation for all generic runs. An unknown purchase is never silently repeated. */
    public static function run(string $mode,string $group,string $token,bool $approved): string {
        if(!self::authorized()||!$approved)return 'NICHT_FREIGEGEBEN';[$s,$raw]=self::read();self::ready($s);$s=self::roll($s);$legacy=self::legacy();$p=self::plan($s,$legacy,$mode,$group);
        if($p['status']!=='BEREIT')return $p['status'];if(!hash_equals(self::planToken($p),$token))return 'PLAN_GEAENDERT';$c=PV_Research_Pilot::credentials();
        $pending=['plan'=>$p,'at'=>time(),'month'=>$s['month']];$s['pending']=$pending;$reserved=self::save($raw,$s);
        $params=['location_name'=>'Germany','language_name'=>'German','include_serp_info'=>false,'include_clickstream_data'=>false,'keywords'=>$p['keywords']];$discovery=in_array($mode,['discover','discover_refresh'],true);$source=$discovery?'keyword_ideas':'keyword_overview';if($discovery)$params['limit']=$p['limit'];
        try{$result=PV_Research_Pilot::request($discovery?PV_Research_Pilot::IDEAS:PV_Research_Pilot::OVERVIEW,$params,$c,$p['limit'],$source);}catch(Throwable $ex){$next=self::finish($s,$legacy,null,'ABRUF_UNKLAR');self::save($reserved,$next);return $next['last']['status'];}
        $next=self::finish($s,$legacy,$result,'ERHALTEN');self::save($reserved,$next);return $next['last']['status'];
    }
    private static function finish(array $s,array $legacy,?array $result,string $status): array {
        $p=$s['pending']['plan'];$at=$s['pending']['at'];$mode=$p['mode'];$discovery=in_array($mode,['discover','discover_refresh'],true);$obs=self::observations($s,$legacy);$rows=[];$cost=null;$valid=$result!==null;
        if($valid){$cost=(int)round($result['cost_usd']*1000000);if($cost>$p['estimated_micros']){$s['price_hold']=true;$status='KOSTEN_ABWEICHUNG';}
            foreach($result['rows'] as $r){$key=self::key($r['keyword']);if($key===''||isset($rows[$key])||(!$discovery&&!in_array($key,$p['keywords'],true))||strlen(self::json($r))>self::MAX_ROW){$valid=false;break;}$rows[$key]=$r;}
        }
        if(!$valid&&$status==='ERHALTEN')$status='ANTWORT_UNKLAR';
        if($cost===null){$s['reserved_unknown_micros']+=$p['estimated_micros'];$s['lifetime_unknown_micros']+=$p['estimated_micros'];}else{$s['spent_micros']+=$cost;$s['lifetime_known_micros']+=$cost;}
        $keys=$discovery?($valid?array_keys($rows):[]):$p['keywords'];
        foreach($keys as $key){$r=$valid?($rows[$key]??null):null;$previous=$obs[$key]??null;
            // A discovery hit never overwrites an already known, context-matching observation.
            if($discovery&&($previous!==null||isset($s['retired_terms'][hash('sha256',$key)])))continue;
            $state=!$valid?'UNCLEAR':($r===null?'NOT_RETURNED':($r['search_volume']===null?'VALUE_MISSING':'MEASURED'));
            $s['observations'][$key]=['state'=>$state,'row'=>$r,'at'=>$at,'task_id'=>$result['task_id']??null];unset($s['retired_terms'][hash('sha256',$key)]);
            // Keep the last useful record on a failed or missing refresh, but never claim it is current.
            if($mode==='refresh'&&$r===null&&is_array($previous['row']??null)){$s['observations'][$key]['row']=$previous['row'];$s['observations'][$key]['state']=$valid?'STALE':'UNCLEAR';}
        }
        if($discovery&&$valid){try{$groups=self::groups($s);$g=$groups[$p['group']];$updated=PV_Demand_Evidence::assignDiscovered($g['profile'],array_keys($rows));if($updated!==$g['profile']){$g['profile']=self::validateProfile($updated);$groups[$p['group']]=$g;self::validateRegistry($groups);$s['groups'][$p['group']]=$g;}}catch(Throwable $ex){/* Discovery evidence remains stored; unassigned or ambiguous suggestions require review. */}}
        if($discovery){$seed=$p['keywords'][0];$hash=hash('sha256',$seed);$s['discoveries'][$hash]=['group'=>$p['group'],'seed'=>$seed,'state'=>$status,'terms'=>$valid?array_keys($rows):($s['discoveries'][$hash]['terms']??[]),'at'=>$at,'task_id'=>$result['task_id']??null];unset($s['retired_discoveries'][$hash]);}
        $s['last']=['status'=>$status,'mode'=>$mode,'group'=>$p['group'],'at'=>$at,'task_id'=>$result['task_id']??null,'cost_micros'=>$cost,'reserved_micros'=>$cost===null?$p['estimated_micros']:0,'keywords'=>$p['keywords'],'returned'=>$valid?count($rows):0];$s['pending']=null;
        // Release only automatic, unchanged initial research groups after a single idea search.
        // Their source definition, exact search values and discovery receipt remain in the catalogue/store.
        if($discovery&&isset($s['catalog_auto'][$p['group']],$s['catalog']['rows'][$p['group']],$s['groups'][$p['group']])){
            $id=$p['group'];$g=$s['groups'][$id];$row=$s['catalog']['rows'][$id];
            if($g['profile']===self::catalogProfile($row)&&$g['seed']===$row[1]&&$g['active']&&!isset($g['knowledge'])&&($g['knowledge_ref']??null)===null){
                $s['catalog_parked'][$id]=['at'=>$at,'reason'=>'PRODUCT_RESEARCH_OPEN','summary_digest'=>$g['summary']['digest']??null,'discovery_ref'=>hash('sha256',$row[1])];
                $s['archived_groups'][$id]=$at;unset($s['groups'][$id],$s['catalog_auto'][$id]);
            }
        }
        // Persist the purchase and current evidence even if deriving one group fails.
        try{$s=self::summaries($s,$legacy);self::serialize($s);}catch(Throwable $ex){foreach($s['groups'] as &$g){$g['summary']=null;}unset($g);$s['last']['evaluation']='AUSWERTUNG_OFFEN';self::serialize($s);}return $s;
    }
    /** Deliberate release after an interrupted request, keeping its purchase reserved, not retrying it. */
    public static function resolveInterrupted(bool $confirmed): void {if(!self::authorized()||!$confirmed)self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();if($s['pending']===null||time()-$s['pending']['at']<300)self::fail('ABRUF_NOCH_RESERVIERT');$s=self::finish($s,self::legacy(),null,'ABRUF_UNKLAR');self::save($raw,$s);}
    /** After explicit backup: remove paused group definitions and old unassigned observations. */
    public static function clean(bool $confirmed,bool $archivePaused=false): void {
        if(!self::authorized()||!$confirmed)self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();self::ready($s);$now=time();
        if($archivePaused)foreach(self::groups($s) as $id=>$g)if(!$g['active']){unset($s['groups'][$id],$s['catalog_auto'][$id]);$s['archived_groups'][$id]=$now;}
        $owned=[];$activeSeeds=[];foreach(self::groups($s) as $g){foreach(self::terms($g['profile']) as $t)$owned[$t]=true;if($g['active'])$activeSeeds[hash('sha256',$g['seed'])]=true;}
        foreach($s['catalog']['rows']??[] as $row){$owned[$row[1]]=true;$owned[$row[2]]=true;$dk=hash('sha256',$row[1]);$activeSeeds[$dk]=true;foreach($s['discoveries'][$dk]['terms']??[] as $t)$owned[$t]=true;}
        foreach($s['discoveries'] as $hash=>$d)if(!isset($activeSeeds[$hash])&&$now-$d['at']>=90*86400&&count($s['retired_discoveries'])<self::MAX_ARCHIVE_MARKERS){$s['retired_discoveries'][$hash]=['state'=>$d['state'],'at'=>$d['at']];unset($s['discoveries'][$hash]);}
        foreach($s['observations'] as $key=>$o)if(!isset($owned[$key])&&$now-$o['at']>=90*86400){$hash=hash('sha256',$key);if(count($s['retired_terms'])>=self::MAX_ARCHIVE_MARKERS&&!isset($s['retired_terms'][$hash]))break;$state=in_array($o['state'],['MEASURED','STALE','ARCHIVED'],true)?'ARCHIVED':$o['state'];$s['retired_terms'][$hash]=[$state,$o['at']];unset($s['observations'][$key]);}
        self::save($raw,$s);
    }
    private static function posted(string $k): string {$v=$_POST[$k]??'';if(!is_string($v))self::fail('EINGABE_UNGUELTIG');return wp_unslash($v);}
    private static function micros(string $v): int {if(!preg_match('/^\d{1,2}(?:[.,]\d{1,6})?$/D',trim($v)))self::fail('KOSTEN_EINGABE');return (int)round((float)str_replace(',','.',$v)*1000000);}
    public static function handle(): void {
        if(!self::authorized()||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Nicht freigegeben.','',['response'=>403]);check_admin_referer('pv_workspace');
        try{$action=self::posted('pv_action');$message='GESPEICHERT';switch($action){
            case 'settings':$v=[];foreach(['monthly','run','task','item'] as $k)$v[$k.'_micros']=self::micros(self::posted($k));self::settings($v,self::posted('clear_hold')==='1');break;
            case 'save':[$s]=self::read();$name=trim(self::posted('name'));$old=self::groups($s)[self::groupId($name)]??null;$g=self::fromFields($name,self::posted('seed'),['model'=>self::posted('models'),'need'=>self::posted('needs'),'comparison'=>self::posted('comparisons')],$old);$g['active']=self::posted('active')==='1';self::saveGroup($g);break;
            case 'import':if(self::posted('reviewed')!=='1')self::fail('QUELLENFREIGABE_FEHLT');$data=self::posted('profile_json');if(isset($_FILES['profile_file'])&&($_FILES['profile_file']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){$f=$_FILES['profile_file'];if(trim($data)!==''||($f['error']??-1)!==UPLOAD_ERR_OK||!is_int($f['size']??null)||$f['size']>65536||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))self::fail('IMPORT_DATEI_UNGUELTIG');$data=file_get_contents($f['tmp_name'],false,null,0,65537);if(!is_string($data))self::fail('IMPORT_DATEI_UNGUELTIG');}self::import($data);break;
            case 'evaluate':self::evaluateAll();break;
            case 'candidates':$ids=$_POST['pv_candidates']??null;if(!is_array($ids))self::fail('AUSWAHL_UNGUELTIG');$n=self::addCandidates(self::posted('search'),array_map(static fn($v)=>is_string($v)?wp_unslash($v):'', $ids));$message=$n?'THEMEN_UEBERNOMMEN':'KEINE_NEUEN_THEMEN';break;
            case 'continue':$message=self::continueWork(self::posted('token'),self::posted('approved')==='1');break;
            case 'inventory_restart':$message=self::restartInventory();break;
            case 'run':$message=self::run(self::posted('mode'),self::posted('group'),self::posted('token'),self::posted('approved')==='1');break;
            case 'resolve':self::resolveInterrupted(self::posted('approved')==='1');break;
            case 'clean':self::clean(self::posted('approved')==='1',self::posted('archive_paused')==='1');break;
            default:self::fail('AKTION_UNGUELTIG');
        }}catch(Throwable $e){$m=$e->getMessage();$message=preg_match('/^[A-Z_]{3,80}$/D',$m)?$m:'FEHLER_KEIN_NEUSTART';}
        wp_safe_redirect(admin_url('admin.php?page=pv-research-pilot&pv_notice='.rawurlencode($message).(in_array($action??'', ['settings','save','import','candidates','clean','resolve','run','evaluate','inventory_restart'],true)?'&pv_view=settings':'')));exit;
    }
    private static function form(string $a): void {echo '<form method="post"'.($a==='import'?' enctype="multipart/form-data"':'').' action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="pv_workspace"><input type="hidden" name="pv_action" value="'.esc_attr($a).'">';wp_nonce_field('pv_workspace');}
    private static function money(int $v): string {return number_format($v/1000000,6,',','.');}
    private static function message(string $code): string {
        return match($code){
            'ERHALTEN'=>'Recherche abgeschlossen. Die Ergebnisse wurden gespeichert.',
            'GESPEICHERT'=>'Änderungen gespeichert.',
            'PORTAL_ERFASST'=>'Portalstruktur erfasst. Jetzt kann die Recherche fortgesetzt werden.',
            'PORTAL_WIRD_ERFASST'=>'Ein weiterer Teil der Portalstruktur wurde erfasst. Beim Fortsetzen geht es an derselben Stelle weiter.',
            'PORTAL_TEILWEISE_ERFASST'=>'Die Speichergrenze wurde erreicht. Die Portalstruktur ist noch nicht vollständig erfasst.',
            'PLAN_GEAENDERT'=>'Der angezeigte Auftrag hat sich geändert. Bitte den neuen Vorschlag prüfen.',
            'ABRUF_RESERVIERT','ABRUF_NOCH_RESERVIERT'=>'Ein Rechercheauftrag ist noch nicht abschließend geklärt. Keine erneute Bestellung.',
            'ABRUF_UNKLAR','ANTWORT_UNKLAR'=>'Das Ergebnis des Anbieters ist unklar. Der Auftrag wird nicht erneut bestellt.',
            'KOSTEN_ABWEICHUNG'=>'Der Anbieter hat mehr berechnet als erwartet. Weitere Bestellungen sind gesperrt.',
            'NICHT_FREIGEGEBEN'=>'Keine Freigabe erteilt. Es wurde keine neue Recherche bestellt.',
            'KEIN_AUSFUEHRBARER_AUFTRAG','NICHTS_ODER_GRENZE'=>'Zurzeit ist kein weiterer Auftrag ausführbar. Kostenrahmen und offene Themen prüfen.',
            'SPEICHER_KONFLIKT'=>'Die Daten konnten nicht sicher gespeichert werden. Bitte nicht erneut bestellen; zuerst den aktuellen Stand prüfen.',
            'PORTALSTRUKTUR_NICHT_LESBAR'=>'Die Portalstruktur konnte nicht vollständig gelesen werden. Bisherige Daten bleiben erhalten.',
            'SPEICHERGRENZE','GRUPPENGRENZE'=>'Die festgelegte Speichergrenze ist erreicht. Keine neue Bestellung.',
            'KOSTENGRENZE_UNGUELTIG','KOSTEN_EINGABE'=>'Der eingegebene Kostenrahmen ist ungültig. Bitte korrigieren.',
            'THEMEN_UEBERNOMMEN'=>'Die ausgewählten Themen wurden übernommen.',
            'KEINE_NEUEN_THEMEN'=>'Keine neuen Themen übernommen.',
            'KATALOG_UEBERNOMMEN'=>'Der vorbereitete Themenkatalog wurde übernommen. Es sind keine Recherchekosten entstanden.',
            'KATALOG_GRUPPEN_UEBERNOMMEN'=>'Themen mit belegter Vergleichsnachfrage für die weitere Recherche aufgenommen. Noch keine Produktempfehlung.',
            'KATALOG_BESTAND_GEAENDERT'=>'Die Portalstruktur hat sich geändert. Der Themenkatalog muss abgeglichen werden.',
            'KATALOG_AENDERUNG_OFFEN'=>'Vorhandene Themen würden verändert. Bitte den Katalog an seiner Quelle abgleichen.',
            'KATALOG_KOSTEN_ODER_SPEICHERGRENZE'=>'Weitere Themen sind offen. Der aktuelle Kosten- oder Speicherrahmen erlaubt keinen weiteren Abruf.',
            'KATALOG_FORMAT','KATALOG_BEZUG_FEHLT'=>'Der Themenkatalog ist unvollständig oder passt nicht zur Portalstruktur.',
            'ZUGANG_NICHT_VERFUEGBAR','ZUGANG_NICHT_LESBAR'=>'Der Zugang zum Suchdaten-Anbieter ist nicht verfügbar. Keine Bestellung.',
            default=>'Die Aktion konnte nicht abgeschlossen werden. Bitte den aktuellen Bericht prüfen.'};
    }
    private static function groupStatus(array $g): string {
        if(!$g['active'])return 'Pausiert';$sum=$g['summary']??null;if(!$sum)return 'Noch nicht ausgewertet';
        $count=count($sum['selected_ids']??[]);if(($sum['comparison_status']??null)==='PRODUCT_FACTS_REQUIRED_OR_STALE')return 'Produktdaten fehlen oder sind veraltet';
        if($count<2)return 'Weitere geeignete Produkte fehlen';if($count>5)return 'Produktauswahl muss geklärt werden';
        if(isset($sum['release_reasons'])){
            if(in_array('DIFFERENTIATED_RECOMMENDATION_MISSING',$sum['release_reasons'],true))return 'Begründete Kaufempfehlung fehlt';
            if(in_array('EXACT_IDENTIFIERS_MISSING',$sum['release_reasons'],true))return 'Genaue Produktvarianten noch offen';
        }else{
            // Legacy read-only presentation until the existing owner migrates this group.
            if(!array_filter($sum['recommendations']??[],static fn($r)=>($r['distinguishes']??false)===true))return 'Begründete Kaufempfehlung fehlt';
            if(($sum['affiliate_preview']['resolved_identity_count']??0)<$count)return 'Genaue Produktvarianten noch offen';
        }return 'Vergleich vorbereitet – Redaktion noch nicht angeschlossen';
    }
    private static function friendlyDate(int $at): string {return function_exists('wp_date')?wp_date('d.m.Y, H:i',$at).' Uhr':gmdate('d.m.Y, H:i',$at).' UTC';}
    private static function displayMoney(int $v): string {
        $parts=explode(',',self::money($v),2);$dec=rtrim($parts[1]??'','0');return $parts[0].','.str_pad($dec,2,'0');
    }
    private static function renderGroupDetails(array $g): void {
        $sum=$g['summary']??[];$models=$sum['market_sample']['models']??[];
        if(!$models){echo '<small>Zu konkreten Modellen liegen noch keine auswertbaren Suchdaten vor.</small>';return;}
        $names=[];$ids=[];foreach(self::knowledge($g)['knowledge']['products']??[] as $p){$names[$p['demand_signal']]=$p['name'];$ids[$p['id']]=$p['name'];}
        echo '<details style="margin-top:5px"><summary>'.(int)($sum['market_sample']['measured_count']??0).' von '.count($models).' Modellfamilien mit Suchwert – Ergebnisse ansehen</summary><table class="widefat" style="margin-top:6px"><thead><tr><th>Modell</th><th>Suchen pro Monat</th></tr></thead><tbody>';
        foreach($models as $id=>$m){$name=$names[$id]??($g['profile']['signals'][$id]['terms'][0]??'Unbekanntes Modell');$v=$m['volume']??null;echo '<tr><td>'.esc_html($name).'</td><td>'.($v===null?'Keine Angabe':esc_html(number_format((float)$v,0,',','.'))).'</td></tr>';}
        echo '</tbody></table>';
        if($sum['recommendations']??[]){echo '<p><strong>Vorläufige Empfehlungen</strong></p><ul>';foreach($sum['recommendations'] as $r){$models=[];foreach($r['model_ids']??[] as $id)if(isset($ids[$id]))$models[]=$ids[$id];if($models)echo '<li>'.esc_html($r['condition']).': '.esc_html(implode(', ',$models)).'</li>';}echo '</ul>';}
        echo '<p><small>Suchwerte sind keine Verkaufszahlen. Die Produktauswahl ist noch nicht freigegeben.</small></p></details>';
    }

    public static function page(): void {
        if(!self::authorized())return;
        if(($_GET['pv_view']??'')==='settings'){self::settingsPage();return;}
        [$s,$raw]=self::read();$s=self::roll($s);$legacy=self::legacy();$groups=self::groups($s);$inventory=self::inventorySummary($s);$catalog=self::catalogSummary($s,$legacy);$next=self::nextWork($s,$legacy);
        $notice=$_GET['pv_notice']??'';if(is_string($notice)&&$notice!==''&&$notice!=='ERHALTEN')echo '<div class="notice notice-info"><p>'.esc_html(self::message($notice)).'</p></div>';
        $last=$s['last'];echo '<div class="card" style="max-width:900px"><h2>Letzte Recherche</h2>';
        if($last){echo '<p><strong>'.esc_html(self::message($last['status'])).'</strong> '.esc_html(self::friendlyDate((int)$last['at'])).'</p>';
            if(in_array($last['mode'],['measure','refresh'],true)){$measured=0;foreach($last['keywords'] as $term){$o=$s['observations'][$term]??null;if(($o['task_id']??null)===$last['task_id']&&($o['state']??null)==='MEASURED')$measured++;}echo '<p>'.count($last['keywords']).' Suchbegriffe untersucht · '.$measured.' Suchwerte erhalten · '.(count($last['keywords'])-$measured).' ohne neuen Suchwert.</p>';}
            else echo '<p>'.(int)$last['returned'].' Suchvorschläge erhalten. Das sind noch keine geprüften Produkte.</p>';
            echo '<p>Kosten: '.($last['cost_micros']===null?'noch unklar':esc_html(self::displayMoney($last['cost_micros'])).' USD').'</p>';
        }else echo '<p>In dieser Arbeitsübersicht wurde noch keine neue Recherche gespeichert. Frühere Ergebnisse bleiben erhalten.</p>';
        $researched=0;foreach($groups as $g){if(array_filter($g['summary']['signals']??[],static fn($r)=>is_numeric($r['volume']??null)))$researched++;}
        echo '</div><div class="card" style="max-width:900px"><h2>Übersicht</h2><p><strong>'.count($groups).'</strong> angelegte Produktgruppen · <strong>'.$researched.'</strong> mit Suchdaten · <strong>0</strong> fertige Vergleichsaufträge.</p>';
        echo '<p>Portalstruktur: '.esc_html(match($inventory['status']){'COMPLETE'=>'Erfasst','RUNNING'=>'Teilweise erfasst','LIMIT'=>'Speichergrenze erreicht – unvollständig',default=>'Noch nicht erfasst'}).' · '.$inventory['entries'].' Kategorien und Seiten erfasst.'.($inventory['checked_at']?' Stand: '.esc_html(self::friendlyDate((int)$inventory['checked_at'])):'').'</p>';
        if($inventory['entries'])echo '<p>'.$inventory['managed_active_topics'].' aktive Themen aus der bestehenden Kategorieverwaltung. Bei '.$inventory['managed_topics_without_name_match'].' davon ist noch offen, welche Produktgruppe dazu gehört.</p>'.($inventory['managed_owner_unresolved']?' <p>Bei '.$inventory['managed_owner_unresolved'].' Kategorien ist die Zuordnung zur vorhandenen Seitenstruktur noch nicht eindeutig.</p>':'');
        $spent=$s['spent_micros']+$legacy['month_micros'];$unknown=$s['reserved_unknown_micros']+$legacy['month_unknown_micros'];echo '<p>Recherchekosten in diesem Monat: <strong>'.esc_html(self::displayMoney($spent)).' von '.esc_html(self::displayMoney($s['settings']['monthly_micros'])).' USD</strong>'.($unknown?' (zusätzlich '.esc_html(self::displayMoney($unknown)).' USD für unklare Kosten zurückgestellt)':'').'.</p>';
        if($catalog['total'])echo '<p>Weitere Themen im Katalog: '.(int)$catalog['total'].' · '.(int)$catalog['waiting'].' noch nicht vollständig untersucht · '.(int)$catalog['screened'].' mit bereits versuchter erster Abfrage · '.(int)$catalog['linked'].' in weiterer Bearbeitung · '.(int)$catalog['archived'].' nach erster Suche zur Produktprüfung zurückgestellt.</p>'.($catalog['status']==='STRUCTURE_CHANGED'?'<p>Die Portalstruktur hat sich geändert. Der Themenkatalog muss abgeglichen werden.</p>':'');
        if(in_array($next['kind'],['inventory','research','catalog_load','catalog_activate'],true)){
            echo '<h3>Als Nächstes</h3>';
            if($next['kind']==='inventory')echo '<p>Die vorhandenen Kategorien und Seiten erfassen. Das kostet nichts.</p>';
            elseif($next['kind']==='catalog_load')echo '<p>Die vorbereiteten weiteren Recherchethemen übernehmen. Das kostet nichts.</p>';
            elseif($next['kind']==='catalog_activate')echo '<p>'.count($next['ids']).' Themen mit nachgewiesenen Vergleichssuchen für die weitere Produktrecherche aufnehmen. Das kostet nichts.</p>';
            else{$p=$next['plan'];$label=match($p['mode']){'measure'=>'Neue Suchbegriffe prüfen','refresh'=>'Ältere Suchwerte aktualisieren','discover'=>'Weitere Suchideen finden',default=>'Suchideen aktualisieren'};echo '<p>'.esc_html($label).': '.($p['group']==='all'?count($p['keywords']).' Begriffe aus den aktiven Produktgruppen':esc_html($groups[$p['group']]['profile']['group'])).'. Geschätzte Höchstkosten: <strong>'.esc_html(self::displayMoney($p['estimated_micros'])).' USD</strong>.</p>';}
            self::form('continue');echo '<input type="hidden" name="token" value="'.esc_attr(self::planToken($next)).'"><input type="hidden" name="approved" value="1">';submit_button(match($next['kind']){'inventory'=>'Portalstruktur erfassen (kostenlos)','catalog_load'=>'Recherchethemen übernehmen (kostenlos)','catalog_activate'=>'Themen weiterbearbeiten (kostenlos)',default=>'Recherche fortsetzen'});if($next['kind']==='research')echo '<p><small>Mit dem Klick bestätigst du den oben angezeigten Kostenrahmen für diesen Auftrag.</small></p>';echo '</form>';
        }else echo '<p><strong>'.esc_html(self::message($next['reason'])).'</strong></p>';
        echo '</div><h2>Produktgruppen</h2><table class="widefat striped" style="max-width:900px"><thead><tr><th>Produktgruppe</th><th>Stand</th></tr></thead><tbody>';
        $showAll=($_GET['pv_all']??'')==='1';$shown=$showAll?$groups:array_slice($groups,0,10,true);foreach($shown as $g){echo '<tr><td>'.esc_html($g['profile']['group']).'</td><td>'.esc_html(self::groupStatus($g));self::renderGroupDetails($g);echo '</td></tr>';}
        if(count($groups)>10&&!$showAll)echo '<tr><td colspan="2"><a href="'.esc_url(admin_url('admin.php?page=pv-research-pilot&pv_all=1')).'">Alle '.count($groups).' Produktgruppen anzeigen</a></td></tr>';
        echo '</tbody></table><p>Die Texterstellung ist noch nicht angeschlossen. Es werden keine Artikel automatisch veröffentlicht.</p>';
        echo '<p><a class="button" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=pv_workspace_export'),'pv_workspace_export')).'">Bericht herunterladen</a> <a class="button" href="'.esc_url(admin_url('admin.php?page=pv-research-pilot&pv_view=settings')).'">Einstellungen</a></p>';
    }
    private static function settingsPage(): void {
        if(!self::authorized())return;[$s,$raw]=self::read();$legacy=self::legacy();$groups=self::groups($s);$obs=self::observations($s,$legacy);$now=time();$notice=$_GET['pv_notice']??'';if(is_string($notice)&&preg_match('/^[A-Z_]{3,80}$/D',$notice))echo '<p><strong>'.esc_html(self::message($notice)).'</strong></p>';
        echo '<p>Neue Themen, Modelle und Bedürfnisse hier verwalten. Keine Neuinstallation für weitere Rechercheaufträge. Keine automatischen Käufe beim Öffnen dieser Seite.</p><p>Gesicherte bisherige Kosten: '.esc_html(self::money($legacy['known_micros']+$s['lifetime_known_micros'])).' USD; unklar reserviert: '.esc_html(self::money($legacy['unknown_micros']+$s['lifetime_unknown_micros'])).' USD. Eigener Speicher: '.strlen($raw??'').' / '.self::MAX_BYTES.' Bytes; '.count($groups).' / '.self::MAX_GROUPS.' Gruppen; '.count($s['observations']).' / '.self::MAX_TERMS.' neue Suchbeobachtungen.</p>';
        echo '<p><a href="'.esc_url(admin_url('admin.php?page=pv-research-pilot')).'">Zur Übersicht</a></p><h2>Einstellungen und manuelle Eingriffe</h2>';self::form('inventory_restart');submit_button('Portalstruktur erneut erfassen (kostenlos)');echo '</form>';
        if($s['last'])echo '<p>Letzter Abruf: '.esc_html(self::message($s['last']['status'])).' – '.(int)$s['last']['returned'].' Treffer. Kein automatischer Neuabruf.</p>';
        if($s['pending']){echo '<p><strong>Ein Abruf ist reserviert. Anbieterstatus prüfen; nicht erneut bestellen.</strong></p>';self::form('resolve');echo '<label><input type="checkbox" required name="approved" value="1"> Anbieterstatus geprüft; unklaren Auftrag ohne erneute Bestellung abschließen (frühestens nach 5 Minuten).</label>';submit_button('Reservierung abschließen');echo '</form>';return;}
        echo '<h2>1. Kostenrahmen</h2>';self::form('settings');echo '<p>Monatsbudget (USD, 0 = keine Bestellung): <input name="monthly" value="'.esc_attr(self::money($s['settings']['monthly_micros'])).'" required> &nbsp; Limit je Abruf: <input name="run" value="'.esc_attr(self::money($s['settings']['run_micros'])).'" required></p><details><summary>Tarifannahmen prüfen</summary><p>Aufgabe: <input name="task" value="'.esc_attr(self::money($s['settings']['task_micros'])).'" required> je Treffer: <input name="item" value="'.esc_attr(self::money($s['settings']['item_micros'])).'" required> USD. Anbieterpreis kann abweichen; bei Abweichung keine weitere Bestellung.</p><label><input type="checkbox" name="clear_hold" value="1"> Tarif geprüft, Kostensperre aufheben</label></details>';submit_button('Kostenrahmen speichern');echo '</form>';
        echo '<h2>2. Produktgruppen</h2><table class="widefat striped"><thead><tr><th>Gruppe</th><th>Suchbegriffe</th><th>Bekannt / fehlend</th><th>Vergleich</th></tr></thead><tbody>';
        foreach($groups as $id=>$g){$terms=self::terms($g['profile']);$known=count(array_intersect($terms,array_keys($obs)));$url=admin_url('admin.php?page=pv-research-pilot&pv_view=settings&pv_group='.$id);echo '<tr><td><a href="'.esc_url($url).'">'.esc_html($g['profile']['group']).'</a>'.($g['active']?'':' (pausiert)').'</td><td>'.count($terms).'</td><td>'.$known.' / '.(count($terms)-$known).'</td><td>'.esc_html(self::groupStatus($g)).'</td></tr>';}
        echo '</tbody></table>';self::form('evaluate');submit_button('Gespeicherte Daten kostenfrei auswerten');echo '</form>';
        $edit=$_GET['pv_group']??'';$g=is_string($edit)?($groups[$edit]??null):null;$name=$g['profile']['group']??'';$seed=$g['seed']??'';$candidate=$_GET['pv_candidate']??'';if(!$g&&is_string($candidate)&&strlen($candidate)<=160){$name=$candidate;$seed=$candidate;}
        echo '<h3>'.($g?'Gruppe bearbeiten':'Neue Produktgruppe anlegen').'</h3><p>Pro Zeile ein Modell oder Bedürfnis. Schreibvarianten desselben Begriffs mit | trennen. Modellnamen nur nach Produktrecherche zuordnen.</p>';self::form('save');echo '<p>Name: <input name="name" required value="'.esc_attr($name).'"> Suchthema: <input name="seed" required value="'.esc_attr($seed).'"></p>';
        foreach(['model'=>['models','Konkrete Modellnamen'],'need'=>['needs','Kundenbedürfnisse'],'comparison'=>['comparisons','Vergleichssuchen']] as $type=>[$field,$label]){$lines=[];foreach($g['profile']['signals']??[] as $sig)if($sig['type']===$type)$lines[]=implode(' | ',$sig['terms']);echo '<p><label>'.esc_html($label).'<br><textarea name="'.$field.'" rows="4" cols="70">'.esc_textarea(implode("\n",$lines)).'</textarea></label></p>';}
        echo '<label><input type="checkbox" name="active" value="1" '.(($g['active']??true)?'checked':'').'> Für Recherche aktiv</label>';submit_button('Gruppe speichern');echo '</form>';
        echo '<details'.(isset($_GET['pv_cat_search'])?' open':'').'><summary>Vorhandene Kategorien und Unterseiten als Themenvorschläge</summary><p>Nur mögliche Recherchethemen, keine Kategoriezuordnung. Bis zu 30 Kategorien und 30 Unterseiten je Suche; keine automatische Bestellung.</p><form method="get"><input type="hidden" name="page" value="pv-research-pilot"><input type="hidden" name="pv_view" value="settings"><input name="pv_cat_search" placeholder="Suchwort (optional)"><button class="button">Themenvorschläge laden</button></form>';
        $q=$_GET['pv_cat_search']??null;if(is_string($q)&&strlen($q)<=80){$q=wp_unslash($q);$c=self::candidates($q);if($c){self::form('candidates');echo '<input type="hidden" name="search" value="'.esc_attr($q).'">';foreach($c as $id=>$item)echo '<p><label><input type="checkbox" name="pv_candidates[]" value="'.esc_attr($id).'"> '.esc_html($item['name']).' ('.esc_html($item['source']).')</label></p>';submit_button('Ausgewählte Themen übernehmen (kostenfrei)');echo '</form>';}else echo '<p>Keine passenden Vorschläge gefunden.</p>';}
        echo '</details><details><summary>Mehrere Gruppen und Herstellerwissen als Daten importieren</summary><p>Format PV_GROUP_IMPORT_V1, bis zu 12 Gruppen pro Datei; keine neuen Plugins nötig. Profile und belegte Produktdaten müssen fachlich geprüft sein. Import erzeugt keine Artikel und keine Abfrage.</p>';self::form('import');echo '<p>JSON-Datei (bis 64 KiB): <input type="file" name="profile_file" accept=".json,application/json"></p><p>Oder JSON-Text einfügen:</p><textarea name="profile_json" rows="5" cols="75" placeholder="{&quot;contract&quot;:&quot;PV_GROUP_IMPORT_V1&quot;,&quot;groups&quot;:[]}"></textarea><p><label><input type="checkbox" required name="reviewed" value="1"> Fachliche Zuordnung und Quellen geprüft</label></p>';submit_button('Daten importieren');echo '</form></details>';
        echo '<h2>3. Recherche starten</h2><p>Übergreifend werden bis zu 60 neue exakte Begriffe zusammen bestellt. Ideensuche untersucht jeweils ein Thema. Eine erfolgreiche Ideensuche darf nach 30 Tagen gezielt aktualisiert werden. Aktualisierung betrifft gemessene Daten älter als 30 Tage oder inzwischen zugeordnete, bereinigte Alttreffer. Jeder Abruf muss bestätigt werden.</p>';
        $selected=$_GET['pv_plan_group']??'all';if(!is_string($selected)||($selected!=='all'&&!isset($groups[$selected])))$selected='all';echo '<form method="get"><input type="hidden" name="page" value="pv-research-pilot"><input type="hidden" name="pv_view" value="settings"><select name="pv_plan_group"><option value="all">Alle aktiven Gruppen</option>';foreach($groups as $id=>$gg)echo '<option value="'.esc_attr($id).'" '.($selected===$id?'selected':'').'>'.esc_html($gg['profile']['group']).'</option>';echo '</select> <button class="button">Auswahl anzeigen</button></form>';
        foreach(['measure'=>'Neue Suchbegriffe prüfen','discover'=>'Weitere Suchideen finden','refresh'=>'Ältere Suchwerte aktualisieren','discover_refresh'=>'Suchideen aktualisieren'] as $mode=>$label){$p=self::plan($s,$legacy,$mode,$selected,$now);echo '<h3>'.esc_html($label).'</h3>';if($p['status']!=='BEREIT'){echo '<p>'.($p['status']==='GESPERRT'?'Abruf gesperrt: Kostenabweichung oder Reservierung.':($p['available_micros']<=$s['settings']['task_micros']?'Kein ausreichendes freigegebenes Budget.':'Keine neuen fälligen Begriffe oder Speichergrenze erreicht.')).'</p>';continue;}echo '<p>'.esc_html(implode(', ',$p['keywords'])).' – geschätzte Höchstkosten: '.esc_html(self::money($p['estimated_micros'])).' USD; verfügbar: '.esc_html(self::money($p['available_micros'])).' USD. '.(int)$p['deferred'].' weitere Begriffe zurückgestellt.</p>';self::form('run');foreach(['mode'=>$mode,'group'=>$selected,'token'=>self::planToken($p)] as $key=>$v)echo '<input type="hidden" name="'.$key.'" value="'.esc_attr($v).'">';echo '<label><input type="checkbox" name="approved" value="1" required> Ich bestätige diesen Abruf</label>';submit_button($label);echo '</form>';}
        echo '<h2>4. Ergebnisse und offene Zuordnungen</h2><p>Ideen sind unklassifizierte Suchphrasen, keine automatisch bestätigten Modelle. Gespeicherte Werte sind keine getesteten Produkte oder Marktanteile.</p>';
        foreach($s['discoveries'] as $d){echo '<details><summary>'.esc_html($d['seed'].' – '.$d['state']).'</summary><table class="widefat"><tr><th>Suchidee</th><th>Suchvolumen</th></tr>';foreach($d['terms'] as $term){$o=$obs[$term]??null;echo '<tr><td>'.esc_html($term).'</td><td>'.esc_html($o['row']['search_volume']??'unbekannt').'</td></tr>';}echo '</table></details>';}
        if($g){echo '<h3>'.esc_html($g['profile']['group']).'</h3><table class="widefat"><tr><th>Suchbegriff</th><th>Suchvolumen</th><th>Status</th></tr>';foreach(self::terms($g['profile']) as $term){$o=isset($obs[$term])?self::current($obs[$term],$now):null;echo '<tr><td>'.esc_html($term).'</td><td>'.esc_html($o['row']['search_volume']??'unbekannt').'</td><td>'.esc_html($o['state']??'NICHT_GEMESSEN').'</td></tr>';}echo '</table>';}
        echo '<details><summary>Speicherpflege</summary><p>Nach Sicherung können pausierte Gruppen archiviert und unzugeordnete Treffer ab 90 Tagen komprimiert werden. Bestellmarker bleiben erhalten. Gesicherte Gruppen lassen sich über den Datenimport wieder aufnehmen; nur ausdrücklich neu zugeordnete veraltete Messwerte sind für eine Aktualisierung zugelassen.</p>';self::form('clean');echo '<label><input type="checkbox" required name="approved" value="1"> Bericht gesichert</label><p><label><input type="checkbox" name="archive_paused" value="1"> Zusätzlich pausierte Gruppen aus der Arbeitsliste archivieren</label></p>';submit_button('Arbeitsliste und alte Treffer bereinigen');echo '</form></details>';
        echo '<p><strong>Keine Artikelveröffentlichung:</strong> Die bisherige Textschnittstelle unterstützt Produktvergleich noch nicht; Affiliate- und Handelsidentitäten müssen belegt werden.</p>';
    }
    public static function exportData(): array {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');[$s]=self::read();$legacy=self::legacy();$groups=self::groups($s);$originals=[];
        foreach([PV_Research_Pilot::KEY,PV_Research_Pilot::MARKET_KEY,PV_Research_Pilot::GROUP_KEY] as $key){$r=PV_Research_Pilot::read($key);if($r!==null)$originals[$key]=['sha256'=>self::hash($r),'report'=>$r];}
        $inspection=['state'=>'NOT_AVAILABLE'];
        // Existing read-only inspector, no separate report/button. Do not repeat the compiled historical analysis.
        if(defined('WP_PLUGIN_DIR')&&isset($originals[PV_Research_Pilot::KEY]))try{require_once __DIR__.'/inspection.php';$inspection=PV_Inspection::collect($originals[PV_Research_Pilot::KEY]['report'],self::file('analysis-summary.json'));unset($inspection['analysis']);}catch(Throwable $e){$inspection=['state'=>'NOT_AVAILABLE'];}
        return ['contract'=>'PV_WORKSPACE_EXPORT_V1','version'=>'0.7.0-dev','context'=>self::CTX,'exported_utc'=>gmdate('c'),'workspace'=>$s,'group_definitions'=>$groups,'editable_import_template'=>['contract'=>'PV_GROUP_IMPORT_V1','groups'=>array_map(static fn($g)=>['profile'=>$g['profile'],'seed'=>$g['seed']]+(self::knowledge($g)!==null?['knowledge'=>self::knowledge($g)]:[]),array_values($groups))],'bundled_knowledge'=>['camera'=>self::file('camera-knowledge.json'),'other_groups'=>self::file('hab-group-knowledge.json')],'legacy_costs'=>array_diff_key($legacy,['observations'=>true]),'legacy_observations'=>$legacy['observations'],'original_reports'=>$originals,'inventory_summary'=>self::inventorySummary($s),'catalog_summary'=>self::catalogSummary($s,$legacy),'editorial_preparation'=>self::editorialPreparation($s),'connection_check'=>$inspection,'publish_allowed'=>false];
    }
    public static function download(): void {
        if(!self::authorized())wp_die('Nicht freigegeben.','',['response'=>403]);check_admin_referer('pv_workspace_export');$out=self::json(self::exportData());if(strlen($out)>4194304)wp_die('Der Bericht ist zu groß. Keine Recherche gestartet.');nocache_headers();header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="Hab-und-Bewahr-Produktvergleich-Gesamtbericht.json"');echo $out;exit;
    }
}
