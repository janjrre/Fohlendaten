<?php
/**
 * Der Spielzettel vor dem Anpfiff: Chancen aus demselben Modell wie „Steigt Gladbach ab?“, Form und Vergleich.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Wie wahrscheinlich eine Mannschaft null, ein, zwei … zwölf Tore schießt, wenn sie im Schnitt auf $soll kommt.
 *
 * Wie in den 20.000 Durchläufen schwankt die Stärke jeder Mannschaft. Statt zu würfeln, wird hier über 21 gleich
 * wahrscheinliche Stufen gemittelt.
 */
function dct_tore_verteilt( $soll ) {
	static $stufen = null;
	if ( null === $stufen ) {
		// Mittelpunkte von 21 gleich großen Teilen der Normalverteilung.
		$z      = array( -1.9808, -1.4652, -1.1800, -.9674, -.7916, -.6375, -.4972, -.3661, -.2404, -.1191, 0, .1191, .2404, .3661, .4972, .6375, .7916, .9674, 1.1800, 1.4652, 1.9808 );
		$sigma  = DCT_PROGNOSE['streuung'] * M_SQRT2;
		$stufen = array_map( fn( $w ) => exp( $sigma * $w - $sigma * $sigma / 2 ), $z );
	}
	$aus = array_fill( 0, 13, 0 );
	foreach ( $stufen as $f ) {
		$p = exp( -$soll * $f );
		for ( $k = 0; $k < 13; $k++ ) {
			$aus[ $k ] += $p / count( $stufen );
			$p         *= $soll * $f / ( $k + 1 );
		}
	}
	return $aus;
}

/**
 * Sieg Heimteam, Unentschieden, Sieg Gäste als Anteile, aus den erwarteten Toren beider Mannschaften.
 */
function dct_spiel_chancen( $heim, $gast ) {
	$g = dct_tore_verteilt( $gast );
	$c = array( 0, 0, 0 );
	foreach ( dct_tore_verteilt( $heim ) as $i => $p ) {
		foreach ( $g as $j => $q ) {
			$c[ $i > $j ? 0 : ( $i === $j ? 1 : 2 ) ] += $p * $q;
		}
	}
	return array_map( fn( $w ) => $w / array_sum( $c ), $c );
}

/**
 * Die Spiele, zu denen es vor dem Anpfiff schon einen Spielzettel gibt: das nächste und alle in den acht Tagen danach.
 * Läuft ein Spiel oder fehlt sein Ergebnis, bleibt es dabei. Nach zwei Tagen gilt es als „offen“: verlegt oder vergessen.
 */
function dct_zettel_kommende() {
	$aus = array();
	$bis = 0;
	foreach ( dct_saison()['spiele'] ?? array() as $s ) {
		if ( $s['tore'] ) {
			continue;
		}
		// Ab dem ersten Spiel ohne festen Termin ist auch das Datum dahinter nur ein Platzhalter.
		if ( ! ( $s['fest'] ?? true ) || ( $bis && $s['zeit'] > $bis ) ) {
			break;
		}
		$offen = ! dct_offen( $s );
		$bis   = $bis || $offen ? $bis : max( time(), $s['zeit'] ) + 8 * DAY_IN_SECONDS;

		$aus[ dct_zettel_kurz( $s ) ] = array( 'offen' => $offen ) + $s;
	}
	return $aus;
}

/**
 * Was die Rechnung zu einem Ligaspiel sagt, von Gladbach aus gesehen: Sieg, Remis, Niederlage als Anteile, dazu die
 * Abstiegsgefahr nach jedem Ausgang. Null ohne Prognose, also auch im Pokal.
 */
function dct_vorschau_chancen( $s ) {
	$p = $s['pokal'] ? null : dct_prognose();
	foreach ( $p['rest'] ?? array() as $i => $r ) {
		if ( $r[0] !== ( $s['heim'] ? DCT_VEREIN : $s['gegner_id'] ) || $r[1] !== ( $s['heim'] ? $s['gegner_id'] : DCT_VEREIN ) ) {
			continue;
		}
		$c  = dct_spiel_chancen( $r[3], $r[4] );
		$ab = isset( $p['spiele'][ $i ] ) ? array_column( $p['spiele'][ $i ], 0 ) : null;
		// Gerundet sollen die drei Zahlen zusammen 100 ergeben. Was übrig bleibt, trägt das Remis.
		$sieg = (int) round( 100 * $c[ $s['heim'] ? 0 : 2 ] );
		$nied = (int) round( 100 * $c[ $s['heim'] ? 2 : 0 ] );
		return array(
			'chancen' => array( $sieg, 100 - $sieg - $nied, $nied ),
			'genau'   => $c[ $s['heim'] ? 0 : 2 ],
			'ab'      => $ab ? ( $s['heim'] ? $ab : array_reverse( $ab ) ) : null,
			'jetzt'   => $p['vereine'][ DCT_VEREIN ]['ab'],
		);
	}
	return null;
}

