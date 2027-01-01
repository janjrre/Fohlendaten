#!/usr/bin/env python3
"""Sieht einmal am Tag von außen nach, ob fohlendaten.de läuft und ob die Zahlen stimmen. Ändert nichts, braucht keinen Zugang.

python3 -I werkzeuge/website.py [--kurz]     --kurz: nur, ob die Website antwortet

Scheitert (Rückgabe 1), wenn etwas nicht stimmt. Die Ausgabe ist Markdown und landet auf GitHub, wo sie jeder lesen kann:
Hier steht deshalb nie etwas, das nicht auch auf der Website selbst zu sehen wäre.
Vor dem Start am 6. Januar 2027 prüft er nur die Hinweisseite und dass dahinter nichts zu sehen ist.
Zum Ausprobieren davor: VORSCHAU=… in der Umgebung, nie in einer Datei hier.
"""
import html, http.cookiejar, json, os, re, socket, ssl, sys, time, urllib.error, urllib.parse, urllib.request
from collections import Counter
from datetime import datetime, timedelta, timezone
from xml.etree import ElementTree
from zoneinfo import ZoneInfo

HOST = 'fohlendaten.de'
WEB = os.environ.get('WEB', 'https://' + HOST).rstrip('/')  # WEB=http://127.0.0.1:8098 prüft eine Testwebsite wie nach dem Start
BERLIN = ZoneInfo('Europe/Berlin')
START = datetime(2027, 1, 6, 18, 0, tzinfo=BERLIN)
GLADBACH = 87  # bei OpenLigaDB
LIGA = 'https://api.openligadb.de/'
KURZ = '--kurz' in sys.argv
VORSCHAU = os.environ.get('VORSCHAU', '')
jetzt = datetime.now(timezone.utc)
TEST = 'WEB' in os.environ or bool(VORSCHAU)
offen = jetzt >= START + timedelta(minutes=30) or TEST

fehler, hinweise, stoerungen, gut = [], [], [], []


class Stehenbleiben(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a):
        return None


kekse = http.cookiejar.CookieJar()
folgt = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(kekse))
bleibt = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(kekse), Stehenbleiben())


