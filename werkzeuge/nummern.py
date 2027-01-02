#!/usr/bin/env python3
"""Baut theme/datencheck-theme/daten/nummern.json: wer bei Gladbach seit 1995/96, seit es feste Nummern gibt, welche Rückennummer trug.

Quelle sind die Kader in der Wikipedia (CC BY-SA 4.0): die italienischen Artikel „Borussia Verein für Leibesübungen 1900 Mönchengladbach 1995-1996“
und so weiter als Quelltext, die englischen Artikel „2008–09 Borussia Mönchengladbach season“ und so weiter und der deutsche Artikel „Borussia
Mönchengladbach/Namen und Zahlen“. Die Seiten von Hand sichern, mit Pausen zwischen den Abrufen:

    ORDNER/it1995.txt, … ORDNER/en2008.html, … und ORDNER/de.html

    python3 -I werkzeuge/nummern.py ORDNER

Das Programm vergleicht die Fassungen, ordnet die Namen den Gladbachern zu, nennt Widersprüche und wem eine Nummer fehlt. Wer im Winter ging,
fehlt in manchen Kadern. Solche Lücken bleiben offen, geraten wird nichts.
"""
import glob
import html
import json
import os
import re
import sys
import unicodedata

HIER = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'theme', 'datencheck-theme', 'daten')
ABSCHNITTE = ('Squad', 'First-team squad', 'First team squad', 'Players', 'Squad information', 'Squad, appearances and goals', 'Statistics', 'Appearances and goals')
# Anders geschrieben als bei uns.
ANDERS = {'Mickaël Cuisance': 'michael-cuisance', 'Kouadio Koné': 'manu-kone', 'Jordan Pefok': 'jordan-siebatcheu', 'Joseph Scally': 'joe-scally', 'Yukhym Konoplya': 'yukhym-konoplia',
          'Anderson Bamba': 'bamba-anderson', 'Andrij Voronin': 'andrij-woronin', 'Anton Polster': 'toni-polster', 'Dante Bonfim Costa Santos': 'dante', 'Jörg Kässmann': 'joerg-kaessmann',
          'Louis Beyer': 'jordan-beyer', 'Mac Younga-Mouhani': 'macchambes-younga-mouhani', 'Oleksandr Grebenozhko': 'oleksandr-hrebenoschko',
          'Raffael Caetano de Araújo': 'raffael', 'Valandi Anagnostou': 'chrissovalantis-anagnostou', 'Álvaro Domínguez Soto': 'alvaro-dominguez'}
# Standen mit Nummer im Kader, spielten aber nie ein Pflichtspiel für die Profis.
OHNE = ('Tim Heubach', 'Oliver Stang', 'Bernhard Janeczek', 'Janis Blaswich', 'Niklas Dams', 'Alexander Bieler', 'Nico Brandenburger', 'Joel Mero', 'Marlon Ritter',
        'Tsiy-William Ndenge', 'Max Grün', 'Famana Quizera', 'Kaan Kurt', 'Jonas Kersken', 'Jacob Italiano', 'Max Brüll', 'Simon Walde', 'Niklas Swider',
        'Aaron Herzog', 'Benjamin Schüßler', 'Christian Flöth', 'Dirk Schreiber', 'Jens Truckenbrod', 'Justin Hoffmanns', 'Mika Schroers', 'Otto Fredrikson', 'Ruslan Valeev',
        'Sead Ramović', 'Stefan Richter', 'Tom Gaal', 'Vladimir Ivanov Ivanov')
# Hier irrt eine der Fassungen: Spielzeit, Kennung, falsche Nummer. Marvin Schulz hat 2014/15 in beiden eine andere, dort bleibt die Lücke. Dahoud gab die 19 im Sommer 2014 an Fabian Johnson ab.
FALSCH = {(1995, 'christian-hochstaetter', 20), (2014, 'mahmoud-dahoud', 19), (2011, 'yuki-otsu', 27), (2012, 'christofer-heimeroth', 32), (2015, 'martin-stranzl', 36), (2015, '=Marlon Ritter', 35), (2023, 'christoph-kramer', 23),
          (2014, 'marvin-schulz', 18), (2014, 'marvin-schulz', 35)}
# Stehen nur in der Liste der Torschützen oder der Wechsel. 2010 stammt aus der Aufstellung zum 3:3 gegen Bayern am 6. November 2010 (fcbayern.com).
DAZU = ((2010, 'michael-bradley', 26), (2010, 'raul-bobadilla', 9), (2010, 'marcel-meeuwis', 8), (2013, 'luuk-de-jong', 9), (2015, 'branimir-hrgota', 31), (2015, 'jonas-hofmann', 23))


def text(x):
    x = re.sub(r'<(style|script|sup)[^>]*>.*?</\1>', '', x, flags=re.S)
    return re.sub(r'\s+', ' ', html.unescape(re.sub('<[^>]+>', ' ', x))).strip()


