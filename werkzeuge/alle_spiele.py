#!/usr/bin/env python3
"""Gladbachs Ligaspiele seit 1965/66 mit Datum, Ergebnis, Torschützen und Tabellenplatz.

Quellen: RSSSF (1965/66 bis 2007/08), OpenLigaDB (ab 2008/09). Zum Gegenprüfen: engsoccerdata (germany.csv) und der Vereinsspielplan des DFB.

Aufruf: alle_spiele.py quellordner zielordner
"""
import collections, csv, datetime, html, json, pathlib, re, statistics, sys
from rsssf_berichtigt import berichtigt

Q, ZIEL = pathlib.Path(sys.argv[1]), pathlib.Path(sys.argv[2])
MON = {m: i for i, m in enumerate('Jan Feb Mar Apr May Jun Jul Aug Sep Oct Nov Dec'.split(), 1)}
LIGA2 = {1999, 2000, 2007}
# In diesen Jahren kürzt RSSSF die Namen so, dass die Regeln in namen() nicht reichen.
FEST = {j: dict(p.split('=') for p in s.split('|')) for j, s in {
    1999: 'Oberhausen=Rot-Weiss Oberhausen|Offenbacher Kickers=Kickers Offenbach|Fortuna Koeln=Fortuna Koln|Koeln=1. FC Koln|Nuernberg=1. FC Nurnberg|Greuther Fuerth=SpVgg Greuther Furth|Borussia Moenchengladbach=Bor. Monchengladbach',
    2000: 'Alemannia=Alemannia Aachen|Stuttgarter K=Stuttgarter Kickers|RW Oberhausen=Rot-Weiss Oberhausen|Ahlen=Rot Weiss Ahlen|Greuther Fürth=SpVgg Greuther Furth|MSV=MSV Duisburg',
    2001: '1860=TSV 1860 Munchen|Köln=1. FC Koln|Energie=Energie Cottbus|HSV=Hamburger SV|Werder=Werder Bremen|Borussia D=Borussia Dortmund|Hansa=Hansa Rostock',
    2005: 'Borussia M=Bor. Monchengladbach|Duisburg=MSV Duisburg|Hamburg=Hamburger SV|Werder=Werder Bremen|Arminia B=Arminia Bielefeld|Borussia D=Borussia Dortmund|Eintracht F=Eintracht Frankfurt|Köln=1. FC Koln',
    2006: 'Borussia M=Bor. Monchengladbach|Hamburg=Hamburger SV|Werder=Werder Bremen|Arminia B=Arminia Bielefeld|Borussia D=Borussia Dortmund|Eintracht F=Eintracht Frankfurt|Eintrcaht F=Eintracht Frankfurt|Energie=Energie Cottbus|Alemannia=Alemannia Aachen',
    2007: 'KAI=1. FC Kaiserslautern|Borussia M=Bor. Monchengladbach|Köln=1. FC Koln|Alemannia=Alemannia Aachen|CZ Jena=Carl Zeiss Jena|Wehen=SV Wehen Wiesbaden|Erzgebirge=Erzgebirge Aue|Greuther Fürth=SpVgg Greuther Furth|Kickers O=Kickers Offenbach|1860 München=1860 Munchen',
}.items()}
WIR = 'Bor. Monchengladbach'
# Hier nennen die beiden Quellen verschiedene Tage. Es gilt der Termin im Vereinsspielplan des DFB (datencenter.dfb.de).
DFB = {
    (1965, 'H', 'TSV 1860 Munchen'): '1965-12-29', (1965, 'H', 'Karlsruher SC'): '1966-01-29', (1965, 'A', 'Eintracht Braunschweig'): '1966-05-28',
    (1966, 'H', '1. FC Koln'): '1967-05-12', (1967, 'H', 'FC Schalke 04'): '1968-01-06', (1967, 'A', 'VfB Stuttgart'): '1968-01-13',
    (1967, 'H', 'Werder Bremen'): '1968-01-20', (1968, 'H', 'FC Schalke 04'): '1969-03-22', (1969, 'H', 'Alemannia Aachen'): '1969-10-31',
    (1970, 'A', 'Hertha BSC'): '1970-11-07', (1970, 'H', 'Borussia Dortmund'): '1970-11-13', (1970, 'A', 'VfB Stuttgart'): '1971-05-08',
    (1971, 'H', 'VfB Stuttgart'): '1971-08-31', (1971, 'A', 'Bayern Munchen'): '1971-09-03', (1971, 'H', 'Hamburger SV'): '1971-09-24',
    (1971, 'A', 'Fortuna Dusseldorf'): '1971-10-30', (1971, 'H', 'Rot-Weiss Oberhausen'): '1971-11-27', (1971, 'A', 'Hertha BSC'): '1972-05-27',
    (1973, 'H', '1. FC Koln'): '1973-09-29', (1973, 'H', 'Werder Bremen'): '1974-02-15', (1974, 'H', 'MSV Duisburg'): '1974-09-21',
    (1974, 'A', 'Eintracht Braunschweig'): '1975-01-18', (1974, 'A', 'MSV Duisburg'): '1975-03-01', (1974, 'A', 'FC Schalke 04'): '1975-05-31',
    (1976, 'A', 'Borussia Dortmund'): '1976-09-04', (1976, 'H', 'TeBe Berlin'): '1976-10-29', (1977, 'H', '1. FC Koln'): '1977-10-01',
    (1977, 'H', 'VfL Bochum'): '1977-12-09', (1978, 'H', 'Hamburger SV'): '1979-02-09', (1979, 'A', 'VfB Stuttgart'): '1979-12-01',
    (1982, 'H', 'Eintracht Frankfurt'): '1982-10-01', (1982, 'H', '1. FC Kaiserslautern'): '1983-05-28', (1982, 'A', 'Borussia Dortmund'): '1983-06-04',
    (1984, 'H', 'Eintracht Braunschweig'): '1984-10-11', (1984, 'A', '1. FC Koln'): '1984-11-13', (1984, 'H', 'Bayern Munchen'): '1984-12-11',
    (1986, 'A', 'FC 08 Homburg'): '1987-05-02', (1989, 'H', '1. FC Nurnberg'): '1990-03-09', (1991, 'A', '1. FC Nurnberg'): '1992-04-18',
    (1998, 'H', 'SC Freiburg'): '1998-11-22', (1999, 'A', '1. FC Nurnberg'): '2000-05-26', (2004, 'A', 'Arminia Bielefeld'): '2004-08-08',
    (2007, 'A', 'VfL Osnabruck'): '2008-02-24',  # so in der zweiten Liste und im Saisonartikel der italienischen Wikipedia
}
# Punktabzüge mit dem Tag, von dem an sie in der Tabelle standen. Dresden und Kaiserslautern begannen die Saison damit
# (dynamo-dresden.de „Minus vier, na und“, uefa.com vom 27. März 2003), Koblenz bekam am 24. April 2008 acht Punkte
# abgezogen, am 8. Mai 2008 wurden es sechs (kicker.de).
ABZUG = {
    1993: {'Dynamo Dresden': [('1993-07-01', 4)]}, 2003: {'1. FC Kaiserslautern': [('2003-07-01', 3)]},
    2007: {'TuS Koblenz': [('2008-04-24', 8), ('2008-05-08', 6)]},
}
# Hier steht bei RSSSF nur der erste Tag jeder Runde. Den Tag des Spiels nennt die zweite Liste.
NUR_RUNDE = {1999}
SP = re.compile(r'^\s{0,3}(\S.*?)(?:\s+|(?<=[a-z])(?=1\d))(\d{1,2})\s*[-:]\s*(\d{1,2})\s+(\S.*)$')
DAT = re.compile(r'\[\s*(' + '|'.join(MON) + r')[a-z]*\.?\s+(\d+)')

