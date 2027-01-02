"""Zuschauer bei Gladbachs Ligaspielen seit 1965: je Spiel und im Schnitt der Heimspiele je Saison.

    python3 werkzeuge/zuschauer.py theme/datencheck-theme/daten [ordner]

Bis 2008/09 stehen die Zahlen der RSSSF in den Spielbögen in daten/spiele/. Danach kommt die Summe aller Heimspiele aus der Zuschauertabelle im
Artikel der deutschen Wikipedia zur jeweiligen Bundesliga-Saison (SUMMEN), die Spiele einzeln aus den Saisonseiten der englischen Wikipedia und aus
OpenLigaDB, soweit sie dort stehen. Dafür braucht es einen Ordner mit ab.json (JJJJMMTT: Saison, Heim, Gegner, Wikipedia, OpenLigaDB). Fehlt er,
bleiben die Spiele ab 2009 so, wie sie in zuschauer-spiele.json stehen.

Jeden Sommer: Summe und ausverkaufte Spiele der fertigen Saison in SUMMEN eintragen und das Werkzeug laufen lassen.
Die drei Heimspiele, die 1978 woanders stattfanden, zählen im Schnitt nicht mit.
Ergebnis: daten/zuschauer.json mit Startjahr: Schnitt, daten/zuschauer-spiele.json mit spiele (Tag: Zahl), ol (Tage aus OpenLigaDB) und voll (Startjahr: ausverkaufte Heimspiele).
"""
import json
import os
import sys

ordner = sys.argv[1]
WOANDERS = {19780325, 19780408, 19780429}  # dieselben Tage wie DCT_AUSWEICH in inc/zu-hause.php
# Startjahr: Zuschauer bei allen 17 Heimspielen, davon ausverkauft (None: nicht angegeben)
SUMMEN = {
    2009: (788983, 4), 2010: (768207, 2), 2011: (881376, 4), 2012: (845266, 3), 2013: (887972, 6), 2014: (861218, 6), 2015: (877259, 6),
    2016: (869871, 7), 2017: (866755, 5), 2018: (844360, 5), 2019: (613479, 3), 2020: (10683, None), 2021: (451160, 1), 2022: (891440, 5),
    2023: (873310, 5), 2024: (902758, 5), 2025: (868649, 5),
}


def lies(name):
    with open(os.path.join(ordner, name), encoding="utf-8") as datei:
        return json.load(datei)


def schreib(name, was):
    with open(os.path.join(ordner, name), "w", encoding="utf-8") as datei:
        json.dump(was, datei, separators=(",", ":"))


alle = lies("alle-spiele.json")["spiele"]
spiele, schnitt = {}, {}
for name in sorted(os.listdir(os.path.join(ordner, "spiele"))):
    jahr = int(name[:4])
    if jahr > 2008:
        continue
    bogen = lies(os.path.join("spiele", name))
    tage = [(abs(s[0]), s[1]) for s in alle if jahr * 10000 + 701 <= abs(s[0]) < (jahr + 1) * 10000 + 701]
    for tag, _ in tage:
        if bogen.get(str(tag), {}).get("z"):
            spiele[tag] = bogen[str(tag)]["z"]
    zahlen = [spiele.get(tag) for tag, heim in tage if heim and tag not in WOANDERS]
    if zahlen and all(zahlen):
        schnitt[jahr] = round(sum(zahlen) / len(zahlen))
for jahr, (summe, _) in SUMMEN.items():
    schnitt[jahr] = round(summe / 17)

ol = []
if len(sys.argv) > 2:
    with open(os.path.join(sys.argv[2], "ab.json"), encoding="utf-8") as datei:
        neu = json.load(datei)
    for tag, (jahr, heim, gegner, wiki, liga) in sorted(neu.items()):
        # Beide Quellen nennen etwas und liegen auseinander: Eine krumme Zahl schlägt eine runde, sonst bleibt das Spiel ohne Zahl.
        streit = wiki and liga and abs(wiki - liga) > max(300, .02 * liga)
        if streit and not (wiki % 500 and liga % 500 == 0):
            print("offen:", tag, gegner, wiki, liga)
        elif wiki or liga:
            spiele[int(tag)] = wiki or liga
            ol += [] if wiki else [int(tag)]
else:
    alt = lies("zuschauer-spiele.json")
    spiele.update({int(t): n for t, n in alt["spiele"].items() if int(t) > 20090701})
    ol = alt["ol"]
schreib("zuschauer.json", schnitt)
schreib("zuschauer-spiele.json", {"spiele": spiele, "ol": ol, "voll": {j: v for j, (_, v) in SUMMEN.items() if v is not None}})
print(len(schnitt), "Saisons,", min(schnitt), "bis", max(schnitt), "und", len(spiele), "Spiele, davon", len(ol), "aus OpenLigaDB")
