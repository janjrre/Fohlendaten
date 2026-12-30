"""Baut aus den Webschriften des Themes drei feste TTF-Dateien für die Vorschaubilder (inc/teilbild.php).

Der Server zeichnet mit GD. GD kann keine variablen WOFF2-Dateien und kennt Zeichenabstände nur aus der alten kern-Tabelle,
deshalb wird sie hier aus den echten Abständen neu geschrieben.

python3 werkzeuge/schriften.py    braucht fonttools, brotli und uharfbuzz
"""
import io
import sys
from pathlib import Path

import uharfbuzz as hb
from fontTools.merge import Merger
from fontTools.ttLib import TTFont, newTable
from fontTools.ttLib.tables._k_e_r_n import KernTable_format_0
from fontTools.varLib import instancer

ORT = Path(__file__).resolve().parent.parent / 'theme/datencheck-theme/fonts'
ZEICHEN = 'ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÜabcdefghijklmnopqrstuvwxyzäöüßéèáółńśçćšžığ0123456789.,:;!?-–„“’()/&% '


def fest(datei, achsen):
    s = instancer.instantiateVariableFont(TTFont(ORT / datei), achsen)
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


if __name__ == '__main__':
    baue('titel', 'sofia-latin.woff2', 'sofia-latin-ext.woff2', {'wght': 900})
    baue('text', 'instrument-latin.woff2', 'instrument-latin-ext.woff2', {'wght': 400, 'wdth': 100})
    baue('fett', 'instrument-latin.woff2', 'instrument-latin-ext.woff2', {'wght': 700, 'wdth': 100})
    sys.exit(0)
