<?php
defined( 'ABSPATH' ) || exit;

/**
 * Sicherheitsmodul.
 *
 * Was es kann:
 * - Login-Schutz: Sperre nach 5 Fehlversuchen für 15 Minuten, nach 3 Sperren für 24 Stunden.
 * - Einfache Firewall: blockt Anfragen mit typischen Angriffsmustern (SQL-Injection,
 *   Pfad-Tricks, Code-Ausführung, Zugriff auf Konfigurationsdateien).
 * - Härtung: XML-RPC aus, Benutzer-Abfrage gesperrt, Datei-Editor aus, Versionsnummer weg,
 *   Sicherheits-Header, PHP-Ausführung im Upload-Ordner gesperrt.
 * - Integritätsprüfung: vergleicht täglich alle WordPress-Kerndateien mit den offiziellen
 *   Prüfsummen von wordpress.org und meldet geänderte, fehlende und fremde Dateien.
 * - Mail an die hinterlegte Adresse, wenn etwas auffällt.
 *
 * Was es nicht kann: Schadcode-Erkennung anhand einer laufend gepflegten Datenbank
 * und Schutz vor brandneuen Angriffen. Dafür bleibt der Schutz des IONOS-Hostings zuständig.
 */

if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

function dcw_sz_einstellungen() {
	$d = get_option( 'dcw_schutz', array() );
	return wp_parse_args( is_array( $d ) ? $d : array(), array(
		'mail'     => get_option( 'admin_email' ),
		'firewall' => '1',
	) );
}

function dcw_sz_ip() {
	// REMOTE_ADDR ist die einzige Adresse, die sich nicht fälschen lässt.
	return isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-fA-F:.]/', '', wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
}

/**
 * Adresse für Zähler und Sperren. IPv6 wird auf das /64-Netz gekürzt, weil ein Anschluss
 * dort beliebig viele Adressen hat.
 */
