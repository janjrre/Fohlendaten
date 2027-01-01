<?php
/**
 * Seite „Große Abende“ (slug grosse-abende): Spiele im DFB-Pokal und im Europapokal, dazu der Spielstand als Stufen über die Minuten.
 * Die Texte stehen in WordPress. Jede Zwischenüberschrift der Form „1975: Fünf Tore in Enschede“ beginnt einen Abend, der n-te Abend
 * eines Jahres bekommt den n-ten Eintrag dieses Jahres aus daten/abende.json. Fotos stehen im Feld fd_kapitel (inc/chronik.php).
 */
defined( 'ABSPATH' ) || exit;

/**
 * Alle Abende, der älteste zuerst.
 */
function dct_abende() {
	static $abende = null;
	if ( null === $abende ) {
		$d      = wp_json_file_decode( get_template_directory() . '/daten/abende.json', array( 'associative' => true ) );
		$abende = $d['abende'] ?? array();
	}
	return $abende;
}

function dct_abende_seite() {
	$seite = dct_seite( 'grosse-abende' );
	return $seite && 'publish' === get_post_status( $seite ) && dct_abende() ? $seite : null;
}

/**
 * Adresse des Abends auf der Seite „Große Abende“, zu dem dieses Spiel gehört, sonst leer.
 */
function dct_abende_zu( $z ) {
	$seite = $z['pokal'] && ( $z['sicher'] ?? true ) ? dct_abende_seite() : null;
	$tag   = wp_date( 'Y-m-d', $z['zeit'] );
	foreach ( $seite ? dct_abende_kapitel( $seite->post_content )[1] : array() as $a ) {
		foreach ( $a['daten']['partien'] ?? array() as $p ) {
			if ( in_array( $tag, array_column( $p['spiele'], 'datum' ), true ) ) {
				return get_permalink( $seite ) . '#' . $a['id'];
			}
		}
	}
	return '';
}

/** Alle Spieltage der Abende: JJJJMMTT => array( Überschrift, Adresse ). Leer, solange die Seite nicht online ist. */
function dct_abende_tage() {
	$aus   = array();
	$seite = dct_abende_seite();
	foreach ( $seite ? dct_abende_kapitel( $seite->post_content )[1] : array() as $a ) {
		foreach ( array_merge( ...array_column( $a['daten']['partien'] ?? array(), 'spiele' ) ) as $s ) {
			$aus[ str_replace( '-', '', $s['datum'] ) ] = array( html_entity_decode( wp_strip_all_tags( $a['titel'] ), ENT_QUOTES, 'UTF-8' ), get_permalink( $seite ) . '#' . $a['id'] );
		}
	}
	return $aus;
}

/**
 * Wie ein Abend ausging: titel, weiter oder aus.
 */
function dct_abende_art( $abend ) {
	return end( $abend['partien'] )['art'];
}

/**
 * Zerlegt den Text der Seite: array( Vorspann, Abende, Rest ). Je Abend jahr, titel, text, id, daten.
 */
function dct_abende_kapitel( $inhalt ) {
	$ab    = preg_split( '#(?=<section\b[^>]*\bdcw-quellen\b)#', $inhalt, 2 );
	$rest  = $ab[1] ?? '';
	$teile = preg_split( DCT_ABSCHNITTE, $ab[0] );
	$vor   = (string) array_shift( $teile );
	$daten = array();
	foreach ( dct_abende() as $a ) {
		$daten[ $a['jahr'] ][] = $a;
	}
	$abende = array();
	$zahl   = array();
	foreach ( $teile as $teil ) {
		if ( ! preg_match( '#^<h2[^>]*>\s*(\d{4}):\s*(.*?)</h2>(.*)$#s', $teil, $m ) ) {
			$rest = $teil . $rest;
			continue;
		}
		$jahr          = (int) $m[1];
		$zahl[ $jahr ] = ( $zahl[ $jahr ] ?? 0 ) + 1;
		$abende[]      = array(
			'jahr'  => $jahr,
			'titel' => $m[2],
			'text'  => dct_chronik_wege( trim( $m[3] ) ),
			'id'    => 'abend-' . $jahr . ( $zahl[ $jahr ] > 1 ? '-' . $zahl[ $jahr ] : '' ),
			'daten' => $daten[ $jahr ][ $zahl[ $jahr ] - 1 ] ?? null,
		);
	}
	return array( $vor, $abende, $rest );
}

