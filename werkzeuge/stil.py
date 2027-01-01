"""Macht aus style.css drei kleinere Dateien für die Auslieferung, ohne Kommentare und überflüssige Leerzeichen.

    python3 werkzeuge/stil.py theme/datencheck-theme/style.css ziel/stil.css

stil.css enthält alles. stil-blog.css liegt daneben und ist für Startseite, Beiträge, Rubriken und Suche, stil-blatt.css für die
rund 3.200 Seiten zu einem Gladbacher, einem Spiel, einer Saison, einem Trainer oder einem Gegner: dieselben Regeln in derselben
Reihenfolge, nur ohne die, die eine Klasse von anderen Seiten verlangen. Wer aus einer Suche auf einem Beitrag oder bei einem
Spieler landet, lädt so weniger als die Hälfte. Welche Klassen das sind, sagt werkzeuge/stil_blog.php.

Im Repo liegt nur style.css. Das Theme nimmt die kleinen Dateien, wenn es sie gibt (functions.php). Ob stil.css dasselbe
bewirkt, prüft test/stil.mjs. Ob die beiden Teile auf ihren Seiten dasselbe bewirken, prüft test/stil_blog.mjs.
"""
import json
import os
import re
import subprocess
import sys

quelle, ziel = sys.argv[1:3]
text = open(quelle, encoding="utf-8").read()

# Text in Anführungszeichen und Adressen in url() bleiben, wie sie sind.
teile = re.split(r"""("(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*'|url\([^)"']*\)|/\*.*?\*/)""", text, flags=re.S)
aus = []
for i, teil in enumerate(teile):
    if i % 2:
        aus.append("" if teil.startswith("/*") else f"\0{i}\0")
        continue
    aus.append(teil)
klein = re.sub(r"\s+", " ", "".join(aus))
klein = re.sub(r" ?([{};,]) ?", r"\1", klein)
# „eigenschaft: wert“ nur nach { oder ; oder in Klammern kürzen, nie vor dem Doppelpunkt: „a :focus“ ist etwas anderes als „a:focus“.
klein = re.sub(r": ", ":", klein)
klein = klein.replace(";}", "}")
klein = re.sub("\0(\\d+)\0", lambda m: teile[int(m[1])], klein).strip()

with open(ziel, "w", encoding="utf-8") as datei:
    datei.write("/* Fohlendaten. Lesbar steht alles in style.css. */\n" + klein + "\n")


def bloecke(css):
    """Zerlegt in (Kopf, Inhalt). Anweisungen ohne Klammern haben den Inhalt None."""
    i, tiefe, anfang, kopf, auf, text_in = 0, 0, 0, "", 0, ""
    while i < len(css):
        c = css[i]
        if text_in:
            i += c == "\\"
            text_in = "" if c == text_in else text_in
        elif c in "\"'":
            text_in = c
        elif c == "{":
            if not tiefe:
                kopf, auf = css[anfang:i], i + 1
            tiefe += 1
        elif c == "}":
            tiefe -= 1
            if not tiefe:
                yield kopf, css[auf:i]
                anfang = i + 1
        elif c == ";" and not tiefe:
            yield css[anfang:i + 1], None
            anfang = i + 1
        i += 1


def klammer_zu(text, i):
    """Stelle hinter der Klammer, die vor i aufging."""
    tiefe = 1
    while tiefe:
        tiefe += (text[i] == "(") - (text[i] == ")")
        i += 1
    return i


def zweige(auswahl):
    aus, tiefe, anfang = [], 0, 0
    for i, c in enumerate(auswahl):
        tiefe += (c in "([") - (c in ")]")
        if c == "," and not tiefe:
            aus.append(auswahl[anfang:i])
            anfang = i + 1
    return aus + [auswahl[anfang:]]


def nur_seiten(zweig, seiten):
    """Verlangt die Auswahl eine Klasse, die es im Blog nicht gibt? :not() verlangt nichts, bei :is(a, b) muss es für jeden Zweig gelten."""
    zweig = re.sub(r"\[[^\]]*\]", "", zweig)
    while m := re.search(r":(not|is|where|has)\(", zweig):
        ende = klammer_zu(zweig, m.end())
        if m[1] != "not" and all(nur_seiten(z, seiten) for z in zweige(zweig[m.end():ende - 1])):
            return True
        zweig = zweig[:m.start()] + zweig[ende:]
    return any(k in seiten for k in re.findall(r"\.([A-Za-z_][\w-]*)", zweig))


def fuer_den_blog(css, seiten):
    aus = []
    for kopf, inhalt in bloecke(css):
        if inhalt is None:
            aus.append(kopf)
        elif kopf.startswith(("@media", "@supports", "@container")):
            innen = fuer_den_blog(inhalt, seiten)
            aus.append(f"{kopf}{{{innen}}}" if innen else "")
        elif kopf.startswith("@"):
            aus.append(f"{kopf}{{{inhalt}}}")
        else:
            bleibt = [z for z in zweige(kopf) if not nur_seiten(z, seiten)]
            aus.append(f"{','.join(bleibt)}{{{inhalt}}}" if bleibt else "")
    return "".join(aus)


teile = json.loads(subprocess.check_output(["php", os.path.join(os.path.dirname(os.path.abspath(__file__)), "stil_blog.php"), os.path.dirname(os.path.abspath(quelle))]))
groessen, fehlt = [], {}
for name, was in (("blog", "Teil für den Blog"), ("blatt", "Teil für Spieler, Spielzettel und Spielzeiten")):
    k = teile[name]
    anfaenge = tuple(w for w in k["da"] if len(w) > 3 and w.endswith("-"))  # „kachel--' . $art“: jede Fortsetzung kann vorkommen
    # „children“ steht in vielen Skripten, ist bei WordPress aber auch die Klasse für Antworten auf Kommentare.
    seiten = {w for w in k["fehlt"] if not w.startswith(anfaenge)} - {"children"}
    kurz = fuer_den_blog(klein, seiten)
    with open(os.path.join(os.path.dirname(ziel), f"stil-{name}.css"), "w", encoding="utf-8") as datei:
        datei.write(f"/* Fohlendaten, {was}. Lesbar steht alles in style.css. */\n" + kurz + "\n")
    fehlt[name] = sorted(c for c in seiten if re.search(r"\." + re.escape(c) + r"(?![\w-])", klein))
    groessen.append(f"stil-{name}.css {len(kurz.encode()) // 1024} KB")
with open(os.path.join(os.path.dirname(ziel), "stil-seiten.json"), "w", encoding="utf-8") as datei:
    json.dump(fehlt, datei)  # nur für den Test
print(f"{len(text.encode()) // 1024} KB, danach {len(klein.encode()) // 1024} KB, {', '.join(groessen)}")
