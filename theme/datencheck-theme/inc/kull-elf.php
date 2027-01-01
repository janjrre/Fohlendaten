<?php
/**
 * Wer in den Spielen aus der Kull auf dem Platz stand. Die Aufstellungen liegen in daten/kull-elf.json (werkzeuge/kull_elf.py)
 * und gehören über das Datum im Feld fd_tag zu ihrer Geschichte. Mit jeder neuen Geschichte wächst die Tabelle von selbst.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Die Spiele, deren Geschichte schon erschienen ist, das älteste zuerst.
 */
function dct_elf_spiele() {
	static $liste = null;
	if ( $liste === null ) {
		$daten = wp_json_file_decode( get_template_directory() . '/daten/kull-elf.json', array( 'associative' => true ) );
		$liste = array();
		foreach ( dct_kull_geschichten() as $p ) {
			$tag = dct_feld( $p, 'tag' );
			if ( isset( $daten[ $tag ] ) ) {
				$liste[ $tag ] = $daten[ $tag ] + array( 'post' => $p->ID, 'tag' => $tag, 'jahr' => substr( $tag, 0, 4 ), 'zeit' => strtotime( $daten[ $tag ]['spiel'] . ' 12:00 UTC' ) );
			}
		}
		ksort( $liste );
		$liste = array_values( $liste );
	}
	return $liste;
}

/**
 * Alle Namen mit ihren Spielen: array( Name => array( Nummer des Spiels => 'elf', 'ein' oder 'trainer' ) ).
 */
function dct_elf_leute() {
	static $leute = null;
	if ( $leute === null ) {
		$leute = array();
		foreach ( dct_elf_spiele() as $i => $s ) {
			foreach ( $s['elf'] as $n ) {
				$leute[ $n ][ $i ] = 'elf';
			}
			foreach ( $s['ein'] as $e ) {
				$leute[ $e[0] ][ $i ] = 'ein';
			}
			$leute[ $s['trainer'] ][ $i ] = 'trainer';
		}
	}
	return $leute;
}

/**
 * „Ulrik le Fevre“ wird zu array( 'Ulrik', 'le Fevre' ).
 */
function dct_elf_name( $name ) {
	return preg_match( '/^(.+?) ((?:\p{Ll}+ )*\S+)$/u', $name, $m ) ? array( $m[1], $m[2] ) : array( '', $name );
}

/**
 * In welchen anderen Jahren jemand dabei war: „auch 1985, als Spieler 1967, April 1971“. Gibt es zwei Spiele aus einem Jahr, steht der Monat dabei.
 */
function dct_elf_auch( $name, $nummer ) {
	$spiele  = dct_elf_spiele();
	$rollen  = dct_elf_leute()[ $name ];
	$trainer = 'trainer' === $rollen[ $nummer ];
	$jahre   = array( array(), array() );
	$oft     = array_count_values( array_column( $spiele, 'jahr' ) );
	foreach ( $rollen as $i => $rolle ) {
		if ( $i !== $nummer ) {
			$jahre[ ( 'trainer' === $rolle ) === $trainer ? 0 : 1 ][ $spiele[ $i ]['jahr'] ][] = $oft[ $spiele[ $i ]['jahr'] ] > 1 ? DCT_MONATE_KURZ[ (int) substr( $spiele[ $i ]['tag'], 5, 2 ) ] . "\u{a0}" : '';
		}
	}
	$jahre = array_map( fn( $j ) => implode( ', ', array_map( fn( $jahr, $monate ) => ( count( $monate ) > 1 ? "zweimal\u{a0}" : $monate[0] ) . $jahr, array_keys( $j ), $j ) ), $jahre );
	return implode( ', ', array_filter( array( $jahre[0] ? 'auch ' . $jahre[0] : '', $jahre[1] ? ( $trainer ? "als\u{a0}Spieler " : "als\u{a0}Trainer " ) . $jahre[1] : '' ) ) );
}

/** Das kleine Porträt neben dem Namen, ohne Foto der Anfangsbuchstabe. Mit $jahr geht es um den Trainer von damals. */
function dct_elf_gesicht( $name, $jahr = 0 ) {
	$id   = dct_namen()[ $name ] ?? '';
	$bild = $jahr ? dct_lager_gesicht_trainer( $name, $jahr ) : ( $id ? dct_lager_gesicht( $id ) : '' );
	return $bild ? $bild : '<span class="gesicht gesicht--ohne" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( dct_elf_name( $name )[1], 0, 1 ) ) ) . '</span>';
}

