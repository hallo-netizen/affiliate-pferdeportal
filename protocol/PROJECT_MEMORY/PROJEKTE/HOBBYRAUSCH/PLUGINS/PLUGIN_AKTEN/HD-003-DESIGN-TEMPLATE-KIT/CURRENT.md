# 04.12.2026 – Nutzerabnahme: Design und Amazon-Zielseiten bis auf Weiteres PASS

Nutzer bestätigt Design 1.50.828 und Amazon-Zielseiten der Affiliate-Zentrale 0.1.47 anhand der Live-Ansicht (Airbrush-Absauganlage). Geltungsumfang: Gestaltung und Amazon-Zuordnung, keine pauschale Abnahme aller konkreten Idealo-/eBay-Produkte. Keine weitere Pluginänderung. Linktextfehler im redaktionellen Artikel wird separat an der bestehenden Linkregel bearbeitet. Prüflauf: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47324808944. Beide geprüften Original-ZIPs als CURRENT im jeweiligen GitHub-Büro auf diesem Arbeitsbranch gesichert; Vorstände bleiben in Git erhalten. Hauptbranch unverändert.

Aktuelle Version: 1.50.828

Ausgangspunkt HD003 1.50.827, HD009 0.1.45 und 0.1.46.
Originalfehler reproduziert: Airbrush-Ausrüstung erbt Airbrushpistolen unabhängig vom Artikelkeyword.
HD009 0.1.47: bestehender zentraler Banner-Owner verwendet das vorhandene artikelgenaue WordPress-Fokuskeyword, bei fehlendem Keyword nur ausdrücklich im Titel belegtes genehmigtes Suchziel. Bei unklarer Zuordnung keine Werbung. Keine zweite Auswahl im Design; Kategorien und Hobbyregister bleiben unverändert. Artikelprodukt-Plan aus 0.1.46 erhalten. Keine neuen Tabellen, Worker oder API-Anfragen.
HD003 1.50.828: weiße Sidebar ohne Kastenhintergründe, Hab-209-Banner mit vollständigem Titel, Beitragsfoto und Original-Wortmarke, vorhandener Affiliate-Link unverändert. Mobilposition und bestehende Produktkarten erhalten.
PHP- und Browser-Simulation bestanden, keine Live-Abnahme. Die fachliche Eignung der konkreten Idealo-Produktkarten ist ein separates Problem und nicht Gegenstand der Bannerkorrektur.
a0d4585974b29cee754d79373fe7d86f491e5dfec3861eac4b8d26c7b4e93cc8  /tmp/HOBBY_DEPOT_DESIGN_HD003_1.50.828.zip
09d88ff09982a86630fb3adc9cd80e5ac88cc583644a1b12ad470d43ed2cd1f0  /tmp/HOBBY_DEPOT_AFFILIATE_HD009_0.1.47.zip

---
# HD003 CURRENT 1.50.821 – schlichte Produktleiste – 29.11.2026

Auf Nutzerauftrag als aktuelles vollständiges Designplugin gesichert. Gestaltungsvorschau 2 ausgewählt; Live-Sichtabnahme nicht ausdrücklich bestätigt.

- Weißer Hintergrund, keine verschachtelten Rahmen, dezente Trennlinien, kompakter Abstand zur Überschrift „Passende Produkte“.
- Türkise Buttons, dunkle Produkttitel. Bild und Text nebeneinander ab 260 px tatsächlicher Boxbreite; darunter vertikal zur Sicherung der Lesbarkeit.
- Ausgangspunkt 1.50.820: einheitliche Produktkartendarstellung bei einem, zwei oder drei Produkten. Produktauswahl, Produktdaten und Affiliate-Links unverändert.
- 21 Browserkombinationen und 26 bestehende Funktionstests bestanden; vollständige ZIP und PHP-Syntax geprüft. Prüfbeleg: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/46274416913
- CURRENT.zip und HOBBY_DEPOT_DESIGN_HD003_1.50.821.zip identisch; SHA-256 86c392b43057a477eb7fead9354e997822ec5a46ecad104f2455ed7c890034f8; 65.770.144 Bytes.
- Download: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-hd003-1.50.821-white-product-list-20261129/HOBBY_DEPOT_DESIGN_HD003_1.50.821.zip
- Vorversionen 1.50.820 und 1.50.819 erhalten. Live-Sichtprüfung offen. Keine Änderung der Affiliate-Zentrale oder anderer Plugins.

