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
