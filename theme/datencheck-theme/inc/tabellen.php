<?php
/**
 * Tabellen im Text: Zahlen stehen rechtsbündig untereinander, und zwei Stile machen aus einer
 * Tabelle eine Grafik. „Punkte“ zeigt Werte von 0 bis 100 auf einer Linie, „Linien“ einen Verlauf
 * über Spieltage. Die Tabelle selbst bleibt zum Aufklappen darunter stehen.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_block_style( 'core/table', array( 'name' => 'punkte', 'label' => 'Punkte von 0 bis 100' ) );
	register_block_style( 'core/table', array( 'name' => 'linien', 'label' => 'Linien über Spieltage' ) );
} );

/**
 * Kopf, Zeilen und Unterschrift einer Tabelle als reiner Text. null, wenn Zellen verbunden sind.
 */
function dct_tabelle_lesen( $html ) {
	if ( preg_match( '/\b(colspan|rowspan)=/', $html ) || ! preg_match_all( '#<tr[^>]*>(.*?)</tr>#s', $html, $zeilen ) ) {
		return null;
	}
	$text  = fn( $h ) => trim( html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ) );
	$daten = array();
	foreach ( $zeilen[1] as $z ) {
		preg_match_all( '#<t[dh][^>]*>(.*?)</t[dh]>#s', $z, $zellen );
		$daten[] = array_map( $text, $zellen[1] );
	}
	$kopf = str_contains( $html, '<thead' ) ? array_shift( $daten ) : array();
	preg_match( '#<figcaption[^>]*>(.*?)</figcaption>#s', $html, $m );
	return array( 'kopf' => $kopf, 'zeilen' => $daten, 'unterschrift' => $text( $m[1] ?? '' ) );
}

/**
 * Spalten, in denen nur Zahlen stehen: 1.170, 59 %, +3,7, 13 (13), 2,5 Mio. €, 0:3 oder ein Strich.
 */
function dct_zahlenspalten( $t ) {
	$spalten = array();
	foreach ( array_keys( $t['zeilen'][0] ?? array() ) as $s ) {
		$werte = array_filter( array_column( $t['zeilen'], $s ), fn( $w ) => ! in_array( $w, array( '', '–', '-' ), true ) );
		$zahl  = array_filter( $werte, fn( $w ) => preg_match( '/^[+−–-]?\d[\d.,]*(\s?:\s?\d[\d.,]*)?\.?(\s?(%|Mio\. €|€))?(\s\([^)]*\))?\*?$/u', $w ) );
		if ( $s > 0 && $werte && count( $werte ) === count( $zahl ) ) {
			$spalten[] = $s;
		}
	}
	return $spalten;
}

add_filter( 'render_block_core/table', function ( $html, $block ) {
	$t = dct_tabelle_lesen( $html );
	if ( ! $t || ! $t['zeilen'] ) {
		return $html;
	}
	$spalten = dct_zahlenspalten( $t );
	if ( $spalten ) {
		$html = preg_replace_callback( '#<tr[^>]*>.*?</tr>#s', function ( $m ) use ( $spalten ) {
			$i = -1;
			return preg_replace_callback( '#<t([dh])([^>]*)>#', function ( $z ) use ( $spalten, &$i ) {
				++$i;
				if ( ! in_array( $i, $spalten, true ) ) {
					return $z[0];
				}
				$attr = str_contains( $z[2], 'class="' ) ? str_replace( 'class="', 'class="zahl ', $z[2] ) : $z[2] . ' class="zahl"';
				return '<t' . $z[1] . $attr . '>';
			}, $m[0] );
		}, $html );
	}
	// Kurze Namen in der ersten Spalte brechen nicht um.
	if ( max( array_map( 'mb_strlen', array_column( $t['zeilen'], 0 ) ) ) <= 16 ) {
		$html = preg_replace( '/<figure class="/', '<figure class="erste-kurz ', $html, 1 );
	}
	$stil   = (string) ( $block['attrs']['className'] ?? '' );
	$grafik = '';
	if ( str_contains( $stil, 'is-style-punkte' ) ) {
		$grafik = dct_tabelle_punkte( $t );
	} elseif ( str_contains( $stil, 'is-style-linien' ) ) {
		$grafik = dct_tabelle_linien( $t );
	}
	if ( $grafik === '' ) {
		return $html;
	}
	$quelle = $t['unterschrift'] !== '' ? '<p class="klein">' . esc_html( $t['unterschrift'] ) . '</p>' : '';
	$html   = preg_replace( '#<figcaption.*?</figcaption>#s', '', $html );
	return '<div class="einschub einschub--tabelle">' . $grafik . $quelle . '<details class="werte klapp"><summary>Alle Werte als Tabelle</summary>' . $html . '</details></div>';
}, 10, 2 );

