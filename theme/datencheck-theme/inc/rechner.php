<?php
/**
 * Rettungsrechner: Leser tippen die restlichen Ligaspiele durch und sehen, in wie vielen
 * früheren Spielzeiten die Punkte gereicht hätten. Gerechnet wird im Browser, gespeichert wird nichts.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Punkte der Plätze 15 bis 17 am Saisonende: Jahr => array( 15., 16., 17. ).
 */
function dct_grenzen() {
	static $liste = null;
	if ( $liste !== null ) {
		return $liste;
	}
	$liste = array();
	foreach ( dct_zeiten()['zeiten'] as $z ) {
		$liste[ $z['jahr'] ] = array_map( fn( $i ) => end( $z['vereine'][ $i ][1] ), array( 14, 15, 16 ) );
	}
	return $liste;
}

/**
 * Was ein Verein aus den letzten Spielen einer früheren Saison geholt hat, als Folge von S, U und N.
 */
function dct_endspurt( $jahr, $verein, $spiele ) {
	foreach ( dct_zeiten()['zeiten'] as $z ) {
		foreach ( $jahr === $z['jahr'] ? $z['vereine'] : array() as $v ) {
			if ( $v[0] === $verein ) {
				$folge = '';
				foreach ( $v[1] as $i => $p ) {
					$folge .= array( 0 => 'N', 1 => 'U', 3 => 'S' )[ $p - ( $i ? $v[1][ $i - 1 ] : ( $p < 0 ? -3 : 0 ) ) ];
				}
				return $spiele ? substr( $folge, -$spiele ) : '';
			}
		}
	}
	return '';
}

/**
 * Vereine, die nach gleich vielen Spielen höchstens so viele Punkte hatten:
 * array( Name, Jahr, Punkte damals, Punkte am Ende, Platz ), die mit den meisten Punkten am Ende zuerst.
 */
function dct_aehnliche( $n, $punkte ) {
	$liste = array();
	foreach ( dct_zeiten()['zeiten'] as $z ) {
		foreach ( $z['vereine'] as $i => $v ) {
			if ( $n && $v[1][ $n - 1 ] <= $punkte ) {
				$liste[] = array( dct_zeiten()['namen'][ $v[0] ] ?? '', $z['jahr'], $v[1][ $n - 1 ], end( $v[1] ), $i + 1 );
			}
		}
	}
	usort( $liste, fn( $a, $b ) => array( $b[3], $a[1] ) <=> array( $a[3], $b[1] ) );
	return $liste;
}

/**
 * Was bis zur Zielmarke fehlt, als Satz mit Leerzeichen davor: $fehlt Punkte in $n Spielen, bisher $schnitt pro Spiel.
 */
function dct_ziel_satz( $fehlt, $n, $schnitt ) {
	if ( $fehlt <= 0 ) {
		return ' So viele hat Gladbach schon.';
	}
	if ( $fehlt > 3 * $n ) {
		return ' So viele kann Gladbach nicht mehr erreichen.';
	}
	if ( 1 === $n ) {
		return 1 === $fehlt ? ' Dafür braucht Gladbach im letzten Spiel noch einen Punkt.' : ' Dafür muss Gladbach das letzte Spiel gewinnen.';
	}
	return ' Dafür braucht Gladbach noch ' . number_format( $fehlt / $n, 1, ',', '' ) . ' Punkte pro Spiel.' . ( $schnitt > 0 || $n < 34 ? ' Bisher sind es ' . number_format( $schnitt, 1, ',', '' ) . '.' : '' );
}

/**
 * Der Punktestand, der in mindestens drei von vier Spielzeiten zum direkten Klassenerhalt gereicht hätte.
 *
 * Wer von einem Abstiegsplatz kommt, braucht mehr Punkte als der damalige 15.: Den 16. zu überholen genügt nicht,
 * denn dann rutscht der eine Reihe tiefer und man steht selbst auf Platz 16.
 */
function dct_ziel( $grenzen ) {
	$letzter = array_column( $grenzen, 0 );
	sort( $letzter );
	$ziel = $letzter[ (int) ceil( count( $letzter ) * .75 ) - 1 ] + 1;
	return array( $ziel, count( array_filter( $letzter, fn( $p ) => $p < $ziel ) ) );
}

/**
 * Jede Spielzeit als Kästchen über der Punktzahl, die der Fünfzehnte damals hatte.
 */
