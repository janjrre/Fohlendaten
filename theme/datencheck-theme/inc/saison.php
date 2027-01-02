<?php
/**
 * Tabelle, Ergebnisse und nächstes Spiel.
 *
 * Der Server holt die Daten einmal je Stunde bei OpenLigaDB (Lizenz ODbL) und legt sie in der
 * Datenbank ab. Wer die Website besucht, bekommt nur diese Kopie. Es geht dabei keine Anfrage
 * aus dem Browser und keine Angabe über Besucher an OpenLigaDB. Fällt der Dienst aus, bleibt der
 * letzte Stand stehen, und sein Datum steht dabei.
 */
defined( 'ABSPATH' ) || exit;

const DCT_VEREIN = 87; // Gladbach bei OpenLigaDB

function dct_saison_beginn() {
	return (int) wp_date( 'n' ) >= 7 ? (int) wp_date( 'Y' ) : (int) wp_date( 'Y' ) - 1;
}

function dct_liga_lesen( $pfad, $geduld = 12 ) {
	$antwort = wp_safe_remote_get( 'https://api.openligadb.de/' . $pfad, array(
		'timeout'             => $geduld,
		'redirection'         => 1,
		'limit_response_size' => 3 * MB_IN_BYTES,
		'user-agent'          => 'Fohlendaten (WordPress)',
		'headers'             => array( 'Accept' => 'application/json' ),
	) );
	if ( is_wp_error( $antwort ) || 200 !== wp_remote_retrieve_response_code( $antwort ) ) {
		return null;
	}
	$daten = json_decode( wp_remote_retrieve_body( $antwort ), true );
	return is_array( $daten ) ? $daten : null;
}

/**
 * So heißen die Vereine hier. OpenLigaDB kürzt manche ab.
 */
function dct_verein_name( $name ) {
	$name = sanitize_text_field( (string) $name );
	return array( 'S04' => 'Schalke', 'Union Berlin' => 'Union', '1. FC Köln' => 'Köln', 'FC Bayern' => 'Bayern', 'SCHOTT' => 'Schott Mainz' )[ $name ] ?? $name;
}

/**
 * Endstand eines Spiels: Tore, „n. V.“ oder „n. E.“ und die Spieldauer. Null, solange es keinen gibt.
 * Im Pokal führt OpenLigaDB manchmal „nach Verlängerung“ mit, obwohl nach 90 Minuten Schluss war.
 */
function dct_endstand( $m ) {
	$nach = array();
	foreach ( is_array( $m['matchResults'] ?? null ) ? $m['matchResults'] : array() as $r ) {
		if ( ! isset( $r['resultTypeID'], $r['pointsTeam1'], $r['pointsTeam2'] ) || 1 === (int) $r['resultTypeID'] ) {
			continue;
		}
		$name          = (string) ( $r['resultName'] ?? '' );
		$art           = preg_match( '/Elfmeter|Verl|90/u', $name, $t ) ? $t[0] : 'Ende';
		$nach[ $art ]  = array( (int) $r['pointsTeam1'], (int) $r['pointsTeam2'] );
		$nach['zuletzt'] = $nach[ $art ];
	}
	if ( ! $nach ) {
		return null;
	}
	$remis = fn( $e ) => $e && $e[0] === $e[1];
	$ende  = $nach['Ende'] ?? $nach['Elfmeter'] ?? $nach['Verl'] ?? $nach['zuletzt'];
	$aus   = array( 'tore' => $ende, 'zusatz' => '', 'dauer' => 90 );
	$voll  = $nach['90'] ?? null;
	if ( $voll && ! $remis( $voll ) ) {
		return $aus;
	}
	$verl = $nach['Verl'] ?? null;
	$tore = is_array( $m['goals'] ?? null ) ? array_filter( $m['goals'], fn( $t ) => is_array( $t ) && isset( $t['scoreTeam1'], $t['scoreTeam2'] ) ) : array();
	usort( $tore, fn( $a, $b ) => $a['scoreTeam1'] + $a['scoreTeam2'] <=> $b['scoreTeam1'] + $b['scoreTeam2'] );
	$letztes = $tore ? array( (int) end( $tore )['scoreTeam1'], (int) end( $tore )['scoreTeam2'] ) : null;
	if ( isset( $nach['Elfmeter'] ) || ( $verl && $remis( $verl ) && $ende !== $verl ) || ( ! $verl && $voll && $ende !== $voll && $ende !== $letztes ) ) {
		return array( 'zusatz' => 'n. E.', 'dauer' => 120 ) + $aus;
	}
	return $verl || ( $voll && $ende !== $voll ) ? array( 'zusatz' => 'n. V.', 'dauer' => 120 ) + $aus : $aus;
}

