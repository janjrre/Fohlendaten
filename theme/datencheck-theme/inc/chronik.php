<?php
/**
 * Seite „Geschichte“ (slug geschichte): eine Linie durch alle Tabellenplätze seit 1965, daneben die Kapitel aus WordPress.
 * Jede Zwischenüberschrift der Form „1970: Zum ersten Mal Meister“ beginnt ein Kapitel. Fotos und große Zahlen stehen im Feld fd_kapitel.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_meta( 'page', 'fd_kapitel', array(
		'type'              => 'string',
		'single'            => true,
		'default'           => '',
		'show_in_rest'      => true,
		'sanitize_callback' => 'sanitize_textarea_field',
		'auth_callback'     => fn( $erlaubt, $schluessel, $post_id ) => current_user_can( 'edit_post', $post_id ),
	) );
} );

/**
 * Wo ein Platz auf der Bahn liegt, in Prozent von links: Platz 1 ganz links, Platz 18 bei 76, die zweite Liga bei 92.
 */
function dct_chronik_x( $z ) {
	return 2 === $z['liga'] ? 92 : round( ( min( 18, $z['platz'] ) - 1 ) / 17 * 76, 2 );
}

/**
 * Feld fd_kapitel: je Zeile ein Jahr und dahinter entweder die Nummer eines Fotos mit Ausschnitt („1970 | 123 | 50% 40%“)
 * oder eine große Zahl mit ihrer Erklärung („1967 | 11:0 | gegen Schalke“). Ohne Ausschnitt ist das Foto ganz zu sehen. Ergibt array( Jahr => array( Foto, Zahl, Text ) ).
 */
function dct_chronik_feld( $post ) {
	$aus = array();
	foreach ( preg_split( '/\R/u', dct_feld( $post, 'kapitel' ), -1, PREG_SPLIT_NO_EMPTY ) ?: array() as $zeile ) {
		$t = array_pad( array_map( 'trim', explode( '|', $zeile, 3 ) ), 3, '' );
		if ( ! preg_match( '/^\d{4}$/', $t[0] ) || '' === $t[1] ) {
			continue;
		}
		if ( ! ctype_digit( $t[1] ) || ! wp_attachment_is_image( (int) $t[1] ) ) {
			$aus[ (int) $t[0] ] = array( 0, $t[1], $t[2] );
		} else {
			$aus[ (int) $t[0] ] = array( (int) $t[1], '', preg_match( '/^\d{1,3}% \d{1,3}%$/', $t[2] ) ? $t[2] : '' );
		}
	}
	return $aus;
}

/**
 * Ein Absatz, der nur aus Links besteht („Der Pfostenbruch und der Büchsenwurf“), wird zur Liste mit Pfeilen.
 */
function dct_chronik_wege( $html ) {
	return preg_replace_callback( '#<p(?:\s[^>]*)?>((?:(?!</p>).)*)</p>#s', function ( $m ) {
		$rest = trim( wp_strip_all_tags( preg_replace( '#<a\s.*?</a>#s', '', $m[1] ) ), " \t\n\r,.\u{a0}" );
		if ( ! in_array( $rest, array( '', 'und' ), true ) || ! preg_match_all( '#<a\s[^>]*?href="([^"]+)"[^>]*>(.*?)</a>#s', $m[1], $a, PREG_SET_ORDER ) ) {
			return $m[0];
		}
		return dct_wege( array_map( function ( $l ) {
			$text = html_entity_decode( wp_strip_all_tags( $l[2] ), ENT_QUOTES, 'UTF-8' );
			return array( html_entity_decode( $l[1], ENT_QUOTES, 'UTF-8' ), mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 ) );
		}, $a ) );
	}, $html );
}

/**
 * Zerlegt den Text der Seite: array( Vorspann, Kapitel, Rest ). Je Kapitel jahr, titel, text, foto, zahl, dazu, punkte.
 */
