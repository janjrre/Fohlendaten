# Fohlendaten

Theme und Plugin für [fohlendaten.de](https://fohlendaten.de/), einen unabhängigen Fanblog mit Datenchecks und Geschichten über Borussia Mönchengladbach. Der Blog ist nicht mit dem Verein verbunden.

| Ordner | Inhalt |
|---|---|
| `theme/datencheck-theme` | Das WordPress-Theme |
| `plugin/datencheck-werkzeuge` | Blöcke für Fazit, Quellen und Diagramme, Kommentare, Hinweisseite, Gastzugänge, Besucherzähler |
| `plugin/fohlendaten-fotos` | Freie Fotos zu Spielern, Spielen und Stadien. Hier liegen Code und Angaben, die Bilder stehen im Zweig `fotos` |
| `plugin/fohlendaten-postfach` | E-Mails in WordPress lesen und schreiben |
| `werkzeuge` | Bauen und prüfen Spieldaten, Schriften und Stildateien, siehe [WARTUNG](WARTUNG.md) |
| `test` | Baut eine Testwebsite mit erfundenen Texten und prüft sie auf vielen Geräten |

## Testen

```bash
test/aufbau.sh /tmp/website http://127.0.0.1:8099
(cd /tmp/website && php -S 127.0.0.1:8099)
npm install --prefix test playwright axe-core
BASIS=http://127.0.0.1:8099 node test/geraete.mjs chromium / /saison/
```

`test/ruhe.mjs` lädt die Seiten mit langsamer Leitung und meldet, was dabei verrutscht. Was erst mit JavaScript geht, bekommt deshalb die Klasse `mit-js` statt `hidden`: Es steht von Anfang an da, und nur ohne JavaScript nimmt `functions.php` es weg.

`test/lesbarkeit.mjs` öffnet dieselben Seiten im Kontrastmodus von Windows, mit Schrift auf 150 und 200 % und mit weiten Zeichen- und Zeilenabständen. Sie meldet Schrift und Linien, die sich dann nicht mehr abheben, und alles, was über den Rand läuft oder abgeschnitten wird.

Theme und Plugin haben eigene Tests. Sie brauchen dieselbe Testwebsite:

```bash
php test/theme.php /tmp/website
php test/plugin/bloecke.php /tmp/website
php test/plugin/newsletter.php /tmp/website
php test/plugin/newsletter-ausgabe.php /tmp/website
php test/plugin/website.php /tmp/website
php test/plugin/suche.php /tmp/website
php test/plugin/gaeste.php /tmp/website
php test/plugin/zaehler.php /tmp/website
node test/plugin/zaehler.mjs /tmp/website
```

Änderungen am Plugin laufen auf GitHub unter PHP 8.1, 8.3 und 8.4.

Das Postfach-Plugin hat einen eigenen Testaufbau mit Mailserver und erfundenen Mails, siehe [LIESMICH](plugin/fohlendaten-postfach/LIESMICH.md).

## Was GitHub von selbst macht

| Ablauf | Wann | Was |
|---|---|---|
| Schnellprüfung | jeder Push | Öffnet jede Seite der Testwebsite und sucht PHP-Meldungen, tote Verweise, Platzhalter und Tippfehler. Prüft Code, Fotonachweise und dass nichts Privates im Repository steht |
| Geräte | Push auf `neues-design` | Chrome, Firefox und Safaris WebKit in 18 Bildschirmgrößen, Android-Emulator, Bedienung, Lesbarkeit, Barrierefreiheit und Ladezeit |
| iPhone und iPad | Push auf `neues-design`: eine Auswahl, nachts alle | Safari auf simulierten iPhones und iPads |
| Ältere Browser, Plugin, Postfach, Pakete | wenn sich dort etwas ändert | Safari 15 und 16, Firefox 102, PHP 8.1 bis 8.4, fertige Pakete |
| Website | etwa alle sechs Stunden kurz, morgens gründlich | Läuft fohlendaten.de, stimmen Tabelle, Ergebnisse und Anstoßzeiten? Fehler landen unter „Issues“ |
| Rundgang Website | einmal die Woche, nachts auf Donnerstag | Liest jede Seite von fohlendaten.de und folgt jedem Link, langsam und ohne Browser. Fehler landen unter „Issues“ |
| Zahlen zum Spieltag | morgens und abends | Rechnet nach einem Spieltag alles neu und legt Bericht, CSV und Grafiken in den Zweig [`zahlen`](../../tree/zahlen) |

Welche Seiten auf Geräten geprüft werden, steht in `test/seiten.txt`. Eine neue Art von Seite kommt dort dazu, mit ` alt` dahinter auch für die älteren Browser. Alle Seiten findet die Schnellprüfung selbst.

## Lizenzen

Der Code steht unter der GPL 2.0 oder neuer. Die Schriften Sofia Sans Extra Condensed und Instrument Sans stehen unter der SIL Open Font License 1.1.

Drei Fotos liegen im Theme:

- `bilder/abend*.webp`, darin auch in `bilder/teilen.jpg` und `screenshot.png`: Käthe und Bernd Limburg, www.limburg-bernd.de, [CC BY-SA 3.0 DE](https://creativecommons.org/licenses/by-sa/3.0/de/deed.de), [Quelle](https://commons.wikimedia.org/wiki/File:Stadion_im_Borussiapark_01.JPG), verkleinert
- `bilder/nordkurve*.webp`: Clemens Vasters, [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/deed.de), [Quelle](https://commons.wikimedia.org/wiki/File:Choreografie_Nordkurve_-_Borussia_gegen_Lazio_am_14.2.2013_(8485250739).jpg), Ausschnitt
- `bilder/teilen-kull.jpg`: The Stadium Guide, [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0/deed.de), [Quelle](https://www.flickr.com/photos/stadiumguide/8649206791/), Ausschnitt mit Text

Alle weiteren Fotos stehen mit Urheber, Lizenz und Quelle in `plugin/fohlendaten-fotos/fotos.json` und auf der Website unter jedem Bild. Jedes behält seine eigene Lizenz. Alle sind verkleinert, Einträge mit `x` sind ein Ausschnitt.

Spieldaten holt das Theme bei [OpenLigaDB](https://www.openligadb.de/) ([ODbL 1.0](https://www.openligadb.de/lizenz)). `daten/spielzeiten.json` enthält die Punkte aller Bundesligisten nach jedem Spiel seit 1995/96. Die Datei beruht auf OpenLigaDB und steht deshalb ebenfalls unter der ODbL 1.0. Die Spielzeiten 1995/96 bis 2002/03 stammen von [RSSSF](https://www.rsssf.org/) (Gwidon Naskrent, Frank Ballesteros, Daniel Dalence Garcia, Ken Butler, Karel Stokkermans, Pierre Winkler, Manuel Schmidt). `daten/alle-spiele.json` enthält alle Ligaspiele Gladbachs seit 1965/66: bis 2007/08 aus RSSSF (dort auch Lars Kubusch, Roberto di Maggio und Anthony Zea), ab 2008/09 aus OpenLigaDB. `daten/spiele/` enthält zu jedem Ligaspiel bis 2008/09 und zu jedem Spiel in Pokal und Europa Torfolge, Aufstellung, Zuschauer und Schiedsrichter, soweit bekannt: aus RSSSF (Europapokal: Matthias Arnhold, Marcel Haisma, Antonio Zea), aus der englischsprachigen [Wikipedia](https://en.wikipedia.org/) ([CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/deed.de), der Artikel steht in der Datei unter `w`), aus den Saisonartikeln der [italienischsprachigen Wikipedia](https://it.wikipedia.org/) (ebenfalls CC BY-SA 4.0, in der Datei am `q` mit dem Wert `I` oder am `i` zu erkennen) und aus [transfermarkt-datasets](https://github.com/dcaribou/transfermarkt-datasets) (CC0). Die Dateien stehen deshalb ebenfalls unter CC BY-SA 4.0. In den Tests sind Vereine, Namen und Zahlen erfunden.