function dct_saison_holen() {
	$jahr    = dct_saison_beginn();
	// 48 Wochen voraus: Anfang Juli muss auch der letzte Spieltag Ende Mai schon dabei sein.
	$spiele  = array_filter( dct_liga_lesen( 'getmatchesbyteamid/' . DCT_VEREIN . '/45/48' ) ?? array(), 'is_array' );
	$ligen   = array_count_values( array_filter( array_map( fn( $s ) => (int) ( $s['leagueSeason'] ?? 0 ) === $jahr && preg_match( '/^bl[123]$/', (string) ( $s['leagueShortcut'] ?? '' ) ) ? $s['leagueShortcut'] : '', $spiele ) ) );
	arsort( $ligen );
	$bl      = (string) ( array_key_first( $ligen ) ?? 'bl1' );
	$tabelle = array_filter( dct_liga_lesen( "getbltable/$bl/$jahr" ) ?? array(), 'is_array' );
	$alt     = dct_saison();
	$neu     = $alt && $alt['jahr'] === $jahr ? $alt : array( 'jahr' => $jahr, 'tabelle' => array(), 'spiele' => array(), 'stand' => 0 );

	$zeilen = array();
	foreach ( $tabelle as $t ) {
		if ( ! isset( $t['teamInfoId'], $t['points'], $t['matches'], $t['goals'], $t['opponentGoals'] ) ) {
			continue;
		}
		$zeilen[] = array(
			'id'     => (int) $t['teamInfoId'],
			'name'   => dct_verein_name( ( $t['shortName'] ?? '' ) ?: ( $t['teamName'] ?? '' ) ),
			'spiele' => (int) $t['matches'],
			'tore'   => (int) $t['goals'],
			'gegen'  => (int) $t['opponentGoals'],
			'punkte' => (int) $t['points'],
		);
	}
	// Nur eine vollständige Tabelle übernehmen.
	$gut_tabelle = count( $zeilen ) >= 18 && in_array( DCT_VEREIN, array_column( $zeilen, 'id' ), true );

	$liste = array();
	foreach ( $spiele as $s ) {
		$liga = $s['leagueShortcut'] ?? '';
		if ( ! in_array( $liga, array( $bl, 'dfb' ), true ) || (int) ( $s['leagueSeason'] ?? 0 ) !== $jahr || empty( $s['matchDateTimeUTC'] ) ) {
			continue;
		}
		$zeit = strtotime( $s['matchDateTimeUTC'] );
		if ( ! $zeit || empty( $s['team1']['teamId'] ) || empty( $s['team2']['teamId'] ) ) {
			continue;
		}
		$ende    = empty( $s['matchIsFinished'] ) ? null : dct_endstand( $s );
		$heim    = DCT_VEREIN === (int) $s['team1']['teamId'];
		$gegner  = $heim ? $s['team2'] : $s['team1'];
		$liste[] = array(
			'id'     => (int) ( $s['matchID'] ?? 0 ),
			'zeit'   => $zeit,
			'pokal'  => 'dfb' === $liga,
			'nummer' => (int) ( $s['group']['groupOrderID'] ?? 0 ),
			'fest'   => true,
			'runde'  => sanitize_text_field( $s['group']['groupName'] ?? '' ),
			'heim'   => $heim,
			'gegner' => dct_verein_name( ( $gegner['shortName'] ?? '' ) ?: ( $gegner['teamName'] ?? '' ) ),
			'gegner_id' => (int) $gegner['teamId'],
			'tore'   => $ende['tore'] ?? null,
			'zusatz' => $ende['zusatz'] ?? '',
		) + ( $ende ? dct_zettel_lauf( $s ) : array() );
	}
	usort( $liste, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );

	// Solange die Liga einen Spieltag nicht angesetzt hat, stehen dort neunmal derselbe Tag und dieselbe Uhrzeit.
	$frueher = array_column( array_filter( $neu['spiele'], fn( $s ) => ! $s['pokal'] ), 'fest', 'nummer' );
	$bald    = array_slice( array_filter( $liste, fn( $s ) => ! $s['tore'] && ! $s['pokal'] && $s['zeit'] > time() ), 0, 5, true );
	foreach ( $bald as $i => $s ) {
		if ( $s['zeit'] > time() + 21 * DAY_IN_SECONDS && $s['nummer'] > 0 && $s['nummer'] < 33 ) {
			$tag                 = dct_liga_lesen( "getmatchdata/$bl/$jahr/" . $s['nummer'] );
			$liste[ $i ]['fest'] = $tag ? count( array_unique( array_column( $tag, 'matchDateTimeUTC' ) ) ) > 1 : (bool) ( $frueher[ $s['nummer'] ] ?? false );
		}
	}

	if ( $gut_tabelle ) {
		$neu['tabelle'] = $zeilen;
	}
	$ganz = count( array_filter( $liste, fn( $s ) => ! $s['pokal'] ) ) >= 34;
	if ( $ganz ) {
		$neu['spiele'] = $liste;
	}
	// Vor dem ersten Spieltag gibt es noch keine Tabelle, der Spielplan gilt trotzdem.
	if ( $ganz && ( $gut_tabelle || ! array_filter( array_column( $liste, 'tore' ) ) ) ) {
		$neu['stand'] = time();
		$neu['liga']  = $bl;
	}
	if ( $neu['stand'] ) {
		update_option( 'dct_saison', $neu, false );
	}
	return $neu;
}

add_action( 'dct_saison_abruf', 'dct_saison_holen' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'dct_saison_abruf' ) ) {
		wp_schedule_event( time() + 5, 'hourly', 'dct_saison_abruf' );
	}
} );
add_action( 'switch_theme', function () {
	wp_clear_scheduled_hook( 'dct_saison_abruf' );
} );

