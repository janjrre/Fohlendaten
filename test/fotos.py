"""Prüft die Angaben zum Fotolager: Lizenz, Urheber, Quelle, Bildtexte und ob jede Bilddatei da ist und zu ihren Maßen passt.

Aufruf: python3 -I test/fotos.py [Ordner mit den Bildern, zum Beispiel ein Auszug aus dem Zweig „fotos“]
Ob ein Foto auf der richtigen Seite steht, prüft test/theme.php, ob es auf der Website lädt, test/rundgang.mjs.
"""
import json, os, re, sys, unicodedata
from datetime import date

HIER = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
lies = lambda *p: json.load(open(os.path.join(HIER, *p), encoding='utf-8'))
fotos = lies('plugin', 'fohlendaten-fotos', 'fotos.json')
leute = lies('theme', 'datencheck-theme', 'daten', 'gladbacher.json')['leute']
stadien = lies('theme', 'datencheck-theme', 'daten', 'stadien.json')
lager = open(os.path.join(HIER, 'theme', 'datencheck-theme', 'inc', 'lager.php'), encoding='utf-8').read()
LIZENZEN = set(re.findall(r"^\t'([^']+)'\s*=>", lager.split('DCT_LAGER_LIZENZEN', 1)[1].split(');', 1)[0], re.M)) | {'gemeinfrei', 'zur freien Nutzung'}
BILDER = sys.argv[1] if len(sys.argv) > 1 else ''
fehler, orte = [], set()

def sammle(x):
    if isinstance(x, str):
        orte.add(x)
    for y in x.values() if isinstance(x, dict) else x if isinstance(x, list) else ():
        sammle(y)
sammle(stadien)

def masse(pfad):
    """Breite und Höhe aus dem Kopf einer WebP-Datei."""
    k = open(pfad, 'rb').read(30)
    if k[:4] != b'RIFF' or k[8:12] != b'WEBP':
        return None
    if k[12:16] == b'VP8X':
        return 1 + int.from_bytes(k[24:27], 'little'), 1 + int.from_bytes(k[27:30], 'little')
    if k[12:16] == b'VP8L':
        z = int.from_bytes(k[21:25], 'little')
        return (z & 0x3FFF) + 1, (z >> 14 & 0x3FFF) + 1
    return int.from_bytes(k[26:28], 'little') & 0x3FFF, int.from_bytes(k[28:30], 'little') & 0x3FFF

quellen = {}
for id, f in fotos.items():
    melde = lambda was: fehler.append(f'{id}: {was}')
    if not re.fullmatch(r'[a-z0-9]+(-[a-z0-9]+)*', id):
        melde('Kürzel nur aus Kleinbuchstaben, Ziffern und Strichen')
    for feld, name in (('t', 'Bildzeile'), ('a', 'Bildbeschreibung'), ('u', 'Urheber'), ('l', 'Lizenz'), ('q', 'Quelle')):
        wert = f.get(feld, '')
        if not isinstance(wert, str) or not wert.strip():
            melde(f'{name} fehlt')
            continue
        if wert != unicodedata.normalize('NFC', wert) or wert != wert.strip() or re.search(r'\s[,.;:]|\s\s|<|&\w+;', wert):
            melde(f'{name} mit Leerzeichen vor dem Komma, doppelten Leerzeichen oder HTML')
    if f.get('l') and f['l'] not in LIZENZEN:
        melde(f'Lizenz „{f["l"]}“ kennt das Theme nicht')
    if not str(f.get('q', '')).startswith('https://'):
        melde('Quelle ohne https')
    if str(f.get('t', '')).endswith('.'):
        melde('Bildzeile endet mit Punkt, den setzt das Theme')
    if f.get('a') and f.get('a') == f.get('t'):
        melde('Bildbeschreibung wiederholt nur die Bildzeile')
    if f.get('art', 'spieler') not in ('spieler', 'spiel', 'stadion', 'fans', 'trainer', 'frauen'):
        melde(f'unbekannte Art „{f["art"]}“')
    tag = str(f.get('tag', ''))
    if tag:
        try:
            teile = [int(x) for x in tag.split('-')]
            assert re.fullmatch(r'\d{4}(-\d\d){0,2}', tag) and 1890 < teile[0]
            if date(*(teile + [1, 1])[:3]) > date.today():
                melde('Tag liegt in der Zukunft')
        except (AssertionError, ValueError):
            melde(f'Tag „{tag}“ gibt es nicht')
    # Ein gemeinfreies Foto braucht bei bekanntem Urheber nichts weiter, alle anderen eine Seite mit dem Original.
    for wer in f.get('wer', []):
        if wer not in leute:
            melde(f'„{wer}“ steht nicht in gladbacher.json')
    if f.get('wo') and f['wo'] not in orte:
        melde(f'Stadion „{f["wo"]}“ steht nicht in stadien.json')
    quellen.setdefault(f.get('q'), []).append(id)
    if BILDER:
        erwartet = {'640': True, '1280': f.get('b', 0) > 640, '160': bool(f.get('g')), '2-160': bool(f.get('g2'))}
        for endung, muss in erwartet.items():
            pfad = os.path.join(BILDER, f'{id}-{endung}.webp')
            if not os.path.exists(pfad):
                if muss:
                    melde(f'Datei -{endung}.webp fehlt')
                continue
            if not muss and endung.endswith('160'):
                melde('Porträt liegt da, aber „g“ oder „g2“ fehlt in fotos.json')
            m = masse(pfad)
            if not m:
                melde(f'-{endung}.webp ist kein WebP')
            elif endung == ('1280' if f.get('b', 0) > 640 else '640') and m != (f['b'], f['h']):
                melde(f'-{endung}.webp ist {m[0]} mal {m[1]}, in fotos.json steht {f["b"]} mal {f["h"]}')
            elif endung.endswith('160') and m != (160, 160):
                melde(f'Porträt ist {m[0]} mal {m[1]} statt 160 mal 160')
            elif not endung.endswith('160') and abs(m[0] / m[1] - f['b'] / f['h']) > .02:
                melde(f'-{endung}.webp hat ein anderes Seitenverhältnis')
            if os.path.getsize(pfad) > 600_000:
                melde(f'-{endung}.webp ist mit {os.path.getsize(pfad) // 1000} KB sehr groß')

