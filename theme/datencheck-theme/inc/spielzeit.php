<?php
/**
 * Alle Spielzeiten seit 1904: eine Übersicht mit einer kleinen Tabellenkurve je Saison und eine eigene Seite für jede.
 *
 * Adressen: /spielzeiten/ und /spielzeiten/1970-71/. Die Abschlusstabellen stehen in daten/tabellen.json,
 * gebaut und mit einer zweiten Quelle verglichen von werkzeuge/tabellen.py. Die 16 Spielzeiten davor kommen aus inc/vorzeit.php.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'spielzeit' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^spielzeiten/(\d{4}-\d{2})/?$', 'index.php?pagename=spielzeiten&spielzeit=$matches[1]', 'top' );
} );
// Nach einem Update des Themes einmal die Adressregeln neu schreiben und fehlende Bildgrößen ergänzen.
add_action( 'wp_loaded', function () {
	if ( get_option( 'dct_regeln' ) !== DCT_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'dct_regeln', DCT_VERSION );
		wp_schedule_single_event( time(), 'dct_bildgroessen' );
	}
} );

/** Alle Spielzeiten mit eigener Seite, ab 1949. */
function dct_spielzeit_jahre() {
	return array_merge( array_column( dct_vorzeit(), 0 ), array_column( dct_archiv()['zeiten'], 0 ) );
}

/**
 * Das Startjahr der aufgerufenen Spielzeit, 0 auf der Übersicht, null bei einer Adresse, die es nicht gibt.
 */
function dct_spielzeit_gewaehlt() {
	$wert = (string) get_query_var( 'spielzeit' );
	if ( '' === $wert ) {
		return 0;
	}
	$jahr = preg_match( '/^(\d{4})-(\d{2})$/', $wert, $m ) && ( (int) $m[1] + 1 ) % 100 === (int) $m[2] ? (int) $m[1] : 0;
	return $jahr && in_array( $jahr, dct_spielzeit_jahre(), true ) ? $jahr : null;
}

