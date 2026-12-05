# HD003 1.50.834 – Nutzer-Liveabnahme PASS – 05.12.2026

Nutzer bestätigt „pass. protokolliere und speicher das plugin im büro ab“. Abnahme der Beitragsseiten-Reihenfolge: Passende Produkte, Amazon, Anzeigenmarkt, weiterführende Beiträge. Die bestehende mobile Einbettung der Affiliate-Elemente im Artikel bleibt erhalten. Das feste Original-Hero-Bild des Anzeigenmarktes und seine bisherigen Zielregeln bleiben unverändert. Bestandsartikel werden beim Seitenaufruf berücksichtigt. Anzeigenmarktsuche aus 1.50.832 bleibt erhalten. Keine Artikel-, HD009- oder K-Multi-Änderung.

Fehlerhistorie: separater Artikelverweis aus 1.50.830 war in 1.50.832 nicht enthalten; Wiederherstellung mit Original-Hero in 1.50.833 (GitHub-Lauf 47543033451 SUCCESS, 73 Funktionsprüfungen, Suchfunktion und sieben Browserprüfungen). 1.50.834 verschiebt ausschließlich den bestehenden Amazon-Ausgabeblock vor den Anzeigenmarkt. Erster Bau 47543595662 scheiterte am veralteten Patch-Anker; korrigiert auf die tatsächliche Amazon-Ausgabefunktion. Erfolgreicher Lauf 47543647573: sieben gezielte Funktionsprüfungen, sechs Browserprüfungen einschließlich Größenwechsel, vollständiges ZIP mit 1293 Einträgen. Nur Beitragsrenderer und Versionsdatei geändert. Nutzer-Liveabnahme PASS; keine eigenständige Liveprüfung durch ChatGPT.

Original-ZIP SHA-256 b03ba1840028ceecda76654cd701f6ac2a8d98e94cff3b3903e8d3543d8dd566, 65779343 Bytes.
Download: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-hd003-1.50.834-sidebar-order-20261205/HOBBY_DEPOT_DESIGN_HD003_1.50.834.zip
Prüfnachweis: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47543647573

Archivierungsauftrag: vollständige unveränderte ZIP als CURRENT.zip, LAST_LIVE_ACCEPTED.zip und versionierte ZIP im bestehenden Pluginbüro speichern; bisherige Stände sichern. Nur Identitätsprüfung beim Archivieren, keine erneute Funktionsprüfung. Hauptbranch und andere Pluginbüros unverändert.

Archivierung ausgeführt: alle drei ZIP-Kopien identisch; Vorstände gesichert.

---

# Historische Stände (nicht CURRENT)

# HD003 – 1.50.832 – Nutzer-Liveabnahme PASS – 05.12.2026

Nutzer bestätigt nach dem Live-Test ausdrücklich „pass. protokolliere und speicher das plugin im büro ab“. Freigabe ausschließlich für die Anzeigenmarktsuche, keine eigenständige Liveprüfung durch ChatGPT. Vollständiges Original 1.50.832 unverändert als CURRENT.zip, LAST_LIVE_ACCEPTED.zip und versionierte ZIP archiviert. SHA-256 7610550a5e14144864977b5303a416e6f434b6bd053ed458365cc2a801a7787b; 65777429 Bytes. Vorstände gesichert.

Fehlerhistorie: 1.50.828 ohne AJAX-Anschluss am Marktsuchfeld. 1.50.831 übernimmt die echte Hab-und-Bewahr-Sofortsuche, Nutzer fast PASS; fehlende Kategorien. 1.50.832 ergänzt ausschließlich echte Anzeigenmarktkategorien und Unterkategorien, auch leere, neben öffentlichen veröffentlichten Anzeigen. Beide Treffergruppen getrennt, dieselbe Kategorieabfrage für AJAX und Suchknopf. Innerhalb einer Kategorie nur deren Zweig. Keine Artikel, Seiten, Magazin, Glossar, Hobbyregister, Produkte oder sonstigen fremden Inhalte. Globale Suche, Design und HD009 unverändert. Kein neuer Plugin-Umbau. Separater Artikelverweis-Kandidat 1.50.830 nicht enthalten.

Nachweise: Originalvergleich https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47512538208 ; 1.50.831 https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47512834526 ; 1.50.832 https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/47513241032 (6 gezielte PHP-Funktionsprüfungen, Browser-AJAX mit echten PHP-Testantworten, 2 geänderte PHP-Dateien syntaxgeprüft, vollständiges ZIP 1293 Einträge). Nutzer-Liveabnahme PASS. Keine erneute Funktionsprüfung; ausschließlich Identität der freigegebenen ZIP beim Archivieren geprüft.

