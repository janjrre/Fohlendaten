#!/usr/bin/env python3
"""Torfolgen, Zuschauer und Aufstellungen für die Seite zu jedem Spiel: Liga 1965 bis 2009, DFB-Pokal und Europapokal bis 2026.
Aufruf: python3 werkzeuge/spielseiten.py quellordner theme/datencheck-theme/daten [bericht.txt]

Schreibt je Spielzeit eine Datei, zum Beispiel daten/spiele/1971.json. Die Ligaspiele ab 2009 stehen in zettel.json.
Quellordner: rsssf/ (Saisonseiten duit66.html bis duit09.html, duit2-00-det.html, duitec-borussiam*.html, ec19*det.html),
wiki/ (Artikel der englischen Wikipedia als Text), wiki_it/ (die Saisonartikel der italienischen, 1965.txt bis 2025.txt) und
gladbach-pokal-europa-seit-2012.csv.

Tore bekommt ein Spiel nur, wenn ihre Zahl auf beiden Seiten zum Ergebnis im Spielarchiv passt. Danach vergleicht das Programm jede
Torfolge mit allen anderen Quellen, die sie auch haben. Was abweicht, steht im Bericht.
"""
import collections, csv, html, json, pathlib, re, sys, unicodedata
from rsssf_berichtigt import berichtigt

Q, DATEN = map(pathlib.Path, sys.argv[1:3])
LIGA, POKAL, ABENDE = (json.load(open(DATEN / f'{n}.json')) for n in ('alle-spiele', 'pokal', 'abende'))
BIS = 2008  # die letzte Ligasaison vor OpenLigaDB
melden = collections.defaultdict(list)


def les(f):
    b = pathlib.Path(f).read_bytes()
    if b.count(0) > len(b) // 4:
        t = b.decode('utf-16')
    else:
        try:
            t = b.decode('utf-8')
        except UnicodeDecodeError:
            t = b.decode('cp1252', 'replace')
    return html.unescape(re.sub(r'<[^>]*>', '', t)).replace('\r', '')


def saison(tag):
    return tag // 10000 - (tag % 10000 < 701)


def schlicht(s):
    """Nur Buchstaben ohne Zeichen darüber, zum Vergleichen."""
    s = s.lower().translate(str.maketrans({'ł': 'l', 'ø': 'o', 'ı': 'i', 'ß': 'ss', 'đ': 'd', 'æ': 'ae'}))
    return re.sub('[^a-z0-9]', '', ''.join(c for c in unicodedata.normalize('NFKD', s) if not unicodedata.combining(c)))


# ---------- Namen ----------
KLEIN = {'van', 'von', 'de', 'di', 'le', 'la', 'el', 'da', 'dos', 'del', 'della', 'ter', 'den', 'der', 'zu'}
# So heißen die Spieler im Spielarchiv oder so sind sie bekannt.
NAME = {
    'le fevre': 'le Fevre', 'ulrik le fevre': 'le Fevre', 'fevre': 'le Fevre', 'del haye': 'Del’Haye', 'del': 'Del’Haye', "del'haye": 'Del’Haye', "karl del'haye": 'Del’Haye', 'j.zimmermann': 'Zimmermann',
    'ove flindt bjerg': 'Flindt', 'ove flindt': 'Flindt', 'thuram-ulien': 'Thuram', 'marcus lilian thuram-ulien': 'Thuram', 'edwin olde riekerink': 'Olde Riekerink', 'javier galdós aliñeta': 'Galdós',
    'marcelo pletsch': 'Pletsch', 'mario cléber soares “marcelinho”': 'Marcelinho', 'lars dahl elstrup': 'Elstrup', 'nando rafael': 'Rafael', 'joris van hout': 'van Hout', 'van hout': 'van Hout', 'van houdt': 'van Houdt',
    'carlo simionato mansueto “chico”': 'Chico', 'marcelo jose bordon': 'Bordon', 'marcelo josé bordon': 'Bordon', 'zé antônio': 'Zé António', 'zé antónio': 'Zé António', 'alex alves': 'Alex Alves', 'kahê': 'Kahê', 'kahe': 'Kahê', 'ilkay gündogan': 'Gündoğan',
    'luis fernando muriel': 'Muriel', 'morten “duncan” rasmussen': 'Rasmussen', 'vladimir ivic': 'Ivić', 'ivic': 'Ivić', 't. maric': 'Marić', 'maric': 'Marić', 'marko pantelic': 'Pantelić', 'marko babic': 'Babić', 'ciric': 'Ćirić',
    'jair da costa': 'Jair', 'arda': 'Arda Turan', 'sasa ciric': 'Ćirić', 'predrag pasic': 'Pašić', 'pasic': 'Pašić', 'hans-hubert vogts': 'Vogts', 'sane': 'Sané', 'elber': 'Élber', 'edin dzeko': 'Džeko',
}


def gross(w):
    return re.sub(r"[^\W\d_]+", lambda m: m[0][:1] + m[0][1:].lower(), w)


def person(roh):
    """(voller Name, Nachname) aus „Josef 'Jupp' Heynckes“, „RAFFAEL Caetano de Araújo“, „H-G.Bruns“ oder „van Lent“."""
    n = re.sub(r'\s+', ' ', roh.replace('\u200b', '')).strip(' ,.;')
    n = re.sub(r"[‘’`´]", "'", n).replace('H-G. ', 'H-G.')
    fest = NAME.get(re.sub(r'[“”"]', '', n).lower()) or NAME.get(n.lower())
    # Künstlername in Anführungszeichen am Anfang oder Ende, Spitzname in der Mitte
    m = re.search(r"(?:^|\s)[“\"'](?=\w)([^“”\"]+?)[”\"'](?=\s|$)", n)
    if m:
        davor, danach = n[:m.start()].strip(), n[m.end():].strip()
        if davor and danach:
            n = f'{m[1]} {danach}'
        else:
            return m[1], fest or NAME.get(m[1].lower(), m[1])
    gr = [w for w in n.split() if len(re.sub(r'\W', '', w)) > 1 and w.upper() == w and w.lower() != w]
    if gr and len(gr) < len(n.split()):
        voll = ' '.join(gross(w) for w in gr)
        eigen = n.split()
        if len(gr) == 1 and eigen.index(gr[0]) > 0 and eigen[0] not in gr:
            voll = f'{eigen[0]} {gross(gr[0])}'  # „Juan Fernando ARANGO Sáenz“
        return voll, fest or NAME.get(' '.join(gross(w) for w in gr).lower(), ' '.join(gross(w) for w in gr))
    # Vornamen als Buchstaben: „G.Müller“, „H-G.Bruns“
    kurz = re.sub(r"^(?:[A-ZÄÖÜ][a-z]{0,2}(?:-[A-ZÄÖÜ])?\.\s*)+", '', n)
    if kurz != n:
        return n, fest or NAME.get(kurz.lower(), kurz)
    t = n.split()
    if len(t) > 1 and t[0].lower() not in KLEIN:
        i = len(t) - 1
        while i > 1 and t[i - 1].lower() in KLEIN:
            i -= 1
        if i == 1 and t[0].lower() not in KLEIN and len(t) > 2 and t[1].lower() in KLEIN:
            i = 1
        nach = ' '.join(t[i:])
    else:
        nach = n
    return n, fest or NAME.get(nach.lower(), nach)


