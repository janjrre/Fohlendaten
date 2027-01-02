<?php
/**
 * Die 16 Spielzeiten vor der Bundesliga: Oberliga West, 2. Liga West und Regionalliga West von 1949 bis 1965.
 * Abschlusstabellen: RSSSF (Gerd Heuser, Andreas Werner), die 2. Liga West: Wikipedia. Bei gleichen Punkten zählte der Torquotient, nicht die Differenz.
 * Jede hat eine eigene Seite, /spielzeiten/1960-61/. Die ganzen Tabellen stehen in daten/vorzeit.json, gebaut und nachgerechnet von werkzeuge/vorzeit.py.
 */
defined( 'ABSPATH' ) || exit;

/** Je Spielzeit array( Jahr, Liga, Platz, Vereine, Siege, Unentschieden, Niederlagen, Tore, Gegentore, Satz, Punkte ). Die Punkte stehen nur da, wo die Siege nicht überliefert sind. */
function dct_vorzeit() {
	$o = 'Oberliga West';
	$z = '2. Liga West';
	$r = 'Regionalliga West';
	return array(
		array( 1949, $z, 2, 0, 0, 0, 0, 80, 55, 'Aufstieg in die Oberliga', '40:20' ),
		array( 1950, $o, 14, 16, 9, 7, 14, 47, 72, 'Abstieg, 1:5 im Entscheidungsspiel gegen Aachen' ),
		array( 1951, $z, 1, 0, 0, 0, 0, 66, 32, 'Sofort wieder rauf', '41:15' ),
		array( 1952, $o, 14, 16, 7, 7, 16, 31, 80, '' ),
		array( 1953, $o, 12, 16, 10, 7, 13, 56, 73, '' ),
		array( 1954, $o, 14, 16, 9, 8, 13, 48, 65, '' ),
		array( 1955, $o, 11, 16, 10, 6, 14, 60, 70, '' ),
		array( 1956, $o, 16, 16, 3, 4, 23, 39, 112, 'Letzter mit 112 Gegentoren, Abstieg' ),
		array( 1957, $z, 2, 0, 0, 0, 0, 75, 37, 'Und wieder rauf', '43:17' ),
		array( 1958, $o, 13, 16, 8, 9, 13, 39, 58, '' ),
		array( 1959, $o, 14, 16, 9, 9, 12, 38, 52, '' ),
		array( 1960, $o, 6, 16, 12, 7, 11, 58, 58, 'Pokalsieger und die beste Saison in der Oberliga' ),
		array( 1961, $o, 13, 16, 9, 3, 18, 42, 57, 'Nur drei Unentschieden' ),
		array( 1962, $o, 11, 16, 8, 8, 14, 44, 60, 'Die Bundesliga beginnt 1963 ohne Gladbach' ),
		array( 1963, $r, 8, 20, 17, 7, 14, 71, 47, '' ),
		array( 1964, $r, 1, 18, 23, 6, 5, 92, 39, 'Aufstieg in die Bundesliga' ),
	);
}

/** Die Liste unter der Wand aller Spielzeiten: ein Kästchen je Ligaspiel, grün gewonnen, hell unentschieden, dunkel verloren. */
function dct_vorzeit_html() {
	$html = '';
	foreach ( dct_vorzeit() as $v ) {
		list( $jahr, $liga, $platz, $vereine, $s, $u, $n, $tore, $gegen, $satz ) = $v;
		$spiele = $s + $u + $n;
		$satz   = $satz ? $satz : dct_vorzeit_mehr( $jahr )['kopf'];
		$reihe  = '';
		foreach ( array( 's' => $s, 'u' => $u, 'n' => $n ) as $art => $zahl ) {
			$reihe .= '<i class="ist-' . $art . '" style="--n:' . $zahl . '"></i>';
		}
		$html .= '<li' . ( 1 === $platz ? ' class="ist-erster"' : '' ) . '><p class="vorzeit__jahr"><span><a href="' . esc_url( dct_spielzeit_url( $jahr ) ) . '">' . esc_html( dct_zeit_name( $jahr ) ) . '</a></span> <small>' . esc_html( $liga ) . '</small></p>'
			. '<p class="vorzeit__platz"><span class="screen-reader-text">Platz </span>' . $platz . '<span class="screen-reader-text">' . ( $vereine ? ' von ' . $vereine : '' ) . '</span></p>'
			. ( $spiele ? '<p class="vorzeit__spiele" style="--alle:' . $spiele . '" aria-hidden="true">' . $reihe . '</p>' : '<p class="vorzeit__punkte">' . esc_html( $v[10] ) . ' Punkte</p>' )
			. '<p class="vorzeit__tore"><span class="screen-reader-text">' . esc_html( $spiele ? dct_menge( $s, 'Sieg', 'Siege' ) . ', ' . $u . ' Unentschieden, ' . dct_menge( $n, 'Niederlage', 'Niederlagen' ) . ', Tore ' : 'Tore ' ) . '</span>' . $tore . ':' . $gegen . '</p>'
			. '<p class="vorzeit__satz">' . esc_html( $satz ) . '</p></li>';
	}
	return '<ol class="vorzeit__liste">' . $html . '</ol>';
}

/**
 * Jeder Platz davor, seit dem ersten Jahr im Spielbetrieb: array( Jahr, Liga, Platz ). Quelle: Wikipedia, Borussia Mönchengladbach/Namen und Zahlen.
 * 1905/06 spielte der Verein nicht mit, im Ersten Weltkrieg brach der Betrieb 1914 und 1916 ab, 1944/45 fiel aus. Für 1918/19 fehlt der Platz.
 */
