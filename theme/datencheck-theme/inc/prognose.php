<?php
/**
 * „Steigt Gladbach ab?“: Der Server spielt die restlichen Ligaspiele 20.000-mal durch und zählt, wo Gladbach landet.
 *
 * Jeder Verein bekommt eine Stärke für den Angriff und eine für die Abwehr. Beide kommen aus den Toren dieser Saison und
 * zu einem Teil aus der vorigen, Aufsteiger beginnen mit dem Schnitt früherer Aufsteiger. Daraus folgt für jedes offene
 * Spiel, wie viele Tore beide Seiten im Schnitt schießen. Die vier Werte in DCT_PROGNOSE sind an den Spielzeiten 2011/12
 * bis 2025/26 geeicht (werkzeuge/prognose.php rechnet sie nach).
 *
 * Der Zufall fängt immer mit derselben Zahl an. Gleiche Tabelle, gleiches Ergebnis, auch im Browser (js/laeufe.js).
 */
defined( 'ABSPATH' ) || exit;

const DCT_LAEUFE   = 20000;
const DCT_PROGNOSE = array(
	'vorjahr'    => 26,                  // so viele Spiele wiegt die vorige Saison
	'halten'     => .7,                  // so viel vom Abstand zum Durchschnitt bleibt über den Sommer
	'aufsteiger' => array( .8, 1.12 ),   // Angriff und Abwehr der Aufsteiger, 1 ist der Durchschnitt der Liga
	'streuung'   => .12,                 // so ungenau sind die Stärken
);

/**
 * Tore im Schnitt, zu Hause und auswärts. Spiele: heim, gast, Tore heim, Tore gast.
 */
function dct_tore_schnitt( $spiele ) {
	$n = max( 1, count( $spiele ) );
	return array( array_sum( array_column( $spiele, 2 ) ) / $n, array_sum( array_column( $spiele, 3 ) ) / $n );
}

/**
 * Angriff und Abwehr je Verein. Start sind die Werte vor der Saison, sie wiegen so viel wie $gewicht Spiele.
 */
function dct_staerken( $vor, $spiele, $schnitt, $gewicht ) {
	list( $h, $a ) = $schnitt;
	$mitte         = $gewicht * ( $h + $a ) / 2;
	$angriff       = array_map( fn( $s ) => $s[0], $vor );
	$abwehr        = array_map( fn( $s ) => $s[1], $vor );
	$fuer          = array_fill_keys( array_keys( $vor ), 0 );
	$gegen         = $fuer;
	foreach ( $spiele as list( $x, $y, $t, $u ) ) {
		$fuer[ $x ]  += $t;
		$fuer[ $y ]  += $u;
		$gegen[ $x ] += $u;
		$gegen[ $y ] += $t;
	}
	for ( $r = 0; $r < 30; $r++ ) {
		$soll = array_fill_keys( array_keys( $vor ), $mitte );
		foreach ( $spiele as list( $x, $y ) ) {
			$soll[ $x ] += $h * $abwehr[ $y ];
			$soll[ $y ] += $a * $abwehr[ $x ];
		}
		foreach ( $vor as $id => $s ) {
			$angriff[ $id ] = ( $fuer[ $id ] + $mitte * $s[0] ) / $soll[ $id ];
		}
		$soll = array_fill_keys( array_keys( $vor ), $mitte );
		foreach ( $spiele as list( $x, $y ) ) {
			$soll[ $x ] += $a * $angriff[ $y ];
			$soll[ $y ] += $h * $angriff[ $x ];
		}
		foreach ( $vor as $id => $s ) {
			$abwehr[ $id ] = ( $gegen[ $id ] + $mitte * $s[1] ) / $soll[ $id ];
		}
		$q       = array_sum( $angriff ) / count( $angriff );
		$angriff = array_map( fn( $w ) => $w / $q, $angriff );
	}
	$aus = array();
	foreach ( $vor as $id => $s ) {
		$aus[ $id ] = array( $angriff[ $id ], $abwehr[ $id ] );
	}
	return $aus;
}

/**
 * Was die vorige Saison hergibt: Tore im Schnitt und die Stärke jedes Vereins.
 */
function dct_prognose_basis_aus( $spiele ) {
	$ids = array_unique( array_merge( array_column( $spiele, 0 ), array_column( $spiele, 1 ) ) );
	$s   = dct_tore_schnitt( $spiele );
	return array( 'schnitt' => $s, 'staerken' => dct_staerken( array_fill_keys( $ids, array( 1, 1 ) ), $spiele, $s, .01 ) );
}

/**
 * Stärken aller Vereine nach den bisherigen Spielen.
 */
function dct_prognose_kraft( $ids, $gespielt, $basis ) {
	$vor = array();
	foreach ( $ids as $id ) {
		$s          = $basis['staerken'][ $id ] ?? null;
		$vor[ $id ] = $s ? array_map( fn( $w ) => 1 + DCT_PROGNOSE['halten'] * ( $w - 1 ), $s ) : DCT_PROGNOSE['aufsteiger'];
	}
	return dct_staerken( $vor, $gespielt, $basis['schnitt'], DCT_PROGNOSE['vorjahr'] );
}

/**
 * Die Tore, die aus den Stärken für die offenen Spiele folgen.
 */
function dct_prognose_tore( $ids, $gespielt, $rest, $basis ) {
	$s             = dct_prognose_kraft( $ids, $gespielt, $basis );
	list( $h, $a ) = $basis['schnitt'];
	return array_map( fn( $r ) => array( $h * $s[ $r[0] ][0] * $s[ $r[1] ][1], $a * $s[ $r[1] ][0] * $s[ $r[0] ][1] ), $rest );
}