/**
 * Gespeicherte Daten oder null.
 */
function dct_saison() {
	$d = get_option( 'dct_saison' );
	return is_array( $d ) && ! empty( $d['stand'] ) ? $d : null;
}

function dct_saison_stand( $d ) {
	return 'Daten: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Stand ' . esc_html( wp_date( 'j. F, G:i', $d['stand'] ) . "\u{a0}Uhr" );
}

/**
 * Wann sich die Zahlen zuletzt geändert haben, nicht der letzte Abruf: Nach jedem Ergebnis der Liga rechnet die Prognose neu.
 * Ohne Prognose gilt der Abpfiff von Gladbachs letztem Spiel.
 */
function dct_saison_stand_zeit() {
	$zeiten = array_column( array_filter( dct_saison()['spiele'] ?? array(), fn( $s ) => $s['tore'] ), 'zeit' );
	return max( $zeiten ? max( $zeiten ) + 2 * HOUR_IN_SECONDS : 0, (int) ( dct_prognose()['stand'] ?? 0 ) );
}
// Für die Sitemap: Diese Seiten rechnen nach jedem Spiel neu, auch wenn niemand sie bearbeitet.
add_filter( 'dcw_seo_stand', fn( $zeit, $post = null ) => $post && 'page' === $post->post_type && in_array( $post->post_name, array( 'saison', 'saisonvergleich', 'spieltag', 'prognose', 'abpfiff', 'rettungsrechner', 'tippspiel', 'stadionheft', 'torjaeger', 'elfmeter', 'juengste-torschuetzen', 'kamen-und-gingen', 'ueberraschungen', 'rekorde', 'saisonschal', 'zu-hause', 'ausgerechnet', 'ewige-tabelle', 'wie-ging-das-aus', 'wo-stand-gladbach', 'anstosszeiten', 'daten', 'andere-regeln', 'ihr-schon-wieder', 'auf-dem-papier' ), true ) ? max( (int) $zeit, min( time(), dct_saison_stand_zeit() ) ) : $zeit, 10, 2 );

/**
 * Sieg, Unentschieden oder Niederlage aus Gladbacher Sicht.
 */
function dct_ausgang( $s ) {
	$wir = $s['tore'][ $s['heim'] ? 0 : 1 ];
	$die = $s['tore'][ $s['heim'] ? 1 : 0 ];
	return $wir > $die ? array( 'S', 'Sieg' ) : ( $wir === $die ? array( 'U', 'Unentschieden' ) : array( 'N', 'Niederlage' ) );
}

/** Steht der Termin eines Spiels fest? OpenLigaDB führt spätere Spieltage bis zur Ansetzung geschlossen am Samstag um 15:30 Uhr. */
function dct_termin_fest( $s ) {
	return ( $s['fest'] ?? true ) && ( $s['pokal'] || ! in_array( $s['nummer'], dct_liga( true )['offen'] ?? array(), true ) );
}

/**
 * Ist das Spiel noch offen? Bis das Ergebnis da ist, bleibt es stehen, höchstens zwei Tage lang.
 */
function dct_offen( $s ) {
	return ! $s['tore'] && $s['zeit'] > time() - 2 * DAY_IN_SECONDS;
}

/**
 * Wo gespielt wird. Das Pokalfinale ist immer in Berlin.
 */
function dct_spielort( $s ) {
	return $s['pokal'] && 'Finale' === $s['runde'] ? 'in Berlin' : ( $s['heim'] ? 'im Borussia-Park' : 'auswärts' );
}

