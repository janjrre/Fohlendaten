<?php
/**
 * Seite „Ihr schon wieder“: wer am häufigsten gegen Gladbach traf, in allen Pflichtspielen seit 1965. Jedes Tor ist ein Strich.
 * daten/gegenspieler.json hält fest, welches Gegentor von wem war: spiele = [Tag, Gegner, daheim, wir, sie, Wettbewerb, Adresse],
 * leute = [Name, [Nummer des Spiels, Minute, Art (1 Elfmeter, 2 Nachspielzeit der ersten Hälfte, 4 Verlängerung), …]]. Was nach „bis“ fiel, kommt aus den Spielzetteln dazu,
 * namen = { „D. Mokwa“ vom Spielzettel: „David Mokwa“ }. Einmal im Jahr schreibt werkzeuge/gegenspieler.php die neuen Tore in die Datei.
 */
defined( 'ABSPATH' ) || exit;

/** So viele Tore braucht es für die Strichliste, und so viele für die Zeilen, die gleich offen dastehen. */
const DCT_STRICHE_AB   = 7;
const DCT_STRICHE_VORN = 9;

/** Wer mit wem verwandt ist. Die Zahlen und die Reihenfolge rechnet die Seite aus. */
const DCT_STRICHE_FAMILIE = array(
	'Brüder'           => array(
		array( 'Klaus Allofs', 'Thomas Allofs' ),
		array( 'Karl-Heinz Rummenigge', 'Michael Rummenigge' ),
		array( 'Dieter Hoeneß', 'Uli Hoeneß' ),
		array( 'Friedhelm Funkel', 'Wolfgang Funkel' ),
		array( 'Halil Altıntop', 'Hamit Altıntop' ),
		array( 'Bernd Dörfel', 'Charly Dörfel' ),
		array( 'Erwin Kremers', 'Helmut Kremers' ),
		array( 'Lukas Nmecha', 'Felix Nmecha' ),
		array( 'Nico Schlotterbeck', 'Keven Schlotterbeck' ),
		array( 'Bastian Schweinsteiger', 'Tobias Schweinsteiger' ),
		array( 'Bernd Förster', 'Karlheinz Förster' ),
		array( 'Andreas Zeyer', 'Michael Zeyer' ),
		array( 'Klaus Täuber', 'Jürgen Täuber' ),
		array( 'Ditmar Jakobs', 'Michael Jakobs' ),
		array( 'Michael Wollitz', 'Claus-Dieter Wollitz' ),
	),
	'Väter und Söhne' => array(
		array( 'Souleyman Sané', 'Leroy Sané' ),
		array( 'Harry Koch', 'Robin Koch' ),
		array( 'Miroslav Kadlec', 'Michal Kadlec' ),
		array( 'Pal Dardai', 'Marton Dardai' ),
		array( 'Franklin Bittencourt', 'Leonardo Bittencourt' ),
		array( 'Włodzimierz Smolarek', 'Euzebiusz Smolarek' ),
		array( 'Bruno Hübner', 'Benjamin Hübner' ),
		array( 'Harald Kohr', 'Dominik Kohr' ),
		array( 'Milan Nemec', 'Adam Nemec' ),
	),
);