/**
 * Sieg, Remis und Niederlage als Balken mit drei Feldern.
 */
function dct_chancen_html( $chancen ) {
	$html = '';
	$wort = '';
	// Die Breite kommt allein aus der Zahl. Die Wörter stehen darunter, sonst würden sie schmale Felder aufdrücken.
	foreach ( array( 's' => 'Sieg', 'u' => 'Remis', 'n' => 'Niederlage' ) as $k => $w ) {
		$z     = (int) array_shift( $chancen );
		$html .= '<li class="ist-' . $k . '" style="flex-grow:' . $z . '"><b>' . $z . '</b> <span class="screen-reader-text">' . $w . '</span></li>';
		$wort .= '<span class="ist-' . $k . '">' . $w . '</span>';
	}
	return '<ol class="chancen">' . $html . '</ol><p class="chancen__namen" aria-hidden="true">' . $wort . '</p>';
}

function dct_vorschau_titel( $s ) {
	$c = dct_vorschau_chancen( $s );
	return $c ? ( $c['chancen'][0] > 50 ? "Gladbach gewinnt zu {$c['chancen'][0]}\u{a0}Prozent" : "{$c['chancen'][0]}\u{a0}Prozent Siegchance gegen " . $s['gegner'] ) : dct_zettel_paarung( $s );
}

/** Fotos vom Borussia-Park für die Spiele dort: abends unter Flutlicht, am Tag bei Licht. Von Spieltag zu Spieltag ein anderes. */
const DCT_VORSCHAU_PARK = array(
	'abend' => array( 'park2012-hsv', 'park2005-flutlicht', 'park2006-abend', 'park2013-lazio' ),
	'tag'   => array( 'park2021-luftbild', 'park2006-dortmund', 'park2019-luftbild', 'park2004-hsv' ),
);

/** Das Stadion, in dem das nächste Spiel stattfindet: array( Kürzel, '' ) für dct_lager_figur() oder null. Auswärts ist es das neueste Foto. */
function dct_vorschau_ort_foto( $z ) {
	$tag   = dct_tag( $z['zeit'] );
	$dahin = dct_lager_stadien()['neutral'][ $tag ] ?? '';
	if ( $z['heim'] && ! $dahin ) {
		$liste = DCT_VORSCHAU_PARK[ (int) wp_date( 'G', $z['zeit'] ) > 16 ? 'abend' : 'tag' ];
		$k     = $liste[ (int) $z['nummer'] % count( $liste ) ];
		return isset( dct_lager()[ $k ] ) ? array( $k, '' ) : null;
	}
	$orte = array_filter( dct_lager_stadien()[ dct_archiv_verein( $z['gegner'] ) ?: $z['gegner'] ] ?? array(), fn( $o ) => 2100 === $o[2] );
	$orte = $dahin ? array( $dahin ) : array_column( $orte, 0 );
	$da   = array_filter( dct_lager(), fn( $f ) => $f['wo'] && in_array( $f['wo'], $orte, true ) && $f['b'] >= 900 && $f['b'] > $f['h'] );
	uasort( $da, fn( $a, $b ) => strcmp( $b['tag'], $a['tag'] ) );
	return $da ? array( (string) array_key_first( $da ), '' ) : null;
}

/**
 * Was auf der Seite steht, für Titel und Link: „Chancen, Form und Vergleich“, im Pokal weniger.
 */
function dct_vorschau_inhalt( $s ) {
	return $s['pokal'] ? 'Form und alle Duelle' : ( empty( $s['offen'] ) && dct_vorschau_chancen( $s ) ? 'Chancen, Form und Vergleich' : 'Form und Vergleich' );
}

/**
 * Der letzte Sieg gegen diesen Gegner am selben Ort und was seitdem war, in höchstens zwei Sätzen.
 */