function dct_urzeit() {
	return array(
		array( 1904, '3. Klasse', 1 ),
		array( 1906, '2. Klasse', 1 ),
		array( 1907, '2. Klasse', 3 ),
		array( 1908, 'B-Klasse', 1 ),
		array( 1909, 'A-Klasse', 4 ),
		array( 1910, 'A-Klasse', 4 ),
		array( 1911, 'A-Klasse', 1 ),
		array( 1912, 'Zehnerliga', 6 ),
		array( 1913, 'Kreisliga', 3 ),
		array( 1915, 'Kriegsmeisterschaft', 2 ),
		array( 1919, 'Kreisliga', 2 ),
		array( 1920, 'Kreisliga', 2 ),
		array( 1921, 'Rheingauliga', 3 ),
		array( 1922, 'Rheingauliga', 3 ),
		array( 1923, 'Rheingauliga', 2 ),
		array( 1924, 'Rheingauliga', 5 ),
		array( 1925, 'Rheingauliga', 2 ),
		array( 1926, 'Rheinbezirksliga', 2 ),
		array( 1927, 'Rheinbezirksliga', 2 ),
		array( 1928, 'Rheinbezirksliga', 1 ),
		array( 1929, 'Rheinbezirksliga', 4 ),
		array( 1930, 'Rheinbezirksliga', 8 ),
		array( 1931, 'Rheinbezirksliga', 5 ),
		array( 1932, 'Rheinbezirksliga', 8 ),
		array( 1933, 'Gauliga', 5 ),
		array( 1934, 'Gauliga', 3 ),
		array( 1935, 'Gauliga', 9 ),
		array( 1936, 'Bezirksklasse', 2 ),
		array( 1937, 'Bezirksklasse', 3 ),
		array( 1938, 'Bezirksklasse', 1 ),
		array( 1939, 'Bezirksklasse', 1 ),
		array( 1940, '1. Klasse', 1 ),
		array( 1941, '1. Klasse', 3 ),
		array( 1942, '1. Klasse', 2 ),
		array( 1943, 'Bezirksklasse', 1 ),
		array( 1945, 'Kurze Saison 1946', 1 ),
		array( 1946, 'Bezirksliga', 1 ),
		array( 1947, 'Landesliga', 6 ),
		array( 1948, 'Landesliga', 4 ),
	);
}

function dct_urzeit_html() {
	$html = '';
	$erst = 0;
	$url  = dct_seite_url( 'die-ersten-50-jahre' );
	$da   = $url ? dct_frueh() : array();
	foreach ( dct_urzeit() as list( $jahr, $liga, $platz ) ) {
		$erst += 1 === $platz ? 1 : 0;
		$html .= '<li' . ( 1 === $platz ? ' class="ist-erster"' : '' ) . '><b><span class="screen-reader-text">Platz </span>' . $platz . '</b><p>' . ( isset( $da[ $jahr ] ) ? '<a href="' . esc_url( $url . '#s-' . $jahr ) . '">' . esc_html( dct_zeit_name( $jahr ) ) . '</a>' : esc_html( dct_zeit_name( $jahr ) ) ) . '<small>' . esc_html( $liga ) . '</small></p></li>';
	}
	return '<section class="urzeit" aria-labelledby="z-urzeit"><h2 class="ueberschrift" id="z-urzeit">Noch früher: jeder Platz seit 1904</h2><p>' . esc_html( 'Die Ligen waren klein und hießen alle paar Jahre anders. ' . dct_zahlwort( $erst, true ) . 'mal wurde Gladbach Erster, hier in Grün.' . ( $da ? ' Wo ein Link steht, gibt es die ganze Tabelle dazu.' : '' ) ) . '</p><ol>' . $html . '</ol>'
		. '<p class="klein">1905/06 machte der Verein nicht mit. 1914, 1916 und 1944 war Krieg, da wurde nicht zu Ende gespielt oder gar nicht. Für 1918/19 ist kein Platz bekannt. Quelle: Wikipedia.</p></section>';
}

/**
 * Was man über diese Spielzeiten sonst noch weiß. Belege: Wikipedia (Borussia Mönchengladbach, Namen und Zahlen, Oberliga, II. Division, Regionalliga, DFB-Pokal
 * und Europapokal der jeweiligen Saison) und die belegten Geschichten der Spieler, die Zahlen in den Kacheln aus den Tabellen gerechnet.
 * kopf: Überschrift. text: Absätze, [fritz-pliska|Fritz Pliska] wird ein Link. bank: Satz zum Trainer. schnitt: Zuschauer je Heimspiel. zahlen: array( Zahl, Überschrift, Text ).
 * spiele: besondere Spiele, je array( Tore, Gegentore, Titel, Tag und Ort ). elf: die Mannschaft eines Endspiels.
 */
