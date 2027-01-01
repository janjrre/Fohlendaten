#!/usr/bin/env python3
"""Baut daten/geburtsorte.json: wo jeder Gladbacher geboren ist, von Mönchengladbach aus gesehen, und die Umrisse der Welt dazu.

Aufruf: python3 werkzeuge/geburtsorte.py <ne_50m_land.geojson>
  Umrisse: Natural Earth, gemeinfrei (github.com/nvkelso/natural-earth-vector, Ordner geojson)
  Orte:    werkzeuge/geburtsorte.json, von Hand geprüft: Ort => Breite, Länge, heutiges Land. Koordinaten von GeoNames, CC BY 4.0.
  Spieler: daten/gladbacher.json, Feld „o“. Fehlt ein Ort in der Tabelle, bricht der Bau ab und nennt ihn.

Die Karte zeigt die Richtung genau, die Entfernung aber zusammengeschoben: Jeder Ring ist zehnmal so weit weg wie der vorige.
Liegen Punkte aufeinander, rücken sie gerade so weit auseinander, dass man jeden antippen kann.
"""
import json, math, pathlib, sys

HIER = pathlib.Path(__file__).parent
DATEN = HIER.parent / 'theme/datencheck-theme/daten'
MITTE = (51.1854, 6.4417)  # Mönchengladbach bei GeoNames, wie in landkarte.py
ERDE, RAND, INNEN, AUSSEN = 6371.0088, 500, 3.0, 20037.0
PUNKT = 15.2  # Abstand zweier Punkte, in Einheiten der Karte


def lage(breite, laenge):
    """Entfernung in Kilometern und Richtung (0 = Norden, im Uhrzeigersinn) von Mönchengladbach aus."""
    a, b, d = math.radians(MITTE[0]), math.radians(breite), math.radians(laenge - MITTE[1])
    c = math.sin(a) * math.sin(b) + math.cos(a) * math.cos(b) * math.cos(d)
    return ERDE * math.acos(max(-1, min(1, c))), math.atan2(math.sin(d) * math.cos(b), math.cos(a) * math.sin(b) - math.sin(a) * math.cos(b) * math.cos(d))


def halb(km):
    return RAND * math.log10(max(km, INNEN) / INNEN) / math.log10(AUSSEN / INNEN)


def punkt(breite, laenge):
    km, w = lage(breite, laenge)
    return halb(km) * math.sin(w), -halb(km) * math.cos(w)


def duenn(p, genau):
    """Douglas-Peucker ohne Rekursion."""
    halten, stapel = {0, len(p) - 1}, [(0, len(p) - 1)]
    while stapel:
        i, j = stapel.pop()
        (ax, ay), (bx, by) = p[i], p[j]
        l = math.hypot(bx - ax, by - ay) or 1e-9
        weit, k = 0, None
        for m in range(i + 1, j):
            d = abs((bx - ax) * (ay - p[m][1]) - (ax - p[m][0]) * (by - ay)) / l if l > 1e-6 else math.hypot(p[m][0] - ax, p[m][1] - ay)
            if d > weit:
                weit, k = d, m
        if weit > genau:
            halten.add(k)
            stapel += [(i, k), (k, j)]
    return [p[i] for i in sorted(halten)]


def umrisse(datei):
    aus = []
    for f in json.load(open(datei, encoding='utf-8'))['features']:
        g = f['geometry']
        for poly in g['coordinates'] if g['type'] == 'MultiPolygon' else [g['coordinates']]:
            for ring in poly:
                p = []
                for (x1, y1, *_), (x2, y2, *_) in zip(ring, ring[1:]):
                    n = max(1, int(max(abs(x2 - x1), abs(y2 - y1)) / 2))
                    p += [punkt(y1 + (y2 - y1) * i / n, x1 + (x2 - x1) * i / n) for i in range(n)]
                if len(p) < 4:
                    continue
                p.append(p[0])
                flaeche = abs(sum(a[0] * b[1] - b[0] * a[1] for a, b in zip(p, p[1:]))) / 2
                mitte = len(p) // 2
                q = duenn(p[:mitte + 1], .9)[:-1] + duenn(p[mitte:], .9)
                if flaeche > 14 and len(q) > 3:
                    s, vor = '', None
                    for x, y in q:
                        x, y = round(x), round(y)
                        if vor is None:
                            s = f'M{x} {y}l'
                        elif (x, y) != vor:
                            s += f'{x - vor[0]} {y - vor[1]} '
                        else:
                            continue
                        vor = (x, y)
                    aus.append(s.strip().replace(' -', '-') + 'z')
    return ''.join(aus)


