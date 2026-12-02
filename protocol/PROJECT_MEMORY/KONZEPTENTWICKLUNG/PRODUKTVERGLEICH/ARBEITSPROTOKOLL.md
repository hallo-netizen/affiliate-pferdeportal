# Arbeitsprotokoll – Portalübergreifender Produktvergleich
Stand: 02.12.2026
Status: ETAPPE 1 BEGONNEN / TEILNACHWEISE VORHANDEN / GESAMTFREIGABE OFFEN
Verbindliche Arbeitsgrundlage: ZIELVERTRAG_V1.1.md im selben Büro. Keine parallelen Zielverträge. V1.1 ersetzt V1.0; historische Akten bleiben unverändert.

## 1. Heute durchgeführt
- Zielvertrag auf sechs Grundregeln zusammengeführt; Wiederverwendung, begrenzte Fehlerwiederholungen, Ausfallsicherheit, Unabhängigkeit der Empfehlungen, messbare Kosten-/Speicher-/Lastgrenzen sowie Bestandsschutz ausdrücklich erhalten.
- Isolierter gemeinsamer Arbeitsbereich von main eingerichtet; nur Konzept-/Prüfdateien, kein Produktionsplugin, keine Workflowänderung, kein Merge/Publish.
- Historische Pferdeatelier-Akten und Quellstruktur geprüft; aktuelle Textmaschine (K-Multi-Portalregister und Regelbücher) nur lesend geprüft.
- DataForSEO-Dokumentation geprüft; keine bezahlte Abfrage ausgelöst.
- Suche nach exakten UPK/UPC-Original-ZIPs: Dateibibliothek über drei exakte Dateinamen durchsucht; Ordner /pferdeatelier/PLUGINS rekursiv über 295 ZIP-Treffer vollständig geprüft. Keine passende Datei gefunden. Kein Nachweis, dass sie nirgendwo existieren. Nicht aus historischem Quellstand neu bauen.

## 2. Belegte Ausgangslage
### Pferdeatelier
Performance-Bericht vom 28.11.2026 dokumentiert installierte UPC 0.8.5-prototype und UPK 0.5.1-prototype. Historische Akte vom 11.09.2026 nennt 17 bearbeitete Recherchegruppen, 9 pairing-ready, 175 fachlich disponierte Gruppen (150 V1-fähig, 25 nicht anwendbar), 7 technisch vollständig definierte Vergleichsprofile in 0.8.6. Nicht mit vollständigem Produktbestand oder aktueller Live-Readiness verwechseln.
0.8.5 enthält dokumentierten Fehler bei ausgelaufenen/unbekannten Produkten. 0.8.6 laut Altprotokoll lokal geprüft, kein Live-Nachweis. Historische sichtbare GitHub-Dateien sind ausdrücklich keine freigegebene Buildquelle. UPK als Produktwissen und UPC als Fachvergleich sind geeignete Wiederverwendungsbasis, nicht ungeprüft freigegeben.
Quellen (Branch hobbyroom/productvergleich-workflow-v070-20260908, Repository hallo-netizen/affiliate-pferdeportal):
- protocol/PROJECT_MEMORY/PROJEKTE/PFERDE_ATELIER/PRODUKTVERGLEICH/CURRENT_STATE.md
- .../ZIELVERTRAG_V2.md
- .../AKTENSCHRANK/05_FACH_DOSSIER_ARTIKELTYP_VERTRAG_V1.md
- .../AKTENSCHRANK/23_UPK051_WORDPRESS_LIVE_BATCH_RECEIPT_20260911.md
- universal-product-comparison/CURRENT_RELEASE_SOURCE.md
Historische zusätzliche Quellprüfung auf hobbyroom/productwissen-maintenance-kiss-20260912: class-upc-project-config.php liest getrennte Projektprofile; Pferdeatelier- und Testprojekt-Manifeste vorhanden; class-upc-affiliate-bridge.php gibt exakte Identifikatoren an vorhandene Affiliate-Schnittstelle, greift nicht direkt auf Affiliate-Tabellen zu. Diese Architektur spricht für gemeinsame Software, beweist nicht Kompatibilität der heutigen Installationen.