// Nachnamen, die in der Quelle ohne Akzent, abgekürzt oder mit Tippfehler stehen.
const DCT_NAMEN = array(
	'Altintop' => 'Altıntop', 'Andres' => 'Andrés', 'Aranguiz' => 'Aránguiz', 'Arnautovic' => 'Arnautović', 'Ascacibar' => 'Ascacíbar', 'Blaszczykowski' => 'Błaszczykowski',
	'Borre' => 'Borré', 'Calhanoglu' => 'Çalhanoğlu', 'Chaibi' => 'Chaïbi', 'Cisse' => 'Cissé', 'Cordoba' => 'Córdoba', 'Cordova' => 'Córdova',
	'Cvancara' => 'Čvančara', 'De Jong' => 'de Jong', 'Dedic' => 'Dedić', 'Demirovic' => 'Demirović', 'Dinkci' => 'Dinkçi', 'Dominguez' => 'Domínguez',
	'Drmic' => 'Drmić', 'Dzeko' => 'Džeko', 'Ebimbe' => 'Dina Ebimbe', 'Farfan' => 'Farfán', 'Gigovic' => 'Gigović',
	'Gonzalez' => 'González', 'Gündogan' => 'Gündoğan', 'Huseinbasic' => 'Huseinbašić', 'Ibisevic' => 'Ibišević', 'Ilic' => 'Ilić',
	'Ilicevic' => 'Iličević', 'Jojic' => 'Jojić', 'Jovic' => 'Jović', 'Junuzovic' => 'Junuzović', 'Kacar' => 'Kačar',
	'Kaderabek' => 'Kadeřábek', 'Kalajdzic' => 'Kalajdžić', 'Kone' => 'Koné', 'Kostic' => 'Kostić', 'Kramaric' => 'Kramarić',
	'Kuzmanovic' => 'Kuzmanović', 'Lakic' => 'Lakić', 'Ljubicic' => 'Ljubičić', 'Mandzukic' => 'Mandžukić', 'Martinez' => 'Martínez',
	'Matanovic' => 'Matanović', 'Misimovic' => 'Misimović', 'Muani' => 'Kolo Muani', 'Mvumpa' => 'Katompa Mvumpa', 'Niedermeyer' => 'Niedermeier',
	'Novakovic' => 'Novakovič', 'Olic' => 'Olić', 'Panciencia' => 'Paciência', 'Pavlovic' => 'Pavlović', 'Perisic' => 'Perišić',
	'Petric' => 'Petrić', 'Phillipp' => 'Philipp', 'Plea' => 'Pléa', 'Progrebnyak' => 'Pogrebnjak', 'Raul' => 'Raúl',
	'Rebic' => 'Rebić', 'Rexhbecaj' => 'Rexhbeçaj', 'Rexhbiecaj' => 'Rexhbeçaj', 'Rudnevs' => 'Rudņevs', 'Ribery' => 'Ribéry', 'Sahin' => 'Şahin',
	'Salihovic' => 'Salihović', 'Sane' => 'Sané', 'Sestak' => 'Šesták', 'Sorloth' => 'Sørloth', 'Sörensen' => 'Sørensen',
	'Subotic' => 'Subotić', 'Tabakovic' => 'Tabaković', 'Tomas' => 'Tomás', 'Traore' => 'Traoré', 'Vukcevic' => 'Vukčević',
	'Asanin' => 'Ašanin', 'Pefok' => 'Siebatcheu', 'Sopic' => 'Sopić', 'castro' => 'Castro', 'sobiech' => 'Sobiech', 'svensson' => 'Svensson',
);

/**
 * „Hee-Chan Hwang“, „M. Schmetgens“ und „Poulsen, Yussuf“ heißen im Spielbericht Hwang, Schmetgens und Poulsen.
 */
function dct_schuetze( $name ) {
	$name = dct_nachname( trim( $name ) );
	return DCT_NAMEN[ $name ] ?? $name;
}

function dct_nachname( $name ) {
	if ( str_contains( $name, ',' ) ) {
		return trim( strstr( $name, ',', true ) );
	}
	$worte = preg_split( '/(?<=\p{L})\s+|\.\s*/u', $name, -1, PREG_SPLIT_NO_EMPTY );
	$n     = count( $worte );
	// Koreanische Namen beginnen mit dem Familiennamen: „Lee Jae-sung“.
	if ( 2 === $n && preg_match( '/^\p{Lu}\p{L}+-\p{Ll}+$/u', $worte[1] ) ) {
		return $worte[0];
	}
	$i = $n - 1;
	while ( $i > 0 && preg_match( '/^(?:da|de|del|den|der|di|dos|du|el|al|la|le|latte|ten|ter|van|von|zu)$/iu', $worte[ $i - 1 ] ) ) {
		--$i;
	}
	return $n ? implode( ' ', array_slice( $worte, $i ) ) : $name;
}

/**
 * Der Vorbericht zu einem Spiel, sobald er erschienen ist, sonst die Gegner-Analyse. Der Gegner muss im Titel stehen.
 *
 * @return array Adresse und Aufschrift des Links, beide leer ohne Beitrag.
 */
function dct_vorbericht( $gegner, $zeit ) {
	$dazu = dct_duell_beitraege( dct_gegner_heute( dct_archiv_verein( $gegner ) ?: $gegner ), 20 );
	foreach ( array( 'vorbericht' => 'Zum Vorbericht', 'gegner' => 'Zur Gegner-Analyse' ) as $rubrik => $wort ) {
		foreach ( $dazu as $p ) {
			if ( has_category( $rubrik, $p ) && get_post_timestamp( $p ) > $zeit - 14 * DAY_IN_SECONDS && get_post_timestamp( $p ) < $zeit ) {
				return array( get_permalink( $p ), $wort );
			}
		}
	}
	return array( '', '' );
}

/**
 * Das nächste Spiel. Den Vorbericht findet das Theme selbst, eine Angabe unter Einstellungen → Spieltag geht vor.
 */
