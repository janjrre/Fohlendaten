#!/usr/bin/env python3
"""Für /auf-dem-papier/: auf welchem Platz Gladbach und der Gegner vor jedem Ligaspiel standen.

Gemeint ist die Tabelle nach Gladbachs Spiel davor, so wie dct_plaetze() im Theme sie schneidet: bis Montag, unter der Woche bis
Donnerstag, höchstens bis zum Tag vor dem nächsten Spiel. Gladbachs Platz muss überall der aus
alle-spiele.json sein. papier.json hat je Spielzeit den Platz des Gegners vor jedem Spiel, vor dem ersten steht 0.
Die Punktabzüge von Dresden, Kaiserslautern und Koblenz stehen mit ihrem Tag in ABZUG in alle_spiele.py.

Aufruf nach alle_spiele.py: papier.py quellordner zielordner/alle_1965_2007.json theme/datencheck-theme/daten
"""
import collections, datetime, json, pathlib, sys
from spielnamen import KURZ, OL, fertig

Q, ALT, DATEN = map(pathlib.Path, sys.argv[1:4])
from alle_spiele import ABZUG
WIR = 'Gladbach'

def kurz(n):
    return WIR if n == 'Bor. Monchengladbach' else 'Duisburg' if KURZ[n] == 'Meiderich' else KURZ[n]

def partien():
    for j, sp in json.loads(ALT.read_text())['partien'].items():
        yield int(j), [(d, kurz(h), kurz(a), x, y) for d, h, a, x, y in sp]
    for j in fertig(Q / 'liga'):
        aus = []
        for m in json.loads((Q / f'liga/{j}.json').read_text()):
            e = [r for r in m['matchResults'] if r['resultTypeID'] == 2]
            if m['group']['groupOrderID'] <= 34 and e:
                aus.append((m['matchDateTime'][:10], OL.get(m['team1']['teamId'], WIR), OL.get(m['team2']['teamId'], WIR), e[0]['pointsTeam1'], e[0]['pointsTeam2']))
        yield j, sorted(aus)

def grenze(d, n):
    """Der letzte Tag, der noch zum Spieltag von d zählt, wenn das nächste Spiel am Tag n ist."""
    a, b, w = datetime.date.fromisoformat(d), datetime.date.fromisoformat(n), datetime.date.fromisoformat(d).isoweekday()
    return min(a + datetime.timedelta(8 - w if w > 4 else 0 if w == 1 else 4 - w), b - datetime.timedelta(1)).isoformat()

def platz(sp, jahr, bis, wer):
    e = collections.defaultdict(lambda: [0, 0, 0])
    for d, h, a, x, y in sp:
        if d <= bis:
            for t, g, q in ((h, x, y), (a, y, x)):
                z = e[t]; z[0] += (3 if jahr >= 1995 else 2) * (g > q) + (g == q); z[1] += g; z[2] += q
    for t, liste in ABZUG.get(jahr, {}).items(): e[kurz(t)][0] -= next((p for ab, p in reversed(liste) if bis >= ab), 0)
    for v in {v for p in sp for v in p[1:3]}: e[v]
    art = (lambda z: (z[0], z[1] / z[2] if z[2] else 99 if z[1] else 1, z[1])) if jahr < 1969 else (lambda z: (z[0], z[1] - z[2], z[1]))
    return [1 + sum(art(z) > art(e[w]) for z in e.values()) for w in wer]

def main():
    d = json.loads((DATEN / 'alle-spiele.json').read_text()); aus = {}; n = 0
    for jahr, sp in partien():
        wir = [p for p in sp if WIR in p[1:3]]; aus[jahr] = [0]
        for davor, (tag, h, a, _, _) in zip(wir, wir[1:]):
            bis = grenze(davor[0], tag); ich, er = platz(sp, jahr, bis, (WIR, a if h == WIR else h)); n += 1
            soll = [s for s in d['stand'][str(jahr)] if s[0] <= int(bis.replace('-', ''))][-1][1:]  # Zwei Plätze stehen dort, wenn die Quellen bei einem Spieltag verschiedene Tage nennen.
            if ich not in soll: raise SystemExit(f'{tag}: Gladbach auf Platz {ich}, in alle-spiele.json auf Platz {soll}')
            aus[jahr].append(er)
    (DATEN / 'papier.json').write_text('{\n "quelle": "RSSSF und engsoccerdata, seit 2008/09 OpenLigaDB (ODbL 1.0)",\n "gegner": {\n' + ',\n'.join(f'  "{j}": ' + json.dumps(z, separators=(',', ':')) for j, z in aus.items()) + '\n }\n}\n')
    print(len(aus), 'Spielzeiten,', n, 'Spiele, Gladbachs Platz stimmt überall')

if __name__ == '__main__': main()
