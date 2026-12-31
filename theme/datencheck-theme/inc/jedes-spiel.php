<?php
/**
 * „Jedes Spiel“: alle Ligaspiele seit 1965 in einem Bild. Jede Zeile ist eine Spielzeit, jedes Kästchen ein Spiel.
 * Beim Lesen verändert js/jedes-spiel.js das Bild, die Angaben dafür stehen an jedem Schritt in data-bild.
 */
defined( 'ABSPATH' ) || exit;

/** So breit ist das Feld in Kästchen. Rechts bleibt Platz, weil 1991/92 mit 20 Vereinen 38 Spiele hatte. */
const DCT_FELD_BREIT = 38.5;

/**
 * Oberkante jeder Zeile: array( Spielzeit => Höhe ). Vor jedem Jahrzehnt ist eine Lücke. js/jedes-spiel.js rechnet genauso.
 */
function dct_feld_zeilen() {
	static $zeilen = null;
	if ( null === $zeilen ) {
		$zeilen = array();
		$y      = 0;
		foreach ( array_unique( array_column( dct_trainer_spiele(), 'saison' ) ) as $jahr ) {
			$y              += $zeilen && 0 === $jahr % 10 ? .7 : 0;
			$zeilen[ $jahr ] = $y;
			++$y;
		}
	}
	return $zeilen;
}

function dct_feld_hoch() {
	$zeilen = dct_feld_zeilen();
	return $zeilen ? end( $zeilen ) + 1 : 1;
}

/**
 * Das Feld als Zeichnung, damit es auch ohne JavaScript dasteht. 385 Einheiten breit, ein Kästchen ist 8,6 mal 8.
 */
function dct_feld_svg() {
	$pfade  = array( 's' => '', 'u' => '', 'n' => '' );
	$zeilen = dct_feld_zeilen();
	foreach ( dct_trainer_spiele() as $s ) {
		$art            = $s['tore'] > $s['gegen'] ? 's' : ( $s['tore'] === $s['gegen'] ? 'u' : 'n' );
		// Ein Remis ist nur halb so hoch, genau wie in jedes-spiel.js.
		$weg            = 'u' === $art ? 2.2 : 0;
		$pfade[ $art ] .= 'M' . $s['stelle'] * 10 . ' ' . ( round( $zeilen[ $s['saison'] ] * 10 ) + $weg ) . 'h8.6v' . ( 8 - 2 * $weg ) . 'h-8.6z';
	}
	$html = '';
	foreach ( $pfade as $art => $d ) {
		$html .= '<path class="ist-' . $art . '" d="' . $d . '"/>';
	}
	return '<svg viewBox="0 0 ' . DCT_FELD_BREIT * 10 . ' ' . round( dct_feld_hoch() * 10 ) . '" preserveAspectRatio="none" aria-hidden="true">' . $html . '</svg>';
}

/**
 * Je Spielzeit Siege, Remis und Niederlagen: array( Spielzeit => array( S, U, N ) ).
 */
function dct_feld_jahre() {
	$jahre = array();
	foreach ( dct_trainer_spiele() as $s ) {
		$jahre[ $s['saison'] ]                                                                        ??= array( 0, 0, 0 );
		$jahre[ $s['saison'] ][ $s['tore'] > $s['gegen'] ? 0 : ( $s['tore'] === $s['gegen'] ? 1 : 2 ) ] += 1;
	}
	return $jahre;
}

/**
 * Das aufgeräumte Feld in klein: in jeder Zeile links die Siege, rechts die Niederlagen.
 * Die Fugen zwischen den Spielen liegen darüber. Zu den Spielzeiten in $striche führt rechts ein Strich.
 */
