# Änderungen

## Stand 04.12.2026 – Lizenzangabe in den Technischen Programmbeschreibungen

- Technische Programmbeschreibungen LV-Viewer, LV-digBtb, LV-Abrechner und LV-Gutschrift (deutsch und englisch): In „Copyright und Lizenzen“ steht jetzt **GNU AGPL-3.0-or-later** statt „proprietär“.
- Dadurch verschieben sich ab Kapitel 7.3 einzelne Seiten; die Seitenzuordnung für Umschalt+F1 (`lib/lv-barrierefrei.js`) ist angepasst. Programmversionen unverändert.

## Stand 03.12.2026 – Beispieltexte neutral

- LV-Viewer, Abnahmeprotokoll: Vorgabetext nennt den Auftraggeber allgemein („vom Auftraggeber beauftragte Baufirma“); Beispielzeilen, Platzhalter und Branding-Beispiel mit Musterdaten.
- Vorlagen (`vorlagen/`) mit den Musterdaten des Muster-LV.

## Stand 02.12.2026 (3) – Zuschlag Breite AS, Dokumentation mit Muster-LV

- Admin-Bereich des LV-Viewers, Reiter **Asphalt, Schotter, Landwirtschaft**: zusätzlich **Zuschlag Breite AS** (Programmvorgabe 30 cm; Feld `zuschlagAS` im Block `oberflaechen`).
- Alle Bedienungsanleitungen und Technischen Programmbeschreibungen (deutsch und englisch) mit neuen Screenshots aus dem frei erfundenen Muster-LV `MUSTER 2026-1`.
- LV-digBtb englisch: Spaltenkopf „Weitergeleitet“ übersetzt.

## Stand 02.12.2026 (2) – LV-Viewer: Vorgaben Asphalt, Schotter, Landwirtschaft

- Admin-Bereich des LV-Viewers: neuer Reiter **Asphalt, Schotter, Landwirtschaft** mit Anzahl Schnitte, Stärke SD sowie Tiefe und Breite Landwirtschaft (Block `oberflaechen` in `daten/lv-massenermittlung.js`).
- Die Werte belegen die Felder der Massenermittlung beim Start vor; selbst geänderte Felder und Werte aus gespeicherten Projekten bleiben.
- Bedienungsanleitung LV-Viewer: Kapitel 10.3 neu, 10.3–10.7 werden 10.4–10.8 (F1 entsprechend).

## Stand 02.12.2026 – Open Source: GNU AGPL-3.0-or-later

- Urheber: © 2026 Ing. Anton Lerchster. Die LV-Module sind freie Software unter der GNU Affero General Public License, Version 3 oder später.
- Neu: `LICENSE.txt` (Lizenztext) und `THIRD-PARTY-NOTICES.txt` (jsPDF, JSZip, xlsx-js-style, QR Code Generator, Schriften) im Programmordner, am Webspace im Hauptordner und in `app/`.
- Neue Seite **Lizenz und Quellcode** (Webspace `index.php?s=lizenz`, lokal `#lizenz`), verlinkt in jeder Fußzeile; neues Betreiberfeld **Adresse des Quellcodes** (Admin → Impressum).
- Nutzungsbedingungen: regeln nur noch die Nutzung der Installation und schränken die Rechte aus der AGPL nicht ein; Impressum mit Abschnitt „Urheberrecht und Lizenz“ (deutsch und englisch).
- Dateikopf und Fußzeile aller Module: AGPL-Hinweis statt „Alle Rechte vorbehalten“.

## Stand 01.12.2026 – LV-Viewer 5.15.0: Oberfläche L (Landwirtschaft)

