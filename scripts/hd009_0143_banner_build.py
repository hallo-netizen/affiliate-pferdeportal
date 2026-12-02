from pathlib import Path
from zipfile import ZipFile
import re,json,hashlib,subprocess
root=Path('protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PLUGINS/ISOLIERTE_PLUGINS')
src=root/'HD-009-AFFILIATE-ZENTRALE/CURRENT.zip'
reg=root/'HD-007-HOBBYREGISTER-CORE/CURRENT.zip'
out=Path('/tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.43.zip')
assert hashlib.sha256(src.read_bytes()).hexdigest()=='175322f2a3f26e5640066d0c96e51bfbc8ef9a61ba09339ee8767c943e08f948'
main='affiliate-portal-router/hobby-depot-affiliate-router.php'
css='affiliate-portal-router/assets/hdar-amazon-start.css'
ebay='affiliate-portal-router/includes/trait-ppar-ebay.php'
with ZipFile(src) as z:
    infos=z.infolist(); data={i.filename:z.read(i) for i in infos}
with ZipFile('/tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.824.zip') as z:
    catalog=json.loads(z.read('affiliate-portal-template-kit/assets/hobby-depot-v150750/leaf-category-map-v150750.json'))
with ZipFile(reg) as z:
    records=json.loads(z.read('hd-hobbyregister-core/data/hobby-register.json'))['records']
records=list(records.values()) if isinstance(records,dict) else records
byname={r['canonical_name']:r for r in records if isinstance(r,dict) and r.get('canonical_name')}
# Explicit concrete search families, not automatically selected fragments.
# The shared owner identity is the actual HD003 hobby; all editorial children inherit.
choices={
'airbrush':'Airbrushpistolen','buchbinden':'Buchbindewerkzeug','3d-druck':'3D-Drucker',
'resin-3d-druck':'Resin 3D-Drucker','haekeln':'Häkelnadeln','stricken':'Stricknadeln',
'drechseln':'Drechselbänke','aeroponik':'Aeroponik-Systeme','cb-funk':'CB-Funkgeräte',
'rc-offroad':'RC-Offroadfahrzeuge','kalligrafie':'Kalligrafiestifte','linolschnitt':'Linolschnittwerkzeug',
'holzschnitt':'Holzschnittwerkzeug','siebdruck':'Siebdrucksets','cyanotypie':'Cyanotypie-Sets',
'lederarbeiten':'Lederwerkzeug','kettenhemdflechten':'Kettenhemdringe','tufting':'Tuftingpistolen',
'nadelfilzen':'Filznadeln','nassfilzen':'Filzwolle','makramee':'Makrameegarn','kloeppeln':'Klöppel',
'handspinnen':'Spinnräder','quilten':'Quiltzubehör','toepfern':'Töpferscheiben',
'keramikglasuren':'Keramikglasuren','glasgravur':'Glasgravurgeräte','brandmalerei':'Brandmalgeräte',
'kerzengiessen':'Kerzengießformen','seifenherstellung':'Seifengießformen','polymer-clay':'Polymer Clay',
'epoxidharzkunst':'Epoxidharz','resin-casting':'Gießharz','origami':'Origamipapier',
'paper-quilling':'Quillingpapier','scrapbooking':'Scrapbookingpapier','stempel-schnitzen':'Stempelschnitzwerkzeug',
'miniaturen-bemalen':'Miniaturenfarben','modellbau':'Modellbausätze','rc-drift':'RC-Driftfahrzeuge',
'mechanische-tastaturen-bauen':'Mechanische Tastaturen Bausätze','pc-modding':'PC-Modding Zubehör',
'eurorack':'Eurorack-Module','lautsprecherbau':'Lautsprecherbausätze','uhren-reparieren':'Uhrmacherwerkzeug',
'mechanische-uhren-bauen':'Uhrmacherwerkzeug','synthesizer-bauen':'Synthesizer Bausätze',
'cnc-fraesen':'CNC-Fräsen','lasercutting':'Laserschneider','lasergravieren':'Lasergraviergeräte',
'3d-scanning':'3D-Scanner','seidenmalerei':'Seidenmalfarben','batik':'Batikfarben','shibori':'Textilfarben Shibori',
'textildruck':'Textildruckfarben','glasmalerei':'Glasmalfarben','tiffanyglas':'Tiffany Glaswerkzeug',
'glasfusing':'Fusingglas','glasperlen-drehen':'Glasperlen Brenner','lettering':'Letteringstifte',
'korbflechten':'Korbflechtmaterial','weidenflechten':'Flechtweiden','brettchenweben':'Webbrettchen',
'loeffelschnitzen':'Löffelschnitzmesser','gruenholzschnitzen':'Schnitzmesser Grünholz',
'bogenschießen':'Bögen Bogensport','bogenschiessen':'Bögen Bogensport',
'fotografie':'Kameras Fotografie','aquaristik':'Aquarien','angeln':'Angelruten',
'geocaching':'Geocaching Ausrüstung','skateboard':'Skateboards','skateboarding':'Skateboards',
'jonglieren':'Jonglierbälle','puzzeln':'Puzzles','schach':'Schachsets','darts':'Dartscheiben',
'naeharbeiten':'Nähmaschinen','naehen':'Nähmaschinen','stickerei':'Stickrahmen',
'bonsai':'Bonsai Werkzeug','imkerei':'Imkereiausrüstung','modellbahn':'Modelleisenbahnen',
'modelleisenbahn':'Modelleisenbahnen','lenkdrachen':'Lenkdrachen','drachensteigen':'Drachen',
'luftbildfotografie':'Kameradrohnen','mikroskopie':'Mikroskope','astronomie':'Teleskope',
'mineralien-sammeln':'Mineralien Sammelboxen','muenzensammeln':'Münzaufbewahrung',
'briefmarkensammeln':'Briefmarkenalben','fossilien-sammeln':'Fossilien Sammelboxen',
'gießen':'Gießformen','weben':'Webrahmen','radfahren':'Fahrräder',
}
# Additional manual decisions from the complete archived gear inventory; no fallback by word fragments.
extra_choices={}
for line in Path('scripts/hd009_0143_verified_targets.txt').read_text().splitlines():
    if not line.strip():continue
    k,v=line.split('|',1)
    assert k not in extra_choices and v.strip()
    extra_choices[k]=v
