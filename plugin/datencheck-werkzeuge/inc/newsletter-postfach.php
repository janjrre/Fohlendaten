<?php
defined( 'ABSPATH' ) || exit;

/**
 * Newsletter über das eigene Postfach: Bestätigungsmail, Bestätigen und Abmelden.
 *
 * Verschickt wird mit den Zugangsdaten aus dem Plugin „Fohlendaten Postfach“. Hier liegt kein zweites Passwort.
 * Wer den Newsletter bekommt, steht nur in der eigenen Tabelle (dcw_nl_tabelle() in newsletter.php).
 *
 * Jeder Eintrag hat einen eigenen Zufallswert. Daraus entstehen die Links zum Bestätigen und Abmelden. Er hängt nicht an
 * der wp-config.php, sonst wären nach neuen Sicherheitswerten alle Abmeldelinks in alten Mails tot.
 * Ein Link allein ändert nichts, erst der Knopf auf der Seite dahinter: Virenscanner öffnen Links in Mails von selbst.
 */

/** Zugangsdaten des verbundenen Postfachs. Null, wenn es keins gibt oder seine Adresse nicht zur Website gehört. */
function dcw_nl_postfach() {
	$daten = function_exists( 'fdp_tresor_lesen' ) ? fdp_tresor_lesen() : null;
	return $daten && str_ends_with( strtolower( $daten['adresse'] ), '@' . dcw_nl_domain() ) ? $daten : null;
}

/** Das Postfach-Plugin lädt diese Dateien sonst nur in der Verwaltung. */
function dcw_nl_postfach_laden() {
	foreach ( array( 'imap', 'nachricht', 'postfach', 'versand' ) as $teil ) {
		require_once FDP_DIR . 'inc/' . $teil . '.php';
	}
	fdp_phpmailer_laden();
}

/**
 * Meldet sich zum Verschicken an. Nach einem abgelehnten Passwort ruht das eine Stunde lang, damit nicht jede
 * Anmeldung auf der Website es noch einmal probiert und IONOS am Ende das Postfach sperrt.
 *
 * @return array array( Verbindung oder null, Zugangsdaten, Fehlertext, liegt es am Zugang? ).
 */
function dcw_nl_verbinden( $frist = 15 ) {
	$daten = dcw_nl_postfach();
	if ( ! $daten ) {
		return array( null, null, 'Das Postfach ist nicht verbunden. Bitte im Menü „Postfach“ nachsehen.', true );
	}
	dcw_nl_postfach_laden();
	$pause = 'dcw_nl_pause_' . md5( (string) get_option( 'fdp_tresor' ) ); // Mit einem neuen Passwort gilt die Pause nicht mehr.
	if ( get_transient( $pause ) ) {
		return array( null, $daten, 'Der Mailserver hat das Passwort des Postfachs abgelehnt. Bitte im Menü „Postfach“ neu eingeben.', true );
	}
	try {
		return array( fdp_smtp_anmelden( $daten, $frist ), $daten, '', false );
	} catch ( FDP_Fehler $e ) {
		$abgelehnt = 'anmeldung' === $e->art && preg_match( '/: 5\d\d\b/', $e->getMessage() ); // Keine Antwort oder 4xx ist eine Störung und kein falsches Passwort.
		if ( $abgelehnt ) {
			set_transient( $pause, 1, HOUR_IN_SECONDS );
			if ( ! dcw_nl_versand_aktiv( dcw_nl_versand() ) ) { // Ist eine Ausgabe unterwegs, meldet sich der Versand selbst.
				dcw_nl_warnen( 'Der Newsletter kann gerade nichts verschicken. ' . $e->getMessage() );
			}
		}
		return array( null, $daten, $e->getMessage(), (bool) $abgelehnt );
	}
}

/** Warnung an die Adresse aus Werkzeuge → Sicherheit, je Text höchstens einmal am Tag. */
function dcw_nl_warnen( $text ) {
	$merker = 'dcw_nl_w_' . md5( $text );
	if ( ! get_transient( $merker ) ) {
		set_transient( $merker, 1, DAY_IN_SECONDS );
		dcw_sz_mail( 'Newsletter', $text );
	}
}

/* ---------------------------------------------------------------------------
 * Eine Mail zustellen
 * ------------------------------------------------------------------------- */

