<?php
defined( 'ABSPATH' ) || exit;

/**
 * Sicherungs-Modul: zusätzliche Sicherung neben den IONOS-Backups.
 *
 * - Datenbank: täglich als komprimierte SQL-Datei (.sql.gz).
 * - Uploads (Bilder, Dateien): wöchentlich als ZIP-Archiv.
 * - Aufbewahrt werden die letzten 7 Datenbank- und 4 Upload-Sicherungen.
 * - Ablage möglichst außerhalb des Webordners. Geht das nicht, in einem Ordner mit
 *   zufälligem Namen, per .htaccess gesperrt; ob die Sperre wirkt, wird einmal von außen geprüft.
 * - Jede Sicherung wird erst als .tmp geschrieben und nur nach Erfolg freigegeben.
 * - Warnung per Mail und im Dashboard, wenn die letzte Sicherung zu alt ist.
 *
 * Wiederherstellen: Datenbank-Datei entpacken und bei IONOS über phpMyAdmin importieren,
 * Uploads-ZIP nach wp-content/uploads entpacken. Die Schritte stehen in der LIESMICH.
 */

/**
 * Ablageort. Zuerst außerhalb des öffentlichen Webordners (eine Ebene über WordPress),
 * nur wenn das nicht beschreibbar ist, in wp-content mit zufälligem Namen.
 */
