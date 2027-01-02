<?php
/**
 * Spielstand während des Spiels.
 *
 * Der Browser fragt höchstens einmal je Minute diese Website, nie OpenLigaDB. Der Server holt den Stand
 * dort höchstens alle 45 Sekunden, egal wie viele Leute gerade zuschauen.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Das Spiel, das gerade läuft: angepfiffen und noch ohne Ergebnis.
 */
function dct_live_spiel() {
	$d = dct_saison();
	foreach ( $d['spiele'] ?? array() as $s ) {
		if ( ! $s['tore'] && ! empty( $s['id'] ) && $s['zeit'] <= time() && $s['zeit'] > time() - ( $s['pokal'] ? 4 : 3 ) * HOUR_IN_SECONDS ) {
			return $s;
		}
	}
	return null;
}

/**
 * Tore und Stand aus der Antwort von OpenLigaDB. Solange nichts gemeldet ist, bleibt der Stand leer.
 * Fehlen Tore in der Liste, gilt der Halbzeitstand.
 */
function dct_live_lesen( $m, $s ) {
	$pause = null;
	foreach ( $m['matchResults'] ?? array() as $r ) {
		if ( ! isset( $r['resultTypeID'], $r['pointsTeam1'], $r['pointsTeam2'] ) ) {
			continue;
		}
		if ( 1 === (int) $r['resultTypeID'] ) {
			$pause = array( (int) $r['pointsTeam1'], (int) $r['pointsTeam2'] );
		}
	}
	$tore = array_filter( $m['goals'] ?? array(), fn( $t ) => isset( $t['scoreTeam1'], $t['scoreTeam2'] ) );
	usort( $tore, fn( $a, $b ) => $a['scoreTeam1'] + $a['scoreTeam2'] <=> $b['scoreTeam1'] + $b['scoreTeam2'] );
	$stand = array( 0, 0 );
	$liste = array();
	foreach ( $tore as $t ) {
		$neu     = array( (int) $t['scoreTeam1'], (int) $t['scoreTeam2'] );
		$heim    = $neu[0] > $stand[0];
		$minute  = (int) ( $t['matchMinute'] ?? 0 );
		// Die 47. Minute gibt es zweimal. Steht der Pausenstand fest, entscheidet er, sonst der Hinweis auf die Nachspielzeit.
		$erste   = $pause ? array_sum( $neu ) <= array_sum( $pause ) : $minute < 61 && ! empty( $t['isOvertime'] );
		$liste[] = array(
			'stand'  => $neu[0] . ':' . $neu[1],
			'wir'    => $heim === (bool) $s['heim'],
			'minute' => $minute > 90 && ! $s['pokal'] ? '90.+' . ( $minute - 90 ) : ( $erste && $minute > 45 ? '45.+' . ( $minute - 45 ) : ( $minute ? $minute . '.' : '' ) ),
			'name'   => trim( dct_schuetze( sanitize_text_field( (string) ( $t['goalGetterName'] ?? '' ) ) ) . ( ! empty( $t['isPenalty'] ) ? ' (Elfmeter)' : '' ) . ( ! empty( $t['isOwnGoal'] ) ? ' (Eigentor)' : '' ) ),
		);
		$stand   = $neu;
	}
	$ende   = dct_endstand( $m )['tore'] ?? null;
	$fertig = ! empty( $m['matchIsFinished'] ) && $ende;
	$jetzt  = $liste ? $stand : null;
	if ( $pause && ( ! $jetzt || array_sum( $pause ) > array_sum( $jetzt ) ) ) {
		$jetzt = $pause;
	}
	return array(
		'stand'  => $fertig ? $ende : $jetzt,
		'tore'   => $liste,
		'pause'  => null !== $pause,
		'fertig' => (bool) $fertig,
	);
}

/**
 * Ist gerade Halbzeitpause? Eine Minute nennt die Quelle nicht, deshalb zählt die Uhr seit dem Anstoß.
 * Ist der Pausenstand gemeldet, reicht das. Fehlt er, gilt nur die Zeit, in der sicher Pause ist.
 */
function dct_live_pause( $zeit, $l ) {
	$um = ( time() - $zeit ) / MINUTE_IN_SECONDS;
	if ( ! empty( $l['fertig'] ) || array_filter( array_column( $l['tore'] ?? array(), 'minute' ), fn( $m ) => (int) $m > 45 ) ) {
		return false;
	}
	return ! empty( $l['pause'] ) ? $um >= 45 && $um < 62 : $um >= 53 && $um < 61;
}