Führender Stand der Designakte auf Arbeitsbranch hobbyroom/hd003-150821-white-product-list-20261129; Hauptbranch unverändert.

---

# HD003 CURRENT 1.50.819 – Beitragsdesign – 29.11.2026

Auf Nutzerauftrag als aktuelles vollständiges Designplugin im Büro gesichert. Live-Sichtabnahme nicht ausdrücklich bestätigt; keine weiteren Änderungen am Plugin.

- Rechte Spalte auf Desktop/Tablet bündig mit Bildoberkante, auch bei mehrzeiligen Überschriften. Mobil bisherige Anordnung unverändert.
- Affiliate-Buttons einschließlich tatsächlicher HD009 Produkt-CTA in Hobbydepot-Türkis #00777D, weißer Text, Hover #086D72.
- Box-Hintergrund, Produkt-/Linkauswahl und übrige Funktionen unverändert. Nur Artikel-CSS und Versionsangabe geändert.
- Ausgangspunkt freigegebene 1.50.817; 1.50.818 war interner Zwischenstand, durch 1.50.819 mit zusätzlicher tatsächlicher CTA-Variante ersetzt.
- 26 Funktionstests, 16 Browserfälle, Hover-/Ohne-Bild-Test, vollständige ZIP und PHP-Syntax bestanden. Prüfbeleg: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/46266240590
- CURRENT.zip und HOBBY_DEPOT_DESIGN_HD003_1.50.819.zip identisch; Git-Blob 48e46854d678f9e8d36cd7e59bde9b1bdf10c24e; SHA-256 3a0e7bca6a7d95eb6f79b3e875be7b78b944eb8a06837dd4805b693944b441a9; 65.769.054 Bytes.
- Download: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-hd003-1.50.819-image-alignment-20261129/HOBBY_DEPOT_DESIGN_HD003_1.50.819.zip
- 1.50.817 und frühere Versionen bleiben erhalten. Live-Sichtprüfung und fachliche Produktzuordnung sind nicht durch diese Designsimulation bestätigt. Affiliate-Zentrale nicht verändert.

Führender Stand der Designakte auf Arbeitsbranch hobbyroom/hd003-150818-image-alignment-turquoise-20261129; Campus-Hauptbranch unverändert.

---

# HD003 CURRENT 1.50.817 – Beitragsdesign – 29.11.2026

**Nutzerabnahme: „bis auf weiteres pass“.** Aktueller freigegebener Designstand 1.50.817, Ausgangspunkt 1.50.816. Keine weiteren Änderungen beauftragt.

- Beitragsüberschrift, einziges Beitragsbild und Text in derselben linken Spalte; rechte Spalte beginnt auf Überschriftenhöhe. Desktop/Tablet zweispaltig ab 768 px.
- Rechte Spalte: vorhandene Produktbox (bis zu drei Angebote), weiterführende veröffentlichte Beiträge statt Kategorieverweisen, vorhandener Affiliate-Banner/Amazon-Link. Keine erfundenen Angebote. Kompakte Leerplatzhinweise ausschließlich für Administratoren.
- Mobil: Produkte nach erstem Abschnitt, Banner nach drittem Abschnitt; keine Verdoppelung. Vorhandene Tabellen, Merksätze, Quellenlinks und zusätzliche Sachbilder bleiben erhalten.
- Nachweis: 26 PHP-Funktionstests, 8 Browserprüfungen, 1291 ZIP-Dateien und sämtliche PHP-Syntaxprüfungen bestanden. https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/46263501868
- Vollständige freigegebene ZIP: CURRENT.zip und HOBBY_DEPOT_DESIGN_HD003_1.50.817.zip, identischer Git-Blob 2dd9be6283df13879a9dcccb5f780aafd7fb65a8, SHA-256 2cfd01f3d66c28b579e2b2a647bcbde765110c856ea1018210c3c5913a5f5eea, 65.768.486 Bytes.
- Download: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-hd003-1.50.817-article-grid-20261129/HOBBY_DEPOT_DESIGN_HD003_1.50.817_BEITRAGSRaster.zip
- Grenzen: Nutzerfreigabe bis auf Weiteres, keine separate Live-Bestätigung der tatsächlichen Produkt- und Amazon-Versorgung; Simulation ist kein Live-Datenbanktest. Affiliate-Zentrale und übrige Plugins unverändert. 1.50.816 und 1.50.814 bleiben erhalten.

