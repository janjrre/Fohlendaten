"""Holt nach jedem Spieltag die Zahlen aller Profis und schreibt daraus eine Datei für die Spielerseiten.

    python3 -I werkzeuge/spieler.py kader.json arbeitsordner spieler.txt [--ohne-laden]

kader.json steht im Projektordner, nicht hier: Rückennummern, Verträge und die Nummern der Spieler bei FotMob.
Im Arbeitsordner landen die geladenen Seiten. Mit --ohne-laden rechnet das Skript mit dem, was dort schon liegt.

Quellen
  borussia.de  Einsätze, Minuten, Tore, Vorlagen, Karten, Laufstrecke, Tempo, Geburtstag, Größe, Vereine (amtliche Zählung)
  FotMob       alle anderen Werte, der Vergleich mit der Liga, Noten, jedes einzelne Spiel, die Jahre davor
Geladen werden nur Seiten, die FotMob in robots.txt freigibt, nacheinander und mit Pause.

Geht jemand, bleibt der Eintrag in kader.json und bekommt „bis“, den Tag des Abgangs. „danach“ ist ein ganzer Satz dazu, wohin,
„meldung“ die Adresse der Nachricht vom Verein.
Vorher das Skript einmal ohne „bis“ laufen lassen, damit das letzte Spiel noch dabei ist. Ab dann kommen die Zahlen
aus der vorhandenen spieler.txt, deshalb muss als Ziel immer die letzte Fassung dastehen. In einer neuen Saison rutschen
sie bei den Gegangenen in die Liste der Stationen.

Das Skript bricht ab, statt etwas Halbes zu schreiben. Weichen die Quellen voneinander ab, steht es am Ende in der Ausgabe.
Tore und Vorlagen zählen wie bei der DFL. Schreibt FotMob ein Tor jemand anderem gut, gehört das in kader.json unter
„korrekturen“, sonst meldet das Skript den Unterschied als Fehler.
Die Datei endet auf .txt und beginnt mit einer Zeile Text: Reines JSON nimmt die Mediathek von WordPress nicht an.
"""
import json
import os
import re
import sys
import time
import urllib.request
from concurrent.futures import ThreadPoolExecutor
from decimal import ROUND_HALF_UP, Decimal

GLADBACH, LIGA, POKAL = 9788, 54, 209
KOPF = {"User-Agent": "Mozilla/5.0", "Accept-Language": "de"}
VEREIN = """query getPlayerDetails($slug: String!) { players(filters: {person: {slug: {eq: $slug}}}) { shirtnumber role { name }
 person { name birthday height recent_clubs borusse_since countries { name } statistics { matchday source_updated_at season { name }
 appearances substituted_in minutes goals assists yellow_cards yellow_red_cards red_cards distance_covered_m max_speed_kmh
 gk_goals_conceded gk_clean_sheets } } } }"""

