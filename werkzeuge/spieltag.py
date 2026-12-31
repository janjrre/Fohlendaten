#!/usr/bin/env python3
"""Rechnet nach jedem Spieltag Gladbachs Zahlen, prüft sie gegen und schreibt Bericht, Tabellen und Grafiken.

    python3 -I werkzeuge/spieltag.py ZIEL [Jahr] [--aus ORDNER]

ZIEL/2026-27/ bekommt bericht.md, vier CSV-Dateien und drei Grafiken (SVG, aus denen spieltag.yml PNG macht).
--aus: liest liga.json und tabelle.json aus einem Ordner, statt OpenLigaDB zu fragen. Damit prüft test/spieltag.py.

Quelle ist OpenLigaDB (ODbL 1.0), für früher daten/alle-spiele.json und daten/spielzeiten.json. Widerspricht sich etwas,
schreibt das Skript nichts, nennt den Widerspruch und endet mit 1. Mitten in einem Spieltag schreibt es auch nichts.
Der Bericht nennt keine Uhrzeit des Laufs: Ohne neues Ergebnis ändert sich keine Datei.
"""
import base64, csv, json, pathlib, re, sys, time, urllib.request
from collections import Counter, defaultdict
from datetime import datetime, timedelta, timezone
from xml.sax.saxutils import escape
from zoneinfo import ZoneInfo

WIR, BERLIN = 87, ZoneInfo('Europe/Berlin')
THEME = pathlib.Path(__file__).resolve().parent.parent / 'theme' / 'datencheck-theme'
KURZ = {'S04': 'Schalke', 'Union Berlin': 'Union', '1. FC Köln': 'Köln', 'FC Bayern': 'Bayern'}  # wie dct_verein_name() im Theme
VIERTEL = ('1–15', '16–30', '31–45+', '46–60', '61–75', '76–90+')

args, aus = sys.argv[1:], None
if '--aus' in args:
    i = args.index('--aus')
    aus = pathlib.Path(args[i + 1])
    del args[i:i + 2]
if not args:
    sys.exit(__doc__)
heute = datetime.now(timezone.utc)
jahr = int(args[1]) if len(args) > 1 else heute.year - (heute.month < 7)
saison = f'{jahr}/{(jahr + 1) % 100:02d}'
fehler, hinweise = [], []


def laden(weg, datei):
    if aus:
        return json.loads((aus / datei).read_text('utf-8'))
    for n in range(4):
        try:
            frage = urllib.request.Request('https://api.openligadb.de/' + weg, headers={'User-Agent': 'Fohlendaten', 'Accept': 'application/json'})
            with urllib.request.urlopen(frage, timeout=90) as a:
                return json.load(a)
        except (OSError, ValueError) as e:
            if n == 3:
                sys.exit(f'OpenLigaDB antwortet nicht: {type(e).__name__}')
            time.sleep(15 * (n + 1))


def sauber(name):
    """Bei OpenLigaDB kann jeder schreiben: nur, was in einem Namen vorkommt."""
    return re.sub(r"[^\w .'’\-]", '', str(name or '')).strip()[:40]


def verein(t):
    name = sauber(t.get('shortName') or t.get('teamName'))
    return KURZ.get(name, name)


def punkte(a, b):
    return 3 if a > b else int(a == b)


def mal(n, eins, viele):
    return f'{n} {eins if n == 1 else viele}'


# ---------- Laden und in eine schlichte Form bringen

roh, amtlich = laden(f'getmatchdata/bl1/{jahr}', 'liga.json'), laden(f'getbltable/bl1/{jahr}', 'tabelle.json')
if len(roh) != 306:
    fehler.append(f'{len(roh)} statt 306 Spiele im Spielplan')
name, spiele, offen = {}, [], []
for m in roh:
    h, g = m['team1']['teamId'], m['team2']['teamId']
    name[h], name[g] = verein(m['team1']), verein(m['team2'])
    zeit = datetime.fromisoformat(m['matchDateTimeUTC'].replace('Z', '+00:00'))
    s = {'id': m['matchID'], 'tag': m['group']['groupOrderID'], 'zeit': zeit, 'h': h, 'g': g}
    ende = [r for r in m['matchResults'] if r['resultTypeID'] == 2]
    if not m['matchIsFinished']:
        offen.append(s)
        continue
    wo = f"{s['tag']}. Spieltag, {name[h]} gegen {name[g]}"
    if len(ende) != 1:
        fehler.append(f'{wo}: beendet, aber ohne Endergebnis')
        continue
    s['tore'] = (ende[0]['pointsTeam1'], ende[0]['pointsTeam2'])
    pause = [(r['pointsTeam1'], r['pointsTeam2']) for r in m['matchResults'] if r['resultTypeID'] == 1]
    s['pause'] = pause[0] if pause else None
    if s['pause'] and any(p > e for p, e in zip(s['pause'], s['tore'])):
        fehler.append(f"{wo}: Pausenstand {s['pause'][0]}:{s['pause'][1]} passt nicht zum Endstand {s['tore'][0]}:{s['tore'][1]}")
    s['folge'] = sorted(m['goals'], key=lambda t: ((t['scoreTeam1'] or 0) + (t['scoreTeam2'] or 0)))
    spiele.append(s)
