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
        if (($report['contract']??null)!=='PV_RESEARCH_PILOT_V1'||($report['status']??null)!=='ERLEDIGT') self::fail('RESEARCH_NOT_COMPLETE');
        foreach(['portal','group','location','language'] as $k) if (!is_string($profile[$k]??null)||($report[$k]??null)!==$profile[$k]) self::fail('CONTEXT_MISMATCH');
        $requests=$report['requests']??null;
        if(!is_array($requests)||count($requests)<1||count($requests)>2)self::fail('REQUEST_LIMIT');
        $baseCost=$report['actual_cost_usd']??null;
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
            if(!is_numeric($req['cost_usd']??null)||!is_finite((float)$req['cost_usd'])||(float)$req['cost_usd']<0)self::fail('COST_INVALID');
            $cost+=(float)$req['cost_usd'];
            $rows=$req['rows']??null;$limit=$source==='keyword_ideas'?50:12;
            if(!is_array($rows)||count($rows)>$limit)self::fail('ROW_LIMIT');
            if($source==='keyword_overview'){
                $terms=$req['params']['keywords']??null;
                if(!is_array($terms)||count($terms)>12)self::fail('REQUEST_LIMIT');
                foreach($terms as $term){if(!is_string($term))self::fail('KEYWORD_INVALID');$k=self::key($term);if($supplement!==null&&$idx===count($requests)-1&&(isset($requested[$k])||isset($records[$k])))self::fail('SUPPLEMENT_REORDERS_TERM');$requested[$k]=true;}
            }
            foreach($rows as $row){
                if(!is_array($row)||!is_string($row['keyword']??null)||strlen($row['keyword'])>250||self::key($row['keyword'])===''||($row['source']??null)!==$source)self::fail('ROW_INVALID');
                $key=self::key($row['keyword']);
                if($source==='keyword_overview'&&!in_array($key,array_map([self::class,'key'],$req['params']['keywords']),true))self::fail('UNREQUESTED_OVERVIEW');
                $v=$row['search_volume']??null;
                if($v!==null&&(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0))self::fail('VOLUME_INVALID');
                // References, not a second copy of full monthly histories or a new editorial decision.
                if($supplement!==null)$monthly[$key][]=$row['monthly_searches']??null;
                $records[$key][]=['volume'=>$v===null?null:(float)$v,'intent'=>$row['intent']??null,'metrics_updated'=>$row['metrics_updated']??null,'source'=>$source];$count++;
            }
        }
        if(!is_numeric($baseCost)||abs((float)$baseCost-$cost)>0.0000001)self::fail('COST_MISMATCH');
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
        $result=['contract'=>'PV_DEMAND_EVIDENCE_V1','portal'=>$report['portal'],'group'=>$report['group'],'location'=>$report['location'],'language'=>$report['language'],'report_completed_utc'=>$report['completed_utc']??null,'rows'=>$count,'unique_terms'=>count($records),'cost_usd'=>$cost,'signals'=>$signals,'unassigned_terms'=>array_values(array_diff(array_keys($records),array_keys($owner))),'unreturned_requested_terms'=>array_values(array_diff(array_keys($requested),array_keys($records))),'ambiguous_terms'=>$ambiguous];
        if($supplement!==null){
            // Same research owner; descriptive sample evidence, never a selection or market-share claim.
            if(array_key_exists('total_cost_usd',$supplement)&&(!is_numeric($supplement['total_cost_usd'])||abs((float)$supplement['total_cost_usd']-$cost)>0.0000001))self::fail('SUPPLEMENT_COST_MISMATCH');
            $result['market_sample']=self::marketSample($signals,$monthly);
        }
        return $result;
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
