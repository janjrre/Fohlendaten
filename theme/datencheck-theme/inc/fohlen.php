<?php
/**
 * Seite „Die jüngsten Torschützen“: wie alt die Schützen aller Gladbacher Pflichtspieltore seit 1965 waren.
 * Gerechnet wird aus den Spielzetteln und den Geburtstagen, ein neues Tor ist also nach dem Abpfiff von selbst dabei.
 */
defined( 'ABSPATH' ) || exit;

/** Maße des Bildes: dreißig Schritte je Jahr nach rechts, zwanzig je Lebensjahr nach oben, oben ist 37, unten 16. */
const DCT_FOHLEN_BILD = array( 'jahr' => 30, 'alter' => 20, 'oben' => 37, 'unten' => 16 );

/**
 * Alle Schützen mit bekanntem Geburtstag: Kennung => e (Eckdaten), tore (je Jahre, Tage seit dem Geburtstag, genaues Alter, Tor; das älteste Tor zuerst), jung (Tore vor dem 20. Geburtstag).
 */
function dct_fohlen() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus  = array();
	$wer  = dct_gladbacher_schuetzen();
	$alle = dct_gladbacher();
	$tag  = array();
	foreach ( dct_tor_liste() as $t ) {
		$id = $wer[ $t['wer'] ] ?? '';
		$e  = $alle[ $id ] ?? null;
		if ( ! $e || 10 !== strlen( $e['g'] ) ) {
			continue;
		}
		$tag[ $t['zeit'] ] ??= dct_tag_iso( $t['zeit'] );
		$dann                = $tag[ $t['zeit'] ];
		$jahre               = intdiv( (int) str_replace( '-', '', $dann ) - (int) str_replace( '-', '', $e['g'] ), 10000 );
		$aus[ $id ]        ??= array( 'e' => $e, 'tore' => array(), 'jung' => 0 );
		$aus[ $id ]['jung'] += $jahre < 20;
		$aus[ $id ]['tore'][] = array( $jahre, $dann, ( strtotime( $dann ) - strtotime( $e['g'] ) ) / DAY_IN_SECONDS, $t );
	}
	return $aus;
}

/** „17 Jahre und 65 Tage“, mit $im „17 Jahren und 65 Tagen“. */
function dct_fohlen_alter( $geboren, $am, $im = false ) {
	$jahre = dct_gladbacher_alter( $geboren, $am );
	$tage  = (int) date_diff( date_create( $geboren )->modify( "+$jahre years" ), date_create( $am ) )->days;
	return $jahre . ' Jahre' . ( $im ? 'n' : '' ) . ( $tage ? ' und ' . ( 1 === $tage ? ( $im ? 'einem' : 'ein' ) . ' Tag' : $tage . ' Tage' . ( $im ? 'n' : '' ) ) : '' );
}

/** Die jüngsten oder ältesten Schützen, jeder einmal: je Eckdaten und sein jüngstes oder letztes Tor. */
function dct_fohlen_rang( $anzahl, $alt = false ) {
	$aus = array_map( fn( $s ) => array( $s['e'], $alt ? end( $s['tore'] ) : $s['tore'][0] ), dct_fohlen() );
	uasort( $aus, fn( $a, $b ) => $alt ? $b[1][2] <=> $a[1][2] : $a[1][2] <=> $b[1][2] );
	return array_slice( $aus, 0, $anzahl, true );
}

/** Je Lebensjahr die Zahl der Tore und wer in diesem Alter am öftesten traf: Alter => array( Tore, Kennungen, seine Tore ). */
function dct_fohlen_jahre() {
	$aus = array();
	foreach ( dct_fohlen() as $id => $s ) {
		foreach ( array_count_values( array_column( $s['tore'], 0 ) ) as $jahre => $n ) {
			$aus[ $jahre ][ $id ] = $n;
		}
	}
	ksort( $aus );
	return array_map( fn( $l ) => array( array_sum( $l ), array_keys( $l, max( $l ), true ), max( $l ) ), $aus );
}