def tag(jahr, m, t):
    try: return datetime.date(jahr, m, t)
    except ValueError: return None

def rsssf(jahr):
    """Alle Spiele einer Spielzeit: (runde, datum, heim, gast, tore, gegentore, klammer)."""
    roh = (Q / ('%02d.html' % ((jahr + 1) % 100))).read_bytes().decode('cp1252', 'replace')
    z = html.unescape(re.sub(r'<[^>]*>', '', roh)).replace('\r', '').split('\n')
    i = next(i for i, l in enumerate(z) if re.match(r'^\s*\d+\s*\.\s*(VfL )?Bor.*gladbach(?! ?(II|Am))', l))
    platz = re.match(r'\s*(\d+).*?gladbach\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s*[-:]\s*(\d+)\s+(\d+)', z[i])
    aus, datum, runde = [], None, 0
    while i < len(z):
        l = z[i]; r = re.match(r'^\s*(?:Round|Runde|Matchday)\s+(\d+)', l)
        if r:
            if runde >= 30 and int(r[1]) < runde - 3: break
            runde = int(r[1])
        elif runde and re.match(r'^\s*(Final Table|Top ?[Ss]corers|DFB|German Cup|Half)', l): break
        s, d = SP.match(l), DAT.search(l)
        neu = tag(jahr + (MON[d[1]] < 7), MON[d[1]], int(d[2])) if d else None
        if d and not s: datum = neu
        if s and runde and ',' not in s[1] and '(' not in s[1] and len(s[1]) < 30:
            gast = re.split(r'\s{2,}|\(|\[', s[4])[0].strip()
            if re.fullmatch(r"[\w.'’´\x92\- /]+", gast) and not re.search(r' \d+$', gast.replace(' 1860', '').replace(' 04', '')):
                kl, j = s[4][len(gast):], i
                while kl.count('(') > kl.count(')') and j + 1 < len(z) and j < i + 8:
                    j += 1; kl += ' ' + z[j].strip()
                aus.append((runde, neu if d else datum, s[1].strip(), gast, int(s[2]), int(s[3]), re.sub(r'\s+', ' ', kl).strip()))
        i += 1
    return [int(x) for x in platz.groups()], aus

