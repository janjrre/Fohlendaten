<?php
defined( 'ABSPATH' ) || exit;

/**
 * Speicher für fertige Seiten.
 *
 * Ohne ihn baut WordPress jede Seite für jeden Besucher neu, und der Server schafft nur etwa neun in der Sekunde.
 * Wird ein Beitrag in einer großen Gruppe geteilt, reicht das nicht. Deshalb merkt sich dieses Plugin jede Seite
 * für höchstens fünf Minuten und schickt sie dann ohne Datenbank und ohne Theme.
 *
 * - Nur für Besucher ganz ohne Cookies. Wer angemeldet ist, kommentiert hat, den Vorschaulink oder einen Gastzugang
 *   nutzt, bekommt immer die frische Seite. Erlaubt ist allein das Cookie mit der Wahl im Cookie-Fenster.
 * - Ändert sich ein Beitrag, ein Kommentar oder eine Einstellung, ist sofort alles vergessen.
 * - Läuft ein Spiel, gilt eine Seite 20 Sekunden. Das entscheidet das Theme über den Filter „dcw_speicher_dauer“.
 * - Steht ein Termin an (Anpfiff, geplanter Beitrag, Mitternacht), gilt sie höchstens bis dahin.
 *
 * Die Option „dcw_speicher“ schaltet: 1 an, 0 aus, leer heißt an, außer auf Testwebsites mit WP_DEBUG.
 * „probe“ merkt sich vor dem Start auch Impressum und Datenschutz, damit man es dort ausprobieren kann.
 * Ob eine Seite aus dem Speicher kam, steht im Kopf der Antwort: „X-Fohlendaten: Speicher“.
 */
define( 'DCW_SP_ORDNER', WP_CONTENT_DIR . '/cache/fohlendaten' );
define( 'DCW_SP_DAUER', 5 * MINUTE_IN_SECONDS );
define( 'DCW_SP_NACHFRIST', 10 * MINUTE_IN_SECONDS ); // So alt darf eine Seite sein, während ein anderer Aufruf sie gerade neu baut.

function dcw_sp_an() {
	$wert = (string) get_option( 'dcw_speicher', '' );
	// Solange die Hinweisseite an ist, kommt nichts aus dem Speicher, außer beim Ausprobieren.
	$start = get_option( 'dcw_start' );
	if ( is_array( $start ) && ! empty( $start['an'] ) && 'probe' !== $wert ) {
		return false;
	}
	return '' === $wert ? ! ( defined( 'WP_DEBUG' ) && WP_DEBUG ) : '0' !== $wert;
}

/**
 * Darf diese Anfrage aus dem Speicher beantwortet werden? Gibt die Datei zurück, „kurz“ für die Spielstände (JSON)
 * und „ablegen“, wenn die Antwort auch hinein darf. Leer, wenn nicht.
 */
function dcw_sp_anfrage() {
	static $da = null;
	if ( null !== $da ) {
		return $da;
	}
	$da = array();
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- es wird nur verglichen und gehasht
	if ( 'cli' === PHP_SAPI || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || array_diff_key( $_COOKIE, array( 'dcw_einwilligung' => 1 ) ) || $_POST || ! empty( $_SERVER['HTTP_AUTHORIZATION'] )
		|| is_admin() || wp_doing_cron() || wp_installing() || ! dcw_sp_an() ) {
		return $da;
	}
	$wir  = wp_parse_url( home_url() );
	$pfad = (string) strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '?' );
	if ( strtolower( (string) ( $_SERVER['HTTP_HOST'] ?? '' ) ) !== $wir['host'] . ( isset( $wir['port'] ) ? ':' . $wir['port'] : '' ) || is_ssl() !== ( 'https' === $wir['scheme'] )
		|| ! preg_match( '#^/[a-z0-9/_.%-]*$#', $pfad ) || strlen( $pfad ) > 200 || str_contains( $pfad, '//' ) || preg_match( '#^/(?:wp-|xmlrpc|\.|oauth|mcp|easy-mcp)|/(?:feed|embed)/?$|\.[a-z]+$#', $pfad ) ) {
		return $da;
	}
	// Was Facebook, Instagram, Google und Newsletter an Links hängen, ändert an der Seite nichts.
	$frage = array_filter( $_GET, fn( $k ) => ! preg_match( '/^(?:utm_[a-z]+|fbclid|gclid|igsh|igshid|mc_[a-z]+)$/', (string) $k ), ARRAY_FILTER_USE_KEY );
	$kurz  = $frage && '/' === $pfad && ( array( 'dct_live' => '1' ) === $frage || ( isset( $frage['dct_spieltag'] ) && ! array_diff_key( $frage, array( 'dct_spieltag' => 1, 'spur' => 1 ) ) && ! preg_grep( '/^[a-z0-9_-]{0,40}$/', array_map( 'strval', array_filter( $frage, 'is_scalar' ) ), PREG_GREP_INVERT ) && count( $frage ) === count( array_filter( $frage, 'is_scalar' ) ) ) );
	if ( $frage && ! $kurz ) {
		return $da;
	}
	ksort( $frage );
	$name = md5( $pfad . '?' . http_build_query( $frage ) );
	$da   = array( 'datei' => DCW_SP_ORDNER . '/' . dcw_sp_stand() . '/' . $name, 'kurz' => $kurz, 'ablegen' => $kurz || ! $_GET );
	// phpcs:enable
	return $da;
}

