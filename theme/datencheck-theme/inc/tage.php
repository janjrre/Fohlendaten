<?php
/**
 * Seite „Kalender“ (/kalender/) und für jeden Tag ein Blatt (/kalender/31-oktober/): alle Spiele, Geburtstage, Fotos und Ereignisse von diesem Datum.
 * Ein Tag ist überall die Zahl aus Monat und Tag: 101 für den 1. Januar, 229 für den 29. Februar, 1231 für Silvester.
 */
defined( 'ABSPATH' ) || exit;

const DCT_MONATE = array( 1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'kalendertag' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^kalender/([a-z0-9-]+)/?$', 'index.php?pagename=kalender&kalendertag=$matches[1]', 'top' );
} );

/* ---------- Die 366 Tage ---------- */

/** Alle Tage im Jahr, der 29. Februar gehört dazu. */
function dct_tage_liste() {
	static $aus = null;
	$aus      ??= array_merge( ...array_map( fn( $m ) => array_map( fn( $t ) => $m * 100 + $t, range( 1, array( 31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 )[ $m - 1 ] ) ), range( 1, 12 ) ) );
	return $aus;
}

/** „31. Oktober“ */
function dct_tage_name( $mt ) {
	return $mt % 100 . '. ' . DCT_MONATE[ intdiv( $mt, 100 ) ];
}

/** Der heutige Tag in deutscher Zeit. */
function dct_tage_heute() {
	return dct_tag( time() ) % 10000;
}

/**
 * Zu jedem Tag: spiele (die jüngsten zuerst, mit jahr und art: s, u, n oder x für nicht gewertet), s, u, n, tore, gegen, zahl. Spiele, von denen nur der Monat bekannt ist, fehlen.
 */
function dct_tage() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array_fill_keys( dct_tage_liste(), array( 'spiele' => array(), 's' => 0, 'u' => 0, 'n' => 0, 'tore' => 0, 'gegen' => 0, 'zahl' => 0 ) );
	foreach ( array_merge( dct_alle_spiele(), dct_pokal(), dct_extraspiele() ) as $s ) {
		if ( ! $s['sicher'] ) {
			continue;
		}
		$tag       = dct_tag( $s['datum'] );
		$mt        = $tag % 10000;
		$zaehlt    = $s['zaehlt'] ?? true;
		$s['jahr'] = intdiv( $tag, 10000 );
		$s['art']  = $zaehlt ? ( $s['tore'] > $s['gegen'] ? 's' : ( $s['tore'] === $s['gegen'] ? 'u' : 'n' ) ) : 'x';
		if ( $zaehlt ) {
			++$aus[ $mt ][ $s['art'] ];
			++$aus[ $mt ]['zahl'];
			$aus[ $mt ]['tore']  += $s['tore'];
			$aus[ $mt ]['gegen'] += $s['gegen'];
		}
		$aus[ $mt ]['spiele'][] = $s;
	}
	foreach ( $aus as &$t ) {
		usort( $t['spiele'], fn( $a, $b ) => $b['datum'] <=> $a['datum'] );
	}
	unset( $t );
	return $aus;
}

/** Wer an diesem Tag geboren ist, die mit den meisten Spielen zuerst. */
function dct_tage_geboren( $mt ) {
	return dct_gladbacher_geburtstage()[ sprintf( '%04d', $mt ) ] ?? array();
}

/** Spiele von U23, Frauen, U19 und U17 an diesem Tag, die jüngsten zuerst. In den Farben des Jahres zählen sie nicht mit. */
function dct_tage_zweite( $mt ) {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( array_reverse( dct_spiele_mit_tag() ) as $s ) {
			$alle[ (int) ( substr( $s['tag'], 5, 2 ) . substr( $s['tag'], 8, 2 ) ) ][] = array( 'art' => array( -1 => 'n', 0 => 'u', 1 => 's' )[ $s['tore'] <=> $s['gegen'] ] ) + $s;
		}
	}
	return $alle[ $mt ] ?? array();
}

/** „Die U23“, „U19 und U17“ oder „Andere Mannschaften“. */
function dct_tage_mannschaften( $wer ) {
	$namen = array_intersect_key( array( 'u23' => 'U23', 'frauen' => 'Frauen', 'u19' => 'U19', 'u17' => 'U17' ), array_flip( $wer ) );
	return count( $namen ) > 2 ? 'Andere Mannschaften' : ( 1 === count( $namen ) ? 'Die ' : '' ) . implode( ' und ', $namen );
}

/** Die Saison auf der Seite der Mannschaft, leer solange die nicht online ist. */
function dct_tage_zweite_url( $s ) {
	$jung = in_array( $s['wer'], array( 'u19', 'u17' ), true );
	$url  = dct_seite_url( $jung ? 'jugend' : array( 'u23' => 'die-u23', 'frauen' => 'frauen' )[ $s['wer'] ] );
	return $url ? $url . '#' . ( $jung ? dct_jugend_anker( $s['wer'], $s['jahr'] ) : ( 'frauen' === $s['wer'] && ( dct_frauen_daten()['jetzt']['jahr'] ?? 0 ) === $s['jahr'] ? 'f-jetzt' : 'saison-' . str_replace( '/', '-', dct_zeit_name( $s['jahr'] ) ) ) ) : '';
}

