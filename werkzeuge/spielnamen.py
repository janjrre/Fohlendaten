"""Kurznamen der Vereine: aus engsoccerdata (KURZ) und nach der Nummer bei OpenLigaDB (OL)."""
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


def fertig(ordner):
    """Spielzeiten seit 2008/09, von denen alle 306 Spiele mit Endstand im Ordner liegen (2008.json, 2009.json …)."""
    import json, pathlib
    aus = []
    for datei in sorted(pathlib.Path(ordner).glob('20[0-9][0-9].json')):
        liga = [x for x in json.loads(datei.read_text()) if x['group']['groupOrderID'] <= 34]
        if len([x for x in liga if any(r['resultTypeID'] == 2 for r in x['matchResults'])]) == 306: aus.append(int(datei.stem))
    assert aus and aus == list(range(2008, aus[-1] + 1)), aus
    return aus