/**
 * Ein Ergebnis so ändern, dass das Heimteam gewinnt (0), beide sich trennen (1) oder die Gäste gewinnen (2).
 */
function dct_prognose_dreh( $x, $y, $aus ) {
	if ( 1 === $aus ) {
		return array( min( $x, $y ), min( $x, $y ) );
	}
	return 0 === $aus ? array( max( $x, $y + 1 ), $y ) : array( $x, max( $y, $x + 1 ) );
}

/**
 * Spielt den Rest der Saison durch.
 *
 * Eine Zahl je Verein hält Punkte, Tordifferenz und Tore: Punkte mal eine Million plus Differenz mal tausend plus Tore.
 * $zaehlen nennt die Spiele, für die alle drei Ausgänge mitgerechnet werden: Was wäre in genau diesem Durchlauf anders?
 */
function dct_prognose_laeufe( $ids, $gespielt, $rest, $tore, $wir, $zaehlen = array(), $laeufe = DCT_LAEUFE ) {
	$stelle = array_flip( $ids );
	$n      = count( $ids );
	$start  = array_fill( 0, $n, 0 );
	foreach ( $gespielt as list( $x, $y, $t, $u ) ) {
		$start[ $stelle[ $x ] ] += dct_punkte( $t, $u ) * 1000000 + ( $t - $u ) * 1000 + $t;
		$start[ $stelle[ $y ] ] += dct_punkte( $u, $t ) * 1000000 + ( $u - $t ) * 1000 + $u;
	}
	$heim    = array_map( fn( $r ) => $stelle[ $r[0] ], $rest );
	$gast    = array_map( fn( $r ) => $stelle[ $r[1] ], $rest );
	$g       = $stelle[ $wir ];
	$ab      = $n - 1; // ab diesem Platz geht es direkt runter
	$streu   = DCT_PROGNOSE['streuung'];
	$minus   = $streu * $streu / 2;
	$z       = 20250827;
	$plaetze = array_fill( 1, $n, 0 );
	$summe   = array_fill( 0, $n, array( 0, 0, 0, 0 ) );
	$anders  = array_fill_keys( $zaehlen, array( array( 0, 0 ), array( 0, 0 ), array( 0, 0 ) ) );
	$angriff = array_fill( 0, $n, 1 );
	$abwehr  = $angriff;
	for ( $l = 0; $l < $laeufe; $l++ ) {
		for ( $i = 0; $i < $n; $i++ ) {
			$z             = $z * 48271 % 2147483647;
			$r             = $streu * sqrt( -2 * log( $z / 2147483647 ) );
			$z             = $z * 48271 % 2147483647;
			$w             = 2 * M_PI * $z / 2147483647;
			$angriff[ $i ] = exp( $r * cos( $w ) - $minus );
			$abwehr[ $i ]  = exp( $r * sin( $w ) - $minus );
		}
		$stand = $start;
		$x     = array();
		$y     = array();
		foreach ( $tore as $m => $t ) {
			$h     = $heim[ $m ];
			$a     = $gast[ $m ];
			$soll  = $t[0] * $angriff[ $h ] * $abwehr[ $a ];
			$z     = $z * 48271 % 2147483647;
			$u     = $z / 2147483647;
			$p     = exp( -$soll );
			$s     = $p;
			$eins  = 0;
			while ( $u > $s && $eins < 12 ) {
				++$eins;
				$p *= $soll / $eins;
				$s += $p;
			}
			$soll  = $t[1] * $angriff[ $a ] * $abwehr[ $h ];
			$z     = $z * 48271 % 2147483647;
			$u     = $z / 2147483647;
			$p     = exp( -$soll );
			$s     = $p;
			$zwei  = 0;
			while ( $u > $s && $zwei < 12 ) {
				++$zwei;
				$p *= $soll / $zwei;
				$s += $p;
			}
			$stand[ $h ] += ( $eins > $zwei ? 3000000 : ( $eins === $zwei ? 1000000 : 0 ) ) + ( $eins - $zwei ) * 1000 + $eins;
			$stand[ $a ] += ( $zwei > $eins ? 3000000 : ( $eins === $zwei ? 1000000 : 0 ) ) + ( $zwei - $eins ) * 1000 + $zwei;
			$x[ $m ]      = $eins;
			$y[ $m ]      = $zwei;
		}
		$reihe = $stand;
		arsort( $reihe );
		$platz = 0;
		foreach ( $reihe as $i => $w ) {
			++$platz;
			$summe[ $i ][0] += intdiv( $w + 500000, 1000000 );
			$summe[ $i ][1] += $platz >= $ab ? 1 : 0;
			$summe[ $i ][2] += $platz === $ab - 1 ? 1 : 0;
			$summe[ $i ][3] += 1 === $platz ? 1 : 0;
		}
		$wert  = $stand[ $g ];
		$davor = 0;
		foreach ( $stand as $w ) {
			$davor += $w > $wert ? 1 : 0;
		}
		++$plaetze[ $davor + 1 ];
		foreach ( $zaehlen as $m ) {
			$h   = $heim[ $m ];
			$a   = $gast[ $m ];
			$aus = $x[ $m ] > $y[ $m ] ? 0 : ( $x[ $m ] === $y[ $m ] ? 1 : 2 );
			$alt = $x[ $m ] - $y[ $m ];
			for ( $o = 0; $o < 3; $o++ ) {
				$vor = $davor;
				if ( $o !== $aus ) {
					list( $t, $u ) = dct_prognose_dreh( $x[ $m ], $y[ $m ], $o );
					$neu_h         = $stand[ $h ] + ( ( $o < 1 ? 3 : ( $o < 2 ? 1 : 0 ) ) - ( $aus < 1 ? 3 : ( $aus < 2 ? 1 : 0 ) ) ) * 1000000 + ( $t - $u - $alt ) * 1000 + $t - $x[ $m ];
					$neu_a         = $stand[ $a ] + ( ( $o > 1 ? 3 : ( $o > 0 ? 1 : 0 ) ) - ( $aus > 1 ? 3 : ( $aus > 0 ? 1 : 0 ) ) ) * 1000000 + ( $u - $t + $alt ) * 1000 + $u - $y[ $m ];
					if ( $h === $g || $a === $g ) {
						$ich = $h === $g ? $neu_h : $neu_a;
						$vor = ( $h === $g ? $neu_a : $neu_h ) > $ich ? 1 : 0;
						foreach ( $stand as $i => $w ) {
							$vor += $w > $ich && $i !== $h && $i !== $a ? 1 : 0;
						}
					} else {
						$vor += ( $neu_h > $wert ? 1 : 0 ) + ( $neu_a > $wert ? 1 : 0 ) - ( $stand[ $h ] > $wert ? 1 : 0 ) - ( $stand[ $a ] > $wert ? 1 : 0 );
					}
				}
				if ( $vor >= $ab - 2 ) {
					++$anders[ $m ][ $o ][ $vor >= $ab - 1 ? 0 : 1 ];
				}
			}
		}
	}
	$vereine = array();
	foreach ( $ids as $i => $id ) {
		$vereine[ $id ] = array( 'punkte' => $summe[ $i ][0] / $laeufe, 'ab' => $summe[ $i ][1] / $laeufe, 'relegation' => $summe[ $i ][2] / $laeufe, 'erster' => $summe[ $i ][3] / $laeufe );
	}
	return array( 'laeufe' => $laeufe, 'start' => $start, 'plaetze' => $plaetze, 'vereine' => $vereine, 'spiele' => array_map( fn( $o ) => array_map( fn( $k ) => array( $k[0] / $laeufe, $k[1] / $laeufe ), $o ), $anders ) );
}