/** Gibt es zu dem Tag irgendetwas? */
function dct_tage_leer( $mt ) {
	return ! dct_tage()[ $mt ]['spiele'] && ! dct_tage_zweite( $mt ) && ! dct_tage_geboren( $mt ) && ! dct_tage_ereignisse( $mt );
}

/* ---------- Adressen ---------- */

/** „31-oktober“, „1-maerz“ */
function dct_tage_kurz( $mt ) {
	return $mt % 100 . '-' . strtolower( str_replace( 'ä', 'ae', DCT_MONATE[ intdiv( $mt, 100 ) ] ) );
}

/** Der aufgerufene Tag, 0 auf der Übersicht, null bei einer Adresse, die es nicht gibt. */
function dct_tage_gewaehlt() {
	$wert = (string) get_query_var( 'kalendertag' );
	if ( '' === $wert ) {
		return 0;
	}
	$nr = array_search( $wert, array_map( 'dct_tage_kurz', dct_tage_liste() ), true );
	return false === $nr ? null : dct_tage_liste()[ $nr ];
}
function dct_tage_kopf() {
	return is_page( 'kalender' ) && ! is_404() ? dct_tage_gewaehlt() : 0;
}

/** Adresse eines Tages, leer solange die Seite nicht online ist. */
function dct_tage_url( $mt ) {
	$seite = dct_seite_url( 'kalender' );
	if ( ! $seite ) {
		return '';
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'kalender/' . dct_tage_kurz( $mt ) ) ) : add_query_arg( 'kalendertag', dct_tage_kurz( $mt ), $seite );
}

/** Das Geburtsdatum im Steckbrief führt zu seinem Tag im Kalender. $html ist schon escaped. */
function dct_tage_am( $html, $g ) {
	$mt = 10 === strlen( $g ) ? (int) ( substr( $g, 5, 2 ) . substr( $g, 8, 2 ) ) : 0;
	$n  = $mt && in_array( $mt, dct_tage_liste(), true ) && dct_tage_url( $mt ) ? dct_tage_name( $mt ) : '';
	// Zwischen Tag und Monat steht je nach Herkunft ein festes Leerzeichen.
	return $n && preg_match( '~^' . strtr( preg_quote( $n, '~' ), array( ' ' => '[ \x{a0}]' ) ) . '~u', $html, $t ) ? '<a class="im-satz" href="' . esc_url( dct_tage_url( $mt ) ) . '">' . $t[0] . '</a>' . substr( $html, strlen( $t[0] ) ) : $html;
}

/** „31. Oktober“, „31.10.“ oder „Heiligabend“ in der Suche: das Blatt von diesem Tag. Steht ein Jahr dabei, kommt es hinter dem Spiel. */
function dct_suche_kalender( $frage ) {
	$feste = array( 'neujahr' => 101, 'valentinstag' => 214, 'halloween' => 1031, 'nikolaus' => 1206, 'heiligabend' => 1224, 'heilig abend' => 1224, 'weihnachten' => 1224, 'silvester' => 1231 );
	$klein = trim( mb_strtolower( $frage ) );
	$mt    = $feste[ $klein ] ?? ( 'heute' === $klein ? dct_tage_heute() : 0 );
	if ( ! $mt && preg_match( '~(?<![\d.])(\d{1,2})\.\s*(?:(\d{1,2})(?:\.|$)|(\p{L}{3})\p{L}*)~u', $klein, $t ) ) {
		$monat = $t[2] ? (int) $t[2] : 1 + (int) array_search( str_replace( 'mae', 'mär', $t[3] ), array_map( fn( $m ) => mb_strtolower( mb_substr( $m, 0, 3 ) ), array_values( DCT_MONATE ) ), true );
		$monat = $t[2] || in_array( str_replace( 'mae', 'mär', $t[3] ), array_map( fn( $m ) => mb_strtolower( mb_substr( $m, 0, 3 ) ), DCT_MONATE ), true ) ? $monat : 0;
		$mt    = $monat * 100 + (int) $t[1];
	}
	return in_array( $mt, dct_tage_liste(), true ) && dct_tage_url( $mt ) ? array( array( 'Kalender', dct_tage_name( $mt ), dct_tage_satz( $mt ), dct_tage_url( $mt ) ) ) : array();
}

/** Der Tag davor und der danach, um Silvester herum. */
function dct_tage_nachbarn( $mt ) {
	$l = dct_tage_liste();
	$i = (int) array_search( $mt, $l, true );
	return array( $l[ ( $i + 365 ) % 366 ], $l[ ( $i + 1 ) % 366 ] );
}

