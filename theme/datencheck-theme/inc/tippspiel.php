<?php
/**
 * Tippspiel: jedes Gladbach-Spiel bis zum Anpfiff tippen und sich mit der Rechnung vergleichen.
 *
 * Die Tipps stehen nur im Browser (js/tipp.js, js/tippspiel.js), hier kommt davon nichts an. Der Server liefert Spielplan,
 * Ergebnisse und den Tipp der Rechnung. Den hält er mit dem Anpfiff fest, damit sie nicht hinterher schlauer ist.
 */
defined( 'ABSPATH' ) || exit;

/** Die erste Spielzeit mit Tippspiel. Danach richten sich die Nummern der Spiele. */
const DCT_TIPP_AB = 2026;
/** Punkte für das genaue Ergebnis, für die Tordifferenz und für den Ausgang. js/tipp.js zählt genauso. */
const DCT_TIPP_PUNKTE = array( 4, 3, 2 );

/**
 * Punkte für einen Tipp. Beim Remis stimmt die Differenz immer, sie bringt deshalb nichts extra.
 */
function dct_tipp_punkte( $tipp, $ende ) {
	if ( $tipp === $ende ) {
		return DCT_TIPP_PUNKTE[0];
	}
	if ( ( $tipp[0] <=> $tipp[1] ) !== ( $ende[0] <=> $ende[1] ) ) {
		return 0;
	}
	return $tipp[0] !== $tipp[1] && $tipp[0] - $tipp[1] === $ende[0] - $ende[1] ? DCT_TIPP_PUNKTE[1] : DCT_TIPP_PUNKTE[2];
}

/**
 * Das Ergebnis, das bei diesen erwarteten Toren im Schnitt die meisten Punkte bringt. Das wahrscheinlichste wäre fast immer ein 1:1.
 */
function dct_tipp_rechnung( $heim, $gast ) {
	$h     = dct_tore_verteilt( $heim );
	$g     = dct_tore_verteilt( $gast );
	$beste = array( -1, null );
	for ( $x = 0; $x < 7; $x++ ) {
		for ( $y = 0; $y < 7; $y++ ) {
			$wert = 0;
			foreach ( $h as $i => $p ) {
				foreach ( $g as $j => $q ) {
					$wert += $p * $q * dct_tipp_punkte( array( $x, $y ), array( $i, $j ) );
				}
			}
			if ( $wert > $beste[0] + 1e-9 ) {
				$beste = array( $wert, array( $x, $y ) );
			}
		}
	}
	return $beste[1];
}