K = lambda s: re.sub('[^a-z0-9]', '', re.sub(r'\b(1\.? ?FC|FC|SC|SV|TSV|VfB|VfL|MSV|FSV)\b', '', s).lower().translate(str.maketrans('öüäßé', 'ouase')).replace('oe', 'o').replace('ue', 'u'))
AL = dict(klautern='kaiserslautern', sbrucken='saarbrucken', bschweig='braunschweig', mgladbach='monchengladbach', borussiamg='monchengladbach', bourssiamg='monchengladbach',
    wscheid='wattenscheid', meidericher='meiderich', werder='bremen', hansa='rostock', arminia='bielefeld', stkickers='stuttgarterkickers', stuttgarterk='stuttgarterkickers', tbberlin='tebe', rwessen='essen', rotweis='essen',
    rwoberhausen='oberhausen', kalsruher='karlsruher', munchen='bayern', berlin='hertha', alemannia='aachen', dynamo='dresden', waldhof='mannheim', fortuna='dusseldorf', bwberlin='blauweis', forkoln='fortunakoln', hsv='hamburger', msv='', ssvulm='ulm')

def zweit():
    d = collections.defaultdict(dict)
    for r in csv.DictReader(open(Q / 'germany.csv', encoding='utf-8')):
        j = int(r['Season'])
        if r['tier'] == ('2' if j in LIGA2 else '1'):
            d[j][(r['home'], r['visitor'])] = (datetime.date.fromisoformat(r['Date']), int(r['hgoal']), int(r['vgoal']))
    return d

def namen(kurz, lang):
    aus = {}
    for n in kurz:
        k = K(n); k = AL.get(k, k)
        if n == 'MSV' or (k == 'duisburg' and 'MSV Duisburg' not in lang): c = [x for x in lang if 'MSV' in x or 'Meiderich' in x]
        else:
            c = [x for x in lang if k in K(x) or (len(K(x)) > 4 and K(x) in k)] if k != 'uerdingen' and k != 'urdingen' else [x for x in lang if 'Uerdingen' in x]
            if k == 'stuttgart': c = [x for x in c if 'Kickers' not in x]
            if k == 'stuttgarterkickers': c = [x for x in lang if 'Kickers' in x and 'Stuttg' in x]
            if k == 'koln': c = [x for x in c if 'Fortuna' not in x]
            if k == 'dusseldorf': c = [x for x in lang if 'Dusseldorf' in x]
        if len(c) != 1: raise SystemExit(f'Name unklar: {n} {c}')
        aus[n] = c[0]
    return aus

