> **HISTORISCH / NICHT MEHR UMSETZEN (05.12.2026):** Dieser ältere GitHub-/REST-Brückenplan ist durch die Nutzerkorrektur ersetzt. Die Produktzuordnung ist im **bestehenden einmaligen MINI-Reimport** zu transportieren. Kein zusätzlicher JSON-Upload, ChatGPT-Work-Trigger, Webhook oder REST-Rückweg. Maßgeblich sind ZIELVERTRAG_V1.0.md und MINI_EIN_DATEI_ANBINDUNG_GEPRUEFT_20261205.md. Die folgenden Abschnitte dienen nur der Fehlerhistorie.

# Technischer Minimalbrückenplan – ChatGPT-Entscheidung ohne manuellen WordPress-Import

**Stand:** 05.12.2026  
**Status:** Codeprüfung und Vorschlag; nicht implementiert, nicht freigegeben.

## 1. Was RC58 heute tatsächlich kann

Die vorhandene Affiliate-Zentrale besitzt bereits zwei getrennte Wege:

**A. iPN-Produktfeed**
- Offizieller Remote-Export mit vorhandenem API-Key und ausgewählter Feed-ID.
- Für Hab ist die Werbefläche 568944 fest gebunden.
- CSV/GZIP-Download über den vorhandenen iPN-Endpunkt.
- Der Import verlangt Produkt-ID, Titel, Deeplink, EAN/GTIN-Felder, Anbieter-Haupt-/Unterkategorie, Marke und Bild.
- Automatische Aktualisierung ist bereits für alle zwölf Stunden vorgesehen. ETag/Last-Modified und ein Lauf-Lock sind vorhanden.
- Dafür wird kein neuer Importer und kein zweiter Zeitplan benötigt.

**B. ChatGPT-Entscheidungsmanifest**
- Das Ergebnis liegt in der bestehenden WordPress-Option ppar_hab_semantic_decisions_v1.
- Der einzige gefundene Schreibweg ist derzeit admin_post_ppar_hab_semantic_import.
- Dieser Weg verlangt einen Administrator, Nonce und einen manuell hochgeladenen JSON-Datensatz.
- Er prüft Portal, Schema, Artikel-ID und exakten Titel, die bisherigen Artikelentscheidungen, Produkt-IDs und Produktfamilien.
- Danach baut er die Artikelpläne für alle im Manifest enthaltenen Artikel neu.
- Es wurde keine GitHub-Anbindung und keine REST-Route für dieses Entscheidungsmanifest gefunden. Die vorhandenen REST-Routen betreffen eBay und sind dafür nicht geeignet.

**Ergebnis:** Der iPN-Feed kann bereits automatisch kommen. Die ChatGPT-Entscheidung kann derzeit nicht automatisch aus GitHub zurück nach WordPress gelangen. Der manuelle JSON-Upload ist der belegte aktuelle Schreibweg und erfüllt den Zielvertrag nicht.

## 2. Kleinste sinnvolle Ergänzung

Kein neues Plugin und keine neue Importstrecke. Nur eine klar abgegrenzte, authentifizierte Rückgabe in der bestehenden Affiliate-Zentrale:

1. Ein privater GitHub-Auftrag enthält nur die geänderten Artikel-/Produktdaten und den bisherigen Stand als Referenz.
2. ChatGPT Work verarbeitet den Pull Request und schreibt die geprüften Artikel-ID/Produkt-ID-Entscheidungen zurück.
3. GitHub Actions prüft nach Freigabe/Abschluss nur den technischen Vertrag: Portal, Schema, Basisversion, exakte IDs/Titel, erlaubte Produkte und keine Dubletten. GitHub Actions trifft keine semantische Produktentscheidung.
4. Ein authentifizierter Aufruf überträgt das Ergebnis an eine kleine REST-Schnittstelle der bestehenden Affiliate-Zentrale.
5. Die Schnittstelle verwendet die vorhandene Validierung und die bestehende Option ppar_hab_semantic_decisions_v1. Sie ersetzt nicht die ursprüngliche Artikelauswahl und erzeugt keine neue Datenbank.
6. Nur betroffene Artikelpläne werden neu aufgebaut. Unveränderte Artikel erhalten keine neue fachliche Entscheidung.
7. Das Ergebnis wird im vorhandenen Protokoll dokumentiert. Das Frontend zeigt nur die gespeicherten Zuordnungen.

Die manuelle Upload-Maske kann als Notfallweg bestehen bleiben, darf aber nicht der normale Betriebsweg sein.

## 3. Schutz und technische Regeln

