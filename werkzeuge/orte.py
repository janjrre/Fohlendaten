"""Zeichnet den Stadtplan für die Seite „Gladbachs Orte“ (theme/datencheck-theme/bilder/orte.svg) aus Daten von OpenStreetMap.

Aufruf:  python3 -I werkzeuge/orte.py ORDNER

Die Daten liegen danach in ORDNER und werden beim nächsten Mal wiederverwendet. Nur holen, wenn sich die Karte wirklich ändern soll:
Es sind vier Anfragen an einen öffentlichen Server. Die Daten stehen unter der ODbL, der Nachweis „© OpenStreetMap-Mitwirkende“ steht
auf der Seite unter der Karte. Der Ausschnitt muss zu DCT_ORTE_RAHMEN in inc/orte.php passen, das prüft test/theme.php.
"""
import gzip
import json
import math
import os
import sys
import time
import urllib.parse
import urllib.request
from collections import defaultdict

O, W, S, N = 6.462, 6.372, 51.158, 51.218  # Ausschnitt
H = 1000 * (N - S) * 111.2 / ((O - W) * 69.75)  # Höhe bei Breite 1000
SERVER = 'https://maps.mail.ru/osm/tools/overpass/api/interpreter'
WEIT = '(51.155,6.365,51.225,6.475)'
FRAGEN = {
    'strassen': f'way["highway"~"^(motorway|trunk|primary|secondary|tertiary)$"]{WEIT};',
    'bahn': f'way["railway"="rail"]["service"!~"."]{WEIT};',
    'gassen': 'way["highway"~"^(residential|unclassified|pedestrian|living_street)$"](51.158,6.372,51.218,6.462);',
    'flaechen': f'(way["leisure"~"^(park|stadium|pitch)$"]{WEIT};way["natural"="water"]{WEIT};way["landuse"~"^(cemetery|forest|military)$"]{WEIT};way["natural"="wood"]{WEIT};);',
}


def lade(ordner, name):
    datei = os.path.join(ordner, name + '.json')
    if not os.path.exists(datei):
        daten = urllib.parse.urlencode({'data': '[out:json][timeout:50];' + FRAGEN[name] + 'out geom;'}).encode()
        with urllib.request.urlopen(urllib.request.Request(SERVER, daten, {'User-Agent': 'stadtplan/1.0'}), timeout=60) as a:
            roh = a.read()
        json.loads(roh)
        with open(datei, 'wb') as f:
            f.write(roh)
        time.sleep(4)
    with open(datei, encoding='utf-8') as f:
        return json.load(f)['elements']


def xy(lat, lon):
    return ((lon - W) / (O - W) * 1000, (N - lat) / (N - S) * H)


def duenn(p, e):
    """Lässt Punkte weg, die weniger als e neben der Linie liegen (Douglas-Peucker)."""
    if len(p) < 3:
        return p
    (x1, y1), (x2, y2) = p[0], p[-1]
    lang = math.hypot(x2 - x1, y2 - y1)
    m, i = 0, 0
    for k in range(1, len(p) - 1):
        x, y = p[k]
        d = abs((x2 - x1) * (y1 - y) - (x1 - x) * (y2 - y1)) / lang if lang else math.hypot(x - x1, y - y1)
        if d > m:
            m, i = d, k
    return duenn(p[:i + 1], e)[:-1] + duenn(p[i:], e) if m > e else [p[0], p[-1]]


def drin(p):
    return any(-15 < x < 1015 and -15 < y < H + 15 for x, y in p)


def weg(p, zu=False, e=.7):
    p = duenn(p[:len(p) // 2 + 1], e)[:-1] + duenn(p[len(p) // 2:], e) if zu else duenn(p, e)
    s, a = '', None
    for x, y in p:
        x, y = round(x), round(y)
        if a is None:
            s += f'M{x} {y}'
        elif (x, y) != a:
            s += f'l{x - a[0]} {y - a[1]}'
        a = (x, y)
    return s.replace(' -', '-') + ('z' if zu else '') if 'l' in s else ''


def verbinde(ws):
    """Aneinanderstoßende Stücke zu einem Zug, das spart die Hälfte der Datei."""
    offen = [w for w in ws if len(w) > 1]
    gut = True
    while gut:
        gut = False
        start = defaultdict(list)
        for i, w in enumerate(offen):
            start[w[0]].append(i)
            start[w[-1]].append(i)
        fertig, neu = set(), []
        for i, w in enumerate(offen):
            if i in fertig:
                continue
            fertig.add(i)
            while True:
                k = [j for j in start[w[-1]] if j not in fertig]
                if not k:
                    break
                fertig.add(k[0])
                v = offen[k[0]]
                w = w + (v[1:] if v[0] == w[-1] else v[::-1][1:])
                gut = True
            neu.append(w)
        offen = neu
    return offen


def punkte(e):
    return [xy(g['lat'], g['lon']) for g in e.get('geometry', [])]


def flaeche(p):
    return abs(sum(a[0] * b[1] - b[0] * a[1] for a, b in zip(p, p[1:]))) / 2


def zeichne(ordner):
    linien = {'gassen': [punkte(e) for e in lade(ordner, 'gassen')], 'klein': [], 'mittel': [], 'gross': []}
    for e in lade(ordner, 'strassen'):
        t = e['tags']['highway']
        linien['gross' if t in ('motorway', 'trunk') else 'mittel' if t in ('primary', 'secondary') else 'klein'].append(punkte(e))
    gruen, wasser = [], []
    for e in lade(ordner, 'flaechen'):
        t, p = e['tags'], punkte(e)
        if len(p) < 4 or p[0] != p[-1] or flaeche(p) < 250 or not drin(p):
            continue
        if t.get('natural') == 'water':
            wasser.append(p)
        elif t.get('leisure') == 'park' or t.get('landuse') in ('cemetery', 'forest') or t.get('natural') == 'wood':
            gruen.append(p)
    hoch = round(H)
    aus = f'<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="{hoch}" viewBox="0 0 1000 {hoch}"><rect width="1000" height="{hoch}" fill="#0a1210"/>'
    aus += '<path fill="#13271e" d="' + ''.join(weg(p, True, 1.5) for p in gruen) + '"/>'
    aus += '<path fill="#1d3a44" d="' + ''.join(weg(p, True, 1) for p in wasser) + '"/>'
    aus += '<g fill="none" stroke-linejoin="round" stroke-linecap="round">'
    for name, farbe, breit in (('gassen', '#2b3833', 1.2), ('klein', '#3b4b43', 2), ('mittel', '#4d6057', 3.2), ('gross', '#61756b', 5)):
        aus += f'<path stroke="{farbe}" stroke-width="{breit}" d="' + ''.join(weg(p) for p in verbinde([p for p in linien[name] if drin(p)])) + '"/>'
    bahn = verbinde([p for p in map(punkte, lade(ordner, 'bahn')) if drin(p)])
    return aus + '<path stroke="#6d7d75" stroke-width="2" stroke-dasharray="7 5" stroke-linecap="butt" d="' + ''.join(weg(p) for p in bahn) + '"/></g></svg>'


if __name__ == '__main__':
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    os.makedirs(sys.argv[1], exist_ok=True)
    bild = zeichne(sys.argv[1])
    with open(os.path.join(os.path.dirname(os.path.abspath(__file__)), '../theme/datencheck-theme/bilder/orte.svg'), 'w', encoding='utf-8') as f:
        f.write(bild)
    print(f'orte.svg: {len(bild)} Zeichen, gepackt {len(gzip.compress(bild.encode()))} Byte')
