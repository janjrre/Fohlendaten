#!/usr/bin/env python3
"""Baut daten/gladbacher.json: jeder, der seit 1965 ein Pflichtspiel für Gladbach gemacht hat, dazu bekannte Namen von davor.

  python3 -I werkzeuge/gladbacher.py holen ORDNER              fragt Wikidata ab (CC0), schreibt q-, team-, mehr- und ziel-Dateien nach ORDNER
  python3 -I werkzeuge/gladbacher.py bauen ORDNER tj.json      baut die Datei. tj.json: Torschützen aus dct_torjaeger(), Name und Tore

Von Hand geprüfte Angaben stehen in werkzeuge/gladbacher-geprueft.json und gewinnen immer: Zeit in Gladbach, Spiele, Position, Länderspiele,
Titel, dazu „nein“ für alle, die nie für die erste Mannschaft gespielt haben. Die Geschichten stehen nicht hier, sondern in WordPress.
"""
import collections, datetime, glob, json, os, re, subprocess, sys, time, unicodedata
from zoneinfo import ZoneInfo

HIER = os.path.dirname(os.path.abspath(__file__))
THEMA = os.path.join(HIER, '..', 'theme', 'datencheck-theme')
ZIEL = os.path.join(THEMA, 'daten', 'gladbacher.json')
VEREIN = 'Q101959'
# Wikidata schreibt manche Namen anders als wir.
ALIAS = {'Raffael': 'Raffael Caetano de Araújo', 'Rudolf Gores': 'Rudi Gores', 'Igor Belanow': 'Ihor Bjelanow', 'Erik Willaarts': 'Eric Willaarts', 'Nathan Ngoumou': "Nathan N'Goumou", 'Shmuel Rosenthal': 'Schmuel Rosenthal', 'Giovanni Reyna': 'Gio Reyna', 'Roman Neustädter': 'Roman Petrowitsch Neustädter'}
# In der geprüften Liste noch unter der alten Schreibweise der Torliste.
UMBENANNT = {'igor-belanov': 'igor-belanow', 'jordan-pefok': 'jordan-siebatcheu', 'kasper-boegelund': 'kasper-bogelund'}
# Beim Verein, aber nie als Spieler der ersten Mannschaft, oder ein ganz anderer Mensch mit diesem Namen.
RAUS = {'Udo Lattek', 'André Schubert', 'Hermann Pohl'}
MANNSCHAFT = {'Fußballtorwart': 'Tor', 'Torwart': 'Tor', 'Abwehrspieler': 'Abwehr', 'Innenverteidiger': 'Abwehr', 'Außenverteidiger': 'Abwehr', 'Libero': 'Abwehr', 'Vorstopper': 'Abwehr', 'wing half': 'Mittelfeld', 'Mittelfeldspieler': 'Mittelfeld', 'Offensives Mittelfeld': 'Mittelfeld', 'defensiver Mittelfeldspieler': 'Mittelfeld', 'linker Mittelfeldspieler': 'Mittelfeld', 'Sturm': 'Sturm', 'Mittelstürmer': 'Sturm', 'Flügelspieler': 'Sturm', 'Flügelstürmer': 'Sturm'}
LAND = {'Königreich Dänemark': 'Dänemark', 'Königreich der Niederlande': 'Niederlande', 'Vereinigte Staaten': 'USA', 'Vereinigtes Königreich': 'Großbritannien', 'Deutsche Demokratische Republik': 'DDR', 'Sozialistische Föderative Republik Jugoslawien': 'Jugoslawien', 'Bundesrepublik Deutschland bis 1990': 'Deutschland', 'Bosnien und Herzegowina': 'Bosnien-Herzegowina'}
ELF = {'deutsch': 'Deutschland', 'dänisch': 'Dänemark', 'schweizer': 'Schweiz', 'belgisch': 'Belgien', 'österreichisch': 'Österreich', 'norwegisch': 'Norwegen', 'schwedisch': 'Schweden', 'tschechisch': 'Tschechien', 'israelisch': 'Israel', 'japanisch': 'Japan', 'polnisch': 'Polen', 'australisch': 'Australien', 'finnisch': 'Finnland', 'niederländisch': 'Niederlande', 'kamerunisch': 'Kamerun', 'algerisch': 'Algerien', 'luxemburgisch': 'Luxemburg', 'togoisch': 'Togo', 'ukrainisch': 'Ukraine', 'serbisch-montenegrinisch': 'Serbien und Montenegro', 'serbisch': 'Serbien', 'kroatisch': 'Kroatien', 'brasilianisch': 'Brasilien', 'kanadisch': 'Kanada', 'französisch': 'Frankreich', 'jugoslawisch': 'Jugoslawien', 'tschechoslowakisch': 'Tschechoslowakei', 'rumänisch': 'Rumänien', 'ghanaisch': 'Ghana', 'slowakisch': 'Slowakei', 'tunesisch': 'Tunesien', 'südafrikanisch': 'Südafrika', 'nigerianisch': 'Nigeria', 'albanisch': 'Albanien', 'ungarisch': 'Ungarn', 'argentinisch': 'Argentinien', 'angolanisch': 'Angola', 'türkisch': 'Türkei', 'malisch': 'Mali', 'ivorisch': 'Elfenbeinküste', 'venezolanisch': 'Venezuela', 'paraguayisch': 'Paraguay', 'russisch': 'Russland', 'spanisch': 'Spanien', 'guineisch': 'Guinea', 'syrisch': 'Syrien', 'bosnisch-herzegowinisch': 'Bosnien-Herzegowina', 'griechisch': 'Griechenland', 'italienisch': 'Italien', 'portugiesisch': 'Portugal', 'armenisch': 'Armenien', 'indonesisch': 'Indonesien', 'englisch': 'England', 'irisch': 'Irland', 'kolumbianisch': 'Kolumbien', 'marokkanisch': 'Marokko', 'südkoreanisch': 'Südkorea', 'slowenisch': 'Slowenien', 'der vereinigten staaten': 'USA', 'der udssr': 'Sowjetunion', 'der ddr': 'DDR', 'der republik kongo': 'Republik Kongo', 'us-amerikanisch': 'USA', 'bulgarisch': 'Bulgarien', 'georgisch': 'Georgien', 'weißrussisch': 'Belarus', 'isländisch': 'Island'}


