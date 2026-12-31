<?php
/**
 * „Der Saisonschal“: jede Saison seit 1965 als gestrickter Schal, ein Streifen je Ligaspiel. Grün ist ein Sieg, Grau ein Remis, Schwarz eine Niederlage.
 *
 * Adressen: /saisonschal/ zeigt die laufende Saison, /saisonschal/1970-71/ eine andere. Die Spiele kommen aus inc/trainer.php, gespeichert wird nichts.
 */
defined( 'ABSPATH' ) || exit;

/** Zwölf Reihen je Spiel. Ein Knäuel reichte in der Anleitung, auf die wir uns stützen, für 88 Reihen mit 60 Maschen. Gerechnet wird mit 80, damit etwas übrig bleibt. */
const DCT_SCHAL_REIHEN  = 12;
const DCT_SCHAL_KNAEUEL = 80;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'schal' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^saisonschal/(\d{4}-\d{2})/?$', 'index.php?pagename=saisonschal&schal=$matches[1]', 'top' );
} );

/** Alle Saisons mit mindestens einem Ligaspiel: Startjahr => Spiele in der Reihenfolge, in der sie gespielt wurden. */
function dct_schal_saisons() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_trainer_spiele() as $s ) {
			$aus[ $s['saison'] ][] = array( 'art' => dct_duell_art( $s ) ) + $s;
		}
	}
	return $aus;
}

/** Das Startjahr der gewählten Saison, auf der Seite selbst die jüngste. Null bei einer Adresse, die es nicht gibt. */
function dct_schal_gewaehlt() {
	$wert = (string) get_query_var( 'schal' );
	$alle = dct_schal_saisons();
	if ( '' === $wert ) {
		return $alle ? array_key_last( $alle ) : null;
	}
	$jahr = (int) $wert;
	return isset( $alle[ $jahr ] ) && dct_schal_kurz( $jahr ) === $wert ? $jahr : null;
}

/** „1970-71“ */
function dct_schal_kurz( $jahr ) {
	return $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 );
}

/** Adresse eines Schals, leer solange es die Seite nicht gibt. */
function dct_schal_url( $jahr ) {
	$seite = dct_seite_url( 'saisonschal' );
	if ( ! $seite || ! isset( dct_schal_saisons()[ $jahr ] ) ) {
		return '';
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'saisonschal/' . dct_schal_kurz( $jahr ) ) ) : add_query_arg( 'schal', dct_schal_kurz( $jahr ), $seite );
}

