<?php
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fehlertexte werden erst bei der Ausgabe maskiert, in fdp_seite_ausgeben().

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Versand über den eigenen Mailserver. Läuft absichtlich nicht über wp_mail(), damit kein anderes
 * Plugin mitliest und Benachrichtigungen der Website unverändert bleiben.
 */

define( 'FDP_ANHANG_MAX', 20 * MB_IN_BYTES );

function fdp_phpmailer_laden() {
	require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
	require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
	require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
}

/** Verbindet sich mit dem Ausgangsserver und meldet sich an. */
function fdp_smtp_anmelden( #[\SensitiveParameter] array $daten, $frist = 15 ) {
	fdp_phpmailer_laden();
	$smtp            = new SMTP();
	$smtp->Timeout   = $frist;
	$smtp->Timelimit = 60;
	$ich             = substr( strrchr( $daten['adresse'], '@' ), 1 ); // Sonst stünde der Name des Webservers in jeder Mail.
	$ssl             = $daten['smtp_art'] === 'ssl';
	$da              = @$smtp->connect( ( $ssl ? 'ssl://' : '' ) . $daten['smtp_host'], (int) $daten['smtp_port'], $frist ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $da || ! $smtp->hello( $ich ) || ( ! $ssl && ( ! $smtp->startTLS() || ! $smtp->hello( $ich ) ) ) ) {
		$smtp->close();
		throw new FDP_Fehler( sprintf( 'Keine verschlüsselte Verbindung zu %s über Port %d.', $daten['smtp_host'], $daten['smtp_port'] ), 'verbindung' );
	}
	if ( ! $smtp->authenticate( $daten['adresse'], $daten['passwort'] ) ) {
		$grund = $smtp->getError();
		$smtp->quit();
		throw new FDP_Fehler( trim( 'Der Mailserver nimmt die Anmeldung zum Versenden nicht an. ' . fdp_smtp_grund( $grund ) ), 'anmeldung' );
	}
	return $smtp;
}

function fdp_smtp_grund( array $fehler ) {
	$text = trim( ( $fehler['smtp_code'] ?? '' ) . ' ' . ( $fehler['detail'] ?? '' ) );
	return $text === '' ? '' : 'Meldung des Servers: ' . mb_substr( wp_strip_all_tags( fdp_utf8( $text ) ), 0, 300 );
}

/** Findet den Weg zum Versenden und meldet sich dort einmal an, ohne etwas zu verschicken. */
function fdp_smtp_weg_suchen( #[\SensitiveParameter] array $daten ) {
	foreach ( fdp_wege( 'smtp' ) as $weg ) {
		$daten['smtp_port'] = $weg[0];
		$daten['smtp_art']  = $weg[1];
		try {
			fdp_smtp_anmelden( $daten, 8 )->quit();
			return $daten;
		} catch ( FDP_Fehler $e ) {
			if ( $e->art === 'anmeldung' ) {
				throw $e;
			}
		}
	}
	throw new FDP_Fehler( 'Vom Webserver aus ist kein Port zum Versenden erreichbar.', 'verbindung' );
}

function fdp_mailer( #[\SensitiveParameter] array $daten ) {
	fdp_phpmailer_laden();
	$domain         = substr( strrchr( $daten['adresse'], '@' ), 1 );
	$m              = new PHPMailer( true );
	$m->isSMTP();
	$m->Hostname    = $domain;
	$m->XMailer     = ' '; // Ein Leerzeichen heißt: diese Zeile weglassen.
	$m->CharSet     = PHPMailer::CHARSET_UTF8;
	$m->Encoding    = PHPMailer::ENCODING_QUOTED_PRINTABLE;
	$m->MessageID   = '<' . bin2hex( random_bytes( 16 ) ) . '@' . $domain . '>';
	$m->MessageDate = ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( 'D, j M Y H:i:s O' );
	$m->setFrom( $daten['adresse'], $daten['name'], false );
	$m->Sender      = $daten['adresse'];
	return $m;
}

/**
 * Zerlegt eine Eingabe wie „Anna Beispiel <anna@example.org>, bernd@example.org“.
 * Gibt array( Adressen, Unverstandenes ) zurück.
 */
function fdp_eingabe_adressen( $eingabe ) {
	fdp_phpmailer_laden();
	$gut    = array();
	$falsch = array();
	preg_match_all( '/(?:"(?:[^"\\\\]|\\\\.)*"|<[^>]*>|[^,;\r\n"<]|["<])+/u', (string) $eingabe, $stuecke );
	foreach ( $stuecke[0] as $s ) {
		$s = trim( $s );
		if ( $s === '' ) {
			continue;
		}
		$name = '';
		$mail = $s;
		if ( preg_match( '/^(.*)<([^<>]+)>$/su', $s, $m ) ) {
			$name = trim( str_replace( '\\', '', $m[1] ), " \t\"'" );
			$mail = trim( $m[2] );
			if ( strpbrk( preg_replace( '/"(?:[^"\\\\]|\\\\.)*"/', '', $m[1] ), '<>@' ) !== false ) {
				$falsch[] = $s; // Zwei Adressen ohne Komma dazwischen. Sonst ginge die erste stillschweigend unter.
				continue;
			}
		}
		$name = trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $name ) );
		if ( PHPMailer::validateAddress( fdp_punycode( $mail ), 'html5' ) && strpos( (string) strrchr( $mail, '@' ), '.' ) !== false ) {
			$gut[ strtolower( $mail ) ] = array( 'name' => $name, 'adresse' => $mail );
		} else {
			$falsch[] = $s;
		}
	}
	return array( array_values( $gut ), $falsch );
}