/* ---------- Abruf ---------- */

/**
 * Tore und Stärken der vorigen Saison. Die ändern sich nicht mehr, ein Abruf im Jahr reicht.
 */
function dct_prognose_basis( $jahr ) {
	$b = get_option( 'dct_prognose_basis' );
	if ( is_array( $b ) && ( $b['jahr'] ?? 0 ) === $jahr ) {
		return $b;
	}
	$spiele = array();
	foreach ( array_filter( dct_liga_lesen( 'getmatchdata/bl1/' . ( $jahr - 1 ), 25 ) ?? array(), 'is_array' ) as $s ) {
		foreach ( $s['matchResults'] ?? array() as $r ) {
			if ( 2 === (int) ( $r['resultTypeID'] ?? 0 ) && ! empty( $s['matchIsFinished'] ) ) {
				$spiele[] = array( (int) $s['team1']['teamId'], (int) $s['team2']['teamId'], (int) $r['pointsTeam1'], (int) $r['pointsTeam2'] );
			}
		}
	}
	if ( count( $spiele ) < 300 ) {
		return null;
	}
	$b = array( 'jahr' => $jahr ) + dct_prognose_basis_aus( $spiele );
	update_option( 'dct_prognose_basis', $b, false );
	return $b;
}

/**
 * Rechnet nach jedem neuen Ergebnis neu. Den Weg seit Saisonbeginn holt sie nach und nach nach, damit kein Aufruf lange dauert.
 */
