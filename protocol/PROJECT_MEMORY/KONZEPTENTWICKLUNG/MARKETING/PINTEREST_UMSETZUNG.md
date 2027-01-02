# Pinterest – gemeinsamer konkreter Umsetzungsplan
Stand 02.01.2027 | Konzept für die nächste Umsetzung, noch keine Live-Freigabe.

## Verbindliche Grundlage
Die bereits angelegten drei Pinterest-Fachbüros mit Konzept UND Redaktion wurden am 02.01. einzeln gelesen; sie bleiben die fachlichen Quellen:
- [Pferdeatelier](https://github.com/hallo-netizen/affiliate-pferdeportal/tree/hobbyroom/project-memory-campus-v1-20260905/protocol/PROJECT_MEMORY/PROJEKTE/PFERDE_ATELIER/PINTEREST)
- [Hobbydepot](https://github.com/hallo-netizen/affiliate-pferdeportal/tree/hobbyroom/project-memory-campus-v1-20260905/protocol/PROJECT_MEMORY/PROJEKTE/HOBBYRAUSCH/PINTEREST)
- [Hab und Bewahr](https://github.com/hallo-netizen/affiliate-pferdeportal/tree/hobbyroom/project-memory-campus-v1-20260905/protocol/PROJECT_MEMORY/PROJEKTE/EIGENTUMSSCHUTZ/PINTEREST)

Bisheriger Projektstand laut [Original-Pinterest-Chat](https://chatgpt.com/c/6ad88d66-8810-83ed-ae42-60b33e52e4aa): ein Unternehmenskonto angelegt, API-Antrag zuletzt ausstehend; der damalige Datenexport-Plugin-Testkandidat v0.1.0 wurde mit 16 lokalen Tests beschrieben. Heutiger Freigabe-/Installationsstatus und Original-ZIP sind nicht belegt (in der GitHub- und Bibliothekssuche kein eindeutiger Fund). Nicht neu bauen, bevor dieser Stand geklärt ist. Der gemeinsame Plan ersetzt keine bestehenden Fachkonzepte, keine Portal-Current, keine Original-Workflows. Nur dieser gemeinsame Umsetzungsplan wird fortgeschrieben. Auf direkte Änderungen der bestehenden Campus-Fachbüros wird verzichtet, weil der Campus-Branch bei jedem Push einen bestehenden GitHub-Action-Lauf auslöst.

## Zielbild und Architektur
EINE zentrale Arbeitsweise zur Erstellung, Planung und Messung; pro Portal ein eigenes Markenprofil, eigene Domain, eigene thematische Pinnwände, eigene Bildwelt und eigene Ergebnisse. Bestehendes Pinterest-Unternehmenskonto zuerst auf tatsächliche Marken-Zuordnung prüfen. Je Portal ein echtes Unternehmenskonto, zentral über Pinterest Business Manager/Unternehmenshierarchie verwalten. Keine dreifache Software; zukünftig ein weiteres Portal durch Ergänzung eines Profils anbinden, nicht durch Neubau. Keine geheimen Tokens oder Kundendaten in GitHub.

| Portal | Redaktioneller roter Faden | Pinnwände zum Start (Vorschläge) | Wirtschaftlicher Anschluss |
|---|---|---|---|
| Pferdeatelier | Besser durch den Pferdealltag | Stall & Weide; Pferdepflege & Ausrüstung; Training & unterwegs | Ausrüstung, Pflege, Zubehör und kaufnahe Vergleiche |
| Hobbydepot | Entdecke dein nächstes Hobby | Spotting & Sammeln; kreative Hobbys; Werkstatt & Modellbau | Eigene Spotting-Bücher, Zubehör, Startersets |
| Hab und Bewahr | Schütze, was dir wichtig ist | Zuhause schützen; Feuchtigkeit & Technik; Reise & Camping | passende Schutzprodukte und sachliche Kaufberatung |

Portalprofil enthält lediglich: Portal-ID, verifizierte Domain, Business-Profil-ID, freigegebene Pinnwände, Logo/Farbwelt, Bildstil, Sprache, Themenquelle und aktuelle Zielseiten. Für ein neues Portal kommen dieselben wenigen Felder hinzu. Farbwellen aus freigegebenem Portaldesign übernehmen, nicht neu erfinden.

## Wiederverwendbare Pin-Maschine (Konzept, keine zweite Textmaschine)
1. Themenauswahl: aus vorhandenen veröffentlichten Artikeln und Kategorien; zuerst Themen mit wahrscheinlicher Kaufabsicht, saisonaler Relevanz oder hohem Leserinteresse. Pinterest Trends Deutschland und sichtbare Konkurrenz recherchieren; tatsächliche Erfolgsdaten nicht erfinden.
2. Pin-Winkel bestimmen: einen praktischen Tipp, eine Checkliste, Kaufentscheidung, Aha-Erkenntnis oder ein Ergebnis. Der Pin bietet bereits echten Nutzen; Zielseite erfüllt das versprochene Weiterführende. Ein Thema kann später mit anderer sinnvoller Perspektive erneut behandelt werden, aber kein serienmäßiger Austausch nur von Schlagworten.
3. Ein eigenständiges, hochwertiges 2:3-Hochformat (1000 × 1500 px als Vorlage) pro Pin, einzelnes Motiv, keine Collage, keine Veränderung der Website-Heros. Portal-Branding und lesbare kurze Botschaft. Bildrechte sowie zutreffende Darstellung klären; KI-Kennzeichnung nach Pinterest-Funktion und Richtlinien.
4. Ein Pin-Datensatz enthält portal_id, topic_id, board, konkreten Titel, Beschreibung, Alttext, Bilddatei, tatsächliche Ziel-URL, Werbekennzeichnung falls erforderlich, Veröffentlichungstermin, später Pin-ID und Ergebnis. Die vorhandene Affiliate-Zentrale bleibt alleinige Quelle für Affiliate-Angebote. Normalfall = Link zum eigenen passenden Ratgeber; direkte Affiliate-Links nur mit dokumentierter Partnerfreigabe. Eigene Bücher transparent als Eigenwerbung kennzeichnen.
5. Die Redaktion prüft vor der Übergabe einmal Thema, Bild, Text, Ziel-URL und Rechte. Keine Doppelentscheidungen oder neue K0/MINI-Prüfung. Bei Defekt erscheint der Pin nicht im freigabefähigen Stapel. Marc wählt jeden einzelnen Pin bewusst zur Veröffentlichung aus; ein gemeinsamer Wochenstapel reduziert Bedienaufwand, keine versteckte Vollautomatik. 
6. Veröffentlichung zunächst kostenlos mit offizieller nativer Planung (bis 30 Tage, maximal 10 geplante Pins zugleich laut Pinterest-Hilfe). Bei Trial-API-Zugang nur Sandbox, keine öffentlichen API-Pins. Erst nach dokumentierter Standard-Freigabe und expliziter Einzelfreigabe je Pin die offiziell erlaubte API zum Veröffentlichen verwenden. Kein Browser-Automatisierungstrick; keine unautorisierte Automation.
7. Ergebnis gemeinsam auswerten, aber je Portal getrennt: ausgehende Klicks, Rate, Portalbesuche (z.B. konsistent gekennzeichnete Ziel-URLs sofern zulässig), Affiliate-/KDP-Erträge soweit messbar. Kein Versprechen direkter Zuordnung bei fehlenden Daten. Wöchentlich relevante Weiterarbeit statt täglichem Maßnahmensalat. Linkzustände gebündelt aus Originalquellen prüfen, keine künstlichen Affiliate-Tracking-Aufrufe.

## Konkreter Aufbau in fünf Schritten
- **1. Kontostand klären:** bestehenden Business-Account zuordnen, API-Status unter https://developers.pinterest.com/apps/ prüfen (Pending / Trial / Standard). Keine Zugangsdaten senden. Je Portal ein Firmenprofil und Domain-Verifizierung, gemeinsame Business-Manager-Verwaltung. Vorhandenes nutzen; Kontoanlage/Änderungen erst nach Zustimmung.
- **2. Pilot vorbereiten:** je Portal drei konkrete Pin-Datensätze mit individuellen Bildentwürfen erstellen, tatsächlich erreichbare passende Zielseiten belegen. Pferdeatelier zuerst als technischer Pilot wie im Originalvertrag. Hobbydepot und Hab und Bewahr parallel redaktionell vorbereiten, ohne den technischen Start vor PA zu erzwingen. In vorhandenen Themen zuerst nach passender Zielseite suchen; keine Zielseite erfinden.
- **3. Ersten PA-Stapel nach Freigabe nativ veröffentlichen:** kleiner Einstieg mit drei ausgewählten Pins, über eine Woche verteilen; Profil/Domain, richtige Pinnwand, Ziel-Link und Statistik anhand des tatsächlichen Ergebnisses prüfen. Danach den ursprünglichen PA-Pilot mit 30–40 unterschiedlichen Pins über 6–8 Wochen weiterführen, ohne darauf zu warten, um nach erfolgreicher technischer Pilotfreigabe die zwei anderen Profile mit demselben Prozess anzubinden.
- **4. Freigegebenen Ablauf auf HD/HAB übertragen:** nur Portalprofil, Zielartikel, Texte und Bilder austauschen. HD startet besonders mit Spotting, sobald Buchdetailseiten eindeutig identifiziert sind; HAB mit tatsächlichen Schutzratgebern. Kleine reale Stichprobe pro Portal; keine massenhaften Wiederholungen.
- **5. Technik nur bei Bedarf ausbauen:** vorhandene Datenbrücke v0.1.0 bzw. verfügbare WordPress-Exporte und öffentliche Artikelübersicht prüfen. Für Pilot reicht notfalls ein kuratierter kleiner Satz bestehender Artikel. Erst nach belegtem Engpass zentralen Datenimport/Pin-Queue entwickeln; eine records-Datei/Register mit Status ENTWURF → FREIGEGEBEN → GEPLANT → VERÖFFENTLICHT, keine neuen WordPress-Tabellen, K0/K-Multi/MINI und Affiliate-Plugins unangetastet. Vor Veröffentlichung via API nachweislich falsches Portalprofil und fehlende Freigabe ablehnen; kein technischer PASS ohne realen Test. Zugang verschlüsselt, OAuth; bei Freigabeproblem auf native Planung zurückfallen.

## Erste Themen-Piloten
PA: Öffentliche Kategorie-URLs sind für diese Beispielwinkel gefunden:
- „Pferdepflege organisieren: Was gehört zum Putzzeug?“ – https://pferde-atelier.de/ausruestung/ausruestung-pflegezubehoer/
- „Stallalltag besser organisieren“ – https://pferde-atelier.de/stall/
- „Weideausstattung: Was bei Wasser und Zaun zählt“ – https://pferde-atelier.de/weide/
Diese sind Themenentwürfe, keine fertigen Pins; vor Produktion noch den konkreten Inhalt der Zielseite auf das genaue Nutzenversprechen abstimmen.
HD: Planespotting-Ausrüstung, Trainspotting-Beobachtungen dokumentieren, Airbrush-Einstieg. HAB: Schutz ohne Umbau, Leckage erkennen, Campingzubehör. Keine Zieladresse oder Buch-ASIN behaupten, bevor sie eindeutig nachgewiesen ist.

## Wirtschaftliches Lernsystem
Ein gemeinsamer wöchentlicher Überblick: je Portal die besten Pins nach ausgehenden Klicks und belegter wirtschaftlicher Wirkung, Schwächen und nächster kleiner Test. Nicht hohe Impressionen als Umsatz werten. Erfolgreiche Winkel mit eigenständigen Motiven und relevanten Artikeln ausbauen. Schwache Serien nach ausreichendem Datenzeitraum einstellen oder zielgerichtet verbessern. Keine bezahlte Werbung, solange der organische Test und die Ertragsmöglichkeiten nicht belegt sind.

## Offizielle Quellen (02.01.2027)
- https://help.pinterest.com/de/business/article/create-and-manage-accounts
- https://help.pinterest.com/de/business/article/claim-your-website
- https://help.pinterest.com/de/business/article/schedule-pins
- https://help.pinterest.com/de/business/article/pin-performance-and-distribution
- https://help.pinterest.com/de/business/article/pinterest-analytics
- https://developers.pinterest.com/docs/key-concepts/access-tiers/
- https://developers.pinterest.com/docs/work-with-organic-content-and-users/create-boards-and-pins/
- https://policy.pinterest.com/de/developer-guidelines
- https://policy.pinterest.com/de/commercial-and-branded-content-guidelines