function dct_vorschau_satz( $s ) {
	$name = dct_gegner_heute( dct_archiv_verein( $s['gegner'] ) ?: $s['gegner'] );
	$dort = array_values( array_filter( dct_alle_spiele(), fn( $x ) => $x['heim'] === $s['heim'] && dct_gegner_heute( $x['gegner'] ) === $name ) );
	$wer  = dct_gegner_den( $name );
	$n    = count( $dort );
	if ( ! $n ) {
		return 'In der Liga hat Gladbach ' . ( $s['heim'] ? 'zu Hause' : 'auswärts' ) . " noch nie gegen $wer gespielt.";
	}
	$seit = 0;
	$nied = 0;
	foreach ( array_reverse( $dort ) as $x ) {
		if ( $x['tore'] > $x['gegen'] ) {
			$am   = ( $x['sicher'] ? 'am ' : 'im ' ) . wp_date( $x['sicher'] ? 'j. F Y' : 'F Y', $x['datum'] );
			$satz = 'Den letzten ' . ( $s['heim'] ? 'Heimsieg' : 'Auswärtssieg' ) . " gegen $wer gab es $am, ein {$x['tore']}:{$x['gegen']}.";
			return $satz . ( $seit > 1 && $nied === $seit ? ' Die ' . dct_zahlwort( $seit ) . ' ' . ( $s['heim'] ? 'Heimspiele' : 'Auswärtsspiele' ) . ' danach gingen verloren.' : ( $seit > 1 ? ' Seitdem reichte es in ' . dct_zahlwort( $seit ) . ' Spielen nicht mehr.' : '' ) );
		}
		++$seit;
		$nied += (int) ( $x['tore'] < $x['gegen'] );
	}
	return ( $s['heim'] ? 'Zu Hause' : 'Auswärts' ) . " hat Gladbach gegen $wer noch nie gewonnen" . ( 1 === $n ? ', es gab aber erst ein Spiel.' : '. ' . dct_mal( $n, true ) . ' hat es nicht gereicht.' );
}

/**
 * Die Ligaspiele einer Mannschaft aus ihrer Sicht, das jüngste zuerst: Gegner, heim, Stand, Minuten mit Vorzeichen.
 */
function dct_vorschau_spiele( $id, $l ) {
	$aus = array();
	foreach ( array_reverse( $l['spiele'] ) as $s ) {
		if ( $s['heim'] !== $id && $s['gast'] !== $id ) {
			continue;
		}
		$heim  = $s['heim'] === $id;
		$stand = dct_liga_stand( $s, DCT_ABPFIFF );
		$aus[] = array(
			'gegner' => $l['vereine'][ $heim ? $s['gast'] : $s['heim'] ] ?? '',
			'heim'   => $heim,
			'stand'  => $heim ? $stand : array_reverse( $stand ),
			'tore'   => $heim ? $s['tore'] : array_map( fn( $m ) => -$m, $s['tore'] ),
			'luecke' => ! empty( $s['luecke'] ),
		);
	}
	return $aus;
}

/**
 * Vergleich beider Mannschaften, Zeilen mit Wort, Wert Heim, Wert Gast und wer besser ist (0, 1 oder null).
 */
function dct_vorschau_vergleich( $s, $l ) {
	$ids   = $s['heim'] ? array( DCT_VEREIN, $s['gegner_id'] ) : array( $s['gegner_id'], DCT_VEREIN );
	$tab   = dct_liga_tabelle( $l );
	$werte = array();
	foreach ( $ids as $i => $id ) {
		$platz  = array_search( $id, array_column( $tab, 'id' ), true );
		$spiele = dct_vorschau_spiele( $id, $l );
		if ( false === $platz || ! $spiele ) {
			return array();
		}
		$n       = count( $spiele );
		$ganz    = array_filter( $spiele, fn( $x ) => ! $x['luecke'] );
		$dort    = array_filter( $spiele, fn( $x ) => $x['heim'] === ! $i );
		$punkte  = fn( $liste ) => array_sum( array_map( fn( $x ) => dct_punkte( ...$x['stand'] ), $liste ) );
		$spaet   = array_merge( ...array_column( $ganz, 'tore' ) );
		$werte[] = array(
			'platz' => $platz + 1,
			'tore'  => $tab[ $platz ]['tore'] / $n,
			'gegen' => $tab[ $platz ]['gegen'] / $n,
			'zahl'  => $n,
			'ganz'  => count( $ganz ),
			'vorn'  => array_sum( array_map( fn( $x ) => dct_abschnitte_summe( dct_abschnitte( $x['tore'] ) )[1], $ganz ) ) / max( 1, count( $ganz ) ),
			'form'  => $punkte( array_slice( $spiele, 0, 5 ) ),
			'dort'  => $dort ? $punkte( $dort ) / count( $dort ) : null,
			'spaet' => array( count( array_filter( $spaet, fn( $m ) => $m > 75 ) ), count( array_filter( $spaet, fn( $m ) => $m < -75 ) ) ),
		);
	}
	list( $a, $b ) = $werte;
	$komma         = fn( $w ) => number_format( $w, 1, ',', '' );
	$zeile         = fn( $wort, $x, $y, $wie, $mehr = true ) => array( $wort, $wie( $x ), $wie( $y ), $wie( $x ) === $wie( $y ) ? null : ( ( $x > $y ) === $mehr ? 0 : 1 ) );
	$aus           = array(
		$zeile( 'Tabellenplatz', $a['platz'], $b['platz'], fn( $w ) => $w . '.', false ),
		$zeile( min( $a['zahl'], $b['zahl'] ) < 5 ? 'Punkte bisher' : 'Punkte aus den letzten fünf Spielen', $a['form'], $b['form'], 'strval' ),
		$zeile( 'Tore je Spiel', $a['tore'], $b['tore'], $komma ),
		$zeile( 'Gegentore je Spiel', $a['gegen'], $b['gegen'], $komma, false ),
	);
	if ( null !== $a['dort'] && null !== $b['dort'] ) {
		$aus[] = $zeile( 'Punkte je Spiel, ' . ( $s['heim'] ? 'Gladbach' : $s['gegner'] ) . ' zu Hause, ' . ( $s['heim'] ? $s['gegner'] : 'Gladbach' ) . ' auswärts', $a['dort'], $b['dort'], $komma );
	}
	// Fehlt nur zu einem Spiel die Torfolge, stimmt der Schnitt trotzdem. Die späten Tore stimmen nur vollständig.
	if ( $a['ganz'] > .7 * $a['zahl'] && $b['ganz'] > .7 * $b['zahl'] ) {
		$aus[] = $zeile( 'Minuten in Führung je Spiel', $a['vorn'], $b['vorn'], fn( $w ) => (string) round( $w ) );
	}
	if ( $a['ganz'] === $a['zahl'] && $b['ganz'] === $b['zahl'] ) {
		$x     = $a['spaet'][0] - $a['spaet'][1];
		$y     = $b['spaet'][0] - $b['spaet'][1];
		$aus[] = array( 'Tore ab der 76. Minute', implode( ':', $a['spaet'] ), implode( ':', $b['spaet'] ), $x === $y ? null : ( $x > $y ? 0 : 1 ) );
	}
	return $aus;
}

