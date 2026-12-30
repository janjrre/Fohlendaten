<?php
/**
 * Der Spielzettel: zu jedem Gladbach-Spiel eine eigene Seite, die nach dem Abpfiff von selbst entsteht.
 *
 * Adresse: /saison/2026-27/schalke-gladbach/, im Pokal mit „pokal-“ davor. Torfolge, Platz und Abstiegsgefahr werden je
 * Saison in einer eigenen Option festgehalten. So bleiben die Seiten stehen, wenn eine neue Saison anfängt.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Was OpenLigaDB zu einem Spiel weiß ---------- */

// Was in der Quelle fehlt und im Spielbericht steht: Nummer des Spiels, Stand nach dem Tor, Art.
const DCT_NACHGETRAGEN = array(
	83257 => array( '1:1' => 'Elfmeter' ), // Schick in Leverkusen, Handelfmeter, laut kicker.
);

/**
 * Pausenstand, Dauer und Torfolge eines beendeten Spiels. Passt die Torliste nicht zum Endstand, ist „lauf“ null.
 * Ein Tor: Minute, erste Hälfte, Heimtor, Name, Art, Stand danach.
 */
function dct_zettel_lauf( $m ) {
	$pause   = null;
	$staende = array();
	foreach ( $m['matchResults'] ?? array() as $r ) {
		if ( ! isset( $r['resultTypeID'], $r['pointsTeam1'], $r['pointsTeam2'] ) ) {
			continue;
		}
		$wert = array( (int) $r['pointsTeam1'], (int) $r['pointsTeam2'] );
		if ( 1 === (int) $r['resultTypeID'] ) {
			$pause = $wert;
			continue;
		}
		$staende[] = $wert;
	}
	$dauer = dct_endstand( $m )['dauer'] ?? 90;
	// Manche Listen beginnen mit einer leeren Zeile „0:0“.
	$tore = array_filter( $m['goals'] ?? array(), fn( $t ) => is_array( $t ) && isset( $t['scoreTeam1'], $t['scoreTeam2'] ) && $t['scoreTeam1'] + $t['scoreTeam2'] > 0 );
	usort( $tore, fn( $a, $b ) => $a['scoreTeam1'] + $a['scoreTeam2'] <=> $b['scoreTeam1'] + $b['scoreTeam2'] );
	$art    = DCT_NACHGETRAGEN[ (int) ( $m['matchID'] ?? 0 ) ] ?? array();
	$lauf   = array();
	$vorher = array( 0, 0 );
	$letzte = 0;
	foreach ( $tore as $i => $t ) {
		$jetzt  = array( (int) $t['scoreTeam1'], (int) $t['scoreTeam2'] );
		$minute = (int) ( $t['matchMinute'] ?? 0 );
		$erste  = $pause && $i < array_sum( $pause );
		// Eine Zeile ohne Minute oder ein übersprungenes Tor: Dann stimmt die ganze Liste nicht.
		if ( array_sum( $jetzt ) !== $i + 1 || $jetzt[0] < $vorher[0] || $jetzt[1] < $vorher[1] || $minute < 1 || ( $letzte > $minute && ! ( ! $erste && $minute > 45 ) ) || ( ! $erste && $minute < 46 ) ) {
			$lauf = null;
			break;
		}
		$lauf[] = array( $minute, $erste, $jetzt[0] > $vorher[0], trim( sanitize_text_field( (string) ( $t['goalGetterName'] ?? '' ) ) ), ! empty( $t['isOwnGoal'] ) ? 'Eigentor' : ( ! empty( $t['isPenalty'] ) ? 'Elfmeter' : ( $art[ $jetzt[0] . ':' . $jetzt[1] ] ?? '' ) ), $jetzt[0] . ':' . $jetzt[1] );
		$vorher = $jetzt;
		$letzte = $minute;
	}
	return array(
		'halb'  => $pause,
		'dauer' => $dauer,
		'lauf'  => null !== $lauf && $pause && in_array( $vorher, $staende, true ) ? $lauf : null,
	);
}

/**
 * Wie lange wer vorn lag: Abschnitte aus Stand (1 vorn, 0 gleich, -1 hinten), Anfang und Ende, von Gladbach aus gesehen.
 *
 * @param array $tore Minuten der Tore, die eigenen positiv, die anderen negativ. Nachspielzeit zählt zur 45. und zur letzten Minute.
 */
function dct_abschnitte( $tore, $dauer = 90 ) {
	$aus    = array();
	$ab     = 0;
	$stand  = 0;
	$merken = function ( $bis ) use ( &$aus, &$ab, &$stand ) {
		$bis = max( $ab, $bis );
		$n   = count( $aus );
		if ( $bis > $ab ) {
			if ( $n && ( $stand <=> 0 ) === $aus[ $n - 1 ][0] ) {
				$aus[ $n - 1 ][2] = $bis;
			} else {
				$aus[] = array( $stand <=> 0, $ab, $bis );
			}
		}
		$ab = $bis;
	};
	foreach ( $tore as $t ) {
		$merken( min( $dauer, abs( $t ) ) );
		$stand += $t <=> 0;
	}
	$merken( $dauer );
	return $aus;
}

