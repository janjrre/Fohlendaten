<?php
/**
 * Seite „Auf dem Papier“ (/auf-dem-papier/): auf welchem Platz Gladbach und der Gegner vor dem Spiel standen und wie es ausging.
 * Gladbachs Plätze kommen aus dct_wostand(), die der Gegner aus daten/papier.json (gebaut mit werkzeuge/papier.py), für die laufende
 * Saison rechnet dct_papier_jetzt(). js/papier.js schreibt dieselben Sätze. Wer hier etwas ändert, ändert es dort mit.
 */
defined( 'ABSPATH' ) || exit;

/** Ab diesem Spieltag zählt ein Spiel mit. Vorher sagt die Tabelle wenig. */
const DCT_PAPIER_AB = 6;
/** So viele Plätze hat das Bild. 1991/92 gab es 20 Vereine, wer auf 19 oder 20 stand, steht hier bei 18. */
const DCT_PAPIER_PLAETZE = 18;
/** So viele Spiele stehen gleich in der Liste, die anderen nach einem Druck auf die Taste. */
const DCT_PAPIER_KURZ = 6;

/** Platz des Gegners vor jedem Ligaspiel der laufenden Saison, vor dem ersten steht 0. */
function dct_papier_jetzt() {
	$l      = dct_liga();
	$tafeln = dct_tafeln_jetzt();
	$aus    = array();
	$wir    = $l ? array_values( array_filter( $l['spiele'], fn( $s ) => DCT_VEREIN === $s['heim'] || DCT_VEREIN === $s['gast'] ) ) : array();
	foreach ( $wir as $i => $s ) {
		$aus[] = $i ? 1 + (int) array_search( DCT_VEREIN === $s['heim'] ? $s['gast'] : $s['heim'], $tafeln[ $i - 1 ], true ) : 0;
	}
	return $aus;
}

/** Jedes Ligaspiel ab dem zweiten, auch in der zweiten Liga: Tag => jahr, liga, nr (Spieltag), wir, die (Plätze vorher) und spiel. */
function dct_papier_alle() {
	static $alle = null;
	if ( null !== $alle ) {
		return $alle;
	}
	$alle   = array();
	$gegner = wp_json_file_decode( get_theme_file_path( 'daten/papier.json' ), array( 'associative' => true ) )['gegner'] ?? array();
	foreach ( dct_wostand() as $z ) {
		$die = $gegner[ $z['j'] ] ?? dct_papier_jetzt();
		foreach ( count( $die ) === count( $z['s'] ) ? $z['s'] : array() as $i => $s ) {
			if ( $i && $die[ $i ] ) {
				$alle[ dct_tag( $s['datum'] ) ] = array( 'jahr' => $z['j'], 'liga' => $z['l'], 'nr' => $i + 1, 'wir' => $z['p'][ $i - 1 ], 'die' => $die[ $i ], 'spiel' => $s );
			}
		}
	}
	return $alle;
}

/** Die Spiele auf der Seite: Bundesliga, ab dem sechsten Spieltag. */
function dct_papier_spiele() {
	return array_filter( dct_papier_alle(), fn( $p ) => 1 === $p['liga'] && $p['nr'] >= DCT_PAPIER_AB );
}

/** array( Siege, Remis, Niederlagen ) */
function dct_papier_bilanz( $liste ) {
	$b = array( 0, 0, 0 );
	foreach ( $liste as $p ) {
		++$b[ 1 - ( $p['spiel']['tore'] <=> $p['spiel']['gegen'] ) ];
	}
	return $b;
}

/** Alle Paarungen: Gladbachs Platz => Platz des Gegners => Spiele, das jüngste zuerst. */
function dct_papier_felder() {
	$f = array();
	foreach ( array_reverse( dct_papier_spiele(), true ) as $tag => $p ) {
		$f[ min( DCT_PAPIER_PLAETZE, $p['wir'] ) ][ min( DCT_PAPIER_PLAETZE, $p['die'] ) ][ $tag ] = $p;
	}
	return $f;
}