add_action( 'wp', function () {
	if ( is_page( 'saisonschal' ) && '' !== (string) get_query_var( 'schal' ) && null === dct_schal_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );
add_filter( 'redirect_canonical', fn( $ziel ) => is_404() && get_query_var( 'schal' ) ? false : $ziel );

/** Läuft die Saison noch? Dann hängt der Schal auf der Nadel. */
function dct_schal_laeuft( $jahr ) {
	$z = array_column( dct_profil_zeiten(), null, 'jahr' )[ $jahr ] ?? null;
	return $z && $z['neu'];
}

/**
 * Was man am Schal ablesen kann: s, u, n (Anzahl), lang (je Farbe das längste Stück), wo (je Farbe die Stelle, an der es anfängt), wechsel (wie oft die Farbe wechselt), spiele.
 */
function dct_schal_werte( $spiele ) {
	$w = array( 's' => 0, 'u' => 0, 'n' => 0, 'lang' => array( 's' => 0, 'u' => 0, 'n' => 0 ), 'wo' => array( 's' => 0, 'u' => 0, 'n' => 0 ), 'wechsel' => 0, 'spiele' => count( $spiele ) );
	$k = 0;
	foreach ( $spiele as $i => $s ) {
		$gleich = $i && $spiele[ $i - 1 ]['art'] === $s['art'];
		$k      = $gleich ? $k + 1 : 1;
		++$w[ $s['art'] ];
		$w['wechsel'] += $i && ! $gleich ? 1 : 0;
		if ( $k > $w['lang'][ $s['art'] ] ) {
			$w['lang'][ $s['art'] ] = $k;
			$w['wo'][ $s['art'] ]   = $i - $k + 1;
		}
	}
	return $w;
}

/** „20 Siege, 10 Remis, 4 Niederlagen“ */
function dct_schal_bilanz( $w ) {
	return dct_menge( $w['s'], 'Sieg', 'Siege' ) . ', ' . $w['u'] . ' Remis, ' . dct_menge( $w['n'], 'Niederlage', 'Niederlagen' );
}

/** Wie viele Knäuel man je Farbe braucht: „3 Knäuel Grün, 2 Knäuel Grau und 1 Knäuel Schwarz“ */
function dct_schal_wolle( $w ) {
	$teile = array();
	foreach ( array( 's' => 'Grün', 'u' => 'Grau', 'n' => 'Schwarz' ) as $art => $farbe ) {
		if ( $w[ $art ] ) {
			$teile[] = (int) ceil( $w[ $art ] * DCT_SCHAL_REIHEN / DCT_SCHAL_KNAEUEL ) . "\u{a0}Knäuel\u{a0}" . $farbe;
		}
	}
	return dct_aufzaehlung( $teile );
}

/** Der Satz unter der Saison: was dabei herauskam. Läuft sie noch, der Platz in diesem Moment. */
function dct_schal_satz( $jahr, $spiele ) {
	if ( dct_schal_laeuft( $jahr ) ) {
		$z = array_column( dct_profil_zeiten(), null, 'jahr' )[ $jahr ];
		return 'Platz ' . $z['platz'] . ' nach ' . dct_menge( count( $spiele ), 'Spiel', 'Spielen' );
	}
	$z = dct_spielzeit( $jahr );
	return $z ? dct_spielzeit_rang( $z ) : '';
}

/**
 * Ein kleiner Schal als Zeichnung. Gleiche Farben hintereinander sind ein Stück. Hochkant hängt er, quer liegt er.
 */
function dct_schal_svg( $spiele, $quer = false ) {
	$pfade = array( 's' => '', 'u' => '', 'n' => '' );
	$n     = count( $spiele );
	for ( $i = 0; $i < $n; $i = $k ) {
		for ( $k = $i + 1; $k < $n && $spiele[ $k ]['art'] === $spiele[ $i ]['art']; ) {
			++$k;
		}
		$pfade[ $spiele[ $i ]['art'] ] .= $quer ? 'M' . $i . ' 0h' . ( $k - $i ) . 'v1h-' . ( $k - $i ) . 'z' : 'M0 ' . $i . 'h1v' . ( $k - $i ) . 'h-1z';
	}
	$html = '';
	foreach ( array_filter( $pfade ) as $art => $d ) {
		$html .= '<path class="ist-' . $art . '" d="' . $d . '"/>';
	}
	return '<svg viewBox="0 0 ' . ( $quer ? $n . ' 1' : '1 ' . $n ) . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $html . '</svg>';
}

/** Für die Seite „Stöbern“: die Schals der Siebziger nebeneinander, Feld 160 mal 90. */
function dct_schal_silhouette() {
	$pfade = array( 's' => '', 'u' => '', 'n' => '' );
	for ( $jahr = 1970; $jahr < 1980; $jahr++ ) {
		foreach ( dct_schal_saisons()[ $jahr ] ?? array() as $i => $s ) {
			$pfade[ $s['art'] ] .= 'M' . ( $jahr - 1970 ) * 16.2 . ' ' . round( $i * 90 / 34, 2 ) . 'h14v' . round( 90 / 34 + .05, 2 ) . 'h-14z';
		}
	}
	return '<svg class="silhouette silhouette--schal" viewBox="0 0 160 90" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-s" d="' . $pfade['s'] . '"/><path class="ist-u" d="' . $pfade['u'] . '"/><path class="ist-n" d="' . $pfade['n'] . '"/></svg>';
}

/** Auf den Seiten der Spielzeiten: der Schal quer, mit Link zum großen. */
function dct_schal_band( $jahr ) {
	$url = dct_schal_url( $jahr );
	return $url ? '<p class="schalband"><a href="' . esc_url( $url ) . '"><span class="strick__quer">' . dct_schal_svg( dct_schal_saisons()[ $jahr ], true ) . '</span><span class="pfeil">Die Saison als Schal</span></a></p>' : '';
}

/**
 * Auf den Spielseiten: der Schal der Saison mit einem Zeiger auf dieses Spiel. Bei Pokal und Europa zeigt er zwischen zwei Ligaspiele.
 *
 * @param array $z Spiel als Spielzettel.
 */
function dct_schal_stelle( $z ) {
	$url = $z['sicher'] ?? true ? dct_schal_url( $z['jahr'] ) : '';
	if ( ! $url ) {
		return '';
	}
	$spiele = dct_schal_saisons()[ $z['jahr'] ];
	$tag    = wp_date( 'Ymd', $z['zeit'] );
	$davor  = count( array_filter( $spiele, fn( $s ) => wp_date( 'Ymd', $s['datum'] ) < $tag ) );
	$n      = count( $spiele );
	$liga   = isset( $spiele[ $davor ] ) && wp_date( 'Ymd', $spiele[ $davor ]['datum'] ) === $tag;
	if ( ! $z['pokal'] && ! $liga || $n < 3 ) {
		return '';
	}
	$von  = ' von ' . ( dct_schal_laeuft( $z['jahr'] ) ? "bisher\u{a0}" : '' ) . $n;
	$satz = $liga ? 'Ligaspiel ' . ( $davor + 1 ) . $von : ( $davor ? 'Nach Ligaspiel ' . $davor . $von : 'Vor dem ersten Ligaspiel' );
	return '<a class="zettel__schal" href="' . esc_url( $url ) . '"><span class="strick__quer">' . dct_schal_svg( $spiele, true ) . '<i style="--x:' . round( ( $davor + ( $liga ? .5 : 0 ) ) / $n * 100, 2 ) . '%"></i></span><span><small>' . esc_html( $satz ) . '</small> <b class="pfeil">' . esc_html( dct_zeit_name( $z['jahr'] ) ) . ' als Schal</b></span></a>';
}

/** Ein Wollknäuel. Die Fläche wächst mit der Zahl der Spiele, $anteil ist 0 bis 1. */
function dct_schal_knaeuel( $anteil ) {
	return '<svg class="strick__knaeuel" viewBox="0 0 48 48" style="--k:' . round( max( .3, sqrt( $anteil ) ), 3 ) . '" aria-hidden="true" focusable="false"><circle cx="24" cy="24" r="23"/><path d="M4 15c10-9 25-11 36-4M2 22c12-10 30-12 42-3M2 30c12-11 31-13 44-4M12 5c-5 12-4 27 4 38M19 3c-5 13-3 30 6 42M27 2c-4 13-1 30 9 40"/></svg>';
}

/** Der große Schal: jedes Spiel ein Streifen, daneben Ergebnis, Gegner und Datum. */
function dct_schal_liste( $jahr, $spiele ) {
	$html = '';
	foreach ( $spiele as $i => $s ) {
		$url   = dct_zettel_am( $s['datum'] );
		$wer   = esc_html( dct_gegen( $s ) );
		$html .= '<li class="ist-' . $s['art'] . '" style="--i:' . (int) $i . '"><i aria-hidden="true"></i><b>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b> ' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $wer . '</a>' : '<span>' . $wer . '</span>' ) . '<time datetime="' . esc_attr( wp_date( 'Y-m-d', $s['datum'] ) ) . '">' . esc_html( wp_date( 'j. F', $s['datum'] ) ) . '</time></li>';
	}
	return '<ol class="strick__schal' . ( dct_schal_laeuft( $jahr ) ? ' ist-offen' : '' ) . '" aria-label="' . esc_attr( 'Alle Ligaspiele ' . dct_zeit_name( $jahr ) ) . '">' . $html . '</ol>';
}

/** Unter einem Schal, der noch gestrickt wird: die Nadel mit Maschen in der letzten Farbe und das nächste Ligaspiel. */
function dct_schal_nadel( $letzte ) {
	$n    = current( array_filter( dct_zettel_kommende(), fn( $s ) => ! $s['pokal'] && ! $s['offen'] ) );
	$satz = 'Der Schal hängt noch auf der Nadel.';
	if ( $n ) {
		$url   = dct_zettel_url( $n );
		$satz .= ' Weiter geht es am ' . esc_html( wp_date( 'j. F', $n['zeit'] ) ) . ' ' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( dct_gegen( $n ) ) . '</a>' : esc_html( dct_gegen( $n ) ) ) . '.';
	}
	$maschen = '';
	for ( $x = 16; $x < 184; $x += 8 ) {
		$maschen .= 'M' . $x . ' 5v13';
	}
	return '<div class="strick__nadel"><svg class="ist-' . esc_attr( $letzte ) . '" viewBox="0 0 200 26" preserveAspectRatio="xMinYMin meet" aria-hidden="true" focusable="false"><path class="holz" d="M6 9h180l12 3-12 3H6z"/><circle class="holz" cx="6" cy="12" r="6"/><path class="schlaufen" d="' . $maschen . '"/></svg><p>' . $satz . '</p></div>';
}

