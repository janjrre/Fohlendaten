#!/usr/bin/env python3
"""Acht Titelrennen für /titelrennen/: alle 306 Spiele der Saison in der Reihenfolge, in der sie stattfanden.

Ein Schritt je Spiel von Gladbach. Er reicht wie dct_plaetze() im Theme bis Montag, unter der Woche bis Donnerstag, höchstens aber bis zum Tag
vor dem nächsten Spiel. So stehen hier dieselben Plätze wie auf den Seiten der Spielzeiten. Nach dem letzten Schritt ist die Saison zu Ende.
Ein Spiel sind vier Zeichen: Heim und Gast als Buchstabe (Platz in „vereine“), dann die Tore, 10 ist a, 12 ist c.
Die Ergebnisse stehen bei RSSSF und in engsoccerdata, weicht eines ab, bricht das Programm ab, ebenso wenn die Abschlusstabelle nicht der in tabellen.json gleicht.
Bei den Tagen gilt dieselbe Regel wie in alle_spiele.py.

Aufruf: titelrennen.py quellordner zielordner
"""
import collections, datetime, json, pathlib, statistics, sys
import alle_spiele as A
from spielnamen import KURZ

ZIEL = pathlib.Path(sys.argv[2])
JAHRE = (1969, 1970, 1973, 1974, 1975, 1976, 1977, 1983)
KURZ = KURZ | {A.WIR: 'Gladbach'}
AB = 'abcdefghijklmnopqr'

def termine(jahr, zwei):
    _, sp = A.rsssf(jahr); m = A.namen({t for p in sp for t in p[2:4]}, sorted({h for h, _ in zwei}))
    eigen, runden = {}, collections.defaultdict(list)
    for r, d, h, a, x, y, _ in sp:
        k = (m[h], m[a]); eigen[k] = (d, x, y); runden[r].append(k)
        if zwei[k][1:] != (x, y): raise SystemExit(f'{jahr} {k}: {zwei[k][1:]} und {(x, y)}')
    if len(eigen) != 306 or set(eigen) != set(zwei): raise SystemExit(f'{jahr}: {len(eigen)} Spiele')
    runde_von = {k: r for r, ks in runden.items() for k in ks}; aus = {}
    for k, (d, x, y) in eigen.items():
        d2 = zwei[k][0]
        if d != d2:
            rest = [eigen[q][0].toordinal() for q in runden[runde_von[k]] if q != k and eigen[q][0] == zwei[q][0]]
            mitte = statistics.median(rest) if len(rest) >= 3 else None
            a, b = (abs(x.toordinal() - mitte) if x and mitte else 999 for x in (d, d2))
            fest = A.DFB.get((jahr, 'H' if k[0] == A.WIR else 'A', k[1] if k[0] == A.WIR else k[0])) if A.WIR in k else None
            d = datetime.date.fromisoformat(fest) if fest else d if a <= 2 < b - 3 else d2 if b <= 2 < a - 3 or not d else d if d.weekday() in (4, 5, 6) and d2.weekday() not in (4, 5, 6) else d2
        aus[k] = (d, x, y)
    return aus

def main():
    roh = A.zweit(); alle = {}; fertig = json.loads((ZIEL / 'tabellen.json').read_text())
    for jahr in JAHRE:
        sp = termine(jahr, roh[jahr]); vereine = sorted({h for h, _ in sp}, key=lambda v: (v != A.WIR, KURZ[v]))
        wir = sorted(d for k, (d, _, _) in sp.items() if A.WIR in k); tag = datetime.timedelta(1)
        grenzen = [min(d + tag * ((8 if d.isoweekday() > 4 else 1 if d.isoweekday() == 1 else 4) - d.isoweekday()), n - tag) for d, n in zip(wir, wir[1:])] + [datetime.date(2100, 1, 1)]
        schritte = [''] * 34
        for (h, a), (d, x, y) in sorted(sp.items(), key=lambda p: (p[1][0], p[0])):
            i = next(i for i, g in enumerate(grenzen) if d <= g)
            schritte[i] += AB[vereine.index(h)] + AB[vereine.index(a)] + '0123456789abcdef'[x] + '0123456789abcdef'[y]
        e = collections.defaultdict(lambda: [0] * 6)
        for s in schritte:
            for h, a, x, y in (s[i:i + 4] for i in range(0, len(s), 4)):
                for t, g, q in ((h, int(x, 16), int(y, 16)), (a, int(y, 16), int(x, 16))):
                    z = e[t]; z[0] += g > q; z[1] += g == q; z[2] += g < q; z[3] += g; z[4] += q; z[5] += 2 * (g > q) + (g == q)
        mein = {KURZ[vereine[AB.index(t)]]: z for t, z in e.items()}; soll = {fertig['vereine'][z[0]]: z[1:] for z in fertig['tabellen'][str(jahr)]}
        if mein != soll: raise SystemExit(f'{jahr}: Die Abschlusstabelle stimmt nicht mit tabellen.json')
        alle[jahr] = dict(vereine=[KURZ[v] for v in vereine], tage=[d.isoformat() for d in wir], spiele=schritte)
        print(jahr, sum(map(len, schritte)) // 4, 'Spiele, Tabelle stimmt')
    (ZIEL / 'titelrennen.json').write_text('{\n "quelle": "RSSSF und engsoccerdata, Ergebnisse in beiden gleich",\n "jahre": {\n' + ',\n'.join(f'  "{j}": ' + json.dumps(z, ensure_ascii=False, separators=(',', ':')) for j, z in alle.items()) + '\n }\n}\n')

if __name__ == '__main__': main()