### Heutige Beitragsarten
Repository hallo-netizen/k0-multiportal, Branch k0-offline-rule-bindings-20261027, gelesen 02.12.2026:
- offline_writer_dev/portal_auto/KMULTI_PORTAL_REGISTRY.json: alle drei Portale binden Originaltyp Vergleich, keines bindet Produktvergleich als eigene Beitragsart.
- offline_rules/pferdeatelier/RULE_VALUES.json: Vergleich vorhanden, Vergleichskriterien/-ziele und Tabelle vorgesehen.
- offline_rules/portal_bindings/hab_und_bewahr/rulebooks/30_VERGLEICH.json: allgemeiner Vergleich; Regelbuch selbst weist fachliche Freigabe und noch nicht getesteten Writer aus.
- offline_rules/portal_bindings/hobby_depot/regelbuecher/HOBBY_VERGLEICH.json: allgemeiner Vergleich (mindestens zwei Alternativen, identische Kriterien, bedarfsbezogene Empfehlung), dokumentierter Status Entwurf/nicht aktiviert.
Befund gilt für gelesenen Registerstand, nicht als Live-WordPress-Abfrage. Historischer Produktvergleich-Fachvertrag ist vorhanden, aber heutige separate Typbindung fehlt im Register. Neuen Typ nur als Erweiterung des zuständigen Originalwegs, bestehende Vergleichsregeln unverändert. Kein Eingriff in K0. Kein neuer Writer.
Affiliate-Repositories/Arbeitsstände: Hab- und Hobby-branches im Hauptrepository gefunden, unter anderem hab-affiliate-rc44-frontend-slot-and-source-target-20261114 und hobbyroom/hd009-banner-transfer-audit-20261202; noch keine Bestätigung der installierten aktuellen Originalpakete oder der exakten Schnittstellenparität.

## 3. DataForSEO-Vorprüfung (kein Liveabruf)
Dokumentierte Funktionen:
- Keyword Suggestions: genaue Suchphrasen zum Ausgangsbegriff: https://docs.dataforseo.com/v3/dataforseo_labs/google/keyword_suggestions/live/
- Keyword Ideas: kategorienahe weitere Begriffe: https://docs.dataforseo.com/v3/dataforseo_labs/google/keyword_ideas/live/
- Keyword Overview: Suchvolumen, Trends, Suchintention, Werbewettbewerb und SERP-Signale gesammelt für konkrete Begriffe: https://docs.dataforseo.com/v3/dataforseo_labs/google/keyword_overview/live/
Werbewettbewerb ist nicht organische Ranking-Schwierigkeit; Suchvolumen ist Schätzung, Suchintention nur Signal. Keine zusätzliche Intent-Abfrage, wenn Keyword Overview bereits ausreichende Daten liefert. Vorhandene gültige Daten zuerst prüfen. Deutschland/deutsch als vorläufiger gemeinsamer Messkontext.
Vorschlag für eine begrenzte Pilotstichprobe: Pferdeatelier Regendecken (vorhandene Belege), Hobby Depot Airbrush-Kompressoren (Beispiel im aktuellen Regelbuch), Hab & Bewahr Überwachungskameras (vorhandene Kamera-Recherchedateien). Nur bestätigte Kategorien und konkrete Modelle aufnehmen. Je Produktgruppe zunächst eine begrenzte Stichprobe aus generischen Kaufbedürfnissen, konkreten Modellnamen und direkten Vergleichssuchen; identische Metriken und Zeitraum für alle drei. Je Gruppe zunächst bis zu 5 Modelle nach plausibler Markt-/Nachfrageevidenz; bis zu 20 Kaufbedarfsphrasen und bis zu 10 gezielt gefundene Vergleichssuchen, keine künstliche Kombination aller Modelle. Diese Obergrenzen sind ein Vorschlag für die Stichprobe, keine universellen Ausschlussgrenzen. Vorhandene Daten verwenden, fehlende Ergebnisse mit festem Budget ergänzen.
Prüfweg: exakte Modellfamilie (keine unnötigen SKU-Varianten), Nachfrage je Modell/vergleichbare Gruppe, direktes Vergleichsinteresse ODER belegtes Produkt- plus Bedarfsinteresse, plausibler Kaufintent, gleicher Einsatzzweck, belegbare Unterschiede, mindestens eine sinnvolle bedarfsbezogene Empfehlung. Vergleichsauswahl entscheidet nur Produktvergleich. Stichprobe soll Treffer, Ablehnungsgründe, Kosten, organischen Wettbewerb und Affiliate-Potenzial je Portal zeigen. Kein frei erfundener Mindestwert oder gewichteter Score ohne reale Messung.
Keine echte Suchzahlen-/Kostenmessung durchgeführt; Pilot Hab & Bewahr bleibt Hypothese.

