#!/usr/bin/env python3
"""Fügt die Spielzeiten ab 2008/09 aus OpenLigaDB an und schreibt die Dateien für Theme und Blog."""
import collections, csv, datetime, json, pathlib, re, sys
Q, ALT, THEME, CSVZIEL = map(pathlib.Path, sys.argv[1:5])
KURZ = {'Bayern Munchen': 'Bayern', '1. FC Kaiserslautern': 'Kaiserslautern', 'Hamburger SV': 'HSV', 'Werder Bremen': 'Bremen', 'VfB Stuttgart': 'Stuttgart', '1. FC Koln': 'Köln', 'Borussia Dortmund': 'Dortmund', 'FC Schalke 04': 'Schalke',
 'Eintracht Frankfurt': 'Frankfurt', 'Frankfurter SG Eintracht': 'Frankfurt', 'VfL Bochum': 'Bochum', '1. FC Nurnberg': 'Nürnberg', 'MSV Duisburg': 'Duisburg', 'Fortuna Dusseldorf': 'Düsseldorf', 'Hertha BSC': 'Hertha', 'Karlsruher SC': 'Karlsruhe',
 'Bayer Leverkusen': 'Leverkusen', 'SV Bayer 04 Leverkusen': 'Leverkusen', 'Hannover 96': 'Hannover', 'Eintracht Braunschweig': 'Braunschweig', 'TSV 1860 Munchen': '1860 München', '1860 Munchen': '1860 München', 'Arminia Bielefeld': 'Bielefeld',
 'Bayer 05 Uerdingen': 'Uerdingen', 'FC St. Pauli': 'St. Pauli', 'Kickers Offenbach': 'Offenbach', 'Waldhof Mannheim': 'Mannheim', 'Hansa Rostock': 'Rostock', 'SC Freiburg': 'Freiburg', 'VfL Wolfsburg': 'Wolfsburg', 'Rot-Weiss Essen': 'Essen',
 'Alemannia Aachen': 'Aachen', 'Rot-Weiss Oberhausen': 'Oberhausen', '1. FSV Mainz 05': 'Mainz', '1. FC Saarbrucken': 'Saarbrücken', 'Stuttgarter Kickers': 'Stuttgarter Kickers', 'SG Wattenscheid 09': 'Wattenscheid', 'Dynamo Dresden': 'Dresden',
 'Energie Cottbus': 'Cottbus', 'Wuppertaler SV': 'Wuppertal', 'FC 08 Homburg': 'Homburg', 'SpVgg Greuther Furth': 'Fürth', 'Borussia Neunkirchen': 'Neunkirchen', 'Meidericher SV': 'Meiderich', 'Fortuna Koln': 'Fortuna Köln', 'TeBe Berlin': 'Tennis Borussia Berlin',
 'Tennis Borussia Berlin': 'Tennis Borussia Berlin', 'SV Darmstadt 98': 'Darmstadt', 'Chemnitzer FC': 'Chemnitz', 'VfL Osnabruck': 'Osnabrück', 'Tasmania 1900 Berlin': 'Tasmania Berlin', 'Blau-Weiss 90 Berlin': 'Blau-Weiß 90 Berlin', 'VfB Leipzig': 'VfB Leipzig',
 'SSV Ulm 1846': 'Ulm', 'Rot Weiss Ahlen': 'Ahlen', 'SSV Reutlingen': 'Reutlingen', 'TSG Hoffenheim': 'Hoffenheim', 'Erzgebirge Aue': 'Aue', 'FC Augsburg': 'Augsburg', 'TuS Koblenz': 'Koblenz', 'Carl Zeiss Jena': 'Jena', 'SV Wehen Wiesbaden': 'Wehen Wiesbaden', 'SC Paderborn 07': 'Paderborn'}
OL = {6: 'Leverkusen', 7: 'Dortmund', 9: 'Schalke', 16: 'Stuttgart', 31: 'Paderborn', 40: 'Bayern', 54: 'Hertha', 55: 'Hannover', 65: 'Köln', 74: 'Braunschweig', 76: 'Kaiserslautern', 79: 'Nürnberg', 80: 'Union Berlin', 81: 'Mainz', 83: 'Bielefeld', 91: 'Frankfurt', 93: 'Cottbus',
 95: 'Augsburg', 98: 'St. Pauli', 100: 'HSV', 104: 'Kiel', 105: 'Karlsruhe', 112: 'Freiburg', 115: 'Fürth', 118: 'Darmstadt', 123: 'Hoffenheim', 129: 'Bochum', 131: 'Wolfsburg', 134: 'Bremen', 171: 'Ingolstadt', 175: 'Hoffenheim', 185: 'Düsseldorf', 199: 'Heidenheim', 1635: 'Leipzig', 198: 'Elversberg'}
