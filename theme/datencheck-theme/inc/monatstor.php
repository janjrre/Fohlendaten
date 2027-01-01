<?php
/**
 * Seite „Tore des Monats“: jeder Monat seit März 1971 als Kästchen, die Tore von Gladbach, die gegen Gladbach und wer anderswo gewann.
 * Die Liste kommt aus daten/tor-des-monats.json (werkzeuge/tordesmonats.py), Minute, Spielstand und Link kommen aus dem eigenen Archiv.
 */
defined( 'ABSPATH' ) || exit;

/** Was in der Datei steht, oder leere Listen. */
function dct_monatstor_daten() {
	static $aus = null;
	if ( null === $aus ) {
		$datei = get_template_directory() . '/daten/tor-des-monats.json';
		$aus   = ( is_readable( $datei ) ? (array) wp_json_file_decode( $datei, array( 'associative' => true ) ) : array() ) + array( 'quelle' => '', 'bis' => '', 'ohne' => array(), 'meiste' => array(), 'gegentore' => array(), 'tore' => array(), 'gegen' => array(), 'auch' => array() );
	}
	return $aus;
}

/** Wie ein Tor fiel: array( Gruppe, Wort für die Liste ). */
function dct_monatstor_art( $art ) {
	return array(
		'Volleyschuss'             => array( 'Volley', 'Volley' ),
		'Volleyschuss/ Doppelpass' => array( 'Volley', 'Volley nach einem Doppelpass' ),
		'Volleyschuss/Hacke'       => array( 'Volley', 'Volley mit der Hacke' ),
		'Distanzschuss'            => array( 'Fernschuss', 'Fernschuss' ),
		'Heber/Distanzschuss'      => array( 'Fernschuss', 'Heber aus der Ferne' ),
		'Flugkopfball'             => array( 'Kopfball', 'Flugkopfball' ),
		'Doppelpass'               => array( 'Doppelpass', 'Nach einem Doppelpass' ),
		'Hacke'                    => array( 'Hacke', 'Mit der Hacke' ),
		'Solo/Kopfball'            => array( 'Solo', 'Solo und Kopfball' ),
		'Eckstoß'                  => array( 'Direkte Ecke', 'Direkt verwandelte Ecke' ),
	)[ $art ] ?? array( $art, $art );
}

/** „Oktober 1971“ */
function dct_monatstor_name( $monat, $form = 'F Y' ) {
	return wp_date( $form, strtotime( $monat . '-15 12:00 UTC' ) );
}

/** „Okt“, „Mai“, „März“: kurze Namen bleiben ganz. */
function dct_monatstor_kurz( $monat ) {
	$name = dct_monatstor_name( $monat, 'F' );
	return mb_strlen( $name ) < 5 ? $name : mb_substr( $name, 0, 3 );
}

/**
 * Die Tore von Gladbach der Reihe nach: monat, id, name, zeit, art, gruppe, jahr (Tor des Jahres), zum (Spielstand aus Gladbacher Sicht), min, wo, wett, url.
 * Bei einem Testspiel gibt es weder Minute noch Link.
 */
function dct_monatstore() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	$je  = array();
	$id  = dct_gladbacher_schuetzen();
	foreach ( dct_tor_liste() as $t ) {
		if ( isset( $id[ $t['wer'] ] ) ) {
			$je[ wp_date( 'Y-m-d', $t['zeit'] ) . $id[ $t['wer'] ] ][] = $t;
		}
	}
	foreach ( dct_monatstor_daten()['tore'] as list( $monat, $wer, $tag, $art, $jahr, $zum, $test ) ) {
		$e = dct_gladbacher()[ $wer ] ?? null;
		if ( ! $e ) {
			continue;
		}
		$da    = array_values( array_filter( $je[ $tag . $wer ] ?? array(), fn( $t ) => ! $zum || $t['zum'] === $zum ) );
		$t     = 1 === count( $da ) ? $da[0] : null;
		$aus[] = array(
			'monat'  => $monat,
			'id'     => $wer,
			'name'   => $e['n'],
			'zeit'   => $t ? $t['zeit'] : strtotime( $tag . ' 12:00 UTC' ),
			'art'    => dct_monatstor_art( $art )[1],
			'gruppe' => dct_monatstor_art( $art )[0],
			'jahr'   => (bool) $jahr,
			'zum'    => $t ? $t['zum'] : $zum,
			'min'    => $t ? $t['min'] : '',
			'wo'     => $t ? ( $t['neutral'] ? 'gegen ' . dct_gegner_den( $t['gegner'] ) : dct_gegen( $t ) ) : 'gegen ' . $test,
			'wett'   => $t ? dct_pokal_name( $t['wett'] ) : 'Testspiel',
			'url'    => $t ? dct_tor_url( $t ) : '',
		);
	}
	return $aus;
}

