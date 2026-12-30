<?php
/**
 * Der Spielzettel vor dem Anpfiff: Chancen aus demselben Modell wie „Steigt Gladbach ab?“, Form und Vergleich.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Sieg Heimteam, Unentschieden, Sieg Gäste als Anteile, aus den erwarteten Toren beider Mannschaften.
 *
 * Wie in den 20.000 Durchläufen schwankt die Stärke jeder Mannschaft. Statt zu würfeln, wird hier über 21 gleich
 * wahrscheinliche Stufen gemittelt.
 */
function dct_spiel_chancen( $heim, $gast ) {
	static $stufen = null;
	if ( null === $stufen ) {
		// Mittelpunkte von 21 gleich großen Teilen der Normalverteilung.
		$z      = array( -1.9808, -1.4652, -1.1800, -.9674, -.7916, -.6375, -.4972, -.3661, -.2404, -.1191, 0, .1191, .2404, .3661, .4972, .6375, .7916, .9674, 1.1800, 1.4652, 1.9808 );
		$sigma  = DCT_PROGNOSE['streuung'] * M_SQRT2;
		$stufen = array_map( fn( $w ) => exp( $sigma * $w - $sigma * $sigma / 2 ), $z );
	}
	$verteilung = function ( $soll ) use ( $stufen ) {
		$aus = array_fill( 0, 13, 0 );
		foreach ( $stufen as $f ) {
			$p = exp( -$soll * $f );
			for ( $k = 0; $k < 13; $k++ ) {
				$aus[ $k ] += $p / count( $stufen );
				$p         *= $soll * $f / ( $k + 1 );
			}
		}
		return $aus;
	};
	$h = $verteilung( $heim );
	$g = $verteilung( $gast );
	$c = array( 0, 0, 0 );
	foreach ( $h as $i => $p ) {
		foreach ( $g as $j => $q ) {
			$c[ $i > $j ? 0 : ( $i === $j ? 1 : 2 ) ] += $p * $q;
		}
	}
	return array_map( fn( $w ) => $w / array_sum( $c ), $c );
}

/**
 * Die Spiele, zu denen es vor dem Anpfiff schon einen Spielzettel gibt: das nächste und alle in den acht Tagen danach.
 * Läuft ein Spiel, bleibt es dabei, bis das Ergebnis da ist.
 */
function dct_zettel_kommende() {
	$aus = array();
	$bis = 0;
	foreach ( dct_saison()['spiele'] ?? array() as $s ) {
		if ( ! dct_offen( $s ) || ! ( $s['fest'] ?? true ) || ( $bis && $s['zeit'] > $bis ) ) {
			continue;
		}
		$bis                          = $bis ? $bis : max( time(), $s['zeit'] ) + 8 * DAY_IN_SECONDS;
		$aus[ dct_zettel_kurz( $s ) ] = $s;
	}
	return $aus;
}

/**
 * Was die Rechnung zu einem Ligaspiel sagt, von Gladbach aus gesehen: Sieg, Remis, Niederlage als Anteile, dazu die
 * Abstiegsgefahr nach jedem Ausgang. Null ohne Prognose, also auch im Pokal.
 */
function dct_vorschau_chancen( $s ) {
	$p = $s['pokal'] ? null : dct_prognose();
	foreach ( $p['rest'] ?? array() as $i => $r ) {
		if ( $r[0] !== ( $s['heim'] ? DCT_VEREIN : $s['gegner_id'] ) || $r[1] !== ( $s['heim'] ? $s['gegner_id'] : DCT_VEREIN ) ) {
			continue;
		}
		$c  = dct_spiel_chancen( $r[3], $r[4] );
		$ab = isset( $p['spiele'][ $i ] ) ? array_column( $p['spiele'][ $i ], 0 ) : null;
		// Gerundet sollen die drei Zahlen zusammen 100 ergeben. Was übrig bleibt, trägt das Remis.
		$sieg = (int) round( 100 * $c[ $s['heim'] ? 0 : 2 ] );
		$nied = (int) round( 100 * $c[ $s['heim'] ? 2 : 0 ] );
		return array(
			'chancen' => array( $sieg, 100 - $sieg - $nied, $nied ),
			'genau'   => $c[ $s['heim'] ? 0 : 2 ],
			'ab'      => $ab ? ( $s['heim'] ? $ab : array_reverse( $ab ) ) : null,
			'jetzt'   => $p['vereine'][ DCT_VEREIN ]['ab'],
		);
	}
	return null;
}

