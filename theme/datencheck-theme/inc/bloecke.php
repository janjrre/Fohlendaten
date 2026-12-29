<?php
/**
 * Bausteine für Beiträge: Kasten, Zahlenkarte und Aufstellung.
 *
 * Kasten und Zahlenkarte sind Stile des Blocks „Gruppe“. Die Aufstellung ist ein Shortcode:
 * [aufstellung titel="So könnte Gladbach spielen" quelle="Eigene Einschätzung"]Torwart | Links, Mitte, Rechts | …[/aufstellung]
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_block_style( 'core/group', array( 'name' => 'kasten', 'label' => 'Kasten' ) );
	register_block_style( 'core/group', array( 'name' => 'zahl', 'label' => 'Zahlenkarte' ) );
} );

/**
 * Eine Reihe je Mannschaftsteil, hinten angefangen und mit | getrennt. Spieler von links nach rechts,
 * mit Komma getrennt. Eine Nummer vor dem Namen ist möglich, ein Fragezeichen dahinter heißt: unsicher.
 */
function dct_aufstellung( $attr, $inhalt = '' ) {
	$attr   = shortcode_atts( array( 'titel' => '', 'text' => '', 'quelle' => '' ), $attr, 'aufstellung' );
	$inhalt = trim( html_entity_decode( wp_strip_all_tags( (string) $inhalt ), ENT_QUOTES, 'UTF-8' ) );
	$reihen = array_filter( array_map( 'trim', explode( '|', $inhalt ) ) );
	if ( count( $reihen ) < 2 ) {
		return '';
	}
	$html  = '';
	$offen = false;
	foreach ( array_reverse( $reihen ) as $reihe ) {
		$html .= '<li><ul>';
		foreach ( array_filter( array_map( 'trim', explode( ',', $reihe ) ) ) as $name ) {
			$frage = str_ends_with( $name, '?' );
			$offen = $offen || $frage;
			preg_match( '/^(\d{1,2})\s+(.+)$/u', rtrim( $name, '? ' ), $m );
			$html .= '<li' . ( $frage ? ' class="ist-offen"' : '' ) . '><i aria-hidden="true">' . esc_html( $m[1] ?? ( $frage ? '?' : '' ) ) . '</i><b>' . esc_html( $m[2] ?? rtrim( $name, '? ' ) ) . '</b>' . ( $frage ? '<span class="screen-reader-text"> (unsicher)</span>' : '' ) . '</li>';
		}
		$html .= '</ul></li>';
	}
	$quelle = trim( ( $offen ? 'Gestrichelt: Platz noch offen. ' : '' ) . ( $attr['quelle'] !== '' ? 'Quelle: ' . rtrim( $attr['quelle'], '. ' ) : '' ) );
	$linien = '<svg viewBox="0 0 68 88" preserveAspectRatio="none" aria-hidden="true"><path d="M1 1H67V87H1ZM1 44H67M14 1V15H54V1M14 87V73H54V87M25 1V6H43V1M25 87V82H43V87"/><ellipse cx="34" cy="44" rx="9.15" ry="9.15"/></svg>';
	return '<figure class="einschub einschub--aufstellung">'
		. ( $attr['titel'] !== '' ? '<p class="einschub__titel">' . esc_html( $attr['titel'] ) . '</p>' : '' )
		. dct_grafik_unterzeile( $attr['text'] )
		. '<div class="feld">' . $linien . '<ol aria-label="Aufstellung, Angriff zuerst">' . $html . '</ol></div>'
		. ( $quelle !== '' ? '<p class="klein">' . esc_html( $quelle ) . '</p>' : '' ) . '</figure>';
}
add_shortcode( 'aufstellung', 'dct_aufstellung' );