/**
 * Übergibt eine Mail an eine Adresse.
 *
 * @param array $brief an, betreff, html, text, id (Teil vor dem @ der Message-ID), kopf (weitere Kopfzeilen).
 * @return array array( Code, Meldung, Stelle ). Code 250: angenommen. 0: Verbindung weg, nichts verschickt.
 *               -1: Die Mail war schon übertragen, nur die Bestätigung fehlt. Stelle: mail, rcpt, data oder leer.
 */
function dcw_nl_zustellen( $smtp, #[\SensitiveParameter] array $daten, array $brief ) {
	$domain = substr( strrchr( $daten['adresse'], '@' ), 1 );
	$fehler = function ( $wo ) use ( $smtp ) {
		$e    = $smtp->getError();
		$code = (int) ( $e['smtp_code'] ?? 0 );
		if ( $code < 400 ) {
			$code = 'data' === $wo && str_contains( (string) ( $e['error'] ?? '' ), 'DATA END' ) ? -1 : 0;
		}
		$text = trim( ( $code > 0 ? $code . ' ' : '' ) . ( $e['smtp_code_ex'] ?? '' ) . ' ' . ( $e['detail'] ?? '' ) );
		if ( $smtp->connected() ) {
			$smtp->reset();
		}
		return array( $code, mb_substr( wp_strip_all_tags( fdp_utf8( $text !== '' ? $text : 'Die Verbindung zum Mailserver ist abgebrochen.' ) ), 0, 300 ), $wo );
	};
	try {
		$m = fdp_mailer( $daten );
		$m->setFrom( $daten['adresse'], dcw_nm_blog(), false );
		$m->addAddress( $brief['an'] );
		$m->isHTML( true );
		$m->Subject   = $brief['betreff'];
		$m->Body      = $brief['html'];
		$m->AltBody   = preg_replace( '/\r\n|\r|\n/', "\r\n", $brief['text'] );
		$m->MessageID = '<' . $brief['id'] . '@' . $domain . '>';
		foreach ( $brief['kopf'] as $name => $wert ) {
			$m->addCustomHeader( $name, $wert );
		}
		$m->preSend();
		$mail = $m->getSentMIMEMessage();
	} catch ( \PHPMailer\PHPMailer\Exception $e ) {
		return array( 553, mb_substr( wp_strip_all_tags( $e->getMessage() ), 0, 300 ), 'rcpt' ); // Mit dieser Adresse lässt sich keine Mail bauen.
	}
	if ( ! $smtp->mail( $daten['adresse'] ) ) {
		return $fehler( 'mail' );
	}
	if ( ! $smtp->recipient( $brief['an'] ) ) {
		return $fehler( 'rcpt' );
	}
	return $smtp->data( $mail ) ? array( 250, '', '' ) : $fehler( 'data' );
}

/* ---------------------------------------------------------------------------
 * Links und Kennungen
 * ------------------------------------------------------------------------- */

function dcw_nl_siegel( $z, $wofuer ) {
	return substr( hash_hmac( 'sha256', $wofuer . '|' . (int) $z->id, $z->schluessel ), 0, 24 );
}
/** Link aus der Mail. „an“ bestätigt die Anmeldung, „ab“ meldet ab. Ohne Eintrag entsteht der Link für Testmails. */
function dcw_nl_link( $z, $wofuer ) {
	return add_query_arg( 'nl', $wofuer . '-' . ( $z ? (int) $z->id . '-' . dcw_nl_siegel( $z, $wofuer ) : '0-test' ), home_url( '/' ) );
}
/** Kennung in der Message-ID. Kommt eine Mail zurück, steht sie darin, und niemand kann sie für fremde Einträge erfinden. */
function dcw_nl_kennung( $z, $ausgabe ) {
	return 'fdnl.' . (int) $ausgabe . '.' . (int) $z->id . '.' . dcw_nl_siegel( $z, 'mail' . (int) $ausgabe );
}
function dcw_nl_eintrag( $id ) {
	global $wpdb;
	$z = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . dcw_nl_tabelle() . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
	return $z && '' !== $z->schluessel ? $z : null;
}
/** Bedingung für alle, die den Newsletter über das Postfach bekommen. */
function dcw_nl_dabei_sql() {
	return "weg = 'postfach' AND bestaetigt IS NOT NULL AND abgemeldet IS NULL";
}
function dcw_nl_dabei( $email ) {
	global $wpdb;
	$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . dcw_nl_tabelle() . ' WHERE email = %s AND ' . dcw_nl_dabei_sql() . ' LIMIT 1', $email ) ); // phpcs:ignore WordPress.DB
	return $id ? dcw_nl_eintrag( $id ) : null;
}

/* ---------------------------------------------------------------------------
 * Anmelden
 * ------------------------------------------------------------------------- */

