#!/usr/bin/env bash
# Meldet auf GitHub, wenn eine der regelmäßigen Prüfungen etwas findet. Läuft nur auf GitHub.
#
#   werkzeuge/melden.sh "Titel" bericht.md gut|schlecht
#
# schlecht: legt einen Eintrag unter „Issues“ an, den GitHub per Mail zustellt. Gibt es ihn schon, wird nur sein Text
#           aktuell gehalten, ohne neue Mail.
# gut:      schließt den Eintrag wieder.
#
# Das Repository ist öffentlich: In den Bericht gehört nur, was auch auf der Website zu sehen ist.
set -euo pipefail
titel=$1 bericht=$2 ergebnis=$3
wo="repos/$GITHUB_REPOSITORY/issues"
lauf="$GITHUB_SERVER_URL/$GITHUB_REPOSITORY/actions/runs/$GITHUB_RUN_ID"

nummer=$(gh api "$wo?state=open&creator=github-actions%5Bbot%5D&per_page=100" | TITEL=$titel jq -r 'map(select(.title == env.TITEL and .pull_request == null))[0].number // empty')

if [ "$ergebnis" = gut ]; then
	[ -n "$nummer" ] || exit 0
	gh api "$wo/$nummer/comments" -f body="Wieder in Ordnung. [Letzte Prüfung]($lauf)" --silent
	gh api -X PATCH "$wo/$nummer" -f state=closed --silent
	echo "Eintrag $nummer geschlossen."
	exit 0
fi

text=$(head -c 20000 "$bericht"; printf '\n\n[Zum Lauf](%s). Dieser Eintrag schließt sich von selbst, sobald alles wieder stimmt.\n' "$lauf")
if [ -n "$nummer" ]; then
	gh api -X PATCH "$wo/$nummer" -f body="$text" --silent
	echo "Eintrag $nummer aktualisiert."
else
	gh api "$wo" -f title="$titel" -f body="$text" -f "assignees[]=$GITHUB_REPOSITORY_OWNER" --jq '"Eintrag \(.number) angelegt."'
fi