ROH = {'Del 2': None}
# Ein Hinweis statt der Torschützen, ohne Ziffern
HINWEIS = {'1971-04-03': 'gewertet nach dem Pfostenbruch'}
# Tore, bei denen die Quelle einen anderen Schützen nennt als der DFB: (Tag, Minute) -> Name
SCHUETZE = {('1978-04-29', 32): 'Heynckes'}
NAME = {'M. Amoura': 'Amoura', 'Hahn, André': 'Hahn', 'Rafael Caetano de Araujo': 'Rafael', 'Carmargo': 'De Camargo', 'De Camargo': 'De Camargo', 'Deams': 'Daems', 'Drimic': 'Drmić', 'Drmic': 'Drmić', 'Josip Drmic': 'Drmić', 'Mere, J.': 'Meré', 'Hermann': 'Herrmann', 'L. de Jong': 'de Jong', 'De Jong': 'de Jong',
 'Stindl, Lars': 'Stindl', 'Lars Stindel': 'Stindl', 'M.Thuram': 'Thuram', 'Kruse, Max': 'Kruse', 'Hofmann, Jonas': 'Hofmann', 'Hoffmann': 'Hofmann', 'Eden Hazard': 'Hazard', 'Plea': 'Pléa', 'A.Plea': 'Pléa', 'A. Plea': 'Pléa', 'A. Pléa': 'Pléa', 'Traore': 'Traoré', 'Ibrahima Traore': 'Traoré', 'K. Kone': 'Koné',
 'N.Moisander': 'Moisander', 'Korte, Raffael': 'Korte', 'T. Cvancara': 'Čvančara', 'F. Rönnow': None, 'A. Hanche-Olsen': 'Hanche-Olsen', 'Cristensen': 'Christensen', 'H. Tabakovic': 'Tabaković', 'Dominguez': 'Domínguez', 'H-G. Bruns': 'Bruns', 'H-G.Bruns': 'Bruns', 'Del': None, 'Le Fevre': 'le Fevre', 'Herlovsen': 'Herlovsen'}
def nachname(n):
    if n in NAME: return NAME[n]
    n = re.sub(r'^(?:[A-ZÄÖÜ]-?[A-Z]?\.\s*)+', '', n)
    return n.split()[-1] if re.match(r'^[A-ZÄÖÜ][\w\'’-]+ [A-ZÄÖÜ]', n) and not n.startswith(('Del ', 'De ')) else n
def tore_text(w):
    g = collections.OrderedDict()
    for n, mi, art in w:
        n = 'Eigentor' if art == 'O' else nachname(n)
        if not n: return ''
        g.setdefault(n, []).append(f"{mi}" + (' E' if art == 'E' else ''))
    return '; '.join(f"{n} {', '.join(sorted(m, key=lambda x: int(x.split()[0])))}" for n, m in g.items())

d = json.load(open(ALT)); spiele = d['spiele']; saisons = d['saisons']; staende = d['staende']; hin = []
zweit = collections.defaultdict(dict)
for r in csv.DictReader(open(Q / 'germany.csv', encoding='utf-8')):
    if int(r['Season']) >= 2008 and r['tier'] == '1' and 'gladbach' in (r['home'] + r['visitor']): zweit[int(r['Season'])][r['Date']] = (int(r['hgoal']), int(r['vgoal']))
