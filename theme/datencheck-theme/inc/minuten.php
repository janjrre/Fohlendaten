<?php
/**
 * Seite „Minute für Minute“: jedes Ligator, dessen Minute überliefert ist, nach der Spielminute sortiert.
 * Bis 2009 kommen die Minuten aus dem Spielarchiv, wo es sie nicht kennt und seit 2009 aus den Spielzetteln.
 */
defined( 'ABSPATH' ) || exit;

/** Ab dieser Spielzeit gibt es Spielzettel mit allen Toren, auch denen der Gegner. */
const DCT_MINUTEN_AB = 2009;

/**
 * Gladbachs Tore je Minute (1 bis 90), das neueste zuerst. Nachspielzeit zählt zur 45. und zur 90. Minute.
 * Ein Tor: tag (20181021), name, gegner, heim, tore, gegen, art („E“ Elfmeter, „O“ Eigentor), saison.
 */
function dct_minuten_tore() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array_fill( 1, 90, array() );
	$vom = function ( $z ) use ( &$aus ) {
		$wir = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
		foreach ( $z['lauf'] ?? array() as $t ) {
			if ( $t[2] === $z['heim'] ) {
				$aus[ dct_minuten_zahl( $t ) ][] = array( 'tag' => (int) wp_date( 'Ymd', $z['zeit'] ), 'name' => 'Eigentor' === $t[4] ? 'Eigentor' : dct_zettel_schuetze( $z, $t ), 'gegner' => $z['gegner'], 'heim' => $z['heim'], 'tore' => $wir[0], 'gegen' => $wir[1], 'art' => array( 'Eigentor' => 'O', 'Elfmeter' => 'E' )[ $t[4] ] ?? '', 'saison' => $z['jahr'] );
			}
		}
	};
	$frueher = array();
	foreach ( dct_trainer_spiele() as $s ) {
		if ( $s['saison'] >= DCT_MINUTEN_AB || ! $s['tore'] ) {
			continue;
		}
		if ( empty( $s['schuetzen'] ) ) {
			$frueher[ $s['saison'] ] ??= array_filter( dct_zettel_frueher( $s['saison'] ), fn( $z ) => ! $z['pokal'] );
			array_map( $vom, array_filter( $frueher[ $s['saison'] ], fn( $z ) => $z['zeit'] === $s['datum'] ) );
			continue;
		}
		foreach ( explode( '; ', $s['schuetzen'] ) as $t ) {
			if ( ! preg_match( '/^(\D+?) (\d.*)$/u', $t, $m ) ) {
				continue;
			}
			foreach ( explode( ', ', $m[2] ) as $x ) {
				$aus[ max( 1, min( 90, (int) $x ) ) ][] = array( 'tag' => (int) wp_date( 'Ymd', $s['datum'] ), 'name' => $m[1], 'gegner' => $s['gegner'], 'heim' => (bool) $s['heim'], 'tore' => $s['tore'], 'gegen' => $s['gegen'], 'art' => 'Eigentor' === $m[1] ? 'O' : ( str_ends_with( $x, ' E' ) ? 'E' : '' ), 'saison' => $s['saison'] );
			}
		}
	}
	foreach ( dct_minuten_zettel() as $jahr => $zettel ) {
		foreach ( $zettel as $z ) {
			$vom( array( 'jahr' => $jahr ) + $z );
		}
	}
	foreach ( $aus as &$liste ) {
		usort( $liste, fn( $a, $b ) => $b['tag'] <=> $a['tag'] );
	}
	return $aus;
}

/** Ein Tor vom Spielzettel als Minute zwischen 1 und 90. */
function dct_minuten_zahl( $t ) {
	return max( 1, min( $t[1] ? 45 : 90, $t[0] ) );
}

/** Die gespielten Ligaspiele mit bekannter Torfolge, je Spielzeit. */
function dct_minuten_zettel() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( range( DCT_MINUTEN_AB, max( DCT_MINUTEN_AB, (int) ( dct_saison()['jahr'] ?? 0 ) ) ) as $jahr ) {
			$aus[ $jahr ] = array_filter( dct_zettel( $jahr ), fn( $z ) => ! $z['pokal'] && $z['lauf'] );
		}
	}
	return $aus;
}

/**
 * Seit 2009 je Viertelstunde: array( eigene Tore, Gegentore ).
 */
function dct_minuten_viertel() {
	$aus = array_fill( 0, 6, array( 0, 0 ) );
	foreach ( dct_minuten_zettel() as $zettel ) {
		foreach ( $zettel as $z ) {
			foreach ( $z['lauf'] as $t ) {
				++$aus[ intdiv( dct_minuten_zahl( $t ) - 1, 15 ) ][ $t[2] === $z['heim'] ? 0 : 1 ];
			}
		}
	}
	return $aus;
}

/** Wie viele Ligatore es insgesamt gibt und wie viele davon mit Minute. */
function dct_minuten_umfang() {
	return array( array_sum( array_column( dct_trainer_spiele(), 'tore' ) ), array_sum( array_map( 'count', dct_minuten_tore() ) ) );
}

/** Die Minuten, sortiert nach dem Tag des letzten Tores: vorn die, auf die Gladbach am längsten wartet. */
function dct_minuten_warten( $anzahl ) {
	$letzte = array_map( fn( $liste ) => $liste[0]['tag'] ?? 0, dct_minuten_tore() );
	asort( $letzte );
	return array_slice( array_keys( $letzte ), 0, $anzahl );
}

/** „20181021“ als Zeitpunkt, mittags. */
function dct_minuten_zeit( $tag ) {
	return gmmktime( 12, 0, 0, intdiv( $tag, 100 ) % 100, $tag % 100, intdiv( $tag, 10000 ) );
}