function dct_naechstes_spiel() {
	$hand = dct_spiel();
	$d    = dct_saison();
	foreach ( $d['spiele'] ?? array() as $s ) {
		if ( ! dct_offen( $s ) ) {
			continue;
		}
		$link = $hand && $hand['link'] && wp_date( 'Y-m-d', $s['zeit'] ) === $hand['tag'] ? array( $hand['link'], 'Zum Vorbericht' ) : dct_vorbericht( $s['gegner'], $s['zeit'] );
		return array(
			'heim'   => $s['heim'] ? 'Gladbach' : $s['gegner'],
			'gast'   => $s['heim'] ? $s['gegner'] : 'Gladbach',
			'gegner' => $s['gegner'],
			'gegner_id' => (int) ( $s['gegner_id'] ?? 0 ),
			'zeit'   => $s['zeit'],
			'runde'  => $s['pokal'] ? 'DFB-Pokal, ' . $s['runde'] : $s['runde'],
			'ort'    => dct_spielort( $s ),
			'link'   => $link[0],
			'wort'   => $link[1],
		);
	}
	return $hand ? array(
		'heim'   => $hand['heim'] ? 'Gladbach' : $hand['gegner'],
		'gast'   => $hand['heim'] ? $hand['gegner'] : 'Gladbach',
		'gegner' => $hand['gegner'],
		'zeit'   => $hand['zeit'],
		'runde'  => $hand['runde'],
		'ort'    => $hand['heim'] ? 'im Borussia-Park' : 'auswärts',
		'link'   => $hand['link'],
		'wort'   => 'Zum Vorbericht',
	) : null;
}

/**
 * Von Hand eingetragenes Spiel aus dem Plugin, solange es nicht vorbei ist.
 */
function dct_spiel() {
	if ( ! function_exists( 'dcw_spieltag_daten' ) ) {
		return null;
	}
	$d = dcw_spieltag_daten();
	if ( '' === $d['gegner'] || '' === $d['anstoss'] ) {
		return null;
	}
	try {
		$anstoss = new DateTimeImmutable( $d['anstoss'], wp_timezone() );
	} catch ( Exception $e ) {
		return null;
	}
	if ( $anstoss->getTimestamp() + 2 * HOUR_IN_SECONDS < time() ) {
		return null;
	}
	$gegner = $d['gegner'];
	foreach ( array( 'Bayern', 'Dortmund', 'Leverkusen', 'Leipzig', 'Frankfurt', 'Stuttgart', 'Bremen', 'Freiburg', 'Hoffenheim', 'Mainz', 'Augsburg', 'Wolfsburg', 'Köln', 'Union', 'Schalke', 'Paderborn', 'Elversberg', 'Heidenheim' ) as $kurz ) {
		$gegner = str_contains( $gegner, $kurz ) ? $kurz : $gegner;
	}
	return array(
		'gegner' => $gegner,
		'heim'   => 'heim' === $d['ort'],
		'zeit'   => $anstoss->getTimestamp(),
		'tag'    => $anstoss->format( 'Y-m-d' ),
		'runde'  => $d['runde'],
		'link'   => $d['link'],
	);
}

/* ---------- Ausgabe ---------- */

function dct_platz( $d ) {
	$stelle = $d ? array_search( DCT_VEREIN, array_column( $d['tabelle'], 'id' ), true ) : false;
	return $stelle === false ? 0 : $stelle + 1;
}

/**
 * Vor Gladbachs erstem Ligaspiel stehen fast alle bei null, dann sagt ein Tabellenplatz nichts.
 */
function dct_tabelle_da( $d ) {
	$platz = dct_platz( $d );
	return $platz && $d['tabelle'][ $platz - 1 ]['spiele'];
}

/**
 * Gladbachs Platz am Ende der Saison. Solange noch gespielt wird: 0.
 */
function dct_saison_fertig( $d ) {
	$platz = dct_tabelle_da( $d ) ? dct_platz( $d ) : 0;
	return $platz && 34 <= $d['tabelle'][ $platz - 1 ]['spiele'] ? $platz : 0;
}

/**
 * Nach dem letzten Spieltag, bis der neue Spielplan da ist: Platz, Punkte und Bilanz der Saison.
 */
function dct_saison_fazit( $d ) {
	$platz = dct_saison_fertig( $d );
	if ( ! $platz ) {
		return '';
	}
	$wir    = $d['tabelle'][ $platz - 1 ];
	$bilanz = array_count_values( array_map( fn( $s ) => dct_ausgang( $s )[0], array_filter( $d['spiele'], fn( $s ) => $s['tore'] && ! $s['pokal'] ) ) ) + array( 'S' => 0, 'U' => 0, 'N' => 0 );
	$erste  = ( $d['liga'] ?? 'bl1' ) === 'bl1';
	$folge  = $erste ? ( array( 16 => 'Das heißt Relegation.', 17 => 'Das heißt zweite Liga.', 18 => 'Das heißt zweite Liga.' )[ $platz ] ?? '' ) : '';
	$weg    = $erste ? dct_seite_url( 'prognose' ) : '';
	return '<div class="spiel__naechstes"><h2 class="rubrik">Saison ' . esc_html( dct_zeit_name( $d['jahr'] ) ) . '</h2>'
		. '<p class="spiel__paarung">' . esc_html( 'Gladbach ' . ( 1 === $platz && $erste ? 'ist Meister' : 'wird ' . dct_platz_wort( $platz ) ) ) . '</p>'
		. '<p class="spiel__zeit"><b>' . esc_html( dct_menge( $wir['punkte'], 'Punkt', 'Punkte' ) ) . '</b><br>' . esc_html( dct_menge( $bilanz['S'], 'Sieg', 'Siege' ) . ', ' . $bilanz['U'] . ' Unentschieden, ' . dct_menge( $bilanz['N'], 'Niederlage', 'Niederlagen' ) ) . ( $folge ? '<br>' . esc_html( $folge ) : '' ) . '</p>'
		. ( $weg ? '<p><a class="pfeil" href="' . esc_url( $weg ) . '">Wie die Abstiegsgefahr schwankte</a></p>' : '' ) . '</div>';
}