/**
 * Nach dieser Zeit ist das Spiel sicher aus, auch wenn die Quelle den Abpfiff noch nicht gemeldet hat.
 */
function dct_live_vorbei( $zeit, $pokal = false ) {
	return time() > $zeit + ( $pokal ? 180 : 122 ) * MINUTE_IN_SECONDS;
}

/**
 * Kommt gerade nichts Neues? Dann wurde nach dem letzten Stand weiter gefragt, aber seit fünf Minuten ohne Antwort.
 */
function dct_live_still( $l ) {
	return empty( $l['fertig'] ) && ! empty( $l['geholt'] ) && $l['geholt'] < time() - 5 * MINUTE_IN_SECONDS && ( $l['gefragt'] ?? 0 ) > $l['geholt'] + 2 * MINUTE_IN_SECONDS;
}

/**
 * Wie es um ein angepfiffenes Spiel steht. „Läuft gerade“ steht nur da, wenn wir das auch wissen.
 */
function dct_live_lage( $zeit, $l, $pokal = false ) {
	if ( ! empty( $l['fertig'] ) ) {
		return 'Abgepfiffen';
	}
	if ( dct_live_vorbei( $zeit, $pokal ) ) {
		return 'Abpfiff noch nicht gemeldet';
	}
	return dct_live_still( $l ) ? 'Zuletzt gemeldet' : ( dct_live_pause( $zeit, $l ) ? 'Halbzeit' : 'Läuft gerade' );
}

/** Minuten seit dem Anstoß, höchstens bis kurz nach dem letzten Stand. */
function dct_live_um( $l ) {
	return ( ( empty( $l['geholt'] ) ? time() : min( time(), $l['geholt'] + 90 ) ) - ( $l['zeit'] ?? 0 ) ) / MINUTE_IN_SECONDS;
}

/** Die Minute, in der ein laufendes Spiel ungefähr ist, nie vor dem letzten Tor. */
function dct_live_minute( $l, $tore ) {
	$um = dct_live_um( $l );
	return max( array_merge( array( 1, $um < 62 ? min( 45, $um ) : min( 90, $um - 17 ) ), array_map( 'abs', $tore ) ) );
}

/**
 * Der Verlauf bis zu diesem Moment, gezeichnet wie auf dem Spielzettel. Der Strich steht ungefähr da, wo das Spiel gerade ist.
 * Kommt nichts Neues, endet das Bild beim letzten Stand, den wir kennen.
 * Als Zahl steht die Minute nirgends, denn Nachspielzeit und Pause sind nie gleich lang.
 */
function dct_live_lauf( $s, $l ) {
	$um = dct_live_um( $l + $s );
	// In der Verlängerung passt das Bild nicht mehr.
	if ( empty( $l['stand'] ) || ( ! empty( $s['pokal'] ) && $um > 110 ) ) {
		return '';
	}
	$tore = array();
	foreach ( $l['tore'] as $t ) {
		$tore[] = min( 90, (int) $t['minute'] ) * ( $t['wir'] ? 1 : -1 );
	}
	// Fehlt eine Minute oder ein Tor, wäre das Bild falsch.
	if ( in_array( 0, $tore, true ) || count( $tore ) !== array_sum( $l['stand'] ) ) {
		return '';
	}
	$jetzt = empty( $l['fertig'] ) ? dct_live_minute( $l + $s, $tore ) : 93;
	return '<div class="live__lauf' . ( empty( $l['fertig'] ) ? '' : ' ist-aus' ) . '" aria-hidden="true" style="--x:' . round( $jetzt / 93, 3 ) . '"><span class="ausschlag">' . dct_ausschlag( $tore ) . '</span>'
		. '<p class="abend__achse"><span>Anpfiff</span><span style="left:' . round( 45 / 93 * 100, 1 ) . '%">Halbzeit</span><span>Abpfiff</span></p>' . ( $tore ? '<p class="live__erklaert">Über der Linie führt Gladbach, darunter der Gegner.</p>' : '' ) . '</div>';
}

/**
 * Ein Tor in einer Zeile: „1:2 Kane (63., Elfmeter)“.
 */
function dct_live_tor( $t ) {
	$name = preg_replace( '/ ?\((Elfmeter|Eigentor)\)$/', '', $t['name'], 1, $art );
	$dazu = array_filter( array( $t['minute'], $art ? trim( substr( $t['name'], strlen( $name ) ), ' ()' ) : '' ) );
	return implode( ' ', array_filter( array( $t['stand'], $name, $dazu ? '(' . implode( ', ', $dazu ) . ')' : '' ) ) );
}