add_action( 'wp', function () {
	if ( is_page( 'kalender' ) && null === dct_tage_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );
add_filter( 'redirect_canonical', fn( $ziel ) => is_404() && get_query_var( 'kalendertag' ) ? false : $ziel );

/* ---------- Was außer den Spielen war ---------- */

/** Titel, mit dem Spiel, in dem sie feststanden. Die Meisterschaften 1970, 1975 und 1976 waren schon vor dem letzten Spieltag sicher. */
const DCT_TAGE_TITEL = array(
	19601005 => 'DFB-Pokal gewonnen',
	19700430 => 'Deutscher Meister',
	19710605 => 'Deutscher Meister',
	19730623 => 'DFB-Pokal gewonnen',
	19750521 => 'UEFA-Cup gewonnen',
	19750607 => 'Deutscher Meister',
	19760604 => 'Deutscher Meister',
	19770521 => 'Deutscher Meister',
	19790523 => 'UEFA-Cup gewonnen',
	19950624 => 'DFB-Pokal gewonnen',
);

/**
 * Ereignisse eines Tages nach Jahren: Trainer, die übernahmen, Todestage, Geschichten aus der Kull und was vor der Bundesliga war. Je Zeile Jahr, Text (HTML) und Art.
 */
function dct_tage_ereignisse( $mt ) {
	$link  = fn( $url, $text ) => $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
	$saison = fn( $jahr ) => function_exists( 'dct_spielzeit_url' ) ? dct_spielzeit_url( $jahr ) : '';
	$fest  = array(
		801 => array( 1900, 'Die jungen Männer, die sich seit November Borussia nennen, gründen einen eigenen Verein.', 'Der Anfang', dct_seite_url( 'geschichte' ) ),
		920 => array( 1919, 'In der Kull wird das Stadion eröffnet, das später Bökelberg heißt.', '', '' ),
		514 => array( 1950, 'Der Aufstieg in die Oberliga steht fest.', 'Die Saison 1949/50', $saison( 1949 ) ),
		903 => array( 1950, '0:5 gegen Dortmund. Die Punkte bekommt Gladbach später trotzdem, weil beim Gegner ein Spieler nicht hätte spielen dürfen.', 'Die Saison 1950/51', $saison( 1950 ) ),
		506 => array( 1951, 'Gladbach verliert das Entscheidungsspiel gegen Alemannia Aachen in Köln 1:5 und steigt ab.', 'Die Saison 1950/51', $saison( 1950 ) ),
		130 => array( 1955, '6:6 gegen Dortmund, das höchste Unentschieden der Vereinsgeschichte.', 'Die Saison 1954/55', $saison( 1954 ) ),
		511 => array( 1963, '4:4 in Herne, das letzte Spiel in der Oberliga.', 'Die Saison 1962/63', $saison( 1962 ) ),
		802 => array( 2006, 'Der letzte Flutlichtmast am Bökelberg kippt.', '', '' ),
	);
	$aus = array();
	if ( isset( $fest[ $mt ] ) ) {
		list( $jahr, $text, $wohin, $url ) = $fest[ $mt ];
		$aus[] = array( $jahr, esc_html( $text ) . ( $url ? ' ' . $link( $url, $wohin ) : '' ), 'fest' );
	}
	// Die großen Spiele vor der Bundesliga stehen bei ihren Spielzeiten, das Datum dort in Worten.
	foreach ( range( 1945, 1964 ) as $jahr ) {
		foreach ( dct_vorzeit_mehr( $jahr )['spiele'] ?? array() as list( $tore, $gegen, $was, $wann ) ) {
			if ( preg_match( '/^' . preg_quote( dct_tage_name( $mt ), '/' ) . ' (\d{4})/', $wann, $m ) ) {
				$aus[] = array( (int) $m[1], '<strong>' . (int) $tore . ':' . (int) $gegen . '</strong> ' . esc_html( ( 1964 === $jahr ? 'In der Aufstiegsrunde ' : '' ) . $was . '. ' ) . $link( $saison( $jahr ), 'Die Saison ' . dct_zeit_name( $jahr ) ), 'fest' );
			}
		}
	}
	foreach ( dct_trainer_liste() as $t ) {
		if ( $t[2] % 10000 === $mt ) {
			$aus[] = array( intdiv( $t[2], 10000 ), dct_bank_link( $t[0] ) . ' übernimmt als Trainer.', 'trainer' );
		}
	}
	foreach ( dct_gladbacher() as $e ) {
		// Bei Christoph Budde nennen die Quellen verschiedene Tage.
		if ( 'christoph-budde' !== $e['id'] && 10 === strlen( $e['x'] ) && (int) ( substr( $e['x'], 5, 2 ) . substr( $e['x'], 8, 2 ) ) === $mt ) {
			$aus[] = array( (int) $e['x'], dct_gladbacher_link( $e ) . ' stirbt.', 'tot' );
		}
	}
	foreach ( dct_tag_geschichten()[ sprintf( '%04d', $mt ) ] ?? array() as list( $p, $jahr ) ) {
		$aus[] = array( $jahr, '<strong>' . $link( get_permalink( $p ), dct_kurztitel( $p ) ) . '</strong> ' . esc_html( dct_kurztext( $p ) ), 'kull' );
	}
	usort( $aus, fn( $a, $b ) => $b[0] <=> $a[0] );
	return $aus;
}

/** Fotos mit genau diesem Datum: zuerst Gladbach, dann Gladbacher in anderen Trikots. Stadien ohne Gladbach und Fotos, auf denen sonst wer zu sehen ist, fehlen. */
function dct_tage_fotos( $mt ) {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( dct_lager() as $id => $f ) {
			if ( preg_match( '/^\d{4}-(\d\d)-(\d\d)$/', $f['tag'], $m ) && ( $f['wir'] || in_array( $f['art'], array( 'spieler', 'trainer' ), true ) ) ) {
				$alle[ (int) ( $m[1] . $m[2] ) ][ $id ] = array( $f['wir'] ? ( 'spiel' === $f['art'] ? 0 : 1 ) : 2, $f['b'] < $f['h'] ? 1 : 0, -$f['jahr'] );
			}
		}
		foreach ( $alle as &$l ) {
			asort( $l );
		}
		unset( $l );
	}
	return array_keys( $alle[ $mt ] ?? array() );
}

/** Wer an diesem Tag am häufigsten traf, in allen Pflichtspielen zusammen: Zeilen aus Schlüssel, Toren, Tag des Spiels mit den meisten und wie viele es da waren. Mehrere, wenn sie gleichauf liegen. */
function dct_tage_schuetzen( $mt ) {
	$je = array();
	foreach ( dct_tor_liste() as $t ) {
		$tag = dct_tag( $t['zeit'] );
		if ( $tag % 10000 === $mt && ! in_array( $t['wer'], array( '', 'Eigentor' ), true ) ) {
			$je[ $t['wer'] ][ $tag ] = ( $je[ $t['wer'] ][ $tag ] ?? 0 ) + 1;
		}
	}
	$zahl = array_map( 'array_sum', $je );
	return array_map( fn( $wer ) => array( (string) $wer, $zahl[ $wer ], max( array_keys( $je[ $wer ], max( $je[ $wer ] ), true ) ), max( $je[ $wer ] ) ), $zahl ? array_keys( $zahl, max( $zahl ), true ) : array() );
}

/**
 * Gibt es kein Gladbach-Foto von genau diesem Tag, steht oben eins, das dazugehört: wer Geburtstag hat, wer an diesem Tag am häufigsten traf oder das Archivbild zum größten Spiel.
 * Liefert array( Kürzel, Satz, was fett davor steht, wer Geburtstag hat ) oder null.
 */
function dct_tage_gesicht( $mt ) {
	static $gemerkt = array();
	if ( array_key_exists( $mt, $gemerkt ) ) {
		return $gemerkt[ $mt ];
	}
	// Erst der Mensch, dann sein Foto: Gladbachs Trikot vor jedem anderen, am liebsten aus diesen Jahren.
	$fotos = function ( $e, $jahr ) {
		$aus = array();
		foreach ( dct_lager_von( $e['id'] ) as $k ) {
			$f = dct_lager()[ $k ];
			if ( count( $f['wer'] ) < 3 && dct_lager_nennt( $f, $e ) ) {
				$aus[ $k ] = array( ( $f['wir'] ? 100 : 70 ) - ( count( $f['wer'] ) > 1 ? 10 : 0 ) - min( 25, $jahr ? abs( $f['jahr'] - $jahr ) : 0 ), '' );
			}
		}
		return dct_lager_scharf( $aus );
	};
	$wahl  = array();
	$dazu  = function ( $e, $punkte, $jahr, $satz, $davor, $geb = '' ) use ( &$wahl, $fotos, $mt ) {
		$f = $fotos( $e, $jahr );
		if ( $f ) {
			$wahl[] = array( $punkte + max( array_column( $f, 0 ) ) / 4, dct_lager_wahl( $f, 'tag-' . $mt )[0], $satz, $davor, $geb );
		}
	};
	foreach ( dct_tage_geboren( $mt ) as $e ) {
		$dazu( $e, 30 + min( 60, $e['sp'] / 4 ), $e['z'] ? intdiv( $e['z'][0][0] + ( end( $e['z'] )[1] ?? (int) wp_date( 'Y' ) ), 2 ) : 0, '', 'Geboren am ' . dct_tage_name( $mt ) . ' ' . (int) $e['g'] . '.', $e['n'] );
	}
	$tore = array_column( dct_tage_schuetzen( $mt ), null, 0 );
	foreach ( $tore ? dct_gladbacher() : array() as $e ) {
		$tor = $tore[ $e['wer'] ] ?? null;
		if ( $tor && '' !== $e['wer'] ) {
			$jahr = intdiv( $tor[2], 10000 );
			$dazu( $e, min( 70, 14 * $tor[1] ) + min( 10, $e['to'] / 15 ), $jahr, 'Am ' . dct_tage_name( $mt ) . ' ' . $jahr . ' traf ' . dct_gladbacher_nach( $e ) . ( 1 < $tor[3] ? ' ' . dct_zahlwort( $tor[3] ) . 'mal.' : '.' ), 'Archivbild, nicht von diesem Tag.' );
		}
	}
	rsort( $wahl );
	$aus = $wahl ? array_slice( $wahl[0], 1 ) : null;
	if ( ! $aus ) {
		$groesste = null;
		foreach ( dct_tage()[ $mt ]['spiele'] as $s ) {
			$wert = 'x' === $s['art'] ? -99 : $s['tore'] - $s['gegen'] + ( isset( $s['wett'] ) ? ( 'DFB-Pokal' === $s['wett'] ? 1 : 3 ) : 0 ) + ( isset( DCT_TAGE_TITEL[ $s['jahr'] * 10000 + $mt ] ) ? 20 : 0 );
			$groesste = ! $groesste || $wert > $groesste[0] ? array( $wert, $s ) : $groesste;
		}
		$z   = $groesste ? dct_zettel_vom( $groesste[1]['datum'], isset( $groesste[1]['wett'] ) ) : null;
		$w   = $z ? dct_lager_zum_spiel( $z ) : null;
		$aus = $w ? array( $w[0], $w[1], 'Archivbild, nicht von diesem Tag.', '' ) : null;
	}
	$gemerkt[ $mt ] = $aus;
	return $aus;
}

/* ---------- Texte ---------- */

/** „Alle elf Spiele an einem 24. September hat Gladbach gewonnen.“ */
function dct_tage_satz( $mt ) {
	$t    = dct_tage()[ $mt ];
	$n    = $t['zahl'];
	$am   = ' an einem ' . dct_tage_name( $mt );
	$wort = fn( $z ) => dct_zahlwort( $z );
	if ( ! $n ) {
		return dct_tage_zweite( $mt ) ? 'Die Profis haben seit dem Aufstieg 1965 noch nie' . $am . ' gespielt.' : 'Kein einziges Pflichtspiel seit dem Aufstieg 1965 fiel auf einen ' . dct_tage_name( $mt ) . '.';
	}
	if ( 1 === $n ) {
		$s = array_values( array_filter( $t['spiele'], fn( $s ) => 'x' !== $s['art'] ) )[0];
		return 'Nur ein einziges Mal seit dem Aufstieg 1965 hat Gladbach' . $am . ' gespielt, ' . $s['jahr'] . ' ' . dct_tage_gegner( $s ) . '.';
	}
	$meist = max( array_column( dct_tage(), 'zahl' ) );
	if ( $t['s'] === $n ) {
		$satz = ( 2 === $n ? 'Beide' : 'Alle ' . $wort( $n ) ) . ' Spiele' . $am . ' hat Gladbach gewonnen.';
	} elseif ( ! $t['s'] ) {
		$satz = ucfirst( $wort( $n ) ) . ( $n > 12 ? '-' : '' ) . 'mal hat Gladbach' . $am . ' gespielt und nie gewonnen.';
	} elseif ( $n > 2 && ! $t['n'] ) {
		$satz = ucfirst( $wort( $n ) ) . ( $n > 12 ? '-' : '' ) . 'mal hat Gladbach' . $am . ' gespielt und nie verloren.';
	} else {
		$satz = ucfirst( $wort( $n ) ) . ( $n > 12 ? '-' : '' ) . 'mal hat Gladbach' . $am . ' gespielt und ' . ( 1 === $t['s'] ? 'einmal' : ( $t['s'] > 12 ? $t['s'] . '-mal' : $wort( $t['s'] ) . 'mal' ) ) . ' gewonnen.';
	}
	return $satz . ( $n === $meist ? ' So viele Spiele gab es an keinem anderen Tag.' : '' );
}

/** „1975 UEFA-Cup gewonnen, 1977 Deutscher Meister“ */
function dct_tage_titel_satz( $mt ) {
	$da = array_filter( DCT_TAGE_TITEL, fn( $tag ) => $tag % 10000 === $mt, ARRAY_FILTER_USE_KEY );
	return implode( ', ', array_map( fn( $tag, $titel ) => intdiv( $tag, 10000 ) . "\u{a0}" . $titel, array_keys( $da ), $da ) );
}

/** „Fünf Gladbacher sind an einem 30. September geboren, darunter Nico Elvedi.“ Leer, wenn es keiner war. */
function dct_tage_geboren_satz( $mt ) {
	$wer = array_column( dct_tage_geboren( $mt ), 'n' );
	if ( ! $wer ) {
		return '';
	}
	$am = ' an einem ' . dct_tage_name( $mt ) . ' geboren';
	return count( $wer ) < 3 ? implode( ' und ', $wer ) . ( 1 === count( $wer ) ? ' ist' : ' sind' ) . $am . '.' : ucfirst( dct_zahlwort( count( $wer ) ) ) . ' Gladbacher sind' . $am . ', darunter ' . ( dct_tage_gesicht( $mt )[3] ?? '' ?: $wer[0] ) . '.';
}

/** „Jupp Heynckes traf an einem 24. September fünfmal.“ Erst ab drei Toren. */
function dct_tage_tor_satz( $mt ) {
	$tore = dct_tage_schuetzen( $mt );
	$tor  = 1 === count( $tore ) ? $tore[0] : null;
	return $tor && $tor[1] > 2 ? dct_torjaeger_name( $tor[0] ) . ' traf an einem ' . dct_tage_name( $mt ) . ' ' . dct_zahlwort( $tor[1] ) . 'mal' . ( $tor[1] === $tor[3] ? ', alles in einem Spiel' : '' ) . '.' : '';
}

/** „gegen den HSV“, „bei Bayern“, auf neutralem Platz „gegen Köln in Düsseldorf“ */
function dct_tage_gegner( $s ) {
	return empty( $s['ort'] ) ? dct_gegen( $s ) : 'gegen ' . dct_gegner_den( $s['gegner'] ) . ' in ' . $s['ort'];
}

/** Die Zeile unter einem Spiel: Wettbewerb und Gladbachs Tore. */
function dct_tage_dazu( $s ) {
	$teile = array();
	if ( isset( $s['wett'] ) ) {
		$teile[] = dct_pokal_name( $s['wett'] ) . ( $s['runde'] && $s['runde'] !== $s['wett'] ? ', ' . $s['runde'] : '' );
		$teile[] = $s['elfer'] ? $s['elfer'][0] . ':' . $s['elfer'][1] . ' im Elfmeterschießen' : ( $s['lang'] ? 'nach Verlängerung' : '' );
	}
	$teile[] = 'x' === $s['art'] ? 'nicht gewertet' : '';
	$tore    = $s['schuetzen'] ?? '';
	$teile[] = '' !== $tore && preg_match( '/\d/', $tore ) ? dct_archiv_tore( $tore ) : '';
	return implode( ', ', array_filter( $teile ) );
}

/* ---------- Das ganze Jahr als Bild ---------- */

/** Welche Farbe ein Tag hat: s öfter gewonnen, n öfter verloren, u gleich oft, leer ohne Spiel. */
function dct_tage_art( $mt ) {
	$t = dct_tage()[ $mt ];
	return $t['zahl'] ? array( -1 => 'n', 0 => 'u', 1 => 's' )[ $t['s'] <=> $t['n'] ] : 'leer';
}

/** „17 Spiele, 12 Siege, 2 Unentschieden, 3 Niederlagen“ */
function dct_tage_bilanz( $mt ) {
	$t = dct_tage()[ $mt ];
	return $t['zahl'] ? implode( ', ', array_filter( array( dct_menge( $t['zahl'], 'Spiel', 'Spiele' ), $t['s'] ? dct_menge( $t['s'], 'Sieg', 'Siege' ) : '', $t['u'] ? $t['u'] . ' Unentschieden' : '', $t['n'] ? dct_menge( $t['n'], 'Niederlage', 'Niederlagen' ) : '' ) ) ) : 'kein Spiel';
}

/** „am 10. und 15. Januar und am 30. September“ */
function dct_tage_reihe( $tage ) {
	sort( $tage );
	$monate = array();
	foreach ( $tage as $mt ) {
		$monate[ intdiv( $mt, 100 ) ][] = ( $mt % 100 ) . '.';
	}
	return dct_aufzaehlung( array_map( fn( $m, $t ) => 'am ' . dct_aufzaehlung( $t ) . ' ' . DCT_MONATE[ $m ], array_keys( $monate ), $monate ) );
}

/** Zwölf Monate mit je einem Feld pro Tag. Auf dem Handy stehen die Monate nebeneinander, am Rechner untereinander. Was über einen Tag zu sagen ist, steht im Link und erscheint beim Zeigen unter dem Bild. */
function dct_tage_gitter( $jetzt = 0 ) {
	$html  = '<ol class="kal__tage" aria-hidden="true">' . implode( '', array_map( fn( $t ) => "<li>$t</li>", range( 1, 31 ) ) ) . '</ol>';
	$heute = dct_tage_heute();
	$monat = array();
	foreach ( dct_tage_liste() as $mt ) {
		$url                            = dct_tage_url( $mt );
		$text                           = '<span>' . esc_html( dct_tage_name( $mt ) ) . ': ' . esc_html( dct_tage_bilanz( $mt ) ) . '</span>';
		$klasse                         = 'ist-' . dct_tage_art( $mt ) . ( $mt === $heute ? ' ist-heute' : '' );
		$monat[ intdiv( $mt, 100 ) ][] = '<li' . ( $mt === $jetzt || $mt === $heute ? ' class="ist-hier"' : '' ) . '>' . ( $url ? '<a class="' . $klasse . '" href="' . esc_url( $url ) . '"' . ( $mt === $jetzt ? ' aria-current="page"' : '' ) . '>' . $text . '</a>' : '<b class="' . $klasse . '">' . $text . '</b>' ) . '</li>';
	}
	foreach ( $monat as $m => $tage ) {
		$html .= '<div class="kal__reihe"><h3><span aria-hidden="true">' . esc_html( mb_substr( DCT_MONATE[ $m ], 0, 3 ) ) . '</span><span class="kal__lang">' . esc_html( DCT_MONATE[ $m ] ) . '</span></h3><ol>' . implode( '', $tage ) . '</ol></div>';
	}
	return '<a class="skip-link screen-reader-text" href="#k-legende">Die 366 Tage überspringen</a><div class="kal__gitter">' . $html . '</div>';
}

function dct_tage_legende() {
	return '<ul class="kal__legende" id="k-legende" tabindex="-1"><li><i class="ist-s"></i>öfter gewonnen</li><li><i class="ist-u"></i>gleich oft</li><li><i class="ist-n"></i>öfter verloren</li><li><i class="ist-leer"></i>kein Spiel</li></ul>';
}

/* ---------- Die Übersicht ---------- */

/** Tage, die auffallen: array( Tag, Überschrift, Satz ). Alles ausgerechnet, nichts davon steht fest. */
function dct_tage_besondere() {
	$alle = dct_tage();
	$aus  = array();
	$rest = function ( $tage, $tag ) {
		$tage = array_values( array_diff( $tage, array( $tag ) ) );
		return dct_aufzaehlung( array_map( 'dct_tage_name', $tage ) );
	};
	$hoch = function ( $wert ) {
		$wert = array_filter( $wert );
		return $wert ? array_keys( $wert, max( $wert ), true ) : array();
	};
	$tag = $hoch( array_map( fn( $t ) => $t['s'] === $t['zahl'] ? $t['zahl'] : 0, $alle ) )[0] ?? 0;
	if ( $tag ) {
		$n     = $alle[ $tag ]['zahl'];
		$aus[] = array( $tag, ucfirst( dct_zahlwort( $n ) ) . ' Spiele, ' . dct_zahlwort( $n ) . ' Siege', 'Der beste Tag, den Gladbach im Kalender hat, mit ' . $alle[ $tag ]['tore'] . ':' . $alle[ $tag ]['gegen'] . ' Toren.' );
	}
	$tag = $hoch( array_map( fn( $t ) => $t['s'] ? 0 : $t['zahl'], $alle ) )[0] ?? 0;
	if ( $tag ) {
		$aus[] = array( $tag, ucfirst( dct_zahlwort( $alle[ $tag ]['zahl'] ) ) . ' Spiele, kein Sieg', ucfirst( dct_zahlwort( $alle[ $tag ]['u'] ) ) . ' Unentschieden waren das Beste, was heraussprang.' );
	}
	$tag = $hoch( array_map( fn( $t ) => $t['zahl'], $alle ) )[0] ?? 0;
	if ( $tag ) {
		$aus[] = array( $tag, $alle[ $tag ]['zahl'] . ' Spiele an einem Tag', 'So oft war Gladbach sonst an keinem Datum dran. ' . ucfirst( dct_zahlwort( $alle[ $tag ]['s'] ) ) . ' davon wurden gewonnen.' );
	}
	$tage = $hoch( array_combine( array_keys( $alle ), array_map( fn( $mt ) => count( dct_tage_geboren( $mt ) ), array_keys( $alle ) ) ) );
	if ( $tage ) {
		usort( $tage, fn( $a, $b ) => array_sum( array_column( dct_tage_geboren( $b ), 'sp' ) ) <=> array_sum( array_column( dct_tage_geboren( $a ), 'sp' ) ) );
		$wer   = dct_tage_geboren( $tage[0] );
		$aus[] = array( $tage[0], ucfirst( dct_zahlwort( count( $wer ) ) ) . ' Geburtstage auf einmal', dct_aufzaehlung( array_map( 'dct_gladbacher_nach', $wer ) ) . '.' . ( count( $tage ) > 1 ? ' So viele sind es sonst nur ' . dct_tage_reihe( array_slice( $tage, 1 ) ) . '.' : '' ) );
	}
	$tage = array_values( array_filter( array_keys( $alle ), 'dct_tage_leer' ) );
	if ( $tage ) {
		$tag   = in_array( 1224, $tage, true ) ? 1224 : $tage[0];
		$aus[] = array( $tag, 'Nichts los', 'Kein Spiel, kein Geburtstag.' . ( count( $tage ) > 1 ? ( count( $tage ) > 4 ? ' So leer sind sonst nur ein paar Tage im ' . dct_aufzaehlung( array_map( fn( $m ) => DCT_MONATE[ $m ], array_values( array_unique( array_map( fn( $t ) => intdiv( $t, 100 ), array_diff( $tage, array( $tag ) ) ) ) ) ) ) : ' So leer ist sonst nur der ' . $rest( $tage, $tag ) ) . '.' : ' So leer ist sonst kein Tag.' ) );
	}
	$t = $alle[229];
	if ( $t['zahl'] ) {
		$aus[] = array( 229, 'Alle vier Jahre', 'Auch am Schalttag wurde schon gespielt: ' . dct_aufzaehlung( array_map( fn( $s ) => $s['jahr'] . ' ' . $s['tore'] . ':' . $s['gegen'] . ' ' . dct_tage_gegner( $s ), array_reverse( $t['spiele'] ) ) ) . '.' );
	}
	return $aus;
}

/** Punkte je Ligaspiel in jedem Monat, drei für einen Sieg: Monat => array( Schnitt, Spiele ). Monate mit weniger als 50 Spielen fehlen. */
function dct_tage_monate() {
	$aus = array();
	foreach ( dct_trainer_spiele() as $s ) {
		$m                = intdiv( dct_tag( $s['datum'] ), 100 ) % 100;
		$aus[ $m ]      ??= array( 0, 0 );
		$aus[ $m ][0]    += $s['punkte'];
		$aus[ $m ][1]    += 1;
	}
	ksort( $aus );
	return array_map( fn( $w ) => array( $w[0] / $w[1], $w[1] ), array_filter( $aus, fn( $w ) => $w[1] >= 50 ) );
}

/* ---------- Was Suchmaschinen lesen ---------- */

/** „31. Oktober: 17 Gladbach-Spiele, zwei Geburtstage“, ohne Spiel „1. Januar: Geburtstag von vier Gladbachern“ */
function dct_tage_titel( $mt ) {
	$n   = dct_tage()[ $mt ]['zahl'];
	$wer = array_column( dct_tage_geboren( $mt ), 'n' );
	$g   = count( $wer );
	if ( $n ) {
		$was = dct_menge( $n, 'Gladbach-Spiel', 'Gladbach-Spiele' ) . ( $g ? ', ' . dct_menge( $g, 'Geburtstag', 'Geburtstage' ) : '' );
	} elseif ( $g ) {
		$was = 'Geburtstag von ' . ( 1 === $g ? $wer[0] : dct_zahlwort( $g ) . ' Gladbachern' );
	} else {
		$zweite = array_unique( array_column( dct_tage_zweite( $mt ), 'wer' ) );
		$was    = $zweite ? 'Gladbachs ' . implode( ' und ', array_map( fn( $w ) => 'u23' === $w ? 'U23' : 'Frauen', $zweite ) ) . ' an diesem Tag' : ( dct_tage_leer( $mt ) ? 'der Tag ohne Gladbach' : 'was an diesem Tag in Gladbach war' );
	}
	return dct_tage_name( $mt ) . ': ' . $was;
}

/** So viele Sätze, wie in 155 Zeichen passen. */
function dct_tage_beschreibung( $mt ) {
	$text = '';
	$e    = array_values( array_filter( dct_tage_ereignisse( $mt ), fn( $e ) => 'kull' !== $e[2] ) )[0] ?? null;
	foreach ( array_filter( array( dct_tage_satz( $mt ), dct_tage_titel_satz( $mt ) ? dct_tage_titel_satz( $mt ) . '.' : '', dct_tage_geboren_satz( $mt ), dct_tage_tor_satz( $mt ), $e ? $e[0] . ': ' . html_entity_decode( wp_strip_all_tags( $e[1] ), ENT_QUOTES, 'UTF-8' ) : '', 'Borussia Mönchengladbach Tag für Tag: alle Spiele, Geburtstage und Fotos.', 'Alle Ergebnisse mit Datum und Torschützen.' ) ) as $satz ) {
		$neu  = trim( $text . ' ' . $satz );
		$text = mb_strlen( $neu ) <= 155 ? $neu : $text;
	}
	return $text;
}

add_filter( 'wp_robots', function ( $r ) {
	$mt = dct_tage_kopf();
	return $mt && dct_tage_leer( $mt ) ? array( 'noindex' => true, 'follow' => true ) + array_diff_key( $r, array( 'index' => 1, 'nofollow' => 1 ) ) : $r;
}, 20 );
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$mt = $post && 'kalender' === $post->post_name ? dct_tage_kopf() : 0;
	return $mt ? dct_tage_titel( $mt ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$mt = 'kalender' === $post->post_name ? dct_tage_kopf() : 0;
	return $mt ? dct_tage_url( $mt ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$mt    = dct_tage_kopf();
	$text  = $mt ? dct_tage_beschreibung( $mt ) : '';
	$offen = false;
	return $mt ? ( $einzeln ? $text : array( $text ) ) : $wert;
}, 10, 4 );
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'kalender', new DCT_Sitemap( 'kalender', fn() => dct_seite_url( 'kalender' ) ? array_map( 'dct_tage_url', array_values( array_filter( dct_tage_liste(), fn( $mt ) => ! dct_tage_leer( $mt ) ) ) ) : array() ) );
	}
} );

/** Das Jahr klein und ohne Text, für das Archiv. */
function dct_tage_silhouette() {
	$weg = array( 's' => '', 'u' => '', 'n' => '' );
	foreach ( dct_tage_liste() as $mt ) {
		$art = dct_tage_art( $mt );
		if ( isset( $weg[ $art ] ) ) {
			$weg[ $art ] .= 'M' . ( ( $mt % 100 - 1 ) * 10 + 1 ) . ' ' . ( ( intdiv( $mt, 100 ) - 1 ) * 14 + 7 ) . 'h8v12h-8z';
		}
	}
	return '<svg class="kal__klein" viewBox="0 0 310 180" aria-hidden="true" focusable="false"><path class="ist-s" d="' . $weg['s'] . '"/><path class="ist-u" d="' . $weg['u'] . '"/><path class="ist-n" d="' . $weg['n'] . '"/></svg>';
}
