<?php
defined( 'ABSPATH' ) || exit;

/**
 * Verschickt eine Ausgabe über das eigene Postfach und kümmert sich um Mails, die zurückkommen.
 *
 * Angestoßen wird der Versand nur von Hand unter Beiträge → Newsletter. Ab dann steht fest, was in der Mail steht.
 * Verschickt wird in kleinen Schüben, weil IONOS nur eine begrenzte Zahl Mails in der Stunde annimmt, bei einem Postfach
 * im ersten Monat besonders wenige (dcw_nl_frei() in newsletter-postfach.php).
 * Ein Rest bleibt frei für die normale Post. Sagt IONOS trotzdem „limit exceeded“, geht es nach einer Stunde weiter.
 *
 * Niemand bekommt eine Ausgabe doppelt: Vor jeder Mail trägt sich ihre Nummer beim Empfänger ein (Spalte „ausgabe“),
 * und nur wer noch eine kleinere hat, ist dran. Bricht der Server genau dazwischen ab, fehlt schlimmstenfalls eine Mail.
 */
define( 'DCW_NL_SCHUB', 25 );   // So viele Mails je Schub, alle fünf Minuten einer: 300 in der Stunde.
define( 'DCW_NL_SCHUB_MAX', 100 ); // Kam der Zeitplaner lange nicht dran, holt ein Schub höchstens so viel nach.
define( 'DCW_NL_PANNEN', 12 );  // Nach so vielen Schüben ohne Erfolg hält der Versand an und meldet sich.

// phpcs:ignore WordPress.WP.CronInterval -- fünf Minuten, nur solange eine Ausgabe unterwegs ist
add_filter( 'cron_schedules', function ( $takte ) {
	$takte['dcw_nl_takt'] = array( 'interval' => 5 * MINUTE_IN_SECONDS, 'display' => 'Alle fünf Minuten (Newsletter)' );
	return $takte;
} );
add_action( 'dcw_nl_lauf', 'dcw_nl_lauf' );
add_action( 'dcw_af_taeglich', 'dcw_nl_ruecklauf', 20 );

/** Stand des Versands. status: leer, geplant, laeuft, angehalten, fertig oder abgebrochen. Immer frisch, denn „Anhalten“ kann dazwischenkommen. */
function dcw_nl_versand() {
	wp_cache_delete( 'dcw_nl_versand', 'options' );
	$v = get_option( 'dcw_nl_versand', array() );
	return wp_parse_args( is_array( $v ) ? $v : array(), array(
		'nr'        => 0,
		'status'    => '',
		'betreff'   => '',
		'html'      => '',
		'text'      => '',
		'beitraege' => array(),
		'ab'        => 0,  // Ab wann verschickt wird.
		'beginn'    => '', // Wann der erste Schub lief. Wer später bestätigt, bekommt erst die nächste Ausgabe.
		'naechster' => 0,  // Vorher kein weiterer Schub.
		'letzter'   => 0,
		'pannen'    => 0,
		'grund'     => '',
		'ende'      => 0,
	) );
}
function dcw_nl_versand_merken( array $neu ) {
	$v = array_merge( dcw_nl_versand(), $neu );
	update_option( 'dcw_nl_versand', $v, false );
	return $v;
}
function dcw_nl_versand_aktiv( $v ) {
	return in_array( $v['status'], array( 'geplant', 'laeuft', 'angehalten' ), true );
}

/** Zahlen zu einer Ausgabe: raus, offen, zurueck. */
function dcw_nl_versand_zahlen( $v ) {
	global $wpdb;
	$t     = dcw_nl_tabelle();
	$dabei = dcw_nl_dabei_sql();
	// phpcs:disable WordPress.DB
	return array(
		'raus'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE weg = 'postfach' AND ausgabe = %d", $v['nr'] ) ),
		'offen'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $dabei AND ausgabe < %d AND bestaetigt <= %s", $v['nr'], $v['beginn'] !== '' ? $v['beginn'] : current_time( 'mysql' ) ) ),
		'zurueck' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE weg = 'postfach' AND fehler_ausgabe = %d", $v['nr'] ) ),
	);
	// phpcs:enable
}
function dcw_nl_empfaenger() {
	global $wpdb;
	return get_option( 'dcw_nl_db' ) === DCW_NL_DB ? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . dcw_nl_tabelle() . ' WHERE ' . dcw_nl_dabei_sql() ) : 0; // phpcs:ignore WordPress.DB
}