function dct_prognose_holen() {
	$l = dct_liga( true );
	$d = dct_saison();
	if ( ! $l || empty( $l['rest'] ) || 'bl1' !== ( $d['liga'] ?? 'bl1' ) || count( $l['vereine'] ) !== 18 ) {
		return null;
	}
	$anfang   = microtime( true );
	$gespielt = array_map( fn( $s ) => array( $s['heim'], $s['gast'], ...dct_liga_stand( $s, DCT_ABPFIFF ), $s['tag'] ), $l['spiele'] );
	$rest     = array_map( fn( $s ) => array( $s['heim'], $s['gast'], $s['tag'] ), $l['rest'] );
	$tag      = dct_spieltag_offener( $l );
	$spur     = md5( wp_json_encode( array( $gespielt, $rest, $tag, DCT_LAEUFE, DCT_PROGNOSE ) ) );
	$p        = get_option( 'dct_prognose' );
	$p        = is_array( $p ) && ( $p['jahr'] ?? 0 ) === $l['jahr'] ? $p : array( 'jahr' => $l['jahr'], 'spur' => '', 'verlauf' => array() );
	$fertig   = array_filter( range( 0, max( array( 0, ...array_column( $gespielt, 4 ) ) ) ), fn( $t ) => ! array_filter( $rest, fn( $r ) => $r[2] === $t ) || array_filter( $gespielt, fn( $s ) => $s[4] > $t ) );
	$fehlt    = array_diff( $fertig, array_keys( $p['verlauf'] ) );
	if ( $p['spur'] === $spur && ! $fehlt ) {
		return $p;
	}
	$basis = dct_prognose_basis( $l['jahr'] );
	if ( ! $basis ) {
		return null;
	}
	$ids = array_map( 'intval', array_keys( $l['vereine'] ) );
	sort( $ids );
	$tore = fn( $da, $offen ) => array_map( fn( $t ) => array( round( $t[0], 5 ), round( $t[1], 5 ) ), dct_prognose_tore( $ids, $da, $offen, $basis ) );
	if ( $p['spur'] !== $spur ) {
		$t       = $tore( $gespielt, $rest );
		$zaehlen = array_keys( array_filter( $rest, fn( $r ) => $r[2] === $tag || DCT_VEREIN === $r[0] || DCT_VEREIN === $r[1] ) );
		$e       = dct_prognose_laeufe( $ids, $gespielt, $rest, $t, DCT_VEREIN, $zaehlen );
		// Gladbachs Werte zählen überall gleich: Bei völligem Gleichstand steht Gladbach vorn.
		$e['vereine'][ DCT_VEREIN ]['ab']         = ( $e['plaetze'][17] + $e['plaetze'][18] ) / $e['laeufe'];
		$e['vereine'][ DCT_VEREIN ]['relegation'] = $e['plaetze'][16] / $e['laeufe'];

		$p = array(
			'jahr'    => $l['jahr'],
			'spur'    => $spur,
			'stand'   => time(),
			'tag'     => $tag,
			'gespielt' => count( $gespielt ),
			'fertig'  => $fertig ? max( $fertig ) : 0,
			'mitten'  => max( array( 0, ...array_column( $gespielt, 4 ) ) ),
			'ids'     => $ids,
			'start'   => $e['start'],
			'vereine' => $e['vereine'],
			'plaetze' => $e['plaetze'],
			'rest'    => array_map( fn( $r, $t ) => array( $r[0], $r[1], $r[2], $t[0], $t[1] ), $rest, $t ),
			'spiele'  => $e['spiele'],
			'verlauf' => $p['verlauf'],
		);
		// Steht der Spieltag still, ist der letzte Punkt im Verlauf genau dieser Stand.
		if ( $fertig && ! array_filter( $gespielt, fn( $s ) => $s[4] > max( $fertig ) ) ) {
			$p['verlauf'][ max( $fertig ) ] = array( $e['vereine'][ DCT_VEREIN ]['ab'], $e['vereine'][ DCT_VEREIN ]['relegation'] );
		}
		// Schon jetzt speichern: Der Weg seit Saisonbeginn kann dauern.
		update_option( 'dct_prognose', $p, false );
	}
	foreach ( array_reverse( array_diff( $fertig, array_keys( $p['verlauf'] ) ) ) as $t ) {
		if ( microtime( true ) - $anfang > 8 ) {
			break;
		}
		$da    = array_values( array_filter( $gespielt, fn( $s ) => $s[4] <= $t ) );
		// Verlegte Spiele früherer Spieltage waren damals auch noch offen.
		$offen = array_merge( array_values( array_filter( $gespielt, fn( $s ) => $s[4] > $t ) ), $rest );
		$v     = dct_prognose_laeufe( $ids, $da, $offen, $tore( $da, $offen ), DCT_VEREIN )['vereine'][ DCT_VEREIN ];

		$p['verlauf'][ $t ] = array( $v['ab'], $v['relegation'] );
	}
	ksort( $p['verlauf'] );
	update_option( 'dct_prognose', $p, false );
	return $p;
}
add_action( 'dct_saison_abruf', 'dct_prognose_holen', 30 );

/**
 * Die fertige Rechnung oder null. Kurz nach einem Abpfiff kann sie noch ein paar Sekunden hinter den Ergebnissen liegen.
 */
function dct_prognose() {
	$p = get_option( 'dct_prognose' );
	$l = dct_liga( true );
	return is_array( $p ) && $l && ! empty( $l['rest'] ) && ( $p['jahr'] ?? 0 ) === $l['jahr'] && $p['gespielt'] <= count( $l['spiele'] ) && isset( $p['vereine'][ DCT_VEREIN ] ) ? $p : null;
}

/* ---------- Ausgabe ---------- */

/**
 * Direkter Abstieg, Relegation und Rettung als ganze Zahlen, die zusammen 100 ergeben. Der Abstieg ist gerundet wie überall
 * im Text, was beim Runden übrig bleibt, trägt die Rettung.
 */
function dct_prognose_teile( $ab, $relegation ) {
	$runter = (int) round( $ab * 100 );
	$dazu   = min( 100 - $runter, (int) round( $relegation * 100 ) );
	return array( $runter, $dazu, 100 - $runter - $dazu );
}

function dct_prognose_jetzt( $p ) {
	return dct_prognose_teile( $p['vereine'][ DCT_VEREIN ]['ab'], $p['vereine'][ DCT_VEREIN ]['relegation'] );
}

/**
 * „66“, unter einem halben „0“, dazwischen nie eine glatte Null oder Hundert, solange beides noch möglich ist.
 */
function dct_hundert( $anteil ) {
	$w = (int) round( $anteil * 100 );
	return $anteil > 0 && 0 === $w ? 'unter 1' : ( $anteil < 1 && 100 === $w ? 'über 99' : (string) $w );
}

/**
 * „13 weniger“ oder „2 mehr“ gegenüber dem Stand ohne dieses Ergebnis, gerechnet mit den Zahlen, die auf der Seite stehen.
 */
function dct_prognose_abstand( $wert, $jetzt ) {
	$d = (int) round( $wert * 100 ) - (int) round( $jetzt * 100 );
	return $d ? abs( $d ) . ( $d < 0 ? ' weniger' : ' mehr' ) : 'gleich';
}

/**
 * Die Antwort in einem Satz.
 */
function dct_prognose_satz( $p ) {
	$ab = $p['vereine'][ DCT_VEREIN ]['ab'];
	if ( $ab <= 0 ) {
		return 'Direkt nicht mehr.';
	}
	return $ab >= 1 ? 'Ja, in jedem Durchlauf.' : 'In ' . dct_hundert( $ab ) . ' von 100 Fällen direkt.';
}

