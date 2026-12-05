# HD009 – Nutzerabnahme 05.12.2026 – Version 0.1.48 – PASS

**Freigabe:** Nutzer bestätigt im Chat am 05.12.2026 ausdrücklich „plugin ist pass. dokumentiere und speicher im plugin büro ab“. Damit ist die zuvor offene Live-Abnahme für den hier behandelten Amazon-Bannerumfang abgeschlossen (Nutzerbestätigung, kein eigenständiger Livezugriff durch ChatGPT). Keine erneute Simulation und keine weitere Pluginänderung.

**Aktueller freigegebener Installationsstand: 0.1.48.** Originaldatei aus CANDIDATES/HOBBY_DEPOT_AFFILIATE_HD009_0.1.48.zip unverändert als CURRENT.zip und HOBBY_DEPOT_AFFILIATE_HD009_0.1.48.zip im Plugin-Büro abgelegt. 1.624.879 Bytes; SHA-256 laut Originalprüfbericht: d5439496d5e9c9a81323a08eb2ea2bacd944c175b48288f80e3f45e29c9b1f1c. Version 0.1.47 bleibt als Vorversion erhalten.

## Ursache und verbindliche Regel
0.1.47 übernahm freie Artikelsuchwörter, auch Ortsanfragen, als Amazon-Suchziel. Beispiel „3D-Bogenschießen Frankfurt“. Die freigegebene 0.1.48 verwendet den kanonischen Hobbynamen für Überschrift und Amazon-Suche, hier „3D-Bogenschießen“. Ein Amazon-Beitragsbanner bleibt grundsätzlich auf jedem Artikel sichtbar; bestehende ausdrückliche Werbepausen und Amazon-Einstellungen bleiben gemäß Zielvertrag bindend. Zuordnung über vorhandene Kategorien, ersatzweise eindeutigen Hobbynamen im Titel; bei Konflikt oder fehlendem Hobby neutral „Hobby-Ausrüstung“. Keine Ortslisten oder individuellen Sonderfälle. Eine einzige zuständige Auswahl in HD009. Keine zweite Prüfung oder Entscheidung. Design, Anzeigenmarkt, Kategorien, Textworkflow, Affiliate-Tag und separate Produktkarten bleiben unverändert. Keine neuen Tabellen, APIs, Cronjobs oder kostenpflichtigen Abfragen.

## Nachweise
- Verbindlicher Zielvertrag: ZIELVERTRAG_AMAZON_HOBBY_20261205.md. Die ältere Amazon-Zielregel aus 0.1.47 ist für Beitragsbanner damit überholt.
- Originalprüfbericht: CANDIDATES/HD009_0148_TEST.json, PASS, 4.530 PHP-Prüfungen für 381 kanonische Hobbys, 24 PHP-Dateien. Einzige geänderte Programmdatei laut Bericht: affiliate-portal-router/hobby-depot-affiliate-router.php.
- Originalarchivierung: https://github.com/hallo-netizen/affiliate-pferdeportal/commit/51bc4b24e0c147a2519c16309524fab3fe4528ff.
- Das historische Test-JSON bleibt unverändert (damals Live OFFEN); der aktuelle Live-Status ist durch diese Nutzerabnahme PASS.
- Keine pauschale Abnahme aller eBay-/Idealo-Produkte, keine neue Performance- oder Designprüfung.

**Abschluss:** Amazon-Überschrift und Amazon-Zielseite freigegeben. Für diesen Auftrag keine weiteren offenen Arbeiten. Hauptbranch und andere Plugin-Büros bleiben unverändert.

---

# Historische Stände (nicht CURRENT)

# 04.12.2026 – Nutzerabnahme: Design und Amazon-Zielseiten bis auf Weiteres PASS

Nutzer bestätigt Design 1.50.828 und Amazon-Zielseiten der Affiliate-Zentrale 0.1.47 anhand der Live-Ansicht (Airbrush-Absauganlage). Geltungsumfang: Gestaltung und Amazon-Zuordnung, keine pauschale Abnahme aller konkreten Idealo-/eBay-Produkte. Keine weitere Pluginänderung. Linktextfehler im redaktionellen Artikel wird separat an der bestehenden Linkregel bearbeitet. Prüflauf: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47324808944. Beide geprüften Original-ZIPs als CURRENT im jeweiligen GitHub-Büro auf diesem Arbeitsbranch gesichert; Vorstände bleiben in Git erhalten. Hauptbranch unverändert.

Aktuelle Version: 0.1.47

Ausgangspunkt HD003 1.50.827, HD009 0.1.45 und 0.1.46.
Originalfehler reproduziert: Airbrush-Ausrüstung erbt Airbrushpistolen unabhängig vom Artikelkeyword.
HD009 0.1.47: bestehender zentraler Banner-Owner verwendet das vorhandene artikelgenaue WordPress-Fokuskeyword, bei fehlendem Keyword nur ausdrücklich im Titel belegtes genehmigtes Suchziel. Bei unklarer Zuordnung keine Werbung. Keine zweite Auswahl im Design; Kategorien und Hobbyregister bleiben unverändert. Artikelprodukt-Plan aus 0.1.46 erhalten. Keine neuen Tabellen, Worker oder API-Anfragen.
HD003 1.50.828: weiße Sidebar ohne Kastenhintergründe, Hab-209-Banner mit vollständigem Titel, Beitragsfoto und Original-Wortmarke, vorhandener Affiliate-Link unverändert. Mobilposition und bestehende Produktkarten erhalten.
PHP- und Browser-Simulation bestanden, keine Live-Abnahme. Die fachliche Eignung der konkreten Idealo-Produktkarten ist ein separates Problem und nicht Gegenstand der Bannerkorrektur.
a0d4585974b29cee754d79373fe7d86f491e5dfec3861eac4b8d26c7b4e93cc8  /tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.828.zip
09d88ff09982a86630fb3adc9cd80e5ac88cc583644a1b12ad470d43ed2cd1f0  /tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.47.zip

