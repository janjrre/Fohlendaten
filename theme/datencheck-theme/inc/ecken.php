<?php
/**
 * Seite „Über wie viele Ecken?“: Zwei Gladbacher kennen sich, wenn sie zur selben Zeit im Kader standen.
 * Von dort geht es über Mitspieler weiter. Wer dazwischensteht, ist eine Ecke.
 * Gerechnet wird in halben Spielzeiten: 2 × Startjahr ist die Hinrunde, eins mehr die Rückrunde. Wer im Winter ging, kennt so den nicht, der im selben Winter kam.
 * js/ecken.js rechnet genauso, nur im Browser. Wer hier etwas ändert, ändert es dort mit.
 */
defined( 'ABSPATH' ) || exit;

/** Von ihm aus sind im Schnitt alle am nächsten. test/theme.php rechnet das nach. */
const DCT_ECKEN_MITTE = 'uwe-kamps';
/** Hier beginnt die längste Kette, und mit wem sie enden soll, solange er noch am weitesten weg ist. */
const DCT_ECKEN_ERSTER = 'heinz-ditgens';
/** Damit geht die Seite auf. */
const DCT_ECKEN_START = array( 'guenter-netzer', 'marco-reus' );
/** Zum Ausprobieren unter der Auswahl. */
const DCT_ECKEN_PAARE = array( array( 'berti-vogts', 'yann-sommer' ), array( 'jupp-heynckes', 'raffael' ), array( 'lothar-matthaeus', 'granit-xhaka' ), array( 'albert-bruells', 'juan-arango' ) );

/** Alle, die in einer Saison im Kader standen, die mit den meisten Ligaspielen zuerst. Die Reihenfolge entscheidet bei gleich guten Wegen. */
function dct_ecken_leute() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array_filter( dct_gladbacher(), fn( $e ) => $e['j'] && $e['z'] );
		uasort( $aus, fn( $a, $b ) => (int) $b['sp'] <=> (int) $a['sp'] ?: strcmp( $a['id'], $b['id'] ) );
	}
	return $aus;
}

/** Die halben Spielzeiten, in denen einer da war. Kam er laut seinen Jahren erst nach Silvester, fehlt die Hinrunde, ging er vorher, die Rückrunde. */
function dct_ecken_halbe( $e ) {
	static $gemerkt = array();
	if ( ! isset( $gemerkt[ $e['id'] ] ) ) {
		$aus = array();
		foreach ( $e['j'] as $j ) {
			$da = array( 2 * $j, 2 * $j + 1 );
			$m  = array();
			foreach ( $e['z'] as $z ) {
				$halb = array_values( array_filter( $da, fn( $h ) => $h % 2 ? ( $z[1] ?? 9999 ?: 9999 ) > $j && $z[0] <= $j + 1 : $z[0] <= $j && ( $z[1] ?? 9999 ?: 9999 ) >= $j ) );
				$m    = count( $halb ) >= count( $m ) ? $halb : $m;
			}
			$aus = array_merge( $aus, $m ? $m : $da );
		}
		$gemerkt[ $e['id'] ] = $aus;
	}
	return $gemerkt[ $e['id'] ];
}

/** Ist er heute noch da? */
function dct_ecken_offen( $e ) {
	return $e['z'] && empty( end( $e['z'] )[1] );
}

/** Wer mit wem: array( id => array( id => gemeinsame Spielzeiten ) ), in der Reihenfolge von dct_ecken_leute(). */
function dct_ecken_netz() {
	static $netz = null;
	if ( null === $netz ) {
		$leute = dct_ecken_leute();
		$rang  = array_flip( array_keys( $leute ) );
		$kader = array();
		$netz  = array();
		foreach ( $leute as $id => $e ) {
			foreach ( dct_ecken_halbe( $e ) as $h ) {
				$kader[ $h ][] = $id;
			}
		}
		foreach ( $leute as $id => $e ) {
			$mit = array();
			foreach ( dct_ecken_halbe( $e ) as $h ) {
				foreach ( $kader[ $h ] as $wer ) {
					$mit[ $wer ][ intdiv( $h, 2 ) ] = 1;
				}
			}
			unset( $mit[ $id ] );
			$mit = array_map( 'count', $mit );
			uksort( $mit, fn( $a, $b ) => $rang[ $a ] <=> $rang[ $b ] );
			$netz[ $id ] = $mit;
		}
	}
	return $netz;
}

