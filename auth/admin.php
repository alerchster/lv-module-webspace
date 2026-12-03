<?php
// LV-Module – Administration: Organisationen (Supervisor), Benutzer einladen und verwalten, Gruppen und Modulrechte, Protokoll
declare(strict_types=1);
if (!defined('LV_AUTH')) { http_response_code(403); exit; }

const STATUS_TEXT = ['unbestaetigt' => 'E-Mail unbestätigt', 'wartet' => 'wartet auf Freischaltung', 'eingeladen' => 'eingeladen', 'aktiv' => 'aktiv', 'gesperrt' => 'gesperrt'];
const EINLADUNG_TAGE = 7;

// Supervisor: alles; Organisations-Administrator: Benutzer und Protokoll der eigenen Organisation
function seite_admin(): void {
  global $post;
  $a = benutzer();
  if (!$a) weiter('index.php?s=anmelden');
  if (!darf_verwalten($a)) { http_response_code(403); seite('Kein Zugriff', '<p>Dieser Bereich ist nur für Administratoren.</p>'); }
  $sup = ist_supervisor($a);
  $tabs = $sup ? ['organisationen' => 'Organisationen', 'benutzer' => 'Benutzer', 'gruppen' => 'Gruppen und Rechte', 'protokoll' => 'Protokoll', 'mailtest' => 'Mailtest', 'impressum' => 'Impressum']
               : ['benutzer' => 'Benutzer', 'protokoll' => 'Protokoll'];
  $tab = (string)($_GET['t'] ?? 'benutzer');
  if (!isset($tabs[$tab])) { http_response_code(403); seite('Kein Zugriff', '<p>Dieser Bereich ist nur für den Supervisor.</p><p><a href="index.php?s=admin">Zur Benutzerverwaltung</a></p>'); }
  $ok = $fehler = '';
  if ($post) {
    try { [$ok, $fehler] = admin_aktion($a); } catch (Throwable $e) { $fehler = 'Fehler: ' . h($e->getMessage()); }
    $a = benutzer_lesen((int)$a['id']);
  }
  $zahl = function (string $k) use ($a, $sup): int {
    if ($k === 'organisationen') return (int)q("SELECT COUNT(*) FROM organisationen o WHERE o.status = 'beantragt' AND EXISTS (SELECT 1 FROM benutzer b WHERE b.org_id = o.id AND b.status = 'wartet')")->fetchColumn();
    if ($k === 'benutzer' && $sup) return (int)q("SELECT COUNT(*) FROM benutzer WHERE status = 'wartet' AND (org_id IS NULL OR org_id NOT IN (SELECT id FROM organisationen WHERE status = 'beantragt'))")->fetchColumn();
    return 0;
  };
  $nav = '<nav class="tabs" aria-label="Administration">' . implode('', array_map(fn($k, $v) => '<a href="index.php?s=admin&amp;t=' . $k . '"' . ($tab === $k ? ' class="aktiv"' : '') . '>' . h($v)
    . (($n = $zahl($k)) ? ' <span class="zahl">' . $n . '</span>' : '') . '</a>', array_keys($tabs), $tabs)) . '</nav>';
  $inhalt = match ($tab) { 'organisationen' => admin_organisationen(), 'gruppen' => admin_gruppen(), 'protokoll' => admin_protokoll($a), 'mailtest' => admin_mailtest($a), 'impressum' => admin_impressum(), default => admin_benutzer($a) };
  $offen = $sup && $tab !== 'impressum' && betreiber_offen() ? '<div class="meldung fehler">⚠ Impressum und Datenschutzerklärung sind noch nicht vollständig: <a href="index.php?s=admin&amp;t=impressum">Betreiberdaten eintragen</a>.</div>' : '';
  $o = org_lesen((int)($a['org_id'] ?? 0));
  $titel = $sup ? 'Administration' : 'Verwaltung ' . ($o ? $o['name'] : '');
  seite('Administration', '<h1 class="seiten-titel">' . h($titel) . '</h1>' . $offen . $nav . $inhalt, ['breit' => true, 'ohne_hintergrund' => true, 'ok' => $ok, 'fehler' => $fehler]);
}

// Module aus dem Formular (nur bekannte)
function module_aus_post(): string { return implode(',', array_values(array_intersect(array_keys(MODULE), (array)($_POST['module'] ?? [])))); }
// Domains aus dem Formular prüfen: gültig, keine Freemail-Domain, nicht bei einer anderen Organisation
function domains_aus_post(int $org): array {
  $ds = array_values(array_unique(array_filter(array_map(fn($d) => strtolower(trim($d, " \t@")), preg_split('/[\s,;]+/', (string)($_POST['domains'] ?? ''))))));
  if (!$ds) return [[], 'Bitte mindestens eine Domain angeben (z. B. firma.at).'];
  foreach ($ds as $d) {
    if (!domain_gueltig($d)) return [[], 'Ungültige Domain: ' . h($d)];
    if (ist_freemail($d)) return [[], h($d) . ' ist ein frei zugänglicher E-Mail-Anbieter und kann keiner Organisation gehören.'];
    $andere = org_von_domain($d);
    if ($andere && (int)$andere['id'] !== $org) return [[], 'Die Domain ' . h($d) . ' gehört schon zur Organisation „' . h($andere['name']) . '“.'];
  }
  return [$ds, ''];
}
function domains_speichern(int $org, array $ds): void {
  q('DELETE FROM org_domains WHERE org_id = ?', [$org]);
  foreach ($ds as $d) q('INSERT INTO org_domains (domain, org_id) VALUES (?, ?)', [$d, $org]);
}
function max_aus_post(): int { return max(0, min(100000, (int)($_POST['max_benutzer'] ?? 0))); }

