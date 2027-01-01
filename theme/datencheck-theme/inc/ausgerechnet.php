<?php
/**
 * Seite „Ausgerechnet“: Ligatore gegen Gladbach von Spielern, die früher hier waren oder später noch kamen.
 * Die Tore stehen in daten/gladbacher.json bei jedem Spieler unter „gg“ = [Tag, Verein, Minute, Stand, Elfmeter]. Die laufende Saison kommt aus den Spielzetteln dazu.
 */
defined( 'ABSPATH' ) || exit;

/** Wer im ersten Ligaspiel seines neuen Vereins gegen Gladbach gleich traf. Zwischen Abschied und diesem Tag gab es kein anderes (test/theme.php prüft Tag und Tor). */
const DCT_AUSGER_SOFORT = array(
	'yannik-engelhardt'          => 20260912,
	'rocco-reitz'                => 20260829,
	'andre-hahn'                 => 20171215,
	'martin-hinteregger'         => 20161217,
	'marco-reus'                 => 20120929,
	'jan-ingwer-callsen-bracker' => 20111210,
	'peer-kluge'                 => 20090912,
	'mikael-forssell'            => 20080914,
	'jan-schlaudraff'            => 20060916,
	'stefan-effenberg'           => 19981216,
	'andrzej-juskowiak'          => 19981107,
	'martin-max'                 => 19951105,
	'michael-spies'              => 19910824,
	'rudi-gores'                 => 19801015,
	'herbert-laumen'             => 19711211,
	'horst-dieter-hoettges'      => 19651127,
);

/** Siegtore bei einem Tor Unterschied und letzte Ausgleichstreffer ab der 84. Minute (test/theme.php sucht sie in den Torfolgen nach). */
const DCT_AUSGER_SPAET = array(
	20250426 => 'shuto-machino',
	20231104 => 'vincenzo-grifo',
	20070318 => 'andrij-woronin',
	19731017 => 'herbert-laumen',
	19730310 => 'winfried-schaefer',
	20210220 => 'kevin-stoeger',
	20220122 => 'max-kruse',
	19980131 => 'toni-polster',
	19841020 => 'siegfried-reich',
);

/** Tore früherer Gladbacher gegen uns in der laufenden Saison, in derselben Form wie „gg“. Erkannt werden sie am Nachnamen, am ersten Buchstaben und am Verein. */
function dct_ausger_jetzt() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus  = array();
	$jahr = dct_saison_beginn();
	foreach ( dct_zettel( $jahr ) as $z ) {
		$tore = $z['pokal'] ? array() : array_filter( $z['lauf'] ?? array(), fn( $t ) => $t[2] !== $z['heim'] && 'Eigentor' !== $t[4] );
		if ( ! $tore ) {
			continue;
		}
		$verein = dct_archiv_verein( $z['gegner'] );
		foreach ( dct_gladbacher() as $id => $e ) {
			if ( ! array_filter( $e['v'], fn( $v ) => $v[1] <= $jahr + 1 && ( $v[2] ?? 9999 ) > $jahr && '' !== $verein && dct_archiv_verein( $v[0] ) === $verein ) ) {
				continue;
			}
			$nach = remove_accents( dct_gladbacher_nach( $e ) );
			foreach ( $tore as $t ) {
				$wer = remove_accents( $t[3] );
				if ( str_ends_with( ' ' . $wer, ' ' . $nach ) && $wer[0] === remove_accents( $e['n'] )[0] ) {
					$aus[ $id ][] = array( dct_tag( $z['zeit'] ), $verein, $t[0], $t[5], 'Elfmeter' === $t[4] );
				}
			}
		}
	}
	return $aus;
}

/** Alle Ligatore dieses Spielers gegen Gladbach, das älteste zuerst. */
function dct_ausger_von( $e ) {
	$neu = array_filter( dct_ausger_jetzt()[ $e['id'] ] ?? array(), fn( $g ) => ! in_array( $g[0], array_map( 'intval', array_column( $e['gg'], 0 ) ), true ) );
	return array_merge( $e['gg'], $neu );
}

/** Fiel das Tor, bevor er kam („vor“), nachdem er ging („nach“) oder zwischen zwei Zeiten in Gladbach („zwischen“)? */
function dct_ausger_wann( $e, $tag ) {
	$jahr = $e['z'][0][0];
	$komm = $jahr * 10000 + ( $jahr > min( $e['j'] ) ? 101 : 701 );
	$war  = dct_spielzeit_von( $tag );
	if ( max( $e['j'] ) <= $war ) {
		return $tag < $komm ? 'vor' : 'nach';
	}
	// Traf er in der Saison, in der er später noch kam, war er vorher nie hier: Bernd Schmider im September 1980 für Stuttgart.
	return $tag < $komm || min( $e['j'] ) === $war ? 'vor' : 'zwischen';
}

