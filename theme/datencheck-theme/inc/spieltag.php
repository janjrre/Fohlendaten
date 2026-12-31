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
 * Liegt das Spiel weit weg vom Haupttermin seines Spieltags?
 */
function dct_spieltag_verlegt( $s, $t ) {
	return abs( $s['zeit'] - $t['von'] ) > 3 * DAY_IN_SECONDS && ( $s['zeit'] < $t['von'] || $s['zeit'] > $t['bis'] );
}

/**
 * Der Spieltag, um den es gerade geht: der laufende, sonst der nächste ab gut vier Tagen vorher, sonst der letzte.
 * Am Tag eines Nachholspiels ist es dessen Spieltag, dann steht der Anstoß in „nachholen“.
 */
function dct_spieltag_jetzt( $l, $jetzt = null ) {
	$jetzt   = $jetzt ?? time();
	$tage    = dct_spieltage( $l );
	$letzter = null;
	$nah     = null;
	foreach ( $tage as $t ) {
		// Bis zum Mittag danach bleibt der Spieltag stehen.
		if ( $t['bis'] + 14 * HOUR_IN_SECONDS > $jetzt ) {
			$nah = $t;
			break;
		}
		$letzter = $t;
	}
	if ( ! $nah || $nah['von'] > $jetzt + 12 * HOUR_IN_SECONDS ) {
		foreach ( $tage as $t ) {
			foreach ( $t['spiele'] as $s ) {
				if ( $s['zeit'] > $jetzt - 14 * HOUR_IN_SECONDS && $s['zeit'] < $jetzt + 12 * HOUR_IN_SECONDS && dct_spieltag_verlegt( $s, $t ) ) {
					return $t + array( 'nachholen' => $s['zeit'] );
				}
			}
		}
	}
	return $nah && ( ! $letzter || $nah['von'] < $jetzt + 4.5 * DAY_IN_SECONDS ) ? $nah : $letzter;
}

/**
 * Nummer des Spieltags, auf dem als Nächstes gespielt wird. Verlegte Spiele zählen nicht, sonst bliebe die Rechnung an ihnen hängen.
 */
function dct_spieltag_offener( $l ) {
	foreach ( dct_spieltage( $l ) as $t ) {
		foreach ( $t['spiele'] as $s ) {
			if ( ! isset( $s['tore'] ) && $s['zeit'] > time() - DAY_IN_SECONDS && ! dct_spieltag_verlegt( $s, $t ) ) {
				return $t['nr'];
			}
		}
	}
	return $l['rest'][0]['tag'];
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
	$offen = array_filter( $t['spiele'], fn( $s, $paar ) => dct_spieltag_offen( $s, $alt['spiele'][ $paar ] ?? null ) || ( isset( $s['tore'] ) && empty( $alt['spiele'][ $paar ]['fertig'] ) ), ARRAY_FILTER_USE_BOTH );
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
	$l = dct_liga( true );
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

/** Die Tore eines beendeten Spiels mit Stand, Minute und Schütze, gebaut wie in dct_live_lesen(). „wir“ steht hier für das Heimteam. */
function dct_spieltag_tore( $l, $paar, $s ) {
	$namen = $l['namen'][ $paar ] ?? array();
	if ( ! isset( $s['tore'] ) || ! empty( $s['luecke'] ) ) {
		return array();
	}
	$da    = count( $namen ) === count( $s['tore'] );
	$stand = array( 0, 0 );
	$aus   = array();
	foreach ( $s['tore'] as $i => $m ) {
		++$stand[ $m > 0 ? 0 : 1 ];
		$aus[] = array( 'stand' => implode( ':', $stand ), 'wir' => $m > 0, 'minute' => $da ? $namen[ $i ][0] : min( 90, abs( $m ) ) . '.', 'name' => $da ? $namen[ $i ][1] : '' );
	}
	return $aus;
}

/** Die Minuten für den Verlauf, Heimteam positiv. Null, wenn eine Minute oder ein Tor fehlt, dann wäre das Bild falsch. */
function dct_spieltag_minuten( $s, $da ) {
	if ( isset( $s['tore'] ) ) {
		return empty( $s['luecke'] ) ? array_map( fn( $m ) => max( -90, min( 90, $m ) ), $s['tore'] ) : null;
	}
	$aus = array_map( fn( $t ) => min( 90, (int) $t['minute'] ) * ( $t['wir'] ? 1 : -1 ), $da['tore'] ?? array() );
	return empty( $da['stand'] ) || in_array( 0, $aus, true ) || count( $aus ) !== array_sum( $da['stand'] ) ? null : $aus;
}

/** Heimsieg, Remis und Auswärtssieg in ganzen Prozent für jedes Spiel, das noch kommt. Zusammen sind es immer 100. */
function dct_spieltag_chancen() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_prognose()['rest'] ?? array() as $r ) {
			$c    = dct_spiel_chancen( $r[3], $r[4] );
			$heim = (int) round( 100 * $c[0] );
			$gast = (int) round( 100 * $c[2] );
			$aus[ $r[0] . '-' . $r[1] ] = array( $heim, 100 - $heim - $gast, $gast );
		}
	}
	return $aus;
}

