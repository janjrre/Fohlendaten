<?php
/**
 * Vorschau vor dem Start: Solange die Hinweisseite an ist, zeigt der geheime Vorschaulink aus
 * Einstellungen → Hinweisseite auch Entwürfe und geplante Beiträge, damit man die Seite so
 * durchblättern kann, wie sie später aussieht. Alle anderen sehen weiter nur den Hinweis.
 * Wird die Hinweisseite ausgeschaltet, ist auch diese Vorschau aus.
 */
defined( 'ABSPATH' ) || exit;

function dct_vorschau() {
	static $an = null;
	if ( $an !== null ) {
		return $an;
	}
	$an = false;
	if ( is_admin() || ! function_exists( 'dcw_st_einstellungen' ) || ! function_exists( 'dcw_st_cookie_wert' ) ) {
		return $an;
	}
	$d = dcw_st_einstellungen();
	if ( empty( $d['an'] ) || $d['schluessel'] === '' ) {
		return $an;
	}
	$cookie = isset( $_COOKIE['dcw_start'] ) && is_string( $_COOKIE['dcw_start'] ) ? wp_unslash( $_COOKIE['dcw_start'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- nur verglichen
	$link   = isset( $_GET['fd_vorschau'] ) && is_string( $_GET['fd_vorschau'] ) ? wp_unslash( $_GET['fd_vorschau'] ) : ''; // phpcs:ignore
	$an     = ( $cookie !== '' && hash_equals( dcw_st_cookie_wert( $d['schluessel'] ), $cookie ) ) || ( $link !== '' && hash_equals( $d['schluessel'], $link ) );
	return $an;
}

/**
 * Besucher vor dem Start: Offen sind nur Impressum und Datenschutz, alles andere führt zur Hinweisseite.
 * Kopf und Fuß lassen dann weg, was es noch nicht gibt.
 */
function dct_geschlossen() {
	return function_exists( 'dcw_st_einstellungen' ) && ! empty( dcw_st_einstellungen()['an'] ) && ! is_user_logged_in() && ! dct_vorschau();
}

/**
 * Gibt es in der Rubrik etwas zu lesen? Die Zahl an der Rubrik zählt nur veröffentlichte Beiträge.
 */
function dct_rubrik_voll( $kat ) {
	if ( ! $kat ) {
		return false;
	}
	return $kat->count > 0 || ( dct_vorschau() && dct_beitraege( array( 'numberposts' => 1, 'category_name' => $kat->slug ) ) );
}

// Erst hier einhängen: Die Schnittstellen (REST, MCP) sind an dieser Stelle schon abgebogen.
add_action( 'parse_request', function () {
	if ( ! dct_vorschau() ) {
		return;
	}
	$bald = array( 'draft', 'future' );

	// Entwürfe gelten beim Anzeigen als veröffentlicht. In der Datenbank ändert sich nichts.
	add_filter( 'get_post_status', function ( $status, $post ) use ( $bald ) {
		return in_array( $status, $bald, true ) && in_array( $post->post_type, array( 'post', 'page' ), true ) && $post->post_name !== '' ? 'publish' : $status;
	}, 10, 2 );
	add_action( 'pre_get_posts', function ( $q ) use ( $bald ) {
		$typ = $q->get( 'post_type' );
		if ( ! $q->is_singular() && ( ! $typ || in_array( $typ, array( 'post', 'page', 'any' ), true ) ) && in_array( $q->get( 'post_status' ), array( '', 'publish' ), true ) ) {
			$q->set( 'post_status', array_merge( array( 'publish' ), $bald ) );
		}
	} );
	// Erst das Veröffentlichte, dann der Rest in der Reihenfolge, in der er angelegt wurde.
	add_filter( 'posts_orderby', function ( $sql, $q ) {
		global $wpdb;
		return $q->is_singular() || $q->is_search() || $q->get( 'orderby' ) === 'post__in' ? $sql : "($wpdb->posts.post_status = 'publish') DESC, IF($wpdb->posts.post_status = 'publish', 0, $wpdb->posts.ID) ASC" . ( $sql ? ", $sql" : '' );
	}, 10, 2 );
	add_filter( 'body_class', fn( $k ) => array_merge( $k, array( 'ist-vorschau' ) ) );
}, 99 );
