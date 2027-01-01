<?php
/**
 * Die 16 Spielzeiten vor der Bundesliga: Oberliga West, 2. Liga West und Regionalliga West von 1949 bis 1965.
 * Abschlusstabellen: RSSSF (Gerd Heuser, Andreas Werner), die 2. Liga West: Wikipedia. Bei gleichen Punkten zählte der Torquotient, nicht die Differenz.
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
		array( 1959, $o, 14, 16, 9, 9, 12, 38, 52, 'Im Oktober 1960 trotzdem Pokalsieger' ),
		array( 1960, $o, 6, 16, 12, 7, 11, 58, 58, 'Die beste Saison in der Oberliga' ),
		array( 1961, $o, 13, 16, 9, 3, 18, 42, 57, '' ),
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
		$reihe  = '';
		foreach ( array( 's' => $s, 'u' => $u, 'n' => $n ) as $art => $zahl ) {
			$reihe .= '<i class="ist-' . $art . '" style="--n:' . $zahl . '"></i>';
		}
		$html .= '<li' . ( 'Oberliga West' === $liga ? '' : ' class="ist-zweite"' ) . '><p class="vorzeit__jahr"><span>' . esc_html( dct_zeit_name( $jahr ) ) . '</span> <small>' . esc_html( $liga ) . '</small></p>'
			. '<p class="vorzeit__platz"><span class="screen-reader-text">Platz </span>' . $platz . '<span class="screen-reader-text">' . ( $vereine ? ' von ' . $vereine : '' ) . '</span></p>'
			. ( $spiele ? '<p class="vorzeit__spiele" style="--alle:' . $spiele . '" aria-hidden="true">' . $reihe . '</p>' : '<p class="vorzeit__punkte">' . esc_html( $v[10] ) . ' Punkte</p>' )
			. '<p class="vorzeit__tore"><span class="screen-reader-text">' . esc_html( $spiele ? dct_menge( $s, 'Sieg', 'Siege' ) . ', ' . $u . ' Unentschieden, ' . dct_menge( $n, 'Niederlage', 'Niederlagen' ) . ', Tore ' : 'Tore ' ) . '</span>' . $tore . ':' . $gegen . '</p>'
			. ( $satz ? '<p class="vorzeit__satz">' . esc_html( $satz ) . '</p>' : '' ) . '</li>';
	}
	return '<ol class="vorzeit__liste">' . $html . '</ol>';
}
