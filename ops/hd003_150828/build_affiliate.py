from pathlib import Path
import zipfile,hashlib,subprocess,re
root='affiliate-portal-router/'
router=root+'hobby-depot-affiliate-router.php'
trait=root+'includes/trait-ppar-article-plans.php'
old=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.45.zip')
latest=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.46_ARTIKELPRODUKTE_VERSION_FIX.zip')
base=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.41.zip')
out=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.47.zip')
for p,h in [(old,'11a23dfdffd0747f95b5f8223ea805add65115bb927bff36d0f6a6ae1245b17a'),(latest,'01992143030d256817514001f66f6436be6abe7deed9b45a7cd6ab51f6ee074f'),(base,'175322f2a3f26e5640066d0c96e51bfbc8ef9a61ba09339ee8767c943e08f948')]:
 assert hashlib.sha256(p.read_bytes()).hexdigest()==h
with zipfile.ZipFile(old) as z,zipfile.ZipFile(latest) as l,zipfile.ZipFile(base) as b:
 assert all(x.testzip() is None for x in (z,l,b))
 infos=z.infolist();data={i.filename:z.read(i) for i in infos};comment=z.comment
 assert set(l.namelist())==set(b.namelist())
 delta={n for n in l.namelist() if l.read(n)!=b.read(n)}
 print('46 vs 41 files:',delta)
 assert delta=={router,trait},delta
 # 46's router is a version-only change relative to 41. Do not lose the
 # already released 45 banner implementation or its assets.
 assert l.read(router).decode().replace('0.1.46','0.1.41')==b.read(router).decode()
 assert data[trait]==b.read(trait) or data[trait]==l.read(trait),'overlapping article trait change'
 data[trait]=l.read(trait)
s=data[router].decode()
needle="""        if($query==='')return array('status'=>'review','query'=>'','label'=>'Prüfung erforderlich','owner'=>$owner);
        return array('status'=>'ready','query'=>$query,'label'=>$query,'owner'=>$owner,'banner_images'=>$owners[$owner]['banner_images']??array());"""
assert s.count(needle)==1
patch=r'''        if($query==='')return array('status'=>'review','query'=>'','label'=>'Prüfung erforderlich','owner'=>$owner);
        // Existing article owner: use the already approved WordPress editorial
        // keyword, not a parent hobby's arbitrary product family. This decision
        // belongs only here. Category / register / page targets stay unchanged.
        if($type==='post'){
            $title=trim(wp_strip_all_tags((string)get_the_title($id)));
            $keyword=trim((string)get_post_meta($id,'_yoast_wpseo_focuskw',true));
            // Original PSERC import stores this field too; use it only if the
            // WordPress focus keyword is absent, never as a second search.
            if($keyword==='')$keyword=trim((string)get_post_meta($id,'_pserc_system4_target_keyword',true));
            $fold=static function($value){
                $value=remove_accents(html_entity_decode((string)$value,ENT_QUOTES|ENT_HTML5,'UTF-8'));
                $value=function_exists('mb_strtolower')?mb_strtolower($value,'UTF-8'):strtolower($value);
                return trim(preg_replace('~[^\p{L}\p{N}]+~u',' ',$value));
            };
            $title_words=explode(' ',$fold($title));
            $informational='~(?:^| )(?:was|wie|warum|wieso|weshalb|wann|wo|wer|welche|welcher|welches|welchen|ist|sind|kann|konnen|brauche|braucht|kostet|kosten|teuer|lernen|anfangen|anleitung|tipps|selber|selbst|bauen|reparieren|reinigen|reinigung|fehler|bedeutung)(?: |$)~u';
            $kw_fold=$fold($keyword);
            $tokens=array_values(array_filter(explode(' ',$kw_fold),static function($x){return $x!==''&&!in_array($x,array('fur','fuer','mit','und','oder','im','in','am','an','auf','der','die','das','den','dem','des','von','zum','zur','bei','zu'),true);}));
            $covered=static function($words,$title_words){
                foreach($words as $word){
                    $ok=false;
                    foreach($title_words as $actual){
                        if($word===$actual){$ok=true;break;}
                        // Conservative singular/plural only; no broad prefix or
                        // matching merely "airbrush" inside an unrelated product.
                        foreach(array('e','en','n','s','er') as $ending){
                            if(strlen($word)>=5&&($actual===$word.$ending||$word===$actual.$ending)){$ok=true;break 2;}
                        }
                    }
                    if(!$ok)return false;
                }
                return count($words)>0;
            };
            // Only a bounded, meaningful editorial phrase that is actually
            // represented in the article heading. A question or ambiguous
            // keyword does not authorize an arbitrary shopping destination.
            if($keyword!==''&&strlen($keyword)<=120&&count($tokens)>=2&&count($tokens)<=8
                &&!preg_match('~[?!]~u',$keyword)&&!preg_match($informational,$kw_fold)
                &&$covered($tokens,$title_words)){
                $query=trim(preg_replace('~\s+~u',' ',sanitize_text_field($keyword)));
            } else {
                // Keep an existing approved category product family only when
                // the article itself explicitly names that concrete family.
                $approved=explode(' ',$fold($query));
                if(!$covered($approved,$title_words)){
                    $review['owner']=$owner;
                    return $review;
                }
            }
        }
        return array('status'=>'ready','query'=>$query,'label'=>$query,'owner'=>$owner,'banner_images'=>$owners[$owner]['banner_images']??array());'''
s=s.replace(needle,patch)
assert '0.1.45' in s
s=s.replace('0.1.45','0.1.47')
data[router]=s.encode()
with zipfile.ZipFile(out,'w') as z:
 for i in infos:z.writestr(i,data[i.filename])
 z.comment=comment
with zipfile.ZipFile(old) as a,zipfile.ZipFile(out) as z,zipfile.ZipFile(latest) as l:
 assert a.namelist()==z.namelist() and z.testzip() is None
 assert {n for n in a.namelist() if a.read(n)!=z.read(n)}<={router,trait}
 assert z.read(trait)==l.read(trait)
 z.extractall('/tmp/hd009_0147')
 for n in z.namelist():
  if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd009_0147/'+n],check=True)
print('COMPLETE AFFILIATE ZIP',len(infos),'45 banner assets retained; 46 article-plan trait identical',hashlib.sha256(out.read_bytes()).hexdigest())