for s in spiele: s['g'] = 'Duisburg' if KURZ[s['g']] == 'Meiderich' and s['d'] > '1967-01-09' else KURZ[s['g']]  # Seit Januar 1967 heißt der Meidericher SV MSV Duisburg.
for jahr in range(2008, 2026):
    m = [x for x in json.load(open(Q / f'liga/{jahr}.json'))]; alle = []
    for x in m:
        e = [r for r in x['matchResults'] if r['resultTypeID'] == 2]
        if not e: hin.append((jahr, 'ohne Ergebnis', x['matchDateTime'], x['team1']['teamName'])); continue
        alle.append((x['matchDateTime'][:10], x['team1']['teamId'], x['team2']['teamId'], e[0]['pointsTeam1'], e[0]['pointsTeam2'], x['goals']))
    def tab(bis):
        t = collections.defaultdict(lambda: [0, 0, 0])
        for dd, h, a, p, q, _ in alle:
            if dd > bis: continue
            for i, v, w in ((h, p, q), (a, q, p)): t[i][0] += 3 * (v > w) + (v == w); t[i][1] += v; t[i][2] += w
        k = lambda z: (z[0], z[1] - z[2], z[1]); ich = k(t[87]); return 1 + sum(k(z) > ich for i, z in t.items() if i != 87), t[87]
    liste = []
    for dd, h, a, p, q, tore in alle:
        if 87 not in (h, a): continue
        da = h == 87; t, g = (p, q) if da else (q, p); x = y = 0; w = []
        for z in sorted(tore, key=lambda z: (z['scoreTeam1'] or 0) + (z['scoreTeam2'] or 0)):
            wir = (z['scoreTeam1'] > x) if da else (z['scoreTeam2'] > y); x, y = z['scoreTeam1'], z['scoreTeam2']
            if wir: w.append(((z.get('goalGetterName') or '').strip(), z['matchMinute'], 'O' if z['isOwnGoal'] else 'E' if z['isPenalty'] else ''))
        ok = len(w) == t and all((n or art == 'O') and mi for n, mi, art in w)
        z2 = zweit[jahr].get(dd)
        if jahr < 2025 and z2 != (p, q): hin.append((jahr, dd, OL[a if da else h], (p, q), z2))
        liste.append(dict(d=dd, u=False, h=da, g=OL[a if da else h], t=t, k=g, p=tab(dd)[0], w=w if ok else None))
    liste.sort(key=lambda s: s['d']); spiele += liste
    pl, e = tab('9999'); b = collections.Counter('S' if s['t'] > s['k'] else 'U' if s['t'] == s['k'] else 'N' for s in liste)
    saisons.append(dict(j=jahr, l=1, p=pl, s=b['S'], u=b['U'], n=b['N'], t=e[1], k=e[2], z=e[0])); folge = []
    for t in sorted({x[0] for x in alle}):
        if t < liste[0]['d']: continue
        w = [tab(t)[0]]
        if not folge or folge[-1][1] != w: folge.append([t, w])
    staende[str(jahr)] = folge
print('Spiele', len(spiele), 'Spielzeiten', len(saisons)); print('Hinweise', len(hin)); [print(' ', h) for h in hin[:30]]
for s in spiele: s['w'] = [(SCHUETZE.get((s['d'], mi), n), mi, art) for n, mi, art in s['w']] if s['w'] else s['w']; s['x'] = tore_text(s['w']).replace('Del Haye', 'Del’Haye') if s['w'] else ''
for s in spiele: s['x'] = HINWEIS.get(s['d'], s['x'])
print('mit Torschützen', sum(bool(s['x']) or s['t'] == 0 for s in spiele))
tz = collections.Counter()
for s in spiele:
    for n, mi, art in s['w'] or []:
        if art != 'O' and nachname(n): tz[nachname(n)] += 1
print(tz.most_common(14))
print([(s['j'], s['p'], s['z']) for s in saisons if s['j'] >= 2008])
g = sorted({s['g'] for s in spiele}); z = lambda d: int(d.replace('-', ''))
raus = dict(gegner=g, spiele=[[z(s['d']) * (-1 if s['u'] else 1), int(s['h']), g.index(s['g']), s['t'], s['k']] + ([s['x']] if s['x'] else []) for s in spiele],
    zeiten=[[s['j'], s['l'], s['p'], s['s'], s['u'], s['n'], s['t'], s['k'], s['z']] for s in saisons], stand={j: [[z(d), *w] for d, w in v] for j, v in staende.items()})
(THEME / 'alle-spiele.json').write_text(json.dumps(raus, ensure_ascii=False, separators=(',', ':')))
with open(CSVZIEL, 'w', newline='', encoding='utf-8-sig') as f:
    c = csv.writer(f, delimiter=';'); c.writerow('Datum;Datum sicher;Saison;Liga;Ort;Gegner;Tore Gladbach;Gegentore;Platz nach dem Tag;Torschützen Gladbach (E = Elfmeter)'.split(';'))
    for s in spiele:
        j = int(s['d'][:4]) - (s['d'][5:7] < '07'); l = next(x['l'] for x in saisons if x['j'] == j)
        c.writerow([s['d'], 'nein' if s['u'] else 'ja', f"{j}/{(j + 1) % 100:02d}", f'{l}. Bundesliga' if l == 2 else 'Bundesliga', 'Heim' if s['h'] else 'Auswärts', s['g'], s['t'], s['k'], abs(s['p']), s['x']])
