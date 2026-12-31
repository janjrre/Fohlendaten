<?php
/**
 * Gladbachs Spielplan als Kalender: /spielplan.ics zum Abonnieren auf dem Handy oder am Rechner.
 * Verlegte Spiele ändern sich im Abo von selbst, weil jedes Spiel seine Nummer von OpenLigaDB behält.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'dct_kalender' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^spielplan\.ics$', 'index.php?dct_kalender=1', 'top' );
}, 5 );
// Eine Datei bekommt keinen Schrägstrich ans Ende.
add_filter( 'redirect_canonical', fn( $ziel ) => get_query_var( 'dct_kalender' ) ? false : $ziel );

function dct_kalender_url() {
	return get_option( 'permalink_structure' ) ? home_url( '/spielplan.ics' ) : add_query_arg( 'dct_kalender', 1, home_url( '/' ) );
}

/**
 * Eine Zeile nach RFC 5545: Sonderzeichen maskiert und nach höchstens 75 Bytes umbrochen, nie mitten in einem Zeichen.
 */
function dct_kalender_zeile( $name, $wert, $text = true ) {
	$wert  = $text ? str_replace( array( '\\', ';', ',', "\r", "\n" ), array( '\\\\', '\;', '\,', '', '\n' ), $wert ) : $wert;
	$zeile = "$name:$wert";
	$aus   = '';
	while ( strlen( $zeile ) > 73 ) {
		$stueck = mb_strcut( $zeile, 0, 73, 'UTF-8' );
		$aus   .= $stueck . "\r\n ";
		$zeile  = substr( $zeile, strlen( $stueck ) );
	}
	return $aus . $zeile . "\r\n";
}

function dct_kalender() {
	$d     = dct_saison();
	$offen = dct_liga( true )['offen'] ?? array();
	$haus  = wp_parse_url( home_url(), PHP_URL_HOST );
	$ics   = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Fohlendaten//Spielplan//DE\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n" . dct_kalender_zeile( 'X-WR-CALNAME', 'Gladbach-Spiele' ) . dct_kalender_zeile( 'X-WR-TIMEZONE', 'Europe/Berlin' ) . "REFRESH-INTERVAL;VALUE=DURATION:PT12H\r\nX-PUBLISHED-TTL:PT12H\r\n";
	foreach ( $d['spiele'] ?? array() as $s ) {
		$name = ( $s['heim'] ? 'Gladbach – ' . $s['gegner'] : $s['gegner'] . ' – Gladbach' );
		$fest = $s['tore'] || $s['pokal'] || ( ( $s['fest'] ?? true ) && ! in_array( $s['nummer'], $offen, true ) );
		// Im Pokal heißen Gegner manchmal fast wie ein Bundesligist: Schott Mainz ist nicht Mainz.
		$url  = ! $s['pokal'] || isset( dct_duell_vereine()[ $s['gegner'] ] ) ? dct_duell_url( $s['gegner'] ) : '';
		$info = array( ( $s['pokal'] ? 'DFB-Pokal, ' : '' ) . $s['runde'] . '.' );
		if ( $s['tore'] ) {
			$info[] = 'Ergebnis: ' . $s['tore'][0] . ':' . $s['tore'][1] . ( empty( $s['zusatz'] ) ? '' : ' ' . $s['zusatz'] ) . '.';
		} elseif ( ! $fest ) {
			$info[] = 'Der genaue Termin steht noch nicht fest. Im Abo ändert er sich von selbst.';
		} elseif ( dct_fernsehen( $s ) ) {
			$info[] = dct_fernsehen( $s ) . '.';
		}
		$info[] = $url ? "Alle Duelle: $url" : '';
		$info[] = 'Daten: OpenLigaDB (ODbL).';
		$ics   .= "BEGIN:VEVENT\r\n" . dct_kalender_zeile( 'UID', 'spiel-' . ( ( $s['id'] ?? 0 ) ? (int) $s['id'] : $d['jahr'] . ( $s['pokal'] ? '-pokal-' : '-' ) . $s['nummer'] ) . '@' . $haus, false ) . 'DTSTAMP:' . gmdate( 'Ymd\THis\Z', $d['stand'] ) . "\r\n";
		// Ohne festen Termin steht das Spiel ganztägig am Samstag des Spieltags und blockiert nichts.
		$ics .= $fest
			? 'DTSTART:' . gmdate( 'Ymd\THis\Z', $s['zeit'] ) . "\r\nDTEND:" . gmdate( 'Ymd\THis\Z', $s['zeit'] + 110 * MINUTE_IN_SECONDS ) . "\r\n"
			: 'DTSTART;VALUE=DATE:' . wp_date( 'Ymd', $s['zeit'] ) . "\r\nDTEND;VALUE=DATE:" . wp_date( 'Ymd', $s['zeit'] + DAY_IN_SECONDS ) . "\r\nTRANSP:TRANSPARENT\r\n";
		$ics .= dct_kalender_zeile( 'SUMMARY', $name . ( $fest ? '' : ' (Termin offen)' ) ) . ( $s['heim'] ? dct_kalender_zeile( 'LOCATION', 'Borussia-Park, Mönchengladbach' ) : '' ) . dct_kalender_zeile( 'DESCRIPTION', implode( "\n", array_filter( $info ) ) ) . ( $url ? dct_kalender_zeile( 'URL', $url, false ) : '' ) . "END:VEVENT\r\n";
	}
	return $ics . "END:VCALENDAR\r\n";
}

add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'dct_kalender' ) ) {
		return;
	}
	if ( ! dct_saison() ) {
		status_header( 503 );
		exit;
	}
	status_header( 200 );
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename="gladbach-spielplan.ics"' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Robots-Tag: noindex' );
	echo dct_kalender(); // phpcs:ignore WordPress.Security.EscapeOutput -- Kalenderformat, in dct_kalender_zeile maskiert
	exit;
} );

/**
 * Hinweis unter den nächsten Spielen: abonnieren oder herunterladen.
 */
function dct_kalender_hinweis() {
	$url = dct_kalender_url();
	$abo = preg_replace( '/^https?:/', 'webcal:', $url );
	return '<div class="kalender"><h3>Spielplan im Handy</h3><p>Einmal abonnieren, dann stehen alle Spiele in deinem Kalender. Wird eins verlegt, ändert es sich von selbst.</p><p class="kalender__wege"><a href="' . esc_url( $abo, array( 'webcal' ) ) . '">iPhone, Mac, Outlook</a> <a href="' . esc_url( add_query_arg( 'cid', rawurlencode( $abo ), 'https://calendar.google.com/calendar/r' ) ) . '" rel="noopener">Google Kalender</a> <a href="' . esc_url( $url ) . '" download="gladbach-spielplan.ics">Als Datei</a></p></div>';
}