/**
 * Minuten vorn, gleich und hinten.
 */
function dct_abschnitte_summe( $abschnitte ) {
	$z = array( 1 => 0, 0 => 0, -1 => 0 );
	foreach ( $abschnitte as $a ) {
		$z[ $a[0] ] += $a[2] - $a[1];
	}
	return $z;
}

/**
 * Tore eines Spielzettels als Minuten mit Vorzeichen, für dct_abschnitte().
 */
function dct_zettel_tore( $z ) {
	return array_map( fn( $t ) => ( $t[1] ? min( 45, $t[0] ) : $t[0] ) * ( $t[2] === $z['heim'] ? 1 : -1 ), $z['lauf'] ?? array() );
}

/**
 * „80.“, „45.+2“, „90.+6“
 */
function dct_zettel_minute( $t, $dauer = 90 ) {
	$ende = $t[1] ? 45 : $dauer;
	return $t[0] > $ende ? $ende . '.+' . ( $t[0] - $ende ) : $t[0] . '.';
}

/**
 * Die Überschrift, aus der Torfolge abgeleitet. Alles aus Gladbacher Sicht.
 */
function dct_zettel_titel( $z ) {
	$hand = dct_zettel_wort( $z )[0];
	return preg_replace( '/(\d\.?) (Minuten?)/', "$1\u{a0}$2", '' !== $hand ? $hand : dct_zettel_satz( $z ) );
}

/**
 * Von Hand geschrieben: Titel und Sätze zu einem Spiel, aus dem Feld fd_spiele der Seite „Saison“.
 * Eine Zeile je Spiel, „2026-27/leverkusen-gladbach | Titel | Sätze“, mit „vor “ davor gilt sie bis zum Anpfiff.
 */
function dct_zettel_wort( $z ) {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( preg_split( '/\R/u', dct_feld( get_page_by_path( 'saison' ), 'spiele' ), -1, PREG_SPLIT_NO_EMPTY ) as $zeile ) {
			$t             = array_pad( array_map( 'trim', explode( '|', $zeile, 3 ) ), 3, '' );
			$alle[ $t[0] ] = array( $t[1], $t[2] );
		}
	}
	if ( ! $alle || ! isset( $z['gegner'], $z['zeit'] ) ) {
		return array( '', '' );
	}
	$jahr = $z['jahr'] ?? (int) wp_date( 'Y', $z['zeit'] ) - ( (int) wp_date( 'n', $z['zeit'] ) < 7 ? 1 : 0 );
	return $alle[ ( $z['tore'] ? '' : 'vor ' ) . $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 ) . '/' . dct_zettel_kurz( $z ) ] ?? array( '', '' );
}

