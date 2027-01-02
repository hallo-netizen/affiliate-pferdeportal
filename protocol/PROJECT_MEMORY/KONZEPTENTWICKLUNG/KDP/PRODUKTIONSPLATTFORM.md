# KDP-Produktionsplattform – ein Baukasten für viele Nischen
Stand 02.01.2027 | Entwurf zur Umsetzung, keine veröffentlichungsreifen Bücher behauptet.

## Zielvertrag
Geprüft: bestehendes zentrales [KDP-Büro](START_HERE.md) mit 39 Buchideen und genau drei Grundkonzepten sowie Nutzerauftrag vom 02.01.2027. Nicht möglichst viele nahezu identische Bücher produzieren, sondern maximalen wirtschaftlichen Nutzen durch Wiederverwendung einer gemeinsamen Produktionsbasis und echte Nischenanpassung. Die bisherigen Plane-/Trainspotting-Bücher nicht erneut herstellen. Marktprüfung vor Produktion. Keine Änderung der Portal-Werkzeuge/K0/K-Multi/MINI; keine Veröffentlichung oder kostenpflichtige Recherche ohne Freigabe.

## Ein einziger Generator mit drei Layoutprofilen
| Profil | Verwendungszweck | Eintragstruktur | Variantenbeispiele |
|---|---|---|---|
| A Logbuch | Ereignisse / Beobachtungen | eine Eintragseite je Vorgang | Hufpflege, Schiffspotting, Astronomie, Wartung |
| B Inventar/Sammlung | Gegenstände erfassen | eine Seite je Gegenstand, optional Doppelseite | Modellbahn, Schmuck, Werkzeuge, Pferdeausrüstung |
| C Projekt/Versuch | Abläufe und Ergebnisse | eine Doppelseite je Projekt/Versuch | Töpfern, Airbrush, 3D-Druck, Bodenarbeit |

Keine drei Generatoren, kein separater Buchbau pro Nische. Der gemeinsame Kern rendert aus einer kleinen Buchprofildatei: Seitenformat, typografisches Raster, Abstände und Bindungsrand, Seitenzählung, Eintragfelder, Linien/Tabelle/Notiz/Skizzen-/Fotofläche, PDF-Ausgabe, Umschlagmaße und Metadatenblatt. Die drei Profile unterscheiden nur die Anordnung der benötigten Eintragmodule.

### Variablen je Buch
- portal_id, layout_id, niche_id, Zielgruppe, Titel, Untertitel, idioma/lang, Nutzungssituation.
- Eintragsseite: Feldname, Datentyp (Kurztext, Zeile, Zahl, Datum, Ankreuzen, Tabelle, freie Schreib-/Skizzenfläche), Größe/Zeilenzahl und Gruppierung.
- Seitenanzahl, Einzelseiten-/Doppelseitenlayout; Papier, Format und Innenbeschnitt als explizite Einstellungen; Standard bevorzugen.
- Cover: portaltypische Farb- und Schriftwelt, individuelles Motiv, eindeutiger Nutzwert, Autor/Imprint (verifiziert), Rückseitentext; Rücken und Beschnitt automatisch aus KDP-Spezifikation und tatsächlichem Seitenumfang ableiten.
- Metadaten: Titel/Untertitel exakt zum Cover, Beschreibung, passende Kategorien und Suchbegriffe, Sprache, Zielmarkt, Listenpreis, KI-Angaben; keine unbestätigten ISBNs oder ASINs.

Ein neues Portal ergänzt nur sein Markenprofil und relevante Nischenprofile. Eine neue Nische nutzt dieselbe Rendertechnik. Kein mehrfaches Kopieren oder lokale Sondergeneratoren.

## Erste Standardkonfiguration
Undatiertes Taschenbuch 6 × 9 Zoll (15,24 × 22,86 cm), 104 Seiten, Schwarzweiß auf weißem Papier, kein Innenbeschnitt; 4 Seiten für Titelei/optionale kurze Benutzungshinweise, 100 Eintragseiten bzw. 50 doppelseitige Einträge. Keine unnötigen Einführungstexte. Das ist ein getesteter Rechenentwurf, kein Druck-PASS. Bei zu kleiner Schreibfläche Format oder Feldlayout gezielt anpassen. Beispielsweise:
- A Hufpflege: Datum, Pferd, Huf/Beschlag, Termin, Beobachtung, vereinbarte Maßnahmen, Folgetermin.
- B Wertgegenstände: Gegenstand, Kennzeichnung, Merkmale, Kauf, Zustand, Beleg-/Fotoreferenz, Notiz; keine sensiblen Zugangsdaten erfassen.
- C Glasurtest: Ton, Glasur, Schicht, Brennparameter, Probe, Ergebnis, Änderung, Skizzenfläche.
Felder sind echte Nischenanpassung, nicht bloß Titel- oder Coverwechsel.

