# Wartung

Für alle, die am Theme weiterarbeiten. Was die einzelnen Dateien tun, steht oben in jeder Datei.

## Neue Fassung

1. Version in `style.css` und in `functions.php` (`DCT_VERSION`) hochzählen. Sie steht hinter jeder Adresse von Stil und Skript, denn der Server lässt Dateien mit `?` ein Jahr lang im Browser liegen. Bilder und Schriften haben eine eigene Zahl (`?v=`).
2. Prüfungen aus der [README](README.md) laufen lassen. Bei jedem Push laufen sie auch auf GitHub, dazu Safari 15 und 16, Firefox 102 und iPhones mit iOS 16 bis 18.
3. Das Paket baut GitHub unter „Pakete“. Von Hand: `python3 werkzeuge/stil.py theme/datencheck-theme/style.css theme/datencheck-theme/stil.css`, `stil-seiten.json` löschen, Ordner packen.

Geschrieben wird nur `style.css`. Daraus entstehen `stil.css` für die eigenen Seiten, `stil-blog.css` für Startseite, Beiträge und Rubriken und `stil-blatt.css` für die Blätter im Archiv: einzelne Gladbacher, Spiele, Spielzeiten, Trainer, Duelle und Schiedsrichter. Fehlen sie, nimmt das Theme `style.css`. Kommt eine neue Art Blatt dazu, gehört sie in `dct_ist_blatt()` (functions.php) und in die Liste in `werkzeuge/stil_blog.php`. Ob etwas fehlt, prüft `test/stil_blog.mjs`, für die Blätter mit `TEIL=blatt`.

## Gestaltung

