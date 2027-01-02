<?php
/**
 * Mitlaufender Spielstand und Bilder in den Geschichten.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Liest das Feld fd_stand: array( heim, gast, ort, schritte ) oder null.
 */
function dct_stand( $post ) {
	if ( post_password_required( $post ) ) {
		return null;
	}
	$zeilen = preg_split( '/\R/u', dct_feld( $post, 'stand' ), -1, PREG_SPLIT_NO_EMPTY ) ?: array();
	if ( ! $zeilen ) {
		return null;
	}
	$kopf  = array_pad( array_map( 'trim', explode( '|', array_shift( $zeilen ), 2 ) ), 2, '' );
	$teams = array_pad( array_map( 'trim', explode( ':', $kopf[0], 2 ) ), 2, '' );
	$s     = array( 'heim' => $teams[0], 'gast' => $teams[1], 'ort' => dct_fest( $kopf[1] ), 'schritte' => array() );
	foreach ( $zeilen as $z ) {
		$paar = preg_split( '/\s*=>\s*/', trim( $z ), 2 );
		if ( count( $paar ) < 2 || $paar[0] === '' ) {
			continue;
		}
		$t               = array_pad( array_map( 'trim', explode( '|', $paar[1], 3 ) ), 3, '' );
		$s['schritte'][] = array( 'anfang' => $paar[0], 'stand' => $t[0], 'ort' => dct_fest( $t[1] ), 'weg' => $t[2] === 'gestrichen' );
	}
	return $s;
}

/**
 * „1. Dezember“ und „34. Minute“ brechen nicht um.
 */
function dct_fest( $text ) {
	return preg_replace( '/(\d{1,2}\.) (?=\p{L})/u', "$1\u{A0}", $text );
}

function dct_geschichte_teilen( $post, $inhalt ) {
	$stand    = dct_stand( $post );
	$schritte = $stand ? $stand['schritte'] : array();
	$grafik   = dct_feld( $post, 'jahr_stil' ) === 'gestrichen' ? null : dct_grafik( $post );
	$seite_1  = (int) get_query_var( 'page' ) < 2;
	$bild     = $seite_1 ? true : null;
	$grafik   = $seite_1 ? $grafik : null;
	$quellen  = false;
	$vergleich = dct_vergleich( $post );
	$gesamt   = 0;
	$html     = '';
	$offen    = false;
	$weg      = false;
	$absaetze = 0;
	$frei     = true;
	$riesig   = '<p class="riesig" aria-hidden="true"><span>' . esc_html( dct_feld( $post, 'zahl' ) ) . '</span></p>';

	foreach ( parse_blocks( $inhalt ) as $block ) {
		$roh  = serialize_block( $block );
		$text = trim( html_entity_decode( wp_strip_all_tags( $roh ), ENT_QUOTES, 'UTF-8' ) );
		if ( $text === '' && null === $block['blockName'] ) {
			$html .= $roh;
			continue;
		}
		// Der grüne Abschnitt endet nach seinem Absatz, die Quellen stehen nie in einem Abschnitt.
		$schluss = $weg && $absaetze > 0;
		foreach ( $schritte as $i => $s ) {
			if ( mb_stripos( $text, $s['anfang'] ) === 0 ) {
				$html  .= $offen ? ( $weg ? $riesig : '' ) . '</section>' : '';
				$html  .= '<section class="' . ( $s['weg'] ? 'abschnitt abschnitt--gestrichen' : 'abschnitt' ) . '" data-stand="' . esc_attr( $s['stand'] ) . '" data-wo="' . esc_attr( $s['ort'] ) . '"' . ( $s['weg'] ? ' data-weg' : '' ) . '>';
				$offen    = true;
				$weg      = $s['weg'];
				$schluss  = false;
				$absaetze = 0;
				unset( $schritte[ $i ] );
				break;
			}
		}
		// Fehlt die Textstelle, steht der Vergleich vor den Quellen, statt zu verschwinden.
		if ( 'dcw/quellen' === $block['blockName'] && $vergleich && $seite_1 ) {
			$quellen   = $vergleich['html'];
			$vergleich = null;
		}
		if ( $schluss || ( $offen && 'dcw/quellen' === $block['blockName'] ) ) {
			$html .= ( $weg ? $riesig : '' ) . '</section>';
			$offen = false;
			$weg   = false;
		}
		// Steht die Textstelle mitten im Absatz, bekommt sie dort eine unsichtbare Marke.
		if ( 'core/paragraph' === $block['blockName'] ) {
			foreach ( $schritte as $i => $s ) {
				if ( $s['weg'] ) {
					continue;
				}
				// Nur im Text suchen, nie in Tags und ihren Attributen.
				$teile = wp_html_split( $roh );
				foreach ( $teile as $k => $teil ) {
					$stelle = ( $teil[0] ?? '' ) === '<' ? false : strpos( $teil, $s['anfang'] );
					if ( $stelle !== false ) {
						$marke       = '<span class="marke-stand" data-stand="' . esc_attr( $s['stand'] ) . '" data-wo="' . esc_attr( $s['ort'] ) . '"></span>';
						$teile[ $k ] = substr_replace( $teil, $marke, $stelle, 0 );
						$roh         = implode( '', $teile );
						unset( $schritte[ $i ] );
						break;
					}
				}
			}
		}
		if ( $quellen ) {
			$html   .= $quellen;
			$quellen = false;
		}
		$html .= $roh;
		if ( 'core/paragraph' === $block['blockName'] ) {
			++$absaetze;
			if ( $bild !== null ) {
				// Direkt nach dem ersten Absatz.
				$foto = dct_foto( $post, 'foto_2' );
				if ( $foto ) {
					$html .= '<figure class="bild bild--foto' . dct_foto_format( $foto[0], true ) . '">' . dct_foto_html( $foto[0], 'text' ) . '<figcaption>' . dct_unterschrift( $foto[0], $foto[1] ?: null, $post ) . '</figcaption></figure>';
				}
				$frei = ! $foto;
				$bild = null;
			}
			// Die Grafik steht nach dem ersten Absatz, mit einem Bild davor nach dem dritten.
			++$gesamt;
			if ( $grafik && ! $weg && $gesamt >= ( $frei ? 1 : 3 ) ) {
				$html  .= '<div class="einschub einschub--' . esc_attr( $grafik[0] ) . '">' . $grafik[1] . '</div>';
				$grafik = null;
			}
			if ( $vergleich && ! $weg && ( $vergleich['nach'] === '' || str_contains( $text, $vergleich['nach'] ) ) ) {
				$html     .= $vergleich['html'];
				$vergleich = null;
			}
		}
	}
	return $html . ( $offen ? ( $weg ? $riesig : '' ) . '</section>' : '' );
}

