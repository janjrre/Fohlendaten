<?php
/**
 * Rätsel des Tages: Welche Saison war das? Zu sehen ist Gladbachs Weg durch die Tabelle, vier Versuche,
 * nach jedem falschen ein Hinweis. Alle Leser bekommen am selben Tag dieselbe Saison.
 *
 * Jede Spielzeit in der Bundesliga kommt einmal dran, bevor sich eine wiederholt. Gespielt wird im Browser,
 * der eigene Stand bleibt auf dem Gerät.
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
	$seite = get_page_by_path( 'raetsel' );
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
	return '<section class="raetselband" aria-labelledby="raetsel-titel" data-raetsel-nr="' . (int) $r['nr'] . '"><div class="raetselband__innen"><div><p class="rubrik">Rätsel des Tages</p><h2 class="ueberschrift" id="raetsel-titel">' . esc_html( get_the_title( $seite ) ) . '</h2>'
		. '<p data-raetsel-text>Die Linie zeigt Gladbachs Weg durch die Tabelle. Du hast vier Versuche.</p><p><a class="knopf" href="' . $url . '">Mitraten</a></p></div>'
		. '<a href="' . $url . '" tabindex="-1" aria-hidden="true">' . dct_raetsel_linie( $r['zeit'], false ) . '</a></div></section>';
}