function dct_chronik( $post, $inhalt ) {
	$ab      = preg_split( '#(?=<section\b[^>]*\bdcw-quellen\b)#', $inhalt, 2 );
	$rest    = $ab[1] ?? '';
	$teile   = preg_split( DCT_ABSCHNITTE, $ab[0] );
	$vor     = (string) array_shift( $teile );
	$feld    = dct_chronik_feld( $post );
	$kapitel = array();
	foreach ( $teile as $teil ) {
		if ( ! preg_match( '#^<h2[^>]*>\s*(\d{4}):\s*(.*?)</h2>(.*)$#s', $teil, $m ) ) {
			$rest = $teil . $rest;
			continue;
		}
		$f         = $feld[ (int) $m[1] ] ?? array( 0, '', '' );
		$kapitel[] = array( 'jahr' => (int) $m[1], 'titel' => $m[2], 'text' => dct_chronik_wege( trim( $m[3] ) ), 'foto' => $f[0], 'zahl' => $f[1], 'dazu' => $f[2], 'punkte' => array() );
	}
	usort( $kapitel, fn( $a, $b ) => $a['jahr'] <=> $b['jahr'] );
	return array( $vor, dct_chronik_punkte( $kapitel ), $rest );
}

/**
 * Verteilt die Spielzeiten auf die Kapitel. Die Saison 1969/70 endet 1970 und steht deshalb neben der Überschrift „1970“. Die laufende
 * Saison gehört zum letzten Kapitel. Vor der ersten Saison liegt der Aufstieg, ein Punkt ohne Platz.
 */
function dct_chronik_punkte( $kapitel ) {
	$zeiten = dct_profil_zeiten();
	if ( ! $zeiten || ! $kapitel ) {
		return $kapitel;
	}
	$letztes = count( $kapitel ) - 1;
	$ab      = array_map( fn( $k ) => $k['jahr'] - 1, $kapitel );
	// Heißt das letzte Kapitel wie das Jahr, in dem die laufende Saison begann, beginnt es mit ihr.
	if ( end( $zeiten )['jahr'] === $kapitel[ $letztes ]['jahr'] ) {
		$ab[ $letztes ] = $kapitel[ $letztes ]['jahr'];
	}
	foreach ( $zeiten as $z ) {
		$wo = 0;
		foreach ( $ab as $i => $j ) {
			$wo = $j <= $z['jahr'] ? $i : $wo;
		}
		if ( $z['jahr'] === $zeiten[0]['jahr'] && $ab[ $wo ] < $z['jahr'] ) {
			$kapitel[ $wo ]['punkte'][] = array( 'jahr' => 0, 'liga' => 2, 'platz' => 0, 'titel' => array(), 'laeuft' => false );
		}
		$kapitel[ $wo ]['punkte'][] = $z;
	}
	return $kapitel;
}

/**
 * Die Bahn neben einem Kapitel: die Linie zum Strecken, darauf je Spielzeit ein Punkt mit dem Platz. Sie endet dort, wo das nächste Kapitel beginnt.
 */
