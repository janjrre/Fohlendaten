<?php
defined( 'ABSPATH' ) || exit;

/**
 * Newsletter-Anmeldung mit Double-Opt-in.
 *
 * Verschickt wird über das eigene Postfach (newsletter-postfach.php, newsletter-versand.php). Brevo ist die Reserve für den Fall,
 * dass es zu viele Empfänger werden oder Mails im Spam landen. Umgestellt wird unter Einstellungen → Newsletter.
 * Mit Brevo sendet Brevo die Bestätigungsmail und nimmt die Adresse erst nach dem Klick auf die Liste.
 * Dafür gehören in die Einstellungen: API-Schlüssel, Listen-ID, ID der DOI-Vorlage.
 *
 * Nachweis: Jede Anmeldung wird mit Zeit, Formular-Adresse, Wortlaut und Version des
 * Einwilligungstexts und gekürzter IP in einer eigenen Tabelle festgehalten (Art. 7 DSGVO).
 * Den API-Schlüssel kann man statt im Formular auch in der wp-config.php hinterlegen:
 * define( 'DCW_BREVO_KEY', '…' );
 *
 * Wie die Mails aussehen, steht in newsletter-mail.php. Die Ausgabe baut newsletter-ausgabe.php.
 */
require_once __DIR__ . '/newsletter-mail.php';
require_once __DIR__ . '/newsletter-einrichten.php';
require_once __DIR__ . '/newsletter-ausgabe.php';
require_once __DIR__ . '/newsletter-postfach.php';
require_once __DIR__ . '/newsletter-versand.php';

// Bei jeder Änderung am Einwilligungstext die Version erhöhen. Der Wortlaut steht zusätzlich in jedem Eintrag.
define( 'DCW_NL_TEXT_VERSION', '2' );
define( 'DCW_NL_DB', '4' );

function dcw_nl_ueber_brevo() {
	return 'brevo' === dcw_nl_einstellungen()['weg'];
}

function dcw_nl_einwilligungstext() {
	return sprintf( 'Ich möchte den Newsletter von %s per E-Mail erhalten: vor den Spielen eine kurze Mail mit den neuen Beiträgen. %sAbmelden kann ich mich jederzeit über den Link in jeder Mail.', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), dcw_nl_ueber_brevo() ? 'Der Versand läuft über den Dienst Brevo. ' : '' );
}

function dcw_nl_tabelle() {
	global $wpdb;
	return $wpdb->prefix . 'dcw_nl_nachweis';
}

function dcw_nl_tabelle_anlegen() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . dcw_nl_tabelle() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		zeit datetime NOT NULL,
		email varchar(190) NOT NULL,
		quelle varchar(255) NOT NULL DEFAULT '',
		text_version varchar(20) NOT NULL DEFAULT '',
		text text NOT NULL,
		ip varchar(64) NOT NULL DEFAULT '',
		antwort smallint(5) NOT NULL DEFAULT 0,
		wartet datetime DEFAULT NULL,
		bestaetigt datetime DEFAULT NULL,
		abgemeldet datetime DEFAULT NULL,
		geprueft datetime DEFAULT NULL,
		brevo_weg tinyint(1) NOT NULL DEFAULT 0,
		weg varchar(10) NOT NULL DEFAULT 'brevo',
		schluessel varchar(32) NOT NULL DEFAULT '',
		ausgabe int(10) unsigned NOT NULL DEFAULT 0,
		fehler tinyint(3) unsigned NOT NULL DEFAULT 0,
		fehler_ausgabe int(10) unsigned NOT NULL DEFAULT 0,
		grund varchar(20) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY email (email)
	) " . $wpdb->get_charset_collate() . ';' );
	update_option( 'dcw_nl_db', DCW_NL_DB, false );
}
/** Tabelle anlegen oder auf den neuen Stand bringen. */
function dcw_nl_tabelle_pruefen() {
	if ( get_option( 'dcw_nl_db' ) !== DCW_NL_DB ) {
		dcw_nl_tabelle_anlegen();
	}
}
add_action( 'admin_init', 'dcw_nl_tabelle_pruefen' );

