<?php
/**
 * Eine Seite für jeden mit zehn und mehr Bundesligatoren: jedes Tor als Punkt, von links nach rechts die Spielzeiten, von oben nach unten die Minuten.
 *
 * Adressen: /torjaeger/ und /torjaeger/jupp-heynckes/. Gerechnet wird mit dct_tor_liste(), im Browser wird nichts gespeichert.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'torjaeger' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^torjaeger/([a-z0-9-]+)/?$', 'index.php?pagename=torjaeger&torjaeger=$matches[1]', 'top' );
} );

/** Alle mit eigener Seite, die meisten Tore zuerst: „jupp-heynckes“ => Schütze aus dct_torjaeger(). */
function dct_torseiten() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_torjaeger() as $s ) {
			if ( $s['liga'] > 9 ) {
				$aus[ dct_duell_kurz( $s['name'] ) ] = $s;
			}
		}
	}
	return $aus;
}

/** Wer gerade aufgerufen ist, leer auf der Übersicht, null bei einer Adresse, die es nicht gibt. */
function dct_torseite_gewaehlt() {
	$wert = (string) get_query_var( 'torjaeger' );
	return '' === $wert ? array() : ( dct_torseiten()[ $wert ] ?? null );
}

/**
 * Wer eine eigene Seite hat: Schlüssel => Adresse. Einen Tag lang gemerkt, sonst läse jeder Spielzettel für seine Links alle Spielzeiten durch.
 */
function dct_torseiten_karte() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$da = get_transient( 'dct_torseiten' );
	if ( ! is_array( $da ) || DCT_VERSION !== ( $da['v'] ?? '' ) ) {
		$da = array( 'v' => DCT_VERSION, 'karte' => array_flip( array_map( fn( $s ) => $s['wer'], dct_torseiten() ) ) );
		set_transient( 'dct_torseiten', $da, DAY_IN_SECONDS );
	}
	$aus = $da['karte'];
	return $aus;
}

/** Adresse eines Schützen (Schlüssel aus dct_torjaeger()), leer ohne eigene Seite. */
function dct_torseite_url( $wer ) {
	$seite = dct_seite_url( 'torjaeger' );
	$kurz  = $seite ? dct_torseiten_karte()[ $wer ] ?? '' : '';
	if ( '' === $kurz ) {
		return '';
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'torjaeger/' . $kurz ) ) : add_query_arg( 'torjaeger', $kurz, $seite );
}

/** Der Name mit Link auf die eigene Seite, wo es eine gibt. */
function dct_torseite_link( $s ) {
	$url = dct_torseite_url( $s['wer'] );
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $s['name'] ) . '</a>' : esc_html( $s['name'] );
}

/** Ein Nachname vom Spielzettel, mit Link auf die eigene Seite, wo es eine gibt. */
function dct_torseite_name( $nach, $jahr ) {
	$url = dct_torseite_url( dct_torjaeger_wer( $nach, $jahr ) );
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $nach ) . '</a>' : esc_html( $nach );
}

