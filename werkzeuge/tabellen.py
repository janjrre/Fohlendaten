#!/usr/bin/env python3
"""Abschlusstabellen aller Spielzeiten Gladbachs seit 1965/66, aus den Einzelergebnissen gerechnet.

Jede Zeile wird mit einer zweiten Quelle verglichen: bis 2007/08 mit der gedruckten Tabelle bei RSSSF,
danach mit engsoccerdata und, wo die Sammlung aufhört, mit der Tabelle von OpenLigaDB.

Aufruf: tabellen.py quellordner zielordner
"""
import collections, csv, html, json, pathlib, re, sys
import alle_spiele as A
from spielnamen import KURZ, OL, fertig

KURZ = KURZ | {A.WIR: 'Gladbach'}
Q, ZIEL = pathlib.Path(sys.argv[1]), pathlib.Path(sys.argv[2])
# Punktabzüge und eine Tabelle, in der ein Verein gar keine Punkte behielt
ABZUG = {(1993, 'Dynamo Dresden'): 4, (2003, '1. FC Kaiserslautern'): 3, (2007, 'TuS Koblenz'): 6}
HINWEIS = {1971: 'Bielefeld wurden nach dem Bundesliga-Skandal alle Punkte aberkannt. Hier steht die Tabelle, wie sie auf dem Platz entstanden ist.',
           1993: 'Dresden wurden vier Punkte abgezogen.', 2003: 'Kaiserslautern wurden drei Punkte abgezogen.', 2007: 'Koblenz wurden sechs Punkte abgezogen.'}

def rechnen(spiele, jahr):
    e = collections.defaultdict(lambda: [0] * 6)
    for (h, a), (x, y) in spiele.items():
        for t, g, q in ((h, x, y), (a, y, x)):
            z = e[t]; z[0] += g > q; z[1] += g == q; z[2] += g < q; z[3] += g; z[4] += q; z[5] += (3 if jahr >= 1995 else 2) * (g > q) + (g == q)
    for (j, t), n in ABZUG.items():
        if j == jahr: e[t][5] -= n
    art = (lambda z: (z[5], z[3] / z[4], z[3])) if jahr < 1969 else (lambda z: (z[5], z[3] - z[4], z[3]))
    return sorted(((t, z) for t, z in e.items()), key=lambda p: art(p[1]), reverse=True)

def gedruckt(jahr):
    roh = (Q / ('%02d.html' % ((jahr + 1) % 100))).read_bytes().decode('cp1252', 'replace')
    z = html.unescape(re.sub(r'<[^>]*>', '', roh)).replace('\r', '').split('\n')
    i = next(i for i, l in enumerate(z) if re.match(r'^\s*\d+\s*\.\s*(VfL )?Bor.*gladbach(?! ?(II|Am))', l))
    form = re.compile(r'^\s*(\d+)\s*\.\s*(.+?)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s*[-:]\s*(\d+)\s+(\d+)')
    aus = {}
    for l in z[max(0, i - 24):i + 24]:
        m = form.match(l)
        if m and int(m[1]) == len(aus) + 1: aus[m[2]] = [int(m[1])] + [int(x) for x in m.groups()[2:]]
    return aus

def main():
    roh = A.zweit(); aus, schief, sauber, paare = {}, [], 0, collections.Counter()
    for jahr in range(1965, 2008):
        zwei = roh[jahr]; lang = sorted({h for h, _ in zwei}); spiele = {k: v[1:] for k, v in zwei.items()}
        if len(spiele) < len(lang) * (len(lang) - 1):
            _, sp = A.rsssf(jahr); m = A.namen({t for p in sp for t in p[2:4]}, lang)
            for _, _, h, a, x, y, _ in sp: spiele.setdefault((m[h], m[a]), (x, y))
        t = rechnen(spiele, jahr); g = gedruckt(jahr)
        if len(spiele) != len(t) * (len(t) - 1) or len(g) != len(t): schief.append((jahr, 'Umfang', len(spiele), len(t), len(g)))
        # Bei völlig gleicher Bilanz gilt die gedruckte Reihenfolge, sonst nur die Regel der Zeit.
        folge = [z[2:] for z in g.values()]
        platz = lambda z: folge.index(z) if z in folge else 99
        for a, b in zip(range(len(t)), range(1, len(t))):
            if t[a][1][3:] == t[b][1][3:] and platz(t[a][1]) > platz(t[b][1]): t[a], t[b] = t[b], t[a]; print(jahr, 'gleichauf:', t[a], t[b])
        for n, (verein, z) in enumerate(t):
            if z in folge: folge.remove(z); sauber += 1
            else: schief.append((jahr, n + 1, verein, z))
        if folge: schief.append((jahr, 'nur gedruckt', folge))
        aus[jahr] = [[KURZ[v] if not (KURZ[v] == 'Meiderich' and jahr > 1965) else 'Duisburg', *z] for v, z in t]
    zweit = collections.defaultdict(dict)
    for r in csv.DictReader(open(Q / 'germany.csv', encoding='utf-8')):
        if int(r['Season']) >= 2008 and r['tier'] == '1': zweit[int(r['Season'])][(r['home'], r['visitor'])] = (int(r['hgoal']), int(r['vgoal']))
    for jahr in fertig(Q / 'liga'):
        spiele = {}
        for x in json.load(open(Q / f'liga/{jahr}.json')):
            if x['group']['groupOrderID'] > 34: continue  # Relegation
            e = [r for r in x['matchResults'] if r['resultTypeID'] == 2]
            spiele[(OL.get(x['team1']['teamId'], 'Gladbach'), OL.get(x['team2']['teamId'], 'Gladbach'))] = (e[0]['pointsTeam1'], e[0]['pointsTeam2'])
        t = rechnen(spiele, jahr)
        if len(spiele) != 306 or len(t) != 18: schief.append((jahr, 'Umfang', len(spiele), len(t)))
        soll = rechnen(zweit[jahr], jahr) or [(r['teamName'], [r[k] for k in ('won', 'draw', 'lost', 'goals', 'opponentGoals', 'points')]) for r in json.load(open(Q / f'oldb/tabelle-{jahr}.json'))]
        if len(soll) != 18: schief.append((jahr, 'zweite Tabelle', len(soll)))
        for n, ((v, z), (w, y)) in enumerate(zip(t, soll)):
            if z == y: sauber += 1; paare[(v, w)] += 1
            else: schief.append((jahr, n + 1, v, z, w, y))
        aus[jahr] = [[v, *z] for v, z in t]
    print(sorted(p for p in paare if p[0][:4] != p[1][:4]))
    print('Zeilen gleich', sauber, 'Auffällig', len(schief)); [print(' ', s) for s in schief]
    namen = sorted({z[0] for t in aus.values() for z in t})
    (ZIEL / 'tabellen.json').write_text(json.dumps(dict(vereine=namen, tabellen={j: [[namen.index(z[0]), *z[1:]] for z in t] for j, t in aus.items()}, hinweise=HINWEIS), ensure_ascii=False, separators=(',', ':')))

if __name__ == '__main__': main()