// Einladung anlegen und versenden (Supervisor: beliebige Organisation; Organisations-Administrator: eigene)
function einladen(array $a, string $email, string $name, int $org, array $gruppen): array {
  $email = trim($email);
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['', 'Bitte eine gültige E-Mail-Adresse angeben.'];
  if (benutzer_id_von($email)) return ['', 'Für ' . h($email) . ' gibt es schon einen Zugang.'];
  $o = org_lesen($org);
  if (!ist_supervisor($a) && (!$o || (int)$o['id'] !== (int)$a['org_id'])) return ['', 'Keine Berechtigung für diese Organisation.'];
  if ($o && $o['status'] !== 'aktiv') return ['', 'Die Organisation ist nicht aktiv.'];
  $dom = domain_von($email);
  $fremd = org_von_domain($dom);
  if ($fremd && (!$o || (int)$fremd['id'] !== (int)$o['id'])) return ['', 'Die Domain ' . h($dom) . ' gehört zur Organisation „' . h($fremd['name']) . '“. Einladen kann nur deren Organisations-Administrator.'];
  if ($o && (int)$o['max_benutzer'] > 0 && org_anzahl((int)$o['id']) >= (int)$o['max_benutzer'])
    return ['', 'Die Höchstzahl von ' . (int)$o['max_benutzer'] . ' Benutzern für „' . h($o['name']) . '“ ist erreicht. Eine höhere Zahl gibt der Supervisor frei.'];
  if ($name === '') $name = ucwords(str_replace(['.', '_', '-'], ' ', strstr($email, '@', true)));
  q("INSERT INTO benutzer (email, name, firma, pw_hash, status, erstellt, freigeschaltet_von, sprache, org_id) VALUES (?, ?, ?, ?, 'eingeladen', ?, ?, ?, ?)",
    [$email, mb_substr($name, 0, 100), $o ? $o['name'] : '', pw_hash(bin2hex(random_bytes(24))), jetzt(), $a['email'], (string)($a['sprache'] ?? 'de'), $o ? (int)$o['id'] : null]);
  $uid = (int)db()->lastInsertId();
  $erlaubt = array_column(gruppen_erlaubt($a), 'id');
  foreach ($gruppen as $g) if (in_array((int)$g, array_map('intval', $erlaubt), true)) q('INSERT OR IGNORE INTO benutzer_gruppen (benutzer_id, gruppe_id) VALUES (?, ?)', [$uid, (int)$g]);
  einladung_senden($a, benutzer_lesen($uid));
  proto('admin_eingeladen', (int)$a['id'], $a['email'], $email . ($o ? ' · ' . $o['name'] : '') . ($fremd ? '' : ($o ? ' (Gast)' : '')));
  return ['Einladung an ' . h($email) . ' gesendet. Der Link gilt ' . EINLADUNG_TAGE . ' Tage.', ''];
}
function einladung_senden(array $a, array $u): void {
  q("DELETE FROM tokens WHERE benutzer_id = ? AND art = 'einladung'", [$u['id']]);
  $t = token_neu((int)$u['id'], 'einladung', EINLADUNG_TAGE * 24 * 60);
  $o = org_lesen((int)($u['org_id'] ?? 0));
  mail_senden($u['email'], 'Einladung zu den LV-Modulen',
    "Hallo,\n\n{$a['name']} lädt Sie zu den LV-Modulen ein" . ($o ? " (Organisation {$o['name']})" : '') . ".\n\nZugang einrichten:\n" . basis_url() . "index.php?s=einladung&t=$t\n\n"
    . "Der Link gilt " . EINLADUNG_TAGE . " Tage. Bei der ersten Anmeldung richten Sie den Microsoft Authenticator am Handy ein. Bitte die App vorher installieren.\n\nWenn Sie diese Einladung nicht erwartet haben, können Sie diese Nachricht ignorieren.", (string)($u['sprache'] ?? 'de'));
}

