<?php
/**
 * Seite „Jahrhundertelf“: die Elf, die Gladbachs Fans im Jahr 2000 wählten, zum Umstellen, und alle Auszeichnungen von Gladbachern.
 * Quellen: Wikipedia (Jahrhundertelf, Mannschaft des Jahres), RSSSF (Torschützenkönige, Fußballer des Jahres, Goldener Ball), DFB (Hall of Fame).
 * Spiele, Tore und Jahre kommen aus gladbacher.json und dem eigenen Spielarchiv.
 */
defined( 'ABSPATH' ) || exit;

/** Die gewählte Elf, hinten angefangen, in jeder Reihe von links nach rechts. Wer links und wer rechts spielt, war nicht Teil der Wahl. */
function dct_jelf() {
	return array( 'wolfgang-kleff', 'patrik-andersson', 'wilfried-hannes', 'hans-guenter-bruns', 'berti-vogts', 'herbert-wimmer', 'stefan-effenberg', 'guenter-netzer', 'rainer-bonhof', 'jupp-heynckes', 'allan-simonsen' );
}

/** Formationen: je Platz der Mannschaftsteil und die Lage auf dem Feld in Prozent, von links und von oben. */
function dct_jelf_formationen() {
	$tor  = array( array( 'Tor', 50, 87 ) );
	$vier = array( array( 'Abwehr', 12, 62 ), array( 'Abwehr', 37, 66 ), array( 'Abwehr', 63, 66 ), array( 'Abwehr', 88, 62 ) );
	$drei = array( array( 'Abwehr', 21, 64 ), array( 'Abwehr', 50, 67 ), array( 'Abwehr', 79, 64 ) );
	$reihe = fn( $teil, $y, ...$x ) => array_map( fn( $a ) => array( $teil, $a, $y + ( abs( $a - 50 ) > 30 && 'Mittelfeld' === $teil ? -4 : 0 ) ), $x );
	return array(
		'4-4-2' => array_merge( $tor, $vier, $reihe( 'Mittelfeld', 41, 12, 37, 63, 88 ), $reihe( 'Sturm', 13, 32, 68 ) ),
		'4-3-3' => array_merge( $tor, $vier, $reihe( 'Mittelfeld', 41, 24, 50, 76 ), $reihe( 'Sturm', 14, 15, 50, 85 ) ),
		'3-5-2' => array_merge( $tor, $drei, array( array( 'Mittelfeld', 11, 35 ), array( 'Mittelfeld', 31, 41 ), array( 'Mittelfeld', 50, 47 ), array( 'Mittelfeld', 69, 41 ), array( 'Mittelfeld', 89, 35 ) ), $reihe( 'Sturm', 13, 32, 68 ) ),
		'3-4-3' => array_merge( $tor, $drei, $reihe( 'Mittelfeld', 41, 12, 37, 63, 88 ), $reihe( 'Sturm', 14, 15, 50, 85 ) ),
	);
}

/** „1965 bis 1979“, „1987 bis 1990 und 1994 bis 1998“, „seit 2021“ */
function dct_jelf_jahre( $e ) {
	return dct_aufzaehlung( array_map( fn( $z ) => null === $z[1] ? 'seit ' . $z[0] : ( $z[1] === $z[0] ? (string) $z[0] : $z[0] . ' bis ' . $z[1] ), $e['z'] ) );
}

/** Kurzer Name fürs Feld: der Nachname, bei zwei gleichen Nachnamen mit Anfangsbuchstaben. */
function dct_jelf_kurz( $e ) {
	static $doppelt = null;
	if ( null === $doppelt ) {
		$doppelt = array_filter( array_count_values( array_map( 'dct_gladbacher_nach', dct_gladbacher() ) ), fn( $n ) => $n > 1 );
	}
	$nach = dct_gladbacher_nach( $e );
	return isset( $doppelt[ $nach ] ) && ! in_array( $e['id'], dct_jelf(), true ) ? mb_substr( $e['n'], 0, 1 ) . '. ' . $nach : $nach;
}

/** Kürzel für den Link: die Nummer bei Wikidata, sie ändert sich nie. Wer dort fehlt, behält seine Adresse. */
function dct_jelf_schluessel( $e ) {
	return preg_match( '/^Q(\d+)$/', (string) $e['wd'], $m ) ? base_convert( $m[1], 10, 36 ) : $e['id'];
}

/** Die Zahl der Meisterschaften mit Gladbach. */
function dct_jelf_meister( $e ) {
	return preg_match( '/Meister ([\d, ]+)/', (string) $e['titel'], $m ) ? count( array_filter( array_map( 'intval', explode( ',', $m[1] ) ) ) ) : 0;
}