/** Die Ausgabe als Brief an einen Empfänger. Ohne Empfänger: eine Testmail, deren Abmeldelink niemanden abmeldet. */
function dcw_nl_brief_ausgabe( $v, $z, $an = '' ) {
	$link   = dcw_nl_link( $z, 'ab' );
	$domain = dcw_nl_domain();
	return array(
		'an'      => $z ? $z->email : $an,
		'betreff' => ( $z ? '' : '[Test] ' ) . $v['betreff'],
		'html'    => str_replace( '{{ unsubscribe }}', esc_url( $link ), $v['html'] ),
		'text'    => str_replace( '{{ unsubscribe }}', $link, $v['text'] ),
		'id'      => $z ? dcw_nl_kennung( $z, $v['nr'] ) : 'test.' . bin2hex( random_bytes( 8 ) ),
		'kopf'    => array(
			'List-Id'                  => '<newsletter.' . $domain . '>',
			'List-Unsubscribe'         => '<' . $link . '>',
			'List-Unsubscribe-Post'    => 'List-Unsubscribe=One-Click',
			'Precedence'               => 'bulk', // Hält Abwesenheitsnotizen ab.
			'X-Auto-Response-Suppress' => 'OOF, AutoReply',
		),
	);
}

/* ---------------------------------------------------------------------------
 * Von Hand: Testmail, losschicken, anhalten
 * ------------------------------------------------------------------------- */

/** Was gerade zusammengestellt ist, fertig zum Verschicken. Text statt Liste: warum es nicht geht. */
function dcw_nl_ausgabe_fertigen( $wann = 0 ) {
	$i = dcw_nl_ausgabe_inhalt( dcw_nl_ausgabe(), $wann );
	$h = dcw_nl_ausgabe_hindernis( $i );
	return $h !== '' ? $h : array(
		'betreff'   => $i['betreff'],
		'html'      => dcw_nl_mail_ausgabe( $i ),
		'text'      => dcw_nl_text_ausgabe( $i ),
		'beitraege' => array_keys( dcw_nl_auswahl( dcw_nl_ausgabe() ) ),
		'nr'        => 0,
	);
}

/** Alle folgenden geben array( geklappt?, Meldung ) zurück. */
function dcw_nl_testmail( $an ) {
	$v = dcw_nl_ausgabe_fertigen();
	if ( is_string( $v ) ) {
		return array( false, $v );
	}
	if ( ! is_email( $an ) ) {
		return array( false, 'Diese Adresse für die Testmail stimmt nicht.' );
	}
	list( $smtp, $daten, $grund ) = dcw_nl_verbinden();
	if ( ! $smtp ) {
		return array( false, $grund );
	}
	list( $code, $grund ) = dcw_nl_zustellen( $smtp, $daten, dcw_nl_brief_ausgabe( $v, null, $an ) );
	$smtp->quit();
	dcw_nl_verschickt( 'ausgabe', 250 === $code ? 1 : 0 );
	return 250 === $code ? array( true, 'Die Testmail an ' . $an . ' ist raus.' ) : array( false, 'Die Testmail ging nicht raus. ' . $grund );
}

/** Gibt die Ausgabe zum Verschicken frei. $ab: Zeitpunkt, 0 heißt sofort. */
function dcw_nl_losschicken( $ab = 0 ) {
	global $wpdb;
	if ( dcw_nl_ueber_brevo() || ! dcw_nl_postfach() ) {
		return array( false, 'Dafür muss das Postfach unter Einstellungen → Newsletter als Versandweg gewählt und verbunden sein.' );
	}
	$alt = dcw_nl_versand();
	if ( dcw_nl_versand_aktiv( $alt ) ) {
		return array( false, 'Es ist noch eine Ausgabe unterwegs.' );
	}
	if ( $ab && ( $ab < time() - 5 * MINUTE_IN_SECONDS || $ab > time() + 30 * DAY_IN_SECONDS ) ) {
		return array( false, 'Der Termin muss in den nächsten 30 Tagen liegen.' );
	}
	$v = dcw_nl_ausgabe_fertigen( $ab );
	if ( is_string( $v ) ) {
		return array( false, $v );
	}
	dcw_nl_tabelle_pruefen();
	if ( ! dcw_nl_empfaenger() ) {
		return array( false, 'Noch hat niemand den Newsletter bestellt.' );
	}
	// Die Nummer muss größer sein als alles in der Tabelle, auch wenn der Stand einmal verloren ging.
	$v['nr']     = 1 + max( (int) $alt['nr'], (int) $wpdb->get_var( 'SELECT MAX(ausgabe) FROM ' . dcw_nl_tabelle() ) ); // phpcs:ignore WordPress.DB
	$v['status'] = 'geplant';
	$v['ab']     = $ab ? $ab : time();
	delete_option( 'dcw_nl_versand' );
	dcw_nl_versand_merken( $v );
	// Ab jetzt steht fest, was verschickt wird. Die nächste Ausgabe fängt von vorn an und kennt die Beiträge von dieser.
	update_option( 'dcw_nl_ausgabe', array( 'letzte' => wp_date( 'Y-m-d', $v['ab'] ), 'schon' => array_slice( array_merge( $v['beitraege'], (array) dcw_nl_ausgabe()['schon'] ), 0, 60 ) ), false );
	dcw_nl_takt_an( $v['ab'] );
	return array( true, $ab > time() ? 'Die Ausgabe ist geplant für ' . wp_date( 'l, j. F, H:i', $ab ) . ' Uhr.' : 'Die Ausgabe geht jetzt nach und nach raus.' );
}

