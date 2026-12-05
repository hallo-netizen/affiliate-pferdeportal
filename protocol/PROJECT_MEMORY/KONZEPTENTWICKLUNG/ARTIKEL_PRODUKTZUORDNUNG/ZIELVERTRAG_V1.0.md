> **Verbindliche Korrektur vom 05.12.2026:** Die bestehende MINI-Datei ist der einzige Rückweg. Der frühere Plan eines zusätzlichen GitHub-/ChatGPT-Work-/WordPress-Imports war unnötig und gilt nicht mehr für diese Aufgabe. Die nachfolgenden Regeln sind in diesem Sinne zu lesen.

# Zielvertrag V1.0 – Portalübergreifende Artikel-Produkt-Zuordnung

**Stand:** 05.12.2026  
**Status:** Verbindliche Konzept- und Prüfvorgabe; keine technische oder Live-Freigabe  
**Geltung:** Pferdeatelier, Hobby Depot, Hab & Bewahr  
**Verhältnis:** Ergänzt den portalübergreifenden Produktvergleich-Zielvertrag V1.1. Er ersetzt oder verändert V1.1 nicht.

## 1. Ziel und klare Abgrenzung

Bestehende, tatsächlich verfügbare Affiliate-Produkte sollen automatisch denjenigen bestehenden Beiträgen zugeordnet werden, für die sie fachlich wirklich passen. Die Zuordnung erfolgt anhand der Bedeutung des Beitrags und der tatsächlichen Produktfunktion – nicht durch bloße Wortgleichheit oder eine manuell gepflegte Übersetzung von Anbieter-Kategorien.

**Artikel-Produkt-Zuordnung ist nicht dasselbe wie Produktvergleich:**
- Artikel-Produkt-Zuordnung: Ein vorhandenes Produkt wird einem passenden vorhandenen Beitrag zugeordnet. Es entsteht kein neuer Artikel.
- Produktvergleich nach Zielvertrag V1.1: Für einen neuen Vergleichsbeitrag werden zwei bis üblicherweise fünf konkrete Modelle ausgewählt, verglichen und mit Empfehlungen versehen.
- Beide Funktionen dürfen vorhandene Produkt-IDs und geprüfte Produktfakten wiederverwenden. Sie treffen aber nicht dieselbe fachliche Entscheidung und dürfen einander nicht überschreiben.

## 2. Die verbindliche KISS-Lösung

1. **Eine semantische Entscheidungsstelle:** ChatGPT bewertet die Bedeutung der Artikel und die tatsächliche Funktion der Produkte. Keine zusätzliche manuelle Kategorieübersetzung, keine Synonymliste, keine zweite fachliche Entscheidungsmaschine.
2. **Direkte Zuordnung:** ChatGPT erhält eine kompakte Liste der relevanten Artikel und der tatsächlich gespeicherten Produkte und gibt ausschließlich konkrete Artikel-ID/Produkt-ID-Zuordnungen zurück. Es wird keine dauerhafte Tabelle aller theoretisch möglichen Produktpaare angelegt.
3. **Beide Richtungen sind abgedeckt:** Bei neuen/geänderten Artikeln werden passende vorhandene Produkte gesucht. Bei neuen/geänderten Produkten werden passende vorhandene Artikel gesucht. Treffen beide Änderungen zusammen, werden sie in einem gemeinsamen Batch verarbeitet.
4. **Nur Änderungen neu bewerten:** Unveränderte Artikel und Produkte behalten ihre Entscheidung. Fingerabdrücke erkennen Änderungen; sie treffen keine fachliche Entscheidung.
5. **Unklar heißt gesperrt:** Nur eindeutige Treffer dürfen als Zuordnung gespeichert werden. Unsichere Fälle bleiben ohne Produktkarte und werden mit einem kurzen Grund protokolliert.
6. **Exakte IDs statt Ersatzprodukte:** Das Ergebnis enthält die vorhandene WordPress-Produkt-ID. Ähnliche Modelle, Zubehör oder andere Varianten dürfen nicht als Ersatz verwendet werden.
7. **Die Affiliate-Zentrale bleibt Angebotsquelle:** Nur dort vorhandene, aktive und tatsächlich freigegebene Angebote mit echtem Händlerlink/Bild dürfen ausgegeben werden. ChatGPT erfindet keine Links, Preise, GTINs oder Produktdaten.
8. **Anzeige entscheidet nichts:** Das Frontend liest nur gespeicherte Zuordnungen und zeigt sie an. Keine semantische Prüfung, Suche oder externe Abfrage beim Seitenbesuch.
9. **Keine zusätzliche Textmaschine:** Bestehende Artikelproduktion, K-Multi und K0 bleiben unverändert. Der ursprüngliche MINI-Ablauf bleibt bestehen; nur die Ein-Datei-Übergabe und Annahme wird gezielt um bereits getroffene Produktentscheidungen erweitert. Die Zuordnung verändert weder Artikelinhalt noch Titel, Kategorie oder Beitragsart.
10. **Keine manuelle Importkette:** Die Zuordnung wird mit der ohnehin reimportierten einzigen MINI-Datei nach WordPress übernommen. Ein weiterer JSON-Upload oder automatischer GitHub-Rückweg ist unnötig.