/** Ein Spiel mit allem, was die Seite dazu zeigt. $live aus dct_spieltag_live(), $werte: was jeder Ausgang für Gladbach hieß. */
function dct_spieltag_eintrag( $l, $t, $paar, $live = array(), $werte = null ) {
	$s      = $t['spiele'][ $paar ];
	$live  += array( 'spiele' => array(), 'geholt' => 0, 'gefragt' => 0 );
	$da     = $live['spiele'][ $paar ] ?? null;
	$fertig = isset( $s['tore'] ) || ! empty( $da['fertig'] );
	$stand  = isset( $s['tore'] ) ? dct_liga_stand( $s, DCT_ABPFIFF ) : ( $da['stand'] ?? null );
	$laeuft = ! $fertig && dct_spieltag_offen( $s, $da );
	// Ohne Meldung gilt 0:0 nur, wenn seit dem Anpfiff gefragt wurde und die Halbzeit noch nicht lange vorbei ist. Sonst fiel das Spiel vielleicht aus.
	$null = $laeuft && ! $stand && $live['geholt'] >= $s['zeit'] && time() < $s['zeit'] + 75 * MINUTE_IN_SECONDS;
	return array(
		'paar'     => $paar,
		'nr'       => $t['nr'],
		'zeit'     => $s['zeit'],
		'heim'     => $l['vereine'][ $s['heim'] ] ?? '',
		'gast'     => $l['vereine'][ $s['gast'] ] ?? '',
		'wir'      => DCT_VEREIN === $s['heim'] || DCT_VEREIN === $s['gast'],
		'daheim'   => DCT_VEREIN === $s['heim'],
		'stand'    => $null ? array( 0, 0 ) : $stand,
		'gemeldet' => (bool) $stand,
		'tore'     => empty( $da['tore'] ) ? dct_spieltag_tore( $l, $paar, $s ) : $da['tore'],
		'lauf'     => $null ? array() : dct_spieltag_minuten( $s, $da ),
		'chancen'  => $fertig || $s['zeit'] <= time() ? null : dct_spieltag_chancen()[ $paar ] ?? null,
		'pause'    => ! empty( $da['pause'] ),
		'geholt'   => $live['geholt'],
		'gefragt'  => $live['gefragt'],
		'laeuft'   => $laeuft,
		'fertig'   => $fertig,
		'verlegt'  => dct_spieltag_verlegt( $s, $t ),
		'werte'    => $werte,
	);
}

/**
 * Alles für die Seite: Spiele mit Stand, Tabelle vorher und jetzt, Prognose.
 */
