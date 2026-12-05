# Hab und Bewahr – Arbeitsstand Artikel-Produkt-Zuordnung

**Stand:** 05.12.2026  
**Status:** Konzept und lokale Prüfungen vorhanden; Live-Integration NO-GO.  
**Arbeitszweig:** test/hab-productmatch-20261204 im Repository hallo-netizen/k0-multiportal.

## 1. Originalbestand

Quelle: WordPress-Diagnose vom 04.12.2026, Pluginstand 0.1.54-rc57, Artikelschema 1.13.

- 149 WordPress-Beiträge.
- 254 gespeicherte idealo-Einträge: 228 konkrete Feed-Produkte und 26 allgemeine Vergleichslinks.
- In der Diagnose sind bei allen 254 Einträgen Aktiv-, URL- und Bildkennzeichen gesetzt. Das belegt nicht, dass die tatsächlichen Händlerlinks, GTINs oder Anbieter-Kategorien im Export enthalten sind.
- Die Diagnose enthält keine originalen Anbieter-Kategoriepfade, keine GTIN/EAN und keine tatsächlichen Tracking-URLs.
- Ein separater Bestandsaudit fand zehn vorhandene Zuordnungen, sämtlich allgemeine idealo-Familienlinks: fünf wahrscheinlich passend, drei unklar und zwei falsch. Das sind gespeicherte Zuordnungen aus der Diagnose, nicht die spätere RC58-Entscheidungsliste.

## 2. RC58-Entscheidungsliste – nicht mit Live-WordPress verwechseln

Das RC58-Archiv 0.1.55-rc58 enthält eine interne Entscheidungsliste für 149 Artikel:
- 149/149 Artikel-IDs und Titel stimmen mit dem WordPress-Diagnosebestand überein.
- Ursprünglich 16 Artikel mit 27 konkreten Produktverweisen.
- 64 Artikel mit erkanntem Produktbedarf; zwei Artikel hatten zugleich konkrete Produktauswahlen.
- 61 Produktfamilien und 70 Artikelverknüpfungen.

Diese Liste ist ein gespeicherter Entscheidungsstand im RC58-Paket. Sie ist kein Nachweis, dass alle 27 Produktverweise live in WordPress angezeigt werden. Die zehn allgemeinen Familienlinks aus der Diagnose und die 27 konkreten Verweise aus dem RC58-Manifest sind zwei verschiedene Datenbestände und dürfen nicht addiert oder gleichgesetzt werden.

## 3. Fehler im generischen PHP-Feedmatcher

Die originale PHP-Methode PPAR_Idealo_Trait::idealo_match_feed_row_to_concept wurde lokal mit 29 realen Produkttiteln und sechs originalen Hab-Konzepten ausgeführt. Die Anbieter-Kategorien waren Testwerte, weil sie in der Diagnose fehlen.

- Ergebnis: 11 falsche Zuordnungen in 29 Fällen, null übersehene Positivfälle.
- Fehltypen: Rauch-/CO-Kombigeräte als reine CO-Melder, Warnaufkleber als Alarmanlage, Fahrzeug-/Wohnmobilalarme als Hausalarm, Bewegungsmelder-Modul, Außeneinheit und E-Bike-Akkuschloss als Tür-Schließzylinder.
- Im Original-Hab-Bridge-Katalog waren keine negativen Ausschlussmarker vorhanden.
- Dieser Test belegt: Der allgemeine Kategorien-/Titelmatcher darf nicht als alleinige Freigabe für eine Artikelkarte verwendet werden.

## 4. RC58-Korrektur – erste nachgewiesene Reparatur

Produkt 990318 – Philips WelcomeHive Pro 2 Video-Türsprechanlage WLAN Außeneinheit Aluminium wurde aus sechs vollständigen System-/Türklingel-Beiträgen entfernt.