def ruecken(punkte):
    """Schiebt Punkte auseinander, bis sich keine zwei mehr überdecken. Jeder bleibt so nah wie möglich an seinem Ort."""
    lag = [list(p) for p in punkte]
    for i, p in enumerate(lag):  # gleiche Orte starten als Spirale
        p[0] += .01 * math.sqrt(i) * math.cos(i * 2.399963)
        p[1] += .01 * math.sqrt(i) * math.sin(i * 2.399963)
    for runde in range(1500):
        ruhig = True
        for i in range(len(lag)):
            for j in range(i):
                dx, dy = lag[i][0] - lag[j][0], lag[i][1] - lag[j][1]
                d = math.hypot(dx, dy)
                if d < PUNKT - .05:
                    ruhig = False
                    d = d or 1e-6
                    s = (PUNKT - d) / 2 / d
                    lag[i][0] += dx * s; lag[i][1] += dy * s; lag[j][0] -= dx * s; lag[j][1] -= dy * s
        if ruhig:
            break
        if runde < 900:
            for p, o in zip(lag, punkte):
                p[0] += (o[0] - p[0]) * .02; p[1] += (o[1] - p[1]) * .02
    return lag, runde


def schilder(lag):
    """Wo an jedem Ring die Entfernung steht: links oben, dort wo am wenigsten Punkte im Weg sind."""
    aus = []
    for km in (10, 100, 1000, 10000):
        frei = []
        for grad in range(-80, -14):
            x, y = halb(km) * math.sin(math.radians(grad)), -halb(km) * math.cos(math.radians(grad))
            frei.append((min(40, min(math.hypot(max(0, abs(a - x) - 48), max(0, abs(b - y) - 12)) for a, b in lag)), -abs(grad + 45), x, y))
        aus.append([km, *(round(z) for z in max(frei)[2:])])
    return aus


orte = json.load(open(HIER / 'geburtsorte.json', encoding='utf-8'))
leute = json.load(open(DATEN / 'gladbacher.json', encoding='utf-8'))['leute']
fehlt = sorted({x['o'] for x in leute.values() if x.get('o') and x['o'] not in orte})
if fehlt:
    sys.exit('In werkzeuge/geburtsorte.json fehlen: ' + ', '.join(fehlt))
da = [k for k, x in leute.items() if x.get('o')]
lag, runden = ruecken([punkt(*orte[leute[k]['o']][:2]) for k in da])
weg = [math.hypot(a - c, b - d) for (a, b), (c, d) in zip(lag, (punkt(*orte[leute[k]['o']][:2]) for k in da))]
gebraucht = sorted({leute[k]['o'] for k in da})
aus = {
    'orte': {o: [round(lage(*orte[o][:2])[0]), orte[o][2], round(math.degrees(lage(*orte[o][:2])[1]) % 360)] for o in gebraucht},
    'leute': {k: [round(x, 1), round(y, 1)] for k, (x, y) in zip(da, lag)},
    'ringe': schilder(lag),
    'land': umrisse(sys.argv[1]),
}
zeile = lambda d: '{\n' + ',\n'.join(json.dumps(k, ensure_ascii=False) + ':' + json.dumps(v, separators=(',', ':')) for k, v in d.items()) + '\n}'
(DATEN / 'geburtsorte.json').write_text('{"orte":' + zeile(aus['orte']) + ',\n"leute":' + zeile(aus['leute']) + ',\n"ringe":' + json.dumps(aus['ringe']) + ',\n"land":' + json.dumps(aus['land']) + '}\n', encoding='utf-8')
print(f"{len(da)} von {len(leute)} Spielern, {len(gebraucht)} Orte in {len({v[1] for v in aus['orte'].values()})} Ländern, {runden} Runden, weitester Rutsch {max(weg):.0f}, Umrisse {len(aus['land']) // 1000} KB")
