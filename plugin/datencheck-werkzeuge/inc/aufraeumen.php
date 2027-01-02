<?php
defined( 'ABSPATH' ) || exit;

/**
 * Löschfristen aus der Datenschutzerklärung, einmal täglich:
 * - Kommentare: IP-Adresse und Browserkennung nach 60 Tagen. In den Kommentar-Mails steht keine IP.
 * - Von Hand gestartete Sicherungen nach 30 Tagen.
 * - Newsletter: nie bestätigte Anmeldungen nach 30 Tagen, der Nachweis drei Jahre nach Ende des Jahres
 *   der Abmeldung. Nur mit Brevo als Versandweg: abgemeldete Adressen dort 30 Tage nach der Abmeldung.
 *
 * Wer eine Frist ändert, muss auch die Datenschutzerklärung ändern.
 */
define( 'DCW_AF_KOMMENTAR_TAGE', 60 );
define( 'DCW_AF_SICHERUNG_TAGE', 30 );
define( 'DCW_AF_OFFEN_TAGE', 30 );
define( 'DCW_AF_BREVO_TAGE', 30 );
define( 'DCW_AF_NACHWEIS_JAHRE', 3 );
define( 'DCW_AF_HOECHSTENS', 200 ); // Abfragen bei Brevo pro Lauf.

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'dcw_af_taeglich' ) ) {
		wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'daily', 'dcw_af_taeglich' );
	}
} );
add_action( 'dcw_af_taeglich', 'dcw_af_kommentare' );
add_action( 'dcw_af_taeglich', 'dcw_af_sicherungen' );
add_action( 'dcw_af_taeglich', 'dcw_af_newsletter' );

function dcw_af_kommentare() {
	global $wpdb;
	$grenze = gmdate( 'Y-m-d H:i:s', time() - DCW_AF_KOMMENTAR_TAGE * DAY_IN_SECONDS );
	return $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->comments} SET comment_author_IP = '', comment_agent = '' WHERE comment_date_gmt < %s AND ( comment_author_IP <> '' OR comment_agent <> '' )", $grenze ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

function dcw_af_sicherungen() {
	$pfad = dcw_sg_ordner();
	foreach ( dcw_sg_liste() as $d ) {
		if ( $d['manuell'] && $d['zeit'] < time() - DCW_AF_SICHERUNG_TAGE * DAY_IN_SECONDS ) {
			wp_delete_file( $pfad . '/' . $d['name'] );
		}
	}
}

/** Anfrage an Brevo. Rückgabe: array( HTTP-Code, Daten ), Code 0 bei Verbindungsfehlern. */
function dcw_af_brevo( $methode, $pfad ) {
	$antwort = wp_remote_request( 'https://api.brevo.com/v3/contacts/' . $pfad, array(
		'method'  => $methode,
		'timeout' => 10,
		'headers' => array( 'api-key' => dcw_nl_schluessel(), 'accept' => 'application/json' ),
	) );
	if ( is_wp_error( $antwort ) ) {
		return array( 0, null );
	}
	return array( (int) wp_remote_retrieve_response_code( $antwort ), json_decode( (string) wp_remote_retrieve_body( $antwort ), true ) );
}
function dcw_af_pfad( $email ) {
	return rawurlencode( $email ) . '?identifierType=email_id';
}

/**
 * Stand einer Adresse bei Brevo:
 * aktiv       steht auf unserer Liste
 * abgemeldet  war auf unserer Liste und hat sich abgemeldet
 * gesperrt    von Brevo gesperrt, stand aber nie auf unserer Liste
 * ohne_liste  Kontakt gibt es, er steht aber auf keiner Liste
 * andere      steht nur auf einer anderen Liste (dann fassen wir nichts an)
 * weg         Brevo kennt die Adresse nicht
 * ungueltig   Brevo lehnt die Adresse ab
 * fehler      Störung oder falscher Schlüssel, dann wird nie etwas gelöscht
 */
