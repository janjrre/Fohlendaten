<?php
defined( 'ABSPATH' ) || exit;

/**
 * Eigener Diagramm-Block: Balkendiagramme ohne externen Dienst.
 *
 * Die Daten stehen als einfacher Text im Block, eine Zeile pro Balken:
 *   Gladbach; 6; 15,8
 * Erste Spalte ist die Beschriftung, danach ein oder zwei Werte.
 * Negative Werte ergeben ein Diagramm mit Nulllinie in der Mitte.
 *
 * Ausgegeben wird reines HTML mit CSS-Breiten. Es lädt nichts nach, setzt keine
 * Cookies und braucht keine Einwilligung. Für Screenreader steht dieselbe
 * Tabelle unsichtbar daneben.
 */

add_action( 'init', function () {
	register_block_style( 'dcw/diagramm', array( 'name' => 'tore', 'label' => 'Eigene Tore grün, Gegentore schwarz' ) );
	register_block_style( 'dcw/diagramm', array( 'name' => 'gegentore', 'label' => 'Hervorgehobenes in Schwarz' ) );
	register_block_type( 'dcw/diagramm', array(
		'api_version'     => 3,
		'category'        => 'dcw',
		'title'           => 'Diagramm',
		'editor_script'   => 'dcw-bloecke',
		'editor_style'    => 'dcw-bloecke-editor',
		'attributes'      => array(
			'titel'       => array( 'type' => 'string', 'default' => '' ),
			'unterzeile'  => array( 'type' => 'string', 'default' => '' ),
			'quelle'      => array( 'type' => 'string', 'default' => '' ),
			'daten'       => array( 'type' => 'string', 'default' => '' ),
			'reihen'      => array( 'type' => 'string', 'default' => '' ),
			'einheit'     => array( 'type' => 'string', 'default' => '' ),
			'dezimalen'   => array( 'type' => 'number', 'default' => 1 ),
			'hervorheben' => array( 'type' => 'string', 'default' => '' ),
			'vorzeichen'  => array( 'type' => 'boolean', 'default' => false ),
		),
		'render_callback' => 'dcw_render_diagramm',
	) );
}, 11 );

/**
 * Liest den Datentext. Gibt Zeilen als array( label, array( werte ) ) zurück.
 */
function dcw_diagramm_daten( $text ) {
	$zeilen = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $zeile ) {
		$teile = array_map( 'trim', explode( ';', $zeile ) );
		if ( count( $teile ) < 2 || $teile[0] === '' ) {
			continue;
		}
		$werte = array();
		foreach ( array_slice( $teile, 1, 2 ) as $roh ) {
			// Deutsche Schreibweise erlauben: 1.234,5 und das typografische Minus.
			$roh = str_replace( array( "\u{2212}", ' ', "\u{00A0}" ), array( '-', '', '' ), $roh );
			if ( strpos( $roh, ',' ) !== false ) {
				$roh = str_replace( array( '.', ',' ), array( '', '.' ), $roh );
			}
			$werte[] = is_numeric( $roh ) ? (float) $roh : null;
		}
		if ( $werte[0] === null ) {
			continue;
		}
		$zeilen[] = array( $teile[0], $werte );
		if ( count( $zeilen ) >= 40 ) {
			break;
		}
	}
	return $zeilen;
}

function dcw_diagramm_zahl( $wert, $dezimalen, $einheit, $vorzeichen ) {
	$text = number_format( abs( $wert ), $dezimalen, ',', '.' );
	if ( $wert < 0 && round( $wert, $dezimalen ) != 0 ) {
		$text = "\u{2212}" . $text;
	} elseif ( $vorzeichen && round( $wert, $dezimalen ) > 0 ) {
		$text = '+' . $text;
	}
	return $einheit !== '' ? $text . "\u{202F}" . $einheit : $text;
}

