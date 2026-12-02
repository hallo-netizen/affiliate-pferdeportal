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
        $v=self::json($s);if(strlen($v)>self::MAX_BYTES||count($s['groups'])>self::MAX_GROUPS||count($s['observations'])>self::MAX_TERMS||count($s['discoveries'])>self::MAX_DISCOVERIES||count($s['retired_terms']??[])>self::MAX_ARCHIVE_MARKERS||count($s['archived_groups']??[])>self::MAX_ARCHIVE_MARKERS||count($s['retired_discoveries']??[])>self::MAX_ARCHIVE_MARKERS)self::fail('SPEICHERGRENZE');return $v;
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
        $g=['profile'=>$p,'seed'=>self::word($g['seed']),'active'=>($g['active']??true)===true,'knowledge_ref'=>$previous['knowledge_ref']??null,'summary'=>$previous['summary']??null]+(isset($previous['knowledge'])?['knowledge'=>$previous['knowledge']]:[]);
        $groups[$id]=$g;self::validateRegistry($groups);unset($s['archived_groups'][$id]);$s['groups'][$id]=$g;$s=self::summaries($s,$old,[$id]);self::save($raw,$s);
    }
    /** Import reviewed group profiles and optional manufacturer dossiers, not a new program. */
    public static function import(string $json): void {
        if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');if(strlen($json)>65536)self::fail('IMPORT_ZU_GROSS');$j=json_decode($json,true,64,JSON_THROW_ON_ERROR);
        if(($j['contract']??null)!=='PV_GROUP_IMPORT_V1'||!is_array($j['groups']??null)||count($j['groups'])<1||count($j['groups'])>12)self::fail('IMPORT_FORMAT');
        [$s,$raw]=self::read();self::ready($s);$old=self::legacy();$groups=self::groups($s);$changed=[];
        foreach($j['groups'] as $g){$p=self::validateProfile($g['profile']??[]);$id=self::groupId($p['group']);if(isset($changed[$id]))self::fail('GRUPPE_DOPPELT');$prev=$groups[$id]??null;$record=['profile'=>$p,'seed'=>self::word($g['seed']??null),'active'=>true,'knowledge_ref'=>$prev['knowledge_ref']??null,'summary'=>$prev['summary']??null];
            if(isset($g['knowledge'])){$k=$g['knowledge'];if(!is_array($k)||($k['knowledge']['group']??null)!==$p['group']||!is_array($k['knowledge']['products']??null)||count($k['knowledge']['products'])>20||!is_array($k['criteria']??null)||count($k['criteria'])>30||strlen(self::json($k))>40000)self::fail('WISSEN_FORMAT');$date=$k['knowledge']['checked_on']??'';if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||strtotime($date.'T00:00:00Z')===false||strtotime($date.'T00:00:00Z')>time())self::fail('WISSEN_DATUM');PV_Identity::prepare($k['knowledge'],$date);$record['knowledge']=$k;}
            elseif(isset($prev['knowledge']))$record['knowledge']=$prev['knowledge'];
            $groups[$id]=$record;unset($s['archived_groups'][$id]);$s['groups'][$id]=$record;$changed[$id]=true;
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
    private static function summaries(array $s,array $legacy,?array $only=null): array {
        $obs=self::observations($s,$legacy);$now=time();foreach(self::groups($s) as $id=>$g){if($only!==null&&!in_array($id,$only,true))continue;if(!$g['active'])continue;
            $part=[];foreach(self::terms($g['profile']) as $term)if(isset($obs[$term]))$part[$term]=self::current($obs[$term],$now);$k=self::knowledge($g);$date=$k['knowledge']['checked_on']??null;$valid=is_string($date)&&($t=strtotime($date.'T00:00:00Z'))!==false&&$t<=$now&&$now-$t<=180*86400;
            $digest=self::hash([$g['profile'],$part,$k,$valid]);if(($g['summary']['digest']??null)===$digest)continue;
            try{$e=PV_Demand_Evidence::evaluateStored($g['profile'],$part);$signals=[];foreach($e['signals'] as $key=>$sig)$signals[$key]=['type'=>$sig['type'],'volume'=>$sig['max_observed_volume'],'states'=>array_column($sig['terms'],'state','keyword')];
                $sum=['digest'=>$digest,'signals'=>$signals,'market_sample'=>$e['market_sample'],'comparison_status'=>$valid?'REVIEW_REQUIRED':'PRODUCT_FACTS_REQUIRED_OR_STALE','publish_allowed'=>false];
                if($valid){$identity=PV_Identity::prepare($k['knowledge'],$date);$d=PV_Comparison::draft($e,$k['knowledge'],$k['criteria'],$identity);$sum['comparison_status']=$d['status'];$sum['selected_ids']=array_keys($d['products']);$sum['unresolved']=$d['unresolved'];$sum['recommendations']=$d['recommendations'];if(($d['contract']??null)==='PV_COMPARISON_DRAFT_V1')$sum['affiliate_preview']=PV_Identity::requirements($d,$identity);}
            }catch(Throwable $ex){$sum=['digest'=>$digest,'comparison_status'=>'GROUP_REVIEW_REQUIRED','publish_allowed'=>false];}
            // Store only the derived output; references to the original evidence stay in the profile and cache.
            if(strlen(self::json($sum))>24000)$sum=['digest'=>$digest,'comparison_status'=>'GROUP_REVIEW_REQUIRED_SIZE','publish_allowed'=>false];
            $g['summary']=$sum;$s['groups'][$id]=$g;
        }return $s;
    }
    public static function evaluateAll(): void {if(!self::authorized())self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();self::ready($s);$s=self::summaries($s,self::legacy());self::save($raw,$s);}
    /** Free planning on saved topics. One request per execution, no hidden loop. */
    public static function plan(array $s,array $legacy,string $mode,string $group='all',int $now=0): array {
        $now=$now?:time();$s=self::roll($s);$groups=self::groups($s);$obs=self::observations($s,$legacy);$cfg=$s['settings'];$available=max(0,min($cfg['run_micros'],$cfg['monthly_micros']-$s['spent_micros']-$s['reserved_unknown_micros']-$legacy['month_micros']-$legacy['month_unknown_micros']));
        $limit=$available<$cfg['task_micros']?0:min(60,intdiv($available-$cfg['task_micros'],$cfg['item_micros']));$all=[];$deferred=0;$reused=0;$owner=[];
        if(!in_array($mode,['measure','refresh','discover','discover_refresh'],true)||($group!=='all'&&!isset($groups[$group])))self::fail('AUFTRAG_UNGUELTIG');
        if($s['pending']!==null||$s['price_hold'])return ['status'=>'GESPERRT','mode'=>$mode,'group'=>$group,'keywords'=>[],'estimated_micros'=>0,'available_micros'=>$available];
        if(in_array($mode,['discover','discover_refresh'],true)){
            foreach($groups as $id=>$g){if(!$g['active']||($group!=='all'&&$group!==$id))continue;$seed=$g['seed'];$dk=hash('sha256',$seed);$prior=$s['discoveries'][$dk]??$s['retired_discoveries'][$dk]??$legacy['discovery_seeds'][$dk]??null;$eligible=$mode==='discover'?$prior===null:($prior!==null&&($prior['state']??null)==='ERHALTEN'&&$now-$prior['at']>=self::FRESH_DAYS*86400);if(!$eligible){$reused++;continue;}$all=[$seed];$group=$id;break;}
            $max=min(30,$limit);if((count($s['discoveries'])>=self::MAX_DISCOVERIES&&(!isset($dk)||!isset($s['discoveries'][$dk])))||count($s['observations'])+$max>self::MAX_TERMS||strlen(self::json($s))+($max*self::MAX_ROW)+100000>self::MAX_BYTES)$max=0;
            if(!$all||$max<1)$all=[];$count=$all?$max:0;
        }else{
            self::validateRegistry($groups);
            foreach($groups as $id=>$g){if(!$g['active']||($group!=='all'&&$group!==$id))continue;foreach(self::terms($g['profile']) as $term){$o=$obs[$term]??null;$eligible=$mode==='measure'?$o===null:($o!==null&&in_array($o['state']??null,['MEASURED','ARCHIVED'],true)&&$now-$o['at']>=self::FRESH_DAYS*86400);if(!$eligible){$reused++;continue;}$all[$term]=$term;$owner[$term]=$id;}}
            $max=max(0,min($limit,self::MAX_TERMS-count($s['observations']),intdiv(max(0,self::MAX_BYTES-strlen(self::json($s))-100000),self::MAX_ROW)));$deferred=max(0,count($all)-$max);$all=array_slice(array_values($all),0,$max);$count=count($all);
        }
        $estimate=$all?$cfg['task_micros']+$count*$cfg['item_micros']:0;
        return ['status'=>$all?'BEREIT':'NICHTS_ODER_GRENZE','mode'=>$mode,'group'=>$group,'keywords'=>$all,'owners'=>array_intersect_key($owner,array_fill_keys($all,true)),'limit'=>$count,'estimated_micros'=>$estimate,'available_micros'=>$available,'deferred'=>$deferred,'reused'=>$reused,'month'=>$s['month']];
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
        // Persist the purchase and current evidence even if deriving one group fails.
        try{$s=self::summaries($s,$legacy);self::serialize($s);}catch(Throwable $ex){foreach($s['groups'] as &$g){$g['summary']=null;}unset($g);$s['last']['evaluation']='AUSWERTUNG_OFFEN';self::serialize($s);}return $s;
    }
    /** Deliberate release after an interrupted request, keeping its purchase reserved, not retrying it. */
    public static function resolveInterrupted(bool $confirmed): void {if(!self::authorized()||!$confirmed)self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();if($s['pending']===null||time()-$s['pending']['at']<300)self::fail('ABRUF_NOCH_RESERVIERT');$s=self::finish($s,self::legacy(),null,'ABRUF_UNKLAR');self::save($raw,$s);}
    /** After explicit backup: remove paused group definitions and old unassigned observations. */
    public static function clean(bool $confirmed,bool $archivePaused=false): void {
        if(!self::authorized()||!$confirmed)self::fail('NICHT_FREIGEGEBEN');[$s,$raw]=self::read();self::ready($s);$now=time();
        if($archivePaused)foreach(self::groups($s) as $id=>$g)if(!$g['active']){unset($s['groups'][$id]);$s['archived_groups'][$id]=$now;}
        $owned=[];$activeSeeds=[];foreach(self::groups($s) as $g){foreach(self::terms($g['profile']) as $t)$owned[$t]=true;if($g['active'])$activeSeeds[hash('sha256',$g['seed'])]=true;}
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
            case 'run':$message=self::run(self::posted('mode'),self::posted('group'),self::posted('token'),self::posted('approved')==='1');break;
            case 'resolve':self::resolveInterrupted(self::posted('approved')==='1');break;
            case 'clean':self::clean(self::posted('approved')==='1',self::posted('archive_paused')==='1');break;
            default:self::fail('AKTION_UNGUELTIG');
        }}catch(Throwable $e){$m=$e->getMessage();$message=preg_match('/^[A-Z_]{3,80}$/D',$m)?$m:'FEHLER_KEIN_NEUSTART';}
        wp_safe_redirect(admin_url('admin.php?page=pv-research-pilot&pv_notice='.rawurlencode($message)));exit;
    }
    private static function form(string $a): void {echo '<form method="post"'.($a==='import'?' enctype="multipart/form-data"':'').' action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="pv_workspace"><input type="hidden" name="pv_action" value="'.esc_attr($a).'">';wp_nonce_field('pv_workspace');}
    private static function money(int $v): string {return number_format($v/1000000,6,',','.');}
    public static function page(): void {
        if(!self::authorized())return;[$s,$raw]=self::read();$legacy=self::legacy();$groups=self::groups($s);$obs=self::observations($s,$legacy);$now=time();$notice=$_GET['pv_notice']??'';if(is_string($notice)&&preg_match('/^[A-Z_]{3,80}$/D',$notice))echo '<p><strong>'.esc_html($notice).'</strong></p>';
        echo '<p>Neue Themen, Modelle und Bedürfnisse hier verwalten. Keine Neuinstallation für weitere Rechercheaufträge. Keine automatischen Käufe beim Öffnen dieser Seite.</p><p>Gesicherte bisherige Kosten: '.esc_html(self::money($legacy['known_micros']+$s['lifetime_known_micros'])).' USD; unklar reserviert: '.esc_html(self::money($legacy['unknown_micros']+$s['lifetime_unknown_micros'])).' USD. Eigener Speicher: '.strlen($raw??'').' / '.self::MAX_BYTES.' Bytes; '.count($groups).' / '.self::MAX_GROUPS.' Gruppen; '.count($s['observations']).' / '.self::MAX_TERMS.' neue Suchbeobachtungen.</p>';
        echo '<p><a class="button" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=pv_workspace_export'),'pv_workspace_export')).'">Gesamten Recherchebericht herunterladen</a></p>';
        if($s['last'])echo '<p>Letzter Abruf: '.esc_html($s['last']['status']).' – '.(int)$s['last']['returned'].' Treffer. Kein automatischer Neuabruf.</p>';
        if($s['pending']){echo '<p><strong>Ein Abruf ist reserviert. Anbieterstatus prüfen; nicht erneut bestellen.</strong></p>';self::form('resolve');echo '<label><input type="checkbox" required name="approved" value="1"> Anbieterstatus geprüft; unklaren Auftrag ohne erneute Bestellung abschließen (frühestens nach 5 Minuten).</label>';submit_button('Reservierung abschließen');echo '</form>';return;}
        echo '<h2>1. Kostenrahmen</h2>';self::form('settings');echo '<p>Monatsbudget (USD, 0 = keine Bestellung): <input name="monthly" value="'.esc_attr(self::money($s['settings']['monthly_micros'])).'" required> &nbsp; Limit je Abruf: <input name="run" value="'.esc_attr(self::money($s['settings']['run_micros'])).'" required></p><details><summary>Tarifannahmen prüfen</summary><p>Aufgabe: <input name="task" value="'.esc_attr(self::money($s['settings']['task_micros'])).'" required> je Treffer: <input name="item" value="'.esc_attr(self::money($s['settings']['item_micros'])).'" required> USD. Anbieterpreis kann abweichen; bei Abweichung keine weitere Bestellung.</p><label><input type="checkbox" name="clear_hold" value="1"> Tarif geprüft, Kostensperre aufheben</label></details>';submit_button('Kostenrahmen speichern');echo '</form>';
        echo '<h2>2. Produktgruppen</h2><table class="widefat striped"><thead><tr><th>Gruppe</th><th>Suchbegriffe</th><th>Bekannt / fehlend</th><th>Vergleich</th></tr></thead><tbody>';
        foreach($groups as $id=>$g){$terms=self::terms($g['profile']);$known=count(array_intersect($terms,array_keys($obs)));$url=admin_url('admin.php?page=pv-research-pilot&pv_group='.$id);echo '<tr><td><a href="'.esc_url($url).'">'.esc_html($g['profile']['group']).'</a>'.($g['active']?'':' (pausiert)').'</td><td>'.count($terms).'</td><td>'.$known.' / '.(count($terms)-$known).'</td><td>'.esc_html($g['summary']['comparison_status']??'Noch nicht ausgewertet').'</td></tr>';}
        echo '</tbody></table>';self::form('evaluate');submit_button('Gespeicherte Daten kostenfrei auswerten');echo '</form>';
        $edit=$_GET['pv_group']??'';$g=is_string($edit)?($groups[$edit]??null):null;$name=$g['profile']['group']??'';$seed=$g['seed']??'';$candidate=$_GET['pv_candidate']??'';if(!$g&&is_string($candidate)&&strlen($candidate)<=160){$name=$candidate;$seed=$candidate;}
        echo '<h3>'.($g?'Gruppe bearbeiten':'Neue Produktgruppe anlegen').'</h3><p>Pro Zeile ein Modell oder Bedürfnis. Schreibvarianten desselben Begriffs mit | trennen. Modellnamen nur nach Produktrecherche zuordnen.</p>';self::form('save');echo '<p>Name: <input name="name" required value="'.esc_attr($name).'"> Suchthema: <input name="seed" required value="'.esc_attr($seed).'"></p>';
        foreach(['model'=>['models','Konkrete Modellnamen'],'need'=>['needs','Kundenbedürfnisse'],'comparison'=>['comparisons','Vergleichssuchen']] as $type=>[$field,$label]){$lines=[];foreach($g['profile']['signals']??[] as $sig)if($sig['type']===$type)$lines[]=implode(' | ',$sig['terms']);echo '<p><label>'.esc_html($label).'<br><textarea name="'.$field.'" rows="4" cols="70">'.esc_textarea(implode("\n",$lines)).'</textarea></label></p>';}
        echo '<label><input type="checkbox" name="active" value="1" '.(($g['active']??true)?'checked':'').'> Für Recherche aktiv</label>';submit_button('Gruppe speichern');echo '</form>';
        echo '<details'.(isset($_GET['pv_cat_search'])?' open':'').'><summary>Vorhandene Kategorien und Unterseiten als Themenvorschläge</summary><p>Nur mögliche Recherchethemen, keine Kategoriezuordnung. Bis zu 30 Kategorien und 30 Unterseiten je Suche; keine automatische Bestellung.</p><form method="get"><input type="hidden" name="page" value="pv-research-pilot"><input name="pv_cat_search" placeholder="Suchwort (optional)"><button class="button">Themenvorschläge laden</button></form>';
        $q=$_GET['pv_cat_search']??null;if(is_string($q)&&strlen($q)<=80){$q=wp_unslash($q);$c=self::candidates($q);if($c){self::form('candidates');echo '<input type="hidden" name="search" value="'.esc_attr($q).'">';foreach($c as $id=>$item)echo '<p><label><input type="checkbox" name="pv_candidates[]" value="'.esc_attr($id).'"> '.esc_html($item['name']).' ('.esc_html($item['source']).')</label></p>';submit_button('Ausgewählte Themen übernehmen (kostenfrei)');echo '</form>';}else echo '<p>Keine passenden Vorschläge gefunden.</p>';}
        echo '</details><details><summary>Mehrere Gruppen und Herstellerwissen als Daten importieren</summary><p>Format PV_GROUP_IMPORT_V1, bis zu 12 Gruppen pro Datei; keine neuen Plugins nötig. Profile und belegte Produktdaten müssen fachlich geprüft sein. Import erzeugt keine Artikel und keine Abfrage.</p>';self::form('import');echo '<p>JSON-Datei (bis 64 KiB): <input type="file" name="profile_file" accept=".json,application/json"></p><p>Oder JSON-Text einfügen:</p><textarea name="profile_json" rows="5" cols="75" placeholder="{&quot;contract&quot;:&quot;PV_GROUP_IMPORT_V1&quot;,&quot;groups&quot;:[]}"></textarea><p><label><input type="checkbox" required name="reviewed" value="1"> Fachliche Zuordnung und Quellen geprüft</label></p>';submit_button('Daten importieren');echo '</form></details>';
        echo '<h2>3. Recherche starten</h2><p>Übergreifend werden bis zu 60 neue exakte Begriffe zusammen bestellt. Ideensuche untersucht jeweils ein Thema. Eine erfolgreiche Ideensuche darf nach 30 Tagen gezielt aktualisiert werden. Aktualisierung betrifft gemessene Daten älter als 30 Tage oder inzwischen zugeordnete, bereinigte Alttreffer. Jeder Abruf muss bestätigt werden.</p>';
        $selected=$_GET['pv_plan_group']??'all';if(!is_string($selected)||($selected!=='all'&&!isset($groups[$selected])))$selected='all';echo '<form method="get"><input type="hidden" name="page" value="pv-research-pilot"><select name="pv_plan_group"><option value="all">Alle aktiven Gruppen</option>';foreach($groups as $id=>$gg)echo '<option value="'.esc_attr($id).'" '.($selected===$id?'selected':'').'>'.esc_html($gg['profile']['group']).'</option>';echo '</select> <button class="button">Auswahl anzeigen</button></form>';
        foreach(['measure'=>'Neue Modell-/Bedarfssuchen messen','discover'=>'Suchideen entdecken','refresh'=>'Ältere Messwerte aktualisieren','discover_refresh'=>'Ältere Suchideen erneut entdecken'] as $mode=>$label){$p=self::plan($s,$legacy,$mode,$selected,$now);echo '<h3>'.esc_html($label).'</h3>';if($p['status']!=='BEREIT'){echo '<p>'.($p['status']==='GESPERRT'?'Abruf gesperrt: Kostenabweichung oder Reservierung.':($p['available_micros']<=$s['settings']['task_micros']?'Kein ausreichendes freigegebenes Budget.':'Keine neuen fälligen Begriffe oder Speichergrenze erreicht.')).'</p>';continue;}echo '<p>'.esc_html(implode(', ',$p['keywords'])).' – geschätzte Höchstkosten: '.esc_html(self::money($p['estimated_micros'])).' USD; verfügbar: '.esc_html(self::money($p['available_micros'])).' USD. '.(int)$p['deferred'].' weitere Begriffe zurückgestellt.</p>';self::form('run');foreach(['mode'=>$mode,'group'=>$selected,'token'=>self::planToken($p)] as $key=>$v)echo '<input type="hidden" name="'.$key.'" value="'.esc_attr($v).'">';echo '<label><input type="checkbox" name="approved" value="1" required> Ich bestätige diesen Abruf</label>';submit_button($label);echo '</form>';}
        echo '<h2>4. Ergebnisse und offene Zuordnungen</h2><p>Ideen sind unklassifizierte Suchphrasen, keine automatisch bestätigten Modelle. Gespeicherte Werte sind keine getesteten Produkte oder Marktanteile.</p>';
        foreach($s['discoveries'] as $d){echo '<details><summary>'.esc_html($d['seed'].' – '.$d['state']).'</summary><table class="widefat"><tr><th>Suchidee</th><th>Suchvolumen</th></tr>';foreach($d['terms'] as $term){$o=$obs[$term]??null;echo '<tr><td>'.esc_html($term).'</td><td>'.esc_html($o['row']['search_volume']??'unbekannt').'</td></tr>';}echo '</table></details>';}
        if($g){echo '<h3>'.esc_html($g['profile']['group']).'</h3><table class="widefat"><tr><th>Suchbegriff</th><th>Suchvolumen</th><th>Status</th></tr>';foreach(self::terms($g['profile']) as $term){$o=isset($obs[$term])?self::current($obs[$term],$now):null;echo '<tr><td>'.esc_html($term).'</td><td>'.esc_html($o['row']['search_volume']??'unbekannt').'</td><td>'.esc_html($o['state']??'NICHT_GEMESSEN').'</td></tr>';}echo '</table>';}
        echo '<details><summary>Speicherpflege</summary><p>Nach Sicherung können pausierte Gruppen archiviert und unzugeordnete Treffer ab 90 Tagen komprimiert werden. Bestellmarker bleiben erhalten. Gesicherte Gruppen lassen sich über den Datenimport wieder aufnehmen; nur ausdrücklich neu zugeordnete veraltete Messwerte sind für eine Aktualisierung zugelassen.</p>';self::form('clean');echo '<label><input type="checkbox" required name="approved" value="1"> Bericht gesichert</label><p><label><input type="checkbox" name="archive_paused" value="1"> Zusätzlich pausierte Gruppen aus der Arbeitsliste archivieren</label></p>';submit_button('Arbeitsliste und alte Treffer bereinigen');echo '</form></details>';
        echo '<p><strong>Keine Artikelveröffentlichung:</strong> Die bisherige Textschnittstelle unterstützt Produktvergleich noch nicht; Affiliate- und Handelsidentitäten müssen belegt werden.</p>';
    }
    public static function download(): void {
        if(!self::authorized())wp_die('Nicht freigegeben.','',['response'=>403]);check_admin_referer('pv_workspace_export');[$s]=self::read();$legacy=self::legacy();$out=['contract'=>'PV_WORKSPACE_EXPORT_V1','version'=>'0.5.0','context'=>self::CTX,'exported_utc'=>gmdate('c'),'workspace'=>$s,'group_definitions'=>self::groups($s),'editable_import_template'=>['contract'=>'PV_GROUP_IMPORT_V1','groups'=>array_map(static fn($g)=>['profile'=>$g['profile'],'seed'=>$g['seed']]+(self::knowledge($g)!==null?['knowledge'=>self::knowledge($g)]:[]),array_values(self::groups($s)))],'bundled_knowledge'=>['camera'=>self::file('camera-knowledge.json'),'other_groups'=>self::file('hab-group-knowledge.json')],'legacy_costs'=>array_diff_key($legacy,['observations'=>true]),'legacy_observations'=>$legacy['observations'],'publish_allowed'=>false];nocache_headers();header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="Hab-und-Bewahr-Produktvergleich-Rechercheverwaltung.json"');echo self::json($out);exit;
    }
}
