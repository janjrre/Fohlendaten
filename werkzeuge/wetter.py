#!/usr/bin/env python3
"""Baut daten/wetter.json: das Wetter an jedem Spieltag seit 1965, gemessen an der nächsten Station des Deutschen Wetterdienstes.

Aufruf: php werkzeuge/wetter.php <WordPress-Ordner> > spiele.json
        python3 -I werkzeuge/wetter.py spiele.json <Ordner zum Zwischenspeichern>
  Quelle: Deutscher Wetterdienst, Climate Data Center, tägliche Stationsmessungen (KL), Lizenz CC BY 4.0
          https://opendata.dwd.de/climate_environment/CDC/observations_germany/climate/daily/kl/
  Im Ordner liegen danach die geladenen Stationen. Für neue Spiele vorher die Dateien *_akt.zip, hist.html und akt.html löschen.

Je Tag: [Ort der Station, Kilometer, Höchsttemperatur * 10, Regen in mm * 10, Schnee in cm, stärkste Böe in km/h, Sonnenstunden * 10, [Ort für Schnee, Böe, Sonne oder -1]]
Nur Spiele in Deutschland. Temperatur und Regen kommen von derselben Station, höchstens 45 Kilometer vom Spielort entfernt.
Wind, Schnee und Sonne misst nicht jede, dann gilt die nächste mit ähnlicher Höhe, die es tut.
"""
import io, json, math, os, pathlib, re, sys, time, urllib.request, zipfile

THEME = pathlib.Path(__file__).parent.parent / 'theme/datencheck-theme/daten'
DWD = 'https://opendata.dwd.de/climate_environment/CDC/observations_germany/climate/daily/kl/'
MITTE, ERDE = (51.1854, 6.4417), 6371.0088
NEUTRAL = {'rheinstadion': 'Düsseldorf', 'duesseldorf': 'Düsseldorf', 'olympia-berlin': 'Berlin', 'gruenwalder': 'München', 'nuernberg': 'Nürnberg', 'muengersdorf-alt': 'Köln',
           'grotenburg': 'Krefeld', 'parkstadion': 'Gelsenkirchen', 'volkspark-alt': 'Hamburg', 'rosenau': 'Augsburg', 'wald-alt': 'Frankfurt', 'wildpark': 'Karlsruhe',
           'puskas-budapest': 'Budapest', 'jahnstadion-rheydt': 'Mönchengladbach'}
STADT = {'Schwarz-Weiß Essen': 'Essen', 'Rot-Weiss Essen': 'Essen'}
NAME = {'Frankfurt/Main (Stadt)': 'Frankfurt', 'Frankfurt/Main-Westend': 'Frankfurt-Westend', 'Offenbach/M. (Stadt)': 'Offenbach', 'Nagold/Nagold': 'Nagold',
        'Wolfstein/Pfalz': 'Wolfstein', 'Freiburg im Breisgau-Herdern': 'Freiburg-Herdern', 'Freiburg/Elbe': 'Freiburg an der Elbe', 'Köln/Bonn': 'Köln/Bonn am Flughafen', 'Weißenburg-Emetzheim': 'Weißenburg',
        'Gießen/Wettenberg': 'Gießen', 'Ober-Olm/Bellem': 'Ober-Olm', 'Nürnberg-Buchenbuehl': 'Nürnberg-Buchenbühl', 'Naumburg/Saale-Kreipitzsch': 'Naumburg', 'Offenbach/Main-Zentrallabor': 'Offenbach',
        'Frankfurt/Main': 'Frankfurt am Flughafen', 'Hamburg-Sankt Pauli': 'Hamburg-St. Pauli', 'Saarbrücken-Sankt Johann': 'Saarbrücken-St. Johann', 'Homburg/Saar': 'Homburg', 'Neustadt/Weinstraße': 'Neustadt an der Weinstraße',
        'Leipzig/Halle': 'Leipzig/Halle am Flughafen', 'Stuttgart-Echterdingen': 'Stuttgart am Flughafen', 'Münster/Osnabrück': 'Münster/Osnabrück am Flughafen', 'München-Flughafen': 'München am Flughafen'}
ordner = pathlib.Path(sys.argv[2])


def lade(adresse, datei):
    datei = ordner / datei
    if not datei.exists():
        for versuch in range(3):
            try:
                daten = urllib.request.urlopen(urllib.request.Request(adresse, headers={'User-Agent': 'wetterdaten/1.0'}), timeout=60).read()
                break
            except OSError as e:
                daten = b''
                if getattr(e, 'code', 0) == 404:
                    break
                time.sleep(5)
        datei.write_bytes(daten)
        time.sleep(.5)
    return datei.read_bytes()