add_action( 'wp', function ( $wp ) {
	if ( is_page( 'spielzeiten' ) && null === dct_spielzeit_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

function dct_spielzeiten_seite() {
	$seite = dct_seite( 'spielzeiten' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * Adresse einer Spielzeit, leer solange es die Seite nicht gibt.
 */
function dct_spielzeit_url( $jahr ) {
	$seite = dct_spielzeiten_seite();
	if ( ! $seite || ! in_array( (int) $jahr, dct_spielzeit_jahre(), true ) ) {
		return '';
	}
	$kurz = $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 );
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'spielzeiten/' . $kurz ) ) : add_query_arg( 'spielzeit', $kurz, get_permalink( $seite ) );
}

/**
 * In welcher Spielzeit ein Tag liegt. $tag ist JJJJMMTT.
 */
function dct_spielzeit_von( $tag ) {
	return intdiv( $tag, 10000 ) - ( $tag % 10000 < 701 ? 1 : 0 );
}

/**
 * Alles über eine abgeschlossene Spielzeit: die Zeile aus dem Profil, dazu spiele, plaetze, tabelle, hinweis, auf und ab.
 */
function dct_spielzeit( $jahr ) {
	static $fertig = array();
	if ( isset( $fertig[ $jahr ] ) ) {
		return $fertig[ $jahr ];
	}
	$profil = array_column( dct_profil_zeiten(), null, 'jahr' );
	$z      = $profil[ $jahr ] ?? null;
	if ( ! $z || $z['neu'] ) {
		return null;
	}
	static $tabellen = null;
	$tabellen ??= wp_json_file_decode( get_template_directory() . '/daten/tabellen.json', array( 'associative' => true ) );
	$z['tabelle'] = array_map( fn( $t ) => array( $tabellen['vereine'][ $t[0] ] ) + $t, $tabellen['tabellen'][ $jahr ] ?? array() );
	$z['hinweis'] = $tabellen['hinweise'][ $jahr ] ?? '';
	$z['vereine'] = count( $z['tabelle'] ) ? count( $z['tabelle'] ) : 18;
	$roh          = array_values( array_filter( dct_archiv()['spiele'], fn( $s ) => dct_spielzeit_von( abs( $s[0] ) ) === $jahr ) );
	usort( $roh, fn( $a, $b ) => abs( $a[0] ) <=> abs( $b[0] ) );
	$z['spiele']  = array_map( 'dct_archiv_spiel', $roh );
	$z['plaetze'] = dct_plaetze( $jahr, array_map( fn( $s ) => abs( $s[0] ), $roh ) );
	$z['ab']      = 1 === $z['liga'] && 2 === ( $profil[ $jahr + 1 ]['liga'] ?? 0 );
	$z['auf']     = 2 === $z['liga'] && 1 === ( $profil[ $jahr + 1 ]['liga'] ?? 0 );
	$fertig[ $jahr ] = $z;
	return $z;
}

/** Der erste Tag, der nicht mehr zum Spieltag von $tag zählt: Dienstag, unter der Woche Freitag, spätestens der Tag von Gladbachs nächstem Spiel. Alles als JJJJMMTT. */
function dct_plaetze_grenze( $tag, $naechster ) {
	if ( ! $naechster ) {
		return 99999999;
	}
	$mittag = gmmktime( 12, 0, 0, intdiv( $tag, 100 ) % 100, $tag % 100, intdiv( $tag, 10000 ) );
	$wtag   = (int) gmdate( 'N', $mittag );
	$noch   = $wtag > 4 ? 8 - $wtag : ( 1 === $wtag ? 0 : 4 - $wtag );
	return min( $naechster, (int) gmdate( 'Ymd', $mittag + ( $noch + 1 ) * DAY_IN_SECONDS ) );
}

/**
 * Der Tabellenplatz nach jedem Spieltag, wie weit er reicht, steht in dct_plaetze_grenze(). Gegen die Spieltage seit 2009/10 geprüft: Alle 578 Plätze stimmen.
 */
function dct_plaetze( $jahr, $tage ) {
	$stand = dct_archiv()['stand'][ $jahr ] ?? array();
	$aus   = array();
	$i     = 0;
	$platz = $stand[0][1] ?? 0;
	foreach ( $tage as $n => $tag ) {
		$grenze = dct_plaetze_grenze( $tag, $tage[ $n + 1 ] ?? 0 );
		while ( isset( $stand[ $i ] ) && ( $stand[ $i ][0] < $grenze || $stand[ $i ][0] <= $tag ) ) {
			$platz = $stand[ $i ][1];
			++$i;
		}
		$aus[] = $platz;
	}
	return $aus;
}

/**
 * „Deutscher Meister und UEFA-Cup-Sieger“, „Platz 5 und Pokalsieger“, „Platz 18 und Abstieg“, „Zweite Liga, Platz 2 und Aufstieg“
 */
function dct_spielzeit_rang( $z ) {
	$teile = array();
	if ( ! empty( $z['alt'] ) ) {
		$teile[] = $z['klasse'] . ', Platz ' . $z['platz'];
	} elseif ( ! in_array( 'Meister', $z['titel'], true ) ) {
		$teile[] = 2 === $z['liga'] && 1 === $z['platz'] ? 'Zweitligameister' : ( 2 === $z['liga'] ? 'Zweite Liga, ' : '' ) . 'Platz ' . $z['platz'];
	}
	foreach ( $z['titel'] as $t ) {
		$teile[] = 'Meister' === $t ? 'Deutscher Meister' : $t;
	}
	if ( ! empty( $z['ab'] ) || ! empty( $z['auf'] ) ) {
		$teile[] = empty( $z['ab'] ) ? 'Aufstieg' : 'Abstieg';
	}
	// Im Mai 2011 blieb Gladbach nach zwei Spielen gegen Bochum in der Liga.
	if ( 2010 === $z['jahr'] ) {
		$teile[] = 'Rettung in der Relegation';
	}
	usort( $teile, fn( $a, $b ) => ( 'Deutscher Meister' === $b ) <=> ( 'Deutscher Meister' === $a ) );
	return str_replace( 'Platz ', "Platz\u{a0}", implode( ' und ', $teile ) );
}

/**
 * Der Satz auf dem Bild zum Teilen, da steht der Platz schon groß.
 */
function dct_spielzeit_kurz( $z ) {
	$rang = implode( ' und ', array_filter( explode( ' und ', dct_spielzeit_rang( $z ) ), fn( $t ) => ! str_contains( $t, 'Platz' ) ) );
	$tore = $z['tore'] . ':' . $z['gegen'];
	return $rang ? $rang . ' mit ' . $tore . ' Toren' : ( 2 === $z['liga'] ? 'Zweite Liga, ' : '' ) . $z['s'] . ' Siege und ' . $tore . ' Tore';
}

/**
 * Ab welchem Platz es in dieser Spielzeit nach unten ging, die Relegation mitgezählt. In der zweiten Liga 0.
 * Bis 1974 stiegen zwei Vereine ab. 1991/92 spielten nach der Wiedervereinigung 20 Vereine, vier davon stiegen ab.
 */
function dct_abstiegsraum( $z ) {
	if ( 1 !== $z['liga'] ) {
		return 0;
	}
	return $z['jahr'] < 1974 || 1991 === $z['jahr'] ? 17 : 16;
}

function dct_spielzeit_satz( $z ) {
	return dct_menge( $z['s'], 'Sieg', 'Siege' ) . ', ' . $z['u'] . ' Remis, ' . dct_menge( $z['n'], 'Niederlage', 'Niederlagen' ) . ' und ' . $z['tore'] . ':' . $z['gegen'] . ' Tore. Das gab ' . dct_menge( $z['punkte'], 'Punkt', 'Punkte' ) . ( $z['jahr'] < 1995 ? ', für einen Sieg waren es damals zwei.' : '.' );
}

/**
 * Überschrift über der Kurve. Die ersten Spieltage zählen nicht mit, da springt die Tabelle noch.
 */
function dct_spielzeit_kurventitel( $z ) {
	$p = $z['plaetze'];
	$n = count( $p );
	if ( ! $n ) {
		return '';
	}
	if ( 1 === end( $p ) && 1 === $z['platz'] ) {
		$i = $n;
		while ( $i > 0 && 1 === $p[ $i - 1 ] ) {
			--$i;
		}
		$oben = count( array_keys( $p, 1, true ) );
		if ( $i + 1 < $n && $oben > $n / 2 && $oben > ( $n - $i ) * 1.5 ) {
			return 'Nach ' . $oben . ' von ' . $n . ' Spielen Erster';
		}
		return $i ? ( $i + 1 === $n ? ( in_array( 1, array_slice( $p, 4, -1 ), true ) ? 'Am letzten Spieltag zurück an die Spitze' : 'Erst am letzten Spieltag ganz oben' ) : 'Seit dem ' . ( $i + 1 ) . '. Spiel ganz oben' ) : 'Vom ersten bis zum letzten Spiel ganz oben';
	}
	// Ab- und Aufstieg: seit wann stand Gladbach auf so einem Platz?
	if ( ! empty( $z['ab'] ) || ! empty( $z['auf'] ) ) {
		$da = empty( $z['ab'] ) ? fn( $x ) => $x <= 3 : fn( $x ) => $x >= 16;
		$i  = $n;
		while ( $i > 0 && $da( $p[ $i - 1 ] ) ) {
			--$i;
		}
		if ( $i && $i < $n ) {
			return 'Seit dem ' . ( $i + 1 ) . '. Spiel auf einem ' . ( empty( $z['ab'] ) ? 'Aufstiegsplatz' : 'Abstiegsplatz' );
		}
	}
	$rest = array_slice( $p, min( 4, $n - 1 ) );
	$a    = min( $rest );
	$b    = max( $rest );
	$ende = $z['platz'];
	// „Nach 13 Spielen Erster, am Ende Zweiter“: der letzte Spieltag auf dem besten oder dem schlechtesten Platz.
	$nach = fn( $platz ) => 'Nach ' . ( 5 + max( array_keys( $rest, $platz, true ) ) ) . ' Spielen ' . dct_platz_wort( $platz, $z['vereine'] ) . ', am Ende ' . ( 2010 === $z['jahr'] ? 'gerettet' : dct_platz_wort( $ende, $z['vereine'] ) );
	if ( $n > 9 && ( 1 === $a || $b === $z['vereine'] ) && $ende > 1 && $ende < $z['vereine'] ) {
		return $nach( 1 === $a ? $a : $b );
	}
	foreach ( array( $b, $a ) as $wende ) {
		if ( abs( $wende - $ende ) >= 8 ) {
			return 'Von Platz ' . $wende . ' auf Platz ' . $ende;
		}
	}
	if ( $n > 9 && $p[ $n - 2 ] - $ende >= 3 ) {
		return 'Am letzten Spieltag von Platz ' . $p[ $n - 2 ] . ' auf Platz ' . $ende;
	}
	foreach ( $n > 24 ? array( 2, 3, 4, 5 ) : array() as $grenze ) {
		$i = $n;
		while ( $i > 0 && $p[ $i - 1 ] <= $grenze ) {
			--$i;
		}
		if ( $n - $i >= 20 ) {
			return 'Seit dem ' . ( $i + 1 ) . '. Spiel immer ' . ( 1 === count( array_unique( array_slice( $p, $i ) ) ) ? dct_platz_wort( $ende, $z['vereine'] ) : 'unter den ersten ' . dct_zahlwort( $grenze ) );
		}
	}
	if ( $n > 9 && max( $b - $ende, $ende - $a ) >= 3 ) {
		return $nach( $b - $ende >= min( 5, $ende - $a ) ? $b : $a );
	}
	return $a === $b ? 'Fast die ganze Saison auf Platz ' . $a : 'Ab dem 5. Spiel immer zwischen Platz ' . $a . ' und ' . $b;
}

/**
 * Treppenlinie der Plätze für ein SVG mit einer Einheit je Spiel und Platz.
 */
function dct_platzlinie( $plaetze ) {
	$pfad = '';
	foreach ( $plaetze as $i => $p ) {
		$y     = $p - .5;
		$pfad .= ( $i ? 'V' . $y : 'M0 ' . $y ) . 'H' . ( $i + 1 );
	}
	return $pfad;
}

/** Die Tabelle der laufenden Saison nach jedem Spieltag mit demselben Schnitt wie in dct_plaetze(): je Spiel von Gladbach die Vereine in ihrer Reihenfolge. */
function dct_tafeln_jetzt() {
	$l    = dct_liga();
	$wir  = $l ? array_values( array_filter( $l['spiele'], fn( $s ) => DCT_VEREIN === $s['heim'] || DCT_VEREIN === $s['gast'] ) ) : array();
	$tage = array_map( fn( $s ) => dct_tag( $s['zeit'] ), $wir );
	$aus  = array();
	foreach ( $tage as $i => $tag ) {
		$grenze = dct_plaetze_grenze( $tag, $tage[ $i + 1 ] ?? 0 );
		$aus[]  = array_column( dct_liga_tabelle( array( 'spiele' => array_filter( $l['spiele'], fn( $r ) => dct_tag( $r['zeit'] ) < $grenze || dct_tag( $r['zeit'] ) <= $tag ) ) + $l ), 'id' );
	}
	return $aus;
}

/** Wie dct_plaetze() für die laufende Saison. */
function dct_plaetze_jetzt() {
	return array_map( fn( $t ) => 1 + (int) array_search( DCT_VEREIN, $t, true ), dct_tafeln_jetzt() );
}

/**
 * Kachel einer Spielzeit: Jahr, Platz und die Kurve durch die Tabelle. Die laufende Saison führt zur Saisonseite.
 */
function dct_zeit_kachel( $z ) {
	$voll = $z['neu'] ? null : dct_spielzeit( $z['jahr'] );
	$url  = dct_spielzeit_url( $z['jahr'] );
	if ( $z['neu'] ) {
		$seite = dct_seite( 'saison' );
		$url   = $seite && 'publish' === get_post_status( $seite ) ? get_permalink( $seite ) : '';
	}
	$art  = in_array( 'Meister', $z['titel'], true ) ? 'ist-meister' : ( 2 === $z['liga'] ? 'ist-zweite' : ( $z['titel'] ? 'ist-pokal' : '' ) );
	$html = '<b aria-hidden="true">' . (int) $z['platz'] . '</b><span>' . esc_html( dct_zeit_name( $z['jahr'] ) ) . '<i class="screen-reader-text">' . esc_html( ', ' . dct_spielzeit_rang( $voll ?? $z ) . ( $z['laeuft'] ? ', läuft noch' : '' ) ) . '</i></span>';
	if ( $voll ) {
		$html .= '<svg viewBox="0 0 ' . count( $voll['plaetze'] ) . ' ' . (int) $voll['vereine'] . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . dct_platzlinie( $voll['plaetze'] ) . '"/></svg>';
	} elseif ( $z['laeuft'] ) {
		// Die Kurve bricht dort ab, wo die Saison gerade steht.
		$linie = dct_platzlinie( dct_plaetze_jetzt() );
		$html .= $linie ? '<svg viewBox="0 0 34 18" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . $linie . '"/></svg>' : '<em aria-hidden="true">läuft</em>';
	}
	return '<li' . ( $art ? ' class="' . $art . '"' : '' ) . '>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $html . '</a>' : '<span class="kachel-leer">' . $html . '</span>' ) . '</li>';
}

/**
 * Für die Seite „Aus der Kull“: die Spielzeiten mit einem Titel.
 */
function dct_titel_spielzeiten() {
	$seite = dct_spielzeiten_seite();
	$alle  = $seite ? dct_profil_zeiten() : array();
	$titel = array_filter( $alle, fn( $z ) => $z['titel'] && ! $z['neu'] );
	if ( ! $titel ) {
		return '';
	}
	return '<section class="titeljahre" aria-labelledby="t-titel"><h2 class="ueberschrift" id="t-titel">' . esc_html( dct_zahlwort( count( $titel ), true ) . ' Spielzeiten mit Titel' ) . '</h2><p class="kull__text">' . esc_html( 'Grün war Gladbach Meister, weiß gab es den Pokal oder den UEFA-Cup.' ) . ' ' . esc_html( 'Die Linie ist der Weg durch die Tabelle, die Zahl der Platz am Ende.' ) . '</p><ol class="zeiten__raster">'
		. implode( '', array_map( 'dct_zeit_kachel', $titel ) ) . '</ol></section>';
}

/**
 * „gegen Köln“, „gegen den HSV“, „bei Bayern“, „beim HSV“, „auf Schalke“
 */
function dct_gegen( $s ) {
	return $s['heim'] ? 'gegen ' . dct_gegner_den( $s['gegner'] ) : dct_gegner_bei( $s['gegner'] );
}

/**
 * Was in der Spielzeit auffiel: array( Zahl, Überschrift, Text ).
 */
function dct_spielzeit_auffaellig( $z ) {
	$sp    = $z['spiele'];
	$aus   = array();
	$tag   = fn( $s ) => wp_date( 'j. F Y', $s['datum'] );
	$folge = function ( $serie ) use ( $tag ) {
		return dct_zeitspanne( $serie[0]['datum'], end( $serie )['datum'] );
	};
	$satz = fn( $s ) => dct_gegen( $s ) . ', ' . $tag( $s );
	$hoch = $sp;
	usort( $hoch, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'] ) );
	$tief = $sp;
	usort( $tief, fn( $a, $b ) => array( $b['gegen'] - $b['tore'], $b['gegen'] ) <=> array( $a['gegen'] - $a['tore'], $a['gegen'] ) );
	if ( $hoch && $hoch[0]['tore'] > $hoch[0]['gegen'] ) {
		$aus[] = array( $hoch[0]['tore'] . ':' . $hoch[0]['gegen'], 'Höchster Sieg', dct_gleich_hoch( $hoch, $satz ) );
	}
	if ( $tief && $tief[0]['tore'] < $tief[0]['gegen'] ) {
		$aus[] = array( $tief[0]['tore'] . ':' . $tief[0]['gegen'], 'Höchste Niederlage', dct_gleich_hoch( $tief, $satz ) );
	}
	foreach ( array( 'Spiele ohne Niederlage' => fn( $s ) => $s['tore'] >= $s['gegen'], 'Spiele ohne Sieg' => fn( $s ) => $s['tore'] <= $s['gegen'] ) as $name => $gilt ) {
		$serie = dct_serie( $sp, $gilt );
		if ( count( $serie ) > 2 ) {
			$aus[] = array( count( $serie ), $name, $folge( $serie ) );
		}
	}
	return array_merge( $aus, dct_chancen_spielzeit( $z['jahr'] ) );
}

/**
 * Geschichten aus der Kull, die in dieser Spielzeit passiert sind.
 */
function dct_spielzeit_geschichten( $jahr ) {
	$aus = array();
	foreach ( dct_tag_geschichten() as $tag => $liste ) {
		foreach ( $liste as $g ) {
			if ( dct_spielzeit_von( $g[1] * 10000 + (int) $tag ) === $jahr ) {
				$aus[] = $g[0];
			}
		}
	}
	return $aus;
}

/**
 * Die Wege von einer Geschichte zu ihrem Spiel und zu ihrer Spielzeit, für dct_wege().
 */
function dct_spielzeit_weg( $post ) {
	if ( ! preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', dct_feld( $post, 'tag' ), $m ) ) {
		return array();
	}
	$jahr = dct_spielzeit_von( (int) ( $m[1] . $m[2] . $m[3] ) );
	$zeit = array_column( dct_elf_spiele(), 'zeit', 'post' )[ $post->ID ] ?? (int) gmmktime( 12, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] );
	$url  = dct_zettel_am( $zeit );
	$url  = $url ? $url : dct_zettel_am( $zeit, true );
	return array_merge( $url ? array( array( $url, 'Der Spielzettel vom ' . wp_date( 'j.', $zeit ) . "\u{a0}" . wp_date( 'F Y', $zeit ) ) ) : array(), array( array( dct_spielzeit_url( $jahr ), 'Die ganze Spielzeit ' . dct_zeit_name( $jahr ) ) ) );
}

/* Titel, Beschreibung und Adresse für Suchmaschinen und geteilte Links. */
function dct_spielzeit_kopf() {
	$jahr = is_page( 'spielzeiten' ) && ! is_404() ? dct_spielzeit_gewaehlt() : 0;
	return $jahr ? dct_spielzeit( $jahr ) ?? dct_vorzeit_spielzeit( $jahr ) : null;
}
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$z = $post && 'spielzeiten' === $post->post_name ? dct_spielzeit_kopf() : null;
	return $z ? 'Gladbach ' . dct_zeit_name( $z['jahr'] ) . ': ' . ( isset( dct_mannschaft_schnitte()[ $z['jahr'] ] ) ? 'Kader, Spiele, ' : '' ) . dct_spielzeit_rang( $z ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$z = 'spielzeiten' === $post->post_name ? dct_spielzeit_kopf() : null;
	return $z ? dct_spielzeit_url( $z['jahr'] ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$z     = dct_spielzeit_kopf();
	$offen = false;
	$text  = ! $z ? '' : ( ! empty( $z['alt'] ) ? dct_vorzeit_beschreibung( $z ) : 'Alle ' . count( $z['spiele'] ) . ' Spiele von Borussia Mönchengladbach ' . dct_zeit_name( $z['jahr'] ) . ( isset( dct_mannschaft_schnitte()[ $z['jahr'] ] ) ? ', der ganze Kader mit Trainer und die Abschlusstabelle: ' : ', die Abschlusstabelle und der Weg durch die Saison: ' ) . dct_menge( $z['s'], 'Sieg', 'Siege' ) . ', ' . $z['u'] . ' Remis, ' . dct_menge( $z['n'], 'Niederlage', 'Niederlagen' ) . '.' );
	return $z ? ( $einzeln ? $text : array( $text ) ) : $wert;
}, 10, 4 );

/* Jede Spielzeit steht in der Sitemap, sobald die Seite veröffentlicht ist. */
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'spielzeiten', new DCT_Sitemap( 'spielzeiten', fn() => array_map( 'dct_spielzeit_url', dct_spielzeiten_seite() ? dct_spielzeit_jahre() : array() ) ) );
	}
} );