## Produktionsweg mit einem Entscheidungsort pro Aufgabe
1. Nischenentscheidung: tatsächliche Amazon.de-Nachfrage-/Konkurrenzsignale, Preise, vergleichbare Innenlayouts falls sichtbar, Kundenmehrwert und Portalanschluss festhalten. Keine Absatzprognose ohne belastbare Daten. Kandidat einmal zur Entwicklung auswählen.
2. Buchprofil festlegen (Nischenfelder, Seitenstruktur, Maße, Gestaltung, Preis). Kleines Muster erzeugen und prüfen, ob der Nutzer tatsächlich sinnvoll schreiben/dokumentieren kann. 
3. Ein Generator rendert getrennt druckfertiges Innen-PDF und vollständiges Cover-PDF (Rückseite, Rücken, Vorderseite, Beschnitt). Dazu Metadatenblatt, Produktbeschreibung, Kategorien/Suchbegriffe, Preiskalkulation, 2–3 Innenansichten für spätere A+-Produktdarstellung und technische Prüfnachweise. Covermaße für tatsächliche Seitenzahl und Druckoption aus aktueller KDP-Vorlage berechnen. Schrift-/Bildrechte, Font-Einbettung, Seitenanzahl, Ränder/Bindungsrand, Bildqualität und Beschnitt beachten.
4. Eine Produktions-/Druckfreigabe anhand des realen PDF und KDP Print Previewer, kein erneutes Marktprüfungsverfahren. Je Grundlayout zunächst einmal exemplarisch die Druckqualität und Schreibfläche verifizieren; spätere Varianten technisch kontrollieren. Probedruck nur nach Freigabe.
5. Marcs finaler Schritt: komplettes Paket bei KDP eingeben/hochladen; Veröffentlichung und eventuelle Ausgaben freigabepflichtig. Vor endgültigem Upload KI-generierte Texte/Bilder gemäß KDP deklarieren; bei Low Content auch entsprechende Klassifizierung setzen. Ohne eigene ISBN ist die kostenlose KDP-ISBN nicht verfügbar; ohne ISBN kann A+ die fehlende normale Leseprobe ergänzen. Tatsächlicher Upload/Print-Preview erst belegt, wenn durchgeführt.

## Rechenbasis (keine Absatzprognose)
KDP-Tabelle am 02.01.2027: 104 Seiten Schwarzweiß, normales Format, Amazon.de, Druckkosten 2,05 EUR. Rechenbeispiele anhand der Listenpreiseingabe, nicht notwendigerweise angezeigter Endkundenpreis (steuerbedingt):
| Listenpreis | Satz | Tantieme/Exemplar vor Steuer/sonstigen Kosten |
|---:|---:|---:|
| 8,99 EUR | 50 % | ca. 2,45 EUR |
| 9,99 EUR | 60 % | ca. 3,94 EUR |
| 12,99 EUR | 60 % | ca. 5,74 EUR |
Bei 3,94 EUR Tantieme decken 26 Verkäufe beispielhaft 100 EUR Entwicklungskosten. Preis erst nach Konkurrenz- und Nutzwertvergleich festlegen. Gewinn = Erlös minus tatsächlicher Druck-, Produktions- und Vertriebsaufwand, nicht Anzahl der Titel. Beim ersten Buch tatsächlichen Zeitaufwand für jede Etappe erfassen, beim zweiten Profil der gleichen Familie die Einsparung messen; keine erfundene Einsparquote.

## Konkrete nächste Schritte
- Die drei bereits registrierten Kandidaten Hufpflege, Glasurtest, Wertgegenstandsverzeichnis direkt auf Amazon.de auf Konkurrenz und wirtschaftliche Plausibilität überprüfen; bei Bedarf nächstes geeignetes Buch desselben Layoutprofils. Schiffspotting als zusätzliche kostengünstige A-Prototyp-Hypothese prüfen, weil vorhandene Bücher und Layout-Erfahrung referenzierbar sind; nicht ohne Marktevidenz als Gewinner darstellen.
- Einen funktionsfähigen Generator mit drei Profilen bauen, zunächst ein privates Muster je Layout als Nachweis (Innen-PDF/Cover/Metadaten). Keine große Titelserie vor bestätigtem Muster. Nach erfolgreicher Vorlage Nischen in kleinen, tatsächlich differenzierten Gruppen ausrollen.
- Parallel die beiden existierenden Spotting-Bücher vermarkten, nicht duplizieren; Hobbydepot und Pinterest als Teil des gemeinsamen [Marketing-Konzepts](../MARKETING/PINTEREST_UMSETZUNG.md) nutzen.
- Büro bleibt zentral. Unkritische Spezifikationen und öffentliche Quellen im bestehenden GitHub-Büro; vertrauliche Buchdateien, Manuskripte, unveröffentlichte Cover und persönliche Kennzahlen geschützt außerhalb öffentlichen GitHubs.

## Offizielle KDP-Quellen
- https://kdp.amazon.com/de_DE/help/topic/GGE5T76TWKA85DJM (Low Content)
- https://kdp.amazon.com/de_DE/help/topic/G201834340 (Druckkosten)
- https://kdp.amazon.com/de_DE/help/topic/G201834330 (Tantiemen)
- https://kdp.amazon.com/de_DE/help/topic/G201834190 (Dateiformat)
- https://kdp.amazon.com/de_DE/help/topic/G201857950 (Druckanforderungen)
- https://kdp.amazon.com/de_DE/help/topic/G200672390 (Inhaltsrichtlinien)
