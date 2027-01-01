<?php
/**
 * Das Spielarchiv: alle Ligaspiele seit 1965 mit Ergebnisfeld, Filtern und Rekorden.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Abgeschlossene Spielzeiten und die laufende zusammen, das älteste Spiel zuerst.
 */
function dct_alle_spiele() {
	static $alle = null;
	if ( $alle === null ) {
		$alle = array_map( 'dct_archiv_spiel', dct_archiv()['spiele'] );
		$bis  = $alle ? max( array_column( $alle, 'datum' ) ) : 0;
		$d    = dct_saison();
		// Fehlt im Archiv noch eine abgeschlossene Saison, springen ihre Spielzettel ein.
		$neu = array();
		for ( $jahr = (int) wp_date( 'Y', $bis ); $bis && $d && $jahr < $d['jahr']; $jahr++ ) {
			$neu = array_merge( $neu, array_values( array_filter( dct_zettel( $jahr ), fn( $z ) => ! $z['pokal'] ) ) );
		}
		foreach ( array_merge( $neu, dct_ligaspiele( $d ) ) as $s ) {
			if ( $s['zeit'] > $bis + DAY_IN_SECONDS ) {
				$n               = dct_laufendes_spiel( $s );
				$name            = dct_archiv_verein( $n['gegner'] );
				$n['gegner']     = $name ? $name : $n['gegner'];
				$n['laeuft']     = true;
				$alle[]          = $n;
			}
		}
		usort( $alle, fn( $a, $b ) => $a['datum'] <=> $b['datum'] );
	}
	return $alle;
}

/**
 * Der heutige Name eines Vereins: Der MSV Duisburg hieß bis Januar 1967 Meidericher SV.
 */
function dct_gegner_heute( $name ) {
	return 'Meiderich' === $name ? 'Duisburg' : $name;
}

/**
 * Die längste Serie von Spielen, die eine Bedingung erfüllen, bei Gleichstand die jüngere.
 */
function dct_serie( $spiele, $gilt ) {
	$beste = array();
	$jetzt = array();
	foreach ( $spiele as $s ) {
		if ( $gilt( $s ) ) {
			$jetzt[] = $s;
			$beste   = count( $jetzt ) >= count( $beste ) ? $jetzt : $beste;
		} else {
			$jetzt = array();
		}
	}
	return $beste;
}

/**
 * „April bis August 1987“, „November 1999 bis Mai 2000“, „Oktober 1996“
 */
function dct_zeitspanne( $a, $b ) {
	$monat = fn( $t ) => wp_date( 'F', $t );
	$jahr  = fn( $t ) => wp_date( 'Y', $t );
	if ( $jahr( $a ) !== $jahr( $b ) ) {
		return $monat( $a ) . ' ' . $jahr( $a ) . ' bis ' . $monat( $b ) . ' ' . $jahr( $b );
	}
	return ( $monat( $a ) === $monat( $b ) ? '' : $monat( $a ) . ' bis ' ) . $monat( $b ) . ' ' . $jahr( $b );
}

/**
 * Die Serien als Liste: array( zahl, text, zeitraum, zusatz ).
 */
function dct_serien() {
	$alle   = dct_alle_spiele();
	$heim   = array_filter( $alle, fn( $s ) => $s['heim'] );
	$zweite = array_column( array_filter( dct_archiv()['zeiten'], fn( $z ) => 2 === $z[1] ), 0 );
	$liste  = array();
	foreach ( array(
		array( 'Siege in Folge', $alle, fn( $s ) => $s['tore'] > $s['gegen'] ),
		array( 'Spiele ohne Niederlage', $alle, fn( $s ) => $s['tore'] >= $s['gegen'] ),
		array( 'Heimspiele ohne Niederlage', $heim, fn( $s ) => $s['tore'] >= $s['gegen'] ),
		array( 'Spiele ohne Sieg', $alle, fn( $s ) => $s['tore'] <= $s['gegen'] ),
		array( 'Niederlagen in Folge', $alle, fn( $s ) => $s['tore'] < $s['gegen'] ),
		array( 'Spiele ohne eigenes Tor', $alle, fn( $s ) => 0 === $s['tore'] ),
	) as $r ) {
		$serie = dct_serie( $r[1], $r[2] );
		if ( count( $serie ) < 2 ) {
			continue;
		}
		$a       = reset( $serie );
		$b       = end( $serie );
		$jahre   = array_unique( array_map( fn( $s ) => (int) gmdate( 'Y', $s['datum'] ) - ( (int) gmdate( 'nd', $s['datum'] ) < 701 ? 1 : 0 ), $serie ) );
		$laeuft  = end( $r[1] ) === $b;
		$zusatz  = $laeuft ? 'läuft noch' : '';
		if ( ! array_diff( $jahre, $zweite ) ) {
			// Kam die Serie in der zweiten Liga zustande, steht die längste aus der Bundesliga dabei.
			$eins   = dct_serie( array_filter( $r[1], fn( $s ) => ! in_array( dct_spielzeit_von( (int) wp_date( 'Ymd', $s['datum'] ) ), $zweite, true ) ), $r[2] );
			$zusatz = ( $laeuft ? 'läuft noch, ' : '' ) . 'zweite Liga' . ( count( $eins ) > 1 ? '. In der Bundesliga waren es ' . count( $eins ) . ', ' . dct_zeitspanne( reset( $eins )['datum'], end( $eins )['datum'] ) : '' );
		}
		$liste[] = array( count( $serie ), $r[0], dct_zeitspanne( $a['datum'], $b['datum'] ), $zusatz );
	}
	return $liste;
}

