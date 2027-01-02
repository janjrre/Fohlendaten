#!/usr/bin/env bash
# Nimmt die gerade beendete Spielzeit in alle Dateien unter theme/datencheck-theme/daten auf. Einmal im Juni.
#   werkzeuge/saisonende.sh quellordner [jahr]      jahr = das, in dem die Spielzeit begonnen hat, sonst das vorige
# Der Quellordner enthält die Seiten von RSSSF (66.html bis 08.html), germany.csv von engsoccerdata, liga/ und oldb/ mit den
# Spielzeiten und Tabellen von OpenLigaDB und zwei CSV-Dateien für 1995 bis 2007.
# Fehlt darin die neue Spielzeit, wird sie geladen. Jeder Schritt rechnet alles neu und bricht ab, wenn zwei Quellen sich widersprechen.
set -euo pipefail
q=$(cd "${1:?Quellordner fehlt}" && pwd); jahr=${2:-$(( $(date +%Y) - 1 ))}
cd "$(dirname "$0")/.."; w=$PWD/werkzeuge; daten=$PWD/theme/datencheck-theme/daten; aus=$(mktemp -d); trap 'rm -rf "$aus"' EXIT
holen() { [ -s "$2" ] || { curl -fsS --retry 3 -A Fohlendaten -o "$2.neu" "$1" && mv "$2.neu" "$2"; }; }
mkdir -p "$q/liga" "$q/oldb"
holen "https://api.openligadb.de/getmatchdata/bl1/$jahr" "$q/liga/$jahr.json"
[ -s "$q/oldb/spiele-$jahr.json" ] || cp "$q/liga/$jahr.json" "$q/oldb/spiele-$jahr.json"
holen "https://api.openligadb.de/getbltable/bl1/$jahr" "$q/oldb/tabelle-$jahr.json"
schritt() { echo "== $1"; shift; "$@" > "$aus/protokoll.txt" 2>&1 || { tail -20 "$aus/protokoll.txt"; exit 1; }; tail -n "${ZEILEN:-1}" "$aus/protokoll.txt" | cut -c1-200; }
schritt 'Ligaspiele bis 2008'            python3 "$w/alle_spiele.py" "$q" "$aus"
ZEILEN=0 schritt 'Ligaspiele seit 2008'  python3 "$w/spiele_ausgabe.py" "$q" "$aus/alle_1965_2007.json" "$daten" "$aus/gladbach-ligaspiele.csv"
schritt 'Plätze der Gegner'              python3 "$w/papier.py" "$q" "$aus/alle_1965_2007.json" "$daten"
ZEILEN=0 schritt 'Abschlusstabellen'     python3 "$w/tabellen.py" "$q" "$daten"
schritt 'Spielzettel und Torschützen'    php "$w/spielzettel.php" "$q/liga"
schritt 'Torschützen im Archiv'          python3 "$w/archiv_schuetzen.py" "$daten"
schritt 'Torschützen in der Liste'       python3 "$w/liste.py" "$daten/alle-spiele.json" "$aus/gladbach-ligaspiele.csv"
ZEILEN=0 schritt 'Punkte je Spieltag'    python3 "$w/spielzeiten.py" "$q/oldb" "$jahr"
ZEILEN=0 schritt 'Punkte vor 2008'       python3 -I "$w/frueher.py" "$q/punkte-je-spiel-1995-2007.csv" "$q/abstiegskampf-saisons.csv"
schritt 'Probe der Prognose (dauert)'    php "$w/prognose.php" "$q/liga"
schritt 'Alle Bundesligaspiele'          python3 "$w/chancen.py" "$q" "$aus"
schritt 'Chancen vor jedem Spiel'        php "$w/chancen.php" "$aus/liga.json"
ZEILEN=0 schritt 'Probe des Tippspiels'  php "$w/tippprobe.php" "$q/liga"
cp "$aus/gladbach-ligaspiele.csv" "$q/"
echo "== Geändert:"; git status --short -- "$daten" || true
echo 'Rückennummern: Kader der Spielzeit aus der Wikipedia sichern, dann python3 -I werkzeuge/nummern.py ordner (steht dort oben).'
echo 'Danach: php -d memory_limit=768M werkzeuge/vompunkt.php website und werkzeuge/pfeifen.php website, werkzeuge/gegenspieler.php website und die genannten Namen in daten/gegenspieler.json ausschreiben, für neue Spieler die Orte in werkzeuge/geburtsorte.json und dann python3 werkzeuge/geburtsorte.py, php test/theme.php website, die Seiten Spielzeiten, Spielarchiv, Trainer, Überraschungen und Jedes Spiel ansehen, Version hochzählen.'
