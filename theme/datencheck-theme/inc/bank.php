<?php
/**
 * Eine Seite für jeden Trainer mit mehr als einem Ligaspiel: Jeder Sieg ist eine Stufe nach oben, jede Niederlage eine nach unten.
 *
 * Adressen: /trainer/ und /trainer/hennes-weisweiler/. Amtszeiten und Ligaspiele kommen aus inc/trainer.php, gespeichert wird nichts.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'bank' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^trainer/([a-z0-9-]+)/?$', 'index.php?pagename=trainer&bank=$matches[1]', 'top' );
} );

/**
 * Alle mit eigener Seite nach der ersten Amtszeit: „hennes-weisweiler“ => name, nach, kurz, zeiten (aus dct_trainer_amtszeiten()),
 * aushilfe (Amtszeiten mit einem einzigen Spiel). Wer nur ein Spiel aushalf, hat keine Seite.
 */
function dct_bank_alle() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_trainer_amtszeiten() as $a ) {
			$kurz           = dct_duell_kurz( $a['name'] );
			$aus[ $kurz ] ??= array( 'name' => $a['name'], 'nach' => $a['kurz'], 'kurz' => $kurz, 'zeiten' => array(), 'aushilfe' => array() );
			$aus[ $kurz ][ count( $a['spiele'] ) > 1 ? 'zeiten' : 'aushilfe' ][] = $a;
		}
		$aus = array_filter( $aus, fn( $b ) => $b['zeiten'] );
		uasort( $aus, fn( $a, $b ) => $a['zeiten'][0]['nr'] <=> $b['zeiten'][0]['nr'] );
	}
	return $aus;
}

/** Wer gerade aufgerufen ist, leer auf der Übersicht, null bei einer Adresse, die es nicht gibt. */
function dct_bank_gewaehlt() {
	$wert = (string) get_query_var( 'bank' );
	return '' === $wert ? array() : ( dct_bank_alle()[ $wert ] ?? null );
}

/** Adresse eines Trainers nach seinem Namen, leer ohne eigene Seite. */
function dct_bank_url( $name ) {
	$seite = dct_seite_url( 'trainer' );
	$kurz  = dct_duell_kurz( $name );
	if ( ! $seite || ! isset( dct_bank_alle()[ $kurz ] ) ) {
		return '';
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'trainer/' . $kurz ) ) : add_query_arg( 'bank', $kurz, $seite );
}

/** Der Name mit Link auf die eigene Seite, wo es eine gibt. */
function dct_bank_link( $name ) {
	$url = dct_bank_url( $name );
	$url = $url ? $url : dct_namen_url( $name ); // Christian Ziege half nur ein Spiel aus, seine Seite ist die als Spieler.
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
}

/** „Gladbachs Trainer Hennes Weisweiler“ zu einem Spieltag, der Name mit Link. */
function dct_bank_am( $zeit ) {
	return 'Gladbachs Trainer ' . dct_bank_link( dct_trainer_liste()[ dct_trainer_am( dct_tag( $zeit ) ) ][0] );
}