/** Umlautdomains prüfbar machen. Beim Versand wandelt PHPMailer sie selbst um. */
function fdp_punycode( $mail ) {
	$ort = strrpos( $mail, '@' );
	if ( $ort === false || ! function_exists( 'idn_to_ascii' ) || ! preg_match( '/[\x80-\xff]/', substr( $mail, $ort ) ) ) {
		return $mail;
	}
	$domain = idn_to_ascii( substr( $mail, $ort + 1 ), IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 );
	return $domain ? substr( $mail, 0, $ort + 1 ) . $domain : $mail;
}

/**
 * Verschickt eine Mail und legt sie unter „Gesendet“ ab.
 *
 * @param array $brief an, cc, bcc (Adresslisten), betreff, text, anhaenge (name + pfad oder inhalt),
 *                     bezug (id, kette), original (ordner, uid, uv, marke) zum Markieren nach dem Versand.
 * @return array Hinweise, die nach dem Versand angezeigt werden.
 */
function fdp_senden( #[\SensitiveParameter] array $daten, array $brief ) {
	$smtp       = fdp_smtp_anmelden( $daten );
	$m          = fdp_mailer( $daten );
	$angenommen = 0;
	$hinweise   = array();
	try {
		foreach ( array( 'an' => 'addAddress', 'cc' => 'addCC', 'bcc' => 'addBCC' ) as $feld => $methode ) {
			foreach ( $brief[ $feld ] as $a ) {
				$m->$methode( $a['adresse'], $a['name'] );
			}
		}
		$m->Subject = $brief['betreff'];
		$m->Body    = preg_replace( '/\r\n|\r|\n/', "\r\n", $brief['text'] ); // Nur so bleiben Zeilenumbrüche beim Kodieren welche.
		if ( ! empty( $brief['bezug']['id'] ) ) {
			$m->addCustomHeader( 'In-Reply-To', $brief['bezug']['id'] );
			$m->addCustomHeader( 'References', $brief['bezug']['kette'] );
		}
		foreach ( $brief['anhaenge'] as $a ) {
			if ( isset( $a['pfad'] ) ) {
				$m->addAttachment( $a['pfad'], $a['name'], PHPMailer::ENCODING_BASE64, fdp_typ( $a['name'] ) );
			} else {
				$m->addStringAttachment( $a['inhalt'], $a['name'], PHPMailer::ENCODING_BASE64, fdp_typ( $a['name'] ) );
			}
		}
		$m->action_function = function ( $klappt ) use ( &$angenommen ) {
			$angenommen += $klappt ? 1 : 0;
		};
		$m->AllowEmpty = true; // Nur ein Foto ohne Text ist auch eine Mail.
		$m->setSMTPInstance( $smtp );
		$m->send();
	} catch ( \PHPMailer\PHPMailer\Exception $e ) {
		if ( $angenommen === 0 ) {
			$fehler = $smtp->getError();
			$grund  = fdp_smtp_grund( $fehler );
			$smtp->close();
			if ( strpos( (string) ( $fehler['error'] ?? '' ), 'DATA END' ) !== false && (int) ( $fehler['smtp_code'] ?? 0 ) < 400 ) {
				// Die Mail war vollständig übertragen, nur die Bestätigung fehlt.
				throw new FDP_Fehler( 'Die Verbindung brach ab, als die Mail schon übertragen war. Vielleicht ist sie angekommen, vielleicht nicht. Frag im Zweifel nach, bevor du noch einmal auf „Senden“ klickst.', 'unklar' );
			}
			throw new FDP_Fehler( 'Die Mail wurde nicht verschickt. ' . ( $grund !== '' ? $grund : mb_substr( wp_strip_all_tags( fdp_utf8( $e->getMessage() ) ), 0, 300 ) ) );
		}
		// Einzelne Adressen wurden abgelehnt, an die übrigen ist die Mail schon unterwegs.
		$hinweise[] = 'Nicht an alle Adressen ging die Mail raus. ' . trim( mb_substr( wp_strip_all_tags( fdp_utf8( $e->getMessage() ) ), 0, 300 ) );
	}

	$imap = null;
	try {
		$kopie = $m->getSentMIMEMessage();
		if ( $brief['bcc'] ) {
			// Empfänger sehen Blindkopien nie. In der eigenen Ablage sollen sie nachlesbar sein.
			$kopie = $m->addrAppend( 'Bcc', $m->getBccAddresses() ) . $kopie;
		}
		$imap   = fdp_imap( $daten );
		$ordner = fdp_ordner_mit_rolle( fdp_ordner( $imap ), 'gesendet' );
		if ( $ordner === '' ) {
			throw new FDP_Fehler( 'kein Ordner' );
		}
		$imap->ablegen( $ordner, preg_replace( '/\r\n|\r|\n/', "\r\n", $kopie ) );
	} catch ( FDP_Fehler $e ) {
		$hinweise[] = 'Die Kopie im Ordner „Gesendet“ konnte nicht abgelegt werden. Die Mail selbst ist raus, bitte nicht noch einmal senden.';
	}
	if ( $imap && ! empty( $brief['original'] ) ) {
		try {
			$imap->oeffnen( $brief['original']['ordner'], true );
			if ( $imap->gueltigkeit === (int) $brief['original']['uv'] ) {
				$imap->markieren( array( $brief['original']['uid'] ), $brief['original']['marke'] );
			}
		} catch ( FDP_Fehler $e ) {
			unset( $e ); // Nur eine Markierung. Vielleicht wurde das Original inzwischen gelöscht.
		}
	}
	if ( $imap ) {
		$imap->schliessen();
	}
	return $hinweise;
}

function fdp_typ( $name ) {
	$typ = wp_check_filetype( $name, wp_get_mime_types() )['type'];
	return $typ ? $typ : 'application/octet-stream';
}
