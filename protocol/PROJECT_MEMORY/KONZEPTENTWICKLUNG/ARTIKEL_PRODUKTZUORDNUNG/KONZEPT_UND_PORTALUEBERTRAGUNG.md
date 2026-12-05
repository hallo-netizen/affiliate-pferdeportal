# Konzept – Artikel und Produkte direkt miteinander verbinden

## Die einfache Idee

Links stehen die vorhandenen Beiträge. Rechts stehen die tatsächlich vorhandenen und freigegebenen Produkte. ChatGPT versteht den Inhalt beider Seiten und verbindet nur die Kombinationen, die fachlich zusammenpassen.

Es gibt keine Person, die vorher alle Anbieter-Kategorien in eine eigene Produktgruppentabelle übersetzen muss. Es gibt auch keine von Hand gepflegte Synonymliste. Die KI entscheidet anhand des tatsächlichen Inhalts und der tatsächlichen Produktfunktion.

## So sieht die Zuordnung aus

| Beitrag | Vorhandenes Produkt | Entscheidung |
|---|---|---|
| CO-Melder auswählen | echter Kohlenmonoxidmelder | passt |
| CO-Melder auswählen | Rauchmelder-Prüfspray | passt nicht |
| Video-Türsprechanlage als Komplettsystem | vollständige Anlage | passt |
| Video-Türsprechanlage als Komplettsystem | einzelne Innen- oder Außeneinheit | passt nicht als Komplettsystem |
| Alarmanlage für Haus und Wohnung | Auto-/Wohnmobil-Alarmanlage | passt nicht |
| Kameraattrappe für außen auswählen | echte Kameraattrappe | passt |
| Kameraattrappe rechtlich beurteilen | Kameraattrappe | erst prüfen, ob eine Produktkarte überhaupt sinnvoll ist |

Das sind keine festen Kategorien, die jemand manuell pflegen muss. Es sind Beispiele für die Art der fachlichen Entscheidung.

## Warum der direkte Weg besser ist

Ein einfacher Wort- oder Kategorieabgleich kann dieselben Begriffe falsch verstehen:
- Ein Produkt enthält das Wort „Alarmanlage“, ist aber nur ein Warnaufkleber.
- Ein Produkt enthält „Bewegungsmelder“, ist aber nur ein Modul für eine bestehende Sprechanlage.
- Ein Produkt enthält „Video-Türsprechanlage“, ist aber nur eine Innenstation.
- Ein Produkt ist eine Alarmanlage, aber speziell für ein Wohnmobil.

Die Bedeutung des ganzen Beitrags und die tatsächliche Funktion des Produkts müssen zusammenpassen. Genau das übernimmt ChatGPT. Die technische Software speichert anschließend nur die bereits getroffene Entscheidung.

## Einmalige Entscheidung und Wiederverwendung

- Neue Artikel: einmal gegen vorhandene Produkte prüfen.
- Neue Produkte: einmal gegen vorhandene Artikel prüfen.
- Gleichzeitig neue Artikel und Produkte: gemeinsam in einem Batch prüfen.
- Unveränderte Datensätze: bestehende Zuordnung weiterverwenden.
- Geänderte Inhalte: nur die betroffene Entscheidung neu treffen.
- Unsichere Fälle: keine Produktkarte.
- Entfernte oder gesperrte Angebote: bestehende Karte fällt nach der normalen Angebotsprüfung weg.

Es werden nicht alle denkbaren Kombinationen dauerhaft gespeichert. Gespeichert werden die bestätigten Verbindungen und die nötigen Fingerabdrücke.

## Was die KI sehen muss

Der Artikel darf nicht nur aus seinem Titel bestehen. Benötigt werden Titel, Überschriften und möglichst der vollständige Artikeltext oder ein verlässlicher Inhaltsauszug. Beim Produkt reichen keine bloßen Kategorien. Benötigt werden Originaltitel, Hersteller/Modell, Produktbeschreibung, Variante/Lieferumfang und die Originalangaben des Anbieters.

Die Affiliate-Zentrale bleibt die einzige Quelle für die tatsächliche Händlerfreigabe und den Original-Link. ChatGPT entscheidet nur, ob das Produkt zum Beitrag passt.

## Der gewünschte automatische Ablauf

WordPress-Änderungen → privater GitHub-Auftrag → ChatGPT-Entscheidung → automatische WordPress-Übernahme → fertige Produktkarte

Das ist das Zielbild, noch kein nachgewiesener Live-Ablauf. Ein GitHub-Lauf kann die KI nicht selbst ersetzen. Der Ereignisweg zu ChatGPT und der Rückweg nach WordPress müssen real getestet werden. Ohne diese beiden Beweise bleibt die automatische Umsetzung gesperrt.

## Nicht mit Produktvergleich verwechseln

Ein normaler Beitrag kann ein oder mehrere passende Produkte erhalten. Dafür wird kein neuer Produktvergleichsartikel geschrieben.

Ein Produktvergleich nach Zielvertrag V1.1 wählt dagegen gezielt zwei bis fünf Modelle für einen neuen Vergleichsbeitrag aus, recherchiert Fakten und Nachfrage und erstellt ein fachliches Vergleichspaket. Die Produktzuordnung darf diese Modellauswahl nicht nachträglich verändern.

Bei einem Produktvergleichsbeitrag sind die bereits freigegebenen Modell-IDs aus dem Vergleichspaket maßgeblich. Die Zuordnung darf keine anderen Modelle einschleusen.

## Übertragung auf die anderen Portale

Die anderen Chats übernehmen nur den fachlichen Grundmechanismus und den Zielvertrag. Sie prüfen ihre eigenen Originaldaten und Plugins. Hab-IDs, Produktlisten, Kategorien, Anbieterfeeds oder Testergebnisse werden nicht kopiert. Für jedes Portal wird ein eigener Prüfbericht erstellt. Erst wenn die drei Portale separat geprüft sind, wird über eine gemeinsame technische Lösung entschieden.


## Einfache Anbindung an MINI

Ein neuer Beitrag wird zuerst unverändert mit dem vorhandenen MINI/K-Multi-Weg nach WordPress importiert. Erst danach startet die Artikel-Produkt-Zuordnung anhand der echten WordPress-Beitrags-ID. So muss MINI weder eine neue Kennung noch ein zusätzliches Feld oder eine weitere Datei bekommen. Der Textworkflow bleibt vollständig unberührt.
