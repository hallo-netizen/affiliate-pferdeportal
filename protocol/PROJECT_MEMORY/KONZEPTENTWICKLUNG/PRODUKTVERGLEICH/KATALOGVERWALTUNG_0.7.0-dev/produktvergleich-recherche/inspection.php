<?php
/** Admin-only diagnostic. No external calls, no writes, no invocation of other plugins' business functions. */
if(!defined('ABSPATH'))exit;
final class PV_Inspection {
    private static function inPlugins(string $path): bool {
        $root=realpath(WP_PLUGIN_DIR);$file=realpath($path);return $root!==false&&$file!==false&&str_starts_with($file,$root.DIRECTORY_SEPARATOR);
    }
    private static function method(string $class,string $method): array {
        if(!class_exists($class,false)||!method_exists($class,$method))return ['present'=>false];
        $r=new ReflectionMethod($class,$method);$path=$r->getFileName();$start=$r->getStartLine();$end=$r->getEndLine();
        if(!is_string($path)||!self::inPlugins($path)||!is_int($start)||!is_int($end)||$end-$start>220)return ['present'=>true,'source_read'=>'UNAVAILABLE_OR_LIMIT'];
        $file=new SplFileObject($path,'r');$file->seek($start-1);$src='';
        while(!$file->eof()&&$file->key()<$end){$src.=$file->current();if(strlen($src)>32768)return ['present'=>true,'source_read'=>'LIMIT'];$file->next();}
        return ['present'=>true,'source_read'=>'OK','method_sha256'=>hash('sha256',$src),'exact_hook'=>str_contains($src,'ppar_affiliate_exact_product_requirements'),'fixed_type_file'=>str_contains($src,'k0-article-type-capabilities-v1.json'),'external_filter'=>str_contains($src,'apply_filters('),'product_limit'=>preg_match('/count\(\$product_ids\)\s*>=\s*(\d+)/',$src,$m)?(int)$m[1]:null,'empty_identifier_guard'=>str_contains($src,'if (!$identifiers)')||str_contains($src,'if(!$identifiers)')];
    }
    private static function types(): array {
        if(!class_exists('TXE_K0_Article_Types',false))return ['state'=>'CLASS_NOT_LOADED'];
        $r=new ReflectionClass('TXE_K0_Article_Types');$file=$r->getFileName();if(!is_string($file)||!self::inPlugins($file))return ['state'=>'SOURCE_UNAVAILABLE'];
        $path=dirname($file,2).'/contracts/k0-article-type-capabilities-v1.json';if(!self::inPlugins($path)||!is_file($path)||filesize($path)>32768)return ['state'=>'CONTRACT_NOT_READABLE'];
        $raw=file_get_contents($path);$j=json_decode($raw,true);if(!is_array($j)||!is_array($j['article_types']??null))return ['state'=>'CONTRACT_INVALID'];
        $types=array_values(array_filter(array_slice($j['article_types'],0,30),static fn($s)=>is_string($s)&&strlen($s)<=64));
        return ['state'=>'READ_ONLY_FILE','types'=>$types,'product_comparison_listed'=>in_array('Produktvergleich',$types,true),'file_sha256'=>hash('sha256',$raw)];
    }
    public static function collect(array $report,array $summary): array {
        if(!is_admin()||!current_user_can('manage_options')||!PV_Research_Pilot::allowed())throw new RuntimeException('NOT_AUTHORIZED');
        $before=get_num_queries();$start=hrtime(true);$mem=memory_get_usage();
        $hash=hash('sha256',json_encode($report,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
        $same=hash_equals($summary['report_sha256'],$hash);
        $classes=[];foreach(get_declared_classes() as $c){if(method_exists($c,'article_plan_exact_product_requirements')||method_exists($c,'article_plan_choose_products_only')){$classes[$c]=['requirements'=>self::method($c,'article_plan_exact_product_requirements'),'choose_products'=>self::method($c,'article_plan_choose_products_only'),'identifier_match'=>self::method($c,'affiliate_campaign_matches_exact_identifiers')];if(count($classes)>=5)break;}}
        // Metadata only; no plugin settings, keys, provider data, private paths or source text.
        if(!function_exists('get_plugins'))require_once ABSPATH.'wp-admin/includes/plugin.php';
        $active=(array)get_option('active_plugins',[]);$plugins=[];foreach(get_plugins() as $slug=>$p){if(in_array($slug,$active,true)&&count($plugins)<100)$plugins[]=['file'=>$slug,'name'=>substr((string)($p['Name']??''),0,120),'version'=>substr((string)($p['Version']??''),0,40)];}
        $types=self::types();$methods=['all'=>self::method('TXE_K0_Article_Types','all'),'supports'=>self::method('TXE_K0_Article_Types','supports')];
        // Bounded list of possible taxonomy nodes; no category decision or assignment here.
        $terms=get_terms(['taxonomy'=>'category','hide_empty'=>false,'search'=>'Überwachungskamera','number'=>30]);$categories=[];
        if(!is_wp_error($terms)&&is_array($terms)){foreach(array_slice($terms,0,30) as $t)$categories[]=['id'=>(int)$t->term_id,'name'=>substr((string)$t->name,0,200),'parent'=>(int)$t->parent];}
        global $wp_version;
        return ['contract'=>'PV_LIVE_INSPECTION_V1','version'=>'0.7.0-dev','portal'=>'hab_und_bewahr','checked_utc'=>gmdate('c'),'php_version'=>PHP_VERSION,'wordpress_version'=>(string)$wp_version,'original_report_matches'=>$same,'original_report_sha256'=>$hash,'original_report_bytes'=>strlen(json_encode($report,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)),'analysis'=>$same?$summary:null,'active_plugins'=>$plugins,'affiliate_interfaces'=>$classes,'text_type_contract'=>$types,'text_methods'=>$methods,'category_candidates'=>$categories,'category_read_error'=>is_wp_error($terms),'measurement'=>['scope'=>'ADMIN_INSPECTION_ONLY_NOT_FRONTEND_OR_TOTAL_DB','additional_queries'=>get_num_queries()-$before,'duration_ms'=>round((hrtime(true)-$start)/1000000,2),'memory_delta_bytes'=>memory_get_usage()-$mem],'external_requests'=>0,'writes_by_inspector'=>0,'publish_allowed'=>false];
    }
}