function dct_vorzeit_mehr( $jahr ) {
	static $alle = null;
	$alle ??= array(
		1949 => array(
			'kopf'   => 'Zweiter, und das reichte',
			'bank'   => 'Trainer waren [heinz-ditgens|Heinz Ditgens] und Paul Pohl.',
			'text'   => array(
				'Die 2. Liga West gab es in diesem Jahr zum ersten Mal, zwei Gruppen mit je 16 Vereinen. Gladbach wurde in seiner Gruppe Zweiter hinter den Sportfreunden Katernberg. Beide stiegen auf. Aus der anderen Gruppe kamen Fortuna Düsseldorf und der Nachbar mit, der Rheydter SV.',
				'Am 14. Mai 1950 stand der Aufstieg fest. Seit dem Sommer davor durfte der Verein seine Spieler bezahlen, sie hießen Vertragsspieler.',
			),
			'zahlen' => array( array( '80', 'Tore', 'Mehr schoss in dieser Gruppe keiner.' ), array( '1', 'Punkt Vorsprung', 'Der Hombrucher FV 09 hatte als Dritter 39 Punkte, Gladbach 40.' ), array( '3', 'Klassen nach oben', '1947 spielte Gladbach noch in der Bezirksliga, drei Jahre später in der Oberliga.' ) ),
		),
		1950 => array(
			'kopf'    => 'Zwei Punkte, die nicht zählten',
			'bank'    => 'Trainer war Werner Sottong. Er kam von Rot-Weiß Oberhausen.',
			'text'    => array(
				'Am 3. September 1950 verlor Gladbach 0:5 gegen Borussia Dortmund. Später kam heraus, dass Dortmund einen Spieler ohne Spielberechtigung eingesetzt hatte. Gladbach bekam beide Punkte am grünen Tisch, die Tore fielen weg.',
				'Ohne diese zwei Punkte wäre Gladbach nicht Vierzehnter geworden, sondern Fünfzehnter. So eine Entscheidung durfte aber nicht über den Abstieg bestimmen. Deshalb musste ein Entscheidungsspiel her, am 6. Mai 1951 in Köln gegen Alemannia Aachen. Gladbach verlor 1:5. Aachen ging in die Relegation und blieb drin, Gladbach stieg ab. Auch Rot-Weiß Oberhausen musste dorthin und verlor den Platz an Schwarz-Weiß Essen.',
				'[willi-wicken|Willi Wicken] schoss in diesem ersten Jahr in der Oberliga zehn Tore, mehr als jeder andere Gladbacher.',
			),
			'schnitt' => 15133,
			'zahlen'  => array( array( '1:5', 'Entscheidungsspiel', 'Gegen Alemannia Aachen am 6. Mai 1951 in Köln. Zur Pause stand es 0:2.' ), array( '72', 'Gegentore', 'So viele bekam in dieser Saison kein anderer.' ) ),
		),
		1951 => array(
			'kopf'    => 'Sofort wieder nach oben',
			'text'    => array(
				'Nach dem Abstieg gingen viele Spieler. Neu kam [fritz-pliska|Fritz Pliska], Trainer und Abwehrspieler in einem. Nach einem Jahr war Gladbach wieder in der Oberliga, als Erster der Gruppe. Ein Endspiel gegen den SV Sodingen, den Sieger der anderen Gruppe, gab es nicht.',
				'Gezählt wurden nur 28 Spiele. Die SG 99/West Köln, zusammengelegt aus zwei Vereinen, kam im Winter aus der Wertung und spielte nur noch außer Konkurrenz mit.',
			),
			'bank'    => 'Trainer war [fritz-pliska|Fritz Pliska], der auch selbst spielte.',
			'schnitt' => 10133,
			'zahlen'  => array( array( '4', 'Punkte Vorsprung', 'Zweiter wurde die TSG Vohwinkel 80 mit 37 Punkten.' ), array( '32', 'Gegentore', 'In 28 Spielen, so wenige wie bei keinem anderen in der Gruppe.' ) ),
		),
		1952 => array(
			'kopf'    => '31 Tore in 30 Spielen',
			'text'    => array(
				'Kein anderer in der Oberliga traf so selten. Trotzdem blieb Gladbach drin, zwei Punkte vor den Sportfreunden Katernberg.',
				'Zwei Jahre vorher war Gladbach als Vierzehnter abgestiegen. Diesmal traf es nur die letzten beiden.',
			),
			'bank'    => 'Trainer war [fritz-pliska|Fritz Pliska], der auch selbst spielte.',
			'schnitt' => 12533,
			'zahlen'  => array( array( '31', 'Tore', 'Die wenigsten der Liga. Meister Borussia Dortmund kam auf 87.' ), array( '2', 'Punkte bis zum Abstieg', 'Gladbach hatte 21, die Sportfreunde Katernberg 19.' ) ),
		),
		1953 => array(
			'kopf'    => 'Drei Stürmer, 42 Tore',
			'text'    => array(
				'Der neue Vorstand um den Unternehmer Theo Grams kaufte ein, und vorn lohnte es sich. [ewald-nienhaus|Ewald Nienhaus] und [heinz-reh|Heinz Reh] schossen je 15 Tore, [heinz-janssen|Heinz Janssen] zwölf. Zusammen waren das 42 von 56.',
				'Zwölfter vor Preußen Dellbrück wurde Gladbach nur wegen der Tore. Bei gleichen Punkten zog man sie damals nicht voneinander ab, man teilte sie. 56 durch 73 ist mehr als 41 durch 55.',
				'Mitte der Fünfziger waren die Schulden so hoch, dass der Verein den Bökelberg an die Stadt abgab. Danach spielte er dort zur Miete.',
			),
			'bank'    => 'Trainer war Fritz Silken.',
			'schnitt' => 13533,
			'zahlen'  => array( array( '42', 'Tore von drei Stürmern', 'Nienhaus 15, Reh 15, Janssen 12.' ), array( '7', 'Punkte bis zum Abstieg', 'Gladbach hatte 27, der Rheydter SV auf Platz 15 hatte 20.' ) ),
		),
		1954 => array(
			'kopf'    => 'Die Tore gaben den Ausschlag',
			'text'    => array(
				'Drei Vereine hatten am Ende 26 Punkte, und einer davon musste runter. Es traf den Meidericher SV. Bei Gladbach waren es 48:65 Tore, in Meiderich 39:60, und das war geteilt ein bisschen weniger.',
				'Am 30. Januar 1955 spielte Gladbach 6:6 gegen Borussia Dortmund. Ein höheres Unentschieden gab es in der Vereinsgeschichte nie.',
			),
			'bank'    => 'Trainer war Fritz Silken.',
			'schnitt' => 13066,
			'zahlen'  => array( array( '6:6', 'Gegen Borussia Dortmund', 'Am 30. Januar 1955, das höchste Unentschieden der Vereinsgeschichte.' ), array( '0', 'Punkte bis zum Abstieg', 'Der Meidericher SV auf Platz 15 hatte genauso viele.' ) ),
		),
		1955 => array(
			'kopf'    => 'Ein 18-Jähriger namens Brülls',
			'text'    => array(
				'Im Sommer 1955 rückte [albert-bruells|Albert Brülls] aus der Jugend auf, gerade 18. Fünf Jahre später schoss er das Siegtor im Pokalfinale.',
				'60 Tore gelangen Gladbach in dieser Saison, so viele wie in keinem anderen Jahr in der Oberliga. Hinten fielen allerdings 70.',
			),
			'bank'    => 'Trainer war Klaus Dondorf.',
			'schnitt' => 13333,
			'zahlen'  => array( array( '60', 'Tore', 'Gladbachs Bestwert in elf Jahren Oberliga.' ), array( '9', 'Punkte bis zum Abstieg', 'Gladbach hatte 26, Bayer Leverkusen auf Platz 15 hatte 17.' ) ),
		),
		1956 => array(
			'kopf'    => '112 Gegentore',
			'text'    => array(
				'Viermal stand ein Weltmeister im Tor. [toni-turek|Toni Turek] hatte 1954 das Endspiel in Bern gewonnen und kam mit 37 Jahren nach Gladbach.',
				'Bis kurz vor Silvester verlor Gladbach jedes Spiel. Am 30. Dezember gab es ein 1:1 in Herne und damit den ersten Punkt.',
				'Am Ende waren es 112 Gegentore in 30 Spielen. Die zweitmeisten bekam Preußen Münster, und das waren 70. Trainer Klaus Dondorf setzte 27 Spieler ein. Zum ersten Spiel waren noch 25.000 Zuschauer gekommen.',
			),
			'bank'    => 'Trainer war Klaus Dondorf.',
			'schnitt' => 7000,
			'zahlen'  => array( array( '23', 'Niederlagen', 'Dazu drei Siege und vier Unentschieden.' ), array( '12', 'Punkte Rückstand', 'So weit weg war Schwarz-Weiß Essen auf Platz 15. Auch Essen stieg ab.' ) ),
		),
		1957 => array(
			'kopf'    => 'Wieder nur ein Jahr unten',
			'text'    => array(
				'Wie schon 1952 dauerte es nur eine Saison, bis Gladbach zurück war. Erster wurde der STV Horst-Emscher, Gladbach Zweiter, mit einem Punkt Vorsprung auf den TSV Marl-Hüls. Im Tor stand ein Neuer, [guenter-jansen|Günter Jansen].',
				'Im Schnitt kamen mehr Zuschauer als im Abstiegsjahr. Zum letzten Spiel der Saison waren es trotzdem nur 1.000.',
			),
			'bank'    => 'Trainer war wieder [fritz-pliska|Fritz Pliska].',
			'schnitt' => 8467,
			'zahlen'  => array( array( '37', 'Gegentore', 'Im Jahr davor waren es 112. Weniger ließ in dieser Liga keiner zu.' ), array( '1', 'Punkt Vorsprung', 'Der TSV Marl-Hüls hatte als Dritter 42 Punkte, Gladbach 43.' ) ),
		),
		1958 => array(
			'kopf'    => 'Diesmal blieb der Aufsteiger oben',
			'text'    => array(
				'Zusammen mit Gladbach war der STV Horst-Emscher aufgestiegen. Der wurde Letzter und musste gleich wieder runter, Gladbach wurde Dreizehnter.',
				'Meister im Westen wurde Westfalia Herne mit dem Trainer Fritz Langner. Drei Jahre später holte ihn Gladbach.',
			),
			'bank'    => 'Trainer war [fritz-pliska|Fritz Pliska].',
			'schnitt' => 13733,
			'zahlen'  => array( array( '4', 'Punkte bis zum Abstieg', 'Gladbach hatte 25, der SV Sodingen auf Platz 15 hatte 21.' ), array( '9', 'Unentschieden', 'Mehr waren es in der Oberliga nie.' ) ),
		),
		1959 => array(
			'kopf'    => 'Ein Punkt vor dem Abstieg',
			'text'    => array(
				'27 Punkte hatte Gladbach am Ende, 26 hatte Fortuna Düsseldorf. Die Fortuna stieg ab.',
				'[albert-bruells|Albert Brülls] spielte im Oktober 1959 zum ersten Mal für Deutschland. Neu im Sturm war [uli-kohn|Uli Kohn], der beim 3:1 gegen Aachen gleich alle drei Tore schoss. Neu im Mittelfeld war [friedhelm-frontzeck|Friedhelm Frontzeck], der Vater von [michael-frontzeck|Michael Frontzeck].',
				'Nebenbei lief der westdeutsche Pokal. Wegen mehrerer Wiederholungsspiele war er im Frühjahr noch nicht fertig, und was daraus wurde, steht auf der nächsten Seite.',
			),
			'bank'    => 'Trainer war [fritz-pliska|Fritz Pliska].',
			'schnitt' => 16134,
			'zahlen'  => array( array( '1', 'Punkt bis zum Abstieg', 'Platz 15 hatte Fortuna Düsseldorf mit 26 Punkten.' ), array( '52', 'Gegentore', 'So wenige waren es in keinem anderen Jahr in der Oberliga.' ) ),
		),
		1960 => array(
			'kopf'    => 'Der erste Pokal',
			'text'    => array(
				'Der Pokal der alten Saison war noch nicht zu Ende, da hatte Gladbach schon einen neuen Trainer. Mit Bernd Oles ging es im westdeutschen Finale in Düsseldorf gegen den 1. FC Köln. Gladbach gewann 3:1 und stand damit unter den letzten Vier in Deutschland.',
				'Dort wartete der Deutsche Meister, der HSV mit Uwe Seeler. Gladbach siegte 2:0. Vier Wochen später war wieder Düsseldorf der Ort. Im Finale gegen den Karlsruher SC traf [karl-heinz-muelhausen|Karl-Heinz Mülhausen] nach fünf Minuten, [uli-kohn|Uli Kohn] machte das 2:1. Nach dem Ausgleich brauchte [albert-bruells|Albert Brülls] zwei Minuten für das 3:2.',
				'Sechs Tage danach bekam die Stadt ihren heutigen Namen. Aus München-Gladbach wurde Mönchengladbach.',
				'Im Europapokal waren die Glasgow Rangers zu stark. In der Oberliga wurde es Platz 6, besser war Gladbach dort nie. Kohn schoss 21 Tore, im Westen trafen nur zwei öfter.',
			),
			'bank'    => 'Trainer war Bernd Oles.',
			'schnitt' => 22400,
			'zahlen'  => array( array( '31:29', 'Punkte', 'Das einzige Jahr in der Oberliga mit mehr Plus- als Minuspunkten.' ), array( '58:58', 'Tore', 'Genauso viele geschossen wie bekommen.' ) ),
			'partien' => 'Pokal und Europapokal',
			'spiele'  => array( array( 2, 0, 'Halbfinale im DFB-Pokal gegen den HSV', '7. September 1960, Münster' ), array( 3, 2, 'Finale gegen den Karlsruher SC', '5. Oktober 1960, Rheinstadion Düsseldorf' ), array( 0, 3, 'Europapokal gegen die Glasgow Rangers', '15. November 1960, Düsseldorf' ), array( 0, 8, 'Rückspiel bei den Glasgow Rangers', '30. November 1960, Glasgow' ) ),
			'elf'     => array( 'guenter-jansen', 'lambert-pfeiffer', 'heinz-de-lange', 'albert-jansen', 'hans-goebbels', 'friedhelm-frontzeck', 'franz-brungs', 'albert-bruells', 'uli-kohn', 'karl-heinz-muelhausen', 'helmut-fendel' ),
		),
		1961 => array(
			'kopf'    => 'Entweder oder',
			'text'    => array(
				'Neun Siege, 18 Niederlagen und nur drei Unentschieden. So selten teilte in dieser Saison nur noch Viktoria Köln die Punkte. [franz-brungs|Franz Brungs] traf 15-mal.',
				'Im Sommer 1962 ging [albert-bruells|Albert Brülls] zum FC Modena nach Italien. 250.000 Mark bekam Gladbach dafür, in Lire und bar. Helmut Grashoff, der neue zweite Vorsitzende, trug das Geld in einem Koffer nach Hause. Er habe Angst gehabt, „für einen Bankräuber gehalten zu werden“, erzählte er später.',
			),
			'bank'    => 'Trainer war Bernd Oles.',
			'schnitt' => 13543,
			'zahlen'  => array( array( '250', 'Tausend Mark für Brülls', 'Bezahlt vom FC Modena, im Sommer 1962.' ), array( '3', 'Punkte bis zum Abstieg', 'Gladbach hatte 21, der SV Sodingen auf Platz 15 hatte 18.' ) ),
		),
		1962 => array(
			'kopf'    => 'Die Bundesliga beginnt ohne Gladbach',
			'text'    => array(
				'Es war die letzte Saison der Oberliga. Für Gladbach endete sie am 11. Mai 1963 mit einem 4:4 in Herne. Fünf Vereine aus dem Westen kamen in die neue Bundesliga: der 1. FC Köln, Borussia Dortmund, der Meidericher SV, Preußen Münster und Schalke 04. Gladbach war nicht dabei und kam in die Regionalliga.',
				'Mit dem Geld für Brülls baute der neue Trainer Fritz Langner um. [heinz-lowin|Heinz Lowin], [heinz-crawatzo|Heinz Crawatzo] und [siegfried-burkhardt|Siegfried Burkhardt] kamen. Die Hinrunde war schwach, und dass es noch Platz 11 wurde, lag vor allem an Torwart [manfred-orzessek|Manfred Orzessek].',
				'1962 war die A-Jugend westdeutscher Meister geworden. Mit dabei waren [horst-dieter-hoettges|Horst-Dieter Höttges], [herbert-laumen|Herbert Laumen] und [walter-wimmer|Walter Wimmer].',
			),
			'bank'    => 'Trainer war Fritz Langner.',
			'schnitt' => 11200,
			'zahlen'  => array( array( '11', 'Jahre Oberliga', 'Das waren alle seit 1950. Nie war Gladbach besser als Sechster, zweimal stieg es ab.' ), array( '5', 'Vereine für die Bundesliga', 'Aachen war Fünfter und musste trotzdem draußen bleiben.' ) ),
		),
		1963 => array(
			'kopf'    => 'Netzer ist da',
			'text'    => array(
				'Im Sommer 1963 kam ein 18-Jähriger vom 1. FC Mönchengladbach, [guenter-netzer|Günter Netzer]. Am 4. August schoss er in Oberhausen Gladbachs erstes Tor in der neuen Regionalliga. Das Spiel ging trotzdem 1:2 verloren.',
				'Netzer machte 35 von 38 Spielen und neun Tore. Auch [horst-dieter-hoettges|Horst-Dieter Höttges], [walter-wimmer|Walter Wimmer] und [herbert-laumen|Herbert Laumen] aus der eigenen Jugend spielten mit. Jünger war in dieser Liga keine Mannschaft.',
				'Im April 1964 ging Trainer Fritz Langner zu Schalke in die Bundesliga. Sein Nachfolger wurde {Hennes Weisweiler}. Empfohlen hatte ihn Sepp Herberger.',
			),
			'bank'    => 'Trainer war Fritz Langner, nach ihm kam {Hennes Weisweiler}.',
			'schnitt' => 12000,
			'zahlen'  => array( array( '23', 'Tore von Uli Kohn', 'Nur zwei in der Liga trafen öfter.' ), array( '22,8', 'Jahre im Schnitt', 'Die jüngste Mannschaft der Regionalliga West.' ), array( '6', 'Niederlagen zu Hause', 'Dabei gab es dort auch ein 6:1 gegen den Lüner SV und ein 5:0 gegen Arminia Bielefeld.' ) ),
			'partien' => 'Im DFB-Pokal',
			'spiele'  => array( array( 1, 2, 'Erste Runde im DFB-Pokal bei Altona 93', '8. April 1964, Hamburg' ) ),
		),
		1964 => array(
			'kopf'    => 'Die Fohlen steigen auf',
			'text'    => array(
				'[uli-kohn|Uli Kohn], [horst-dieter-hoettges|Horst-Dieter Höttges] und [karl-heinz-muelhausen|Karl-Heinz Mülhausen] waren weg, und trotzdem hatte Gladbach nach zwölf Spielen 22:2 Punkte und 41:12 Tore. Vorn spielten [herbert-laumen|Herbert Laumen], [jupp-heynckes|Jupp Heynckes], [bernd-rupp|Bernd Rupp], [guenter-netzer|Günter Netzer] und [werner-waddey|Werner Waddey].',
				'Im Schnitt war die Mannschaft 21,5 Jahre alt, keine in der Liga war jünger. Der Reporter Wilhelm August Hurtmanns schrieb in der Rheinischen Post, sie spielten wie junge Fohlen. Der Name blieb.',
				'In der Aufstiegsrunde ging es gegen Worms, Kiel und Reutlingen. Nach dem 7:0 gegen Reutlingen fehlte nicht mehr viel. Dann gab es in Kiel ein 2:4, und am letzten Tag gegen Worms brauchte Gladbach noch einen Punkt. Worms führte, [guenter-netzer|Günter Netzer] schoss das 1:1. In der anderen Gruppe stieg der FC Bayern auf.',
			),
			'bank'    => 'Trainer war {Hennes Weisweiler}.',
			'schnitt' => 22334,
			'zahlen'  => array( array( '66', 'Tore von drei Mann', 'Rupp 25, Heynckes 24, Netzer 17.' ), array( '92', 'Tore insgesamt', 'Als Nächster kam Fortuna Düsseldorf mit 71.' ), array( '10:1', 'Höchster Sieg', 'Beim STV Horst-Emscher am 6. September 1964.' ) ),
			'partien' => 'Die Aufstiegsrunde',
			'spiele'  => array( array( 5, 1, 'bei Wormatia Worms', '29. Mai 1965' ), array( 1, 0, 'gegen Holstein Kiel', '5. Juni 1965' ), array( 1, 1, 'beim SSV Reutlingen', '13. Juni 1965' ), array( 7, 0, 'gegen den SSV Reutlingen', '16. Juni 1965' ), array( 2, 4, 'bei Holstein Kiel', '19. Juni 1965' ), array( 1, 1, 'gegen Wormatia Worms', '26. Juni 1965' ) ),
		),
	);
	return $alle[ $jahr ] ?? array();
}

