"""Was in den Klammern bei RSSSF verrutscht ist: Tag -> (alt, neu). Benutzt von alle_spiele.py und spielseiten.py.

Bei elf Spielen stehen Torschützen beim falschen Verein. Aufgefallen sind sie, weil dort Spieler für Gladbach treffen, die
damals beim Gegner spielten, und umgekehrt. Wo es bei Wikipedia einen Spielkasten gibt, bestätigt er die richtige Seite.
"""
KLAMMER = {
    # Falsche Minute: Der DFB nennt die 49. und 1:1 zur Pause
    19650911: ('Sturm 44', 'Sturm 49'),
    # Schützen auf der falschen Seite
    19660312: ('Rupp 81, 84, Brungs 57 - Flachenecker 19, Elfert 29, Strehl 82', 'Elfert 29, Rupp 81, 84 - Flachenecker 19, Brungs 57, Strehl 82'),
    19720506: ('Geye 10 - Netzer 40 p, Herzog 66', 'Netzer 40 - Geye 10, Herzog 66'),
    19721004: ('Geye 37, Köhnen 61 - Heynckes 22, Hesse 44 Danner 74 p', 'Heynckes 22, Danner 74 p - Geye 37, Hesse 44, Köhnen 61'),
    19790505: ('Wohlers 15 - Okudera 38', 'Okudera 38 - Wohlers 15'),
    19800322: ('Woodcock 52, Littbarski 79 - Hannes 15 p, 32', 'Hannes 15 p, 32 - Woodcock 52, Littbarski 79'),
    19850821: ('Dreßen 28, Reich 75 - Thomas 68, Mill 37, 60', 'Thomas 68, Reich 75 - Dreßen 28, Mill 37, 60'),
    19850914: ('Hochstätter 4, Stenzel 75 - Criens 45, 51, Grahammer 82 p, Bruns 84', 'Stenzel 75, Grahammer 82 p - Hochstätter 4, Criens 45, 51, Bruns 84'),
    19930410: ('Schneider 68 - Dahlin 76, Fuchs 90', 'Fuchs 90 - Schneider 68, Dahlin 76'),
    19940409: ('Fink 19, Alter 35 o, Sane 47 - Wolters 51', 'Fink 19, Sane 47, Wolters 51 - Alter 35 o'),
    19950408: ('Thom 28, Herrlich 85, Sergio 90 - Stadler 62 o', 'Thom 28, Stadler 62 o, Sergio 90 - Herrlich 85'),
    19950901: ('Dahlin 19, Reuter 53 p - Ricken 81', 'Reuter 53 p, Ricken 81 - Dahlin 19'),
    20000422: ('Tiffert 14, Asanin 27, 58, Ciric 66 - van Lent 67, 77', 'Asanin 27, 58, van Lent 67, 77 - Tiffert 14, Ciric 66'),
    # Falscher Schütze: Mit diesem Tor kommt Polster auf seine 11 Ligatore in 1998/99, so auch bei Wikipedia
    19981122: ('Wynhoff 48', 'Polster 48'),
    # Eigentor ohne Vermerk: Scherz spielte für Köln
    20030803: ('Scherz 62.', 'Scherz 62og.'),
    # Tippfehler und fehlende Trennzeichen
    19660521: ('Laumann', 'Laumen'),
    19670902: ('Ackermann 65, Meyer 83', 'Ackermann 65, Netzer 90 p'),  # Meyer 83 steht zweimal da, das vierte Tor nach Wikipedia
    19671125: ('65. 67', '65, 67'),
    19710821: ('67, Kasperski', '67 - Kasperski'),
    19710918: ('L.Müller 15, 53, Wloka 27, Wunder 59, Heynckes 70,', 'Wunder 59 - L.Müller 15, 53, Wloka 27, Heynckes 70, Le Fevre 84)'),  # letztes Tor nach Wikipedia
    19721202: ('74))', '74)'),
    19730324: ('Jensen 11, Hollmann 14, Jensen 78', 'Hollmann 14 - Jensen 11, 78'),
    19760207: ('21, Eigl', '21 - Eigl'),
    19761002: ('20, Simonsen', '20 - Simonsen'),
    19780225: ('Simonsen 38, Flohe 86', 'Flohe 86 - Simonsen 38'),
    19800315: ('83. Karger', '83, Karger'),
    19850511: ('Allofs 6, Borowka 37, Rahn 47, Allofs 65, Allofs 89', 'Borowka 37, Rahn 47 - Allofs 6, 65, 89'),
    19861108: ('J,W', 'J.W'),
    19891125: (' = ', ' - '),
    19891208: ('28, Jorginho', '28 - Jorginho'),
    19950226: ('Kirjakow 7, Kastenmaier 13 p, Bender 58 p, Kastenmaier 61, Kastenmaier 75, Dahlin 84', 'Kirjakow 7, Bender 58 p - Kastenmaier 13 p, 61, 75, Dahlin 84'),
    19950401: ('Buric 13, Wassmer 15, Dahlin 18', 'Dahlin 18 - Buric 13, Wassmer 15'),
    20020223: ('35, van', '35; van'),
}


def berichtigt(tag, klammer):
    """Die Klammer eines Gladbach-Spiels, falls nötig berichtigt. Passt der alte Text nicht mehr, bricht das Programm ab."""
    if tag not in KLAMMER or not klammer:
        return klammer
    alt, neu = KLAMMER[tag]
    if alt not in klammer:
        raise SystemExit(f'{tag}: Berichtigung passt nicht mehr zu „{klammer}“')
    return klammer.replace(alt, neu)
