<?php
/**
 * Seite „Gladbacher bei WM und EM“: wer während eines Turniers in Gladbach unter Vertrag stand und mitfuhr.
 * Die Kader stehen in daten/turniere.json, gebaut von werkzeuge/turniere.py aus den Kaderlisten bei Wikipedia.
 */
defined( 'ABSPATH' ) || exit;

/** Alle Turniere ab dem ersten mit einem Gladbacher, das älteste zuerst. leute und auch sind Listen aus array( Kennung, Land oder Verein ). */
function dct_turniere() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus  = array();
	$orte = array(
		'wm1962' => 'in Chile',
		'em1964' => 'in Spanien',
		'wm1966' => 'in England',
		'em1968' => 'in Italien',
		'wm1970' => 'in Mexiko',
		'em1972' => 'in Belgien',
		'wm1974' => 'in Deutschland',
		'em1976' => 'in Jugoslawien',
		'wm1978' => 'in Argentinien',
		'em1980' => 'in Italien',
		'wm1982' => 'in Spanien',
		'em1984' => 'in Frankreich',
		'wm1986' => 'in Mexiko',
		'em1988' => 'in Deutschland',
		'wm1990' => 'in Italien',
		'em1992' => 'in Schweden',
		'wm1994' => 'in den USA',
		'em1996' => 'in England',
		'wm1998' => 'in Frankreich',
		'em2000' => 'in Belgien und den Niederlanden',
		'wm2002' => 'in Japan und Südkorea',
		'em2004' => 'in Portugal',
		'wm2006' => 'in Deutschland',
		'em2008' => 'in Österreich und der Schweiz',
		'wm2010' => 'in Südafrika',
		'em2012' => 'in Polen und der Ukraine',
		'wm2014' => 'in Brasilien',
		'em2016' => 'in Frankreich',
		'wm2018' => 'in Russland',
		'em2020' => 'in elf Ländern, ein Jahr später als geplant',
		'wm2022' => 'in Katar',
		'em2024' => 'in Deutschland',
		'wm2026' => 'in den USA, Kanada und Mexiko',
	);
	$roh  = json_decode( (string) file_get_contents( get_theme_file_path( 'daten/turniere.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Datei im Theme
	foreach ( (array) ( $roh['turniere'] ?? array() ) as list( $k, $da, $auch ) ) {
		if ( ! $aus && ! $da ) {
			// Was vor dem ersten Gladbacher liegt, zählt nur für die Liste der Titelträger.
			continue;
		}
		$aus[ $k ] = array(
			'k'      => $k,
			'art'    => 'wm' === substr( $k, 0, 2 ) ? 'WM' : 'EM',
			'jahr'   => 'em2020' === $k ? 2021 : (int) substr( $k, 2 ),
			'ort'    => $orte[ $k ] ?? '',
			'sieger' => $roh['sieger'][ $k ],
			'leute'  => array_values( array_filter( $da, fn( $x ) => isset( dct_gladbacher()[ $x[0] ] ) ) ),
			'titel'  => (bool) array_filter( $da, fn( $x ) => $roh['sieger'][ $k ] === $x[1] ),
			'auch'   => $auch,
		);
	}
	return $aus;
}

/** Wer den Titel gewann, als er noch nicht oder nicht mehr in Gladbach spielte: array( Turnier, Jahr, Kennung, Verein ). */
function dct_turniere_auch() {
	$roh = json_decode( (string) file_get_contents( get_theme_file_path( 'daten/turniere.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Datei im Theme
	$aus = array();
	foreach ( (array) ( $roh['turniere'] ?? array() ) as list( $k, , $auch ) ) {
		foreach ( $auch as $x ) {
			if ( isset( dct_gladbacher()[ $x[0] ] ) ) {
				$aus[] = array( 'wm' === substr( $k, 0, 2 ) ? 'WM' : 'EM', (int) substr( $k, 2 ), $x[0], $x[1] );
			}
		}
	}
	return $aus;
}

/** Wie viele Gladbacher bei diesem Turnier den Titel holten. */
function dct_turnier_gold( $t ) {
	return count( array_filter( $t['leute'], fn( $x ) => $t['sieger'] === $x[1] ) );
}

/** Der Satz zu einem Turnier, wo es etwas zu erzählen gibt. */
function dct_turnier_satz( $k ) {
	$alle = array(
		'wm1962' => 'Der erste Gladbacher bei einer WM. Noch im selben Sommer wechselte er zum FC Modena nach Italien.',
		'wm1970' => 'Deutschland wurde Dritter.',
		'em1972' => 'Netzer, Wimmer und Heynckes spielten im Finale gegen die Sowjetunion. Das 2:0 schoss Wimmer, am Ende stand es 3:0.',
		'wm1974' => 'Vogts und Bonhof standen im Finale gegen die Niederlande in der Elf. Vogts bewachte Johan Cruyff, Bonhof bereitete das Siegtor zum 2:1 vor.',
		'em1976' => 'Erst im Elfmeterschießen verlor Deutschland das Finale gegen die Tschechoslowakei.',
		'em1980' => 'Matthäus machte gegen die Niederlande sein erstes Länderspiel, Del’Haye gegen Griechenland sein letztes.',
		'wm1982' => 'Deutschland verlor das Finale gegen Italien. Hannes lief sich in fast jedem Spiel warm und kam nie rein.',
		'wm1986' => 'Rahn fuhr nach langer Verletzung mit und spielte keine Minute.',
		'em1992' => 'Schweden war Gastgeber und kam bis ins Halbfinale.',
		'wm1994' => 'Schweden wurde Dritter, Dahlin schoss vier Tore.',
		'em2004' => 'Gegen Kroatien rollte ein Ball auf das leere Tor zu. Stiel legte sich davor ins Gras und stoppte ihn mit der Stirn.',
		'wm2006' => 'Deutschland wurde Dritter. Gegen Polen traf Neuville in der Nachspielzeit zum 1:0.',
		'em2008' => 'Neuville kam einmal zum Einsatz, beim 1:0 gegen Österreich. Deutschland verlor das Finale gegen Spanien.',
		'wm2010' => 'Algerien und die USA waren in derselben Gruppe. Die USA gewannen das Spiel 1:0.',
		'em2012' => 'Im Viertelfinale traf Reus beim 4:2 gegen Griechenland. Sein Wechsel nach Dortmund stand da seit Januar fest.',
		'wm2014' => 'Kramer stand im Finale in der Elf. Nach einer halben Stunde musste er mit einer Gehirnerschütterung raus.',
		'wm2018' => 'Beim 2:2 gegen Costa Rica schoss Drmić ein Tor für die Schweiz. In der Nachspielzeit prallte ein Elfmeter von der Latte an Sommers Rücken und von dort ins Netz.',
		'em2020' => 'Im Achtelfinale trafen sich zwei Kollegen im Elfmeterschießen. Thuram verwandelte für Frankreich, dann hielt Sommer den Schuss von Kylian Mbappé, und die Schweiz war weiter.',
		'wm2022' => 'Itakura schlug den Pass zu Japans Siegtor gegen Deutschland. Im Finale bereitete Thuram das 2:2 von Kylian Mbappé vor, Frankreich verlor im Elfmeterschießen.',
	);
	return $alle[ $k ] ?? '';
}

/** Das Bild im Kopf: je Turnier eine Säule, jedes Kästchen ist ein Spieler, grün mit dem Titel. */
function dct_turniere_bild_html() {
	$html = '';
	$hoch = max( 1, ...array_map( fn( $t ) => count( $t['leute'] ), array_values( dct_turniere() ) ) );
	foreach ( dct_turniere() as $t ) {
		$html .= '<li class="ist-' . strtolower( $t['art'] ) . '"><span>' . str_repeat( '<i></i>', count( $t['leute'] ) - dct_turnier_gold( $t ) ) . str_repeat( '<i class="ist-titel"></i>', dct_turnier_gold( $t ) ) . '</span>' . ( 0 === (int) substr( $t['k'], 2 ) % 10 ? '<b>' . (int) substr( $t['k'], 2 ) . '</b>' : '' ) . '</li>';
	}
	return '<div class="turnier__bild" style="--hoch:' . (int) $hoch . ';--viele:' . count( dct_turniere() ) . '" aria-hidden="true"><ol>' . $html . '</ol><ul><li class="ist-wm"><i></i>WM</li><li class="ist-em"><i></i>EM</li><li><i class="ist-titel"></i>mit dem Titel</li></ul></div>';
}

/** Dasselbe Bild klein für die Kachel im Archiv: erst die Spieler mit Titel, dann alle anderen. */
function dct_turniere_silhouette() {
	$pfad = array( '', '' );
	$hoch = 0;
	$x    = 0;
	foreach ( dct_turniere() as $t ) {
		$hoch = max( $hoch, count( $t['leute'] ) );
		for ( $n = 1; $n <= count( $t['leute'] ); $n++ ) {
			$pfad[ $n <= dct_turnier_gold( $t ) ? 0 : 1 ] .= 'M' . ( $x * 10 ) . ' ' . ( -10 * $n ) . 'h8v8h-8z';
		}
		++$x;
	}
	return $x ? '<svg class="silhouette turnier__klein" viewBox="0 ' . ( -10 * $hoch ) . ' ' . ( 10 * $x - 2 ) . ' ' . ( 10 * $hoch - 2 ) . '" preserveAspectRatio="xMidYMax meet" aria-hidden="true" focusable="false"><path class="ist-da" d="' . $pfad[0] . '"/><path d="' . $pfad[1] . '"/></svg>' : '';
}

/** Ein Spieler mit Gesicht und Land. */
function dct_turnier_spieler( $x ) {
	$e = dct_gladbacher()[ $x[0] ];
	$g = dct_lager_gesicht( $x[0] );
	return '<li>' . ( $g ? $g : '<span class="turnier__ohne" aria-hidden="true">' . esc_html( mb_substr( dct_gladbacher_nach( $e ), 0, 1 ) ) . '</span>' ) . '<p>' . dct_gladbacher_link( $e ) . ' <small>' . esc_html( str_replace( 'Tschechoslowakei', "Tschecho\u{ad}slowakei", $x[1] ) ) . '</small></p></li>';
}

/** Die Liste aller Turniere. Folgen ohne Gladbacher stehen zusammen in einer Zeile. */
function dct_turniere_html() {
	$html = '';
	$leer = array();
	$weg  = function () use ( &$leer, &$html ) {
		$html .= $leer ? '<li class="turnier__leer"><p>' . esc_html( dct_aufzaehlung( $leer ) . ': kein Gladbacher dabei.' ) . '</p></li>' : '';
		$leer  = array();
	};
	foreach ( dct_turniere() as $t ) {
		if ( ! $t['leute'] ) {
			$leer[] = $t['art'] . "\u{a0}" . $t['jahr'];
			continue;
		}
		$weg();
		$satz  = dct_turnier_satz( $t['k'] );
		$html .= '<li id="' . esc_attr( $t['k'] ) . '"' . ( $t['titel'] ? ' class="ist-titel"' : '' ) . '><div class="turnier__wann"><h3><span>' . esc_html( $t['art'] ) . '</span> ' . (int) $t['jahr'] . '</h3><p>' . esc_html( $t['ort'] ) . '</p>'
			. ( $t['titel'] ? '<p class="turnier__titel">' . 'Titel für ' . esc_html( $t['sieger'] ) . '</p>' : '' ) . '</div><div class="turnier__wer"><ul>' . implode( '', array_map( 'dct_turnier_spieler', $t['leute'] ) ) . '</ul>'
			. ( $satz ? '<p class="turnier__satz">' . esc_html( $satz ) . '</p>' : '' ) . '</div></li>';
	}
	$weg();
	return '<ol class="turnier__liste">' . $html . '</ol>';
}

/** Wie oft jeder mitfuhr, die meisten zuerst: Kennung => Liste aus „WM 1974“. */
function dct_turniere_wer() {
	$aus = array();
	foreach ( dct_turniere() as $t ) {
		foreach ( $t['leute'] as $x ) {
			$aus[ $x[0] ][] = $t['art'] . "\u{a0}" . $t['jahr'];
		}
	}
	uasort( $aus, fn( $a, $b ) => count( $b ) <=> count( $a ) );
	return $aus;
}

/** Wie viele verschiedene Spieler für jedes Land fuhren: Land => Liste der Kennungen, die meisten zuerst. */
function dct_turniere_laender() {
	$aus = array();
	foreach ( dct_turniere() as $t ) {
		foreach ( $t['leute'] as $x ) {
			// Wer noch einmal mitfuhr, rückt ans Ende. So stehen die zuletzt Mitgefahrenen hinten.
			unset( $aus[ $x[1] ][ $x[0] ] );
			$aus[ $x[1] ][ $x[0] ] = $x[0];
		}
	}
	uksort( $aus, fn( $a, $b ) => count( $aus[ $b ] ) <=> count( $aus[ $a ] ) ?: strcmp( remove_accents( $a ), remove_accents( $b ) ) ); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- bei Gleichstand nach dem Alphabet
	return array_map( 'array_values', $aus );
}