function dct_spieltag( $holen = false ) {
	$l = dct_liga( true );
	$t = $l ? dct_spieltag_jetzt( $l ) : null;
	if ( ! $t ) {
		return null;
	}
	$live  = dct_spieltag_live( $l, $t, $holen );
	$werte = get_option( 'dct_spieltag_werte' );
	$werte = is_array( $werte ) && $werte['jahr'] === $l['jahr'] ? $werte['tage'][ $t['nr'] ] ?? array() : array();
	$aus   = array( 'nr' => $t['nr'], 'von' => $t['von'], 'bis' => $t['bis'], 'geholt' => $live['geholt'], 'gefragt' => $live['gefragt'], 'spiele' => array(), 'laeuft' => false, 'fertig' => true, 'angefangen' => false, 'wir' => null );
	$dazu  = array();
	foreach ( $t['spiele'] as $paar => $s ) {
		$spiel  = dct_spieltag_eintrag( $l, $t, $paar, $live, $werte[ $paar ] ?? null );
		$laeuft = $spiel['laeuft'];
		$fertig = $spiel['fertig'];
		if ( $spiel['stand'] && ! isset( $s['tore'] ) ) {
			$dazu[ $paar ] = array( 'heim' => $s['heim'], 'gast' => $s['gast'], 'zeit' => $s['zeit'], 'tag' => $s['tag'], 'tore' => array_merge( array_fill( 0, $spiel['stand'][0], 1 ), array_fill( 0, $spiel['stand'][1], -1 ) ) );
		}
		$aus['spiele'][]    = $spiel;
		$aus['laeuft']      = $aus['laeuft'] || $laeuft;
		$aus['fertig']      = $aus['fertig'] && ( $fertig || $spiel['verlegt'] );
		$aus['angefangen']  = $aus['angefangen'] || $spiel['stand'];
		$aus['wir']         = $spiel['wir'] ? $spiel : $aus['wir'];
	}
	$aus['weiter']  = array_values( array_filter( dct_spieltage( $l ), fn( $x ) => $x['nr'] > $t['nr'] && $x['von'] > time() ) )[0] ?? null;
	$vorher         = dct_liga_tabelle( array( 'spiele' => array_filter( $l['spiele'], fn( $s ) => $s['tag'] !== $t['nr'] ) ) + $l );
	$jetzt          = dct_liga_tabelle( array( 'spiele' => array_merge( $l['spiele'], array_values( $dazu ) ) ) + $l );
	$plaetze        = array_flip( array_column( $vorher, 'id' ) );
	$aus['tabelle'] = array_map( fn( $z, $i ) => $z + array( 'mehr' => $aus['angefangen'] && array_sum( array_column( $vorher, 'spiele' ) ) ? $plaetze[ $z['id'] ] - $i : 0 ), $jetzt, array_keys( $jetzt ) );
	$platz          = array_search( DCT_VEREIN, array_column( $jetzt, 'id' ), true );
	$gespielt       = array_sum( array_column( $jetzt, 'spiele' ) );
	$aus['tabelle'] = $gespielt ? $aus['tabelle'] : array();
	$aus['platz']   = false === $platz || ! $gespielt ? null : $aus['tabelle'][ $platz ] + array( 'platz' => $platz + 1 );

	$p               = dct_prognose();
	$aus['prognose'] = null;
	if ( $p ) {
		$fest = array();
		// Ist ein Ergebnis schon da und die neue Rechnung noch nicht, zählt es wie ein laufender Stand.
		$neu = $p['gespielt'] < count( $l['spiele'] ) ? array_column( array_map( fn( $s ) => array( $s['heim'] . '-' . $s['gast'], $s ), $l['spiele'] ), 1, 0 ) : array();
		foreach ( $p['rest'] as $i => $r ) {
			$s = $dazu[ $r[0] . '-' . $r[1] ] ?? $neu[ $r[0] . '-' . $r[1] ] ?? null;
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
	return $wie . ', ' . wp_date( 'G:i', $zeit ) . "\u{a0}Uhr";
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

/** Der Verlauf eines Spiels in einer Zeile: Über der Linie führte das Heimteam, darunter die Gäste. Während des Spiels endet er bei der Minute, in der es ungefähr ist. */
function dct_spieltag_lauf( $s ) {
	if ( null === ( $s['lauf'] ?? null ) || ! $s['stand'] || $s['wir'] ) {
		return '';
	}
	$x = $s['laeuft'] ? round( dct_live_minute( $s, $s['lauf'] ) / 93, 3 ) : 1;
	return '<span class="ausschlag" aria-hidden="true"' . ( $x < 1 ? ' style="--x:' . $x . '"' : '' ) . '>' . dct_ausschlag( $s['lauf'] ) . '</span>';
}

/** Vor dem Anpfiff: wie wahrscheinlich Heimsieg, Remis und Auswärtssieg sind. */
function dct_spieltag_chance( $s ) {
	if ( ! $s['chancen'] || $s['wir'] ) {
		return '';
	}
	$html = '';
	foreach ( array( 'heim' => 'Sieg ' . $s['heim'], 'remis' => 'Remis', 'gast' => 'Sieg ' . $s['gast'] ) as $k => $wort ) {
		$w     = array_shift( $s['chancen'] );
		$html .= '<li class="ist-' . $k . '" style="flex-grow:' . $w . '"><span class="screen-reader-text">' . esc_html( $wort ) . ' </span>' . $w . '<span class="screen-reader-text"> Prozent</span></li>';
	}
	return '<ul class="spieltag__chance">' . $html . '</ul>';
}

function dct_spieltag_spiel( $s ) {
	$w      = dct_spieltag_wirkung( $s );
	$bild   = $s['stand'] || $s['laeuft'] ? dct_spieltag_lauf( $s ) : dct_spieltag_chance( $s );
	$zettel = $s['wir'] ? dct_zettel_link( (int) ( $s['nr'] ?? 0 ), $s['fertig'] ) : array( '', '' );
	$klasse = trim( ( $s['wir'] ? 'ist-wir' : '' ) . ( $bild && ! $s['stand'] ? ' ist-offen' : '' ) );
	$html   = '<li' . ( $klasse ? ' class="' . $klasse . '"' : '' ) . ' data-paar="' . esc_attr( $s['paar'] ) . '" data-stand="' . esc_attr( $s['stand'] ? implode( ':', $s['stand'] ) : '' ) . '"><p>' . esc_html( $s['heim'] . ' – ' . $s['gast'] ) . '</p>';
	if ( $s['stand'] ) {
		$html .= '<b' . ( $s['laeuft'] && ! dct_live_still( $s ) && ! dct_live_vorbei( $s['zeit'] ) ? ' class="ist-live"' : '' ) . '>' . (int) $s['stand'][0] . ':' . (int) $s['stand'][1] . '</b>';
	} else {
		$html .= $s['laeuft'] ? '<b class="ist-live"><span aria-hidden="true">–:–</span><span class="screen-reader-text">noch nichts gemeldet</span></b>' : '';
	}
	$text = '';
	if ( ! $s['stand'] && ! $s['laeuft'] && $s['zeit'] < time() ) {
		$text = '<p class="klein">Noch kein Ergebnis gemeldet</p>';
	} elseif ( $w && 'egal' !== $w[0] ) {
		$text = '<p class="spieltag__wirkung ist-' . $w[0] . '">' . esc_html( $w[1] ) . '</p>';
	}
	if ( $zettel[0] ) {
		$text .= '<p class="klein"><a href="' . esc_url( $zettel[0] ) . '">' . esc_html( $s['fertig'] ? 'Zum Spielzettel' : ( $s['laeuft'] ? 'Zur Seite zum Spiel' : 'Chancen, Form und Vergleich' ) ) . '</a></p>';
	} elseif ( $s['tore'] && $s['stand'] && ! $s['wir'] ) {
		$text .= '<p class="klein">' . implode( ' ', array_map( fn( $t, $i ) => '<span>' . esc_html( dct_live_tor( $t ) . ( $i < count( $s['tore'] ) - 1 ? ',' : '' ) ) . '</span>', $s['tore'], array_keys( $s['tore'] ) ) ) . '</p>';
	}
	return $html . $bild . ( $text ? '<div>' . $text . '</div>' : '' ) . '</li>';
}

/**
 * Der Teil, der sich während der Spiele ändert.
 */
function dct_spieltag_html( $d ) {
	$w     = $d['wir'];
	$platz = $d['platz'];
	$p     = $d['prognose'];
	$jetzt = $d['laeuft'] && ! dct_live_still( $d );
	$html  = '<div class="spieltag__kopf">';
	if ( $w ) {
		$wie   = $w['laeuft'] ? dct_live_lage( $w['zeit'], $w ) : ( $w['fertig'] && $w['zeit'] > time() - DAY_IN_SECONDS ? 'Abgepfiffen' : ( ! empty( $d['kommt'] ) && empty( $d['offen'] ) ? 'Gladbachs Spiel' : '' ) ); // Bei den kommenden steht der Termin schon im Satz darüber.
		$html .= '<section class="spieltag__wir" aria-labelledby="s-wir"><h2 class="rubrik' . ( in_array( $wie, array( 'Läuft gerade', 'Halbzeit' ), true ) ? ' ist-live' : '' ) . '" id="s-wir">' . esc_html( $wie ? $wie : ( empty( $d['offen'] ) ? ucfirst( dct_spieltag_zeit( $w['zeit'] ) ) : 'Um den ' . wp_date( 'j. F', $w['zeit'] ) ) ) . '</h2>'
			. '<p class="spieltag__tafel">' . implode( '', array_map( fn( $i, $wer ) => '<span' . ( $w['daheim'] === ! $i ? ' class="ist-wir"' : '' ) . '>' . esc_html( $wer ) . ( $w['stand'] ? ' <b>' . (int) $w['stand'][ $i ] . '</b>' : '' ) . '</span> ', array( 0, 1 ), array( $w['heim'], $w['gast'] ) ) ) . '</p>';
		$html .= $w['laeuft'] || $w['fertig'] ? dct_live_lauf( $w, array( 'tore' => array_map( fn( $t ) => array( 'wir' => $t['wir'] === $w['daheim'] ) + $t, $w['tore'] ) ) + $w ) : '';
		if ( $w['tore'] ) {
			$html .= '<ol class="live__tore">' . implode( '', array_map( fn( $t ) => '<li' . ( $t['wir'] === $w['daheim'] ? ' class="ist-wir"' : '' ) . '><b>' . esc_html( $t['stand'] ) . '</b> ' . esc_html( trim( $t['minute'] . ' ' . $t['name'] ) ) . '</li>', $w['tore'] ) ) . '</ol>';
		} elseif ( $w['laeuft'] && ! $w['gemeldet'] ) {
			$html .= '<p class="klein">Noch ' . ( $w['stand'] ? 'kein Tor' : 'nichts' ) . ' gemeldet.</p>';
		}
		$html .= '</section>';
	}
	if ( ! empty( $d['kommt'] ) ) {
		$html .= $w && $w['chancen'] ? '<section class="spieltag__wette" aria-labelledby="s-chancen"><h2 class="rubrik" id="s-chancen">Gladbachs Chancen in Prozent</h2>' . dct_chancen_html( $w['daheim'] ? $w['chancen'] : array_reverse( $w['chancen'] ) ) . dct_spieltag_lage( $d ) . '</section>' : '';
	} elseif ( $platz || $p ) {
		$html .= '<ul class="spieltag__werte">' . ( $platz ? '<li><b>' . (int) $platz['platz'] . '.</b> <span>' . ( $jetzt ? 'Platz, gerade jetzt' : ( empty( $d['alt'] ) ? 'Platz' : 'Platz danach' ) ) . '</span></li><li><b>' . (int) $platz['punkte'] . '</b> <span>' . ( 1 === $platz['punkte'] ? 'Punkt' : 'Punkte' ) . '</span></li>' : '' )
			. ( $p ? '<li' . ( $p['fest'] ? ' data-rechnet' : '' ) . '><b><i data-ab>' . esc_html( str_replace( array( 'unter ', 'über ' ), array( '<', '>' ), dct_hundert( $p['ab'] ) ) ) . "</i>\u{a0}%</b> <span>direkter Abstieg" . ( $p['fest'] ? ', wenn es so bleibt' : '' ) . ( null !== $p['vorher'] ? ', vorher ' . esc_html( dct_hundert( $p['vorher'] ) ) : '' ) . '</span></li>' : '' ) . '</ul>';
	}
	list( $titel, $unter ) = dct_spieltag_worte( $d, $jetzt );
	$html   .= '</div><div class="spieltag__rest"><section class="spieltag__spiele" aria-labelledby="s-spiele"><h2 class="ueberschrift" id="s-spiele">' . esc_html( $titel ) . '</h2>' . ( $unter ? '<p class="unterzeile">' . esc_html( $unter ) . '</p>' : '' );
	$gruppen = array();
	foreach ( $d['spiele'] as $s ) {
		$gruppen[ $s['zeit'] ][] = $s;
	}
	foreach ( $gruppen as $zeit => $spiele ) {
		$sender = ! empty( $d['offen'] ) || $spiele[0]['verlegt'] || $zeit < time() - 2 * HOUR_IN_SECONDS ? '' : dct_fernsehen_gruppe( $zeit, $d['spiele'] );
		$html .= '<h3>' . esc_html( empty( $d['offen'] ) ? ( $spiele[0]['verlegt'] ? 'Verlegt: ' : '' ) . wp_date( 'l, j. F, G:i', $zeit ) . "\u{a0}Uhr" : 'Um den ' . wp_date( 'j. F', $zeit ) ) . ( $sender ? ' <small>' . esc_html( $sender ) . '</small>' : '' ) . '</h3><ol>' . implode( '', array_map( 'dct_spieltag_spiel', $spiele ) ) . '</ol>';
	}
	if ( ! $d['tabelle'] ) {
		return $html . '</section></div>';
	}
	$html .= '</section><section class="spieltag__tabelle" aria-labelledby="s-tabelle"><h2 class="ueberschrift" id="s-tabelle">' . ( $jetzt ? 'Die Tabelle in diesem Moment' : ( empty( $d['alt'] ) ? ( empty( $d['kommt'] ) ? 'Die Tabelle' : 'Die Tabelle heute' ) : 'Die Tabelle danach' ) ) . '</h2>'
		. '<div class="rolle"><table class="tabelle"><thead><tr><th scope="col"><abbr title="Platz" aria-hidden="true">Pl.</abbr><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col"><abbr title="Spiele" aria-hidden="true">Sp.</abbr><span class="screen-reader-text">Spiele</span></th><th scope="col"><abbr title="Tordifferenz" aria-hidden="true">Diff.</abbr><span class="screen-reader-text">Tordifferenz</span></th><th scope="col"><abbr title="Punkte" aria-hidden="true">Pkt.</abbr><span class="screen-reader-text">Punkte</span></th></tr></thead><tbody>';
	foreach ( $d['tabelle'] as $i => $t ) {
		$diff   = $t['tore'] - $t['gegen'];
		$mehr   = $t['mehr'] ? '<i class="ist-' . ( $t['mehr'] > 0 ? 'hoch' : 'tief' ) . '"><span class="screen-reader-text">, ' . ( $t['mehr'] > 0 ? 'hoch' : 'runter' ) . ' um </span>' . abs( $t['mehr'] ) . '</i>' : '';
		$klasse = trim( ( DCT_VEREIN === $t['id'] ? 'ist-wir' : '' ) . ( in_array( $i, array( 15, 16 ), true ) && 18 === count( $d['tabelle'] ) ? ' ist-grenze' : '' ) );
		$html  .= '<tr' . ( $klasse ? ' class="' . $klasse . '"' : '' ) . '><td>' . ( $i + 1 ) . '</td><th scope="row">' . esc_html( $t['name'] ) . $mehr . '</th><td>' . (int) $t['spiele'] . '</td><td>' . ( $diff > 0 ? '+' : ( $diff < 0 ? '−' : '' ) ) . abs( $diff ) . '</td><td><b>' . (int) $t['punkte'] . '</b></td></tr>';
	}
	$html .= '</tbody></table></div>' . ( $d['angefangen'] ? '<p class="klein">Pfeile: Plätze gegenüber dem Stand vor dem Spieltag.</p>' : '' ) . '</section></div>';
	return $html;
}

/**
 * Von wann die Stände sind, solange gespielt wird.
 */
function dct_spieltag_uhr( $d ) {
	if ( ! $d['laeuft'] ) {
		return '';
	}
	$erster = min( array_column( array_filter( $d['spiele'], fn( $s ) => $s['laeuft'] ), 'zeit' ) );
	if ( $d['geholt'] < $erster ) {
		return 'Von OpenLigaDB ist zu den laufenden Spielen noch nichts gekommen.';
	}
	$wann = wp_date( 'G:i', $d['geholt'] ) . "\u{a0}Uhr";
	if ( $d['geholt'] < time() - 5 * MINUTE_IN_SECONDS ) {
		return "Letzter Stand von OpenLigaDB: $wann. Seitdem kommt von dort nichts mehr, wir fragen weiter nach.";
	}
	return "Stand bei OpenLigaDB um $wann. Einzelne Tore kommen ein paar Minuten später an.";
}

/**
 * Was der Browser braucht: die Rechnung und die Stände, die gerade gelten.
 */
function dct_spieltag_antwort( $d, $spur = '' ) {
	$p        = dct_prognose();
	$naechste = array_filter( array_column( array_filter( $d['spiele'], fn( $s ) => ! $s['stand'] ), 'zeit' ), fn( $z ) => $z > time() );
	return array(
		'html'  => dct_spieltag_html( $d ),
		'uhr'   => dct_spieltag_uhr( $d ),
		'fest'  => (object) ( $d['prognose']['fest'] ?? array() ),
		'spur'  => $p['spur'] ?? '',
		'daten' => $p && $p['spur'] !== $spur ? dct_prognose_daten( $p ) : null,
		'takt'  => $d['laeuft'] ? 60 : ( $naechste ? max( 5, min( $naechste ) - time() + 5 ) : 0 ),
	);
}

/**
 * Wird gerade gespielt? Nur dann steht irgendwo „live“. Nach dem Abpfiff und wenn nichts Neues kommt, steht es nicht mehr da.
 */
function dct_spieltag_laeuft( $t ) {
	$da = get_option( 'dct_spieltag' );
	$da = is_array( $da ) && ( $t['nr'] ?? 0 ) === $da['tag'] ? $da : array( 'spiele' => array() );
	return ! dct_live_still( $da ) && array_filter( $t['spiele'] ?? array(), fn( $s, $paar ) => ! isset( $s['tore'] ) && empty( $da['spiele'][ $paar ]['fertig'] ) && $s['zeit'] <= time() && ! dct_live_vorbei( $s['zeit'] ), ARRAY_FILTER_USE_BOTH );
}

/**
 * Der Knopf in der Kopfzeile, solange Spiele laufen.
 */
function dct_kopf_live() {
	$seite = is_page( 'spieltag' ) && ! dct_spieltag_gewaehlt() ? null : get_page_by_path( 'spieltag' );
	$l     = $seite && 'publish' === get_post_status( $seite ) ? dct_liga( true ) : null;
	return $l && dct_spieltag_laeuft( dct_spieltag_jetzt( $l ) ) ? '<a class="kopf__live ist-live" href="' . esc_url( get_permalink( $seite ) ) . '">Live</a>' : '';
}

/**
 * Die Seite, solange der Spieltag nah ist: für Links von Startseite und Saisonseite.
 */
function dct_spieltag_link() {
	$seite = get_page_by_path( 'spieltag' );
	$l     = $seite && 'publish' === get_post_status( $seite ) ? dct_liga( true ) : null;
	$t     = $l ? dct_spieltag_jetzt( $l ) : null;
	if ( ! $t || ( empty( $t['nachholen'] ) && $t['bis'] + 14 * HOUR_IN_SECONDS < time() ) ) {
		return '';
	}
	return '<a class="pfeil" href="' . esc_url( get_permalink( $seite ) ) . '">' . esc_html( dct_spieltag_laeuft( $t ) ? $t['nr'] . '. Spieltag live' : 'Der ganze ' . $t['nr'] . '. Spieltag' ) . '</a>';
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
