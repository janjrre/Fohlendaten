<?php
defined( 'ABSPATH' ) || exit;

/**
 * Hinweisseite bis zum Start, HTTPS-Weiterleitung und Schalter gegen fremde Server.
 *
 * Solange die Hinweisseite an ist, sehen nicht angemeldete Besucher nur einen kurzen Text.
 * Erreichbar bleiben: Impressum und Datenschutz (sobald veröffentlicht), die Anmeldung,
 * die Schnittstellen (REST, MCP), Vorschaulinks, alle, die den geheimen Link benutzt haben,
 * und Gäste mit einem Zugang (inc/gaeste.php), soweit er reicht.
 * Einstellungen → Hinweisseite. Beim Start dort ausschalten.
 */

function dcw_st_einstellungen() {
	$d = get_option( 'dcw_start', array() );
	return wp_parse_args( is_array( $d ) ? $d : array(), array(
		'an'         => '0',
		'text'       => 'Fohlendaten startet am 6. Januar 2027 um 18 Uhr.',
		'schluessel' => '',
	) );
}

function dcw_st_cookie_wert( $schluessel ) {
	return hash_hmac( 'sha256', 'dcw-start|' . $schluessel, wp_salt() );
}

/** Darf diese Anfrage die richtige Seite sehen? Entscheidend ist, was WordPress wirklich geladen hat. */
function dcw_st_durchlassen( $d ) {
	global $wp, $wp_query;
	if ( is_user_logged_in() ) {
		return true;
	}
	if ( $d['schluessel'] !== '' && isset( $_COOKIE['dcw_start'] ) && is_string( $_COOKIE['dcw_start'] ) && hash_equals( dcw_st_cookie_wert( $d['schluessel'] ), wp_unslash( $_COOKIE['dcw_start'] ) ) ) {
		return true;
	}
	if ( dcw_ga_durchlassen() ) {
		return true;
	}
	if ( get_query_var( 'sitemap' ) || get_query_var( 'sitemap-stylesheet' ) || is_feed() || is_embed() ) {
		return false;
	}
	if ( is_robots() || is_favicon() ) {
		return true;
	}
	// phpcs:disable WordPress.Security.NonceVerification
	// Adressen der MCP-Plugins, aber nur ohne Angaben, mit denen WordPress Inhalte lädt.
	$pfad = '/' . strtolower( (string) $wp->request );
	if ( preg_match( '#^/(\.well-known|oauth|mcp|easy-mcp)(/|$|-)#', $pfad ) && ! array_intersect_key( $_GET + $_POST, array_flip( $wp->public_query_vars ) ) ) {
		return true;
	}
	$id = (int) get_queried_object_id();
	if ( ! is_singular() || ! $id || empty( $wp_query->post ) || (int) $wp_query->post->ID !== $id ) {
		return false;
	}
	// Vorschaulinks: Einen Entwurf lädt WordPress nur, wenn das MCP-Plugin den Schlüssel geprüft hat.
	if ( ( isset( $_GET['easy_mcp_ai_preview'] ) || isset( $_GET['mosmcp_preview'] ) ) && get_post_status( $id ) !== 'publish' ) {
		return true;
	}
	// phpcs:enable
	return in_array( $id, dcw_st_pflichtseiten(), true );
}

