<?php
/**
 * Seite „Wer trug die 10?“: jede Rückennummer seit 1995/96, der ersten Spielzeit mit festen Nummern, wer sie trug und wie viele Tore mit ihr fielen.
 * Quelle: die Kader in den Saisonartikeln der Wikipedia (CC BY-SA 4.0), deutsche, englische und italienische Fassung verglichen. daten/nummern.json
 * baut werkzeuge/nummern.py. Für die laufende Saison kommen die Nummern aus dem Kader dazu, damit ein Neuer sofort dabei ist.
 */
defined( 'ABSPATH' ) || exit;

const DCT_NUMMERN_AB    = 1995;
const DCT_NUMMERN_START = 10;
const DCT_NUMMERN_KURZ  = 8;

/** Spielzeit => Nummer => Kennungen. Wer nie für die Profis spielte, steht mit „=“ und seinem Namen da. */
function dct_nummern_kader() {
	static $aus = null;
	if ( null === $aus ) {
		$aus  = wp_json_file_decode( get_theme_file_path( 'daten/nummern.json' ), array( 'associative' => true ) )['zeit'] ?? array();
		$jetzt = dct_saison_beginn();
		$nach  = array_flip( dct_gladbacher_kader() );
		foreach ( dct_spieler_daten()['spieler'] as $id => $s ) {
			$wer = $nach[ $id ] ?? ( isset( dct_gladbacher()[ $id ] ) ? $id : '=' . $s['name'] );
			if ( $s['nr'] > 0 && ! in_array( $wer, $aus[ $jetzt ][ $s['nr'] ] ?? array(), true ) ) {
				$aus[ $jetzt ][ $s['nr'] ][] = $wer;
			}
		}
		ksort( $aus );
	}
	return $aus;
}

/** Nummer => Leute, der letzte zuerst: id, name, nach (so stünde er auf dem Trikot), jahre, tore. */
function dct_nummern() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	$tor = dct_nummern_treffer();
	foreach ( dct_nummern_kader() as $jahr => $nummern ) {
		foreach ( $nummern as $nr => $leute ) {
			foreach ( $leute as $wer ) {
				$e = dct_gladbacher()[ $wer ] ?? null;
				$n = $e ? $e['n'] : ltrim( $wer, '=' );
				$aus[ $nr ][ $wer ]          ??= array( 'id' => $e ? $wer : '', 'name' => $n, 'nach' => $e ? dct_gladbacher_nach( $e ) : dct_nummern_nach( $n ), 'jahre' => array(), 'tore' => 0 );
				$aus[ $nr ][ $wer ]['jahre'][] = (int) $jahr;
				$aus[ $nr ][ $wer ]['tore']   += $tor[ $jahr ][ $wer ] ?? 0;
			}
		}
	}
	foreach ( $aus as $nr => $leute ) {
		uasort( $leute, fn( $a, $b ) => array( end( $b['jahre'] ), $b['jahre'][0] ) <=> array( end( $a['jahre'] ), $a['jahre'][0] ) );
		$aus[ $nr ] = $leute;
	}
	ksort( $aus );
	return $aus;
}

/** Der Nachname eines Spielers, der nicht im Archiv steht. */
function dct_nummern_nach( $name ) {
	$teile = explode( ' ', $name );
	return (string) end( $teile );
}

/** Spielzeit => Kennung => Tore in allen Pflichtspielen. */
function dct_nummern_treffer() {
	$aus = array();
	$wer = dct_gladbacher_schuetzen();
	foreach ( dct_tor_liste() as $t ) {
		if ( $t['saison'] >= DCT_NUMMERN_AB && isset( $wer[ $t['wer'] ] ) ) {
			$aus[ $t['saison'] ][ $wer[ $t['wer'] ] ] = ( $aus[ $t['saison'] ][ $wer[ $t['wer'] ] ] ?? 0 ) + 1;
		}
	}
	return $aus;
}

/** „2009 bis 2012“, „seit 2025“, mit Lücke „2008/09 und 2012 bis 2016“. */
function dct_nummern_zeit( $jahre ) {
	$teile = array();
	$jetzt = dct_saison_beginn();
	foreach ( $jahre as $j ) {
		$letzte = array_key_last( $teile );
		if ( null !== $letzte && $teile[ $letzte ][1] === $j - 1 ) {
			$teile[ $letzte ][1] = $j;
		} else {
			$teile[] = array( $j, $j );
		}
	}
	return dct_aufzaehlung( array_map( fn( $t ) => $t[1] === $jetzt ? 'seit ' . $t[0] : ( $t[0] === $t[1] ? dct_torjaeger_zeit( $t[0] ) : $t[0] . ' bis ' . ( $t[1] + 1 ) ), $teile ) );
}

