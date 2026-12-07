# Hab und Bewahr — MINI-KISS-Produktzuordnung, Prüfprotokoll 07.12.2026

**Status: Nur lokaler technischer Kandidat; ausdrücklich NICHT live, KEINE Plugin-Abnahme.**

## Originalfehler, nachgewiesen

- Affiliate RC74 + Texterstellung 0.4.31.53: PHP bildet aus Artikeltiteln feste Suchbegriffe und gibt nur acht Warehouse-Kandidaten an MINI, obwohl das private idealo-Warenlager über den zentralen Kategorieentscheid verfügen soll.
- Echter MINI-Artikel 990021 „Mobile Hochwassersperren für Privathäuser im Vergleich“: 13 technische Treffer, acht übergeben, darunter Baby-/Tierbarrieren. EDITORIAL entschied folgerichtig UNCLEAR, keine Behauptung über das gesamte idealo-Angebot.
- Incomplete original MINI 104448: 95 bestehende Artikel; 9 MATCH, 23 UNCLEAR, 63 NO_PRODUCT. Letztere bleiben bei nachweislich fehlerhaftem Altauftrag einmalig für ORIGINAL-EDITORIAL reparierbar, bereits richtige MATCH unverändert.
- Aktuelle MINI-Quelle konnte später empty existing_product_pending zurückgeben. Die alten UNCLEAR-Fälle wurden fälschlich als erledigt behandelt.

## Zielvertrag und Umsetzung

- Einziger fachlicher Entscheider ist ORIGINAL MINI / EDITORIAL. PHP liefert Daten, sucht nicht mehr eigenständig für MINI nach Artikelwort-Varianten und wählt keine acht Kandidaten aus. Keine neue vierte Station, keine zweite fachliche Entscheidung.
- Wordpress liefert auf authentifizierte, vom MINI selbst formulierte Anfrage passende Feed-Zeilen mit fortsetzbarer Paginierung; keine acht Kandidaten, keine bisherige 1000-Seiten-Grenze oder 5000-Produkt-Export-Abbruch.
- Nur die maximal drei bereits von MINI ausgewählten originalen Feed-IDs werden in EXISTIERENDE Produktkampagnen-IDs umgewandelt; ungültige Mischung wird **vor jeglicher Speicherung** verworfen.
- Der **ursprüngliche WordPress-MINI-Einmalimport** prüft genau einmal kampagnenaktuelle Identität. Die vorhandene externe MINI-Freigabe prüft im neuen (nur Hab) Suchmodus ausschließlich technische Struktur, nicht eine veraltete gefrorene Kandidatenliste. Für andere Portale bleibt die originale gefrorene ID-Prüfung unverändert.
- Die authentifizierte REST-Grenze nutzt WordPress manage_options. Niemals einen öffentlichen Produktkatalog oder Zugangsschlüssel in den exportierten MINI-JSON-Text schreiben. Authentifizierung im echten externen EDITORIAL muss noch eingerichtet und getestet werden.

## Lokal nachgewiesen

- 28/28 Positiv-/Negativtests mit echten PHP-Funktionen beider Kandidaten inklusive unverändertem ORIGINAL-MINI-WordPress-Einmalimport in Speicher-Simulation.
- 112/112 PHP-Syntaxprüfungen erfolgreich.
- Exakter Paketvergleich: Affiliate 43 Dateien, 4 geändert, 39 unverändert; Texterstellung 93 Dateien, 1 geändert, 92 unverändert. ZIP-Integrität PASS.
- Neue Gate-Identitätsregel lokal unabhängig gespiegelt und 7/7 geprüft. Zwei neue Tests für den tatsächlich gepinnten Gate-Code in diesem PR ergänzt; **echter GitHub-Actions-Lauf dieser PR noch NICHT nachgewiesen**.
- Keine Änderungen an Design/Amazon/eBay/K0/K-Multi, keine alte Gate-Logik neu implementiert.

## Prüfsummen lokaler, NICHT installierbarer Kandidaten

- Affiliate RC75: SHA-256 `063d625e1bfa8fcf55162605e3abd644229340d16b774eab91725f03a76f5bfa`.
- Texterstellung 0.4.31.54: SHA-256 `814d03e2bd062452a4d914ffe43d8053571f1c361f791daa3de55c90cbe3ca63`.

## Wichtiger fehlender Abschluss — KEIN PASS

1. Der private ORIGINAL-MINI-Workflow in `aje89/pbone-affiliate-prompts` pinnt noch `27398ee496c91d7f983f6be1b9891e47c4fe447d`, ohne diese neue Ausnahme. Dieser PR ist **DRAFT**, nicht gemergt und nicht in jenem privaten Ablauf aktiv.
2. Keine verifizierte, authentifizierte Verbindung vom echten externen MINI-/EDITORIAL-Bearbeiter nach IONOS WordPress. Kein echter Abruf/Übernahme von Live-Feed-Produkten.
3. Kein vollständiger erfolgreicher originaler GitHub-MINI-1DATEI-Lauf des neuen Suchmodus, kein WordPress Live-Reimport, keine öffentliche Live-Sichtabnahme. **Daher keine Installation und keine finale Freigabe.**