function dct_reihen_legende( $namen ) {
	$html = '';
	foreach ( $namen as $i => $n ) {
		$html .= '<span class="reihe-' . $i . '">' . esc_html( $n ) . '</span>';
	}
	return '<p class="reihen" aria-hidden="true">' . $html . '</p>';
}

/**
 * Je Zeile eine Linie von 0 bis 100 mit einem Punkt je Spalte.
 */
function dct_tabelle_punkte( $t ) {
	$namen = array_slice( $t['kopf'], 1, 3 );
	if ( ! $namen ) {
		return '';
	}
	$html = '';
	foreach ( $t['zeilen'] as $z ) {
		$punkte = '';
		$vor    = array();
		$werte  = array();
		foreach ( $namen as $i => $n ) {
			$w = dct_zahl( rtrim( $z[ $i + 1 ] ?? '', ' %' ) );
			if ( $w === null || $w < 0 || $w > 100 ) {
				continue;
			}
			$werte[ $i ] = $w;
			$vor[]       = $n . ' ' . $z[ $i + 1 ];
		}
		foreach ( $werte as $i => $w ) {
			// Fast gleiche Werte liegen leicht versetzt, damit kein Punkt den anderen verdeckt.
			$nah     = array_keys( array_filter( $werte, fn( $v ) => abs( $v - $w ) < 4 ) );
			$hoehe   = count( $nah ) > 1 ? round( array_search( $i, $nah, true ) - ( count( $nah ) - 1 ) / 2, 2 ) : 0;
			$punkte .= '<i class="reihe-' . $i . '" style="--x:' . esc_attr( round( $w / 100, 3 ) ) . ( $hoehe ? ';--v:' . esc_attr( $hoehe ) : '' ) . '"></i>';
		}
		$html .= '<li><b>' . esc_html( $z[0] ) . '</b><span class="screen-reader-text">: ' . esc_html( implode( ', ', $vor ) ) . '</span><span class="skala" aria-hidden="true">' . $punkte . '</span></li>';
	}
	$mitte = str_contains( $t['kopf'][0] ?? '', '100 ist' ) ? '50: Mittel der Liga' : '50';
	// Steht im Tabellenkopf eine Erklärung in Klammern, kommt sie grau unter den Titel. Ein einzelnes Wort wie „Wert“ hilft niemandem.
	$titel = preg_match( '/^(.+?)\s*\((.+)\)$/u', $t['kopf'][0] ?? '', $m ) ? dct_grafik_unterzeile( $m[1] ) . '<p class="unterzeile unterzeile--zwei">' . esc_html( $m[2] ) . '</p>' : dct_grafik_unterzeile( str_contains( $t['kopf'][0] ?? '', ' ' ) ? $t['kopf'][0] : '' );
	return $titel . str_replace( 'class="reihen"', 'class="reihen reihen--formen"', dct_reihen_legende( $namen ) ) . '<ul class="skalen">' . $html . '</ul><p class="skalen__achse" aria-hidden="true"><span>0</span><span>' . $mitte . '</span><span>100</span></p>';
}

/**
 * Je Spalte eine Linie über die Zeilen. Fehlt ein Wert, bricht die Linie ab.
 */