function admin_aktion(array $a): array {
  $akt = (string)($_POST['aktion'] ?? '');
  $id = (int)($_POST['id'] ?? 0);
  $sup = ist_supervisor($a);
  $nurSup = ['mailtest', 'betreiber', 'gruppe_neu', 'gruppe_speichern', 'gruppe_loeschen', 'org_neu', 'org_speichern', 'org_genehmigen', 'org_ablehnen', 'org_sperren', 'org_entsperren', 'org_loeschen', 'freischalten'];
  if (!$sup && in_array($akt, $nurSup, true)) return ['', 'Diese Aktion ist dem Supervisor vorbehalten.'];
  // ── Mailtest ──
  if ($akt === 'mailtest') {
    $an = trim((string)($_POST['an'] ?? ''));
    if (!filter_var($an, FILTER_VALIDATE_EMAIL)) return ['', 'Bitte eine gültige Empfängeradresse angeben.'];
    $GLOBALS['SMTP_LOG'] = [];
    $start = microtime(true);
    $ok = mail_senden($an, 'Testmail – LV-Module', "Hallo,\n\ndas ist eine Testmail aus dem Admin-Bereich der LV-Module.\nWenn sie angekommen ist, funktioniert der Mailversand.\n\nGesendet am " . date('d.m.Y H:i:s') . ' von ' . $a['name'] . '.', sprache());
    $GLOBALS['MAILTEST'] = ['an' => $an, 'ok' => $ok, 'log' => $GLOBALS['SMTP_LOG'], 'fehler' => $GLOBALS['MAIL_FEHLER'] ?? '', 'dauer' => microtime(true) - $start];
    unset($GLOBALS['SMTP_LOG']);
    proto('admin_mailtest', (int)$a['id'], $a['email'], $an . ($ok ? ' ok' : ' fehlgeschlagen'));
    return $ok ? ['Testmail an ' . h($an) . ' versendet. Bitte Posteingang (und Spam-Ordner) prüfen.', ''] : ['', 'Testmail an ' . h($an) . ' fehlgeschlagen – Ablauf und Hinweis siehe unten.'];
  }
  // ── Betreiberdaten (Impressum, Datenschutz, Nutzungsbedingungen) ──
  if ($akt === 'betreiber') {
    betreiber_speichern((array)($_POST['b'] ?? []));
    proto('admin_impressum', (int)$a['id'], $a['email'], 'Betreiberdaten gespeichert');
    $o = betreiber_offen();
    return $o ? ['Gespeichert.', 'Noch offen: ' . h(implode(', ', $o))] : ['Betreiberdaten gespeichert – Impressum, Datenschutzerklärung und Nutzungsbedingungen sind vollständig.', ''];
  }
  // ── Gruppen ──
  if ($akt === 'gruppe_neu' || $akt === 'gruppe_speichern') {
    $name = trim((string)($_POST['name'] ?? ''));
    $mod = module_aus_post();
    if ($name === '') return ['', 'Bitte einen Gruppennamen angeben.'];
    $dupl = q('SELECT id FROM gruppen WHERE name = ? AND id <> ?', [$name, $id])->fetchColumn();
    if ($dupl) return ['', 'Eine Gruppe mit diesem Namen gibt es schon.'];
    $rolle = (string)($_POST['rolle'] ?? '');
    if (!isset(ROLLEN[$rolle])) $rolle = '';
    if ($akt === 'gruppe_neu') q('INSERT INTO gruppen (name, beschreibung, module, rolle) VALUES (?, ?, ?, ?)', [$name, trim((string)($_POST['beschreibung'] ?? '')), $mod, $rolle]);
    else q('UPDATE gruppen SET name = ?, beschreibung = ?, module = ?, rolle = ? WHERE id = ?', [$name, trim((string)($_POST['beschreibung'] ?? '')), $mod, $rolle, $id]);
    proto('admin_gruppe', (int)$a['id'], $a['email'], "$name: $mod" . ($rolle ? " · $rolle" : ''));
    return ['Gruppe „' . h($name) . '“ gespeichert.', ''];
  }
  if ($akt === 'gruppe_loeschen') {
    $g = q('SELECT * FROM gruppen WHERE id = ?', [$id])->fetch();
    if ($g) { q('DELETE FROM gruppen WHERE id = ?', [$id]); proto('admin_gruppe', (int)$a['id'], $a['email'], 'gelöscht: ' . $g['name']); }
    return ['Gruppe gelöscht.', ''];
  }
  // ── Organisationen (Supervisor) ──
  if ($akt === 'org_neu') {
    $name = trim((string)($_POST['name'] ?? ''));
    if (mb_strlen($name) < 2) return ['', 'Bitte den Namen der Organisation angeben.'];
    [$ds, $f] = domains_aus_post(0);
    if ($f) return ['', $f];
    q("INSERT INTO organisationen (name, status, module, max_benutzer, erstellt, genehmigt, genehmigt_von) VALUES (?, 'aktiv', ?, ?, ?, ?, ?)", [mb_substr($name, 0, 100), module_aus_post(), max_aus_post(), jetzt(), jetzt(), $a['email']]);
    $oid = (int)db()->lastInsertId();
    domains_speichern($oid, $ds);
    proto('admin_org_angelegt', (int)$a['id'], $a['email'], $name . ' · ' . implode(', ', $ds));
    $msg = 'Organisation „' . h($name) . '“ angelegt.';
    $em = trim((string)($_POST['admin_email'] ?? ''));
    if ($em !== '') {
      [$ok2, $f2] = einladen($a, $em, '', $oid, []);
      if ($f2) return [$msg, $f2];
      q('UPDATE benutzer SET org_admin = 1 WHERE email = ?', [$em]);
      $msg .= ' ' . $ok2 . ' (als Organisations-Administrator)';
    }
    return [$msg, ''];
  }
  if (str_starts_with($akt, 'org_')) {
    $o = org_lesen($id);
    if (!$o) return ['', 'Organisation nicht gefunden.'];
    $olog = fn(string $was, string $d = '') => proto('admin_org_' . $was, (int)$a['id'], $a['email'], $o['name'] . ($d !== '' ? ' · ' . $d : ''));
    $antrag = q("SELECT * FROM benutzer WHERE org_id = ? AND org_admin = 1 ORDER BY id", [$id])->fetchAll();
    switch ($akt) {
      case 'org_speichern':
      case 'org_genehmigen':
        $name = trim((string)($_POST['name'] ?? ''));
        if (mb_strlen($name) < 2) return ['', 'Bitte den Namen der Organisation angeben.'];
        [$ds, $f] = domains_aus_post($id);
        if ($f) return ['', $f];
        $max = max_aus_post();
        if ($max > 0 && $max < org_anzahl($id)) return ['', 'Die Organisation hat schon ' . org_anzahl($id) . ' Benutzer – die Höchstzahl kann nicht kleiner sein.'];
        q('UPDATE organisationen SET name = ?, module = ?, max_benutzer = ? WHERE id = ?', [mb_substr($name, 0, 100), module_aus_post(), $max, $id]);
        domains_speichern($id, $ds);
        if ($akt === 'org_speichern') { $olog('gespeichert', module_aus_post() . ' · max ' . $max); return ['Organisation „' . h($name) . '“ gespeichert.', '']; }
        if ($o['status'] !== 'beantragt') return ['', 'Die Organisation ist schon genehmigt.'];
        q("UPDATE organisationen SET status = 'aktiv', genehmigt = ?, genehmigt_von = ? WHERE id = ?", [jetzt(), $a['email'], $id]);
        foreach ($antrag as $u) {
          if (!in_array($u['status'], ['wartet', 'unbestaetigt'], true)) continue;
          q("UPDATE benutzer SET status = 'aktiv', freigeschaltet = ?, freigeschaltet_von = ?, bestaetigt = COALESCE(bestaetigt, ?) WHERE id = ?", [jetzt(), $a['email'], jetzt(), $u['id']]);
          mail_senden($u['email'], 'Organisation freigegeben – LV-Module', "Hallo {$u['name']},\n\ndie Organisation {$name} ist für die LV-Module freigegeben. Sie sind ihr Organisations-Administrator."
            . "\nFreigegebene Module: " . implode(', ', array_map(fn($k) => MODULE[$k]['name'], array_filter(explode(',', module_aus_post()))))
            . ($max ? "\nHöchstzahl der Benutzer: $max" : '')
            . "\n\nAnmelden: " . basis_url() . "index.php\n\nBei der ersten Anmeldung richten Sie den Microsoft Authenticator am Handy ein. Bitte die App vorher installieren.\nUnter „Admin“ laden Sie danach die Anwender Ihrer Firma ein und ordnen ihnen Gruppen zu – auch sich selbst.", (string)($u['sprache'] ?? 'de'));
        }
        $olog('genehmigt', module_aus_post() . ' · max ' . $max);
        return ['Organisation „' . h($name) . '“ ist genehmigt; der Antragsteller wurde per E-Mail verständigt.', ''];
      case 'org_ablehnen':
        if ($o['status'] !== 'beantragt') return ['', 'Nur beantragte Organisationen können abgelehnt werden.'];
        foreach (q('SELECT * FROM benutzer WHERE org_id = ?', [$id])->fetchAll() as $u)
          mail_senden($u['email'], 'Antrag abgelehnt – LV-Module', "Hallo {$u['name']},\n\nder Antrag auf die Organisation {$o['name']} für die LV-Module wurde abgelehnt. Ihre Daten wurden gelöscht.\n\nBei Fragen wenden Sie sich bitte an den Betreiber.", (string)($u['sprache'] ?? 'de'));
        q('DELETE FROM benutzer WHERE org_id = ?', [$id]);
        q('DELETE FROM organisationen WHERE id = ?', [$id]);
        $olog('abgelehnt');
        return ['Antrag für „' . h($o['name']) . '“ abgelehnt und gelöscht.', ''];
      case 'org_sperren':
        q("UPDATE organisationen SET status = 'gesperrt' WHERE id = ?", [$id]);
        q('UPDATE benutzer SET sitzung_version = sitzung_version + 1 WHERE org_id = ?', [$id]);
        $olog('gesperrt');
        return ['Organisation „' . h($o['name']) . '“ ist gesperrt; ihre Benutzer wurden abgemeldet.', ''];
      case 'org_entsperren':
        q("UPDATE organisationen SET status = 'aktiv' WHERE id = ?", [$id]);
        $olog('entsperrt');
        return ['Organisation „' . h($o['name']) . '“ ist wieder aktiv.', ''];
      case 'org_loeschen':
        $n = org_anzahl($id);
        q('DELETE FROM benutzer WHERE org_id = ?', [$id]);
        q('DELETE FROM organisationen WHERE id = ?', [$id]);
        $olog('geloescht', $n . ' Benutzer');
        return ['Organisation „' . h($o['name']) . '“ und ' . $n . ' Benutzer gelöscht.', ''];
    }
    return ['', 'Unbekannte Aktion.'];
  }
  // ── Einladen ──
  if ($akt === 'einladen') {
    $org = $sup ? (int)($_POST['org_id'] ?? 0) : (int)$a['org_id'];
    [$ok, $f] = einladen($a, (string)($_POST['email'] ?? ''), trim((string)($_POST['name'] ?? '')), $org, (array)($_POST['gruppen'] ?? []));
    if ($ok && !empty($_POST['org_admin']) && $org) q('UPDATE benutzer SET org_admin = 1 WHERE email = ?', [trim((string)$_POST['email'])]);
    return [$ok, $f];
  }
  // ── Benutzer ──
  $u = benutzer_lesen($id);
  if (!$u || (!$sup && ((int)$u['org_id'] !== (int)$a['org_id'] || ist_supervisor($u)))) return ['', 'Benutzer nicht gefunden.'];
  $selbst = (int)$u['id'] === (int)$a['id'];
  $andereAdmins = (int)q("SELECT COUNT(*) FROM benutzer WHERE ist_admin = 1 AND status = 'aktiv' AND id <> ?", [$u['id']])->fetchColumn();
  $gruppenSpeichern = function () use ($u, $a): void {
    $erlaubt = array_map('intval', array_column(gruppen_erlaubt($a), 'id'));
    // Gruppen, die der Organisations-Administrator nicht vergeben darf, bleiben unverändert
    $bleiben = array_filter(array_map('intval', array_column(gruppen_von((int)$u['id']), 'id')), fn($g) => !in_array($g, $erlaubt, true));
    q('DELETE FROM benutzer_gruppen WHERE benutzer_id = ?', [$u['id']]);
    foreach (array_unique(array_merge($bleiben, array_filter(array_map('intval', (array)($_POST['gruppen'] ?? [])), fn($g) => in_array($g, $erlaubt, true)))) as $g)
      q('INSERT OR IGNORE INTO benutzer_gruppen (benutzer_id, gruppe_id) SELECT ?, id FROM gruppen WHERE id = ?', [$u['id'], $g]);
  };
  $orgAdminSetzen = function () use ($u, $selbst): ?string {
    if (!(int)$u['org_id']) return null;
    $neu = !empty($_POST['org_admin']) ? 1 : 0;
    if ($selbst && !$neu && (int)$u['org_admin']) return 'Du kannst dir die Verwaltung der Organisation nicht selbst entziehen.';
    q('UPDATE benutzer SET org_admin = ? WHERE id = ?', [$neu, $u['id']]);
    return null;
  };
  $log = fn(string $was) => proto('admin_' . $was, (int)$a['id'], $a['email'], $u['email']);
  switch ($akt) {
    case 'speichern':
      if ($sup) {
        $admin = !empty($_POST['ist_admin']) ? 1 : 0;
        if ($selbst && !$admin) return ['', 'Du kannst dir die Supervisor-Rechte nicht selbst entziehen.'];
        q('UPDATE benutzer SET ist_admin = ? WHERE id = ?', [$admin, $u['id']]);
      }
      if ($e = $orgAdminSetzen()) return ['', $e];
      $gruppenSpeichern();
      $log('rechte');
      return ['Rechte von ' . h($u['name']) . ' gespeichert.', ''];
    case 'freischalten':
      if ($u['status'] === 'gesperrt' || $u['status'] === 'aktiv') return ['', 'Der Benutzer ist nicht in Warteposition.'];
      $gruppenSpeichern();
      if (!empty($_POST['ist_admin'])) q('UPDATE benutzer SET ist_admin = 1 WHERE id = ?', [$u['id']]);
      q("UPDATE benutzer SET status = 'aktiv', freigeschaltet = ?, freigeschaltet_von = ?, bestaetigt = COALESCE(bestaetigt, ?) WHERE id = ?", [jetzt(), $a['email'], jetzt(), $u['id']]);
      $log('freigeschaltet');
      $mods = array_map(fn($k) => MODULE[$k]['name'], module_von(benutzer_lesen($id)));
      mail_senden($u['email'], 'Zugang freigeschaltet – LV-Module', "Hallo {$u['name']},\n\nIhr Zugang zu den LV-Modulen ist freigeschaltet."
        . ($mods ? "\nFreigegebene Module: " . implode(', ', $mods) : '') . "\n\nAnmelden: " . basis_url() . "index.php\n\nBei der ersten Anmeldung richten Sie den Microsoft Authenticator am Handy ein. Bitte die App vorher installieren.", (string)($u['sprache'] ?? 'de'));
      return [h($u['name']) . ' ist freigeschaltet und wurde per E-Mail verständigt.', ''];
    case 'einladung_neu':
      if ($u['status'] !== 'eingeladen') return ['', 'Der Benutzer hat die Einladung schon angenommen.'];
      einladung_senden($a, $u);
      $log('einladung_neu');
      return ['Einladung an ' . h($u['email']) . ' erneut gesendet.', ''];
    case 'sperren':
      if ($selbst) return ['', 'Du kannst dich nicht selbst sperren.'];
      if ((int)$u['ist_admin'] && !$andereAdmins) return ['', 'Der letzte Supervisor kann nicht gesperrt werden.'];
      q("UPDATE benutzer SET status = 'gesperrt', sitzung_version = sitzung_version + 1 WHERE id = ?", [$u['id']]);
      $log('gesperrt');
      return [h($u['name']) . ' ist gesperrt und wurde abgemeldet.', ''];
    case 'entsperren':
      q("UPDATE benutzer SET status = 'aktiv', fehlversuche = 0, gesperrt_bis = 0 WHERE id = ?", [$u['id']]);
      $log('entsperrt');
      return [h($u['name']) . ' ist wieder aktiv.', ''];
    case '2fa_zuruecksetzen':
      q('UPDATE benutzer SET totp_aktiv = 0, totp_geheimnis = NULL, totp_schritt = 0, sitzung_version = sitzung_version + 1 WHERE id = ?', [$u['id']]);
      q('DELETE FROM wiederherstellung WHERE benutzer_id = ?', [$u['id']]);
      $log('2fa_zurueckgesetzt');
      mail_senden($u['email'], 'Zwei-Faktor-Anmeldung zurückgesetzt – LV-Module', "Hallo {$u['name']},\n\ndie Anmeldung mit dem Microsoft Authenticator wurde vom Administrator zurückgesetzt. Bei der nächsten Anmeldung richten Sie die App neu ein:\n" . basis_url() . "index.php\n\nWaren Sie das nicht? Bitte sofort den Administrator verständigen.", (string)($u['sprache'] ?? 'de'));
      if ($selbst) { sitzung_leeren(); $_SESSION['hinweis'] = 'Deine Zwei-Faktor-Anmeldung wurde zurückgesetzt. Bitte neu anmelden.'; weiter('index.php?s=anmelden'); }
      return ['Zwei-Faktor-Anmeldung von ' . h($u['name']) . ' zurückgesetzt. Bei der nächsten Anmeldung wird der Authenticator neu eingerichtet.', ''];
    case 'loeschen':
      if ($selbst) return ['', 'Du kannst dich nicht selbst löschen.'];
      if ((int)$u['ist_admin'] && !$andereAdmins) return ['', 'Der letzte Supervisor kann nicht gelöscht werden.'];
      q('DELETE FROM benutzer WHERE id = ?', [$u['id']]);
      $log('geloescht');
      return [h($u['name']) . ' wurde gelöscht.', ''];
  }
  return ['', 'Unbekannte Aktion.'];
}