/**
 * Von wann die Rechnung ist: „nach 14 Spieltagen“, zwischen den Spielen eines Spieltags „am 15. Spieltag“.
 */
function dct_prognose_wann( $p ) {
	if ( ( $p['mitten'] ?? 0 ) > $p['fertig'] ) {
		return 'am ' . (int) $p['mitten'] . '. Spieltag';
	}
	return $p['fertig'] ? 'nach ' . dct_menge( (int) $p['fertig'], 'Spieltag', 'Spieltagen' ) : 'vor dem ersten Spieltag';
}

/**
 * Der eine Satz, der auch ohne die Seite stimmt, mit Datum: So lässt er sich zitieren.
 */
function dct_prognose_stand( $p ) {
	$wir  = $p['vereine'][ DCT_VEREIN ];
	$satz = 'Stand ' . wp_date( 'j. F Y', dct_saison()['stand'] ?? time() ) . ', ' . dct_prognose_wann( $p ) . ': ';
	return $satz . 'Borussia Mönchengladbach steigt ' . ( $wir['ab'] <= 0 ? 'in keinem von 100 Fällen' : 'in ' . dct_hundert( $wir['ab'] ) . ' von 100 Fällen' ) . ' direkt ab und kommt im Schnitt auf ' . dct_menge( (int) round( $wir['punkte'] ), 'Punkt', 'Punkte' ) . '.';
}

/**
 * Hundert Kästchen: oben gerettet, dann Relegation, unten abgestiegen.
 */
function dct_hundert_feld( $teile ) {
	return '<div class="hundert" role="img" aria-label="' . esc_attr( "Von 100 Fällen: {$teile[2]}-mal gerettet, {$teile[1]}-mal Relegation, {$teile[0]}-mal direkt abgestiegen" ) . '">' . str_repeat( '<i></i>', $teile[2] ) . str_repeat( '<i class="ist-relegation"></i>', $teile[1] ) . str_repeat( '<i class="ist-ab"></i>', $teile[0] ) . '</div>';
}

/**
 * Alles, was der Browser zum Weiterrechnen braucht.
 */
function dct_prognose_daten( $p ) {
	$stelle = array_flip( $p['ids'] );
	return array(
		'laeufe' => DCT_LAEUFE,
		'streu'  => DCT_PROGNOSE['streuung'],
		'wir'    => $stelle[ DCT_VEREIN ],
		'tag'    => $p['tag'],
		'start'  => $p['start'],
		'rest'   => array_map( fn( $r ) => array( $stelle[ $r[0] ], $stelle[ $r[1] ], $r[3], $r[4] ), $p['rest'] ),
		'jetzt'  => array( $p['vereine'][ DCT_VEREIN ]['ab'], $p['vereine'][ DCT_VEREIN ]['relegation'] ),
	);
}

/**
 * Das Feld mit den drei Zahlen daneben.
 */
function dct_prognose_bild( $teile ) {
	$html = '';
	foreach ( array( 2 => 'gerettet', 1 => 'Relegation', 0 => 'direkt runter' ) as $k => $wort ) {
		$html .= $teile[ $k ] ? '<li class="ist-' . array( 'ab', 'relegation', 'drin' )[ $k ] . '"><b>' . (int) $teile[ $k ] . '</b>' . esc_html( $wort ) . '</li>' : '';
	}
	return '<div class="prognose__feld">' . dct_hundert_feld( $teile ) . '<ul aria-hidden="true">' . $html . '</ul></div>';
}

/**
 * Der Weg durch die Saison: für den Start und jeden Spieltag eine Säule aus 100 Fällen, rechts daneben der Stand von heute.
 *
 * @param array $verlauf Spieltag => array( direkter Abstieg, Relegation ), Werte zwischen 0 und 1.
 * @param array $opta    Spieltag => Abstieg in Prozent, was das Modell von Opta sagte.
 */
function dct_weg100( $verlauf, $opta = array() ) {
	$letzt = array_key_last( $verlauf );
	$satz  = array();
	$html  = '';
	for ( $i = 0; $i <= 34; $i++ ) {
		$v = $verlauf[ $i ] ?? null;
		$t = $v ? dct_prognose_teile( ...$v ) : null;
		$html .= '<div' . ( $t ? ' style="--a:' . (int) $t[0] . ';--r:' . (int) $t[1] . '"' : '' ) . ( 0 === $i % 5 ? ' data-tag="' . $i . '"' : '' ) . '>' . ( $t ? '<i></i><i></i>' : '' ) . ( isset( $opta[ $i ] ) ? '<u style="--o:' . esc_attr( $opta[ $i ] ) . '"></u>' : '' ) . '</div>';
		if ( $v ) {
			$satz[] = ( $i ? "nach dem $i. Spieltag " : 'vor der Saison ' ) . dct_hundert( $v[0] ) . ( isset( $opta[ $i ] ) ? ' (Opta ' . round( $opta[ $i ] ) . ')' : '' );
		}
	}
	$t      = dct_prognose_teile( ...$verlauf[ $letzt ] );
	$reihen = '';
	$worte  = '';
	foreach ( array( 'gerettet' => 100 - $t[0] - $t[1], 'Relegation' => $t[1], 'Abstieg' => $t[0] ) as $wort => $w ) {
		$reihen .= ' minmax(1.6rem, ' . max( 1, (int) $w ) . 'fr)';
		$worte  .= '<span><b>' . (int) $w . '</b> ' . $wort . '</span>';
	}
	return '<p class="screen-reader-text">' . esc_html( 'Direkter Abstieg in 100 Fällen: ' . implode( ', ', $satz ) . '.' ) . '</p>'
		. '<div class="weg100__bild' . ( $letzt > 24 ? ' ist-spaet' : '' ) . '" aria-hidden="true" style="--t:' . ( (int) $letzt + 1 ) . '"><p style="grid-template-rows:' . esc_attr( trim( $reihen ) ) . '">' . $worte . '</p>' . $html . '</div>';
}