function dcw_af_stand( $email, $liste ) {
	list( $code, $k ) = dcw_af_brevo( 'GET', dcw_af_pfad( $email ) );
	if ( $code === 404 && is_array( $k ) && ( isset( $k['message'] ) || isset( $k['code'] ) ) ) {
		return 'weg';
	}
	if ( $code === 400 ) {
		return 'ungueltig';
	}
	if ( $code !== 200 || ! is_array( $k ) || ! isset( $k['listIds'] ) || ! is_array( $k['listIds'] ) ) {
		return 'fehler';
	}
	if ( ! empty( $k['emailBlacklisted'] ) ) {
		$war_dabei = array_merge( $k['listIds'], (array) ( $k['listUnsubscribed'] ?? array() ) );
		return in_array( $liste, array_map( 'intval', $war_dabei ), true ) ? 'abgemeldet' : 'gesperrt';
	}
	if ( in_array( $liste, array_map( 'intval', $k['listIds'] ), true ) ) {
		return 'aktiv';
	}
	if ( $k['listIds'] ) {
		return 'andere';
	}
	return in_array( $liste, array_map( 'intval', (array) ( $k['listUnsubscribed'] ?? array() ) ), true ) ? 'abgemeldet' : 'ohne_liste';
}

function dcw_af_newsletter() {
	global $wpdb;
	$t = dcw_nl_tabelle();
	if ( ! get_option( 'dcw_nl_db' ) ) {
		return; // Noch nie eine Anmeldung.
	}
	dcw_nl_tabelle_pruefen();
	$vor = function ( $tage ) {
		return ( new DateTimeImmutable( 'now', wp_timezone() ) )->modify( '-' . (int) $tage . ' days' )->format( 'Y-m-d H:i:s' );
	};

	// phpcs:disable WordPress.DB
	// 1. Was sich ohne Brevo entscheiden lässt: abgelaufene Nachweise und Anmeldungen, die Brevo nie angenommen hat.
	$jahr = (int) current_time( 'Y' ) - DCW_AF_NACHWEIS_JAHRE;
	$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE abgemeldet IS NOT NULL AND abgemeldet < %s", $jahr . '-01-01 00:00:00' ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE bestaetigt IS NULL AND abgemeldet IS NULL AND zeit < %s AND ( weg = 'postfach' OR antwort BETWEEN 400 AND 499 )", $vor( DCW_AF_OFFEN_TAGE ) ) );

	// Ab hier geht es nur um Adressen bei Brevo.
	if ( ! $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE weg = 'brevo'" ) ) {
		return;
	}
	// 2. Passen Schlüssel und Liste überhaupt? Sonst sähe jede Adresse wie abgemeldet aus.
	$liste = (int) dcw_nl_einstellungen()['liste'];
	if ( dcw_nl_schluessel() === '' || ! $liste ) {
		return dcw_af_warnen();
	}
	list( $code, $l ) = dcw_af_brevo( 'GET', 'lists/' . $liste );
	if ( $code !== 200 || ! is_array( $l ) || (int) ( $l['id'] ?? 0 ) !== $liste ) {
		return dcw_af_warnen();
	}

	// Anderes Konto oder andere Liste als beim letzten Lauf: alle Adressen neu prüfen.
	$konto = md5( dcw_nl_schluessel() . '|' . $liste );
	if ( get_option( 'dcw_af_konto' ) !== $konto ) {
		$wpdb->query( "UPDATE $t SET brevo_weg = 0, geprueft = NULL" );
		update_option( 'dcw_af_konto', $konto, false );
	}

	// 3. Adressen abgleichen, am längsten nicht geprüfte zuerst.
	$adressen = $wpdb->get_col( $wpdb->prepare( "SELECT email FROM $t WHERE weg = 'brevo' AND brevo_weg = 0 GROUP BY email ORDER BY MIN( COALESCE( geprueft, '1970-01-01' ) ) ASC LIMIT %d", DCW_AF_HOECHSTENS ) );
	$jetzt    = current_time( 'mysql' );
	$fehler   = 0;
	foreach ( $adressen as $email ) {
		$stand = dcw_af_stand( $email, $liste );
		$wpdb->query( $wpdb->prepare( "UPDATE $t SET geprueft = %s WHERE weg = 'brevo' AND email = %s", $jetzt, $email ) );
		if ( $stand === 'fehler' ) {
			if ( ++$fehler >= 3 ) {
				dcw_af_warnen();
				break; // Brevo antwortet nicht richtig, morgen weiter.
			}
			continue;
		}
		if ( $stand === 'aktiv' ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET bestaetigt = COALESCE( bestaetigt, %s ), abgemeldet = NULL, brevo_weg = 0 WHERE weg = 'brevo' AND email = %s", $jetzt, $email ) );
			continue;
		}
		if ( $stand === 'abgemeldet' ) {
			// Wer abgemeldet ist, war vorher bestätigt. Nur nicht, wenn die Abmeldung schon bekannt war
			// und inzwischen eine neue, noch offene Anmeldung dazugekommen ist.
			$bekannt = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE weg = 'brevo' AND email = %s AND abgemeldet IS NOT NULL", $email ) );
			if ( ! $bekannt ) {
				$wpdb->query( $wpdb->prepare( "UPDATE $t SET bestaetigt = COALESCE( bestaetigt, %s ) WHERE weg = 'brevo' AND email = %s", $jetzt, $email ) );
			}
		}
		// Bestätigt, aber nicht mehr dabei: gilt ab jetzt als abgemeldet.
		if ( in_array( $stand, array( 'abgemeldet', 'gesperrt', 'ohne_liste', 'weg' ), true ) ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET abgemeldet = %s WHERE weg = 'brevo' AND email = %s AND bestaetigt IS NOT NULL AND abgemeldet IS NULL", $jetzt, $email ) );
		}
		$offen    = "SELECT COUNT(*) FROM $t WHERE weg = 'brevo' AND email = %s AND bestaetigt IS NULL";
		$verfallen = $wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE weg = 'brevo' AND email = %s AND bestaetigt IS NULL AND zeit < %s", $email, $vor( DCW_AF_OFFEN_TAGE ) ) );
		if ( $wpdb->get_var( $wpdb->prepare( $offen, $email ) ) || $stand === 'andere' || $stand === 'ungueltig' ) {
			continue; // Eine neue, noch offene Anmeldung geht vor.
		}
		// Bei Brevo löschen: abgemeldet und Frist vorbei, oder nie bestätigt und auf keiner Liste.
		$zeilen  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE weg = 'brevo' AND email = %s", $email ) );
		$faellig = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE weg = 'brevo' AND email = %s AND abgemeldet < %s", $email, $vor( DCW_AF_BREVO_TAGE ) ) );
		if ( $faellig || ( $verfallen && ! $zeilen && in_array( $stand, array( 'ohne_liste', 'gesperrt' ), true ) ) ) {
			$weg = $stand === 'weg' || in_array( dcw_af_brevo( 'DELETE', dcw_af_pfad( $email ) )[0], array( 204, 404 ), true );
			if ( $weg ) {
				$wpdb->query( $wpdb->prepare( "UPDATE $t SET brevo_weg = 1 WHERE weg = 'brevo' AND email = %s", $email ) );
			}
		}
	}
	// phpcs:enable
}