- Fünf Beiträge behielten das Balter-Angebot 990313.
- Beitrag 990888 erhielt keine konkrete Karte; die vorhandene Produktfamilie hab-ai-wlan-video-tuerklingel wurde wiederverwendet.
- Korrigierter RC58-Manifeststand: 149 Artikel, 15 Artikel mit 21 konkreten Produktauswahlen, 65 erkannte Produktbedarfe, 61 Produktfamilien und 71 Familienverknüpfungen.
- Lokaler PHP-Artikelauswahl-Replay: 8/8 Prüfungen bestanden. Dieser erste Replay war jedoch zu eng und hat die spätere Siedle-Komponentenfrage noch nicht ausreichend abgedeckt.

## 5. Zusätzliche Prüfung der tatsächlichen Artikelüberschriften

Ein separater MINI-Export vom 04.12.2026 enthält für 15 Artikel aus der RC58-Auswahlliste die WordPress-Titel, Kategorien und Überschriften. Er enthält aber nicht den vollständigen Artikeltext oder einen Inhaltsfingerabdruck.

Die 21 konkreten Produktauswahlen wurden deshalb erneut gegen diese Überschriften geprüft:
- 11 vorläufige semantische Kandidaten.
- 10 zurückgehaltene Fälle.
- Alle 21 Produkt-IDs und Produkttitel stimmen exakt mit gespeicherten idealo-Kampagnen überein.
- Alle 21 Kampagnen tragen im Diagnoseexport Aktiv-/URL-/Bildkennzeichen. Die tatsächlichen Händlerlinks und Rohfeedfelder bleiben dennoch unbewiesen.

### Wichtiger neuer Fund: Siedle A 180-21 S

Das Angebot 990314 – Siedle A 180-21 S IP-Video-Türsprechanlage wurde im ursprünglichen Manifest als Produkt einer Video-Türsprechanlage geführt. Der offizielle Hersteller beschreibt das Modell jedoch als Video-Innenstation; idealo führt den Produkttyp als Video-Innenstation und den Lieferumfang als Video-Inneneinheit:

- Hersteller-Datenblatt: https://www.siedle.com/doc/de/de/did.93653/A-180-21-S_210006508_Datenblatt_AT--de.pdf
- idealo-Produktdaten: https://www.idealo.de/preisvergleich/OffersOfProduct/202165600_-a-180-21-s-ip-video-tuersprechanlage-siedle.html

Daher ist 990314 kein vollständiges Türsprechanlagen-System. Die bisherige Zuordnung zu vollständigen Systemvergleichen ist zurückgestellt. Auch beim Siedle-spezifischen Beitrag 990714 bleibt die Auswahl gesperrt, bis der vollständige Artikel klar belegt, dass eine Innenstation als eigenständige Komponente empfohlen wird.

Weitere zurückgehaltene Fälle:
- 990711: Vergleichsbeitrag; nach Herausnahme der Siedle-Innenstation bleibt nur ein vollständiger Systemkandidat. Kein belastbarer Vergleichssatz.
- 990886: erklärender FAQ-Beitrag; Kaufabsicht aus Überschriften nicht belegt.
- 990899: Grothe-Angebot für Zweifamilienhaus bleibt zurückgestellt; Balter-3-Familien-Angebot ist der stärkere Kandidat.
- 990902: rechtliche Frage zur Kameraattrappe; Produktkaufabsicht nicht belegt.
- 990966: Testsieger-Aussage nicht durch unabhängige Testergebnisse belegt.
- 991135: allgemeiner Einbruchschutz; einzelne Alarmanlage ist als alleinige Produktempfehlung nicht ausreichend begründet.

Die 11 Kandidaten sind ausdrücklich **keine Live-Freigaben**. Sie sind nur die derzeit plausiblen Zuordnungen auf Basis von Artikelüberschriften und gespeicherten Produkttiteln.

## 6. Lokale Prüfungen

