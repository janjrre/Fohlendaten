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
 * „Das einzige Ligaspiel“, „Beide Ligaspiele“, „Alle sechs Ligaspiele“, „Alle 116 Ligaspiele“.
 */
function dct_alle( $n, $eins, $viele ) {
	return 1 === $n ? "Das einzige $eins" : ( 2 === $n ? 'Beide ' : 'Alle ' . dct_zahlwort( $n ) . ' ' ) . $viele;
}

/**
 * „einmal“, „fünfmal“, ab dreizehn „13-mal“.
 */
function dct_mal( $n, $gross = false ) {
	$wort = $n < 13 ? ( 1 === $n ? 'ein' : dct_zahlwort( $n ) ) . 'mal' : "$n-mal";
	return $gross ? mb_strtoupper( mb_substr( $wort, 0, 1 ) ) . mb_substr( $wort, 1 ) : $wort;
}

/**
 * Siege, Remis und Niederlagen als Balken, dessen Teile genau so breit sind wie ihre Zahlen, und als Satz darunter.
 */
function dct_bilanz_html( $s, $u, $n ) {
	return '<div class="gegen__balken" aria-hidden="true">' . dct_bilanz_balken( array( $s, $u, $n ), true ) . '</div><p class="screen-reader-text">' . esc_html( dct_menge( $s, 'Sieg', 'Siege' ) . ", $u Remis, " . dct_menge( $n, 'Niederlage', 'Niederlagen' ) ) . '</p>'
		. '<ul class="gegen__legende" aria-hidden="true">' . ( $s ? '<li class="ist-s">' . ( 1 === $s ? 'Sieg' : 'Siege' ) . '</li>' : '' ) . ( $u ? '<li class="ist-u">Remis</li>' : '' ) . ( $n ? '<li class="ist-n">' . ( 1 === $n ? 'Niederlage' : 'Niederlagen' ) . '</li>' : '' ) . '</ul>';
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
 * Die früheren Bundesliga-Spielzeiten Gladbachs seit 1965: Jahr => array( Punkte nach jedem Spiel, Platz ).
 * Ein Sieg zählt überall drei Punkte, auch vor 1995. Die Jahre in der 2. Liga fehlen.
 */
function dct_gladbach_zeiten( $vor ) {
	$liste = array();
	foreach ( dct_archiv()['zeiten'] as $z ) {
		if ( 1 === $z[1] && $z[0] < $vor ) {
			$liste[ $z[0] ] = array( array(), $z[2] );
		}
	}
	$spiele = array_map( 'dct_archiv_spiel', dct_archiv()['spiele'] );
	usort( $spiele, fn( $a, $b ) => $a['datum'] <=> $b['datum'] );
	foreach ( $spiele as $s ) {
		$jahr = (int) gmdate( 'Y', $s['datum'] ) - ( (int) gmdate( 'n', $s['datum'] ) < 7 ? 1 : 0 );
		if ( isset( $liste[ $jahr ] ) ) {
			$liste[ $jahr ][0][] = ( $liste[ $jahr ][0] ? end( $liste[ $jahr ][0] ) : 0 ) + array( 0, 1, 3 )[ ( $s['tore'] <=> $s['gegen'] ) + 1 ];
		}
	}
	return array_filter( $liste, fn( $z ) => count( $z[0] ) >= 34 );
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
	} elseif ( ! $tiefer ) {
		$titel = "Weniger Punkte hatte Gladbach nach $n Spielen seit $seit nie";
	} elseif ( $tiefer * 4 <= count( $frueh ) ) {
		$titel = 'Nur ' . dct_menge( $tiefer, 'Saison', 'Spielzeiten' ) . " seit $seit " . ( $n < 18 ? ( 1 === $tiefer ? 'begann' : 'begannen' ) . ' für Gladbach noch schlechter' : ( 1 === $tiefer ? 'war' : 'waren' ) . " nach $n Spielen noch schlechter" );
	} else {
		$titel = "In $tiefer von " . count( $frueh ) . " Spielzeiten seit $seit hatte Gladbach nach $n Spielen weniger Punkte";
	}
	// Vorgewählt ist von den drei Spielzeiten, die nach gleich vielen Spielen am nächsten dran waren, die mit dem besten Ende.
	uasort( $damals, fn( $a, $b ) => abs( $a - $punkte ) <=> abs( $b - $punkte ) );
	$nah = array_keys( array_slice( $damals, 0, 3, true ) );
	usort( $nah, fn( $a, $b ) => $frueh[ $b ][0][33] <=> $frueh[ $a ][0][33] );
	$wahl = $nah[0];
	// 1991/92 hatte die Liga 20 Vereine und 38 Spieltage, die Kurve endet auch da nach 34 Spielen.
	$nach = fn( $z ) => $z[0][33];
	$hoch = max( 40, (int) ceil( max( array_map( $nach, $frueh ) ) / 10 ) * 10 );
	$weg  = function ( $reihe ) use ( $hoch ) {
		$pfad = 'M0 ' . $hoch;
		foreach ( array_slice( $reihe, 0, 34 ) as $i => $p ) {
			$pfad .= 'L' . ( $i + 1 ) . ' ' . ( $hoch - $p );
		}
		return $pfad;
	};
	$satz = fn( $jahr, $z ) => dct_zeit_name( $jahr ) . ': ' . dct_menge( $z[0][ $n - 1 ], 'Punkt', 'Punkte' ) . " nach $n Spielen, " . end( $z[0] ) . ' am Ende' . ( count( $z[0] ) > 34 ? ' (nach ' . count( $z[0] ) . ' Spielen)' : '' ) . ', ' . ( 1 === $z[1] ? 'Deutscher Meister' : 'Platz ' . $z[1] ) . '.';

	$linien = '';
	$felder = '';
	foreach ( $frueh as $jahr => $z ) {
		$linien .= '<path class="alt' . ( $jahr === $wahl ? ' ist-gewaehlt' : '' ) . '" data-jahr="' . $jahr . '" d="' . $weg( $z[0] ) . '"/>';
	}
	foreach ( array_reverse( $frueh, true ) as $jahr => $z ) {
		$felder .= '<option value="' . $jahr . '" data-ende="' . (int) $nach( $z ) . '" data-satz="' . esc_attr( $satz( $jahr, $z ) ) . '"' . selected( $jahr, $wahl, false ) . '>' . esc_html( dct_zeit_name( $jahr ) . ', ' . ( 1 === $z[1] ? 'Meister' : 'Platz ' . $z[1] ) ) . '</option>';
	}
	$hilfe = '';
	for ( $y = 0; $y <= $hoch; $y += 20 ) {
		$hilfe .= '<span class="kurve-y" style="bottom:' . round( $y / $hoch * 100, 2 ) . '%">' . $y . '</span>';
	}
	$gitter = '';
	for ( $y = 0; $y <= $hoch; $y += 20 ) {
		$gitter .= '<path class="hilfe" d="M0 ' . ( $hoch - $y ) . 'H34"/>';
	}
	$ende  = $nach( $frueh[ $wahl ] );
	$kurz  = '';
	$letzt = array_key_last( $frueh );
	foreach ( array( 1969 => 'Erster Titel', 1998 => 'Abstieg 1999', 2010 => 'Rettung 2011', $letzt => 'Vorige Saison' ) as $jahr => $wort ) {
		$kurz .= isset( $frueh[ $jahr ] ) ? '<button type="button" hidden data-jahr="' . (int) $jahr . '" aria-pressed="' . ( $jahr === $wahl ? 'true' : 'false' ) . '">' . esc_html( $wort ) . '</button>' : '';
	}
	return '<section class="damals" id="vergleich" aria-labelledby="s-vergleich"><h2 class="ueberschrift" id="s-vergleich">' . esc_html( $titel ) . '</h2>'
		. '<div class="damals__innen"><figure class="damals__bild" data-hoch="' . $hoch . '"><p class="unterzeile">Gladbachs Punkte nach jedem Spiel, Bundesliga seit ' . esc_html( $seit ) . '. Ein Sieg zählt überall drei Punkte, auch vor 1995.</p>'
		. '<div class="verlauf verlauf--damals"><div class="verlauf__feld">' . $hilfe . '<svg viewBox="0 0 34 ' . $hoch . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $gitter . '<g class="fruehere">' . $linien . '</g><path class="linie--a" d="' . $weg( $wir ) . '"/></svg>'
		. '<span class="kurve-punkt" style="left:' . round( $n / 34 * 100, 2 ) . '%;bottom:' . round( $punkte / $hoch * 100, 2 ) . '%"></span>'
		. '<p class="kurve-wir' . ( $n > 20 ? ' ist-spaet' . ( $tiefer > $hoeher ? ' ist-oben' : '' ) : '' ) . '" style="left:' . round( $n / 34 * 100, 2 ) . '%;--x:' . round( $n / 34 * 100, 2 ) . '%;bottom:' . round( $punkte / $hoch * 100, 2 ) . '%"><b>' . (int) $punkte . '</b> ' . esc_html( dct_zeit_name( $d['jahr'] ) ) . '</p>'
		. '<p class="kurve-ende" aria-hidden="true" style="bottom:' . round( $ende / $hoch * 100, 2 ) . '%"><b>' . (int) $ende . '</b><span>' . esc_html( dct_zeit_name( $wahl ) ) . '</span></p></div>'
		. '<p class="verlauf__achse" aria-hidden="true"><span>Start</span><span style="left:29.4%">10</span><span style="left:58.8%">20</span><span>34. Spiel</span></p></div><figcaption class="klein">' . dct_archiv_quelle() . '</figcaption></figure>'
		. '<div class="damals__wahl"><p><label for="damals-jahr">Vergleichen mit</label> <select id="damals-jahr" autocomplete="off">' . $felder . '</select></p>'
		. '<p class="damals__kurz">' . $kurz . '</p>'
		. '<p class="damals__wir"><b>' . esc_html( dct_zeit_name( $d['jahr'] ) ) . ':</b> ' . esc_html( dct_menge( $punkte, 'Punkt', 'Punkte' ) . " nach $n Spielen." ) . '</p>'
		. '<p class="damals__satz" aria-live="polite">' . esc_html( $satz( $wahl, $frueh[ $wahl ] ) ) . '</p>'
		. '<p><button type="button" class="archiv__leeren" data-bild hidden data-n="' . (int) $n . '" data-punkte="' . (int) $punkte . '" data-saison="' . esc_attr( dct_zeit_name( $d['jahr'] ) ) . '">Als Bild teilen</button></p>' . ( dct_seite_url( 'saisonvergleich' ) ? '<p class="damals__mehr"><a href="' . esc_url( dct_seite_url( 'saisonvergleich' ) ) . '">Welche Saisons dieser am ähnlichsten waren</a></p>' : '' ) . '</div></div></section>';
}

