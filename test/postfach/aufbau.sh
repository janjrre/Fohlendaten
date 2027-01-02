#!/usr/bin/env bash
# Baut eine Testwebsite mit dem Postfach-Plugin und einen eigenen kleinen Mailserver mit erfundenen Mails.
# Aufruf: test/postfach/aufbau.sh <ordner> [port]   (braucht Root-Rechte für Dovecot)
# Danach: Website auf http://127.0.0.1:<port>, IMAP auf 11993 (voller Umfang) und 12993 (nur das Nötigste), SMTP auf 11465.
set -euo pipefail
HIER="$(cd "$(dirname "$0")/../.." && pwd)"
ZIEL="${1:?Ordner fehlt}"
PORT="${2:-8098}"
mkdir -p "$ZIEL"/{web,mail,tls,run1,run2,lager} && ZIEL="$(cd "$ZIEL" && pwd)"

# Eigene Zertifizierungsstelle, damit die Verschlüsselung wie im Ernstfall geprüft wird.
cd "$ZIEL/tls"
openssl req -x509 -newkey rsa:2048 -nodes -days 30 -subj "/CN=Test-CA" -addext "keyUsage=critical,keyCertSign,cRLSign" -keyout ca.key -out ca.pem 2>/dev/null
openssl req -newkey rsa:2048 -nodes -subj "/CN=localhost" -keyout server.key -out server.csr 2>/dev/null
openssl x509 -req -in server.csr -CA ca.pem -CAkey ca.key -CAcreateserial -days 30 -extfile <(printf "subjectAltName=DNS:localhost\nkeyUsage=digitalSignature,keyEncipherment\nextendedKeyUsage=serverAuth\nauthorityKeyIdentifier=keyid\n") -out server.pem 2>/dev/null

# WordPress mit SQLite
cd "$ZIEL/web"
[ -f "$ZIEL/lager/wp.zip" ] || curl -fsSL --retry 3 https://de.wordpress.org/latest-de_DE.zip -o "$ZIEL/lager/wp.zip"
[ -f "$ZIEL/lager/sqlite.zip" ] || curl -fsSL --retry 3 https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip -o "$ZIEL/lager/sqlite.zip"
unzip -q -o "$ZIEL/lager/wp.zip" && cp -R wordpress/. . && rm -rf wordpress
unzip -q -o "$ZIEL/lager/sqlite.zip" -d wp-content/plugins
sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$ZIEL/web/wp-content/plugins/sqlite-database-integration#" -e "s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" wp-content/plugins/sqlite-database-integration/db.copy > wp-content/db.php
mkdir -p wp-content/mu-plugins
ln -sfn "$HIER/plugin/fohlendaten-postfach" wp-content/plugins/fohlendaten-postfach
[ -d "$HIER/plugin/datencheck-werkzeuge" ] && ln -sfn "$HIER/plugin/datencheck-werkzeuge" wp-content/plugins/datencheck-werkzeuge
[ -d "$HIER/theme/datencheck-theme" ] && ln -sfn "$HIER/theme/datencheck-theme" wp-content/themes/datencheck-theme # Für die Seiten hinter den Links im Newsletter
cp "$HIER/test/postfach/wege.php" wp-content/mu-plugins/
cat > wp-config.php <<PHP
<?php
foreach ( array( 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_HOST' ) as \$k ) { define( \$k, 'x' ); }
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
\$table_prefix = 'wp_';
foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ) as \$k ) { define( \$k, 'nur-fuer-tests-' . \$k ); }
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'DISABLE_WP_CRON', true );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'WP_HOME', 'http://127.0.0.1:$PORT' );
define( 'WP_SITEURL', 'http://127.0.0.1:$PORT' );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
PHP
php "$HIER/test/postfach/einrichten.php" "$ZIEL/web"

# Zwei Mailserver auf demselben Postfach: einer kann alles, einer nur das Nötigste.
id fdpmail >/dev/null 2>&1 || useradd -r -M -s /usr/sbin/nologin fdpmail
chown -R fdpmail "$ZIEL/mail"
printf 'kontakt@example.org:{PLAIN.b64}%s\n' "$(printf '%s' 'geheim "ä" \ 1' | base64)" > "$ZIEL/zugang" # Leerzeichen, Umlaut und Sonderzeichen mit Absicht
dovecot_an() { # Nummer, Port, Zusatz
	cat > "$ZIEL/dovecot$1.conf" <<CONF
base_dir = $ZIEL/run$1
log_path = $ZIEL/dovecot$1.log
protocols = imap
listen = 127.0.0.1
ssl = required
ssl_cert = <$ZIEL/tls/server.pem
ssl_key = <$ZIEL/tls/server.key
mail_location = maildir:$ZIEL/mail/%u
mail_uid = fdpmail
mail_gid = nogroup
first_valid_uid = 1
auth_mechanisms = plain login
passdb {
  driver = passwd-file
  args = $ZIEL/zugang
}
userdb {
  driver = static
  args = uid=fdpmail gid=nogroup home=$ZIEL/mail/%u
}
service imap-login {
  inet_listener imap { 
    port = $(($2 - 850))
  }
  inet_listener imaps { 
    port = $2
    ssl = yes
  }
}
namespace inbox {
  inbox = yes
  separator = /
$3
}
CONF
}
ROLLEN='  mailbox "Gesendete Objekte" { 
    special_use = \Sent
    auto = create
  }
  mailbox "Entwürfe" { 
    special_use = \Drafts
    auto = create
  }
  mailbox "Papierkorb" { 
    special_use = \Trash
    auto = create
  }
  mailbox "Spam" { 
    special_use = \Junk
    auto = create
  }'
dovecot_an 1 11993 "$ROLLEN"
dovecot_an 2 12993 ""
echo 'imap_capability = IMAP4rev1' >> "$ZIEL/dovecot2.conf"
for n in 1 2; do dovecot -c "$ZIEL/dovecot$n.conf" stop 2>/dev/null || true; dovecot -c "$ZIEL/dovecot$n.conf"; done

pkill -f "[s]mtp_attrappe.py" || true
nohup python3 "$HIER/test/postfach/smtp_attrappe.py" "$ZIEL" > "$ZIEL/smtp.log" 2>&1 &
sleep 1
python3 "$HIER/test/postfach/mails.py" "$ZIEL/tls/ca.pem"

pkill -f "^php .*-S 127.0.0.1:$PORT" || true
cd "$ZIEL/web"
PHP_CLI_SERVER_WORKERS=4 nohup php -d openssl.cafile="$ZIEL/tls/ca.pem" -d upload_max_filesize=64M -d post_max_size=24M -S "127.0.0.1:$PORT" > "$ZIEL/php.log" 2>&1 &
sleep 1
curl -fsS "http://127.0.0.1:$PORT/wp-login.php" -o /dev/null && echo "Testwebsite steht."
