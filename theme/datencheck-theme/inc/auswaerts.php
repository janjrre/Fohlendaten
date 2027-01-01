<?php
/**
 * Seite „Auswärts“: alle Reisen seit 1965 auf einer Karte, die von Mönchengladbach aus gezeichnet ist.
 * Orte und Umrisse stehen in daten/landkarte.json (gebaut mit werkzeuge/landkarte.py), die Spiele kommen aus dem Archiv.
 */
defined( 'ABSPATH' ) || exit;

const DCT_MOND = 384400; // Mittlerer Abstand von der Erde zum Mond in Kilometern.

function dct_karte() {
	static $k = null;
	$k      ??= wp_json_file_decode( get_template_directory() . '/daten/landkarte.json', array( 'associative' => true ) ) ?: array( 'orte' => array(), 'vereine' => array(), 'land' => array() );
	return $k;
}

/**
 * Jede Reise: Liga, DFB-Pokal und Europapokal auswärts, dazu Spiele auf neutralem Platz. „wett“: 0 Bundesliga, 1 zweite Liga, 2 DFB-Pokal, 3 Europa.
 */
function dct_reisen() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$k    = dct_karte();
	$aus  = array();
	$dazu = function ( $s, $wett, $wo = '' ) use ( $k, &$aus ) {
		$stadt = $wo && isset( $k['orte'][ $wo ] ) ? $wo : ( $k['vereine'][ $s['gegner'] ] ?? $s['gegner'] );
		if ( isset( $k['orte'][ $stadt ] ) ) {
			$aus[] = array( 'wett' => $wett, 'stadt' => $stadt, 'km' => hypot( $k['orte'][ $stadt ][0], $k['orte'][ $stadt ][1] ), 'neutral' => 2 === $s['heim'] ) + $s + array( 'lang' => false, 'elfer' => null, 'runde' => '' );
		}
	};
	foreach ( dct_trainer_spiele() as $s ) {
		if ( ! $s['heim'] ) {
			$dazu( $s, 2 === $s['liga'] ? 1 : 0 );
		}
	}
	foreach ( dct_pokal() as $s ) {
		if ( 1 !== $s['heim'] ) {
			$dazu( $s, 'DFB-Pokal' === $s['wett'] ? 2 : 3, $s['ort'] );
		}
	}
	usort( $aus, fn( $a, $b ) => $a['datum'] <=> $b['datum'] );
	return $aus;
}

function dct_reise_km( $reisen ) {
	return 2 * array_sum( array_column( $reisen, 'km' ) );
}

/**
 * Jede Stadt mit allen Spielen dort, die meistbesuchte zuerst.
 */
function dct_reise_orte( $reisen = null ) {
	$k   = dct_karte();
	$aus = array();
	foreach ( $reisen ?? dct_reisen() as $s ) {
		$aus[ $s['stadt'] ]['spiele'][] = $s;
	}
	foreach ( $aus as $stadt => &$o ) {
		$o += array( 'stadt' => $stadt, 'x' => $k['orte'][ $stadt ][0], 'y' => $k['orte'][ $stadt ][1], 'inland' => (bool) $k['orte'][ $stadt ][2], 'km' => $o['spiele'][0]['km'], 'bilanz' => dct_bilanz( $o['spiele'] ) );
	}
	unset( $o );
	uasort( $aus, fn( $a, $b ) => count( $b['spiele'] ) <=> count( $a['spiele'] ) );
	return $aus;
}

/**
 * Wie weit das alles zusammen ist, gemessen am Weg zum Mond.
 */
function dct_reise_fazit( $km ) {
	$teil = $km / DCT_MOND / 2;
	return $teil >= 1 ? 'Einmal zum Mond und zurück, und noch weiter' : ( $teil > .85 ? 'Einmal zum Mond und fast wieder zurück' : 'Einmal zum Mond und schon auf dem Rückweg' );
}

function dct_reise_punkte( $spiele ) {
	return $spiele ? array_sum( array_map( fn( $s ) => $s['tore'] > $s['gegen'] ? 3 : (int) ( $s['tore'] === $s['gegen'] ), $spiele ) ) / count( $spiele ) : 0;
}

function dct_reise_liga() {
	return array_values( array_filter( dct_reisen(), fn( $s ) => $s['wett'] < 2 ) );
}

/**
 * Punkte je Auswärtsspiel in der Liga nach Entfernung: Name, Spiele, Punkte.
 */
