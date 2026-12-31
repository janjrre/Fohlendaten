<?php
/**
 * Quiz zu den Geschichten aus der Kull. Jede richtige Antwort ist ein Tor, jede falsche ein Gegentor.
 *
 * [quiz]
 * Frage | Antwort | *richtige Antwort | Antwort | Auflösung | Nummer des Beitrags
 * [/quiz]
 *
 * Fragen zu Beiträgen, die noch nicht veröffentlicht sind, bleiben weg. Gezählt wird im Browser, gespeichert wird nichts.
 */
defined( 'ABSPATH' ) || exit;

function dct_quiz_fragen( $inhalt ) {
	$fragen = array();
	foreach ( preg_split( '/\R|<br\s*\/?>|<\/?p>/', html_entity_decode( (string) $inhalt, ENT_QUOTES, 'UTF-8' ) ) as $zeile ) {
		$teil = array_map( 'trim', explode( '|', wp_strip_all_tags( $zeile ) ) );
		$n    = count( $teil );
		if ( $n < 5 || ! ctype_digit( $teil[ $n - 1 ] ) ) {
			continue;
		}
		$beitrag   = (int) $teil[ $n - 1 ];
		$antworten = array_slice( $teil, 1, $n - 3 );
		$richtig   = array_keys( array_filter( $antworten, fn( $a ) => str_starts_with( $a, '*' ) ) );
		if ( 1 !== count( $richtig ) || 'publish' !== get_post_status( $beitrag ) ) {
			continue;
		}
		$fragen[] = array(
			'frage'     => $teil[0],
			'antworten' => array_map( fn( $a ) => ltrim( $a, '* ' ), $antworten ),
			'richtig'   => $richtig[0],
			'dazu'      => $teil[ $n - 2 ],
			'beitrag'   => $beitrag,
		);
	}
	return $fragen;
}

add_shortcode( 'quiz', function ( $a, $inhalt = '' ) {
	$fragen = dct_quiz_fragen( $inhalt );
	$n      = count( $fragen );
	if ( ! $n ) {
		return '<p>Die Fragen kommen mit den ersten Geschichten.</p>';
	}
	$kull = get_category_by_slug( 'kull' );
	$html = '';
	foreach ( $fragen as $i => $f ) {
		$knoepfe = '';
		$folge   = array_keys( $f['antworten'] );
		shuffle( $folge ); // Schon hier gemischt, damit beim Laden nichts mehr springt.
		foreach ( $folge as $k ) {
			$text     = $f['antworten'][ $k ];
			$knoepfe .= '<li><button type="button"' . ( $k === $f['richtig'] ? ' data-richtig' : '' ) . '>' . esc_html( $text ) . '</button></li>';
		}
		$html .= '<li class="frage"><p class="rubrik">Frage ' . ( $i + 1 ) . ' von ' . $n . '</p><h2 tabindex="-1">' . esc_html( $f['frage'] ) . '</h2><ul class="frage__antworten">' . $knoepfe . '</ul>'
			. '<details class="frage__dazu klapp"><summary>Auflösung</summary><p><b>' . esc_html( $f['antworten'][ $f['richtig'] ] ) . '.</b> ' . esc_html( $f['dazu'] ) . ' <a href="' . esc_url( get_permalink( $f['beitrag'] ) ) . '">Die ganze Geschichte</a></p></details></li>';
	}
	return '<div class="quiz"><p class="quiz__stand mit-js"><span>Du</span> <b class="tore" aria-live="polite">0:0</b> <span>Kull</span></p><ol class="quiz__fragen">' . $html . '</ol>'
		. '<div class="quiz__weiter" hidden><button type="button" class="knopf">Nächste Frage</button></div>'
		. '<div class="quiz__ende" hidden><h2 tabindex="-1"></h2><p></p><p class="quiz__knoepfe"><button type="button" class="knopf" data-teilen>Ergebnis teilen</button> <button type="button" data-nochmal>Noch mal spielen</button> <span role="status"></span></p>'
		. ( $kull ? '<p><a class="pfeil" href="' . esc_url( get_category_link( $kull ) ) . '">Zu den Geschichten</a></p>' : '' ) . '</div></div>';
} );

/**
 * Link zum Quiz, sobald es die Seite gibt.
 */
function dct_quiz_link() {
	$seite = get_page_by_path( 'quiz' );
	return $seite && 'publish' === get_post_status( $seite ) ? '<p class="quiz-link"><a class="pfeil" href="' . esc_url( get_permalink( $seite ) ) . '">Quiz: ' . esc_html( get_the_title( $seite ) ) . '</a></p>' : '';
}