add_action( 'wp', function () {
	if ( is_page( 'trainer' ) && null === dct_bank_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );
add_filter( 'redirect_canonical', fn( $ziel ) => is_404() && get_query_var( 'bank' ) ? false : $ziel );

/** Der Tabellenplatz nach jedem Ligaspiel einer Saison. */
function dct_bank_plaetze( $jahr ) {
	static $da = array();
	$da[ $jahr ] ??= dct_spielzeit( $jahr )['plaetze'] ?? dct_plaetze_jetzt();
	return $da[ $jahr ];
}

/**
 * Alles für die Seite: spiele (jedes Ligaspiel mit stand, davor, zeit, x, bilanz bis dahin), breit (Spalten im Bild), oben, unten, bilanz, pokal (Bilanz), saisons, torschuetzen,
 * hoch (der höchste Sieg), tief (die höchste Niederlage), titel (x, stand, jahr).
 */
function dct_bank( $b ) {
	static $da = array();
	return $da[ $b['kurz'] ] ??= dct_bank_rechne( $b );
}

/** Die Rechnung dazu. */
function dct_bank_rechne( $b ) {
	$n      = array_sum( array_map( fn( $a ) => count( $a['spiele'] ), $b['zeiten'] ) );
	$luecke = max( 1, round( $n * .03 ) );
	$spiele = array();
	$x      = 0;
	$titel  = array();
	foreach ( $b['zeiten'] as $i => $a ) {
		$stand  = 0;
		$x     += $i ? $luecke : 0;
		$bilanz = array( 0, 0, 0 );
		$von    = dct_trainer_liste()[ $a['nr'] ];
		foreach ( $a['spiele'] as $s ) {
			$art = dct_duell_art( $s );
			++$bilanz[ array( 's' => 0, 'u' => 1, 'n' => 2 )[ $art ] ];
			$davor    = $stand;
			$stand   += array( 's' => 1, 'u' => 0, 'n' => -1 )[ $art ];
			$spiele[] = array( 'art' => $art, 'stand' => $stand, 'davor' => $davor, 'zeit' => $i, 'x' => $x, 'bis' => $bilanz ) + $s;
			++$x;
		}
		foreach ( dct_titel_liste() as $t ) {
			if ( $t[0] >= $von[2] && ( ! $von[3] || $t[0] <= $von[3] ) ) {
				$titel[ intdiv( $t[0], 10000 ) ] = dct_bank_zuletzt( $spiele, $i, fn( $s ) => dct_tag( $s['datum'] ) <= $t[0] );
			}
		}
		foreach ( $a['auf'] as $jahr ) {
			$titel[ $jahr + 1 ] = dct_bank_zuletzt( $spiele, $i, fn( $s ) => $s['saison'] === $jahr );
		}
	}
	$alle = array_merge( $spiele, dct_bank_pokal( $b ) );
	$hoch = array_values( array_filter( $alle, fn( $s ) => $s['tore'] > $s['gegen'] ) );
	$tief = array_values( array_filter( $alle, fn( $s ) => $s['tore'] < $s['gegen'] ) );
	usort( $hoch, fn( $p, $q ) => array( $q['tore'] - $q['gegen'], $q['tore'], $p['datum'] ) <=> array( $p['tore'] - $p['gegen'], $p['tore'], $q['datum'] ) );
	usort( $tief, fn( $p, $q ) => array( $q['gegen'] - $q['tore'], $q['gegen'], $p['datum'] ) <=> array( $p['gegen'] - $p['tore'], $p['gegen'], $q['datum'] ) );
	$auch  = fn( $liste ) => array_values( array_filter( array_slice( $liste, 1 ), fn( $s ) => array( $s['tore'], $s['gegen'] ) === array( $liste[0]['tore'], $liste[0]['gegen'] ) ) );
	$summe = fn( $liste ) => array_map( fn( $art ) => count( array_filter( $liste, fn( $s ) => dct_duell_art( $s ) === $art ) ), array( 's', 'u', 'n' ) );
	return array(
		'spiele'       => $spiele,
		'breit'        => $x,
		'oben'         => max( 0, ...array_column( $spiele, 'stand' ) ),
		'unten'        => min( 0, ...array_column( $spiele, 'stand' ) ),
		'bilanz'       => $summe( $spiele ),
		'pokal'        => $summe( array_slice( $alle, $n ) ),
		'torschuetzen' => dct_bank_torschuetzen( $b ),
		'hoch'         => $hoch[0] ?? null,
		'tief'         => $tief[0] ?? null,
		'hoch_auch'    => $auch( $hoch ),
		'tief_auch'    => $auch( $tief ),
		'titel'        => array_filter( $titel ),
	);
}

/** Das letzte Spiel einer Amtszeit, für das die Bedingung gilt. */
function dct_bank_zuletzt( $spiele, $zeit, $passt ) {
	$aus = array_filter( $spiele, fn( $s ) => $s['zeit'] === $zeit && $passt( $s ) );
	return $aus ? end( $aus ) : null;
}

/** Ob ein Tag in eine der Amtszeiten fällt. */
function dct_bank_seins( $b, $zeit ) {
	static $nr    = array();
	$nr[ $zeit ] ??= dct_trainer_am( dct_tag( $zeit ) );
	return in_array( $nr[ $zeit ], array_column( $b['zeiten'], 'nr' ), true );
}

/** Spiele im DFB-Pokal und im Europapokal. Ein Elfmeterschießen zählt als Remis. */
function dct_bank_pokal( $b ) {
	return array_values( array_filter( dct_pokal(), fn( $s ) => $s['zaehlt'] && dct_bank_seins( $b, $s['datum'] ) ) );
}

/** Wer unter ihm traf, in allen Pflichtspielen: Schlüssel des Schützen => Tore. */
function dct_bank_torschuetzen( $b ) {
	$aus = array();
	foreach ( dct_tor_liste() as $t ) {
		if ( 'Eigentor' !== $t['wer'] && '' !== $t['wer'] && dct_bank_seins( $b, $t['zeit'] ) ) {
			$aus[ $t['wer'] ] = ( $aus[ $t['wer'] ] ?? 0 ) + 1;
		}
	}
	arsort( $aus );
	return $aus;
}

/** Je Saison: jahr, liga, von und bis (das wievielte Spiel), spiele, bilanz, punkte je Spiel, platz nach seinem letzten Spiel, ganz (von Anfang bis Ende dabei), ende (bis zum Schluss). */
function dct_bank_saisons( $d ) {
	$aus = array();
	foreach ( $d['spiele'] as $s ) {
		$aus[ $s['saison'] ][] = $s;
	}
	foreach ( $aus as $jahr => $liste ) {
		$plaetze      = dct_bank_plaetze( $jahr );
		$letzt        = end( $liste );
		$aus[ $jahr ] = array(
			'jahr'   => $jahr,
			'liga'   => $liste[0]['liga'],
			'von'    => $liste[0]['stelle'] + 1,
			'bis'    => $letzt['stelle'] + 1,
			'alle'   => count( $plaetze ),
			'spiele' => count( $liste ),
			'bilanz' => array_map( fn( $art ) => count( array_filter( $liste, fn( $s ) => $s['art'] === $art ) ), array( 's', 'u', 'n' ) ),
			'punkte' => array_sum( array_column( $liste, 'punkte' ) ) / count( $liste ),
			'platz'  => $plaetze[ $letzt['stelle'] ] ?? 0,
			'davor'  => $liste[0]['stelle'] ? ( $plaetze[ $liste[0]['stelle'] - 1 ] ?? 0 ) : 0,
		);
	}
	return $aus;
}

/** „3:2 gegen Neunkirchen, 14. August 1965“, im Pokal mit Wettbewerb. */
function dct_bank_spiel( $s ) {
	return $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) . ', ' . wp_date( 'j. F Y', $s['datum'] ) . ( empty( $s['wett'] ) ? '' : ', ' . $s['wett'] );
}

/** „, und bei Dortmund, 20. Februar 2022“: die anderen Spiele mit demselben Ergebnis. */
function dct_bank_auch( $spiele ) {
	$teile = array_map( fn( $s ) => preg_replace( '/^\d+:\d+ /', '', dct_bank_spiel( $s ) ), $spiele );
	return $teile ? ( 1 === count( $teile ) ? ', und ' : '; ' ) . implode( '; ', $teile ) : '';
}

/** Weisweiler kam schon vor dem Aufstieg. Die Spiele aus der Regionalliga fehlen im Archiv. */
function dct_bank_vor_65( $b ) {
	return 19650801 > dct_trainer_liste()[ $b['zeiten'][0]['nr'] ][2];
}

/** „83 Siege mehr als Niederlagen“, „eine Niederlage mehr als Siege“ */
function dct_bank_stand( $n ) {
	if ( ! $n ) {
		return 'gleich viele Siege und Niederlagen';
	}
	return 1 === $n ? 'einen Sieg mehr als Niederlagen' : ( -1 === $n ? 'eine Niederlage mehr als Siege' : dct_zahlwort( abs( $n ) ) . ( $n > 0 ? ' Siege mehr als Niederlagen' : ' Niederlagen mehr als Siege' ) );
}

/** Was die Kurve erzählt, je Amtszeit ein Satz. */
function dct_bank_verlauf( $b, $d ) {
	$saetze = array();
	foreach ( $b['zeiten'] as $i => $a ) {
		$liste = array_values( array_filter( $d['spiele'], fn( $s ) => $s['zeit'] === $i ) );
		$ende  = end( $liste )['stand'];
		$hoch  = max( array_column( $liste, 'stand' ) );
		$wann  = current( array_filter( $liste, fn( $s ) => $s['stand'] === $hoch ) );
		$jetzt = ! dct_trainer_liste()[ $a['nr'] ][3];
		$vor   = count( $b['zeiten'] ) > 1 ? ( $i ? 'Beim zweiten Mal ' : 'Beim ersten Mal ' ) : '';
		$wer   = ( $jetzt ? 'hat' : 'hatte' ) . ' Gladbach ' . ( $i ? '' : 'unter ' . $b['nach'] . ' ' );
		if ( $hoch > 2 && $hoch - $ende > 2 ) {
			$saetze[] = 'Im ' . wp_date( 'F Y', $wann['datum'] ) . ' hatte Gladbach unter ' . $b['nach'] . ' ' . dct_bank_stand( $hoch ) . ', ' . ( $jetzt ? 'jetzt ' : ( $vor && ! $i ? 'am Ende seiner ersten Zeit ' : 'am Ende ' ) ) . ( $ende > 0 ? 'noch ' . dct_zahlwort( $ende ) : dct_bank_stand( $ende ) ) . '.';
		} else {
			$saetze[] = ( $vor ? $vor . $wer . 'am Ende ' : ( $jetzt ? 'Bisher ' : 'Am Ende ' ) . $wer ) . dct_bank_stand( $ende ) . '.';
		}
	}
	return implode( ' ', $saetze );
}

/** Die längste Reihe von Ligaspielen, für die eine Bedingung gilt: array( Zahl, erster Tag, letzter Tag ), bei Gleichstand die frühere. */
function dct_bank_serie( $spiele, $passt ) {
	$beste = array( 0, 0, 0 );
	$lauf  = $beste;
	$zeit  = 0;
	foreach ( $spiele as $s ) {
		$lauf  = $passt( $s ) ? ( $lauf[0] && $zeit === $s['zeit'] ? array( $lauf[0] + 1, $lauf[1], $s['datum'] ) : array( 1, $s['datum'], $s['datum'] ) ) : array( 0, 0, 0 );
		$zeit  = $s['zeit'];
		$beste = $lauf[0] > $beste[0] ? $lauf : $beste;
	}
	return $beste;
}

/** „1:0 gegen Bochum und 1:1 bei Bochum“ mit der Saison davor, leer ohne Relegation. */
function dct_bank_relegation( $b, $d ) {
	$aus = array();
	foreach ( array_unique( array_column( $d['spiele'], 'saison' ) ) as $jahr ) {
		foreach ( dct_zettel( $jahr ) as $z ) {
			if ( 'Relegation' === ( $z['wett'] ?? '' ) && $z['fertig'] && dct_bank_seins( $b, $z['zeit'] ) ) {
				$aus[ wp_date( 'Y', $z['zeit'] ) ][] = $z['tore'][ $z['heim'] ? 0 : 1 ] . ':' . $z['tore'][ $z['heim'] ? 1 : 0 ] . ' ' . dct_gegen( $z );
			}
		}
	}
	return implode( '. ', array_map( fn( $j, $liste ) => $j . ': ' . dct_aufzaehlung( $liste ), array_keys( $aus ), $aus ) );
}

/** Was in der Liste der Fakten steht: array( Überschrift, Text ). */
function dct_bank_fakten( $b, $d ) {
	$saisons = dct_bank_saisons( $d );
	$erst    = $d['spiele'][0];
	$letzt   = end( $d['spiele'] );
	$amt     = ! dct_trainer_liste()[ end( $b['zeiten'] )['nr'] ][3];
	$aus     = array();
	$mehrere = count( $b['zeiten'] ) > 1;
	$wechsel = array_column( array_map( fn( $w ) => array( $w['trainer'][2], $w['punkte'] ), dct_trainer_wechsel()['liste'] ?? array() ), 1, 0 );
	$platz   = fn( $p, $liga ) => "Platz\u{a0}" . $p . ( 2 === $liga ? ' der 2. Liga' : '' );
	foreach ( $b['zeiten'] as $i => $a ) {
		$von   = $a['spiele'][0];
		$bis   = end( $a['spiele'] );
		$s     = $saisons[ $von['saison'] ];
		$e     = $saisons[ $bis['saison'] ];
		$jahr  = $mehrere ? ' ' . wp_date( 'Y', $von['datum'] ) : '';
		$aus[] = array( 'Übernommen' . $jahr, $von['stelle'] ? 'Auf ' . $platz( $s['davor'], $s['liga'] ) . ' nach ' . dct_menge( $von['stelle'], 'Spiel', 'Spielen' ) : ( $von['saison'] > 1965 ? 'Zur Saison ' . dct_zeit_name( $von['saison'] ) . ', nach ' . $platz( dct_spielzeit( $von['saison'] - 1 )['platz'], dct_spielzeit( $von['saison'] - 1 )['liga'] ) . ' im Jahr davor' : 'Im April 1964, ein Jahr vor dem Aufstieg in die Bundesliga' ) );
		if ( dct_trainer_liste()[ $a['nr'] ][3] ) {
			$aus[] = array( 'Abgegeben' . ( $mehrere ? ' ' . wp_date( 'Y', $bis['datum'] ) : '' ), 'Auf ' . $platz( $e['platz'], $e['liga'] ) . ( $e['bis'] < $e['alle'] ? ' nach ' . dct_menge( $e['bis'], 'Spiel', 'Spielen' ) : ' am Ende der Saison ' . dct_zeit_name( $e['jahr'] ) ) );
		}
		$w = $wechsel[ dct_trainer_liste()[ $a['nr'] ][2] ] ?? null;
		if ( $w ) {
			$aus[] = array( 'Die ersten fünf Spiele' . $jahr, dct_menge( $w[1], 'Punkt', 'Punkte' ) . ', in den fünf davor ' . ( array( 'keiner', 'einer' )[ $w[0] ] ?? $w[0] ) );
		}
	}
	$oben   = array_filter( $d['spiele'], fn( $s ) => 1 === $s['liga'] ) ?: $d['spiele'];
	$punkte = fn( $heim ) => array_column( array_filter( $oben, fn( $s ) => (bool) $s['heim'] === $heim ), 'punkte' );
	$je     = fn( $p ) => number_format( array_sum( $p ) / max( 1, count( $p ) ), 2, ',', '' );
	$gut    = dct_bank_serie( $d['spiele'], fn( $s ) => 'n' !== $s['art'] );
	$mies   = dct_bank_serie( $d['spiele'], fn( $s ) => 's' !== $s['art'] );
	$chance = dct_chancen_trainer( array_column( $b['zeiten'], 'nr' ) );
	$pokal  = array_sum( $d['pokal'] );
	$zweite = count( array_filter( $d['spiele'], fn( $s ) => 2 === $s['liga'] ) );
	foreach ( $b['aushilfe'] as $a ) {
		$aus[] = array( 'Aushilfe', 'Im ' . wp_date( 'F Y', $a['spiele'][0]['datum'] ) . ' für ein Spiel, ' . $a['spiele'][0]['tore'] . ':' . $a['spiele'][0]['gegen'] . ' ' . dct_gegen( $a['spiele'][0] ) . '. Es zählt hier nicht mit' );
	}
	return array_values( array_filter( array_merge( array(
		array( dct_bank_vor_65( $b ) ? 'Das erste Bundesligaspiel' : 'Das erste Spiel', dct_bank_spiel( $erst ) ),
		array( $amt ? 'Zuletzt' : 'Das letzte Spiel', dct_bank_spiel( $letzt ) ),
	), $aus, array(
		array( 'Daheim und auswärts', $je( $punkte( true ) ) . ' Punkte je Heimspiel' . ( $zweite && $zweite < count( $d['spiele'] ) ? ' in der Bundesliga, ' : ', ' ) . $je( $punkte( false ) ) . ' auswärts' ),
		$chance ? array( str_contains( $chance, ' mehr als' ) ? 'Mehr als erwartet' : ( str_contains( $chance, ' weniger als' ) ? 'Weniger als erwartet' : 'So viel wie erwartet' ), $chance ) : null,
		$gut[0] > 3 ? array( 'Am längsten ungeschlagen', $gut[0] . ' Ligaspiele, ' . dct_zeitspanne( $gut[1], $gut[2] ) ) : null,
		$mies[0] > 3 ? array( 'Am längsten ohne Sieg', $mies[0] . ' Ligaspiele, ' . dct_zeitspanne( $mies[1], $mies[2] ) ) : null,
		$d['tief'] ? array( $d['tief_auch'] ? 'Die höchsten Niederlagen' : 'Die höchste Niederlage', dct_bank_spiel( $d['tief'] ) . dct_bank_auch( $d['tief_auch'] ) ) : null,
		$pokal ? array( 'Pokal und Europa', dct_menge( $pokal, 'Spiel', 'Spiele' ) . ': ' . implode( ', ', array_filter( array( $d['pokal'][0] ? dct_menge( $d['pokal'][0], 'Sieg', 'Siege' ) : '', $d['pokal'][1] ? $d['pokal'][1] . ' Remis' : '', $d['pokal'][2] ? dct_menge( $d['pokal'][2], 'Niederlage', 'Niederlagen' ) : '' ) ) ) ) : null,
		dct_bank_relegation( $b, $d ) ? array( 'Relegation', dct_bank_relegation( $b, $d ) ) : null,
		$zweite ? array( 'In der 2. Liga', $zweite . ' der ' . count( $d['spiele'] ) . ' Ligaspiele. Sie zählen nicht zum Punkteschnitt' ) : null,
	) ) ) );
}

/** Punkte je Bundesligaspiel über alle Amtszeiten. */
function dct_bank_schnitt( $b ) {
	$erste = array_filter( array_merge( ...array_column( $b['zeiten'], 'spiele' ) ), fn( $s ) => 1 === $s['liga'] );
	return array_sum( array_column( $erste, 'punkte' ) ) / max( 1, count( $erste ) );
}

/** „Juli 1979 bis Juni 1987 und Juli 2006 bis Januar 2007. 291 Ligaspiele: 127 Siege, …“ */
function dct_bank_satz( $b, $d ) {
	$erfolge = array_merge( ...array_column( $b['zeiten'], 'erfolge' ) );
	$zweite  = count( array_filter( $d['spiele'], fn( $s ) => 2 === $s['liga'] ) );
	return ucfirst( dct_aufzaehlung( array_column( $b['zeiten'], 'zeit' ) ) ) . '. ' . count( $d['spiele'] ) . ' Ligaspiele: ' . dct_menge( $d['bilanz'][0], 'Sieg', 'Siege' ) . ', ' . $d['bilanz'][1] . ' Remis, ' . dct_menge( $d['bilanz'][2], 'Niederlage', 'Niederlagen' ) . '.' . ( $zweite ? ' ' . $zweite . ' davon in der 2. Liga, sie zählen nicht zum Schnitt.' : '' ) . ( $erfolge ? ' ' . implode( ', ', $erfolge ) . '.' : '' );
}

/* ---------- Das Bild ---------- */

/** Die Zahlen am Rand: höchstens fünf Schritte, die 0 ist immer dabei. */
function dct_bank_marken( $oben, $unten ) {
	foreach ( array( 1, 2, 5, 10, 20, 25, 50 ) as $schritt ) {
		if ( ( $oben - $unten ) / $schritt <= 5 ) {
			break;
		}
	}
	return range( (int) ( ceil( $unten / $schritt ) * $schritt ), (int) ( floor( $oben / $schritt ) * $schritt ), $schritt );
}

/** Mitte eines Spiels im Bild, beides zwischen 0 und 1. */
function dct_bank_ort( $s, $d ) {
	return array( ( $s['x'] + .5 ) / $d['breit'], ( $d['oben'] + .5 - ( $s['stand'] + $s['davor'] ) / 2 ) / ( $d['oben'] - $d['unten'] + 1 ) );
}

/** Jede Stufe als Kasten: Siege nach oben, Niederlagen nach unten, ein Remis als flacher Strich auf der Höhe davor. */
function dct_bank_bild( $d ) {
	$pfad   = array( 's' => '', 'u' => '', 'n' => '' );
	$rand   = count( $d['spiele'] ) > 90 ? 0 : .06;
	$hoehe  = $d['oben'] - $d['unten'] + 1;
	$strich = max( .16, $hoehe * .012 );
	$jahre  = '';
	$zweite = '';
	$vor    = null;
	$null   = $d['oben'] + .5;
	$berg   = '';
	$tal    = '';
	foreach ( $d['spiele'] as $s ) {
		$berg               .= $s['stand'] > 0 ? 'M' . $s['x'] . ' ' . $null . 'v-' . $s['stand'] . 'h1V' . $null . 'z' : '';
		$tal                .= $s['stand'] < 0 ? 'M' . $s['x'] . ' ' . $null . 'v' . -$s['stand'] . 'h1V' . $null . 'z' : '';
		$oben                = $d['oben'] + .5 - max( $s['stand'], $s['davor'] );
		$h                   = 'u' === $s['art'] ? $strich : 1;
		$pfad[ $s['art'] ] .= 'M' . round( $s['x'] + $rand, 2 ) . ' ' . round( $oben - ( 'u' === $s['art'] ? $strich / 2 : 0 ), 2 ) . 'h' . ( 1 - 2 * $rand ) . 'v' . round( $h, 2 ) . 'h-' . ( 1 - 2 * $rand ) . 'z';
		$jahre              .= $vor && $vor['saison'] !== $s['saison'] && $vor['zeit'] === $s['zeit'] ? 'M' . $s['x'] . ' 0V' . $hoehe : '';
		$zweite             .= 2 === $s['liga'] ? 'M' . $s['x'] . ' 0h1V' . $hoehe . 'h-1z' : '';
		$vor                 = $s;
	}
	$linien = '';
	foreach ( dct_bank_marken( $d['oben'], $d['unten'] ) as $m ) {
		$linien .= $m ? 'M0 ' . ( $d['oben'] + .5 - $m ) . 'H' . $d['breit'] : '';
	}
	return '<svg' . ( count( $d['spiele'] ) > 90 ? ' class="ist-lang"' : '' ) . ' viewBox="0 0 ' . $d['breit'] . ' ' . $hoehe . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
		. ( $zweite ? '<path class="bank__zweite" d="' . $zweite . '"/>' : '' ) . '<path class="bank__berg" d="' . $berg . '"/><path class="bank__tal" d="' . $tal . '"/><path class="bank__linie" d="' . $linien . $jahre . '"/><path class="bank__null" d="M0 ' . ( $d['oben'] + .5 ) . 'H' . $d['breit'] . '"/>'
		. implode( '', array_map( fn( $art ) => $pfad[ $art ] ? '<path class="ist-' . $art . '" d="' . $pfad[ $art ] . '"/>' : '', array_keys( $pfad ) ) ) . '</svg>';
}

/** Wo welche Saison anfängt: array( x zwischen 0 und 1, „65/66“, Klasse ). Was am Handy zu eng stünde, bekommt „ist-breit“. */
function dct_bank_jahre( $d ) {
	$aus  = array();
	$eng  = -1;
	$weit = -1;
	$vor  = null;
	foreach ( $d['spiele'] as $s ) {
		if ( ! $vor || $vor['saison'] !== $s['saison'] || $vor['zeit'] !== $s['zeit'] ) {
			$x = $s['x'] / $d['breit'];
			if ( $x - $weit >= .055 && $x < .97 ) {
				$schmal = $x - $eng < .15 || $x > .9;
				if ( $schmal && 1 === count( $aus ) && $x < .15 ) {
					// Fing einer mitten in der Saison an, weicht deren kurzes Stück der ersten ganzen.
					$aus[0][2] = 'ist-breit';
					$schmal    = false;
				}
				$aus[]  = array( $x, substr( dct_torjaeger_zeit( $s['saison'] ), 2 ), $schmal ? 'ist-breit' : '' );
				$weit   = $x;
				$eng    = $schmal ? $eng : $x;
			}
		}
		$vor = $s;
	}
	return $aus;
}

/** Was js/bank.js braucht, je Spiel: x, y, Ergebnis, Gegner, Text darunter, Adresse. */
function dct_bank_daten( $d ) {
	return array_map( function ( $s ) use ( $d ) {
		list( $x, $y ) = dct_bank_ort( $s, $d );
		return array( round( $x * 100, 2 ), round( $y * 100, 2 ), $s['tore'] . ':' . $s['gegen'], dct_gegen( $s ), dct_fest( dct_bank_danach( $s ) ), dct_zettel_am( $s['datum'] ) );
	}, $d['spiele'] );
}

/** „14. August 1965. Bilanz bis hierhin: 1 Sieg, 0 Remis, 0 Niederlagen“ */
function dct_bank_danach( $s ) {
	return wp_date( 'j. F Y', $s['datum'] ) . '. Bilanz bis hierhin: ' . dct_menge( $s['bis'][0], 'Sieg', 'Siege' ) . ', ' . $s['bis'][1] . ' Remis, ' . dct_menge( $s['bis'][2], 'Niederlage', 'Niederlagen' );
}

/** Der ganze Spielzettel zu einem Spiel, mit der Torfolge. Null, wenn er fehlt. */
function dct_bank_zettel( $s ) {
	$tag = dct_tag( $s['datum'] );
	foreach ( dct_zettel( $s['saison'] ) as $z ) {
		if ( (bool) $z['pokal'] === ! empty( $s['wett'] ) && dct_tag( $z['zeit'] ) === $tag ) {
			return $z;
		}
	}
	return null;
}

/** Wohin es weitergeht: seine Zeit als Spieler. */
function dct_bank_wege( $b ) {
	$id = dct_duell_kurz( $b['name'] );
	$e  = dct_gladbacher()[ $id ] ?? null;
	if ( 'hennes-weisweiler' === $id ) {
		return array( array( dct_spielzeit_url( 1964 ), 'Sein erstes ganzes Jahr: der Aufstieg 1965' ) );
	}
	if ( ! $e || ! dct_gladbacher_url( $id ) ) {
		return array();
	}
	return array( array( dct_gladbacher_url( $id ), 'Als Spieler: ' . ( $e['sp'] ? dct_menge( $e['sp'], 'Ligaspiel', 'Ligaspiele' ) . ' für Gladbach' : 'seine Zeit in Gladbach' ) ) );
}

/** Ein Foto, auf dem er zu sehen ist, am liebsten aus seiner Amtszeit. Die Regeln sind dieselben wie bei den Torjägern. */
function dct_bank_foto( $b ) {
	$von  = $b['zeiten'][0]['spiele'][0]['datum'];
	$bis  = end( end( $b['zeiten'] )['spiele'] )['datum'];
	$eins = dct_torseite_foto( array( 'name' => $b['name'], 'erst' => array( 'zeit' => $von ), 'letzt' => array( 'zeit' => $bis ) ) );
	return $eins ? $eins : dct_lager_trainer( $b['name'], (int) wp_date( 'Y', $von ), (int) wp_date( 'Y', $bis ) );
}

/* ---------- Titel, Beschreibung und Adresse für Suchmaschinen und geteilte Links ---------- */

/** „56 Ligaspiele, davon 34 in der 2. Liga, 21 Siege, 0,59 Punkte je Bundesligaspiel.“ Der Schnitt gilt nur für die Bundesliga. */
function dct_bank_beschreibung( $b ) {
	$spiele = array_merge( ...array_column( $b['zeiten'], 'spiele' ) );
	$siege  = count( array_filter( $spiele, fn( $s ) => 3 === $s['punkte'] ) );
	$zweite = count( array_filter( $spiele, fn( $s ) => 2 === $s['liga'] ) );
	return $b['name'] . ' als Trainer von Borussia Mönchengladbach: ' . count( $spiele ) . ' Ligaspiele, ' . ( $zweite ? "davon $zweite in der 2. Liga, " : '' ) . dct_menge( $siege, 'Sieg', 'Siege' ) . ', ' . number_format( dct_bank_schnitt( $b ), 2, ',', '' ) . ' Punkte je Bundesligaspiel. ' . ( $zweite ? 'Alle Ergebnisse.' : 'Jedes Ergebnis, alle Torschützen.' );
}
function dct_bank_kopf() {
	return is_page( 'trainer' ) && ! is_404() ? dct_bank_gewaehlt() : array();
}
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$b = $post && 'trainer' === $post->post_name ? dct_bank_kopf() : array();
	return $b ? $b['name'] . ' als Gladbach-Trainer: Bilanz und Ergebnisse' : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$b = 'trainer' === $post->post_name ? dct_bank_kopf() : array();
	return $b ? dct_bank_url( $b['name'] ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$b     = dct_bank_kopf();
	$offen = false;
	if ( ! $b ) {
		return $wert;
	}
	$text = dct_bank_beschreibung( $b );
	return $einzeln ? $text : array( $text );
}, 10, 4 );
add_filter( 'dcw_seo_graph', function ( $graph ) {
	$b = dct_bank_kopf();
	foreach ( $b ? $graph : array() as $i => $teil ) {
		if ( 'WebPage' === ( $teil['@type'] ?? '' ) ) {
			$graph[ $i ]['about'] = array_values( array_filter( array( array( '@type' => 'Person', '@id' => dct_bank_url( $b['name'] ) . '#person', 'name' => $b['name'], 'jobTitle' => 'Fußballtrainer' ), $teil['about'] ?? array() ) ) );
		}
	}
	return $graph;
} );
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'trainer', new DCT_Sitemap( 'trainer', fn() => dct_seite_url( 'trainer' ) ? array_map( fn( $b ) => dct_bank_url( $b['name'] ), array_values( dct_bank_alle() ) ) : array() ) );
	}
} );

