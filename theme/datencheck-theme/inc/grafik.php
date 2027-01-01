<?php
/**
 * Grafiken aus echten Werten, direkt als HTML und SVG ausgegeben. Es wird nichts nachgeladen,
 * und jede Grafik hat einen Text für Screenreader.
 */
defined( 'ABSPATH' ) || exit;

function dct_zahl( $text ) {
	$text = str_replace( array( ',', '−' ), array( '.', '-' ), trim( (string) $text ) );
	return is_numeric( $text ) && abs( (float) $text ) <= 9999 ? (float) $text : null;
}

/**
 * Liest "3 4 5" (wird addiert), "=68 49 45" (einzeln) oder "7:1 21:1" (Tore mit Minute).
 */
function dct_werte( $text ) {
	$text = trim( (string) $text );
	if ( $text === '' ) {
		return null;
	}
	$art   = $text[0] === '=' ? 'einzeln' : 'summe';
	$werte = array();
	foreach ( preg_split( '/[\s;]+/', trim( ltrim( $text, '=' ) ), 200, PREG_SPLIT_NO_EMPTY ) as $teil ) {
		$paar = explode( ':', $teil, 2 );
		$wert = dct_zahl( end( $paar ) );
		if ( $wert === null ) {
			continue;
		}
		if ( count( $paar ) === 2 ) {
			$art     = 'minuten';
			$werte[] = (int) $paar[0];
		} else {
			$werte[] = $wert;
		}
	}
	return $werte ? array( 'art' => $art, 'werte' => $werte ) : null;
}

/**
 * "Diks 59; Chiarodia 58" als Liste von array( name, wert ).
 */
function dct_paare( $text, $zahl_zuerst = false ) {
	$liste = array();
	foreach ( explode( ';', (string) $text ) as $teil ) {
		$muster = $zahl_zuerst ? '/^\s*([\d.,]+)\s+(.+?)\s*$/u' : '/^\s*(.+?):?\s+([\d.,]+)\s*%?\s*$/u';
		if ( preg_match( $muster, $teil, $m ) ) {
			$liste[] = $zahl_zuerst ? array( $m[2], dct_zahl( $m[1] ), $m[1] ) : array( $m[1], dct_zahl( $m[2] ), $m[2] );
		}
	}
	return $liste;
}

/**
 * Bildunterschrift: was zu sehen ist und woher es kommt.
 */
function dct_grafik_zeile( $post, $text = null ) {
	$text   = rtrim( $text === null ? dct_feld( $post, 'grafik_text' ) : $text, '. ' );
	$quelle = rtrim( dct_feld( $post, 'quelle' ), '. ' );
	$satz   = trim( ( $text !== '' ? $text . '. ' : '' ) . ( $quelle !== '' ? 'Quelle: ' . $quelle : '' ) );
	return $satz === '' ? '' : '<p class="klein">' . esc_html( $satz ) . '</p>';
}

/**
 * Was die Grafik misst, steht in Grau unter ihrem Titel.
 */
function dct_grafik_unterzeile( $text ) {
	return $text === '' ? '' : '<p class="unterzeile">' . esc_html( $text ) . '</p>';
}

/**
 * Welche Grafik passt? Rückgabe: array( art, html ) oder null.
 */
function dct_grafik( $post ) {
	if ( post_password_required( $post ) ) {
		return null;
	}
	$wunsch = dct_feld( $post, 'grafik' );
	$werte  = dct_werte( dct_feld( $post, 'treppe' ) );
	if ( $wunsch === '' && $werte ) {
		$wunsch = 'verlauf';
	}
	if ( str_starts_with( $wunsch, 'namen ' ) ) {
		$html = dct_grafik_namen( $post, substr( $wunsch, 6 ) );
		return $html !== '' ? array( 'namen', $html ) : null;
	}
	if ( str_starts_with( $wunsch, 'minuten ' ) ) {
		$paare = dct_paare( substr( $wunsch, 8 ), true );
		return $paare ? array( 'minuten', dct_grafik_minuten( $post, array_map( fn( $p ) => (int) $p[1], $paare ), array_column( $paare, 0 ) ) ) : null;
	}
	if ( str_starts_with( $wunsch, 'punkte ' ) ) {
		$html = dct_grafik_punkte( $post, substr( $wunsch, 7 ) );
		return $html !== '' ? array( 'punkte', $html ) : null;
	}
	if ( $wunsch === 'verlauf' && $werte ) {
		switch ( $werte['art'] ) {
			case 'summe':
				return array( 'verlauf', dct_grafik_verlauf( $post, $werte['werte'] ) );
			case 'einzeln':
				return array( 'saeulen', dct_grafik_saeulen( $post, $werte['werte'] ) );
			case 'minuten':
				return array( 'minuten', dct_grafik_minuten( $post, $werte['werte'] ) );
		}
	}
	return null;
}

