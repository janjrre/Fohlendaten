<?php
defined( 'ABSPATH' ) || exit;

/**
 * Ablauf der Postfach-Seite. Alles, was mit dem Mailserver spricht, passiert vor der ersten Ausgabe
 * (Haken „load-…“), damit danach weitergeleitet oder eine Datei ausgeliefert werden kann.
 */

define( 'FDP_PRO_SEITE', 25 );

add_action( 'admin_menu', function () {
	$daten = fdp_tresor_lesen();
	if ( $daten && (int) $daten['besitzer'] !== get_current_user_id() ) {
		return; // Das Postfach gehört einem anderen Konto.
	}
	$neu   = $daten ? (int) get_transient( 'fdp_ungelesen' ) : 0;
	$marke = sprintf( ' <span id="fdp-zaehler" class="awaiting-mod count-%1$d"><span class="pending-count">%1$d</span></span>', $neu );
	$haken = add_menu_page( 'Postfach', 'Postfach' . $marke, 'manage_options', FDP_SEITE, 'fdp_seite_ausgeben', 'dashicons-email-alt', 26 );
	add_action( 'load-' . $haken, 'fdp_ablauf' );
	add_action( 'admin_print_styles-' . $haken, function () {
		wp_enqueue_style( 'fdp', FDP_URL . 'assets/postfach.css', array(), FDP_VERSION );
		wp_enqueue_script( 'fdp', FDP_URL . 'assets/postfach.js', array(), FDP_VERSION, array( 'in_footer' => true ) );
	} );
} );

/** Zahl der ungelesenen Mails im Menü, höchstens alle fünf Minuten neu und erst nach dem Laden der Seite. */
add_action( 'admin_enqueue_scripts', function () {
	if ( get_transient( 'fdp_ungelesen' ) === false && ! get_transient( 'fdp_pause' ) && fdp_darf_lesen() ) {
		wp_enqueue_script( 'fdp-zaehler', FDP_URL . 'assets/zaehler.js', array(), FDP_VERSION, array( 'in_footer' => true ) );
		wp_localize_script( 'fdp-zaehler', 'fdpZaehler', array( 'url' => admin_url( 'admin-ajax.php' ), 'pruef' => wp_create_nonce( 'fdp-zaehlen' ) ) );
	}
} );

add_action( 'wp_ajax_fdp_zaehlen', function () {
	check_ajax_referer( 'fdp-zaehlen', 'pruef' );
	if ( ! fdp_darf_lesen() || get_transient( 'fdp_pause' ) ) {
		wp_send_json_error( null, 403 );
	}
	$neu = get_transient( 'fdp_ungelesen' );
	if ( $neu === false ) {
		try {
			$imap = fdp_imap();
			$neu  = $imap->ungelesen( 'INBOX' );
			$imap->schliessen();
		} catch ( FDP_Fehler $e ) {
			$neu = 0;
		}
		set_transient( 'fdp_ungelesen', (int) $neu, 5 * MINUTE_IN_SECONDS );
	}
	wp_send_json_success( (int) $neu );
} );

/* ---------------------------------------------------------------------------
 * Eingaben
 * ------------------------------------------------------------------------- */

function fdp_url( array $teile = array() ) {
	return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $teile ) ), admin_url( 'admin.php?page=' . FDP_SEITE ) );
}

/** Ein Textfeld aus GET oder POST, ohne Schrägstriche von WordPress und nur gültiges UTF-8. */
function fdp_feld( array $quelle, $name, $vorgabe = '' ) {
	return isset( $quelle[ $name ] ) && is_string( $quelle[ $name ] ) ? mb_scrub( wp_unslash( $quelle[ $name ] ), 'UTF-8' ) : $vorgabe;
}

function fdp_lage( $neu = null ) {
	static $lage = array( 'ansicht' => 'liste', 'fehler' => array(), 'hinweise' => array() );
	if ( is_array( $neu ) ) {
		$lage = array_merge( $lage, $neu );
	}
	return $lage;
}

