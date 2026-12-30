<?php
/**
 * Suche: über den Beiträgen stehen die passenden Seiten zum Nachschlagen, also Gegner, Spielzeit, Trainer,
 * Ergebnis, Begriff oder Werkzeug.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Bis zu acht Treffer: array( Art, Titel, Text, Adresse ).
 */
function dct_suche_treffer( $frage ) {
	$q = dct_duell_kurz( mb_substr( $frage, 0, 80 ) );
	if ( strlen( $q ) < 2 ) {
		return array();
	}
	// Ganze Wörter vergleichen: „hsv“ trifft den HSV, „ulm“ nicht „Kulmbach“. Ab vier Buchstaben reicht der Anfang.
	$hat = fn( $wort ) => str_contains( "-$q-", "-$wort-" ) || ( strlen( $q ) > 3 && str_starts_with( $wort, $q ) );
	$aus = array_merge( dct_suche_gegner( $q, $hat ), dct_suche_spielzeiten( $frage ), dct_suche_trainer( $hat ), dct_suche_ergebnis( $frage ), dct_suche_begriffe( $hat ), dct_suche_werkzeuge( $q ) );
	return array_slice( array_filter( $aus, fn( $t ) => $t[3] ), 0, 8 );
}

function dct_suche_gegner( $q, $hat ) {
	if ( ! dct_duelle_seite() ) {
		return array();
	}
	$namen = array(
		'bvb' => 'Dortmund', 'effzeh' => 'Köln', 'derby' => 'Köln', 's04' => 'Schalke', 'vfb' => 'Stuttgart', 'werder' => 'Bremen', 'eintracht-frankfurt' => 'Frankfurt', 'sge' => 'Frankfurt', 'hamburg' => 'HSV', 'hamburger-sv' => 'HSV',
		'bayer' => 'Leverkusen', 'fcb' => 'Bayern', 'fc-bayern' => 'Bayern', 'bayern-muenchen' => 'Bayern', 'rb' => 'Leipzig', 'rbl' => 'Leipzig', 'tsg' => 'Hoffenheim', 'fck' => 'Kaiserslautern', 'msv' => 'Duisburg', 'meiderich' => 'Duisburg', 'meidericher' => 'Duisburg',
		'union' => 'Union Berlin', 'arminia' => 'Bielefeld', 'club' => 'Nürnberg', 'fcn' => 'Nürnberg', 'ksc' => 'Karlsruhe', 'vfl-wolfsburg' => 'Wolfsburg', 'fca' => 'Augsburg', 'fsv' => 'Mainz', 'sechzig' => '1860 München', 'loewen' => '1860 München', 'alemannia' => 'Aachen', 'rwe' => 'Essen', 'kickers' => 'Offenbach', 'waldhof' => 'Mannheim', 'hansa' => 'Rostock', 'tebe' => 'Tennis Borussia Berlin',
	);
	$vereine = dct_duell_vereine();
	$wahl    = array();
	foreach ( array_keys( $vereine ) as $name ) {
		if ( $hat( dct_duell_kurz( (string) $name ) ) ) {
			$wahl[ $name ] = true;
		}
	}
	foreach ( $namen as $kurz => $name ) {
		if ( str_contains( "-$q-", "-$kurz-" ) && isset( $vereine[ $name ] ) ) {
			$wahl[ $name ] = true;
		}
	}
	// „Union Berlin“ und „Hertha“ enthalten sonst auch kürzere Namen: Der längere gewinnt.
	$wahl = array_filter( array_map( 'strval', array_keys( $wahl ) ), fn( $n ) => ! array_filter( array_keys( $wahl ), fn( $m ) => $m !== $n && str_contains( '-' . dct_duell_kurz( (string) $m ) . '-', '-' . dct_duell_kurz( $n ) . '-' ) && str_contains( "-$q-", '-' . dct_duell_kurz( (string) $m ) . '-' ) ) );
	return array_map( function ( $name ) use ( $vereine ) {
		$b = dct_bilanz( $vereine[ $name ] );
		return array( 'Gegner', 'Gladbach gegen ' . dct_gegner_den( $name ), dct_menge( $b[0], 'Sieg', 'Siege' ) . ' in ' . dct_menge( count( $vereine[ $name ] ), 'Ligaspiel', 'Ligaspielen' ), dct_duell_url( $name ) );
	}, array_slice( array_values( $wahl ), 0, 3 ) );
}