/** Die Adresse der Seite eines Spielers, leer ohne. */
function dct_nummern_url( $p ) {
	return $p['id'] ? dct_gladbacher_url( $p['id'] ) : dct_spieler_url( sanitize_title( $p['name'] ) );
}

/** „Zwölf Spieler trugen seit 1995 die 10. Zusammen schossen sie damit 213 Tore.“ Genauso in js/nummern.js. */
function dct_nummern_satz( $nr ) {
	$leute = dct_nummern()[ $nr ] ?? array();
	$tore  = array_sum( array_column( $leute, 'tore' ) );
	$einer = 1 === count( $leute );
	return ( $einer ? 'Nur einer trug' : dct_zahlwort( count( $leute ), true ) . ' Spieler trugen' ) . ' seit ' . DCT_NUMMERN_AB . " die $nr. "
		. ( $tore ? ( $einer ? 'Er schoss' : 'Zusammen schossen sie' ) . ' damit ' . ( 1 === $tore ? 'ein Tor' : dct_zahlwort( $tore ) . ' Tore' ) : ( $einer ? 'Ein Tor schoss er damit nicht' : 'Ein Tor schoss damit keiner' ) ) . '.';
}

/** Die Jahre, bei Spielern ohne Pflichtspiel mit dem Zusatz „nur im Kader“. */
function dct_nummern_wann( $p ) {
	return dct_nummern_zeit( $p['jahre'] ) . ( $p['id'] || end( $p['jahre'] ) === dct_saison_beginn() ? '' : ', nur im Kader' );
}

/** Eine Zeile der Liste neben dem Trikot. */
function dct_nummern_zeile( $p ) {
	$url  = dct_nummern_url( $p );
	$bild = $p['id'] ? dct_lager_gesicht( $p['id'] ) : '';
	return '<li>' . ( $bild ? $bild : '<span class="gesicht gesicht--ohne" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $p['nach'], 0, 1 ) ) ) . '</span>' )
		. '<span>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $p['name'] ) . '</a>' : '<b>' . esc_html( $p['name'] ) . '</b>' ) . '<small>' . esc_html( dct_nummern_wann( $p ) ) . '</small></span>'
		. ( $p['tore'] ? '<span class="rn__tore">' . esc_html( dct_menge( $p['tore'], 'Tor', 'Tore' ) ) . '</span>' : '' ) . '</li>';
}

/** Alles für js/nummern.js. */
function dct_nummern_js() {
	$aus  = array();
	$kurz = fn( $url ) => str_replace( home_url(), '', $url );
	foreach ( dct_nummern() as $nr => $leute ) {
		foreach ( $leute as $p ) {
			$f            = $p['id'] ? dct_lager_gesicht_foto( $p['id'] ) : null;
			$aus[ $nr ][] = array( $p['name'], $p['nach'], $kurz( dct_nummern_url( $p ) ), dct_nummern_wann( $p ), $p['tore'], $f ? $kurz( dct_lager_url( $f, '160' ) ) : '' );
		}
	}
	return array( 'ab' => DCT_NUMMERN_AB, 'start' => DCT_NUMMERN_START, 'kurz' => DCT_NUMMERN_KURZ, 'nummern' => $aus );
}

/** Das Trikot von hinten: weiß, ohne Wappen und Streifen, mit Namen und Nummer. */
function dct_nummern_trikot( $name, $nr ) {
	return '<svg class="rn__trikot" viewBox="0 0 400 440" role="img" aria-label="' . esc_attr( "Weißes Trikot von hinten: $name, Nummer $nr" ) . '">' . dct_nummern_stoff( $name, $nr ) . '</svg>';
}

/** Der Stoff allein, für das große Trikot und die Kachel. */
function dct_nummern_stoff( $name, $nr ) {
	return '<path class="rn__stoff" d="M138 34 66 62 8 158 68 198 96 160V416H304V160L332 198 392 158 334 62 262 34Q200 58 138 34Z"/>'
		. '<path class="rn__naht" d="M138 34Q200 76 262 34M96 160 104 92M304 160 296 92M20 150 74 187M380 150 326 187M96 402H304"/>'
		. ( $name ? '<text class="rn__name" x="200" y="138" style="--l:' . dct_nummern_breite( $name ) . '">' . esc_html( mb_strtoupper( $name ) ) . '</text>' : '' )
		. '<text class="rn__zahl" x="200" y="346">' . (int) $nr . '</text>';
}

/** Wie groß der Name auf dem Trikot sein darf, 1 ist die volle Größe. Genauso in js/nummern.js. */
function dct_nummern_breite( $name ) {
	return (string) round( min( 1, 8 / max( 1, mb_strlen( $name ) ) ), 3 );
}

/** Nummer => array( Tore, Leute mit Tor, der beste zuerst ), die erfolgreichste Nummer zuerst. */
function dct_nummern_tore() {
	$aus = array();
	foreach ( dct_nummern() as $nr => $leute ) {
		$mit = array_filter( $leute, fn( $p ) => $p['tore'] );
		uasort( $mit, fn( $a, $b ) => $b['tore'] <=> $a['tore'] );
		if ( $mit ) {
			$aus[ $nr ] = array( array_sum( array_column( $mit, 'tore' ) ), $mit );
		}
	}
	uasort( $aus, fn( $a, $b ) => $b[0] <=> $a[0] );
	return $aus;
}

/** Kennung => array( Nummer => Spielzeiten ), für die Seiten der Spieler und die Zahlen unten. */
function dct_nummern_leute() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_nummern() as $nr => $leute ) {
			foreach ( $leute as $wer => $p ) {
				$aus[ $wer ][ $nr ] = $p['jahre'];
			}
		}
		foreach ( $aus as $wer => $n ) {
			uasort( $n, fn( $a, $b ) => $a[0] <=> $b[0] );
			$aus[ $wer ] = $n;
		}
	}
	return $aus;
}

