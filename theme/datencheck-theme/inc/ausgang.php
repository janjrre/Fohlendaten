<?php
/**
 * Seite „Wie ging das aus?“: Zu jeder Minute und jedem Spielstand alle Ligaspiele, in denen es so stand, und wie sie endeten.
 * js/ausgang.js rechnet dasselbe im Browser. Alles aus Gladbacher Sicht, Nachspielzeit zählt zur 45. und zur 90. Minute.
 */
defined( 'ABSPATH' ) || exit;

/** Mit diesem Stand öffnet die Seite: Minute, Tore, Gegentore. */
const DCT_AUSGANG_START = array( 60, 1, 0 );

/** Weniger Spiele ergeben keine Quote. */
const DCT_AUSGANG_QUOTE = 20;

/**
 * Jedes gespielte Ligaspiel mit bekannter Torfolge, das neueste zuerst.
 * Ein Spiel: tag (20181021), gegner, heim, jahr, tore (wir, die), f (je Tor: Minute, 1 für Gladbach, Torschütze).
 */
function dct_ausgang_spiele() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( range( 1965, max( DCT_ZETTEL_AB, (int) ( dct_saison()['jahr'] ?? 0 ) ) ) as $jahr ) {
		foreach ( $jahr >= DCT_ZETTEL_AB ? dct_zettel( $jahr ) : dct_zettel_frueher( $jahr ) as $z ) {
			if ( $z['pokal'] || ! is_array( $z['lauf'] ?? null ) || empty( $z['tore'] ) ) {
				continue;
			}
			$aus[] = array(
				'tag'    => dct_tag( $z['zeit'] ),
				'gegner' => $z['gegner'],
				'heim'   => $z['heim'],
				'jahr'   => $jahr,
				'tore'   => $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] ),
				'f'      => array_map( fn( $t ) => array( dct_minuten_zahl( $t ), $t[2] === $z['heim'] ? 1 : 0, $t ), $z['lauf'] ),
				'z'      => $z,
			);
		}
	}
	usort( $aus, fn( $a, $b ) => $b['tag'] <=> $a['tag'] );
	return $aus;
}

/** Der Stand nach so vielen Minuten: array( wir, die ) */
function dct_ausgang_stand( $s, $minute ) {
	$wir = 0;
	$die = 0;
	foreach ( $s['f'] as $t ) {
		if ( $t[0] <= $minute ) {
			$wir += $t[1];
			$die += 1 - $t[1];
		}
	}
	return array( $wir, $die );
}

/** Alle Spiele, in denen es nach dieser Minute so stand. */
function dct_ausgang_bei( $minute, $wir, $die ) {
	return array_values( array_filter( dct_ausgang_spiele(), fn( $s ) => dct_ausgang_stand( $s, $minute ) === array( $wir, $die ) ) );
}

/** array( gewonnen, unentschieden, verloren ) */
function dct_ausgang_bilanz( $spiele ) {
	$b = array( 0, 0, 0 );
	foreach ( $spiele as $s ) {
		++$b[ 1 - ( $s['tore'][0] <=> $s['tore'][1] ) ];
	}
	return $b;
}

/** Alle Spiele mit diesem Abstand nach dieser Minute, als Bilanz. 1 heißt ein Tor vorn. */
function dct_ausgang_abstand( $minute, $abstand ) {
	return dct_ausgang_bilanz( array_filter( dct_ausgang_spiele(), fn( $s ) => (int) array_sum( array_map( fn( $t ) => $t[0] <= $minute ? 2 * $t[1] - 1 : 0, $s['f'] ) ) === $abstand ) );
}

/** „72 Prozent“, nie 0 und nie 100, solange es Ausnahmen gab. */
function dct_ausgang_prozent( $teil, $alle ) {
	$p = (int) round( 100 * $teil / max( 1, $alle ) );
	return ( $teil && ! $p ? 'weniger als 1' : ( $teil < $alle ? min( 99, $p ) : $p ) ) . ' Prozent';
}

/** „zur Pause“, „nach 60 Minuten“ */
function dct_ausgang_wann( $minute ) {
	return 45 === $minute ? 'zur Pause' : 'nach ' . ( 1 === $minute ? 'einer Minute' : $minute . ' Minuten' );
}

/** „12. April 2026 gegen Köln“ */
function dct_ausgang_zuletzt( $s ) {
	return wp_date( 'j. F Y', dct_minuten_zeit( $s['tag'] ) ) . ' ' . dct_gegen( $s );
}

