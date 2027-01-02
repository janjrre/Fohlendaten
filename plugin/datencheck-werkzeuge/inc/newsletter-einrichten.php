<?php
defined( 'ABSPATH' ) || exit;

/**
 * Was bis zum Start fehlt, für beide Versandwege. Das eigene Postfach braucht nur, dass es verbunden ist.
 * Brevo richtet diese Datei ein, sobald der Schlüssel eingetragen ist: Absender prüfen, Liste und Bestätigungsmail anlegen.
 * Den Vertrag zur Auftragsverarbeitung und die Einstellung zum Pixel-Tracking gibt es nur bei Brevo selbst.
 */
define( 'DCW_NL_LISTE', 'Newsletter' );
define( 'DCW_NL_VORLAGE', 'Anmeldung bestätigen' );

/** Anfrage an Brevo. Rückgabe: array( HTTP-Code, Daten ), Code 0 bei Verbindungsfehlern. */
function dcw_nl_brevo( $methode, $weg, $daten = null ) {
	$antwort = wp_remote_request( 'https://api.brevo.com/v3/' . $weg, array(
		'method'  => $methode,
		'timeout' => 20,
		'headers' => array( 'api-key' => dcw_nl_schluessel(), 'accept' => 'application/json', 'content-type' => 'application/json' ),
		'body'    => null === $daten ? null : wp_json_encode( $daten ),
	) );
	if ( is_wp_error( $antwort ) ) {
		return array( 0, array( 'message' => $antwort->get_error_message() ) );
	}
	return array( (int) wp_remote_retrieve_response_code( $antwort ), (array) json_decode( (string) wp_remote_retrieve_body( $antwort ), true ) );
}
function dcw_nl_brevo_fehler( $code, $daten ) {
	if ( $code === 401 ) {
		return 'Brevo nimmt den Schlüssel nicht an. Bitte prüfe, ob er vollständig kopiert ist. Meldet Brevo eine unbekannte IP-Adresse, musst du sie dort unter Sicherheit freigeben.';
	}
	return $code === 0 ? 'Brevo ist gerade nicht erreichbar. Bitte später noch einmal versuchen.' : trim( 'Brevo meldet Fehler ' . $code . '. ' . sanitize_text_field( (string) ( $daten['message'] ?? '' ) ) );
}

/** Die Adresse der Website ohne www. Nur ein Absender von dort kommt infrage, sonst stünde eine private Adresse in jeder Mail. */
function dcw_nl_domain() {
	return apply_filters( 'dcw_nl_domain', preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) );
}

/** Steht auf der Datenschutzseite der Abschnitt zum Newsletter, und zwar der für den gewählten Versandweg? */
function dcw_nl_datenschutz_steht() {
	$seite = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	if ( ! $seite || $seite->post_status !== 'publish' ) {
		$seite = get_page_by_path( 'datenschutz' );
	}
	if ( ! $seite || $seite->post_status !== 'publish' ) {
		return false;
	}
	$brevo = str_contains( $seite->post_content, 'Brevo' );
	return dcw_nl_ueber_brevo() ? $brevo : ! $brevo && preg_match( '/<h[2-4][^>]*>[^<]*Newsletter/i', $seite->post_content ) === 1;
}

/** Was für den Start noch fehlt: array( Text => erledigt? ). */
function dcw_nl_stand() {
	$d = dcw_nl_einstellungen();
	$an = array( 'Anmeldeformular eingeschaltet (unten bei „Anmeldung“)' => $d['an'] === '1' );
	if ( ! dcw_nl_ueber_brevo() ) {
		return array(
			'Postfach im Menü „Postfach“ verbunden, Adresse endet auf @' . dcw_nl_domain() => null !== dcw_nl_postfach(),
			'Abschnitt „Newsletter“ steht auf der Datenschutzseite, ohne Brevo'            => dcw_nl_datenschutz_steht(),
		) + $an;
	}
	return array(
		'Schlüssel von Brevo eingetragen'                                                 => dcw_nl_schluessel() !== '',
		'Absender, Liste und Bestätigungsmail bei Brevo angelegt'                         => $d['absender'] && $d['liste'] && $d['vorlage'],
		'Messung von Öffnungen und Klicks bei Brevo je Kontakt ausgeschaltet'             => $d['pixel'] === '1',
		'Abschnitt zum Newsletter steht auf der Datenschutzseite (dort muss „Brevo“ vorkommen)' => dcw_nl_datenschutz_steht(),
	) + $an;
}

/**
 * Legt an, was noch fehlt. Vorhandenes bleibt, wie es ist. Mehrmals aufrufen schadet nicht.
 *
 * @return array array( geklappt?, Meldungen ).
 */