/**
 * Hochformate dürfen den Bildschirm füllen, Querformate bleiben ganz zu sehen.
 */
function dct_foto_format( $id, $im_text = false ) {
	$m = dct_foto_groesse( $id );
	$b = (int) ( $m['width'] ?? 0 );
	$h = (int) ( $m['height'] ?? 0 );
	// Im Text zählt auch ein quadratisches Bild als Hochformat, quer beschnitten fehlt Gesichtern sonst das Kinn.
	if ( $h > $b || ( $im_text && $h && $b / $h < 1.1 ) ) {
		// Sehr schmale Ganzkörperfotos bekommen die Bildunterschrift schon auf dem Handy daneben, sonst füllen sie mehr als einen Bildschirm.
		return ' bild--hoch' . ( $im_text && $h > 1.7 * $b ? ' bild--schlank' : '' );
	}
	// Fast quadratische Bilder füllen im Text sonst den ganzen Bildschirm.
	return $im_text && $h && $b / $h < 1.3 ? ' bild--quadrat' : '';
}

/**
 * Trennt einen Beitrag vor jeder Zwischenüberschrift. Eine Überschrift in einem Kasten zählt nicht, sonst landen Grafik und Foto im Kasten.
 */
const DCT_ABSCHNITTE = '~(?=<div\b[^>]*\bis-style-kasten\b)(<div\b[^>]*>(?:[^<]++|<(?!/?div\b)|(?1))*+</div>)(*SKIP)(*FAIL)|(?=<h2[\s>])~';

/**
 * Wo der Absatz beginnt, der mit diesen Wörtern anfängt. Links, Auszeichnungen und geschützte Leerzeichen darin zählen nicht mit.
 */
function dct_absatz_anfang( $inhalt, $ort ) {
	$glatt = fn( $t ) => trim( preg_replace( '~[\s\x{a0}]+~u', ' ', str_replace( "\u{2060}", '', html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) ) ) );
	$ort   = $glatt( $ort );
	preg_match_all( '~<p\b[^>]*>(.*?)</p>~su', $inhalt, $absaetze, PREG_OFFSET_CAPTURE );
	foreach ( $absaetze[1] as $i => $absatz ) {
		if ( str_starts_with( $glatt( $absatz[0] ), $ort ) ) {
			return (int) $absaetze[0][ $i ][1];
		}
	}
	return null;
}

/**
 * Datenchecks: Das zweite Foto steht vor dem Absatz, dessen Anfang im Feld genannt ist, sonst in der Mitte des Beitrags vor einer Zwischenüberschrift.
 * Ein drittes gibt es nur mit einem solchen Absatz.
 */
function dct_zweites_foto( $post, $inhalt, $feld = 'foto_2' ) {
	$foto = dct_foto( $post, $feld );
	if ( ! $foto || (int) get_query_var( 'page' ) > 1 ) {
		return $inhalt;
	}
	list( , $blick, $ort ) = dct_feld_teile( $post, $feld, 3 );
	$bild = '<figure class="bild bild--foto' . dct_foto_format( $foto[0], true ) . '">' . dct_foto_html( $foto[0], 'text', $blick ) . '<figcaption>' . dct_unterschrift( $foto[0], $foto[1] ?: null, $post ) . '</figcaption></figure>';
	$stelle = $ort !== '' ? dct_absatz_anfang( $inhalt, $ort ) : null;
	if ( null !== $stelle ) {
		return substr_replace( $inhalt, $bild, $stelle, 0 );
	}
	$teile = preg_split( DCT_ABSCHNITTE, $inhalt );
	if ( 'foto_2' !== $feld || ! $teile || count( $teile ) < 4 ) {
		return $inhalt;
	}
	array_splice( $teile, intdiv( count( $teile ), 2 ), 0, array( $bild ) );
	return implode( '', $teile );
}

/**
 * Datenchecks: Grafik mit der Aussage als Titel vor der ersten Zwischenüberschrift.
 */
function dct_grafik_vorn( $post, $inhalt ) {
	$grafik = (int) get_query_var( 'page' ) < 2 ? dct_grafik( $post ) : null;
	if ( ! $grafik ) {
		return $inhalt;
	}
	$html  = '<figure class="einschub einschub--' . esc_attr( $grafik[0] ) . '">' . $grafik[1] . '</figure>';
	$teile = preg_split( DCT_ABSCHNITTE, $inhalt, 2 );
	return $teile && count( $teile ) === 2 ? $teile[0] . $html . $teile[1] : $html . $inhalt;
}