/** Die Tore gegen Gladbach: monat, name als HTML, gegner, art, jahr, stand (Endergebnis aus Gladbacher Sicht), url. */
function dct_monatstore_gegen() {
	$aus  = array();
	$auch = array();
	foreach ( dct_monatstor_daten()['auch'] as $x ) {
		$auch[ $x[0] ] = $x[1];
	}
	foreach ( dct_monatstor_daten()['gegen'] as list( $monat, $name, $team, $tag, $art, $jahr ) ) {
		$zeit = strtotime( $tag . ' 12:00 UTC' );
		$z    = null;
		// Bei zwei Spielen nennt Wikipedia den Tag davor oder danach.
		foreach ( array( 0, -1, 1 ) as $tage ) {
			$z = $z ? $z : dct_zettel_vom( $zeit + $tage * DAY_IN_SECONDS );
			$z = $z ? $z : dct_zettel_vom( $zeit + $tage * DAY_IN_SECONDS, true );
		}
		$e    = dct_gladbacher()[ $auch[ $monat ] ?? '' ] ?? null;
		if ( $z ) {
			$aus[] = array(
				'monat'  => $monat,
				'name'   => $e ? dct_gladbacher_link( $e ) : esc_html( $name ),
				'wer'    => $name,
				'gegner' => $z['gegner'],
				'zeit'   => $z['zeit'],
				'art'    => dct_monatstor_art( $art )[1],
				'jahr'   => (bool) $jahr,
				'stand'  => implode( ':', $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] ) ),
				'url'    => dct_zettel_url( $z, dct_spielzeit_von( (int) wp_date( 'Ymd', $z['zeit'] ) ) ),
			);
		}
	}
	return $aus;
}

/** Jeder Monat ab Januar 1971: „“ für andere, wir, jahr (Tor des Jahres von Gladbach), gegen, leer (keine Wahl). */
function dct_monatstor_felder() {
	$d   = dct_monatstor_daten();
	$bis = $d['bis'];
	$aus = array();
	if ( ! $bis ) {
		return $aus;
	}
	$wir   = array_column( $d['tore'], 4, 0 );
	$gegen = array_column( $d['gegen'], 1, 0 );
	for ( $j = 1971; $j <= (int) substr( $bis, 0, 4 ); $j++ ) {
		for ( $m = 1; $m < 13; $m++ ) {
			$k             = sprintf( '%d-%02d', $j, $m );
			$aus[ $j ][ $m ] = isset( $wir[ $k ] ) ? ( $wir[ $k ] ? 'jahr' : 'wir' ) : ( isset( $gegen[ $k ] ) ? 'gegen' : ( $k < '1971-03' || $k > $bis || in_array( $k, $d['ohne'], true ) ? 'leer' : '' ) );
		}
	}
	return $aus;
}

/** Der Kalender: auf dem Handy ein Jahr je Zeile, sonst ein Jahr je Spalte. Vorgelesen wird stattdessen die Liste darunter. */
function dct_monatstor_kalender() {
	$html  = '';
	$jahre = '';
	$n     = 0;
	foreach ( dct_monatstor_felder() as $j => $monate ) {
		++$n;
		foreach ( $monate as $art ) {
			$html .= '<i' . ( $art ? ' class="ist-' . $art . '"' : '' ) . '></i>';
		}
		if ( 1973 === $j || ( $j > 1975 && 0 === $j % 10 ) ) {
			$jahre .= '<span style="--k:' . $n . '"' . ( 1973 === $j ? ' class="ist-hoch"' : '' ) . '>' . $j . '</span>';
		}
	}
	return '<div class="monatstor__kalender" style="--n:' . $n . '" aria-hidden="true"><p class="monatstor__monate"><span>' . implode( '</span><span>', str_split( 'JFMAMJJASOND' ) ) . '</span></p><div class="monatstor__feld">' . $html . '</div><p class="monatstor__jahre">' . $jahre . '</p></div>';
}

