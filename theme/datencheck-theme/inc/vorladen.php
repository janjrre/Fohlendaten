<?php
/**
 * Was viele Stellen einer Seite einzeln nachschlagen, kommt hier mit einer Abfrage. Allein das Menü fragt sonst sechzigmal nach einer Seite.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Die Seite mit diesem Kurznamen oder null, wie get_page_by_path(). Alle Seiten kommen auf einmal aus der Datenbank.
 */
function dct_seite( $kurz ) {
	static $da = array(), $stand = null;
	$neu = wp_cache_get_last_changed( 'posts' );
	if ( $stand !== $neu ) {
		$da    = array();
		$stand = $neu;
		$rang  = array( 'publish' => 2, 'draft' => 0, 'pending' => 0 );
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'future', 'private', 'draft', 'pending' ), 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) ) as $s ) {
			$r = $rang[ $s->post_status ] ?? 1;
			if ( ! $s->post_parent && $r > ( $da[ $s->post_name ][1] ?? -1 ) ) {
				$da[ $s->post_name ] = array( $s->ID, $r );
			}
		}
	}
	return isset( $da[ $kurz ] ) ? get_post( $da[ $kurz ][0] ) : null;
}

/** Die Rubrik mit diesem Kurznamen oder false, wie get_category_by_slug(). */
function dct_kategorie( $kurz ) {
	static $da = array(), $stand = null;
	$neu = wp_cache_get_last_changed( 'terms' );
	if ( $stand !== $neu ) {
		$stand = $neu;
		$da    = array_column( get_categories( array( 'hide_empty' => false ) ), null, 'slug' );
	}
	return $da[ $kurz ] ?? false;
}

/** Holt die Fotos dieser Beiträge oder Seiten aus der Mediathek, alle zusammen. */
function dct_fotos_vorladen( $beitraege ) {
	$ids = array();
	foreach ( array_filter( (array) $beitraege, fn( $p ) => $p instanceof WP_Post ) as $p ) {
		foreach ( array( 'foto', 'foto_2', 'foto_3', 'vergleich', 'kapitel' ) as $feld ) {
			$ids = array_merge( $ids, preg_split( '/\s*[|\r\n]\s*/', trim( (string) get_post_meta( $p->ID, 'fd_' . $feld, true ) ) ) ?: array() );
		}
	}
	$ids = array_unique( array_map( 'intval', array_filter( $ids, 'ctype_digit' ) ) );
	if ( $ids ) {
		_prime_post_caches( $ids, false, true );
	}
}
add_action( 'wp', fn() => dct_fotos_vorladen( $GLOBALS['wp_query']->posts ?? array() ) );

/** Der Kalendertag in Gladbach als Zahl wie 19711020. Wie wp_date( 'Ymd' ), nur schneller, denn manche Seiten brauchen ihn tausendmal. */
function dct_tag( $zeit = null ) {
	static $zone = null, $da = array();
	$zeit ??= time();
	if ( ! is_numeric( $zeit ) ) {
		return 0;
	}
	$zone ??= wp_timezone();
	return $da[ $zeit ] ??= (int) ( new DateTimeImmutable( '@' . $zeit ) )->setTimezone( $zone )->format( 'Ymd' );
}

/** Derselbe Tag als „1971-10-20“, wie wp_date( 'Y-m-d' ). */
function dct_tag_iso( $zeit = null ) {
	return preg_replace( '/^(\d{4})(\d\d)(\d\d)$/', '$1-$2-$3', (string) dct_tag( $zeit ) );
}

/** Die Spielzettel, die die Seite in dieser Saison selbst festgehalten hat. Ob es welche gibt, klärt eine Abfrage für alle Jahre. */
function dct_zettel_eigene( $jahr ) {
	static $gefragt = false;
	if ( ! $gefragt ) {
		$gefragt = true;
		wp_prime_option_caches( array_map( fn( $j ) => 'dct_zettel_' . $j, range( 1949, intdiv( dct_tag(), 10000 ) ) ) );
	}
	$z = get_option( 'dct_zettel_' . (int) $jahr );
	return is_array( $z ) ? $z : array();
}