/**
 * Alle Gladbacher zum Aufstellen: array( Schlüssel, Name, kurz, Jahre, Teil, Spiele, Tore, Meisterschaften, erstes Jahr, letztes Jahr, Foto, Adresse ).
 * Nach Ligaspielen, wer am meisten hat zuerst.
 */
function dct_jelf_auswahl() {
	$aus = array();
	$url = trailingslashit( dct_seite_url( 'gladbacher' ) );
	$weg = dct_lager() ? preg_replace( '~[^/]+$~', '', dct_lager_url( current( dct_lager() ), '160' ) ) : '';
	foreach ( dct_gladbacher() as $id => $e ) {
		if ( ! $e['p'] || ! $e['z'] ) {
			continue;
		}
		$bild  = preg_match( '~src="([^"]+)"~', dct_lager_gesicht( $id ), $m ) ? html_entity_decode( $m[1] ) : '';
		$ziel  = dct_gladbacher_url( $id );
		$aus[] = array( dct_jelf_schluessel( $e ), $e['n'], dct_jelf_kurz( $e ), dct_jelf_jahre( $e ), $e['p'], (int) $e['sp'], (int) $e['to'], dct_jelf_meister( $e ), $e['z'][0][0], end( $e['z'] )[1] ?? 9999, str_replace( $weg, '', $bild ), $url ? str_replace( $url, '', $ziel ) : '' );
	}
	usort( $aus, fn( $a, $b ) => $b[5] <=> $a[5] ?: strcmp( $a[1], $b[1] ) );
	return array( 'leute' => $aus, 'bilder' => $weg, 'seiten' => $url );
}

/** Ein Spieler in der Liste neben dem Feld. */
function dct_jelf_zeile( $e ) {
	return '<li>' . dct_gladbacher_link( $e ) . ' <span>' . esc_html( dct_jelf_jahre( $e ) . ', ' . dct_menge( (int) $e['sp'], 'Spiel', 'Spiele' ) . ( $e['to'] ? ', ' . dct_menge( (int) $e['to'], 'Tor', 'Tore' ) : '' ) ) . '</span></li>';
}

/** Die Elf als Streifen über die Jahre: array( Streifen, erstes Jahr, letztes Jahr, meiste gleichzeitig, die Spielzeiten dazu ). */
function dct_jelf_zeit() {
	$leute = array_map( fn( $id ) => dct_gladbacher()[ $id ], dct_jelf() );
	$alle  = array_count_values( array_merge( ...array_column( $leute, 'j' ) ) );
	ksort( $alle );
	$meist = max( $alle );
	usort( $leute, fn( $a, $b ) => array( min( $a['j'] ), max( $a['j'] ) ) <=> array( min( $b['j'] ), max( $b['j'] ) ) );
	return array( $leute, min( array_keys( $alle ) ), max( array_keys( $alle ) ), $meist, array_keys( $alle, $meist, true ) );
}

/** „1972/73 und von 1975 bis 1978“ aus Anfangsjahren von Spielzeiten. */
function dct_jelf_spannen( $jahre ) {
	$aus = array();
	$von = null;
	foreach ( $jahre as $i => $j ) {
		$von = $von ?? $j;
		if ( ( $jahre[ $i + 1 ] ?? 0 ) !== $j + 1 ) {
			$aus[] = $von === $j ? dct_zeit_name( $j ) : 'von ' . $von . ' bis ' . ( $j + 1 );
			$von   = null;
		}
	}
	return dct_aufzaehlung( $aus );
}

