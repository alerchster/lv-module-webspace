# LV-Module am Webspace – Installation

Die LV-Module laufen weiterhin im Browser. Der Webspace liefert sie nur an **angemeldete und freigeschaltete Benutzer** aus. Die Anmeldung hat zwei Stufen: Passwort und Code aus dem **Microsoft Authenticator**.
LV-Dateien, Bautagebücher, Belege, Firmendaten und Nummernkreise bleiben am eigenen Rechner im Programm- bzw. Projektordner. Sie werden **nicht** auf den Server übertragen.

## Inhalt dieses Ordners

```
webspace\
  index.php        Startseite: Anmeldung, Registrierung, Konto, Admin
  app.php          Tor zu den Modulen (prüft Anmeldung und Modulrecht)
  .htaccess        HTTPS erzwingen, interne Dateien sperren
  assets\          Stil, Schriften, QR-Code (öffentlich)
  app\             Module, lib\, docs\  – gesperrt, nur über app.php
  auth\            PHP-Code und config.php – gesperrt
  speicher\        Datenbank benutzer.sqlite (Benutzer, Sitzungen, Protokoll) – gesperrt, wird automatisch befüllt
```

## 1. Vorbereitung bei easyname

1. **PHP-Version** der Domain im Kundenmenü auf **PHP 8.4** stellen. Mindestens 8.1 ist nötig, dazu die Erweiterungen SQLite und OpenSSL; bei easyname sind sie Standard.
2. **SSL-Zertifikat** (Let's Encrypt) für die Domain aktivieren. Ohne HTTPS startet die Anmeldung nicht.
3. **Postfach** für den Versand anlegen, z. B. `lv-module@deine-domain.at`. Über dieses Postfach gehen Bestätigungs-, Genehmigungs-, Einladungs- und Passwortmails.

## 2. `auth\config.php` ausfüllen

Mit einem Texteditor öffnen und eintragen:

| Einstellung | Wert |
|---|---|
| `einrichtungskennwort` | eigenes, langes Kennwort, nur für das Anlegen des ersten Administrators |
| `geheimnis` | **nicht ändern** (bereits zufällig gesetzt) |
| `aussteller` | Name, der im Authenticator steht, z. B. `LV-Module Lerchster` |
| `mail_von` | die Postfach-Adresse aus Schritt 1.3 |
| `smtp_host` | `smtp.easyname.com` (bei CloudPit-Paketen `smtp.wh20.easyname.systems`) |
| `smtp_port` / `smtp_sicherheit` | `465` / `ssl` |
| `smtp_benutzer` / `smtp_passwort` | Zugangsdaten des Postfachs laut easyname-Kundenmenü |

Die übrigen Werte (Abmeldung nach 60 Minuten ohne Aktivität, Sperre nach 5 Fehlversuchen usw.) können so bleiben.

## 3. Hochladen

Den **Inhalt** von `webspace\` per FTP/SFTP in das gewünschte Verzeichnis laden, z. B. `/html/lv/`. Auch die versteckten Dateien `.htaccess` (im Hauptordner sowie in `app\`, `auth\` und `speicher\`) müssen mit. Manche FTP-Programme blenden sie aus.

Kontrolle im Browser – alle drei Adressen müssen **„Forbidden“ / 403** zeigen:

- `https://deine-domain.at/lv/auth/config.php`
- `https://deine-domain.at/lv/speicher/`
- `https://deine-domain.at/lv/app/lv-viewer_540.html`

## 4. Ersten Administrator anlegen

1. `https://deine-domain.at/lv/` aufrufen. Es erscheint die **Einrichtung** mit einer Prüfliste; alle Punkte müssen ✓ zeigen.
2. Einrichtungskennwort, Name, E-Mail und Passwort eingeben.
3. Anmelden und den **Microsoft Authenticator** einrichten: In der App **+** → „Anderes Konto (Google, Facebook usw.)“ → QR-Code scannen → Code eingeben.
4. Die 10 **Wiederherstellungscodes** ausdrucken und sicher ablegen.

Danach in `config.php` das Einrichtungskennwort durch einen beliebigen anderen Wert ersetzen. Die Einrichtungsseite ist ohnehin gesperrt, sobald ein Benutzer existiert.

## 4a. Mailversand prüfen

Admin → **Mailtest** schickt eine Testmail mit den Einstellungen aus `config.php`. Angezeigt wird jeder Schritt des Gesprächs mit dem Mailserver, dazu ein Hinweis, was bei einem Fehler zu tun ist. Darunter stehen die letzten Fehler beim Versand von Bestätigungs-, Freischalt- und Passwortmails.

## 5. Benutzer und Rechte

- **Gruppen** (Admin → „Gruppen und Rechte“) legen fest, welche Module ihre Mitglieder öffnen dürfen. Vorbereitet sind:

  | Gruppe | Module | Rolle im Bautagebuch |
  |---|---|---|
  | Auftraggeber | LV-Viewer, LV-digBtb | Auftraggeber |
  | Baustelle | LV-digBtb | Auftragnehmer |
  | Abrechnung | LV-digBtb, LV-Abrechner | Auftragnehmer |
  | Gutschrift | LV-Viewer, LV-digBtb, LV-Gutschrift | Auftraggeber |
  | Alle Module | alle vier | frei wählbar |

  Die **Rolle im Bautagebuch** legt fest, ob die Mitglieder in LV-digBtb das Bautagebuch des Auftraggebers oder des Auftragnehmers führen (getrennte Bücher: `Bautagebuch-AG_….dbtb` bzw. `Bautagebuch_….dbtb`). Der Auftraggeber dokumentiert dort (Tagesberichte, Einträge, Fotos) und kann weitergeleitete Leistungen des Auftragnehmers bestätigen. Bei einer **bestehenden Installation** bekommen die vorbereiteten Gruppen die Rolle beim ersten Aufruf nach ihrem Namen; LV-digBtb bei den Auftraggeber-Gruppen bei Bedarf anhaken.

  Bei einer **bestehenden Installation** ist LV-Gutschrift in keiner Gruppe: Unter Admin → „Gruppen und Rechte“ bei den gewünschten Gruppen (z. B. „Alle Module“) anhaken oder eine Gruppe „Gutschrift“ anlegen.

  Gruppen lassen sich umbenennen, ändern, löschen und neu anlegen. Ein Benutzer kann in mehreren Gruppen sein. **Administratoren** dürfen immer alle Module öffnen.
- **Organisationen (seit 30.11.2026):** Der Zugang gilt je Organisation, das ist eine Firma mit einer oder mehreren E-Mail-Domains. Der bei der Einrichtung angelegte Administrator ist **Supervisor**; jede Organisation hat eigene **Organisations-Administratoren**, die ihre Anwender einladen. Freies Registrieren gibt es nicht mehr.
  1. Eine Firma beantragt auf der Anmeldeseite **„Organisation beantragen“** (Firmen-E-Mail, keine Freemail-Adresse) und bestätigt die E-Mail-Adresse; der Supervisor bekommt eine Mail.
  2. Der Supervisor prüft unter Admin → **Organisationen** Name und Domains, hakt die freigegebenen Module an, trägt die **Höchstzahl der Benutzer** ein (0 = unbegrenzt; Vorgabe für neue Anträge `org_max_benutzer` in `config.php`, sonst 10) und klickt **Genehmigen**. Der Antragsteller ist Organisations-Administrator.
  3. Der Organisations-Administrator gibt sich unter Admin → Benutzer eine Gruppe und lädt die Anwender ein (**✉ Einladung senden**, Link 7 Tage gültig). Andere Domains gelten als Gast.
  4. Der Anwender nimmt die Einladung an (Name, Telefon, Passwort) und richtet bei der ersten Anmeldung den Authenticator ein.
- **Bestehende Installation:** Beim ersten Aufruf nach dem Update werden die vorhandenen Benutzer nach ihrer E-Mail-Domain in Organisationen eingeordnet (alle Module, keine Höchstzahl). Danach unter Admin → Benutzer je Organisation mindestens einen, besser zwei **Organisations-Administratoren** anhaken und unter Admin → Organisationen Module und Höchstzahl festlegen. Benutzer mit Freemail-Adresse bleiben ohne Organisation und werden weiter vom Supervisor verwaltet.
- **Neues Handy oder Handy verloren:** Anmeldung mit einem Wiederherstellungscode. Oder der Admin klickt **2FA zurücksetzen**, dann richtet der Benutzer den Authenticator bei der nächsten Anmeldung neu ein.
- **Passwort vergessen:** Link auf der Anmeldeseite. Der Link per Mail gilt 30 Minuten; der Authenticator bleibt aktiv.
- **Sperren** meldet den Benutzer sofort ab. Das **Protokoll** zeigt An- und Abmeldungen, Fehlversuche und alle Admin-Aktionen.

## 6. Arbeiten mit den Modulen

- Am besten in **Chrome oder Edge** arbeiten (Schreibzugriff auf Programm- und Projektordner).
- Unten links in jedem Modul stehen der angemeldete Benutzer, „Module“ (zurück zur Startseite) und „Abmelden“. Der Name wird als Sachbearbeiter vorgeschlagen.
- **LV-Abrechner:** Firmendaten und Nummernkreise bleiben im lokalen Programmordner (`daten\firmendaten.js`, `daten\nummernkreise.json`). Beim ersten Mal am Deckblatt **„📂 Aus dem Programmordner laden“** klicken und den Ordner `E:\Abrechnung-LV` wählen. Chrome und Edge merken sich die Wahl; je nach Einstellung fragt der Browser beim nächsten Start nochmals um Erlaubnis.
- **LV-Gutschrift:** Stammdaten des Auftraggebers und der Nummernkreis liegen ebenfalls im lokalen Programmordner (`daten\gutschrift-firmendaten.js`, `daten\gutschrift-nummernkreise.json`), gepflegt im Admin-Bereich der LV-Gutschrift unter „Firmendaten“.
- **Lizenz:** `app\daten\lizenz.js` am Webspace (Vorlage in der Dokumentation, `spec\daten\lizenz.js`). Lizenznehmer, Lizenz-ID und Gültigkeit stehen in der Fußzeile der Startseite und aller Module.
- **Impressum, Datenschutz, Nutzungsbedingungen:** Seiten `index.php?s=impressum`, `?s=datenschutz`, `?s=nutzung` – ohne Anmeldung erreichbar, verlinkt in der Anmeldung, beim Zugang beantragen (Pflicht-Häkchen, wird protokolliert) und in jeder Fußzeile. Die Betreiberdaten (Name, Anschrift, E-Mail, Telefon, UID, Gerichtsstand …) unter **Admin → Impressum** eintragen; gespeichert in `speicher\betreiber.json`, Updates überschreiben das nicht. Solange etwas fehlt, zeigt der Admin-Bereich einen Hinweis. Das Sicherheitsprotokoll entfernt IP-Adressen nach 90 Tagen und Einträge nach 365 Tagen (in `config.php` änderbar: `ip_tage`, `protokoll_tage`).
- **Lizenz und Quellcode (GNU AGPL-3.0):** Seite `index.php?s=lizenz`, verlinkt in jeder Fußzeile. Die LV-Module sind freie Software unter der AGPL-3.0-or-later. Wer sie anderen über das Netz bereitstellt, muss den Quellcode der betriebenen Fassung anbieten: unter **Admin → Impressum** das Feld **Adresse des Quellcodes** ausfüllen (z. B. das GitHub-Repository). `LICENSE.txt` und `THIRD-PARTY-NOTICES.txt` liegen im Hauptordner und in `app\` und gehören zu jedem Update.
- **Sprache Deutsch/Englisch:** Schalter DE/EN oben rechts. Neu sind `auth/sprache.php` (E-Mails in der Sprache des Empfängers) und `assets/i18n.js`. Die Datenbank bekommt beim ersten Aufruf automatisch die Spalte `sprache`. Englisch gibt es in allen vier Modulen, auf allen Start-, Anmelde- und Admin-Seiten, in PDF und Excel (Auswahl „PDF/Excel“ im Kopf jedes Moduls) und als unverbindliche Übersetzung der Rechtstexte.
- **Datenpakete (Austausch):** „Daten WFM“ (Viewer), „Zur Abrechnung weiterleiten“ (digBtb), „Abrechnung (.abrv) erstellen“ bzw. „Rechnung erstellen“ (Abrechner) und „Gutschrift erstellen“ (Gutschrift) legen zusätzlich ein Datenpaket (ZIP) im Projektordner unter `Austausch\` ab. Zum Übernehmen das Paket einfach auf das geöffnete Modul ziehen (auf dem Startbildschirm zusammen mit der ONLV). Das Modul prüft Vollständigkeit und Prüfsummen, legt die Dateien im Projektordner ab und lädt, was es braucht. Aufbau: `app/docs/Dateiformate.md`, Abschnitt 10d. Der Projektordner muss je Rechner nur einmal gewählt werden: Die anderen Module übernehmen ihn automatisch für dasselbe Projekt (erkannt an LV-Code bzw. BM-Nr./PE-Nr./Baulos); fehlt er, erscheint unter dem Kopf ein Hinweis zur Auswahl.
- **Barrierefreiheit:** Die Module sind mit Tastatur und Screenreader bedienbar (WCAG 2.1 AA, teilweise). Die Erklärung zur Barrierefreiheit mit allen Tastenkürzeln: `index.php?s=barrierefreiheit`, verlinkt in jeder Fußzeile.
- Die Module öffnen sich in einem **neuen Tab**. „Module“ in der Leiste unten links springt zurück in den Tab mit der Startseite.
- **Admin-Bereich der Module (⚙):** Er öffnet sich nur für angemeldete **Administratoren**, ohne eigenes Passwort. Andere Benutzer erhalten keinen Zugang.
- **Optionsaufschlag und Abrechnungsverfahren** stehen in `daten\lv-einstellungen.js` im Programmordner am eigenen Rechner. Gepflegt werden sie im Admin-Bereich von Viewer oder Abrechner unter „LV-Einstellungen“. Die Werte gehen den Angaben in der ONLV vor. Vom Webspace aus liest das Modul die Datei über den Programmordner; gegebenenfalls einmal „Bearbeiten…“ öffnen und den Ordner freigeben. Der Optionsaufschlag kann je Stichtag gestaffelt werden (Spalte „gültig ab“, „＋“ legt die nächste Stufe an); abgerechnet wird mit dem Wert, der zu Beginn der ersten Leistung gilt, bis zur Schlussabrechnung. Der LV-Viewer zeigt den heute gültigen Wert. Die Spalte **Bestellnummer** (früher „Notiz“) ist auf Rechnung und Gutschrift Pflicht; sie gilt wie der Optionsaufschlag ab Beginn der ersten Leistung, eine neue Bestellung wird als neue Stufe mit „gültig ab“ angelegt. Die Lieferantennummer ist bei Rechnung und Abrechnung optional, auf der Gutschrift Pflicht.
- **Werte der Massenermittlung (LV-Viewer)** – Leitungen, Trennziegel, Mindestbreiten und die zugeordneten LV-Positionen – stehen in `daten\lv-massenermittlung.js` im Programmordner am eigenen Rechner bzw. Netzlaufwerk, **nie am Webspace**. Angezeigt und gespeichert werden sie im Admin-Bereich des LV-Viewers (Aufbau: `app/docs/Dateiformate.md`, Abschnitt 9a).
- Nach 60 Minuten ohne Aktivität endet die Anmeldung. Daten in einem offenen Modul gehen dabei nicht verloren: Es erscheint ein Hinweis, man speichert und meldet sich in einem neuen Tab neu an.

## 6a. LV-digBtb mobil am Smartphone

Bautagebuch auf der Baustelle für **Android und iPhone** (`app\lv-digbtb-mobil_100.html`, gleiches Recht wie LV-digBtb).

1. Am PC auf der Startseite den **QR-Code** bei „📱 LV-digBtb mobil“ mit dem Handy scannen (oder die Adresse `…/app.php/lv-digbtb-mobil_100.html` am Handy öffnen) und anmelden.
2. Im Browsermenü **„Zum Startbildschirm hinzufügen“** (iPhone: Safari → Teilen → „Zum Home-Bildschirm“). Danach startet LV-digBtb mobil wie eine App und funktioniert auch **ohne Netz**.
3. **„＋ Neues Projekt aus Dateien“:** die ONLV und die Mengen-XML (oder ein Datenpaket bzw. eine `.dbtb`) wählen, z. B. aus E-Mail-Anhängen oder OneDrive.
4. Leistung anlegen, Leistungszeitraum eintragen, Mengen erfassen; bei 📎 Anmerkung, Fotos (Kamera), Video- und Sprachaufnahmen. Alles wird automatisch am Handy gespeichert.
5. Unter **Projekt** den Sachbearbeiter Bautagebuch eintragen, unter **Leistungen** „📤 Zur Abrechnung weiterleiten“ und das Datenpaket mit **„📤 Teilen“** an die Abrechnung senden (E-Mail, Teams, OneDrive …). Am PC das Paket auf LV-Abrechner bzw. LV-digBtb ziehen.

Die Daten liegen nur am Handy (Gerätespeicher des Browsers), nicht am Server. „📤 Zwischenstand senden“ schickt das Bautagebuch mit allen Fotos, z. B. zum Weiterarbeiten am PC. Hochzuladen sind `app\lv-digbtb-mobil_100.html`, `app\lv-digbtb-mobil-sw.js`, `app\lv-digbtb-mobil.json` und `app\lib\mobil\`.

## 7. Neue Modulversion einspielen

1. Neue Datei (z. B. `lv-abrechner_121.html`) nach `app\` hochladen.
2. In `auth\kern.php` oben bei `MODULE` den Dateinamen und die Version ändern.
3. Alte Datei aus `app\` löschen.

## 8. Betrieb auf einem eigenen Server (z. B. Ubuntu mit Apache)

Die Webspace-Version läuft auf jedem Server mit PHP 8.1 oder neuer. Der Hostinganbieter wird unter **Admin → Impressum** eingetragen und erscheint in Impressum und Datenschutzerklärung.

1. PHP-Erweiterungen installieren (`sqlite3` allein genügt nicht):
   ```bash
   sudo apt install apache2 php libapache2-mod-php php-sqlite3 php-mbstring
   php -m | grep -Ei 'pdo_sqlite|mbstring|openssl'
   ```
2. Dateien z. B. nach `/var/www/lv-module` kopieren, `auth/config.php` ausfüllen, Schreibrechte für den Webserver:
   ```bash
   sudo chown -R www-data:www-data /var/www/lv-module/speicher /var/www/lv-module/app/daten
   sudo chmod 700 /var/www/lv-module/speicher
   ```
3. **Sperren aktivieren** – unter Ubuntu liest Apache `.htaccess` standardmäßig nicht (`AllowOverride None`). In der Konfiguration der Seite (innerhalb `<VirtualHost …>`):
   ```apache
   <Directory /var/www/lv-module>
       AllowOverride All
       Require all granted
   </Directory>
   <Directory /var/www/lv-module/speicher>
       Require all denied
   </Directory>
   <Directory /var/www/lv-module/auth>
       Require all denied
   </Directory>
   <FilesMatch "\.(sqlite|sqlite-journal|md|log|bak|eml)$">
       Require all denied
   </FilesMatch>
   ```
   ```bash
   sudo a2enmod rewrite headers && sudo apachectl configtest && sudo systemctl reload apache2
   ```
   **Nginx** liest `.htaccess` nie; dort im `server`-Block vor `location ~ \.php$`:
   ```nginx
   location ^~ /speicher/ { deny all; }
   location ^~ /auth/     { deny all; }
   location ~ /\.|\.(sqlite|sqlite-journal|md|log|bak|eml)$ { deny all; }
   ```
4. HTTPS einrichten (z. B. `sudo apt install certbot python3-certbot-apache && sudo certbot --apache`) – ohne HTTPS funktioniert die Anmeldung nicht.
5. **Prüfen** – beide Aufrufe müssen **403** liefern, nicht 200:
   ```bash
   curl -I https://<server>/speicher/benutzer.sqlite
   curl -I https://<server>/auth/config.php
   ```
   Bei HTTP-Fehler 500 steht die Ursache in `/var/log/apache2/error.log` (fehlende PHP-Erweiterung, fehlende Schreibrechte, Tippfehler in `config.php`).

## Sicherung

Die gesamte Benutzerverwaltung steckt in `speicher\benutzer.sqlite`. Diese Datei und `auth\config.php` regelmäßig per FTP sichern. Ohne das unveränderte `geheimnis` aus `config.php` lassen sich die Authenticator-Verknüpfungen nicht mehr lesen. Dann müssten alle Benutzer den Authenticator neu einrichten.

## Hinweis zu den lokalen Dateien

Die Module im lokalen Ordner `E:\Abrechnung-LV` lassen sich weiterhin direkt per Doppelklick öffnen. Den Schutz durch die Anmeldung gibt es nur über den Webspace. Wer nur noch über den Webspace arbeiten soll, braucht lokal nur den Programmordner mit `daten\` und die Projektordner.