/** Die Paarung des nächsten Ligaspiels: array( Platz, Platz, Spiel ). Gibt es keine, das Spiel vom 23. April 2011 gegen Dortmund. */
function dct_papier_start() {
	$plaetze = array_flip( array_column( dct_saison()['tabelle'] ?? array(), 'id' ) );
	foreach ( dct_zettel_kommende() as $s ) {
		if ( ! $s['pokal'] && isset( $plaetze[ DCT_VEREIN ], $plaetze[ $s['gegner_id'] ] ) && $plaetze[ DCT_VEREIN ] < DCT_PAPIER_PLAETZE && $plaetze[ $s['gegner_id'] ] < DCT_PAPIER_PLAETZE && (int) $s['nummer'] >= DCT_PAPIER_AB ) {
			return array( $plaetze[ DCT_VEREIN ] + 1, $plaetze[ $s['gegner_id'] ] + 1, $s );
		}
	}
	return array( 18, 1, null );
}

/** „Erster“, „Zwölfter“, „13.“, mit $den „Ersten“, „Zwölften“, „13.“ */
function dct_papier_wort( $platz, $den = false ) {
	$wort = dct_platz_wort( $platz, 99 );
	return $den && str_ends_with( $wort, 'r' ) ? substr( $wort, 0, -1 ) . 'n' : $wort;
}

/** „Als 18. spielte Gladbach sechsmal gegen den Vierten: ein Sieg, ein Remis und vier Niederlagen.“ */
function dct_papier_satz( $wir, $die, $b ) {
	$n = array_sum( $b );
	if ( ! $n ) {
		return $wir === $die ? "Beide auf Platz\u{a0}$wir? Das gibt es nur, wenn Punkte und Tore gleich sind. Bisher kam es nicht vor." : 'Als ' . dct_papier_wort( $wir ) . ' hat Gladbach noch nie gegen den ' . dct_papier_wort( $die, true ) . ' gespielt.';
	}
	$art   = array( array( 'ein Sieg', 'Siege' ), array( 'ein Remis', 'Remis' ), array( 'eine Niederlage', 'Niederlagen' ) );
	$teile = array();
	foreach ( $b as $i => $z ) {
		if ( $z ) {
			$teile[] = 1 === $z ? $art[ $i ][0] : dct_zahlwort( $z ) . ' ' . $art[ $i ][1];
		}
	}
	return 'Als ' . dct_papier_wort( $wir ) . ' spielte Gladbach ' . dct_mal( $n ) . ' gegen den ' . dct_papier_wort( $die, true ) . ': ' . dct_aufzaehlung( $teile ) . '.';
}

/** Der Zusatz unter der Liste, wenn ein Spiel aus der Saison mit 20 Vereinen dabei ist, in dem einer der beiden auf Platz 19 oder 20 stand. */
function dct_papier_zwanzig( $liste ) {
	return array_filter( $liste, fn( $p ) => max( $p['wir'], $p['die'] ) > DCT_PAPIER_PLAETZE ) ? '1991/92 gab es 20 Vereine. Platz 19 und 20 zählen hier als 18.' : '';
}

/** „3:2 gegen Bayern“ mit Link auf den Spielbericht. */
function dct_papier_link( $p ) {
	$url  = dct_zettel_am( $p['spiel']['datum'] );
	$text = esc_html( $p['spiel']['tore'] . ':' . $p['spiel']['gegen'] . ' ' . dct_gegen( $p['spiel'] ) );
	return $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : $text;
}