## 4. Offene Nachweise und nächster Arbeitsblock (Etappe 1)
1. Exakte aktuelle Originalpakete UPK/UPC sowie relevante Text-/Affiliate-/Design-Anschlüsse und aktuelle Bestandsdaten aller drei Portale beschaffen/lesen. 0.8.6-Kandidat und 0.8.5-Liveversion unterscheiden. Installierte Versionen, gemeinsame vs. individuelle Schnittstellen, Kategoriemapping, PHP/WP und Speicher-/Hostingbedingungen vergleichen. Keine historische ZIP aus veraltetem GitHub-Code erzeugen.
2. Bestehende DataForSEO-Recherche-/Cachefunktion und verfügbare gespeicherte Suchdaten prüfen. Für fehlende reale Stichprobe Zugriff und Kostenlimit klären, einmal gesammelt abfragen. Keine Zahlung ohne Budget.
3. Leistungs-/Speicher-Ausgangswerte aller drei Portale erfassen, verbindliche numerische Grenzen für Datenwachstum, Abfragen, Seitenladezeiten und laufende Kosten festlegen. Erst dann Installationsform, Datenhaltung und Pilotportal endgültig entscheiden.
4. Etappe 1 vollständig dokumentieren. Erst danach Funktionsentwicklung gemäß Vertrag; keine unfreigegebene Implementierung.
Status: keine technischen Gesamtfreigaben, keine installierbare ZIP, keine Änderung an produktiven Systemen. Kein automatischer Workflow gestartet.
## Übergabe für fremde Chats
Lies zuerst ZIELVERTRAG_V1.1.md und diese Datei auf campus/produktvergleich-universal-20261202. Setze ausschließlich den nächsten offenen Block fort. Prüfe neue Belege, ergänze dieses Protokoll; keine erneute Grundsatzentscheidung ohne veränderte Fakten. Änderungen am Zielvertrag nur auf ausdrückliche Nutzerentscheidung.

## Fortsetzung 02.12.2026 – ergebnisoffene Gegenprüfung statt Kopie
Nutzerpräzisierung: Zielvertrag V1.1 ist bindend; Pferdeatelier nur als mögliche Quelle, keine automatische Übernahme, auch Verwerfen oder Vereinfachen einzelner Teile zulässig. Keine endgültige Installationsentscheidung vor Nachweis.

### Kritische Bewertung der historischen Lösung (keine Freigabe)
- Produktidentität, Quellen, gemeinsame Faktenbasis, Trennung Fachurteil/Affiliate und gezielte Neubewertung sind fachlich sinnvoll. Ob der jeweilige Originalcode einfach genug ist, bleibt offen.
- Vollständige Bildung aller zulässigen A/B-Paare und Markt-Vollständigkeitszwang widersprechen der neuen Nachfrage-/Kostenpriorität. Beispiel vor fachlichen Ausschlüssen: 100 Produkte = 4.950 Paare; 1.000 = 499.500. Keine Vollkombination persistent erzeugen. Das ist eine mathematische Obergrenze, keine gemessene Zahl im Liveplugin.
- Zwei-Produkte-Zwang sowie 175 statische Pferdegruppen und die im Altstand noch fehlenden 143/150 Vergleichsprofile sind keine allgemeine Vorgabe. Ein Gruppenprofil nur für tatsächlich benötigte Produktgruppen, mit wenigen kaufrelevanten Kriterien; 2–5 Modelle nach realem Bedarf. Keine universelle starre Merkmalliste.
- Alte Übergabe an damalige ACM/STARTMASTER-Kette nicht übernehmen. Aktuellen Original-Textweg und bestehende Kategorie-/Titelzuständigkeit nutzen. Keine zusätzliche Entscheidungsstation.
- Zentrale Faktenhaltung als Ziel, nicht als Zwang zu einem entfernten Datenbankserver. Gemeinsame Software mit lokalen Daten vs. zentrale Recherche/Produktwissen und lokale fertige Ergebnisse vergleichen; keine Fernabfrage beim Seitenbesuch. Bei wenig Produktüberschneidung kann eine lokale Speicherung mit bedarfsweiser gemeinsamer Wiederverwendung günstiger sein. Hosting, Zugriff, Ausfälle, Betriebskosten noch prüfen.