/**
 * Bilanz je Gegner ab einer Mindestzahl an Spielen: Name => array( S, U, N ), der liebste Gegner zuerst.
 */
function dct_gegner_bilanzen( $mindestens = 20 ) {
	$liste = array();
	foreach ( dct_alle_spiele() as $s ) {
		$n             = dct_gegner_heute( $s['gegner'] );
		$liste[ $n ] ??= array( 0, 0, 0 );
		$liste[ $n ][ $s['tore'] > $s['gegen'] ? 0 : ( $s['tore'] === $s['gegen'] ? 1 : 2 ) ]++;
	}
	$liste = array_filter( $liste, fn( $b ) => array_sum( $b ) >= $mindestens );
	uasort( $liste, fn( $a, $b ) => $b[0] / array_sum( $b ) <=> $a[0] / array_sum( $a ) );
	return $liste;
}

/**
 * Das Ergebnisfeld: Spalten sind Gladbachs Tore, Zeilen die Gegentore. Ab acht und ab sieben Toren wird zusammengefasst.
 */
function dct_ergebnisfeld( $spiele ) {
	$zahl = array();
	foreach ( $spiele as $s ) {
		$k          = min( 8, $s['tore'] ) . ':' . min( 7, $s['gegen'] );
		$zahl[ $k ] = ( $zahl[ $k ] ?? 0 ) + 1;
	}
	$hoch = max( 1, ...array_values( $zahl ) );
	$html = '<tr><td></td>';
	for ( $t = 0; $t <= 8; $t++ ) {
		$html .= '<th scope="col">' . $t . ( 8 === $t ? '+' : '' ) . '</th>';
	}
	$html .= '</tr>';
	for ( $g = 0; $g <= 7; $g++ ) {
		$html .= '<tr><th scope="row">' . $g . ( 7 === $g ? '+' : '' ) . '</th>';
		for ( $t = 0; $t <= 8; $t++ ) {
			$n     = $zahl[ "$t:$g" ] ?? 0;
			$art   = $t > $g ? 's' : ( $t === $g ? 'u' : 'n' );
			$name  = ( 8 === $t ? 'acht oder mehr' : $t ) . ' zu ' . ( 7 === $g ? 'sieben oder mehr' : $g );
			$html .= '<td><button type="button" class="ist-' . $art . ' w' . dct_stufe( $n, $hoch ) . '" data-e="' . $t . ':' . $g . '" aria-pressed="false" aria-label="' . esc_attr( $name . ', ' . dct_menge( $n, 'Spiel', 'Spiele' ) ) . '"' . ( $n ? '' : ' disabled' ) . '>' . ( $n ? $n : '' ) . '</button></td>';
		}
		$html .= '</tr>';
	}
	return '<table class="ergebnisse"><caption class="screen-reader-text">Wie oft es welches Ergebnis gab. Spalten: Gladbachs Tore, Zeilen: Gegentore.</caption>' . $html . '</table>';
}

/**
 * Fünf Farbstufen. Die Wurzel zieht die vielen kleinen Zahlen auseinander.
 */
function dct_stufe( $n, $hoch ) {
	return $n ? max( 1, (int) ceil( sqrt( $n / $hoch ) * 5 ) ) : 0;
}

/**
 * Eine Zeile der Spielliste. $story: Beitrag über genau dieses Spiel.
 */