function dcw_sz_ip_netz() {
	$ip = dcw_sz_ip();
	if ( strpos( $ip, ':' ) !== false && filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		$bin = inet_pton( $ip );
		return $bin === false ? $ip : inet_ntop( substr( $bin, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
	}
	return $ip;
}

function dcw_sz_protokoll( $art, $text ) {
	// Gedrosselt: pro Adresse und Art höchstens ein Eintrag pro Minute, damit Angreifer
	// die Datenbank nicht mit Schreibzugriffen fluten können.
	$bremse = 'dcw_sz_log_' . md5( wp_salt( 'nonce' ) . $art . dcw_sz_ip_netz() );
	if ( get_transient( $bremse ) ) {
		return;
	}
	set_transient( $bremse, 1, MINUTE_IN_SECONDS );
	$log   = get_option( 'dcw_schutz_log', array() );
	$log   = is_array( $log ) ? $log : array();
	array_unshift( $log, array(
		'zeit' => time(),
		'art'  => $art,
		'ip'   => dcw_sz_ip(),
		'text' => mb_substr( (string) $text, 0, 300 ),
	) );
	// Höchstens 200 Einträge und nichts, was älter als 30 Tage ist (so steht es in der Datenschutzerklärung).
	$grenze = time() - 30 * DAY_IN_SECONDS;
	$log    = array_filter( $log, function ( $e ) use ( $grenze ) {
		return isset( $e['zeit'] ) && (int) $e['zeit'] >= $grenze;
	} );
	update_option( 'dcw_schutz_log', array_slice( array_values( $log ), 0, 200 ), false );
}

function dcw_sz_mail( $betreff, $text ) {
	$an = dcw_sz_einstellungen()['mail'];
	if ( is_email( $an ) ) {
		wp_mail( $an, '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $betreff, $text . "\n\n" . admin_url( 'tools.php?page=dcw-schutz' ) );
	}
}

/* ---------------------------------------------------------------------------
 * Firewall: läuft sofort beim Laden des Plugins, bevor WordPress Inhalte erzeugt.
 * Die Muster sind bewusst eng gefasst, damit normale Leser nie geblockt werden.
 * ------------------------------------------------------------------------- */
// Erkennt REST-Anfragen schon bei "init", bevor WordPress REST_REQUEST setzt.
function dcw_sz_ist_rest( $uri ) {
	if ( isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return true;
	}
	$praefix = '/' . trim( rest_get_url_prefix(), '/' ) . '/';
	$pfad    = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$basis   = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	return strpos( $pfad, rtrim( $basis, '/' ) . $praefix ) === 0;
}

function dcw_sz_firewall() {
	if ( dcw_sz_einstellungen()['firewall'] !== '1' || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	$uri    = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$teile  = array( $uri );
	foreach ( array( $_GET, $_COOKIE ) as $quelle ) { // phpcs:ignore WordPress.Security.NonceVerification
		array_walk_recursive( $quelle, function ( $wert ) use ( &$teile ) {
			if ( is_string( $wert ) ) {
				$teile[] = rawurldecode( $wert );
			}
		} );
	}

	// Die eigene Adresse ist erlaubt, sonst sperrt „redirect_to“ die Anmeldung. Der Schrägstrich danach muss sein.
	$eigen  = preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '#' );
	$regeln = array(
		'Pfad-Trick'         => '#\.\./\.\./|\.\.%2f|/etc/passwd|/proc/self/environ#i',
		'Konfigurationsdatei' => '#(^|/)\.git/|(^|/)(wp-config\.php|\.env|\.htaccess|\.user\.ini|composer\.(json|lock))(\?|$|/)#i',
		'SQL-Injection'      => '#\bunion\b[\s/*()]+(all[\s/*()]+)?select\b|\bselect\b.{1,80}\bfrom\b.{1,80}\binformation_schema\b|\bsleep\s*\(\s*\d+\s*\)|\bbenchmark\s*\(#i',
		'Code-Ausführung'    => '#\b(base64_decode|eval|assert|system|passthru|shell_exec|proc_open)\(|<\?php|\$\{jndi:#i',
		'Skript-Einschleusung' => '#<script[\s>]|javascript:\s*[a-z]|on(error|load)\s*=\s*["\']?[a-z]#i',
		'Fremd-Include'      => '#=(?!https?://' . $eigen . '/)(https?|ftp|php|data|expect)://[^&]*\.(php|txt)\b#i',
	);
	foreach ( $regeln as $name => $muster ) {
		$treffer = false;
		foreach ( $teile as $teil ) {
			if ( preg_match( $muster, $teil ) ) {
				$treffer = true;
				break;
			}
		}
		if ( $treffer ) {
			// REST-Anfragen (auch MCP-Aufrufe mit Anwendungspasswort oder OAuth-Token) erst entscheiden,
			// wenn WordPress die Anmeldung geprüft hat. Ein zu früher current_user_can()-Aufruf würde
			// den Benutzer hier als Gast festschreiben und die Token-Anmeldung aushebeln.
			if ( dcw_sz_ist_rest( $uri ) ) {
				add_filter( 'rest_pre_dispatch', function ( $ergebnis ) use ( $name, $uri ) {
					if ( current_user_can( 'edit_posts' ) ) {
						return $ergebnis;
					}
					dcw_sz_protokoll( 'firewall', $name . ': ' . $uri );
					return new WP_Error( 'dcw_blockiert', 'Diese Anfrage wurde aus Sicherheitsgründen blockiert.', array( 'status' => 403 ) );
				}, 1 );
				return;
			}
			// Angemeldete Redakteure nicht blocken (Cookies werden hier noch nicht ausgewertet, daher nur Prüfung bei Bedarf).
			if ( function_exists( 'is_user_logged_in' ) && did_action( 'init' ) && current_user_can( 'edit_posts' ) ) {
				return;
			}
			dcw_sz_protokoll( 'firewall', $name . ': ' . $uri );
			status_header( 403 );
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo 'Diese Anfrage wurde aus Sicherheitsgründen blockiert.';
			exit;
		}
	}
}
// Redakteure werden erst nach "init" erkannt, deshalb läuft die Prüfung dort, aber vor jeder Ausgabe.
add_action( 'init', 'dcw_sz_firewall', 0 );

/* ---------------------------------------------------------------------------
 * Login-Schutz
 * ------------------------------------------------------------------------- */
function dcw_sz_schluessel( $zweck, $wert = null ) {
	return 'dcw_sz_' . $zweck . '_' . md5( wp_salt( 'nonce' ) . ( $wert === null ? dcw_sz_ip_netz() : $wert ) );
}

add_filter( 'authenticate', function ( $user, $name = '' ) {
	$sperre = get_transient( dcw_sz_schluessel( 'sperre' ) );
	if ( $sperre ) {
		return new WP_Error( 'dcw_gesperrt', sprintf( 'Zu viele Fehlversuche. Bitte versuche es in %d Minuten noch einmal.', max( 1, ceil( ( $sperre - time() ) / 60 ) ) ) );
	}
	// Bremse pro Benutzername gegen verteilte Angriffe aus vielen Netzen: nach 10 Fehlversuchen
	// in einer Stunde nur noch ein Versuch pro Minute für diesen Namen. Das Konto wird nicht gesperrt.
	$name = is_string( $name ) ? strtolower( sanitize_user( $name ) ) : '';
	if ( $name !== '' && (int) get_transient( dcw_sz_schluessel( 'name', $name ) ) >= 10 ) {
		if ( get_transient( dcw_sz_schluessel( 'name_takt', $name ) ) ) {
			return new WP_Error( 'dcw_gesperrt', 'Zu viele Fehlversuche. Bitte versuche es in einer Minute noch einmal.' );
		}
		set_transient( dcw_sz_schluessel( 'name_takt', $name ), 1, MINUTE_IN_SECONDS );
	}
	return $user;
}, 30, 2 );

function dcw_sz_fehlversuch( $name ) {
	// Während einer Sperre nicht weiterzählen, sonst verlängert sich die Sperre ständig
	// und es gehen bei jedem Versuch Mails raus.
	if ( get_transient( dcw_sz_schluessel( 'sperre' ) ) ) {
		return;
	}
	$name = strtolower( sanitize_user( (string) $name ) );
	if ( $name !== '' ) {
		$k_name = dcw_sz_schluessel( 'name', $name );
		set_transient( $k_name, (int) get_transient( $k_name ) + 1, HOUR_IN_SECONDS );
	}
	$k_fehl  = dcw_sz_schluessel( 'fehl' );
	$k_runde = dcw_sz_schluessel( 'runden' );
	$fehl    = (int) get_transient( $k_fehl ) + 1;
	set_transient( $k_fehl, $fehl, HOUR_IN_SECONDS );
	if ( $fehl < 5 ) {
		return;
	}
	delete_transient( $k_fehl );
	$runden = (int) get_transient( $k_runde ) + 1;
	set_transient( $k_runde, $runden, DAY_IN_SECONDS );
	$dauer = $runden >= 3 ? DAY_IN_SECONDS : 15 * MINUTE_IN_SECONDS;
	set_transient( dcw_sz_schluessel( 'sperre' ), time() + $dauer, $dauer );
	dcw_sz_protokoll( 'login', sprintf( 'Gesperrt für %s nach 5 Fehlversuchen (Benutzername: %s)', $dauer >= DAY_IN_SECONDS ? '24 Stunden' : '15 Minuten', $name ) );
	// Höchstens eine Mail pro Adresse und Tag.
	$k_mail = dcw_sz_schluessel( 'mail' );
	if ( $runden >= 3 && ! get_transient( $k_mail ) ) {
		set_transient( $k_mail, 1, DAY_IN_SECONDS );
		dcw_sz_mail( 'Login-Angriff abgewehrt', "Eine Adresse wurde nach wiederholten Fehlversuchen für 24 Stunden gesperrt.\nAdresse und versuchter Benutzername stehen im Protokoll. Sie stehen nicht in dieser Mail, damit sie wie versprochen nach 30 Tagen gelöscht sind." );
	}
}
add_action( 'wp_login_failed', 'dcw_sz_fehlversuch' );

// Fehlversuche mit Anwendungspasswörtern (REST) zählen genauso.
add_action( 'application_password_failed_authentication', function () {
	$name = isset( $_SERVER['PHP_AUTH_USER'] ) ? sanitize_user( wp_unslash( $_SERVER['PHP_AUTH_USER'] ) ) : '';
	dcw_sz_fehlversuch( $name );
} );

add_action( 'wp_login', function () {
	delete_transient( dcw_sz_schluessel( 'fehl' ) );
} );

// Anwendungspasswörter nur für Administratoren. So bleibt die Verbindung mit Claude möglich,
// aber ein gekapertes Redakteurskonto kann sich kein Dauer-Passwort anlegen.
add_filter( 'wp_is_application_passwords_available_for_user', function ( $verfuegbar, $user ) {
	return $verfuegbar && $user instanceof WP_User && user_can( $user, 'manage_options' );
}, 10, 2 );

// "Passwort vergessen" höchstens dreimal pro Stunde und Adresse, gegen Mail-Fluten.
add_action( 'lostpassword_post', function ( $fehler ) {
	$k = dcw_sz_schluessel( 'reset' );
	$n = (int) get_transient( $k ) + 1;
	set_transient( $k, $n, HOUR_IN_SECONDS );
	if ( $n > 3 && $fehler instanceof WP_Error ) {
		$fehler->add( 'dcw_zu_viele', 'Zu viele Anfragen. Bitte versuche es später noch einmal.' );
	}
} );

// Keine Hinweise, ob der Benutzername oder das Passwort falsch war.
add_filter( 'login_errors', function ( $fehler ) {
	return strpos( (string) $fehler, 'Zu viele' ) !== false ? $fehler : 'Die Anmeldung hat nicht geklappt.';
} );

/* ---------------------------------------------------------------------------
 * Härtung
 * ------------------------------------------------------------------------- */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter( 'wp_headers', function ( $h ) {
	unset( $h['X-Pingback'] );
	return $h;
} );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
add_filter( 'the_generator', '__return_empty_string' );

// Benutzernamen nicht über ?author=1 oder die REST-Schnittstelle verraten.
// Priorität 1, weil redirect_canonical (Priorität 10) sonst vorher auf /author/<name>/ weiterleitet.
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() && isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );
// Die Nutzer-Sitemap listet sonst alle Autoren-Adressen.
add_filter( 'wp_sitemaps_add_provider', function ( $anbieter, $name ) {
	return $name === 'users' ? false : $anbieter;
}, 10, 2 );
// Erst beim Ausführen prüfen, nicht beim Aufbau der Routen: Dann ist die Anmeldung per Cookie,
// Anwendungspasswort oder OAuth-Token (MCP) schon gelaufen, und angemeldete Admins behalten die Route.
add_filter( 'rest_request_before_callbacks', function ( $antwort, $handler, $anfrage ) {
	if ( ! is_wp_error( $antwort ) && stripos( $anfrage->get_route(), '/wp/v2/users' ) === 0 && ! is_user_logged_in() ) {
		return new WP_Error( 'rest_user_cannot_view', 'Keine Berechtigung.', array( 'status' => 401 ) );
	}
	return $antwort;
}, 10, 3 );

add_action( 'send_headers', function () {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()' );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
} );

/**
 * PHP-Ausführung im Upload-Ordner sperren (wirkt auf Apache-Servern wie bei IONOS).
 */
function dcw_sz_uploads_sperren() {
	$ordner = wp_get_upload_dir()['basedir'];
	$datei  = trailingslashit( $ordner ) . '.htaccess';
	$marke  = '# Datencheck-Werkzeuge: keine PHP-Ausführung';
	$anfang = $marke . ' (v2)';
	$ende   = '# Ende Datencheck-Werkzeuge';
	$inhalt = file_exists( $datei ) ? (string) file_get_contents( $datei ) : '';
	if ( strpos( $inhalt, $anfang ) !== false || ! wp_is_writable( $ordner ) ) {
		return;
	}
	// Alte Fassung der Regel (ohne Endmarke) entfernen.
	$inhalt = preg_replace( '/^' . preg_quote( $marke, '/' ) . '\R<FilesMatch[^\n]*\R[^\n]*\R<\/FilesMatch>\R?/mu', '', $inhalt );
	$regel  = $anfang . "\n"
		. "<FilesMatch \"(?i)\\.(php\\d?|pht|phtml|phar|phps)$\">\n"
		. "\t<IfModule mod_authz_core.c>\n\t\tRequire all denied\n\t</IfModule>\n"
		. "\t<IfModule !mod_authz_core.c>\n\t\tOrder allow,deny\n\t\tDeny from all\n\t</IfModule>\n"
		. "</FilesMatch>\n" . $ende . "\n";
	file_put_contents( $datei, $regel . ( trim( $inhalt ) !== '' ? "\n" . ltrim( $inhalt ) : '' ) );
}

/* ---------------------------------------------------------------------------
 * Integritätsprüfung der WordPress-Kerndateien
 * ------------------------------------------------------------------------- */
function dcw_sz_summen_laden( $version, $sprache ) {
	$antwort = wp_remote_get( add_query_arg( array( 'version' => $version, 'locale' => $sprache ), 'https://api.wordpress.org/core/checksums/1.0/' ), array( 'timeout' => 30 ) );
	if ( is_wp_error( $antwort ) || (int) wp_remote_retrieve_response_code( $antwort ) !== 200 ) {
		return null;
	}
	$daten = json_decode( wp_remote_retrieve_body( $antwort ), true );
	return ( isset( $daten['checksums'] ) && is_array( $daten['checksums'] ) && $daten['checksums'] ) ? $daten['checksums'] : null;
}

/** Durchsucht einen Ordner, ohne bei unlesbaren Unterordnern abzubrechen. */
function dcw_sz_dateien( $ordner ) {
	$liste = array();
	if ( ! is_dir( $ordner ) ) {
		return $liste;
	}
	try {
		$iter = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $ordner, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::LEAVES_ONLY,
			RecursiveIteratorIterator::CATCH_GET_CHILD
		);
		foreach ( $iter as $f ) {
			if ( $f->isFile() ) {
				$liste[] = $f->getPathname();
			}
		}
	} catch ( Exception $e ) {
		dcw_sz_protokoll( 'pruefung', 'Ordner nicht lesbar: ' . $e->getMessage() );
	}
	return $liste;
}

function dcw_sz_rel( $pfad, $basis ) {
	return ltrim( str_replace( '\\', '/', substr( $pfad, strlen( $basis ) ) ), '/' );
}

function dcw_sz_pruefen() {
	global $wp_version, $wp_local_package;

	// Mitten in einem Update gibt es halbfertige Dateien: später noch einmal.
	if ( file_exists( ABSPATH . '.maintenance' ) ) {
		wp_schedule_single_event( time() + 10 * MINUTE_IN_SECONDS, 'dcw_sz_taeglich' );
		return get_option( 'dcw_schutz_pruefung', array() );
	}

	// Upload-Sperre bei jeder Prüfung erneuern, falls die .htaccess überschrieben wurde.
	dcw_sz_uploads_sperren();

	$sprache   = isset( $wp_local_package ) ? $wp_local_package : 'en_US';
	$summen    = dcw_sz_summen_laden( $wp_version, $sprache );
	$rueckfall = false;
	if ( ! $summen && $sprache !== 'en_US' ) {
		// Sprachpakete bekommen ihre Prüfsummen manchmal erst Tage nach dem Release.
		$summen    = dcw_sz_summen_laden( $wp_version, 'en_US' );
		$rueckfall = (bool) $summen;
	}

	$vorher = get_option( 'dcw_schutz_pruefung', array() );
	$vorher = is_array( $vorher ) ? $vorher : array();

	if ( ! $summen ) {
		// Alten Stand behalten, nur den Fehler vermerken. Ab zwei Fehlschlägen in Folge warnen,
		// denn eine abgeschaltete Prüfung kann auch ein Zeichen für einen Angriff sein.
		$fehlschlaege = (int) get_option( 'dcw_schutz_fehlschlaege', 0 ) + 1;
		update_option( 'dcw_schutz_fehlschlaege', $fehlschlaege, false );
		$vorher['fehler'] = sprintf( 'Die Prüfsummen für WordPress %s konnten nicht geladen werden (%d. Fehlschlag in Folge).', $wp_version, $fehlschlaege );
		update_option( 'dcw_schutz_pruefung', $vorher, false );
		if ( $fehlschlaege === 2 ) {
			dcw_sz_mail( 'Dateiprüfung läuft nicht', $vorher['fehler'] . "\n\nWenn das anhält, bitte prüfen, ob die Versionsnummer in wp-includes/version.php stimmt." );
		}
		return $vorher;
	}
	update_option( 'dcw_schutz_fehlschlaege', 0, false );

	$ergebnis = array(
		'zeit'      => time(),
		'version'   => $wp_version,
		'fehler'    => '',
		'geaendert' => array(),
		'fehlend'   => array(),
		'fremd'     => array(),
		'hashes'    => array(),
	);
	// Diese Dateien unterscheiden sich zwischen Sprachpaketen oder werden oft gelöscht.
	$sprachdateien = array( 'readme.html', 'license.txt', 'wp-config-sample.php' );

	foreach ( $summen as $datei => $md5 ) {
		if ( strpos( $datei, 'wp-content/' ) === 0 ) {
			continue; // Themes und Plugins gehören nicht zum Kern und dürfen abweichen.
		}
		$ist_sprachdatei = in_array( $datei, $sprachdateien, true );
		if ( $rueckfall && $ist_sprachdatei ) {
			continue;
		}
		$pfad = ABSPATH . $datei;
		if ( ! file_exists( $pfad ) ) {
			if ( ! $ist_sprachdatei ) {
				$ergebnis['fehlend'][] = $datei;
			}
		} else {
			$ist = md5_file( $pfad );
			if ( $ist !== $md5 ) {
				$ergebnis['geaendert'][]           = $datei;
				$ergebnis['hashes'][ $datei ] = $ist;
			}
		}
	}

	// Alle Dateien in wp-admin und wp-includes, die nicht zu WordPress gehören, egal welche Endung:
	// Schadcode steckt oft in .ico- oder .js-Dateien, die per include geladen werden.
	foreach ( array( 'wp-admin', 'wp-includes' ) as $wurzel ) {
		foreach ( dcw_sz_dateien( ABSPATH . $wurzel ) as $pfad ) {
			$rel = dcw_sz_rel( $pfad, ABSPATH );
			if ( ! isset( $summen[ $rel ] ) ) {
				$ergebnis['fremd'][]         = $rel;
				$ergebnis['hashes'][ $rel ] = md5_file( $pfad );
			}
		}
	}
	// Fremde PHP-Dateien direkt im Hauptordner (z. B. eine neue wp-xyz.php).
	foreach ( (array) glob( ABSPATH . '*.php' ) as $pfad ) {
		$rel = basename( $pfad );
		if ( $rel !== 'wp-config.php' && ! isset( $summen[ $rel ] ) ) {
			$ergebnis['fremd'][]         = $rel;
			$ergebnis['hashes'][ $rel ] = md5_file( $pfad );
		}
	}
	// PHP-Dateien im Upload-Ordner gehören nie dorthin. Erlaubt ist nur eine leere index.php
	// ("Silence is golden"), wie WordPress sie selbst anlegt.
	$uploads = wp_get_upload_dir()['basedir'];
	foreach ( dcw_sz_dateien( $uploads ) as $pfad ) {
		$name = basename( $pfad );
		if ( ! preg_match( '/\.(php\d?|pht|phtml|phar|phps)$/i', $name ) ) {
			continue;
		}
		if ( strtolower( $name ) === 'index.php' && filesize( $pfad ) <= 100 && strpos( (string) file_get_contents( $pfad ), 'Silence is golden' ) !== false ) {
			continue;
		}
		$rel                         = 'uploads/' . dcw_sz_rel( $pfad, $uploads );
		$ergebnis['fremd'][]         = $rel;
		$ergebnis['hashes'][ $rel ] = md5_file( $pfad );
	}

	update_option( 'dcw_schutz_pruefung', $ergebnis, false );

	// Verglichen wird Datei plus Prüfsumme: Wird eine schon gemeldete Datei erneut verändert,
	// kommt wieder eine Warnung.
	$paare = function ( $e ) {
		$out = array();
		foreach ( array( 'geaendert', 'fehlend', 'fremd' ) as $k ) {
			foreach ( $e[ $k ] ?? array() as $d ) {
				$out[] = $k . ':' . $d . ':' . ( $e['hashes'][ $d ] ?? '' );
			}
		}
		return $out;
	};
	$neu = array_diff( $paare( $ergebnis ), $vorher ? $paare( $vorher ) : array() );
	if ( $neu ) {
		dcw_sz_protokoll( 'pruefung', count( $neu ) . ' neue Auffälligkeiten' );
		$text   = "Die tägliche Prüfung der WordPress-Dateien hat Auffälligkeiten gefunden:\n\n";
		$namen  = array( 'geaendert' => 'Geändert', 'fehlend' => 'Fehlt', 'fremd' => 'Gehört nicht zu WordPress' );
		foreach ( $neu as $eintrag ) {
			list( $k, $d ) = explode( ':', $eintrag, 3 );
			$text .= '- ' . $namen[ $k ] . ': ' . $d . "\n";
		}
		$text .= "\nDas kann harmlos sein (zum Beispiel direkt nach einem Update), kann aber auch auf einen Angriff hindeuten. Im Zweifel WordPress unter Dashboard → Aktualisierungen neu installieren und den IONOS-Support fragen.";
		dcw_sz_mail( 'Veränderte WordPress-Dateien gefunden', $text );
	}
	return $ergebnis;
}

add_action( 'dcw_sz_taeglich', 'dcw_sz_pruefen' );
// Einträge älter als 30 Tage auch dann löschen, wenn keine neuen dazukommen.
add_action( 'dcw_sz_taeglich', function () {
	$log = get_option( 'dcw_schutz_log', array() );
	if ( ! is_array( $log ) || ! $log ) {
		return;
	}
	$grenze = time() - 30 * DAY_IN_SECONDS;
	$neu    = array_values( array_filter( $log, function ( $e ) use ( $grenze ) {
		return isset( $e['zeit'] ) && (int) $e['zeit'] >= $grenze;
	} ) );
	if ( count( $neu ) !== count( $log ) ) {
		update_option( 'dcw_schutz_log', $neu, false );
	}
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'dcw_sz_taeglich' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'dcw_sz_taeglich' );
	}
} );
// Nach einem WordPress-Update gleich neu prüfen, damit keine Fehlalarme entstehen.
add_action( '_core_updated_successfully', function () {
	wp_schedule_single_event( time() + 60, 'dcw_sz_taeglich' );
} );

