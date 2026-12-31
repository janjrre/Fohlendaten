#!/usr/bin/env python3
"""Prüft werkzeuge/spieltag.py an erfundenen Spielzeiten: Hier wird alles noch einmal auf anderem Weg gezählt und verglichen.
Dazu eingebaute Fehler, die das Skript finden muss. Braucht kein Netz.

python3 -I test/spieltag.py
"""
import csv, json, pathlib, random, re, subprocess, sys, tempfile
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime, timedelta

SKRIPT = pathlib.Path(__file__).resolve().parent.parent / 'werkzeuge' / 'spieltag.py'
ORTE = ['Gladbach', 'Nordstadt', 'Südheim', 'Ostberg', 'Westfeld', 'Altendorf', 'Talstadt', 'Brückenau', 'Hafenstadt', 'Seedorf', 'Waldau', 'Flusshausen', 'Heidenau', 'Langenhorst', 'Kleinau', 'Burgfeld', 'Neumühl', 'Rosental']
NR = [87] + list(range(501, 518))
schlecht = []


def pruefe(was, ist, soll=True):
    if ist != soll:
        schlecht.append(f'{was}: {str(ist)[:300]} statt {str(soll)[:300]}')


def spielzeit(tage, saat, stark=1.4):
    """Hin- und Rückrunde nach dem Kreisverfahren, Tore mit Minute, Pausenstand. Beendet sind die ersten `tage` Spieltage."""
    z, spiele, kreis = random.Random(saat), [], NR[1:]
    for tag in range(1, 35):
        runde = [(NR[0], kreis[0])] + [(kreis[i], kreis[-i]) for i in range(1, 9)]
        if (tag - 1) % 17 % 2:
            runde = [(b, a) for a, b in runde]
        if tag > 17:
            runde = [(b, a) for a, b in runde]
        kreis = kreis[1:] + kreis[:1]
        for h, g in runde:
            m = {'matchID': len(spiele) + 1, 'matchDateTimeUTC': (datetime(2001, 8, 1, 14) + timedelta(days=7 * tag)).isoformat() + 'Z', 'group': {'groupOrderID': tag}, 'matchIsFinished': tag <= tage, 'matchResults': [], 'goals': [],
                 'team1': {'teamId': h, 'shortName': ORTE[NR.index(h)], 'teamName': 'x'}, 'team2': {'teamId': g, 'shortName': ORTE[NR.index(g)], 'teamName': 'x'}}
            if tag <= tage:
                # Bruch: Tor in der Nachspielzeit der ersten Hälfte. OpenLigaDB speichert es als 46. Minute oder später, genau wie eins gleich nach der Pause.
                minuten = sorted(z.sample([*range(1, 91), 45.1, 45.2, 45.3, 45.4, 45.5, 45.6], min(9, int(z.expovariate(1 / (2 * stark))))))
                stand = [0, 0]
                for x in minuten:
                    stand[z.random() < .47] += 1
                    m['goals'].append({'scoreTeam1': stand[0], 'scoreTeam2': stand[1], 'matchMinute': x if x == int(x) else 45 + round(x * 10) % 10, 'echt': x, 'goalGetterName': f'Spieler {z.randint(1, 5)}', 'isPenalty': z.random() < .1, 'isOwnGoal': z.random() < .05})
                pause = [max([t[f'scoreTeam{i}'] for t in m['goals'] if t['echt'] < 46] or [0]) for i in (1, 2)]
                m['matchResults'] = [{'resultTypeID': 2, 'pointsTeam1': stand[0], 'pointsTeam2': stand[1]}, {'resultTypeID': 1, 'pointsTeam1': pause[0], 'pointsTeam2': pause[1]}]
                z.shuffle(m['goals'])
            spiele.append(m)
    return spiele


def tabelle(spiele):
    aus = []
    for nr, ort in zip(NR, ORTE):
        paare = [(r['pointsTeam1'], r['pointsTeam2']) if m['team1']['teamId'] == nr else (r['pointsTeam2'], r['pointsTeam1'])
                 for m in spiele if m['matchIsFinished'] and nr in (m['team1']['teamId'], m['team2']['teamId']) for r in m['matchResults'] if r['resultTypeID'] == 2]
        s, u = sum(a > b for a, b in paare), sum(a == b for a, b in paare)
        aus.append({'teamInfoId': nr, 'shortName': ort, 'matches': len(paare), 'won': s, 'draw': u, 'lost': len(paare) - s - u, 'goals': sum(a for a, _ in paare), 'opponentGoals': sum(b for _, b in paare), 'points': 3 * s + u})
    return sorted(aus, key=lambda t: (t['points'], t['goals'] - t['opponentGoals'], t['goals']), reverse=True)


def lauf(spiele, tafel=None):
    with tempfile.TemporaryDirectory() as o:
        o = pathlib.Path(o)
        (o / 'liga.json').write_text(json.dumps(spiele), 'utf-8')
        (o / 'tabelle.json').write_text(json.dumps(tafel or tabelle(spiele)), 'utf-8')
        r = subprocess.run([sys.executable, '-I', SKRIPT, o / 'ziel', '2001', '--aus', o], capture_output=True, text=True)
        d = o / 'ziel' / '2001-02'
        return r.returncode, r.stdout + r.stderr[-600:], {f.name: f.read_text('utf-8') for f in d.iterdir()} if d.exists() else {}