# Die Quellen schreiben manche Namen mal so, mal so. Es gilt die Schreibweise der neueren Spielzettel und des Spielarchivs.
GLEICH = {'Mieciel': 'Mięciel', 'Asanin': 'Ašanin', 'Sopic': 'Sopić', 'Pefok': 'Siebatcheu', 'Bögelund': 'Bøgelund', 'Zé Antonio': 'Zé António', 'Belanov': 'Belanow', 'Van Lent': 'van Lent', 'Suker': 'Šuker', 'Kurányi': 'Kuranyi', 'Sverkos': 'Svěrkoš', 'Altintop': 'Altıntop', 'Kahé': 'Kahê', 'Dárdai': 'Dardai', 'Gómez': 'Gomez',
    'Ribery': 'Ribéry', 'de Camargo': 'De Camargo', 'Tabakovic': 'Tabaković', 'Balakow': 'Balakov', 'Siesensmeyer': 'Siemensmeyer',
    # Schreibfehler bei RSSSF, aufgefallen im Vergleich mit Wikipedia
    'Nielke': 'Mielke', 'Struhl': 'Strehl', 'Bregmann': 'Bregman', 'Wohlfahrt': 'Wohlfarth', 'Tobolik': 'Tobollik', 'Holmquist': 'Holmqvist', 'Hagmayer': 'Hagmayr', 'Gloede': 'Glöde', 'Piblica': 'Piplica',
    'Raegis': 'Régis', 'Voronin': 'Woronin', 'Buric': 'Burić', 'Di Salvo': 'di Salvo', 'Bjelanov': 'Belanow', 'Lymperopoulos': 'Liberopoulos', 'Roentved': 'Røntved', 'Szatmari': 'Szatmári', 'Kiessling': 'Kießling',
    # Gegenspieler so, wie die Wikipedia sie schreibt
    'Ankovic': 'Anković', 'Bajramovic': 'Bajramović', 'Boskovski': 'Boškovski', 'Cebinac': 'Čebinac', 'Covic': 'Čović', 'Cyron': 'Cyroń', 'Dubajic': 'Dubajić', 'Franca': 'França', 'Hotic': 'Hotić',
    'Hudecek': 'Hudeček', 'Jovanovic': 'Jovanović', 'Kaluzny': 'Kałużny', 'Klasnic': 'Klasnić', 'Knoflicek': 'Knoflíček', 'Kovac': 'Kovač', 'Kovacevic': 'Kovačević', 'Kubik': 'Kubík', 'Lavric': 'Lavrič',
    'Lesniak': 'Leśniak', 'Luizao': 'Luizão', 'Mihajlovic': 'Mihajlović', 'Milovanovic': 'Milovanović', 'Mintal': 'Mintál', 'Miriuta': 'Miriuță', 'Nikolic': 'Nikolić', 'Nastase': 'Năstase', 'Palasz': 'Pałasz',
    'Pilipovic': 'Pilipović', 'Polak': 'Polák', 'Raducanu': 'Răducanu', 'Ristic': 'Ristić', 'Rosicky': 'Rosický', 'Salihamidzic': 'Salihamidžić', 'Slomiany': 'Słomiany', 'Stajner': 'Štajner', 'Stepanovic': 'Stepanović',
    'Stevic': 'Stević', 'Suchoparek': 'Suchopárek', 'Susic': 'Sušić', 'Topic': 'Topić', 'Vladoiu': 'Vlădoiu', 'Wibran': 'Wibrån', 'Röntved': 'Røntved', 'Björnmose': 'Bjørnmose', 'Töfting': 'Tøfting',
    'Tüfekci': 'Tüfekçi', 'Bastürk': 'Baştürk', 'Zarate': 'Zárate', 'Linssen': 'Linßen', 'Ciuca': 'Ciucă', 'Micka': 'Mička', 'Martinez': 'Martínez', 'Cesar': 'Júlio César', 'Sergio': 'Paulo Sérgio', 'Dede': 'Dedê'}

# RSSSF nennt Schiedsrichter mit allen Vor- und Vatersnamen. Hier heißen sie, wie man sie kennt.
PFIFF = {'Gert Meuser': 'Gerd Meuser', 'Sergei Gennadyevich Karasev': 'Sergei Karassjow', 'Sergei Gennadyevich Karasyov': 'Sergei Karassjow', 'Pavel Nikolayevich Kazakov': 'Pawel Kasakow', 'Vladislav Yuryevich Bezborodov': 'Wladislaw Besborodow',
    'Yevhen Anatoliyovich Aranovskiy': 'Jewhen Aranowskyj', 'Yuriy Sergeyevich Savchenko': 'Juri Sawtschenko', 'Antonio Miguel Mateu Lahoz': 'Antonio Mateu Lahoz', 'Artur Manuel Ribeiro Soares Dias': 'Artur Soares Dias',
    'Craig Alexander Thomson': 'Craig Thomson', 'Danny Desmond Makkelie': 'Danny Makkelie', 'David F T Syme': 'David Syme', 'Duarte Nuno Pereira Gomes': 'Duarte Gomes', 'Jorge Emanuel Monteiro Coroado': 'Jorge Coroado',
    'Manuel Jorge Neves Moreira Sousa': 'Jorge Sousa', 'Pedro Proença Oliveira Alves Garcia': 'Pedro Proença', 'Rene H J Temmink': 'René Temmink', 'Robert Charles Paul Wurtz': 'Robert Wurtz',
    'Stuart Steven Attwell': 'Stuart Attwell', 'Ulf Helmer Johan Eriksson': 'Ulf Eriksson', 'William John Gow': 'William Gow', 'Pablo Augusto Sánchez Ibáñez': 'Pablo Sánchez Ibáñez', 'Marijan Raus': 'Marijan Rauš',
    'Emilio Carlos Guruceta Muro': 'Emilio Guruceta Muro', 'Josef Krnávek': 'Josef Krňávek', 'Jozef Krňávek': 'Josef Krňávek', 'Ángel Franco Martinez': 'Ángel Franco Martínez',
    'Prof. Dr. Wolf-Rüdiger Umbach': 'Wolf-Rüdiger Umbach', 'Laszlo Vagner': 'László Vágner', 'Milivoje Gugulovic': 'Milivoje Gugulović',
    # Namen wie beim DFB und in der deutschen Wikipedia, aus kyrillischer Schrift in deutscher Umschrift. Varga und Meese stehen bei RSSSF ohne Vornamen.
    'Josef Hontheim': 'Franz-Josef Hontheim', 'Lutz-Michael Fröhlich': 'Lutz Michael Fröhlich', 'Varga': 'Sándor Varga', 'Meese': 'Fernand Meese', 'Eduard Shklovski': 'Eduard Schklowski', 'Karlo Kruashvili': 'Karlo Kruaschwili', 'Petar Hristov': 'Petar Christow'}
# Beim annullierten 7:1 gegen Inter nennt RSSSF keinen Schiedsrichter. Der Name steht bei Wikipedia im Artikel „Büchsenwurfspiel“.
PFIFF_DAZU = {'19711020': 'Jef Dorpmans'}

# Zum letzten Spiel am Bökelberg gibt es einen Beitrag mit den Minuten vom DFB. Beide Seiten sollen dasselbe sagen.
MINUTE = {(20040522, 22): 21, (20040522, 35): 34}
# Hier hat eine Quelle die Null vergessen: Zur Pause stand es laut football-data.co.uk 0:0.
NULL_FEHLT = {(20030322, 6): 60}
# Wie in spiele_ausgabe.py: Beim 12:0 schreibt RSSSF das 5:0 Nielsen zu, der DFB Heynckes.
SCHUETZE = {(19780429, 32): 'Heynckes'}


def schoen(s):
    return GLEICH.get(s, s).replace("'", '’')


# ---------- RSSSF: Ligaspiele ----------
def norm(s):
    s = s.lower().replace('’', "'").replace('´', "'")
    for a, b in (('ö', 'o'), ('ü', 'u'), ('ä', 'a'), ('ß', 'ss'), ('oe', 'o'), ('ue', 'u')):
        s = s.replace(a, b)
    return re.sub('[^a-z0-9]', '', s)


