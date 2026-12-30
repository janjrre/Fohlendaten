#!/usr/bin/env python3
"""Prüft daten/pokal.json und trägt neue Spiele in Pokal und Europa ein.

Prüfen:    python3 werkzeuge/pokal.py
Eintragen: python3 werkzeuge/pokal.py 2027 DFB-Pokal "1. Runde" 2027-08-14 auswärts Musterstadt 3:1
           dazu, wenn es passt: --nv (nach Verlängerung), --elf 4:3, --ort Berlin (besonderer Spielort)
Das Jahr ist immer das, in dem die Saison beginnt. Alle Ergebnisse stehen aus Gladbacher Sicht.
"""
import argparse, datetime, json, pathlib, re, sys

DATEI = pathlib.Path(__file__).parent.parent / 'theme/datencheck-theme/daten/pokal.json'
WO = {'auswärts': 0, 'zuhause': 1, 'neutral': 2}
RUNDEN = r'(Play-off|\d\. Runde|Zwischenrunde|Gruppenphase|Qualifikation|Sechzehntelfinale|Achtelfinale|Viertelfinale|Halbfinale|Finale)'


def schreiben(daten):
    zeile = lambda w: json.dumps(w, ensure_ascii=False)
    teile = []
    for name, wert in daten.items():
        if name == 'spiele':
            wert = '[\n' + ',\n'.join(json.dumps(s, ensure_ascii=False, separators=(',', ':')) for s in wert) + '\n]'
        else:
            wert = zeile(wert)
        teile.append(f'{zeile(name)}: {wert}')
    DATEI.write_text('{' + ',\n'.join(teile) + '}\n', encoding='utf-8')


def pruefen(daten):
    fehler, vorher = [], (0, 0, '')
    for s in daten['spiele']:
        saison, wett, runde, tag, heim, gegner, wir, die, _, elf = (list(s) + [0] * 5)[:10]
        name = f'{tag} gegen {gegner}'
        if len(tag) == 8:
            try:
                datetime.date(int(tag[:4]), int(tag[4:6]), int(tag[6:]))
            except ValueError:
                fehler.append(f'{name}: Datum gibt es nicht')
        if not f'{saison}07' <= tag[:6] <= f'{saison + 1}08':
            fehler.append(f'{name}: Datum passt nicht zur Saison {saison}')
        if not 0 <= wett < len(daten['wettbewerbe']):
            fehler.append(f'{name}: unbekannter Wettbewerb')
        if not re.fullmatch(RUNDEN, runde):
            fehler.append(f'{name}: unbekannte Runde „{runde}“')
        if heim not in WO.values() or min(wir, die) < 0:
            fehler.append(f'{name}: Ort oder Ergebnis stimmt nicht')
        if elf and elf[0] == elf[1]:
            fehler.append(f'{name}: Elfmeterschießen ohne Sieger')
        stelle = (saison, wett > 0, (tag + '99')[:8])
        if stelle[:2] == vorher[:2] and stelle < vorher and 'nicht gewertet' not in s:
            fehler.append(f'{name}: steht an der falschen Stelle')
        vorher = stelle
    return fehler


def eintragen(daten, a):
    datum = datetime.date.fromisoformat(a.tag)
    zahlen = lambda t: [int(z) for z in re.fullmatch(r'(\d+):(\d+)', t).groups()]
    neu = [a.saison, daten['wettbewerbe'].index(a.wettbewerb), a.runde, datum.strftime('%Y%m%d'), WO[a.wo], a.gegner, *zahlen(a.ergebnis),
           int(a.nv), zahlen(a.elf) if a.elf else 0, a.ort]
    while neu[-1] in ('', 0):
        neu.pop()
    if any(s[3] == neu[3] for s in daten['spiele']):
        sys.exit('An diesem Tag steht schon ein Spiel in der Datei.')
    ordnung = lambda s: (s[0], s[1] > 0, (s[3] + '99')[:8])
    stelle = next((i for i, s in enumerate(daten['spiele']) if ordnung(s) > ordnung(neu)), len(daten['spiele']))
    daten['spiele'].insert(stelle, neu)
    daten['stand'] = max(daten['stand'], datum.isoformat())


p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
p.add_argument('saison', type=int, nargs='?')
for feld in ('wettbewerb', 'runde', 'tag', 'wo', 'gegner', 'ergebnis'):
    p.add_argument(feld, nargs='?')
p.add_argument('--nv', action='store_true')
p.add_argument('--elf')
p.add_argument('--ort', default='')
a = p.parse_args()
daten = json.loads(DATEI.read_text(encoding='utf-8'))
if a.saison:
    if not a.ergebnis:
        p.error('Es fehlen Angaben, siehe oben.')
    eintragen(daten, a)
fehler = pruefen(daten)
if fehler:
    sys.exit('\n'.join(fehler))
if a.saison:
    schreiben(daten)
print(f"Alles richtig: {len(daten['spiele'])} Spiele, Stand {daten['stand']}")