function dct_grenzbild( $grenzen, $punkte ) {
	$letzter = array_column( $grenzen, 0 );
	$von     = min( $letzter ) - 1;
	$bis     = max( $letzter ) + 1;
	$hoehe   = array();
	$html    = '';
	uasort( $grenzen, fn( $a, $b ) => $a[1] <=> $b[1] );
	foreach ( $grenzen as $jahr => $g ) {
		$hoehe[ $g[0] ] = ( $hoehe[ $g[0] ] ?? 0 ) + 1;
		$art   = $punkte > $g[0] ? 'ist-drin' : ( $punkte > $g[1] ? 'ist-relegation' : '' );
		$html .= '<i class="' . $art . '" data-p="' . (int) $g[0] . '" data-q="' . (int) $g[1] . '" style="grid-column:' . ( $g[0] - $von + 1 ) . ';grid-row:' . ( -1 - $hoehe[ $g[0] ] ) . '" title="' . esc_attr( dct_zeit_name( $jahr ) . ': Der 15. hatte ' . $g[0] . ' Punkte, der 16. ' . $g[1] ) . '"></i>';
	}
	$achse = '';
	for ( $p = (int) ceil( $von / 5 ) * 5; $p <= $bis; $p += 5 ) {
		$achse .= '<span style="grid-column:' . ( $p - $von + 1 ) . '">' . $p . '</span>';
	}
	return '<div class="grenze' . ( $punkte < $von ? ' ist-links' : '' ) . '" data-von="' . $von . '" data-bis="' . $bis . '" style="--n:' . ( $bis - $von + 1 ) . ';--h:' . max( $hoehe ) . ';--p:' . max( 0, min( $bis - $von + 1, $punkte - $von ) ) . '" aria-hidden="true"><div class="grenze__feld">' . $html . '<b class="grenze__wir"><span>' . (int) $punkte . '</span></b></div><p class="grenze__achse">' . $achse . '</p></div>';
}

/**
 * Link zum Rechner, sobald es die Seite gibt und noch Ligaspiele offen sind.
 */
function dct_rechner_link() {
	$seite = dct_seite( 'rettungsrechner' );
	$d     = dct_saison();
	return $seite && $d && 'publish' === get_post_status( $seite ) && ( $d['liga'] ?? 'bl1' ) === 'bl1' && dct_ligaspiele( $d, false ) && dct_platz( $d ) >= 12 ? get_permalink( $seite ) : '';
}

/**
 * Einladung zum Rechner für Startseite, Saison-Seite und Beiträge.
 */
function dct_rechner_hinweis( $stufe = 'h2', $art = '' ) {
	$link = dct_rechner_link();
	$d    = dct_saison();
	$p    = $link && 'text' !== $art ? dct_prognose() : null;
	// Ist Gladbach so gut wie gerettet, braucht außerhalb der Beiträge niemand mehr zu rechnen.
	if ( ! $link || ( $p && dct_prognose_jetzt( $p )[2] >= 99 ) ) {
		return '';
	}
	$wir    = $d['tabelle'][ dct_platz( $d ) - 1 ];
	$offen  = count( dct_ligaspiele( $d, false ) );
	$ziel   = dct_ziel( dct_grenzen() );
	$jahre  = count( dct_grenzen() );
	$fehlen = $ziel[0] - $wir['punkte'];
	return '<section class="hinweis' . ( $art ? " hinweis--$art" : '' ) . '"><div class="hinweis__innen"><div><' . $stufe . ' class="ueberschrift"><a href="' . esc_url( $link ) . '">Reicht das noch?</a></' . $stufe . '>'
		. '<p>' . esc_html( $fehlen > 0 ? "{$ziel[0]} Punkte hätten in {$ziel[1]} von $jahre Spielzeiten für den direkten Klassenerhalt gereicht. Gladbach fehlen dafür noch $fehlen, bei " . dct_menge( $offen, 'offenen Spiel', 'offenen Spielen' ) . '.' : 'Tipp die restlichen Spiele durch und sieh, was früher gereicht hätte.' ) . '</p>'
		. '<p><a class="knopf" href="' . esc_url( $link ) . '">Selbst durchrechnen</a></p></div><figure>' . dct_grenzbild( dct_grenzen(), $ziel[0] ) . '<figcaption>So viele Punkte hatte der 15. am Ende, der Letzte, der sicher drinbleibt. Jedes Kästchen ist eine Spielzeit seit ' . esc_html( dct_zeit_name( array_key_first( dct_grenzen() ) ) ) . ', grün sind die, in denen ' . (int) $ziel[0] . ' Punkte gereicht hätten.</figcaption></figure></div></section>';
}
add_shortcode( 'rettungsrechner', fn() => dct_rechner_hinweis( 'h3', 'text' ) );