/**
 * Was der Stand für die Tabelle heißt. Die übrigen Spiele zählen mit, soweit ihre Stände bekannt sind.
 */
function dct_live_platz( $s, $l, $holen = false ) {
	$liga = $s['pokal'] || empty( $l['stand'] ) ? null : dct_liga( true );
	$tag  = $liga ? dct_spieltage( $liga )[ $s['nummer'] ?? 0 ] ?? null : null;
	if ( ! $tag ) {
		return '';
	}
	$andere = dct_spieltag_live( $liga, $tag )['spiele'];
	// Laufen andere Spiele nebenher, werden auch ihre Stände geholt, wenn der Browser fragt.
	if ( $holen && array_filter( $tag['spiele'], fn( $x, $paar ) => ! in_array( DCT_VEREIN, array( $x['heim'], $x['gast'] ), true ) && dct_spieltag_offen( $x, $andere[ $paar ] ?? null ), ARRAY_FILTER_USE_BOTH ) ) {
		$andere = dct_spieltag_live( $liga, $tag, true )['spiele'];
	}
	$dazu   = array();
	foreach ( $tag['spiele'] as $paar => $x ) {
		$wir   = in_array( DCT_VEREIN, array( $x['heim'], $x['gast'] ), true );
		$stand = $wir ? $l['stand'] : ( $andere[ $paar ]['stand'] ?? null );
		if ( ! isset( $x['tore'] ) && $stand ) {
			$dazu[] = array( 'heim' => $x['heim'], 'gast' => $x['gast'], 'tore' => array_merge( array_fill( 0, $stand[0], 1 ), array_fill( 0, $stand[1], -1 ) ) );
		}
	}
	$tabelle = dct_liga_tabelle( array( 'spiele' => array_merge( $liga['spiele'], $dazu ) ) + $liga );
	$platz   = array_search( DCT_VEREIN, array_column( $tabelle, 'id' ), true );
	return false === $platz ? '' : ( empty( $l['fertig'] ) ? ( dct_live_vorbei( $s['zeit'], $s['pokal'] ) ? 'Bei diesem Stand: ' : 'Wenn es so bleibt: ' ) : 'Damit steht Gladbach auf ' ) . 'Platz ' . ( $platz + 1 ) . ' mit ' . dct_menge( $tabelle[ $platz ]['punkte'], 'Punkt', 'Punkten' );
}

/**
 * Gemerkter Stand. Mit $holen darf er neu besorgt werden, das tut nur die Abfrage aus dem Browser, nie der Aufbau einer Seite.
 */
function dct_live( $s, $holen = false ) {
	$alt = get_transient( 'dct_live' );
	$alt = is_array( $alt ) && ( $alt['id'] ?? 0 ) === $s['id'] ? $alt : null;
	if ( ! $holen || ( $alt && ( $alt['fertig'] || $alt['gefragt'] > time() - 45 ) ) ) {
		return $alt;
	}
	$neu = $alt ?? array( 'id' => $s['id'], 'stand' => null, 'tore' => array(), 'fertig' => false, 'geholt' => 0 );
	// Erst merken, dann fragen: So holt immer nur einer.
	$neu['gefragt'] = time();
	set_transient( 'dct_live', $neu, 6 * HOUR_IN_SECONDS );
	$m = dct_liga_lesen( 'getmatchdata/' . (int) $s['id'], 6 );
	if ( $m && (int) ( $m['matchID'] ?? 0 ) === $s['id'] ) {
		$neu = array_merge( $neu, dct_live_lesen( $m, $s ), array( 'geholt' => time() ) );
		set_transient( 'dct_live', $neu, 6 * HOUR_IN_SECONDS );
		if ( $neu['fertig'] ) {
			wp_schedule_single_event( time(), 'dct_saison_abruf' );
		}
	}
	return $neu;
}

/**
 * Überschrift auf dem Spielzettel, solange dort noch der Live-Stand steht.
 */
