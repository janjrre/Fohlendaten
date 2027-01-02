<?php
/**
 * „Deine Spiele“: Wer antippt, bei welchen Spielen er im Stadion war, bekommt seine eigene Bilanz.
 * Gerechnet wird im Browser (js/deine-spiele.js), dort bleibt auch die Auswahl. Hier entstehen nur die Liste der Spiele und das leere Feld.
 */
defined( 'ABSPATH' ) || exit;

/** Die Seite „Deine Spiele“, null, solange sie nicht veröffentlicht ist. */
function dct_dein_seite() {
	$seite = dct_seite( 'deine-spiele' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/** Häkchen auf dem Spielzettel: „Ich war im Stadion“. Ohne JavaScript bleibt es unsichtbar, gespeichert wird erst beim Antippen und nur im Browser. */
function dct_dabei( $z ) {
	$seite = dct_dein_seite();
	if ( in_array( dct_tag( $z['zeit'] ), DCT_OHNE_ZUSCHAUER, true ) ) {
		return '<p class="imstadion"><span>Wegen Corona durfte niemand ins Stadion.</span></p>';
	}
	if ( ! $seite || ! $z['tore'] || 'Ligapokal' === ( $z['wett'] ?? '' ) ) {
		return '';
	}
	return '<p class="imstadion mit-js" data-dabei><label><input type="checkbox" value="' . esc_attr( wp_date( 'Ymd', $z['zeit'] ) ) . '" autocomplete="off"> <span>Ich war im Stadion</span></label> <a href="' . esc_url( get_permalink( $seite ) ) . '" hidden></a><span role="status"></span></p>';
}

/**
 * Geisterspiele: Tage, an denen wegen Corona niemand ins Stadion durfte. In zwei Quellen nachgesehen, den Saisonseiten der englischen Wikipedia und den
 * Zuschauerzahlen aus github.com/dcaribou/transfermarkt-datasets. In Mainz waren am 24. Oktober 2020 laut Presse 100 Leute da, deshalb fehlt das Spiel hier.
 */
const DCT_OHNE_ZUSCHAUER = array(
	20200311, 20200516, 20200523, 20200526, 20200531, 20200605, 20200613, 20200616, 20200620, 20200627,
	20201027, 20201031, 20201103, 20201108, 20201121, 20201125, 20201128, 20201201, 20201205, 20201209, 20201212, 20201215, 20201219, 20201222,
	20210102, 20210108, 20210116, 20210119, 20210122, 20210130, 20210203, 20210206, 20210214, 20210220, 20210224, 20210227,
	20210302, 20210306, 20210312, 20210316, 20210320, 20210403, 20210410, 20210417, 20210421, 20210425, 20210508, 20210515,
	20211211, 20220107,
);

/** So breit ist das Feld in Kästchen: links die Liga, nach einer Lücke Pokal, Europapokal und alles andere. */
const DCT_DEIN_POKAL = 39.5;
const DCT_DEIN_BREIT = 60.5;

/**
 * Alle Pflichtspiele seit 1965, das älteste zuerst. „tag“ ist JJJJMMTT und für jedes Spiel ein anderer, „wo“: 1 zu Hause, 0 auswärts, 2 neutral.
 */
function dct_dein_alle() {
	static $alle = null;
	if ( null !== $alle ) {
		return $alle;
	}
	$alle = array();
	$zu   = function ( $s, $rest ) use ( &$alle ) {
		// Steht in den Quellen nur der Monat, bekommen Heim- und Auswärtsspiel zwei verschiedene Tage, damit man beide antippen kann.
		$tag          = ( $s['sicher'] ?? true ) ? dct_tag( $s['datum'] ) : (int) wp_date( 'Ym', $s['datum'] ) * 100 + ( $s['heim'] ? 16 : 15 );
		$alle[ $tag ] = $rest + array( 'tag' => $tag, 'wo' => (int) $s['heim'], 'gegner' => $s['gegner'], 'tore' => (int) $s['tore'], 'gegen' => (int) $s['gegen'], 'saison' => dct_spielzeit_von( $tag ), 'ort' => '', 'art' => '', 'dazu' => '', 'sicher' => $s['sicher'] ?? true, 'reihe' => 1 );
	};
	foreach ( dct_trainer_spiele() as $s ) {
		$zu( $s, array( 'art' => 2 === $s['liga'] ? '2. Bundesliga' : '', 'reihe' => 0, 'saison' => $s['saison'] ) );
	}
	foreach ( dct_pokal() as $s ) {
		$dazu = $s['elfer'] ? $s['elfer'][0] . ':' . $s['elfer'][1] . ' im Elfmeterschießen' : ( $s['lang'] ? 'nach Verlängerung' : ( $s['zaehlt'] ? '' : 'nicht gewertet' ) );
		$zu( $s, array( 'art' => $s['wett'] . ', ' . $s['runde'], 'saison' => $s['saison'], 'ort' => $s['ort'], 'dazu' => $dazu ) );
	}
	// Der Ligapokal 1972/73 fehlt: Elf Spiele mehr passen in diesem Jahr nicht ins Feld, und von vieren kennt niemand den genauen Tag.
	foreach ( array_filter( dct_extraspiele(), fn( $s ) => 'Ligapokal' !== $s['wett'] ) as $s ) {
		$zu( $s, array( 'art' => $s['wett'], 'ort' => $s['ort'] ) );
	}
	// Pokalspiele der laufenden Saison, die noch nicht in daten/pokal.json stehen.
	foreach ( dct_saison()['spiele'] ?? array() as $s ) {
		$tag = dct_tag( $s['zeit'] );
		if ( $s['pokal'] && $s['tore'] && ! isset( $alle[ $tag ] ) ) {
			$zu( array( 'datum' => $s['zeit'], 'heim' => $s['heim'] ? 1 : 0, 'gegner' => $s['gegner'], 'tore' => $s['tore'][0], 'gegen' => $s['tore'][1] ), array( 'art' => 'DFB-Pokal, ' . $s['runde'] ) );
		}
	}
	ksort( $alle );
	$alle = array_values( $alle );
	return $alle;
}

/**
 * Spielzettel, deren Adresse js/deine-spiele.js nicht selbst bilden kann: Wiederholungsspiele und Endspiele, in denen Gladbach als zweites Team
 * angesetzt war. Tag wie in dct_dein_alle() => „1970-71/europa-gladbach-inter-mailand-wiederholung“.
 */
function dct_dein_anders() {
	$aus = array();
	foreach ( array_column( dct_archiv()['zeiten'], 0 ) as $jahr ) {
		foreach ( dct_zettel_frueher( $jahr, false ) as $kurz => $z ) {
			$tag = $z['sicher'] ?? true ? dct_tag( $z['zeit'] ) : (int) wp_date( 'Ym', $z['zeit'] ) * 100 + ( $z['heim'] ? 16 : 15 );
			if ( 'Ligapokal' === ( $z['wett'] ?? '' ) ) {
				continue;
			}
			if ( dct_spielzeit_von( $tag ) !== $jahr || dct_zettel_kurz( array( 'heim' => $z['heim'] || ! empty( $z['neutral'] ), 'nochmal' => '' ) + $z ) !== $kurz ) {
				$aus[ $tag ] = $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 ) . '/' . $kurz;
			}
		}
	}
	return $aus;
}

/**
 * Was js/deine-spiele.js braucht, so knapp wie möglich. Ein Spiel: Tag, Ort, Gegner, Tore, Gegentore, Wettbewerb, Stadt der Reise, Zusatz, Saison (nur wenn sie nicht zum Tag passt).
 */
function dct_dein_daten() {
	$listen = array( 'gegner' => array(), 'arten' => array( '' ), 'orte' => array( '' ), 'dazu' => array( '' ) );
	$nr     = function ( $liste, $wert ) use ( &$listen ) {
		$i = array_search( $wert, $listen[ $liste ], true );
		if ( false === $i ) {
			$listen[ $liste ][] = $wert;
			$i                  = count( $listen[ $liste ] ) - 1;
		}
		return $i;
	};
	$k      = dct_karte();
	$spiele = array();
	foreach ( dct_dein_alle() as $s ) {
		$stadt = $s['ort'] && isset( $k['orte'][ $s['ort'] ] ) ? $s['ort'] : ( $k['vereine'][ $s['gegner'] ] ?? $s['gegner'] );
		$stadt = 'Buenos Aires' === $s['ort'] ? $s['ort'] : $stadt;
		$weg   = 1 !== $s['wo'] && ( isset( $k['orte'][ $stadt ] ) || 'Buenos Aires' === $stadt ) ? $stadt : ( 1 === $s['wo'] ? $s['ort'] : '' );
		$z     = array( $s['sicher'] ? $s['tag'] : -$s['tag'], $s['wo'], $nr( 'gegner', $s['gegner'] ), $s['tore'], $s['gegen'], $nr( 'arten', $s['art'] ), $nr( 'orte', $weg ), $nr( 'dazu', $s['dazu'] ), $s['reihe'] );
		while ( count( $z ) > 5 && ! end( $z ) ) {
			array_pop( $z );
		}
		$spiele[] = $z;
	}
	$storys = array();
	foreach ( dct_tag_geschichten() as $mmtt => $liste ) {
		foreach ( $liste as $p ) {
			$storys[ $p[1] . $mmtt ] = array( dct_kurztitel( $p[0] ), get_permalink( $p[0] ) );
		}
	}
	return $listen + array(
		// Buenos Aires liegt nicht auf der Landkarte der Auswärtsfahrten.
		'km'      => array_map( fn( $o ) => 'Buenos Aires' === $o ? 11500 : ( isset( $k['orte'][ $o ] ) ? (int) round( hypot( $k['orte'][ $o ][0], $k['orte'][ $o ][1] ) ) : 0 ), $listen['orte'] ),
		'spiele'  => $spiele,
		'trainer' => array_map( fn( $t ) => array( $t[0], $t[2] ), dct_trainer_liste() ),
		'zettel'  => get_option( 'permalink_structure' ) && dct_zufall_url() ? home_url( '/saison/' ) : '',
		'anders'  => (object) dct_dein_anders(),
		'storys'  => (object) $storys,
		'ohne'    => DCT_OHNE_ZUSCHAUER,
	);
}

/**
 * Das leere Feld: alle Spiele matt. Hell sind die in $hell, als Beispiel, bis jemand selbst etwas antippt.
 */
function dct_dein_feld( $hell = array() ) {
	$zeilen = dct_feld_zeilen();
	$hoch   = round( dct_feld_hoch() * 10 );
	$matt   = '';
	$zahl   = array();
	$pfade  = array( 's' => '', 'u' => '', 'n' => '' );
	foreach ( dct_dein_alle() as $s ) {
		if ( ! isset( $zeilen[ $s['saison'] ] ) ) {
			continue;
		}
		$i = $zahl[ $s['saison'] ][ $s['reihe'] ] = ( $zahl[ $s['saison'] ][ $s['reihe'] ] ?? 0 ) + 1;
		if ( in_array( $s['tag'], $hell, true ) ) {
			$art            = dct_duell_art( $s );
			$weg            = 'u' === $art ? 2.2 : 0;
			$pfade[ $art ] .= 'M' . round( ( $s['reihe'] ? DCT_DEIN_POKAL : 0 ) * 10 + ( $i - 1 ) * 10, 1 ) . ' ' . ( round( $zeilen[ $s['saison'] ] * 10 ) + $weg ) . 'h8.6v' . ( 8 - 2 * $weg ) . 'h-8.6z';
		}
	}
	foreach ( $zahl as $jahr => $n ) {
		foreach ( $n as $reihe => $m ) {
			$matt .= 'M' . ( $reihe ? DCT_DEIN_POKAL * 10 : 0 ) . ' ' . round( $zeilen[ $jahr ] * 10 ) . 'h' . $m * 10 . 'v8h-' . $m * 10 . 'z';
		}
	}
	$fugen = '';
	for ( $i = 1; $i <= 59; $i++ ) {
		$fugen .= 'M' . ( ( $i > 38 ? DCT_DEIN_POKAL - 38 : 0 ) * 10 + $i * 10 - .7 ) . ' 0V' . $hoch;
	}
	$html = '';
	foreach ( $pfade as $art => $d ) {
		$html .= '<path class="ist-' . $art . '" d="' . $d . '"/>';
	}
	return '<svg viewBox="0 0 ' . DCT_DEIN_BREIT * 10 . ' ' . $hoch . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-matt" d="' . $matt . '"/><path class="fugen" d="' . $fugen . '"/><g data-deine>' . $html . '</g></svg>';
}

/**
 * Das Beispiel im leeren Feld: jemand, der in den Meisterjahren kein Ligaspiel zu Hause verpasst hat. Array aus Tagen und Satz.
 */
function dct_dein_beispiel() {
	$da = array_values( array_filter( dct_dein_alle(), fn( $s ) => 1 === $s['wo'] && ! $s['reihe'] && $s['saison'] >= 1969 && $s['saison'] <= 1976 ) );
	$b  = dct_feld_bilanz( $da );
	return array( array_column( $da, 'tag' ), 'Zum Beispiel so: Wer von 1969 bis 1977 kein Heimspiel in der Liga verpasste, sah ' . array_sum( $b ) . ' Spiele und nur ' . dct_menge( $b[2], 'Niederlage', 'Niederlagen' ) . '.' );
}

/**
 * Kachel zum Stöbern: die letzten 28 Ligaspiele als Kästchen, angehakt sind die Heimspiele.
 */
function dct_dein_kachel() {
	$svg   = '';
	$haken = '';
	foreach ( array_slice( dct_trainer_spiele(), -28 ) as $i => $s ) {
		$x    = $i % 7 * 23.2;
		$y    = intdiv( $i, 7 ) * 23.2;
		$svg .= '<rect class="ist-' . ( $s['heim'] ? 's' : 'leer' ) . '" x="' . $x . '" y="' . $y . '" width="20.4" height="20.4"/>';
		if ( $s['heim'] ) {
			$haken .= 'M' . ( $x + 5 ) . ' ' . ( $y + 10.6 ) . 'l3.9 3.9 7-8.2';
		}
	}
	return $svg . '<path class="haken" d="' . $haken . '"/>';
}
