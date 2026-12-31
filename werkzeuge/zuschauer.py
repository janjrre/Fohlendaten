"""Zuschauer im Schnitt bei Heimspielen in der Liga, je Saison. Aus den Spielbögen in daten/spiele/, dort steht die Zahl der RSSSF.

    python3 werkzeuge/zuschauer.py theme/datencheck-theme/daten

Nur Saisons, in denen zu jedem Heimspiel eine Zahl da ist. Die drei Heimspiele, die 1978 woanders stattfanden, zählen nicht mit.
Ergebnis: daten/zuschauer.json mit Startjahr: Schnitt.
"""
import json
import os
import sys

ordner = sys.argv[1]
WOANDERS = {19780325, 19780408, 19780429}  # dieselben Tage wie DCT_AUSWEICH in inc/zu-hause.php

with open(os.path.join(ordner, "alle-spiele.json"), encoding="utf-8") as datei:
    spiele = json.load(datei)["spiele"]
aus = {}
for name in sorted(os.listdir(os.path.join(ordner, "spiele"))):
    jahr = int(name[:4])
    with open(os.path.join(ordner, "spiele", name), encoding="utf-8") as datei:
        bogen = json.load(datei)
    daheim = [abs(s[0]) for s in spiele if s[1] and jahr * 10000 + 701 <= abs(s[0]) < (jahr + 1) * 10000 + 701]
    zahlen = [bogen.get(str(tag), {}).get("z") for tag in daheim if tag not in WOANDERS]
    if zahlen and all(zahlen):
        aus[jahr] = round(sum(zahlen) / len(zahlen))
with open(os.path.join(ordner, "zuschauer.json"), "w", encoding="utf-8") as datei:
    json.dump(aus, datei, separators=(",", ":"))
print(len(aus), "Saisons,", min(aus), "bis", max(aus))