## Ablage
Führender Stand dieser Designakte auf dem Arbeitsbranch hobbyroom/hd003-150817-article-grid-20261129; keine ungefragte Änderung des Campus-Hauptbranches.

---

# HD003 CURRENT 1.50.814 – keine leeren Affiliate-Produktkarten

Fehlerwurzel: eingeloggte Produktplatzhalter wurden als Empfehlungen-Karten ausgegeben. 3 Quellzeilen korrigiert, 36 originale PHP-Lauftests und 1.291 ZIP-CRC bestanden. Vollversion sha256 \`263284e057b9c2a3cc57cc4807301ab2e74c1daeae8dfeb0a16191c49a9dc18f\`. Vorversion 1.50.813 sicher gespeichert. Lücken bei echter Produktversorgung bestehen weiter. Führendes Fehlerregister: \`DESIGN/HD003_FEHLERPROTOKOLL_LEERE_PRODUKTKARTEN_20261113.md\`.

GitHub Actions: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/43411117782

---

# HD003 CURRENT 1.50.813 – sichtbares Beige und Türkis

Vollständiges CURRENT.zip SHA256: 5fb7053f31d705b9c2001fbcdfecf518c05d8c1fe52283f058943ca48f6eba73. Vorversion als versioniertes ZIP archiviert. Details: DESIGN/HD003_SICHTBARE_PRODUKTBUTTONS_1.50.813_20261113.md.

---

# HD003 CURRENT 1.50.812 – richtige Produktkarten

Full plugin 1a5cad59bf033780abcc08f3ae70f7e7fbaf6a8c209d4cd97371e5828287dafc. 1.50.811 unverändert archiviert. Beleg: DESIGN/HD003_1.50.812_PRODUKTKARTEN_20261113.md

---
# HD003 CURRENT 1.50.811 – ein Anzeige-Hinweis / Produktkarten 3-2-1

Vollständiges ZIP SHA256: 3cc8118ed5d9d22acadfd2e9aa9184068f71cbe9ccb2574bcffacdd16d8ac6df. Sicherung 1.50.810 erhalten. Beweis: DESIGN/HD003_PRODUKTKARTEN_ANZEIGE_EINMAL_1.50.811_20261113.md.

---

# HD003 – Hobbydepot Design – CURRENT 1.50.810 (09.11.2026)

**Aktuelle geprüfte Vollversion 1.50.810:** Mobile Weiter-Navigation im Hobbyfinder wird jetzt nach jedem Schritt sichtbar an die neue Frage und die erste Auswahlmöglichkeit gescrollt; nach Schritt 8 zur Ergebnisüberschrift. Gilt ausschließlich für Bildschirmbreiten bis 720 px. Desktop, Hobbyregister-Kern HD007, Foto-/Affiliate-Funktionen und die 14-px-Kategorie-Korrektur aus 1.50.809 unverändert.

**Geprüft:** Original-1.50.809-SHA als Ausgangspunkt, 13/13 PHP syntax, ZIP-CRC 1291/1291, nur 2 veränderte PHP-Dateien (Versionskopf + Hobbyfinder-Weiter). Aus dem neuen Plugin extrahiertes echtes Hobbyfinder-JavaScript: acht Weiter-Schritte einschließlich Ergebnisübergang in Browser-Simulation mit 360, 390 und 700 px PASS; Desktop 1024 px ohne automatische Positionsänderung PASS. GitHub Test-Workflow [42592986004](https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/42592986004).

**Installationsdatei:** https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-depot-hd003-1.50.810-mobile-weiter-scroll/HOBBY_DEPOT_DESIGN_HD003_1.50.810_MOBILE_WEITER_SCROLL.zip
Vollversion im isolierten Pluginbüro: `HOBBY_DEPOT_DESIGN_HD003_1.50.810.zip` und identische `CURRENT.zip`. 65.763.742 Byte, SHA-256 `d63c2c7413f1f3d8ac635abffd3ec7ea69ea0fddff5b4fc6dd4e676ac9c7b1c6`. Vorversion 1.50.809 unverändert im Archiv. **WordPress-Liveinstallation und Liveabnahme offen.**

---

# HD003 – Hobbydepot Design – CURRENT 1.50.809 (09.11.2026)

**Aktuelle geprüfte Vollversion: 1.50.809.** Original 1.50.808 bytegenau als Ausgangspunkt geprüft; nur die vorhandenen Design-PHP-Dateien gezielt verändert (Versionswechsel und mobile Kategorietexte).

- **Mobil bis 760 px:** sichtbarer und ausgeklappter Kategorietext einheitlich **14 px**, einschließlich mittlerer Ebene und Sonderfall **Schuhmacherei/Kettenhemd-FAQ**. Überschriften, Desktop, Layout und Fremdplugins unverändert.
- **Hobbyfinder Ergebnisfotos:** die Originalfunktion gibt Bilder nur bei vorhandener, genau zugeordneter Bild-URL aus; das mobile Raster blendet Fotos nicht aus. Mobile Rendering-Test 360/390/620/760 px mit vorhandenem Testbild erfolgreich. **Kein Live-PASS** für echte Hobbyfinder-Ergebnisbilder, da `/magazin/hobbyfinder/` und `/hobbyfinder/` bei der aktuellen Liveprüfung 404 lieferten; keine Bildzuordnungen geändert.
- **Prüfung:** ZIP 1291/1291, PHP 13/13, Quellvergleich genau 2 betroffene PHP-Dateien, Browser-Regressionen 360/390/620/760/1024 px bestanden; GitHub Action [42586622583](https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/42586622583).
- **Volles Installations-ZIP:** https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-depot-hd003-1.50.809-mobile-14px/HOBBY_DEPOT_DESIGN_HD003_1.50.809_MOBILE_14PX.zip
- Archivierte Vollversion `HOBBY_DEPOT_DESIGN_HD003_1.50.809.zip` und gleiches `CURRENT.zip` im isolierten HD003-Pluginbüro. 65.763.496 Bytes, SHA-256 `3814889dd2178d1af3674a119284cab8d7317c7a70679ed835fb616fe0bbe79b`.
- **WordPress-Installation/Sichtkontrolle noch offen.** Alte 1.50.808 bleibt unverändert als Rückfallversion, Pferdeatelier/K0, Affiliate HD009, Bildzentrale und Hobbyregister unangetastet.

---

# HD003 – Hobbydepot Design – CURRENT

**Aktuelle vollständige lokale Installationsfassung: 1.50.808 (08.11.2026).** Letzter vom Nutzer im Screenshot bestätigter Live-Stand: 1.50.807; 1.50.808-Live-Sichtprüfung offen.

**Warum 1.50.808?** Der Nutzer hat die zu flache, verzerrt wirkende Eigenwerbung in 1.50.807 verworfen und ausdrücklich die Rückkehr zum **alten Originalbanner aus 1.50.806** verlangt. Deshalb wurde das echte Originalbild samt Original-Höhenverhältnis, Original-Overlay und beiden vorhandenen Werbebedingungen-/Preise-Klickflächen **bytegenau aus 1.50.806 übernommen**. Keine künstliche Skalierung, kein abgeschnittener Flachbanner. Lupen-Hero und kurzer Untertitel **„Das passende Hobby für dich.“** bleiben von 1.50.807 erhalten.

**Voll-ZIP:** `HOBBY_DEPOT_DESIGN_HD003_1.50.808.zip` **und byteidentische `CURRENT.zip`** im isolierten HD003-GitHub-Pluginbüro auf Branch `hobbyroom/hd003-150807-hobbyfinder-20261108` (Git-Blob `3403ec7ad32a2fcec5a5bff0f21186d86d0d1909`). 65.763.366 Byte, SHA-256 `cbf03e54dd7bf4ae44ea6beac66f1ee53d188732d6da4b6c1c92df1b9b5b8f15`. GitHub-PR [#724](https://github.com/hallo-netizen/affiliate-pferdeportal/pull/724) noch offen, Campus-Hauptbranch nicht überschrieben. Direkter Download: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-depot-hd003-1.50.808-original-banner/HOBBY_DEPOT_DESIGN_HD003_1.50.808_HOBBYFINDER_BANNER_ORIGINAL.zip

**Prüfung:** 1.50.806-Ursprungs-ZIP exakt per SHA256 geprüft. Vollständiges 1.50.808-Plugin enthält 1291 Dateien: **1288 Originaldateien byteidentisch**, 2 PHP-Dateien gezielt geändert (Hobbyfinder-Bild-/Text-Zuordnung und Versionskopf), genau 1 neues Lupen-Bild. 13/13 PHP-Dateien Syntax PASS; ZIP CRC 1291/1291 PASS; Originalbanner-Bild/Styles/Klickflächen unverändert; zwei korrekte Zielpfade aus Original unverändert. GitHub Actions `42506740141` erfolgreich. Keine zusätzliche WordPress-Liveabnahme oder neue Seitenmodellierung behauptet.

**Unverändert:** alle anderen Magazine, Kategorien, Beitragsdesign, Anzeigenplätze, HD006 Bildzentrale, HD007, Affiliate, Pferdeatelier/K0. **Alte Eigenwerbe-Banner-Version unverändert**, nicht eine erneute Komprimierung des Bannerbilds.

**Bürovertrag:** [EVIDENCE_1.50.808.md](./EVIDENCE_1.50.808.md). Nur 1.50.808 als aktuelles Download-Plugin weitergeben; 1.50.807 archiviert.

---

## Historischer Zwischenstand 1.50.807 (durch Banner-Rücknahme abgelöst)

# HD003 – Hobbydepot Design – CURRENT

**Stand 08.11.2026: vollständiger Installationskandidat 1.50.807 (Hobbyfinder).**  
**Produktiv zuletzt vom Nutzer gemeldet: 1.50.806; 1.50.807 noch nicht live abgenommen.**

**Voll-ZIP:** `HOBBY_DEPOT_DESIGN_HD003_1.50.807.zip` im isolierten GitHub-Pluginbüro (`ISOLIERTE_PLUGINS/HD-003-DESIGN-TEMPLATE-KIT/`), **65.784.974 Bytes**, SHA256 `494bd514882695f81357f53fe3d9608d3a2d4a4c6fda0a974b8d72a97cf0ce02`.
Direktdownload: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-depot-hd003-1.50.807-hobbyfinder/HOBBY_DEPOT_DESIGN_HD003_1.50.807_HOBBYFINDER.zip

**Nur Hobbyfinder** (`/magazin/hobbyfinder/`): Betreiber hat Lupen-Hero und kurzen Spruch **„Das passende Hobby für dich.“** ausdrücklich freigegeben; damit wird das alte `suchen-finden.webp` auf dieser einen Seite ersetzt. Das bisherige hohe Eigenwerbebanner wird auf Hobbyfinder durch kompakte, flache Darstellung mit kleineren, mobil lesbaren echten Buttons „Werbebedingungen“ und „Preise“ ersetzt; gebuchte externe Anzeigen werden nicht umgeleitet oder ersetzt. Übrige Hero-Bilder, Kategorie- und Beitragsdesign, Anzeigenplätze, HD006 Bildzentrale und HD007 bleiben unverändert.

**Technische Freigabe:** Quelle ist das SHA-geprüfte Original-Vollplugin 1.50.806, die 1288 unveränderten Dateien sind byteidentisch, nur zwei vorhandene PHP-Dateien + zwei neue freigegebene Bilddateien; ZIP komplett, 13/13 PHP-Lint, 78/78 Browserprüfungen auf 1440, 960, 768, 640, 390, 360px PASS. GitHub Action 42506140904; gebautes Vollplugin und Browser-/Buildtests im isolierten HD003-Büro dokumentiert. **WordPress-Live-Sichtprüfung noch offen.**

**Keine weiteren Änderungen an 1.50.806 durchführen; für neue Arbeiten 1.50.807 als Arbeitsgrundlage und die nachfolgende Historie beachten.**

---

## Historischer Stand 1.50.806 (nicht mehr aktuelle Installationsdatei)

# HD003 – Hobbydepot Design – gültige Current-Version

**Version 1.50.806 · 08.11.2026**

- Vollständiges WordPress-Plugin: `HOBBY_DEPOT_DESIGN_HD003_1.50.806.zip`, **65.705.901 Bytes**, SHA-256 `665a71d705ae80891ca43d56aca851c006608fcfcb61185381e3f96033635358`, Git-Blob `e3496adbc4524da0c6375d198d9010e2cc30d9f4`. `CURRENT.zip` ist byteidentisch. Installierter WordPress-Pluginordner und Einstieg bleiben `affiliate-portal-template-kit/pferde-template-kit.php`; die getrennte **HD006 Bildzentrale** wird ausdrücklich nicht umbenannt oder verändert.
- **Ursache des sichtbaren Fehlers:** Das bestehende Artikel-Hero übernimmt ein Gutenberg-Foto, aber die bisherige ausgegebene Dubletten-Vermeidung richtete sich an ein fremdes Theme-Element `.entry-content`, während Hobbydepot ListingHive `.post__text` verwendet. Daher wurde dasselbe JPG nochmals im Artikel gezeigt. Dazu kam die alte, bildlose automatisch eingefügte HD009-Textbannerkachel `data-ppar-slot="post_inline_banner"` und die in 1.50.805 nachträglich eingeführte zweite Drachenfotografie in der rechten Kategorienkarte.
- **KISS-Ursachenfix 1.50.806:** Beim endgültigen Ausgeben eines normalen WordPress-Beitrags wird nur das tatsächlich im Hero gezeigte JPG aus dem Gutenberg-Fließtext entfernt (per Bild-URL-Abgleich; keine anderen Sachbilder werden gelöscht). Der automatisch eingefügte generische `post_inline_banner` verschwindet ebenfalls aus Artikeln, nicht jedoch aus Kategorie-, Register- oder Startseiten. Eine nachgeladene Post-Inline-Anzeige wird als Sicherung ausgeblendet. Die rechte Hab-inspirierte Spalte zeigt vorhandene echte Kategorie-/Beitragslinks **ohne weiteres Foto**; das falsche, auf Sportdrachen fest verdrahtete Foto wurde entfernt.
- Entfernt aus dem selben bestehenden HD003-PHP auch den alten erfolglosen `wp_footer`-Doppelbild-JavaScript und die auf ein falsches Theme zielenden doppelten CSS-Regeln sowie die jetzt überflüssigen Sidebar-Foto-Stile. Kein neues Plugin, kein zweiter Artikeleinstieg, kein neuer WordPress-Datenbanktisch.
- **Wie Hab & Bewahr:** Nur tatsächliche relevante Inhalte/Verweise in der rechten Spalte; keine bildlosen Amazon-Suchbanner oder Produkt-Dummys im Lesetext. Echte Amazon-Produktkarten bleiben bei HD009/DataForSEO, bis eine freigegebene Quelle und sinnvoller Slot verfügbar sind.
- **Unverändert:** Bereits abgestimmte Leseschrift und der Hab-inspirierte Zweispalten-Modellentwurf aus 1.50.804/1.50.805 bleibt zunächst auf den bestehenden Zweileiner-/Vierleiner-Design-Testartikel begrenzt. Diese Artikeleinteilung wird nicht ohne Sicht-PASS auf alle übrigen Beiträge ausgeweitet. Original-Hero, Claim, „Auf einen Blick“, Textlisten, echte zusätzliche Sachbilder, andere Artikeltexte, Bilder in Archiv-/Kategoriebannern, Homepage, Hobbyregister, HD009 0.1.28 und HD006 Bildzentrale bleiben erhalten.
- **Harte Tests:** Exaktes Ausgangs-ZIP 1.50.805 anhand SHA bestätigt; vollständiges ZIP **1.290/1.290 CRC PASS**, alle **13 PHP-Dateien Syntax PASS**. Der echte neue PHP-Filter wurde ausgeführt: identische Bildkopie entfernt, andere Bilder erhalten, generischer Textbanner weg, unverwandte Banner-/Kategorie-URLs unangetastet, rechte Spalte ohne Foto. Browser-Simulation mit echtem Live-Testartikel bei **1440/960/768/390/360 Pixel PASS**, ein Hero, kein zweites Drachenbild, kein text-only Amazon-Banner und keine überlaufenden Spalten. GitHub Action **42489458324**.
- **Noch offen:** Installation im produktiven WordPress und Live-Sichtabnahme. Die Browserprüfung verwendet die tatsächliche vorhandene Live-HTML-Seite und simuliert die neuen Änderungen; sie ersetzt **keinen** Livebeweis einer Installation. Andere Kategorieseiten mit fehlenden Herofotos gehören fachlich zur getrennten Bildzentrale/Seitendesign-Frage, nicht zum Beitragsdoppelbild.