/** Die Nummer der Fassung. Mit jeder Änderung an der Website gibt es eine neue, und die alten Seiten passen zu keiner Anfrage mehr. */
function dcw_sp_stand() {
	return preg_replace( '/[^a-z0-9]/', '', (string) get_option( 'dcw_speicher_stand', '' ) ) ?: 'anfang';
}

/** Liest eine Seite: kopf, bis, text. Null, wenn es sie nicht gibt oder sie zu alt ist. */
function dcw_sp_lesen( $datei ) {
	$roh = is_file( $datei ) ? file_get_contents( $datei ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions -- eigene Datei
	$weg = $roh ? strpos( $roh, "\n" ) : false;
	$da  = $weg ? json_decode( substr( $roh, 0, $weg ), true ) : null;
	return is_array( $da ) && isset( $da['bis'], $da['kopf'] ) && $da['bis'] + DCW_SP_NACHFRIST > time() && $da['bis'] <= time() + DCW_SP_DAUER ? $da + array( 'text' => substr( $roh, $weg + 1 ) ) : null;
}

/** Ganz am Anfang: Liegt die Seite bereit, geht sie raus, und WordPress muss nichts weiter tun. */
function dcw_sp_ausliefern() {
	$a = dcw_sp_anfrage();
	if ( ! $a ) {
		return;
	}
	$da = dcw_sp_lesen( $a['datei'] );
	// Abgelaufen: Einer baut neu, die anderen bekommen so lange noch die alte. Sonst bauen hundert Leute gleichzeitig dieselbe Seite.
	if ( $da && ( time() < $da['bis'] || ! dcw_sp_sperren( $a['datei'] ) ) ) {
		foreach ( $da['kopf'] as $zeile ) {
			header( $zeile );
		}
		header( 'X-Fohlendaten: Speicher' );
		echo $da['text']; // phpcs:ignore WordPress.Security.EscapeOutput -- die fertige Seite
		exit;
	}
	if ( $a['ablegen'] ) {
		ob_start( 'dcw_sp_merken' );
	}
}

/** Wer die Seite neu baut, hinterlässt für 20 Sekunden einen Zettel. Falsch, wenn schon einer da liegt. */
function dcw_sp_sperren( $datei ) {
	$zettel = $datei . '.neu';
	if ( is_file( $zettel ) && filemtime( $zettel ) > time() - 20 ) {
		return false;
	}
	return (bool) @touch( $zettel ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions -- ohne Schreibrecht baut eben jeder selbst
}

/** So viele Sekunden gilt die Seite, die gerade entsteht. */
function dcw_sp_dauer() {
	$heute  = current_datetime();
	$dauer  = min( DCW_SP_DAUER, $heute->setTime( 24, 0 )->getTimestamp() - $heute->getTimestamp() );
	$termin = (int) array_key_first( _get_cron_array() ?: array( PHP_INT_MAX => 1 ) );
	$dauer  = min( $dauer, max( 20, $termin - time() ) );
	return max( 1, (int) apply_filters( 'dcw_speicher_dauer', $dauer ) );
}
add_action( 'wp_footer', function () {
	$GLOBALS['dcw_sp_dauer'] = dcw_sp_anfrage() ? dcw_sp_dauer() : 0;
}, 999 );

/** Was WordPress ausgibt, läuft hier durch. Gemerkt wird nur eine vollständige, öffentliche Seite. */
function dcw_sp_merken( $text, $wie ) {
	$a     = dcw_sp_anfrage();
	$ganz  = ( $wie & PHP_OUTPUT_HANDLER_START ) && ( $wie & PHP_OUTPUT_HANDLER_FINAL ) && ! ( $wie & PHP_OUTPUT_HANDLER_CLEAN );
	$dauer = $a['kurz'] ? 15 : (int) ( $GLOBALS['dcw_sp_dauer'] ?? 0 );
	$kopf  = headers_list();
	if ( $ganz && $dauer && 200 === http_response_code() && dcw_sp_oeffentlich( $a['kurz'] ) && ! preg_grep( '/^set-cookie:/i', $kopf )
		&& preg_grep( $a['kurz'] ? '#^content-type: application/json#i' : '#^content-type: text/html#i', $kopf ) && ( $a['kurz'] ? null !== json_decode( $text ) : str_contains( substr( $text, -200 ), '</html>' ) ) ) {
		$kopf = array_values( preg_grep( '/^(?:content-type|content-language|link|referrer-policy|x-content-type-options|x-frame-options|x-robots-tag|permissions-policy|content-security-policy|strict-transport-security|vary|cache-control|expires):/i', $kopf ) );
		dcw_sp_schreiben( $a['datei'], wp_json_encode( array( 'bis' => time() + $dauer, 'kopf' => $kopf ) ) . "\n" . $text );
	}
	return $text;
}

function dcw_sp_oeffentlich( $kurz ) {
	$probe = defined( 'DONOTCACHEPAGE' ) && 'probe' === get_option( 'dcw_speicher' ) && is_page( array( 'impressum', 'datenschutz' ) );
	if ( ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE && ! $probe ) || is_user_logged_in() ) {
		return false;
	}
	return $kurz || ( did_action( 'wp' ) && ! is_404() && ! is_search() && ! is_preview() && ! is_feed() && ! is_robots() && ( ! is_singular() || ( 'publish' === get_post_status() && ! post_password_required() ) ) );
}

/** Erst daneben schreiben, dann umbenennen: So liest nie jemand eine halbe Seite. */
function dcw_sp_schreiben( $datei, $inhalt ) {
	// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors -- läuft bei jedem Aufruf, WP_Filesystem wäre hier zu schwer
	$ordner = dirname( $datei );
	if ( ! is_dir( $ordner ) ) {
		if ( ! wp_mkdir_p( $ordner ) ) {
			return;
		}
		if ( ! is_file( DCW_SP_ORDNER . '/.htaccess' ) ) {
			@file_put_contents( DCW_SP_ORDNER . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n" );
			@file_put_contents( DCW_SP_ORDNER . '/index.php', "<?php\n" );
		}
	}
	$neben = $datei . '.' . getmypid();
	if ( strlen( $inhalt ) === @file_put_contents( $neben, $inhalt ) ) {
		@rename( $neben, $datei );
	} else {
		@unlink( $neben );
	}
	@unlink( $datei . '.neu' );
	// phpcs:enable
	if ( 1 === wp_rand( 1, 100 ) ) {
		dcw_sp_aufraeumen();
	}
}

/** Löscht alles, was keiner mehr braucht: frühere Fassungen und Seiten, die länger als eine halbe Stunde liegen. */
function dcw_sp_aufraeumen() {
	$jetzt = DCW_SP_ORDNER . '/' . dcw_sp_stand();
	foreach ( glob( DCW_SP_ORDNER . '/*', GLOB_ONLYDIR ) ?: array() as $ordner ) {
		foreach ( scandir( $ordner ) ?: array() as $name ) {
			$datei = $ordner . '/' . $name;
			if ( '.' !== $name[0] && is_file( $datei ) && ( $ordner !== $jetzt || filemtime( $datei ) < time() - 30 * MINUTE_IN_SECONDS ) ) {
				wp_delete_file( $datei );
			}
		}
		if ( $ordner !== $jetzt ) {
			@rmdir( $ordner ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions -- bleibt einfach liegen, wenn noch etwas darin ist
		}
	}
}
add_action( 'dcw_af_taeglich', 'dcw_sp_aufraeumen' );

/** Die Website hat sich geändert: Am Ende dieses Aufrufs bekommt sie eine neue Nummer. */
function dcw_sp_vergessen() {
	static $schon = false;
	if ( ! $schon ) {
		$schon = true;
		add_action( 'shutdown', 'dcw_sp_neue_nummer', 1 );
		if ( 'cli' === PHP_SAPI ) {
			dcw_sp_neue_nummer();
			$schon = false;
		}
	}
}
function dcw_sp_neue_nummer() {
	update_option( 'dcw_speicher_stand', strtolower( wp_generate_password( 12, false ) ), true );
}
add_action( 'transition_post_status', function ( $neu, $alt ) {
	if ( 'publish' === $neu || 'publish' === $alt ) {
		dcw_sp_vergessen();
	}
}, 10, 2 );
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $dcw_haken ) {
	add_action( $dcw_haken, function ( $nr, $beitrag, $feld ) {
		if ( ! in_array( $feld, array( '_edit_lock', '_edit_last', '_pingme', '_encloseme' ), true ) && in_array( get_post_status( $beitrag ), array( 'publish', 'inherit' ), true ) ) {
			dcw_sp_vergessen();
		}
	}, 10, 3 );
}
foreach ( array( 'added_option', 'updated_option', 'deleted_option' ) as $dcw_haken ) {
	add_action( $dcw_haken, function ( $name ) {
		if ( preg_match( '/^(?:dcw_(?:start|speicher|spieltag|newsletter|einwilligung_anbieter|kurznamen)|dct_(?:saison|liga)|blogname|blogdescription|page_on_front|page_for_posts|show_on_front|permalink_structure|posts_per_page|active_plugins|stylesheet|theme_mods_.+|nav_menu_options|widget_.+|sidebars_widgets|site_icon|default_comment_status)$/', $name ) ) {
			dcw_sp_vergessen();
		}
	} );
}
foreach ( array( 'deleted_post', 'edited_term', 'delete_term', 'wp_set_comment_status', 'edit_comment', 'deleted_comment', 'wp_update_nav_menu', 'switch_theme', 'upgrader_process_complete' ) as $dcw_haken ) {
	add_action( $dcw_haken, 'dcw_sp_vergessen' );
}
add_action( 'comment_post', function ( $nr, $frei ) {
	if ( 1 === (int) $frei ) {
		dcw_sp_vergessen();
	}
}, 10, 2 );
unset( $dcw_haken );
