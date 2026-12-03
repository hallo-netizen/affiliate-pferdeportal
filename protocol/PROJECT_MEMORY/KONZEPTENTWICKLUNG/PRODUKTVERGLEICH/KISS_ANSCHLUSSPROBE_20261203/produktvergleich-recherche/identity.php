<?php
/** Product knowledge owns package identifiers and lifecycle. No database or offer selection. */
final class PV_Identity {
    private static function gtin(string $v): ?string {
        if(!preg_match('/^(?:[0-9]{8}|[0-9]{12}|[0-9]{13}|[0-9]{14})$/D',$v)||trim($v,'0')==='')return null;
        $sum=0;for($i=strlen($v)-2,$w=3;$i>=0;$i--,$w=4-$w)$sum+=(int)$v[$i]*$w;
        return (10-$sum%10)%10===(int)substr($v,-1)?str_pad($v,14,'0',STR_PAD_LEFT):null;
    }
    private static function source(array $e,array $sources,string $date): bool {
        $k=$e['source']??null;$url=is_string($k)?($sources[$k]??null):null;
        $d=$e['checked_on']??null;
        return is_string($url)&&str_starts_with($url,'https://')&&filter_var($url,FILTER_VALIDATE_URL)!==false&&is_string($d)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d)&&$d===$date;
    }
    /** Cache key covers exactly the identity evidence, not search signals or comparison criteria. */
    public static function inputKey(array $knowledge,string $checked): string {
        $rows=[];
        foreach($knowledge['products']??[] as $p){
            $sources=[];$market=$p['market_evidence']??[];$trade=$p['trade_evidence']??[];
            $refs=is_array($market)?[$market['source']??null]:[];
            foreach($trade as $e)if(is_array($e))$refs[]=$e['source']??null;
            foreach($refs as $ref)if(is_string($ref))$sources[$ref]=$p['sources'][$ref]??null;
            $rows[]=['id'=>$p['id']??null,'market'=>$market,'trade'=>$trade,'sources'=>$sources];
        }
        return hash('sha256',json_encode(['PV_PRODUCT_IDENTITY_V1',$checked,$rows],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    }
    public static function prepare(array $knowledge,string $checked): array {
        $out=[];$owners=[];$shared=[];
        foreach($knowledge['products']??[] as $p){
            $id=$p['id']??null;if(!is_string($id)||$id===''||isset($out[$id]))throw new InvalidArgumentException('DUPLICATE_OR_INVALID_PRODUCT');
            $src=$p['sources']??[];$l=$p['market_evidence']??[];
            $market='UNKNOWN';
            if(is_array($l)&&in_array($l['state']??null,['CURRENT','DISCONTINUED'],true)&&($l['source_kind']??null)==='MANUFACTURER'&&self::source($l,$src,$checked))$market=$l['state'];
            $keys=[];$candidates=[];
            foreach($p['trade_evidence']??[] as $e){
                if(!is_array($e)||!is_string($e['value']??null))throw new InvalidArgumentException('IDENTIFIER_RECORD_INVALID');
                $canonical=in_array($e['type']??null,['GTIN','EAN'],true)?self::gtin($e['value']):null;
                $qualified=$canonical!==null&&($e['status']??null)==='VERIFIED_EXACT_PACKAGE'&&($e['scope']??null)==='EXACT_PACKAGE'&&($e['product_id']??null)===$id&&in_array($e['source_kind']??null,['MANUFACTURER','OFFICIAL_DOCUMENTATION'],true)&&self::source($e,$src,$checked);
                if(!$qualified){$candidates[]=['type'=>$e['type']??null,'value'=>$e['value'],'reason'=>$e['reason']??'EXACT_PACKAGE_EVIDENCE_MISSING'];continue;}
                $keys[$canonical]=$e['value'];$owners[$canonical][$id]=true;
            }
            $out[$id]=['market_state'=>$market,'market_evidence'=>$l,'canonical_keys'=>$keys,'candidate_identifiers'=>$candidates];
        }
        foreach($owners as $key=>$ids)if(count($ids)>1)foreach($ids as $id=>$_)$shared[$id][$key]=true;
        foreach($out as $id=>&$p){
            $p['identifiers']=[];
            // Legacy consumer matches exact numeric strings, not equivalent GTIN lengths. Only aliases of the SAME verified GTIN are sent.
            foreach($p['canonical_keys'] as $key=>$original){
                if(isset($shared[$id])||$p['market_state']!=='CURRENT')continue;
                foreach([8,12,13,14] as $len){$v=substr($key,-$len);if(str_pad($v,14,'0',STR_PAD_LEFT)===$key&&self::gtin($v)===$key)$p['identifiers'][$v]=['type'=>'GTIN','value'=>$v];}
            }
            $p['identifiers']=array_values($p['identifiers']);$p['identity_state']=isset($shared[$id])?'CONFLICT':($p['identifiers']?'EXACT_PACKAGE_VERIFIED':'UNRESOLVED');unset($p['canonical_keys']);
        }unset($p);
        return ['contract'=>'PV_PRODUCT_IDENTITY_V1','checked_on'=>$checked,'products'=>$out];
    }
    public static function requirements(array $draft,array $identity): array {
        if(($draft['contract']??null)!=='PV_COMPARISON_DRAFT_V1'||($identity['contract']??null)!=='PV_PRODUCT_IDENTITY_V1')throw new InvalidArgumentException('HANDOFF_CONTEXT_INVALID');
        $rows=[];foreach(array_keys($draft['products']) as $id){
            if(!isset($identity['products'][$id]))throw new InvalidArgumentException('IDENTITY_MISSING');
            // Even an empty identifier list is transported: legacy Affiliate must not choose a generic alternative.
            $rows[]=['subject_id'=>$id,'identifiers'=>$identity['products'][$id]['identifiers'],'position'=>count($rows)+1];
        }
        return ['contract'=>'PV_AFFILIATE_REQUIREMENTS_V1','status'=>'PREVIEW_ONLY_NOT_BOUND','requirements'=>$rows,'resolved_identity_count'=>count(array_filter($rows,static fn($r)=>$r['identifiers']!==[])),'publish_allowed'=>false];
    }
}