# Klebebilder fürs Sammelalbum: eins je Spieler, im Hochformat, und jede Datei gehört zu einem Eintrag.
kleben = {}
for id, f in fotos.items():
    for wer, v in f.get('k', {}).items():
        if wer in kleben:
            fehler.append(f'{id}: „{wer}“ hat schon ein Klebebild aus {kleben[wer]}')
        kleben[wer] = id
        if wer not in f.get('wer', []) or not re.fullmatch(r'[0-9a-f]{4}', v):
            fehler.append(f'{id}: Klebebild „{wer}“ gehört nicht auf dieses Foto oder hat keine Prüfziffer')
        if BILDER:
            pfad = os.path.join(BILDER, f'{wer}-k.webp')
            m = masse(pfad) if os.path.exists(pfad) else None
            if not m or abs(m[0] / m[1] - .75) > .02 or m[0] < 120:
                fehler.append(f'{wer}-k.webp fehlt oder ist kein Hochformat drei zu vier: {m}')
if BILDER:
    fehler += [f'{n} steht nicht in fotos.json' for n in sorted(os.listdir(BILDER)) if n.endswith('-k.webp') and n[:-7] not in kleben]

# Der Gesichterbogen für die Seite „Geburtstag“: jeder mit Geburtstag und Porträt ist drauf, und das Bild hat die passende Größe.
bogen = lies('plugin', 'fohlendaten-fotos', 'gesichter.json')
mit = {f['g'] if isinstance(f['g'], str) else (f.get('wer') or [''])[0] for f in fotos.values() if f.get('g')} | {f['g2'] for f in fotos.values() if f.get('g2')}
fehlt = {w for w in mit if len(leute.get(w, {}).get('g', '')) == 10} ^ {w for w in bogen['wer'] if not w.startswith('t:')}
if fehlt:
    fehler.append('Gesichterbogen veraltet, bitte werkzeuge/gesichter.php laufen lassen: ' + ', '.join(sorted(fehlt)[:8]))
if BILDER:
    m = masse(os.path.join(BILDER, 'gesichter.webp'))
    if not m or m[0] % bogen['spalten'] or m[1] != m[0] // bogen['spalten'] * -(-len(bogen['wer']) // bogen['spalten']):
        fehler.append(f'gesichter.webp passt mit {m} nicht zu {len(bogen["wer"])} Gesichtern')

print(f'{len(fotos)} Fotos, {len(quellen)} Quellen, {len(kleben)} Klebebilder' + (f', Bilder in {BILDER}' if BILDER else ', ohne Bilddateien'))
print('\n'.join('FEHLER ' + x for x in fehler) or 'Alle Angaben stimmen')
sys.exit(bool(fehler))