/**
 * Die Schals, die herausstechen: array( Startjahr, Überschrift, Text ). Nur abgeschlossene Saisons. Bei Gleichstand der jüngste, die anderen stehen im Text.
 */
function dct_schal_besondere() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$werte = array();
	foreach ( dct_schal_saisons() as $jahr => $spiele ) {
		if ( ! dct_schal_laeuft( $jahr ) ) {
			$werte[ $jahr ] = dct_schal_werte( $spiele );
		}
	}
	$aus = array();
	if ( count( $werte ) < 10 ) {
		return $aus;
	}
	$oben = function ( $was ) use ( $werte ) {
		$zahl = array_map( $was, $werte );
		$da   = array_keys( $zahl, max( $zahl ), true );
		return array( array_pop( $da ), max( $zahl ), $da );
	};
	$auch = fn( $da ) => $da ? ' Genauso ' . dct_aufzaehlung( array_map( 'dct_zeit_name', $da ) ) . '.' : '';

	list( $j, $n, $da ) = $oben( fn( $w ) => $w['s'] );
	$aus[]              = array( $j, 'Der grünste', $n . ' Siege in ' . $werte[ $j ]['spiele'] . ' Spielen, so viele wie in keiner anderen Saison.' . $auch( $da ) );
	list( $j, $n, $da ) = $oben( fn( $w ) => $w['n'] );
	$aus[]              = array( $j, 'Der schwärzeste', $n . ' Niederlagen in ' . $werte[ $j ]['spiele'] . ' Spielen.' . $auch( $da ) );
	list( $j, $n, $da ) = $oben( fn( $w ) => $w['u'] );
	$aus[]              = array( $j, 'Der grauste', ( 2 * $n === $werte[ $j ]['spiele'] ? 'Jedes zweite Spiel endete unentschieden, ' . $n . ' von ' . $werte[ $j ]['spiele'] : $n . ' Remis in ' . $werte[ $j ]['spiele'] . ' Spielen' ) . '.' . $auch( $da ) );
	list( $j, $n, $da ) = $oben( fn( $w ) => $w['lang']['s'] );
	$von                = $werte[ $j ]['wo']['s'];
	$aus[]              = array( $j, 'Das längste grüne Stück', ucfirst( dct_zahlwort( $n ) ) . ' Siege hintereinander' . ( $von + $n === $werte[ $j ]['spiele'] ? ' zum Schluss' : ', vom ' . ( $von + 1 ) . '. bis zum ' . ( $von + $n ) . '. Spiel' ) . '.' . $auch( $da ) );
	list( $j, $n, $da ) = $oben( fn( $w ) => $w['wechsel'] / ( $w['spiele'] - 1 ) );
	$aus[]              = array( $j, 'Der bunteste', ucfirst( dct_mal( $werte[ $j ]['wechsel'] ) ) . ' wechselt die Farbe, möglich wären ' . ( $werte[ $j ]['spiele'] - 1 ) . '.' . $auch( $da ) );
	return $aus;
}

