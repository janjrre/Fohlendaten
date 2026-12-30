"""Macht aus style.css die kleinere stil.css für die Auslieferung: ohne Kommentare und überflüssige Leerzeichen.

    python3 werkzeuge/stil.py quelle/style.css ziel/stil.css

Im Repo liegt nur style.css. Das Theme nimmt stil.css, wenn es sie gibt (functions.php). Ob beide dasselbe bewirken,
prüft test/stil.mjs: Der Browser liest beide Dateien und muss jede Regel gleich verstehen.
"""
import re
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
print(f"{len(text.encode()) // 1024} KB, danach {len(klein.encode()) // 1024} KB")
