<?php
/**
 * Was nur auf diesen einen Gladbacher zutrifft. Aus Archiv und Eckdaten kommen viele Kandidaten zusammen, jeder mit einem Gewicht: Je seltener,
 * desto weiter vorn. So erzählt auch die Seite eines Mannes mit drei Einsätzen etwas, das auf keiner anderen steht.
 */
defined( 'ABSPATH' ) || exit;

/** Weltmeister und Europameister: Turnier => Land. Wer dabei war und für das Land spielte, hat den Titel. */
const DCT_GLADBACHER_TITEL = array( 'WM 1954' => 'Deutschland', 'WM 1974' => 'Deutschland', 'WM 1990' => 'Deutschland', 'WM 2014' => 'Deutschland', 'EM 1972' => 'Deutschland', 'EM 1980' => 'Deutschland', 'EM 1992' => 'Dänemark', 'EM 1996' => 'Deutschland' );

/** Womit verglichen wird: Kürzel je Land, Ort, Geburtstag, Verein davor und danach, Vorname, dazu Ranglisten. */
function dct_gladbacher_lage() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array_fill_keys( array( 'land', 'ort', 'tag', 'nach', 'vor', 'vorname', 'gross', 'erst', 'tor', 'elf', 'ohne' ), array() );
	$tor = array();
	foreach ( dct_tor_liste() as $t ) {
		$tor[ $t['wer'] ] ??= $t['zeit'];
	}
	foreach ( dct_gladbacher() as $id => $e ) {
		foreach ( dct_gladbacher_laender( $e ) as $l ) {
			$aus['land'][ $l ][] = $id;
		}
		$aus['ort'][ $e['o'] ][]               = $id;
		$aus['tag'][ in_array( $id, array( 'frantisek-straka', 'zeljko-sopic' ), true ) ? '' : substr( $e['g'], 5 ) ][] = $id; // Bei den beiden nennen die Quellen verschiedene Tage.
		$aus['vorname'][ explode( ' ', $e['n'] )[0] ][] = $id;
		foreach ( array( 'vor', 'nach' ) as $k ) {
			$v = dct_gladbacher_nebenan( $e, $k );
			if ( $v ) {
				$aus[ $k ][ $v[0] ][] = $id;
			}
		}
		if ( $e['h'] ) {
			$aus['gross'][ $id ] = $e['h'];
		}
		// Das erste Pflichtspieltor. Wer vor 1965 kam, traf vielleicht schon früher.
		$zeit = $tor[ $e['wer'] ] ?? 0;
		if ( $zeit && ( $e['z'][0][0] ?? 0 ) > 1964 && 10 === strlen( $e['g'] ) ) {
			$aus['tor'][ $id ]  = $zeit;
			$aus['erst'][ $id ] = (int) date_diff( date_create( $e['g'] ), date_create( dct_tag_iso( $zeit ) ) )->days;
		}
		$n = array_sum( array_map( fn( $l ) => (int) $l[1], $e['e'] ) );
		if ( $n ) {
			$aus['elf'][ $id ] = $n;
		}
		if ( $e['sp'] && ! $e['wer'] && 0 === $e['to'] && 'Tor' !== $e['p'] && ( $e['z'][0][0] ?? 0 ) > 1964 ) {
			$aus['ohne'][ $id ] = $e['sp'];
		}
	}
	asort( $aus['erst'] );
	arsort( $aus['gross'] );
	arsort( $aus['elf'] );
	arsort( $aus['ohne'] );
	return $aus;
}

/** Für welche Länder er steht: Nationalelf oder Pass. Deutschland zählt nicht, und Staaten, die es nicht mehr gibt, auch nicht. */
function dct_gladbacher_laender( $e ) {
	$weg = array( 'Deutschland', 'DDR', 'Sowjetunion', 'Jugoslawien', 'Bundesrepublik Jugoslawien', 'Tschechoslowakei', 'Serbien und Montenegro' );
	$elf = array_diff( array_column( $e['e'], 0 ), $weg );
	return array_values( array_unique( $elf ? $elf : ( in_array( 'Deutschland', array_column( $e['e'], 0 ), true ) ? array() : array_slice( array_diff( $e['l'], $weg ), 0, 1 ) ) ) );
}

/** Die Station direkt vor der ersten oder nach der letzten Gladbacher Zeit, ohne zweite Mannschaften und Leihen. */
function dct_gladbacher_nebenan( $e, $wo ) {
	$grenze = 'vor' === $wo ? $e['z'][0][0] ?? null : ( $e['z'] ? end( $e['z'] )[1] : null );
	$hand   = 'vor' === $wo ? ( isset( $e['lv'] ) && $e['lv'][1] === $grenze ? $e['lv'][0] : ( $e['kam'][ $grenze ] ?? '' ) ) : '';
	if ( $hand ) {
		return array( $hand, $grenze, $grenze );
	}
	$da     = array_filter( $grenze ? $e['v'] : array(), fn( $v ) => ! $v[5] && ! str_ends_with( $v[0], ' II' ) && ( 'vor' === $wo ? $v[2] && abs( $v[2] - $grenze ) < 2 && $v[1] < $grenze : abs( $v[1] - $grenze ) < 2 && $v[1] >= $grenze ) );
	return $da ? ( 'vor' === $wo ? end( $da ) : reset( $da ) ) : null;
}

