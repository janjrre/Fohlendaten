"""Baut daten/elfmeter.json: alle Elfmeterschießen mit Gladbach, Schuss für Schuss.

    python3 -I werkzeuge/elfmeter.py elfmeterschiessen.csv theme/datencheck-theme/daten

Die CSV (Datum, Gegner, Ergebnis, Nummer, Team, Name, drin, wie vergeben, Reihenfolge sicher) stammt aus den Spielseiten im
DFB-Datencenter und ist von Hand erfasst. Wie ein Schuss vergeben wurde, steht dort nicht. Was andere Quellen dazu sagen,
steht unten in WIE, jeweils mit Beleg. Geprüft wird, ob die Treffer das Ergebnis aus pokal.json ergeben.
"""
import csv
import json
import sys

quelle, ziel = sys.argv[1:3]

WIE = {
    # Everton FC Heritage Society, „Spot on – The first European Cup shoot-out“
    ("19701104", "Royle"): "gehalten", ("19701104", "Laumen"): "vorbei", ("19701104", "Müller"): "gehalten",
    # Wikipedia, „DFB-Pokal 1983/84“
    ("19840531", "Matthäus"): "drüber", ("19840531", "Augenthaler"): "gehalten", ("19840531", "Ringels"): "Pfosten",
    # bayer04.de, „DFB Cup review: Werkself semi-finals“
    ("19920407", "Steffen"): "gehalten",
    # Wikipedia, „DFB-Pokal 1991/92“
    ("19920523", "Pflipsen"): "gehalten", ("19920523", "Freund"): "gehalten", ("19920523", "Fach"): "gehalten",
    # goal.com über Sven Beuckert
    ("20010206", "van Lent"): "gehalten", ("20010206", "Eberl"): "gehalten",
    # fcbayern.com, Spielbericht vom 21. März 2012
    ("20120321", "Dante"): "drüber", ("20120321", "Nordtveit"): "gehalten",
    # Sport1, Spielbericht vom 25. April 2017
    ("20170425", "Christensen"): "gehalten", ("20170425", "Sow"): "gehalten",
    # srf.ch, „Gladbachs Final-Traum geplatzt“, 25. April 2017
    ("20170425", "Varela"): "gehalten",
}
# Ein Satz zu Spielen, bei denen die Schützen mehr erzählen als das Ergebnis.
SATZ = {
    "19701104": "Es war das erste Elfmeterschießen im Europapokal der Landesmeister.",
    "19840531": "Für Lothar Matthäus war es das letzte Spiel für Gladbach. Er wechselte zu Bayern.",
    "19920407": "Uwe Kamps hielt alle vier Schüsse.",
    "19970815": "Ioan Lupescu war 1992 mit Leverkusen noch an Uwe Kamps gescheitert. Jetzt traf er für Gladbach.",
    "20130804": "Branimir Hrgota vergab den letzten Schuss.",
    "20170425": "Den letzten Schuss verwandelte Branimir Hrgota, der 2013 noch für Gladbach verschossen hatte.",
}
GANZ = ("Karl-Heinz Rummenigge", "Michael Rummenigge")  # Brüder in einem Spiel, deshalb mit Vornamen

spiele, stand = {}, {}
for z in csv.DictReader(open(quelle, encoding="utf-8"), delimiter=";"):
    tag = z["Datum"].replace("-", "")
    wir = int(z["Team"] == "Gladbach")
    s = spiele.setdefault(tag, {"ab": wir, "s": []})
    stand[tag] = [int(n) for n in z["Ergebnis Gladbach:Gegner"].split(":")]
    if z["Reihenfolge sicher"] == "nein":
        s["ab"] = None
    drin = int(z["drin"] == "ja")
    schuss = [wir, z["Name"] if z["Name"] in GANZ else z["Nachname"], drin]
    wie = z["wie vergeben"] or WIE.pop((tag, z["Nachname"]), "")
    if wie:
        assert not drin, (tag, z["Name"])
        schuss.append(wie)
    s["s"].append(schuss)
    if tag in SATZ:
        s["satz"] = SATZ[tag]
assert not WIE, f"Kein Schuss dazu: {WIE}"

pokal = json.load(open(f"{ziel}/pokal.json", encoding="utf-8"))["spiele"]
soll = {str(z[3]): z[9] for z in pokal if len(z) > 9 and z[9]}
assert soll.keys() == spiele.keys(), soll.keys() ^ spiele.keys()
for tag, s in spiele.items():
    ist = [sum(x[2] for x in s["s"] if x[0] == wer) for wer in (1, 0)]
    assert ist == stand[tag] == soll[tag], (tag, ist, stand[tag], soll[tag])
    if s["ab"] is not None:
        assert all(x[0] == (s["ab"] + i) % 2 for i, x in enumerate(s["s"])), f"{tag}: nicht abwechselnd"

with open(f"{ziel}/elfmeter.json", "w", encoding="utf-8") as datei:
    datei.write('{"quelle":"DFB-Datencenter","spiele":{\n' + ",\n".join(json.dumps(t) + ":" + json.dumps(s, ensure_ascii=False, separators=(",", ":")) for t, s in spiele.items()) + "\n}}\n")
print(len(spiele), "Elfmeterschießen,", sum(len(s["s"]) for s in spiele.values()), "Schüsse")