choices.update(extra_choices)
owners={}
for leaf,row in catalog.items():
    owner=row.get('parent_slug',''); title=row.get('parent_title','')
    if not owner or not title:continue
    chain=row.get('chain',[])
    if not chain or str(chain[-1].get('path','')).split('/')[-1]!=owner:continue
    o=owners.setdefault(owner,{'title':title,'query':choices.get(owner,''),'path':chain[-1]['path']})
    assert o['title']==title and o['path']==chain[-1]['path'],(owner,o,row)
assert owners['airbrush']['query']=='Airbrushpistolen'
assert set(extra_choices)<=set(owners),(set(extra_choices)-set(owners))
print('OWNERS',len(owners),'READY',sum(bool(o['query']) for o in owners.values()),'REVIEW',sum(not o['query'] for o in owners.values()))
# Only already source-backed, exact primary equipment compounds may add a target.
# No fragments of article/category names or broad main categories. Unclear entries remain review.
suffixes=('pistole','nadeln','nadel','maschine','maschinen','drucker','scanner','gerät','geräte','bank','bänke','schere','scheren','messer','stift','stifte','rahmen','brettchen','system','systeme','werkzeug','werkzeuge','formen','form','set','sets')
def norm(v):return re.sub(r'[^a-z0-9äöüß]','',v.casefold())
for owner,o in owners.items():
    if o['query']:continue
    rec=byname.get(o['title'],{})
    equip=str((rec.get('result_profile') or {}).get('what_do_you_need',''))
    first=re.split(r'[,;.\n]',equip,1)[0].strip()
    if not first or len(first)>36 or not re.fullmatch(r'[\wÄÖÜäöüß -]+',first):continue
    nn=norm(o['title']);ff=norm(first)
    if len(nn)>=5 and ff.startswith(nn) and ff[len(nn):] in suffixes:
        o['query']=first
        o['source']='exact registry equipment'
for o in owners.values():
    if o['query'] and not o.get('source'):o['source']='explicit product family'