/** Das Bild dazu: je Spieler ein Streifen, hell hinterlegt die Spielzeiten, in denen die meisten von ihnen da waren. */
function dct_jelf_zeit_html() {
	list( $leute, $von, $bis, , $viele ) = dct_jelf_zeit();
	$breit = $bis + 1 - $von;
	$lage  = fn( $a, $b ) => 'left:' . round( ( $a - $von ) / $breit * 100, 3 ) . '%;width:' . round( ( $b + 1 - $a ) / $breit * 100, 3 ) . '%';
	$html  = '';
	$grund = '';
	foreach ( $viele as $j ) {
		$grund .= '<i style="' . esc_attr( $lage( $j, $j ) ) . '"></i>';
	}
	foreach ( $leute as $e ) {
		$stuecke = '';
		$a       = null;
		foreach ( $e['j'] as $k => $j ) {
			$a = $a ?? $j;
			if ( ( $e['j'][ $k + 1 ] ?? 0 ) !== $j + 1 ) {
				$stuecke .= '<i style="' . esc_attr( $lage( $a, $j ) ) . '"></i>';
				$a        = null;
			}
		}
		$html .= '<li><span>' . dct_gladbacher_link( $e, dct_gladbacher_nach( $e ) ) . ' <small>' . esc_html( dct_jelf_jahre( $e ) ) . '</small></span><span class="jelf__band" aria-hidden="true">' . $stuecke . '</span></li>';
	}
	$achse = '';
	for ( $j = (int) ceil( $von / 10 ) * 10; $j <= $bis; $j += 10 ) {
		$achse .= '<span style="left:' . esc_attr( round( ( $j - $von ) / $breit * 100, 3 ) ) . '%">' . $j . '</span>';
	}
	return '<div class="jelf__zeit"><p class="jelf__grund" aria-hidden="true">' . $grund . '</p><ul>' . $html . '</ul><p class="jelf__achse" aria-hidden="true">' . $achse . '</p></div>';
}

/* ---------- Auszeichnungen ---------- */

/**
 * Torschützenkönige: array( Wettbewerb, Spieler, Spielzeit, Tore, geteilt mit, Kürzel in dct_tor_liste ).
 * Im UEFA-Cup 1974/75 nennt die Liste bei RSSSF zehn Tore, aus den Spielen ergeben sich auch dort elf.
 */
function dct_ehren_tore() {
	return array(
		array( 'Bundesliga', 'jupp-heynckes', 1973, 30, 'mit Gerd Müller', 'liga' ),
		array( 'Bundesliga', 'jupp-heynckes', 1974, 27, '', 'liga' ),
		array( 'Bundesliga', 'uwe-rahn', 1986, 24, '', 'liga' ),
		array( 'Bundesliga', 'heiko-herrlich', 1994, 20, 'mit Mario Basler', 'liga' ),
		array( 'UEFA-Cup', 'jupp-heynckes', 1972, 12, 'mit Jan Jeuring aus Enschede', 'europa' ),
		array( 'Pokalsieger', 'jupp-heynckes', 1973, 8, '', 'europa' ),
		array( 'UEFA-Cup', 'jupp-heynckes', 1974, 11, '', 'europa' ),
		array( 'Landesmeister', 'jupp-heynckes', 1975, 6, '', 'europa' ),
		array( 'Landesmeister', 'allan-simonsen', 1977, 5, '', 'europa' ),
		array( 'UEFA-Cup', 'allan-simonsen', 1978, 9, '', 'europa' ),
		array( 'UEFA-Cup', 'harald-nickel', 1979, 7, 'mit Dieter Hoeneß', 'europa' ),
	);
}

/** Gewählte Fußballer: array( Jahr, Spieler, wozu, kurze Fassung für den Steckbrief, Satz, weitere Jahre davor ). */
function dct_ehren_wahlen() {
	return array(
		array( 1971, 'berti-vogts', '', 'Fußballer des Jahres', 'Der erste Gladbacher. Gerade war die zweite Meisterschaft in Folge geschafft, das hatte in der Bundesliga noch keiner.' ),
		array( 1972, 'guenter-netzer', '', 'Fußballer des Jahres', 'Im Sommer wurde er Europameister, in der Bundesliga hatte er 17-mal getroffen.' ),
		array( 1973, 'guenter-netzer', '', 'Fußballer des Jahres', 'Im Pokalfinale wechselte er sich selbst ein und schoss das Tor zum 2:1. Danach ging er zu Real Madrid.' ),
		array( 1977, 'allan-simonsen', 'Europa', 'Europas Fußballer des Jahres', 'Er gewann den Goldenen Ball, als einziger Däne und als einziger Spieler, der gerade bei Gladbach war.' ),
		array( 1979, 'berti-vogts', '', 'Fußballer des Jahres', 'In seiner letzten Saison, mit 32. Acht Jahre lagen zwischen den beiden Wahlen.' ),
		array( 1987, 'uwe-rahn', '', 'Fußballer des Jahres', '24 Tore, so viele wie sonst keiner in der Liga. Er war eigentlich Mittelfeldspieler.' ),
		array( 1993, 'martin-dahlin', 'Schweden', 'Schwedens Fußballer des Jahres', '' ),
		array( 1995, 'patrik-andersson', 'Schweden', 'Schwedens Fußballer des Jahres', '' ),
		array( 2003, 'joerg-stiel', 'Schweiz', 'bester Schweizer im Ausland', '' ),
		array( 2005, 'kasey-keller', 'USA', 'Fußballer des Jahres in den USA', '' ),
		array( 2012, 'marco-reus', '', 'Fußballer des Jahres', 'Für seine dritte und letzte Saison in Gladbach, mit 18 Toren. Danach wechselte er nach Dortmund.' ),
		array( 2021, 'yann-sommer', 'Schweiz', 'bester Spieler der Schweizer Nationalelf', '', array( 2016, 2018 ) ),
	);
}