/**
 * Sieg, Remis und Niederlage als Balken mit drei Feldern.
 */
function dct_chancen_html( $chancen ) {
	$html = '';
	foreach ( array( 's' => 'Sieg', 'u' => 'Remis', 'n' => 'Niederlage' ) as $k => $wort ) {
		$z     = (int) array_shift( $chancen );
		$html .= '<li class="ist-' . $k . '" style="flex-grow:' . $z . '"><b>' . $z . '</b> <span>' . $wort . '</span></li>';
	}
	return '<ol class="chancen">' . $html . '</ol>';
}

function dct_vorschau_titel( $s ) {
	$c = dct_vorschau_chancen( $s );
	return $c ? "Gladbach gewinnt in {$c['chancen'][0]} von\u{a0}100 Fällen" : dct_zettel_paarung( $s );
}

/**
 * Die Ligaspiele einer Mannschaft aus ihrer Sicht, das jüngste zuerst: Gegner, heim, Stand, Minuten mit Vorzeichen.
 */
function dct_vorschau_spiele( $id, $l ) {
	$aus = array();
	foreach ( array_reverse( $l['spiele'] ) as $s ) {
		if ( $s['heim'] !== $id && $s['gast'] !== $id ) {
			continue;
		}
		$heim  = $s['heim'] === $id;
		$stand = dct_liga_stand( $s, DCT_ABPFIFF );
		$aus[] = array(
			'gegner' => $l['vereine'][ $heim ? $s['gast'] : $s['heim'] ] ?? '',
			'heim'   => $heim,
			'stand'  => $heim ? $stand : array_reverse( $stand ),
			'tore'   => $heim ? $s['tore'] : array_map( fn( $m ) => -$m, $s['tore'] ),
		);
	}
	return $aus;
}

/**
 * Vergleich beider Mannschaften, Zeilen mit Wort, Wert Heim, Wert Gast und wer besser ist (0, 1 oder null).
 */
function dct_vorschau_vergleich( $s, $l ) {
	$ids   = $s['heim'] ? array( DCT_VEREIN, $s['gegner_id'] ) : array( $s['gegner_id'], DCT_VEREIN );
	$tab   = dct_liga_tabelle( $l );
	$werte = array();
	foreach ( $ids as $i => $id ) {
		$platz  = array_search( $id, array_column( $tab, 'id' ), true );
		$spiele = dct_vorschau_spiele( $id, $l );
		if ( false === $platz || ! $spiele ) {
			return array();
		}
		$n       = count( $spiele );
		$dort    = array_filter( $spiele, fn( $x ) => $x['heim'] === ! $i );
		$punkte  = fn( $liste ) => array_sum( array_map( fn( $x ) => dct_punkte( ...$x['stand'] ), $liste ) );
		$spaet   = array_merge( ...array_column( $spiele, 'tore' ) );
		$werte[] = array(
			'platz' => $platz + 1,
			'tore'  => $tab[ $platz ]['tore'] / $n,
			'gegen' => $tab[ $platz ]['gegen'] / $n,
			'vorn'  => array_sum( array_map( fn( $x ) => dct_abschnitte_summe( dct_abschnitte( $x['tore'] ) )[1], $spiele ) ) / $n,
			'form'  => $punkte( array_slice( $spiele, 0, 5 ) ),
			'dort'  => $dort ? $punkte( $dort ) / count( $dort ) : null,
			'spaet' => array( count( array_filter( $spaet, fn( $m ) => $m > 75 ) ), count( array_filter( $spaet, fn( $m ) => $m < -75 ) ) ),
		);
	}
	list( $a, $b ) = $werte;
	$komma         = fn( $w ) => number_format( $w, 1, ',', '' );
	$zeile         = fn( $wort, $x, $y, $wie, $mehr = true ) => array( $wort, $wie( $x ), $wie( $y ), $wie( $x ) === $wie( $y ) ? null : ( ( $x > $y ) === $mehr ? 0 : 1 ) );
	$aus           = array(
		$zeile( 'Tabellenplatz', $a['platz'], $b['platz'], fn( $w ) => $w . '.', false ),
		$zeile( 'Punkte aus den letzten fünf Spielen', $a['form'], $b['form'], 'strval' ),
		$zeile( 'Tore je Spiel', $a['tore'], $b['tore'], $komma ),
		$zeile( 'Gegentore je Spiel', $a['gegen'], $b['gegen'], $komma, false ),
	);
	if ( null !== $a['dort'] && null !== $b['dort'] ) {
		$aus[] = $zeile( 'Punkte je Spiel, ' . ( $s['heim'] ? 'Gladbach' : $s['gegner'] ) . ' zu Hause, ' . ( $s['heim'] ? $s['gegner'] : 'Gladbach' ) . ' auswärts', $a['dort'], $b['dort'], $komma );
	}
	if ( ! $l['luecken'] ) {
		$aus[] = $zeile( 'Minuten in Führung je Spiel', $a['vorn'], $b['vorn'], fn( $w ) => (string) round( $w ) );
		$x     = $a['spaet'][0] - $a['spaet'][1];
		$y     = $b['spaet'][0] - $b['spaet'][1];
		$aus[] = array( 'Tore ab der 76. Minute', implode( ':', $a['spaet'] ), implode( ':', $b['spaet'] ), $x === $y ? null : ( $x > $y ? 0 : 1 ) );
	}
	return $aus;
}

