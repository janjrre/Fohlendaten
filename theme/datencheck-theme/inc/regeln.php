<?php
/**
 * Seite „Wäre, wäre, Fahrradkette“ (/andere-regeln/): jede Abschlusstabelle seit 1965, nach sechs Regeln neu sortiert.
 *
 * Gerechnet wird nur mit den Abschlusstabellen aus daten/tabellen.json. Die Sätze entstehen hier und nur hier, js/regeln.js zeigt sie bloß an.
 */
defined( 'ABSPATH' ) || exit;

/** kurz => Knopf, kleine Zeile darunter, Anfang der Überschrift, Wort für den Wert (Einzahl, Mehrzahl) */
const DCT_REGELN = array(
	'drei'  => array( 'Drei Punkte', 'die Regel seit 1995', 'Mit drei Punkten pro Sieg', 'Punkt', 'Punkte' ),
	'zwei'  => array( 'Zwei Punkte', 'die Regel bis 1995', 'Mit zwei Punkten pro Sieg', 'Punkt', 'Punkte' ),
	'quot'  => array( 'Torquotient', 'zwei Punkte, dann Tore durch Gegentore', 'Mit dem Torquotienten', 'Punkt', 'Punkte' ),
	'siege' => array( 'Nur Siege', 'ein Remis bringt nichts', 'Wenn nur Siege zählten', 'Sieg', 'Siege' ),
	'tore'  => array( 'Nur Tore', 'wer am meisten trifft', 'Wenn nur Tore zählten', 'Tor', 'Tore' ),
	'gegen' => array( 'Nur Gegentore', 'wer am wenigsten kassiert', 'Wenn nur Gegentore zählten', 'Gegentor', 'Gegentore' ),
);
/** Damit fängt die Seite an: Mit der alten Regel hätte Gladbach 2009 in die Relegation gemusst. */
const DCT_REGEL_START = array( 2008, 'zwei' );
/** Die Bundesliga in den drei Jahren, in denen Gladbach in der 2. Liga spielte: nur die ersten Zwei, für die Frage nach dem Meister. Zeilen wie in daten/tabellen.json, Quelle RSSSF. */
const DCT_REGEL_OHNE_UNS = array(
	1999 => array( array( 'Bayern', 22, 7, 5, 73, 28, 73 ), array( 'Leverkusen', 21, 10, 3, 74, 36, 73 ) ),
	2000 => array( array( 'Bayern', 19, 6, 9, 62, 37, 63 ), array( 'Schalke', 18, 8, 8, 65, 35, 62 ) ),
	2007 => array( array( 'Bayern', 22, 10, 2, 68, 21, 76 ), array( 'Bremen', 20, 6, 8, 75, 45, 66 ) ),
);

/** Die Spielzeiten seit dem Aufstieg, von 1965/66 an. Aus der Oberliga davor gibt es eigene Seiten. */
function dct_regel_jahre() {
	$jahre = array_values( array_filter( dct_spielzeit_jahre(), fn( $j ) => $j >= 1965 ) );
	sort( $jahre );
	return $jahre;
}

/** Nach welcher der Regeln damals wirklich gerechnet wurde. */
function dct_regel_damals( $jahr ) {
	return $jahr < 1969 ? 'quot' : ( $jahr < 1995 ? 'zwei' : 'drei' );
}

/** Punkte, die am grünen Tisch abgezogen wurden, als negative Zahl: Dresden 1994, Kaiserslautern 2004, Koblenz 2008. */
function dct_regel_abzug( $r, $jahr ) {
	return $r[6] - ( $jahr < 1995 ? 2 : 3 ) * $r[1] - $r[2];
}

/** Was nach einer Regel zählt. $r ist eine Zeile der Abschlusstabelle: Name, Siege, Remis, Niederlagen, Tore, Gegentore, Punkte. */
function dct_regel_wert( $r, $regel, $jahr ) {
	switch ( $regel ) {
		case 'siege':
			return $r[1];
		case 'tore':
			return $r[4];
		case 'gegen':
			return $r[5];
		default:
			return ( 'drei' === $regel ? 3 : 2 ) * $r[1] + $r[2] + dct_regel_abzug( $r, $jahr );
	}
}