/** Wie viele Schritte es von einem aus zu allen anderen sind: array( id => Schritte ), die Nächsten zuerst. */
function dct_ecken_weit( $von ) {
	$netz = dct_ecken_netz();
	$weit = isset( $netz[ $von ] ) ? array( $von => 0 ) : array();
	$dran = array_keys( $weit );
	for ( $i = 0; $i < count( $dran ); $i++ ) { // phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops, Generic.CodeAnalysis.ForLoopWithTestFunctionCall -- die Schlange wächst im Lauf
		foreach ( $netz[ $dran[ $i ] ] as $wer => $n ) {
			if ( ! isset( $weit[ $wer ] ) ) {
				$weit[ $wer ] = $weit[ $dran[ $i ] ] + 1;
				$dran[]       = $wer;
			}
		}
	}
	return $weit;
}

/**
 * Der kürzeste Weg von einem zum anderen, beide mit dabei. Unter gleich kurzen gewinnt der, auf dem die Nachbarn
 * länger zusammen waren und die Männer dazwischen mehr Spiele machten. Ohne Verbindung ist er leer.
 */
function dct_ecken_weg( $von, $nach ) {
	$leute = dct_ecken_leute();
	if ( ! isset( $leute[ $von ], $leute[ $nach ] ) || $von === $nach ) {
		return array();
	}
	// Hin und zurück soll derselbe Weg herauskommen.
	$rang = array_flip( array_keys( $leute ) );
	if ( $rang[ $von ] > $rang[ $nach ] ) {
		return array_reverse( dct_ecken_weg( $nach, $von ) );
	}
	$netz = dct_ecken_netz();
	$weit = dct_ecken_weit( $von );
	if ( ! isset( $weit[ $nach ] ) ) {
		return array();
	}
	$gut = array( $von => 0 );
	$vor = array();
	foreach ( $weit as $id => $n ) {
		if ( $n >= $weit[ $nach ] ) {
			break;
		}
		foreach ( $netz[ $id ] as $wer => $zusammen ) {
			if ( $weit[ $wer ] !== $n + 1 ) {
				continue;
			}
			$wert = $gut[ $id ] + 100 * min( 3, $zusammen ) + ( $wer === $nach ? 0 : min( 300, (int) $leute[ $wer ]['sp'] ) );
			if ( $wert > ( $gut[ $wer ] ?? -1 ) ) {
				$gut[ $wer ] = $wert;
				$vor[ $wer ] = $id;
			}
		}
	}
	$weg = array( $nach );
	while ( $weg[0] !== $von ) {
		array_unshift( $weg, $vor[ $weg[0] ] );
	}
	return $weg;
}

/** Wie viele gleich kurze Wege es gibt. */
function dct_ecken_wege_zahl( $von, $nach ) {
	$netz = dct_ecken_netz();
	$weit = dct_ecken_weit( $von );
	$zahl = array( $von => 1 );
	foreach ( $weit as $id => $n ) {
		foreach ( $netz[ $id ] as $wer => $zusammen ) {
			if ( $weit[ $wer ] === $n + 1 ) {
				$zahl[ $wer ] = ( $zahl[ $wer ] ?? 0 ) + $zahl[ $id ];
			}
		}
	}
	return $zahl[ $nach ] ?? 0;
}

/** Aus einzelnen Halbjahren zusammenhängende Stücke: array( erstes, letztes ). */
function dct_ecken_stuecke( $jahre ) {
	$aus = array();
	foreach ( $jahre as $j ) {
		$k = array_key_last( $aus );
		if ( null !== $k && $aus[ $k ][1] === $j - 1 ) {
			$aus[ $k ][1] = $j;
		} else {
			$aus[] = array( $j, $j );
		}
	}
	return $aus;
}

/** „1971 bis 1973“, bei einer einzigen Spielzeit „1976/77“, bei einem halben Jahr „2005“ und bei zweien, die heute noch da sind, „seit 2024“. */
function dct_ecken_zusammen( $a, $b ) {
	$aus = array();
	foreach ( dct_ecken_stuecke( array_values( array_intersect( dct_ecken_halbe( $a ), dct_ecken_halbe( $b ) ) ) ) as $s ) {
		$von   = intdiv( $s[0] + 1, 2 );
		$bis   = intdiv( $s[1] + 1, 2 );
		$heute = dct_ecken_offen( $a ) && dct_ecken_offen( $b ) && end( $a['j'] ) === intdiv( $s[1], 2 );
		$aus[] = $s[0] % 2 || $s[1] !== $s[0] + 1 ? ( $heute ? 'seit ' . $von : ( $von === $bis ? (string) $von : $von . ' bis ' . $bis ) ) : dct_torjaeger_zeit( $von );
	}
	return dct_aufzaehlung( $aus );
}