function dct_live_titel( $s, $l ) {
	$lage  = dct_live_lage( $s['zeit'], $l ?? array(), $s['pokal'] );
	$stand = empty( $l['stand'] ) && 'Halbzeit' === $lage ? array( 0, 0 ) : ( $l['stand'] ?? null );
	if ( ! $stand || ! in_array( $lage, array( 'Abgepfiffen', 'Halbzeit', 'Läuft gerade' ), true ) ) {
		return dct_live_vorbei( $s['zeit'], $s['pokal'] ) ? 'Das Ergebnis fehlt noch' : 'Gladbach spielt gerade';
	}
	list( $wir, $die ) = $s['heim'] ? $stand : array_reverse( $stand );
	if ( 'Abgepfiffen' !== $lage ) {
		$pause = 'Halbzeit' === $lage;
		if ( $wir === $die ) {
			return ( $pause ? 'Zur Pause steht es' : 'Es steht' ) . " $wir:$die";
		}
		return ( $pause ? 'Zur Pause ' : 'Gladbach ' ) . ( $wir > $die ? 'führt' : 'liegt' ) . ( $pause ? ' Gladbach' : '' ) . " $wir:$die" . ( $wir > $die ? '' : ' zurück' );
	}
	return $wir > $die ? "Gladbach gewinnt $wir:$die" : ( $wir < $die ? "Gladbach verliert $wir:$die" : "$wir:$die gegen " . $s['gegner'] );
}

/**
 * Stand und Tore als HTML.
 */
function dct_live_html( $s, $l, $holen = false ) {
	$heim = $s['heim'] ? 'Gladbach' : $s['gegner'];
	$gast = $s['heim'] ? $s['gegner'] : 'Gladbach';
	// Wurde nach dem Anpfiff gefragt und kein Tor gemeldet, steht es 0:0. Nach der Halbzeit gilt das nicht mehr: Dann fiel das Spiel vielleicht aus.
	$offen = empty( $l['stand'] ) && empty( $l['fertig'] );
	if ( $offen && ( $l['geholt'] ?? 0 ) >= ( $s['zeit'] ?? INF ) && time() < $s['zeit'] + 75 * MINUTE_IN_SECONDS ) {
		$l['stand'] = array( 0, 0 );
	}
	// Grün heißt Führung, Grau unentschieden, Schwarz Rückstand, wie überall auf der Website.
	$lage = empty( $l['stand'] ) ? 0 : ( $l['stand'][0] <=> $l['stand'][1] ) * ( $s['heim'] ? 1 : -1 );
	$wie  = dct_live_lage( $s['zeit'] ?? time(), $l ?? array(), ! empty( $s['pokal'] ) );
	$html = '<h2 class="rubrik' . ( in_array( $wie, array( 'Läuft gerade', 'Halbzeit' ), true ) ? ' ist-live' : '' ) . '">' . $wie . '</h2>'
		. '<p class="spiel__paarung">' . esc_html( $heim ) . ' ' . ( empty( $l['stand'] ) ? '<span>gegen</span>' : '<b class="live__stand ist-' . array( 'hinten', 'gleich', 'vorn' )[ $lage + 1 ] . '">' . (int) $l['stand'][0] . ':' . (int) $l['stand'][1] . '</b>' ) . ' ' . esc_html( $gast ) . '</p>';
	$html .= dct_live_lauf( $s, ( $l ?? array() ) + array( 'tore' => array() ) );
	if ( ! empty( $l['tore'] ) ) {
		$html .= '<ol class="live__tore">';
		foreach ( $l['tore'] as $t ) {
			$html .= '<li' . ( $t['wir'] ? ' class="ist-wir"' : '' ) . '><b>' . esc_html( $t['stand'] ) . '</b> ' . esc_html( trim( $t['minute'] . ' ' . $t['name'] ) ) . '</li>';
		}
		$html .= '</ol>';
	}
	$platz = dct_live_platz( $s, $l, $holen );
	$html .= $platz ? '<p class="live__platz">' . esc_html( $platz ) . '</p>' : '';
	$html .= dct_ausgang_live( $s, $l ?? array() );
	$alle  = $s['pokal'] ? '' : dct_spieltag_link();
	return $html . '<p class="klein">' . ( ! empty( $l['geholt'] ) ? ( $offen ? 'Noch kein Tor gemeldet. ' : '' ) . 'Stand bei OpenLigaDB um ' . esc_html( wp_date( 'G:i', $l['geholt'] ) . "\u{a0}Uhr" ) . '.' . ( dct_live_still( $l ) ? ' Seitdem kommt von dort nichts mehr, wir fragen weiter nach.' : '' ) : ( empty( $l['gefragt'] ) ? 'Der Spielstand wird geladen.' : 'Von OpenLigaDB ist zu diesem Spiel noch nichts gekommen.' ) ) . '</p>' . ( $alle ? "<p>$alle</p>" : '' );
}

/**
 * Hülle um den Bereich „Nächstes Spiel“. Das Skript füllt sie, sobald angepfiffen ist.
 */