/**
 * Die Tabelle einer Spielzeit nach einer Regel: Liste von Zeilen, jede mit name, alt (Platz damals), neu, wert und zeile.
 */
function dct_regel_tabelle( $jahr, $regel ) {
	$z = dct_spielzeit( $jahr );
	return $z && $z['tabelle'] ? dct_regel_sortiert( $z['tabelle'], $jahr, $regel ) : array();
}

function dct_regel_sortiert( $tabelle, $jahr, $regel ) {
	$liste = array();
	foreach ( $tabelle as $i => $r ) {
		$wert = dct_regel_wert( $r, $regel, $jahr );
		$diff = $r[4] - $r[5];
		// Je größer, desto weiter oben. Steht es danach immer noch gleich, bleibt die Reihenfolge von damals.
		$rang    = array( 'tore' => array( $wert, -$r[5] ), 'gegen' => array( -$wert, $r[4] ), 'quot' => array( $wert, $r[4] / max( 1, $r[5] ), $r[4] ) )[ $regel ] ?? array( $wert, $diff, $r[4] );
		$liste[] = array( 'name' => $r[0], 'alt' => $i + 1, 'wert' => $wert, 'rang' => array_pad( $rang, 3, 0 ), 'zeile' => $r );
	}
	usort( $liste, fn( $a, $b ) => $b['rang'] <=> $a['rang'] ?: $a['alt'] <=> $b['alt'] );
	foreach ( $liste as $i => $l ) {
		$liste[ $i ]['neu'] = $i + 1;
	}
	return $liste;
}

/** Gladbachs Platz damals und nach der Regel. */
function dct_regel_platz( $jahr, $regel ) {
	$wir = array_column( dct_regel_tabelle( $jahr, $regel ), null, 'name' )['Gladbach'];
	return array( $wir['alt'], $wir['neu'] );
}

/** In wie vielen Spielzeiten Gladbach besser, schlechter und genauso gestanden hätte. */
function dct_regel_bilanz( $regel ) {
	$aus = array( 0, 0, 0 );
	foreach ( dct_regel_jahre() as $jahr ) {
		list( $alt, $neu ) = dct_regel_platz( $jahr, $regel );
		++$aus[ $neu < $alt ? 0 : ( $neu > $alt ? 1 : 2 ) ];
	}
	return $aus;
}

/** „der HSV“, „die Stuttgarter Kickers“, sonst der Name. */
function dct_regel_wer( $namen ) {
	return dct_aufzaehlung( array_map( fn( $n ) => ( array( 'HSV' => 'der ', 'Stuttgarter Kickers' => 'die ' )[ $n ] ?? '' ) . $n, $namen ) );
}

/** Ob das Verb in der Mehrzahl steht: bei mehreren Vereinen und bei den Kickers. */
function dct_regel_viele( $namen ) {
	return count( $namen ) > 1 || in_array( 'Stuttgarter Kickers', $namen, true );
}

/**
 * Wie viele direkt abstiegen und wer in die Relegation musste: array( Zahl der Absteiger, Platz der Relegation oder 0 ).
 * Die Relegation gab es von 1982 bis 1991 und wieder seit 2009.
 */
function dct_regel_unten( $jahr ) {
	if ( 1991 === $jahr ) {
		return array( 4, 0 );
	}
	return $jahr < 1974 ? array( 2, 0 ) : ( $jahr >= 2008 || ( $jahr >= 1981 && $jahr < 1991 ) ? array( 2, 16 ) : array( 3, 0 ) );
}

/**
 * Überschrift und Text zu einer Spielzeit nach einer Regel.
 */