/** Die Überschrift über dem Weg: „Vier Ecken“. */
function dct_ecken_titel( $weg ) {
	$n = count( $weg ) - 2;
	return ! $weg ? 'Kein Weg' : ( $n ? ( 1 === $n ? 'Eine Ecke' : dct_zahlwort( $n, true ) . ' Ecken' ) : 'Keine Ecke' );
}

/** Der Weg als Treppe auf der Zeitachse: je Mann ein Balken für seine Jahre, eine Brücke zum Nächsten für die gemeinsamen. */
function dct_ecken_kette( $weg ) {
	$leute = array_map( fn( $id ) => dct_ecken_leute()[ $id ], $weg );
	// Auf der Achse ist jede Zahl ein Neujahr: Die Hinrunde liegt davor, die Rückrunde dahinter.
	$ab    = fn( $h ) => ( $h + 1 ) / 2;
	$halbe = array_merge( array(), ...array_map( 'dct_ecken_halbe', $leute ) );
	$bis   = $ab( max( $halbe ) + 1 );
	$takt  = $bis - $ab( min( $halbe ) ) > 24 ? 10 : 5;
	$von   = intdiv( min( $halbe ) + 1, 2 * $takt ) * $takt;
	$lage  = fn( $s ) => 'left:' . round( ( $ab( $s[0] ) - $von ) / ( $bis - $von ) * 100, 2 ) . '%;width:' . round( ( $s[1] + 1 - $s[0] ) / 2 / ( $bis - $von ) * 100, 2 ) . '%';
	$achse = '';
	for ( $j = $von; $j < $bis - .06 * ( $bis - $von ); $j += $takt ) {
		$achse .= '<i style="left:' . round( ( $j - $von ) / ( $bis - $von ) * 100, 2 ) . '%">' . $j . '</i>';
	}
	$html = '';
	foreach ( $leute as $i => $e ) {
		$naechster = $leute[ $i + 1 ] ?? null;
		$hier      = dct_ecken_stuecke( dct_ecken_halbe( $e ) );
		$bruecke   = $naechster ? dct_ecken_stuecke( array_values( array_intersect( dct_ecken_halbe( $e ), dct_ecken_halbe( $naechster ) ) ) ) : array();
		// Der Name steht neben der Brücke, auf der Seite mit mehr Platz. Beim Letzten fängt er mit dem Balken an oder hört mit ihm auf.
		$stuecke = $bruecke ? $bruecke : $hier;
		$links   = ( $ab( $stuecke[0][0] ) - $von ) / ( $bis - $von ) * 100;
		$rechts  = 100 - ( $ab( end( $stuecke )[1] + 1 ) - $von ) / ( $bis - $von ) * 100;
		$seite   = $links > $rechts;
		$x       = $bruecke ? 100 - ( $seite ? $links : $rechts ) : ( $seite ? $rechts : $links );
		$html   .= '<li class="' . ( $seite ? 'ist-links' : 'ist-rechts' ) . ( $bruecke ? '' : ' ist-ende' ) . ( $x > 42 && $bruecke ? ' ist-eng' : '' ) . '" style="--x:' . round( $x, 2 ) . '%"><div class="ecken__bahn" aria-hidden="true">';
		foreach ( $hier as $s ) {
			$html .= '<i style="' . $lage( $s ) . '"></i>';
		}
		foreach ( $bruecke as $s ) {
			$html .= '<i class="ist-bruecke" style="' . $lage( $s ) . '"></i>';
		}
		$html .= '</div><div class="ecken__wer">' . dct_lager_gesicht_immer( $e ) . '<div><h3>' . dct_gladbacher_link( $e ) . '</h3><p>' . esc_html( dct_gladbacher_zeit( $e ) ) . '</p>'
			. ( $naechster ? '<p class="ecken__mit"><span class="screen-reader-text">Mit ' . esc_html( $naechster['n'] ) . ' </span>' . esc_html( 'zusammen ' . str_replace( array( ' bis ', 'seit ' ), array( "\u{a0}bis\u{a0}", "seit\u{a0}" ), dct_ecken_zusammen( $e, $naechster ) ) ) . '</p>' : '' ) . '</div></div></li>';
	}
	return '<div class="ecken__treppe' . ( $bis - $von > 7 * $takt ? ' ist-lang' : '' ) . '" style="--takt:' . round( $takt / ( $bis - $von ) * 100, 3 ) . '%"><p class="ecken__achse" aria-hidden="true"><span>' . $achse . '</span></p><ol>' . $html . '</ol></div>';
}