/* ---------- Titel, Beschreibung und Adresse für Suchmaschinen und geteilte Links ---------- */

/** Das Startjahr, wenn gerade ein einzelner Schal aufgerufen ist, sonst 0. */
function dct_schal_kopf() {
	return is_page( 'saisonschal' ) && ! is_404() && '' !== (string) get_query_var( 'schal' ) ? (int) dct_schal_gewaehlt() : 0;
}
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$jahr = $post && 'saisonschal' === $post->post_name ? dct_schal_kopf() : 0;
	return $jahr ? 'Gladbachs Saison ' . dct_zeit_name( $jahr ) . ' als Schal' : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$jahr = 'saisonschal' === $post->post_name ? dct_schal_kopf() : 0;
	return $jahr ? dct_schal_url( $jahr ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$jahr  = dct_schal_kopf();
	$offen = false;
	if ( ! $jahr ) {
		return $wert;
	}
	$text = 'Borussia Mönchengladbach ' . dct_zeit_name( $jahr ) . ' als gestrickter Schal: ' . dct_schal_bilanz( dct_schal_werte( dct_schal_saisons()[ $jahr ] ) ) . '. Ein Streifen für jedes Ligaspiel, zum Teilen und Nachstricken.';
	return $einzeln ? $text : array( $text );
}, 10, 4 );
// Die einzelnen Schals unterscheiden sich nur in den Streifen, der übrige Text ist überall gleich. Zu Google gehört deshalb nur die Übersicht,
// die Saisons selbst stehen dort mit ihren eigenen Seiten. Teilen lässt sich jeder Schal weiter.
add_filter( 'wp_robots', fn( $r ) => dct_schal_kopf() ? array( 'noindex' => true, 'follow' => true ) + array_diff_key( $r, array( 'index' => 1, 'nofollow' => 1 ) ) : $r, 20 );