/**
 * Die letzten fünf Ligaspiele einer Mannschaft als Streifen.
 */
function dct_vorschau_form( $id, $l ) {
	$html = '';
	foreach ( array_reverse( array_slice( dct_vorschau_spiele( $id, $l ), 0, 5 ) ) as $s ) {
		$html .= '<li><div><span>' . esc_html( $s['gegner'] ) . ' <small>' . ( $s['heim'] ? 'H<span class="screen-reader-text">eimspiel</span>' : 'A<span class="screen-reader-text">uswärtsspiel</span>' ) . '</small></span>'
			. ( $s['luecke'] ? '<span class="fuehrung__fehlt">Torminuten fehlen</span>' : dct_streifen( $s['tore'] ) )
			. '<b>' . (int) $s['stand'][0] . ':' . (int) $s['stand'][1] . '</b></div></li>';
	}
	return $html ? '<ol class="fuehrung__liste">' . $html . '</ol>' : '';
}

/**
 * Wie oft Mannschaften mit so einer Siegchance dann gewonnen haben, aus derselben Prüfung wie auf „Überraschungen“: ein Satz.
 */
function dct_vorschau_probe( $anteil ) {
	$d = dct_chancen_datei();
	$k = (int) floor( $anteil * 10 );
	$s = $d['stufen'][ $k ] ?? null;
	if ( ! $s || $s[0] < 100 ) {
		return '';
	}
	return 'Geprüft an ' . number_format( $d['liga'], 0, ',', '.' ) . ' Bundesligaspielen seit 1965: Von den Mannschaften mit ' . ( $k ? $k * 10 . ' bis ' . ( $k * 10 + 9 ) : 'weniger als 10' ) . ' Prozent Siegchance gewannen ' . (int) round( 100 * $s[2] / $s[0] ) . ' von 100.';
}

/**
 * Link vom nächsten Spiel zu seinem Spielzettel, dazu die Chancen als Balken.
 */
function dct_vorschau_link( $n, $balken = true ) {
	foreach ( $n ? dct_zettel_kommende() : array() as $s ) {
		$url = $s['zeit'] === $n['zeit'] ? dct_zettel_url( $s ) : '';
		if ( $url ) {
			$c = $balken && $n['zeit'] > time() ? dct_vorschau_chancen( $s ) : null;
			return ( $c ? '<p class="chancen__wort">Chancen in Prozent</p>' . dct_chancen_html( $c['chancen'] ) : '' ) . '<p><a class="pfeil" href="' . esc_url( $url ) . '">' . esc_html( $n['zeit'] > time() ? dct_vorschau_inhalt( $s ) : 'Zum Spielzettel' ) . '</a></p>';
		}
	}
	return '';
}
