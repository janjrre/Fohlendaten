"""Baut aus den variablen Schriften in werkzeuge/schriften alles, was das Theme braucht.

Web: Überschriften stehen immer in Stärke 900, nur Nebensachen darin in 500. Fließtext läuft in voller Breite,
schmale Schrift gibt es nur in engen Tabellen. Deshalb liegt jede Aufgabe in einer eigenen kleinen Datei,
und der Browser lädt nur, was auf der Seite vorkommt. Nach einer Änderung die Zahl hinter ?v= in style.css,
functions.php und inc/hinweisseite.php hochzählen.

Vorschaubilder (inc/teilbild.php): drei feste TTF-Dateien. Der Server zeichnet mit GD. GD kann keine variablen WOFF2-Dateien und kennt Zeichenabstände nur aus der alten kern-Tabelle,
deshalb wird sie hier aus den echten Abständen neu geschrieben.

python3 werkzeuge/schriften.py    braucht fonttools, brotli und uharfbuzz
"""
import io
import sys
from pathlib import Path

import uharfbuzz as hb
from fontTools import subset
from fontTools.merge import Merger
from fontTools.ttLib import TTFont, newTable
from fontTools.ttLib.tables._k_e_r_n import KernTable_format_0
from fontTools.varLib import instancer

QUELLE = Path(__file__).resolve().parent / 'schriften'
ORT = Path(__file__).resolve().parent.parent / 'theme/datencheck-theme/fonts'
ZEICHEN = 'ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÜabcdefghijklmnopqrstuvwxyzäöüßéèáółńśçćšžığ0123456789.,:;!?-–„“’()/&% '


def fest(datei, achsen):
    s = instancer.instantiateVariableFont(TTFont(QUELLE / datei), achsen)
    s.flavor = None
    return s


def abstaende(s):
    puffer = io.BytesIO()
    s.save(puffer)
    schrift = hb.Font(hb.Face(puffer.getvalue()))
    karte = s.getBestCmap()
    da = [z for z in ZEICHEN if ord(z) in karte]

    def breite(text):
        b = hb.Buffer()
        b.add_str(text)
        b.guess_segment_properties()
        hb.shape(schrift, b, {'liga': False, 'calt': False})
        return sum(p.x_advance for p in b.glyph_positions)

    allein = {z: breite(z) for z in da}
    paare = {}
    for a in da:
        for z in da:
            d = breite(a + z) - allein[a] - allein[z]
            if d:
                paare[(karte[ord(a)], karte[ord(z)])] = d
    return paare


def baue(name, haupt, dazu, achsen):
    eins, zwei = fest(haupt, achsen), fest(dazu, achsen)
    paare = abstaende(eins)
    wege = []
    for i, s in enumerate((eins, zwei)):
        for t in ('GPOS', 'GSUB', 'GDEF', 'STAT', 'avar', 'DSIG', 'meta'):
            if t in s:
                del s[t]
        wege.append(f'/tmp/schrift-{name}-{i}.ttf')
        s.save(wege[-1])
    neu = Merger().merge(wege)
    kern = newTable('kern')
    kern.version = 0
    tafel = KernTable_format_0(apple=False)
    tafel.coverage = 1
    tafel.version = 0
    tafel.kernTable = paare
    kern.kernTables = [tafel]
    neu['kern'] = kern
    neu.save(ORT / f'bild-{name}.ttf')
    print(name, len(neu.getGlyphOrder()), 'Zeichen', len(paare), 'Abstände', (ORT / f'bild-{name}.ttf').stat().st_size, 'Bytes')


def web(ziel, datei, achsen, ohne_abstaende=False):
    s = instancer.instantiateVariableFont(TTFont(QUELLE / datei), achsen)
    if ohne_abstaende:
        # In 13 Pixel großer Tabellenschrift sieht man die Abstandspaare nicht, sie wären aber die halbe Datei.
        puffer = io.BytesIO()
        s.save(puffer)
        s = TTFont(io.BytesIO(puffer.getvalue()))
        o = subset.Options()
        o.layout_features = ['ccmp', 'liga', 'locl', 'pnum', 'tnum', 'mark', 'mkmk']
        o.notdef_outline = True
        w = subset.Subsetter(o)
        w.populate(unicodes=list(s.getBestCmap()))
        w.subset(s)
    s.flavor = 'woff2'
    s.save(ORT / ziel)
    print(ziel, (QUELLE / datei).stat().st_size, '->', (ORT / ziel).stat().st_size, 'Bytes')


if __name__ == '__main__':
    web('sofia-latin.woff2', 'sofia-latin.woff2', {'wght': 900})
    web('sofia-latin-ext.woff2', 'sofia-latin-ext.woff2', {'wght': 900})
    web('sofia-leicht.woff2', 'sofia-latin.woff2', {'wght': 500})
    web('instrument-latin.woff2', 'instrument-latin.woff2', {'wdth': 100})
    web('instrument-latin-ext.woff2', 'instrument-latin-ext.woff2', {'wdth': 100})
    web('instrument-latin-kursiv.woff2', 'instrument-latin-kursiv.woff2', {'wdth': 100})
    web('instrument-schmal.woff2', 'instrument-latin.woff2', {'wdth': (75, 99, 99)}, True)
    web('instrument-schmal-ext.woff2', 'instrument-latin-ext.woff2', {'wdth': (75, 99, 99)}, True)
    baue('titel', 'sofia-latin.woff2', 'sofia-latin-ext.woff2', {'wght': 900})
    baue('text', 'instrument-latin.woff2', 'instrument-latin-ext.woff2', {'wght': 400, 'wdth': 100})
    baue('fett', 'instrument-latin.woff2', 'instrument-latin-ext.woff2', {'wght': 700, 'wdth': 100})
    sys.exit(0)
