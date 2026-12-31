"""Zählt nach jedem Spiel die Zahlen aller Profis selbst und schreibt daraus eine Datei für die Spielerseiten.

    python3 -I werkzeuge/spieler.py spiel kader.json spiele.json bericht.txt
    python3 -I werkzeuge/spieler.py jahre kader.json jahre.json
    python3 -I werkzeuge/spieler.py bauen kader.json spiele.json jahre.json spieler.txt

kader.json, spiele.json und jahre.json stehen im Projektordner, nicht hier.

spiel   liest einen Spielbericht: in der ersten Zeile seine Adresse, darunter der Text, wie ihn der Browser zeigt. Daraus kommen
        Aufstellung, Wechsel und Karten, die Tore kommen von OpenLigaDB. Wer das letzte Zuspiel vor einem Tor gab, steht nur in
        Sätzen. Das Skript zeigt sie und schreibt überall ein „?“ hin. Danach in spiele.json von Hand eintragen, „“ heißt: ohne Vorlage.
jahre   holt die Ligaspiele früherer Spielzeiten aus der englischen Wikipedia, einmal im Halbjahr. Was dort falsch ist, steht mit
        Begründung in kader.json unter „jahre“ und geht vor.
bauen   rechnet alles zusammen, ganz ohne Netz.

Quellen
  borussia.de  Aufstellung, Wechsel, Karten, Zuspiele aus dem Spielbericht, ein Bericht je Spiel
  OpenLigaDB   Tore mit Minute und Schützen (ODbL 1.0)
  Wikipedia    die Jahre davor (CC BY-SA 4.0)

Minuten: Wer in der 64. Minute kommt, spielt 26, der andere 64. Ein Wechsel in der 46. Minute ist die Pause, also 45 und 45. Die
Nachspielzeit zählt nicht, wer dann noch kommt, bekommt eine Minute.

Geht jemand, bleibt der Eintrag in kader.json und bekommt „bis“, den Tag des Abgangs. „danach“ ist ein ganzer Satz dazu, wohin,
„meldung“ die Adresse der Nachricht vom Verein. Die Spiele stehen weiter in spiele.json, zählen aber nur bis zu diesem Tag.

Das Skript bricht ab, statt etwas Halbes zu schreiben.
Die Datei endet auf .txt und beginnt mit einer Zeile Text: Reines JSON nimmt die Mediathek von WordPress nicht an.
"""
import json
import os
import re
import sys
import time
import unicodedata
import urllib.parse
import urllib.request