- **Farben:** Grün heißt Gladbach oder gut für Gladbach, Schwarz heißt Gegner oder Gegentor, Grau heißt Remis oder Vergleich. Auf dunklem Grund gelten `--gruen-hell`, `--d-remis` und `--d-nieder`. Farbe steht nie allein, daneben steht immer ein Wort oder eine Zahl.
- **Schrift:** nur die Stufen `--t1` bis `--t4` und `--g1` bis `--g9`. Die Titelschrift gibt es in 900 und 500, mehr liegt nicht im Theme.
- **Fotos:** nur mit freier Lizenz, unverändert bis auf den Ausschnitt, immer mit Jahr und Anlass in der Unterschrift und vollem Nachweis in der Beschriftung. Die Größe kommt aus `dct_foto_sizes( $form )`.
- **Speicher im Browser:** nur „Deine Spiele“ (`fd-spiele`), das Rätsel (`fd-raetsel`) und das Tippspiel (`fd-tipps`). Wer etwas Neues speichert, ändert zuerst die Datenschutzerklärung.
- **Alte Browser:** `cqw`, `:has()` und Raster in Überschriften brauchen Ersatz, die Blöcke stehen am Ende von `style.css`. Listen von Selektoren mit `:has()` fallen in Firefox bis 120 ganz aus.
- **Stadionheft:** `/stadionheft/` füllt sich vor jedem Spiel selbst. Jedes Maß hängt an `--e`, gedruckt ist das ein Millimeter. Das Blatt liegt hochkant, weil Safari das Querformat aus dem CSS nicht kennt. Was dazukommt, muss auf 74 mal 105 Millimeter passen, `test/verhalten.mjs` (`HEFT`) misst das nach.
- **Fotos auf Spielseiten:** Steht der genaue Tag eines Spiels im Titel eines Fotos in der Mediathek („… am 9. Januar 2027“) und ist das Foto in einem Beitrag zu sehen, erscheint es von selbst auf der Seite dieses Spiels.
- **Torjäger:** `/torjaeger/` zählt aus den Spielzetteln, nach dem Abpfiff von selbst. Trifft ein Neuer, steht er zuerst nur mit Nachnamen da: Vorname in `DCT_VORNAMEN` (`inc/torjaeger.php`) ergänzen. Kommt ein zweiter Spieler mit einem Nachnamen, den es schon gibt, gehört er in `DCT_NAMENSVETTERN`. Ab dem zehnten Bundesligator steht auf seiner Seite (`/gladbacher/vorname-nachname/`, im aktuellen Kader `/spieler/…/`) jedes Tor im Bild (`inc/torseite.php`). Die früheren Adressen unter `/torjaeger/` leiten dorthin weiter.
- **Gladbacher:** `/gladbacher/` und die Seite jedes Einzelnen kommen aus `daten/gladbacher.json`. Die Datei baut `werkzeuge/gladbacher.py` aus Wikidata und `werkzeuge/gladbacher-geprueft.json`, die geprüften Angaben gewinnen immer. Die Geschichten stehen nicht im Repository, sondern als JSON in WordPress, im Feld `fd_gladbacher` der Seite. Wer im aktuellen Kader steht, behält seine Seite unter `/spieler/`, die Geschichte erscheint dort. Verlässt jemand den Verein, zuerst sein Ende in `gladbacher-geprueft.json` eintragen (`zeit`), dann neu bauen. Welche Seiten zu Google dürfen, entscheidet `dct_gladbacher_im_index()`: wer eine Geschichte hat, zehn Bundesligatore oder hundert Ligaspiele. Ein Foto steht dort, wenn der volle Name im Titel und im Alternativtext eines Bildes der Mediathek vorkommt.
- **Nationalspieler:** `/nationalspieler/` und die Zeile „Länderspiele“ im Steckbrief kommen aus `werkzeuge/nationalelf.json`: je Gladbacher Land, Spiele, Tore, erstes und letztes Jahr (`null` heißt: spielt noch), dazu `h` für die Einsätze für Deutschland in seiner Gladbacher Zeit. Gezählt sind sie nach den Aufstellungen bei RSSSF, als Wechseltag gilt der 1. Juli. Nach jeder Länderspielpause die Zeilen mit `null` mit Wikipedia abgleichen, `werkzeuge/gladbacher.py bauen` laufen lassen und den Stand in `page-nationalspieler.php` ändern. Die beiden Mannschaften auf dem Feld stehen in `DCT_NATION_ELF`, `test/theme.php` meldet, wenn jemand auf seiner Position vorbeizieht.
- **Ausgerechnet:** `/ausgerechnet/` zählt die Ligatore gegen Gladbach, die frühere oder spätere Gladbacher schossen. Die Tore stehen in `gladbacher.json` unter `gg` und kommen beim Saisonende mit. In der laufenden Saison erkennt die Seite einen Torschützen am Nachnamen, am ersten Buchstaben und am Verein, für den er traf. Von Hand ergänzt werden nur zwei Listen oben in `inc/ausgerechnet.php`: wer gleich beim ersten Wiedersehen in der Liga traf (`DCT_AUSGER_SOFORT`) und wer ab der 84. Minute das Siegtor oder den letzten Ausgleich schoss (`DCT_AUSGER_SPAET`). `test/theme.php` rechnet beide Listen nach. Die drei Texte oben auf der Seite nennen den Sommer 2026, sie im Sommer 2027 ansehen.
- **Über wie viele Ecken:** `/ueber-ecken/` verbindet zwei Gladbacher über Männer, die in derselben Spielzeit im Kader standen (`j` in `gladbacher.json`). `inc/ecken.php` und `js/ecken.js` rechnen dasselbe. Oben in `inc/ecken.php` stehen fest: wer die meisten Mitspieler hatte (`DCT_ECKEN_MITTE`), wo die längste Kette beginnt (`DCT_ECKEN_ERSTER`) und die Paare zum Ausprobieren. Stimmt davon im neuen Jahr etwas nicht mehr, meldet es `test/theme.php`.
- **Kalender:** `/kalender/` und die 366 Tage dahinter (`/kalender/31-oktober/`) baut `inc/tage.php` aus allen Spielen, Geburtstagen, Trainern und den Fotos mit genauem Datum. Neue Spiele kommen von allein dazu. Von Hand stehen dort nur die Titel (`DCT_TAGE_TITEL`) und ein paar Daten aus der Zeit vor der Bundesliga.
- **Titelrennen:** `/titelrennen/` zeigt acht abgeschlossene Saisons aus `daten/titelrennen.json`, gebaut von `werkzeuge/titelrennen.py`. `inc/titelrennen.php` und `js/titelrennen.js` rechnen dasselbe. Im Sommer ist nichts zu tun, die Liste „ganz oben“ nimmt neue Saisons von allein auf. Spielt Gladbach wieder um die Meisterschaft, kommt das Jahr in `JAHRE` im Werkzeug und eine Geschichte in `dct_rennen_geschichten()`.
- **Ewige Tabelle:** `/ewige-tabelle/` (`inc/ewig.php`, `js/ewig.js`) zählt alle Abschlusstabellen aus `daten/tabellen.json` zusammen, dazu die fünf Spielzeiten ohne Gladbach aus `daten/ewig.json` (gebaut von `werkzeuge/ewig.py`) und die laufende Saison. Nach dem Saisonende kommt das neue Jahr mit `tabellen.json` von allein dazu. Spielt Gladbach in der 2. Liga, fehlt dort die Bundesliga: Dann muss ihre Abschlusstabelle jedes Jahr in `daten/ewig.json`. Ein Punktabzug gehört in `DCT_EWIG_ABZUG`.
- **Wie ging das aus?:** `/wie-ging-das-aus/` (`inc/ausgang.php`, `js/ausgang.js`) nimmt Minute und Spielstand aus allen Ligaspielen und wächst mit jedem Spieltag von allein. Nur der Pfostenbruch vom 3. April 1971 fehlt, weil das Spiel nicht zu Ende ging. Auch der Satz zur Pause auf den Spielseiten und die Zeile „In der Liga zur Pause 1:0 …“ während eines Ligaspiels kommen von dort. Die Zeile erscheint ab 20 Spielen mit demselben Stand, die Zahlen dafür merkt sich `dct_ausgang_kurz()` in fünf Minuten großen Schritten.
- **Volle Hütte:** `/zuschauer/` (`inc/zuschauer.php`, `js/zuschauer.js`) zeigt den Zuschauerschnitt jeder abgeschlossenen Saison, auch „Zu Hause“ nutzt die Zahlen. Jeden Sommer kommen Summe und ausverkaufte Spiele der fertigen Saison aus der Zuschauertabelle der deutschen Wikipedia in `SUMMEN` in `werkzeuge/zuschauer.py`, danach das Werkzeug laufen lassen. Die Zuschauer einzelner Spiele stehen in `daten/zuschauer-spiele.json`, ab 2009/10 nur, soweit Wikipedia oder OpenLigaDB sie nennen.
- **Wo stand Gladbach?:** `/wo-stand-gladbach/` (`inc/wo-stand.php`, `js/wo-stand.js`) rechnet nach jedem Ligaspiel von allein weiter, auch der Vergleich mit früheren Jahren. Zu den weitesten Wegen durch die Tabelle stehen kurze Sätze in `dct_wostand_warum()`. Kommt im Sommer eine neue Saison unter die ersten vier, fehlt ihr Satz, bis jemand ihn schreibt.
- **Archiv:** `/archiv/` ist in sechs Fächer geteilt (`dct_regale()` in `inc/stoebern.php`). Eine neue Seite gehört in genau ein Fach, ihre Zeile in `dct_werkzeug_fund()` ist höchstens 60 Zeichen lang und endet ohne Punkt. Die Fotos neben den Spielen stehen in `DCT_FACH_SPIELE`, jeden Tag ist ein anderes dran.
- **Heißt einer wie du?:** `/vornamen/` (`inc/vornamen.php`, `js/vornamen.js`) zählt neue Spieler von allein mit. Welche Namen zusammengehören, steht in `DCT_VORNAMEN_SIPPEN`; dort nur Formen eintragen, bei denen die Herkunft unstrittig ist. Die Spielerinnen mit belegten Jahren stehen in `DCT_VORNAMEN_FRAUEN`. Kommt auf `/frauen/` eine neue dazu, gehört sie auch dort hinein. Rufnamen wie Olli oder Kalle stehen in `DCT_VORNAMEN_RUFNAMEN`. Der getippte Name darf den Browser nie verlassen, auch nicht über einzelne Bildanfragen.
- **Samstag, halb vier:** `/anstosszeiten/` (`inc/anstoss.php`, `js/anstoss.js`) sortiert jedes Ligaspiel von allein nach Wochentag und Uhrzeit ein. Erfindet die Liga eine neue Anstoßzeit, fällt sie in die Zeile, deren Grenze in `DCT_ANSTOSS_ZEITEN` als Nächstes kommt; dort bei Bedarf eine Zeile ergänzen. Die vier Gegner in `DCT_ANSTOSS_GROSSE` sind die, die seit 2009 am häufigsten unter den ersten vier landeten. Ändert sich das, schlägt `test/theme.php` an. Die Geschichten zu den sieben Wochentagen stehen in `dct_anstoss_wochentage()`.
- **Gladbachs Orte:** `/orte/` (`inc/orte.php`, `js/orte.js`) zeigt zehn Orte auf einem Stadtplan. Den Plan zeichnet `werkzeuge/orte.py` aus Daten von OpenStreetMap, der Nachweis darunter muss bleiben. Ein neuer Ort braucht seine Lage, den Platz für das Namensschild (`schild`, in Tausendsteln der Kartenbreite) und eine Quelle unten auf der Seite. Bei Privathäusern steht nur die Straße, der Punkt ist ungefähr gesetzt. Die Zahl der Ligaspiele an beiden Stadien rechnet die Seite selbst aus.
- **Die ersten 50 Jahre:** `/die-ersten-50-jahre/` (`inc/fruehzeit.php`, `js/fruehzeit.js`) zeigt 23 ganze Tabellen von 1909 bis 1936 aus `daten/fruehzeit.json` (Name, Spiele, Siege, Unentschieden, Niederlagen, Tore, Gegentore, Nachbar). Sie stammen von RSSSF, Adri van Veen muss genannt bleiben. Taucht eine weitere Tabelle auf, kommt sie in die Datei, ihr Text nach `dct_frueh_texte()`, und die Zeile in `dct_frueh_rest()` fällt weg. Der Platz muss zu `dct_urzeit()` in `inc/vorzeit.php` passen, das prüft der Test.
- **Wäre, wäre, Fahrradkette:** `/andere-regeln/` (`inc/regeln.php`, `js/regeln.js`) sortiert jede Abschlusstabelle aus `daten/tabellen.json` nach sechs Regeln neu. Die neue Spielzeit kommt mit `werkzeuge/saisonende.sh` von selbst dazu. Ändert die DFL die Zahl der Absteiger, gehört das in `dct_regel_unten()`; die fünf Geschichten stehen in `dct_regel_geschichten()`. Spielt Gladbach einmal nicht in der Bundesliga, kommen deren erste Zwei in `DCT_REGEL_OHNE_UNS`.
- **Das hatten wir schon mal:** `/saisonvergleich/` (`inc/zwilling.php`, `js/zwilling.js`) stellt zwei Saisons Spiel für Spiel nebeneinander, von selbst die laufende und die ähnlichste (ab fünf Spielen). Ähnlich heißt: im Schnitt am wenigsten Punkte auseinander, gleiche Liga. Die fünf Paare mit Text stehen in `dct_zwilling_paare()`, alles andere rechnet die Seite selbst.
- **Ihr schon wieder:** `/ihr-schon-wieder/` (`inc/gegenspieler.php`, `js/gegenspieler.js`) führt die Strichliste aller Torschützen gegen Gladbach seit 1965. Neue Gegentore zählt die Seite selbst mit. Einmal im Jahr schreibt `php werkzeuge/gegenspieler.php website` sie in `daten/gegenspieler.json` und nennt die Namen, die es nur abgekürzt kennt; die gehören dort ausgeschrieben, sonst steht ein Spieler zweimal in der Liste. Wer während der Saison zum ersten Mal trifft, steht so lange als „D. Mokwa“ da, bis sein voller Name unter `namen` in der Datei eingetragen ist. Brüder, Väter und Söhne stehen in `DCT_STRICHE_FAMILIE`. Dieselben Striche zeigen die Seiten der Gegner unter „Auffällig“.
- **Daten zum Mitnehmen:** `/daten/` (`inc/mitnehmen.php`, `js/mitnehmen.js`) bietet das Archiv als acht CSV-Dateien an, `/daten/ligaspiele.csv` und so weiter, dazu `/daten/liesmich.txt`. Sie entstehen bei jedem Abruf aus denselben Funktionen wie die Seiten, gepflegt werden muss nichts. Hinein darf nur, was aus freien Quellen stammt: keine Zahlen von FotMob, keine Ligaspiele der Frauen aus Berichten des Vereins (`DCT_FRAUEN_BERICHTE`), keine Trainer vom DFB. Die Spalten sind ein Versprechen: neue nur hinten anhängen, keine umbenennen. Der eingebaute Server von PHP beantwortet Adressen mit Endung selbst mit 404, deshalb startet die Testwebsite mit `test/server.php`.
- **Ligapokal, Weltpokal, Supercup, Relegation:** Diese Pflichtspiele stehen in `inc/sonderspiele.php`, Torfolge, Zuschauer und Aufstellung in `daten/spiele/`. Kommt ein Spiel dazu, etwa ein Supercup oder eine Relegation, gehört dort eine Zeile hinein und ein Stadion auf neutralem Platz unter `neutral` in `daten/stadien.json`. Kalender, Suche, „Geburtstag“, „Deine Spiele“ und die Seite „Pokal“ nehmen es dann von allein auf.
- **Die Frauen, Quellen:** Die Ligaspiele von 2021/22 und 2022/23 stammen aus den Spielberichten auf borussia.de, alle anderen aus der Wikipedia. Welche Spielzeiten das sind, steht in `DCT_FRAUEN_BERICHTE` (`inc/frauen.php`), danach richten sich die Quellen unter jeder Saison und der Satz ganz unten auf der Seite. Kommt eine dazu, dort auch die beiden Jahreszahlen in `page-frauen.php` ändern.
- **Kalender, Frauen:** Ein Spiel der Frauen im DFB-Pokal kommt in `daten/frauen.json` zweimal vor: das Ergebnis unter `pokal`, der Tag an derselben Stelle unter `tage`.
- **Niederrheinpokal:** Die Spiele stehen unter `niederrhein`, die der Frauen in `daten/frauen.json`, die von U17 und U19 in `daten/jugend.json`, der Tag gleich neben dem Ergebnis. U17 und U19 spielen ihn jedes Jahr von Januar bis Mai, die Frauen nur, wenn sie in der Regionalliga oder tiefer spielen. Quelle sind die Spielberichte auf borussia.de, bei den Frauen bis 2014/15 die Wikipedia. Die Titel stehen fest im Text: bei den Frauen in `page-frauen.php`, bei der Jugend in `page-jugend.php` über der Liste. `test/theme.php` zählt Spiele und Titel mit und meldet es, wenn eine Runde vor der letzten verloren war.
- **Die U23:** Was im Sommer dazukommt, steht oben in `inc/u23.php` und unter `hinweis` in `daten/u23.json`. Geht eine Saison mit ihrer Abschlusstabelle nicht auf, meldet es `test/theme.php`. Danach die festen Sätze in `page-die-u23.php` lesen: wie oft die Zweite Erster war und gegen wen sie am häufigsten spielte. Die Tage der Spiele von U23 und Frauen stehen in `daten/spieltage.json`, die der Jugend gleich bei den Ergebnissen. Kommt eine Saison dazu, dann immer die ganze. Wann ein Bericht auf borussia.de erschien, ist noch kein Beleg für den Tag des Spiels: Bei Spielen von 2019 und 2020 liegt das manchmal einen Tag daneben. Sicher ist der Tag aus der Vorschau, der Ansetzung oder dem DFB-Datencenter. `dct_spiele_mit_tag()` gibt alle mit Gegner und Ergebnis aus. Wer sie zeigt, nennt OpenLigaDB (ODbL 1.0), die Wikipedia (CC BY-SA 4.0) und borussia.de als Quellen.
- **Die Jugend:** `/jugend/` zeigt U17 und U19 aus `daten/jugend.json`, was die Spalten heißen, steht dort unter `hinweis`. Nachzutragen sind die Hauptrunde, die im Februar beginnt, die Endrunde im Mai und Juni und der Pokal. Dann auch die beiden Sätze zu 2026 unter `dazu` ändern, sie nennen die nächsten Gegner. Ergibt eine Runde nicht ihre Tabelle, meldet es `test/theme.php`. Die festen Sätze stehen in `page-jugend.php`, `dct_jugend_titel()` und `dct_jugend_tage()` (`inc/jugend.php`): Holt eine der beiden einen Titel, stimmen Überschrift und erster Absatz nicht mehr. Wer heute in der Jugend spielt, steht dort nie mit Namen.
- **Trainer:** Ein Wechsel steht in `dct_trainer_liste()` (`inc/trainer.php`): Name, Nachname, erster und letzter Tag. Alles andere rechnet sich von selbst, auch die eigene Seite (`/trainer/vorname-nachname/`, `inc/bank.php`), die jeder ab dem zweiten Ligaspiel bekommt. Ein Foto steht dort, wenn der volle Name im Titel eines Bildes der Mediathek vorkommt.
- **Restprogramm im Vergleich:** Auf `/prognose/` stehen die nächsten fünf Spiele der fünf Vereine mit dem größten Risiko (`dct_prognose_programm`). Der Abschnitt verschwindet von selbst, wenn Gladbach nicht dazugehört, das Risiko unter zehn Prozent fällt oder die Vereine verschieden viele Spiele vor sich haben.
- **Überraschungen:** `/ueberraschungen/` und der Satz „Siegchance vor dem Anpfiff“ auf den Spielzetteln rechnen mit demselben Code wie die Vorschau (`inc/prognose.php`, `inc/vorschau-spiel.php`). Für frühere Spielzeiten stehen die Chancen fertig in `daten/chancen.json`, die laufende rechnet die Website selbst (`inc/chancen.php`). Ändert sich an der Rechnung etwas, müssen `werkzeuge/chancen.py` und `werkzeuge/chancen.php` neu laufen, sonst passen alte und neue Zahlen nicht zusammen. `test/theme.php` prüft, ob jedes Spiel seine Chance hat und ob die Rechnung über alle Spiele hinweg stimmt.
- **Saisonschal:** `/saisonschal/` zeigt die laufende Saison, `/saisonschal/1970-71/` jede andere (`inc/schal.php`). Nach jedem Ligaspiel kommt ein Streifen dazu, zur neuen Saison ein neuer Schal. `js/schal.js` holt beim Wechsel die Seite der anderen Saison und tauscht nur die Teile mit `data-neu`. Rechnet man die Wolle anders, ändern sich `DCT_SCHAL_REIHEN` und `DCT_SCHAL_KNAEUEL`, die Anleitung in `page-saisonschal.php` steht fest da.
- **Zu Hause:** `/zu-hause/` zeichnet jedes Heimspiel in der Liga als Platz auf einer Tribüne (`inc/zu-hause.php`, `js/zu-hause.js` rechnet dieselben Plätze). Nach jedem Heimspiel füllt sich ein freier Platz, zur neuen Saison kommt eine Reihe dazu. Wo gespielt wurde, steht in `DCT_AUSWEICH`: Fände wieder ein Heimspiel woanders statt, gehört es dort hinein. Die Zuschauer kommen aus `daten/zuschauer.json`, gebaut mit `werkzeuge/zuschauer.py`, und enden 2008/09, weil danach eine vollständige freie Quelle fehlt.
- **Sender:** „Live bei …“ vor jedem Spiel, auf „Spieltag live“ und im Kalender kommt aus dem Wochentag und der Anstoßzeit (`inc/fernsehen.php`). Die Rechte der Liga gelten bis 2028/29, danach verschwindet die Zeile von selbst, bis jemand die neuen Regeln einträgt und `DCT_RECHTE_BIS` erhöht. Was zusätzlich frei zu sehen ist, steht nur als allgemeiner Hinweis in der Fußzeile.
- **Link zum Vorbericht:** Neben dem nächsten Spiel steht von selbst der neueste Beitrag der Rubriken Vorbericht oder Gegner aus den 14 Tagen davor, in dessen Titel der Gegner vorkommt (`dct_vorbericht()`). Ein Link in den Einstellungen geht vor.
- **Torschützen der laufenden Saison:** `/saison/` zählt sie aus den Spielzetteln. Fehlt einer in der Quelle, steht das im Satz darunter.
- **Seiten der Spieltage:** `/spieltag/13/` rechnet sich aus den Daten der laufenden Saison (`inc/spieltag-seite.php`), gespielte mit Verläufen und Tabelle danach, kommende mit Chancen und Sendern. Der laufende Spieltag steht auf `/spieltag/`, seine Nummer leitet dorthin. Zur neuen Saison gelten dieselben Adressen von selbst für sie.
- **Spiele ohne festen Termin:** Ob eine Anstoßzeit feststeht, sagt nur `dct_termin_fest()` (`inc/saison.php`). OpenLigaDB trägt für alle späteren Spieltage Samstag, 15:30 Uhr als Platzhalter ein.
- **Spiele für Suchmaschinen:** Jede Spielseite der laufenden Saison meldet ein `SportsEvent` mit Anstoß, Ort und Sender (`dct_zettel_ereignis`).
- **Kontrastmodus von Windows:** Flächen verlieren dort ihre Farbe, Balken brauchen deshalb eine Linie. `test/lesbarkeit.mjs` meldet, wo sie fehlt. Große Schrift mit engem Zeilenabstand deckt dort die Zeile darüber zu, auch das meldet der Test. Dagegen hilft `forced-color-adjust: none` an der großen Schrift.