## 3. Was ChatGPT für eine richtige Entscheidung braucht

**Artikel:**
- stabile WordPress-Artikel-ID. Bei neuen Beiträgen wird der vorhandene MINI-Auftrag verwendet und beim üblichen späteren Artikelimport mit der WordPress-ID verbunden; keine neue Identitätsquelle nötig;
- Titel, Such-/Kaufabsicht, Überschriften und möglichst den vollständigen Artikelinhalt oder einen inhaltlich verlässlichen Auszug;
- Portalzugehörigkeit und Artikel-Fingerabdruck.

**Produkt:**
- stabile Produkt-/Kampagnen-ID und Portalzugehörigkeit;
- originaler Produkttitel, Hersteller/Modell und Beschreibung;
- tatsächliche Produktfunktion, Variante und Lieferumfang, soweit im Feed vorhanden;
- originale Anbieter-Kategorie und GTIN/EAN, soweit vorhanden;
- Status des Angebots sowie die von der Affiliate-Zentrale bestätigten Link-/Bildkennzeichen;
- Produkt-Fingerabdruck.

Ein Titel allein reicht nicht für eine endgültige Freigabe, wenn die Funktion, Variante, der Lieferumfang oder der Einsatzzweck unklar ist. Fehlende Rohdaten werden nicht durch erfundene Kategorien ersetzt.

## 4. Fachliche Entscheidungsregel

ChatGPT entscheidet direkt nach dem tatsächlichen Bedarf des Beitrags und der tatsächlichen Funktion des Produkts:

- **MATCH:** Das Produkt erfüllt den im Beitrag behandelten Bedarf in der passenden Nutzungssituation.
- **NO_MATCH:** Andere Funktion, falscher Einsatzzweck, Zubehör statt Hauptprodukt, unpassende Variante oder fehlende Kompatibilität.
- **UNCLEAR:** Die gelieferten Angaben reichen nicht aus. Keine Ausgabe.

Besonders zu unterscheiden sind vollständige Geräte/Systeme, einzelne Komponenten, Innen-/Außeneinheiten, Module, Zubehör, Ersatzteile, Verbrauchsmaterial, Prüfsprays, Warnaufkleber, Sets/Kombigeräte und fahrzeugspezifische Produkte. Diese Unterscheidung erfolgt anhand des konkreten Produkts und Beitrags – nicht über eine starre, von Menschen gepflegte Übersetzungstabelle.

Ein Produkt kann zu mehreren Beiträgen passen; ein Beitrag kann mehrere passende Produkte erhalten. Es gibt keine künstliche Mindest- oder Höchstzahl. Entscheidend ist der konkrete Nutzen für den Leser. Rein rechtliche, erklärende oder allgemeine Beiträge erhalten nicht automatisch Produktkarten.

## 5. Einmalige Zuständigkeiten