/** Tore von Spielern unter 20, Spielzeit für Spielzeit: Jahr => array( Zahl, Kennung => Tore ). */
function dct_fohlen_saisons() {
	$aus = array();
	foreach ( dct_fohlen() as $id => $s ) {
		foreach ( $s['tore'] as $t ) {
			if ( $t[0] < 20 ) {
				$aus[ $t[3]['saison'] ][ $id ] = ( $aus[ $t[3]['saison'] ][ $id ] ?? 0 ) + 1;
			}
		}
	}
	return array_map( function ( $l ) {
		arsort( $l );
		return array( array_sum( $l ), $l );
	}, $aus );
}

/** Was unter dem Namen steht, wenn einer im Bild gewählt ist. */
function dct_fohlen_satz( $s ) {
	$n     = count( $s['tore'] );
	$erst  = $s['tore'][0];
	$letzt = end( $s['tore'] );
	if ( 1 === $n ) {
		return 'Sein einziges Tor für Gladbach schoss er mit ' . dct_fohlen_alter( $s['e']['g'], $erst[1], true ) . ' ' . dct_fohlen_spiel( $erst[3] ) . '.';
	}
	$heute = isset( dct_gladbacher_kader()[ $s['e']['id'] ] );
	return dct_zahlwort( $n, true ) . ' Tore für Gladbach, das erste mit ' . dct_fohlen_alter( $s['e']['g'], $erst[1], true ) . ', das ' . ( $heute ? 'bisher ' : '' ) . 'letzte mit ' . ( $letzt[0] === $erst[0] ? dct_fohlen_alter( $s['e']['g'], $letzt[1], true ) : $letzt[0] ) . '.'
		. ( $s['jung'] ? ' ' . ( $s['jung'] === $n ? 'Alle' : ( 1 === $s['jung'] ? 'Eins' : dct_zahlwort( $s['jung'], true ) ) . ' davon' ) . ' schoss er, bevor er 20 wurde.' : '' );
}

/** „beim 4:2 auswärts gegen Union Berlin“ */
function dct_fohlen_spiel( $t ) {
	return 'beim ' . $t['tore'] . ':' . $t['gegen'] . ( $t['heim'] || $t['neutral'] ? '' : ' auswärts' ) . ' gegen ' . dct_gegner_den( $t['gegner'] );
}

/** Die Punkte eines Schützen als Pfad: jedes Tor ein Strich ohne Länge, runde Enden machen ihn zum Punkt. */
function dct_fohlen_pfad( $tore, $ab ) {
	$m    = DCT_FOHLEN_BILD;
	$pfad = array();
	foreach ( $tore as $t ) {
		$pfad[] = 'M' . (int) round( ( $t[3]['zeit'] - $ab ) / DAY_IN_SECONDS / 365.25 * $m['jahr'] ) . ' ' . (int) round( ( $m['oben'] - $t[2] / 365.25 ) * $m['alter'] ) . 'h.1';
	}
	return implode( '', array_unique( $pfad ) );
}

/** Wer im Bild zuerst hervorgehoben ist: der mit den meisten Toren vor dem 20. Geburtstag. */
function dct_fohlen_erster() {
	$jung = array_column( dct_fohlen(), 'jung' );
	return array_keys( dct_fohlen() )[ array_search( max( $jung ), $jung, true ) ];
}