spiele.sort(key=lambda s: (s['zeit'], s['id']))
if len(Counter((m['team1']['teamId'], m['team2']['teamId']) for m in roh)) != len(roh):
    fehler.append('Eine Paarung steht doppelt im Spielplan')
begonnen = {s['tag'] for s in spiele}
warten = [s for s in offen if s['tag'] in begonnen and s['zeit'] < heute + timedelta(days=4)]
if not spiele:
    print('Die Spielzeit hat noch nicht begonnen.')
    sys.exit()
if WIR not in name:
    print('### Gladbach fehlt im Spielplan der Bundesliga\n\nSpielt Gladbach in der 2. Bundesliga, muss dieses Skript „bl2“ lernen.')
    sys.exit(1)
if warten and not aus:
    print(f"Der {max(s['tag'] for s in warten)}. Spieltag läuft noch, {mal(len(warten), 'Spiel fehlt', 'Spiele fehlen')}. Gerechnet wird danach.")
    sys.exit()

# ---------- Tabelle, gerechnet aus den Ergebnissen


def tabelle(auswahl, stand='tore', seite='hg'):
    k = defaultdict(lambda: [0] * 7)  # Spiele, S, U, N, Tore, Gegentore, Punkte
    for s in auswahl:
        a, b = s[stand]
        for wer, x, y in ([(s['h'], a, b)] if 'h' in seite else []) + ([(s['g'], b, a)] if 'g' in seite else []):
            z = k[wer]
            z[0] += 1
            z[1 if x > y else 2 if x == y else 3] += 1
            z[4] += x
            z[5] += y
            z[6] += punkte(x, y)
    return sorted(((v, *k[v]) for v in name), key=lambda z: (-z[7], z[6] - z[5], -z[5], name[z[0]]))


ganz = tabelle(spiele)
soll = {t['teamInfoId']: (t['matches'], t['won'], t['draw'], t['lost'], t['goals'], t['opponentGoals'], t['points']) for t in amtlich}
for v, *z in ganz:
    if soll.get(v) != tuple(z):
        fehler.append(f'{name[v]}: gerechnet {tuple(z)}, Tabelle bei OpenLigaDB {soll.get(v)} (Spiele, S, U, N, Tore, Gegentore, Punkte)')
platz = next(i for i, z in enumerate(ganz, 1) if z[0] == WIR)
wir = ganz[platz - 1]
dort = next((i for i, t in enumerate(amtlich, 1) if t['teamInfoId'] == WIR), 0)
if dort != platz:
    gleich = [z for z in ganz if z[7] == wir[7] and z[5] - z[6] == wir[5] - wir[6] and z[5] == wir[5]]
    (hinweise if len(gleich) > 1 else fehler).append(f'Platz {platz} gerechnet, bei OpenLigaDB Platz {dort}')

# ---------- Gladbachs Spiele aus Gladbacher Sicht