**Nächster technisch notwendiger Weg:** ORIGINAL-EDITORIAL-Warenlagerzugriff verbinden, geänderten gepinnten Gate-Code nur nach dessen Original-GitHub-Tests übernehmen, einmal realen Positiv-/Negativdurchlauf bis zur WordPress-Kachel ausführen. Erst danach bereitgestellte Plugin-Pakete freigeben.

## Aktualisierung: tatsächlich geprüfter GitHub-Stand 07.12.2026, 16:01 UTC

- **PR #840** bleibt als Entwurf offen, ungemergt. Aktuell 4 Dateien geändert (einschließlich Testworkflow-Anpassung), 4 Commits vor dieser Protokollaktualisierung.
- GitHub Actions **Run 47861161113 / Job 146775306051** zum PR-Branch `fix/hab-mini-editorial-search-20261207-pinned`: **SUCCESS**, Original-Gate-Paket `test_mini_gate.py` und `test_mini_single_release.py`: **38 Tests bestanden, 0 FAILED/ERROR**. GitHub-Quellartefakt `mini-1datei-tested-gate-source` erstellt. https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47861161113
- Unverändert: Der **private** Ablauf `aje89/pbone-affiliate-prompts/.github/workflows/mini-externe-freigabe.yml` referenziert immer noch das alte feste Commit `27398ee496c91d7f983f6be1b9891e47c4fe447d`; kein Nachweis eines privaten Original-MINI-Laufs im neuen Suchmodus.
- Die neueren Branchtests beweisen den **technischen Gate-Code**, **nicht** den authentifizierten externen Zugriff auf IONOS, echten idealo-Lagerabruf oder einen echten WordPress-Frontend-Gesamtlauf.
- Daher **KEINE LIVE-FREIGABE**, trotz erfolgreich geprüftem öffentlichem GitHub-Gate.

## Fortsetzung bis zum Livetest (07.12.2026)

**Verbindlicher Iststand, nicht eine neue Freigabestelle:**

- Tatsächlicher öffentlicher GitHub-Original-MINI-Gate-Test nach Beseitigung der doppelten Produktidentitätsprüfung: **38/38 PASS** unter **Run 47862927301**, Commit `4be3ef2cb847a2c1e26c3d7da481675d08495552`. Das bestehende Gate prüft bei Hab-/MINI_OWN_SEARCH_V1 nur die Transportform; die einzige technische Kampagnenidentitätsprüfung verbleibt im ursprünglichen WordPress-Einmalimport.
- **Originaler privater Workflow tatsächlich aktualisiert**: `aje89/pbone-affiliate-prompts/.github/workflows/mini-externe-freigabe.yml`, Branch `main`, Commit `88ac16809a04d73708809ccb97543a4bc435659b`. Nur sein ein einziger fest gepinnter Quellstand wurde von `27398ee496c91d7f983f6be1b9891e47c4fe447d` auf oben genannten **38/38 PASS**-Stand geändert; **anschließend zurückgelesen und bestätigt**. Keine neue Station, keine inhaltliche Entscheidung.
- Lokale echte Plugin-Methoden erneut getestet: **28/28 PASS**. Mit synthetischem zugelassenem idealo-Warenlager (75 unpassende Babybarrieren, drei passende Hochwassersperren, eine gesperrte Hochwassersperre), GET mit Folgeseite, POST nur für MINI gewählte Kennungen, originalem WordPress-MINI-Einmalimport sowie manipulierten/fehlenden Quellen und Artikelkennungen.
- **112/112** PHP-Dateien syntaktisch bestanden. ZIP-Inhalt originalkompatibel: Affiliate 43 Dateien, nur 4 verändert; Texterstellung 93 Dateien, nur 1 verändert; **keine Datei hinzugefügt/entfernt**. Exakte unveränderte SHA-256: Affiliate `063d625e1bfa8fcf55162605e3abd644229340d16b774eab91725f03a76f5bfa`, Texterstellung `814d03e2bd062452a4d914ffe43d8053571f1c361f791daa3de55c90cbe3ca63`.
- Zwei bestehende Plugin-Pakete als **nur für den kontrollierten Livetest** bereitgestellt; keine weiteren Plugins. Beide Dateien und der lückenlose ausführliche Bericht wurden dauerhaft unter `/hab und bewahr/Produktzuordnung/Livetest-20261207/` in der Bibliothek abgelegt.
- **Nicht als erfolgreich behaupten:** WordPress-Benutzer hat die neuen Pakete in diesem Turn noch nicht installiert. Geschützter Live-Warenlagerzugriff durch echten MINI-EDITORIAL-Bearbeiter, echte produktive Feed-ID-Übernahme, originaler privater MINI-Dateidurchlauf nach Plugininstall und öffentliche Kachelprüfung stehen weiter aus. Der technische Anschluss erfordert einen geschützten WordPress-Zugang; **keine Passwörter in Chat/Importdatei**. Damit gilt ***bereit für den nächsten kontrollierten Livetest***, NICHT fertige produktive Endabnahme.