- Massenermittlung: neuer Block **„Parameter Landwirtschaft (L)“** unter „Parameter Schotter (S)“ mit Tiefe (Vorgabe 100 cm) und Breite (Vorgabe 50 cm).
- „Nutzungsart → Oberfläche“: neue Auswahl **L – Landwirtschaft**; Landwirtschaft (auch Acker, Wiese, Weide) ist mit L vorbelegt.
- L-Zeilen rechnen mit Tiefe/Breite aus dem L-Block; ergeben die Leitungssysteme mehr, gilt der größere Wert. Positionen wie bei Grün (nur Tiefe und Breite ändern sich).
- Detailergebnisse: Auswahl L je Zeile (Wechsel auf L hebt Tiefe/Breite an, zurück gelten die Standardwerte), Filter „Landwirtschaft“; CSV-Export, Snapshot und Zusammenfassung enthalten L.
- Behoben: Beim Öffnen der Massenermittlung wird die Wiederherstellung ungespeicherter Detailergebnisse wieder angeboten.
- Bedienungsanleitung und Technische Programmbeschreibung LV-Viewer 5.15.0, Pflichtenheft 3.2 (deutsch und englisch).

## Stand 30.11.2026 – Organisationen je E-Mail-Domain

Am Webspace gilt der Zugang jetzt je **Organisation** (Firma mit einer oder mehreren E-Mail-Domains):

- **Organisation beantragen** statt „Zugang beantragen“ (Firmen-E-Mail; Freemail-Adressen und schon vergebene Domains werden abgelehnt).
- Der **Supervisor** (bisheriger Administrator) genehmigt oder lehnt ab und legt **freigegebene Module** und **Höchstzahl der Benutzer** fest (neuer Reiter „Organisationen“; sperren, entsperren, löschen, direkt anlegen).
- Der **Organisations-Administrator** lädt die Anwender per E-Mail ein (Link 7 Tage, nur Einladung, Gäste anderer Domains möglich), vergibt vorhandene Gruppen, sieht nur Benutzer und Protokoll seiner Organisation.
- Bestehende Benutzer werden beim ersten Aufruf nach ihrer Domain in Organisationen eingeordnet.
- Neue Einstellung `org_max_benutzer` in `auth/config.php` (Vorgabe 10). Anleitung, Technische Programmbeschreibung, Lasten- und Pflichtenheft „Startseite und Verwaltung“ (deutsch und englisch) aktualisiert.

## Stand 28.11.2026 (e) – Dokumente ohne Kopfzeile

Alle Dokumente (deutsch und englisch) ohne Kopfzeile und ohne Informationsklasse; Fußzeile einheitlich „Seite x von y *** Titel des Dokuments“. Programm unverändert.

## Stand 28.11.2026 (d) – Dokumentation mit hellen Bildschirmfotos

Alle Bedienungsanleitungen und Technischen Programmbeschreibungen (deutsch und englisch) neu erzeugt; die Bildschirmfotos zeigen die Module jetzt im hellen Modus. Programm unverändert.

## Stand 28.11.2026 (c) – Programmdateien prüfen und selbst erneuern

Meldet ein Modul „Programmdateien fehlen oder sind veraltet“, wirft es die alte Fassung aus Browser-Zwischenspeicher und Offline-Speicher (Service Worker von LV-digBtb mobil) und lädt die Seite einmal neu. Bleibt die Meldung, nennt sie gefundenen und erwarteten Prüfwert (dann liegt am Server noch die alte Datei). Der Service Worker merkt sich `lib/*.js?v=…` nur noch, wenn die Datei diesen Prüfwert trägt.

## Stand 28.11.2026 (b) – Umschalt+F1: Technische Dokumentation

**Umschalt+F1** (bzw. Umschalt+Klick auf „❓ Hilfe“ / „Hilfe“) öffnet in allen Modulen und auf beiden Startseiten die **Technische Programmbeschreibung** beim passenden Kapitel – in der Sprache der Oberfläche (deutsch: `Technische-Programmbeschreibung_<Modul>.pdf`, englisch: `Technical-Description_<Modul>.pdf`). Die Beschreibungen liegen am Webspace in `app/docs/` (nur angemeldet), lokal in `docs/`. „🛠 Technische Dokumentation“ am Startbildschirm des LV-Viewers nutzt denselben Weg. Programmversionen unverändert; Dateiformate 1.38 (Abschnitt 10f).

## Stand 28.11.2026 – Anleitungen im Repository