function dct_spiel_wort( $zeit ) {
	return $zeit > time() ? 'Nächstes Spiel' : ( $zeit > time() - 2 * HOUR_IN_SECONDS ? 'Läuft gerade' : 'Ergebnis folgt' );
}

function dct_menge( $zahl, $eins, $viele ) {
	return $zahl . ' ' . ( 1 === $zahl ? $eins : $viele );
}

/**
 * Alle 34 Spieltage als Felder: Sieg grün, Unentschieden weiß, Niederlage leer, der Rest nur angedeutet.
 */
function dct_saisonleiste( $d ) {
	$html = '';
	$liga = array_values( array_filter( $d['spiele'], fn( $s ) => ! $s['pokal'] ) );
	usort( $liga, fn( $a, $b ) => $a['nummer'] <=> $b['nummer'] );
	foreach ( $liga as $s ) {
		$paarung = $s['heim'] ? 'Gladbach gegen ' . $s['gegner'] : $s['gegner'] . ' gegen Gladbach';
		if ( $s['tore'] ) {
			$a     = dct_ausgang( $s );
			$html .= '<li class="ist-' . strtolower( $a[0] ) . '" title="' . esc_attr( $s['nummer'] . '. Spieltag: ' . $paarung . ' ' . $s['tore'][0] . ':' . $s['tore'][1] ) . '"><span class="screen-reader-text">' . esc_html( $s['nummer'] . '. Spieltag, ' . $paarung . ' ' . $s['tore'][0] . ':' . $s['tore'][1] . ', ' . $a[1] ) . '</span><b aria-hidden="true">' . $a[0] . '</b><small aria-hidden="true">' . (int) $s['tore'][ $s['heim'] ? 0 : 1 ] . ':' . (int) $s['tore'][ $s['heim'] ? 1 : 0 ] . '</small></li>';
		} else {
			$html .= '<li title="' . esc_attr( $s['nummer'] . '. Spieltag: ' . $paarung ) . '"><span class="screen-reader-text">' . esc_html( $s['nummer'] . '. Spieltag, ' . $paarung . ': noch nicht gespielt' ) . '</span></li>';
		}
	}
	return '<ol class="saisonleiste" aria-label="Alle Spieltage">' . $html . '</ol>';
}

/** Mit $eng = array( von, bis ) sind die Zeilen außerhalb davon nur auf breiten Bildschirmen da. */
function dct_tabelle_html( $d, $von = 1, $bis = 18, $lang = false, $grenzen = true, $eng = array( 1, 18 ) ) {
	$html = '<div class="rolle"><table class="tabelle' . ( $lang ? ' tabelle--lang' : '' ) . '"><thead><tr><th scope="col"><abbr title="Platz" aria-hidden="true">Pl.</abbr><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col"><abbr title="Spiele" aria-hidden="true">Sp.</abbr><span class="screen-reader-text">Spiele</span></th>' . ( $lang ? '<th scope="col">Tore</th>' : '' ) . '<th scope="col"><abbr title="Tordifferenz" aria-hidden="true">Diff.</abbr><span class="screen-reader-text">Tordifferenz</span></th><th scope="col"><abbr title="Punkte" aria-hidden="true">Pkt.</abbr><span class="screen-reader-text">Punkte</span></th></tr></thead><tbody>';
	foreach ( $d['tabelle'] as $i => $t ) {
		$platz = $i + 1;
		if ( $platz < $von || $platz > $bis ) {
			continue;
		}
		$diff  = $t['tore'] - $t['gegen'];
		$klasse = trim( ( DCT_VEREIN === $t['id'] ? 'ist-wir' : '' ) . ( $lang && $grenzen && in_array( $platz, array( 16, 17 ), true ) ? ' ist-grenze' : '' ) . ( $platz < $eng[0] || $platz > $eng[1] ? ' ist-weit' : '' ) );
		$html .= '<tr' . ( $klasse ? ' class="' . $klasse . '"' : '' ) . '><td>' . $platz . '</td><th scope="row">' . esc_html( $t['name'] ) . '</th><td>' . $t['spiele'] . '</td>' . ( $lang ? '<td>' . $t['tore'] . ':' . $t['gegen'] . '</td>' : '' ) . '<td>' . ( $diff > 0 ? '+' : ( $diff < 0 ? '−' : '' ) ) . abs( $diff ) . '</td><td><b>' . $t['punkte'] . '</b></td></tr>';
	}
	return $html . '</tbody></table></div>';
}

/**
 * Was nach dem nächsten Spiel kommt, mit Tabellenplatz des Gegners.
 */