/**
 * Einladung für Startseite und Saisonseite. Ohne Abstiegsgefahr steht dort höchstens der Rettungsrechner.
 */
function dct_prognose_hinweis( $stufe = 'h2', $art = '' ) {
	$seite = dct_prognose_seite();
	$p     = dct_prognose();
	$teile = $p ? dct_prognose_jetzt( $p ) : array( 0, 0, 100 );
	if ( ! $seite || $teile[2] > 90 ) {
		return dct_rechner_hinweis( $stufe, $art );
	}
	$link   = get_permalink( $seite );
	$rechne = dct_rechner_link();
	$spiele = dct_prognose_wann( $p );
	return '<section class="hinweis' . ( $art ? " hinweis--$art" : '' ) . '"><div class="hinweis__innen"><div><' . $stufe . ' class="ueberschrift"><a href="' . esc_url( $link ) . '">Steigt Gladbach ab?</a></' . $stufe . '>'
		. '<p>' . esc_html( 'In ' . dct_hundert( $p['vereine'][ DCT_VEREIN ]['ab'] ) . ' von 100 Fällen geht es direkt runter, in ' . $teile[1] . ' in die Relegation. Das ist der Stand ' . $spiele . ', wenn man den Rest der Saison ' . number_format( DCT_LAEUFE, 0, ',', '.' ) . "-mal" . ' durchspielt.' ) . '</p>'
		. '<p class="hinweis__wege"><a class="knopf" href="' . esc_url( $link ) . '">Für wen du halten musst</a>' . ( $rechne ? '<a class="pfeil" href="' . esc_url( $rechne ) . '">Restprogramm tippen</a>' : '' ) . '</p></div><figure>' . ( count( $p['verlauf'] ) > 1 ? dct_weg100( $p['verlauf'] ) . '<figcaption>In 100 Fällen, vor der Saison und nach jedem Spieltag</figcaption>' : dct_prognose_bild( $teile ) ) . '</figure></div></section>';
}

/**
 * Wie es um Gladbach steht: auf der Startseite zwei große Kacheln, „Steigt Gladbach ab?“ und die Tabelle für jede Minute.
 * Ohne Abstiegsgefahr steht statt der ersten der Hinweis auf den Rettungsrechner, wenn er noch etwas zu rechnen hat.
 */
function dct_lage() {
	$seite = dct_prognose_seite();
	$p     = $seite ? dct_prognose() : null;
	$teile = $p ? dct_prognose_jetzt( $p ) : array( 0, 0, 100 );
	$ab    = '';
	if ( $teile[2] <= 90 ) {
		$link   = esc_url( get_permalink( $seite ) );
		$rechne = dct_rechner_link();
		$zahlen = '';
		foreach ( array( 2 => 'gerettet', 1 => 'Relegation', 0 => 'direkt runter' ) as $k => $wort ) {
			$zahlen .= '<li class="ist-' . array( 'ab', 'relegation', 'drin' )[ $k ] . '"><b>' . (int) $teile[ $k ] . '</b> ' . $wort . '</li>';
		}
		$ab = '<section class="lage__teil" aria-labelledby="lage-ab"><h2 class="ueberschrift" id="lage-ab"><a href="' . $link . '">Steigt Gladbach ab?</a></h2>'
			. '<p>' . esc_html( dct_prognose_satz( $p ) . ' So ist der Stand ' . dct_prognose_wann( $p ) . ', wenn man den Rest der Saison ' . number_format( DCT_LAEUFE, 0, ',', '.' ) . "-mal" . ' durchspielt.' ) . '</p>'
			. '<div class="lage__bild">' . dct_hundert_feld( $teile ) . '<ul class="lage__zahlen" aria-hidden="true">' . $zahlen . '</ul></div>'
			. '<p class="lage__wege"><a class="knopf" href="' . $link . '">Für wen du halten musst</a>' . ( $rechne ? '<a class="pfeil" href="' . esc_url( $rechne ) . '">Restprogramm tippen</a>' : '' ) . '</p></section>';
	}
	$minute = dct_abpfiff_hinweis();
	if ( ! $ab || ! $minute ) {
		return ( $ab ? '' : dct_rechner_hinweis( 'h2', 'hell' ) ) . ( $ab || $minute ? '<div class="lage lage--eins">' . $ab . $minute . '</div>' : '' );
	}
	return '<div class="lage">' . $ab . $minute . '</div>';
}

function dct_prognose_seite() {
	$seite = get_page_by_path( 'prognose' );
	return $seite && 'publish' === get_post_status( $seite ) && dct_prognose() ? $seite : null;
}

/**
 * Die Spiele des nächsten Spieltags mit drei Werten je Ausgang. Gladbach steht vorn, dann nach Wirkung.
 * „egal“ sind Spiele, die den gerundeten Wert nicht bewegen.
 */