add_action( 'wp', function () {
	if ( is_page( 'torjaeger' ) && null === dct_torseite_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );
add_filter( 'redirect_canonical', fn( $ziel ) => is_404() && get_query_var( 'torjaeger' ) ? false : $ziel );

/** Der Nachname, bei „Raffael“ der ganze Name. */
function dct_torseite_nach( $s ) {
	return explode( ',', $s['wer'] )[0];
}

/**
 * Alles für die Seite: tore, spiele (je Spiel: tor, anzahl, tore), saisons (Jahr => Tore, auch die Jahre ohne), laenge (90 oder 120), viertel,
 * bilanz (Siege, Remis, Niederlagen in Spielen mit Tor), wo (zu Hause, auswärts, neutraler Platz), fuehrung, elfer, serie (Zahl, erster und letzter Tag), gegner, gross.
 */
function dct_torseite( $s ) {
	$tore   = array_values( array_filter( dct_tor_liste(), fn( $t ) => $t['wer'] === $s['wer'] ) );
	$spiele = array();
	$laenge = 90;
	$viertel = array_fill( 0, 8, 0 );
	foreach ( $tore as $i => $t ) {
		$spiele[ $t['zeit'] ]['tor'] ??= $t;
		$spiele[ $t['zeit'] ]['tore'][ $i ] = $t;
		$laenge = $t['bei'] > 90 ? 120 : $laenge;
		++$viertel[ intdiv( max( 1, $t['bei'] ) - 1, 15 ) ];
	}
	$spiele  = array_values( $spiele );
	$jahre   = array_column( dct_profil_zeiten(), 'jahr' );
	$saisons = array_fill_keys( array_filter( $jahre, fn( $j ) => $j >= $tore[0]['saison'] && $j <= end( $tore )['saison'] ), 0 );
	foreach ( $tore as $t ) {
		++$saisons[ $t['saison'] ];
	}
	$art    = array_count_values( array_map( fn( $x ) => dct_duell_art( $x['tor'] ), $spiele ) );
	$gegner = array();
	foreach ( $tore as $t ) {
		$g            = dct_gegner_heute( dct_archiv_verein( $t['gegner'] ) ? dct_archiv_verein( $t['gegner'] ) : $t['gegner'] );
		$gegner[ $g ] = ( $gegner[ $g ] ?? 0 ) + 1;
	}
	arsort( $gegner );
	// Das größte Spiel: die meisten Tore, bei Gleichstand der höchste Sieg, dann das frühere.
	$gross = array_filter( $spiele, fn( $x ) => count( $x['tore'] ) > 2 );
	usort( $gross, fn( $a, $b ) => array( count( $b['tore'] ), $b['tor']['tore'] - $b['tor']['gegen'], $a['tor']['zeit'] ) <=> array( count( $a['tore'] ), $a['tor']['tore'] - $a['tor']['gegen'], $b['tor']['zeit'] ) );
	return array(
		'tore'     => $tore,
		'spiele'   => $spiele,
		'saisons'  => $saisons,
		'laenge'   => $laenge,
		'viertel'  => array_slice( $viertel, 0, 90 === $laenge ? 6 : 8 ),
		'bilanz'   => array( $art['s'] ?? 0, $art['u'] ?? 0, $art['n'] ?? 0 ),
		'wo'       => array( count( array_filter( $tore, fn( $t ) => $t['heim'] && ! $t['neutral'] ) ), count( array_filter( $tore, fn( $t ) => ! $t['heim'] && ! $t['neutral'] ) ), count( array_filter( $tore, fn( $t ) => $t['neutral'] ) ) ),
		'fuehrung' => count( array_filter( $tore, fn( $t ) => 1 === (int) $t['zum'] - (int) substr( (string) strstr( $t['zum'], ':' ), 1 ) ) ),
		'elfer'    => count( array_filter( $tore, fn( $t ) => $t['elfer'] ) ),
		'serie'    => dct_torseite_serie( $s['wer'], array_keys( $saisons ) ),
		'gegner'   => $gegner,
		'gross'    => $gross,
	);
}

/** Die längste Reihe von Gladbacher Ligaspielen, in denen der Schütze traf: array( Zahl, erster Tag, letzter Tag ). Bei Gleichstand die frühere. */
function dct_torseite_serie( $wer, $jahre ) {
	$da = array();
	foreach ( dct_tor_liste() as $t ) {
		$da[ $t['zeit'] ] = ( $da[ $t['zeit'] ] ?? false ) || $t['wer'] === $wer;
	}
	$beste = array( 0, 0, 0 );
	$lauf  = $beste;
	foreach ( $jahre as $jahr ) {
		$liga = array_filter( dct_zettel( $jahr ), fn( $z ) => ! $z['pokal'] && $z['tore'] && 'nicht gewertet' !== ( $z['hinweis'] ?? '' ) );
		usort( $liga, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
		foreach ( $liga as $z ) {
			$lauf  = empty( $da[ $z['zeit'] ] ) ? array( 0, 0, 0 ) : array( $lauf[0] + 1, $lauf[1] ? $lauf[1] : $z['zeit'], $z['zeit'] );
			$beste = $lauf[0] > $beste[0] ? $lauf : $beste;
		}
	}
	return $beste;
}

/** Wo ein Tor im Bild sitzt: Spielzeit und Tag von links nach rechts, die Minute von oben nach unten. Beides zwischen 0 und 1. */
function dct_torseite_ort( $t, $jahre, $laenge ) {
	$tag = ( $t['zeit'] - gmmktime( 0, 0, 0, 8, 1, $t['saison'] ) ) / DAY_IN_SECONDS / 305;
	return array( ( (int) array_search( $t['saison'], $jahre, true ) + .1 + .8 * max( 0, min( 1, $tag ) ) ) / count( $jahre ), ( $t['bei'] + 1 ) / ( $laenge + 3 ) );
}

/** Die Punkte als Bild: gefüllt die Liga, als Ring Pokal und Europapokal. */
function dct_torseite_bild( $d ) {
	$jahre = array_keys( $d['saisons'] );
	$pfad  = array( '', '' );
	$n     = count( $jahre );
	$fern  = '';
	$linie = '';
	foreach ( $d['tore'] as $t ) {
		list( $x, $y ) = dct_torseite_ort( $t, $jahre, $d['laenge'] );
		$pfad[ in_array( $t['wo'], array( 'liga', 'zweite' ), true ) ? 0 : 1 ] .= 'M' . round( $x * 1000, 1 ) . ' ' . round( $y * 1000, 1 ) . 'h.01';
	}
	for ( $i = 1; $i < $n; $i++ ) {
		$linie .= 'M' . round( $i / $n * 1000, 1 ) . ' 0v1000';
	}
	foreach ( 90 === $d['laenge'] ? array( 45 ) : array( 45, 90 ) as $m ) {
		$fern .= 'M0 ' . round( ( $m + 1.5 ) / ( $d['laenge'] + 3 ) * 1000, 1 ) . 'h1000';
	}
	return '<svg viewBox="0 0 1000 1000" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="torseite__linie" d="' . $linie . '"/><path class="torseite__pause" d="' . $fern . '"/>'
		. ( $pfad[1] ? '<path class="torseite__ringe" d="' . $pfad[1] . '"/><path class="torseite__kern" d="' . $pfad[1] . '"/>' : '' ) . '<path class="torseite__punkte" d="' . $pfad[0] . '"/></svg>';
}

/** „63. Minute zum 2:1“ */
function dct_torseite_minute( $t ) {
	return $t['min'] . ' Minute' . ( $t['elfer'] ? ' per Elfmeter' : '' ) . ' zum ' . $t['zum'];
}

/** „Endstand 12:0 gegen Dortmund, 29. April 1978“ */
function dct_torseite_spiel( $t, $jahr = true ) {
	return 'Endstand ' . $t['tore'] . ':' . $t['gegen'] . ' ' . dct_gegen( $t ) . ', ' . wp_date( $jahr ? 'j. F Y' : 'j. F', $t['zeit'] );
}

/** Was in der Liste der Fakten steht: array( Überschrift, Text ). */
function dct_torseite_fakten( $s, $d ) {
	$n     = count( $d['tore'] );
	$erst  = $d['tore'][0];
	$letzt = end( $d['tore'] );
	$oft   = array_count_values( array_map( fn( $x ) => count( $x['tore'] ), $d['spiele'] ) );
	krsort( $oft );
	unset( $oft[1] );
	$mehr = array_map( fn( $wie, $mal ) => dct_mal( $mal ) . ' ' . dct_zahlwort( $wie ), array_keys( $oft ), $oft );
	return array_values( array_filter( array(
		array( 'Das erste Tor', dct_torseite_minute( $erst ) . ', ' . dct_torseite_spiel( $erst ) ),
		array( 'Das letzte Tor', dct_torseite_minute( $letzt ) . ', ' . dct_torseite_spiel( $letzt ) ),
		array( 'Daheim und auswärts', $d['wo'][0] . ' zu Hause, ' . $d['wo'][1] . ' auswärts' . ( $d['wo'][2] ? ', ' . dct_zahlwort( $d['wo'][2] ) . ' auf neutralem Platz' : '' ) ),
		$d['fuehrung'] ? array( 'Zur Führung', 1 === $d['fuehrung'] ? 'Ein Tor brachte Gladbach in Führung' : dct_zahlwort( $d['fuehrung'], true ) . ' Tore brachten Gladbach in Führung' ) : null,
		$d['elfer'] ? array( 'Vom Punkt', $d['elfer'] . ' von ' . $n . ' Toren' ) : null,
		$mehr ? array( 'Mehr als eins im Spiel', ucfirst( dct_aufzaehlung( $mehr ) ) . ' Tore' ) : null,
		$d['serie'][0] > 2 ? array( 'Die längste Serie', 'In ' . dct_zahlwort( $d['serie'][0] ) . ' Ligaspielen nacheinander, ' . dct_zeitspanne( $d['serie'][1], $d['serie'][2] ) ) : null,
	) ) );
}

/** Ein Foto, auf dem der Schütze zu sehen ist: Sein Name steht in der Bildbeschreibung und im Titel. Am liebsten aus seiner Zeit als Torschütze. */
function dct_torseite_foto( $s ) {
	$beste = array( 0, PHP_INT_MAX );
	list( $von, $bis ) = array( (int) wp_date( 'Y', $s['erst']['zeit'] ), (int) wp_date( 'Y', $s['letzt']['zeit'] ) );
	foreach ( array_keys( dct_fotos_alle() ) as $id ) {
		$alt   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$titel = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		if ( ! str_contains( $alt, $s['name'] ) || ! str_contains( $titel, $s['name'] ) ) {
			continue;
		}
		$jahr = intdiv( dct_album_tag( $titel ), 10000 );
		$fern = $jahr ? max( 0, $von - $jahr, $jahr - $bis ) : 99;
		if ( $fern < $beste[1] ) {
			$beste = array( $id, $fern );
		}
	}
	return $beste[0];
}

/** Wohin es weitergeht: der Kader, die Bank, die Rangliste. */
function dct_torseite_wege( $s ) {
	$kader = dct_torjaeger_kader()[ $s['wer'] ] ?? '';
	$wege  = $kader ? array( array( $kader, dct_torseite_nach( $s ) . ' in dieser Saison' ) ) : array();
	$bank  = dct_seite_url( 'trainer' );
	foreach ( $bank ? dct_trainer_amtszeiten() : array() as $a ) {
		if ( $a['name'] === $s['name'] && count( $a['spiele'] ) > 1 ) {
			$wege[ $a['name'] ] = array( dct_bank_url( $a['name'] ), 'Als Trainer in Gladbach, ' . ( isset( $wege[ $a['name'] ] ) ? substr( strstr( $wege[ $a['name'] ][1], ', ' ), 2 ) . ' und ' : '' ) . $a['zeit'] );
		}
	}
	return array_values( $wege );
}

/** Was js/torseite.js braucht: tore (x, y, Spiel, Zwischenstand, Zeit), spiele (Text, Adresse). */
function dct_torseite_daten( $d ) {
	$jahre  = array_keys( $d['saisons'] );
	$spiele = array_map( fn( $x ) => array( dct_fest( dct_torseite_spiel( $x['tor'] ) . ( $x['tor']['wett'] ? ', ' . $x['tor']['wett'] : '' ) ), dct_tor_url( $x['tor'] ) ), $d['spiele'] );
	$tore   = array();
	foreach ( $d['spiele'] as $nr => $x ) {
		foreach ( $x['tore'] as $t ) {
			list( $links, $oben ) = dct_torseite_ort( $t, $jahre, $d['laenge'] );
			$tore[]               = array( round( $links * 100, 2 ), round( $oben * 100, 2 ), $nr, $t['zum'], dct_fest( $t['min'] . ' Minute' ) . ( $t['elfer'] ? ' per Elfmeter' : '' ) );
		}
	}
	return array( 'tore' => $tore, 'spiele' => $spiele );
}

/* ---------- Titel, Beschreibung und Adresse für Suchmaschinen und geteilte Links ---------- */

function dct_torseite_kopf() {
	return is_page( 'torjaeger' ) && ! is_404() ? dct_torseite_gewaehlt() : array();
}
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$s = $post && 'torjaeger' === $post->post_name ? dct_torseite_kopf() : array();
	return $s ? $s['name'] . ': alle ' . $s['liga'] . ' Bundesligatore für Gladbach' : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$s = 'torjaeger' === $post->post_name ? dct_torseite_kopf() : array();
	return $s ? dct_torseite_url( $s['wer'] ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$s     = dct_torseite_kopf();
	$offen = false;
	if ( ! $s ) {
		return $wert;
	}
	$n    = $s['liga'] + $s['zweite'] + $s['pokal'] + $s['europa'] + $s['relegation'];
	$text = 'Jedes Tor von ' . $s['name'] . ' für Borussia Mönchengladbach mit Gegner, Datum und Minute: ' . ( $n > $s['liga'] ? $s['liga'] . ' in der Bundesliga, ' . $n . ' in allen Pflichtspielen.' : $s['liga'] . ' in der Bundesliga. Mit Zwischenstand und Endstand.' );
	return $einzeln ? $text : array( $text );
}, 10, 4 );

// Strukturierte Daten: Um wen geht es? Der Verein bleibt als zweites Thema stehen.
add_filter( 'dcw_seo_graph', function ( $graph ) {
	$s = dct_torseite_kopf();
	foreach ( $s ? $graph : array() as $i => $teil ) {
		if ( 'WebPage' === ( $teil['@type'] ?? '' ) ) {
			$graph[ $i ]['about'] = array_values( array_filter( array( array( '@type' => 'Person', '@id' => dct_torseite_url( $s['wer'] ) . '#person', 'name' => $s['name'], 'jobTitle' => 'Fußballspieler' ), $teil['about'] ?? array() ) ) );
		}
	}
	return $graph;
} );
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'torjaeger', new DCT_Sitemap( 'torjaeger', fn() => dct_seite_url( 'torjaeger' ) ? array_map( fn( $s ) => dct_torseite_url( $s['wer'] ), array_values( dct_torseiten() ) ) : array() ) );
	}
} );