- Authentifizierung über einen nur serverseitig gespeicherten Schlüssel oder eine nachweislich sichere GitHub-Identität. Keine Schlüssel oder API-URLs im Repository.
- Portalkennung muss exakt Hab und Bewahr sein; kein portalübergreifender Import.
- Jede Lieferung trägt Batch-ID, Basisversion und Prüfsumme. Wiederholung desselben Batches darf nichts doppelt schreiben.
- Ein veralteter Basisstand wird abgelehnt, statt alte Entscheidungen zu überschreiben.
- Unbekannte oder nicht freigegebene Produkt-IDs werden abgelehnt.
- Artikel-ID und gespeicherter Titel müssen exakt übereinstimmen.
- Unsichere Entscheidungen bleiben ohne Produktkarte.
- Keine Händlerlinks, Preise, GTINs oder Bilder aus der KI-Antwort übernehmen. Diese bleiben ausschließlich aus dem bestätigten iPN-Import.
- K0, K-Multi, MINI und die Textmaschine werden nicht verändert.
- Keine neue Cronsteuerung für den iPN-Feed. Die bestehende Zwölf-Stunden-Aktualisierung bleibt bestehen.

## 4. Noch nicht bewiesene Voraussetzung

ChatGPT Work muss den vorgesehenen GitHub-Pull-Request-Ereignisweg in diesem Konto tatsächlich verarbeiten dürfen. GitHub Actions allein führt kein ChatGPT aus. Ohne bestätigten Work-Trigger gibt es keine automatische semantische Entscheidung.

Ebenso ist die neue REST-Rückgabe noch nicht vorhanden. Beides muss auf einer Testinstallation zusammen geprüft werden. Keine Produktivänderung vor dem Test.

## 5. Abnahme – ein durchgehender Test

- Ein neuer/geänderter Artikel wird einmal bewertet und ohne manuelles Hochladen nach WordPress übertragen.
- Ein neues/geändertes Produkt wird einmal gegen bestehende Artikel bewertet.
- Eine falsche Produktvariante wird gesperrt.
- Ein unklarer Fall bleibt ohne Karte.
- Derselbe Batch wird ein zweites Mal gesendet und erzeugt keine zweite Änderung.
- Ein veralteter Batch, ein falscher Portalwert und eine fremde Produkt-ID werden abgelehnt.
- Die fertige Karte wird auf der Testseite mit dem originalen Affiliate-Link sichtbar.
- K0, K-Multi, MINI, bestehende Produktimporte und Frontend-Funktionen bleiben unverändert.

## 6. Portalübertragung

Dieses Dokument beschreibt nur die Hab-Codeprüfung. Andere Portale dürfen den Ablauf als Muster verwenden, müssen aber ihre eigene Affiliate-Zentrale, ihre Speicheroptionen, ihre REST-Routen und ihre Freigaberegeln separat prüfen. Die Hab-Funktion oder Hab-Option darf nicht in andere Portale kopiert werden.


## 7. Kein Eingriff in MINI nötig

Neue Artikel werden zunächst unverändert über den vorhandenen MINI/K-Multi-Weg nach WordPress importiert. Erst danach startet die Zuordnung mit der echten WordPress-Beitrags-ID. Damit braucht es weder einen neuen pool_key noch ein zusätzliches Feld oder eine zusätzliche MINI-Datei. Der bestehende Textworkflow bleibt unangetastet.


## 8. Vorhandene Ereignispunkte statt neuer Ablauf

Die Original-RC58-Dateien enthalten bereits passende technische Ereignisse:
- Nach dem normalen WordPress-Import löst der vorhandene save_post_post-Hook handle_article_plan_post_save aus. Er baut den vorhandenen Artikelplan, startet aber keine ChatGPT-Aufgabe.
- Nach dem Speichern neuer/aktualisierter idealo-Kampagnen wird article_plan_bump_campaign_revision aufgerufen. Das aktualisiert die bestehenden Artikelpläne, startet aber ebenfalls keine ChatGPT-Aufgabe.
- Der iPN-Remote-Feed hat seinen eigenen bestehenden Zwölf-Stunden-Zeitplan.

Der kleinste Anschluss wäre, diese vorhandenen Ereignisse nur als Auslöser für einen einzigen gebündelten GitHub-Auftrag zu nutzen:
- Neuer/geänderter WordPress-Beitrag: genau diesen Beitrag plus den freigegebenen Produktbestand in den Batch geben.
- Neue/geänderte Produktangebote: nur diese Produkte plus den vorhandenen Artikelbestand in den Batch geben.
- Gleichzeitige Änderungen: ein gemeinsamer Batch.
- Unveränderte Fingerabdrücke: kein neuer Auftrag.

Die vorhandenen Text- und Produktimportabläufe werden dadurch nicht ersetzt. Der neue Auslöser erstellt keine zweite fachliche Entscheidung; er übergibt nur die geänderten Daten an ChatGPT.
