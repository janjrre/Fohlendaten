<?php
/**
 * Alle Trainer seit dem Aufstieg 1965: Amtszeiten, jedes Ligaspiel als Kästchen, was ein Wechsel gebracht hat.
 *
 * Amtszeiten laut DFB-Datencenter, dort steht auch, wer beim ersten und letzten Spiel auf der Bank saß.
 * Weisweiler unterschrieb im April 1964 (borussia.de und Wikipedia) und betreute schon die letzten beiden Spiele der Regionalliga-Saison.
 * Siege, Remis und Niederlagen je Trainer sind mit der Liste in der Wikipedia verglichen.
 */
defined( 'ABSPATH' ) || exit;

/**
 * array( Name, Kurzname, erster Tag, letzter Tag oder 0 ). Ein Spiel gehört zum letzten Trainer, der bis dahin angefangen hat.
 */
function dct_trainer_liste() {
	return array(
		array( 'Hennes Weisweiler', 'Weisweiler', 19640427, 19750630 ),
		array( 'Udo Lattek', 'Lattek', 19750701, 19790630 ),
		array( 'Jupp Heynckes', 'Heynckes', 19790701, 19870630 ),
		array( 'Wolf Werner', 'Werner', 19870701, 19891121 ),
		array( 'Gerd vom Bruch', 'vom Bruch', 19891122, 19910925 ),
		array( 'Bernd Krauss', 'Krauss', 19910926, 19911002 ),
		array( 'Jürgen Gelsdorf', 'Gelsdorf', 19911003, 19921106 ),
		array( 'Bernd Krauss', 'Krauss', 19921107, 19961207 ),
		array( 'Hannes Bongartz', 'Bongartz', 19961219, 19971129 ),
		array( 'Norbert Meier', 'Meier', 19971130, 19980331 ),
		array( 'Friedel Rausch', 'Rausch', 19980401, 19981109 ),
		array( 'Rainer Bonhof', 'Bonhof', 19981112, 19990831 ),
		array( 'Hans Meyer', 'Meyer', 19990907, 20030301 ),
		array( 'Ewald Lienen', 'Lienen', 20030302, 20030921 ),
		array( 'Holger Fach', 'Fach', 20030922, 20041027 ),
		array( 'Horst Köppel', 'Köppel', 20041028, 20041101 ),
		array( 'Dick Advocaat', 'Advocaat', 20041102, 20050417 ),
		array( 'Horst Köppel', 'Köppel', 20050418, 20060514 ),
		array( 'Jupp Heynckes', 'Heynckes', 20060701, 20070131 ),
		array( 'Jos Luhukay', 'Luhukay', 20070201, 20081005 ),
		array( 'Christian Ziege', 'Ziege', 20081006, 20081018 ),
		array( 'Hans Meyer', 'Meyer', 20081019, 20090528 ),
		array( 'Michael Frontzeck', 'Frontzeck', 20090701, 20110213 ),
		array( 'Lucien Favre', 'Favre', 20110214, 20150920 ),
		array( 'André Schubert', 'Schubert', 20150921, 20161221 ),
		array( 'Dieter Hecking', 'Hecking', 20161222, 20190630 ),
		array( 'Marco Rose', 'Rose', 20190701, 20210630 ),
		array( 'Adi Hütter', 'Hütter', 20210701, 20220630 ),
		array( 'Daniel Farke', 'Farke', 20220701, 20230630 ),
		array( 'Gerardo Seoane', 'Seoane', 20230701, 20250914 ),
		array( 'Eugen Polanski', 'Polanski', 20250915, 20260912 ),
		array( 'Jan-Moritz Lichte', 'Lichte', 20260913, 20260921 ),
		array( 'Alexander Blessin', 'Blessin', 20260922, 0 ),
	);
}

/**
 * Nummer des Trainers an einem Tag (JJJJMMTT).
 */
function dct_trainer_am( $tag ) {
	$nr = 0;
	foreach ( dct_trainer_liste() as $i => $t ) {
		$nr = $t[2] <= $tag ? $i : $nr;
	}
	return $nr;
}

/**
 * Alle Ligaspiele mit trainer, saison, stelle (das wievielte der Saison), liga und punkte (drei für einen Sieg).
 */
function dct_trainer_spiele() {
	static $alle = null;
	if ( null === $alle ) {
		$ligen  = array_column( dct_profil_zeiten(), 'liga', 'jahr' );
		$stelle = array();
		$alle   = array();
		foreach ( dct_alle_spiele() as $s ) {
			$tag          = dct_tag( $s['datum'] );
			$jahr         = dct_spielzeit_von( $tag );
			$s['trainer'] = dct_trainer_am( $tag );
			$s['saison']  = $jahr;
			$s['stelle']  = $stelle[ $jahr ] = ( $stelle[ $jahr ] ?? -1 ) + 1;
			$s['liga']    = $ligen[ $jahr ] ?? 1;
			$s['punkte']  = $s['tore'] > $s['gegen'] ? 3 : (int) ( $s['tore'] === $s['gegen'] );
			$alle[]       = $s;
		}
	}
	return $alle;
}

