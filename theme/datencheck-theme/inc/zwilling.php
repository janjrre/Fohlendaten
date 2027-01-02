<?php
/**
 * Seite „Das hatten wir schon mal“: zwei Spielzeiten Spiel für Spiel nebeneinander, und welche einer anderen am ähnlichsten waren.
 * Verglichen werden die Punkte nach jedem Spiel, ein Sieg zählt überall drei. Die Spiele kommen aus dct_wostand(), die neue Saison also von selbst.
 */
defined( 'ABSPATH' ) || exit;

/** So viele Spiele braucht die laufende Saison, bevor die Seite mit ihr beginnt. */
const DCT_ZWILLING_AB = 5;

/** Alle Spielzeiten, Startjahr => Zeile aus dct_wostand() und dazu r, die Punkte nach jedem Spiel. */
function dct_zwilling_alle() {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( dct_wostand() as $z ) {
			$summe  = 0;
			$z['r'] = array();
			foreach ( $z['s'] as $s ) {
				$summe   += array( 0, 1, 3 )[ ( $s['tore'] <=> $s['gegen'] ) + 1 ];
				$z['r'][] = $summe;
			}
			$alle[ $z['j'] ] = $z;
		}
	}
	return $alle;
}

/** Um wie viele Punkte zwei Spielzeiten nach jedem Spiel im Schnitt auseinanderlagen. Gezählt wird, soweit beide gespielt haben. */
function dct_zwilling_abstand( $a, $b ) {
	$n = min( count( $a['r'] ), count( $b['r'] ) );
	return $n ? array_sum( array_map( fn( $i ) => abs( $a['r'][ $i ] - $b['r'][ $i ] ), range( 0, $n - 1 ) ) ) / $n : 99;
}

/** Die ähnlichsten Spielzeiten derselben Liga: Startjahr => Abstand, die nächste zuerst, bei Gleichstand die jüngere. Die laufende zählt nicht. */
function dct_zwilling_nah( $jahr, $viele = 5 ) {
	$alle = dct_zwilling_alle();
	$nah  = array();
	foreach ( array_reverse( $alle, true ) as $j => $z ) {
		if ( $j !== $jahr && $z['platz'] && $z['l'] === $alle[ $jahr ]['l'] ) {
			$nah[ $j ] = round( dct_zwilling_abstand( $alle[ $jahr ], $z ), 6 );
		}
	}
	asort( $nah );
	return array_slice( $nah, 0, $viele, true );
}

/** Womit die Seite beginnt: die laufende Saison, wenn sie weit genug ist, sonst die letzte, und dazu die ähnlichste. array( a, b, Spiele ) */
function dct_zwilling_start() {
	$alle = dct_zwilling_alle();
	$a    = array_key_last( $alle );
	if ( ! $alle[ $a ]['platz'] && count( $alle[ $a ]['r'] ) < DCT_ZWILLING_AB ) {
		$a = array_keys( $alle )[ count( $alle ) - 2 ];
	}
	$b = array_key_first( dct_zwilling_nah( $a, 1 ) );
	return array( $a, $b, min( count( $alle[ $a ]['r'] ), count( $alle[ $b ]['r'] ) ) );
}

/** Der Stand einer Spielzeit nach $n Spielen: Punkte, Siege, Remis, Niederlagen, Tore, Gegentore, Punkte zu Hause und auswärts. */
function dct_zwilling_zahlen( $z, $n ) {
	$aus = array_fill_keys( array( 'punkte', 's', 'u', 'n', 'tore', 'gegen', 'heim', 'weg' ), 0 );
	foreach ( array_slice( $z['s'], 0, $n ) as $s ) {
		$art            = ( $s['tore'] <=> $s['gegen'] ) + 1;
		$punkte         = array( 0, 1, 3 )[ $art ];
		$aus['punkte'] += $punkte;
		$aus['tore']   += $s['tore'];
		$aus['gegen']  += $s['gegen'];
		++$aus[ array( 'n', 'u', 's' )[ $art ] ];
		$aus[ $s['heim'] ? 'heim' : 'weg' ] += $punkte;
	}
	return $aus;
}

/** Der Maßstab der Balken: in jeder der drei Gruppen ist die größte Zahl ein voller Balken. */
function dct_zwilling_voll( $a, $b ) {
	$gruppen = array(
		'punkte' => array( 'punkte' ),
		's'      => array( 's', 'u', 'n' ),
		'tore'   => array( 'tore', 'gegen' ),
	);
	return array_map( fn( $g ) => max( 1, ...array_map( fn( $k ) => max( $a[ $k ], $b[ $k ] ), $g ) ), $gruppen );
}