/**
 * Überschrift und Satz zu einem Stand. js/ausgang.js schreibt es genauso.
 */
function dct_ausgang_satz( $minute, $wir, $die, $spiele ) {
	$n    = count( $spiele );
	$wann = dct_ausgang_wann( $minute );
	if ( ! $n ) {
		return array( 'So stand es noch nie', "Ein $wir:$die $wann gab es in keinem Ligaspiel seit 1965." );
	}
	list( $s, $u, $v ) = dct_ausgang_bilanz( $spiele );
	$titel = dct_ausgang_mal( $n ) . ' stand es so';
	if ( 1 === $n ) {
		return array( $titel, 'Das war am ' . dct_ausgang_zuletzt( $spiele[0] ) . '. Gladbach hat ' . ( $s ? 'gewonnen' : ( $u ? 'unentschieden gespielt' : 'verloren' ) ) . '.' );
	}
	if ( ! $s ) {
		return array( $titel, $u ? 'Gewonnen hat Gladbach keins dieser Spiele, ' . dct_ausgang_zahl( $u ) . ( 1 === $u ? ' endete' : ' endeten' ) . ' unentschieden.' : 'Gladbach hat ' . ( 2 === $n ? 'beide' : 'alle diese' ) . ' Spiele verloren.' );
	}
	$letzter = array_values( array_filter( $spiele, fn( $x ) => $x['tore'][0] > $x['tore'][1] ) )[0];
	if ( $s === $n ) {
		return array( $titel, 'Gladbach hat ' . ( 2 === $n ? 'beide' : 'alle diese' ) . ' Spiele gewonnen, zuletzt am ' . dct_ausgang_zuletzt( $letzter ) . '.' );
	}
	return array( $titel, ( $n < DCT_AUSGANG_QUOTE ? ucfirst( dct_ausgang_zahl( $s ) ) : dct_ausgang_prozent( $s, $n ) ) . ' davon hat Gladbach ' . ( $wir < $die ? 'noch ' : '' ) . 'gewonnen, zuletzt am ' . dct_ausgang_zuletzt( $letzter ) . '.' );
}

/** „Einmal“, „Zweimal“, „13-mal“ */
function dct_ausgang_mal( $n ) {
	return 1 === $n ? 'Einmal' : ( $n > 12 ? number_format( $n, 0, ',', '.' ) . '-mal' : dct_zahlwort( $n, true ) . 'mal' );
}

/** „eins“, „zwei“, „13“ */
function dct_ausgang_zahl( $n ) {
	return 1 === $n ? 'eins' : (string) dct_zahlwort( $n );
}

/**
 * Je Minute von $von bis 90, wie viele Spiele mit drei, zwei, einem Tor vorn, gleich und ein, zwei, drei Toren hinten stehen. Mehr als drei zählt wie drei.
 */
function dct_ausgang_zaehlung( $spiele, $von = 0 ) {
	$aus = array();
	for ( $m = $von; $m <= 90; $m++ ) {
		$aus[ $m ] = array_fill( 0, 7, 0 );
	}
	foreach ( $spiele as $s ) {
		$stand = 0;
		$i     = 0;
		$f     = $s['f'];
		usort( $f, fn( $a, $b ) => $a[0] <=> $b[0] );
		for ( $m = 0; $m <= 90; $m++ ) {
			while ( isset( $f[ $i ] ) && $f[ $i ][0] <= $m ) {
				$stand += 2 * $f[ $i ][1] - 1;
				++$i;
			}
			if ( $m >= $von ) {
				++$aus[ $m ][ 3 - max( -3, min( 3, $stand ) ) ];
			}
		}
	}
	return $aus;
}

/**
 * Bänder übereinander, das erste oben: je Band ein Pfad in einem Feld von 90 mal 100. $zaehlung: x => Anzahl je Band.
 */
function dct_ausgang_baender( $zaehlung, $klassen ) {
	$html = '';
	$zahl = fn( $x ) => (string) round( $x, 1 );
	foreach ( $klassen as $i => $klasse ) {
		$oben  = array();
		$unten = array();
		$da    = false;
		foreach ( $zaehlung as $x => $z ) {
			$summe   = max( 1, array_sum( $z ) );
			$o       = 100 * array_sum( array_slice( $z, 0, $i ) ) / $summe;
			$u       = $o + 100 * $z[ $i ] / $summe;
			$da      = $da || $z[ $i ];
			$oben[]  = $x . ' ' . $zahl( $o );
			$unten[] = $x . ' ' . $zahl( $u );
		}
		if ( $da ) {
			$html .= '<path class="' . $klasse . '" d="M' . implode( 'L', $oben ) . 'L' . implode( 'L', array_reverse( $unten ) ) . 'z"/>';
		}
	}
	return $html;
}