/**
 * Wie lang ein Spiel auf der Achse ist. Hinter der letzten Minute bleibt Platz, damit auch ein Tor in der Nachspielzeit eine Stufe ergibt.
 */
function dct_abende_laenge( $spiel ) {
	return $spiel['dauer'] + 4;
}

/**
 * Wo ein Tor auf der Achse liegt: „90+4“ kommt hinter der 90., vor einer Verlängerung bleibt es bei der 90.
 */
function dct_abende_minute( $tor, $spiel ) {
	$m = array_map( 'intval', explode( '+', $tor[0] ) );
	return $m[0] + ( $m[0] === $spiel['dauer'] ? min( 2, $m[1] ?? 0 ) : 0 );
}

/**
 * Der Spielstand einer Partie als Stücke, je Spiel array( von, bis, Vorsprung ). Das Rückspiel fängt da an, wo das Hinspiel aufgehört hat.
 */
function dct_abende_stufen( $partie ) {
	$stand = 0;
	$aus   = array();
	foreach ( $partie['spiele'] as $s ) {
		$ab      = 0;
		$stuecke = array();
		foreach ( $s['tore'] as $t ) {
			$m = dct_abende_minute( $t, $s );
			if ( $m > $ab ) {
				$stuecke[] = array( $ab, $m, $stand );
				$ab        = $m;
			}
			$stand += $t[1] ? 1 : -1;
		}
		$stuecke[] = array( $ab, dct_abende_laenge( $s ), $stand );
		$aus[]     = $stuecke;
	}
	return $aus;
}

/**
 * Wie weit die Kurven nach oben und nach unten reichen, in Toren: array( hoch, tief ).
 */
function dct_abende_spanne( $partien ) {
	$alle = array( 0 );
	foreach ( $partien as $p ) {
		foreach ( dct_abende_stufen( $p ) as $stuecke ) {
			$alle = array_merge( $alle, array_column( $stuecke, 2 ) );
		}
	}
	return array( max( $alle ), -min( $alle ) );
}

/**
 * Zwei Flächen zum Strecken: über der Mitte liegt Gladbach vorn, darunter hinten.
 */
function dct_abende_svg( $stuecke, $laenge, $hoch, $tief ) {
	$oben  = 'M0 0';
	$unten = 'M0 0';
	foreach ( $stuecke as list( $von, $bis, $stand ) ) {
		$oben  .= 'V' . -max( 0, $stand ) . 'H' . $bis;
		$unten .= 'V' . -min( 0, $stand ) . 'H' . $bis;
	}
	return '<svg viewBox="0 ' . -$hoch . ' ' . $laenge . ' ' . ( $hoch + $tief ) . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
		. ( $hoch ? '<path class="ist-vorn" d="' . $oben . 'V0Z"/>' : '' ) . ( $tief ? '<path class="ist-hinten" d="' . $unten . 'V0Z"/>' : '' ) . '</svg>';
}

/**
 * Die kleine Kurve im Verzeichnis, alle Spiele des Abends hintereinander. Ein Tor ist überall gleich hoch.
 */
function dct_abende_klein( $abend ) {
	$stuecke = array();
	$x       = 0;
	foreach ( $abend['partien'] as $p ) {
		foreach ( dct_abende_stufen( $p ) as $i => $spiel ) {
			foreach ( $spiel as list( $von, $bis, $stand ) ) {
				$stuecke[] = array( $x + $von, $x + $bis, $stand );
			}
			$x += dct_abende_laenge( $p['spiele'][ $i ] );
		}
	}
	list( $hoch, $tief ) = dct_abende_spanne( $abend['partien'] );
	return '<span class="abende__klein" style="--hoch:' . $hoch . ';--tief:' . $tief . '">' . dct_abende_svg( $stuecke, $x, $hoch, $tief ) . '</span>';
}

