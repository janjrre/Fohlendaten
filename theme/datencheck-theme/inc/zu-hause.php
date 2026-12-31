<?php
/**
 * Seite „Zu Hause“: alle Heimspiele in der Liga als zwei Tribünen, Bökelberg und Borussia-Park. Jeder Platz ist ein Spiel, jede Reihe eine Saison.
 * Die Spiele kommen aus inc/trainer.php, die Zuschauer aus daten/zuschauer.json (gebaut mit werkzeuge/zuschauer.py).
 */
defined( 'ABSPATH' ) || exit;

/** Seit diesem Sommer ist der Borussia-Park Gladbachs Stadion. */
const DCT_PARK = 20040701;

/** Im Frühjahr 1978 wurde der Bökelberg umgebaut, drei Heimspiele fanden woanders statt. Ohne sie bleiben 628 Bundesligaspiele am Bökelberg, genau so viele nennt auch die Wikipedia. */
const DCT_AUSWEICH = array(
	19780325 => 'im Jahnstadion in Rheydt',
	19780408 => 'im Düsseldorfer Rheinstadion',
	19780429 => 'im Düsseldorfer Rheinstadion',
);

/** Maße der Tribünen in Einheiten der Zeichnung. js/zu-hause.js rechnet genauso. */
const DCT_REIHE = 13;

/**
 * Alle Heimspiele in der Liga, dazu tag (JJJJMMTT), art (s, u, n) und wo: „berg“, „park“ oder „fern“ für die drei aus dem Frühjahr 1978.
 */
function dct_heim_spiele( $wo = '' ) {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( dct_trainer_spiele() as $s ) {
			if ( $s['heim'] ) {
				$tag    = (int) wp_date( 'Ymd', $s['datum'] );
				$alle[] = array( 'tag' => $tag, 'art' => dct_duell_art( $s ), 'wo' => isset( DCT_AUSWEICH[ $tag ] ) ? 'fern' : ( $tag < DCT_PARK ? 'berg' : 'park' ) ) + $s;
			}
		}
	}
	return '' === $wo ? $alle : array_values( array_filter( $alle, fn( $s ) => $s['wo'] === $wo ) );
}

/** Die Heimspiele, die in dieser Saison noch kommen. */
function dct_heim_offen() {
	return array_values( array_filter( dct_ligaspiele( dct_saison(), false ), fn( $s ) => $s['heim'] ) );
}

/**
 * Die Reihen einer Tribüne von unten nach oben: Startjahr => Spiele. Was 1978 woanders stattfand, sitzt am Bökelberg mit in der Reihe.
 */
function dct_heim_reihen( $park ) {
	$reihen = array();
	foreach ( dct_heim_spiele() as $s ) {
		if ( ( 'park' === $s['wo'] ) === $park ) {
			$reihen[ $s['saison'] ][] = $s;
		}
	}
	return $reihen;
}

/**
 * Wo ein Platz ist: array( Mitte, Unterkante, Breite je Platz ). Die Reihen werden nach oben breiter und sind in der Mitte leicht nach hinten gebogen.
 */
function dct_heim_platz( $reihe, $k, $plaetze, $reihen ) {
	$breit = ( 270 + 1.7 * $reihe ) / $plaetze;
	$t     = ( $k - ( $plaetze - 1 ) / 2 ) / ( $plaetze / 2 );
	return array( round( 206 + ( $k - ( $plaetze - 1 ) / 2 ) * $breit, 1 ), round( ( $reihen - $reihe ) * DCT_REIHE + 14 - 12 * ( 1 - $t * $t ), 1 ), $breit );
}

/** Ein Platz als Pfad. Ein Sieg ist der ganze Sitz, ein Remis nur halb so hoch, eine Niederlage der hochgeklappte. So geht es auch ohne Farbe. */
function dct_heim_sitz( $x, $y, $breit, $art ) {
	$b = round( $breit * .76, 1 );
	list( $h, $r ) = array( 's' => array( 10, 3.5 ), 'u' => array( 6.5, 2.5 ), 'n' => array( 3, 1 ) )[ $art ];
	return 'M' . round( $x - $b / 2, 1 ) . ' ' . $y . 'v-' . ( $h - $r ) . 'q0-' . $r . ' ' . $r . '-' . $r . 'h' . round( $b - 2 * $r, 1 ) . 'q' . $r . ' 0 ' . $r . ' ' . $r . 'v' . ( $h - $r ) . 'z';
}

