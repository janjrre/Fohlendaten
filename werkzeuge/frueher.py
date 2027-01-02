"""Ergänzt daten/spielzeiten.json um die Spielzeiten 1995/96 bis 2007/08.

Aufruf nach spielzeiten.py: python3 -I werkzeuge/frueher.py punkte-je-spiel-1995-2007.csv abstiegskampf-saisons.csv
Die erste Datei hat je Verein und Saison die Punkte nach dem 1. bis 34. Spiel (p1 bis p34) und einen Punktabzug,
die zweite die Endstände der Plätze 15 bis 18, gegen die hier alles geprüft wird. Quellen: RSSSF und OpenLigaDB.
"""
import csv
import json
import pathlib
import sys
from collections import defaultdict

ZIEL = pathlib.Path(__file__).resolve().parent.parent / 'theme/datencheck-theme/daten/spielzeiten.json'
daten = json.loads(ZIEL.read_text('utf-8'))
daten['zeiten'] = [z for z in daten['zeiten'] if z['jahr'] >= 2008]
namen = {int(k): v for k, v in daten['namen'].items() if int(k) < 90000}
nummer = {v: k for k, v in namen.items()}

jahre = defaultdict(list)
for z in csv.DictReader(open(sys.argv[1], encoding='utf-8')):
    reihe = [int(z[f'p{i}']) for i in range(1, 35)]
    assert all(b - a in (0, 1, 3) for a, b in zip([0] + reihe, reihe)), z['verein']
    reihe = [p - abs(int(z['punktabzug'] or 0)) for p in reihe]  # Kaiserslautern begann 2003/04 mit drei Minuspunkten.
    z['verein'] = z['verein'].replace('Hamburg', 'HSV')
    if z['verein'] not in nummer:
        nummer[z['verein']] = 90000 + sum(k >= 90000 for k in namen) + 1
        namen[nummer[z['verein']]] = z['verein']
    jahre[int(z['saison'][:4])].append((int(z['endplatz']), nummer[z['verein']], reihe))
alt = []
for jahr, vereine in sorted(jahre.items()):
    vereine.sort()
    assert [v[0] for v in vereine] == list(range(1, 19)), jahr
    ende = [v[2][-1] for v in vereine]
    assert ende == sorted(ende, reverse=True), (jahr, ende)
    alt.append({'jahr': jahr, 'vereine': [[v[1], v[2]] for v in vereine]})
daten['zeiten'] = alt + daten['zeiten']
daten['namen'] = {str(k): v for k, v in namen.items()}
assert [z['jahr'] for z in daten['zeiten']] == list(range(1995, 1995 + len(daten['zeiten'])))

grenzen = {int(z['saison'][:4]): z for z in csv.DictReader(open(sys.argv[2], encoding='utf-8'))}
for z in daten['zeiten']:
    soll = grenzen[z['jahr']]
    nach14 = sorted((v[1][13] for v in z['vereine']), reverse=True)
    for platz in (15, 16, 17, 18):
        verein, punkte = z['vereine'][platz - 1]
        ist = (daten['namen'][str(verein)], punkte[-1], nach14[platz - 1])
        assert ist == (soll[f'platz{platz}'].replace('Hamburg', 'HSV').replace('Union Berlin', 'Union'), int(soll[f'punkte{platz}']), int(soll[f'nach14_platz{platz}'])), (z['jahr'], platz, ist)
daten['quelle'] = 'OpenLigaDB (ODbL 1.0), vor 2003/04 RSSSF'
ZIEL.write_text(json.dumps(daten, ensure_ascii=False, separators=(',', ':')), 'utf-8')
print(len(daten['zeiten']), 'Spielzeiten,', len(namen), 'Vereine,', ZIEL.stat().st_size, 'Byte')
schwach = [(v[1][13], v[1][-1], i + 1, daten['namen'][str(v[0])], z['jahr']) for z in daten['zeiten'] for i, v in enumerate(z['vereine']) if v[1][13] <= 7]
print(sorted(schwach, key=lambda s: -s[1]))
print([(z['jahr'], v[1][13], v[1][-1], i + 1) for z in daten['zeiten'] for i, v in enumerate(z['vereine']) if v[0] == 87])
