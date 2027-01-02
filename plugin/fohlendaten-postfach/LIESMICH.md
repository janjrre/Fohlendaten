# Fohlendaten Postfach

E-Mails des Blogs direkt in WordPress lesen, suchen, beantworten, weiterleiten und schreiben, mit Anhängen.

## Einrichten

1. Plugins → Installieren → Plugin hochladen → ZIP wählen → aktivieren.
2. Links im Menü auf **Postfach** klicken.
3. Adresse und Passwort des Postfachs eintragen und auf **Postfach verbinden** klicken. Gemeint ist das Passwort des Postfachs selbst, nicht das des Kundenkontos beim Hoster.

Das Plugin sucht den passenden verschlüsselten Weg zum Mailserver selbst. Klappt er nicht, steht unter Einstellungen → Mailserver, welche Ports der Webserver erreicht.

## Was es mit den Daten macht

- Die Mails bleiben beim Mailanbieter. Das Plugin holt sie beim Öffnen und speichert keine davon in WordPress, auch nicht zwischendurch.
- Adresse und Passwort liegen verschlüsselt in der Datenbank. Der Schlüssel entsteht aus den Sicherheitswerten in der `wp-config.php`. Ändern sich diese Werte oder das WordPress-Passwort des Besitzers, muss das Postfach-Passwort neu eingegeben werden. So hilft es niemandem, das WordPress-Passwort des Besitzers zurückzusetzen.
- Lesen kann nur das Konto, das das Postfach eingerichtet hat, und nur angemeldet im Browser. Andere Administratoren, Anwendungspasswörter und KI-Zugänge (MCP) kommen nicht hinein. Es gibt keine REST-Route und keinen WP-CLI-Befehl.
- Eine Ausnahme ist der Newsletter in den Datencheck-Werkzeugen. Er verschickt Mails über dieses Postfach und sieht einmal am Tag nach, welche davon zurückkamen. Dafür liest er von neuen Mails nur Absender und Art und öffnet allein Fehlermeldungen von Mailservern. Was zu einem Newsletter gehört, markiert er als gelesen. Er löscht nichts.
- Offen in der Datenbank stehen nur die Zahl der ungelesenen Mails, das Ergebnis der Port-Prüfung und je verschickter Mail eine Prüfsumme gegen doppeltes Senden. Die Prüfsummen verraten nichts über den Inhalt und werden nach einem Tag beim nächsten Senden gelöscht.

Grenze: Wer Dateien auf dem Webserver ändern kann, kann auch dieses Plugin verändern. Das gilt für jedes WordPress-Plugin.

## Schutz vor bösartigen Mails

- HTML wird gesäubert und in einem Rahmen ohne Skripte angezeigt.
- Bilder aus dem Internet bleiben aus, bis man auf „Bilder laden“ klickt. So sieht der Absender nicht, ob und wann die Mail geöffnet wurde.
- Anhänge werden nur heruntergeladen und nie im Browser geöffnet.

## Was es nicht kann

Entwürfe speichern, Mails mit Schriftarten und Farben schreiben, mehrere Postfächer.

## Testen

```bash
sudo test/postfach/aufbau.sh /tmp/postfach    # WordPress, IMAP- und SMTP-Testserver, erfundene Mails
php test/postfach/einheiten.php /tmp/postfach # prüft einzelne Bausteine
php -d openssl.cafile=/tmp/postfach/tls/ca.pem test/postfach/newsletter.php /tmp/postfach # Newsletter von der Anmeldung bis zur Abmeldung
node test/postfach/pruefen.mjs /tmp/postfach  # bedient das Postfach im Browser und prüft das Ergebnis
```

Gebraucht werden PHP, Dovecot, Python mit `aiosmtpd` und Playwright.