/** Alle Tore, das älteste zuerst: tag, id, verein, min, stand, elf, wann. */
function dct_ausger_tore() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_gladbacher() as $id => $e ) {
			foreach ( $e['z'] && $e['j'] ? dct_ausger_von( $e ) : array() as $g ) {
				$aus[] = array( 'tag' => (int) $g[0], 'id' => $id, 'verein' => $g[1], 'min' => $g[2], 'stand' => $g[3], 'elf' => ! empty( $g[4] ), 'wann' => dct_ausger_wann( $e, (int) $g[0] ) );
			}
		}
		usort( $aus, fn( $a, $b ) => array( $a['tag'], $a['min'] ) <=> array( $b['tag'], $b['min'] ) );
	}
	return $aus;
}

/** Spieler => seine Tore */
function dct_ausger_schuetzen() {
	$aus = array();
	foreach ( dct_ausger_tore() as $t ) {
		$aus[ $t['id'] ][] = $t;
	}
	return $aus;
}

/** 20120929 als Zeitpunkt, mittags. */
function dct_ausger_zeit( $tag ) {
	return gmmktime( 12, 0, 0, intdiv( $tag, 100 ) % 100, $tag % 100, intdiv( $tag, 10000 ) );
}

/** Das Ligaspiel von diesem Tag aus dem Archiv: heim, gegner, tore, gegen. */
function dct_ausger_spiel( $tag ) {
	static $alle = null;
	$alle = $alle ?? array_column( array_map( fn( $s ) => array( dct_tag( $s['datum'] ), $s ), dct_alle_spiele() ), 1, 0 );
	return $alle[ $tag ] ?? null;
}

/** „Dortmund gegen Gladbach“ mit Link zum Spiel. */
function dct_ausger_paarung( $tag ) {
	$s   = dct_ausger_spiel( $tag );
	$url = $s ? dct_zettel_am( dct_ausger_zeit( $tag ) ) : '';
	$wer = $s ? ( $s['heim'] ? 'Gladbach gegen ' . $s['gegner'] : $s['gegner'] . ' gegen Gladbach' ) : '';
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $wer ) . '</a>' : esc_html( $wer );
}

/** Das Ergebnis, grün, grau oder schwarz aus Gladbacher Sicht. */
function dct_ausger_ergebnis( $tag ) {
	$s = dct_ausger_spiel( $tag );
	return $s ? '<b class="ausger__stand ist-' . ( $s['tore'] > $s['gegen'] ? 'sieg' : ( $s['tore'] === $s['gegen'] ? 'remis' : 'aus' ) ) . '">' . ( $s['heim'] ? $s['tore'] . ':' . $s['gegen'] : $s['gegen'] . ':' . $s['tore'] ) . '</b>' : '';
}

/** In wie vielen Spielen fielen die Tore, und wie gingen sie aus: array( Siege, Unentschieden, Niederlagen ). */
function dct_ausger_bilanz( $tore ) {
	$aus = array( 0, 0, 0 );
	foreach ( array_unique( array_column( $tore, 'tag' ) ) as $tag ) {
		$s = dct_ausger_spiel( $tag );
		if ( $s ) {
			++$aus[ $s['tore'] > $s['gegen'] ? 0 : ( $s['tore'] === $s['gegen'] ? 1 : 2 ) ];
		}
	}
	return $aus;
}

/** Der Tag als Kommazahl: 20120701 ist 2012,5. */
function dct_ausger_jahr( $tag ) {
	return intdiv( $tag, 10000 ) + ( intdiv( $tag, 100 ) % 100 - 1 + ( $tag % 100 - 1 ) / 31 ) / 12;
}