/** Alle Amtszeiten als Linien vom selben Start aus, dazu wer herausragt. Wer nur aushalf, fehlt. */
function dct_bank_treppen() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$liste = array();
	foreach ( dct_trainer_amtszeiten() as $a ) {
		if ( count( $a['spiele'] ) < 2 ) {
			continue;
		}
		$stand = 0;
		$hoch  = 0;
		$tief  = 0;
		$kette = '';
		foreach ( $a['spiele'] as $s ) {
			$kette .= array( 'n', 'u', '', 's' )[ $s['punkte'] ];
			$stand += array( -1, 0, 0, 1 )[ $s['punkte'] ];
			$hoch   = max( $hoch, $stand );
			$tief   = min( $tief, $stand );
		}
		$t       = dct_trainer_liste()[ $a['nr'] ];
		$liste[] = array(
			'nr'     => $a['nr'],
			'name'   => $a['name'],
			'nach'   => $a['kurz'],
			'jahre'  => intdiv( $t[2], 10000 ) . ( $t[3] ? ( intdiv( $t[2], 10000 ) === intdiv( $t[3], 10000 ) ? '' : ' bis ' . intdiv( $t[3], 10000 ) ) : ' bis heute' ),
			'zeit'   => $a['zeit'],
			'bilanz' => $a['bilanz'],
			'ab'     => $t[2],
			'da'     => ! $t[3],
			'kette'  => $kette,
			'n'      => strlen( $kette ),
			'hoch'   => $hoch,
			'tief'   => $tief,
			'ende'   => $stand,
			'url'    => dct_bank_url( $a['name'] ),
		);
	}
	$neu = array_filter( $liste, fn( $t ) => $t['ab'] > 19870630 );
	usort( $neu, fn( $a, $b ) => $b['hoch'] <=> $a['hoch'] );
	$ende = array_column( $liste, 'ende' );
	$aus  = array(
		'liste' => $liste,
		'wahl'  => $neu[0] ?? $liste[0],
		'lang'  => array_values( array_filter( $liste, fn( $t ) => $t['ab'] > 19870630 && $t['n'] > 100 ) ),
		'breit' => max( array_column( $liste, 'n' ) ),
		'oben'  => max( array_column( $liste, 'hoch' ) ) + 1,
		'unten' => min( array_column( $liste, 'tief' ) ) - 1,
		'fest'  => array_merge( array_filter( $liste, fn( $t ) => $t['ab'] < 19870701 ), array( $liste[ array_search( min( $ende ), $ende, true ) ] ) ),
	);
	return $aus;
}