function dct_feld_silhouette( $striche = array() ) {
	$pfade  = array( '', '', '' );
	$zeilen = dct_feld_zeilen();
	$breit  = 0;
	foreach ( dct_feld_jahre() as $jahr => $b ) {
		$x = 0;
		foreach ( $b as $k => $n ) {
			$pfade[ $k ] .= $n ? 'M' . $x * 10 . ' ' . round( $zeilen[ $jahr ] * 10 ) . 'h' . $n * 10 . 'v8h-' . $n * 10 . 'z' : '';
			$x           += $n;
		}
		$breit = max( $breit, $x );
	}
	$hoch  = round( dct_feld_hoch() * 10 );
	$fugen = '';
	for ( $i = 1; $i <= $breit; $i++ ) {
		$fugen .= 'M' . ( $i * 10 - .7 ) . ' 0V' . $hoch;
	}
	$linien = '';
	foreach ( $striche as $jahr ) {
		// 1991/92 ist so lang, dass die Zeile selbst bis zur Beschriftung reicht.
		$linien .= 1991 === $jahr ? '' : 'M344 ' . round( ( $zeilen[ $jahr ] + .4 ) * 10, 1 ) . 'H' . $breit * 10;
	}
	return '<svg class="silhouette" viewBox="0 0 ' . $breit * 10 . ' ' . $hoch . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-s" d="' . $pfade[0] . '"/><path class="ist-u" d="' . $pfade[1] . '"/><path class="ist-n" d="' . $pfade[2] . '"/><path class="fugen" d="' . $fugen . '"/>' . ( $linien ? '<path class="alle__strich" d="' . $linien . '"/>' : '' ) . '</svg>';
}

function dct_jedes_seite() {
	$seite = get_page_by_path( 'jedes-spiel' );
	return $seite && 'publish' === get_post_status( $seite ) && count( dct_trainer_spiele() ) > 2000 ? $seite : null;
}

/**
 * Großer Hinweis auf der Startseite: das aufgeräumte Feld mit fünf Jahren, die man darin sieht.
 */
function dct_jedes_hinweis() {
	$seite = dct_jedes_seite();
	if ( ! $seite ) {
		return '';
	}
	$b       = dct_feld_bilanz( dct_trainer_spiele() );
	$zeilen  = dct_feld_zeilen();
	$archiv  = get_page_by_path( 'spielarchiv' );
	$marken  = '';
	$zeiger  = array( 1969 => 'Erstmals Meister', 1976 => 'Fünfter Titel', 1991 => '38 Spieltage', 1998 => 'Erster Abstieg', 2011 => 'Vierter mit Favre' );
	foreach ( $zeiger as $jahr => $text ) {
		$marken .= '<li style="top:' . round( ( $zeilen[ $jahr ] + .4 ) / dct_feld_hoch() * 100, 2 ) . '%"><b>' . esc_html( dct_zeit_name( $jahr ) ) . '</b> <span>' . esc_html( $text ) . '</span></li>';
	}
	return '<section class="alle" aria-labelledby="alle-titel"><div class="alle__text"><h2 class="ueberschrift" id="alle-titel">' . esc_html( number_format( array_sum( $b ), 0, ',', '.' ) . ' Spiele, ein Bild' ) . '</h2>'
		. '<p>Jede Zeile ist eine Spielzeit, jedes Kästchen ein Ligaspiel seit 1965. Hier stehen die Siege links und die Niederlagen rechts.</p>'
		. '<ul class="alle__legende"><li class="ist-s">' . esc_html( $b[0] . ' Siege' ) . '</li><li class="ist-u">' . esc_html( $b[1] . ' Remis' ) . '</li><li class="ist-n">' . esc_html( $b[2] . ' Niederlagen' ) . '</li></ul></div>'
		. '<div class="alle__bild">' . dct_feld_silhouette( array_keys( $zeiger ) ) . '<ul>' . $marken . '</ul></div>'
		. '<p class="alle__links"><a class="knopf" href="' . esc_url( get_permalink( $seite ) ) . '">Jedes Spiel ansehen</a>' . ( $archiv && 'publish' === get_post_status( $archiv ) ? '<a class="pfeil" href="' . esc_url( get_permalink( $archiv ) ) . '">Zum Spielarchiv</a>' : '' ) . '</p></section>';
}

/**
 * Siege, Remis und Niederlagen aus einer Liste von Spielen.
 */
function dct_feld_bilanz( $spiele ) {
	$b = array( 0, 0, 0 );
	foreach ( $spiele as $s ) {
		++$b[ $s['tore'] > $s['gegen'] ? 0 : ( $s['tore'] === $s['gegen'] ? 1 : 2 ) ];
	}
	return $b;
}

/**
 * Die Schritte: array( titel, text, bild, link ). Alle Zahlen werden gerechnet. „bild“ sagt, was im Feld passiert:
 * jahre, tage (von, bis), gegner: nur diese Spiele leuchten. fahne: (Tag, Text) an einem Kästchen, Tag 0 ist das nächste Spiel. ordnung: zeit, ort oder ergebnis.
 */