function dct_zettel_satz( $z ) {
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$sieg              = $wir <=> $die;
	if ( 'n. E.' === $z['zusatz'] ) {
		return $sieg > 0 ? 'Weiter nach Elfmeterschießen' : 'Raus nach Elfmeterschießen';
	}
	if ( null === $z['lauf'] ) {
		return $sieg > 0 ? "Gladbach gewinnt $wir:$die" : ( $sieg ? "Gladbach verliert $wir:$die" : "$wir:$die" . ( $z['pokal'] ? '' : ', ein Punkt' ) );
	}
	if ( ! $z['lauf'] ) {
		return "Kein Tor in {$z['dauer']} Minuten";
	}
	// Tiefster Rückstand, höchster Vorsprung, die Folge aus vorn und hinten und das Tor, seit dem die Seite nicht mehr wechselte.
	$stand   = array( 0, 0 );
	$tief    = array( 0, '' );
	$hoechst = array( 0, '' );
	$folge   = array();
	$wende   = null;
	$siegtor = null;
	$gleich  = false;
	foreach ( $z['lauf'] as $i => $t ) {
		$alt = $stand[0] <=> $stand[1];
		++$stand[ $t[2] === $z['heim'] ? 0 : 1 ];
		$neu = $stand[0] <=> $stand[1];
		if ( $stand[0] - $stand[1] < $tief[0] ) {
			$tief = array( $stand[0] - $stand[1], $stand[0] . ':' . $stand[1] );
		}
		if ( $stand[0] - $stand[1] > $hoechst[0] ) {
			$hoechst = array( $stand[0] - $stand[1], $stand[0] . ':' . $stand[1] );
		}
		if ( $neu && end( $folge ) !== $neu ) {
			$folge[] = $neu;
		}
		$wende  = $neu !== $alt ? array( $i, $t ) : $wende;
		// Das Siegtor ist das eine, das der Gegner nicht mehr aufholt: bei einem 3:2 das dritte.
		$siegtor = $t[2] === $z['heim'] && $stand[0] === $die + 1 ? $t : $siegtor;
		$gleich = $gleich || ( ! $neu && $i );
	}
	$hoch = abs( $wir - $die ) > 3 ? dct_zettel_so_hoch( $z ) : '';
	if ( '' !== $hoch ) {
		return $hoch;
	}
	$z_minuten = dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $z ), $z['dauer'] ) );
	$minute    = $wende[1][0];
	$wann      = $wende[1][1] ? min( 45, $minute ) . '. Minute' : ( $minute > $z['dauer'] ? 'Nachspielzeit' : $minute . '. Minute' );
	$spaet     = ! $wende[1][1] && $minute >= $z['dauer'] - 5;
	$vorn      = 1 === $z_minuten[1] ? 'Eine Minute' : $z_minuten[1] . ' Minuten';
	$hinten    = 1 === $z_minuten[-1] ? 'Eine Minute' : $z_minuten[-1] . ' Minuten';

	if ( $z['pokal'] && 'n. V.' === $z['zusatz'] && ! $spaet ) {
		return $sieg > 0 ? 'Weiter in der Verlängerung' : 'Raus in der Verlängerung';
	}
	if ( $sieg > 0 ) {
		$knapp = ! $siegtor[1] && $siegtor[0] >= $z['dauer'] - 5;
		$dann  = $siegtor[0] > $z['dauer'] ? 'Nachspielzeit' : ( $siegtor[1] ? min( 45, $siegtor[0] ) : $siegtor[0] ) . '. Minute';
		if ( $tief[0] < 0 ) {
			return $knapp ? "Aus $tief[1] wird $wir:$die, Siegtor in der $dann" : "Gladbach dreht ein $tief[1]";
		}
		return $knapp ? "Siegtor in der $dann" : ( ! $gleich ? "Ab der $wann vorn" : ( $siegtor === $wende[1] ? "Das Siegtor fällt in der $dann" : "Ab der $wann endgültig vorn" ) );
	}
	if ( $hoechst[0] > 1 ) {
		return "Aus $hoechst[1] wird $wir:$die";
	}
	if ( ! $sieg ) {
		if ( $tief[0] < -1 ) {
			return "Aus $tief[1] wird $wir:$die";
		}
		if ( $spaet ) {
			return $wende[1][2] === $z['heim'] ? "Ausgleich in der $wann" : "Gladbach kassiert in der $wann den Ausgleich";
		}
		if ( array( 1 ) === $folge ) {
			return $z_minuten[1] ? "$vorn vorn, am Ende ein Punkt" : "Der Vorsprung hielt nicht";
		}
		if ( array( -1 ) === $folge ) {
			return $z_minuten[-1] ? "$hinten hinten, am Ende ein Punkt" : 'Gladbach gleicht sofort aus';
		}
		return array( 1, -1 ) === $folge ? "Erst vorn, dann hinten, am Ende $wir:$die" : ( array( -1, 1 ) === $folge ? "Erst hinten, dann vorn, am Ende $wir:$die" : "Hin und her, am Ende $wir:$die" );
	}
	if ( $z_minuten[1] >= 30 ) {
		return "$vorn geführt, trotzdem verloren";
	}
	if ( $spaet ) {
		return "Verloren in der $wann";
	}
	if ( $z_minuten[1] ) {
		return 'Der Vorsprung hielt ' . ( 1 === $z_minuten[1] ? 'eine Minute' : "$z_minuten[1] Minuten" );
	}
	if ( ! $gleich ) {
		return "Ab der $wann hinten";
	}
	// Das Tor vor der letzten Wende war der Ausgleich.
	$davor = $z['lauf'][ $wende[0] - 1 ];
	$hielt = $minute - ( $davor[1] && ! $wende[1][1] ? min( 45, $davor[0] ) : $davor[0] );
	return $hielt > 0 ? 'Der Ausgleich hielt ' . ( 1 === $hielt ? 'eine Minute' : "$hielt Minuten" ) : 'Der Ausgleich reichte nicht';
}

/**
 * „So hoch gewann Gladbach zuletzt im März 2023“, wenn ein Ligaspiel mit vier Toren Unterschied oder mehr endet und das
 * letzte ebenso deutliche länger als ein Jahr her ist.
 */
function dct_zettel_so_hoch( $z ) {
	if ( $z['pokal'] ) {
		return '';
	}
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$richtung          = $wir <=> $die;
	$letztes           = null;
	foreach ( dct_alle_spiele() as $s ) {
		if ( $s['datum'] < $z['zeit'] - DAY_IN_SECONDS && ( $s['tore'] - $s['gegen'] ) * $richtung >= abs( $wir - $die ) ) {
			$letztes = $s;
		}
	}
	return $letztes && $letztes['datum'] < $z['zeit'] - YEAR_IN_SECONDS ? "$wir:$die, so hoch " . ( $richtung > 0 ? 'gewann' : 'verlor' ) . ' Gladbach zuletzt ' . wp_date( 'Y', $letztes['datum'] ) : '';
}

/* ---------- Festhalten ---------- */

/** „schalke-gladbach“, im Pokal „pokal-gladbach-darmstadt“. */
function dct_zettel_kurz( $s ) {
	$gegner = dct_duell_kurz( $s['gegner'] );
	return ( $s['pokal'] ? 'pokal-' : '' ) . ( $s['heim'] ? 'gladbach-' . $gegner : $gegner . '-gladbach' );
}

/**
 * Platz und Punkte vor und nach dem Spieltag, dazu die Abstiegsgefahr. Null, solange der Spieltag noch läuft.
 */