function dct_live_huelle( $inhalt ) {
	$s = dct_live_spiel();
	if ( $s ) {
		return '<div data-live="' . (int) $s['zeit'] . '">' . dct_live_html( $s, dct_live( $s ) ) . '</div>';
	}
	$bald = dct_live_bald();
	return $bald ? '<div data-live="' . (int) $bald . '">' . $inhalt . '</div>' : $inhalt;
}

/**
 * Anstoß, wenn er in den nächsten sechs Stunden liegt.
 */
function dct_live_bald() {
	foreach ( dct_saison()['spiele'] ?? array() as $s ) {
		if ( ! $s['tore'] && ! empty( $s['id'] ) && $s['zeit'] > time() && $s['zeit'] < time() + 6 * HOUR_IN_SECONDS ) {
			return $s['zeit'];
		}
	}
	return 0;
}

/** So lange darf das Plugin eine fertige Seite aufheben: 20 Sekunden, solange gespielt wird, sonst höchstens bis zum nächsten Anpfiff. */
add_filter( 'dcw_speicher_dauer', function ( $sekunden ) {
	$l = dct_liga( true );
	$t = $l ? dct_spieltag_jetzt( $l ) : null;
	if ( dct_live_spiel() || ( $t && dct_spieltag_laeuft( $t ) ) ) {
		return min( 20, $sekunden );
	}
	$kommt = array_filter( array_merge( array_column( dct_saison()['spiele'] ?? array(), 'zeit' ), array_column( $t['spiele'] ?? array(), 'zeit' ) ), fn( $z ) => $z > time() );
	return $kommt ? min( $sekunden, min( $kommt ) - time() ) : $sekunden;
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ( dct_live_spiel() || dct_live_bald() ) && ( is_front_page() || is_page( 'saison' ) || ( is_singular( 'post' ) && dct_beitrag_spiel( get_queried_object() ) ) ) ) {
		wp_enqueue_script( 'dct-live', get_template_directory_uri() . '/js/live.js', array(), DCT_VERSION, array( 'strategy' => 'defer' ) );
		wp_add_inline_script( 'dct-live', 'window.dctLive=' . wp_json_encode( home_url( '/?dct_live=1' ) ) . ';', 'before' );
	}
}, 20 );

/**
 * Das letzte fertige Spiel, drei Tage lang. Steht das Ergebnis schon in der Saison, läuft hier nichts mehr. Auf einer offenen Seite
 * steht dann aber noch „Läuft gerade“, und die nächste Abfrage muss den Abpfiff nachreichen. Zurück kommt array( Spiel, Stand ) oder null.
 */
function dct_live_eben() {
	$alle = array_filter( dct_saison()['spiele'] ?? array(), fn( $s ) => $s['tore'] && ! empty( $s['id'] ) && $s['zeit'] <= time() && $s['zeit'] > time() - 3 * DAY_IN_SECONDS );
	$s    = end( $alle );
	if ( ! $s ) {
		return null;
	}
	$l = dct_live( $s );
	if ( ! $l || ! $l['fertig'] || $l['stand'] !== $s['tore'] ) {
		$lauf = is_array( $s['lauf'] ?? null ) ? $s['lauf'] : array();
		$tore = array_map( fn( $t ) => array( 'stand' => $t[5], 'wir' => $t[2] === (bool) $s['heim'], 'minute' => $t[1] && $t[0] > 45 ? '45.+' . ( $t[0] - 45 ) : ( $t[0] > 90 && ! $s['pokal'] ? '90.+' . ( $t[0] - 90 ) : $t[0] . '.' ), 'name' => trim( dct_schuetze( $t[3] ) . ( $t[4] ? ' (' . $t[4] . ')' : '' ) ) ), $lauf );
		$l    = array( 'id' => $s['id'], 'stand' => $s['tore'], 'tore' => $tore, 'fertig' => true, 'geholt' => dct_saison()['stand'], 'gefragt' => dct_saison()['stand'] );
	}
	return array( $s, $l );
}

// Nach der Hinweisseite einhängen: Vor dem Start bekommt niemand sonst eine Antwort.
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['dct_live'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur öffentliche Daten
		return;
	}
	$s = dct_live_spiel();
	$l = $s ? dct_live( $s, true ) : null;
	if ( ! $s ) {
		list( $s, $l ) = dct_live_eben() ?? array( null, null );
	}
	nocache_headers();
	wp_send_json( $s ? array( 'html' => dct_live_html( $s, $l, true ), 'titel' => dct_live_titel( $s, $l ), 'ende' => $l['fertig'] ) : array( 'html' => '', 'ende' => true ) );
}, 20 );