/** „vor acht Jahren“, „vor einem Jahr“, sonst „im Oktober“. js/minuten.js schreibt es genauso. */
function dct_minuten_her( $tag ) {
	$jahre = intdiv( (int) wp_date( 'Ymd' ) - $tag, 10000 );
	return $jahre > 1 ? 'vor ' . dct_zahlwort( $jahre ) . ' Jahren' : ( 1 === $jahre ? 'vor einem Jahr' : 'im ' . wp_date( 'F Y', dct_minuten_zeit( $tag ) ) );
}

/** „28 Tore, das letzte vor acht Jahren“ */
function dct_minuten_satz( $minute ) {
	$liste = dct_minuten_tore()[ $minute ];
	return dct_menge( count( $liste ), 'Tor', 'Tore' ) . ', das letzte ' . dct_minuten_her( $liste[0]['tag'] );
}

/** „beim 4:0 gegen Mainz, 21. Oktober 2018“. Das „beim“ sagt, dass die Zahl das Endergebnis ist und nicht der Stand nach dem Tor. */
function dct_minuten_spiel( $t ) {
	return 'beim ' . $t['tore'] . ':' . $t['gegen'] . ( $t['heim'] ? '' : ' auswärts' ) . ' gegen ' . dct_gegner_den( $t['gegner'] ) . ', ' . wp_date( 'j. F Y', dct_minuten_zeit( $t['tag'] ) );
}

function dct_minuten_name( $t ) {
	return $t['name'] . ( 'E' === $t['art'] ? ' (Elfmeter)' : '' );
}

/** Ein Tor in der Liste, verlinkt mit dem Spielzettel oder der Geschichte dazu. */
function dct_minuten_zeile( $t, $daten ) {
	$url  = $daten['storys'][ $t['tag'] ] ?? '';
	$kurz = $daten['kurz'][ $t['gegner'] ] ?? '';
	if ( ! $url && $daten['zettel'] && $kurz ) {
		$url = $daten['zettel'] . $t['saison'] . '-' . sprintf( '%02d', ( $t['saison'] + 1 ) % 100 ) . '/' . ( $t['heim'] ? "gladbach-$kurz" : "$kurz-gladbach" ) . '/';
	}
	$name = esc_html( dct_minuten_name( $t ) );
	return '<li><b>' . (int) $t['tore'] . ':' . (int) $t['gegen'] . '</b><p>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $name . '</a>' : $name ) . '<small>' . esc_html( dct_gegen( $t ) . ', ' . wp_date( 'j. F Y', dct_minuten_zeit( $t['tag'] ) ) ) . '</small></p></li>';
}

/**
 * Was js/minuten.js braucht. Ein Tor ist array( Tag, auswärts negativ, Name, Gegner, Ergebnis, Art ), Name und Gegner als Nummer.
 */
function dct_minuten_daten() {
	$namen  = array();
	$gegner = array();
	$tore   = array();
	foreach ( dct_minuten_tore() as $minute => $liste ) {
		foreach ( $liste as $t ) {
			$namen[ $t['name'] ]    ??= count( $namen );
			$gegner[ $t['gegner'] ] ??= count( $gegner );
			$tore[ $minute ][]        = array_merge( array( $t['heim'] ? $t['tag'] : -$t['tag'], $namen[ $t['name'] ], $gegner[ $t['gegner'] ], $t['tore'] . ':' . $t['gegen'] ), 'E' === $t['art'] ? array( 1 ) : array() );
		}
	}
	$storys = array();
	foreach ( dct_tag_geschichten() as $mmtt => $liste ) {
		foreach ( $liste as $p ) {
			$storys[ (int) ( $p[1] . $mmtt ) ] = get_permalink( $p[0] );
		}
	}
	return array(
		'tore'   => $tore,
		'namen'  => array_map( 'strval', array_keys( $namen ) ),
		'gegner' => array_map( fn( $g ) => array( (string) $g, dct_duell_kurz( $g ), dct_gegner_den( $g ) ), array_keys( $gegner ) ),
		'kurz'   => array_combine( array_keys( $gegner ), array_map( 'dct_duell_kurz', array_keys( $gegner ) ) ),
		'zettel' => get_option( 'permalink_structure' ) && dct_zufall_url() ? home_url( '/saison/' ) : '',
		'storys' => $storys,
	);
}

/**
 * Das Bild für Kacheln: neunzig Säulen, unten die Tore bis 2009, darüber die seitdem, hell die Minute mit der längsten Wartezeit.
 */
function dct_minuten_silhouette() {
	$tore = dct_minuten_tore();
	$da   = dct_minuten_warten( 1 )[0] ?? 0;
	$pfad = array( '', '', '' );
	foreach ( $tore as $minute => $liste ) {
		$neu  = count( array_filter( $liste, fn( $t ) => $t['saison'] >= DCT_MINUTEN_AB ) );
		$alt  = count( $liste ) - $neu;
		$x    = ( $minute - 1 ) * 16 / 9;
		$teil = fn( $von, $hoch ) => 'M' . round( $x, 2 ) . ' ' . round( 90 - ( $von + $hoch ) * .88, 2 ) . 'h1.4v' . round( $hoch * .88, 2 ) . 'h-1.4z';
		if ( $minute === $da ) {
			$pfad[2] .= $teil( 0, $alt + $neu );
			continue;
		}
		$pfad[0] .= $teil( 0, $alt );
		$pfad[1] .= $teil( $alt, $neu );
	}
	return '<svg class="silhouette torzeit__klein" viewBox="0 0 160 90" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-alt" d="' . $pfad[0] . '"/><path class="ist-neu" d="' . $pfad[1] . '"/><path class="ist-da" d="' . $pfad[2] . '"/></svg>';
}
