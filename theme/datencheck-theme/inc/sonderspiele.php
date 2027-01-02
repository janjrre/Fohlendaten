<?php
/**
 * Pflichtspiele, die weder zur Liga noch zum DFB-Pokal noch zum Europapokal gehören: Ligapokal 1972/73, Weltpokal 1978, Supercup 1995 und die Relegation 2011.
 *
 * Sie haben eigene Spielzettel und stehen im Kalender, auf „Geburtstag“, in der Suche, bei der Spielzeit und auf der Seite „Pokal“. In den Torschützenlisten und
 * Rekorden zählen die ersten drei nicht mit, weil zu sechs Spielen aus dem Ligapokal niemand mehr weiß, wer traf. Torfolge, Zuschauer und Aufstellung stehen wie
 * bei allen alten Spielen in daten/spiele/.
 */
defined( 'ABSPATH' ) || exit;

/** Wettbewerb => Zeile auf der Seite „Pokal“: Jahr, Überschrift. */
const DCT_SONDER = array(
	'Ligapokal' => array( '1972/73', 'Der Ligapokal' ),
	'Weltpokal' => array( '1978', 'Der Weltpokal' ),
	'Supercup'  => array( '1995', 'Der Supercup' ),
);

/**
 * Ligapokal, Weltpokal und Supercup, aufgebaut wie dct_pokal(). Dazu kommen: titel und satz (Überschrift und Satz auf dem Spielzettel), von (Quellen, siehe
 * dct_sonder_quelle()) und wann, wenn zwei Quellen verschiedene Tage nennen. Dann steht in datum der wahrscheinlichere, gezeigt wird nur der Monat.
 */
function dct_sonderspiele() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$gruppe = 'Der neue Wettbewerb füllte den Sommer, weil die Bundesliga wegen der Olympischen Spiele in München erst Mitte September anfing. Gladbach blieb in Gruppe 5 ohne Niederlage und wurde Erster.';
	$aus    = array();
	foreach ( array(
		array( 'Ligapokal', 'Gruppenphase', 19720802, 0, 'Rot-Weiss Essen', 1, 0, '', 'Mit einem 1:0 in den Ligapokal', $gruppe, array( 'K', 'S', 'W' ), 'Sommer 1972' ),
		array( 'Ligapokal', 'Gruppenphase', 19720809, 0, 'Schwarz-Weiß Essen', 6, 0, '', 'Sechs Tore beim Regionalligisten', $gruppe, array( 'K', 'W' ) ),
		array( 'Ligapokal', 'Gruppenphase', 19720812, 1, 'Duisburg', 3, 3, '', 'Drei Tore und trotzdem kein Sieg', $gruppe, array( 'K', 'S', 'W' ), 'August 1972' ),
		array( 'Ligapokal', 'Gruppenphase', 19720815, 1, 'Schwarz-Weiß Essen', 3, 1, 'Krefeld', 'Ein Heimspiel in Krefeld', $gruppe, array( 'K', 'W' ) ),
		array( 'Ligapokal', 'Gruppenphase', 19720819, 0, 'Duisburg', 0, 0, 'Krefeld', 'Kein Tor in der Grotenburg', $gruppe, array( 'K', 'S', 'W' ), 'August 1972' ),
		array( 'Ligapokal', 'Gruppenphase', 19720826, 1, 'Rot-Weiss Essen', 1, 1, '', 'Ein Punkt reicht für Platz eins', $gruppe, array( 'K', 'S', 'W' ), 'August 1972' ),
		array( 'Ligapokal', 'Viertelfinale', 19721011, 0, 'Bielefeld', 3, 0, '', '', 'Das Rückspiel am 16. Januar 1973 zu Hause endete 9:3, damit stand Gladbach im Halbfinale.', array( 'B', 'K' ) ),
		array( 'Ligapokal', 'Viertelfinale', 19730116, 1, 'Bielefeld', 9, 3, '', '', 'Mit dem Hinspiel zusammen 12:3, damit stand Gladbach im Halbfinale.', array( 'B', 'K' ) ),
		array( 'Ligapokal', 'Halbfinale', 19730403, 1, 'Frankfurt', 3, 1, '', 'Der Ball geht erst im Nachschuss rein', 'Das Rückspiel am 21. April 1973 in Frankfurt endete 0:1, damit stand Gladbach im Finale.', array( 'E', 'K' ) ),
		array( 'Ligapokal', 'Halbfinale', 19730421, 0, 'Frankfurt', 0, 1, '', '0:1 verloren und trotzdem im Finale', 'Mit dem Hinspiel zusammen 3:2, damit stand Gladbach im Finale.', array( 'E', 'K' ) ),
		array( 'Ligapokal', 'Finale', 19730606, 0, 'HSV', 0, 4, '', 'Im Finale gibt es vier Gegentore', 'Der erste Ligapokal ging an den HSV. 17 Tage später gewann Gladbach dafür den DFB-Pokal. Einen zweiten Ligapokal gab es erst 1997.', array( 'K', 'W' ) ),
		array( 'Weltpokal', 'Hinspiel', 19780321, 0, 'Boca Juniors', 2, 2, 'Buenos Aires', 'Zwei Tore in der Bombonera', 'Der FC Liverpool hatte den Europapokal der Landesmeister gewonnen und wollte nicht antreten, also durfte der Verlierer des Finales. Das Rückspiel folgte erst am 1. August 1978 in Karlsruhe und ging 0:3 aus.', array( 'R', 'X' ) ),
		array( 'Weltpokal', 'Rückspiel', 19780801, 1, 'Boca Juniors', 0, 3, 'Karlsruhe', 'Nach 37 Minuten war der Weltpokal weg', 'Weil am Bökelberg gebaut wurde, war Karlsruhe der Ort für das Heimspiel. Mit dem 2:2 aus Buenos Aires zusammen stand es 2:5, und Boca nahm den Weltpokal mit nach Hause.', array( 'R', 'X' ) ),
		array( 'Supercup', 'Supercup', 19950805, 2, 'Dortmund', 0, 1, 'Düsseldorf', 'Ein Tor von Júlio César entscheidet', 'Der Meister gegen den Pokalsieger. Es blieb Gladbachs einziger Supercup.', array( 'D' ) ),
	) as $z ) {
		$aus[] = array(
			'saison'  => dct_spielzeit_von( $z[2] ),
			'wett'    => $z[0],
			'runde'   => $z[1],
			'datum'   => gmmktime( 12, 0, 0, intdiv( $z[2], 100 ) % 100, $z[2] % 100, intdiv( $z[2], 10000 ) ),
			'sicher'  => empty( $z[11] ),
			'heim'    => $z[3],
			'gegner'  => $z[4],
			'tore'    => $z[5],
			'gegen'   => $z[6],
			'lang'    => false,
			'elfer'   => null,
			'ort'     => $z[7],
			'hinweis' => '',
			'gruppe'  => 'Gruppenphase' === $z[1] ? 1 : 0,
			'zaehlt'  => true,
			'titel'   => $z[8],
			'satz'    => $z[9],
			'von'     => $z[10],
			'wann'    => $z[11] ?? '',
		);
	}
	return $aus;
}