Das Repository ist privat: Die Bedienungsanleitungen für F1 (deutsch und englisch, mit Bildschirmfotos) sind jetzt **im Repository** – `docs/` (lokal) bzw. `app/docs/` und `assets/hilfe/` (Webspace). Die Zeile `*.pdf` in `.gitignore` entfällt. Programm unverändert gegenüber 27.11.2026 (Abend).

## Stand 27.11.2026 (Abend) – englische Anleitungen, gleiche Programmversionen

**Hilfe (F1) auf Englisch**
- Bei englischer Oberfläche öffnen F1, „❓ Help“, das „?“ in LV-digBtb mobil und der Link „Help“ der Startseite die **englische Bedienungsanleitung** (User Manual) beim selben Kapitel; die Seitenzahlen der englischen PDFs stehen getrennt in `hilfe_seiten.json` (`"en"`). Fehlt die englische Anleitung, öffnet die deutsche.
- LV-Viewer: „🛠 Technical documentation“ öffnet bei englischer Oberfläche die englische Technische Programmbeschreibung.
- Webspace: `auth/hilfe_seiten.php` liefert jetzt `['de' => …, 'en' => …]`; der Link „Hilfe“ trägt `data-de`/`data-en`, `assets/konto.js` wählt beim Klick bzw. F1.
- Neue Dateien (nicht im Repository, mit dem Update-ZIP): `app/docs/User-Manual_LV-*.pdf`, `app/docs/Technical-Description_LV-Viewer.pdf`, `assets/hilfe/User-Manual_LV-Module_Start-Page-Administration.pdf`, lokal `docs/User-Manual_*.pdf`.

**Englische Oberfläche vervollständigt**
- Übersetzt u. a.: Bautagebuch des Auftraggebers (Kopfzeile, Positionen, Anlagen, „Leistung bestätigen“), Wochentage, Tagesbericht-Kurzinfo, „Weiterleitung zurücknehmen“, „Rechnung erstellen“, Standort/Bestellnummer mit „gültig ab“, Hinweise im Admin-Bereich, Kostenaufteilung und Massenermittlung, Einrichtung, „Fast geschafft“, „Link senden“, Gruppen-Hinweise, Modulkarte LV-digBtb (lokal wie Webspace).
- Kurztexte der LV-Positionen (Massenermittlung, Kostenaufteilung, Mengenrechner, Bautagebuch des Auftraggebers, Handy) werden nicht mehr teilweise übersetzt („bis“ → „to“).
- Wörterbuch-Einträge mit Symbol (z. B. „✔ Leistung bestätigen“) gelten auch für den Text ohne Symbol; bei gleich langem Anker gewinnt das genauere Muster.