/**
 * Waagerechte Balken von 0 bis 100 Prozent mit einer Linie bei 50. Was darüber liegt, ist grün.
 */
function dct_grafik_namen( $post, $text ) {
	$paare = dct_paare( $text );
	if ( ! $paare ) {
		return '';
	}
	$titel = rtrim( dct_feld( $post, 'grafik_text' ), '. ' );
	$html  = '';
	$vor   = array();
	foreach ( $paare as $p ) {
		$html .= sprintf(
			'<p%s style="--w:%s"><span>%s</span><i><b>%s&nbsp;%%</b></i></p>',
			$p[1] > 50 ? ' class="ist-vorn"' : '',
			esc_attr( round( min( 100, $p[1] ) / 100, 3 ) ),
			esc_html( $p[0] ),
			esc_html( $p[2] )
		);
		$vor[] = $p[0] . ' ' . $p[2] . ' Prozent';
	}
	return dct_grafik_unterzeile( $titel ) . '<div class="namen" role="img" aria-label="' . esc_attr( ( $titel ? $titel . ': ' : '' ) . implode( ', ', $vor ) ) . '"><div class="namen__mitte"><span>50 %</span></div>' . $html . '</div>' . dct_grafik_zeile( $post, '' );
}

/**
 * Ein Punkt je Ereignis: erst die gefüllten, dann die offenen.
 */
function dct_grafik_punkte( $post, $text ) {
	$paare = array_slice( dct_paare( $text, true ), 0, 2 );
	if ( ! $paare ) {
		return '';
	}
	$voll   = (int) $paare[0][1];
	$leer   = (int) ( $paare[1][1] ?? 0 );
	$gesamt = min( 260, $voll + $leer );
	if ( $gesamt < 1 ) {
		return '';
	}
	$spalten = max( 5, min( 13, $gesamt ) );
	$zeilen = (int) ceil( $gesamt / $spalten );
	$kreise = '';
	// „20 bis zur 75. Minute; 16 danach“: Die Reihe läuft in der Zeit, und betont wird, was spät geschah.
	$spaet = str_starts_with( $paare[1][0] ?? '', 'danach' );
	for ( $i = 0; $i < $gesamt; $i++ ) {
		$x       = round( 12 + ( $i % $spalten ) * 25.9, 1 );
		$y       = round( 12 + intdiv( $i, $spalten ) * 30.4, 1 );
		$kreise .= ( $i < $voll ) !== $spaet
			? '<circle cx="' . $x . '" cy="' . $y . '" r="10.5" fill="currentColor"/>'
			: '<circle cx="' . $x . '" cy="' . $y . '" r="8.6" fill="none" stroke="var(--gegen)" stroke-width="3.4"/>';
	}
	$titel = rtrim( dct_feld( $post, 'grafik_text' ), '. ' );
	// Steht Gladbach gegen einen anderen Verein, bekommt jeder seine eigene Reihe. In einer gemeinsamen läse man „9 von 10“.
	if ( $leer && str_contains( $paare[0][0], 'Gladbach' ) ) {
		return dct_grafik_unterzeile( $titel ) . dct_grafik_duell( $paare, $titel ) . dct_grafik_zeile( $post, '' );
	}
	$html  = '<svg class="punkte" viewBox="0 0 ' . ( 24 + ( $spalten - 1 ) * 25.9 ) . ' ' . ( 24 + ( $zeilen - 1 ) * 30.4 ) . '" role="img" aria-label="' . esc_attr( ( $titel !== '' ? $titel . ': ' : '' ) . $paare[0][2] . ' ' . $paare[0][0] . ( $leer ? ', ' . $paare[1][2] . ' ' . $paare[1][0] : '' ) ) . '">' . $kreise . '</svg>';
	$html .= '<p class="legende legende--punkte" aria-hidden="true"><span>' . esc_html( $paare[0][2] . ' ' . $paare[0][0] ) . '</span>' . ( $leer ? '<span>' . esc_html( $paare[1][2] . ' ' . $paare[1][0] ) . '</span>' : '' ) . '</p>';
	// Steht Gladbach vorn, sind die gefüllten Punkte grün.
	$wir = str_contains( $paare[0][0], 'Gladbach' ) && ! dct_ist_schlecht( $titel . ' ' . $paare[0][0] ) ? ' punkte-paar--wir' : ( $spaet ? ' punkte-paar--spaet' : '' );
	return dct_grafik_unterzeile( $titel ) . '<div class="punkte-paar' . $wir . '">' . $html . '</div>' . dct_grafik_zeile( $post, '' );
}