Download: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-hd003-1.50.832-market-categories-20261205/HOBBY_DEPOT_DESIGN_HD003_1.50.832.zip

Auftrag Anzeigenmarktsuche abgeschlossen. Keine offenen Arbeiten in diesem Umfang. Hauptbranch und andere Pluginbüros unverändert.

---

# Historische Stände (nicht CURRENT)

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
# Live-Korrektur 02.12.2026 – 1.50.825 NICHT freigegeben

Nutzer meldet, dass die WordPress-Vorheriger/Nächster-Beitrag-Links weiterhin erscheinen. Der vorangegangene Browsertest hatte die Navigation nur innerhalb von #content nachgebildet; der produktive Ausgabeweg wurde nicht erfasst. 1.50.825 ist als technisch gebauter, aber live durchgefallener Stand gekennzeichnet. LAST_LIVE_ACCEPTED.zip 1.50.824 bleibt letzter bestätigter Stand. Die Affiliate-Zentrale 0.1.45 bleibt unverändert und freigegeben. Kein neuer Stand wird als live abgenommen bezeichnet, bevor eine tatsächliche Sichtabnahme vorliegt.

---

# HD003 – aktueller Designstand 1.50.825 – 02.12.2026

Nutzerentscheidung: WordPress-Vorheriger/Nächster-Beitrag ist neben thematisch weiterführenden Beiträgen redundant. Nur auf Einzelbeiträgen ausgeblendet. Breadcrumbs, redaktionelle Links, verwandte Beiträge, Archiv-Paginierung und Affiliate-Platzierungen unverändert. Kein Eingriff in Inhalte, SEO-Metadaten oder Datenbank.

Aktueller technisch geprüfter Installationsstand: CURRENT.zip (1.50.825), SHA-256 a961a11f2d474eae2466301caecb1acd93466f36ecb2f3eb670f19b0de731a29. Vollständiges Plugin. Live-Sichtabnahme der Navigationsänderung noch offen.

Letzter live bestätigter Anzeige-Stand: LAST_LIVE_ACCEPTED.zip (1.50.824), gemeinsam mit Affiliate 0.1.45; Nutzer: Anzeige pass, 02.12.2026.

Prüfbeleg: https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/46861633040 (bestehende Funktionstests plus fünf Browserbreiten, Standard-Navigation in Test-HTML; produktive Theme-Ausgabe noch nicht verifiziert).

Download: https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-hd003-1.50.825-no-adjacent-navigation-20261202/HOBBY_DEPOT_DESIGN_HD003_1.50.825.zip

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

# HD003 Pluginbüro – CURRENT 1.50.810 (09.11.2026)

**Aktuelle geprüfte Vollversion:** `CURRENT.zip` = `HOBBY_DEPOT_DESIGN_HD003_1.50.810.zip`, jeweils 65.763.742 Byte, SHA-256 `d63c2c7413f1f3d8ac635abffd3ec7ea69ea0fddff5b4fc6dd4e676ac9c7b1c6`.

**Neuer Fix:** nur mobile Hobbyfinder-Weiter-Navigation (bis 720 px). Nach jeder Antwort landet die Sichtposition auf der nächsten Frage mit Auswahlmöglichkeiten; nach der achten Frage auf der Ergebnisliste. Desktop unverändert. 1.50.809 mobile Kategorieintro-Schrift 14px bleibt erhalten; HD007 Hobbyregister Core und andere Plugins unverändert.

**Prüfung:** ZIP 1291/1291, PHP 13/13, Test aller 8 Schritte auf 360/390/700 px plus Desktop-Gegenprobe 1024 px PASS. [Testlauf](https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/42592986004), [Download](https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-depot-hd003-1.50.810-mobile-weiter-scroll/HOBBY_DEPOT_DESIGN_HD003_1.50.810_MOBILE_WEITER_SCROLL.zip). Liveinstallation offen. Original 1.50.809 im Archiv.

---

# HD003 Pluginbüro – Stand 09.11.2026

**CURRENT: 1.50.809** – vollständiger getesteter Installer und `CURRENT.zip` byteidentisch (65.763.496 Bytes, SHA-256 `3814889dd2178d1af3674a119284cab8d7317c7a70679ed835fb616fe0bbe79b`).

