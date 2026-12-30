<?php
/**
 * Seite „Spieltag live“: alle Spiele eines Spieltags, die Tabelle dazu und was die Stände für Gladbach bedeuten.
 *
 * Solange gespielt wird, fragt der Browser einmal je Minute diese Website, nie OpenLigaDB. Der Server holt die Stände
 * dort höchstens alle 45 Sekunden, egal wie viele Leute gerade zuschauen. Außerhalb der Spiele reicht der stündliche Abruf.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Alle Spiele nach Spieltag. „fest“ sind die Spiele rund um den Haupttermin, der Rest ist verlegt.
 */
function dct_spieltage( $l ) {
	$tage = array();
	foreach ( array_merge( $l['spiele'], $l['rest'] ?? array() ) as $s ) {
		$tage[ $s['tag'] ][ $s['heim'] . '-' . $s['gast'] ] = $s;
	}
	unset( $tage[0] );
	foreach ( $tage as $nr => $spiele ) {
		$zeiten = array_column( $spiele, 'zeit' );
		sort( $zeiten );
		$mitte = $zeiten[ intdiv( count( $zeiten ), 2 ) ];
		$fest  = array_filter( $zeiten, fn( $z ) => abs( $z - $mitte ) < 3 * DAY_IN_SECONDS );
		uasort( $spiele, fn( $a, $b ) => array( $a['zeit'], $a['heim'] ) <=> array( $b['zeit'], $b['heim'] ) );
		$tage[ $nr ] = array( 'nr' => $nr, 'von' => min( $fest ), 'bis' => max( $fest ), 'spiele' => $spiele );
	}
	uasort( $tage, fn( $a, $b ) => array( $a['von'], $a['nr'] ) <=> array( $b['von'], $b['nr'] ) );
	return $tage;
}

/**
 * Der Spieltag, um den es gerade geht: der laufende, sonst der nächste ab gut vier Tagen vorher, sonst der letzte.
 */
function dct_spieltag_jetzt( $l, $jetzt = null ) {
	$jetzt   = $jetzt ?? time();
	$letzter = null;
	foreach ( dct_spieltage( $l ) as $t ) {
		// Bis zum Mittag danach bleibt der Spieltag stehen.
		if ( $t['bis'] + 14 * HOUR_IN_SECONDS > $jetzt ) {
			return ! $letzter || $t['von'] < $jetzt + 4.5 * DAY_IN_SECONDS ? $t : $letzter;
		}
		$letzter = $t;
	}
	return $letzter;
}

/**
 * Fehlt zu einem angepfiffenen Spiel noch der Endstand?
 */
function dct_spieltag_offen( $s, $live ) {
	return ! isset( $s['tore'] ) && empty( $live['fertig'] ) && $s['zeit'] <= time() && $s['zeit'] > time() - 4 * HOUR_IN_SECONDS;
}

/**
 * Gemerkte Stände. Mit $holen dürfen sie neu besorgt werden, das tut nur die Abfrage aus dem Browser und der stündliche Abruf.
 */