function dcw_render_diagramm( $attr ) {
	$zeilen = dcw_diagramm_daten( $attr['daten'] ?? '' );
	if ( ! $zeilen ) {
		return current_user_can( 'edit_posts' ) ? '<p class="dcw-hinweis">Diagramm: Bitte Daten eintragen, eine Zeile pro Balken, z. B. „Gladbach; 6; 15,8“.</p>' : '';
	}

	$titel      = trim( (string) ( $attr['titel'] ?? '' ) );
	$unterzeile = trim( (string) ( $attr['unterzeile'] ?? '' ) );
	$quelle     = trim( (string) ( $attr['quelle'] ?? '' ) );
	$einheit    = trim( (string) ( $attr['einheit'] ?? '' ) );
	$dezimalen  = max( 0, min( 3, (int) ( $attr['dezimalen'] ?? 1 ) ) );
	$vorzeichen = ! empty( $attr['vorzeichen'] );
	$markiert   = array_filter( array_map( 'trim', explode( ';', (string) ( $attr['hervorheben'] ?? '' ) ) ) );
	$reihen     = array_values( array_filter( array_map( 'trim', explode( ';', (string) ( $attr['reihen'] ?? '' ) ) ) ) );

	$anzahl = 1;
	foreach ( $zeilen as $z ) {
		if ( isset( $z[1][1] ) && $z[1][1] !== null ) {
			$anzahl = 2;
			break;
		}
	}

	$max_pos = 0.0;
	$max_neg = 0.0;
	foreach ( $zeilen as $z ) {
		foreach ( $z[1] as $w ) {
			if ( $w === null ) {
				continue;
			}
			$max_pos = max( $max_pos, $w );
			$max_neg = max( $max_neg, -$w );
		}
	}
	$spanne = $max_pos + $max_neg;
	if ( $spanne <= 0 ) {
		$spanne = 1.0;
	}
	// Platz für die Zahlen neben den Balken freihalten.
	$rand_links  = $max_neg > 0 ? 14.0 : 0.0;
	$rand_rechts = $max_pos > 0 ? 14.0 : 0.0;
	$nutzbar     = 100.0 - $rand_links - $rand_rechts;
	$null        = $rand_links + $nutzbar * ( $max_neg / $spanne );

	$klassen = 'dcw-diagramm';
	if ( $anzahl === 2 ) {
		$klassen .= ' dcw-diagramm--zwei';
	}
	if ( $max_neg > 0 ) {
		$klassen .= ' dcw-diagramm--null';
	}

	// Zusätzliche CSS-Klassen aus dem Block, z. B. is-style-gegner für andere Balkenfarben.
	foreach ( preg_split( '/\s+/', (string) ( $attr['className'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY ) as $klasse ) {
		$klassen .= ' ' . sanitize_html_class( $klasse );
	}

	$id   = 'dcw-diagramm-' . substr( md5( wp_json_encode( $attr ) ), 0, 8 );
	$html = '<figure class="' . esc_attr( $klassen ) . '" aria-labelledby="' . esc_attr( $id ) . '-titel">';
	if ( $titel !== '' || $unterzeile !== '' ) {
		$html .= '<div class="dcw-diagramm__kopf">';
		if ( $titel !== '' ) {
			$html .= '<p class="dcw-diagramm__titel" id="' . esc_attr( $id ) . '-titel">' . esc_html( $titel ) . '</p>';
		}
		if ( $unterzeile !== '' ) {
			$html .= '<p class="dcw-diagramm__unterzeile">' . esc_html( $unterzeile ) . '</p>';
		}
		$html .= '</div>';
	}

	if ( $anzahl === 2 ) {
		$html .= '<div class="dcw-diagramm__legende" aria-hidden="true">';
		for ( $r = 0; $r < 2; $r++ ) {
			$html .= '<span class="dcw-diagramm__schluessel dcw-diagramm__schluessel--' . ( $r + 1 ) . '">' . esc_html( $reihen[ $r ] ?? ( 'Wert ' . ( $r + 1 ) ) ) . '</span>';
		}
		$html .= '</div>';
	}

	$html .= '<div class="dcw-diagramm__flaeche" aria-hidden="true" style="--dcw-null:' . esc_attr( round( $null, 2 ) ) . '%">';
	foreach ( $zeilen as $z ) {
		$ist_markiert = in_array( $z[0], $markiert, true );
		$html        .= '<div class="dcw-diagramm__zeile' . ( $ist_markiert ? ' ist-markiert' : '' ) . '">';
		$html        .= '<span class="dcw-diagramm__label">' . esc_html( $z[0] ) . '</span><span class="dcw-diagramm__balken-gruppe">';
		for ( $r = 0; $r < $anzahl; $r++ ) {
			$w = $z[1][ $r ] ?? null;
			$html .= '<span class="dcw-diagramm__spur">';
			if ( $w !== null ) {
				$breite = $nutzbar * abs( $w ) / $spanne;
				$links  = $w < 0 ? $null - $breite : $null;
				$klasse = 'dcw-diagramm__balken dcw-diagramm__balken--' . ( $r + 1 ) . ( $w < 0 ? ' ist-negativ' : '' );
				$html  .= '<span class="' . $klasse . '" style="left:' . esc_attr( round( $links, 2 ) ) . '%;width:' . esc_attr( max( 0.4, round( $breite, 2 ) ) ) . '%"></span>';
				$pos    = $w < 0
					? 'right:' . round( 100 - $links, 2 ) . '%'
					: 'left:' . round( $links + $breite, 2 ) . '%';
				$html  .= '<span class="dcw-diagramm__wert' . ( $w < 0 ? ' ist-negativ' : '' ) . '" style="' . esc_attr( $pos ) . '">' . esc_html( dcw_diagramm_zahl( $w, $dezimalen, $einheit, $vorzeichen ) ) . '</span>';
			}
			$html .= '</span>';
		}
		$html .= '</span></div>';
	}
	$html .= '</div>';

	// Dieselben Daten als Tabelle für Screenreader.
	$html .= '<table class="dcw-unsichtbar"><caption>' . esc_html( $titel !== '' ? $titel : 'Diagramm' ) . '</caption><thead><tr><th scope="col">Bezeichnung</th>';
	for ( $r = 0; $r < $anzahl; $r++ ) {
		$ersatz = $anzahl === 1 ? ( $unterzeile !== '' ? $unterzeile : 'Wert' ) : 'Wert ' . ( $r + 1 );
		$html  .= '<th scope="col">' . esc_html( $reihen[ $r ] ?? $ersatz ) . '</th>';
	}
	$html .= '</tr></thead><tbody>';
	foreach ( $zeilen as $z ) {
		$html .= '<tr><th scope="row">' . esc_html( $z[0] ) . '</th>';
		for ( $r = 0; $r < $anzahl; $r++ ) {
			$w     = $z[1][ $r ] ?? null;
			$html .= '<td>' . ( $w === null ? '' : esc_html( dcw_diagramm_zahl( $w, $dezimalen, $einheit, $vorzeichen ) ) ) . '</td>';
		}
		$html .= '</tr>';
	}
	$html .= '</tbody></table>';

	if ( $quelle !== '' ) {
		$html .= '<figcaption class="dcw-diagramm__quelle">Quelle: ' . esc_html( $quelle ) . '<span class="dcw-diagramm__marke">' . esc_html( get_bloginfo( 'name' ) ) . '</span></figcaption>';
	}
	return $html . '</figure>';
}