function dct_danach( $d, $n ) {
	$html    = '';
	$plaetze = dct_tabelle_da( $d ) ? array_column( $d['tabelle'], 'name' ) : array();
	foreach ( array_slice( array_filter( $d['spiele'] ?? array(), fn( $s ) => ! $s['tore'] && $s['zeit'] > max( time(), $n['zeit'] ?? 0 ) ), 0, 5 ) as $i => $s ) {
		$url   = dct_zettel_url( $s );
		$wer   = esc_html( dct_gegen( $s ) );
		$platz = array_search( $s['gegner'], $plaetze, true );
		$html .= '<li' . ( $i > 2 ? ' class="ist-weit"' : '' ) . '><time datetime="' . esc_attr( wp_date( 'Y-m-d', $s['zeit'] ) ) . '">' . esc_html( ( $s['fest'] ?? true ) ? wp_date( 'D, j.n.', $s['zeit'] ) : 'um den ' . wp_date( 'j.n.', $s['zeit'] ) ) . '</time><b>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $wer . '</a>' : $wer ) . '</b><span>' . ( $s['pokal'] ? 'Pokal' : ( false === $platz ? '' : 'Platz ' . ( $platz + 1 ) ) ) . '</span></li>';
	}
	return $html ? '<div class="spiel__danach"><h2 class="rubrik">Danach</h2><ol>' . $html . '</ol></div>' : '';
}

/**
 * Das Spiel von heute oder gestern: Ergebnis, Verlauf und der Satz vom Spielzettel. Bis zum Ende des nächsten Tages steht es über dem nächsten Spiel.
 */
function dct_abend( $d ) {
	$s = array_filter( $d['spiele'] ?? array(), fn( $s ) => $s['tore'] && $s['zeit'] <= time() );
	usort( $s, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	$s     = end( $s );
	$heute = wp_date( 'Y-m-d' );
	$tag   = $s ? wp_date( 'Y-m-d', $s['zeit'] ) : '';
	if ( ! $s || dct_live_spiel() || ! in_array( $tag, array( $heute, wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) ), true ) ) {
		return '';
	}
	$z   = dct_zettel( $d['jahr'] )[ dct_zettel_kurz( $s ) ] ?? null;
	$url = dct_zettel_url( $s );
	if ( ! $z || ! $z['tore'] || ! $url ) {
		return '';
	}
	$wer  = $z['heim'] ? array( 'Gladbach', $z['gegner'] ) : array( $z['gegner'], 'Gladbach' );
	$lage = ( $z['tore'][0] <=> $z['tore'][1] ) * ( $z['heim'] ? 1 : -1 );
	$tore = array_map( fn( $t ) => $t[5] . ' ' . dct_schuetze( $t[3] ) . ' (' . dct_zettel_minute( $t, $z['dauer'] ) . ( $t[4] ? ', ' . $t[4] : '' ) . ')', $z['lauf'] ?? array() );
	$lang = dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $z ), $z['dauer'] ) );
	$lang = array_filter( array( 'vorn' => $lang[1], 'gleich' => $lang[0], 'hinten' => $lang[-1] ) );
	// Fällt ein Tor erst in der letzten Minute oder in der Nachspielzeit, gehört zum Stand danach keine volle Minute. Seine Farbe ist im Verlauf trotzdem zu sehen.
	$ende = array( 'hinten', 'gleich', 'vorn' )[ ( array_sum( array_map( fn( $t ) => $t <=> 0, dct_zettel_tore( $z ) ) ) <=> 0 ) + 1 ];
	$ende = isset( $lang[ $ende ] ) ? '' : ' <span class="ist-' . $ende . '">am Ende ' . $ende . '</span>';
	return '<div class="abend"><div class="abend__spiel"><h2 class="rubrik">' . ( $tag === $heute ? 'Abgepfiffen' : 'Gestern' ) . '</h2>'
		. '<p class="spiel__paarung">' . esc_html( $wer[0] ) . ' <b class="live__stand ist-' . array( 'hinten', 'gleich', 'vorn' )[ $lage + 1 ] . '">' . esc_html( dct_zettel_stand( $z ) ) . '</b> ' . esc_html( $wer[1] ) . '</p>'
		. '<p class="abend__wort">' . esc_html( dct_zettel_titel( $z ) ) . '</p><p><a class="pfeil" href="' . esc_url( $url ) . '">Zum Spielzettel</a></p></div>'
		. ( null === $z['lauf'] ? '' : '<div class="abend__lauf">' . dct_streifen( dct_zettel_tore( $z ), $z['dauer'] ) . '<p class="abend__achse" aria-hidden="true"><span>Anpfiff</span><span style="left:' . round( 45 / ( $z['dauer'] + 3 ) * 100, 1 ) . '%">Halbzeit</span><span>Abpfiff</span></p>'
			. '<p class="abend__minuten" aria-hidden="true">' . implode( ' ', array_map( fn( $k, $m ) => '<span class="ist-' . $k . '">' . $m . ( array_key_first( $lang ) === $k ? ' ' . ( 1 === $m ? 'Minute' : 'Minuten' ) : '' ) . ' ' . $k . '</span>', array_keys( $lang ), $lang ) ) . $ende . '</p>'
			. ( $tore ? '<p class="klein">' . preg_replace( '/\(\d+\.(\+\d+)?[),]/', '<span class="fest">$0</span>', esc_html( implode( ', ', $tore ) ) ) . '</p>' : '' ) . '</div>' ) . '</div>';
}

/**
 * Spielbereich der Startseite: nächstes Spiel, die letzten fünf Ligaspiele, was danach kommt, Ausschnitt der Tabelle.
 */