KOPF = {"User-Agent": "fussball-kadertabelle/1.0"}
GLADBACH = 87
# Name der Liga in der Wikipedia => auf der Seite. Was fehlt, meldet das Skript.
LIGEN = {
    "Bundesliga": "Bundesliga", "2. Bundesliga": "2. Bundesliga", "3. Liga": "3. Liga", "Regionalliga": "Regionalliga", "Oberliga": "Oberliga",
    "Austrian Bundesliga": "Österreich", "Eredivisie": "Niederlande", "Eerste Divisie": "Niederlande, 2. Liga", "Ligue 1": "Frankreich", "Ligue 2": "Frankreich, 2. Liga",
    "CFA": "Frankreich, 4. Liga", "Championnat National 2": "Frankreich, 4. Liga", "CFA 2": "Frankreich, 5. Liga", "Serie A": "Italien", "Belgian Pro League": "Belgien",
    "Danish Superliga": "Dänemark", "Premier League": "England", "Championship": "England, 2. Liga", "Scottish Premiership": "Schottland", "Allsvenskan": "Schweden",
    "Superettan": "Schweden, 2. Liga", "Ettan": "Schweden, 3. Liga", "Ettan Fotboll": "Schweden, 3. Liga", "Division 4": "Schweden, 6. Liga", "Eliteserien": "Norwegen", "OBOS-ligaen": "Norwegen, 2. Liga",
    "Ekstraklasa": "Polen", "II liga": "Polen, 3. Liga", "III liga": "Polen, 4. Liga", "III liga, group I": "Polen, 4. Liga", "J1 League": "Japan", "J1 (100)": "Japan", "J2 League": "Japan, 2. Liga", "J3 League": "Japan, 3. Liga",
    "Ukrainian Premier League": "Ukraine", "Czech First League": "Tschechien", "MLS": "USA", "Major League Soccer": "USA",
}
# Vereine, die auf Deutsch anders heißen.
VEREINE = {
    "Borussia Mönchengladbach": "Gladbach", "Borussia Mönchengladbach II": "Gladbach II", "1860 Munich": "1860 München", "1860 Munich II": "1860 München II", "1899 Hoffenheim": "TSG Hoffenheim", "1899 Hoffenheim II": "TSG Hoffenheim II",
    "AGF": "Aarhus", "Ajax": "Ajax Amsterdam", "Jong Ajax": "Ajax Amsterdam II", "Bayern Munich": "Bayern München", "Bayern Munich II": "Bayern München II", "Celtic": "Celtic Glasgow", "Como": "Como 1907", "Copenhagen": "FC Kopenhagen",
    "Desna Chernihiv": "Desna Tschernihiw", "FC Saarbrücken": "1. FC Saarbrücken", "Feyenoord": "Feyenoord Rotterdam", "Fiorentina": "AC Florenz", "Gent": "KAA Gent", "Legia Warsaw": "Legia Warschau", "Legia Warsaw II": "Legia Warschau II",
    "Nice": "OGC Nizza", "Nice B": "OGC Nizza II", "Nürnberg": "1. FC Nürnberg", "Nürnberg II": "1. FC Nürnberg II", "Olympic": "BK Olympic", "Rapid Vienna": "Rapid Wien", "Rheindorf Altach": "SCR Altach", "Roda JC": "Roda Kerkrade",
    "Shakhtar Donetsk": "Schachtar Donezk", "Sint-Truiden": "VV St. Truiden", "Slavia Prague": "Slavia Prag", "Sochaux B": "Sochaux II", "Saint-Étienne B": "Saint-Étienne II", "Union Berlin": "1. FC Union Berlin", "Vitesse": "Vitesse Arnheim",
}
fehler, hinweise = [], []


def laden(url):
    for versuch in range(8):
        try:
            return json.load(urllib.request.urlopen(urllib.request.Request(url, headers=KOPF), timeout=60))
        except OSError as e:
            if versuch == 7:
                raise SystemExit(f"{url}: {e}")
            # Die Wikipedia sagt, wie lange man warten soll.
            time.sleep(min(90, int((getattr(e, "headers", None) or {}).get("Retry-After") or 5 * (versuch + 1)) + 2))


def lesen(pfad, leer=None):
    if leer is not None and not os.path.exists(pfad):
        return leer
    text = open(pfad, encoding="utf-8").read()
    return json.loads(text[min(i for i in (text.find("{"), text.find("[")) if i >= 0):])


def schreiben(pfad, daten):
    with open(pfad, "w", encoding="utf-8") as datei:
        json.dump(daten, datei, ensure_ascii=False, indent=1)
        datei.write("\n")


def glatt(name):
    name = unicodedata.normalize("NFKD", name.replace("ø", "o").replace("ł", "l").replace("ß", "ss"))
    return "".join(z for z in name if not unicodedata.combining(z)).lower().strip(" .")


# ---------- Ein Spiel aus dem Bericht ----------

def namen(kader):
    """Nachname, wie er in Berichten steht => Kürzel. „auch“ sind andere Schreibweisen."""
    aus = {}
    for s in kader["spieler"] + kader.get("ausserhalb", []):
        for n in (s["name"].split(" ", 1)[1], s["name"], *s.get("auch", [])):
            if aus.setdefault(glatt(n), s["id"]) != s["id"]:
                raise SystemExit(f"„{n}“ heißen zwei. Beiden in kader.json unter „auch“ den ganzen Namen geben.")
    return aus