function dct_regel_satz( $jahr, $regel ) {
	$tab = dct_regel_tabelle( $jahr, $regel );
	$n   = count( $tab );
	$z   = dct_spielzeit( $jahr );
	$wie = dct_zeit_name( $jahr );
	list( $alt, $neu ) = dct_regel_platz( $jahr, $regel );

	$eins  = 1 === $z['liga'] ? 'Meister' : 'Zweitligameister';
	$wort  = fn( $p ) => 1 === $p ? $eins : dct_platz_wort( $p, $n );
	$nach  = array_column( $tab, 'name' );
	$vor   = array_column( $z['tabelle'], 0 );
	$statt = function ( $von, $zahl ) use ( $nach, $vor ) {
		$a = array_slice( $nach, $von, $zahl );
		$b = array_slice( $vor, $von, $zahl );
		return array( array_values( array_diff( $a, $b ) ), array_values( array_diff( $b, $a ) ) );
	};
	if ( dct_regel_damals( $jahr ) === $regel ) {
		return array( 'Gladbach wurde ' . $wort( $alt ), 'So wurde ' . $wie . ' wirklich gerechnet. Es bleibt alles, wie es war.' );
	}
	// Bis 1969 gab es die zwei Punkte wirklich, anders war nur, was bei gleichen Punkten zählte.
	$fast  = $jahr < 1969 && 'zwei' === $regel;
	$titel = $alt === $neu ? ( $fast ? 'Gladbach wurde ' . $wort( $alt ) : '' ) : 'Gladbach wäre ' . $wort( $neu ) . ' geworden, nicht ' . $wort( $alt );
	$titel = $titel ? $titel : 'Gladbach wäre auch so ' . $wort( $alt ) . ' geworden';
	$text  = $fast ? array( 'Zwei Punkte für einen Sieg gab es ' . $wie . ' wirklich. Bei gleichen Punkten zählte aber der Torquotient und nicht die Tordifferenz.' ) : array();
	if ( $nach[0] !== $vor[0] && 'Gladbach' === $nach[0] ) {
		$text[] = ucfirst( dct_regel_wer( array( $vor[0] ) ) ) . ' wäre den Titel los gewesen.';
	} elseif ( $nach[0] !== $vor[0] ) {
		$text[] = $eins . ' wäre ' . dct_regel_wer( array( $nach[0] ) ) . ' gewesen' . ( 'Gladbach' === $vor[0] ? '.' : ' und nicht ' . dct_regel_wer( array( $vor[0] ) ) . '.' );
	}
	$wechsel = function ( $wer, $eins, $viele ) {
		return ( dct_regel_viele( $wer[0] ) ? $viele : $eins ) . ' ' . dct_regel_wer( $wer[0] ) . ( 1 === count( $wer[0] ) ? ' und nicht ' : ', nicht ' ) . dct_regel_wer( $wer[1] ) . '.';
	};
	if ( 1 === $z['liga'] ) {
		list( $ab, $releg ) = dct_regel_unten( $jahr );
		$runter = $statt( $n - $ab, $ab );
		$wer    = $releg ? $statt( $releg - 1, 1 ) : array( array(), array() );
		if ( 1 === count( $runter[0] ) && $runter[0] === $wer[1] && $runter[1] === $wer[0] ) {
			// Zwei haben nur die Plätze getauscht.
			$text[] = ucfirst( dct_regel_wer( $runter[0] ) ) . ( dct_regel_viele( $runter[0] ) ? ' wären' : ' wäre' ) . ' direkt abgestiegen, ' . dct_regel_wer( $wer[0] ) . ( dct_regel_viele( $wer[0] ) ? ' hätten' : ' hätte' ) . ' in die Relegation gemusst.';
			$runter = array( array(), array() );
			$wer    = $runter;
		}
		if ( $runter[0] ) {
			$text[] = $wechsel( $runter, 'Abgestiegen wäre', 'Abgestiegen wären' );
		}
		if ( $wer[0] ) {
			$text[] = 'In die Relegation ' . ( dct_regel_viele( $wer[0] ) ? 'hätten ' : 'hätte ' ) . dct_regel_wer( $wer[0] ) . ' gemusst und nicht ' . dct_regel_wer( $wer[1] ) . '.';
		}
	} else {
		$wer = $statt( 0, 3 );
		if ( $wer[0] ) {
			$text[] = $wechsel( $wer, 'Aufgestiegen wäre', 'Aufgestiegen wären' );
		}
	}
	$anders = count( array_filter( $tab, fn( $l ) => $l['alt'] !== $l['neu'] ) );
	$text[] = $anders ? ( $n === $anders ? 'Kein einziger Verein hätte auf seinem Platz gestanden.' : dct_zahlwort( $anders, true ) . ' von ' . $n . ' Vereinen hätten auf einem anderen Platz gestanden.' ) : ( $fast ? 'Geändert hätte das nichts.' : 'Auch sonst hätte sich kein Platz geändert.' );
	return array( $titel, implode( ' ', $text ) );
}

