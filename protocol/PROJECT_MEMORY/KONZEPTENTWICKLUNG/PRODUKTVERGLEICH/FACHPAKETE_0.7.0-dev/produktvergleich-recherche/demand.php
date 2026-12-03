<?php
/** Shared, pure demand-evidence function. No WordPress, network or database writes. */
final class PV_Demand_Evidence {
    private static function key(string $s): string {
        return strtolower(strtr(trim(preg_replace('/\s+/u',' ',$s)??''),['Ä'=>'ä','Ö'=>'ö','Ü'=>'ü','ẞ'=>'ß']));
    }
    private static function fail(string $reason): void { throw new InvalidArgumentException($reason); }
    // Controlled phrase rules extend ONLY unassigned terms. Existing exact ownership wins.
    // These are group-profile data, not a second decision maker or an AI relevance claim.
    private static function tokens(string $s): string {
        return ' '.trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',self::key($s))??'').' ';
    }
    private static function matches(string $term,array $rule): bool {
        $hay=self::tokens($term);
        foreach($rule['all'] as $phrase)if(!str_contains($hay,self::tokens($phrase)))return false;
        // Unknown modifiers (including an unknown brand, product variant or negation) stay unresolved.
        $vocabulary=[];foreach(array_merge($rule['all'],$rule['allow']??[]) as $phrase)foreach(explode(' ',trim(self::tokens($phrase))) as $word)$vocabulary[$word]=true;
        foreach(explode(' ',trim($hay)) as $word)if(!isset($vocabulary[$word]))return false;
        return true;
    }
    private static function extendProfile(array $profile,array $terms): array {
        $signals=$profile['signals']??[];
        if(!is_array($signals)||count($signals)>80||count($terms)>74)self::fail('PROFILE_LIMIT');
        $owned=[];$rules=[];$total=0;
        foreach($signals as $id=>$s){
            foreach($s['terms']??[] as $t){if(!is_string($t)||strlen($t)>250)self::fail('KEYWORD_INVALID');$owned[self::key($t)]=true;}
            foreach($s['rules']??[] as $rule){
                if(++$total>80||!is_array($rule)||!in_array($s['type']??null,['need','context','other'],true)||!is_array($rule['all']??null)||count($rule['all'])<2||count($rule['all'])>8||!is_array($rule['allow']??[])||count($rule['allow']??[])>24)self::fail('RULE_INVALID');
                foreach(array_merge($rule['all'],$rule['allow']??[]) as $phrase)if(!is_string($phrase)||strlen($phrase)>80||self::tokens($phrase)==='  ')self::fail('RULE_INVALID');
                $rules[$id][]=$rule;
            }
        }
        $ambiguous=[];
        foreach($terms as $term){
            if(isset($owned[$term]))continue;
            $hits=[];foreach($rules as $id=>$list)foreach($list as $rule)if(self::matches($term,$rule)){$hits[$id]=true;break;}
            if(count($hits)===1){$id=array_key_first($hits);$signals[$id]['terms'][]=$term;}
            elseif(count($hits)>1)$ambiguous[$term]=array_keys($hits);
        }
        return [$signals,$ambiguous];
    }
    /** Prepare at most one bounded batch from already evaluated evidence; no I/O or dispatch. */
    public static function planOverview(array $evidence,array $context,array $terms,int $limit,int $budgetMicros,int $taskMicros,int $itemMicros): array {
        if(($evidence['contract']??null)!=='PV_DEMAND_EVIDENCE_V1')self::fail('EVIDENCE_INVALID');
        foreach(['portal','group','location','language'] as $k)if(!is_string($context[$k]??null)||($evidence[$k]??null)!==$context[$k])self::fail('CONTEXT_MISMATCH');
        if($limit<1||$limit>60||$budgetMicros<0||$taskMicros<=0||$itemMicros<=0||count($terms)>120)self::fail('PLAN_LIMIT_INVALID');
        $known=[];foreach($evidence['signals']??[] as $signal)foreach($signal['terms']??[] as $row)if(($row['state']??null)!=='NOT_MEASURED')$known[$row['keyword']]=true;
        foreach(array_merge($evidence['unassigned_terms']??[],$evidence['unreturned_requested_terms']??[]) as $term)$known[$term]=true;
        $pending=[];$reused=[];foreach($terms as $term){if(!is_string($term))self::fail('KEYWORD_INVALID');$key=self::key($term);if($key===''||preg_match('/[\x00-\x1f\x7f]/',$key)||preg_match_all('/./us',$key)>80||count(explode(' ',$key))>10)self::fail('KEYWORD_INVALID');if(isset($known[$key])){$reused[$key]=true;continue;}$pending[$key]=true;}
        $capacity=$budgetMicros<$taskMicros?0:min($limit,intdiv($budgetMicros-$taskMicros,$itemMicros));
        $batch=array_slice(array_keys($pending),0,$capacity);$remaining=array_slice(array_keys($pending),$capacity);
        return ['status'=>$batch?'PLANNED_NOT_DISPATCHED':($remaining?'BUDGET_INSUFFICIENT':'NOTHING_TO_FETCH'),'context'=>$context,'keywords'=>$batch,'already_observed_or_attempted'=>array_keys($reused),'deferred'=>$remaining,'estimated_max_micros'=>$batch?$taskMicros+count($batch)*$itemMicros:0];
    }
    public static function evaluate(array $report,array $profile,?array $supplement=null): array {
        return self::evaluateInternal($report,$profile,$supplement,false);
    }
    private static function evaluateInternal(array $report,array $profile,?array $supplement,bool $partition): array {
        if (($report['contract']??null)!==($partition?'PV_GROUP_BATCH_PARTITION_V1':'PV_RESEARCH_PILOT_V1')||($report['status']??null)!=='ERLEDIGT') self::fail('RESEARCH_NOT_COMPLETE');
        foreach(['portal','group','location','language'] as $k) if (!is_string($profile[$k]??null)||($report[$k]??null)!==$profile[$k]) self::fail('CONTEXT_MISMATCH');
        $requests=$report['requests']??null;
        if(!is_array($requests)||count($requests)<1||count($requests)>2)self::fail('REQUEST_LIMIT');
        $baseCost=$report['actual_cost_usd']??null;
        if($partition&&($supplement!==null||count($requests)!==1||($requests[0]['source']??null)!=='keyword_overview'))self::fail('PARTITION_INVALID');
        if($supplement!==null){
            if(($supplement['contract']??null)!=='PV_MARKET_SUPPLEMENT_V1'||($supplement['status']??null)!=='ERLEDIGT'||!hash_equals(hash('sha256',json_encode($report,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)),(string)($supplement['report_sha256']??'')))self::fail('SUPPLEMENT_CONTEXT');
            $extra=$supplement['request']??null;
            if(!is_array($extra)||($extra['source']??null)!=='keyword_overview'||($extra['status']??null)!=='ERHALTEN'||!is_numeric($extra['cost_usd']??null)||!is_numeric($baseCost))self::fail('SUPPLEMENT_INVALID');
            $requests[]=$extra;$baseCost+=(float)$extra['cost_usd'];
        }
        $records=[];$requested=[];$count=0;$seenSources=[];$cost=0.0;$monthly=[];
        foreach($requests as $idx=>$req){
            $source=$req['source']??null;
            if(!in_array($source,['keyword_ideas','keyword_overview'],true)||(isset($seenSources[$source])&&!($supplement!==null&&$idx===count($requests)-1&&$source==='keyword_overview'))||($req['status']??null)!=='ERHALTEN')self::fail('REQUEST_INVALID');
            $seenSources[$source]=true;
            if(($req['params']['location_name']??null)!==$report['location']||($req['params']['language_name']??null)!==$report['language'])self::fail('REQUEST_CONTEXT_MISMATCH');
            if(!$partition){if(!is_numeric($req['cost_usd']??null)||!is_finite((float)$req['cost_usd'])||(float)$req['cost_usd']<0)self::fail('COST_INVALID');$cost+=(float)$req['cost_usd'];}
            $rows=$req['rows']??null;$limit=$source==='keyword_ideas'?50:($partition?60:12);
            if(!is_array($rows)||count($rows)>$limit)self::fail('ROW_LIMIT');
            if($source==='keyword_overview'){
                $terms=$req['params']['keywords']??null;
                if(!is_array($terms)||count($terms)>($partition?60:12))self::fail('REQUEST_LIMIT');
                foreach($terms as $term){if(!is_string($term))self::fail('KEYWORD_INVALID');$k=self::key($term);if($supplement!==null&&$idx===count($requests)-1&&(isset($requested[$k])||isset($records[$k])))self::fail('SUPPLEMENT_REORDERS_TERM');$requested[$k]=true;}
            }
            foreach($rows as $row){
                if(!is_array($row)||!is_string($row['keyword']??null)||strlen($row['keyword'])>250||self::key($row['keyword'])===''||($row['source']??null)!==$source)self::fail('ROW_INVALID');
                $key=self::key($row['keyword']);
                if($source==='keyword_overview'&&!in_array($key,array_map([self::class,'key'],$req['params']['keywords']),true))self::fail('UNREQUESTED_OVERVIEW');
                $v=$row['search_volume']??null;
                if($v!==null&&(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0))self::fail('VOLUME_INVALID');
                // References, not a second copy of full monthly histories or a new editorial decision.
                if($supplement!==null||$partition)$monthly[$key][]=$row['monthly_searches']??null;
                $records[$key][]=['volume'=>$v===null?null:(float)$v,'intent'=>$row['intent']??null,'metrics_updated'=>$row['metrics_updated']??null,'source'=>$source];$count++;
            }
        }
        if(!$partition&&(!is_numeric($baseCost)||abs((float)$baseCost-$cost)>0.0000001))self::fail('COST_MISMATCH');
        $result=self::summarize($profile,$records,$requested,$count,$partition?null:$cost,$report['completed_utc']??null);
        $signals=$result['signals'];
        if($supplement!==null){
            // Same research owner; descriptive sample evidence, never a selection or market-share claim.
            if(array_key_exists('total_cost_usd',$supplement)&&(!is_numeric($supplement['total_cost_usd'])||abs((float)$supplement['total_cost_usd']-$cost)>0.0000001))self::fail('SUPPLEMENT_COST_MISMATCH');
            $result['market_sample']=self::marketSample($signals,$monthly);
        }
        if($partition){$result['cost_scope']='SHARED_BATCH_NOT_ALLOCATED';$result['market_sample']=self::marketSample($signals,$monthly);}
        return $result;
    }
    private static function summarize(array $profile,array $records,array $requested,int $count,?float $cost,?string $completed): array {
        $owner=[];$signals=[];
        [$definitions,$ambiguous]=self::extendProfile($profile,array_keys($records));
        foreach($definitions as $id=>$s){
            if(!is_string($id)||!in_array($s['type']??null,['model','comparison','need','context','other'],true)||!is_array($s['terms']??null)||!$s['terms'])self::fail('SIGNAL_INVALID');
            $terms=[];$values=[];$conflict=false;
            foreach($s['terms'] as $term){
                if(!is_string($term)||self::key($term)==='')self::fail('KEYWORD_INVALID');
                $k=self::key($term);if(isset($owner[$k]))self::fail('DUPLICATE_OWNERSHIP');$owner[$k]=$id;
                $e=$records[$k]??[];$known=[];foreach($e as $r)if($r['volume']!==null)$known[(string)$r['volume']]=$r['volume'];
                $state=count($known)>1?'CONFLICT':(count($known)===1?'MEASURED':($e?'VALUE_MISSING':(isset($requested[$k])?'NOT_RETURNED':'NOT_MEASURED')));
                $volume=$state==='MEASURED'?reset($known):null;
                if($state==='CONFLICT')$conflict=true;
                if($volume!==null)$values[]=$volume;
                $terms[]=['keyword'=>$k,'state'=>$state,'volume'=>$volume,'evidence'=>$e];
            }
            // Max is a conservative signal across potentially overlapping queries, not a summed market volume.
            $signals[$id]=['type'=>$s['type'],'scope'=>$s['scope']??'unresolved','max_observed_volume'=>$conflict||!$values?null:max($values),'terms'=>$terms];
        }
        $result=['contract'=>'PV_DEMAND_EVIDENCE_V1','portal'=>$profile['portal'],'group'=>$profile['group'],'location'=>$profile['location'],'language'=>$profile['language'],'report_completed_utc'=>$completed,'rows'=>$count,'unique_terms'=>count($records),'cost_usd'=>$cost,'signals'=>$signals,'unassigned_terms'=>array_values(array_diff(array_keys($records),array_keys($owner))),'unreturned_requested_terms'=>array_values(array_diff(array_keys($requested),array_keys($records))),'ambiguous_terms'=>$ambiguous];
        return $result;
    }
    /** Assign only terms matched by a unique existing approved scope rule. No new rule or model inferred. */
    public static function assignDiscovered(array $profile,array $terms): array {
        $terms=array_values(array_unique(array_map([self::class,'key'],$terms)));[$signals,$ambiguous]=self::extendProfile($profile,$terms);
        $n=0;foreach($signals as $s)$n+=count($s['terms']);if($n>74)return $profile;
        $profile['signals']=$signals;return $profile;
    }
    /** Same owner, existing current observations and explicit profile; not a new provider receipt. */
    public static function evaluateStored(array $profile,array $observations): array {
        $records=[];$requested=[];$monthly=[];$unknown=[];$count=0;
        foreach($profile['signals'] as $signal)foreach($signal['terms'] as $term){
            $k=self::key($term);$o=$observations[$k]??null;if(!$o)continue;
            $requested[$k]=true;
            if(in_array($o['state'],['UNCLEAR','CONFLICT','STALE','ARCHIVED'],true))$unknown[$k]=$o['state'];
            // Only exact stored observations, never a made-up provider response.
            if(!is_array($o['row']??null)||in_array($o['state'],['UNCLEAR','CONFLICT','STALE','ARCHIVED'],true))continue;
            $r=$o['row'];$v=$r['search_volume']??null;
            $records[$k][]=['volume'=>is_numeric($v)?(float)$v:null,'intent'=>$r['intent']??null,'metrics_updated'=>$r['metrics_updated']??null,'source'=>$r['source']??null];
            $monthly[$k][]=$r['monthly_searches']??null;$count++;
        }
        $result=self::summarize($profile,$records,$requested,$count,null,null);
        foreach($result['signals'] as &$signal){foreach($signal['terms'] as &$term){if(isset($unknown[$term['keyword']])){$term['state']=$unknown[$term['keyword']];$term['volume']=null;if($term['state']==='CONFLICT')$signal['max_observed_volume']=null;}}unset($term);}unset($signal);
        $result['market_sample']=self::marketSample($result['signals'],$monthly);$result['cost_scope']='SHARED_STORED_OBSERVATIONS';return $result;
    }
    /** One bounded Overview batch for distinct new groups of one portal and locale.
     * Existing completed group evidence is reused, never silently refreshed here.
     * No dispatch, persistence or second selection rule. Prices and budget are supplied by caller.
     */
    public static function planGroupBatch(array $groups,array $context,int $limit,int $budgetMicros,int $taskMicros,int $itemMicros): array {
        if(count($groups)<1||count($groups)>12||$limit<1||$limit>60||$budgetMicros<0||$budgetMicros>10000000||$taskMicros<1||$taskMicros>10000000||$itemMicros<1||$itemMicros>1000000)self::fail('GROUP_BATCH_LIMIT');
        foreach(['portal','location','language'] as $k)if(!is_string($context[$k]??null)||trim($context[$k])==='')self::fail('CONTEXT_MISMATCH');
        $capacity=$budgetMicros<$taskMicros?0:min($limit,intdiv($budgetMicros-$taskMicros,$itemMicros));
        $keywords=[];$chosen=[];$deferred=[];$reused=[];$owners=[];$seen=[];
        foreach($groups as $g){
            $p=$g['profile']??null;if(!is_array($p))self::fail('PROFILE_INVALID');
            foreach(['portal','location','language'] as $k)if(($p[$k]??null)!==$context[$k])self::fail('CONTEXT_MISMATCH');
            $name=$p['group']??null;if(!is_string($name)||trim($name)===''||isset($seen[$name]))self::fail('GROUP_INVALID');$seen[$name]=true;
            $terms=$g['terms']??null;if(!is_array($terms)||!$terms||count($terms)>60)self::fail('GROUP_TERMS_INVALID');
            $ctx=$context+['group'=>$name];$ctx['group']=$name;
            $e=$g['evidence']??null;
            if($e!==null&&!is_array($e))self::fail('EVIDENCE_INVALID');
            // No stale/cross-context evidence silently reused. Caller must establish validity and provenance.
            if($e!==null&&($g['evidence_valid']??false)!==true)self::fail('EVIDENCE_VALIDITY_REQUIRED');
            // Check that every requested phrase has one explicit owner in the group profile.
            if(!is_array($p['signals']??null)||count($p['signals'])>80)self::fail('PROFILE_LIMIT');
            $owned=[];foreach($p['signals'] as $signal){foreach($signal['terms']??[] as $t){if(!is_string($t)||isset($owned[self::key($t)]))self::fail('DUPLICATE_OWNERSHIP');$owned[self::key($t)]=true;}}
            foreach($terms as $term){if(!is_string($term)||!isset($owned[self::key($term)]))self::fail('UNBOUND_GROUP_TERM');$k=self::key($term);if(isset($owners[$k])&&$owners[$k]!==$name)self::fail('CROSS_GROUP_TERM');$owners[$k]=$name;}
            $empty=['contract'=>'PV_DEMAND_EVIDENCE_V1']+$ctx;
            $plan=self::planOverview($e??$empty,$ctx,$terms,60,10000000,1,1);
            if(!$plan['keywords']){$reused[$name]=$plan['already_observed_or_attempted'];continue;}
            // This first-group batch never overwrites or partly refreshes an existing group. A future
            // bounded refresh must merge with the existing receipt rather than discard its evidence.
            if($e!==null){$deferred[$name]=['reason'=>'EXISTING_GROUP_REFRESH_NOT_IN_THIS_BATCH','keywords'=>$plan['keywords']];continue;}
            if(count($keywords)+count($plan['keywords'])>$capacity){$deferred[$name]=['reason'=>'BUDGET_OR_BATCH_CAP','keywords'=>$plan['keywords']];continue;}
            $chosen[$name]=['keywords'=>$plan['keywords'],'profile_sha256'=>hash('sha256',json_encode($p,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))];
            array_push($keywords,...$plan['keywords']);
        }
        return ['contract'=>'PV_GROUP_BATCH_PLAN_V1','status'=>$keywords?'PLANNED_NOT_DISPATCHED':($deferred?'DEFERRED':'NOTHING_TO_FETCH'),'context'=>$context,'groups'=>$chosen,'reused'=>$reused,'deferred'=>$deferred,'keywords'=>$keywords,'estimated_max_micros'=>$keywords?$taskMicros+count($keywords)*$itemMicros:0];
    }
    /** Accept one receipt for the approved plan, partition only by its explicit keyword bindings.
     * Shared cost is recorded exactly once. No fabricated per-group billing or publication.
     */
    public static function evaluateGroupBatch(array $plan,array $profiles,array $receipt): array {
        if(($plan['contract']??null)!=='PV_GROUP_BATCH_PLAN_V1'||($plan['status']??null)!=='PLANNED_NOT_DISPATCHED'||!is_array($plan['keywords']??null)||!$plan['keywords']||count($plan['keywords'])>60||!is_int($plan['estimated_max_micros']??null)||$plan['estimated_max_micros']<=0)self::fail('GROUP_PLAN_INVALID');
        if(($receipt['contract']??null)!=='PV_GROUP_BATCH_RECEIPT_V1'||($receipt['status']??null)!=='ERLEDIGT'||!hash_equals(hash('sha256',json_encode($plan,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)),(string)($receipt['plan_sha256']??'')))self::fail('GROUP_RECEIPT_CONTEXT');
        $r=$receipt['request']??null;$ctx=$plan['context']??[];
        if(!is_array($r)||($r['source']??null)!=='keyword_overview'||($r['status']??null)!=='ERHALTEN'||($r['params']['location_name']??null)!==($ctx['location']??null)||($r['params']['language_name']??null)!==($ctx['language']??null)||($r['params']['keywords']??null)!==$plan['keywords']||($r['params']['include_serp_info']??null)!==false||($r['params']['include_clickstream_data']??null)!==false)self::fail('GROUP_RECEIPT_REQUEST');
        $cost=$r['cost_usd']??null;if(!is_numeric($cost)||!is_finite((float)$cost)||$cost<0||round($cost*1000000)>$plan['estimated_max_micros'])self::fail('GROUP_RECEIPT_COST');
        $rows=$r['rows']??null;if(!is_array($rows)||count($rows)>count($plan['keywords']))self::fail('ROW_LIMIT');
        $byTerm=[];foreach($rows as $row){if(!is_array($row)||!is_string($row['keyword']??null))self::fail('ROW_INVALID');$k=self::key($row['keyword']);if(!in_array($k,$plan['keywords'],true)||isset($byTerm[$k]))self::fail('GROUP_RECEIPT_TERM');$byTerm[$k]=$row;}
        if(!is_array($plan['groups']??null)||count($plan['groups'])<1||count($plan['groups'])>12)self::fail('GROUP_PLAN_INVALID');
        $results=[];$seen=[];
        foreach($plan['groups'] as $name=>$g){
            $p=$profiles[$name]??null;if(!is_array($p)||($p['group']??null)!==$name||!hash_equals((string)($g['profile_sha256']??''),hash('sha256',json_encode($p,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))))self::fail('GROUP_PROFILE_CHANGED');
            foreach(['portal','location','language'] as $k)if(($p[$k]??null)!==($ctx[$k]??null))self::fail('CONTEXT_MISMATCH');
            $terms=$g['keywords']??[];if(!$terms)self::fail('GROUP_PLAN_INVALID');$part=[];
            foreach($terms as $k){if(!in_array($k,$plan['keywords'],true)||isset($seen[$k]))self::fail('GROUP_PLAN_INVALID');$seen[$k]=true;if(isset($byTerm[$k]))$part[]=$byTerm[$k];}
            $sub=['source'=>'keyword_overview','status'=>'ERHALTEN','params'=>['location_name'=>$ctx['location'],'language_name'=>$ctx['language'],'keywords'=>$terms],'rows'=>$part];
            $report=['contract'=>'PV_GROUP_BATCH_PARTITION_V1','status'=>'ERLEDIGT','portal'=>$ctx['portal'],'location'=>$ctx['location'],'language'=>$ctx['language'],'group'=>$name,'requests'=>[$sub],'completed_utc'=>$receipt['completed_utc']??null];
            $results[$name]=self::evaluateInternal($report,$p,null,true);
        }
        if(count($seen)!==count($plan['keywords']))self::fail('GROUP_PLAN_INVALID');
        return ['contract'=>'PV_GROUP_BATCH_EVIDENCE_V1','cost_usd'=>(float)$cost,'groups'=>$results,'reused'=>$plan['reused'],'deferred'=>$plan['deferred'],'publish_allowed'=>false];
    }
    private static function trend($rows): ?array {
        if(!is_array($rows)||count($rows)<6||count($rows)>12)return null;
        $months=[];foreach($rows as $m){
            if(!is_array($m)||!is_int($m['year']??null)||$m['year']<2000||$m['year']>2100||!is_int($m['month']??null)||$m['month']<1||$m['month']>12||!is_numeric($m['volume']??null)||!is_finite((float)$m['volume'])||$m['volume']<0)return null;
            $k=$m['year']*12+$m['month']-1;if(isset($months[$k]))return null;$months[$k]=(float)$m['volume'];
        }
        krsort($months,SORT_NUMERIC);$keys=array_keys($months);for($i=1;$i<6;$i++)if($keys[$i-1]-$keys[$i]!==1)return null;
        $v=array_values($months);$recent=array_sum(array_slice($v,0,3))/3;$prior=array_sum(array_slice($v,3,3))/3;
        $label=static fn($k)=>sprintf('%04d-%02d',intdiv($k,12),$k%12+1);
        return ['recent_period'=>[$label($keys[2]),$label($keys[0])],'previous_period'=>[$label($keys[5]),$label($keys[3])],'recent_average'=>round($recent,2),'previous_average'=>round($prior,2),'change_pct'=>$prior>0?round(($recent/$prior-1)*100,1):null];
    }
    private static function marketSample(array $signals,array $monthly): array {
        $models=[];$volumes=[];
        foreach($signals as $id=>$s){
            if($s['type']!=='model'||$s['scope']!=='model_family')continue;
            $v=$s['max_observed_volume'];$trend=null;$term=null;
            if($v!==null){$volumes[]=$v;
                $matching=array_values(array_filter($s['terms'],static fn($t)=>$t['state']==='MEASURED'&&$t['volume']===$v));
                // No arbitrary trend choice among aliases or repeated observations.
                if(count($matching)===1){$term=$matching[0]['keyword'];$series=$monthly[$term]??[];if(count($series)===1)$trend=self::trend($series[0]);}
            }
            $models[$id]=['volume'=>$v,'rank'=>null,'relative_to_max_pct'=>null,'trend_keyword'=>$trend!==null?$term:null,'trend'=>$trend];
        }
        $max=$volumes?max($volumes):null;
        foreach($models as &$m)if($m['volume']!==null){$m['rank']=1+count(array_filter($volumes,static fn($v)=>$v>$m['volume']));$m['relative_to_max_pct']=$max>0?round(100*$m['volume']/$max,1):null;}unset($m);
        return ['scope'=>'OBSERVED_MODEL_FAMILIES_ONLY_NOT_MARKET_SHARE','candidate_count'=>count($models),'measured_count'=>count($volumes),'models'=>$models];
    }
}