function dct_reise_stufen() {
	$aus = array();
	$ab  = 0;
	foreach ( array( 'bis 70 km' => 70, '70 bis 250 km' => 250, '250 bis 350 km' => 350, '350 bis 450 km' => 450, 'über 450 km' => INF ) as $name => $bis ) {
		$l     = array_filter( dct_reise_liga(), fn( $s ) => $s['km'] >= $ab && $s['km'] < $bis );
		$aus[] = array( $name, count( $l ), dct_reise_punkte( $l ) );
		$ab    = $bis;
	}
	return $aus;
}

/**
 * Städte mit mindestens zehn Ligaspielen, die mit den meisten Punkten zuerst.
 */
function dct_reise_rang() {
	$orte = array_filter( dct_reise_orte( dct_reise_liga() ), fn( $o ) => count( $o['spiele'] ) >= 10 );
	foreach ( $orte as &$o ) {
		$o['punkte'] = dct_reise_punkte( $o['spiele'] );
	}
	unset( $o );
	uasort( $orte, fn( $a, $b ) => $b['punkte'] <=> $a['punkte'] );
	return array_values( $orte );
}

function dct_reise_rang_satz( $rang ) {
	$oben  = $rang[0];
	$unten = end( $rang );
	$n     = count( $unten['spiele'] );
	return 'In ' . $oben['stadt'] . ' holte Gladbach im Schnitt ' . number_format( $oben['punkte'], 1, ',', '' ) . ' Punkte, in ' . $unten['stadt'] . ( $unten['bilanz'][0] ? ' gewann es nur ' . dct_zahlwort( $unten['bilanz'][0] ) . ' von ' . dct_zahlwort( $n ) . ' Ligaspielen' : ' gelang in ' . dct_zahlwort( $n ) . ' Ligaspielen kein Sieg' );
}

/**
 * Die weitesten Reisen, je Stadt mit allen Spielen dort.
 */
function dct_reise_weiteste( $anzahl = 8 ) {
	$orte = dct_reise_orte();
	uasort( $orte, fn( $a, $b ) => $b['km'] <=> $a['km'] );
	return array_slice( array_values( $orte ), 0, $anzahl );
}

/**
 * Bilder ohne JavaScript, für „Stöbern“ und zum Teilen: Umriss, Strahlen und Orte in Deutschland.
 */
function dct_reise_svg( $klasse = 'reise__svg' ) {
	$f    = fn( $z ) => rtrim( rtrim( number_format( $z, 1, '.', '' ), '0' ), '.' );
	$land = '';
	foreach ( dct_karte()['land']['DE'] ?? array() as $r ) {
		$land .= 'M' . $r[0] . ' ' . $r[1] . 'l' . implode( ' ', array_slice( $r, 2 ) ) . 'z';
	}
	$linien = '';
	$punkte = array( 's' => '', 'u' => '', 'n' => '' );
	foreach ( dct_reise_orte() as $o ) {
		if ( ! $o['inland'] ) {
			continue;
		}
		$linien .= 'M0 0L' . $f( $o['x'] ) . ' ' . $f( $o['y'] );
		$r       = 3 + 1.9 * sqrt( count( $o['spiele'] ) );
		$art     = $o['bilanz'][0] > $o['bilanz'][2] ? 's' : ( $o['bilanz'][0] === $o['bilanz'][2] ? 'u' : 'n' );
		$punkte[ $art ] .= 'M' . $f( $o['x'] - $r ) . ' ' . $f( $o['y'] ) . 'a' . $f( $r ) . ' ' . $f( $r ) . ' 0 1 0 ' . $f( 2 * $r ) . ' 0a' . $f( $r ) . ' ' . $f( $r ) . ' 0 1 0 ' . $f( -2 * $r ) . ' 0';
	}
	$html = '<path class="reise__land" d="' . $land . '"/><path class="reise__strahlen" d="' . $linien . '"/>';
	foreach ( $punkte as $art => $d ) {
		$html .= '<path class="ist-' . $art . '" d="' . $d . '"/>';
	}
	return '<svg class="' . esc_attr( $klasse ) . '" viewBox="-60 -440 680 880" aria-hidden="true">' . $html . '<circle class="reise__daheim" r="7"/></svg>';
}

/**
 * Zu jeder Stadt das Foto des Stadions, in dem Gladbach dort zuletzt spielte: Stadt => Kürzel im Fotolager. Gibt es davon keins, zählt das Stadion davor
 * oder ein Foto aus einem Spiel dort.
 * Am liebsten ein Foto mit Gladbach, sonst das neueste. Luftbilder, kleine und hohe Fotos kommen nur, wenn es nichts Besseres gibt.
 */