unsere = []
for s in (s for s in spiele if WIR in (s['h'], s['g'])):
    heim = s['h'] == WIR
    dreh = (lambda p: p) if heim else (lambda p: (p[1], p[0]))
    e = {'tag': s['tag'], 'zeit': s['zeit'].astimezone(BERLIN), 'heim': heim, 'gegner': name[s['g' if heim else 'h']], 'tore': dreh(s['tore']), 'pause': dreh(s['pause']) if s['pause'] else None, 'folge': []}
    vorher, wo = (0, 0), f"{s['tag']}. Spieltag gegen {e['gegner']}"
    for t in s['folge']:
        jetzt = dreh((t['scoreTeam1'], t['scoreTeam2']))
        schritt = (jetzt[0] - vorher[0], jetzt[1] - vorher[1])
        if schritt not in ((1, 0), (0, 1)):
            fehler.append(f'{wo}: Nach {vorher[0]}:{vorher[1]} folgt {jetzt[0]}:{jetzt[1]}')
        minute = t['matchMinute']
        erste = sum(jetzt) <= sum(e['pause']) if e['pause'] else (minute or 0) <= 45
        if not minute or (minute > 60 and erste) or (minute < 46 and not erste):
            hinweise.append(f'{wo}: Minute {minute} beim {jetzt[0]}:{jetzt[1]} passt nicht zum Pausenstand')
        teil = min(2, max(0, (minute or 45) - 1) // 15) if erste else min(5, max(3, ((minute or 90) - 1) // 15))
        e['folge'].append({'minute': minute, 'wir': schritt == (1, 0), 'stand': jetzt, 'name': sauber(t['goalGetterName']), 'elfer': bool(t['isPenalty']), 'eigen': bool(t['isOwnGoal']), 'viertel': teil})
        vorher = jetzt
    if vorher != e['tore']:
        fehler.append(f"{wo}: Die Torfolge endet bei {vorher[0]}:{vorher[1]}, das Spiel endete {e['tore'][0]}:{e['tore'][1]}")
    e['punkte'] = punkte(*e['tore'])
    e['fuehrung'] = any(t['stand'][0] > t['stand'][1] for t in e['folge'])
    e['rueckstand'] = any(t['stand'][0] < t['stand'][1] for t in e['folge'])
    unsere.append(e)
if not unsere:
    print('Gladbach hat noch nicht gespielt.')
    sys.exit()
summe = 0
for e in unsere:
    summe += e['punkte']
    e['summe'] = summe
    bis = [s for s in spiele if s['tag'] <= e['tag']]
    voll = not any(s['tag'] <= e['tag'] for s in offen)
    e['platz'] = next(i for i, z in enumerate(tabelle(bis), 1) if z[0] == WIR) if voll else None
n = len(unsere)
if (n, summe) != (wir[1], wir[7]):
    fehler.append(f'Gladbach: {n} Spiele und {summe} Punkte einzeln gezählt, {wir[1]} und {wir[7]} in der Tabelle')

# ---------- Früher: jedes Ligaspiel seit 1965, umgerechnet auf drei Punkte je Sieg

alle = json.loads((THEME / 'daten' / 'alle-spiele.json').read_text('utf-8'))
reihen = defaultdict(list)
liga1 = {z[0] for z in alle['zeiten'] if z[1] == 1}
for datum, _, _, a, b, *_ in sorted(alle['spiele']):
    reihen[datum // 10000 - (datum // 100 % 100 < 7)].append(punkte(a, b))
for z in alle['zeiten']:
    r = reihen[z[0]]
    if (r.count(3), r.count(1), r.count(0)) != tuple(z[3:6]):
        fehler.append(f'{z[0]}: Bilanz in alle-spiele.json {tuple(z[3:6])}, gezählt {r.count(3), r.count(1), r.count(0)}')
frueher = {}
for j in sorted(liga1 - {jahr}):
    lauf, reihe = 0, [0]
    for p in reihen[j]:
        lauf += p
        reihe.append(lauf)
    frueher[j] = reihe
damals = {j: r[n] for j, r in frueher.items() if len(r) > n}

# Alle Bundesligisten seit 1995/96: Wer nach so vielen Spielen höchstens so viele Punkte hatte, und wo er landete.
zeiten = json.loads((THEME / 'daten' / 'spielzeiten.json').read_text('utf-8'))
tafel = json.loads((THEME / 'daten' / 'tabellen.json').read_text('utf-8'))
schwach = []
for z in zeiten['zeiten']:
    ende = sorted((-v[1][-1], v[0]) for v in z['vereine'])
    if ende[14][0] == ende[15][0]:  # Punktgleich auf Platz 15 und 16: Die Tabelle jener Spielzeit entscheidet.
        folge = [tafel['vereine'][r[0]].replace('Union Berlin', 'Union') for r in tafel['tabellen'][str(z['jahr'])]]
        ende = sorted(ende, key=lambda x: folge.index(zeiten['namen'][str(x[1])]))
    rang = {v: i for i, (_, v) in enumerate(ende, 1)}
    if z['jahr'] != jahr:
        schwach += [(z['jahr'], zeiten['namen'][str(v)], r[n - 1], r[-1], rang[v]) for v, r in z['vereine'] if n <= 34 and r[n - 1] <= summe]
    eigene = next((r for v, r in z['vereine'] if v == WIR), None)
    einzeln = lambda r: Counter(b - a for a, b in zip([0] + r, r))  # Ein Nachholspiel darf an anderer Stelle stehen, das Ergebnis nicht anders sein.
    if eigene and z['jahr'] in frueher and einzeln(eigene) != einzeln(frueher[z['jahr']][1:]):
        fehler.append(f"Gladbach {z['jahr']}: Die Punkte je Spiel in spielzeiten.json und aus den Einzelspielen gehen auseinander")

if fehler:
    print('### Hier widersprechen sich die Zahlen\n\n' + '\n'.join('- ' + f for f in fehler[:40]) + '\n\nEs wurde nichts neu geschrieben.')
    sys.exit(1)

# ---------- Auszählen

lang = lambda j: f'{j}/{(j + 1) % 100:02d}'
tag = lambda d: f'{d.day}. {("Januar Februar März April Mai Juni Juli August September Oktober November Dezember").split()[d.month - 1]}'
viertel = [[0, 0] for _ in VIERTEL]
schuetzen = Counter()
for e in unsere:
    for t in e['folge']:
        viertel[t['viertel']][0 if t['wir'] else 1] += 1
        if t['wir']:
            schuetzen['Eigentore der Gegner' if t['eigen'] else t['name'] or 'ohne Namen'] += 1
doppelt = [v for v, k in Counter(x.split()[-1] for x in schuetzen if x[:9] != 'Eigentore').items() if k > 1]
if doppelt:
    hinweise.append('Torschützen in zwei Schreibweisen, von Hand zusammenzählen: ' + ', '.join(doppelt))
gefuehrt, hinten = [e for e in unsere if e['fuehrung']], [e for e in unsere if e['rueckstand']]
ohne_sieg = next((i for i, e in enumerate(reversed(unsere)) if e['punkte'] == 3), n)
ohne_niederlage = next((i for i, e in enumerate(reversed(unsere)) if e['punkte'] == 0), n)
sieg = next((e for e in reversed(unsere) if e['punkte'] == 3), None)
zu_null = sum(e['tore'][1] == 0 for e in unsere)
halb = [s for s in spiele if s['pause']]
bilanz = lambda z: f'{mal(z[2], "Sieg", "Siege")}, {z[3]} Unentschieden, {mal(z[4], "Niederlage", "Niederlagen")}, {z[5]}:{z[6]} Tore'
seite = lambda t: next((i, z) for i, z in enumerate(t, 1) if z[0] == WIR)
heim, fern = seite(tabelle(spiele, seite='h')), seite(tabelle(spiele, seite='g'))

# ---------- Bericht

e = unsere[-1]
zeile = [f'# Gladbach nach {mal(n, "Spiel", "Spielen")}, Bundesliga {saison}', '',
         f"Letztes gezähltes Spiel der Liga: {tag(max(s['zeit'] for s in spiele).astimezone(BERLIN))}. Nur Bundesliga, ohne Pokal.", '',
         '## Auf einen Blick', '',
         f'- **Platz {platz}** mit **{mal(summe, "Punkt", "Punkten")}**: {bilanz(wir)}.',
         f"- Zuletzt am {e['tag']}. Spieltag {'zu Hause' if e['heim'] else 'auswärts'} gegen {e['gegner']}: {e['tore'][0]}:{e['tore'][1]} aus Gladbacher Sicht" + (f", zur Pause {e['pause'][0]}:{e['pause'][1]}." if e['pause'] else '.'),
         f'- Zu Hause Platz {heim[0]}: {heim[1][7]} Punkte aus {mal(heim[1][1], "Spiel", "Spielen")} ({bilanz(heim[1])}).',
         f'- Auswärts Platz {fern[0]}: {fern[1][7]} Punkte aus {mal(fern[1][1], "Spiel", "Spielen")} ({bilanz(fern[1])}).']
for p, was in ((15, 'Platz 15, dem letzten sicheren'), (16, 'Platz 16, der Relegation')):
    d = ganz[p - 1][7] - summe
    if platz > p:
        zeile.append(f'- Rückstand auf {was}: {mal(d, "Punkt", "Punkte")} ({name[ganz[p - 1][0]]}, {ganz[p - 1][1]} Spiele).')
if platz <= 15:
    zeile.append(f'- Vorsprung auf Platz 16: {mal(summe - ganz[15][7], "Punkt", "Punkte")} ({name[ganz[15][0]]}, {ganz[15][1]} Spiele).')
zeile += ['', '## Serien und Spielverläufe', '']
if ohne_sieg > 1:
    zeile.append(f'- Seit {ohne_sieg} Spielen ohne Sieg' + (f", der letzte war das {sieg['tore'][0]}:{sieg['tore'][1]} {'zu Hause' if sieg['heim'] else 'auswärts'} gegen {sieg['gegner']} am {tag(sieg['zeit'])}." if sieg else ', in dieser Spielzeit gab es noch keinen.'))
if ohne_niederlage > 1:
    zeile.append(f'- Seit {ohne_niederlage} Spielen ungeschlagen.')
zeile += [f'- In {len(gefuehrt)} von {n} Spielen lag Gladbach irgendwann vorn und holte daraus {mal(sum(x["punkte"] for x in gefuehrt), "Punkt", "Punkte")}. Verspielt nach Führung: {3 * len(gefuehrt) - sum(x["punkte"] for x in gefuehrt)} Punkte.',
          f'- In {len(hinten)} von {n} Spielen lag Gladbach irgendwann zurück und holte daraus noch {mal(sum(x["punkte"] for x in hinten), "Punkt", "Punkte")}.',
          f'- Ohne Gegentor: {mal(zu_null, "Spiel", "Spiele")}. Ohne eigenes Tor: {mal(sum(x["tore"][0] == 0 for x in unsere), "Spiel", "Spiele")}.']
if len(halb) == len(spiele):
    i, z = seite(tabelle(halb, 'pause'))
    zeile.append(f'- Zählte nur der Stand zur Pause, wäre Gladbach mit {mal(z[7], "Punkt", "Punkten")} auf Platz {i}.')
zeile += ['', '## Tore nach Spielminuten', '', '| Minute | Tore | Gegentore |', '|---|---:|---:|'] + [f'| {v} | {a} | {b} |' for v, (a, b) in zip(VIERTEL, viertel)]
zeile += ['', '## Torschützen', '', 'Namen wie bei OpenLigaDB: ' + ', '.join(f'{k} {v}' for k, v in sorted(schuetzen.items(), key=lambda x: (x[0].startswith('Eigentore'), -x[1], x[0]))) + '.' if schuetzen else 'Noch kein Tor.']
zeile += ['', '## Verglichen mit früher', '']
weniger = {j: p for j, p in damals.items() if p < summe}
gleich = {j: p for j, p in damals.items() if p == summe}
oft = lambda n: 'einmal' if n == 1 else f'{n}-mal'
liste = lambda d: ', '.join(f'{lang(j)} ({p})' for j, p in sorted(d.items()))
satz = f'- Verglichen mit {len(damals)} früheren Bundesliga-Spielzeiten Gladbachs seit 1965/66, alle mit drei Punkten je Sieg gerechnet: '
if weniger or gleich:
    satz += f'Weniger Punkte nach {mal(n, "Spiel", "Spielen")} gab es ' + (oft(len(weniger)) + (': ' + liste(weniger) if len(weniger) < 9 else '') if weniger else 'noch nie')
    satz += f', genauso viele {oft(len(gleich))}' + (': ' + ', '.join(lang(j) for j in sorted(gleich)) if len(gleich) < 9 else '') if gleich else ''
elif damals:
    tief = min(damals.values())
    satz += f'So wenige Punkte nach {mal(n, "Spiel", "Spielen")} gab es noch nie. Am schlechtesten war es bisher mit {mal(tief, "Punkt", "Punkten")}: ' + ', '.join(lang(j) for j, p in sorted(damals.items()) if p == tief)
zeile.append(satz + '.')
if 0 < len(weniger) + len(gleich) < 9:
    zeile.append('- So ging es damals aus: ' + ', '.join(f'{lang(z[0])} Platz {z[2]}' for z in alle['zeiten'] if z[0] in weniger or z[0] in gleich) + '.')
if schwach:
    drin = [x for x in schwach if x[4] <= 15]
    zeile.append(f'- Seit 1995/96 {"hatte" if len(schwach) == 1 else "hatten"} {mal(len(schwach), "Bundesligist", "Bundesligisten")} nach {mal(n, "Spiel", "Spielen")} höchstens {mal(summe, "Punkt", "Punkte")}. {"Keiner davon beendete" if not drin else "Einer davon beendete" if len(drin) == 1 else f"{len(drin)} davon beendeten"} die Spielzeit mindestens auf Platz 15'
                 + (': ' + ', '.join(f'{v} {lang(j)} (damals {p}, am Ende {q})' for j, v, p, q, _ in drin) if 0 < len(drin) < 9 else '') + '.')
    dazu = [x for x in schwach if x[4] == 16]
    if 0 < len(dazu) < 9:
        zeile.append('- Auf Platz 16: ' + ', '.join(f'{v} {lang(j)}' for j, v, *_ in dazu) + '. Platz 16 stieg bis 2007/08 direkt ab, seit 2008/09 spielt er die Relegation.')
    if len(schwach) < 40:
        zeile.append('- Alle zusammen: ' + ', '.join(f'{v} {lang(j)} ({mal(p, "Punkt", "Punkte")}, am Ende Platz {r})' for j, v, p, _, r in schwach) + '.')
naechste = sorted((s for s in offen if WIR in (s['h'], s['g']) and s['zeit'] > heute - timedelta(days=1)), key=lambda s: s['zeit'])[:3]
if naechste:
    stelle = {z[0]: i for i, z in enumerate(ganz, 1)}
    zeile += ['', '## Als Nächstes', ''] + [f"- {s['tag']}. Spieltag {'zu Hause' if s['h'] == WIR else 'auswärts'} gegen {name[g]} (Platz {stelle[g]})" for s in naechste for g in [s['g'] if s['h'] == WIR else s['h']]]
zeile += ['', '## So wurde geprüft', '',
          f'- Die Tabelle aus {len(spiele)} Einzelspielen gerechnet, für alle 18 Vereine gleich mit der Tabelle bei OpenLigaDB.',
          f'- Jede Torfolge Gladbachs ergibt den Endstand, kein Pausenstand ist höher als der Endstand.',
          f'- Gladbachs Spielzeiten seit 1995/96 sind zweimal da, aus Einzelspielen und als Punktereihe, und ergeben dasselbe. Nachholspiele können eine Reihe um ein Spiel verschieben.',
          '- **Vor dem Veröffentlichen prüfen:** Ergebnisse, Torschützen und Minuten kommen allein aus OpenLigaDB, wo Freiwillige sie eintragen. Mit dem Spielbericht auf borussia.de vergleichen.']
zeile += [f'- Auffällig: {h}.' for h in hinweise]
zeile += ['', 'Daten: [OpenLigaDB](https://www.openligadb.de/) ([ODbL 1.0](https://www.openligadb.de/lizenz)). Ergebnisse bis 2007/08: [RSSSF](https://www.rsssf.org/).', '']

# ---------- Grafiken: eine Aussage je Bild, Gladbach grün, alles andere grau

GRUEN, SCHWARZ, GRAU, LINIE, GEGEN, LEISE = '#00803c', '#0a1210', '#4c5952', '#d3dad5', '#8d9a92', '#cdd5d0'
B, H = 1200, 800
schrift = lambda f: base64.b64encode((THEME / 'fonts' / f).read_bytes()).decode()
STIL = (f"@font-face{{font-family:Sofia;font-weight:100 900;src:url(data:font/woff2;base64,{schrift('sofia-latin.woff2')})}}"
        f"@font-face{{font-family:Instrument;font-weight:400 700;src:url(data:font/woff2;base64,{schrift('instrument-latin.woff2')})}}"
        f'text{{font-family:Instrument,Arial,sans-serif;font-size:22px;fill:{GRAU}}}.t{{font-family:Sofia,"Arial Narrow",sans-serif;font-size:60px;font-weight:800;fill:{SCHWARZ}}}'
        f'.u{{font-size:26px}}.w{{fill:{SCHWARZ};font-weight:600}}.q{{font-size:18px}}')


def txt(x, y, t, art='', anker='start'):
    return f'<text x="{x:.1f}" y="{y:.1f}"' + (f' class="{art}"' if art else '') + (f' text-anchor="{anker}"' if anker != 'start' else '') + f'>{escape(str(t))}</text>'


def bild(titel, unter, inhalt, quelle='Daten: OpenLigaDB (ODbL)'):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {B} {H}" width="{B}" height="{H}" role="img" aria-label="{escape(titel, {chr(34): "&quot;"})}"><style>{STIL}</style><rect width="{B}" height="{H}" fill="#fff"/>'
            + txt(60, 88, titel, 't') + txt(60, 130, unter, 'u') + ''.join(inhalt) + txt(60, H - 32, quelle, 'q') + txt(B - 60, H - 32, 'fohlendaten.de', 'q', 'end') + '</svg>\n')


def strich(x1, y1, x2, y2, farbe=LINIE, breit=1, mehr=''):
    return f'<path d="M{x1:.1f} {y1:.1f}L{x2:.1f} {y2:.1f}" stroke="{farbe}" stroke-width="{breit}"{mehr}/>'


def weg(punkte_, farbe, breit):
    return f'<path d="M{"L".join(f"{x:.1f} {y:.1f}" for x, y in punkte_)}" fill="none" stroke="{farbe}" stroke-width="{breit}" stroke-linejoin="round" stroke-linecap="round"/>'


def bild_verlauf():
    oben = max([r[-1] for r in frueher.values()] + [summe])
    x, y = (lambda i: 110 + i * 780 / 34), (lambda p: 690 - p * 510 / (oben + 3))
    teile = []
    for p in range(0, oben + 1, 20):
        teile += [strich(110, y(p), 890, y(p)), txt(96, y(p) + 7, p, '', 'end')]
    teile.append(txt(110, y(oben // 20 * 20) - 10, 'Punkte'))
    teile += [txt(x(i), 722, i, '', 'middle') for i in (0, 10, 20, 30)] + [txt(x(34) - 12, 722, '34 Spiele')]
    teile += [weg([(x(i), y(p)) for i, p in enumerate(r[:35])], LEISE, 1.5) for r in frueher.values()]
    best, tief = max(frueher, key=lambda j: frueher[j][-1]), min(frueher, key=lambda j: frueher[j][-1])
    for j in (best, tief):
        teile += [weg([(x(i), y(p)) for i, p in enumerate(frueher[j])], GEGEN, 2.5), txt(904, y(frueher[j][-1]) + 7, f'{lang(j)}: {frueher[j][-1]} Punkte', 'w')]
    teile.append(weg([(x(0), y(0))] + [(x(i), y(u['summe'])) for i, u in enumerate(unsere, 1)], GRUEN, 5))
    ex, ey = x(n), y(summe)
    teile.append(f'<circle cx="{ex:.1f}" cy="{ey:.1f}" r="8" fill="{GRUEN}" stroke="#fff" stroke-width="2.5"/>')
    # Die Beschriftung steht dort, wo keine Linie ist: unter der Schar, solange Gladbach unten ist, sonst rechts im Freien.
    tx, ty = (min(ex + 22, 660), min(ey + 30, 684)) if n < 26 else (904, ey + 7 + (34 if abs(ey - y(frueher[tief][-1])) < 30 else 0))
    schild = f'{saison}: {mal(summe, "Punkt", "Punkte")}' + (f' nach {mal(n, "Spiel", "Spielen")}' if n < 26 else '')
    teile += [f'<rect x="{tx - 6:.1f}" y="{ty - 23:.1f}" width="{len(schild) * 11.8 + 12:.0f}" height="31" fill="#fff" opacity=".88"/>', txt(tx, ty, schild, 'w')]
    return bild(f'{mal(summe, "Punkt", "Punkte")} nach {mal(n, "Spiel", "Spielen")}', f'Grün: {saison}. Grau: Gladbachs {len(frueher)} andere Spielzeiten in der Bundesliga, drei Punkte je Sieg', teile, 'Daten: OpenLigaDB (ODbL), bis 2007/08 RSSSF. 1991/92 hatte 38 Spiele, hier stehen 34.')


def bild_tore():
    auf, ab = max(v[0] for v in viertel), max(v[1] for v in viertel)
    stufe = min(390 / max(1, auf + ab), 60)
    mitte = 200 + (560 - (auf + ab) * stufe - 48) / 2 - 10 + auf * stufe
    teile = [txt(60, mitte - 36, 'Tore', 'w'), txt(60, mitte + 52, 'Gegentore', 'w')]
    for i, (v, (a, b)) in enumerate(zip(VIERTEL, viertel)):
        x = 270 + i * 150
        for wert, farbe, runter in ((a, GRUEN, 0), (b, GEGEN, 1)):
            h = wert * stufe
            start = mitte + 24 if runter else mitte - 24
            if h:
                r, z = min(6, h / 2), 1 if runter else -1
                teile.append(f'<path d="M{x - 26} {start}V{start + z * (h - r):.1f}Q{x - 26} {start + z * h:.1f} {x - 26 + r} {start + z * h:.1f}H{x + 26 - r}Q{x + 26} {start + z * h:.1f} {x + 26} {start + z * (h - r):.1f}V{start}Z" fill="{farbe}"/>')
            teile.append(txt(x, start + (h + 30 if runter else -h - 12), wert, 'w', 'middle'))
        teile.append(txt(x, mitte + 8, v, '', 'middle'))
    teile += [strich(200, mitte - 24, 1090, mitte - 24, GRAU), strich(200, mitte + 24, 1090, mitte + 24, GRAU)]
    return bild(f'{wir[5]} Tore, {wir[6]} Gegentore: wann sie fallen', f'Gladbachs Bundesligaspiele {saison} nach Spielminuten, {mal(n, "Spiel", "Spiele")}', teile)


def bild_platz():
    x, y = (lambda i: 110 + (i - 1) * 960 / 33), (lambda p: 190 + (p - 1) * 480 / 17)
    teile = [f'<rect x="95" y="{y(16) - 14:.1f}" width="990" height="28.2" fill="#eef1ef"/>', f'<rect x="95" y="{y(17) - 14:.1f}" width="990" height="56.5" fill="#dfe5e1"/>',
             txt(1080, y(16) + 7, 'Relegation', 'q', 'end'), txt(1080, y(17.5) + 7, 'Abstieg', 'q', 'end')]
    for p in (1, 5, 10, 15, 18):
        teile += [strich(95, y(p), 1085, y(p)) if p < 16 else '', txt(82, y(p) + 7, p, '', 'end')]
    teile += [txt(x(i), 722, f'{i}.', '', 'middle') for i in (1, 5, 10, 15, 20, 25, 30, 34)]
    da = [(u['tag'], u['platz']) for u in unsere if u['platz']]
    teile.append(weg([(x(t), y(p)) for t, p in da], GRUEN, 5))
    teile += [f'<circle cx="{x(t):.1f}" cy="{y(p):.1f}" r="{8 if (t, p) == da[-1] else 5}" fill="{GRUEN}" stroke="#fff" stroke-width="2"/>' for t, p in da]
    if da:
        t, p = da[-1]
        teile.append(txt(min(x(t) + 18, 960), y(p) + (8 if p < 16 else -20), f'Platz {p}', 'w'))
    return bild(f'Platz {platz} nach dem {max(u["tag"] for u in unsere)}. Spieltag', f'Gladbachs Tabellenplatz nach jedem Spieltag der Bundesliga {saison}', teile)


# ---------- Schreiben

ordner = pathlib.Path(args[0]) / saison.replace('/', '-')
ordner.mkdir(parents=True, exist_ok=True)


def tafel_schreiben(datei, kopf, zeilen):
    with open(ordner / datei, 'w', encoding='utf-8', newline='') as f:
        w = csv.writer(f, lineterminator='\n')
        w.writerow(kopf)
        w.writerows(zeilen)


tafel_schreiben('gladbach-spiele.csv', ['spieltag', 'datum', 'ort', 'gegner', 'tore', 'gegentore', 'tore_pause', 'gegentore_pause', 'punkte', 'punkte_gesamt', 'platz_nach_spieltag'],
                [[u['tag'], f"{u['zeit']:%Y-%m-%d}", 'heim' if u['heim'] else 'auswärts', u['gegner'], *u['tore'], *(u['pause'] or ('', '')), u['punkte'], u['summe'], u['platz'] or ''] for u in unsere])
tafel_schreiben('gladbach-tore.csv', ['spieltag', 'gegner', 'minute', 'fuer', 'stand_tore', 'stand_gegentore', 'torschuetze', 'elfmeter', 'eigentor'],
                [[u['tag'], u['gegner'], t['minute'] or '', 'Gladbach' if t['wir'] else u['gegner'], *t['stand'], t['name'], int(t['elfer']), int(t['eigen'])] for u in unsere for t in u['folge']])
tafel_schreiben('tabelle.csv', ['platz', 'verein', 'spiele', 'siege', 'unentschieden', 'niederlagen', 'tore', 'gegentore', 'punkte'], [[i, name[z[0]], *z[1:]] for i, z in enumerate(ganz, 1)])
je = defaultdict(lambda: [''] * 34)
for t in range(1, 35):
    if any(s['tag'] == t for s in spiele) and not any(s['tag'] <= t for s in offen):
        for z in tabelle([s for s in spiele if s['tag'] <= t]):
            je[z[0]][t - 1] = z[7]
tafel_schreiben('punkte-je-spieltag.csv', ['verein'] + [f'nach_{t}' for t in range(1, 35)], [[name[z[0]], *je[z[0]]] for z in ganz])
(ordner / 'bericht.md').write_text('\n'.join(z for i, z in enumerate(zeile) if z or i == 0 or zeile[i - 1]), 'utf-8')
for datei, macher in (('punkteverlauf', bild_verlauf), ('tore-nach-minuten', bild_tore), ('tabellenplatz', bild_platz)):
    (ordner / f'{datei}.svg').write_text(macher(), 'utf-8')
print(f'Gladbach nach {mal(n, "Spiel", "Spielen")}: Platz {platz}, {mal(summe, "Punkt", "Punkte")}. Alles gegengeprüft, geschrieben nach {ordner}.')
