#!/usr/bin/env python3
"""Trägt im Spielarchiv die Torschützen nach, die nur auf den Spielzetteln stehen (vor allem 1999 bis 2009), und schreibt die Nachspielzeit
der ersten Halbzeit als „45+2“ statt als 47.
Aufruf nach spielzettel.php und spielseiten.py: python3 werkzeuge/archiv_schuetzen.py theme/datencheck-theme/daten

Nachgetragen wird nur, wenn der Spielzettel so viele Gladbacher Tore kennt, wie das Ergebnis hat.
"""
import json, pathlib, re, sys

D = pathlib.Path(sys.argv[1])
archiv, zettel = (json.load(open(D / f'{n}.json')) for n in ('alle-spiele', 'zettel'))
seiten, zahl, offen = {}, [0, 0], []


def saison(tag):
    return tag // 10000 - (tag % 10000 < 701)


def torfolge(z):
    """Die Tore eines Spiels vom Spielzettel: [Minute, 1 erste Halbzeit + 2 Heimtor + 4 Eigentor + 8 Elfmeter, Name]"""
    tag, j = abs(z[0]), saison(abs(z[0]))
    if str(j) in zettel:
        return next((s[7] for s in zettel[str(j)] if s[2] == z[1] and s[3].replace('Union', 'Union Berlin').replace('Berlin Berlin', 'Berlin') == archiv['gegner'][z[2]]), None)
    if j not in seiten:
        seiten[j] = json.load(open(D / 'spiele' / f'{j}.json'))
    return seiten[j].get(str(tag) if z[0] > 0 else f'{tag // 100}{"h" if z[1] else "a"}', {}).get('t')


def text(tore):
    wer = {}
    for minute, was, name in tore:
        m = f'45+{minute - 45}' if was & 1 and minute > 45 else str(minute)
        wer.setdefault('Eigentor' if was & 4 else name, []).append(m + (' E' if was & 8 else ''))
    return '; '.join(f'{n} {", ".join(m)}' for n, m in wer.items())


for z in archiv['spiele']:
    da = z[5] if len(z) > 5 else ''
    if not z[3] or (da and not re.search(r'\d', da)):
        continue
    tore = [t for t in torfolge(z) or [] if bool(t[1] & 2) == bool(z[1])]
    if len(tore) != z[3]:
        if not da:
            offen.append((z[0], archiv['gegner'][z[2]], z[3], len(tore)))
        continue
    if not da:
        z[5:] = [text(tore)]
        zahl[0] += 1
    elif any(t[1] & 1 and t[0] > 45 for t in tore) and da == re.sub(r'45\+(\d+)', lambda m: str(45 + int(m[1])), text(tore)):
        z[5] = text(tore)
        zahl[1] += 1

if '--probe' not in sys.argv:
    (D / 'alle-spiele.json').write_text(json.dumps(archiv, ensure_ascii=False, separators=(',', ':')), 'utf-8')
print(f'{zahl[0]} Spiele nachgetragen, in {zahl[1]} die Nachspielzeit der ersten Halbzeit berichtigt, {len(offen)} ohne Torschützen', *offen)
