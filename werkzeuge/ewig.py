#!/usr/bin/env python3
"""Was der ewigen Tabelle fehlt: die Bundesliga in den Jahren, in denen Gladbach nicht dabei war (1963/64, 1964/65, 1999 bis 2001, 2007/08).

Alle anderen Abschlusstabellen stehen schon in tabellen.json. Die Ergebnisse kommen aus engsoccerdata, 1999 bis 2001 und 2007/08
verglichen mit den gedruckten Tabellen bei RSSSF. Die Summe aller Jahre stimmt bei jedem Verein mit der Liste der englischen Wikipedia
(Stand Sommer 2026) überein, bis auf zehn Tore der Bayern, die dort zu viel stehen.

Aufruf: ewig.py quellordner zielordner
"""
import collections, csv, json, pathlib, re, sys
from spielnamen import KURZ

Q, ZIEL = pathlib.Path(sys.argv[1]), pathlib.Path(sys.argv[2])
KURZ = KURZ | {'Preussen Munster': 'Münster', 'SpVgg Unterhaching': 'Unterhaching', 'Meidericher SV': 'Duisburg', 'Holstein Kiel': 'Kiel'}

def main():
    da = json.loads((ZIEL / 'tabellen.json').read_text()); erste = {int(j) for j, t in da['tabellen'].items() if 'Bayern' in {da['vereine'][z[0]] for z in t}}
    liga = collections.defaultdict(dict)
    for r in csv.DictReader(open(Q / 'germany.csv', encoding='utf-8')):
        if r['tier'] == '1' and int(r['Season']) not in erste: liga[int(r['Season'])][(KURZ[r['home']], KURZ[r['visitor']])] = (int(r['hgoal']), int(r['vgoal']))
    aus = {}
    for jahr, spiele in sorted(liga.items()):
        e = collections.defaultdict(lambda: [0] * 5)
        for (h, a), (x, y) in spiele.items():
            for t, g, q in ((h, x, y), (a, y, x)): z = e[t]; z[0] += g > q; z[1] += g == q; z[2] += g < q; z[3] += g; z[4] += q
        n = len(e); assert len(spiele) == n * (n - 1) and all(sum(z[:3]) == 2 * n - 2 for z in e.values()), jahr
        datei, gleich = Q / f'{(jahr + 1) % 100:02d}.html', 'nur eine Quelle'
        if datei.exists():
            zeilen = {tuple(map(int, m)) for m in re.findall(r'\s(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s*[-:]\s*(\d+)\s', datei.read_bytes().decode('cp1252', 'replace'))}
            fehlt = [(t, z) for t, z in e.items() if tuple(z) not in zeilen]; gleich = 'auch bei RSSSF'
            if fehlt: raise SystemExit(f'{jahr}: anders als bei RSSSF {fehlt}')
        aus[jahr] = [[t, *z] for t, z in sorted(e.items(), key=lambda p: (-3 * p[1][0] - p[1][1], p[1][4] - p[1][3], -p[1][3]))]
        print(jahr, n, 'Vereine', len(spiele), 'Spiele,', gleich)
    (ZIEL / 'ewig.json').write_text('{\n "quelle": "engsoccerdata, verglichen mit RSSSF",\n "jahre": {\n' + ',\n'.join(f'  "{j}": ' + json.dumps(t, ensure_ascii=False, separators=(',', ':')) for j, t in aus.items()) + '\n }\n}\n')

if __name__ == '__main__': main()
