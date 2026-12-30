<?php
/**
 * Frühere Spielzeiten: Saisonkurve im Vergleich und die Duelle mit dem nächsten Gegner.
 *
 * In daten/spielzeiten.json stehen die Punkte nach jedem Spiel für alle Vereine seit 1995/96 und die Gladbacher
 * Ligaspiele seit 2008/09. Gebaut und geprüft wird die Datei mit werkzeuge/spielzeiten.py und werkzeuge/frueher.py.
 * Quellen: OpenLigaDB (ODbL 1.0), vor 2003/04 RSSSF.
 */
defined( 'ABSPATH' ) || exit;

function dct_zeiten() {
	static $daten = null;
	if ( $daten === null ) {
		$daten = wp_json_file_decode( get_template_directory() . '/daten/spielzeiten.json', array( 'associative' => true ) );
		$daten = is_array( $daten ) && ! empty( $daten['zeiten'] ) ? $daten : array( 'zeiten' => array(), 'gladbach' => array(), 'namen' => array() );
	}
	return $daten;
}

function dct_zeit_name( $jahr ) {
	return $jahr . '/' . substr( (string) ( $jahr + 1 ), 2 );
}

/**
 * Quellen der früheren Spielzeiten. RSSSF erlaubt die Übernahme, wenn die Verfasser genannt sind.
 */
function dct_zeiten_quelle() {
	return 'Frühere Spielzeiten: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, 1995/96 bis 2002/03 <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a> (Gwidon Naskrent, Frank Ballesteros, Daniel Dalence Garcia, Ken Butler, Karel Stokkermans, Pierre Winkler, Manuel Schmidt).';
}

/**
 * Kleine Zahlen als Wort, wie man sie im Satz schreibt.
 */