print('FINAL_TARGETS',sum(bool(o['query']) for o in owners.values()),'OF',len(owners))
print('OPEN_TARGETS',[(k,v['title']) for k,v in owners.items() if not v['query']])
assert sum(bool(o['query']) for o in owners.values())>=350
print('ALL_LEAF_TARGETS',sum(bool(owners.get(v.get('parent_slug'),{}).get('query')) for v in catalog.values()),'OF',len(catalog))
# Existing files only, no second plugin. Registry of deliberate choices stored in one local asset.
asset='affiliate-portal-router/assets/hdar-amazon-search-targets-v0143.json'
data[asset]=json.dumps(owners,ensure_ascii=False,separators=(',',':')).encode()
s=data[main].decode()
def once(s,a,b):
    assert s.count(a)==1,(a[:120],s.count(a))
    return s.replace(a,b,1)
def method(s,n):
    m=re.search(r'^    (?:private|public|protected) function '+re.escape(n)+r'\(',s,re.M);assert m,n
    e=re.search(r'^    (?:private|public|protected) function ',s[m.end():],re.M)
    return s[m.start():m.end()+e.start()] if e else s[m.start():]
# Read current HD003 map exactly once per request. No DB/API lookup or persistent cache.
helper=r'''
    private function hdar_ci_search_target_v0143($context) {
        static $leaf=null,$owners=null;
        if ($leaf===null) {
            $leaf=array();$owners=array();
            $path=defined('WP_PLUGIN_DIR') ? WP_PLUGIN_DIR.'/affiliate-portal-template-kit/assets/hobby-depot-v150750/leaf-category-map-v150750.json' : '';
            $choices=__DIR__.'/assets/hdar-amazon-search-targets-v0143.json';
            if ($path!=='' && is_file($path) && is_file($choices)) {
                $leaf=json_decode((string)file_get_contents($path),true);
                $owners=json_decode((string)file_get_contents($choices),true);
                if (!is_array($leaf))$leaf=array();
                if (!is_array($owners))$owners=array();
            }
        }
        $review=array('status'=>'review','query'=>'','label'=>'Prüfung erforderlich','owner'=>'');
        $type=(string)($context['post_type']??'');
        if ($type==='post') {
            $slugs=array_values(array_unique((array)($context['direct_term_slugs']??array())));
            if (!$slugs)return $review;
        } elseif ($type==='category_archive'||$type==='page') {
            $slugs=array((string)($context['primary_slug']??''));
        } else { return $review; }
        $found=array();
        foreach ($slugs as $slug) {
            $slug=(string)$slug;
            if (isset($leaf[$slug])) {
                $row=$leaf[$slug];$owner=(string)($row['parent_slug']??'');
                $chain=(array)($row['chain']??array());$last=end($chain);
                if (!isset($owners[$owner]) || ($last['path']??'')!==($owners[$owner]['path']??'') || ($row['parent_title']??'')!==($owners[$owner]['title']??''))return $review;
            } elseif ($type==='page' && isset($owners[$slug])) {
                $owner=$slug;
            } else { return $review; }
            $found[$owner]=true;
        }
        if (count($found)!==1)return $review;
        $owner=(string)key($found);$query=trim((string)($owners[$owner]['query']??''));
        if ($query==='')return array('status'=>'review','query'=>'','label'=>'Prüfung erforderlich','owner'=>$owner);
        return array('status'=>'ready','query'=>$query,'label'=>$query,'owner'=>$owner);
    }

'''
s=once(s,'    private function hdar_ci_amazon_banner($context, $slot_type, $content_id, $register_row = null) {',helper+'    private function hdar_ci_amazon_banner($context, $slot_type, $content_id, $register_row = null) {')
s=once(s,"        if (!HDAR_Amazon_Start::launch_active() || !$this->is_enabled()) { return ''; }\n        $slot = sanitize_key((string)$slot_type);","        $slot = sanitize_key((string)$slot_type);\n        $article_slot = $slot==='post_inline_banner' && (string)($context['post_type']??'')==='post';\n        if (!$this->is_enabled() || (!$article_slot && !HDAR_Amazon_Start::launch_active()) || $this->provider_channel_pause_gate('amazon')!==true) { return ''; }")
s=once(s,"        $topic = html_entity_decode($topic, ENT_QUOTES | ENT_HTML5, 'UTF-8');","        $topic = html_entity_decode($topic, ENT_QUOTES | ENT_HTML5, 'UTF-8');\n        $target=null;\n        if ($article_slot || in_array((string)($context['post_type']??''),array('category_archive','page'),true)) {\n            $target=$this->hdar_ci_search_target_v0143($context);\n            if ($target['status']==='ready') $topic=$target['label'];\n            elseif ($article_slot || (string)($context['post_type']??'')==='category_archive' || $target['owner']!=='') return '';\n            else $target=null; // existing upper-page and start creatives unchanged\n        }")
s=once(s,"        $key = $square ? 'square' : 'wide';","        $key = $article_slot ? 'article:'.absint($context['post_id']??$content_id) : ($square ? 'square' : 'wide');")
s=once(s,"$url = 'https://www.amazon.de/s?k='.rawurlencode($topic.' Hobby Zubehör').'&tag='.rawurlencode($tag);","$url = 'https://www.amazon.de/s?k='.rawurlencode(is_array($target)?$target['query']:$topic.' Hobby Zubehör').'&tag='.rawurlencode($tag);")
# If a rejected candidate occupies the slot, proceed to existing house creative, not early return.
s=once(s,"                // Inactive partners remain hidden. HD003 rental creatives must not enter affiliate slots.\n                return '';","                // Inactive partners remain hidden. Only the article banner may fall through to the existing house creative.\n                if ($slot_type !== 'post_inline_banner') return '';\n                $selection=null;")
s=once(s,"        if ($launch) {\n            $house = $this->hdar_ci_amazon_banner($context, $slot_type, $content_id);","        if ($launch || ($slot_type==='post_inline_banner' && (string)($context['post_type']??'')==='post')) {\n            $house = $this->hdar_ci_amazon_banner($context, $slot_type, $content_id);")
# Dedicated CTA alignment for house article banners only; leave product tiles and all other slots untouched.
c=data[css].decode()+r'''
/* HD009 0.1.43: existing article creative, short verified target, lower-left Amazon button. */
.hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] a.hdar-ci-amazon-banner .hdar-ci-button{
 left:4.2%!important;right:auto!important;bottom:7%!important;
}
.hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] a.hdar-ci-amazon-banner .hdar-ci-title{
 overflow-wrap:anywhere;line-height:1.15!important;font-size:clamp(18px,2vw,24px)!important;
}
@media(min-width:768px){.hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] a.hdar-ci-amazon-banner{aspect-ratio:1 / 1!important;min-height:180px!important;}}
@media(max-width:767px){.hdar-ci-amazon-slot[data-ppar-slot="post_inline_banner"] a.hdar-ci-amazon-banner{min-height:145px!important;}}
'''
data[css]=c.encode()
# Port the Horse exact request-local normalization reuse ONLY when the original
# implementation can be preserved verbatim. Existing execution gates remain.
e=data[ebay].decode()
for name in ['ebay_topic_text','ebay_topic_tokens']:
    old=method(e,name)
    assert re.search(r'function '+name+r'\(\$value\)',old)
    # preserve entire original body and all early returns in an uncached helper;
    # call only in eligible frontend context, keep locale/filter behavior.
    renamed=old.replace('function '+name+'(','function '+name+'_uncached_v0143(',1)
    wrapper=r'''    private function NAME($value) {
        if (!$this->ranked_campaigns_request_cache_allowed() || (function_exists('has_filter') && (has_filter('remove_accents') || has_filter('wp_strip_all_tags')))) {
            return $this->NAME_uncached_v0143($value);
        }
        static $cache=array();
        $key=(function_exists('get_locale')?(string)get_locale():'')."\x1F".(string)$value;
        if (array_key_exists($key,$cache))return $cache[$key];
        $result=$this->NAME_uncached_v0143($value);
        if(count($cache)<4096)$cache[$key]=$result;
        return $result;
    }

'''.replace('NAME',name)
    e=once(e,old,wrapper+renamed)
