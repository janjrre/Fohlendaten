<?php
/**
 * Kleine Zeichnungen zu den Fachbegriffen, auf der Seite „Begriffe“ und in den Karten beim Antippen.
 *
 * Alle 240 mal 150 Einheiten groß. Auf dem Spielfeld sind drei Einheiten ein Meter, Grün ist immer Gladbach.
 * Die Zeichnungen wiederholen nur, was im Text steht. Für Vorleseprogramme sind sie deshalb still.
 */
defined( 'ABSPATH' ) || exit;

/** Punkte: array( x, y, r ) je Punkt. */
function dct_bb_punkte( $liste, $klasse ) {
	return '<path class="' . $klasse . '" d="' . implode( '', array_map( fn( $p ) => 'M' . round( $p[0] - $p[2], 2 ) . ' ' . $p[1] . 'a' . $p[2] . ' ' . $p[2] . ' 0 1 0 ' . 2 * $p[2] . ' 0a' . $p[2] . ' ' . $p[2] . ' 0 1 0 ' . -2 * $p[2] . ' 0', $liste ) ) . '"/>';
}

/** Ein Pfeil von A nach B, $bogen schiebt die Mitte zur Seite. */
function dct_bb_pfeil( $x1, $y1, $x2, $y2, $klasse = 'ist-weg', $bogen = 0 ) {
	$lang = hypot( $x2 - $x1, $y2 - $y1 );
	$mx   = ( $x1 + $x2 ) / 2 - ( $y2 - $y1 ) / $lang * $bogen;
	$my   = ( $y1 + $y2 ) / 2 + ( $x2 - $x1 ) / $lang * $bogen;
	$w    = atan2( $y2 - $my, $x2 - $mx );
	$ende = fn( $d ) => round( $x2 - 8 * cos( $w + $d ), 1 ) . ' ' . round( $y2 - 8 * sin( $w + $d ), 1 );
	return '<path class="' . $klasse . '" d="M' . $x1 . ' ' . $y1 . 'Q' . round( $mx, 1 ) . ' ' . round( $my, 1 ) . ' ' . $x2 . ' ' . $y2 . '"/><path class="' . $klasse . ' ist-spitze" d="M' . $ende( .5 ) . 'L' . $x2 . ' ' . $y2 . 'L' . $ende( -.5 ) . '"/>';
}

function dct_bb_text( $x, $y, $text, $klasse = '' ) {
	return '<text x="' . $x . '" y="' . $y . '"' . ( $klasse ? ' class="' . $klasse . '"' : '' ) . '>' . esc_html( $text ) . '</text>';
}

/** Eine Spielhälfte mit dem Tor oben. */
function dct_bb_haelfte() {
	return '<path class="ist-feld" d="M18 150V14H222V150M59.5 14V63.5H180.5V14M92.5 14V30.5H147.5V14M98 63.5A27.5 27.5 0 0 0 142 63.5"/><path class="ist-tor" d="M109 14V7H131V14"/>' . dct_bb_punkte( array( array( 120, 47, 1.6 ) ), 'ist-marke' );
}

/**
 * Die Zeichnung zu einem Eintrag, leer, wenn es keine gibt. $id ist der Anker, etwa „b-xg“.
 */