- **ChatGPT:** einzige fachliche Stelle für die semantische Artikel-Produkt-Zuordnung.
- **WordPress/Affiliate-Zentrale:** Quelle der tatsächlichen Artikel- und Produkt-IDs sowie des Angebotsstatus, der Händlerlinks und Bilder. Sie trifft keine neue Bedeutungsentscheidung.
- **Bestehender Produktimport:** liefert die tatsächlichen Anbieterangebote. Seine Freigabe-/Qualitätsregeln bleiben zuständig.
- **MINI/K-Multi/K0/Textmaschine:** erstellen Beiträge wie bisher. Keine neue Entscheidungsstufe und keine Änderung ihrer Reihenfolge.
- **Frontend:** zeigt gespeicherte Zuordnungen an. Keine eigene Produktauswahl.
- **Produktvergleich nach V1.1:** entscheidet weiterhin ausschließlich über die konkrete Auswahl und den fachlichen Vergleich von Modellen für einen Produktvergleichsbeitrag.

Nachgelagerte technische Prüfungen dürfen nur bestätigen, dass IDs, Fingerabdrücke, Portalzugehörigkeit und gespeicherte Zuordnungen korrekt übertragen wurden. Sie dürfen die fachliche Entscheidung nicht erneut treffen.

## 6. Verbindlicher Ablauf – derselbe MINI-Reimport

1. Der bestehende MINI-Export wird um eine kompakte Liste vorhandener, freigegebener Produkt-IDs und entscheidungsrelevanter Produkteigenschaften ergänzt. Keine Fotos, keine Vollfeeds.
2. ChatGPT entscheidet im normalen MINI-Arbeitsgang, welches konkrete Produkt zu welchem neuen oder bestehenden Artikel passt. Es gibt keine zusätzliche fachliche Entscheidungsstation; CATEGORY → EDITORIAL → TITLE bleiben erhalten.
3. Das Ergebnis kommt in **genau einer bestehenden MINI-Reimportdatei** zurück. Die Original-Freigabe und WordPress-Annahme werden nur soweit erweitert, dass sie das Produktfeld korrekt prüfen, speichern und nicht ignorieren.
4. Bei vorhandenen Artikeln wird die WordPress-Artikel-ID genutzt. Bei neuen Artikeln bleibt die Entscheidung am bereits bestehenden MINI-Auftrag und wird beim späteren regulären K-Multi-/WordPress-Artikelimport über die nachgewiesene Identitätskette mit dessen WordPress-ID verbunden. Die fünf K-Multi-Metadatenfelder bleiben unverändert.
5. Die Affiliate-Zentrale zeigt nur vorhandene, weiterhin freigegebene Angebote mit ihren Original-Links und Bildern; sie trifft keine zweite fachliche Entscheidung.

**Kein zweiter Upload, kein GitHub-Work-Ereignis, keine neue REST-Rückgabe, kein zusätzlicher Zeitplan.** Spätere Änderungen werden beim nächsten regulären MINI-Arbeitsgang entschieden. Eine selbstständig im Hintergrund laufende KI ist damit nicht versprochen.

## 7. Schutz bestehender Systeme

- K0 und K-Multi bleiben unverändert. Der MINI-Ablauf wird nicht ersetzt; zulässig ist nur eine kleine Erweiterung des bestehenden Ein-Datei-Datenvertrags, der zugehörigen Freigabe und WordPress-Annahme.
- Keine neue Textmaschine und keine vierte MINI-Datei oder zusätzliche MINI-Prüfstufe.
- Bestehende Affiliate-Importe, Partnerfreigaben, eBay-Steuerung, Amazon-/idealo-Daten und Frontend-Funktionen bleiben erhalten.
- Keine Änderung an produktiven Plugins, Einstellungen oder Daten vor bestandener Ende-zu-Ende-Simulation und ausdrücklicher Freigabe.
- Falls eine kleine technische Schnittstelle erforderlich ist, wird sie zuerst als konkreter Blocker beschrieben. Kein stillschweigender Umbau.
- Bestehende gültige Produktkarten bleiben erhalten, solange ihre Daten unverändert und ihre Angebote weiterhin gültig sind.