function dcw_nl_einrichten() {
	if ( dcw_nl_schluessel() === '' ) {
		return array( false, array( 'Trag zuerst den Schlüssel von Brevo ein und speichere ihn.' ) );
	}
	$d    = dcw_nl_einstellungen();
	$text = array();
	$ende = function ( $gut ) use ( &$d, &$text ) {
		update_option( 'dcw_newsletter', $d );
		return array( $gut, $text );
	};

	// 1. Absender
	list( $code, $b ) = dcw_nl_brevo( 'GET', 'senders' );
	if ( $code !== 200 ) {
		return array( false, array( dcw_nl_brevo_fehler( $code, $b ) ) );
	}
	$endung   = '@' . dcw_nl_domain();
	$absender = array_values( array_filter( (array) ( $b['senders'] ?? array() ), fn( $s ) => ! empty( $s['active'] ) && str_ends_with( strtolower( (string) $s['email'] ), $endung ) ) );
	$gemerkt  = array_values( array_filter( $absender, fn( $s ) => (int) $s['id'] === (int) $d['absender'] ) );
	$absender = $gemerkt ? $gemerkt[0] : ( $absender[0] ?? null );
	if ( ! $absender ) {
		$d['absender'] = '';
		$text[]        = 'Bei Brevo ist noch kein Absender bestätigt, dessen Adresse auf ' . $endung . ' endet. Leg ihn dort unter Absender und Domains an und bestätige ihn, dann hier noch einmal klicken.';
		return $ende( false );
	}
	$d['absender'] = (string) (int) $absender['id'];
	$text[]        = 'Absender: ' . sanitize_email( $absender['email'] );
	$von           = array( 'id' => (int) $absender['id'], 'name' => dcw_nm_blog() );

	// 2. Liste
	$da = (int) $d['liste'] ? dcw_nl_brevo( 'GET', 'contacts/lists/' . (int) $d['liste'] ) : array( 404, array() );
	if ( ! in_array( $da[0], array( 200, 404 ), true ) ) {
		$text[] = dcw_nl_brevo_fehler( $da[0], $da[1] );
		return $ende( false );
	}
	if ( $da[0] === 404 ) {
		$name             = dcw_nm_blog() . ' ' . DCW_NL_LISTE;
		list( $code, $b ) = dcw_nl_brevo( 'GET', 'contacts/lists?limit=50' );
		$gleich           = array_values( array_filter( (array) ( $b['lists'] ?? array() ), fn( $l ) => $l['name'] === $name ) );
		if ( $code === 200 && $gleich ) {
			$d['liste'] = (string) (int) $gleich[0]['id'];
		} else {
			list( $code, $b ) = dcw_nl_brevo( 'GET', 'contacts/folders?limit=50' );
			$ordner           = array_values( array_filter( (array) ( $b['folders'] ?? array() ), fn( $o ) => $o['name'] === dcw_nm_blog() ) );
			if ( $ordner ) {
				$b = $ordner[0];
			} else {
				list( $code, $b ) = dcw_nl_brevo( 'POST', 'contacts/folders', array( 'name' => dcw_nm_blog() ) );
			}
			if ( ! empty( $b['id'] ) ) {
				list( $code, $b ) = dcw_nl_brevo( 'POST', 'contacts/lists', array( 'name' => $name, 'folderId' => (int) $b['id'] ) );
			}
			if ( empty( $b['id'] ) ) {
				$text[] = 'Die Liste ließ sich nicht anlegen. ' . dcw_nl_brevo_fehler( $code, $b );
				return $ende( false );
			}
			$d['liste'] = (string) (int) $b['id'];
		}
	}
	$text[] = 'Liste: Nummer ' . $d['liste'];

	// 3. Bestätigungsmail. Brevo nimmt nur eine aktive Vorlage mit dem Schlagwort „optin“.
	$da = (int) $d['vorlage'] ? dcw_nl_brevo( 'GET', 'smtp/templates/' . (int) $d['vorlage'] ) : array( 404, array() );
	if ( ! in_array( $da[0], array( 200, 404 ), true ) ) {
		$text[] = dcw_nl_brevo_fehler( $da[0], $da[1] );
		return $ende( false );
	}
	if ( $da[0] === 200 && ( empty( $da[1]['isActive'] ) || ( $da[1]['tag'] ?? '' ) !== 'optin' ) ) {
		$text[] = 'Die Vorlage ' . $d['vorlage'] . ' gibt es bei Brevo, sie ist aber nicht aktiv oder trägt nicht das Schlagwort „optin“. Ohne beides verschickt Brevo keine Bestätigung. Leere oben das Feld mit der Vorlage und speichere, dann legt ein Klick hier eine neue an.';
		return $ende( false );
	}
	if ( $da[0] === 404 ) {
		list( $code, $b ) = dcw_nl_brevo( 'POST', 'smtp/templates', array(
			'templateName' => dcw_nm_blog() . ': ' . DCW_NL_VORLAGE,
			'subject'      => dcw_nl_bestaetigung_betreff(),
			'sender'       => $von,
			'htmlContent'  => dcw_nl_mail_bestaetigung(),
			'isActive'     => true,
			'tag'          => 'optin',
		) );
		if ( empty( $b['id'] ) ) {
			$d['vorlage'] = '';
			$text[]       = 'Die Bestätigungsmail ließ sich nicht anlegen. ' . dcw_nl_brevo_fehler( $code, $b );
			return $ende( false );
		}
		$d['vorlage'] = (string) (int) $b['id'];
	}
	$text[] = 'Bestätigungsmail: Vorlage ' . $d['vorlage'];
	return $ende( true );
}

