#!/usr/bin/env python3
"""Baut daten/tor-des-monats.json aus der gespeicherten Wikipedia-Seite „Liste der Tore des Monats“.

Aufruf: python3 -I werkzeuge/tordesmonats.py liste.html
Drin stehen nur die Tore von Gladbach, die gegen Gladbach und die, die ein Gladbacher für eine andere Mannschaft schoss.
Dazu die Monate ohne Wahl, die Mannschaften mit den meisten Toren und die mit den meisten Gegentoren.
Nach einem neuen Tor des Monats reicht es, die Seite neu zu speichern. Traf der Schütze in dem Spiel mehrmals, gehört der Stand nach ZUM.
"""
import collections
import html
import json
import os
import re
import sys
import unicodedata

HIER = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'theme', 'datencheck-theme', 'daten', '')
WIR = 'Borussia Mönchengladbach'
MONATE = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']
# Der Stand nach dem Tor, aus Gladbacher Sicht, wenn der Schütze in dem Spiel mehrmals traf oder das Spiel nicht im Archiv steht. Quelle: Wikipedia, „Namen und Zahlen“.
ZUM = {'1971-10': '6:0', '1973-02': '3:1', '1973-05': '2:0', '1975-07': '6:0', '1977-10': '3:0', '1979-11': '1:1', '1980-05': '3:2', '1981-04': '3:2', '1984-05': '5:4',
       '1986-07': '2:0', '2006-07': '1:1'}
# In der Liste steht ein anderer Tag oder Gegner als in den Spielberichten.
TAG = {'1985-10': '1985-10-02'}
# Testspiele stehen nicht im Archiv, ihr Gegner braucht deshalb einen kurzen Namen.
KURZ = {'FC St. Pauli': 'St. Pauli', 'FC Bayern München': 'Bayern', 'Galatasaray Istanbul': 'Galatasaray', 'Galatasaray': 'Galatasaray'}
TEST = {'1975-07', '1986-07', '2006-07'}
GLEICH = {'hans jorg criens': 'hans-joerg-criens', 'kasper bogelund': 'kasper-bogelund', 'marcin mieciel': 'marcin-mieciel'}
NICHT = {'thomas muller', 'michael klein'}


def schlicht(name):
    name = name.replace('ø', 'o').replace('Ø', 'O').replace('ß', 'ss').replace('æ', 'ae').replace('ł', 'l').replace('đ', 'd').replace('ı', 'i')
    name = ''.join(z for z in unicodedata.normalize('NFD', name) if not unicodedata.combining(z))
    return re.sub(r'[^a-z ]', '', name.lower().replace('-', ' ')).strip()


def zeilen(pfad):
    """Jahr und Spalten jeder Zeile der großen Tabelle."""
    t = open(pfad, encoding='utf-8').read()
    t = re.sub(r'<(script|style|sup)[^>]*>.*?</\1>', '', t, flags=re.S)
    t = t[t.index('id="Torschützen"'):t.index('id="Ranglisten"')]
    jahr = 0
    for r in re.findall(r'<tr[^>]*>(.*?)</tr>', t, flags=re.S):
        namen = [html.unescape(x) for x in re.findall(r'title="([^"]+)"', (re.findall(r'<t[dh][^>]*>.*?</t[dh]>', r, flags=re.S) + ['', ''])[1])]
        x = [re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', '', c))).strip() for c in re.findall(r'<t[dh][^>]*>(.*?)</t[dh]>', r, flags=re.S)]
        if x and re.fullmatch(r'(19|20)\d\d', x[0]):
            jahr = int(x[0])
        elif len(x) > 8 and x[0] in MONATE:
            yield '%d-%02d' % (jahr, MONATE.index(x[0]) + 1), x, namen


def main(pfad):
    leute = json.load(open(HIER + 'gladbacher.json', encoding='utf-8'))['leute']
    wer = {}
    for i, e in leute.items():
        wer.setdefault(schlicht(e['n']), i)
    tore, gegen, auch, monate = [], [], [], []
    vorn, hinten, je_jahr = collections.Counter(), collections.Counter(), collections.Counter()
    for monat, x, namen in zeilen(pfad):
        monate.append(monat)
        name, team, tag, gegner, wett, art, jahr = x[1], x[3], x[4], x[5], x[6], x[7], int(x[8] == 'X')
        name = re.sub(r'^.*"\]\}\'>', '', name)
        tag = TAG.get(monat, '-'.join(reversed(tag.split('.'))))
        n = schlicht(name)
        vorn[team] += 1
        hinten[gegner] += 1
        je_jahr[monat[:4], team] += 1
        i = GLEICH.get(n) or (None if n in NICHT else wer.get(n))
        if team == WIR:
            if not i:
                sys.exit('Unbekannt: ' + name)
            tore.append([monat, i, tag, art, jahr, ZUM.get(monat, ''), KURZ[gegner] if monat in TEST else ''])
            continue
        if len(namen) == 2:
            name = ' und '.join(namen)
        if gegner == WIR and monat >= '1971-03' and not re.search('Freudlsperger', name):
            gegen.append([monat, name, team, tag, art, jahr])
        teil = [i] if i else [wer[schlicht(m)] for m in namen if schlicht(m) in wer and len(namen) > 1]
        for i in teil:
            auch.append([monat, i, team, gegner, tag, art, jahr])
    bis = max(monate)
    alle = ['%d-%02d' % (j, m) for j in range(1971, int(bis[:4]) + 1) for m in range(1, 13)]
    aus = {
        'quelle': 'https://de.wikipedia.org/wiki/Liste_der_Tore_des_Monats',
        'bis': bis,
        'ohne': [m for m in alle if '1971-03' <= m <= bis and m not in monate],
        'meiste': vorn.most_common(8),
        'gegentore': hinten.most_common(3),
        'tore': tore,
        'gegen': gegen,
        'auch': auch,
    }
    print(je_jahr.most_common(6), aus['meiste'], aus['gegentore'])
    json.dump(aus, open(HIER + 'tor-des-monats.json', 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
    print(len(monate), 'Monate bis', aus['bis'] + ':', len(tore), 'von Gladbach,', len(gegen), 'gegen Gladbach,', len(auch), 'von Gladbachern woanders')


main(sys.argv[1])
