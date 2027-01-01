<?php
/**
 * Bausteine für Beiträge: Kasten, Zahlenkarte und Aufstellung.
 *
 * Kasten und Zahlenkarte sind Stile des Blocks „Gruppe“. Die Aufstellung ist ein Shortcode:
 * [aufstellung titel="So könnte Gladbach spielen" quelle="Eigene Einschätzung"]Torwart | Links, Mitte, Rechts | …[/aufstellung]
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_block_style( 'core/group', array( 'name' => 'kasten', 'label' => 'Kasten' ) );
	register_block_style( 'core/group', array( 'name' => 'zahl', 'label' => 'Zahlenkarte' ) );
	// Bei zwei Reihen ist sonst die erste grün. Grün gehört Gladbach oder dem, worum es in der Überschrift geht.
	register_block_style( 'dcw/diagramm', array( 'name' => 'gegner', 'label' => 'Gegner (Schwarz statt Grün)' ) );
	register_block_style( 'dcw/diagramm', array( 'name' => 'zweite-gruen', 'label' => 'Zweite Reihe grün' ) );
	register_block_style( 'dcw/diagramm', array( 'name' => 'abstieg', 'label' => 'Hervorgehobenes grün, der Rest schwarz' ) );
} );

/**
 * Steht das für etwas, das Gladbach schadet? Grün heißt überall „gut für Gladbach“, Gegentore sind deshalb nie grün.
 */
function dct_ist_schlecht( $text ) {
	return dct_ist_verlust( $text ) || preg_match( '/gegentor|kassier|ausgespielt/iu', (string) $text );
}

/**
 * Verspielte Punkte sind immer schlecht, egal ob die Zahl groß oder klein ist. „Gewonnene und verlorene Punkte“ zeigen beides, da entscheidet das Vorzeichen.
 */
function dct_ist_verlust( $text ) {
	return ! preg_match( '/gew[ao]nn|geholt/iu', (string) $text ) && preg_match( '/verloren\p{L}* punkte|punkte\p{L}* verlor|verspiel|verschenk/iu', (string) $text );
}

/**
 * Bei Gegentoren ist weniger besser. Liegt die hervorgehobene Zeile unter dem Schnitt der übrigen oder die zweite Reihe unter der ersten, ist das eine gute Nachricht und darf grün sein.
 */
function dct_diagramm_besser( $a ) {
	$marken = array_filter( array_map( 'trim', explode( ';', $a['hervorheben'] ?? '' ) ) );
	$da     = array();
	$dort   = array();
	foreach ( explode( "\n", $a['daten'] ?? '' ) as $zeile ) {
		$t    = array_map( 'trim', explode( ';', $zeile ) );
		$wert = array_map( fn( $w ) => (float) strtr( $w, array( ',' => '.', '−' => '-' ) ), array_slice( $t, 1 ) );
		if ( isset( $wert[1] ) ) {
			$dort[] = $wert[0];
			$da[]   = $wert[1];
		} elseif ( $wert && in_array( $t[0], $marken, true ) ) {
			$da[] = $wert[0];
		} elseif ( $wert ) {
			$dort[] = $wert[0];
		}
	}
	return $da && $dort && array_sum( $da ) / count( $da ) < array_sum( $dort ) / count( $dort );
}