/** Klassen der sieben Bänder, oben drei Tore vorn. */
const DCT_AUSGANG_BAENDER = array( 'ist-p3', 'ist-p2', 'ist-p1', 'ist-0', 'ist-m1', 'ist-m2', 'ist-m3' );

/** Das große Bild: wie diese Spiele bis zu diesem Stand liefen und wie sie weitergingen. */
function dct_ausgang_strom( $spiele ) {
	return '<svg viewBox="0 0 90 100" preserveAspectRatio="none" aria-hidden="true">' . ( $spiele ? dct_ausgang_baender( dct_ausgang_zaehlung( $spiele ), DCT_AUSGANG_BAENDER ) : '' ) . '</svg>';
}

/** „gegen Köln“ verlinkt, darunter das Datum und was nach dieser Minute noch fiel. */
function dct_ausgang_zeile( $s, $minute ) {
	list( $wir, $die ) = dct_ausgang_stand( $s, $minute );
	$danach = array();
	$f      = $s['f'];
	usort( $f, fn( $a, $b ) => $a[0] <=> $b[0] );
	foreach ( $f as $t ) {
		if ( $t[0] > $minute ) {
			$wir     += $t[1];
			$die     += 1 - $t[1];
			$danach[] = "$wir:$die ($t[0].)";
		}
	}
	$url = dct_zettel_url( $s['z'], $s['jahr'] );
	$wer = esc_html( dct_gegen( $s ) );
	return '<li><b class="ist-' . array( 's', 'u', 'n' )[ 1 - ( $s['tore'][0] <=> $s['tore'][1] ) ] . '">' . (int) $s['tore'][0] . ':' . (int) $s['tore'][1] . '</b><p>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $wer . '</a>' : $wer )
		. '<small>' . esc_html( wp_date( 'j. F Y', dct_minuten_zeit( $s['tag'] ) ) . ', ' . ( $danach ? 'danach ' . implode( ', ', $danach ) : 'danach kein Tor mehr' ) ) . '</small></p></li>';
}

/** Die häufigsten Ergebnisse dieser Spiele: „1:0“ => Anzahl. */
function dct_ausgang_endstaende( $spiele, $anzahl = 8 ) {
	$aus = array_count_values( array_map( fn( $s ) => $s['tore'][0] . ':' . $s['tore'][1], $spiele ) );
	$tore = fn( $k ) => array_sum( array_map( 'intval', explode( ':', $k ) ) );
	uksort( $aus, fn( $a, $b ) => $aus[ $b ] <=> $aus[ $a ] ?: ( $tore( $a ) <=> $tore( $b ) ?: strnatcmp( $b, $a ) ) );
	return array_slice( $aus, 0, $anzahl, true );
}

function dct_ausgang_endzeile( $ergebnis, $zahl, $hoch ) {
	list( $wir, $die ) = array_map( 'intval', explode( ':', $ergebnis ) );
	return '<li class="ist-' . array( 's', 'u', 'n' )[ 1 - ( $wir <=> $die ) ] . '" style="--w:' . round( $zahl / max( 1, $hoch ), 3 ) . '"><b>' . $ergebnis . '</b><i aria-hidden="true"></i><span>' . $zahl . '-mal</span></li>';
}

/**
 * Was js/ausgang.js braucht. Ein Spiel: Tag (auswärts negativ), Gegner als Nummer, dann je Tor Minute mal zwei, plus eins für Gladbach.
 */
function dct_ausgang_daten() {
	$gegner = array();
	$spiele = array();
	foreach ( dct_ausgang_spiele() as $s ) {
		$gegner[ $s['gegner'] ] ??= count( $gegner );
		$f = $s['f'];
		usort( $f, fn( $a, $b ) => $a[0] <=> $b[0] );
		$spiele[] = array_merge( array( $s['heim'] ? $s['tag'] : -$s['tag'], $gegner[ $s['gegner'] ] ), array_map( fn( $t ) => $t[0] * 2 + $t[1], $f ) );
	}
	return array(
		'start'  => DCT_AUSGANG_START,
		'quote'  => DCT_AUSGANG_QUOTE,
		'zettel' => get_option( 'permalink_structure' ) && dct_zufall_url() ? home_url( '/saison/' ) : '',
		'gegner' => array_map( fn( $g ) => array( (string) $g, dct_duell_kurz( $g ), dct_gegen( array( 'gegner' => $g, 'heim' => true ) ), dct_gegen( array( 'gegner' => $g, 'heim' => false ) ) ), array_keys( $gegner ) ),
		'spiele' => $spiele,
	);
}

