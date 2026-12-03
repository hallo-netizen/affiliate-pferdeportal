import json, pathlib
p=pathlib.Path('produktvergleich-recherche/data/hab-group-knowledge.json')
j=json.loads(p.read_text()); report=json.load(open('../Hab-und-Bewahr-Produktvergleich-Gesamtbericht.json'))
sm=j['Eigenständige Rauchwarnmelder']; sw=j['Vernetzte Wasserleckmelder']; day='2026-12-03'
for k in (sm,sw):
 k['knowledge']['checked_on']=day
 k['knowledge']['scope']='Herstellerangaben, keine eigenen Tests oder unabhängige Sicherheitsbewertung. Suchvolumen aus vorhandenem DataForSEO-Bericht auf Modellfamilienebene, nicht für einzelne Handelsvarianten. Keine verifizierten Angebote.'
a,b,c=sm['knowledge']['products']
b['sources']['manual']='https://c1.abus.com/akg-pim-assets-01/WEB%20PDF%20Dateien/Bedienungsanleitungen/Haussicherheit/Warnmelder/RWM150_Smoke_alarm_device_Manual_V4.pdf#page=3'
c['sources']['catalog_2026']='https://www.hekatron-brandschutz.de/fileadmin/hekatron_elo/eloid/Katalog_CO-_und_Rauchwarnmelder_2026__7050795-0126_.pdf#page=23'
a['sources']['revision_note']='https://www.eielectronics.de/hinweis-ei650-serie'
def fact(p,k,v,s='manufacturer',**extra): p['facts'][k]={'value':v,'source':s,**extra}
fact(a,'night_status_led',False,detail='Kein regelmäßiges Betriebsblinken im Normalzustand; Alarm- und Störungssignale bleiben davon getrennt.')
fact(b,'night_status_led',True,'manual',detail='Regelmäßige Betriebsanzeige etwa alle sechs Minuten laut Anleitung.')
fact(c,'night_status_led',False,'catalog_2026',detail='Automatische LED-Abschaltung 21–7 Uhr MEZ; Brandalarm bleibt aktiv.')
fact(c,'height_mm',48,'catalog_2026');fact(c,'battery','Fest eingebaut; typische Laufzeit 10 Jahre','catalog_2026');fact(c,'standard','DIN EN 14604, VdS G 215026 und Q-Label laut Hersteller','catalog_2026')
fact(b,'night_behavior','Regelmäßiges Betriebsblinken etwa alle sechs Minuten','manual')
c['trade_evidence']=[{'type':'GTIN','value':'4260432550016','status':'CANDIDATE','source':'catalog_2026','source_kind':'OFFICIAL_DOCUMENTATION','checked_on':day,'reason':'Katalog nennt Edition mit Klebepad und Mindestabnahme 10 Stück. Verkaufseinheit konkreter Affiliate-Angebote noch nicht geprüft.'}]
c['market_evidence']={'state':'UNKNOWN','note':'2026er Herstellerkatalog bestätigt Edition 31-5000020-06-02; tatsächliche Handelsverfügbarkeit des gewählten Einzelangebots bleibt offen.'}
sm['criteria'][1]={'fact':'night_status_led','signal':'night','preferences':[{'condition':'Nachts kein regelmäßiges Betriebsblinken gewünscht (nicht Brand- oder Störungsalarm abschalten)','equals':False}]}
sm['criteria'][2]['preferences']=[{'condition':'Möglichst geringe Bauhöhe unter den verglichenen Modellen gewünscht','extreme':'min'}]
t,h,q=sw['knowledge']['products']
# Model is exact in manufacturer's own specification, not a verified retail identifier.
q['identity_state']='MANUFACTURER_VARIANT_DOCUMENTED';q['name']='Aqara Water Leak Sensor (SJCGQ11LM)';q['sources']['specs']='https://www.aqara.com/de/product/water-sensor/specs/';q['sources']['lifecycle']='https://www.aqara.com/en/security-certifications/'
fact(q,'model_number','SJCGQ11LM','specs');fact(q,'battery_type','CR2032','specs');fact(t,'battery_type','2 × AAA');fact(h,'battery_type','2 × AAA')
fact(t,'app_hub','Tapo H100/H200 erforderlich');fact(q,'app_hub','Aqara Hub erforderlich');fact(h,'app_hub','Homematic IP App / passendes System')
fact(t,'battery','Hersteller: über 1 Jahr; je nach Betriebsart unterschiedliche Angaben')
h['market_evidence']['checked_on']=day;h['trade_evidence'][0]['checked_on']=day
# Demand is general app use, not popularity of either ecosystem.
sw['criteria'][2]['preferences']=[{'condition':'App-Warnung gewünscht und bereits kompatibler Tapo H100/H200 vorhanden (allgemeine App-Nachfrage, keine gemessene Hub-Präferenz)','equals':'Tapo H100/H200 erforderlich'},{'condition':'App-Warnung gewünscht und bereits kompatibler Aqara Hub vorhanden (allgemeine App-Nachfrage, keine gemessene Hub-Präferenz)','equals':'Aqara Hub erforderlich'}]
# Import existing original profiles without changing any search term or category.
groups=[]
for g in report['workspace']['groups'].values():
 name=g['profile']['group']
 if name in (sm['knowledge']['group'],sw['knowledge']['group']): groups.append({'profile':g['profile'],'seed':g['seed'],'knowledge':j[name]})
pathlib.Path('Hab_Fachwissen_2026-12-03.json').write_text(json.dumps({'contract':'PV_GROUP_IMPORT_V1','groups':groups},ensure_ascii=False,indent=2)+'\n')
