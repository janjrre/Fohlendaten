<?php
/**
 * Seite „Nationalspieler“: die elf Deutschen mit den meisten Länderspielen gegen elf aus der übrigen Welt, dazu jede Saison, die Einsätze als Gladbacher und alle Länder.
 * Länderspiele stehen in daten/gladbacher.json: „e“ = [Land, Spiele, Tore, von, bis], „eh“ = so viele davon für Deutschland als Gladbacher (werkzeuge/nationalelf.json).
 */
defined( 'ABSPATH' ) || exit;

/** Die beiden Mannschaften im 4-4-2, jede Reihe von links nach rechts. Auf jeder Position steht, wer die meisten Länderspiele hat (test/theme.php prüft es). */
const DCT_NATION_ELF = array(
	'heim' => array( array( 'marc-andre-ter-stegen' ), array( 'marcell-jansen', 'horst-dieter-hoettges', 'matthias-ginter', 'berti-vogts' ), array( 'christian-ziege', 'lothar-matthaeus', 'rainer-bonhof', 'marco-reus' ), array( 'oliver-bierhoff', 'oliver-neuville' ) ),
	'welt' => array( array( 'kasey-keller' ), array( 'ramy-bensebaini', 'jeff-strasser', 'patrik-andersson', 'thomas-helveg' ), array( 'juan-arango', 'granit-xhaka', 'michael-bradley', 'joonas-kolkka' ), array( 'toni-polster', 'breel-embolo' ) ),
);

/** Die sieben vom 12. Juni 1971, erst die sechs aus der Anfangself, dann der Mann für die letzten Minuten. */
const DCT_NATION_SIEBEN = array( 'berti-vogts', 'klaus-dieter-sieloff', 'herbert-wimmer', 'guenter-netzer', 'horst-koeppel', 'jupp-heynckes', 'hartwig-bleidick' );

/** Alle Nationalspieler, die meisten Länderspiele zuerst: Eckdaten und dazu sum, tore, von, bis (null: spielt noch), d (auch für Deutschland). */
function dct_nation_liste() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_gladbacher() as $id => $e ) {
			if ( $e['e'] ) {
				$aus[ $id ] = $e + array(
					'sum'  => array_sum( array_column( $e['e'], 1 ) ),
					'tore' => array_sum( array_column( $e['e'], 2 ) ),
					'von'  => min( array_column( $e['e'], 3 ) ),
					'bis'  => in_array( null, array_column( $e['e'], 4 ), true ) ? null : max( array_column( $e['e'], 4 ) ),
					'd'    => in_array( 'Deutschland', array_column( $e['e'], 0 ), true ),
				);
			}
		}
		uasort( $aus, fn( $a, $b ) => array( $b['sum'], $b['tore'], $a['von'] ) <=> array( $a['sum'], $a['tore'], $b['von'] ) );
	}
	return $aus;
}

/** „1982–2000“, „1974“, „seit 2011“ */
function dct_nation_jahre( $von, $bis ) {
	return null === $bis ? 'seit ' . $von : ( $von === $bis ? (string) $von : $von . '–' . $bis );
}

/** „Österreich“, „Deutschland und Russland“ */
function dct_nation_land( $e ) {
	return dct_aufzaehlung( array_unique( array_column( $e['e'], 0 ) ) );
}

/** Eine Mannschaft auf dem Feld. Vierundzwanzig Spalten, jeder Spieler ist sechs breit. --r ist die Reihe, --x der Platz im Hochformat, --y der im Querformat: Wer nach unten stürmt, hat seine linke Seite rechts im Bild. */
function dct_nation_elf( $seite ) {
	$alle = dct_nation_liste();
	$heim = 'heim' === $seite;
	$html = '';
	foreach ( DCT_NATION_ELF[ $seite ] as $r => $reihe ) {
		$erst = 13 - 3 * count( $reihe );
		foreach ( $reihe as $i => $id ) {
			$e     = $alle[ $id ];
			$links = $erst + 6 * $i;
			$recht = $erst + 6 * ( count( $reihe ) - 1 - $i );
			$html .= '<li style="--r:' . ( $heim ? $r + 1 : 4 - $r ) . ';--x:' . ( $heim ? $recht : $links ) . ';--y:' . ( $heim ? $links : $recht ) . '"><a href="' . esc_url( dct_gladbacher_url( $id ) ) . '">' . str_replace( 'loading="lazy"', 'loading="eager"', dct_lager_gesicht_immer( $e ) )
				. '<span>' . esc_html( dct_gladbacher_nach( $e ) ) . '<span class="screen-reader-text">, ' . esc_html( dct_nation_land( $e ) ) . ',</span></span> <b>' . (int) $e['sum'] . '</b><span class="screen-reader-text"> Länderspiele</span></a></li>';
		}
	}
	return '<ol class="nation__elf ist-' . $seite . '">' . $html . '</ol>';
}

