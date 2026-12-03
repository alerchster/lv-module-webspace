# LV-Module – Dateiformate und Datenfluss

Stand: 02.12.2026 · Version 1.40 (Entwurf) · gilt für LV-Viewer, LV-digBtb, LV-Abrechner und LV-Gutschrift

Dieses Dokument legt fest, welche Dateien zwischen den Modulen wandern und wie sie aufgebaut sind. Alle Module richten sich danach. Beispieldateien liegen im Ordner `beispiele/`; sie gehören zum frei erfundenen Muster-LV `testdata/Muster-LV.onlv` (LV-Code `MUSTER 2026-1`), werden von `muster/make_beispiele.py` erzeugt und stimmen rechnerisch (Prüfsummen, Beträge).

---

## 1. Überblick

| Rolle | Modul | lädt | erzeugt |
|---|---|---|---|
| Auftraggeber / Planer | LV-Viewer | ONLV | neutrale XML (`.xml`), bei „Daten WFM“ zusätzlich `Leistungsverzeichnis.xls`, `.pdf` und `.xml` |
| Auftragnehmer / Baustelle | LV-digBtb | ONLV des Auftragnehmers, neutrale XML, `.dbtb`, Bestätigung | Bautagebuch `.dbtb` (Leistungen und Dokumentation) |
| Auftraggeber / Baustelle | LV-digBtb | eigene ONLV, `.dbtb` bzw. Datenpaket des Auftragnehmers | eigenes Bautagebuch `Bautagebuch-AG_….dbtb` (nur Dokumentation), Bestätigung `Bestaetigung_….xml` |
| Auftragnehmer / Abrechnung | LV-Abrechner | ONLV des Auftragnehmers, neutrale XML, `.dbtb` (optional) | Rechnung (`.pdf` + `.xml`) oder Abrechnung `.abrv` (+ `.pdf`), Vermerk in der `.dbtb` |
| Auftraggeber / Prüfung | LV-Gutschrift | eigene ONLV, neutrale XML, `.abrv` | Gutschrift (`.pdf`), Bearbeitungsstand `.lvgs` |

Ablauf in Kurzform:

1. Der Planer erzeugt im LV-Viewer die **neutrale XML**: Positionen mit geplanten Mengen (Soll) und Deckblattdaten.
2. Im LV-digBtb führt der Auftragnehmer das **Bautagebuch**. Jede Leistung (Teil-, Schluss- oder Gesamtleistung) hat einen eigenen Leistungszeitraum. „Zur Abrechnung weiterleiten“ schreibt die `.dbtb`.
3. Der LV-Abrechner importiert die `.dbtb` und erzeugt für die weitergeleitete Leistung
   - bei Abrechnungsverfahren **GS** (Gutschrift) die Datei **`.abrv`** und eine Abrechnungsaufstellung als PDF, **keine Rechnung**;
   - sonst eine **Rechnung** als PDF und XML.
4. Danach vermerkt der Abrechner die Abrechnung in der `.dbtb`. Die Leistung ist damit endgültig gesperrt.
5. Der Auftraggeber kann eine weitergeleitete Leistung in seinem LV-digBtb **bestätigen** (derzeit freiwillig, Abschnitt 5.7). Die Bestätigung geht als Datenpaket an den Auftragnehmer und erscheint im Abrechner, in der Gutschrift und auf dem Beleg.
6. Unabhängig davon führen Auftraggeber und Auftragnehmer im LV-digBtb ihre **Dokumentation** (Tagesberichte, Einträge, Fotos) – auch ganz ohne Leistungserfassung (Abschnitt 5.6).
7. Ohne Bautagebuch erfasst der Abrechner die Leistung selbst (Abschnitt 6.4). Die Mengen werden je Position eingetragen oder als geplante Mengen aus der neutralen XML übernommen. Mengen aus dem Bautagebuch kann der Abrechner für die Abrechnung ändern, mit Begründung; die `.dbtb` bleibt dabei unverändert.

---

## 2. Ordnerstruktur

Alle Module arbeiten im selben gemeinsamen Ordner (z. B. Netzlaufwerk).

```
E:\Abrechnung-LV\                 Programmordner
  lv-viewer_xxx.html
  lv-digbtb_xxx.html
  lv-abrechner_xxx.html
  lib\                            Programmbibliotheken (xlsx, jszip, jspdf, Schriften)
  daten\                          eure Stammdaten – bei Programm-Updates nie überschrieben
    firmendaten.js                Firmen, Bankverbindung, UID, Nummernkreise (Abschnitt 7)
    nummernkreise.json            Zähler für Rechnungs- und Abrechnungsnummern (Abschnitt 8)
    lv-einstellungen.js           Optionsaufschlag und Abrechnungsverfahren (Abschnitt 9)
    lv-massenermittlung.js        Werte der Massenermittlung im LV-Viewer (Abschnitt 9a, optional)
    admin.js                      Prüfwert des Admin-Passworts (Abschnitt 10)
  Projekte\<Projekt>\             je Projekt: .onlv, .xml, .dbtb, .lvabr, Rechnungen
    Anlagen\T1\, Anlagen\Schluss\ … Fotos und Beilagen je Leistung (Abschnitt 5.5)
    Anlagen\Tagebuch_<Datum>\     Fotos und Beilagen der Dokumentation (Abschnitt 5.6)
    Austausch\                    erzeugte Datenpakete (Abschnitt 10d)
```

Die Stammdaten liegen in `daten\` statt in `lib\`. So kann `lib\` bei einem Update komplett ersetzt werden, ohne Firmendaten oder Zählerstände zu verlieren.

**Voraussetzung für Rechnung und Rückschreiben:** Chrome oder Edge mit Ordnerzugriff (File System Access). Der Abrechner fragt einmal nach dem Programmordner (für den Zähler) und je Projekt nach dem Projektordner (für die `.dbtb`). Ohne diesen Zugriff, z. B. in Firefox, lassen sich keine Belege erstellen.

---

## 3. Allgemeine Regeln für alle Formate

- **Kodierung:** UTF-8, XML-Deklaration `<?xml version="1.0" encoding="UTF-8"?>`.
- **Zahlen:** Punkt als Dezimaltrenner, keine Tausendertrennzeichen. Mengen höchstens 3, Beträge genau 2 Nachkommastellen.
- **Mengen-Normalform** (für Prüfsummen): auf 3 Stellen gerundet, ohne nachgestellte Nullen, ohne Exponent. Beispiele: `1014.48`, `5.5`, `200`.
- **Datum:** `JJJJ-MM-TT`. Zeitpunkte: ISO 8601 mit Zeitzone, z. B. `2026-05-02T09:30:00+02:00`.
- **Positionsnummer** (`nr`) ist der Schlüssel zwischen allen Dateien und muss exakt der ONLV entsprechen.
- **Versionen:** Jedes Format trägt `version="…"`. Leser ignorieren unbekannte Elemente und Attribute, damit spätere Ergänzungen ältere Module nicht brechen. Eine höhere **Hauptversion**, die ein Modul nicht kennt, wird mit Hinweis abgelehnt.
- **Prüfsummen:** SHA-256, hexadezimal in Kleinbuchstaben.

---

## 4. Neutrale XML (`lv-mengen` Version 2.0)

Erzeugt vom LV-Viewer, sowohl als Mengendatei als auch als `Leistungsverzeichnis.xml` bei „Daten WFM“. Sie enthält **nur** Positionen, Bezeichnung, Einheit und geplante Mengen sowie die Deckblattdaten. **Nicht** enthalten: eingebettetes LV, Preise, Beträge, Historie, Programmname, Dateiname der Planungs-ONLV (er kann den Anbieter verraten).

Beispiel: `beispiele/LV-Mengen_MUSTER-2026-1_Musterdorf-Nord.xml`

```xml
<lv-mengen version="2.0">
  <kopf>
    <lvcode>MUSTER 2026-1</lvcode>
    <lvbezeichnung>Strom und Glasfaser Musterdorf – Los 1 (Muster-LV)</lvbezeichnung>
    <erstellt>2026-02-20</erstellt>
  </kopf>
  <deckblatt>
    <titel>…</titel> <plannr/> <baulos/> <kuenette/> <bmnr/> <pe/> <lvstatus>FREI</lvstatus>
    <sb-planung/> <tel-planung/> <sb-montage/> <tel-montage/> <arbeitsbeginn/> <fertig/>
    <laa-aufteilung>
      <laa nr="7100012345" bez="Strom" pct="60" betrag="28573.81"/>
    </laa-aufteilung>
  </deckblatt>
  <positionen>
    <position nr="01.02.20.01.B" ein="m" menge="1014.48" sw="Asphalt schneiden, Dicke bis 10 cm"/>
    <position nr="N.01" ein="m" menge="40" sw="Zusatz Kabelschutz" nachtrag="ja"/>
  </positionen>
