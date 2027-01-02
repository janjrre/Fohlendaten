#!/usr/bin/env python3
"""Baut daten/wetter.json: das Wetter an jedem Spieltag seit 1965, gemessen an der nächsten Station des Deutschen Wetterdienstes.

Aufruf: php werkzeuge/wetter.php <WordPress-Ordner> > spiele.json
        python3 -I werkzeuge/wetter.py spiele.json <Ordner zum Zwischenspeichern>
  Quelle: Deutscher Wetterdienst, Climate Data Center, tägliche Stationsmessungen (KL), Lizenz CC BY 4.0
          https://opendata.dwd.de/climate_environment/CDC/observations_germany/climate/daily/kl/
  Im Ordner liegen danach die geladenen Stationen. Für neue Spiele vorher die Dateien *_akt.zip, hist.html und akt.html löschen.

          und stündliche Niederschläge, https://opendata.dwd.de/climate_environment/CDC/observations_germany/climate/hourly/precipitation/

Je Tag: [Ort der Station, Kilometer, Höchsttemperatur * 10, Regen in mm * 10, Schnee in cm, stärkste Böe in km/h, Sonnenstunden * 10, [Ort für Schnee, Böe, Sonne oder -1] oder null,
         [Ort für die Stundenwerte oder -1, Regen von 0 bis 24 Uhr * 10, Regen in den Stunden des Spiels * 10, von, bis (Uhrzeit)]]
Der Tageswert für den Regen läuft bis zum nächsten Morgen (05:51 bis 05:50 UTC). Wann es geregnet hat, sagen erst die Stundenwerte ab 1995, die Anstoßzeit ist seit 2009 bekannt.
Nur Spiele in Deutschland. Temperatur und Regen kommen von derselben Station, höchstens 45 Kilometer vom Spielort entfernt.
Wind, Schnee und Sonne misst nicht jede, dann gilt die nächste mit ähnlicher Höhe, die es tut.
"""
import datetime, io, json, math, os, pathlib, re, sys, time, urllib.request, zipfile
from zoneinfo import ZoneInfo

THEME = pathlib.Path(__file__).parent.parent / 'theme/datencheck-theme/daten'
DWD = 'https://opendata.dwd.de/climate_environment/CDC/observations_germany/climate/daily/kl/'
STUNDE = 'https://opendata.dwd.de/climate_environment/CDC/observations_germany/climate/hourly/precipitation/'
BERLIN, UTC = ZoneInfo('Europe/Berlin'), datetime.timezone.utc
OHNE_WIND = {'Berlin-Alexanderplatz'}  # misst dort regelmäßig anderthalbmal so viel wie alle Nachbarn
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


rfrueher = {}
for nr, teil in re.findall(r'RR_(\d{5})_(\d{8}_\d{8})_hist\.zip', lade(STUNDE + 'historical/', 'r_hist.html').decode('latin1')):
    rfrueher.setdefault(nr, set()).add(teil)
rzuletzt = set(re.findall(r'RR_(\d{5})_akt\.zip', lade(STUNDE + 'recent/', 'r_akt.html').decode('latin1')))
(ordner / 'r').mkdir(exist_ok=True)
spiele = json.load(open(sys.argv[1]))
# Nur die Stunden der Spieltage und des Abends davor behalten, sonst wird es zu viel.
gesucht = {(datetime.datetime.strptime(str(s[0]), '%Y%m%d') - datetime.timedelta(days=i)).strftime('%Y%m%d') for s in spiele for i in (0, 1)}
regen = {}