function dct_spieltag_live( $l, $t, $holen = false ) {
	$alt = get_option( 'dct_spieltag' );
	$alt = is_array( $alt ) && $alt['jahr'] === $l['jahr'] && $alt['tag'] === $t['nr'] ? $alt : array( 'jahr' => $l['jahr'], 'tag' => $t['nr'], 'gefragt' => 0, 'geholt' => 0, 'spiele' => array() );
	if ( ! $holen || $alt['gefragt'] > time() - 45 ) {
		return $alt;
	}
	$offen = array_filter( $t['spiele'], fn( $s, $paar ) => dct_spieltag_offen( $s, $alt['spiele'][ $paar ] ?? null ) || ( isset( $s['tore'] ) && ! isset( $alt['spiele'][ $paar ]['fertig'] ) ), ARRAY_FILTER_USE_BOTH );
	if ( ! $offen ) {
		return $alt;
	}
	// Erst merken, dann fragen: So holt immer nur einer.
	$alt['gefragt'] = time();
	update_option( 'dct_spieltag', $alt, false );
	$roh = dct_liga_lesen( 'getmatchdata/' . ( dct_saison()['liga'] ?? 'bl1' ) . '/' . (int) $l['jahr'] . '/' . (int) $t['nr'], 8 );
	if ( ! $roh ) {
		return $alt;
	}
	$neu = 0;
	foreach ( array_filter( $roh, 'is_array' ) as $m ) {
		$paar = (int) ( $m['team1']['teamId'] ?? 0 ) . '-' . (int) ( $m['team2']['teamId'] ?? 0 );
		if ( ! isset( $t['spiele'][ $paar ] ) || $t['spiele'][ $paar ]['zeit'] > time() ) {
			continue;
		}
		$alt['spiele'][ $paar ] = dct_live_lesen( $m, array( 'heim' => true, 'pokal' => false ) );
		$neu                   += (int) ( $alt['spiele'][ $paar ]['fertig'] && ! isset( $t['spiele'][ $paar ]['tore'] ) );
	}
	$alt['geholt'] = time();
	update_option( 'dct_spieltag', $alt, false );
	if ( $neu && ! wp_next_scheduled( 'dct_saison_abruf', array( 'spieltag' ) ) ) {
		// Ein eigener Name für den Auftrag, damit er den stündlichen nicht ersetzt.
		wp_schedule_single_event( time() + 60, 'dct_saison_abruf', array( 'spieltag' ) );
	}
	return $alt;
}
add_action( 'dct_saison_abruf', function () {
	$l = dct_liga();
	$t = $l ? dct_spieltag_jetzt( $l ) : null;
	if ( $t ) {
		dct_spieltag_live( $l, $t, true );
	}
}, 40, 0 );

/**
 * Merkt sich vor dem Anpfiff, was jeder Ausgang für Gladbach bedeutet. Nach dem Spiel lässt sich das nicht mehr rechnen.
 */
add_action( 'dct_saison_abruf', function () {
	$p = dct_prognose();
	if ( ! $p ) {
		return;
	}
	$w = get_option( 'dct_spieltag_werte' );
	$w = is_array( $w ) && $w['jahr'] === $p['jahr'] ? $w : array( 'jahr' => $p['jahr'], 'tage' => array() );
	foreach ( $p['spiele'] as $i => $o ) {
		list( $h, $g, $tag ) = $p['rest'][ $i ];
		if ( $tag === $p['tag'] ) {
			$w['tage'][ $tag ][ "$h-$g" ] = array_merge( array( round( $p['vereine'][ DCT_VEREIN ]['ab'], 4 ) ), array_map( fn( $x ) => round( $x[0], 4 ), $o ) );
		}
	}
	$w['tage'] = array_slice( $w['tage'], -4, null, true );
	update_option( 'dct_spieltag_werte', $w, false );
}, 35, 0 );

/**
 * Alles für die Seite: Spiele mit Stand, Tabelle vorher und jetzt, Prognose.
 */
