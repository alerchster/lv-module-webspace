<?php
// LV-Module – Seitenrahmen und Bausteine
declare(strict_types=1);
// Adresse einer Datei in assets/ mit Änderungsstand – nach einem Update lädt der Browser sie sicher neu
function asset(string $datei): string {
  $p = __DIR__ . '/../assets/' . $datei;
  return 'assets/' . $datei . (is_file($p) ? '?v=' . filemtime($p) : '');
}
if (!defined('LV_AUTH')) { http_response_code(403); exit; }

// Hilfe: Bedienungsanleitung „Startseite und Verwaltung“ beim Kapitel der aktuellen Seite (assets/hilfe/, öffentlich)
function hilfe_link(?array $u): string {
  $pdf = 'hilfe/Bedienungsanleitung_LV-Module_Startseite-Verwaltung.pdf';
  if (!is_file(__DIR__ . '/../assets/' . $pdf)) return '';
  $s = (string)($_GET['s'] ?? '');
  $kap = match ($s) {
    '' => $u ? '4' : '3', 'anmelden', 'code', 'abmelden' => '3', 'einrichten' => '2.1', 'einrichten2fa' => '2.3', 'codes' => '2.4',
    'registrieren', 'bestaetigung_neu' => '5', 'bestaetigen' => '5.1', 'einladung' => '6.3', 'vergessen', 'zuruecksetzen' => '8.1', 'konto' => '7',
    'admin' => ['organisationen' => '9.6', 'gruppen' => '9.2', 'protokoll' => '9.3', 'mailtest' => '9.5', 'impressum' => '9.4'][(string)($_GET['t'] ?? '')] ?? '9.1',
    'impressum', 'datenschutz', 'nutzung', 'lizenz', 'poc', 'barrierefreiheit' => '10',
    default => '',
  };
  $alle = is_file(__DIR__ . '/hilfe_seiten.php') ? (array)(include __DIR__ . '/hilfe_seiten.php') : [];
  if (!isset($alle['de'])) $alle = ['de' => $alle, 'en' => []];
  // Link je Sprache: die Seite schaltet die Sprache im Browser um (konto.js wählt beim Klick bzw. F1 den passenden)
  $link = function (string $datei, array $seiten) use ($kap): string {
    for ($k = $kap, $n = 0; $k !== '' && !$n; $k = str_contains($k, '.') ? substr($k, 0, strrpos($k, '.')) : '') $n = (int)($seiten[$k] ?? 0);
    return asset($datei) . ($n ? '&s=' . $n . '#page=' . $n : '');
  };
  $de = $link($pdf, (array)$alle['de']);
  $pdf_en = 'hilfe/User-Manual_LV-Module_Start-Page-Administration.pdf';
  $en = (!empty($alle['en']) && is_file(__DIR__ . '/../assets/' . $pdf_en)) ? $link($pdf_en, (array)$alle['en']) : $de;
  // Umschalt+F1 bzw. Umschalt+Klick: Technische Programmbeschreibung (app/docs/, nur angemeldet – sonst führt app.php zur Anmeldung)
  $tk = '1';
  foreach (['9.5' => '8', '9.4' => '7', '9.3' => '6.3', '10' => '7', '9' => '4.7', '8' => '4.5', '7' => '4.5', '6' => '4.2', '5' => '4.2', '4' => '4.6', '3' => '4.3', '2.3' => '4.3', '2.4' => '4.3', '2' => '4.1'] as $a => $z)
    if ($kap === $a || str_starts_with($kap, $a . '.')) { $tk = $z; break; }
  $tlink = function (string $datei, array $seiten) use ($tk): string {
    for ($k = $tk, $n = 0; $k !== '' && !$n; $k = str_contains($k, '.') ? substr($k, 0, strrpos($k, '.')) : '') $n = (int)($seiten[$k] ?? 0);
    return 'app.php/docs/' . $datei . ($n ? '?s=' . $n . '#page=' . $n : '');
  };
  $tde = $tlink('Technische-Programmbeschreibung_LV-Module_Startseite-Verwaltung.pdf', (array)($alle['tpb_de'] ?? []));
  $ten = !empty($alle['tpb_en']) ? $tlink('Technical-Description_LV-Module_Start-Page-Administration.pdf', (array)$alle['tpb_en']) : $tde;
  return '<a class="theme-btn hilfe-btn" id="lvHilfeLink" href="' . h(function_exists('sprache') && sprache() === 'en' ? $en : $de) . '" data-de="' . h($de) . '" data-en="' . h($en) . '" data-tde="' . h($tde) . '" data-ten="' . h($ten) . '" target="lvHilfe" rel="noopener" title="Bedienungsanleitung öffnen (F1; Umschalt+F1: Technische Dokumentation)">Hilfe</a>';
}

