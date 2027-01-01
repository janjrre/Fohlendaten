#!/usr/bin/env python3
"""Baut daten/vorzeit.json: die Abschlusstabellen der 16 Spielzeiten vor der Bundesliga, 1949/50 bis 1964/65.

Quellen, als HTML in einen eigenen Ordner gelegt:
  oberliga.html  RSSSF, „(West) Germany - Oberliga West 1945-1963“ von Gerd Heuser
  rl6364.html, rl6465.html  Wikipedia, Fußball-Regionalliga 1963/64 und 1964/65
  lw49.html, lw51.html, lw57.html  Wikipedia, II. Division 1949/50, 1951/52 und 1957/58 (dort stehen nur Tore und Punkte)

Aufruf: python3 -I werkzeuge/vorzeit.py ORDNER
Eine Zeile der Tabelle: [Verein, Siege, Unentschieden, Niederlagen, Tore, Gegentore, Pluspunkte, Minuspunkte, Ende].
Ende: 1 stieg auf, -1 stieg ab, sonst 0. Ohne überlieferte Siege steht dort null.
"""
import html
import json
import os
import re
import sys

HIER = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ZIEL = os.path.join(HIER, 'theme', 'datencheck-theme', 'daten', 'vorzeit.json')
NAME = {
    'BV 09 Borussia Dortmund': 'Borussia Dortmund', 'FC Schalke 04': 'Schalke 04', 'Bayer 04 Leverkusen': 'Bayer Leverkusen',
    'Rot-Weiß Essen': 'Rot-Weiss Essen', 'STV Horst Emscher': 'STV Horst-Emscher', 'Duisburger SV': 'Duisburger SpV',
    'Bor. Mönchengladbach': 'Gladbach', 'Borussia Mönchengladbach': 'Gladbach', 'Borussia München-Gladbach': 'Gladbach', 'Borussia M.-Gladbach': 'Gladbach',
    'SC Viktoria Köln': 'Viktoria Köln', 'Sportfreunde Hamborn 07': 'Hamborn 07', 'Rheydter Spielverein': 'Rheydter SV', 'Preussen Krefeld': 'Preußen Krefeld',
}
# Auf- und Absteiger, wo die Quelle sie nicht in der Zeile nennt. 1950/51 verlor Oberhausen die Relegation, 1963 kamen fünf Vereine in die Bundesliga.
AUF = {1949: ['Sportfreunde Katernberg', 'Gladbach'], 1951: ['Gladbach'], 1962: ['1. FC Köln', 'Borussia Dortmund', 'Meidericher SV', 'Preußen Münster', 'Schalke 04'], 1957: ['STV Horst-Emscher', 'Gladbach'], 1964: ['Gladbach']}
AB = {1950: ['Rot-Weiß Oberhausen'], 1957: ['SG Wattenscheid 09', 'Marathon Remscheid']}


def name(n):
    n = re.sub(r'\s*\((A|N|M|AM)\)\s*$', '', ' '.join(n.split()))
    return NAME.get(n, n)


def klar(datei):
    t = open(datei, encoding='utf-8').read()
    t = re.sub(r'<style.*?</style>|<script.*?</script>|<sup.*?</sup>', '', t, flags=re.S)
    return t


def oberliga(datei):
    t = html.unescape(re.sub(r'<[^>]+>', '', open(datei, encoding='latin-1').read()))
    aus = {}
    for jahr in [1950, 1952, 1953, 1954, 1955, 1956, 1958, 1959, 1960, 1961, 1962]:
        a = t.index('Season %d/%02d' % (jahr, (jahr + 1) % 100))
        b = t.find('Season ', a + 10)
        zeilen = []
        for z in t[a:b if b > 0 else None].split('\n'):
            m = re.match(r'\s*(\d+)\s+(.+?)\s*(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+):\s*(\d+)\s+[+-]?\d+\s+(\d+):(\d+)\s*(.*)$', z)
            if m and m[3] == '30':
                zeilen.append([name(m[2])] + [int(x) for x in m.group(4, 5, 6, 7, 8, 9, 10)] + [-1 if 'rel' in m[11] else 0])
            elif m:
                # „Borussia Mönchengladbach30 9 7 …“: Name und Spiele kleben zusammen.
                sys.exit('unklar: ' + z)
        aus[jahr] = zeilen
    return aus


