#!/usr/bin/env bash
# Liest den ganzen PHP-Code, ohne ihn auszuführen, und meldet Fehler, die ein Test nur mit Glück trifft.
# Aufruf: werkzeuge/analyse/analyse.sh [Ordner für die Werkzeuge]
# Meldet die Analyse etwas, das wirklich in Ordnung ist: mit BEKANNT=1 aufrufen, dann landet es in bekannt.neon.
set -euo pipefail
HIER="$(cd "$(dirname "$0")" && pwd)"
ORDNER="${1:-${TMPDIR:-/tmp}/fohlendaten-analyse}"
mkdir -p "$ORDNER"
# Feste Fassung, denn 2.4.1 stürzt an inc/schal.php ab.
cat > "$ORDNER/composer.json" <<'JSON'
{ "require": { "phpstan/phpstan": "2.3.7", "szepeviktor/phpstan-wordpress": "^2.0" } }
JSON
composer update --working-dir="$ORDNER" --quiet --no-interaction --no-progress
{
	echo "includes:"
	echo "	- $ORDNER/vendor/szepeviktor/phpstan-wordpress/extension.neon"
	echo "	- $HIER/regeln.neon"
	[ -n "${BEKANNT:-}" ] || echo "	- $HIER/bekannt.neon"
} > "$ORDNER/alles.neon"
"$ORDNER/vendor/bin/phpstan" analyse -c "$ORDNER/alles.neon" --memory-limit=2G --no-progress ${BEKANNT:+--generate-baseline="$HIER/bekannt.neon" --allow-empty-baseline}