/** Das Bild: jedes Tor ein Punkt, je höher, desto älter der Schütze. Wer lange bei Gladbach war, zieht eine Spur nach rechts oben. */
function dct_fohlen_bild_html() {
	$alle = dct_fohlen();
	$m    = DCT_FOHLEN_BILD;
	$ab   = gmmktime( 0, 0, 0, 7, 1, 1965 );
	$jahr = (int) wp_date( 'Y' );
	$x    = fn( $zeit ) => ( $zeit - $ab ) / DAY_IN_SECONDS / 365.25 * $m['jahr'];
	$b    = (int) ceil( $x( time() ) ) + 20;
	$h    = ( $m['oben'] - $m['unten'] ) * $m['alter'];
	$wahl = dct_fohlen_erster();
	uasort( $alle, fn( $a, $b ) => strcasecmp( remove_accents( dct_gladbacher_nach( $a['e'] ) . ' ' . $a['e']['n'] ), remove_accents( dct_gladbacher_nach( $b['e'] ) . ' ' . $b['e']['n'] ) ) );
	$punkte = '';
	$eine   = '';
	$felder = '';
	$daten  = array();
	foreach ( $alle as $id => $s ) {
		$jung    = array_filter( $s['tore'], fn( $t ) => $t[0] < 20 );
		$nach    = dct_gladbacher_nach( $s['e'] );
		$vor     = str_ends_with( $s['e']['n'], ' ' . $nach ) ? trim( substr( $s['e']['n'], 0, -strlen( $nach ) ) ) : '';
		$pfad    = array( dct_fohlen_pfad( array_slice( $s['tore'], count( $jung ) ), $ab ), dct_fohlen_pfad( $jung, $ab ) );
		$eine    = $id === $wahl ? implode( '', $pfad ) : $eine;
		$punkte .= '<g>' . ( $pfad[0] ? '<path d="' . $pfad[0] . '"/>' : '' ) . ( $jung ? '<path class="ist-jung" d="' . $pfad[1] . '"/>' : '' ) . '</g>';
		$felder .= '<option' . selected( $id, $wahl, false ) . '>' . esc_html( ( $vor ? $nach . ', ' . $vor : $s['e']['n'] ) . ' (' . count( $s['tore'] ) . ')' ) . '</option>';
		$daten[] = array( $s['e']['n'], $nach, dct_fest( dct_fohlen_satz( $s ) ), dct_gladbacher_url( $id ) );
	}
	$gitter = '';
	$marken = '';
	foreach ( array( 35, 30, 25, 20 ) as $a ) {
		$y       = ( $m['oben'] - $a ) * $m['alter'];
		$gitter .= "M0 {$y}H{$b}";
		$marken .= '<span style="--y:' . round( $y / $h * 100, 2 ) . '%">' . $a . '</span>';
	}
	$achse = '';
	for ( $j = 1970; $j < $jahr - 2; $j += 10 ) {
		$hier    = (int) round( $x( gmmktime( 0, 0, 0, 1, 1, $j ) ) );
		$gitter .= "M{$hier} 0V{$h}";
		$achse  .= '<span style="--x:' . round( $hier / $b * 100, 2 ) . '%">' . $j . '</span>';
	}
	$w     = $alle[ $wahl ];
	$letzt = end( $w['tore'] );
	$ort   = '--x:' . round( $x( $letzt[3]['zeit'] ) / $b * 100, 2 ) . '%;--y:' . round( ( $m['oben'] - $letzt[2] / 365.25 ) * $m['alter'] / $h * 100, 2 ) . '%';
	$url   = dct_gladbacher_url( $wahl );
	return '<section class="fohlen__feld" aria-labelledby="f-wer"><div class="fohlen__wer"><h2 id="f-wer" data-name>' . esc_html( $w['e']['n'] ) . '</h2><p data-satz>' . esc_html( dct_fohlen_satz( $w ) ) . '</p>'
		. ( $url ? '<p><a class="pfeil" data-weg href="' . esc_url( $url ) . '">Zur Seite von <span data-wen>' . esc_html( dct_gladbacher_nach( $w['e'] ) ) . '</span></a></p>' : '' )
		. '<p class="torjaeger__auswahl mit-js"><button type="button" data-schritt="-1" aria-label="Vorheriger Name"><i class="winkel winkel--links"></i></button><label><span class="screen-reader-text">Torschütze</span><select data-wahl autocomplete="off">' . $felder . '</select></label><button type="button" data-schritt="1" aria-label="Nächster Name"><i class="winkel"></i></button></p><p class="screen-reader-text" role="status" data-ansage></p></div>'
		. '<div class="fohlen__bild" aria-hidden="true"><p class="fohlen__marken">' . $marken . '</p><div class="fohlen__punkte" data-hoehe="' . $h . '" data-breit="' . $b . '"><svg viewBox="0 0 ' . $b . ' ' . $h . '" preserveAspectRatio="none" focusable="false"><path class="fohlen__gitter" d="' . $gitter . '"/><g class="fohlen__alle">' . $punkte . '</g><path class="fohlen__eine" d="' . $eine . '"/></svg><span class="fohlen__name" style="' . esc_attr( $ort ) . '">' . esc_html( dct_gladbacher_nach( $w['e'] ) ) . '</span></div><p class="fohlen__achse">' . $achse . '</p></div>'
		. '<ul class="fohlen__legende"><li>Ein Punkt ist ein Tor, je höher, desto älter der Schütze</li><li class="ist-jung">Der Schütze war noch keine 20</li><li class="ist-wahl mit-js">Die Tore des gewählten Schützen. Tipp auf einen Punkt, dann wählst du ihn aus</li></ul>'
		. '<script type="application/json" id="f-daten">' . wp_json_encode( $daten, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script></section>';
}

/** Eine Zeile der Liste: Porträt, Name, Alter und das Spiel dazu. */
function dct_fohlen_zeile( $e, $t ) {
	$g = dct_lager_gesicht_immer( $e );
	return '<li class="hat-gesicht"><div><p>' . dct_gladbacher_link( $e ) . '</p><p class="fohlen__alter">' . esc_html( dct_fohlen_alter( $e['g'], $t[1] ) ) . '</p><p class="klein"><a href="' . esc_url( dct_tor_url( $t[3] ) ) . '">' . esc_html( ucfirst( dct_fohlen_spiel( $t[3] ) ) ) . '</a> <span class="fest">' . esc_html( wp_date( 'j.n.Y', $t[3]['zeit'] ) ) . '</span></p></div>' . $g . '</li>';
}

/** Alle Lebensjahre mit ihren Toren, daneben, wer in diesem Alter am öftesten traf. */
function dct_fohlen_jahre_html() {
	$jahre = dct_fohlen_jahre();
	$hoch  = max( array_column( $jahre, 0 ) );
	$alle  = dct_gladbacher();
	$html  = '';
	foreach ( $jahre as $a => $j ) {
		$wer   = array_map( fn( $id ) => dct_gladbacher_link( $alle[ $id ] ), $j[1] );
		$g     = 1 === count( $j[1] ) ? dct_lager_gesicht_immer( $alle[ $j[1][0] ] ) : '';
		$html .= '<li><b>' . $a . '<span class="screen-reader-text"> Jahre:</span></b><span class="fohlen__balken" style="--n:' . round( $j[0] / $hoch, 4 ) . '"><i aria-hidden="true"></i><span>' . $j[0] . '<span class="screen-reader-text"> ' . ( 1 === $j[0] ? 'Tor' : 'Tore' ) . '.</span></span></span>'
			. '<p>' . ( count( $wer ) > 3 ? count( $wer ) . ' Spieler' : dct_aufzaehlung( $wer ) ) . ' <small>' . ( count( $wer ) > 1 ? 'je ' : '' ) . $j[2] . ( 1 === $j[2] ? ' Tor' : ' Tore' ) . '</small></p>' . $g . '</li>';
	}
	return '<ol class="fohlen__jahre">' . $html . '</ol>';
}

/** Der Altersschnitt aller Kader, dazu die jüngsten und die ältesten Spielzeiten zum Antippen. */
function dct_fohlen_kader_html() {
	$alle = dct_mannschaft_schnitte();
	if ( count( $alle ) < 12 ) {
		return '';
	}
	$jung = $alle;
	asort( $jung );
	$liste = function ( $jahre ) use ( $alle ) {
		$html = '';
		foreach ( $jahre as $jahr ) {
			$url   = dct_spielzeit_url( $jahr );
			$name  = dct_zeit_name( $jahr );
			$html .= '<li><b>' . number_format( $alle[ $jahr ], 1, ',', '.' ) . '</b><p>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $name . '</a>' : $name ) . ' <small>' . esc_html( dct_fohlen_bank( $jahr ) ) . '</small></p></li>';
		}
		return '<ol>' . $html . '</ol>';
	};
	return '<div class="fohlen__oben">' . dct_fohlen_foto_html( array_key_first( $jung ) ) . '<div class="fohlen__kader"><div><h3>Die jüngsten Kader</h3>' . $liste( array_slice( array_keys( $jung ), 0, 5 ) ) . '</div><div><h3>Die ältesten Kader</h3>' . $liste( array_slice( array_reverse( array_keys( $jung ) ), 0, 5 ) ) . '</div></div></div>' . dct_mannschaft_punkte( array_key_first( $jung ) );
}

/** Wer in dieser Spielzeit auf der Bank saß, mit Nachnamen. */
function dct_fohlen_bank( $jahr ) {
	$bank = array();
	foreach ( dct_trainer_spiele() as $s ) {
		if ( $s['saison'] === $jahr ) {
			$name = explode( ' ', dct_trainer_liste()[ $s['trainer'] ][0] );
			$bank[ end( $name ) ] = true;
		}
	}
	return $bank ? 'unter ' . dct_aufzaehlung( array_keys( $bank ) ) : '';
}

/** Kleines Bild für die Kachel: alle Tore als Punkte, die der Jüngsten hell. */
function dct_fohlen_silhouette() {
	$ab   = gmmktime( 0, 0, 0, 7, 1, 1965 );
	$weit = max( 1, time() - $ab );
	$m    = DCT_FOHLEN_BILD;
	$pfad = array( array(), array() );
	foreach ( dct_fohlen() as $s ) {
		foreach ( $s['tore'] as $t ) {
			$pfad[ (int) ( $t[0] < 20 ) ][] = 'M' . round( 2 + ( $t[3]['zeit'] - $ab ) / $weit * 156, 1 ) . ' ' . round( 3 + ( $m['oben'] - $t[2] / 365.25 ) / ( $m['oben'] - $m['unten'] ) * 84, 1 ) . 'h.1';
		}
	}
	return '<svg class="silhouette fohlen__klein" viewBox="0 0 160 90" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . implode( '', array_unique( $pfad[0] ) ) . '"/><path class="ist-da" d="' . implode( '', array_unique( $pfad[1] ) ) . '"/></svg>';
}

/** Das Foto zum jüngsten Kader, möglichst aus dieser Spielzeit, sonst leer. */
function dct_fohlen_foto_html( $jahr ) {
	$lager = dct_saisonfoto_vorrat();
	$dann  = array_filter( array( 'danner-cruyff-1968', dct_saisonfotos()[ $jahr ] ?? '' ), fn( $k ) => isset( $lager[ $k ] ) && dct_saison_vom_tag( $lager[ $k ]['tag'] ) === $jahr );
	$k     = reset( $dann );
	return $k ? '<figure class="zeit__foto" style="--v:' . esc_attr( dct_foto_mass( $k, 1 ) ) . ';--w:' . (int) round( 1.34 * $lager[ $k ]['b'] ) . 'px">' . dct_foto_html( $k, 'halb-breit' ) . '<figcaption><span>' . esc_html( rtrim( dct_foto_titel( $k ), '.' ) . '.' ) . '</span> <small>' . dct_nachweis( $k ) . '</small></figcaption></figure>' : '';
}
