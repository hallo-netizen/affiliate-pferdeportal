# Umsetzung – genau ein MINI-Reimport, Produktzuordnung (05.12.2026)

## Bindender Zielvertrag
- CATEGORY → EDITORIAL → TITLE, nur die vorhandene technische Abschlussprüfung.
- Genau **eine** bestehende MINI-Reimportdatei mit redaktioneller und Produktentscheidung.
- MINI-EDITORIAL entscheidet einmal. Keine spätere fachliche Neuauswahl.
- K0 und K-Multi nicht verändern. Keine neue Textmaschine, kein zweiter Upload und keine GitHub-/REST-Rückgabe.
- Bestehende Artikel und neue Artikel. Unveränderte Daten nicht erneut entscheiden.
- Die Affiliate-Zentrale liefert ausschließlich echte, bereits gespeicherte und freigegebene Angebote mit ihren Original-Links und Bildern.

## Tatsächliche Umsetzung in isolierten Testversionen
1. Hab Texterstellung 0.4.31.46 → **0.4.31.47-MINI-TEST**. Nur die Hauptdatei `texterstellung.php` geändert; übrige 92 Dateien byteidentisch. Lesender MINI-Export ergänzt eine kurze Liste vorhandener Kampagnen. Der bestehende MINI-Reimport akzeptiert und speichert `product_choices` für neue Themen und `existing_article_products` für bestehende Beiträge.
2. Hab Affiliate 0.1.55-rc58 → **0.1.55-rc59-MINI-TEST**. Nur `affiliate-portal-router.php` und `includes/trait-ppar-article-plans.php` geändert; übrige 35 Dateien byteidentisch. Die vorhandene Angebotsfreigabe bleibt maßgeblich; die Zuordnung wird nur gelesen, nicht fachlich neu entschieden.
3. MINI-Original-Owner-Eingangssperre im bestehenden privaten Repository `aje89/pbone-affiliate-prompts`, Testzweig `test/mini-eindatei-produkte-20261205`, nur EDITORIAL-Feld und bestehende Prüfregeln ergänzt.
4. Tatsächlicher festgehaltener MINI-Ein-Datei-Freigabecode im Repository `hallo-netizen/affiliate-pferdeportal`, Testzweig `test/mini-single-products-20261205`, erweitert das vorhandene signierte Endergebnis; keine zweite Ausgabestation.
5. Neue Artikel behalten ihre Produktwahl im bestehenden Auftrag und bekommen sie beim normalen K-Multi-/WordPress-Artikelimport anhand der bereits nachgewiesenen Kennungen. Kein neues K-Multi-Feld.
6. Bereits veröffentlichte Artikel erhalten ihre Entscheidungen beim selben MINI-Reimport. Unklare, rechtliche oder fachlich unpassende Artikel bleiben ohne Karte.

## Tests und echte Grenzen
- 23/23 bisherige Originalprüfungen in einer lokal simulierten WordPress-Umgebung bestanden.
- 35/35 neue lokale WordPress-Integrationsprüfungen bestanden.
- 59/59 GitHub-Prüfungen im Original-MINI-Owner-Test (34 Standard-/Release- und 25 Owner-/Identitätsprüfungen einschließlich des gemeinsamen Owner→gepinntes Freigabeskript→eine MINI-Datei-Tests): https://github.com/aje89/pbone-affiliate-prompts/actions/runs/47508060063
- 37/37 GitHub-Prüfungen im festgehaltenen MINI-Freigabetest: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47507885804
- PHP-Syntaxprüfung der zwei testbaren Plugin-Pakete vollständig bestanden.
- Keiner dieser Tests ist ein echter WordPress-Livetest. Die zwei Test-Plugins wurden nicht auf einer Live-Site installiert. Echter iPN-Rohfeed, WordPress-Seitenansicht, Händlerlink und Anzeige brauchen eine Testinstallation.

**Abnahmestatus: TESTPAKET FERTIG – PRODUKTIVFREIGABE NEIN.**

## Archiv
Library `/hab und bewahr/Produktzuordnung/HAB_MINI_EINDATEI_PRODUKTZUORDNUNG_TESTPAKET_20261205.zip`. Gesamtpaket-SHA256 `3c13f533ea3cfb861ebea25870f116494a320c76af8d4f2f3320764d7ec44bcc`. Enthält zwei komplette testbare Plugins, Kurzbeschreibung, Nachweis und lokale Prüfprotokolle. Keine privaten WordPress-Originalexporte in GitHub veröffentlicht.

## Übernahme in die anderen Portal-Chats
Nur dieses technische Muster übernehmen, niemals Hab-Produktlisten, Plugins, WordPress-IDs, Anbieterregeln oder alte Fehlerberichte. Originalplugins und MINI-Freigabe für Pferdeatelier/Hobby Depot jeweils lokal prüfen. Keine doppelte Fachentscheidung; immer dieselbe eine MINI-Reimportdatei. Unterlagen sind keine automatische Freigabe fremder Portale.

## Nächster einziger sachlicher Schritt
Die beiden TEST-Plugins auf einer getrennten, authentifizierten WordPress-Testinstallation testen: Export mit vorhandenen Angeboten → normale MINI-Freigabe → **derselbe MINI-Reimport** → zugehörige Artikelentwürfe und Bestandsbeiträge → sichtbare Produktkarten mit echten freigegebenen Händlerlinks. Danach nur bei bestandener Gesamtabnahme über produktive Installation entscheiden.