data[ebay]=e.encode()
# Remove the previous suppression of banner by unrelated product markup. Keep explicit
# calculator and editorial slot restrictions, and all old admin/preview/password gates.
s=once(s,"if (!HDAR_Amazon_Start::launch_active() || !$this->is_enabled() ||\n            !function_exists('is_singular')","if (!$this->is_enabled() ||\n            !function_exists('is_singular')")
s=once(s,"if (strpos((string)$content,'ppar-affiliate-slot') !== false ||\n            strpos((string)$content,'hdar-amazon-product') !== false) {","if (preg_match('~data-ppar-slot\\s*=\\s*[\"\\x27]post_inline_banner[\"\\x27]~i',(string)$content)) {")
# A read-only diagnosis within the existing Amazon + idealo admin page.
start_file=data['affiliate-portal-router/includes/class-hdar-amazon-start.php'].decode()
page=re.search(r"const\s+PAGE\s*=\s*['\"]([^'\"]+)['\"]",start_file)
assert page
diag=r'''
    public function hdar_ci_amazon_diagnosis_v0143() {
        if (!current_user_can('manage_options') || (string)($_GET['page']??'')!=='EXISTING_PAGE')return;
        $choices=__DIR__.'/assets/hdar-amazon-search-targets-v0143.json';
        $rows=is_file($choices)?json_decode((string)file_get_contents($choices),true):array();
        if(!is_array($rows))$rows=array();
        $ready=0;foreach($rows as $r)if(!empty($r['query']))$ready++;
        $settings=$this->amazon_settings();
        echo '<div class="notice notice-info"><details><summary><strong>Amazon-Suchziel-Diagnose – '.esc_html((string)$ready).' zugeordnet / '.esc_html((string)(count($rows)-$ready)).' Prüfung erforderlich</strong></summary>';
        echo '<p>Affiliate-Zentrale: '.($this->is_enabled()?'aktiv':'gesperrt').' · Amazon-Kanal: '.($this->provider_channel_pause_gate('amazon')===true?'freigegeben':'gesperrt').' · Amazon-Einstellung: '.(!empty($settings['enabled'])?'aktiv / Partnerkennung gültig':'nicht aktiv oder Partnerkennung ungültig').'</p>';
        echo '<p>Die geprüfte Hobbyebene ist das Suchziel. Redaktionelle Unterkategorien erben es. Keine Anbieterabfrage.</p><table class="widefat striped"><thead><tr><th>Hobbyebene</th><th>Amazon-Suchbegriff / Bannertext</th><th>Status</th></tr></thead><tbody>';
        foreach($rows as $r)echo '<tr><td>'.esc_html((string)($r['title']??'')).'</td><td>'.esc_html((string)($r['query']??'')).'</td><td>'.(!empty($r['query'])?'Zugeordnet':'Prüfung erforderlich').'</td></tr>';
        echo '</tbody></table></details></div>';
    }

'''.replace('EXISTING_PAGE',page.group(1))
s=once(s,'    private function hdar_ci_search_target_v0143($context) {',diag+'    private function hdar_ci_search_target_v0143($context) {')
s=once(s,"        add_shortcode('pp_affiliate_slot', array($this, 'shortcode_affiliate_slot'));","        add_shortcode('pp_affiliate_slot', array($this, 'shortcode_affiliate_slot'));\n        add_action('admin_notices',array($this,'hdar_ci_amazon_diagnosis_v0143'));")
s=once(s,'Version: 0.1.41','Version: 0.1.43')
# Preserve separate product matching schema version to prevent unnecessary product rebuilds.
data[main]=s.encode()
with ZipFile(out,'w') as z:
    for i in infos:z.writestr(i,data[i.filename])
    z.writestr(asset,data[asset],compress_type=8)