/** IP ohne letztes Stück: IPv4 auf /24, IPv6 auf /48. Reicht als Nachweis, ohne die volle Adresse zu speichern. */
function dcw_nl_ip_kurz() {
	$ip = function_exists( 'dcw_sz_ip' ) ? dcw_sz_ip() : '';
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
		return preg_replace( '/\.\d+$/', '.0', $ip );
	}
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return inet_ntop( substr( inet_pton( $ip ), 0, 6 ) . str_repeat( "\0", 10 ) );
	}
	return '';
}

function dcw_nl_schluessel() {
	return defined( 'DCW_BREVO_KEY' ) && DCW_BREVO_KEY ? (string) DCW_BREVO_KEY : dcw_nl_einstellungen()['api_key'];
}

// Der Schlüssel soll nicht bei jedem Seitenaufruf mitgeladen werden.
foreach ( array( 'add_option_dcw_newsletter', 'update_option_dcw_newsletter' ) as $dcw_nl_hook ) {
	add_action( $dcw_nl_hook, function () {
		if ( function_exists( 'wp_set_option_autoload' ) ) {
			wp_set_option_autoload( 'dcw_newsletter', false );
		}
	} );
}

function dcw_nl_einstellungen() {
	$d = get_option( 'dcw_newsletter', array() );
	return wp_parse_args( is_array( $d ) ? $d : array(), array(
		'weg'         => 'postfach',
		'an'          => '0',
		'api_key'     => '',
		'liste'       => '',
		'vorlage'     => '',
		'absender'    => '',
		'danke_url'   => '',
		'datenschutz' => '',
		'anhaengen'   => '1',
		'pixel'       => '0',
	) );
}

add_action( 'admin_menu', function () {
	add_options_page( 'Newsletter', 'Newsletter', 'manage_options', 'dcw-newsletter', 'dcw_nl_seite' );
} );

add_action( 'admin_init', function () {
	register_setting( 'dcw_newsletter', 'dcw_newsletter', array(
		'type'              => 'array',
		'sanitize_callback' => 'dcw_nl_bereinigen',
		'default'           => array(),
	) );
} );

function dcw_nl_bereinigen( $w ) {
	$alt = dcw_nl_einstellungen();
	$w   = is_array( $w ) ? $w : array();
	$key = trim( sanitize_text_field( $w['api_key'] ?? '' ) );
	return array(
		'weg'         => 'brevo' === ( $w['weg'] ?? '' ) ? 'brevo' : 'postfach',
		'an'          => empty( $w['an'] ) ? '0' : '1',
		// Leeres Feld = bisherigen Schlüssel behalten, damit er nie im Formular steht.
		'api_key'     => $key !== '' ? $key : $alt['api_key'],
		'liste'       => (string) absint( $w['liste'] ?? 0 ),
		'vorlage'     => (string) absint( $w['vorlage'] ?? 0 ),
		// Steht nicht im Formular, das setzt nur newsletter-einrichten.php.
		'absender'    => (string) absint( $w['absender'] ?? $alt['absender'] ),
		'danke_url'   => esc_url_raw( $w['danke_url'] ?? '' ),
		'datenschutz' => esc_url_raw( $w['datenschutz'] ?? '' ),
		'anhaengen'   => empty( $w['anhaengen'] ) ? '0' : '1',
		'pixel'       => empty( $w['pixel'] ) ? '0' : '1',
	);
}