**Dokumentation** (nicht im Repository): alle Bedienungsanleitungen, Technischen Programmbeschreibungen, Lastenhefte und Pflichtenhefte zusätzlich auf Englisch (`docs\User-Manuals\`, `docs\Technical-Descriptions\`, `docs\Specifications-EN\`); Dateiformate.md Version 1.37 (Abschnitt 10f).

## Stand 27.11.2026 (Nachmittag) – LV-Viewer 5.14.0, LV-digBtb 1.14.0, LV-digBtb mobil 1.4.0, LV-Abrechner 1.15.0, LV-Gutschrift 1.11.0

**Hilfe (F1)**
- In jedem Modul öffnet **F1** bzw. **„❓ Hilfe“** in der Kopfleiste die Bedienungsanleitung beim Kapitel, in dem man gerade arbeitet: offener Dialog (z. B. Mengenrechner, Admin-Bereich mit Register, LV-Einstellungen) vor aktivem Register; feiner nach Leistung, Beleg bzw. Import.
- LV-digBtb mobil: Knopf „?“ rechts oben, Kapitel je Bereich (Erfassen, Leistungen, Tagebuch, Projekt).
- Startseite (Webspace und lokal): Link „Hilfe“ und F1 auf jeder Seite, auch vor der Anmeldung.
- LV-Viewer: „📘 Bedienungsanleitung“ und „🛠 Technische Dokumentation“ am Startbildschirm öffnen die mitgelieferten PDFs (vorher ohne Ziel).
- Neu im Paket: `auth/hilfe_seiten.php` (Seiten der Startseiten-Anleitung). Die Seiten je Kapitel erzeugt beim Bau `make_hilfe.py` aus den PDFs (Dateiformate.md, Abschnitt 10f).
- Die PDFs liegen **nicht im Repository** (Bildschirmfotos mit Projektdaten) – sie kommen mit dem Update-ZIP: `app/docs/`, `assets/hilfe/` bzw. lokal `docs/`.

## Stand 27.11.2026 – LV-Viewer 5.13.0, LV-digBtb 1.13.0, LV-digBtb mobil 1.3.0, LV-Abrechner 1.14.1, LV-Gutschrift 1.10.1

**Bautagebuch für Auftraggeber und Auftragnehmer (LV-digBtb, LV-digBtb mobil)**
- Dokumentation (Tagesberichte, Einträge, Fotos) getrennt für Auftragnehmer (`Bautagebuch_….dbtb`) und Auftraggeber (`Bautagebuch-AG_….dbtb`); fremdes Buch nur lesend.
- Der Auftraggeber bestätigt weitergeleitete Leistungen (mit oder ohne Vorbehalt); die Bestätigung erscheint in LV-Abrechner und LV-Gutschrift auf Leistung und Beleg.
- Art der Leistung ändern (z. B. Teilleistung ↔ Gesamtleistung), solange in Erfassung; Weiterleitung zurücknehmen, solange nicht abgerechnet – der LV-Abrechner erkennt zurückgenommene Leistungen.
- LV-digBtb mobil: Bereich Tagebuch mit Tagesberichten und Notizen; Start im Tagebuch für Auftraggeber.

**Rolle je Gruppe**
- Gruppen tragen die **Rolle im Bautagebuch** (Auftraggeber, Auftragnehmer, frei wählbar). Bestehende Standardgruppen erhalten sie beim ersten Aufruf automatisch.
- Modulkarten der Startseite: Planung, Baustelle, Abrechnung, Prüfung.

**LV-Viewer**
- Werte der Massenermittlung (Leitungen, Trennziegel, Mindestbreiten, zugeordnete LV-Positionen) in `daten\lv-massenermittlung.js` im Programmordner – nie am Webspace; Anzeige und Pflege im Admin-Bereich (`Dateiformate.md` 9a).
- Kostenaufteilung rechnet mit dem Einheitspreis; Hinweistexte nennen die tatsächliche Zahl der LV-Positionen.

**LV-Abrechner, LV-Gutschrift**
- PDF: „Optionsaufschlag xx % (ab TT.MM.JJJJ)“ mit Beginn der gültigen Stufe.
- Dokumentation des Auftragnehmers (Anmerkungen, Fotos, Beilagen) geht über das Datenpaket an LV-Gutschrift und ist dort einsehbar.
- Art selbst erfasster Leistungen ändern.

**Startseite**
- Lange Überschriften in schmalen Karten werden umgebrochen (z. B. „Wiederherstellungscodes“).
- ANLEITUNG.md: PHP ab 8.1; Hinweis auf `lv-massenermittlung.js`.

**Dokumentation** (nicht im Repository, im Projektordner `docs\`): Bedienungsanleitungen je Modul und für Startseite und Verwaltung, Technische Programmbeschreibungen, Lastenheft und Pflichtenheft (gesamt sowie für Startseite und Verwaltung).

## Stand 24.11.2026 – LV-Viewer 5.12.0, LV-digBtb 1.11.0, LV-digBtb mobil 1.1.0, LV-Abrechner 1.11.0, LV-Gutschrift 1.7.0

- **Anmeldung:** Nach E-Mail, Passwort und „Weiter“ steht der Cursor gleich im Feld Bestätigungscode (Webspace und lokal).
- **Positionsdialog** (Doppelklick im Reiter Leistungsverzeichnis, alle Module): Höhe begrenzt, damit Eingabefeld und Knöpfe unten auch mit App-Zoom 75/100/125 % im Fenster bleiben.
- **LV-Gutschrift – LAA-Nr. / Auftragsaufteilung** am Deckblatt je Gutschrift änderbar: Vorgabe aus der Mengen-XML („↺ aus Mengen-XML“), Betrag netto = Anteil am offenen Netto-Betrag der nächsten Gutschrift, Anteile müssen 100 % ergeben; die Gutschrift hält ihre Aufteilung fest (Kontierung im PDF, `<laa-aufteilung geaendert="ja">` in der XML).
- **Telefonnummer der Benutzer:** Pflichtfeld bei „Zugang beantragen“, änderbar unter „Mein Konto“, sichtbar in der Benutzerverwaltung. Die Module setzen sie als Tel.-Nr. neben dem Sachbearbeiter am Deckblatt (statt einer E-Mail-Adresse); die Felder tragen jetzt `autocomplete="tel"` bzw. `"name"`.
- Startseite (Webspace): Stylesheets und Skripte mit Änderungsstand – nach einem Update lädt der Browser sie neu; Hinweis für Administratoren, wenn die Handy-Version am Server fehlt.

## Stand 23.11.2026 (Nachmittag) – LV-digBtb mobil

**Neu: LV-digBtb mobil** (`app/lv-digbtb-mobil_100.html`, Webspace) – Bautagebuch am Smartphone (Android und iPhone)
- Projekt aus ONLV und Mengen-XML (bzw. Datenpaket oder `.dbtb`) am Handy anlegen; Daten bleiben im Gerätespeicher, nicht am Server.
- Mengen als Karten mit Suche und Filter, Zifferntastatur, Mengenrechner, Anmerkung, Fotos mit der Kamera, Video- und Sprachaufnahmen; automatisch gespeichert.
- Zur Abrechnung weiterleiten wie in LV-digBtb (Prüfsumme, Sperre) und das Datenpaket über das Teilen-Menü senden; „Zwischenstand senden“ für die Weiterarbeit am PC.
- Als App installierbar („Zum Startbildschirm hinzufügen“), läuft auch ohne Netz (Service Worker `lv-digbtb-mobil-sw.js`, Manifest `lv-digbtb-mobil.json`, Icons in `app/lib/mobil/`).
- Startseite: QR-Code zum Öffnen am Handy für Benutzer mit Recht LV-digBtb; ANLEITUNG.md Abschnitt 6a, Dateiformate Abschnitt 10e.

## Stand 23.11.2026 – Programmordner nach der Anmeldung, Leistungszeitraum, Hostinganbieter

**Programmordner gleich nach der Anmeldung (Webspace)**
- Die Startseite zeigt die Karte „Programmordner“: einmal „📂 Programmordner verbinden“ bzw. „🔓 Zugriff erlauben“ – danach laden die Module beim Öffnen einer ONLV Abrechnungsverfahren, Optionsaufschlag und Bestellung aus `daten\lv-einstellungen.js` ohne Rückfrage. Gelesen wird nur im Browser, nichts geht an den Server.

**Leistungszeitraum (LV-digBtb, LV-Abrechner, LV-Gutschrift)**
- Schlussleistung, Schlussrechnung und Schlussgutschrift beginnen immer mit dem frühesten „von“ der Teilleistungen (fest) und überschneiden sich daher mit ihnen; „bis“ frühestens am Ende der letzten Teilleistung. Gereiht wird Teil vor Schluss.
- „von“ und „bis“ dürfen nicht in der Zukunft liegen.

**Impressum und Datenschutz**
- Hostinganbieter als Betreiberangabe (Admin → Impressum), Vorgabe easyname GmbH – die Webspace-Version läuft auf jedem Server.
- ANLEITUNG.md: neuer Abschnitt „Betrieb auf einem eigenen Server“ (Ubuntu/Apache, Nginx, Sperren prüfen).

## Stand 21.11.2026 – ohne Planung, Schlussbelege, Kontierung, LV-Einstellungen, Barrierefreiheit

**Neue Versionen:** LV-Viewer 5.11.0 (`lv-viewer_5110.html`), LV-digBtb 1.10.0 (`lv-digbtb_1100.html`), LV-Abrechner 1.10.0 (`lv-abrechner_1100.html`), LV-Gutschrift 1.6.0 (`lv-gutschrift_160.html`).

**Ohne geplantes Leistungsverzeichnis**
- LV-digBtb, LV-Abrechner und LV-Gutschrift starten auch nur mit der ONLV („oder ohne geplantes Leistungsverzeichnis beginnen“; im digBtb auch über „＋ Neue Leistung“): alle Positionen der ONLV, keine Sollmengen, Überschreitungen nicht Pflicht zu dokumentieren, Deckblattdaten frei eingebbar (alle freiwillig).
- `.dbtb`, `.abrv` und Gutschrift-XML tragen `planung="ohne"`; Abrechner bzw. Gutschrift übernehmen solche Dateien auch ohne Mengen-XML.

**LV-Einstellungen zuverlässig laden**
- Bei jedem Laden einer ONLV frisch aus `daten\lv-einstellungen.js` im Programmordner (lokal oder im Netzwerk, nie am Webspace); fehlt sie, Rückfrage bzw. Balken „📂 Programmordner verbinden“.
- LV-Abrechner und LV-Gutschrift erstellen ohne LV-Einstellungen bzw. ohne passende Regel keinen Beleg; der Viewer fragt bei „Daten WFM“ nach. Der verwendete Stand steht als `einstellungen-stand` in der XML.
- Neue Spalte **Standort** (zweistelliges Kürzel der Betriebsstelle); LV-Viewer: Programmordner im Admin-Bereich wählbar.

**Rechnung und Gutschrift**
- Gutschriftnummer nach Muster `{lieferantennr}{standort}{jj}{nr:4}` (z. B. `400123KL260001`), Zähler je Kombination; Dateiname = Nummer.
- Schlussrechnung/-gutschrift: je Position „Summe TR/TG“, „Schluss“, „gesamt“; Abzug der Teilbelege brutto und Aufstellung Netto | USt | Brutto.
- Kontierung (Auftragsnummer, Anteil, Betrag netto) neben den Summen; Zahlungsbedingungen aus den Firmendaten und Grußformel mit der ausstellenden Firma.

**LV-digBtb**
- Leistungen heißen Teilleistung, Schlussleistung, Gesamtleistung (unabhängig vom Verfahren).

**Startseite, Webspace**
- Seite „Proof of Concept“ (Ablaufgrafik der Module, DE/EN) in der Fußzeile; Hintergrund-Lageplan mit 20-kV-, 1-kV- und LWL-Trasse.

**Barrierefreiheit**
- Kontraste der neuen Schaltflächen (≥ 4,5 : 1), Menü „＋ Neue Leistung“ mit Tastatur (Pfeile, Esc, Fokus zurück) und `aria-expanded`, Hinweisbalken als `role="alert"`; axe-Prüfung der neuen Ansichten ohne Befund.

**Technik**
- Gemeinsamer Programmcode in `lib/lv-*.js` ausgelagert (Module rund 280 KB kleiner); beim Update den Ordner `lib` vollständig übernehmen – ein Modul meldet fehlende oder veraltete Dateien.

## Stand 17.11.2026 – Datenpakete, Projektordner, Optionsaufschlag, Bestellnummer

**Datenpakete (Austausch zwischen den Modulen)**
- „Daten WFM“ (Viewer), „Zur Abrechnung weiterleiten“ (digBtb), „Abrechnung (.abrv) erstellen“ / „Rechnung erstellen“ (Abrechner) und „Gutschrift erstellen“ (Gutschrift) legen zusätzlich ein ZIP mit `manifest.json` (Prüfsummen) im Projektordner unter `Austausch\` ab.
- Inhalt: Viewer PDF + Mengen-XML; digBtb Mengen-XML + `.dbtb` + Anlagen der Leistung; Abrechner (GS) Mengen-XML + `.abrv` + PDF-Aufstellung + Dokumentation; Rechnung bzw. Gutschrift die erzeugten Belege + Dokumentation. Nie im Paket: ONLV, `.lvabr`, `.lvgs`.
- Paketname nach Projektkennung des Auftraggebers: `Austausch_<Art>_<BM-Nr>_<PE-Nr>_<Baulos>[_<Beleg>]_<Zeit>.zip`.
- Laden per Drag & Drop auf das Modul (auf dem Startbildschirm zusammen mit der ONLV): Prüfsummen und Projektkennung werden geprüft, die Dateien im Projektordner abgelegt und in der richtigen Reihenfolge geladen.
- Mengen-XML aus einem anderen LV (z. B. neuer Auftragnehmer mit eigener ONLV): nur Hinweis statt Rückfrage.

**Projektordner für alle Module**
- Einmal gewählt, übernehmen die anderen Module den Projektordner automatisch für dasselbe Projekt (LV-Code bzw. BM-Nr./PE-Nr./Baulos); sonst Hinweis mit Auswahl der zuletzt verwendeten Ordner.

**LV-Einstellungen**
- Spalte „gültig ab“: Optionsaufschlag je Stichtag gestaffelt, „＋“ legt die nächste Stufe an. Abgerechnet wird mit dem Wert, der zu Beginn der ersten Leistung gilt – bis zur Schlussabrechnung; der LV-Viewer zeigt den heute gültigen Wert.
- Spalte „Bestellnummer“ (statt „Notiz“; vorhandene Notizen bleiben erhalten): **Pflicht auf Rechnung und Gutschrift**, optional in der `.abrv`; im Beleg-PDF und als `bestellnr` in XML/`.abrv`.
- Lieferantennummer: bei Rechnung und `.abrv` optional (bisher Pflicht), auf der Gutschrift Pflicht.

**LV-digBtb**
- Bautagebuch: Knöpfe „Sollmengen übernehmen“ und „Offene Sollmengen übernehmen“ (Soll minus bisherige Leistungen).

**Englisch**
- Übersetzungen ergänzt: LV-Status (Created / Released / …), Deckblatt-Bestätigung, Vorgabetext Abnahmeprotokoll, KI-Analyse der Massenermittlung, LV-Einstellungen, Meldungen in LV-Gutschrift.

## Stand 15.11.2026 (c) – Korrekturen Sprachumschaltung

- Offene Tabs und Fenster (Startseite, weitere Module) sowie mit „Zurück“ aufgerufene Seiten übernehmen eine Sprachumschaltung sofort.
- Impressum, Datenschutz, Nutzungsbedingungen, Barrierefreiheit (Webspace): Seite stellt sich ohne manuelles Aktualisieren auf die gewählte Sprache ein, auch bei veraltetem Cookie oder zwischengespeicherter Seite.
- Impressum: neues Feld „Unternehmensgegenstand auf Englisch“ für die englische Fassung (leer = deutscher Text).
- Module: doppelter Sprachknopf im Kopfbereich entfernt; PDF/Excel-Sprachauswahl mit richtiger Beschriftung für Bildschirmleser.

## Stand 15.11.2026 (b) – LV-Viewer 5.15.0 · LV-digBtb 1.14.0 · LV-digBtb mobil 1.4.0 · LV-Abrechner 1.15.0 · LV-Gutschrift 1.11.0

**Deutsch / Englisch (British English)**
- Schalter DE/EN in allen vier Modulen, auf Start-, Anmelde- und Admin-Seiten; Wahl bleibt gespeichert, ohne Wahl gilt die Browsersprache.
- Fachbegriffe nach Glossar (`docs/` bzw. Projekt: Glossar-DE-EN), z. B. Bill of Quantities, Employer, Change Order, Billing Period Entry, Self-Billing Invoice.
- PDF und Excel: Ausgabesprache im Kopf jedes Moduls wählbar („wie Oberfläche“, Deutsch, English).
- E-Mails im Webspace in der Sprache des Empfängers (Spalte `sprache` wird automatisch ergänzt).
- Rechtstexte zusätzlich als unverbindliche englische Übersetzung; es gilt die deutsche Fassung.
- LV-Inhalte, XML-Formate, Dateinamen sowie Zahlen- und Datumsformat bleiben unverändert.

## Stand 15.11.2026 – Auftragsverarbeitung

- Datenschutzerklärung und Impressum (Webspace): Hinweis auf den abgeschlossenen Auftragsverarbeitungsvertrag mit dem Hoster (Art. 28 DSGVO).

## Stand 14.11.2026 (b) – Barrierefreiheit

**Barrierefreiheit (WCAG 2.1 AA)**
- Alle Bedienelemente mit der Tastatur erreichbar, gut sichtbarer Fokusrahmen, Sprunglink „Zum Inhalt springen“.
- LV-Liste: Gruppen und Kurztexte als Schalter (Enter/Leertaste, ←/→ auf- und zuklappen), ↑/↓ springt in Mengenfeldern zur vorigen/nächsten Position, F4 öffnet den Mengenrechner, Alt+Enter die Position im Detail.
- Dialoge: Fokus springt hinein und bleibt dort, Esc schließt, danach Rückkehr zum Ausgangsfeld.
- Eingabefelder mit Namen für Screenreader (z. B. „Menge 01.02.03A Kurztext“), Tabellenköpfe ausgezeichnet, Meldungen werden vorgelesen.
- Kontraste in Hell und Dunkel mindestens 4,5 : 1, Links unterstrichen, Animationen aus bei „Bewegung reduzieren“.
- Neue Seite **Erklärung zur Barrierefreiheit** mit allen Tastenkürzeln, verlinkt in der Fußzeile.

## Stand 14.11.2026 – LV-Viewer 5.6.0 · LV-digBtb 1.5.0 · LV-Abrechner 1.5.0 · LV-Gutschrift 1.1.0

**Neu**
- **LV-Gutschrift** (Auftraggeber): Abrechnungen (.abrv) des Auftragnehmers importieren, Mengen prüfen und ändern (Begründung Pflicht), Teil-, Schluss- oder Gesamtgutschrift mit 20 % USt als PDF; bei Schluss- und Gesamtgutschrift zusätzlich `Gutschrift_<Nr>.xml`. Stammdaten des Auftraggebers und der Auftragnehmer (UID, Lieferantennummer, IBAN) im Admin-Bereich.
- **LV-Abrechner**: Leistungen auch ohne Bautagebuch erfassen, geplante Mengen aus der Leistungsverzeichnis.xml übernehmen, Bautagebuch-Mengen mit Begründung ändern.
- **Mengenrechner** (L × B × T) vor jedem Mengenfeld in LV-digBtb und LV-Abrechner.
- **LV-Viewer, Soll-Ist**: Ist-Mengen aus der XML einer Schlussrechnung/Rechnung bzw. Schlussgutschrift/Gutschrift übernehmen; Eingabe von Hand bleibt.
- **Bericht** (Deckblatt-PDF und Excel): geplante LV-Mengen, digitales Bautagebuch und Abrechnung mit Einheitspreis und Menge × EP; der Knopf „Daten WFM“ im Abrechner entfällt.
- **Lizenz** zentral in `daten/lizenz.js` statt in jedem Modul; Anzeige in allen Fußzeilen.
- **Impressum, Datenschutzerklärung, Nutzungsbedingungen**, verlinkt in Anmeldung, Zugangsantrag (Zustimmung Pflicht) und Fußzeile; Betreiberdaten unter Admin → Impressum.

**Geändert**
- Bezeichnungen je Abrechnungsverfahren: Teilrechnung / Schlussrechnung / Rechnung bzw. Teilgutschrift / Schlussgutschrift / Gutschrift (statt Teil-, Schluss-, Gesamtleistung).
- Berechnung: Teilbelege nur mit den Mengen dieser Leistung, ohne Abzug; erst der Schlussbeleg ist kumulativ abzüglich aller Teilbelege.
- Mengen in PDF und Excel immer mit drei Kommastellen; Zahlen in den PDFs bündig (Tausendertrennung), Summen ohne €.
- Datumsfelder im dunklen Design gut sichtbar; Lieferantennummer-Hinweis nur bei geladenem LV.
- Webspace: Sicherheitsprotokoll löscht IP-Adressen nach 90 und Einträge nach 365 Tagen.
