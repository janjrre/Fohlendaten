#!/usr/bin/env python3
"""Baut daten/landkarte.json: Umrisse der Länder und die Orte aller Auswärtsspiele, in Kilometern von Mönchengladbach aus.

Aufruf: python3 werkzeuge/landkarte.py <ne_10m_admin_0_countries.geojson> <cities500.txt> <gegner.json>
  Umrisse:  Natural Earth, gemeinfrei (github.com/nvkelso/natural-earth-vector, Ordner geojson)
  Orte:     GeoNames, CC BY 4.0 (download.geonames.org/export/dump/cities500.zip)
  Gegner:   Liste aller Namen aus dem Spielarchiv und aus daten/pokal.json

Die Karte ist mittabstandstreu: Vom Mittelpunkt Mönchengladbach aus stimmen alle Entfernungen und Richtungen.
Neuer Gegner mit anderem Ortsnamen: unten in STADT eintragen, sonst zählt der Name des Vereins als Ort.
"""
import json, math, pathlib, sys

ZIEL = pathlib.Path(__file__).parent.parent / 'theme/datencheck-theme/daten/landkarte.json'
MITTE = (51.1854, 6.4417)  # Mönchengladbach bei GeoNames
ERDE = 6371.0088

STADT = {}
for stadt, namen in {
    'München': 'Bayern, 1860 München, Bayern Amateure', 'Hamburg': 'HSV, St. Pauli', 'Frankfurt': 'FSV Frankfurt',
    'Gelsenkirchen': 'Schalke, Eintracht Gelsenkirchen', 'Sinsheim': 'Hoffenheim', 'Krefeld': 'Uerdingen',
    'Berlin': 'Hertha, Union Berlin, Tennis Borussia Berlin, Tasmania Berlin, Blau-Weiß 90 Berlin', 'Freiburg': 'Freiburger FC',
    'Stuttgart': 'Stuttgarter Kickers', 'Bochum': 'Wattenscheid', 'Köln': 'Fortuna Köln', 'Duisburg': 'Meiderich', 'Leipzig': 'VfB Leipzig',
    'Wiesbaden': 'Wehen Wiesbaden', 'Hof': 'Bayern Hof', 'Düsseldorf': 'BV 04 Düsseldorf, Düsseldorf Amateure', 'Solingen': 'Union Solingen',
    'Haiger': 'Eintracht Haiger', 'Bremen': 'Bremen Amateure, Hastedt', 'Oer-Erkenschwick': 'Erkenschwick', 'Greifswald': 'Greifswalder SC',
    'Nürnberg': 'Nürnberg Amateure', 'Mannheim': 'VfR Mannheim', 'Mainz': 'Mainz Amateure, Schott Mainz', 'Potsdam': 'Babelsberg',
    'Bielefeld': 'Fichte Bielefeld', 'Augsburg': 'Larnaka', 'Drochtersen': 'Drochtersen/Assel', 'Achern': 'Oberachern', 'Heusweiler': 'Kutzhof', 'Herrenberg': 'Gültstein',
    'Enkenbach-Alsenborn': 'Alsenborn', 'Spiesen-Elversberg': 'Elversberg',
    'Liverpool': 'Everton', 'Mailand': 'Inter Mailand, AC Mailand', 'Kopenhagen': 'Hvidovre', 'Enschede': 'Twente Enschede', 'Glasgow': 'Glasgow Rangers, Celtic',
    'Belfast': 'Glentoran Belfast', 'Cork': 'Cork Hibernians', 'Saragossa': 'Real Saragossa', 'Ostrau': 'Banik Ostrau', 'Turin': 'Juventus, AC Turin',
    'Madrid': 'Real Madrid', 'Wien': 'Austria Wien', 'Kiew': 'Dynamo Kiew, Donezk', 'Budapest': 'Vasas Budapest', 'Belgrad': 'Roter Stern Belgrad, Partizan Belgrad',
    'Graz': 'Sturm Graz, Wolfsberg', 'Lissabon': 'Benfica', 'Manchester': 'Manchester City', 'Dundee': 'Dundee United', 'Lodz': 'Widzew Lodz', 'Posen': 'Lech Posen',
    'Rotterdam': 'Sparta Rotterdam, Feyenoord', 'Barcelona': 'Espanyol Barcelona', 'Athen': 'AEK Athen', 'London': 'Arsenal', 'Istanbul': 'Fenerbahçe, Başakşehir',
    'Rom': 'Lazio Rom, AS Rom', 'Bern': 'Young Boys Bern', 'Reykjavík': 'Vestmannaeyjar', 'Skopje': 'Kratovo', 'Nikosia': 'AEL Limassol, Apollon Limassol',
}.items():
    STADT.update({n: stadt for n in namen.split(', ')})

