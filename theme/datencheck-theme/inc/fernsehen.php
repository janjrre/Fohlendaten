<?php
/**
 * Wo ein Spiel live läuft. Die Sender hängen in der Liga nur am Wochentag und an der Anstoßzeit, deshalb rechnet die Seite sie aus.
 *
 * Quelle Bundesliga und 2. Liga: bundesliga.com/de/bundesliga/info/tv-plan, die Rechte gelten von 2025/26 bis 2028/29.
 * Quelle DFB-Pokal: Meldung des DFB vom 12. September 2025, die Rechte gelten von 2026/27 bis 2029/30.
 * Was zusätzlich frei bei RTL, Sat.1, ARD oder ZDF läuft, wird einzeln vergeben und lässt sich nicht ausrechnen.
 */
defined( 'ABSPATH' ) || exit;

const DCT_RECHTE_BIS = 2028;

/**
 * Der Sender eines Ligaspiels und ob es dazu eine Konferenz gibt: array( 'Sky und WOW', true ). Leer heißt: keine sichere Angabe.
 *
 * @param int  $zeit    Anstoß.
 * @param int  $liga    1 oder 2.
 * @param bool $englisch Ist der ganze Spieltag unter der Woche? Nachholspiele werden einzeln vergeben.
 */
function dct_sender( $zeit, $liga = 1, $englisch = false ) {
	$tag = (int) wp_date( 'N', $zeit );
	$uhr = (int) wp_date( 'Gi', $zeit );
	if ( 2 === $liga ) {
		return array( 'Sky und WOW' . ( 6 === $tag && 2030 === $uhr ? ', frei bei RTL' : '' ), false );
	}
	if ( 7 === $tag ) {
		return array( 'DAZN', false );
	}
	if ( 6 === $tag ) {
		return in_array( $uhr, array( 1530, 1830 ), true ) ? array( 'Sky und WOW', 1530 === $uhr ) : array( '', false );
	}
	if ( 5 === $tag ) {
		return array( 'Sky und WOW', false );
	}
	// Dienstag und Mittwoch läuft alles einzeln bei Sky und zusammen bei DAZN, am Donnerstag gibt es ein Spiel.
	return $englisch && $tag > 1 ? array( 'Sky und WOW', $tag < 4 ) : array( '', false );
}

/** Liegt ein Spieltag der Liga unter der Woche? $zeiten sind alle Anstöße des Spieltags. */
function dct_englische_woche( $zeiten ) {
	return count( array_filter( $zeiten, fn( $z ) => in_array( (int) wp_date( 'N', $z ), array( 2, 3, 4 ), true ) ) ) > 5;
}

/** „Live bei Sky und WOW, in der Konferenz bei DAZN“ zu einem Spiel aus dct_saison(), leer ohne sichere Angabe. */
function dct_fernsehen( $s ) {
	$d = dct_saison();
	if ( ! $s || ! $d || ! empty( $s['tore'] ) || $d['jahr'] > DCT_RECHTE_BIS || ! empty( $s['offen'] ) ) {
		return '';
	}
	if ( $s['pokal'] ) {
		return $d['jahr'] > 2025 ? 'Live bei Sky' : '';
	}
	$l = dct_liga( true );
	if ( ! ( $s['fest'] ?? true ) || in_array( $s['nummer'], $l['offen'] ?? array(), true ) ) {
		return '';
	}
	$tag = $l ? ( dct_spieltage( $l )[ $s['nummer'] ]['spiele'] ?? array() ) : array();
	list( $wer, $konferenz ) = dct_sender( $s['zeit'], 'bl2' === ( $d['liga'] ?? 'bl1' ) ? 2 : 1, dct_englische_woche( array_column( $tag, 'zeit' ) ) );
	return $wer ? 'Live bei ' . $wer . ( $konferenz ? ', in der Konferenz bei DAZN' : '' ) : '';
}

/** Woher die Sender kommen und was nicht dabeisteht, für die Fußzeile. */
function dct_fernsehen_quelle() {
	return 'Sender: <a href="https://www.bundesliga.com/de/bundesliga/info/tv-plan" rel="noopener">TV-Plan der Bundesliga</a>, einzelne Spiele laufen zusätzlich frei bei RTL oder Sat.1. ';
}

/** „Live bei …“ für das nächste Spiel aus dct_naechstes_spiel(). */
function dct_fernsehen_naechstes( $n ) {
	foreach ( $n && $n['zeit'] > time() ? dct_saison()['spiele'] ?? array() : array() as $s ) {
		if ( $s['zeit'] === $n['zeit'] ) {
			return dct_fernsehen( $s );
		}
	}
	return '';
}

/** Für die Überschrift einer Anstoßzeit auf „Spieltag live“: „Sky und WOW, Konferenz bei DAZN“. $spiele sind alle Spiele des Spieltags. */
function dct_fernsehen_gruppe( $zeit, $spiele ) {
	$d = dct_saison();
	if ( ! $d || $d['jahr'] > DCT_RECHTE_BIS ) {
		return '';
	}
	list( $wer, $konferenz ) = dct_sender( $zeit, 'bl2' === ( $d['liga'] ?? 'bl1' ) ? 2 : 1, dct_englische_woche( array_column( $spiele, 'zeit' ) ) );
	return $wer ? $wer . ( $konferenz ? ', Konferenz bei DAZN' : '' ) : '';
}