/** Die Treppe: wer mindestens drei Tore hat, nach seinem ersten Jahr in Gladbach. Je Zeile id, tore, zeiten (Prozent: links, breit), baelle (Prozent, Höhe), hoch. */
function dct_ausger_treppe( $ab = 3 ) {
	$von = 1960;
	$bis = dct_saison_beginn() + 1;
	$wo  = fn( $jahr ) => round( 100 * ( $jahr - $von ) / ( $bis - $von ), 2 );
	$aus = array();
	foreach ( array_filter( dct_ausger_schuetzen(), fn( $t ) => count( $t ) >= $ab ) as $id => $tore ) {
		$e      = dct_gladbacher()[ $id ];
		$zeiten = array();
		foreach ( $e['z'] as $i => $z ) {
			$an       = $z[0] + ( 0 === $i && $z[0] > min( $e['j'] ) ? 0 : .5 );
			$ab_dann  = $z[1] ? max( $an + .5, $z[1] + .5 ) : $bis;
			$zeiten[] = array( $wo( $an ), $wo( $ab_dann ) - $wo( $an ) );
		}
		// Bälle, die zu dicht kämen, liegen übereinander.
		$oben   = array();
		$baelle = array();
		foreach ( $tore as $t ) {
			$x = dct_ausger_jahr( $t['tag'] );
			$k = 0;
			while ( isset( $oben[ $k ] ) && $x - $oben[ $k ] < 1.5 ) {
				++$k;
			}
			$oben[ $k ] = $x;
			$baelle[]   = array( $wo( $x ), $k );
		}
		$aus[ $id ] = array( 'tore' => $tore, 'zeiten' => $zeiten, 'baelle' => $baelle, 'hoch' => max( array_column( $baelle, 1 ) ) + 1 );
	}
	uksort( $aus, fn( $a, $b ) => array( dct_gladbacher()[ $a ]['z'][0][0], dct_gladbacher()[ $a ]['n'] ) <=> array( dct_gladbacher()[ $b ]['z'][0][0], dct_gladbacher()[ $b ]['n'] ) );
	return $aus;
}

/** Wer spätestens in der Saison nach seinem Tor selbst hier spielte, zum ersten Mal oder wieder: id => letztes Tor davor, das neueste zuerst. */
function dct_ausger_bald() {
	$aus = array();
	foreach ( dct_ausger_tore() as $t ) {
		$war   = dct_spielzeit_von( $t['tag'] );
		$jahre = array_filter( dct_gladbacher()[ $t['id'] ]['j'], fn( $j ) => 'vor' === $t['wann'] || $j > $war );
		if ( 'nach' !== $t['wann'] && min( $jahre ) - $war < 2 ) {
			$aus[ $t['id'] ] = $t['tag'];
		}
	}
	arsort( $aus );
	return $aus;
}

/** Zwei Listen nebeneinander, in jeder: id => Tag. Ab der neunten Zeile zum Aufklappen. */
function dct_ausger_liste( $wer, $mehr ) {
	$zeilen = array();
	foreach ( $wer as $id => $tag ) {
		$e        = dct_gladbacher()[ $id ];
		$n        = count( array_filter( dct_ausger_schuetzen()[ $id ] ?? array(), fn( $t ) => $t['tag'] === $tag ) );
		$zeilen[] = '<li>' . dct_lager_gesicht_immer( $e ) . '<div><h3>' . dct_gladbacher_link( $e ) . '</h3><p>' . dct_ausger_paarung( $tag ) . ' <span>' . esc_html( wp_date( 'j. F Y', dct_ausger_zeit( $tag ) ) . ( $n > 1 ? ', ' . dct_zahlwort( $n ) . ' Tore' : '' ) ) . '</span></p></div>' . dct_ausger_ergebnis( $tag ) . '</li>';
	}
	return '<ol>' . implode( '', array_slice( $zeilen, 0, 8 ) ) . '</ol>' . ( count( $zeilen ) > 8 ? '<details><summary>' . esc_html( $mehr ) . '</summary><ol>' . implode( '', array_slice( $zeilen, 8 ) ) . '</ol></details>' : '' );
}

/** Auf den Seiten der Spieler: der Weg hierher, leer, solange es die Seite nicht gibt. Wer in der Treppe steht, landet bei seiner Zeile. */
function dct_ausger_verweis( $id ) {
	$url = dct_seite_url( 'ausgerechnet' );
	return $url ? ' <a href="' . esc_url( $url . ( count( dct_ausger_schuetzen()[ $id ] ?? array() ) > 2 ? '#a-' . $id : '' ) ) . '">' . esc_html( 'Alle ' . count( dct_ausger_tore() ) . ' Tore von Gladbachern gegen Gladbach' ) . '</a>' : '';
}

/** Kachelbild: die Treppe im Kleinen. */
function dct_ausger_silhouette() {
	$gruen = '';
	$ball  = '';
	$y     = 0;
	foreach ( dct_ausger_treppe() as $z ) {
		$y += 3;
		foreach ( $z['zeiten'] as $b ) {
			$gruen .= 'M' . round( 1.2 * $b[0], 1 ) . ' ' . $y . 'h' . round( 1.2 * $b[1], 1 );
		}
		foreach ( $z['baelle'] as $b ) {
			$ball .= 'M' . round( 1.2 * $b[0], 1 ) . ' ' . $y . 'h0';
		}
	}
	return $y ? '<svg class="silhouette ausger__klein" viewBox="-2 0 124 ' . ( $y + 3 ) . '" aria-hidden="true" focusable="false"><path d="' . $gruen . '"/><path class="ist-ball" d="' . $ball . '"/></svg>' : '';
}