/** [fritz-pliska|Fritz Pliska] wird ein Link auf die Seite des Spielers, {Hennes Weisweiler} einer auf die des Trainers. */
function dct_vorzeit_text( $text ) {
	$text = preg_replace_callback( '/\[([a-z-]+)\|([^\]]+)\]/u', fn( $m ) => isset( dct_gladbacher()[ $m[1] ] ) ? dct_gladbacher_link( dct_gladbacher()[ $m[1] ], $m[2] ) : esc_html( $m[2] ), $text );
	return preg_replace_callback( '/\{([^}]+)\}/u', fn( $m ) => dct_bank_link( $m[1] ), $text );
}

/** Die Trainer einer dieser Spielzeiten der Reihe nach. */
function dct_vorzeit_trainer( $jahr ) {
	$aus = array();
	foreach ( dct_vorzeit_baenke() as $b ) {
		if ( $b['von'] > 1948 && $b['von'] <= $jahr && $jahr <= $b['bis'] ) {
			$aus[] = implode( ' und ', $b['wer'] );
		}
	}
	return array_merge( $aus, 1963 === $jahr ? array( 'Hennes Weisweiler' ) : array() );
}

/**
 * Die Trainer von 1946 bis zum Aufstieg in die Bundesliga. „von“ und „bis“ sind Spielzeiten.
 *
 * Die Reihe steht bei Wikipedia unter „Namen und Zahlen“. Nur 1949/50 und 1950/51 sind dort vertauscht: Sottong trainierte 1949/50 noch Oberhausen (Quelle: RWO-Chronik),
 * und die Artikel von Schicks, Aben, Wicken und Grunert nennen Ditgens beim Aufstieg 1950 und Sottong danach.
 */
