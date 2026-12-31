#!/usr/bin/env python3
"""Schreibt die eigenen Auszählungen als CSV zum Herunterladen, dazu ein LIESMICH mit Spalten, Quellen und Lizenz.

    python3 -I werkzeuge/offene_daten.py ZIEL

Was hinein darf (nachgelesen am 31. Dezember 2026):
- OpenLigaDB: ODbL 1.0. Weitergeben erlaubt, mit Nennung und unter derselben Lizenz (https://www.openligadb.de/lizenz).
- RSSSF: „You are free to copy this document in whole or part provided that proper acknowledgement is given to the authors.
  All rights reserved.“ Das ist keine freie Lizenz. Deshalb nur, was wir selbst daraus gezählt haben, mit Nennung, und keine Reihen
  anderer Vereine und keine Liste aller Spiele.
Was nicht hinein darf: FotMob (Nutzung abgelehnt), transfermarkt.de, Fotos und Aufstellungen aus Wikipedia (eigene Lizenzen).
"""
import csv, json, pathlib, sys
from collections import Counter, defaultdict

if len(sys.argv) != 2:
    sys.exit(__doc__)
ziel = pathlib.Path(sys.argv[1])
daten = pathlib.Path(__file__).resolve().parent.parent / 'theme' / 'datencheck-theme' / 'daten'
alle, zeiten = (json.loads((daten / f).read_text('utf-8')) for f in ('alle-spiele.json', 'spielzeiten.json'))
lang = lambda j: f'{j}/{(j + 1) % 100:02d}'
AB = 2003  # Ab hier kommen die Punktereihen aller Vereine aus OpenLigaDB, davor aus RSSSF.
assert zeiten['quelle'] == 'OpenLigaDB (ODbL 1.0), vor 2003/04 RSSSF', 'Quelle der Punktereihen hat sich geändert, AB prüfen'


def bilanz(spiele):
    return [len(spiele), sum(a > b for a, b in spiele), sum(a == b for a, b in spiele), sum(a < b for a, b in spiele), sum(a for a, _ in spiele), sum(b for _, b in spiele)]


def schreiben(datei, kopf, zeilen):
    datei = ziel / 'seit-1965' / datei
    datei.parent.mkdir(parents=True, exist_ok=True)
    with open(datei, 'w', encoding='utf-8', newline='') as f:
        w = csv.writer(f, lineterminator='\n')
        w.writerow(kopf)
        w.writerows(zeilen)
    return len(zeilen)


liga = {z[0]: z[1] for z in alle['zeiten']}
je_zeit, je_gegner, ergebnisse, letztes = defaultdict(list), defaultdict(lambda: {0: [], 1: []}), Counter(), {}
for datum, heim, gegner, a, b, *_ in alle['spiele']:
    j = datum // 10000 - (datum // 100 % 100 < 7)
    je_zeit[j].append((a, b))
    je_gegner[alle['gegner'][gegner], liga[j]][heim].append((a, b))
    ergebnisse[liga[j], a, b] += 1
    letztes[alle['gegner'][gegner], liga[j]] = max(letztes.get((alle['gegner'][gegner], liga[j]), 0), datum)

zeilen = []
for j, l, platz, s, u, n, t, g, punkte in alle['zeiten']:
    b = bilanz(je_zeit[j])
    if b != [s + u + n, s, u, n, t, g]:
        sys.exit(f'{lang(j)}: Die Einzelspiele ergeben {b}, die Spielzeit steht mit {[s + u + n, s, u, n, t, g]} da.')
    zeilen.append([lang(j), l, platz, *b, punkte, 3 * s + u])
schreiben('gladbach-spielzeiten.csv', ['spielzeit', 'liga', 'platz', 'spiele', 'siege', 'unentschieden', 'niederlagen', 'tore', 'gegentore', 'punkte_damals', 'punkte_drei_je_sieg'], zeilen)

gegner = [[v, l, *bilanz(x[0] + x[1]), *bilanz(x[1]), *bilanz(x[0]), f'{letztes[v, l] // 10000}-{letztes[v, l] // 100 % 100:02d}-{letztes[v, l] % 100:02d}'] for (v, l), x in sorted(je_gegner.items())]
teile = ['spiele', 'siege', 'unentschieden', 'niederlagen', 'tore', 'gegentore']
schreiben('gladbach-gegner.csv', ['gegner', 'liga'] + teile + ['heim_' + t for t in teile] + ['auswaerts_' + t for t in teile] + ['letztes_spiel'], gegner)
for i in range(6):
    if not sum(z[2 + i] for z in gegner) == sum(z[8 + i] + z[14 + i] for z in gegner) == sum(z[3 + i] for z in zeilen):
        sys.exit(f'{teile[i]}: Summe je Gegner und je Spielzeit gehen auseinander.')