function fdp_melden( $art, $text ) {
	$lage           = fdp_lage();
	$lage[ $art ][] = $text;
	fdp_lage( $lage );
}

/* ---------------------------------------------------------------------------
 * Ablauf
 * ------------------------------------------------------------------------- */

// phpcs:disable WordPress.Security.NonceVerification -- Die Prüfung steht jeweils bei der Aktion.
function fdp_ablauf() {
	if ( ! fdp_im_browser() ) {
		wp_die( 'Das Postfach lässt sich nur im Browser und nur von einem Administrator öffnen.', 403 );
	}
	nocache_headers();
	header( 'Referrer-Policy: same-origin' );
	wp_raise_memory_limit( 'admin' );

	$post = isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST';
	$tun  = $post ? fdp_feld( $_POST, 'fdp_tun' ) : '';

	if ( $tun === 'einrichten' || $tun === 'trennen' ) {
		check_admin_referer( 'fdp-einrichten' );
		$tun === 'trennen' ? fdp_tun_trennen() : fdp_tun_einrichten();
		return;
	}
	if ( ! fdp_darf_lesen() ) {
		fdp_lage( array( 'ansicht' => 'einstellungen' ) );
		if ( get_option( 'fdp_tresor' ) ) {
			fdp_melden( 'fehler', 'Die gespeicherten Zugangsdaten lassen sich nicht mehr lesen, zum Beispiel weil sich die Sicherheitsschlüssel in der wp-config.php geändert haben. Bitte richte das Postfach neu ein.' );
		}
		return;
	}

	$ansicht = fdp_feld( $_GET, 'ansicht', 'liste' );
	$imap    = null;
	try {
		if ( $tun === 'senden' ) {
			if ( ! fdp_tun_senden() ) {
				return;
			}
			$ansicht = 'liste';
		}
		if ( $ansicht === 'einstellungen' ) {
			fdp_lage( array( 'ansicht' => 'einstellungen' ) );
			return;
		}
		if ( $ansicht === 'schreiben' && fdp_feld( $_GET, 'uid' ) === '' ) {
			fdp_lage( array( 'ansicht' => 'schreiben', 'brief' => fdp_neuer_brief() ) );
			return;
		}
		$imap = fdp_imap();
		if ( $tun === 'aktion' ) {
			check_admin_referer( 'fdp-aktion' );
			fdp_tun_aktion( $imap );
		}
		if ( $ansicht === 'mail' ) {
			fdp_zeige_mail( $imap );
		} elseif ( $ansicht === 'schreiben' ) {
			fdp_zeige_antwort( $imap );
		} elseif ( $ansicht === 'anhang' ) {
			fdp_zeige_anhang( $imap );
		} else {
			fdp_zeige_liste( $imap );
		}
	} catch ( FDP_Fehler $e ) {
		fdp_melden( 'fehler', $e->getMessage() );
		fdp_lage( array( 'ansicht' => 'fehler', 'art' => $e->art ) );
	} finally {
		if ( $imap ) {
			$imap->schliessen();
		}
	}
}

