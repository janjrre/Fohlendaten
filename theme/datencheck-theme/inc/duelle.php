<?php
/**
 * Gladbach gegen alle: jeder Gegner seit 1965 mit einer eigenen Seite, jedes Ligaspiel als Kästchen mit Ergebnis.
 *
 * Adressen: /duelle/ und /duelle/bayern/.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'duell' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^duelle/([a-z0-9-]+)/?$', 'index.php?pagename=duelle&duell=$matches[1]', 'top' );
} );

/**
 * Alle Ligaspiele je Gegner, das älteste zuerst: Name => Spiele. Nach dem Alphabet sortiert, „1860 München“ steht vorn.
 */
function dct_duell_vereine() {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( dct_alle_spiele() as $s ) {
			$alle[ dct_gegner_heute( $s['gegner'] ) ][] = $s;
		}
		uksort( $alle, fn( $a, $b ) => strnatcasecmp( dct_duell_kurz( $a ), dct_duell_kurz( $b ) ) );
	}
	return $alle;
}

/**
 * „1. FC Köln“ gibt es hier nicht, „Köln“ wird „koeln“ und „St. Pauli“ „st-pauli“.
 */
function dct_duell_kurz( $name ) {
	return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( strtr( $name, array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue', 'ß' => 'ss' ) ) ) ) ), '-' );
}

/**
 * Der aufgerufene Gegner, leer auf der Übersicht, null bei einer Adresse, die es nicht gibt.
 */
function dct_duell_gewaehlt() {
	$wert = (string) get_query_var( 'duell' );
	if ( '' === $wert ) {
		return '';
	}
	foreach ( array_keys( dct_duell_vereine() ) as $name ) {
		if ( dct_duell_kurz( (string) $name ) === $wert ) {
			return (string) $name;
		}
	}
	return null;
}

add_action( 'wp', function () {
	if ( is_page( 'duelle' ) && null === dct_duell_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

function dct_duelle_seite() {
	$seite = dct_seite( 'duelle' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * Adresse eines Gegners, leer solange es die Seite nicht gibt oder der Verein nie in der Liga gegen Gladbach spielte.
 */
function dct_duell_url( $name ) {
	$seite = dct_duelle_seite();
	$name  = $seite ? dct_gegner_heute( dct_archiv_verein( $name ) ?: $name ) : '';
	if ( ! $seite || ! isset( dct_duell_vereine()[ $name ] ) ) {
		return '';
	}
	$kurz = dct_duell_kurz( $name );
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'duelle/' . $kurz ) ) : add_query_arg( 'duell', $kurz, get_permalink( $seite ) );
}

/**
 * Siege, Remis, Niederlagen, Tore, Gegentore.
 */
function dct_bilanz( $spiele ) {
	$b = array( 0, 0, 0, 0, 0 );
	foreach ( $spiele as $s ) {
		++$b[ $s['tore'] > $s['gegen'] ? 0 : ( $s['tore'] === $s['gegen'] ? 1 : 2 ) ];
		$b[3] += $s['tore'];
		$b[4] += $s['gegen'];
	}
	return $b;
}

/**
 * Der Balken aus drei Teilen, so breit wie ihr Anteil.
 */
function dct_bilanz_balken( $b, $zahlen = false ) {
	$html = '';
	foreach ( array( 's', 'u', 'n' ) as $i => $art ) {
		$html .= $b[ $i ] ? '<i class="ist-' . $art . '" style="flex-grow:' . (int) $b[ $i ] . '">' . ( $zahlen ? (int) $b[ $i ] : '' ) . '</i>' : '';
	}
	return $html;
}

function dct_duell_art( $s ) {
	return $s['tore'] > $s['gegen'] ? 's' : ( $s['tore'] === $s['gegen'] ? 'u' : 'n' );
}

/**
 * Welches Spiel zuerst groß dasteht: der höchste Sieg, bei Gleichstand der jüngste.
 */
function dct_duell_erstes( $spiele ) {
	$wahl = count( $spiele ) - 1;
	foreach ( $spiele as $i => $s ) {
		$b    = $spiele[ $wahl ];
		$wahl = array( $s['tore'] - $s['gegen'], $s['tore'] ) >= array( $b['tore'] - $b['gegen'], $b['tore'] ) ? $i : $wahl;
	}
	return $wahl;
}

/**
 * Das Feld: je Spielzeit oben das Heimspiel und unten das Auswärtsspiel, je Jahrzehnt eine Reihe.
 */
function dct_duell_feld( $spiele, $wahl ) {
	$je  = array();
	foreach ( $spiele as $i => $s ) {
		$je[ dct_spielzeit_von( dct_tag( $s['datum'] ) ) ][ $s['heim'] ? 0 : 1 ] = $i;
	}
	$von   = min( array_column( dct_archiv()['zeiten'], 0 ) );
	$bis   = max( max( array_keys( $je ) ), dct_spielzeit_von( dct_tag() ) );
	$reihe = array_unique( array_map( fn( $j ) => intdiv( $j, 10 ), array_keys( $je ) ) );
	$html  = '';
	for ( $j = $von; $j <= $bis; $j++ ) {
		// Jahrzehnte ganz ohne Duell fallen weg.
		if ( ! in_array( intdiv( $j, 10 ), $reihe, true ) ) {
			continue;
		}
		$zellen = '';
		foreach ( array( 0, 1 ) as $ort ) {
			$i       = $je[ $j ][ $ort ] ?? null;
			$zellen .= null === $i ? '<b></b>' : '<b class="ist-' . dct_duell_art( $spiele[ $i ] ) . ( $i === $wahl ? ' ist-da' : '' ) . '" data-i="' . (int) $i . '">' . (int) $spiele[ $i ]['tore'] . ':' . (int) $spiele[ $i ]['gegen'] . '</b>';
		}
		$html .= '<li' . ( isset( $je[ $j ] ) ? '' : ' class="ist-leer"' ) . ( $j === $von ? ' style="grid-column:' . ( $j % 10 + 1 ) . '"' : '' ) . '><small' . ( 0 === $j % 5 || ( $j === $von && $j % 5 < 4 ) ? ' class="ist-fuenf"' : '' ) . '>' . esc_html( dct_zeit_name( $j ) ) . '</small>' . $zellen . '</li>';
	}
	return '<ol class="gegen__feld" aria-hidden="true">' . $html . '</ol>';
}

/**
 * Dasselbe Ergebnis gab es mehr als einmal: beide Spiele nennen, ab dreien „dreimal, zuletzt …“. $spiele ist schon sortiert, vorn steht das gemeinte.
 */
function dct_gleich_hoch( $spiele, $satz ) {
	$gleich = array_values( array_filter( $spiele, fn( $s ) => $s['tore'] === $spiele[0]['tore'] && $s['gegen'] === $spiele[0]['gegen'] ) );
	usort( $gleich, fn( $a, $b ) => $b['datum'] <=> $a['datum'] );
	$n = count( $gleich );
	if ( $n > 2 ) {
		return dct_mal( $n ) . ', zuletzt ' . $satz( $gleich[0] );
	}
	// „zu Hause, 12. Mai 1984 und 30. Mai 1981“: Was gleich anfängt, steht nur einmal da.
	$teile = array_map( fn( $s ) => explode( ', ', $satz( $s ), 2 ), $gleich );
	return 2 === $n && $teile[0][0] === $teile[1][0] ? $teile[0][0] . ', ' . $teile[0][1] . ' und ' . $teile[1][1] : implode( ', und ', array_map( $satz, $gleich ) );
}

/**
 * Was auffällt: array( Zahl, Überschrift, Text ).
 */
function dct_duell_auffaellig( $spiele ) {
	$aus   = array();
	$tag   = fn( $s ) => wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] );
	$satz  = fn( $s ) => ( $s['heim'] ? 'zu Hause, ' : 'auswärts, ' ) . $tag( $s );
	$sortiert = $spiele;
	usort( $sortiert, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'], $b['datum'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'], $a['datum'] ) );
	$hoch = $sortiert;
	usort( $sortiert, fn( $a, $b ) => array( $b['gegen'] - $b['tore'], $b['gegen'], $b['datum'] ) <=> array( $a['gegen'] - $a['tore'], $a['gegen'], $a['datum'] ) );
	$tief = $sortiert;
	if ( $hoch[0]['tore'] > $hoch[0]['gegen'] ) {
		$aus[] = array( $hoch[0]['tore'] . ':' . $hoch[0]['gegen'], 'Höchster Sieg', dct_gleich_hoch( $hoch, $satz ) );
	}
	if ( $tief[0]['tore'] < $tief[0]['gegen'] ) {
		$aus[] = array( $tief[0]['tore'] . ':' . $tief[0]['gegen'], 'Höchste Niederlage', dct_gleich_hoch( $tief, $satz ) );
	}
	// Der letzte Sieg, getrennt nach zu Hause und auswärts.
	foreach ( array( 'zu Hause', 'auswärts' ) as $i => $ort ) {
		$dort  = array_filter( $spiele, fn( $s ) => (bool) $s['heim'] === ! $i );
		$siege = array_filter( $dort, fn( $s ) => $s['tore'] > $s['gegen'] );
		$zu    = end( $siege );
		if ( $zu && count( $dort ) > 1 ) {
			$aus[] = array( $zu['tore'] . ':' . $zu['gegen'], 'Letzter Sieg ' . $ort, $tag( $zu ) );
		} elseif ( count( $dort ) > 2 ) {
			$aus[] = array( '0', 'Siege ' . $ort, 'in ' . count( $dort ) . ' Versuchen' );
		}
	}
	foreach ( array( 'ohne Niederlage' => fn( $s ) => $s['tore'] >= $s['gegen'], 'ohne Sieg' => fn( $s ) => $s['tore'] <= $s['gegen'] ) as $name => $gilt ) {
		$serie = dct_serie( $spiele, $gilt );
		if ( count( $serie ) > 2 ) {
			$aus[] = array( count( $serie ), 'Duelle ' . $name, dct_zeitspanne( $serie[0]['datum'], end( $serie )['datum'] ) . ( end( $serie ) === end( $spiele ) && end( $spiele )['datum'] > time() - 2 * YEAR_IN_SECONDS ? ', läuft noch' : '' ) );
		}
	}
	return $aus;
}

/**
 * Beiträge, in deren Titel der Verein steht.
 */
function dct_duell_beitraege( $name, $anzahl = 4 ) {
	$muster = '/(?<!\pL)' . preg_quote( $name, '/' ) . '(?!\pL)/u';
	return array_slice( array_values( array_filter( dct_beitraege( array( 'numberposts' => 200 ) ), fn( $p ) => preg_match( $muster, html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) ) ), 0, $anzahl );
}

/**
 * Link vom nächsten Spiel und von der Bilanz in einem Beitrag zur ganzen Seite.
 */
function dct_duell_link( $name ) {
	$url  = dct_duell_url( $name );
	$name = dct_gegner_heute( dct_archiv_verein( $name ) ?: $name );
	return $url ? '<p><a class="pfeil" href="' . esc_url( $url ) . '">' . esc_html( dct_alle( count( dct_duell_vereine()[ $name ] ), 'Duell', 'Duelle' ) . ' gegen ' . dct_gegner_den( $name ) ) . '</a></p>' : '';
}

/* Titel, Beschreibung und Adresse für Suchmaschinen und geteilte Links. */
function dct_duell_kopf() {
	return is_page( 'duelle' ) && ! is_404() ? (string) dct_duell_gewaehlt() : '';
}
/** „gewann 2:1“, „verlor 0:2“, „holte ein 1:1“, im Pokal auch „nach Verlängerung“. */
function dct_duell_ausgang( $s ) {
	$stand = $s['tore'] . ':' . $s['gegen'];
	if ( ! empty( $s['elfer'] ) ) {
		return 'spielte ' . $stand . ', das Elfmeterschießen ging ' . implode( ':', (array) $s['elfer'] ) . ' aus';
	}
	return array( 'n' => 'verlor ', 'u' => 'holte ein ', 's' => 'gewann ' )[ dct_duell_art( $s ) ] . $stand . ( empty( $s['lang'] ) ? '' : ' nach Verlängerung' );
}

/** Fotos vom richtigen Stadion, die auf die Seite des Gegners trotzdem nicht passen: im Mittelkreis liegt das Wappen der Bayern, oder man sieht nur die Kurve. */
const DCT_DUELL_UNPASSEND = array( '1860 München' => 'allianz-2014', 'Bremen' => 'weser-gladbach-2006' );

/**
 * Das Stadion des Gegners: array( Kürzel, Satz ) oder null. Das letzte, in dem Gladbach dort spielte, darin am liebsten ein Foto mit Gladbach, sonst das neueste.
 * Fotos aus $weg stehen schon auf der Seite und kommen nur, wenn es vom selben Stadion kein anderes gibt.
 * Der Satz sagt, wann Gladbach zuletzt dort war und wie es ausging. Nur wo Gladbach noch nie spielte, steht, wer dort zu Hause ist.
 */
function dct_duell_foto( $name, $weg = array() ) {
	$wann = fn( $x ) => $x > 9999 ? intdiv( $x, 10000 ) : $x; // Manche Grenze ist ein Tag (JJJJMMTT).
	$dort = array_filter( array_merge( dct_duell_vereine()[ $name ], array_filter( dct_pokal(), fn( $s ) => dct_gegner_heute( $s['gegner'] ) === $name ) ), fn( $s ) => ! $s['heim'] && empty( $s['ort'] ) && empty( $s['laeuft'] ) );
	$bis  = $dort ? (int) wp_date( 'Y', max( array_column( $dort, 'datum' ) ) ) : 2100;
	$alle = array_filter( dct_lager_stadien()[ $name ] ?? array(), 'is_array' );
	$orte = array_filter( $alle, fn( $o ) => $wann( $o[1] ) <= $bis );
	$orte = array_values( $orte ? $orte : $alle ); // Elversberg hat seit dem letzten Besuch umgebaut.
	usort( $orte, fn( $a, $b ) => array( $wann( $b[2] ), $wann( $b[1] ) ) <=> array( $wann( $a[2] ), $wann( $a[1] ) ) );
	foreach ( $orte as $o ) {
		$wahl = array();
		foreach ( dct_lager() as $k => $f ) {
			if ( $f['wo'] === $o[0] ) {
				// Ein Luftbild oder ein kleines Foto kommt nur, wenn es vom selben Stadion nichts Besseres gibt.
				$wahl[ $k ] = $f['jahr'] + ( $f['wir'] ? 30 : 0 ) - ( str_contains( $k, '-luft' ) ? 60 : 0 ) - ( $f['b'] < 900 ? 40 : 0 ) - ( $f['h'] > $f['b'] ? 30 : 0 ) - ( in_array( (string) $k, $weg, true ) || ( DCT_DUELL_UNPASSEND[ $name ] ?? '' ) === (string) $k ? 80 : 0 );
			}
		}
		if ( $wahl ) {
			arsort( $wahl );
			$war  = array_filter( $dort, fn( $s ) => dct_tag( $s['datum'] ) >= ( $o[1] > 9999 ? $o[1] : $o[1] * 10000 ) && dct_tag( $s['datum'] ) <= ( $o[2] > 9999 ? $o[2] : $o[2] * 10000 + 1231 ) );
			$satz = 'Hier spielt ' . preg_replace( '/^den /', 'der ', dct_gegner_den( $name ) ) . ' zu Hause.';
			// War Gladbach nur vor dem Umbau da, steht das dabei.
			$da = $war ? $war : $dort;
			if ( $da ) {
				usort( $da, fn( $a, $b ) => $b['datum'] <=> $a['datum'] );
				$satz = 'Zuletzt war Gladbach ' . wp_date( $da[0]['sicher'] ? '\a\m j. F Y' : '\i\m F Y', $da[0]['datum'] ) . ( 'DFB-Pokal' === ( $da[0]['wett'] ?? '' ) ? ' im Pokal' : '' ) . ' hier und ' . dct_duell_ausgang( $da[0] ) . '.' . ( $war ? '' : ' Danach wurde umgebaut.' );
			}
			return array( (string) array_key_first( $wahl ), $satz );
		}
	}
	return null;
}

/**
 * Titel für die Trefferliste. Bei langen Namen kürzer, sonst schneidet Google das Jahr ab.
 */
function dct_duell_suchtitel( $name ) {
	$alle = dct_duell_vereine()[ $name ];
	foreach ( count( $alle ) > 1 ? array( 'Bilanz und alle Duelle seit ', 'Bilanz und Duelle seit ', 'Bilanz seit ' ) : array( 'das einzige Duell ' ) as $was ) {
		$titel = 'Gladbach gegen ' . dct_gegner_den( $name ) . ': ' . $was . wp_date( 'Y', $alle[0]['datum'] );
		if ( mb_strlen( $titel ) <= 62 ) {
			break;
		}
	}
	return $titel;
}
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$name = $post && 'duelle' === $post->post_name ? dct_duell_kopf() : '';
	return '' !== $name ? dct_duell_suchtitel( $name ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$name = 'duelle' === $post->post_name ? dct_duell_kopf() : '';
	return '' !== $name ? dct_duell_url( $name ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$name  = dct_duell_kopf();
	$offen = false;
	if ( '' === $name ) {
		return $wert;
	}
	$b    = dct_bilanz( dct_duell_vereine()[ $name ] );
	$zahl = array_sum( array_slice( $b, 0, 3 ) );
	$text = dct_alle( $zahl, 'Ligaspiel', 'Ligaspiele' ) . ' von Borussia Mönchengladbach gegen ' . dct_gegner_den( $name ) . ': ' . dct_menge( $b[0], 'Sieg', 'Siege' ) . ', ' . $b[1] . ' Remis, ' . dct_menge( $b[2], 'Niederlage', 'Niederlagen' ) . ', dazu Ergebnisse, Torschützen und Serien.';
	return $einzeln ? $text : array( $text );
}, 10, 4 );

/* Jeder Gegner steht in der Sitemap, sobald die Seite veröffentlicht ist. */
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'duelle', new DCT_Sitemap( 'duelle', fn() => dct_duelle_seite() ? array_map( 'dct_duell_url', array_map( 'strval', array_keys( dct_duell_vereine() ) ) ) : array() ) );
	}
} );