# Wie der Ort bei GeoNames heißt, wenn er dort anders steht oder außerhalb Deutschlands liegt.
SUCHE = {
    'Frankfurt': 'DE Frankfurt am Main', 'Freiburg': 'DE Freiburg', 'Offenbach': 'DE Offenbach', 'Verl': 'DE Verl', 'Augsburg': 'DE Augsburg',
    'Liverpool': 'GB', 'Manchester': 'GB', 'Glasgow': 'GB', 'Aberdeen': 'GB', 'Dundee': 'GB', 'Belfast': 'GB', 'London': 'GB', 'Cork': 'IE',
    'Mailand': 'IT Milan', 'Turin': 'IT Turin', 'Rom': 'IT Rome', 'Florenz': 'IT Florence', 'Kopenhagen': 'DK Copenhagen', 'Reykjavík': 'IS Reykjavík',
    'Enschede': 'NL', 'Rotterdam': 'NL', 'Brügge': 'BE Brugge', 'Lyon': 'FR', 'Marseille': 'FR', 'Saint-Étienne': 'FR', 'Monaco': 'MC',
    'Innsbruck': 'AT', 'Wien': 'AT Vienna', 'Graz': 'AT', 'Zürich': 'CH', 'Bern': 'CH', 'Madrid': 'ES', 'Barcelona': 'ES', 'Saragossa': 'ES Zaragoza',
    'Sevilla': 'ES', 'Villarreal': 'ES Vila-real', 'Lissabon': 'PT Lisbon', 'Guimarães': 'PT', 'Ostrau': 'CZ Ostrava', 'Banská Bystrica': 'SK',
    'Breslau': 'PL Wrocław', 'Lodz': 'PL Łódź', 'Posen': 'PL Poznań', 'Budapest': 'HU', 'Belgrad': 'RS Belgrade', 'Sarajevo': 'BA', 'Craiova': 'RO',
    'Skopje': 'MK', 'Athen': 'GR Athens', 'Istanbul': 'TR', 'Kiew': 'UA Kyiv', 'Nikosia': 'CY Nicosia', 'Stavanger': 'NO',
}
# Orte, die es mehrfach gibt oder die GeoNames ohne Einwohner führt.
FEST = {'Schönberg': (53.84922, 10.93123), 'Roßbach': (50.58, 7.42), 'Herrenberg': (48.5952, 8.8665)}


def lage(breite, laenge):
    """Kilometer nach Osten und nach Süden von Mönchengladbach, mittabstandstreu."""
    a, l0, b, l = (math.radians(x) for x in (*MITTE, breite, laenge))
    c = math.acos(max(-1, min(1, math.sin(a) * math.sin(b) + math.cos(a) * math.cos(b) * math.cos(l - l0))))
    k = ERDE * (c / math.sin(c) if c > 1e-9 else 1)
    return k * math.cos(b) * math.sin(l - l0), -k * (math.cos(a) * math.sin(b) - math.sin(a) * math.cos(b) * math.cos(l - l0))