/** Startjahre der Meisterschaften. */
function dct_heim_meister() {
	return array_column( array_filter( dct_profil_zeiten(), fn( $z ) => in_array( 'Meister', $z['titel'], true ) ), 'jahr' );
}

/**
 * Eine Tribüne als Zeichnung. Unten liegt das Tor, die erste Reihe ist die erste Saison. Offene Plätze sind Spiele, die noch kommen.
 */
function dct_heim_tribuene( $park ) {
	$reihen = dct_heim_reihen( $park );
	$offen  = $park ? count( dct_heim_offen() ) : 0;
	$jetzt  = (int) ( dct_saison()['jahr'] ?? 0 );
	if ( $offen ) {
		$reihen += array( $jetzt => array() );
	}
	$n       = count( $reihen );
	$pfade   = array( 's' => '', 'u' => '', 'n' => '', 'offen' => '', 'fern' => '' );
	$zahlen  = '';
	$meister = '';
	$i       = 0;
	foreach ( $reihen as $jahr => $spiele ) {
		$leer    = $jahr === $jetzt ? $offen : 0;
		$plaetze = count( $spiele ) + $leer;
		foreach ( $spiele as $k => $s ) {
			list( $x, $y, $b )   = dct_heim_platz( $i, $k, $plaetze, $n );
			$pfade[ $s['art'] ] .= dct_heim_sitz( $x, $y, $b, $s['art'] );
			$pfade['fern']      .= 'fern' === $s['wo'] ? 'M' . round( $x - $b * .45, 1 ) . ' ' . ( $y + 1.3 ) . 'v-12.6h' . round( $b * .9, 1 ) . 'v12.6z' : '';
		}
		for ( $k = count( $spiele ); $k < $plaetze; $k++ ) {
			list( $x, $y, $b ) = dct_heim_platz( $i, $k, $plaetze, $n );
			$pfade['offen']   .= dct_heim_sitz( $x, $y - .5, $b - 1, 's' );
		}
		$boden    = ( $n - $i ) * DCT_REIHE + 14;
		$zahlen  .= 0 === $jahr % 5 || 0 === $i && 5 - $jahr % 5 > 2 ? '<text x="' . round( 206 - ( 270 + 1.7 * $i ) / 2 - 5, 1 ) . '" y="' . ( $boden + 1 ) . '">' . (int) $jahr . '</text>' : '';
		$meister .= in_array( $jahr, dct_heim_meister(), true ) ? '<circle cx="' . round( 206 + ( 270 + 1.7 * $i ) / 2 + 8, 1 ) . '" cy="' . ( $boden - 4 ) . '" r="4"/>' : '';
		++$i;
	}
	$h    = $n * DCT_REIHE + 14;
	$html = '<g class="tribuene__platz" transform="translate(6)"><path d="M56 ' . ( $h + 9 ) . 'q144-26 288 0v5q-144-26-288 0z"/><path d="M0 ' . ( $h + 45 ) . 'H388M122 ' . ( $h + 45 ) . 'L98 ' . ( $h + 70 ) . 'M278 ' . ( $h + 45 ) . 'L302 ' . ( $h + 70 ) . '"/><path d="M165 ' . ( $h + 45 ) . 'v-25h70v25"/><path class="netz" d="M172 ' . ( $h + 20 ) . 'v25M179 ' . ( $h + 20 ) . 'v25M186 ' . ( $h + 20 ) . 'v25M193 ' . ( $h + 20 ) . 'v25M200 ' . ( $h + 20 ) . 'v25M207 ' . ( $h + 20 ) . 'v25M214 ' . ( $h + 20 ) . 'v25M221 ' . ( $h + 20 ) . 'v25M228 ' . ( $h + 20 ) . 'v25M165 ' . ( $h + 26 ) . 'h70M165 ' . ( $h + 32 ) . 'h70M165 ' . ( $h + 38 ) . 'h70"/></g>';
	foreach ( array( 'n', 'u', 's', 'offen', 'fern' ) as $art ) {
		$html .= $pfade[ $art ] ? '<path class="' . ( 'offen' === $art || 'fern' === $art ? $art : 'ist-' . $art ) . '" d="' . $pfade[ $art ] . '"/>' : '';
	}
	return '<svg class="tribuene" viewBox="0 0 394 ' . ( $h + 71 ) . '" data-park="' . (int) $park . '" aria-hidden="true" focusable="false">' . $html . '<g class="tribuene__jahre">' . $zahlen . '</g><g class="meister">' . $meister . '</g></svg>';
}