/** Eine Zeile der Liste: Monat, Gesicht, Name, wie und gegen wen. */
function dct_monatstor_zeile( $t ) {
	$e    = dct_gladbacher()[ $t['id'] ];
	$g    = dct_lager_gesicht( $t['id'] );
	$wann = ( $t['min'] ? rtrim( $t['min'], '.' ) . '. Minute' : '' );
	$wo   = 'zum ' . $t['zum'] . ' ' . $t['wo'];
	return '<li' . ( $t['jahr'] ? ' class="ist-jahr"' : '' ) . '><p class="monatstor__wann">' . esc_html( dct_monatstor_kurz( $t['monat'] ) ) . ' <b>' . (int) $t['monat'] . '</b></p>' . ( $g ? $g : '<span class="monatstor__ohne" aria-hidden="true">' . esc_html( mb_substr( dct_gladbacher_nach( $e ), 0, 1 ) ) . '</span>' )
		. '<div><h4>' . dct_gladbacher_link( $e ) . ( $t['jahr'] ? ' <em>Tor des Jahres</em>' : '' ) . '</h4><p>' . esc_html( $t['art'] ) . ' ' . ( $t['url'] ? '<a href="' . esc_url( $t['url'] ) . '">' . esc_html( $wo ) . '</a>' : esc_html( $wo ) ) . '</p><p class="monatstor__dazu">' . esc_html( implode( ', ', array_filter( array( $wann, $t['wett'] ) ) ) ) . '</p></div></li>';
}

/** Alle Tore nach Jahrzehnten: Jahrzehnt => Zeilen. */
function dct_monatstor_jahrzehnte() {
	$aus = array();
	foreach ( dct_monatstore() as $t ) {
		$aus[ substr( $t['monat'], 0, 3 ) . '0' ][] = dct_monatstor_zeile( $t );
	}
	return $aus;
}

/** Wie die Tore fielen, jedes ein Punkt: Gruppe => array( Anzahl, davon Tor des Jahres ), die häufigste zuerst. */
function dct_monatstor_arten() {
	$aus = array();
	foreach ( dct_monatstore() as $t ) {
		$aus[ $t['gruppe'] ] = array( ( $aus[ $t['gruppe'] ][0] ?? 0 ) + 1, ( $aus[ $t['gruppe'] ][1] ?? 0 ) + (int) $t['jahr'] );
	}
	uasort( $aus, fn( $a, $b ) => $b[0] <=> $a[0] );
	return $aus;
}

/** Die Tore des Jahres, kurz erzählt. Ausführlich steht es auf den Seiten der Spieler. */
function dct_monatstor_erzaehlt() {
	return array(
		'1971-10' => 'Erst stand er einem Schuss von Netzer im Weg. Dann lupfte er den Ball über Sobieray, danach über Fichtel und schoss ihn aus der Luft ins Netz. Es war das erste Tor des Jahres überhaupt.',
		'1973-03' => 'Viertelfinale im UEFA-Cup, noch stand es 1:1. Netzer nahm den Ball aus der Luft. Am Ende hieß es 7:1.',
		'1979-11' => 'Kneib schlug den Ball weit nach vorn, Nickel nahm ihn mit der Brust und zog aus mehr als 30 Metern ab. Unterkante Latte, drin. 81.000 sahen zu.',
		'2005-08' => 'In sechs Jahren als Profi in Eindhoven hatte der Rechtsverteidiger kein einziges Tor geschossen. In Gladbach traf er gleich im ersten August zweimal. Das hier war das zweite.',
		'2006-07' => 'Mit dem Rücken zum Tor sprang er hoch und zog einen langen Ball mit der Hacke in den Winkel. Sechs Wochen vorher hatte er bei der WM gegen Polen getroffen.',
		'2020-11' => 'Vierte Minute der Nachspielzeit, es stand 2:4. Lazaro erwischte die Flanke im Fallen mit der Hacke, und der Ball flog ins Kreuzeck. Im Stadion saß wegen der Pandemie niemand.',
	);
}