/** Eine Amtszeit als Linie: Sieg schräg hoch, Niederlage schräg runter, Remis geradeaus. */
function dct_bank_linie( $t, $oben ) {
	return 'M0 ' . $oben . strtr( $t['kette'], array( 's' => 'l1-1', 'u' => 'h1', 'n' => 'l1 1' ) );
}

/** „153 Ligaspiele. Im besten Moment 31 Siege mehr als Niederlagen, am Ende 25.“ */
function dct_bank_treppe_satz( $t ) {
	$ende = dct_bank_stand( $t['ende'] );
	return ucfirst( $t['zeit'] ) . '. ' . $t['n'] . ' Ligaspiele: ' . dct_menge( $t['bilanz'][0], 'Sieg', 'Siege' ) . ', ' . $t['bilanz'][1] . ' Remis, ' . dct_menge( $t['bilanz'][2], 'Niederlage', 'Niederlagen' ) . '. '
		. ( $t['hoch'] > max( 1, $t['ende'] ) ? 'Im besten Moment ' . dct_bank_stand( $t['hoch'] ) . ', ' . ( $t['da'] ? 'jetzt ' : 'am Ende ' ) . ( $t['ende'] > 0 ? dct_zahlwort( $t['ende'] ) : $ende ) : ( $t['da'] ? 'Bisher ' : 'Am Ende ' ) . $ende ) . '.';
}