function dct_spieltag( $holen = false ) {
	$l = dct_liga();
	$t = $l ? dct_spieltag_jetzt( $l ) : null;
	if ( ! $t ) {
		return null;
	}
	$live  = dct_spieltag_live( $l, $t, $holen );
	$werte = get_option( 'dct_spieltag_werte' );
	$werte = is_array( $werte ) && $werte['jahr'] === $l['jahr'] ? $werte['tage'][ $t['nr'] ] ?? array() : array();
	$aus   = array( 'nr' => $t['nr'], 'von' => $t['von'], 'bis' => $t['bis'], 'geholt' => $live['geholt'], 'spiele' => array(), 'laeuft' => false, 'fertig' => true, 'angefangen' => false, 'wir' => null );
	$dazu  = array();
	foreach ( $t['spiele'] as $paar => $s ) {
		$da     = $live['spiele'][ $paar ] ?? null;
		$fertig = isset( $s['tore'] ) || ! empty( $da['fertig'] );
		$stand  = isset( $s['tore'] ) ? dct_liga_stand( $s, DCT_ABPFIFF ) : ( $da['stand'] ?? null );
		$laeuft = ! $fertig && dct_spieltag_offen( $s, $da );
		$spiel  = array(
			'paar'    => $paar,
			'zeit'    => $s['zeit'],
			'heim'    => $l['vereine'][ $s['heim'] ] ?? '',
			'gast'    => $l['vereine'][ $s['gast'] ] ?? '',
			'wir'     => DCT_VEREIN === $s['heim'] || DCT_VEREIN === $s['gast'],
			'daheim'  => DCT_VEREIN === $s['heim'],
			'stand'   => $laeuft && ! $stand ? array( 0, 0 ) : $stand,
			'gemeldet' => (bool) $stand,
			'tore'    => $da['tore'] ?? array(),
			'laeuft'  => $laeuft,
			'fertig'  => $fertig,
			'verlegt' => abs( $s['zeit'] - $t['von'] ) > 3 * DAY_IN_SECONDS && ( $s['zeit'] < $t['von'] || $s['zeit'] > $t['bis'] ),
			'werte'   => $werte[ $paar ] ?? null,
		);
		if ( $spiel['stand'] && ! isset( $s['tore'] ) ) {
			$dazu[ $paar ] = array( 'heim' => $s['heim'], 'gast' => $s['gast'], 'zeit' => $s['zeit'], 'tag' => $s['tag'], 'tore' => array_merge( array_fill( 0, $spiel['stand'][0], 1 ), array_fill( 0, $spiel['stand'][1], -1 ) ) );
		}
		$aus['spiele'][]    = $spiel;
		$aus['laeuft']      = $aus['laeuft'] || $laeuft;
		$aus['fertig']      = $aus['fertig'] && ( $fertig || $spiel['verlegt'] );
		$aus['angefangen']  = $aus['angefangen'] || $spiel['stand'];
		$aus['wir']         = $spiel['wir'] ? $spiel : $aus['wir'];
	}
	$vorher         = dct_liga_tabelle( array( 'spiele' => array_filter( $l['spiele'], fn( $s ) => $s['tag'] !== $t['nr'] ) ) + $l );
	$jetzt          = dct_liga_tabelle( array( 'spiele' => array_merge( $l['spiele'], array_values( $dazu ) ) ) + $l );
	$plaetze        = array_flip( array_column( $vorher, 'id' ) );
	$aus['tabelle'] = array_map( fn( $z, $i ) => $z + array( 'mehr' => $aus['angefangen'] ? $plaetze[ $z['id'] ] - $i : 0 ), $jetzt, array_keys( $jetzt ) );
	$platz          = array_search( DCT_VEREIN, array_column( $jetzt, 'id' ), true );
	$aus['platz']   = false === $platz ? null : $aus['tabelle'][ $platz ] + array( 'platz' => $platz + 1 );

	$p               = dct_prognose();
	$aus['prognose'] = null;
	if ( $p ) {
		$fest = array();
		foreach ( $p['rest'] as $i => $r ) {
			$s = $dazu[ $r[0] . '-' . $r[1] ] ?? null;
			if ( $s ) {
				$fest[ $i ] = dct_liga_stand( $s, DCT_ABPFIFF );
			}
		}
		$davor           = array_filter( $p['verlauf'], fn( $k ) => $k < $t['nr'], ARRAY_FILTER_USE_KEY );
		$aus['prognose'] = array( 'ab' => $p['vereine'][ DCT_VEREIN ]['ab'], 'vorher' => $aus['angefangen'] && $davor ? $davor[ max( array_keys( $davor ) ) ][0] : null, 'fest' => $fest );
	}
	return $aus;
}

/* ---------- Ausgabe ---------- */