/** Alles zusammen: spiele wie in der Datei, leute = Name => Liste von array( Nummer des Spiels, Minute, Art ), das älteste Tor zuerst. */
function dct_striche() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$d   = json_decode( (string) file_get_contents( get_theme_file_path( 'daten/gegenspieler.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- eigene Datei im Theme
	$aus = array( 'spiele' => $d['spiele'], 'leute' => array(), 'namen' => $d['namen'] );
	foreach ( $d['leute'] as $l ) {
		$aus['leute'][ $l[0] ] = array_chunk( $l[1], 3 );
	}
	for ( $jahr = dct_spielzeit_von( $d['bis'] ); $jahr <= dct_saison_beginn(); $jahr++ ) {
		foreach ( dct_zettel( $jahr ) as $z ) {
			$tag = dct_tag( $z['zeit'] );
			if ( $tag <= $d['bis'] || 'nicht gewertet' === ( $z['hinweis'] ?? '' ) || dct_ist_sonderspiel( $z ) ) {
				continue;
			}
			$nr = null;
			foreach ( $z['lauf'] ?? dct_zettel_tisch( $z )['lauf'] as $t ) {
				if ( $t[2] === $z['heim'] || 'Eigentor' === $t[4] ) {
					continue;
				}
				if ( null === $nr ) {
					$nr              = count( $aus['spiele'] );
					$wir             = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
					$aus['spiele'][] = array( $tag, dct_archiv_verein( $z['gegner'] ) ?: $z['gegner'], $z['heim'] ? 1 : 0, $wir[0], $wir[1], $z['pokal'] ? dct_zettel_wett( $z ) : ( 2 === dct_profil_liga( $jahr ) ? '2. Liga' : '' ), dct_zettel_kurz( $z ) );
				}
				$aus['leute'][ dct_striche_finden( $t[3], $aus, $jahr ) ][] = array( $nr, $t[0], ( 'Elfmeter' === $t[4] ? 1 : 0 ) + ( $t[1] && $t[0] > 45 ? 2 : 0 ) + ( 120 === $z['dauer'] && $t[0] > 90 ? 4 : 0 ) );
			}
		}
	}
	uasort( $aus['leute'], fn( $a, $b ) => array( count( $b ), $a[0][0] ) <=> array( count( $a ), $b[0][0] ) );
	return $aus;
}

/** In welcher Liga die Spielzeit lief: 1 oder 2. */
function dct_profil_liga( $jahr ) {
	return (int) ( array_column( dct_profil_zeiten(), 'liga', 'jahr' )[ $jahr ] ?? 1 );
}

/** Zu „P. Schick“ vom Spielzettel der volle Name, aus der Datei oder wenn genau einer passt, der in den letzten zehn Jahren schon traf. Sonst bleibt der Name, wie er ist. */
function dct_striche_finden( $name, $alles, $jahr ) {
	$name = $alles['namen'][ $name ] ?? $name;
	if ( isset( $alles['leute'][ $name ] ) || ! preg_match( '/^(\p{L})\. ?(.+)$/u', $name, $m ) ) {
		return $name;
	}
	$da = array();
	foreach ( $alles['leute'] as $voll => $tore ) {
		if ( intdiv( $alles['spiele'][ end( $tore )[0] ][0], 10000 ) >= $jahr - 10 && str_ends_with( ' ' . remove_accents( $voll ), ' ' . remove_accents( $m[2] ) ) && remove_accents( $voll )[0] === remove_accents( $m[1] )[0] ) {
			$da[] = $voll;
		}
	}
	return 1 === count( $da ) ? $da[0] : $name;
}

/** Wie das Spiel ausging: s, u oder n aus Gladbacher Sicht. */
function dct_striche_art( $s ) {
	return array( 'n', 'u', 's' )[ ( $s[3] <=> $s[4] ) + 1 ];
}

/** Die Adresse, unter der ein Spieler aufgeht: „klaus-allofs“. js/gegenspieler.js bildet sie genauso. */
function dct_striche_id( $name ) {
	$deutsch = array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue', 'ß' => 'ss' );
	return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( strtr( $name, $deutsch ) ) ) ), '-' );
}

/** „Düsseldorf und Köln, 1978 bis 1987“ */
function dct_striche_wo( $tore ) {
	$spiele = dct_striche()['spiele'];
	$wo     = array_values( array_unique( array_map( fn( $t ) => $spiele[ $t[0] ][1], $tore ) ) );
	$von    = intdiv( $spiele[ $tore[0][0] ][0], 10000 );
	$bis    = intdiv( $spiele[ end( $tore )[0] ][0], 10000 );
	return dct_aufzaehlung( $wo ) . ', ' . ( $von === $bis ? $von : $von . ( $bis - $von > 1 ? ' bis ' : ' und ' ) . $bis );
}

