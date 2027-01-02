#!/usr/bin/env python3
"""Acht Titelrennen für /titelrennen/: alle 306 Spiele der Saison in der Reihenfolge, in der sie stattfanden.

Ein Schritt je Spiel von Gladbach. Er reicht wie dct_plaetze() im Theme bis Montag, unter der Woche bis Donnerstag, höchstens aber bis zum Tag
vor dem nächsten Spiel. So stehen hier dieselben Plätze wie auf den Seiten der Spielzeiten. Nach dem letzten Schritt ist die Saison zu Ende.
Ein Spiel sind vier Zeichen: Heim und Gast als Buchstabe (Platz in „vereine“), dann die Tore, 10 ist a, 12 ist c.
Die Ergebnisse stehen bei RSSSF und in engsoccerdata, weicht eines ab, bricht das Programm ab, ebenso wenn die Abschlusstabelle nicht der in tabellen.json gleicht.
Die Tage kommen aus termine() in alle_spiele.py.

Aufruf: titelrennen.py quellordner zielordner
"""
import collections, datetime, json, pathlib, sys
import alle_spiele as A
from spielnamen import KURZ

ZIEL = pathlib.Path(sys.argv[2])
JAHRE = (1969, 1970, 1973, 1974, 1975, 1976, 1977, 1983)
KURZ = KURZ | {A.WIR: 'Gladbach'}
AB = 'abcdefghijklmnopqr'

def termine(jahr, zwei):
    schief = []; _, gut, _, _, _ = A.termine(jahr, zwei, collections.Counter(), schief)
    if schief or len(gut) != 306: raise SystemExit(f'{jahr}: {len(gut)} Spiele, {schief}')
    return gut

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