VEREIN = {}
for kurz, *wie in (
    ('1860 München', 'TSV 1860', '1860', '1860 München', 'TSV 1860 München'), ('Aachen', 'Aachen', 'Alemannia', 'Alemannia Aachen'), ('Ahlen', 'Ahlen', 'LR Ahlen'), ('Bayern', 'Bayern', 'Bayern München', 'München', 'FC Bayern'),
    ('Bielefeld', 'Arminia', 'Bielefeld', 'Arminia B'), ('Blau-Weiß 90 Berlin', 'BW Berlin', 'BW 90 Berlin', 'Blau-Weiß 90'), ('Bochum', 'Bochum'), ('Braunschweig', "B'schweig", 'Braunschweig'), ('Bremen', 'Werder', 'Bremen'),
    ('Chemnitz', 'Chemnitzer', 'Chemnitz'), ('Cottbus', 'Cottbus', 'Energie', 'Energie Cottbus'), ('Darmstadt', 'Darmstadt'), ('Dortmund', 'Dortmund', 'Borussia D'), ('Dresden', 'Dresden', 'Dynamo', 'Dynamo D'),
    ('Duisburg', 'Duisburg', 'MSV'), ('Meiderich', 'Meiderich', 'Meidericher'), ('Düsseldorf', 'Düsseldorf', 'Fortuna D'), ('Essen', 'RW Essen', 'Essen', 'Rot-Weiß'), ('Fortuna Köln', 'Fortuna', 'For. Köln', 'Fort. Köln', 'Fortuna K', 'F. Köln'),
    ('Frankfurt', 'Frankfurt', 'Eintracht F', 'Eintracht'), ('Freiburg', 'Freiburg'), ('Fürth', 'Gr. Fürth', 'Fürth', 'Greuther Fürth'), ('HSV', 'Hamburger', 'Hamburg', 'HSV'), ('Hannover', 'Hannover'), ('Hertha', 'Hertha', 'Berlin'),
    ('Homburg', 'Homburg'), ('Jena', 'Jena', 'CZ Jena'), ('Kaiserslautern', "K'lautern", 'Kaiserslautern'), ('Karlsruhe', 'Karlsruher', 'Karlsruhe', 'Kalsruher'), ('Köln', '1. FC Köln', 'Köln'), ('VfB Leipzig', 'Leipzig', 'VfB Leipzig'),
    ('Leverkusen', 'Leverkusen'), ('Mainz', 'Mainz'), ('Mannheim', 'Mannheim', 'Waldhof'), ('Neunkirchen', 'Neunkirchen', "N'kirchen"), ('Nürnberg', 'Nürnberg'), ('Oberhausen', 'Oberhausen', 'RW Oberhausen'), ('Offenbach', 'Offenbach', 'Kickers O'),
    ('Osnabrück', 'Osnabrück'), ('Reutlingen', 'Reutlingen'), ('Rostock', 'Rostock', 'Hansa'), ('Saarbrücken', "S'brücken", 'Saarbrücken'), ('Schalke', 'Schalke', 'Schalke 04'), ('St. Pauli', 'St. Pauli', 'St Pauli'), ('Stuttgart', 'Stuttgart', 'VfB Stuttgart'),
    ('Stuttgarter Kickers', 'St. Kickers', 'Stuttgarter K', "St'er Kickers"), ('Tasmania Berlin', 'Tasmania'), ('Tennis Borussia Berlin', 'TB Berlin', 'TeBe', 'Tennis Borussia'), ('Uerdingen', 'Uerdingen'), ('Ulm', 'Ulm', 'SSV Ulm'),
    ('Wattenscheid', "W'scheid", 'Wattenscheid'), ('Wolfsburg', 'Wolfsburg'), ('Wuppertal', 'Wuppertal', "W'tal", 'Wuppertaler'), ('Unterhaching', 'Unterhaching'), ('Hoffenheim', 'Hoffenheim'), ('Augsburg', 'Augsburg'), ('Koblenz', 'Koblenz'),
    ('Aue', 'Aue', 'Erzgebirge'), ('Paderborn', 'Paderborn'), ('Wehen Wiesbaden', 'Wehen'),
):
    for w in wie:
        VEREIN[norm(w)] = kurz
WIR = re.compile(r"(M['’´\x92]gladbach|Borussia MG|Bourssia MG|Mönchengladbach|Borussia M(?![a-zö])|Gladbach)")
ZEILE = re.compile(r'^\s{0,3}(\S.*?)\s*(\d{1,2})\s*-\s*(\d{1,2})\s+(\S.*)$')
RUNDE = re.compile(r'^\s*(?:Round|Runde|Matchday)\s+(\d+)')


def ligaspiele(jahr, soll):
    """{(heim?, Gegner): [(Tore heim, Tore Gast, Klammer, Spieltag)]}"""
    z = les(Q / 'rsssf' / ({1999: 'duit2-00-det'}.get(jahr, 'duit%02d' % ((jahr + 1) % 100)) + '.html')).split('\n')
    aus, runde = collections.defaultdict(list), 0
    kennt = {s['gegner'] for s in soll}
    for i, l in enumerate(z):
        r = RUNDE.match(l)
        runde = int(r[1]) if r else runde
        m = ZEILE.match(l)
        # Tabellenzeilen haben eine ganze Reihe Zahlen.
        if not m or not WIR.search(l) or re.search(r'\d+ +\d+ +\d+ +\d+ +\d+ *- *\d+ +\d+', l):
            continue
        h, g = m[1].strip(), re.split(r'\s{2,}|\(|\[|\t', m[4])[0].strip()
        if bool(WIR.fullmatch(h)) == bool(WIR.fullmatch(g)):
            continue
        da = bool(WIR.fullmatch(h))
        k = VEREIN.get(norm(g if da else h))
        if k == 'Duisburg' and 'Duisburg' not in kennt or k == 'Duisburg' and any(s['gegner'] == 'Meiderich' and s['heim'] == da for s in soll):
            k = 'Meiderich'
        k = 'Düsseldorf' if k == 'Fortuna Köln' and k not in kennt else k
        if not k:
            continue
        rest = m[4][len(g):]
        for n in z[i + 1:i + 12]:
            if ZEILE.match(n) and not re.match(r'^\s+\d+:\d', n) or RUNDE.match(n) or re.match(r'^\[(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)', n) or not n.strip():
                break
            rest += ' ' + n.strip()
        aus[(da, k)].append((int(m[2]), int(m[3]), re.sub(r'\s+', ' ', rest).strip(), runde))
    return aus


EIN_TOR = re.compile(r"(?:(?P<n>[^\d]+?)\s*)?(?P<m>\d{1,3})(?:\s*(?P<p>\+)\s*(?P<z>\d*))?\s*(?P<a>pen|p|og|o)?\.?")


def liste(t, heim):
    """„Heynckes 40, 74, Rupp 51 p“ als [Minute, nach der 45./90. angehängt, heim, Art, Name]."""
    aus, name = [], None
    t = re.sub(r'(\d(?:\s*(?:pen|p|og|o))?)\s+(?=[A-ZÄÖÜ][^\d,]+\s\d)', r'\1, ', t.strip().rstrip('.'))
    for w in filter(None, (w.strip() for w in t.split(','))):
        m = EIN_TOR.fullmatch(w)
        name = (m and (m['n'] or '').strip()) or name
        if not m or not name:
            return None
        aus.append((int(m['m']) + int(m['z'] or 0), int(m['m']) <= 45, heim, {'pen': 'p', 'og': 'o'}.get(m['a'] or '', m['a'] or ''), name))
    return aus


def klammer(t, h, g, tag):
    """Die Tore aus einer Klammer in einer der drei Schreibweisen von RSSSF, None, wenn die Zahl nicht zum Ergebnis passt."""
    t = berichtigt(tag, t)
    for art in ('rund', 'eckig', 'stand'):
        aus = None
        if art == 'stand':
            aus, x, y = [], 0, 0
            for m in re.finditer(r'(\d):(\d)(?:-(\d):(\d))?\s+([^\d]+?)\s+((?:\d{1,3}(?:\+\d*)?\s*(?:pen|p|og|o)?(?:,\s*(?!\d:))?)+)', t):
                a, b = (int(m[3]), int(m[4])) if m[3] else (int(m[1]), int(m[2]))
                neu = liste(m[5] + ' ' + m[6].strip(' ,'), a > x)
                if neu is None or len(neu) != a + b - x - y or a > x and b > y:
                    return None
                aus, x, y = aus + neu, a, b
        else:
            m = re.search(r'\((.*?)(?:\)|,?\s*$)', re.sub(r'\[[^\]]*\]', '', re.sub(r'\(\s*sent off.*$', '', t))) if art == 'rund' else re.search(r'\[([^\]]*)\]', t)
            if m:
                teile = (re.split(r'\s+-\s*|(?<=[\dpo])\s*-\s*(?=[A-ZÄÖÜa-z])', m[1]) if art == 'rund' else m[1].split(';')) if h and g else ([m[1], ''] if h else ['', m[1]])
                seiten = [liste(x, i == 0) for i, x in enumerate(teile)] if len(teile) == 2 else [None]
                aus = None if None in seiten else sum(seiten, [])
        if aus is not None and (sum(x[2] for x in aus), sum(not x[2] for x in aus)) == (h, g):
            return sorted(aus, key=lambda x: (not x[1], x[0]))
    return None


