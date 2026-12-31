<?php
/**
 * Seite „Deine Elf“: der Kader zum Aufstellen. Er steht als Text auf der Seite selbst und lässt sich dort ändern,
 * eine Zeile je Mannschaftsteil: „Abwehr: 2 Vorname Name (CB, RB), 4 …“. Dazu die Zeilen „Stand: …“ und „Quelle: …“.
 */
defined( 'ABSPATH' ) || exit;

function dct_elf_seite() {
	$seite = get_page_by_path( 'deine-elf' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * Liest den Kader aus dem Text der Seite: gruppen ( Tor => Spieler … ), stand, quelle.
 */
function dct_kader( $post ) {
	$kader = array( 'gruppen' => array(), 'stand' => '', 'quelle' => '' );
	$text  = html_entity_decode( wp_strip_all_tags( preg_replace( '~<br\s*/?>|</(p|li|h\d|div)>~i', "\n", (string) get_post( $post )->post_content ) ), ENT_QUOTES, 'UTF-8' );
	foreach ( preg_split( '/\R/u', $text ) as $zeile ) {
		if ( ! preg_match( '/^\s*(\p{L}+)\s*:\s*(.+?)\s*$/u', $zeile, $m ) ) {
			continue;
		}
		if ( in_array( $m[1], array( 'Stand', 'Quelle' ), true ) ) {
			$kader[ strtolower( $m[1] ) ] = $m[2];
			continue;
		}
		preg_match_all( '/(\d{1,2})\s+([^,(]+?)\s*(?:\(([A-Z, ]+)\)\s*)?(?:,|$)/u', $m[2], $leute, PREG_SET_ORDER );
		foreach ( $leute as $l ) {
			$worte = explode( ' ', $l[2] );
			$kader['gruppen'][ $m[1] ][] = array(
				'nr'   => (int) $l[1],
				'name' => $l[2],
				'kurz' => end( $worte ),
				'pos'  => 'Tor' === $m[1] ? array( 'GK' ) : preg_split( '/[, ]+/', $l[3] ?? '', -1, PREG_SPLIT_NO_EMPTY ),
			);
		}
	}
	return $kader;
}

/**
 * Gleicht die Liste mit den Zahlen der Spielerseiten ab: Namen von dort, neue Spieler dazu, wer weg ist fällt heraus.
 * Die Positionen bleiben, wie sie auf der Seite stehen. Neue bekommen die aus ihrem Steckbrief.
 */
function dct_elf_abgleich( $kader, $spieler ) {
	$alt = array_column( array_merge( ...array_values( $kader['gruppen'] ? $kader['gruppen'] : array( array() ) ) ), null, 'nr' );
	$neu = array();
	foreach ( $spieler as $s ) {
		$teil = 'Torwart' === $s['teil'] ? 'Tor' : $s['teil'];
		$da   = $alt[ $s['nr'] ] ?? null;
		if ( $da ) {
			similar_text( $da['name'], $s['name'], $gleich );
			$da = $gleich > 60 ? $da : null;
			foreach ( $da ? $kader['gruppen'] : array() as $g => $leute ) {
				$teil = in_array( $da, $leute, true ) ? $g : $teil;
			}
		}
		$pos = $da ? $da['pos'] : array();
		foreach ( $da ? array() : array( 'Torwart' => 'GK', 'Innen' => 'CB', 'Linksverteidiger' => 'LB', 'Rechtsverteidiger' => 'RB', 'Zentrales' => 'CM', 'Defensives' => 'CDM', 'Sechser' => 'CDM', 'Offensives' => 'CAM', 'Linksaußen' => 'LW', 'Rechtsaußen' => 'RW', 'Offensive Außenbahn' => 'LW,RW', 'türmer' => 'ST' ) as $wort => $kuerzel ) {
			$pos = str_contains( $s['pos'], $wort ) ? array_merge( $pos, explode( ',', $kuerzel ) ) : $pos;
		}
		$worte          = explode( ' ', $s['name'] );
		$neu[ $teil ][] = array(
			'nr'   => (int) $s['nr'],
			'name' => $s['name'],
			'kurz' => end( $worte ),
			'pos'  => $pos,
		);
	}
	$kader['gruppen'] = array_filter( array_merge( array_fill_keys( array( 'Tor', 'Abwehr', 'Mittelfeld', 'Sturm' ), array() ), $neu ) );
	return $kader;
}

/**
 * Die Plätze: Kürzel im Kreis, wie man danach fragt, und welche Positionen dort passen (beste zuerst).
 */
function dct_elf_plaetze() {
	return array(
		'TW' => array( 'im Tor', array( 'GK' ) ),
		'LV' => array( 'links hinten', array( 'LB', 'LWB', 'LM' ) ),
		'IV' => array( 'in der Innenverteidigung', array( 'CB' ) ),
		'RV' => array( 'rechts hinten', array( 'RB', 'RWB' ) ),
		'DM' => array( 'auf der Sechs', array( 'CDM', 'CM' ) ),
		'ZM' => array( 'im Mittelfeld', array( 'CM', 'CDM', 'CAM' ) ),
		'LM' => array( 'auf der linken Seite', array( 'LWB', 'LM', 'LB', 'LW' ) ),
		'RM' => array( 'auf der rechten Seite', array( 'RWB', 'RM', 'RB', 'RW' ) ),
		'OM' => array( 'auf der Zehn', array( 'CAM', 'LW', 'RW' ) ),
		'LA' => array( 'links vorn', array( 'LW', 'LM', 'CAM' ) ),
		'RA' => array( 'rechts vorn', array( 'RW', 'RM', 'CAM' ) ),
		'ST' => array( 'im Sturm', array( 'ST' ) ),
	);
}

/**
 * Formationen: je Platz das Kürzel und die Lage auf dem Feld in Prozent, von links und von oben. Hinten angefangen.
 */
function dct_formationen() {
	$tor   = array( array( 'TW', 50, 87 ) );
	$drei  = array( array( 'IV', 21, 67 ), array( 'IV', 50, 69 ), array( 'IV', 79, 67 ) );
	$vier  = array( array( 'LV', 11, 61 ), array( 'IV', 36, 68 ), array( 'IV', 64, 68 ), array( 'RV', 89, 61 ) );
	return array(
		'3-4-2-1' => array_merge( $tor, $drei, array( array( 'LM', 10, 43 ), array( 'DM', 36, 48 ), array( 'DM', 64, 48 ), array( 'RM', 90, 43 ), array( 'OM', 28, 26 ), array( 'OM', 72, 26 ), array( 'ST', 50, 10 ) ) ),
		'3-5-2'   => array_merge( $tor, $drei, array( array( 'LM', 10, 41 ), array( 'ZM', 30, 34 ), array( 'DM', 50, 48 ), array( 'ZM', 70, 34 ), array( 'RM', 90, 41 ), array( 'ST', 34, 12 ), array( 'ST', 66, 12 ) ) ),
		'4-2-3-1' => array_merge( $tor, $vier, array( array( 'DM', 34, 48 ), array( 'DM', 66, 48 ), array( 'LA', 13, 27 ), array( 'OM', 50, 30 ), array( 'RA', 87, 27 ), array( 'ST', 50, 10 ) ) ),
		'4-3-3'   => array_merge( $tor, $vier, array( array( 'DM', 50, 49 ), array( 'ZM', 27, 39 ), array( 'ZM', 73, 39 ), array( 'LA', 14, 18 ), array( 'ST', 50, 10 ), array( 'RA', 86, 18 ) ) ),
		'4-4-2'   => array_merge( $tor, $vier, array( array( 'LM', 11, 36 ), array( 'ZM', 36, 43 ), array( 'ZM', 64, 43 ), array( 'RM', 89, 36 ), array( 'ST', 34, 12 ), array( 'ST', 66, 12 ) ) ),
	);
}

/**
 * Das Spiel, für das man aufstellt: das nächste, das noch nicht angepfiffen ist.
 */
function dct_elf_spiel() {
	foreach ( dct_saison()['spiele'] ?? array() as $s ) {
		if ( ! $s['tore'] && $s['zeit'] > time() ) {
			return array( 'gegner' => $s['gegner'], 'zeit' => $s['zeit'], 'ort' => $s['heim'] ? 'im Borussia-Park' : 'auswärts' );
		}
	}
	$n = dct_naechstes_spiel();
	return $n && $n['zeit'] > time() ? $n : null;
}

function dct_elf_gegen() {
	$n = dct_elf_spiel();
	return $n ? 'gegen ' . dct_gegner_den( $n['gegner'] ) : '';
}

/**
 * Link zum Aufstellen, zum Beispiel beim nächsten Spiel. Leer, solange die Seite fehlt.
 */
function dct_elf_link( $text = 'Stell deine Elf auf' ) {
	$seite = dct_elf_seite();
	return $seite ? '<p><a class="pfeil" href="' . esc_url( get_permalink( $seite ) ) . '">' . esc_html( $text ) . '</a></p>' : '';
}