function dcw_nl_takt_an( $ab = 0 ) {
	wp_clear_scheduled_hook( 'dcw_nl_lauf' );
	wp_schedule_event( max( time(), (int) $ab ), 'dcw_nl_takt', 'dcw_nl_lauf' );
}

/** anhalten, weiter oder abbrechen. */
function dcw_nl_versand_steuern( $was ) {
	$v = dcw_nl_versand();
	if ( ! dcw_nl_versand_aktiv( $v ) ) {
		return array( false, 'Gerade ist keine Ausgabe unterwegs.' );
	}
	if ( 'weiter' === $was ) {
		dcw_nl_versand_merken( array( 'status' => '' === $v['beginn'] ? 'geplant' : 'laeuft', 'grund' => '', 'pannen' => 0, 'naechster' => 0 ) );
		dcw_nl_takt_an( $v['ab'] );
		return array( true, 'Es geht weiter.' );
	}
	if ( 'abbrechen' === $was ) {
		dcw_nl_versand_beenden( 'abgebrochen' );
		return array( true, 'Die Ausgabe ist abgebrochen. Wer sie noch nicht hat, bekommt sie nicht mehr.' );
	}
	dcw_nl_anhalten( 'Von Hand angehalten.', false );
	return array( true, 'Angehalten. Was schon raus ist, lässt sich nicht zurückholen.' );
}

function dcw_nl_anhalten( $grund, $melden = true ) {
	wp_clear_scheduled_hook( 'dcw_nl_lauf' );
	dcw_nl_versand_merken( array( 'status' => 'angehalten', 'grund' => $grund ) );
	if ( $melden ) {
		dcw_nl_warnen( "Der Versand des Newsletters hat angehalten.\n$grund\nWeiter geht es unter Beiträge → Newsletter: " . admin_url( 'edit.php?page=dcw-nl-ausgabe' ) );
	}
}

function dcw_nl_versand_beenden( $status ) {
	wp_clear_scheduled_hook( 'dcw_nl_lauf' );
	$v       = dcw_nl_versand_merken( array( 'status' => $status, 'ende' => time() ) );
	$verlauf = (array) get_option( 'dcw_nl_verlauf', array() );
	array_unshift( $verlauf, array( 'nr' => $v['nr'], 'betreff' => $v['betreff'], 'ende' => $v['ende'], 'status' => $status, 'raus' => dcw_nl_versand_zahlen( $v )['raus'], 'zurueck' => 0 ) );
	update_option( 'dcw_nl_verlauf', array_slice( $verlauf, 0, 50 ), false );
}

/* ---------------------------------------------------------------------------
 * Der Zeitplaner: ein Schub
 * ------------------------------------------------------------------------- */

/** Immer nur ein Lauf zur selben Zeit, sonst wären es zusammen zu viele Mails. Gibt die Zahl der verschickten Mails zurück. */
function dcw_nl_lauf() {
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	if ( ! WP_Upgrader::create_lock( 'dcw_nl_lauf', 5 * MINUTE_IN_SECONDS ) ) {
		return 0;
	}
	try {
		return dcw_nl_schub();
	} finally {
		WP_Upgrader::release_lock( 'dcw_nl_lauf' );
	}
}