/** Die Striche selbst, immer fünf in einem Bündel, der fünfte quer. Ein Buchstabe je Tor: s, u, n. */
function dct_striche_bild( $arten ) {
	$schief = array( array( 1, -1 ), array( 0, 1.5 ), array( -1, 0 ), array( 1.5, 0 ), array( 0, -1.5 ), array( -.5, 1 ), array( 1, .5 ) );
	$html   = '';
	foreach ( array_chunk( $arten, 5 ) as $b => $teil ) {
		$html .= '<svg viewBox="0 0 46 40" aria-hidden="true" focusable="false">';
		foreach ( $teil as $i => $art ) {
			list( $x, $y ) = $schief[ ( $b * 4 + $i ) % 7 ];
			$html         .= '<path class="ist-' . $art . '" d="' . ( 4 === $i ? 'M3 ' . ( 29 + $x ) . 'L43 ' . ( 11 + $y ) : 'M' . ( 8 + $i * 10 + $x ) . ' ' . ( 4 - $y / 2 ) . 'L' . ( 8 + $i * 10 + $y ) . ' ' . ( 36 + $x / 2 ) ) . '"/>';
		}
		$html .= '</svg>';
	}
	return '<span class="striche__bild">' . $html . '</span>';
}

/** Die Striche zu einer Liste von Toren. */
function dct_striche_zu( $tore ) {
	$spiele = dct_striche()['spiele'];
	return dct_striche_bild( array_map( fn( $t ) => dct_striche_art( $spiele[ $t[0] ] ), $tore ) );
}

/** „Er traf in zehn Spielen. Gladbach gewann viermal, spielte zweimal unentschieden und verlor viermal.“ js/gegenspieler.js schreibt denselben Satz. */
function dct_striche_satz( $tore ) {
	$spiele = dct_striche()['spiele'];
	$arten  = array_count_values( array_map( fn( $nr ) => dct_striche_art( $spiele[ $nr ] ), array_unique( array_column( $tore, 0 ) ) ) ) + array( 's' => 0, 'u' => 0, 'n' => 0 );
	$n      = array_sum( $arten );
	if ( 1 === $n ) {
		return array( 's' => 'Gladbach hat das Spiel trotzdem gewonnen.', 'u' => 'Das Spiel ging unentschieden aus.', 'n' => 'Gladbach hat das Spiel verloren.' )[ array_search( 1, $arten, true ) ];
	}
	$alle = 2 === $n ? 'beide' : 'alle ' . dct_zahlwort( $n );
	if ( in_array( $n, $arten, true ) ) {
		return 'Er traf in ' . dct_zahlwort( $n ) . ' Spielen. ' . array( 's' => "Gladbach hat trotzdem $alle gewonnen.", 'u' => dct_satzanfang( $alle ) . ' gingen unentschieden aus.', 'n' => "Gladbach hat $alle verloren." )[ array_search( $n, $arten, true ) ];
	}
	$teile = array();
	if ( $arten['s'] ) {
		$teile[] = 'gewann ' . dct_mal( $arten['s'], false );
	}
	if ( $arten['u'] ) {
		$teile[] = 'spielte ' . dct_mal( $arten['u'], false ) . ' unentschieden';
	}
	if ( $arten['n'] ) {
		$teile[] = 'verlor ' . dct_mal( $arten['n'], false );
	}
	return 'Er traf in ' . dct_zahlwort( $n ) . ' Spielen. Gladbach ' . dct_aufzaehlung( $teile ) . '.';
}