/** Punkte je Spiel, drei für einen Sieg. */
function dct_heim_schnitt( $spiele ) {
	return $spiele ? array_sum( array_column( $spiele, 'punkte' ) ) / count( $spiele ) : 0;
}

/**
 * Die beiden Stadien nebeneinander: array( Wert, Bökelberg, Borussia-Park, was besser ist: 1, -1 oder 0 ).
 */
function dct_heim_vergleich() {
	$zahl  = fn( $n, $k = 2 ) => number_format( $n, $k, ',', '.' );
	$paar  = array( dct_heim_spiele( 'berg' ), dct_heim_spiele( 'park' ) );
	$b     = array_map( 'dct_bilanz', $paar );
	$n     = array_map( 'count', $paar );
	$ohne  = array_map( fn( $l ) => count( dct_serie( $l, fn( $s ) => 'n' !== $s['art'] ) ), $paar );
	$hoch  = array_map( 'dct_heim_hoechster', $paar );
	$zeile = fn( $name, $a, $c, $wie, $besser = 1 ) => array( $name, $wie( $a ), $wie( $c ), $a === $c ? 0 : ( ( $a > $c ) === ( $besser > 0 ) ? 1 : 2 ) );
	return array(
		array( 'Ligaspiele', (string) $n[0], (string) $n[1], 0 ),
		$zeile( 'Punkte je Spiel', dct_heim_schnitt( $paar[0] ), dct_heim_schnitt( $paar[1] ), $zahl ),
		$zeile( 'gewonnen', $b[0][0] / $n[0], $b[1][0] / $n[1], fn( $x ) => round( $x * 100 ) . "\u{a0}%" ),
		$zeile( 'verloren', $b[0][2] / $n[0], $b[1][2] / $n[1], fn( $x ) => round( $x * 100 ) . "\u{a0}%", -1 ),
		$zeile( 'Tore je Spiel', $b[0][3] / $n[0], $b[1][3] / $n[1], $zahl ),
		$zeile( 'Gegentore je Spiel', $b[0][4] / $n[0], $b[1][4] / $n[1], $zahl, -1 ),
		$zeile( 'Serie ohne Niederlage', $ohne[0], $ohne[1], 'strval' ),
		array( 'höchster Sieg', $hoch[0]['tore'] . ':' . $hoch[0]['gegen'], $hoch[1]['tore'] . ':' . $hoch[1]['gegen'], 0 ),
	);
}

/** Der höchste Sieg, bei gleichem Abstand der mit mehr Toren, dann der jüngste. */
function dct_heim_hoechster( $spiele ) {
	usort( $spiele, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'], $b['datum'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'], $a['datum'] ) );
	return $spiele[0];
}

/** Die Überschrift über dem Vergleich. */
function dct_heim_urteil() {
	$b = dct_heim_schnitt( dct_heim_spiele( 'berg' ) );
	$p = dct_heim_schnitt( dct_heim_spiele( 'park' ) );
	return round( $b, 2 ) > round( $p, 2 ) ? 'Am Bökelberg war mehr zu holen' : ( round( $b, 2 ) < round( $p, 2 ) ? 'Im Borussia-Park ist mehr zu holen' : 'Bökelberg und Borussia-Park, gleich viele Punkte' );
}

/** Was derselbe Zeitraum auswärts brachte: array( bis 2004, seitdem ). */
function dct_heim_auswaerts() {
	$weg = array_filter( dct_trainer_spiele(), fn( $s ) => ! $s['heim'] );
	return array(
		dct_heim_schnitt( array_filter( $weg, fn( $s ) => $s['saison'] < 2004 ) ),
		dct_heim_schnitt( array_filter( $weg, fn( $s ) => $s['saison'] >= 2004 ) ),
	);
}

