<?php
/**
 * Seite „Ewige Tabelle“: alle Bundesligaspiele seit 1963 in einer Tabelle, immer mit drei Punkten für einen Sieg.
 *
 * Die Abschlusstabellen stehen in daten/tabellen.json, die fünf Jahre ohne Gladbach in daten/ewig.json. Die laufende Saison kommt aus dct_saison().
 * Wie in der Statistik der Liga zählt Bielefelds Saison 1971/72 nicht, und drei Punktabzüge gelten auch hier.
 */
defined( 'ABSPATH' ) || exit;

const DCT_EWIG_ABZUG  = array(
	1993 => array( 'Dresden' => 4 ),
	1999 => array( 'Frankfurt' => 2 ),
	2003 => array( 'Kaiserslautern' => 3 ),
);
const DCT_EWIG_GEGNER = 'Köln';
const DCT_EWIG_ZEIGT  = 18;
const DCT_EWIG_JAHRE  = 10;

/**
 * Jede Bundesligasaison: Jahr => Verein => Spiele, Tore, Gegentore, Punkte. Die laufende steht am Ende.
 */
function dct_ewig_saisons() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$da    = wp_json_file_decode( get_template_directory() . '/daten/tabellen.json', array( 'associative' => true ) );
	$dazu  = wp_json_file_decode( get_template_directory() . '/daten/ewig.json', array( 'associative' => true ) );
	$alle  = array();
	foreach ( $da['tabellen'] ?? array() as $jahr => $tabelle ) {
		$zeilen = array_map( fn( $z ) => array( $da['vereine'][ $z[0] ], ...array_slice( $z, 1, 5 ) ), $tabelle );
		if ( in_array( 'Bayern', array_column( $zeilen, 0 ), true ) ) {
			$alle[ $jahr ] = $zeilen;
		}
	}
	$alle = $alle + ( $dazu['jahre'] ?? array() );
	ksort( $alle );
	$aus = array();
	foreach ( $alle as $jahr => $zeilen ) {
		foreach ( $zeilen as list( $name, $s, $u, $n, $tore, $gegen ) ) {
			$name = dct_gegner_heute( $name );
			if ( 1971 !== $jahr || 'Bielefeld' !== $name ) {
				$aus[ $jahr ][ $name ] = array( $s + $u + $n, $tore, $gegen, 3 * $s + $u - ( DCT_EWIG_ABZUG[ $jahr ][ $name ] ?? 0 ) );
			}
		}
	}
	$d    = dct_saison();
	$jahr = (int) ( $d['jahr'] ?? 0 );
	if ( $aus && $jahr === array_key_last( $aus ) + 1 && 'bl1' === ( $d['liga'] ?? 'bl1' ) && dct_tabelle_da( $d ) ) {
		foreach ( $d['tabelle'] as $t ) {
			$aus[ $jahr ][ 'Union' === $t['name'] ? 'Union Berlin' : $t['name'] ] = array( $t['spiele'], $t['tore'], $t['gegen'], $t['punkte'] );
		}
	}
	return $aus;
}

/**
 * Der Stand nach jeder Saison ab 1965/66: Jahr => Verein => Platz, Punkte, Spiele, Tore, Gegentore, Spielzeiten. In der Reihenfolge der Tabelle.
 */
function dct_ewig() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus   = array();
	$stand = array();
	foreach ( dct_ewig_saisons() as $jahr => $vereine ) {
		foreach ( $vereine as $name => list( $spiele, $tore, $gegen, $punkte ) ) {
			$z = $stand[ $name ] ?? array( 0, 0, 0, 0, 0, 0 );
			$stand[ $name ] = array( 0, $z[1] + $punkte, $z[2] + $spiele, $z[3] + $tore, $z[4] + $gegen, $z[5] + 1 );
		}
		uasort( $stand, fn( $a, $b ) => array( $b[1], $b[3] - $b[4], $b[3] ) <=> array( $a[1], $a[3] - $a[4], $a[3] ) );
		$platz = 0;
		foreach ( $stand as $name => $z ) {
			$stand[ $name ][0] = ++$platz;
		}
		if ( isset( $stand['Gladbach'] ) ) {
			$aus[ $jahr ] = $stand;
		}
	}
	return $aus;
}

