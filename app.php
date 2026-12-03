<?php
// LV-Module – Tor: liefert Module, Bibliotheken und Dokumentation nur an angemeldete Benutzer mit Recht.
// Aufruf: app.php/lv-viewer_540.html, app.php/lib/…, app.php/docs/…
declare(strict_types=1);
define('LV_AUTH', true);
require __DIR__ . '/auth/kern.php';

if (cfg('nur_https', true) && !ist_https()) { http_response_code(403); exit('Nur über HTTPS.'); }
sitzung_start();

$pfad = (string)($_SERVER['PATH_INFO'] ?? '');
if ($pfad === '' && isset($_SERVER['ORIG_PATH_INFO'])) $pfad = (string)$_SERVER['ORIG_PATH_INFO'];
$pfad = ltrim(rawurldecode($pfad), '/');

$u = benutzer();

// Lebenszeichen aus den Modulen (hält die Sitzung bei Arbeit im Modul offen)
if ($pfad === '__ping') {
  header('Content-Type: application/json');
  header('Cache-Control: no-store');
  if (!$u) { http_response_code(401); echo '{"ok":false}'; exit; }
  echo json_encode(['ok' => true, 'leerlauf_min' => (int)cfg('leerlauf_min', 60)]);
  exit;
}

function verweigern(int $code, string $text): void {
  http_response_code($code);
  header('Content-Type: text/html; charset=UTF-8');
  header('Cache-Control: no-store');
  $start = str_repeat('../', substr_count($GLOBALS['pfad'], '/') + 1) . 'index.php';
  echo '<!DOCTYPE html><html lang="de"><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>LV-Module</title>'
    . '<body style="font-family:system-ui,sans-serif;background:#0d0c0b;color:#f2eee8;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0">'
    . '<div style="max-width:440px;padding:24px;text-align:center"><p style="font-size:17px">' . h($text) . '</p><p><a style="color:#e8702f" href="' . h($start) . '">Zur Startseite</a></p></div></body></html>';
  exit;
}

// Pfad prüfen: keine Ausbrüche aus app\, keine versteckten Dateien
if ($pfad === '' || str_contains($pfad, "\0") || preg_match('#(^|/)\.#', $pfad) || str_contains($pfad, '..') || str_contains($pfad, '\\')) verweigern(404, 'Nicht gefunden.');
$datei = realpath(APPDIR . '/' . $pfad);
$basis = realpath(APPDIR);
if (!$datei || !$basis || !str_starts_with($datei, $basis . DIRECTORY_SEPARATOR) || !is_file($datei)) {
  if (!$u) verweigern(401, 'Bitte zuerst anmelden.');
  verweigern(404, 'Nicht gefunden.');
}

$istHtml = (bool)preg_match('/\.html?$/i', $datei);
if (!$u) {
  if ($istHtml) {
    $_SESSION['hinweis'] = 'Bitte zuerst anmelden.';
    $start = str_repeat('../', substr_count($pfad, '/') + 1) . 'index.php';
    header('Location: ' . $start);
    exit;
  }
  verweigern(401, 'Bitte zuerst anmelden.');
}

// Modulrecht für die Modul-Seiten
$name = basename($datei);
foreach (MODULE as $k => $m) {
  if (str_starts_with(strtolower($name), $m['praefix']) && $istHtml) {
    if (!in_array($k, module_von($u), true)) {
      proto('kein_recht', (int)$u['id'], $u['email'], $name);
      verweigern(403, 'Für ' . $m['name'] . ' fehlt die Berechtigung. Bitte beim Administrator anfragen.');
    }
    $modul = $k;
  }
}

$typen = ['html' => 'text/html; charset=UTF-8', 'htm' => 'text/html; charset=UTF-8', 'js' => 'text/javascript; charset=UTF-8', 'css' => 'text/css; charset=UTF-8',
  'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'json' => 'application/json', 'md' => 'text/plain; charset=UTF-8', 'txt' => 'text/plain; charset=UTF-8',
  'png' => 'image/png', 'jpg' => 'image/jpeg', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'pdf' => 'application/pdf', 'xml' => 'application/xml'];
$ext = strtolower(pathinfo($datei, PATHINFO_EXTENSION));
if (!isset($typen[$ext])) verweigern(404, 'Nicht gefunden.');
header('Content-Type: ' . $typen[$ext]);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');
if (ist_https()) header('Strict-Transport-Security: max-age=31536000');

if (!$istHtml) {
  // Bibliotheken und Schriften: privat zwischenspeichern
  header('Cache-Control: private, max-age=86400');
  $mtime = filemtime($datei);
  header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
  if (strtotime((string)($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '')) === $mtime) { http_response_code(304); exit; }
  header('Content-Length: ' . filesize($datei));
  readfile($datei);
  exit;
}