# Kurzname in der Datei => Name bei FotMob. Gleiche Kurznamen stehen in inc/spieler.php.
FELD = {
    "tor": "goals", "xg": "expected_goals", "schuss": "shots", "strafraum": "touches_opp_box",
    "vorlage": "assists", "xa": "expected_assists", "chance": "chances_created", "dribbling": "dribbles_succeeded",
    "passquote": "successful_passes_accuracy", "linie": "line_breaking_passes", "lang": "long_balls_accurate", "verlust": "dispossessed",
    "zweikampf": "duel_won_percent", "kopfball": "aerials_won_percent", "tackling": "matchstats.headers.tackles", "abgefangen": "interceptions",
    "erobert": "recoveries", "geklaert": "clearances", "ausgespielt": "dribbled_past", "foul": "fouls",
}
TOR = {
    "parade": "saves", "paradenquote": "save_percentage", "verhindert": "goals_prevented", "gegentor": "goals_conceded",
    "zunull": "clean_sheet_team_title", "hoch": "keeper_high_claim", "raus": "keeper_sweeper",
    "passquote": "successful_passes_accuracy", "lang": "long_balls_accurate", "langquote": "long_ball_succeeeded_accuracy",
}
LIGEN = {
    54: "Bundesliga", 146: "2. Bundesliga", 208: "3. Liga", 512: "Regionalliga", 38: "Österreich", 57: "Niederlande", 111: "Niederlande, 2. Liga", 53: "Frankreich", 110: "Frankreich, 2. Liga",
    55: "Italien", 40: "Belgien", 46: "Dänemark", 47: "England", 48: "England, 2. Liga", 64: "Schottland", 67: "Schweden", 168: "Schweden, 2. Liga", 169: "Schweden, 3. Liga", 196: "Polen",
    223: "Japan", 8974: "Japan, 2. Liga", 9136: "Japan, 3. Liga", 441: "Ukraine", 203: "Norwegen, 2. Liga", 122: "Tschechien", 130: "USA",
}
# Vereine, die auf Deutsch anders heißen als bei FotMob.
VEREINE = {
    "Borussia Mönchengladbach": "Gladbach", "Borussia Mönchengladbach II": "Gladbach II",
    "1860 Muenchen II": "1860 München II", "AGF": "Aarhus", "Altach": "SCR Altach", "Ajax": "Ajax Amsterdam", "Jong Ajax": "Ajax Amsterdam II", "Bochum": "VfL Bochum", "Celtic": "Celtic Glasgow", "Clermont Foot": "Clermont", "Como": "Como 1907",
    "Darmstadt": "Darmstadt 98", "FC Groningen": "Groningen", "FC Utrecht": "Utrecht", "FC Heidenheim": "1. FC Heidenheim", "FC Köln II": "1. FC Köln II", "FC København": "FC Kopenhagen", "Feyenoord": "Feyenoord Rotterdam", "Fiorentina": "AC Florenz", "Freiburg": "SC Freiburg",
    "Freiburg II": "SC Freiburg II", "Gent": "KAA Gent", "Hamarkameratene": "HamKam", "Hertha Berlin II": "Hertha BSC II", "Hoffenheim": "TSG Hoffenheim", "Hoffenheim II": "TSG Hoffenheim II", "Kaiserslautern": "1. FC Kaiserslautern", "Kaiserslautern II": "1. FC Kaiserslautern II",
    "Legia Warszawa": "Legia Warschau", "Nice": "OGC Nizza", "Nürnberg II": "1. FC Nürnberg II", "Paderborn": "SC Paderborn", "Saarbrücken": "1. FC Saarbrücken", "Shakhtar Donetsk": "Schachtar Donezk", "Slavia Prague": "Slavia Prag", "St.Truiden": "VV St. Truiden", "Union Berlin": "1. FC Union Berlin",
    "Viktoria Köln 1904": "Viktoria Köln", "Vitesse": "Vitesse Arnheim", "Elversberg": "SV Elversberg", "Desna": "Desna Tschernihiw", "Roda JC Kerkrade": "Roda Kerkrade",
}
fehler, hinweise = [], []


def laden(url, ziel, daten=None):
    anfrage = urllib.request.Request(url, daten, {**KOPF, **({"Content-Type": "application/json"} if daten else {})})
    for versuch in range(3):
        try:
            text = urllib.request.urlopen(anfrage, timeout=40).read().decode("utf-8")
            break
        except OSError as e:
            if versuch == 2:
                raise SystemExit(f"{url}: {e}")
            time.sleep(5 * (versuch + 1))
    with open(ziel, "w", encoding="utf-8") as datei:
        datei.write(text)
    time.sleep(0.8)


def fotmob(pfad):
    text = open(pfad, encoding="utf-8").read()
    treffer = re.search(r'<script id="__NEXT_DATA__" type="application/json"[^>]*>(.*?)</script>', text, re.S)
    if not treffer:
        raise SystemExit(f"{pfad}: FotMob liefert die Seite anders aus als sonst")
    return json.loads(treffer[1])["props"]["pageProps"]["data"]


def saison(name):
    """„2025/2026“ wird „2025/26“, „2024“ bleibt."""
    return re.sub(r"^(\d{4})/\d\d(\d\d)$", r"\1/\2", name)