def lage(breite, laenge):
    """Kilometer nach Osten und Süden von Mönchengladbach, wie in werkzeuge/landkarte.py."""
    a, l0, b, l = (math.radians(x) for x in (*MITTE, breite, laenge))
    c = math.acos(max(-1, min(1, math.sin(a) * math.sin(b) + math.cos(a) * math.cos(b) * math.cos(l - l0))))
    k = ERDE * (c / math.sin(c) if c > 1e-9 else 1)
    return k * math.cos(b) * math.sin(l - l0), -k * (math.cos(a) * math.sin(b) - math.sin(a) * math.cos(b) * math.cos(l - l0))


(ordner / 'z').mkdir(parents=True, exist_ok=True)
frueher = dict(re.findall(r'KL_(\d{5})_(\d{8}_\d{8})_hist\.zip', lade(DWD + 'historical/', 'hist.html').decode('latin1')))
zuletzt = set(re.findall(r'KL_(\d{5})_akt\.zip', lade(DWD + 'recent/', 'akt.html').decode('latin1')))
stationen = []
for zeile in lade(DWD + 'historical/KL_Tageswerte_Beschreibung_Stationen.txt', 'KL_Tageswerte_Beschreibung_Stationen.txt').decode('latin1').splitlines()[2:]:
    t = re.match(r'(\d{5}) (\d{8}) (\d{8})\s+(-?\d+)\s+([\d.]+)\s+([\d.]+)\s+(.+?)\s{2,}', zeile)
    if t:
        stationen.append((t[1], int(t[2]), int(t[3]), int(t[4]), *lage(float(t[5]), float(t[6])), NAME.get(t[7], re.sub(r'^([^,]+), Bad.*', r'Bad \1', re.sub(r' \(.*\)$', '', t[7])))))
gelesen = {}


def werte(nr):
    if nr not in gelesen:
        gelesen[nr] = {}
        for adresse, datei in ((f'{DWD}historical/tageswerte_KL_{nr}_{frueher.get(nr)}_hist.zip' if nr in frueher else '', f'z/{nr}_h.zip'), (f'{DWD}recent/tageswerte_KL_{nr}_akt.zip' if nr in zuletzt else '', f'z/{nr}_a.zip')):
            daten = lade(adresse, datei) if adresse else b''
            if daten:
                with zipfile.ZipFile(io.BytesIO(daten)) as z:
                    zeilen = z.read(next(n for n in z.namelist() if n.startswith('produkt'))).decode('latin1').splitlines()
                kopf = [k.strip() for k in zeilen[0].split(';')]
                for r in zeilen[1:]:
                    r = dict(zip(kopf, (x.strip() for x in r.split(';'))))
                    gelesen[nr][int(r['MESS_DATUM'])] = w = {k: None if r.get(k, '-999') in ('-999', '') else float(r[k]) for k in ('TXK', 'RSK', 'SHK_TAG', 'FX', 'SDK')}
                    if w['FX'] is not None and w['FX'] < 3:
                        w['FX'] = None  # ganz ohne Wind ist kein Tag, da stand das Gerät
    return gelesen[nr]


orte = json.loads((THEME / 'landkarte.json').read_text())['orte'] | {'Mönchengladbach': [0, 0, 1]}
namen, tage, fehlt = [], {}, []
for tag, stadt, stadion in json.load(open(sys.argv[1])):
    stadt = NEUTRAL.get(stadion, STADT.get(stadt, stadt))
    if stadt not in orte or not orte[stadt][2]:
        continue  # im Ausland
    nah = sorted((math.hypot(s[4] - orte[stadt][0], s[5] - orte[stadt][1]), s) for s in stationen if s[1] <= tag <= s[2] and s[3] < 700)
    nah = [x for x in nah if x[0] <= 45]
    hier = next(((km, s, w) for km, s in nah[:12] if (w := werte(s[0]).get(tag)) and w['TXK'] is not None and w['RSK'] is not None), None)
    if not hier:
        fehlt.append((tag, stadt))
        continue
    km, s, w = hier
    w, woher = dict(w), {}
    for _, andere in nah[:40]:
        if None not in (w['SHK_TAG'], w['FX'], w['SDK']):
            break
        if abs(andere[3] - s[3]) <= 150 and (dort := werte(andere[0]).get(tag)):
            for k in [k for k, x in w.items() if x is None and dort[k] is not None]:
                w[k], woher[k] = dort[k], andere[6]
    for name in (s[6], *woher.values()):
        if name not in namen:
            namen.append(name)
    zahl = lambda x, mal=1: None if x is None else round(x * mal)
    tage[tag] = [namen.index(s[6]), round(km), zahl(w['TXK'], 10), zahl(w['RSK'], 10), zahl(w['SHK_TAG']), zahl(w['FX'], 3.6), zahl(w['SDK'], 10)]
    if woher:
        tage[tag].append([namen.index(woher[k]) if k in woher else -1 for k in ('SHK_TAG', 'FX', 'SDK')])
aus = {'stand': max(tage), 'orte': namen, 'tage': dict(sorted(tage.items()))}
(THEME / 'wetter.json').write_text(json.dumps(aus, ensure_ascii=False, separators=(',', ':')))
print(len(tage), 'Spiele,', len(namen), 'Stationen, ohne Werte:', fehlt)
