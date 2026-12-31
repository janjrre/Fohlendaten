<?php
/**
 * Schusskarte: alle Schüsse auf ein Tor, die Tore zum Antippen und Durchblättern.
 *
 * [schusskarte titel="…" unterzeile="…" quelle="…"]
 * Spieltag|Gegner|Minute|Schütze|x|y|xG|Art|Körperteil      eine Zeile je Tor
 * x y;x y;x y                                               Schüsse ohne Tor
 * [/schusskarte]
 *
 * x und y sind Meter auf einem Feld von 105 mal 68. Das Tor steht bei x = 105, y = 34, und y zählt von rechts nach links.
 */
defined( 'ABSPATH' ) || exit;

add_shortcode( 'schusskarte', function ( $a, $inhalt = '' ) {
	$a    = shortcode_atts( array( 'titel' => '', 'unterzeile' => '', 'quelle' => '' ), $a, 'schusskarte' );
	$tore = array();
	$rest = array();
	foreach ( preg_split( '/\R|<br\s*\/?>|<\/?p>/', html_entity_decode( (string) $inhalt, ENT_QUOTES, 'UTF-8' ) ) as $zeile ) {
		$teil = array_map( 'trim', explode( '|', wp_strip_all_tags( $zeile ) ) );
		if ( count( $teil ) >= 9 && is_numeric( $teil[4] ) && is_numeric( $teil[5] ) && is_numeric( $teil[6] ) ) {
			$tore[] = $teil;
		} elseif ( preg_match_all( '/(\d+(?:\.\d+)?) (\d+(?:\.\d+)?)/', $teil[0], $m, PREG_SET_ORDER ) ) {
			$rest = array_merge( $rest, array_map( fn( $s ) => array( (float) $s[1], (float) $s[2] ), $m ) );
		}
	}
	if ( ! $tore ) {
		return '';
	}
	wp_enqueue_script( 'dct-karte', get_template_directory_uri() . '/js/karte.js', array(), DCT_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );

	// Ausschnitt: 52 Meter breit, von der Torlinie 36 Meter ins Feld. Geschossen wird nach oben.
	$ort    = fn( $x, $y ) => 'cx="' . round( 60 - $y, 2 ) . '" cy="' . round( 107 - max( 71.5, $x ), 2 ) . '"';
	$punkte = '';
	foreach ( $rest as $s ) {
		$punkte .= '<circle class="daneben" r=".42" ' . $ort( $s[0], $s[1] ) . '/>';
	}
	$liste  = '';
	$leicht = 0;
	foreach ( $tore as $i => $t ) {
		$schwer  = (float) $t[6] <= .1;
		$leicht += $schwer ? 1 : 0;
		$aus100  = max( 1, (int) round( (float) $t[6] * 100 ) );
		$satz    = 'Elfmeter' === $t[7] ? 'Elfmeter' : ( 'Kopf' === $t[8] ? 'Kopfball' : 'Schuss mit ' . ( 'links' === $t[8] ? 'dem linken Fuß' : 'dem rechten Fuß' ) );
		$satz   .= array( 'nach Ecke' => ' nach einer Ecke', 'Konter' => ' nach einem Konter', 'Freistoß direkt' => ', direkter Freistoß', 'nach Einwurf' => ' nach einem Einwurf', 'Standard' => ' nach einem Standard' )[ $t[7] ] ?? '';
		$punkte .= '<circle class="tor' . ( $schwer ? ' ist-schwer' : '' ) . '" r="1" ' . $ort( (float) $t[4], (float) $t[5] ) . ' data-kopf="' . esc_attr( $t[3] . ', ' . $t[1] ) . '" data-satz="' . esc_attr( $t[0] . '. Spieltag, ' . $t[2] . '. Minute. ' . $satz . '. Aus solchen Lagen ' . ( 1 === $aus100 ? 'sitzt etwa einer' : 'sitzen etwa ' . $aus100 ) . ' von 100 Schüssen.' ) . '"/>';
		$liste  .= '<tr><td>' . esc_html( $t[0] ) . '</td><th scope="row">' . esc_html( $t[3] ) . ' <small>' . esc_html( $t[1] ) . '</small></th><td>' . esc_html( $t[2] ) . '.</td><td>' . esc_html( str_replace( '.', ',', $t[6] ) ) . '</td></tr>';
	}
	$n = count( $tore );
	return '<figure class="einschub karte">'
		. ( '' !== $a['titel'] ? '<p class="einschub__titel">' . esc_html( $a['titel'] ) . '</p>' : '' )
		. ( '' !== $a['unterzeile'] ? '<p class="unterzeile">' . esc_html( $a['unterzeile'] ) . '</p>' : '' )
		. '<div class="karte__feld"><svg viewBox="0 0 52 36" role="img" aria-label="' . esc_attr( ( count( $rest ) + $n ) . ' Schüsse vor dem Tor, ' . $n . ' davon drin. Alle Tore stehen unten als Liste.' ) . '">'
		. '<g class="linien"><path d="M0 2H52M5.84 2V18.5H46.16V2M16.84 2V7.5H35.16V2"/><path d="M18.69 18.5A9.15 9.15 0 0 0 33.31 18.5"/><path class="kasten" d="M22.34 2V.3H29.66V2"/></g>'
		. '<path class="bahn" d=""/>' . $punkte . '</svg></div>'
		. '<ul class="karte__legende"><li class="ist-schwer">Tor aus schlechter Lage (bis 0,1 xG): ' . (int) $leicht . '</li><li class="ist-tor">Tor aus besserer Lage: ' . (int) ( $n - $leicht ) . '</li><li>kein Tor: ' . count( $rest ) . '</li></ul>'
		. '<div class="karte__wahl" hidden><button type="button" data-weiter="-1" aria-label="Voriges Tor"></button><p aria-live="polite"><b></b><span></span></p><button type="button" data-weiter="1" aria-label="Nächstes Tor"></button></div>'
		. ( '' !== $a['quelle'] ? '<p class="klein">Quelle: ' . esc_html( $a['quelle'] ) . '</p>' : '' )
		. '<details class="werte klapp"><summary>Alle ' . dct_zahlwort( (int) $n ) . ' Gegentore als Liste</summary><div class="rolle"><table class="tabelle"><thead><tr><th scope="col"><abbr title="Spieltag" aria-hidden="true">Sp.</abbr><span class="screen-reader-text">Spieltag</span></th><th scope="col">Schütze</th><th scope="col">Minute</th><th scope="col">xG</th></tr></thead><tbody>' . $liste . '</tbody></table></div></details></figure>';
} );
