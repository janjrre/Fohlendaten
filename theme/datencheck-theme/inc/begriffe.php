<?php
/**
 * Fachbegriffe: Die Seite „Begriffe“ erklärt sie, in den Beiträgen lassen sie sich antippen.
 *
 * Es gibt nur eine Quelle, die Seite selbst: Jeder Absatz, der mit einem fetten Begriff anfängt, ist ein Eintrag.
 * Wer dort etwas ändert, ändert damit auch die Erklärungen in den Beiträgen.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Absatz aus der Seite als Eintrag: array( id, name, suchwörter, html ) oder null.
 */
function dct_begriff( $absatz ) {
	if ( ! preg_match( '#^\s*<strong>(.+?)</strong>(.*)$#s', $absatz, $t ) ) {
		return null;
	}
	$name  = trim( wp_strip_all_tags( $t[1] ) );
	$worte = preg_split( '/ und /u', trim( preg_replace( '/\s*\(.*?\)/u', '', $name ) ) );
	// Kürzel stehen in Klammern: „Expected Goals (xG)“ oder „… der Gegner</strong> (oft xGA)“.
	if ( preg_match( '/\((?:oft |kurz )?([\pL\d]{2,6})\)/u', $name . ' ' . mb_substr( ltrim( $t[2] ), 0, 14 ), $k ) ) {
		array_unshift( $worte, $k[1] );
	}
	return array( 'id' => 'b-' . sanitize_title( $worte[0] ), 'name' => $name, 'worte' => $worte, 'html' => $absatz );
}

/**
 * Alle Einträge der veröffentlichten Seite „Begriffe“.
 */
function dct_begriffe() {
	static $liste = null;
	if ( $liste !== null ) {
		return $liste;
	}
	$liste = array();
	$seite = get_page_by_path( 'begriffe' );
	if ( $seite && 'publish' === get_post_status( $seite ) && preg_match_all( '#<p[^>]*>(.*?)</p>#s', $seite->post_content, $t ) ) {
		$liste = array_values( array_filter( array_map( 'dct_begriff', $t[1] ) ) );
	}
	return $liste;
}

/**
 * Suchmuster für einen Begriff. Kürzel müssen genau stimmen, bei Wörtern sind Groß- und Kleinschreibung am Anfang
 * und die Endung frei: „Klärende Aktionen“ findet auch „klärenden Aktionen“, „Großchance“ auch „Großchancen“.
 */
function dct_begriff_muster( $wort ) {
	if ( preg_match( '/^\pL{0,2}\p{Lu}+$/u', $wort ) || mb_strlen( $wort ) < 5 ) {
		return preg_quote( $wort, '/' );
	}
	$teile = array_map( function ( $w ) {
		$a = mb_substr( $w, 0, 1 );
		return '[' . preg_quote( mb_strtoupper( $a ) . mb_strtolower( $a ), '/' ) . ']' . preg_quote( mb_substr( $w, 1 ), '/' ) . '[nrsm]?';
	}, explode( ' ', $wort ) );
	return implode( '\s+', $teile );
}

/**
 * Verlinkt in einem Beitrag das erste Vorkommen jedes Begriffs, nur in Absätzen und nie in einem Link.
 * Zurück kommt der Text, die benutzten Begriffe landen in $benutzt.
 */