def aufstellung(zeile, wer):
    """„Ast – Dorn, Eiche (46. Farn) – … // Bank: …“ als Startelf, Wechsel und Bank."""
    def finde(n):
        if glatt(n) not in wer:
            raise SystemExit(f"„{n}“ steht nicht in kader.json. Ein Tippfehler im Bericht? Dann die Zeile dort verbessern und noch einmal starten.")
        return wer[glatt(n)]
    elf, bank = re.split(r"/+\s*Ban?k:", zeile.split(":", 1)[1])
    start, wechsel = [], []
    for name, minute, dazu, neu in re.findall(r"([^,–(]+?)\s*(?:\((\d+)\.(?:\+(\d+))?\s*([^)]+)\))?\s*(?:,|–|$)", re.sub(r"\s-\s|\)-\s", lambda m: m[0].replace("-", "–"), elf).strip()):
        if name.strip():
            start.append(finde(name.strip()))
            if minute:
                # „90.+2“ wird 92, wie bei den Toren. Vor der Pause bleibt es bei 45.
                wechsel.append([int(minute) + (int(dazu or 0) if minute == "90" else 0), finde(neu.strip()), start[-1]])
    if len(set(start)) != 11:
        raise SystemExit(f"{len(start)} Namen in der Startelf: {start}. Fehlt im Bericht ein Komma?")
    dabei = {w[1] for w in wechsel}
    return start, sorted(wechsel), [b for b in dict.fromkeys(finde(n.strip(" .")) for n in bank.split(",") if n.strip(" .")) if b not in dabei]


def spiel(kaderdatei, spieledatei, berichtdatei):
    kader, spiele = lesen(kaderdatei), lesen(spieledatei, [])
    wer = namen(kader)
    adresse, text = open(berichtdatei, encoding="utf-8").read().split("\n", 1)
    zeilen = text[text.index("STATISTIK"):].split("\n")
    start, wechsel, bank = aufstellung(next(z for z in zeilen if re.match(r"(Borussia|Gladbach)\s*:", z)), wer)
    # Welches Spiel das ist, sagt OpenLigaDB: das jüngste, das noch fehlt und bei dem die Torschützen passen.
    jahr = int(kader["saison"][:4])
    alle = [(m, k) for k in ("bl1", "dfb") for m in laden(f"https://api.openligadb.de/getmatchdata/{k}/{jahr}") if m["matchIsFinished"] and GLADBACH in (m["team1"]["teamId"], m["team2"]["teamId"])]
    da = {s["tag"] for s in spiele}
    offen = sorted(((m, k) for m, k in alle if m["matchDateTime"][:10] not in da), key=lambda x: x[0]["matchDateTime"])
    if not offen:
        raise SystemExit("Bei OpenLigaDB gibt es kein beendetes Spiel, das in spiele.json fehlt.")
    m, k = offen[0]
    heim = m["team1"]["teamId"] == GLADBACH
    gegner = m["team2" if heim else "team1"]
    tore, davor = [], 0
    for t in sorted(m["goals"], key=lambda t: (t["scoreTeam1"] + t["scoreTeam2"])):
        wir, sie = (t["scoreTeam1"], t["scoreTeam2"]) if heim else (t["scoreTeam2"], t["scoreTeam1"])
        unser = wir > davor
        davor = wir
        art = "Eigentor" if t["isOwnGoal"] else "Elfmeter" if t["isPenalty"] else ""
        schuetze = wer.get(glatt(re.sub(r"^\S+\s+", "", t["goalGetterName"] or "")), "?") if unser and not t["isOwnGoal"] else ""
        tore.append([t["matchMinute"], wir, sie, schuetze, "?" if schuetze and not t["isPenalty"] else "", art])
    karten = {art: [z.split(":", 1)[1] for z in zeilen if re.match(muster, z)] for art, muster in (("gelb", r"Gelbe Karten?:"), ("gelbrot", r"Gelb-Rot"), ("rot", r"Rote Karten?:"))}
    # Fehlt zwischen zwei Namen das Komma, hilft es, die Wörter einzeln anzusehen.
    treffer = lambda liste: [wer[w] for z in liste for n in map(glatt, re.split(r"[,–/()]| - ", z)) for w in ([n] if n in wer else n.split()) if w in wer]
    eintrag = {
        "tag": m["matchDateTime"][:10], "gegner": kader.get("gegner", {}).get(gegner["teamName"], gegner["teamName"]), "heim": int(heim), "pokal": int(k == "dfb"), "bericht": adresse.strip(),
        "elf": start, "wechsel": wechsel, "bank": bank, "tore": tore, "gelb": [n for n in treffer(karten["gelb"]) if n not in treffer(karten["gelbrot"])],
        "platzverweis": [[n, "?"] for n in treffer(karten["gelbrot"] + karten["rot"])],
    }
    print(f"{eintrag['tag']} gegen {eintrag['gegner']}, {len(tore)} Tore. Gelb: {eintrag['gelb']}")
    for t in tore:
        if t[4] == "?":
            print(f"\n{t[1]}:{t[2]} in der {t[0]}. Minute durch {t[3]}. Wer gab das letzte Zuspiel?")
            print("\n".join(f"   {z}" for z in text.split("\n") if re.match(rf"\s*({t[0] - 1}|{t[0]}|{t[0] + 1})\.(\+\d+)?:", z)))
    for n, _ in eintrag["platzverweis"]:
        print(f"\nPlatzverweis {n}: Die Minute steht im Bericht, in spiele.json eintragen.")
    # Im Spieler vergleichen, ob das der richtige Bericht ist: Jeder Schütze muss auf dem Platz gestanden haben.
    fremd = [t[3] for t in tore if t[3] and t[3] not in {*start, *(w[1] for w in wechsel)}]
    if fremd:
        raise SystemExit(f"{fremd} trafen laut OpenLigaDB, stehen aber nicht in der Aufstellung. Gehört der Bericht zu einem anderen Spiel?")
    schreiben(spieledatei, sorted(spiele + [eintrag], key=lambda s: s["tag"]))