function fdp_zeige_liste( FDP_Imap $imap ) {
	$ordner  = fdp_ordner( $imap );
	$name    = fdp_feld( $_GET, 'ordner', 'INBOX' );
	$suche   = trim( fdp_feld( $_GET, 'suche' ) );
	$imap->oeffnen( $name );
	$uids    = $imap->suchen( $suche );
	$seiten  = max( 1, (int) ceil( count( $uids ) / FDP_PRO_SEITE ) );
	$seite   = min( $seiten, max( 1, (int) fdp_feld( $_GET, 'blatt', '1' ) ) );
	$auswahl = array_slice( $uids, ( $seite - 1 ) * FDP_PRO_SEITE, FDP_PRO_SEITE );
	$roh     = $imap->holen( $auswahl, 'FLAGS INTERNALDATE ENVELOPE BODYSTRUCTURE' );
	$mails   = array();
	foreach ( $auswahl as $uid ) {
		if ( isset( $roh[ $uid ] ) ) {
			$m           = fdp_umschlag( $roh[ $uid ]['ENVELOPE'] ?? null );
			$m['uid']    = $uid;
			$m['marken'] = array_map( 'strtolower', array_filter( (array) ( $roh[ $uid ]['FLAGS'] ?? array() ), 'is_string' ) );
			$m['zeit']   = (int) strtotime( (string) ( $roh[ $uid ]['INTERNALDATE'] ?? '' ) );
			$m['anhang'] = fdp_hat_anhang( fdp_teile( $roh[ $uid ]['BODYSTRUCTURE'] ?? null ) );
			$mails[]     = $m;
		}
	}
	$gueltigkeit = $imap->gueltigkeit;
	$neu         = $imap->ungelesen( 'INBOX' );
	set_transient( 'fdp_ungelesen', $neu, 5 * MINUTE_IN_SECONDS );
	fdp_lage( array( 'ansicht' => 'liste' ) + compact( 'ordner', 'name', 'suche', 'seite', 'seiten', 'mails', 'gueltigkeit', 'neu' ) + array( 'gesamt' => count( $uids ) ) );
	$info = fdp_feld( $_GET, 'info' );
	if ( $info === 'gesendet' ) {
		fdp_melden( 'hinweise', 'Die Mail ist verschickt.' );
	} elseif ( $info === 'eingerichtet' ) {
		fdp_melden( 'hinweise', 'Das Postfach ist eingerichtet.' );
	}
}

/** Öffnet die Mail aus der Adresse und prüft, ob die Nummer noch dieselbe Mail meint. */
function fdp_mail_aus_adresse( FDP_Imap $imap, array $quelle, $aendern = false ) {
	$ordner = fdp_feld( $quelle, 'ordner', 'INBOX' );
	$imap->oeffnen( $ordner, $aendern );
	fdp_gueltigkeit_pruefen( $imap, fdp_feld( $quelle, 'uv' ) );
	$mail                = fdp_mail( $imap, (int) fdp_feld( $quelle, 'uid' ) );
	$mail['ordner']      = $ordner;
	$mail['gueltigkeit'] = $imap->gueltigkeit;
	return $mail;
}

function fdp_zeige_mail( FDP_Imap $imap ) {
	$ordner = fdp_ordner( $imap );
	$mail   = fdp_mail_aus_adresse( $imap, $_GET, true );
	$inhalt = fdp_inhalt( $imap, $mail['uid'], $mail['teile'] );
	$bilder = isset( $_GET['bilder'] ) && wp_verify_nonce( fdp_feld( $_GET, 'bilder' ), 'fdp-bilder-' . $mail['uid'] );

	$rahmen     = '';
	$gesperrt   = 0;
	$nur_text   = fdp_feld( $_GET, 'nur_text' ) === '1';
	if ( $inhalt['html'] !== '' && ! $nur_text ) {
		$eingebettet = array();
		$platz       = 8 * MB_IN_BYTES;
		foreach ( $inhalt['anhaenge'] as $i => $t ) {
			$benutzt = $t['kennung'] !== '' && ( stripos( $inhalt['html'], 'cid:' . $t['kennung'] ) !== false || stripos( $inhalt['html'], 'cid:' . rawurlencode( $t['kennung'] ) ) !== false );
			if ( $benutzt && preg_match( '#^image/(png|jpe?g|gif|webp)$#', $t['typ'] ) && $t['groesse'] < $platz ) {
				$platz -= $t['groesse'];
				$bild   = fdp_entpacken( $imap->teil( $mail['uid'], $t['nummer'] ), $t['kodierung'] );
				$eingebettet[ $t['kennung'] ] = 'data:' . $t['typ'] . ';base64,' . base64_encode( $bild );
				if ( $t['ablage'] !== 'attachment' ) {
					unset( $inhalt['anhaenge'][ $i ] );
				}
			}
		}
		$sauber   = fdp_html_saeubern( $inhalt['html'], $eingebettet, $bilder );
		$gesperrt = $sauber['bilder'];
		$rahmen   = fdp_rahmen_seite( $sauber['html'], $bilder );
	}
	if ( ! in_array( '\seen', $mail['marken'], true ) ) {
		$imap->markieren( array( $mail['uid'] ), '\Seen' );
		if ( $mail['ordner'] === 'INBOX' && get_transient( 'fdp_ungelesen' ) ) {
			set_transient( 'fdp_ungelesen', max( 0, (int) get_transient( 'fdp_ungelesen' ) - 1 ), 5 * MINUTE_IN_SECONDS );
		}
	}
	fdp_lage( array( 'ansicht' => 'mail', 'name' => $mail['ordner'], 'neu' => $imap->ungelesen( 'INBOX' ) ) + compact( 'ordner', 'mail', 'inhalt', 'rahmen', 'gesperrt', 'nur_text' ) );
}