function dcw_sg_ordner() {
	$pfad = get_option( 'dcw_sicherung_pfad' );
	if ( ! $pfad ) {
		$name = get_option( 'dcw_sicherung_ordner' );
		if ( ! $name ) {
			$name = 'dcw-sicherung-' . wp_generate_password( 20, false, false );
			update_option( 'dcw_sicherung_ordner', $name, false );
		}
		$aussen = trailingslashit( dirname( untrailingslashit( ABSPATH ) ) ) . $name;
		$innen  = trailingslashit( WP_CONTENT_DIR ) . $name;
		$pfad   = is_dir( $innen ) ? $innen : ( ( @wp_mkdir_p( $aussen ) && wp_is_writable( $aussen ) ) ? $aussen : $innen ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		update_option( 'dcw_sicherung_pfad', $pfad, false );
	}
	if ( ! is_dir( $pfad ) ) {
		wp_mkdir_p( $pfad );
	}
	$regel = "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n";
	$ht    = $pfad . '/.htaccess';
	if ( ! file_exists( $ht ) || strpos( (string) file_get_contents( $ht ), 'IfModule' ) === false ) {
		file_put_contents( $ht, $regel );
	}
	if ( ! file_exists( $pfad . '/index.php' ) ) {
		file_put_contents( $pfad . '/index.php', "<?php // Kein Zugriff.\n" );
	}
	return $pfad;
}

/** Liegt die Ablage im Webordner? Dann einmal prüfen, ob sie von außen wirklich gesperrt ist. */
function dcw_sg_oeffentlich_pruefen() {
	$pfad = dcw_sg_ordner();
	if ( strpos( wp_normalize_path( $pfad ), wp_normalize_path( WP_CONTENT_DIR ) ) !== 0 ) {
		update_option( 'dcw_sicherung_offen', 'nein', false );
		return;
	}
	$probe = $pfad . '/probe.txt';
	file_put_contents( $probe, 'probe' );
	$url     = content_url( basename( $pfad ) . '/probe.txt' );
	$antwort = wp_remote_head( $url, array( 'timeout' => 15, 'redirection' => 0, 'sslverify' => false ) );
	wp_delete_file( $probe );
	if ( is_wp_error( $antwort ) ) {
		return; // Später noch einmal versuchen.
	}
	$offen = (int) wp_remote_retrieve_response_code( $antwort ) === 200;
	update_option( 'dcw_sicherung_offen', $offen ? 'ja' : 'nein', false );
	if ( $offen && function_exists( 'dcw_sz_mail' ) ) {
		dcw_sz_mail( 'Sicherungen sind öffentlich abrufbar', "Der Sicherungsordner ist nicht gesperrt (der Server beachtet die .htaccess nicht).\nBitte beim IONOS-Support fragen, wie man den Ordner sperrt, oder die Sicherungen bis dahin ausschalten.\nOrdner: " . $pfad );
	}
}

function dcw_sg_liste() {
	$pfad    = dcw_sg_ordner();
	$dateien = array();
	foreach ( (array) glob( $pfad . '/*.{sql.gz,zip}', GLOB_BRACE ) as $d ) {
		if ( is_file( $d ) ) {
			$dateien[] = array(
				'name'    => basename( $d ),
				'art'     => substr( $d, -4 ) === '.zip' ? 'uploads' : 'datenbank',
				'manuell' => strpos( basename( $d ), '-manuell-' ) !== false,
				'zeit'    => filemtime( $d ),
				'bytes'   => filesize( $d ),
			);
		}
	}
	usort( $dateien, function ( $a, $b ) {
		return $b['zeit'] <=> $a['zeit'];
	} );
	return $dateien;
}

/**
 * Alte Stände löschen. Automatische und manuelle Sicherungen werden getrennt gezählt,
 * damit ein paar Klicks nicht alle Tagesstände verdrängen.
 */
function dcw_sg_aufraeumen( $art, $behalten ) {
	$pfad   = dcw_sg_ordner();
	$zaehler = array( 0 => 0, 1 => 0 );
	foreach ( dcw_sg_liste() as $d ) {
		if ( $d['art'] !== $art ) {
			continue;
		}
		$grenze = $d['manuell'] ? 3 : $behalten;
		if ( ++$zaehler[ (int) $d['manuell'] ] > $grenze ) {
			wp_delete_file( $pfad . '/' . $d['name'] );
		}
	}
	// Reste abgebrochener Läufe.
	foreach ( (array) glob( $pfad . '/*.tmp' ) as $rest ) {
		if ( is_file( $rest ) && filemtime( $rest ) < time() - DAY_IN_SECONDS ) {
			wp_delete_file( $rest );
		}
	}
}

/** Verhindert, dass Knopf und Zeitplan gleichzeitig sichern. */
function dcw_sg_sperren( $art ) {
	$k = 'dcw_sg_lauf_' . $art;
	$t = (int) get_option( $k );
	if ( $t && $t > time() - HOUR_IN_SECONDS ) {
		return false;
	}
	delete_option( $k );
	return add_option( $k, time(), '', false );
}
function dcw_sg_freigeben( $art ) {
	delete_option( 'dcw_sg_lauf_' . $art );
}

function dcw_sg_vorbereiten() {
	ignore_user_abort( true );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 900 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
}

/**
 * Datenbank als SQL exportieren.
 * - Alle Tabellen aus einem einheitlichen Stand (Snapshot), auch wenn währenddessen jemand schreibt.
 * - Geblättert wird über den Primärschlüssel, damit keine Zeile doppelt vorkommt oder fehlt.
 * - Geschrieben wird erst in eine .tmp-Datei. Nur wenn alles geklappt hat und die Endmarke
 *   drin ist, wird sie umbenannt und erst dann werden alte Stände gelöscht.
 */
function dcw_sg_datenbank( $manuell = false ) {
	global $wpdb;
	if ( ! dcw_sg_sperren( 'db' ) ) {
		return new WP_Error( 'dcw_sg', 'Es läuft gerade schon eine Datenbank-Sicherung.' );
	}
	dcw_sg_vorbereiten();
	$ziel  = dcw_sg_ordner() . '/datenbank-' . ( $manuell ? 'manuell-' : '' ) . wp_date( 'Y-m-d-His' ) . '.sql.gz';
	$tmp   = $ziel . '.tmp';
	$gz    = gzopen( $tmp, 'wb6' );
	if ( ! $gz ) {
		dcw_sg_freigeben( 'db' );
		return new WP_Error( 'dcw_sg', 'Die Sicherungsdatei konnte nicht angelegt werden.' );
	}
	$ok      = true;
	$schreib = function ( $text ) use ( $gz, &$ok ) {
		if ( $ok && gzwrite( $gz, $text ) === false ) {
			$ok = false;
		}
	};
	$charset = $wpdb->charset ? $wpdb->charset : 'utf8mb4';
	$schreib( '-- Sicherung von ' . home_url() . ' am ' . wp_date( 'c' ) . "\n-- WordPress " . get_bloginfo( 'version' ) . "\n"
		. "SET NAMES $charset;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS=0;\n\n" );

	$wpdb->query( 'START TRANSACTION WITH CONSISTENT SNAPSHOT' );
	$like     = $wpdb->esc_like( $wpdb->prefix ) . '%';
	$tabellen = $wpdb->get_col( $wpdb->prepare( "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE' AND `Tables_in_" . DB_NAME . "` LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	if ( ! $tabellen ) {
		$tabellen = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like ) );
	}
	foreach ( $tabellen as $t ) {
		if ( ! $ok ) {
			break;
		}
		$erstellen = $wpdb->get_row( "SHOW CREATE TABLE `$t`", ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( empty( $erstellen[1] ) ) {
			$ok = false;
			break;
		}
		$schreib( "DROP TABLE IF EXISTS `$t`;\n" . $erstellen[1] . ";\n\n" );

		// Spaltentypen: Binärdaten werden als 0x… geschrieben, damit nichts am Zeichensatz kaputtgeht.
		$binaer = array();
		$pk     = array();
		foreach ( (array) $wpdb->get_results( "SHOW COLUMNS FROM `$t`", ARRAY_A ) as $spalte ) { // phpcs:ignore WordPress.DB.PreparedSQL
			if ( preg_match( '/blob|binary/i', $spalte['Type'] ) ) {
				$binaer[ $spalte['Field'] ] = true;
			}
			if ( $spalte['Key'] === 'PRI' ) {
				$pk[] = $spalte['Field'];
			}
		}
		$einzel_pk = count( $pk ) === 1 ? $pk[0] : null;
		$letzter   = null;
		$versatz   = 0;
		do {
			if ( $einzel_pk ) {
				$wo  = $letzter === null ? '' : $wpdb->prepare( " WHERE `$einzel_pk` > %s", $letzter ); // phpcs:ignore WordPress.DB.PreparedSQL
				$sql = "SELECT * FROM `$t`$wo ORDER BY `$einzel_pk` LIMIT 1000";
			} else {
				$ordnung = $pk ? ' ORDER BY `' . implode( '`,`', $pk ) . '`' : '';
				$sql     = "SELECT * FROM `$t`$ordnung LIMIT $versatz, 1000";
			}
			$zeilen = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
			if ( $wpdb->last_error ) {
				$ok = false;
				break;
			}
			foreach ( $zeilen as $z ) {
				$werte = array();
				foreach ( $z as $feld => $w ) {
					if ( is_null( $w ) ) {
						$werte[] = 'NULL';
					} elseif ( isset( $binaer[ $feld ] ) ) {
						$werte[] = $w === '' ? "''" : '0x' . bin2hex( $w );
					} else {
						$werte[] = "'" . $wpdb->remove_placeholder_escape( $wpdb->_real_escape( $w ) ) . "'";
					}
				}
				$schreib( "INSERT INTO `$t` VALUES (" . implode( ',', $werte ) . ");\n" );
				if ( $einzel_pk ) {
					$letzter = $z[ $einzel_pk ];
				}
			}
			$versatz += 1000;
		} while ( $ok && count( $zeilen ) === 1000 );
		$schreib( "\n" );
	}
	$wpdb->query( 'COMMIT' );
	$schreib( "SET FOREIGN_KEY_CHECKS=1;\n-- DCW-ENDE\n" );
	$ok = gzclose( $gz ) && $ok;

	if ( ! $ok || ! @rename( $tmp, $ziel ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_delete_file( $tmp );
		dcw_sg_freigeben( 'db' );
		return new WP_Error( 'dcw_sg', 'Die Datenbank-Sicherung ist unterwegs abgebrochen' . ( $wpdb->last_error ? ': ' . $wpdb->last_error : '.' ) . ' Die alten Sicherungen bleiben erhalten.' );
	}
	dcw_sg_aufraeumen( 'datenbank', 7 );
	update_option( 'dcw_sicherung_letzte_db', time(), false );
	dcw_sg_freigeben( 'db' );
	return $ziel;
}

/**
 * Upload-Ordner als ZIP. Eigene Sicherungs- und Cache-Ordner werden ausgelassen.
 * Bilder sind schon komprimiert und werden nur abgelegt, das spart viel Zeit.
 */
function dcw_sg_uploads( $manuell = false ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'dcw_sg', 'Auf dem Server fehlt die PHP-Erweiterung ZipArchive.' );
	}
	if ( ! dcw_sg_sperren( 'up' ) ) {
		return new WP_Error( 'dcw_sg', 'Es läuft gerade schon eine Uploads-Sicherung.' );
	}
	dcw_sg_vorbereiten();
	$quelle  = wp_get_upload_dir()['basedir'];
	$dateien = array();
	$groesse = 0;
	foreach ( is_dir( $quelle ) ? dcw_sg_dateien( $quelle ) : array() as $pfad ) {
		$rel = ltrim( str_replace( '\\', '/', substr( $pfad, strlen( $quelle ) ) ), '/' );
		if ( preg_match( '#^(cache|dcw-sicherung)#', $rel ) ) {
			continue;
		}
		$dateien[ $pfad ] = $rel;
		$groesse         += (int) filesize( $pfad );
	}
	$ordner = dcw_sg_ordner();
	$frei   = function_exists( 'disk_free_space' ) ? @disk_free_space( $ordner ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( $frei !== false && $frei < $groesse * 1.2 ) {
		dcw_sg_freigeben( 'up' );
		return new WP_Error( 'dcw_sg', sprintf( 'Zu wenig Speicherplatz: frei %s, gebraucht etwa %s.', size_format( $frei ), size_format( $groesse ) ) );
	}
	$ziel = $ordner . '/uploads-' . ( $manuell ? 'manuell-' : '' ) . wp_date( 'Y-m-d-His' ) . '.zip';
	$tmp  = $ziel . '.tmp';
	$zip  = new ZipArchive();
	if ( $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
		dcw_sg_freigeben( 'up' );
		return new WP_Error( 'dcw_sg', 'Das ZIP-Archiv konnte nicht angelegt werden.' );
	}
	$ok = true;
	foreach ( $dateien as $pfad => $rel ) {
		$eintrag = 'uploads/' . $rel;
		if ( ! $zip->addFile( $pfad, $eintrag ) ) {
			$ok = false;
			break;
		}
		if ( preg_match( '/\.(jpe?g|png|gif|webp|avif|mp4|mp3|zip|gz|pdf)$/i', $rel ) && method_exists( $zip, 'setCompressionName' ) ) {
			$zip->setCompressionName( $eintrag, ZipArchive::CM_STORE );
		}
	}
	$ok = $zip->close() && $ok;
	if ( ! $ok || ! @rename( $tmp, $ziel ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_delete_file( $tmp );
		dcw_sg_freigeben( 'up' );
		return new WP_Error( 'dcw_sg', 'Die Uploads-Sicherung ist unterwegs abgebrochen. Die alten Sicherungen bleiben erhalten.' );
	}
	dcw_sg_aufraeumen( 'uploads', 4 );
	update_option( 'dcw_sicherung_letzte_uploads', time(), false );
	dcw_sg_freigeben( 'up' );
	return $ziel;
}

function dcw_sg_dateien( $ordner ) {
	if ( function_exists( 'dcw_sz_dateien' ) ) {
		return dcw_sz_dateien( $ordner );
	}
	$liste = array();
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $ordner, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD ) as $f ) {
		if ( $f->isFile() ) {
			$liste[] = $f->getPathname();
		}
	}
	return $liste;
}