function dct_begriffe_verlinken( $inhalt, &$benutzt ) {
	$offen = array();
	$url   = get_permalink( get_page_by_path( 'begriffe' ) );
	foreach ( dct_begriffe() as $b ) {
		foreach ( $b['worte'] as $w ) {
			$offen[] = array( mb_strlen( $w ), dct_begriff_muster( $w ), $b );
		}
	}
	usort( $offen, fn( $a, $b ) => $b[0] <=> $a[0] );
	return preg_replace_callback( '#(<!-- wp:paragraph[^>]*-->\s*<p[^>]*>)(.*?)(</p>)#s', function ( $t ) use ( &$benutzt, $offen, $url ) {
		$im_link = 0;
		$text    = '';
		foreach ( preg_split( '/(<[^>]+>|\[[^\]]+\])/', $t[2], -1, PREG_SPLIT_DELIM_CAPTURE ) as $stueck ) {
			if ( '' === $stueck || '<' === $stueck[0] || '[' === $stueck[0] ) {
				$im_link += str_starts_with( $stueck, '<a ' ) ? 1 : ( '</a>' === $stueck ? -1 : 0 );
				$text    .= $stueck;
				continue;
			}
			if ( ! $im_link ) {
				// Erst Platzhalter setzen, damit in einem Link nicht noch einmal gesucht wird.
				$links = array();
				foreach ( $offen as $o ) {
					if ( isset( $benutzt[ $o[2]['id'] ] ) ) {
						continue;
					}
					$stueck = preg_replace_callback( '/(?<![\pL\d-])' . $o[1] . '(?![\pL\d-])/u', function ( $m ) use ( &$links, &$benutzt, $o, $url ) {
						$benutzt[ $o[2]['id'] ] = $o[2];
						$links[]                = '<a class="begriff" href="' . esc_url( $url . '#' . $o[2]['id'] ) . '" data-begriff="' . esc_attr( $o[2]['id'] ) . '">' . $m[0] . '</a>';
						return "\x02" . ( count( $links ) - 1 ) . "\x03";
					}, $stueck, 1 );
				}
				$stueck = preg_replace_callback( "/\x02(\d+)\x03/", fn( $m ) => $links[ (int) $m[1] ], $stueck );
			}
			$text .= $stueck;
		}
		return $t[1] . $text . $t[3];
	}, $inhalt ) ?? $inhalt;
}

add_filter( 'the_content', function ( $inhalt ) {
	if ( ! in_the_loop() || ! is_main_query() ) {
		return $inhalt;
	}
	if ( is_page( 'begriffe' ) ) {
		return preg_replace_callback( '#<p>(\s*<strong>.*?)</p>#s', function ( $t ) {
			$b = dct_begriff( $t[1] );
			return $b ? '<p class="eintrag" id="' . esc_attr( $b['id'] ) . '">' . $t[1] . '</p>' : $t[0];
		}, $inhalt );
	}
	if ( ! is_singular( 'post' ) || dct_ist_kull( get_post() ) || ! dct_begriffe() ) {
		return $inhalt;
	}
	$benutzt = array();
	$inhalt  = dct_begriffe_verlinken( $inhalt, $benutzt );
	$GLOBALS['dct_begriffe_hier'] = $benutzt;
	return $inhalt;
}, 7 );
// Zu jedem Eintrag gehören die Zeichnung und alle Absätze bis zum nächsten Eintrag oder zur nächsten Überschrift.
add_filter( 'the_content', fn( $inhalt ) => is_page( 'begriffe' ) && in_the_loop() && is_main_query() ? implode( '', array_map( function ( $teil ) {
	if ( ! preg_match( '#^<p class="eintrag[^"]*" id="([^"]+)">#', $teil, $t ) ) {
		return $teil;
	}
	return '<div class="eintrag" id="' . esc_attr( $t[1] ) . '">' . dct_begriff_bild( $t[1] ) . '<div><p>' . substr( $teil, strlen( $t[0] ) ) . '</div></div>';
}, preg_split( '#(?=<h[2-4][ >]|<p class="eintrag)#', $inhalt ) ) ) : $inhalt, 12 );

/**
 * Die Erklärungen zu den verlinkten Begriffen. Ohne JavaScript führt der Link auf die Seite.
 */
function dct_begriff_karten() {
	$html = '';
	foreach ( $GLOBALS['dct_begriffe_hier'] ?? array() as $b ) {
		$html .= '<div class="begriff-karte" id="' . esc_attr( $b['id'] ) . '" popover hidden role="dialog" aria-label="' . esc_attr( $b['name'] ) . '" tabindex="-1">' . dct_begriff_bild( $b['id'] ) . '<p>' . wp_kses( $b['html'], array( 'strong' => array(), 'em' => array() ) ) . '</p>'
			. '<p class="begriff-karte__fuss"><a class="pfeil" href="' . esc_url( get_permalink( get_page_by_path( 'begriffe' ) ) ) . '">Alle Begriffe</a><button type="button">Schließen</button></p></div>';
	}
	return $html;
}