function dct_feld_schritte() {
	$alle = dct_trainer_spiele();
	if ( count( $alle ) < 2000 ) {
		return array();
	}
	$tag     = fn( $s ) => (int) wp_date( 'Ymd', $s['datum'] );
	$jahre   = fn( $von, $bis ) => array_values( array_filter( $alle, fn( $s ) => $s['saison'] >= $von && $s['saison'] <= $bis ) );
	$link    = function ( $slug, $text ) {
		$p = get_page_by_path( $slug, OBJECT, 'post' );
		return $p && 'publish' === get_post_status( $p ) ? array( get_permalink( $p ), $text ) : array();
	};
	$zahl    = fn( $n ) => number_format( $n, 0, ',', '.' );
	$sieg    = fn( $s ) => $s['tore'] > $s['gegen'];
	$schritt = array();

	$schritt[] = array( 'Hier geht es los', '14. August 1965, Aufsteiger Gladbach spielt 1:1 in Neunkirchen. Eine Woche später gewinnt es sein erstes Heimspiel mit 5:0 gegen Tasmania Berlin.', array( 'tage' => array( 19650814, 19650821 ), 'fahne' => array( 19650814, '1:1' ) ) );

	$gross     = $jahre( 1969, 1976 );
	$b         = dct_feld_bilanz( $gross );
	$schritt[] = array( 'Acht Jahre, fünf Titel', "Von 1969/70 bis 1976/77 gewann Gladbach {$b[0]} von " . count( $gross ) . " Spielen und verlor nur {$b[2]}. Fünfmal reichte das für die Meisterschaft.", array( 'jahre' => range( 1969, 1976 ) ) );

	$schritt[] = array( 'Das letzte Kästchen der Zeile', '29. April 1978, letzter Spieltag, 12:0 gegen Dortmund. So hoch hat in der Bundesliga niemand sonst gewonnen. Meister wurde trotzdem Köln, drei Tore fehlten.', array( 'jahre' => array( 1977 ), 'fahne' => array( 19780429, '12:0' ) ), $link( 'kull-1978', 'Die Geschichte zum 12:0' ) );

	$serie     = dct_serie( $alle, $sieg );
	$davor     = count( array_filter( $serie, fn( $s ) => 1986 === $s['saison'] ) );
	if ( $davor && 12 === count( $serie ) ) {
		$schritt[] = array( 'Zwölf Siege am Stück', ucfirst( dct_zahlwort( $davor ) ) . ' Siege zum Ende der Saison 1986/87, ' . dct_zahlwort( 12 - $davor ) . ' zum Start der nächsten. Dazwischen ging Jupp Heynckes nach München, und Wolf Werner übernahm.', array( 'tage' => array( $tag( $serie[0] ), $tag( end( $serie ) ) ), 'zeilen' => array( 1986, 1987 ) ) );
	}

	$ab        = array( dct_feld_bilanz( $jahre( 1998, 1998 ) ), dct_feld_bilanz( $jahre( 2006, 2006 ) ) );
	$schritt[] = array( 'Zwei Abstiege', '1999 war nach 34 Jahren Schluss mit der Bundesliga. ' . dct_zahlwort( $ab[0][0], true ) . ' Siege in 34 Spielen, weniger waren es in einer ganzen Saison nie. 2007 stieg Gladbach noch einmal ab, diesmal mit ' . dct_zahlwort( $ab[1][0] ) . ' Siegen.', array( 'jahre' => array( 1998, 2006 ) ) );

	$serie = dct_serie( $alle, fn( $s ) => $s['tore'] >= $s['gegen'] );
	if ( $serie && ! array_filter( $serie, fn( $s ) => 2 !== $s['liga'] ) ) {
		$schritt[] = array( 'Die längste Serie, eine Liga tiefer', count( $serie ) . ' Spiele ohne Niederlage, von ' . dct_zeitspanne( $serie[0]['datum'], end( $serie )['datum'] ) . '. So lange blieb Gladbach in der Bundesliga nie ungeschlagen. Zum Aufstieg reichte es trotzdem erst ein Jahr später.', array( 'tage' => array( $tag( $serie[0] ), $tag( end( $serie ) ) ), 'zeilen' => array( $serie[0]['saison'] ) ) );
	}

	$favre     = array_filter( $jahre( 2010, 2010 ), fn( $s ) => $tag( $s ) >= 20110214 );
	$b         = dct_feld_bilanz( $favre );
	$schritt[] = array( 'Erst Letzter, dann Vierter', 'Nach 22 Spielen stand Gladbach im Februar 2011 mit 16 Punkten auf dem letzten Platz. Dann kam Lucien Favre: ' . dct_zahlwort( $b[0] ) . ' Siege in ' . dct_zahlwort( count( $favre ) ) . ' Spielen, Rettung in der Relegation. Ein Jahr später war Gladbach Vierter.', array( 'tage' => array( 20110214, 20120630 ), 'zeilen' => array( 2010, 2011 ) ) );

	$heim      = dct_feld_bilanz( array_filter( $alle, fn( $s ) => $s['heim'] ) );
	$aus       = dct_feld_bilanz( array_filter( $alle, fn( $s ) => ! $s['heim'] ) );
	$schritt[] = array( 'Zu Hause und auswärts', "Links liegen jetzt alle Heimspiele, rechts alle Auswärtsspiele. Zu Hause gab es {$heim[0]} Siege, auswärts {$aus[0]}. Verloren hat Gladbach auswärts mehr als doppelt so oft.", array( 'ordnung' => 'ort' ) );

	$siege = array();
	foreach ( $alle as $s ) {
		$siege[ $s['saison'] ] = ( $siege[ $s['saison'] ] ?? 0 ) + (int) $sieg( $s );
	}
	arsort( $siege );
	$schritt[] = array( 'Einmal aufräumen', 'In jeder Zeile rutschen die Siege nach links und die Niederlagen nach rechts. Die meisten Siege gab es ' . dct_zeit_name( array_key_first( $siege ) ) . ', im ersten Meisterjahr: ' . reset( $siege ) . ' von 34. Die wenigsten in einer ganzen Saison waren es ' . dct_zeit_name( 1998 ) . ', vor dem ersten Abstieg.', array( 'ordnung' => 'ergebnis', 'zeilen' => array( array_key_first( $siege ), 1998 ) ) );

	$naechstes = array_values( dct_ligaspiele( dct_saison(), false ) )[0] ?? null;
	$gegner    = $naechstes ? dct_archiv_verein( $naechstes['gegner'] ) : '';
	$duelle    = $gegner ? array_filter( $alle, fn( $s ) => dct_gegner_heute( $s['gegner'] ) === $gegner ) : array();
	if ( count( $duelle ) > 5 ) {
		$b         = dct_feld_bilanz( $duelle );
		$schritt[] = array( 'Das nächste Kästchen', wp_date( 'j. F', $naechstes['zeit'] ) . ', ' . ( $naechstes['heim'] ? 'zu Hause' : 'auswärts' ) . ' gegen ' . dct_gegner_den( $gegner ) . '. ' . dct_mal( count( $duelle ), true ) . ' gab es dieses Duell schon in der Liga: ' . dct_menge( $b[0], 'Sieg', 'Siege' ) . ", {$b[1]} Remis, " . dct_menge( $b[2], 'Niederlage', 'Niederlagen' ) . '.', array( 'gegner' => $gegner, 'fahne' => array( 0, $gegner ) ) );
	}
	return $schritt;
}

