#!/usr/bin/env python3
"""Alle Bundesligaspiele seit 1963/64 in einer Liste, für werkzeuge/chancen.php.

Bis 2007/08 engsoccerdata, geprüft in tabellen.py gegen die gedruckten Tabellen bei RSSSF, Lücken von dort.
Danach OpenLigaDB. Gladbachs Spiele tragen das Datum aus dem Vereinsspielplan des DFB.

Aufruf: chancen.py quellordner zielordner        schreibt zielordner/liga.json: Jahr => [Datum, Heim, Gast, Tore, Tore]
"""
import collections, csv, json, pathlib, sys
import alle_spiele as A
from spielnamen import KURZ, OL, fertig

Q, ZIEL = pathlib.Path(sys.argv[1]), pathlib.Path(sys.argv[2])
NAME = {k: 'Duisburg' if v == 'Meiderich' else v for k, v in (KURZ | {A.WIR: 'Gladbach', 'Meidericher SV': 'Meiderich'}).items()}

def main():
    roh = collections.defaultdict(dict)
    for r in csv.DictReader(open(Q / 'germany.csv', encoding='utf-8')):
        if r['tier'] == '1' and int(r['Season']) < 2008:
            roh[int(r['Season'])][(r['home'], r['visitor'])] = (r['Date'], int(r['hgoal']), int(r['vgoal']))
    aus = {}
    for jahr, spiele in sorted(roh.items()):
        wer = sorted({v for k in spiele for v in k})
        for (j, ort, gegner), tag in A.DFB.items():
            k = (A.WIR, gegner) if ort == 'H' else (gegner, A.WIR)
            if j == jahr and k in spiele: spiele[k] = (tag, *spiele[k][1:])
        if len(spiele) < len(wer) * (len(wer) - 1):
            _, sp = A.rsssf(jahr); m = A.namen({t for p in sp for t in p[2:4]}, wer)
            for _, tag, h, a, x, y, _ in sp: spiele.setdefault((m[h], m[a]), (tag.isoformat(), x, y))
        if len(spiele) != len(wer) * (len(wer) - 1): raise SystemExit(f'{jahr}: {len(spiele)} Spiele, {len(wer)} Vereine')
        aus[jahr] = sorted([d, NAME.get(h, h), NAME.get(a, a), x, y] for (h, a), (d, x, y) in spiele.items())
    for jahr in fertig(Q / 'liga'):
        aus[jahr] = []
        for x in json.load(open(Q / f'liga/{jahr}.json')):
            if x['group']['groupOrderID'] > 34: continue  # Relegation
            e = [r for r in x['matchResults'] if r['resultTypeID'] == 2]
            aus[jahr].append([x['matchDateTime'][:10], OL.get(x['team1']['teamId'], 'Gladbach'), OL.get(x['team2']['teamId'], 'Gladbach'), e[0]['pointsTeam1'], e[0]['pointsTeam2']])
        aus[jahr].sort()
        if len(aus[jahr]) != 306: raise SystemExit(f'{jahr}: {len(aus[jahr])} statt 306 Spiele')
    json.dump(aus, open(ZIEL / 'liga.json', 'w'), ensure_ascii=False)
    print(len(aus), 'Spielzeiten,', sum(map(len, aus.values())), 'Spiele')

if __name__ == '__main__': main()
