<?php
/**
 * Seite „Gladbach in Bildern“ (slug fotos): die Fotos der Website nach Jahrzehnten. Tag und Jahr stehen in der Beschreibung
 * jedes Bildes in der Mediathek, dort entsteht die Reihenfolge. Was neu in einen Beitrag kommt, erscheint hier von selbst.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', fn() => register_post_meta( 'page', 'fd_album', array(
	'type'              => 'string',
	'description'       => 'Nur für die Seite „Gladbach in Bildern“: Nummern aus der Mediathek, +12 nimmt ein Foto dazu, -34 lässt eins weg.',
	'single'            => true,
	'default'           => '',
	'show_in_rest'      => true,
	'sanitize_callback' => 'sanitize_text_field',
	'auth_callback'     => fn( $erlaubt, $schluessel, $post_id ) => current_user_can( 'edit_post', $post_id ),
) ) );

/**
 * Alle Fotos aus Beiträgen und Seiten: Nummer => Beiträge und Seiten, in denen es steht.
 */
function dct_fotos_alle() {
	$aus    = array();
	$seiten = get_posts( array( 'post_type' => 'page', 'numberposts' => 50, 'meta_query' => array( array( 'key' => array( 'fd_foto', 'fd_kapitel' ), 'compare_key' => 'IN' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- eine Handvoll Seiten
	dct_fotos_vorladen( $seiten );
	foreach ( array_merge( dct_beitraege( array( 'numberposts' => 300 ) ), $seiten ) as $p ) {
		foreach ( dct_fotos( $p ) as $id ) {
			$aus[ $id ][ $p->ID ] = $p;
		}
	}
	return $aus;
}

/**
 * Der Tag aus einer Bildbeschreibung als Zahl wie 19700521. Fehlt der Tag oder der Monat, stehen dort Nullen. 0 ohne Jahr.
 */
function dct_album_tag( $text ) {
	$monate = array( 'Januar' => 1, 'Februar' => 2, 'März' => 3, 'April' => 4, 'Mai' => 5, 'Juni' => 6, 'Juli' => 7, 'August' => 8, 'September' => 9, 'Oktober' => 10, 'November' => 11, 'Dezember' => 12, 'Frühjahr' => 4, 'Sommer' => 7, 'Herbst' => 10 );
	$namen  = implode( '|', array_keys( $monate ) );
	// Erst der genaue Tag, dann der Monat, dann das Jahr: „die Mannschaft 2026/27 am 14. Oktober 2026“.
	foreach ( array( "(\d{1,2})\.\s($namen)\s", "()($namen)\s", '()()\b' ) as $davor ) {
		if ( preg_match( '/' . $davor . '((?:19|20)\d\d)\b/u', $text, $t ) ) {
			return (int) $t[3] * 10000 + ( $monate[ $t[2] ] ?? 0 ) * 100 + (int) $t[1];
		}
	}
	return 0;
}

/**
 * Zeigt das Foto Gladbach? In den Geschichten und auf den Seiten immer, in Vorberichten und Datenchecks nur, wenn es schon der erste Satz sagt.
 * Dort sind auch Stadien und Fans der Gegner zu sehen.
 */
function dct_album_passt( $text, $orte ) {
	$satz = preg_split( '/(?<!\d)\.\s(?=\p{Lu})/u', $text )[0];
	return preg_match( '/Gladbach|Borussia|Bökelberg|Nordkurve/u', $satz ) || array_filter( $orte, fn( $p ) => 'page' === $p->post_type || ! has_category( array( 'vorbericht', 'gegner', 'kader', 'datencheck', 'spiel-in-zahlen' ), $p ) );
}

/** Zeigt das Foto nur das Stadion eines anderen Vereins? $f ist ein Eintrag aus dct_album(). */
function dct_album_fremd( $f ) {
	$l = is_int( $f['id'] ) ? null : dct_lager()[ $f['id'] ] ?? null;
	return $l && 'stadion' === $l['art'] && ! $l['wir'] && ! preg_match( '/Bökelberg|Borussia-Park/u', $f['text'] );
}

/**
 * Die Fotos in der Reihenfolge ihrer Aufnahme: id, tag, text, url und titel (der Beitrag oder die Seite dazu). Aus dem Fotolager kommen die, die dort fürs Album stehen.
 */
function dct_album() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus   = array();
	$seite = dct_seite( 'fotos' );
	$wahl  = $seite && preg_match_all( '/([+-])(\d+)/', (string) get_post_meta( $seite->ID, 'fd_album', true ), $t ) ? array_combine( array_map( 'intval', $t[2] ), $t[1] ) : array();
	foreach ( array_filter( dct_fotos_alle(), 'is_int', ARRAY_FILTER_USE_KEY ) as $id => $orte ) {
		$text = trim( get_the_title( $id ) );
		$tag  = dct_album_tag( $text );
		if ( ! $tag || '-' === ( $wahl[ $id ] ?? '' ) || ( ! isset( $wahl[ $id ] ) && ! dct_album_passt( $text, $orte ) ) ) {
			continue;
		}
		// Dasselbe Bild liegt für den Vergleich zum Schieben noch einmal gedreht in der Mediathek.
		usort( $orte, fn( $a, $b ) => ( 'page' === $a->post_type ) <=> ( 'page' === $b->post_type ) );
		$aus[ $text ] ??= array( 'id' => $id, 'tag' => $tag, 'text' => $text, 'ort' => $orte[0], 'url' => get_permalink( $orte[0] ), 'titel' => wp_strip_all_tags( get_the_title( $orte[0] ) ) );
	}
	$aus = array_merge( array_values( $aus ), dct_lager_album( $aus ) );
	usort( $aus, fn( $a, $b ) => array( $a['tag'], (string) $a['id'] ) <=> array( $b['tag'], (string) $b['id'] ) );
	return $aus;
}

/** Ein großes Querformat aus dem Album, jeden Tag ein anderes. Ohne ist es 0. */
function dct_album_heute() {
	$da = array_filter( array_column( dct_album(), 'id' ), function ( $id ) {
		$m = dct_foto_groesse( $id );
		return ( $m['width'] ?? 0 ) >= 1200 && $m['width'] / max( 1, $m['height'] ?? 1 ) >= 1.3 && $m['width'] / max( 1, $m['height'] ?? 1 ) <= 2;
	} );
	$tag = wp_date( 'Ymd' );
	usort( $da, fn( $a, $b ) => crc32( "$tag $a" ) <=> crc32( "$tag $b" ) );
	return $da[0] ?? 0;
}

/**
 * Verteilt Fotos so auf Reihen, dass jede die ganze Breite füllt und alle etwa gleich hoch werden. Die Reihenfolge bleibt.
 *
 * @param float[] $breiten Breite durch Höhe je Foto.
 * @param float   $ziel    Wie breit eine Reihe im Verhältnis zu ihrer Höhe ungefähr werden soll.
 * @param int     $viele   Mehr Fotos kommen nicht in eine Reihe, sonst wird der Text darunter zu schmal.
 * @return array[] Je Foto: Anteil an der Reihe, Lücken in der Reihe.
 */
function dct_album_reihen( $breiten, $ziel, $viele = 4 ) {
	$n      = count( $breiten );
	$anzahl = max( 1, (int) ceil( $n / $viele ), min( $n, (int) round( array_sum( $breiten ) / $ziel ) ) );
	$soll   = array_sum( $breiten ) / $anzahl;
	// $beste[ Reihen ][ Fotos ]: die kleinste Abweichung und wo die letzte Reihe anfängt. Ein Foto allein in der Reihe wäre riesig.
	$beste = array( array( 0 => array( 0, 0 ) ) );
	for ( $r = 1; $r <= $anzahl; $r++ ) {
		for ( $bis = $r; $bis <= $n; $bis++ ) {
			for ( $ab = $r - 1; $ab < $bis; $ab++ ) {
				if ( isset( $beste[ $r - 1 ][ $ab ] ) ) {
					$preis = $beste[ $r - 1 ][ $ab ][0] + ( array_sum( array_slice( $breiten, $ab, $bis - $ab ) ) - $soll ) ** 2 + ( 1 === $bis - $ab ? 9 : 0 ) + ( $bis - $ab > $viele ? 99 : 0 );
					if ( ! isset( $beste[ $r ][ $bis ] ) || $preis < $beste[ $r ][ $bis ][0] ) {
						$beste[ $r ][ $bis ] = array( $preis, $ab );
					}
				}
			}
		}
	}
	$aus = array();
	for ( $r = $anzahl, $bis = $n; $r > 0; $r-- ) {
		$ab    = $beste[ $r ][ $bis ][1];
		$reihe = array_slice( $breiten, $ab, $bis - $ab );
		$aus   = array_merge( array_map( fn( $v ) => array( floor( $v / array_sum( $reihe ) * 10000 ) / 10000, count( $reihe ) - 1 ), $reihe ), $aus );
		$bis   = $ab;
	}
	return $aus;
}

/**
 * Was in einem Jahrzehnt geschah: „Meister 1970, 1971 und 1975“, „Abgestiegen 1999“. Aufstiege und Abstiege kommen aus dem Archiv.
 */
function dct_album_taten( $ab ) {
	$aus = array();
	$zu  = function ( $was, $jahr ) use ( &$aus, $ab ) {
		if ( intdiv( $jahr, 10 ) * 10 === $ab ) {
			$aus[ $was ][] = $jahr;
		}
	};
	foreach ( dct_titel_liste() as $t ) {
		$zu( $t[1], intdiv( $t[0], 10000 ) );
	}
	$zu( 'Aufgestiegen', 1965 );
	$zeiten = dct_archiv()['zeiten'];
	foreach ( $zeiten as $i => $z ) {
		if ( $i && $z[1] !== $zeiten[ $i - 1 ][1] ) {
			$zu( $z[1] > $zeiten[ $i - 1 ][1] ? 'Abgestiegen' : 'Aufgestiegen', $z[0] );
		}
	}
	return array_map( fn( $was, $jahre ) => $was . ' ' . dct_aufzaehlung( $jahre ), array_keys( $aus ), $aus );
}

function dct_album_seite() {
	$seite = dct_seite( 'fotos' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}