def hol(url, oeffner=folgt, versuche=3, erlaubt=(200,), frisch=False):
    """Antwort als (Status, Text, Kopf, Sekunden). Status 0: gar keine Antwort. Fasst nach, denn eine einzelne Störung ist keine Meldung wert.
    frisch: am Zwischenspeicher vorbei, den es nur für Besucher ohne Cookies gibt (inc/speicher.php im Plugin)."""
    for n in range(versuche):
        if n:
            time.sleep(0 if TEST else 20 * n)
        t = time.time()
        try:
            r = oeffner.open(urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0 (Fohlendaten-Check)', 'Accept': '*/*', **({'Cookie': 'pruefung=1'} if frisch and not VORSCHAU else {})}), timeout=40)
            aus = r.status, r.read().decode('utf-8', 'replace'), r.headers, time.time() - t
        except urllib.error.HTTPError as e:
            aus = e.code, e.read().decode('utf-8', 'replace'), e.headers, time.time() - t
        except (OSError, ValueError) as e:
            aus = 0, type(e).__name__, {}, time.time() - t
        if aus[0] in erlaubt:
            break
        # Wer hat abgelehnt: WordPress, Apache oder die Schutzfunktion von IONOS? Das steht in den Kopfzeilen. Nie die ganze Adresse, sie könnte den Vorschaulink enthalten.
        if versuche > 1 and (aus[0] in (0, 403, 429) or aus[0] >= 500):
            ziel = urllib.parse.urlsplit(url)
            zeilen = [f'{k}: {v[:80]}' for k, v in aus[2].items() if re.match(r'(?i)(server|date|via|retry-after|content-type|x-ws-.*)$', k)]
            ueberschrift = re.search(r'(?is)<title>(.{1,100}?)</title>', aus[1]) if aus[0] else None
            stoerungen.append(f"{ziel.netloc}{ziel.path} antwortet mit {aus[0] or aus[1]}" + (f' („{lesbar(ueberschrift[1]).strip()}“)' if ueberschrift else '') + f", Versuch {n + 1} von {versuche}" + (f". `{' · '.join(zeilen)}`" if zeilen else ''))
    return aus


def lesbar(t):
    t = re.sub(r'(?is)<(script|style|noscript|template)\b.*?</\1>', ' ', t)
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', t)))


def verein(x):
    """Namen kommen von OpenLigaDB, dort kann jeder schreiben. Nur Buchstaben, Ziffern, Punkt und Strich in die Meldung."""
    return re.sub(r'[^\w .\-]', '', x['shortName'] or x['teamName'] or '?')[:40]


def pruefe(name, bedingung, sonst):
    (gut if bedingung else fehler).append(name if bedingung else f'{name}: {sonst}')
    return bedingung


def zertifikat():
    try:
        with socket.create_connection((HOST, 443), timeout=20) as s, ssl.create_default_context().wrap_socket(s, server_hostname=HOST) as z:
            bis = datetime.fromtimestamp(ssl.cert_time_to_seconds(z.getpeercert()['notAfter']), timezone.utc)
    except OSError as e:
        return fehler.append(f'Zertifikat: ungültig oder keine Verbindung ({type(e).__name__})')
    tage = (bis - jetzt).days
    pruefe('Zertifikat', tage > 10, f'läuft in {tage} Tagen ab, bei IONOS erneuern')


def verschlossen():
    """Was Fremde nicht sehen sollen."""
    for weg in ('/wp-json/wp/v2/users', '/wp-content/debug.log', '/.git/config', '/wp-config.php.bak'):
        s, t, _, _ = hol(WEB + weg, versuche=1)
        pruefe(f'Verschlossen {weg}', s != 200 or 'Seite nicht gefunden' in t, 'lässt sich öffnen')


def zahlen():
    """Tabelle und Spielplan auf der Website gegen OpenLigaDB."""
    jahr = jetzt.astimezone(BERLIN).year - (jetzt.astimezone(BERLIN).month < 7)
    antworten = {weg: hol(LIGA + weg) for weg in (f'getbltable/bl1/{jahr}', f'getmatchdata/bl1/{jahr}', f'getmatchdata/dfb/{jahr}')}
    if any(a[0] != 200 for a in antworten.values()):
        return hinweise.append('OpenLigaDB antwortet nicht, die Zahlen sind heute nicht verglichen.')
    tabelle, liga, pokal = (json.loads(a[1]) for a in antworten.values())
    anpfiff = lambda m: datetime.fromisoformat(m['matchDateTimeUTC'].replace('Z', '+00:00'))
    # Die Website holt jede Stunde neu. Kurz nach einem Spiel darf sie hinterherhinken.
    if any(timedelta(0) < jetzt - anpfiff(m) < timedelta(hours=5) for m in liga):
        hinweise.append('Gerade wird gespielt oder wurde eben noch, die Tabelle ist deshalb nicht verglichen.')
    elif any(x['teamInfoId'] == GLADBACH for x in tabelle) and tabelle[0]['matches']:
        s, t, _, _ = hol(WEB + '/saison/', frisch=True)
        zeilen = [[lesbar(z).strip() for z in re.findall(r'(?s)<t[dh][^>]*>(.*?)</t[dh]>', r)] for r in re.findall(r'(?s)<tr[^>]*>(.*?)</tr>', (re.search(r'(?s)<table class="tabelle[^>]*>.*?</table>', t) or [''])[0])]
        zeilen = [z for z in zeilen if len(z) == 6 and z[0].isdigit()]
        ist = Counter((int(z[2]), z[3], int(z[5])) for z in zeilen)
        soll = Counter((x['matches'], f"{x['goals']}:{x['opponentGoals']}", x['points']) for x in tabelle)
        if pruefe('Tabelle vollständig', len(zeilen) == len(tabelle), f'{len(zeilen)} statt {len(tabelle)} Vereine auf /saison/ (Antwort {s})'):
            pruefe('Tabelle wie bei OpenLigaDB', ist == soll, f'bei {sum((soll - ist).values())} von {len(tabelle)} Vereinen weicht die Website ab')
            wir = next((i for i, x in enumerate(tabelle, 1) if x['teamInfoId'] == GLADBACH), 0)
            dort = next((int(z[0]) for z in zeilen if 'Gladbach' in z[1]), 0)
            pruefe('Gladbachs Platz', wir == dort, f'Website {dort}, OpenLigaDB {wir}')
        # Rechnet die Quelle selbst richtig? Einmal aus den Ergebnissen nachzählen.
        konto = {}
        for m in liga:
            ende = next((r for r in m['matchResults'] if r['resultTypeID'] == 2), None)
            if not m['matchIsFinished'] or not ende:
                continue
            a, b = ende['pointsTeam1'], ende['pointsTeam2']
            for wer, ihre, deren in ((m['team1']['teamId'], a, b), (m['team2']['teamId'], b, a)):
                k = konto.setdefault(wer, [0, 0, 0, 0])
                k[0] += 1; k[1] += ihre; k[2] += deren; k[3] += 3 if ihre > deren else ihre == deren
        falsch = [verein(x) for x in tabelle if konto.get(x['teamInfoId']) != [x['matches'], x['goals'], x['opponentGoals'], x['points']]]
        if falsch:
            hinweise.append('Bei OpenLigaDB passt die Tabelle nicht zu den Ergebnissen (oder es gab einen Punktabzug): ' + ', '.join(falsch))
    # Spielplan: Anstoß, Gegner und Ergebnisse im Kalender zum Abonnieren.
    unser = [m for m in liga + pokal if GLADBACH in (m['team1']['teamId'], m['team2']['teamId'])]
    if not unser:
        return hinweise.append('OpenLigaDB hat noch keine Spiele von Gladbach für diese Spielzeit. Spielt Gladbach in der 2. Bundesliga, muss dieser Check „bl2“ lernen.')
    s, t, _, _ = hol(WEB + '/spielplan.ics')
    if not pruefe('Kalender', s == 200 and 'BEGIN:VEVENT' in t, f'antwortet mit {s} oder ist leer'):
        return
    t = re.sub(r'\r?\n[ \t]', '', t)
    dort = {}
    for e in re.findall(r'(?s)BEGIN:VEVENT(.*?)END:VEVENT', t):
        nr, zeit = re.search(r'UID:spiel-(\d+)@', e), re.search(r'DTSTART:(\d{8}T\d{6})Z', e)
        erg = re.search(r'Ergebnis: (\d+:\d+)', e)
        if nr:
            dort[int(nr[1])] = (datetime.strptime(zeit[1], '%Y%m%dT%H%M%S').replace(tzinfo=timezone.utc) if zeit else None, erg[1] if erg else None)
    fehlt = [m for m in unser if m['matchID'] not in dort]
    pruefe('Alle Spiele im Kalender', not fehlt, f'{len(fehlt)} von {len(unser)} fehlen')
    for m in unser:
        zeit, erg = dort.get(m['matchID'], (None, None))
        name = f"{verein(m['team1'])} gegen {verein(m['team2'])}"
        if zeit and zeit != anpfiff(m):
            fehler.append(f'Anstoß {name}: Website {zeit.astimezone(BERLIN):%d.%m. %H:%M}, OpenLigaDB {anpfiff(m).astimezone(BERLIN):%d.%m. %H:%M}')
        if m['matchIsFinished'] and jetzt - anpfiff(m) > timedelta(hours=5) and m['leagueShortcut'] == 'bl1':
            ende = next((f"{r['pointsTeam1']}:{r['pointsTeam2']}" for r in m['matchResults'] if r['resultTypeID'] == 2), None)
            if ende and ende != erg:
                fehler.append(f'Ergebnis {name}: Website {erg or "keins"}, OpenLigaDB {ende}')


if START <= jetzt < START + timedelta(minutes=30) and not TEST:
    print('Gerade geht die Website online. Geprüft wird ab 18:30 Uhr.')
    sys.exit()
if VORSCHAU:
    hol(f'{WEB}/?fd_vorschau={VORSCHAU}', versuche=1)
status, seite, kopf, dauer = hol(WEB + '/', erlaubt=(200,) if offen else (200, 503))
if not offen:
    pruefe('Hinweisseite vor dem Start', status == 503 and 'Fohlendaten' in seite and '6. Januar' in lesbar(seite), f'antwortet mit {status}')
elif not pruefe('Startseite', status == 200 and 'Fohlendaten' in seite, f'antwortet mit {status} (drei Versuche)'):
    pass
elif not KURZ:
    if not VORSCHAU and 'X-Fohlendaten' not in (hol(WEB + '/')[2] or {}):
        hinweise.append('Der Zwischenspeicher für fertige Seiten ist aus. Bei vielen Besuchern auf einmal wird die Website langsam.')
    if dauer > 5:
        hinweise.append(f'Die Startseite braucht {dauer:.1f} Sekunden.')
    if not TEST:
        pruefe('Für Suchmaschinen offen', 'noindex' not in (kopf.get('X-Robots-Tag') or '') and not re.search(r'<meta[^>]+robots[^>]+noindex', seite), 'Startseite steht auf noindex')
        s, _, k, _ = hol(f'https://www.{HOST}/', bleibt, erlaubt=(301, 308))
        pruefe('www leitet weiter', s in (301, 308) and (k.get('Location') or '').startswith(WEB), f'antwortet mit {s}')
        s, t, _, _ = hol(WEB + '/robots.txt')
        pruefe('robots.txt', s == 200 and not re.search(r'(?im)^disallow:\s*/\s*$', t), f'antwortet mit {s} oder sperrt alles')
        s, t, _, _ = hol(WEB + '/wp-sitemap.xml')
        pruefe('Sitemap', s == 200 and '<loc>' in t, f'antwortet mit {s} oder ist leer')
    s, t, _, _ = hol(WEB + '/feed/')
    try:
        beitraege = [(x.findtext('title') or '', x.findtext('link') or '') for x in ElementTree.fromstring(t).iter('item')] if s == 200 else []
    except ElementTree.ParseError:
        beitraege = []
    pruefe('Feed', bool(beitraege), f'antwortet mit {s} oder ist leer')
    seiten = ['/saison/', '/spieltag/', '/tippspiel/', '/transfers/', '/spieler/', '/gladbacher/', '/pokal/', '/spielarchiv/', '/archiv/', '/juengste-torschuetzen/', '/kamen-und-gingen/', '/impressum/', '/datenschutz/', '/bildnachweise/', '/kontakt/'] + [l.replace(WEB, '') for _, l in beitraege[:8] if l.startswith(WEB)]
    kaputt = []
    for weg in seiten:
        # Sind mehrere Seiten kaputt, liegt es nicht an einem Aussetzer. Dann reicht je ein Versuch.
        s, t, _, _ = hol(WEB + weg, versuche=3 if len(kaputt) < 2 else 1)
        text = lesbar(t)
        if s != 200:
            if weg != '/kontakt/' or s != 404:  # Eine Kontaktseite gibt es vielleicht nicht.
                kaputt.append(f'{weg} antwortet mit {s}')
        elif re.search(r'(Fatal error|Parse error|Warning|Deprecated|Notice)\s*:\s.{0,400}?\bon line\s+\d+', text):
            kaputt.append(f'{weg} zeigt eine PHP-Meldung')
        elif 'critical error on this website' in text or 'kritischen Fehler' in text:
            kaputt.append(f'{weg} zeigt nur die Fehlerseite von WordPress')
        elif re.search(r'\[[A-ZÄÖÜ][^\[\]]{4,200}\]', text):
            # Kann auch eine Ergänzung in einem Zitat sein, deshalb nur ein Hinweis.
            hinweise.append(f'{weg} enthält Text in eckigen Klammern. Ist ein Platzhalter stehen geblieben?')
        time.sleep(0 if TEST else .5)
    pruefe(f'{len(seiten)} wichtige Seiten', not kaputt, '; '.join(kaputt))
    zahlen()
if not KURZ and 'WEB' not in os.environ:
    zertifikat()
    s, _, k, _ = hol(f'http://{HOST}/', bleibt, erlaubt=(301, 308))
    pruefe('http leitet auf https', s in (301, 308) and (k.get('Location') or '').startswith('https://'), f'antwortet mit {s}')
    verschlossen()

print(f'**Stand {jetzt.astimezone(BERLIN):%d.%m.%Y, %H:%M} Uhr**' + ('' if offen else ' (vor dem Start)') + '\n')
for titel, liste in (('Das stimmt nicht', fehler), ('Hinweise', hinweise), ('Störungen beim Abruf', stoerungen), ('In Ordnung', gut)):
    if liste:
        print(f'### {titel}\n\n' + '\n'.join('- ' + x for x in liste) + '\n')
sys.exit(bool(fehler))