function fdp_zeige_anhang( FDP_Imap $imap ) {
	check_admin_referer( 'fdp-anhang' );
	$mail   = fdp_mail_aus_adresse( $imap, $_GET );
	$nummer = fdp_feld( $_GET, 'teil' );
	foreach ( $mail['teile'] as $t ) {
		if ( $t['nummer'] !== $nummer || $t['text'] ) {
			continue;
		}
		$datei = fdp_entpacken( $imap->teil( $mail['uid'], $nummer ), $t['kodierung'] );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		// Immer nur herunterladen, nie im Browser öffnen: Ein HTML-Anhang hätte sonst Zugriff auf die Anmeldung.
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . preg_replace( '/[^A-Za-z0-9._ -]/', '_', remove_accents( $t['name'] ) ) . '"; filename*=UTF-8\'\'' . rawurlencode( $t['name'] ) );
		header( 'Content-Length: ' . strlen( $datei ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: sandbox; default-src 'none'" );
		echo $datei; // phpcs:ignore WordPress.Security.EscapeOutput
		$imap->schliessen();
		exit;
	}
	throw new FDP_Fehler( 'Diesen Anhang gibt es nicht.' );
}

/* ---------------------------------------------------------------------------
 * Schreiben
 * ------------------------------------------------------------------------- */

function fdp_neuer_brief() {
	$sig = fdp_tresor_lesen()['signatur'];
	return array(
		'art'       => 'neu',
		'an'        => '',
		'cc'        => '',
		'bcc'       => '',
		'betreff'   => '',
		'text'      => $sig !== '' ? "\n\n" . $sig : '',
		'bezug'     => null,
		'mitnehmen' => array(),
	);
}

function fdp_zeige_antwort( FDP_Imap $imap ) {
	$art = fdp_feld( $_GET, 'art' );
	$art = in_array( $art, array( 'antwort', 'alle', 'weiter' ), true ) ? $art : 'antwort';
	$mail   = fdp_mail_aus_adresse( $imap, $_GET );
	$inhalt = fdp_inhalt( $imap, $mail['uid'], $mail['teile'] );
	$eigen  = strtolower( fdp_tresor_lesen()['adresse'] );
	$brief  = fdp_neuer_brief();
	$zeit   = wp_date( 'd.m.Y \u\m H:i', $mail['zeit'] );
	$von    = $mail['von'][0] ?? array( 'name' => '', 'adresse' => 'unbekannt' );
	$rein   = trim( preg_replace( '/^(\s*(re|aw|antw|antwort|fwd?|wg)\s*(\[\d+\])?\s*:)+/iu', '', $mail['betreff'] ) );
	$alt    = mb_substr( $inhalt['text'], 0, 100000 );

	$brief['art']   = $art;
	$brief['bezug'] = array( 'ordner' => $mail['ordner'], 'uid' => $mail['uid'], 'uv' => $mail['gueltigkeit'] );
	if ( $art === 'weiter' ) {
		$brief['betreff'] = 'Fwd: ' . $rein;
		$brief['text']   .= "\n\n---------- Weitergeleitete Mail ----------\nVon: " . fdp_adresse_text( $von ) . "\nDatum: " . $zeit . "\nBetreff: " . $mail['betreff']
			. "\nAn: " . implode( ', ', array_map( 'fdp_adresse_text', $mail['an'] ) ) . "\n\n" . $alt;
		foreach ( $inhalt['anhaenge'] as $t ) {
			$brief['mitnehmen'][] = $t + array( 'an' => true );
		}
	} else {
		// Bei eigenen, schon gesendeten Mails geht die Antwort an die damaligen Empfänger.
		$selbst = strtolower( $von['adresse'] ) === $eigen;
		$an     = $selbst ? $mail['an'] : ( $mail['antwort'] ? $mail['antwort'] : $mail['von'] );
		$cc     = array();
		if ( $art === 'alle' ) {
			$bekannt = array_map( 'strtolower', array_column( $an, 'adresse' ) );
			foreach ( array_merge( $selbst ? array() : $mail['an'], $mail['cc'] ) as $a ) {
				if ( strtolower( $a['adresse'] ) !== $eigen && ! in_array( strtolower( $a['adresse'] ), $bekannt, true ) ) {
					$cc[]      = $a;
					$bekannt[] = strtolower( $a['adresse'] );
				}
			}
		}
		$brief['an']      = implode( ', ', array_map( 'fdp_adresse_text', $an ) );
		$brief['cc']      = implode( ', ', array_map( 'fdp_adresse_text', $cc ) );
		$brief['betreff'] = 'Re: ' . $rein;
		$brief['text']   .= "\n\nAm " . $zeit . ' schrieb ' . ( $von['name'] !== '' ? $von['name'] : $von['adresse'] ) . ":\n" . fdp_zitat( $alt );
	}
	fdp_lage( array( 'ansicht' => 'schreiben', 'brief' => $brief ) );
}

function fdp_zitat( $text ) {
	return implode( "\n", array_map( function ( $zeile ) {
		return ( strpos( $zeile, '>' ) === 0 ? '>' : '> ' ) . $zeile;
	}, explode( "\n", $text ) ) );
}

/**
 * Verschickt die Mail aus dem Formular. Klappt etwas nicht, steht das Formular samt Text wieder da.
 *
 * @return bool true, wenn danach die Liste gezeigt werden soll.
 */
function fdp_tun_senden() {
	$daten = fdp_tresor_lesen();
	$bezug = fdp_feld( $_POST, 'bezug_uid' ) !== '' ? array( 'ordner' => fdp_feld( $_POST, 'bezug_ordner' ), 'uid' => (int) fdp_feld( $_POST, 'bezug_uid' ), 'uv' => (int) fdp_feld( $_POST, 'bezug_uv' ) ) : null;
	$brief = array( 'art' => fdp_feld( $_POST, 'art', 'neu' ), 'bezug' => $bezug, 'mitnehmen' => array() );
	foreach ( array( 'an', 'cc', 'bcc', 'betreff', 'text' ) as $f ) {
		$brief[ $f ] = fdp_feld( $_POST, $f );
	}
	$brief['betreff'] = trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $brief['betreff'] ) );
	$gewaehlt         = array_filter( isset( $_POST['mitnehmen'] ) && is_array( $_POST['mitnehmen'] ) ? wp_unslash( $_POST['mitnehmen'] ) : array(), 'is_string' );
	$imap             = null;
	$sperre           = 'fdp_weg_' . md5( fdp_feld( $_POST, 'zettel' ) );

	try {
		if ( ! wp_verify_nonce( fdp_feld( $_POST, '_wpnonce' ), 'fdp-senden' ) ) {
			throw new FDP_Fehler( 'Die Seite war zu lange offen. Dein Text ist noch da, bitte klick noch einmal auf „Senden“.' );
		}
		if ( get_transient( $sperre ) ) {
			fdp_melden( 'hinweise', 'Diese Mail war schon verschickt und ging nicht noch einmal raus.' );
			return true;
		}
		$fertig = array();
		foreach ( array( 'an' => 'An', 'cc' => 'Cc', 'bcc' => 'Bcc' ) as $f => $titel ) {
			list( $fertig[ $f ], $falsch ) = fdp_eingabe_adressen( $brief[ $f ] );
			if ( $falsch ) {
				throw new FDP_Fehler( sprintf( 'Im Feld „%s“ stimmt etwas nicht: %s', $titel, implode( ', ', $falsch ) ) );
			}
		}
		if ( ! $fertig['an'] && ! $fertig['cc'] && ! $fertig['bcc'] ) {
			throw new FDP_Fehler( 'Es fehlt noch eine Adresse im Feld „An“.' );
		}

		$anhaenge = fdp_hochgeladenes();
		$groesse  = array_sum( array_column( $anhaenge, 'groesse' ) );
		$original = null;
		if ( $bezug ) {
			$imap     = fdp_imap( $daten );
			$quelle   = array_map( 'strval', $bezug );
			$original = fdp_mail_aus_adresse( $imap, wp_slash( $quelle ), true );
			foreach ( $original['teile'] as $t ) {
				if ( $brief['art'] === 'weiter' && ! $t['text'] ) {
					$dabei                = in_array( $t['nummer'], $gewaehlt, true );
					$brief['mitnehmen'][] = $t + array( 'an' => $dabei );
					$groesse             += $dabei ? (int) ( $t['groesse'] * ( $t['kodierung'] === 'base64' ? 0.74 : 1 ) ) : 0;
				}
			}
		}
		if ( $groesse > FDP_ANHANG_MAX ) {
			throw new FDP_Fehler( 'Die Anhänge sind zusammen größer als 20 MB. Viele Postfächer nehmen das nicht an.' );
		}
		foreach ( $brief['mitnehmen'] as $t ) {
			if ( $t['an'] ) {
				$anhaenge[] = array( 'name' => $t['name'], 'inhalt' => fdp_entpacken( $imap->teil( $original['uid'], $t['nummer'] ), $t['kodierung'] ) );
			}
		}

		$post = $fertig + array( 'betreff' => $brief['betreff'], 'text' => $brief['text'], 'anhaenge' => $anhaenge );
		if ( $original && $brief['art'] !== 'weiter' ) {
			$post['bezug'] = fdp_kette( $imap, $original );
		}
		set_transient( $sperre, 1, DAY_IN_SECONDS );
		try {
			$hinweise = fdp_senden( $daten, $post );
		} catch ( FDP_Fehler $e ) {
			delete_transient( $sperre );
			throw $e;
		}
		if ( $original ) {
			try {
				$imap->markieren( array( $original['uid'] ), $brief['art'] === 'weiter' ? '$Forwarded' : '\Answered' );
			} catch ( FDP_Fehler $e ) {
				unset( $e ); // Nur eine Markierung, die Mail ist raus.
			}
		}
	} catch ( FDP_Fehler $e ) {
		fdp_melden( 'fehler', $e->getMessage() );
		if ( ! empty( $_FILES['anhaenge']['name'][0] ) ) {
			fdp_melden( 'fehler', 'Hochgeladene Anhänge musst du aus Sicherheitsgründen noch einmal auswählen.' );
		}
		fdp_lage( array( 'ansicht' => 'schreiben', 'brief' => $brief ) );
		return false;
	} finally {
		if ( $imap ) {
			$imap->schliessen();
		}
	}
	if ( ! $hinweise ) {
		wp_safe_redirect( fdp_url( array( 'info' => 'gesendet' ) + ( $bezug ? array( 'ordner' => $bezug['ordner'] ) : array() ) ) );
		exit;
	}
	foreach ( $hinweise as $h ) {
		fdp_melden( 'fehler', $h );
	}
	return true;
}

