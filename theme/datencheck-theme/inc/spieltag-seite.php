<?php
/**
 * Eine Seite für jeden Spieltag der laufenden Saison: /spieltag/13/. Gespielte Spieltage zeigen Ergebnisse, Verläufe und die Tabelle danach,
 * kommende die Ansetzungen mit Sendern und Chancen. Der Spieltag, um den es gerade geht, steht immer auf /spieltag/, seine Nummer leitet dorthin.
 *
 * Die Adressen gelten jede Saison neu. Gerechnet wird mit dct_liga(), im Browser wird nichts gespeichert.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'spieltag' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^spieltag/(\d{1,2})/?$', 'index.php?pagename=spieltag&spieltag=$matches[1]', 'top' );
} );

/** Die Nummer aus der Adresse, 0 auf /spieltag/, null bei einem Spieltag, den es nicht gibt. */
function dct_spieltag_gewaehlt() {
	$wert = (string) get_query_var( 'spieltag' );
	if ( '' === $wert || ! is_page( 'spieltag' ) ) {
		return 0;
	}
	$l = ctype_digit( $wert ) && '0' !== $wert[0] ? dct_liga( true ) : null;
	return $l && isset( dct_spieltage( $l )[ (int) $wert ] ) ? (int) $wert : null;
}

/** Adresse eines Spieltags, für den laufenden die Hauptseite. */
function dct_spieltag_url( $nr ) {
	static $jetzt = null;
	$seite = dct_seite_url( 'spieltag' );
	$l     = $seite && null === $jetzt ? dct_liga( true ) : null;
	$jetzt = $jetzt ?? ( $l ? (int) ( dct_spieltag_jetzt( $l )['nr'] ?? 0 ) : 0 );
	if ( ! $seite || $nr === $jetzt ) {
		return $seite;
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'spieltag/' . $nr ) ) : add_query_arg( 'spieltag', $nr, $seite );
}