/** Drei Paarungen zum Ausprobieren unter dem Bild: array( Adresse, Paarung, was dabei herauskam ). */
function dct_papier_proben() {
	$felder = dct_papier_felder();
	$aus    = array();
	foreach ( array( array( 1, DCT_PAPIER_PLAETZE, 'Der Erste gegen den Letzten' ), array( DCT_PAPIER_PLAETZE, 1, 'Der Letzte gegen den Ersten' ) ) as list( $wir, $die, $text ) ) {
		$liste = $felder[ $wir ][ $die ] ?? array();
		if ( $liste ) {
			$s     = dct_papier_bilanz( $liste )[0];
			$aus[] = array( "#$wir-$die", $text, ( 1 === count( $liste ) ? 'Ein Spiel' : dct_zahlwort( count( $liste ), true ) . ' Spiele' ) . ', ' . ( $s > 1 ? dct_zahlwort( $s ) . ' Siege' : ( $s ? 'ein Sieg' : 'kein Sieg' ) ) );
		}
	}
	for ( $i = 1; $i <= DCT_PAPIER_PLAETZE; $i++ ) {
		if ( ! empty( $felder[ $i ][ $i ] ) ) {
			$s     = reset( $felder[ $i ][ $i ] )['spiel'];
			$aus[] = array( "#$i-$i", 'Beide auf Platz ' . $i, 'Punkt- und torgleich, ' . ( 1 === count( $felder[ $i ][ $i ] ) ? '' : 'zuletzt ' ) . $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) . ' ' . wp_date( 'Y', $s['datum'] ) );
			break;
		}
	}
	return $aus;
}

/** Eine Zeile unter dem Satz: Ausgang als Farbe, Ergebnis mit Link, Tag. */
function dct_papier_zeile( $p ) {
	return '<li class="ist-' . array( 'n', 'u', 's' )[ 1 + ( $p['spiel']['tore'] <=> $p['spiel']['gegen'] ) ] . '">' . dct_papier_link( $p ) . ' <span>' . esc_html( wp_date( 'j. F Y', $p['spiel']['datum'] ) ) . '</span></li>';
}

/** Das Bild: 18 mal 18 Felder auf Karopapier. Je mehr Spiele, desto größer das Feld, von links Siege, Remis, Niederlagen. */
function dct_papier_bild() {
	$pfad   = array( '', '', '' );
	$felder = dct_papier_felder();
	$meist  = max( 1, ...array_map( fn( $z ) => max( array_map( 'count', $z ) ), $felder ) );
	foreach ( $felder as $y => $zeile ) {
		foreach ( $zeile as $x => $liste ) {
			$n    = count( $liste );
			$g    = round( 0.4 + 0.5 * sqrt( $n / $meist ), 3 );
			$von  = $x + ( 1 - $g ) / 2;
			$oben = round( $y + ( 1 - $g ) / 2, 3 );
			foreach ( dct_papier_bilanz( $liste ) as $i => $z ) {
				$b           = $g * $z / $n;
				$pfad[ $i ] .= $z ? 'M' . round( $von, 3 ) . " {$oben}h" . round( $b, 3 ) . "v{$g}h-" . round( $b, 3 ) . 'z' : '';
				$von        += $b;
			}
		}
	}
	return '<svg viewBox="0 0 19 19" aria-hidden="true" focusable="false"><path class="ist-s" d="' . $pfad[0] . '"/><path class="ist-u" d="' . $pfad[1] . '"/><path class="ist-n" d="' . $pfad[2] . '"/></svg>';
}

/** Für das Skript: Vereine (gegen, bei, Kurzname in der Adresse) und je Spiel Gladbachs Platz, Platz des Gegners, Verein mal zwei und 1 für ein Heimspiel, Tore, Gegentore, Tag. */
function dct_papier_js() {
	$vereine = array();
	$spiele  = array();
	foreach ( dct_papier_felder() as $wir => $zeile ) {
		foreach ( $zeile as $die => $liste ) {
			foreach ( $liste as $tag => $p ) {
				$s = $p['spiel'];
				if ( ! isset( $vereine[ $s['gegner'] ] ) ) {
					$url                     = basename( untrailingslashit( dct_zettel_am( $s['datum'] ) ) );
					$vereine[ $s['gegner'] ] = array( count( $vereine ), dct_gegen( array( 'heim' => true ) + $s ), dct_gegen( array( 'heim' => false ) + $s ), $url ? preg_replace( $s['heim'] ? '/^gladbach-/' : '/-gladbach$/', '', $url ) : '' );
				}
				array_push( $spiele, $wir, $die, 2 * $vereine[ $s['gegner'] ][0] + ( $s['heim'] ? 1 : 0 ), $s['tore'], $s['gegen'], $tag );
			}
		}
	}
	$start   = dct_papier_start();
	$zwanzig = array_keys( array_filter( dct_papier_spiele(), fn( $p ) => '' !== dct_papier_zwanzig( array( $p ) ) ) );
	return array( 'zwanzig' => $zwanzig, 'plaetze' => DCT_PAPIER_PLAETZE, 'kurz' => DCT_PAPIER_KURZ, 'start' => array( $start[0], $start[1] ), 'vereine' => array_map( fn( $v ) => array_slice( $v, 1 ), array_values( $vereine ) ), 'spiele' => $spiele );
}