/**
 * Je Amtszeit: name, kurz, zeit, spiele, bilanz, schnitt (nur Bundesliga, null unter zehn Spielen), zweite, erfolge, auf (Saisons mit Aufstieg).
 */
function dct_trainer_amtszeiten() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$liste  = dct_trainer_liste();
	$spiele = array_fill( 0, count( $liste ), array() );
	$letzte = array();
	foreach ( dct_trainer_spiele() as $s ) {
		$spiele[ $s['trainer'] ][] = $s;
		$letzte[ $s['saison'] ]    = $s['trainer'];
	}
	$tag = fn( $t ) => gmmktime( 12, 0, 0, intdiv( $t, 100 ) % 100, $t % 100, intdiv( $t, 10000 ) );
	$liga = array_column( dct_profil_zeiten(), 'liga', 'jahr' );
	$aus = array();
	foreach ( $liste as $i => $t ) {
		if ( ! $spiele[ $i ] ) {
			continue;
		}
		$erste   = array_filter( $spiele[ $i ], fn( $s ) => 1 === $s['liga'] );
		$jahre   = array();
		$erfolge = array();
		$auf     = array();
		foreach ( dct_titel_liste() as $e ) {
			if ( $e[0] >= $t[2] && ( ! $t[3] || $e[0] <= $t[3] ) ) {
				$jahre[ $e[1] ][] = intdiv( $e[0], 10000 );
			}
		}
		foreach ( dct_profil_zeiten() as $z ) {
			$danach = $i === ( $letzte[ $z['jahr'] ] ?? -1 ) && ! $z['neu'] ? ( $liga[ $z['jahr'] + 1 ] ?? $z['liga'] ) : $z['liga'];
			if ( $danach !== $z['liga'] ) {
				$jahre[ $danach < $z['liga'] ? 'Aufstieg' : 'Abstieg' ][] = $z['jahr'] + 1;
				$auf = $danach < $z['liga'] ? array_merge( $auf, array( $z['jahr'] ) ) : $auf;
			}
		}
		foreach ( $jahre as $was => $j ) {
			$erfolge[] = $was . ' ' . dct_aufzaehlung( $j );
		}
		$aus[] = array(
			'nr'      => $i,
			'name'    => $t[0],
			'kurz'    => $t[1],
			'zeit'    => $t[3] ? dct_zeitspanne( $tag( $t[2] ), $tag( $t[3] ) ) : 'seit ' . dct_zeitspanne( $tag( $t[2] ), $tag( $t[2] ) ),
			'spiele'  => $spiele[ $i ],
			'bilanz'  => array_map( fn( $p ) => count( array_filter( $spiele[ $i ], fn( $s ) => $p === $s['punkte'] ) ), array( 3, 1, 0 ) ),
			'zweite'  => count( $spiele[ $i ] ) - count( $erste ),
			'schnitt' => count( $erste ) < 10 ? null : array_sum( array_column( $erste, 'punkte' ) ) / count( $erste ),
			'erfolge' => $erfolge,
			'auf'     => $auf,
		);
	}
	return $aus;
}

/**
 * „1970, 1971 und 1975“
 */
function dct_aufzaehlung( $teile ) {
	$letzter = array_pop( $teile );
	return $teile ? implode( ', ', $teile ) . ' und ' . $letzter : (string) $letzter;
}

/**
 * Jedes Spiel ein Kästchen, jede Zeile eine Spielzeit. Zweitligaspiele sind nur umrandet.
 */
function dct_trainer_bild( $spiele ) {
	$pfade = array();
	$erste = $spiele[0]['saison'];
	foreach ( $spiele as $s ) {
		$rand  = 2 === $s['liga'] ? .2 : .08;
		$breit = 1 - 2 * $rand;
		$art   = array( 3 => 's', 1 => 'u', 0 => 'n' )[ $s['punkte'] ] . ( 2 === $s['liga'] ? ' ist-zweite' : '' );
		$pfade[ $art ] = ( $pfade[ $art ] ?? '' ) . 'M' . ( $s['stelle'] + $rand ) . ' ' . ( $s['saison'] - $erste + $rand ) . 'h' . $breit . 'v' . $breit . 'h-' . $breit . 'z';
	}
	$html = '';
	foreach ( $pfade as $art => $d ) {
		$html .= '<path class="ist-' . $art . '" d="' . $d . '"/>';
	}
	return '<svg viewBox="0 0 38 ' . ( end( $spiele )['saison'] - $erste + 1 ) . '" aria-hidden="true" focusable="false">' . $html . '</svg>';
}

/**
 * Trainerwechsel während der Saison mit fünf Spielen davor und danach, dazu der Vergleich ohne Wechsel:
 * liste, davor, danach, ohne (Punkte je Spiel). In „mit_spaeter“ zählen auch schwache Phasen, nach denen der Trainer
 * erst blieb und dann innerhalb der nächsten fünf Spiele doch gehen musste. Alles nur aus der Bundesliga.
 */
