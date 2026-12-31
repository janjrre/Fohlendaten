#!/usr/bin/env bash
# Baut eine Testwebsite aus WordPress, SQLite, dem Theme und dem Plugin und füllt sie mit erfundenen Texten.
# Aufruf: test/aufbau.sh <ordner> [adresse]
set -euo pipefail
HIER="$(cd "$(dirname "$0")/.." && pwd)"
ZIEL="${1:?Ordner fehlt}"
ADRESSE="${2:-http://127.0.0.1:8099}"
mkdir -p "$ZIEL" && cd "$ZIEL"
curl -fsSL --retry 3 https://wordpress.org/latest.zip -o /tmp/wp.zip
curl -fsSL --retry 3 https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip -o /tmp/sqlite.zip
unzip -q -o /tmp/wp.zip && cp -R wordpress/. . && rm -rf wordpress
unzip -q -o /tmp/sqlite.zip -d wp-content/plugins
sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$ZIEL/wp-content/plugins/sqlite-database-integration#" -e "s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" wp-content/plugins/sqlite-database-integration/db.copy > wp-content/db.php
mkdir -p wp-content/mu-plugins wp-content/uploads
cp -R "$HIER/theme/datencheck-theme" wp-content/themes/
# Geprüft wird, was später ausgeliefert wird: die kleinen Stildateien, nicht style.css.
python3 "$HIER/werkzeuge/stil.py" "$HIER/theme/datencheck-theme/style.css" wp-content/themes/datencheck-theme/stil.css
for p in "$HIER"/plugin/*/; do n="$(basename "$p")"; rm -rf "wp-content/plugins/$n"; cp -R "${p%/}" wp-content/plugins/; done
cp "$HIER"/test/mu/*.php wp-content/mu-plugins/
# Die Bilder zu den Fotos liegen in einem eigenen Zweig. fotos.json kommt mit, damit beides zusammenpasst.
[ -n "$(ls wp-content/plugins/fohlendaten-fotos/bilder 2>/dev/null)" ] || curl -fsSL --retry 3 "https://codeload.github.com/${GITHUB_REPOSITORY:-janjrre/Fohlendaten}/tar.gz/refs/heads/fotos" | tar xz --strip-components=1 -C wp-content/plugins/fohlendaten-fotos --exclude='*/README.md'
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
define( 'WP_HOME', '$ADRESSE' );
define( 'WP_SITEURL', '$ADRESSE' );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
PHP
php "$HIER/test/inhalt.php" "$ZIEL"
