<?php
/**
 * Seite „Kamen und gingen“: aus welchen Vereinen die Gladbacher seit 1965 kamen, wohin sie gingen und wer zurückkam.
 * Grundlage sind die Kader aller Spielzeiten und die Stationen aus Wikidata.
 */
defined( 'ABSPATH' ) || exit;

/** Kader gegen Kader: Spielzeit => array( neu dabei, nicht mehr dabei ), je array( Eckdaten, Verein, Jahr, geliehen ). */
function dct_wechsel_zeiten() {
	static $aus = null;
	if ( null === $aus ) {
		$aus   = array();
		$heute = dct_spielzeit_von( dct_tag() );
		$weg   = array();
		for ( $jahr = 1965; $jahr <= $heute; $jahr++ ) {
			$w            = dct_mannschaft_wechsel( $jahr );
			$aus[ $jahr ] = array( $w[0], $weg );
			$weg          = $w[1];
		}
	}
	return $aus;
}

/** Nach Vereinen geordnet, die mit den meisten Wechseln zuerst: Verein => array( kamen, gingen ). Wer nach einer Leihe zurückmusste, zählt nicht als Abgang. */
function dct_wechsel_vereine() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( dct_wechsel_zeiten() as $w ) {
		foreach ( $w as $i => $alle ) {
			foreach ( $alle as $x ) {
				if ( '' !== $x[1] && ! ( $i && $x[3] ) ) {
					$aus[ $x[1] ]     ??= array( array(), array() );
					$aus[ $x[1] ][ $i ][] = $x;
				}
			}
		}
	}
	foreach ( $aus as &$w ) {
		foreach ( $w as &$liste ) {
			usort( $liste, fn( $a, $b ) => array( $a[2], $b[0]['sp'] ) <=> array( $b[2], $a[0]['sp'] ) );
		}
	}
	unset( $w, $liste );
	uasort( $aus, fn( $a, $b ) => array( count( $b[0] ) + count( $b[1] ), count( $b[0] ) ) <=> array( count( $a[0] ) + count( $a[1] ), count( $a[0] ) ) );
	return $aus;
}

/** „Schalke“ statt „FC Schalke 04“, wenn es für den Verein einen kurzen Namen gibt. */
function dct_wechsel_kurz( $verein ) {
	$kurz = dct_archiv_verein( $verein );
	return $kurz ? $kurz : $verein;
}

/** Die Vereine mit den meisten Zugängen (0) oder Abgängen (1): array( Zahl, Namen ). */
function dct_wechsel_spitze( $wohin ) {
	$zahl = array_map( fn( $w ) => count( $w[ $wohin ] ), dct_wechsel_vereine() );
	$hoch = $zahl ? max( $zahl ) : 0;
	return array( $hoch, array_map( 'dct_wechsel_kurz', array_keys( $zahl, $hoch, true ) ) );
}

/** Ein Kästchen für einen Spieler: sein Porträt, sonst sein Anfangsbuchstabe. Auf dem Handy steht darüber, ob sie kamen oder gingen. */
function dct_wechsel_kacheln( $liste, $klasse, $wort ) {
	return '<span class="tausch__reihe ' . $klasse . '" aria-hidden="true"><span class="tausch__wort">' . $wort . '</span><span class="tausch__kacheln">' . implode( '', array_map( fn( $x ) => '<i>' . dct_lager_gesicht_immer( $x[0] ) . '</i>', $liste ) ) . '</span></span>';
}

/** Namen mit Jahr, als Liste zum Anklicken. */
function dct_wechsel_namen( $liste, $wort ) {
	return $liste ? '<div><h3>' . $wort . '</h3><ul role="list">' . implode( '', array_map( fn( $x ) => '<li>' . dct_gladbacher_link( $x[0] ) . ' <small>' . (int) $x[2] . ( $x[3] ? ', geliehen' : '' ) . '</small></li>', $liste ) ) . '</ul></div>' : '';
}