function dcw_sg_warnen( $betreff, $text ) {
	if ( function_exists( 'dcw_sz_mail' ) ) {
		dcw_sz_mail( $betreff, $text );
	} else {
		wp_mail( get_option( 'admin_email' ), $betreff, $text );
	}
}

add_action( 'dcw_sg_taeglich', function () {
	$ergebnis = dcw_sg_datenbank();
	if ( is_wp_error( $ergebnis ) ) {
		dcw_sg_warnen( 'Datenbank-Sicherung fehlgeschlagen', $ergebnis->get_error_message() );
	}
} );
add_action( 'dcw_sg_woechentlich', function () {
	$ergebnis = dcw_sg_uploads();
	if ( is_wp_error( $ergebnis ) ) {
		dcw_sg_warnen( 'Uploads-Sicherung fehlgeschlagen', $ergebnis->get_error_message() );
	}
} );

/**
 * Wächter: Bricht eine Sicherung hart ab (Zeitlimit, Speicher), gibt es keine Fehlermeldung.
 * Deshalb wird geprüft, ob die letzte Sicherung zu alt ist: Datenbank älter als 26 Stunden,
 * Uploads älter als 8 Tage. Höchstens eine Mail pro Tag.
 */
function dcw_sg_veraltet() {
	$start = (int) get_option( 'dcw_sicherung_start' );
	$db    = (int) get_option( 'dcw_sicherung_letzte_db' );
	$up    = (int) get_option( 'dcw_sicherung_letzte_uploads' );
	$jetzt = time();
	$alt   = array();
	if ( max( $db, $start ) < $jetzt - 26 * HOUR_IN_SECONDS ) {
		$alt[] = 'Datenbank';
	}
	if ( max( $up, $start ) < $jetzt - 8 * DAY_IN_SECONDS ) {
		$alt[] = 'Uploads';
	}
	return $alt;
}
add_action( 'init', function () {
	if ( ! get_option( 'dcw_sicherung_start' ) ) {
		update_option( 'dcw_sicherung_start', time(), false );
	}
	if ( get_transient( 'dcw_sg_waechter' ) ) {
		return;
	}
	set_transient( 'dcw_sg_waechter', 1, HOUR_IN_SECONDS );
	if ( ! get_option( 'dcw_sicherung_offen' ) ) {
		dcw_sg_oeffentlich_pruefen();
	}
	$alt = dcw_sg_veraltet();
	if ( $alt && ! get_transient( 'dcw_sg_warnung' ) ) {
		set_transient( 'dcw_sg_warnung', 1, DAY_IN_SECONDS );
		dcw_sg_warnen( 'Sicherung überfällig', 'Diese Sicherungen sind älter als geplant: ' . implode( ', ', $alt ) . ".\nBitte unter Werkzeuge → Sicherung von Hand starten und nachsehen, ob eine Fehlermeldung kommt." );
	}
}, 20 );
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$alt = dcw_sg_veraltet();
	if ( $alt ) {
		echo '<div class="notice notice-warning"><p><strong>Sicherung überfällig:</strong> ' . esc_html( implode( ', ', $alt ) ) . '. <a href="' . esc_url( admin_url( 'tools.php?page=dcw-sicherung' ) ) . '">Jetzt sichern</a></p></div>';
	}
	if ( get_option( 'dcw_sicherung_offen' ) === 'ja' ) {
		echo '<div class="notice notice-error"><p><strong>Die Sicherungen sind von außen abrufbar.</strong> Der Server beachtet die .htaccess nicht. Bitte den IONOS-Support fragen.</p></div>';
	}
} );