/** Die Zeilen des Vergleichs: Schlüssel => Name, mit welcher Zeile der Maßstab geteilt wird. */
function dct_zwilling_zeilen() {
	return array(
		'punkte' => array( 'Punkte', 'punkte' ),
		'heim'   => array( 'zu Hause', 'punkte' ),
		'weg'    => array( 'auswärts', 'punkte' ),
		's'      => array( 'Siege', 's' ),
		'u'      => array( 'Remis', 's' ),
		'n'      => array( 'Niederlagen', 's' ),
		'tore'   => array( 'Tore', 'tore' ),
		'gegen'  => array( 'Gegentore', 'tore' ),
	);
}

/** „Nach 14 Spielen lag 2008/09 um fünf Punkte vorn“ – js/zwilling.js schreibt denselben Satz. */
function dct_zwilling_titel( $a, $b, $n ) {
	$weit = $a['r'][ $n - 1 ] - $b['r'][ $n - 1 ];
	$nach = dct_wostand_nach( $n ) . ' ';
	return $weit ? $nach . 'lag ' . ( $weit > 0 ? $a : $b )['t'] . ' um ' . ( 1 === abs( $weit ) ? 'einen Punkt' : dct_zahlwort( abs( $weit ) ) . ' Punkte' ) . ' vorn' : $nach . 'stand es gleich';
}

/** „2,5“ */
function dct_zwilling_schnitt( $x ) {
	return number_format( $x, 1, ',', '' );
}

/** Wie es ausging: „Platz 15 mit 31 Punkten“, „Platz 13 mit 44 Punkten aus 38 Spielen“ (nur 1991/92), „läuft noch“ */
function dct_zwilling_ende( $z ) {
	return $z['ende'] ? $z['ende'] . ( str_contains( $z['ende'], ' und ' ) ? ', ' : ' mit ' ) . end( $z['r'] ) . "\u{a0}Punkte" . ( str_contains( $z['ende'], ' und ' ) ? '' : 'n' ) . ( count( $z['r'] ) > 34 ? ' aus ' . count( $z['r'] ) . ' Spielen' : '' ) : 'läuft noch';
}

/** Der Satz unter der Liste: wie oft danach die Meisterschaft oder der Abstieg kam. */
function dct_zwilling_fazit( $a, $nah ) {
	$alle = dct_zwilling_alle();
	$wie  = array_map( fn( $j ) => $alle[ $j ], array_keys( $nah ) );
	$satz = '';
	if ( 1 === $a['l'] ) {
		foreach ( array(
			'Meister wurde Gladbach' => fn( $z ) => 1 === $z['platz'],
			'Abgestiegen ist Gladbach' => fn( $z ) => $z['ab'],
		) as $was => $gilt ) {
			$da    = array_column( array_filter( $wie, $gilt ), 't' );
			$satz .= $da ? $was . ' in ' . ( count( $da ) === count( $wie ) ? 'allen ' . dct_zahlwort( count( $wie ) ) : ( 1 === count( $da ) ? 'einer' : dct_zahlwort( count( $da ) ) ) . ' davon: ' . dct_aufzaehlung( $da ) ) . '. ' : '';
		}
		$satz = $satz ? $satz : 'Meister wurde Gladbach in keiner davon, abgestiegen ist es auch nie. ';
	}
	$n = count( $a['r'] );
	if ( ! $a['platz'] && $wie ) {
		$mehr  = count( array_filter( $wie, fn( $z ) => $z['r'][ $n - 1 ] > $a['r'][ $n - 1 ] ) );
		$satz .= 0 === $mehr || count( $wie ) !== $mehr ? '' : 'Mehr Punkte als jetzt hatte Gladbach nach ' . $n . ' Spielen aber in jeder von ihnen.';
	}
	return trim( $satz );
}

/** Höhe des Bildes in Punkten, auf die nächsten 20 gerundet. */
function dct_zwilling_hoch( $a, $b ) {
	return max( 40, (int) ceil( max( end( $a['r'] ), end( $b['r'] ) ) / 20 ) * 20 );
}

/** Eine Treppe: nach jedem Spiel eine Stufe, das Spiel selbst ist ein Feld breit. */
function dct_zwilling_treppe( $r, $hoch ) {
	$weg = 'M0 ' . $hoch;
	foreach ( $r as $i => $p ) {
		$weg .= 'V' . ( $hoch - $p ) . 'H' . ( $i + 1 );
	}
	return $weg;
}