/**
 * Alle Ligaspiele gegen einen Verein seit 1965, das jüngste zuerst, im Format von dct_archiv_spiel().
 * Der MSV Duisburg hieß bis 1967 Meidericher SV.
 */
function dct_duell_liste( $name ) {
	// Wer noch nie in der Liga gegen Gladbach gespielt hat, steht nicht im Archiv. Dann zählt der Name selbst.
	$kenne  = fn( $n ) => dct_archiv_verein( $n ) ?: mb_strtolower( trim( $n ) );
	$verein = $kenne( $name );
	$d     = dct_saison();
	$liste = array();
	$namen = 'Duisburg' === $verein ? array( 'Duisburg', 'Meiderich' ) : array( $verein );
	$bis   = 0;
	foreach ( dct_archiv()['spiele'] as $z ) {
		$s   = dct_archiv_spiel( $z );
		$bis = max( $bis, $s['datum'] );
		if ( in_array( $s['gegner'], $namen, true ) ) {
			$liste[] = $s;
		}
	}
	foreach ( $d ? dct_ligaspiele( $d ) : array() as $s ) {
		if ( $s['zeit'] > $bis + DAY_IN_SECONDS && $kenne( $s['gegner'] ) === $verein ) {
			$liste[] = dct_laufendes_spiel( $s );
		}
	}
	usort( $liste, fn( $a, $b ) => $b['datum'] <=> $a['datum'] );
	return $liste;
}