/** Namen anderer Gladbacher mit Link, höchstens so viele, die mit den meisten Spielen zuerst. */
function dct_gladbacher_namen( $ids, $ohne, $hoechstens = 4 ) {
	$alle = dct_gladbacher();
	$ids  = array_values( array_diff( $ids, array( $ohne ) ) );
	usort( $ids, fn( $a, $b ) => (int) $alle[ $b ]['sp'] <=> (int) $alle[ $a ]['sp'] );
	$mehr = count( $ids ) - $hoechstens;
	$teile = array_map( fn( $id ) => dct_gladbacher_link( $alle[ $id ] ), array_slice( $ids, 0, $mehr > 1 ? $hoechstens : $hoechstens + 1 ) );
	return dct_aufzaehlung( $mehr > 1 ? array_merge( $teile, array( dct_zahlwort( $mehr ) . ' andere' ) ) : $teile );
}

/** Ein Spiel als Link: „am 26. April 1986“. Der Tag steht als 19860426 da. */
function dct_gladbacher_spieltag( $tag ) {
	$zeit = gmmktime( 12, 0, 0, intdiv( $tag, 100 ) % 100, $tag % 100, intdiv( $tag, 10000 ) );
	$text = 'am ' . wp_date( 'j. F Y', $zeit );
	$jahr = (int) wp_date( 'Y', $zeit ) - ( (int) wp_date( 'n', $zeit ) < 7 ? 1 : 0 );
	foreach ( dct_zettel( $jahr ) as $z ) {
		if ( dct_tag( $z['zeit'] ) === (int) $tag ) {
			$url = dct_zettel_url( $z, $jahr );
			return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
		}
	}
	return esc_html( $text );
}

/** „17 Jahren und 345 Tagen“ */
function dct_gladbacher_tage( $e, $zeit ) {
	$d    = date_create( $e['g'] );
	$am   = date_create( wp_date( 'Y-m-d', $zeit ) );
	$j    = (int) date_diff( $d, $am )->y;
	$rest = (int) date_diff( $d->modify( "+$j years" ), $am )->days;
	return $j . ' Jahren' . ( $rest ? ' und ' . dct_menge( $rest, 'Tag', 'Tagen' ) : '' );
}

/** Ein Tor, das den Sieg brachte: Nach ihm stand Gladbach mit einem Tor vorn und gewann, ohne noch einmal nachlegen zu müssen. */
function dct_gladbacher_siegtor( $t ) {
	return $t['tore'] > $t['gegen'] && (int) $t['zum'] === $t['gegen'] + 1;
}

/** „aus Ghana“, „aus der Schweiz“, „aus den USA“ */
function dct_gladbacher_aus( $land ) {
	$mit = array( 'Niederlande' => 'den Niederlanden', 'USA' => 'den USA' );
	return 'aus ' . ( $mit[ $land ] ?? ( in_array( $land, array( 'Schweiz', 'Türkei', 'Ukraine', 'Slowakei', 'Elfenbeinküste', 'Tschechoslowakei', 'Sowjetunion', 'DDR', 'Republik Kongo', 'DR Kongo', 'Bundesrepublik Jugoslawien' ), true ) ? 'der ' : '' ) . $land );
}

/** „kein anderer“, „nur einer“, „nur drei“ stehen in einer Rangliste vor ihm. */
function dct_gladbacher_davor( $rang ) {
	return 1 === $rang ? 'Kein anderer Gladbacher' : 'Nur ' . ( 2 === $rang ? 'ein' : dct_zahlwort( $rang - 1 ) ) . ' Gladbacher';
}

/** Schoss er für einen dieser Gegner in 25 oder mehr Ligaspielen nur ein Tor, und zwar gegen Gladbach? array( Verein, Spiele ) oder null. */
function dct_gladbacher_einziges( $e, $tore ) {
	foreach ( $tore as $g ) {
		$dort = array_filter( $e['v'], fn( $v ) => dct_archiv_verein( $v[0] ) === dct_archiv_verein( $g[1] ) );
		$v    = reset( $dort );
		$jahr = intdiv( $g[0], 10000 );
		if ( 1 === count( $dort ) && 1 === $v[4] && $v[3] > 24 && $v[1] <= $jahr && $jahr <= ( $v[2] ?? 9999 ) ) {
			return array( $g[1], $v[3] );
		}
	}
	return null;
}

/**
 * Alles, was an ihm besonders ist, das Seltenste zuerst: art, wort (groß gesetzt), text (HTML). Höchstens zwei Punkte zum selben Thema.
 *
 * @param array      $e Eckdaten aus dct_gladbacher().
 * @param array|null $s Der Schütze aus dct_torjaeger().
 */
