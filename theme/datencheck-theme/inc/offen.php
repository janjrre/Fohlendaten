<?php
/**
 * Offene Stellen: „[NACH DEM SPIEL ERGÄNZEN: …]“ ist ein Merkzettel für den Entwurf. In der Vorschau ist er
 * markiert, Besucher, Suchmaschinen und Feeds bekommen ihn nie zu sehen, auch wenn ein Beitrag damit online geht.
 *
 * Als Merkzettel gilt nur eine eckige Klammer, die in Großbuchstaben beginnt und dort eins der Wörter aus DCT_OFFEN
 * enthält, oder eine, die mit einem Auftrag endet: „[Link am Tag der Bestätigung einsetzen]“.
 * „[…]“, „[1]“, „[SID]“ und „[UEFA-Cup-Finale]“ bleiben stehen.
 */
defined( 'ABSPATH' ) || exit;

const DCT_OFFEN = '\[(?:\s|<[^>]*>)*+(?:(?=[^\[\]]{0,400}(?<!\p{L})(?:ergänzen|eintragen|einfügen|einsetzen|nachtragen|aktualisieren|prüfen|klären)[.!?\s]*\])|(?=(?:<[^>]*>|[^\p{Ll}\[\]<>])*?(?<![\p{L}])(?:ERGÄNZEN|EINTRAGEN|EINFÜGEN|EINSETZEN|PRÜFEN|AKTUALISIEREN|KLÄREN|AUFSTELLUNG|KADER|NEWS|TIPP|TODO|PLATZHALTER|STAND|OFFEN|ANBIETER|VOR DE[MNR]|NACH DE[MNR])(?!\p{L})))';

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
	return trim( preg_replace( array( '#<(strong|em|b|i)>\s*</\1>#', '#<p[^>]*>\s*</p>#', '/ {2,}/', '/ (?=[.,;:!?])/', '/(?<=^|>|\. )\p{Lu}[^.:<>]{0,40}:\.\s*/u' ), array( '', '', ' ', '', '' ), $neu ) );
}

/**
 * Beiträge verweisen auch auf andere, die erst später erscheinen. Bis dahin fällt der Satz mit dem Link weg, damit niemand auf einer Fehlerseite landet.
 * Steht der Link nicht in einem Absatz, bleibt nur sein Text.
 */
function dct_ohne_kuenftige( $html ) {
	$offen = function ( $adresse ) {
		static $weiss = array();
		$adresse = html_entity_decode( $adresse, ENT_QUOTES, 'UTF-8' );
		$ort     = str_starts_with( $adresse, home_url( '/' ) ) ? substr( $adresse, strlen( home_url() ) ) : $adresse;
		if ( ! preg_match( '#^/([a-z0-9-]+)/?(?:\#.*)?$#', $ort, $m ) ) {
			return false;
		}
		if ( ! isset( $weiss[ $m[1] ] ) ) {
			$da              = get_page_by_path( $m[1], OBJECT, array( 'post', 'page' ) );
			$weiss[ $m[1] ] = $da && 'publish' !== $da->post_status;
		}
		return $weiss[ $m[1] ];
	};
	$hat   = fn( $teil ) => preg_match_all( '#<a\s[^>]*?href="([^"]+)"#', $teil, $m ) && array_filter( $m[1], $offen );
	if ( ! $hat( $html ) ) {
		return $html;
	}
	$html = preg_replace_callback( '#<p(\s[^>]*)?>(.*?)</p>\s*#s', function ( $m ) use ( $hat ) {
		if ( ! $hat( $m[2] ) ) {
			return $m[0];
		}
		$rest = array_filter( preg_split( '/(?<=[^\d\s.]{2}[.!?]|[.!?][“"])\s+(?=(?:<[^>]+>)*[\p{Lu}„])/u', $m[2] ), fn( $satz ) => ! $hat( $satz ) );
		return $rest ? '<p' . $m[1] . '>' . implode( ' ', $rest ) . "</p>\n" : '';
	}, $html );
	return preg_replace_callback( '#<a\s[^>]*?href="([^"]+)"[^>]*>(.*?)</a>#s', fn( $m ) => $offen( $m[1] ) ? $m[2] : $m[0], $html );
}

add_filter( 'the_content', fn( $inhalt ) => dct_vorschau() ? $inhalt : dct_ohne_kuenftige( $inhalt ), 13 );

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