function dcw_nl_seite() {
	$d = dcw_nl_einstellungen();
	?>
	<div class="wrap">
		<h1>Newsletter</h1>
		<?php dcw_nl_einrichten_zeigen(); ?>
		<h2>Einstellungen</h2>
		<form method="post" action="options.php">
			<?php settings_fields( 'dcw_newsletter' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>Verschicken über</th>
					<td><fieldset><legend class="screen-reader-text">Verschicken über</legend>
					<label><input type="radio" name="dcw_newsletter[weg]" value="postfach" <?php checked( $d['weg'], 'postfach' ); ?>> das eigene Postfach</label><br>
					<label><input type="radio" name="dcw_newsletter[weg]" value="brevo" <?php checked( $d['weg'], 'brevo' ); ?>> Brevo (Reserve, falls Mails im Spam landen oder es sehr viele Empfänger werden)</label>
					<p class="description">Beim Wechsel muss der Abschnitt „Newsletter“ auf der Datenschutzseite mit umgestellt werden. Bis dahin verschwindet das Formular.</p></fieldset></td></tr>
				<tr><th>Anmeldung</th>
					<td><label><input type="checkbox" name="dcw_newsletter[an]" value="1" <?php checked( $d['an'], '1' ); ?>> Anmeldeformular auf der Website zeigen</label></td></tr>
				<tr><th>Unter Beiträgen</th>
					<td><label><input type="checkbox" name="dcw_newsletter[anhaengen]" value="1" <?php checked( $d['anhaengen'], '1' ); ?>> Formular auch unter jedem Datencheck und Dossier zeigen</label></td></tr>
				<tr><th><label for="dcw-ds">Link zur Datenschutzerklärung</label></th>
					<td><input id="dcw-ds" type="url" class="regular-text" name="dcw_newsletter[datenschutz]" value="<?php echo esc_attr( $d['datenschutz'] ?: get_privacy_policy_url() ); ?>"></td></tr>
			</table>
			<details<?php echo dcw_nl_ueber_brevo() ? ' open' : ''; ?>><summary>Angaben für Brevo</summary>
			<table class="form-table" role="presentation">
				<tr><th><label for="dcw-key">Brevo API-Schlüssel</label></th>
					<td><input id="dcw-key" type="password" class="regular-text" name="dcw_newsletter[api_key]" value="" autocomplete="off" placeholder="<?php echo esc_attr( defined( 'DCW_BREVO_KEY' ) ? 'steht in der wp-config.php' : ( $d['api_key'] ? 'gespeichert, zum Ändern neu eingeben' : '' ) ); ?>"></td></tr>
				<tr><th><label for="dcw-liste">Listen-ID</label></th>
					<td><input id="dcw-liste" type="number" name="dcw_newsletter[liste]" value="<?php echo esc_attr( $d['liste'] ); ?>"></td></tr>
				<tr><th><label for="dcw-vorlage">ID der Double-Opt-in-Vorlage</label></th>
					<td><input id="dcw-vorlage" type="number" name="dcw_newsletter[vorlage]" value="<?php echo esc_attr( $d['vorlage'] ); ?>"></td></tr>
				<tr><th><label for="dcw-danke">Seite nach der Bestätigung</label></th>
					<td><input id="dcw-danke" type="url" class="regular-text" name="dcw_newsletter[danke_url]" value="<?php echo esc_attr( $d['danke_url'] ); ?>" placeholder="<?php echo esc_attr( dcw_nl_danke_url() ); ?>"></td></tr>
				<tr><th>Messung bei Brevo</th>
					<td><label><input type="checkbox" name="dcw_newsletter[pixel]" value="1" <?php checked( $d['pixel'], '1' ); ?>> Ich habe bei Brevo unter Einstellungen → Kontakte die Einwilligung zum Pixel-Tracking je Kontakt eingeschaltet und Kontakte mit unbekannter Einwilligung ausgenommen</label>
					<p class="description">Das Formular erscheint erst, wenn das bestätigt ist und Schlüssel, Liste und Vorlage eingetragen sind. Sonst stimmt die Datenschutzerklärung nicht.</p></td></tr>
			</table>
			</details>
			<?php submit_button( 'Speichern' ); ?>
		</form>
		<?php $letzter = get_option( 'dcw_nl_letzter_fehler' ); ?>
		<?php if ( is_array( $letzter ) ) : ?>
			<h2>Letzter Fehler</h2>
			<p><?php echo esc_html( wp_date( 'j.n.Y H:i', $letzter['zeit'] ) . ' Uhr, ' . ( $letzter['wer'] ?? 'Brevo' ) . ': ' . $letzter['text'] ); ?></p>
		<?php endif; ?>
		<h2>Nachweis der Einwilligungen</h2>
		<p>Aktueller Einwilligungstext (Version <?php echo esc_html( DCW_NL_TEXT_VERSION ); ?>): „<?php echo esc_html( dcw_nl_einwilligungstext() ); ?>“</p>
		<?php
		global $wpdb;
		$eintraege = get_option( 'dcw_nl_db' ) === DCW_NL_DB ? $wpdb->get_results( 'SELECT zeit, email, quelle, text_version, ip, weg, antwort, wartet, bestaetigt, abgemeldet, grund FROM ' . dcw_nl_tabelle() . ' ORDER BY id DESC LIMIT 50', ARRAY_A ) : array(); // phpcs:ignore WordPress.DB
		$gruende   = array( 'hand' => ' (von Hand)', 'unzustellbar' => ' (Adresse unzustellbar)' );
		?>
		<?php if ( ! $eintraege ) : ?>
			<p>Noch keine Anmeldungen.</p>
		<?php else : ?>
			<p><strong><?php echo (int) dcw_nl_empfaenger(); ?></strong> Leute bekommen den Newsletter über das Postfach.<?php echo esc_html( dcw_nl_takt_text() ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dcw_nl_hand"><?php wp_nonce_field( 'dcw_nl_hand' ); ?>
				<p><label for="dcw-nl-hand">Hat jemand per Mail um die Abmeldung gebeten?</label> <input id="dcw-nl-hand" type="email" name="email" required placeholder="Adresse"> <button class="button">Abmelden</button></p>
			</form>
			<table class="widefat striped"><thead><tr><th>Zeit</th><th>E-Mail</th><th>Formular</th><th>Textversion</th><th>IP (gekürzt)</th><th>Weg</th><th>Antwort</th><th>Bestätigt</th><th>Abgemeldet</th></tr></thead><tbody>
			<?php foreach ( $eintraege as $z ) : ?>
				<tr><td><?php echo esc_html( $z['zeit'] ); ?></td><td><?php echo esc_html( $z['email'] ); ?></td><td><?php echo esc_html( $z['quelle'] ); ?></td><td><?php echo esc_html( $z['text_version'] ); ?></td><td><?php echo esc_html( $z['ip'] ); ?></td><td><?php echo esc_html( 'brevo' === $z['weg'] ? 'Brevo' : 'Postfach' ); ?></td><td><?php echo esc_html( $z['wartet'] ? 'Mail wartet' : $z['antwort'] ); ?></td><td><?php echo esc_html( (string) $z['bestaetigt'] ); ?></td><td><?php echo esc_html( $z['abgemeldet'] . ( $z['abgemeldet'] ? $gruende[ $z['grund'] ] ?? '' : '' ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
			<p class="description">Die letzten 50 Einträge. Alte Einträge löscht die Seite selbst: nie bestätigte nach 30 Tagen, abgemeldete drei Jahre nach Ende des Jahres der Abmeldung.</p>
		<?php endif; ?>
	</div>
	<?php
}

/** Ist alles eingerichtet, damit eine Anmeldung funktioniert, und steht auf der Datenschutzseite, was dabei passiert? */
function dcw_nl_bereit() {
	$d = dcw_nl_einstellungen();
	if ( $d['an'] !== '1' ) {
		return false;
	}
	return ( dcw_nl_ueber_brevo() ? dcw_nl_schluessel() !== '' && $d['liste'] && $d['vorlage'] && $d['pixel'] === '1' : null !== dcw_nl_postfach() ) && dcw_nl_datenschutz_steht();
}

/** Nur mit Brevo: Wohin der Link in der Bestätigungsmail führt. Auf der Startseite steht dann „Du bist dabei“. */
function dcw_nl_danke_url() {
	return add_query_arg( 'newsletter', 'dabei', home_url( '/' ) );
}

function dcw_nl_formular() {
	if ( ! dcw_nl_bereit() ) {
		return current_user_can( 'manage_options' ) ? '<p><em>Hier erscheint die Newsletter-Anmeldung, sobald unter Einstellungen → Newsletter alles erledigt ist. Diesen Hinweis siehst nur du.</em></p>' : '';
	}
	$d      = dcw_nl_einstellungen();
	$status = isset( $_GET['newsletter'] ) ? sanitize_key( wp_unslash( $_GET['newsletter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$ds     = $d['datenschutz'] ?: get_privacy_policy_url();
	// Die Seite im Browser, nicht get_permalink() allein: Auf der Startseite wäre das der neueste Beitrag.
	$hier   = ( is_singular() ? get_permalink( get_queried_object_id() ) : '' ) ?: home_url( '/' );
	$zeit   = time();
	$sig    = wp_hash( 'dcw-nl|' . $zeit );

	$meldungen = array(
		'ok'      => 'Fast geschafft: Wir haben dir eine Mail geschickt. Bitte bestätige die Anmeldung über den Link darin. Findest du sie nicht, schau auch im Spam nach.',
		'spaeter' => 'Fast geschafft: Gerade ist viel los, deshalb kommt deine Mail etwas später. Das kann ein paar Stunden dauern. Bitte bestätige die Anmeldung dann über den Link darin.',
		'fehler'  => 'Das hat nicht geklappt. Bitte prüfe die Adresse und versuche es noch einmal.',
		'dabei'   => 'Du bist dabei. Die nächste Mail kommt vor dem nächsten Spiel.',
		'voll'    => 'Über deinen Internetanschluss haben sich gerade sehr viele angemeldet. In einer Stunde geht es wieder.',
		'andrang' => 'Gerade melden sich zu viele Leute gleichzeitig an. Bitte versuche es in einer Stunde noch einmal.',
	);

	ob_start();
	?>
	<section class="dcw-newsletter" id="newsletter">
		<h2 class="dcw-newsletter__titel">Keinen Datencheck verpassen</h2>
		<p class="dcw-newsletter__text">Vor den Spielen eine kurze Mail mit den neuen Beiträgen. Abbestellen geht jederzeit mit einem Klick.</p>
		<?php if ( isset( $meldungen[ $status ] ) ) : ?>
			<p class="dcw-newsletter__meldung dcw-newsletter__meldung--<?php echo esc_attr( $status ); ?>" role="status" tabindex="-1" data-dcw-fokus><?php echo esc_html( $meldungen[ $status ] ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dcw-newsletter__form">
			<input type="hidden" name="action" value="dcw_newsletter">
			<input type="hidden" name="dcw_t" value="<?php echo esc_attr( $zeit ); ?>">
			<input type="hidden" name="dcw_s" value="<?php echo esc_attr( $sig ); ?>">
			<input type="hidden" name="dcw_zurueck" value="<?php echo esc_url( $hier ); ?>">
			<div class="dcw-hp" aria-hidden="true"><label>Website <input type="text" name="dcw_website" tabindex="-1" autocomplete="off"></label></div>
			<label class="screen-reader-text" for="dcw-nl-mail">E-Mail-Adresse</label>
			<div class="dcw-newsletter__zeile">
				<input id="dcw-nl-mail" type="email" name="dcw_email" required placeholder="name@beispiel.de" autocomplete="email">
			</div>
			<label class="dcw-newsletter__einwilligung">
				<input type="checkbox" name="dcw_einwilligung" value="1" required>
				<span><?php echo esc_html( dcw_nl_einwilligungstext() ); ?><?php echo $ds ? ' Mehr dazu in der <a href="' . esc_url( $ds ) . '">Datenschutzerklärung</a>.' : ''; ?></span>
			</label>
			<button type="submit" class="dcw-newsletter__knopf">Anmelden</button>
		</form>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'newsletter', 'dcw_nl_formular' );

add_filter( 'the_content', function ( $inhalt ) {
	if ( is_singular( 'post' ) && in_the_loop() && is_main_query() && dcw_ist_langformat() && dcw_nl_einstellungen()['anhaengen'] === '1' ) {
		$inhalt .= dcw_nl_formular();
	}
	return $inhalt;
}, 30 );

add_action( 'admin_post_nopriv_dcw_newsletter', 'dcw_nl_verarbeiten' );
add_action( 'admin_post_dcw_newsletter', 'dcw_nl_verarbeiten' );
function dcw_nl_verarbeiten() {
	$zurueck = isset( $_POST['dcw_zurueck'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['dcw_zurueck'] ) ), home_url( '/' ) ) : home_url( '/' );
	$weiter  = function ( $status ) use ( $zurueck ) {
		wp_safe_redirect( add_query_arg( 'newsletter', $status, $zurueck ) . '#newsletter' );
		exit;
	};

	// Spamschutz ohne Nonce, damit das Formular auch hinter einem Seiten-Cache funktioniert:
	// verstecktes Feld, signierter Zeitstempel (mindestens 3 Sekunden, höchstens 1 Tag alt), Versuche pro IP.
	if ( ! empty( $_POST['dcw_website'] ) ) {
		$weiter( 'ok' );
	}
	$t = isset( $_POST['dcw_t'] ) ? (int) $_POST['dcw_t'] : 0;
	$s = isset( $_POST['dcw_s'] ) ? sanitize_text_field( wp_unslash( $_POST['dcw_s'] ) ) : '';
	if ( ! hash_equals( wp_hash( 'dcw-nl|' . $t ), $s ) || time() - $t < 3 || time() - $t > DAY_IN_SECONDS ) {
		$weiter( 'fehler' );
	}
	$ip            = function_exists( 'dcw_sz_ip_netz' ) ? dcw_sz_ip_netz() : '';
	$ip_schluessel = 'dcw_nl_' . md5( wp_salt() . $ip );
	$versuche      = (int) get_transient( $ip_schluessel );
	if ( $versuche >= 20 ) { // Im Handynetz und in der Kneipe teilen sich viele einen Anschluss.
		$weiter( 'voll' );
	}

	$email = isset( $_POST['dcw_email'] ) ? sanitize_email( wp_unslash( $_POST['dcw_email'] ) ) : '';
	if ( ! is_email( $email ) || empty( $_POST['dcw_einwilligung'] ) ) {
		$weiter( 'fehler' );
	}

	$d = dcw_nl_einstellungen();
	$key = dcw_nl_schluessel();
	if ( ! dcw_nl_bereit() ) {
		$weiter( 'fehler' );
	}
	set_transient( $ip_schluessel, $versuche + 1, HOUR_IN_SECONDS );

	// Schutz vor Mail-Bombing: Wer fremde Adressen einträgt, soll damit keine Flut von Bestätigungsmails auslösen.
	// Pro Adresse höchstens 2 Mails am Tag. Wie viele es insgesamt sind, regelt beim Postfach dcw_nl_frei().
	$mail_schluessel = 'dcw_nl_m_' . md5( wp_salt() . strtolower( $email ) );
	$pro_mail        = (int) get_transient( $mail_schluessel );
	if ( $pro_mail >= 2 ) {
		$weiter( ! dcw_nl_ueber_brevo() && dcw_nl_wartet( $email ) ? 'spaeter' : 'ok' ); // Gleiche Meldung, damit niemand erfährt, ob eine Adresse schon eingetragen ist.
	}
	set_transient( $mail_schluessel, $pro_mail + 1, DAY_IN_SECONDS );

	if ( ! dcw_nl_ueber_brevo() ) {
		$ergebnis = dcw_nl_anmelden( $email, $zurueck );
		if ( in_array( $ergebnis, array( 'fehler', 'andrang' ), true ) ) {
			set_transient( $mail_schluessel, $pro_mail, DAY_IN_SECONDS ); // Es ging keine Mail raus, der Versuch zählt nicht.
		}
		$weiter( $ergebnis );
	}
	$gesamt = (int) get_transient( 'dcw_nl_gesamt' );
	if ( $gesamt >= 100 ) {
		$weiter( 'andrang' );
	}
	set_transient( 'dcw_nl_gesamt', $gesamt + 1, HOUR_IN_SECONDS );

	$antwort = wp_remote_post( 'https://api.brevo.com/v3/contacts/doubleOptinConfirmation', array(
		'timeout' => 10,
		'headers' => array(
			'api-key'      => $key,
			'accept'       => 'application/json',
			'content-type' => 'application/json',
		),
		'body'    => wp_json_encode( array(
			'email'          => $email,
			'includeListIds' => array( (int) $d['liste'] ),
			'templateId'     => (int) $d['vorlage'],
			'redirectionUrl' => $d['danke_url'] ?: dcw_nl_danke_url(),
			// Keine Messung von Öffnungen und Klicks, dafür gibt es keine Einwilligung.
			'contactPixelTrackingConsent' => false,
		) ),
	) );

	$code = is_wp_error( $antwort ) ? 0 : (int) wp_remote_retrieve_response_code( $antwort );
	$ok   = $code >= 200 && $code < 300;

	// Nachweis der Einwilligung.
	global $wpdb;
	dcw_nl_tabelle_pruefen();
	$wpdb->insert( dcw_nl_tabelle(), array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		'zeit'         => current_time( 'mysql' ),
		'email'        => $email,
		'quelle'       => mb_substr( $zurueck, 0, 255 ),
		'text_version' => DCW_NL_TEXT_VERSION,
		'text'         => dcw_nl_einwilligungstext(),
		'ip'           => dcw_nl_ip_kurz(),
		'antwort'      => $code,
	) );

	if ( ! $ok ) {
		$text = is_wp_error( $antwort ) ? $antwort->get_error_message() : wp_remote_retrieve_body( $antwort );
		$fehl = json_decode( (string) $text, true );
		$text = is_array( $fehl ) ? trim( ( $fehl['code'] ?? '' ) . ' ' . ( $fehl['message'] ?? '' ) ) : mb_substr( (string) $text, 0, 300 );
		dcw_nl_fehler_merken( 'Brevo', $code, $text );
	}
	$weiter( $ok ? 'ok' : 'fehler' );
}

/** Der letzte Fehler steht unter Einstellungen → Newsletter. Adressen kommen nicht hinein, sie stünden sonst auch im Protokoll des Servers. */
function dcw_nl_fehler_merken( $wer, $code, $text ) {
	$text = trim( ( $code > 0 && ! str_starts_with( $text, (string) $code ) ? $code . ' ' : '' ) . sanitize_text_field( preg_replace( '/[^\s<>"]+@[^\s<>"]+/', '(Adresse)', $text ) ) );
	update_option( 'dcw_nl_letzter_fehler', array( 'zeit' => time(), 'wer' => $wer, 'code' => $code, 'text' => $text ), false );
	error_log( 'Datencheck-Werkzeuge: Newsletter, ' . $wer . ': ' . $text ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
}

/** Abmeldung, um die jemand per Mail gebeten hat. */
add_action( 'admin_post_dcw_nl_hand', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Dafür fehlen dir die Rechte.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dcw_nl_hand' );
	$email = strtolower( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) );
	$da    = is_email( $email ) && dcw_nl_dabei( $email );
	$gut   = $da && dcw_nl_abmelden( $email, 'hand' );
	dcw_nl_melden( array( $gut, array( $gut ? $email . ' ist abgemeldet.' : 'Diese Adresse bekommt den Newsletter nicht über das Postfach.' ) ) );
} );