/** Höchstens eine Mail pro Woche. */
function dcw_af_warnen() {
	if ( get_transient( 'dcw_af_warnung' ) ) {
		return;
	}
	set_transient( 'dcw_af_warnung', 1, WEEK_IN_SECONDS );
	dcw_sz_mail( 'Newsletter-Abgleich klappt nicht', "Der tägliche Abgleich mit Brevo hat nicht funktioniert. Alte Anmeldungen werden deshalb gerade nicht gelöscht.\nBitte unter Einstellungen → Newsletter den API-Schlüssel und die Listen-ID prüfen." );
}

/**
 * WordPress schreibt die IP-Adresse in die Mails zu neuen Kommentaren. Dort würde sie
 * länger liegen als die 60 Tage, deshalb kommt sie gar nicht erst hinein.
 */
function dcw_af_mail_ohne_ip( $text, $id ) {
	$k = get_comment( $id );
	$text = preg_replace( '/ ?\((IP[- ][^:)]*):[^)]*\)/u', '', (string) $text );
	return $k && $k->comment_author_IP !== '' ? str_replace( $k->comment_author_IP, '', $text ) : $text;
}
add_filter( 'comment_notification_text', 'dcw_af_mail_ohne_ip', 10, 2 );
add_filter( 'comment_moderation_text', 'dcw_af_mail_ohne_ip', 10, 2 );