/**
 * Gladbachs Tore in einem Spiel der laufenden Saison, geschrieben wie im Archiv: „Kleindienst 50; Tietz 18, 45+2 E“. Leer, solange die
 * Torfolge nicht zum Ergebnis passt.
 */
function dct_laufende_schuetzen( $s ) {
	$tore = array_filter( $s['lauf'] ?? array(), fn( $t ) => $t[2] === $s['heim'] );
	if ( count( $tore ) !== $s['tore'][ $s['heim'] ? 0 : 1 ] ) {
		return '';
	}
	$aus = array();
	foreach ( $tore as $t ) {
		$aus[ 'Eigentor' === $t[4] ? 'Eigentor' : dct_zettel_schuetze( $s, $t ) ][] = ( $t[1] && $t[0] > 45 ? '45+' . ( $t[0] - 45 ) : $t[0] ) . ( 'Elfmeter' === $t[4] ? ' E' : '' );
	}
	return implode( '; ', array_map( fn( $name, $minuten ) => $name . ' ' . implode( ', ', $minuten ), array_keys( $aus ), $aus ) );
}

/**
 * Ein Spiel der laufenden Saison im Format des Archivs.
 */
function dct_laufendes_spiel( $s ) {
	return array( 'datum' => $s['zeit'], 'heim' => $s['heim'], 'gegner' => $s['gegner'], 'tore' => $s['tore'][ $s['heim'] ? 0 : 1 ], 'gegen' => $s['tore'][ $s['heim'] ? 1 : 0 ], 'schuetzen' => dct_laufende_schuetzen( $s ), 'sicher' => true );
}