# ---------- Die Jahre davor aus der Wikipedia ----------

def sauber(z):
    z = re.sub(r"\{\{(?:nowrap|small|nobr)\|([^{}]*)\}\}", r"\1", z, flags=re.I)
    z = re.sub(r"\{\{[^{}]*\}\}", "", z)
    z = re.sub(r"\[\[(?:[^\]|]*\|)?([^\]]*)\]\]", r"\1", z)
    return re.sub(r"\s+", " ", re.sub(r"'''?|<br ?/?>|</?small>|&nbsp;", " ", z)).strip()


def tafel(text):
    """Die Tabelle „Appearances and goals by club“ als Gitter. Zellen über mehrere Zeilen oder Spalten stehen in jeder davon."""
    m = re.search(r"\|\+[^\n]*Appearances and goals by club", text, re.I)
    if not m:
        return []
    t = text[text.rfind("{|", 0, m.start()):text.index("\n|}", m.start())]
    t = re.sub(r"<!--.*?-->|<ref[^>]*/>|<ref.*?</ref>", "", t, flags=re.S)
    for _ in range(4):
        t = re.sub(r"\{\{(?:efn|refn|NoteTag)[^{}]*\}\}", "", t, flags=re.S | re.I)
    gitter, offen = [], {}
    for block in re.split(r"\n\|-[^\n]*", t):
        zellen = []
        for z in block.split("\n"):
            if z[:1] in ("|", "!") and z[:2] != "|+":
                for c in re.split(r"\|\||!!" if z[0] == "!" else r"\|\|", z[1:]):
                    a = re.match(r'\s*((?:(?:rowspan|colspan|style|scope|align|class|nowrap)\s*=?\s*(?:"[^"]*"|\w+)?\s*)+)\|(?!\|)(.*)', c, re.S)
                    weit = lambda was: int((re.search(was + r'\s*=\s*"?(\d+)', a[1] if a else "") or [0, 1])[1])
                    zellen.append((sauber(a[2] if a else c), weit("rowspan"), weit("colspan")))
        if not zellen:
            continue
        zeile, spalte = [], 0
        while zellen or spalte in offen:
            if spalte in offen:
                wort, rest = offen.pop(spalte)
                zeile.append(wort)
                if rest > 1:
                    offen[spalte] = (wort, rest - 1)
                spalte += 1
                continue
            wort, tief, breit = zellen.pop(0)
            for _ in range(breit):
                zeile.append(wort)
                if tief > 1:
                    offen[spalte] = (wort, tief - 1)
                spalte += 1
        gitter.append(zeile)
    return gitter