/** Die fünf Abstände unter „Ab wann reicht ein Vorsprung?“. */
function dct_ausgang_abstaende() {
	return array( 2 => 'Zwei Tore vorn', 1 => 'Ein Tor vorn', 0 => 'Unentschieden', -1 => 'Ein Tor hinten', -2 => 'Zwei Tore hinten' );
}

/**
 * Zu einem Abstand: je Minute, wie die Spiele endeten. Erst ab der Minute, ab der es genug Spiele gibt. Minute => array( S, U, N ).
 */
function dct_ausgang_verlauf( $abstand ) {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( dct_ausgang_spiele() as $s ) {
			$stand = 0;
			$i     = 0;
			$f     = $s['f'];
			usort( $f, fn( $a, $b ) => $a[0] <=> $b[0] );
			$wie = 1 - ( $s['tore'][0] <=> $s['tore'][1] );
			for ( $m = 0; $m <= 90; $m++ ) {
				while ( isset( $f[ $i ] ) && $f[ $i ][0] <= $m ) {
					$stand += 2 * $f[ $i ][1] - 1;
					++$i;
				}
				$alle[ $stand ][ $m ] ??= array( 0, 0, 0 );
				++$alle[ $stand ][ $m ][ $wie ];
			}
		}
	}
	$aus = $alle[ $abstand ] ?? array();
	ksort( $aus );
	// Bis es einmal genug sind, bleibt das Feld leer.
	while ( $aus && array_sum( reset( $aus ) ) < DCT_AUSGANG_QUOTE ) {
		$aus = array_slice( $aus, 1, null, true );
	}
	return $aus;
}

/** Der kleinste Abstand nach unten oder oben, den Gladbach je Spiel hatte, und bis zu welcher Minute es noch falsch stand. */
function dct_ausgang_wende( $s ) {
	$stand = 0;
	$tief  = 0;
	$hoch  = 0;
	$bis   = 0;
	$sieg  = $s['tore'][0] > $s['tore'][1];
	$f     = $s['f'];
	usort( $f, fn( $a, $b ) => $a[0] <=> $b[0] );
	for ( $m = 1, $i = 0; $m <= 90; $m++ ) {
		while ( isset( $f[ $i ] ) && $f[ $i ][0] <= $m ) {
			$stand += 2 * $f[ $i ][1] - 1;
			$tief   = min( $tief, $stand );
			$hoch   = max( $hoch, $stand );
			++$i;
		}
		if ( $sieg ? $stand < 0 : $stand > 0 ) {
			$bis = $m;
		}
	}
	return array( 'bis' => $bis, 'tief' => $tief, 'hoch' => $hoch );
}

/**
 * Die Spiele, die am spätesten gedreht wurden: $sieg true aus Rückstand gewonnen, false aus Führung verloren. Steht es am Ende der Liste gleich, kommen alle mit.
 */
function dct_ausgang_spaet( $sieg, $anzahl = 5 ) {
	$liste = array();
	foreach ( dct_ausgang_spiele() as $s ) {
		if ( ( $s['tore'][0] <=> $s['tore'][1] ) === ( $sieg ? 1 : -1 ) ) {
			$w = dct_ausgang_wende( $s );
			if ( $w['bis'] ) {
				$liste[] = $s + $w;
			}
		}
	}
	usort( $liste, fn( $a, $b ) => $b['bis'] <=> $a['bis'] ?: $b['tag'] <=> $a['tag'] );
	$grenze = $liste[ $anzahl - 1 ]['bis'] ?? 0;
	return array_values( array_filter( $liste, fn( $s ) => $s['bis'] >= $grenze ) );
}

/** Nach wie vielen Spielen mit mindestens zwei Toren Vorsprung (oder Rückstand) das Gegenteil herauskam, das neueste zuerst. */
function dct_ausgang_zwei( $sieg ) {
	return array_values( array_filter( dct_ausgang_spiele(), fn( $s ) => ( $s['tore'][0] <=> $s['tore'][1] ) === ( $sieg ? 1 : -1 ) && ( $sieg ? dct_ausgang_wende( $s )['tief'] <= -2 : dct_ausgang_wende( $s )['hoch'] >= 2 ) ) );
}