/** Wer seiner Nummer am längsten treu blieb: array( Nummer, Spieler ), zehn Spielzeiten und mehr. */
function dct_nummern_treue( $ab = 10 ) {
	$aus = array();
	foreach ( dct_nummern() as $nr => $leute ) {
		foreach ( $leute as $p ) {
			if ( count( $p['jahre'] ) >= $ab ) {
				$aus[] = array( $nr, $p );
			}
		}
	}
	usort( $aus, fn( $a, $b ) => array( count( $b[1]['jahre'] ), $a[1]['jahre'][0] ) <=> array( count( $a[1]['jahre'] ), $b[1]['jahre'][0] ) );
	return $aus;
}

/** Die letzte Spielzeit, in der jemand diese Nummer trug, 0 ohne. */
function dct_nummern_zuletzt( $nr ) {
	return max( array( 0, ...array_map( fn( $p ) => end( $p['jahre'] ), array_values( dct_nummern()[ $nr ] ?? array() ) ) ) );
}

/** Für den Steckbrief: „24“, „41, dann 21, dann 1“, wer schon vor 1995 kam mit dem Zusatz „seit 1995“. */
function dct_nummern_pass( $e ) {
	$n = array_keys( dct_nummern_leute()[ $e['id'] ] ?? array() );
	return $n ? implode( ', dann ', $n ) . ( $e['j'] && min( $e['j'] ) < DCT_NUMMERN_AB ? ' (seit ' . DCT_NUMMERN_AB . ')' : '' ) : '';
}

/** Im Steckbrief der Weg zu seiner letzten Nummer, leer ohne die Seite. */
function dct_nummern_verweis( $id ) {
	$seite = dct_seite_url( 'rueckennummern' );
	$nr    = array_key_last( dct_nummern_leute()[ $id ] ?? array() );
	return $seite && $nr ? '<br><a href="' . esc_url( $seite . '#' . $nr ) . '">' . esc_html( count( dct_nummern()[ $nr ] ) > 1 ? "Wer die $nr noch trug" : "Der Einzige mit der $nr" ) . '</a>' : '';
}

/** Das Bild für Kacheln: drei Trikots nebeneinander, in der Mitte die Nummer mit den meisten Toren. */
function dct_nummern_silhouette() {
	$n   = array_slice( array_keys( dct_nummern_tore() ), 0, 3 );
	$svg = '<svg class="silhouette rn__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false"><rect width="160" height="90"/>';
	foreach ( array( 1 => -7, 2 => 79, 0 => 36 ) as $i => $x ) {
		$svg .= isset( $n[ $i ] ) ? '<g transform="translate(' . $x . ' ' . ( $i ? -2 : -7 ) . ') scale(.22)">' . dct_nummern_stoff( '', $n[ $i ] ) . '</g>' : '';
	}
	return $svg . '</svg>';
}

/** Woher die Nummern kommen und was fehlt. */
function dct_nummern_quelle() {
	$mit  = array_sum( array_column( dct_nummern_tore(), 0 ) );
	$alle = array_sum( array_map( 'array_sum', dct_nummern_treffer() ) );
	return 'Die Nummern stehen in den Kadern der Wikipedia-Artikel zu Gladbachs Spielzeiten, verglichen sind die deutsche, die englische und die italienische Fassung (<a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de">CC BY-SA 4.0</a>). '
		. 'Gezählt sind Tore in allen Pflichtspielen. Wer mitten in der Saison ging, fehlt in manchem Kader'
		. ( $alle > $mit ? ', deshalb ist bei ' . dct_zahlwort( $alle - $mit ) . ' von ' . dct_zuschauer_zahl( $alle ) . ' Toren die Nummer des Schützen offen' : '' ) . '.';
}