/** Alle Gegner mit ihren Spielen in Gladbach, unter dem Namen, den sie heute tragen. */
function dct_heim_gegner() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_heim_spiele() as $s ) {
			$aus[ dct_gegner_heute( $s['gegner'] ) ][] = $s;
		}
	}
	return $aus;
}

/** Gegner mit mindestens 15 Spielen in Gladbach: name, spiele, bilanz, punkte. Der unangenehmste zuerst. */
function dct_heim_rang() {
	$aus = array();
	foreach ( dct_heim_gegner() as $name => $spiele ) {
		if ( count( $spiele ) >= 15 ) {
			$aus[] = array( 'name' => (string) $name, 'spiele' => count( $spiele ), 'bilanz' => dct_bilanz( $spiele ), 'punkte' => dct_heim_schnitt( $spiele ) );
		}
	}
	usort( $aus, fn( $a, $b ) => array( $a['punkte'], -$a['spiele'] ) <=> array( $b['punkte'], -$b['spiele'] ) );
	return $aus;
}

/** Wer mindestens dreimal kam und nie gewann: Name => Spiele, die häufigsten zuerst. */
function dct_heim_nie() {
	$aus = array();
	foreach ( dct_heim_gegner() as $name => $spiele ) {
		if ( count( $spiele ) > 2 && ! dct_bilanz( $spiele )[2] ) {
			$aus[ $name ] = count( $spiele );
		}
	}
	uksort( $aus, fn( $a, $b ) => array( $aus[ $b ], $a ) <=> array( $aus[ $a ], $b ) );
	return $aus;
}

/**
 * Die längste Zeit ohne Niederlage: array( Spiele, das Spiel danach oder null ).
 */
function dct_heim_serie() {
	$alle  = dct_heim_spiele();
	$serie = dct_serie( $alle, fn( $s ) => 'n' !== $s['art'] );
	$nach  = $serie ? array_search( end( $serie )['tag'], array_column( $alle, 'tag' ), true ) + 1 : 0;
	return array( $serie, $alle[ $nach ] ?? null );
}

/** Die Plätze einer Serie als Zeichnung, zwei Reihen auf dem Handy regelt das Stylesheet. */
function dct_heim_kette( $spiele, $danach ) {
	$html = '';
	foreach ( array_merge( $spiele, $danach ? array( $danach ) : array() ) as $s ) {
		$url   = dct_zettel_am( $s['datum'] );
		$name  = '<b>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b><span class="screen-reader-text"> ' . esc_html( dct_gegen( $s ) . ', ' . wp_date( 'j. F Y', $s['datum'] ) ) . '</span>';
		$html .= '<li class="ist-' . $s['art'] . '" title="' . esc_attr( dct_gegen( $s ) . ', ' . wp_date( 'j. F Y', $s['datum'] ) ) . '">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $name . '</a>' : $name ) . '</li>';
	}
	return $html;
}

/** Gab es das Ergebnis mehr als einmal: „Genauso hoch: Hertha 2016 und Bremen 2011“, sonst leer. */
function dct_heim_genauso( $spiele, $hoch ) {
	$auch = array_filter( $spiele, fn( $s ) => $s['tag'] !== $hoch['tag'] && $s['tore'] === $hoch['tore'] && $s['gegen'] === $hoch['gegen'] );
	$auch = array_map( fn( $s ) => $s['gegner'] . "\u{a0}" . wp_date( 'Y', $s['datum'] ), array_reverse( array_values( $auch ) ) );
	return $auch ? 'Genauso hoch: ' . ( count( $auch ) > 3 ? dct_menge( count( $auch ), 'weiteres Spiel', 'weitere Spiele' ) : dct_aufzaehlung( $auch ) ) : '';
}

/**
 * Die Eintrittskarten: array( Anlass, Spiel, Zusatz ).
 */
function dct_heim_karten() {
	$berg = dct_heim_spiele( 'berg' );
	$park = dct_heim_spiele( 'park' );
	$hoch = array( dct_heim_hoechster( $berg ), dct_heim_hoechster( $park ) );
	return array(
		array( 'Das erste Bundesligaspiel am Bökelberg', $berg[0], '' ),
		array( 'Der höchste Sieg am Bökelberg', $hoch[0], dct_heim_genauso( $berg, $hoch[0] ) ),
		array( 'Das letzte am Bökelberg', end( $berg ), '' ),
		array( 'Das erste im Borussia-Park', $park[0], '' ),
		array( 'Der höchste Sieg im Borussia-Park', $hoch[1], dct_heim_genauso( $park, $hoch[1] ) ),
		array( 'Das jüngste', end( $park ), '' ),
	);
}