function modul_chips(string $hat, string $feld = 'module'): string {
  $h = explode(',', $hat);
  return implode('', array_map(fn($k, $m) => '<label class="chip"><input type="checkbox" name="' . $feld . '[]" value="' . h($k) . '"' . (in_array($k, $h, true) ? ' checked' : '') . '> ' . h($m['name']) . '</label>', array_keys(MODULE), MODULE));
}

function admin_organisationen(): string {
  $html = '<p class="klein">Jede Organisation umfasst eine oder mehrere E-Mail-Domains. Ihre Organisations-Administratoren laden die Anwender ein und vergeben Gruppen – nur für die hier freigegebenen Module und bis zur Höchstzahl der Benutzer (0 = unbegrenzt). Neue Anträge stehen oben.</p><div class="benutzerliste">';
  $liste = q("SELECT o.*, (SELECT COUNT(*) FROM benutzer b WHERE b.org_id = o.id) AS n FROM organisationen o ORDER BY CASE o.status WHEN 'beantragt' THEN 0 WHEN 'aktiv' THEN 1 ELSE 2 END, o.name COLLATE NOCASE")->fetchAll();
  foreach ($liste as $o) {
    $adm = q('SELECT * FROM benutzer WHERE org_id = ? AND org_admin = 1 ORDER BY id', [$o['id']])->fetchAll();
    $wartet = $o['status'] === 'beantragt';
    $knoepfe = [];
    if ($wartet) {
      $knoepfe[] = knopf('Genehmigen', 'primaer klein', 'aktion', 'org_genehmigen');
      $knoepfe[] = '<button type="submit" class="knopf klein gefahr" name="aktion" value="org_ablehnen" data-bestaetigen="Antrag für „' . h($o['name']) . '“ ablehnen? Organisation und Antragsteller werden gelöscht.">Ablehnen</button>';
    } else {
      $knoepfe[] = knopf('Speichern', 'klein', 'aktion', 'org_speichern');
      $knoepfe[] = $o['status'] === 'gesperrt' ? knopf('Entsperren', 'klein', 'aktion', 'org_entsperren')
        : '<button type="submit" class="knopf klein" name="aktion" value="org_sperren" data-bestaetigen="Organisation „' . h($o['name']) . '“ sperren? Alle ihre Benutzer werden abgemeldet.">Sperren</button>';
      $knoepfe[] = '<button type="submit" class="knopf klein gefahr" name="aktion" value="org_loeschen" data-bestaetigen="Organisation „' . h($o['name']) . '“ mit allen ' . (int)$o['n'] . ' Benutzern endgültig löschen?">Löschen</button>';
    }
    $info = [($wartet ? 'beantragt ' : 'angelegt ') . h(substr((string)$o['erstellt'], 0, 10))];
    if ($o['genehmigt']) $info[] = 'genehmigt ' . h(substr((string)$o['genehmigt'], 0, 10)) . ' von ' . h((string)$o['genehmigt_von']);
    $info[] = (int)$o['n'] . ' Benutzer' . ((int)$o['max_benutzer'] ? ' von höchstens ' . (int)$o['max_benutzer'] : '');
    $html .= '<form method="post" action="index.php?s=admin&amp;t=organisationen" class="bz bz-' . ($wartet ? 'wartet' : h($o['status'])) . '">' . csrf_feld() . '<input type="hidden" name="id" value="' . (int)$o['id'] . '">'
      . '<div class="bz-kopf"><div><b>' . h($o['name']) . '</b><div class="klein">' . h(implode(', ', org_domains((int)$o['id']))) . '</div></div>'
      . '<span class="status s-' . ($wartet ? 'wartet' : h($o['status'])) . '">' . h(ORG_STATUS[$o['status']] ?? $o['status']) . '</span></div>'
      . '<div class="gz"><input name="name" value="' . h($o['name']) . '" required aria-label="Name der Organisation" class="gz-name"><input name="domains" value="' . h(implode(', ', org_domains((int)$o['id']))) . '" required aria-label="Domains (kommagetrennt)" placeholder="firma.at, firma.com"></div>'
      . '<div class="bz-gruppen">' . modul_chips((string)$o['module']) . '<label class="chip rolle">Höchstzahl Benutzer <input type="number" name="max_benutzer" min="0" max="100000" value="' . (int)$o['max_benutzer'] . '" aria-label="Höchstzahl Benutzer" style="width:5.5em"></label></div>'
      . '<div class="bz-fuss"><span class="klein">' . implode(' · ', array_map(fn($x) => '<span>' . $x . '</span>', $info))
      . ($adm ? '<br>Organisations-Administrator: ' . implode(', ', array_map(fn($u) => '<b>' . h($u['name']) . '</b> <span data-i18n="nein">' . h($u['email']) . (($u['telefon'] ?? '') !== '' ? ' · ☎ ' . h($u['telefon']) : '') . '</span>' . ($u['status'] !== 'aktiv' ? ' (<span>' . h(STATUS_TEXT[$u['status']] ?? $u['status']) . '</span>)' : ''), $adm)) : '')
      . '</span><span class="knopfzeile">' . implode('', $knoepfe) . '</span></div></form>';
  }
  if (!$liste) $html .= '<p class="klein">Noch keine Organisationen.</p>';
  $html .= '</div><h2>Organisation anlegen</h2><form method="post" action="index.php?s=admin&amp;t=organisationen" class="bz neu">' . csrf_feld()
    . '<div class="gz"><input name="name" placeholder="Name der Organisation" required aria-label="Name der neuen Organisation" class="gz-name"><input name="domains" placeholder="Domains, z. B. firma.at" required aria-label="Domains der neuen Organisation"></div>'
    . '<div class="bz-gruppen">' . modul_chips(implode(',', array_keys(MODULE))) . '<label class="chip rolle">Höchstzahl Benutzer <input type="number" name="max_benutzer" min="0" max="100000" value="' . (int)cfg('org_max_benutzer', 10) . '" aria-label="Höchstzahl Benutzer der neuen Organisation" style="width:5.5em"></label></div>'
    . '<div class="gz" style="grid-template-columns:1fr"><input name="admin_email" type="email" placeholder="E-Mail des Organisations-Administrators (Einladung, optional)" aria-label="E-Mail des Organisations-Administrators"></div>'
    . '<div class="bz-fuss"><span></span><span class="knopfzeile">' . knopf('＋ Organisation anlegen', 'primaer klein', 'aktion', 'org_neu') . '</span></div></form>';
  return $html;
}