### Neue Prüfung an real verfügbaren Installationspaketen (nur lesend)
Aus der Dateibibliothek materialisiert und lokal mit ZIP-CRC geprüft (beide fehlerfrei):
- /Hobby Depot/Plugin-Büro/Hobby-Texterstellung-0.4.24.30-TITLE-Reparatur-PRUEFKANDIDAT.zip (93 Einträge; Kandidat, kein Live-Nachweis)
- /hab-und-bewahr/TEXTERSTELLUNG/PLUGIN_FREIGABEKANDIDATEN/HB-Texterstellung-0.4.31.44-DATEINAMEN-GEPRUEFT.zip (92 Einträge; Kandidat, kein Live-Nachweis)
Befunde aus original/pste/includes/:
1. Beide enthalten DataForSEO-Client mit keyword_suggestions, related_keywords, keyword_ideas. requestCached() und peekCached() sind vorhanden; Cacheidentität umfasst Konto, Endpoint und gesamten Request; TTL standardmäßig 86400 s. Identische gültige Anfrage kann ohne Providerzugriff wiederverwendet werden. Es werden jedoch vollständige Antworten in Transients gespeichert; kein Nachweis eines globalen Größenlimits im untersuchten Ausschnitt. Abweichende Payloads erzeugen getrennte Cacheeinträge. Kein ungeprüfter Nachbau des gesamten Archivs, kein zweiter DataForSEO-Client; bestehende Recherche auf kompakte benötigte Daten und tatsächliche Wiederverwendung prüfen. Die Clientdateien sind nicht identisch.
2. class-pste-research-archive.php speichert geparkte Aufträge dauerhaft über WordPress-Optionen, ohne Autoload; Index wird beim Schreiben erneut aufgebaut. Identische Wiederholung wird erkannt. Kein Beleg einer automatischen Bereinigung abgeschlossener Altaufträge in diesem untersuchten Archivpfad. Nicht als neue Produktwissensdatenbank kopieren, keine Löschung am vorhandenen Archiv. Risikobefund, kein bewiesener Live-Performancefehler.
3. class-pste-article-type-extension-registry.php ist in beiden Paketen bytegleich; vorhandener Weg für deklarative Erweiterungen mit Signaturprüfung und expliziter Evidenz, keine neue Fachentscheidung im Router. Die geprüften Erweiterungsmanifeste enthalten keine Einträge unter extensions. Das ist ein konkreter Kandidat für dieselbe gemeinsame Beitragsart-Regel, aber Signier-/Routing-/WordPress-/K-Multi-Anbindung und alleinige Kategorie-/Titelzuständigkeit noch prüfen; nicht bestehende Sicherheitsprüfungen umgehen.
4. Unterschiedliche Portalwrapper und Client-/Archivdateien bestätigen: ein gemeinsamer Kern ist plausibel, identisches Installationspaket aber nicht nachgewiesen. Vor Entscheidung aktuelle Affiliate- und Designanschlüsse aller drei Portale prüfen.
Weitere Originalsuche: 78 GitHub-Releases im ersten Abruf (per_page=100) geprüft; keine Assets namens UPC/UPK/Product Comparison/Product Knowledge/Produktvergleich/Produktwissen gefunden (nur Namensprüfung). Exakte Original-ZIPs weiterhin nicht auffindbar. Pferdeatelier-Performancebericht 30.11.2026 ließ sich nicht als Originaldatei materialisieren; frühere Dateisuche bleibt gültig. Keine Leistungswerte erfinden.
### Offene Arbeit
Reale DataForSEO-Suchwerte und Budget noch offen; keine Providerkosten ausgelöst. Aktuelle Original-UPK/UPC-Pakete und Liveanschlüsse/Performance-Ausgangsmessungen fehlen weiterhin. Kein Plugin programmiert oder installiert, keine Änderung an K0/K-Multi oder Livebetrieb. Etappe 1 bleibt offen; die heutigen konkreten Prüfergebnisse sind zusätzliche Nachweise, keine Gesamtfreigabe. 