def fragen(frage, ziel):
    for _ in range(3):
        code = subprocess.run(['curl', '-s', '-m', '58', '-A', 'spieldaten/1.0', '-H', 'Accept: application/sparql-results+json', '--data-urlencode', 'query=' + frage, 'https://query.wikidata.org/sparql', '-o', ziel, '-w', '%{http_code}'], capture_output=True, text=True).stdout
        if code == '200':
            return
        time.sleep(5)
    sys.exit('Wikidata antwortet nicht: ' + ziel)


def zeilen(muster):
    return [{k: v['value'] for k, v in b.items()} for f in sorted(glob.glob(muster)) for b in json.load(open(f))['results']['bindings']]


def nummer(url):
    return url.rsplit('/', 1)[1]


PERSON = """SELECT ?p ?name ?en ?geb ?gebp ?tot ?totp ?ort ?gross ?g ?artikel WHERE { VALUES ?p { %s }
  OPTIONAL { ?p rdfs:label ?name FILTER( lang(?name) = "de" ) } OPTIONAL { ?p rdfs:label ?en FILTER( lang(?en) = "en" ) }
  OPTIONAL { ?p p:P569 ?gs . ?gs a wikibase:BestRank ; psv:P569 [ wikibase:timeValue ?geb ; wikibase:timePrecision ?gebp ] }
  OPTIONAL { ?p p:P570 ?ts . ?ts a wikibase:BestRank ; psv:P570 [ wikibase:timeValue ?tot ; wikibase:timePrecision ?totp ] }
  OPTIONAL { ?p wdt:P19/rdfs:label ?ort FILTER( lang(?ort) = "de" ) } OPTIONAL { ?p wdt:P2048 ?gross } OPTIONAL { ?p wdt:P21 ?g }
  OPTIONAL { ?artikel schema:about ?p ; schema:isPartOf <https://de.wikipedia.org/> } }"""
STATION = """SELECT ?p ?team ?von ?vong ?bis ?bisg ?spiele ?tore ?leihe WHERE { VALUES ?p { %s } ?p p:P54 ?s . ?s ps:P54 ?team ; wikibase:rank ?rang . FILTER( ?rang != wikibase:DeprecatedRank )
  OPTIONAL { ?s pqv:P580 [ wikibase:timeValue ?von ; wikibase:timePrecision ?vong ] } OPTIONAL { ?s pqv:P582 [ wikibase:timeValue ?bis ; wikibase:timePrecision ?bisg ] } OPTIONAL { ?s pq:P1350 ?spiele } OPTIONAL { ?s pq:P1351 ?tore } OPTIONAL { ?s pq:P1642 ?leihe } }"""