function dct_vorzeit_baenke() {
	$b = fn( $wer, $von, $bis, $zeit, $erfolg = '', $satz = '' ) => compact( 'wer', 'von', 'bis', 'zeit', 'erfolg', 'satz' );
	return array(
		$b( array( 'Hans Krätschmer' ), 1946, 1948, '1946 bis 1949', 'Meister der Bezirksliga 1947' ),
		$b( array( 'Heinz Ditgens', 'Paul Pohl' ), 1949, 1949, '1949 bis 1950', 'Aufstieg 1950', 'Beide hatten früher selbst für Gladbach gespielt.' ),
		$b( array( 'Werner Sottong' ), 1950, 1950, '1950 bis 1951', 'Abstieg 1951', 'Er kam von Rot-Weiß Oberhausen.' ),
		$b( array( 'Fritz Pliska' ), 1951, 1952, '1951 bis 1953', 'Aufstieg 1952', 'Er spielte auch selbst mit.' ),
		$b( array( 'Fritz Silken' ), 1953, 1954, '1953 bis 1955' ),
		$b( array( 'Klaus Dondorf' ), 1955, 1956, '1955 bis 1957', 'Abstieg 1957', 'Im zweiten Jahr kassierte Gladbach 112 Gegentore.' ),
		$b( array( 'Fritz Pliska' ), 1957, 1959, '1957 bis 1960', 'Aufstieg 1958' ),
		$b( array( 'Bernd Oles' ), 1960, 1961, '1960 bis 1962', 'Pokalsieger 1960', 'Er kam mitten in der Pokalrunde und gewann sie.' ),
		$b( array( 'Fritz Langner' ), 1962, 1963, 'Juli 1962 bis April 1964', '', 'Mit Herne war er 1959 Westmeister geworden. Aus Gladbach ging er zu Schalke.' ),
		$b( array( 'Hennes Weisweiler' ), 1964, 1964, 'ab April 1964', 'Aufstieg 1965' ),
	);
}