/**
 * Alles fürs Skript. Je Spielzeit: liga, die Zeilen der Abschlusstabelle und je Regel die neue Reihenfolge als Buchstaben (a ist der Erste von damals), dazu Überschrift und Text.
 */
function dct_regel_daten() {
	$jahre = array();
	foreach ( dct_regel_jahre() as $jahr ) {
		$regeln = array();
		foreach ( array_keys( DCT_REGELN ) as $r ) {
			$regeln[ $r ] = array( implode( '', array_map( fn( $l ) => chr( 96 + $l['alt'] ), dct_regel_tabelle( $jahr, $r ) ) ), ...dct_regel_satz( $jahr, $r ) );
		}
		$z              = dct_spielzeit( $jahr );
		$jahre[ $jahr ] = array(
			'liga'    => $z['liga'],
			'hinweis' => $z['hinweis'],
			'unten'   => 1 === $z['liga'] ? dct_abstiegsraum( $z ) : 0,
			'zeilen'  => array_map( fn( $t ) => array( $t[0], $t[1], $t[2], $t[4], $t[5], dct_regel_abzug( $t, $jahr ) ), $z['tabelle'] ),
			'regeln'  => $regeln,
		);
	}
	$namen = array();
	foreach ( DCT_REGELN as $k => $r ) {
		$namen[ $k ] = array( 'name' => $r[0], 'kopf' => $r[2], 'viele' => $r[4], 'bilanz' => dct_regel_bilanz_satz( $k ) );
	}
	return array(
		'start'  => DCT_REGEL_START,
		'regeln' => $namen,
		'jahre'  => $jahre,
	);
}

/** „Gladbach stünde achtmal besser da, sechsmal schlechter.“ Die Farben der Säulen stehen gleich dabei. Nur Zahlen und feste Wörter. */
function dct_regel_bilanz_satz( $regel ) {
	list( $besser, $schlechter ) = dct_regel_bilanz( $regel );
	return 'Gladbach stünde <span class="ist-besser">' . dct_mal( $besser ) . ' besser</span> da, <span class="ist-schlechter">' . dct_mal( $schlechter ) . ' schlechter</span>.';
}

/**
 * Die Tafel: links die Tabelle von damals, rechts die nach der Regel, dazwischen für jeden Verein ein Strich.
 */
function dct_regel_tafel( $jahr, $regel ) {
	$tab   = dct_regel_tabelle( $jahr, $regel );
	$z     = dct_spielzeit( $jahr );
	$n     = count( $tab );
	$links = '';
	$neu   = '';
	$weg   = '';
	$unten = 1 === $z['liga'] ? dct_abstiegsraum( $z ) : 0;
	$art   = fn( $l ) => 'Gladbach' === $l['name'] ? 'ist-gladbach' : ( $l['alt'] === $l['neu'] ? 'ist-gleich' : '' );
	$zeile = fn( $l, $platz, $wert ) => '<li' . ( $art( $l ) ? ' class="' . $art( $l ) . '"' : '' ) . ( $unten === $platz ? ' data-unten' : '' ) . '><i>' . $platz . '</i> <b>' . esc_html( $l['name'] ) . '</b> <span>' . $wert . '</span></li>';
	foreach ( $tab as $l ) {
		$neu .= $zeile( $l, $l['neu'], $l['wert'] );
	}
	usort( $tab, fn( $a, $b ) => $a['alt'] <=> $b['alt'] );
	foreach ( $tab as $l ) {
		$links .= $zeile( $l, $l['alt'], $l['zeile'][6] );
		$weg   .= '<path' . ( $art( $l ) ? ' class="' . $art( $l ) . '"' : '' ) . ' d="M0 ' . ( $l['alt'] - .5 ) . 'L100 ' . ( $l['neu'] - .5 ) . '"/>';
	}
	return '<div class="regel__tafel" style="--n:' . $n . '"><div><p class="regel__spalte"><span>So war es</span> <span>Punkte</span></p><ol class="regel__damals">' . $links . '</ol></div>'
		. '<svg viewBox="0 0 100 ' . $n . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $weg . '</svg>'
		. '<div><p class="regel__spalte"><span>So wäre es</span> <span data-wert>' . esc_html( DCT_REGELN[ $regel ][4] ) . '</span></p><ol class="regel__neu">' . $neu . '</ol></div></div>';
}