/** „Danach trafen Netzer (84.) und le Fevre (90.).“ */
function dct_ausgang_schuetzen( $s ) {
	$sieg = $s['tore'][0] > $s['tore'][1];
	$wer  = array();
	$f    = $s['f'];
	usort( $f, fn( $a, $b ) => $a[0] <=> $b[0] );
	foreach ( $f as $t ) {
		if ( $t[0] > $s['bis'] && (bool) $t[1] === $sieg ) {
			$name           = 'Eigentor' === $t[2][4] ? 'ein Eigentor' : dct_zettel_schuetze( $s['z'], $t[2] );
			$wer[ $name ][] = $t[0] . '.';
		}
	}
	$teile = array();
	foreach ( $wer as $name => $minuten ) {
		$teile[] = $name . ' (' . dct_aufzaehlung( $minuten ) . ')';
	}
	return 'Danach traf' . ( count( $teile ) > 1 ? 'en ' : ' ' ) . dct_aufzaehlung( $teile ) . '.';
}

/** Ein Eintrag in „Am spätesten gedreht“ und „Am spätesten verspielt“. */
function dct_ausgang_eintrag( $s ) {
	list( $wir, $die ) = dct_ausgang_stand( $s, $s['bis'] );
	$url  = dct_zettel_url( $s['z'], $s['jahr'] );
	$text = esc_html( $s['tore'][0] . ':' . $s['tore'][1] . ' ' . dct_gegen( $s ) );
	return '<li><p class="ausgang__bis"><b>' . (int) $s['bis'] . '.</b> <span>Minute</span></p><div><h4>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : $text ) . '</h4>' . dct_streifen( dct_zettel_tore( $s['z'] ) )
		. '<p>' . esc_html( wp_date( 'j. F Y', dct_minuten_zeit( $s['tag'] ) ) . ". Bis dahin stand es $wir:$die. " . dct_ausgang_schuetzen( $s ) ) . '</p></div></li>';
}

/**
 * Für andere Seiten: wie die Spiele endeten, in denen es nach 5, 10, 15 bis 85 Minuten so stand. Gemerkt, bis ein Spiel dazukommt.
 *
 * @return int[] array( S, U, N )
 */
function dct_ausgang_kurz( $minute, $wir, $die ) {
	static $da = null;
	if ( null === $da ) {
		$stand = DCT_VERSION . ' ' . ( dct_saison()['stand'] ?? 0 );
		$da    = get_transient( 'dct_ausgang' );
		if ( ! is_array( $da ) || ( $da[0] ?? '' ) !== $stand ) {
			$tafel = array();
			foreach ( dct_ausgang_spiele() as $s ) {
				$wie = 1 - ( $s['tore'][0] <=> $s['tore'][1] );
				for ( $m = 5; $m < 90; $m += 5 ) {
					$k                   = $m . '-' . implode( '-', dct_ausgang_stand( $s, $m ) );
					$tafel[ $k ]       ??= array( 0, 0, 0 );
					++$tafel[ $k ][ $wie ];
				}
			}
			$da = array( $stand, $tafel );
			set_transient( 'dct_ausgang', $da, DAY_IN_SECONDS );
		}
	}
	return $da[1][ "$minute-$wir-$die" ] ?? array( 0, 0, 0 );
}

/** Die Adresse der Seite mit diesem Stand, leer, solange sie nicht veröffentlicht ist. */
function dct_ausgang_url( $minute, $wir, $die ) {
	$url = dct_seite_url( 'wie-ging-das-aus' );
	return $url ? "$url#$minute-$wir-$die" : '';
}

/**
 * Auf dem Spielzettel unter dem Verlauf: „Mit 1:0 ging Gladbach in 168 Ligaspielen in die Pause und gewann 128 davon.“
 */
