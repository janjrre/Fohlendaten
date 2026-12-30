<?php
/**
 * Offene Stellen: „[NACH DEM SPIEL ERGÄNZEN: …]“ ist ein Merkzettel für den Entwurf. In der Vorschau ist er
 * markiert, Besucher, Suchmaschinen und Feeds bekommen ihn nie zu sehen, auch wenn ein Beitrag damit online geht.
 *
 * Als Merkzettel gilt nur eine eckige Klammer, die in Großbuchstaben beginnt und dort eins der Wörter aus DCT_OFFEN
 * enthält. „[…]“, „[1]“, „[SID]“ und „[UEFA-Cup-Finale]“ bleiben stehen.
 */
defined( 'ABSPATH' ) || exit;

const DCT_OFFEN = '\[(?:\s|<[^>]*>)*+(?=(?:<[^>]*>|[^\p{Ll}\[\]<>])*?(?<![\p{L}])(?:ERGÄNZEN|EINTRAGEN|EINFÜGEN|EINSETZEN|PRÜFEN|AKTUALISIEREN|KLÄREN|AUFSTELLUNG|KADER|NEWS|TIPP|TODO|PLATZHALTER|STAND|OFFEN|ANBIETER|VOR DE[MNR]|NACH DE[MNR])(?!\p{L}))';

/**
 * Sucht die Merkzettel in einem Text und ruft für jeden $was( Merkzettel, ist es ein ganzer Absatz ) auf.
 * Reicht einer über zwei Absätze, gehören beide dazu. Fehlt die Klammer am Ende, reicht er bis zum Ende des Absatzes.
 */
function dct_offene_ersetzen( $text, $was ) {
	if ( ! preg_match( '#' . DCT_OFFEN . '#u', $text ) ) {
		return $text;
	}
	$text = preg_replace_callback( '#<p(?:\s[^>]*)?>\s*((?:<[^>]*>)*' . DCT_OFFEN . '(?:(?!</p>).)*\](?:</(?!p>)[^>]*>)*)\s*</p>#us', fn( $m ) => $was( $m[1], true ), $text ) ?? $text;
	$text = preg_replace_callback( '#' . DCT_OFFEN . '(?:[^\[\]]{0,3000}\]|(?:(?!</p>).)*)#us', fn( $m ) => $was( $m[0], false ), $text ) ?? $text;
	return $text;
}

/**
 * Derselbe Text ohne Merkzettel.
 */
function dct_ohne_offene( $text ) {
	$neu = dct_offene_ersetzen( (string) $text, fn() => '' );
	if ( $neu === $text ) {
		return $text;
	}
	$neu = str_contains( $neu, '<' ) && ! str_contains( $neu, '<!-- wp:' ) ? force_balance_tags( $neu ) : $neu;
	return trim( preg_replace( array( '#<(strong|em|b|i)>\s*</\1>#', '#<p[^>]*>\s*</p>#', '/ {2,}/', '/ (?=[.,;:!?])/' ), array( '', '', ' ', '' ), $neu ) );
}

/**
 * Darf dieser Besucher Merkzettel sehen?
 */
function dct_offene_zeigen( $post = null ) {
	$post = get_post( $post );
	return ! is_feed() && ( dct_vorschau() || ( $post && current_user_can( 'edit_post', $post->ID ) ) );
}

add_filter( 'the_content', function ( $inhalt ) {
	if ( ! str_contains( $inhalt, '[' ) ) {
		return $inhalt;
	}
	if ( ! dct_offene_zeigen() ) {
		return dct_ohne_offene( $inhalt );
	}
	return dct_offene_ersetzen( $inhalt, fn( $m, $absatz ) => $absatz ? '<p class="offen"><b>Noch offen</b> ' . strtr( $m, array( '[' => '&#91;' ) ) . '</p>' : ( str_contains( $m, '</p>' ) ? $m : '<mark class="offen">' . $m . '</mark>' ) );
}, 12 );

add_filter( 'get_the_excerpt', fn( $text, $post = null ) => dct_offene_zeigen( $post ) ? $text : dct_ohne_offene( $text ), 99, 2 );
add_filter( 'the_title', fn( $text, $id = 0 ) => is_admin() || ! str_contains( $text, '[' ) || dct_offene_zeigen( $id ) ? $text : dct_ohne_offene( $text ), 99, 2 );

// Angaben für Suchmaschinen und geteilte Links entstehen direkt aus dem Beitrag, deshalb wird er vorher bereinigt.
add_action( 'wp', function () {
	$p = is_singular() ? get_queried_object() : null;
	if ( $p instanceof WP_Post && ! dct_offene_zeigen( $p ) ) {
		foreach ( array( 'post_title', 'post_excerpt', 'post_content' ) as $teil ) {
			$p->$teil = dct_ohne_offene( $p->$teil );
		}
	}
} );