function seite(string $titel, string $inhalt, array $o = []): void {
  kopfzeilen();
  $u = benutzer();
  $hinweis = $_SESSION['hinweis'] ?? '';
  unset($_SESSION['hinweis']);
  $menue = '';
  if ($u) {
    $menue = '<nav class="menue" aria-label="Menü"><span class="wer" title="' . h($u['email']) . '">' . h($u['name']) . '</span>'
      . '<a href="index.php">Module</a><a href="index.php?s=konto">Konto</a>'
      . (darf_verwalten($u) ? '<a href="index.php?s=admin">Admin</a>' : '')
      . '<a href="index.php?s=abmelden&amp;t=' . h(csrf()) . '">Abmelden</a></nav>';
  }
  $meld = '';
  foreach ([['ok', $o['ok'] ?? ''], ['fehler', $o['fehler'] ?? ''], ['info', $hinweis]] as [$k, $m])
    if ($m !== '') $meld .= '<div class="meldung ' . $k . '" role="' . ($k === 'fehler' ? 'alert' : 'status') . '">' . $m . '</div>';
  $breit = !empty($o['breit']);
  // Sprachwahl des Browsers beim Benutzer merken (für E-Mails)
  if ($u && function_exists('sprache') && isset($_COOKIE['lv_sprache']) && in_array($_COOKIE['lv_sprache'], ['de', 'en'], true) && ($u['sprache'] ?? 'de') !== $_COOKIE['lv_sprache'])
    q('UPDATE benutzer SET sprache = ? WHERE id = ?', [$_COOKIE['lv_sprache'], $u['id']]);
  $lang = function_exists('sprache') && sprache() === 'en' ? 'en-GB' : 'de';
  echo '<!DOCTYPE html><html lang="' . $lang . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<meta name="robots" content="noindex, nofollow"><title>' . h($titel) . ' · LV-Module</title>'
    . '<link rel="stylesheet" href="assets/fonts/fonts.css"><link rel="stylesheet" href="' . asset('stil.css') . '">'
    . '<script src="assets/qrcode-1.4.4.js" defer></script><script src="' . asset('konto.js') . '" defer></script></head><body' . (empty($o['ohne_hintergrund']) ? ' class="mit-hg"' : '') . '>'
    . '<header><div class="wrap kopf"><a class="brand" href="index.php">LV·Module <span>· ÖNORM A2063</span></a>'
    . '<div class="kopf-r">' . $menue . hilfe_link($u) . '<button class="theme-btn" type="button" data-lv-sprachwahl>EN</button><button class="theme-btn" id="themeBtn" type="button" title="Hell / Dunkel">Hell / Dunkel</button></div></div></header>'
    . '<main class="' . ($breit ? 'wrap' : 'wrap schmal') . '">' . ($breit ? $meld : '') . ($breit ? '' : '<div class="karte-form"><h1>' . h($titel) . '</h1>' . $meld) . $inhalt . ($breit ? '' : '</div>') . '</main>'
    . '<footer><div class="wrap fuss"><span>© 2026 Ing. Anton Lerchster · <a href="index.php?s=lizenz" title="GNU Affero General Public License, Version 3 oder später">AGPL-3.0</a></span>' . lizenz_fuss() . '<span class="recht-links">' . recht_links() . '</span><span>'
    . h(implode(' · ', array_map(fn($m) => $m['name'] . ' ' . $m['version'], MODULE))) . '</span></div></footer><script src="' . asset('i18n.js') . '"></script></body></html>';
  exit;
}

