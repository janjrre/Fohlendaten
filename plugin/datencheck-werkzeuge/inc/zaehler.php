<?php
defined( 'ABSPATH' ) || exit;

/**
 * Besucherzähler ohne Cookies.
 *
 * Wird eine Seite aufgerufen, zählt der Server für sie eins dazu. Gespeichert werden nur Summen je Tag:
 * wie oft eine Seite aufgerufen wurde und woher die Besuche kamen (Google, Instagram, eine andere Website).
 * Im Browser wird nichts abgelegt und nichts ausgelesen. IP-Adresse und Browserkennung landen nicht in der Tabelle,
 * und niemand wird wiedererkannt, auch nicht innerhalb eines Tages.
 *
 * - Aufruf: jede Seite, die jemand öffnet. Besuch: ein Aufruf, der nicht von einer eigenen Seite kam.
 * - Nicht gezählt wird, wer angemeldet ist, und wer im Browser „Do Not Track“ oder „Global Privacy Control“ eingeschaltet hat.
 * - Suchmaschinen und andere Programme erkennt er an ihrer Kennung oder daran, dass sie nicht schicken, was jeder Browser
 *   beim Öffnen einer Seite mitschickt (Sec-Fetch-Dest). Von ihnen bleibt nur eine Zahl je Tag.
 * - Chrome holt Seiten auf Vorrat, bevor jemand tippt (inc/uebergang.php im Theme), und fragt danach nicht noch einmal nach.
 *   Nur in diese Fassungen kommt ein kleines Skript. Es meldet sich, wenn die Seite wirklich zu sehen ist, und schickt zurück,
 *   was der Server selbst hineingeschrieben hat.
 * - Solange die Hinweisseite an ist, zählt er nicht.
 *
 * Was hier steht, steht auch in der Datenschutzerklärung unter „Zählung der Seitenaufrufe“. Wer mehr speichern will,
 * ändert zuerst sie. Die Übersicht steht in inc/zaehler-seite.php, dort wird er auch ein- und ausgeschaltet.
 */
define( 'DCW_ZL_ABSCHNITT', 'Zählung der Seitenaufrufe' ); // So heißt der Abschnitt in der Datenschutzerklärung. Ohne ihn lässt sich der Zähler nicht einschalten.
define( 'DCW_ZL_FREMDE', 200 ); // So viele verschiedene fremde Websites merkt er sich am Tag. Sonst könnte jemand mit erfundenen Adressen die Tabelle füllen.
define( 'DCW_ZL_PROGRAMME', '/(?<!cu)bot(?![a-z])|crawl|spider|slurp|scan|monitor|headless|lighthouse|pagespeed|preview|externalhit|fetcher|inspectiontool|googleother|google-|https?:|compatible;|python|curl|wget|java\/|okhttp|axios|go-http|phantom|selenium|puppeteer|playwright/i' );

function dcw_zl_einstellungen() {
	$d = get_option( 'dcw_zaehler', array() );
	return array_merge( array( 'an' => 0, 'seit' => '', 'schluessel' => '' ), is_array( $d ) ? $d : array() );
}

function dcw_zl_an() {
	$start = get_option( 'dcw_start' );
	return ! empty( dcw_zl_einstellungen()['an'] ) && ! ( is_array( $start ) && ! empty( $start['an'] ) );
}

function dcw_zl_tabelle() {
	global $wpdb;
	return $wpdb->prefix . 'dcw_zaehler';
}

/** art: s = Seite (wert ist ihre Adresse), h = Herkunft eines Besuchs (wert leer: direkt), p = Programme (wert leer). */
function dcw_zl_tabelle_anlegen() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . dcw_zl_tabelle() . " (
		tag date NOT NULL,
		art char(1) NOT NULL,
		wert varchar(190) NOT NULL DEFAULT '',
		titel varchar(190) NOT NULL DEFAULT '',
		zahl int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (tag,art,wert)
	) " . $wpdb->get_charset_collate() . ';' );
}

/** Steht der Zähler in der veröffentlichten Datenschutzerklärung? */
function dcw_zl_erklaert() {
	$seite = get_page_by_path( 'datenschutz' );
	return $seite && 'publish' === $seite->post_status && str_contains( $seite->post_content, DCW_ZL_ABSCHNITT );
}