/** Wie viele Länderspiele die elf zusammen haben. */
function dct_nation_summe( $seite ) {
	$alle = dct_nation_liste();
	return array_sum( array_map( fn( $id ) => $alle[ $id ]['sum'], array_merge( ...DCT_NATION_ELF[ $seite ] ) ) );
}

/** Die nächsten fünf ohne Platz in der Elf: „Uli Stielike (42)“ */
function dct_nation_bank( $seite ) {
	$rest = array_slice( array_diff_key( array_filter( dct_nation_liste(), fn( $e ) => ( 'heim' === $seite ) === $e['d'] ), array_flip( array_merge( ...DCT_NATION_ELF[ $seite ] ) ) ), 0, 5, true );
	return implode( ', ', array_map( fn( $e ) => dct_gladbacher_link( $e ) . "\u{a0}(" . $e['sum'] . ')', $rest ) );
}

/** Je Saison: Nationalspieler für Deutschland, für andere Länder, der ganze Kader. */
function dct_nation_saisons() {
	$aus = array_fill_keys( range( 1965, dct_saison_beginn() ), array( 0, 0, 0 ) );
	$elf = dct_nation_liste();
	foreach ( dct_gladbacher() as $id => $e ) {
		foreach ( $e['j'] as $j ) {
			if ( isset( $aus[ $j ] ) ) {
				++$aus[ $j ][2];
				if ( isset( $elf[ $id ] ) ) {
					++$aus[ $j ][ $elf[ $id ]['d'] ? 0 : 1 ];
				}
			}
		}
	}
	return $aus;
}

/** Im Steckbrief unter den Länderspielen: „Einer von sechs für Belgien“, mit dem Weg zur Seite. */
function dct_nation_verweis( $id ) {
	$e     = dct_nation_liste()[ $id ] ?? null;
	$seite = $e ? dct_seite_url( 'nationalspieler' ) : '';
	if ( ! $seite ) {
		return '';
	}
	$land = $e['e'][0][0];
	$n    = count( dct_nation_laender()[ $land ] );
	return '<br><a href="' . esc_url( $seite . '#n-laender' ) . '">' . esc_html( ( 1 === $n ? 'Der einzige Gladbacher' : 'Einer von ' . dct_zahlwort( $n ) . ' Gladbachern' ) . ' für ' . dct_gladbacher_land( $land ) ) . '</a>';
}

/** Wer als Gladbacher für Deutschland spielte, die meisten Einsätze zuerst. */
function dct_nation_hier() {
	$aus = array_filter( dct_nation_liste(), fn( $e ) => ! empty( $e['eh'] ) );
	uasort( $aus, fn( $a, $b ) => array( $b['eh'], $b['sum'], $a['von'] ) <=> array( $a['eh'], $a['sum'], $b['von'] ) );
	return $aus;
}

/** Land => Spieler, das Land mit den meisten zuerst. */
function dct_nation_laender() {
	$aus = array();
	foreach ( dct_nation_liste() as $id => $e ) {
		foreach ( $e['e'] as $l ) {
			$aus[ $l[0] ][ $id ] = $l[1];
		}
	}
	$aus = array_map(
		function ( $wer ) {
			arsort( $wer );
			return $wer;
		},
		$aus
	);
	uksort( $aus, fn( $a, $b ) => array( count( $aus[ $b ] ), remove_accents( $a ) ) <=> array( count( $aus[ $a ] ), remove_accents( $b ) ) );
	return $aus;
}

/** „Polster (95)“, bei gleichen Nachnamen der ganze Name. */
function dct_nation_namen( $wer ) {
	static $mal = null;
	$alle = dct_nation_liste();
	$mal  = $mal ?? array_count_values( array_map( 'dct_gladbacher_nach', $alle ) );
	return implode( ', ', array_map( fn( $id, $n ) => dct_gladbacher_link( $alle[ $id ], $mal[ dct_gladbacher_nach( $alle[ $id ] ) ] > 1 ? $alle[ $id ]['n'] : str_replace( ' ', "\u{a0}", dct_gladbacher_nach( $alle[ $id ] ) ) ) . "\u{a0}" . $n, array_keys( $wer ), $wer ) );
}

/** Kachelbild: jede Saison eine Säule, grün die deutschen Nationalspieler, hell die anderen. */
function dct_nation_silhouette() {
	$teile = array( '', '', '' );
	$i     = 0;
	foreach ( dct_nation_liste() ? dct_nation_saisons() : array() as $j ) {
		foreach ( array( $j[0], $j[1], $j[2] - $j[0] - $j[1] ) as $k => $n ) {
			$teile[ $k ] .= $n ? 'M' . ( 2 * $i ) . ' ' . ( 36 - array_sum( array_slice( $j, 0, $k ) ) ) . 'v-' . $n : '';
		}
		++$i;
	}
	return $i ? '<svg class="silhouette nation__klein" viewBox="-1 -3 ' . ( 2 * $i ) . ' 39" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-rest" d="' . $teile[2] . '"/><path class="ist-welt" d="' . $teile[1] . '"/><path d="' . $teile[0] . '"/></svg>' : '';
}