/* ---------- Auf der Seite einer Spielzeit ---------- */

/** „Heynckes schoss 30 der 93 Tore“ */
function dct_saisontore_titel( $leute, $tore ) {
	$hoch = max( array_column( $leute, 'l' ) );
	$vorn = array_values( array_filter( $leute, fn( $s ) => $s['l'] === $hoch ) );
	$nach = array_map( 'dct_torseite_nach', $vorn );
	if ( $hoch < 2 || count( $vorn ) > 3 ) {
		return 'Wer die Tore schoss';
	}
	return ucfirst( dct_aufzaehlung( $nach ) ) . ( 1 === count( $vorn ) ? " schoss $hoch der $tore Tore" : ' schossen je ' . dct_zahlwort( $hoch ) . " der $tore Tore" );
}

/**
 * „Je ein Ligator schossen Bobadilla, Jantschke und Nordtveit. Stranzl und Wendt trafen je einmal im DFB-Pokal.“
 * Bei zwei Toren steht hinter dem Namen, was nicht in der Liga fiel. $pokal: Gab es in dieser Saison überhaupt Tore außerhalb der Liga?
 */
function dct_saisontore_satz( $leute, $zahl, $pokal ) {
	$orte  = array( 'pokal' => 'im DFB-Pokal', 'europa' => 'im Europapokal', 'relegation' => 'in der Relegation' );
	$liga  = array();
	$sonst = array();
	foreach ( $leute as $s ) {
		$name   = dct_torseite_nach( $s );
		$wo     = array_count_values( $s['wo'] );
		$fremd  = array_intersect_key( $orte, $wo );
		$zusatz = $fremd && 'Zwei' === $zahl ? ' (' . ( 1 === count( $wo ) ? 'beide ' . reset( $fremd ) : implode( ', ', array_map( fn( $ort ) => 'eins ' . $ort, $fremd ) ) ) . ')' : '';
		if ( $fremd && 'Ein' === $zahl ) {
			$sonst[ reset( $fremd ) ][] = $name;
		} else {
			$liga[] = $name . $zusatz;
		}
	}
	$reihe = function ( $namen ) {
		sort( $namen, SORT_STRING | SORT_FLAG_CASE );
		return dct_aufzaehlung( $namen );
	};
	$tor   = $pokal && 'Ein' === $zahl ? 'Ligator' : 'Tor';
	$satz  = $liga ? array( 1 === count( $liga ) ? $zahl . ' ' . $tor . ( 'Zwei' === $zahl ? 'e' : '' ) . ' schoss ' . $reihe( $liga ) . '.' : 'Je ' . lcfirst( $zahl ) . ' ' . $tor . ( 'Zwei' === $zahl ? 'e' : '' ) . ' schossen ' . $reihe( $liga ) . '.' ) : array();
	foreach ( $orte as $ort ) {
		if ( ! empty( $sonst[ $ort ] ) ) {
			$satz[] = ucfirst( $reihe( $sonst[ $ort ] ) ) . ( 1 === count( $sonst[ $ort ] ) ? ' traf einmal ' : ' trafen je einmal ' ) . $ort . '.';
		}
	}
	return implode( ' ', $satz );
}

