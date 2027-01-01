"""fotos_packen.py ZIEL : baut aus plugin/fohlendaten-fotos zwei ZIPs, weil WordPress hier nur Pakete bis 50 MB annimmt.

fohlendaten-fotos-VERSION.zip      Spieler, Spiele, Trainer, Fans
fohlendaten-stadien-VERSION.zip    Stadien

Die Fassung steht in plugin/fohlendaten-fotos/fohlendaten-fotos.php. Die Bilder selbst liegen nicht im Hauptzweig, nur fotos.json mit Urheber, Lizenz und Quelle.
"""
import json, os, re, sys, zipfile, zlib

HIER = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'plugin', 'fohlendaten-fotos')
ziel = sys.argv[1]
os.makedirs(ziel, exist_ok=True)
code = open(os.path.join(HIER, 'fohlendaten-fotos.php'), encoding='utf-8').read()
fassung = re.search(r'Version:\s+([\d.]+)', code)[1]
alle = json.load(open(os.path.join(HIER, 'fotos.json'), encoding='utf-8'))
def dateien(k):
    return [os.path.join(HIER, 'bilder', f'{k}-{e}.webp') for e in ('160', '2-160', '640', '1280') if os.path.exists(os.path.join(HIER, 'bilder', f'{k}-{e}.webp'))]


# Ein Merkmal je Foto: Es steht hinter der Adresse, ändert sich nur mit der Datei und erlaubt dem Browser, sie ein Jahr zu behalten.
for k in alle:
    alle[k]['v'] = f'{zlib.crc32(b"".join(open(d, "rb").read() for d in dateien(k))):08x}'[:6]
for name, titel, was, dabei in (
    ('fohlendaten-fotos', 'Fohlendaten Fotos', 'Spielern und Spielen', lambda f: f['art'] != 'stadion'),
    ('fohlendaten-stadien', 'Fohlendaten Stadien', 'Stadien', lambda f: f['art'] == 'stadion'),
):
    fotos = {k: f for k, f in alle.items() if dabei(f)}
    kopf = code.replace('Fohlendaten Fotos', titel).replace('Spielern, Spielen und Stadien', was)
    assert was in kopf and titel in kopf
    pfad = os.path.join(ziel, f'{name}-{fassung}.zip')
    # Die Bilder sind schon gepackt, noch einmal packen spart nichts.
    with zipfile.ZipFile(pfad, 'w', zipfile.ZIP_STORED) as z:
        z.writestr(f'{name}/{name}.php', kopf)
        z.writestr(f'{name}/fotos.json', json.dumps(fotos, ensure_ascii=False, separators=(',', ':')), zipfile.ZIP_DEFLATED)
        z.writestr(f'{name}/index.php', '<?php // Hier gibt es nichts zu sehen.\n')
        z.writestr(f'{name}/bilder/index.php', '<?php // Hier gibt es nichts zu sehen.\n')
        if name == 'fohlendaten-fotos':  # Der Bogen mit allen kleinen Porträts, siehe werkzeuge/gesichter.php
            z.write(os.path.join(HIER, 'gesichter.json'), f'{name}/gesichter.json', zipfile.ZIP_DEFLATED)
            z.write(os.path.join(HIER, 'bilder', 'gesichter.webp'), f'{name}/bilder/gesichter.webp')
        for k in fotos:
            assert any(d.endswith('-640.webp') for d in dateien(k)), k
            for d in dateien(k):
                z.write(d, f'{name}/bilder/{os.path.basename(d)}')
            for wer in fotos[k].get('k', {}):  # Klebebilder fürs Sammelalbum
                z.write(os.path.join(HIER, 'bilder', f'{wer}-k.webp'), f'{name}/bilder/{wer}-k.webp')
    mb = os.path.getsize(pfad) / 1048576
    assert mb < 50, f'{name} ist mit {mb:.0f} MB zu groß'
    print(f'{os.path.basename(pfad)}: {len(fotos)} Fotos, {mb:.1f} MB')
