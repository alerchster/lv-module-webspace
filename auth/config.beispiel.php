<?php
// LV-Module – Einstellungen. Diese Datei ist über das Web nicht abrufbar (auth\.htaccess).
// Nach dem Hochladen: Einrichtungskennwort, Absender und SMTP-Zugang eintragen.
return [
  // Einmaliges Kennwort, um beim ersten Aufruf den Administrator anzulegen
  'einrichtungskennwort' => 'BITTE-AENDERN',

  // Zufälliger Schlüssel (verschlüsselt die Authenticator-Geheimnisse). Nach der Einrichtung NICHT mehr ändern.
  'geheimnis' => '' /* BITTE SETZEN: mindestens 32 zufällige Zeichen, danach NIE mehr ändern (verschlüsselt die Authenticator-Schlüssel) */,

  // Name, der im Microsoft Authenticator beim Konto steht
  'aussteller' => 'LV-Module',

  // Adresse der Seite, z. B. 'https://www.meine-domain.at/lv/'. Leer = automatisch.
  'basis_url' => '',

  // Mailversand (easyname: Postfach im Kundenmenü anlegen)
  'mail_von'        => '',               // z. B. 'lv-module@meine-domain.at'
  'mail_von_name'   => 'LV-Module',
  'smtp_host'       => 'smtp.easyname.com',
  'smtp_port'       => 465,
  'smtp_sicherheit' => 'ssl',            // ssl (Port 465) | starttls (Port 587)
  'smtp_benutzer'   => '',               // Postfach-Benutzername laut easyname
  'smtp_passwort'   => '',

  // Sicherheit
  'nur_https'     => true,   // nur über HTTPS
  'leerlauf_min'  => 60,     // Abmeldung nach Minuten ohne Aktivität
  'max_stunden'   => 12,     // spätestens nach so vielen Stunden neu anmelden
  'fehlversuche'  => 5,      // danach 15 Minuten Sperre
  'ip_limit'      => 30,     // Fehlversuche je Anschluss in 15 Minuten

  // Organisationen
  'org_max_benutzer' => 10, // Höchstzahl der Benutzer für neu beantragte Organisationen (je Organisation im Admin-Bereich änderbar; 0 = unbegrenzt)
];