- Steckspiel-Prototyp: 25/25 Tests bestanden. Sechs Artikel und zehn Produkte wurden zuvor von ChatGPT manuell semantisch eingeordnet; das Python-Programm hat diese Urteile nur angewendet. Kein autonomer KI-Aufruf im Test.
- Bestandsaudit: 29/29 technische Prüfungen bestanden; es prüfte Bestandszahlen und Sperrregeln, nicht die vollständige Produktqualität.
- RC58-Korrekturdatensatz: 14/14 Integritätsprüfungen bestanden.
- Originaler PHP-Feedmatcher: 11 falsche Zuordnungen in 29 Fällen.
- Erster Artikel-Auswahl-Replay: 8/8 bestanden, aber durch die Siedle-Innenstationsprüfung fachlich eingeschränkt.
- Neuer Überschriften-Audit: 14/14 technische Prüfungen bestanden; 21 Paare geprüft, 11 Kandidaten und 10 zurückgehalten.
- Alle genannten Prüfungen sind lokale/offline Prüfungen. Sie sind kein echter WordPress-/iPN-Live-Ende-zu-Ende-Test.

## 7. Dauerhafte Ablage und Quellen

- Korrekturpaket in der Library: /hab und bewahr/HAB-RC58-KORREKTUR-UND-PRUEFUNG-20261205.zip.
- GitHub-Testzweig: test/hab-productmatch-20261204.
- Vollständiges Arbeitsprotokoll: https://github.com/hallo-netizen/k0-multiportal/blob/test/hab-productmatch-20261204/docs/HAB-PRODUKTZUORDNUNG-ARBEITSLOG.md
- Frühere Steckspiel-Entscheidung: ENTSCHEIDUNG-KISS-STECKSPIEL-20261204.md in der Library.
- Verbindlicher portaluebergreifender Zielvertrag Artikel-Produkt-Zuordnung: siehe Schwesterakte ZIELVERTRAG_V1.0.md.

## 8. Noch offen – nächster Arbeitsblock

1. Den echten iPN-Rohfeed über den bereits vorhandenen RC58-Importweg auf einer Testumgebung auslesen; keine neue Importstrecke bauen.
2. Den vollständigen Artikeltext oder einen verlässlichen Inhaltsauszug samt Fingerabdruck für die 15 betroffenen Beiträge beschaffen.
3. Den direkten semantischen Abgleich durch ChatGPT auf einer vorab festgelegten Positiv-/Negativstichprobe durchführen. Keine manuelle Kategorieübersetzung.
4. Den automatischen ChatGPT-Ereignisweg und die automatische WordPress-Rückübernahme tatsächlich nachweisen. GitHub Actions allein führt kein ChatGPT aus.
5. Erst nach bestandenen Ende-zu-Ende-Tests über eine begrenzte technische Anbindung sprechen.

**Live-Status:** Kein iPN-Livefeed abgerufen. Keine WordPress-Schreiboperation. Kein Produktivplugin verändert oder installiert. K0, K-Multi und MINI unverändert. Keine Plugin-Freigabe.


## 9. Fortschreibung nach erweitertem Artikel-Auswahltest – 05.12.2026

- Die 21 konkreten Produktauswahlen wurden anhand der echten WordPress-Überschriften erneut geprüft: 11 vorläufige Kandidaten, 10 zurückgehalten.
- Neuer fachlicher Fehler: Produkt 990314 (Siedle A 180-21 S) ist laut Hersteller und idealo eine Video-Innenstation, keine vollständige Video-Türsprechanlage. Hersteller: https://www.siedle.com/doc/de/de/did.93653/A-180-21-S_210006508_Datenblatt_AT--de.pdf ; idealo: https://www.idealo.de/preisvergleich/OffersOfProduct/202165600_-a-180-21-s-ip-video-tuersprechanlage-siedle.html
- Die Siedle-Zuordnungen werden deshalb gesperrt. Ein erster lokaler Artikel-Auswahltest 8/8 wird durch die neue Erkenntnis fachlich eingeschränkt und nicht als endgültige Freigabe gewertet.
- Der erweiterte lokale Original-PHP-Artikelauswahl-Replay mit 15 Artikeln und 11 vorläufigen Kandidaten besteht **12/12 Prüfungen**. Er blockiert 990314 und 990318 sowie unklare Vergleichs-, FAQ-, Rechts- und Testsiegerfälle. Kein WordPress-Live-Test.
- Der neue GitHub-Actions-Lauf **47503594666** hat drei Prüfprogramme erfolgreich abgeschlossen: Bestandsaudit 29/29, RC58-Korrekturdatensatz 14/14 und Überschriftenaudit 14/14. Lauf: https://github.com/hallo-netizen/k0-multiportal/actions/runs/47503594666. Das Artefakt enthält die drei maschinenlesbaren Prüfberichte und bleibt 90 Tage verfügbar.
- Das aktualisierte Korrekturpaket liegt in der Library unter /hab und bewahr/HAB-RC58-KORREKTUR-UND-PRUEFUNG-20261205.zip.

