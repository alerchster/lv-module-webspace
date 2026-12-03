<?php
// LV-Module – Startseite mit Anmeldung (Registrieren, Anmelden mit Microsoft Authenticator, Passwort ändern/vergessen)
declare(strict_types=1);
define('LV_AUTH', true);
require __DIR__ . '/auth/kern.php';
require __DIR__ . '/auth/totp.php';
require __DIR__ . '/auth/mail.php';
require __DIR__ . '/auth/seiten.php';
require __DIR__ . '/auth/admin.php';
require __DIR__ . '/auth/rechtliches.php';
require __DIR__ . '/auth/sprache.php';

// Nur über HTTPS
if (cfg('nur_https', true) && !ist_https()) {
  weiter('https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'));
}
sitzung_start();
$s = (string)($_GET['s'] ?? '');
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($post && !csrf_ok()) {
  $_SESSION['hinweis'] = 'Das Formular ist abgelaufen. Bitte erneut versuchen.';
  weiter('index.php' . ($s !== '' ? '?s=' . rawurlencode($s) : ''));
}
// Impressum, Datenschutz und Nutzungsbedingungen: immer erreichbar, auch ohne Anmeldung
if (isset(RECHT_SEITEN[$s])) seite_recht($s);
// Erstes Aufrufen: Administrator anlegen
if (!(int)q('SELECT COUNT(*) FROM benutzer')->fetchColumn() && $s !== 'einrichten') weiter('index.php?s=einrichten');

switch ($s) {
  case '': if ($u = benutzer()) startseite($u); seite_anmelden(); break;
  case 'anmelden': seite_anmelden(); break;
  case 'code': seite_code(); break;
  case 'einrichten2fa': seite_2fa_einrichten(); break;
  case 'codes': seite_codes(); break;
  case 'registrieren': seite_registrieren(); break;
  case 'bestaetigen': seite_bestaetigen(); break;
  case 'bestaetigung_neu': seite_bestaetigung_neu(); break;
  case 'einladung': seite_einladung(); break;
  case 'vergessen': seite_vergessen(); break;
  case 'zuruecksetzen': seite_zuruecksetzen(); break;
  case 'konto': seite_konto(); break;
  case 'abmelden': seite_abmelden(); break;
  case 'admin': seite_admin(); break;
  case 'einrichten': seite_einrichten(); break;
  default: http_response_code(404); seite('Nicht gefunden', '<p>Diese Seite gibt es nicht.</p><p><a href="index.php">Zur Startseite</a></p>');
}