/** Punkte pro Spiel nach dem Abstand in der Tabelle: array( Text, zu Hause, auswärts, Spiele zu Hause, Spiele auswärts ). Ein Sieg zählt immer drei Punkte. */
function dct_papier_abstand() {
	$stufen = array(
		'10 Plätze oder mehr über Gladbach'  => array( -99, -10 ),
		'5 bis 9 Plätze über Gladbach'       => array( -9, -5 ),
		'1 bis 4 Plätze über Gladbach'       => array( -4, -1 ),
		'1 bis 4 Plätze unter Gladbach'      => array( 1, 4 ),
		'5 bis 9 Plätze unter Gladbach'      => array( 5, 9 ),
		'10 Plätze oder mehr unter Gladbach' => array( 10, 99 ),
	);
	$aus    = array();
	foreach ( $stufen as $text => list( $von, $bis ) ) {
		$zeile = array( $text );
		$n     = array();
		foreach ( array( true, false ) as $heim ) {
			$liste   = array_filter( dct_papier_spiele(), fn( $p ) => (bool) $p['spiel']['heim'] === $heim && $p['die'] - $p['wir'] >= $von && $p['die'] - $p['wir'] <= $bis );
			$b       = dct_papier_bilanz( $liste );
			$zeile[] = $liste ? ( 3 * $b[0] + $b[1] ) / count( $liste ) : 0;
			$n[]     = count( $liste );
		}
		$aus[] = array_merge( $zeile, $n );
	}
	return $aus;
}

/** Die Siege gegen viel besser oder die Niederlagen gegen viel schlechter platzierte Gegner, der größte Abstand zuerst. */
function dct_papier_irrtum( $siege, $n = 10 ) {
	$weit  = fn( $p ) => $siege ? $p['wir'] - $p['die'] : $p['die'] - $p['wir'];
	$liste = array_filter( dct_papier_spiele(), fn( $p ) => ( $siege ? 1 : -1 ) === ( $p['spiel']['tore'] <=> $p['spiel']['gegen'] ) );
	usort( $liste, fn( $a, $b ) => array( $weit( $b ), $siege ? $a['die'] : $a['wir'], $b['spiel']['datum'] ) <=> array( $weit( $a ), $siege ? $b['die'] : $b['wir'], $a['spiel']['datum'] ) );
	return array_slice( $liste, 0, $n );
}

/** Alle Spiele gegen den Tabellenführer der Bundesliga, das älteste zuerst. */
function dct_papier_erste() {
	return array_filter( dct_papier_spiele(), fn( $p ) => 1 === $p['die'] );
}