/**
 * „heute, 15:30 Uhr“, sonst mit Wochentag und Datum.
 */
function dct_spieltag_zeit( $zeit ) {
	$tag = wp_date( 'Y-m-d', $zeit );
	$wie = wp_date( 'Y-m-d' ) === $tag ? 'heute' : ( wp_date( 'Y-m-d', time() + DAY_IN_SECONDS ) === $tag ? 'morgen' : wp_date( 'l, j. F', $zeit ) );
	return $wie . ', ' . wp_date( 'G:i', $zeit ) . ' Uhr';
}

/**
 * Was das Spiel für Gladbach heißt: vor dem Anpfiff, für wen man hält, danach, ob der Stand hilft. Werte: ohne Ergebnis, Heimsieg, Remis, Auswärtssieg.
 */
function dct_spieltag_wirkung( $s ) {
	if ( ! $s['werte'] || $s['wir'] ) {
		return null;
	}
	list( $jetzt, $heim, $remis, $gast ) = $s['werte'];
	$werte = array( $heim, $remis, $gast );
	if ( max( $werte ) - min( $werte ) < .01 ) {
		return array( 'egal', '' );
	}
	if ( ! $s['stand'] ) {
		$gut = array_search( min( $werte ), $werte, true );
		$wem = $gut ? $s['gast'] : $s['heim'];
		return array( 'halten', 1 === $gut ? 'Am besten remis' : 'Halt ' . ( 'HSV' === $wem ? 'zum ' : 'zu ' ) . $wem );
	}
	$aus  = $s['stand'][0] > $s['stand'][1] ? 0 : ( $s['stand'][0] === $s['stand'][1] ? 1 : 2 );
	$wert = (int) round( 100 * ( $werte[ $aus ] - $jetzt ) );
	return $wert ? ( $wert < 0 ? array( 'gut', $s['fertig'] ? 'Hat Gladbach geholfen' : 'Hilft Gladbach' ) : array( 'schlecht', $s['fertig'] ? 'Hat Gladbach geschadet' : 'Schadet Gladbach' ) ) : array( 'egal', '' );
}

function dct_spieltag_spiel( $s ) {
	$w    = dct_spieltag_wirkung( $s );
	$html = '<li' . ( $s['wir'] ? ' class="ist-wir"' : '' ) . ' data-paar="' . esc_attr( $s['paar'] ) . '" data-stand="' . esc_attr( $s['stand'] ? implode( ':', $s['stand'] ) : '' ) . '"><div><p>' . esc_html( $s['heim'] . ' – ' . $s['gast'] ) . '</p>';
	if ( $w && 'egal' !== $w[0] ) {
		$html .= '<p class="spieltag__wirkung ist-' . $w[0] . '">' . esc_html( $w[1] ) . '</p>';
	}
	if ( $s['tore'] && $s['stand'] && ! $s['wir'] ) {
		$html .= '<p class="klein">' . esc_html( implode( ', ', array_map( fn( $t ) => trim( $t['stand'] . ' ' . $t['name'] . ( $t['minute'] ? ' (' . $t['minute'] . ')' : '' ) ), $s['tore'] ) ) ) . '</p>';
	}
	return $html . '</div>' . ( $s['stand'] ? '<b' . ( $s['laeuft'] ? ' class="ist-live"' : '' ) . '>' . (int) $s['stand'][0] . ':' . (int) $s['stand'][1] . '</b>' : '' ) . '</li>';
}

/**
 * Der Teil, der sich während der Spiele ändert.
 */
