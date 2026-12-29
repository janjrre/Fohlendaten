<?php
defined( 'ABSPATH' ) || exit;

/**
 * Tresor: Alle Einstellungen des Postfachs liegen als ein verschlüsselter Block in der Datenbank.
 *
 * Der Schlüssel entsteht aus den geheimen Werten in der wp-config.php. In der Datenbank, in Sicherungen
 * und über den KI-Zugang (MCP) ist deshalb nur Zeichensalat zu sehen. Weil der Block auch gegen Änderungen
 * geschützt ist, kann niemand unbemerkt den Mailserver oder den Besitzer austauschen.
 */

function fdp_schluessel() {
	$teile = array();
	foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT' ) as $name ) {
		$wert = defined( $name ) ? (string) constant( $name ) : '';
		if ( strlen( $wert ) < 16 ) {
			return null;
		}
		$teile[] = $wert;
	}
	// Doppelte Werte sind die Platzhalter aus der Vorlage („put your unique phrase here“, auf Deutsch
	// „Füge hier deine Zeichenkette ein“). Die kennt jeder, damit wäre die Verschlüsselung wertlos.
	if ( count( array_unique( $teile ) ) < count( $teile ) ) {
		return null;
	}
	return hash_hmac( 'sha256', 'fohlendaten-postfach|v1', implode( '|', $teile ), true );
}

/**
 * Bindet den Tresor an das WordPress-Passwort des Besitzers. Setzt jemand anderes dort ein neues Passwort,
 * um sich als Besitzer anzumelden, bleibt das Postfach zu, bis auch das Postfach-Passwort eingegeben ist.
 */
function fdp_siegel( $besitzer ) {
	$konto = get_userdata( (int) $besitzer );
	return $konto ? hash( 'sha256', 'fdp|' . $konto->user_pass ) : '';
}

/** Einstellungen lesen. Null heißt: noch nichts eingerichtet oder nicht lesbar. */
function fdp_tresor_lesen() {
	static $merker = array();
	$roh = get_option( 'fdp_tresor', '' );
	if ( ! is_string( $roh ) || $roh === '' ) {
		return null;
	}
	if ( isset( $merker[ $roh ] ) ) {
		return $merker[ $roh ];
	}
	$schluessel = fdp_schluessel();
	$block      = base64_decode( $roh, true );
	if ( ! $schluessel || ! $block || strlen( $block ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return null;
	}
	$klar = sodium_crypto_secretbox_open(
		substr( $block, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
		substr( $block, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
		$schluessel
	);
	$daten = $klar === false ? null : json_decode( $klar, true );
	if ( ! is_array( $daten ) || empty( $daten['adresse'] ) || empty( $daten['besitzer'] ) || empty( $daten['siegel'] ) ) {
		return null;
	}
	if ( ! hash_equals( $daten['siegel'], fdp_siegel( $daten['besitzer'] ) ) ) {
		return null;
	}
	$merker[ $roh ] = $daten;
	return $daten;
}

function fdp_tresor_schreiben( #[\SensitiveParameter] array $daten ) {
	$schluessel = fdp_schluessel();
	if ( ! $schluessel ) {
		return false;
	}
	$daten['siegel'] = fdp_siegel( $daten['besitzer'] );
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$block = $nonce . sodium_crypto_secretbox( wp_json_encode( $daten ), $nonce, $schluessel );
	update_option( 'fdp_tresor', base64_encode( $block ), false );
	return fdp_tresor_lesen() !== null;
}

/**
 * Sitzt gerade ein Mensch mit Administratorrechten im Browser? Anwendungspasswörter und
 * MCP-Zugänge haben keine Sitzung und kommen hier nicht durch.
 */
function fdp_im_browser() {
	return is_user_logged_in()
		&& current_user_can( 'manage_options' )
		&& wp_get_session_token() !== ''
		&& (int) wp_validate_auth_cookie() === get_current_user_id();
}

/** Das Postfach gehört genau dem Konto, das es eingerichtet hat. */
function fdp_darf_lesen() {
	$daten = fdp_tresor_lesen();
	return $daten && fdp_im_browser() && (int) $daten['besitzer'] === get_current_user_id();
}