add_action( 'wp', function () {
	if ( is_page( 'spieltag' ) && null === dct_spieltag_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );
add_action( 'template_redirect', function () {
	$nr = is_page( 'spieltag' ) ? dct_spieltag_gewaehlt() : 0;
	if ( $nr && dct_spieltag_url( $nr ) === dct_seite_url( 'spieltag' ) ) {
		// Nur vorläufig: In ein paar Tagen hat der Spieltag seine eigene Seite.
		wp_safe_redirect( dct_seite_url( 'spieltag' ), 302 );
		exit;
	}
}, 15 );
add_filter( 'redirect_canonical', fn( $ziel ) => is_404() && get_query_var( 'spieltag' ) ? false : $ziel );

/**
 * Alles für die Seite eines Spieltags, gebaut wie dct_spieltag(). „alt“: gespielt, „kommt“: steht noch bevor, „offen“: noch ohne Anstoßzeiten.
 */
function dct_spieltag_nummer( $nr ) {
	$l = dct_liga( true );
	$t = dct_spieltage( $l )[ $nr ];
	$w = get_option( 'dct_spieltag_werte' );
	$w = is_array( $w ) && $w['jahr'] === $l['jahr'] ? $w['tage'][ $nr ] ?? array() : array();
	$d = array( 'nr' => $nr, 'von' => $t['von'], 'bis' => $t['bis'], 'laeuft' => false, 'wir' => null, 'platz' => null, 'prognose' => null, 'weiter' => null, 'offen' => in_array( $nr, $l['offen'] ?? array(), true ) );
	$d['spiele']     = array_map( fn( $paar ) => dct_spieltag_eintrag( $l, $t, $paar, array(), $w[ $paar ] ?? null ), array_keys( $t['spiele'] ) );
	$d['wir']        = array_values( array_filter( $d['spiele'], fn( $s ) => $s['wir'] ) )[0] ?? null;
	$d['angefangen'] = (bool) array_filter( $d['spiele'], fn( $s ) => $s['stand'] && ! $s['verlegt'] );
	$d['alt']        = $d['angefangen'];
	$d['kommt']      = ! $d['angefangen'];
	$d['fertig']     = $d['angefangen'] && ! array_filter( $d['spiele'], fn( $s ) => ! $s['fertig'] && ! $s['verlegt'] );
	$tabelle         = fn( $bis ) => dct_liga_tabelle( array( 'spiele' => array_filter( $l['spiele'], fn( $s ) => $s['zeit'] < $bis ) ) + $l );
	$danach          = $tabelle( $d['alt'] ? $t['bis'] + 1 : time() );
	$davor           = $tabelle( $t['von'] );
	$erster          = ! array_sum( array_column( $davor, 'spiele' ) );
	$plaetze         = array_flip( array_column( $davor, 'id' ) );
	$d['tabelle']    = array_sum( array_column( $danach, 'spiele' ) ) ? array_map( fn( $z, $i ) => $z + array( 'mehr' => $d['alt'] && ! $erster ? $plaetze[ $z['id'] ] - $i : 0 ), $danach, array_keys( $danach ) ) : array();
	foreach ( $d['tabelle'] as $i => $z ) {
		$d['platz'] = DCT_VEREIN === $z['id'] ? $z + array( 'platz' => $i + 1 ) : $d['platz'];
	}
	$v = dct_prognose()['verlauf'] ?? array();
	if ( $d['alt'] && isset( $v[ $nr ] ) ) {
		$d['prognose'] = array( 'ab' => $v[ $nr ][0], 'vorher' => $v[ $nr - 1 ][0] ?? null, 'fest' => array() );
	}
	return $d;
}

/* ---------- Texte ---------- */

/** „der HSV“, sonst nur der Name. */
function dct_verein_der( $name ) {
	return 'HSV' === $name ? 'der HSV' : $name;
}

/** „Gladbach verlor 1:2 auf Schalke und fiel von Platz 17 auf den letzten Platz.“ Leer, solange Gladbach nicht gespielt hat. */
function dct_spieltag_satz( $d ) {
	$w = $d['wir'];
	if ( ! $w || ! $w['fertig'] ) {
		return '';
	}
	list( $ich, $die ) = $w['daheim'] ? $w['stand'] : array_reverse( $w['stand'] );
	$satz  = 'Gladbach ' . array( 'verlor', 'spielte', 'gewann' )[ ( $ich <=> $die ) + 1 ] . " $ich:$die " . dct_gegen( array( 'heim' => $w['daheim'], 'gegner' => $w[ $w['daheim'] ? 'gast' : 'heim' ] ) );
	$platz = $d['platz'];
	if ( ! $platz || $w['verlegt'] || ! $d['fertig'] ) {
		return $satz . '.';
	}
	$n    = count( $d['tabelle'] );
	$wort = fn( $p ) => $p === $n ? 'den letzten Platz' : "Platz\u{a0}$p";
	if ( ! $platz['mehr'] ) {
		return $satz . ( 1 === $d['nr'] ? ' und stand danach auf ' : ' und blieb auf ' ) . ( $platz['platz'] === $n ? 'dem letzten Platz' : $wort( $platz['platz'] ) ) . '.';
	}
	return $satz . ( $platz['mehr'] > 0 ? ' und kletterte' : ' und fiel' ) . " von Platz\u{a0}" . ( $platz['platz'] + $platz['mehr'] ) . ' auf ' . $wort( $platz['platz'] ) . '.';
}

/** Was der Spieltag in der ganzen Liga brachte: gedrehte Spiele, späte Siege, hohe Siege. Höchstens zwei Sätze. */
function dct_spieltag_auffaellig( $d ) {
	$gedreht = array();
	$spaet   = array();
	$hoch    = array( 3, '' );
	$gleich  = 0;
	foreach ( $d['spiele'] as $s ) {
		if ( ! $s['fertig'] || ! $s['stand'] ) {
			continue;
		}
		list( $h, $g ) = $s['stand'];
		$gleich       += (int) ( $h === $g );
		if ( $h === $g ) {
			continue;
		}
		$sieger = dct_verein_der( $s[ $h > $g ? 'heim' : 'gast' ] );
		if ( abs( $h - $g ) > $hoch[0] ) {
			$hoch = array( abs( $h - $g ), 'Den höchsten Sieg schaffte ' . $sieger . ' mit ' . max( $h, $g ) . ':' . min( $h, $g ) . ' gegen ' . dct_gegner_den( $s[ $h > $g ? 'gast' : 'heim' ] ) . '.' );
		}
		$diff = 0;
		$tief = 0;
		$um   = 0;
		foreach ( $s['lauf'] ?? array() as $m ) {
			$alt   = $diff;
			$diff += ( $m <=> 0 ) * ( $h <=> $g );
			$tief  = min( $tief, $diff );
			$um    = 0 === $alt && 1 === $diff ? abs( $m ) : $um;
		}
		if ( $tief < 0 ) {
			$gedreht[] = $sieger;
		}
		if ( $um > 87 ) {
			$spaet[] = $sieger;
		}
	}
	$satz = array();
	if ( $gedreht ) {
		$satz[] = dct_aufzaehlung( $gedreht ) . ( 1 === count( $gedreht ) ? ' drehte' : ' drehten' ) . ' einen Rückstand.';
	}
	if ( $spaet ) {
		$satz[] = 'In den letzten Minuten ' . ( 1 === count( $spaet ) ? 'traf ' : 'trafen ' ) . dct_aufzaehlung( $spaet ) . ' zum Sieg.';
	}
	if ( $hoch[1] ) {
		$satz[] = $hoch[1];
	}
	if ( count( $satz ) < 2 && $gleich > 3 ) {
		$satz[] = ucfirst( dct_zahlwort( $gleich ) ) . ' Spiele endeten unentschieden.';
	}
	return ucfirst( implode( ' ', array_map( 'ucfirst', array_slice( $satz, 0, 2 ) ) ) );
}

/** Fielen an keinem vollständigen Spieltag der Saison mehr oder weniger Tore? Gilt erst ab dem sechsten. */
function dct_spieltag_rekord( $nr, $tore ) {
	$alle = array();
	foreach ( dct_spieltage( dct_liga( true ) ) as $t ) {
		$da = array_filter( $t['spiele'], fn( $s ) => isset( $s['tore'] ) );
		if ( count( $da ) === count( $t['spiele'] ) ) {
			$alle[ $t['nr'] ] = array_sum( array_map( fn( $s ) => count( $s['tore'] ), $da ) );
		}
	}
	unset( $alle[ $nr ] );
	if ( count( $alle ) < 5 || ( $tore <= max( $alle ) && $tore >= min( $alle ) ) ) {
		return '';
	}
	return 'So ' . ( $tore > max( $alle ) ? 'viele' : 'wenige' ) . ' Tore fielen in dieser Saison an keinem anderen Spieltag.';
}

/** Überschrift und Unterzeile über den Spielen. */
function dct_spieltag_worte( $d, $jetzt ) {
	$bilder = array_filter( $d['spiele'], fn( $s ) => ! $s['wir'] && $s['stand'] && null !== $s['lauf'] );
	$linie  = $bilder ? 'Über der Linie führt das Heimteam, darunter die Gäste.' : '';
	$zahlen = array_filter( $d['spiele'], fn( $s ) => ! $s['wir'] && $s['chancen'] ) ? 'Die Balken zeigen in Prozent, wie wahrscheinlich Heimsieg, Remis und Auswärtssieg sind.' : '';
	if ( $jetzt ) {
		return array( 'So steht es', $linie );
	}
	if ( ! $d['angefangen'] ) {
		return array( 'Alle Spiele', $zahlen );
	}
	$da   = array_filter( $d['spiele'], fn( $s ) => $s['fertig'] && $s['stand'] );
	$tore = array_sum( array_map( fn( $s ) => array_sum( $s['stand'] ), $da ) );
	if ( ! $d['fertig'] || ! $da ) {
		return array( 'Der Stand der Dinge', trim( "$linie $zahlen" ) );
	}
	return array( dct_menge( $tore, 'Tor', 'Tore' ) . ' in ' . dct_zahlwort( count( $da ) ) . ( 1 === count( $da ) ? ' Spiel' : ' Spielen' ), trim( dct_spieltag_rekord( $d['nr'], $tore ) . ' ' . dct_spieltag_auffaellig( $d ) . ' ' . $linie ) );
}

/** Vor einem Spiel: wo beide heute stehen. */
function dct_spieltag_lage( $d ) {
	$w = $d['wir'];
	$n = count( $d['tabelle'] );
	if ( ! $w || ! $d['platz'] ) {
		return '';
	}
	$wer   = $w[ $w['daheim'] ? 'gast' : 'heim' ];
	$platz = array_search( $wer, array_column( $d['tabelle'], 'name' ), true );
	return false === $platz ? '' : '<p>' . esc_html( 'Heute ist Gladbach ' . dct_platz_wort( $d['platz']['platz'], $n ) . ' und ' . dct_verein_der( $wer ) . ' ' . dct_platz_wort( $platz + 1, $n ) . '. Die Chancen ändern sich nach jedem Spieltag.' ) . '</p>';
}

/** Der Satz unter der Überschrift. */
function dct_spieltag_vorspann( $d ) {
	if ( $d['alt'] ) {
		return dct_spieltag_satz( $d );
	}
	if ( $d['offen'] ) {
		return 'Geplant ist der Spieltag um den ' . wp_date( 'j. F', $d['von'] ) . '. Die genauen Anstoßzeiten legt die DFL noch fest.';
	}
	$w = $d['wir'];
	if ( ! $w ) {
		return '';
	}
	$sender = dct_fernsehen_gruppe( $w['zeit'], $d['spiele'] );
	return 'Gladbach spielt am ' . wp_date( 'l, j. F, \u\m G:i', $w['zeit'] ) . "\u{a0}Uhr " . dct_gegen( array( 'heim' => $w['daheim'], 'gegner' => $w[ $w['daheim'] ? 'gast' : 'heim' ] ) ) . ( $sender ? ', live bei ' . strtok( $sender, ',' ) : '' ) . '.';
}

/** Die Beschreibung für Suchmaschinen. Ohne feste Termine nennt sie wenigstens Gladbachs Gegner. */
function dct_spieltag_beschreibung( $d ) {
	$w     = $d['wir'];
	$gegen = $d['offen'] && $w ? 'Gladbach spielt ' . dct_gegen( array( 'heim' => $w['daheim'], 'gegner' => $w[ $w['daheim'] ? 'gast' : 'heim' ] ) ) . '. ' : '';
	return $d['nr'] . '. Spieltag: ' . $gegen . dct_spieltag_vorspann( $d ) . ( $d['alt'] ? ' Dazu alle Ergebnisse, Tore und Verläufe.' : ( $d['offen'] ? '' : ' Dazu alle Spiele mit Sendern und Chancen.' ) );
}

/* ---------- Blättern ---------- */

/** Vom Spielzettel zum ganzen Spieltag, nur in der laufenden Liga. */
function dct_spieltag_weg( $z ) {
	$nr  = $z['pokal'] || dct_zettel_alt( $z ) ? 0 : (int) ( $z['nummer'] ?? 0 );
	$url = $nr && dct_liga( true ) ? dct_spieltag_url( $nr ) : '';
	return $url ? '<p><a class="pfeil" href="' . esc_url( $url ) . '">Der ganze ' . $nr . '. Spieltag</a></p>' : '';
}

function dct_spieltag_blaettern( $nr, $unten = false ) {
	$l    = dct_liga( true );
	$da   = $l ? dct_spieltage( $l ) : array();
	$link = fn( $d ) => isset( $da[ $nr + $d ] ) ? dct_blatt_link( $d, dct_spieltag_url( $nr + $d ), ( $nr + $d ) . '. Spieltag' ) : dct_blatt_link( $d );
	return '<nav class="blaettern" aria-label="' . ( $unten ? 'Spieltage, unten' : 'Spieltage' ) . '">' . $link( -1 ) . '<a href="#spieltage">Alle<span class="screen-reader-text"> Spieltage</span></a>' . $link( 1 ) . '</nav>';
}

/** Alle Spieltage zum Anklicken, gefärbt nach Gladbachs Ergebnis. */
function dct_spieltag_alle( $nr ) {
	$l    = dct_liga( true );
	$html = '';
	$tage = $l ? dct_spieltage( $l ) : array();
	ksort( $tage );
	foreach ( $tage as $t ) {
		$wir   = array_values( array_filter( $t['spiele'], fn( $s ) => DCT_VEREIN === $s['heim'] || DCT_VEREIN === $s['gast'] ) )[0] ?? null;
		$art   = '';
		$wort  = $wir ? ( DCT_VEREIN === $wir['heim'] ? 'gegen ' . dct_gegner_den( $l['vereine'][ $wir['gast'] ] ?? '' ) : dct_gegen( array( 'heim' => false, 'gegner' => $l['vereine'][ $wir['heim'] ] ?? '' ) ) ) : '';
		if ( $wir && isset( $wir['tore'] ) ) {
			list( $h, $g ) = dct_liga_stand( $wir, DCT_ABPFIFF );
			$lage          = ( $h <=> $g ) * ( DCT_VEREIN === $wir['heim'] ? 1 : -1 );
			$art           = array( 'n', 'u', 's' )[ $lage + 1 ];
			$wort         .= ', ' . array( 'verloren', 'unentschieden', 'gewonnen' )[ $lage + 1 ];
		}
		$html .= '<li' . ( $art ? ' class="ist-' . $art . '"' : '' ) . '><a href="' . esc_url( dct_spieltag_url( $t['nr'] ) ) . '"' . ( $nr === $t['nr'] ? ' aria-current="page"' : '' ) . ( $wort ? ' title="' . esc_attr( 'Gladbach ' . $wort ) . '"' : '' ) . '>' . $t['nr'] . '<span class="screen-reader-text">. Spieltag' . esc_html( $wort ? ', Gladbach ' . $wort : '' ) . '</span></a></li>';
	}
	return $html ? '<nav class="spieltage" id="spieltage" aria-labelledby="s-tage"><h2 class="ueberschrift" id="s-tage">Alle Spieltage</h2><p class="klein">Grün hat Gladbach gewonnen, grau unentschieden gespielt, schwarz verloren.</p><ol>' . $html . '</ol></nav>' : '';
}

/* ---------- Titel, Beschreibung und Adresse für Suchmaschinen und geteilte Links ---------- */

/** Der Spieltag der aufgerufenen Seite, null auf /spieltag/ und überall sonst. */
function dct_spieltag_kopf() {
	static $aus = array();
	$nr = did_action( 'wp' ) && is_page( 'spieltag' ) && ! is_404() ? dct_spieltag_gewaehlt() : 0;
	return $nr ? $aus[ $nr ] ??= dct_spieltag_nummer( $nr ) : null;
}
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$d = $post && 'spieltag' === $post->post_name ? dct_spieltag_kopf() : null;
	return $d ? $d['nr'] . '. Spieltag ' . ( 'bl2' === ( dct_saison()['liga'] ?? '' ) ? '2. ' : '' ) . 'Bundesliga ' . dct_zeit_name( dct_liga( true )['jahr'] ) . ( $d['alt'] ? ': Ergebnisse und Tabelle' : ( $d['offen'] ? ': alle Spiele und Chancen' : ': Termine, Sender, Chancen' ) ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$d = 'spieltag' === $post->post_name ? dct_spieltag_kopf() : null;
	return $d ? dct_spieltag_url( $d['nr'] ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$d     = dct_spieltag_kopf();
	$offen = false;
	if ( ! $d ) {
		return $wert;
	}
	$text = dct_spieltag_beschreibung( $d );
	return $einzeln ? $text : array( $text );
}, 10, 4 );
add_action( 'init', function () {
	if ( ! class_exists( 'WP_Sitemaps_Provider' ) ) {
		return;
	}
	require_once __DIR__ . '/klasse-sitemap.php';
	// Spieltage ohne feste Termine stehen noch nicht drin, der laufende steht als Seite schon in der Liste.
	wp_register_sitemap_provider( 'spieltage', new DCT_Sitemap( 'spieltage', function () {
		$haupt = dct_seite_url( 'spieltag' );
		$l     = $haupt ? dct_liga( true ) : null;
		$tage  = $l ? array_diff( array_keys( dct_spieltage( $l ) ), $l['offen'] ?? array() ) : array();
		sort( $tage );
		return array_diff( array_map( 'dct_spieltag_url', $tage ), array( $haupt ) );
	} ) );
} );

/** Das Bild zum Teilen: Gladbachs Spiel auf der Tafel, darunter der Satz des Spieltags. */
function dct_tb_spieltag_nummer( $nr ) {
	$l = dct_liga( true );
	$d = $l && isset( dct_spieltage( $l )[ (int) $nr ] ) ? dct_spieltag_nummer( (int) $nr ) : null;
	$w = $d ? $d['wir'] : null;
	if ( ! $w ) {
		return null;
	}
	$worte = dct_spieltag_worte( $d, false );
	return array(
		'titel'  => $d['fertig'] ? $worte[0] : $d['nr'] . '. Spieltag',
		'rubrik' => $d['alt'] ? $d['nr'] . '. Spieltag ' . dct_zeit_name( $l['jahr'] ) : ( $d['offen'] ? 'Um den ' . wp_date( 'j. F', $d['von'] ) : wp_date( 'l, j. F, G:i', $w['zeit'] ) . "\u{a0}Uhr" ),
		'jahr'   => '',
		'fuss'   => $d['alt'] ? dct_spieltag_satz( $d ) : 'Alle Spiele, alle Chancen und die Tabelle',
		'rechts' => fn( $bild ) => dct_tb_tafel( $bild, array( $w['heim'], $w['gast'] ), $w['stand'], $w['daheim'] ),
		'spur'   => array( $w['heim'], $w['gast'], $w['stand'] ),
		'name'   => 'spieltag-' . $d['nr'],
	);
}
