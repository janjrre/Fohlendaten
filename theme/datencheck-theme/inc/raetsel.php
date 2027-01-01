<?php
/**
 * Rätsel des Tages: Welche Saison war das? Zu sehen ist Gladbachs Weg durch die Tabelle, vier Versuche,
 * nach jedem falschen ein Hinweis. Alle Leser bekommen am selben Tag dieselbe Saison.
 *
 * Jede Spielzeit in der Bundesliga kommt einmal dran, bevor sich eine wiederholt. Gespielt wird im Browser,
 * der eigene Stand bleibt auf dem Gerät.
 *
 * Darunter zwei weitere: ein Gesicht (inc/werist.php) und ein Torjäger, von dem nur die Ligatore je Saison zu sehen sind.
 */
defined( 'ABSPATH' ) || exit;

const DCT_RAETSEL_START = '2027-01-06';

/**
 * Nummer des Rätsels. Am Starttag ist es 1, davor null oder kleiner.
 */
function dct_raetsel_nummer( $zeit = null ) {
	$tag = new DateTimeImmutable( wp_date( 'Y-m-d', $zeit ?? time() ) );
	return (int) ( new DateTimeImmutable( DCT_RAETSEL_START ) )->diff( $tag )->format( '%r%a' ) + 1;
}

/**
 * Die Spielzeiten, die vorkommen können: abgeschlossen und in der Bundesliga.
 */
function dct_raetsel_jahre() {
	return array_values( array_map( fn( $z ) => $z['jahr'], array_filter( dct_profil_zeiten(), fn( $z ) => ! $z['neu'] && 1 === $z['liga'] ) ) );
}

function dct_raetsel_jahr( $nr ) {
	$jahre = dct_raetsel_jahre();
	$n     = count( $jahre );
	if ( ! $n ) {
		return 0;
	}
	$runde = (int) floor( ( $nr - 1 ) / $n );
	usort( $jahre, fn( $a, $b ) => md5( "kull $runde $a" ) <=> md5( "kull $runde $b" ) );
	return $jahre[ $nr - 1 - $runde * $n ];
}

/**
 * Drei Hinweise, vom schweren zum leichten: array( Überschrift, Text ).
 */