/**
 * Wer die Tore einer Spielzeit schoss: je Spieler eine Reihe Kästchen, voll für die Liga, leer für Pokal und Europapokal. $z aus dct_spielzeit(),
 * auf der Saisonseite aus dct_profil_zeiten(). Fehlt in der laufenden Saison ein Schütze, weil ihn noch niemand eingetragen hat, steht das im Satz.
 */
function dct_saisontore_html( $z ) {
	$leute = array();
	$eigen = 0;
	$wo    = array();
	foreach ( dct_tore_saison( $z ) as $t ) {
		$liga = in_array( $t['wo'], array( 'liga', 'zweite' ), true );
		if ( '' === $t['wer'] ) {
			if ( empty( $z['neu'] ) ) {
				return '';
			}
			continue;
		}
		if ( 'Eigentor' === $t['wer'] ) {
			$eigen += (int) $liga;
			continue;
		}
		$leute[ $t['wer'] ] ??= array( 'wer' => $t['wer'], 'name' => dct_torjaeger_name( $t['wer'] ), 'l' => 0, 'p' => 0, 'wo' => array() );
		$leute[ $t['wer'] ]['wo'][] = $liga ? 'liga' : $t['wo'];
		++$leute[ $t['wer'] ][ $liga ? 'l' : 'p' ];
		$wo += $liga ? array() : array( $t['wo'] => array( 'pokal' => 'im DFB-Pokal', 'europa' => 'im Europapokal', 'relegation' => 'in der Relegation' )[ $t['wo'] ] );
	}
	if ( ! $leute ) {
		return '';
	}
	$offen = empty( $z['neu'] ) ? 0 : max( 0, $z['tore'] - $eigen - array_sum( array_column( $leute, 'l' ) ) );
	usort( $leute, fn( $a, $b ) => array( $b['l'], $b['p'], $a['wer'] ) <=> array( $a['l'], $a['p'], $b['wer'] ) );
	$mehr   = array_filter( $leute, fn( $s ) => $s['l'] + $s['p'] > 1 );
	// Bei vielen Schützen steht auch, wer zweimal traf, nur im Satz darunter.
	$zwei = count( $mehr ) > 10 ? array_filter( $leute, fn( $s ) => 2 === count( $s['wo'] ) ) : array();
	$mehr = $zwei ? array_filter( $mehr, fn( $s ) => $s['l'] + $s['p'] > 2 ) : $mehr;
	$eins = array_filter( $leute, fn( $s ) => 1 === count( $s['wo'] ) );
	// Am Anfang einer Saison traf noch niemand zweimal.
	$eins = $mehr ? $eins : array();
	$mehr = $mehr ? $mehr : $leute;
	$orte   = dct_aufzaehlung( array_values( array_intersect_key( array( 'pokal' => 'im DFB-Pokal', 'europa' => 'im Europapokal', 'relegation' => 'in der Relegation' ), $wo ) ) );
	$html   = '';
	$kader  = empty( $z['neu'] ) ? array() : dct_torjaeger_kader(); // In der laufenden Saison geht es zum Profil.
	foreach ( $mehr as $s ) {
		$html .= '<li style="--l:' . $s['l'] . ';--p:' . $s['p'] . '"><b>' . $s['l'] . '</b> <span>' . ( isset( $kader[ $s['wer'] ] ) ? '<a href="' . esc_url( $kader[ $s['wer'] ] ) . '">' . esc_html( $s['name'] ) . '</a>' : dct_torseite_link( $s ) ) . ( $s['p'] ? ' <small><span aria-hidden="true">+' . $s['p'] . '</span><span class="screen-reader-text">, dazu ' . $s['p'] . ' ' . esc_html( $orte ) . '</span></small>' : '' ) . '</span><i aria-hidden="true"></i></li>';
	}
	$koenig = DCT_TORKOENIGE[ $z['jahr'] ] ?? null;
	$satz   = array_filter( array(
		$koenig ? $koenig[0] . ' wurde ' . ( $koenig[1] ? 'mit ' . $koenig[1] . ' ' : '' ) . 'Torschützenkönig der Bundesliga.' : '',
		dct_saisontore_satz( $zwei, 'Zwei', (bool) $wo ),
		dct_saisontore_satz( $eins, 'Ein', (bool) $wo ),
		$eigen ? ( 1 === $eigen ? 'Ein Ligator war ein Eigentor' : ucfirst( dct_zahlwort( $eigen ) ) . ' Ligatore waren Eigentore' ) . ' der Gegner.' : '',
		$offen ? 'Bei ' . ( 1 === $offen ? 'einem Ligator' : dct_zahlwort( $offen ) . ' Ligatoren' ) . ' ist der Schütze noch nicht eingetragen.' : '',
		1970 === $z['jahr'] ? 'Köppels Tor im Spiel mit dem Pfostenbruch zählt beim DFB, in der Tabelle nicht.' : '',
	) );
	return '<section class="saisontore" aria-labelledby="z-tore"><h2 class="ueberschrift" id="z-tore">' . esc_html( dct_saisontore_titel( $leute, $z['tore'] ) ) . '</h2>'
		. '<p class="unterzeile">' . esc_html( 'Jedes Kästchen ist ein Tor' . ( $orte ? ', voll in der Liga, leer ' . $orte : '' ) ) . '</p>'
		. '<ol style="--max:' . max( 16, ...array_map( fn( $s ) => $s['l'] + $s['p'], $leute ) ) . ';--reihen:' . (int) ceil( count( $mehr ) / 2 ) . '">' . $html . '</ol>'
		. ( $satz ? '<p class="saisontore__rest">' . esc_html( implode( ' ', $satz ) ) . '</p>' : '' )
		. ( dct_seite_url( 'torjaeger' ) ? '<p><a class="pfeil" href="' . esc_url( dct_seite_url( 'torjaeger' ) ) . '">Alle Torjäger seit 1965</a></p>' : '' ) . '</section>';
}
