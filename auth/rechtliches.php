<?php
// LV-Module – Impressum, Datenschutzerklärung, Nutzungsbedingungen, Lizenz und Quellcode
// Erzeugt von make_rechtliches.py aus rechtliches_text.py – Texte dort ändern.
// Die Betreiberdaten pflegt der Administrator unter Admin → Impressum (speicher/betreiber.json).
declare(strict_types=1);
if (!defined('LV_AUTH')) { http_response_code(403); exit; }

const RECHT_STAND = '02.12.2026';
const BETREIBER_FELDER = [
  ['name', 'Name bzw. Firma des Betreibers', '[Vor- und Nachname bzw. Firma]'],
  ['anschrift', 'Anschrift (Straße, PLZ Ort, Land)', '[Straße Hausnummer, PLZ Ort, Österreich]'],
  ['email', 'E-Mail-Adresse', '[E-Mail-Adresse]'],
  ['telefon', 'Telefon (zweite Kontaktmöglichkeit)', '[Telefonnummer]'],
  ['gegenstand', 'Unternehmensgegenstand', 'Entwicklung und Bereitstellung von Software zur Bearbeitung und Abrechnung von Leistungsverzeichnissen nach ÖNORM A2063'],
  ['gegenstand_en', 'Unternehmensgegenstand auf Englisch (für die englische Fassung; leer = deutscher Text)', 'Development and provision of software for editing and billing bills of quantities under ÖNORM A2063'],
  ['uid', 'UID-Nummer (falls vorhanden)', ''],
  ['firmenbuch', 'Firmenbuchnummer (falls eingetragen)', ''],
  ['firmenbuchgericht', 'Firmenbuchgericht', ''],
  ['kammer', 'Kammermitgliedschaft (falls vorhanden), z. B. Wirtschaftskammer Kärnten, Fachgruppe UBIT', ''],
  ['behoerde', 'Gewerbebehörde (falls vorhanden), z. B. Bezirkshauptmannschaft …', ''],
  ['gerichtsstand', 'Gerichtsstand (Ort)', '[Ort des Betreibers]'],
  ['quellcode', 'Adresse des Quellcodes (z. B. GitHub-Repository; nach der AGPL anzugeben, wenn die Software anderen über ein Netzwerk bereitgestellt wird)', ''],
  ['hosting', 'Hostinganbieter (Name bzw. Firma; bei eigenem Server: Betreiber des Servers)', 'easyname GmbH'],
  ['hosting_anschrift', 'Anschrift des Hostinganbieters (Straße, PLZ Ort, Land)', 'Canettistraße 5/10, 1100 Wien, Österreich'],
];
const RECHT_SEITEN = [
  'impressum' => ['Impressum', '<h2>Angaben gemäß § 5 E-Commerce-Gesetz und Offenlegung gemäß § 25 Mediengesetz</h2>
<p><b>Medieninhaber und Betreiber</b><br>{{name}}<br>{{anschrift}}</p>
<p><b>Kontakt</b><br>E-Mail: {{email}}<span data-opt="telefon"><br>Telefon: {{telefon}}</span></p>
<p><b>Unternehmensgegenstand</b><br>{{gegenstand}}</p>
<p data-opt="uid"><b>UID-Nummer</b><br>{{uid}}</p>
<p data-opt="firmenbuch"><b>Firmenbuch</b><br>{{firmenbuch}}, {{firmenbuchgericht}}</p>
<p data-opt="kammer"><b>Kammermitgliedschaft</b><br>{{kammer}}</p>
<p data-opt="behoerde"><b>Gewerbebehörde</b><br>{{behoerde}}<br>Anwendbare Rechtsvorschriften: Gewerbeordnung, abrufbar unter <a href="https://www.ris.bka.gv.at" target="_blank" rel="noopener">www.ris.bka.gv.at</a></p>
<p><b>Grundlegende Richtung</b><br>Bereitstellung der LV-Module (LV-Viewer, LV-digBtb, LV-Abrechner, LV-Gutschrift) für freigeschaltete Nutzer. Die Website enthält keine meinungsbildenden Inhalte.</p>
<p><b>Hosting</b><br>{{hosting}}<br>{{hosting_anschrift}}<br>Auftragsverarbeiter gemäß Art. 28 DSGVO; ein Auftragsverarbeitungsvertrag wurde abgeschlossen.</p>
<h2>Urheberrecht und Lizenz</h2>
<p>LV-Module © 2026 Ing. Anton Lerchster. Die LV-Module sind freie Software unter der GNU Affero General Public License, Version 3 oder später (AGPL-3.0). Was das bedeutet und wo der Quellcode erhältlich ist, steht unter <a href="{{link_lizenz}}">Lizenz und Quellcode</a>. Mitgelieferte Bibliotheken und Schriften unterliegen ihren eigenen Lizenzen.</p>'],
  'datenschutz' => ['Datenschutzerklärung', '<p class="klein">Stand: {{stand}}</p>
<h2>1. Verantwortlicher</h2>
<p>{{name}}, {{anschrift}}<br>E-Mail: {{email}}<span data-opt="telefon"> · Telefon: {{telefon}}</span></p>

<h2>2. Was diese Website verarbeitet</h2>
<p>Die LV-Module laufen in Ihrem Browser. <b>Leistungsverzeichnisse, Mengen, Bautagebücher, Rechnungen, Gutschriften und Firmendaten werden nicht an den Server übertragen</b>, sondern lokal in Ihrem Programm- und Projektordner bzw. im Browser gespeichert. Das gilt auch für Fotos sowie Video- und Sprachaufnahmen im Bautagebuch; Kamera und Mikrofon werden nur nach Ihrer Freigabe im Browser und nur während einer Aufnahme verwendet. Bitte nehmen Sie Personen nur mit deren Einverständnis auf. Am Server werden nur die Daten für den Zugang verarbeitet:</p>
<ul>
<li><b>Benutzerkonto:</b> Name, Firma, E-Mail-Adresse, Passwort (nur als Prüfwert, nicht lesbar), Schlüssel für den Authenticator (verschlüsselt), Wiederherstellungscodes (nur als Prüfwerte), Status, Gruppen, Sprache und Zeitpunkte (Antrag, Bestätigung, Freischaltung, letzte Anmeldung, Passwortänderung).</li>
<li><b>Sicherheitsprotokoll:</b> Zeitpunkt, Ereignis (z. B. Anmeldung, Fehlversuch, Passwortänderung, Freischaltung), E-Mail-Adresse und IP-Adresse.</li>
<li><b>Sitzung:</b> ein technisch notwendiges Sitzungs-Cookie, solange Sie angemeldet sind, und ein Cookie für die gewählte Sprache. Es werden keine Cookies zu Werbe- oder Analysezwecken gesetzt.</li>
<li><b>E-Mails:</b> Bestätigung der Adresse, Freischaltung, Passwort zurücksetzen und Benachrichtigungen an den Administrator.</li>
<li><b>Server-Protokolle des Hosters:</b> Beim Aufruf jeder Website speichert der Webserver technisch bedingt Zugriffsdaten (z. B. IP-Adresse, Zeitpunkt, aufgerufene Adresse, Browser).</li>
</ul>
<p>Es gibt keine Analyse- oder Trackingdienste, keine Werbung und keine eingebundenen Inhalte Dritter; Schriften und Programmbibliotheken werden von diesem Server geladen. Der Microsoft Authenticator erzeugt die Anmeldecodes auf Ihrem Handy; dafür werden keine Daten von dieser Website an Microsoft übermittelt.</p>

<h2>3. Zwecke und Rechtsgrundlagen</h2>
<ul>
<li>Verwaltung des Zugangs, Anmeldung und zugehörige E-Mails: Art. 6 Abs. 1 lit. b DSGVO (Nutzungsverhältnis bzw. dessen Anbahnung).</li>
<li>Sicherheit (Schutz vor Missbrauch und Angriffen, Nachvollziehbarkeit von Änderungen) über das Sicherheitsprotokoll und die Server-Protokolle: Art. 6 Abs. 1 lit. f DSGVO (berechtigtes Interesse an einem sicheren Betrieb).</li>
</ul>
<p>Die Angaben im Antrag sind für einen Zugang erforderlich; ohne sie ist keine Nutzung möglich. Es findet keine automatisierte Entscheidungsfindung statt.</p>

<h2>4. Empfänger</h2>
<p>Die Daten werden beim Hoster {{hosting}}, {{hosting_anschrift}}, gespeichert, der als Auftragsverarbeiter tätig ist; E-Mails werden über dessen Mailserver oder den vom Betreiber beauftragten E-Mail-Anbieter versendet. Mit {{hosting}} wurde ein Vertrag zur Auftragsverarbeitung gemäß Art. 28 DSGVO abgeschlossen. Einsicht haben nur die Administratoren dieser Website. Eine Weitergabe an andere Dritte oder eine Übermittlung in Länder außerhalb der EU durch den Betreiber findet nicht statt.</p>

<h2>5. Speicherdauer</h2>
<ul>
<li>Benutzerkonto: bis zur Löschung (auf Ihren Wunsch oder durch den Administrator). Nicht bestätigte Anträge können jederzeit gelöscht werden.</li>
<li>Sicherheitsprotokoll: IP-Adressen werden nach {{ip_tage}} Tagen entfernt, Einträge nach {{protokoll_tage}} Tagen gelöscht.</li>
<li>Sitzung: bis zur Abmeldung, spätestens nach Ablauf der Anmeldedauer.</li>
<li>Links in E-Mails (Bestätigung, Passwort) verfallen nach kurzer Zeit.</li>
</ul>

<h2>6. Ihre Rechte</h2>
<p>Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch (Art. 15 bis 21 DSGVO). Wenden Sie sich dafür an {{email}}.</p>
<p>Wenn Sie meinen, dass die Verarbeitung Ihrer Daten gegen das Datenschutzrecht verstößt, können Sie sich bei der Österreichischen Datenschutzbehörde beschweren: Barichgasse 40–42, 1030 Wien, <a href="mailto:dsb@dsb.gv.at">dsb@dsb.gv.at</a>, <a href="https://www.dsb.gv.at" target="_blank" rel="noopener">www.dsb.gv.at</a>.</p>'],
  'nutzung' => ['Nutzungsbedingungen', '<p class="klein">Stand: {{stand}}</p>
<h2>1. Geltungsbereich</h2>
<p>Diese Bedingungen gelten für die Nutzung der LV-Module (LV-Viewer, LV-digBtb, LV-Abrechner und LV-Gutschrift; im Folgenden „Software“), die {{name}} (im Folgenden „Betreiber“) über diese Website bereitstellt. Sie regeln die Nutzung dieser Installation. Gesonderte schriftliche Vereinbarungen mit dem Betreiber gehen diesen Bedingungen vor.</p>
<p>Die Software selbst ist freie Software unter der GNU Affero General Public License, Version 3 oder später (AGPL-3.0; siehe <a href="{{link_lizenz}}">Lizenz und Quellcode</a>). <b>Diese Bedingungen schränken die Rechte aus der AGPL nicht ein.</b> Wer die Software unter Einhaltung der AGPL nutzt, verändert, weitergibt oder selbst betreibt, braucht dazu keine Zustimmung des Betreibers.</p>

<h2>2. Zugang und Freischaltung</h2>
<p>Der Zugang wird beantragt und vom Administrator freigeschaltet. Auf die Freischaltung besteht kein Anspruch; sie kann ohne Angabe von Gründen abgelehnt werden.</p>
<p>Die Freischaltung berechtigt dazu, diese Installation so zu verwenden, wie sie bereitgestellt wird. Ein Anspruch auf bestimmte Module, Funktionen, eine bestimmte Edition, Weiterentwicklung, Fehlerbehebung, Support, Schulung oder Beratung entsteht dadurch nicht.</p>
<p>Zugangsdaten, Passwort, Authenticator und Wiederherstellungscodes sind persönlich und geheim zu halten. Der Betreiber kann Zugänge jederzeit sperren oder löschen, insbesondere bei Verdacht auf Missbrauch.</p>

<h2>3. Kein Anspruch auf Anpassungen durch den Betreiber</h2>
<p>Gegenüber dem Betreiber besteht <b>kein Anspruch auf Anpassungen, Adaptierungen, Erweiterungen oder Änderungen</b> der Software, auch nicht nach der Freischaltung und auch nicht für eigene Abläufe, Formulare, Schnittstellen oder Vorgaben von Auftraggebern. Anregungen und Wünsche können an den Betreiber gerichtet werden; ob und wann er sie umsetzt, entscheidet allein der Betreiber.</p>
<p>Eigene Anpassungen sind nach der AGPL erlaubt. Sie sind in einer eigenen Installation vorzunehmen, nicht in dieser.</p>

<h2>4. Nutzung wie bereitgestellt</h2>
<p>Die Software wird so zur Verfügung gestellt, <b>wie sie ist und sofern sie aufrufbar ist</b>. Es wird keine bestimmte Verfügbarkeit, Funktion, Fehlerfreiheit, Eignung für einen bestimmten Zweck oder Übereinstimmung mit Vorgaben Dritter zugesagt. Der Betreiber kann die Software jederzeit ohne Ankündigung ändern, unterbrechen oder einstellen.</p>

<h2>5. Verantwortung des Nutzers</h2>
<p>Ergebnisse der Software – insbesondere Mengen, Beträge, Rechnungen, Abrechnungen, Gutschriften, Berichte und Exporte – sind vom Nutzer vor ihrer Verwendung eigenverantwortlich zu prüfen. Der Nutzer ist für die eingegebenen und erzeugten Daten verantwortlich.</p>
<p>Die Arbeitsdaten (Leistungsverzeichnisse, Mengen, Bautagebücher, Belege, Firmendaten) werden nicht auf dem Server, sondern lokal im gewählten Programm- und Projektordner bzw. im Browser gespeichert. Für ihre Sicherung sorgt der Nutzer selbst.</p>

<h2>6. Haftung</h2>
<p>Der Betreiber haftet nur für Schäden, die er vorsätzlich oder grob fahrlässig verursacht hat. Die Haftung für leichte Fahrlässigkeit, für Folgeschäden, entgangenen Gewinn, Datenverlust und Ansprüche Dritter ist ausgeschlossen. Diese Beschränkungen gelten nicht für Personenschäden und nicht, soweit zwingendes Recht entgegensteht.</p>
<p>Für die Software selbst gelten zusätzlich der Gewährleistungsausschluss und die Haftungsbeschränkung der AGPL (Abschnitte 15 und 16), soweit das Gesetz dies zulässt.</p>

<h2>7. Änderungen dieser Bedingungen</h2>
<p>Der Betreiber kann diese Bedingungen ändern. Die geänderte Fassung wird auf dieser Website veröffentlicht und gilt ab der nächsten Nutzung.</p>

<h2>8. Recht und Gerichtsstand</h2>
<p>Es gilt österreichisches Recht unter Ausschluss der Verweisungsnormen und des UN-Kaufrechts. Gerichtsstand ist das sachlich zuständige Gericht in {{gerichtsstand}}, soweit nicht zwingendes Recht einen anderen Gerichtsstand vorsieht. Sollte eine Bestimmung unwirksam sein, bleiben die übrigen wirksam.</p>'],
  'lizenz' => ['Lizenz und Quellcode', '<p class="klein">Stand: {{stand}}</p>
<h2>Urheber</h2>
<p>LV-Module (LV-Viewer, LV-digBtb, LV-digBtb mobil, LV-Abrechner, LV-Gutschrift und die Startseite mit Verwaltung)<br>© 2026 Ing. Anton Lerchster</p>

<h2>Lizenz</h2>
<p>Die LV-Module sind <b>freie Software</b>. Sie dürfen sie unter den Bedingungen der <b>GNU Affero General Public License</b>, wie von der Free Software Foundation veröffentlicht, weitergeben und/oder verändern, entweder gemäß Version 3 der Lizenz oder (nach Ihrer Wahl) jeder späteren Version (SPDX: <code>AGPL-3.0-or-later</code>).</p>
<p>Kurz zusammengefasst – verbindlich ist allein der <a href="{{link_lizenztext}}" target="_blank" rel="noopener">Lizenztext (englisch)</a>:</p>
<ul>
<li><b>Sie dürfen</b> die Software für jeden Zweck nutzen, untersuchen, verändern und weitergeben, auch gewerblich.</li>
<li><b>Bei der Weitergabe</b> – verändert oder unverändert – bleiben Urheber- und Lizenzhinweise erhalten, der Lizenztext liegt bei und der vollständige Quellcode wird unter derselben Lizenz zugänglich gemacht.</li>
<li><b>Beim Betrieb über ein Netzwerk</b> (zum Beispiel auf einem Webspace) müssen alle Nutzer den Quellcode der betriebenen, auch veränderten Fassung erhalten können (Abschnitt 13 der AGPL).</li>
<li><b>Ohne Gewährleistung:</b> Die Software wird ohne jede Gewährleistung bereitgestellt, soweit das Gesetz dies zulässt (Abschnitte 15 und 16).</li>
</ul>

<h2>Quellcode</h2>
<p data-opt="quellcode">Den vollständigen Quellcode dieser Installation erhalten Sie unter: <a href="{{quellcode}}" target="_blank" rel="noopener">{{quellcode}}</a></p>
<p>Ist keine Adresse angegeben, erhalten Sie den Quellcode kostenlos auf Anfrage beim Betreiber: <a href="mailto:{{email}}">{{email}}</a>.</p>


<h2>Bestandteile anderer Urheber</h2>
<p>Diese Bibliotheken und Schriften sind enthalten und stehen unter ihren eigenen Lizenzen. Die Lizenztexte und Urheberangaben stehen in <a href="{{link_hinweise}}" target="_blank" rel="noopener">THIRD-PARTY-NOTICES.txt</a>.</p>
<ul>
<li>jsPDF 2.5.1 (PDF-Erzeugung) – MIT-Lizenz</li>
<li>JSZip 3.10.1 (ZIP-Dateien) – MIT-Lizenz (wahlweise GPL-3.0)</li>
<li>xlsx-js-style 1.2.0 (Excel-Export, beruht auf SheetJS) – Apache License 2.0</li>
<li>QR Code Generator 1.4.4 (Kazuhiko Arase) – MIT-Lizenz</li>
<li>Schriften DM Sans, DM Mono und Syne – SIL Open Font License 1.1</li>
</ul>
<p class="klein">„QR Code“ ist eine eingetragene Marke der DENSO WAVE INCORPORATED.</p>'],
  'poc' => ['Proof of Concept', '<style>
.recht:has(.poc-bild) { max-width: 1120px; }
.poc-bild { display: block; width: 100%; height: auto; margin: 18px 0 8px; font-family: \'DM Sans\', system-ui, sans-serif; }
.poc-bahn { stroke-width: 1.5; stroke-dasharray: 6 5; }
.poc-ag { fill: var(--agg); stroke: var(--ag); }
.poc-an { fill: var(--ang); stroke: var(--an); }
.poc-bahnkopf { font-size: 19px; font-weight: 600; text-anchor: middle; }
.poc-agt { fill: var(--ag); } .poc-ant { fill: var(--an); }
.poc-modul { fill: var(--s1); stroke: var(--acc); stroke-width: 3; }
.poc-modulname { fill: var(--tx); font-size: 21px; font-weight: 600; text-anchor: middle; }
.poc-datei { fill: var(--s1); stroke: var(--bd2); stroke-width: 1.5; }
.poc-paket { fill: var(--s2); stroke: var(--acc); stroke-width: 1.5; }
.poc-ausgabe { fill: var(--s1); stroke: var(--bd2); stroke-width: 1.5; stroke-dasharray: 4 3; }
.poc-dok { fill: var(--s1); stroke: var(--tx3); stroke-width: 1.3; }
.poc-dokhinten { fill: var(--s2); }
.poc-chip { fill: var(--tx); font-size: 14px; text-anchor: middle; font-family: \'DM Mono\', ui-monospace, monospace; }
.poc-chipkopf { font-family: \'DM Sans\', system-ui, sans-serif; font-weight: 600; font-size: 13px; }
.poc-klein { font-size: 12px; fill: var(--tx2); }
.poc-notiz { fill: var(--tx2); font-size: 13px; font-style: italic; }
.poc-linie { fill: none; stroke: var(--tx3); stroke-width: 1.8; }
.poc-spitze { fill: var(--tx3); }
</style>
<p>Die vier LV-Module bilden den Weg vom Leistungsverzeichnis bis zur Abrechnung durchgängig digital ab – auf Grundlage der ONLV (ÖNORM A 2063), ohne erneutes Abtippen von Positionen und Mengen. Jede Rolle arbeitet mit ihrem eigenen Modul; übergeben werden Dateien.</p>
<svg class="poc-bild" viewBox="0 0 1100 620" role="img" aria-labelledby="pocT pocD" xmlns="http://www.w3.org/2000/svg">
<title id="pocT">Ablauf der LV-Module vom Leistungsverzeichnis bis zur Gutschrift bzw. Rechnung</title><desc id="pocD">Drei Bereiche: Auftraggeber Planung, Auftragnehmer, Auftraggeber Abrechnung. LV-Viewer liest die ONLV und gibt ein Datenpaket mit LV.pdf und Mengen-XML an LV-digBtb weiter. LV-digBtb liest ebenfalls die ONLV, übernimmt die Mengen aus der Mengen-XML und gibt ein Datenpaket mit LV.xml und Bautagebuch (.dbtb) an LV-Abrechner weiter. LV-Abrechner liest zusätzlich die ONLV; im Gutschriftverfahren geht ein Datenpaket mit LV.xml und .abrv an LV-Gutschrift, bei Rechnungslegung entsteht die Rechnung als PDF und XML. LV-Gutschrift liest die ONLV und erstellt die Gutschrift für den Auftragnehmer.</desc>
<defs><marker id="pocPfeil" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" class="poc-spitze"/></marker></defs>
<rect x="5" y="5" width="350" height="610" rx="12" class="poc-bahn poc-ag"/>
<text x="180" y="38" class="poc-bahnkopf poc-agt">Auftraggeber · Planung</text>
<rect x="375" y="5" width="350" height="610" rx="12" class="poc-bahn poc-an"/>
<text x="550" y="38" class="poc-bahnkopf poc-ant">Auftragnehmer</text>
<rect x="745" y="5" width="350" height="610" rx="12" class="poc-bahn poc-ag"/>
<text x="920" y="38" class="poc-bahnkopf poc-agt">Auftraggeber · Abrechnung</text>
<rect x="145" y="70" width="80" height="30" rx="8" class="poc-datei"/>
<text x="185.0" y="90.0" class="poc-chip">.onlv</text>
<path d="M185,100 V148" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="90" y="150" width="190" height="90" rx="14" class="poc-modul"/>
<text x="185" y="201" class="poc-modulname">LV-Viewer</text>
<path d="M185,240 V278" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="105" y="280" width="160" height="44" rx="8" class="poc-ausgabe"/>
<text x="185.0" y="298" class="poc-chip poc-chipkopf">Leistungsverzeichnis</text>
<text x="185.0" y="315" class="poc-chip poc-klein">.pdf · .xlsx (WFM)</text>
<path d="M280,195 H303" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="305" y="173" width="160" height="44" rx="8" class="poc-paket"/>
<text x="385.0" y="191" class="poc-chip poc-chipkopf">Datenpaket</text>
<text x="385.0" y="208" class="poc-chip poc-klein">LV.pdf + Mengen-XML</text>
<path d="M465,195 H488" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="545" y="70" width="80" height="30" rx="8" class="poc-datei"/>
<text x="585.0" y="90.0" class="poc-chip">.onlv</text>
<path d="M585,100 V148" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="490" y="150" width="190" height="90" rx="14" class="poc-modul"/>
<text x="585" y="201" class="poc-modulname">LV-digBtb</text>
<path d="M585,240 V268" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="505" y="270" width="160" height="44" rx="8" class="poc-paket"/>
<text x="585.0" y="288" class="poc-chip poc-chipkopf">Datenpaket</text>
<text x="585.0" y="305" class="poc-chip poc-klein">LV.xml + .dbtb</text>
<path d="M585,314 V348" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="390" y="380" width="80" height="30" rx="8" class="poc-datei"/>
<text x="430.0" y="400.0" class="poc-chip">.onlv</text>
<path d="M470,395 H488" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="490" y="350" width="190" height="90" rx="14" class="poc-modul"/>
<text x="585" y="401" class="poc-modulname">LV-Abrechner</text>
<text x="688" y="362" class="poc-notiz" text-anchor="start">Gutschriftverfahren</text>
<path d="M680,395 H703" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="705" y="373" width="150" height="44" rx="8" class="poc-paket"/>
<text x="780.0" y="391" class="poc-chip poc-chipkopf">Datenpaket</text>
<text x="780.0" y="408" class="poc-chip poc-klein">LV.xml + .abrv</text>
<path d="M855,395 H878" class="poc-linie" marker-end="url(#pocPfeil)"/>
<path d="M585,440 V560 H893" class="poc-linie" marker-end="url(#pocPfeil)"/>
<text x="600" y="582" class="poc-notiz" text-anchor="start">Rechnungslegung</text>
<rect x="935" y="270" width="80" height="30" rx="8" class="poc-datei"/>
<text x="975.0" y="290.0" class="poc-chip">.onlv</text>
<path d="M975,300 V348" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="880" y="350" width="190" height="90" rx="14" class="poc-modul"/>
<text x="975" y="401" class="poc-modulname">LV-Gutschrift</text>
<path d="M975,440 V468" class="poc-linie" marker-end="url(#pocPfeil)"/>
<path d="M898,462 h170 v44 h-170 z" class="poc-dok poc-dokhinten"/>
<path d="M894,466 h170 v44 h-170 z" class="poc-dok poc-dokhinten"/>
<path d="M890,470 h170 v44 q-42,12 -85,0 t-85,0 z" class="poc-dok"/>
<text x="975" y="488" class="poc-chip poc-chipkopf">Gutschrift</text>
<text x="975" y="504" class="poc-chip poc-klein">PDF (+ XML)</text>
<path d="M890,492 H690" class="poc-linie" marker-end="url(#pocPfeil)"/>
<text x="600" y="530" class="poc-notiz" text-anchor="start">an den Auftragnehmer</text>
<path d="M903,537 h170 v44 h-170 z" class="poc-dok poc-dokhinten"/>
<path d="M899,541 h170 v44 h-170 z" class="poc-dok poc-dokhinten"/>
<path d="M895,545 h170 v44 q-42,12 -85,0 t-85,0 z" class="poc-dok"/>
<text x="980" y="563" class="poc-chip poc-chipkopf">Rechnung</text>
<text x="980" y="579" class="poc-chip poc-klein">PDF + XML</text>
<rect x="25" y="400" width="26" height="18" rx="8" class="poc-paket"/>
<text x="38.0" y="414.0" class="poc-chip"></text>
<text x="61" y="414" class="poc-notiz" text-anchor="start">Datenpaket (ZIP mit Prüfsummen)</text>
<rect x="25" y="430" width="26" height="18" rx="8" class="poc-datei"/>
<text x="38.0" y="444.0" class="poc-chip"></text>
<text x="61" y="444" class="poc-notiz" text-anchor="start">Datei</text>
<rect x="25" y="460" width="26" height="18" rx="8" class="poc-ausgabe"/>
<text x="38.0" y="474.0" class="poc-chip"></text>
<text x="61" y="474" class="poc-notiz" text-anchor="start">Ausgabe</text>
</svg>
<h2>Ablauf</h2>
<ol>
<li><b>LV-Viewer</b> (Auftraggeber, Planung): liest die ONLV, zeigt das Leistungsverzeichnis, ermittelt die Mengen und gibt sie über <b>Daten WFM</b> als Datenpaket (Leistungsverzeichnis.pdf und Mengen-XML) an den Auftragnehmer weiter.</li>
<li><b>LV-digBtb</b> (Auftragnehmer): liest die ONLV und übernimmt die geplanten Mengen aus der Mengen-XML; Positionen, die nicht in der Mengen-XML stehen, kommen aus der ONLV und können ebenso erfasst werden. Digitales Bautagebuch – Leistungen je Position mit Mengen, Fotos, Video- und Sprachaufnahmen dokumentieren. <b>Zur Abrechnung weiterleiten</b> erzeugt ein Datenpaket mit Leistungsverzeichnis.xml und Bautagebuch (.dbtb).</li>
<li><b>LV-Abrechner</b> (Auftragnehmer): übernimmt die Bautagebuch-Mengen, prüft sie gegen das Leistungsverzeichnis und rechnet mit Optionsaufschlag ab. Im <b>Gutschriftverfahren</b> entsteht die Abrechnung (.abrv) als Datenpaket für den Auftraggeber, bei <b>Rechnungslegung</b> die Rechnung als PDF und XML.</li>
<li><b>LV-Gutschrift</b> (Auftraggeber, Abrechnung): importiert die Abrechnung, prüft und korrigiert Mengen mit Begründung und erstellt die Teil-, Schluss- oder Gesamtgutschrift für den Auftragnehmer.</li>
</ol>
<h2>Was gezeigt wird</h2>
<ul>
<li>Ein durchgängiger Datenfluss über vier Module und zwei Vertragspartner mit offenen Dateiformaten (ONLV, XML, ZIP).</li>
<li>Datenpakete mit Prüfsummen: Sie werden im Projektordner unter <b>Austausch</b> abgelegt und im nächsten Modul per Drag &amp; Drop geladen; das Modul prüft Vollständigkeit und Projektzuordnung.</li>
<li>Die Leistungsverzeichnisse und Mengen werden im Browser verarbeitet und im Projektordner gespeichert; der Server stellt nur die Module bereit und prüft die Anmeldung.</li>
<li>Oberfläche sowie PDF- und Excel-Ausgaben auf Deutsch oder Englisch, barrierearm nach WCAG 2.1 AA.</li>
</ul>
<p class="klein">Proof of Concept: Der Funktionsumfang dient der Erprobung des Ablaufs und ist kein abgeschlossenes Produkt. Es gelten die <a href="{{link_nutzung}}">Nutzungsbedingungen</a>.</p>'],
  'barrierefreiheit' => ['Erklärung zur Barrierefreiheit', '<p class="klein">Stand: {{stand}}</p>
<p>{{name}} ist bemüht, die LV-Module (LV-Viewer, LV-digBtb, LV-Abrechner und LV-Gutschrift) und diese Website barrierefrei zugänglich zu machen. Maßstab sind die Web Content Accessibility Guidelines (WCAG) 2.1, Konformitätsstufe AA, wie sie auch der europäischen Norm EN 301 549 zugrunde liegen.</p>

<h2>Stand der Vereinbarkeit</h2>
<p>Die LV-Module sind mit WCAG 2.1 AA <b>teilweise vereinbar</b>. Die unten genannten Inhalte sind noch nicht oder nicht vollständig barrierefrei.</p>

<h2>Was umgesetzt ist</h2>
<ul>
<li>Alle Bedienelemente sind mit der Tastatur erreichbar und haben einen gut sichtbaren Fokusrahmen.</li>
<li>Ein Sprunglink „Zum Inhalt springen“ führt an der Kopfleiste vorbei direkt zum Arbeitsbereich.</li>
<li>Eingabefelder haben verständliche Namen für Screenreader, Mengenfelder zum Beispiel „Menge 01.02.03A Kurztext“.</li>
<li>Dialoge sind als solche ausgezeichnet: Der Fokus springt beim Öffnen in den Dialog, bleibt dort, und kehrt nach dem Schließen zurück. <kbd>Esc</kbd> schließt den Dialog.</li>
<li>Meldungen (etwa „gespeichert“ oder Fehler) werden von Screenreadern vorgelesen.</li>
<li>Texte erreichen im hellen und im dunklen Modus einen Kontrast von mindestens 4,5 : 1; Links sind unterstrichen.</li>
<li>Bei der Systemeinstellung „Bewegung reduzieren“ entfallen Animationen.</li>
<li>Die Ansicht lässt sich im Browser vergrößern, zusätzlich gibt es die Zoomstufen 75 %, 100 % und 125 %.</li>
<li>Die Oberfläche gibt es auf Deutsch und auf Englisch.</li>
</ul>

<h2>Tastaturbedienung</h2>
<table class="recht-tab">
<thead><tr><th scope="col">Taste</th><th scope="col">Wirkung</th></tr></thead>
<tbody>
<tr><td><kbd>Tab</kbd> / <kbd>Umschalt</kbd>+<kbd>Tab</kbd></td><td>nächstes / voriges Bedienelement</td></tr>
<tr><td><kbd>Enter</kbd> oder <kbd>Leertaste</kbd></td><td>Schalter auslösen, Langtext ein- und ausblenden</td></tr>
<tr><td><kbd>←</kbd> / <kbd>→</kbd> in der Registerleiste</td><td>Bereich wechseln (Deckblatt, Leistungsverzeichnis, …)</td></tr>
<tr><td><kbd>←</kbd> / <kbd>→</kbd> auf einer Gruppe</td><td>Gruppe zu- bzw. aufklappen</td></tr>
<tr><td><kbd>↑</kbd> / <kbd>↓</kbd> im Leistungsverzeichnis</td><td>vorige / nächste Zeile bzw. vorige / nächste Menge</td></tr>
<tr><td><kbd>F4</kbd> im Mengenfeld</td><td>Mengenrechner öffnen</td></tr>
<tr><td><kbd>Alt</kbd>+<kbd>Enter</kbd> in einer Position</td><td>Position im Detail öffnen (wie Doppelklick)</td></tr>
<tr><td><kbd>Esc</kbd></td><td>Dialog schließen bzw. abbrechen</td></tr>
<tr><td><kbd>Strg</kbd>+<kbd>Z</kbd> im Leistungsverzeichnis</td><td>letzte Mengenänderung rückgängig</td></tr>
</tbody>
</table>

<h2>Nicht barrierefreie Inhalte</h2>
<ul>
<li><b>PDF-Ausgaben</b> (Berichte, Rechnungen, Gutschriften, Leistungsverzeichnis) sind keine getaggten PDF-Dokumente und für Screenreader nur eingeschränkt lesbar. Barrierefreie Alternativen sind die Excel- und XML-Ausgaben mit denselben Inhalten.</li>
<li><b>Diagramme</b> im Dashboard haben keine Textalternative; die Zahlen stehen in den Tabellen daneben bzw. in den Excel-Ausgaben.</li>
<li><b>Große Leistungsverzeichnisse</b> sind als lange Liste aufgebaut und nicht als Baumstruktur nach WAI-ARIA ausgezeichnet; die Navigation erfolgt über Tab, die Pfeiltasten und die Suche.</li>
<li>Dateien können zusätzlich per Ziehen und Ablegen geladen werden; dafür gibt es jeweils einen gleichwertigen Schalter.</li>
<li>Die Darstellung bei 400 % Vergrößerung (Umbruch ohne waagrechtes Scrollen) ist bei den breiten Tabellen nicht durchgehend gegeben.</li>
<li>Der Inhalt der Leistungsverzeichnisse (Kurz- und Langtexte) erscheint in der Sprache der ONLV-Datei und wird nicht übersetzt.</li>
</ul>

<h2>Erstellung dieser Erklärung</h2>
<p>Die Erklärung beruht auf einer Selbstbewertung des Betreibers: einer automatischen Prüfung aller Module mit axe-core (WCAG 2.1 A und AA, heller und dunkler Modus, alle Bereiche und Dialoge) sowie einer Prüfung der Tastaturbedienung. Sie wurde am {{stand}} erstellt und wird bei wesentlichen Änderungen aktualisiert.</p>

<h2>Barrieren melden</h2>
<p>Wenn Ihnen Barrieren auffallen oder Sie Inhalte in einer zugänglichen Form benötigen, schreiben Sie bitte an <a href="mailto:{{email}}">{{email}}</a><span data-opt="telefon"> oder rufen Sie an unter {{telefon}}</span>. Bitte nennen Sie das Modul, den Bereich und eine kurze Beschreibung. Wie in den <a href="{{link_nutzung}}">Nutzungsbedingungen</a> festgehalten, besteht kein Anspruch auf Anpassungen; Hinweise zur Barrierefreiheit werden aber geprüft und nach Möglichkeit berücksichtigt.</p>'],
];
// Unverbindliche englische Übersetzung (es gilt die deutsche Fassung)
const RECHT_SEITEN_EN = [
  'impressum' => ['Legal Notice', '<p class="recht-uebersetzung">This English version is a non-binding courtesy translation. Only the <a href="{{link_deutsch}}">German version</a> is legally binding.</p>
<h2>Information pursuant to § 5 Austrian E-Commerce Act and disclosure pursuant to § 25 Austrian Media Act</h2>
<p><b>Media owner and operator</b><br>{{name}}<br>{{anschrift}}</p>
<p><b>Contact</b><br>E-mail: {{email}}<span data-opt="telefon"><br>Phone: {{telefon}}</span></p>
<p><b>Business purpose</b><br>{{gegenstand_en}}</p>
<p data-opt="uid"><b>VAT ID number</b><br>{{uid}}</p>
<p data-opt="firmenbuch"><b>Company register</b><br>{{firmenbuch}}, {{firmenbuchgericht}}</p>
<p data-opt="kammer"><b>Chamber membership</b><br>{{kammer}}</p>
<p data-opt="behoerde"><b>Trade authority</b><br>{{behoerde}}<br>Applicable legal provisions: Austrian Trade Act (Gewerbeordnung), available at <a href="https://www.ris.bka.gv.at" target="_blank" rel="noopener">www.ris.bka.gv.at</a></p>
<p><b>Basic orientation</b><br>Provision of the LV modules (LV-Viewer, LV-digBtb, LV-Abrechner, LV-Gutschrift) for approved users. The website contains no opinion-forming content.</p>
<p><b>Hosting</b><br>{{hosting}}<br>{{hosting_anschrift}}<br>Processor pursuant to Art. 28 GDPR; a data processing agreement has been concluded.</p>
<h2>Copyright and licence</h2>
<p>LV-Module © 2026 Ing. Anton Lerchster. The LV modules are free software under the GNU Affero General Public License, version 3 or later (AGPL-3.0). What this means and where the source code is available is described under <a href="{{link_lizenz}}">Licence and source code</a>. Included libraries and fonts are subject to their own licences.</p>'],
  'datenschutz' => ['Privacy Policy', '<p class="recht-uebersetzung">This English version is a non-binding courtesy translation. Only the <a href="{{link_deutsch}}">German version</a> is legally binding.</p>
<p class="klein">As of: {{stand}}</p>
<h2>1. Controller</h2>
<p>{{name}}, {{anschrift}}<br>E-mail: {{email}}<span data-opt="telefon"> · Phone: {{telefon}}</span></p>

<h2>2. What this website processes</h2>
<p>The LV modules run in your browser. <b>Bills of Quantities, quantities, site diaries, invoices, self-billing invoices and company details are not transferred to the server</b> but stored locally in your program and project folder or in the browser. This also applies to photos and to video and voice recordings in the site diary; camera and microphone are only used after you allow it in the browser and only during a recording. Please only record people with their consent. Only the data needed for access is processed on the server:</p>
<ul>
<li><b>User account:</b> name, company, e-mail address, password (only as a check value, not readable), key for the authenticator (encrypted), recovery codes (only as check values), status, groups, language and times (request, confirmation, approval, last sign-in, password change).</li>
<li><b>Security log:</b> time, event (e.g. sign-in, failed attempt, password change, approval), e-mail address and IP address.</li>
<li><b>Session:</b> a technically necessary session cookie while you are signed in, and a cookie for the selected language. No cookies are set for advertising or analysis purposes.</li>
<li><b>E-mails:</b> confirmation of the address, approval, password reset and notifications to the administrator.</li>
<li><b>Server logs of the hosting provider:</b> when any website is accessed, the web server stores access data for technical reasons (e.g. IP address, time, address accessed, browser).</li>
</ul>
<p>There are no analysis or tracking services, no advertising and no embedded third-party content; fonts and program libraries are loaded from this server. Microsoft Authenticator generates the sign-in codes on your phone; no data is transmitted from this website to Microsoft for this purpose.</p>

<h2>3. Purposes and legal bases</h2>
<ul>
<li>Management of access, sign-in and related e-mails: Art. 6(1)(b) GDPR (user relationship or its initiation).</li>
<li>Security (protection against misuse and attacks, traceability of changes) via the security log and the server logs: Art. 6(1)(f) GDPR (legitimate interest in secure operation).</li>
</ul>
<p>The details in the request are required for access; without them no use is possible. There is no automated decision-making.</p>

<h2>4. Recipients</h2>
<p>The data is stored at the hosting provider {{hosting}}, {{hosting_anschrift}}, which acts as a processor; e-mails are sent via its mail server or the e-mail provider engaged by the Operator. A data processing agreement pursuant to Art. 28 GDPR has been concluded with {{hosting}}. Only the administrators of this website have access. The Operator does not pass data on to other third parties or transfer it to countries outside the EU.</p>

<h2>5. Storage period</h2>
<ul>
<li>User account: until deletion (at your request or by the administrator). Unconfirmed requests may be deleted at any time.</li>
<li>Security log: IP addresses are removed after {{ip_tage}} days, entries are deleted after {{protokoll_tage}} days.</li>
<li>Session: until sign-out, at the latest when the sign-in period expires.</li>
<li>Links in e-mails (confirmation, password) expire after a short time.</li>
</ul>

<h2>6. Your rights</h2>
<p>You have the right of access, rectification, erasure, restriction of processing, data portability and objection (Art. 15 to 21 GDPR). Please contact {{email}}.</p>
<p>If you believe that the processing of your data violates data protection law, you can lodge a complaint with the Austrian Data Protection Authority: Barichgasse 40–42, 1030 Vienna, <a href="mailto:dsb@dsb.gv.at">dsb@dsb.gv.at</a>, <a href="https://www.dsb.gv.at" target="_blank" rel="noopener">www.dsb.gv.at</a>.</p>'],
  'nutzung' => ['Terms of Use', '<p class="recht-uebersetzung">This English version is a non-binding courtesy translation. Only the <a href="{{link_deutsch}}">German version</a> is legally binding.</p>
<p class="klein">As of: {{stand}}</p>
<h2>1. Scope</h2>
<p>These terms apply to the use of the LV modules (LV-Viewer, LV-digBtb, LV-Abrechner and LV-Gutschrift; hereinafter the “Software”) provided by {{name}} (hereinafter the “Operator”) via this website. They govern the use of this installation. Separate written agreements with the Operator take precedence over these terms.</p>
<p>The Software itself is free software under the GNU Affero General Public License, version 3 or later (AGPL-3.0; see <a href="{{link_lizenz}}">Licence and source code</a>). <b>These terms do not restrict the rights granted by the AGPL.</b> Anyone who uses, modifies, distributes or operates the Software in compliance with the AGPL does not need the Operator’s consent to do so.</p>

<h2>2. Access and approval</h2>
<p>Access is requested and approved by the administrator. There is no entitlement to approval; it may be refused without giving reasons.</p>
<p>Approval entitles the user to use this installation as it is provided. It does not establish any entitlement to specific modules, functions, a specific edition, further development, bug fixes, support, training or advice.</p>
<p>Access data, password, authenticator and recovery codes are personal and must be kept secret. The Operator may lock or delete access at any time, in particular if misuse is suspected.</p>

<h2>3. No entitlement to adaptations by the Operator</h2>
<p>There is <b>no entitlement towards the Operator to adjustments, adaptations, extensions or changes</b> of the Software, not even after approval and not for one’s own processes, forms, interfaces or requirements of clients. Suggestions and requests may be addressed to the Operator; whether and when they are implemented is decided solely by the Operator.</p>
<p>Own adaptations are permitted under the AGPL. They are to be made in a separate installation, not in this one.</p>

<h2>4. Use as provided</h2>
<p>The Software is provided <b>as it is and as far as it is available</b>. No particular availability, function, freedom from errors, fitness for a particular purpose or conformity with third-party requirements is promised. The Operator may change, interrupt or discontinue the Software at any time without notice.</p>

<h2>5. Responsibility of the user</h2>
<p>Results of the Software – in particular quantities, amounts, invoices, billings, self-billing invoices, reports and exports – must be checked by the user on their own responsibility before use. The user is responsible for the data entered and generated.</p>
<p>The working data (Bills of Quantities, quantities, site diaries, documents, company details) is stored not on the server but locally in the selected program and project folder or in the browser. The user is responsible for backing it up.</p>

<h2>6. Liability</h2>
<p>The Operator is only liable for damage caused intentionally or through gross negligence. Liability for slight negligence, consequential damage, loss of profit, loss of data and third-party claims is excluded. These limitations do not apply to personal injury or where mandatory law provides otherwise.</p>
<p>For the Software itself, the disclaimer of warranty and the limitation of liability of the AGPL (sections 15 and 16) also apply to the extent permitted by law.</p>

<h2>7. Changes to these terms</h2>
<p>The Operator may change these terms. The amended version is published on this website and applies from the next use.</p>

<h2>8. Law and jurisdiction</h2>
<p>Austrian law applies, excluding its conflict-of-law rules and the UN Convention on Contracts for the International Sale of Goods. Place of jurisdiction is the competent court in {{gerichtsstand}}, unless mandatory law provides for another place of jurisdiction. Should any provision be invalid, the remaining provisions remain effective.</p>'],
  'lizenz' => ['Licence and Source Code', '<p class="recht-uebersetzung">This English version is a non-binding courtesy translation. Only the <a href="{{link_deutsch}}">German version</a> is legally binding.</p>
<p class="klein">As of: {{stand}}</p>
<h2>Author</h2>
<p>LV-Module (LV-Viewer, LV-digBtb, LV-digBtb mobile, LV-Abrechner, LV-Gutschrift and the start page with administration)<br>© 2026 Ing. Anton Lerchster</p>

<h2>Licence</h2>
<p>The LV modules are <b>free software</b>: you can redistribute them and/or modify them under the terms of the <b>GNU Affero General Public License</b> as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version (SPDX: <code>AGPL-3.0-or-later</code>).</p>
<p>In brief – only the <a href="{{link_lizenztext}}" target="_blank" rel="noopener">licence text</a> is binding:</p>
<ul>
<li><b>You may</b> use, study, modify and distribute the software for any purpose, including commercially.</li>
<li><b>When distributing</b> – modified or unmodified – copyright and licence notices are kept, the licence text is included and the complete source code is made available under the same licence.</li>
<li><b>When operating it over a network</b> (for example on a web space), all users must be able to receive the source code of the version operated, including modified versions (section 13 of the AGPL).</li>
<li><b>No warranty:</b> the software is provided without any warranty to the extent permitted by law (sections 15 and 16).</li>
</ul>

<h2>Source code</h2>
<p data-opt="quellcode">You can obtain the complete source code of this installation at: <a href="{{quellcode}}" target="_blank" rel="noopener">{{quellcode}}</a></p>
<p>If no address is given, you can obtain the source code free of charge on request from the Operator: <a href="mailto:{{email}}">{{email}}</a>.</p>


<h2>Components by other authors</h2>
<p>These libraries and fonts are included and are subject to their own licences. The licence texts and copyright notices are in <a href="{{link_hinweise}}" target="_blank" rel="noopener">THIRD-PARTY-NOTICES.txt</a>.</p>
<ul>
<li>jsPDF 2.5.1 (PDF generation) – MIT License</li>
<li>JSZip 3.10.1 (ZIP files) – MIT License (or GPL-3.0 at your choice)</li>
<li>xlsx-js-style 1.2.0 (Excel export, based on SheetJS) – Apache License 2.0</li>
<li>QR Code Generator 1.4.4 (Kazuhiko Arase) – MIT License</li>
<li>Fonts DM Sans, DM Mono and Syne – SIL Open Font License 1.1</li>
</ul>
<p class="klein">“QR Code” is a registered trademark of DENSO WAVE INCORPORATED.</p>'],
  'poc' => ['Proof of Concept', '<style>
.recht:has(.poc-bild) { max-width: 1120px; }
.poc-bild { display: block; width: 100%; height: auto; margin: 18px 0 8px; font-family: \'DM Sans\', system-ui, sans-serif; }
.poc-bahn { stroke-width: 1.5; stroke-dasharray: 6 5; }
.poc-ag { fill: var(--agg); stroke: var(--ag); }
.poc-an { fill: var(--ang); stroke: var(--an); }
.poc-bahnkopf { font-size: 19px; font-weight: 600; text-anchor: middle; }
.poc-agt { fill: var(--ag); } .poc-ant { fill: var(--an); }
.poc-modul { fill: var(--s1); stroke: var(--acc); stroke-width: 3; }
.poc-modulname { fill: var(--tx); font-size: 21px; font-weight: 600; text-anchor: middle; }
.poc-datei { fill: var(--s1); stroke: var(--bd2); stroke-width: 1.5; }
.poc-paket { fill: var(--s2); stroke: var(--acc); stroke-width: 1.5; }
.poc-ausgabe { fill: var(--s1); stroke: var(--bd2); stroke-width: 1.5; stroke-dasharray: 4 3; }
.poc-dok { fill: var(--s1); stroke: var(--tx3); stroke-width: 1.3; }
.poc-dokhinten { fill: var(--s2); }
.poc-chip { fill: var(--tx); font-size: 14px; text-anchor: middle; font-family: \'DM Mono\', ui-monospace, monospace; }
.poc-chipkopf { font-family: \'DM Sans\', system-ui, sans-serif; font-weight: 600; font-size: 13px; }
.poc-klein { font-size: 12px; fill: var(--tx2); }
.poc-notiz { fill: var(--tx2); font-size: 13px; font-style: italic; }
.poc-linie { fill: none; stroke: var(--tx3); stroke-width: 1.8; }
.poc-spitze { fill: var(--tx3); }
</style>
<p>The four LV modules cover the path from the bill of quantities to billing digitally from end to end – based on the ONLV (ÖNORM A 2063), without retyping items and quantities. Each role works with its own module; files are handed over.</p>
<svg class="poc-bild" viewBox="0 0 1100 620" role="img" aria-labelledby="pocT pocD" xmlns="http://www.w3.org/2000/svg">
<title id="pocT">Workflow of the LV modules from the bill of quantities to the self-billing invoice or invoice</title><desc id="pocD">Three areas: employer planning, contractor, employer billing. LV-Viewer reads the ONLV and passes a data package with BoQ.pdf and quantities XML to LV-digBtb. LV-digBtb also reads the ONLV, takes over the quantities from the quantities XML and passes a data package with BoQ.xml and the site diary (.dbtb) to LV-Abrechner. LV-Abrechner also reads the ONLV; with self-billing a data package with BoQ.xml and .abrv goes to LV-Gutschrift, with invoicing the invoice is produced as PDF and XML. LV-Gutschrift reads the ONLV and creates the self-billing invoice for the contractor.</desc>
<defs><marker id="pocPfeil" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" class="poc-spitze"/></marker></defs>
<rect x="5" y="5" width="350" height="610" rx="12" class="poc-bahn poc-ag"/>
<text x="180" y="38" class="poc-bahnkopf poc-agt">Employer · planning</text>
<rect x="375" y="5" width="350" height="610" rx="12" class="poc-bahn poc-an"/>
<text x="550" y="38" class="poc-bahnkopf poc-ant">Contractor</text>
<rect x="745" y="5" width="350" height="610" rx="12" class="poc-bahn poc-ag"/>
<text x="920" y="38" class="poc-bahnkopf poc-agt">Employer · billing</text>
<rect x="145" y="70" width="80" height="30" rx="8" class="poc-datei"/>
<text x="185.0" y="90.0" class="poc-chip">.onlv</text>
<path d="M185,100 V148" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="90" y="150" width="190" height="90" rx="14" class="poc-modul"/>
<text x="185" y="201" class="poc-modulname">LV-Viewer</text>
<path d="M185,240 V278" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="105" y="280" width="160" height="44" rx="8" class="poc-ausgabe"/>
<text x="185.0" y="298" class="poc-chip poc-chipkopf">Bill of quantities</text>
<text x="185.0" y="315" class="poc-chip poc-klein">.pdf · .xlsx (WFM)</text>
<path d="M280,195 H303" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="305" y="173" width="160" height="44" rx="8" class="poc-paket"/>
<text x="385.0" y="191" class="poc-chip poc-chipkopf">Data package</text>
<text x="385.0" y="208" class="poc-chip poc-klein">BoQ.pdf + quantities XML</text>
<path d="M465,195 H488" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="545" y="70" width="80" height="30" rx="8" class="poc-datei"/>
<text x="585.0" y="90.0" class="poc-chip">.onlv</text>
<path d="M585,100 V148" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="490" y="150" width="190" height="90" rx="14" class="poc-modul"/>
<text x="585" y="201" class="poc-modulname">LV-digBtb</text>
<path d="M585,240 V268" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="505" y="270" width="160" height="44" rx="8" class="poc-paket"/>
<text x="585.0" y="288" class="poc-chip poc-chipkopf">Data package</text>
<text x="585.0" y="305" class="poc-chip poc-klein">BoQ.xml + .dbtb</text>
<path d="M585,314 V348" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="390" y="380" width="80" height="30" rx="8" class="poc-datei"/>
<text x="430.0" y="400.0" class="poc-chip">.onlv</text>
<path d="M470,395 H488" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="490" y="350" width="190" height="90" rx="14" class="poc-modul"/>
<text x="585" y="401" class="poc-modulname">LV-Abrechner</text>
<text x="688" y="362" class="poc-notiz" text-anchor="start">self-billing</text>
<path d="M680,395 H703" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="705" y="373" width="150" height="44" rx="8" class="poc-paket"/>
<text x="780.0" y="391" class="poc-chip poc-chipkopf">Data package</text>
<text x="780.0" y="408" class="poc-chip poc-klein">BoQ.xml + .abrv</text>
<path d="M855,395 H878" class="poc-linie" marker-end="url(#pocPfeil)"/>
<path d="M585,440 V560 H893" class="poc-linie" marker-end="url(#pocPfeil)"/>
<text x="600" y="582" class="poc-notiz" text-anchor="start">invoicing</text>
<rect x="935" y="270" width="80" height="30" rx="8" class="poc-datei"/>
<text x="975.0" y="290.0" class="poc-chip">.onlv</text>
<path d="M975,300 V348" class="poc-linie" marker-end="url(#pocPfeil)"/>
<rect x="880" y="350" width="190" height="90" rx="14" class="poc-modul"/>
<text x="975" y="401" class="poc-modulname">LV-Gutschrift</text>
<path d="M975,440 V468" class="poc-linie" marker-end="url(#pocPfeil)"/>
<path d="M898,462 h170 v44 h-170 z" class="poc-dok poc-dokhinten"/>
<path d="M894,466 h170 v44 h-170 z" class="poc-dok poc-dokhinten"/>
<path d="M890,470 h170 v44 q-42,12 -85,0 t-85,0 z" class="poc-dok"/>
<text x="975" y="488" class="poc-chip poc-chipkopf">Self-billing invoice</text>
<text x="975" y="504" class="poc-chip poc-klein">PDF (+ XML)</text>
<path d="M890,492 H690" class="poc-linie" marker-end="url(#pocPfeil)"/>
<text x="600" y="530" class="poc-notiz" text-anchor="start">to the contractor</text>
<path d="M903,537 h170 v44 h-170 z" class="poc-dok poc-dokhinten"/>
<path d="M899,541 h170 v44 h-170 z" class="poc-dok poc-dokhinten"/>
<path d="M895,545 h170 v44 q-42,12 -85,0 t-85,0 z" class="poc-dok"/>
<text x="980" y="563" class="poc-chip poc-chipkopf">Invoice</text>
<text x="980" y="579" class="poc-chip poc-klein">PDF + XML</text>
<rect x="25" y="400" width="26" height="18" rx="8" class="poc-paket"/>
<text x="38.0" y="414.0" class="poc-chip"></text>
<text x="61" y="414" class="poc-notiz" text-anchor="start">Data package (ZIP with checksums)</text>
<rect x="25" y="430" width="26" height="18" rx="8" class="poc-datei"/>
<text x="38.0" y="444.0" class="poc-chip"></text>
<text x="61" y="444" class="poc-notiz" text-anchor="start">File</text>
<rect x="25" y="460" width="26" height="18" rx="8" class="poc-ausgabe"/>
<text x="38.0" y="474.0" class="poc-chip"></text>
<text x="61" y="474" class="poc-notiz" text-anchor="start">Output</text>
</svg>
<h2>Workflow</h2>
<ol>
<li><b>LV-Viewer</b> (employer, planning): reads the ONLV, shows the bill of quantities, determines the quantities and passes them to the contractor via <b>WFM data</b> as a data package (bill of quantities PDF and quantities XML).</li>
<li><b>LV-digBtb</b> (contractor): reads the ONLV and takes over the planned quantities from the quantities XML; items that are not in the quantities XML come from the ONLV and can be recorded as well. Digital site diary – record work per item with quantities, photos, video and voice recordings. <b>Forward to billing</b> creates a data package with the bill of quantities XML and the site diary (.dbtb).</li>
<li><b>LV-Abrechner</b> (contractor): takes over the site diary quantities, checks them against the bill of quantities and bills them including the option surcharge. With <b>self-billing</b> the billing (.abrv) is created as a data package for the employer; with <b>invoicing</b> the invoice is produced as PDF and XML.</li>
<li><b>LV-Gutschrift</b> (employer, billing): imports the billing, checks and corrects quantities with a reason and creates the interim, final or overall self-billing invoice for the contractor.</li>
</ol>
<h2>What is demonstrated</h2>
<ul>
<li>A continuous data flow across four modules and two contracting parties using open file formats (ONLV, XML, ZIP).</li>
<li>Data packages with checksums: they are stored in the project folder under <b>Austausch</b> and loaded into the next module by drag &amp; drop; the module checks completeness and project assignment.</li>
<li>Bills of quantities and quantities are processed in the browser and stored in the project folder; the server only provides the modules and checks the sign-in.</li>
<li>User interface as well as PDF and Excel output in German or English, largely accessible according to WCAG 2.1 AA.</li>
</ul>
<p class="klein">Proof of concept: the scope of functions serves to trial the workflow and is not a finished product. The <a href="{{link_nutzung}}">Terms of Use</a> apply.</p>'],
  'barrierefreiheit' => ['Accessibility Statement', '<p class="recht-uebersetzung">This English version is a non-binding courtesy translation. Only the <a href="{{link_deutsch}}">German version</a> is legally binding.</p>
<p class="klein">As of: {{stand}}</p>
<p>{{name}} endeavours to make the LV modules (LV-Viewer, LV-digBtb, LV-Abrechner and LV-Gutschrift) and this website accessible. The benchmark is the Web Content Accessibility Guidelines (WCAG) 2.1, conformance level AA, on which the European standard EN 301 549 is also based.</p>

<h2>Compliance status</h2>
<p>The LV modules are <b>partially compliant</b> with WCAG 2.1 AA. The content listed below is not yet or not fully accessible.</p>

<h2>What has been implemented</h2>
<ul>
<li>All controls can be reached with the keyboard and have a clearly visible focus frame.</li>
<li>A “Skip to content” link leads past the header directly to the work area.</li>
<li>Input fields have understandable names for screen readers, quantity fields for example “Quantity 01.02.03A short text”.</li>
<li>Dialogs are marked up as such: focus moves into the dialog when it opens, stays there and returns after closing. <kbd>Esc</kbd> closes the dialog.</li>
<li>Messages (such as “saved” or errors) are read out by screen readers.</li>
<li>Texts reach a contrast of at least 4.5 : 1 in light and dark mode; links are underlined.</li>
<li>With the system setting “Reduce motion”, animations are switched off.</li>
<li>The view can be enlarged in the browser; there are also zoom levels of 75 %, 100 % and 125 %.</li>
<li>The user interface is available in German and English.</li>
</ul>

<h2>Keyboard operation</h2>
<table class="recht-tab">
<thead><tr><th scope="col">Key</th><th scope="col">Effect</th></tr></thead>
<tbody>
<tr><td><kbd>Tab</kbd> / <kbd>Shift</kbd>+<kbd>Tab</kbd></td><td>next / previous control</td></tr>
<tr><td><kbd>Enter</kbd> or <kbd>Space</kbd></td><td>activate a button, show or hide the long text</td></tr>
<tr><td><kbd>←</kbd> / <kbd>→</kbd> in the tab bar</td><td>change section (Cover Sheet, Bill of Quantities, …)</td></tr>
<tr><td><kbd>←</kbd> / <kbd>→</kbd> on a group</td><td>collapse or expand the group</td></tr>
<tr><td><kbd>↑</kbd> / <kbd>↓</kbd> in the Bill of Quantities</td><td>previous / next row or previous / next quantity</td></tr>
<tr><td><kbd>F4</kbd> in a quantity field</td><td>open the quantity calculator</td></tr>
<tr><td><kbd>Alt</kbd>+<kbd>Enter</kbd> in an item</td><td>open the item in detail (like double-click)</td></tr>
<tr><td><kbd>Esc</kbd></td><td>close or cancel a dialog</td></tr>
<tr><td><kbd>Ctrl</kbd>+<kbd>Z</kbd> in the Bill of Quantities</td><td>undo the last quantity change</td></tr>
</tbody>
</table>

<h2>Content that is not accessible</h2>
<ul>
<li><b>PDF outputs</b> (reports, invoices, self-billing invoices, Bill of Quantities) are not tagged PDF documents and are only partly readable for screen readers. Accessible alternatives are the Excel and XML outputs with the same content.</li>
<li><b>Charts</b> in the dashboard have no text alternative; the figures are in the tables next to them or in the Excel outputs.</li>
<li><b>Large Bills of Quantities</b> are built as a long list and not marked up as a tree structure according to WAI-ARIA; navigation is via Tab, the arrow keys and the search.</li>
<li>Files can also be loaded by drag and drop; there is an equivalent button for each.</li>
<li>Display at 400 % magnification (reflow without horizontal scrolling) is not consistently achieved for the wide tables.</li>
<li>The content of Bills of Quantities (short and long texts) is shown in the language of the ONLV file and is not translated.</li>
</ul>

<h2>Preparation of this statement</h2>
<p>This statement is based on a self-assessment by the Operator: an automatic check of all modules with axe-core (WCAG 2.1 A and AA, light and dark mode, all sections and dialogs) and a check of keyboard operation. It was prepared on {{stand}} and is updated in the event of significant changes.</p>

<h2>Reporting barriers</h2>
<p>If you notice barriers or need content in an accessible form, please write to <a href="mailto:{{email}}">{{email}}</a><span data-opt="telefon"> or call {{telefon}}</span>. Please state the module, the section and a short description. As set out in the <a href="{{link_nutzung}}">Terms of Use</a>, there is no entitlement to adaptations; however, accessibility comments are reviewed and taken into account where possible.</p>'],
];

function betreiber(): array {
  $d = [];
  foreach (BETREIBER_FELDER as [$k, , $v]) $d[$k] = $v;
  $f = SPEICHER . '/betreiber.json';
  if (is_file($f)) {
    $j = json_decode((string)file_get_contents($f), true);
    if (is_array($j)) foreach ($d as $k => $_) if (isset($j[$k]) && is_string($j[$k])) $d[$k] = $j[$k];
  }
  return $d;
}
// Pflichtangaben, die noch fehlen oder noch Platzhalter [..] enthalten
function betreiber_offen(): array {
  $b = betreiber(); $o = [];
  foreach (BETREIBER_FELDER as [$k, $l, $v])
    if (in_array($k, ['name', 'anschrift', 'email', 'gerichtsstand', 'hosting', 'hosting_anschrift', 'quellcode'], true) && (trim($b[$k]) === '' || str_contains($b[$k], '['))) $o[] = $l;
    elseif (str_contains($b[$k], '[')) $o[] = $l;
  return $o;
}
function betreiber_speichern(array $neu): void {
  $d = [];
  foreach (BETREIBER_FELDER as [$k]) $d[$k] = mb_substr(trim((string)($neu[$k] ?? '')), 0, 300);
  $f = SPEICHER . '/betreiber.json';
  file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
  @chmod($f, 0600);
}
function recht_en(): bool { return function_exists('sprache') && sprache() === 'en'; }
function recht_html(string $art): string {
  [, $html] = (recht_en() ? RECHT_SEITEN_EN : RECHT_SEITEN)[$art];
  $b = betreiber();
  $w = ['stand' => RECHT_STAND, 'link_nutzung' => 'index.php?s=nutzung', 'link_lizenz' => 'index.php?s=lizenz', 'link_lizenztext' => 'LICENSE.txt',
        'link_hinweise' => 'THIRD-PARTY-NOTICES.txt', 'link_deutsch' => 'index.php?s=' . $art . '&amp;sprache=de',
        'ip_tage' => (string)(int)cfg('ip_tage', 90), 'protokoll_tage' => (string)(int)cfg('protokoll_tage', 365)];
  foreach ($b as $k => $v) $w[$k] = h($v);
  if (trim($b['gegenstand_en'] ?? '') === '') $w['gegenstand_en'] = h($b['gegenstand'] ?? '');
  $html = preg_replace_callback('/<(p|span) data-opt="(\w+)">(.*?)<\/\1>/s',
    fn($m) => trim($b[$m[2]] ?? '') === '' ? '' : "<$m[1]>$m[3]</$m[1]>", $html);
  return preg_replace_callback('/\{\{(\w+)\}\}/', fn($m) => $w[$m[1]] ?? '', $html);
}
function recht_links(string $ohne = ''): string {
  $l = recht_en() ? ['impressum' => 'Legal Notice', 'datenschutz' => 'Privacy', 'nutzung' => 'Terms of Use', 'lizenz' => 'Licence', 'poc' => 'Proof of Concept', 'barrierefreiheit' => 'Accessibility']
                  : ['impressum' => 'Impressum', 'datenschutz' => 'Datenschutz', 'nutzung' => 'Nutzungsbedingungen', 'lizenz' => 'Lizenz', 'poc' => 'Proof of Concept', 'barrierefreiheit' => 'Barrierefreiheit'];
  return implode(' · ', array_map(fn($k) => '<a href="index.php?s=' . $k . '">' . $l[$k] . '</a>', array_filter(array_keys($l), fn($k) => $k !== $ohne)));
}
function seite_recht(string $art): void {
  [$t] = (recht_en() ? RECHT_SEITEN_EN : RECHT_SEITEN)[$art];
  seite($t, '<article class="recht" lang="' . (recht_en() ? 'en-GB' : 'de') . '"><h1 class="seiten-titel">' . h($t) . '</h1>' . recht_html($art)
    . '<p class="recht-fuss">' . recht_links($art) . ' · <a href="index.php">' . (recht_en() ? 'Back to the start page' : 'Zur Startseite') . '</a></p></article>', ['breit' => true]);
}