function dct_duelle( $name, $stufe = 'h2' ) {
	$liste = dct_duell_liste( $name );
	$n     = count( $liste );
	if ( $n < 2 ) {
		return '';
	}
	$zahl  = array( 'S' => 0, 'U' => 0, 'N' => 0 );
	$tore  = array( 0, 0 );
	$fuenf = '';
	$alle  = '';
	$hoch  = null;
	$zeit  = fn( $s ) => $s['sicher'] ? wp_date( 'j.n.Y', $s['datum'] ) : wp_date( 'n/Y', $s['datum'] );
	foreach ( $liste as $i => $s ) {
		$a = $s['tore'] > $s['gegen'] ? array( 'S', 'Sieg' ) : ( $s['tore'] === $s['gegen'] ? array( 'U', 'Unentschieden' ) : array( 'N', 'Niederlage' ) );
		++$zahl[ $a[0] ];
		$tore[0] += $s['tore'];
		$tore[1] += $s['gegen'];
		if ( 'S' === $a[0] && ( ! $hoch || array( $s['tore'] - $s['gegen'], $s['tore'] ) > array( $hoch['tore'] - $hoch['gegen'], $hoch['tore'] ) ) ) {
			$hoch = $s;
		}
		$ort = $s['heim'] ? 'zu Hause' : 'auswärts';
		if ( $i < 5 ) {
			$url    = $s['sicher'] ? dct_zettel_am( $s['datum'] ) : '';
			$fuenf  = '<li class="ist-' . strtolower( $a[0] ) . '"><b title="' . esc_attr( $a[1] ) . '"><span class="screen-reader-text">' . esc_html( $a[1] ) . ': </span>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b> <small>' . ( $url ? '<a href="' . esc_url( $url ) . '">' : '' ) . $ort . '<br>' . esc_html( $zeit( $s ) ) . ( $url ? '</a>' : '' ) . '</small></li>' . $fuenf;
		}
		$alle .= '<li class="ist-' . strtolower( $a[0] ) . '"><b>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b> ' . $ort . ' <small>' . esc_html( $zeit( $s ) ) . '</small></li>';
	}
	$seit  = wp_date( 'Y', end( $liste )['datum'] );
	$ganz  = dct_duell_link( $name );
	$titel = $zahl['S'] ? 'Gegen ' . dct_gegner_den( $name ) . ' gewann Gladbach ' . $zahl['S'] . " von $n Ligaspielen" : 'Gegen ' . dct_gegner_den( $name ) . ' hat Gladbach in der Liga noch nie gewonnen';
	return '<section class="duelle"><' . $stufe . ' class="ueberschrift">' . esc_html( $titel ) . '</' . $stufe . '><p class="unterzeile">' . esc_html( "Alle Ligaspiele seit $seit, " . $tore[0] . ':' . $tore[1] . ' Tore.' . ( $hoch ? ' Höchster Sieg: ' . $hoch['tore'] . ':' . $hoch['gegen'] . ( $hoch['heim'] ? ' zu Hause' : ' auswärts' ) . ', ' . wp_date( 'Y', $hoch['datum'] ) . '.' : '' ) ) . '</p>'
		. dct_bilanz_html( $zahl['S'], $zahl['U'], $zahl['N'] ) . '<p class="rubrik">' . ( $n > 5 ? 'Die letzten fünf Duelle' : 'Alle Duelle' ) . '</p><ol class="duelle__letzte">' . $fuenf . '</ol>'
		. ( $n > 5 && ! $ganz ? '<details class="duelle__alle klapp"><summary>' . esc_html( 'Alle ' . dct_zahlwort( $n ) . ' Spiele zeigen' ) . '</summary><ol>' . $alle . '</ol></details>' : '' )
		. $ganz . '<p class="klein">Aus Gladbacher Sicht, ohne Pokalspiele. ' . dct_archiv_quelle() . '</p></section>';
}

/**
 * [duelle] zeigt die Bilanz gegen den nächsten Gegner, [duelle gegner="Bayern"] gegen einen bestimmten.
 */
add_shortcode( 'duelle', function ( $a ) {
	$a    = shortcode_atts( array( 'gegner' => '' ), $a, 'duelle' );
	$name = sanitize_text_field( $a['gegner'] );
	$n    = '' === $name ? dct_naechstes_spiel() : null;
	$name = $n ? $n['gegner'] : $name;
	return '' === $name ? '' : dct_duelle( $name, 'h3' );
} );