/**
 * Zwei Vereine untereinander, ein Punkt je Ereignis.
 */
function dct_grafik_duell( $paare, $titel ) {
	$html = '';
	$vor  = array();
	foreach ( $paare as $p ) {
		$vor[] = $p[2] . ' ' . $p[0];
		$html .= '<div class="duell__reihe' . ( str_contains( $p[0], 'Gladbach' ) ? ' ist-wir' : '' ) . '"><p><b>' . esc_html( $p[2] ) . '</b> ' . esc_html( $p[0] ) . '</p><div>' . str_repeat( '<i></i>', min( 40, (int) $p[1] ) ) . '</div></div>';
	}
	return '<div class="duell' . ( dct_ist_schlecht( $titel ) ? ' ist-gegen' : '' ) . '" role="img" aria-label="' . esc_attr( ( $titel !== '' ? $titel . ': ' : '' ) . implode( ', ', $vor ) ) . '">' . $html . '</div>';
}

/**
 * Kurve über die Spieltage, dazu wahlweise eine zweite Kurve und eine Vergleichslinie.
 * Die Linien sind SVG und dehnen sich mit, Beschriftung und Punkte sind HTML und behalten ihre Größe.
 */
function dct_grafik_verlauf( $post, $a ) {
	$b      = dct_werte( dct_feld( $post, 'treppe_2' ) );
	$b      = $b && $b['art'] === 'summe' ? $b['werte'] : array();
	$linie  = dct_feld_teile( $post, 'linie' );
	$grenze = dct_zahl( $linie[0] );
	$n      = max( count( $a ), count( $b ) );
	$summen = function ( $werte ) {
		$s = 0;
		$r = array( 0 );
		foreach ( $werte as $w ) {
			$s  += $w;
			$r[] = $s;
		}
		return $r;
	};
	$sa  = $summen( $a );
	$sb  = $b ? $summen( $b ) : array();
	$max = max( array_merge( $sa, $sb, array( $grenze ?? 0, 1 ) ) );

	// Runde Schritte für die Hilfslinien: höchstens vier.
	$zehner  = 10 ** max( 0, floor( log10( $max / 4 ) ) );
	$schritt = $zehner * 10;
	foreach ( array( 1, 2, 2.5, 5 ) as $mal ) {
		if ( $max / ( $zehner * $mal ) <= 4 && ! fmod( $zehner * $mal, 1 ) ) {
			$schritt = $zehner * $mal;
			break;
		}
	}
	$oben = $max * 1.02;
	$x    = fn( $i ) => round( 1000 * $i / $n, 1 );
	$y    = fn( $v ) => round( 400 - 400 * $v / $oben, 1 );
	$weg  = fn( $s ) => implode( 'L', array_map( fn( $i, $v ) => $x( $i ) . ' ' . $y( $v ), array_keys( $s ), $s ) );
	$pro  = fn( $v ) => round( 100 * $v / $oben, 2 ) . '%';

	$g     = '';
	$marke = '';
	for ( $v = 0; $v <= $max; $v += $schritt ) {
		$g     .= '<path class="hilfe" d="M0 ' . $y( $v ) . 'H1000"/>';
		$marke .= '<span class="kurve-y" style="bottom:' . $pro( $v ) . '">' . (int) $v . '</span>';
	}
	if ( $sb ) {
		$zurueck = implode( 'L', array_reverse( array_map( fn( $i, $v ) => $x( $i ) . ' ' . $y( $v ), array_keys( $sa ), $sa ) ) );
		$g      .= '<path class="flaeche" d="M' . $weg( $sb ) . 'L' . $zurueck . 'Z"/><path class="linie linie--b" d="M' . $weg( $sb ) . '"/>';
	}
	if ( $grenze !== null ) {
		$g .= '<path class="linie linie--b" d="M0 ' . $y( $grenze ) . 'H1000"/>';
	}
	$g .= '<path class="linie linie--a" d="M' . $weg( $sa ) . '"/>';

	// Namen direkt an die Enden der Linien.
	$enden = array( array( 'a', end( $sa ), dct_feld( $post, 'zahl' ), dct_feld( $post, 'zahl_text' ), count( $a ) / $n ) );
	if ( $sb ) {
		$enden[] = array( 'b', end( $sb ), dct_feld( $post, 'zahl_2' ), dct_feld( $post, 'zahl_2_text' ), count( $b ) / $n );
	} elseif ( $grenze !== null ) {
		$enden[] = array( 'b', $grenze, $linie[0], rtrim( $linie[1], '.' ), 1 );
	}
	// Liegen die Enden dicht beieinander, rückt das untere Schild nach unten und das obere nach oben.
	$nah = count( $enden ) === 2 && abs( $enden[0][1] - $enden[1][1] ) / $oben < .28;
	foreach ( $enden as $i => $e ) {
		$andere = $enden[1 - $i][1] ?? null;
		$lage   = $nah ? ( $e[1] >= $andere ? ' ist-oben' : ' ist-unten' ) : '';
		if ( ! ( 'b' === $e[0] && ! $sb ) ) {
			$marke .= '<i class="kurve-punkt kurve-punkt--' . $e[0] . '" style="left:' . round( 100 * $e[4], 2 ) . '%;bottom:' . $pro( $e[1] ) . '"></i>';
		}
		$marke .= '<span class="kurve-ende kurve-ende--' . $e[0] . $lage . '" style="bottom:' . $pro( $e[1] ) . '"><b>' . esc_html( $e[2] ) . '</b> ' . esc_html( $e[3] ) . '</span>';
	}

	$achse = dct_feld_teile( $post, 'achse' );
	$vor   = implode( ', ', array_map( fn( $e ) => trim( $e[2] . ' ' . $e[3] ), $enden ) );
	return dct_grafik_unterzeile( rtrim( dct_feld( $post, 'grafik_text' ), '. ' ) ) . '<div class="verlauf" role="img" aria-label="' . esc_attr( 'Kurve vom ' . $achse[0] . ' bis zum ' . $achse[1] . ': ' . $vor ) . '"><div class="verlauf__feld"><svg viewBox="0 0 1000 400" preserveAspectRatio="none" aria-hidden="true">' . $g . '</svg>' . $marke . '</div><p class="verlauf__achse" style="--n:' . (int) $n . '"><span>' . esc_html( $achse[0] ) . '</span><span>' . esc_html( $achse[1] ) . '</span></p></div>' . dct_grafik_zeile( $post, '' );
}