function dct_zettel_tabelle( $s, $l, $p ) {
	$tag = dct_spieltage( $l )[ $s['nummer'] ] ?? null;
	if ( ! $tag ) {
		return null;
	}
	// Bei einem verlegten Spiel zählt nur dieses Spiel, sonst der ganze Spieltag.
	$allein = dct_spieltag_verlegt( $s, $tag );
	$von    = $allein ? $s['zeit'] : $tag['von'];
	$bis    = $allein ? $s['zeit'] : $tag['bis'];
	// Ein Spiel, das zweieinhalb Tage nach dem Anstoß noch kein Ergebnis hat, ist ausgefallen. Darauf wartet die Seite nicht.
	if ( array_filter( $l['rest'] ?? array(), fn( $r ) => $r['zeit'] >= $von && $r['zeit'] <= $bis && $r['zeit'] > time() - 2.5 * DAY_IN_SECONDS ) || ! array_filter( $l['spiele'], fn( $r ) => $r['tag'] === $s['nummer'] && ( DCT_VEREIN === $r['heim'] || DCT_VEREIN === $r['gast'] ) ) ) {
		return null;
	}
	$stand = function ( $spiele ) use ( $l ) {
		$t = dct_liga_tabelle( array( 'spiele' => $spiele ) + $l );
		$i = array_search( DCT_VEREIN, array_column( $t, 'id' ), true );
		return array( $i + 1, $t[ $i ]['punkte'] );
	};
	$vorher = array_values( array_filter( $l['spiele'], fn( $r ) => $r['zeit'] < $von ) );
	$ab     = fn( $nr ) => ! $allein && isset( $p['verlauf'][ $nr ] ) ? $p['verlauf'][ $nr ][0] : null;
	return array(
		'vorher'  => $vorher ? $stand( $vorher ) : null,
		'nachher' => $stand( array_values( array_filter( $l['spiele'], fn( $r ) => $r['zeit'] <= $bis ) ) ),
		'ab'      => null !== $ab( $s['nummer'] ) ? array( $ab( $s['nummer'] - 1 ), $ab( $s['nummer'] ) ) : null,
	);
}

/**
 * Hält jedes beendete Spiel der Saison fest. Was schon einmal da war, geht nicht mehr verloren.
 */