/** Beide Treppen in einem Bild. Die zweite liegt unten. */
function dct_zwilling_svg( $a, $b, $klasse = '' ) {
	$n    = max( count( $a['r'] ), count( $b['r'] ) );
	$hoch = dct_zwilling_hoch( $a, $b );
	return '<svg' . ( $klasse ? ' class="' . $klasse . '"' : '' ) . ' viewBox="0 0 ' . $n . ' ' . $hoch . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-b" d="' . dct_zwilling_treppe( $b['r'], $hoch ) . '"/><path class="ist-a" d="' . dct_zwilling_treppe( $a['r'], $hoch ) . '"/></svg>';
}

/** Wo die Zahlen am Ende der beiden Treppen stehen, in Prozent der Höhe. Liegen sie fast aufeinander, rücken sie auseinander. */
function dct_zwilling_lage( $a, $b ) {
	$hoch = dct_zwilling_hoch( $a, $b );
	$y    = array( end( $a['r'] ) / $hoch * 100, end( $b['r'] ) / $hoch * 100 );
	$eng  = 11 - abs( $y[0] - $y[1] );
	if ( $eng > 0 && abs( count( $a['r'] ) - count( $b['r'] ) ) < 6 ) {
		$hin   = $y[0] >= $y[1] ? 1 : -1;
		$y[0] += $hin * $eng / 2;
		$y[1] -= $hin * $eng / 2;
	}
	return array_map( fn( $v ) => round( $v, 1 ), $y );
}

/** Ein Streifen mit einem Feld je Spiel: Sieg, Remis, Niederlage. */
function dct_zwilling_streifen( $z, $n ) {
	$html = '';
	foreach ( $z['s'] as $s ) {
		$html .= '<i class="ist-' . array( 'n', 'u', 's' )[ ( $s['tore'] <=> $s['gegen'] ) + 1 ] . '"></i>';
	}
	return '<p class="zwilling__streifen" aria-hidden="true" style="--n:' . (int) $n . '">' . $html . '</p>';
}

/** Trainer, beste Torschützen der Liga und Zuschauer, kurz für die kleine Tabelle: „Luhukay, Ziege, Meyer“, „Scally und Mohya, je 4 Tore“, „47.376“ */
function dct_zwilling_dazu( $z ) {
	$bank = array();
	foreach ( dct_trainer_spiele() as $s ) {
		if ( $s['saison'] === $z['j'] ) {
			$bank[ $s['trainer'] ] = dct_trainer_liste()[ $s['trainer'] ][1];
		}
	}
	$tore  = dct_torjaeger_saison( $z['j'] );
	$beste = $tore ? array_keys( $tore, max( $tore ), true ) : array();
	$wer   = count( $beste ) > 3 ? dct_zahlwort( count( $beste ), true ) . ' Spieler' : dct_aufzaehlung( $beste );
	$zahl  = dct_heim_zuschauer()[ $z['j'] ] ?? 0;
	$leer  = in_array( $z['j'], array( 2019, 2020, 2021 ), true ) ? ', wegen Corona' : '';
	return array(
		implode( ', ', array_unique( $bank ) ),
		$beste ? $wer . ( count( $beste ) > 1 ? ', je ' : ', ' ) . str_replace( ' ', "\u{a0}", dct_menge( max( $tore ), 'Tor', 'Tore' ) ) : '',
		$zahl ? dct_zuschauer_zahl( $zahl ) . $leer : '',
	);
}

/** Für das Skript: die Spielzeiten wie auf „Wo stand Gladbach?“, dazu Trainer, Torschütze, Zuschauer und ob sie mit dem Abstieg endete. */
function dct_zwilling_js() {
	$d    = dct_wostand_js();
	$alle = dct_zwilling_alle();
	unset( $d['bis'] );
	foreach ( $d['saisons'] as &$s ) {
		$z       = $alle[ $s['j'] ];
		$s['x']  = dct_zwilling_dazu( $z );
		$s['o']  = $z['platz'];
		$s['ab'] = $z['ab'] ? 1 : 0;
	}
	unset( $s );
	$woerter = array();
	foreach ( range( 0, 12 ) as $n ) {
		$woerter[] = dct_zahlwort( $n );
	}
	return $d + array(
		'start'   => dct_zwilling_start(),
		'zeiten'  => str_replace( '2008-09', '%', (string) wp_parse_url( dct_spielzeit_url( 2008 ), PHP_URL_PATH ) ),
		'zeilen'  => dct_zwilling_zeilen(),
		'woerter' => $woerter,
	);
}

