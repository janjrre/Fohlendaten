<?php
/**
 * Ein Spiel als Bild zum Verschicken: Überschrift, Ergebnis, Verlauf und Torschützen, vor dem Anpfiff die Chancen.
 * Gezeichnet wird im Browser (js/spielbild.js), hier stehen die Angaben dafür.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Was auf dem Bild steht, null, wenn es zu diesem Spiel noch nichts zu zeigen gibt.
 */
function dct_spielbild_angaben( $z ) {
	$aus = array(
		'teams' => $z['heim'] ? array( 'Gladbach', $z['gegner'] ) : array( $z['gegner'], 'Gladbach' ),
		'heim'  => (bool) $z['heim'],
		'datei' => dct_zettel_kurz( $z ) . '-' . wp_date( 'Y-m-d', $z['zeit'] ),
		'titel' => dct_fest( $z['tore'] ? dct_zettel_titel( $z ) : ( dct_zettel_wort( $z )[0] ?: dct_vorschau_titel( $z ) ) ),
	);
	if ( ! $z['tore'] ) {
		$c = dct_vorschau_chancen( $z );
		return $c && ! $z['offen'] && $z['zeit'] > time() ? $aus + array(
			'ueber'   => dct_zettel_runde( $z ) . ', ' . wp_date( 'l, j. F, G:i', $z['zeit'] ) . ' Uhr',
			'chancen' => $c['chancen'],
		) : null;
	}
	$zusatz = array( 'n. V.' => 'nach Verlängerung', 'n. E.' => 'nach Elfmeterschießen' )[ $z['zusatz'] ] ?? '';
	$diff   = 0;
	$tore   = array();
	foreach ( $z['lauf'] ?? array() as $t ) {
		$wir    = $t[2] === $z['heim'];
		$diff  += $wir ? 1 : -1;
		$tore[] = array( $t[1] ? min( 45, $t[0] ) : min( $z['dauer'], $t[0] ), $diff, $t[5], '' !== $t[3] ? dct_zettel_schuetze( $z, $t ) : '', dct_zettel_minute( $t, $z['dauer'] ) . ( $t[4] ? ' ' . $t[4] : '' ), $wir );
	}
	return $aus + array(
		'ueber'  => dct_zettel_runde( $z ) . ', ' . dct_zettel_tag( $z ),
		'stand'  => $z['tore'],
		'zusatz' => ! empty( $z['elfer'] ) ? str_replace( ' i. E.', ' im Elfmeterschießen', dct_zettel_stand( $z ) ) : $zusatz,
		'dauer'  => $z['dauer'] ?? 90,
		'tore'   => null === $z['lauf'] ? null : $tore,
	);
}

/** Der Knopf dazu. Ohne Skript fehlt er, weil dann niemand zeichnet. */
function dct_spielbild( $z ) {
	$d = dct_spielbild_angaben( $z );
	return $d ? '<p class="spielbild mit-js"><button type="button" data-spielbild="' . esc_attr( wp_json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '">Als Bild teilen</button></p>' : '';
}