def zahl(wert, stellen=0):
    """Rundet ab der 5 auf, wie FotMob. round() macht aus 62,5 eine 62."""
    wert = Decimal(str(wert)).quantize(Decimal(1).scaleb(-stellen), rounding=ROUND_HALF_UP)
    return float(wert) if stellen else int(wert)


def werte(daten, namen):
    """Je Wert: gesamt, je 90 Minuten, besser als so viele von hundert anderen auf dieser Position. Dazu, wie viele das sind."""
    alle, raenge = {}, set()
    for gruppe in (((daten.get("firstSeasonStats") or {}).get("statsSection") or {}).get("items") or []):
        for w in gruppe.get("items", []):
            alle.setdefault(w["localizedTitleId"], w)
            raenge |= {r for r in (w.get("percentileRank"), w.get("percentileRankPer90")) if r}
    aus = {}
    for kurz, lang in namen.items():
        w = alle.get(lang)
        if w is None:
            continue
        anteil = w.get("statFormat") == "percent"
        aus[kurz] = [zahl(w["statValue"], 2 if w.get("statFormat") == "fraction" else 1 if anteil else 0), None if anteil else zahl(w["per90"], 2), None if w.get("percentileRankPer90") is None else zahl(w["percentileRankPer90"])]
    # Die Ränge sind Brüche mit demselben Nenner: Daraus folgt, mit wie vielen anderen FotMob vergleicht.
    andere = next((n for n in range(5, 200) if raenge and all(abs(r * n / 100 - round(r * n / 100)) < 0.003 for r in raenge)), 0)
    return aus, andere


def jahre(daten, jetzt):
    """Ligaspiele je Saison und Verein, das jüngste Jahr zuerst, höchstens acht Zeilen. Die laufende Saison bei Gladbach steht schon oben auf der Seite."""
    aus = []
    for e in (((daten.get("careerHistory") or {}).get("careerItems") or {}).get("senior") or {}).get("seasonEntries") or []:
        for t in e.get("tournamentStats") or []:
            liga = LIGEN.get(t.get("leagueId"))
            spiele = int(t.get("appearances") or 0)
            if liga and spiele and not (e["seasonName"] == jetzt and e["teamId"] == GLADBACH and t["leagueId"] == LIGA):
                aus.append([saison(e["seasonName"]), VEREINE.get(e["team"], e["team"]), liga, spiele, int(t.get("goals") or 0), int(t.get("assists") or 0)])
    return sorted(aus, key=lambda z: (z[0], z[3]), reverse=True)[:8]


def gegangen(leute, ziel, kader, spiele, folge):
    """Die letzten Zahlen aller, die nicht mehr da sind, aus der vorigen Datei. Die Spiele rücken an ihre neuen Plätze."""
    if not leute:
        return []
    if not os.path.exists(ziel):
        raise SystemExit(f"{ziel} fehlt. Daraus kommen die Zahlen von {', '.join(s['name'] for s in leute)}, also die letzte Fassung dorthin legen.")
    text = open(ziel, encoding="utf-8").read()
    alt = json.loads(text[text.index("{"):])
    da = {s["id"]: s for s in alt["spieler"]}
    aus = []
    for s in leute:
        r = da.get(s["id"])
        if not r:
            fehler.append(f"{s['name']}: gegangen, steht aber nicht in {ziel}")
            continue
        r = {"stand": alt["stand"], "spieltag": alt["spieltag"], **r, "bis": s["bis"], "danach": s.get("danach", ""), "meldung": s.get("meldung", "")}
        offen = [spiele[i][0] for i in folge if r["stand"] < spiele[i][0] <= s["bis"]]
        if offen:
            hinweise.append(f"{s['name']}: Die letzten Zahlen sind vom {r['stand']}, vor dem Abgang gab es noch Spiele am {', '.join(offen)}. Steht der Name noch auf borussia.de, erst einmal ohne „bis“ laufen lassen")
        if alt["saison"] != kader["saison"]:
            if r["sp"]:
                r["jahre"] = [[alt["saison"], "Gladbach", "Bundesliga", r["sp"], r["t"], r["v"]], *r["jahre"]][:8]
            r.update(dict.fromkeys(("sp", "st", "min", "t", "v", "gelb", "rot", "km", "tempo", "andere"), 0), note=None, werte={}, hinweis="", spiele=[None] * len(folge))
        else:
            damals = {tuple(g[:2]): e for g, e in zip(alt["spiele"], r["spiele"])}
            r["spiele"] = [damals.pop(tuple(spiele[i][:2]), None) for i in folge]
            if any(damals.values()):
                fehler.append(f"{s['name']}: Einsätze ohne Spiel, {[k for k, e in damals.items() if e]}")
        aus.append(r)
    return aus