/** Zuschauer im Schnitt je Saison: Startjahr => Zahl. */
function dct_heim_zuschauer() {
	static $z = null;
	$z      ??= wp_json_file_decode( get_template_directory() . '/daten/zuschauer.json', array( 'associative' => true ) ) ?: array();
	return $z;
}

/**
 * Für das Skript: die Reihen beider Tribünen (Startjahr, Liga, Spiele als Tag, Gegner, Tore, Gegentore), die Gegner und was noch kommt.
 */
function dct_heim_daten() {
	$gegner = array_keys( dct_heim_gegner() );
	$nr     = array_flip( $gegner );
	$zeile  = fn( $s ) => array( $s['sicher'] ? $s['tag'] : intdiv( $s['tag'], 100 ), $nr[ dct_gegner_heute( $s['gegner'] ) ], $s['tore'], $s['gegen'] );
	$reihen = fn( $park ) => array_map( fn( $jahr, $l ) => array( $jahr, $l[0]['liga'], array_map( $zeile, $l ) ), array_keys( dct_heim_reihen( $park ) ), dct_heim_reihen( $park ) );
	return array(
		'gegner'   => array_map( fn( $g ) => array( (string) $g, dct_duell_kurz( (string) $g ), 0 === strpos( dct_gegner_den( (string) $g ), 'den ' ) ? 'den ' : ( 0 === strpos( dct_gegner_den( (string) $g ), 'die ' ) ? 'die ' : '' ) ), $gegner ),
		'reihen'   => array( $reihen( false ), $reihen( true ) ),
		'offen'    => array_map( fn( $s ) => array( dct_termin_fest( $s ) ? (int) wp_date( 'Ymd', $s['zeit'] ) : 0, dct_gegner_den( dct_archiv_verein( $s['gegner'] ) ?: $s['gegner'] ), wp_make_link_relative( dct_zettel_url( $s ) ) ), dct_heim_offen() ),
		'jetzt'    => (int) ( dct_saison()['jahr'] ?? 0 ),
		'ausweich' => DCT_AUSWEICH,
		'zettel'   => get_option( 'permalink_structure' ) && dct_zufall_url() ? wp_make_link_relative( home_url( '/saison/' ) ) : '',
		'duelle'   => dct_duelle_seite() && get_option( 'permalink_structure' ) ? wp_make_link_relative( home_url( '/duelle/' ) ) : '',
	);
}

/** Für die Seite „Stöbern“: der Bökelberg von oben bis unten, Feld 160 mal 90. */
function dct_heim_silhouette() {
	$pfade = array( 's' => '', 'u' => '', 'n' => '' );
	foreach ( array_values( array_slice( dct_heim_reihen( false ), 0, 13, true ) ) as $i => $spiele ) {
		foreach ( $spiele as $k => $s ) {
			$b                   = ( 136 + 1.8 * $i ) / count( $spiele );
			$t                   = ( $k - ( count( $spiele ) - 1 ) / 2 ) / ( count( $spiele ) / 2 );
			$h                   = array( 's' => 5, 'u' => 3.2, 'n' => 1.4 )[ $s['art'] ];
			$pfade[ $s['art'] ] .= 'M' . round( 80 + ( $k - ( count( $spiele ) - 1 ) / 2 ) * $b - $b * .38, 1 ) . ' ' . round( 89 - $i * 6.5 - 5 * ( 1 - $t * $t ), 1 ) . 'v-' . $h . 'h' . round( $b * .76, 1 ) . 'v' . $h . 'z';
		}
	}
	return '<svg class="silhouette silhouette--heim" viewBox="0 0 160 90" aria-hidden="true" focusable="false"><path class="ist-s" d="' . $pfade['s'] . '"/><path class="ist-u" d="' . $pfade['u'] . '"/><path class="ist-n" d="' . $pfade['n'] . '"/></svg>';
}