/** Je Spielzeit eine Säule: nach oben, wenn Gladbach besser gestanden hätte, nach unten, wenn schlechter. */
function dct_regel_saeulen( $regel, $wahl ) {
	$aus  = '';
	$hoch = 1;
	foreach ( dct_regel_jahre() as $jahr ) {
		list( $alt, $neu ) = dct_regel_platz( $jahr, $regel );
		$hoch  = max( $hoch, abs( $alt - $neu ) );
		$aus  .= '<i' . ( $alt === $neu ? '' : ' class="' . ( $neu < $alt ? 'ist-besser' : 'ist-schlechter' ) . '"' ) . ' style="--v:' . abs( $alt - $neu ) . '"' . ( $jahr === $wahl ? ' data-hier' : '' ) . '></i>';
	}
	return '<div class="regel__saeulen" style="--hoch:' . $hoch . '" aria-hidden="true">' . $aus . '</div>';
}

/**
 * In welchen Jahren Gladbach nach jeder Regel Meister gewesen wäre: kurz => Liste der Jahre, in denen die Saison zu Ende ging. „echt“ sind die fünf wirklichen Titel.
 */
function dct_regel_titel() {
	$aus = array_fill_keys( array( 'echt', ...array_keys( DCT_REGELN ) ), array() );
	foreach ( dct_regel_jahre() as $jahr ) {
		if ( 1 !== dct_spielzeit( $jahr )['liga'] ) {
			continue;
		}
		if ( 1 === dct_regel_platz( $jahr, 'drei' )[0] ) {
			$aus['echt'][] = $jahr + 1;
		}
		foreach ( array_keys( DCT_REGELN ) as $r ) {
			if ( 1 === dct_regel_platz( $jahr, $r )[1] ) {
				$aus[ $r ][] = $jahr + 1;
			}
		}
	}
	return $aus;
}

/** Spielzeiten seit 1965, in denen nach einer der echten Punktregeln ein anderer Meister geworden wäre, auch ohne Gladbach: Liste aus Jahr, Meister damals, Meister nach der anderen Regel, Regel. */
function dct_regel_meister() {
	$aus = array();
	foreach ( dct_regel_jahre() as $jahr ) {
		$tabelle = DCT_REGEL_OHNE_UNS[ $jahr ] ?? dct_spielzeit( $jahr )['tabelle'];
		foreach ( array( 'drei', 'zwei', 'quot' ) as $r ) {
			$tab = dct_regel_sortiert( $tabelle, $jahr, $r );
			if ( 1 !== $tab[0]['alt'] ) {
				$aus[] = array( $jahr, $tabelle[0][0], $tab[0]['name'], $r );
			}
		}
	}
	return $aus;
}