def jahre(kaderdatei, ziel):
    kader = lesen(kaderdatei)
    leute = {s["wiki"]: s for s in kader["spieler"] if s.get("wiki")}
    antwort = laden("https://en.wikipedia.org/w/api.php?" + urllib.parse.urlencode({"action": "query", "format": "json", "formatversion": 2, "prop": "revisions", "rvprop": "content|timestamp|ids", "rvslots": "main", "maxlag": 5, "titles": "|".join(leute)}))
    seiten = {p["title"]: p["revisions"][0] for p in antwort["query"]["pages"] if not p.get("missing")}
    aus = {}
    for titel, s in leute.items():
        if titel not in seiten:
            fehler.append(f"{s['name']}: Den Artikel „{titel}“ gibt es nicht")
            continue
        zeilen, unbekannt = [], set()
        for z in tafel(seiten[titel]["slots"]["main"]["content"]):
            if len(z) < 5 or not re.fullmatch(r"\d{4}([–-]\d{2,4})?", z[1]):
                continue
            liga = LIGEN.get(z[2]) or next((LIGEN[k] for k in ("Regionalliga", "Oberliga") if z[2].startswith(k)), None)
            spiele, tore = (int(w) if w.isdigit() else 0 for w in z[3:5])
            if not liga and spiele:
                unbekannt.add(z[2])
            verein = re.sub(r"\s*\((on )?loan\)", "", z[0])
            if spiele:
                zeilen.append([re.sub(r"[–-](\d{2,4})$", lambda m: "/" + m[1][-2:], z[1]), VEREINE.get(verein, verein), liga, spiele, tore])
        if unbekannt:
            fehler.append(f"{s['name']}: unbekannte Ligen {sorted(unbekannt)}, bitte bei LIGEN eintragen")
        if not zeilen:
            hinweise.append(f"{s['name']}: keine Tabelle im Artikel")
        for k in s.get("jahre", []):
            passt = [z for z in zeilen if z[:2] == k["zeile"][:2]]
            if len(passt) != 1:
                fehler.append(f"{s['name']}: Die Korrektur {k['zeile']} trifft {len(passt)} Zeilen")
            elif passt[0] == k["zeile"]:
                hinweise.append(f"{s['name']}: Die Korrektur für {k['zeile'][0]} steht jetzt auch in der Wikipedia und kann weg")
            else:
                hinweise.append(f"{s['name']}: {passt[0]} wird {k['zeile']}, {k['warum']}")
                passt[0][:] = k["zeile"]
        aus[s["id"]] = {"artikel": titel, "fassung": seiten[titel]["revid"], "vom": seiten[titel]["timestamp"][:10], "zeilen": sorted(zeilen, key=lambda z: (z[0], z[3]), reverse=True)}
    schluss()
    schreiben(ziel, aus)


# ---------- Alles zusammen ----------

def zeiten(s):
    """Wer von wann bis wann auf dem Platz stand: Kürzel => (kam, ging, Minuten). Gekommen in der 0. heißt von Beginn an, gegangen in der 0. bis zum Schluss."""
    pause = lambda m: 45 if m == 46 else min(m, 90)
    kam, ging = dict.fromkeys(s["elf"], 0), {}
    for minute, rein, raus in s["wechsel"]:
        if raus not in kam or raus in ging or rein in kam:
            fehler.append(f"{s['tag']}: Wechsel {rein} für {raus} geht nicht auf")
        kam[rein], ging[raus] = minute, minute
    for n, minute in s["platzverweis"]:
        if n not in kam or n in ging:
            fehler.append(f"{s['tag']}: Platzverweis für {n} geht nicht auf")
        ging[n] = minute
    aus = {}
    for n, von in kam.items():
        bis = ging.get(n, 0)
        aus[n] = (von, bis, max(1, (pause(bis) if bis else 90) - pause(von)))
    voll = 990 - sum(90 - pause(m) for _, m in s["platzverweis"])
    # Wer in der Nachspielzeit kommt, bekommt eine Minute dazu, die es bei den anderen nicht gibt.
    if not 0 <= sum(z[2] for z in aus.values()) - voll <= 5:
        fehler.append(f"{s['tag']}: {sum(z[2] for z in aus.values())} Minuten statt {voll}")
    return aus