/** Alle für js/ecken.js: Kürzel, Name, Jahre, Spiele, Bild, Adresse, die halben Spielzeiten im Kader als Stücke und ob er noch da ist. */
function dct_ecken_auswahl() {
	$url = trailingslashit( dct_seite_url( 'gladbacher' ) );
	$weg = dct_lager() ? preg_replace( '~[^/]+$~', '', dct_lager_url( current( dct_lager() ), '160' ) ) : '';
	$aus = array();
	foreach ( dct_ecken_leute() as $id => $e ) {
		$bild  = preg_match( '~src="([^"]+)"~', dct_lager_gesicht( $id ), $m ) ? html_entity_decode( $m[1] ) : '';
		$aus[] = array( $id, $e['n'], dct_gladbacher_zeit( $e ), (int) $e['sp'], str_replace( $weg, '', $bild ), $url ? str_replace( $url, '', dct_gladbacher_url( $id ) ) : '', dct_ecken_stuecke( dct_ecken_halbe( $e ) ), mb_substr( dct_gladbacher_nach( $e ), 0, 1 ), (int) dct_ecken_offen( $e ) );
	}
	return array( 'leute' => $aus, 'bilder' => $weg, 'seiten' => $url, 'start' => DCT_ECKEN_START );
}

/** Wie weit alle von einem weg sind: array( Ecken => Anzahl ). */
function dct_ecken_ringe( $von ) {
	$aus = array();
	foreach ( dct_ecken_weit( $von ) as $n ) {
		if ( $n ) {
			$aus[ $n - 1 ] = ( $aus[ $n - 1 ] ?? 0 ) + 1;
		}
	}
	return $aus;
}

/** So viele Kästchen wie Leute, zwanzig in einer Reihe. */
function dct_ecken_kaestchen( $n ) {
	$weg = '';
	for ( $i = 0; $i * 20 < $n; $i++ ) {
		$weg .= 'M.1 ' . ( $i + .5 ) . 'h' . min( 20, $n - 20 * $i );
	}
	return '<svg viewBox="0 0 20 ' . ceil( $n / 20 ) . '" aria-hidden="true" focusable="false"><path d="' . $weg . '"/></svg>';
}

/** Die längste Kette: vom Ersten bis zu dem im heutigen Kader mit den meisten Spielen, der noch am weitesten weg ist. */
function dct_ecken_laengste() {
	$weit  = dct_ecken_weit( DCT_ECKEN_ERSTER );
	$leute = dct_ecken_leute();
	$fern  = array_keys( $weit, $weit ? max( $weit ) : 0, true );
	$jetzt = max( array_map( fn( $e ) => end( $e['j'] ), $leute ) );
	foreach ( array( true, false ) as $heute ) {
		foreach ( array_keys( $leute ) as $id ) {
			if ( in_array( $id, $fern, true ) && ( ! $heute || in_array( $jetzt, $leute[ $id ]['j'], true ) ) ) {
				return dct_ecken_weg( DCT_ECKEN_ERSTER, $id );
			}
		}
	}
	return array();
}

/** Der Link im Steckbrief bei „Mitspieler“. */
function dct_ecken_verweis( $id ) {
	$url = isset( dct_ecken_leute()[ $id ] ) ? dct_seite_url( 'ueber-ecken' ) : '';
	return $url ? ' <a href="' . esc_url( $url . '#' . $id ) . '">Wen er über Ecken kennt</a>' : '';
}

/** Kleine Treppe fürs Archiv. */
function dct_ecken_silhouette() {
	$gruen = '';
	$hell  = '';
	foreach ( array( array( 0, 26 ), array( 18, 30 ), array( 38, 38 ), array( 66, 24 ), array( 82, 38 ) ) as $i => $b ) {
		$gruen .= 'M' . $b[0] . ' ' . ( 6 + 13 * $i ) . 'h' . $b[1];
		$hell  .= $i < 4 ? 'M' . array( 22, 43, 71, 86 )[ $i ] . ' ' . ( 6 + 13 * $i ) . 'v13' : '';
	}
	return '<svg class="silhouette ecken__klein" viewBox="0 0 120 64" aria-hidden="true" focusable="false"><path class="ist-bruecke" d="' . $hell . '"/><path d="' . $gruen . '"/></svg>';
}