def wiki(datei, nach, spalten):
    """Die erste Tabelle nach der Überschrift mit dem Anker „nach“, in der Gladbach vorkommt."""
    t = klar(datei)
    t = t[t.index('id="%s"' % nach):] if nach else t
    for tab in re.findall(r'<table.*?</table>', t, flags=re.S):
        zeilen = []
        for tr in re.findall(r'<tr.*?</tr>', tab, flags=re.S):
            z = [html.unescape(re.sub(r'<span[^>]*visibility:\s*hidden[^>]*>.*?</span>|<[^>]+>', '', td)).strip() for td in re.findall(r'<t[dh].*?</t[dh]>', tr, flags=re.S)]
            if len(z) == spalten and re.match(r'\d+\.?$', z[0]):
                zeilen.append(z)
        if len(zeilen) > 9 and any(name(z[1]) == 'Gladbach' for z in zeilen):
            return zeilen
    sys.exit('keine Tabelle in ' + datei)


def zahlen(x):
    a, b = x.split(':')
    return int(a), int(b)


def main():
    q = sys.argv[1]
    tab = oberliga(os.path.join(q, 'oberliga.html'))
    for jahr, datei, anker in ((1963, 'rl6364.html', 'Abschlusstabelle'), (1964, 'rl6465.html', 'Abschlusstabelle')):
        tab[jahr] = [[name(z[1]), int(z[3]), int(z[4]), int(z[5]), *zahlen(z[6]), *zahlen(z[8]), 0] for z in wiki(os.path.join(q, datei), '', 9)]
    for jahr, datei in ((1949, 'lw49.html'), (1951, 'lw51.html'), (1957, 'lw57.html')):
        tab[jahr] = [[name(z[1]), None, None, None, *zahlen(z[3]), *zahlen(z[4]), 0] for z in wiki(os.path.join(q, datei), '', 5)]
    for jahr, t in tab.items():
        # Ohne Spiele: 1951/52 nahm der Verband die SG 99/West Köln im Winter aus der Wertung. Bei gleichen Punkten zählte der Torquotient.
        tab[jahr] = sorted((z for z in t if z[6] + z[7]), key=lambda z: (-z[6], -z[4] / z[5]))
    fehler = []
    for jahr, t in sorted(tab.items()):
        for z in t:
            z[8] = 1 if z[0] in AUF.get(jahr, []) else (-1 if z[0] in AB.get(jahr, []) else min(z[8], 0))
        spiele = {(z[6] + z[7]) // 2 for z in t}
        s = [sum(z[i] or 0 for z in t) for i in range(1, 8)]
        was = []
        if len(spiele) != 1:
            was.append('Spiele ' + str(sorted(spiele)))
        for z in t:
            if z[1] is not None and (2 * z[1] + z[2] != z[6] or sum(z[1:4]) * 2 != z[6] + z[7]):
                was.append('Punkte %s' % z)
        if s[0] != s[2]:
            was.append('Siege %d, Niederlagen %d' % (s[0], s[2]))
        if s[3] != s[4]:
            was.append('Tore %d:%d' % (s[3], s[4]))
        if s[5] != s[6]:
            was.append('Punkte %d:%d' % (s[5], s[6]))
        if not [z for z in t if z[0] == 'Gladbach']:
            sys.exit('ohne Gladbach: %d %s' % (jahr, [z[0] for z in t]))
        print(jahr, len(t), 'Vereine,', sorted(spiele), 'Spiele, Gladbach', [i + 1 for i, z in enumerate(t) if z[0] == 'Gladbach'], [z for z in t if z[0] == 'Gladbach'][0][1:], 'ab:', [z[0] for z in t if z[8] < 0], '' if not was else '  ! ' + '; '.join(was))
        fehler += was
    json.dump({'tabellen': {str(j): tab[j] for j in sorted(tab)}}, open(ZIEL, 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
    print(os.path.getsize(ZIEL), 'Byte,', len(fehler), 'Hinweise')


main()