## Fotos

Freie Fotos liegen in zwei kleinen Plugins, „Fohlendaten Fotos“ und „Fohlendaten Stadien“. Beide entstehen aus `plugin/fohlendaten-fotos`: `fotos.json` enthält je Foto Bildzeile, Bildbeschreibung, Urheber, Lizenz, Quelle, Tag und wer oder was zu sehen ist (die Felder erklärt `inc/lager.php`). Die Bilder dazu heißen `Kürzel-640.webp`, `Kürzel-1280.webp` und, wenn es ein Porträt gibt, `Kürzel-160.webp`.

Neues Foto: Bilder und Eintrag ergänzen, Fassung in `fohlendaten-fotos.php` erhöhen, bei neuen Porträts `php werkzeuge/gesichter.php /pfad/zu/wordpress` laufen lassen (der Bogen für die Seite „Geburtstag“, damit die Abrufe den eingegebenen Tag nicht verraten), `python3 werkzeuge/fotos_packen.py ZIEL` baut die beiden ZIPs. Wo ein Foto erscheint, entscheidet das Theme selbst: am Spieltag zuerst ein Foto von genau diesem Tag, dann der Torschütze, die Mannschaft dieser Jahre, das Stadion oder der Trainer. Alles, was nicht vom Spiel selbst ist, heißt dort „Archivbild, nicht von diesem Spiel“.