function dct_zettel_sichern() {
	$d = dct_saison();
	if ( ! $d ) {
		return;
	}
	$name = 'dct_zettel_' . (int) $d['jahr'];
	$alt  = get_option( $name );
	$alt  = is_array( $alt ) ? $alt : array();
	$neu  = $alt;
	$l    = dct_liga();
	$p    = dct_prognose();
	foreach ( $d['spiele'] as $s ) {
		if ( ! $s['tore'] || ! array_key_exists( 'lauf', $s ) ) {
			continue;
		}
		$kurz = dct_zettel_kurz( $s );
		// Heißt der Gegner in der Quelle plötzlich anders, ist es trotzdem dasselbe Spiel.
		foreach ( $s['id'] ? $neu : array() as $k => $n ) {
			if ( $k !== $kurz && ( $n['id'] ?? 0 ) === $s['id'] ) {
				$alt[ $kurz ] = $alt[ $kurz ] ?? $n;
				unset( $neu[ $k ] );
			}
		}
		$z            = array_intersect_key( $s, array_flip( array( 'id', 'zeit', 'pokal', 'nummer', 'runde', 'heim', 'gegner', 'tore', 'zusatz', 'halb', 'dauer', 'lauf' ) ) );
		$gleich       = ( $alt[ $kurz ]['tore'] ?? null ) === $z['tore'];
		$z['lauf']    = $z['lauf'] ?? ( $gleich ? $alt[ $kurz ]['lauf'] : null );
		$z['tabelle'] = ( ! $s['pokal'] && $l ? dct_zettel_tabelle( $s, $l, $p ) : null ) ?? ( $gleich ? $alt[ $kurz ]['tabelle'] : null );
		// Die Abstiegsgefahr gilt für den Abend des Spieltags. Einmal gerechnet, bleibt sie stehen.
		if ( $z['tabelle'] && $gleich && ! empty( $alt[ $kurz ]['tabelle']['ab'] ) ) {
			$z['tabelle']['ab'] = $alt[ $kurz ]['tabelle']['ab'];
		}
		$neu[ $kurz ] = $z;
	}
	uasort( $neu, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	if ( $neu !== get_option( $name ) ) {
		update_option( $name, $neu, false );
	}
}
add_action( 'dct_saison_abruf', 'dct_zettel_sichern', 45, 0 );

/**
 * Alle Spielzettel einer Saison, das erste Spiel zuerst.
 */
function dct_zettel( $jahr ) {
	$z = get_option( 'dct_zettel_' . (int) $jahr );
	return is_array( $z ) ? $z : array();
}

/**
 * Alle Spiele zum Blättern, die gespielten und die nächsten.
 */
function dct_zettel_kette( $jahr ) {
	$alle = dct_zettel( $jahr ) + ( (int) ( dct_saison()['jahr'] ?? 0 ) === (int) $jahr ? dct_zettel_kommende() : array() );
	uasort( $alle, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	return $alle;
}

/**
 * Leiste zum Blättern: das Spiel davor, alle Spiele, das Spiel danach.
 */
function dct_zettel_blaettern( $z, $unten = false ) {
	$alle = dct_zettel_kette( $z['jahr'] );
	$k    = array_keys( $alle );
	$i    = array_search( $z['kurz'], $k, true );
	$html = '';
	foreach ( array( -1 => 'zurueck', 1 => 'weiter' ) as $d => $klasse ) {
		$s     = $alle[ $k[ $i + $d ] ?? '' ] ?? null;
		$html .= $s ? '<a class="' . $klasse . '" href="' . esc_url( dct_zettel_url( $s, $z['jahr'] ) ) . '" rel="' . ( $d < 0 ? 'prev' : 'next' ) . '">' . esc_html( $s['gegner'] ) . '</a>' : '<span></span>';
		$html .= $d < 0 ? '<a href="' . esc_url( get_permalink( get_page_by_path( 'saison' ) ) ) . '">Alle Spiele</a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . ( $unten ? 'Spiele, unten' : 'Spiele' ) . '">' . $html . '</nav>';
}

/* ---------- Adressen ---------- */

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'spielzettel' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^saison/(\d{4}-\d{2}/[a-z0-9-]+)/?$', 'index.php?pagename=saison&spielzettel=$matches[1]', 'top' );
} );

/**
 * Zu „2026-27/schalke-gladbach“ der Zettel mit jahr und kurz, null, wenn es ihn nicht gibt. Vor dem Abpfiff ist „tore“ leer.
 */
function dct_zettel_finden( $wert ) {
	if ( ! is_string( $wert ) || ! preg_match( '/^(\d{4})-(\d{2})\/([a-z0-9-]+)$/', $wert, $m ) || ( (int) $m[1] + 1 ) % 100 !== (int) $m[2] ) {
		return null;
	}
	$z = dct_zettel( $m[1] )[ $m[3] ] ?? null;
	if ( ! $z && (int) $m[1] === (int) ( dct_saison()['jahr'] ?? 0 ) ) {
		$z = dct_zettel_kommende()[ $m[3] ] ?? null;
	}
	return $z ? $z + array( 'jahr' => (int) $m[1], 'kurz' => $m[3] ) : null;
}

/** Der aufgerufene Spielzettel, sonst null. */
function dct_zettel_gewaehlt() {
	return is_page( 'saison' ) && ! is_404() ? dct_zettel_finden( get_query_var( 'spielzettel' ) ) : null;
}

add_action( 'wp', function () {
	if ( is_page( 'saison' ) && get_query_var( 'spielzettel' ) && ! dct_zettel_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

/**
 * Adresse zu einem Spiel aus dct_saison(), leer, solange es keinen Zettel gibt.
 */
function dct_zettel_url( $s, $jahr = null ) {
	$seite = get_page_by_path( 'saison' );
	$jahr  = (int) ( $jahr ?? dct_saison()['jahr'] ?? 0 );
	$kurz  = dct_zettel_kurz( $s );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) || ! ( isset( dct_zettel( $jahr )[ $kurz ] ) || ( (int) ( dct_saison()['jahr'] ?? 0 ) === $jahr && isset( dct_zettel_kommende()[ $kurz ] ) ) ) ) {
		return '';
	}
	$wert = $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 ) . '/' . $kurz;
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'saison/' . $wert ) ) : add_query_arg( 'spielzettel', rawurlencode( $wert ), get_permalink( $seite ) );
}

/* ---------- Suchmaschinen und geteilte Links ---------- */

function dct_zettel_paarung( $z, $wort = ' gegen ' ) {
	return $z['heim'] ? 'Gladbach' . $wort . $z['gegner'] : $z['gegner'] . $wort . 'Gladbach';
}
function dct_zettel_stand( $z ) {
	return $z['tore'][0] . ':' . $z['tore'][1] . ( $z['zusatz'] ? ' ' . $z['zusatz'] : '' );
}
function dct_zettel_runde( $z ) {
	return $z['pokal'] ? 'DFB-Pokal, ' . $z['runde'] : $z['nummer'] . '. Spieltag';
}

