<?php
/**
 * Der Name des Betreibers steht nur im Impressum und in der Datenschutzerklärung.
 * Überall sonst tritt der Blog als Autor auf, auch wenn im Profil ein Name eingetragen ist.
 */
defined( 'ABSPATH' ) || exit;

function dcw_nm_blog() {
	return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
}
function dcw_nm_oeffentlich() {
	return ! is_admin() && ! is_user_logged_in();
}

// Autorenzeile, Feeds und alles, was den angezeigten Namen eines Autors ausgibt.
add_filter( 'the_author', function ( $name ) {
	return is_admin() ? $name : dcw_nm_blog();
} );
foreach ( array( 'display_name', 'nickname', 'first_name', 'last_name', 'user_nicename' ) as $dcw_feld ) {
	add_filter( 'get_the_author_' . $dcw_feld, function ( $wert ) use ( $dcw_feld ) {
		if ( is_admin() ) {
			return $wert;
		}
		return in_array( $dcw_feld, array( 'first_name', 'last_name', 'user_nicename' ), true ) ? '' : dcw_nm_blog();
	} );
}
unset( $dcw_feld );
add_filter( 'oembed_response_data', function ( $daten ) {
	$daten['author_name'] = dcw_nm_blog();
	$daten['author_url']  = home_url( '/' );
	return $daten;
}, 20 );

// Autorenseiten gibt es nicht. Ihre Adresse würde den Namen enthalten.
add_filter( 'author_link', function ( $link ) {
	return is_admin() ? $link : home_url( '/' );
} );
add_action( 'template_redirect', function () {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

// Eigene Kommentare erscheinen unter dem Namen des Blogs.
function dcw_nm_eigener( $kommentar ) {
	$k = get_comment( $kommentar );
	return $k && $k->user_id && user_can( (int) $k->user_id, 'edit_posts' );
}
add_filter( 'get_comment_author', function ( $name, $id, $kommentar ) {
	return ! is_admin() && dcw_nm_eigener( $kommentar ) ? dcw_nm_blog() : $name;
}, 10, 3 );
add_filter( 'comment_class', function ( $klassen ) {
	return array_values( preg_grep( '/^comment-author-/', $klassen, PREG_GREP_INVERT ) );
} );
add_filter( 'rest_prepare_comment', function ( $antwort, $kommentar ) {
	if ( dcw_nm_oeffentlich() && dcw_nm_eigener( $kommentar ) ) {
		$daten                = $antwort->get_data();
		$daten['author_name'] = dcw_nm_blog();
		$antwort->set_data( $daten );
	}
	return $antwort;
}, 10, 2 );

// Impressum und Datenschutz sind auf jeder Seite verlinkt, müssen aber nicht über Suchmaschinen auffindbar sein.
function dcw_nm_rechtsseiten() {
	$ids = array();
	foreach ( array( 'impressum', 'datenschutz' ) as $slug ) {
		$seite = get_page_by_path( $slug );
		if ( $seite ) {
			$ids[] = (int) $seite->ID;
		}
	}
	return $ids;
}
add_filter( 'wp_robots', function ( $robots ) {
	$ids = is_page() ? dcw_nm_rechtsseiten() : array();
	if ( $ids && is_page( $ids ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $typ ) {
	if ( $typ === 'page' ) {
		$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), dcw_nm_rechtsseiten() );
	}
	return $args;
}, 10, 2 );
