#!/usr/bin/env bash
# Legt einen Ordner in einen eigenen Zweig, der nur Dateien enthält und mit dem Rest des Repositorys nichts zu tun hat.
#
#   [PROBE=ja] werkzeuge/ablegen.sh ORDNER ZWEIG "Commit-Text"      PROBE: alles außer dem Hochladen
#
# Dateien, die im Ordner fehlen, bleiben im Zweig liegen: Frühere Spielzeiten verschwinden nicht. PNG zählen nicht als Änderung,
# weil jeder neue Chrome sie ein wenig anders speichert. Ohne Änderung gibt es keinen Commit.
set -euo pipefail
ordner=$(realpath "$1") zweig=$2 text=$3
platz=$(mktemp -d)
if git fetch -q --depth 1 origin "$zweig" 2>/dev/null; then
	git worktree add -q --detach "$platz" FETCH_HEAD
else
	git worktree add -q --orphan -b "$zweig-neu" "$platz"
fi
cp -R "$ordner/." "$platz/"
cd "$platz"
git add -A
if git rev-parse -q --verify HEAD >/dev/null && git diff --cached --quiet -- . ':(exclude)*.png'; then
	echo 'Nichts Neues.'
	exit 0
fi
git -c user.name='github-actions[bot]' -c user.email='41898282+github-actions[bot]@users.noreply.github.com' commit -q -m "$text"
if [ -n "${PROBE:-}" ]; then
	git show --stat --format='Nur eine Probe, nicht hochgeladen: %s' HEAD
	exit 0
fi
git push -q origin "HEAD:refs/heads/$zweig"
echo "Abgelegt im Zweig $zweig: $text"