/**
 * Die letzten fünf Ligaspiele einer Mannschaft als Streifen.
 */
function dct_vorschau_form( $id, $l ) {
	$html = '';
	foreach ( array_reverse( array_slice( dct_vorschau_spiele( $id, $l ), 0, 5 ) ) as $s ) {
		$a     = dct_abschnitte( $s['tore'] );
		$m     = dct_abschnitte_summe( $a );
		$html .= '<li><div><span>' . esc_html( $s['gegner'] ) . ' <small>' . ( $s['heim'] ? 'H<span class="screen-reader-text">eimspiel</span>' : 'A<span class="screen-reader-text">uswärtsspiel</span>' ) . '</small></span>'
			. ( $l['luecken'] ? '<span></span>' : '<span class="fuehrung__balken" role="img" aria-label="' . esc_attr( "$m[1] Minuten vorn, $m[0] gleich, {$m[-1]} hinten" ) . '">' . dct_abschnitte_html( $a ) . '</span>' )
			. '<b>' . (int) $s['stand'][0] . ':' . (int) $s['stand'][1] . '</b></div></li>';
	}
	return $html ? '<ol class="fuehrung__liste">' . $html . '</ol>' : '';
}

/**
 * Wie oft Mannschaften mit so einer Siegchance dann gewonnen haben, aus daten/spiel-probe.json: ein Satz.
 */
function dct_vorschau_probe( $anteil ) {
	$d = wp_json_file_decode( get_template_directory() . '/daten/spiel-probe.json', array( 'associative' => true ) );
	$k = min( 14, (int) floor( $anteil * 20 ) );
	$s = $d['stufen'][ $k ] ?? null;
	if ( ! $s || $s[0] < 100 ) {
		return '';
	}
	return 'Probe: Seit ' . dct_zeit_name( $d['von'] ) . ' gab die Rechnung vor dem Spiel ' . number_format( $s[0], 0, ',', '.' ) . ' Mannschaften eine Siegchance ' . ( $k > 13 ? 'von 70 oder mehr' : 'zwischen ' . $k * 5 . ' und ' . ( $k * 5 + 5 ) ) . ' von 100. Gewonnen haben davon ' . (int) round( 100 * $s[2] / $s[0] ) . ' von 100.';
}

/**
 * Link vom nächsten Spiel zu seinem Spielzettel, dazu die Chancen als Balken.
 */
function dct_vorschau_link( $n, $balken = true ) {
	foreach ( $n ? dct_zettel_kommende() : array() as $s ) {
		$url = $s['zeit'] === $n['zeit'] ? dct_zettel_url( $s ) : '';
		if ( $url ) {
			$c = $balken && $n['zeit'] > time() ? dct_vorschau_chancen( $s ) : null;
			return ( $c ? '<p class="chancen__wort">Von 100 Fällen</p>' . dct_chancen_html( $c['chancen'] ) : '' ) . '<p><a class="pfeil" href="' . esc_url( $url ) . '">Chancen, Form und Vergleich</a></p>';
		}
	}
	return '';
}
