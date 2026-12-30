#!/usr/bin/env python3
"""Baut daten/spielzeiten.json für das Theme: Punkte nach jedem Spiel für alle Bundesligisten seit 2008/09
und alle Gladbacher Ligaspiele. Quelle ist OpenLigaDB (ODbL 1.0), die Datei steht unter derselben Lizenz.

    python3 werkzeuge/spielzeiten.py [Ordner für die geladenen Dateien] [letzte abgeschlossene Spielzeit]

Jede Tabelle wird aus den Einzelspielen gerechnet und mit der Tabelle von OpenLigaDB verglichen.
Weicht ein Verein ab oder fehlt ein Spiel, bricht das Skript ab.
"""
import datetime, json, os, sys, tempfile, urllib.request

GLADBACH, ERSTE = 87, 2008
ordner = sys.argv[1] if len(sys.argv) > 1 else tempfile.mkdtemp()
heute = datetime.date.today()
# Im Juni ist die Spielzeit fertig, die im Jahr davor begonnen hat.
letzte = int(sys.argv[2]) if len(sys.argv) > 2 else heute.year - (1 if heute.month >= 6 else 2)
ziel = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'theme', 'datencheck-theme', 'daten', 'spielzeiten.json')


def laden(pfad, datei):
    datei = os.path.join(ordner, datei)
    if not os.path.exists(datei):
        anfrage = urllib.request.Request('https://api.openligadb.de/' + pfad, headers={'User-Agent': 'Fohlendaten', 'Accept': 'application/json'})
        with urllib.request.urlopen(anfrage, timeout=90) as antwort, open(datei, 'wb') as f:
            f.write(antwort.read())
    with open(datei, encoding='utf8') as f:
        return json.load(f)


def endstand(spiel):
    treffer = [r for r in spiel['matchResults'] if r['resultTypeID'] == 2]
    assert len(treffer) == 1, spiel['matchID']
    return treffer[0]['pointsTeam1'], treffer[0]['pointsTeam2']


# Zwei Vereine haben bei OpenLigaDB in einzelnen Jahren eine andere Nummer: Bayern und Hoffenheim.
GLEICH = {359: 40, 123: 175}
KURZ = {'S04': 'Schalke', 'Union Berlin': 'Union', '1. FC Köln': 'Köln', 'FC Bayern': 'Bayern', 'TSG 1899 Hoffenheim': 'Hoffenheim'}
vereine, zeiten, spiele_bmg = {}, [], []
for jahr in range(ERSTE, letzte + 1):
    spiele = [s for s in laden(f'getmatchdata/bl1/{jahr}', f'spiele-{jahr}.json') if s['group']['groupOrderID'] <= 34]
    tabelle = {GLEICH.get(t['teamInfoId'], t['teamInfoId']): t for t in laden(f'getbltable/bl1/{jahr}', f'tabelle-{jahr}.json')}
    assert len(spiele) == 306 and all(s['matchIsFinished'] for s in spiele), jahr
    for s in spiele:
        for t in (s['team1'], s['team2']):
            t['teamId'] = GLEICH.get(t['teamId'], t['teamId'])
    spiele.sort(key=lambda s: (s['matchDateTimeUTC'], s['matchID']))
    stand = {}
    for s in spiele:
        a, b = s['team1'], s['team2']
        g, h = endstand(s)
        for ich, tore, gegen in ((a, g, h), (b, h, g)):
            z = stand.setdefault(ich['teamId'], {'p': [0], 't': 0, 'g': 0})
            z['p'].append(z['p'][-1] + (3 if tore > gegen else tore == gegen))
            z['t'] += tore
            z['g'] += gegen
            vereine[ich['teamId']] = KURZ.get(ich['shortName'], ich['shortName'] or ich['teamName'])
        if GLADBACH in (a['teamId'], b['teamId']):
            heim = a['teamId'] == GLADBACH
            spiele_bmg.append([jahr, s['group']['groupOrderID'], s['matchDateTime'][:10], (b if heim else a)['teamId'], int(heim), g if heim else h, h if heim else g])
    for i, z in stand.items():
        assert len(z['p']) == 35, (jahr, vereine[i])
        if tabelle[i]['matches'] != 34:  # 2008/09 zählt OpenLigaDB bei Cottbus die beiden Relegationsspiele mit
            assert (jahr, vereine[i], z['p'][-1]) == (2008, 'Cottbus', 30), (jahr, vereine[i])
            continue
        assert (tabelle[i]['points'], tabelle[i]['goals'], tabelle[i]['opponentGoals']) == (z['p'][-1], z['t'], z['g']), (jahr, vereine[i])
    reihe = sorted(stand, key=lambda i: (-stand[i]['p'][-1], stand[i]['g'] - stand[i]['t'], -stand[i]['t']))
    zeiten.append({'jahr': jahr, 'vereine': [[i, [int(p) for p in stand[i]['p'][1:]]] for i in reihe]})

os.makedirs(os.path.dirname(ziel), exist_ok=True)
with open(ziel, 'w', encoding='utf8') as f:
    json.dump({'quelle': 'OpenLigaDB, ODbL 1.0, https://www.openligadb.de/lizenz', 'namen': {str(i): n for i, n in sorted(vereine.items())}, 'zeiten': zeiten, 'gladbach': spiele_bmg}, f, ensure_ascii=False, separators=(',', ':'))
print(len(zeiten), 'Spielzeiten,', len(vereine), 'Vereine,', len(spiele_bmg), 'Gladbacher Spiele,', os.path.getsize(ziel), 'Bytes')