schreiben('gladbach-ergebnisse.csv', ['liga', 'tore', 'gegentore', 'wie_oft'], [[*k, n] for k, n in sorted(ergebnisse.items(), key=lambda x: (x[0][0], -x[1], x[0]))])
reihen = [[lang(z['jahr']), zeiten['namen'][str(v)], *r] for z in zeiten['zeiten'] if z['jahr'] >= AB for v, r in z['vereine']]
schreiben('bundesliga-punkte-je-spiel.csv', ['spielzeit', 'verein'] + [f'nach_{i}' for i in range(1, 35)], reihen)

letzte = lang(max(liga))
(ziel / 'README.md').write_text(f"""# Gladbach in Zahlen, zum Herunterladen

Auszählungen von [fohlendaten.de](https://fohlendaten.de/), einem unabhängigen Fanblog über Borussia Mönchengladbach. Alles ist aus Einzelspielen gerechnet und gegengeprüft. Dieser Zweig wird automatisch geschrieben, nach jedem Spieltag neu.

So geht es: Datei anklicken, dann oben rechts auf „Download raw file“. Die CSV-Dateien sind in UTF-8 und mit Komma getrennt. In Excel öffnest du sie über „Daten“ und „Aus Text/CSV“.

## Diese Spielzeit

Je Spielzeit ein Ordner, zum Beispiel `2026-27`:

| Datei | Inhalt |
|---|---|
| `bericht.md` | Die Zahlen nach dem Spieltag zum Lesen, mit dem Vergleich zu früheren Spielzeiten |
| `gladbach-spiele.csv` | Jedes Bundesligaspiel mit Pausenstand, Punkten bis dahin und Platz nach dem Spieltag |
| `gladbach-tore.csv` | Jedes Tor in diesen Spielen mit Minute und Schütze |
| `tabelle.csv` | Die Tabelle, aus den Ergebnissen gerechnet |
| `punkte-je-spieltag.csv` | Punkte aller 18 Vereine nach jedem vollständigen Spieltag |

## Seit 1965

Stand: Ende der Spielzeit {letzte}. Nur Ligaspiele, ohne Pokal und Europapokal. `liga` ist 1 für die Bundesliga und 2 für die 2. Bundesliga.

| Datei | Inhalt |
|---|---|
| `gladbach-spielzeiten.csv` | {len(zeilen)} Spielzeiten mit Platz, Bilanz und Punkten: wie damals gezählt und mit drei Punkten je Sieg |
| `gladbach-gegner.csv` | Bilanz gegen jeden Gegner, gesamt, zu Hause und auswärts |
| `gladbach-ergebnisse.csv` | Wie oft jedes Ergebnis vorkam, aus Gladbacher Sicht |
| `bundesliga-punkte-je-spiel.csv` | Punkte aller Bundesligisten nach jedem Spiel, {lang(AB)} bis {letzte}, Punktabzüge erst am Ende |

## Lizenz und Quellen

Die CSV-Dateien stehen unter der [Open Database License (ODbL) 1.0](https://opendatacommons.org/licenses/odbl/1-0/). Du darfst sie nutzen, verändern und weitergeben, auch kommerziell. Nenne dabei die Quellen, zum Beispiel so: „Zahlen: fohlendaten.de, Daten: OpenLigaDB (ODbL)“. Gibst du eine veränderte Fassung weiter, muss sie wieder unter der ODbL stehen. Für die Grafiken gilt diese Lizenz nicht.

- Spiele ab 2008/09 und die Punktereihen aller Vereine: [OpenLigaDB](https://www.openligadb.de/), [ODbL 1.0](https://www.openligadb.de/lizenz)
- Gladbachs Ligaspiele bis 2007/08: selbst ausgezählt nach [RSSSF](https://www.rsssf.org/) (Gwidon Naskrent, Frank Ballesteros, Daniel Dalence Garcia, Ken Butler, Karel Stokkermans, Pierre Winkler, Manuel Schmidt, Lars Kubusch, Roberto di Maggio, Anthony Zea)

Bei OpenLigaDB tragen Freiwillige die Ergebnisse ein. Trotz aller Prüfungen kann etwas falsch sein. Du hast einen Fehler gefunden? Dann schreib bitte an die Adresse im [Impressum](https://fohlendaten.de/impressum/).
""", 'utf-8')
print(f'{len(zeilen)} Spielzeiten, {len(gegner)} Zeilen je Gegner, {len(reihen)} Punktereihen geschrieben, Summen stimmen überein.')