/** Die Vereine, mit denen Gladbach am meisten tauschte: links, wer kam, rechts, wer ging. */
function dct_wechsel_tausch_html( $anzahl = 12 ) {
	$alle = array_slice( dct_wechsel_vereine(), 0, $anzahl, true );
	$max  = max( 1, ...array_map( fn( $w ) => max( count( $w[0] ), count( $w[1] ) ), array_values( $alle ) ) );
	$html = '';
	foreach ( $alle as $verein => $w ) {
		$kam   = count( $w[0] ) . ( 1 === count( $w[0] ) ? ' kam' : ' kamen' );
		$ging  = count( $w[1] ) . ( 1 === count( $w[1] ) ? ' ging' : ' gingen' );
		$html .= '<li><details class="tausch__verein"><summary>' . dct_wechsel_kacheln( $w[0], 'ist-kam', $kam )
			. '<span class="tausch__name"><b>' . esc_html( $verein ) . '</b><span>' . $kam . ', ' . $ging . '</span> <i class="winkel" aria-hidden="true"></i></span>'
			. dct_wechsel_kacheln( $w[1], 'ist-ging', $ging ) . '</summary><div class="tausch__namen">' . dct_wechsel_namen( $w[0], 'Kamen' ) . dct_wechsel_namen( $w[1], 'Gingen' ) . '</div></details></li>';
	}
	return '<ol class="tausch" role="list" style="--max:' . $max . '">' . $html . '</ol>';
}

/** Alle, die zum FC Bayern gingen, ohne zurückgegebene Leihspieler: mit Porträt und Jahr. */
function dct_wechsel_muenchen() {
	return dct_wechsel_vereine()['FC Bayern München'] ?? array( array(), array() );
}

/** Wer ging und wiederkam: je array( Eckdaten, Zeiten, Vereine dazwischen ), der früheste zuerst. Leihen zählen nicht. */
function dct_wechsel_zurueck() {
	$aus = array();
	foreach ( dct_gladbacher() as $e ) {
		if ( count( $e['z'] ) < 2 || ( end( $e['z'] )[1] ?? 9999 ) < 1966 ) {
			continue;
		}
		$wo    = array();
		$leihe = false;
		foreach ( array_slice( $e['z'], 1 ) as $i => $z ) {
			$ab = $e['z'][ $i ][1];
			foreach ( $e['v'] as $v ) {
				if ( str_contains( $v[0], 'Mönchengladbach' ) || str_ends_with( $v[0], ' II' ) || $v[1] > $z[0] || ( $v[2] ?? 9999 ) < $ab || ( $ab < $z[0] && ( $v[1] >= $z[0] || ( $v[2] ?? 9999 ) <= $ab ) ) || ( $ab === $z[0] && $v[1] !== $ab ) ) {
					continue;
				}
				$leihe = $leihe || $v[5];
				$wo[]  = dct_verein_damals( $v[0], $v[1] );
			}
		}
		if ( ! $leihe ) {
			$aus[] = array( $e, $e['z'], array_values( array_unique( $wo ) ) );
		}
	}
	usort( $aus, fn( $a, $b ) => array( $a[1][0], $a[0]['n'] ) <=> array( $b[1][0], $b[0]['n'] ) );
	return $aus;
}

/** Ein Strich je Rückkehrer: grün die Jahre bei Gladbach, dünn die Jahre weg. */
function dct_wechsel_zurueck_html() {
	$ab   = 1964;
	$bis  = (int) wp_date( 'Y' ) + 1;
	$ort  = fn( $jahr ) => round( ( max( $ab, $jahr ) - $ab ) / ( $bis - $ab ) * 100, 2 );
	$html = '';
	foreach ( dct_wechsel_zurueck() as $x ) {
		$teile = '';
		foreach ( $x[1] as $z ) {
			$teile .= '<i style="left:' . $ort( $z[0] ) . '%;width:' . max( .8, $ort( $z[1] ?? $bis - 1 ) - $ort( $z[0] ) ) . '%"></i>';
		}
		$erst   = $ort( $x[1][0][0] );
		$letzt  = $ort( end( $x[1] )[1] ?? $bis - 1 );
		$zeiten = array_map( fn( $z ) => null === ( $z[1] ?? null ) ? 'seit ' . $z[0] : $z[0] . '–' . $z[1], $x[1] );
		$html  .= '<li>' . dct_lager_gesicht_immer( $x[0] ) . '<div><p>' . dct_gladbacher_link( $x[0] ) . '</p><p class="klein"><span class="fest">' . implode( '</span>, <span class="fest">', $zeiten ) . '</span></p>' . ( $x[2] ? '<p class="klein">' . esc_html( 'Dazwischen ' . dct_aufzaehlung( $x[2] ) ) . '</p>' : '' ) . '</div>'
			. '<div class="rueckkehr__zeit" aria-hidden="true"><s style="left:' . $erst . '%;width:' . round( $letzt - $erst, 2 ) . '%"></s>' . $teile . '</div></li>';
	}
	$achse = '';
	for ( $j = 1970; $j < $bis - 2; $j += 10 ) {
		$achse .= '<span style="left:' . $ort( $j ) . '%">' . $j . '</span>';
	}
	return '<div class="rueckkehr" style="--ab:' . $ort( 1970 ) . '%;--schritt:' . round( 10 / ( $bis - $ab ) * 100, 3 ) . '%"><p class="rueckkehr__achse" aria-hidden="true">' . $achse . '</p><ol role="list">' . $html . '</ol></div>';
}