with ZipFile(src) as a,ZipFile(out) as b:
    assert b.testzip() is None
    assert set(b.namelist())-set(a.namelist())=={asset}
    assert set(a.namelist())-set(b.namelist())==set()
    assert {n for n in a.namelist() if a.read(n)!=b.read(n)}=={main,css,ebay}
    b.extractall('/tmp/hd009_0143')
    for n in b.namelist():
        if n.endswith('.php'):subprocess.run(['php','-l','/tmp/hd009_0143/'+n],check=True)
print('COMPLETE',len(infos),'old entries, 1 target data file, no deleted files')
# Execute exact old/new eBay methods, and production target and banner methods in local harness.
base=ZipFile(src);es=base.read(ebay).decode()
methods=['ebay_topic_text','ebay_topic_tokens']
old_methods='\n'.join(method(es,n) for n in methods)
new_methods='\n'.join(method(e,n) for n in methods+[n+'_uncached_v0143' for n in methods])
# Retain actual map in same location used by production.
d=Path('/tmp/hd009_0143/affiliate-portal-template-kit/assets/hobby-depot-v150750')
d.mkdir(parents=True,exist_ok=True);(d/'leaf-category-map-v150750.json').write_text(json.dumps(catalog))
# For method __DIR__ to resolve to the actual affiliate plugin, put test there.
test=r'''<?php
define('WP_PLUGIN_DIR','/tmp/hd009_0143');
function sanitize_key($v){return preg_replace('/[^a-z0-9_-]/','',strtolower($v));}
function sanitize_text_field($v){return trim(strip_tags($v));}
function sanitize_title($v){return sanitize_key(str_replace(' ','-',$v));}
function absint($v){return abs((int)$v);}
function wp_strip_all_tags($v){$GLOBALS['normalizations']++;return strip_tags($v);}
function remove_accents($v){return strtr($v,['ä'=>'a','ö'=>'o','ü'=>'u','ß'=>'ss']);}
function get_locale(){return $GLOBALS['locale'];}
function has_filter($n){return $GLOBALS['filtered'];}
function esc_url($v){return htmlspecialchars($v,ENT_QUOTES);}
function esc_attr($v){return htmlspecialchars($v,ENT_QUOTES);}
function esc_html($v){return htmlspecialchars($v,ENT_QUOTES);}
function plugin_dir_path($v){return dirname($v).'/';}
function plugins_url($v,$f=null){return 'https://hobby-depot.de/wp-content/plugins/affiliate-portal-router/'.$v;}
function wp_parse_url($u,$p){return parse_url($u,$p);}
class HDAR_Amazon_Start {static function launch_active(){return $GLOBALS['launch'];}static function render_slot($a,$b,$c){return '';}}
class OldE { OLD_METHODS public function test($s){return [$this->ebay_topic_text($s),$this->ebay_topic_tokens($s)];}}
class NewE { NEW_METHODS private function ranked_campaigns_request_cache_allowed(){return !$GLOBALS['admin'];} public function test($s){return [$this->ebay_topic_text($s),$this->ebay_topic_tokens($s)];}}
class Banner {
 TARGET_METHOD
 BANNER_METHOD
 ROUTE_METHOD
 private function assignment_selection_for_slot($v,$slot){return $GLOBALS['assignment'];}
 private function select_campaign_for_slot($v,$slot,$g){return $GLOBALS['selection'];}
 private function hdar_launch_public_campaign_allowed($c){return ($c['network']??'')==='idealo';}
 private function debug_comment(...$a){return '<!--diagnostic-->';}
 private function render_placeholder_slot($s){return '';}
 private function is_enabled(){return $GLOBALS['enabled'];}
 public function provider_channel_pause_gate($p){return $GLOBALS['allowed'];}
 private function amazon_settings(){return ['enabled'=>$GLOBALS['amazon'],'tracking_id'=>$GLOBALS['tag']];}
 private function overview_wide_banner_slot($v){return false;}
 private function hdar_ci_banner_world($v,$r){return '';}
 private function hdar_ci_category_photo_meta($v){return [];}
 public function target($v){return $this->hdar_ci_search_target_v0143($v);}
 public function banner($v){return $this->hdar_ci_amazon_banner($v,'post_inline_banner',$v['post_id']);}
 public function route($v){return $this->render_affiliate_slot_for_context($v['post_id'],$v,'post_inline_banner','portal_context');}
}
function ck($v,$s){if(!$v)throw new Exception('FAIL '.$s);echo "PASS $s\n";}
$locale='de_DE';$filtered=false;$admin=false;$normalizations=0;
$x=new OldE;$y=new NewE;
$inputs=['Airbrushpistole mit Kompressor','Schabracken & Sattel','CB Funkgerät','<p>Häkelnadeln</p>','Münzen','', 'A B C','Damen Airbrush Set'];
foreach($inputs as $v)ck($x->test($v)===$y->test($v),'exact normalization '.$v);
$normalizations=0;for($i=0;$i<500;$i++)foreach($inputs as $v)$x->test($v);$old=$normalizations;
$normalizations=0;for($i=0;$i<500;$i++)foreach($inputs as $v)$y->test($v);$new=$normalizations;
ck($new<$old,'normalization work reduced '.$old.' -> '.$new);
foreach(['admin','filtered'] as $g){$GLOBALS[$g]=true;$normalizations=0;$a=$y->test('Airbrushpistole');$b=$y->test('Airbrushpistole');ck($a===$b&&$normalizations>0,'original path preserved '.$g);$GLOBALS[$g]=false;}
$locale='en_US';ck($x->test('Häkelnadeln')===$y->test('Häkelnadeln'),'locale change equivalent');
$launch=false;$enabled=true;$allowed=true;$amazon=true;$tag='test-21';$b=new Banner;
$ctx=['post_type'=>'post','post_id'=>100,'primary_name'=>'Anschaffung Airbrush','direct_term_slugs'=>['airbrush-ausruestung']];
$t=$b->target($ctx);ck($t['query']==='Airbrushpistolen','actual Airbrush equipment target');
foreach(['airbrush-faq','airbrush-reinigung-fehler','airbrush-einstieg-grundlagen','airbrush-techniken-gestaltung'] as $leaf){$c=$ctx;$c['direct_term_slugs']=[$leaf];ck($b->target($c)===$t,'same exact parent target '.$leaf);}
$c=$ctx;$c['direct_term_slugs']=['airbrush-faq','airbrush-ausruestung'];ck($b->target($c)===$t,'same-owner multiple category');
$c['direct_term_slugs']=['airbrush-faq','unknown'];ck($b->target($c)['status']==='review','unknown category blocks');
$c=$ctx;$c['direct_term_slugs']=[];ck($b->target($c)['status']==='review','article title never fallback');
$assignment=['handled'=>false];$selection=null;
$html=$b->route($ctx);
ck(str_contains($html,'https://www.amazon.de/s?k=Airbrushpistolen&amp;tag=test-21')&&str_contains($html,'data-ppar-slot="post_inline_banner"')&&str_contains($html,'Anzeige'),'actual house banner delivered with mode off and exact affiliate link');
ck($b->banner($ctx)==='','same article no duplicate');
foreach(['enabled','allowed','amazon'] as $g){$GLOBALS[$g]=false;$ctx['post_id']++;ck($b->banner($ctx)==='','existing stop preserved '.$g);$GLOBALS[$g]=true;}
$tag='invalid';$ctx['post_id']++;ck($b->banner($ctx)==='','invalid tag blocked');$tag='test-21';
$ctx['direct_term_slugs']=['unknown'];$ctx['post_id']++;ck($b->banner($ctx)==='','unresolved no invented search');
$ctx=['post_type'=>'post','post_id'=>500,'primary_name'=>'Anschaffung Airbrush','direct_term_slugs'=>['airbrush-ausruestung']];
$launch=true;$selection=['campaign'=>['network'=>'inactive']];
ck(str_contains($b->route($ctx),'Airbrushpistolen'),'actual central route falls through when rejected campaign blocks article banner');
$ctx['post_id']++;$assignment=['handled'=>true,'disabled'=>true];
ck(!str_contains($b->route($ctx),'amazon.de'),'explicit no-banner assignment still blocks');
$assignment=['handled'=>false];$selection=null;$launch=false;
$leaf=json_decode(file_get_contents(WP_PLUGIN_DIR.'/affiliate-portal-template-kit/assets/hobby-depot-v150750/leaf-category-map-v150750.json'),true);
$owners=json_decode(file_get_contents(__DIR__.'/assets/hdar-amazon-search-targets-v0143.json'),true);
$n=0;$ok=0;foreach($leaf as $slug=>$r){
 $owner=$r['parent_slug'];$q=$owners[$owner]['query']??'';
 $a=$b->target(['post_type'=>'post','direct_term_slugs'=>[$slug]]);
 $c=$b->target(['post_type'=>'category_archive','primary_slug'=>$slug]);
 if($a!==$c||($a['query']??'')!==$q)throw new Exception('Inheritance mismatch '.$slug);
 $n++;if($q!=='')$ok++;
}
ck($n===3376,'all 3376 real leaf categories inherit exact owner; '.$ok.' mapped');
file_put_contents('/tmp/hd009-banner-fixture.html',$html);
echo "BANNER_AND_PERFORMANCE_PASS\n";
'''.replace('OLD_METHODS',old_methods).replace('NEW_METHODS',new_methods).replace('TARGET_METHOD',method(s,'hdar_ci_search_target_v0143')).replace('BANNER_METHOD',method(s,'hdar_ci_amazon_banner')).replace('ROUTE_METHOD',method(s,'render_affiliate_slot_for_context'))
p=Path('/tmp/hd009_0143/affiliate-portal-router/qa.php');p.write_text(test)
subprocess.run(['php',str(p)],check=True)
print('FINAL_SHA',hashlib.sha256(out.read_bytes()).hexdigest())