---
# HD009 – aktueller Affiliate-Stand 0.1.45 – 02.12.2026

Nutzerabnahme: Anzeige pass. Vollständiges Originalplugin, CURRENT.zip, SHA-256 11a23dfdffd0747f95b5f8223ea805add65115bb927bff36d0f6a6ae1245b17a, 1.624.471 Bytes.

Enthält die funktionsfähige Amazon-Beitragsausgabe aus 0.1.44, konkrete Suchziele und Vererbung aus 0.1.43, thematische Bilder nach Hab-und-Bewahr-Konzept und orangefarbenen Button unten links. 91 individuelle Hobbymotive und 290 Gruppenmotive. Bestehende Produktausgabe bleibt erhalten. Die zwei nicht live nachgewiesenen eBay-Performance-Änderungen aus 0.1.43 sind seit 0.1.44 zurückgenommen.

131 Funktionstests und 24 Browserprüfungen erfolgreich: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/46860017116. Live-Anzeige vom Nutzer bestätigt; fachliche Richtigkeit sämtlicher Idealo-Produkte und Ladezeitmessung nicht damit bestätigt. 9 unklare Hobby-Suchziele bleiben zur Prüfung markiert.

Download: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-hd009-0.1.45-banner-images-20261202/HOBBY_DEPOT_AFFILIATE_HD009_0.1.45.zip

---

# HD009 – Hobby Depot Affiliate-Zentrale – gültiger CURRENT-Stand

**Version 0.1.32 · 08.11.2026**

- **Offizieller aktueller Installationsstand:** `HOBBY_DEPOT_AFFILIATE_HD009_0.1.32.zip`, vollständiges WordPress-Plugin im Originalverzeichnis `affiliate-portal-router/`; `CURRENT.zip` byteidentisch. Größe 1.564.075 Bytes, SHA-256 `d433db74b493407a4c26faef591574e644201846078b7aa7aa3541126f9359b8`, Git-Blob `eddd26ff7211fe7075d2ff91b46b4e88372bc8ad`. Version 0.1.31 bleibt als eindeutig benannte Vorversion vorhanden.
- **KISS/Ursachenfix:** Die geprüfte DataForSEO-Automatik aus 0.1.31 nimmt keine unbestimmten Ausrüstungswörter als Amazon-Suche. Keine beliebige zweite oder dritte Materialposition aus dem Hobbyregister als Ersatz. Nur ein klarer primärer Artikelgegenstand, zusätzlich **wörtlich im echten WP-Artikeltitel belegbar**. Reales bisheriges Beispiel: „Metallringe“ für Kettenhemdflechten wird durch sachlich belegte Kombination `Kettenhemd Ringe` ersetzt. Deutsche Komposita wie `Kettenhemdringe` werden in Amazon-Ergebnistiteln erkannt.
- 862 tatsächliche Hobbyregisterdatensätze und 381 aktive HD003-Kategoriehobbys: **186 potenziell prüfbare Primär-Produktbegriffe**. Kein blindes Auffüllen auf 381; unklare Ausrüstung wird nicht kostenpflichtig recherchiert.
- **Kosten:** Frühere Zustimmung zur kostenpflichtigen 0.1.31-Automatik wird beim Update ungültig; Nutzer muss nach dem kostenlosen Vorabtest aktiv neu zustimmen. Alle 0.1.31-Sicherungen bleiben: 5 automatische bezahlte DataForSEO-Tasks pro UTC-Tag, offene Aufgabe sperrt Doppelzahlung, GET-Abruf ohne neue Suchkosten, Fehlerabschaltung, genaues WordPress-Ziel und dieselbe bestehende ASIN-Ablage.
- **Unverändert:** Alle bestehenden Affiliate-Anzeigen-/Providerwege und Produktkartendarstellung, HD003-Design **1.50.806**, HD006 **Bildzentrale** und HD007 Register. Eine separat geplante eBay-/Idealo-Provider-Priorität aus einem nicht bestandenen Versuch 0.1.30 wurde nicht stillschweigend gemischt.
- **Testbeleg:** GitHub Actions **42500774245**, vollständiges ZIP 41/41 CRC, PHP 24/24, reale PHP-Tests gegen Original-Hobbydaten und synthetische DataForSEO-Antworten inklusive Positiv-/Negativ-Artikeltests, Sicherheitsstop und Tageslimit PASS. **Keine bezahlte API-Abfrage**, **keine behauptete WP-Liveinstallation**.
- **Nächstes:** HD009 0.1.32 installieren und im vorhandenen Amazon-Backend einen **kostenfreien Kandidatencheck** durchführen; Automatik vorerst deaktiviert lassen. Danach verlässliche, lizenzierte Amazon-Produktfotos und die vollständige eBay-/Idealo-Produktkachel-Prüfung. Vollständiger Bericht: `AFFILIATE/DATAFORSEO_SUCHWORTPRUEFUNG_0.1.32_20261108.md`.