def norm(s):
    s = re.sub(r'\(.*?\)|\[.*?\]', '', s).strip()
    for a, b in (('ß', 'ss'), ('ø', 'o'), ('ł', 'l'), ('đ', 'd'), ('æ', 'ae'), ('ı', 'i')):
        s = s.replace(a, b).replace(a.upper(), b)
    s = ''.join(c for c in unicodedata.normalize('NFD', s) if unicodedata.category(c) != 'Mn').lower()
    return re.sub(r'[^a-z ]', '', s.replace('-', ' ')).strip()


def lies(pfad):
    s = open(pfad, encoding='utf-8', errors='replace').read()
    return re.sub(r"data-mw='[^']*'|data-mw=\"[^\"]*\"", '', s)


def zellen(zeile):
    return [text(z) for z in re.findall(r'<t[dh][^>]*>(.*?)</t[dh]>', zeile, re.S)]


def englisch(pfad):
    teil = ''
    for m in re.finditer(r'<h[234][^>]*>.*?</h[234]>|<tr(?:(?!<tr).)*?</tr>', lies(pfad), re.S):
        if m.group(0).startswith('<h'):
            teil = text(m.group(0))
            continue
        z = zellen(m.group(0))
        if teil in ABSCHNITTE or teil.startswith(('Players transferred', 'Players out', 'Out on loan')):
            if len(z) >= 3 and re.fullmatch(r'\d{1,2}', z[0]) and re.search(r'\b(GK|DF|MF|FW)\b', z[1]):
                yield int(z[0]), z[3] if len(z) > 3 and not re.fullmatch(r'[\d+–-]*', z[3]) else z[2]


def deutsch(pfad):
    for m in re.finditer(r'<h[3456][^>]*>\s*(?:<[^>]+>)*Bundesligakader(?: Saison)? (\d{4})/\d\d.*?(?=<h[23456])', lies(pfad), re.S):
        for zeile in re.findall(r'<tr(?:(?!<tr).)*?</tr>', m.group(0), re.S):
            z = zellen(zeile)
            a = [i for i, y in enumerate(z) if re.fullmatch(r'0?\s?\d{1,2}', y)]
            if a and len(z) > a[0] + 1:
                yield int(m.group(1)), int(z[a[0]].replace(' ', '')), z[a[0] + 1]


def italienisch(pfad):
    for z in re.findall(r'\{\{\s*Calciatore in rosa\s*\|(.*?)\}\}', open(pfad, encoding='utf-8').read(), re.S):
        nr, n = re.search(r"\bn\s*=\s*'*(\d{1,2})\b", z), re.search(r"nome\s*=\s*'*\[*([^|\]\n']+)", z)
        if nr and n:
            yield int(nr.group(1)), n.group(1).strip()


def main(ordner):
    leute = json.load(open(os.path.join(HIER, 'gladbacher.json'), encoding='utf-8'))['leute']
    namen = {}
    for i, e in leute.items():
        for n in {e['n'], i.replace('-', ' ')}:
            namen.setdefault(norm(n), i)
    namen.update({norm(n): i for n, i in ANDERS.items()})
    ohne = {norm(n): '=' + n for n in OHNE}
    roh = [(int(re.search(r'en(\d{4})', p).group(1)), nr, n, 'en') for p in sorted(glob.glob(os.path.join(ordner, 'en*.html'))) for nr, n in englisch(p)]
    roh += [(int(p[-8:-4]), nr, n, 'it') for p in sorted(glob.glob(os.path.join(ordner, 'it*.txt'))) for nr, n in italienisch(p)]
    roh += [(j, nr, n, 'de') for j, nr, n in deutsch(os.path.join(ordner, 'de.html'))]
    da, fremd = {}, {}
    for j, nr, n, woher in roh:
        wer = namen.get(norm(n)) or ohne.get(norm(n))
        if not wer:
            fremd.setdefault(n, set()).add((j, nr))
        elif j >= 1995 and (j, wer, nr) not in FALSCH:
            da.setdefault(j, {}).setdefault(nr, {}).setdefault(wer, set()).add(woher)
    for j, wer, nr in DAZU:
        da.setdefault(j, {}).setdefault(nr, {}).setdefault(wer, set()).add('Hand')
    print('Nicht zugeordnet:', {k: sorted(v) for k, v in sorted(fremd.items())})
    for j in sorted(da):
        mit = {}
        for nr, x in da[j].items():
            for wer in x:
                mit.setdefault(wer, []).append(nr)
        fehlt = [i for i, e in leute.items() if j in e['j'] and i not in mit]
        doppelt = {w: {nr: ''.join(sorted(da[j][nr][w])) for nr in n} for w, n in mit.items() if len(n) > 1}
        print(j, len(mit), 'mit Nummer, ohne:', fehlt, *(['zwei Nummern:', doppelt] if doppelt else []))
    aus = {'quelle': 'Wikipedia, CC BY-SA 4.0', 'zeit': {str(j): {str(nr): sorted(da[j][nr]) for nr in sorted(da[j])} for j in sorted(da)}}
    with open(os.path.join(HIER, 'nummern.json'), 'w', encoding='utf-8') as f:
        json.dump(aus, f, ensure_ascii=False, separators=(',', ':'))
    print(sum(len(x) for j in da for x in da[j].values()), 'Einträge')


if __name__ == '__main__':
    main(sys.argv[1])