/** Wer Punkte beim Goldenen Ball bekam, als er für Gladbach spielte: array( Jahr, Spieler, Punkte, Platz oder 0 ). */
function dct_ehren_ball() {
	return array(
		array( 1971, 'guenter-netzer', 30, 4 ),
		array( 1971, 'berti-vogts', 3, 0 ),
		array( 1972, 'guenter-netzer', 79, 2 ),
		array( 1974, 'berti-vogts', 4, 0 ),
		array( 1974, 'rainer-bonhof', 1, 0 ),
		array( 1975, 'berti-vogts', 25, 4 ),
		array( 1975, 'jupp-heynckes', 17, 7 ),
		array( 1975, 'allan-simonsen', 1, 0 ),
		array( 1976, 'rainer-bonhof', 9, 9 ),
		array( 1976, 'berti-vogts', 6, 0 ),
		array( 1976, 'jupp-heynckes', 1, 0 ),
		array( 1977, 'allan-simonsen', 74, 1 ),
		array( 1977, 'berti-vogts', 5, 0 ),
		array( 1977, 'rainer-bonhof', 2, 0 ),
		array( 1978, 'allan-simonsen', 10, 8 ),
		array( 1993, 'martin-dahlin', 1, 0 ),
		array( 1994, 'martin-dahlin', 1, 0 ),
	);
}

/** Die Hall of Fame des deutschen Fußballs: array( Jahrgang, Spieler oder '', Trainer oder '', Satz ). */
function dct_ehren_ruhm() {
	return array(
		array( '2018', 'guenter-netzer', '', 'In der Gründungself' ),
		array( '2018', 'lothar-matthaeus', '', 'In der Gründungself, Gladbacher von 1979 bis 1984' ),
		array( '2020', 'berti-vogts', '', 'Aufgenommen 2020, zusammen mit Ballack, Fischer, Möller und Völler' ),
		array( '2021', '', 'Udo Lattek', 'Aufgenommen 2021 als Trainer, in Gladbach von 1975 bis 1979' ),
		array( '2024', 'jupp-heynckes', '', 'Aufgenommen 2024, in Gladbach war er Spieler und später Trainer' ),
		array( '2026', '', 'Hennes Weisweiler', 'Aufgenommen im November 2026 als Trainer' ),
	);
}

/** Zeile „Auszeichnungen“ für den Steckbrief. */
function dct_ehren_pass( $id ) {
	$aus = array();
	$je  = array();
	foreach ( dct_ehren_wahlen() as $w ) {
		if ( $id === $w[1] ) {
			$je[ ucfirst( $w[3] ) ] = array_merge( $je[ ucfirst( $w[3] ) ] ?? array(), $w[5] ?? array(), array( $w[0] ) );
		}
	}
	foreach ( dct_ehren_tore() as $t ) {
		if ( $id === $t[1] && 'liga' === $t[5] ) {
			$je['Torschützenkönig'][] = $t[2] + 1;
		}
	}
	foreach ( $je as $was => $jahre ) {
		$aus[] = $was . ' ' . dct_aufzaehlung( $jahre );
	}
	if ( in_array( $id, dct_jelf(), true ) ) {
		$aus[] = 'Jahrhundertelf';
	}
	return implode( ', ', $aus );
}

/** Ein Torschützenkönig: die Zahl, der Name, für jedes Tor ein Punkt. */
function dct_ehren_tor_zeile( $t ) {
	$e   = dct_gladbacher()[ $t[1] ];
	$wo  = 'Bundesliga' === $t[0] ? '' : dct_pokal_name( $t[0] );
	$url = dct_spielzeit_url( $t[2] );
	return '<li><b>' . (int) $t[3] . '</b><div><h4>' . dct_gladbacher_link( $e ) . '</h4><p>' . esc_html( $wo ? $wo . ', ' : '' ) . '<a href="' . esc_url( $url ) . '">' . esc_html( dct_zeit_name( $t[2] ) ) . '</a>' . esc_html( $t[4] ? ', zusammen ' . $t[4] : '' ) . '</p><p class="ehren__punkte' . ( $t[3] > 12 ? '' : ' ist-kurz' ) . '" aria-hidden="true">' . str_repeat( '<i></i>', (int) $t[3] ) . '</p></div></li>';
}