/** Die Relegation 2011 zählt weder zur Liga noch zum Pokal. Aufgebaut wie dct_pokal(). */
function dct_relegation() {
	$aus = array();
	foreach ( array( array( 19, 'Hinspiel', 1, 1, 0 ), array( 25, 'Rückspiel', 0, 1, 1 ) ) as $r ) {
		$aus[] = array( 'saison' => 2010, 'wett' => 'Relegation', 'runde' => $r[1], 'datum' => gmmktime( 12, 0, 0, 5, $r[0], 2011 ), 'sicher' => true, 'heim' => $r[2], 'gegner' => 'Bochum', 'tore' => $r[3], 'gegen' => $r[4], 'lang' => false, 'elfer' => null, 'ort' => '', 'hinweis' => '', 'gruppe' => 0, 'zaehlt' => true );
	}
	return $aus;
}

/** Alle Spiele außerhalb von Liga, DFB-Pokal und Europapokal, das älteste zuerst. */
function dct_extraspiele() {
	return array_merge( dct_sonderspiele(), dct_relegation() );
}

/** Gehört ein Spielzettel zu Ligapokal, Weltpokal oder Supercup? */
function dct_ist_sonderspiel( $z ) {
	return isset( DCT_SONDER[ $z['wett'] ?? '' ] );
}

/** „Ligapokal, Viertelfinale“, „Supercup“ */
function dct_wett_runde( $s ) {
	return $s['wett'] . ( '' !== $s['runde'] && $s['runde'] !== $s['wett'] ? ', ' . $s['runde'] : '' );
}