// Das Diagramm schreibt seine Klassen selbst, der gewählte Stil kommt deshalb hier dazu.
add_filter( 'render_block_dcw/diagramm', function ( $html, $block ) {
	$a       = $block['attrs'];
	$klassen = preg_match( '/\bis-style-[\w-]+/', $a['className'] ?? '', $m ) ? array( $m[0] ) : array();
	$worum   = ( $a['titel'] ?? '' ) . ' ' . ( $a['unterzeile'] ?? '' );
	// Stehen Tore und Gegentore oder Siege und Niederlagen untereinander, entscheidet jede Zeile für sich: Grün ist gut für Gladbach, Grau unentschieden, Schwarz schlecht.
	$gemischt = str_contains( $html, 'dcw-diagramm--zwei' ) && in_array( 'is-style-zweite-gruen', $klassen, true );
	if ( $gemischt ) {
		$zeilen = array( '' => 0, 'ist-remis' => 0, 'ist-gegentor' => 0 );
		$bunt   = preg_replace_callback(
			'#<div class="dcw-diagramm__zeile([^"]*)">(<span class="dcw-diagramm__label">([^<]*)</span>)#',
			function ( $m ) use ( &$zeilen ) {
				$art = dct_ist_schlecht( $m[3] ) || preg_match( '/^Niederlage/u', $m[3] ) ? 'ist-gegentor' : ( preg_match( '/^(Unentschieden|Remis)/u', $m[3] ) ? 'ist-remis' : '' );
				++$zeilen[ $art ];
				return '<div class="dcw-diagramm__zeile' . rtrim( $m[1] . ' ' . $art ) . '">' . $m[2];
			},
			$html
		);
		$gemischt = $zeilen[''] && $zeilen['ist-gegentor'];
	}
	if ( $gemischt ) {
		$html      = $bunt;
		$klassen[] = $zeilen['ist-remis'] ? 'ist-gemischt-drei' : 'ist-gemischt';
	} elseif ( preg_match( '/;\s*abgestiegen/iu', $a['reihen'] ?? '' ) || dct_ist_schlecht( $a['hervorheben'] ?? '' ) || dct_ist_verlust( $a['titel'] ?? '' ) || ( dct_ist_schlecht( $worum ) && ! dct_diagramm_besser( $a ) ) ) {
		$klassen[] = 'ist-gegen';
	}
	if ( $klassen ) {
		$p = new WP_HTML_Tag_Processor( $html );
		if ( $p->next_tag( 'figure' ) ) {
			array_map( array( $p, 'add_class' ), $klassen );
			$html = $p->get_updated_html();
		}
	}
	// Viele Paare werden als Balken unübersichtlich. Ab acht zeichnet das Stylesheet zwei Punkte auf einer Linie, dafür braucht es beide Werte je Zeile.
	if ( str_contains( $html, 'dcw-diagramm--zwei' ) && ! str_contains( $html, 'ist-negativ' ) && substr_count( $html, 'dcw-diagramm__zeile' ) >= 8 ) {
		// Werte wie „12“ kommen mit einer schmalen Spalte aus, „1,73“ braucht mehr Platz.
		$lang = preg_match_all( '/class="[^"]*dcw-diagramm__wert[^"]*"[^>]*>\s*([^<]+)/', $html, $werte ) ? max( array_map( fn( $w ) => mb_strlen( trim( $w ) ), $werte[1] ) ) : 0;
		$html = str_replace( 'dcw-diagramm--zwei', 'dcw-diagramm--zwei dcw-diagramm--hanteln' . ( $lang > 3 ? ' ist-lang' : '' ), $html );
		// Die Balken lassen rechts Platz für ihre Zahl. Hier stehen die Zahlen daneben, also reicht der größte Wert bis ans Ende.
		preg_match_all( '#__balken--\d"[^>]*width:([\d.]+)%#', $html, $breiten );
		$mal     = 100 / max( 1, ...array_map( 'floatval', $breiten[1] ) );
		$weniger = false;
		$html    = preg_replace_callback(
			'#<span class="dcw-diagramm__balken-gruppe">(.*?)width:([\d.]+)%(.*?)width:([\d.]+)%#s',
			function ( $m ) use ( $mal, &$weniger ) {
				$w       = array( round( $m[2] * $mal, 2 ), round( $m[4] * $mal, 2 ) );
				$runter  = $w[1] < $w[0];
				$weniger = $weniger || $runter;
				return '<span class="dcw-diagramm__balken-gruppe' . ( $runter ? ' ist-weniger' : '' ) . '" style="--a:' . $w[0] . ';--b:' . $w[1] . '">' . $m[1] . 'width:' . $w[0] . '%' . $m[3] . 'width:' . $w[1] . '%';
			},
			$html
		);
		if ( $weniger ) {
			// „Danach“ und „Danach weniger“, aber „Geholt“ und „Weniger geholt“.
			$html = preg_replace_callback(
				'#(<span class="dcw-diagramm__schluessel dcw-diagramm__schluessel--2">)([^<]*)(</span>)#',
				fn( $m ) => $m[0] . '<span class="dcw-diagramm__schluessel dcw-diagramm__schluessel--weniger">' . ( preg_match( '/^Ge\p{Ll}+t$/u', trim( $m[2] ) ) ? 'Weniger ' . mb_strtolower( trim( $m[2] ) ) : $m[2] . ' weniger' ) . '</span>',
				$html,
				1
			);
		}
	}
	return $html;
}, 10, 2 );

/** Fehlen die Rückennummern, kommen sie aus dem Kader. Aber nur, wenn dort jeder aus der Aufstellung steht, sonst wären die Kreise halb leer. */
function dct_aufstellung_nummern( $reihen ) {
	$namen = array_filter( array_map( fn( $n ) => rtrim( $n, '? ' ), array_map( 'trim', explode( ',', implode( ',', $reihen ) ) ) ) );
	$aus   = array();
	foreach ( $namen as $n ) {
		$wer = array_values( array_filter( dct_spieler_alle(), fn( $s ) => ! dct_spieler_weg( $s ) && in_array( dct_duell_kurz( $n ), array( dct_duell_kurz( $s['name'] ), dct_duell_kurz( dct_spieler_nachname( $s ) ) ), true ) ) );
		if ( 1 !== count( $wer ) || ! $wer[0]['nr'] ) {
			return array();
		}
		$aus[ $n ] = $wer[0]['nr'];
	}
	return $aus;
}