/** Ein Fußballer des Jahres. */
function dct_ehren_wahl_zeile( $w, $h = 'h3' ) {
	$e    = dct_gladbacher()[ $w[1] ];
	$g    = dct_lager_gesicht( $w[1] );
	$satz = $w[4] ? $w[4] : ucfirst( $w[3] ) . '. ' . dct_jelf_bilanz( $e );
	return '<li' . ( $w[4] ? '' : ' class="ist-klein"' ) . '>' . ( $g ? $g : '<span class="ehren__ohne" aria-hidden="true">' . esc_html( mb_substr( dct_gladbacher_nach( $e ), 0, 1 ) ) . '</span>' ) . '<div><p class="ehren__jahr">' . esc_html( dct_aufzaehlung( array_merge( $w[5] ?? array(), array( $w[0] ) ) ) ) . '</p><' . $h . '>' . dct_gladbacher_link( $e ) . '</' . $h . '><p>' . esc_html( $satz ) . '</p></div></li>';
}

/** „In Gladbach 1991 bis 1996, 106 Ligaspiele, 50 Tore.“ */
function dct_jelf_bilanz( $e ) {
	return 'In Gladbach ' . dct_jelf_jahre( $e ) . ', ' . dct_menge( (int) $e['sp'], 'Ligaspiel', 'Ligaspiele' ) . ( $e['to'] ? ' und ' . dct_menge( (int) $e['to'], 'Tor', 'Tore' ) : '' ) . '.';
}

/** Die Punkte beim Goldenen Ball nach Jahren als Balken, 1972 und 1977 stehen groß daneben. */
function dct_ehren_ball_html() {
	$je = array();
	foreach ( dct_ehren_ball() as $b ) {
		$je[ $b[0] ][] = $b;
	}
	$html = '';
	foreach ( $je as $jahr => $liste ) {
		$html .= '<li><b>' . (int) $jahr . '</b><ul>';
		foreach ( $liste as $b ) {
			$html .= '<li' . ( 1 === $b[3] ? ' class="ist-erster"' : '' ) . '><span>' . dct_gladbacher_link( dct_gladbacher()[ $b[1] ], dct_gladbacher_nach( dct_gladbacher()[ $b[1] ] ) ) . ( $b[3] ? ' <small>' . ( 1 === $b[3] ? 'Gewinner' : 'Platz ' . (int) $b[3] ) . '</small>' : '' ) . '</span><i aria-hidden="true" style="--w:' . esc_attr( round( $b[2] / 79, 3 ) ) . '"></i><em>' . esc_html( dct_menge( $b[2], 'Punkt', 'Punkte' ) ) . '</em></li>';
		}
		$html .= '</ul></li>';
	}
	return '<ol class="ehren__ball">' . $html . '</ol>';
}

/** Die Hall of Fame als Liste. */
function dct_ehren_ruhm_html() {
	$html = '';
	foreach ( dct_ehren_ruhm() as $r ) {
		$e    = $r[1] ? dct_gladbacher()[ $r[1] ] : null;
		$g    = $e ? dct_lager_gesicht( $r[1] ) : dct_lager_gesicht_trainer( $r[2], 1975 );
		$url  = $e ? '' : dct_bank_url( $r[2] );
		$name = $e ? dct_gladbacher_link( $e ) : ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $r[2] ) . '</a>' : esc_html( $r[2] ) );
		$html .= '<li' . ( $g ? ' class="hat-gesicht"' : '' ) . '>' . $g . '<div><h3>' . $name . '</h3><p>' . esc_html( $r[3] ) . '</p></div></li>';
	}
	return '<ul class="ehren__ruhm">' . $html . '</ul>';
}

/** Fürs Archiv: das Feld mit der Elf als Punkte. */
function dct_jelf_silhouette() {
	$html = '';
	foreach ( dct_jelf_formationen()['4-4-2'] as $p ) {
		$html .= '<circle cx="' . round( $p[1] * 1.6, 1 ) . '" cy="' . round( 6 + $p[2] * .92, 1 ) . '" r="6.5"/>';
	}
	return '<svg class="silhouette jelf__klein" viewBox="0 0 160 96" preserveAspectRatio="xMidYMax meet" aria-hidden="true" focusable="false"><path d="M8 0V94H152V0M8 30H152M44 94V72H116V94"/>' . $html . '</svg>';
}
