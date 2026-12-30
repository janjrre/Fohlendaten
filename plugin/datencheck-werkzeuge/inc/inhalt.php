<?php
defined( 'ABSPATH' ) || exit;

/**
 * Inhaltsverzeichnis für Datenchecks und Dossiers.
 * Alle Zwischenüberschriften (h2) bekommen eine Sprungmarke. Ab drei Kapiteln
 * erscheint das Verzeichnis direkt nach dem Kurzfazit, sonst ganz oben.
 */
add_filter( 'the_content', 'dcw_inhaltsverzeichnis', 20 );
function dcw_inhaltsverzeichnis( $inhalt ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || ! dcw_ist_langformat() ) {
		return $inhalt;
	}

	$kapitel = array();
	$benutzt = array();
	$inhalt  = preg_replace_callback(
		'#<h2(\s[^>]*)?>(.*?)</h2>#is',
		function ( $m ) use ( &$kapitel, &$benutzt ) {
			$attribute = $m[1] ?? '';
			$text      = trim( wp_strip_all_tags( $m[2] ) );
			if ( $text === '' ) {
				return $m[0];
			}
			if ( preg_match( '#\sid=["\']([^"\']+)["\']#i', $attribute, $id ) ) {
				$anker = $id[1];
			} else {
				$basis = sanitize_title( $text );
				$anker = $basis !== '' ? $basis : 'kapitel';
				$n     = 2;
				while ( isset( $benutzt[ $anker ] ) ) {
					$anker = $basis . '-' . $n++;
				}
				$attribute .= ' id="' . esc_attr( $anker ) . '"';
			}
			$benutzt[ $anker ] = true;
			$kapitel[]         = array( $anker, $text );
			return '<h2' . $attribute . '>' . $m[2] . '</h2>';
		},
		$inhalt
	);

	if ( count( $kapitel ) < 3 ) {
		return $inhalt;
	}

	$liste = '';
	foreach ( $kapitel as $k ) {
		$liste .= '<li><a href="#' . esc_attr( $k[0] ) . '">' . esc_html( $k[1] ) . '</a></li>';
	}
	$toc = '<nav class="dcw-toc" aria-label="Inhaltsverzeichnis"><details open><summary>Inhalt <span>' . count( $kapitel ) . ' Kapitel</span></summary><ol>' . $liste . '</ol></details></nav>';

	$pos = strpos( $inhalt, 'dcw-kurzfazit' );
	if ( $pos !== false ) {
		$ende = strpos( $inhalt, '</aside>', $pos );
		if ( $ende !== false ) {
			$ende += strlen( '</aside>' );
			return substr( $inhalt, 0, $ende ) . $toc . substr( $inhalt, $ende );
		}
	}
	return $toc . $inhalt;
}

/**
 * Lesefortschritt oben am Bildschirmrand, nur bei langen Formaten.
 */
add_action( 'wp_body_open', function () {
	if ( is_singular( 'post' ) && dcw_ist_langformat( get_queried_object_id() ) ) {
		echo '<div class="dcw-fortschritt" aria-hidden="true"><div class="dcw-fortschritt__balken"></div></div>';
	}
} );

/**
 * Body-Klasse für lange Formate, damit das Theme sie gesondert gestalten kann.
 */
add_filter( 'body_class', function ( $klassen ) {
	if ( is_singular( 'post' ) && dcw_ist_langformat( get_queried_object_id() ) ) {
		$klassen[] = 'dcw-langformat';
	}
	return $klassen;
} );