function dct_spielbereich() {
	$n = dct_naechstes_spiel();
	$d = dct_saison();
	if ( ! $n && ! $d ) {
		return;
	}
	$gespielt = array_slice( array_filter( $d['spiele'] ?? array(), fn( $s ) => $s['tore'] && ! $s['pokal'] ), -5 );
	$platz    = dct_tabelle_da( $d ) ? dct_platz( $d ) : 0;
	$von      = max( 1, min( 14, $platz - 2 ) );
	$seite    = dct_seite( 'saison' );
	$seite    = $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
	?>
	<section class="spiel" id="spiel" aria-label="Gladbach in dieser Saison">
		<?php echo $d ? dct_abend( $d ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="spiel__innen">
			<?php if ( $n ) : ?>
				<div class="spiel__naechstes">
					<?php ob_start(); ?>
					<h2 class="rubrik"><?php echo esc_html( dct_spiel_wort( $n['zeit'] ) ); ?></h2>
					<p class="spiel__paarung"><?php echo esc_html( $n['heim'] ); ?> <span>gegen</span> <?php echo esc_html( $n['gast'] ); ?></p>
					<p class="spiel__zeit"><b><time datetime="<?php echo esc_attr( wp_date( 'c', $n['zeit'] ) ); ?>"><?php echo esc_html( ucfirst( dct_spieltag_zeit( $n['zeit'] ) ) ); ?></time></b><br><?php echo esc_html( trim( $n['runde'] . ', ' . $n['ort'], ', ' ) ); ?><?php echo dct_fernsehen_naechstes( $n ) ? '<br>' . esc_html( dct_fernsehen_naechstes( $n ) ) : ''; ?></p>
					<?php echo dct_live_huelle( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput -- oben escaped ?>
					<?php if ( $n['link'] ) : ?><p class="spiel__los"><a class="knopf" href="<?php echo esc_url( $n['link'] ); ?>"><?php echo esc_html( $n['wort'] ); ?></a></p><?php endif; ?>
					<div class="spiel__wege"><?php echo ( dct_vorschau_link( $n ) ?: dct_duell_link( $n['gegner'] ) ) . ( $n['zeit'] > time() ? dct_elf_link() : '' ) . dct_tipp_link( $n['zeit'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></div>
				</div>
			<?php else : echo dct_saison_fazit( $d ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<?php endif; ?>
			<?php if ( $gespielt ) : ?>
				<div class="spiel__form">
					<h2 class="rubrik"><?php echo count( $gespielt ) < 5 ? 'Die bisherigen Ligaspiele' : 'Die letzten fünf Ligaspiele'; ?></h2>
					<ol>
						<?php foreach ( $gespielt as $s ) : $a = dct_ausgang( $s ); ?>
							<li class="ist-<?php echo esc_attr( strtolower( $a[0] ) ); ?>"><b role="img" aria-label="<?php echo esc_attr( $a[1] ); ?>" title="<?php echo esc_attr( $a[1] ); ?>"><?php echo esc_html( $a[0] ); ?></b><span><?php echo esc_html( $s['heim'] ? $s['tore'][0] . ':' . $s['tore'][1] : $s['tore'][1] . ':' . $s['tore'][0] ); ?></span><small><?php $u = dct_zettel_url( $s ); echo $u ? '<a href="' . esc_url( $u ) . '">' : ''; ?><span><?php echo esc_html( trim( substr( dct_gegen( $s ), 0, -strlen( $s['gegner'] ) ) ) ); ?></span> <?php echo esc_html( $s['gegner'] ); ?><?php echo $u ? '</a>' : ''; ?></small></li>
						<?php endforeach; ?>
					</ol>
					<?php echo dct_danach( $d, $n ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</div>
			<?php elseif ( $d && $n && dct_danach( $d, $n ) ) : ?>
				<div class="spiel__form spiel__form--bald"><?php echo dct_danach( $d, $n ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
			<?php endif; ?>
			<?php if ( $platz ) : ?>
				<div class="spiel__tabelle">
					<h2 class="rubrik"><?php echo dct_live_spiel() ? 'Tabelle vor dem Spiel' : 'Tabelle'; ?></h2>
					<?php echo dct_tabelle_html( $d, max( 1, min( 12, $platz - 3 ) ), max( 1, min( 12, $platz - 3 ) ) + 6, false, true, array( $von, $von + 4 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</div>
			<?php endif; ?>
			<?php if ( $d ) : ?>
				<p class="spiel__fuss klein"><?php if ( $seite ) : ?><a class="pfeil" href="<?php echo esc_url( get_permalink( $seite ) ); ?>"><?php echo $platz ? 'Alle Spiele und die ganze Tabelle' : 'Alle Spiele der Saison'; ?></a><?php endif; ?><?php echo dct_live_spiel() ? '' : dct_spieltag_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><span><?php echo $gespielt ? ( count( $gespielt ) < 5 ? 'Bei den bisherigen Ligaspielen' : 'Bei den letzten fünf Ligaspielen' ) . ' stehen Gladbachs Tore vorn. ' : ''; ?><?php echo dct_saison_stand( $d ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span></p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