/** Jahr, Regel, Überschrift, Absätze, Plätze für die kleine Tabelle, Foto, Ausschnitt */
function dct_regel_geschichten() {
	return array(
		array( 2008, 'zwei', 'Acht Siege schlagen 16 Remis', array(
			'Bielefeld hat 2008/09 nur 14 von 34 Spielen verloren, Gladbach 19. Trotzdem wurde Bielefeld Letzter und Gladbach blieb drin. Der Unterschied: Bielefeld spielte 16-mal Remis und gewann viermal, Gladbach gewann achtmal.',
			'Nach der alten Zählung hätte das 24:23 für Bielefeld geheißen. Gladbach wäre Sechzehnter gewesen und hätte in die Relegation gemusst, die es in jenem Jahr zum ersten Mal seit 1991 wieder gab.',
		), array( 15, 18 ), 'cottbus-2009', '50% 50%' ),
		array( 1973, 'drei', 'Ein 6:0 hätte gereicht', array(
			'1974 wurde Bayern Meister, einen Punkt vor Gladbach. Mit drei Punkten pro Sieg hätten beide 69 gehabt, und die Tordifferenz hätte entschieden: plus 42 für Bayern, plus 41 für Gladbach.',
			'Am 18. Mai 1974, dem letzten Spieltag, hat Gladbach die Bayern 5:0 geschlagen. Ein Tor mehr, und Gladbach wäre nach der heutigen Regel Meister gewesen. Damals war es egal, weil Bayern den Titel schon sicher hatte.',
		), array( 1, 2 ), 'boekelberg-luft-1973', '50% 50%' ),
		array( 1983, 'drei', 'Drei Vereine, 48 Punkte', array(
			'Stuttgart, der HSV und Gladbach standen 1984 punktgleich oben, und Stuttgart hatte die beste Tordifferenz. Gladbach und der HSV hatten aber 21-mal gewonnen und Stuttgart nur 19-mal.',
			'Heute wäre der HSV Meister vor Gladbach und Stuttgart. Für Gladbach hätte es auch so nicht gereicht.',
		), array( 1, 4 ), '', '' ),
		array( 1977, 'siege', 'Hier hilft keine Regel', array(
			'Am 29. April 1978 gewann Gladbach 12:0 gegen Dortmund, und trotzdem wurde Köln Meister, mit drei Toren Vorsprung. Die Kölner hatten gleich viele Punkte und genau gleich viele Tore geschossen, 86.',
			'Köln hat öfter gewonnen und weniger Tore kassiert. Gladbach bleibt nach allen sechs Regeln dahinter.',
		), array( 1, 2 ), '', '' ),
		array( 2000, 'zwei', 'Ein Titel mehr', array(
			'Beim Aufstieg 2001 lag Nürnberg drei Punkte vor Gladbach. Nach der alten Zählung wären es 45 für beide gewesen, und Gladbach hatte die bessere Tordifferenz.',
			'Dann wäre Gladbach schon 2001 Zweitligameister gewesen und nicht erst 2008.',
		), array( 1, 3 ), '', '' ),
	);
}

/** Ein Satz für die Seite der Spielzeit: Bis 1995 mit drei Punkten pro Sieg gerechnet, danach mit zwei. Leer, solange es die Seite nicht gibt. */
function dct_regel_zur_saison( $jahr ) {
	$url = dct_seite_url( 'andere-regeln' );
	if ( ! $url || ! in_array( (int) $jahr, dct_regel_jahre(), true ) ) {
		return '';
	}
	$regel = $jahr < 1995 ? 'drei' : 'zwei';
	list( $alt, $neu ) = dct_regel_platz( $jahr, $regel );
	return '<p><a href="' . esc_url( $url . '#' . str_replace( '/', '-', dct_zeit_name( $jahr ) ) . '&regel=' . $regel ) . '">' . esc_html( DCT_REGELN[ $regel ][2] ) . '</a> ' . esc_html( $alt === $neu ? 'hätte Gladbach genauso gestanden.' : 'wäre Gladbach ' . mb_substr( dct_regel_satz( $jahr, $regel )[0], 14 ) . '.' ) . '</p>';
}

/** Die kleine Zeichnung für die Übersicht: die zwei Spalten mit den Strichen dazwischen. */
function dct_regel_silhouette() {
	$html = '';
	$tab  = dct_regel_tabelle( ...DCT_REGEL_START );
	usort( $tab, fn( $a, $b ) => ( 'Gladbach' === $a['name'] ) <=> ( 'Gladbach' === $b['name'] ) );
	foreach ( $tab as $l ) {
		$art   = 'Gladbach' === $l['name'] ? ' class="ist-gladbach"' : ( $l['alt'] === $l['neu'] ? '' : ' class="ist-weiss"' );
		$a     = 2.5 + ( $l['alt'] - 1 ) * 5;
		$b     = 2.5 + ( $l['neu'] - 1 ) * 5;
		$html .= '<path' . $art . ' d="M6 ' . $a . 'H42L118 ' . $b . 'H154"/>';
	}
	return '<svg class="regel__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false">' . $html . '</svg>';
}
