from pathlib import Path
from zipfile import ZipFile
import re,json,hashlib,subprocess
src=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.43.zip')
old=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.41.zip')
design=Path('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.824.zip')
out=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.44.zip')
assert hashlib.sha256(src.read_bytes()).hexdigest()=='bcbb5fb257411fa18f3c9ac059d977d3ad7144c546439fe00e8dd682f51e232e'
assert hashlib.sha256(old.read_bytes()).hexdigest()=='175322f2a3f26e5640066d0c96e51bfbc8ef9a61ba09339ee8767c943e08f948'
root='affiliate-portal-router/'
main=root+'hobby-depot-affiliate-router.php'
start=root+'includes/class-hdar-amazon-start.php'
ebay=root+'includes/trait-ppar-ebay.php'
asset=root+'assets/hdar-amazon-search-targets-v0143.json'
with ZipFile(src) as z:
    infos=z.infolist();data={i.filename:z.read(i) for i in infos}
with ZipFile(design) as z:
    leaf=json.loads(z.read('affiliate-portal-template-kit/assets/hobby-depot-v150750/leaf-category-map-v150750.json'))
owners=json.loads(data[asset])
for slug,r in leaf.items():
    owner=r['parent_slug']
    assert owner in owners and r['parent_title']==owners[owner]['title']
    assert r['chain'][-1]['path']==owners[owner]['path']
    owners[owner].setdefault('leaves',{})[slug]=r['title']
assert sum(len(o['leaves']) for o in owners.values())==3376
data[asset]=json.dumps(owners,ensure_ascii=False,separators=(',',':')).encode()
s=data[main].decode()
def once(s,a,b):
    assert s.count(a)==1,(a[:120],s.count(a))
    return s.replace(a,b,1)
def method(s,n):
    m=re.search(r'^    (?:private|public|protected) function '+re.escape(n)+r'\(',s,re.M);assert m,n
    e=re.search(r'^    (?:private|public|protected) function ',s[m.end():],re.M)
    return s[m.start():m.end()+e.start()] if e else s[m.start():]