def drauf(zeit, minute):
    """War jemand beim Tor auf dem Platz? Fallen Tor und Wechsel in dieselbe Minute, zählt es für den, der vorher spielte."""
    von, bis, _ = zeit
    return (not von or von < minute) and (not bis or minute <= bis)


def bauen(kaderdatei, spieledatei, jahredatei, ziel):
    kader, spiele, frueher = lesen(kaderdatei), lesen(spieledatei), lesen(jahredatei)
    spiele = sorted((s for s in spiele if s["tag"] >= kader["beginn"]), key=lambda s: s["tag"])
    offen = [f"{s['tag']} gegen {s['gegner']}" for s in spiele if "?" in json.dumps([s["tore"], s["platzverweis"]])]
    if offen:
        raise SystemExit("In spiele.json steht noch ein Fragezeichen: " + ", ".join(offen))
    zeit = [zeiten(s) for s in spiele]
    bekannt = {s["id"] for s in kader["spieler"]} | {s["id"] for s in kader.get("ausserhalb", [])}
    partien = []
    for s, z in zip(spiele, zeit):
        stand = [t[1:3] for t in s["tore"]]
        if any(sum(b) != i + 1 for i, b in enumerate(stand)):
            fehler.append(f"{s['tag']}: Die Torfolge {stand} hat eine Lücke")
        for t in s["tore"]:
            if t[0] == 46 and any(w[0] == 46 for w in s["wechsel"]):
                hinweise.append(f"{s['tag']}: {t[1]}:{t[2]} in der 46. Minute und Wechsel zur Pause. War das Tor noch in der Nachspielzeit der ersten Hälfte, stimmt alles, sonst hier 47 eintragen")
            for n in t[3:5]:
                if n and (n not in z or not drauf(z[n], t[0])):
                    fehler.append(f"{s['tag']}: {n} stand beim {t[1]}:{t[2]} nicht auf dem Platz")
        fremd = [n for n in (*z, *s["bank"], *s["gelb"]) if n not in bekannt]
        if fremd:
            fehler.append(f"{s['tag']}: {fremd} fehlen in kader.json")
        partien.append([s["tag"], s["gegner"], s["heim"], *(stand[-1] if stand else (0, 0)), s["pokal"], s["tore"], s["bericht"]])

    aus = []
    for s in kader["spieler"]:
        n = s["id"]
        letzter = s.get("bis") or "9999"
        liga = [i for i, p in enumerate(spiele) if not p["pokal"] and p["tag"] <= letzter]
        reihe = []
        for i, p in enumerate(spiele):
            if p["tag"] > letzter or not (n in zeit[i] or n in p["bank"]):
                reihe.append(None)
            elif n in p["bank"]:
                reihe.append([0])
            else:
                von, bis, minuten = zeit[i][n]
                reihe.append([minuten, None, sum(t[3] == n for t in p["tore"]), sum(t[4] == n for t in p["tore"]), int(any(x[0] == n for x in p["platzverweis"])), von, bis])
        da = [i for i in liga if reihe[i] and reihe[i][0]]
        tore = [(t, davor) for i in da for t, davor in zip(spiele[i]["tore"], [[0, 0, 0]] + spiele[i]["tore"]) if drauf(zeit[i][n], t[0])]
        neben = {}
        for i in da:
            for m, (von, bis, _) in zeit[i].items():
                if m != n and m in {x["id"] for x in kader["spieler"]}:
                    a, b = zeit[i][n], (von, bis)
                    ende = lambda x: 45 if x[1] == 46 else min(x[1] or 90, 90)
                    anfang = lambda x: 45 if x[0] == 46 else min(x[0], 90)
                    neben[m] = neben.get(m, 0) + max(0, min(ende(a), ende(b)) - max(anfang(a), anfang(b)))
        alt = frueher.get(n, {})
        jetzt = kader["saison"]
        zeilen = [z for z in alt.get("zeilen", []) if z[:3] != [jetzt, "Gladbach", "Bundesliga"]]
        davor = [z for z in zeilen if z[2] == "Bundesliga"]
        summe = lambda k: sum(reihe[i][k] for i in da)
        gelb = sum(n in spiele[i]["gelb"] for i in liga)
        aus.append({
            **{k: s[k] for k in ("id", "name", "nr", "teil", "pos", "gruppe", "geboren", "groesse", "land", "seit", "vertrag", "quelle", "vereine", "leihe", "hinweis", "bis", "danach", "meldung") if s.get(k)},
            **({"stand": spiele[liga[-1]]["tag"], "spieltag": len(liga)} if s.get("bis") and liga else {}),
            "sp": len(da), "st": sum(not reihe[i][5] for i in da), "min": summe(0), "t": summe(2), "v": summe(3), "gelb": gelb, "rot": summe(4),
            "auf": [sum(t[1] > d[1] for t, d in tore), sum(t[2] > d[2] for t, d in tore)],
            "zunull": sum(reihe[i][0] >= 90 and not partien[i][4] for i in da),
            "neben": [[m, x] for m, x in sorted(neben.items(), key=lambda x: -x[1])[:3] if x],
            "buli": [sum(z[3] for z in davor), sum(z[4] for z in davor)],
            "wiki": alt.get("artikel", "") if zeilen else "",
            "spiele": reihe, "jahre": zeilen[:8],
        })
        # Zählt die Wikipedia in dieser Saison anders als wir, ist meist sie nur nicht auf dem neuesten Stand.
        dort = next((z for z in alt.get("zeilen", []) if z[:3] == [jetzt, "Gladbach", "Bundesliga"]), None)
        if dort and dort[3:5] != [aus[-1]["sp"], aus[-1]["t"]]:
            hinweise.append(f"{s['name']}: hier {aus[-1]['sp']} Spiele und {aus[-1]['t']} Tore, in der Wikipedia {dort[3]} und {dort[4]} (Stand {alt['vom']})")
        if len(set(reihe[i][0] for i in da)) and s["gruppe"] == "tw" and aus[-1]["auf"][1] != sum(partien[i][4] for i in da if reihe[i][0] >= 90) and all(reihe[i][0] >= 90 for i in da):
            fehler.append(f"{s['name']}: Gegentore gehen nicht auf")

    ligatore = sum(p[3] for p in partien if not p[5])
    if ligatore != sum(s["t"] for s in aus) + sum(t[5] == "Eigentor" and t[3] == "" and t[1] > d[1] for p in partien if not p[5] for t, d in zip(p[6], [[0, 0, 0]] + p[6])):
        hinweise.append(f"{ligatore} Ligatore, davon {sum(s['t'] for s in aus)} von Spielern aus dem Kader")
    schluss()
    with open(ziel, "w", encoding="utf-8") as datei:
        datei.write("Fohlendaten, Zahlen für die Spielerseiten, geschrieben von werkzeuge/spieler.py\n")
        json.dump({
            "saison": kader["saison"], "stand": [p for p in partien if not p[5]][-1][0], "spieltag": sum(not p[5] for p in partien), "quellen": ["berichte", "openligadb", "wikipedia"],
            "dazu": " ".join(k["satz"] for k in kader.get("ausserhalb", []) if k.get("satz")), "spiele": partien, "spieler": aus,
        }, datei, ensure_ascii=False, separators=(",", ":"))
    print(f"{ziel}: {os.path.getsize(ziel) // 1024} KB, {len(aus)} Spieler, {len(partien)} Spiele")


def schluss():
    for h in hinweise:
        print("Hinweis:", h)
    if fehler:
        print("\n".join("FEHLER: " + f for f in fehler))
        raise SystemExit("Nichts geschrieben.")


if __name__ == "__main__":
    was, *dateien = sys.argv[1:] or [""]
    wege = {"spiel": spiel, "jahre": jahre, "bauen": bauen}
    if was not in wege:
        raise SystemExit(__doc__)
    wege[was](*dateien)