def beiwerk(t):
    """Verschossene Elfmeter und Platzverweise: [Minute, Gladbach?, Name]."""
    # Drei Schützen stehen bei RSSSF unter dem falschen Verein: Mill spielte 1982 für Gladbach, Bücker 1975 für Duisburg, Reinders 1985 für Bremen.
    for alt, neu in (('Mill (Dortmund)', "Mill (M'gladbach)"), ("Bücker (M'gladbach)", 'Bücker (Duisburg)'), ("Reinders (M'gladbach)", 'Reinders (Werder)')):
        t = re.sub(re.escape(alt) + r'(?=\s*m/pen)', neu, t)
    aus = {}
    e = [[int(m[1]), int('gladbach' in m[3]), schoen(person(m[2])[1])] for m in re.finditer(r"(\d{1,3})\s+([^\[\]()\d]+?)\s*\(([^()]+?)\)?\s*m/pen", t)]
    m = re.search(r'sent off:?\s*(.*)', t)
    r = [[int(q[3]), int('gladbach' in q[2]), schoen(person(q[1].strip(' ,&'))[1])] for q in re.finditer(r"([^,;()\[\]]+?)\s*\(([^(),\d]+?)[\s,.-]+(\d{1,3})\+?\)", m[1])] if m else []
    if e:
        aus['e'] = sorted(e)
    if r:
        aus['r'] = sorted(r)
    return aus


# ---------- RSSSF: Gladbachs Seiten zum Europapokal ----------
def leute(s):
    return ' '.join(gross(w) if w.upper() == w and len(w) > 2 else w for w in re.sub(r"\s*'[^']+'\s*", ' ', re.sub(r'\s*\([A-Z]{3}\)', '', s)).split())


def aufstellung(t):
    """„Kneib – Ringels, Hannes, Fleer (63. Klinkhammer) – …“ und der Trainer. None, wenn es keine elf Namen sind."""
    t = re.sub(r'\s+', ' ', t).strip().rstrip('.')
    t = re.sub(r'\s*\((?:2nd |Second )?(?:Red|Yellow)[^)]*\)', '', t)
    m = re.search(r'\s*-?\s*Coach(?:es)?:\s*(.*)$', t) or re.search(r"\s+-\s+(Hans 'Hennes' Weisweiler)$", t)
    trainer = person(re.sub(r"\s*\(.*", '', m[1]))[0] if m else ''
    t = t[:m.start()] if m else t
    reihen, zahl, tief, akt = [[]], 0, 0, ''
    for c in t + ',':
        tief += (c == '(') - (c == ')')
        if c == ',' and not tief:
            reihen[-1].append(akt.strip()); akt = ''
        elif akt.endswith(' - ') and not tief:
            reihen[-1].append(akt[:-3].strip()); reihen.append([]); akt = c
        else:
            akt += c
    zeilen = []
    for r in reihen:
        z = []
        for w in filter(None, r):
            m = re.match(r'^([^(]+?)\s*(?:\((.*)\))?$', w)
            if not m or re.search(r'\d', m[1]):
                return None
            dazu, zahl = '', zahl + 1
            for x in re.split(r'\s+-\s+(?=\d)|\)\s*\(', m[2] or ''):
                q = re.match(r'^(\d{1,3})\.?\s+(.+)$', x.strip())
                rot = re.match(r'^(?:2nd |Second )?(Red|Yellow).*?(\d{1,3})', x.strip())
                if rot:
                    continue
                if q:
                    dazu += f' ({q[1]}. {person(re.sub(r" *[(].*", "", q[2]))[1]})'
                elif x.strip():
                    return None
            z.append(person(m[1])[1] + dazu)
        zeilen.append(', '.join(z))
    return [' – '.join(zeilen), trainer] if zahl == 11 else None


def europa_eigen():
    aus = {}
    for f in sorted((Q / 'rsssf').glob('duitec-borussiam*.html')):
        t = les(f)
        for m in re.finditer(r'^\s*(\d{1,2})\.(\d{1,2})\.(\d{4}),?\s+(.+?)\.?\s*$', t, re.M):
            rest = t[m.end():]
            n = re.search(r'^\s*\d{1,2}\.\d{1,2}\.\d{4},', rest, re.M)
            b = rest[:n.start()] if n else rest
            k = re.search(r'^\s*(.+?)\s+-\s+(.+?)\s+(\d+):(\d+)\s*(?:\(([^)]*)\))?([^\n]*)$', b, re.M)
            h, g, heim = int(k[3]), int(k[4]), 'gladbach' in k[1]
            tore, stand = [], [0, 0]
            # Der nächste Punkt am Zeilenende beendet die Liste. In den Minuten stehen auch Punkte.
            x = re.search(r'Goals?:\s*((?:\d+:\d+.*?\)[,.]?\s*(?:and\s+)?)+)', b, re.S)
            for q in re.finditer(r'(\d+):(\d+)\s+(.+?)\s*\((\d{1,3})\.(?:,\s*([^)]*))?\)', re.sub(r'\s+', ' ', x[1]) if x else ''):
                neu = [int(q[1]), int(q[2])]
                if sum(neu) != sum(stand) + 1:
                    # „4:1“ statt „4:0“: Die Seite geht aus dem nächsten Stand hervor.
                    melden['RSSSF, Zwischenstand verrutscht'].append((m[0].strip()[:40], q[0]))
                    neu = None
                seite = None if neu is None else neu[0] > stand[0]
                art = 'o' if 'Own' in (q[5] or '') else 'p' if 'Pen' in (q[5] or '') else ''
                tore.append([int(q[4]), int(q[4]) <= 45, seite, art, q[3]])
                stand = neu or [stand[0] + 1, stand[1]]
            tag = int(m[3]) * 10000 + int(m[2]) * 100 + int(m[1])
            q = lambda w: (re.search(w + r':\s*(.*?)(?=\.\s|\.$|\n|$)', b) or [None, ''])[1].strip()
            z = q('Attendance').replace('.', '')
            auf = re.search(r'Mönchengladbach:\s*(.*?)\n(?=\s*(?:Goal|Referee|Attendance|\n))', b, re.S)
            offen = [i for i, y in enumerate(tore) if y[2] is None]
            for i in offen:
                fehlt = h - sum(y[2] is True for y in tore)
                tore[i][2] = fehlt > 0
            d = dict(quelle='RSSSF', heim=heim, e=(h, g), t=[tuple(y) for y in tore], halb=k[5] or '', nv='extra' in k[6])
            if z.isdigit() and int(z) > 999:
                d['z'] = int(z)
            if q('Referee'):
                d['s'] = PFIFF.get(leute(q('Referee')), leute(q('Referee')))
            a = aufstellung(auf[1]) if auf else None
            if a:
                d['a'] = a
            elif auf:
                melden['Aufstellung nicht gelesen'].append((tag, re.sub(r'\s+', ' ', auf[1])[:200]))
            aus[tag] = d
    return aus


