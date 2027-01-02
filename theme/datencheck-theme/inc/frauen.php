<?php
/**
 * Seite „Die Frauen“ (/frauen/): Gladbachs Frauenmannschaft seit 2003, Saison für Saison als Treppe durch vier Ligen, die beiden Jahre in der Bundesliga, der Stand zur Winterpause und alle Spiele zum Aufklappen.
 * Zahlen in daten/frauen.json, was die Spalten heißen, steht dort unter „hinweis“. Nach der Saison eine Zeile an „spielzeiten“ hängen, die Spiele unter „spiele“ und „pokal“ eintragen und „jetzt“ erneuern.
 */
defined( 'ABSPATH' ) || exit;

/** Die Ligen von oben nach unten: voller Name, kurzer Name mit weicher Trennstelle. */
const DCT_FRAUEN_LIGEN = array(
	1 => array( 'Bundesliga', "Bundes\u{ad}liga" ),
	2 => array( '2. Bundesliga', '2. Liga' ),
	3 => array( 'Regionalliga West', "Regional\u{ad}liga" ),
	4 => array( 'Niederrheinliga', "Nieder\u{ad}rhein\u{ad}liga" ),
);

/** Spielzeiten, deren Ergebnisse aus den Spielberichten auf borussia.de stammen. */
const DCT_FRAUEN_BERICHTE = array( 2021, 2022 );