/** Ein Tor des Jahres: das Jahr mit seinen zwölf Monaten, der Schütze, die kurze Geschichte, der Weg zum Spiel. */
function dct_monatstor_gross( $t ) {
	$text = dct_monatstor_erzaehlt()[ $t['monat'] ] ?? '';
	$html = '';
	foreach ( dct_monatstor_felder()[ (int) $t['monat'] ] as $m => $art ) {
		$html .= '<i' . ( (int) substr( $t['monat'], 5 ) === $m ? ' class="ist-jahr"' : ( 'leer' === $art ? ' class="ist-leer"' : '' ) ) . '></i>';
	}
	$wo = $t['zum'] . ' ' . $t['wo'];
	return '<li><div class="monatstor__oben">' . dct_lager_gesicht( $t['id'] ) . '<p class="monatstor__zahl">' . (int) $t['monat'] . '</p></div><p class="monatstor__reihe" aria-hidden="true">' . $html . '</p><h3>' . dct_gladbacher_link( dct_gladbacher()[ $t['id'] ] ) . '</h3><p>' . ( $t['url'] ? '<a href="' . esc_url( $t['url'] ) . '">' . esc_html( $wo ) . '</a>' : esc_html( $wo ) ) . esc_html( ', ' . ( $t['wett'] ? $t['wett'] . ', ' : '' ) . wp_date( 'j. F Y', $t['zeit'] ) ) . '</p>' . ( $text ? '<p class="monatstor__text">' . esc_html( $text ) . '</p>' : '' ) . '</li>';
}

/** Die Vereine mit den meisten Toren des Monats, ohne Nationalmannschaft: array( Name, Zahl, wir ). */
function dct_monatstor_vereine() {
	$aus = array();
	foreach ( dct_monatstor_daten()['meiste'] as list( $team, $n ) ) {
		if ( 'Deutschland' !== $team ) {
			$wir   = str_contains( $team, 'Mönchengladbach' );
			$aus[] = array( $wir ? 'Gladbach' : dct_monatstor_team( $team ), $n, $wir );
		}
	}
	return $aus;
}

/** Wer vorher, nachher oder im Nationaltrikot gewann: array( als Gladbacher in der Nationalelf, woanders ), beides Listen aus HTML. */
function dct_monatstor_anderswo() {
	$land = array();
	$rest = array();
	foreach ( dct_monatstor_daten()['auch'] as list( $monat, $wer, $team, $gegner, $tag, , $jahr ) ) {
		$e = dct_gladbacher()[ $wer ] ?? null;
		if ( ! $e ) {
			continue;
		}
		if ( 'Deutschland' === $team && dct_monatstor_war_da( $e, $tag ) ) {
			$land[] = '<b>' . dct_gladbacher_link( $e ) . '</b> <span>' . esc_html( 'gegen ' . ( in_array( $gegner, array( 'Schweiz', 'Niederlande', 'ČSSR' ), true ) ? 'die ' : '' ) . $gegner . ', ' . dct_monatstor_name( $monat ) . ( $jahr ? ', Tor des Jahres' : '' ) ) . '</span>';
		} else {
			$rest[ $wer ][ $team ][] = substr( $monat, 0, 4 );
		}
	}
	uasort( $rest, fn( $a, $b ) => array_sum( array_map( 'count', $b ) ) <=> array_sum( array_map( 'count', $a ) ) );
	$aus = array();
	foreach ( $rest as $wer => $teams ) {
		$aus[] = '<b>' . dct_gladbacher_link( dct_gladbacher()[ $wer ] ) . '</b> <span>' . esc_html( implode( ', ', array_map( fn( $team, $jahre ) => dct_monatstor_team( $team ) . ' ' . dct_monatstor_jahre( $jahre ), array_keys( $teams ), $teams ) ) ) . '</span>';
	}
	return array( $land, $aus );
}

/** „1992 und 1998“, „zweimal 1990“ */
function dct_monatstor_jahre( $jahre ) {
	$aus = array();
	foreach ( array_unique( $jahre ) as $j ) {
		$x     = count( array_keys( $jahre, $j, true ) );
		$aus[] = ( $x > 1 ? dct_mal( $x ) . ' ' : '' ) . $j;
	}
	return dct_aufzaehlung( $aus );
}

/** War er an dem Tag Gladbacher? Im letzten Jahr gilt sein Vertrag bis Ende Juni. */
function dct_monatstor_war_da( $e, $tag ) {
	foreach ( $e['z'] as $z ) {
		if ( $tag >= $z[0] . '-07-01' && $tag <= ( $z[1] ?? 9999 ) . '-06-30' ) {
			return true;
		}
	}
	return false;
}

