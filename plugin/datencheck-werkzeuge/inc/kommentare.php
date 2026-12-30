<?php
defined( 'ABSPATH' ) || exit;

/**
 * Einfacher Spamschutz für Kommentare: ein unsichtbares Feld, das nur Bots
 * ausfüllen, und eine Mindestzeit von 5 Sekunden zwischen Seitenaufruf und Absenden.
 * Der signierte Zeitstempel gilt höchstens 2 Tage.
 * Es werden keine Daten an Dritte geschickt.
 */
add_action( 'comment_form_after_fields', 'dcw_kommentar_felder' );
add_action( 'comment_form_logged_in_after', 'dcw_kommentar_felder' );
function dcw_kommentar_felder() {
	$t = time();
	echo '<div class="dcw-hp" aria-hidden="true"><label>Telefon <input type="text" name="dcw_telefon" tabindex="-1" autocomplete="off"></label></div>';
	echo '<input type="hidden" name="dcw_kt" value="' . esc_attr( $t ) . '">';
	echo '<input type="hidden" name="dcw_ks" value="' . esc_attr( wp_hash( 'dcw-k|' . $t ) ) . '">';
}

add_filter( 'preprocess_comment', function ( $daten ) {
	if ( is_user_logged_in() && current_user_can( 'moderate_comments' ) ) {
		return $daten;
	}
	// Angemeldete Nutzer über die REST-Schnittstelle (z. B. Apps) haben das Formular nicht.
	// Anonyme REST-Kommentare lässt WordPress ohnehin nicht zu.
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST && is_user_logged_in() ) {
		return $daten;
	}
	// Pingbacks und Trackbacks laufen nicht über das Formular.
	if ( ! empty( $daten['comment_type'] ) && $daten['comment_type'] !== 'comment' ) {
		return $daten;
	}
	$t  = isset( $_POST['dcw_kt'] ) ? (int) $_POST['dcw_kt'] : 0;
	$s  = isset( $_POST['dcw_ks'] ) ? sanitize_text_field( wp_unslash( $_POST['dcw_ks'] ) ) : '';
	$hp = ! empty( $_POST['dcw_telefon'] );
	if ( $hp || ! hash_equals( wp_hash( 'dcw-k|' . $t ), $s ) || time() - $t < 5 || time() - $t > 2 * DAY_IN_SECONDS ) {
		wp_die( 'Dein Kommentar konnte nicht gespeichert werden. Bitte lade die Seite neu und versuche es noch einmal.', 'Kommentar nicht gespeichert', array( 'response' => 403, 'back_link' => true ) );
	}
	return $daten;
} );
