<?php
/**
 * Seite „Die Jugend“ (/jugend/): U17 und U19, jede Saison in der Junioren-Bundesliga als Marke an einer Messlatte, beide Meisterschaften, die Youth League neben den Profis und jedes Spiel, das wir gefunden haben.
 * Zahlen in daten/jugend.json, was die Spalten heißen, steht dort unter „hinweis“. Heutige Jugendspieler werden hier nie mit Namen genannt.
 */
defined( 'ABSPATH' ) || exit;

/** Die Datei mit allen Zahlen. */
function dct_jugend_daten() {
	static $d = null;
	if ( null === $d ) {
		$d = json_decode( (string) file_get_contents( get_theme_file_path( 'daten/jugend.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- eigene Datei im Theme
		$d = is_array( $d ) ? $d : array();
	}
	return $d;
}

/** Die Ligaspiele einer Mannschaft als Liste, alle oder nur die einer Saison. */
function dct_jugend_spiele( $wer, $jahr = 0 ) {
	$aus = array();
	foreach ( dct_jugend_daten()[ $wer ] ?? array() as $j => $runden ) {
		foreach ( ! $jahr || (int) $j === $jahr ? $runden : array() as $r ) {
			foreach ( dct_spiele_liste( array( $j => $r[7] ?? array() ) ) as $s ) {
				$aus[] = array( 'runde' => $r[0] ) + $s;
			}
		}
	}
	return $aus;
}

/**
 * Alles, was im K.-o.-System gespielt wurde, für beide Mannschaften in derselben Form: Wettbewerb => Runden mit Runde, Gegner, Spielen (1 = zu Hause, 0 = auswärts, 2 = neutraler Ort, Tore, Gegentore, Tag) und Zusatz.
 * Kennen wir nur das Elfmeterschießen, sind die Tore null. Die Youth League steht mit drin, weil sie in der Tafel genauso aussieht.
 */
function dct_jugend_pokale( $wer, $jahr ) {
	$d   = dct_jugend_daten();
	$aus = array( 'Deutsche Meisterschaft' => $d['meister'][ $wer ][ $jahr ] ?? array(), 'DFB-Pokal' => array(), 'Youth League' => array(), 'Niederrheinpokal' => array() );
	foreach ( array(
		'DFB-Pokal'        => 'u19' === $wer ? $d['pokal'][ $jahr ] ?? array() : array(),
		'Niederrheinpokal' => $d['niederrhein'][ $wer ][ $jahr ] ?? array(),
	) as $wett => $liste ) {
		foreach ( $liste as $p ) {
			$aus[ $wett ][] = array( $p[0], $p[1], array( array( $p[2], $p[3][0] ?? null, $p[3][1] ?? null, $p[5] ) ), $p[4] );
		}
	}
	if ( 'u19' === $wer ) {
		foreach ( $d['europa'][ $jahr ] ?? array() as $e ) {
			$aus['Youth League'][ $e[1] ] ??= array( 'Gruppenphase', $e[1], array(), '' );
			$aus['Youth League'][ $e[1] ][2][] = array( $e[2], $e[3][0], $e[3][1], $e[0] );
		}
	}
	return array_filter( array_map( 'array_values', $aus ) );
}

/** Jede Saison, von der wir etwas wissen, die jüngste zuerst. */
function dct_jugend_jahre( $wer ) {
	$d     = dct_jugend_daten();
	$jahre = array_map( 'intval', array_merge( array_keys( $d[ $wer ] ?? array() ), array_keys( $d['meister'][ $wer ] ?? array() ), 'u19' === $wer ? array_keys( $d['pokal'] ?? array() ) : array() ) );
	rsort( $jahre );
	return array_values( array_unique( $jahre ) );
}

/** Alle Spiele, die auf der Seite stehen, auch die ohne Tag. */
function dct_jugend_anzahl() {
	$n = 0;
	foreach ( array( 'u17', 'u19' ) as $wer ) {
		$n += count( dct_jugend_spiele( $wer ) );
		foreach ( dct_jugend_jahre( $wer ) as $jahr ) {
			foreach ( dct_jugend_pokale( $wer, $jahr ) as $runden ) {
				$n += array_sum( array_map( fn( $r ) => count( $r[2] ), $runden ) );
			}
		}
	}
	return $n;
}

/** Die Plätze in der Bundesliga West: Jahr => Platz. Seit 2024 wird in Gruppen gespielt, das lässt sich damit nicht vergleichen. */
function dct_jugend_plaetze( $wer ) {
	return array_map( fn( $r ) => $r[0][1], array_filter( dct_jugend_daten()[ $wer ] ?? array(), fn( $r ) => str_starts_with( $r[0][0], 'Bundesliga' ) ) );
}

/** Anker einer Saison: „u19-2008-09“. */
function dct_jugend_anker( $wer, $jahr ) {
	return $wer . '-' . str_replace( '/', '-', dct_zeit_name( $jahr ) );
}

/** Die Messlatte: in der Mitte die Plätze, links die Spielzeiten der U17, rechts die der U19. Ganz oben die Meisterschaften. */
function dct_jugend_latte() {
	$marken = array();
	$tief   = 1;
	foreach ( array( 'u17', 'u19' ) as $wer ) {
		foreach ( dct_jugend_plaetze( $wer ) as $jahr => $platz ) {
			$lang = dct_zeit_name( $jahr );
			$weg  = 2020 === $jahr;
			$marken[ $platz ][ $wer ][] = '<a href="#' . dct_jugend_anker( $wer, $jahr ) . '"' . ( $weg ? ' class="ist-offen"' : '' ) . '><span class="screen-reader-text">' . $lang . ( $weg ? ', abgebrochen' : '' ) . '</span><span aria-hidden="true">' . substr( $lang, 2 ) . '</span></a>';
			$tief = max( $tief, $platz );
		}
	}
	$zeilen = '<tr class="ist-meister"><td><a href="#' . dct_jugend_anker( 'u17', 1980 ) . '">1981</a> <a href="#' . dct_jugend_anker( 'u17', 2024 ) . '">2025</a></td><th scope="row"><span class="screen-reader-text">Deutscher </span>Meister</th><td><span>noch nie</span></td></tr>';
	foreach ( range( 1, $tief ) as $platz ) {
		$zeilen .= '<tr><td>' . implode( ' ', $marken[ $platz ]['u17'] ?? array() ) . '</td><th scope="row"><span class="screen-reader-text">Platz </span>' . $platz . '</th><td>' . implode( ' ', $marken[ $platz ]['u19'] ?? array() ) . '</td></tr>';
	}
	return '<table class="latte"><caption class="screen-reader-text">Platz am Ende jeder Saison in der Junioren-Bundesliga West</caption><thead><tr><th scope="col">U17</th><th scope="col"><span class="screen-reader-text">Platz</span></th><th scope="col">U19</th></tr></thead><tbody>' . $zeilen . '</tbody></table>';
}

/** Dieselbe Latte klein, fürs Archiv. */
function dct_jugend_silhouette() {
	$html = '';
	foreach ( array( 'u17' => -1, 'u19' => 1 ) as $wer => $seite ) {
		$da = array();
		foreach ( dct_jugend_plaetze( $wer ) as $platz ) {
			$i     = $da[ $platz ] = ( $da[ $platz ] ?? -1 ) + 1;
			$html .= '<rect x="' . ( $seite > 0 ? 131 + 15 * $i : 96 - 15 * $i ) . '" y="' . ( 5 + 9.2 * ( $platz - 1 ) ) . '" width="13" height="6"' . ( 1 === $platz ? ' class="ist-auf"' : '' ) . '/>';
		}
	}
	return '<svg class="frauen__klein" viewBox="0 0 240 120" aria-hidden="true" focusable="false"><rect class="ist-auf" x="114" y="0" width="12" height="120"/>' . $html . '</svg>';
}

/** Ein Ergebnis mit dem Tag darunter, wenn wir ihn kennen. */
function dct_jugend_feld( $tore, $gegen, $tag, $breit = 1 ) {
	$feld = null === $tore ? '<td><b class="ist-leer"><span aria-hidden="true">?</span><span class="screen-reader-text">Ergebnis unbekannt</span></b></td>' : dct_u23_ergebnis( array( $tore, $gegen ) );
	$feld = $breit > 1 ? str_replace( '<td>', '<td colspan="' . $breit . '">', $feld ) : $feld;
	return $tag ? str_replace( '</td>', '<small>' . wp_date( 'j.n.', strtotime( $tag . ' 12:00' ) ) . '</small></td>', $feld ) : $feld;
}

/** Der Kopf jeder Tafel. */
function dct_jugend_tafel( $titel, $satz, $zeilen, $still = false ) {
	return '<table class="zweite__tafel"><caption' . ( $still ? ' class="screen-reader-text"' : '' ) . '>' . esc_html( $titel ) . ( $satz ? ' <small>' . esc_html( $satz ) . '</small>' : '' ) . '</caption><thead><tr><th scope="col"><span class="screen-reader-text">Gegner</span></th><th scope="col">Zu Hause</th><th scope="col">Auswärts</th></tr></thead><tbody>' . $zeilen . '</tbody></table>';
}

/** Pokal, Endrunde oder Youth League: je Zeile eine Runde. */
function dct_jugend_runden( $titel, $runden ) {
	$zeilen = '';
	foreach ( $runden as list( $runde, $gegner, $spiele, $zusatz ) ) {
		$feld = array( 1 => '<td></td>', 0 => '<td></td>' );
		$tore = false;
		foreach ( $spiele as list( $ort, $t, $g, $tag ) ) {
			$tore = $tore || null !== $t;
			if ( 2 === $ort ) {
				$feld = array( dct_jugend_feld( $t, $g, $tag, 2 ) );
			} else {
				$feld[ $ort ] = dct_jugend_feld( $t, $g, $tag );
			}
		}
		$zeilen .= '<tr><th scope="row"><small>' . esc_html( $runde ) . '</small> ' . esc_html( $gegner ) . ( $zusatz ? ' <small>' . esc_html( $zusatz . ( $tore ? '' : ', das Ergebnis davor fehlt uns' ) ) . '</small>' : '' ) . '</th>' . implode( '', $feld ) . '</tr>';
	}
	return dct_jugend_tafel( $titel, '', $zeilen );
}

/** Wie weit es in der Endrunde oder im Pokal ging: „Deutscher Meister“, „Pokal-Endspiel“, „Achtelfinale“. */
function dct_jugend_weit( $pokale ) {
	$dm = $pokale['Deutsche Meisterschaft'] ?? array();
	if ( $dm ) {
		$letzte = end( $dm );
		$sieg   = 'Endspiel' === $letzte[0] && $letzte[2][0][1] > $letzte[2][0][2];
		return $sieg ? 'Deutscher Meister' : $letzte[0] . ' der Meisterschaft';
	}
	$p = $pokale['DFB-Pokal'] ?? array();
	return $p ? 'DFB-Pokal, ' . end( $p )[0] : '';
}

/** Woher eine Saison stammt: Name => Adresse. */
function dct_jugend_quellen( $wer, $jahr, $pokale ) {
	$wiki = fn( $artikel ) => 'https://de.wikipedia.org/wiki/' . str_replace( '%2F', '/', rawurlencode( str_replace( ' ', '_', $artikel ) ) );
	$zeit = 1999 === $jahr ? '1999/2000' : dct_zeit_name( $jahr );
	$art  = 'u19' === $wer ? 'A' : 'B';
	$aus  = array();
	if ( isset( dct_jugend_daten()[ $wer ][ $jahr ] ) ) {
		$aus['Wikipedia zur Liga'] = $wiki( ( $jahr < 2024 ? "$art-Junioren-Bundesliga" : strtoupper( $wer ) . '-DFB-Nachwuchsliga' ) . " $zeit" );
	}
	if ( isset( $pokale['Deutsche Meisterschaft'] ) && $jahr < ( 'u19' === $wer ? 2003 : 2007 ) ) {
		$aus['Wikipedia zur Meisterschaft'] = $wiki( "Deutsche Fußballmeisterschaft der $art-Junioren $zeit" );
	}
	if ( isset( $pokale['DFB-Pokal'] ) ) {
		$aus['Wikipedia zum Pokal'] = $wiki( ( $jahr < 2002 ? 'DFB-Jugend-Kicker-Pokal' : ( $jahr < 2018 ? 'DFB-Junioren-Vereinspokal' : 'DFB-Pokal der Junioren' ) ) . " $zeit" );
	}
	if ( isset( $pokale['Youth League'] ) ) {
		$aus['Wikipedia zur Youth League'] = $wiki( "UEFA Youth League $zeit" );
	}
	if ( $jahr > 2018 || isset( $pokale['Niederrheinpokal'] ) ) {
		$aus['borussia.de'] = 'https://www.borussia.de/news';
	}
	return $aus;
}

/**
 * Eine Saison zum Aufklappen. Anders als bei U23 und Frauen kann sie mehrere Ligen haben (Vorrunde und Liga A), und was danach im Pokal und in der Endrunde kam, steht in eigenen Tafeln darunter.
 * Aus der Zeit vor der Bundesliga gibt es nur diese Tafeln.
 */
function dct_jugend_saison( $wer, $jahr ) {
	$d      = dct_jugend_daten();
	$runden = $d[ $wer ][ $jahr ] ?? array();
	$pokale = dct_jugend_pokale( $wer, $jahr );
	$dazu   = $d['dazu'][ $wer ][ $jahr ] ?? '';
	$weit   = dct_jugend_weit( $pokale );
	$alt    = $runden && str_starts_with( $runden[0][0], 'Bundesliga' );
	$b      = array_fill( 0, 5, 0 );
	$tafeln = '';
	$fehlt  = false;
	foreach ( $runden as list( $name, $platz, $s, $u, $n, $t, $g, $gegner ) ) {
		foreach ( array( $s, $u, $n, $t, $g ) as $i => $zahl ) {
			$b[ $i ] += $zahl;
		}
		$zeilen = '';
		foreach ( $gegner ?? array() as $v ) {
			$zeilen .= '<tr><th scope="row">' . esc_html( $v[0] ) . '</th>';
			foreach ( array( 1, 2 ) as $ort ) {
				$zeilen .= empty( $v[ $ort ] ) ? dct_u23_ergebnis( null ) : dct_jugend_feld( $v[ $ort ][0], $v[ $ort ][1], $v[ $ort ][3] ?? '' );
			}
			$zeilen .= '</tr>';
		}
		$fehlt   = $fehlt || null === $gegner;
		$tafeln .= $zeilen ? dct_jugend_tafel( $name, ( $platz ? 'Platz ' . $platz . ', ' : '' ) . dct_menge( 3 * $s + $u, 'Punkt', 'Punkte' ) . ', ' . $t . ':' . $g . ' Tore', $zeilen, count( $runden ) < 2 && ! $pokale ) : '';
	}
	foreach ( $pokale as $titel => $liste ) {
		$tafeln .= dct_jugend_runden( $titel, $liste );
	}
	// Im Kopf zählt die Liga West, seit 2024 die letzte Runde. Vor der Bundesliga gibt es keinen Platz, nur einen Titel.
	$platz = $runden ? $runden[ $alt ? 0 : count( $runden ) - 1 ][1] : (int) ( 'Deutscher Meister' === $weit );
	$liga  = $alt ? $runden[0][0] . ( isset( $runden[1] ) ? ', danach Sonderrunde' : '' ) : ( $runden ? "DFB-Nachwuchs\u{AD}liga" . ( isset( $runden[1] ) ? '' : ', bisher die Vorrunde' ) : '' );
	$liga .= $weit && ( ! $liga || ! str_starts_with( $weit, 'DFB' ) ) ? ( $liga ? ', ' : '' ) . $weit : '';
	$sp    = $b[0] + $b[1] + $b[2];
	$zeile = ( $platz ? '<span class="zweite__platz' . ( 1 === $platz && 2020 !== $jahr ? ' ist-erster' : '' ) . '"><span class="screen-reader-text">Platz </span>' . $platz . '</span>' : '' )
		. '<span class="zweite__jahr"><b>' . esc_html( dct_zeit_name( $jahr ) ) . '</b> <small>' . esc_html( $liga ) . '</small></span>'
		. ( $sp ? dct_u23_streifen( $b[0], $b[1], $b[2] ) . '<span class="zweite__tore"><span class="screen-reader-text">' . esc_html( dct_jugend_bilanz( $b ) ) . ', Tore </span>' . $b[3] . ':' . $b[4] . '</span>' : '' );
	$id    = dct_jugend_anker( $wer, $jahr );
	if ( ! $tafeln && ! $dazu ) {
		return '<div class="zweite__saison ist-nur-zeile" id="' . esc_attr( $id ) . '">' . $zeile . '</div>';
	}
	$spiele = dct_jugend_spiele( $wer, $jahr );
	$hoch   = dct_u23_hoechste( $spiele );
	$tief   = dct_u23_hoechste( $spiele, false );
	$dl     = '';
	foreach ( array_filter( array(
		'Liga'               => $sp ? dct_jugend_bilanz( $b ) . ' in ' . dct_menge( $sp, 'Spiel', 'Spielen' ) : '',
		'Zu Hause'           => $spiele ? dct_jugend_bilanz( dct_u23_bilanz( array_filter( $spiele, fn( $s ) => $s['heim'] ) ) ) : '',
		'Auswärts'           => $spiele ? dct_jugend_bilanz( dct_u23_bilanz( array_filter( $spiele, fn( $s ) => ! $s['heim'] ) ) ) : '',
		( $pokale ? 'Höchster Ligasieg' : 'Höchster Sieg' ) => $hoch ? dct_u23_nennen( $hoch ) : '',
		( $pokale ? 'Höchste Liganiederlage' : 'Höchste Niederlage' ) => $tief ? dct_u23_nennen( $tief ) : '',
	) ) as $was => $wert ) {
		$dl .= '<div><dt>' . esc_html( $was ) . '</dt><dd>' . esc_html( $wert ) . '</dd></div>';
	}
	$links = '';
	foreach ( dct_jugend_quellen( $wer, $jahr, $pokale ) as $name => $url ) {
		$links .= ( $links ? ', ' : '' ) . '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>';
	}
	return '<details class="zweite__saison" id="' . esc_attr( $id ) . '"><summary>' . $zeile . '</summary><div class="zweite__innen"><div class="jugend__tafeln">' . $tafeln . ( $fehlt ? '<p class="zweite__ohne">Die einzelnen Ligaspiele dieser Saison fehlen uns noch.</p>' : '' ) . '</div>'
		. '<div class="zweite__dazu">' . ( $dazu ? '<p>' . esc_html( $dazu ) . '</p>' : '' ) . ( $dl ? '<dl>' . $dl . '</dl>' : '' ) . '<p class="klein">' . ( substr_count( $links, '<a ' ) > 1 ? 'Quellen: ' : 'Quelle: ' ) . $links . '</p></div></div></details>';
}

/** „21 Siege, 4 Remis, 1 Niederlage“ */
function dct_jugend_bilanz( $b ) {
	return dct_menge( $b[0], 'Sieg', 'Siege' ) . ', ' . $b[1] . ' Remis, ' . dct_menge( $b[2], 'Niederlage', 'Niederlagen' );
}

/** Spielzeiten mit Tabelle, aber ohne einzelne Ligaspiele. */
function dct_jugend_luecken( $wer ) {
	return count( array_filter( dct_jugend_daten()[ $wer ] ?? array(), fn( $r ) => null === $r[0][7] ) );
}

/** Link, der eine fast fertige Mail mit alten Ergebnissen öffnet. */
function dct_jugend_mail() {
	return 'mailto:' . dct_sammel_adresse() . '?subject=' . rawurlencode( 'Alte Ergebnisse der Jugend' ) . '&body=' . rawurlencode( "Hallo,\r\n\r\nich habe Ergebnisse, die euch noch fehlen.\r\n\r\nU17 oder U19, Saison:\r\nSpiele und Ergebnisse:\r\nWoher ich sie habe:\r\n\r\nViele Grüße\r\n" );
}

/** Die Youth League neben den Profis, die am selben oder am nächsten Tag gegen denselben Verein spielten: Jahr => Spiele mit Tag, Gegner, zu Hause, Ergebnis der U19 und der Profis. */
function dct_jugend_europa() {
	$aus = array();
	foreach ( dct_jugend_daten()['europa'] ?? array() as $jahr => $spiele ) {
		foreach ( $spiele as list( $tag, $gegner, $heim, $e ) ) {
			$profis       = current( array_filter( dct_pokal(), fn( $s ) => (int) $jahr === $s['saison'] && 'Champions League' === $s['wett'] && $gegner === $s['gegner'] && (bool) $heim === (bool) $s['heim'] ) );
			$aus[ $jahr ][] = array( 'tag' => $tag, 'gegner' => $gegner, 'heim' => $heim, 'u19' => $e, 'profis' => $profis ? array( $profis['tore'], $profis['gegen'] ) : null );
		}
	}
	return $aus;
}

/** Punkte aus einer Liste von Ergebnissen. */
function dct_jugend_punkte( $ergebnisse ) {
	return array_sum( array_map( fn( $e ) => array( -1 => 0, 0 => 1, 1 => 3 )[ $e[0] <=> $e[1] ], $ergebnisse ) );
}

/** Die beiden Meisterschaften: Jahr, Foto, Überschrift, Text und Quellen. */
function dct_jugend_titel() {
	$wiki = fn( $artikel ) => 'https://de.wikipedia.org/wiki/' . str_replace( '%2F', '/', rawurlencode( $artikel ) );
	return array(
		array( 1980, 'jahnstadion-luft-1979', '1981 in Rheydt', 'Im Achtelfinale wäre es fast vorbei gewesen. Köln gewann in Gladbach 3:1, Gladbach in Köln 2:0, erst im Elfmeterschießen ging es weiter. Das Endspiel am 26. Juli sahen 10.000 Menschen im Grenzlandstadion.', array( 'Wikipedia' => $wiki( 'Deutsche_Fußballmeisterschaft_der_B-Junioren_1980/81' ), 'borussia.de' => 'https://www.borussia.de/news/2023-05-08-borussias-b-jugend-meister-von-1981-besuchen-heimspiel-gegen-bochum' ) ),
		array( 2024, 'park2019-luftbild', '2025 im Borussia-Park', 'In der Vorrunde wurde Gladbach nur Dritter. Im Viertelfinale gegen Hoffenheim stand es 1:3 und am Ende 4:3. Zum Endspiel am 15. Juni kamen 10.834 Menschen. Mehr hatte laut DFB noch kein Endspiel der B-Junioren.', array( 'Wikipedia' => $wiki( 'U17-DFB-Nachwuchsliga_2024/25' ), 'borussia.de zum Viertelfinale' => 'https://www.borussia.de/news/u17-steht-im-halbfinale', 'zum Endspiel' => 'https://www.borussia.de/news/borussias-u17-ist-deutscher-meister' ) ),
	);
}

/** Große Tage, gebaut wie bei der U23: wann, große Zahl und was sie zählt (oder leer), Überschrift, Text, Quellen, Foto. */
function dct_jugend_tage() {
	$wiki = fn( $name, $artikel ) => array( $name, 'https://de.wikipedia.org/wiki/' . str_replace( '%2F', '/', rawurlencode( $artikel ) ) );
	return array(
		array( '1962', '', '', 'Heynckes und Laumen in einer Jugend', 'Die A-Jugend wurde Westdeutscher Meister, und zwei aus dieser Mannschaft kennt man bis heute: Jupp Heynckes und Herbert Laumen. Bei den Profis schossen sie für Gladbach später zusammen 292 Tore in der Bundesliga.', array( $wiki( 'Wikipedia', 'Borussia_Mönchengladbach' ) ), 'kiel1965-heynckes-netzer' ),
		array( '1987 und 1988', '1:2', 'gegen Nürnberg', 'Zwei Endspiele, zweimal derselbe Gegner', 'Das Pokal-Endspiel der A-Jugend fand 1987 im Grenzlandstadion statt. Stefan Effenberg spielte von Anfang an, Karlheinz Pflipsen wurde eingewechselt, 1.300 Menschen sahen zu. Ein Jahr später gab es in Fürth das Wiedersehen mit Nürnberg, und Gladbach verlor 0:1.', array( $wiki( 'Wikipedia zu 1987', 'DFB-Jugend-Kicker-Pokal_1986/87' ), $wiki( 'zu 1988', 'DFB-Jugend-Kicker-Pokal_1987/88' ) ), '' ),
		array( '18. April 2008', '0:3', 'gegen Leverkusen', 'Auch das dritte Endspiel verloren', 'Gegen Chemnitz und Jena hatte die U19 je vier Tore geschossen, Hertha schlug sie im Elfmeterschießen. In Babelsberg stand es gegen Leverkusen zur Pause noch 0:0. Mit dabei war Tony Jantschke, der danach 247-mal für Gladbach in der Bundesliga spielte.', array( $wiki( 'Wikipedia', 'DFB-Junioren-Vereinspokal_2007/08' ) ), '' ),
		array( '2008/09', '1', 'Niederlage in 26 Spielen', 'Kaum zu schlagen, bis Stuttgart kam', 'Die U17 schoss 68 Tore und war drei Spieltage vor Schluss Westdeutscher Meister. Elias Kachunga und Christopher Mandiangu trafen je 17-mal, mehr schaffte in der Staffel keiner. Im Halbfinale war Stuttgart um ein Tor besser und wurde danach Deutscher Meister.', array( $wiki( 'Wikipedia', 'B-Junioren-Bundesliga_2008/09' ) ), '' ),
		array( 'Herbst 2024', '46:9', 'Tore in der Vorrunde', 'Nicht verloren und trotzdem früh raus', 'Zwölf Siege, zwei Unentschieden: In der ersten Vorrunde der neuen Nachwuchsliga konnte niemand die U19 schlagen. Im April war im Achtelfinale Schluss. Gegen Bremen glich Gladbach zweimal aus und verlor dann 4:5 im Elfmeterschießen.', array( $wiki( 'Wikipedia', 'U19-DFB-Nachwuchsliga_2024/25' ), array( 'borussia.de', 'https://www.borussia.de/news/u19-scheitert-gegen-bremen-im-elfmeterschiessen' ) ), '' ),
	);
}

/** Alle Spiele der Jugend, deren Tag wir kennen, in der Form von dct_spiele_mit_tag(). Ein neutraler Ort zählt wie zu Hause, damit „gegen“ davorsteht. */
function dct_jugend_mit_tag() {
	$aus = array();
	foreach ( array( 'u19' => 'A', 'u17' => 'B' ) as $wer => $art ) {
		foreach ( dct_jugend_spiele( $wer ) as $s ) {
			if ( $s['tag'] ) {
				$runde = explode( ', ', $s['runde'] )[0];
				$aus[] = array( 'wer' => $wer, 'wett' => $s['jahr'] > 2023 ? 'DFB-Nachwuchsliga, ' . $runde : ( 'Sonderrunde' === $runde ? 'DFB-Sonderrunde' : "$art-Junioren-$runde" ), 'zusatz' => '' ) + $s;
			}
		}
		foreach ( dct_jugend_jahre( $wer ) as $jahr ) {
			foreach ( dct_jugend_pokale( $wer, $jahr ) as $wett => $runden ) {
				foreach ( $runden as list( $runde, $gegner, $spiele, $zusatz ) ) {
					foreach ( $spiele as $i => list( $ort, $t, $g, $tag ) ) {
						if ( $tag && null !== $t ) {
							$aus[] = array( 'tag' => $tag, 'wer' => $wer, 'wett' => $wett . ', ' . $runde, 'zusatz' => count( $spiele ) - 1 === $i ? $zusatz : '', 'jahr' => $jahr, 'gegner' => $gegner, 'heim' => $ort > 0, 'tore' => $t, 'gegen' => $g, 'art' => '' );
						}
					}
				}
			}
		}
	}
	return $aus;
}
