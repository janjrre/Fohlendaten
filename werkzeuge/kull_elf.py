"""Liest die Gladbacher Aufstellungen der Spiele aus der Kull und schreibt daten/kull-elf.json.

Aufruf: python3 -I kull_elf.py ORDNER ZIEL
Im ORDNER liegen die Spielseiten aus dem DFB-Datencenter als JAHR.html. Zwei Spiele stehen dort nicht:
Das 7:1 gegen Inter kommt von Wikipedia (deutsch und italienisch, beide gleich), das 5:1 gegen Real von RSSSF.
"""
import html, json, re, sys

ordner, ziel = sys.argv[1], sys.argv[2]
SPIELE = [
    ('kull-1967', '1967', '1967-01-07', 'heim'), ('kull-1970', '1970', '1970-04-30', 'heim'), ('kull-1971-pfosten', '1971a', '1971-04-03', 'heim'),
    ('kull-1971-buechse', None, '1971-10-20', None), ('kull-1973', '1973', '1973-06-23', 'heim'), ('kull-1978', '1978', '1978-04-29', 'heim'),
    ('kull-1981', '1981', '1981-08-29', 'gast'), ('real-madrid-1985', None, '1985-11-27', None), ('pokalsieg-1995', '1995d', '1995-06-24', 'heim'),
    ('kull-1999', '1999d', '1999-05-29', 'heim'), ('kull-2004', '2004', '2004-05-22', 'heim'),
]
# Die englische Seite von 1971 kennt keine Umlaute.
NAMEN = {'Ludwig Muller': 'Ludwig Müller', 'Gunter Netzer': 'Günter Netzer', 'Horst Koppel': 'Horst Köppel', 'Hans-Jurgen Wloka': 'Hans-Jürgen Wloka', "Kalle Del'Haye": 'Kalle Del’Haye'}
VON_HAND = {
    'kull-1971-buechse': (['Wolfgang Kleff', 'Berti Vogts', 'Ludwig Müller', 'Klaus-Dieter Sieloff', 'Hartwig Bleidick', 'Rainer Bonhof', 'Günter Netzer', 'Christian Kulik', 'Herbert Wimmer', 'Jupp Heynckes', 'Ulrik le Fevre'],
                          [['Hans-Jürgen Wittkamp', 'Günter Netzer', 83]], 'Hennes Weisweiler'),
    'real-madrid-1985': (['Uli Sude', 'Hans-Günter Bruns', 'Thomas Krisp', 'Wilfried Hannes', 'Michael Frontzeck', 'Uli Borowka', 'Kai Erik Herlovsen', 'Uwe Rahn', 'Ewald Lienen', 'Frank Mill', 'Hans-Jörg Criens'],
                         [['Hans-Georg Dreßen', 'Hans-Jörg Criens', 67]], 'Jupp Heynckes'),
}
# Die Wechsel stehen mal vor, mal hinter der Minute und deshalb hier von Hand, abgeschrieben von denselben Seiten.
EIN = {
    'kull-1970': [['Winfried Schäfer', 'Ulrik le Fevre', 84]],
    'kull-1971-pfosten': [['Herbert Laumen', 'Peter Dietrich', 35], ['Hans-Jürgen Wloka', 'Rainer Bonhof', 67]],
    'kull-1973': [['Günter Netzer', 'Christian Kulik', 91], ['Uli Stielike', 'Bernd Rupp', 117]],
    'kull-1978': [['Ewald Lienen', 'Allan Simonsen', 77]],
    'kull-1981': [['Peter Loontiens', 'Jürgen Fleer', 82], ['Armin Veh', 'Frank Schäffer', 82]],
    'pokalsieg-1995': [['Holger Fach', 'Christian Hochstätter', 65], ['Joachim Stadler', 'Peter Wynhoff', 88]],
    'kull-1999': [['Markus Reiter', 'Michael Frontzeck', 46], ['Markus Feldhoff', 'Željko Sopić', 78], ['Marco Villa', 'Markus Hausweiler', 82]],
    'kull-2004': [['Steffen Korell', 'Bernd Korzynietz', 67], ['Joris van Hout', 'Joonas Kolkka', 75], ['Uwe Kamps', 'Jörg Stiel', 80]],
}
GEGNER = {'kull-1967': 'Schalke', 'kull-1970': 'HSV', 'kull-1971-pfosten': 'Bremen', 'kull-1971-buechse': 'Inter', 'kull-1973': 'Köln', 'kull-1978': 'Dortmund',
          'kull-1981': 'Dillenburg', 'real-madrid-1985': 'Real', 'pokalsieg-1995': 'Wolfsburg', 'kull-1999': 'Dortmund', 'kull-2004': '1860'}
TITEL = {'real-madrid-1985': 'Die Elf im Hinspiel am '}
QUELLE = {'kull-1971-buechse': ['Wikipedia', 'https://de.wikipedia.org/wiki/B%C3%BCchsenwurfspiel'], 'real-madrid-1985': ['RSSSF', 'https://rsssf.org/tablesd/duitec-borussiam86.html']}
name = lambda n: NAMEN.get(n, n)
aus = {}
for slug, datei, tag, seite in SPIELE:
    if not datei:
        elf, ein, trainer = VON_HAND[slug]
        quelle = QUELLE[slug]
    else:
        s = re.sub(r'(?s)<(script|style).*?</\1>', '', open(f'{ordner}/{datei}.html', errors='replace').read())
        quelle = ['DFB-Datencenter', re.search(r'og:url" content="([^"]+)', s)[1]]
        text = lambda x: re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', x))).strip()
        art = 'home' if seite == 'heim' else 'away'
        l = [text(x) for x in re.findall(r'lineup-person--' + art + r'[^>]*>(.*?)</(?:div|td)>', s[s.find('m-MatchDetails-lineup'):], re.S)]
        l = [name(x.replace(' (T)', '')) for x in l if x and x not in ('Aufstellung', 'Lineup', 'Auswechselspieler')]
        elf, trainer, ein = l[:11], l[11], EIN.get(slug, [])
    assert len(elf) == 11 and trainer and all(e[1] in elf and e[0] not in elf for e in ein), slug
    # Die Geschichte von 1999 hat als Tag den Abstieg am 11. Mai. Gespielt hat Gladbach an dem Tag nicht.
    aus['1999-05-11' if slug == 'kull-1999' else tag] = {'spiel': tag, 'gegner': GEGNER[slug], 'elf': elf, 'ein': ein, 'trainer': trainer, **({'titel': TITEL[slug]} if slug in TITEL else {}), 'quelle': quelle}
json.dump(aus, open(ziel, 'w'), ensure_ascii=False, separators=(',', ':'))
for k, v in aus.items(): print(k, v['trainer'], v['ein'])