Zieht ein Verein um, kommt das neue Stadion in `daten/stadien.json`.

## Felder

Beiträge: siehe `inc/felder.php`, jedes Feld ist dort erklärt. Seiten: `geschichte` und `grosse-abende` lesen `fd_kapitel` (je Zeile Jahr, Foto aus Mediathek oder Fotolager, Ausschnitt; bei zwei Abenden in einem Jahr zwei Zeilen), `transfers` liest `fd_transfers`, `saison` liest `fd_spiele`, `spieler` liest `fd_spieler` (Nummer der Datei in der Mediathek). `vergleich` nimmt dieselben Zahlen. Die Vorlage hängt an der Titelform der Seite, `page-pokal.php` gehört also zu `/pokal/`.

## Nach jedem Spieltag

```bash
python3 -I werkzeuge/spieler.py spiel kader.json spiele.json bericht.txt
python3 -I werkzeuge/spieler.py bauen kader.json spiele.json jahre.json spieler.txt
```

Damit bekommen `/spieler/` und `/vergleich/` ihre Zahlen. Gezählt wird selbst: Aufstellung, Wechsel und Karten stehen im Spielbericht des Vereins, die Tore bei OpenLigaDB, die Jahre davor in der Wikipedia. `kader.json`, `spiele.json` und `jahre.json` liegen im Projektordner, nicht hier.