/** Jede Spielzeit eine Spalte: oben die Neuen, unten die, die nicht mehr dabei sind. */
function dct_wechsel_pfade( $breit = 10, $hoch = 10 ) {
	$pfad = array( '', '' );
	$max  = array( 1, 1 );
	$alle = dct_wechsel_zeiten();
	foreach ( $alle as $w ) {
		$max = array( max( $max[0], count( $w[0] ) ), max( $max[1], count( $w[1] ) ) );
	}
	$x = 0;
	foreach ( $alle as $w ) {
		foreach ( array_keys( $w[0] ) as $k ) {
			$pfad[0] .= 'M' . $x . ' ' . ( ( $max[0] - $k ) * $hoch - 1 ) . 'h' . ( $breit - 2 ) . 'v-' . ( $hoch - 2 ) . 'h-' . ( $breit - 2 ) . 'z';
		}
		foreach ( array_keys( $w[1] ) as $k ) {
			$pfad[1] .= 'M' . $x . ' ' . ( ( $max[0] + $k ) * $hoch + 3 ) . 'h' . ( $breit - 2 ) . 'v' . ( $hoch - 2 ) . 'h-' . ( $breit - 2 ) . 'z';
		}
		$x += $breit;
	}
	return array( $pfad, $x - 2, ( $max[0] + $max[1] ) * $hoch + 2, $max );
}

/** Das Bild dazu mit Jahreszahlen. */
function dct_wechsel_zeiten_html() {
	list( $pfad, $b, $h ) = dct_wechsel_pfade();
	$achse = '';
	foreach ( array_keys( dct_wechsel_zeiten() ) as $i => $jahr ) {
		if ( 0 === $jahr % 10 ) {
			$achse .= '<span style="left:' . round( ( $i * 10 + 4 ) / $b * 100, 2 ) . '%">' . $jahr . '</span>';
		}
	}
	return '<div class="umbruch" aria-hidden="true"><svg viewBox="0 0 ' . $b . ' ' . $h . '" preserveAspectRatio="none" focusable="false"><path d="' . $pfad[0] . '"/><path class="ist-ging" d="' . $pfad[1] . '"/></svg><p>' . $achse . '</p></div>';
}

/** Kleines Bild für die Kachel. */
function dct_wechsel_silhouette() {
	list( $pfad, $b, $h ) = dct_wechsel_pfade();
	return '<svg class="silhouette umbruch__klein" viewBox="0 0 ' . $b . ' ' . $h . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-da" d="' . $pfad[0] . '"/><path d="' . $pfad[1] . '"/></svg>';
}

/** Die Spielzeiten mit den meisten Neuen (0) oder Abgängen (1), zum Anklicken. */
function dct_wechsel_liste( $wohin, $anzahl = 5 ) {
	$zahl = array_map( fn( $w ) => count( $w[ $wohin ] ), dct_wechsel_zeiten() );
	arsort( $zahl );
	$html = '';
	foreach ( array_slice( $zahl, 0, $anzahl, true ) as $jahr => $n ) {
		// Ein Abgang steht auf der Seite der Spielzeit, in der er noch dabei war.
		$da    = $wohin ? $jahr - 1 : $jahr;
		$url   = dct_spielzeit_url( $da );
		$html .= '<li><b>' . $n . '</b> <p>' . ( $wohin ? 'nach ' : '' ) . ( $url ? '<a href="' . esc_url( $url . '#z-wechsel' ) . '">' . dct_zeit_name( $da ) . '</a>' : dct_zeit_name( $da ) ) . '</p></li>';
	}
	return '<ol role="list">' . $html . '</ol>';
}