function dct_chronik_bahn( $kapitel, $i ) {
	$punkte = $kapitel[ $i ]['punkte'];
	$n      = count( $punkte );
	if ( ! $n ) {
		return '';
	}
	$naechster = $kapitel[ $i + 1 ]['punkte'][0] ?? null;
	$fest   = '';
	$offen  = '';
	$marken = '';
	$letzte = '';
	foreach ( $punkte as $j => $z ) {
		$x    = dct_chronik_x( $z );
		$y    = round( $j / $n * 100, 3 );
		$dann = $punkte[ $j + 1 ] ?? $naechster;
		if ( $dann ) {
			$stueck = ( $z['liga'] + $dann['liga'] > 2 ? 'offen' : 'fest' );
			$weiter = 'L' . dct_chronik_x( $dann ) . ' ' . round( ( $j + 1 ) / $n * 100, 3 );
			// Gleiche Stücke hintereinander bleiben ein Strich, sonst hätte jede Ecke eine Naht.
			$$stueck .= ( $stueck === $letzte ? '' : "M$x $y" ) . $weiter;
			$letzte   = $stueck;
		}
		$marken .= dct_chronik_marke( $z, $x, $y );
	}
	// Zweimal dieselbe Linie: Die graue zeigt, wo es hingeht, die grüne wächst beim Lesen darüber.
	$linie = fn( $art ) => '<svg class="' . $art . '" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . ( $fest ? '<path d="' . $fest . '"/>' : '' ) . ( $offen ? '<path class="ist-offen" d="' . $offen . '"/>' : '' ) . '</svg>';
	return '<div class="kapitel__bahn">' . ( $fest || $offen ? $linie( 'bahn__grund' ) . $linie( 'bahn__gruen' ) : '' ) . dct_chronik_gabel( end( $punkte ), ( $n - 1 ) / $n ) . '<ol aria-label="' . ( 1 === $n ? 'Spielzeit' : 'Spielzeiten' ) . ' im Kapitel ' . (int) $kapitel[ $i ]['jahr'] . '">' . $marken . '</ol></div>';
}

function dct_chronik_marke( $z, $x, $y ) {
	$ort = ' style="--x:' . $x . '%;--y:' . $y . '%"';
	if ( ! $z['platz'] ) {
		return '<li class="ist-start"' . $ort . '><span aria-hidden="true">Aufstieg</span><i class="screen-reader-text">Aufstieg</i></li>';
	}
	$art = array_filter( array( in_array( 'Meister', $z['titel'], true ) ? 'ist-meister' : ( $z['titel'] ? 'ist-pokal' : '' ), 2 === $z['liga'] ? 'ist-zweite' : '', $z['laeuft'] ? 'ist-jetzt' : '' ) );
	$url = $z['neu'] ? dct_seite_url( 'saison' ) : dct_spielzeit_url( $z['jahr'] );
	// Am Handy fehlt neben dem Punkt der Platz für die Spielzeit. Vorgelesen wird sie immer.
	$in  = '<b aria-hidden="true">' . (int) $z['platz'] . '</b><span aria-hidden="true">' . esc_html( dct_zeit_name( $z['jahr'] ) ) . '</span><i class="screen-reader-text">' . esc_html( dct_zeit_name( $z['jahr'] ) . ', ' . dct_spielzeit_rang( $z ) . ( $z['laeuft'] ? ', läuft noch' : '' ) ) . '</i>'
		. ( $z['titel'] ? '<em aria-hidden="true">' . esc_html( implode( ', ', array_reverse( $z['titel'] ) ) ) . '</em>' : '' );
	return '<li' . ( $art ? ' class="' . implode( ' ', $art ) . '"' : '' ) . $ort . '>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $in . '</a>' : $in ) . '</li>';
}

/**
 * Am Ende teilt sich die Linie in drei Wege, je nach Prognose dick oder dünn: gerettet, Relegation, abgestiegen.
 */
function dct_chronik_gabel( $z, $ab ) {
	$p = $z['laeuft'] ? dct_prognose() : null;
	if ( ! $p ) {
		return '';
	}
	$t     = dct_prognose_jetzt( $p );
	$x     = dct_chronik_x( $z );
	$pfade = '';
	$worte = '';
	foreach ( array( array( 'drin', 'gerettet', $t[2], 38 ), array( 'mitte', 'Relegation', $t[1], 65 ), array( 'ab', 'abgestiegen', $t[0], 92 ) ) as $w ) {
		$pfade .= '<path class="gabel__' . $w[0] . '" style="stroke-width:' . round( .125 + $w[2] / 100 * .625, 3 ) . 'rem" d="M' . $x . ' 0L' . $w[3] . ' 100"/>';
		$worte .= '<li style="--x:' . $w[3] . '%"><strong>' . $w[2] . '</strong><span>' . $w[1] . '</span></li>';
	}
	return '<div class="gabel" style="top:' . round( $ab * 100, 3 ) . '%" aria-hidden="true"><svg viewBox="0 0 100 100" preserveAspectRatio="none" focusable="false">' . $pfade . '</svg><ul>' . $worte . '</ul></div>';
}