add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$z = $post && 'saison' === $post->post_name ? dct_zettel_gewaehlt() : null;
	return $z ? dct_zettel_paarung( $z ) . ( $z['tore'] ? ' ' . dct_zettel_stand( $z ) : ': ' . dct_vorschau_inhalt( $z ) ) . ', ' . dct_zettel_runde( $z ) . ' ' . dct_zeit_name( $z['jahr'] ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$z = 'saison' === $post->post_name ? dct_zettel_gewaehlt() : null;
	return $z ? dct_zettel_url( $z, $z['jahr'] ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$z     = dct_zettel_gewaehlt();
	$offen = false;
	if ( ! $z ) {
		return $wert;
	}
	if ( ! $z['tore'] ) {
		$text = ( $z['zeit'] > time() && dct_vorschau_chancen( $z ) ? dct_vorschau_titel( $z ) . '. ' : '' ) . dct_zettel_paarung( $z ) . ' am ' . wp_date( 'j. F Y, G:i', $z['zeit'] ) . ' Uhr: ' . dct_vorschau_inhalt( $z ) . '.';
		return $einzeln ? $text : array( $text );
	}
	$text = dct_zettel_titel( $z ) . '. ' . dct_zettel_paarung( $z ) . ' ' . dct_zettel_stand( $z ) . ' am ' . wp_date( 'j. F Y', $z['zeit'] ) . ': ' . ( $z['lauf'] ? 'alle Tore, wer wann vorn lag' : 'das Ergebnis' ) . ' und was es für Gladbach bedeutet.';
	return $einzeln ? $text : array( $text );
}, 10, 4 );
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'spielzettel', new DCT_Sitemap( 'spielzettel', function () {
			$liste = array();
			for ( $jahr = 2026; $jahr <= dct_saison_beginn(); $jahr++ ) {
				$liste = array_merge( $liste, array_values( array_map( fn( $z ) => dct_zettel_url( $z, $jahr ), dct_zettel_kette( $jahr ) ) ) );
			}
			return $liste;
		} ) );
	}
} );

/* ---------- Ausgabe ---------- */

/**
 * Drei Balkenteile: grün vorn, grau gleich, schwarz hinten.
 */
function dct_abschnitte_html( $abschnitte ) {
	return implode( '', array_map( fn( $a ) => '<i class="ist-' . array( 1 => 'vorn', 0 => 'gleich', -1 => 'hinten' )[ $a[0] ] . '" style="flex-grow:' . (int) ( $a[2] - $a[1] ) . '"></i>', $abschnitte ) );
}

/**
 * „44 Minuten vorn, 46 gleich“ als Zahlen mit Farbfeld, zugleich die Legende.
 */
function dct_minuten_legende( $summe ) {
	$html = '';
	foreach ( array( 1 => array( 'vorn', 'in Führung' ), 0 => array( 'gleich', 'unentschieden' ), -1 => array( 'hinten', 'im Rückstand' ) ) as $k => $w ) {
		$html .= '<li class="ist-' . $w[0] . '"><b>' . esc_html( number_format( $summe[ $k ], 0, ',', '.' ) ) . '</b> <span>' . ( 1 === $summe[ $k ] ? 'Minute ' : 'Minuten ' ) . $w[1] . '</span></li>';
	}
	return '<ul class="fuehrung__legende">' . $html . '</ul>';
}

/**
 * Das Spiel von oben nach unten: in der Mitte, wer vorn lag, links die Tore der Heimelf, rechts die der Gäste.
 */
function dct_zettel_uhr( $z ) {
	$dauer = $z['dauer'];
	// Eng beieinander liegende Tore einer Seite rücken auseinander, damit nichts übereinander steht.
	$luft  = 9.5;
	$lagen = array( array(), array() );
	foreach ( $z['lauf'] as $i => $t ) {
		$seite                 = $t[2] ? 0 : 1;
		$lagen[ $seite ][ $i ] = max( min( $dauer, $t[1] ? min( 45, $t[0] ) : $t[0] ) / $dauer * 100, $lagen[ $seite ] ? end( $lagen[ $seite ] ) + $luft : 0 );
	}
	foreach ( $lagen as $seite => $werte ) {
		$grenze = 100;
		foreach ( array_reverse( $werte, true ) as $i => $w ) {
			$lagen[ $seite ][ $i ] = min( $w, $grenze );
			$grenze                = $lagen[ $seite ][ $i ] - $luft;
		}
	}
	$tore = '';
	foreach ( $z['lauf'] as $i => $t ) {
		$wer   = '' !== $t[3] ? dct_schuetze( $t[3] ) : 'Torschütze fehlt';
		$tore .= '<li class="ist-' . ( $t[2] ? 'links' : 'rechts' ) . ( $t[2] === $z['heim'] ? ' ist-wir' : '' ) . '" style="top:' . round( $lagen[ $t[2] ? 0 : 1 ][ $i ], 1 ) . '%"><b>' . esc_html( $t[5] ) . '</b> <span>' . esc_html( $wer ) . ' <small>' . esc_html( dct_zettel_minute( $t, $dauer ) . "\u{a0}Minute" . ( $t[4] ? ', ' . $t[4] : '' ) ) . '</small></span></li>';
	}
	$teams = $z['heim'] ? array( 'Gladbach', $z['gegner'] ) : array( $z['gegner'], 'Gladbach' );
	return '<div class="uhr"><p class="uhr__teams" aria-hidden="true"><b' . ( $z['heim'] ? ' class="ist-wir"' : '' ) . '>' . esc_html( $teams[0] ) . '</b><b' . ( $z['heim'] ? '' : ' class="ist-wir"' ) . '>' . esc_html( $teams[1] ) . '</b></p>'
		. '<p class="uhr__rand" aria-hidden="true">Anpfiff</p><div class="uhr__feld"><div class="uhr__balken" aria-hidden="true">' . dct_abschnitte_html( dct_abschnitte( dct_zettel_tore( $z ), $dauer ) ) . '</div>'
		. '<p class="uhr__pause" style="top:' . round( 4500 / $dauer, 1 ) . '%"><span class="screen-reader-text">Zur Pause </span>' . (int) $z['halb'][0] . ':' . (int) $z['halb'][1] . '</p><ol>' . $tore . '</ol></div><p class="uhr__rand" aria-hidden="true">Abpfiff</p></div>';
}