function dct_zahlwort( $n, $gross = false ) {
	$wort = array( 'null', 'eins', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf' )[ $n ] ?? (string) $n;
	return $gross ? mb_strtoupper( mb_substr( $wort, 0, 1 ) ) . mb_substr( $wort, 1 ) : $wort;
}

/**
 * Gladbachs Ligaspiele dieser Saison in der Reihenfolge, in der sie gespielt wurden.
 */
function dct_ligaspiele( $d, $gespielt = true ) {
	$liste = array_filter( $d['spiele'] ?? array(), fn( $s ) => ! $s['pokal'] && ( $gespielt ? (bool) $s['tore'] : ! $s['tore'] ) );
	usort( $liste, fn( $a, $b ) => array( $a['zeit'], $a['nummer'] ) <=> array( $b['zeit'], $b['nummer'] ) );
	return $liste;
}

/**
 * Punkte nach jedem Spiel dieser Saison: array( 0, 1, 4 ) nach drei Spielen.
 */
function dct_punkte_verlauf( $d ) {
	$summe = 0;
	$reihe = array();
	foreach ( dct_ligaspiele( $d ) as $s ) {
		$summe  += array( 'S' => 3, 'U' => 1, 'N' => 0 )[ dct_ausgang( $s )[0] ];
		$reihe[] = $summe;
	}
	return $reihe;
}

/**
 * Die früheren Gladbacher Spielzeiten: Jahr => array( Punkte nach jedem Spiel, Platz ).
 */
function dct_gladbach_zeiten( $vor ) {
	$liste = array();
	foreach ( dct_zeiten()['zeiten'] as $z ) {
		foreach ( $z['vereine'] as $i => $v ) {
			if ( DCT_VEREIN === $v[0] && $z['jahr'] < $vor ) {
				$liste[ $z['jahr'] ] = array( $v[1], $i + 1 );
			}
		}
	}
	return $liste;
}

/**
 * Saisonkurve im Vergleich. Eine frühere Spielzeit ist hervorgehoben, die anderen bleiben grau im Hintergrund.
 */
function dct_saisonvergleich( $d ) {
	$wir   = ( $d['liga'] ?? 'bl1' ) === 'bl1' ? dct_punkte_verlauf( $d ) : array();
	$n     = count( $wir );
	$frueh = $n ? dct_gladbach_zeiten( $d['jahr'] ) : array();
	if ( $n < 3 || $n > 34 || count( $frueh ) < 5 ) {
		return '';
	}
	$punkte = end( $wir );
	$damals = array_map( fn( $z ) => $z[0][ $n - 1 ], $frueh );
	$tiefer = count( array_filter( $damals, fn( $p ) => $p < $punkte ) );
	$hoeher = count( array_filter( $damals, fn( $p ) => $p > $punkte ) );
	$seit   = dct_zeit_name( array_key_first( $frueh ) );
	if ( $hoeher === count( $frueh ) ) {
		$titel = "Nach $n Spielen hatte Gladbach seit $seit noch nie so wenige Punkte";
	} elseif ( $tiefer === count( $frueh ) ) {
		$titel = "Nach $n Spielen hatte Gladbach seit $seit noch nie so viele Punkte";
	} elseif ( $tiefer <= $hoeher ) {
		$titel = "Nur " . dct_menge( $tiefer, 'Saison', 'Spielzeiten' ) . " seit $seit " . ( 1 === $tiefer ? 'begann' : 'begannen' ) . ' für Gladbach noch schlechter';
		$titel = $tiefer ? $titel : "So wenige Punkte hatte Gladbach nach $n Spielen seit $seit nur selten";
	} else {
		$titel = "In $tiefer von " . count( $frueh ) . " Spielzeiten seit $seit hatte Gladbach nach $n Spielen weniger Punkte";
	}
	// Vorgewählt ist von den drei Spielzeiten, die nach gleich vielen Spielen am nächsten dran waren, die mit dem besten Ende.
	uasort( $damals, fn( $a, $b ) => abs( $a - $punkte ) <=> abs( $b - $punkte ) );
	$nah = array_keys( array_slice( $damals, 0, 3, true ) );
	usort( $nah, fn( $a, $b ) => end( $frueh[ $b ][0] ) <=> end( $frueh[ $a ][0] ) );
	$wahl = $nah[0];
	$hoch = max( 40, (int) ceil( max( array_map( fn( $z ) => end( $z[0] ), $frueh ) ) / 10 ) * 10 );
	$weg  = function ( $reihe ) use ( $hoch ) {
		$pfad = 'M0 ' . $hoch;
		foreach ( $reihe as $i => $p ) {
			$pfad .= 'L' . ( $i + 1 ) . ' ' . ( $hoch - $p );
		}
		return $pfad;
	};
	$satz = fn( $jahr, $z ) => dct_zeit_name( $jahr ) . ': ' . dct_menge( $z[0][ $n - 1 ], 'Punkt', 'Punkte' ) . " nach $n Spielen, " . end( $z[0] ) . ' am Ende, Platz ' . $z[1] . '.';

	$linien = '';
	$felder = '';
	foreach ( $frueh as $jahr => $z ) {
		$linien .= '<path class="alt' . ( $jahr === $wahl ? ' ist-gewaehlt' : '' ) . '" data-jahr="' . $jahr . '" d="' . $weg( $z[0] ) . '"/>';
	}
	foreach ( array_reverse( $frueh, true ) as $jahr => $z ) {
		$felder .= '<option value="' . $jahr . '" data-ende="' . (int) end( $z[0] ) . '" data-satz="' . esc_attr( $satz( $jahr, $z ) ) . '"' . selected( $jahr, $wahl, false ) . '>' . esc_html( dct_zeit_name( $jahr ) . ', Platz ' . $z[1] ) . '</option>';
	}
	$hilfe = '';
	for ( $y = 0; $y <= $hoch; $y += 20 ) {
		$hilfe .= '<span class="kurve-y" style="bottom:' . round( $y / $hoch * 100, 2 ) . '%">' . $y . '</span>';
	}
	$gitter = '';
	for ( $y = 0; $y <= $hoch; $y += 20 ) {
		$gitter .= '<path class="hilfe" d="M0 ' . ( $hoch - $y ) . 'H34"/>';
	}
	$ende = end( $frueh[ $wahl ][0] );
	return '<section class="damals" id="vergleich" aria-labelledby="s-vergleich"><h2 class="ueberschrift" id="s-vergleich">' . esc_html( $titel ) . '</h2>'
		. '<div class="damals__innen"><figure class="damals__bild" data-hoch="' . $hoch . '"><p class="unterzeile">Gladbachs Punkte nach jedem Spiel, Bundesliga seit ' . esc_html( $seit ) . '</p>'
		. '<div class="verlauf verlauf--damals"><div class="verlauf__feld">' . $hilfe . '<svg viewBox="0 0 34 ' . $hoch . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $gitter . '<g class="fruehere">' . $linien . '</g><path class="linie--a" d="' . $weg( $wir ) . '"/></svg>'
		. '<span class="kurve-punkt" style="left:' . round( $n / 34 * 100, 2 ) . '%;bottom:' . round( $punkte / $hoch * 100, 2 ) . '%"></span>'
		. '<p class="kurve-wir" style="left:' . round( $n / 34 * 100, 2 ) . '%;bottom:' . round( $punkte / $hoch * 100, 2 ) . '%"><b>' . (int) $punkte . '</b> ' . esc_html( dct_zeit_name( $d['jahr'] ) ) . '</p>'
		. '<p class="kurve-ende" aria-hidden="true" style="bottom:' . round( $ende / $hoch * 100, 2 ) . '%"><b>' . (int) $ende . '</b><span>' . esc_html( dct_zeit_name( $wahl ) ) . '</span></p></div>'
		. '<p class="verlauf__achse" aria-hidden="true"><span>Start</span><span style="left:29.4%">10</span><span style="left:58.8%">20</span><span>34. Spiel</span></p></div><figcaption class="klein">' . dct_zeiten_quelle() . '</figcaption></figure>'
		. '<div class="damals__wahl"><p><label for="damals-jahr">Vergleichen mit</label> <select id="damals-jahr" autocomplete="off">' . $felder . '</select></p>'
		. '<p class="damals__wir"><b>' . esc_html( dct_zeit_name( $d['jahr'] ) ) . ':</b> ' . esc_html( dct_menge( $punkte, 'Punkt', 'Punkte' ) . " nach $n Spielen." ) . '</p>'
		. '<p class="damals__satz" aria-live="polite">' . esc_html( $satz( $wahl, $frueh[ $wahl ] ) ) . '</p></div></div></section>';
}

/**
 * Alle Ligaspiele gegen einen Verein seit 2008/09, das jüngste zuerst: array( Zeit, heim, wir, die ).
 */
function dct_duell_liste( $id ) {
	$d     = dct_saison();
	$liste = array();
	foreach ( dct_zeiten()['gladbach'] as $s ) {
		if ( $s[3] === $id && ( ! $d || $s[0] < $d['jahr'] ) ) {
			$liste[] = array( strtotime( $s[2] . ' 12:00' ), (bool) $s[4], $s[5], $s[6] );
		}
	}
	foreach ( $d ? dct_ligaspiele( $d ) : array() as $s ) {
		if ( ( $s['gegner_id'] ?? 0 ) === $id ) {
			$liste[] = array( $s['zeit'], $s['heim'], $s['tore'][ $s['heim'] ? 0 : 1 ], $s['tore'][ $s['heim'] ? 1 : 0 ] );
		}
	}
	usort( $liste, fn( $a, $b ) => $b[0] <=> $a[0] );
	return $liste;
}

function dct_duelle( $id, $name, $stufe = 'h2' ) {
	$liste = dct_duell_liste( (int) $id );
	$n     = count( $liste );
	if ( $n < 2 ) {
		return '';
	}
	$zahl = array( 'S' => 0, 'U' => 0, 'N' => 0 );
	$tore = array( 0, 0 );
	$html = '';
	foreach ( $liste as $i => $s ) {
		$a = $s[2] > $s[3] ? array( 'S', 'Sieg' ) : ( $s[2] === $s[3] ? array( 'U', 'Unentschieden' ) : array( 'N', 'Niederlage' ) );
		++$zahl[ $a[0] ];
		$tore[0] += $s[2];
		$tore[1] += $s[3];
		if ( $i < 5 ) {
			$html .= '<li class="ist-' . strtolower( $a[0] ) . '"><b title="' . esc_attr( $a[1] ) . '">' . $a[0] . '</b><span>' . (int) $s[2] . ':' . (int) $s[3] . '</span><small>' . esc_html( $s[1] ? 'zu Hause' : 'auswärts' ) . '<br><time datetime="' . esc_attr( wp_date( 'Y-m-d', $s[0] ) ) . '">' . esc_html( wp_date( 'j.n.Y', $s[0] ) ) . '</time></small></li>';
		}
	}
	$namen = array( 'S' => 'gewonnen', 'U' => 'remis', 'N' => 'verloren' );
	$leiste = '';
	foreach ( $zahl as $k => $w ) {
		$leiste .= $w ? '<li class="ist-' . strtolower( $k ) . '" style="flex-grow:' . $w . '"><b>' . $w . '</b> <span>' . $namen[ $k ] . '</span></li>' : '';
	}
	$titel = $zahl['S'] ? "Gegen $name gewann Gladbach " . $zahl['S'] . " von $n Ligaspielen" : "Gegen $name hat Gladbach seit 2008/09 nicht gewonnen";
	return '<section class="duelle"><' . $stufe . ' class="ueberschrift">' . esc_html( $titel ) . '</' . $stufe . '><p class="unterzeile">Bundesliga seit 2008/09, ' . (int) $tore[0] . ':' . (int) $tore[1] . ' Tore</p>'
		. '<ol class="duelle__bilanz" aria-label="Bilanz">' . $leiste . '</ol><p class="rubrik">Die letzten ' . ( $n < 5 ? $n : 'fünf' ) . ' Duelle</p><ol class="duelle__letzte">' . $html . '</ol>'
		. '<p class="klein">Ergebnisse aus Gladbacher Sicht. Daten: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a></p></section>';
}

/**
 * [duelle] zeigt die Bilanz gegen den nächsten Gegner, [duelle gegner="Bayern"] gegen einen bestimmten.
 */
add_shortcode( 'duelle', function ( $a ) {
	$a    = shortcode_atts( array( 'gegner' => '' ), $a, 'duelle' );
	$name = sanitize_text_field( $a['gegner'] );
	if ( '' === $name ) {
		$n = dct_naechstes_spiel();
		return $n && ! empty( $n['gegner_id'] ) ? dct_duelle( $n['gegner_id'], $n['gegner'], 'h3' ) : '';
	}
	$id = array_search( $name, dct_zeiten()['namen'], true );
	return $id ? dct_duelle( $id, $name, 'h3' ) : '';
} );