/**
 * Was ein Jahr in der ewigen Tabelle gebracht hat: Gladbachs Platz danach, 0 ohne Daten.
 */
function dct_ewig_platz( $jahr ) {
	return dct_ewig()[ $jahr ]['Gladbach'][0] ?? 0;
}

/**
 * Läuft die letzte Saison in der Tabelle noch?
 */
function dct_ewig_laeuft() {
	$d = dct_saison();
	return $d && (int) $d['jahr'] === array_key_last( dct_ewig() ) && ! dct_saison_fertig( $d );
}

/**
 * Gladbachs Punkte minus die des Gegners, nach jeder Saison. Ein Verein, der noch nie dabei war, steht bei null.
 */
function dct_ewig_abstand( $name ) {
	return array_map( fn( $t ) => $t['Gladbach'][1] - ( $t[ $name ][1] ?? 0 ), dct_ewig() );
}

/**
 * „363 Punkte vor Köln“, „82 Punkte hinter Stuttgart“, „punktgleich mit Mainz“.
 */
function dct_ewig_titel( $name, $v ) {
	$dem = ( array( 'HSV' => 'dem ', 'VfB Leipzig' => 'dem ', 'Stuttgarter Kickers' => 'den ' )[ $name ] ?? '' ) . $name;
	return $v ? dct_ewig_zahl( abs( $v ) ) . ( 1 === abs( $v ) ? ' Punkt ' : ' Punkte ' ) . ( $v > 0 ? 'vor ' : 'hinter ' ) . $dem : 'Punktgleich mit ' . $dem;
}

function dct_ewig_zahl( $n ) {
	return number_format( $n, 0, ',', '.' );
}

/**
 * Wie es zu diesem Abstand kam: seit wann, wie weit, und wohin das Tempo der letzten zehn Spielzeiten führt.
 */
