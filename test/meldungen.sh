#!/usr/bin/env bash
# Hat PHP beim Ausliefern der Testwebsite etwas gemeldet? Zeigt alles und scheitert, wenn es aus Theme oder Plugins kommt.
# Aufruf: WEBSITE=<Ordner> test/meldungen.sh
set -euo pipefail
datei="${WEBSITE:?Ordner fehlt}/wp-content/debug.log"
[ -s "$datei" ] || { echo 'Keine PHP-Meldungen'; exit 0; }
sort "$datei" | sed 's/^\[[^]]*\] //' | sort | uniq -c | sort -rn | head -50
if grep -qE 'datencheck-|fohlendaten-' "$datei"; then exit 1; fi
