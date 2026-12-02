# Recherchepilot 0.3.0 – Reproduzierbarkeit
Nur neuer eigener Produktvergleichs-Pilot. Installations-ZIP enthält die sieben Dateien unter produktvergleich-recherche/. Testcode wird nicht mitinstalliert.
PHP 8.4.24 CLI; WordPress und DataForSEO für Abrufe simuliert; echter ursprünglicher Nutzerbericht als Eingabe, neue Messwerte ausschließlich Testwerte. Keine realen neuen API-Kosten, keine Live-Freigabe.
Originalbericht: Projektbüro EIGENTUMSSCHUTZ/PRODUKTVERGLEICH/Recherchepilot_0.1.0_LIVE_2026-12-02.json. Eingabe unverändert ablegen und Pfad setzen. Ausführung (aus diesem Ordner):
- `php plan.php <Originalbericht>` erzeugt den bereits festgelegten Plan; nicht erneut abrufen.
- `php market-test.php produktvergleich-recherche/produktvergleich-recherche.php <Originalbericht>`
- `php pilot-regression-test.php produktvergleich-recherche/produktvergleich-recherche.php`
- `php menu-test.php produktvergleich-recherche/produktvergleich-recherche.php`
- `php test.php <Originalbericht>`, `php phrase-test.php <Originalbericht>`, `php plan-test.php <Originalbericht>`: Testdateien nutzen `demand.php` und `hab_profile.json` im selben Ordner; vor Test demand.php aus produktvergleich-recherche/ kopieren (eine Originalquelle, kein zweiter produktiver Auswerter). Der Originaltestdatensatz nutzt das vorherige unveränderte Profil, nicht die neu hinzugefügten Modellfamilien.
- `php inspection-test.php produktvergleich-recherche`: historischer Originalcode des Affiliate-Traits aus Pferdeatelier-Affiliate-Kandidat 6.72.384.2 unter original-affiliate/ und Hab-Textdatei 0.4.31.44 unter dem im Test fest hinterlegten Pfad (ggf. Testpfad an lokale Originaldatei anpassen). Keine Originaldateien verändern.
Alle aktuellen Ergebnisse aus frisch entpackter Installations-ZIP unter fresh-*-results.txt. 135 Prüffälle, keine vollständige Portalabnahme.