1. Den Spielbericht im Browser öffnen, ganz nach unten rollen und den Text der Seite als `bericht.txt` speichern, in der ersten Zeile seine Adresse.
2. `spiel` trägt das Spiel ein und zeigt die Sätze zu den Toren. Wo in `spiele.json` ein „?“ steht, gehört der Vorbereiter hin, oder nichts, wenn niemand vorgelegt hat. Vorlage heißt: das letzte Zuspiel vor dem Tor.
3. `bauen` rechnet nach, ob jedes Spiel auf 990 Minuten kommt und jeder Schütze auf dem Platz stand, und schreibt `spieler.txt`. Fehlt etwas, bricht es ab.
4. `spieler.txt` kommt in die Mediathek und ihre Nummer in das Feld `fd_spieler`. Die alte Datei danach löschen.

`python3 -I werkzeuge/spieler.py jahre kader.json jahre.json` holt die früheren Spielzeiten neu, das reicht im Sommer und im Winter. Die Texte über die Spieler stehen auf der Seite `spieler`, je Name eine Überschrift.

Noten, Stärken und Schwächen zeigt das Theme nur, wenn in der Datei `note` und `werte` stehen. Zum Ausprobieren auf der Testwebsite: `NOTEN=1 php test/inhalt.php website`.

Verlässt jemand den Verein, bleibt der Eintrag in `kader.json` und bekommt `bis` (Tag des Abgangs, `2027-01-20`) und, wenn bekannt, `danach` (ein ganzer Satz: wohin) und `meldung` (Adresse der Nachricht vom Verein). Seine Spiele bleiben in `spiele.json`. Die eigene Seite und ihr Text bleiben auch, im Kader, im Vergleich und in „Deine Elf“ fehlt der Name.

