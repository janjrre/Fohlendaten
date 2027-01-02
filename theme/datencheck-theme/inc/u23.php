<?php
/**
 * Seite „Die U23“ (/die-u23/): Gladbachs zweite Mannschaft seit 1980, jede Saison als Säule, ab 1997/98 jedes Ligaspiel zum Aufklappen.
 * Zahlen in daten/u23.json, was die Spalten heißen, steht dort unter „hinweis“. Nach der Saison eine Zeile an „spielzeiten“ hängen und die Spiele unter „spiele“ eintragen.
 */
defined( 'ABSPATH' ) || exit;

/** Die Datei mit allen Zahlen. */
function dct_u23_daten() {
	static $d = null;
	if ( null === $d ) {
		$d = json_decode( (string) file_get_contents( get_theme_file_path( 'daten/u23.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- eigene Datei im Theme
		$d = is_array( $d ) ? $d : array();
	}
	return $d;
}

/** Die Spielzeiten, von denen wir jedes Spiel haben: Jahr => Liga, Platz, Bilanz, Tore, Punkte und was danach kam (auf, ab oder leer). */
function dct_u23_spielzeiten() {
	$aus = array();
	foreach ( dct_u23_daten()['spielzeiten'] ?? array() as $z ) {
		$aus[ $z[0] ] = array(
			'stufe' => $z[1],
			'liga'  => $z[2],
			'platz' => $z[3],
			's'     => $z[4],
			'u'     => $z[5],
			'n'     => $z[6],
			'tore'  => array( $z[7], $z[8] ),
			'p'     => $z[9],
			'dann'  => $z[10],
		);
	}
	return $aus;
}

/** Alle Ligaspiele als Liste, eins nach dem anderen. Gestrichene bleiben draußen, wenn $alle nicht gesetzt ist. */
function dct_u23_spiele( $jahr = 0, $alle = false ) {
	static $liste = null;
	$liste ??= dct_spiele_liste( dct_u23_daten()['spiele'] ?? array() );
	return array_filter( $liste, fn( $s ) => ( ! $jahr || $s['jahr'] === $jahr ) && ( $alle || 'x' !== $s['art'] ) );
}

/** Aus Jahr => Gegner, zu Hause, auswärts wird eine Liste mit einem Eintrag je Spiel. Die Frauen und die Jugend nehmen sie auch. */
function dct_spiele_liste( $saisons ) {
	$liste = array();
	foreach ( $saisons as $jahr => $gegner ) {
		foreach ( $gegner as $g ) {
			foreach ( array( 1, 2 ) as $ort ) {
				if ( ! empty( $g[ $ort ] ) ) {
					$liste[] = array( 'jahr' => (int) $jahr, 'gegner' => $g[0], 'heim' => 1 === $ort, 'tore' => $g[ $ort ][0], 'gegen' => $g[ $ort ][1], 'art' => $g[ $ort ][2] ?? '', 'tag' => $g[ $ort ][3] ?? '' );
				}
			}
		}
	}
	return $liste;
}

/**
 * Alle Spiele von U23, Frauen, U19 und U17, deren Tag wir kennen, das älteste zuerst. Gestrichene bleiben draußen.
 * Die Tage der Ligaspiele von U23 und Frauen stehen in daten/spieltage.json, die aus dem DFB-Pokal und der Relegation in daten/frauen.json unter „tage“. Im Niederrheinpokal und bei der Jugend steht der Tag gleich neben dem Ergebnis.
 */
function dct_spiele_mit_tag() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus  = array();
	$tage = json_decode( (string) file_get_contents( get_theme_file_path( 'daten/spieltage.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- eigene Datei im Theme
	$f    = dct_frauen_daten();
	foreach ( array( 'u23' => array( dct_u23_spiele(), dct_u23_spielzeiten(), 'liga' ), 'frauen' => array( dct_spiele_liste( $f['spiele'] ?? array() ), dct_frauen_spielzeiten(), 'name' ) ) as $wer => list( $spiele, $zeiten, $feld ) ) {
		$tag = array();
		foreach ( $tage[ $wer ] ?? array() as $jahr => $liste ) {
			foreach ( $liste as $z ) {
				$tag[ $jahr ][ $z[1] ][ $z[2] ] = $z[0];
			}
		}
		foreach ( $spiele as $s ) {
			$wann = $tag[ $s['jahr'] ][ $s['gegner'] ][ (int) $s['heim'] ] ?? '';
			if ( $wann ) {
				$aus[] = array( 'tag' => $wann, 'wer' => $wer, 'wett' => $zeiten[ $s['jahr'] ][ $feld ], 'zusatz' => 'w' === $s['art'] ? 'am grünen Tisch entschieden' : '' ) + $s;
			}
		}
	}
	$frauen = fn( $wann, $jahr, $wett, $gegner, $heim, $e, $zusatz = '' ) => array( 'tag' => $wann, 'wer' => 'frauen', 'wett' => $wett, 'zusatz' => $zusatz, 'jahr' => (int) $jahr, 'gegner' => $gegner, 'heim' => (bool) $heim, 'tore' => $e[0], 'gegen' => $e[1], 'art' => '' );
	foreach ( $f['tage']['pokal'] ?? array() as $jahr => $liste ) {
		foreach ( array_filter( $liste ) as $i => $wann ) {
			$p     = $f['pokal'][ $jahr ][ $i ];
			$aus[] = $frauen( $wann, $jahr, 'DFB-Pokal, ' . $p[0], $p[1], $p[2], $p[3], $p[4] ?? '' );
		}
	}
	foreach ( $f['tage']['danach'] ?? array() as $jahr => $liste ) {
		foreach ( $liste as $i => $wann ) {
			$aus[] = $frauen( $wann, $jahr, $f['danach'][ $jahr ][0], $f['danach'][ $jahr ][1], ! $i, $f['danach'][ $jahr ][ 2 + $i ] );
		}
	}
	foreach ( $f['niederrhein'] ?? array() as $jahr => $liste ) {
		foreach ( $liste as $p ) {
			if ( $p[5] && $p[3] ) {
				$aus[] = $frauen( $p[5], $jahr, 'Niederrheinpokal, ' . $p[0], $p[1], $p[2], $p[3], $p[4] );
			}
		}
	}
	$aus = array_merge( $aus, dct_jugend_mit_tag() );
	usort( $aus, fn( $a, $b ) => $a['tag'] <=> $b['tag'] );
	return $aus;
}

/** Siege, Unentschieden, Niederlagen, Tore und Gegentore. */
function dct_u23_bilanz( $spiele ) {
	$b = array( 0, 0, 0, 0, 0 );
	foreach ( $spiele as $s ) {
		++$b[ $s['tore'] > $s['gegen'] ? 0 : ( $s['tore'] === $s['gegen'] ? 1 : 2 ) ];
		$b[3] += $s['tore'];
		$b[4] += $s['gegen'];
	}
	return $b;
}

/** Jeder Gegner mit seiner Bilanz, der häufigste zuerst. */
function dct_u23_gegner() {
	$aus = array();
	foreach ( dct_u23_spiele() as $s ) {
		$aus[ $s['gegner'] ][] = $s;
	}
	uasort( $aus, fn( $a, $b ) => count( $b ) <=> count( $a ) );
	return array_map( 'dct_u23_bilanz', $aus );
}

/** Der höchste Sieg oder die höchste Niederlage. Gibt es das Ergebnis mehrmals, kommen alle mit. */
function dct_u23_hoechste( $spiele, $sieg = true ) {
	$d      = fn( $s ) => $sieg ? $s['tore'] - $s['gegen'] : $s['gegen'] - $s['tore'];
	$spiele = array_values( array_filter( $spiele, fn( $s ) => $d( $s ) > 0 && ! $s['art'] ) );
	usort( $spiele, fn( $a, $b ) => array( $d( $b ), $b['tore'] + $b['gegen'] ) <=> array( $d( $a ), $a['tore'] + $a['gegen'] ) );
	return array_filter( $spiele, fn( $s ) => $s['tore'] === $spiele[0]['tore'] && $s['gegen'] === $spiele[0]['gegen'] );
}

/** „5:0 gegen Düren“. War es auswärts, steht das dahinter. */
function dct_u23_nennen( $spiele ) {
	$wo = array();
	foreach ( $spiele as $s ) {
		$wo[ $s['gegner'] ][] = $s['heim'];
	}
	$wer = array_map( fn( $g, $h ) => $g . ( count( $h ) > 1 ? ' (zu Hause und auswärts)' : ( $h[0] ? '' : ' (auswärts)' ) ), array_keys( $wo ), $wo );
	$aus = array_pop( $wer );
	$s   = current( $spiele );
	return $s['tore'] . ':' . $s['gegen'] . ' gegen ' . ( $wer ? implode( ', ', $wer ) . ' und ' : '' ) . $aus;
}

/** Was man zu einer Saison wissen muss, damit die Zahlen stimmen. Belege: die Saisonartikel der Wikipedia. */
function dct_u23_hinweise() {
	return array(
		1999 => 'Am 1. Mai 2000 stand die Zweite zu Hause im Endspiel um den Niederrheinpokal. Nach Verlängerung verlor sie 0:1 gegen Wuppertal.',
		2002 => 'Der Rheydter SV hörte nach neun Spieltagen auf. Gegen Gladbach hatte er da noch nicht gespielt.',
		2003 => 'In Bergisch Gladbach endete es 0:0. Gewertet wurde das Spiel später als 0:2.',
		2004 => 'Fortuna Köln stieg nach 18 Spieltagen aus. Gladbachs 4:0 dort wurde gestrichen.',
		2005 => 'Yurdumspor Köln ging mitten in der Saison pleite. Gladbachs 2:0 wurde gestrichen.',
		2006 => 'Die Regionalliga war damals noch die dritte Liga. Höher spielte die Zweite nie.',
		2009 => 'Platz 16 hieß eigentlich Abstieg. Essen, Bonn und Mannheim bekamen aber keine Lizenz, und Gladbach blieb drin.',
		2014 => 'Als Meister musste Gladbach noch in zwei Aufstiegsspiele gegen Bremen II: 0:0 und 0:2 nach Verlängerung.',
		2016 => 'In Ahlen wurde beim Stand von 3:2 für Gladbach abgebrochen. Gewertet wurde das Spiel als 2:0.',
		2019 => 'Wegen Corona war nach 24 Spielen Schluss. Das 2:1 in Wattenscheid wurde gestrichen, der Verein war pleite.',
		2022 => 'In Aachen wurde beim Stand von 1:0 für Gladbach abgebrochen. Gewertet wurde das Spiel als 2:0.',
		2024 => 'Türkspor Dortmund und Uerdingen hörten vor dem Ende auf. Gladbachs drei Spiele gegen sie wurden gestrichen. Zwei Ergebnisse stehen bei der Wikipedia anders, das 1:0 in Düren und das 0:4 gegen Köln II. Nur mit unseren geht die Tabelle auf.',
	);
}

/** Der Saisonartikel der Wikipedia, aus dem die Ergebnisse stammen. */
function dct_u23_quelle( $jahr ) {
	$zeit = 1999 === $jahr ? '1999/2000' : dct_zeit_name( $jahr );
	$liga = $jahr < 2008 && 2006 !== $jahr ? 'Oberliga_Nordrhein' : ( $jahr < 2012 ? 'Regionalliga' : 'Regionalliga_West' );
	$name = "Fußball-{$liga}_$zeit";
	return 'https://de.wikipedia.org/wiki/' . str_replace( '%2F', '/', rawurlencode( $name ) );
}

/** Jede Saison seit 1980: Jahr => Liga, Platz und die wievielte Liga das damals war. */
function dct_u23_plaetze() {
	$alle = array();
	foreach ( dct_u23_daten()['frueher'] ?? array() as $z ) {
		$alle[ $z[0] ] = array( $z[2], $z[3], $z[1] );
	}
	foreach ( dct_u23_spielzeiten() as $jahr => $z ) {
		$alle[ $jahr ] = array( $z['liga'], $z['platz'], $z['stufe'] );
	}
	return $alle;
}

/** Dieselben Säulen klein, fürs Archiv. */
function dct_u23_silhouette() {
	$html  = '';
	$alle  = dct_u23_plaetze();
	$breit = 232 / max( 1, count( $alle ) );
	foreach ( array_values( $alle ) as $i => $z ) {
		$hoch  = round( 108 * ( 19 - $z[1] ) / 18, 1 );
		$html .= '<rect x="' . round( 4 + $breit * $i, 2 ) . '" y="' . ( 114 - $hoch ) . '" width="' . round( $breit - 1.2, 2 ) . '" height="' . $hoch . '"' . ( 1 === $z[1] ? ' class="ist-auf"' : '' ) . '/>';
	}
	return '<svg class="frauen__klein" viewBox="0 0 240 120" aria-hidden="true" focusable="false">' . $html . '</svg>';
}

/** Jede Saison seit 1980 als Säule: je höher, desto besser der Platz. */
function dct_u23_saeulen() {
	$alle = dct_u23_plaetze();
	$html = '';
	foreach ( $alle as $jahr => list( $liga, $platz, $stufe ) ) {
		$art   = 1 === $platz ? 'ist-erster' : ( 3 === $stufe ? 'ist-oben' : '' );
		$html .= '<li style="--p:' . $platz . '"' . ( $art ? ' class="' . $art . '"' : '' ) . '><span class="screen-reader-text">' . esc_html( dct_zeit_name( $jahr ) . ', ' . $liga . ', Platz ' . $platz ) . '</span><b aria-hidden="true">' . $platz . '</b></li>';
	}
	$linien = '';
	foreach ( array( 1, 5, 10, 15 ) as $platz ) {
		$linien .= '<span style="--p:' . $platz . '">' . $platz . '.</span>';
	}
	$erst  = (int) array_key_first( $alle );
	$marke = '';
	foreach ( array( array( 1980, 1997, 'Verbandsliga', 'Niederrhein' ), array( 1997, 2008, 'Oberliga', 'Nordrhein' ), array( 2008, $erst + count( $alle ), 'Regionalliga', 'West' ) ) as list( $von, $bis, $liga, $wo ) ) {
		$marke .= '<span style="--n:' . ( $bis - $von ) . '"><b>' . esc_html( $liga ) . '</b> ' . esc_html( $wo ) . '<small>seit ' . $von . '</small></span>';
	}
	return '<div class="zweite__bild" style="--anzahl:' . count( $alle ) . '"><div><p class="zweite__linien" aria-hidden="true">' . $linien . '</p><ol>' . $html . '</ol></div><p class="zweite__ligen" aria-hidden="true">' . $marke . '</p></div>';
}

/** Ein Streifen aus lauter Spielen: gewonnen, unentschieden, verloren. */
function dct_u23_streifen( $s, $u, $n ) {
	$html = '';
	foreach ( array( 's' => $s, 'u' => $u, 'n' => $n ) as $art => $zahl ) {
		$html .= $zahl ? '<i class="ist-' . $art . '" style="--n:' . $zahl . '"></i>' : '';
	}
	return '<span class="zweite__streifen" style="--alle:' . ( $s + $u + $n ) . '" aria-hidden="true">' . $html . '</span>';
}

/** Ein Ergebnis in der Tafel, Gladbachs Tore vorn. */
function dct_u23_ergebnis( $e ) {
	if ( ! $e ) {
		return '<td><b class="ist-leer"><span aria-hidden="true">–</span><span class="screen-reader-text">nicht gespielt</span></b></td>';
	}
	$art = $e[2] ?? '';
	$wie = 'x' === $art ? 'ist-x' : ( $e[0] > $e[1] ? 'ist-s' : ( $e[0] === $e[1] ? 'ist-u' : 'ist-n' ) );
	return '<td><b class="' . $wie . '">' . (int) $e[0] . ':' . (int) $e[1] . ( 'w' === $art ? '<sup aria-hidden="true">*</sup>' : '' ) . ( $art ? '<span class="screen-reader-text">, ' . ( 'x' === $art ? 'gestrichen' : 'so gewertet' ) . '</span>' : '' ) . '</b></td>';
}

/** Eine Saison der U23. */
function dct_u23_saison( $jahr, $z ) {
	$quellen = array( 'Wikipedia, ' . dct_zeit_name( $jahr ) => dct_u23_quelle( $jahr ) );
	if ( 1999 === $jahr ) {
		$quellen['zum Niederrheinpokal'] = 'https://de.wikipedia.org/wiki/Niederrheinpokal';
	}
	return dct_saison_klappe( $jahr, $z, dct_u23_daten()['spiele'][ $jahr ] ?? array(), dct_u23_hinweise()[ $jahr ] ?? '', $quellen );
}

/**
 * Eine Saison zum Aufklappen: oben die Zeile mit Platz, Streifen und Toren, darunter alle Spiele. Die Frauen nehmen sie auch.
 * $mehr sind weitere Zeilen für die Liste rechts (etwa der Pokal), $ohne ist der Satz, wenn die Ligaspiele fehlen. Gibt es gar nichts aufzuklappen, bleibt nur die Zeile.
 */
function dct_saison_klappe( $jahr, $z, $gegner, $hinweis, $quellen, $mehr = array(), $ohne = '' ) {
	$spiele = array_filter( dct_spiele_liste( array( $jahr => $gegner ) ), fn( $s ) => 'x' !== $s['art'] );
	$so     = fn( $b ) => dct_menge( $b[0], 'Sieg', 'Siege' ) . ', ' . $b[1] . ' Remis, ' . dct_menge( $b[2], 'Niederlage', 'Niederlagen' );
	$dann   = array( 'auf' => 'Aufstieg', 'ab' => 'Abstieg' )[ $z['dann'] ] ?? '';
	$zeile  = '<span class="zweite__platz' . ( 1 === $z['platz'] ? ' ist-erster' : '' ) . '"><span class="screen-reader-text">Platz </span>' . (int) $z['platz'] . '</span>'
		. '<span class="zweite__jahr"><b>' . esc_html( dct_zeit_name( $jahr ) ) . '</b> <small>' . esc_html( $z['liga'] . ( $dann ? ', ' . $dann : '' ) ) . '</small></span>'
		. dct_u23_streifen( $z['s'], $z['u'], $z['n'] )
		. '<span class="zweite__tore"><span class="screen-reader-text">' . esc_html( $so( array( $z['s'], $z['u'], $z['n'] ) ) ) . ', Tore </span>' . esc_html( implode( ':', $z['tore'] ) ) . '</span>';
	$id     = 'saison-' . str_replace( '/', '-', dct_zeit_name( $jahr ) );
	if ( ! $gegner && ! $mehr ) {
		return '<div class="zweite__saison ist-nur-zeile" id="' . esc_attr( $id ) . '">' . $zeile . '</div>';
	}
	$tafel = '';
	foreach ( $gegner as $g ) {
		$tafel .= '<tr><th scope="row">' . esc_html( $g[0] ) . '</th>' . dct_u23_ergebnis( $g[1] ) . dct_u23_ergebnis( $g[2] ) . '</tr>';
	}
	$tafel = $tafel ? '<table class="zweite__tafel"><caption class="screen-reader-text">' . esc_html( 'Alle Spiele ' . dct_zeit_name( $jahr ) ) . '</caption><thead><tr><th scope="col"><span class="screen-reader-text">Gegner</span></th><th scope="col">Zu Hause</th><th scope="col">Auswärts</th></tr></thead><tbody>' . $tafel . '</tbody></table>' : '<p class="zweite__ohne">' . esc_html( $ohne ) . '</p>';
	$hoch  = dct_u23_hoechste( $spiele );
	$tief  = dct_u23_hoechste( $spiele, false );
	$dl    = '';
	foreach ( array_filter( array_merge( array(
		'Punkte'             => $z['p'] . ' aus ' . ( $z['s'] + $z['u'] + $z['n'] ) . ' Spielen',
		'Zu Hause'           => $spiele ? $so( dct_u23_bilanz( array_filter( $spiele, fn( $s ) => $s['heim'] ) ) ) : '',
		'Auswärts'           => $spiele ? $so( dct_u23_bilanz( array_filter( $spiele, fn( $s ) => ! $s['heim'] ) ) ) : '',
		( $mehr ? 'Höchster Ligasieg' : 'Höchster Sieg' ) => $hoch ? dct_u23_nennen( $hoch ) : '',
		( $mehr ? 'Höchste Liganiederlage' : 'Höchste Niederlage' ) => $tief ? dct_u23_nennen( $tief ) : '',
	), $mehr ) ) as $was => $wert ) {
		$dl .= '<div><dt>' . esc_html( $was ) . '</dt><dd>' . esc_html( $wert ) . '</dd></div>';
	}
	$links = '';
	foreach ( $quellen as $name => $url ) {
		$links .= ( $links ? ', ' : '' ) . '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>';
	}
	return '<details class="zweite__saison" id="' . esc_attr( $id ) . '"><summary>' . $zeile . '</summary><div class="zweite__innen">' . $tafel
		. '<div class="zweite__dazu">' . ( $hinweis ? '<p>' . esc_html( $hinweis ) . '</p>' : '' ) . '<dl>' . $dl . '</dl>' . ( $links ? '<p class="klein">Ergebnisse: ' . $links . '</p>' : '' ) . '</div></div></details>';
}

/** Große Tage. Jeder Eintrag: wann, große Zahl und was sie zählt (oder leer, dann steht dort ein Foto), Überschrift, Text, Quellen, Foto. */
function dct_u23_tage() {
	$wiki = fn( $name, $artikel ) => array( $name, 'https://de.wikipedia.org/wiki/' . str_replace( '%2F', '/', rawurlencode( $artikel ) ) );
	$bmg  = $wiki( 'Wikipedia zum Verein', 'Borussia_Mönchengladbach' );
	return array(
		array( '15. August 1997', '', '', 'Zwei Mannschaften, ein Abend, zweimal raus', 'Ein einziges Mal stand die Zweite in der ersten Runde des DFB-Pokals. Dafür hatte sie im Endspiel um den Niederrheinpokal Oberhausen im Elfmeterschießen geschlagen. Am Bökelberg verlor sie 0:1 gegen den VfB Stuttgart. Um dieselbe Uhrzeit spielten die Profis in Hannover. Nach Verlängerung stand es 1:1, im Elfmeterschießen flogen auch sie raus.', array( $wiki( 'Wikipedia zum DFB-Pokal', 'DFB-Pokal_1997/98' ), $wiki( 'zum Niederrheinpokal', 'Niederrheinpokal' ) ), 'boekelberg1999' ),
		array( '1999/00', '11:0', 'gegen Teveren', 'Elf Tore in einem Spiel', 'Höher hat die Zweite seit 1997 kein Ligaspiel gewonnen. Germania Teveren wurde am Ende Letzter. Auswärts war es viel knapper, dort hieß es nur 3:2.', array( $wiki( 'Wikipedia', 'Fußball-Oberliga_Nordrhein_1999/2000' ) ), '' ),
		array( '2006 bis 2008', '86', 'Tore in einer Saison', 'Rauf, runter, wieder rauf', 'Am 27. Mai 2006 stieg die Zweite in die Regionalliga auf, damals die dritte Liga. Dort hießen die Gegner St. Pauli, Dresden und Magdeburg, und nach einem Jahr ging es wieder runter. Im Jahr darauf wurde Gladbach sofort wieder Meister, mit 86 Toren. Mehr waren es in keiner Saison seit 1997.', array( $bmg ), '' ),
		array( 'Sommer 2010', '16.', 'Platz', 'Abgestiegen und doch geblieben', 'Gladbach wurde Sechzehnter und war damit eigentlich abgestiegen. Dann bekamen Rot-Weiss Essen, der Bonner SC und Waldhof Mannheim keine Lizenz. Die Zweite blieb drin und wurde im Jahr danach Fünfter.', array( $wiki( 'Wikipedia zur Saison', 'Fußball-Regionalliga_2009/10' ), $bmg ), '' ),
		array( '17. Mai 2015', '4:0', 'gegen Uerdingen', 'Meister, aber nicht aufgestiegen', 'Mit dem 4:0 gegen Uerdingen war die Meisterschaft sicher. Für die dritte Liga reichte das nicht, denn die Meister mussten noch in zwei Aufstiegsspiele. Bei Werder Bremen II stand es am Ende 0:0. Im Borussia-Park verlor Gladbach 0:2 nach Verlängerung.', array( $wiki( 'Wikipedia zur Saison', 'Fußball-Regionalliga_West_2014/15' ), $bmg ), '' ),
		array( '2016 und 2022', '', '', 'Erst eine Flasche, dann ein Becher', 'In Ahlen führte Gladbach in der 93. Minute 3:2. Aus Ärger über das Gegentor schoss Ahlens Co-Trainer eine Trinkflasche weg, sie traf den Schiedsrichterassistenten. Sechs Jahre später flog in Aachen ein Becher von den Rängen und verletzte einen Linienrichter, da stand es 1:0 für Gladbach. Beide Spiele wurden abgebrochen, beide wurden mit 2:0 für Gladbach gewertet.', array( $wiki( 'Wikipedia zur Saison 2016/17', 'Fußball-Regionalliga_West_2016/17' ), $wiki( 'zur Saison 2022/23', 'Fußball-Regionalliga_West_2022/23' ) ), 'werse-2019' ),
		array( '25. April 2025', '', '', 'Ein Heimspiel voller Gäste', 'Gegen den MSV Duisburg zog die Zweite aus dem Grenzlandstadion in den Borussia-Park um. 16.069 der 20.893 Zuschauer hielten zu den Gästen. Duisburg gewann 1:0 und war Meister. Zu den anderen 16 Heimspielen der Saison kamen zusammen 8.075 Menschen.', array( $wiki( 'Wikipedia', 'Fußball-Regionalliga_West_2024/25' ) ), 'park2021-luftbild' ),
	);
}