function dct_ausgang_pause( $z ) {
	$url = $z['pokal'] || ! is_array( $z['lauf'] ?? null ) || empty( $z['tore'] ) ? '' : dct_ausgang_url( 45, 0, 0 );
	if ( ! $url ) {
		return '';
	}
	$wir = 0;
	$die = 0;
	foreach ( $z['lauf'] as $t ) {
		if ( dct_minuten_zahl( $t ) <= 45 ) {
			++${ $t[2] === $z['heim'] ? 'wir' : 'die' };
		}
	}
	$b    = dct_ausgang_kurz( 45, $wir, $die );
	$n    = array_sum( $b );
	$tore = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$wie  = 1 - ( $tore[0] <=> $tore[1] );
	if ( ! $n || ! $b[ $wie ] ) {
		return '';
	}
	$link = '<a href="' . esc_url( dct_ausgang_url( 45, $wir, $die ) ) . '">' . ( 1 === $n ? 'nur in diesem Ligaspiel' : 'in ' . dct_zahlwort( $n ) . ' Ligaspielen' ) . '</a>';
	$was  = array( 'gewann es', 'endeten unentschieden', 'verlor es' )[ $wie ];
	if ( 1 === $n ) {
		$rest = '.';
	} elseif ( $b[ $wie ] === $n ) {
		$rest = '. ' . ( 2 === $n ? array( 'Es hat beide gewonnen.', 'Beide endeten unentschieden.', 'Es hat beide verloren.' ) : array( 'Es hat sie alle gewonnen.', 'Alle endeten unentschieden.', 'Es hat sie alle verloren.' ) )[ $wie ];
	} elseif ( 1 === $b[ $wie ] ) {
		$rest = '. Nur dieses hier ' . array( 'hat es gewonnen', 'endete unentschieden', 'hat es verloren' )[ $wie ] . '.';
	} else {
		$rest = '. ' . dct_satzanfang( dct_zahlwort( $b[ $wie ] ) ) . " davon $was, dieses hier mitgezählt.";
	}
	return "Mit $wir:$die ging Gladbach $link in die Pause$rest";
}

/**
 * Während des Spiels: wie Spiele mit diesem Stand bisher endeten. Die Minute ist nur ungefähr bekannt und wird auf fünf abgerundet.
 */
function dct_ausgang_live( $s, $l ) {
	if ( ! empty( $s['pokal'] ) || empty( $s['zeit'] ) || ! empty( $l['fertig'] ) || empty( $l['stand'] ) || dct_live_vorbei( $s['zeit'] ) || dct_live_still( $l ) ) {
		return '';
	}
	$pause  = dct_live_pause( $s['zeit'], $l );
	$minute = $pause ? 45 : intdiv( (int) dct_live_minute( $l + $s, array_map( fn( $t ) => min( 90, (int) $t['minute'] ), $l['tore'] ?? array() ) ), 5 ) * 5;
	$minute = min( 85, $minute );
	$stand  = $s['heim'] ? $l['stand'] : array_reverse( $l['stand'] );
	$b      = $minute >= 10 ? dct_ausgang_kurz( $minute, ...$stand ) : array( 0, 0, 0 );
	$n      = array_sum( $b );
	if ( $n < DCT_AUSGANG_QUOTE ) {
		return '';
	}
	$url  = dct_ausgang_url( $minute, ...$stand );
	$wann = $pause ? 'zur Pause' : 'nach gut ' . $minute . ' Minuten';
	$text = $n . '-mal stand es für Gladbach in der Liga ' . $wann . ' ' . implode( ':', $stand ) . '.';
	return '<p class="live__frueher">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text ) ) . ' ' . esc_html( ( $b[0] ? dct_satzanfang( dct_ausgang_zahl( $b[0] ) ) : 'Keins' ) . ' davon hat es gewonnen, ' . ( $b[1] ? dct_ausgang_zahl( $b[1] ) : 'keins' ) . ( $b[1] > 1 ? ' endeten' : ' endete' ) . ' unentschieden.' ) . '</p>';
}

/** Das Bild für Kacheln: alle Spiele, in denen es zur Pause 1:0 stand, von der ersten bis zur letzten Minute. */
function dct_ausgang_silhouette() {
	$alle = dct_ausgang_bei( ...DCT_AUSGANG_START );
	return $alle ? '<svg class="ausgang__klein" viewBox="0 0 90 100" preserveAspectRatio="none" aria-hidden="true">' . dct_ausgang_baender( array_filter( dct_ausgang_zaehlung( $alle ), fn( $m ) => 0 === $m % 3, ARRAY_FILTER_USE_KEY ), DCT_AUSGANG_BAENDER ) . '<path class="ist-da" d="M59.4 0h1.2v100h-1.2z"/></svg>' : '';
}

/** Ein Foto je Spalte: Nummer im Lager, Ausschnitt, was die Unterschrift noch dazusagt. */
function dct_ausgang_fotos() {
	return array(
		'gedreht'   => array( 'enschede1975-jubel', '50% 30%', 'Drei Jahre später schoss er in der 83. Minute das 3:2 gegen Düsseldorf' ),
		'verspielt' => array( 'park2026-elversberg-jubel', '50% 60%', '' ),
	);
}