// Modul-Seite: Sitzungsleiste einfügen
header('Cache-Control: no-store');
$html = file_get_contents($datei);
$start = str_repeat('../', substr_count($pfad, '/') + 1) . 'index.php';
$daten = json_encode(['name' => $u['name'], 'email' => $u['email'], 'firma' => $u['firma'], 'telefon' => (string)($u['telefon'] ?? ''), 'rolle' => rolle_von($u), 'admin' => darf_verwalten($u), 'start' => $start,
  'abmelden' => $start . '?s=abmelden&t=' . csrf(), 'ping' => str_repeat('../', substr_count($pfad, '/')) . '__ping'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$leiste = <<<HTML
<div id="lvSitzung" style="position:fixed;left:10px;bottom:6px;z-index:2147483000;display:flex;gap:10px;align-items:center;font:11px/1.4 'DM Mono',ui-monospace,monospace;background:rgba(23,22,20,.92);color:#c0b8ae;border:1px solid #4a4642;border-radius:5px;padding:4px 9px;max-width:calc(100vw - 20px)">
  <span id="lvSitzungName" style="color:#f2eee8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"></span>
  <a id="lvSitzungStart" style="color:#e8702f;text-decoration:none" href="#" target="lvStart">Module</a>
  <a id="lvSitzungAb" style="color:#e8702f;text-decoration:none" href="#">Abmelden</a>
</div>
<div id="lvSitzungAbgelaufen" role="alert" style="display:none;position:fixed;left:50%;top:12px;transform:translateX(-50%);z-index:2147483001;background:#3a1a10;color:#fff;border:1px solid #e05636;border-radius:6px;padding:10px 16px;font:13px/1.5 system-ui,sans-serif;max-width:92vw">
  Die Anmeldung ist abgelaufen. Die Daten in diesem Fenster bleiben erhalten – bitte speichern und in einem neuen Tab <a style="color:#ffb08a" target="_blank" rel="noopener" id="lvSitzungNeu" href="#">neu anmelden</a>.
</div>
<script>
(function () {
  var B = {$daten};
  window.LV_BENUTZER = { name: B.name, email: B.email, firma: B.firma, telefon: B.telefon, rolle: B.rolle, admin: !!B.admin };
  document.getElementById('lvSitzungName').textContent = '\u{1F464} ' + B.name;
  document.getElementById('lvSitzungName').title = B.email;
  document.getElementById('lvSitzungStart').href = B.start;
  document.getElementById('lvSitzungNeu').href = B.start;
  var ab = document.getElementById('lvSitzungAb');
  ab.href = B.abmelden;
  ab.addEventListener('click', function (e) {
    if (typeof _LV_DIRTY !== 'undefined' && _LV_DIRTY && !confirm('Es gibt ungespeicherte Änderungen. Trotzdem abmelden?')) e.preventDefault();
  });
  // Sachbearbeiter vorschlagen, wenn das Feld leer ist
  // … und die Telefonnummer dazu (nur wenn der angemeldete Benutzer der Sachbearbeiter ist)
  setTimeout(function () {
    function setzen(el, v) { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }
    [['db-sb-abrechnung', 'db-tel-abrechnung'], ['db-sb-bautagebuch', 'db-tel-bautagebuch']].forEach(function (p) {
      var sb = document.getElementById(p[0]), tel = document.getElementById(p[1]);
      if (sb && !sb.value && !sb.readOnly && !sb.disabled) setzen(sb, B.name);
      if (!sb || !tel || tel.readOnly || tel.disabled || sb.value.trim() !== B.name) return;
      var t = tel.value.trim();
      if (B.telefon && (!t || t.indexOf('@') >= 0)) setzen(tel, B.telefon);
      else if (t && t === B.email) setzen(tel, '');   // E-Mail-Adresse gehört nicht ins Telefonfeld
    });
  }, 1500);
  // Lebenszeichen: nur wenn im Modul gearbeitet wird
  var aktiv = false;
  ['keydown', 'pointerdown', 'wheel'].forEach(function (ev) { window.addEventListener(ev, function () { aktiv = true; }, { passive: true, capture: true }); });
  function ping() {
    if (!aktiv) return;
    aktiv = false;
    fetch(B.ping, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
      if (r.status === 401) document.getElementById('lvSitzungAbgelaufen').style.display = 'block';
    }).catch(function () {});
  }
  setInterval(ping, 5 * 60 * 1000);
})();
</script>
HTML;
$pos = strripos($html, '</body>');
echo $pos === false ? $html . $leiste : substr($html, 0, $pos) . $leiste . substr($html, $pos);