function dct_spieltag_html( $d ) {
	$w     = $d['wir'];
	$platz = $d['platz'];
	$p     = $d['prognose'];
	$html  = '<div class="spieltag__kopf">';
	if ( $w ) {
		$html .= '<section class="spieltag__wir" aria-labelledby="s-wir"><h2 class="rubrik' . ( $w['laeuft'] ? ' ist-live' : '' ) . '" id="s-wir">' . esc_html( $w['laeuft'] ? 'Läuft gerade' : ( $w['fertig'] ? 'Abgepfiffen' : ucfirst( dct_spieltag_zeit( $w['zeit'] ) ) ) ) . '</h2>'
			. '<p class="spieltag__tafel">' . implode( '', array_map( fn( $i, $wer ) => '<span' . ( $w['daheim'] === ! $i ? ' class="ist-wir"' : '' ) . '>' . esc_html( $wer ) . ( $w['stand'] ? ' <b>' . (int) $w['stand'][ $i ] . '</b>' : '' ) . '</span> ', array( 0, 1 ), array( $w['heim'], $w['gast'] ) ) ) . '</p>';
		if ( $w['tore'] ) {
			$html .= '<ol class="live__tore">' . implode( '', array_map( fn( $t ) => '<li' . ( $t['wir'] === $w['daheim'] ? ' class="ist-wir"' : '' ) . '><b>' . esc_html( $t['stand'] ) . '</b> ' . esc_html( trim( $t['minute'] . ' ' . $t['name'] ) ) . '</li>', $w['tore'] ) ) . '</ol>';
		} elseif ( $w['laeuft'] && ! $w['gemeldet'] ) {
			$html .= '<p class="klein">Noch kein Tor gemeldet.</p>';
		}
		$html .= '</section>';
	}
	if ( $platz ) {
		$html .= '<ul class="spieltag__werte"><li><b>' . (int) $platz['platz'] . '.</b> <span>' . ( $d['laeuft'] ? 'Platz, gerade jetzt' : 'Platz' ) . '</span></li><li><b>' . (int) $platz['punkte'] . '</b> <span>' . ( 1 === $platz['punkte'] ? 'Punkt' : 'Punkte' ) . '</span></li>'
			. ( $p ? '<li' . ( $p['fest'] ? ' data-rechnet' : '' ) . '><b data-ab>' . esc_html( str_replace( array( 'unter ', 'über ' ), array( '<', '>' ), dct_hundert( $p['ab'] ) ) ) . '</b> <span>von 100 Fällen: direkter Abstieg' . ( $p['fest'] ? ', wenn es so bleibt' : '' ) . ( null !== $p['vorher'] ? '. Vor dem Spieltag waren es ' . esc_html( dct_hundert( $p['vorher'] ) ) . '.' : '' ) . '</span></li>' : '' ) . '</ul>';
	}
	$html   .= '</div><div class="spieltag__rest"><section class="spieltag__spiele" aria-labelledby="s-spiele"><h2 class="ueberschrift" id="s-spiele">' . esc_html( $d['laeuft'] ? 'So steht es' : ( $d['fertig'] ? 'Alle Ergebnisse' : ( $d['angefangen'] ? 'Der Stand der Dinge' : 'Alle Spiele' ) ) ) . '</h2>';
	$gruppen = array();
	foreach ( $d['spiele'] as $s ) {
		$gruppen[ $s['zeit'] ][] = $s;
	}
	foreach ( $gruppen as $zeit => $spiele ) {
		$html .= '<h3>' . esc_html( ( $spiele[0]['verlegt'] ? 'Verlegt: ' : '' ) . wp_date( 'l, j. F, G:i', $zeit ) . ' Uhr' ) . '</h3><ol>' . implode( '', array_map( 'dct_spieltag_spiel', $spiele ) ) . '</ol>';
	}
	$html .= '</section><section class="spieltag__tabelle" aria-labelledby="s-tabelle"><h2 class="ueberschrift" id="s-tabelle">' . ( $d['laeuft'] ? 'Die Tabelle in diesem Moment' : 'Die Tabelle' ) . '</h2>'
		. '<table class="tabelle"><thead><tr><th scope="col"><abbr title="Platz">Pl.</abbr></th><th scope="col">Verein</th><th scope="col"><abbr title="Spiele">Sp.</abbr></th><th scope="col"><abbr title="Tordifferenz">Diff.</abbr></th><th scope="col"><abbr title="Punkte">Pkt.</abbr></th></tr></thead><tbody>';
	foreach ( $d['tabelle'] as $i => $t ) {
		$diff   = $t['tore'] - $t['gegen'];
		$mehr   = $t['mehr'] ? '<i class="ist-' . ( $t['mehr'] > 0 ? 'hoch' : 'tief' ) . '"><span class="screen-reader-text">, ' . ( $t['mehr'] > 0 ? 'hoch' : 'runter' ) . ' um </span>' . abs( $t['mehr'] ) . '</i>' : '';
		$klasse = trim( ( DCT_VEREIN === $t['id'] ? 'ist-wir' : '' ) . ( in_array( $i, array( 15, 16 ), true ) && 18 === count( $d['tabelle'] ) ? ' ist-grenze' : '' ) );
		$html  .= '<tr' . ( $klasse ? ' class="' . $klasse . '"' : '' ) . '><td>' . ( $i + 1 ) . '</td><th scope="row">' . esc_html( $t['name'] ) . $mehr . '</th><td>' . (int) $t['spiele'] . '</td><td>' . ( $diff > 0 ? '+' : ( $diff < 0 ? '−' : '' ) ) . abs( $diff ) . '</td><td><b>' . (int) $t['punkte'] . '</b></td></tr>';
	}
	$html .= '</tbody></table>' . ( $d['angefangen'] ? '<p class="klein">Pfeile: Plätze gegenüber dem Stand vor dem Spieltag.</p>' : '' ) . '</section></div>';
	return $html;
}