function dct_reise_fotos() {
	$je  = array();
	$tag = array();
	foreach ( dct_lager() as $k => $f ) {
		if ( $f['wir'] && 'spiel' === $f['art'] && $f['b'] > $f['h'] ) {
			$tag[ (int) str_replace( '-', '', $f['tag'] ) ] ??= $k;
		}
		if ( $f['wo'] && 'spieler' !== $f['art'] ) {
			$je[ $f['wo'] ][ $k ] = $f['jahr'] + ( $f['wir'] ? 30 : 0 ) - ( str_contains( $k, '-luft' ) ? 60 : 0 ) - ( $f['b'] < 900 ? 40 : 0 ) - ( $f['h'] > $f['b'] ? 90 : 0 );
		}
	}
	$aus = isset( $je['olympia-berlin'] ) ? array( 'Berlin' => 'olympia-berlin-2020' ) : array(); // In Berlin spielte Gladbach meistens im Olympiastadion, auch das Pokalfinale 1995.
	foreach ( array_reverse( $je ? dct_reisen() : array() ) as $s ) {
		if ( isset( $aus[ $s['stadt'] ] ) ) {
			continue;
		}
		$am   = dct_tag( $s['datum'] );
		$wer  = dct_archiv_verein( $s['gegner'] ) ?: $s['gegner'];
		$dort = array_filter( dct_lager_stadien()[ $wer ] ?? array(), fn( $o ) => ( $o[1] > 9999 ? $am : intdiv( $am, 10000 ) ) >= $o[1] && ( $o[2] > 9999 ? $am : intdiv( $am, 10000 ) ) <= $o[2] );
		$wo   = dct_lager_stadien()['neutral'][ $am ] ?? ( $s['neutral'] ? '' : ( reset( $dort )[0] ?? '' ) );
		$wahl = array_diff_key( $je[ $wo ] ?? array(), array( DCT_DUELL_UNPASSEND[ $wer ] ?? '' => 1 ) );
		if ( $wahl ) {
			arsort( $wahl );
			$aus[ $s['stadt'] ] = (string) array_key_first( $wahl );
		} elseif ( isset( $tag[ $am ] ) ) {
			$aus[ $s['stadt'] ] = (string) $tag[ $am ];
		}
	}
	return $aus;
}

/** Für das Skript: Stadt => array( Adresse klein, Adresse groß, was man sieht, Unterschrift als HTML ). */
function dct_reise_bilder() {
	return array_map( function ( $k ) {
		$f = dct_lager()[ $k ];
		return array( dct_lager_url( $f, '640' ), $f['b'] > 700 ? dct_lager_url( $f, '1280' ) : '', $f['a'], dct_unterschrift( $k ) );
	}, dct_reise_fotos() );
}

/**
 * Für das Skript: Städte (Name, x, y, Inland), Vereine (Name, Adresse) und Reisen
 * (Saison, Tag, Stadt, Gegner, Tore, Gegentore, Wettbewerb, neutral, Elfmeterschießen).
 */
function dct_reise_daten() {
	$orte    = array();
	$gegner  = array();
	$nr      = function ( &$liste, $schluessel, $wert ) {
		$liste[ $schluessel ] ??= array( count( $liste ), $wert );
		return $liste[ $schluessel ][0];
	};
	$k       = dct_karte();
	$reisen  = array();
	foreach ( dct_reisen() as $s ) {
		$reisen[] = array(
			$s['saison'],
			(int) gmdate( $s['sicher'] ? 'Ymd' : 'Ym', $s['datum'] ),
			$nr( $orte, $s['stadt'], array( $s['stadt'], ...$k['orte'][ $s['stadt'] ] ) ),
			$nr( $gegner, $s['gegner'], array( $s['gegner'], $s['wett'] < 3 ? wp_make_link_relative( dct_duell_url( $s['gegner'] ) ) : '' ) ),
			$s['tore'],
			$s['gegen'],
			$s['wett'],
			$s['neutral'] ? 1 : 0,
			$s['elfer'] ? $s['elfer'][0] . ':' . $s['elfer'][1] : 0,
		);
	}
	return array( 'orte' => array_column( $orte, 1 ), 'gegner' => array_column( $gegner, 1 ), 'reisen' => $reisen, 'bilder' => (object) dct_reise_bilder() );
}

function dct_auswaerts_seite() {
	static $s = null;
	$s      ??= dct_seite_url( 'auswaerts' );
	return $s;
}
