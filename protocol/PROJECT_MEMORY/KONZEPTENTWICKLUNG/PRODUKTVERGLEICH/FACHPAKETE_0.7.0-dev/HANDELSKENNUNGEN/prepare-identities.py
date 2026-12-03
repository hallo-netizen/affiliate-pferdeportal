"""Update only existing product-knowledge evidence; no new search or comparison decision."""
import json, sys, pathlib, hashlib
source=pathlib.Path(sys.argv[1]); dest=pathlib.Path(sys.argv[2]); data=json.loads(source.read_text())
assert hashlib.sha256(source.read_bytes()).hexdigest()=='5f090edeb54152d15a5e11e7e64836fe5e8fc54cc9d4e61addb206266a3d92fc', 'unexpected baseline'
assert data['contract']=='PV_GROUP_IMPORT_V1'
products={p['id']:p for g in data['groups'] for p in g['knowledge']['knowledge']['products']}
D='2026-12-03'
def candidate(p,kind,code,src,key,reason):
    p['sources'][key]=src
    p.setdefault('trade_evidence',[]).append({'type':kind,'value':code,'status':'CANDIDATE','source':key,'source_kind':'MERCHANT','checked_on':D,'reason':reason})
# Exact ABUS article. Manufacturer lists the device, product number and EAN; manufacturer catalogue PU 1.
p=products['abus_rwm150']
p['sources'].update({'manufacturer_shop':'https://security.abus.com/Gefahrenmelder/Rauchmelder/ABUS-Rauchwarnmelder-RWM150.html','manufacturer_article_sheet':'https://www.abus.com/de/abusproductsheet.pdf/203562/ger-DE','manufacturer_catalog':'https://www.abus.com/int/content/download/518085/file/Home%20Security.pdf?inLanguage=eng-ZZ#page=196'})
p['market_evidence']={'state':'CURRENT','source':'manufacturer_shop','source_kind':'MANUFACTURER','checked_on':D,'note':'Hersteller listet RWM150 als Verkaufsartikel. Herstellerkatalog nennt VPE 1; Suchauszug des Shops nennt Nachbestellung, keinen Lagerbestand. Keine tatsächliche Verfügbarkeit oder Affiliate-Kampagne bestätigt.'}
p['trade_evidence']=[{'type':'EAN','value':'4003318372421','status':'VERIFIED_EXACT_PACKAGE','scope':'EXACT_PACKAGE','product_id':p['id'],'source':'manufacturer_article_sheet','source_kind':'OFFICIAL_DOCUMENTATION','checked_on':D,'reason':'EAN im offiziellen RWM150-Datenblatt und Hersteller-Shop; Herstellerkatalog nennt VPE 1. Keine Zusage zu konkretem Partnerangebot.'}]
# Ei650 has a revised generation; merchant number does not distinguish it.
p=products['ei650_standard']
candidate(p,'EAN','5099383006438','https://www.test.de/Rauchmelder-im-Test-4957385-5693285/detail/320000012520%214/','legacy_test_identity','Einzelgerät im älteren Test; aktuelle überarbeitete Baureihe ab 2024 nicht über dieselbe Kennung belegt. Keine Zuordnung zum aktuellen 50-mm-Datenstand.')
p['trade_evidence'][-1]['source_kind']='INDEPENDENT_TEST'
# Explicitly retain an existing manufacturer candidate when conflicting merchant article revisions appear.
p=products['hekatron_genius_plus_edition']
p['sources'].update({'retailer_current_article':'https://www.rexel.de/Kategorien/Geb%C3%A4udetechnik/Alarmanlagen/Brandmelder/Genius-Plus%2C-Rauchwarnmelder-Genius-Plus%2C-incl-Klebepad/p/5053135','retailer_conflicting_article':'https://elektroprofishop.de/Rauchwarnmelder--item-EPS_3097280'})
p['trade_evidence'][0]['reason']='Herstellerkatalog 2026: 31-5000020-06-02. Rexel nennt diese Nummer und EAN für 1 Stück; anderer Händler nennt dieselbe EAN für 31-5000020-06-01 (Auslaufartikel). Edition und ältere Ausführung mit identischer EAN nicht sicher trennbar. Keine automatische EAN-Freigabe.'
# Tapo EU and single-unit package confirmed, EAN only third-party.
p=products['tapo_t300'];p['sources']['manufacturer_eu_support']='https://www.tp-link.com/de/support/download/tapo-t300/v1/'
candidate(p,'EAN','4897098682364','https://www.buerando.de/ad/tp-link/tp-link-tapo-t300-wassermelder-5227507','retailer_ean','Händler nennt 1 Stück, EAN und T300; Herstellerseite dokumentiert EU V1 und Einzelpaket, nennt keine EAN. Verknüpfung zur exakten EU-Handelsvariante nicht vom Hersteller bestätigt.')
# Aqara distributor gives single-unit GTIN, manufacturer gives model; not enough under original identity rule.
p=products['aqara_water_family']
candidate(p,'EAN','6970504212534','https://catalog.asbis.com/product/smart-sensors-sjcgq11lm','distributor_ean','Distributor bestätigt SJCGQ11LM, AS010UEW01, 1 Gerät und EAN. Offizielle Herstellerdaten bestätigen Modell und Einzelpaket, aber keine GTIN. Deutsches Handelsangebot und Hersteller-Zuordnung bleiben offen.')
p['trade_evidence'][-1]['source_kind']='DISTRIBUTOR'
p['market_evidence']['note']='Hersteller führt SJCGQ11LM als Active in aktuellen Konformitätsangaben; das beweist weder aktuellen deutschen Handelsstatus noch laufende Sicherheitsupdates. Distributor nennt Bestand. Herstellerbeleg für exakte Handelsvariante fehlt.'
# Do not alter model choice, facts, demand or criteria.
base=json.loads(source.read_text())
for g0,g1 in zip(base['groups'],data['groups']):
    assert g0['profile']==g1['profile'] and g0['seed']==g1['seed'] and g0['knowledge']['criteria']==g1['knowledge']['criteria']
    for p0,p1 in zip(g0['knowledge']['knowledge']['products'],g1['knowledge']['knowledge']['products']):
        assert {k:v for k,v in p0.items() if k not in ('sources','trade_evidence','market_evidence')}=={k:v for k,v in p1.items() if k not in ('sources','trade_evidence','market_evidence')}
        assert all(p1['sources'][k]==v for k,v in p0['sources'].items())
dest.write_text(json.dumps(data,ensure_ascii=False,indent=2)+'\n')
print('PASS: existing profiles, product facts, criteria and previous sources unchanged; evidence updated for five selected models.')