def stunden(nr):
    """Regen je Stunde, Schlüssel JJJJMMTTHH in UTC. Die Stunde 15 reicht von 13:51 bis 14:50 Uhr, das sind im Winter ungefähr 15 bis 16 Uhr in Deutschland."""
    if nr not in regen:
        regen[nr] = {}
        for adresse, datei in [(f'{STUNDE}historical/stundenwerte_RR_{nr}_{t}_hist.zip', f'r/{nr}_{t}.zip') for t in sorted(rfrueher.get(nr, ()))] + ([(f'{STUNDE}recent/stundenwerte_RR_{nr}_akt.zip', f'r/{nr}_a.zip')] if nr in rzuletzt else []):
            daten = lade(adresse, datei)
            if daten:
                with zipfile.ZipFile(io.BytesIO(daten)) as z:
                    zeilen = z.read(next(n for n in z.namelist() if n.startswith('produkt'))).decode('latin1').splitlines()
                spalte = [k.strip() for k in zeilen[0].split(';')].index('R1')
                for r in zeilen[1:]:
                    r = r.split(';')
                    if (t := r[1].strip())[:8] in gesucht and float(r[spalte]) >= 0:
                        regen[nr][t] = float(r[spalte])
    return regen[nr]


def menge(nr, von, bis):
    """Regen zwischen zwei Zeitpunkten, in ganzen Stunden gemessen: Liter, erste und letzte Uhrzeit. None, wenn eine Stunde fehlt."""
    s = datetime.datetime.fromtimestamp((von + 540) // 3600 * 3600 + 3600, UTC)
    liste = []
    while s.timestamp() - 3600 - 540 < bis:
        liste.append(s)
        s += datetime.timedelta(hours=1)
    w = [stunden(nr).get(x.strftime('%Y%m%d%H')) for x in liste]
    return None if None in w else (sum(w), (liste[0] - datetime.timedelta(hours=1)).astimezone(BERLIN).hour, liste[-1].astimezone(BERLIN).hour)


orte = json.loads((THEME / 'landkarte.json').read_text())['orte'] | {'Mönchengladbach': [0, 0, 1]}
namen, tage, fehlt = [], {}, []
for tag, stadt, stadion, anstoss in spiele:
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
    if s[6] in OHNE_WIND:
        w['FX'] = None
    for _, andere in nah[:40]:
        if None not in (w['SHK_TAG'], w['FX'], w['SDK']):
            break
        if abs(andere[3] - s[3]) <= 150 and (dort := werte(andere[0]).get(tag)):
            for k in [k for k, x in w.items() if x is None and dort[k] is not None and not (k == 'FX' and andere[6] in OHNE_WIND)]:
                w[k], woher[k] = dort[k], andere[6]
    for name in (s[6], *woher.values()):
        if name not in namen:
            namen.append(name)
    zahl = lambda x, mal=1: None if x is None else round(x * mal)
    tage[tag] = [namen.index(s[6]), round(km), zahl(w['TXK'], 10), zahl(w['RSK'], 10), zahl(w['SHK_TAG']), zahl(w['FX'], 3.6), zahl(w['SDK'], 10)]
    if woher:
        tage[tag].append([namen.index(woher[k]) if k in woher else -1 for k in ('SHK_TAG', 'FX', 'SDK')])
    if tag >= 19950901:
        null = datetime.datetime.strptime(str(tag), '%Y%m%d').replace(tzinfo=BERLIN)
        # Zuerst die Station selbst, dann die Nachbarn in ähnlicher Höhe, höchstens 20 Kilometer vom Spielort.
        for andere in [s] + [x for k, x in nah if k <= 20 and x is not s and abs(x[3] - s[3]) <= 150]:
            ganz = menge(andere[0], null.timestamp(), (null + datetime.timedelta(days=1)).timestamp() - 1000)
            if ganz:
                if andere is not s and andere[6] not in namen:
                    namen.append(andere[6])
                if not woher:
                    tage[tag].append(None)
                tage[tag].append([-1 if andere is s else namen.index(andere[6]), zahl(ganz[0], 10)])
                if anstoss:
                    spiel = menge(andere[0], anstoss, anstoss + 110 * 60)
                    tage[tag][8] += [zahl(spiel[0], 10), spiel[1], spiel[2] or 24]
                break
aus = {'stand': max(tage), 'orte': namen, 'tage': dict(sorted(tage.items()))}
(THEME / 'wetter.json').write_text(json.dumps(aus, ensure_ascii=False, separators=(',', ':')))
print(len(tage), 'Spiele,', len(namen), 'Stationen, ohne Werte:', fehlt)