function dct_prognose_spieltag( $p, $l ) {
	$aus   = array( 'wichtig' => array(), 'egal' => array() );
	$offen = array_map( fn( $s ) => $s['heim'] . '-' . $s['gast'], $l['rest'] );
	foreach ( $p['spiele'] as $i => $o ) {
		list( $h, $g, $tag ) = $p['rest'][ $i ];
		if ( $tag !== $p['tag'] || ! in_array( "$h-$g", $offen, true ) ) {
			continue;
		}
		$werte = array_column( $o, 0 );
		$wir   = DCT_VEREIN === $h || DCT_VEREIN === $g;
		$spiel = array( 'nr' => $i, 'heim' => $l['vereine'][ $h ] ?? '', 'gast' => $l['vereine'][ $g ] ?? '', 'wir' => $wir, 'werte' => $werte, 'gut' => array_search( min( $werte ), $werte, true ), 'spanne' => max( $werte ) - min( $werte ) );
		$aus[ $wir || $spiel['spanne'] >= .01 ? 'wichtig' : 'egal' ][] = $spiel;
	}
	usort( $aus['wichtig'], fn( $a, $b ) => array( $b['wir'], $b['spanne'] ) <=> array( $a['wir'], $a['spanne'] ) );
	return $aus;
}

/**
 * Gladbachs restliche Spiele: der Wert nach Sieg, Unentschieden und Niederlage.
 */
function dct_prognose_rest( $p, $l ) {
	$zeit = array();
	foreach ( $l['rest'] as $s ) {
		$zeit[ $s['heim'] . '-' . $s['gast'] ] = $s['zeit'];
	}
	$aus = array();
	foreach ( $p['spiele'] as $i => $o ) {
		list( $h, $g, $tag ) = $p['rest'][ $i ];
		if ( ( DCT_VEREIN !== $h && DCT_VEREIN !== $g ) || ! isset( $zeit[ "$h-$g" ] ) ) {
			continue;
		}
		$heim  = DCT_VEREIN === $h;
		$werte = array_column( $heim ? $o : array_reverse( $o ), 0 );
		$aus[] = array( 'tag' => $tag, 'heim' => $heim, 'gegner' => $l['vereine'][ $heim ? $g : $h ] ?? '', 'zeit' => $zeit[ "$h-$g" ], 'fest' => ! in_array( $tag, $l['offen'] ?? array(), true ), 'sieg' => $werte[0], 'remis' => $werte[1], 'nieder' => $werte[2] );
	}
	usort( $aus, fn( $a, $b ) => array( $a['zeit'], $a['tag'] ) <=> array( $b['zeit'], $b['tag'] ) );
	return $aus;
}

/**
 * Das Restprogramm im Vergleich: die nächsten Spiele der Vereine, die am tiefsten drinstecken, und wie schwer sie sind.
 *
 * Gemessen wird für alle gleich: So viele Punkte holte ein durchschnittlicher Bundesligist gegen diesen Gegner, zu Hause
 * oder auswärts. Als schwer gilt das Drittel mit den wenigsten Punkten, als leichter das mit den meisten.
 */
function dct_prognose_programm( $p, $l, $wie_viele = 5 ) {
	$basis = get_option( 'dct_prognose_basis' );
	if ( ! is_array( $basis ) || ( $basis['jahr'] ?? 0 ) !== $l['jahr'] ) {
		return null;
	}
	$not = array_map( fn( $v ) => $v['ab'] + $v['relegation'], $p['vereine'] );
	arsort( $not );
	$wer = array_slice( array_keys( $not ), 0, 5 );
	if ( ! in_array( DCT_VEREIN, $wer, true ) || $not[ DCT_VEREIN ] < .1 ) {
		return null;
	}
	$kraft = dct_prognose_kraft( $p['ids'], array_map( fn( $s ) => array( $s['heim'], $s['gast'], ...dct_liga_stand( $s, DCT_ABPFIFF ) ), $l['spiele'] ), $basis );
	$wert  = array( array(), array() );
	foreach ( $kraft as $id => list( $angriff, $abwehr ) ) {
		// Der Gegner ist zu Gast (1) oder empfängt (0).
		$daheim           = dct_spiel_chancen( $basis['schnitt'][0] * $abwehr, $basis['schnitt'][1] * $angriff );
		$fremd            = dct_spiel_chancen( $basis['schnitt'][0] * $angriff, $basis['schnitt'][1] * $abwehr );
		$wert[1][ $id ] = 3 * $daheim[0] + $daheim[1];
		$wert[0][ $id ] = 3 * $fremd[2] + $fremd[1];
	}
	$alle = array( ...array_values( $wert[0] ), ...array_values( $wert[1] ) );
	sort( $alle );
	$grenze = array( $alle[ intdiv( count( $alle ), 3 ) ], $alle[ intdiv( 2 * count( $alle ), 3 ) ] );
	$offen  = $l['rest'];
	usort( $offen, fn( $a, $b ) => array( $a['zeit'], $a['tag'] ) <=> array( $b['zeit'], $b['tag'] ) );
	$aus = array();
	foreach ( $wer as $id ) {
		$spiele = array();
		foreach ( $offen as $s ) {
			if ( $id !== $s['heim'] && $id !== $s['gast'] ) {
				continue;
			}
			$heim     = $id === $s['heim'];
			$gegner   = $heim ? $s['gast'] : $s['heim'];
			$w        = $wert[ (int) $heim ][ $gegner ];
			$spiele[] = array( 'gegner' => $l['vereine'][ $gegner ] ?? '', 'heim' => $heim, 'tag' => $s['tag'], 'wert' => $w, 'art' => $w < $grenze[0] ? 'schwer' : ( $w < $grenze[1] ? 'mittel' : 'leichter' ) );
		}
		$naechste = array_slice( $spiele, 0, $wie_viele );
		$aus[]    = array( 'id' => $id, 'name' => $l['vereine'][ $id ] ?? '', 'spiele' => $naechste, 'punkte' => array_sum( array_column( $naechste, 'wert' ) ), 'offen' => count( $spiele ) );
	}
	// Haben nicht alle gleich viele Spiele vor sich, lassen sich die Punkte nicht vergleichen.
	if ( count( array_unique( array_map( fn( $z ) => count( $z['spiele'] ), $aus ) ) ) > 1 || count( $aus[0]['spiele'] ) < 2 ) {
		return null;
	}
	usort( $aus, fn( $a, $b ) => $a['punkte'] <=> $b['punkte'] );
	return $aus;
}