/**
 * Die Mannschaft unter einer Geschichte. Leer, wenn es zu dem Spiel keine Aufstellung gibt.
 */
function dct_elf_mannschaft( $post ) {
	$nummer = array_search( $post->ID, array_column( dct_elf_spiele(), 'post' ), true );
	if ( false === $nummer ) {
		return '';
	}
	$s    = dct_elf_spiele()[ $nummer ];
	$feld = function ( $name, $davor = '', $trainer = false ) use ( $nummer, $s ) {
		list( $vor, $nach ) = dct_elf_name( $name );
		$auch               = dct_elf_auch( $name, $nummer );
		$url                = dct_namen_url( $name, $trainer );
		$wer                = '<span>' . ( $trainer ? 'Trainer ' : '' ) . esc_html( $vor ) . '</span> <b>' . esc_html( $nach ) . '</b>';
		return '<li>' . ( $davor ? '<small class="mannschaft__wann">' . esc_html( $davor ) . '</small>' : '' ) . dct_elf_gesicht( $name, $trainer ? (int) $s['jahr'] : 0 )
			. ( $url ? '<a href="' . esc_url( $url ) . '">' . $wer . '</a>' : '<p>' . $wer . '</p>' ) . ( $auch ? '<small>' . esc_html( $auch ) . '</small>' : '' ) . '</li>';
	};
	$html = '<section class="kull mannschaft" aria-labelledby="elf-titel"><div class="kull__innen"><h2 class="ueberschrift" id="elf-titel">' . esc_html( ( $s['titel'] ?? 'Die Elf vom ' ) . wp_date( 'j. F Y', $s['zeit'] ) ) . '</h2>' . ( count( dct_elf_spiele() ) > 1 ? '<p class="kull__text">Unter den Namen steht, in welchen anderen Spielen aus der Kull sie dabei waren.</p>' : '' ) . '<ol>'
		. implode( '', array_map( $feld, $s['elf'] ) ) . $feld( $s['trainer'], '', true ) . '</ol>';
	if ( $s['ein'] ) {
		$html .= '<h3>Eingewechselt</h3><ol>';
		foreach ( $s['ein'] as $e ) {
			$html .= $feld( $e[0], $e[2] . '. Minute, für ' . dct_elf_name( $e[1] )[1] );
		}
		$html .= '</ol>';
	}
	$kat = dct_kategorie( 'kull' );
	return $html . '<p class="mannschaft__quelle">Aufstellung: <a href="' . esc_url( $s['quelle'][1] ) . '" rel="noopener">' . esc_html( $s['quelle'][0] ) . '</a>.' . dct_lager_portraet_satz() . '</p>'
		. ( $kat && dct_elf_dabei() ? dct_wege( array( array( get_category_link( $kat ) . '#dabei', 'Wer in welchem Spiel dabei war' ) ) ) : '' ) . '</div></section>';
}

/**
 * „Wer war dabei?“ auf der Seite „Aus der Kull“: eine Zeile je Name, eine Spalte je Spiel. Erst ab drei Spielen.
 */