**Nächster Schritt:** Original-iPN-Rohfeed und vollständigen Artikelinhalt samt Fingerabdruck auf der Testumgebung beschaffen. Bis dahin bleiben alle elf Kandidaten gesperrt. Kein Produktivplugin, keine WordPress-Daten und kein K0-/K-Multi-/MINI-Ablauf geändert.


## 10. Originalen iPN-Importweg direkt im RC58-Code geprüft – 05.12.2026

Der vorhandene Importweg ist konkreter, als es die Diagnose erkennen lässt:

- RC58 besitzt bereits einen offiziellen iPN-Remote-Export über den gespeicherten API-Key und die ausgewählte Feed-ID.
- Die eigene Hab-Werbefläche ist im Code fest auf Adspace 568944 begrenzt.
- Der Remote-Export lädt den freigegebenen Feed als CSV/GZIP serverseitig über den bestehenden iPN-Endpunkt; kein neuer externer Dienst ist nötig.
- Der Import verlangt die Originalfelder: id, product_title, product_deeplink, ean, gtins_product, asins_product, main_category, sub_category, brand_name sowie image_url oder image_url_1.
- Der vorhandene Auto-Refresh ist bereits auf zwölf Stunden ausgelegt und verwendet ETag/Last-Modified sowie eine Sperre gegen parallele Vollfeed-Läufe. Bei unverändertem Feed und unverändertem Produktkatalog wird kein erneuter Download ausgelöst.
- Daher: **keinen zweiten Feedjob, keinen neuen Importer und keine zusätzliche externe Verbindung bauen.** Zuerst den bestehenden Zugang und die tatsächlich ausgewählte Feed-ID auf der Testinstallation prüfen.

Was noch nicht nachgewiesen ist: Die Zugangsdaten, Feed-ID, tatsächliche Feedzeilen und Händlerlinks liegen nicht in der Diagnose. Ein echter Download wurde in diesem Auftrag nicht gestartet.

**Zusätzlicher Integrationsblocker:** RC58 speichert das ChatGPT-Entscheidungsmanifest derzeit über einen manuellen Administrator-JSON-Upload in der Affiliate-Zentrale. Das erfüllt die Vorgabe „kein zusätzlicher manueller Import“ nicht. Der automatische Rückweg vom privaten GitHub-/ChatGPT-Work-Auftrag nach WordPress ist noch nicht implementiert oder live nachgewiesen. Dieser Weg muss vor jeder Freigabe geklärt werden; kein manueller Upload als Dauerlösung.


## 11. Korrigierter Überschriften-/Intent-Audit – 05.12.2026

Die erste Bewertung mit 11 Kandidaten/10 Holds wurde mit den verfügbaren redaktionellen Intent-Angaben aus der Texterstellung-Diagnose ergänzt und vorsichtiger korrigiert.