/** Der Abschnitt auf der Seite „Trainer“: wer vor der Bundesliga auf der Bank saß. */
function dct_vorzeit_baenke_html() {
	$plaetze = array_column( dct_urzeit(), 2, 0 );
	$html    = '';
	$namen   = array();
	foreach ( dct_vorzeit_baenke() as $nr => $b ) {
		if ( 1964 === $b['von'] ) {
			continue;
		}
		$ober  = array( 0, 0, 0 );
		$jahre = '';
		foreach ( range( $b['von'], $b['bis'] ) as $jahr ) {
			$z      = dct_vorzeit_spielzeit( $jahr );
			$erste  = $z && 'Oberliga West' === $z['klasse'];
			$ober   = $erste ? array( $ober[0] + $z['s'], $ober[1] + $z['u'], $ober[2] + $z['n'] ) : $ober;
			$inhalt = '<b><span class="screen-reader-text">Platz </span>' . (int) ( $z['platz'] ?? $plaetze[ $jahr ] ) . '</b><span>' . esc_html( dct_zeit_name( $jahr ) ) . '</span>';
			$jahre .= '<li' . ( $erste ? ' class="ist-erste"' : '' ) . '>' . ( $z ? '<a href="' . esc_url( dct_spielzeit_url( $jahr ) ) . '">' . $inhalt . '</a>' : '<p>' . $inhalt . '</p>' ) . '</li>';
		}
		$n     = array_sum( $ober );
		$namen = array_merge( $namen, $b['wer'] );
		$wer   = implode(
			' und ',
			array_map(
				function ( $name ) {
					$url = dct_bank_url( $name ) ?: dct_gladbacher_url( dct_duell_kurz( $name ) ); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- zuerst die Trainerseite, sonst die als Spieler
					return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
				},
				$b['wer']
			)
		);
		$html .= '<li id="v-' . (int) $nr . '"><div class="trainer__wer"><div><h3>' . $wer . '</h3><p>' . esc_html( $b['zeit'] ) . '</p></div>'
			. ( $n ? '<p class="trainer__zahl"><b>' . number_format( ( 3 * $ober[0] + $ober[1] ) / $n, 2, ',', '' ) . '</b><small class="screen-reader-text">Punkte je Spiel in der Oberliga</small></p>' : '' ) . '</div>'
			. '<ol class="vorbank__jahre">' . $jahre . '</ol>'
			. ( $n ? '<p class="trainer__bilanz">' . esc_html( $n . ' Spiele in der Oberliga: ' . dct_menge( $ober[0], 'Sieg', 'Siege' ) . ', ' . $ober[1] . ' Remis, ' . dct_menge( $ober[2], 'Niederlage', 'Niederlagen' ) ) . '</p>' : '' )
			. ( $b['satz'] ? '<p class="trainer__bilanz">' . esc_html( $b['satz'] ) . '</p>' : '' )
			. ( $b['erfolg'] ? '<p class="trainer__titel' . ( str_starts_with( $b['erfolg'], 'Abstieg' ) ? ' ist-ab' : '' ) . '">' . esc_html( $b['erfolg'] ) . '</p>' : '' ) . '</li>';
	}
	return '<section class="vorbank" aria-labelledby="t-vorher"><h2 class="ueberschrift" id="t-vorher">Und vor Weisweiler?</h2>'
		. '<p class="unterzeile">' . esc_html( dct_zahlwort( count( array_unique( $namen ) ), true ) . ' Trainer in 18 Jahren, Fritz Pliska gleich zweimal. Jede Kachel ist eine Spielzeit mit dem Platz am Ende, gefüllt in der Oberliga, weiß darunter. Rechts oben stehen die Punkte je Spiel in der Oberliga, drei für jeden Sieg.' ) . '</p>'
		. '<ol class="vorbank__liste">' . $html . '</ol>'
		. '<p class="vorbank__danach">' . dct_vorzeit_text( 'Im April 1964 übernahm {Hennes Weisweiler}. Ein Jahr später stieg Gladbach auf.' ) . '</p>' . dct_wege( array( array( dct_spielzeit_url( 1964 ), 'Zum Aufstieg 1964/65' ) ) )
		. '<p class="klein">Trainer: <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach/Namen_und_Zahlen#Trainer">Wikipedia</a>. Tabellen: RSSSF. Das ganze Jahr zählt für den, der es begonnen hat.</p></section>';
}

