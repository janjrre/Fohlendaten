"""Welche Gladbacher zu Welt- und Europameisterschaften fuhren.

Liest die Kaderlisten der englischen Wikipedia (je Turnier eine Seite, dort steht der Verein jedes Spielers) und schreibt daten/turniere.json.
Aufruf: python3 -I werkzeuge/turniere.py ORDNER, darin wm1974.html, em1972.html und so weiter. Die Seiten selbst gehören nicht ins Repository.
"""
import html, json, os, re, sys, unicodedata

HIER = os.path.dirname(os.path.dirname(os.path.abspath(__file__))) + '/theme/datencheck-theme/daten/'
LAND = {'West Germany': 'Deutschland', 'Germany': 'Deutschland', 'Czechoslovakia': 'Tschechoslowakei', 'Sweden': 'Schweden', 'United States': 'USA', 'Algeria': 'Algerien', 'Switzerland': 'Schweiz',
        'Denmark': 'Dänemark', 'Belgium': 'Belgien', 'France': 'Frankreich', 'Japan': 'Japan', 'South Korea': 'Südkorea', 'Bosnia and Herzegovina': 'Bosnien-Herzegowina', 'Austria': 'Österreich',
        'Czech Republic': 'Tschechien', 'Norway': 'Norwegen', 'Netherlands': 'Niederlande', 'Poland': 'Polen', 'Romania': 'Rumänien', 'Croatia': 'Kroatien', 'Slovakia': 'Slowakei', 'Italy': 'Italien',
        'FR Yugoslavia': 'Jugoslawien', 'Yugoslavia': 'Jugoslawien', 'Spain': 'Spanien', 'Brazil': 'Brasilien', 'Argentina': 'Argentinien', 'England': 'England', 'Greece': 'Griechenland', 'Portugal': 'Portugal',
        'Soviet Union': 'Sowjetunion', 'Hungary': 'Ungarn', 'Turkey': 'Türkei'}
SIEGER = {'wm1954': 'Deutschland', 'wm1958': 'Brasilien', 'wm1962': 'Brasilien', 'wm1966': 'England', 'wm1970': 'Brasilien', 'wm1974': 'Deutschland', 'wm1978': 'Argentinien', 'wm1982': 'Italien',
          'wm1986': 'Argentinien', 'wm1990': 'Deutschland', 'wm1994': 'Brasilien', 'wm1998': 'Frankreich', 'wm2002': 'Brasilien', 'wm2006': 'Italien', 'wm2010': 'Spanien', 'wm2014': 'Deutschland',
          'wm2018': 'Frankreich', 'wm2022': 'Argentinien', 'wm2026': 'Spanien', 'em1960': 'Sowjetunion', 'em1964': 'Spanien', 'em1968': 'Italien', 'em1972': 'Deutschland', 'em1976': 'Tschechoslowakei',
          'em1980': 'Deutschland', 'em1984': 'Frankreich', 'em1988': 'Niederlande', 'em1992': 'Dänemark', 'em1996': 'Deutschland', 'em2000': 'Frankreich', 'em2004': 'Griechenland', 'em2008': 'Spanien',
          'em2012': 'Spanien', 'em2016': 'Portugal', 'em2020': 'Italien', 'em2024': 'Spanien'}
# Hier irrt die Liste: Köppel spielte von 1971 bis 1973 in Stuttgart.
VEREIN = {('em1972', 'horst-koeppel'): 'VfB Stuttgart'}
# Vereine, wie man sie hier nennt.
KLUB = {'Bayern Munich': 'FC Bayern', 'Valencia': 'FC Valencia', 'Internazionale': 'Inter Mailand', 'Nantes': 'FC Nantes', 'Lyngby': 'Lyngby BK', 'Udinese': 'Udinese Calcio'}
GLEICH = {'ulrich stielike': 'uli-stielike', 'karl delhaye': 'karl-del-haye', 'jens fritz castrop': 'jens-castrop',
          'ihor belanov': 'igor-belanow', 'andriy voronin': 'andrij-woronin', 'yukhym konoplya': 'yukhym-konoplia',
          'philipp degen': None}  # Davids Zwillingsbruder, am selben Tag geboren