/**
 * Satz zur Gabel, für alle lesbar.
 */
function dct_chronik_ausblick( $kapitel ) {
	$z = $kapitel ? end( $kapitel )['punkte'] : array();
	$p = $z && end( $z )['laeuft'] ? dct_prognose() : null;
	$t = $p ? dct_prognose_jetzt( $p ) : null;
	return $t ? "Wir haben den Rest der Saison 20.000-mal durchgespielt. Von 100 Fällen: $t[2]-mal gerettet, $t[1]-mal Relegation, $t[0]-mal direkt abgestiegen." : '';
}

/**
 * Setzt einen Satz ans Ende des Textes, aber vor die Links.
 */
function dct_chronik_vor_wegen( $text, $satz ) {
	$satz = '' !== $satz ? '<p>' . esc_html( $satz ) . '</p>' : '';
	$wo   = strpos( $text, '<ul class="wege">' );
	return false === $wo ? $text . $satz : substr_replace( $text, $satz, $wo, 0 );
}

/**
 * Bild neben dem Text: ein Foto mit Nachweis oder eine große Zahl auf Grün.
 */
function dct_chronik_bild( $k ) {
	if ( $k['foto'] ) {
		return '<figure class="kapitel__bild' . ( str_contains( dct_foto_format( $k['foto'] ), 'hoch' ) ? ' kapitel__bild--hoch' : '' ) . ( '' === $k['dazu'] ? ' kapitel__bild--ganz' : '' ) . '">' . dct_foto_html( $k['foto'], 'kapitel', $k['dazu'] ) . '<figcaption>' . dct_unterschrift( $k['foto'] ) . '</figcaption></figure>';
	}
	return '' !== $k['zahl'] ? '<p class="kapitel__zahl"><b>' . esc_html( $k['zahl'] ) . '</b>' . ( '' !== $k['dazu'] ? ' <span>' . esc_html( $k['dazu'] ) . '</span>' : '' ) . '</p>' : '';
}

/**
 * Dieselbe Linie quer, als Titelbild: links 1949, rechts heute, oben Platz 1. Grau sind die Jahre vor der Bundesliga. Darunter die Jahrzehnte.
 */
