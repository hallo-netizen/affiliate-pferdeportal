# Hobby Depot – konkrete passende Produkte unter Artikeln
**Zielvertrag und Umsetzungsprotokoll | 03.12.2026**
**Status: installierbarer Prüfkandidat; NICHT live installiert.**

## Ziel
- Der allgemeine Amazon-Suchbanner bleibt bestehen. Konkrete Produktkarten stehen darunter separat in den vorhandenen Beitragselementen.
- Pro Ratgeber erscheinen 0 bis maximal 3 bereits geprüfte konkrete Produkte. Bei keinem passenden Produkt bleibt der Bereich leer; bei einem Produkt genau eine Karte. Keine Auffüllung mit beliebigen ähnlichen Produkten.
- Die ursprüngliche Affiliate-Zentrale trifft die fachliche Eignungs- und Produktauswahl einmal. Der Artikelplan speichert die konkreten Produktkennungen; die Anzeige entscheidet nicht erneut.
- Amazon, eBay, Idealo und weitere korrekt integrierte Partner nur bei aktiven Angeboten. Angebote eines Modells werden ausschließlich über die bestehende exakte GTIN-Identitätsprüfung verbunden. Keine erfundenen Links, Preise oder Modellvarianten. Keine Provision als Relevanzkriterium.
- Die bisherigen allgemeinen Amazon-Banner und eigenen Amazon-Artikelkarten bleiben unverändert. Das freigegebene Hobby Depot HD003-Design 1.50.827 wird nicht geändert.
- Redaktionelle Produktvergleichsartikel (eigenständiges Vergleichsprojekt) und K-Multi/K0 sind nicht Teil dieser Änderung.
- Keine zusätzlichen WordPress-Plugins, Tabellen, Hintergrund-Zeitsteuerungen oder externen Produktabfragen bei der Anzeige. Nur die vorhandene Artikelplan-Aktualisierung verarbeitet tatsächliche neue Daten.

## Original und geprüfter Fehler
Das vollständige freigegebene Hobby-Depot-Original HD009 0.1.41 vom 15.11.2026 wurde aus dem bestehenden GitHub-Pluginbüro gelesen und anhand des Original-SHA geprüft:
175322f2a3f26e5640066d0c96e51bfbc8ef9a61ba09339ee8767c943e08f948.
Das Original umfasst 41 Dateien, davon 24 PHP-Dateien, im identischen WordPress-Verzeichnis affiliate-portal-router.

Ursache: Der alte Artikelprodukt-Renderer versuchte nachträglich eine neue Kandidatensuche, wenn zuvor gespeicherte Produkte wegfielen oder unbrauchbar waren. So konnte ein fachlich breiteres Ersatzprodukt bei einem konkreten Ratgeber auftauchen. Diese zweite Auswahl bei der Besucherausgabe widerspricht dem Grundsatz genau einer fachlichen Entscheidung.

## Umsetzung 0.1.42
Nur die bestehende Artikelplan-Ausgabe wurde korrigiert: Sie zeigt ausschließlich die zuvor von der originalen Auswahlstation gespeicherten Produktkennungen, sofern sie weiterhin zulässig sind. Eine ausgefallene Karte wird nicht mit einer beliebig gerankten Alternative nachgefüllt. Bei tatsächlich geänderten Produktquellen übernimmt der vorhandene originale Artikelplan-Aktualisierer die erneute Auswahl.

Zusätzlich heißt die bestehende Box nun „Passende Produkte“. Ihr vorhandenes HTML-Kartenraster, die Affiliate-Kennzeichnung und das akzeptierte HD003-Design bleiben bestehen. Die WordPress-Plugin-Version wurde von 0.1.41 auf 0.1.42 erhöht.

**Genau 2 der 41 PHP/Asset-Dateien verändert:**
1. Haupt-PHP: ausschließlich WordPress-Versionskennung.
2. Ursprüngliches Artikelplan-PHP: keine erneute Auswahl beim Rendern und verständliche Überschrift.

**39 Dateien bleiben byteidentisch.** Dazu gehören vollständig die Amazon-, eBay-, Idealo- und weiteren Anbieterfunktionen, die Feed-Aktualisierung, Partnerprogramme, Banner, Tracking sowie die Original-Karten- und Modellidentitätsregeln.

## Echte Testnachweise
- GitHub Actions: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47135984598 – **SUCCESS**
- ZIP-Dateiliste und ZIP-Integrität: PASS, Original-Pluginordner beibehalten.
- PHP-Syntax: **24 von 24 PASS**.
- Echte ausgeführte PHP-Tests: **22 von 22 PASS**.
- Positiv und negativ geprüft: 0/1/2/3/mehr Artikelprodukte, defekte/deaktivierte/fehlende Produkte, unzulässiger Banner statt Produkt, doppelte GTIN, keine Ersatzauswahl, identische Wiederholung, Anzeigenhinweis und Backend-Vorschau.
- 5 ursprüngliche HD009-Regressionstestprogramme erneut ausgeführt und bestanden: Produktzuordnung, Speicherung, Feedvergleich, Linkziel-Zuordnung und Aktualisierung.
- Keine zusätzliche WordPress-Tabelle, kein zusätzliches Plugin und keine neue externe Anfrage zur Anzeige.
- Ausgabedatei: HOBBY_DEPOT_AFFILIATE_HD009_0.1.42_ARTIKELPRODUKTE_PRUEFKANDIDAT.zip
- Prüfkandidat SHA-256: ad9dc8964397ac765343bbbc48c60096a8d16f6e78d3595ce85cfce53a00965d
- Nachweise im selben ursprünglichen Büro unter CANDIDATES/HD009_0142_BUILD_REPORT.json und CANDIDATES/HD009_0142_REAL_QA_REPORT.json.
- Prüfkandidat im GitHub-Büro unter CANDIDATES; der bisherige CURRENT.zip (0.1.41) bleibt unverändert.
- ZIP: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-hd009-0.1.42-article-products-candidate-20261203/HOBBY_DEPOT_AFFILIATE_HD009_0.1.42_ARTIKELPRODUKTE_PRUEFKANDIDAT.zip

## Noch offen – ausdrücklich kein Live-PASS
Die echte WordPress-Installation wurde nicht verändert. Ohne Live-Prüfung lässt sich nicht behaupten, dass alle veröffentlichten Beiträge eine passende Produktauswahl haben. Die tatsächliche Auswahl, verfügbaren Händler, exakten Modelllinks, Preise, Produktbilder, mobilen Darstellungen und die Ladezeit müssen am eigenen WordPress-Bestand mit Beispielen mit 0, 1 und 3 Produkten überprüft werden.

Wenn schon die ursprüngliche Produktauswahl unpassend oder lückenhaft ist, muss ausschließlich deren zuständiger Originalbearbeiter korrigieren; der Renderer darf nicht erneut über Produkte entscheiden. Bei fehlenden passenden Produkten keine erfundenen Treffer. Vor einer Produktivfreigabe die reale Abdeckung und Seitendarstellung einschließlich allgemeinem Amazon-Banner testen. Rückkehr zu 0.1.41 ist durch unveränderte Originaldatei möglich.

**Abnahmestatus: GitHub-PHP und Regression PASS; echtes WordPress und Live-Anbieter/Performance OFFEN.**