/** Woher die Angaben zu einem dieser Spiele stammen, mit Links. */
function dct_sonder_quelle( $von ) {
	$cc   = ', Lizenz <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a>';
	$link = fn( $url, $text ) => '<a href="' . esc_url( $url ) . '" rel="noopener">' . esc_html( $text ) . '</a>';
	$alle = array(
		'W' => $link( 'https://de.wikipedia.org/wiki/DFB-Ligapokal_1972/73', 'Wikipedia' ) . $cc,
		'D' => $link( 'https://de.wikipedia.org/wiki/DFB-Supercup', 'Wikipedia' ) . $cc,
		'X' => $link( 'https://en.wikipedia.org/wiki/1977_Intercontinental_Cup', 'englische Wikipedia' ) . $cc,
		'R' => $link( 'https://www.rsssf.org/tablesi/intconclub77.html', 'RSSSF' ),
		'K' => $link( 'https://www.kicker.de/bor-moenchengladbach/spielplan/liga-pokal/1973', 'kicker' ),
		'S' => $link( 'https://strysio.de/1972-1973-die-komplette-saison/', 'Programmsammlung strysio.de' ),
		'B' => $link( 'https://blaue-daten.de/arminia-bielefeld-ligapokal/', 'Blaue Daten' ),
		'E' => $link( 'https://www.eintracht-archiv.de/1972.html', 'Eintracht-Archiv' ),
	);
	$text = 'Quellen: ' . dct_aufzaehlung( array_map( fn( $k ) => $alle[ $k ], $von ) ) . '. ';
	return in_array( 'S', $von, true ) ? 'Die Quellen nennen verschiedene Tage, deshalb steht hier nur der Monat. ' . $text : $text;
}

/**
 * Was Ligapokal, Weltpokal und Supercup für Gladbach waren, jedes Ergebnis mit Link zum Spielzettel. Der Text ist escaped.
 */
function dct_sonder_text( $wett ) {
	$url = array();
	foreach ( dct_sonderspiele() as $s ) {
		$url[ dct_tag( $s['datum'] ) ] = dct_pokal_zettel_url( $s );
	}
	$l = fn( $tag, $text ) => $url[ $tag ] ? '<a href="' . esc_url( $url[ $tag ] ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
	return array(
		'Ligapokal' => 'Die Bundesliga begann 1972 wegen der Olympischen Spiele erst im September, und damit im Sommer jemand Fußball spielt, gab es einen neuen Pokal. In der Gruppe verlor Gladbach kein Spiel: ' . $l( 19720802, '1:0' ) . ' und ' . $l( 19720826, '1:1' ) . ' gegen Rot-Weiss Essen, ' . $l( 19720809, '6:0' ) . ' und ' . $l( 19720815, '3:1' ) . ' gegen Schwarz-Weiß Essen, ' . $l( 19720812, '3:3' ) . ' und ' . $l( 19720819, '0:0' ) . ' gegen Duisburg. Über Bielefeld (' . $l( 19721011, '3:0' ) . ' und ' . $l( 19730116, '9:3' ) . ') und Frankfurt (' . $l( 19730403, '3:1' ) . ' und ' . $l( 19730421, '0:1' ) . ') ging es ins Finale. Dort gewann der HSV ' . $l( 19730606, '4:0' ) . '.',
		'Weltpokal' => 'Liverpool hatte 1977 das Finale gegen Gladbach gewonnen, wollte aber nicht gegen den Südamerikameister spielen. Also flog Gladbach nach Buenos Aires und holte bei den Boca Juniors ein ' . $l( 19780321, '2:2' ) . '. Das Rückspiel in Karlsruhe ging ' . $l( 19780801, '0:3' ) . ' verloren.',
		'Supercup'  => 'Als Pokalsieger durfte Gladbach gegen Meister Dortmund ran. In Düsseldorf kamen 40.000 Leute, Júlio César schoss das ' . $l( 19950805, '1:0' ) . ' für Dortmund.',
	)[ $wett ];
}

/** Ein Satz für die Seite der Spielzeit, leer, wenn es in ihr keins dieser Spiele gab. */
function dct_sonder_saison( $jahr ) {
	$da = array_values( array_unique( array_column( array_filter( dct_sonderspiele(), fn( $s ) => $s['saison'] === $jahr ), 'wett' ) ) );
	return $da ? '<div class="sonder__zeile"><h3>' . esc_html( $da[0] ) . '</h3><p>' . dct_sonder_text( $da[0] ) . '</p></div>' : '';
}

/** Abschnitt auf der Seite „Pokal“. */
function dct_sonder_abschnitt() {
	$html = '';
	foreach ( DCT_SONDER as $wett => $x ) {
		$html .= '<li><b>' . esc_html( $x[0] ) . '</b><h3>' . esc_html( $x[1] ) . '</h3><p>' . dct_sonder_text( $wett ) . '</p></li>';
	}
	return '<section class="sonder" aria-labelledby="p-sonder"><h2 class="ueberschrift" id="p-sonder">Drei Pokale für ein einziges Mal</h2><ol>' . $html . '</ol></section>';
}