function dct_elf_dabei() {
	$spiele = dct_elf_spiele();
	$alle   = dct_elf_leute();
	$oft    = array_filter( $alle, fn( $r ) => count( $r ) > 1 );
	if ( count( $spiele ) < 3 || ! $oft ) {
		return '';
	}
	// Wer zuerst kam, steht oben. So wandern die Linien von links oben nach rechts unten.
	uksort( $oft, fn( $a, $b ) => array( array_key_first( $alle[ $a ] ), array_key_last( $alle[ $a ] ), dct_elf_name( $a )[1] ) <=> array( array_key_first( $alle[ $b ] ), array_key_last( $alle[ $b ] ), dct_elf_name( $b )[1] ) );
	$n      = count( $spiele );
	$rollen = array( 'elf' => 'von Anfang an', 'ein' => 'eingewechselt', 'trainer' => 'Trainer' );
	$html   = '<section class="dabei" id="dabei" aria-labelledby="dabei-titel"><h2 class="ueberschrift" id="dabei-titel">Wer war dabei?</h2><p class="kull__text">' . esc_html( dct_elf_satz() ) . '</p>'
		. '<ul class="dabei__legende" aria-hidden="true"><li><i class="da da--elf"></i>von Anfang an</li><li><i class="da da--ein"></i>eingewechselt</li><li><i class="da da--trainer">T</i>Trainer</li><li><i class="dabei__linie"></i>vom ersten bis zum letzten Spiel</li></ul>'
		. '<div class="dabei__tafel rolle"><table style="--n:' . $n . '"><caption class="screen-reader-text">Spieler und Trainer, die in mehr als einem dieser Spiele dabei waren</caption><thead><tr><th scope="col"><span class="screen-reader-text">Name</span></th>';
	foreach ( $spiele as $s ) {
		$html .= '<th scope="col"><div><b><span>' . esc_html( substr( $s['jahr'], 0, 2 ) ) . '</span>' . esc_html( substr( $s['jahr'], 2 ) ) . '</b> <small>' . esc_html( $s['gegner'] ) . '</small></div></th>';
	}
	$html .= '</tr></thead><tbody>';
	foreach ( $oft as $name => $r ) {
		list( $vor, $nach ) = dct_elf_name( $name );
		$url   = dct_namen_url( $name );
		$html .= '<tr><th scope="row">' . ( $url ? '<a href="' . esc_url( $url ) . '">' : '' ) . '<span>' . esc_html( $vor ) . ' </span>' . esc_html( $nach ) . ( $url ? '</a>' : '' ) . '</th>';
		for ( $i = 0; $i < $n; $i++ ) {
			$von   = array_key_first( $r );
			$bis   = array_key_last( $r );
			$linie = $i === $von ? 'ist-anfang' : ( $i === $bis ? 'ist-ende' : ( $i > $von && $i < $bis ? 'ist-mitte' : '' ) );
			$html .= '<td' . ( $linie ? ' class="' . $linie . '"' : '' ) . '>' . ( isset( $r[ $i ] ) ? '<i class="da da--' . $r[ $i ] . '" aria-hidden="true">' . ( 'trainer' === $r[ $i ] ? 'T' : '' ) . '</i><span class="screen-reader-text">' . $rollen[ $r[ $i ] ] . '</span>' : '' ) . '</td>';
		}
		$html .= '</tr>';
	}
	$quellen = array();
	foreach ( $spiele as $s ) {
		$dfb = 'DFB-Datencenter' === $s['quelle'][0];
		$quellen[ $s['quelle'][0] ] = '<a href="' . esc_url( $dfb ? 'https://datencenter.dfb.de/' : $s['quelle'][1] ) . '" rel="noopener">' . esc_html( $s['quelle'][0] ) . '</a>' . ( $dfb ? '' : ' (' . esc_html( $s['gegner'] ) . ')' );
	}
	return $html . '</tbody></table></div><p class="mannschaft__quelle">Die Linie heißt nicht, dass jemand die ganze Zeit in Gladbach war. Aufstellungen: ' . dct_aufzaehlung( array_values( $quellen ) ) . '</p></section>';
}

/**
 * Der Satz über der Tabelle. Er rechnet sich aus den Aufstellungen, damit er auch nach der nächsten Geschichte stimmt.
 */
function dct_elf_satz() {
	$alle   = dct_elf_leute();
	$n      = count( dct_elf_spiele() );
	$oft    = count( array_filter( $alle, fn( $r ) => count( $r ) > 1 ) );
	$hoechst = max( array_map( 'count', $alle ) );
	$vorn   = array_filter( $alle, fn( $r ) => count( $r ) === $hoechst );
	$satz   = count( $alle ) . ' Namen stehen in den Aufstellungen dieser ' . dct_zahlwort( $n ) . ' Spiele, ' . dct_zahlwort( $oft ) . ' davon in mehr als einer.';
	if ( 1 === count( $vorn ) ) {
		$z     = array_count_values( array_map( fn( $r ) => 'trainer' === $r ? 'Trainer' : 'Spieler', reset( $vorn ) ) );
		$teile = array();
		foreach ( $z as $rolle => $mal ) {
			$teile[] = dct_mal( $mal ) . ' als ' . $rolle;
		}
		return $satz . ' Am häufigsten kommt ' . array_key_first( $vorn ) . ' vor: ' . implode( ' und ', $teile ) . '.';
	}
	if ( count( $vorn ) > 6 ) {
		return $satz;
	}
	return $satz . ( $hoechst === $n ? ' Jedes Mal dabei waren ' : ' ' . dct_mal( $hoechst, true ) . ' dabei waren ' ) . dct_aufzaehlung( array_keys( $vorn ) ) . '.';
}