/**
 * Einzelne Werte als Säulen, der letzte ist hervorgehoben.
 */
function dct_grafik_saeulen( $post, $werte ) {
	$max   = max( $werte );
	$achse = dct_feld_teile( $post, 'achse' );
	$html  = '';
	foreach ( $werte as $i => $w ) {
		$html .= '<li style="--h:' . esc_attr( round( $w / max( $max, 1 ), 3 ) ) . '"' . ( $i === count( $werte ) - 1 ? ' class="ist-letzter"' : '' ) . '><b>' . esc_html( str_replace( '.', ',', (string) $w ) ) . '</b></li>';
	}
	$text = trim( dct_feld( $post, 'zahl_text' ) );
	return dct_grafik_unterzeile( rtrim( dct_feld( $post, 'grafik_text' ), '. ' ) ) . '<figure class="saeulen" style="--n:' . count( $werte ) . '" role="img" aria-label="' . esc_attr( ( $text ? $text . '. ' : '' ) . $achse[0] . ' bis ' . $achse[1] . ': ' . implode( ', ', $werte ) ) . '"><ol aria-hidden="true">' . $html . '</ol><p class="saeulen__achse" aria-hidden="true"><span>' . esc_html( $achse[0] ) . '</span><span>' . esc_html( $achse[1] ) . '</span></p></figure>' . dct_grafik_zeile( $post, '' );
}

/**
 * Die Minuten der Gladbacher Tore, groß gesetzt.
 */
function dct_grafik_minuten( $post, $minuten, $namen = array() ) {
	$html = '';
	$vor  = array();
	foreach ( $minuten as $i => $m ) {
		$name  = $namen[ $i ] ?? '';
		$html .= '<span>' . (int) $m . '.' . ( $name !== '' ? '<small>' . esc_html( $name ) . '</small>' : '' ) . '</span> ';
		$vor[] = (int) $m . ( $name !== '' ? ' ' . $name : '' );
	}
	if ( $namen ) {
		return dct_grafik_unterzeile( 'Die Minuten der Gladbacher Tore' ) . '<div class="minuten minuten--namen' . ( count( $minuten ) > 6 ? ' minuten--viele' : '' ) . '" role="img" aria-label="' . esc_attr( 'Gladbacher Tore in Minute ' . implode( ', ', $vor ) ) . '">' . trim( $html ) . '</div>' . dct_grafik_zeile( $post, '' );
	}
	return dct_grafik_unterzeile( 'Die Minuten der Gladbacher Tore' ) . '<div class="minuten' . ( count( $minuten ) > 6 ? ' minuten--viele' : '' ) . '" role="img" aria-label="' . esc_attr( 'Gladbacher Tore in Minute ' . implode( ', ', $minuten ) ) . '">' . trim( $html ) . '</div>' . dct_grafik_zeile( $post, '' );
}