/** Bezug auf die beantwortete Mail, damit Mailprogramme beide als Gespräch zusammen anzeigen. */
function fdp_kette( FDP_Imap $imap, array $mail ) {
	preg_match( '/<[^<>\s]{3,250}>/', $mail['id'], $id );
	if ( ! $id ) {
		return null;
	}
	preg_match_all( '/<[^<>\s]{3,250}>/', $imap->teil( $mail['uid'], 'HEADER.FIELDS (REFERENCES)', 20000 ), $m );
	$kette = array_slice( array_unique( array_merge( $m[0], array( $id[0] ) ) ), -8 );
	return array( 'id' => $id[0], 'kette' => implode( ' ', $kette ) );
}

function fdp_hochgeladenes() {
	$dateien = array();
	$f       = $_FILES['anhaenge'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( is_array( $f ) && is_array( $f['name'] ) ? array_keys( $f['name'] ) : array() as $i ) {
		if ( (int) $f['error'][ $i ] === UPLOAD_ERR_NO_FILE ) {
			continue;
		}
		$name = fdp_dateiname( wp_unslash( (string) $f['name'][ $i ] ) );
		if ( (int) $f['error'][ $i ] !== UPLOAD_ERR_OK || ! is_uploaded_file( $f['tmp_name'][ $i ] ) ) {
			throw new FDP_Fehler( sprintf( '„%s“ ließ sich nicht hochladen. Vielleicht ist die Datei zu groß.', $name ) );
		}
		$dateien[] = array( 'name' => $name !== '' ? $name : 'Anhang', 'pfad' => $f['tmp_name'][ $i ], 'groesse' => (int) $f['size'][ $i ] );
	}
	return $dateien;
}

/* ---------------------------------------------------------------------------
 * Ordnen
 * ------------------------------------------------------------------------- */

function fdp_tun_aktion( FDP_Imap $imap ) {
	$was    = fdp_feld( $_POST, 'was' );
	$name   = fdp_feld( $_POST, 'ordner', 'INBOX' );
	$uids   = array_filter( array_map( 'intval', isset( $_POST['uids'] ) && is_array( $_POST['uids'] ) ? $_POST['uids'] : array() ) );
	$zurueck = array( 'ordner' => $name );
	foreach ( array( 'suche', 'blatt' ) as $f ) {
		if ( fdp_feld( $_POST, $f ) !== '' ) {
			$zurueck[ $f ] = fdp_feld( $_POST, $f );
		}
	}
	if ( $uids ) {
		$ordner = fdp_ordner( $imap );
		$imap->oeffnen( $name, true );
		fdp_gueltigkeit_pruefen( $imap, fdp_feld( $_POST, 'uv' ) );
		$ziele = array( 'papierkorb' => 'papierkorb', 'spam' => 'spam', 'eingang' => 'eingang' );
		if ( $was === 'gelesen' || $was === 'ungelesen' ) {
			$imap->markieren( $uids, '\Seen', $was === 'gelesen' );
		} elseif ( $was === 'endgueltig' && $name === fdp_ordner_mit_rolle( $ordner, 'papierkorb' ) ) {
			$imap->loeschen( $uids );
		} elseif ( isset( $ziele[ $was ] ) ) {
			$ziel = fdp_ordner_mit_rolle( $ordner, $ziele[ $was ] );
			if ( $ziel === '' ) {
				throw new FDP_Fehler( 'Dein Postfach hat dafür keinen passenden Ordner.' );
			}
			if ( $ziel !== $name ) {
				$imap->verschieben( $uids, $ziel );
			}
		}
		delete_transient( 'fdp_ungelesen' );
	}
	$imap->schliessen();
	wp_safe_redirect( fdp_url( $zurueck ) );
	exit;
}

/* ---------------------------------------------------------------------------
 * Einrichten
 * ------------------------------------------------------------------------- */

function fdp_tun_trennen() {
	if ( fdp_darf_lesen() ) {
		delete_option( 'fdp_tresor' );
		delete_transient( 'fdp_ungelesen' );
		delete_transient( 'fdp_pause' );
	}
	wp_safe_redirect( fdp_url() );
	exit;
}

function fdp_tun_einrichten() {
	$alt   = fdp_darf_lesen() ? fdp_tresor_lesen() : null;
	$daten = array(
		'besitzer'  => get_current_user_id(),
		'adresse'   => strtolower( trim( fdp_feld( $_POST, 'adresse' ) ) ),
		'passwort'  => fdp_feld( $_POST, 'passwort' ),
		'name'      => trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', fdp_feld( $_POST, 'name' ) ) ),
		'signatur'  => trim( str_replace( "\r\n", "\n", fdp_feld( $_POST, 'signatur' ) ), "\n" ),
		'imap_host' => strtolower( trim( fdp_feld( $_POST, 'imap_host' ) ) ),
		'smtp_host' => strtolower( trim( fdp_feld( $_POST, 'smtp_host' ) ) ),
	);
	fdp_lage( array( 'ansicht' => 'einstellungen', 'eingabe' => array_diff_key( $daten, array( 'passwort' => 1 ) ) ) );
	try {
		if ( ! is_email( $daten['adresse'] ) ) {
			throw new FDP_Fehler( 'Bitte trag eine vollständige E-Mail-Adresse ein.' );
		}
		foreach ( array( 'imap_host', 'smtp_host' ) as $f ) {
			if ( ! preg_match( '/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $daten[ $f ] ) ) {
				throw new FDP_Fehler( 'Ein Servername ist ungültig. Bei IONOS lauten sie ' . FDP_IMAP_HOST . ' und ' . FDP_SMTP_HOST . '.' );
			}
		}
		if ( $daten['passwort'] === '' ) {
			// Das alte Passwort gilt nur weiter, solange es an dieselbe Stelle geht.
			if ( ! $alt || $alt['adresse'] !== $daten['adresse'] || $alt['imap_host'] !== $daten['imap_host'] || $alt['smtp_host'] !== $daten['smtp_host'] ) {
				throw new FDP_Fehler( 'Bitte gib das Passwort des Postfachs ein.' );
			}
			$daten['passwort'] = $alt['passwort'];
		}
		if ( ! fdp_schluessel() ) {
			throw new FDP_Fehler( 'In der wp-config.php fehlen die Sicherheitsschlüssel. Ohne sie lässt sich das Passwort nicht verschlüsselt speichern.' );
		}
		try {
			$daten = fdp_imap_weg_suchen( $daten );
		} catch ( FDP_Fehler $e ) {
			if ( $e->art === 'verbindung' ) {
				fdp_ports_pruefen( $daten['imap_host'], $daten['smtp_host'] );
			}
			throw $e;
		}
		$senden = '';
		try {
			$daten = fdp_smtp_weg_suchen( $daten );
		} catch ( FDP_Fehler $e ) {
			$senden             = $e->getMessage();
			$daten['smtp_port'] = 465;
			$daten['smtp_art']  = 'ssl';
			fdp_ports_pruefen( $daten['imap_host'], $daten['smtp_host'] );
		}
		if ( ! fdp_tresor_schreiben( $daten ) ) {
			throw new FDP_Fehler( 'Die Zugangsdaten ließen sich nicht speichern.' );
		}
		delete_transient( 'fdp_pause' );
	} catch ( FDP_Fehler $e ) {
		fdp_melden( 'fehler', $e->getMessage() );
		return;
	}
	if ( $senden !== '' ) {
		fdp_melden( 'fehler', 'Lesen klappt, Versenden noch nicht. ' . $senden );
		return;
	}
	wp_safe_redirect( fdp_url( array( 'info' => 'eingerichtet' ) ) );
	exit;
}
// phpcs:enable
