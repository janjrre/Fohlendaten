<?php
defined( 'ABSPATH' ) || exit;

/**
 * Die festen Formate des Blogs (Kategorie-Slug => Name).
 */
function dcw_formate() {
	return array(
		'datencheck'     => 'Datencheck',
		'dossier'        => 'Dossier',
		'spiel-in-zahlen' => 'Spiel in Zahlen',
		'vorbericht'     => 'Vorbericht',
		'gegner'         => 'Gegner-Analyse',
		'kader'          => 'Kader-News',
		'meinung'        => 'Meinung',
	);
}

/**
 * Ist der Beitrag ein langes Format (Datencheck oder Dossier)?
 */
function dcw_ist_langformat( $post = null ) {
	$post = get_post( $post );
	return $post && has_category( array( 'datencheck', 'dossier' ), $post );
}

/**
 * Format-Label eines Beitrags (erste passende Format-Kategorie).
 */
function dcw_format_label( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	foreach ( dcw_formate() as $slug => $name ) {
		if ( has_category( $slug, $post ) ) {
			return $name;
		}
	}
	return '';
}

/**
 * Wortzahl ohne HTML und Block-Kommentare.
 */
function dcw_wortzahl( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 0;
	}
	$text = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	return count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
}

/**
 * Lesezeit in Minuten (220 Wörter pro Minute, mindestens 1).
 */
function dcw_lesezeit( $post = null ) {
	return max( 1, (int) ceil( dcw_wortzahl( $post ) / 220 ) );
}

/**
 * Kopfzeile eines Beitrags: Format, Datum, Lesezeit.
 */
function dcw_beitrag_meta( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$teile = array();
	$label = dcw_format_label( $post );
	if ( $label ) {
		$teile[] = '<span class="dcw-meta__format">' . esc_html( $label ) . '</span>';
	}
	$teile[] = '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'j. F Y', $post ) ) . '</time>';
	$teile[] = '<span>' . esc_html( sprintf( '%d Min. Lesezeit', dcw_lesezeit( $post ) ) ) . '</span>';
	return '<div class="dcw-meta">' . implode( '<span class="dcw-meta__trenner" aria-hidden="true">·</span>', $teile ) . '</div>';
}
add_shortcode( 'beitrag_meta', function () {
	return dcw_beitrag_meta();
} );
