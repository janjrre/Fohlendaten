<?php
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.WP.AlternativeFunctions -- Hier geht es um Netzverbindungen, nicht um Dateien.

/** Verbindung zum Postfach, besondere Ordner und Einrichtung. */

// Serverdaten von IONOS: https://www.ionos.de/hilfe/e-mail/allgemeine-themen/serverinformationen-fuer-imap-pop3-und-smtp/
define( 'FDP_IMAP_HOST', 'imap.ionos.de' );
define( 'FDP_SMTP_HOST', 'smtp.ionos.de' );

/** Mögliche Wege zum Server, der sicherste zuerst. Unverschlüsselt geht es nie. */
function fdp_wege( $art ) {
	$wege = $art === 'imap'
		? array( array( 993, 'ssl' ), array( 143, 'starttls' ) )
		: array( array( 465, 'ssl' ), array( 587, 'starttls' ), array( 25, 'starttls' ) );
	return apply_filters( 'fdp_wege', $wege, $art );
}

/**
 * Prüft ohne Zugangsdaten, welche Ports vom Webserver aus erreichbar sind. Manche Hoster sperren sie.
 * Das Ergebnis enthält nichts Privates und liegt offen in der Datenbank.
 */
function fdp_ports_pruefen( $imap, $smtp ) {
	$ergebnis = array( 'zeit' => time() );
	foreach ( array( 'imap' => $imap, 'smtp' => $smtp ) as $art => $host ) {
		foreach ( fdp_wege( $art ) as $weg ) {
			$draht = @stream_socket_client( ( $weg[1] === 'ssl' ? 'ssl://' : 'tcp://' ) . $host . ':' . $weg[0], $nr, $text, 4 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$ergebnis[ $art . ' ' . $weg[0] ] = $draht ? 'offen' : 'zu (' . sanitize_text_field( fdp_utf8( $text !== '' ? $text : 'keine Antwort' ) ) . ')';
			if ( $draht ) {
				fclose( $draht );
			}
		}
	}
	update_option( 'fdp_verbindung', $ergebnis, false );
	return $ergebnis;
}

/** Öffnet das eingerichtete Postfach. */
function fdp_imap( #[\SensitiveParameter] $daten = null ) {
	$daten = $daten ? $daten : fdp_tresor_lesen();
	if ( ! $daten ) {
		throw new FDP_Fehler( 'Das Postfach ist noch nicht eingerichtet.', 'verbindung' );
	}
	$imap = FDP_Imap::verbinden( $daten['imap_host'], $daten['imap_port'], $daten['imap_art'] );
	try {
		$imap->anmelden( $daten['adresse'], $daten['passwort'] );
	} catch ( FDP_Fehler $e ) {
		if ( $e->art === 'anmeldung' ) {
			// Der Zähler im Menü soll ein geändertes Passwort nicht weiter ausprobieren und das Postfach sperren.
			set_transient( 'fdp_pause', 1, 6 * HOUR_IN_SECONDS );
		}
		$imap->schliessen();
		throw $e;
	}
	delete_transient( 'fdp_pause' );
	return $imap;
}

/** Sucht für neue Zugangsdaten den ersten Weg, der klappt. Gibt die ergänzten Daten zurück. */
function fdp_imap_weg_suchen( #[\SensitiveParameter] array $daten ) {
	$fehler = null;
	foreach ( fdp_wege( 'imap' ) as $weg ) {
		$daten['imap_port'] = $weg[0];
		$daten['imap_art']  = $weg[1];
		try {
			fdp_imap( $daten )->schliessen();
			return $daten;
		} catch ( FDP_Fehler $e ) {
			$fehler = $fehler && $e->art === 'verbindung' ? $fehler : $e;
			if ( $e->art === 'anmeldung' ) {
				break;
			}
		}
	}
	throw $fehler;
}

/** Ordner mit Rolle: eingang, gesendet, entwuerfe, spam, papierkorb oder leer. */
function fdp_ordner( FDP_Imap $imap ) {
	$merkmale = array( '\sent' => 'gesendet', '\drafts' => 'entwuerfe', '\junk' => 'spam', '\trash' => 'papierkorb' );
	$namen    = array(
		'gesendet'   => array( 'gesendete objekte', 'gesendet', 'gesendete elemente', 'sent', 'sent items', 'sent messages' ),
		'entwuerfe'  => array( 'entwürfe', 'drafts', 'draft' ),
		'spam'       => array( 'spam', 'junk', 'spamverdacht', 'junk-e-mail', 'junk e-mail' ),
		'papierkorb' => array( 'papierkorb', 'trash', 'gelöschte objekte', 'gelöschte elemente', 'deleted items', 'deleted messages' ),
	);
	$titel    = array( 'eingang' => 'Posteingang', 'gesendet' => 'Gesendet', 'entwuerfe' => 'Entwürfe', 'spam' => 'Spam', 'papierkorb' => 'Papierkorb' );
	$liste    = $imap->ordner();
	$vergeben = array();
	foreach ( $liste as $i => $o ) {
		$rolle = $o['name'] === 'INBOX' ? 'eingang' : '';
		foreach ( $o['merkmale'] as $m ) {
			$rolle = $merkmale[ $m ] ?? $rolle;
		}
		$rolle                = isset( $vergeben[ $rolle ] ) ? '' : $rolle;
		$liste[ $i ]['rolle'] = $rolle;
		if ( $rolle !== '' ) {
			$vergeben[ $rolle ] = true;
		}
	}
	// Wo der Server keine Rollen nennt, entscheidet der Name. Unterordner wie „Archiv/Papierkorb“ zählen nicht.
	foreach ( $namen as $rolle => $moeglich ) {
		foreach ( $moeglich as $name ) {
			foreach ( $liste as $i => $o ) {
				$kurz = $o['trenner'] !== '' ? preg_replace( '/^INBOX' . preg_quote( $o['trenner'], '/' ) . '/i', '', $o['titel'] ) : $o['titel'];
				if ( ! isset( $vergeben[ $rolle ] ) && $o['rolle'] === '' && mb_strtolower( $kurz ) === $name ) {
					$liste[ $i ]['rolle'] = $rolle;
					$vergeben[ $rolle ]   = true;
				}
			}
		}
	}
	foreach ( $liste as $i => $o ) {
		$liste[ $i ]['titel'] = $titel[ $o['rolle'] ] ?? ( $o['trenner'] !== '' ? str_replace( $o['trenner'], ' / ', preg_replace( '/^INBOX' . preg_quote( $o['trenner'], '/' ) . '/i', '', $o['titel'] ) ) : $o['titel'] );
	}
	$folge = array_flip( array_keys( $titel ) );
	usort( $liste, function ( $a, $b ) use ( $folge ) {
		return array( $folge[ $a['rolle'] ] ?? 9, mb_strtolower( $a['titel'] ) ) <=> array( $folge[ $b['rolle'] ] ?? 9, mb_strtolower( $b['titel'] ) );
	} );
	return $liste;
}

function fdp_ordner_mit_rolle( array $liste, $rolle ) {
	foreach ( $liste as $o ) {
		if ( $o['rolle'] === $rolle ) {
			return $o['name'];
		}
	}
	return '';
}

/** Alles, was zum Anzeigen und Beantworten einer Mail nötig ist, ohne die Texte. */
function fdp_mail( FDP_Imap $imap, $uid ) {
	$roh = $imap->holen( array( $uid ), 'FLAGS INTERNALDATE ENVELOPE BODYSTRUCTURE' )[ $uid ] ?? null;
	if ( ! $roh ) {
		throw new FDP_Fehler( 'Diese Mail gibt es hier nicht mehr. Vielleicht wurde sie verschoben oder gelöscht.' );
	}
	$mail            = fdp_umschlag( $roh['ENVELOPE'] ?? null );
	$mail['uid']     = (int) $uid;
	$mail['marken']  = array_map( 'strtolower', array_filter( (array) ( $roh['FLAGS'] ?? array() ), 'is_string' ) );
	$mail['zeit']    = (int) strtotime( (string) ( $roh['INTERNALDATE'] ?? '' ) );
	$mail['teile']   = fdp_aufbau( $roh['BODYSTRUCTURE'] ?? null );
	return $mail;
}

/** Der Ordner wurde auf dem Server neu angelegt: Die Nummern in der Adresse meinen dann andere Mails. */
function fdp_gueltigkeit_pruefen( FDP_Imap $imap, $erwartet ) {
	if ( (int) $erwartet !== $imap->gueltigkeit ) {
		throw new FDP_Fehler( 'Der Ordner hat sich auf dem Mailserver geändert. Bitte öffne ihn neu.' );
	}
}