/** „Hertha“ statt „Hertha BSC“, „Schalke“ statt „FC Schalke 04“. */
function dct_monatstor_team( $team ) {
	$da = array( 'Deutsche Olympiaauswahl' => 'Olympiaauswahl', 'TSV 1860 München U19' => '1860 München, A-Jugend', 'Deutschland U-17' => 'U17 von Deutschland', 'Udinese Calcio' => 'Udine', 'AC Mailand' => 'Milan', 'SpVgg Fürth' => 'Fürth', 'FC Bayern München' => 'Bayern' )[ $team ] ?? '';
	return $da ? $da : ( dct_archiv_verein( $team ) ? dct_archiv_verein( $team ) : $team );
}

/** Für den Steckbrief: „September und Oktober 1977“, anderswo gewonnene mit dem Verein dahinter. */
function dct_monatstor_pass( $id ) {
	$hier = array();
	$dort = array();
	foreach ( dct_monatstor_daten()['tore'] as $t ) {
		if ( $t[1] === $id ) {
			$hier[ substr( $t[0], 0, 4 ) ][] = dct_monatstor_name( $t[0], 'F' ) . ( $t[4] ? ' (Tor des Jahres)' : '' );
		}
	}
	foreach ( dct_monatstor_daten()['auch'] as $t ) {
		if ( $t[1] === $id ) {
			$dort[] = dct_monatstor_name( $t[0] ) . ' für ' . dct_monatstor_team( $t[2] );
		}
	}
	$hier = array_map( fn( $j, $m ) => dct_aufzaehlung( $m ) . ' ' . $j, array_keys( $hier ), $hier );
	return implode( ', ', array_merge( $hier, count( $dort ) > 2 ? array( ( $hier ? 'dazu ' : '' ) . dct_mal( count( $dort ) ) . ' für andere Mannschaften' ) : $dort ) );
}

/** Auf der Seite eines Spiels: welches Tor daraus gewählt wurde, mit Link zu allen. */
function dct_monatstor_spiel( $zeit ) {
	$nah  = fn( $tag ) => abs( strtotime( $tag . ' 12:00 UTC' ) - $zeit ) < 1.5 * DAY_IN_SECONDS;
	$url  = dct_seite_url( 'tore-des-monats' );
	$wort = $url ? '<a href="' . esc_url( $url ) . '">Tor des Monats</a>' : 'Tor des Monats';
	foreach ( array_filter( dct_monatstor_daten()['tore'], fn( $t ) => $nah( $t[2] ) ) ? dct_monatstore() : array() as $t ) {
		if ( abs( $t['zeit'] - $zeit ) < HOUR_IN_SECONDS && $t['url'] ) {
			return esc_html( 'Das ' . $t['zum'] . ' von ' . $t['name'] ) . ' wurde zum ' . $wort . ' gewählt' . ( $t['jahr'] ? ' und danach zum Tor des Jahres' : '' ) . '.';
		}
	}
	foreach ( dct_monatstor_daten()['gegen'] as $t ) {
		if ( $nah( $t[3] ) ) {
			return esc_html( 'Ein Tor von ' . $t[1] ) . ' wurde zum ' . $wort . ' gewählt' . ( $t[5] ? ' und danach zum Tor des Jahres' : '' ) . '.';
		}
	}
	return '';
}

/** Fürs Archiv: der Kalender im Kleinen, hell die Monate von Gladbach. */
function dct_monatstor_silhouette() {
	$pfad = array( '', '' );
	$x    = 0;
	foreach ( dct_monatstor_felder() as $monate ) {
		foreach ( $monate as $m => $art ) {
			if ( 'leer' !== $art ) {
				$pfad[ 'wir' === $art || 'jahr' === $art ? 0 : 1 ] .= 'M' . ( 10 * $x ) . ' ' . ( 10 * $m - 10 ) . 'h8v8h-8z';
			}
		}
		++$x;
	}
	return $x ? '<svg class="silhouette monatstor__klein" viewBox="0 0 ' . ( 10 * $x - 2 ) . ' 118" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false"><path class="ist-rest" d="' . $pfad[1] . '"/><path d="' . $pfad[0] . '"/></svg>' : '';
}