- 15 Artikel, 21 Produktpaare.
- **10 vorläufige Kandidaten, 11 zurückgehaltene Fälle.**
- Für sieben der 15 Artikel liegen zusätzlich Artikeltyp und redaktionelle Intent-Beschreibung aus der Texterstellung-Diagnose vom 30.11.2026 vor. Vollständiger Artikeltext und Inhaltsfingerabdruck fehlen weiterhin.
- Ein zusätzlicher Hold: Beitrag 990712 verlangt laut redaktionellem Intent eine einzelne Kamera-Türklingel. Das vorhandene Balter-Angebot ist als Video-Türsprechanlagen-System benannt; die Gleichwertigkeit ist nicht belegt.
- Der Siedle-A180-21-S bleibt gesperrt: Video-Innenstation, nicht vollständiges System.
- Lokaler Überschriften-/Intent-Audit: **16/16 Prüfungen bestanden**.
- Lokaler Original-PHP-Artikelauswahl-Replay mit dem auf zehn Kandidaten begrenzten Manifest: **13/13 Prüfungen bestanden**. Kein Live-Test.

**GitHub-Actions-Hinweis:** Der vorherige erfolgreiche Lauf 47503594666 prüfte noch die ältere 14/14-Version. Ein neuer Lauf mit dem aktualisierten 16/16-Prüfer ist noch nicht erfolgreich nachgewiesen. Die Zwischenläufe 47504230739 und 47504251291 scheiterten an einem falschen Fixture-Pfad im Testskript; der Pfad wurde im Commit 5e6df67ef03907ce88bfa3b7b6845c7306c75b16 korrigiert. Der lokale Test besteht, aber der neue GitHub-Lauf bleibt offen.

## 12. Abgrenzung Produktvergleichsartikel in Hab-MINI

Der MINI-Export vom 04.12.2026 enthält bei einem Produktvergleichsauftrag bereits ein Feld product_package mit requested_article_type=Produktvergleich und konkreten Modell-IDs. Das ist ein belegter Datenübergabepunkt. Die separate Texterstellung-Diagnose vom 30.11.2026 listet bei den K0-freigegebenen Artikeltypen jedoch weiterhin FAQ, Beratung, Vergleich, Anleitung und Bericht – nicht Produktvergleich.

Daraus folgt: Das Vergleichspaket ist im MINI-Export sichtbar; die vollständige Freigabe und Verarbeitung der Beitragsart Produktvergleich durch den Text-/K0-Weg ist damit noch nicht Ende-zu-Ende bewiesen. Andere Portale müssen ihre eigene Beitragsart-/MINI-Unterstützung prüfen und dürfen Hab nicht einfach kopieren.


## 13. Vorhandene Ereignispunkte für einen späteren Batch-Trigger

Die RC58-Codeprüfung hat zwei geeignete Ereignisse gefunden:
- save_post_post ruft bereits handle_article_plan_post_save auf, nachdem ein WordPress-Beitrag gespeichert/importiert wurde. Der vorhandene Code baut nur den Artikelplan; er startet keine ChatGPT-Entscheidung.
- Nach dem Speichern neuer/aktualisierter idealo-Kampagnen wird article_plan_bump_campaign_revision aufgerufen. Das aktualisiert die bestehenden Artikelpläne; es startet keine ChatGPT-Entscheidung.

Damit kann ein kleiner, isolierter Auslöser an vorhandene Ereignisse anschließen, ohne MINI/K-Multi zu ändern. Er würde nur geänderte Artikel bzw. Produkte in einem gemeinsamen Batch an GitHub geben. Der iPN-Feed bleibt bei seinem vorhandenen Zwölf-Stunden-Zeitplan. Die tatsächliche ChatGPT-Work-Ausführung und der authentifizierte WordPress-Rückweg bleiben offen.

Aktualisiertes Korrekturpaket (Library): SHA-256 `01a49e4bee01d9cf0b90498614a383b631e026244e36ea3712879cae890278dd`.


## 14. Endgültiger GitHub-Prüflauf nach Pfadkorrektur – 05.12.2026

Der korrigierte Prüferpfad wurde erfolgreich auf dem Testzweig ausgeführt:
- GitHub Actions Lauf **47505160986 – success**.
- Bestandsaudit **29/29**.
- RC58-Korrekturdatensatz **14/14**.
- Überschriften-/Intent-Audit **16/16**.
- 21 konkrete Produktpaare: **10 vorläufige Kandidaten, 11 zurückgehalten**.
- Artefakt HAB-BESTAND-RC58-AUDIT-20261205, gültig bis 05.03.2027.