## 8. Verbindliche Abnahme

Ein vollständiger Test auf einer Testinstallation muss mindestens nachweisen:

1. Ein neuer/geänderter Artikel wird genau einmal gegen vorhandene Produkte bewertet.
2. Ein neues/geändertes Produkt wird genau einmal gegen vorhandene Artikel bewertet.
3. Eindeutige Treffer erhalten die richtige Produkt-ID.
4. Zubehör, Ersatzteile, Komponenten, falsche Produktvarianten und unpassende Einsatzzwecke werden zuverlässig gesperrt.
5. Mehrdeutige Fälle bleiben ohne Produktkarte.
6. Ein Artikel ohne passende Ware bleibt ohne Karte; es wird kein Ersatz erfunden.
7. Unveränderte Daten lösen keine neue fachliche Entscheidung und keinen unnötigen Lauf aus.
8. Geänderte Artikel-/Produktinhalte machen nur die betroffene alte Zuordnung ungültig.
9. Angebote ohne tatsächliche Partnerfreigabe/Link/Bild werden nicht ausgegeben.
10. Produkte und Artikel verschiedener Portale werden niemals miteinander verbunden.
11. Produktentscheidungen werden mit dem **bereits vorgesehenen einzigen MINI-Reimport** gespeichert. Ein zweiter manueller Import entfällt.
12. Bestehende Text-, K0-, K-Multi-, Affiliate- und Designfunktionen bleiben unverändert.

Es müssen sowohl die Zahl der richtigen Zuordnungen als auch die Zahl der zurückgehaltenen Fälle dokumentiert werden. Alles zu blockieren ist kein bestandener Test. Auf einer vorab festgelegten, bis dahin nicht zur Entwicklung verwendeten Stichprobe darf es keinen gefährlichen Fehltreffer geben.

## 9. Portalübertragung

Der fachliche Grundmechanismus ist für alle drei Portale gleich. Die Daten bleiben strikt portalbezogen. Für jedes Portal sind vor einer Umsetzung separat zu prüfen:
- Original-Affiliate-Plugin und tatsächlicher Installationsstand;
- Artikelbestand mit vollständigem Inhalt/Überschriften;
- tatsächliche Anbieterfeeds und Originalfelder;
- stabile Artikel- und Produktkennungen;
- vorhandene Produktkarten und Import-/Freigaberegeln;
- den bestehenden MINI-Export, die Ein-Datei-Freigabe und den Original-WordPress-Reimport mit stabiler Artikelidentität;
- die bestehende Affiliate-Zentrale als Quelle der Angebotsfreigabe.

Keine Artikel-IDs, Produkt-IDs, Anbieter-Kategorien, Links, Fingerabdrücke oder Testergebnisse von Hab und Bewahr in Pferdeatelier oder Hobby Depot übernehmen. Gleicher fachlicher Vertrag bedeutet nicht gleiche Daten oder automatisch gleiche Plugin-Version.

## 10. Aktueller Freigabestatus

**Konzept: GO für weitere isolierte Prüfung. Produktive Automatik: NO-GO.**

Bei Hab und Bewahr sind Bestandsdaten, ein erster Steckspiel-Prototyp und ein RC58-Korrekturtest vorhanden. Der originale MINI-Reimport und die spätere Artikelidentität wurden lokal mit drei echten Themen erfolgreich nachgewiesen (23/23 Prüfungen, am 05.12.2026 erneut ausgeführt). Produkt-Zusatzfelder werden derzeit abgewiesen beziehungsweise ignoriert; genau diese Annahme muss eng erweitert werden. Echte iPN-Rohdaten, Affiliate-Karten und die erweiterte MINI-Annahme sind noch nicht Ende-zu-Ende abgenommen. Die anderen Portale haben noch keine portalbezogene Umsetzung nach diesem Vertrag durchlaufen.

Änderungen an diesem Vertrag nur nach ausdrücklicher Nutzerentscheidung. Laufende Erkenntnisse und Tests ausschließlich im jeweiligen Arbeitsprotokoll ergänzen.