/** Das $n-te Spiel beider Spielzeiten, mit Link. */
function dct_zwilling_spiel( $z, $n ) {
	return dct_wostand_spiel( $z['s'][ $n - 1 ] );
}

/** Die Paare: a, b, nach wie vielen Spielen, Überschrift, Absätze, Foto und sein Ausschnitt. */
function dct_zwilling_paare() {
	return array(
		array( 2010, 1998, 17, 'Zehn Punkte zur Winterpause', array( 'Zweimal stand Gladbach nach der Hinrunde mit zehn Punkten auf dem letzten Platz. Bis dahin lagen die beiden Saisons nach jedem Spiel im Schnitt einen Punkt auseinander.', '1999 kamen danach noch elf Punkte dazu, und Gladbach stieg zum ersten Mal aus der Bundesliga ab. 2011 waren es 26, und nach zwei Spielen gegen Bochum war die Klasse gehalten.' ), 'park2011-daemmerung', '' ),
		array( 1970, 1975, 17, 'Zweimal 34 Punkte, zweimal Meister', array( 'Zur Halbzeit hatte Gladbach in beiden Jahren genau gleich viele Punkte. So war es schon vom zweiten bis zum achten Spiel gewesen, und so blieb es bis zum 20.', 'Erst in den letzten neun Spielen zog die Mannschaft von Hennes Weisweiler davon. Udo Lattek wurde fünf Jahre später mit neun Punkten weniger auch Meister.' ), '', '' ),
		array( 1967, 1984, 34, 'Die engsten Verwandten', array( '34 Spiele lang lagen diese beiden nie mehr als drei Punkte auseinander, im Schnitt genau einen. Genauso nah kamen sich in der Bundesliga nur 2023/24 und 2025/26.', 'Am Ende war Gladbach 1968 Dritter und 1985 Vierter.' ), 'danner-cruyff-1968', '0% 50%' ),
		array( 1968, 1987, 9, 'Neun Spiele im Gleichschritt', array( 'Nach jedem der ersten neun Spiele hatte Gladbach 1968 und 1987 genau dieselbe Punktzahl. Das gab es sonst nie länger als sieben Spiele.', 'Dann holte die Elf von 1987 zwei Siege, und der Gleichschritt war vorbei. Besser war am Ende trotzdem die von 1968.' ), '', '' ),
		array( 1969, 1998, 34, 'Weiter auseinander geht es nicht', array( '1970 wurde Gladbach zum ersten Mal Meister, 1999 stieg der Verein zum ersten Mal ab. Dazwischen liegen 53 Punkte.', 'Die Meisterelf hatte schon nach elf Spielen mehr Punkte als die Absteiger nach 34.' ), 'boekelberg1999', '' ),
	);
}

/** Für die Seite einer Spielzeit: „Am ähnlichsten verlief 1984/85.“ mit Link, der beide nebeneinanderlegt. */
function dct_zwilling_zur_saison( $jahr ) {
	$url  = dct_seite_url( 'saisonvergleich' );
	$alle = dct_zwilling_alle();
	$nah  = $url && isset( $alle[ (int) $jahr ] ) ? array_key_first( dct_zwilling_nah( (int) $jahr, 1 ) ) : null;
	return $nah ? '<p>Am ähnlichsten verlief ' . ( 2 === $alle[ $nah ]['l'] ? 'in der zweiten Liga ' : '' ) . '<a href="' . esc_url( $url . '#' . (int) $jahr . '-' . $nah ) . '">' . esc_html( $alle[ $nah ]['t'] ) . '</a>, Spiel für Spiel verglichen.</p>' : '';
}

/** Für die Seite „Stöbern“: zwei Treppen, die von 1998 und die von 2010, Feld 160 mal 90. */
function dct_zwilling_silhouette() {
	$alle = dct_zwilling_alle();
	$weg  = function ( $jahr ) use ( $alle ) {
		$d = 'M0 84';
		foreach ( array_slice( $alle[ $jahr ]['r'] ?? array(), 0, 34 ) as $i => $p ) {
			$d .= 'V' . round( 84 - $p * 2, 1 ) . 'H' . round( ( $i + 1 ) * 160 / 34, 1 );
		}
		return $d;
	};
	return '<svg class="silhouette zwilling__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false"><rect width="160" height="90" fill="#0a1210"/><path class="ist-b" d="' . $weg( 1998 ) . '"/><path class="ist-a" d="' . $weg( 2010 ) . '"/></svg>';
}
