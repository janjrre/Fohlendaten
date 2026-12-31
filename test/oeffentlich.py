"""Das Repository ist öffentlich. Dieser Test sucht, was hier nicht hineingehört, und prüft nebenbei die Versionsnummern.

Aufruf: python3 -I test/oeffentlich.py [Ausgangspunkt]
Mit einem Ausgangspunkt, zum Beispiel origin/main, sieht er auch die Namen und Adressen in den Commits danach nach.
Ausgegeben werden nur Datei und Zeile, nie der Fund selbst: Auch die Protokolle auf GitHub kann jeder lesen.
"""
import re, subprocess, sys

git = lambda *a: subprocess.run(('git', *a), capture_output=True, text=True, check=True).stdout
fehler = []

# Mailadressen nur, wenn sie erfunden sind oder zu niemandem führen.
MAIL = re.compile(r'[\w.+-]+@((?:[\w-]+\.)+[a-z]{2,})\b', re.I)
MAIL_GUT = re.compile(r'(^|\.)(example\.(com|net|org|de)|example|invalid|test|localhost|noreply\.github\.com|fohlendaten\.de)$|beispiel', re.I)
VERBOTEN = (
    ('Vorschaulink', re.compile(r'fd_(vorschau|gast)=[0-9A-Za-z]{16,}')),
    ('Schlüssel eines Dienstes', re.compile(r'xkeysib-[0-9a-f]{16}|xsmtpsib-[0-9a-f]{16}|gh[pousr]_\w{20}|github_pat_\w{20}|sk-ant-\w{8}|AKIA[0-9A-Z]{16}|AIza[\w-]{30}')),
    ('Privater Schlüssel', re.compile(r'-----BEGIN [A-Z ]*PRIVATE KEY-----')),
    ('Interner Link', re.compile(r'claude\.ai/(code|artifact|chat|share)/|/mnt/project-files')),
)
# Entwürfe erkennt man an den Blöcken von WordPress. Nur die erfundenen Texte der Testwebsite dürfen welche haben.
ENTWURF = re.compile(r'<!-- wp:(paragraph|heading|dcw/|list|table|quote|group|html)')
ENTWURF_GUT = ('test/', 'theme/', 'plugin/', 'werkzeuge/')

for name in git('ls-files', '-z').split('\0'):
    if not name:
        continue
    if re.search(r'\.(docx?|pdf|xlsx?|eml|sql|gz|log|env|pem|key|p12)$|(^|/)wp-config\.php$', name, re.I):
        fehler.append(f'{name}: Diese Art Datei gehört nicht hierher')
        continue
    try:
        text = open(name, encoding='utf-8').read()
    except (UnicodeDecodeError, IsADirectoryError, FileNotFoundError):
        continue
    if name == 'test/oeffentlich.py':
        continue
    for nr, zeile in enumerate(text.split('\n'), 1):
        for was, muster in VERBOTEN:
            if muster.search(zeile):
                fehler.append(f'{name}:{nr}: {was}')
        if any(not MAIL_GUT.search(m[1]) for m in MAIL.finditer(zeile)) and not name.endswith(('.json', '.svg')):
            fehler.append(f'{name}:{nr}: Mailadresse, die es geben könnte')
        if ENTWURF.search(zeile) and not name.startswith(ENTWURF_GUT):
            fehler.append(f'{name}:{nr}: Sieht nach dem Text eines Beitrags aus')

if len(sys.argv) > 1:
    for zeile in git('log', '--format=%h%x09%ae%x09%ce', f'{sys.argv[1]}..HEAD').splitlines():
        nr, *adressen = zeile.split('\t')
        if any(not re.search(r'@users\.noreply\.github\.com$|^noreply@(github|anthropic)\.com$', a) for a in adressen):
            fehler.append(f'Commit {nr}: Name oder Adresse einer Person. Vor dem Push mit neutralem Absender neu anlegen')

lies = lambda n: open(n, encoding='utf-8').read()
nimm = lambda muster, text: (re.search(muster, text, re.M) or [None, 'fehlt'])[1]
for kopf, muster, code, konstante in (
    ('theme/datencheck-theme/style.css', r'^\s*Version:\s*(\S+)', 'theme/datencheck-theme/functions.php', 'DCT_VERSION'),
    ('plugin/datencheck-werkzeuge/datencheck-werkzeuge.php', r'^ \* Version:\s*(\S+)', 'plugin/datencheck-werkzeuge/datencheck-werkzeuge.php', 'DCW_VERSION'),
    ('plugin/fohlendaten-postfach/fohlendaten-postfach.php', r'^ \* Version:\s*(\S+)', 'plugin/fohlendaten-postfach/fohlendaten-postfach.php', 'FDP_VERSION'),
):
    a, b = nimm(muster, lies(kopf)), nimm(konstante + r"'?\s*(?:,|=)\s*'([^']+)'", lies(code))
    if a != b:
        fehler.append(f'{kopf}: Version {a}, aber {konstante} ist {b}')

print('\n'.join('FEHLER ' + f for f in fehler) or 'Nichts Privates gefunden, Versionen stimmen')
sys.exit(bool(fehler))