/**
 * Überschrift und Satz dazu. Verglichen wird mit den gerundeten Punkten, die auch dastehen.
 */
function dct_prognose_programm_text( $liste ) {
	$punkte = fn( $z ) => number_format( $z['punkte'], 1, ',', '' );
	$wir    = array_values( array_filter( $liste, fn( $z ) => DCT_VEREIN === $z['id'] ) )[0];
	$erster = $liste[0];
	$letzer = end( $liste );
	$wie    = dct_zahlwort( count( $wir['spiele'] ) );
	$andere = array_values( array_filter( $liste, fn( $z ) => DCT_VEREIN !== $z['id'] ) );
	if ( $punkte( $erster ) === $punkte( $letzer ) ) {
		$titel = 'Alle haben es jetzt gleich schwer';
	} elseif ( DCT_VEREIN === $erster['id'] ) {
		$titel = 'Gladbach hat jetzt das schwerste Programm';
	} elseif ( DCT_VEREIN === $letzer['id'] ) {
		$titel = 'Gladbach hat jetzt das leichteste Programm';
	} else {
		$titel = ( 'HSV' === $erster['name'] ? 'Der HSV' : $erster['name'] ) . ' hat jetzt das schwerste Programm';
	}
	$bei  = fn( $z ) => ( 'HSV' === $z['name'] ? 'beim HSV' : 'bei ' . $z['name'] );
	$satz = 'Ein durchschnittlicher Bundesligist würde aus Gladbachs nächsten ' . $wie . ' Spielen ' . $punkte( $wir ) . ' Punkte holen. ';
	if ( count( $andere ) > 1 ) {
		$hoch  = end( $andere );
		$satz .= ucfirst( $bei( $andere[0] ) ) . ' wären es ' . $punkte( $andere[0] ) . ( $punkte( $andere[0] ) === $punkte( $hoch ) ? '.' : ', ' . $bei( $hoch ) . ' ' . $punkte( $hoch ) . '.' );
	}
	return array( $titel, trim( $satz ) );
}

/**
 * Vereine, die nach demselben Spieltag über 50 standen, und was aus ihnen wurde.
 */
function dct_prognose_probe( $tag ) {
	static $d = null;
	$d = $d ?? wp_json_file_decode( get_template_directory() . '/daten/prognose-probe.json', array( 'associative' => true ) );
	return $d ? array( 'von' => $d['von'], 'bis' => $d['bis'], 'mitte' => $d['mitte'], 'liste' => $d['tage'][ $tag ] ?? array() ) : null;
}

/**
 * Was das Modell von Opta nach denselben Spieltagen sagte.
 *
 * Die Werte liegen in daten/prognose-vergleich.json. Neue kommen in das Feld „fd_opta“ der Prognoseseite,
 * eine Zeile je Spieltag: 15 | 70,12 | 14,05 | https://…
 *
 * @param array $p Prognose.
 * @return array|null „werte“ (Spieltag => direkter Abstieg), „tag“, „ab“, „relegation“, „link“ und „abstand“ (größter Unterschied).
 */
function dct_prognose_vergleich( $p ) {
	$d     = wp_json_file_decode( get_template_directory() . '/daten/prognose-vergleich.json', array( 'associative' => true ) );
	$werte = $d && $d['jahr'] === $p['jahr'] ? $d['werte'] : array();
	$link  = $werte ? $d['link'] : '';
	$tag   = $werte ? max( array_keys( $werte ) ) : -1;
	$seite = get_page_by_path( 'prognose' );
	foreach ( preg_split( '/\R/', $seite ? (string) get_post_meta( $seite->ID, 'fd_opta', true ) : '' ) as $zeile ) {
		if ( preg_match( '/^\s*(\d+)\s*\|\s*(\d+(?:[.,]\d+)?)\s*\|\s*(\d+(?:[.,]\d+)?)\s*(?:\|\s*(https:\S+))?\s*$/', $zeile, $t ) ) {
			$werte[ (int) $t[1] ] = array( (float) strtr( $t[2], ',', '.' ), (float) strtr( $t[3], ',', '.' ) );
			$link                 = (int) $t[1] >= $tag && ! empty( $t[4] ) ? $t[4] : $link;
			$tag                  = max( $tag, (int) $t[1] );
		}
	}
	$werte = array_intersect_key( $werte, $p['verlauf'] );
	if ( ! $werte ) {
		return null;
	}
	$tag     = max( array_keys( $werte ) );
	$abstand = array_map( fn( $t ) => abs( round( $werte[ $t ][0] ) - round( $p['verlauf'][ $t ][0] * 100 ) ), array_keys( $werte ) );
	return array(
		'werte'      => array_map( fn( $w ) => $w[0], $werte ),
		'tag'        => $tag,
		'ab'         => $werte[ $tag ][0] / 100,
		'relegation' => $werte[ $tag ][1] / 100,
		'link'       => $link,
		'abstand'    => (int) max( $abstand ),
	);
}