## Nach einem Spieltag

Auf der Website rechnet das Theme selbst neu. Dazu legt der Ablauf „Zahlen zum Spieltag“ einen Bericht mit den Zahlen, dem Vergleich zu früheren Spielzeiten und drei Grafiken in den Zweig `zahlen`, sobald der Spieltag zu Ende ist. Von Hand: `python3 -I werkzeuge/spieltag.py zielordner`. Vor dem Veröffentlichen mit dem Spielbericht auf borussia.de vergleichen, denn bei OpenLigaDB tragen Freiwillige ein.

Im selben Zweig liegen die Auszählungen seit 1965 zum Herunterladen. Was dort hinein darf und was nicht, steht oben in `werkzeuge/offene_daten.py`.

## Wenn GitHub etwas meldet

- **„Der wöchentliche Rundgang hat etwas gefunden“**: Im Eintrag steht je Fund die Seite und wo der Link dorthin steht. Nach dem Beheben unter Actions → „Rundgang Website“ → „Run workflow“ starten, dann schließt sich der Eintrag nach rund zwei Stunden. Von Hand: `ECHT=1 AUSSENLINKS=1 BASIS=https://fohlendaten.de node test/rundgang.mjs`.
- **„Die Website antwortet nicht“** oder **„Der tägliche Check der Website hat etwas gefunden“**: `python3 -I werkzeuge/website.py` zeigt den Stand von jetzt. Eine verlegte Anstoßzeit kann eine Stunde lang abweichen, so lange braucht die Website zum Nachholen. Der Eintrag schließt sich von selbst.
- **„Die Zahlen zum Spieltag widersprechen sich“**: Vermutlich fehlt bei OpenLigaDB ein Tor oder ein Ergebnis. Dort nachsehen und eintragen, der nächste Lauf rechnet neu.
- GitHub schaltet Abläufe nach Zeitplan ab, wenn 60 Tage lang nichts im Repository passiert. Sie lassen sich unter „Actions“ wieder einschalten.