function dcw_nl_schub() {
	global $wpdb;
	$v     = dcw_nl_versand();
	$t     = dcw_nl_tabelle();
	$jetzt = time();
	if ( ! in_array( $v['status'], array( 'geplant', 'laeuft' ), true ) ) {
		wp_clear_scheduled_hook( 'dcw_nl_lauf' );
		return 0;
	}
	if ( $jetzt < $v['ab'] || $jetzt < $v['naechster'] ) {
		return 0;
	}
	if ( 'geplant' === $v['status'] ) {
		// Seit dem Planen kann ein Beitrag wieder verschwunden sein. Ein toter Link in jeder Mail wäre schlimmer als eine späte Mail.
		foreach ( $v['beitraege'] as $id ) {
			$h = dcw_nl_hindernis( $id );
			if ( '' !== $h ) {
				dcw_nl_anhalten( 'Der Beitrag „' . dcw_seo_text( get_the_title( $id ) ) . '“ darf nicht mehr in die Mail: ' . $h . '. Brich die Ausgabe ab und stell sie neu zusammen.' );
				return 0;
			}
		}
		$v = dcw_nl_versand_merken( array( 'status' => 'laeuft', 'beginn' => current_time( 'mysql' ) ) );
	}

	$frei = dcw_nl_frei( 'ausgabe' );
	if ( ! $frei ) {
		return 0; // Für diese Stunde ist Schluss.
	}
	list( $smtp, $daten, $grund, $zugang ) = dcw_nl_verbinden();
	if ( ! $smtp ) {
		$zugang ? dcw_nl_anhalten( $grund ) : dcw_nl_panne( $v, $grund );
		return 0;
	}
	$dabei = dcw_nl_dabei_sql();
	$menge = min( $frei, DCW_NL_SCHUB_MAX, max( DCW_NL_SCHUB, $v['letzter'] ? (int) floor( ( $jetzt - $v['letzter'] ) * DCW_NL_SCHUB / ( 5 * MINUTE_IN_SECONDS ) ) : 0 ) );
	$raus  = 0;
	$warte = 0;
	$abgelehnt = array(); // Adressen, die der eigene Mailserver gerade hintereinander abgelehnt hat.
	$notieren  = function ( $welche ) use ( $v ) {
		foreach ( $welche as $a ) {
			dcw_nl_kam_nicht_an( $a->id, $v['nr'], 'panne' );
		}
		return array();
	};
	// phpcs:disable WordPress.DB
	$offene = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE $dabei AND ausgabe < %d AND bestaetigt <= %s ORDER BY id LIMIT %d", $v['nr'], $v['beginn'], $menge ) );
	foreach ( $offene as $z ) {
		if ( time() - $jetzt > 40 || 'laeuft' !== dcw_nl_versand()['status'] ) {
			break;
		}
		// Erst eintragen, dann verschicken. Hat sich jemand gerade abgemeldet, passt die Bedingung nicht mehr.
		if ( 1 !== $wpdb->query( $wpdb->prepare( "UPDATE $t SET ausgabe = %d WHERE id = %d AND ausgabe < %d AND abgemeldet IS NULL", $v['nr'], $z->id, $v['nr'] ) ) ) {
			continue;
		}
		list( $code, $text, $wo ) = dcw_nl_zustellen( $smtp, $daten, dcw_nl_brief_ausgabe( $v, $z ) );
		if ( 250 === $code || -1 === $code ) {
			++$raus;
			dcw_nl_verschickt( 'ausgabe', 1 );
			$abgelehnt = $notieren( $abgelehnt );
			if ( -1 === $code ) {
				break; // Die Verbindung ist weg, der nächste Schub macht weiter.
			}
			continue;
		}
		if ( $code >= 500 && 'rcpt' === $wo ) {
			$abgelehnt[] = $z;
			if ( count( $abgelehnt ) < 5 ) {
				continue;
			}
			// Fünf hintereinander: Das liegt nicht an den Adressen, sondern an uns. Niemand soll dafür büßen.
			foreach ( $abgelehnt as $a ) {
				$wpdb->query( $wpdb->prepare( "UPDATE $t SET ausgabe = %d WHERE id = %d", $a->ausgabe, $a->id ) );
			}
			$smtp->quit();
			dcw_nl_anhalten( 'Der Mailserver lehnt eine Adresse nach der anderen ab: ' . $text );
			return $raus;
		}
		// Nicht verschickt: wieder austragen, damit diese Adresse noch einmal drankommt.
		$wpdb->query( $wpdb->prepare( "UPDATE $t SET ausgabe = %d WHERE id = %d", $z->ausgabe, $z->id ) );
		if ( $code >= 500 ) {
			$smtp->quit();
			dcw_nl_anhalten( 'Der Mailserver nimmt die Mail nicht an: ' . $text );
			return $raus;
		}
		$grund = $text;
		if ( dcw_nl_grenze_erreicht( $text ) ) {
			$warte = HOUR_IN_SECONDS;
			break;
		}
		if ( 'rcpt' !== $wo || $code < 400 ) {
			break; // Der Server will gerade nicht. Liegt es nur an dieser einen Adresse, geht es mit der nächsten weiter.
		}
	}
	// phpcs:enable
	$raus     += count( $abgelehnt ); // Auch die sind erledigt.
	$abgelehnt = $notieren( $abgelehnt );
	if ( $smtp->connected() ) {
		$smtp->quit();
	}
	$v = dcw_nl_versand_merken( array( 'letzter' => $jetzt, 'naechster' => $jetzt + ( $warte ? $warte : 4 * MINUTE_IN_SECONDS ) ) );
	if ( 'laeuft' === $v['status'] && ! dcw_nl_versand_zahlen( $v )['offen'] ) {
		dcw_nl_versand_beenden( 'fertig' );
	} elseif ( $raus ) {
		dcw_nl_versand_merken( array( 'pannen' => 0 ) );
	} elseif ( 'laeuft' === $v['status'] && $offene ) {
		dcw_nl_panne( $v, $grund );
	}
	return $raus;
}