/** Eine dieser Spielzeiten mit der ganzen Tabelle, für die eigene Seite. Sonst null. */
function dct_vorzeit_spielzeit( $jahr ) {
	$v = array_column( dct_vorzeit(), null, 0 )[ $jahr ] ?? null;
	if ( ! $v ) {
		return null;
	}
	static $tabellen = null;
	$tabellen ??= wp_json_file_decode( get_template_directory() . '/daten/vorzeit.json', array( 'associative' => true ) )['tabellen'];
	$tabelle    = $tabellen[ $jahr ];
	$wir        = $tabelle[ $v[2] - 1 ];
	return array(
		'jahr'    => $jahr,
		'alt'     => true,
		'neu'     => false,
		'klasse'  => $v[1],
		'platz'   => $v[2],
		'vereine' => count( $tabelle ),
		's'       => $v[4],
		'u'       => $v[5],
		'n'       => $v[6],
		'tore'    => $v[7],
		'gegen'   => $v[8],
		'punkte'  => $wir[6] . ':' . $wir[7],
		'tabelle' => $tabelle,
		'titel'   => 1960 === $jahr ? array( 'Pokalsieger' ) : array(),
		'auf'     => 1 === $wir[8],
		'ab'      => -1 === $wir[8],
	) + dct_vorzeit_mehr( $jahr );
}

/** „9 Siege, 7 Unentschieden, 14 Niederlagen und 47:72 Tore. Das gab 25:35 Punkte.“ In der 2. Liga West sind nur Tore und Punkte überliefert. */
function dct_vorzeit_satz( $z ) {
	$tore = $z['tore'] . ':' . $z['gegen'] . ' Tore';
	return $z['s'] ? dct_menge( $z['s'], 'Sieg', 'Siege' ) . ', ' . $z['u'] . ' Unentschieden, ' . dct_menge( $z['n'], 'Niederlage', 'Niederlagen' ) . ' und ' . $tore . '. Das gab ' . $z['punkte'] . ' Punkte.' : $tore . ' und ' . $z['punkte'] . ' Punkte.';
}

/** Der Satz für Google, 120 bis 155 Zeichen. */
function dct_vorzeit_beschreibung( $z ) {
	$ende = $z['s'] ? dct_menge( $z['s'], 'Sieg', 'Siege' ) . ', ' . $z['u'] . ' Remis, ' . dct_menge( $z['n'], 'Niederlage', 'Niederlagen' ) . '.' : $z['tore'] . ':' . $z['gegen'] . ' Tore und ' . $z['punkte'] . ' Punkte.';
	return 'Borussia Mönchengladbach ' . dct_zeit_name( $z['jahr'] ) . ' in der ' . $z['klasse'] . ': die ganze Tabelle, Trainer, Mannschaft und was passiert ist. ' . $ende;
}