# Use the immutable original map independently of the installed design path. As in HAB,
# read actual assigned terms and resolve the deepest unambiguous exact owner.
# Exact alternative category labels are accepted only if all source rows with that label
# name one and the same owner. No title words or broad parent guessing.
target=r'''
    private function hdar_ci_search_target_v0143($context) {
        static $owners=null,$slugs=array(),$names=array();
        if($owners===null){
            $file=__DIR__.'/assets/hdar-amazon-search-targets-v0143.json';
            $owners=is_file($file)?json_decode((string)file_get_contents($file),true):array();
            if(!is_array($owners))$owners=array();
            foreach($owners as $owner=>$row){
                foreach((array)($row['leaves']??array()) as $slug=>$name){
                    $slugs[$slug]=array('owner'=>$owner,'name'=>$name);
                    $names[$name][$owner]=true;
                }
            }
        }
        $review=array('status'=>'review','query'=>'','label'=>'Prüfung erforderlich','owner'=>'');
        $type=(string)($context['post_type']??'');
        $found=array();
        if($type==='post'){
            $id=absint($context['post_id']??0);
            if(!$id || get_post_status($id)!=='publish')return $review;
            $terms=get_the_terms($id,'category');
            if(is_wp_error($terms)||!is_array($terms)||!$terms)return $review;
            $resolved=array();$unknown=array();
            foreach($terms as $term){
                $slug=(string)$term->slug;
                $name=html_entity_decode((string)$term->name,ENT_QUOTES|ENT_HTML5,'UTF-8');
                $owner='';
                if(isset($slugs[$slug])){
                    $owner=$slugs[$slug]['owner'];
                    // A conflicting exact label never inherits an unrelated hobby.
                    if(isset($names[$name]) && !isset($names[$name][$owner]))return $review;
                    // Legacy non-specific slugs must have the verified original label.
                    if(count(explode('-', $slug))===1 && $name!==$slugs[$slug]['name'])$owner='';
                }
                if($owner==='' && isset($names[$name]) && count($names[$name])===1)$owner=(string)key($names[$name]);
                if($owner===''){$unknown[]=(int)$term->term_id;continue;}
                $resolved[]=(int)$term->term_id;$found[$owner]=true;
            }
            // An additional ancestor term is not a second hobby. Unknown peer terms
            // and genuinely conflicting hobby assignments remain review-only.
            if($unknown){
                $ancestors=array();
                foreach($resolved as $tid)foreach((array)get_ancestors($tid,'category') as $a)$ancestors[(int)$a]=true;
                foreach($unknown as $tid)if(!isset($ancestors[$tid]))return $review;
            }
        }elseif($type==='category_archive'||$type==='page'){
            $slug=(string)($context['primary_slug']??'');
            if(isset($slugs[$slug]))$found[$slugs[$slug]['owner']]=true;
            elseif($type==='page' && isset($owners[$slug]))$found[$slug]=true;
            else return $review;
        }else return $review;
        if(count($found)!==1)return $review;
        $owner=(string)key($found);
        $query=trim((string)($owners[$owner]['query']??''));
        if($query==='')return array('status'=>'review','query'=>'','label'=>'Prüfung erforderlich','owner'=>$owner);
        return array('status'=>'ready','query'=>$query,'label'=>$query,'owner'=>$owner);
    }

'''
s=once(s,method(s,'hdar_ci_search_target_v0143'),target)
# Do not consume a banner merely because the same article was rendered once
# in a preview/filter before the real shortcode. The design is the one mount owner.
s=once(s,"        if (!empty($shown[$key])) { return ''; }","        if (!$article_slot && !empty($shown[$key])) { return ''; }")
s=once(s,"        $shown[$key] = true;","        if (!$article_slot) $shown[$key] = true;")
# The original Hab readiness contract is explicit enabled + valid tag.
# Use the existing central Hobby validation, not a second contradictory regex.
s=once(s,"if (empty($amazon['enabled']) || !preg_match('/^[A-Za-z0-9-]+-21$/D',$tag)) { return ''; }","if (empty($amazon['enabled']) || !$this->amazon_tracking_id_valid($tag)) { return ''; }")
# Keep explicit fixed/no-banner assignments and global/provider stop switches.
# For automatic article banner use the existing house creative BEFORE generic campaign ranking.
s=once(s,"            $selection = !empty($assigned['handled']) ? ($assigned['selection'] ?? null) : $this->select_campaign_for_slot($context, $slot_type, $forced_group_id);",r'''            $article_house = $slot_type==='post_inline_banner' && (string)($context['post_type']??'')==='post';
            if ($article_house && empty($assigned['handled']) && $forced_group_id==='') {
                $raw=(string)get_post_field('post_content',absint($context['post_id']??$content_id));
                if (has_shortcode($raw,'affiliate_rechner')) return '';
                $house=$this->hdar_ci_amazon_banner($context,$slot_type,$content_id);
                if($house!=='')return $house;
            }
            $selection = !empty($assigned['handled']) ? ($assigned['selection'] ?? null) : $this->select_campaign_for_slot($context, $slot_type, $forced_group_id);''')
# Do not call house twice after the same automatic article decision.
s=once(s,"        if ($launch || ($slot_type==='post_inline_banner' && (string)($context['post_type']??'')==='post')) {","        if ($launch && !($slot_type==='post_inline_banner' && (string)($context['post_type']??'')==='post')) {")
# For the existing single-campaign fallback, use the same original renderer and
# structure as the normal 1–3 article product cards. Do not select another product.
s=once(s,"                    $html = $this->render_banner($banner, $content_id, $context, $group, $slot_type);",r'''                    if($slot_type==='post_bottom_products' && (string)($context['post_type']??'')==='post' && sanitize_key((string)($banner['creative_type']??''))==='product' && sanitize_key((string)($banner['mode']??'image_link'))!=='html'){
                        $campaign_id=absint($selection['campaign']['post_id']??0);
                        if($campaign_id>0){
                            $banner['url']=$this->build_click_tracking_url($campaign_id,absint($content_id),'post_bottom_products');
                            $card=$this->article_plan_render_product_card_markup($banner,absint($content_id),$context,$group,'post_bottom_products');
                            if($card!==''){
                                return '<section class="ppar-article-product-block" data-ppar-product-count="1">'.$this->get_disclosure_html($content_id).'<div class="ppar-article-section-label">Produktvorschläge</div><div class="ppar-article-product-grid ppar-article-product-count-1"><div class="ppar-article-product-card">'.$card.'</div></div></section>';
                            }
                        }
                    }
                    $html = $this->render_banner($banner, $content_id, $context, $group, $slot_type);''')