</lv-mengen>
```

| Element / Attribut | Pflicht | Inhalt |
|---|---|---|
| `kopf/lvcode` | ja | LV-Code, zur Prüfung gegen die ONLV des Auftragnehmers |
| `kopf/lvbezeichnung`, `kopf/erstellt` | nein | Anzeige |
| `deckblatt/*` | ja | wie bisher, einschließlich `arbeitsbeginn` und `fertig` (Datum); leere Felder als leeres Element |
| `laa` | nein | LAA-Aufteilung des Auftraggebers |
| `position/@nr`, `@menge` | ja | Positionsnummer und geplante Menge (Soll) |
| `position/@ein`, `@sw` | ja | Einheit und Kurztext, zur Kontrolle und für fehlende Positionen |
| `position/@nachtrag` | nein | `ja` bei einer Nachtragsposition, die der Planer im LV-Viewer angelegt hat. Sie steht nicht in der ONLV und kommt beim Auftragnehmer in die Abweichungsliste. |

Nur Positionen mit einer Menge größer 0 werden geschrieben.

**Einlesen** (LV-Viewer, LV-digBtb und LV-Abrechner): Die ONLV muss vorher geladen sein. Nur Mengen zu Positionen, die in der geladenen ONLV vorkommen, werden übernommen. Alle anderen werden in der Abweichungsliste dokumentiert. Zusätzlich dokumentiert: abweichende Einheit, ungültige Menge, doppelte Position. **Version 1.0** (bisheriges Format des Viewers) wird weiterhin gelesen; eingebettetes LV, Ist-Mengen, Nachträge und Historie darin werden ignoriert.

---

## 5. Bautagebuch (`.dbtb`, `lv-bautagebuch` Version 1.0)

Die `.dbtb` ist **die eine Datei des Bautagebuchs** eines Projekts. LV-digBtb speichert darin auch den Zwischenstand, und der Abrechner vermerkt darin die Abrechnung. Sie enthält keine Preise und kein LV.

**Dateiname:** `Bautagebuch_<LV-Code>_<Baulos>.dbtb`, gleichbleibend für das ganze Projekt (Zeichen, die Windows nicht erlaubt, werden durch `-` ersetzt). Das Bautagebuch des Auftraggebers heißt `Bautagebuch-AG_<LV-Code>_<Baulos>.dbtb` (getrennte Bücher, Abschnitt 5.6).

**Ohne geplantes Leistungsverzeichnis:** Wurde das Bautagebuch ohne Mengen-XML begonnen („ohne geplantes Leistungsverzeichnis beginnen“), trägt das Wurzelelement `planung="ohne"`. Dann ist `<soll>` leer, alle Mengenpositionen der ONLV sind erfassbar, eine Überschreitung muss nicht dokumentiert werden (Anmerkung freiwillig), und die Felder in `<deckblatt>` (z. B. `baulos`, `bmnr`, `pe`, `sb-planung`) stammen aus der eigenen Eingabe am Deckblatt – alle freiwillig. Der LV-Abrechner übernimmt eine solche `.dbtb` auch ohne Mengen-XML und arbeitet dann ebenfalls ohne Planung.

Beispiel: `beispiele/Bautagebuch_MUSTER-2026-1_Musterdorf-Nord.dbtb` mit Teilleistung 1 (abgerechnet), Teilleistung 2 (weitergeleitet) und Schlussleistung (in Erfassung).

```xml
<lv-bautagebuch version="1.0" id="5b6e2d90-…" stand="9" geaendert="2026-05-29T16:40:00+02:00">
  <kopf>
    <lvcode>MUSTER 2026-1</lvcode>
    <lvbezeichnung>…</lvbezeichnung>
    <soll-quelle>LV-Mengen_MUSTER-2026-1_Musterdorf-Nord.xml</soll-quelle>
    <sb-bautagebuch>Peter Polier</sb-bautagebuch>
    <tel-bautagebuch>…</tel-bautagebuch>
    <rolle>AN</rolle>                       <!-- AN = Auftragnehmer, AG = Auftraggeber (5.6) -->
  </kopf>
  <deckblatt>… wie neutrale XML …</deckblatt>
  <soll>
    <position nr="01.02.20.01.B" ein="m" menge="1014.48" sw="…"/>
  </soll>
  <abweichungen>
    <abweichung nr="99.99.99.99" menge="7.5" ein="m" sw="…" grund="Position nicht im LV" quelle="…xml"/>
  </abweichungen>
  <leistungen>
    <leistung id="3f2c8a1e-…" art="teil" nr="1" von="2026-03-02" bis="2026-03-31"
              status="abgerechnet" pruefsumme="3e0157ca…">
      <weitergeleitet am="2026-04-01T08:15:00+02:00" von="Peter Polier"/>
      <abrechnung verfahren="GS" belegnr="AB-2026-S1-00007" datum="2026-04-03" netto="19048.67"
                  am="2026-04-03T14:02:00+02:00" von="Maria Muster"/>
      <bestaetigung ergebnis="bestaetigt" am="2026-04-02T10:20:00+02:00" name="Anna Prüfer" firma="Stadt" rolle="AG"></bestaetigung>
      <menge nr="01.02.20.01.B" menge="405.79"/>
    </leistung>
  </leistungen>
  <tagebuch>…</tagebuch>                    <!-- Dokumentation (5.6), optional -->
  <historie>
    <aenderung ts="…" user="Peter Polier" src="bautagebuch" nr="01.02.20.01.B" alt="" neu="405.79" leistung="T1"/>
  </historie>
</lv-bautagebuch>
```

### 5.1 Kopf

| Attribut | Inhalt |
|---|---|
| `id` | eindeutige Kennung des Bautagebuchs (UUID), beim Anlegen vergeben, danach unverändert |
| `stand` | wird bei jedem Speichern um 1 erhöht (von LV-digBtb und LV-Abrechner) |
| `geaendert` | Zeitpunkt des letzten Speicherns |

Das Soll wird aus der neutralen XML **unverändert kopiert** (auch Nachträge und Positionen, die nicht im LV stehen), damit die `.dbtb` ohne sie vollständig ist. `deckblatt` enthält alle Deckblattfelder der XML einschließlich LAA-Aufteilung.

`historie` ist optional und enthält die Änderungshistorie des Bautagebuchs (Soll-Import und Mengen je Leistung, `leistung` = Kurzbezeichnung wie `T1`, `Schluss`, `Gesamt`). Der LV-Abrechner übernimmt sie nicht in Rechnung oder `.abrv`.

### 5.2 Leistungen

| Attribut | Werte | Inhalt |
|---|---|---|
| `id` | UUID | eindeutig, unveränderlich |
| `art` | `teil`, `schluss`, `gesamt` | Teil-, Schluss- oder Gesamtleistung |
| `nr` | 1, 2, … | nur bei `teil`: fortlaufende Nummer |
| `von`, `bis` | Datum | Leistungszeitraum, beim Weiterleiten Pflicht |
| `status` | `erfassung`, `weitergeleitet`, `abgerechnet` | siehe unten |
| `pruefsumme` | SHA-256 | ab `weitergeleitet` Pflicht |

`<menge nr menge>`: die **in diesem Zeitraum** erbrachte Menge je Position (nicht kumuliert). Positionen ohne Leistung werden weggelassen. Optional mit Anmerkung und Anlagen (Abschnitt 5.5).

**Status und Sperre**

| Status | gesetzt von | bearbeitbar |
|---|---|---|
| `erfassung` | LV-digBtb | ja |
| `weitergeleitet` | LV-digBtb, Button „Zur Abrechnung weiterleiten“ | nein (Weiterleitung zurücknehmbar, siehe unten) |
| `abgerechnet` | LV-Abrechner, nach erzeugtem Beleg | nein |

**Regeln**

- Höchstens **eine** Leistung ist in `erfassung`. Eine neue Leistung ist erst möglich, wenn alle bisherigen weitergeleitet sind.
- Teilleistungen werden lückenlos nummeriert.
- Nach einer `schluss`-Leistung ist keine weitere Leistung möglich.
- Eine `gesamt`-Leistung ist nur möglich, wenn es keine andere Leistung gibt. Sie schließt das Bautagebuch ebenfalls ab.
- Teilleistungen dürfen sich nicht überschneiden, und `von` darf nicht nach `bis` liegen. `von` und `bis` dürfen nicht in der Zukunft liegen (spätestens heute).
- Die **Schlussleistung** beginnt immer mit dem frühesten `von` der Teilleistungen (fest, nicht änderbar) und überschneidet sich daher mit allen Teilleistungen; ihr `bis` liegt frühestens am Ende der letzten Teilleistung. Dasselbe gilt für Schlussleistungen, die im LV-Abrechner oder in LV-Gutschrift erfasst werden, und damit für Schlussrechnung, Schlussabrechnung und Schlussgutschrift (`<leistung von>` im Beleg = frühestes `von` der Teilleistungen). Gereiht wird nach Teilleistungen (nach Beginn), die Schluss- bzw. Gesamtleistung kommt immer zuletzt.
- Der Abrechner rechnet Leistungen nur in ihrer Reihenfolge ab: Teilleistung 2 erst nach Teilleistung 1.
- **Art ändern:** Die Leistung in Erfassung kann umgestellt werden („Art ändern …“): Teil ↔ Schluss (wenn es frühere Teilleistungen gibt) bzw. Teil ↔ Gesamt (wenn es die einzige Leistung ist). Teil wird dabei fortlaufend nummeriert; bei Schluss wird `von` auf den Beginn der ersten Teilleistung gesetzt, bei Schluss → Teil auf den Tag nach dem Ende der letzten Leistung (prüfen). Mengen, Anmerkungen und Anlagen bleiben; die Anlagen werden in den Ordner der neuen Art verschoben (`Anlagen/T3` → `Anlagen/Schluss`). Eintrag in der Historie (`nr="Leistungsart"`).
- **Weiterleitung zurücknehmen:** nur für die letzte Leistung und nur, solange sie nicht abgerechnet ist. LV-digBtb liest dazu die `.dbtb` im Projektordner neu; steht dort schon der Vermerk der Abrechnung, wird abgelehnt. Danach `status="erfassung"`, Prüfsumme, `<weitergeleitet>` und eine Bestätigung des Auftraggebers entfallen; Eintrag in der Historie (`nr="Weiterleitung"`). Ein schon verschicktes Datenpaket ist damit überholt. Der LV-Abrechner liest die `.dbtb` vor dem Beleg neu und erstellt keinen Beleg, wenn die Weiterleitung dort zurückgenommen oder die Leistung neu weitergeleitet wurde (andere Prüfsumme).

### 5.3 Prüfsumme je Leistung

Sie stellt sicher, dass eine weitergeleitete Leistung nachträglich nicht unbemerkt geändert wurde. Berechnet als SHA-256 über diesen Text (UTF-8, Zeilen mit `\n` getrennt, ohne abschließenden Zeilenumbruch):

```
<art>|<nr>|<von>|<bis>
<positionsnummer>|<menge in Normalform>     ← je Position, sortiert nach Positionsnummer
```

Sortiert wird nur nach der Positionsnummer, Zeichen für Zeichen nach Zeichencode; bei gleichem Anfang kommt die kürzere Nummer zuerst (`01.13.20.07` vor `01.13.20.07.A`). Nicht die ganze Zeile sortieren, sonst entsteht bei solchen Nummern eine andere Reihenfolge.

Bei `schluss` und `gesamt` bleibt `<nr>` leer. Stimmt die Prüfsumme beim Import nicht, lehnt der Abrechner die Leistung ab.

### 5.4 Zusammenführen beim Speichern

Beide Module schreiben dieselbe Datei. Damit keine Änderung verloren geht, **liest jedes Modul die Datei unmittelbar vor dem Schreiben neu ein**. Ist dort `stand` höher als beim Laden, wird feldweise zusammengeführt:

| Daten | gehören | Regel |
|---|---|---|
| Mengen und Zeitraum einer Leistung in `erfassung`, neue Leistungen, Kopf, Soll, Abweichungen | LV-digBtb | Stand von LV-digBtb gilt |
| `status="abgerechnet"` und `<abrechnung>` | LV-Abrechner | bleiben immer erhalten |
| Weitergeleitete Leistungen | niemand | unveränderlich; weicht die Prüfsumme ab, Abbruch mit Hinweis |
| `<bestaetigung>` einer Leistung | Auftraggeber (über LV-digBtb des AN übernommen) | bleibt erhalten, wenn die Prüfsumme gleich ist |
| `<tagebuch>`: Tagesberichte und Einträge | LV-digBtb | je `id` zusammengeführt; die jüngere Fassung (`geaendert`) bzw. die abgeschlossene gewinnt, neue Einträge kommen dazu |

Der Abrechner speichert zusätzlich in seiner `.lvabr`, welche Leistungen er abgerechnet hat. Kommt eine `.dbtb` ohne den Vermerk zurück (z. B. eine ältere Kopie), erkennt er die bereits abgerechneten Leistungen trotzdem über `id` und `pruefsumme` und rechnet nichts doppelt ab.

### 5.5 Anmerkung, Fotodokumentation, Beilagen, Video- und Sprachaufnahmen

Je erfasster Menge kann LV-digBtb eine Anmerkung, Fotos, Beilagen (z. B. Lieferscheine, Messprotokolle) sowie Video- und Sprachaufnahmen festhalten. Die Anmerkung steht in der `.dbtb`, die Dateien liegen im **Projektordner** neben der `.dbtb`:

```
Projekte\<Projekt>\
  Bautagebuch_MUSTER-2026-1_Musterdorf-Nord.dbtb
  Anlagen\T1\01.02.20.01.B_01_IMG-2041.jpg
  Anlagen\T1\01.02.20.01.B_02_Lieferschein-4711.pdf
  Anlagen\T1\01.02.20.01.B_03_Video-2026-11-17-1521.mp4
  Anlagen\T1\01.02.20.01.B_03_Video-2026-11-17-1521_standbild.jpg
  Anlagen\T1\01.02.20.01.B_04_Sprachaufnahme-2026-11-17-1523.m4a
```

```xml
<menge nr="01.02.20.01.B" menge="15">
  <anmerkung>Künette händisch wegen Leitungsbestand</anmerkung>
  <anlage art="foto" datei="Anlagen/T1/01.02.20.01.B_01_IMG-2041.jpg" name="IMG 2041.png"
          groesse="54126" sha256="…" am="2026-11-03T09:12:40+01:00" typ="image/jpeg"/>
  <anlage art="beilage" datei="Anlagen/T1/01.02.20.01.B_02_Lieferschein-4711.pdf" name="Lieferschein 4711.pdf" …/>
  <anlage art="video" datei="Anlagen/T1/01.02.20.01.B_03_Video-2026-11-17-1521.mp4" name="Video 2026-11-17 1521.mp4" …
          typ="video/mp4" dauer="42.5" standbild="Anlagen/T1/01.02.20.01.B_03_Video-2026-11-17-1521_standbild.jpg"/>
  <anlage art="audio" datei="Anlagen/T1/01.02.20.01.B_04_Sprachaufnahme-2026-11-17-1523.m4a" … typ="audio/mp4" dauer="18"/>
</menge>
```

| Attribut | Inhalt |
|---|---|
| `art` | `foto`, `beilage`, `video` oder `audio` (Sprachaufnahme) |
| `datei` | Pfad relativ zum Projektordner, mit `/` getrennt. Ordner je Leistung: `T1`, `T2` …, `Schluss`, `Gesamt` |
| `name` | ursprünglicher Dateiname |
| `groesse`, `sha256` | Größe und Prüfsumme der abgelegten Datei; zeigt, ob sie später ersetzt wurde |
| `am`, `typ` | Zeitpunkt der Ablage, MIME-Typ |
| `dauer` | nur `video`/`audio`: Länge in Sekunden (`0` = unbekannt) |
| `standbild` | nur `video`, optional: JPEG-Standbild (max. 640 px) für Vorschau und Dokumentations-PDF |

- **Dateiname:** `<Positionsnummer>_<laufende Nummer>_<ursprünglicher Name>`; so gehört die Datei auch im Explorer eindeutig zur Position.
- **Fotos** werden beim Ablegen auf höchstens 2000 px Kantenlänge verkleinert und als JPEG gespeichert. Kleine JPEG-Fotos bleiben unverändert. Beilagen bleiben immer unverändert.
- **Video- und Sprachaufnahmen:** direkt im Modul mit Kamera bzw. Mikrofon aufnehmen (Video 720p, bevorzugt MP4, sonst WebM; Sprache als M4A bzw. WebM) oder als vorhandene Datei anhängen. Grenzen: Video höchstens 2 Minuten und 150 MB, Sprachaufnahme höchstens 5 Minuten und 25 MB. Keine Umwandlung der Sprache in Text. Im Dokumentations-PDF des LV-Abrechners erscheinen sie mit Standbild bzw. als Zeile mit Dauer, Größe und Datei; die Dateien selbst liegen in der `_Dokumentation.zip` und reisen im Datenpaket mit.
- **Überschreitung der Sollmenge:** Liegt die Menge einer Position bis einschließlich dieser Leistung über der Sollmenge (oder hat die Position kein Soll), ist in dieser Leistung eine Anmerkung **Pflicht**. Ohne sie lässt LV-digBtb die Leistung nicht weiterleiten.
- Anmerkung und Anlagen gehören immer zu einer erfassten Menge. Nach dem Weiterleiten sind sie wie die Mengen gesperrt. Wird eine Leistung in Erfassung verworfen, löscht LV-digBtb auch ihre Dateien.
- Anmerkung und Anlagen sind **nicht** Teil der Prüfsumme der Leistung (5.3). Die Prüfsummen der Dateien stehen in `sha256`.
- Eine Position nur mit Anmerkung oder Anlagen, aber ohne Menge, wird mit `menge="0"` geschrieben und nicht abgerechnet. Weiterleiten ist dann nicht möglich, bis die Menge erfasst oder die Anlage entfernt ist.

### 5.6 Dokumentation: Tagesberichte und Einträge (auch ohne Leistungserfassung)

LV-digBtb kann das Bautagebuch auch **nur zur Dokumentation auf der Baustelle** führen – ohne Mengen-XML und ohne Leistungen (Reiter „📓 Dokumentation“, am Handy „📓 Tagebuch“). Erforderlich ist nur die ONLV (sie bestimmt LV-Code und Dateinamen).

**Getrennte Bücher:** Auftraggeber und Auftragnehmer führen je ein eigenes Bautagebuch im eigenen Projektordner. `<kopf><rolle>` ist `AN` (Auftragnehmer) oder `AG` (Auftraggeber). Die Rolle kommt aus der **Benutzergruppe** (Admin-Bereich, „Rolle im Bautagebuch“: Auftraggeber, Auftragnehmer oder frei wählbar; `LV_BENUTZER.rolle` = `AG`, `AN`, `AG,AN` oder leer). Ohne Anmeldung oder bei „frei wählbar“ wird sie beim ersten Eintrag im Modul gewählt und in der `.dbtb` gespeichert. Ein Bautagebuch mit Leistungen gehört immer dem Auftragnehmer. Wer mit der anderen Rolle angemeldet ist, kann ein fremdes Buch nur lesen.

Der **Auftraggeber** erfasst keine Leistungen; der Reiter „Bautagebuch“ zeigt statt dessen „Leistung des Auftragnehmers bestätigen“ (5.7). Standardgruppen: Auftraggeber und Gutschrift → `AG`, Baustelle und Abrechnung → `AN`, Alle Module → frei wählbar. Beim Update einer bestehenden Benutzerdatenbank bekommen die Standardgruppen die Rolle nach ihrem Namen; LV-digBtb muss für Auftraggeber-Gruppen im Admin-Bereich ggf. noch freigeschaltet werden.

```xml
<tagebuch>
  <tag datum="2026-11-25" id="…" status="offen" verfasser="Manuel Erker" rolle="AN" erstellt="…" geaendert="…">
    <wetter>bewölkt; Regen</wetter>
    <temperatur min="2" max="9.5"/>
    <arbeitszeit von="07:00" bis="16:30"/>
    <personal>
      <person bez="Polier" firma="Muster Bau" anzahl="1"/>
      <person bez="Facharbeiter" firma="" anzahl="4"/>
    </personal>
    <geraete>
      <geraet bez="Bagger 14 t" anzahl="1" stunden="7,5"/>
    </geraete>
    <arbeiten>Künette Abschnitt 2 ausgehoben …</arbeiten>
    <behinderungen>Regen ab 14 Uhr</behinderungen>
    <anordnungen></anordnungen>
    <besonderheiten></besonderheiten>
    <anlage art="foto" datei="Anlagen/Tagebuch_2026-11-25/Bericht_01_Baustelle-1.jpg" … />
  </tag>
  <eintrag zeit="2026-11-25T10:15" kategorie="mangel" pos="01.0101" id="…" status="abgeschlossen" verfasser="…" rolle="AN"
           erstellt="…" geaendert="…" abgeschlossen="2026-11-25T10:20:03+01:00">
    <titel>Riss in Randstein</titel>
    <text>Randstein bei Station 0+120 gerissen …</text>
    <anlage art="foto" datei="Anlagen/Tagebuch_2026-11-25/Eintrag-1015_01_IMG-3001.jpg" … />
  </eintrag>
</tagebuch>
```

| Element | Inhalt |
|---|---|
| `<tag>` | **Tagesbericht**, höchstens einer je Datum: Wetter (Auswahl, `;`-getrennt), Temperatur, Arbeitszeit, Personal, Geräte, ausgeführte Arbeiten, Behinderungen/Erschwernisse, Anordnungen, Besonderheiten (Besuche, Prüfungen) |
| `<eintrag>` | **freier Eintrag** mit Zeitpunkt (`zeit`, Ortszeit `JJJJ-MM-TTTHH:MM`), Kategorie, Betreff, Beschreibung und optional Bezug zu einer Position (`pos`) |
| `kategorie` | `notiz`, `behinderung`, `anordnung`, `mangel`, `besprechung`, `lieferung`, `sicherheit`, `abnahme`, `sonstiges` |
| `status` | `offen` (änderbar) oder `abgeschlossen` (gesperrt, `abgeschlossen` = Zeitpunkt). Abgeschlossene Einträge können weder geändert noch gelöscht werden. |
| `verfasser`, `rolle` | Sachbearbeiter Bautagebuch beim Anlegen, Rolle des Buchs |
| `<anlage>` | wie 5.5 (Foto, Beilage, Video, Sprachaufnahme); Ablage unter `Anlagen/Tagebuch_<Datum>/`, Dateiname `Bericht_…` bzw. `Eintrag-<HHMM>_…` |

- Datum und Uhrzeit dürfen nicht in der Zukunft liegen. Nach dem Ablegen von Anlagen bleibt der Tag fest (Ordner).
- Die Dokumentation ist **nicht** Teil einer Prüfsumme und wird nicht abgerechnet. Der LV-Abrechner lässt `<tagebuch>` beim Vermerk unverändert.
- „🖨 Bericht / PDF“ druckt Tagesberichte und Einträge des gewählten Zeitraums (mit Fotos) über den Druckdialog des Browsers, z. B. als PDF.
- Am Handy (LV-digBtb mobil) gleich; der „Zwischenstand“ enthält auch die Anlagen der Dokumentation.

### 5.7 Bestätigung der Leistung durch den Auftraggeber (`lv-bestaetigung` Version 1.0)

Derzeit **freiwillig**; Abrechnung und Gutschrift funktionieren auch ohne.

1. Der Auftragnehmer leitet eine Leistung weiter (Datenpaket `bautagebuch`).
2. Der Auftraggeber öffnet das Datenpaket bzw. die `.dbtb` des Auftragnehmers in **seinem** LV-digBtb. Sein eigenes Bautagebuch bleibt geladen. Er sieht die weitergeleiteten Leistungen mit Positionen, Mengen, Anmerkungen und Anlagen. Stimmt die Prüfsumme nicht (5.3), ist keine Bestätigung möglich.
3. „✔ Leistung bestätigen“ oder „Mit Vorbehalt bestätigen“ (Bemerkung Pflicht). Bestätigt wird mit dem Sachbearbeiter Bautagebuch des Auftraggebers.
4. Ergebnis: Datei `Bestaetigung_<LV-Code>_<T1|Schluss|Gesamt>_<Datum>.xml` im Projektordner des Auftraggebers, ein abgeschlossener Eintrag „Abnahme / Bestätigung“ in seinem Bautagebuch und ein Datenpaket `bestaetigung`.
5. Der Auftragnehmer zieht das Paket auf LV-digBtb (oder LV-Abrechner). LV-digBtb prüft Bautagebuch-ID, Leistungs-ID und Prüfsumme und schreibt `<bestaetigung>` in die Leistung der `.dbtb`.

```xml
<lv-bestaetigung version="1.0" bautagebuch-id="5b6e2d90-…" leistung-id="3f2c8a1e-…" art="teil" nr="1"
                 von="2026-03-02" bis="2026-03-31" pruefsumme="3e0157ca…" lvcode="MUSTER 2026-1"
                 ergebnis="vorbehalt" am="2026-04-02T10:20:00+02:00" name="Anna Prüfer" firma="Stadt" rolle="AG">
  <bemerkung>Menge Pos. 2 vor Ort nicht nachvollziehbar</bemerkung>
</lv-bestaetigung>
```

`ergebnis`: `bestaetigt` oder `vorbehalt`. Die Bestätigung gehört zur Fassung mit dieser Prüfsumme und ist selbst nicht Teil der Prüfsumme.

**Anzeige:** LV-digBtb (Leistung), LV-Abrechner (Leistungsinfo), Beleg-PDF („Leistung vom Auftraggeber bestätigt am … von …“), `.abrv`/Rechnungs-XML als `<bestaetigung ergebnis am name firma rolle>Bemerkung</bestaetigung>` nach `<leistung>`, LV-Gutschrift (aus der `.abrv`).

---

## 6. Abrechnung `.abrv` und Rechnungs-XML (`lv-abrechnung` Version 1.1)

Ein Format für beide Fälle, unterschieden durch `verfahren`:

| `verfahren` | Datei | Beleg | Umsatzsteuer |
|---|---|---|---|
| `GS` | `<Abrechnungsnummer>.abrv` + PDF-Aufstellung | Abrechnungsnummer (Nummernkreis `abrechnung`) | nicht ausgewiesen; die Gutschrift stellt der Auftraggeber aus |
| `RE` | `Rechnung_<Rechnungsnummer>.xml` + `.pdf` | Rechnungsnummer (Nummernkreis `rechnung`) | 20 % |

Je Beleg genau **eine** Leistung, aus dem Bautagebuch oder im Abrechner erfasst (`quelle`).

**Ohne geplantes Leistungsverzeichnis:** `planung="ohne"` am Wurzelelement, wenn der Abrechner ohne Mengen-XML arbeitet (selbst begonnen oder aus einer `.dbtb` mit `planung="ohne"`). `<deckblatt>` enthält dann die selbst eingegebenen Felder (alle freiwillig; ohne LAA-Aufteilung entfällt die Kontierung). LV-Gutschrift importiert eine `.abrv` mit `planung="ohne"` auch ohne Mengen-XML; ihre Gutschrift-XML trägt das Merkmal ebenfalls. Optionsaufschlag und Bestellnummer kommen wie immer aus `daten/lv-einstellungen.js`. In der `.lvabr`/`.lvgs` steht `"ohnePlanung": true`.

Beispiele (Teilleistung 2 des Bautagebuchs): `beispiele/AB-2026-S1-00008.abrv` und `beispiele/Rechnung_2026-S1-00042.xml`

```xml
<lv-abrechnung version="1.1" verfahren="RE">
  <beleg art="rechnung" nr="2026-S1-00042" datum="2026-05-05" bestellnr="4500012345"/>
  <leistung art="teil" nr="2" von="2026-04-01" bis="2026-04-30" quelle="digbtb"
            bautagebuch-id="5b6e2d90-…" leistung-id="8a91d4b2-…" pruefsumme="6826a44e…"/>
            ← quelle="manuell": ohne bautagebuch-id und pruefsumme
  <dokumentation datei="Rechnung_2026-S1-00042_Dokumentation.zip" sha256="…"
                 positionen="3" anlagen="5" anmerkungen="2"/>      ← nur wenn die Leistung Anlagen hat
  <lv lvcode="MUSTER 2026-1" lvbezeichnung="…" preisbasis="2026-04-01"
      optionsaufschlag="4" waehrung="EUR" lv-pruefsumme="e6e545e9…"/>
  <auftraggeber name="Muster Netz GmbH" strasse="…" plz="9999" ort="…" land="AUT" uid="…"/>
  <auftragnehmer firma-id="standort1" name="…" strasse="…" plz="…" ort="…" land="…" uid="…"
                 firmenbuch="…" gericht="…" iban="…" bic="…" bank="…" lieferantennr="…"/>
  <deckblatt>… wie neutrale XML …</deckblatt>
  <positionen>
    <position nr="01.02.20.01.B" sw="…" ein="m" ep="6.22" menge-soll="1014.48"
              menge-bisher="405.79" menge-diese="355.07" menge-gesamt="760.86" betrag-gesamt="4732.55"/>
    <position … menge-diese="300" … menge-bautagebuch="355.07"/>   ← Menge für die Abrechnung geändert
    <position … herkunft="soll"/>                                   ← geplante Menge aus der neutralen XML übernommen
  </positionen>
  <korrekturen>                                                     ← nur wenn Bautagebuch-Mengen geändert wurden
    <korrektur nr="01.02.20.01.B" menge-bautagebuch="355.07" menge="300" grund="Aufmaß vor Ort nachgemessen"
               am="2026-05-10T09:12:00+02:00" von="Maria Muster"/>
  </korrekturen>
  <summen positionen="34343.83" optionsaufschlag="1373.75" gesamtleistung="35717.58">
    <vorherig art="rechnung" nr="2026-S1-00031" leistung-nr="1" netto="19048.67" ust="3809.73" brutto="22858.40"/>
    <abzueglich-vorherige>19048.67</abzueglich-vorherige>
    <netto>16668.91</netto>
    <ust-satz>20</ust-satz>                                             ← ab hier nur bei RE
    <gesamtleistung-ust>7143.52</gesamtleistung-ust>                    ← nur Schluss mit Teilbelegen
    <gesamtleistung-brutto>42861.10</gesamtleistung-brutto>
    <abzueglich-vorherige-brutto>22858.40</abzueglich-vorherige-brutto>
    <ust>3333.79</ust> <brutto>20002.70</brutto>
  </summen>
</lv-abrechnung>
```

**Inhalt und Herkunft**

| Teil | Quelle |
|---|---|
| Einheitspreise `ep`, `optionsaufschlag`, `preisbasis` | ONLV des Auftragnehmers |
| Mengen | `.dbtb`, im Abrechner erfasst oder geändert; `menge-bisher` = Summe der **abgerechneten** Mengen aller früheren Leistungen |
| `auftragnehmer` | `firmendaten.js` (Abschnitt 7); die Anschrift dort ist maßgeblich |
| `auftraggeber` | ONLV, UID aus `firmendaten.js` |
| `deckblatt` | neutrale XML |
| `lv-pruefsumme` | SHA-256 über die LV-Preise (siehe unten) |

Nicht enthalten: Historie, Bearbeiternotizen, interne Daten des Auftragnehmers.

**LV-Prüfsumme:** SHA-256 über `<nr>|<einheit>|<ep in Normalform>` je bepreister Position, sortiert wie in 5.3, Zeilen mit `\n` getrennt. Sie hängt nur vom Inhalt ab, nicht von Zeilenumbrüchen oder der Dateikodierung. LV-Gutschrift berechnet sie aus der ONLV des Auftraggebers; stimmt sie nicht überein, weichen Positionen oder Preise ab und werden einzeln angezeigt. **Maßgeblich für die Gutschrift sind immer die Preise aus der ONLV des Auftraggebers**, nicht die der `.abrv`.

### 6.0 Bezeichnungen

Die Leistungsarten `teil`, `schluss` und `gesamt` heißen in allen Dialogen und PDFs je nach Abrechnungsverfahren (ONLV bzw. `daten/lv-einstellungen.js`):

| `art` | Rechnungslegung (`RE`) | Gutschriftverfahren (`GS`) |
|---|---|---|
| `teil` | n. Teilrechnung (z. B. „1. Teilrechnung“) | n. Teilgutschrift |
| `schluss` | Schlussrechnung | Schlussgutschrift |
| `gesamt` | Rechnung | Gutschrift |

LV-Gutschrift verwendet immer die Gutschrift-Bezeichnungen. Die Belegtitel der Auftragnehmer-Abrechnung im Gutschriftverfahren bleiben „n. Teilabrechnung / Schlussabrechnung / Gesamtabrechnung“ (keine Rechnung). Die Nummer steht seit 24.11.2026 voran („1. Teilrechnung“ statt „Teilrechnung 1“) – in Bildschirm und PDF; bereits erstellte Belege behalten ihren Titel, werden in Listen aber in der neuen Form angezeigt. In den Summen heißt der kumulierte Betrag „Summe Positionen kumuliert“ bzw. „Netto kumuliert“.

### 6.1 Berechnung

**Teilrechnung / Teilabrechnung / Teilgutschrift:** nur die Mengen **dieser** Leistung × Einheitspreis. Frühere Teilbelege werden **nicht** abgezogen, auch wenn es mehrere gibt.

**Schlussrechnung / Schlussabrechnung / Schlussgutschrift:** **kumulativ** – Gesamtleistung bis einschließlich der Schlussleistung abzüglich **aller** früheren Teilbelege dieses LV. Rundungsdifferenzen der Teilbelege gleichen sich damit aus.

**Gesamtleistung** (einzige Leistung): wie Schluss, ohne frühere Belege.

1. `menge-gesamt` = `menge-bisher` + `menge-diese` (bei allen Arten angegeben)
2. Teil: `betrag-diese` = `menge-diese` × `ep`; Schluss/Gesamt: `betrag-gesamt` = `menge-gesamt` × `ep`; jeweils kaufmännisch auf 2 Stellen gerundet
3. `positionen` = Summe dieser Beträge
4. `optionsaufschlag` = `positionen` × Aufschlag % / 100, gerundet; entfällt ohne Optionsaufschlag in der ONLV
5. Teil: `leistung` = `positionen` + `optionsaufschlag`; Schluss/Gesamt: `gesamtleistung` = `positionen` + `optionsaufschlag`
6. Nur Schluss: `abzueglich-vorherige` = Summe `netto` aller früheren Belege dieses LV (Bautagebuch und im Abrechner erfasste Leistungen); bei Teil 0
7. `netto` = `leistung` bzw. `gesamtleistung` − `abzueglich-vorherige`
8. Nur `RE` (und Gutschrift): Teil und Gesamt: `ust` = `netto` × 20 %, gerundet; `brutto` = `netto` + `ust`.
   Schluss mit Teilbelegen: `gesamtleistung-ust` = `gesamtleistung` × 20 %, gerundet; `gesamtleistung-brutto` = `gesamtleistung` + `gesamtleistung-ust`;
   abgezogen werden die Teilbelege **brutto** (`vorherig/@brutto`, mit der dort ausgewiesenen USt); `ust` = `gesamtleistung-ust` − Summe `vorherig/@ust`, `brutto` = `gesamtleistung-brutto` − `abzueglich-vorherige-brutto`.
9. **PDF Schlussrechnung/Schlussgutschrift:** Spalten „Summe TR“ bzw. „Summe TG“ (Summe der Mengen aus den Teilbelegen), „Schluss“ (Mengen dieser Leistung), „gesamt“. Summenblock: Nettobetrag gesamt, USt 20 %, Gesamtbetrag brutto, abzüglich jeder Teilbeleg brutto, Rechnungs- bzw. Gutschriftbetrag brutto; darunter die Aufstellung Nettobetrag | USt 20 % | Brutto mit den Zeilen Schlussrechnung/-gutschrift, abzüglich Teilrechnungen/-gutschriften und Rechnungs-/Gutschriftsumme.

`<summen basis="diese">` kennzeichnet einen Teilbeleg, `basis="gesamt"` einen Schluss- oder Gesamtbeleg. Wahlpositionen zählen nicht. Abzüge, Rücklässe und Skonto ermittelt SAP; sie kommen in keinem Beleg vor.

Beispiel (Musterdaten, verfahren `RE`):

| | Betrag € |
|---|---:|
| Soll laut neutraler XML (ohne Aufschlag) | 45.791,36 |
| 1. Teilrechnung, netto | 19.048,67 |
| 2. Teilrechnung: Positionen dieser Leistung 16.027,78 + 4 % = 641,11 | **16.668,89** |
| USt 20 % | 3.333,78 |
| Brutto 2. Teilrechnung | 20.002,67 |
| Schlussrechnung: Gesamtleistung bis Schlussleistung | Summe kumulativ |
| abzüglich 1. und 2. Teilrechnung | −35.717,56 |

### 6.2 Rechnungs-PDF

Enthält mindestens: Rechnungsnummer und -datum, Name und Anschrift von Auftragnehmer und Auftraggeber, UID-Nummer des Auftragnehmers, UID-Nummer des Auftraggebers (bei Rechnungen über 10.000 € brutto), Art und Nummer der Leistung mit Leistungszeitraum, Positionen mit Menge, Einheit, Einheitspreis und Betrag, Optionsaufschlag, bei der Schlussrechnung den Abzug der Teilrechnungen, Netto, Steuersatz, Steuerbetrag, Brutto, Bankverbindung, Lieferantennummer, LV-Code, Baulos, BM-Nr., PE-Nr. und LAA-Aufteilung. Die Pflichtangaben einer Rechnung nach § 11 UStG bitte mit eurer Steuerberatung abstimmen.

Die PDF-Abrechnungsaufstellung bei `GS` hat denselben Aufbau, trägt aber die Überschrift „Abrechnung – keine Rechnung“ und keine Umsatzsteuer.

**Kontierung:** links neben den Summen die LAA-Aufteilung vom Deckblatt (`deckblatt/laa-aufteilung`): Auftragsnummer (LAA-Nr.), Anteil in % und Betrag (Anteil am Netto dieses Belegs, gerundet; bei 100 % geht der Rundungsrest auf die letzte Zeile, die Summe ergibt das Netto). Ebenso auf der Gutschrift (Abschnitt 13). Unten folgen Zahlungsbedingungen und Grußformel (Abschnitt 7).

### 6.2a Ist-Mengen im LV-Viewer (Soll-Ist)

Im Reiter Soll-Ist des LV-Viewers übernimmt „⬆ Ist aus Rechnung/Gutschrift“ die abgerechneten Mengen aus

- der Rechnungs-XML einer **Schlussrechnung** oder **Rechnung** (LV-Abrechner, `verfahren="RE"`, `Rechnung_<Nr>.xml`) oder
- der Gutschrift-XML einer **Schlussgutschrift** oder **Gutschrift** (LV-Gutschrift, `verfahren="GU"`, `<Gutschriftnummer>.xml`).

Übernommen wird je Position `menge-gesamt` (kumuliert). Teilrechnungen und Teilgutschriften enthalten nur die Mengen dieses Belegs und werden abgelehnt, ebenso `.abrv`-Abrechnungen. Vorhandene Ist-Mengen werden nach Rückfrage ersetzt; die Mengen bleiben danach von Hand änderbar. Die Herkunft (Beleg, Datum, „von Hand geändert“) steht im Untertitel und in der Projektdatei (`<ist-mengen quelle titel beleg datum geaendert>`).

### 6.3 Dokumentation für den Auftraggeber

Hat die Leistung Anmerkungen oder Anlagen, erstellt der Abrechner zum Beleg ein Paket `<Beleg>_Dokumentation.zip` (z. B. `Rechnung_2026-S1-00042_Dokumentation.zip`, `AB-2026-S1-00009_Dokumentation.zip`):

- `Dokumentation.pdf` – je Position Pos.-Nr., Kurztext, Menge dieser Leistung, Anmerkung, Fotos (zwei je Zeile) und Liste der Beilagen.
- `Anlagen/<Leistung>/…` – alle Fotos und Beilagen der Leistung unverändert, mit denselben Pfaden wie im Projektordner.
- `dokumentation.xml` – maschinenlesbares Verzeichnis (seit 27.11.2026): `<lv-dokumentation version="1.0" beleg leistung-id art nr von bis>` mit je Position `<menge nr menge>`, `<anmerkung>` und `<anlage …>` wie in der `.dbtb` (5.5). LV-Gutschrift liest daraus Anmerkungen und Anlagen.

Das Element `<dokumentation>` im Beleg nennt Dateiname und SHA-256 des Pakets; das Beleg-PDF führt es als Beilage an. Vor dem Erstellen prüft der Abrechner, ob alle Dateien vorhanden und unverändert (`sha256`) sind, und meldet Abweichungen. Wird ein Beleg erneut gespeichert, entsteht bei unveränderten Anlagen dasselbe Paket mit derselben Prüfsumme.

---

### 6.4 Leistungen ohne Bautagebuch und geänderte Mengen

**Leistung im Abrechner erfassen** (Reiter Abrechnung → „＋ Leistung“): Art (Teil-, Schluss- oder Gesamtleistung) und Leistungszeitraum. Teilleistungen werden fortlaufend nummeriert, über Bautagebuch und Abrechner hinweg. Eine Gesamtleistung ist nur ohne andere Leistungen möglich; nach der Schluss- oder Gesamtleistung gibt es keine weitere.

- Mengen „diese Leistung“ je Position eintragen. Bis zum Beleg sind Mengen, Zeitraum und die Leistung selbst änderbar bzw. löschbar.
- **Geplante Mengen übernehmen** für alle oder die markierten Positionen: übernommen wird der offene Rest = Soll laut neutraler XML − bisher abgerechnet. Bereits erfasste Mengen werden erst nach Rückfrage überschrieben. Die Position trägt dann `herkunft="soll"`, bis die Menge von Hand geändert wird.

**Art ändern:** Bei einer im Abrechner (bzw. in LV-Gutschrift) erfassten Leistung ohne Beleg über „Art ändern …“: Teil ↔ Schluss (wenn es Teilleistungen gibt und sie die höchste Teilleistung ist) bzw. Teil ↔ Gesamt (einzige Leistung). Leistungen aus dem Bautagebuch bzw. aus einer `.abrv` werden nur im Ursprung geändert.

**Bautagebuch-Mengen ändern:** Bei einer abrechenbaren, noch nicht abgerechneten Leistung aus dem Bautagebuch ist die Menge „diese Leistung“ änderbar. Jede Änderung braucht eine Begründung; ohne sie wird kein Beleg erstellt. Die Änderung steht in der `.abrv` (`menge-bautagebuch`, `<korrekturen>`), im Beleg-PDF (mit * markiert, Tabelle der Änderungen) und im Bericht. Die `.dbtb` bekommt wie bisher nur den Vermerk.

**Reihenfolge:** Leistungen aus Bautagebuch und Abrechner werden nach Beginn des Leistungszeitraums gereiht und gemeinsam abgerechnet (Abschnitt 6.1). „bisher“ und die Schlussrechnung rechnen mit den abgerechneten Mengen (aus den Belegen).

Alle Schritte stehen in der Änderungshistorie. In der `.lvabr` stehen sie unter `eigene` (erfasste Leistungen) und `korrektur` (geänderte, noch nicht abgerechnete Mengen).

## 7. Firmendaten (`daten/firmendaten.js`)

Stammdaten, die nicht in der ONLV stehen. Als JavaScript-Datei, weil Browser sie so auch ohne Webserver direkt aus dem Ordner laden können. Gilt für alle Anwender und Rechner gleich. Muster: `daten/firmendaten.js`

```js
window.FIRMENDATEN = {
  version: 1,
  firmen: [
    {
      id: 'standort1',                  // fix; Schlüssel für die Nummernkreise
      bezeichnung: 'Standort Musterstadt',
      onlv: { name: 'MUSTERFRAU Bau GmbH', plz: '1000', strasse: 'Tiefbauweg 123a' },
      name: '…', strasse: '…', plz: '…', ort: '…', land: '…', telefon: '…', email: '…',
      uid: 'ATU12345678', firmenbuch: 'FN …', gericht: '…',
      iban: '…', bic: '…', bank: '…',
      zahlungsbedingungen: '14 Tage mit 3 % Skonto, oder 30 Tage netto',
      lieferantennr: { 'Muster Netz GmbH': '400123' },
      nummernkreis: {
        rechnung:   { muster: '{jahr}-S1-{nr:5}',    jaehrlichNeu: true },
        abrechnung: { muster: 'AB-{jahr}-S1-{nr:5}', jaehrlichNeu: true }
      }
    }
  ],
  auftraggeber: [ { onlvName: 'Muster Netz GmbH', uid: 'ATU…' } ]
};
```

**Zahlungsbedingungen:** freier Text (auch mehrzeilig). Steht unten auf der **Rechnung** unter „Zahlungsbedingungen:“, darunter „Mit freundlichen Grüßen“ und der Name der ausstellenden Firma. Die Grußformel erscheint auch ohne Zahlungsbedingungen. Auf der Abrechnung im Gutschriftverfahren (`.abrv`-PDF) nicht.

**Auswahl der Firma:** Der Abrechner vergleicht den Block `bieter_auftragnehmer` der ONLV mit `onlv` jeder Firma (Name, PLZ und Straße; leere Felder zählen nicht).

- Genau ein Treffer: Diese Firma wird verwendet und am Deckblatt angezeigt.
- Mehrere oder kein Treffer: Der Anwender wählt aus der Liste.

Die Wahl wird in der `.lvabr` des Projekts gespeichert. So können mehrere Standorte derselben Gesellschaft mit eigener ONLV, Bankverbindung und eigenem Nummernkreis abrechnen.

**Prüfungen vor einem Beleg:** UID-Nummer vorhanden und im Format `ATU` + 8 Ziffern (andere Länder: nur vorhanden), IBAN mit gültiger Prüfziffer; bei Rechnungen die **Bestellnummer** (LV-Einstellungen, Abschnitt 9). Fehlt etwas, lässt sich kein Beleg erstellen. Die Lieferantennummer ist optional (sie wird vom Auftraggeber mit der Bestellung vergeben); fehlt sie, zeigt die Abrechnung nur einen Hinweis.

**Pflege:** im Admin-Bereich des LV-Abrechners (Passwort), der die Datei in `daten\` schreibt, oder direkt im Texteditor. Mit „Aus ONLV übernehmen“ werden Name, Anschrift, Telefon und E-Mail des Auftragnehmers (Block `bieter_auftragnehmer`) und die Erkennungsmerkmale `onlv` aus einer ONLV übernommen: als neue Firma oder im Abgleich mit einer bestehenden, wobei man die zu überschreibenden Felder anhakt.

---

## 8. Nummernkreise (`daten/nummernkreise.json`)

Ein Zähler je Firma und Belegart, über alle Projekte. Muster: `daten/nummernkreise.json`

```json
{
  "version": 1,
  "kreise": {
    "standort1": { "rechnung": { "jahr": 2026, "letzte": 42 }, "abrechnung": { "jahr": 2026, "letzte": 8 } }
  },
  "vergeben": [
    { "nr": "AB-2026-S1-00008", "firma": "standort1", "kreis": "abrechnung", "datum": "2026-05-05",
      "lvcode": "MUSTER 2026-1", "leistung": "Teilleistung 2",
      "leistungId": "8a91d4b2-27e3-4f6a-b0c8-5e1f3a9d7e42", "bautagebuchId": "5b6e2d90-1c4a-4e7f-8d3b-9a0f2c6e1b58",
      "netto": "16668.91", "von": "Maria Muster", "status": "abgeschlossen" }
  ]
}
```

- **Muster:** `{jahr}` = vierstelliges Jahr des Belegdatums, `{nr:5}` = laufende Nummer mit 5 Stellen. Mit `jaehrlichNeu: true` beginnt die Nummer am 1. Jänner wieder bei 1.
- **Weitere Platzhalter (LV-Gutschrift):** `{lieferantennr}` = Lieferantennummer des Auftragnehmers, `{standort}` = Standort aus den LV-Einstellungen (Abschnitt 9), `{jj}` = zweistelliges Jahr des `gueltigAb`, mit dem der Optionsaufschlag berechnet wird (ohne Datum: Jahr des Beginns der ersten Leistung). Enthält das Muster einen dieser Platzhalter, läuft der Zähler **je Kombination** und beginnt mit 1; `jaehrlichNeu` gilt dann nicht. Schlüssel in `kreise`: `"<kreis>:<Nummer ohne Zähler>#"`, z. B. `"gutschrift:400123KL26#": { "letzte": 3 }`. Beispiel: Muster `{lieferantennr}{standort}{jj}{nr:4}` → `400123KL260001`.
- **Getrennte Kreise:** Rechnungen und Abrechnungen (`GS`) haben eigene Kreise. Abrechnungen sind keine Rechnungen und dürfen keine Lücken in die Rechnungsnummern reißen.
- **Vergabe:** Erst wenn der Anwender den Beleg endgültig erstellt. Unmittelbar davor wird die Datei neu gelesen, die Nummer erhöht, geschrieben und zur Kontrolle nochmals gelesen. Hat in der Zwischenzeit jemand anderer eine Nummer vergeben, beginnt der Vorgang neu.
- **Liste `vergeben`:** Nachweis aller vergebenen Nummern. Daraus erkennt der Abrechner auch doppelte Belege. `leistungId` und `bautagebuchId` ordnen eine offene Nummer eindeutig dem Beleg zu, für den sie vergeben wurde.
- **Reihenfolge beim Erstellen:** Nummer vergeben → PDF und XML schreiben → Vermerk in die `.dbtb` → `.lvabr` speichern. Schlägt ein späterer Schritt fehl, bleibt die Nummer in `vergeben` mit `"status": "offen"` stehen und wird beim nächsten Versuch für denselben Beleg wiederverwendet. Es entstehen keine Lücken.

---

## 9. LV-Einstellungen (`daten/lv-einstellungen.js`)

Optionsaufschlag und Abrechnungsverfahren standen bisher als zusätzliche Schlüssel in den Kenndaten der ONLV (`optionsaufschlag`, `Abrechnungsverfahren`). Jetzt stehen sie in einer eigenen Datei, die **der ONLV vorgeht**. Fehlt eine passende Regel, gilt weiterhin der Wert aus der ONLV.

```js
window.LV_EINSTELLUNGEN = {
  "version": 1,
  "regeln": [
    { "auftraggeber": "Muster Netz GmbH", "abrechnungsverfahren": "GS" },
    { "auftraggeber": "Muster Netz GmbH", "auftragnehmer": "MUSTERFRAU Bau GmbH",
      "lvcode": "MUSTER 2026-1", "optionsaufschlag": 0, "notiz": "Anbot vom 12.03.2026" },
    { "auftraggeber": "Muster Netz GmbH", "auftragnehmer": "MUSTERFRAU Bau GmbH",
      "lvcode": "MUSTER 2026-1", "optionsaufschlag": 2.35, "gueltigAb": "2026-10-01", "notiz": "BKI Stichtag 30.06.2026" }
  ]
};
```

| Feld | Inhalt |
|---|---|
| `auftraggeber`, `auftragnehmer`, `lvcode` | Merkmale, Namen wie in der ONLV (Groß-/Kleinschreibung und Leerzeichen egal). Leer oder fehlend = passt auf alle. |
| `optionsaufschlag` | Prozent, Zahl (z. B. `4` oder `6.5`) |
| `abrechnungsverfahren` | `GS` (Gutschriftverfahren) oder `RE` (Rechnungslegung) |
| `gueltigAb` | Datum `JJJJ-MM-TT`, ab dem die Regel gilt (optional). Für den Optionsaufschlag je Stichtag des Baukostenindex: je Stufe eine Regel mit denselben Merkmalen. |
| `bestellnr` | Bestellnummer des Auftraggebers (je Auftragnehmer und Standort, d. h. je ONLV bzw. LV-Code). **Pflicht** auf Rechnung und Gutschrift, optional in der `.abrv`. Ändert sich die Bestellung während der Vertragslaufzeit, eine neue Stufe mit `gueltigAb` anlegen. Maßgeblich ist wie beim Optionsaufschlag der Beginn der ersten Leistung: eine neue Bestellung gilt für Projekte, die danach begonnen werden. Steht im Beleg-PDF und als Attribut `bestellnr` am Element `<beleg>`. |
| `standort` | Zweistelliges Kürzel der Betriebsstelle des Auftraggebers (Buchstaben oder Ziffern, wird groß geschrieben), je LV-Code. Wird nur von LV-Gutschrift für die Gutschriftnummer verwendet (`{standort}`, Abschnitt 8). |
| `notiz` | freier Text (im Editor nicht mehr als Spalte; vorhandene Notizen bleiben erhalten und erscheinen als Tooltip der Bestellnummer) |

- **Auswahl:** Je Wert gilt unter den passenden Regeln, die diesen Wert angeben und deren `gueltigAb` nicht nach dem Stichtag liegt, die mit den **meisten** ausgefüllten Merkmalen; bei Gleichstand die mit dem spätesten `gueltigAb` (ohne Datum = am frühesten), dann die spätere in der Liste. So lässt sich z. B. das Verfahren je Auftraggeber festlegen und der Optionsaufschlag je LV und Auftragnehmer.
- **Stichtag:** Im LV-Abrechner und in LV-Gutschrift der **Beginn (von) der ersten Leistung** des LV (Bautagebuch, selbst erfasste Leistungen, erstellte Belege). Die Preisbasis bleibt damit von der ersten Teilabrechnung bzw. Teilgutschrift bis zur Schlussabrechnung gleich; spätere Stichtage wirken erst bei einem neuen Projekt bzw. Baulos. Gibt es noch keine Leistung, und im LV-Viewer, gilt der heutige Tag. Mehrere Regeln mit denselben Merkmalen und demselben `gueltigAb` werden beim Speichern abgelehnt.
- **Anzeige und Belege:** „Optionsaufschlag 2,35 % (gültig ab 01.10.2026)“ in der Abrechnung und im Beleg-PDF; in `.abrv`, Rechnungs- und Gutschrift-XML zusätzlich das Attribut `optionsaufschlag-gueltig-ab` am Element `<lv>` (fehlt bei Regeln ohne Datum).
- **Verwendet in:** LV-Viewer (Anbotsumme, Deckblatt, Daten WFM) und LV-Abrechner (Belege, Deckblatt). LV-digBtb arbeitet ohne Preise und braucht die Datei nicht.
- **Pflege:** im Admin-Bereich von LV-Viewer, LV-Abrechner und LV-Gutschrift (alle schreiben dieselbe Datei), oder im Texteditor.
- **Laden:** Die Datei liegt ausschließlich im Programmordner (lokal oder im Netzwerk), nie am Webspace. Beim Start aus dem Programmordner lädt das Modul sie direkt; zusätzlich wird sie bei **jedem Laden einer ONLV** frisch aus dem gemerkten Programmordner gelesen. LV-Viewer, LV-Abrechner und LV-Gutschrift fragen dabei nach dem Programmordner bzw. der Freigabe, wenn die Datei noch nicht geladen ist; sonst erscheint ein Balken „LV-Einstellungen nicht geladen … 📂 Programmordner verbinden“.
- **Pflicht:** LV-Abrechner und LV-Gutschrift erstellen ohne geladene Datei oder ohne passende Regel für das LV keine Abrechnung, Rechnung oder Gutschrift; der LV-Viewer fragt bei „Daten WFM“ nach.
- **`gespeichert`:** Zeitpunkt des letzten Speicherns (ISO), wird beim Speichern im Editor gesetzt. Abrechnung, Rechnung und Gutschrift vermerken den verwendeten Stand als `einstellungen-stand` am Wurzelelement der XML (ohne `gespeichert`: Änderungsdatum der Datei).
- **LV-Viewer:** Im Admin-Bereich lässt sich der Programmordner wählen („📂 Ordner wählen…“); der Viewer liest die Datei dann direkt von dort, auch wenn er nicht aus diesem Ordner gestartet wurde.
- **Nach Belegen:** Ändert sich der Wert für ein LV, zu dem es schon Belege gibt, fragt der Abrechner nach. Weil kumulativ abgerechnet wird, rechnet der nächste Beleg die gesamte bisherige Leistung mit dem neuen Wert und gleicht die Differenz aus.
- **Webspace:** Die Module lesen die Datei aus dem Programmordner am eigenen Rechner (Ordnerfreigabe in Chrome/Edge). Die **Startseite nach der Anmeldung** zeigt die Karte „Programmordner“: einmal „📂 Programmordner verbinden“ (bzw. „🔓 Zugriff erlauben“ für einen schon gemerkten Ordner) – danach übernehmen die Module, die von dort aus geöffnet werden, Ordner und Freigabe und laden `lv-einstellungen.js` beim Öffnen einer ONLV ohne Rückfrage. Die Karte zeigt Anzahl der Regeln und Speicherstand; gelesen wird nur im Browser, nichts geht an den Server. Gemerkt wird der Ordner in IndexedDB `lv-gemeinsam` / `kv` / `programmordner` (dieselbe Ablage wie in den Modulen).

## 9a. Werte der Massenermittlung (`daten/lv-massenermittlung.js`, nur LV-Viewer)

Tiefen und Breiten der Leitungen, Breite der Trennziegel, Schwelle für die Begleiterbaustelle, Vorgaben für Asphalt, Schotter und Landwirtschaft, Mindestbreiten und die Zuordnung der Berechnungsformeln zu LV-Positionen. **Fehlt die Datei, gelten die Werte im Programm** (wie bisher); ist sie vorhanden, gelten ihre Werte – für die Massenermittlung, die Kostenaufteilung und die Anzeige im Admin-Bereich. Optional, liegt wie alle Stammdaten nur im Programmordner (nie am Webspace) und wird bei Updates nicht überschrieben.

```js
window.LV_MASSENERMITTLUNG = {
  "version": 1,
  "gespeichert": "2026-11-26T17:30:00.000Z",
  "leitungen": {
    "LWL": { "tiefe": 70, "breite": 5 }, "MRV": { "tiefe": 70, "breite": 5 },
    "NK":  { "tiefe": 70, "breite": 10 }, "MK": { "tiefe": 80, "breite": 25 },
    "TRENN": { "breite": 7 }
  },
  "kuenetteBegleiter": 1000,
  "oberflaechen": { "schnitte": 2, "zuschlagAS": 30, "staerkeSD": 30, "tiefeL": 100, "breiteL": 50 },
  "minBreite": [ { "tiefeAb": 100, "breite": 50 }, { "tiefeAb": 80, "breite": 40 }, { "tiefeAb": 0, "breite": 30 } ],
  "positionen": [
    { "id": "c0", "pos": "01.02.20.01.B", "desc": "Schwarzdecken schneiden bis 10 cm", "einh": "m" },
    { "id": "c17", "pos": "01.06.41.16.A", "desc": "Trennziegel Normalformat liefern und verl.", "einh": "m" }
  ]
};
```

| Feld | Inhalt |
|---|---|
| `leitungen.<System>.tiefe` | Mindesttiefe der Künette in cm (LWL, MRV, NK, MK). Bedarfstiefe = größte Tiefe der vorhandenen Systeme. |
| `leitungen.<System>.breite` | Breite je Stück in cm. Bedarfsbreite = Σ Anzahl × Breite + Trennziegel × `TRENN.breite`, aufgerundet auf 10 cm. |
| `leitungen.TRENN.breite` | Breite je Trennziegel in cm (keine Tiefe – Trennziegel ändern die Bedarfstiefe nicht) |
| `kuenetteBegleiter` | Künettenlänge in m, ab der „Begleiterbaustelle = ja“ vorgeschlagen wird |
| `oberflaechen` | Vorbelegung der Massenermittlung: `schnitte` (Asphalt, Anzahl Schnitte, ganze Zahl ≥ 1), `zuschlagAS` (Asphalt: Breite AS = Breite + Zuschlag in cm, ≥ 0), `staerkeSD` (Schotter, Stärke in cm), `tiefeL` und `breiteL` (Landwirtschaft, Mindesttiefe und Mindestbreite in cm; `breiteL` ≥ Mindestbreite bei `tiefeL`). Felder, die der Anwender geändert hat, und Werte aus einem gespeicherten Projekt bleiben. Fehlt der Block, gelten 2 / 30 / 30 / 100 / 50. |
| `minBreite` | Mindestbreite je Tiefe: die Schwelle mit dem höchsten `tiefeAb` ≤ Tiefe gilt; eine Schwelle `tiefeAb: 0` ist Pflicht. Endbreite = max(Mindestbreite, Bedarfsbreite). |
| `positionen` | je Berechnungsformel (`id` c0 … c17): Positionsnummer, Bezeichnung, Einheit. Die Formeln und die Kostenaufteilung (Umlage nach Breite bzw. feste Anteile, z. B. Trennziegel 100 % MK) bleiben im Programm; unbekannte `id` werden ignoriert. |

- **Admin-Bereich des LV-Viewers** (Reiter Leitungen, Asphalt/Schotter/Landwirtschaft, Mindestbreiten, LV-Positionen): zeigt oben die Herkunft („Werte aus dem Programmordner … gespeichert …“ bzw. „Programmvorgabe“). Ohne Datei sind die Werte gesperrt; „📄 Datei mit den Programmwerten anlegen“ schreibt die Datei mit den Werten aus dem Programm. Danach sind die Werte änderbar: „💾 Speichern“ (mit Prüfung: Werte > 0, Schwelle ab 0 cm, keine doppelte Tiefe, Positionsnummer und Einheit vorhanden, keine Positionsnummer doppelt), „↺ Programmvorgabe übernehmen“, „⟳ Neu lesen“.
- **Laden:** beim Start (aus dem Ordner direkt, vom Webspace über den verbundenen Programmordner), beim Öffnen einer ONLV und beim Öffnen des Admin-Bereichs. Die Massenermittlung zeigt unter den Parametern, welche Werte gelten. Eine fehlerhafte Datei wird nicht verwendet (Hinweis „fehlerhaft“, es gelten die Programmwerte).
- Bereits berechnete Zeilen und gespeicherte Projekte behalten ihre Tiefen, Breiten und Mengen; neue Werte wirken bei der nächsten Berechnung.

---

## 10. Admin-Passwort (`daten/admin.js`)

```js
window.LV_ADMIN = { "version": 1, "pw": { "salt": "…", "iter": 210000, "hash": "…" }, "geaendert": "2026-11-13T10:12:00.000Z" };
```

- Gespeichert wird nur ein **Prüfwert** (PBKDF2-SHA256 mit Zufallswert), nicht das Passwort. Ein Standardpasswort im Programmcode gibt es nicht mehr; frühere Klartext-Passwörter im Browser werden beim Start gelöscht.
- Ein Passwort für **alle Module** des Programmordners. Beim ersten Öffnen des Admin-Bereichs wird es festgelegt (mindestens 8 Zeichen), danach im Admin-Bereich geändert.
- **Passwort vergessen:** `daten\admin.js` löschen und beim nächsten Öffnen neu festlegen.
- **Mit Anmeldung** (Webspace, lokale Variante mit Anmeldung) öffnet ein angemeldeter **Administrator** den Admin-Bereich ohne dieses Passwort; andere Benutzer erhalten keinen Zugang. `admin.js` wird dort nicht verwendet.
- **Benutzer mit Anmeldung:** Beim Zugang beantragen wird die **Telefonnummer** erfasst (Pflicht; änderbar unter „Mein Konto“; Webspace: Spalte `benutzer.telefon`, lokal: `telefon` in `daten\benutzer.js`). Die Module schlagen am Deckblatt den angemeldeten Benutzer als Sachbearbeiter (Abrechnung bzw. Bautagebuch) vor und setzen dessen Telefonnummer in das Feld Tel.-Nr., wenn es leer ist oder eine E-Mail-Adresse enthält – nur, wenn der Sachbearbeiter der angemeldete Benutzer ist.
- Wie jeder Schutz im Browser wirkt das nicht gegen jemanden, der die Dateien im Programmordner bearbeiten kann.

---

## 10a. Lizenz (`daten/lizenz.js`)

Die Lizenzdaten stehen nicht mehr in den Modulen, sondern einmal je Programmordner in `daten/lizenz.js` (lokale Variante: `lokal/daten/lizenz.js`, Webspace: `app/daten/lizenz.js`). Alle Module und die Startseiten lesen sie und zeigen sie in der Fußzeile an.

```js
window.LICENSE = {
  holder:     'Musterfrau Bau GmbH',      // Lizenznehmer
  id:         'LIC-2026-0042',            // Lizenz-ID
  issued:     '2026-01-15',               // ausgestellt am
  validUntil: 'unbefristet',              // JJJJ-MM-TT oder 'unbefristet'
  edition:    'extended',                 // 'light' | 'pro' | 'extended'
  copyright:  '© 2026 … · GNU AGPL-3.0-or-later',
};
```

| Feld | Wirkung |
|---|---|
| `holder`, `id` | Fußzeile „Lizenz: ID · Lizenznehmer“; Startseite „Lizenz ID · Lizenznehmer · Edition · gültig bis …“ |
| `validUntil` | Ist das Datum überschritten, steht „abgelaufen am …“ in Rot. Die Module bleiben benutzbar. |
| `edition` | Funktionsumfang: `light` Kern; `pro` zusätzlich Änderungshistorie; `extended` zusätzlich Dashboard und PDF-Report |

Fehlt die Datei, zeigen Module und Startseiten „keine Lizenzdatei“, der Funktionsumfang ist `extended`. Das ist ein Vertriebsmodell, kein Kopierschutz. Die Angaben betreffen nur die Anzeige in der Fußzeile, nicht die Rechte an der Software.

**Software-Lizenz:** Die LV-Module sind freie Software unter der GNU Affero General Public License, Version 3 oder später (`AGPL-3.0-or-later`, © 2026 Ing. Anton Lerchster). Der Lizenztext liegt als `LICENSE.txt`, die Lizenzen der Bibliotheken und Schriften als `THIRD-PARTY-NOTICES.txt` im Programmordner, in `lokal\` sowie am Webspace im Hauptordner und in `app\` (erzeugt von `make_rechtliches.py`). Die Seite „Lizenz und Quellcode“ (Webspace `index.php?s=lizenz`, lokal `index.html#lizenz`) nennt die Adresse des Quellcodes aus den Betreiberdaten (Feld `quellcode`). Eine Vorlage liegt unter `daten/lizenz.js` in der Dokumentation (`spec/daten/lizenz.js`). Bei Updates wird die Datei nicht überschrieben.

## 10b. Barrierefreiheit

Ziel ist WCAG 2.1 Stufe AA (EN 301 549). Alle vier Module bekommen dieselbe Schicht aus `a11y_code.py`, eingebaut über `gemeinsam()`. Sie arbeitet am fertigen Seiteninhalt und braucht keine Änderung an den Renderfunktionen:

| Bereich | Umsetzung |
|---|---|
| Struktur | Hauptbereich (`role=main`), Fußzeile, Registerleiste als Tabs (`tablist`/`tab`/`tabpanel`, Pfeiltasten), Sprunglink „Zum Inhalt springen“ |
| Tastatur | anklickbare Gruppen und Kurztexte sind Schalter (Tab, Enter, Leertaste, `aria-expanded`); ←/→ klappt Gruppen; ↑/↓ springt in Mengenfeldern zur vorigen/nächsten Position; F4 öffnet den Mengenrechner; Alt+Enter die Position im Detail |
| Dialoge | `role=dialog`, `aria-modal`, Name aus der Überschrift; Fokus springt hinein, bleibt im Dialog und kehrt danach zurück; Esc schließt |
| Felder | Namen aus Beschriftung, Spaltenkopf und Zeile, Mengenfelder „Menge OZ Kurztext“; Tabellenköpfe mit `scope`; Meldungen über `aria-live` |
| Darstellung | Kontrast ≥ 4,5 : 1 in Hell und Dunkel, sichtbarer Fokusrahmen, unterstrichene Links, `prefers-reduced-motion`, Windows-Kontrastmodus |

Geprüft wird mit axe-core in allen Reitern und Dialogen, hell und dunkel, und mit einem Tastaturtest. Die Erklärung zur Barrierefreiheit steht auf den Startseiten (Webspace `index.php?s=barrierefreiheit`, lokal `index.html#barrierefreiheit`). Nicht barrierefrei sind die PDF-Ausgaben (nicht getaggt); Excel und XML enthalten dieselben Daten.

## 10c. Sprachen (Deutsch / Englisch)

Die Oberfläche gibt es auf Deutsch und auf Englisch (British English). Die Fachbegriffe stehen im Glossar `spec/Glossar-DE-EN.md`.

| Teil | Umsetzung |
|---|---|
| Wörterbücher | `i18n/*.tsv` (Zeile: deutscher Text, Tabulator, englischer Text; `{0}`, `{1}` … für Zahlen oder eingesetzte Werte). `gemeinsam.tsv` und `module.tsv` für die Module, `seiten.tsv` für Start-, Anmelde- und Admin-Seiten, `mails.tsv` für E-Mails |
| Module | Sprachschicht aus `i18n_code.py`, eingebaut über `gemeinsam()`. Sie übersetzt den fertigen Seiteninhalt (Texte, `title`, `placeholder`, `aria-label`) sowie `alert`/`confirm`/`prompt`. LV-Inhalte (Kurz- und Langtexte, Gruppen, Einheiten), Eingabefelder und Elemente mit `data-i18n="nein"` bleiben unverändert |
| Startseiten | `lib/i18n.js` (lokal, Cockpit) bzw. `assets/i18n.js` (Webspace), erzeugt von `make_i18n.py` |
| Wahl | Schalter DE/EN neben Hell/Dunkel. Gespeichert im Browser (`localStorage` `lv-sprache`) und als Cookie `lv_sprache` für den Server. Ohne Wahl gilt die Browsersprache |
| Webspace | `auth/sprache.php` übersetzt E-Mails zeilenweise. Die Sprache je Benutzer steht in der Spalte `benutzer.sprache` (wird bei älteren Datenbanken automatisch ergänzt); E-Mails gehen in der Sprache des Empfängers |
| Dateien | XML-Elementnamen, Dateiendungen und Dateinamen bleiben deutsch, damit deutsche und englische Benutzer dieselben Dateien austauschen. Zahlen und Datum bleiben österreichisch (1.234,567 · 15.11.2026) |

| PDF und Excel | Ausgabesprache im Kopf jedes Moduls: „wie Oberfläche“ (Standard), Deutsch oder Englisch (`localStorage` `lv-ausgabe`). Übersetzt wird zentral beim Schreiben: jsPDF (`text`, `splitTextToSize`, `getTextWidth`) und Excel (`XLSX.write`: Zellen und Blattnamen). Für Ausgaben gelten strengere Regeln (keine kurzen Muster auf Kurztexte), LV-Inhalte und Zahlenformate bleiben unverändert. Dateinamen, XML und CSV bleiben deutsch |
| Rechtstexte | Englische Fassung als unverbindliche Übersetzung (`rechtliches_text_en.py`) mit dem Hinweis, dass nur die deutsche Fassung gilt, und einem Link darauf (`?sprache=de`) |

Stand der Umsetzung: alle vier Module, alle Start-, Anmelde- und Admin-Seiten samt E-Mails, PDF- und Excel-Ausgaben und Rechtstexte (Stufen 1 bis 3). `i18n/module.tsv` enthält die Texte von LV-digBtb, LV-Abrechner und LV-Gutschrift sowie der Ausgaben.

## 10d. Datenpaket (`lv-austausch` Version 1.0)

Ein Datenpaket fasst die Dateien zusammen, die ein Modul an das nächste weitergibt, z. B. zum Versand per E-Mail. Es ist ein ZIP mit den Dateien und einem Verzeichnis `manifest.json`. Die Einzeldateien werden weiterhin wie bisher im Projektordner gespeichert; das Paket kommt zusätzlich in den Unterordner **`Austausch\`** (ohne Projektordner: Download).

**Erzeugt wird es automatisch bei:**

| Modul | Auslöser | `art` | Inhalt |
|---|---|---|---|
| LV-Viewer | „Daten WFM“ | `wfm` | `Leistungsverzeichnis.pdf`, `Leistungsverzeichnis.xml` (neutrale Mengen-XML). Die Excel-Datei der WFM-Lösung ist nicht im Paket. |
| LV-digBtb (Auftraggeber) | „Leistung bestätigen“ | `bestaetigung` | `Bestaetigung_….xml` (5.7) |
| LV-digBtb | „Zur Abrechnung weiterleiten“ | `bautagebuch` | geladene Mengen-XML, `.dbtb`, Anlagen der weitergeleiteten Leistung (`Anlagen/<Leistung>/…`, für die Dokumentation zum Beleg) |
| LV-Abrechner, Gutschriftverfahren | „Abrechnung (.abrv) erstellen“ | `abrechnung` | geladene Mengen-XML, `.abrv`, PDF-Aufstellung, `_Dokumentation.zip` (falls vorhanden) |
| LV-Abrechner, Rechnungslegung | „Rechnung erstellen“ | `rechnung` | Rechnungs-XML und -PDF, `_Dokumentation.zip` (falls vorhanden) |
| LV-Gutschrift | „Gutschrift erstellen“ | `gutschrift` | Gutschrift-PDF, bei Schluss- und Gesamtgutschrift die XML, `_Dokumentation.zip` (falls vorhanden) |

Auch „Beleg erneut speichern“ erzeugt ein neues Paket. Nie im Paket: die ONLV (jede Seite arbeitet mit ihrer eigenen), Bearbeitungsstände (`.lvabr`, `.lvgs`, `.lvprj`) und Excel-Dateien.

**Name:** `Austausch_<Art>_<BM-Nr>_<PE-Nr>_<Baulos>[_<Leistung bzw. Belegnummer>]_<JJJJ-MM-TT_HHMM>.zip`, z. B. `Austausch_Abrechnung_4711_PE-0815_Musterdorf-Nord_AB-2026-S1-00008_2026-11-16_1642.zip`. Leere Felder entfallen; ist das Deckblatt leer, steht statt dessen der LV-Code im Namen.

**Projekt statt Ausschreibung:** Maßgeblich ist die Projektkennung des Auftraggebers aus dem Deckblatt der neutralen Mengen-XML (BM-Nr., PE-Nr., Baulos). Sie bleibt gleich, wenn das Projekt neu ausgeschrieben wird und ein anderer Auftragnehmer mit eigener ONLV (anderer LV-Code) die Ausführung übernimmt. LV-Code und Auftragnehmer stehen im Manifest nur zur Information.

**`manifest.json`:**

```json
{
  "format": "lv-austausch", "version": "1.0", "art": "abrechnung",
  "erstellt": "2026-11-16T15:42:10.000Z",
  "modul": { "name": "LV-Abrechner", "version": "1.8.0" },
  "absender": { "sachbearbeiter": "Maria Muster", "benutzer": "" },
  "projekt": { "bmnr": "4711", "pe": "PE-0815", "baulos": "Test", "plannr": "", "vorhaben": "…", "auftraggeber": "…",
               "lvcode": "MUSTER 2026-1", "lvbezeichnung": "…", "auftragnehmer": "MUSTERFRAU Bau GmbH" },
  "beleg": { "art": "abrechnung", "nr": "AB-2026-S1-00008", "datum": "2026-05-05", "titel": "Teilabrechnung 2", "leistung": "Teilleistung 2", "von": "2026-04-01", "bis": "2026-04-30" },
  "dateien": [
    { "name": "Leistungsverzeichnis.xml", "typ": "mengen-xml", "groesse": 48211, "sha256": "…" },
    { "name": "AB-2026-S1-00008.abrv", "typ": "abrechnung", "groesse": 9120, "sha256": "…" }
  ]
}
```

`typ`: `mengen-xml`, `bautagebuch`, `bestaetigung`, `abrechnung`, `rechnung-xml`, `gutschrift-xml`, `pdf`, `dokumentation`, `anlage`. `beleg` ist beim WFM-Paket `null`, beim Bautagebuch-Paket steht dort die weitergeleitete Leistung.

**Laden (Drag & Drop):** Datenpakete und Einzeldateien können auf das geöffnete Modul gezogen werden, auch mehrere auf einmal. Auf dem Startbildschirm darf die ONLV mitgezogen werden; das Paket wird dann nach dem Laden der ONLV übernommen (ohne ONLV wird es vorgemerkt).

1. Prüfung: `manifest.json` vorhanden, jede Datei vorhanden, Größe und SHA-256 stimmen, keine fremden Dateien. Bei Abweichungen und bei anderer Projektkennung (BM-Nr., PE-Nr., Baulos – soweit auf beiden Seiten eingetragen) wird nachgefragt. Ein anderer LV-Code wird nur als Hinweis gemeldet.
2. Ablage: Die Dateien werden im Projektordner gespeichert (Anlagen in ihre Unterordner). Gibt es dort schon eine andere Fassung, wird gefragt, ob sie ersetzt wird. Dieselbe Datei wird nicht noch einmal geschrieben.
3. Übernahme in dieser Reihenfolge: Mengen-XML → `.dbtb` → `.abrv` bzw. Rechnungs-/Gutschrift-XML. Eine bereits geladene, gleiche Mengen-XML wird übersprungen; bei einer anderen wird gefragt. Die `.dbtb` wird aus dem Projektordner geöffnet, damit der Abrechner den Vermerk zurückschreiben kann.
4. Was das Modul nicht braucht (PDF, Dokumentation, Dateien für andere Module), wird nur abgelegt und in der Meldung genannt.

| Modul | übernimmt |
|---|---|
| LV-Viewer | Mengen-XML; Rechnungs- und Gutschrift-XML (Ist-Mengen, nur Schluss- und Gesamtbelege) |
| LV-digBtb, LV-digBtb mobil | Mengen-XML, `.dbtb` (beim Auftraggeber: zur Bestätigung, 5.7), Bestätigung |
| LV-Abrechner | Mengen-XML, `.dbtb`, Bestätigung |
| LV-Gutschrift | Mengen-XML, `.abrv` mit `_Dokumentation.zip` |

Ein ZIP ohne `manifest.json` (z. B. eine `_Dokumentation.zip`) ist kein Datenpaket und wird nicht geladen.

**Mengen-XML aus einem anderen LV:** Passt der LV-Code der Mengen-XML nicht zur geladenen ONLV, übernehmen LV-digBtb, LV-Abrechner und LV-Gutschrift sie ohne Rückfrage und zeigen nur einen Hinweis. Die Positionen werden über die Positionsnummer zugeordnet, nicht zuordenbare dokumentiert (wie bisher).

**Projektordner für alle Module:** Der Browser führt ein gemeinsames Verzeichnis (IndexedDB `lv-projektordner`, je Browser und Rechner): Projektkennung `p:<bmnr>|<pe>|<baulos>` und LV-Code `lv:<lvcode>` → Projektordner, dazu die zuletzt verwendeten Ordner. Wird in einem Modul ein Projektordner gewählt, übernehmen ihn die anderen Module automatisch, sobald ONLV (gleicher LV-Code), Mengen-XML oder Datenpaket (gleiche Projektkennung) geladen sind; ein neuer LV-Code desselben Projekts wird dabei mit eingetragen. Verlangt der Browser eine Freigabe, genügt ein Klick auf „📁 … verwenden“. Ist für das Projekt noch kein Ordner bekannt, erscheint unter dem Kopf der Hinweis mit dem aktuellen und den zuletzt verwendeten Ordnern und „Anderen Ordner wählen …“. Webspace und lokale Variante haben getrennte Verzeichnisse. Versand per E-Mail folgt in Phase 2; Signatur und Verschlüsselung können später über das Manifest ergänzt werden.

## 10e. LV-digBtb mobil (Smartphone)

Variante von LV-digBtb für Android und iPhone (`lv-digbtb-mobil_100.html`, nur Webspace, gleiches Modulrecht wie LV-digBtb). Berechnung, Prüfsummen, `.dbtb`, Anlagen und Datenpakete sind dieselben wie in LV-digBtb; nur Oberfläche und Ablage sind anders.

| Thema | Umsetzung |
|---|---|
| Ablage | Smartphones können im Browser keinen Ordner freigeben. Jedes Projekt ist ein Ordner im **Gerätespeicher** des Browsers (IndexedDB `lv-mobil-speicher`, `/Projekte/<Projekt>/`) mit demselben Aufbau wie ein Projektordner: `.onlv`, Mengen-XML, `.dbtb`, `Anlagen\T1\…`, `Austausch\`, dazu `projekt.json` (Name, ONLV, LV-Code, Baulos, letzte Änderung). Nichts davon geht an den Server. |
| Projekt anlegen | „＋ Neues Projekt aus Dateien“: ONLV (Pflicht) mit Mengen-XML, Datenpaket oder `.dbtb` – mehrere Dateien auf einmal. Ohne Mengen-XML: hinzufügen oder „Ohne Planung beginnen“. |
| Erfassen | Positionen als Karten mit Suche (Pos.-Nr., Kurztext) und Filter (mit Soll / erfasst / alle); Menge mit Zifferntastatur (Komma oder Punkt), Mengenrechner, Anmerkung, Fotos (Kamera), Video- und Sprachaufnahmen, Beilagen. Pflicht-Anmerkung bei Überschreitung wie in LV-digBtb. Gespeichert wird automatisch (`.dbtb` im Gerätespeicher). |
| Weiterleiten | Wie in LV-digBtb: Prüfsumme, Sperre, Datenpaket `bautagebuch` (Mengen-XML, `.dbtb`, Anlagen der Leistung). Danach „📤 Teilen“ über das Teilen-Menü des Handys (E-Mail, Teams, OneDrive …) oder „⬇ Speichern“. Am PC wird das Paket auf LV-Abrechner bzw. LV-digBtb gezogen (Abschnitt 10d). |
| Tagebuch | Reiter „📓 Tagebuch“: Tagesbericht des Tages, „＋ Notiz / Foto“, Liste nach Tagen (5.6). Auftraggeber starten dort und bestätigen Leistungen des Auftragnehmers (5.7); der Reiter „Erfassen“ ist für sie gesperrt. |
| Zwischenstand | „📤 Zwischenstand senden“: Datenpaket `bautagebuch` ohne Beleg mit `.dbtb` und allen Anlagen, z. B. zum Weiterarbeiten in LV-digBtb am PC. |
| Offline | Service Worker `lv-digbtb-mobil-sw.js` hält das Programm (Seite, `lib/`, Schriften) am Gerät; App-Manifest `lv-digbtb-mobil.json` („Zum Startbildschirm hinzufügen“). Ohne Netz startet die App aus dem Gerät; für Programm-Updates ist eine Anmeldung nötig. Die Daten liegen nicht im Service Worker, sondern im Gerätespeicher. |
| Speicher | Der Browser wird um dauerhafte Speicherung gebeten. Beim iPhone liegen die Daten der App am Home-Bildschirm getrennt von Safari – immer dieselbe App verwenden. „Projekt löschen“ entfernt ein Projekt samt Fotos vom Gerät. |

Die Webspace-Startseite zeigt für Benutzer mit Recht LV-digBtb einen QR-Code zum Öffnen am Handy.

## 10f. Hilfe (F1, Umschalt+F1) – Bedienungsanleitungen und Technische Dokumentation

F1 bzw. „❓ Hilfe“ (LV-digBtb mobil: „?“, Startseite: Link „Hilfe“) öffnet die Bedienungsanleitung als PDF beim Kapitel, in dem man gerade arbeitet (offener Dialog vor aktivem Register). Die PDFs haben feste Namen ohne Version:

| Datei | Webspace | lokal |
|---|---|---|
| `Bedienungsanleitung_LV-Viewer.pdf`, `…_LV-digBtb.pdf`, `…_LV-Abrechner.pdf`, `…_LV-Gutschrift.pdf`, `Technische-Programmbeschreibung_LV-Viewer.pdf` | `app/docs/` (über `app.php`, nur angemeldet) | `docs\` |
| `Bedienungsanleitung_LV-digBtb-mobil.pdf` | `app/docs/` | – |
| `Bedienungsanleitung_LV-Module_Startseite-Verwaltung.pdf` | `assets/hilfe/` (öffentlich, auch vor der Anmeldung) | `docs\` |
| englisch: `User-Manual_LV-Viewer.pdf`, `…_LV-digBtb.pdf`, `…_LV-Abrechner.pdf`, `…_LV-Gutschrift.pdf`, `Technical-Description_LV-Viewer.pdf` | `app/docs/` | `docs\` |
| englisch: `User-Manual_LV-digBtb-mobil.pdf` | `app/docs/` | – |
| englisch: `User-Manual_LV-Module_Start-Page-Administration.pdf` | `assets/hilfe/` | `docs\` |
| Technische Programmbeschreibungen `Technische-Programmbeschreibung_LV-Viewer.pdf`, `…_LV-digBtb.pdf`, `…_LV-Abrechner.pdf`, `…_LV-Gutschrift.pdf`, `…_LV-Module_Startseite-Verwaltung.pdf` | `app/docs/` (nur angemeldet) | `docs\` |
| `Technische-Programmbeschreibung_LV-digBtb-mobil.pdf` | `app/docs/` | – |
| englisch: `Technical-Description_LV-Viewer.pdf`, `…_LV-digBtb.pdf`, `…_LV-digBtb-mobil.pdf` (nur Webspace), `…_LV-Abrechner.pdf`, `…_LV-Gutschrift.pdf`, `…_LV-Module_Start-Page-Administration.pdf` | `app/docs/` | `docs\` |

Aufgerufen wird `docs/<Datei>?s=<Seite>#page=<Seite>`. Die Seite je Kapitel steht in `hilfe/hilfe_seiten.json` (`{"viewer": {"5.3": 11, …}, …, "start": {…}, "en": {"viewer": {"5.3": 10, …}, …}}`) und wird beim Bau in `lib/lv-barrierefrei.js`, `auth/hilfe_seiten.php` (`['de' => […], 'en' => […]]`) und `lokal/index.html` (`HILFE_START = {de: …, en: …}`) eingesetzt (`make_hilfe.py <PDF-Ordner> <Seiten.json> --en <PDF-Ordner EN> <Seiten EN.json> --tpb <TPB-Ordner> <TPB-Seiten.json> --en-tpb <TPB-Ordner EN> <TPB-Seiten EN.json>`). Die Seiten der Technischen Programmbeschreibungen stehen unter `tpb` bzw. `en.tpb` (`{"tpb": {"viewer": {"3.2": 7, …}, "start": {…}}, "en": {…, "tpb": {…}}}`), in `hilfe_seiten.php` unter `tpb_de`/`tpb_en`, lokal in `HILFE_START.tpb_de`/`.tpb_en`.

**Sprache:** Bei englischer Oberfläche (`lvSprache() === "en"`) öffnen F1 und „❓ Help“ die englische Anleitung mit denselben Kapitelnummern, aber eigenen Seitenzahlen (`HILFE_SEITEN.en`). Fehlen die englischen Seiten, gilt die deutsche Anleitung. Am Webspace trägt der Link „Hilfe“ der Startseite `data-de` und `data-en`; `assets/konto.js` wählt beim Klick bzw. F1 nach der aktuellen Sprache.

**Umschalt+F1 – Technische Dokumentation:** Umschalt+F1 bzw. Umschalt+Klick auf „❓ Hilfe“/„Hilfe“ öffnet die Technische Programmbeschreibung des Moduls bzw. der Startseite, ebenfalls in der Sprache der Oberfläche. Das Kapitel der Bedienungsanleitung wird auf ein Kapitel der Beschreibung abgebildet (Module: `TPB_KAPITEL` in `lib/lv-barrierefrei.js`, längster passender Präfix, sonst Kapitel 1; Webspace-Startseite: `hilfe_link()` in `auth/seiten.php`, Link-Attribute `data-tde`/`data-ten`; lokal `TPB_START` in `index.html`). Die Beschreibung der Startseite liegt – anders als ihre Bedienungsanleitung – nicht öffentlich, sondern in `app/docs/`.

Nach einer neuen Anleitung: `make_hilfe.py` und den Bau der Module erneut laufen lassen. Fehlt ein PDF, meldet der Browser „nicht gefunden“ – die Module selbst laufen weiter.

---

## 11. Interne Dateien

| Datei | Modul | Zweck |
|---|---|---|
| `.lvprj` | LV-Viewer | Projektdatei des Planers: vollständiger Stand mit eingebettetem LV, Mengen, Deckblatt, Nachträgen mit Preis, Ist-Mengen und Historie. Format wie die bisherige Mengen-XML (Version 1.0). Wird nicht weitergegeben. |
| `.lvabr` | LV-Abrechner | Bearbeitungsstand: Firmenwahl, abgerechnete Leistungen (`id`, `pruefsumme`, Belegnummer, Netto), im Abrechner erfasste Leistungen, geänderte Mengen, Abweichungen, Historie. JSON, verlässt den Auftragnehmer nicht. |
| Browser-Speicher | alle | nur Komfort: automatische Zwischenspeicherung, Ansicht, zuletzt verwendeter Ordner |

---

## 12. Dateinamen

| Datei | Name |
|---|---|
| neutrale XML | `LV-Mengen_<LV-Code>_<Baulos>.xml` |
| WFM-Paket (nur LV-Viewer) | `Leistungsverzeichnis.xls`, `.pdf`, `.xml` |
| Bericht LV-Abrechner | PDF (Deckblatt, Geplante LV-Mengen, Digitales Bautagebuch, Abrechnung mit Einheitspreis und Menge × EP) und Excel mit den Blättern `Deckblatt`, `LV-Mengen`, `digBtb`, `Abrechnung` |
| Bautagebuch | `Bautagebuch_<LV-Code>_<Baulos>.dbtb`, beim Auftraggeber `Bautagebuch-AG_<LV-Code>_<Baulos>.dbtb` |
| Bestätigung der Leistung | `Bestaetigung_<LV-Code>_<Leistung>_<JJJJ-MM-TT>.xml` |
| Abrechnung (GS) | `<Abrechnungsnummer>.abrv` und `.pdf` |
| Rechnung | `Rechnung_<Rechnungsnummer>.xml` und `.pdf` |
| Gutschrift | `<Gutschriftnummer>.pdf` und (Schluss-/Gesamtgutschrift) `.xml`, z. B. `400123KL260001.pdf` |
| Dokumentation zum Beleg | `<Beleg>_Dokumentation.zip` |
| Anlage im Bautagebuch | `Anlagen/<Leistung>/<Pos.-Nr.>_<lfd. Nr.>_<Name>`, Dokumentation: `Anlagen/Tagebuch_<Datum>/Bericht_…` bzw. `Eintrag-<HHMM>_…` |
| Datenpaket | `Austausch/Austausch_<Art>_<LV-Code>[_<Leistung bzw. Beleg>]_<JJJJ-MM-TT_HHMM>.zip` (Abschnitt 10d) |

Zeichen, die Windows in Dateinamen nicht erlaubt, werden durch `-` ersetzt.

---

## 13. LV-Gutschrift

Der Auftraggeber prüft die Abrechnungen des Auftragnehmers und stellt die Gutschrift aus (§ 11 Abs. 7 UStG).

**Ablauf**

1. ONLV des Auftraggebers laden. Ihre Einheitspreise sind **maßgeblich**; Optionsaufschlag aus der ONLV bzw. `daten/lv-einstellungen.js`.
2. Neutrale XML laden (Soll, Deckblatt).
3. Im Reiter „Prüfung & Gutschrift“ eine oder mehrere `.abrv` importieren. Jede `.abrv` wird eine Leistung (Teil-, Schluss- oder Gesamtleistung); gereiht nach Leistungszeitraum. Abgelehnt werden Rechnungen (`verfahren="RE"`) und bereits importierte Belegnummern; ein anderer LV-Code oder eine doppelte Leistungsnummer wird nur nach Rückfrage übernommen.
4. Prüfung: Die Mengen „diese Leistung“ der `.abrv` sind die Ausgangswerte. Der Auftraggeber kann jede Menge ändern und Positionen ergänzen; **jede Änderung braucht eine Begründung** (sonst keine Gutschrift). Leistungen ohne `.abrv` kann er selbst erfassen (wie Abschnitt 6.4).
5. Angezeigt werden: LV-Prüfsumme der `.abrv` ≠ ONLV des Auftraggebers, abweichende Einheitspreise, Positionen, die im LV des Auftraggebers fehlen, abweichender Optionsaufschlag und „bisher“-Mengen des Auftragnehmers, die von den bisher geprüften Mengen abweichen.
   **Dokumentation des Auftragnehmers:** Verweist die `.abrv` auf ein `_Dokumentation.zip` (`<dokumentation datei sha256>`), liest LV-Gutschrift es aus dem Datenpaket, aus dem Projektordner oder über „📂 Dokumentation (ZIP) wählen …“ (es kann auch gemeinsam mit der `.abrv` gewählt werden). Anmerkungen, Fotos, Beilagen sowie Video- und Sprachaufnahmen stehen dann bei den Positionen (📎, nur zur Ansicht), dazu „📄 Dokumentation.pdf“. Stimmt die Prüfsumme nicht mit der `.abrv` überein, erscheint eine Warnung. Ältere Pakete ohne `dokumentation.xml`: Anlagen werden aus den Dateinamen zugeordnet, Anmerkungen stehen nur in `Dokumentation.pdf`. Die Dokumentation wird mit der Gutschrift als `_Dokumentation.zip` weitergegeben.
6. Gutschrift erstellen wie Abschnitt 6.1 mit den geprüften Mengen und den Preisen des Auftraggebers: Teilgutschrift nur diese Leistung ohne Abzug, Schlussgutschrift kumulativ abzüglich aller Teilgutschriften dieses LV, **20 % USt**.

| Leistung | Gutschrift |
|---|---|
| Teilleistung n | n. Teilgutschrift |
| Schlussleistung | Schlussgutschrift |
| Gesamtleistung | Gutschrift |

**Gutschrift-PDF** (`<Gutschriftnummer>.pdf`): Aussteller (Auftraggeber) mit Anschrift und UID, Empfänger (Auftragnehmer laut `.abrv`) mit Anschrift, UID, Lieferantennummer und Bankverbindung, Bestellnummer, Gutschriftnummer und -datum, Bezug auf die Abrechnung des Auftragnehmers, Leistung und Leistungszeitraum, LV-Code, Baulos, BM-/PE-Nr., Positionen (EP, bisher, diese, gesamt, Betrag), Optionsaufschlag, Abzug früherer Gutschriften, Netto, USt 20 %, Brutto, daneben die Kontierung (Auftragsnummer, Anteil, Betrag, wie 6.2), darunter Zahlungsbedingungen und Grußformel. Dazu die Tabelle der geprüften Änderungen mit Begründung, Datum und Bearbeiter sowie die abweichenden Einheitspreise.

**LAA-Nr. / Auftragsaufteilung (Kontierung):** Am Deckblatt von LV-Gutschrift änderbar. Vorgabe ist die Aufteilung der Mengen-XML; „↺ aus Mengen-XML“ stellt sie wieder her. Maßgeblich ist der Anteil in %; der Betrag netto ist der Anteil am **offenen Netto-Betrag der nächsten Gutschrift** (erste Leistung ohne Gutschrift, Rundungsrest auf die letzte Zeile). Die Anteile müssen 100 % ergeben, sonst wird keine Gutschrift erstellt. Die Aufteilung gilt, bis sie wieder geändert wird, und steht in der `.lvgs`. Jede Gutschrift hält ihre Aufteilung mit den Beträgen fest (PDF: Kontierung; XML: `<laa nr bez pct betrag>`, bei Abweichung von der Mengen-XML `<laa-aufteilung geaendert="ja">`).

**Gutschrift-XML** (`<Gutschriftnummer>.xml`): nur bei **Schlussgutschrift** und **Gutschrift** (nicht bei Teilgutschriften). Aufbau wie die Rechnungs-XML (Abschnitt 6) mit `verfahren="GU"`: `<beleg art="gutschrift" titel nr datum>`, `<bezug abrechnung datum netto datei>` (Abrechnung des Auftragnehmers), `<leistung>`, `<lv>`, `<auftraggeber>` (Aussteller), `<auftragnehmer>` (Empfänger mit UID, IBAN, Lieferantennummer), `<deckblatt>`, `<positionen>` mit den geprüften Mengen (`menge-abrechnung` = Wert laut `.abrv`, wenn geändert), `<pruefung>` mit den Änderungen und Begründungen, `<summen basis="gesamt">` mit `<vorherig>` je Teilgutschrift, `netto`, `ust-satz`, `ust`, `brutto`. Wird z. B. im LV-Viewer für den Soll-Ist-Vergleich gelesen (6.2a).

**Stammdaten des Auftraggebers** (eigene Dateien im Ordner `daten`, gepflegt im Admin-Bereich der LV-Gutschrift):

| Datei | Inhalt |
|---|---|
| `gutschrift-firmendaten.js` | `window.FIRMENDATEN` wie Abschnitt 7, aber für den Auftraggeber: `id`, `bezeichnung`, `onlv` (Erkennung über den ONLV-Block `auftraggeber`), `name`, `strasse`, `plz`, `ort`, `land`, `telefon`, `email`, `uid`, `firmenbuch`, `gericht`, `zahlungsbedingungen` (unten auf der Gutschrift, wie Abschnitt 7), `nummernkreis.gutschrift.muster` (empfohlen `{lieferantennr}{standort}{jj}{nr:4}`, Abschnitt 8; Standard für neue Firmen) |
| | dazu `auftragnehmer`: `[{ onlvName, lieferantennr, uid, iban, bic, bank }]` – Stammdaten der Gutschriftempfänger; die Lieferantennummer (hier oder aus der `.abrv`) und die Bestellnummer (LV-Einstellungen des Auftraggebers) sind auf der Gutschrift **Pflicht**. Weicht die Bestellnummer der `.abrv` ab, zeigt LV-Gutschrift einen Hinweis und verwendet die eigene (Tabelle „Auftragnehmer“ im Firmendaten-Dialog). Ausgefüllte Werte gehen den Angaben aus der `.abrv` vor, leere werden aus ihr übernommen. Die UID-Nummer des Auftragnehmers ist Pflicht bei Gutschriften über 10.000 € brutto. |
| `gutschrift-nummernkreise.json` | wie Abschnitt 8, Kreis `gutschrift` |

Beispiel: `daten/gutschrift-firmendaten.js` und `daten/gutschrift-nummernkreise.json` (Musterdaten).

**`.lvgs`** (Bearbeitungsstand, JSON, `format: "lv-gutschrift"`): wie `.lvabr`, zusätzlich `abrv` (importierte Abrechnungen als Text), `korrektur` (geprüfte, noch nicht gutgeschriebene Änderungen), `eigene` (selbst erfasste Leistungen) und `belege` (erstellte Gutschriften mit allen Daten).

## 14. Offene Punkte

- LV-Gutschrift: XML der Gutschrift für SAP; Rückmeldung an den Auftragnehmer.
- Bestätigung der Leistung durch den Auftraggeber verpflichtend machen (Einstellung je Projekt); Bestätigung einzelner Positionen.
- Dokumentation: Bautagebuch ganz ohne ONLV; Wetter automatisch; Unterschrift am Tagesbericht.
- Datenpaket Phase 2: Versand per E-Mail (`.eml` mit Anhang für Outlook klassisch und Thunderbird), Empfänger je Projekt, Textvorlagen DE/EN.
- Gemeinsame Bibliothek `lib/lv-core.js` für ONLV-Leser und Deckblatt-Logik (nach LV-digBtb).
- Die Beispieldaten in `daten/` sind Platzhalter und vor dem Einsatz zu ersetzen.