/* ---------------------------------------------------------------------------
 * Verwaltung: Werkzeuge → Sicherheit
 * ------------------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	add_management_page( 'Sicherheit', 'Sicherheit', 'manage_options', 'dcw-schutz', 'dcw_sz_seite' );
} );

add_action( 'admin_post_dcw_sz_aktion', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'dcw_sz_aktion' );
	$aktion = isset( $_POST['dcw_aktion'] ) ? sanitize_key( wp_unslash( $_POST['dcw_aktion'] ) ) : '';
	if ( $aktion === 'pruefen' ) {
		dcw_sz_pruefen();
	} elseif ( $aktion === 'speichern' ) {
		$mail = isset( $_POST['dcw_mail'] ) ? sanitize_email( wp_unslash( $_POST['dcw_mail'] ) ) : '';
		update_option( 'dcw_schutz', array(
			'mail'     => is_email( $mail ) ? $mail : get_option( 'admin_email' ),
			'firewall' => empty( $_POST['dcw_firewall'] ) ? '0' : '1',
		) );
	} elseif ( $aktion === 'log_leeren' ) {
		update_option( 'dcw_schutz_log', array(), false );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=dcw-schutz&erledigt=1' ) );
	exit;
} );

function dcw_sz_seite() {
	$e   = dcw_sz_einstellungen();
	$p   = get_option( 'dcw_schutz_pruefung', array() );
	$log = get_option( 'dcw_schutz_log', array() );
	$formular = function ( $aktion, $knopf, $extra = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-right:.5rem">';
		echo '<input type="hidden" name="action" value="dcw_sz_aktion"><input type="hidden" name="dcw_aktion" value="' . esc_attr( $aktion ) . '">';
		wp_nonce_field( 'dcw_sz_aktion' );
		echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput -- fester HTML-Text
		submit_button( $knopf, 'secondary', 'submit', false );
		echo '</form>';
	};
	?>
	<div class="wrap">
		<h1>Sicherheit</h1>

		<h2>Prüfung der WordPress-Dateien</h2>
		<?php if ( ! $p ) : ?>
			<p>Noch keine Prüfung gelaufen.</p>
		<?php elseif ( ! empty( $p['fehler'] ) ) : ?>
			<p><strong><?php echo esc_html( $p['fehler'] ); ?></strong></p>
		<?php else : ?>
			<?php $summe = count( $p['geaendert'] ) + count( $p['fehlend'] ) + count( $p['fremd'] ); ?>
			<p>Letzte Prüfung: <?php echo esc_html( wp_date( 'j. F Y, H:i', $p['zeit'] ) ); ?> Uhr, WordPress <?php echo esc_html( $p['version'] ); ?>.
				<?php echo $summe ? '<strong style="color:#b32d2e">' . esc_html( $summe ) . ' Auffälligkeiten.</strong>' : '<strong style="color:#1d5c3a">Alles in Ordnung.</strong>'; ?></p>
			<?php foreach ( array( 'geaendert' => 'Geändert', 'fehlend' => 'Fehlt', 'fremd' => 'Gehört nicht zu WordPress' ) as $k => $name ) : ?>
				<?php if ( $p[ $k ] ) : ?>
					<h3><?php echo esc_html( $name ); ?></h3>
					<ul><?php foreach ( $p[ $k ] as $d ) { echo '<li><code>' . esc_html( $d ) . '</code></li>'; } ?></ul>
				<?php endif; ?>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php $formular( 'pruefen', 'Jetzt prüfen' ); ?>

		<h2>Einstellungen</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="dcw_sz_aktion"><input type="hidden" name="dcw_aktion" value="speichern">
			<?php wp_nonce_field( 'dcw_sz_aktion' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="dcw-sz-mail">Warnungen an</label></th><td><input id="dcw-sz-mail" type="email" class="regular-text" name="dcw_mail" value="<?php echo esc_attr( $e['mail'] ); ?>"></td></tr>
				<tr><th>Firewall</th><td><label><input type="checkbox" name="dcw_firewall" value="1" <?php checked( $e['firewall'], '1' ); ?>> Anfragen mit Angriffsmustern blockieren</label></td></tr>
			</table>
			<?php submit_button( 'Speichern' ); ?>
		</form>

		<h2>Protokoll</h2>
		<?php if ( ! $log ) : ?>
			<p>Noch keine Ereignisse.</p>
		<?php else : ?>
			<table class="widefat striped"><thead><tr><th>Zeit</th><th>Art</th><th>IP</th><th>Was</th></tr></thead><tbody>
			<?php foreach ( array_slice( $log, 0, 50 ) as $z ) : ?>
				<tr><td><?php echo esc_html( wp_date( 'j.n.Y H:i', $z['zeit'] ) ); ?></td><td><?php echo esc_html( $z['art'] ); ?></td><td><?php echo esc_html( $z['ip'] ); ?></td><td><?php echo esc_html( $z['text'] ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
			<p><?php $formular( 'log_leeren', 'Protokoll leeren' ); ?></p>
		<?php endif; ?>

		<h2>Was dieses Modul nicht abdeckt</h2>
		<p>Schadcode-Erkennung über eine laufend gepflegte Datenbank und Schutz vor brandneuen Angriffen. Dafür ist der Schutz im IONOS-WordPress-Hosting zuständig. Die Dateiprüfung sieht außerdem keinen Schadcode in der Datenbank (versteckte Admins, veränderte Optionen oder Beiträge) und keine Dateien in wp-content wie mu-plugins oder Drop-ins. Wichtig bleibt: WordPress, Theme und Plugin aktuell halten, starke Passwörter und Zwei-Faktor-Anmeldung beim IONOS-Konto.</p>
	</div>
	<?php
}