function dct_ewig_text( $name ) {
	$weg    = dct_ewig_abstand( $name );
	$jahre  = array_keys( $weg );
	$heute  = end( $weg );
	$vorn   = $heute > 0;
	$der    = array( 'HSV' => 'der HSV', 'Stuttgarter Kickers' => 'die Stuttgarter Kickers', 'VfB Leipzig' => 'der VfB Leipzig' )[ $name ] ?? $name;
	$sommer  = fn( $jahr ) => 'im Sommer ' . ( $jahr + 1 );
	$wechsel = array();
	foreach ( $jahre as $i => $jahr ) {
		if ( $i && ( $weg[ $jahr ] > 0 ) !== ( $weg[ $jahre[ $i - 1 ] ] > 0 ) ) {
			$wechsel[] = $jahr;
		}
	}
	// Die Saison, in der beide zum ersten Mal in der Tabelle stehen.
	$erste = 0;
	foreach ( dct_ewig() as $jahr => $t ) {
		if ( isset( $t[ $name ] ) ) {
			$erste = $jahr;
			break;
		}
	}
	$satz = array();
	$laeuft = dct_ewig_laeuft() ? array_key_last( $weg ) : 0;
	$seit   = $wechsel ? end( $wechsel ) : 0;
	if ( ! $wechsel ) {
		if ( $vorn ) {
			$satz[] = dct_satzanfang( $der ) . ( str_starts_with( $der, 'die ' ) ? ' standen' : ' stand' ) . ' in der ewigen Tabelle nie vor Gladbach.';
		} else {
			$nah    = array_search( max( array_slice( $weg, 5, null, true ) ), $weg, true );
			$satz[] = 'Gladbach stand nie davor. Am wenigsten fehlte ' . $sommer( $nah ) . ': ' . dct_menge( abs( $weg[ $nah ] ), 'Punkt', 'Punkte' ) . '.';
		}
	} elseif ( $vorn ) {
		$vorher = count( $wechsel ) > 1 ? $wechsel[ count( $wechsel ) - 2 ] : 0;
		$satz[] = ( $seit === $laeuft ? 'Seit dieser Saison' : 'Seit dem Sommer ' . ( $seit + 1 ) ) . ' steht Gladbach ' . ( $vorher ? 'wieder davor, zum ersten Mal seit ' . $vorher . '.' : 'davor.' );
		if ( ! $vorher ) {
			$tief   = array_search( min( $weg ), $weg, true );
			$satz[] = dct_satzanfang( $sommer( $tief ) ) . ' fehlten noch ' . dct_menge( abs( $weg[ $tief ] ), 'Punkt', 'Punkte' ) . '.';
		}
	} else {
		$davor  = count( $wechsel ) > 1 ? $wechsel[ count( $wechsel ) - 2 ] : $erste;
		$hoch   = array_search( max( $weg ), $weg, true );
		$satz[] = 'Von ' . ( $davor + 1 ) . ' bis ' . $seit . ' stand Gladbach davor, am weitesten ' . $sommer( $hoch ) . ' mit ' . dct_menge( $weg[ $hoch ], 'Punkt', 'Punkten' ) . ' Vorsprung.';
	}
	// Das Tempo: nur fertige Spielzeiten.
	$fertig = array_slice( array_filter( $jahre, fn( $j ) => $j !== $laeuft ), -DCT_EWIG_JAHRE - 1 );
	$ab     = $fertig[0];
	$bis    = end( $fertig );
	$wir    = dct_ewig()[ $bis ]['Gladbach'][1] - dct_ewig()[ $ab ]['Gladbach'][1];
	$die    = ( dct_ewig()[ $bis ][ $name ][1] ?? 0 ) - ( dct_ewig()[ $ab ][ $name ][1] ?? 0 );
	$dabei  = count( array_filter( dct_ewig_saisons(), fn( $v, $j ) => $j > $ab && $j <= $bis && isset( $v[ $name ] ), ARRAY_FILTER_USE_BOTH ) );
	if ( ! $die ) {
		$letzte = 0;
		foreach ( dct_ewig_saisons() as $jahr => $v ) {
			$letzte = isset( $v[ $name ] ) ? $jahr : $letzte;
		}
		if ( $erste === $laeuft ) {
			$satz[] = 'Für ' . preg_replace( array( '/^der /', '/^die /' ), array( 'den ', 'die ' ), $der ) . ' ist es das erste Jahr in der Bundesliga.';
		} elseif ( $letzte <= $ab ) {
			$satz[] = 'In der Bundesliga ' . ( str_starts_with( $der, 'die ' ) ? 'waren' : 'war' ) . ' ' . $der . ' zuletzt ' . dct_zeit_name( $letzte ) . '.';
		}
		return implode( ' ', $satz );
	}
	$satz[] = 'In den letzten zehn Spielzeiten holte Gladbach ' . $wir . ' Punkte, ' . $der . ' ' . $die . ( $dabei < DCT_EWIG_JAHRE ? ( 1 === $dabei ? ' in einem Jahr' : ' in ' . dct_zahlwort( $dabei ) . ' Jahren' ) . ' Bundesliga' : '' ) . '.';
	$tempo  = ( $wir - $die ) / DCT_EWIG_JAHRE;
	$dauert = $heute && $tempo && ( $heute > 0 ) !== ( $tempo > 0 ) ? (int) ceil( abs( $heute / $tempo ) ) : 0;
	if ( $dauert && $dauert < 40 ) {
		$satz[] = 'Ginge es so weiter, ' . ( $vorn ? 'wäre der Vorsprung' : 'wäre Gladbach' ) . ' im Sommer ' . ( $bis + 1 + $dauert ) . ( $vorn ? ' weg.' : ' vorbei.' );
	}
	return implode( ' ', $satz );
}