function dct_spielzeile( $s, $story = null ) {
	$url = dct_zettel_am( $s['datum'] );
	$wer = esc_html( ( $s['heim'] ? 'zu Hause' : 'auswärts' ) . ' gegen ' . dct_gegner_den( $s['gegner'] ) );
	$art = $s['tore'] > $s['gegen'] ? 's' : ( $s['tore'] === $s['gegen'] ? 'u' : 'n' );
	return '<li class="ist-' . $art . '"><b>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b><p>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $wer . '</a>' : $wer ) . '<small>' . esc_html( wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] ) . ( $s['schuetzen'] ? ', ' . dct_archiv_tore( $s['schuetzen'] ) : '' ) ) . '</small>' . ( $story ? '<a class="pfeil" href="' . esc_url( get_permalink( $story ) ) . '">' . esc_html( dct_kurztitel( $story ) ) . '</a>' : '' ) . '</p></li>';
}

/**
 * Hinweis auf das Spielarchiv mit einem kleinen Ergebnisfeld ohne Zahlen, sobald es die Seite gibt.
 */
function dct_spielarchiv_hinweis() {
	$seite = get_page_by_path( 'spielarchiv' );
	$alle  = $seite && 'publish' === get_post_status( $seite ) ? dct_alle_spiele() : array();
	if ( count( $alle ) < 100 ) {
		return '';
	}
	$zahl = array();
	foreach ( $alle as $s ) {
		$k          = $s['tore'] . ':' . $s['gegen'];
		$zahl[ $k ] = ( $zahl[ $k ] ?? 0 ) + 1;
	}
	arsort( $zahl );
	$oft   = array_key_first( $zahl );
	$hoch  = $alle;
	usort( $hoch, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'] ) );
	$hoch  = $hoch[0]['tore'] . ':' . $hoch[0]['gegen'];
	$url    = get_permalink( $seite );
	$felder = '<b></b>';
	for ( $t = 0; $t <= 12; $t++ ) {
		$felder .= '<b>' . $t . '</b>';
	}
	for ( $g = 0; $g <= 7; $g++ ) {
		$felder .= '<b>' . $g . '</b>';
		for ( $t = 0; $t <= 12; $t++ ) {
			$n       = $zahl[ "$t:$g" ] ?? 0;
			$klasse  = 'ist-' . ( $t > $g ? 's' : ( $t === $g ? 'u' : 'n' ) ) . ' w' . dct_stufe( $n, $zahl[ $oft ] ) . ( in_array( "$t:$g", array( $oft, $hoch ), true ) ? ' ist-da' : '' );
			$felder .= $n ? '<a tabindex="-1" class="' . $klasse . '" href="' . esc_url( "$url#ergebnis=$t-$g" ) . '" title="' . esc_attr( "$t:$g, " . dct_menge( $n, 'Spiel', 'Spiele' ) ) . '">' . $n . '</a>' : '<i></i>';
		}
	}
	return '<section class="tafel" aria-labelledby="archiv-titel"><h2 class="ueberschrift" id="archiv-titel">' . esc_html( $oft . ' gab es ' . dct_mal( $zahl[ $oft ] ) . ', ' . $hoch . ' nur ' . dct_mal( $zahl[ $hoch ] ) ) . '</h2>'
		. '<p class="tafel__vor">' . esc_html( 'Alle ' . number_format( count( $alle ), 0, ',', '.' ) . ' Ligaspiele Gladbachs seit 1965. Ein Tipp auf eine Zahl zeigt die Spiele dazu.' ) . '</p>'
		. '<p class="ergebnisse__oben" aria-hidden="true">Tore Gladbach</p><div class="ergebnisse__rahmen" aria-hidden="true"><p class="ergebnisse__seite">Gegentore</p><div class="tafel__feld ergebnisse">' . $felder . '</div></div><ul class="ergebnisse__legende" aria-hidden="true"><li class="ist-s">Sieg</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage</li><li>je dunkler, desto öfter</li></ul>'
		. '<p class="tafel__links"><a class="pfeil" href="' . esc_url( $url ) . '">Zum Spielarchiv</a>' . ( dct_spielzeiten_seite() ? '<a class="pfeil" href="' . esc_url( get_permalink( dct_spielzeiten_seite() ) ) . '">' . esc_html( 'Alle ' . dct_archiv_umfang()[1] . ' Spielzeiten ansehen' ) . '</a>' : '' ) . '</p></section>';
}