function dct_gladbacher_besonderes( $e, $s, $anzahl = 4 ) {
	$id   = $e['id'];
	$l    = dct_gladbacher_lage();
	$aus  = array();
	$satz = fn( $art, ...$wahl ) => $wahl[ crc32( $id . $art ) % count( $wahl ) ];
	$rang = fn( $liste ) => isset( $liste[ $id ] ) ? 1 + count( array_filter( $liste, fn( $x ) => $x > $liste[ $id ] ) ) : 0;
	$rein = function ( $p, $art, $wort, $text ) use ( &$aus ) {
		$aus[] = array( 'p' => $p, 'art' => $art, 'wort' => (string) $wort, 'text' => $text );
	};
	$erst  = $e['z'][0][0] ?? 0;
	$letzt = $e['z'] ? end( $e['z'] )[1] ?? 9999 : 0;
	$alte  = array_filter( dct_profil_zeiten(), fn( $z ) => in_array( $z['jahr'], $e['j'], true ) && ! $z['neu'] && ! $z['laeuft'] );

	/* Nationalelf. */
	foreach ( array_reverse( $e['t'] ) as $t ) {
		$jahr = (int) substr( $t, 3 );
		$land = DCT_GLADBACHER_TITEL[ $t ] ?? '';
		if ( $land && in_array( $land, array_column( $e['e'], 0 ), true ) ) {
			$da = (bool) array_filter( $e['z'], fn( $z ) => $z[0] < $jahr && ( $z[1] ?? 9999 ) >= $jahr );
			$rein( 88, 'elf', ( 'W' === $t[0] ? 'Weltmeister ' : 'Europameister ' ) . $jahr, $da ? 'Den Titel holte er mit ' . $land . ', als er in Gladbach spielte.' : ( $erst >= $jahr ? 'Den Titel mit ' . $land . ' hatte er schon, als er nach Gladbach kam.' : 'Den Titel holte er mit ' . $land . ', da war seine Gladbacher Zeit schon vorbei.' ) );
			break;
		}
	}
	$elf = $rang( $l['elf'] );
	$n   = $l['elf'][ $id ] ?? 0;
	if ( $n > 9 && $e['sp'] && $n > 2 * $e['sp'] ) {
		$rein( 74, 'elf', $n . ' zu ' . $e['sp'], 'Er machte ' . $n . ' Länderspiele, aber nur ' . ( 1 === $e['sp'] ? 'ein Ligaspiel' : dct_zahlwort( $e['sp'] ) . ' Ligaspiele' ) . ' für Gladbach.' );
	} elseif ( $elf && $elf < 11 ) {
		$rein( 75 - $elf, 'elf', $n . ' Länderspiele', dct_gladbacher_davor( $elf ) . ( $elf > 2 ? ' spielten' : ' spielte' ) . ' öfter für ' . ( $elf > 2 ? 'ihr' : 'sein' ) . ' Land.' );
	}

	/* Bestenlisten. */
	$platz = dct_gladbacher_rang( $e );
	if ( $platz && $platz < 16 && $erst > 1949 ) {
		$rein( 92 - $platz, 'spiele', $e['sp'] . ' Ligaspiele', dct_gladbacher_davor( $platz ) . ( $platz > 2 ? ' machten' : ' machte' ) . ' mehr.' );
	}
	if ( $s && $s['liga'] && $s['platz'] < 16 ) {
		$rein( 91 - $s['platz'], 'tore', $s['liga'] . ' Bundesligatore', dct_gladbacher_davor( $s['platz'] ) . ( $s['platz'] > 2 ? ' trafen' : ' traf' ) . ' in der Bundesliga öfter.' );
	}

	/* Herkunft. */
	$land = dct_gladbacher_laender( $e )[0] ?? '';
	if ( $land ) {
		$wer  = $l['land'][ $land ];
		$von  = dct_gladbacher_aus( $land );
		$fuer = 'ür ' . ( str_starts_with( $von, 'aus de' ) ? 'die ' : '' ) . $land;
		// Einen Pass aus England gibt es nicht, nur einen britischen.
		$pass = in_array( $land, array( 'England', 'Schottland', 'Wales', 'Nordirland' ), true ) ? array( 'Einen britischen Pass', 'einem britischen Pass' ) : array( 'Einen Pass ' . $von, 'einem Pass ' . $von );
		$elf  = array_filter( $wer, fn( $x ) => in_array( $land, array_column( dct_gladbacher()[ $x ]['e'], 0 ), true ) );
		// Wo jemand geboren ist, sagt das Land hier nicht: Grifo spielte für Italien und kommt aus Pforzheim.
		if ( 1 === count( $wer ) ) {
			// Einen zweiten Pass kennt die Liste nicht, deshalb steht hier nur, was sicher ist.
			if ( $elf ) {
				$rein( 80, 'land', $land, $satz( 'land', 'Außer ihm spielte noch kein Gladbacher f' . $fuer . '.', 'Weder vor noch nach ihm hatte Gladbach einen Nationalspieler ' . $von . '.' ) );
			}
		} elseif ( count( $wer ) < 6 ) {
			$rein( 62 - count( $wer ), 'land', $land, count( $elf ) === count( $wer ) ? 'F' . $fuer . ( 2 === count( $wer ) ? ' spielte' : ' spielten' ) . ' auch ' . dct_gladbacher_namen( $wer, $id ) . '.' : $pass[0] . ( 2 === count( $wer ) ? ' hatte' : ' hatten' ) . ' auch ' . dct_gladbacher_namen( $wer, $id ) . '.' );
		} else {
			$rein( 32, 'land', $land, 'Einer von ' . dct_zahlwort( count( $wer ) ) . ' Gladbachern mit ' . $pass[1] . ', wie ' . dct_gladbacher_namen( array_slice( array_diff( $wer, array( $id ) ), crc32( $id ) % ( count( $wer ) - 3 ), 3 ), $id ) . '.' );
		}
	}
	$ort = $e['o'] ? $l['ort'][ $e['o'] ] : array();
	if ( 'Mönchengladbach' === $e['o'] ) {
		$rein( 57, 'ort', 'Von hier', 'Einer von ' . dct_zahlwort( count( $ort ) ) . ' Gladbachern, die in Mönchengladbach zur Welt kamen.' );
	} elseif ( count( $ort ) > 1 && count( $ort ) < 10 ) {
		$rein( 53 - count( $ort ) + ( $land ? 8 : 0 ), 'ort', 'Aus ' . $e['o'], 'Auch ' . dct_gladbacher_namen( $ort, $id ) . ( 2 === count( $ort ) ? ' wurde' : ' wurden' ) . ' hier geboren.' );
	}
	$tag = 10 === strlen( $e['g'] ) && ! in_array( $id, $l['tag'][''] ?? array(), true ) ? array_diff( $l['tag'][ substr( $e['g'], 5 ) ] ?? array(), array( $id ) ) : array();
	if ( $tag ) {
		$zwilling = array_filter( $tag, fn( $x ) => dct_gladbacher()[ $x ]['g'] === $e['g'] );
		$wann     = wp_date( 'j. F', (int) strtotime( $e['g'] . ' 12:00 UTC' ) );
		if ( $zwilling ) {
			$bruder = array_intersect( $zwilling, array_column( $e['f'], 1 ) ) || dct_gladbacher_nach( $e ) === dct_gladbacher_nach( dct_gladbacher()[ reset( $zwilling ) ] );
			$rein( 90, 'tag', $wann . ' ' . substr( $e['g'], 0, 4 ), ( $bruder ? 'Am selben Tag kam sein Zwillingsbruder zur Welt: ' : 'Am selben Tag im selben Jahr geboren: ' ) . dct_gladbacher_namen( $zwilling, $id ) . '.' );
		} else {
			$rein( 41, 'tag', $wann, $e['x'] ? 'Den Geburtstag teilte er sich mit ' . dct_gladbacher_namen( $tag, $id ) . '.' : $satz( 'tag', 'Den Geburtstag teilt er sich mit ' . dct_gladbacher_namen( $tag, $id ) . '.', 'Am selben Tag wie er ' . ( count( $tag ) > 1 ? 'haben ' : 'hat ' ) . dct_gladbacher_namen( $tag, $id ) . ' Geburtstag.' ) );
		}
	}
	if ( $e['h'] ) {
		$lang = $rang( $l['gross'] );
		$kurz = 1 + count( array_filter( $l['gross'], fn( $x ) => $x < $e['h'] ) );
		if ( min( $lang, $kurz ) < 5 ) {
			$k = min( $lang, $kurz );
			$rein( 73 - 2 * $k, 'gross', dct_spieler_zahl( $e['h'] / 100, 2 ) . ' Meter', dct_gladbacher_davor( $k ) . ( $k > 2 ? ' waren' : ' war' ) . ( $lang < $kurz ? ' größer.' : ' kleiner.' ) );
		}
	}

	/* Tore. */
	$d = $s ? dct_torseite( $s ) : null;
	if ( $d ) {
		$tore   = $d['tore'];
		$spiele = count( $d['spiele'] );
		$n      = count( $tore );
		list( $sieg, $remis, $aus_n ) = $d['bilanz'];
		if ( 1 === $n && dct_gladbacher_siegtor( $tore[0] ) ) {
			$rein( 68, 'tor', 'Siegtor', 'Er traf nur einmal, und dieses Tor entschied das Spiel ' . esc_html( dct_gegen( $tore[0] ) ) . '.' );
		}
		if ( $spiele > 2 && $sieg === $spiele ) {
			$rein( 66 + min( 12, $spiele ), 'tor', 'Immer gewonnen', $satz( 'serie', 'In ' . dct_zahlwort( $spiele ) . ' Spielen traf er, und jedes Mal gewann Gladbach.', 'Wenn er traf, war es ein Sieg. Das galt für alle ' . dct_zahlwort( $spiele ) . ' Spiele mit einem Tor von ihm.' ) );
		} elseif ( $spiele > 3 && ! $aus_n ) {
			$rein( 58 + min( 14, $spiele ), 'tor', 'Nie verloren', 'In ' . dct_zahlwort( $spiele ) . ' Spielen traf er, und Gladbach verlor keins davon: ' . ( $sieg > 12 ? $sieg . ' Siege und ' . $remis : ( 1 === $sieg ? 'ein Sieg' : dct_zahlwort( $sieg ) . ' Siege' ) . ' und ' . ( 1 === $remis ? 'ein' : dct_zahlwort( $remis ) ) ) . ' Remis.' );
		} elseif ( $spiele > 1 && $aus_n === $spiele ) {
			$rein( 63, 'tor', 'Kein Glück', ( 2 === $spiele ? 'Beide' : 'Alle ' . dct_zahlwort( $spiele ) ) . ' Spiele, in denen er traf, gingen verloren.' );
		} elseif ( $spiele > 3 && ! $sieg ) {
			$rein( 64, 'tor', 'Kein Sieg', 'In ' . dct_zahlwort( $spiele ) . ' Spielen traf er, gewonnen hat Gladbach keins davon.' );
		}
		list( $heim, $fern, $neutral ) = $d['wo'];
		if ( $n > 3 && ( $heim === $n || $fern === $n ) ) {
			$rein( 65, 'ort-tor', $heim === $n ? 'Nur daheim' : 'Nur auswärts', 'Alle ' . dct_zahlwort( $n ) . ' Tore schoss er ' . ( $heim === $n ? 'vor eigenem Publikum.' : 'in fremden Stadien.' ) );
		}
		$gern = array_key_first( $d['gegner'] );
		if ( $n > 2 && $d['gegner'][ $gern ] > 2 && $d['gegner'][ $gern ] >= $n * .4 ) {
			$rein( 62, 'gegner', dct_zahlwort( $d['gegner'][ $gern ], true ) . ' gegen ' . $gern, dct_zahlwort( $d['gegner'][ $gern ], true ) . ' seiner ' . dct_zahlwort( $n ) . ' Tore schoss er gegen ' . dct_gegner_den( $gern ) . '.' );
		}
		$zeit = array_column( $tore, 'bei' );
		if ( $n > 4 && min( $zeit ) > 45 ) {
			$rein( 66, 'minute', 'Zweite Hälfte', 'Alle ' . dct_zahlwort( $n ) . ' Tore schoss er nach der Pause.' );
		} elseif ( $n > 4 && max( $zeit ) < 46 ) {
			$rein( 66, 'minute', 'Erste Hälfte', 'Alle ' . dct_zahlwort( $n ) . ' Tore schoss er vor der Pause.' );
		} else {
			$spaet = count( array_filter( $zeit, fn( $m ) => $m > 84 ) );
			if ( $spaet > 2 && $spaet >= $n * .3 ) {
				$rein( 60, 'minute', 'Spät dran', dct_zahlwort( $spaet, true ) . ' seiner ' . dct_zahlwort( $n ) . ' Tore fielen in den letzten sechs Minuten oder in der Nachspielzeit.' );
			}
		}
		if ( $d['elfer'] > 2 && $d['elfer'] >= $n * .4 && $d['elfer'] < $n ) {
			$rein( 58, 'elfer', 'Vom Punkt', dct_zahlwort( $d['elfer'], true ) . ' seiner ' . dct_zahlwort( $n ) . ' Tore waren Elfmeter.' );
		} elseif ( $n > 1 && $d['elfer'] === $n ) {
			$rein( 68, 'elfer', 'Nur Elfmeter', 'Alle ' . dct_zahlwort( $n ) . ' Tore schoss er vom Punkt.' );
		}
		if ( isset( $l['erst'][ $id ] ) ) {
			$jung = 1 + count( array_filter( $l['erst'], fn( $x ) => $x < $l['erst'][ $id ] ) );
			$alt  = $rang( $l['erst'] );
			if ( $jung < 11 ) {
				$rein( 86 - 2 * $jung, 'jung', dct_gladbacher_alter( $e['g'], wp_date( 'Y-m-d', $l['tor'][ $id ] ) ) . ' Jahre jung', 'Mit ' . dct_gladbacher_tage( $e, $l['tor'][ $id ] ) . ' schoss er sein erstes Pflichtspieltor. ' . ( 1 === $jung ? 'Jünger war seit 1965 keiner.' : 'Jünger ' . ( 2 === $jung ? 'war seit 1965 nur einer.' : 'waren seit 1965 nur ' . dct_zahlwort( $jung - 1 ) . '.' ) ) );
			} elseif ( $alt < 6 ) {
				$rein( 76 - 2 * $alt, 'jung', 'Mit ' . dct_gladbacher_alter( $e['g'], wp_date( 'Y-m-d', $l['tor'][ $id ] ) ), 'Sein erstes Tor für Gladbach schoss er mit ' . dct_gladbacher_tage( $e, $l['tor'][ $id ] ) . '. ' . ( 1 === $alt ? 'Kein anderer Torschütze musste so lange warten.' : 'Älter ' . ( 2 === $alt ? 'war beim ersten Tor nur einer.' : 'waren beim ersten Tor nur ' . dct_zahlwort( $alt - 1 ) . '.' ) ) );
			}
		}
		if ( $d['gross'] && count( $d['gross'][0]['tore'] ) >= $n * .4 && $n > 3 ) {
			$g = $d['gross'][0];
			$u = dct_tor_url( $g['tor'] );
			$t = esc_html( $g['tor']['tore'] . ':' . $g['tor']['gegen'] . ' ' . dct_gegen( $g['tor'] ) );
			$rein( 69, 'gross-tag', 'An einem Tag', dct_zahlwort( count( $g['tore'] ), true ) . ' seiner ' . dct_zahlwort( $n ) . ' Tore schoss er am selben Tag, beim ' . ( $u ? '<a href="' . esc_url( $u ) . '">' . $t . '</a>' : $t ) . '.' );
		}
	} elseif ( isset( $l['ohne'][ $id ] ) && $e['sp'] > 24 ) {
		$k = $rang( $l['ohne'] );
		$rein( 77 - min( 20, $k ), 'tor', $e['sp'] . ' Spiele, kein Tor', $k < 12 ? dct_gladbacher_davor( $k ) . ( $k > 2 ? ' spielten' : ' spielte' ) . ' im Feld länger, ohne je zu treffen.' : 'Ein Tor in der Liga gelang ihm in Gladbach nie.' );
	}

	/* Tore gegen Gladbach. */
	$gg   = $erst && $e['z'] && $e['j'] ? dct_ausger_von( $e ) : array();
	$vor  = array_values( array_filter( $gg, fn( $g ) => 'vor' === dct_ausger_wann( $e, (int) $g[0] ) ) );
	$nach = array_values( array_filter( $gg, fn( $g ) => 'vor' !== dct_ausger_wann( $e, (int) $g[0] ) ) );
	$wann = fn( $g ) => dct_gladbacher_spieltag( $g[0] ) . ' für ' . esc_html( dct_gegner_den( $g[1] ) );
	$nur  = $nach ? dct_gladbacher_einziges( $e, $nach ) : null;
	$mehr = dct_ausger_verweis( $id );
	if ( $vor && $nach ) {
		$n = count( $vor ) + count( $nach );
		$rein( 83 + min( 4, $n ), 'gg', dct_mal( $n, true ) . ' gegen Gladbach', dct_mal( count( $vor ), true ) . ' traf er in der Liga, bevor er kam, ' . ( count( $vor ) > 1 ? 'zuerst ' : '' ) . $wann( $vor[0] ) . ', und ' . dct_mal( count( $nach ) ) . ' danach, ' . ( count( $nach ) > 1 ? 'zuletzt ' : '' ) . $wann( end( $nach ) ) . '.' . $mehr );
	} elseif ( $nur && 1 === count( $nach ) ) {
		$rein( 88, 'gg', 'Nur gegen Gladbach', 'Später machte er ' . $nur[1] . ' Ligaspiele für ' . esc_html( dct_gegner_den( $nach[0][1] ) ) . ' und schoss dabei ein einziges Tor: ' . dct_gladbacher_spieltag( $nach[0][0] ) . ' gegen Gladbach.' . $mehr );
	} elseif ( $nach ) {
		$n = count( $nach );
		$rein( 83 + min( 4, $n ), 'gg', $n > 1 ? dct_mal( $n, true ) . ' gegen Gladbach' : 'Für ' . dct_gegner_den( $nach[0][1] ), ( $n > 1 ? 'So oft traf er später in der Liga, zuerst ' . $wann( $nach[0] ) . '.' . ( $nur ? ' Für ' . esc_html( dct_gegner_den( $nur[0] ) ) . ' war es in ' . $nur[1] . ' Ligaspielen sein einziges Tor.' : '' ) : 'Später traf er auch gegen Gladbach: ' . dct_gladbacher_spieltag( $nach[0][0] ) . ' in der ' . $nach[0][2] . '. Minute.' ) . $mehr );
	} elseif ( $vor ) {
		$n = count( $vor );
		$rein( 81 + min( 4, $n ), 'gg', $n > 1 ? 'Erst Gegner' : 'Für ' . dct_gegner_den( $vor[0][1] ), ( $n > 1 ? 'Bevor er kam, hatte er in der Liga ' . dct_mal( $n ) . ' gegen Gladbach getroffen, zuerst ' . $wann( $vor[0] ) . '.' : 'Bevor er kam, hatte er gegen Gladbach getroffen: ' . dct_gladbacher_spieltag( $vor[0][0] ) . ' in der ' . $vor[0][2] . '. Minute.' ) . $mehr );
	}

	/* Kommen und Gehen. */
	foreach ( dct_trainer_liste() as $t ) {
		if ( $t[0] === $e['n'] ) {
			$u = dct_bank_url( $t[0] );
			$rein( 82, 'trainer', 'Auch Trainer', 'Später saß er in Gladbach ' . ( $u ? '<a href="' . esc_url( $u ) . '">auf der Bank</a>' : 'auf der Bank' ) . '.' );
			break;
		}
	}
	$pausen = 0;
	foreach ( array_slice( $e['z'], 1 ) as $i => $z ) {
		$pausen += $z[0] - $e['z'][ $i ][1] > 1 ? 1 : 0;
	}
	if ( $pausen ) {
		$rein( 62 + 6 * $pausen, 'weg', 1 === $pausen ? 'Kam zurück' : 'Kam ' . dct_mal( $pausen ) . ' zurück', 1 === $pausen ? 'Er ging ' . $e['z'][0][1] . ' und stand ' . end( $e['z'] )[0] . ' wieder im Kader.' : 'Zum ersten Mal ging er ' . $e['z'][0][1] . ', zum letzten Mal kam er ' . end( $e['z'] )[0] . '.' );
	}
	foreach ( array( 'nach' => 'Nächster Verein', 'vor' => 'Verein davor' ) as $k => $wo ) {
		$v = dct_gladbacher_nebenan( $e, $k );
		$w = $v ? $l[ $k ][ $v[0] ] : array(); // Gezählt wird unter dem heutigen Namen, da steht der von damals.
		if ( count( $w ) > 1 && count( $w ) < 10 ) {
			$rein( 52 - count( $w ), 'weg', dct_verein_damals( $v[0], $v[ 'vor' === $k ? 2 : 1 ] ), $wo . '. Denselben Weg ' . ( 2 === count( $w ) ? 'nahm ' : 'nahmen ' ) . dct_gladbacher_namen( $w, $id, 3 ) . '.' );
		}
	}
	$alt = 10 === strlen( $e['g'] ) && $erst > 1964 ? $erst - (int) substr( $e['g'], 0, 4 ) : 0;
	if ( $alt > 32 ) {
		$rein( 67, 'alter', 'Mit ' . $alt, 'So alt wurde er in dem Jahr, in dem er nach Gladbach kam.' );
	}

	/* Was Gladbach in seinen Jahren gelang. */
	$titel   = array_merge( array(), ...array_column( $alte, 'titel' ) );
	$profil  = array_column( dct_profil_zeiten(), null, 'jahr' );
	$wechsel = array_filter( $alte, fn( $z ) => isset( $profil[ $z['jahr'] + 1 ] ) && $profil[ $z['jahr'] + 1 ]['liga'] !== $z['liga'] );
	if ( 1 === count( $e['j'] ) && $alte && empty( $e['uk'] ) ) {
		$z  = reset( $alte );
		$u  = dct_spielzeit_url( $z['jahr'] );
		$sa = $u ? '<a href="' . esc_url( $u ) . '">' . dct_torjaeger_zeit( $z['jahr'] ) . '</a>' : dct_torjaeger_zeit( $z['jahr'] );
		$rein( $titel ? 79 : ( $wechsel ? 71 : 44 ), 'jahr', 'Ein Jahr', 'Er gehörte nur ' . $sa . ' zum Kader. ' . ( $titel ? 'In diesem einen Jahr wurde Gladbach ' . dct_aufzaehlung( $titel ) . '.' : ( $wechsel ? ( 1 === $z['liga'] ? 'Am Ende stieg Gladbach ab.' : 'Am Ende stieg Gladbach auf.' ) : 'Gladbach wurde ' . ( 1 === $z['liga'] ? '' : 'in der 2. Liga ' ) . rtrim( dct_platz_wort( $z['platz'] ), '.' ) . '.' ) ) );
	} elseif ( count( $titel ) > 1 && count( $e['j'] ) < 13 ) {
		$rein( 50 + 2 * count( $titel ) + ( count( $titel ) >= count( $e['j'] ) ? 12 : 0 ), 'jahr', dct_menge( count( $titel ), 'Titel', 'Titel' ), 'So viele gewann Gladbach in seinen ' . dct_zahlwort( count( $e['j'] ) ) . ' Spielzeiten.' );
	} elseif ( count( $alte ) > 2 && ! $titel ) {
		$platz = array_column( array_filter( $alte, fn( $z ) => 1 === $z['liga'] ), 'platz' );
		if ( count( $platz ) > 2 && min( $platz ) > 8 && empty( dct_gladbacher_texte()[ $id ]['hinweis'] ) ) {
			$rein( 49 + min( $platz ), 'jahr', 'Nie besser als Platz ' . min( $platz ), 'In ' . dct_zahlwort( count( $platz ) ) . ' Bundesligajahren mit ihm kam Gladbach nicht weiter nach oben.' );
		} elseif ( count( $platz ) > 2 && max( $platz ) < 8 ) {
			$rein( 63 - max( $platz ), 'jahr', 'Nie schlechter als Platz ' . max( $platz ), 'In ' . dct_zahlwort( count( $platz ) ) . ' Bundesligajahren mit ihm landete Gladbach immer oben.' );
		}
	}
	// Wer im Winter ging, war im Frühjahr derselben Saison nicht mehr da. Und wer zweimal Trainer war, zählt einmal.
	$mit_ihm = fn( $x ) => in_array( $x['saison'], $e['j'], true ) && ( ! $e['z'] || dct_gladbacher_war_da( $e, $x ) );
	$bank    = array_unique( array_map( fn( $x ) => dct_trainer_liste()[ $x['trainer'] ][0], array_filter( dct_trainer_spiele(), $mit_ihm ) ) );
	if ( count( $bank ) > 5 ) {
		$rein( 42 + 2 * count( $bank ), 'bank', dct_menge( count( $bank ), 'Trainer', 'Trainer' ), 'So viele saßen in Gladbach auf der Bank, als er im Kader stand.' );
	}
	if ( in_array( 2003, $e['j'], true ) && in_array( 2004, $e['j'], true ) ) {
		$rein( 55, 'umzug', 'Beide Stadien', 'Er war dabei, als Gladbach 2004 vom Bökelberg in den neuen Park umzog.' );
	}
	if ( $erst && $erst < 1965 && in_array( 1965, $e['j'], true ) ) {
		$rein( 59, 'umzug', 'Von Anfang an', 'Er kam vor dem Aufstieg und gehörte 1965 zum ersten Bundesligakader.' );
	}

	/* Wenn sonst wenig da ist. */
	$name = $l['vorname'][ explode( ' ', $e['n'] )[0] ];
	if ( count( $name ) > 2 && str_contains( $e['n'], ' ' ) ) {
		$rein( 22 + min( 8, count( $name ) ), 'name', explode( ' ', $e['n'] )[0], 'So hießen ' . dct_zahlwort( count( $name ) ) . ' Gladbacher, zum Beispiel auch ' . dct_gladbacher_namen( array_slice( array_diff( $name, array( $id ) ), crc32( $id ) % max( 1, count( $name ) - 2 ), 2 ), $id ) . '.' );
	}
	if ( $e['j'] && count( $e['j'] ) < 4 ) {
		$hoch = array_filter( dct_trainer_spiele(), fn( $x ) => $mit_ihm( $x ) && $x['tore'] - $x['gegen'] > 3 );
		usort( $hoch, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'] ) );
		if ( $hoch ) {
			$rein( 30 + min( 12, $hoch[0]['tore'] - $hoch[0]['gegen'] ), 'hoch', $hoch[0]['tore'] . ':' . $hoch[0]['gegen'], 'Der höchste Ligasieg, als er im Kader stand: ' . esc_html( dct_gegen( $hoch[0] ) ) . ' ' . dct_gladbacher_spieltag( dct_tag( $hoch[0]['datum'] ) ) . '.' );
		}
	}

	// Neben einer langen Geschichte zählt nur, was wirklich etwas über ihn sagt. Ein geteilter Vorname oder Geburtstag ist dort Beiwerk, und wo es um
	// Krankheit, Sucht oder Tod geht, stört jede Kuriosität.
	if ( ! empty( dct_gladbacher_texte()[ $id ]['hinweis'] ) ) {
		return array();
	}
	if ( dct_gladbacher_gross( $id ) ) {
		$aus = array_filter( $aus, fn( $x ) => $x['p'] > ( 'bank' === $x['art'] ? 61 : 49 ) && ! in_array( $x['art'], array( 'name', 'hoch' ), true ) );
	}
	usort( $aus, fn( $a, $b ) => $b['p'] <=> $a['p'] );
	$da = array();
	return array_slice( array_values( array_filter( $aus, function ( $x ) use ( &$da ) {
		$neu = ! isset( $da[ $x['art'] ] ) && ! isset( $da[ 'wort ' . $x['wort'] ] );
		if ( $neu ) {
			$da[ $x['art'] ]           = true;
			$da[ 'wort ' . $x['wort'] ] = true;
		}
		return $neu;
	} ) ), 0, $anzahl );
}

/**
 * Das große Wort oben: array( Zeichen der längsten Zeile, HTML ). Ab 15 Zeichen fällt es in zwei möglichst gleich lange Zeilen. Der Umbruch steht fest im
 * Text, weil zwischen Zahl und Wort später ein geschütztes Leerzeichen sitzt. Nach der Zeilenlänge richtet sich die Schriftgröße.
 */
function dct_gladbacher_wort( $wort ) {
	$n     = mb_strlen( $wort );
	$teile = preg_split( '/[\s\x{a0}]+/u', $wort );
	$html  = esc_html( $wort );
	for ( $i = 1; $n > 14 && $i < count( $teile ); $i++ ) {
		$zeilen = array( implode( ' ', array_slice( $teile, 0, $i ) ), implode( ' ', array_slice( $teile, $i ) ) );
		$lang   = max( array_map( 'mb_strlen', $zeilen ) );
		if ( ! isset( $kurz ) || $lang < $kurz ) {
			$kurz = $lang;
			$html = esc_html( $zeilen[0] ) . ' <br>' . esc_html( $zeilen[1] );
		}
	}
	return array( max( 4, $kurz ?? $n ), $html );
}