/**
 * Die Vereine zum Vergleichen, in der Reihenfolge der Tabelle.
 */
function dct_ewig_vereine() {
	return array_values( array_diff( array_keys( dct_ewig() ? dct_ewig()[ array_key_last( dct_ewig() ) ] : array() ), array( 'Gladbach' ) ) );
}

/**
 * Für das Skript: je Verein Name, die Abstände nach jeder Saison (jeweils die Änderung zum Jahr davor), Überschrift, Text und die Seite mit allen Duellen.
 */
function dct_ewig_daten() {
	$aus = array();
	foreach ( dct_ewig_vereine() as $name ) {
		$weg = array_values( dct_ewig_abstand( $name ) );

		$aus[ dct_duell_kurz( $name ) ] = array( $name, implode( ' ', array_map( fn( $i ) => $i ? $weg[ $i ] - $weg[ $i - 1 ] : $weg[0], array_keys( $weg ) ) ), dct_ewig_titel( $name, end( $weg ) ), dct_ewig_text( $name ), dct_duell_url( $name ), dct_gegner_den( $name ) );
	}
	return array( 'von' => array_key_first( dct_ewig() ) + 1, 'start' => dct_duell_kurz( DCT_EWIG_GEGNER ), 'vereine' => $aus );
}

/**
 * Alle Wege durch die ewige Tabelle als Linien, oben Platz 1. Gladbach liegt obenauf.
 */
function dct_ewig_bild( $gegner = DCT_EWIG_GEGNER ) {
	$jahre = array_keys( dct_ewig() );
	$n     = count( $jahre );
	$wege  = array();
	foreach ( dct_ewig() as $i => $t ) {
		foreach ( $t as $name => $z ) {
			$wege[ $name ][ array_search( $i, $jahre, true ) ] = $z[0];
		}
	}
	$html = '';
	foreach ( $wege as $name => $weg ) {
		if ( min( $weg ) > DCT_EWIG_ZEIGT ) {
			continue;
		}
		$d   = '';
		$vor = null;
		foreach ( $weg as $x => $platz ) {
			$drin = $platz <= DCT_EWIG_ZEIGT || ( $weg[ $x - 1 ] ?? 99 ) <= DCT_EWIG_ZEIGT || ( $weg[ $x + 1 ] ?? 99 ) <= DCT_EWIG_ZEIGT;
			if ( ! $drin ) {
				$vor = null;
				continue;
			}
			$y    = min( $platz, DCT_EWIG_ZEIGT + 1 ) - .5;
			$d   .= ( null === $vor ? 'M' : 'L' ) . $x . ' ' . $y;
			$vor  = $y;
		}
		$wege[ $name ] = '<path d="' . $d . '" data-weg="' . esc_attr( dct_duell_kurz( $name ) ) . '"' . ( 'Gladbach' === $name ? ' class="ist-gladbach"' : ( $gegner === $name ? ' class="ist-gegner"' : '' ) ) . '/>';
	}
	$wege  = array_filter( $wege, 'is_string' );
	$oben  = array_intersect_key( $wege, array( $gegner => 1 ) ) + array( 'Gladbach' => $wege['Gladbach'] );
	$linie = '';
	for ( $jahr = 1970; $jahr <= end( $jahre ); $jahr += 10 ) {
		$linie .= '<path class="ewig__jahr" d="M' . ( $jahr - $jahre[0] - 1 ) . ' 0V' . DCT_EWIG_ZEIGT . '"/>';
	}
	return '<svg viewBox="0 0 ' . ( $n - 1 ) . ' ' . DCT_EWIG_ZEIGT . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $linie . implode( '', array_diff_key( $wege, $oben ) ) . implode( '', $oben ) . '</svg>';
}