function dct_begriff_bild( $id ) {
	$feld = dct_bb_haelfte();
	// Je nach Sprache der Website wird aus „ä“ in der Adresse „ae“ oder „a“ und aus „ß“ „ss“ oder „s“.
	switch ( strtr( substr( $id, 2 ), array( 'ae' => 'a', 'ss' => 's' ) ) ) {
		case 'xg':
			// Die Fläche der Punkte entspricht dem Wert, der Fernschuss kommt aus 25 Metern.
			$svg = $feld . dct_bb_punkte( array( array( 120, 47, 17.9 ), array( 160, 77.4, 3.5 ) ), 'ist-gruen' ) . dct_bb_text( 120, 53, '0,8', 'ist-zahl ist-weiss' ) . dct_bb_text( 169, 83, '0,03', 'ist-zahl ist-links' );
			break;
		case 'xga':
			$svg = str_replace( 'ist-tor', 'ist-tor ist-unser', $feld ) . dct_bb_punkte( array( array( 126, 33, 14 ), array( 97, 49, 9 ), array( 149, 56, 7.5 ), array( 84, 77, 5 ), array( 130, 84, 4.5 ), array( 172, 91, 3.5 ), array( 108, 104, 3.5 ), array( 61, 66, 3.5 ) ), 'ist-schwarz' );
			break;
		case 'xgot':
			$netz = '';
			for ( $x = 40; $x < 210; $x += 15 ) {
				$netz .= 'M' . $x . ' 32V104';
			}
			for ( $y = 44; $y < 104; $y += 12 ) {
				$netz .= 'M25 ' . $y . 'H215';
			}
			$svg = '<path class="ist-netz" d="' . $netz . '"/><path class="ist-pfosten" d="M25 106V32H215V106"/><path class="ist-feld" d="M8 106H232"/>'
				. '<path class="ist-schwarz" d="M107 106V74q0-7 7-7h12q7 0 7 7V106h-10V88h-6v18z"/>' . dct_bb_punkte( array( array( 120, 56, 8 ) ), 'ist-schwarz' )
				. dct_bb_punkte( array( array( 203, 44, 8 ) ), 'ist-gruen' ) . dct_bb_punkte( array( array( 120, 80, 8 ) ), 'ist-ball' )
				. dct_bb_text( 218, 132, 'hoher Wert', 'ist-rechts' ) . dct_bb_text( 22, 132, 'niedriger Wert', 'ist-links' );
			break;
		case 'groschance':
			$svg = '<path class="ist-feld" d="M0 24H240M10 24V123H230V24M65 24V57H175V24"/><path class="ist-tor" d="M98 24V10H142V24"/><path class="ist-winkel" d="M120 88L98 24H142z"/>'
				. dct_bb_punkte( array( array( 131, 38, 7 ), array( 78, 122, 7 ), array( 166, 131, 7 ) ), 'ist-schwarz' ) . dct_bb_punkte( array( array( 120, 95, 8 ) ), 'ist-gruen' ) . dct_bb_punkte( array( array( 120, 81, 3.5 ) ), 'ist-ball' );
			break;
		case 'erwartete-punkte':
			// 60 Prozent Sieg und 20 Prozent Unentschieden ergeben 0,6 mal 3 plus 0,2, also 2,0 Punkte.
			$svg = '<path class="ist-gruen" d="M20 26h118v36H20z"/><path class="ist-remis" d="M141 26h37v36h-37z"/><path class="ist-schwarz" d="M181 26h39v36h-39z"/>'
				. dct_bb_text( 79, 51, 'S', 'ist-zahl ist-weiss' ) . dct_bb_text( 159.5, 51, 'U', 'ist-zahl' ) . dct_bb_text( 200.5, 51, 'N', 'ist-zahl ist-weiss' )
				. dct_bb_text( 79, 80, '60 %' ) . dct_bb_text( 159.5, 80, '20 %' ) . dct_bb_text( 200.5, 80, '20 %' ) . dct_bb_text( 20, 130, '2,0 Punkte', 'ist-gross ist-links' );
			break;
		case 'zweikampfquote':
			$alle = array();
			for ( $i = 0; $i < 10; $i++ ) {
				$alle[] = array( 36 + $i % 5 * 42, 34 + intdiv( $i, 5 ) * 42, 15 );
			}
			$svg = dct_bb_punkte( array_slice( $alle, 0, 6 ), 'ist-gruen' ) . dct_bb_punkte( array_slice( $alle, 6 ), 'ist-schwarz' ) . dct_bb_text( 21, 130, '6 von 10 gewonnen', 'ist-links' );
			break;
		case 'klarende-aktionen':
			$svg = str_replace( 'ist-tor', 'ist-tor ist-unser', $feld ) . dct_bb_pfeil( 96, 45, 46, 104, 'ist-weg', 12 ) . dct_bb_pfeil( 122, 38, 130, 126, 'ist-weg', 8 ) . dct_bb_pfeil( 147, 47, 203, 92, 'ist-weg', -14 )
				. dct_bb_punkte( array( array( 96, 45, 7 ), array( 122, 38, 7 ), array( 147, 47, 7 ) ), 'ist-gruen' );
			break;
		case 'presing':
			$svg = '<path class="ist-zone" d="M155 7h70v136h-70z"/><path class="ist-feld" d="M15 7H225V143H15zM120 7V143M102 75a18 18 0 1 0 36 0a18 18 0 1 0-36 0M15 35H48V115H15M225 35H192V115H225"/>'
				. dct_bb_pfeil( 160, 32, 185, 56 ) . dct_bb_pfeil( 152, 78, 180, 68 ) . dct_bb_pfeil( 178, 112, 190, 81 )
				. dct_bb_punkte( array( array( 158, 30, 7 ), array( 149, 79, 7 ), array( 176, 117, 7 ) ), 'ist-gruen' ) . dct_bb_punkte( array( array( 194, 66, 7 ) ), 'ist-schwarz' ) . dct_bb_punkte( array( array( 203, 74, 3.5 ) ), 'ist-ball' );
			break;
		case 'dreierkette':
			$svg = '';
			foreach ( array( 0 => array( 24, 51, 78 ), 122 => array( 14, 38, 64, 88 ) ) as $x => $kette ) {
				$svg .= '<g transform="translate(' . ( 8 + $x ) . ')"><path class="ist-feld" d="M0 8V142H102V8M24 142V112H78V142"/><path class="ist-tor ist-unser" d="M43 142v5h16v-5"/>' . dct_bb_text( 51, 48, (string) count( $kette ), 'ist-gross' )
					. ( 3 === count( $kette ) ? '<path class="ist-linie" d="M12 78L24 96H78L90 78"/>' . dct_bb_punkte( array( array( 12, 78, 7 ), array( 90, 78, 7 ) ), 'ist-hohl' ) : '<path class="ist-linie" d="M14 96H88"/>' )
					. dct_bb_punkte( array_map( fn( $p ) => array( $p, 96, 7 ), $kette ), 'ist-gruen' ) . '</g>';
			}
			break;
		case 'standards':
			$svg = $feld . '<path class="ist-feld" d="M213 14A9 9 0 0 0 222 23"/>' . dct_bb_pfeil( 219, 17, 133, 38, 'ist-weg', -22 ) . dct_bb_pfeil( 104, 100, 112, 42, 'ist-weg', -8 ) . dct_bb_pfeil( 20, 74, 66, 50, 'ist-weg', -8 )
				. dct_bb_punkte( array( array( 222, 14, 5 ), array( 104, 100, 5 ), array( 18, 76, 5 ) ), 'ist-gruen' ) . dct_bb_text( 216, 78, 'Ecke', 'ist-rechts' ) . dct_bb_text( 104, 122, 'Freistoß' ) . dct_bb_text( 26, 96, 'Einwurf', 'ist-links' );
			break;
		case 'pasquote':
			$an   = '';
			$weg  = '';
			$ziel = array();
			$von  = array();
			$aus  = array();
			for ( $i = 0; $i < 10; $i++ ) {
				$y     = 14 + $i * 10.5;
				$von[] = array( 24, $y, 3.5 );
				if ( 3 === $i || 6 === $i ) {
					$weg  .= 'M24 ' . $y . 'H' . ( 3 === $i ? 150 : 112 );
					$aus[] = array( 3 === $i ? 150 : 112, $y, 3.5 );
				} else {
					$an    .= 'M24 ' . $y . 'H216';
					$ziel[] = array( 216, $y, 3.5 );
				}
			}
			$svg = '<path class="ist-weg" d="' . $an . '"/><path class="ist-weg ist-aus" d="' . $weg . '"/>' . dct_bb_punkte( array_merge( $von, $ziel ), 'ist-gruen' ) . dct_bb_punkte( $aus, 'ist-schwarz' ) . dct_bb_text( 20, 138, '8 von 10 kommen an', 'ist-links' );
			break;
		case 'linienbrechende-pase':
			$svg = '<path class="ist-linie" d="M92 21V139M158 22V128"/>' . dct_bb_pfeil( 30, 94, 206, 56 )
				. dct_bb_punkte( array( array( 92, 21, 8 ), array( 92, 57, 8 ), array( 92, 103, 8 ), array( 92, 139, 8 ), array( 158, 22, 8 ), array( 158, 88, 8 ), array( 158, 128, 8 ) ), 'ist-schwarz' ) . dct_bb_punkte( array( array( 26, 95, 8 ), array( 216, 54, 8 ) ), 'ist-gruen' );
			break;
		case 'pro-90-minuten':
			$svg = dct_bb_text( 20, 30, '1 Tor in 45 Minuten', 'ist-links' ) . '<path class="ist-gruen" d="M20 40h100v22H20z"/><path class="ist-offen" d="M121 41h98v20h-98"/>'
				. dct_bb_text( 20, 96, 'heißt 2,0 Tore pro 90', 'ist-links' ) . '<path class="ist-gruen" d="M20 106h200v22H20z"/><path class="ist-schnitt" d="M120 106v22"/>';
			break;
		case 'perzentil':
			// Hundert Spieler: 80 schneiden schlechter ab, einer ist der, um den es geht, 19 sind besser.
			$teile = array( 'ist-remis' => '', 'ist-gruen' => '', 'ist-schwarz' => '' );
			for ( $i = 0; $i < 100; $i++ ) {
				$teile[ $i < 80 ? 'ist-remis' : ( 80 === $i ? 'ist-gruen' : 'ist-schwarz' ) ] .= 'M' . ( 21 + $i % 20 * 10 ) . ' ' . ( 78 - intdiv( $i, 20 ) * 16 ) . 'h8v14h-8z';
			}
			$svg = '';
			foreach ( $teile as $k => $d ) {
				$svg .= '<path class="' . $k . '" d="' . $d . '"/>';
			}
			$svg .= dct_bb_text( 21, 124, '80 sind schlechter,', 'ist-links' ) . dct_bb_text( 21, 141, '19 sind besser', 'ist-links' );
			break;
		case 'kleine-stichprobe':
			// Tore pro Spiel nach jedem Spiel: am Anfang springt der Wert, später bleibt er ruhig.
			$treffer = array( 0, 3, 0, 1, 0, 0, 2, 0, 0, 1, 0, 0, 1, 0, 1, 0, 0, 1, 0, 0, 1, 1, 0, 0, 0, 1, 0, 1, 0, 0, 1, 0, 0, 1 );
			$linie   = array();
			$summe   = 0;
			foreach ( $treffer as $i => $t ) {
				$summe  += $t;
				$linie[] = round( 20 + $i * 200 / 33, 1 ) . ' ' . round( 104 - $summe / ( $i + 1 ) * 56, 1 );
			}
			$svg = '<path class="ist-feld" d="M20 104H220"/><path class="ist-kurve" d="M' . implode( 'L', $linie ) . '"/><path class="ist-kurve ist-frueh" d="M' . implode( 'L', array_slice( $linie, 0, 7 ) ) . '"/>'
				. dct_bb_text( 34, 21, '3 Tore in 2 Spielen', 'ist-links' ) . dct_bb_text( 20, 126, 'wenige Spiele', 'ist-links' ) . dct_bb_text( 220, 126, 'ganze Saison', 'ist-rechts' );
			break;
		case 'simulation':
			$svg  = '';
			$ziel = array( array(), array() );
			for ( $i = 9; $i >= 0; $i-- ) {
				$y        = 12 + $i * 14;
				$ja       = $i < 3;
				$svg     .= '<path class="ist-bahn' . ( $ja ? ' ist-treffer' : '' ) . '" d="M20 75C70 75 80 ' . $y . ' 150 ' . $y . '"/>';
				$ziel[ $ja ? 0 : 1 ][] = array( 150, $y, 5 );
			}
			$svg .= dct_bb_punkte( $ziel[1], 'ist-schwarz' ) . dct_bb_punkte( $ziel[0], 'ist-gruen' ) . dct_bb_text( 166, 35, '30 %', 'ist-zahl ist-links' ) . dct_bb_text( 166, 101, '70 %', 'ist-zahl ist-links' );
			break;
		default:
			return '';
	}
	return '<svg class="begriff-bild" viewBox="0 0 240 150" aria-hidden="true" focusable="false">' . $svg . '</svg>';
}