/**
 * Unter der Kurve: Ergebnis, Datum, Zuschauer und alle Tore eines Spiels.
 */
function dct_abende_spiel( $s, $partie, $i ) {
	$elfer = $i === array_key_last( $partie['spiele'] ) ? ( $partie['elfer'] ?? null ) : null;
	$dazu  = array( wp_date( 'j. F Y', strtotime( $s['datum'] . ' 12:00 UTC' ) ) );
	if ( $s['leute'] ) {
		$dazu[] = number_format( $s['leute'], 0, ',', '.' ) . ' Zuschauer';
	}
	if ( 120 === $s['dauer'] ) {
		$dazu[] = 'nach Verlängerung';
	}
	if ( $elfer ) {
		$dazu[] = $elfer[0] . ':' . $elfer[1] . ' im Elfmeterschießen';
	}
	$stand = array( 0, 0 );
	$tore  = '';
	$jahr  = dct_spielzeit_von( (int) str_replace( '-', '', $s['datum'] ) );
	foreach ( $s['tore'] as $t ) {
		++$stand[ $t[1] ? 0 : 1 ];
		$tore .= '<li' . ( $t[1] ? ' class="ist-wir"' : '' ) . '><b>' . $stand[0] . ':' . $stand[1] . '</b> <span>' . ( $t[1] && ! str_contains( $t[3] ?? '', 'Eigentor' ) ? dct_torseite_name( $t[2], $jahr ) : esc_html( $t[2] ) ) . ( empty( $t[3] ) ? '' : ' <small>' . esc_html( $t[3] ) . '</small>' ) . '</span> <i>' . esc_html( $t[0] ) . '.</i></li>';
	}
	$url = dct_zettel_am( strtotime( $s['datum'] . ' 12:00 UTC' ), true );
	return '<div><h4><b>' . (int) $s['stand'][0] . ':' . (int) $s['stand'][1] . '</b> <span>' . esc_html( $s['wo'] ) . '</span></h4><p>' . esc_html( implode( ', ', $dazu ) ) . '</p>'
		. ( $tore ? '<ol aria-label="Tore">' . $tore . '</ol>' : '' ) . ( $url ? '<p><a class="pfeil" href="' . esc_url( $url ) . '">Zum Spielzettel</a></p>' : '' ) . '</div>';
}

/**
 * Das Foto eines Abends mit Unterschrift, aus einer Zeile des Felds fd_kapitel. Leer ohne Foto.
 */
function dct_abende_foto( $f ) {
	return $f[0] ? '<figure class="festabend__foto">' . dct_foto_html( $f[0], 'halb-breit', $f[2] ) . '<figcaption class="bildtext">' . dct_unterschrift( $f[0] ) . '</figcaption></figure>' : '';
}

/** Ob der Abend aus einem einzigen Spiel besteht. Dann ist neben den Toren Platz für das Foto. */
function dct_abende_allein( $abend ) {
	return $abend && 1 === count( $abend['partien'] ) && 1 === count( $abend['partien'][0]['spiele'] );
}

/**
 * Alle Partien eines Abends: Überschrift, Kurve, Spiele. Nebeneinander liegen ihre Mittellinien auf einer Höhe.
 */
