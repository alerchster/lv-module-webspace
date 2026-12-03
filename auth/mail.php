<?php
// Mailversand über SMTP (SSL/TLS oder STARTTLS) – ohne Zusatzbibliotheken
declare(strict_types=1);
if (!defined('LV_AUTH')) { http_response_code(403); exit; }

// Mitschrift für den Mailtest im Admin-Bereich: $GLOBALS['SMTP_LOG'] = [] setzen, dann senden
function mlog(string $art, string $text): void {
  if (isset($GLOBALS['SMTP_LOG']) && is_array($GLOBALS['SMTP_LOG'])) $GLOBALS['SMTP_LOG'][] = [$art, $text];
}

function mail_senden(string $an, string $betreff, string $text, string $spr = ''): bool {
  $GLOBALS['MAIL_FEHLER'] = '';
  // Sprache des Empfängers (Deutsch/Englisch)
  if ($spr === '') $spr = function_exists('sprache') ? sprache() : 'de';
  if ($spr === 'en' && function_exists('i18n_text')) { $betreff = i18n_text($betreff, 'en'); $text = i18n_text($text, 'en'); }
  $von = (string)cfg('mail_von', '');
  $name = (string)cfg('mail_von_name', 'LV-Module');
  $kopf = [
    'Date: ' . date('r'),
    'From: ' . mb_encode_mimeheader($name, 'UTF-8', 'B') . " <$von>",
    "To: <$an>",
    'Subject: ' . mb_encode_mimeheader($betreff, 'UTF-8', 'B'),
    'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (substr(strrchr($von, '@') ?: '@lv-module', 1)) . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: base64',
    'Auto-Submitted: auto-generated',
  ];
  $text .= "\n\n-- \n" . $name . "\n" . ($spr === 'en' ? 'This message was generated automatically.' : 'Diese Nachricht wurde automatisch erstellt.');
  $body = chunk_split(base64_encode(str_replace("\n", "\r\n", str_replace("\r\n", "\n", $text))));
  // Testbetrieb: Mails als Datei ablegen statt senden
  if (cfg('mail_testordner')) {
    $d = (string)cfg('mail_testordner');
    if (!is_dir($d)) mkdir($d, 0700, true);
    file_put_contents($d . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml', implode("\r\n", $kopf) . "\r\n\r\n" . $body);
    mlog('info', "Testbetrieb: Mail als Datei in $d abgelegt (mail_testordner gesetzt), nicht gesendet.");
    return true;
  }
  try {
    if (!cfg('smtp_host')) {
      $k = array_filter($kopf, fn($z) => !preg_match('/^(To|Subject):/', $z));
      mlog('info', 'smtp_host ist leer: Versand über die PHP-Funktion mail() des Webspaces. Eine Rückmeldung des Mailservers gibt es dabei nicht.');
      error_clear_last();
      $ok = mail($an, mb_encode_mimeheader($betreff, 'UTF-8', 'B'), $body, implode("\r\n", $k));
      if (!$ok) throw new RuntimeException('mail() wurde abgelehnt' . (($e = error_get_last()) ? ': ' . $e['message'] : ''));
      mlog('ok', 'mail() hat die Nachricht übernommen.');
      return true;
    }
    smtp_senden($von, $an, implode("\r\n", $kopf) . "\r\n\r\n" . $body);
    return true;
  } catch (Throwable $e) {
    error_log('LV-Module Mail: ' . $e->getMessage());
    $GLOBALS['MAIL_FEHLER'] = $e->getMessage();
    mlog('fehler', $e->getMessage());
    proto('mail_fehler', null, $an, $e->getMessage());
    return false;
  }
}

function smtp_senden(string $von, string $an, string $daten): void {
  $host = (string)cfg('smtp_host');
  $port = (int)cfg('smtp_port', 465);
  $art = (string)cfg('smtp_sicherheit', 'ssl');   // ssl | starttls | keine
  $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
  $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
  mlog('info', "Server $host → " . ($ip === $host && !filter_var($host, FILTER_VALIDATE_IP) ? 'Name nicht auflösbar!' : "IP $ip") . ", Port $port, Verschlüsselung: " . ($art === 'ssl' ? 'SSL/TLS' : ($art === 'starttls' ? 'STARTTLS' : 'keine')));
  error_clear_last();
  $fp = @stream_socket_client(($art === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port", $nr, $txt, 20, STREAM_CLIENT_CONNECT, $ctx);
  if (!$fp) {
    $php = ($e = error_get_last()) ? ' · ' . preg_replace('/^stream_socket_client\(\):\s*/', '', $e['message']) : '';
    throw new RuntimeException("SMTP-Verbindung zu $host:$port fehlgeschlagen: " . trim("$txt ($nr)") . $php);
  }
  mlog('ok', 'Verbindung aufgebaut' . ($art === 'ssl' ? ' (verschlüsselt, Zertifikat geprüft)' : ''));
  stream_set_timeout($fp, 20);
  $lies = function () use ($fp): array {
    $alles = '';
    while (($z = fgets($fp, 1024)) !== false) { $alles .= $z; if (strlen($z) < 4 || $z[3] === ' ') break; }
    if ($alles === '') { $m = stream_get_meta_data($fp); mlog('fehler', $m['timed_out'] ? 'Keine Antwort (Zeitüberschreitung)' : 'Verbindung vom Server geschlossen'); }
    else mlog('server', str_replace("\n", "\n  ", str_replace("\r", '', trim($alles))));
    return [(int)substr($alles, 0, 3), trim($alles)];
  };
  $sende = function (string $befehl, array $ok, string $zeige = '') use ($fp, $lies): array {
    mlog('client', match ($zeige) {
      'AUTH Benutzer' => '(Benutzername, Base64) ' . (string)cfg('smtp_benutzer'),
      'AUTH Passwort' => '(Passwort, Base64) •••••••• (' . strlen((string)cfg('smtp_passwort')) . ' Zeichen)',
      'DATA-Ende' => '(Nachricht, ' . strlen($befehl) . ' Bytes) .',
      default => $befehl,
    });
    fwrite($fp, $befehl . "\r\n");
    [$c, $t] = $lies();
    if (!in_array($c, $ok, true)) throw new RuntimeException('SMTP ' . ($zeige ?: strtok($befehl, ' ')) . ": $t");
    return [$c, $t];
  };
  [$c, $t] = $lies();
  if ($c !== 220) throw new RuntimeException("SMTP-Begrüßung: $t");
  $ehlo = 'EHLO ' . (preg_replace('/[^A-Za-z0-9.-]/', '', (string)($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost');
  $sende($ehlo, [250]);
  if ($art === 'starttls') {
    $sende('STARTTLS', [220]);
    error_clear_last();
    if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT))
      throw new RuntimeException('STARTTLS fehlgeschlagen' . (($e = error_get_last()) ? ': ' . $e['message'] : ''));
    mlog('ok', 'Verschlüsselung (STARTTLS) aktiv');
    $sende($ehlo, [250]);
  }
  if (cfg('smtp_benutzer')) {
    $sende('AUTH LOGIN', [334]);
    $sende(base64_encode((string)cfg('smtp_benutzer')), [334], 'AUTH Benutzer');
    $sende(base64_encode((string)cfg('smtp_passwort')), [235], 'AUTH Passwort');
  }
  $sende("MAIL FROM:<$von>", [250]);
  $sende("RCPT TO:<$an>", [250, 251]);
  $sende('DATA', [354]);
  $daten = preg_replace('/^\./m', '..', $daten);
  $sende($daten . "\r\n.", [250], 'DATA-Ende');
  mlog('ok', 'Der Mailserver hat die Nachricht angenommen.');
  fwrite($fp, "QUIT\r\n");
  fclose($fp);
}
