<?php
// LV-Module – Anmeldung: Grundfunktionen (Konfiguration, Datenbank, Sitzung, Schutz, Rechte)
declare(strict_types=1);
if (!defined('LV_AUTH')) { http_response_code(403); exit; }

$GLOBALS['CFG'] = require __DIR__ . '/config.php';
define('SPEICHER', __DIR__ . '/../speicher');
define('APPDIR', __DIR__ . '/../app');

// ─── Module: bei einer neuen Version nur hier Datei und Version ändern ───
const MODULE = [
  'viewer' => [
    'name' => 'LV-Viewer', 'praefix' => 'lv-viewer', 'datei' => 'lv-viewer_5150.html', 'version' => '5.15.0',
    'rolle' => 'ag', 'rolleText' => 'Planung',
    'text' => 'Leistungsverzeichnis (ONLV) ansehen, Mengen planen und das Deckblatt ausfüllen.',
    'punkte' => ['Mengen und Kostenaufstellung', 'Deckblatt mit LAA-Aufteilung', 'Daten WFM: Excel, PDF, XML'],
    'ergebnis' => ['.xml', 'Mengen-XML'],
  ],
  'digbtb' => [
    'name' => 'LV-digBtb', 'praefix' => 'lv-digbtb', 'datei' => 'lv-digbtb_1140.html', 'version' => '1.14.0',
    'rolle' => 'an', 'rolleText' => 'Baustelle',
    'text' => 'Digitales Bautagebuch: erbrachte Mengen je Teil-, Schluss- oder Gesamtleistung erfassen – oder nur dokumentieren (Tagesberichte, Fotos).',
    'punkte' => ['Soll aus der Mengen-XML', 'Tagesberichte und Einträge mit Fotos', 'Weiterleiten und Bestätigung durch den AG'],
    'ergebnis' => ['.dbtb', 'Bautagebuch'],
    // Handy-Variante (gleiches Recht wie LV-digBtb)
    'mobil' => ['name' => 'LV-digBtb mobil', 'datei' => 'lv-digbtb-mobil_100.html', 'version' => '1.4.0'],
  ],
  'abrechner' => [
    'name' => 'LV-Abrechner', 'praefix' => 'lv-abrechner', 'datei' => 'lv-abrechner_1150.html', 'version' => '1.15.0',
    'rolle' => 'an', 'rolleText' => 'Abrechnung',
    'text' => 'Leistungen aus dem Bautagebuch abrechnen – Teilrechnungen je Leistung, Schlussrechnung abzüglich der Teilrechnungen.',
    'punkte' => ['Rechnung (PDF, XML) mit 20 % USt', 'oder Abrechnung .abrv im Gutschriftverfahren', 'Dokumentationspaket für den Auftraggeber'],
    'ergebnis' => ['.abrv', 'Rechnung'],
  ],
  'gutschrift' => [
    'name' => 'LV-Gutschrift', 'praefix' => 'lv-gutschrift', 'datei' => 'lv-gutschrift_1110.html', 'version' => '1.11.0',
    'rolle' => 'ag', 'rolleText' => 'Prüfung',
    'text' => 'Abrechnungen (.abrv) des Auftragnehmers prüfen und gutschreiben – mit den Preisen des Auftraggebers.',
    'punkte' => ['Prüfmengen mit Begründung', 'Teil-, Schluss- oder Gesamtgutschrift', 'PDF mit 20 % USt'],
    'ergebnis' => ['.pdf', 'Gutschrift'],
  ],
];
const MIN_PASSWORT = 12;