def tabelle(spiele, jahr, bis=None):
    e = collections.defaultdict(lambda: [0, 0, 0, 0])
    for (h, a), (d, x, y) in spiele.items():
        if bis and d > bis: continue
        for t, g, q in ((h, x, y), (a, y, x)):
            z = e[t]; z[0] += (3 if jahr >= 1995 else 2) * (g > q) + (g == q); z[1] += g; z[2] += q; z[3] += 1
    for t, liste in ABZUG.get(jahr, {}).items():
        e[t][0] -= next((p for ab, p in reversed(liste) if not bis or str(bis) >= ab), 0)
    art = (lambda z: (z[0], z[1] / z[2] if z[2] else 99, z[1])) if jahr < 1969 else (lambda z: (z[0], z[1] - z[2], z[1]))
    ich = art(e[WIR])
    return 1 + sum(art(z) > ich for t, z in e.items() if t != WIR), e[WIR]

def schuetzen(kl, daheim, heim, gast):
    """Gladbachs Torschützen aus „(Heynckes 40, 74, Rupp 51 - Müller 12)“, None wenn die Zahl nicht passt."""
    tore, gegen = (heim, gast) if daheim else (gast, heim)
    if not tore: return []
    m = re.match(r'\((.*?)\)', re.sub(r'\([^()]*\)(?=[^()]*\))', '', kl))
    if not m: return None
    t = m[1]
    teile = re.split(r'\s+-\s*|\s*-\s+', t)
    if heim and gast:
        if len(teile) != 2: return None
        t = teile[0 if daheim else 1]
    elif len(teile) != 1: return None
    aus, name = [], None
    for w in [w.strip() for w in t.split(',')]:
        m = re.fullmatch(r"(?:(\D+?)\s+)?(\d{1,3})(?:\+\d+)?\s*(pen|p|og|o)?\.?", w)
        if not m: return None
        name = m[1] or name
        if not name: return None
        art = {'pen': 'E', 'p': 'E', 'og': 'O', 'o': 'O'}.get(m[3] or '', '')
        aus.append((name, int(m[2]), art))
    return aus if len(aus) == tore else None

def date_min(liste): return datetime.date.fromisoformat(min(x['d'] for x in liste))

def termine(jahr, zwei, bericht, schief):
    """Jedes Spiel der Saison mit Tag und Ergebnis. Widersprechen sich die Quellen beim Tag, entscheidet der Reihe nach: der Spielplan
    des DFB, ob einer der Vereine am selben oder am nächsten Tag schon ein anderes Spiel hatte, und der Rest des Spieltags."""
    soll, sp = rsssf(jahr); lang = sorted({h for h, _ in zwei})
    eigen, klammer, runden = {}, {}, collections.defaultdict(list)
    fest = FEST.get(jahr, {}); m = fest | namen({t for p in sp for t in p[2:4]} - set(fest), lang)
    for r, d, h, a, x, y, kl in sp:
        k = (m[h], m[a])
        if k not in zwei: zwei[k] = (d, x, y); bericht['nur RSSSF'] += 1
        passt = zwei[k][1:] == (x, y)
        if not passt: schief.append((jahr, k, (x, y), zwei[k][1:]))
        # Steht eine Paarung zweimal da, war einmal Heim und Gast oder ein Verein verwechselt. Dann gilt die Zeile, deren Ergebnis stimmt.
        if k in eigen and not passt: continue
        for ks in runden.values():
            if k in ks: ks.remove(k)
        eigen[k] = (d,) + zwei[k][1:]; klammer[k] = kl; runden[r].append(k)
    fehlt = set(zwei) - set(eigen); bericht['fehlt'] += len(fehlt)
    for k in sorted(fehlt): schief.append((jahr, k, 'fehlt in der ersten Quelle')); eigen[k] = zwei[k]
    gut = dict(eigen); offen = set(); runde_von = {k: r for r, ks in runden.items() for k in ks}
    einig = {k: d for k, (d, _, _) in eigen.items() if d == zwei[k][0]}
    def doppelt(k, d): return any(q != k and set(q) & set(k) and abs((t - d).days) < 2 for q, t in einig.items())
    for k, (d, x, y) in eigen.items():
        d2 = zwei[k][0]; bericht['spiele'] += 1
        if d == d2: continue
        if jahr in NUR_RUNDE: gut[k] = (d2, x, y); continue
        bericht['datum anders'] += 1
        rest = [zwei[q][0].toordinal() for q in runden.get(runde_von.get(k), []) if q != k and q in einig]
        mitte = statistics.median(rest) if len(rest) >= 3 else None
        a, b = (abs(d.toordinal() - mitte) if d and mitte else 999), (abs(d2.toordinal() - mitte) if mitte else 999)
        fest = DFB.get((jahr, 'H' if k[0] == WIR else 'A', k[1] if k[0] == WIR else k[0])) if WIR in k else None
        if fest: wahl = datetime.date.fromisoformat(fest); zwei[k] = (wahl, x, y)
        elif d and doppelt(k, d) != doppelt(k, d2): wahl = d2 if doppelt(k, d) else d; bericht['sonst zwei Spiele'] += 1
        elif a <= 2 < b - 3: wahl = d
        elif b <= 2 < a - 3 or d is None: wahl = d2
        else: offen.add(k); wahl = d if d.weekday() in (4, 5, 6) and d2.weekday() not in (4, 5, 6) else d2
        gut[k] = (wahl, x, y)
    for v in lang:
        tage = sorted((d, k) for k, (d, _, _) in gut.items() if v in k)
        for (d, k), (e, q) in zip(tage, tage[1:]):
            if (e - d).days < 2: raise SystemExit(f'{jahr}: {v} spielt {d} {k} und {e} {q}')
    return soll, gut, klammer, offen, eigen