/**
 * Gladbachs Plätze in Worten, für alle, die das Bild nicht sehen.
 */
function dct_ewig_worte() {
	$aus = array();
	$vor = 0;
	foreach ( dct_ewig() as $jahr => $t ) {
		if ( $t['Gladbach'][0] !== $vor ) {
			$vor   = $t['Gladbach'][0];
			$aus[] = ( $jahr + 1 ) . ' Platz ' . $vor;
		}
	}
	return 'Gladbachs Weg durch die ewige Tabelle: ' . implode( ', ', $aus ) . '.';
}

/**
 * Säulen mit dem Abstand nach jeder Saison: nach oben Gladbach vorn, nach unten dahinter.
 */
function dct_ewig_saeulen( $name ) {
	$weg  = dct_ewig_abstand( $name );
	$oben = max( 0, ...array_values( $weg ) );
	$tief = max( 0, -min( $weg ) );
	$html = '';
	foreach ( $weg as $v ) {
		$html .= '<i class="' . ( $v > 0 ? 'ist-vorn' : ( $v ? 'ist-hinten' : 'ist-gleich' ) ) . '" style="--v:' . round( abs( $v ) / max( 1, $oben + $tief ), 4 ) . '"></i>';
	}
	return '<div class="ewig__saeulen" style="--o:' . round( $oben / max( 1, $oben + $tief ), 4 ) . '" aria-hidden="true">' . $html . '</div>';
}

/**
 * Sechs Sommer, die etwas verschoben haben: Jahr der Saison => Überschrift, Text, Foto, Ausschnitt.
 */
function dct_ewig_geschichten() {
	$bayern = dct_ewig_abstand( 'Bayern' );
	return array(
		1965 => array( 'Zwei Jahre zu spät', 'Die Bundesliga ging 1963 ohne Gladbach los. Der Aufstieg gelang erst 1965, gemeinsam mit Bayern. Da hatten die anderen schon zwei Jahre lang Punkte gesammelt. Nach der ersten Saison waren 21 Vereine in der Tabelle, und nur drei standen schlechter da.', 'kiel1965-heynckes-netzer', '50% 50%' ),
		1977 => array( '15 Punkte hinter Bayern', 'Fünf Titel in acht Jahren, dann noch einmal Zweiter, und Bayern wurde nur Zwölfter. Näher als in diesem Sommer kam Gladbach nie heran. Trainer war Udo Lattek, der vorher mit Bayern dreimal Meister geworden war. Heute sind es ' . dct_ewig_zahl( -end( $bayern ) ) . ' Punkte.', 'udo-lattek-training-1973', '60% 18%' ),
		1982 => array( 'Netzers HSV zieht vorbei', 'Zehn Jahre lang stand Gladbach vor dem HSV. Der wurde 1979, 1982 und 1983 Meister und zog vorbei. Der Manager in Hamburg hieß Günter Netzer. Es dauerte 40 Jahre, bis Gladbach wieder vorn war.', 'guenter-netzer-1979', '50% 12%' ),
		2000 => array( 'Der Abstieg kostet drei Plätze', 'Zwei Jahre spielte Gladbach in der 2. Liga, und die Bundesliga sammelte ohne Gladbach weiter. Erst ging Bremen vorbei, dann Stuttgart und Kaiserslautern. Vor dem Abstieg 1999 war Gladbach Vierter, bei der Rückkehr Siebter.', 'boekelberg1999', '50% 50%' ),
		2005 => array( 'Köln ist überholt', 'Köln wurde 1964 der erste Meister der Bundesliga und führte die ewige Tabelle bis 1980 an. 1967 lag Gladbach 144 Punkte zurück. Dann stieg Köln zwischen 1998 und 2006 viermal ab, und beim vierten Mal stand Gladbach davor.', 'muengersdorf-2006', '50% 50%' ),
		2022 => array( 'Der HSV ist eingeholt', '2018 stieg der HSV zum ersten Mal ab. Seine Punkte blieben stehen, Gladbachs wurden mehr. Fünf Jahre später reichte es für Platz fünf. So gut stand Gladbach seit 2000 nicht mehr da.', 'volkspark-2016', '50% 60%' ),
	);
}