/** Ein Schub ohne Erfolg. Kurze Störungen gehen von selbst vorbei, nach einer Stunde muss jemand nachsehen. */
function dcw_nl_panne( $v, $grund ) {
	$v = dcw_nl_versand_merken( array( 'pannen' => $v['pannen'] + 1, 'grund' => $grund ) );
	if ( $v['pannen'] >= DCW_NL_PANNEN ) {
		dcw_nl_anhalten( 'Seit ' . $v['pannen'] . ' Versuchen geht keine Mail mehr raus. Zuletzt: ' . $grund );
	}
}

/* ---------------------------------------------------------------------------
 * Mails, die zurückkommen
 * ------------------------------------------------------------------------- */

/**
 * Was eine Fehlermeldung über die Adresse sagt.
 *
 * @return string tot: Die Adresse gibt es nicht. panne: Diesmal kam die Mail nicht an. abgewiesen: Der fremde Server will unsere Mail nicht,
 *                zum Beispiel als Spam. Dafür kann der Empfänger nichts. Leer: noch nicht entschieden.
 */
function dcw_nl_urteil( $text ) {
	$verzoegert = preg_match( '/^Action:\s*(?:delayed|relayed|delivered|expanded)/mi', $text ) && ! preg_match( '/^Action:\s*failed/mi', $text );
	if ( $verzoegert ) {
		return '';
	}
	$muster = '([245])\.(\d{1,3})\.(\d{1,3})';
	if ( preg_match( '/^Status:\s*' . $muster . '/mi', $text, $m ) || preg_match( '/(?<![\d.])' . $muster . '(?![\d.]*\d)/', $text, $m ) ) {
		if ( '2' === $m[1] ) {
			return '';
		}
		// 5.1.7 und 5.1.8 meinen den Absender, also uns.
		if ( '5' === $m[1] && ( ( '1' === $m[2] && in_array( $m[3], array( '1', '2', '3', '6', '10' ), true ) ) || ( '2' === $m[2] && '1' === $m[3] ) ) ) {
			return 'tot';
		}
		if ( '7' === $m[2] || ( '1' === $m[2] && in_array( $m[3], array( '7', '8' ), true ) ) ) {
			return 'abgewiesen';
		}
		if ( '5' === $m[1] && ! in_array( $m[2], array( '0', '5' ), true ) ) {
			return 'panne'; // Voll oder zu groß: kann beim nächsten Mal klappen.
		}
	}
	if ( preg_match( '/spam|blocked|blacklist|blocklist|policy|reputation|dmarc/i', $text ) ) {
		return 'abgewiesen';
	}
	if ( preg_match( '/\b55[013]\b/', $text ) && preg_match( '/unknown|not exist|no such|not found|no mailbox|invalid recipient|unrouteable|unbekannt|existiert nicht|mailbox unavailable/i', $text ) ) {
		return 'tot';
	}
	return 'panne';
}