/** Impressum und Datenschutz, sofern veröffentlicht: Name => ID. */
function dcw_st_pflichtseiten() {
	$ids = array();
	foreach ( array( 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz' ) as $slug => $name ) {
		$seite = get_page_by_path( $slug );
		if ( $seite && $seite->post_status === 'publish' ) {
			$ids[ $name ] = (int) $seite->ID;
		}
	}
	return $ids;
}

/** Auch über die offene REST-Schnittstelle keine Inhalte verraten. MCP und Anmeldung bleiben offen. */
add_filter( 'rest_request_before_callbacks', function ( $antwort, $handler, $anfrage ) {
	if ( is_wp_error( $antwort ) || is_user_logged_in() || empty( dcw_st_einstellungen()['an'] ) ) {
		return $antwort;
	}
	if ( preg_match( '#^/(wp/v2|oembed|wp-block-editor)(/|$)#i', $anfrage->get_route() ) ) {
		return new WP_Error( 'dcw_noch_nicht', 'Die Website startet erst noch.', array( 'status' => 401 ) );
	}
	return $antwort;
}, 9, 3 );

add_action( 'template_redirect', function () {
	$d = dcw_st_einstellungen();
	if ( empty( $d['an'] ) ) {
		return;
	}
	// Solange die Hinweisseite an ist, darf kein Zwischenspeicher eine Fassung an andere ausliefern.
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();

	$gegeben = isset( $_GET['fd_vorschau'] ) && is_string( $_GET['fd_vorschau'] ) ? sanitize_text_field( wp_unslash( $_GET['fd_vorschau'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $gegeben !== '' && $d['schluessel'] !== '' && hash_equals( $d['schluessel'], $gegeben ) ) {
		setcookie( 'dcw_start', dcw_st_cookie_wert( $d['schluessel'] ), array( 'expires' => time() + 14 * DAY_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		return;
	}
	if ( dcw_st_durchlassen( $d ) ) {
		return;
	}
	dcw_st_ausgeben( $d['text'] );
	exit;
}, 0 );

function dcw_st_ausgeben( $text ) {
	status_header( 503 );
	header( 'Retry-After: 86400' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Content-Type: text/html; charset=UTF-8' );
	$links = array();
	foreach ( dcw_st_pflichtseiten() as $name => $id ) {
		$links[] = '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $name ) . '</a>';
	}
	?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
<style>
body{margin:0;min-height:100vh;display:flex;flex-direction:column;justify-content:center;padding:2rem;box-sizing:border-box;background:#fff;color:#111;font:1.25rem/1.5 system-ui,sans-serif}
h1{font-size:clamp(1.75rem,6vw,3rem);line-height:1.15;margin:0;max-width:18em}
p{margin:1.5rem 0 0;font-size:1rem}
a{color:inherit;margin-right:1.25rem}
</style>
</head>
<body>
<main>
<h1><?php echo esc_html( $text ); ?></h1>
<?php echo $links ? '<p>' . implode( ' ', $links ) . '</p>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- oben maskiert ?>
</main>
</body>
</html>
	<?php
}

add_action( 'admin_menu', function () {
	add_options_page( 'Hinweisseite', 'Hinweisseite', 'manage_options', 'dcw-start', 'dcw_st_seite' );
} );
add_action( 'admin_init', function () {
	register_setting( 'dcw_start', 'dcw_start', array(
		'type'              => 'array',
		'sanitize_callback' => 'dcw_st_bereinigen',
		'default'           => array(),
	) );
} );
function dcw_st_bereinigen( $w ) {
	$w   = is_array( $w ) ? $w : array();
	$alt = dcw_st_einstellungen();
	$key = preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $w['schluessel'] ?? '' ) );
	return array(
		'an'         => empty( $w['an'] ) ? '0' : '1',
		'text'       => sanitize_text_field( $w['text'] ?? $alt['text'] ),
		'schluessel' => $key !== '' ? $key : ( $alt['schluessel'] !== '' ? $alt['schluessel'] : wp_generate_password( 24, false, false ) ),
	);
}
function dcw_st_seite() {
	$d = dcw_st_einstellungen();
	?>
	<div class="wrap">
		<h1>Hinweisseite</h1>
		<p>Solange die Hinweisseite an ist, sehen Besucher nur den Text unten. Du siehst angemeldet immer die richtige Seite.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'dcw_start' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>Hinweisseite</th>
					<td><label><input type="checkbox" name="dcw_start[an]" value="1" <?php checked( ! empty( $d['an'] ) ); ?>> Website für Besucher verbergen</label></td></tr>
				<tr><th><label for="dcw-st-text">Text</label></th>
					<td><input id="dcw-st-text" class="large-text" name="dcw_start[text]" value="<?php echo esc_attr( $d['text'] ); ?>"></td></tr>
			</table>
			<?php submit_button( 'Speichern' ); ?>
		</form>
		<?php if ( $d['schluessel'] !== '' ) : ?>
			<h2>Dauerhafter Vorschaulink</h2>
			<p><code><?php echo esc_html( add_query_arg( 'fd_vorschau', $d['schluessel'], home_url( '/' ) ) ); ?></code></p>
			<p>Er zeigt die ganze Website mit allen Entwürfen und läuft nicht ab, solange die Hinweisseite an ist. Zum Weitergeben ist ein <a href="<?php echo esc_url( admin_url( 'admin.php?page=dcw-gaeste' ) ); ?>">Gastzugang</a> besser: Er endet von selbst und gilt auf Wunsch nur für einzelne Beiträge.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'dcw_st_neu' ); ?>
				<input type="hidden" name="action" value="dcw_st_neu">
				<p><button class="button">Neuen Vorschaulink erzeugen</button> Der bisherige Link funktioniert dann nicht mehr, auch nicht für Leute, die ihn schon geöffnet haben.</p>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'admin_post_dcw_st_neu', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dcw_st_neu' );
	update_option( 'dcw_start', array( 'schluessel' => wp_generate_password( 24, false, false ) ) + dcw_st_einstellungen() );
	wp_safe_redirect( admin_url( 'options-general.php?page=dcw-start&settings-updated=true' ) );
	exit;
} );
add_action( 'admin_notices', function () {
	if ( current_user_can( 'manage_options' ) && ! empty( dcw_st_einstellungen()['an'] ) ) {
		echo '<div class="notice notice-info"><p><strong>Die Website ist für Besucher noch verborgen.</strong> <a href="' . esc_url( admin_url( 'options-general.php?page=dcw-start' ) ) . '">Hinweisseite ausschalten</a></p></div>';
	}
} );

/* ---------------------------------------------------------------------------
 * Aufrufe über http:// auf https:// umleiten, sonst wäre die Seite auch
 * unverschlüsselt erreichbar. Nur wenn die Adresse der Website selbst https ist.
 * ------------------------------------------------------------------------- */
add_action( 'init', function () {
	if ( is_ssl() || wp_doing_cron() || wp_parse_url( home_url(), PHP_URL_SCHEME ) !== 'https' || ( defined( 'WP_CLI' ) && WP_CLI ) || headers_sent() ) {
		return;
	}
	$methode = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! in_array( $methode, array( 'GET', 'HEAD' ), true ) || strtolower( (string) ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) ) === 'https' ) {
		return;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	nocache_headers();
	wp_safe_redirect( 'https://' . wp_parse_url( home_url(), PHP_URL_HOST ) . '/' . ltrim( $uri, '/' ), 301 );
	exit;
}, 1 );

/* ---------------------------------------------------------------------------
 * Nichts von fremden Servern: keine Avatare von gravatar.com, keine Emoji-Bilder von s.w.org.
 * Steht im Plugin, damit es unabhängig vom Theme gilt (Datenschutzerklärung).
 * ------------------------------------------------------------------------- */
add_filter( 'pre_option_show_avatars', function () {
	return '0';
} );
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'embed_head', 'print_emoji_detection_script' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );
add_action( 'admin_init', function () {
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
} );
