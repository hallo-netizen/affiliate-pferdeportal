<?php
/** Single comparison owner; uses already assigned search signals and product facts. No I/O. */
final class PV_Comparison {
    /** Final hold decision from existing owner outputs. No source or product re-evaluation. */
    public static function releaseReasons(array $summary): array {
        $reasons=[];$count=count($summary['selected_ids']??[]);
        $ready=($summary['comparison_status']??null)==='PILOT_DOSSIER_NOT_RELEASED';
        if(!$ready)$reasons[]='COMPARABLE_PRODUCTS_MISSING_OR_REVIEW';
        if(!array_filter($summary['recommendations']??[],static fn($r)=>($r['distinguishes']??false)===true))$reasons[]='DIFFERENTIATED_RECOMMENDATION_MISSING';
        if(($summary['affiliate_preview']['resolved_identity_count']??0)<$count)$reasons[]='EXACT_IDENTIFIERS_MISSING';
        if(!$ready)$reasons[]='COMPARISON_NOT_READY';
        // A pilot is not a released product dossier. A positive component result
        // must never masquerade as the genuine owner approval or live link proof.
        $reasons[]='ORIGINAL_EDITORIAL_HANDOFF_NOT_VERIFIED';
        return $reasons;
    }
    public static function draft(array $demand,array $knowledge,array $criteria, array $identity): array {
        if(($demand['contract']??null)!=='PV_DEMAND_EVIDENCE_V1'||($knowledge['group']??null)!==($demand['group']??null))throw new InvalidArgumentException('GROUP_MISMATCH');
        if(($identity['contract']??null)!=='PV_PRODUCT_IDENTITY_V1')throw new InvalidArgumentException('IDENTITY_REQUIRED');
        $products=[];$review=[];$families=[];
        foreach($knowledge['products']??[] as $p){
            $id=$p['id']??null;if(!is_string($id)||$id===''||isset($products[$id])||isset($review[$id]))throw new InvalidArgumentException('PRODUCT_ID_INVALID');
            if(!isset($identity['products'][$id]))throw new InvalidArgumentException('IDENTITY_MISSING');
            $resolved=$identity['products'][$id];
            if(($resolved['market_state']??'UNKNOWN')==='DISCONTINUED'){$review[$id]='PRODUCT_DISCONTINUED';continue;}
            $signal=$demand['signals'][$p['demand_signal']??'']??[];$v=$signal['max_observed_volume']??null;
            if(($p['group']??null)!==$knowledge['group']||($p['identity_state']??null)!=='MANUFACTURER_VARIANT_DOCUMENTED'||($signal['type']??null)!=='model'||!is_numeric($v)||$v<=0||empty($p['sources'])){$review[$id]='IDENTITY_SCOPE_OR_DEMAND_UNRESOLVED';continue;}
            if(isset($families[$p['demand_signal']]))throw new InvalidArgumentException('DUPLICATE_MODEL_FAMILY');
            $families[$p['demand_signal']]=true;
            $products[$id]=['name'=>$p['name'],'demand_signal'=>$p['demand_signal'],'model_family_volume'=>$v,'facts'=>$p['facts'],'sources'=>$p['sources'],'offer_state'=>$p['offer_state']??'NOT_VERIFIED','market_state'=>$resolved['market_state'],'trade_identity_state'=>$resolved['identity_state']];
        }
        if(count($products)<2||count($products)>5)return ['status'=>'REVIEW_GROUP_SIZE','products'=>$products,'unresolved'=>$review,'recommendations'=>[],'publish_allowed'=>false];
        $out=[];$table=[];$seen=[];
        foreach($criteria as $c){
            $key=$c['fact']??null;if(!is_string($key)||isset($seen[$key]))throw new InvalidArgumentException('CRITERION_DUPLICATE_OR_INVALID');$seen[$key]=true;
            $signal=$demand['signals'][$c['signal']??'']??[];$value=$signal['max_observed_volume']??null;
            $cells=[];$incomplete=false;foreach($products as $id=>$p){$f=$p['facts'][$key]??null;if(!is_array($f)||!isset($f['value'],$f['source'])||!isset($p['sources'][$f['source']])){$cells[$id]=null;$incomplete=true;}else{$cells[$id]=$f;}}
            $table[$key]=['signal'=>$c['signal'],'observed_volume'=>$value,'product_ids'=>array_keys($cells),'missing_product_ids'=>array_keys(array_filter($cells,static fn($f)=>$f===null))];
            // Preference conditions are stated explicitly, not a global score or a new interpretation of demand.
            if(!is_numeric($value)||$value<=0||!in_array($signal['type']??null,['need','context'],true)||$incomplete)continue;
            foreach($c['preferences']??[] as $pref){
                // Numeric extremes are relative to the selected models, never safety or overall rankings.
                // Require a complete set of finite, genuinely numeric values and an explicit preference.
                if(!is_array($pref)||!is_string($pref['condition']??null)||trim($pref['condition'])==='')throw new InvalidArgumentException('PREFERENCE_INVALID');
                $eq=array_key_exists('equals',$pref);$ext=array_key_exists('extreme',$pref);
                if($eq===$ext)throw new InvalidArgumentException('PREFERENCE_INVALID');
                $matching=[];
                if($ext){
                    if(!in_array($pref['extreme'],['min','max'],true))throw new InvalidArgumentException('PREFERENCE_INVALID');
                    $values=array_column($cells,'value');
                    if(count($values)!==count($products)||array_filter($values,static fn($v)=>!(is_int($v)||is_float($v))||!is_finite((float)$v)))continue;
                    $reason=$pref['extreme']==='min'?min($values):max($values);
                    foreach($cells as $id=>$f)if((float)$f['value']===(float)$reason)$matching[]=$id;
                }else{$reason=$pref['equals'];foreach($cells as $id=>$f)if($f['value']===$reason)$matching[]=$id;}
                if(!$matching)continue;
                $r=['condition'=>$pref['condition'],'criterion'=>$key,'demand_signal'=>$c['signal'],'demand_scope'=>$signal['scope'],'model_ids'=>$matching,'distinguishes'=>count($matching)<count($products),'reason_fact'=>$reason];
                if($ext)$r['relative_comparison']=$pref['extreme'];
                $out[]=$r;
            }
        }
        // Sample-positive is not proof of relative market strength, live links or completed editorial integration.
        return ['contract'=>'PV_COMPARISON_DRAFT_V1','status'=>'PILOT_DOSSIER_NOT_RELEASED','group'=>$knowledge['group'],'products'=>$products,'unresolved'=>$review,'criteria'=>$table,'recommendations'=>$out,'publish_allowed'=>false];
    }
}