function dct_tabelle_linien( $t ) {
	$namen = array_slice( $t['kopf'], 1, 3 );
	$n     = count( $t['zeilen'] );
	if ( ! $namen || $n < 3 ) {
		return '';
	}
	$reihen = array();
	foreach ( $namen as $i => $name ) {
		foreach ( $t['zeilen'] as $k => $z ) {
			$reihen[ $i ][ $k ] = dct_zahl( preg_replace( '/\s*\(.*$/', '', $z[ $i + 1 ] ?? '' ) );
		}
	}
	$alle = array_filter( array_merge( ...$reihen ), fn( $w ) => $w !== null );
	if ( count( $alle ) < 3 ) {
		return '';
	}
	$unten = floor( min( $alle ) );
	$oben  = ceil( max( $alle ) );
	$oben  = $oben > $unten ? $oben : $unten + 1;
	$x     = fn( $k ) => round( 1000 * $k / ( $n - 1 ), 1 );
	$y     = fn( $w ) => round( 400 - 400 * ( $w - $unten ) / ( $oben - $unten ), 1 );
	$pro   = fn( $w ) => round( 100 * ( $w - $unten ) / ( $oben - $unten ), 2 ) . '%';
	$g     = '';
	$marke = '';
	$schritt = max( 1, ceil( ( $oben - $unten ) / 5 ) );
	for ( $w = $unten; $w <= $oben; $w += $schritt ) {
		$g     .= '<path class="hilfe" d="M0 ' . $y( $w ) . 'H1000"/>';
		$marke .= '<span class="kurve-y" style="bottom:' . $pro( $w ) . '">' . (int) $w . '</span>';
	}
	foreach ( array_reverse( $reihen, true ) as $i => $werte ) {
		$weg = '';
		$neu = true;
		foreach ( $werte as $k => $w ) {
			if ( $w === null ) {
				$neu = true;
				continue;
			}
			$weg   .= ( $neu ? 'M' : 'L' ) . $x( $k ) . ' ' . $y( $w );
			$neu    = false;
			$marke .= '<i class="kurve-punkt reihe-' . $i . '" style="left:' . round( 100 * $k / ( $n - 1 ), 2 ) . '%;bottom:' . $pro( $w ) . '"></i>';
		}
		$g .= '<path class="linie reihe-' . $i . '" d="' . $weg . '"/>';
	}
	$von = $t['zeilen'][0][0];
	$bis = $t['zeilen'][ $n - 1 ][0];
	$art = is_numeric( $von ) ? '. Spieltag' : '';
	return dct_reihen_legende( $namen ) . '<div class="verlauf verlauf--reihen" role="img" aria-label="' . esc_attr( 'Verlauf von ' . implode( ', ', $namen ) . '. Alle Werte stehen in der Tabelle darunter.' ) . '"><div class="verlauf__feld"><svg viewBox="0 0 1000 400" preserveAspectRatio="none" aria-hidden="true">' . $g . '</svg>' . $marke . '</div><p class="verlauf__achse"><span>' . esc_html( $von . $art ) . '</span><span>' . esc_html( $bis . $art ) . '</span></p></div>';
}

/**
 * Beginnt jeder Punkt einer Liste mit einer fetten Zahl, stehen die Zahlen groß daneben.
 */
add_filter( 'render_block_core/list', function ( $html ) {
	$punkte = substr_count( $html, '<li' );
	if ( $punkte < 2 || $punkte > 6 || substr_count( $html, '<ul' ) !== 1 || preg_match_all( '#<li[^>]*>\s*<strong>[+−–-]?[\d.,:]{1,5}(?:\h?%)?</strong>\s*(.*?)</li>#su', $html ) !== $punkte ) {
		return $html;
	}
	$html = preg_replace( '#(<li[^>]*>\s*<strong>[^<]+</strong>)\s*(.*?)</li>#s', '$1<span> $2</span></li>', $html );
	return str_contains( $html, '<ul class="' ) ? preg_replace( '/<ul class="/', '<ul class="zahlen ', $html, 1 ) : preg_replace( '/<ul/', '<ul class="zahlen"', $html, 1 );
} );

/**
 * Ein Kasten steht manchmal vor der ersten Zwischenüberschrift. Damit Vorlesegeräte keine Ebene
 * vermissen, gilt sein Titel als zweite Ebene. Am Aussehen ändert das nichts.
 */
add_filter( 'render_block_core/group', function ( $html, $block ) {
	if ( str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'is-style-kasten' ) ) {
		$html = preg_replace( '/<h3(?![^>]*aria-level)/', '<h3 aria-level="2"', $html );
	}
	return $html;
}, 10, 2 );