function feld(string $name, string $label, string $typ = 'text', string $wert = '', array $a = []): string {
  $attr = '';
  foreach ($a as $k => $v) $attr .= is_int($k) ? ' ' . h($v) : ' ' . h($k) . '="' . h($v) . '"';
  $id = 'f_' . $name;
  $pw = $typ === 'password';
  return '<label class="feld" for="' . $id . '"><span>' . h($label) . '</span>'
    . ($pw ? '<span class="pw-wrap">' : '')
    . '<input id="' . $id . '" name="' . h($name) . '" type="' . h($typ) . '" value="' . h($wert) . '"' . $attr . '>'
    . ($pw ? '<button type="button" class="pw-zeigen" data-fuer="' . $id . '" title="Passwort anzeigen" aria-label="Passwort anzeigen">◉</button></span>' : '')
    . '</label>';
}
function knopf(string $text, string $klasse = 'primaer', string $name = '', string $wert = ''): string {
  return '<button type="submit" class="knopf ' . $klasse . '"' . ($name ? ' name="' . h($name) . '" value="' . h($wert) . '"' : '') . '>' . h($text) . '</button>';
}
function code_feld(string $label = 'Code aus dem Microsoft Authenticator', bool $fokus = false): string {
  $a = ['inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'pattern' => '[0-9 ]{6,7}|[0-9A-Fa-f \\-]{10,12}',
    'maxlength' => '12', 'required', 'placeholder' => '123 456', 'class' => 'code'];
  if ($fokus) $a[] = 'autofocus';   // nach „Weiter“ gleich den Code eingeben
  return feld('code', $label, 'text', '', $a);
}
function pw_regel(): string {
  return '<p class="klein">Mindestens ' . MIN_PASSWORT . ' Zeichen. Ein langer Satz ist sicherer und leichter zu merken als ein kurzes, kompliziertes Passwort.</p>';
}

// Lizenz aus app/daten/lizenz.js (gleiche Datei wie für die Module)
function lizenz(): array {
  $f = APPDIR . '/daten/lizenz.js';
  $l = [];
  if (is_file($f) && preg_match_all('/\\b(holder|id|issued|validUntil|edition)\\s*:\\s*([\'"])(.*?)\\2/', (string)file_get_contents($f), $m, PREG_SET_ORDER))
    foreach ($m as $x) $l[$x[1]] ??= $x[3];
  return $l;
}
function lizenz_fuss(): string {
  $l = lizenz();
  if (($l['holder'] ?? '') === '' && ($l['id'] ?? '') === '') return '<span>keine Lizenzdatei (app/daten/lizenz.js)</span>';
  $fd = fn(string $s) => preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $s) ? implode('.', array_reverse(explode('-', $s))) : $s;
  $bis = (string)($l['validUntil'] ?? '');
  $abgel = preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $bis) && $bis < date('Y-m-d');
  $ed = ['light' => 'Light', 'pro' => 'Pro', 'extended' => 'Extended'][strtolower($l['edition'] ?? 'extended')] ?? 'Extended';
  $teile = array_filter(['Lizenz ' . ($l['id'] ?? '—'), $l['holder'] ?? '—', $ed, $bis !== '' ? ($abgel ? 'abgelaufen am ' : 'gültig bis ') . $fd($bis) : '']);
  return '<span' . ($abgel ? ' style="color:var(--fehl)"' : '') . '>' . h(implode(' · ', $teile)) . '</span>';
}