// ═══ Anmelden ═══════════════════════════════════════════════
function seite_anmelden(): void {
  global $post;
  if (benutzer()) weiter('index.php');
  $fehler = '';
  $email = trim((string)($_POST['email'] ?? ''));
  if ($post) {
    $pw = (string)($_POST['passwort'] ?? '');
    $u = benutzer_id_von($email);
    if (ip_gedrosselt()) {
      $fehler = 'Zu viele Versuche von diesem Anschluss. Bitte in 15 Minuten erneut versuchen.';
    } elseif ($u && (int)$u['gesperrt_bis'] > time()) {
      $fehler = 'Zu viele Fehlversuche – das Konto ist bis ' . date('H:i', (int)$u['gesperrt_bis']) . ' Uhr gesperrt.';
      proto('anmeldung_fehler', (int)$u['id'], $email, 'zeitgesperrt');
    } elseif (!$u || !password_verify($pw, $u['pw_hash'])) {
      if (!$u) pw_hash($pw);   // ähnliche Laufzeit wie mit Konto
      if ($u) fehlversuch($u);
      proto('anmeldung_fehler', $u ? (int)$u['id'] : null, $email, 'Passwort');
      $fehler = 'E-Mail-Adresse oder Passwort ist falsch.';
    } elseif ($u['status'] === 'unbestaetigt') {
      $fehler = 'Bitte zuerst die E-Mail-Adresse bestätigen (Link in der Registrierungsmail).'
        . '<form method="post" action="index.php?s=bestaetigung_neu" class="inline">' . csrf_feld() . '<input type="hidden" name="email" value="' . h($email) . '">'
        . '<button class="link-knopf" type="submit">Bestätigungsmail erneut senden</button></form>';
    } elseif ($u['status'] === 'eingeladen') {
      $fehler = 'Bitte zuerst die Einladung annehmen (Link in der Einladungs-E-Mail).';
    } elseif ($u['status'] === 'wartet') {
      $fehler = ($o = org_lesen((int)($u['org_id'] ?? 0))) && $o['status'] === 'beantragt'
        ? 'Der Antrag für die Organisation „' . h($o['name']) . '“ wartet noch auf die Genehmigung. Sie erhalten eine E-Mail, sobald er genehmigt ist.'
        : 'Ihr Zugang wartet noch auf die Freischaltung durch den Administrator. Sie erhalten eine E-Mail, sobald er freigeschaltet ist.';
    } elseif (!org_nutzbar($u)) {
      $fehler = 'Ihre Organisation ist gesperrt. Bitte wenden Sie sich an Ihren Organisations-Administrator oder den Betreiber.';
      proto('anmeldung_fehler', (int)$u['id'], $email, 'Organisation gesperrt');
    } elseif ($u['status'] === 'gesperrt') {
      $fehler = 'Ihr Zugang ist gesperrt. Bitte wenden Sie sich an den Administrator.';
      proto('anmeldung_fehler', (int)$u['id'], $email, 'gesperrt');
    } else {
      if (password_needs_rehash($u['pw_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT))
        q('UPDATE benutzer SET pw_hash = ? WHERE id = ?', [pw_hash($pw), $u['id']]);
      session_regenerate_id(true);
      $_SESSION = ['vor_uid' => (int)$u['id'], 'vor_zeit' => time(), 'csrf' => bin2hex(random_bytes(32))];
      weiter('index.php?s=' . ((int)$u['totp_aktiv'] ? 'code' : 'einrichten2fa'));
    }
  }
  seite('Anmelden', '<form method="post" action="index.php?s=anmelden" class="form">' . csrf_feld()
    . feld('email', 'E-Mail-Adresse', 'email', $email, ['autocomplete' => 'username', 'required', 'autofocus'])
    . feld('passwort', 'Passwort', 'password', '', ['autocomplete' => 'current-password', 'required'])
    . knopf('Weiter') . '</form>'
    . '<div class="links"><a href="index.php?s=vergessen">Passwort vergessen?</a><a href="index.php?s=registrieren">Organisation beantragen</a></div>'
    . '<p class="klein">Neue Anwender erhalten den Zugang per Einladung ihres Organisations-Administrators.</p>'
    . '<p class="klein">Danach wird der 6-stellige Code aus dem Microsoft Authenticator abgefragt.</p>'
    . '<p class="klein recht-hinweis">Die Nutzung erfolgt nach den <a href="index.php?s=nutzung">Nutzungsbedingungen</a>: Die Software wird bereitgestellt, wie sie ist und sofern sie aufrufbar ist; auch nach der Freischaltung besteht kein Anspruch auf Anpassungen durch den Betreiber.<br>'
    . '<a href="index.php?s=impressum">Impressum</a> · <a href="index.php?s=datenschutz">Datenschutz</a></p>', ['fehler' => $fehler]);
}
function fehlversuch(array $u): void {
  $n = (int)$u['fehlversuche'] + 1;
  if ($n >= (int)cfg('fehlversuche', 5)) {
    q('UPDATE benutzer SET fehlversuche = 0, gesperrt_bis = ? WHERE id = ?', [time() + 900, $u['id']]);
    proto('konto_zeitsperre', (int)$u['id'], $u['email'], '15 Minuten');
  } else q('UPDATE benutzer SET fehlversuche = ? WHERE id = ?', [$n, $u['id']]);
}
// Benutzer nach dem Passwortschritt (noch ohne 2FA)
function vor_benutzer(): array {
  $id = (int)($_SESSION['vor_uid'] ?? 0);
  $u = $id && time() - (int)($_SESSION['vor_zeit'] ?? 0) < 600 ? benutzer_lesen($id) : null;
  if (!$u || $u['status'] !== 'aktiv' || !org_nutzbar($u)) {
    $_SESSION['hinweis'] = 'Bitte erneut anmelden.';
    unset($_SESSION['vor_uid'], $_SESSION['vor_zeit'], $_SESSION['neues_geheimnis']);
    weiter('index.php?s=anmelden');
  }
  return $u;
}

function seite_code(): void {
  global $post;
  $u = vor_benutzer();
  if (!(int)$u['totp_aktiv']) weiter('index.php?s=einrichten2fa');
  $fehler = '';
  if ($post) {
    $code = (string)($_POST['code'] ?? '');
    $u = benutzer_lesen((int)$u['id']);
    $schritt = totp_pruefen(entschluesseln((string)$u['totp_geheimnis']), $code, (int)$u['totp_schritt']);
    if ((int)$u['gesperrt_bis'] > time() || ip_gedrosselt()) {
      $fehler = 'Zu viele Fehlversuche. Bitte später erneut anmelden.';
    } elseif ($schritt !== null) {
      q('UPDATE benutzer SET totp_schritt = ? WHERE id = ?', [$schritt, $u['id']]);
      anmelden_abschliessen($u);
      weiter('index.php');
    } elseif (strlen(preg_replace('/[^0-9A-Fa-f]/', '', $code)) === 10 && wiederherstellung_pruefen((int)$u['id'], $code)) {
      anmelden_abschliessen($u);
      proto('wiederherstellungscode', (int)$u['id'], $u['email'], 'Rest ' . wiederherstellung_rest((int)$u['id']));
      $_SESSION['hinweis'] = 'Angemeldet mit einem Wiederherstellungscode. Noch ' . wiederherstellung_rest((int)$u['id']) . ' übrig.';
      weiter('index.php');
    } else {
      fehlversuch($u);
      proto('code_fehler', (int)$u['id'], $u['email']);
      $fehler = 'Der Code ist falsch oder abgelaufen. Bitte den aktuellen Code eingeben.';
    }
  }
  seite('Bestätigungscode', '<p>Öffne den <b>Microsoft Authenticator</b> und gib den 6-stelligen Code für <b>' . h(cfg('aussteller', 'LV-Module')) . '</b> ein.</p>'
    . '<form method="post" action="index.php?s=code" class="form">' . csrf_feld() . code_feld('Code aus dem Microsoft Authenticator', true) . knopf('Anmelden') . '</form>'
    . '<details class="klein"><summary>Handy nicht zur Hand?</summary><p>Statt des Codes kannst du einen deiner <b>Wiederherstellungscodes</b> eingeben (Form XXXXX-XXXXX). Jeder Code gilt nur einmal. Ohne Codes kann der Administrator die Zwei-Faktor-Anmeldung zurücksetzen.</p></details>'
    . '<div class="links"><a href="index.php?s=anmelden">Abbrechen</a></div>', ['fehler' => $fehler]);
}

function seite_2fa_einrichten(): void {
  global $post;
  $u = vor_benutzer();
  if ((int)$u['totp_aktiv']) weiter('index.php?s=code');
  if (empty($_SESSION['neues_geheimnis'])) $_SESSION['neues_geheimnis'] = totp_geheimnis_neu();
  $g = $_SESSION['neues_geheimnis'];
  $fehler = '';
  if ($post) {
    $schritt = totp_pruefen($g, (string)($_POST['code'] ?? ''));
    if ($schritt === null) {
      fehlversuch($u);
      proto('code_fehler', (int)$u['id'], $u['email'], 'Einrichtung');
      $fehler = 'Der Code passt nicht. Prüfe, ob die Uhrzeit am Handy stimmt, und gib den aktuellen Code ein.';
    } else {
      q('UPDATE benutzer SET totp_geheimnis = ?, totp_aktiv = 1, totp_schritt = ? WHERE id = ?', [verschluesseln($g), $schritt, $u['id']]);
      proto('2fa_eingerichtet', (int)$u['id'], $u['email']);
      $codes = wiederherstellung_neu((int)$u['id']);
      anmelden_abschliessen(benutzer_lesen((int)$u['id']));
      $_SESSION['neue_codes'] = $codes;
      weiter('index.php?s=codes');
    }
  }
  $uri = totp_uri($g, $u['email']);
  seite('Microsoft Authenticator einrichten', '<ol class="schritte">'
    . '<li><b>Microsoft Authenticator</b> am Handy installieren (App Store bzw. Google Play) und öffnen.</li>'
    . '<li><b>+</b> antippen → <b>Anderes Konto (Google, Facebook usw.)</b> → QR-Code scannen.</li>'
    . '<li>Den 6-stelligen Code, den die App jetzt anzeigt, unten eingeben.</li></ol>'
    . '<div class="qr-box"><div id="qr" class="qr" data-uri="' . h($uri) . '" role="img" aria-label="QR-Code für den Microsoft Authenticator"></div>'
    . '<div class="qr-alt"><span class="klein">Scannen nicht möglich? In der App „Code manuell eingeben“ wählen:</span>'
    . '<div class="geheim"><span class="klein">Konto</span><code>' . h($u['email']) . '</code><span class="klein">Schlüssel</span><code>' . h(trim(chunk_split($g, 4, ' '))) . '</code></div></div></div>'
    . '<form method="post" action="index.php?s=einrichten2fa" class="form">' . csrf_feld() . code_feld('Code aus der App') . knopf('Bestätigen und anmelden') . '</form>',
    ['fehler' => $fehler]);
}

function seite_codes(): void {
  $u = benutzer();
  if (!$u || empty($_SESSION['neue_codes'])) weiter('index.php');
  $codes = $_SESSION['neue_codes'];
  unset($_SESSION['neue_codes']);
  seite('Wiederherstellungscodes', '<p>Mit diesen Codes kommst du hinein, wenn das Handy nicht verfügbar ist. <b>Jeder Code gilt einmal.</b> Bitte jetzt ausdrucken oder sicher ablegen – sie werden nur dieses eine Mal angezeigt.</p>'
    . '<ul class="codes">' . implode('', array_map(fn($c) => '<li><code>' . h($c) . '</code></li>', $codes)) . '</ul>'
    . '<p class="klein">Konto: ' . h($u['email']) . ' · erstellt ' . date('d.m.Y H:i') . '</p>'
    . '<div class="knopfzeile"><button type="button" class="knopf" id="druckenBtn">Drucken</button><a class="knopf primaer" href="index.php">Weiter zu den Modulen</a></div>');
}

// ═══ Organisation beantragen ═════════════════════════════
// Zugang gibt es nur über eine Organisation (E-Mail-Domain): Neue Organisationen genehmigt der Supervisor,
// Anwender lädt der Organisations-Administrator ein. Wer die Organisation beantragt, wird ihr Administrator.
function seite_registrieren(): void {
  global $post;
  if (benutzer()) weiter('index.php');
  $d = ['org' => trim((string)($_POST['org'] ?? '')), 'name' => trim((string)($_POST['name'] ?? '')), 'email' => trim((string)($_POST['email'] ?? '')),
    'telefon' => trim((string)($_POST['telefon'] ?? ''))];
  $fehler = '';
  if ($post) {
    $pw = (string)($_POST['passwort'] ?? ''); $pw2 = (string)($_POST['passwort2'] ?? '');
    if (($_POST['webseite'] ?? '') !== '') { weiter('index.php?s=registrieren'); }   // Falle für Bots
    $dom = domain_von($d['email']);
    $vorh = benutzer_id_von($d['email']);
    $org = $dom !== '' ? org_von_domain($dom) : null;
    if (ip_gedrosselt()) $fehler = 'Zu viele Anfragen von diesem Anschluss. Bitte später erneut versuchen.';
    elseif (mb_strlen($d['org']) < 2) $fehler = 'Bitte den Namen der Organisation (Firma) angeben.';
    elseif (mb_strlen($d['name']) < 3) $fehler = 'Bitte den vollständigen Namen angeben.';
    elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || !domain_gueltig($dom)) $fehler = 'Bitte eine gültige E-Mail-Adresse angeben.';
    elseif (ist_freemail($dom)) $fehler = 'Mit einer Adresse von ' . h($dom) . ' kann keine Organisation beantragt werden. Bitte die E-Mail-Adresse Ihrer Firma verwenden.';
    elseif ($e = telefon_fehler($d['telefon'])) $fehler = $e;
    elseif ($e = pw_fehler($pw, $pw2, $d['email'])) $fehler = $e;
    elseif (empty($_POST['zustimmung'])) $fehler = 'Bitte die Nutzungsbedingungen akzeptieren und die Datenschutzerklärung bestätigen.';
    elseif (!$vorh && $org) $fehler = 'Für die Domain ' . h($dom) . ' gibt es bereits eine Organisation. Den Zugang erhalten Sie über eine Einladung Ihres Organisations-Administrators.';
    else {
      proto('registrierung', null, $d['email'], 'Nutzungsbedingungen und Datenschutzerklärung (Stand ' . RECHT_STAND . ') akzeptiert');
      if ($vorh) {
        mail_senden($d['email'], 'Zugang LV-Module', "Hallo,\n\nfür diese E-Mail-Adresse wurde ein Zugang zu den LV-Modulen beantragt. Es gibt bereits einen Zugang.\n\nPasswort vergessen? " . basis_url() . "index.php?s=vergessen\n\nWenn Sie das nicht waren, können Sie diese Nachricht ignorieren.", (string)($vorh['sprache'] ?? sprache()));
      } else {
        db()->beginTransaction();
        q("INSERT INTO organisationen (name, status, module, max_benutzer, erstellt) VALUES (?, 'beantragt', ?, ?, ?)",
          [mb_substr($d['org'], 0, 100), implode(',', array_keys(MODULE)), (int)cfg('org_max_benutzer', 10), jetzt()]);
        $oid = (int)db()->lastInsertId();
        q('INSERT INTO org_domains (domain, org_id) VALUES (?, ?)', [$dom, $oid]);
        q("INSERT INTO benutzer (email, name, firma, telefon, pw_hash, status, erstellt, sprache, org_id, org_admin) VALUES (?, ?, ?, ?, ?, 'unbestaetigt', ?, ?, ?, 1)",
          [$d['email'], mb_substr($d['name'], 0, 100), mb_substr($d['org'], 0, 100), mb_substr($d['telefon'], 0, 30), pw_hash($pw), jetzt(), sprache(), $oid]);
        $id = (int)db()->lastInsertId();
        db()->commit();
        proto('org_beantragt', $id, $d['email'], $d['org'] . ' · ' . $dom);
        bestaetigung_senden($id, $d['email'], $d['name']);
      }
      seite('Fast geschafft', '<p>Wir haben eine E-Mail an <b>' . h($d['email']) . '</b> gesendet. Bitte den Link darin innerhalb von 24 Stunden öffnen, um die Adresse zu bestätigen.</p>'
        . '<p>Danach prüft der Betreiber den Antrag und gibt die Organisation frei. Du bekommst dann eine weitere E-Mail und lädst als Organisations-Administrator die Anwender deiner Firma ein.</p><div class="links"><a href="index.php">Zur Anmeldung</a></div>');
    }
  }
  seite('Organisation beantragen', '<p class="klein">Den Zugang zu den LV-Modulen gibt es je Organisation (E-Mail-Domain der Firma). Wer die Organisation beantragt, wird ihr <b>Organisations-Administrator</b> und lädt danach die Anwender ein. Ist deine Firma schon angemeldet, bitte beim Organisations-Administrator um eine Einladung.</p>'
    . '<form method="post" action="index.php?s=registrieren" class="form">' . csrf_feld()
    . feld('org', 'Organisation (Firma)', 'text', $d['org'], ['autocomplete' => 'organization', 'required', 'maxlength' => '100'])
    . feld('name', 'Vor- und Nachname', 'text', $d['name'], ['autocomplete' => 'name', 'required', 'maxlength' => '100'])
    . feld('email', 'E-Mail-Adresse der Firma', 'email', $d['email'], ['autocomplete' => 'email', 'required'])
    . feld('telefon', 'Telefonnummer', 'tel', $d['telefon'], ['autocomplete' => 'tel', 'inputmode' => 'tel', 'required', 'maxlength' => '30', 'placeholder' => '+43 664 1234567'])
    . feld('passwort', 'Passwort', 'password', '', ['autocomplete' => 'new-password', 'required', 'minlength' => (string)MIN_PASSWORT])
    . feld('passwort2', 'Passwort wiederholen', 'password', '', ['autocomplete' => 'new-password', 'required']) . pw_regel()
    . '<label class="feld falle" aria-hidden="true"><span>Webseite</span><input name="webseite" tabindex="-1" autocomplete="off"></label>'
    . '<label class="check"><input type="checkbox" name="zustimmung" value="1" required> <span>Ich akzeptiere die <a href="index.php?s=nutzung" target="_blank">Nutzungsbedingungen</a>. Mir ist bewusst, dass ich auch nach der Freischaltung keinen Anspruch auf Anpassungen oder Adaptierungen durch den Betreiber habe und die Software so nutze, wie sie ist und sofern sie aufrufbar ist. Die <a href="index.php?s=datenschutz" target="_blank">Datenschutzerklärung</a> habe ich gelesen; Name, Firma und E-Mail-Adresse dürfen für die Verwaltung des Zugangs gespeichert werden.</span></label>'
    . knopf('Organisation beantragen') . '</form>'
    . '<p class="klein">Nach der Bestätigung der E-Mail-Adresse prüft der Betreiber den Antrag. Für die Anmeldung brauchst du den <b>Microsoft Authenticator</b> am Handy.</p>'
    . '<div class="links"><a href="index.php?s=anmelden">Schon registriert? Anmelden</a></div>', ['fehler' => $fehler]);
}
function bestaetigung_senden(int $id, string $email, string $name): void {
  $t = token_neu($id, 'bestaetigung', 24 * 60);
  mail_senden($email, 'Bitte E-Mail-Adresse bestätigen – LV-Module',
    "Hallo $name,\n\nbitte bestätigen Sie Ihre E-Mail-Adresse für den Zugang zu den LV-Modulen:\n\n" . basis_url() . "index.php?s=bestaetigen&t=$t\n\nDer Link gilt 24 Stunden. Danach prüft der Administrator Ihren Antrag.\n\nWenn Sie keinen Zugang beantragt haben, können Sie diese Nachricht ignorieren.", sprache());
}
function seite_bestaetigung_neu(): void {
  global $post;
  if ($post && !ip_gedrosselt()) {
    $u = benutzer_id_von((string)($_POST['email'] ?? ''));
    proto('registrierung', $u ? (int)$u['id'] : null, (string)($_POST['email'] ?? ''), 'Bestätigung erneut');
    if ($u && $u['status'] === 'unbestaetigt') bestaetigung_senden((int)$u['id'], $u['email'], $u['name']);
  }
  $_SESSION['hinweis'] = 'Falls die Adresse noch nicht bestätigt ist, wurde eine neue Bestätigungsmail gesendet.';
  weiter('index.php?s=anmelden');
}
function seite_bestaetigen(): void {
  $roh = (string)($_GET['t'] ?? '');
  $t = token_pruefen($roh, 'bestaetigung');
  if (!$t) seite('Link ungültig', '<p>Der Bestätigungslink ist abgelaufen oder wurde schon verwendet.</p><p>Melde dich an – du kannst dir dort eine neue Bestätigungsmail senden lassen.</p><div class="links"><a href="index.php?s=anmelden">Zur Anmeldung</a></div>');
  token_verbrauchen($roh);
  $u = benutzer_lesen((int)$t['benutzer_id']);
  if ($u && $u['status'] === 'unbestaetigt') {
    q("UPDATE benutzer SET status = 'wartet', bestaetigt = ? WHERE id = ?", [jetzt(), $u['id']]);
    proto('bestaetigt', (int)$u['id'], $u['email']);
    $o = org_lesen((int)($u['org_id'] ?? 0));
    foreach (admins() as $a)
      mail_senden($a['email'], $o ? 'Neue Organisation beantragt: ' . $o['name'] : 'Neuer Zugangsantrag: ' . $u['name'],
        ($o ? "Neue Organisation für die LV-Module beantragt:\n\nOrganisation: {$o['name']}\nDomain: " . implode(', ', org_domains((int)$o['id'])) . "\n" : "Neuer Antrag auf Zugang zu den LV-Modulen:\n\n")
        . "Name:   {$u['name']}\nFirma:  {$u['firma']}\nE-Mail: {$u['email']}\nTelefon: {$u['telefon']}\n\n"
        . ($o ? "Organisation prüfen und genehmigen:\n" . basis_url() . "index.php?s=admin&t=organisationen" : "Freischalten und Gruppen zuordnen:\n" . basis_url() . "index.php?s=admin"), (string)($a['sprache'] ?? 'de'));
  }
  seite('E-Mail bestätigt', '<p>Danke, die E-Mail-Adresse ist bestätigt. Der Betreiber wurde informiert und prüft den Antrag.</p><p>Du bekommst eine E-Mail, sobald du dich anmelden kannst.</p>');
}

// ═══ Einladung annehmen ═════════════════════════════════════
function seite_einladung(): void {
  global $post;
  $roh = (string)($_GET['t'] ?? '');
  $t = token_pruefen($roh, 'einladung');
  $u = $t ? benutzer_lesen((int)$t['benutzer_id']) : null;
  if (!$u || $u['status'] !== 'eingeladen')
    seite('Einladung ungültig', '<p>Die Einladung ist abgelaufen oder wurde schon angenommen.</p><p>Bitte den Organisations-Administrator, dich erneut einzuladen. Hast du den Zugang schon eingerichtet, melde dich an.</p><div class="links"><a href="index.php?s=anmelden">Zur Anmeldung</a></div>');
  $o = org_lesen((int)($u['org_id'] ?? 0));
  $d = ['name' => trim((string)($_POST['name'] ?? $u['name'])), 'telefon' => trim((string)($_POST['telefon'] ?? ''))];
  $fehler = '';
  if ($post) {
    $pw = (string)($_POST['passwort'] ?? ''); $pw2 = (string)($_POST['passwort2'] ?? '');
    if (mb_strlen($d['name']) < 3) $fehler = 'Bitte den vollständigen Namen angeben.';
    elseif ($e = telefon_fehler($d['telefon'])) $fehler = $e;
    elseif ($e = pw_fehler($pw, $pw2, $u['email'], $d['name'])) $fehler = $e;
    elseif (empty($_POST['zustimmung'])) $fehler = 'Bitte die Nutzungsbedingungen akzeptieren und die Datenschutzerklärung bestätigen.';
    elseif ($o && $o['status'] !== 'aktiv') $fehler = 'Die Organisation ist derzeit gesperrt. Bitte wende dich an deinen Organisations-Administrator.';
    else {
      token_verbrauchen($roh);
      q("UPDATE benutzer SET name = ?, telefon = ?, pw_hash = ?, status = 'aktiv', bestaetigt = ?, freigeschaltet = ?, sprache = ?, sitzung_version = sitzung_version + 1 WHERE id = ?",
        [mb_substr($d['name'], 0, 100), mb_substr($d['telefon'], 0, 30), pw_hash($pw), jetzt(), jetzt(), sprache(), $u['id']]);
      proto('einladung_angenommen', (int)$u['id'], $u['email'], 'Nutzungsbedingungen und Datenschutzerklärung (Stand ' . RECHT_STAND . ') akzeptiert');
      seite('Zugang eingerichtet', '<p>Dein Zugang ist eingerichtet. Bei der ersten Anmeldung richtest du den <b>Microsoft Authenticator</b> am Handy ein – bitte die App vorher installieren.</p><div class="links"><a href="index.php?s=anmelden">Zur Anmeldung</a></div>');
    }
  }
  seite('Einladung annehmen', '<p>Du wurdest' . ($o ? ' für die Organisation <b>' . h($o['name']) . '</b>' : '') . ' zu den LV-Modulen eingeladen. Zugang für <b>' . h($u['email']) . '</b>:</p>'
    . '<form method="post" action="index.php?s=einladung&amp;t=' . h($roh) . '" class="form">' . csrf_feld()
    . '<input type="hidden" name="email" value="' . h($u['email']) . '" autocomplete="username">'
    . feld('name', 'Vor- und Nachname', 'text', $d['name'], ['autocomplete' => 'name', 'required', 'maxlength' => '100'])
    . feld('telefon', 'Telefonnummer', 'tel', $d['telefon'], ['autocomplete' => 'tel', 'inputmode' => 'tel', 'required', 'maxlength' => '30', 'placeholder' => '+43 664 1234567'])
    . feld('passwort', 'Passwort', 'password', '', ['autocomplete' => 'new-password', 'required', 'minlength' => (string)MIN_PASSWORT])
    . feld('passwort2', 'Passwort wiederholen', 'password', '', ['autocomplete' => 'new-password', 'required']) . pw_regel()
    . '<label class="check"><input type="checkbox" name="zustimmung" value="1" required> <span>Ich akzeptiere die <a href="index.php?s=nutzung" target="_blank">Nutzungsbedingungen</a>. Die <a href="index.php?s=datenschutz" target="_blank">Datenschutzerklärung</a> habe ich gelesen; Name, Firma und E-Mail-Adresse dürfen für die Verwaltung des Zugangs gespeichert werden.</span></label>'
    . knopf('Zugang einrichten') . '</form>', ['fehler' => $fehler]);
}

// ═══ Passwort vergessen ═════════════════════════════════════
function seite_vergessen(): void {
  global $post;
  if ($post) {
    $email = trim((string)($_POST['email'] ?? ''));
    if (!ip_gedrosselt()) {
      $u = benutzer_id_von($email);
      proto('vergessen', $u ? (int)$u['id'] : null, $email);
      if ($u && in_array($u['status'], ['aktiv', 'wartet'], true)) {
        $t = token_neu((int)$u['id'], 'passwort', 30);
        mail_senden($u['email'], 'Passwort zurücksetzen – LV-Module',
          "Hallo {$u['name']},\n\nüber diesen Link können Sie ein neues Passwort festlegen:\n\n" . basis_url() . "index.php?s=zuruecksetzen&t=$t\n\nDer Link gilt 30 Minuten und nur einmal. Die Anmeldung mit dem Microsoft Authenticator bleibt unverändert.\n\nWenn Sie das nicht angefordert haben, ignorieren Sie diese Nachricht – Ihr Passwort bleibt gleich.", (string)($u['sprache'] ?? 'de'));
      }
    }
    seite('E-Mail unterwegs', '<p>Wenn es zu <b>' . h($email) . '</b> einen Zugang gibt, haben wir einen Link zum Zurücksetzen gesendet. Er gilt 30 Minuten.</p><p class="klein">Keine Mail bekommen? Bitte auch im Spam-Ordner nachsehen.</p><div class="links"><a href="index.php?s=anmelden">Zur Anmeldung</a></div>');
  }
  seite('Passwort vergessen', '<p>Gib deine E-Mail-Adresse ein. Du bekommst einen Link, mit dem du ein neues Passwort festlegst.</p>'
    . '<form method="post" action="index.php?s=vergessen" class="form">' . csrf_feld()
    . feld('email', 'E-Mail-Adresse', 'email', '', ['autocomplete' => 'username', 'required', 'autofocus']) . knopf('Link senden') . '</form>'
    . '<div class="links"><a href="index.php?s=anmelden">Zurück zur Anmeldung</a></div>');
}
function seite_zuruecksetzen(): void {
  global $post;
  $roh = (string)($_GET['t'] ?? '');
  $t = token_pruefen($roh, 'passwort');
  if (!$t) {
    if ($post) proto('zuruecksetzen_fehler');
    seite('Link ungültig', '<p>Der Link ist abgelaufen oder wurde schon verwendet.</p><div class="links"><a href="index.php?s=vergessen">Neuen Link anfordern</a></div>');
  }
  $u = benutzer_lesen((int)$t['benutzer_id']);
  $fehler = '';
  if ($post) {
    $pw = (string)($_POST['passwort'] ?? '');
    if ($e = pw_fehler($pw, (string)($_POST['passwort2'] ?? ''), $u['email'])) $fehler = $e;
    else {
      token_verbrauchen($roh);
      q('UPDATE tokens SET verwendet = 1 WHERE benutzer_id = ? AND art = ?', [$u['id'], 'passwort']);
      q('UPDATE benutzer SET pw_hash = ?, pw_geaendert = ?, fehlversuche = 0, gesperrt_bis = 0, sitzung_version = sitzung_version + 1 WHERE id = ?', [pw_hash($pw), jetzt(), $u['id']]);
      proto('passwort_zurueckgesetzt', (int)$u['id'], $u['email']);
      mail_senden($u['email'], 'Passwort geändert – LV-Module', "Hallo {$u['name']},\n\ndas Passwort für Ihren Zugang zu den LV-Modulen wurde soeben geändert.\n\nWaren Sie das nicht? Bitte sofort den Administrator verständigen.", (string)($u['sprache'] ?? 'de'));
      $_SESSION['hinweis'] = 'Das neue Passwort ist gespeichert. Bitte jetzt anmelden.';
      weiter('index.php?s=anmelden');
    }
  }
  seite('Neues Passwort', '<p>Neues Passwort für <b>' . h($u['email']) . '</b>:</p><form method="post" action="index.php?s=zuruecksetzen&amp;t=' . h($roh) . '" class="form">' . csrf_feld()
    . '<input type="hidden" name="email" value="' . h($u['email']) . '" autocomplete="username">'
    . feld('passwort', 'Neues Passwort', 'password', '', ['autocomplete' => 'new-password', 'required', 'minlength' => (string)MIN_PASSWORT, 'autofocus'])
    . feld('passwort2', 'Neues Passwort wiederholen', 'password', '', ['autocomplete' => 'new-password', 'required']) . pw_regel()
    . knopf('Passwort speichern') . '</form>', ['fehler' => $fehler]);
}

// ═══ Konto ══════════════════════════════════════════════════
function seite_konto(): void {
  global $post;
  $u = benutzer();
  if (!$u) weiter('index.php?s=anmelden');
  $ok = $fehler = '';
  if ($post) {
    $aktion = (string)($_POST['aktion'] ?? '');
    $code = (string)($_POST['code'] ?? '');
    $codeOk = function () use ($u, $code): bool {
      $s = totp_pruefen(entschluesseln((string)$u['totp_geheimnis']), $code, (int)$u['totp_schritt']);
      if ($s !== null) { q('UPDATE benutzer SET totp_schritt = ? WHERE id = ?', [$s, $u['id']]); return true; }
      return wiederherstellung_pruefen((int)$u['id'], $code);
    };
    if ($aktion === 'passwort') {
      $pw = (string)($_POST['passwort'] ?? '');
      if (!password_verify((string)($_POST['alt'] ?? ''), $u['pw_hash'])) { $fehler = 'Das bisherige Passwort ist falsch.'; fehlversuch($u); proto('passwort_aendern_fehler', (int)$u['id'], $u['email']); }
      elseif ($e = pw_fehler($pw, (string)($_POST['passwort2'] ?? ''), $u['email'])) $fehler = $e;
      elseif (!$codeOk()) { $fehler = 'Der Code aus dem Authenticator ist falsch.'; fehlversuch($u); proto('code_fehler', (int)$u['id'], $u['email'], 'Passwort ändern'); }
      else {
        q('UPDATE benutzer SET pw_hash = ?, pw_geaendert = ?, sitzung_version = sitzung_version + 1 WHERE id = ?', [pw_hash($pw), jetzt(), $u['id']]);
        $_SESSION['sv'] = (int)$u['sitzung_version'] + 1;   // diese Sitzung bleibt, andere enden
        proto('passwort_geaendert', (int)$u['id'], $u['email']);
        mail_senden($u['email'], 'Passwort geändert – LV-Module', "Hallo {$u['name']},\n\ndas Passwort für Ihren Zugang zu den LV-Modulen wurde soeben geändert. Andere angemeldete Geräte wurden abgemeldet.\n\nWaren Sie das nicht? Bitte sofort den Administrator verständigen.", (string)($u['sprache'] ?? 'de'));
        $ok = 'Das Passwort wurde geändert. Andere angemeldete Geräte wurden abgemeldet.';
      }
    } elseif ($aktion === 'telefon') {
      $tel = trim((string)($_POST['telefon'] ?? ''));
      if ($e = telefon_fehler($tel, false)) $fehler = $e;
      else { q('UPDATE benutzer SET telefon = ? WHERE id = ?', [mb_substr($tel, 0, 30), $u['id']]); proto('telefon_geaendert', (int)$u['id'], $u['email']); $ok = 'Die Telefonnummer ist gespeichert. Sie gilt beim nächsten Öffnen eines Moduls.'; }
    } elseif ($aktion === 'codes') {
      if (!$codeOk()) { $fehler = 'Der Code aus dem Authenticator ist falsch.'; fehlversuch($u); }
      else { $_SESSION['neue_codes'] = wiederherstellung_neu((int)$u['id']); proto('codes_neu', (int)$u['id'], $u['email']); weiter('index.php?s=codes'); }
    }
    $u = benutzer_lesen((int)$u['id']);
  }
  $gr = gruppen_von((int)$u['id']);
  $mod = array_map(fn($k) => MODULE[$k]['name'], module_von($u));
  seite('Mein Konto', '<dl class="daten"><dt>Name</dt><dd>' . h($u['name']) . '</dd><dt>E-Mail</dt><dd>' . h($u['email']) . '</dd>'
    . '<dt>Firma</dt><dd>' . h($u['firma'] ?: '–') . '</dd>'
    . (($ko = org_lesen((int)($u['org_id'] ?? 0))) ? '<dt>Organisation</dt><dd>' . h($ko['name']) . ' (' . h(implode(', ', org_domains((int)$ko['id']))) . ')</dd>' : '')
    . (darf_verwalten($u) ? '<dt>Verwaltung</dt><dd>' . (ist_supervisor($u) ? 'Supervisor' : 'Organisations-Administrator') . '</dd>' : '')
    . '<dt>Telefon</dt><dd>' . h(($u['telefon'] ?? '') ?: '–') . '</dd>'
    . '<dt>Gruppen</dt><dd>' . h($gr ? implode(', ', array_column($gr, 'name')) : ((int)$u['ist_admin'] ? 'Supervisor' : '–')) . '</dd>'
    . '<dt>Module</dt><dd>' . h($mod ? implode(', ', $mod) : 'keine') . '</dd>'
    . '<dt>Rolle im Bautagebuch</dt><dd>' . h(implode(' / ', array_map(fn($r) => ROLLEN[$r], array_filter(explode(',', rolle_von($u))))) ?: 'frei wählbar') . '</dd>'
    . '<dt>Wiederherstellungscodes</dt><dd>' . wiederherstellung_rest((int)$u['id']) . ' von 10 übrig</dd></dl>'
    . '<h2>Telefonnummer</h2><p class="klein">Erscheint in den Modulen als Tel.-Nr. neben dem Sachbearbeiter (Deckblatt).</p>'
    . '<form method="post" action="index.php?s=konto" class="form">' . csrf_feld() . '<input type="hidden" name="aktion" value="telefon">'
    . feld('telefon', 'Telefonnummer', 'tel', (string)($u['telefon'] ?? ''), ['autocomplete' => 'tel', 'inputmode' => 'tel', 'maxlength' => '30', 'placeholder' => '+43 664 1234567'])
    . knopf('Telefonnummer speichern', '') . '</form>'
    . '<h2>Passwort ändern</h2><form method="post" action="index.php?s=konto" class="form">' . csrf_feld() . '<input type="hidden" name="aktion" value="passwort">'
    . '<input type="hidden" name="email" value="' . h($u['email']) . '" autocomplete="username">'
    . feld('alt', 'Bisheriges Passwort', 'password', '', ['autocomplete' => 'current-password', 'required'])
    . feld('passwort', 'Neues Passwort', 'password', '', ['autocomplete' => 'new-password', 'required', 'minlength' => (string)MIN_PASSWORT])
    . feld('passwort2', 'Neues Passwort wiederholen', 'password', '', ['autocomplete' => 'new-password', 'required']) . pw_regel()
    . code_feld() . knopf('Passwort ändern') . '</form>'
    . '<h2>Neue Wiederherstellungscodes</h2><p class="klein">Erzeugt 10 neue Codes; die bisherigen werden ungültig.</p>'
    . '<form method="post" action="index.php?s=konto" class="form">' . csrf_feld() . '<input type="hidden" name="aktion" value="codes">' . code_feld() . knopf('Neue Codes erzeugen', '') . '</form>'
    . '<p class="klein">Neues Handy? Bitte den Administrator, die Zwei-Faktor-Anmeldung zurückzusetzen. Bei der nächsten Anmeldung richtest du den Authenticator neu ein.</p>',
    ['ok' => $ok, 'fehler' => $fehler]);
}

function seite_abmelden(): void {
  if (csrf_ok((string)($_GET['t'] ?? '')) && !empty($_SESSION['uid'])) {
    proto('abmeldung', (int)$_SESSION['uid']);
    sitzung_leeren();
    $_SESSION['hinweis'] = 'Du bist abgemeldet.';
  }
  weiter('index.php?s=anmelden');
}

// ═══ Einrichtung: erster Administrator ══════════════════════
function seite_einrichten(): void {
  global $post;
  if ((int)q('SELECT COUNT(*) FROM benutzer')->fetchColumn()) weiter('index.php');
  $pruef = [];
  $pruef[] = [version_compare(PHP_VERSION, '8.1', '>='), 'PHP ' . PHP_VERSION];
  $pruef[] = [extension_loaded('pdo_sqlite'), 'SQLite (pdo_sqlite)'];
  $pruef[] = [extension_loaded('openssl'), 'OpenSSL'];
  $pruef[] = [is_writable(SPEICHER), 'Ordner speicher\\ beschreibbar'];
  $pruef[] = [ist_https() || !cfg('nur_https', true), 'HTTPS'];
  $pruef[] = [strlen((string)cfg('geheimnis', '')) >= 32, 'config.php: geheimnis gesetzt'];
  $pruef[] = [(string)cfg('einrichtungskennwort', '') !== '' && cfg('einrichtungskennwort') !== 'BITTE-AENDERN', 'config.php: Einrichtungskennwort geändert'];
  $pruef[] = [(bool)cfg('mail_von'), 'config.php: Absender-Adresse (mail_von)'];
  $alleOk = !in_array(false, array_column($pruef, 0), true);
  $fehler = '';
  $d = ['name' => trim((string)($_POST['name'] ?? '')), 'email' => trim((string)($_POST['email'] ?? ''))];
  if ($post && $alleOk) {
    if (!hash_equals((string)cfg('einrichtungskennwort'), (string)($_POST['kennwort'] ?? ''))) { $fehler = 'Das Einrichtungskennwort ist falsch.'; proto('anmeldung_fehler', null, $d['email'], 'Einrichtung'); }
    elseif (mb_strlen($d['name']) < 3) $fehler = 'Bitte den Namen angeben.';
    elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $fehler = 'Bitte eine gültige E-Mail-Adresse angeben.';
    elseif ($e = pw_fehler((string)($_POST['passwort'] ?? ''), (string)($_POST['passwort2'] ?? ''), $d['email'])) $fehler = $e;
    else {
      q("INSERT INTO benutzer (email, name, firma, pw_hash, status, ist_admin, erstellt, bestaetigt, freigeschaltet, freigeschaltet_von) VALUES (?, ?, '', ?, 'aktiv', 1, ?, ?, ?, 'Einrichtung')",
        [$d['email'], $d['name'], pw_hash((string)$_POST['passwort']), jetzt(), jetzt(), jetzt()]);
      proto('einrichtung', (int)db()->lastInsertId(), $d['email']);
      $_SESSION['hinweis'] = 'Administrator angelegt. Jetzt anmelden und den Microsoft Authenticator einrichten.';
      weiter('index.php?s=anmelden');
    }
  }
  $liste = '<ul class="pruef">' . implode('', array_map(fn($p) => '<li class="' . ($p[0] ? 'ja' : 'nein') . '">' . ($p[0] ? '✓' : '✗') . ' ' . h($p[1]) . '</li>', $pruef)) . '</ul>';
  seite('Einrichtung', '<p>Noch gibt es keinen Benutzer. Lege hier den ersten Administrator an.</p>' . $liste
    . ($alleOk ? '<form method="post" action="index.php?s=einrichten" class="form">' . csrf_feld()
      . feld('kennwort', 'Einrichtungskennwort (aus config.php)', 'password', '', ['required', 'autocomplete' => 'off'])
      . feld('name', 'Vor- und Nachname', 'text', $d['name'], ['required', 'autocomplete' => 'name'])
      . feld('email', 'E-Mail-Adresse', 'email', $d['email'], ['required', 'autocomplete' => 'username'])
      . feld('passwort', 'Passwort', 'password', '', ['required', 'autocomplete' => 'new-password', 'minlength' => (string)MIN_PASSWORT])
      . feld('passwort2', 'Passwort wiederholen', 'password', '', ['required', 'autocomplete' => 'new-password']) . pw_regel()
      . knopf('Administrator anlegen') . '</form>'
      : '<p class="meldung fehler">Bitte zuerst die mit ✗ markierten Punkte erledigen (siehe ANLEITUNG.md).</p>'),
    ['fehler' => $fehler]);
}