function dct_chronik_kurve() {
	$zeiten = dct_profil_zeiten();
	if ( count( $zeiten ) < 2 ) {
		return '';
	}
	$neu = $zeiten[0]['jahr'];
	$vor = array();
	foreach ( dct_vorzeit() as $v ) {
		if ( $v[0] < $neu ) {
			$vor[] = array( 'jahr' => $v[0], 'liga' => 'Oberliga West' === $v[1] ? 1 : 2, 'platz' => $v[2], 'titel' => 1959 === $v[0] ? array( 'DFB-Pokal' ) : array(), 'laeuft' => false ); // Pokalsieger der Spielzeit 1959/60, das Finale war erst im Oktober 1960.
		}
	}
	$zeiten = array_merge( $vor, $zeiten );
	$von    = $zeiten[0]['jahr'];
	$breit  = end( $zeiten )['jahr'] - $von;
	$pfad   = '';
	$grau   = '';
	$dazu   = '';
	foreach ( $zeiten as $z ) {
		$x     = round( ( $z['jahr'] - $von ) / $breit * 100, 2 );
		$y     = dct_chronik_x( $z );
		if ( $z['jahr'] >= $neu ) {
			$pfad .= ( $pfad ? 'L' : 'M' ) . "$x $y";
		}
		if ( $z['jahr'] <= $neu ) {
			$grau .= ( $grau ? 'L' : 'M' ) . "$x $y";
		}
		if ( $z['titel'] || $z['laeuft'] ) {
			$dazu .= '<i class="' . trim( ( in_array( 'Meister', $z['titel'], true ) ? 'ist-meister ' : '' ) . ( array_diff( $z['titel'], array( 'Meister' ) ) ? 'ist-pokal' : '' ) . ( $z['titel'] ? '' : 'ist-jetzt' ) ) . '" style="--x:' . $x . '%;--y:' . $y . '%"></i>';
		}
		if ( 0 === ( $z['jahr'] + 1 ) % 10 ) {
			$dazu .= '<span' . ( ( $z['jahr'] + 1 ) % 20 ? '' : ' class="ist-zwischen"' ) . ' style="--x:' . $x . '%">' . ( $z['jahr'] + 1 ) . '</span>';
		}
	}
	return '<div class="chronik__kurve" aria-hidden="true"><div><svg viewBox="0 0 100 100" preserveAspectRatio="none" focusable="false"><path class="chronik__grenze" d="M0 84H100"/><path class="chronik__vor" d="' . $grau . '"/><path d="' . $pfad . '"/></svg>' . $dazu . '<b style="--y:0%">1.</b><b style="--y:76%">18.</b><b class="ist-zwei" style="--y:93%">2. Liga</b></div></div><ul class="chronik__legende" aria-hidden="true"><li class="ist-meister">Meister</li><li>Pokal oder UEFA-Cup</li>' . ( end( $zeiten )['laeuft'] ? '<li class="ist-jetzt">Heute</li>' : '' ) . '</ul><p class="chronik__dazu">Grau sind die Jahre vor der Bundesliga. Bis 1963 war die Oberliga West die höchste Klasse.' . ( dct_seite_url( 'spielzeiten' ) ? ' <a href="' . esc_url( dct_seite_url( 'spielzeiten' ) ) . '#vorher">Alle Spielzeiten davor</a>' : '' ) . '</p>';
}

/**
 * „Fünfmal Meister, dreimal Pokalsieger, zweimal UEFA-Cup-Sieger und zweimal abgestiegen.“
 */
function dct_chronik_satz() {
	$zeiten = dct_profil_zeiten();
	$zahl   = array_count_values( array_column( dct_titel_liste(), 1 ) );
	$ab     = 0;
	foreach ( $zeiten as $i => $z ) {
		$ab += $i && 2 === $z['liga'] && 1 === $zeiten[ $i - 1 ]['liga'] ? 1 : 0;
	}
	$teile = array();
	foreach ( array( 'Meister' => $zahl['Meister'] ?? 0, 'Pokalsieger' => $zahl['Pokalsieger'] ?? 0, 'UEFA-Cup-Sieger' => $zahl['UEFA-Cup-Sieger'] ?? 0, 'aus der Bundesliga abgestiegen' => $ab ) as $was => $n ) {
		if ( $n ) {
			$teile[] = dct_mal( $n ) . ' ' . $was;
		}
	}
	return ucfirst( dct_aufzaehlung( $teile ) ) . '.';
}

/* ---------- Wege zur Seite ---------- */

function dct_chronik_seite() {
	$seite = get_page_by_path( 'geschichte' );
	return $seite && 'publish' === get_post_status( $seite ) && dct_profil_zeiten() ? $seite : null;
}

/**
 * Großer Hinweis auf der Startseite: die Kurve über die ganze Breite.
 */
function dct_chronik_hinweis() {
	$seite = dct_chronik_seite();
	if ( ! $seite ) {
		return '';
	}
	return '<section class="chronik chronik--hinweis" aria-labelledby="chronik-titel"><div class="chronik__kopf"><h2 class="ueberschrift" id="chronik-titel"><a href="' . esc_url( get_permalink( $seite ) ) . '">' . esc_html( get_the_title( $seite ) ) . '</a></h2>'
		. '<div class="chronik__satz"><p>' . esc_html( dct_chronik_satz() . ' Gladbachs Geschichte von 1900 bis heute.' ) . '</p></div>' . dct_chronik_kurve() . '<p class="chronik__weiter"><a class="knopf" href="' . esc_url( get_permalink( $seite ) ) . '">An der Linie entlang</a></p></div></section>';
}