function cfg(string $k, $d = null) { return $GLOBALS['CFG'][$k] ?? $d; }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function jetzt(): string { return gmdate('Y-m-d\TH:i:s\Z'); }
function ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? ''); }
function ist_https(): bool {
  return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
      || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
}
// Verzeichnis der Anwendung im Webspace, z. B. "/" oder "/lv/"
function basis_pfad(): string {
  $d = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
  return rtrim($d, '/') . '/';
}
function basis_url(): string {
  $b = rtrim((string)cfg('basis_url', ''), '/');
  if ($b !== '') return $b . '/';
  return (ist_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . basis_pfad();
}
function weiter(string $ziel): void { header('Location: ' . $ziel); exit; }

// ─── Datenbank ────────────────────────────────────────────
function db(): PDO {
  static $db = null;
  if ($db) return $db;
  if (!is_dir(SPEICHER)) mkdir(SPEICHER, 0700, true);
  $db = new PDO('sqlite:' . SPEICHER . '/benutzer.sqlite', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  $db->exec('PRAGMA foreign_keys = ON');
  $db->exec('PRAGMA busy_timeout = 5000');
  $db->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS benutzer (
      id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE COLLATE NOCASE, name TEXT NOT NULL, firma TEXT NOT NULL DEFAULT '',
      pw_hash TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'unbestaetigt', ist_admin INTEGER NOT NULL DEFAULT 0,
      totp_geheimnis TEXT, totp_aktiv INTEGER NOT NULL DEFAULT 0, totp_schritt INTEGER NOT NULL DEFAULT 0,
      fehlversuche INTEGER NOT NULL DEFAULT 0, gesperrt_bis INTEGER NOT NULL DEFAULT 0,
      erstellt TEXT NOT NULL, bestaetigt TEXT, freigeschaltet TEXT, freigeschaltet_von TEXT,
      letzte_anmeldung TEXT, pw_geaendert TEXT, sitzung_version INTEGER NOT NULL DEFAULT 1);
    CREATE TABLE IF NOT EXISTS gruppen (
      id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE COLLATE NOCASE, beschreibung TEXT NOT NULL DEFAULT '', module TEXT NOT NULL DEFAULT '');
    CREATE TABLE IF NOT EXISTS benutzer_gruppen (
      benutzer_id INTEGER NOT NULL REFERENCES benutzer(id) ON DELETE CASCADE,
      gruppe_id INTEGER NOT NULL REFERENCES gruppen(id) ON DELETE CASCADE, PRIMARY KEY (benutzer_id, gruppe_id));
    CREATE TABLE IF NOT EXISTS tokens (
      hash TEXT PRIMARY KEY, benutzer_id INTEGER NOT NULL REFERENCES benutzer(id) ON DELETE CASCADE,
      art TEXT NOT NULL, ablauf INTEGER NOT NULL, verwendet INTEGER NOT NULL DEFAULT 0);
    CREATE TABLE IF NOT EXISTS wiederherstellung (
      id INTEGER PRIMARY KEY, benutzer_id INTEGER NOT NULL REFERENCES benutzer(id) ON DELETE CASCADE,
      hash TEXT NOT NULL, verwendet TEXT);
    CREATE TABLE IF NOT EXISTS protokoll (
      id INTEGER PRIMARY KEY, zeit TEXT NOT NULL, ts INTEGER NOT NULL, benutzer_id INTEGER, email TEXT NOT NULL DEFAULT '',
      ereignis TEXT NOT NULL, ip TEXT NOT NULL DEFAULT '', details TEXT NOT NULL DEFAULT '');
    CREATE INDEX IF NOT EXISTS protokoll_ip ON protokoll(ip, ts);
  SQL);
  // Sprache je Benutzer (für E-Mails); ältere Datenbanken bekommen die Spalte nachträglich
  $spalten = array_column($db->query('PRAGMA table_info(benutzer)')->fetchAll(), 'name');
  if (!in_array('sprache', $spalten, true)) $db->exec("ALTER TABLE benutzer ADD COLUMN sprache TEXT NOT NULL DEFAULT 'de'");
  if (!in_array('telefon', $spalten, true)) $db->exec("ALTER TABLE benutzer ADD COLUMN telefon TEXT NOT NULL DEFAULT ''");
  // Organisationen je E-Mail-Domain (Supervisor genehmigt, Organisations-Administrator lädt ein)
  $neuOrg = !$db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'organisationen'")->fetchColumn();
  $db->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS organisationen (
      id INTEGER PRIMARY KEY, name TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'beantragt', module TEXT NOT NULL DEFAULT '',
      max_benutzer INTEGER NOT NULL DEFAULT 0, erstellt TEXT NOT NULL, genehmigt TEXT, genehmigt_von TEXT);
    CREATE TABLE IF NOT EXISTS org_domains (
      domain TEXT PRIMARY KEY COLLATE NOCASE, org_id INTEGER NOT NULL REFERENCES organisationen(id) ON DELETE CASCADE);
  SQL);
  if (!in_array('org_id', $spalten, true)) $db->exec('ALTER TABLE benutzer ADD COLUMN org_id INTEGER');
  if (!in_array('org_admin', $spalten, true)) $db->exec('ALTER TABLE benutzer ADD COLUMN org_admin INTEGER NOT NULL DEFAULT 0');
  if ($neuOrg) org_bestand_einordnen($db);
  // Rolle im Bautagebuch je Gruppe (AG = Auftraggeber, AN = Auftragnehmer); bestehende Standardgruppen bekommen sie nach dem Namen
  $gsp = array_column($db->query('PRAGMA table_info(gruppen)')->fetchAll(), 'name');
  if (!in_array('rolle', $gsp, true)) {
    $db->exec("ALTER TABLE gruppen ADD COLUMN rolle TEXT NOT NULL DEFAULT ''");
    $db->exec("UPDATE gruppen SET rolle = 'AG' WHERE name IN ('Auftraggeber', 'Gutschrift')");
    $db->exec("UPDATE gruppen SET rolle = 'AN' WHERE name IN ('Baustelle', 'Abrechnung')");
  }
  if (!(int)$db->query('SELECT COUNT(*) FROM gruppen')->fetchColumn()) {
    $g = $db->prepare('INSERT INTO gruppen (name, beschreibung, module, rolle) VALUES (?, ?, ?, ?)');
    $g->execute(['Auftraggeber', 'Planung und Bautagebuch beim Auftraggeber', 'viewer,digbtb', 'AG']);
    $g->execute(['Baustelle', 'Bautagebuch auf der Baustelle', 'digbtb', 'AN']);
    $g->execute(['Abrechnung', 'Bautagebuch und Abrechnung', 'digbtb,abrechner', 'AN']);
    $g->execute(['Gutschrift', 'Prüfung und Gutschrift beim Auftraggeber', 'viewer,digbtb,gutschrift', 'AG']);
    $g->execute(['Alle Module', 'Zugriff auf alle Module', 'viewer,digbtb,abrechner,gutschrift', '']);
  }
  return $db;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }

// ─── Organisationen ───────────────────────────────────────
// Frei zugängliche E-Mail-Anbieter: daraus wird keine Organisation (Adressen dort nur als Gast per Einladung)
const FREEMAIL = ['gmail.com', 'googlemail.com', 'gmx.at', 'gmx.de', 'gmx.net', 'gmx.ch', 'web.de', 'outlook.com', 'outlook.at', 'outlook.de', 'hotmail.com', 'hotmail.de',
  'live.com', 'live.at', 'live.de', 'msn.com', 'yahoo.com', 'yahoo.de', 'icloud.com', 'me.com', 'mac.com', 'aon.at', 'chello.at', 'a1.net', 'kabsi.at', 'utanet.at',
  'aol.com', 'mail.com', 'proton.me', 'protonmail.com', 'posteo.de', 't-online.de', 'freenet.de', 'yandex.com', 'zoho.com', 'tutanota.com'];
const ORG_STATUS = ['beantragt' => 'beantragt', 'aktiv' => 'aktiv', 'gesperrt' => 'gesperrt'];
function domain_von(string $email): string { $p = strrchr(trim($email), '@'); return $p === false ? '' : strtolower(substr($p, 1)); }
function ist_freemail(string $domain): bool { return in_array(strtolower($domain), FREEMAIL, true); }
function domain_gueltig(string $d): bool { return (bool)preg_match('/^(?=.{3,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $d); }
function org_lesen(?int $id): ?array { if (!$id) return null; $r = q('SELECT * FROM organisationen WHERE id = ?', [$id])->fetch(); return $r ?: null; }
function org_von_domain(string $domain): ?array {
  $r = q('SELECT o.* FROM organisationen o JOIN org_domains d ON d.org_id = o.id WHERE d.domain = ?', [strtolower($domain)])->fetch();
  return $r ?: null;
}
function org_domains(int $id): array { return q('SELECT domain FROM org_domains WHERE org_id = ? ORDER BY domain', [$id])->fetchAll(PDO::FETCH_COLUMN); }
// Belegte Plätze: alle Benutzer der Organisation (auch eingeladene und gesperrte)
function org_anzahl(int $id): int { return (int)q('SELECT COUNT(*) FROM benutzer WHERE org_id = ?', [$id])->fetchColumn(); }
function ist_supervisor(?array $u): bool { return $u !== null && (int)$u['ist_admin'] === 1; }
function ist_org_admin(?array $u): bool { return $u !== null && !ist_supervisor($u) && (int)($u['org_admin'] ?? 0) === 1 && (int)($u['org_id'] ?? 0) > 0; }
function darf_verwalten(?array $u): bool { return ist_supervisor($u) || ist_org_admin($u); }
// Konto nutzbar: Status aktiv und – falls in einer Organisation – Organisation aktiv
function org_nutzbar(array $u): bool {
  if (!(int)($u['org_id'] ?? 0) || ist_supervisor($u)) return true;
  $o = org_lesen((int)$u['org_id']);
  return $o !== null && $o['status'] === 'aktiv';
}
// Beim ersten Start mit Organisationen: bestehende Benutzer nach ihrer E-Mail-Domain einordnen (Freemail-Adressen und Supervisoren bleiben ohne)
function org_bestand_einordnen(PDO $db): void {
  $alle = $db->query('SELECT id, email, firma, ist_admin FROM benutzer ORDER BY id')->fetchAll();
  $orgs = [];
  foreach ($alle as $u) {
    if ((int)$u['ist_admin']) continue;
    $d = domain_von($u['email']);
    if ($d === '' || ist_freemail($d)) continue;
    if (!isset($orgs[$d])) {
      $db->prepare("INSERT INTO organisationen (name, status, module, max_benutzer, erstellt, genehmigt, genehmigt_von) VALUES (?, 'aktiv', ?, 0, ?, ?, 'Umstellung')")
        ->execute([$u['firma'] !== '' ? $u['firma'] : $d, implode(',', array_keys(MODULE)), jetzt(), jetzt()]);
      $orgs[$d] = (int)$db->lastInsertId();
      $db->prepare('INSERT INTO org_domains (domain, org_id) VALUES (?, ?)')->execute([$d, $orgs[$d]]);
    }
    $db->prepare('UPDATE benutzer SET org_id = ? WHERE id = ?')->execute([$orgs[$d], $u['id']]);
  }
}
function benutzer_id_von(string $email): ?array { $r = q('SELECT * FROM benutzer WHERE email = ?', [trim($email)])->fetch(); return $r ?: null; }
function benutzer_lesen(int $id): ?array { $r = q('SELECT * FROM benutzer WHERE id = ?', [$id])->fetch(); return $r ?: null; }

function proto(string $ereignis, ?int $uid = null, string $email = '', string $details = ''): void {
  q('INSERT INTO protokoll (zeit, ts, benutzer_id, email, ereignis, ip, details) VALUES (?, ?, ?, ?, ?, ?, ?)',
    [jetzt(), time(), $uid, $email, $ereignis, ip(), mb_substr($details, 0, 500)]);
  // Speicherdauer laut Datenschutzerklärung: IP-Adressen nach ip_tage, Einträge nach protokoll_tage (gelegentlich aufräumen)
  if (random_int(1, 20) === 1) protokoll_aufraeumen();
}
function protokoll_aufraeumen(): void {
  q("UPDATE protokoll SET ip = '' WHERE ip <> '' AND ts < ?", [time() - 86400 * max(1, (int)cfg('ip_tage', 90))]);
  q('DELETE FROM protokoll WHERE ts < ?', [time() - 86400 * max(30, (int)cfg('protokoll_tage', 365))]);
}
// Viele Fehlversuche oder Anfragen von derselben IP in 15 Minuten → kurz bremsen
function ip_gedrosselt(): bool {
  $n = (int)q("SELECT COUNT(*) FROM protokoll WHERE ip = ? AND ts > ? AND ereignis IN
      ('anmeldung_fehler','code_fehler','vergessen','registrierung','zuruecksetzen_fehler')", [ip(), time() - 900])->fetchColumn();
  return $n >= (int)cfg('ip_limit', 30);
}

// ─── Verschlüsselung des TOTP-Geheimnisses ────────────────
function schluessel(): string {
  $g = (string)cfg('geheimnis', '');
  if (strlen($g) < 32) throw new RuntimeException('config.php: "geheimnis" fehlt oder ist zu kurz.');
  return hash('sha256', $g, true);
}
function verschluesseln(string $klar): string {
  $iv = random_bytes(12);
  $c = openssl_encrypt($klar, 'aes-256-gcm', schluessel(), OPENSSL_RAW_DATA, $iv, $tag);
  return base64_encode($iv . $tag . $c);
}
function entschluesseln(string $wert): string {
  $b = base64_decode($wert, true);
  if ($b === false || strlen($b) < 29) return '';
  $k = openssl_decrypt(substr($b, 28), 'aes-256-gcm', schluessel(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
  return $k === false ? '' : $k;
}

// ─── Sitzung ──────────────────────────────────────────────
// Sitzungen in der eigenen SQLite-Datenbank – unabhängig davon, wie der Webspace PHP-Sitzungen speichert
// (easyname: memcached). Inhalt nur serverseitig; im Browser liegt nur die zufällige Sitzungs-ID im Cookie.
final class SqliteSitzungen implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
  public function open(string $path, string $name): bool {
    db()->exec('CREATE TABLE IF NOT EXISTS sitzungen (id TEXT PRIMARY KEY, daten BLOB NOT NULL, ts INTEGER NOT NULL)');
    return true;
  }
  public function close(): bool { return true; }
  public function read(string $id): string|false {
    $d = q('SELECT daten FROM sitzungen WHERE id = ? AND ts > ?', [hash('sha256', $id), time() - $this->dauer()])->fetchColumn();
    return $d === false ? '' : (string)$d;
  }
  public function write(string $id, string $data): bool {
    q('INSERT INTO sitzungen (id, daten, ts) VALUES (?, ?, ?) ON CONFLICT(id) DO UPDATE SET daten = excluded.daten, ts = excluded.ts', [hash('sha256', $id), $data, time()]);
    return true;
  }
  public function destroy(string $id): bool { q('DELETE FROM sitzungen WHERE id = ?', [hash('sha256', $id)]); return true; }
  public function gc(int $max): int|false { return q('DELETE FROM sitzungen WHERE ts < ?', [time() - $this->dauer()])->rowCount(); }
  public function validateId(string $id): bool {
    return q('SELECT 1 FROM sitzungen WHERE id = ? AND ts > ?', [hash('sha256', $id), time() - $this->dauer()])->fetchColumn() !== false;
  }
  public function updateTimestamp(string $id, string $data): bool { q('UPDATE sitzungen SET ts = ? WHERE id = ?', [time(), hash('sha256', $id)]); return true; }
  private function dauer(): int { return (int)cfg('max_stunden', 12) * 3600; }
}

function sitzung_start(): void {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  session_set_save_handler(new SqliteSitzungen(), true);
  ini_set('session.gc_probability', '1');
  ini_set('session.gc_divisor', '100');
  ini_set('session.gc_maxlifetime', (string)((int)cfg('max_stunden', 12) * 3600));
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_name('LVSITZUNG');
  session_set_cookie_params(['lifetime' => 0, 'path' => basis_pfad(), 'secure' => ist_https(), 'httponly' => true, 'samesite' => 'Lax']);
  session_start();
  if (!empty($_SESSION['uid'])) {
    $t = time();
    if ($t - (int)($_SESSION['aktiv'] ?? 0) > (int)cfg('leerlauf_min', 60) * 60 || $t - (int)($_SESSION['seit'] ?? 0) > (int)cfg('max_stunden', 12) * 3600) {
      $uid = (int)$_SESSION['uid'];
      sitzung_leeren();
      proto('zeitablauf', $uid);
      $_SESSION['hinweis'] = 'Die Sitzung ist abgelaufen. Bitte neu anmelden.';
    }
  }
}
function sitzung_leeren(): void {
  $_SESSION = [];
  session_regenerate_id(true);
}
// Angemeldeter Benutzer (Passwort und 2FA erledigt, Konto aktiv) – sonst null
function benutzer(): ?array {
  static $b = false;
  if ($b !== false) return $b;
  $b = null;
  if (empty($_SESSION['uid']) || empty($_SESSION['zwei_faktor'])) return null;
  $u = benutzer_lesen((int)$_SESSION['uid']);
  if (!$u || $u['status'] !== 'aktiv' || !org_nutzbar($u) || (int)$u['sitzung_version'] !== (int)($_SESSION['sv'] ?? 0)) { sitzung_leeren(); return null; }
  $_SESSION['aktiv'] = time();
  return $b = $u;
}
function anmelden_abschliessen(array $u): void {
  session_regenerate_id(true);
  $_SESSION = ['uid' => (int)$u['id'], 'zwei_faktor' => true, 'sv' => (int)$u['sitzung_version'], 'seit' => time(), 'aktiv' => time()];
  q('UPDATE benutzer SET letzte_anmeldung = ?, fehlversuche = 0, gesperrt_bis = 0 WHERE id = ?', [jetzt(), $u['id']]);
  proto('anmeldung', (int)$u['id'], $u['email']);
}

// ─── Formularschutz ───────────────────────────────────────
function csrf(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function csrf_feld(): string { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }
function csrf_ok(?string $t = null): bool {
  $t = $t ?? (string)($_POST['csrf'] ?? '');
  return !empty($_SESSION['csrf']) && is_string($t) && hash_equals($_SESSION['csrf'], $t);
}

// ─── Rechte ───────────────────────────────────────────────
// Telefonnummer: Ziffern, +, Leerzeichen, / ( ) - · 6 bis 30 Zeichen
function telefon_fehler(string $t, bool $pflicht = true): string {
  if ($t === '') return $pflicht ? 'Bitte eine Telefonnummer angeben (erscheint als Tel.-Nr. des Sachbearbeiters in den Modulen).' : '';
  return preg_match('~^\+?[0-9][0-9 /()\-]{5,29}$~', $t) ? '' : 'Bitte eine gültige Telefonnummer angeben (Ziffern, +, Leerzeichen, / ( ) -).';
}
function module_von(array $u): array {
  if ((int)$u['ist_admin']) return array_keys(MODULE);
  $r = [];
  foreach (q('SELECT g.module FROM gruppen g JOIN benutzer_gruppen bg ON bg.gruppe_id = g.id WHERE bg.benutzer_id = ?', [$u['id']]) as $g)
    foreach (explode(',', $g['module']) as $m) if (isset(MODULE[$m])) $r[$m] = true;
  // In einer Organisation nur die Module, die der Supervisor für sie freigegeben hat
  if ($o = org_lesen((int)($u['org_id'] ?? 0))) $r = array_intersect_key($r, array_flip(explode(',', $o['module'])));
  return array_values(array_filter(array_keys(MODULE), fn($k) => isset($r[$k])));
}
// Gruppen, die ein Organisations-Administrator vergeben darf: nur solche mit freigegebenen Modulen
function gruppen_erlaubt(array $a): array {
  $alle = q('SELECT * FROM gruppen ORDER BY name')->fetchAll();
  if (ist_supervisor($a)) return $alle;
  $o = org_lesen((int)($a['org_id'] ?? 0));
  $frei = $o ? explode(',', $o['module']) : [];
  return array_values(array_filter($alle, fn($g) => $g['module'] !== '' && !array_diff(explode(',', $g['module']), $frei)));
}
// Rolle im Bautagebuch aus den Gruppen: 'AG', 'AN', 'AG,AN' (beide – Auswahl im Modul) oder '' (Auswahl im Modul)
function rolle_von(array $u): string {
  $r = [];
  foreach (q('SELECT g.rolle FROM gruppen g JOIN benutzer_gruppen bg ON bg.gruppe_id = g.id WHERE bg.benutzer_id = ?', [$u['id']]) as $g)
    if (in_array($g['rolle'], ['AG', 'AN'], true)) $r[$g['rolle']] = true;
  ksort($r);
  return implode(',', array_keys($r));
}
const ROLLEN = ['' => 'frei wählbar', 'AG' => 'Auftraggeber', 'AN' => 'Auftragnehmer'];
function gruppen_von(int $uid): array {
  return q('SELECT g.* FROM gruppen g JOIN benutzer_gruppen bg ON bg.gruppe_id = g.id WHERE bg.benutzer_id = ? ORDER BY g.name', [$uid])->fetchAll();
}

// ─── Passwort, Tokens, Wiederherstellungscodes ────────────
function pw_hash(string $pw): string {
  return password_hash($pw, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
}
function pw_fehler(string $pw, string $pw2, string $email = '', string $name = ''): ?string {
  if (mb_strlen($pw) < MIN_PASSWORT) return 'Das Passwort braucht mindestens ' . MIN_PASSWORT . ' Zeichen.';
  if ($pw !== $pw2) return 'Die beiden Passwörter stimmen nicht überein.';
  $lokal = (string)strtok($email, '@');
  if ($email !== '' && mb_strlen($lokal) >= 4 && stripos($pw, $lokal) !== false) return 'Das Passwort darf die E-Mail-Adresse nicht enthalten.';
  if (preg_match('/^(.)\1+$/u', $pw)) return 'Das Passwort ist zu einfach.';
  return null;
}
function token_neu(int $uid, string $art, int $minuten): string {
  $roh = bin2hex(random_bytes(32));
  q('UPDATE tokens SET verwendet = 1 WHERE benutzer_id = ? AND art = ?', [$uid, $art]);
  q('INSERT INTO tokens (hash, benutzer_id, art, ablauf) VALUES (?, ?, ?, ?)', [hash('sha256', $roh), $uid, $art, time() + $minuten * 60]);
  return $roh;
}
function token_pruefen(string $roh, string $art): ?array {
  if (!preg_match('/^[0-9a-f]{64}$/', $roh)) return null;
  $t = q('SELECT * FROM tokens WHERE hash = ? AND art = ? AND verwendet = 0 AND ablauf > ?', [hash('sha256', $roh), $art, time()])->fetch();
  return $t ?: null;
}
function token_verbrauchen(string $roh): void { q('UPDATE tokens SET verwendet = 1 WHERE hash = ?', [hash('sha256', $roh)]); }
function wiederherstellung_neu(int $uid): array {
  q('DELETE FROM wiederherstellung WHERE benutzer_id = ?', [$uid]);
  $codes = [];
  for ($i = 0; $i < 10; $i++) {
    $c = strtoupper(bin2hex(random_bytes(5)));
    $c = substr($c, 0, 5) . '-' . substr($c, 5);
    $codes[] = $c;
    q('INSERT INTO wiederherstellung (benutzer_id, hash) VALUES (?, ?)', [$uid, password_hash($c, PASSWORD_DEFAULT)]);
  }
  return $codes;
}
function wiederherstellung_pruefen(int $uid, string $code): bool {
  $code = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $code));
  if (strlen($code) !== 10) return false;
  $code = substr($code, 0, 5) . '-' . substr($code, 5);
  foreach (q('SELECT id, hash FROM wiederherstellung WHERE benutzer_id = ? AND verwendet IS NULL', [$uid]) as $r) {
    if (password_verify($code, $r['hash'])) { q('UPDATE wiederherstellung SET verwendet = ? WHERE id = ?', [jetzt(), $r['id']]); return true; }
  }
  return false;
}
function wiederherstellung_rest(int $uid): int {
  return (int)q('SELECT COUNT(*) FROM wiederherstellung WHERE benutzer_id = ? AND verwendet IS NULL', [$uid])->fetchColumn();
}
function admins(): array { return q("SELECT * FROM benutzer WHERE ist_admin = 1 AND status = 'aktiv'")->fetchAll(); }
function org_admins(int $org): array { return q("SELECT * FROM benutzer WHERE org_id = ? AND org_admin = 1 AND status = 'aktiv'", [$org])->fetchAll(); }

// Sicherheits-Kopfzeilen
function kopfzeilen(bool $strikt = true): void {
  header('X-Frame-Options: DENY');
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: same-origin');
  header('Cache-Control: no-store');
  if (ist_https()) header('Strict-Transport-Security: max-age=31536000');
  if ($strikt) header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
}