# Roll back only the unproven eBay micro-optimizations of 0.1.43, not any eBay feature.
# Existing request caching in the original plugin is retained.
with ZipFile(old) as z:data[ebay]=z.read(ebay)
# Keep CSS available for an article even if the global two-provider launch mode is off.
t=data[start].decode()
t=once(t,"        if (self::only_mode_active()) {\n            wp_enqueue_style('hdar-amazon-start', plugins_url('assets/hdar-amazon-start.css', dirname(__FILE__)), array(), '0.1.32');","        if (self::only_mode_active() || (function_exists('is_singular') && is_singular('post') && self::tracking_id()!=='')) {\n            wp_enqueue_style('hdar-amazon-start', plugins_url('assets/hdar-amazon-start.css', dirname(__FILE__)), array(), '0.1.44');")
data[start]=t.encode()
# Existing admin placeholder reports the actual reason, only to administrators.
# Never add a second banner, never disclose a partner tag, and never write settings.
diag=r'''
    public function hdar_ci_article_diagnosis_v0144($content){
        if(!is_string($content)||strpos($content,'Werbeplatz · aktuell kein freigegebener Banner.')===false||!current_user_can('manage_options')||!is_singular('post')||!in_the_loop()||!is_main_query())return $content;
        $id=absint(get_queried_object_id());if(!$id)return $content;
        $ctx=$this->get_content_context($id);
        $assignment=$this->assignment_selection_for_slot($ctx,'post_inline_banner');
        $settings=$this->amazon_settings();
        if(!$this->is_enabled())$reason='Affiliate-Zentrale oder Not-Aus gesperrt.';
        elseif(!empty($assignment['disabled']))$reason='Banner für diesen Beitrag ausdrücklich deaktiviert.';
        elseif($this->provider_channel_pause_gate('amazon')!==true)$reason='Amazon-Kanal gesperrt.';
        elseif(empty($settings['enabled']))$reason='Amazon nicht aktiviert oder Partnerkennung fehlt/ungültig.';
        elseif(($this->hdar_ci_search_target_v0143($ctx)['status']??'')!=='ready')$reason='Kategoriezuordnung: Prüfung erforderlich.';
        elseif(has_shortcode((string)get_post_field('post_content',$id),'affiliate_rechner'))$reason='Tarifrechner ersetzt den automatischen Banner.';
        elseif(!empty($assignment['handled']))$reason='Feste Bannerzuordnung liefert keinen gültigen Banner.';
        else $reason='Banner-Ausgabeweg liefert keinen gültigen HTML-Banner.';
        return str_replace('Werbeplatz · aktuell kein freigegebener Banner.','Amazon: '.esc_html($reason),$content);
    }

'''
s=once(s,'    private function hdar_ci_search_target_v0143($context) {',diag+'    private function hdar_ci_search_target_v0143($context) {')
s=once(s,"        add_action('admin_notices',array($this,'hdar_ci_amazon_diagnosis_v0143'));","        add_action('admin_notices',array($this,'hdar_ci_amazon_diagnosis_v0143'));\n        add_filter('the_content',array($this,'hdar_ci_article_diagnosis_v0144'),9990);")
s=once(s,'Version: 0.1.43','Version: 0.1.44')
data[main]=s.encode()
with ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
with ZipFile(src) as a,ZipFile(out) as b:
    assert a.namelist()==b.namelist() and b.testzip() is None
    changed={n for n in a.namelist() if a.read(n)!=b.read(n)}
    assert changed=={main,start,ebay,asset},changed
    b.extractall('/tmp/hd009_0144')
    for n in b.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd009_0144/'+n],check=True)
print('COMPLETE_PACKAGE',len(infos),'no added/removed entries; actual modified files',changed)
print('FINAL_SHA',hashlib.sha256(out.read_bytes()).hexdigest())