function admin_benutzer(array $a): string {
  $sup = ist_supervisor($a);
  $gruppen = gruppen_erlaubt($a);
  $eigeneOrg = org_lesen((int)($a['org_id'] ?? 0));
  $reihe = "CASE status WHEN 'wartet' THEN 0 WHEN 'unbestaetigt' THEN 1 WHEN 'eingeladen' THEN 2 WHEN 'aktiv' THEN 3 ELSE 4 END, name COLLATE NOCASE";
  $liste = $sup ? q("SELECT * FROM benutzer WHERE org_id IS NULL OR org_id NOT IN (SELECT id FROM organisationen WHERE status = 'beantragt') ORDER BY $reihe")->fetchAll()
                : q("SELECT * FROM benutzer WHERE org_id = ? AND ist_admin = 0 ORDER BY $reihe", [(int)$a['org_id']])->fetchAll();
  $orgs = $sup ? q("SELECT * FROM organisationen WHERE status = 'aktiv' ORDER BY name COLLATE NOCASE")->fetchAll() : [];
  $orgName = []; foreach (q('SELECT id, name FROM organisationen')->fetchAll() as $o) $orgName[(int)$o['id']] = $o['name'];
  $gChips = fn(array $hat) => implode('', array_map(fn($g) => '<label class="chip"><input type="checkbox" name="gruppen[]" value="' . (int)$g['id'] . '"' . (in_array($g['id'], $hat) ? ' checked' : '') . '> <span data-i18n="nein">' . h($g['name']) . '</span></label>', $gruppen));
  // Einladen
  $belegt = $eigeneOrg ? org_anzahl((int)$eigeneOrg['id']) : 0;
  $voll = $eigeneOrg && (int)$eigeneOrg['max_benutzer'] > 0 && $belegt >= (int)$eigeneOrg['max_benutzer'];
  $html = '<h2>Anwender einladen</h2>'
    . ($eigeneOrg ? '<p class="klein">Organisation <b>' . h($eigeneOrg['name']) . '</b> (<span data-i18n="nein">' . h(implode(', ', org_domains((int)$eigeneOrg['id']))) . '</span>) · <span>' . $belegt . ' Benutzer' . ((int)$eigeneOrg['max_benutzer'] ? ' von höchstens ' . (int)$eigeneOrg['max_benutzer'] : '') . '</span>'
      . ' · <span>freigegebene Module:</span> ' . h(implode(', ', array_map(fn($k) => MODULE[$k]['name'], array_filter(explode(',', (string)$eigeneOrg['module']), fn($k) => isset(MODULE[$k]))))) . '</p>' : '')
    . '<p class="klein">Der Anwender bekommt eine E-Mail mit einem Link (' . EINLADUNG_TAGE . ' Tage gültig), legt Passwort und Telefonnummer fest und richtet bei der ersten Anmeldung den Microsoft Authenticator ein. Adressen anderer Domains werden als Gast eingeladen.</p>'
    . '<form method="post" action="index.php?s=admin&amp;t=benutzer" class="bz neu">' . csrf_feld() . '<input type="hidden" name="aktion" value="einladen">'
    . '<div class="gz"><input name="email" type="email" required placeholder="E-Mail-Adresse" aria-label="E-Mail-Adresse des Anwenders" class="gz-name"><input name="name" placeholder="Name (optional)" aria-label="Name des Anwenders"></div>'
    . ($sup ? '<div class="gz"><select name="org_id" aria-label="Organisation"><option value="0">ohne Organisation</option>' . implode('', array_map(fn($o) => '<option value="' . (int)$o['id'] . '">' . h($o['name']) . '</option>', $orgs)) . '</select></div>' : '')
    . '<div class="bz-gruppen">' . $gChips([]) . '<label class="chip admin"><input type="checkbox" name="org_admin" value="1"> Organisations-Administrator</label></div>'
    . '<div class="bz-fuss"><span class="klein">' . ($voll ? '<span class="rot">Die Höchstzahl ist erreicht – eine höhere Zahl gibt der Supervisor frei.</span>' : '') . '</span><span class="knopfzeile">' . knopf('✉ Einladung senden', 'primaer klein') . '</span></div></form>';
  $html .= '<h2>Benutzer</h2><p class="klein">' . ($sup ? 'Neue Anträge ohne Organisation stehen oben. Die Gruppen bestimmen, welche Module ein Benutzer öffnen darf – in einer Organisation nur ihre freigegebenen Module. Supervisoren dürfen alle Module öffnen.'
    : 'Die Gruppen bestimmen, welche Module ein Benutzer öffnen darf (nur die für die Organisation freigegebenen). Eigene Gruppen legt nur der Supervisor an.') . '</p><div class="benutzerliste">';
  foreach ($liste as $u) {
    $hat = array_column(gruppen_von((int)$u['id']), 'id');
    $selbst = (int)$u['id'] === (int)$a['id'];
    $mods = array_map(fn($k) => MODULE[$k]['name'], module_von($u));
    $info = [];
    $info[] = ($u['status'] === 'eingeladen' ? 'eingeladen ' : 'angelegt ') . h(substr((string)$u['erstellt'], 0, 10)) . ($u['status'] === 'eingeladen' && $u['freigeschaltet_von'] ? ' von ' . h($u['freigeschaltet_von']) : '');
    if ($u['letzte_anmeldung']) $info[] = 'zuletzt angemeldet ' . h(str_replace('T', ' ', substr((string)$u['letzte_anmeldung'], 0, 16))) . ' UTC';
    if ($u['status'] !== 'eingeladen') $info[] = (int)$u['totp_aktiv'] ? 'Authenticator eingerichtet' : 'Authenticator noch nicht eingerichtet';
    if ((int)$u['gesperrt_bis'] > time()) $info[] = '<span class="rot">nach Fehlversuchen gesperrt bis ' . date('H:i', (int)$u['gesperrt_bis']) . '</span>';
    $knoepfe = [];
    if ($sup && in_array($u['status'], ['wartet', 'unbestaetigt'], true)) $knoepfe[] = knopf('Freischalten', 'primaer klein', 'aktion', 'freischalten');
    else $knoepfe[] = knopf('Rechte speichern', 'klein', 'aktion', 'speichern');
    if ($u['status'] === 'eingeladen') $knoepfe[] = knopf('Einladung erneut senden', 'klein', 'aktion', 'einladung_neu');
    if ($u['status'] === 'gesperrt') $knoepfe[] = knopf('Entsperren', 'klein', 'aktion', 'entsperren');
    elseif (!$selbst && $u['status'] === 'aktiv') $knoepfe[] = '<button type="submit" class="knopf klein" name="aktion" value="sperren" data-bestaetigen="' . h($u['name']) . ' sperren? Der Benutzer wird sofort abgemeldet.">Sperren</button>';
    if ((int)$u['totp_aktiv']) $knoepfe[] = '<button type="submit" class="knopf klein" name="aktion" value="2fa_zuruecksetzen" data-bestaetigen="Zwei-Faktor-Anmeldung von ' . h($u['name']) . ' zurücksetzen? Er richtet den Authenticator bei der nächsten Anmeldung neu ein.">2FA zurücksetzen</button>';
    if (!$selbst) $knoepfe[] = '<button type="submit" class="knopf klein gefahr" name="aktion" value="loeschen" data-bestaetigen="' . h($u['name']) . ' endgültig löschen?">Löschen</button>';
    $rollen = '';
    if ($sup) $rollen .= '<label class="chip admin"><input type="checkbox" name="ist_admin" value="1"' . ((int)$u['ist_admin'] ? ' checked' : '') . ($selbst ? ' disabled' : '') . '> Supervisor</label>' . ($selbst ? '<input type="hidden" name="ist_admin" value="1">' : '');
    if ((int)$u['org_id']) $rollen .= '<label class="chip admin"><input type="checkbox" name="org_admin" value="1"' . ((int)$u['org_admin'] ? ' checked' : '') . ($selbst && (int)$u['org_admin'] ? ' disabled' : '') . '> Organisations-Administrator</label>' . ($selbst && (int)$u['org_admin'] ? '<input type="hidden" name="org_admin" value="1">' : '');
    $orgTxt = (int)$u['org_id'] && $sup ? ' · <span data-i18n="nein">' . h($orgName[(int)$u['org_id']] ?? '') . '</span>' : '';
    $html .= '<form method="post" action="index.php?s=admin&amp;t=benutzer" class="bz bz-' . h($u['status']) . '">' . csrf_feld() . '<input type="hidden" name="id" value="' . (int)$u['id'] . '">'
      . '<div class="bz-kopf"><div><b>' . h($u['name']) . '</b>' . ($selbst ? ' <span class="klein">(du)</span>' : '') . '<div class="klein">' . h($u['email']) . ($u['firma'] ? ' · ' . h($u['firma']) : '') . $orgTxt . (($u['telefon'] ?? '') !== '' ? ' · ☎ ' . h($u['telefon']) : '') . '</div></div>'
      . '<span class="status s-' . h($u['status']) . '">' . h(STATUS_TEXT[$u['status']] ?? $u['status']) . '</span></div>'
      . '<div class="bz-gruppen">' . $gChips($hat) . $rollen . '</div>'
      . '<div class="bz-fuss"><span class="klein">' . implode(' · ', array_map(fn($x) => '<span>' . $x . '</span>', $info)) . '<br>Module: <b>' . h($mods ? implode(', ', $mods) : 'keine') . '</b></span><span class="knopfzeile">' . implode('', $knoepfe) . '</span></div>'
      . '</form>';
  }
  return $html . '</div>';
}