/** Vor dem Namen des Spiels: „/saison/“, leer, solange es die Seite nicht gibt. */
function dct_striche_basis() {
	$seite = dct_seite_url( 'saison' );
	return $seite && get_option( 'permalink_structure' ) ? trailingslashit( (string) wp_parse_url( $seite, PHP_URL_PATH ) ) : '';
}

/** In welcher Spielzeit ein Spiel lag. Der Pokal von 1969/70 ging wegen der Weltmeisterschaft erst im August 1970 zu Ende. js/gegenspieler.js rechnet genauso. */
function dct_striche_jahr( $s ) {
	return dct_spielzeit_von( $s[0] ) - ( 'DFB-Pokal' === $s[5] && 197007 <= intdiv( $s[0], 100 ) && $s[0] < 19700901 ? 1 : 0 );
}

/** Die Adresse des Spielberichts, leer, solange es die Seite nicht gibt. */
function dct_striche_url( $s ) {
	$jahr = dct_striche_jahr( $s );
	return dct_striche_basis() ? dct_striche_basis() . $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 ) . '/' . $s[6] . '/' : '';
}

/** „14. Januar 2026“ */
function dct_striche_tag( $tag ) {
	$monate = array( 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	return ( $tag % 100 ) . ".\u{a0}" . $monate[ intdiv( $tag, 100 ) % 100 - 1 ] . ' ' . intdiv( $tag, 10000 );
}

/** „12., 45.+1 und 60. Minute“ */
function dct_striche_minuten( $tore ) {
	$teile = array_map( fn( $t ) => dct_zettel_minute( array( $t[1], $t[2] & 2 ), $t[2] & 4 ? 120 : 90 ), $tore );
	$elfer = count( array_filter( $tore, fn( $t ) => (bool) ( $t[2] & 1 ) ) );
	return dct_aufzaehlung( $teile ) . ' Minute' . ( $elfer ? ', ' . ( $elfer === count( $tore ) && 1 === $elfer ? 'Elfmeter' : 'davon ' . ( 1 === $elfer ? 'ein' : dct_zahlwort( $elfer ) ) . ' Elfmeter' ) : '' );
}

/** Die Spiele eines Spielers, das neueste zuerst. */
function dct_striche_spiele( $tore ) {
	$spiele = dct_striche()['spiele'];
	$je     = array();
	foreach ( $tore as $t ) {
		$je[ $t[0] ][] = $t;
	}
	$html = '';
	foreach ( array_reverse( $je, true ) as $nr => $liste ) {
		$s     = $spiele[ $nr ];
		$url   = dct_striche_url( $s );
		$wie   = $s[3] . ':' . $s[4];
		$wer   = $s[2] ? 'gegen ' . dct_gegner_den( $s[1] ) : dct_gegner_bei( $s[1] );
		$html .= '<li><b class="ist-' . dct_striche_art( $s ) . '">' . $wie . '</b><span>' . ( $url ? '<a href="' . esc_url( $url ) . '"><span class="screen-reader-text">' . $wie . ' </span>' . esc_html( $wer ) . '</a>' : esc_html( $wer ) ) . ' <small>' . esc_html( ( $s[5] ? $s[5] . ', ' : '' ) . dct_striche_tag( $s[0] ) . ', ' . ( count( $liste ) > 1 ? 'Tore' : 'Tor' ) . ' in der ' . dct_striche_minuten( $liste ) ) . '</small></span></li>';
	}
	return '<ol>' . $html . '</ol>';
}

/** Wer davon selbst einmal Gladbacher war: Name => Adresse der Spielerseite. */
function dct_striche_gladbacher() {
	static $aus = null;
	if ( null === $aus ) {
		$aus   = array();
		$leute = dct_striche()['leute'];
		foreach ( dct_gladbacher() as $id => $e ) {
			if ( isset( $leute[ $e['n'] ] ) && ! empty( $e['gg'] ) ) {
				$aus[ $e['n'] ] = dct_gladbacher_url( $id );
			}
		}
		$aus = array_filter( $aus );
	}
	return $aus;
}

/** Eine Zeile der Strichliste zum Aufklappen. */
function dct_striche_zeile( $name, $tore ) {
	$hier = dct_striche_gladbacher()[ $name ] ?? '';
	$n    = count( $tore );
	return '<details class="striche__mann" id="' . esc_attr( dct_striche_id( $name ) ) . '" data-name="' . esc_attr( $name ) . '"><summary><b>' . $n . '<span class="screen-reader-text"> ' . ( 1 === $n ? 'Tor' : 'Tore' ) . ':</span></b> <span class="striche__wer"><strong>' . esc_html( $name ) . '</strong> <small>' . esc_html( dct_striche_wo( $tore ) ) . '</small></span>' . dct_striche_zu( $tore ) . '</summary><div><p>' . esc_html( dct_striche_satz( $tore ) ) . ( $hier ? ' <a href="' . esc_url( $hier ) . '">' . esc_html( 'Er war selbst Gladbacher' ) . '</a>' : '' ) . '</p>' . dct_striche_spiele( $tore ) . '<p class="striche__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p></div></details>';
}

/** Wer mindestens drei Tore in einem Spiel schoss: array( Name, Tore ), das neueste Spiel zuerst. */
function dct_striche_dreimal() {
	$aus = array();
	foreach ( dct_striche()['leute'] as $name => $tore ) {
		foreach ( array_count_values( array_column( $tore, 0 ) ) as $nr => $n ) {
			if ( $n > 2 ) {
				$aus[] = array( $name, array_values( array_filter( $tore, fn( $t ) => $t[0] === $nr ) ) );
			}
		}
	}
	usort( $aus, fn( $a, $b ) => $b[1][0][0] <=> $a[1][0][0] );
	return $aus;
}

/** Die Verwandten einer Art, die mit den meisten Toren zuerst: array( Name, Name, Tore, Tore ). */
function dct_striche_familie( $art ) {
	$n   = fn( $wer ) => count( dct_striche()['leute'][ $wer ] ?? array() );
	$aus = array_filter( array_map( fn( $p ) => array( $p[0], $p[1], $n( $p[0] ), $n( $p[1] ) ), DCT_STRICHE_FAMILIE[ $art ] ), fn( $p ) => $p[2] && $p[3] );
	usort( $aus, fn( $a, $b ) => $b[2] + $b[3] <=> $a[2] + $a[3] );
	return $aus;
}

/** „9 und 5 Tore“, „7 Tore und 1 Tor“, „je ein Tor“ */
function dct_striche_beide( $a, $b ) {
	if ( $a === $b ) {
		return 1 === $a ? 'je ein Tor' : 'je ' . dct_zahlwort( $a ) . ' Tore';
	}
	$tore = fn( $n ) => $n . ( 1 === $n ? ' Tor' : ' Tore' );
	return 1 === min( $a, $b ) ? $tore( $a ) . ' und ' . $tore( $b ) : $a . ' und ' . $tore( $b );
}

/** Die besten Schützen eines Vereins gegen Gladbach: Name => Tore, die meisten zuerst. */
function dct_striche_verein( $verein ) {
	return dct_striche_vereine()[ dct_gegner_heute( $verein ) ] ?? array();
}

/** Zu jedem Gegner, wer wie oft traf: Verein => array( Name => Tore ), die meisten zuerst. Meiderich zählt zu Duisburg. */
function dct_striche_vereine() {
	static $aus = null;
	if ( null === $aus ) {
		$aus    = array();
		$spiele = dct_striche()['spiele'];
		foreach ( dct_striche()['leute'] as $name => $tore ) {
			foreach ( $tore as $t ) {
				$wo                  = dct_gegner_heute( $spiele[ $t[0] ][1] );
				$aus[ $wo ][ $name ] = ( $aus[ $wo ][ $name ] ?? 0 ) + 1;
			}
		}
		foreach ( $aus as &$liste ) {
			arsort( $liste );
		}
		unset( $liste );
		uksort( $aus, fn( $a, $b ) => strcasecmp( remove_accents( $a ), remove_accents( $b ) ) );
	}
	return $aus;
}

/** „Gerd Müller, 14“, bei Gleichstand „Thon und Lehnhoff, je 3“ oder „fünf Spieler, je 2“ */
function dct_striche_beste( $liste ) {
	$n   = reset( $liste );
	$wer = array_keys( $liste, $n, true );
	return array( count( $wer ) > 3 ? dct_satzanfang( dct_zahlwort( count( $wer ) ) ) . ' Spieler' : dct_aufzaehlung( $wer ), ( count( $wer ) > 1 ? 'je ' : '' ) . $n );
}

/** Auf den Seiten der Gegner: die Striche und „Am häufigsten traf Gerd Müller gegen Gladbach, 14-mal.“ mit Link zu allen Schützen des Vereins. */
function dct_striche_satz_verein( $verein ) {
	$url   = dct_seite_url( 'ihr-schon-wieder' );
	$liste = $url ? dct_striche_verein( $verein ) : array();
	if ( count( $liste ) < 3 || reset( $liste ) < 2 ) {
		return '';
	}
	$n   = reset( $liste );
	$wer = array_keys( $liste, $n, true );
	$bild = 1 === count( $wer ) ? dct_striche_zu( array_values( array_filter( dct_striche()['leute'][ $wer[0] ], fn( $t ) => dct_gegner_heute( dct_striche()['spiele'][ $t[0] ][1] ) === dct_gegner_heute( $verein ) ) ) ) : '';
	return '<div class="gegen__striche">' . $bild . '<p>' . ( 1 === count( $wer ) ? esc_html( 'Am häufigsten traf ' . $wer[0] . ' gegen Gladbach, ' . dct_mal( $n, false ) . '.' ) : esc_html( ( count( $wer ) < 4 ? dct_aufzaehlung( $wer ) : dct_satzanfang( dct_zahlwort( count( $wer ) ) ) . ' Spieler' ) . ' trafen am häufigsten gegen Gladbach, je ' . dct_mal( $n, false ) . '.' ) ) . ' <a href="' . esc_url( $url . '#verein-' . dct_striche_id( $verein ) ) . '">' . esc_html( 'Alle ' . dct_zahlwort( count( $liste ) ) . ' Torschützen' ) . '</a></p></div>';
}

/** Alles für js/gegenspieler.js. */
function dct_striche_js() {
	$d     = dct_striche();
	$leute = array();
	foreach ( $d['leute'] as $name => $tore ) {
		$leute[] = array( $name, array_merge( ...$tore ) );
	}
	$vereine = array_values( array_unique( array_column( $d['spiele'], 1 ) ) );
	return array(
		'adresse'    => dct_striche_basis(),
		'vereine'    => array_map( fn( $v ) => array( $v, 'gegen ' . dct_gegner_den( $v ), dct_gegner_bei( $v ), dct_gegner_heute( $v ) ), $vereine ),
		'spiele'     => array_map( fn( $s ) => array( $s[0], array_search( $s[1], $vereine, true ), $s[2], $s[3], $s[4], $s[5], $s[6] ), $d['spiele'] ),
		'leute'      => $leute,
		'gladbacher' => dct_striche_gladbacher(),
		'woerter'    => array_map( 'dct_zahlwort', range( 0, 12 ) ),
	);
}

/** Kachelbild: ein Bündel Striche. */
function dct_striche_silhouette() {
	return '<svg class="silhouette striche__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false"><rect width="160" height="90" fill="#0a1210"/><path d="M40 18L38 74M60 16L61 75M80 17L79 73M100 16L102 74"/><path class="ist-quer" d="M22 62L122 27"/></svg>';
}