def main():
    z2 = zweit(); staende = {}; partien = {}; alles = []; saisons = []; bericht = collections.Counter(); unsicher = []; schief = []
    for jahr in range(1965, 2008):
        zwei = z2[jahr]; soll, gut, klammer, offen, eigen = termine(jahr, zwei, bericht, schief)
        platz, e = tabelle(gut, jahr)
        if (platz, e[1], e[2]) != (soll[0], soll[5], soll[6]): schief.append((jahr, 'Abschlusstabelle', platz, e, soll))
        s = u = n = 0; liste = []
        for (h, a), (d, x, y) in gut.items():
            if WIR not in (h, a): continue
            da = h == WIR; t, g = (x, y) if da else (y, x); s += t > g; u += t == g; n += t < g
            p1 = tabelle(gut, jahr, d)[0]; p2 = tabelle(zwei, jahr, zwei[(h, a)][0])[0]; bericht['platz gleich'] += p1 == p2; bericht['platz'] += 1
            wer = schuetzen(berichtigt(int(d.strftime('%Y%m%d')), klammer.get((h, a), '')), da, x, y); bericht['torschützen'] += wer is not None
            if (h, a) in offen: unsicher.append((str(d), str(zwei[(h, a)][0]), str(eigen[(h, a)][0]), a if da else h))
            liste.append(dict(d=d.isoformat(), u=(h, a) in offen, h=da, g=a if da else h, t=t, k=g, p=p1 if p1 == p2 else -p1, w=wer))
        liste.sort(key=lambda q: q['d']); alles += liste
        tage = sorted({v[0] for v in gut.values()} | {v[0] for v in zwei.values()}); folge = []
        erst = date_min(liste)
        for t in tage:
            if t < erst: continue
            a, b = tabelle(gut, jahr, t)[0], tabelle(zwei, jahr, t)[0]; bericht['tage'] += 1; bericht['tage gleich'] += a == b
            w = [a]  # Nennt die zweite Liste andere Tage, käme manchmal ein anderer Platz heraus. Es gelten die Tage aus termine().
            if not folge or folge[-1][1] != w: folge.append([t.isoformat(), w])
        staende[jahr] = folge; partien[jahr] = sorted([d.isoformat(), h, a, x, y] for (h, a), (d, x, y) in gut.items())
        # Der gerechnete Platz zählt: RSSSF führt Gladbach 1968/69 als Vierten, nach dem Torquotienten war es Platz 3.
        saisons.append(dict(j=jahr, l=2 if jahr in LIGA2 else 1, p=platz, s=s, u=u, n=n, t=e[1], k=e[2], z=soll[7]))
        if (s, u, n) != tuple(soll[2:5]): schief.append((jahr, 'Bilanz', (s, u, n), soll))
    print(dict(bericht)); print('Auffällig', len(schief)); [print(' ', x) for x in schief]; print('Datum offen', len(unsicher)); [print(' ', x) for x in unsicher]
    json.dump(dict(spiele=alles, saisons=saisons, staende=staende, partien=partien), open(ZIEL / 'alle_1965_2007.json', 'w'), ensure_ascii=False)

if __name__ == '__main__': main()