/**
 * Was an dem Ergebnis auffällt, aus allen Ligaspielen seit 1965 bis zu diesem Tag: array( Zahl, Text, Zusatz ).
 */
function dct_zettel_fakten( $z ) {
	if ( $z['pokal'] ) {
		return array();
	}
	$bisher = array_values( array_filter( dct_alle_spiele(), fn( $s ) => $s['datum'] <= $z['zeit'] + DAY_IN_SECONDS / 2 ) );
	$dies   = array_pop( $bisher );
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	if ( ! $bisher || $dies['tore'] !== $wir || $dies['gegen'] !== $die || abs( $dies['datum'] - $z['zeit'] ) > DAY_IN_SECONDS ) {
		return array();
	}
	$liste = array();
	$wann  = fn( $s ) => wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] );
	$am    = fn( $s ) => ( $s['sicher'] ? 'am ' : 'im ' ) . $wann( $s );
	$gegen = fn( $s ) => ( $s['heim'] ? 'zu Hause' : 'auswärts' ) . ' gegen ' . dct_gegner_den( $s['gegner'] );

	// Wie oft es dieses Ergebnis gab.
	$gleich  = array_filter( $bisher, fn( $s ) => $s['tore'] === $wir && $s['gegen'] === $die );
	$liste[] = $gleich
		? array( (string) ( count( $gleich ) + 1 ), "Mal $wir:$die aus Gladbacher Sicht", 'In der Liga seit 1965. Davor zuletzt ' . $am( end( $gleich ) ) . ', ' . $gegen( end( $gleich ) ) . '.' )
		: array( '1.', "Mal $wir:$die", 'Das gab es aus Gladbacher Sicht in der Liga seit 1965 noch nie.' );

	// Die auffälligste Serie, die mit diesem Spiel weiterläuft.
	$alle = array_reverse( array_merge( $bisher, array( $dies ) ) );
	foreach ( array(
		array( 3, 'Ligasiege hintereinander', fn( $s ) => $s['tore'] > $s['gegen'], 'Davor' ),
		array( 3, 'Niederlagen hintereinander', fn( $s ) => $s['tore'] < $s['gegen'], 'Den letzten Punkt gab es' ),
		array( 3, 'Ligaspiele ohne eigenes Tor', fn( $s ) => ! $s['tore'], 'Das letzte Tor fiel' ),
		array( 3, 'Ligaspiele ohne Gegentor', fn( $s ) => ! $s['gegen'], 'Das letzte Gegentor fiel' ),
		array( 3, 'Ligaspiele ohne Niederlage', fn( $s ) => $s['tore'] >= $s['gegen'], 'Zuletzt verloren hatte Gladbach' ),
		array( 3, 'Ligaspiele ohne Sieg', fn( $s ) => $s['tore'] <= $s['gegen'], 'Den letzten Sieg gab es' ),
		array( 2, 'Ligasiege hintereinander', fn( $s ) => $s['tore'] > $s['gegen'], 'Davor' ),
		array( 2, 'Niederlagen hintereinander', fn( $s ) => $s['tore'] < $s['gegen'], 'Den letzten Punkt gab es' ),
	) as $r ) {
		$n = 0;
		while ( isset( $alle[ $n ] ) && $r[2]( $alle[ $n ] ) ) {
			++$n;
		}
		if ( $n >= $r[0] && isset( $alle[ $n ] ) ) {
			$b       = $alle[ $n ];
			$liste[] = array( (string) $n, $r[1], ( 'Davor' === $r[3] ? 'Davor gab es ein ' . $b['tore'] . ':' . $b['gegen'] . ' ' : $r[3] . ' ' ) . $am( $b ) . ' ' . $gegen( $b ) . ( 'Davor' === $r[3] ? '' : ', ' . $b['tore'] . ':' . $b['gegen'] ) . '.' );
			break;
		}
	}

	// Der letzte Sieg gegen diesen Gegner am selben Ort.
	$name  = dct_gegner_heute( $dies['gegner'] );
	$dort  = array_filter( $bisher, fn( $s ) => $s['heim'] === $z['heim'] && dct_gegner_heute( $s['gegner'] ) === $name );
	$siege = array_filter( $dort, fn( $s ) => $s['tore'] > $s['gegen'] );
	$ort   = $z['heim'] ? 'zu Hause' : 'auswärts';
	if ( $siege ) {
		$s       = end( $siege );
		$liste[] = array( wp_date( 'Y', $s['datum'] ), "der letzte Sieg $ort gegen " . dct_gegner_den( $name ) . ( $wir > $die ? ' davor' : '' ), $s['tore'] . ':' . $s['gegen'] . ' ' . $am( $s ) . '.' );
	} elseif ( count( $dort ) > 2 && $wir > $die ) {
		$liste[] = array( '1.', "Sieg $ort gegen " . dct_gegner_den( $name ), 'Im ' . ( count( $dort ) + 1 ) . '. Versuch.' );
	} elseif ( count( $dort ) > 2 ) {
		$liste[] = array( (string) ( count( $dort ) + 1 ), "Ligaspiele $ort gegen " . dct_gegner_den( $name ) . ' ohne Sieg', 'Also alle, die es bisher gab.' );
	}
	return $liste;
}