/**
 * „1970/71“ und „70/71“ meinen eine Spielzeit, „1971“ beide, die in das Jahr fallen.
 */
function dct_suche_spielzeiten( $frage ) {
	$jahre = array();
	if ( preg_match( '~(?<!\d)((?:19|20)?\d\d)\s*[/–-]\s*((?:19|20)?\d\d)(?!\d)~u', $frage, $t ) ) {
		$j     = (int) $t[1] < 100 ? (int) $t[1] + ( (int) $t[1] > 60 ? 1900 : 2000 ) : (int) $t[1];
		$jahre = ( $j + 1 ) % 100 === (int) $t[2] % 100 ? array( $j ) : array();
	} elseif ( preg_match( '~(?<!\d)((?:19|20)\d\d)(?!\d)~', $frage, $t ) ) {
		$jahre = array( (int) $t[1] - 1, (int) $t[1] );
	}
	$aus = array();
	foreach ( $jahre as $j ) {
		$z = dct_spielzeit_url( $j ) ? dct_spielzeit( $j ) : null;
		if ( $z ) {
			$aus[] = array( 'Spielzeit', dct_zeit_name( $j ), ucfirst( dct_spielzeit_rang( $z ) ), dct_spielzeit_url( $j ) );
		}
	}
	return $aus;
}

function dct_suche_trainer( $hat ) {
	$seite = get_page_by_path( 'trainer' );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) ) {
		return array();
	}
	$treffer = array_keys( array_filter( dct_trainer_liste(), fn( $t ) => $hat( dct_duell_kurz( $t[1] ) ) || $hat( dct_duell_kurz( $t[0] ) ) ) );
	return $treffer ? array_slice( array_map( fn( $a ) => array( 'Trainer', $a['name'], ucfirst( $a['zeit'] ) . ', ' . dct_menge( count( $a['spiele'] ), 'Ligaspiel', 'Ligaspiele' ), get_permalink( $seite ) . '#t-' . $a['nr'] ), array_values( array_filter( dct_trainer_amtszeiten(), fn( $a ) => in_array( $a['nr'], $treffer, true ) ) ) ), 0, 3 ) : array();
}

function dct_suche_ergebnis( $frage ) {
	$seite = get_page_by_path( 'spielarchiv' );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) || ! preg_match( '~(?<!\d)(\d\d?):(\d\d?)(?!\d)~', $frage, $t ) ) {
		return array();
	}
	$n = count( array_filter( dct_alle_spiele(), fn( $s ) => $s['tore'] === (int) $t[1] && $s['gegen'] === (int) $t[2] ) );
	return $n ? array( array( 'Ergebnis', 'Jedes ' . (int) $t[1] . ':' . (int) $t[2], ( 1 === $n ? 'Einmal' : $n . "\u{a0}Mal" ) . ' in der Liga seit 1965', get_permalink( $seite ) . '#ergebnis=' . (int) $t[1] . '-' . (int) $t[2] ) ) : array();
}

function dct_suche_begriffe( $hat ) {
	$aus = array();
	foreach ( dct_begriffe() as $b ) {
		if ( array_filter( $b['worte'], fn( $w ) => $hat( dct_duell_kurz( $w ) ) ) ) {
			$aus[] = array( 'Begriff', end( $b['worte'] ), 'Kurz erklärt', get_permalink( get_page_by_path( 'begriffe' ) ) . '#' . $b['id'] );
		}
	}
	return array_slice( $aus, 0, 2 );
}

function dct_suche_werkzeuge( $q ) {
	$aus = array();
	foreach ( dct_werkzeuge() as $w ) {
		if ( array_filter( explode( ' ', $w['worte'] ), fn( $wort ) => str_contains( "-$q", "-$wort" ) ) ) {
			$aus[] = array( 'Seite', $w['name'], $w['text'], $w['url'] );
		}
	}
	return array_slice( $aus, 0, 3 );
}

/**
 * Die Treffer als Liste über den Beiträgen.
 */
function dct_suche_kasten( $treffer ) {
	$html = '';
	foreach ( $treffer as $t ) {
		$html .= '<li><a href="' . esc_url( $t[3] ) . '"><small>' . esc_html( $t[0] ) . '</small><b>' . esc_html( $t[1] ) . '</b><span>' . esc_html( $t[2] ) . '</span></a></li>';
	}
	return $html ? '<section class="treffer" aria-label="Zum Nachschlagen"><ul>' . $html . '</ul></section>' : '';
}
