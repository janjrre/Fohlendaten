#!/usr/bin/env python3
"""Überträgt die Torschützen aus dem Spielarchiv in die Tabelle aller Ligaspiele. Der letzte Schritt von saisonende.sh, weil die
Berichtigungen aus torfolgen.json erst nach spiele_ausgabe.py ins Archiv kommen.
Aufruf: liste.py theme/datencheck-theme/daten/alle-spiele.json gladbach-ligaspiele.csv
"""
import csv, json, re, sys

archiv, datei = json.load(open(sys.argv[1], encoding='utf-8')), sys.argv[2]
tore = {(abs(z[0]), z[1], archiv['gegner'][z[2]], z[3], z[4]): z[5] if len(z) > 5 else '' for z in archiv['spiele']}
with open(datei, newline='', encoding='utf-8-sig') as f:
    kopf, *zeilen = csv.reader(f, delimiter=';')
neu = 0
for z in zeilen:
    wer = tore[int(z[0].replace('-', '')), int(z[4] == 'Heim'), z[5], int(z[6]), int(z[7])]
    neu += wer != z[9]
    z[9] = wer
with open(datei, 'w', newline='', encoding='utf-8-sig') as f:
    f.writelines(';'.join(f'"{x}"' if re.search(r'[\s;"]', x) else x for x in z) + '\n' for z in [kopf, *zeilen])
print(f'{len(zeilen)} Spiele, in {neu} die Torschützen angeglichen')