/** Die Kacheln: was auffiel, dazu die Zuschauer, verglichen mit dem Jahr davor. */
function dct_vorzeit_kacheln( $z ) {
	$aus = $z['zahlen'];
	if ( ! empty( $z['schnitt'] ) ) {
		$davor = dct_vorzeit_mehr( $z['jahr'] - 1 )['schnitt'] ?? 0;
		$mehr  = round( ( $z['schnitt'] - $davor ) / 100 ) * 100;
		$satz  = 'So viele kamen im Schnitt zu einem Heimspiel.';
		if ( $davor ) {
			$satz = 'Im Schnitt je Heimspiel, rund ' . number_format( abs( $mehr ), 0, ',', '.' ) . ( $mehr > 0 ? ' mehr' : ' weniger' ) . ' als im Jahr davor.';
		}
		$aus[] = array( number_format( $z['schnitt'], 0, ',', '.' ), 'Zuschauer', $satz );
	}
	return $aus;
}

/** Kästchen in Blöcken zu zehn, damit man sie zählen kann: $arten ist array( Klasse => Zahl ). */
function dct_kaestchen( $arten ) {
	$alle = array();
	foreach ( $arten as $art => $zahl ) {
		$alle = array_merge( $alle, array_fill( 0, $zahl, '<i class="ist-' . $art . '"></i>' ) );
	}
	return '<p class="kaestchen" aria-hidden="true"><span>' . implode( '</span><span>', array_map( 'implode', array_chunk( $alle, 10 ) ) ) . '</span></p>';
}

/** Wer auf- und abstieg, als Satz unter der Tabelle. */
function dct_vorzeit_wege( $z ) {
	$namen = fn( $ende ) => array_column( array_filter( $z['tabelle'], fn( $t ) => $ende === $t[8] ), 0 );
	$auf   = $namen( 1 );
	$ab    = $namen( -1 );
	$satz  = array();
	if ( $auf ) {
		$satz[] = ( 1962 === $z['jahr'] ? 'In die Bundesliga kamen ' : ( count( $auf ) > 1 ? 'Aufgestiegen sind ' : 'Aufgestiegen ist ' ) ) . dct_aufzaehlung( $auf ) . '.';
	}
	if ( $ab ) {
		$satz[] = ( count( $ab ) > 1 ? 'Abgestiegen sind ' : 'Abgestiegen ist ' ) . dct_aufzaehlung( $ab ) . '.';
	}
	return implode( ' ', $satz );
}

/** Foto für eine dieser Spielzeiten: Schlüssel im Fotolager oder Nummer aus dem Album. */
function dct_vorzeit_foto( $jahr ) {
	$fest = array( 1956 => 'toni-turek-1954', 1962 => 'kiel1963-dresbach', 1963 => 'kiel1963-zweikampf', 1964 => 'kiel1965-heynckes-netzer' );
	if ( isset( $fest[ $jahr ] ) ) {
		return $fest[ $jahr ];
	}
	$kull = array_keys( array_filter( dct_saisonfoto_vorrat(), fn( $f ) => 'boekelberg' === $f['wo'] && 1951 === $f['jahr'] ) );
	return $jahr < 1952 && $kull ? $kull[ ( $jahr - 1949 ) % count( $kull ) ] : null;
}

/** Die Gladbacher dieser Spielzeit, von denen es eine eigene Seite gibt. Die Liste ist nicht vollständig. */
function dct_vorzeit_kader( $z ) {
	$alle = dct_mannschaft( $z['jahr'] );
	if ( ! $alle ) {
		return '';
	}
	$html = '';
	foreach ( dct_mannschaft_gruppen( $alle, $z['jahr'] ) as $name => $liste ) {
		$html .= '<div><h3>' . $name . '</h3><ul role="list">' . $liste . '</ul></div>';
	}
	return '<section class="saisonkader" aria-labelledby="z-mannschaft"><h2 class="ueberschrift" id="z-mannschaft">' . esc_html( dct_zahlwort( count( $alle ), true ) . ' aus der Mannschaft' ) . '</h2><div class="saisonkader__teile">' . $html . '</div><p class="klein">'
		. 'Alter am 1. August. Hier steht, wer bei uns eine eigene Seite hat, das sind nicht alle aus dieser Saison. Daten: Wikidata (CC0) und Wikipedia.' . dct_lager_portraet_satz() . '</p>'
		. ( dct_seite_url( 'gladbacher' ) ? '<p><a class="pfeil" href="' . esc_url( dct_seite_url( 'gladbacher' ) ) . '">Alle Gladbacher</a></p>' : '' ) . '</section>';
}

/** Alle 16 zum Springen: Platz und Jahr, die zweite Liga blasser. */
function dct_vorzeit_wand( $hier ) {
	$html = '';
	foreach ( dct_vorzeit() as $v ) {
		$inhalt = '<b aria-hidden="true">' . $v[2] . '</b><span>' . esc_html( dct_zeit_name( $v[0] ) ) . '<span class="screen-reader-text">' . esc_html( ', ' . dct_spielzeit_rang( dct_vorzeit_spielzeit( $v[0] ) ) ) . '</span></span>';
		$html  .= '<li' . ( 'Oberliga West' === $v[1] ? '' : ' class="ist-zweite"' ) . '><a href="' . esc_url( dct_spielzeit_url( $v[0] ) ) . '"' . ( $hier === $v[0] ? ' aria-current="page"' : '' ) . '>' . $inhalt . '</a></li>';
	}
	return '<nav class="vorwand" aria-labelledby="z-wand"><h2 class="ueberschrift" id="z-wand">Die Jahre vor der Bundesliga</h2><p class="vorwand__satz">Die große Zahl ist der Platz am Ende, grau in der zweiten Liga.</p><ol>' . $html . '</ol></nav>';
}