function dct_raetsel_hinweise( $z ) {
	$aus  = array();
	$hoch = $z['spiele'];
	usort( $hoch, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'] ) );
	if ( $hoch && $hoch[0]['tore'] > $hoch[0]['gegen'] ) {
		$aus[] = array( 'Höchster Sieg', $hoch[0]['tore'] . ':' . $hoch[0]['gegen'] . ' ' . dct_gegen( $hoch[0] ) );
	}
	$vereine = array_values( array_filter( array_column( $z['tabelle'], 0 ), fn( $v ) => 'Gladbach' !== $v ) );
	if ( $vereine ) {
		$n     = count( $z['tabelle'] );
		$aus[] = array( 'Oben und unten', ( 1 === $z['platz'] ? 'Zweiter ' : 'Meister ' ) . $vereine[0] . ', ' . ( $z['platz'] === $n ? 'Vorletzter ' : 'Letzter ' ) . end( $vereine ) );
	}
	$wer = array();
	foreach ( dct_trainer_spiele() as $s ) {
		if ( $s['saison'] === $z['jahr'] ) {
			$wer[ dct_trainer_liste()[ $s['trainer'] ][0] ] = true;
		}
	}
	if ( $wer ) {
		$aus[] = array( 'Trainer', dct_aufzaehlung( array_keys( $wer ) ) );
	}
	return $aus;
}

/**
 * „Platz 4. Seit dem 9. Spiel immer unter den ersten vier.“ Steht der Endplatz schon im zweiten Satz, reicht der.
 */
function dct_raetsel_satz( $z ) {
	$rang  = dct_spielzeit_rang( $z );
	$kurve = dct_spielzeit_kurventitel( $z );
	$platz = 'Platz ' . $z['platz'];
	return ( str_replace( "\u{a0}", ' ', $rang ) === $platz && ( str_ends_with( $kurve, ' ' . $platz ) || str_contains( $kurve, ', am Ende ' ) ) ? '' : $rang . '. ' ) . $kurve . '.';
}

/**
 * Alles für die Seite und den Hinweis auf der Startseite, null ohne Daten.
 */
function dct_raetsel( $nr = null ) {
	$nr   = $nr ?? dct_raetsel_nummer();
	$jahr = dct_raetsel_jahr( $nr );
	$z    = $jahr ? dct_spielzeit( $jahr ) : null;
	return $z && $z['plaetze'] ? array( 'nr' => $nr, 'zeit' => $z, 'hinweise' => dct_raetsel_hinweise( $z ) ) : null;
}

/**
 * Die Linie durch die Tabelle ohne Jahreszahl, für Vorleseprogramme als Liste.
 */
function dct_raetsel_linie( $z, $lesen = true ) {
	$n    = count( $z['plaetze'] );
	$v    = (int) $z['vereine'];
	$text = array();
	foreach ( $z['plaetze'] as $i => $p ) {
		if ( 4 === $i % 5 || $n - 1 === $i ) {
			$text[] = 'nach ' . ( $i + 1 ) . ' Spielen Platz ' . $p;
		}
	}
	return '<div class="raetsel__linie" style="--p:' . round( ( end( $z['plaetze'] ) - .5 ) / $v * 100, 2 ) . '%"><svg viewBox="0 0 ' . $n . ' ' . $v . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="hilfe" d="M0 .5H' . $n . 'M0 ' . ( $v - .5 ) . 'H' . $n . '"/><path d="' . dct_platzlinie( $z['plaetze'] ) . '"/></svg>'
		. '<span aria-hidden="true" class="ist-oben">1.</span><span aria-hidden="true" class="ist-unten">' . $v . '.</span>'
		. ( $lesen ? '<p class="screen-reader-text">' . esc_html( ucfirst( implode( ', ', $text ) ) . '.' ) . '</p>' : '' ) . '</div>';
}

function dct_raetsel_seite() {
	$seite = dct_seite( 'raetsel' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * Grünes Band auf der Startseite, sobald es die Seite gibt.
 */
function dct_raetsel_hinweis() {
	$seite = dct_raetsel_seite();
	$r     = $seite ? dct_raetsel() : null;
	if ( ! $r ) {
		return '';
	}
	$url = esc_url( get_permalink( $seite ) );
	return '<section class="raetselband" aria-labelledby="raetsel-titel" data-raetsel-nr="' . (int) $r['nr'] . '"' . ( dct_werist( $r['nr'] ) ? ' data-gesicht' : '' ) . '><div class="raetselband__innen"><div><p class="rubrik">Rätsel des Tages</p><h2 class="ueberschrift" id="raetsel-titel">' . esc_html( get_the_title( $seite ) ) . '</h2>'
		. '<p data-raetsel-text>Die Linie zeigt Gladbachs Weg durch die Tabelle. Du hast vier Versuche.' . ( dct_werist( $r['nr'] ) ? ' Dazu gibt es jeden Tag ein Gesicht und einen Torjäger.' : '' ) . '</p><p><a class="knopf" href="' . $url . '">Mitraten</a></p></div>'
		. '<a href="' . $url . '" tabindex="-1" aria-hidden="true">' . dct_raetsel_linie( $r['zeit'], false ) . '</a></div></section>';
}

/** Wer im zweiten Rätsel vorkommen kann: ab 15 Bundesligatoren. Wer zuletzt noch traf, fehlt, sonst änderte ein Tor die Reihenfolge mitten am Tag. */
function dct_werwars_leute() {
	$fertig = array_column( array_filter( dct_profil_zeiten(), fn( $z ) => ! $z['neu'] ), 'jahr' );
	return $fertig ? array_filter( dct_torseiten(), fn( $s ) => $s['liga'] > 14 && $s['letzt']['saison'] < max( $fertig ) ) : array();
}

/**
 * Der gesuchte Torjäger des Tages mit elf anderen zur Wahl und drei Hinweisen, vom schweren zum leichten. Null, wenn zu wenige da sind.
 */
function dct_werwars( $nr = null ) {
	$nr    = $nr ?? dct_raetsel_nummer();
	$leute = dct_werwars_leute();
	$n     = count( $leute );
	if ( $n < 24 ) {
		return null;
	}
	$runde = (int) floor( ( $nr - 1 ) / $n );
	$kurz  = array_keys( $leute );
	usort( $kurz, fn( $a, $b ) => md5( "tor9387 $runde $a" ) <=> md5( "tor9387 $runde $b" ) );
	$kurz = $kurz[ $nr - 1 - $runde * $n ];
	$s    = $leute[ $kurz ];
	// Die anderen haben ähnlich viele Tore, sonst verriete schon die Summe die Lösung.
	$andere = array_diff_key( $leute, array( $kurz => 1 ) );
	uasort( $andere, fn( $a, $b ) => array( abs( log( $a['liga'] / $s['liga'] ) ), $a['wer'] ) <=> array( abs( log( $b['liga'] / $s['liga'] ) ), $b['wer'] ) );
	$andere = array_keys( array_slice( $andere, 0, 18, true ) );
	usort( $andere, fn( $a, $b ) => md5( "wahl $nr $a" ) <=> md5( "wahl $nr $b" ) );
	$wahl = array_intersect_key( $leute, array_flip( array_merge( array( $kurz ), array_slice( $andere, 0, 11 ) ) ) );
	uasort( $wahl, fn( $a, $b ) => strtolower( remove_accents( $a['wer'] ) ) <=> strtolower( remove_accents( $b['wer'] ) ) );
	return array( 'nr' => $nr, 'kurz' => $kurz, 'schuetze' => $s, 'wahl' => array_map( fn( $w ) => $w['name'], $wahl ), 'hinweise' => dct_werwars_hinweise( $s ) );
}

function dct_werwars_hinweise( $s ) {
	$aus = array();
	if ( $s['gegner'] ) {
		$aus[] = array( 'Liebster Gegner', $s['gegner'][0] . ', ' . dct_menge( $s['gegner'][1], 'Tor', 'Tore' ) );
	} elseif ( $s['pokal'] + $s['europa'] ) {
		$aus[] = array( 'Dazu im DFB-Pokal und Europapokal', dct_menge( $s['pokal'] + $s['europa'], 'Tor', 'Tore' ) );
	} else {
		$aus[] = array( 'Vom Elfmeterpunkt', $s['elfer'] ? dct_menge( $s['elfer'], 'Tor', 'Tore' ) : 'Kein Tor' );
	}
	$jahr = dct_torjaeger_beste( $s );
	$mit  = array_diff_key( dct_torjaeger_saison( $jahr ), array( $s['wer'] => 1 ) );
	$wer  = array_key_first( $mit );
	if ( null !== $wer ) {
		$aus[] = array( 'In seiner besten Saison traf auch', dct_torjaeger()[ $wer ]['name'] . ', ' . dct_mal( $mit[ $wer ] ) );
	}
	list( $von, $bis ) = array( wp_date( 'Y', $s['erst']['zeit'] ), wp_date( 'Y', $s['letzt']['zeit'] ) );
	$aus[]             = array( 'Bundesligatore für Gladbach', $von === $bis ? "nur $von" : 'zuerst ' . $von . ', zuletzt ' . $bis );
	return $aus;
}

/** Die Säulen ohne Jahreszahlen: von der ersten bis zur letzten Saison mit Tor, dazwischen auch die ohne. */
function dct_werwars_saeulen( $s ) {
	$jahre = array_keys( $s['saisons'] );
	$html  = '';
	$nr    = 0;
	foreach ( range( min( $jahre ), max( $jahre ) ) as $jahr ) {
		++$nr;
		$tore   = $s['saisons'][ $jahr ] ?? 0;
		$zweite = $tore && 1 !== dct_torjaeger_liga( $jahr );
		$html  .= '<li' . ( $zweite ? ' class="ist-zweite"' : '' ) . ' style="--t:' . $tore . '"><span class="screen-reader-text">' . $nr . '. Saison' . ( $zweite ? ' in der 2. Liga' : '' ) . ': ' . ( $tore ? '' : 'kein Tor' ) . '</span>' . ( $tore ? '<b>' . $tore . '</b>' : '' ) . '<i></i></li>';
	}
	return '<ol class="werwars__saeulen" style="--n:' . $nr . ';--max:' . max( $s['saisons'] ) . '">' . $html . '</ol>';
}
