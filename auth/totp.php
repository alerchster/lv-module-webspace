<?php
// TOTP nach RFC 6238 (30 s, 6 Stellen, SHA-1) – kompatibel mit Microsoft Authenticator
declare(strict_types=1);
if (!defined('LV_AUTH')) { http_response_code(403); exit; }

const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function b32_kodieren(string $bytes): string {
  $bits = '';
  foreach (str_split($bytes) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
  $out = '';
  foreach (str_split($bits, 5) as $teil) $out .= B32[bindec(str_pad($teil, 5, '0'))];
  return $out;
}
function b32_dekodieren(string $s): string {
  $s = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s));
  $bits = '';
  foreach (str_split($s) as $c) $bits .= str_pad(decbin(strpos(B32, $c)), 5, '0', STR_PAD_LEFT);
  $out = '';
  foreach (str_split($bits, 8) as $teil) if (strlen($teil) === 8) $out .= chr(bindec($teil));
  return $out;
}
function totp_geheimnis_neu(): string { return b32_kodieren(random_bytes(20)); }
function totp_code(string $geheimnis, int $schritt): string {
  $h = hash_hmac('sha1', pack('J', $schritt), b32_dekodieren($geheimnis), true);
  $o = ord($h[19]) & 0x0f;
  $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
  return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
}
// Liefert den Zeitschritt des passenden Codes (±30 s Toleranz) oder null.
// Schritte bis einschließlich $letzter sind schon verbraucht (kein zweites Mal).
function totp_pruefen(string $geheimnis, string $code, int $letzter = 0): ?int {
  $code = preg_replace('/\s+/', '', $code);
  if (!preg_match('/^\d{6}$/', $code)) return null;
  $t = intdiv(time(), 30);
  for ($d = -1; $d <= 1; $d++) {
    $s = $t + $d;
    if ($s <= $letzter) continue;
    if (hash_equals(totp_code($geheimnis, $s), $code)) return $s;
  }
  return null;
}
function totp_uri(string $geheimnis, string $konto): string {
  $aussteller = (string)cfg('aussteller', 'LV-Module');
  return 'otpauth://totp/' . rawurlencode($aussteller . ':' . $konto) . '?secret=' . $geheimnis
       . '&issuer=' . rawurlencode($aussteller) . '&algorithm=SHA1&digits=6&period=30';
}