add_filter( 'cron_schedules', function ( $plaene ) {
	$plaene['weekly'] = $plaene['weekly'] ?? array( 'interval' => WEEK_IN_SECONDS, 'display' => 'Wöchentlich' );
	return $plaene;
} );

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'dcw_sg_taeglich' ) ) {
		// Nachts um 3 Uhr Ortszeit, wenn kaum jemand liest.
		$start = ( new DateTimeImmutable( 'tomorrow 03:00', wp_timezone() ) )->getTimestamp();
		wp_schedule_event( $start, 'daily', 'dcw_sg_taeglich' );
	}
	if ( ! wp_next_scheduled( 'dcw_sg_woechentlich' ) ) {
		$start = ( new DateTimeImmutable( 'next monday 03:30', wp_timezone() ) )->getTimestamp();
		wp_schedule_event( $start, 'weekly', 'dcw_sg_woechentlich' );
	}
} );

/* ---------------------------------------------------------------------------
 * Verwaltung: Werkzeuge → Sicherung
 * ------------------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	add_management_page( 'Sicherung', 'Sicherung', 'manage_options', 'dcw-sicherung', 'dcw_sg_seite' );
} );

add_action( 'admin_post_dcw_sg_aktion', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'dcw_sg_aktion' );
	$aktion = isset( $_POST['dcw_aktion'] ) ? sanitize_key( wp_unslash( $_POST['dcw_aktion'] ) ) : '';
	$name   = isset( $_POST['dcw_datei'] ) ? sanitize_file_name( wp_unslash( $_POST['dcw_datei'] ) ) : '';
	$pfad   = dcw_sg_ordner();
	$meldung = 'ok';

	if ( $aktion === 'datenbank' ) {
		$e       = dcw_sg_datenbank( true );
		$meldung = is_wp_error( $e ) ? 'fehler' : 'ok';
	} elseif ( $aktion === 'uploads' ) {
		$e       = dcw_sg_uploads( true );
		$meldung = is_wp_error( $e ) ? 'fehler' : 'ok';
	} elseif ( in_array( $aktion, array( 'laden', 'loeschen' ), true ) && preg_match( '/^(datenbank|uploads)-(manuell-)?[\d-]+\.(sql\.gz|zip)$/', $name ) && is_file( $pfad . '/' . $name ) ) {
		if ( $aktion === 'loeschen' ) {
			wp_delete_file( $pfad . '/' . $name );
		} else {
			nocache_headers();
			header( 'Content-Type: application/octet-stream' );
			header( 'Content-Disposition: attachment; filename="' . $name . '"' );
			header( 'Content-Length: ' . filesize( $pfad . '/' . $name ) );
			while ( ob_get_level() ) {
				ob_end_clean();
			}
			readfile( $pfad . '/' . $name );
			exit;
		}
	}
	if ( isset( $e ) && is_wp_error( $e ) ) {
		set_transient( 'dcw_sg_fehlertext', $e->get_error_message(), 5 * MINUTE_IN_SECONDS );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=dcw-sicherung&meldung=' . $meldung ) );
	exit;
} );

function dcw_sg_seite() {
	$liste  = dcw_sg_liste();
	$db     = (int) get_option( 'dcw_sicherung_letzte_db' );
	$up     = (int) get_option( 'dcw_sicherung_letzte_uploads' );
	$knopf  = function ( $aktion, $text, $datei = '', $klasse = 'secondary' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 .4rem .4rem 0">';
		echo '<input type="hidden" name="action" value="dcw_sg_aktion"><input type="hidden" name="dcw_aktion" value="' . esc_attr( $aktion ) . '">';
		if ( $datei ) {
			echo '<input type="hidden" name="dcw_datei" value="' . esc_attr( $datei ) . '">';
		}
		wp_nonce_field( 'dcw_sg_aktion' );
		submit_button( $text, $klasse, 'submit', false );
		echo '</form>';
	};
	?>
	<div class="wrap">
		<h1>Sicherung</h1>
		<?php if ( isset( $_GET['meldung'] ) && $_GET['meldung'] === 'fehler' ) : // phpcs:ignore ?>
			<div class="notice notice-error"><p>Die Sicherung ist fehlgeschlagen: <?php echo esc_html( (string) get_transient( 'dcw_sg_fehlertext' ) ); ?></p></div>
		<?php endif; ?>
		<p>Zusätzlich zu den Sicherungen von IONOS. Datenbank täglich um 3 Uhr, Uploads montags um 3:30 Uhr. Aufbewahrt werden 7 Datenbank- und 4 Upload-Sicherungen, dazu bis zu 3 von Hand gestartete je Art, die nach 30 Tagen gelöscht werden.</p>
		<p>Ablage: <code><?php echo esc_html( dcw_sg_ordner() ); ?></code><?php echo strpos( wp_normalize_path( dcw_sg_ordner() ), wp_normalize_path( WP_CONTENT_DIR ) ) === 0 ? ' (im Webordner, per .htaccess gesperrt)' : ' (außerhalb des Webordners)'; ?></p>
		<p>Letzte Datenbank-Sicherung: <strong><?php echo $db ? esc_html( wp_date( 'j. F Y, H:i', $db ) ) . ' Uhr' : 'noch keine'; ?></strong><br>
			Letzte Uploads-Sicherung: <strong><?php echo $up ? esc_html( wp_date( 'j. F Y, H:i', $up ) ) . ' Uhr' : 'noch keine'; ?></strong></p>
		<p><?php $knopf( 'datenbank', 'Datenbank jetzt sichern', '', 'primary' ); ?><?php $knopf( 'uploads', 'Uploads jetzt sichern' ); ?></p>

		<h2>Vorhandene Sicherungen</h2>
		<?php if ( ! $liste ) : ?>
			<p>Noch keine Sicherungen vorhanden.</p>
		<?php else : ?>
			<table class="widefat striped"><thead><tr><th>Datei</th><th>Art</th><th>Erstellt</th><th>Größe</th><th></th></tr></thead><tbody>
			<?php foreach ( $liste as $d ) : ?>
				<tr>
					<td><code><?php echo esc_html( $d['name'] ); ?></code></td>
					<td><?php echo $d['art'] === 'uploads' ? 'Uploads' : 'Datenbank'; ?></td>
					<td><?php echo esc_html( wp_date( 'j.n.Y H:i', $d['zeit'] ) ); ?></td>
					<td><?php echo esc_html( size_format( $d['bytes'] ) ); ?></td>
					<td><?php $knopf( 'laden', 'Herunterladen', $d['name'] ); ?><?php $knopf( 'loeschen', 'Löschen', $d['name'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>

		<h2>Tipp</h2>
		<p>Lade ab und zu eine Sicherung herunter und speichere sie außerhalb des Servers. Eine Sicherung, die nur auf demselben Server liegt, hilft nicht, wenn der Server selbst ausfällt.</p>
	</div>
	<?php
}
