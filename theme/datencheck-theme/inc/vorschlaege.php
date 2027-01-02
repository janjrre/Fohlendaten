<?php
/**
 * Vorschläge beim Tippen: Wer „net“ ins Suchfeld schreibt, sieht gleich Günter Netzer.
 * Der Browser holt einmal die Liste aller Seiten und sucht selbst darin. Was jemand tippt, geht erst mit „Suchen“ an den Server.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Alle Ziele: array( Art, Name, Zeile darunter, Adresse, Bild, weitere Suchwörter, Gewicht, Zahl auf der Kachel ). Das Gewicht ordnet, was gleich gut passt.
 * Andere Namen stehen mit Semikolon getrennt, damit „Schalke 04“ als ganzer Name zählt.
 */
function dct_vorschlag_zeilen() {
	$aus  = array();
	$rein = function ( $art, $name, $zusatz, $url, $gewicht, $worte = '', $bild = '', $zahl = '' ) use ( &$aus ) {
		if ( $url ) {
			$aus[] = array( $art, $name, $zusatz, str_replace( home_url( '/' ), '/', $url ), str_replace( home_url( '/' ), '/', (string) $bild ), $worte, (int) $gewicht, (string) $zahl );
		}
	};
	$foto = fn( $f ) => $f ? dct_lager_url( $f, '160' ) : '';
	$auch = array();
	foreach ( array_merge( array_map( null, array_values( DCT_NAMEN_AUCH ), array_keys( DCT_NAMEN_AUCH ) ), array_map( null, array_keys( DCT_SUCHE_RUFNAMEN ), DCT_SUCHE_RUFNAMEN ) ) as list( $id, $name ) ) {
		$auch[ $id ] = implode( ';', array_filter( array( $auch[ $id ] ?? '', $name ) ) );
	}
	foreach ( dct_gladbacher() as $id => $e ) {
		$rein( 'g', $e['n'], 'Spieler, ' . dct_gladbacher_zeit( $e ), dct_gladbacher_url( $id ), $e['sp'], $auch[ $id ] ?? '', $foto( dct_lager_gesicht_foto( $id ) ) );
	}
	foreach ( dct_spieler_alle() as $id => $s ) {
		if ( ! isset( dct_gladbacher()[ dct_spieler_gladbacher( $id ) ] ) ) {
			$rein( 'g', $s['name'], 'Spieler, im Kader', dct_spieler_url( $id ), 30, $auch[ $id ] ?? '' );
		}
	}
	// Wer fünfmal oder öfter gegen Gladbach traf und nie Gladbacher war.
	$gegen = dct_seite_url( 'ihr-schon-wieder' );
	foreach ( $gegen ? array_diff_key( dct_striche()['leute'], dct_striche_gladbacher() ) : array() as $name => $tore ) {
		if ( count( $tore ) > 4 ) {
			$rein( 'g', $name, count( $tore ) . ' Tore gegen Gladbach', $gegen . '#' . dct_striche_id( $name ), count( $tore ) );
		}
	}
	$baenke = array();
	foreach ( dct_trainer_amtszeiten() as $a ) {
		list( $von, $bis ) = array_map( fn( $t ) => intdiv( (int) $t, 10000 ), array_slice( dct_trainer_liste()[ $a['nr'] ], 2, 2 ) );

		$baenke[ $a['name'] ]['zeit'][] = $bis ? ( $von === $bis ? (string) $von : $von . ' bis ' . $bis ) : 'seit ' . $von;
		$baenke[ $a['name'] ]['n']      = ( $baenke[ $a['name'] ]['n'] ?? 0 ) + count( $a['spiele'] );
		$baenke[ $a['name'] ]['jahr']   = $von;
	}
	foreach ( $baenke as $name => $b ) {
		$rein( 't', $name, 'Trainer, ' . dct_aufzaehlung( $b['zeit'] ), dct_bank_url( $name ), $b['n'], 'trainer', $foto( dct_lager_gesicht_trainer_foto( $name, $b['jahr'] ) ) );
	}
	$spitz = array();
	foreach ( DCT_SUCHE_SPITZNAMEN as $wort => $verein ) {
		$spitz[ $verein ][] = strtr( $wort, '-', ' ' );
	}
	foreach ( dct_duell_vereine() as $name => $spiele ) {
		$rein( 'v', (string) $name, 'Gegner, ' . dct_menge( count( $spiele ), 'Ligaspiel', 'Ligaspiele' ), dct_duell_url( $name ), 600 + count( $spiele ), implode( ';', array_merge( DCT_SUCHE_VEREINE[ $name ] ?? array(), $spitz[ $name ] ?? array() ) ) );
	}
	$pokal = dct_pokal_seite();
	foreach ( $pokal ? array( 'g' => dct_pokal_europa(), 'd' => dct_pokal_dfb() ) : array() as $vor => $liste ) {
		foreach ( array_diff_key( $liste, dct_duell_vereine(), 'd' === $vor ? dct_pokal_europa() : array() ) as $name => $spiele ) {
			$rein( 'v', (string) $name, ( 'g' === $vor ? 'Europapokal, ' : 'DFB-Pokal, ' ) . dct_menge( count( $spiele ), 'Spiel', 'Spiele' ), get_permalink( $pokal ) . '#' . $vor . '-' . dct_duell_kurz( $name ), ( 'g' === $vor ? 120 : 20 ) + count( $spiele ), DCT_SUCHE_STADT[ $name ] ?? '' );
		}
	}
	foreach ( dct_spielzeit_jahre() as $jahr ) {
		$z = dct_spielzeit( $jahr ) ?? dct_vorzeit_spielzeit( $jahr );
		// „Meisterschaft“, „UEFA-Cup“ und „Abstieg“ führen zu den Spielzeiten, in denen es so kam.
		$wort = implode( ' ', $z['titel'] ?? array() );
		$wort = ( str_contains( $wort, 'Meister' ) ? 'meisterschaft titel ' : '' ) . $wort . ( empty( $z['ab'] ) ? '' : ' abstieg' ) . ( empty( $z['auf'] ) ? '' : ' aufstieg' );
		$rein( 's', dct_zeit_name( $jahr ), $z ? ucfirst( dct_spielzeit_rang( $z ) ) : 'Kader und Spiele', dct_spielzeit_url( $jahr ), 300 + $jahr - 1949, trim( 'saison spielzeit ' . substr( (string) $jahr, 2 ) . ' ' . ( $jahr + 1 ) . ' ' . $wort ), '', $z['platz'] ?? '' );
	}
	$jahr = (int) ( dct_saison()['jahr'] ?? 0 );
	if ( $jahr ) {
		$rein( 's', dct_zeit_name( $jahr ), 'Die laufende Saison: Tabelle, Ergebnisse und Termine', dct_seite_url( 'saison' ), 900, 'saison spielzeit tabelle spielplan termine ergebnisse naechstes naechste spiel spiele kalender ' . substr( (string) $jahr, 2 ) . ' ' . ( $jahr + 1 ), '', dct_saison()['platz'] ?? '' );
	}
	foreach ( array_merge( dct_werkzeuge(), dct_suche_fest() ) as $w ) {
		// „Präsident“ und „Trainer“ meinen zuerst die Seite, in deren Namen das Wort steht.
		$heisst = array_filter( explode( ' ', $w['worte'] ), fn( $wort ) => strlen( $wort ) > 4 && str_contains( '-' . dct_duell_kurz( $w['name'] ), '-' . $wort ) );
		$rein( 'p', $w['name'], rtrim( explode( '. ', $w['text'] )[0], '.' ), $w['url'], str_contains( $w['url'], '/category/' ) ? 560 : 500, implode( ';', array_merge( array( $w['worte'] . ( 'geschichte' === ( $w['slug'] ?? '' ) ? ' borussia bmg gladbach moenchengladbach verein' : '' ) ), $heisst ) ) );
	}
	foreach ( dct_begriffe() as $b ) {
		$rein( 'p', $b['name'], 'Begriff, kurz erklärt', get_permalink( dct_seite( 'begriffe' ) ) . '#' . $b['id'], 40, implode( ';', $b['worte'] ) );
	}
	// Wer auch für Gladbach gespielt hat, steht schon oben.
	$amt = dct_seite_url( 'praesidenten-und-manager' );
	foreach ( $amt ? array( 'Präsident' => dct_amt_praesidenten(), 'Manager' => dct_amt_manager() ) : array() as $was => $liste ) {
		foreach ( array_filter( $liste, fn( $e ) => ! isset( dct_gladbacher()[ $e['wer'] ] ) ) as $e ) {
			$rein( 't', $e['name'], $was . ', ' . dct_amt_nur_jahre( $e ), $amt . '#' . dct_amt_anker( $e['name'] ), 60, dct_duell_kurz( $was ), $foto( dct_lager_gesicht_trainer_foto( $e['name'], (int) substr( (string) $e['zeit'][0][0], 0, 4 ) ) ) );
		}
	}
	foreach ( dct_beitraege( array( 'numberposts' => 200 ) ) as $i => $p ) {
		$f = dct_foto( $p );
		// Aus Anreißer und Suchbeschreibung zählen die langen Hauptwörter, so führt „Büchsenwurf“ zum Beitrag.
		preg_match_all( '/\p{Lu}\p{L}{5,}|\b(?:U\d\d|xG)\b/u', html_entity_decode( wp_strip_all_tags( $p->post_excerpt . ' ' . get_post_meta( $p->ID, 'dcw_titel', true ) . ' ' . get_post_meta( $p->ID, 'dcw_beschreibung', true ) ), ENT_QUOTES, 'UTF-8' ), $worte );
		$rein( 'b', html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' ), 'Beitrag vom ' . wp_date( 'j. F Y', (int) get_post_timestamp( $p ) ), get_permalink( $p ), 200 - $i, implode( ' ', array_unique( array_diff( $worte[0], array( 'Gladbach', 'Gladbachs', 'Gladbacher', 'Mönchengladbach', 'Borussia' ) ) ) ), $f ? ( is_int( $f[0] ) ? wp_get_attachment_image_url( $f[0], 'thumbnail' ) : dct_lager_url( dct_lager()[ $f[0] ], '640' ) ) : '' );
	}
	return $aus;
}

/** Die Adresse der Liste, leer ohne das Archiv. */
function dct_vorschlag_adresse() {
	return dct_seite_url( 'gladbacher' ) ? home_url( '/?dct_vorschlag=' . DCT_VERSION ) : '';
}

// Nach der Hinweisseite einhängen: Vor dem Start bekommt niemand sonst eine Antwort.
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['dct_vorschlag'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur öffentliche Daten
		return;
	}
	// Wer den Blog vor dem Start ansehen darf, sieht mehr Seiten. Deshalb gehört zum Namen des Zwischenspeichers, was gerade zu sehen ist.
	$da   = array_merge( wp_list_pluck( dct_beitraege( array( 'numberposts' => 200 ) ), 'post_modified_gmt', 'ID' ), array_column( dct_werkzeuge(), 'url' ) );
	$name = 'dct_vorschlag_' . md5( DCT_VERSION . wp_json_encode( $da ) . home_url() . count( dct_lager() ) );
	$text = get_transient( $name );
	if ( ! is_string( $text ) || WP_DEBUG ) {
		$seite = dct_seite_url( 'bildnachweise' );
		$text  = (string) wp_json_encode( array( 'nachweis' => $seite ? $seite . '#portraets' : '', 'zeilen' => dct_vorschlag_zeilen() ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		set_transient( $name, $text, 6 * HOUR_IN_SECONDS );
	}
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Cache-Control: private, max-age=600' );
	header( 'X-Robots-Tag: noindex' );
	echo $text; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, der Browser setzt alles als Text ein
	exit;
}, 20 );