Änderung nur im mobilen Kategorietext: sichtbarer und ausgeklappter Teil exakt 14 px (bis 760 px), Sonderregeln einbezogen. Hobbyfinder-Code/Fotos und Banner aus 1.50.808 unverändert. Browser-Mobiltest mit gültigem Testbild PASS; Live-Hobbyfinder unter bekannten Adressen aktuell 404 und daher nicht live geprüft. Vollversion im [GitHub Release](https://github.com/hallo-netizen/affiliate-pferdeportal/releases/tag/hobby-depot-hd003-1.50.809-mobile-14px), Prüfworkflow [42586622583](https://github.com/hallo-netizen/affiliate-pferdeportal/actions/runs/42586622583). Live-Installation noch offen. 1.50.808 archiviert.

---

# HD003 DESIGN-PLUGIN – PLUGINBÜRO / CURRENT

**Stand 08.11.2026: 1.50.808 ist der aktuell archivierte Installationskandidat.**  
**Büro-Voll-ZIP und `CURRENT.zip` sind auf diesem GitHub-Branch identisch**, beide verweisen auf Blob `3403ec7ad32a2fcec5a5bff0f21186d86d0d1909` (65.763.366 Byte, SHA256 `cbf03e54dd7bf4ae44ea6beac66f1ee53d188732d6da4b6c1c92df1b9b5b8f15`).

**Änderung gegenüber 1.50.806:** Nur der Hobbyfinder erhält das freigegebene Lupen-Hero und den Untertitel **„Das passende Hobby für dich.“**. Nach Ablehnung der zu flachen 1.50.807-Werbung gilt wieder das **unveränderte Originalwerbebanner aus 1.50.806**, inklusive Bildgröße, beider Buttons und Klickbereiche. Andere Seiten, Beiträge und Plugins unverändert.

**Nachweise:** [Design-Pluginakte CURRENT](../../PLUGIN_AKTEN/HD-003-DESIGN-TEMPLATE-KIT/CURRENT.md), [EVIDENCE_1.50.808](../../PLUGIN_AKTEN/HD-003-DESIGN-TEMPLATE-KIT/EVIDENCE_1.50.808.md), GitHub Actions `42506740141`: 13/13 PHP-Syntax, 1291/1291 ZIP-CRC, 1288 unveränderte Originaldateien, Werbe- und Linkregressionen PASS. **Livetest 1.50.808 noch nicht belegt.**

**GitHub-Änderung:** [PR #724](https://github.com/hallo-netizen/affiliate-pferdeportal/pull/724) → Projekt-Campus-Hauptbranch; noch nicht als übernommen behaupten.

**Original-Vollversion im Release:** https://github.com/hallo-netizen/affiliate-pferdeportal/releases/download/hobby-depot-hd003-1.50.808-original-banner/HOBBY_DEPOT_DESIGN_HD003_1.50.808_HOBBYFINDER_BANNER_ORIGINAL.zip

---

## Historische Manifest-Angaben – 1.50.806 (nicht mehr Current)

# HD003 – Hobbydepot Design – gültige Current-Version

**Sichtabnahme des Nutzers, 08.11.2026:** HD003 **1.50.806** für das Hobbydepot-Beitragsdesign **„erst einmal okay, bis auf Kleinigkeiten“**. Dies ist eine **vorläufige Freigabe des erreichten Testartikel-Designs**, keine Detail-Vollabnahme und insbesondere **keine Freigabe einer produktiven Amazon-Artikelbox**. Gesicherter aktueller Vollinstaller `HOBBY_DEPOT_DESIGN_HD003_1.50.806.zip` plus byteidentisches `CURRENT.zip` (Git-Blob `e3496adbc4524da0c6375d198d9010e2cc30d9f4`, SHA-256 `665a71d705ae80891ca43d56aca851c006608fcfcb61185381e3f96033635358`). Nichts am Plugin geändert, **keine Versionsänderung**. Ein Hero, kein wiederholtes Hero-Foto, kein bildloser Amazon-Suchbanner im Artikel, keine zweite Bildkachel rechts. Hab-&-Bewahr-inspirierter Lesestil bleibt zunächst **nur auf dem markierten Testartikel**; Detailkleinigkeiten bleiben offen, aber keine neue Designrunde ohne Anlass. **Nächster Arbeitsbereich ist die echte Amazon-Produktbox auf Artikelebene in der HD009 Affiliate-Zentrale**, einschließlich DataForSEO-Recherche, Freigabe, korrekter Zuordnung und erlaubtem Produktbild. HD003, HD006 (Bildzentrale), HD007 und die bestehende HD009 0.1.28 bleiben durch diese Dokumentation unangetastet.



**Version 1.50.806 · 08.11.2026**

- Vollständiges WordPress-Plugin: `HOBBY_DEPOT_DESIGN_HD003_1.50.806.zip`, **65.705.901 Bytes**, SHA-256 `665a71d705ae80891ca43d56aca851c006608fcfcb61185381e3f96033635358`, Git-Blob `e3496adbc4524da0c6375d198d9010e2cc30d9f4`. `CURRENT.zip` ist byteidentisch. Installierter WordPress-Pluginordner und Einstieg bleiben `affiliate-portal-template-kit/pferde-template-kit.php`; die getrennte **HD006 Bildzentrale** wird ausdrücklich nicht umbenannt oder verändert.
- **Ursache des sichtbaren Fehlers:** Das bestehende Artikel-Hero übernimmt ein Gutenberg-Foto, aber die bisherige ausgegebene Dubletten-Vermeidung richtete sich an ein fremdes Theme-Element `.entry-content`, während Hobbydepot ListingHive `.post__text` verwendet. Daher wurde dasselbe JPG nochmals im Artikel gezeigt. Dazu kam die alte, bildlose automatisch eingefügte HD009-Textbannerkachel `data-ppar-slot="post_inline_banner"` und die in 1.50.805 nachträglich eingeführte zweite Drachenfotografie in der rechten Kategorienkarte.
- **KISS-Ursachenfix 1.50.806:** Beim endgültigen Ausgeben eines normalen WordPress-Beitrags wird nur das tatsächlich im Hero gezeigte JPG aus dem Gutenberg-Fließtext entfernt (per Bild-URL-Abgleich; keine anderen Sachbilder werden gelöscht). Der automatisch eingefügte generische `post_inline_banner` verschwindet ebenfalls aus Artikeln, nicht jedoch aus Kategorie-, Register- oder Startseiten. Eine nachgeladene Post-Inline-Anzeige wird als Sicherung ausgeblendet. Die rechte Hab-inspirierte Spalte zeigt vorhandene echte Kategorie-/Beitragslinks **ohne weiteres Foto**; das falsche, auf Sportdrachen fest verdrahtete Foto wurde entfernt.
- Entfernt aus dem selben bestehenden HD003-PHP auch den alten erfolglosen `wp_footer`-Doppelbild-JavaScript und die auf ein falsches Theme zielenden doppelten CSS-Regeln sowie die jetzt überflüssigen Sidebar-Foto-Stile. Kein neues Plugin, kein zweiter Artikeleinstieg, kein neuer WordPress-Datenbanktisch.
- **Wie Hab & Bewahr:** Nur tatsächliche relevante Inhalte/Verweise in der rechten Spalte; keine bildlosen Amazon-Suchbanner oder Produkt-Dummys im Lesetext. Echte Amazon-Produktkarten bleiben bei HD009/DataForSEO, bis eine freigegebene Quelle und sinnvoller Slot verfügbar sind.
- **Unverändert:** Bereits abgestimmte Leseschrift und der Hab-inspirierte Zweispalten-Modellentwurf aus 1.50.804/1.50.805 bleibt zunächst auf den bestehenden Zweileiner-/Vierleiner-Design-Testartikel begrenzt. Diese Artikeleinteilung wird nicht ohne Sicht-PASS auf alle übrigen Beiträge ausgeweitet. Original-Hero, Claim, „Auf einen Blick“, Textlisten, echte zusätzliche Sachbilder, andere Artikeltexte, Bilder in Archiv-/Kategoriebannern, Homepage, Hobbyregister, HD009 0.1.28 und HD006 Bildzentrale bleiben erhalten.
- **Harte Tests:** Exaktes Ausgangs-ZIP 1.50.805 anhand SHA bestätigt; vollständiges ZIP **1.290/1.290 CRC PASS**, alle **13 PHP-Dateien Syntax PASS**. Der echte neue PHP-Filter wurde ausgeführt: identische Bildkopie entfernt, andere Bilder erhalten, generischer Textbanner weg, unverwandte Banner-/Kategorie-URLs unangetastet, rechte Spalte ohne Foto. Browser-Simulation mit echtem Live-Testartikel bei **1440/960/768/390/360 Pixel PASS**, ein Hero, kein zweites Drachenbild, kein text-only Amazon-Banner und keine überlaufenden Spalten. GitHub Action **42489458324**.
- **Noch offen:** Installation im produktiven WordPress und Live-Sichtabnahme. Die Browserprüfung verwendet die tatsächliche vorhandene Live-HTML-Seite und simuliert die neuen Änderungen; sie ersetzt **keinen** Livebeweis einer Installation. Andere Kategorieseiten mit fehlenden Herofotos gehören fachlich zur getrennten Bildzentrale/Seitendesign-Frage, nicht zum Beitragsdoppelbild.