def glatt(punkte, eps):
    """Lässt Punkte weg, die weniger als eps Kilometer von der Linie abweichen (Douglas-Peucker)."""
    halten, stapel = [False] * len(punkte), [(0, len(punkte) - 1)]
    halten[0] = halten[-1] = True
    while stapel:
        i, j = stapel.pop()
        (x1, y1), (x2, y2) = punkte[i], punkte[j]
        laenge = math.hypot(x2 - x1, y2 - y1)
        weit, wo = 0, None
        for k in range(i + 1, j):
            x, y = punkte[k]
            d = abs((x2 - x1) * (y1 - y) - (x1 - x) * (y2 - y1)) / laenge if laenge else math.hypot(x - x1, y - y1)
            if d > weit:
                weit, wo = d, k
        if weit > eps:
            halten[wo] = True
            stapel += [(i, wo), (wo, j)]
    return [p for p, h in zip(punkte, halten) if h]


def umrisse(datei):
    laender = {}
    for f in json.loads(pathlib.Path(datei).read_text(encoding='utf-8'))['features']:
        e = f['properties']
        kurz = e.get('ISO_A2_EH') or e.get('ISO_A2')
        teile = [f['geometry']['coordinates']] if f['geometry']['type'] == 'Polygon' else f['geometry']['coordinates']
        for teil in teile:
            ring = teil[0]
            if not any(-26 < x < 48 and 32 < y < 67 for x, y in ring):
                continue
            punkte = [lage(y, x) for x, y in ring if -40 < x < 62 and 24 < y < 74]
            if len(punkte) < 4:
                continue
            flaeche = abs(sum(a[0] * b[1] - b[0] * a[1] for a, b in zip(punkte, punkte[1:] + punkte[:1]))) / 2
            if flaeche < (150 if kurz == 'DE' else 1500):
                continue
            # Deutschland und die Nachbarn genauer als der Rand der Karte. Nach dem ersten Punkt stehen nur Schritte da.
            fertig = glatt(punkte, 1 if kurz == 'DE' else 1.6 if kurz in ('NL', 'BE', 'LU', 'FR', 'CH', 'AT', 'CZ', 'PL', 'DK') else 7)
            if len(fertig) > 3:
                ganz = [(round(x), round(y)) for x, y in fertig]
                schritte = [(x - a, y - b) for (a, b), (x, y) in zip([(0, 0)] + ganz, ganz)]
                laender.setdefault('DE' if kurz == 'DE' else 'andere', []).append([z for p in schritte for z in p])
    return laender


def main():
    laender, orte, gegner = sys.argv[1:4]
    verzeichnis = {}
    for zeile in open(orte, encoding='utf-8'):
        t = zeile.rstrip('\n').split('\t')
        for n in {t[1], t[2], *t[3].split(',')}:
            verzeichnis.setdefault((t[8], n), []).append((int(t[14] or 0), t[1] == n, float(t[4]), float(t[5])))
    vereine = {n: STADT.get(n, n) for n in json.loads(pathlib.Path(gegner).read_text(encoding='utf-8'))}
    lagen = {}
    for stadt in sorted({*vereine.values()}):
        if stadt in FEST:
            wo = FEST[stadt]
        else:
            land, _, name = SUCHE.get(stadt, 'DE').partition(' ')
            treffer = verzeichnis.get((land, name or stadt))
            if not treffer:
                sys.exit(f'Ort nicht gefunden: {stadt} ({land})')
            genau = [t for t in treffer if t[1]] or treffer
            wo = max(genau)[2:]
        x, y = lage(*wo)
        lagen[stadt] = [round(x, 1), round(y, 1), 1 if SUCHE.get(stadt, 'DE')[:2] == 'DE' else 0]
    daten = {'orte': lagen, 'vereine': {n: s for n, s in vereine.items() if n != s}, 'land': umrisse(laender)}
    teile = [f'{json.dumps(k)}: ' + json.dumps(v, ensure_ascii=False, separators=(',', ':')) for k, v in daten.items()]
    ZIEL.write_text('{' + ',\n'.join(teile) + '}\n', encoding='utf-8')
    print(len(lagen), 'Orte,', sum(len(r) // 2 for l in daten['land'].values() for r in l), 'Punkte,', ZIEL.stat().st_size // 1024, 'KB')


if __name__ == '__main__':
    main()