MEHR = "SELECT ?p ?was ?ziel WHERE { VALUES ?p { %s } VALUES ?was { wdt:P413 wdt:P27 wdt:P1532 wdt:P1344 wdt:P166 wdt:P22 wdt:P40 wdt:P3373 } ?p ?was ?ziel }"
NAME = "SELECT ?z ?de ?en WHERE { VALUES ?z { %s } OPTIONAL { ?z rdfs:label ?de FILTER(lang(?de)='de') } OPTIONAL { ?z rdfs:label ?en FILTER(lang(?en)='en') } }"


def holen(ordner):
    """Alle mit Gladbach als Station, dazu die Nummern aus gladbacher-geprueft.json, denen dieser Eintrag bei Wikidata fehlt."""
    os.makedirs(ordner, exist_ok=True)
    fragen('SELECT DISTINCT ?p WHERE { ?p p:P54/ps:P54 wd:%s }' % VEREIN, ordner + '/alle.json')
    leute = {nummer(x['p']) for x in zeilen(ordner + '/alle.json')} | {x['wikidata'] for x in geprueft().values() if x.get('wikidata')}
    leute = sorted(leute)
    for art, frage in (('person', PERSON), ('team', STATION), ('mehr', MEHR)):
        for i in range(0, len(leute), 80):
            fragen(frage % ' '.join('wd:' + x for x in leute[i:i + 80]), '%s/%s-%02d.json' % (ordner, art, i // 80))
            time.sleep(1)
    ziele = {nummer(x['team']) for x in zeilen(ordner + '/team-*.json')} | {nummer(x['ziel']) for x in zeilen(ordner + '/mehr-*.json') if '/entity/Q' in x['ziel']}
    ziele = sorted(ziele)
    for i in range(0, len(ziele), 250):
        fragen(NAME % ' '.join('wd:' + x for x in ziele[i:i + 250]), '%s/ziel-%02d.json' % (ordner, i // 250))
        time.sleep(1)
    print(len(leute), 'Personen,', len(ziele), 'Ziele')


def geprueft():
    pfad = os.path.join(HIER, 'gladbacher-geprueft.json')
    alle = json.load(open(pfad, encoding='utf-8')) if os.path.exists(pfad) else {}
    return {UMBENANNT.get(i, i): f for i, f in alle.items()}


def kurz(name):
    name = name.translate(str.maketrans({'ä': 'ae', 'ö': 'oe', 'ü': 'ue', 'Ä': 'ae', 'Ö': 'oe', 'Ü': 'ue', 'ß': 'ss', 'ø': 'o', 'Ø': 'o', 'æ': 'ae', 'Æ': 'ae', 'å': 'a', 'ł': 'l', 'Ł': 'l', 'đ': 'd', 'ð': 'd', 'ı': 'i'}))
    return re.sub('[^a-z0-9]+', '-', unicodedata.normalize('NFKD', name).encode('ascii', 'ignore').decode().lower() if "'" not in name and '’' not in name else unicodedata.normalize('NFKD', name.replace('’', '-').replace("'", '-')).encode('ascii', 'ignore').decode().lower()).strip('-')


def gleich(name):
    return re.sub('[^a-z]+', ' ', kurz(name).replace('-', ' ')).strip()


def tag(wert, genau):
    """„1945-05-09“, bei unsicheren Tagen nur das Jahr."""
    return '' if not wert else wert[:10] if str(genau) == '11' else wert[:4]


def jahr(wert):
    return int(wert[:4]) if wert and wert[:4].isdigit() else None


def zahl(wert):
    return int(float(wert)) if wert not in (None, '') else None


# So heißt der Verein im Spielarchiv.
UNSER = {'Fortuna Düsseldorf': 'Düsseldorf', 'Hertha BSC': 'Hertha', 'Arminia Bielefeld': 'Bielefeld', 'FC Schalke 04': 'Schalke', '1. FC Kaiserslautern': 'Kaiserslautern', 'FC Bayern München': 'Bayern', 'KFC Uerdingen 05': 'Uerdingen', 'TSV 1860 München': '1860 München', '1. FC Nürnberg': 'Nürnberg', 'MSV Duisburg': 'Duisburg', 'Bayer 04 Leverkusen': 'Leverkusen', 'Eintracht Frankfurt': 'Frankfurt', 'VfB Stuttgart': 'Stuttgart', 'Alemannia Aachen': 'Aachen', 'Borussia Dortmund': 'Dortmund', 'VfL Wolfsburg': 'Wolfsburg', 'VfL Bochum': 'Bochum', 'FC Augsburg': 'Augsburg', 'Hannover 96': 'Hannover', 'SC Freiburg': 'Freiburg', '1. FC Köln': 'Köln', 'Karlsruher SC': 'Karlsruhe', 'Werder Bremen': 'Bremen', 'SC Paderborn 07': 'Paderborn', 'Hansa Rostock': 'Rostock', 'Hamburger SV': 'HSV', 'SpVgg Greuther Fürth': 'Fürth', 'Rot-Weiss Essen': 'Essen', 'Rot-Weiß Oberhausen': 'Oberhausen', 'VfL Osnabrück': 'Osnabrück', 'Kickers Offenbach': 'Offenbach', 'SC Fortuna Köln': 'Fortuna Köln', '1. FSV Mainz 05': 'Mainz', 'Rot Weiss Ahlen': 'Ahlen', 'TSG 1899 Hoffenheim': 'Hoffenheim', 'SSV Ulm 1846': 'Ulm', '1. FC Saarbrücken': 'Saarbrücken', 'Wuppertaler SV': 'Wuppertal', 'Eintracht Braunschweig': 'Braunschweig', 'FC St. Pauli': 'St. Pauli', 'SV Waldhof Mannheim': 'Mannheim', '1. FC Heidenheim 1846': 'Heidenheim', 'Energie Cottbus': 'Cottbus', 'Tennis Borussia Berlin': 'Tennis Borussia Berlin', 'SG Wattenscheid 09': 'Wattenscheid', 'FC 08 Homburg': 'Homburg', 'FC Erzgebirge Aue': 'Aue', 'FC Ingolstadt 04': 'Ingolstadt', 'TuS Koblenz': 'Koblenz', 'SV Darmstadt 98': 'Darmstadt', 'Dynamo Dresden': 'Dresden', '1. FC Union Berlin': 'Union Berlin', 'RB Leipzig': 'Leipzig', 'VfB Leipzig': 'VfB Leipzig', 'Chemnitzer FC': 'Chemnitz', 'Stuttgarter Kickers': 'Stuttgarter Kickers', 'SV Wehen Wiesbaden': 'Wehen Wiesbaden', 'SV Tasmania Berlin': 'Tasmania Berlin', 'SSV Reutlingen 05': 'Reutlingen', 'Holstein Kiel': 'Kiel', 'FC Carl Zeiss Jena': 'Jena', 'Borussia Neunkirchen': 'Neunkirchen'}
# Im Archiv steht nur der Nachname, und das Tor schoss der andere: In Schalke traf gegen Gladbach jedes Mal Erwin Kremers, nie sein Zwilling Helmut,
# bei Hertha 1975 Kurt Müller, nicht Ludwig (beides nach den Saisonseiten der RSSSF, duit73, duit75, duit76 und duit78).
FREMD = {'Helmut Kremers', 'Ludwig Müller'}


def vereinsname(name):
    """Schreibfehler und Zusätze aus Wikidata."""
    name = re.sub(r' \(.*\)', '', name)
    return {'Ferencváros Budapestl': 'Ferencváros Budapest', 'FC Viktoria Köln': 'Viktoria Köln', 'SC Viktoria Köln': 'Viktoria Köln', 'AaB Fodbold': 'Aalborg BK', 'Beitar Tel Aviv F.C.': 'Beitar Tel Aviv', 'Maccabi Tel Aviv FC': 'Maccabi Tel Aviv', 'F.C.V. Dender E.H.': 'FCV Dender', 'Djurgårdens IF Fotbollsförening': 'Djurgårdens IF', 'Football Club Molenbeek Brussels Strombeek': 'FC Brüssel', 'Spvgg. 03 Neu-Isenburg': 'SpVgg Neu-Isenburg', 'Racing White Daring Molenbeek': 'RWD Molenbeek', 'Servette FC Genève': 'Servette Genf', 'KRC Genk': 'KRC Genk'}.get(name, name)


def stationen(vereine):
    """Jede Station einmal: Doppelte Angaben fallen weg, Anschlussverträge beim selben Verein werden eine Zeile."""
    aus = []
    for v in sorted(vereine, key=lambda w: (w[1], w[2] or 9999)):
        v = [vereinsname(v[0])] + v[1:]
        if v[0] == 'Team 2006':
            continue
        alt = next((a for a in aus if a[0] == v[0] and a[5] == v[5] and v[1] <= (a[2] or 9999)), None)
        if not alt:
            aus.append(v)
        elif [alt[1], alt[2]] == [v[1], v[2]] or (alt[3], alt[4]) == (v[3], v[4]) or None in (alt[3], v[3]) or v[1] < (alt[2] or 9999):
            # Zwei Angaben über dieselbe Zeit: Die mit mehr Spielen ist die neuere.
            if (v[3] or 0) > (alt[3] or 0):
                alt[3:5] = v[3:5]
            alt[2] = None if None in (alt[2], v[2]) else max(alt[2], v[2])
        else:
            alt[2], alt[3], alt[4] = v[2], alt[3] + v[3], (alt[4] or 0) + (v[4] or 0)
    # Dieselbe Station unter zwei Namen (VfB und Lokomotive Leipzig) oder einmal als Leihe und einmal fest: gleiche Spiele und Tore, Zeiten berühren sich.
    klar = []
    for v in aus:
        alt = next((a for a in klar if v[3] and a[3:5] == v[3:5] and v[1] <= (a[2] or 9999) and (a[0] == v[0] or a[1:3] == v[1:3])), None)
        if alt:
            alt[2] = None if None in (alt[2], v[2]) else max(alt[2], v[2])
        else:
            klar.append(v)
    return klar


def berichtigt(v, neu, name):
    """Geprüfte Nachträge zu den Vereinen: weg [[Verein, ab]], ende [[Verein, ab, bis]], dazu [[Verein, von, bis, Spiele, Tore, Leihe]]. Steht dort ganz, ersetzt diese Liste alles."""
    if neu.get('ganz'):
        return [list(z) for z in sorted(neu['ganz'], key=lambda x: x[1])]
    for was in ('weg', 'ende'):
        for z in neu.get(was, []):
            treffer = [x for x in v if x[:2] == z[:2]]
            if len(treffer) != 1:
                print('Station nicht gefunden:', name, z)
            elif was == 'weg':
                v.remove(treffer[0])
            else:
                treffer[0][2] = z[2]
    for z in neu.get('dazu', []):
        if any(x[:2] == z[:2] for x in v):
            print('Station schon da:', name, z)
        else:
            v.append(list(z))
    return sorted(v, key=lambda x: x[1]) if neu else v


def gegen_uns(e, spiele, blaetter):
    """Tore gegen Gladbach, geschossen für einen anderen Verein: [Tag, Verein, Minute, Stand, Elfmeter]."""
    nach, aus = gleich(e['n'].split()[-1]), {}
    if e['n'] in FREMD:
        return []
    for v in e.get('v', []):
        verein = UNSER.get(v[0], '-')
        # Bis Januar 1967 steht der MSV Duisburg im Archiv als Meiderich.
        for tag_, heim, wer, tor, gegentor in spiele.get(verein, []) + (spiele.get('Meiderich', []) if verein == 'Duisburg' else []):
            jahr_ = int(tag_[:4])
            if not v[1] <= jahr_ <= (v[2] or 9999):
                continue
            stand = [0, 0]
            for t in blaetter.get(tag_, {}).get('t', []):
                wir = bool(t[1] & 2) == bool(heim)
                stand[0 if wir else 1] += 1
                if not wir and not t[1] & 4 and gleich(t[2].split(' (')[0].split()[-1]) == nach:
                    aus[(tag_, t[0], str(stand))] = [int(tag_), wer, t[0], '%d:%d' % ((stand[0], stand[1]) if heim else (stand[1], stand[0])), 1 if t[1] & 8 else 0]
    return [aus[k] for k in sorted(aus)]


def spanne(x):
    """Erste und letzte Saison einer Station. Kennt Wikidata den Monat, zählt ein Winterwechsel richtig, sonst gilt der Sommer."""
    monat = lambda k: int(x[k][5:7]) if int(x.get(k + 'g', 0)) >= 10 else 0
    von, bis = jahr(x.get('von')), jahr(x.get('bis'))
    if not von:
        return None
    a = von - 1 if 0 < monat('von') < 6 else von
    b = None if not bis else bis if monat('bis') > 7 else bis - 1
    return [a, b if b is None else max(a, b)]


def saisons(spannen, zeit, s):
    """Alle Spielzeiten, in denen er da war, als Jahreszahlen des Saisonstarts. Wer ein Tor schoss, war sicher da."""
    heute = datetime.date.today()
    jetzt = heute.year if heute.month > 6 else heute.year - 1
    alle = set()
    for a, b in [x for x in spannen if x] or [[z[0], z[1] and max(z[0], z[1] - 1)] for z in zeit]:
        alle |= set(range(a, (jetzt if b is None else b) + 1))
    return sorted(alle | {int(j) for j in (s or {}).get('saisons', {})})


def genauer(z, hier):
    """Die Spielzeiten zu einer geprüften Zeit. Kennt Wikidata den Monat, zählt der: Wer im Januar 2009 kam, war schon 2008/09 da."""
    von = next((w[7][0] for w in hier if w[1] == z[0] and w[7]), z[0])
    bis = None if z[1] is None else next((w[7][1] for w in hier if w[2] == z[1] and w[7] and w[7][1] is not None), max(z[0], z[1] - 1))
    return [von, bis if bis is None else max(von, bis)]


def bauen(ordner, schuetzen):
    namen = {nummer(z['z']): z.get('de') or z.get('en') or '' for z in zeilen(ordner + '/ziel-*.json')}
    leute = collections.OrderedDict()
    for x in zeilen(ordner + '/person-*.json'):
        leute.setdefault(nummer(x['p']), {}).update({k: v for k, v in x.items() if k != 'p' and k not in leute.get(nummer(x['p']), {})})
    wege, mehr = {}, {}
    for x in zeilen(ordner + '/team-*.json'):
        # Dieselbe Station steht mehrfach da, wenn ein Wert zwei Quellen hat.
        wege.setdefault(nummer(x['p']), {})[(nummer(x['team']), jahr(x.get('von')), jahr(x.get('bis')))] = x
    for x in zeilen(ordner + '/mehr-*.json'):
        mehr.setdefault(nummer(x['p']), {}).setdefault(x['was'].rsplit('/', 1)[1], []).append(nummer(x['ziel']))
    tore = {gleich(ALIAS.get(s['name'], s['name'])): s for s in json.load(open(schuetzen, encoding='utf-8'))}
    fest = geprueft()
    aus, offen, wd_id, dran = {}, [], {}, set()
    archiv = json.load(open(THEMA + '/daten/alle-spiele.json', encoding='utf-8'))
    spiele_je, blaetter = {}, {}
    for x in archiv['spiele']:
        spiele_je.setdefault(archiv['gegner'][x[2]], []).append((str(x[0]), x[1], archiv['gegner'][x[2]], x[3], x[4]))
    for datei in glob.glob(THEMA + '/daten/spiele/*.json'):
        blaetter.update(json.load(open(datei, encoding='utf-8')))
    # Die Ligaspiele seit 2009 stehen als Liste in einer eigenen Datei: Anpfiff, Spieltag, daheim, Gegner, Tore, Gegentore, Pause, Torfolge.
    for liste in json.load(open(THEMA + '/daten/zettel.json', encoding='utf-8')).values():
        for z in liste:
            blaetter.setdefault(datetime.datetime.fromtimestamp(z[0], ZoneInfo('Europe/Berlin')).strftime('%Y%m%d'), {'t': z[7] or []})
    for wd, p in leute.items():
        name = re.sub(r'\s*\(.*\)', '', p.get('name') or p.get('en') or '')
        if not name or name in RAUS or p.get('g', '').endswith('Q6581072'):
            continue
        s = tore.pop(gleich(name), None)
        name = s['name'] if s else name
        i = kurz(name)
        f = fest.get(i, {})
        dran.add(i)
        if f.get('nein'):
            continue
        name = f.get('name', name)
        if kurz(name) != i:
            i = kurz(name)
            f = {**f, **fest.get(i, {})}
        liste = []
        for (team, von, bis), x in wege.get(wd, {}).items():
            liste.append([namen.get(team, ''), von, bis, zahl(x.get('spiele')), zahl(x.get('tore')), 1 if 'leihe' in x else 0, team, spanne(x)])
        liste.sort(key=lambda w: (w[1] or 9999, w[2] or 9999))
        hier = [w for w in liste if w[6] == VEREIN]
        spiele = [w[3] for w in hier if w[3] is not None]
        if not s and not sum(spiele) and not f:
            offen.append(name)
            continue
        e = {'n': name, 'wd': wd}
        if p.get('artikel'):
            e['w'] = p['artikel'].rsplit('/', 1)[1]
        elif f.get('wiki'):
            e['w'] = f['wiki']
        e['g'] = f.get('geboren') or tag(p.get('geb'), p.get('gebp'))
        e['o'] = f['ort'] if 'ort' in f else p.get('ort', '')
        if p.get('tot') or f.get('gestorben'):
            e['x'] = f.get('gestorben') or tag(p.get('tot'), p.get('totp'))
        e['h'] = zahl(f.get('groesse') or p.get('gross'))
        if e['h'] and e['h'] < 3:
            e['h'] = int(float(p['gross']) * 100)
        if e['h'] and not 155 < e['h'] < 210:
            e['h'] = None
        if re.search('Deutschland|Jugoslawien', e['o']):
            e['o'] = ''
        land = [LAND.get(namen.get(z, ''), namen.get(z, '')) for z in mehr.get(wd, {}).get('P1532', []) or mehr.get(wd, {}).get('P27', [])]
        e['l'] = list(dict.fromkeys(x for x in land if x and x != 'Deutschland'))[:2] if 'Deutschland' not in land else []
        e['l'] = f.get('land', e['l'])
        platz = collections.Counter(MANNSCHAFT[namen[z]] for z in mehr.get(wd, {}).get('P413', []) if namen.get(z) in MANNSCHAFT)
        e['p'] = f['position'] if 'position' in f else (platz.most_common(1)[0][0] if platz else '')
        if f.get('genau'):
            e['pg'] = f['genau']
        # Die Jugendjahre zählen nicht: Vor 17 spielt hier niemand in der ersten Mannschaft.
        erste = min([w[1] for w in hier if w[1]] or [0])
        if e['g'] and erste and not f and erste - int(e['g'][:4]) > 42:
            print('Falscher Mensch?', name, wd, e['g'], erste)
            e['g'], e['o'], e['h'], e['l'], e['x'] = '', '', None, [], ''
        frueh = int(e['g'][:4]) + 17 if e['g'] else 0
        zeit = []
        for von, bis in sorted(([max(w[1], frueh), w[2]] for w in hier if w[1] and (w[2] or 9999) >= frueh), key=lambda z: (z[0], z[1] or 9999)):
            if zeit and von <= (zeit[-1][1] or 9999):
                zeit[-1][1] = None if None in (zeit[-1][1], bis) else max(zeit[-1][1], bis)
            else:
                zeit.append([von, bis])
        e['z'] = f.get('zeit') or [list(z) for z in dict.fromkeys(map(tuple, zeit))]
        e['j'] = [j for j in saisons([w[7] for w in hier if w[1]], e['z'], s) if j >= frueh - 1] if not f.get('zeit') else f.get('saisons') or saisons([genauer(z, hier) for z in f['zeit']], f['zeit'], s)
        # „auch“: Spielzeiten, in denen einer nach dem Sommer nur noch kurz da war und im Pokal traf. Heynckes im Juli 1970 fehlt, das war der verspätete Pokal der Saison davor.
        e['j'] = sorted(set(e['j']) | set(f.get('auch', [])))
        if not e['z'] and s and s['saisons']:
            j = sorted(map(int, s['saisons']))
            e['z'] = [[j[0], j[-1] + 1]]
        for k in ('bundesliga', 'zweite', 'vor1965'):
            if k in f:
                e[k[:2]] = f[k]
        if 'ligaspiele' in f or not any(k in f for k in ('bundesliga', 'zweite', 'vor1965')):
            e['s'] = f.get('ligaspiele') or ([sum(spiele), sum(w[4] or 0 for w in hier)] if spiele and sum(spiele) else None)
        national, vereine = [], []
        for w in liste:
            if not w[0] or w[6] == VEREIN:
                continue
            if re.search('nationalmannschaf|olympiamannschaft|national.*team|auswahl', w[0], re.I):
                m = re.fullmatch(r'(?:(\S+?)e?r? )?fu(?:ß|ss)ballnationalmannschaft(?: (der .+))?', re.sub(r' \(.*\)| der männer', '', w[0].lower()))
                jung = re.search(r'U-? ?\d|A2|olympi|B-|junior|jugend|under|amateur|auswahl|futsal|nachwuchs', w[0], re.I)
                land = not jung and m and ELF.get(m[2] or m[1] or '', ELF.get((m[1] or '') + 'er'))
                if land:
                    national.append([land, w[3], w[4], w[1], w[2]])
                elif not jung:
                    print('Land unklar:', w[0])
            elif w[1]:
                vereine.append(w[:6])
        e['v'] = stationen(vereine)
        for v in e['v']:
            v[1:3] = f.get('stationen', {}).get(v[0], v[1:3])
        e['v'] = berichtigt(e['v'], f.get('vereine', {}), e['n'])
        e['gg'] = gegen_uns(e, spiele_je, blaetter)
        if f.get('nationalelf'):
            e['e'] = f['nationalelf']
        elif national:
            e['e'] = national
        letzte = max([w[2] or 2100 for w in liste if w[1]] or [2100])
        turniere = []
        for z in mehr.get(wd, {}).get('P1344', []):
            m = re.fullmatch(r'Fußball-(Welt|Europa)meisterschaft(?: der Männer)? (\d{4})', namen.get(z, ''))
            # Als Trainer dabei zu sein, zählt nicht.
            if m and int(m[2]) <= letzte:
                turniere.append((int(m[2]), ('WM ' if m[1] == 'Welt' else 'EM ') + m[2]))
        if turniere:
            e['t'] = [x[1] for x in sorted(set(turniere))]
        if f.get('titel'):
            e['titel'] = f['titel']
        if s:
            e['wer'] = s['wer']
        elif not e['z']:
            offen.append(name)
            continue
        aus[i] = e
        wd_id[wd] = i
    for wd, i in wd_id.items():
        nah = [[wort, wd_id[z]] for k, wort in (('P3373', 'Bruder'), ('P22', 'Vater'), ('P40', 'Sohn')) for z in mehr.get(wd, {}).get(k, []) if z in wd_id]
        if nah:
            aus[i]['f'] = nah
    # Wen Wikidata nicht kennt: Torschützen aus dem Archiv und alle, die von Hand dazukamen.
    ohne = [(kurz(s['name']), s) for s in tore.values()]
    ohne += [(i, {'name': f['name'], 'saisons': {}, 'wer': ''}) for i, f in fest.items() if f.get('name') and f.get('zeit') and i not in dran and i not in dict(ohne)]
    for i, s in ohne:
        f = fest.get(i, {})
        if f.get('nein'):
            print('Hat getroffen, soll aber nie gespielt haben:', s['name'])
            continue
        j = sorted(map(int, s['saisons'])) if s['saisons'] else []
        i = kurz(f.get('name', s['name']))
        aus[i] = {'n': f.get('name', s['name']), 'wd': f.get('wikidata', ''), 'w': f.get('wiki', ''), 'pg': f.get('genau', ''), 'x': f.get('gestorben', ''), 'e': f.get('nationalelf', []), 'titel': f.get('titel', ''), 'g': f.get('geboren', ''), 'o': f.get('ort', ''), 'h': zahl(f.get('groesse')), 'l': [], 'p': f.get('position', ''), 'z': f.get('zeit') or ([[j[0], j[-1] + 1]] if j else []), 'v': berichtigt([], f.get('vereine', {}), s['name']), 'wer': s['wer']}
        for k in ('bundesliga', 'zweite', 'vor1965'):
            if k in f:
                aus[i][k[:2]] = f[k]
        aus[i]['s'] = f.get('ligaspiele')
        aus[i]['j'] = f.get('saisons') or saisons([], f.get('zeit', []), s)
        aus[i]['l'] = f.get('land', [])
    # Länderspiele: nachgeprüft in nationalelf.json, [Land, Spiele, Tore, von, bis]. „h“: so viele davon als Gladbacher, nur für Deutschland bekannt.
    with open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'nationalelf.json'), encoding='utf-8') as f:
        elf = json.load(f)
    for i, e in aus.items():
        if e.get('e') and i not in elf:
            print('Nationalelf nicht nachgeprüft:', i, e['e'])
        e['e'] = elf.get(i, {}).get('e', [])
        e['eh'] = elf.get(i, {}).get('h')
    # Nachgeprüfte Spielzeiten gehen vor, zum Beispiel bei Wintertransfers. „a“: ganze Spielzeiten, in denen er an einen anderen Verein ausgeliehen war.
    for i, e in aus.items():
        f = fest.get(i, {})
        if f.get('saisons'):
            e['j'] = sorted(set(f['saisons']) | set(f.get('auch', [])))
        if f.get('unklar'):
            e['uk'] = 1  # Die Quellen widersprechen sich bei den Spielzeiten, dann sagt die Seite nicht „nur“.
        if f.get('ausgeliehen'):
            e['a'] = f['ausgeliehen']
        # „lv“: geliehen von [Verein, von, bis, ging danach dorthin zurück]. „kam“: der Verein davor, wenn die Stationen in die Irre führen.
        for kurzname, feld in (('lv', 'geliehen_von'), ('kam', 'kam')):
            if f.get(feld):
                e[kurzname] = f[feld]
        # Ein Name je Verein, den von damals setzt das Theme ein (dct_verein_damals).
        for v in e.get('v') or []:
            v[0] = {'Bayer 05 Uerdingen': 'KFC Uerdingen 05', 'LR Ahlen': 'Rot Weiss Ahlen', 'SV Austria Salzburg': 'FC Red Bull Salzburg'}.get(v[0], v[0])
    aus = {i: {k: v for k, v in e.items() if v not in (None, '', [])} for i, e in sorted(aus.items(), key=lambda x: (x[1]['z'][0][0] if x[1]['z'] else 9999, x[0]))}
    daten = {'stand': datetime.date.today().isoformat(), 'quelle': 'Wikidata (CC0)', 'leute': aus}
    with open(ZIEL, 'w', encoding='utf-8') as f:
        json.dump(daten, f, ensure_ascii=False, separators=(',', ':'))
    print(len(aus), 'Spieler,', os.path.getsize(ZIEL) // 1024, 'KB. Ohne Beleg:', len(offen), ', '.join(sorted(offen)))


if __name__ == '__main__':
    {'holen': holen, 'bauen': bauen}[sys.argv[1]](*sys.argv[2:])