/** Die Seite „Tippspiel“, null, solange sie nicht veröffentlicht ist. */
function dct_tipp_seite() {
	$seite = get_page_by_path( 'tippspiel' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/* ---------- Spielplan, Ergebnisse und der Tipp der Rechnung ---------- */

/**
 * Feste Nummer eines Spiels, auch wenn es verlegt wird: hundert je Spielzeit, dazu der Spieltag, im Pokal 50 plus die Runde.
 */
function dct_tipp_nr( $s, $jahr ) {
	return $s['nummer'] > 0 && $jahr >= DCT_TIPP_AB ? ( $jahr - DCT_TIPP_AB ) * 100 + ( $s['pokal'] ? 50 : 0 ) + $s['nummer'] : 0;
}

/** Die Nummer so, wie sie im Browser steht: drei Zeichen. */
function dct_tipp_kurz( $nr ) {
	return str_pad( base_convert( (string) $nr, 10, 36 ), 3, '0', STR_PAD_LEFT );
}

/**
 * Was für den Tipp zählt. Ein Elfmeterschießen gehört nicht dazu, dann gilt der Stand nach 120 Minuten. Fehlt er in der Quelle: null.
 */
function dct_tipp_ende( $s ) {
	if ( ! $s['tore'] || 'n. E.' !== ( $s['zusatz'] ?? '' ) ) {
		return $s['tore'];
	}
	if ( ! is_array( $s['lauf'] ?? null ) ) {
		return null;
	}
	return $s['lauf'] ? array_map( 'intval', explode( ':', end( $s['lauf'] )[5] ) ) : array( 0, 0 );
}

/**
 * Was die Rechnung für ein offenes Ligaspiel tippt, null ohne Prognose und im Pokal.
 */
function dct_tipp_der_rechnung( $s ) {
	foreach ( $s['pokal'] ? array() : ( dct_prognose()['rest'] ?? array() ) as $r ) {
		if ( ( $s['heim'] ? DCT_VEREIN : $s['gegner_id'] ) === $r[0] && ( $s['heim'] ? $s['gegner_id'] : DCT_VEREIN ) === $r[1] ) {
			return dct_tipp_rechnung( $r[3], $r[4] );
		}
	}
	return null;
}

/**
 * Alle Spiele, die man tippen kann oder konnte, nach Nummer. Mit $neu rechnet die Rechnung ihre Tipps für offene Spiele neu.
 *
 * Nach dem Anpfiff bleibt der gespeicherte Tipp stehen. Spiele, die schon vor dem Start des Tippspiels liefen, fehlen.
 */
function dct_tipp_spiele( $neu = false ) {
	$alle = get_option( 'dct_tipps' );
	$alle = is_array( $alle ) ? $alle : array();
	$d    = dct_saison();
	if ( ! $d ) {
		return $alle;
	}
	$da = array();
	foreach ( $d['spiele'] as $s ) {
		$nr = dct_tipp_nr( $s, $d['jahr'] );
		if ( ! $nr || ( ! isset( $alle[ $nr ] ) && ( $s['tore'] || $s['zeit'] <= time() ) ) ) {
			continue;
		}
		$alt       = $alle[ $nr ]['rechnung'] ?? null;
		$da[ $nr ] = array(
			'zeit'     => $s['zeit'],
			'heim'     => (bool) $s['heim'],
			'gegner'   => $s['gegner'],
			'pokal'    => (bool) $s['pokal'],
			'runde'    => $s['runde'],
			'tore'     => dct_tipp_ende( $s ),
			'zusatz'   => $s['zusatz'] ?? '',
			'rechnung' => ! $s['tore'] && $s['zeit'] > time() && ( $neu || ! $alt ) ? ( dct_tipp_der_rechnung( $s ) ?? $alt ) : $alt,
		);
	}
	// Ist ein Spiel dieser Saison aus dem Plan verschwunden, bleibt es nur, wenn es ein Ergebnis hat.
	$von  = ( $d['jahr'] - DCT_TIPP_AB ) * 100;
	$alle = $da + array_filter( $alle, fn( $s, $nr ) => $s['tore'] || $nr < $von || $nr >= $von + 100, ARRAY_FILTER_USE_BOTH );
	uasort( $alle, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	return $alle;
}

/**
 * Hält Spielplan, Ergebnisse und Tipps der Rechnung fest. Läuft nach der Prognose, also auch nach jedem Ergebnis der Liga.
 */
function dct_tipp_sichern() {
	$alle = dct_tipp_spiele( true );
	if ( $alle && get_option( 'dct_tipps' ) !== $alle ) {
		update_option( 'dct_tipps', $alle, false );
	}
}
add_action( 'dct_saison_abruf', 'dct_tipp_sichern', 47, 0 );

/* ---------- Für die Seite ---------- */

/**
 * „Die letzten drei Heimspiele gegen Bayern endeten 0:3, 0:1 und 1:2.“ Das jüngste zuerst, das Heimteam vorn wie auf der Tafel.
 */
function dct_tipp_zuletzt( $s ) {
	$name = dct_archiv_verein( $s['gegner'] );
	$dort = '' === $name ? array() : array_values( array_filter( dct_alle_spiele(), fn( $x ) => (bool) $x['heim'] === $s['heim'] && dct_gegner_heute( $x['gegner'] ) === dct_gegner_heute( $name ) ) );
	$dort = array_map( fn( $x ) => $s['heim'] ? $x['tore'] . ':' . $x['gegen'] : $x['gegen'] . ':' . $x['tore'], array_reverse( array_slice( $dort, -3 ) ) );
	$wo   = $s['heim'] ? 'gegen ' . dct_gegner_den( $s['gegner'] ) : ( 'HSV' === $s['gegner'] ? 'beim HSV' : 'bei ' . $s['gegner'] );
	$was  = $s['heim'] ? 'Ligaheimspiel' : 'Ligaspiel';
	if ( ! $dort ) {
		return "Ein $was $wo gab es noch nie.";
	}
	$letztes = array_pop( $dort );
	return $dort ? 'Die letzten ' . dct_zahlwort( count( $dort ) + 1 ) . " {$was}e $wo endeten " . implode( ', ', $dort ) . " und $letztes." : "Das einzige $was $wo endete $letztes.";
}

/**
 * Ein Spiel, wie es js/tippspiel.js braucht.
 */
function dct_tipp_zeile( $nr, $s, $offen ) {
	$tag   = (int) $nr % 100;
	$fest  = $s['tore'] || $s['pokal'] || ! in_array( $tag, $offen, true );
	$vor   = ! $s['tore'] && $s['zeit'] > time();
	$runde = $s['pokal'] ? 'DFB-Pokal, ' . $s['runde'] : $s['runde'];
	return array(
		'nr'       => $nr,
		'zeit'     => $s['zeit'],
		'heim'     => $s['heim'] ? 1 : 0,
		'gegner'   => $s['gegner'],
		'den'      => dct_gegner_den( $s['gegner'] ),
		'runde'    => $runde,
		'wann'     => $runde . ', ' . ( $fest ? wp_date( 'l, j. F, G:i', $s['zeit'] ) . "\u{a0}Uhr" : 'um den ' . wp_date( 'j. F', $s['zeit'] ) ) . ', ' . dct_spielort( $s ),
		'tag'      => wp_date( 'j.n.', $s['zeit'] ),
		'fest'     => $fest ? 1 : 0,
		'pokal'    => $s['pokal'] ? 1 : 0,
		'tore'     => $s['tore'],
		'zusatz'   => $s['zusatz'] ?? '',
		'rechnung' => $s['rechnung'],
		'zettel'   => dct_zettel_url( $s, DCT_TIPP_AB + intdiv( $nr, 100 ) ),
		'zuletzt'  => $vor && ! $s['pokal'] ? dct_tipp_zuletzt( $s ) : '',
	);
}

/** Alle Spiele für die Seite, das älteste zuerst. */
function dct_tipp_daten() {
	static $zeilen = null;
	if ( null === $zeilen ) {
		$offen  = dct_liga()['offen'] ?? array();
		$zeilen = array();
		foreach ( dct_tipp_spiele() as $nr => $s ) {
			$zeilen[] = dct_tipp_zeile( $nr, $s, $offen );
		}
	}
	return $zeilen;
}

/** Das nächste Spiel, das noch nicht angepfiffen ist. */
function dct_tipp_naechstes( $daten ) {
	return array_values( array_filter( $daten, fn( $s ) => ! $s['tore'] && $s['zeit'] > time() ) )[0] ?? null;
}

/** Was werkzeuge/tippprobe.php über frühere Spielzeiten herausgefunden hat. */
function dct_tipp_probe() {
	return wp_json_file_decode( get_template_directory() . '/daten/tipp-probe.json', array( 'associative' => true ) );
}

/**
 * „Tipp das Ergebnis“ beim nächsten Spiel. Wer schon getippt hat, sieht dort seinen Tipp und nach dem Abpfiff die Punkte (js/tipp.js).
 */
function dct_tipp_link( $zeit ) {
	$seite = dct_tipp_seite();
	foreach ( $seite ? dct_tipp_spiele() : array() as $nr => $s ) {
		if ( $s['zeit'] === $zeit ) {
			$vor = ! $s['tore'] && $zeit > time();
			wp_enqueue_script( 'dct-tipp' );
			return '<p data-tipp="' . (int) $nr . '" data-zeit="' . (int) $zeit . '"' . ( $s['tore'] ? ' data-ende="' . esc_attr( implode( ':', $s['tore'] ) ) . '"' : '' ) . ( $vor ? '' : ' hidden' ) . '><a class="pfeil" href="' . esc_url( get_permalink( $seite ) . ( $vor ? '#spiel-' . (int) $nr : '' ) ) . '">Tipp das Ergebnis</a></p>';
		}
	}
	return '';
}

/**
 * Kachel zum Stöbern: die Anzeigetafel mit einem Tipp.
 */
function dct_tipp_kachel() {
	return '<rect class="ist-weiss" x="0" y="1" width="110" height="43"/><rect class="ist-weiss" x="113" y="1" width="47" height="43"/><rect class="ist-schwarz" x="0" y="47" width="110" height="43"/><rect class="ist-schwarz" x="113" y="47" width="47" height="43"/>'
		. '<rect class="ist-schwarz" x="11" y="18.500" width="62" height="8"/><rect class="ist-weiss" x="11" y="64.500" width="46" height="8"/><text x="136.500" y="36" class="stand stand--gross">2</text><text x="136.500" y="82" class="stand stand--gross ist-weiss">1</text>';
}