def landesmeister():
    aus = {}
    for f in sorted((Q / 'rsssf').glob('ec19*det.html')):
        t = les(f)
        for m in re.finditer(r'^(\d\d)-(\d\d)-(\d\d)\s+(.+?)\s+(\d+)\s?-\s?(\d+)\s*(?:aet)?\s+(\S.*?)$', t, re.M):
            if 'nchengladbach' not in m[4] + m[7]:
                continue
            k = re.match(r'\s*\[(.*?)\]', t[m.end():], re.S)
            h, g = int(m[5]), int(m[6])
            tore = klammer('[' + re.sub(r'\s+', ' ', k[1]) + ']', h, g, 0) if k and h + g else ([] if not h + g else None)
            if tore is not None:
                aus[(1900 + int(m[3])) * 10000 + int(m[2]) * 100 + int(m[1])] = dict(quelle='RSSSF', heim='nchengladbach' in m[4], e=(h, g), t=tore)
    return aus


# ---------- Wikipedia: Spielkästen und Ergebnislisten ----------
MONAT = {m: i for i, m in enumerate('January February March April May June July August September October November December'.split(), 1)}


def klar(s):
    s = re.sub(r'<!--.*?-->|<ref[^>/]*/>|<ref.*?</ref>', '', s, flags=re.S)
    s = re.sub(r'\[\[(?:[^\]|]*\|)?([^\]]*)\]\]', r'\1', s)
    return s.replace("'''", '').replace("''", '').replace('&nbsp;', ' ')


def felder(b):
    teile, akt, tief, i = [], '', 0, 0
    while i < len(b):
        if b[i:i + 2] in ('{{', '[[', '}}', ']]'):
            tief += 1 if b[i] in '{[' else -1
            akt += b[i:i + 2]; i += 2
            continue
        if b[i] == '|' and not tief:
            teile.append(akt); akt = ''
        else:
            akt += b[i]
        i += 1
    return {k.strip().lower(): v.strip() for k, _, v in (x.partition('=') for x in teile[1:] + [akt])}


def wikitag(s):
    m = re.search(r'[Dd]ate[^|}]*\|(?:df=\w+\|)?(\d{4})\|(\d{1,2})\|(\d{1,2})', s)
    if m:
        return int(m[1]) * 10000 + int(m[2]) * 100 + int(m[3])
    s = klar(s)
    m = re.search(r'(\d{1,2})\s+([A-Z][a-z]+),?\s+(\d{4})', s)
    if m and m[2] in MONAT:
        return int(m[3]) * 10000 + MONAT[m[2]] * 100 + int(m[1])
    m = re.search(r'([A-Z][a-z]+)\s+(\d{1,2}),?\s+(\d{4})', s)
    return int(m[3]) * 10000 + MONAT[m[1]] * 100 + int(m[2]) if m and m[1] in MONAT else 0


def wikitore(s, heim):
    aus = []
    for z in re.split(r'\n|<[bh]r ?/?>', re.sub(r'<!--.*?-->|<ref[^>/]*/>|<ref.*?</ref>', '', s, flags=re.S)):
        # „{{goal|87}} [[Bradley]] (P)“: Hier steht der Elfmeter hinter dem Namen.
        dahinter = re.search(r'\((P|OG)\)\s*$', z)
        z = z[:dahinter.start()] if dahinter else z
        g = re.search(r'\{\{\s*[Gg]oal\s*\|(.*?)\}\}', z)
        name = klar(re.sub(r'\{\{.*?\}\}|\d.*$', '', re.sub(r'\[\[(?:[^\]|]*\|)?([^\]]*)\]\]', r'\1', z))).strip(' *,(){}') if z.strip() else ''
        if g:
            t = [x.strip() for x in g[1].split('|')]
            for i, x in enumerate(t):
                q = re.fullmatch(r"(\d{1,3})(?:\s*\+\s*(\d*))?['’]?", x)
                if q:
                    a = t[i + 1] if i + 1 < len(t) and not t[i + 1][:1].isdigit() else ''
                    aus.append((int(q[1]) + int(q[2] or 0), int(q[1]) <= 45, heim, {'P': 'p', 'OG': 'o'}[dahinter[1]] if dahinter else 'o' if re.search(r'o\.?g|own', a) else 'p' if 'pen' in a else '', name))
        else:
            for q in re.finditer(r"(\d{1,3})(?:\+(\d+))?['’](?:\s*\(?(pen|o\.g|og|own)[^)]*\)?)?", z):
                aus.append((int(q[1]) + int(q[2] or 0), int(q[1]) <= 45, heim, {'pen': 'p', None: ''}.get(q[3], 'o'), name))
    return aus


def wikipedia():
    """Alle Spielkästen und Torlisten mit Gladbach, jeder Eintrag eine eigene Quelle: [(Tag oder 0, Paarung, …)]."""
    aus = []
    for f in sorted((Q / 'wiki').glob('*.txt')):
        t = f.read_text()
        for m in re.finditer(r'\{\{\s*[Ff]ootball ?box[^|]*\|', t):
            tief, k = 0, m.start()
            while k < len(t):
                if t[k:k + 2] in ('{{', '}}'):
                    tief += 1 if t[k] == '{' else -1
                    k += 2
                    if not tief:
                        break
                else:
                    k += 1
            d = felder(t[m.start() + 2:k - 2])
            h, g = klar(re.sub(r'\{\{.*?\}\}', '', d.get('team1', ''))).strip(), klar(re.sub(r'\{\{.*?\}\}', '', d.get('team2', ''))).strip()
            if 'gladbach' not in h + g or re.search(r'gladbach\s*(II|\(A)', h + g):
                continue
            e = re.search(r'(\d+)\s*[–\-:]\s*(\d+)', klar(re.sub(r'\{\{[^{}]*\|([^{}|]*)\}\}', r'\1', d.get('score', ''))))
            if not e:
                continue
            z = re.sub(r'\D', '', klar(re.sub(r'\(.*', '', d.get('attendance', ''))))
            aus.append(dict(quelle='Wikipedia', f=f.stem, tag=wikitag(d.get('date', '')), heim='gladbach' in h, gegner=g if 'gladbach' in h else h, e=(int(e[1]), int(e[2])), t=wikitore(d.get('goals1', ''), True) + wikitore(d.get('goals2', ''), False), z=int(z) if z and 999 < int(z) < 120000 else 0))
        # Saisonartikel mit Listen: „* '''[[A]]-[[B]] 2–2'''“, darunter „* 0–1 [[Name]] (25)“
        jahr = re.search(r'(\d{4})–', f.stem)
        zeilen = t.split('\n')
        for i, l in enumerate(zeilen):
            m = re.match(r"^\*\s*'''\[\[(.*?)\]\]\s*[-–]\s*\[\[(.*?)\]\]\s*(\d+)[–-](\d+)", l)
            if not m or 'gladbach' not in l:
                continue
            h, g, tore, stand = m[1].split('|')[-1], m[2].split('|')[-1], [], [0, 0]
            for n in zeilen[i + 1:i + 14]:
                q = re.match(r"^\*\s*(\d+)[–-](\d+)\s*(.*?)\s*(?:\((\d{1,3})\s*(\w*)\)|\{\{goal\|(\d+)(.*?)\}\}\s*)\s*$", n)
                if not q:
                    break
                neu = [int(q[1]), int(q[2])]
                mi, a = int(q[4] or q[6]), (q[5] or q[7] or '')
                tore.append((mi, mi <= 45, neu[0] > stand[0], 'o' if 'g' in a else 'p' if 'pen' in a else '', klar(q[3]).strip()))
                stand = neu
            aus.append(dict(quelle='Wikipedia', f=f.stem, tag=0, jahr=int(jahr[1]), heim='gladbach' in h, gegner=g if 'gladbach' in h else h, e=(int(m[3]), int(m[4])), t=tore, z=0))
    return aus


MONAT_IT = {m: i for i, m in enumerate('gennaio febbraio marzo aprile maggio giugno luglio agosto settembre ottobre novembre dicembre'.split(), 1)}