/** Das Formular ist geprüft: Nachweis anlegen und Bestätigungsmail schicken. Wer schon dabei ist, bekommt nur eine Auskunft. */
function dcw_nl_anmelden( $email, $quelle ) {
	global $wpdb;
	dcw_nl_tabelle_pruefen();
	$email = strtolower( $email );
	$z     = dcw_nl_dabei( $email );
	$schon = (bool) $z;
	if ( ! $z ) {
		$wpdb->insert( dcw_nl_tabelle(), array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'zeit'         => current_time( 'mysql' ),
			'email'        => $email,
			'quelle'       => mb_substr( $quelle, 0, 255 ),
			'text_version' => DCW_NL_TEXT_VERSION,
			'text'         => dcw_nl_einwilligungstext(),
			'ip'           => dcw_nl_ip_kurz(),
			'weg'          => 'postfach',
			'schluessel'   => bin2hex( random_bytes( 16 ) ),
		) );
		$z = dcw_nl_eintrag( $wpdb->insert_id );
		if ( ! $z ) {
			return false;
		}
	}
	list( $smtp, $daten, $grund ) = dcw_nl_verbinden( 8 );
	$code = 0;
	if ( $smtp ) {
		$link = dcw_nl_link( $z, $schon ? 'ab' : 'an' );
		list( $code, $grund ) = dcw_nl_zustellen( $smtp, $daten, array(
			'an'      => $z->email,
			'betreff' => $schon ? dcw_nl_schon_betreff() : dcw_nl_bestaetigung_betreff(),
			'html'    => $schon ? dcw_nl_mail_schon( $link ) : str_replace( '{{ params.DOIurl }}', esc_url( $link ), dcw_nl_mail_bestaetigung() ),
			'text'    => $schon ? dcw_nl_text_schon( $link ) : dcw_nl_text_bestaetigung( $link ),
			'id'      => dcw_nl_kennung( $z, 0 ),
			'kopf'    => array( 'Auto-Submitted' => 'auto-generated' ),
		) );
		$smtp->quit();
	}
	$da = 250 === $code || -1 === $code;
	if ( ! $schon ) {
		$wpdb->update( dcw_nl_tabelle(), array( 'antwort' => max( 0, $code ) ), array( 'id' => $z->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	if ( ! $da ) {
		dcw_nl_fehler_merken( 'Postfach', $code, $grund );
	}
	return $da;
}

/* ---------------------------------------------------------------------------
 * Die Seite hinter den Links
 * ------------------------------------------------------------------------- */

/** Vor der Hinweisseite (0): Wer sich abmelden will, muss das immer können. */
add_action( 'template_redirect', 'dcw_nl_link_annehmen', -1 );
function dcw_nl_link_annehmen() {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- das Siegel im Link ersetzt die Nonce, beides wird streng geprüft
	$nl = $_GET['nl'] ?? null;
	if ( ! is_string( $nl ) || ! preg_match( '/^(an|ab)-(\d{1,18})-([0-9a-z]{4,40})$/', $nl, $m ) ) {
		return;
	}
	$drueckt = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	// phpcs:enable
	if ( '0' === $m[2] ) {
		dcw_nl_seite_zeigen( 'Das war nur ein Test', 'Dieser Link stammt aus einer Testmail. In der echten Mail kann man sich hier mit einem Klick abmelden.' );
	}
	$z = dcw_nl_eintrag( (int) $m[2] );
	if ( ! $z || ! hash_equals( dcw_nl_siegel( $z, $m[1] ), $m[3] ) ) {
		dcw_nl_seite_zeigen( 'Dieser Link gilt nicht mehr', 'an' === $m[1] ? 'Links zum Bestätigen gelten etwa 30 Tage. Melde dich einfach noch einmal an.' : 'Vielleicht ist er unvollständig. Öffne ihn bitte direkt aus der Mail. Klappt es nicht, schreib uns kurz, dann tragen wir dich aus. Die Adresse steht im Impressum.' );
	}
	'ab' === $m[1] ? dcw_nl_link_ab( $z, $drueckt ) : dcw_nl_link_an( $z, $drueckt );
}

function dcw_nl_link_an( $z, $drueckt ) {
	global $wpdb;
	$t     = dcw_nl_tabelle();
	$dabei = array( 'Du bist dabei', 'Ab jetzt bekommst du vor den Spielen eine kurze Mail mit den neuen Beiträgen. Ganz unten steht darin immer ein Link, mit dem du dich wieder abmelden kannst.' );
	if ( $z->abgemeldet ) {
		dcw_nl_seite_zeigen( 'Dieser Link gilt nicht mehr', 'Mit diesem Link hast du dich schon einmal angemeldet und später wieder abgemeldet. Wenn du den Newsletter wieder möchtest, melde dich einfach neu an.' );
	}
	if ( $z->bestaetigt || dcw_nl_dabei( $z->email ) ) {
		dcw_nl_seite_zeigen( ...$dabei );
	}
	if ( ! $drueckt ) {
		dcw_nl_seite_zeigen( 'Newsletter bestätigen', 'Ein Klick noch, dann bekommst du vor den Spielen eine kurze Mail mit den neuen Beiträgen.', 'Ja, ich will den Newsletter' );
	}
	$wpdb->query( $wpdb->prepare( "UPDATE $t SET bestaetigt = %s WHERE id = %d AND bestaetigt IS NULL", current_time( 'mysql' ), $z->id ) ); // phpcs:ignore WordPress.DB
	dcw_nl_seite_zeigen( ...$dabei );
}

function dcw_nl_link_ab( $z, $drueckt ) {
	$weg = array( 'Du bist abgemeldet', 'Du bekommst keinen Newsletter mehr. Danke, dass du mitgelesen hast.' );
	if ( $z->abgemeldet ) {
		dcw_nl_seite_zeigen( ...$weg );
	}
	if ( ! $drueckt ) {
		dcw_nl_seite_zeigen( 'Newsletter abbestellen', 'Mit einem Klick bist du abgemeldet und bekommst keine Mail mehr.', 'Newsletter abbestellen' );
	}
	if ( ! dcw_nl_abmelden( $z->email, 'selbst' ) ) {
		dcw_nl_seite_zeigen( 'Das hat gerade nicht geklappt', 'Bitte versuch es in ein paar Minuten noch einmal oder schreib uns kurz, dann tragen wir dich aus. Die Adresse steht im Impressum.', 'Noch einmal versuchen', 503 );
	}
	dcw_nl_seite_zeigen( ...$weg );
}

/** Meldet eine Adresse überall ab, auch wenn sie inzwischen zu Brevo umgezogen ist. Grund: selbst, hand oder unzustellbar. */
function dcw_nl_abmelden( $email, $grund ) {
	global $wpdb;
	$t = dcw_nl_tabelle();
	// phpcs:disable WordPress.DB
	if ( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE email = %s AND weg = 'brevo' AND abgemeldet IS NULL", $email ) ) && dcw_nl_schluessel() !== '' ) {
		$code = dcw_nl_brevo( 'PUT', 'contacts/' . rawurlencode( $email ) . '?identifierType=email_id', array( 'unlinkListIds' => array( (int) dcw_nl_einstellungen()['liste'] ) ) )[0];
		if ( ! in_array( $code, array( 204, 404 ), true ) ) {
			return false;
		}
	}
	return false !== $wpdb->query( $wpdb->prepare( "UPDATE $t SET abgemeldet = %s, grund = %s WHERE email = %s AND bestaetigt IS NOT NULL AND abgemeldet IS NULL", current_time( 'mysql' ), $grund, $email ) );
	// phpcs:enable
}

/** Eine schlichte Seite im Design der Website, mit einem Knopf oder ohne. Danach ist Schluss. */
function dcw_nl_seite_zeigen( $titel, $text, $knopf = '', $status = 200 ) {
	global $wp_query;
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	$wp_query->init(); // Sonst hält das Theme die Seite für die Startseite.
	status_header( $status );
	nocache_headers();
	header( 'X-Robots-Tag: noindex' );
	header( 'Referrer-Policy: no-referrer' ); // Der Link soll nirgends sonst landen.
	add_filter( 'pre_get_document_title', fn() => $titel . ' – ' . dcw_nm_blog() );
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	get_header();
	echo '<main id="main" class="dcw-nl-seite"><header class="auftakt auftakt--dunkel"><div class="auftakt__text"><h1>' . esc_html( $titel ) . '</h1><p class="auftakt__vor">' . esc_html( $text ) . '</p>';
	if ( '' !== $knopf ) {
		echo '<form method="post" action=""><button class="dcw-newsletter__knopf">' . esc_html( $knopf ) . '</button></form>';
	} else {
		echo '<p class="auftakt__vor"><a href="' . esc_url( home_url( '/' ) ) . '">Zur Startseite</a></p>';
	}
	echo '</div></header></main>';
	get_footer();
	exit;
}