function startseite(array $u): void {
  $rechte = module_von($u);
  $pfeil = '<svg viewBox="0 0 40 14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M1 7h36M31 1.5 37.5 7 31 12.5"/></svg>';
  $alle = MODULE;
  $karten = [];
  $i = 0;
  foreach ($alle as $k => $m) {
    $i++;
    $darf = $m['datei'] && in_array($k, $rechte, true);
    $tag = $darf ? 'a' : 'div';
    $cls = $m['datei'] ? ($darf ? '' : ' gesperrt') : ' later';
    $attr = $darf ? ' href="app.php/' . h($m['datei']) . '" target="_blank" rel="opener" title="' . h($m['name']) . ' in neuem Tab öffnen"' : ' aria-disabled="true"';
    $knopf = $m['datei'] ? ($darf ? 'Öffnen →' : 'keine Berechtigung') : 'folgt';
    $karten[] = "<$tag class=\"card$cls\"$attr>"
      . '<div class="top"><span class="step">' . sprintf('%02d', $i) . '</span><span class="role ' . $m['rolle'] . '">' . h($m['rolleText']) . '</span></div>'
      . '<h2>' . h($m['name']) . '</h2><div class="ver">' . ($m['datei'] ? 'Version ' . h($m['version']) : h($m['version'])) . '</div>'
      . '<p>' . h($m['text']) . '</p><ul>' . implode('', array_map(fn($p) => '<li>' . h($p) . '</li>', $m['punkte'])) . '</ul>'
      . '<div class="out">' . ($m['ergebnis'] ? 'Ergebnis: <code>' . h($m['ergebnis'][0]) . '</code>' . h($m['ergebnis'][1]) : '&nbsp;') . '</div>'
      . '<span class="open">' . $knopf . '</span>' . "</$tag>";
    if ($i < count($alle)) $karten[] = '<div class="arrow"><span class="file">' . h($m['ergebnis'][0] ?? '') . '</span>' . $pfeil . '</div>';
  }
  // LV-digBtb mobil: Bautagebuch am Smartphone (Link und QR-Code zum Öffnen am Handy)
  $mobil = '';
  $mm = MODULE['digbtb']['mobil'] ?? null;
  if ($mm && in_array('digbtb', $rechte, true) && is_file(APPDIR . '/' . $mm['datei'])) {
    $url = basis_url() . 'app.php/' . $mm['datei'];
    $mobil = '<section class="mobil-karte" aria-labelledby="mobilT"><div class="mk-text"><h2 id="mobilT">📱 ' . h($mm['name']) . ' <span class="ver">Version ' . h($mm['version']) . '</span></h2>'
      . '<p>Bautagebuch am Smartphone (Android und iPhone): Mengen, Fotos, Video- und Sprachaufnahmen auf der Baustelle erfassen – auch ohne Netz – und die Leistung direkt zur Abrechnung weiterleiten. Die Daten bleiben am Handy und gehen als Datenpaket weiter.</p>'
      . '<p class="mk-klein">Am Handy diesen QR-Code scannen und anmelden, dann im Browsermenü „Zum Startbildschirm hinzufügen“.</p>'
      . '<a class="knopf klein" href="app.php/' . h($mm['datei']) . '" target="_blank" rel="opener">Hier öffnen</a></div>'
      . '<div class="mk-qr" data-qr="' . h($url) . '" role="img" aria-label="QR-Code: ' . h($url) . '"></div></section>';
  } elseif ($mm && (int)$u['ist_admin']) {
    // Hinweis nur für Administratoren: Handy-Version fehlt am Server
    $mobil = '<section class="mobil-karte" role="alert"><div class="mk-text"><h2>📱 ' . h($mm['name']) . '</h2>'
      . '<p>Die Datei <code>app/' . h($mm['datei']) . '</code> fehlt am Server. Bitte zusammen mit <code>app/lv-digbtb-mobil-sw.js</code>, <code>app/lv-digbtb-mobil.json</code> und dem Ordner <code>app/lib/mobil/</code> hochladen.</p></div></section>';
  }
  $codes = wiederherstellung_rest((int)$u['id']);
  $warn = $codes <= 2 ? '<div class="meldung info">Nur noch ' . $codes . ' Wiederherstellungscode' . ($codes === 1 ? '' : 's') . ' übrig. <a href="index.php?s=konto">Neue erzeugen</a></div>' : '';
  seite('Module', $warn . '<section class="intro"><div class="kicker">Leistungsverzeichnis · Bautagebuch · Abrechnung</div>'
    . '<h1>Vom geplanten LV zur <em>fertigen Abrechnung</em>.</h1>'
    . '<p>Angemeldet als <b>' . h($u['name']) . '</b>' . ($u['firma'] ? ' (<span data-i18n="nein">' . h($u['firma']) . '</span>)' : '') . '.<br>Vier Module, ein gemeinsamer Ordner – jedes Modul übergibt seine Daten als Datei an das nächste.</p></section>'
    . '<section class="progordner" id="progOrdner" data-zustand="" aria-live="polite"><div class="po-kopf"><h2>Programmordner <span data-po="status">…</span></h2>'
    . '<button type="button" class="knopf primaer klein" data-po="knopf" hidden>📂 Programmordner verbinden</button>'
    . '<button type="button" class="knopf klein" data-po="anders" hidden>Anderen Ordner wählen</button></div>'
    . '<p data-po="detail">Wird geprüft …</p></section>'
    . '<section><div class="flow">' . implode('', $karten) . '</div></section>' . $mobil
    . '<section class="notes"><div class="note"><h3>Browser</h3>Am besten <b>Chrome</b> oder <b>Edge</b>. Nur dort können die Module direkt in den Projektordner schreiben – das braucht LV-digBtb für Fotos und Beilagen und LV-Abrechner für Belege, Belegnummern und den Vermerk im Bautagebuch.</div>'
    . '<div class="note"><h3>Daten bleiben am Rechner</h3>Die Module laufen im Browser. LV, Bautagebuch, Belege, Firmendaten und Nummernkreise liegen in deinem Programm- bzw. Projektordner und werden nicht auf den Server übertragen.'
    . '<pre>Programmordner\\daten\\   firmendaten.js, lv-einstellungen.js, nummernkreise.json
Projekte\\&lt;Projekt&gt;\\      .onlv .xml .dbtb Anlagen\\</pre></div>'
    . '<div class="note"><h3>Dokumentation</h3>Aufbau aller Dateien: <a href="app.php/docs/Dateiformate.md" target="_blank" rel="noopener">Dateiformate.md</a></div></section>'
    . '<script src="' . asset('programmordner.js') . '" defer></script>',
    ['breit' => true]);
}