def name_it(z):
    """„[[Peter Van Houdt|Houdt]]“ ist Van Houdt, „[[Carlos Eduardo de Souza|Kahê]]“ bleibt Kahê."""
    m = re.search(r'\[\[([^\]|]*)(?:\|([^\]]*))?\]\]', z)
    if not m:
        return re.sub(r"\{\{.*?\}\}|<[^>]*>|'{2,}", '', z).strip(' ,')
    ziel, zeigt = re.sub(r'\s*\(.*?\)', '', m[1]).strip(), (m[2] or m[1]).strip()
    return ziel if schlicht(ziel).endswith(schlicht(zeigt)) else zeigt


def italienisch():
    """Die italienische Wikipedia hat zu jeder Saison seit 1965/66 einen Artikel mit einem Kasten je Spiel: {Saison: [Spiel, …]}."""
    aus = {}
    for f in sorted((Q / 'wiki_it').glob('*.txt')):
        t = re.sub(r'<!--.*?-->|<ref[^>/]*/>|<ref.*?</ref>', '', f.read_text(), flags=re.S)
        liste_ = aus[int(f.stem)] = []
        for m in re.finditer(r'\{\{\s*Incontro di club', t):
            tief, k = 0, m.start()
            while k < len(t):
                if t[k:k + 2] in ('{{', '}}'):
                    tief += 1 if t[k] == '{' else -1
                    k += 2
                    if not tief:
                        break
                else:
                    k += 1
            d = {a.strip(): b.strip() for a, _, b in (x.partition('=') for x in re.split(r'\n\s*\|', t[m.start():k - 2]))}
            h, g = d.get('Squadra 1', ''), d.get('Squadra 2', '')
            e = [re.match(r'\d+', d.get(f'Punteggio {i}', '')) for i in (1, 2)]
            tag = re.match(r'(\d+)\S*\s+([a-z]+)', d.get('Giornomese', '').lower())
            if ('gladbach' in h.lower()) == ('gladbach' in g.lower()) or None in e:
                continue
            tore = []
            for seite in (1, 2):
                for z in re.split(r'<br\s*/?>|\n', d.get(f'Marcatori {seite}', '')):
                    for q in re.finditer(r'\{\{\s*[Gg]oal\s*\|(.*?)\}\}', z):
                        w = [x.strip() for x in q[1].split('|')]
                        for i, x in enumerate(w):
                            y = re.fullmatch(r"(\d{1,3})(?:\s*\+\s*(\d*))?['’]?", x)
                            if y:
                                a = w[i + 1].lower() if i + 1 < len(w) else ''
                                tore.append((int(y[1]) + int(y[2] or 0), int(y[1]) <= 45, seite == 1, 'o' if a.startswith('aut') else 'p' if a.startswith('rig') else '', name_it(z)))
            z = re.sub(r'\D', '', d.get('Spettatori', ''))
            jahr = int(re.sub(r'\D', '', d.get('Anno', '')) or 0)
            liste_.append(dict(quelle='Wikipedia (it)', f='it', tag=jahr * 10000 + MONAT_IT.get(tag[2], 0) * 100 + int(tag[1]) if tag else 0, turno=d.get('Turno', ''),
                heim='gladbach' in h.lower(), gegner=g if 'gladbach' in h.lower() else h, e=(int(e[0][0]), int(e[1][0])), t=tore, z=int(z) if z and 99 < int(z) < 120000 else 0, pfiff=name_it(d.get('Arbitro', ''))))
    return aus


# Bei diesen Spielen steht im italienischen Kasten ein falscher Tag oder Monat.
IT_TAG = {19740215: 19740209, 19741029: 19750129, 19771001: 19770901, 19931026: 19930926}

# Aus Tabellen der Wikipedia-Artikel „2002–03 1. FC Nürnberg season“ und „2002–03 FC Bayern Munich season“
# Eigentore, die in der Quelle wie ein normales Tor stehen: Spieltag und Minute.
# 12. Februar 1972: Bernd Nickel für Gladbach, siehe eintracht-archiv.de/1971/1972-02-12st.html.
EIGENTORE = {(1971, '19720212'): 75}
# Zum annullierten 5:3 gegen Karlsruhe nennt Wikipedia keine Tore, aber den Schiedsrichter. Den Verlauf hat dct_zettel_tisch().
VON_HAND = {
    19930911: dict(quelle='Wikipedia', f='en_1993–94 DFB-Pokal', heim=True, e=(5, 3), t=None, s='Manfred Harder'),
    20021102: dict(quelle='Wikipedia', f='en_2002–03 1. FC Nürnberg season', heim=False, e=(2, 1), t=[(8, True, True, '', 'Nikl'), (22, True, True, 'p', 'Ćirić'), (75, False, False, '', 'Strasser')]),
    20030412: dict(quelle='Wikipedia', f='en_2002–03 1. FC Nürnberg season', heim=True, e=(2, 0), t=[(12, True, True, '', 'Ulich'), (56, False, True, '', 'Forssell')]),
    20030126: dict(quelle='Wikipedia', f='en_2002–03 FC Bayern Munich season', heim=False, e=(3, 0), t=[(25, True, True, '', 'Hargreaves'), (85, False, True, '', 'Zickler'), (89, False, True, '', 'Élber')]),
}


def tabelle_csv():
    aus = {}
    for r in csv.DictReader(open(Q / 'gladbach-pokal-europa-seit-2012.csv', encoding='utf-8-sig'), delimiter=';'):
        tag = int(r['Datum'].replace('-', ''))
        heim = 'gladbach' in r['Heim']
        h, g = map(int, r['Endstand mit Verlaengerung und Elfmeterschiessen'].split(':')[:2])
        tore = []
        for x in filter(None, (x.strip() for x in list(r.values())[8].split(';'))):
            m = re.match(r'(\d+)\.\s*(.+?)\s*\((Gladbach|Gegner)(?:,\s*(.*?))?\)$', x)
            if not m:
                h = g = -1  # Elfmeterschießen: Das Ergebnis ist um die Elfmeter zu hoch.
                continue
            tore.append((int(m[1]), int(m[1]) <= 45, (m[3] == 'Gladbach') == heim, {'Eigentor': 'o', 'Elfmeter': 'p'}.get(m[4] or '', ''), m[2]))
        h, g = (sum(x[2] for x in tore), sum(not x[2] for x in tore)) if h < 0 else (h, g)
        aus[tag] = dict(quelle='transfermarkt-datasets', heim=heim, e=(h, g), t=tore, z=int(re.sub(r'\D', '', r['Zuschauer']) or 0))
    return aus


def abende():
    # Folgt noch eine Verlängerung, bleibt 90+5 die 90. Minute. Sonst stünde das Tor in der Verlängerung.
    minute = lambda m, dauer: 90 if m.startswith('90+') and dauer > 90 else sum(map(int, m.split('+')))
    aus = {}
    for a in ABENDE['abende']:
        for p in a['partien']:
            for s in p['spiele']:
                tore = [(minute(str(x[0]), s.get('dauer') or 90), int(str(x[0]).split('+')[0]) <= 45, bool(x[1]), {'Eigentor': 'o', 'Elfmeter': 'p'}.get(x[3] if len(x) > 3 else '', ''), x[2]) for x in s['tore']]
                aus[int(s['datum'].replace('-', ''))] = dict(quelle='Große Abende', heim=True, wir=True, e=tuple(s['stand']), t=tore, z=s['leute'] or 0)
    return aus


# ---------- Zusammenführen ----------
ANDERS = {'HSV': 'hamburg', '1860 München': '1860', 'Bayern Amateure': 'bayern', 'Mainz Amateure': 'mainz', 'AC Mailand': 'milan', 'Inter Mailand': 'inter', 'Meiderich': 'duisburg', 'Roter Stern Belgrad': 'redstar', 'Breslau': 'wroc', 'AS Rom': 'roma', 'Vestmannaeyjar': 'bv', 'Glasgow Rangers': 'rangers', 'Glentoran Belfast': 'glentoran', 'Twente Enschede': 'twente'}


def gegner_passt(kurz, lang):
    return ANDERS.get(kurz, schlicht(kurz)) in schlicht(lang)