def nachzaehlen(tage, saat, stark):
    spiele = spielzeit(tage, saat, stark)
    code, text, da = lauf(spiele)
    wo = f'{tage} Spieltage, Saat {saat}'
    pruefe(f'{wo}: läuft durch', code, 0)
    if code:
        return schlecht.append(text)
    pruefe(f'{wo}: Dateien', len(da), 8)
    unsere = [m for m in spiele if m['matchIsFinished'] and 87 in (m['team1']['teamId'], m['team2']['teamId'])]
    pkt = lauf_ = vorn = vorn_pkt = 0
    viertel = [[0, 0] for _ in range(6)]
    for m in unsere:
        i = 1 if m['team1']['teamId'] == 87 else 2
        ende = next(r for r in m['matchResults'] if r['resultTypeID'] == 2)
        a, b = ende[f'pointsTeam{i}'], ende[f'pointsTeam{3 - i}']
        p = 3 * (a > b) + (a == b)
        pkt += p
        if any(t[f'scoreTeam{i}'] > t[f'scoreTeam{3 - i}'] for t in m['goals']):
            vorn, vorn_pkt = vorn + 1, vorn_pkt + p
        eigene = 0
        for t in sorted(m['goals'], key=lambda t: t['echt']):
            wir = t[f'scoreTeam{i}'] > eigene
            eigene = t[f'scoreTeam{i}']
            viertel[2 if 45 < t['echt'] < 46 else (t['echt'] - 1) // 15][0 if wir else 1] += 1
    bericht = da['bericht.md']
    pruefe(f'{wo}: Punkte', f'**{pkt} Punkt' in bericht)
    pruefe(f'{wo}: Führungen', f'In {vorn} von {len(unsere)} Spielen lag Gladbach irgendwann vorn und holte daraus {vorn_pkt} Punkt' in bericht and f'Verspielt nach Führung: {3 * vorn - vorn_pkt} Punkte' in bericht)
    pruefe(f'{wo}: Viertelstunden', [[int(x) for x in z] for z in re.findall(r'^\| [\d–+]+ \| (\d+) \| (\d+) \|$', bericht, re.M)], viertel)
    lesen = lambda f: list(csv.DictReader(da[f].splitlines()))
    soll = tabelle(spiele)
    pruefe(f'{wo}: Tabelle', sorted((z['verein'], int(z['punkte']), int(z['tore']), int(z['gegentore'])) for z in lesen('tabelle.csv')), sorted((t['shortName'], t['points'], t['goals'], t['opponentGoals']) for t in soll))
    pruefe(f'{wo}: Reihenfolge', [int(z['punkte']) for z in lesen('tabelle.csv')], [t['points'] for t in soll])
    pruefe(f'{wo}: Spiele', (len(lesen('gladbach-spiele.csv')), int(lesen('gladbach-spiele.csv')[-1]['punkte_gesamt'])), (len(unsere), pkt))
    pruefe(f'{wo}: Tore', len(lesen('gladbach-tore.csv')), sum(len(m['goals']) for m in unsere))
    letzte = {z['verein']: z[f'nach_{tage}'] for z in lesen('punkte-je-spieltag.csv')}
    pruefe(f'{wo}: Punkte je Spieltag', letzte, {t['shortName']: str(t['points']) for t in soll})
    for f in (x for x in da if x.endswith('.svg')):
        pruefe(f'{wo}: {f} ohne kaputte Zahlen', bool(re.search(r'\bnan\b|\binf\b|None', re.sub(r'base64,[^)]*', '', da[f]))), False)
    pruefe(f'{wo}: zweiter Lauf gleich', lauf(spiele)[2] == da)


def fehler_einbauen(was, wort):
    spiele = spielzeit(9, 4)
    tafel = tabelle(spiele)
    unser = next(m for m in spiele if 87 in (m['team1']['teamId'], m['team2']['teamId']) and len(m['goals']) > 1 and m['matchIsFinished'])
    fremd = next(m for m in spiele if 87 not in (m['team1']['teamId'], m['team2']['teamId']) and m['matchIsFinished'])
    if was == 'Punkte falsch':
        tafel[4]['points'] += 1
    elif was == 'Ergebnis eines anderen Spiels geändert':
        fremd['matchResults'][0]['pointsTeam1'] += 1
    elif was == 'Tor fehlt':
        unser['goals'].remove(max(unser['goals'], key=lambda t: t['scoreTeam1'] + t['scoreTeam2']))
    elif was == 'Tor doppelt gezählt':
        unser['goals'][0]['scoreTeam1'] += 1
    elif was == 'Endergebnis fehlt':
        fremd['matchResults'] = fremd['matchResults'][1:]
    elif was == 'Pausenstand zu hoch':
        fremd['matchResults'][1]['pointsTeam2'] = fremd['matchResults'][0]['pointsTeam2'] + 1
    elif was == 'Spiel fehlt im Plan':
        spiele.pop()
    code, text, da = lauf(spiele, tafel)
    pruefe(f'{was}: bemerkt', (code, wort in text, da), (1, True, {}))


with ThreadPoolExecutor(6) as p:
    arbeit = [p.submit(nachzaehlen, *x) for x in ((1, 1, 1.4), (2, 9, 0.2), (14, 2, 1.4), (17, 3, 2.5), (26, 5, 1.2), (33, 6, 1.6), (34, 7, 1.4), (34, 8, 3))]
    arbeit += [p.submit(fehler_einbauen, *x) for x in (('Punkte falsch', 'gerechnet'), ('Ergebnis eines anderen Spiels geändert', 'gerechnet'), ('Tor fehlt', 'Torfolge endet'), ('Tor doppelt gezählt', 'folgt'), ('Endergebnis fehlt', 'ohne Endergebnis'), ('Pausenstand zu hoch', 'Pausenstand'), ('Spiel fehlt im Plan', '305 statt 306'))]
    for a in arbeit:
        a.result()
print('\n'.join('✗ ' + s for s in schlecht) if schlecht else f'{len(arbeit)} Fälle, alles stimmt')
sys.exit(bool(schlecht))
