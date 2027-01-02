<?php
/**
 * Jeder Profi mit einer eigenen Seite, dazu der Vergleich von zwei Spielern.
 *
 * Adressen: /spieler/, /spieler/dirk-dorn/ und /vergleich/?a=dirk-dorn&b=finn-farn.
 *
 * Die Zahlen stehen im Feld fd_spieler der Seite „spieler“: entweder die Nummer einer Textdatei in der Mediathek oder der
 * Inhalt selbst. Geschrieben wird sie von werkzeuge/spieler.py, das Aufstellungen, Wechsel und Tore selbst zählt. Die Texte
 * stehen in der Seite, je Spieler ein Abschnitt mit seinem Namen als Überschrift.
 *
 * Noten („note“) und Werte aus Spieldaten („werte“: Pässe, Zweikämpfe, Vergleich mit der Liga) dürfen fehlen. Dann zeigen die
 * Seiten nur, was sich zählen lässt. Stehen sie in der Datei, sind Noten, Stärken und Schwächen von selbst wieder da.
 */
defined( 'ABSPATH' ) || exit;

/** Ab so vielen Minuten sagen die Werte etwas aus: drei volle Spiele. */
const DCT_SPIELER_AB = 270;

/**
 * Welche Werte es gibt: Name, Dativ für einen Satz („bei eroberten Bällen“), Gruppe. Ist weniger besser, stehen dahinter noch
 * die Namen für die Stärken und für die Schwächen.
 */
const DCT_SPIELER_WERTE = array(
	'tor'          => array( 'Tore', 'Toren', 'vorn' ),
	'xg'           => array( 'Expected Goals', 'Expected Goals', 'vorn' ),
	'schuss'       => array( 'Schüsse', 'Schüssen', 'vorn' ),
	'strafraum'    => array( 'Ballkontakte im Strafraum', 'Ballkontakten im Strafraum', 'vorn' ),
	'vorlage'      => array( 'Vorlagen', 'Vorlagen', 'vorn' ),
	'xa'           => array( 'Expected Assists', 'Expected Assists', 'vorn' ),
	'chance'       => array( "Torschuss\u{ad}vorlagen", 'Torschussvorlagen', 'vorn' ),
	'dribbling'    => array( 'Gelungene Dribblings', 'gelungenen Dribblings', 'ball' ),
	'passquote'    => array( 'Angekommene Pässe', 'der Passquote', 'ball' ),
	'linie'        => array( 'Pässe durch die Linien', 'Pässen durch die Linien', 'ball' ),
	'lang'         => array( 'Angekommene lange Bälle', 'langen Bällen', 'ball' ),
	'langquote'    => array( 'Quote bei langen Bällen', 'der Quote langer Bälle', 'ball' ),
	'verlust'      => array( 'Vom Ball getrennt', 'Ballverlusten', 'ball', 'Selten vom Ball getrennt', 'Oft vom Ball getrennt' ),
	'zweikampf'    => array( 'Gewonnene Zweikämpfe', 'der Zweikampfquote', 'gegen' ),
	'kopfball'     => array( 'Gewonnene Kopfballduelle', 'der Quote in Kopfballduellen', 'gegen' ),
	'tackling'     => array( 'Tacklings', 'Tacklings', 'gegen' ),
	'abgefangen'   => array( 'Abgefangene Bälle', 'abgefangenen Bällen', 'gegen' ),
	'erobert'      => array( 'Eroberte Bälle', 'eroberten Bällen', 'gegen' ),
	'geklaert'     => array( 'Geklärte Bälle', 'geklärten Bällen', 'gegen' ),
	'ausgespielt'  => array( 'Ausgespielt worden', 'der Abwehr von Dribblings', 'gegen', 'Selten ausgespielt', 'Oft ausgespielt' ),
	'foul'         => array( 'Fouls', 'Fouls', 'gegen', 'Wenige Fouls', 'Viele Fouls' ),
	'parade'       => array( 'Paraden', 'Paraden', 'tor' ),
	'paradenquote' => array( 'Gehaltene Schüsse', 'der Quote gehaltener Schüsse', 'tor' ),
	'verhindert'   => array( 'Verhinderte Gegentore', 'verhinderten Gegentoren', 'tor' ),
	'gegentor'     => array( 'Gegentore', 'Gegentoren', 'tor', 'Wenige Gegentore', 'Viele Gegentore' ),
	'zunull'       => array( 'Spiele ohne Gegentor', 'Spielen ohne Gegentor', 'tor' ),
	'hoch'         => array( 'Abgefangene Flanken', 'abgefangenen Flanken', 'tor' ),
	'raus'         => array( 'Vor dem Strafraum geklärt', 'Klärungen vor dem Strafraum', 'tor' ),
);
const DCT_SPIELER_GRUPPEN = array(
	'tor'   => 'Im Tor',
	'vorn'  => 'Nach vorn',
	'ball'  => 'Mit dem Ball',
	'gegen' => 'Gegen den Ball',
);

/**
 * Mit wem die Werte vergleichen, und welche davon auf dieser Position zählen. Die ersten können
 * Stärke und Schwäche sein, die zweiten nur eine Stärke: Dass ein Innenverteidiger selten schießt, ist keine Schwäche.
 */
const DCT_SPIELER_POSTEN = array(
	'tw' => array( 'Torhütern', array( 'paradenquote', 'verhindert', 'gegentor', 'hoch', 'passquote', 'langquote' ), array( 'parade', 'zunull', 'lang', 'raus' ), 'Torhüter' ),
	'iv' => array( 'Innenverteidigern', array( 'passquote', 'linie', 'verlust', 'zweikampf', 'kopfball', 'erobert', 'ausgespielt', 'foul' ), array( 'tor', 'xg', 'lang', 'tackling', 'abgefangen', 'geklaert' ), 'Innenverteidiger' ),
	'av' => array( 'Außenverteidigern', array( 'xa', 'chance', 'dribbling', 'passquote', 'linie', 'verlust', 'zweikampf', 'erobert', 'ausgespielt', 'foul' ), array( 'tor', 'xg', 'vorlage', 'schuss', 'strafraum', 'lang', 'kopfball', 'tackling', 'abgefangen', 'geklaert' ), 'Außenverteidiger' ),
	'mf' => array( 'zentralen Mittelfeldspielern', array( 'xa', 'chance', 'passquote', 'linie', 'verlust', 'zweikampf', 'erobert', 'ausgespielt', 'foul' ), array( 'tor', 'xg', 'vorlage', 'schuss', 'dribbling', 'lang', 'kopfball', 'tackling', 'abgefangen' ), 'zentraler Mittelfeldspieler' ),
	'om' => array( 'offensiven Mittelfeldspielern', array( 'xg', 'schuss', 'strafraum', 'xa', 'chance', 'dribbling', 'passquote', 'verlust', 'zweikampf' ), array( 'tor', 'vorlage', 'linie', 'kopfball', 'tackling', 'abgefangen', 'erobert' ), 'offensiver Mittelfeldspieler' ),
	'st' => array( 'Stürmern', array( 'tor', 'xg', 'schuss', 'strafraum', 'chance', 'passquote', 'verlust', 'zweikampf', 'kopfball' ), array( 'vorlage', 'xa', 'dribbling', 'linie', 'tackling', 'erobert' ), 'Stürmer' ),
);
/** Von diesen Werten erzählt immer nur einer, sonst stünde zweimal fast dasselbe da. */
const DCT_SPIELER_PAARE = array( 'tor' => 'xg', 'xg' => 'xg', 'vorlage' => 'xa', 'xa' => 'xa', 'chance' => 'xa', 'lang' => 'lang', 'langquote' => 'lang', 'parade' => 'parade', 'paradenquote' => 'parade', 'verhindert' => 'parade', 'gegentor' => 'parade', 'zunull' => 'parade', 'schuss' => 'schuss', 'strafraum' => 'schuss' );

/* ---------- Adressen ---------- */

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'profi' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^spieler/([a-z0-9-]+)/?$', 'index.php?pagename=spieler&profi=$matches[1]', 'top' );
	register_post_meta( 'page', 'fd_spieler', array(
		'type'              => 'string',
		'single'            => true,
		'default'           => '',
		'show_in_rest'      => true,
		'sanitize_callback' => fn( $wert ) => trim( wp_check_invalid_utf8( (string) $wert ) ),
		'auth_callback'     => fn( $erlaubt, $schluessel, $post_id ) => current_user_can( 'edit_post', $post_id ),
	) );
} );