def tage(a, b):
    import datetime
    d = lambda t: datetime.date(t // 10000, t // 100 % 100, t % 100)
    return abs((d(a) - d(b)).days)


def spiele():
    aus = []
    for s in LIGA['spiele']:
        tag = abs(s[0])
        if saison(tag) <= BIS:
            aus.append(dict(tag=tag, jahr=saison(tag), liga=True, heim=bool(s[1]), gegner=LIGA['gegner'][s[2]], wir=s[3], die=s[4], alt=s[5] if len(s) > 5 else '', ort=int(s[1])))
    for s in POKAL['spiele']:
        s = s + [0] * (12 - len(s))
        if s[0] < 2026:
            aus.append(dict(tag=int(s[3]) if len(s[3]) == 8 else 0, jahr=s[0], liga=False, wett=s[1], runde=s[2], roh=s[3], heim=s[4] == 1, gegner=s[5], wir=s[6], die=s[7], alt='', ort=s[4]))
    # Die Relegation zählt weder zur Liga noch zum Pokal und steht deshalb in keiner der beiden Dateien.
    for tag, heim, wir, die in ((20110519, 1, 1, 0), (20110525, 0, 1, 1)):
        aus.append(dict(tag=tag, jahr=2010, liga=False, wett=-1, runde='Relegation', roh=str(tag), heim=bool(heim), gegner='Bochum', wir=wir, die=die, alt='', ort=heim))
    return aus


def spieltage(aus, je_jahr):
    """RSSSF führt Nachholspiele unter dem Spieltag, an dem sie stattfanden. Hin- und Rückspiel liegen aber immer eine
    halbe Saison auseinander, und jede Zahl kommt genau einmal vor. Bleibt genau eine Lösung, gilt sie, sonst keine."""
    for j in range(1965, BIS + 1):
        n = 38 if j == 1991 else 34
        paare = collections.defaultdict(list)
        for tag, d in aus[j].items():
            if 'n' in d:
                paare[d['g']].append(d)
        fest, offen = set(), []
        for g, p in paare.items():
            if len(p) != 2:
                melden['Spieltage unklar'].append((j, g)); offen = None; break
            if abs(p[0]['n'] - p[1]['n']) == n // 2:
                fest |= {p[0]['n'], p[1]['n']}
            else:
                x, y = p[0]['n'], p[1]['n']
                offen.append((p, [(a, b) for a, b in {(x, x + n // 2), (x, x - n // 2), (y + n // 2, y), (y - n // 2, y)} if 0 < a <= n and 0 < b <= n]))
        loesung = []

        def suche(i, belegt, bisher):
            if i == len(offen):
                loesung.append(bisher); return
            for a, b in offen[i][1]:
                if a not in belegt and b not in belegt:
                    suche(i + 1, belegt | {a, b}, bisher + [(a, b)])
        if offen is not None:
            suche(0, fest, [])
        # 1969/70 zählt RSSSF nach Wochen statt nach Spieltagen. So viele Umzüge lassen sich nicht mehr belegen.
        if offen is not None and len(offen) < 6 and len(loesung) == 1 and len(fest) + 2 * len(offen) == n:
            for (p, _), (a, b) in zip(offen, loesung[0]):
                melden['Spieltag berichtigt'].append((j, p[0]['g'], p[0]['n'], p[1]['n'], '->', a, b))
                p[0]['n'], p[1]['n'] = a, b
        else:
            melden['Spieltage unklar'].append((j, len(loesung), len(fest), offen and [(p[0]['g'], k) for p, k in offen]))
            for d in aus[j].values():
                d.pop('n', None)
        for d in aus[j].values():
            d.pop('g', None)


def main():
    alle, wiki = spiele(), wikipedia()
    eigen, ecc, tab, gross_, ital = europa_eigen(), landesmeister(), tabelle_csv(), abende(), italienisch()
    je_jahr = {j: ligaspiele(j, [s for s in alle if s['liga'] and s['jahr'] == j]) for j in range(1965, BIS + 1)}
    paare = collections.Counter()
    zahl, aus, verglichen = collections.Counter(), collections.defaultdict(dict), collections.Counter()
    for s in alle:
        e = (s['wir'], s['die']); q = []; mehr = {}; tag = s['tag']
        def dazu(d, vorn=False):
            """Eine Quelle, auf Gladbacher Sicht gedreht. Tore zählen nur, wenn sie zum Ergebnis passen."""
            t = d['t'] if d['t'] is not None else []
            tore = [(x[0], x[1], x[2] == d['heim'], x[3], x[4]) for x in t]
            tore = [(NULL_FEHLT[tag, x[0]], False, *x[2:]) if (tag, x[0]) in NULL_FEHLT else x for x in tore]
            passt = (sum(x[2] for x in tore), sum(not x[2] for x in tore)) == e and (d['e'] if d['heim'] else d['e'][::-1]) == e
            q.insert(0 if vorn else len(q), dict(d, t=sorted(tore, key=lambda x: (not x[1], x[0])) if passt else None))
        if s['liga']:
            p = [x for x in je_jahr[s['jahr']].get((s['heim'], s['gegner']), []) if (x[:2] if s['heim'] else x[1::-1]) == e]
            if p:
                t = klammer(p[0][2], p[0][0], p[0][1], tag) if sum(e) else []
                if t is not None:
                    dazu(dict(quelle='RSSSF', heim=s['heim'], e=p[0][:2], t=t))
                elif re.search(r'\d', p[0][2]):
                    melden['Klammer nicht lesbar'].append((tag, s['gegner'], p[0][2]))
                mehr = beiwerk(p[0][2]); s['nr'] = p[0][3]
            else:
                melden['Nicht bei RSSSF gefunden'].append((tag, s['gegner'], e))
        else:
            for quelle in (eigen, ecc):
                # Bei zwei Halbfinals ist der Tag strittig, bei anderen nennt RSSSF den falschen. Dann entscheiden Ergebnis und Monat.
                nah = [k for k, d in quelle.items() if d['e'][0 if d['heim'] else 1] == e[0] and d['e'][1 if d['heim'] else 0] == e[1] and (tage(k, tag) < 4 if tag else str(k)[:6] == s['roh']) or (tag == 19750319 and k == 19740319)]
                if nah and s['wett']:
                    if nah[0] != tag:
                        melden['Anderer Tag bei RSSSF'].append((s['roh'], s['gegner'], nah[0]))
                    dazu(quelle[nah[0]])
        for w in wiki:
            if (w['e'] if w['heim'] else w['e'][::-1]) != e or not gegner_passt(s['gegner'], w['gegner']) and not (not w['tag'] and gegner_passt(s['gegner'], w['f'])):
                continue
            if w['tag'] and tag and tage(w['tag'], tag) < 4 or w['tag'] and not tag and str(w['tag'])[:6] == s['roh'] or not w['tag'] and s['liga'] and w['heim'] == s['heim'] and str(s['jahr']) in w['f']:
                dazu(w)
        for quelle in (VON_HAND, tab, gross_):
            if tag in quelle:
                dazu(quelle[tag])
        # Die italienischen Kästen zuletzt: Sie füllen Lücken und prüfen den Rest. Gesucht wird nach Tag, Ort und Ergebnis.
        soll = IT_TAG.get(tag, tag)
        nah = [x for x in ital.get(s['jahr'], []) if (x['heim'] == s['heim'] or s['ort'] == 2) and (x['e'] if x['heim'] else x['e'][::-1]) == e and (tage(x['tag'], soll) < 4 if tag else str(x['tag'])[:6] == s['roh'])]
        nah = [x for x in nah if x['tag'] == soll] or nah
        if len(nah) == 1:
            dazu(nah[0]); paare[s['gegner'], nah[0]['gegner']] += 1
            if nah[0]['tag'] != tag:
                melden['Anderer Tag in der italienischen Wikipedia'].append((tag or s['roh'], s['gegner'], nah[0]['tag']))
        else:
            nah = []; melden['Kein italienischer Kasten'].append((tag or s['roh'], s['gegner'], e))
        gut = [x for x in q if x['t'] is not None]
        # Beim Pfostenbruch stand es 1:1, gewertet wurde ein 0:2. Dazu passt keine Torfolge, die Tore stehen in dct_zettel_tisch().
        gut = [] if tag == 19710403 else gut
        if not sum(e) and not [x for x in gut if x.get('f') != 'it']:
            gut = [dict(quelle='', heim=s['heim'] and s['ort'] != 2, e=(0, 0), t=[])]
        art = 'Liga' if s['liga'] else 'Relegation' if s['wett'] < 0 else POKAL['wettbewerbe'][s['wett']] if not s['wett'] else 'Europapokal'
        zahl[art, 'Spiele'] += 1; zahl[art, 'mit Torfolge'] += bool(gut)
        d = {}
        if gut:
            wahl = gut[0]
            namen = [person(x[4]) for x in wahl['t']]
            # Zwei Spieler mit demselben Nachnamen in einem Team behalten den Buchstaben davor: „E. Kremers“.
            doppelt = collections.defaultdict(set)
            for x, n in zip(wahl['t'], namen):
                doppelt[(x[2], n[1])].add(n[0])
            fertig = []
            for x, n in zip(wahl['t'], namen):
                name = re.sub(r'\.(?=\S)', '. ', n[0]) if len(doppelt[(x[2], n[1])]) > 1 and '.' in n[0] else n[1]
                fertig.append((MINUTE.get((tag, x[0]), x[0]), x[1], x[2], x[3], SCHUETZE.get((tag, x[0])) or schoen(name)))
            for y in gut[1:]:
                verglichen[art] += 1
                a = sorted((x[2], schlicht(x[4])) for x in fertig); b = sorted((x[2], schlicht(person(x[4])[1])) for x in y['t'])
                kurz = lambda l: '; '.join(f"{x[0]}{'' if x[2] else ' Gegner'} {x[4]}{' (' + x[3] + ')' if x[3] else ''}" for x in l)
                if len(a) == len(b) and any(p[0] != r[0] or not (p[1].endswith(r[1]) or r[1].endswith(p[1])) for p, r in zip(a, b)):
                    melden['Andere Schützen'].append((tag or s['roh'], s['gegner'], wahl['quelle'] + ': ' + kurz(fertig), y.get('f', y['quelle']) + ': ' + kurz(y['t'])))
                elif any(abs(p[0] - r[0]) > 4 for p, r in zip(sorted(fertig, key=lambda x: (x[2], schlicht(x[4]), x[0])), sorted(y['t'], key=lambda x: (x[2], schlicht(person(x[4])[1]), x[0])))):
                    melden['Minuten weichen um mehr als vier ab'].append((tag or s['roh'], s['gegner'], wahl['quelle'] + ': ' + kurz(fertig), y.get('f', y['quelle']) + ': ' + kurz(y['t'])))
                else:
                    verglichen[art, 'gleich'] += 1
            # Kennt die erste Quelle einen Schützen nicht („?“), hilft die zweite, sonst bleibt der Name leer.
            for i, x in enumerate(fertig):
                if x[4] == '?':
                    da = [r for y in gut[1:] for r in y['t'] if r[2] == x[2] and abs(r[0] - x[0]) < 4 and r[4] and r[4] != '?']
                    fertig[i] = x[:4] + (schoen(person(da[0][4])[1]) if da else '',)
                    if da:
                        d['w'] = next(y['f'][3:].replace('_', ' ') for y in gut[1:] if da[0] in y['t'] and 'f' in y)
                    else:
                        melden['Torschütze fehlt'].append((tag, s['gegner'], x))
            for a, b in zip(fertig, fertig[1:]):
                if a[0] == b[0] and a[1] == b[1] and a[2] != b[2]:
                    melden['Zwei Teams in derselben Minute'].append((tag, s['gegner'], a, b))
            heim = s['heim'] if s['ort'] != 2 else wahl['heim'] if wahl['quelle'] != 'Große Abende' else True
            d['t'] = [[x[0], (1 if x[1] else 0) + (2 if x[2] == heim else 0) + (4 if x[3] == 'o' else 0) + (8 if x[3] == 'p' else 0), x[4]] for x in fertig]
            if s['ort'] == 2:
                d['h'] = int(heim)
            if wahl.get('halb'):
                h = re.match(r'(\d+):(\d+)', wahl['halb']); erste = [x for x in d['t'] if x[1] & 1]
                if h and wahl['quelle'] == 'RSSSF' and (int(h[1]), int(h[2])) != ((sum(bool(x[1] & 2) for x in erste), sum(not x[1] & 2 for x in erste)) if heim == wahl['heim'] else None):
                    melden['Pausenstand passt nicht'].append((tag, s['gegner'], wahl['halb'], d['t']))
            d['q'] = '' if not wahl['quelle'] else 'I' if wahl.get('f') == 'it' else 'R' if wahl['quelle'] == 'RSSSF' else 'W' if wahl['quelle'] == 'Wikipedia' else 'T' if wahl['quelle'].startswith('transfer') else 'A'
            if d['q'] == 'W':
                d['w'] = wahl['f'][3:].replace('_', ' ')
        z = [x['z'] for x in q if x.get('z') and x.get('f') != 'it']
        if nah and nah[0]['z'] and z:
            verglichen['Zuschauer'] += 1; verglichen['Zuschauer gleich'] += max(z[0], nah[0]['z']) <= min(z[0], nah[0]['z']) * 1.1
        if z:
            # Zuschauer nur, wenn sich die Quellen einig sind: höchstens ein Zehntel auseinander.
            if max(z) <= min(z) * 1.1:
                d['z'] = z[0]
            else:
                melden['Zuschauerzahlen widersprechen sich'].append((tag or s['roh'], s['gegner'], z))
        # Zuschauer und Schiedsrichter aus dem italienischen Kasten nur, wenn sie sonst niemand nennt.
        for k, v in (('z', nah and nah[0]['z']), ('s', nah and nah[0]['pfiff'])):
            if v and k not in d and not any(x.get(k) for x in q if x.get('f') != 'it'):
                d[k] = v; d['i'] = d.get('i', '') + k
        for x in q:
            for k in ('s', 'a'):
                if k in x and k not in d:
                    d[k] = x[k]
        if 's' in d:
            d['s'] = PFIFF.get(d['s'], d['s'])
        elif str(tag) in PFIFF_DAZU:
            d['s'] = PFIFF_DAZU[str(tag)]; d['i'] = d.get('i', '') + 's'
        d.update(mehr)
        if s.get('nr'):
            d['n'], d['g'] = s['nr'], 'Duisburg' if s['gegner'] == 'Meiderich' else s['gegner']
        # Steht der Tag nicht fest, unterscheidet der Ort das Hin- und das Rückspiel: „197504a“, „197504h“.
        aus[s['jahr']][str(tag) if tag else s['roh'] + 'ah'[s['ort']]] = d
    if '--paare' in sys.argv:
        print(sorted(paare.items()), verglichen['Zuschauer'], verglichen['Zuschauer gleich'])
    spieltage(aus, je_jahr)
    for (j, tag), minute_ in EIGENTORE.items():
        for t in aus.get(j, {}).get(tag, {}).get('t', []):
            t[1] |= 4 if t[0] == minute_ else 0
    (DATEN / 'spiele').mkdir(exist_ok=True)
    for j, d in aus.items():
        (DATEN / 'spiele' / f'{j}.json').write_text(json.dumps(d, ensure_ascii=False, separators=(',', ':')) + '\n')
    for k in sorted({k[0] for k in zahl}):
        print(k, zahl[k, 'mit Torfolge'], 'von', zahl[k, 'Spiele'], 'mit Torfolge,', verglichen[k], 'Vergleiche mit einer zweiten Quelle, davon', verglichen[k, 'gleich'], 'gleich')
    if len(sys.argv) > 3:
        with open(sys.argv[3], 'w') as f:
            for k, l in melden.items():
                f.write(f'\n## {k} ({len(l)})\n' + ''.join(f'- {" | ".join(str(y) for y in x)}\n' for x in l))
    print({k: len(v) for k, v in melden.items()})


if __name__ == '__main__':
    main()