/**
 * Wie lange jedes Team der Liga im Schnitt je Spiel vorn lag, das beste zuerst: Vereins-ID => Minuten.
 */
function dct_minuten_liga( $l ) {
	$vorn = array();
	$zahl = array();
	foreach ( $l['spiele'] as $s ) {
		if ( ! empty( $s['luecke'] ) ) {
			continue;
		}
		$summe = dct_abschnitte_summe( dct_abschnitte( $s['tore'] ) );
		foreach ( array( array( $s['heim'], $summe[1] ), array( $s['gast'], $summe[-1] ) ) as $w ) {
			$vorn[ $w[0] ] = ( $vorn[ $w[0] ] ?? 0 ) + $w[1];
			$zahl[ $w[0] ] = ( $zahl[ $w[0] ] ?? 0 ) + 1;
		}
	}
	foreach ( $vorn as $id => $w ) {
		$vorn[ $id ] = $w / $zahl[ $id ];
	}
	arsort( $vorn );
	return $vorn;
}

/**
 * Saisonseite: jedes Ligaspiel als Streifen, vom Anpfiff bis zum Abpfiff.
 */
function dct_saison_minuten( $d ) {
	$liga   = array_filter( dct_zettel( $d['jahr'] ), fn( $z ) => ! $z['pokal'] );
	$zettel = array_filter( $liga, fn( $z ) => null !== $z['lauf'] );
	$fehlt  = count( $liga ) - count( $zettel );
	if ( count( $zettel ) < 3 ) {
		return '';
	}
	$summe = array( 1 => 0, 0 => 0, -1 => 0 );
	$html  = '';
	foreach ( $zettel as $z ) {
		$a   = dct_abschnitte( dct_zettel_tore( $z ) );
		$url = dct_zettel_url( $z, $d['jahr'] );
		$t   = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
		$m   = dct_abschnitte_summe( $a );
		foreach ( $m as $k => $w ) {
			$summe[ $k ] += $w;
		}
		$text  = '<span>' . esc_html( $z['gegner'] ) . ' <small>' . ( $z['heim'] ? 'H<span class="screen-reader-text">eimspiel</span>' : 'A<span class="screen-reader-text">uswärtsspiel</span>' ) . '</small></span><span class="fuehrung__balken" role="img" aria-label="' . esc_attr( "$m[1] Minuten vorn, $m[0] gleich, {$m[-1]} hinten" ) . '">' . dct_abschnitte_html( $a ) . '</span><b>' . $t[0] . ':' . $t[1] . '</b>';
		$html .= '<li>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : '<div>' . $text . '</div>' ) . '</li>';
	}
	$l    = dct_liga();
	$rang = $l ? array_search( DCT_VEREIN, array_keys( dct_minuten_liga( $l ) ), true ) : false;
	return '<section class="fuehrung" aria-labelledby="s-minuten"><div class="fuehrung__kopf"><h2 class="ueberschrift" id="s-minuten">' . esc_html( number_format( $summe[1], 0, ',', '.' ) . ' von ' . number_format( array_sum( $summe ), 0, ',', '.' ) . ' Minuten lag Gladbach vorn' ) . '</h2><p class="unterzeile">Jede Zeile ist ein Ligaspiel, links der Anpfiff, rechts der Abpfiff. Ein Tipp darauf öffnet den Spielzettel. Die Ergebnisse stehen aus Gladbacher Sicht.' . ( $fehlt ? ' Zu ' . dct_menge( $fehlt, 'Spiel', 'Spielen' ) . ' fehlen in der Quelle die Torminuten.' : '' ) . ( false !== $rang ? ' Nach Minuten in Führung je Spiel ist Gladbach ' . esc_html( dct_platz_wort( $rang + 1, count( $l['vereine'] ) ) ) . ' der Liga.' : '' ) . '</p>'
		. dct_minuten_legende( $summe ) . '</div><ol class="fuehrung__liste">' . $html . '</ol></section>';
}

/**
 * Link für die Seite „Spieltag live“, vor dem Anpfiff und nach dem Abpfiff.
 */
function dct_zettel_link( $nummer, $fertig ) {
	foreach ( dct_saison()['spiele'] ?? array() as $s ) {
		$url = ! $s['pokal'] && (bool) $s['tore'] === $fertig && $s['nummer'] === $nummer ? dct_zettel_url( $s ) : '';
		if ( $url ) {
			return '<a class="pfeil" href="' . esc_url( $url ) . '">' . ( $fertig ? 'Zum Spielzettel' : 'Gladbachs Chancen in diesem Spiel' ) . '</a>';
		}
	}
	return '';
}
