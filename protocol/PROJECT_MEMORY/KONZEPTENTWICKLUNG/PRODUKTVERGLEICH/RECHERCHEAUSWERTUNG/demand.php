<?php
/** Shared, pure demand-evidence function. No WordPress, network or database writes. */
final class PV_Demand_Evidence {
    private static function key(string $s): string {
        return strtolower(strtr(trim(preg_replace('/\s+/u',' ',$s)??''),['Ä'=>'ä','Ö'=>'ö','Ü'=>'ü','ẞ'=>'ß']));
    }
    private static function fail(string $reason): void { throw new InvalidArgumentException($reason); }
    public static function evaluate(array $report,array $profile): array {
        if (($report['contract']??null)!=='PV_RESEARCH_PILOT_V1'||($report['status']??null)!=='ERLEDIGT') self::fail('RESEARCH_NOT_COMPLETE');
        foreach(['portal','group','location','language'] as $k) if (!is_string($profile[$k]??null)||($report[$k]??null)!==$profile[$k]) self::fail('CONTEXT_MISMATCH');
        $requests=$report['requests']??null;
        if(!is_array($requests)||count($requests)<1||count($requests)>2)self::fail('REQUEST_LIMIT');
        $records=[];$requested=[];$count=0;$seenSources=[];$cost=0.0;
        foreach($requests as $req){
            $source=$req['source']??null;
            if(!in_array($source,['keyword_ideas','keyword_overview'],true)||isset($seenSources[$source])||($req['status']??null)!=='ERHALTEN')self::fail('REQUEST_INVALID');
            $seenSources[$source]=true;
            if(($req['params']['location_name']??null)!==$report['location']||($req['params']['language_name']??null)!==$report['language'])self::fail('REQUEST_CONTEXT_MISMATCH');
            if(!is_numeric($req['cost_usd']??null)||!is_finite((float)$req['cost_usd'])||(float)$req['cost_usd']<0)self::fail('COST_INVALID');
            $cost+=(float)$req['cost_usd'];
            $rows=$req['rows']??null;$limit=$source==='keyword_ideas'?50:12;
            if(!is_array($rows)||count($rows)>$limit)self::fail('ROW_LIMIT');
            if($source==='keyword_overview'){
                $terms=$req['params']['keywords']??null;
                if(!is_array($terms)||count($terms)>12)self::fail('REQUEST_LIMIT');
                foreach($terms as $term){if(!is_string($term))self::fail('KEYWORD_INVALID');$requested[self::key($term)]=true;}
            }
            foreach($rows as $row){
                if(!is_array($row)||!is_string($row['keyword']??null)||strlen($row['keyword'])>250||self::key($row['keyword'])===''||($row['source']??null)!==$source)self::fail('ROW_INVALID');
                $key=self::key($row['keyword']);
                if($source==='keyword_overview'&&!isset($requested[$key]))self::fail('UNREQUESTED_OVERVIEW');
                $v=$row['search_volume']??null;
                if($v!==null&&(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0))self::fail('VOLUME_INVALID');
                // References, not a second copy of full monthly histories or a new editorial decision.
                $records[$key][]=['volume'=>$v===null?null:(float)$v,'intent'=>$row['intent']??null,'metrics_updated'=>$row['metrics_updated']??null,'source'=>$source];$count++;
            }
        }
        if(!is_numeric($report['actual_cost_usd']??null)||abs((float)$report['actual_cost_usd']-$cost)>0.0000001)self::fail('COST_MISMATCH');
        $owner=[];$signals=[];
        foreach(($profile['signals']??[]) as $id=>$s){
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
        return ['contract'=>'PV_DEMAND_EVIDENCE_V1','portal'=>$report['portal'],'group'=>$report['group'],'location'=>$report['location'],'language'=>$report['language'],'report_completed_utc'=>$report['completed_utc']??null,'rows'=>$count,'unique_terms'=>count($records),'cost_usd'=>$cost,'signals'=>$signals,'unassigned_terms'=>array_values(array_diff(array_keys($records),array_keys($owner))),'unreturned_requested_terms'=>array_values(array_diff(array_keys($requested),array_keys($records)))];
    }
}