function dct_abende_partien( $abend, $foto = '' ) {
	// Über und unter der Mitte bleibt mindestens Platz für ein Tor, sonst sieht man nicht, was oben und was unten ist.
	$spanne = fn( $partien ) => array_map( fn( $n ) => max( 1, $n ), dct_abende_spanne( $partien ) );
	$html   = '';
	foreach ( $abend['partien'] as $p ) {
		list( $hoch, $tief ) = $spanne( array( $p ) );
		$felder = '';
		$spiele = '';
		$breit  = array();
		foreach ( dct_abende_stufen( $p ) as $i => $stuecke ) {
			$s       = $p['spiele'][ $i ];
			$breit[] = dct_abende_laenge( $s ) . 'fr';
			$felder .= '<div>' . dct_abende_svg( $stuecke, dct_abende_laenge( $s ), $hoch, $tief ) . '</div>';
			$spiele .= dct_abende_spiel( $s, $p, $i );
		}
		$html .= '<div class="partie" style="--h:' . $hoch . ';--t:' . $tief . ';--spalten:' . implode( ' ', $breit ) . '"><div class="partie__kopf"><h3>' . esc_html( $p['wett'] . ', ' . $p['runde'] . ' gegen ' . $p['gegen'] ) . '</h3>'
			. ( $p['ausgang'] ? '<p' . ( $p['art'] ? ' class="ist-' . esc_attr( $p['art'] ) . '"' : '' ) . '>' . esc_html( $p['ausgang'] ) . '</p>' : '' ) . '</div>'
			. '<div class="partie__kurve" aria-hidden="true">' . $felder . '</div><div class="partie__spiele' . ( $foto ? ' hat-foto' : '' ) . '">' . $spiele . $foto . '</div></div>';
	}
	list( $hoch, $tief ) = $spanne( $abend['partien'] );
	return '<div class="festabend__partien" style="--hoch:' . $hoch . ';--tief:' . $tief . ';--partien:' . implode( ' ', array_map( fn( $p ) => count( $p['spiele'] ) . 'fr', $abend['partien'] ) ) . '">' . $html . '</div>';
}

/**
 * „22 Abende im DFB-Pokal und im Europapokal. Fünf endeten mit einem Titel, zwölf mit einer Enttäuschung.“
 */
function dct_abende_satz( $abende ) {
	$art = array_count_values( array_map( 'dct_abende_art', $abende ) );
	$n   = count( $abende );
	return ( $n < 13 ? dct_zahlwort( $n, true ) : $n ) . ' Abende im DFB-Pokal und im Europapokal. ' . dct_zahlwort( $art['titel'] ?? 0, true ) . ' endeten mit einem Titel, ' . dct_zahlwort( $art['aus'] ?? 0 ) . ' mit einer Enttäuschung.';
}

/**
 * Der Abend von Florenz 2017 als Rechtecke, erst drei Tore hinten, am Ende eins vorn: je Stück von, bis, Stand, dazu die Länge und die Spanne.
 */
function dct_abende_florenz() {
	$abend = array_values( array_filter( dct_abende(), fn( $a ) => 2017 === $a['jahr'] ) )[0] ?? null;
	if ( ! $abend ) {
		return null;
	}
	$partie = $abend['partien'][0];
	$aus    = array();
	$x      = 0;
	foreach ( dct_abende_stufen( $partie ) as $i => $stuecke ) {
		foreach ( $stuecke as list( $von, $bis, $stand ) ) {
			$aus[] = array( $x + $von, $x + $bis, $stand );
		}
		$x += dct_abende_laenge( $partie['spiele'][ $i ] );
	}
	return array( array_values( array_filter( $aus, fn( $s ) => $s[2] ) ), $x, ...dct_abende_spanne( $abend['partien'] ) );
}

/**
 * Dieselbe Kurve für die Kacheln zum Stöbern. Feld 160 mal 90.
 */
function dct_abende_kachel() {
	$da = dct_abende_florenz();
	if ( ! $da ) {
		return '';
	}
	list( $stuecke, $laenge, $hoch, $tief ) = $da;
	$tor = 88 / ( $hoch + $tief );
	$b   = 160 / $laenge;
	$svg = '';
	foreach ( $stuecke as list( $von, $bis, $stand ) ) {
		$svg .= '<rect class="ist-' . ( $stand > 0 ? 's' : 'n' ) . '" x="' . round( $von * $b, 1 ) . '" y="' . round( ( $hoch - max( 0, $stand ) ) * $tor + 1, 1 ) . '" width="' . round( ( $bis - $von ) * $b + .2, 1 ) . '" height="' . round( abs( $stand ) * $tor, 1 ) . '"/>';
	}
	return $svg . '<rect class="ist-weiss" y="' . round( $hoch * $tor, 1 ) . '" width="160" height="2"/>';
}