/** Die Zeile im Spielbericht: wo der Gegner vorher stand und wie oft es diese Paarung gab. */
function dct_papier_fakt( $z ) {
	$p = ! $z['pokal'] && $z['tore'] ? dct_papier_alle()[ dct_tag( $z['zeit'] ) ] ?? null : null;
	if ( ! $p || dct_zettel_kurz( $z ) !== dct_zettel_kurz( array( 'pokal' => false ) + $p['spiel'] ) ) {
		return array();
	}
	$seite = dct_seite_url( 'auf-dem-papier' );
	$x     = min( DCT_PAPIER_PLAETZE, $p['wir'] );
	$y     = min( DCT_PAPIER_PLAETZE, $p['die'] );
	$liste = 2 === $p['liga'] || $p['nr'] < DCT_PAPIER_AB ? array() : dct_papier_felder()[ $x ][ $y ] ?? array();
	$wer   = dct_gegner_heute( dct_archiv_verein( $z['gegner'] ) ?: $z['gegner'] );
	$satz  = 'Nach dem Spieltag davor war' . ( $p['wir'] === $p['die'] ? 'en beide ' : ' ' . $wer . ' ' . dct_papier_wort( $p['die'] ) . ' und Gladbach ' ) . dct_papier_wort( $p['wir'] ) . ( 2 === $p['liga'] ? ' der zweiten Liga' : '' ) . '.';
	// Wer 1991/92 auf Platz 19 oder 20 stand, zählt auf der Seite als 18. Der Link hieße dann anders als der Satz.
	return array( $p['die'] . '.', 'Platz des Gegners', $satz, $seite && count( $liste ) > 1 && max( $p['wir'], $p['die'] ) <= DCT_PAPIER_PLAETZE ? "$seite#$x-$y" : '', dct_papier_wort( $x ) . ' gegen ' . dct_papier_wort( $y ) . ': alle ' . dct_zahlwort( count( $liste ) ) . ' Spiele' );
}

/** Die Zeile unter dem Vergleich vor dem nächsten Ligaspiel: „Als Achtzehnter gegen den Vierten: sechs Spiele, zwei Siege“ */
function dct_papier_hinweis( $z ) {
	list( $wir, $die, $s ) = dct_papier_start();
	$seite = dct_seite_url( 'auf-dem-papier' );
	$b     = dct_papier_bilanz( dct_papier_felder()[ $wir ][ $die ] ?? array() );
	$n     = array_sum( $b );
	if ( ! $seite || ! $s || $s['zeit'] !== $z['zeit'] || $n < 2 ) {
		return '';
	}
	return '<p><a class="pfeil" href="' . esc_url( "$seite#$wir-$die" ) . '">' . esc_html( 'Als ' . dct_papier_wort( $wir ) . ' gegen den ' . dct_papier_wort( $die, true ) . ': ' . dct_zahlwort( $n ) . ' Spiele, ' . ( $b[0] > 1 ? dct_zahlwort( $b[0] ) . ' Siege' : ( $b[0] ? 'ein Sieg' : 'kein Sieg' ) ) ) . '</a></p>';
}

/** Das Bild für die Kacheln im Archiv: Karopapier mit ein paar Feldern, eines ist eingekreist. */
function dct_papier_silhouette() {
	$svg = '<svg class="silhouette papier__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false"><rect width="160" height="90" fill="#fff"/><path class="ist-karo" d="M0 9H160M0 27H160M0 45H160M0 63H160M0 81H160M8 0V90M26 0V90M44 0V90M62 0V90M80 0V90M98 0V90M116 0V90M134 0V90M152 0V90"/>';
	foreach ( array( 'snu', 'nsn', 'uns', 'sns' ) as $y => $reihe ) {
		for ( $x = 0; $x < 8; $x++ ) {
			if ( $x !== $y + 2 ) {
				$g    = array( 14, 11, 13, 9, 12 )[ ( 3 * $x + 2 * $y ) % 5 ];
				$svg .= '<rect class="ist-' . $reihe[ ( $x * ( $y + 2 ) + $y ) % 3 ] . '" x="' . ( 17 + 18 * $x - $g / 2 ) . '" y="' . ( 18 + 18 * $y - $g / 2 ) . '" width="' . $g . '" height="' . $g . '"/>';
			}
		}
	}
	return $svg . '<path class="ist-hof" d="M109 44C100 41 91 48 92 57S104 68 112 65 123 52 117 46 105 43 100 46"/><path class="ist-kreis" d="M109 44C100 41 91 48 92 57S104 68 112 65 123 52 117 46 105 43 100 46"/></svg>';
}
