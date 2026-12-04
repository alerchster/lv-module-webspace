# LV-Module – Webspace

LV-Viewer 5.15.0 · LV-digBtb 1.14.0 · LV-digBtb mobil 1.4.0 · LV-Abrechner 1.15.0 · LV-Gutschrift 1.11.0 · Stand 04.12.2026

Anmeldung mit Passwort und Microsoft Authenticator, Freischaltung durch den Administrator, Benutzergruppen mit Modulrechten (PHP 8.x, SQLite).
Installation und Betrieb: [ANLEITUNG.md](ANLEITUNG.md). Dateiformate: [app/docs/Dateiformate.md](app/docs/Dateiformate.md). Änderungen: [CHANGELOG.md](CHANGELOG.md).

| Ordner/Datei | Inhalt |
|---|---|
| `index.php` | Anmeldung, Zugang beantragen, Module, Konto, Administration, Impressum, Datenschutz, Nutzungsbedingungen, Barrierefreiheit |
| `app.php` | Tor zu den Modulen (nur für angemeldete Benutzer mit Recht) |
| `app/` | Module: `lv-viewer_5150.html`, `lv-digbtb_1140.html`, `lv-digbtb-mobil_100.html` (Smartphone, Version 1.4.0, mit `lv-digbtb-mobil-sw.js` und `lv-digbtb-mobil.json`), `lv-abrechner_1150.html`, `lv-gutschrift_1110.html`; `lib/`, `docs/` |
| `auth/` | PHP-Logik; `config.beispiel.php` als Vorlage für `config.php` |
| `assets/` | Stil, Schriften, Skripte der Startseite; `assets/hilfe/` Anleitung der Startseite (PDF, deutsch und englisch) |
| `speicher/` | Datenbank am Server – **nicht im Repository** |

**Nie ins Repository:** `auth/config.php` (Mail-Passwort, Geheimnis), `speicher/*`, `app/daten/*` – siehe `.gitignore`.

© 2026 Ing. Anton Lerchster – freie Software unter der GNU Affero General Public License, Version 3 oder später ([LICENSE.txt](LICENSE.txt)). Bibliotheken und Schriften anderer Urheber: [THIRD-PARTY-NOTICES.txt](THIRD-PARTY-NOTICES.txt). Wer die Module anderen über das Netz bereitstellt, muss den Quellcode anbieten (AGPL Abschnitt 13): Adresse unter **Admin → Impressum** eintragen.
