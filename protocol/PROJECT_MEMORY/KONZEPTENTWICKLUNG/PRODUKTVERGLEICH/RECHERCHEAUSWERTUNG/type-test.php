<?php
define('ABSPATH',__DIR__);function apply_filters($name,$value){if($name==='pste_article_types')$value[]='Produktvergleich';return $value;}
$dir=__DIR__.'/original-hab/texterstellung-hab-und-bewahr';require $dir.'/original/pste/includes/class-pste-normalizer.php';require $dir.'/includes/class-txe-k0-article-types.php';
if(!in_array('Produktvergleich',PSTE_Normalizer::articleTypes(),true))throw new RuntimeException('filter test failed');echo "PASS normalizer filter recognizes new type\n";
if(!TXE_K0_Article_Types::supports('Vergleich'))throw new RuntimeException('existing type broken');echo "PASS existing comparison supported\n";
if(TXE_K0_Article_Types::supports('Produktvergleich'))throw new RuntimeException('unexpected support');echo "PASS fixed original writer capability still rejects new type despite normalizer filter\n";
try{TXE_K0_Article_Types::requireSupported('Produktvergleich');throw new LogicException('not rejected');}catch(RuntimeException $e){if($e->getMessage()!=='MINI_ARTICLE_TYPE_NOT_SUPPORTED_BY_HAB_KMULTI:Produktvergleich')throw $e;echo "PASS actual original error reproduced\n";}