function dct_spieler_seite( $slug = 'spieler' ) {
	$seite = dct_seite( $slug );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * Die Datei als Array: saison, stand, spieltag, spiele, spieler (nach Kürzel). Leer, solange nichts Brauchbares im Feld steht.
 * Wer ein Datum unter „bis“ hat, steht ab diesem Tag unter „ehemalige“. Die eigene Seite bleibt, in Kader, Vergleich und „Deine Elf“ fehlt der Name.
 */
function dct_spieler_daten() {
	static $daten = null;
	if ( null !== $daten ) {
		return $daten;
	}
	$leer  = array( 'saison' => '', 'stand' => '', 'spieltag' => 0, 'dazu' => '', 'quellen' => array(), 'spiele' => array(), 'spieler' => array(), 'ehemalige' => array() );
	$seite = dct_seite( 'spieler' );
	$roh   = $seite ? trim( (string) get_post_meta( $seite->ID, 'fd_spieler', true ) ) : '';
	if ( ctype_digit( $roh ) ) {
		$pfad = get_attached_file( (int) $roh );
		$roh  = $pfad && is_readable( $pfad ) ? (string) file_get_contents( $pfad ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Datei aus der eigenen Mediathek
	}
	$d = json_decode( (string) strstr( $roh, '{' ), true );
	if ( ! is_array( $d ) || empty( $d['spieler'] ) || ! is_array( $d['spieler'] ) || ! is_array( $d['spiele'] ?? null ) ) {
		$daten = $leer;
		return $daten;
	}
	$grund = array( 'id' => '', 'name' => '', 'nr' => 0, 'teil' => '', 'pos' => '', 'gruppe' => '', 'geboren' => '', 'groesse' => 0, 'fuss' => '', 'land' => '', 'seit' => '', 'vertrag' => '', 'bis' => '', 'danach' => '', 'meldung' => '', 'stand' => '', 'spieltag' => 0, 'leihe' => '', 'hinweis' => '', 'vereine' => array(), 'quelle' => '', 'sp' => 0, 'st' => 0, 'min' => 0, 't' => 0, 'v' => 0, 'gelb' => 0, 'rot' => 0, 'note' => null, 'km' => 0, 'tempo' => 0, 'andere' => 0, 'werte' => array(), 'auf' => array(), 'zunull' => null, 'neben' => array(), 'buli' => array(), 'wiki' => '', 'spiele' => array(), 'jahre' => array() );
	$liste = array();
	foreach ( $d['spieler'] as $s ) {
		$s = is_array( $s ) ? array_merge( $grund, $s ) : $grund;
		if ( '' !== $s['name'] && preg_match( '/^[a-z0-9-]+$/', (string) $s['id'] ) ) {
			$s['werte']         = array_intersect_key( (array) $s['werte'], DCT_SPIELER_WERTE );
			$liste[ $s['id'] ] = $s;
		}
	}
	uasort( $liste, fn( $a, $b ) => $a['nr'] <=> $b['nr'] );
	$heute = current_datetime()->format( 'Y-m-d' );
	$da    = array_filter( $liste, fn( $s ) => ! $s['bis'] || $s['bis'] > $heute );
	$daten = array_merge( $leer, $d, array( 'spieler' => $da, 'ehemalige' => array_diff_key( $liste, $da ) ) );
	return $daten;
}

/**
 * Der Kader und alle, die gegangen sind: für die eigene Seite, die Suche und die Bestwerte der Saison.
 */
function dct_spieler_alle() {
	return dct_spieler_daten()['spieler'] + dct_spieler_daten()['ehemalige'];
}

/**
 * Gibt es zu irgendwem Noten („note“) oder Werte aus Spieldaten („werte“)?
 */
function dct_spieler_hat( $feld ) {
	return (bool) array_filter( array_column( dct_spieler_alle(), $feld ) );
}

function dct_spieler_weg( $s ) {
	return isset( dct_spieler_daten()['ehemalige'][ $s['id'] ?? '' ] );
}

/**
 * Der aufgerufene Spieler, leer auf der Übersicht, null bei einer Adresse, die es nicht gibt.
 */
function dct_spieler_gewaehlt() {
	$wert = (string) get_query_var( 'profi' );
	return '' === $wert ? array() : ( dct_spieler_alle()[ $wert ] ?? null );
}

add_action( 'wp', function () {
	if ( ( is_page( 'spieler' ) && null === dct_spieler_gewaehlt() ) || ( is_page( 'vergleich' ) && ! dct_spieler_daten()['spieler'] && ! is_preview() ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

// Sonst rät WordPress bei einem unbekannten Namen und schickt auf die Übersicht.
add_filter( 'redirect_canonical', fn( $ziel ) => is_404() && get_query_var( 'profi' ) ? false : $ziel );

/**
 * Adresse eines Spielers, leer solange es die Seite nicht gibt.
 */
function dct_spieler_url( $id ) {
	$seite = dct_spieler_seite();
	if ( ! $seite || ! isset( dct_spieler_alle()[ $id ] ) ) {
		return '';
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'spieler/' . $id ) ) : add_query_arg( 'profi', $id, get_permalink( $seite ) );
}

function dct_spieler_vergleich_url( $a, $b = '' ) {
	$seite = dct_spieler_seite( 'vergleich' );
	return $seite && dct_spieler_daten()['spieler'] ? add_query_arg( array_filter( array( 'a' => $a, 'b' => $b ) ), get_permalink( $seite ) ) : '';
}

/* ---------- Bausteine ---------- */

/**
 * „1.132“, „0,32“, „4,6“. Kleine Zahlen brauchen zwei Stellen, sonst wären viele gleich.
 */
function dct_spieler_zahl( $wert, $stellen = null ) {
	$text = number_format( (float) $wert, $stellen ?? ( abs( (float) $wert ) < 1 ? 2 : 1 ), ',', '.' );
	return str_replace( '-', "\u{2212}", $text );
}

/**
 * Ein Wert, wie er in Tabellen steht: Quoten in Prozent, alles andere je 90 Minuten. Spiele ohne Gegentor zählt man einzeln.
 */
function dct_spieler_wert( $w, $k = '' ) {
	return 'zunull' === $k ? (string) (int) $w[0] : ( null === $w[1] ? dct_spieler_zahl( $w[0], 0 ) . "\u{a0}%" : dct_spieler_zahl( $w[1] ) );
}

function dct_spieler_alter( $s ) {
	$tag = date_create_immutable( (string) $s['geboren'], wp_timezone() );
	return $s['geboren'] && $tag ? date_diff( $tag, current_datetime() )->y : 0;
}

/**
 * Alle Spieler nach Mannschaftsteil, vom Tor zum Sturm.
 */
function dct_spieler_teile() {
	$aus = array( 'Torwart' => array(), 'Abwehr' => array(), 'Mittelfeld' => array(), 'Sturm' => array() );
	foreach ( dct_spieler_daten()['spieler'] as $s ) {
		$aus[ $s['teil'] ][] = $s;
	}
	return array_filter( $aus );
}

/** Der ganze Name im Satz, ohne Umbruch zwischen Vor- und Nachnamen. */
function dct_spieler_ganz( $s ) {
	return str_replace( ' ', "\u{00A0}", $s['name'] );
}

/**
 * Kurz für Tabellen und Knöpfe: „Dorn“, ein doppelter Nachname bleibt zusammen.
 */
function dct_spieler_nachname( $s ) {
	return (string) preg_replace( '/^\S+\s+/u', '', $s['name'] );
}

/**
 * „Innenverteidiger“ mit einer Stelle zum Trennen, sonst reißt das Wort auf schmalen Bildschirmen irgendwo.
 */
function dct_spieler_pos( $s ) {
	return str_replace( array( 'verteidiger', 'mittelfeld' ), array( "\u{ad}verteidiger", "\u{ad}mittelfeld" ), $s['pos'] );
}

/**
 * Wer schon einmal hier gespielt hat, ist „wieder“ da. Der Verein steht dann auch unter den früheren.
 */
function dct_spieler_seit( $s ) {
	return $s['seit'] ? ( in_array( 'Borussia Mönchengladbach', $s['vereine'], true ) ? 'seit ' . $s['seit'] . ' wieder' : 'seit ' . $s['seit'] ) : '';
}

/**
 * Wer gegangen ist: „von 2021 bis Januar 2027“, nach einer Rückkehr „zuletzt von 2026 bis Januar 2027“.
 */
function dct_spieler_bis( $s ) {
	return ( $s['seit'] ? ( in_array( 'Borussia Mönchengladbach', $s['vereine'], true ) ? 'zuletzt ' : '' ) . 'von ' . $s['seit'] . ' ' : '' ) . 'bis ' . wp_date( 'F Y', dct_spieler_zeit( $s['bis'] ) );
}

/**
 * „Rechtsverteidiger, 24 Jahre alt, seit 2021 bei Borussia Mönchengladbach. Der Vertrag läuft bis 2027.“
 * Nach dem Abgang: „…, spielte von 2021 bis Januar 2027 für Borussia Mönchengladbach.“, dahinter der Satz aus „danach“.
 */
function dct_spieler_wer( $s ) {
	$alter = dct_spieler_alter( $s );
	if ( dct_spieler_weg( $s ) ) {
		return $s['pos'] . ( $alter ? ', ' . $alter . ' Jahre alt' : '' ) . ', spielte ' . dct_spieler_bis( $s ) . ' für Borussia Mönchengladbach.' . ( $s['danach'] ? ' ' . $s['danach'] : '' );
	}
	$ende  = substr( (string) $s['vertrag'], 0, 4 );
	$satz  = $s['pos'] . ( $alter ? ', ' . $alter . ' Jahre alt' : '' ) . ( $s['seit'] ? ', ' . dct_spieler_seit( $s ) . ' bei Borussia Mönchengladbach' : '' ) . '.';
	if ( $s['leihe'] ) {
		return $satz . ' Ausgeliehen von ' . $s['leihe'] . ( $ende ? ' bis Sommer ' . $ende : '' ) . '.';
	}
	return $satz . ( $ende ? ' Der Vertrag läuft bis ' . $ende . '.' : '' );
}

/**
 * Wer in einer Zahl vorn liegt: Liste der Kürzel mit dem höchsten Wert. Ohne $wer zählt mit, wer in dieser Saison gegangen ist.
 */
function dct_spieler_beste( $feld, $ab = 0, $wer = null ) {
	$werte = array_filter( array_map( fn( $s ) => $s['min'] >= $ab ? (float) $s[ $feld ] : 0, $wer ?? dct_spieler_alle() ) );
	return $werte ? array_keys( $werte, max( $werte ), true ) : array();
}

/**
 * „In der Liga stand Dirk Dorn am längsten auf dem Platz, die beste Note hat Finn Farn.“ Ohne Noten: „…, die meisten Tore hat Finn Farn.“
 * Lag jemand vorn, der gegangen ist, gilt der Satz nur für den heutigen Kader.
 */
function dct_spieler_spitze() {
	$alle = dct_spieler_daten()['spieler'];
	$lang = dct_spieler_beste( 'min', 0, $alle )[0] ?? '';
	$note = dct_spieler_hat( 'note' );
	$ab   = $note ? DCT_SPIELER_AB : 0;
	$gut  = dct_spieler_beste( $note ? 'note' : 't', $ab, $alle );
	if ( ! $lang || ( $note && ! $gut ) ) {
		return '';
	}
	// Teilen sich mehr als drei den ersten Platz bei den Toren, wäre der Satz nur eine Liste.
	$gut  = $note ? array_slice( $gut, 0, 1 ) : ( count( $gut ) > 3 ? array() : $gut );
	$vorn = in_array( $lang, dct_spieler_beste( 'min' ), true ) && ! array_diff( $gut, dct_spieler_beste( $note ? 'note' : 't', $ab ) );
	if ( $note && $lang === $gut[0] ) {
		return ( $vorn ? '' : 'Vom heutigen Kader spielt ' ) . dct_spieler_ganz( $alle[ $lang ] ) . ( $vorn ? ' spielt' : '' ) . ' am meisten und am besten.';
	}
	$wer = dct_aufzaehlung( array_map( fn( $k ) => dct_spieler_ganz( $alle[ $k ] ), $gut ) );
	return ( $vorn ? 'In der Liga stand ' . dct_spieler_ganz( $alle[ $lang ] ) : 'Vom heutigen Kader stand ' . dct_spieler_ganz( $alle[ $lang ] ) . ' in der Liga' ) . ' am längsten auf dem Platz'
		. ( $note ? ', die beste Note hat ' . $wer : ( $gut ? ', die meisten Tore ' . ( 1 === count( $gut ) ? 'hat ' . $wer : 'haben ' . $wer ) : '' ) ) . '.';
}

/** Was es zu jedem Profi gibt, für Karten und Kacheln. */
function dct_spieler_was() {
	return dct_spieler_hat( 'werte' ) ? 'Zahlen, Stärken und Schwächen' : 'allen Einsätzen, Toren und Vorlagen';
}

/**
 * Wer in welchem Ligaspiel wie lange dabei war: je Spieler eine Reihe aus Zahlen von 0 bis 1, wer am meisten spielt zuerst.
 */
function dct_spieler_reihen() {
	$liga  = array_keys( array_filter( dct_spieler_daten()['spiele'], fn( $g ) => ! $g[5] ) );
	$wer   = array_filter( dct_spieler_daten()['spieler'], fn( $s ) => $s['min'] );
	usort( $wer, fn( $a, $b ) => $b['min'] <=> $a['min'] );
	return $liga ? array_map( fn( $s ) => array_map( fn( $i ) => round( min( 90, (int) ( $s['spiele'][ $i ][0] ?? 0 ) ) / 90, 2 ), $liga ), $wer ) : array();
}

/** Die Ligaspiele der Reihe nach, der Schlüssel zählt mit dem Pokal zusammen. */
function dct_spieler_liga() {
	return array_filter( dct_spieler_daten()['spiele'], fn( $g ) => ! $g[5] );
}

/**
 * Eine Säule je Ligaspiel, so hoch wie die Zeit auf dem Platz. Ein Punkt steht für ein Tor.
 */
function dct_spieler_streifen( $s ) {
	$weg   = '';
	$punkt = '';
	$n     = 0;
	foreach ( array_keys( dct_spieler_liga() ) as $i ) {
		$zeit = min( 90, (int) ( $s['spiele'][ $i ][0] ?? 0 ) );
		if ( $zeit ) {
			$weg .= 'M' . $n * 10 . ' 90V' . ( 90 - max( 9, $zeit ) ) . 'h9V90z';
		}
		if ( $s['spiele'][ $i ][2] ?? 0 ) {
			$punkt .= '<u style="--x:' . $n . '"></u>';
		}
		++$n;
	}
	return $n ? '<i aria-hidden="true"><svg viewBox="0 0 ' . $n * 10 . ' 90" preserveAspectRatio="none"><path d="' . $weg . '"/></svg>' . $punkt . '</i>' : '';
}

/** Über den Säulen: wie die Spiele ausgingen. */
function dct_spieler_ausgaenge() {
	$html = '';
	foreach ( dct_spieler_liga() as $g ) {
		$art   = $g[3] <=> $g[4];
		$html .= '<span class="ist-' . array( 'n', 'u', 's' )[ $art + 1 ] . '">' . array( 'N', 'U', 'S' )[ $art + 1 ] . '</span>';
	}
	return $html ? '<p class="profis__spiele' . ( count( dct_spieler_liga() ) > 20 ? ' ist-eng' : '' ) . '" aria-hidden="true">' . $html . '</p>' : '';
}

/** Dasselbe als Bild für die Kachel, Feld 160 mal 90, oder flacher mit weniger Reihen. */
function dct_spieler_feld( $wie_viele = 18, $hoch = 90 ) {
	$reihen = array_slice( dct_spieler_reihen(), 0, $wie_viele );
	$h      = $hoch / max( min( 9, $wie_viele ), count( $reihen ) );
	$svg    = '';
	foreach ( $reihen as $i => $r ) {
		$b = 160 / count( $r );
		foreach ( $r as $j => $m ) {
			$svg .= '<rect class="ist-leer" x="' . round( $j * $b, 1 ) . '" y="' . round( $i * $h, 1 ) . '" width="' . round( $b - 1, 1 ) . '" height="' . round( $h - 1, 1 ) . '"/>' . ( $m ? '<rect class="ist-s" x="' . round( $j * $b, 1 ) . '" y="' . round( $i * $h + ( $h - 1 ) * ( 1 - $m ), 1 ) . '" width="' . round( $b - 1, 1 ) . '" height="' . round( ( $h - 1 ) * $m, 1 ) . '"/>' : '' );
		}
	}
	return $svg;
}

/**
 * Was gerade am meisten auffällt, in ein oder zwei Sätzen.
 */
function dct_spieler_fazit( $s ) {
	$alle = dct_spieler_alle();
	$weg  = dct_spieler_weg( $s );
	if ( ! $s['min'] && $weg ) {
		return '';
	}
	if ( ! $s['min'] ) {
		$pokal = 0;
		foreach ( dct_spieler_daten()['spiele'] as $i => $g ) {
			$pokal += $g[5] ? (int) ( $s['spiele'][ $i ][0] ?? 0 ) : 0;
		}
		return 'In dieser Saison noch ohne Einsatz in der Bundesliga' . ( $pokal ? ', im DFB-Pokal waren es ' . dct_menge( $pokal, 'Minute', 'Minuten' ) : '' ) . '.';
	}
	$aus = array();
	$da  = fn( $feld, $ab = 0 ) => in_array( $s['id'], dct_spieler_beste( $feld, $ab ), true ) ? array_values( array_diff( dct_spieler_beste( $feld, $ab ), array( $s['id'] ) ) ) : null;
	foreach ( array( 't' => array( 'Ligatore', 3 ), 'v' => array( 'Vorlagen in der Liga', 2 ) ) as $feld => $k ) {
		$mit = $s[ $feld ] >= $k[1] ? $da( $feld ) : null;
		if ( null !== $mit && count( $mit ) < 2 ) {
			$aus[] = dct_zahlwort( $s[ $feld ], true ) . ' ' . $k[0] . ( $mit ? ', so viele hat sonst nur ' . dct_spieler_ganz( $alle[ $mit[0] ] ) . '.' : ', mehr hat bei Gladbach niemand.' );
		}
	}
	if ( array() === $da( 'min' ) ) {
		$aus[] = dct_spieler_zahl( $s['min'], 0 ) . ' Minuten in der Liga, mehr als jeder andere Gladbacher.';
	}
	if ( null !== $da( 'note', DCT_SPIELER_AB ) ) {
		$aus[] = 'Note ' . dct_spieler_zahl( $s['note'], 2 ) . ( $weg ? ', die beste bei Gladbach.' : ', die beste im Kader.' );
	}
	if ( array() === $da( 'tempo' ) ) {
		$aus[] = dct_spieler_zahl( $s['tempo'], 1 ) . ' km/h, schneller war in dieser Saison kein Gladbacher.';
	}
	// Steht das Tor schon im ersten Satz, erzählt der zweite von etwas anderem.
	$stark = array_values( array_filter( dct_spieler_stark( $s )[0], fn( $k ) => ! $aus || 'xg' !== ( DCT_SPIELER_PAARE[ $k[0] ] ?? '' ) ) )[0] ?? null;
	// Nach einem Abgang altert der Vergleich mit der Liga, er steht dann nur noch weiter unten.
	if ( $stark && $stark[1] >= 80 && ! $weg ) {
		$posten = DCT_SPIELER_POSTEN[ $s['gruppe'] ];
		$aus[]  = 'Bei ' . DCT_SPIELER_WERTE[ $stark[0] ][1] . ( $stark[1] < 100 ? ' besser als ' . $stark[1] . ' von 100 ' . $posten[0] . ' der Liga.' : ' hat kein ' . $posten[3] . ' der Liga einen besseren Wert.' );
	}
	if ( ! $aus ) {
		$aus[] = 1 === $s['sp'] ? 'Ein Einsatz in dieser Bundesligasaison, ' . dct_menge( $s['min'], 'Minute', 'Minuten' ) . ' lang.' : dct_zahlwort( $s['sp'], true ) . ' Einsätze in dieser Bundesligasaison, ' . ( $s['st'] === $s['sp'] ? 'alle' : ( $s['st'] > 1 ? dct_zahlwort( $s['st'] ) : ( $s['st'] ? 'einer' : 'keiner' ) ) ) . ' davon von Beginn an.';
	}
	return implode( ' ', array_slice( $aus, 0, 2 ) );
}

/**
 * Worin er vorn liegt und worin hinten: zwei Listen aus array( Kürzel, besser als so viele von hundert ), höchstens drei je Seite.
 */
function dct_spieler_stark( $s ) {
	$posten = DCT_SPIELER_POSTEN[ $s['gruppe'] ] ?? null;
	if ( ! $posten || $s['min'] < DCT_SPIELER_AB ) {
		return array( array(), array() );
	}
	$rang = array_filter( array_map( fn( $w ) => $w[2] ?? null, $s['werte'] ), 'is_int' );
	$wahl = function ( $rang ) {
		$aus = array();
		foreach ( $rang as $k => $r ) {
			$aus[ DCT_SPIELER_PAARE[ $k ] ?? $k ] ??= array( $k, $r );
		}
		return array_slice( array_values( $aus ), 0, 3 );
	};
	arsort( $rang );
	// Erst was auf der Position zählt. Alles andere kommt nur dazu, wenn sonst fast nichts dastünde.
	$vorn = array_filter( $rang, fn( $r ) => $r >= 65 );
	$kern = array_intersect_key( $vorn, array_flip( array_merge( $posten[1], $posten[2] ) ) );
	$vorn = count( $wahl( $kern ) ) > 1 ? $kern : $kern + $vorn;
	asort( $rang );
	return array( $wahl( $vorn ), $wahl( array_filter( $rang, fn( $r, $k ) => $r <= 35 && in_array( $k, $posten[1], true ), ARRAY_FILTER_USE_BOTH ) ) );
}

/**
 * Wie ein Wert in der Liste der Stärken (0) oder Schwächen (1) heißt.
 */
function dct_spieler_heisst( $k, $schwach ) {
	return DCT_SPIELER_WERTE[ $k ][ 3 + $schwach ] ?? DCT_SPIELER_WERTE[ $k ][0];
}

/**
 * Der Name eines Gegners, wie er überall im Blog steht.
 */
function dct_spieler_gegner( $name ) {
	return dct_archiv_verein( $name ) ?: $name;
}

function dct_spieler_zeit( $tag ) {
	$t = date_create_immutable( $tag . ' 12:00', wp_timezone() );
	return $t ? $t->getTimestamp() : 0;
}

/**
 * „64.“ im Satz: „bis zur 64. Minute“, „ab der Pause“, „ab der Nachspielzeit“.
 */
function dct_spieler_minute( $m, $davor ) {
	return $davor . ( 46 === $m ? ' Pause' : ( $m > 90 ? ' Nachspielzeit' : ' ' . $m . '. Minute' ) );
}

/**
 * „90 Minuten, Note 7,1, ein Tor“, „ab der 64. Minute, Vorlage zum 2:1“, „auf der Bank“, „nicht im Kader“.
 * Mit dem Spiel und dem Kürzel stehen die Tore mit ihrem Spielstand da, Gladbachs Tore vorn.
 */
function dct_spieler_einsatz( $e, $g = array(), $id = '' ) {
	if ( ! is_array( $e ) ) {
		return 'nicht im Kader';
	}
	if ( ! $e[0] ) {
		return 'auf der Bank';
	}
	$ab  = (int) ( $e[5] ?? 0 );
	$bis = (int) ( $e[6] ?? 0 );
	$aus = array( dct_menge( (int) $e[0], 'Minute', 'Minuten' ) );
	if ( $bis && ! empty( $e[4] ) ) {
		$aus[0] = ( $ab ? dct_spieler_minute( $ab, 'ab der' ) . ', ' : '' ) . 'Platzverweis in der ' . $bis . '. Minute';
	} elseif ( $ab && $bis ) {
		$aus[0] = dct_spieler_minute( $ab, 'von der' ) . ' ' . dct_spieler_minute( $bis, 'bis zur' );
	} elseif ( $ab || $bis ) {
		$aus[0] = $ab ? dct_spieler_minute( $ab, 'ab der' ) : dct_spieler_minute( $bis, 'bis zur' );
	}
	if ( $e[1] ) {
		$aus[] = 'Note ' . dct_spieler_zahl( $e[1], 1 );
	}
	foreach ( array( 2 => array( 'ein Tor', 'Tore', 'Tor' ), 3 => array( 'eine Vorlage', 'Vorlagen', 'Vorlage' ) ) as $i => $k ) {
		$staende = array_map( fn( $t ) => $t[1] . ':' . $t[2], array_values( array_filter( $id ? $g[6] ?? array() : array(), fn( $t ) => $id === $t[ $i + 1 ] ) ) );
		if ( ! empty( $e[ $i ] ) ) {
			$eins  = 1 === (int) $e[ $i ];
			$aus[] = count( $staende ) === (int) $e[ $i ] ? $k[ $eins ? 2 : 1 ] . ' zum ' . dct_aufzaehlung( $staende ) : ( $eins ? $k[0] : dct_zahlwort( (int) $e[ $i ] ) . ' ' . $k[1] );
		}
	}
	return implode( ', ', $aus );
}

/**
 * Alle Tore und Vorlagen einer Saison mit Pokal: „Tore“ und „Vorlagen“ => Liste aus array( Spiel, Tor ), das letzte zuerst.
 */
function dct_spieler_treffer( $s ) {
	$aus = array( 'Tore' => array(), 'Vorlagen' => array() );
	foreach ( dct_spieler_spiele( $s ) as $g ) {
		foreach ( $g[6] ?? array() as $t ) {
			foreach ( array( 'Tore' => 3, 'Vorlagen' => 4 ) as $art => $i ) {
				if ( $s['id'] === $t[ $i ] ) {
					array_unshift( $aus[ $art ], array( $g, $t ) );
				}
			}
		}
	}
	return array_filter( $aus );
}

/**
 * „23. Oktober, auswärts gegen Stuttgart, Vorlage von Finn Farn“
 */
function dct_spieler_treffer_satz( $g, $t, $art ) {
	$anderer = dct_spieler_alle()[ 'Tore' === $art ? $t[4] : $t[3] ] ?? null;
	return implode( ', ', array_filter( array(
		wp_date( 'j. F', dct_spieler_zeit( $g[0] ) ) . ( $g[5] ? ' im DFB-Pokal' : '' ),
		( $g[2] ? 'zu Hause gegen ' : 'auswärts gegen ' ) . dct_gegner_den( dct_spieler_gegner( $g[1] ) ),
		$anderer ? ( 'Tore' === $art ? 'Vorlage von ' : 'Tor von ' ) . dct_spieler_ganz( $anderer ) : '',
		'Tore' === $art ? $t[5] ?? '' : '',
	) ) );
}

/**
 * Die Ligatore, während jemand spielte, und die übrigen: zweimal array( Minuten, Tore, Gegentore ).
 * Bei weniger als 90 Minuten sagt das nichts.
 */
function dct_spieler_mit( $s ) {
	if ( 2 !== count( $s['auf'] ) || $s['min'] < 90 ) {
		return array();
	}
	$liga = array_filter( dct_spieler_spiele( $s ), fn( $g ) => ! $g[5] );
	$ohne = array( max( 0, 90 * count( $liga ) - $s['min'] ), array_sum( array_column( $liga, 3 ) ) - $s['auf'][0], array_sum( array_column( $liga, 4 ) ) - $s['auf'][1] );
	return array( array( $s['min'], ...$s['auf'] ), $ohne );
}

/**
 * Die Saison als Reihe von Säulen: je Spiel eine, so hoch wie die Zeit auf dem Platz. Hinrunde, Rückrunde und Pokal untereinander.
 */
function dct_spieler_leiste( $s, $wahl ) {
	$reihen = array();
	$n      = 0;
	foreach ( dct_spieler_spiele( $s ) as $i => $g ) {
		$reihen[ $g[5] ? 'DFB-Pokal' : ( $n++ < 17 ? 'Hinrunde' : 'Rückrunde' ) ][] = $i;
	}
	$html = '';
	foreach ( array( 'Hinrunde' => 17, 'Rückrunde' => 17, 'DFB-Pokal' => 0 ) as $name => $platz ) {
		// Wer im Pokal nie im Kader stand, bekommt dafür keine leere Reihe.
		if ( empty( $reihen[ $name ] ) || ( ! $platz && ! array_filter( array_intersect_key( $s['spiele'], array_flip( $reihen[ $name ] ) ), 'is_array' ) ) ) {
			continue;
		}
		$felder = '';
		foreach ( $reihen[ $name ] as $i ) {
			$e       = $s['spiele'][ $i ] ?? null;
			$punkte  = is_array( $e ) ? str_repeat( '<u class="ist-tor"></u>', (int) ( $e[2] ?? 0 ) ) . str_repeat( '<u></u>', (int) ( $e[3] ?? 0 ) ) : '';
			$felder .= '<li data-i="' . (int) $i . '" class="' . ( ! is_array( $e ) ? 'ist-weg' : ( $e[0] ? 'ist-dabei' : 'ist-bank' ) ) . ( $i === $wahl ? ' ist-da' : '' ) . '"' . ( ! empty( $e[0] ) ? ' style="--m:' . min( 100, round( $e[0] / 0.9 ) ) . '%"' : '' ) . '><b>' . ( ! empty( $e[1] ) ? esc_html( dct_spieler_zahl( $e[1], 1 ) ) : '' ) . '</b><i>' . $punkte . '</i></li>';
		}
		$felder .= str_repeat( '<li class="' . ( dct_spieler_weg( $s ) ? 'ist-weg' : 'ist-offen' ) . '"><b></b><i></i></li>', max( 0, $platz - count( $reihen[ $name ] ) ) );
		$html   .= '<div><p>' . esc_html( $name ) . ' <span>90 Minuten</span></p><ol>' . $felder . '</ol></div>';
	}
	return '<div class="einsatz' . ( array_filter( $s['spiele'], fn( $e ) => ! empty( $e[1] ) ) ? '' : ' ist-ohne-note' ) . '" aria-hidden="true">' . $html . '</div>';
}

/** Die Zeichen unter den Säulen, nur die, die beim Spieler vorkommen. */
function dct_spieler_zeichen( $s ) {
	$e    = array_filter( $s['spiele'], 'is_array' );
	$html = '';
	foreach ( array(
		'tor'   => array( 'Tor', array_sum( array_column( $e, 2 ) ) ),
		'ring'  => array( 'Vorlage', array_sum( array_column( $e, 3 ) ) ),
		'bank'  => array( 'auf der Bank', array_filter( $e, fn( $x ) => ! $x[0] ) ),
		'offen' => array( 'noch nicht gespielt', count( dct_spieler_liga() ) % 17 && ! dct_spieler_weg( $s ) ),
	) as $k => $z ) {
		$html .= $z[1] ? '<li class="ist-' . $k . '">' . $z[0] . '</li>' : '';
	}
	return $html ? '<ul class="einsatz__zeichen" aria-hidden="true">' . $html . '</ul>' : '';
}

/**
 * Welches Spiel zuerst groß dasteht: das mit der besten Note. Ohne Noten das mit den meisten Toren und Vorlagen, sonst das letzte mit Einsatz.
 */
function dct_spieler_erstes( $s ) {
	$note = array_filter( $s['spiele'], fn( $e ) => ! empty( $e[1] ) );
	$rang = array();
	foreach ( $s['spiele'] as $i => $e ) {
		if ( ! empty( $e[0] ) ) {
			$rang[ $i ] = $note ? array( (float) $e[1], -$i ) : array( 2 * ( $e[2] ?? 0 ) + ( $e[3] ?? 0 ), $i );
		}
	}
	return $rang ? (int) array_search( max( $rang ), $rang, true ) : null;
}

/**
 * Die Spiele der Saison, bei einem Abgang nur die bis dahin.
 */
function dct_spieler_spiele( $s ) {
	return array_filter( dct_spieler_daten()['spiele'], fn( $g ) => ! dct_spieler_weg( $s ) || $g[0] <= $s['bis'] );
}

/**
 * Adresse des Spielzettels zu einem Spiel aus der Datei, auch im Pokal.
 */
function dct_spieler_zettel( $g ) {
	$zeit = dct_spieler_zeit( $g[0] );
	if ( ! $g[5] ) {
		return dct_zettel_am( $zeit );
	}
	$jahr = dct_spielzeit_von( dct_tag( $zeit ) );
	foreach ( dct_zettel( $jahr ) as $z ) {
		if ( $z['pokal'] && dct_tag( $z['zeit'] ) === dct_tag( $zeit ) ) {
			return dct_zettel_url( $z, $jahr );
		}
	}
	return '';
}

/**
 * Die Texte aus der Seite: Kürzel => Text. Unter null steht, was vor dem ersten Namen kommt.
 */
function dct_spieler_texte() {
	static $texte = null;
	if ( null === $texte ) {
		$seite = dct_seite( 'spieler' );
		$teile = preg_split( DCT_ABSCHNITTE, $seite ? (string) apply_filters( 'the_content', $seite->post_content ) : '' );
		$texte = array( '' => trim( (string) array_shift( $teile ) ) );
		foreach ( $teile as $teil ) {
			if ( preg_match( '#^<h2[^>]*>(.*?)</h2>(.*)$#s', $teil, $m ) ) {
				$texte[ dct_duell_kurz( html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' ) ) ] = trim( $m[2] );
			}
		}
	}
	return $texte;
}

/**
 * Beiträge über einen Spieler: Der Nachname steht im Titel oder der ganze Name im Text. Je öfter, desto weiter vorn.
 */
function dct_spieler_beitraege( $s, $anzahl = 4 ) {
	$muster = fn( $wort ) => '/(?<!\pL)' . preg_quote( $wort, '/' ) . '(?:s|s\x{2019})?(?!\pL)/u';
	$liste  = array();
	foreach ( dct_beitraege( array( 'numberposts' => 200 ) ) as $i => $p ) {
		$titel = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
		$text  = html_entity_decode( wp_strip_all_tags( $p->post_content ), ENT_QUOTES, 'UTF-8' );
		$ganz  = preg_match_all( $muster( $s['name'] ), $titel . ' ' . $text );
		// „Linde“ und „Klee“ sind auch sonst Wörter. Ohne den ganzen Namen zählt der Nachname nicht.
		if ( $ganz ) {
			$oft               = preg_match_all( $muster( dct_spieler_nachname( $s ) ), $text );
			$liste[ $p->ID ] = array( preg_match( $muster( dct_spieler_nachname( $s ) ), $titel ) ? 1 : 0, min( 9, $oft ), -$i, $p );
		}
	}
	usort( $liste, fn( $a, $b ) => array_slice( $b, 0, 3 ) <=> array_slice( $a, 0, 3 ) );
	return array_slice( array_column( $liste, 3 ), 0, $anzahl );
}

/**
 * Andere auf derselben Position mit genug Spielzeit, wer am meisten spielt zuerst.
 */
function dct_spieler_neben( $s, $anzahl = 3 ) {
	$liste = array_filter( dct_spieler_daten()['spieler'], fn( $x ) => $x['gruppe'] === $s['gruppe'] && $x['id'] !== $s['id'] && $x['min'] >= DCT_SPIELER_AB );
	uasort( $liste, fn( $a, $b ) => $b['min'] <=> $a['min'] );
	return array_slice( $liste, 0, $anzahl );
}

/**
 * Was unter jeder Seite steht: woher die Zahlen kommen und von wann sie sind. Nach einem Abgang bleiben die letzten stehen.
 * Die Quellen nennt die Datei selbst, mit einem Wort aus der Liste hier oder als fertigen Satz. Auf der Seite eines Spielers steht dazu der Artikel mit den Jahren davor.
 */
function dct_spieler_quelle( $s = array() ) {
	$d    = array_merge( dct_spieler_daten(), array_filter( array_intersect_key( $s, array( 'stand' => 1, 'spieltag' => 1 ) ) ) );
	$satz = array(
		'berichte'   => 'Einsätze, Minuten, Vorlagen und Karten haben wir nach den Aufstellungen und Spielberichten auf <a href="https://www.borussia.de/news">borussia.de</a> selbst gezählt, eine Vorlage ist das letzte Zuspiel vor dem Tor.',
		'openligadb' => 'Tore: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Lizenz <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>.',
	);
	$text = 'Stand: ' . $d['spieltag'] . '. Spieltag, ' . wp_date( 'j. F Y', dct_spieler_zeit( $d['stand'] ) ) . '. ' . implode( ' ', array_filter( array_map( fn( $q ) => $satz[ $q ] ?? ( str_contains( $q, ' ' ) ? esc_html( $q ) : '' ), $d['quellen'] ) ) );
	if ( ! empty( $s['id'] ) && in_array( 'berichte', $d['quellen'], true ) && ! dct_spieler_weg( $s ) ) {
		$text .= ' Größe, Geburtstag und Rückennummer: <a href="' . esc_url( 'https://www.borussia.de/player/' . $s['id'] ) . '">Spielerseite des Vereins</a>.';
	}
	if ( ! empty( $s['wiki'] ) ) {
		$text .= ' Frühere Spielzeiten: Wikipedia, <a href="' . esc_url( 'https://en.wikipedia.org/wiki/' . rawurlencode( strtr( $s['wiki'], ' ', '_' ) ) ) . '" rel="noopener">' . esc_html( preg_replace( '/ \(.*/', '', $s['wiki'] ) ) . '</a>, übersetzt und gekürzt, Lizenz <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a>.';
	}
	return $text;
}

/* ---------- Vergleich ---------- */

/**
 * Je Position die beiden mit der meisten Spielzeit.
 */
function dct_spieler_paare() {
	$aus = array();
	foreach ( array_keys( DCT_SPIELER_POSTEN ) as $g ) {
		$liste = array_values( array_filter( dct_spieler_daten()['spieler'], fn( $s ) => $s['gruppe'] === $g && $s['min'] >= DCT_SPIELER_AB ) );
		usort( $liste, fn( $a, $b ) => array( $b['min'], $b['note'] ) <=> array( $a['min'], $a['note'] ) );
		if ( count( $liste ) > 1 ) {
			$aus[] = array( $liste[0], $liste[1] );
		}
	}
	return $aus;
}

/**
 * Die beiden aus der Adresse. Fehlt einer oder stehen zwei gleiche da, sucht die Seite den passenden Zweiten.
 */
function dct_spieler_zwei() {
	$alle = dct_spieler_daten()['spieler'];
	$aus  = array();
	foreach ( array( 'a', 'b' ) as $k ) {
		$wert  = isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? sanitize_key( $_GET[ $k ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur Öffentliches
		$aus[] = $alle[ $wert ] ?? null;
	}
	if ( ! array_filter( $aus ) ) {
		// Zum Einstieg das Paar mit den meisten Toren und Vorlagen, ohne Torhüter: Da gibt es am meisten zu vergleichen.
		$paare = array_values( array_filter( dct_spieler_paare(), fn( $p ) => 'tw' !== $p[0]['gruppe'] ) );
		$zahl  = fn( $p ) => $p[0]['t'] + $p[0]['v'] + $p[1]['t'] + $p[1]['v'];
		usort( $paare, fn( $a, $b ) => array( $zahl( $b ), $a[0]['min'] - $a[1]['min'] ) <=> array( $zahl( $a ), $b[0]['min'] - $b[1]['min'] ) );
		return $paare[0] ?? array_slice( array_values( $alle ), 0, 2 );
	}
	if ( ! $aus[0] || ! $aus[1] || $aus[0]['id'] === $aus[1]['id'] ) {
		$da     = $aus[0] ?? $aus[1];
		$anders = array_values( dct_spieler_neben( $da, 1 ) + array_filter( $alle, fn( $s ) => $s['id'] !== $da['id'] ) )[0] ?? $da;
		$aus    = $aus[0] ? array( $da, $anders ) : array( $anders, $da );
	}
	return $aus;
}

/**
 * Die Zeilen des Vergleichs: Gruppe => Liste aus array( Name, links, rechts, Text links, Text rechts, wer besser ist ).
 * Wer besser ist: -1 links, 1 rechts, 0 gleich oder ohne Wertung. Mehr Minuten und mehr Spiele sind nicht besser, die bleiben ohne Wertung.
 */
function dct_spieler_zeilen( $a, $b ) {
	// Gleich ist, was auf der Seite gleich aussieht. Ein Hundertstel hinter dem Komma macht keinen besser.
	$wer    = fn( $x, $y, $links, $rechts, $weniger = false ) => $links === $rechts ? 0 : ( ( $x > $y ) === $weniger ? 1 : -1 );
	$saison = array(
		array( 'Minuten', $a['min'], $b['min'], dct_spieler_zahl( $a['min'], 0 ), dct_spieler_zahl( $b['min'], 0 ), 0 ),
		array( 'Von Beginn an', $a['st'], $b['st'], (string) $a['st'], (string) $b['st'], 0 ),
	);
	if ( 'tw' !== $a['gruppe'] || 'tw' !== $b['gruppe'] ) {
		$saison[] = array( 'Tore', $a['t'], $b['t'], (string) $a['t'], (string) $b['t'], $b['t'] <=> $a['t'] );
		$saison[] = array( 'Vorlagen', $a['v'], $b['v'], (string) $a['v'], (string) $b['v'], $b['v'] <=> $a['v'] );
	} elseif ( null !== $a['zunull'] && null !== $b['zunull'] && $a['auf'] && $b['auf'] ) {
		// Weniger Gegentore in weniger Minuten sagen nichts. Besser ist nur, wer auch auf 90 Minuten gerechnet weniger bekam.
		$weniger  = $a['auf'][1] <=> $b['auf'][1];
		$saison[] = array( 'Gegentore', $a['auf'][1], $b['auf'][1], (string) $a['auf'][1], (string) $b['auf'][1], $weniger === ( $a['auf'][1] * $b['min'] <=> $b['auf'][1] * $a['min'] ) ? $weniger : 0, true );
		$saison[] = array( 'Spiele ohne Gegentor', $a['zunull'], $b['zunull'], (string) $a['zunull'], (string) $b['zunull'], $b['zunull'] <=> $a['zunull'] );
	}
	if ( $a['note'] && $b['note'] ) {
		$note     = array( dct_spieler_zahl( $a['note'], 2 ), dct_spieler_zahl( $b['note'], 2 ) );
		$saison[] = array( 'Note', $a['note'], $b['note'], $note[0], $note[1], $wer( (float) $a['note'], (float) $b['note'], $note[0], $note[1] ) );
	}
	$aus = array( 'Diese Saison in der Bundesliga' => $saison );
	// Was die Mannschaft schaffte, solange einer der beiden spielte, und die Bundesliga im Ganzen.
	$mit = array_filter( array( dct_spieler_mit( $a )[0] ?? array(), dct_spieler_mit( $b )[0] ?? array() ) );
	if ( 2 === count( $mit ) && min( $a['min'], $b['min'] ) >= DCT_SPIELER_AB ) {
		foreach ( array( 1 => 'Tore der Mannschaft', 2 => 'Gegentore' ) as $i => $name ) {
			$x = $mit[0][ $i ] / $mit[0][0] * 90;
			$y = $mit[1][ $i ] / $mit[1][0] * 90;

			$text = array( dct_spieler_zahl( $x, 1 ), dct_spieler_zahl( $y, 1 ) );
			$aus['Mit ihnen auf dem Platz'][] = array( $name, $x, $y, $text[0], $text[1], $wer( $x, $y, $text[0], $text[1], 2 === $i ), 2 === $i );
		}
	}
	if ( 2 === count( $a['buli'] ) && 2 === count( $b['buli'] ) ) {
		$aus['Alle Jahre in der Bundesliga'] = array( array( 'Spiele', $a['buli'][0] + $a['sp'], $b['buli'][0] + $b['sp'], (string) ( $a['buli'][0] + $a['sp'] ), (string) ( $b['buli'][0] + $b['sp'] ), 0 ) );
		if ( 'tw' !== $a['gruppe'] || 'tw' !== $b['gruppe'] ) {
			$aus['Alle Jahre in der Bundesliga'][] = array( 'Tore', $a['buli'][1] + $a['t'], $b['buli'][1] + $b['t'], (string) ( $a['buli'][1] + $a['t'] ), (string) ( $b['buli'][1] + $b['t'] ), $b['buli'][1] + $b['t'] <=> $a['buli'][1] + $a['t'] );
		}
	}
	// Torhüter und Feldspieler haben verschiedene Aufgaben. Gemeinsame Quoten beim Passen würden in die Irre führen.
	if ( ( 'tw' === $a['gruppe'] ) !== ( 'tw' === $b['gruppe'] ) || ! $a['werte'] || ! $b['werte'] ) {
		return $aus;
	}
	foreach ( DCT_SPIELER_GRUPPEN as $g => $titel ) {
		foreach ( DCT_SPIELER_WERTE as $k => $w ) {
			$x = $a['werte'][ $k ] ?? null;
			$y = $b['werte'][ $k ] ?? null;
			if ( $w[2] === $g && $x && $y ) {
				$i               = null === $x[1] ? 0 : 1;
				$text            = array( dct_spieler_wert( $x, $k ), dct_spieler_wert( $y, $k ) );
				$aus[ $titel ][] = array( $w[0], (float) $x[ $i ], (float) $y[ $i ], $text[0], $text[1], $wer( (float) $x[ $i ], (float) $y[ $i ], $text[0], $text[1], ! empty( $w[3] ) ), ! empty( $w[3] ) );
			}
		}
	}
	return $aus;
}

/** Nur die Gruppen, in denen es Bessere gibt. */
function dct_spieler_gewertet( $zeilen ) {
	return array_values( array_intersect_key( $zeilen, array_flip( DCT_SPIELER_GRUPPEN ) ) );
}

/**
 * „Dirk Dorn liegt in 12 von 20 Werten vorn, Finn Farn in 8.“ Ohne Werte aus Spieldaten vergleicht der Satz Minuten und Tore.
 */
function dct_spieler_urteil( $a, $b, $zeilen ) {
	$wer = array_merge( ...array_map( fn( $z ) => array_column( $z, 5 ), dct_spieler_gewertet( $zeilen ) ) );
	if ( ! $wer ) {
		if ( ! dct_spieler_hat( 'werte' ) ) {
			return dct_spieler_abstand( $a, $b );
		}
		return ( 'tw' === $a['gruppe'] ) !== ( 'tw' === $b['gruppe'] ) ? 'Ein Torhüter und ein Feldspieler: Da lässt sich nur die Saison im Ganzen vergleichen.' : 'Für den Vergleich im Einzelnen hat einer von beiden zu wenig gespielt.';
	}
	$l      = count( array_keys( $wer, -1, true ) );
	$r      = count( array_keys( $wer, 1, true ) );
	$gleich = count( $wer ) - $l - $r;
	$gleich = $gleich ? ' ' . dct_mal( $gleich, true ) . ' steht es gleich.' : '';
	if ( $l === $r ) {
		return 'Unentschieden: Jeder liegt in ' . ( 1 === $l ? 'einem' : dct_zahlwort( $l ) ) . ' von ' . count( $wer ) . ' Werten vorn.' . $gleich;
	}
	return dct_spieler_ganz( $l > $r ? $a : $b ) . ' liegt in ' . max( $l, $r ) . ' von ' . count( $wer ) . ' Werten vorn, ' . dct_spieler_ganz( $l > $r ? $b : $a ) . " in\u{00A0}" . min( $l, $r ) . '.' . $gleich;
}

/**
 * „In der Liga stand Dirk Dorn 148 Minuten länger auf dem Platz und traf dreimal, Finn Farn einmal.“
 */
function dct_spieler_abstand( $a, $b ) {
	if ( ! $a['min'] || ! $b['min'] ) {
		$ohne = array_values( array_filter( array( $a, $b ), fn( $s ) => ! $s['min'] ) );
		return ( 2 === count( $ohne ) ? 'Beide haben' : dct_spieler_ganz( $ohne[0] ) . ' hat' ) . ' in dieser Bundesligasaison noch nicht gespielt.';
	}
	$mehr = $a['min'] > $b['min'] ? $a : $b;
	$zeit = abs( $a['min'] - $b['min'] );
	$satz = $zeit ? 'In der Liga stand ' . dct_spieler_ganz( $mehr ) . ' ' . dct_menge( $zeit, 'Minute', 'Minuten' ) . ' länger auf dem Platz' : 'In der Liga standen beide gleich lang auf dem Platz, je ' . dct_menge( $a['min'], 'Minute', 'Minuten' );
	$tw   = count( array_filter( array( $a, $b ), fn( $s ) => 'tw' === $s['gruppe'] ) );
	if ( 2 === $tw && 2 === count( $a['auf'] ) && 2 === count( $b['auf'] ) ) {
		return $satz . '. In dieser Zeit fielen bei ' . dct_spieler_ganz( $a ) . ' ' . dct_menge( $a['auf'][1], 'Gegentor', 'Gegentore' ) . ', bei ' . dct_spieler_ganz( $b ) . ' ' . $b['auf'][1] . '.';
	}
	if ( $tw ) {
		return $satz . '.';
	}
	if ( $a['t'] === $b['t'] ) {
		return $satz . ( $a['t'] ? ', getroffen haben beide ' . dct_mal( $a['t'] ) . '.' : ', getroffen hat noch keiner von beiden.' );
	}
	$oft = $a['t'] > $b['t'] ? array( $a, $b ) : array( $b, $a );
	return $satz . ( $zeit && $mehr['id'] === $oft[0]['id'] ? ' und traf ' : '. ' . dct_spieler_ganz( $oft[0] ) . ' traf ' ) . dct_mal( $oft[0]['t'] ) . ', ' . dct_spieler_ganz( $oft[1] ) . ' ' . ( $oft[1]['t'] ? dct_mal( $oft[1]['t'] ) : 'noch nicht' ) . '.';
}

/** Unter dem Satz: wie sich die Werte auf die beiden verteilen, in der Mitte grau, was gleich ist. */
function dct_spieler_strich( $zeilen ) {
	$wer = array_count_values( array_merge( ...array_map( fn( $z ) => array_column( $z, 5 ), dct_spieler_gewertet( $zeilen ) ) ) );
	$aus = '';
	foreach ( array( -1, 0, 1 ) as $k ) {
		$aus .= empty( $wer[ $k ] ) ? '' : '<b class="ist-' . array( 'links', 'gleich', 'rechts' )[ $k + 1 ] . '" style="flex-grow:' . (int) $wer[ $k ] . '">' . (int) $wer[ $k ] . '</b>';
	}
	return $aus ? '<div class="zweikampf__strich" aria-hidden="true">' . $aus . '</div>' : '';
}

/**
 * Die Werte mit einem Besseren, der größte Abstand zuerst. Gibt es keine, alle Zeilen, in denen mindestens einer etwas stehen hat.
 */
function dct_spieler_weit( $zeilen ) {
	$aus = array_filter( array_merge( ...dct_spieler_gewertet( $zeilen ) ), fn( $z ) => $z[5] );
	if ( ! $aus && ! dct_spieler_gewertet( $zeilen ) ) {
		foreach ( $zeilen as $titel => $liste ) {
			foreach ( $liste as $z ) {
				// Ohne die Überschrift darüber sähen die Tore der Mannschaft aus wie eigene.
				if ( 'Mit ihnen auf dem Platz' !== $titel ) {
					$z[0]  = 'Diese Saison in der Bundesliga' === $titel ? $z[0] : 'Bundesliga' . strtolower( $z[0] ) . ' insgesamt';
					$aus[] = $z;
				}
			}
		}
		return array_values( array_filter( $aus, fn( $z ) => $z[1] || $z[2] ) );
	}
	usort( $aus, fn( $p, $q ) => abs( $q[1] - $q[2] ) / max( $q[1], $q[2], .0001 ) <=> abs( $p[1] - $p[2] ) / max( $p[1], $p[2], .0001 ) );
	return $aus;
}

/** Der Vergleich als Bild für die Kachel, Feld 160 mal 90. */
function dct_spieler_waage() {
	$paar   = dct_spieler_paare()[0] ?? null;
	$svg    = '';
	$zeilen = $paar ? array_filter( dct_spieler_weit( dct_spieler_zeilen( $paar[0], $paar[1] ) ), fn( $z ) => min( $z[1], $z[2] ) >= 0 ) : array(); // Ein Minuswert hat keinen Balken.
	foreach ( array_slice( array_values( $zeilen ), 0, 7 ) as $i => $z ) {
		$hoch = max( .0001, $z[1], $z[2] );
		$svg .= '<rect class="ist-s" x="' . round( 79 - 79 * $z[1] / $hoch, 1 ) . '" y="' . $i * 13 . '" width="' . round( 79 * $z[1] / $hoch, 1 ) . '" height="11"/><rect class="ist-weiss" x="81" y="' . $i * 13 . '" width="' . round( 79 * $z[2] / $hoch, 1 ) . '" height="11"/>';
	}
	return $svg;
}

/**
 * Beide Namen für das Vorschaubild, wenn jemand einen Vergleich verschickt. Nur für zwei mit derselben Position, sonst
 * könnte ein Bot Hunderte Bilder bestellen.
 */
function dct_spieler_paar_bild() {
	$paar = isset( $_GET['a'], $_GET['b'] ) ? dct_spieler_zwei() : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur Öffentliches
	return $paar && $paar[0]['gruppe'] === $paar[1]['gruppe'] && $paar[0]['id'] !== $paar[1]['id'] ? $paar[0]['id'] . '~' . $paar[1]['id'] : '';
}

/* ---------- Titel, Beschreibung und Adresse für Suchmaschinen und geteilte Links ---------- */

function dct_spieler_kopf() {
	return is_page( 'spieler' ) && ! is_404() ? dct_spieler_gewaehlt() : array();
}
// Im Vergleich stehen beide Namen oben im Browser. Nach jeder neuen Auswahl liest ein Vorleseprogramm als Erstes diesen Titel.
add_filter( 'document_title_parts', function ( $teile ) {
	$paar = is_page( 'vergleich' ) && ! is_404() && isset( $_GET['a'], $_GET['b'] ) ? dct_spieler_zwei() : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur Öffentliches
	return 2 === count( $paar ) ? array( 'title' => $paar[0]['name'] . ' und ' . $paar[1]['name'] . ' im Vergleich' ) + $teile : $teile;
}, 21 );
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$s = $post && 'spieler' === $post->post_name ? dct_spieler_kopf() : array();
	// Wie in der Beschreibung: Stärken zeigt die Seite erst ab genug Spielzeit.
	return $s ? $s['name'] . ' bei Gladbach: ' . ( $s['min'] >= DCT_SPIELER_AB && $s['werte'] ? 'Zahlen und Stärken' : ( $s['min'] ? 'Zahlen und Stationen' : 'Steckbrief' ) ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$s = 'spieler' === $post->post_name ? dct_spieler_kopf() : array();
	return $s ? dct_spieler_url( $s['id'] ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$s     = dct_spieler_kopf();
	$offen = false;
	if ( ! $s ) {
		return $wert;
	}
	$weg = dct_spieler_weg( $s );
	// Was die Seite wirklich zeigt: ohne genug Spielzeit keine Stärken, ohne Mitteilung des Vereins kein Vertrag.
	$teile = array_merge( $s['min'] >= DCT_SPIELER_AB && $s['werte'] ? array( 'Stärken', 'Schwächen' ) : ( $s['min'] ? array( 'jedes Spiel' ) : array() ), $s['jahre'] ? array( 'Stationen' ) : array(), $s['vertrag'] && ! $weg ? array( 'Vertrag' ) : array() );
	$text  = $s['name'] . ( $weg ? ' spielte ' . dct_spieler_bis( $s ) : ' spielt ' . dct_spieler_seit( $s ) ) . ' für Borussia Mönchengladbach. ' . ( $s['min'] ? ( $s['note'] ? 'Minuten, Tore und Noten dieser Saison' : ( 'tw' === $s['gruppe'] ? 'Minuten und Gegentore dieser Saison' : 'Minuten, Tore und Vorlagen dieser Saison' ) ) : 'Größe, Alter, Herkunft und Rückennummer' ) . ( $teile ? ', dazu ' . dct_aufzaehlung( $teile ) : '' ) . '.';
	return $einzeln ? $text : array( $text );
}, 10, 4 );

// Strukturierte Daten: Um wen geht es auf der Seite? Der Verein bleibt als zweites Thema stehen.
add_filter( 'dcw_seo_graph', function ( $graph ) {
	$s = dct_spieler_kopf();
	foreach ( $s ? $graph : array() as $i => $teil ) {
		if ( 'WebPage' === ( $teil['@type'] ?? '' ) ) {
			$verein               = $teil['about'] ?? array();
			$graph[ $i ]['about'] = array_values( array_filter( array(
				array_filter( array(
					'@type'     => 'Person',
					'@id'       => dct_spieler_url( $s['id'] ) . '#person',
					'name'      => $s['name'],
					'birthDate' => dct_spieler_zeit( $s['geboren'] ) ? $s['geboren'] : '',
					'jobTitle'  => 'Fußballspieler',
					'memberOf'  => dct_spieler_weg( $s ) ? array() : $verein,
				) ),
				$verein,
			) ) );
		}
	}
	return $graph;
} );

// Für die Sitemap: Neue Zahlen kommen über das Feld fd_spieler, das Datum der Seite bleibt dabei stehen.
add_filter( 'dcw_seo_stand', fn( $zeit, $post = null ) => $post && 'page' === $post->post_type && in_array( $post->post_name, array( 'spieler', 'vergleich' ), true ) ? max( (int) $zeit, min( time(), (int) dct_spieler_zeit( dct_spieler_daten()['stand'] ) ) ) : $zeit, 10, 2 );

/** Sein Kürzel unter den Gladbachern, wo er anders geschrieben sein kann. */
function dct_spieler_gladbacher( $id ) {
	$wer = array_search( $id, dct_gladbacher_kader(), true );
	return (string) ( false === $wer ? $id : $wer );
}

/**
 * Zeigt die Seite genug, dass eine Suchmaschine sie anbieten sollte? Mit seiner Geschichte immer. Wer sonst kaum gespielt hat, steht hier nur für
 * die Leser. Nach einem Abgang zählen auch die Jahre davor, sonst fiele die Seite mit der neuen Saison heraus.
 */
function dct_spieler_zaehlt( $s ) {
	if ( dct_gladbacher_geschichte( dct_spieler_gladbacher( $s['id'] ) ) ) {
		return true;
	}
	$davor = dct_spieler_weg( $s ) && in_array( 'Gladbach', array_column( $s['jahre'], 1 ), true );
	return ( $s['min'] >= 90 || $davor ) && '' !== ( dct_spieler_texte()[ $s['id'] ] ?? '' );
}
add_filter( 'wp_robots', function ( $r ) {
	$s = dct_spieler_kopf();
	return $s && ! dct_spieler_zaehlt( $s ) ? array( 'noindex' => true, 'follow' => true ) + array_diff_key( $r, array( 'index' => 1, 'nofollow' => 1 ) ) : $r;
}, 20 );
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'spieler', new DCT_Sitemap( 'spieler', fn() => dct_spieler_seite() ? array_map( 'dct_spieler_url', array_keys( array_filter( dct_spieler_alle(), 'dct_spieler_zaehlt' ) ) ) : array() ) );
	}
} );