add_action( 'admin_post_dcw_nl_einrichten', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Dafür fehlen dir die Rechte.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dcw_nl_einrichten' );
	dcw_nl_melden( dcw_nl_einrichten() );
} );
add_action( 'admin_post_dcw_nl_umziehen', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Dafür fehlen dir die Rechte.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dcw_nl_umziehen' );
	list( $gut, $text ) = dcw_nl_umziehen();
	dcw_nl_melden( array( $gut, array( $text ) ) );
} );

/** Zurück zu Einstellungen → Newsletter, oben steht das Ergebnis: array( geklappt?, Meldungen ). */
function dcw_nl_melden( $ergebnis ) {
	set_transient( 'dcw_nl_einrichten_' . get_current_user_id(), $ergebnis, MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'options-general.php?page=dcw-newsletter' ) );
	exit;
}

/** Auf der Seite Einstellungen → Newsletter: was erledigt ist und der Knopf für den Rest. */
function dcw_nl_einrichten_zeigen() {
	$ergebnis = get_transient( 'dcw_nl_einrichten_' . get_current_user_id() );
	if ( is_array( $ergebnis ) ) {
		delete_transient( 'dcw_nl_einrichten_' . get_current_user_id() );
		echo '<div class="notice notice-' . ( $ergebnis[0] ? 'success' : 'error' ) . '"><p>' . implode( '<br>', array_map( 'esc_html', $ergebnis[1] ) ) . '</p></div>';
	}
	echo '<h2>Bis zum Start</h2><ul>';
	foreach ( dcw_nl_stand() as $was => $fertig ) {
		echo '<li><span class="dashicons dashicons-' . ( $fertig ? 'yes-alt" style="color:#00803c"' : 'marker" style="color:#8d9a92"' ) . ' aria-hidden="true"></span> ' . esc_html( $was ) . ( $fertig ? '' : ' <strong>(fehlt noch)</strong>' ) . '</li>';
	}
	echo '</ul><p>' . ( dcw_nl_ueber_brevo() ? 'Ob der Vertrag zur Auftragsverarbeitung mit Brevo steht, kann diese Seite nicht prüfen. Er muss vor der ersten Anmeldung geschlossen sein. ' : '' )
		. ( dcw_nl_bereit() ? 'Das Anmeldeformular ist jetzt auf der Website zu sehen.' : 'Das Anmeldeformular erscheint erst, wenn hier alles erledigt ist.' ) . '</p>';
	$da = dcw_nl_empfaenger();
	if ( dcw_nl_ueber_brevo() && $da ) {
		echo '<div class="notice notice-warning inline"><p>' . (int) $da . ' Leute haben sich angemeldet, als noch über das Postfach verschickt wurde. Bei Brevo fehlen sie noch.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcw_nl_umziehen">';
		wp_nonce_field( 'dcw_nl_umziehen' );
		echo '<p><button class="button"' . disabled( dcw_nl_schluessel() === '' || ! dcw_nl_einstellungen()['liste'], true, false ) . '>Zu Brevo übertragen</button></p></form></div>';
	}
	if ( dcw_nl_ueber_brevo() && dcw_nl_schluessel() !== '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcw_nl_einrichten">';
		wp_nonce_field( 'dcw_nl_einrichten' );
		echo '<p><button class="button">Liste und Bestätigungsmail bei Brevo anlegen</button> <span class="description">Verschickt nichts. Was es schon gibt, bleibt.</span></p></form>';
	}
}