Lauf: https://github.com/hallo-netizen/k0-multiportal/actions/runs/47505160986

Die vorherigen Fehlerläufe waren falsche Dateipfade im Prüfer, nicht fachliche Produktfehler. Der neue Lauf bestätigt die aktualisierte 16/16-Version. Der zusätzliche lokale Original-PHP-Artikelauswahl-Replay besteht 13/13, ist aber nicht Teil dieses GitHub-Laufs und kein Live-WordPress-Test.

Aktualisiertes Prüf- und Korrekturpaket (Library) SHA-256: `01a49e4bee01d9cf0b90498614a383b631e026244e36ea3712879cae890278dd`.

## 15. Verbindliche Fehlerkorrektur: Original-MINI-Ein-Datei statt zweiter Importstrecke (05.12.2026)

**Originalzielvertrag und Originalnachweise erneut gegengeprüft:** MINI besitzt die festgelegten Schritte CATEGORY → EDITORIAL → TITLE, nur eine technische Ausgabesperre, **genau eine Reimportdatei**. Bereits getroffene Entscheidungen bleiben gesperrt; nur der ursprüngliche Bearbeiter darf seine fehlerhafte Stufe reparieren. Produktvergleichs-Zielvertrag V1.1 schreibt KISS, einmalige Entscheidungen, minimale Änderung und Bestandsschutz vor. Der Nutzer verlangt ausdrücklich, Produktentscheidungen beim ohnehin stattfindenden MINI-Reimport mitzunehmen.

**Geprüfter Originalnachweis:** Das unveränderte Hab-Textplugin 0.4.31.46 und drei echte MINI-/K-Multi-Aufträge wurden lokal mit 23/23 technischen Prüfungen erfolgreich durch WordPress-Auftrag, K-Multi-Metadaten und simulierte WP-Entwürfe verbunden. Zusätzliche Produktfelder werden bisher pro Artikel abgewiesen, auf Dateiebene ignoriert. Der Original-MINI-Owner-Gate kennt bei EDITORIAL bisher nur box, intent_summary, matched_ref, reason. Das ist die eigentliche kleine Schnittstellenlücke; nicht eine fehlende zweite Transportstrecke.

**Korrigierter verbindlicher Zielweg:** Die einzige fachliche Artikel-/Produktentscheidung entsteht innerhalb des bestehenden MINI-Arbeitsgangs bei der fachlich zuständigen Originalstufe; die eine bereits bestehende MINI-Reimportdatei transportiert das Ergebnis. Der Original-Gate wird nur dafür gezielt angepasst, WordPress speichert es beim gleichen Import im bestehenden Auftrag und verbindet es beim ohnehin stattfindenden Artikelimport mit post_id. Keine separate Affiliate-JSON, keine zusätzliche ChatGPT-Work-/GitHub-/REST-Rückgabe, keine neue Fachstation, keine zweite Entscheidung, keine neuen K0-/K-Multi-Datenfelder und keine neue Recherche für bereits geprüfte Daten.

**Abnahmegrenze:** Lokaler 23/23-Test ist nur der unveränderte Importpfad. Die Erweiterung um Produktdaten ist **noch nicht real umgesetzt und geprüft**. Keine Live-Freigabe. Frühere Dokumentstellen, die eine neue GitHub-Rückgabe als Pflichtblocker nennen, sind **historisch und ausdrücklich überholt**.

**Ursache der vorherigen Fehlberatung:** Zielvertrag/Original-MINI-Workflow wurden vor der Architekturbehauptung nicht konsequent als bindende Ausgangslage gelesen. Deshalb wurde unnötig ein zweiter Import und ein neuer Trigger vorgeschlagen. Das darf kein nachfolgender Chat erneut aufgreifen.
