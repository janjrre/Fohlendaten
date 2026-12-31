<?php
/**
 * Der Kasten zum Spiel unter dem Kopf von Vorberichten und Gegner-Analysen: Anstoß, Sender und Chancen,
 * während des Spiels der Stand, danach das Ergebnis. So bleibt der Beitrag auch nach dem Abpfiff richtig.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Das Spiel, um das es in einem Vorbericht oder einer Gegner-Analyse geht. Der Gegner steht im Titel, der Anstoß liegt
 * höchstens 14 Tage nach dem Beitrag, genau wie bei dct_vorbericht().
 *
 * @return array|null Spiel wie in dct_saison() oder dct_zettel().
 */
function dct_beitrag_spiel( $p ) {
	$ab = has_category( array( 'vorbericht', 'gegner' ), $p ) ? (int) get_post_timestamp( $p ) : 0;
	if ( ! $ab ) {
		return null;
	}
	$jahr  = dct_spielzeit_von( (int) wp_date( 'Ymd', $ab ) );
	$d     = dct_saison();
	$titel = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
	foreach ( $d && $d['jahr'] === $jahr ? $d['spiele'] : dct_zettel( $jahr ) as $s ) {
		$name = dct_gegner_heute( dct_archiv_verein( $s['gegner'] ) ?: $s['gegner'] );
		if ( $s['zeit'] > $ab && $s['zeit'] < $ab + 14 * DAY_IN_SECONDS && preg_match( '/(?<!\pL)' . preg_quote( $name, '/' ) . '(?!\pL)/u', $titel ) ) {
			return $s + array( 'jahr' => $jahr );
		}
	}
	return null;
}

/** Der Kasten als HTML, leer ohne Spiel. */
function dct_spielkasten( $p ) {
	$s = dct_beitrag_spiel( $p );
	if ( ! $s ) {
		return '';
	}
	$url  = dct_zettel_url( $s, $s['jahr'] );
	$kopf = '<h2 class="rubrik">' . esc_html( dct_zettel_paarung( $s ) . ', ' . dct_zettel_runde( $s ) ) . '</h2>';
	$weg  = fn( $wort ) => $url ? '<p class="spielkasten__weg"><a class="pfeil" href="' . esc_url( $url ) . '">' . esc_html( $wort ) . '</a></p>' : '';
	if ( $s['tore'] ) {
		$z    = dct_zettel( $s['jahr'] )[ dct_zettel_kurz( $s ) ] ?? null;
		$html = '<div>' . $kopf . '<p class="spielkasten__stand">' . (int) $s['tore'][0] . ':' . (int) $s['tore'][1] . ( empty( $s['zusatz'] ) ? '' : ' <small>' . esc_html( $s['zusatz'] ) . '</small>' ) . '</p></div>'
			. '<p>' . esc_html( $z ? dct_zettel_titel( $z ) : 'Das Spiel ist vorbei.' ) . '</p>' . $weg( 'Zum Spielzettel' );
	} elseif ( $s['zeit'] < time() ) {
		$live = dct_live_spiel();
		$html = $live && $live['id'] === $s['id'] ? '<div>' . dct_live_huelle( '' ) . '</div>' . ( $s['pokal'] || ! dct_spieltag_link() ? $weg( 'Zur Seite zum Spiel' ) : '' ) : '';
	} else {
		$n    = dct_naechstes_spiel();
		$c    = dct_vorschau_chancen( $s );
		$tv   = dct_fernsehen( $s );
		$fest = $s['fest'] ?? true;
		$html = $kopf . '<p><b><time datetime="' . esc_attr( wp_date( $fest ? 'c' : 'Y-m-d', $s['zeit'] ) ) . '">' . esc_html( $fest ? ucfirst( dct_spieltag_zeit( $s['zeit'] ) ) : 'Termin noch offen' ) . '</time></b><br>' . esc_html( dct_spielort( $s ) . ( $tv ? ', ' . lcfirst( $tv ) : '' ) ) . '</p>';
		$html = '<div>' . ( $n && $n['zeit'] === $s['zeit'] ? dct_live_huelle( $html ) : $html ) . '</div>'
			. ( $c ? '<div><p class="chancen__wort">Chancen in Prozent</p>' . dct_chancen_html( $c['chancen'] ) . '</div>' : '' ) . $weg( $c ? 'Chancen, Form und Vergleich' : 'Form und Vergleich' );
	}
	return $html ? '<aside class="spielkasten" aria-label="Das Spiel"><div class="spielkasten__innen">' . $html . '</div></aside>' : '';
}