def main():
    kaderdatei, ordner, ziel = [a for a in sys.argv[1:] if not a.startswith("--")][:3]
    kader = json.load(open(kaderdatei, encoding="utf-8"))
    os.makedirs(ordner, exist_ok=True)
    heute = time.strftime("%Y-%m-%d")
    fort = [s for s in kader["spieler"] if s.get("bis") and s["bis"] <= heute]
    kader["spieler"] = [s for s in kader["spieler"] if s not in fort]
    if "--ohne-laden" not in sys.argv:
        wege = (
            lambda s: laden(f"https://www.fotmob.com/players/{s['fotmob']}/{s['id']}", f"{ordner}/f_{s['fotmob']}.html"),
            lambda s: laden("https://www.borussia.de/graphql", f"{ordner}/v_{s['id']}.json", json.dumps({"operationName": "getPlayerDetails", "variables": {"slug": s["verein"]}, "query": VEREIN}).encode()),
        )
        with ThreadPoolExecutor(2) as beide:
            list(beide.map(lambda weg: [weg(s) for s in kader["spieler"]], wege))
    seiten = {s["id"]: fotmob(f"{ordner}/f_{s['fotmob']}.html") for s in kader["spieler"]}

    # Alle Pflichtspiele dieser Saison, wie sie bei den Spielern stehen, nach Datum.
    beginn = kader["beginn"]
    spiele = {}
    for daten in seiten.values():
        for m in daten.get("recentMatches") or []:
            if m["teamId"] == GLADBACH and m["leagueId"] in (LIGA, POKAL) and m["matchDate"]["utcTime"] >= beginn:
                tore = (m["homeScore"], m["awayScore"]) if m["isHomeTeam"] else (m["awayScore"], m["homeScore"])
                spiele[m["id"]] = [m["matchDate"]["utcTime"][:10], m["opponentTeamName"], int(m["isHomeTeam"]), *tore, int(m["leagueId"] == POKAL)]
    folge = sorted(spiele, key=lambda i: spiele[i][0])
    ligaspiele = sum(1 for i in folge if not spiele[i][5])
    weg = gegangen(fort, ziel, kader, spiele, folge)

    # Elf Spieler zu je 90 Minuten, abzüglich der Zeit nach einem Platzverweis. Fehlt etwas, hat jemand gespielt, der nicht in kader.json steht.
    fremd = {k["spiel"]: k for k in kader.get("ausserhalb", [])}
    for n, i in enumerate(folge):
        dabei = [m for daten in seiten.values() for m in daten.get("recentMatches") or [] if m["id"] == i and m["minutesPlayed"]]
        fehlt = 990 - sum(m["minutesPlayed"] + (90 - m["minutesPlayed"] if m.get("redCards") else 0) for m in dabei) - fremd.get(i, {}).get("minuten", 0)
        fehlt -= sum(90 if len(e) > 4 else e[0] for e in (r["spiele"][n] for r in weg) if e)
        if abs(fehlt) > 2:
            hinweise.append(f"{spiele[i][0]} gegen {spiele[i][1]}: {fehlt} Minuten fehlen (Spiel {i}). Spielte jemand von außerhalb des Kaders? Dann gehört das in kader.json unter „ausserhalb“")

    aus, gruppen = [], {}
    for s in kader["spieler"]:
        name, daten = s["name"], seiten[s["id"]]
        liste = json.load(open(f"{ordner}/v_{s['id']}.json", encoding="utf-8"))["data"]["players"]
        verein = next((p for p in liste if p["shirtnumber"] == s["nr"]), None)
        if not verein:
            fehler.append(f"{name}: Nummer {s['nr']} steht nicht mehr auf borussia.de, dort steht {[p['shirtnumber'] for p in liste]}")
            continue
        p = verein["person"]
        amtlich = next((x for x in p["statistics"] if x["season"]["name"] == "Bundesliga " + kader["saison"]), None) or {}
        if amtlich and amtlich["matchday"] != ligaspiele:
            hinweise.append(f"{name}: borussia.de steht bei Spieltag {amtlich['matchday']}, FotMob hat {ligaspiele} Ligaspiele")
        plus = {k["spiel"]: k for k in kader.get("korrekturen", []) if k["spieler"] == s["id"]}

        # Jedes Spiel: Minuten, Note, Tore, Vorlagen, nach einem Platzverweis noch eine 1. null heißt: nicht im Kader. Null Minuten heißt: auf der Bank geblieben.
        je = {m["id"]: m for m in daten.get("recentMatches") or []}
        reihe = []
        for i in folge:
            m = je.get(i)
            k = plus.get(i, {})
            note = (m or {}).get("ratingProps") or {}
            reihe.append(None if m is None else [m["minutesPlayed"] or 0, float(note["rating"]) if m["minutesPlayed"] and note.get("rating") else None, (m["goals"] or 0) + k.get("tore", 0), (m["assists"] or 0) + k.get("vorlagen", 0), *([1] if m.get("redCards") else [])])
        liga = [r for r, i in zip(reihe, folge) if r and r[0] and not spiele[i][5]]
        if liga and not amtlich:
            hinweise.append(f"{name}: keine Zahlen auf borussia.de, es gelten die von FotMob")
            amtlich = {"appearances": len(liga), "substituted_in": len(liga) - sum(r[0] >= 90 for r in liga), "minutes": sum(r[0] for r in liga), "goals": sum(r[2] for r in liga), "assists": sum(r[3] for r in liga)}
        z = lambda k, a=amtlich: int(a.get(k) or 0)
        for was, wir, sie, weit in (("Einsätze", len(liga), z("appearances"), 0), ("Minuten", sum(r[0] for r in liga), z("minutes"), 3), ("Tore", sum(r[2] for r in liga), z("goals"), 0), ("Vorlagen", sum(r[3] for r in liga), z("assists"), 0)):
            if abs(wir - sie) > weit:
                fehler.append(f"{name}: {was} FotMob {wir}, borussia.de {sie}")
        haupt = {w["localizedTitleId"]: w["value"] for w in (daten.get("mainLeague") or {}).get("stats", [])} if (daten.get("mainLeague") or {}).get("leagueId") == LIGA and saison((daten["mainLeague"] or {}).get("season", "")) == kader["saison"] else {}
        noten = [r[1] for r in liga if r[1]]
        if haupt.get("rating") and noten and abs(haupt["rating"] - sum(noten) / len(noten)) > 0.06:
            hinweise.append(f"{name}: Note {haupt['rating']}, aus den Spielen {sum(noten) / len(noten):.2f}")
        if haupt and haupt.get("player_started_matches") is not None and haupt["player_started_matches"] != z("appearances") - z("substituted_in"):
            fehler.append(f"{name}: Startelf FotMob {haupt['player_started_matches']}, borussia.de {z('appearances') - z('substituted_in')}")

        davor = jahre(daten, kader["saison"].replace("/", "/20"))
        for x in p["statistics"]:
            jahr = x["season"]["name"].replace("Bundesliga ", "")
            da = next((j[3:] for j in davor if j[:3] == [jahr, "Gladbach", "Bundesliga"]), [0, 0, 0])
            if jahr != kader["saison"] and da != [z("appearances", x), z("goals", x), z("assists", x)]:
                fehler.append(f"{name}: {jahr} bei FotMob {da}, auf borussia.de {[z('appearances', x), z('goals', x), z('assists', x)]}")
        zahlen, andere = werte(daten, TOR if verein["role"]["name"] == "Torwart" else FELD) if haupt else ({}, 0)
        for kurz, lang, was in (("tor", "goals", "tore"), ("vorlage", "assists", "vorlagen")):
            mehr = sum(k.get(was, 0) for k in plus.values())
            if mehr and kurz in zahlen:
                # Der Rang von FotMob gilt für die falsche Zahl. Mit einem Tor mehr stimmt er erst recht, mit einem weniger nicht mehr.
                zahlen[kurz] = [z(lang), zahl(z(lang) * 90 / z("minutes"), 2), zahlen[kurz][2] if mehr > 0 else None]
        if andere:
            gruppen.setdefault(s["gruppe"], set()).add(andere)
        ende = ((daten.get("contractEnd") or {}).get("utcTime") or "")[:10]
        if ende and s["vertrag"] and ende != s["vertrag"] and not s.get("leihe"):
            hinweise.append(f"{name}: Vertrag bei FotMob bis {ende}, bei uns bis {s['vertrag']}")
        if s.get("groesse") is None and not p["height"]:
            hinweise.append(f"{name}: keine Größe auf borussia.de")
        fuss = next((i["value"]["key"] for i in daten.get("playerInformation") or [] if i.get("translationKey") == "preferred_foot" and i.get("value")), "")
        aus.append({
            "id": s["id"], "name": name, "nr": s["nr"], "teil": verein["role"]["name"], "pos": s["pos"], "gruppe": s["gruppe"],
            "geboren": p["birthday"], "groesse": p["height"] or s.get("groesse") or 0, "fuss": {"left": "links", "right": "rechts", "both": "beidfüßig"}.get(fuss, ""), "land": ", ".join(c["name"] for c in p["countries"]),
            "seit": s["seit"], "vertrag": s["vertrag"], "leihe": s.get("leihe", ""), "vereine": s.get("vereine") or [v.strip() for v in (p["recent_clubs"] or "").split(",") if v.strip()], "quelle": s.get("quelle", ""),
            "sp": z("appearances"), "st": z("appearances") - z("substituted_in"), "min": z("minutes"), "t": z("goals"), "v": z("assists"), "gelb": z("yellow_cards"), "rot": z("red_cards") + z("yellow_red_cards"),
            "note": haupt.get("rating") if len(noten) else None, "km": zahl((amtlich.get("distance_covered_m") or 0) / 1000, 1), "tempo": zahl(amtlich.get("max_speed_kmh") or 0, 1),
            **({"bis": s["bis"], "danach": s.get("danach", ""), "meldung": s.get("meldung", "")} if s.get("bis") else {}), "hinweis": " ".join(k["hinweis"] for k in plus.values() if k.get("hinweis")), "andere": andere, "werte": zahlen, "spiele": reihe, "jahre": davor,
        })
    for g, n in gruppen.items():
        if len(n) > 1:
            fehler.append(f"Gruppe {g}: FotMob vergleicht mit verschieden vielen Spielern ({sorted(n)}), jemand steht in der falschen Gruppe")
    print(f"{len(aus)} Spieler{f' und {len(weg)} gegangen' if weg else ''}, {ligaspiele} Ligaspiele, {len(folge) - ligaspiele} im Pokal, zuletzt {spiele[folge[-1]][:3]}")
    print("\n".join(["Hinweis: " + h for h in hinweise] + ["FEHLER: " + f for f in fehler]) or "Beide Quellen stimmen überein.")
    if fehler:
        raise SystemExit("Nichts geschrieben.")
    with open(ziel, "w", encoding="utf-8") as datei:
        datei.write("Fohlendaten, Zahlen für die Spielerseiten, geschrieben von werkzeuge/spieler.py\n")
        json.dump({"saison": kader["saison"], "stand": spiele[folge[-1]][0], "spieltag": ligaspiele, "dazu": " ".join(k["satz"] for k in kader.get("ausserhalb", []) if k.get("satz")), "spiele": [spiele[i] for i in folge], "spieler": aus + weg}, datei, ensure_ascii=False, separators=(",", ":"))
    print(f"{ziel}: {os.path.getsize(ziel) // 1024} KB")


main()