/** Egal, wer ihn einschaltet, die Seite „Besucher“ oder WP-CLI: Ohne den Abschnitt bleibt er aus, sonst kommen Tabelle und Schlüssel dazu. */
add_filter( 'pre_update_option_dcw_zaehler', function ( $d ) {
	$d = array_merge( dcw_zl_einstellungen(), is_array( $d ) ? $d : array() );
	if ( $d['an'] && ! dcw_zl_einstellungen()['an'] ) {
		if ( ! dcw_zl_erklaert() ) {
			return array( 'an' => 0 ) + $d;
		}
		dcw_zl_tabelle_anlegen();
		$d['seit']       = $d['seit'] ?: wp_date( 'Y-m-d' );
		$d['schluessel'] = $d['schluessel'] ?: wp_generate_password( 40, false, false );
	}
	return $d;
} );

/* ---------------------------------------------------------------------------
 * Ablauf
 * ------------------------------------------------------------------------- */

/** Ganz am Anfang, noch vor dem Speicher für fertige Seiten: Was von dort kommt, wird genauso gezählt. */
function dcw_zl_anfang() {
	if ( 'cli' === PHP_SAPI || is_admin() || wp_doing_cron() || wp_installing() || ! dcw_zl_an() || dcw_zl_will_nicht() ) {
		return;
	}
	$weise = dcw_zl_kopf( 'REQUEST_METHOD' );
	if ( 'POST' === $weise && isset( $_GET['dcw_zaehler'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- geschützt durch die eigene Prüfsumme
		dcw_zl_nachtragen( (string) file_get_contents( 'php://input', false, null, 0, 3000 ) );
		status_header( 204 );
		exit;
	}
	// Auch nicht die Seiten hinter den Links im Newsletter. Ihre Adresse ist die der Startseite, die hieße in der Übersicht sonst „Newsletter abbestellen“.
	if ( 'GET' !== $weise || isset( $_GET['nl'] ) || dcw_zl_angemeldet() ) { // phpcs:ignore WordPress.Security.NonceVerification -- hier wird nichts geändert
		return;
	}
	if ( dcw_zl_auf_vorrat() ) {
		ob_start( 'dcw_zl_einsetzen' );
	} else {
		// Priorität 50: Dann hat WordPress die Seite schon verschickt, und niemand wartet auf den Zähler.
		add_action( 'shutdown', 'dcw_zl_zaehlen', 50 );
	}
}

function dcw_zl_zaehlen() {
	$pfad = dcw_zl_pfad();
	if ( '' === $pfad || ! dcw_zl_gezeigt() ) {
		return;
	}
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}
	if ( dcw_zl_mensch() ) {
		// Aus dem Speicher ist WordPress nie so weit gekommen, den Titel zu kennen. Er steht am Anfang der fertigen Seite.
		$titel = did_action( 'wp' ) ? wp_get_document_title() : dcw_zl_titel_suchen( (string) @file_get_contents( dcw_sp_anfrage()['datei'] ?? '', false, null, 0, 6000 ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- die Datei kann gerade ersetzt werden
		dcw_zl_eintragen( $pfad, dcw_zl_herkunft(), dcw_zl_titel( $titel ) );
	} else {
		dcw_zl_plus( 'p', '' );
	}
}

/** Eine Seite auf Vorrat: Sie zählt erst, wenn jemand sie sieht. Läuft außerhalb des Speichers, dort kommt das Skript also nie hinein. */
function dcw_zl_einsetzen( $text, $wie ) {
	$pfad = dcw_zl_pfad();
	$ende = strripos( $text, '</body>' );
	if ( ! ( $wie & PHP_OUTPUT_HANDLER_START ) || ! ( $wie & PHP_OUTPUT_HANDLER_FINAL ) || ( $wie & PHP_OUTPUT_HANDLER_CLEAN ) || false === $ende || '' === $pfad || ! dcw_zl_gezeigt() || ! dcw_zl_mensch() ) {
		return $text;
	}
	$zettel = dcw_zl_zettel( $pfad, dcw_zl_herkunft(), dcw_zl_titel( dcw_zl_titel_suchen( $text ) ) );
	$skript = '<script>(()=>{const z=()=>fetch(' . wp_json_encode( dcw_zl_zu_hause()['weg'] . '?dcw_zaehler', JSON_UNESCAPED_SLASHES ) . ',{method:"POST",credentials:"omit",keepalive:true,body:"' . $zettel . '"}).catch(()=>{});document.prerendering?document.addEventListener("prerenderingchange",z,{once:true}):z()})()</script>';
	return substr( $text, 0, $ende ) . $skript . substr( $text, $ende );
}

/** Was das Skript zurückschickt: Tag, Seite, Herkunft und Titel, mit Prüfsumme. So lassen sich keine erfundenen Seiten eintragen. */
function dcw_zl_zettel( $pfad, $herkunft, $titel ) {
	$daten = rtrim( strtr( base64_encode( wp_json_encode( array( wp_date( 'Y-m-d' ), $pfad, $herkunft, $titel ) ) ), '+/', '-_' ), '=' );
	return $daten . '.' . dcw_zl_siegel( $daten );
}
function dcw_zl_siegel( $daten ) {
	return substr( hash_hmac( 'sha256', $daten, 'dcw-zaehler|' . dcw_zl_einstellungen()['schluessel'] ), 0, 32 );
}
function dcw_zl_nachtragen( $zettel ) {
	$teile = explode( '.', $zettel );
	if ( 2 !== count( $teile ) || ! hash_equals( dcw_zl_siegel( $teile[0] ), $teile[1] ) ) {
		return false;
	}
	$d = json_decode( (string) base64_decode( strtr( $teile[0], '-_', '+/' ) ), true );
	if ( ! is_array( $d ) || 4 !== count( $d ) || ! in_array( $d[0], array( wp_date( 'Y-m-d' ), wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) ), true ) ) {
		return false;
	}
	dcw_zl_eintragen( $d[1], $d[2], $d[3] );
	return true;
}

/* ---------------------------------------------------------------------------
 * Was für ein Aufruf ist das?
 * ------------------------------------------------------------------------- */

/** Eine Angabe, die der Browser von sich aus mitschickt. Sie wird nur verglichen, nie gespeichert. */
function dcw_zl_kopf( $name ) {
	return isset( $_SERVER[ $name ] ) && is_string( $_SERVER[ $name ] ) ? wp_unslash( $_SERVER[ $name ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

/** Wer nicht verfolgt werden will, wird auch nicht gezählt. Das ist zugleich der Widerspruch nach Art. 21 DSGVO. */
function dcw_zl_will_nicht() {
	return '1' === dcw_zl_kopf( 'HTTP_SEC_GPC' ) || '1' === dcw_zl_kopf( 'HTTP_DNT' );
}

/** Wer hier schreibt und prüft, soll die Zahlen nicht verfälschen. Ob das Cookie noch gilt, ist egal. */
function dcw_zl_angemeldet() {
	return (bool) preg_grep( '/^wordpress_logged_in_/', array_map( 'strval', array_keys( $_COOKIE ) ) );
}

function dcw_zl_auf_vorrat() {
	return (bool) preg_match( '/prefetch|prerender|preview/i', dcw_zl_kopf( 'HTTP_SEC_PURPOSE' ) . ' ' . dcw_zl_kopf( 'HTTP_PURPOSE' ) . ' ' . dcw_zl_kopf( 'HTTP_X_PURPOSE' ) . ' ' . dcw_zl_kopf( 'HTTP_X_MOZ' ) );
}

/** Sitzt da ein Mensch? Sicher ist das nie, aber das meiste fällt hier durch. */
function dcw_zl_mensch() {
	$wer = dcw_zl_kopf( 'HTTP_USER_AGENT' );
	if ( ! str_starts_with( $wer, 'Mozilla/5.0 (' ) || preg_match( DCW_ZL_PROGRAMME, $wer ) ) {
		return false;
	}
	$ziel = dcw_zl_kopf( 'HTTP_SEC_FETCH_DEST' );
	if ( '' !== $ziel ) {
		return 'document' === $ziel;
	}
	// Safari schickt das erst seit 16.4, Firefox seit 90. Ältere gelten nur, wenn auch der Rest nach Browser aussieht.
	if ( '' === dcw_zl_kopf( 'HTTP_ACCEPT_LANGUAGE' ) || ! str_contains( dcw_zl_kopf( 'HTTP_ACCEPT' ), 'text/html' ) ) {
		return false;
	}
	if ( preg_match( '/(?:iPhone|iPad|iPod).* OS (\d+)_(\d+)|Macintosh.* Version\/(\d+)\.(\d+).* Safari\//', $wer, $v, PREG_UNMATCHED_AS_NULL ) ) {
		return (int) ( $v[1] ?? $v[3] ) * 100 + (int) ( $v[2] ?? $v[4] ) < 1604;
	}
	return preg_match( '/Firefox\/(\d+)/', $wer, $v ) && (int) $v[1] < 90;
}

/** Ging gerade eine vollständige, öffentliche Seite raus? Frisch gebaut oder aus dem Speicher. */
function dcw_zl_gezeigt() {
	$kopf = headers_list();
	if ( 200 !== http_response_code() || ! preg_grep( '#^content-type: text/html#i', $kopf ) ) {
		return false;
	}
	if ( ! did_action( 'wp' ) ) {
		return (bool) preg_grep( '/^x-fohlendaten: speicher/i', $kopf );
	}
	return ! is_404() && ! is_search() && ! is_preview() && ! is_feed() && ! is_embed() && ! is_robots() && ( ! is_singular() || 'publish' === get_post_status( get_queried_object_id() ) );
}

/** Rechnername ohne www und Weg der Startseite. */
function dcw_zl_zu_hause() {
	$u = wp_parse_url( home_url( '/' ) );
	return array( 'host' => preg_replace( '/^www\./', '', strtolower( $u['host'] ?? '' ) ), 'weg' => $u['path'] ?? '/' );
}

/** Die Adresse der Seite ohne alles hinter dem Fragezeichen. Leer, wenn sie nicht nach einer von unseren aussieht. */
function dcw_zl_pfad() {
	$pfad = strtolower( (string) strtok( dcw_zl_kopf( 'REQUEST_URI' ), '?' ) );
	return strlen( $pfad ) <= 190 && preg_match( '#^/[a-z0-9/_.%-]*$#', $pfad ) ? $pfad : '';
}

function dcw_zl_titel_suchen( $text ) {
	return preg_match( '#<title>(.*?)</title>#is', $text, $t ) ? $t[1] : '';
}

/** Ohne den Namen des Blogs am Ende. */
function dcw_zl_titel( $titel ) {
	$titel = trim( html_entity_decode( wp_strip_all_tags( $titel ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$blog  = preg_quote( trim( html_entity_decode( (string) get_option( 'blogname' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ), '/' );
	return mb_substr( '' === $blog ? $titel : (string) preg_replace( "/\s+[–—|·-]\s+$blog$/u", '', $titel ), 0, 190 );
}

/* ---------------------------------------------------------------------------
 * Woher kam der Besuch?
 * ------------------------------------------------------------------------- */

/** Null: von einer eigenen Seite, also kein neuer Besuch. Leer: direkt. Sonst der Name des Dienstes oder die fremde Website. */
function dcw_zl_herkunft() {
	$von  = wp_parse_url( dcw_zl_kopf( 'HTTP_REFERER' ), PHP_URL_HOST );
	$host = preg_replace( '/^(?:www|m)\./', '', strtolower( is_string( $von ) ? $von : '' ) );
	if ( 'same-origin' === dcw_zl_kopf( 'HTTP_SEC_FETCH_SITE' ) || $host === dcw_zl_zu_hause()['host'] ) {
		return null;
	}
	// phpcs:disable WordPress.Security.NonceVerification -- hier wird nur verglichen
	$utm = isset( $_GET['utm_source'] ) && is_string( $_GET['utm_source'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['utm_source'] ) ) ) : '';
	if ( '' !== $utm && '' !== dcw_zl_dienst( $utm ) ) {
		return dcw_zl_dienst( $utm );
	}
	if ( '' !== $host ) {
		$dienst = dcw_zl_dienst( $host );
		return '' !== $dienst ? $dienst : ( preg_match( '/^(?=.{4,100}$)[a-z0-9-]+(?:\.[a-z0-9-]+)*\.[a-z][a-z0-9-]+$/', $host ) ? $host : 'Andere Websites' );
	}
	// Apps verraten oft nicht, woher jemand kommt, hängen aber etwas an den Link. Gemerkt wird nur der Name der App.
	if ( isset( $_GET['igsh'] ) || isset( $_GET['igshid'] ) ) {
		return 'Instagram';
	}
	return isset( $_GET['fbclid'] ) ? 'Facebook oder Instagram' : '';
	// phpcs:enable
}

/** Name zu einer Adresse wie „l.instagram.com“, zur App „com.instagram.android“ oder zum Kürzel „instagram“. */
function dcw_zl_dienst( $wer ) {
	static $liste = array(
		'E-Mail'      => '^(?:e|web)?mail\.|^outlook\.|^deref-|^com\.google\.android\.gm$',
		'Newsletter'  => '^newsletter$',
		'Google News' => '^news\.google\.|^com\.google\.android\.apps\.magazines$',
		'Gemini'      => '^gemini\.google\.',
		'Google'      => '(?:^|\.)google(?:\.|$)',
		'Bing'        => '(?:^|\.)bing(?:\.com)?$',
		'DuckDuckGo'  => '(?:^|\.)duckduckgo(?:\.|$)',
		'Ecosia'      => '(?:^|\.)ecosia(?:\.|$)',
		'Yahoo'       => '(?:^|\.)yahoo(?:\.|$)',
		'Startpage'   => '(?:^|\.)startpage(?:\.|$)',
		'Brave'       => '^search\.brave\.com$',
		'Instagram'   => '(?:^|\.)instagram(?:\.|$)|^ig$',
		'Facebook'    => '(?:^|\.)facebook(?:\.|$)|^fb(?:\.com|\.me)?$',
		'Threads'     => '(?:^|\.)threads(?:\.net|\.com)?$',
		'WhatsApp'    => '(?:^|\.)whatsapp(?:\.|$)|^wa\.me$',
		'X'           => '^t\.co$|(?:^|\.)x\.com$|^x$|(?:^|\.)twitter(?:\.|$)',
		'Bluesky'     => '(?:^|\.)bsky\.app$|^bluesky$',
		'Reddit'      => '(?:^|\.)reddit(?:\.|$)',
		'YouTube'     => '(?:^|\.)youtube(?:\.|$)|^youtu\.be$',
		'TikTok'      => '(?:^|\.)tiktok(?:\.|$)',
		'Telegram'    => '(?:^|\.)telegram(?:\.|$)|^t\.me$',
		'ChatGPT'     => '(?:^|\.)chatgpt\.com$|^chat\.openai\.com$',
		'Perplexity'  => '(?:^|\.)perplexity(?:\.ai)?$',
		'Claude'      => '^claude\.ai$',
		'Copilot'     => '^copilot\.(?:microsoft|cloud\.microsoft)',
	);
	foreach ( $liste as $name => $muster ) {
		if ( preg_match( "/$muster/", $wer ) ) {
			return $name;
		}
	}
	return '';
}

/* ---------------------------------------------------------------------------
 * Eintragen
 * ------------------------------------------------------------------------- */

function dcw_zl_eintragen( $pfad, $herkunft, $titel ) {
	global $wpdb;
	dcw_zl_plus( 's', $pfad, $titel );
	if ( null === $herkunft ) {
		return;
	}
	if ( str_contains( $herkunft, '.' ) ) {
		$t    = dcw_zl_tabelle();
		$tag  = wp_date( 'Y-m-d' );
		$viel = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE tag = %s AND art = 'h'", $tag ) ) >= DCW_ZL_FREMDE; // phpcs:ignore WordPress.DB
		if ( $viel && ! $wpdb->get_var( $wpdb->prepare( "SELECT zahl FROM $t WHERE tag = %s AND art = 'h' AND wert = %s", $tag, $herkunft ) ) ) { // phpcs:ignore WordPress.DB
			$herkunft = 'Andere Websites';
		}
	}
	dcw_zl_plus( 'h', $herkunft );
}

/** Eins dazu. Geht etwas schief, fehlt ein Aufruf in der Übersicht, mehr nicht. */
function dcw_zl_plus( $art, $wert, $titel = '' ) {
	global $wpdb;
	$t   = dcw_zl_tabelle();
	$alt = $wpdb->suppress_errors( true );
	$wpdb->query( $wpdb->prepare( "INSERT INTO $t (tag, art, wert, titel, zahl) VALUES (%s, %s, %s, %s, 1) ON DUPLICATE KEY UPDATE zahl = zahl + 1, titel = IF( %s = '', titel, %s )", wp_date( 'Y-m-d' ), $art, $wert, $titel, $titel, $titel ) ); // phpcs:ignore WordPress.DB
	$wpdb->suppress_errors( $alt );
}