def schlicht(name):
    name = name.replace('ø', 'o').replace('Ø', 'O').replace('ß', 'ss').replace('æ', 'ae').replace('ł', 'l').replace('đ', 'd').replace('ı', 'i')
    name = ''.join(z for z in unicodedata.normalize('NFD', name) if not unicodedata.combining(z))
    return re.sub(r'[^a-z ]', '', name.lower().replace('-', ' ')).strip()


def zeilen(pfad):
    """Alle Spieler einer Seite: Land, Name, Geburtstag, Verein."""
    t = open(pfad, encoding='utf-8', errors='replace').read()
    t = re.sub(r'<(script|style|sup).*?</\1>', '', t, flags=re.S)
    land = ''
    for s in re.split(r'(<h[234][^>]*>.*?</h[234]>)', t, flags=re.S):
        if re.match(r'<h[234]', s):
            land = html.unescape(re.sub('<[^>]+>', '', s)).strip()
            continue
        for r in re.findall(r'<tr[^>]*>(.*?)</tr>', s, flags=re.S):
            z = [html.unescape(re.sub('<[^>]+>', '', c)).replace('\xa0', ' ').strip() for c in re.findall(r'<t[hd][^>]*>(.*?)</t[hd]>', r, flags=re.S)]
            tag = re.search(r'\((\d{4}-\d\d-\d\d)\)', ' '.join(z))
            if len(z) >= 5 and tag:
                name = next(x for x in z if re.search(r'[a-zà-ž]{2}', x) and not re.match(r'\d?(GK|DF|MF|FW)$', x))
                yield land, re.sub(r'\s*\(.*?\)', '', name), tag.group(1), z[-1]


def main(ordner):
    leute = json.load(open(HIER + 'gladbacher.json', encoding='utf-8'))['leute']
    namen = {}
    for i, e in leute.items():
        namen.setdefault(schlicht(e['n']), []).append(i)
    tage = {}
    for i, e in leute.items():
        tage.setdefault(e.get('g', ''), []).append(i)

    def wer(name, tag):
        n = schlicht(name)
        if n in GLEICH:
            return GLEICH[n]
        da = [i for i in namen.get(n, []) if leute[i].get('g', tag)[:4] == tag[:4]]
        if da:
            return da[0]
        letzt = n.split(' ')[-1]
        da = [i for i in tage.get(tag, []) if letzt in schlicht(leute[i]['n'])]
        return da[0] if da else None

    aus, fehlt, mit = [], [], {}
    for k in sorted(SIEGER, key=lambda k: (k[2:], k)):
        pfad = os.path.join(ordner, k + '.html')
        if not os.path.exists(pfad):
            fehlt.append(k)
            continue
        da, auch, n = [], [], 0
        for land, name, tag, verein in zeilen(pfad):
            n += 1
            i = wer(name, tag)
            verein = VEREIN.get((k, i), verein)
            de = LAND.get(land, land)
            if i and k not in mit.setdefault(i, []):
                mit[i].append(k)
            if re.search('gladbach', verein, re.I):
                if not i:
                    print('OHNE SEITE', k, land, name, tag, verein)
                    continue
                da.append([i, de])
                jahr = int(k[2:])
                if not any(a <= jahr + (1 if k == 'em2020' else 0) and (b is None or b >= jahr) for a, b in leute[i].get('z', [])):
                    print('ZEIT PASST NICHT', k, name, leute[i].get('z'))
            elif i and de == SIEGER[k]:
                auch.append([i, KLUB.get(verein, verein)])
        aus.append([k, da, auch])
        print(k, n, 'Spieler,', 'Gladbach:', ', '.join(f'{i} ({l})' for i, l in da) or 'keiner', '| Sieger', SIEGER[k] + ':', ', '.join(f'{i} ({v})' for i, v in auch) or '-')
    print('fehlt:', fehlt)
    for i, e in leute.items():
        alt = {t[:2].lower() + ('2020' if t == 'EM 2021' else t[3:]) for t in e.get('t', [])}
        neu = set(mit.get(i, []))
        if alt - neu:
            print('NUR BEI WIKIDATA', i, sorted(alt - neu))
        if neu - alt:
            print('neu', i, sorted(neu - alt))
    json.dump({'quelle': 'Wikipedia', 'sieger': SIEGER, 'turniere': aus, 'mit': mit}, open(HIER + 'turniere.json', 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))


if __name__ == '__main__':
    main(sys.argv[1])