/**
 * Eine Reihe je Mannschaftsteil, hinten angefangen und mit | getrennt. Spieler von links nach rechts,
 * mit Komma getrennt. Eine Nummer vor dem Namen ist möglich, ein Fragezeichen dahinter heißt: unsicher.
 */
function dct_aufstellung( $attr, $inhalt = '' ) {
	$attr   = shortcode_atts( array( 'titel' => '', 'text' => '', 'quelle' => '' ), $attr, 'aufstellung' );
	$inhalt = trim( html_entity_decode( wp_strip_all_tags( (string) $inhalt ), ENT_QUOTES, 'UTF-8' ) );
	$reihen = array_filter( array_map( 'trim', explode( '|', $inhalt ) ) );
	if ( count( $reihen ) < 2 ) {
		return '';
	}
	$html    = '';
	$offen   = false;
	$zeichen = 1;
	$reihen  = array_values( $reihen );
	$zahl    = count( $reihen );
	// Der Torwart steht unten im Strafraum, die anderen Reihen verteilen sich davor.
	$schritt = min( 2 === $zahl ? 56 : 38, 74 / ( $zahl - 1 ) );
	$nummern = dct_aufstellung_nummern( $reihen );
	foreach ( array_reverse( $reihen, true ) as $nr => $reihe ) {
		$namen = array_filter( array_map( 'trim', explode( ',', $reihe ) ) );
		foreach ( $namen as $name ) {
			// So viele Zeichen wird die Reihe breit, wenn alle Namen so lang sind wie dieser. Danach richtet sich die Schriftgröße.
			$zeichen = max( $zeichen, count( $namen ) * mb_strlen( preg_replace( '/^\d{1,2}\s+|\s*\?$/u', '', $name ) ) );
		}
		$html .= '<li style="--y:' . esc_attr( round( 86 - $schritt * $nr, 1 ) ) . '%"><ul>';
		foreach ( $namen as $name ) {
			$frage = str_ends_with( $name, '?' );
			$offen = $offen || $frage;
			preg_match( '/^(\d{1,2})\s+(.+)$/u', rtrim( $name, '? ' ), $m );
			$html .= '<li' . ( $frage ? ' class="ist-offen"' : '' ) . '><i aria-hidden="true">' . esc_html( $m[1] ?? ( $nummern[ rtrim( $name, '? ' ) ] ?? ( $frage ? '?' : '' ) ) ) . '</i><b>' . esc_html( $m[2] ?? rtrim( $name, '? ' ) ) . '</b>' . ( $frage ? '<span class="screen-reader-text"> (unsicher)</span>' : '' ) . '</li>';
		}
		$html .= '</ul></li>';
	}
	$quelle = trim( ( $offen ? 'Gestrichelt: Platz noch offen. ' : '' ) . ( $attr['quelle'] !== '' ? 'Quelle: ' . rtrim( $attr['quelle'], '. ' ) : '' ) );
	// Gezeichnet wird nur die eigene Hälfte, in Metern. Ab vier Reihen kommt oben ein Stück der anderen dazu, für Torwart und Abwehr reicht das hintere Drittel.
	$oben   = $zahl > 3 ? 20 : ( 2 === $zahl ? -18 : 0 );
	$linien = '<svg viewBox="-1 ' . ( -$oben - 1 ) . ' 70 ' . ( 54.5 + $oben ) . '" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><path d="M0 ' . -$oben . 'V52.5H68V' . -$oben . '' . ( $oben < 0 ? '' : 'M0 0H68' ) . 'M13.84 52.5V36H54.16V52.5M26.69 36A9.15 9.15 0 0 1 41.31 36"/><circle cx="34" cy="0" r="9.15"/><circle class="punkt" cx="34" cy="0" r=".5"/>' . ( $oben > 0 ? '' : '<circle class="punkt" cx="34" cy="41.5" r=".5"/>' ) . '</svg>';
	return '<figure class="einschub einschub--aufstellung">'
		. ( $attr['titel'] !== '' ? '<p class="einschub__titel">' . esc_html( $attr['titel'] ) . '</p>' : '' )
		. dct_grafik_unterzeile( $attr['text'] )
		. '<div class="feld' . ( $oben ? ( $oben > 0 ? ' feld--hoch' : ' feld--flach' ) : '' ) . '" style="--z:' . (int) $zeichen . '">' . $linien . '<ol aria-label="Aufstellung, Angriff zuerst">' . $html . '</ol></div>'
		. ( $quelle !== '' ? '<p class="klein">' . esc_html( $quelle ) . '</p>' : '' ) . '</figure>';
}
add_shortcode( 'aufstellung', 'dct_aufstellung' );