function admin_gruppen(): string {
  $modCheck = function (string $hat): string {
    $h = explode(',', $hat);
    return implode('', array_map(fn($k, $m) => '<label class="chip"><input type="checkbox" name="module[]" value="' . h($k) . '"' . (in_array($k, $h, true) ? ' checked' : '') . '> ' . h($m['name']) . '</label>', array_keys(MODULE), MODULE));
  };
  $rolleSel = fn(string $hat): string => '<label class="chip rolle">Rolle im Bautagebuch <select name="rolle" aria-label="Rolle im Bautagebuch">' . implode('', array_map(fn($k, $v) => '<option value="' . h($k) . '"' . ($k === $hat ? ' selected' : '') . '>' . h($v) . '</option>', array_keys(ROLLEN), ROLLEN)) . '</select></label>';
  $html = '<p class="klein">Eine Gruppe legt fest, welche Module ihre Mitglieder öffnen dürfen. Ein Benutzer kann in mehreren Gruppen sein; er darf dann alle Module dieser Gruppen öffnen. Die <b>Rolle im Bautagebuch</b> bestimmt, ob die Mitglieder in LV-digBtb das Bautagebuch des Auftraggebers oder des Auftragnehmers führen (getrennte Bücher); „frei wählbar“ = Auswahl im Modul.</p>';
  foreach (q('SELECT g.*, (SELECT COUNT(*) FROM benutzer_gruppen bg WHERE bg.gruppe_id = g.id) AS n FROM gruppen g ORDER BY name')->fetchAll() as $g) {
    $html .= '<form method="post" action="index.php?s=admin&amp;t=gruppen" class="bz">' . csrf_feld() . '<input type="hidden" name="id" value="' . (int)$g['id'] . '">'
      . '<div class="gz"><input name="name" value="' . h($g['name']) . '" required aria-label="Gruppenname" class="gz-name"><input name="beschreibung" value="' . h($g['beschreibung']) . '" placeholder="Beschreibung" aria-label="Beschreibung"></div>'
      . '<div class="bz-gruppen">' . $modCheck($g['module']) . $rolleSel((string)($g['rolle'] ?? '')) . '</div>'
      . '<div class="bz-fuss"><span class="klein">' . (int)$g['n'] . ' Mitglied' . ((int)$g['n'] === 1 ? '' : 'er') . '</span><span class="knopfzeile">' . knopf('Speichern', 'klein', 'aktion', 'gruppe_speichern')
      . '<button type="submit" class="knopf klein gefahr" name="aktion" value="gruppe_loeschen" data-bestaetigen="Gruppe „' . h($g['name']) . '“ löschen? Die Mitglieder verlieren die Rechte dieser Gruppe.">Löschen</button></span></div></form>';
  }
  $html .= '<form method="post" action="index.php?s=admin&amp;t=gruppen" class="bz neu">' . csrf_feld() . '<div class="gz"><input name="name" placeholder="Neue Gruppe" required aria-label="Name der neuen Gruppe" class="gz-name"><input name="beschreibung" placeholder="Beschreibung" aria-label="Beschreibung"></div>'
    . '<div class="bz-gruppen">' . $modCheck('') . $rolleSel('') . '</div><div class="bz-fuss"><span></span><span class="knopfzeile">' . knopf('＋ Gruppe anlegen', 'primaer klein', 'aktion', 'gruppe_neu') . '</span></div></form>';
  return $html;
}