/** Der Abschnitt auf „Alle Trainer“. */
function dct_bank_treppen_html() {
	$d     = dct_bank_treppen();
	$w     = $d['wahl'];
	$hoehe = $d['oben'] - $d['unten'];
	$ort   = fn( $t ) => '--x:' . round( $t['n'] / $d['breit'] * 100, 2 ) . '%;--y:' . round( ( $d['oben'] - $t['ende'] ) / $hoehe * 100, 2 ) . '%';
	$alle  = '';
	foreach ( $d['liste'] as $t ) {
		$alle .= dct_bank_linie( $t, $d['oben'] );
	}
	$gitter = '';
	$marken = '';
	foreach ( dct_bank_marken( $d['oben'], $d['unten'] ) as $m ) {
		$gitter .= $m ? 'M0 ' . ( $d['oben'] - $m ) . 'H' . $d['breit'] : '';
		$marken .= '<span style="--y:' . round( ( $d['oben'] - $m ) / $hoehe * 100, 2 ) . '%">' . ( $m > 0 ? '+' . $m : ( $m ? '−' . -$m : '0' ) ) . '</span>';
	}
	$achse = '';
	for ( $i = 100; $i < $d['breit']; $i += 100 ) {
		$gitter .= 'M' . $i . ' 0V' . $hoehe;
		$achse  .= '<span style="--x:' . round( $i / $d['breit'] * 100, 2 ) . '%">' . $i . '</span>';
	}
	$namen = '';
	foreach ( $d['fest'] as $t ) {
		$namen .= '<span class="treppen__name' . ( $t['ende'] < 0 ? ' ist-neben' : '' ) . '" data-nr="' . $t['nr'] . '" style="' . $ort( $t ) . '">' . esc_html( $t['nach'] ) . '</span>';
	}
	$felder = '';
	$daten  = array();
	foreach ( $d['liste'] as $t ) {
		$felder .= '<option value="' . $t['nr'] . '"' . selected( $t['nr'], $w['nr'], false ) . '>' . esc_html( $t['nach'] . ', ' . $t['jahre'] ) . '</option>';
		$daten[] = array( $t['nr'], $t['nach'], $t['name'], $t['kette'], dct_fest( dct_bank_treppe_satz( $t ) ), $t['url'] );
	}
	$lang = dct_aufzaehlung( array_column( $d['lang'], 'nach' ) );
	return '<section class="treppen" aria-labelledby="t-treppen"><div class="treppen__text"><h2 id="t-treppen">' . esc_html( 'Seit 1987 kam keiner höher als ' . $w['nach'] ) . '</h2>'
		. '<p>' . esc_html( 'Hier fangen alle bei null an. Ein Sieg geht eine Stufe hoch, eine Niederlage eine Stufe runter. Weisweiler, Lattek und Heynckes hatten Zeit.' . ( $lang ? ' Danach ' . ( 1 === count( $d['lang'] ) ? 'kam nur noch ' : 'kamen nur noch ' ) . $lang . ' auf mehr als 100 Ligaspiele am Stück.' : '' ) ) . '</p></div>'
		. '<div class="treppen__wer"><p class="treppen__kopf"><b data-name>' . esc_html( $w['name'] ) . '</b></p><p data-satz>' . esc_html( dct_bank_treppe_satz( $w ) ) . '</p><p><a class="pfeil" data-weg href="' . esc_url( $w['url'] ) . '">Jedes Spiel unter <span data-wen>' . esc_html( $w['nach'] ) . '</span></a></p>'
		. '<p class="torjaeger__auswahl mit-js"><button type="button" data-schritt="-1" aria-label="Ein Trainer früher"><i class="winkel winkel--links"></i></button><label><span class="screen-reader-text">Trainer</span><select data-wahl autocomplete="off">' . $felder . '</select></label><button type="button" data-schritt="1" aria-label="Ein Trainer später"><i class="winkel"></i></button></p><p class="screen-reader-text" role="status" data-ansage></p></div>'
		. '<div class="treppen__bild" aria-hidden="true"><p class="bank__marken">' . $marken . '</p><div class="treppen__feld" data-oben="' . $d['oben'] . '" data-hoehe="' . $hoehe . '" data-breit="' . $d['breit'] . '"><svg viewBox="0 0 ' . $d['breit'] . ' ' . $hoehe . '" preserveAspectRatio="none" focusable="false"><path class="bank__linie" d="' . $gitter . '"/><path class="bank__null" d="M0 ' . $d['oben'] . 'H' . $d['breit'] . '"/><path class="treppen__alle" d="' . $alle . '"/><path class="treppen__eine" d="' . dct_bank_linie( $w, $d['oben'] ) . '"/></svg>' . $namen
		. '<span class="treppen__name ist-wahl' . ( $w['n'] < .75 * $d['breit'] ? ' ist-neben' : '' ) . '" style="' . $ort( $w ) . '">' . esc_html( $w['nach'] ) . '</span></div><p class="treppen__achse"><span style="--x:0%">Spiel 1</span>' . $achse . '</p></div>'
		. '<script type="application/json" id="t-daten">' . wp_json_encode( $daten, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script></section>';
}