/**
 * Was js/jedes-spiel.js außer dem Archiv braucht: die laufende Saison, Trainer mit ihren Amtszeiten und fertige Geschichten.
 */
function dct_feld_extra() {
	$tag     = fn( $s ) => (int) wp_date( 'Ymd', $s['datum'] );
	$trainer = array();
	foreach ( dct_trainer_amtszeiten() as $a ) {
		$trainer[ $a['name'] ][] = array( $tag( $a['spiele'][0] ), $tag( end( $a['spiele'] ) ) );
	}
	$storys = array();
	foreach ( dct_tag_geschichten() as $mmtt => $liste ) {
		foreach ( $liste as $p ) {
			$storys[ $p[1] . $mmtt ] = array( dct_kurztitel( $p[0] ), get_permalink( $p[0] ) );
		}
	}
	return array(
		'laufend' => array_values( array_map( fn( $s ) => array( $tag( $s ), (int) $s['heim'], $s['gegner'], $s['tore'], $s['gegen'], $s['schuetzen'] ), array_filter( dct_alle_spiele(), fn( $s ) => ! empty( $s['laeuft'] ) ) ) ),
		'zettel'  => get_option( 'permalink_structure' ) && dct_zufall_url() ? home_url( '/saison/' ) : '',
		'storys'  => (object) $storys,
		'trainer' => $trainer,
	);
}