function admin_protokoll(array $a): string {
  $rows = ist_supervisor($a) ? q('SELECT p.*, b.name FROM protokoll p LEFT JOIN benutzer b ON b.id = p.benutzer_id ORDER BY p.id DESC LIMIT 300')->fetchAll()
    : q('SELECT p.*, b.name FROM protokoll p JOIN benutzer b ON b.id = p.benutzer_id WHERE b.org_id = ? ORDER BY p.id DESC LIMIT 300', [(int)$a['org_id']])->fetchAll();
  return '<p class="klein">Die letzten 300 Ereignisse (Zeit in UTC).</p><div class="tab-wrap"><table class="protokoll"><thead><tr><th>Zeit</th><th>Ereignis</th><th>Benutzer</th><th>IP</th><th>Details</th></tr></thead><tbody>'
    . implode('', array_map(fn($r) => '<tr class="' . (preg_match('/fehler|sperre/', $r['ereignis']) ? 'rot' : '') . '"><td>' . h(str_replace(['T', 'Z'], [' ', ''], $r['zeit'])) . '</td><td>' . h($r['ereignis']) . '</td><td>' . h($r['name'] ?: $r['email']) . '</td><td>' . h($r['ip']) . '</td><td>' . h($r['details']) . '</td></tr>', $rows))
    . '</tbody></table></div>';
}

// Erklärung zu typischen Fehlern des Mailversands
function mail_hinweis(string $f): string {
  $h = [
    ['/AUTH Passwort:\s*5\d\d|535|authentication failed|Authentication/i', 'Der Server lehnt Benutzername oder Passwort ab. In config.php <b>smtp_benutzer</b> und <b>smtp_passwort</b> prüfen. Bei easyname ist der Benutzername oft eine Postfach-Kennung aus dem Kundenmenü und nicht die E-Mail-Adresse.'],
    ['/AUTH LOGIN:|504|5\.5\.4/i', 'Der Server bietet die Anmeldeart „AUTH LOGIN“ an dieser Stelle nicht an. Meist fehlt die Verschlüsselung: <b>smtp_sicherheit</b> auf <b>ssl</b> (Port 465) oder <b>starttls</b> (Port 587) stellen.'],
    ['/certificate|SSL operation failed|ssl3_get|verify failed|peer/i', 'Das Zertifikat des Mailservers passt nicht zum eingetragenen Namen. <b>smtp_host</b> genau so eintragen, wie er im easyname-Kundenmenü beim Postfach steht (z. B. bei CloudPit <b>smtp.wh20.easyname.systems</b>).'],
    ['/nicht auflösbar|getaddrinfo|php_network_getaddresses|Name or service/i', 'Der Servername ist unbekannt. Schreibweise von <b>smtp_host</b> prüfen.'],
    ['/Verbindung zu .* fehlgeschlagen|timed out|Zeitüberschreitung|Connection refused/i', 'Der Mailserver ist von diesem Webspace aus nicht erreichbar. <b>smtp_host</b> und <b>smtp_port</b> prüfen (465 mit ssl, 587 mit starttls). Bleibt es dabei, sperrt der Webspace ausgehende Verbindungen: dann <b>smtp_host</b> leer lassen (Versand über mail()) oder beim easyname-Support nachfragen.'],
    ['/MAIL:|553|sender|Absender|not owned|not allowed/i', 'Der Absender wird abgelehnt. <b>mail_von</b> muss genau die Adresse des Postfachs sein, mit dem sich die Seite anmeldet.'],
    ['/RCPT:/i', 'Der Empfänger wird abgelehnt. Adresse prüfen. Manche Server nehmen ohne Anmeldung nur Mails an eigene Adressen an; dann fehlt die Anmeldung (smtp_benutzer).'],
    ['/mail\(\)/i', 'Die PHP-Funktion mail() ist am Webspace nicht verfügbar oder gesperrt. SMTP verwenden (smtp_host, smtp_benutzer, smtp_passwort eintragen).'],
  ];
  foreach ($h as [$re, $t]) if (preg_match($re, $f)) return $t;
  return 'Die Meldung des Servers oben gibt den Grund an. Hilft das nicht weiter, die Mitschrift an den easyname-Support schicken.';
}