## Newsletter

Verschickt wird über das eigene Postfach, mit den Zugangsdaten aus dem Plugin „Fohlendaten Postfach“. Ein Anmeldeformular erscheint erst, wenn unter „Einstellungen“, „Newsletter“ alle Häkchen grün sind: Postfach verbunden, Abschnitt „Newsletter“ auf der Datenschutzseite, Formular eingeschaltet.

- **Eine Ausgabe verschicken:** „Beiträge“, „Newsletter“ stellt sie zusammen. Erst eine Testmail an sich selbst, dann unten „Verschicken“, sofort oder zu einem Termin. Von selbst geht nie etwas raus.
- **Tempo:** IONOS nimmt [höchstens 500 Mails in der Stunde](https://www.ionos.de/hilfe/e-mail/allgemeine-themen/welche-beschraenkungen-gibt-es-beim-versand-von-massenmails/) an, bei einem neuen Postfach weniger: bis Tag 7 sind es 50, bis Tag 14 dann 100, bis Tag 30 dann 400. Die Stufen stehen in `inc/newsletter-postfach.php`. Ein Fünftel bleibt für die normale Post frei. Eine Ausgabe geht in Schüben von 25 Mails alle fünf Minuten raus, bis die Stunde voll ist. Sagt IONOS selbst, dass es zu viele sind, ist eine Stunde Pause.
- **Alter des Postfachs:** Es zählt ab dem Tag, an dem die Website das Postfach zum ersten Mal gesehen hat (Option `dcw_nl_postfach_seit`, Adresse und Zeit). Bei einem anderen Postfach fängt es von vorn an.
- **Viele Anmeldungen auf einmal:** Ist die Stunde voll, merkt sich die Website die Anmeldung und schickt die Bestätigungsmail später, die ältesten zuerst. Im Formular steht dann, dass es ein paar Stunden dauern kann. Warten schon 200 Leute, bittet es, in einer Stunde wiederzukommen. Wie viele gerade warten, steht unter „Einstellungen“, „Newsletter“. Dauert es länger als acht Stunden, kommt eine Warnmail.
- **Angehalten?** Der Grund steht auf derselben Seite und in einer Warnmail. Danach „Weiter verschicken“, niemand bekommt die Mail doppelt.
- **Abmelden und tote Adressen:** Jede Mail hat einen Abmeldelink und den Knopf, den Mailprogramme oben anzeigen. Einmal am Tag sieht die Website im Postfach nach, was zurückkam. Adressen, die es nicht gibt, fallen sofort weg, volle Postfächer nach drei Ausgaben hintereinander. Schreibt jemand eine Mail und will abgemeldet werden, geht das unter „Einstellungen“, „Newsletter“ von Hand.
- **Brevo als Reserve:** Landen die Mails oft im Spam oder werden es sehr viele Empfänger, lässt sich der Versandweg unter „Einstellungen“, „Newsletter“ umstellen. Dort steht, was dafür fehlt. Die Adressen zieht ein Knopf um. Der Abschnitt auf der Datenschutzseite muss dann Brevo nennen, bis dahin ist das Formular weg.

## Besucherzähler

Das Menü „Besucher“ in WordPress zeigt, was gelesen wird und woher die Besuche kommen. Wie gezählt wird, steht oben in `plugin/datencheck-werkzeuge/inc/zaehler.php`.

- **Erst die Datenschutzerklärung:** Einschalten lässt er sich nur, wenn dort der Abschnitt „Zählung der Seitenaufrufe“ steht. Das gilt auch für `wp option update dcw_zaehler '{"an":1}' --format=json`. Wer mehr speichern will als Summen je Tag, ändert zuerst diesen Text.
- **Seiten auf Vorrat:** Das Theme lässt Chrome Seiten schon holen, bevor jemand tippt (`inc/uebergang.php`). Der Zähler erkennt das und wartet, bis die Seite zu sehen ist. Ändert sich dort etwas, `test/plugin/zaehler.mjs` laufen lassen.
- **Neue Bereiche:** Ob eine Seite unter „Spiele“ oder „Spieler und Trainer“ steht, entscheidet ihre Adresse in `dcw_zl_seiten()`.
- **Neue Dienste:** Namen wie „Google“ oder „Instagram“ stehen in `dcw_zl_dienst()`. Was dort fehlt, erscheint mit dem Namen der Website.

## Nach einem Pokalspiel

```bash
python3 werkzeuge/pokal.py 2027 DFB-Pokal "1. Runde" 2027-08-14 auswärts Musterstadt 3:1
```

Ein neuer Gegner fehlt auf der Karte „Auswärts“, bis `werkzeuge/landkarte.py` neu gelaufen ist. Heißt der Verein anders als sein Ort, kommt der Ort dort in `STADT`.

## Die Frauen

Die zweite Liga der Frauen pflegt bei OpenLigaDB niemand durchgehend (2023/24 steht unter `bl2f/2023`, 2025/26 unter `fbl2/2025`, für 2026/27 ist `ffb2/2026` angelegt, am 1. Januar 2027 aber leer), deshalb rechnet die Seite nichts nach. In `daten/frauen.json` stehen die Saison von jetzt unter `jetzt` (Tabelle, Spiele, Tag unter `stand`) und jede frühere als Zeile in `spielzeiten`. Steht unter `jetzt` ein `weiter`, liest sich die Seite bis zu diesem Tag als Winterpause, danach steht dort „zur Winterpause“ und die Zahlen gelten als die vom Winter. Also nach dem ersten Spiel im neuen Jahr Tabelle und Spiele erneuern und `weiter` löschen, im Juni die Saison nach `spielzeiten`, ihre Ergebnisse nach `spiele` und den Pokal nach `pokal` übernehmen. Was die Spalten heißen, steht in der Datei unter `hinweis`. Die Liste zum Aufklappen baut `dct_saison_klappe()` in `inc/u23.php`, dieselbe wie bei der U23. Ergeben die Spiele nicht die Tabelle, meldet es `test/theme.php`; einzige Ausnahme ist 2014/15, dort fehlt uns noch die zweite Quelle. Ergebnisse, die Leser für die zehn leeren Spielzeiten schicken, erst gegen die Tabelle rechnen, dann unter `spiele` eintragen und die 296 und die zehn im Test anpassen.

## Einmal im Juni

```bash
werkzeuge/saisonende.sh quellordner
```

Der Befehl lädt die beendete Spielzeit und ihre Tabelle von OpenLigaDB und rechnet Spielarchiv, Tabellen, Spielzettel, Punkte je Spieltag und die Proben von Prognose und Tippspiel neu. Er bricht ab, wenn sich zwei Quellen widersprechen. Der Quellordner ist 27 MB groß und liegt nicht hier, weil die Seiten von RSSSF nicht uns gehören. Mit den Dateien von Dezember 2026 kommt genau das heraus, was im Theme liegt.

Die Dateien in `daten/spiele/` gehören nicht dazu und bleiben, wie sie sind. In ihnen stehen Torfolge, Aufstellung, Zuschauer und Schiedsrichter zu den Ligaspielen bis 2008/09 und zu allen Spielen im DFB-Pokal und Europapokal. Neu gebaut werden sie nur, wenn eine Quelle dazukommt oder ein Fehler auffällt:

```bash
python3 werkzeuge/spielseiten.py quellordner theme/datencheck-theme/daten bericht.txt
```

Der Quellordner dafür liegt als `quellen-spielseiten.zip` bei den Projektdateien. In `wiki_it/` stehen die Saisonartikel der italienischen Wikipedia, je Spielzeit eine Datei. Sie sind die zweite Quelle für fast jedes Spiel und füllen Lücken, wo RSSSF und die englische Wikipedia nichts haben. Im Bericht stehen alle Spiele, bei denen sich zwei Quellen widersprechen oder etwas fehlt. Hat RSSSF einen Torschützen dem falschen Team zugeschrieben, kommt die richtige Zeile in `werkzeuge/rsssf_berichtigt.py`. Welche alten Spiele bei Google stehen dürfen, legt `DCT_ZETTEL_GROSS` in `inc/spielzettel-archiv.php` fest.

Danach von Hand:

- Neue Vereine brauchen einen Kurznamen und ihre Nummer in `werkzeuge/spielnamen.py`.
- Fehlt in einem Spiel ein Torschütze, meldet es `spielzettel.php`. Die richtige Torfolge kommt in `werkzeuge/torfolgen.json`.
- Trainer, die gegangen oder gekommen sind, in `inc/trainer.php` eintragen.
- Musste Gladbach ins Elfmeterschießen, kommen die Schützen in die CSV für `werkzeuge/elfmeter.py`. Bis dahin stehen Ergebnis und Spiel da, nur ohne Bälle.
- `php test/theme.php website` rechnet einige feste Zahlen nach, zum Beispiel die Zahl der Spiele. Sie wachsen mit und müssen angepasst werden.

**Falls Gladbach im Mai in die Relegation muss:** `dct_saison()` holt nur die 34 Spieltage. Die beiden Relegationsspiele fehlen dann im Spielplan, auf der Startseite und im Tippspiel und müssen vorher ergänzt werden, am besten bis April.

**Falls Gladbach in der 2. Bundesliga spielt:** Die Seiten erkennen die Liga selbst. Prognose und Rettungsrechner schalten sich dann ab. `saisonende.sh` kennt bisher nur die Bundesliga, dafür müssen `alle_spiele.py` und `spiele_ausgabe.py` um `bl2` erweitert werden.