/** Eine Mail kam nicht an. Gibt es die Adresse nicht, ist sofort Schluss, sonst nach drei Ausgaben hintereinander. */
function dcw_nl_kam_nicht_an( $id, $nr, $urteil ) {
	global $wpdb;
	$z = dcw_nl_eintrag( $id );
	if ( ! $z || '' === $urteil || ! $z->bestaetigt || $z->abgemeldet || $nr < 1 || $nr <= (int) $z->fehler_ausgabe ) {
		return false; // Auch: dieselbe Meldung noch einmal.
	}
	$fehler = ( (int) $z->fehler_ausgabe === $nr - 1 ? (int) $z->fehler : 0 ) + ( 'abgewiesen' === $urteil ? 0 : 1 );
	$neu    = array( 'fehler' => $fehler, 'fehler_ausgabe' => $nr );
	if ( 'tot' === $urteil || $fehler >= 3 ) {
		$neu += array( 'abgemeldet' => current_time( 'mysql' ), 'grund' => 'unzustellbar' );
	}
	$wpdb->update( dcw_nl_tabelle(), $neu, array( 'id' => $z->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return true;
}

/** Liest aus einer Rückläufer-Mail, um welchen Eintrag und welche Ausgabe es geht: array( Eintrag, Ausgabe, Urteil ) oder null. */
function dcw_nl_ruecklauf_lesen( $roh ) {
	$roh = preg_replace( '/=\r?\n/', '', $roh ); // Manche Server brechen lange Zeilen so um.
	if ( ! preg_match( '/<fdnl\.(\d{1,9})\.(\d{1,18})\.([0-9a-f]{24})@/', $roh, $m ) ) {
		return null;
	}
	$z = dcw_nl_eintrag( (int) $m[2] );
	if ( ! $z || ! hash_equals( 'fdnl.' . $m[1] . '.' . $m[2] . '.' . $m[3], dcw_nl_kennung( $z, (int) $m[1] ) ) ) {
		return null;
	}
	// Nur die Meldung selbst zählt, nicht ihr eigener Kopf und nicht der Kopf unserer Mail, der hinten dranhängt.
	$text = preg_split( '/\r?\n\r?\n/', $roh, 2 )[1] ?? '';
	$text = preg_split( '/^(?:Return-Path|Received|DKIM-Signature|Message-ID):/mi', $text, 2 )[0];
	return array( $z, (int) $m[1], dcw_nl_urteil( $text ) );
}

/**
 * Sieht einmal am Tag im Posteingang und im Spam nach, welche Newsletter zurückkamen. Gelesen werden nur der Absender und die Art
 * neuer Mails, der Inhalt nur bei Fehlermeldungen von Mailservern. Was zu einem Newsletter gehört, gilt danach als gelesen.
 * Gelöscht wird nichts.
 */
function dcw_nl_ruecklauf() {
	global $wpdb;
	if ( get_option( 'dcw_nl_db' ) !== DCW_NL_DB || ! dcw_nl_postfach() || ! $wpdb->get_var( 'SELECT COUNT(*) FROM ' . dcw_nl_tabelle() . " WHERE weg = 'postfach' AND ausgabe > 0" ) ) { // phpcs:ignore WordPress.DB
		return 0;
	}
	dcw_nl_postfach_laden();
	if ( get_transient( 'fdp_pause' ) ) {
		return 0; // Das Passwort wurde gerade erst abgelehnt.
	}
	$stand = (array) get_option( 'dcw_nl_ruecklauf', array() );
	$zahl  = 0;
	$spam  = 0;
	$imap  = null;
	try {
		$imap = fdp_imap();
		foreach ( fdp_ordner( $imap ) as $o ) {
			if ( ! in_array( $o['rolle'], array( 'eingang', 'spam' ), true ) ) {
				continue;
			}
			$imap->oeffnen( $o['name'], true );
			$bis  = ( $stand[ $o['rolle'] ][0] ?? 0 ) === $imap->gueltigkeit ? (int) $stand[ $o['rolle'] ][1] : 0;
			$neue = array_values( array_filter( $imap->suchen(), fn( $uid ) => $uid > $bis ) );
			sort( $neue );
			foreach ( array_chunk( $neue, 200 ) as $stapel ) {
				$meldungen = array();
				foreach ( $imap->holen( $stapel, 'BODY.PEEK[HEADER.FIELDS (FROM CONTENT-TYPE)]' ) as $uid => $mail ) {
					if ( preg_match( '#multipart/report|mailer-daemon|postmaster@|mail delivery#i', (string) ( $mail['TEIL'] ?? '' ) ) ) {
						$meldungen[] = $uid;
					}
				}
				foreach ( $meldungen as $uid ) {
					$fund = dcw_nl_ruecklauf_lesen( (string) ( $imap->holen( array( $uid ), 'BODY.PEEK[]<0.200000>' )[ $uid ]['TEIL'] ?? '' ) );
					if ( $fund ) {
						$neu   = dcw_nl_kam_nicht_an( $fund[0]->id, $fund[1], $fund[2] ) ? 1 : 0;
						$zahl += $neu;
						$spam += 'abgewiesen' === $fund[2] ? $neu : 0;
						$imap->markieren( array( $uid ), '\Seen' );
					}
				}
				$stand[ $o['rolle'] ] = array( $imap->gueltigkeit, end( $stapel ) );
				update_option( 'dcw_nl_ruecklauf', $stand, false );
			}
		}
	} catch ( FDP_Fehler $e ) {
		dcw_nl_fehler_merken( 'Postfach', 0, 'Rückläufer nicht gelesen. ' . $e->getMessage() );
	}
	if ( $imap ) {
		$imap->schliessen();
	}
	if ( $zahl ) {
		// Die Zahlen stehen auf der Seite „Newsletter“ bei den früheren Ausgaben. Spätere Ausgaben überschreiben sie beim Empfänger.
		update_option( 'dcw_nl_verlauf', array_map( fn( $a ) => array( 'zurueck' => max( (int) $a['zurueck'], dcw_nl_versand_zahlen( $a + array( 'beginn' => '' ) )['zurueck'] ) ) + $a, array_filter( (array) get_option( 'dcw_nl_verlauf', array() ), 'is_array' ) ), false );
	}
	if ( $spam > 2 ) {
		dcw_nl_warnen( $spam . ' Mails vom Newsletter wurden von anderen Mailservern abgewiesen, vermutlich als Spam. Passiert das öfter, ist Brevo als Versandweg die bessere Wahl (Einstellungen → Newsletter).' );
	}
	return $zahl;
}

/* ---------------------------------------------------------------------------
 * Die Reserve: Umzug zu Brevo
 * ------------------------------------------------------------------------- */

/** Überträgt alle Empfänger zu Brevo, wenn dort eine Liste eingerichtet ist. Bricht ein Umzug ab, macht der nächste Klick weiter. */
function dcw_nl_umziehen() {
	global $wpdb;
	$liste = (int) dcw_nl_einstellungen()['liste'];
	if ( ! dcw_nl_ueber_brevo() || dcw_nl_schluessel() === '' || ! $liste ) {
		return array( false, 'Dafür muss Brevo als Versandweg gewählt und eingerichtet sein.' );
	}
	if ( dcw_nl_versand_aktiv( dcw_nl_versand() ) ) {
		return array( false, 'Es ist noch eine Ausgabe über das Postfach unterwegs. Warte, bis sie fertig ist, oder brich sie ab.' );
	}
	$start = time();
	$zahl  = 0;
	// phpcs:disable WordPress.DB
	foreach ( $wpdb->get_results( 'SELECT id, email FROM ' . dcw_nl_tabelle() . ' WHERE ' . dcw_nl_dabei_sql() . ' ORDER BY id LIMIT 500' ) as $z ) {
		if ( time() - $start > 25 ) {
			break;
		}
		list( $code, $b ) = dcw_nl_brevo( 'POST', 'contacts', array( 'email' => $z->email, 'listIds' => array( $liste ), 'updateEnabled' => true ) );
		if ( $code < 200 || $code >= 300 ) {
			return array( false, $zahl . ' Adressen sind übertragen, dann gab es einen Fehler. ' . dcw_nl_brevo_fehler( $code, $b ) );
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . dcw_nl_tabelle() . " SET weg = 'brevo' WHERE id = %d", $z->id ) );
		++$zahl;
	}
	// phpcs:enable
	$rest = dcw_nl_empfaenger();
	return array( true, $zahl . ' Adressen sind bei Brevo.' . ( $rest ? ' ' . $rest . ' fehlen noch, bitte noch einmal klicken.' : '' ) );
}