function admin_mailtest(array $a): string {
  $pw = (string)cfg('smtp_passwort', '');
  $zeilen = [
    ['Absender (mail_von)', cfg('mail_von') ?: '<span class="rot">fehlt</span>', !cfg('mail_von')],
    ['Server (smtp_host)', cfg('smtp_host') ? h(cfg('smtp_host')) : '<i>leer → PHP mail()</i>', false],
    ['Port (smtp_port)', h((string)cfg('smtp_port', 465)), false],
    ['Verschlüsselung (smtp_sicherheit)', h((string)cfg('smtp_sicherheit', 'ssl')), false],
    ['Benutzer (smtp_benutzer)', cfg('smtp_benutzer') ? h(cfg('smtp_benutzer')) : '<span class="rot">leer – ohne Anmeldung</span>', false],
    ['Passwort (smtp_passwort)', $pw !== '' ? 'gesetzt (' . strlen($pw) . ' Zeichen)' : '<span class="rot">leer</span>', false],
    ['Testordner (mail_testordner)', cfg('mail_testordner') ? '<span class="rot">gesetzt – es wird nichts gesendet!</span>' : 'aus', false],
    ['PHP / OpenSSL', h(PHP_VERSION . ' / ' . (defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : 'fehlt')), false],
  ];
  $html = '<p class="klein">Schickt eine Testmail mit den Einstellungen aus <b>auth\\config.php</b> und zeigt jeden Schritt des Versands. Passwörter werden nicht angezeigt.</p>'
    . '<div class="bz"><dl class="daten">' . implode('', array_map(fn($z) => '<dt>' . h($z[0]) . '</dt><dd>' . $z[1] . '</dd>', $zeilen)) . '</dl></div>'
    . '<form method="post" action="index.php?s=admin&amp;t=mailtest" class="bz">' . csrf_feld() . '<input type="hidden" name="aktion" value="mailtest">'
    . '<div class="gz"><input name="an" type="email" required value="' . h($_POST['an'] ?? $a['email']) . '" aria-label="Empfänger der Testmail"><span class="knopfzeile" style="justify-content:flex-start">' . knopf('✉ Testmail senden', 'primaer klein') . '</span></div></form>';
  $t = $GLOBALS['MAILTEST'] ?? null;
  if ($t) {
    $sym = ['info' => 'ℹ', 'ok' => '✓', 'fehler' => '✗', 'client' => '→', 'server' => '←'];
    $html .= '<div class="bz"><b>' . ($t['ok'] ? '✓ Versand an ' . h($t['an']) . ' erfolgreich' : '✗ Versand an ' . h($t['an']) . ' fehlgeschlagen') . '</b>'
      . '<span class="klein">' . number_format($t['dauer'], 1, ',', '') . ' Sekunden · → gesendet an den Mailserver · ← Antwort des Mailservers</span>'
      . '<pre class="mailtest">' . implode("\n", array_map(fn($z) => '<span class="mt-' . h($z[0]) . '">' . ($sym[$z[0]] ?? '·') . ' ' . h($z[1]) . '</span>', $t['log'])) . '</pre>'
      . (!$t['ok'] ? '<div class="meldung fehler"><b>Was tun?</b> ' . mail_hinweis((string)$t['fehler']) . '</div>'
        : '<div class="meldung ok">Der Mailserver hat die Nachricht angenommen. Kommt sie trotzdem nicht an, liegt sie meist im <b>Spam-Ordner</b>, oder der Empfänger lehnt sie ab, weil SPF/DKIM für die Absender-Domain fehlen (easyname-Kundenmenü → Domain → E-Mail-Einstellungen).</div>')
      . '</div>';
  }
  $fehl = q("SELECT zeit, email, details FROM protokoll WHERE ereignis = 'mail_fehler' ORDER BY id DESC LIMIT 10")->fetchAll();
  if ($fehl) $html .= '<div class="bz"><b>Letzte Fehler beim Mailversand</b><div class="tab-wrap" style="padding-bottom:0"><table class="protokoll"><thead><tr><th>Zeit (UTC)</th><th>Empfänger</th><th>Meldung</th></tr></thead><tbody>'
    . implode('', array_map(fn($r) => '<tr><td>' . h(str_replace(['T', 'Z'], [' ', ''], $r['zeit'])) . '</td><td>' . h($r['email']) . '</td><td>' . h($r['details']) . '</td></tr>', $fehl)) . '</tbody></table></div></div>';
  return $html . '<div style="height:40px"></div>';
}

function admin_impressum(): string {
  $b = betreiber();
  $felder = implode('', array_map(fn($f) => '<label class="feld"><span>' . h($f[1]) . '</span>'
    . (str_starts_with($f[0], 'gegenstand') ? '<textarea name="b[' . $f[0] . ']" rows="2">' . h($b[$f[0]]) . '</textarea>' : '<input name="b[' . $f[0] . ']" value="' . h($b[$f[0]]) . '">') . '</label>', BETREIBER_FELDER));
  return '<p class="klein">Diese Angaben erscheinen im <a href="index.php?s=impressum" target="_blank">Impressum</a>, in der <a href="index.php?s=datenschutz" target="_blank">Datenschutzerklärung</a> und in den <a href="index.php?s=nutzung" target="_blank">Nutzungsbedingungen</a>. '
    . 'Pflicht sind Name, Anschrift, E-Mail und Gerichtsstand; nach dem E-Commerce-Gesetz sind zwei Kontaktmöglichkeiten nötig (z. B. E-Mail und Telefon). UID-Nummer, Firmenbuch, Kammer und Gewerbebehörde nur angeben, wenn vorhanden – leere Felder erscheinen nicht. '
    . 'Gespeichert in <b>speicher\\betreiber.json</b> (wird von Updates nicht überschrieben).</p>'
    . '<form method="post" action="index.php?s=admin&amp;t=impressum" class="form bz" style="max-width:640px">' . csrf_feld() . '<input type="hidden" name="aktion" value="betreiber">'
    . $felder . knopf('Speichern') . '</form>'
    . '<p class="klein">Die Texte sind eine sorgfältige Vorlage, ersetzen aber keine Rechtsberatung. Bitte vor dem Einsatz prüfen lassen, z. B. über die Wirtschaftskammer.</p><div style="height:40px"></div>';
}