function dct_trainer_wechsel() {
	$saisons = array();
	foreach ( dct_trainer_spiele() as $s ) {
		$saisons[ $s['saison'] ][] = $s;
	}
	$summe = fn( $s ) => array_sum( array_column( $s, 'punkte' ) );
	$liste = array();
	$ohne  = array();
	$blieb = array();
	foreach ( $saisons as $s ) {
		$n = 1 === $s[0]['liga'] ? count( $s ) : 0;
		for ( $i = 5; $i <= $n - 5; $i++ ) {
			$davor  = array_slice( $s, $i - 5, 5 );
			$danach = array_slice( $s, $i, 5 );
			$wer    = array_unique( array_column( array_merge( $davor, $danach ), 'trainer' ) );
			if ( 1 === count( $wer ) ) {
				$ohne[ $summe( $davor ) ][] = $summe( $danach );
			}
			if ( 1 === count( array_unique( array_column( array_merge( $davor, array( $s[ $i ] ) ), 'trainer' ) ) ) ) {
				$blieb[ $summe( $davor ) ][] = $summe( $danach );
			}
			// Wer nur ein Spiel aushalf, zählt nicht als neuer Trainer.
			if ( $s[ $i ]['trainer'] !== $s[ $i - 1 ]['trainer'] && 1 === count( array_unique( array_column( $danach, 'trainer' ) ) ) ) {
				$liste[] = array( 'trainer' => dct_trainer_liste()[ $s[ $i ]['trainer'] ], 'datum' => $s[ $i ]['datum'], 'davor' => $davor, 'danach' => $danach, 'punkte' => array( $summe( $davor ), $summe( $danach ) ) );
			}
		}
	}
	$m = count( $liste );
	if ( ! $m ) {
		return null;
	}
	// Wer vor dem sechsten Spieltag kam, hat keine fünf Spiele davor, aber vielleicht fünf danach.
	$frueh = array();
	foreach ( $saisons as $jahr => $s ) {
		for ( $i = 1; $i < min( 5, count( $s ) - 4 ); $i++ ) {
			$danach = array_slice( $s, $i, 5 );
			if ( $s[ $i ]['trainer'] !== $s[ $i - 1 ]['trainer'] && 1 === count( array_unique( array_column( $danach, 'trainer' ) ) ) ) {
				$frueh[] = array( 'trainer' => dct_trainer_liste()[ $s[ $i ]['trainer'] ], 'jahr' => $jahr, 'punkte' => $summe( $danach ) );
			}
		}
	}
	// Zu jedem Wechsel der Schnitt aller Phasen, die mit gleich vielen Punkten anfingen
	$gleich = fn( $menge ) => array_sum( array_map( fn( $w ) => isset( $menge[ $w['punkte'][0] ] ) ? array_sum( $menge[ $w['punkte'][0] ] ) / count( $menge[ $w['punkte'][0] ] ) : 0, $liste ) ) / $m / 5;
	return array(
		'liste'  => $liste,
		'frueh'  => $frueh,
		'davor'  => array_sum( array_map( fn( $w ) => $w['punkte'][0], $liste ) ) / $m / 5,
		'danach' => array_sum( array_map( fn( $w ) => $w['punkte'][1], $liste ) ) / $m / 5,
		'ohne'   => $gleich( $ohne ),
		'mit_spaeter' => $gleich( $blieb ),
	);
}

/**
 * Für die Seite einer Spielzeit: „Trainer war Hennes Weisweiler.“, „Trainer waren Jupp Heynckes und ab Februar Jos Luhukay.“
 */
function dct_trainer_satz( $jahr ) {
	$seite = dct_trainer_seite();
	$wer   = array();
	foreach ( dct_trainer_spiele() as $s ) {
		if ( $s['saison'] === $jahr ) {
			$wer[ $s['trainer'] ][] = $s['datum'];
		}
	}
	$teile = array();
	foreach ( $wer as $nr => $tage ) {
		$name    = dct_trainer_liste()[ $nr ][0];
		$url     = $seite ? ( dct_bank_url( $name ) ?: get_permalink( $seite ) . '#t-' . $nr ) : ''; // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- sonst die Übersicht
		$teile[] = ( $teile ? ( 1 === count( $tage ) && array_key_last( $wer ) !== $nr ? 'für ein Spiel ' : 'ab ' . wp_date( 'F', $tage[0] ) . ' ' ) : '' ) . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ) );
	}
	return $teile ? ( count( $teile ) > 1 ? 'Trainer waren ' : 'Trainer war ' ) . dct_aufzaehlung( $teile ) . '.' : '';
}

function dct_trainer_seite() {
	$seite = dct_seite( 'trainer' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * Fünf Kästchen für die Liste der Trainerwechsel.
 */
function dct_trainer_fuenf( $spiele ) {
	return implode( '', array_map( fn( $s ) => '<i class="ist-' . array( 3 => 's', 1 => 'u', 0 => 'n' )[ $s['punkte'] ] . '"></i>', $spiele ) );
}