/**
 * Was der Browser braucht: die Rechnung und die Stände, die gerade gelten.
 */
function dct_spieltag_antwort( $d, $spur = '' ) {
	$p        = dct_prognose();
	$naechste = array_filter( array_column( array_filter( $d['spiele'], fn( $s ) => ! $s['stand'] ), 'zeit' ), fn( $z ) => $z > time() );
	return array(
		'html'  => dct_spieltag_html( $d ),
		'uhr'   => $d['laeuft'] && $d['geholt'] ? 'Stand bei OpenLigaDB um ' . wp_date( 'G:i', $d['geholt'] ) . ' Uhr. Einzelne Tore kommen ein paar Minuten später an.' : '',
		'fest'  => (object) ( $d['prognose']['fest'] ?? array() ),
		'spur'  => $p['spur'] ?? '',
		'daten' => $p && $p['spur'] !== $spur ? dct_prognose_daten( $p ) : null,
		'takt'  => $d['laeuft'] ? 60 : ( $naechste ? max( 5, min( $naechste ) - time() + 5 ) : 0 ),
	);
}

/**
 * Die Seite, solange der Spieltag nah ist: für Links von Startseite und Saisonseite.
 */
function dct_spieltag_link() {
	$seite = get_page_by_path( 'spieltag' );
	$l     = $seite && 'publish' === get_post_status( $seite ) ? dct_liga() : null;
	$t     = $l ? dct_spieltag_jetzt( $l ) : null;
	if ( ! $t || $t['bis'] + 14 * HOUR_IN_SECONDS < time() ) {
		return '';
	}
	return '<a class="pfeil" href="' . esc_url( get_permalink( $seite ) ) . '">' . esc_html( $t['von'] <= time() ? $t['nr'] . '. Spieltag live' : 'Der ganze ' . $t['nr'] . '. Spieltag' ) . '</a>';
}

// Nach der Hinweisseite einhängen: Vor dem Start bekommt niemand sonst eine Antwort.
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['dct_spieltag'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur öffentliche Daten
		return;
	}
	$d = dct_spieltag( true );
	nocache_headers();
	wp_send_json( $d ? dct_spieltag_antwort( $d, sanitize_key( $_GET['spur'] ?? '' ) ) : array( 'html' => '', 'takt' => 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur öffentliche Daten
}, 20 );