/**
 * Wie lange Gladbachs Vorsprung hält, wenn keine Punkte mehr dazukommen: Verein => Abstand, Punkte je Bundesligasaison, Spielzeiten.
 * Gerechnet mit dem, was die Verfolger in den letzten zehn fertigen Spielzeiten im Schnitt geholt haben, wenn sie in der Bundesliga waren.
 */
function dct_ewig_abstieg() {
	$laeuft  = dct_ewig_laeuft();
	$saisons = dct_ewig_saisons();
	$jetzt   = end( $saisons );
	$fertig  = array_slice( $laeuft ? array_slice( $saisons, 0, -1, true ) : $saisons, -DCT_EWIG_JAHRE, null, true );
	$aus     = array();
	foreach ( array_keys( $jetzt ) as $name ) {
		$abstand = dct_ewig_abstand( $name );
		$abstand = end( $abstand );
		$punkte  = array_column( array_column( $fertig, $name ), 3 );
		if ( $abstand > 0 && $punkte ) {
			$schnitt      = array_sum( $punkte ) / count( $punkte );
			$aus[ $name ] = array( $abstand, (int) round( $schnitt ), (int) ceil( $abstand / $schnitt ) );
		}
	}
	uasort( $aus, fn( $a, $b ) => $a[2] <=> $b[2] ?: $a[0] <=> $b[0] );
	return array_slice( $aus, 0, 5, true );
}

/**
 * Muss Gladbach gerade an den Abstieg denken? Ab Platz 16, solange die Saison läuft.
 */
function dct_ewig_gefahr() {
	$d = dct_saison();
	return dct_ewig_laeuft() && dct_platz( $d ) >= 16 ? dct_platz( $d ) : 0;
}

/**
 * Für die Seite eines Gegners: ein Satz mit Link zum Vergleich, leer solange die Seite nicht online ist.
 */
function dct_ewig_satz( $name ) {
	$url = dct_seite_url( 'ewige-tabelle' );
	$weg = $url && isset( dct_ewig()[ array_key_last( dct_ewig() ) ][ $name ] ) ? dct_ewig_abstand( $name ) : array();
	return $weg ? ' In der ewigen Tabelle der Bundesliga ist Gladbach <a href="' . esc_url( $url . '#' . dct_duell_kurz( $name ) ) . '">' . esc_html( lcfirst( dct_ewig_titel( $name, end( $weg ) ) ) ) . '</a>.' : '';
}

/**
 * Fürs Archiv: Gladbachs Weg von unten nach oben, dahinter die anderen.
 */
function dct_ewig_silhouette() {
	$html = '';
	$wege = array();
	foreach ( dct_ewig() as $t ) {
		foreach ( array( 'Köln', 'HSV', 'Bremen', 'Schalke', 'Gladbach' ) as $name ) {
			$wege[ $name ][] = min( 18, $t[ $name ][0] ?? 18 );
		}
	}
	foreach ( $wege as $name => $weg ) {
		$d = '';
		foreach ( $weg as $i => $platz ) {
			$d .= ( $i ? 'L' : 'M' ) . round( 12 + 216 * $i / max( 1, count( $weg ) - 1 ), 1 ) . ' ' . round( 8 + 6 * ( $platz - 1 ), 1 );
		}
		$html .= '<path d="' . $d . '"' . ( 'Gladbach' === $name ? ' class="ist-gladbach"' : '' ) . '/>';
	}
	return '<svg class="ewig__klein" viewBox="0 0 240 120" aria-hidden="true" focusable="false">' . $html . '</svg>';
}