/** Die Datei mit allen Zahlen. */
function dct_frauen_daten() {
	static $d = null;
	if ( null === $d ) {
		$d = json_decode( (string) file_get_contents( get_theme_file_path( 'daten/frauen.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- eigene Datei im Theme
		$d = is_array( $d ) ? $d : array();
	}
	return $d;
}

/** Alle Spielzeiten, jede mit Ligastufe, Platz, Bilanz und der Richtung danach: 1 Aufstieg, -1 Abstieg, 0 geblieben. */
function dct_frauen_spielzeiten() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus  = array();
	$alle = dct_frauen_daten()['spielzeiten'] ?? array();
	foreach ( $alle as $i => $z ) {
		$danach        = $alle[ $i + 1 ][1] ?? 2; // Nach der letzten fertigen Saison geht es in der zweiten Liga weiter.
		$aus[ $z[0] ] = array(
			'liga'  => $z[1],
			'name'  => $z[2],
			'platz' => $z[3],
			's'     => $z[4],
			'u'     => $z[5],
			'n'     => $z[6],
			'tore'  => array( $z[7], $z[8] ),
			'p'     => $z[9],
			'pokal' => $z[10],
			'dann'  => $z[1] <=> $danach,
		);
	}
	return $aus;
}

/** Die Treppe: jede Saison ein Kästchen in der Reihe ihrer Liga. Ab 75rem waagerecht, darunter senkrecht. */
function dct_frauen_treppe() {
	$z    = dct_frauen_spielzeiten();
	$html = '<div class="frauen__treppe" style="--anzahl:' . ( count( $z ) + 1 ) . '"><p class="frauen__ligen" aria-hidden="true">';
	foreach ( DCT_FRAUEN_LIGEN as $l => $namen ) {
		$html .= '<span style="--l:' . $l . '">' . esc_html( $namen[1] ) . '</span>';
	}
	$html .= '</p><ol>';
	$i     = 0;
	foreach ( $z as $jahr => $s ) {
		$wort  = array( 1 => ', Aufstieg', -1 => ', Abstieg', 0 => '' )[ $s['dann'] ];
		$html .= '<li style="--i:' . ( ++$i ) . ';--l:' . (int) $s['liga'] . '"' . ( $s['dann'] ? ' class="' . ( $s['dann'] > 0 ? 'ist-auf' : 'ist-ab' ) . '"' : '' ) . '><small>' . dct_frauen_kurz( $jahr ) . '</small><b><span class="screen-reader-text">' . esc_html( $s['name'] . ', Platz ' ) . '</span>' . (int) $s['platz'] . '<span class="screen-reader-text">' . esc_html( $wort ) . '</span></b></li>';
	}
	$jetzt = dct_frauen_daten()['jetzt'] ?? null;
	if ( $jetzt ) {
		$html .= '<li style="--i:' . ( ++$i ) . ';--l:2" class="ist-offen"><small>' . dct_frauen_kurz( $jetzt['jahr'] ) . '</small><b><span class="screen-reader-text">2. Bundesliga, ' . ( dct_frauen_pause() ? 'zur Winterpause' : 'bisher' ) . ' Platz </span>' . dct_frauen_platz( $jetzt['tabelle'] ) . '</b></li>';
	}
	return $html . '</ol></div>';
}

/** Gladbachs Platz in einer Tabelle. */
function dct_frauen_platz( $tabelle ) {
	return (int) array_search( 'Gladbach', array_column( $tabelle, 0 ), true ) + 1;
}

/** „16/17“, die zweite Zahl lässt sich ausblenden. */
function dct_frauen_kurz( $jahr ) {
	return sprintf( '%02d<span>/%02d</span>', $jahr % 100, ( $jahr + 1 ) % 100 );
}

/** Ein Ergebnis mit Gladbachs Toren vorn, grün, grau oder schwarz. Was noch aussteht, bleibt ein Strich. */
function dct_frauen_ergebnis( $e ) {
	if ( ! $e ) {
		return '<td><b class="ist-offen"><span aria-hidden="true">–</span><span class="screen-reader-text">noch nicht gespielt</span></b></td>';
	}
	return '<td><b class="' . ( $e[0] > $e[1] ? 'ist-s' : ( $e[0] === $e[1] ? 'ist-u' : 'ist-n' ) ) . '">' . (int) $e[0] . ':' . (int) $e[1] . '</b></td>';
}

/** Alle Gegner einer Saison, daneben die Ergebnisse zu Hause und auswärts. */
function dct_frauen_tafel( $spiele, $titel ) {
	$html = '<table class="frauen__tafel"><caption>' . esc_html( $titel ) . '</caption><thead><tr><th scope="col"><span class="screen-reader-text">Gegner</span></th><th scope="col">Zu Hause</th><th scope="col">Auswärts</th></tr></thead><tbody>';
	foreach ( $spiele as $s ) {
		$html .= '<tr><th scope="row">' . esc_html( $s[0] ) . '</th>' . dct_frauen_ergebnis( $s[1] ) . dct_frauen_ergebnis( $s[2] ) . '</tr>';
	}
	return $html . '</tbody></table>';
}

/** Siege, Unentschieden, Niederlagen und Tore aus einer Liste von Spielen. */
function dct_frauen_bilanz( $spiele ) {
	$b = array( 0, 0, 0, 0, 0 );
	foreach ( $spiele as $s ) {
		foreach ( array_filter( array( $s[1], $s[2] ) ) as $e ) {
			++$b[ $e[0] > $e[1] ? 0 : ( $e[0] === $e[1] ? 1 : 2 ) ];
			$b[3] += $e[0];
			$b[4] += $e[1];
		}
	}
	return $b;
}

/** Jedes Tor ein Punkt, die eigenen grün zuerst. */
function dct_frauen_punkte( $tore ) {
	return '<p class="frauen__punkte" aria-hidden="true">' . str_repeat( '<i></i>', $tore[0] ) . str_repeat( '<i class="ist-n"></i>', $tore[1] ) . '</p>';
}

/** Große Tage. Jeder Eintrag: wann, große Zahl, was sie zählt, Überschrift, Text, Quelle, Foto aus dem Lager (falls es da ist). */
function dct_frauen_tage() {
	$dfb = fn( $pfad, $name = 'DFB' ) => array( $name, 'https://www.dfb.de/news/' . $pfad );
	return array(
		array( '2020/21', '11', 'Tore', 'Torschützenkönigin und abgestiegen', 'Sarah Abu Sabbah schießt elf Tore, so viele wie sonst niemand in der Staffel Nord. Die ganze Mannschaft kommt auf 22. Gladbach wird trotzdem nur Sechster und muss gegen Hoffenheims zweite Mannschaft um die Liga spielen. 0:1, 1:2, abgestiegen.', array( array( 'Wikipedia', 'https://de.wikipedia.org/wiki/2._Frauen-Bundesliga_2020/21' ) ), 'frauen-abu-sabbah' ),
		array( '11. Juni 2023', '9.000', 'Zuschauer', 'Eigentlich eine Flanke', 'Vor 9.000 Zuschauern hatten Gladbachs Frauen noch nie gespielt. Im Borussia-Park schlägt Emily Tichelkamp gegen Elversberg nach vier Minuten einen Freistoß von der Seitenlinie vors Tor, als Flanke gedacht, und der Ball ist drin. 2:1. Eine Woche später gewinnt Gladbach in Göttelborn 3:1 und ist zurück in der zweiten Liga. Drei der fünf Tore schießt Sarah Schmitz. Sie ist Polizistin und hatte wegen der Schichten schon einmal aufgehört.', array( $dfb( 'detail/aufstiegsspiele-hsv-auf-kurs-gladbach-knapp-vorne-252353/', 'DFB zum Spiel' ), $dfb( 'detail/gladbach-aufstiegsheldin-schmitz-mit-fussball-fast-abgeschlossen-252675/', 'DFB über Sarah Schmitz' ) ), 'frauen-schmitz' ),
		array( '25. Mai 2024', '80.+1', 'Minute', 'Mit dem schwächeren Fuß zum Titel', 'Die B-Juniorinnen stehen im Endspiel um die deutsche Meisterschaft. Gegen Hoffenheim steht es 0:0, die Nachspielzeit läuft, und alle rechnen mit der Verlängerung. Da schießt Mia Giesen, 15 Jahre alt, aus 20 Metern. Sie habe es „einfach mal mit meinem schwächeren linken Fuß probiert“, sagt sie danach.', array( $dfb( 'detail/last-minute-sieg-gladbach-feiert-erste-meisterschaft-261731/', 'DFB zum Endspiel' ), $dfb( 'detail/siegtorschuetzin-giesen-darauf-haben-wir-die-gesamte-saison-hingearbeitet-261748', 'DFB im Gespräch mit Mia Giesen' ) ), 'frauen-giesen' ),
		array( '8. September 2024', '18', 'Elfmeter', 'Elfmeter bis zum Umfallen', 'Im Pokal kommt Bundesligist Köln ins Grenzlandstadion. Nach der Verlängerung steht es 1:1, nach 18 Elfmetern 8:7. Den letzten hält Jil Frehse, 20 Jahre alt. Am nächsten Morgen hat sie ihren ersten richtigen Arbeitstag bei der Polizei. Gladbach schlägt auch noch Essen und kommt bis ins Viertelfinale.', array( $dfb( 'detail/gladbachs-elfmeterheldin-frehse-am-ende-ist-es-ein-nervenspiel-264246', 'DFB über Jil Frehse' ), $dfb( 'bremen-wolfsburg-und-moenchengladbach-erreichen-viertelfinale', 'DFB zum Achtelfinale' ) ), 'frauen-frehse' ),
		array( '27. September 2026', '74.', 'Minute', 'Eine halbe Stunde vorn gegen Bayern', 'Wieder Pokal, diesmal im Borussia-Park, 6.608 Zuschauer. Mia Giesen, inzwischen in der ersten Mannschaft, köpft an die Latte, und mit der letzten Aktion vor der Pause trifft Luca Graf. Bis zur 74. Minute führt der Zweitligist gegen den FC Bayern. Dann kommen zwei Ecken, beide macht Vanessa Gilles rein, 1:2.', array( array( 'FC Bayern', 'https://fcbayern.com/frauen/de/news/spielberichte/2026/09/spielbericht-borussia-moenchengladbach-fc-bayern-frauen' ) ), 'frauen-bayern-2026' ),
	);
}

/**
 * Spielerinnen, von denen es ein freies Foto gibt: Kürzel im Fotolager => Bildausschnitt.
 */
function dct_frauen_gesichter() {
	return array_intersect_key(
		array(
			'frauen-tiffany-cameron-2018'        => '50% 30%',
			'frauen-madeline-gier-2018'          => '55% 30%',
			'frauen-christina-bellinghoven-2011' => '50% 12%',
			'frauen-vanessa-fuerst-2017'         => '50% 22%',
			'frauen-madita-giehl-2014'           => '42% 30%',
			'frauen-yvonne-zielinski-2018'       => '52% 30%',
		),
		dct_lager()
	);
}

/** Was man zu einer Saison wissen muss. Belege: die Saisonartikel der Wikipedia, für 2013/14 die Spielberichte bei soccerdonna.de, für 2021/22 die auf borussia.de. */
function dct_frauen_hinweise() {
	return array(
		2012 => 'Gegen Essen II stand es am Ende 2:2. Gewertet wurde das Spiel später als 2:0 für Gladbach.',
		2013 => 'Zwei Ergebnisse stehen bei der Wikipedia anders, das 4:0 in Bocholt und das 3:2 bei Bochum II. Nur mit unseren geht die Tabelle auf.',
		2014 => 'Ungeschlagen Meister. In der Tabelle stehen 99:8 Tore, die Spiele ergeben aber 99:9. Wo das eine Gegentor zu viel steht, wissen wir noch nicht.',
		2019 => 'Wegen Corona war nach 16 Spielen Schluss. Zehn Spiele fanden nicht mehr statt.',
		2020 => 'Cloppenburg war pleite und zog seine Mannschaft im Oktober zurück. Deshalb sind es nur 16 Spiele.',
		2021 => 'Das 100. Tor der Saison fiel am letzten Spieltag, beim 6:0 in Moers. Zum Aufstieg reichte es trotzdem nicht.',
		2022 => 'Berghofen zog seine Mannschaft mitten in der Saison zurück. Deshalb sind es nur 24 Spiele.',
	);
}

/** Woher die Ergebnisse stammen, meist aus den Saisonartikeln der Wikipedia: Name => Adresse. */
function dct_frauen_quellen( $jahr, $name ) {
	$wiki = fn( $artikel, $wo = 'de' ) => "https://$wo.wikipedia.org/wiki/" . str_replace( '%2F', '/', rawurlencode( str_replace( ' ', '_', $artikel ) ) );
	$zeit = dct_zeit_name( $jahr );
	$aus  = array();
	if ( in_array( $jahr, DCT_FRAUEN_BERICHTE, true ) ) { // Diese Artikel nennen nur die Tabelle.
		$aus['Spielberichte auf borussia.de'] = 'https://www.borussia.de/news';
		$aus[ "Tabelle bei Wikipedia, $zeit" ] = $wiki( "Fußball-Regionalliga $zeit (Frauen)" );
	} elseif ( in_array( $jahr, array( 2019, 2020 ), true ) ) { // Die deutschen Artikel nennen für diese Jahre nur die Tabelle.
		$aus[ "Wikipedia, $zeit (englisch)" ] = $wiki( $jahr . '–' . ( $jahr - 1999 ) . ' 2. Frauen-Bundesliga', 'en' );
	} elseif ( isset( dct_frauen_daten()['spiele'][ $jahr ] ) ) {
		$aus[ "Wikipedia, $zeit" ] = $wiki( str_starts_with( $name, '2.' ) ? "2. Frauen-Bundesliga $zeit" : 'Fußball-' . strtok( $name, ' ' ) . " $zeit (Frauen)" );
	}
	if ( 2013 === $jahr ) {
		$aus['Soccerdonna'] = 'https://www.soccerdonna.de/de/vfl-bochum-ii-borussia-moenchengladbach/index/spielbericht_30904.html';
	}
	if ( isset( dct_frauen_daten()['pokal'][ $jahr ] ) ) {
		$aus['zum Pokal'] = $wiki( "DFB-Pokal $zeit (Frauen)" );
	}
	if ( isset( dct_frauen_daten()['niederrhein'][ $jahr ] ) && ! in_array( $jahr, DCT_FRAUEN_BERICHTE, true ) ) {
		$aus['zum Niederrheinpokal'] = $wiki( 'Fußball-Niederrheinpokal (Frauen)' );
	}
	$erste = (string) array_key_first( $aus );
	return str_starts_with( $erste, 'zum ' ) ? array( "Wikipedia $erste" => $aus[ $erste ] ) + array_slice( $aus, 1 ) : $aus;
}

/** „9:0 gegen Neckarhausen (auswärts)“, bei Bedarf mit Zusatz. Kennen wir nur das Elfmeterschießen, steht es vorn. */
function dct_frauen_nennen( $gegner, $heim, $e, $zusatz = '' ) {
	if ( ! $e ) {
		return $zusatz . ' gegen ' . $gegner;
	}
	return $e[0] . ':' . $e[1] . ' gegen ' . $gegner . ( $heim ? '' : ' (auswärts)' ) . ( $zusatz ? ', ' . $zusatz : '' );
}

/** Eine Saison zum Aufklappen: die Ligaspiele, dazu der Pokal und die Spiele um Aufstieg oder Klassenerhalt. */
function dct_frauen_saison( $jahr, $z ) {
	$d    = dct_frauen_daten();
	$mehr = array();
	foreach ( $d['pokal'][ $jahr ] ?? array() as $p ) {
		$mehr[ 'DFB-Pokal, ' . $p[0] ] = dct_frauen_nennen( $p[1], $p[2], $p[3], $p[4] ?? '' );
	}
	foreach ( $d['niederrhein'][ $jahr ] ?? array() as $p ) {
		$mehr[ 'Niederrheinpokal, ' . $p[0] ] = dct_frauen_nennen( $p[1], $p[2], $p[3], $p[4] );
	}
	if ( isset( $d['danach'][ $jahr ] ) ) {
		list( $wort, $gegner, $heim, $weg ) = $d['danach'][ $jahr ];
		$mehr[ $wort ]                      = implode( ':', $heim ) . ' und auswärts ' . implode( ':', $weg ) . ' gegen ' . $gegner;
	}
	$z['liga'] = $z['name'];
	$z['dann'] = array( 1 => 'auf', -1 => 'ab' )[ $z['dann'] ] ?? '';
	return dct_saison_klappe( $jahr, $z, $d['spiele'][ $jahr ] ?? array(), dct_frauen_hinweise()[ $jahr ] ?? '', dct_frauen_quellen( $jahr, $z['name'] ), $mehr, 'Die einzelnen Ligaspiele dieser Saison haben wir noch nicht gefunden, nur die Tabelle.' );
}

/** Link, der eine fast fertige Mail mit alten Ergebnissen öffnet. */
function dct_frauen_mail() {
	return 'mailto:' . dct_sammel_adresse() . '?subject=' . rawurlencode( 'Alte Ergebnisse der Frauen' ) . '&body=' . rawurlencode( "Hallo,\r\n\r\nich habe Ergebnisse, die euch noch fehlen.\r\n\r\nSaison:\r\nSpiele und Ergebnisse:\r\nWoher ich sie habe:\r\n\r\nViele Grüße\r\n" );
}

/** Steht in den Daten, wann es nach der Winterpause weitergeht, zählt die Tabelle als Stand zur Winterpause: 1 vor diesem Tag, 2 danach, sonst 0. */
function dct_frauen_pause() {
	$weiter = dct_frauen_daten()['jetzt']['weiter'] ?? '';
	return $weiter ? ( wp_date( 'Y-m-d' ) < $weiter ? 1 : 2 ) : 0;
}

/** Kleine Treppe für die Kachel im Archiv und auf der Startseite. */
function dct_frauen_silhouette() {
	$html = '<svg class="frauen__klein" viewBox="0 0 240 120" aria-hidden="true" focusable="false">';
	$i    = 0;
	foreach ( dct_frauen_spielzeiten() as $s ) {
		$html .= '<rect x="' . round( 5 + 10 * $i++, 1 ) . '" y="' . ( 6 + 28 * ( $s['liga'] - 1 ) ) . '" width="8" height="24"' . ( $s['dann'] > 0 ? ' class="ist-auf"' : '' ) . '/>';
	}
	return $html . '</svg>';
}
