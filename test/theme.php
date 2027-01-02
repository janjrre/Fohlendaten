<?php
// Prüft, was das Theme ausrechnet: Grenzen, frühere Spielzeiten, Spielstand. Aufruf: php test/theme.php <ordner der Testwebsite>
$_SERVER['HTTP_HOST'] = '127.0.0.1:8099';
$_SERVER['SERVER_NAME'] = '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';
require rtrim( $argv[1], '/' ) . '/wp-load.php';
$fehler = 0;
$pruefe = function ( $text, $ist, $soll ) use ( &$fehler ) {
	$gut = $ist === $soll;
	echo ( $gut ? 'ok     ' : 'FEHLER ' ) . $text . ( $gut ? '' : ': ' . wp_json_encode( $ist, JSON_UNESCAPED_UNICODE ) . ' statt ' . wp_json_encode( $soll, JSON_UNESCAPED_UNICODE ) ) . "\n";
	$fehler += $gut ? 0 : 1;
};
$g = dct_grenzen();
$pruefe( '31 Spielzeiten von 1995/96 bis 2025/26', array( count( $g ), array_key_first( $g ), array_key_last( $g ) ), array( 31, 1995, 2025 ) );
$pruefe( 'Grenzen 2010/11', $g[2010], array( 38, 36, 34 ) );
$pruefe( 'So oft reichen 34 bis 40 Punkte direkt', array_map( fn( $p ) => count( array_filter( $g, fn( $z ) => $p > $z[0] ) ), range( 34, 40 ) ), array( 9, 13, 15, 20, 24, 29, 29 ) );
$pruefe( 'So oft reichen 32 bis 38 Punkte seit 2016/17 mindestens für Platz 16', array_map( fn( $p ) => count( array_filter( $g, fn( $z, $j ) => $j > 2015 && $p > $z[1], ARRAY_FILTER_USE_BOTH ) ), range( 32, 38 ) ), array( 4, 4, 9, 9, 9, 9, 10 ) );
$pruefe( '38 Punkte reichen in drei von vier Jahren', dct_ziel( $g ), array( 38, 24 ) );
$pruefe( 'Mainz 2020/21 holt aus 20 Spielen 33 Punkte', array( strlen( dct_endspurt( 2020, 81, 20 ) ), array_sum( array_map( fn( $z ) => array( 'S' => 3, 'U' => 1, 'N' => 0 )[ $z ], str_split( dct_endspurt( 2020, 81, 20 ) ) ) ) ), array( 20, 33 ) );
$pruefe( 'Höchstens 6 Punkte nach 14 Spielen', array_map( fn( $z ) => $z[0] . ' ' . $z[1], dct_aehnliche( 14, 6 ) ), array( 'Mainz 2020', 'Kiel 2024', 'Bochum 2024', 'Hertha 2009', 'Köln 2017', 'Fürth 2021', 'Schalke 2020' ) );
$pruefe( 'Gladbach in 58 Spielzeiten', count( dct_gladbach_zeiten( 2026 ) ), 58 );
$pruefe( 'Umgerechnet auf drei Punkte: 1969/70 und 1991/92', array( array_slice( dct_gladbach_zeiten( 2026 )[1969][0], 13, 1 ), end( dct_gladbach_zeiten( 2026 )[1969][0] ), count( dct_gladbach_zeiten( 2026 )[1991][0] ) ), array( array( 30 ), 74, 38 ) );
$abweichung = array();
foreach ( dct_zeiten()['zeiten'] as $z ) {
	foreach ( $z['vereine'] as $v ) {
		if ( DCT_VEREIN === $v[0] && end( $v[1] ) !== end( dct_gladbach_zeiten( 2026 )[ $z['jahr'] ][0] ) ) {
			$abweichung[] = $z['jahr'];
		}
	}
}
$pruefe( 'Beide Datensätze kommen auf dieselben Punkte', $abweichung, array() );
$pruefe( 'Gladbach 2014/15', array( end( dct_gladbach_zeiten( 2026 )[2014][0] ), dct_gladbach_zeiten( 2026 )[2014][1] ), array( 66, 3 ) );
// Das Archiv: Jede Spielzeit muss sich aus den einzelnen Spielen genau so ergeben, wie sie in der Tabelle steht.
$archiv = dct_archiv();
$summen = array();
foreach ( $archiv['spiele'] as $z ) {
	$tag  = abs( $z[0] );
	$jahr = intdiv( $tag, 10000 ) - ( $tag % 10000 < 701 ? 1 : 0 );
	$w    = $summen[ $jahr ] ?? array( 0, 0, 0, 0, 0 );
	++$w[ $z[3] <=> $z[4] ? ( $z[3] > $z[4] ? 0 : 2 ) : 1 ];
	$w[3] += $z[3];
	$w[4] += $z[4];
	$summen[ $jahr ] = $w;
}
$pruefe( '61 Spielzeiten, 2078 Ligaspiele', dct_archiv_umfang(), array( 1965, 61, 2078 ) );
$pruefe( 'Siege, Remis, Niederlagen und Tore stimmen in jeder Spielzeit', array_map( fn( $z ) => array_slice( $z, 3, 5 ), array_column( $archiv['zeiten'], null, 0 ) ), $summen );
$pruefe( 'Meister wurde Gladbach nur auf Platz 1', array_values( array_map( fn( $z ) => $z['jahr'], array_filter( dct_profil_zeiten(), fn( $z ) => 1 === $z['platz'] && 1 === $z['liga'] ) ) ), array( 1969, 1970, 1974, 1975, 1976 ) );
$pruefe( 'Jeder Spieltag steht fest', count( array_filter( $archiv['spiele'], fn( $s ) => $s[0] < 0 ) ), 0 );
$pruefe( 'Der Platz nach dem letzten Spiel ist der Platz am Saisonende', array_keys( array_filter( array_column( $archiv['zeiten'], 2, 0 ), fn( $platz, $jahr ) => ! in_array( $platz, array_slice( end( $archiv['stand'][ $jahr ] ), 1 ), true ), ARRAY_FILTER_USE_BOTH ) ), array() );
$bilanz = fn( $l ) => count( array_filter( $l, fn( $s ) => $s['tore'] > $s['gegen'] ) ) . ' von ' . count( $l );
$bis    = fn( $v ) => array_filter( dct_duell_liste( $v ), fn( $s ) => $s['datum'] < strtotime( '2026-07-01' ) );
$pruefe( 'Gegen Bayern seit 1965', $bilanz( $bis( 'Bayern' ) ), '28 von 116' );
$pruefe( 'Gegen Bayern seit 2008/09', $bilanz( array_filter( $bis( 'Bayern' ), fn( $s ) => $s['datum'] > strtotime( '2008-07-01' ) ) ), '10 von 36' );
$pruefe( 'Vereinsnamen', array_map( 'dct_archiv_verein', array( 'Bayern München', '1. FC Köln', 'Fortuna Köln', 'Union', '1. FC Union Berlin', 'Hamburger SV', 'RB Leipzig', 'VfB Leipzig', 'Borussia Dortmund', 'Real Madrid', '' ) ), array( 'Bayern', 'Köln', 'Fortuna Köln', 'Union Berlin', 'Union Berlin', 'HSV', 'Leipzig', 'VfB Leipzig', 'Dortmund', '', '' ) );
$tag = dct_tag_spiele( 1, 7, 2027 );
$pruefe( 'Am 7. Januar steht das 11:0 vorn', array( dct_archiv_satz( $tag[0] ), gmdate( 'Y', $tag[0]['datum'] ) ), array( '11:0 zu Hause gegen Schalke', '1967' ) );
$pruefe( 'Torschützen im Satz', dct_archiv_tore( 'Heynckes 1, 12 E; Kulik 90, 94' ), 'Heynckes (1., 12. per Elfmeter), Kulik (90., 90.+4)' );

// Serien, ohne die laufende Saison
$fertig = array_map( 'dct_archiv_spiel', $archiv['spiele'] );
$serie  = function ( $gilt, $liste = null ) use ( $fertig ) {
	$l = dct_serie( $liste ?? $fertig, $gilt );
	return count( $l ) . ', ' . dct_zeitspanne( $l[0]['datum'], end( $l )['datum'] );
};
$pruefe( 'Zwölf Siege in Folge 1987', $serie( fn( $s ) => $s['tore'] > $s['gegen'] ), '12, April bis August 1987' );
$pruefe( '15 Spiele ohne Sieg 2025', $serie( fn( $s ) => $s['tore'] <= $s['gegen'] ), '15, April bis Oktober 2025' );
$pruefe( '29 Heimspiele ohne Niederlage', $serie( fn( $s ) => $s['tore'] >= $s['gegen'], array_filter( $fertig, fn( $s ) => $s['heim'] ) ), '29, März 1983 bis November 1984' );
$pruefe( 'Ergebnisfeld zählt jedes Spiel einmal', array_sum( array_map( 'intval', preg_match_all( '/>(\d+)<\/button>/', dct_ergebnisfeld( $fertig ), $m ) ? $m[1] : array() ) ), 2078 );

// Alle Spielzeiten: Tabelle, Spiele und Profil müssen dasselbe sagen.
$schief = array();
$rang   = array();
foreach ( $archiv['zeiten'] as $z ) {
	$zeit = dct_spielzeit( $z[0] );
	$wir  = array_search( 'Gladbach', array_column( $zeit['tabelle'], 0 ), true );
	$t    = $zeit['tabelle'][ $wir ];
	$aus  = array( count( array_filter( $zeit['spiele'], fn( $s ) => $s['tore'] > $s['gegen'] ) ), array_sum( array_column( $zeit['spiele'], 'tore' ) ), array_sum( array_column( $zeit['spiele'], 'gegen' ) ) );
	$rang[ $z[0] ] = dct_spielzeit_rang( $zeit );
	if ( $wir + 1 !== $zeit['platz'] || end( $zeit['plaetze'] ) !== $zeit['platz'] || $aus !== array( $t[1], $t[4], $t[5] ) || array( $zeit['s'], $zeit['tore'], $zeit['gegen'], $zeit['punkte'] ) !== array( $t[1], $t[4], $t[5], $t[6] ) || count( $zeit['spiele'] ) !== 2 * $zeit['vereine'] - 2 || ! dct_spielzeit_kurventitel( $zeit ) ) {
		$schief[] = $z[0];
	}
}
$pruefe( 'Alle 61 Spielzeiten: Tabelle, Spiele und Verlauf passen zusammen', array( count( $rang ), $schief ), array( 61, array() ) );
$pruefe( 'Fünfmal Meister', array_keys( array_filter( $rang, fn( $r ) => str_contains( $r, 'Deutscher Meister' ) ) ), array( 1969, 1970, 1974, 1975, 1976 ) );
$pruefe( 'Abstiege und Aufstiege', array( array_keys( array_filter( $rang, fn( $r ) => str_contains( $r, 'Abstieg' ) ) ), array_keys( array_filter( $rang, fn( $r ) => str_contains( $r, 'Aufstieg' ) ) ) ), array( array( 1998, 2006 ), array( 2000, 2007 ) ) );
$pruefe( 'Rang in Worten', array( $rang[1974], $rang[1998], $rang[2007] ), array( 'Deutscher Meister und UEFA-Cup-Sieger', "Platz\u{a0}18 und Abstieg", 'Zweitligameister und Aufstieg' ) );
$pruefe( 'Überschriften über der Kurve', array( dct_spielzeit_kurventitel( dct_spielzeit( 1970 ) ), dct_spielzeit_kurventitel( dct_spielzeit( 1976 ) ) ), array( 'Am letzten Spieltag zurück an die Spitze', 'Nach 25 von 34 Spielen Erster' ) );
$pruefe(
	'Überschriften über der Kurve: so genau wie möglich',
	array_map( fn( $j ) => dct_spielzeit_kurventitel( dct_spielzeit( $j ) ), array( 1966, 1971, 1995, 2010, 2015, 2024 ) ),
	array( 'Am letzten Spieltag von Platz 11 auf Platz 8', 'Seit dem 12. Spiel immer Dritter', 'Seit dem 9. Spiel immer unter den ersten vier', 'Nach 30 Spielen Letzter, am Ende gerettet', 'Nach 5 Spielen Letzter, am Ende Vierter', 'Nach 27 Spielen Fünfter, am Ende Zehnter' )
);
$pruefe( 'Der 30. Juni gehört zur alten Spielzeit, der 1. Juli zur neuen', array( dct_spielzeit_von( 19950630 ), dct_spielzeit_von( 19950701 ) ), array( 1994, 1995 ) );

// Jedes Spiel: Was der Text behauptet, muss im Archiv stehen.
$alle  = dct_trainer_spiele();
$jahre = dct_feld_jahre();
$jahr  = fn( $j ) => array_values( array_filter( $alle, fn( $s ) => $s['saison'] === $j ) );
$pruefe( 'Jedes Spiel steht in genau einer Zeile', array( array_sum( array_map( 'array_sum', $jahre ) ), array_keys( $jahre ) === array_keys( dct_feld_zeilen() ), substr_count( dct_feld_svg(), 'h8.6' ) ), array( count( dct_alle_spiele() ), true, count( dct_alle_spiele() ) ) );
$pruefe( 'Zeile 1991/92 hat 38 Kästchen, alle anderen abgeschlossenen 34', array_keys( array_filter( $jahre, fn( $b ) => 34 !== array_sum( $b ) ) ), array_values( array_unique( array_merge( array( 1991 ), 34 === array_sum( end( $jahre ) ) ? array() : array( array_key_last( $jahre ) ) ) ) ) );
$pruefe( 'Zeilen mit den meisten und wenigsten Siegen', array( array_keys( array_column( $jahre, 0 ), max( array_column( $jahre, 0 ) ), true ), $jahre[1998][0], min( array_column( array_slice( $jahre, 0, 61 ), 0 ) ) ), array( array( 4 ), 4, 4 ) );
$letztes = $jahr( 1977 )[33];
$pruefe( '12:0 ist das letzte Kästchen 1977/78', array( $letztes['tore'], $letztes['gegen'], wp_date( 'Ymd', $letztes['datum'] ) ), array( 12, 0, '19780429' ) );
$favre = array_filter( $jahr( 2010 ), fn( $s ) => (int) wp_date( 'Ymd', $s['datum'] ) >= 20110214 );
$pruefe( 'Vor Favre 16 Punkte aus 22 Spielen, danach sechs Siege aus zwölf', array( array_sum( array_column( array_slice( $jahr( 2010 ), 0, 22 ), 'punkte' ) ), count( $favre ), dct_feld_bilanz( $favre )[0], dct_spielzeit( 2010 )['plaetze'][21], dct_spielzeit( 2011 )['platz'] ), array( 16, 12, 6, 18, 4 ) );
$lang = fn( $liga ) => count( dct_serie( array_filter( $alle, fn( $s ) => $s['liga'] === $liga ), fn( $s ) => $s['tore'] >= $s['gegen'] ) );
$pruefe( 'In der Bundesliga nie so lange ungeschlagen wie in der zweiten Liga', array( $lang( 2 ), $lang( 1 ) < $lang( 2 ) ), array( 19, true ) );
$ort = array_map( fn( $h ) => dct_feld_bilanz( array_filter( $alle, fn( $s ) => $s['heim'] === $h ) )[2], array( true, false ) );
$pruefe( 'Auswärts mehr als doppelt so oft verloren', $ort[1] > 2 * $ort[0], true );
$pruefe( 'Alle Schritte sind da', array_map( fn( $s ) => $s[0], array_slice( dct_feld_schritte(), 0, 9 ) ), array( 'Hier geht es los', 'Acht Jahre, fünf Titel', 'Das letzte Kästchen der Zeile', 'Zwölf Siege am Stück', 'Zwei Abstiege', 'Die längste Serie, eine Liga tiefer', 'Erst Letzter, dann Vierter', 'Zu Hause und auswärts', 'Einmal aufräumen' ) );

// Alle Trainer: Siege, Remis und Niederlagen wie beim DFB und in der Wikipedia. Jedes Spiel hat genau einen Trainer.
$zeit = array();
foreach ( dct_trainer_amtszeiten() as $a ) {
	$zeit[ $a['nr'] ] = $a;
}
$pruefe( 'Alle Spiele sind auf die Trainer verteilt', array_sum( array_map( fn( $a ) => count( $a['spiele'] ), $zeit ) ), count( dct_alle_spiele() ) );
$pruefe( 'Bilanzen bis 2023', array_map( fn( $n ) => implode( '-', $zeit[ $n ]['bilanz'] ), array( 0, 1, 2, 3, 4, 7, 8, 9, 10, 13, 14, 16, 17, 18, 19, 21, 22, 23, 26, 27, 28 ) ), array( '169-85-86', '65-39-32', '123-67-82', '29-24-32', '19-22-20', '61-31-49', '12-10-12', '2-4-5', '4-3-10', '6-5-6', '11-11-16', '4-6-8', '11-15-13', '4-4-11', '21-16-19', '7-6-13', '14-13-29', '70-38-45', '33-15-20', '12-9-13', '11-10-13' ) );
$pruefe( 'Wechseltage', array_map( fn( $t ) => dct_trainer_liste()[ dct_trainer_am( $t ) ][1], array( 19891118, 19891125, 19910928, 19911005, 19990830, 19990911, 20041030, 20081017, 20161220, 20170121, 20250914, 20250921, 20260912, 20260919 ) ), array( 'Werner', 'vom Bruch', 'Krauss', 'Gelsdorf', 'Bonhof', 'Meyer', 'Köppel', 'Ziege', 'Schubert', 'Hecking', 'Seoane', 'Polanski', 'Polanski', 'Lichte' ) );
$pruefe( 'Erfolge', array( $zeit[0]['erfolge'], $zeit[12]['erfolge'], $zeit[19]['erfolge'] ), array( array( 'Meister 1970, 1971 und 1975', 'Pokalsieger 1973', 'UEFA-Cup-Sieger 1975' ), array( 'Aufstieg 2001' ), array( 'Abstieg 2007', 'Aufstieg 2008' ) ) );
$pruefe( 'Zweite Liga zählt nicht im Schnitt', array( round( $zeit[19]['schnitt'], 2 ), $zeit[19]['zweite'], $zeit[20]['schnitt'] ), array( .59, 34, null ) );
$w = dct_trainer_wechsel();
$pruefe( 'Trainerwechsel mit und ohne', array( count( array_filter( $w['liste'], fn( $x ) => $x['trainer'][2] < 20260701 ) ), round( $w['davor'], 2 ) < round( $w['danach'], 2 ), abs( $w['danach'] - $w['ohne'] ) < .15 ), array( 16, true, true ) );
$pruefe( 'Punkte je Spiel vor und nach dem Wechsel und ohne', array_map( fn( $k, $soll ) => abs( $w[ $k ] - $soll ) < .03 ? $soll : $w[ $k ], array( 'davor', 'danach', 'ohne', 'mit_spaeter' ), array( .59, 1.38, 1.35, 1.28 ) ), array( .59, 1.38, 1.35, 1.28 ) );
$pruefe( 'Trainer einer Spielzeit', array_map( fn( $j ) => wp_strip_all_tags( dct_trainer_satz( $j ) ), array( 1970, 2008 ) ), array( 'Trainer war Hennes Weisweiler.', 'Trainer waren Jos Luhukay, für ein Spiel Christian Ziege und ab Oktober Hans Meyer.' ) );

// Gladbach gegen alle: jedes Spiel gehört zu genau einem Gegner, alle Adressen sind verschieden.
$d_alle = array_map( fn( $l ) => array_filter( $l, fn( $s ) => wp_date( 'Ymd', $s['datum'] ) < 20260701 ), dct_duell_vereine() );
$pruefe( 'Alle Spiele sind auf die Gegner verteilt', array( array_sum( array_map( 'count', dct_duell_vereine() ) ), count( array_unique( array_map( 'dct_duell_kurz', array_map( 'strval', array_keys( $d_alle ) ) ) ) ) ), array( count( dct_alle_spiele() ), count( $d_alle ) ) );
$pruefe( 'Bilanzen bis 2026', array_map( fn( $n ) => implode( '-', array_slice( dct_bilanz( $d_alle[ $n ] ), 0, 3 ) ), array( 'Bayern', 'Köln', 'HSV', 'Wuppertal' ) ), array( '28-31-57', '54-22-28', '34-28-40', '6-0-0' ) );
$pruefe( 'Kurze Adressen', array_map( 'dct_duell_kurz', array( '1860 München', 'Fürth', 'St. Pauli', 'Blau-Weiß 90 Berlin' ) ), array( '1860-muenchen', 'fuerth', 'st-pauli', 'blau-weiss-90-berlin' ) );
$pruefe( 'Auffällig gegen Köln', array_map( fn( $a ) => $a[0] . ' ' . $a[1], dct_duell_auffaellig( array_values( $d_alle['Köln'] ) ) ), array( '5:1 Höchster Sieg', '0:4 Höchste Niederlage', '3:1 Letzter Sieg zu Hause', '3:1 Letzter Sieg auswärts', '10 Duelle ohne Niederlage', '4 Duelle ohne Sieg' ) );
$d_titel = array_map( 'dct_duell_suchtitel', array_map( 'strval', array_keys( dct_duell_vereine() ) ) );
$pruefe( 'Suchtitel der Duelle: höchstens 62 Zeichen, keiner doppelt', array( array_values( array_filter( $d_titel, fn( $x ) => mb_strlen( $x ) > 62 ) ), count( array_unique( $d_titel ) ) ), array( array(), count( $d_titel ) ) );
$pruefe( 'Suchtitel bei langem und kurzem Namen', array( dct_duell_suchtitel( 'Blau-Weiß 90 Berlin' ), dct_duell_suchtitel( 'Kaiserslautern' ), dct_duell_suchtitel( 'Bayern' ) ), array( 'Gladbach gegen Blau-Weiß 90 Berlin: Bilanz seit 1986', 'Gladbach gegen Kaiserslautern: Bilanz und Duelle seit 1965', 'Gladbach gegen Bayern: Bilanz und alle Duelle seit 1965' ) );
$r_texte = apply_filters( 'dcw_seo_rubriken', array( 'gegner' => array( 'titel' => 'Bleibt' ) ) );
$pruefe( 'Beschreibungen der Rubriken: 120 bis 155 Zeichen, die Titel aus dem Plugin bleiben', array( array_keys( array_filter( $r_texte, fn( $x ) => mb_strlen( $x['beschreibung'] ) < 120 || mb_strlen( $x['beschreibung'] ) > 155 || ! str_contains( $x['beschreibung'], 'Borussia Mönchengladbach' ) ) ), $r_texte['gegner']['titel'] ), array( array(), 'Bleibt' ) );

// Deine Elf
$k_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Kaderprobe', 'post_content' => "<p>Tor: 1 Anton Ast</p><p>Abwehr: 5 Jan-Uwe Łąka (CB, RM), 14 Bo Ü. Dorn (LB)<br>Sturm: 9 Čaj</p><p>Ein Satz ohne Spieler.</p><p>Stand: 3. Januar 2027</p><p>Quelle: FotMob</p>" ) );
$k    = dct_kader( $k_id );
wp_delete_post( $k_id, true );
$pruefe( 'Kader aus dem Text der Seite', array( array_map( fn( $l ) => array_map( fn( $p ) => $p['nr'] . ' ' . $p['kurz'] . ' ' . implode( '/', $p['pos'] ), $l ), $k['gruppen'] ), $k['stand'], $k['quelle'] ), array( array( 'Tor' => array( '1 Ast GK' ), 'Abwehr' => array( '5 Łąka CB/RM', '14 Dorn LB' ), 'Sturm' => array( '9 Čaj ' ) ), '3. Januar 2027', 'FotMob' ) );
$ab = fn( $nr, $name, $teil, $pos ) => compact( 'nr', 'name', 'teil', 'pos' );
$k2 = dct_elf_abgleich( $k, array( $ab( 1, 'Anton Ast', 'Torwart', 'Torwart' ), $ab( 5, 'Jan Uwe Łąka', 'Abwehr', 'Linksverteidiger' ), $ab( 14, 'Zeno Zimt', 'Mittelfeld', 'Zentrales Mittelfeld' ), $ab( 39, 'Ian de Neu', 'Sturm', 'Offensive Außenbahn' ) ) );
$pruefe( 'Kader: Namen und Zugänge von den Spielerseiten, Positionen von der Seite', array_map( fn( $l ) => array_map( fn( $p ) => $p['nr'] . ' ' . $p['name'] . ' ' . implode( '/', $p['pos'] ), $l ), $k2['gruppen'] ), array( 'Tor' => array( '1 Anton Ast GK' ), 'Abwehr' => array( '5 Jan Uwe Łąka CB/RM' ), 'Mittelfeld' => array( '14 Zeno Zimt CM' ), 'Sturm' => array( '39 Ian de Neu LW/RW' ) ) );
$pruefe( 'Jede Formation hat elf bekannte Plätze und stimmt mit ihrem Namen überein', array_filter( dct_formationen(), fn( $f, $n ) => count( $f ) !== 11 || array_sum( explode( '-', $n ) ) !== 10 || 'TW' !== $f[0][0] || array_diff( array_column( $f, 0 ), array_keys( dct_elf_plaetze() ) ), ARRAY_FILTER_USE_BOTH ), array() );

// Suche: Seiten zum Nachschlagen stehen über den Beiträgen.
$treffer = fn( $q ) => array_map( fn( $t ) => $t[0] . ' ' . $t[1], array_values( array_filter( dct_suche_treffer( $q ), fn( $t ) => ! in_array( $t[0], array( 'Begriff', 'Seite', 'Spielzettel' ), true ) ) ) );
if ( dct_duelle_seite() && dct_spielzeiten_seite() && dct_trainer_seite() ) {
	$pruefe( 'Suche nach Gegnern', array_map( $treffer, array( 'Köln', '1. FC Köln', 'bvb', 'Union Berlin', 'hertha', 'Bayern München', 'Fortuna Köln', 'ulm', 'xyz', '%' ) ), array( array( 'Gegner Gladbach gegen Köln' ), array( 'Gegner Gladbach gegen Köln' ), array( 'Gegner Gladbach gegen Dortmund' ), array( 'Gegner Gladbach gegen Union Berlin' ), array( 'Gegner Gladbach gegen Hertha' ), array( 'Gegner Gladbach gegen Bayern' ), array( 'Gegner Gladbach gegen Fortuna Köln' ), array( 'Gegner Gladbach gegen Ulm' ), array(), array() ) );
	$pruefe( 'Suche nach Spielzeiten', array_map( $treffer, array( '1970/71', '70/71', '1971', '2011', '1955', '12:0', '1970/75' ) ), array( array( 'Spielzeit 1970/71' ), array( 'Spielzeit 1970/71' ), array( 'Spielzeit 1970/71', 'Spielzeit 1971/72' ), array( 'Spielzeit 2010/11', 'Spielzeit 2011/12' ), array( 'Spielzeit 1954/55', 'Spielzeit 1955/56' ), array( 'Ergebnis Jedes 12:0' ), array() ) );
	$pruefe( 'Suche nach Tabelle, Spielplan und Ergebnissen', array_map( fn( $w ) => ( dct_suche_treffer( $w )[0] ?? array( '', '' ) )[0] . ' ' . preg_replace( '/^Gladbach gegen .*|.* gegen Gladbach$/', 'Paarung', ( dct_suche_treffer( $w )[0] ?? array( '', '' ) )[1] ), array( 'Tabelle', 'spielplan', 'nächstes Spiel', 'Ergebnisse', 'wann spielt Gladbach' ) ), array( 'Saison Tabelle', 'Nächstes Spiel Paarung', 'Nächstes Spiel Paarung', 'Saison Ergebnisse', 'Nächstes Spiel Paarung' ) );
	$pruefe( 'Suche nach Trainern', array_map( $treffer, array( 'favre', 'Hans Meyer', 'meier', 'weisw' ) ), array( array( 'Trainer Lucien Favre' ), array( 'Trainer Hans Meyer' ), array( 'Gladbacher Norbert Meier', 'Gladbacher Bernd Meier', 'Trainer Norbert Meier', 'Schiedsrichter Urs Meier', 'Torschütze Meier trifft, 1:1 gegen Uerdingen', 'Torschütze Meier trifft, 1:1 bei Wattenscheid', 'Torschütze Meier trifft 2015 für Frankfurt', 'Gegenspieler Norbert Meier' ), array( 'Trainer Hennes Weisweiler' ) ) );
	$pruefe( 'Suche nach alten Spielen', array_map( fn( $q ) => array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Spielzettel' === $t[0] ), 1 ), array( 'Bayern 2021', 'Köln 2010/11', 'Schalke 4:1' ) ), dct_zufall_url() ? array( array( 'Gladbach gegen Bayern 5:0', 'Gladbach gegen Bayern 1:1', 'Bayern gegen Gladbach 6:0', 'Gladbach gegen Bayern 3:2' ), array( 'Gladbach gegen Köln 5:1', 'Köln gegen Gladbach 0:4' ), array( 'Gladbach gegen Schalke 4:1', 'Gladbach gegen Schalke 4:1', 'Gladbach gegen Schalke 4:1', 'Schalke gegen Gladbach 4:1' ) ) : array( array(), array(), array() ) );
}

$pruefe( 'Meintest du', array_map( 'dct_suche_meintest', array( 'Dortmud', 'Weisweiller', 'Schlake', 'Dortmund', 'xyzxyz', 'Tickets' ) ), array( 'Dortmund', 'Weisweiler', 'Schalke', '', '', '' ) );
$erste = fn( $q ) => implode( ' ', array_slice( dct_suche_treffer( $q )[0] ?? array( '', '' ), 0, 2 ) );
if ( dct_seite_url( 'gladbacher' ) ) {
	$oben = fn( $q, $n = 1 ) => implode( ', ', array_slice( array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Gladbacher' === $t[0] ), 1 ), 0, $n ) );
	$pruefe( 'Suche: Der genaue Nachname steht vorn, auch zusammengesetzt oder nur das letzte Wort', array_map( $oben, array( 'ter Stegen', 'Stegen', 'Del Haye', 'Callsen-Bracker', 'Schulz-Winge', 'Hannes', 'Heinz', 'Bradley', 'Mori', 'Camargo' ) ), array( 'Marc-André ter Stegen', 'Marc-André ter Stegen', 'Karl Del’Haye', 'Jan-Ingwer Callsen-Bracker', 'Stephan Schulz-Winge', 'Wilfried Hannes', 'Marek Heinz', 'Michael Bradley', 'Damian Mori', 'Igor de Camargo' ) );
	$schuss = fn( $q ) => array_values( array_map( fn( $t ) => $t[1] . ', ' . preg_replace( '/^.* /', '', $t[2] ), array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Torschütze' === $t[0] ) ) );
	$pruefe( 'Suche: Mit Vornamen zählen nur die eigenen Tore, auch bei zwei Schulz oder zwei Nielsen', array( $schuss( 'Volker Danner' ), $schuss( 'Günter Jansen' ), $schuss( 'Dirk Wolf' ), $schuss( 'Marvin Schulz' ), $schuss( 'Nico Schulz' ), $schuss( 'Friedhelm Frontzeck' ), array_unique( array_map( fn( $t ) => substr( $t, -4 ), $schuss( 'Carsten Nielsen' ) ) ), $schuss( 'Norbert Meier' )[2] ?? '' ), array( array(), array(), array(), array(), array( 'Schulz trifft, 2:1 bei Mainz, 2017' ), array(), array( '1981' ), 'Meier trifft 1985 für Bremen, 1985' ) );
	$pruefe( 'Suche: Zu „Peter Meyer“ gehört Trainer Hans Meyer nicht, zu „Michael Frontzeck“ der Trainer Frontzeck schon, „Delhaye“ findet Del’Haye', array_map( fn( $q ) => array_slice( $treffer( $q ), 0, 2 ), array( 'Peter Meyer', 'Bernd Meier', 'Michael Frontzeck', 'Delhaye' ) ), array( array( 'Gladbacher Peter Meyer', 'Torschütze Meyer trifft, 5:2 bei Köln' ), array( 'Gladbacher Bernd Meier' ), array( 'Gladbacher Michael Frontzeck', 'Trainer Michael Frontzeck' ), array( 'Gladbacher Karl Del’Haye', 'Torschütze Del’Haye trifft, 3:2 gegen Uerdingen' ) ) );
	$pruefe( 'Suche: „Wolf“ meint erst Hannes und Dirk Wolf, „Peter Nielsen“ nicht auch Carsten, „Bögelund“ Kasper Bøgelund', array( $oben( 'Wolf', 2 ), $oben( 'Peter Nielsen', 3 ), dct_suche_umlaute( 'Bögelund' ), $oben( 'Bøgelund' ) ), array( 'Hannes Wolf, Dirk Wolf', 'Peter Nielsen', 'Bøgelund', 'Kasper Bøgelund' ) );
	$t_vo = dct_vorschlag_zeilen();
	$t_va = array_count_values( array_column( $t_vo, 0 ) );
	$t_amt = dct_seite_url( 'praesidenten-und-manager' ) ? count( array_filter( array_merge( dct_amt_praesidenten(), dct_amt_manager() ), fn( $e ) => ! isset( dct_gladbacher()[ $e['wer'] ] ) ) ) : 0;
	$t_pok = dct_pokal_seite() ? count( array_diff_key( dct_pokal_europa() + dct_pokal_dfb(), dct_duell_vereine() ) ) : 0;
	$pruefe( 'Vorschläge: Jeder Gladbacher, jeder Trainer, jeder Gegner, jede Spielzeit und jede Seite genau einmal', array( $t_va['g'] >= count( dct_gladbacher() ), $t_va['t'] ?? 0, $t_va['v'], $t_va['s'], $t_va['p'], count( $t_vo ) - count( array_unique( array_map( fn( $z ) => $z[0] . $z[3], $t_vo ) ) ) ), array( true, count( dct_bank_alle() ) + $t_amt, count( dct_duell_vereine() ) + $t_pok, count( dct_spielzeit_jahre() ) + ( dct_seite_url( 'saison' ) ? 1 : 0 ), count( array_filter( array_column( array_merge( dct_werkzeuge(), dct_suche_fest() ), 'url' ) ) ) + count( dct_begriffe() ), 0 ) );
	$pruefe( 'Suche: Volle Vereinsnamen führen zum Gegner', array_values( array_filter( array_keys( DCT_SUCHE_VEREINE ), fn( $n ) => isset( dct_duell_vereine()[ $n ] ) && array_filter( DCT_SUCHE_VEREINE[ $n ], fn( $v ) => ! array_filter( dct_suche_treffer( $v ), fn( $t ) => $n === ( $t['verein'] ?? '' ) ) ) ) ), array() );
	$pruefe( 'Suche: Zu jedem Gegner steht der volle Name in der Liste', array_values( array_diff( array_map( 'strval', array_keys( array_filter( dct_duell_vereine(), fn( $s ) => min( array_map( 'dct_tag', array_column( $s, 'datum' ) ) ) < dct_saison_beginn() * 10000 + 700 ) ) ), array_keys( DCT_SUCHE_VEREINE ), array( 'Blau-Weiß 90 Berlin', 'Tennis Borussia Berlin', 'VfB Leipzig' ) ) ), array() );
	$pruefe( 'Vorschläge: Jede Adresse liegt auf dieser Website, nirgends steht HTML', array_values( array_filter( $t_vo, fn( $z ) => ! str_starts_with( $z[3], '/' ) || preg_match( '/<|&#|&amp;/', $z[1] . $z[2] ) || '' === $z[1] || '' === $z[2] ) ), array() );
}
$gg = fn( $id, $ab = 20090700 ) => array_map( fn( $g ) => $g[0] . ' ' . $g[1] . ' ' . $g[2], array_values( array_filter( dct_gladbacher()[ $id ]['gg'] ?? array(), fn( $g ) => $g[0] > $ab ) ) );
$pruefe( 'Tore gegen Gladbach stehen auch nach 2009 da: elf von Reus, zwei Vereine bei Hinteregger, Kleindienst vor seiner Zeit', array( count( $gg( 'marco-reus' ) ), $gg( 'marco-reus' )[0] ?? '', $gg( 'martin-hinteregger' ), $gg( 'tim-kleindienst' ), dct_gladbacher_gegen_uns( '20220220', 27, '1:0' )['n'] ?? '' ), array( 11, '20120929 Dortmund 35', array( '20161217 Augsburg 75', '20191027 Frankfurt 79' ), array( '20180505 Freiburg 59' ), 'Marco Reus' ) );
$pruefe( 'Aufstellung: Nummern aus dem Kader nur, wenn jeder dort steht', array( dct_aufstellung_nummern( array( implode( ', ', array_map( 'dct_spieler_nachname', array_slice( $fd_da = array_values( array_filter( dct_spieler_alle(), fn( $s ) => ! dct_spieler_weg( $s ) && $s['nr'] ) ), 0, 2 ) ) ) ) ), dct_aufstellung_nummern( array( 'Netzer', $fd_da ? dct_spieler_nachname( $fd_da[0] ) : '' ) ) ), array( array_column( array_map( fn( $s ) => array( dct_spieler_nachname( $s ), $s['nr'] ), array_slice( $fd_da, 0, 2 ) ), 1, 0 ), array() ) );
if ( dct_zufall_url() ) {
	$tore = fn( $q ) => array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Torschütze' === $t[0] ), 1 );
	$pruefe( 'Suche: Ein Eigentor ist kein Treffer, und Tore gegen Gladbach nennen den Verein', array( $tore( 'Kamps' ), array_unique( preg_replace( '/20\d\d/', 'Jahr', $tore( 'Lewandowski' ) ) ), array_filter( $tore( 'Reus' ), fn( $t ) => str_contains( $t, 'für' ) ) ), array( array(), array( 'Lewandowski trifft Jahr für Bayern' ), array() ) );
	$pruefe( 'Suche: Mit Verein kommen die Tore aus diesen Spielen, egal für wen, und Gerd Müller ist nicht Thomas', array( $tore( 'Stindl Bayern' ), $tore( 'Marco Reus BVB' )[0] ?? '', $tore( 'Thorgan Hazard Dortmund' ), $tore( 'Heynckes Inter' ), $tore( 'Gerd Müller' )[0] ?? '', $tore( 'Thomas Müller' )[0] ?? '' ), array( array( 'Stindl trifft, 3:2 gegen Bayern', 'Stindl trifft, 1:5 gegen Bayern', 'Stindl trifft, 3:0 bei Bayern' ), 'Reus trifft 2022 für Dortmund', array( 'Hazard trifft 2020 für Dortmund' ), array( 'Heynckes trifft, 7:1 gegen Inter Mailand' ), 'Müller trifft 1978 für Bayern', 'Müller trifft 2021 für Bayern' ) );
	$pruefe( 'Suche: Ein fremder Vorname meint keinen Gladbacher, nur die Tore gegen uns, und nie einen Trainer', array( $tore( 'Patrick Wimmer' ), dct_suche_treffer( 'Alexander Meier' )[0][1] ?? '', $tore( 'Karl-Heinz Rummenigge' )[0] ?? '', array_filter( array_column( dct_suche_treffer( 'Alexander Meier' ), 1 ), fn( $n ) => str_contains( $n, 'Norbert' ) ) ), array( array( 'Wimmer trifft 2025 für Wolfsburg' ), 'Alexander Meier', 'Rummenigge trifft 1981 für Bayern', array() ) );
}
$a_wort = array( 'schalke-04', 'werder-bremen', 'eintracht', 'merk', 'Tabelle', 'Gerüchte', 'kontakt', 'stoebern', '1970-71', '1970-72', 'guenter-netzer', 'Köln', 'jansen', 'quatsch', 'xmlrpc.php', 'saison/quatsch', 'gladbach' );
$a_soll = array( dct_duell_url( 'Schalke' ), dct_duell_url( 'Bremen' ), '', dct_pfeife_url( 'markus-merk' ), dct_seite_url( 'saison' ), dct_seite_url( 'transfers' ), dct_seite_url( 'impressum' ), dct_seite_url( 'archiv' ), dct_spielzeit_url( 1970 ), '', dct_gladbacher_url( 'guenter-netzer' ), dct_duell_url( 'Köln' ), '', '', '', '', '' );
$pruefe( 'Adressen aus dem Kopf: /tabelle/, /1970-71/ oder /koeln/ führen ans Ziel, Unsinn und mehrdeutige Namen nicht', array_map( 'dct_suche_adresse', $a_wort ), $a_soll );
$pruefe( 'Suche: Was genau so heißt, steht vorn', array_map( $erste, array( 'live', 'Schal', 'Impressum', 'wer schoss die meisten Tore' ) ), array_map( fn( $s ) => get_page_by_path( $s[0] ) && 'publish' === get_post_status( get_page_by_path( $s[0] ) ) ? 'Seite ' . $s[1] : $erste( $s[2] ), array( array( 'spieltag', 'Spieltag live', 'live' ), array( 'saisonschal', 'Der Saisonschal', 'Schal' ), array( 'impressum', 'Impressum', 'Impressum' ), array( 'torjaeger', 'Gladbachs Torjäger', 'wer schoss die meisten Tore' ) ) ) );
$pruefe( 'Suche: „Nationalspieler“ und „Länderspiele“ meinen zuerst die Seite dazu', dct_seite_url( 'nationalspieler' ) ? array_map( $erste, array( 'Nationalspieler', 'Länderspiele' ) ) : array(), dct_seite_url( 'nationalspieler' ) ? array( 'Seite Nationalspieler', 'Seite Nationalspieler' ) : array() );
$pruefe( 'Suche: ein Tag führt zum Spiel', array_map( $erste, array( '7.1.1967', '7. Januar 1967', '23. juni 1973', '31.2.1999', '7.1.67' ) ), dct_zufall_url() ? array( 'Spielzettel Gladbach gegen Schalke 11:0', 'Spielzettel Gladbach gegen Schalke 11:0', $erste( '23.06.1973' ), 'Spielzeit 1998/99', 'Spielzettel Gladbach gegen Schalke 11:0' ) : array_map( $erste, array( '1967', '1967', '1973', '1999', 'xyz' ) ) );
if ( dct_zufall_url() && dct_duelle_seite() && dct_seite_url( 'pokal' ) ) {
	$zettel = fn( $q ) => array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Spielzettel' === $t[0] ), 1 );
	$pruefe( 'Suche: Pokalspiele zählen mit', array_map( $zettel, array( '5:0 bayern', 'Bochum Relegation', 'Inter 7:1', 'Kastanie' ) ), array( array( 'Gladbach gegen Bayern 5:0', 'Gladbach gegen Bayern 5:0' ), array( 'Bochum gegen Gladbach 1:1', 'Gladbach gegen Bochum 1:0' ), array( 'Gladbach gegen Inter Mailand 7:1' ), array( 'Gladbach gegen Karlsruhe 5:3 n. V.' ) ) );
	$pruefe( 'Suche: ein Monat zeigt seine Spiele', array( $zettel( 'April 1978' ), array_slice( $zettel( 'Pokal 1995' ), -1 ) ), array( array( 'Saarbrücken gegen Gladbach 0:1', 'Gladbach gegen Schalke 2:1', 'Liverpool gegen Gladbach 3:0', 'HSV gegen Gladbach 2:6', 'Gladbach gegen Dortmund 12:0' ), array_slice( $zettel( 'Pokal 1995' ), -1 ) ) );
	$pruefe( 'Suche: „mail“ in Mailand und die rote Karte führen nirgendwohin', array_map( fn( $q ) => array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Seite' === $t[0] ), 1 ), array( 'Inter Mailand', 'Liverpool', 'rote karte', 'platzverweis' ) ), array( array(), array(), array(), array() ) );
}
$pruefe( 'Suche: Umlaute', array_map( 'dct_suche_umlaute', array( 'koeln', '1. FC Koeln', 'bayern muenchen', 'boekelberg', 'Bauer', 'Neuer Trainer', 'Heynckes', '7.1.1967', '31.2.1999', '7.1.67', 'Koln', 'Lothar Matthaus', 'Buechsenwurf', 'günther netzer', 'Stephan Effenberg', 'Peter Nielsen', 'Kohler', '1. FC 04' ) ), array( 'Köln', '1. FC Köln', 'bayern München', 'Bökelberg', 'Bauer', 'Neuer Trainer', 'Heynckes', '7. ' . $GLOBALS['wp_locale']->get_month( 1 ) . ' 1967', '31.2.1999', '7. ' . $GLOBALS['wp_locale']->get_month( 1 ) . ' 1967', 'Köln', 'Lothar Matthäus', 'Büchsenwurf', 'Günter netzer', 'Stefan Effenberg', 'Peter Nielsen', 'Kohler', '1. FC 04' ) );

// Drei Zahlen statt drei Merksätzen
$l_liste = fn( $a, $z ) => str_contains( render_block( array( 'blockName' => 'core/list', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array( "<ul class=\"wp-block-list\"><li><strong>$a</strong> Punkte.</li><li><strong>$z</strong> Tore.</li></ul>" ) ) ), 'zahlen ' );
$pruefe( 'Listen mit großen Zahlen', array( $l_liste( '−9,8', '14.' ), $l_liste( '30 %', '12:0' ), $l_liste( '13', 'Gut.' ), $l_liste( '1234567', '3' ) ), array( true, true, false, false ) );

// Fachbegriffe
$b = dct_begriff( '<strong>Expected Goals (xG)</strong> sind Tore.' );
$pruefe( 'Begriff mit Kürzel', array( $b['id'], $b['worte'] ), array( 'b-xg', array( 'xG', 'Expected Goals' ) ) );
$pruefe( 'Absatz ohne Begriff', dct_begriff( 'Nur <strong>fett</strong>.' ), null );
$pruefe( 'Endungen', array_map( fn( $t ) => preg_match( '/^' . dct_begriff_muster( $t[0] ) . '$/u', $t[1] ), array( array( 'Klärende Aktionen', 'klärenden Aktionen' ), array( 'Großchance', 'Großchancen' ), array( 'xG', 'xGOT' ) ) ), array( 1, 1, 0 ) );
if ( dct_begriffe() ) {
	$wort    = dct_begriffe()[0]['worte'][0];
	$benutzt = array();
	$html    = dct_begriffe_verlinken( "<!-- wp:paragraph -->\n<p><a href=\"#\">$wort</a> und $wort und $wort</p>\n<!-- /wp:paragraph --><!-- wp:heading --><h2>$wort</h2><!-- /wp:heading -->", $benutzt );
	$pruefe( 'Ein Begriff wird einmal verlinkt, nicht in Links und Überschriften', array( substr_count( $html, 'class="begriff"' ), strpos( $html, 'class="begriff"' ) > strpos( $html, '</a> und' ) ), array( 1, true ) );
}
// Rätsel des Tages: Am Starttag Nummer 1, jede Bundesligasaison kommt einmal vor, bevor sich eine wiederholt.
$r_n = count( dct_raetsel_jahre() );
$pruefe( 'Nummer des Rätsels', array_map( fn( $t ) => dct_raetsel_nummer( strtotime( $t ) ), array( '2027-01-05 23:30 Europe/Berlin', '2027-01-06 00:10 Europe/Berlin', '2027-03-28 12:00 Europe/Berlin', '2027-10-31 23:50 Europe/Berlin' ) ), array( 0, 1, 82, 299 ) );
foreach ( array( 0, 1, -1 ) as $r_runde ) {
	$r_folge = array_map( fn( $i ) => dct_raetsel_jahr( $r_runde * $r_n + $i ), range( 1, $r_n ) );
	$pruefe( "Runde $r_runde ohne Wiederholung und ohne zweite Liga", array( count( array_unique( $r_folge ) ), array_intersect( $r_folge, array( 1999, 2000, 2007 ) ) ), array( $r_n, array() ) );
}
$pruefe( 'Hinweise 1977/78', dct_raetsel_hinweise( dct_spielzeit( 1977 ) ), array( array( 'Höchster Sieg', '12:0 gegen Dortmund' ), array( 'Oben und unten', 'Meister Köln, Letzter St. Pauli' ), array( 'Trainer', 'Udo Lattek' ) ) );
$pruefe( 'Hinweise, wenn Gladbach selbst oben oder unten stand', array( dct_raetsel_hinweise( dct_spielzeit( 1970 ) )[1][1], dct_raetsel_hinweise( dct_spielzeit( 2006 ) )[1][1] ), array( 'Zweiter Bayern, Letzter Essen', 'Meister Stuttgart, Vorletzter Aachen' ) );
$pruefe( 'Jedes Rätsel hat drei Hinweise', array_values( array_filter( dct_raetsel_jahre(), fn( $j ) => count( dct_raetsel_hinweise( dct_spielzeit( $j ) ) ) !== 3 ) ), array() );
// Zweites Rätsel: Jeder Torjäger kommt einmal vor, bevor sich einer wiederholt. Er steht zwischen elf anderen, und drei Hinweise helfen.
$leute = count( dct_werwars_leute() );
if ( $leute > 23 ) {
	$tage = array_map( 'dct_werwars', range( 1, $leute ) );
	$pruefe( 'Wer traf so: Jeder kommt einmal vor', count( array_unique( array_column( $tage, 'kurz' ) ) ), $leute );
	$pruefe( 'Wer traf so: Zwölf Namen, der gesuchte ist dabei, drei Hinweise', array_values( array_filter( array_map( fn( $t ) => 12 === count( $t['wahl'] ) && isset( $t['wahl'][ $t['kurz'] ] ) && 3 === count( $t['hinweise'] ) ? '' : $t['kurz'], $tage ) ) ), array() );
	$pruefe( 'Wer traf so: Kein Hinweis nennt den Namen', array_values( array_filter( array_map( fn( $t ) => str_contains( implode( ' ', array_column( $t['hinweise'], 1 ) ), $t['schuetze']['name'] ) ? $t['kurz'] : '', $tage ) ) ), array() );
	$pruefe( 'Wer traf so: Auch am Tag vor dem Start gibt es eins', is_array( dct_werwars( 0 ) ) && is_array( dct_werwars( -400 ) ), true );
}
// Drittes Rätsel: ein Gesicht. Die Fotos liegen im Plugin „Fohlendaten Fotos“, ohne das gibt es keins.
$leute = count( dct_werist_leute() );
$pruefe( 'Wer ist das: Jeder in der Liste hat eine Seite, kein Foto doppelt', array( array_keys( array_diff_key( DCT_WERIST, dct_gladbacher() ) ), count( array_unique( array_column( DCT_WERIST, 0 ) ) ) ), array( array(), count( DCT_WERIST ) ) );
if ( $leute > 23 ) {
	$tage = array_map( 'dct_werist', range( 1, $leute ) );
	$pruefe( 'Wer ist das: Alle Fotos sind da, jeder kommt einmal vor', array( $leute, count( array_unique( array_column( $tage, 'kurz' ) ) ) ), array( count( DCT_WERIST ), $leute ) );
	$pruefe( 'Wer ist das: Zwölf Namen, der gesuchte ist dabei, drei vollständige Hinweise', array_values( array_filter( array_map( fn( $t ) => 12 === count( array_unique( $t['wahl'] ) ) && isset( $t['wahl'][ $t['kurz'] ] ) && preg_match( '/^\d{4} in \S/', $t['hinweise'][1][1] ) && preg_match( '/^\d{4}.*, \d+ Ligaspiele$/u', $t['hinweise'][2][1] ) && '' !== $t['hinweise'][0][1] ? '' : $t['kurz'], $tage ) ) ), array() );
	$pruefe( 'Wer ist das: Weder Beschreibung noch Nachweis noch Hinweis nennt den Namen', array_values( array_filter( array_map( fn( $t ) => false === mb_stripos( $t['foto']['a'] . wp_strip_all_tags( dct_werist_nachweis( $t['foto'] ) ) . implode( ' ', array_column( $t['hinweise'], 1 ) ), dct_gladbacher_nach( $t['wer'] ) ) && str_contains( $t['foto']['a'], 'Der Gesuchte' ) && ! str_contains( dct_werist_nachweis( $t['foto'] ), $t['foto']['q'] ) ? '' : $t['kurz'], $tage ) ) ), array() );
	$pruefe( 'Wer ist das: Auf jedem Foto ist nur einer, und niemand aus dem heutigen Kader', array_values( array_filter( array_map( fn( $t ) => 1 === count( $t['foto']['wer'] ) && end( $t['wer']['z'] )[1] ? '' : $t['kurz'], $tage ) ) ), array() );
	$pruefe( 'Wer ist das: Auch vor dem Start und nach der letzten Nummer gibt es eins', array( dct_werist( 0 )['kurz'], dct_werist( $leute + 1 )['kurz'] ), array( array_key_last( DCT_WERIST ), array_key_first( DCT_WERIST ) ) );
}
$pruefe( 'Auflösung', array( dct_raetsel_satz( dct_spielzeit( 1977 ) ), dct_raetsel_satz( dct_spielzeit( 1969 ) ) ), array( 'Von Platz 11 auf Platz 2.', 'Deutscher Meister. Seit dem 14. Spiel ganz oben.' ) );

$falsch = array();
for ( $t = gmmktime( 12, 0, 0, 1, 1, 2028 ), $i = 0; $i < 366; $i++, $t += DAY_IN_SECONDS ) {
	foreach ( dct_tag_spiele( (int) gmdate( 'n', $t ), (int) gmdate( 'j', $t ), 2028 ) as $s ) {
		$falsch[] = gmdate( 'm-d', $s['datum'] ) === gmdate( 'm-d', $t ) ? '' : gmdate( 'j. F', $t ) . ': ' . gmdate( 'j.n.Y', $s['datum'] );
	}
}
$pruefe( 'Kalenderblatt: An jedem Tag stehen nur Spiele dieses Tages', array( count( $falsch ) > 1000 || ! $falsch, array_values( array_filter( $falsch ) ) ), array( true, array() ) );

$pruefe( 'Zahlwort', array( dct_zahlwort( 7, true ), dct_zahlwort( 12 ), dct_zahlwort( 13 ) ), array( 'Sieben', 'zwölf', '13' ) );

$tor   = fn( $a, $b, $m, $n, $e = false, $o = false ) => array( 'scoreTeam1' => $a, 'scoreTeam2' => $b, 'matchMinute' => $m, 'goalGetterName' => $n, 'isPenalty' => $e, 'isOwnGoal' => $o );
$spiel = array( 'heim' => false, 'gegner' => 'Nordstadt', 'pokal' => false );
$l     = dct_live_lesen( array( 'goals' => array( $tor( 1, 1, 93, '', false, true ), $tor( 1, 0, 12, 'Eins', true ) ), 'matchResults' => array(), 'matchIsFinished' => false ), $spiel );
$pruefe( 'Zwischenstand', array( $l['stand'], $l['fertig'], array_column( $l['tore'], 'wir' ), array_column( $l['tore'], 'minute' ), array_column( $l['tore'], 'name' ) ), array( array( 1, 1 ), false, array( false, true ), array( '12.', '90.+3' ), array( 'Eins (Elfmeter)', '(Eigentor)' ) ) );
$pruefe( 'Ein Tor in einer Zeile', array_map( 'dct_live_tor', $l['tore'] ), array( '1:0 Eins (12., Elfmeter)', '1:1 (90.+3, Eigentor)' ) );
$pause = array( 'resultTypeID' => 1, 'pointsTeam1' => 1, 'pointsTeam2' => 0 );
$pruefe( 'Nachspielzeit der ersten Hälfte', array_map( fn( $m ) => array_column( dct_live_lesen( $m, $spiel )['tore'], 'minute' ), array( array( 'goals' => array( $tor( 1, 0, 47, 'Eins' ) + array( 'isOvertime' => true ) ) ), array( 'goals' => array( $tor( 1, 0, 47, 'Eins' ), $tor( 2, 0, 47, 'Zwei' ) ), 'matchResults' => array( $pause ) ), array( 'goals' => array( $tor( 1, 0, 47, 'Eins' ) ) ) ) ), array( array( '45.+2' ), array( '45.+2', '47.' ), array( '47.' ) ) );
$pruefe( 'Ohne gemeldetes Tor bleibt der Stand leer', dct_live_lesen( array( 'goals' => array() ), $spiel )['stand'], null );
$html = fn( $seit, $geholt ) => wp_strip_all_tags( dct_live_html( $spiel + array( 'zeit' => time() - $seit * 60 ), array( 'stand' => null, 'tore' => array(), 'fertig' => false, 'gefragt' => 1, 'geholt' => $geholt ? time() : 0 ) ) );
$pruefe( 'Ohne gemeldetes Tor steht es bis zur Pause 0:0, danach bleibt es offen', array_map( fn( $t ) => array( (bool) preg_match( '/(?<!\d)0:0(?!\d)/', $t ), str_contains( $t, 'Noch kein Tor' ), str_contains( $t, 'noch nichts gekommen' ) ), array( $html( 20, true ), $html( 100, true ), $html( 20, false ) ) ), array( array( true, true, false ), array( false, true, false ), array( false, false, true ) ) );
$um = fn( $seit, $l ) => dct_live_pause( time() - $seit * 60, $l );
$pruefe( 'Halbzeit nur, solange wirklich Pause ist', array( $um( 40, array( 'pause' => true ) ), $um( 50, array( 'pause' => true ) ), $um( 50, array() ), $um( 56, array() ), $um( 63, array( 'pause' => true ) ), $um( 55, array( 'pause' => true, 'tore' => array( array( 'minute' => '46.' ) ) ) ), $um( 55, array( 'pause' => true, 'tore' => array( array( 'minute' => '45.+2' ) ) ) ) ), array( false, true, false, true, false, false, true ) );
$bild = fn( $seit, $tore, $stand, $dazu = array() ) => preg_match( '/--x:([\d.]+)/', dct_live_lauf( $spiel + array( 'zeit' => time() - $seit * 60 ), $dazu + array( 'stand' => $stand, 'tore' => $tore ) ), $m ) ? (int) round( 93 * $m[1] ) : '';
$eins = array( array( 'minute' => '20.', 'wir' => false ) );
$pruefe( 'Der Verlauf während des Spiels endet beim Stand der Uhr', array( $bild( 30, $eins, array( 1, 0 ) ), $bild( 10, $eins, array( 1, 0 ) ), $bild( 55, $eins, array( 1, 0 ) ), $bild( 87, $eins, array( 1, 0 ) ), $bild( 130, $eins, array( 1, 0 ) ), $bild( 130, $eins, array( 1, 0 ), array( 'fertig' => true ) ) ), array( 30, 20, 45, 70, 90, 93 ) );
$weg = fn( $seit, $stumm ) => array( 'stand' => array( 1, 0 ), 'tore' => $eins, 'fertig' => false, 'gefragt' => time() - 30, 'geholt' => time() - $stumm * 60 );
$pruefe( 'Fällt die Quelle aus, endet das Bild beim letzten Stand', array( $bild( 40, $eins, array( 1, 0 ), $weg( 40, 10 ) ), $bild( 40, $eins, array( 1, 0 ), $weg( 40, 1 ) ), $bild( 100, $eins, array( 1, 0 ), $weg( 100, 70 ) ) ), array( 32, 40, 32 ) );
$wie = fn( $seit, $stumm, $dazu = array(), $pokal = false ) => dct_live_lage( time() - $seit * 60, $dazu + $weg( $seit, $stumm ), $pokal );
$pruefe( '„Läuft gerade“ steht nur da, wenn wir es wissen', array( $wie( 40, 1 ), $wie( 40, 10 ), $wie( 56, 1 ), $wie( 130, 1 ), $wie( 130, 1, array(), true ), $wie( 130, 30, array( 'fertig' => true ) ), $wie( 40, 10, array( 'gefragt' => time() - 590 ) ) ), array( 'Läuft gerade', 'Zuletzt gemeldet', 'Halbzeit', 'Abpfiff noch nicht gemeldet', 'Läuft gerade', 'Abgepfiffen', 'Läuft gerade' ) );
$live = function ( $seit, $da ) {
	add_filter( 'pre_option_dct_spieltag', $als = fn() => $da + array( 'jahr' => 2026, 'tag' => 5, 'spiele' => array() ) );
	$ja = dct_spieltag_laeuft( array( 'nr' => 5, 'spiele' => array( '1-2' => array( 'zeit' => time() - $seit * 60 ) ) ) );
	remove_filter( 'pre_option_dct_spieltag', $als );
	return $ja;
};
$pruefe( '„Live“ in der Kopfzeile nur, solange gespielt wird und Stände kommen', array( $live( -5, array() ), $live( 40, array() ), $live( 40, $weg( 40, 10 ) ), $live( 110, array( 'spiele' => array( '1-2' => array( 'fertig' => true ) ) ) ), $live( 130, array() ), $live( 40, array( 'tag' => 4 ) + $weg( 40, 10 ) ) ), array( false, true, false, false, false, true ) );
$pruefe( 'Kein Bild, wenn ein Tor oder eine Minute fehlt', array( $bild( 30, $eins, array( 2, 0 ) ), $bild( 30, array( array( 'minute' => '', 'wir' => true ) ), array( 1, 0 ) ), $bild( 30, array(), null ) ), array( '', '', '' ) );
$pruefe( 'Nur die Halbzeit ist noch kein Ergebnis', dct_live_lesen( array( 'goals' => array(), 'matchIsFinished' => true, 'matchResults' => array( array( 'resultTypeID' => 1, 'pointsTeam1' => 0, 'pointsTeam2' => 0 ) ) ), $spiel )['fertig'], false );
$e = dct_live_lesen( array( 'goals' => array(), 'matchIsFinished' => true, 'matchResults' => array( array( 'resultTypeID' => 2, 'pointsTeam1' => 0, 'pointsTeam2' => 0 ) ) ), $spiel );
$pruefe( 'Endstand 0:0', array( $e['stand'], $e['fertig'] ), array( array( 0, 0 ), true ) );
$kopf = fn( $seit, $stand, $fertig = false, $heim = true ) => dct_live_titel( array( 'zeit' => time() - $seit * 60, 'heim' => $heim ) + $spiel, array( 'stand' => $stand, 'tore' => array(), 'fertig' => $fertig, 'zeit' => time() - $seit * 60, 'gefragt' => time(), 'geholt' => time() ) );
$pruefe( 'Die Überschrift im laufenden Spiel sagt, wie es steht', array( $kopf( 20, null ), $kopf( 30, array( 0, 1 ) ), $kopf( 30, array( 0, 1 ), false, false ), $kopf( 80, array( 1, 1 ) ), $kopf( 55, null ), $kopf( 55, array( 0, 1 ) ), $kopf( 55, array( 2, 1 ) ), $kopf( 110, array( 2, 1 ), true ), $kopf( 130, array( 2, 1 ) ) ), array( 'Gladbach spielt gerade', 'Gladbach liegt 0:1 zurück', 'Gladbach führt 1:0', 'Es steht 1:1', 'Zur Pause steht es 0:0', 'Zur Pause liegt Gladbach 0:1 zurück', 'Zur Pause führt Gladbach 2:1', 'Gladbach gewinnt 2:1', 'Das Ergebnis fehlt noch' ) );
$pruefe( 'Namen werden sicher ausgegeben', str_contains( dct_live_html( $spiel, dct_live_lesen( array( 'goals' => array( $tor( 1, 0, 3, '<img src=x>A' ) ) ), $spiel ) ), '<img' ), false );
// Pokal und Europa: Ob Gladbach weiterkam, muss sich aus den Ergebnissen genauso ergeben wie aus der nächsten Runde.
$falsch = array();
$runden = 0;
foreach ( dct_pokal_jahre() as $jahr => $wege ) {
	foreach ( $wege as $weg ) {
		foreach ( $weg['schritte'] as $s ) {
			$x = array_values( array_filter( $s['spiele'], fn( $q ) => $q['zaehlt'] ) );
			if ( ! $x || $x[0]['gruppe'] ) {
				continue;
			}
			++$runden;
			$elfer = array_values( array_filter( array_column( $x, 'elfer' ) ) );
			$zwei  = 'dfb' === $weg['art'] && ! in_array( $jahr, array( 1970, 1971, 1972 ), true );
			// Im DFB-Pokal zählt bei einem Wiederholungsspiel nur das zweite.
			$wert  = $zwei ? array( end( $x ) ) : $x;
			$diff  = array_sum( array_column( $wert, 'tore' ) ) - array_sum( array_column( $wert, 'gegen' ) );
			$fort  = array_sum( array_map( fn( $q ) => 1 === $q['heim'] ? -$q['gegen'] : $q['tore'], $x ) );
			$rein  = $elfer ? $elfer[0][0] > $elfer[0][1] : ( $diff ? $diff > 0 : $fort > 0 );
			if ( $rein !== $s['weiter'] ) {
				$falsch[] = $jahr . ' ' . $s['runde'];
			}
		}
	}
}
$pruefe( 'Pokal: In jeder Runde passen Ergebnis und Weiterkommen zusammen', array( $runden, $falsch ), array( 257, array() ) );
$pruefe( 'Pokal: 199 gewertete Spiele im DFB-Pokal, 175 in Europa', array( count( array_filter( dct_pokal(), fn( $s ) => $s['zaehlt'] && 'DFB-Pokal' === $s['wett'] ) ), count( array_filter( dct_pokal(), fn( $s ) => $s['zaehlt'] && 'DFB-Pokal' !== $s['wett'] ) ) ), array( 199, 175 ) );
$pruefe( 'Pokal: Titel wie auf der Seite der Spielzeiten', array_keys( array_filter( dct_pokal_jahre(), fn( $w ) => array_filter( $w, fn( $x ) => $x['titel'] ) ) ), array_values( array_map( fn( $z ) => $z['jahr'], array_filter( dct_profil_zeiten(), fn( $z ) => array_diff( $z['titel'], array( 'Meister' ) ) ) ) ) );
$pruefe( 'Pokal: 17 Elfmeterschießen, fünf gewonnen', array( count( dct_pokal_elfmeter() ), count( array_filter( dct_pokal_elfmeter(), fn( $s ) => $s['elfer'][0] > $s['elfer'][1] ) ) ), array( 17, 5 ) );
$falsch = array();
foreach ( dct_pokal_elfmeter() as $s ) {
	$e = dct_elfer( $s['datum'] );
	$d = new DOMDocument();
	$d->loadHTML( '<?xml encoding="UTF-8">' . dct_elfer_leiter( $e, $s['gegner'] ), LIBXML_NOERROR );
	$stand = $d->getElementsByTagName( 'th' );
	if ( null !== $e['ab'] && implode( ':', $s['elfer'] ) !== $stand->item( $stand->length - 1 )->textContent ) {
		$falsch[] = $s['gegner'];
	}
	if ( substr_count( dct_elfer_punkte( $e ), '<i' ) !== count( $e['s'] ) ) {
		$falsch[] = $s['gegner'] . ', Bälle';
	}
}
$pruefe( 'Elfmeter: 183 Schüsse, die Leiter endet beim Ergebnis', array( dct_elfer_quote(), $falsch ), array( array( 64, 91, 73, 92 ), array() ) );
$pruefe( 'Pokal: jedes Elfmeterschießen, jedes Endspiel seit 1965 und jeder Rekord führt zum Spielzettel', array( count( array_filter( array_map( 'dct_pokal_zettel_url', dct_pokal_elfmeter() ) ) ), count( array_filter( array_map( fn( $e ) => $e[6] ? dct_pokal_zettel_url( $e[6] ) : '', dct_pokal_endspiele() ) ) ), count( array_filter( array_column( dct_pokal_auffaellig(), 3 ) ) ) ), array( 17, 9, 4 ) );
$pruefe( 'Album: Tag aus der Beschreibung', array_map( 'dct_album_tag', array( 'Gladbach läuft am 21. Mai 1970 ein.', 'Die Mannschaft 2026/27 am 14. Oktober 2026', 'Der Park, Herbst 2008.', 'Der Bökelberg 1951 von oben. Der Platz', 'Ohne Jahr' ) ), array( 19700521, 20261014, 20081000, 19510000, 0 ) );
$pruefe( 'Album: Fotos vom Gegner bleiben draußen', array_map( fn( $t ) => (bool) dct_album_passt( $t, array() ), array( 'Kölner Fans am 24. März 1965 in Rotterdam. Später kam Gladbach.', 'Die Nordkurve am 6. April 2013', 'Elfmeter gegen Gladbach am 26. Mai 1963.' ) ), array( false, true, true ) );
// Jedes Foto vom Tag eines Spiels steht auf der Seite dieses Spiels, und nur dort.
$a_soll = $a_ist = array();
foreach ( dct_album() as $f ) {
	$zeit = $f['tag'] % 100 ? strtotime( $f['tag'] . ' 12:00' ) : 0;
	// Ein Stadion, das zufällig an einem Tag fotografiert wurde, an dem Gladbach anderswo spielte, gehört nicht zum Spiel.
	if ( $zeit && $zeit < time() && ( dct_lager()[ $f['id'] ]['wir'] ?? true ) && ( dct_zettel_am( $zeit ) || dct_zettel_am( $zeit, true ) ) ) {
		$a_soll[ $f['tag'] ][] = $f['id'];
	}
}
foreach ( dct_lager() as $k => $f ) {
	$tag  = (int) str_replace( '-', '', $f['tag'] );
	$zeit = $f['wir'] && $tag > 19000000 ? strtotime( $f['tag'] . ' 12:00' ) : 0;
	if ( $zeit && ( dct_zettel_am( $zeit ) || dct_zettel_am( $zeit, true ) ) && ! in_array( $k, $a_soll[ $tag ] ?? array(), true ) && ! str_contains( rawurldecode( implode( ' ', array_map( 'dct_nachweis', array_filter( $a_soll[ $tag ] ?? array(), 'is_int' ) ) ) ), rawurldecode( $f['q'] ) ) ) {
		$a_soll[ $tag ][] = $k;
	}
}
foreach ( array_unique( array_map( 'dct_spielzeit_von', array_keys( $a_soll ) ) ) as $j ) {
	foreach ( dct_zettel( $j ) as $z ) {
		$ids = dct_zettel_fotos( $z );
		if ( $ids ) {
			$a_ist[ (int) wp_date( 'Ymd', $z['zeit'] ) ] = $ids;
		}
	}
}
// Aus dem Lager zeigt eine Seite höchstens zwölf.
foreach ( $a_ist as $tag => $ids ) {
	$a_soll[ $tag ] = count( $a_soll[ $tag ] ?? array() ) > 12 && count( $ids ) > 10 && ! array_diff( $ids, $a_soll[ $tag ] ) ? $ids : ( $a_soll[ $tag ] ?? array() );
}
$sortiert = function ( $l ) {
	ksort( $l );
	return array_map( function ( $x ) {
		sort( $x );
		return $x;
	}, $l );
};
$pruefe( 'Spielseiten: Fotos vom Spieltag stehen beim richtigen Spiel (' . count( $a_soll ) . ')', $sortiert( $a_ist ), $sortiert( $a_soll ) );
// Das Archivbild einer Spielseite: das richtige Stadion auch im Jahr des Umzugs, und nur Spieler, die damals hier waren.
$l_ort = $l_wer = $l_zwei = $l_finale = array();
if ( dct_lager() ) {
	$l_tage = array( '20040207' => 'boekelberg', '20040417' => 'boekelberg', '20041023' => 'borussia-park', '19780114' => 'gruenwalder', '20020818' => 'elsterweg', '20050409' => 'olympia-muenchen', '20090516' => 'duesseldorf', '19840531' => 'wald-alt', '19780429' => 'rheinstadion', '19891007' => 'seppl-herberger' );
	for ( $j = 1965; $j <= dct_spielzeit_von( (int) wp_date( 'Ymd' ) ); $j++ ) {
		foreach ( dct_zettel( $j ) as $z ) {
			$tag = (int) wp_date( 'Ymd', $z['zeit'] );
			$bei = dct_lager_stadien()[ $z['heim'] ? 'Gladbach' : dct_archiv_verein( $z['gegner'] ) ] ?? array();
			$da  = array_filter( $bei, fn( $o ) => ( $o[1] > 9999 ? $tag : intdiv( $tag, 10000 ) ) >= $o[1] && ( $o[2] > 9999 ? $tag : intdiv( $tag, 10000 ) ) <= $o[2] );
			if ( count( $da ) > 1 && ! isset( dct_lager_stadien()['neutral'][ $tag ] ) ) {
				$l_zwei[] = "$tag " . $z['gegner'];
			}
			$w = dct_lager_zum_spiel( $z + array( 'jahr' => $j ) );
			$f = $w ? dct_lager()[ $w[0] ] : null;
			if ( $f && isset( $l_tage[ $tag ] ) && $f['wo'] && 'stadion' === $f['art'] && $f['wo'] !== $l_tage[ $tag ] ) {
				$l_ort[] = "$tag " . $w[0];
			}
			if ( $w && str_contains( $w[1], 'das Finale' ) && ! preg_match( '/^(?:.*[,: ])?Finale/u', (string) $z['runde'] ) ) {
				$l_finale[] = "$tag " . $z['runde'];
			}
			if ( $f && str_starts_with( $w[1], 'So sah' ) ) {
				$fremd = array_filter( $f['wer'], fn( $id ) => ! in_array( $z['jahr'], dct_gladbacher()[ $id ]['j'], true ) );
				if ( 'spiel' !== $f['art'] && count( $f['wer'] ) < 4 || 4 * count( $fremd ) > count( $f['wer'] ) ) {
					$l_wer[] = "$tag " . $w[0] . ' ' . implode( ' ', $fremd );
				}
			}
		}
	}
}
$pruefe( 'Archivbilder: richtiges Stadion am Tag des Spiels, nie zwei zugleich, keine Spieler aus anderen Jahren', array( $l_ort, $l_zwei, $l_wer ), array( array(), array(), array() ) );
$pruefe( 'Archivbilder: Nur ein Finale heißt Finale', $l_finale, array() );
foreach ( array_filter( dct_lager(), fn( $f ) => $f['g2'] ) as $f ) {
	$pruefe( 'Zwei Porträts aus einem Foto: jeder bekommt seins', array_map( fn( $id ) => str_contains( dct_lager_gesicht( $id ), '-2-160.webp' ), array( $f['g'], $f['g2'] ) ), array( false, true ) );
}
// „Geburtstag“: Wer ein Porträt hat, steht auf dem Gesichterbogen, und kein Eintrag zeigt auf eine Stelle daneben.
$t_bogen = dct_gesichter_bogen();
$t_leute = array_merge( ...array_values( dct_gladbacher_geburtsliste() ) );
$pruefe( 'Geburtstag: Gesichterbogen und Liste passen zusammen', $t_bogen ? array( count( array_filter( $t_leute, fn( $e ) => $e[4] >= 0 ) ), count( array_filter( $t_leute, fn( $e ) => $e[4] >= 0 && ( array_flip( $t_bogen['wer'] )[ $e[4] ] ?? '' ) !== basename( $e[1] ) && ! str_starts_with( $e[1], '/spieler/' ) ) ), count( array_filter( dct_gladbacher(), fn( $e ) => 10 === strlen( $e['g'] ) && dct_lager_gesicht( $e['id'] ) && ! isset( $t_bogen['wer'][ $e['id'] ] ) ) ) ) : array( count( array_filter( $t_leute, fn( $e ) => -1 !== $e[4] ) ) ), $t_bogen ? array( count( array_filter( array_keys( $t_bogen['wer'] ), fn( $w ) => ! str_starts_with( $w, 't:' ) ) ), 0, 0 ) : array( 0 ) );
// Pokal und Europapokal stehen auf derselben Seite mit Runde, Besonderheit und Adresse.
$t_pok = array_column( dct_pokal_zeilen(), null, 0 );
$pruefe( 'Geburtstag: Jedes Pokalspiel mit Runde, Ort und Adresse', array( count( dct_pokal_zeilen() ), count( array_filter( dct_pokal_zeilen(), fn( $z ) => '' === $z[7] && abs( $z[0] ) < dct_saison_beginn() * 10000 + 700 ) ), $t_pok[19711020] ?? null, $t_pok[19840531][6] ?? '', $t_pok[19950624] ?? null, $t_pok[20110525][6] ?? '', $t_pok[19750422][0] ?? 0 ), array( count( dct_pokal() ) + 16, dct_zufall_url() ? 0 : count( array_filter( dct_pokal(), fn( $s ) => $s['saison'] < dct_saison_beginn() ) ) + 16, array( 19711020, 1, 'Inter Mailand', 7, 1, '', 'Europapokal der Landesmeister, Achtelfinale, später nicht gewertet', dct_zufall_url() ? '1971-72/europa-gladbach-inter-mailand/' : '' ), 'DFB-Pokal, Finale in Frankfurt, 6:7 im Elfmeterschießen', array( 19950624, 2, 'Wolfsburg', 3, 0, 'Tore: Dahlin, Effenberg, Herrlich', 'DFB-Pokal, Finale in Berlin', dct_zufall_url() ? '1994-95/pokal-gladbach-wolfsburg/' : '' ), 'Relegation, Rückspiel', 19750422 ) );
$pruefe( 'Große Abende: jeder Spieltag mit Überschrift und Adresse', dct_abende_seite() && dct_abende_kapitel( dct_abende_seite()->post_content )[1] ? count( array_filter( dct_abende_tage(), fn( $a ) => '' !== $a[0] && str_contains( $a[1], '#' ) ) ) > 0 : array() === dct_abende_tage(), true );
// Jedes kleine Porträt, das irgendwo neben einem Namen steht, braucht einen Nachweis mit Namen, Lizenz und Quelle.
$l_koepfe = array_map( fn( $k ) => $k[2]['url'], dct_lager_portraets() );
$l_neben  = array();
foreach ( array_merge( array_map( 'dct_lager_gesicht', array_keys( dct_gladbacher() ) ), array_map( fn( $t ) => dct_lager_gesicht_trainer( $t[0], intdiv( $t[2], 10000 ) ), dct_trainer_liste() ) ) as $bild ) {
	$l_neben[] = preg_match( '/src="([^"]+)-160\.webp/', $bild, $m ) && ! in_array( $m[1], $l_koepfe, true ) ? $m[1] : '';
}
$pruefe( 'Kleine Porträts: jedes mit Fotograf, Lizenz und Quelle', array( array_values( array_filter( $l_neben ) ), count( array_filter( dct_lager_portraets(), fn( $k ) => '' === trim( $k[1], ', 0..9' ) || '' === $k[2]['u'] || '' === $k[2]['l'] || '' === $k[2]['q'] ) ) ), array( array(), 0 ) );
// Ein Foto aus dem Lager darf überall stehen, wo sonst eine Nummer aus der Mediathek steht. Ein unbekanntes Kürzel ist kein Foto.
$l_kurz  = array_key_first( dct_lager() );
$l_feld  = '';
$l_setze = function ( $wert, $id, $feld ) use ( &$l_feld ) {
	return 'fd_foto' === $feld || ( 'fd_foto_3' === $feld && $l_feld ) ? array( $l_feld ) : $wert;
};
add_filter( 'get_post_metadata', $l_setze, 10, 3 );
$l_post  = get_posts( array( 'numberposts' => 1 ) )[0];
$l_ist   = array();
foreach ( $l_kurz ? array( "$l_kurz | 40% 30%", "$l_kurz | 4% 40% | unten | 70% 40%", 'gibt-es-nicht' ) : array() as $l_feld ) {
	$l_ist[] = dct_foto( $l_post );
}
$l_feld = $l_kurz;
$l_karte = $l_kurz ? dct_tb_beitrag( $l_post ) : null;
$pruefe( 'Fotolager: Kürzel gelten im Feld „Foto“', array( $l_ist, $l_karte ? str_contains( $l_karte['fuss'], rtrim( dct_lager()[ $l_kurz ]['t'], '.' ) ) : true ), array( $l_kurz ? array( array( $l_kurz, '40% 30%', false, '' ), array( $l_kurz, '4% 40%', true, '70% 40%' ), null ) : array(), true ) );
// Das dritte Foto in einem Datencheck steht vor dem genannten Absatz, ohne einen solchen gar nicht.
$l_drei = array();
foreach ( $l_kurz ? array( "$l_kurz | 60% 12% | Zwei kommt", "$l_kurz | 60% 12% | Fehlt", $l_kurz ) : array() as $l_feld ) {
	$l_drei[] = preg_replace( '#<figure class="bild .*?<img[^>]*--ausschnitt:60% 12%[^>]*>.*?</figure>#s', '[Foto]', dct_zweites_foto( $l_post, '<h2>A</h2><p>Eins</p><h2>B</h2><p>Zwei kommt</p><h2>C</h2><p>Drei</p>', 'foto_3' ) );
}
$pruefe( 'Datencheck: Das dritte Foto steht nur vor dem genannten Absatz', array_map( fn( $x ) => substr_count( $x, '[Foto]<p>Zwei' ) . substr_count( $x, '<figure' ), $l_drei ), $l_kurz ? array( '10', '00', '00' ) : array() );
remove_filter( 'get_post_metadata', $l_setze, 10 );
// Große Seiten: Zwischenüberschriften sind Überschriften, das Zitat steht nur einmal groß, Nummern im Hinweis lassen sich antippen.
$g_text = array();
foreach ( dct_gladbacher_texte() as $g_id => $g_t ) {
	$g_html = isset( dct_gladbacher()[ $g_id ] ) ? dct_gladbacher_geschichte( $g_id ) : '';
	$g_soll = count( array_filter( (array) ( $g_t['text'] ?? array() ), fn( $x ) => str_starts_with( $x, '### ' ) ) );
	if ( $g_html && ( str_contains( $g_html, '###' ) || substr_count( $g_html, '<h3>' ) !== $g_soll || substr_count( $g_html, 'mann__zitat' ) !== ( empty( $g_t['zitat'] ) ? 0 : 1 ) ) ) {
		$g_text[] = $g_id;
	}
}
$pruefe( 'Geschichten: Zwischenüberschriften und Zitate stehen richtig', $g_text, array() );
$g_lang = str_repeat( 'Wort ', 60 );
$g_kurz = fn( ...$text ) => dct_gladbacher_zitat( array( 'text' => $text, 'zitat' => array( 0, 'So war das.', '' ) ) )[0];
$pruefe( 'Ohne Zwischenüberschriften steht das Zitat vor seinem Absatz, zu nah eine Lücke höher, sonst am Anfang', array( $g_kurz( $g_lang, $g_lang, $g_lang . 'So war das.', $g_lang ), $g_kurz( $g_lang, $g_lang, 'So war das.', $g_lang ), $g_kurz( $g_lang . 'So war das.', $g_lang, $g_lang ) ), array( 2, 1, 0 ) );
$pruefe( 'Zitat: Steht niemand dabei, hat es der Spieler selbst gesagt', str_contains( dct_gladbacher_zitat( array( 'text' => array( $g_lang, $g_lang . 'So war das.' ), 'zitat' => array( 0, 'So war das.', '' ) ), -1, 'Anton Test' )[1], 'Anton Test' ), true );
// Kein Foto steht auf der Startseite zweimal, auch nicht einmal ganz und einmal als Ausschnitt.
$g_kull = implode( ' ', array_map( fn( $p ) => dct_foto( $p ) ? dct_nachweis( dct_foto( $p )[0] ) : '', dct_kull_geschichten() ) );
$pruefe( 'Startseite: Die großen Gesichter zeigen kein Foto aus den Kull-Geschichten', array_filter( dct_gladbacher_heute( 2 ), fn( $k ) => str_contains( $g_kull, str_replace( '_(cropped).jpg', '', basename( dct_lager()[ $k ]['q'] ) ) ) ), array() );
$heute = dct_gladbacher_heute();
$pruefe( 'Alle Gladbacher: oben höchstens vier große Seiten, jede mit einem Foto von ihm allein', count( $heute ) <= 4 && array() === array_filter( $heute, fn( $k, $id ) => array( (string) $id ) !== array_map( 'strval', dct_lager()[ $k ]['wer'] ) || ! dct_gladbacher_gross( $id ), ARRAY_FILTER_USE_BOTH ), true );
$pruefe( 'Hinweiskasten: Nummern und Adressen lassen sich antippen, Jahre und Uhrzeiten nicht', str_replace( "\u{a0}", ' ', dct_gladbacher_hinweis( 'Unter 0800 1110111 oder 116123, im Chat auf telefonseelsorge.de. Seit 2010 von 9 bis 12 Uhr unter 0241 8036777.' ) ), "<aside class=\"mann__hinweis\" aria-label=\"Hinweis\"><p>Unter <a href=\"tel:08001110111\">0800 1110111</a> oder <a href=\"tel:116123\">116123</a>, im Chat auf <a href=\"https://telefonseelsorge.de/\" rel=\"noopener\">telefonseelsorge.de</a>. Seit 2010 von 9 bis 12 Uhr unter <a href=\"tel:02418036777\">0241 8036777</a>.</p></aside>" );
$reihen = fn( $masse, $ziel, $viele ) => array_map( fn( $r ) => $r[1] + 1, dct_album_reihen( $masse, $ziel, $viele ) );
$pruefe( 'Album: Reihen ohne einzelnes Foto am Ende', array( $reihen( array( 1.5, 1.5, 1.5, 1 ), 3.9, 3 ), $reihen( array( 1.5, 1.5, 1.5, 1.5 ), 4.4, 4 ), $reihen( array( 1.5 ), 4.4, 4 ), $reihen( array( 1, 1.5, 1.5, 1.5, 1.5, 1.5, 1.5 ), 3.9, 3 ) ), array( array( 2, 2, 2, 2 ), array( 4, 4, 4, 4 ), array( 1 ), array( 3, 3, 3, 2, 2, 2, 2 ) ) );
$pruefe( 'Album: Jede Reihe füllt die Breite', array_map( fn( $r ) => round( array_sum( array_column( $r, 0 ) ), 2 ), array_chunk( dct_album_reihen( array( 1.5, 1.33, 1.78, 1, 1.5, 1.5 ), 4.4 ), 3 ) ), array( 1.0, 1.0 ) );
$pruefe( 'Album: Titel und Abstiege je Jahrzehnt', array( dct_album_taten( 1970 ), dct_album_taten( 1980 ), dct_album_taten( 1990 ), dct_album_taten( 2000 ) ), array( array( 'Meister 1970, 1971, 1975, 1976 und 1977', 'Pokalsieger 1973', 'UEFA-Cup-Sieger 1975 und 1979' ), array(), array( 'Pokalsieger 1995', 'Abgestiegen 1999' ), array( 'Aufgestiegen 2001 und 2008', 'Abgestiegen 2007' ) ) );
$b_namen = array( 'xg', 'xga', 'xgot', 'grosschance', 'groschance', 'erwartete-punkte', 'zweikampfquote', 'klaerende-aktionen', 'klarende-aktionen', 'pressing', 'dreierkette', 'standards', 'passquote', 'linienbrechende-paesse', 'linienbrechende-passe', 'pro-90-minuten', 'perzentil', 'kleine-stichprobe', 'simulation' );
// Namen in den Beiträgen führen zu ihren Seiten (inc/namen.php).
$n_abs  = fn( $t ) => '<!-- wp:paragraph --><p>' . $t . '</p><!-- /wp:paragraph -->';
$n_wer  = fn( $t ) => preg_match_all( '#<a class="wer" href="[^"]*/([^/"]+)/?">(.*?)</a>#', dct_namen_verlinken( $t ), $n_m ) ? array_map( fn( $a, $b ) => $a . ': ' . $b, $n_m[1], $n_m[2] ) : array();
$n_da   = dct_gladbacher_url( 'guenter-netzer' ) && dct_bank_url( 'Hennes Weisweiler' );
if ( $n_da ) {
	$pruefe( 'Namen: jeder einmal, Spieler und Trainer, auch im Genitiv und mit Spitznamen', $n_wer( $n_abs( "Günter\u{a0}Netzers Tor, Hennes Weisweiler und Günter Netzer." ) . $n_abs( 'Ludwig „Luggi“ Müller kam, Ludwig Müller blieb.' ) ), array( "guenter-netzer: Günter\u{a0}Netzers", 'hennes-weisweiler: Hennes Weisweiler', 'ludwig-mueller: Ludwig „Luggi“ Müller' ) );
	$pruefe( 'Namen: nicht in Links, Überschriften, Merkzetteln und bei den Quellen', $n_wer( '<!-- wp:heading --><h2>Günter Netzer</h2><!-- /wp:heading -->' . $n_abs( '<a href="#a">Günter Netzer</a> und [PRÜFEN: Günter Netzer]' ) . '<!-- wp:heading --><h2>Quellen und Methodik</h2><!-- /wp:heading -->' . $n_abs( 'Günter Netzer im Interview' ) ), array() );
	$pruefe( 'Namen: nur ganze Namen, Gerd Müller und Netzer allein bleiben Text', $n_wer( $n_abs( 'Gerd Müller, Netzer, Jan-Günter Netzer und Raffael Müller' ) ), array() );
	$pruefe( 'Namen: Dante und Raffael heißen nur so', $n_wer( $n_abs( 'Dante verschoss, Raffaels Tor zählte.' ) ), array( 'dante: Dante', 'raffael: Raffaels' ) );
	$n_bank = function ( $text, $immer = false ) {
		$war = array();
		preg_match_all( '#/(trainer|gladbacher)/([a-z-]+)/#', dct_namen_absatz( $text, $war, $immer ), $t );
		return implode( ' ', array_map( fn( $a, $b ) => $a[0] . ':' . $b, $t[1], $t[2] ) );
	};
	$pruefe( 'Namen: „Trainer“ davor führt zur Bank, sonst zum Spieler, im Beitrag über Trainer immer zur Bank', array( $n_bank( 'Trainer Jupp Heynckes' ), $n_bank( 'Jupp Heynckes' ), $n_bank( 'Real-Trainer Jupp Heynckes' ), $n_bank( 'Horst Köppel und Günter Netzer', true ) ), array( 't:jupp-heynckes', 'g:jupp-heynckes', 'g:jupp-heynckes', 't:horst-koeppel g:guenter-netzer' ) );
	$pruefe( 'Namen: Wer beides war, führt als Spieler zur Spielerseite, als Trainer zur Trainerseite', array( dct_namen_url( 'Jupp Heynckes' ) === dct_gladbacher_url( 'jupp-heynckes' ), dct_namen_url( 'Jupp Heynckes', true ) === dct_bank_url( 'Jupp Heynckes' ), dct_namen_url( 'Kalle Del’Haye' ) === dct_gladbacher_url( 'karl-del-haye' ), dct_namen_url( 'Gerd Müller' ) ), array( true, true, true, '' ) );
}
$n_elf = json_decode( (string) file_get_contents( get_template_directory() . '/daten/kull-elf.json' ), true );
// Ein einzelnes Foto zwischen leeren Plätzen sähe aus wie ein Fehler.
$t_ge = array();
foreach ( array( 1966, 1977, 1994, 2011 ) as $t_j ) {
	foreach ( dct_zettel( $t_j ) as $t_z ) {
		$t_b = count( dct_zettel_gesichter( $t_z ) );
		$t_w = count( array_filter( $t_z['lauf'], fn( $t ) => $t[2] === $t_z['heim'] && '' !== $t[3] && 'Eigentor' !== $t[4] && isset( dct_gladbacher_schuetzen()[ dct_torjaeger_wer( dct_zettel_schuetze( $t_z, $t ), $t_j ) ] ) ) );
		if ( $t_b && $t_b !== $t_w ) {
			$t_ge[] = $t_j . ' ' . $t_z['gegner'];
		}
	}
}
$pruefe( 'Spielzettel: Neben den Gladbacher Torschützen steht bei allen ein Bild oder bei keinem', $t_ge, array() );

// Jeder Gegner hat im Kopf seiner Seite ein Stadion, und zwar eins aus der Zeit, in der Gladbach dort spielte.
$t_du = array();
foreach ( dct_lager() ? array_keys( array_filter( dct_duell_vereine(), fn( $s ) => min( array_map( 'dct_tag', array_column( $s, 'datum' ) ) ) < dct_saison_beginn() * 10000 + 700 ) ) : array() as $t_n ) { // Ohne die erfundenen Gegner der Testdaten.
	$t_f = dct_duell_foto( $t_n );
	if ( ! $t_f || ! isset( dct_lager()[ $t_f[0] ] ) || ! dct_lager()[ $t_f[0] ]['wo'] || ! preg_match( '/^Zuletzt war Gladbach (am \d+\. \p{L}+|im \p{L}+) \d{4}(?: im Pokal)? hier und (verlor|gewann|holte ein|spielte) \d+:\d+.*\.$|^Hier spielt .+ zu Hause\.$/u', str_replace( "\u{a0}", ' ', $t_f[1] ) ) ) {
		$t_du[] = $t_n;
	}
}
$pruefe( 'Besonderheiten: Bernd Schmider traf, bevor er kam', (bool) preg_grep( '/^Bevor er kam/', array_map( fn( $b ) => wp_strip_all_tags( $b['text'] ), dct_gladbacher_besonderes( dct_gladbacher()['bernd-schmider'], null, 20 ) ) ), true );
$pruefe( 'Duelle: Jeder Gegner hat ein Foto von seinem Stadion', $t_du, array() );
if ( dct_lager() ) {
	$pruefe( 'Duelle: Unter dem Stadion steht, wann Gladbach zuletzt dort war, auch im Pokal', array_map( fn( $n ) => str_replace( "\u{a0}", ' ', dct_duell_foto( $n )[1] ), array( 'Stuttgarter Kickers', 'Aachen', 'Wattenscheid' ) ), array( 'Zuletzt war Gladbach am 12. November 2000 hier und holte ein 1:1.', 'Zuletzt war Gladbach am 18. August 2012 im Pokal hier und gewann 2:0.', 'Zuletzt war Gladbach am 9. April 1994 hier und verlor 1:3.' ) );
	// Auch die laufende Saison zählt: Kein Besuch darf jünger sein als der, der im Satz steht.
	$t_alt = array();
	foreach ( array_keys( dct_duell_vereine() ) as $t_n ) {
		$t_s = array_filter( dct_duell_vereine()[ $t_n ], fn( $s ) => ! $s['heim'] );
		$t_f = str_replace( "\u{a0}", ' ', dct_duell_foto( $t_n )[1] ?? '' );
		if ( $t_s && preg_match( '/^Zuletzt war Gladbach am (\d+\. \p{L}+ \d{4}) hier/u', $t_f, $t_m ) && str_replace( "\u{a0}", ' ', wp_date( 'j. F Y', max( array_column( $t_s, 'datum' ) ) ) ) !== $t_m[1] ) {
			$t_alt[] = $t_n;
		}
	}
	$pruefe( 'Duelle: Der letzte Besuch zählt auch, wenn er in dieser Saison war', $t_alt, array() );
	$pruefe( 'Duelle: Das Wappen im Mittelkreis passt nicht zu 1860', dct_duell_foto( '1860 München' )[0], 'allianz-2008' );
}
$pruefe( 'Aufstellungen aus der Kull: zu jedem Namen gibt es eine Seite', array_values( array_unique( array_filter( array_merge( ...array_values( array_map( fn( $s ) => array_merge( $s['elf'], array_column( $s['ein'], 0 ), array( $s['trainer'] ) ), $n_elf ) ) ), fn( $n ) => ! isset( dct_namen()[ $n ] ) ) ) ), array() );
$pruefe( 'Begriffe: zu jedem eine heile Zeichnung, zu unbekannten keine', array( array_values( array_filter( $b_namen, fn( $n ) => ! simplexml_load_string( dct_begriff_bild( 'b-' . $n ) ) ) ), dct_begriff_bild( 'b-gibtesnicht' ) ), array( array(), '' ) );
$pruefe( 'Pokal: Endspiele', array_map( fn( $e ) => $e[0] . ( $e[2] ? '+' : '-' ), dct_pokal_endspiele() ), array( '1960+', '1973-', '1973+', '1975+', '1977-', '1979+', '1980-', '1984-', '1992-', '1995+' ) );
$wie = fn( $jahr, $art ) => dct_pokal_ende( dct_pokal_jahre()[ $jahr ][ $art ] ) . ': ' . dct_pokal_letztes( dct_pokal_jahre()[ $jahr ][ $art ] );
$pruefe( 'Pokal: Wie es ausging', array( $wie( 1985, 'europa' ), $wie( 1991, 'dfb' ), $wie( 1994, 'dfb' ), $wie( 2012, 'europa' ), $wie( 2015, 'europa' ), $wie( 1965, 'dfb' ) ), array( 'Aus im Achtelfinale: 5:1 und 0:4 gegen Real Madrid', "Finale verloren: 0:0, 3:4 i.\u{a0}E. gegen Hannover", 'Pokalsieger: 3:0 gegen Wolfsburg', 'Aus im Sechzehntelfinale: 3:3 und 0:2 gegen Lazio Rom', 'Aus in der Gruppenphase: Platz 4', "Aus in der 1. Runde: 0:1 n.\u{a0}V. gegen Neunkirchen" ) );
$pruefe( 'Pokal: Amateure sind ein anderer Gegner', array( dct_pokal_gegner_url( 'Bayern Amateure' ), (bool) dct_pokal_gegner_url( 'Bayern' ), str_contains( dct_pokal_duelle( 'Bayern' ), 'Amateure' ) ), array( '', true, false ) );
$pruefe( 'Kalenderblatt kennt auch Europa', array_map( 'dct_archiv_satz', array_slice( dct_tag_spiele( 11, 27, 2026 ), 0, 2 ) ), array( '5:0 zu Hause gegen Real Saragossa im UEFA-Cup', '5:1 in Düsseldorf gegen Real Madrid im UEFA-Cup' ) );
$pruefe( 'Suche findet Gegner aus Europa', array_map( fn( $q ) => implode( ',', array_column( dct_suche_treffer( $q ), 1 ) ), array( 'Real Madrid', 'Lissabon', 'Elfmeterschießen' ) ), array( 'Gladbach gegen Real Madrid', 'Gladbach gegen Benfica', 'Pokal und Europa,Vom Punkt' ) );
$pruefe( 'Suche findet Gegner aus dem DFB-Pokal nur mit ganzem Namen', array_map( fn( $q ) => implode( ',', array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'DFB-Pokal' === $t[0] ), 1 ) ), array( 'Viersen', 'Bayern', 'Bayern Hof' ) ), array( 'Gladbach gegen Viersen', '', 'Gladbach gegen Bayern Hof' ) );
$pruefe( 'Pokal: 95 Gegner im DFB-Pokal, jedes Spiel steht in einer der beiden Listen', array( count( dct_pokal_dfb() ), array_sum( array_map( 'count', dct_pokal_dfb() ) ), array_sum( array_map( 'count', dct_pokal_europa() ) ) ), array( 95, 200, 176 ) );
// Gegen Elversberg spielt Gladbach erst seit 2026/27 in der Liga. Ohne die Spiele dieser Saison sind es 49, mit ihnen 48.
$pruefe( 'Pokal: Gegen 49 der 95 gab es bis 2026 nie ein Ligaspiel', array( count( dct_pokal_nie_liga() ) + ( isset( dct_duell_vereine()['Elversberg'] ) ? 1 : 0 ), in_array( 'Bayern Amateure', dct_pokal_nie_liga(), true ), in_array( 'Schalke', dct_pokal_nie_liga(), true ) ), array( 49, true, false ) );
// Große Abende: Tore, Ergebnisse und Minuten passen zusammen und stehen so auch in pokal.json
$pokal  = array();
$falsch = array();
$zahl   = 0;
foreach ( dct_pokal() as $s ) {
	$pokal[ wp_date( 'Y-m-d', $s['datum'] ) ] = $s;
}
foreach ( dct_abende() as $a ) {
	foreach ( $a['partien'] as $p ) {
		foreach ( $p['spiele'] as $i => $s ) {
			++$zahl;
			$wir = count( array_filter( array_column( $s['tore'], 1 ) ) );
			$min = array_map( fn( $t ) => array_sum( array_map( 'intval', explode( '+', $t[0] ) ) ), $s['tore'] );
			$auf = $min;
			sort( $auf );
			$q = $pokal[ $s['datum'] ] ?? null;
			if ( array( $wir, count( $s['tore'] ) - $wir ) !== $s['stand'] || $auf !== $min || ( $a['jahr'] > 1960 && ( ! $q || array( $q['tore'], $q['gegen'], $q['lang'] ) !== array( ...$s['stand'], 120 === $s['dauer'] ) || ( $q['elfer'] && $q['elfer'] !== ( $p['elfer'] ?? null ) ) ) ) ) {
				$falsch[] = $s['datum'];
			}
		}
	}
}
$pruefe( 'Große Abende: 22 Abende, 40 Spiele, alle Tore passen zum Ergebnis', array( count( dct_abende() ), $zahl, $falsch ), array( 22, 40, array() ) );
$florenz = array_values( array_filter( dct_abende(), fn( $a ) => 2017 === $a['jahr'] ) )[0];
$pruefe( 'Große Abende: Das Rückspiel beginnt mit dem Stand aus dem Hinspiel', array( array_map( fn( $s ) => array_column( $s, 2 ), dct_abende_stufen( $florenz['partien'][0] ) ), dct_abende_spanne( $florenz['partien'] ) ), array( array( array( 0, -1 ), array( -1, -2, -3, -2, -1, 0, 1 ) ), array( 1, 3 ) ) );
$k = dct_abende_kapitel( '<p>Vorspann</p><h2 class="wp-block-heading">1973: Regen</h2><p>Text</p><h2>1973: Netzer</h2><p>Text</p><h2>1999: Ohne</h2><p>Text</p><section class="dcw-quellen">Quellen</section>' );
$pruefe( 'Große Abende: Der zweite Abend eines Jahres bekommt den zweiten Eintrag', array( $k[0], array_column( $k[1], 'id' ), array_map( fn( $a ) => $a['daten']['name'] ?? '', $k[1] ), $k[2] ), array( '<p>Vorspann</p>', array( 'abend-1973', 'abend-1973-2', 'abend-1999' ), array( 'Liverpool', 'Köln', '' ), '<section class="dcw-quellen">Quellen</section>' ) );
// Spieler: erfundener Kader aus inhalt.php
$leute = dct_spieler_daten()['spieler'];
$pruefe( 'Spieler: 14 im Kader, nach Rückennummer', array( count( $leute ), array_slice( array_column( $leute, 'nr' ), 0, 4 ), array_map( 'count', dct_spieler_teile() ) ), array( 14, array( 1, 2, 3, 4 ), array( 'Torwart' => 3, 'Abwehr' => 4, 'Mittelfeld' => 4, 'Sturm' => 3 ) ) );
$liga = array_keys( array_filter( dct_spieler_daten()['spiele'], fn( $g ) => ! $g[5] ) );
$pruefe( 'Spieler: Minuten, Tore und Einsätze ergeben sich aus den Ligaspielen, ohne den Pokal', array_keys( array_filter( $leute, function ( $s ) use ( $liga ) {
	$da = array_filter( array_intersect_key( $s['spiele'], array_flip( $liga ) ), fn( $e ) => ! empty( $e[0] ) );
	return array( count( $da ), array_sum( array_column( $da, 0 ) ), array_sum( array_column( $da, 2 ) ), array_sum( array_column( $da, 3 ) ) ) !== array( $s['sp'], $s['min'], $s['t'], $s['v'] );
} ) ), array() );
$pruefe( 'Spieler: Die Liste der Tore und Vorlagen hat so viele Einträge wie gezählt', array_keys( array_filter( $leute, fn( $s ) => array_map( 'count', dct_spieler_treffer( $s ) ) !== array_filter( array( 'Tore' => array_sum( array_column( array_filter( $s['spiele'] ), 2 ) ), 'Vorlagen' => array_sum( array_column( array_filter( $s['spiele'] ), 3 ) ) ) ) ) ), array() );
$alle = array_filter( dct_spieler_daten()['spiele'], fn( $g ) => ! $g[5] );
$pruefe( 'Spieler: Mit und ohne ergeben zusammen alle Minuten und Tore der Liga', array_unique( array_map( fn( $s ) => array_map( 'array_sum', array_map( null, ...dct_spieler_mit( $s ) ) ), array_filter( $leute, fn( $s ) => $s['min'] >= 90 ) ), SORT_REGULAR ), array( 'anton-ast' => array( 90 * count( $alle ), array_sum( array_column( $alle, 3 ) ), array_sum( array_column( $alle, 4 ) ) ) ) );
$pruefe( 'Spieler: unter 90 Minuten kein Mit und Ohne', array( dct_spieler_mit( $leute['maximilian-langenhorst-beispielmann'] ), dct_spieler_mit( array( 'auf' => array() ) + $leute['dirk-dorn'] ) ), array( array(), array() ) );
$tag = array( '2026-10-23', 'Nordstadt', 0, 3, 2, 0, array( array( 38, 1, 1, 'a', 'b', '' ), array( 66, 3, 1, 'b', 'a', '' ), array( 80, 3, 2, '', '', '' ) ) );
$pruefe( 'Spieler: ein Einsatz als Satz', array_map( fn( $e ) => dct_spieler_einsatz( $e, $tag, 'a' ), array( null, array( 0 ), array( 90, null, 0, 0, 0, 0, 0 ), array( 1, null, 0, 0, 0, 90, 0 ), array( 70, null, 1, 1, 0, 0, 70 ), array( 45, null, 0, 0, 0, 46, 0 ), array( 45, null, 0, 0, 0, 0, 46 ), array( 30, null, 0, 0, 0, 46, 76 ), array( 90, null, 0, 0, 0, 0, 92 ), array( 52, null, 0, 0, 1, 0, 52 ), array( 90, 7.14, 2, 0 ), array( 1, 6, 0, 1 ) ) ), array( 'nicht im Kader', 'auf der Bank', '90 Minuten', 'ab der 90. Minute', 'bis zur 70. Minute, Tor zum 1:1, Vorlage zum 3:1', 'ab der Pause', 'bis zur Pause', 'von der Pause bis zur 76. Minute', 'bis zur Nachspielzeit', 'Platzverweis in der 52. Minute', '90 Minuten, Note 7,1, zwei Tore', '1 Minute, Note 6,0, Vorlage zum 3:1' ) );
$pruefe( 'Spieler: Welches Spiel zuerst dasteht', array_map( fn( $x ) => dct_spieler_erstes( array( 'spiele' => $x ) ), array( array( array( 90, null, 0, 1 ), array( 90, null, 1, 0 ), null, array( 9, null, 0, 0 ), array( 0 ) ), array( array( 90, null, 0, 0 ), array( 5, null, 0, 0 ), array( 0 ) ), array( array( 90, 6.1, 1, 0 ), array( 90, 7.0, 0, 0 ), array( 90, 7.0, 2, 0 ) ), array( null, array( 0 ) ) ) ), array( 1, 1, 1, null ) );
$pruefe( 'Spieler: Wer zurückgekommen ist, ist „wieder“ da', array_map( 'dct_spieler_seit', array( array( 'seit' => '2024', 'vereine' => array( '1. FC Mönchengladbach' ) ), array( 'seit' => '2026', 'vereine' => array( 'Borussia Mönchengladbach', 'Ajax Amsterdam' ) ), array( 'seit' => '', 'vereine' => array() ) ) ), array( 'seit 2024', 'seit 2026 wieder', '' ) );
$pruefe( 'Spieler: Adressen', array( dct_spieler_url( 'dirk-dorn' ), dct_spieler_url( 'gibt-es-nicht' ), dct_spieler_vergleich_url( 'dirk-dorn', 'finn-farn' ) ), array( home_url( '/spieler/dirk-dorn/' ), '', home_url( '/vergleich/?a=dirk-dorn&b=finn-farn' ) ) );
// Gerd Ginster ist im November gegangen: Die eigene Seite bleibt, sonst fehlt der Name überall.
$weg = dct_spieler_alle()['gerd-ginster'];
$elf = dct_elf_abgleich( dct_kader( get_page_by_path( 'deine-elf' ) ), $leute );
$pruefe( 'Abgang: weg aus Kader, Vergleich und „Deine Elf“', array( isset( $leute['gerd-ginster'] ), in_array( 'gerd-ginster', array_merge( ...array_map( fn( $s ) => array_column( dct_spieler_neben( $s, 99 ), 'id' ), array_values( $leute ) ) ), true ), in_array( 'Gerd Ginster', array_column( array_merge( ...array_values( $elf['gruppen'] ) ), 'name' ), true ) ), array( false, false, false ) );
$pruefe( 'Abgang: Die eigene Seite sagt, von wann bis wann', array( dct_spieler_url( 'gerd-ginster' ), preg_replace( '/\d+ Jahre/', 'X Jahre', dct_spieler_wer( $weg ) ), dct_spieler_zaehlt( $weg ), count( dct_spieler_spiele( $weg ) ), str_starts_with( dct_spieler_quelle( $weg ), "Stand: 11. Spieltag, 14.\u{a0}November 2026." ) ), array( home_url( '/spieler/gerd-ginster/' ), 'Zentrales Mittelfeld, X Jahre alt, spielte von 2023 bis November 2026 für Borussia Mönchengladbach. Neuer Verein: Beispielverein Langenhorst.', true, 13, true ) );
$pruefe( 'Abgang: Suche und Vorschaubild finden den Namen, verglichen wird nicht mehr', array( array_map( fn( $x ) => $x[0] . ' ' . $x[1] . ': ' . $x[2], array_values( array_filter( dct_suche_treffer( 'ginster dorn' ), fn( $x ) => in_array( $x[0], array( 'Spieler', 'Vergleich' ), true ) ) ) ), dct_tb_angaben( get_page_by_path( 'spieler' ), 'gerd-ginster' )['titel'] ?? null ), array( array( 'Spieler Dirk Dorn: Nummer 2, Innenverteidiger', 'Spieler Gerd Ginster: Zentrales Mittelfeld, spielte von 2023 bis November 2026 für Gladbach' ), 'Gerd Ginster' ) );
$pruefe( 'Abgang: Die Adresse bleibt in der Sitemap', in_array( home_url( '/spieler/gerd-ginster/' ), array_column( wp_get_sitemap_providers()['spieler']->get_url_list( 1 ), 'loc' ), true ), true );
$pruefe( 'Abgang: ohne Minuten in dieser Saison kein Satz, im Sommer bleibt die Seite bei Google', array( dct_spieler_fazit( array( 'min' => 0 ) + $weg ), dct_spieler_zaehlt( array( 'min' => 0, 'jahre' => array( array( '2026/27', 'Gladbach', 'Bundesliga', 9, 0, 0 ) ) ) + $weg ), dct_spieler_zaehlt( array( 'min' => 0, 'jahre' => array() ) + $weg ) ), array( '', true, false ) );
$muster = array( 'id' => 'muster', 'gruppe' => 'iv', 'min' => 900, 'sp' => 10, 'st' => 10, 't' => 0, 'v' => 0, 'note' => 6.5, 'tempo' => 20, 'auf' => array(), 'zunull' => null, 'buli' => array(), 'spiele' => array() );
$noten  = dct_spieler_hat( 'werte' ); // nur mit NOTEN=1 vor inhalt.php
$stark  = fn( $werte, $gruppe = 'iv', $min = 900 ) => array_map( fn( $l ) => array_column( $l, 1, 0 ), dct_spieler_stark( array( 'werte' => array_map( fn( $r ) => array( 1, 1.0, $r ), $werte ), 'gruppe' => $gruppe, 'min' => $min ) + $muster ) );
$pruefe( 'Spieler: höchstens drei Stärken und drei Schwächen, verwandte Werte nur einmal', $stark( array( 'tor' => 90, 'xg' => 92, 'passquote' => 70, 'zweikampf' => 66, 'kopfball' => 65, 'linie' => 35, 'verlust' => 36, 'erobert' => 1, 'foul' => 20, 'ausgespielt' => 30 ) ), array( array( 'xg' => 92, 'passquote' => 70, 'zweikampf' => 66 ), array( 'erobert' => 1, 'foul' => 20, 'ausgespielt' => 30 ) ) );
$pruefe( 'Spieler: Wer hinten spielt, muss nicht schießen', $stark( array( 'schuss' => 2, 'dribbling' => 5, 'passquote' => 50 ) ), array( array(), array() ) );
$pruefe( 'Spieler: Was auf der Position nicht zählt, steht nur da, wenn sonst fast nichts dasteht', array( array_keys( $stark( array( 'geklaert' => 99, 'tor' => 70, 'schuss' => 68 ), 'st' )[0] ), array_keys( $stark( array( 'geklaert' => 99, 'tor' => 70 ), 'st' )[0] ) ), array( array( 'tor', 'schuss' ), array( 'tor', 'geklaert' ) ) );
$pruefe( 'Spieler: Unter 270 Minuten keine Stärken und Schwächen', $stark( array( 'passquote' => 99 ), 'iv', 269 ), array( array(), array() ) );
$fazit = fn( $r, $mehr = array() ) => dct_spieler_fazit( $mehr + array( 'werte' => array( 'passquote' => array( 90, null, $r ) ) ) + $muster );
$pruefe( 'Spieler: der auffälligste Wert als Satz', array( $fazit( 88 ), $fazit( 100 ), $fazit( 60 ), $fazit( 60, array( 'st' => 0 ) ), $fazit( 60, array( 'sp' => 1, 'min' => 12 ) ), $fazit( 60, array( 'min' => 0 ) ) ), array( 'Bei der Passquote besser als 88 von 100 Innenverteidigern der Liga.', 'Bei der Passquote hat kein Innenverteidiger der Liga einen besseren Wert.', 'Zehn Einsätze in dieser Bundesligasaison, alle davon von Beginn an.', 'Zehn Einsätze in dieser Bundesligasaison, keiner davon von Beginn an.', 'Ein Einsatz in dieser Bundesligasaison, 12 Minuten lang.', 'In dieser Saison noch ohne Einsatz in der Bundesliga.' ) );
$zwei = fn( $x, $y, $ga = 'iv', $gb = 'iv' ) => array( array( 'name' => 'Erste', 'werte' => $x, 'gruppe' => $ga ) + $muster, array( 'name' => 'Zweite', 'werte' => $y, 'gruppe' => $gb ) + $muster );
$paar = $zwei( array( 'xg' => array( 1, 0.204, 1 ), 'foul' => array( 9, 1.5, 1 ), 'passquote' => array( 80.4, null, 1 ) ), array( 'xg' => array( 1, 0.196, 1 ), 'foul' => array( 9, 0.5, 1 ), 'passquote' => array( 79.4, null, 1 ) ) );
$pruefe( 'Vergleich: Gleich ist, was gleich aussieht, und bei Fouls gewinnt der kleinere Wert', array( array_map( fn( $z ) => array_column( $z, 5, 3 ), array_slice( dct_spieler_zeilen( ...$paar ), 1 ) ), dct_spieler_urteil( $paar[0], $paar[1], dct_spieler_zeilen( ...$paar ) ) ), array( array( 'Nach vorn' => array( '0,20' => 0 ), 'Mit dem Ball' => array( "80\u{a0}%" => -1 ), 'Gegen den Ball' => array( '1,5' => 1 ) ), 'Unentschieden: Jeder liegt in einem von 3 Werten vorn. Einmal steht es gleich.' ) );
$fremd = $zwei( array( 'passquote' => array( 80, null, 1 ) ), array( 'passquote' => array( 60, null, 1 ) ), 'iv', 'tw' );
$pruefe( 'Vergleich: Torhüter und Feldspieler nur im Ganzen', array( array_keys( dct_spieler_zeilen( ...$fremd ) ), dct_spieler_urteil( $fremd[0], $fremd[1], dct_spieler_zeilen( ...$fremd ) ) ), array( array( 'Diese Saison in der Bundesliga' ), $noten ? 'Ein Torhüter und ein Feldspieler: Da lässt sich nur die Saison im Ganzen vergleichen.' : 'In der Liga standen beide gleich lang auf dem Platz, je 900 Minuten.' ) );
$satz = fn( $x, $y ) => dct_spieler_abstand( array_merge( $muster, array( 'id' => 'a', 'name' => 'Erste' ), $x ), array_merge( $muster, array( 'id' => 'b', 'name' => 'Zweite' ), $y ) );
$pruefe( 'Vergleich: Ohne Werte aus Spieldaten nennt der Satz Minuten und Tore', array( $satz( array( 'min' => 901, 't' => 2 ), array( 't' => 2 ) ), $satz( array( 't' => 1 ), array( 'min' => 1048, 't' => 3 ) ), $satz( array( 't' => 1 ), array( 'min' => 1048 ) ), $satz( array( 'min' => 800 ), array() ), $satz( array( 't' => 1 ), array() ), $satz( array( 'min' => 0 ), array() ), $satz( array( 'min' => 0 ), array( 'min' => 0 ) ), $satz( array( 'gruppe' => 'tw', 'auf' => array( 9, 12 ) ), array( 'gruppe' => 'tw', 'auf' => array( 5, 7 ) ) ) ), array( 'In der Liga stand Erste 1 Minute länger auf dem Platz, getroffen haben beide zweimal.', 'In der Liga stand Zweite 148 Minuten länger auf dem Platz und traf dreimal, Erste einmal.', 'In der Liga stand Zweite 148 Minuten länger auf dem Platz. Erste traf einmal, Zweite noch nicht.', 'In der Liga stand Zweite 100 Minuten länger auf dem Platz, getroffen hat noch keiner von beiden.', 'In der Liga standen beide gleich lang auf dem Platz, je 900 Minuten. Erste traf einmal, Zweite noch nicht.', 'Erste hat in dieser Bundesligasaison noch nicht gespielt.', 'Beide haben in dieser Bundesligasaison noch nicht gespielt.', 'In der Liga standen beide gleich lang auf dem Platz, je 900 Minuten. In dieser Zeit fielen bei Erste 12 Gegentore, bei Zweite 7.' ) );
$paar = array( array( 'auf' => array( 10, 20 ), 'buli' => array( 30, 2 ), 't' => 1 ) + $zwei( array(), array() )[0], array( 'auf' => array( 20, 10 ), 'buli' => array( 0, 0 ) ) + $zwei( array(), array() )[1] );
$pruefe( 'Vergleich: Gewertet wird nur, was aus Spieldaten kommt', array( array_map( fn( $z ) => array_column( $z, 4, 3 ), array_slice( dct_spieler_zeilen( ...$paar ), 1 ) ), dct_spieler_gewertet( dct_spieler_zeilen( ...$paar ) ), dct_spieler_strich( dct_spieler_zeilen( ...$paar ) ), array_column( dct_spieler_weit( dct_spieler_zeilen( ...$paar ) ), 0 ) ), array( array( 'Mit ihnen auf dem Platz' => array( '1,0' => '2,0', '2,0' => '1,0' ), 'Alle Jahre in der Bundesliga' => array( 40 => '10', 3 => '0' ) ), array(), '', array( 'Minuten', 'Von Beginn an', 'Tore', 'Note', 'Bundesligaspiele insgesamt', 'Bundesligatore insgesamt' ) ) );
$quelle = dct_spieler_quelle( array( 'id' => 'dirk-dorn', 'wiki' => 'Dirk Dorn (footballer)' ) );
$pruefe( 'Spieler: Unter jeder Seite steht, woher die Zahlen kommen', array( substr_count( $quelle, '<a ' ), str_contains( $quelle, 'https://en.wikipedia.org/wiki/Dirk_Dorn_%28footballer%29' ), str_contains( $quelle, '>Dirk Dorn</a>' ), str_contains( $quelle, 'borussia.de/player/dirk-dorn"' ), str_contains( dct_spieler_quelle(), 'Wikipedia' ), str_contains( $quelle . dct_spieler_quelle( $weg ), 'player/gerd-ginster' ) ), array( 6, true, true, true, false, false ) );
$pruefe( 'Suche findet Spieler', array_map( fn( $q ) => implode( ',', array_column( array_filter( dct_suche_treffer( $q ), fn( $x ) => in_array( $x[0], array( 'Spieler', 'Vergleich' ), true ) ), 1 ) ), array( 'Dorn', 'dorn farn', 'Dirk', 'Dirk Meier', 'Langenhorst-Beispielmann', 'xyz' ) ), array( 'Dirk Dorn', 'Dorn oder Farn?,Dirk Dorn,Finn Farn', 'Dirk Dorn', '', 'Maximilian Langenhorst-Beispielmann', '' ) );
$saeulen = array_map( fn( $s ) => array( substr_count( dct_spieler_streifen( $s ), 'M' ), substr_count( dct_spieler_streifen( $s ), '<u ' ) ), array_values( $leute ) );
$soll    = array_map( fn( $s ) => array( count( array_filter( array_keys( dct_spieler_liga() ), fn( $i ) => $s['spiele'][ $i ][0] ?? 0 ) ), count( array_filter( array_keys( dct_spieler_liga() ), fn( $i ) => $s['spiele'][ $i ][2] ?? 0 ) ) ), array_values( $leute ) );
$pruefe( 'Spieler: Je Einsatz eine Säule, je Spiel mit Tor ein Punkt, der Pokal fehlt', array( $saeulen, substr_count( dct_spieler_ausgaenge(), '<span' ) ), array( $soll, count( dct_spieler_liga() ) ) );
$pruefe( 'Spieler: Vorschaubilder', array_map( fn( $u ) => dct_tb_angaben( get_page_by_path( $u[0] ), $u[1] )['titel'] ?? null, array( array( 'spieler', '' ), array( 'spieler', 'dirk-dorn' ), array( 'spieler', 'gibt-es-nicht' ), array( 'vergleich', '' ), array( 'vergleich', 'dirk-dorn~finn-farn' ) ) ), array( 'Gladbachs Kader', 'Dirk Dorn', null, $noten ? 'Wer ist besser?' : 'Zwei im Vergleich', 'Dorn oder Farn?' ) );
// Abpfiff: Minuten, Tabellen und Kalender
$tor   = fn( $a, $b, $m ) => array( 'scoreTeam1' => $a, 'scoreTeam2' => $b, 'matchMinute' => $m );
$spiel = fn( $hz, $ende, $tore ) => array( 'matchResults' => array( array( 'resultTypeID' => 1, 'pointsTeam1' => $hz[0], 'pointsTeam2' => $hz[1] ), array( 'resultTypeID' => 2, 'pointsTeam1' => $ende[0], 'pointsTeam2' => $ende[1] ) ), 'goals' => $tore );
$pruefe( 'Abpfiff: Nachspielzeit zählt zur richtigen Hälfte', dct_liga_minuten( $spiel( array( 1, 2 ), array( 3, 4 ), array( $tor( 1, 0, 11 ), $tor( 1, 1, 18 ), $tor( 1, 2, 46 ), $tor( 2, 2, 59 ), $tor( 2, 3, 78 ), $tor( 2, 4, 89 ), $tor( 3, 4, 95 ) ) ) ), array( array( 11, -18, -45, 59, -78, -89, 91 ), false ) );
$pruefe( 'Abpfiff: Fehlt ein Tor, zählen alle zur Pause oder zum Ende', dct_liga_minuten( $spiel( array( 1, 0 ), array( 2, 1 ), array( $tor( 1, 0, 11 ), $tor( 2, 1, 60 ) ) ) ), array( array( 45, 91, -91 ), true ) );
$pruefe( 'Abpfiff: Ohne Ergebnis kein Spiel', dct_liga_minuten( array( 'matchResults' => array(), 'goals' => array() ) ), null );
$drei = array( 'vereine' => array( 87 => 'Gladbach', 1 => 'Nordstadt', 2 => 'Südheim' ), 'spiele' => array( array( 'heim' => 87, 'gast' => 1, 'tore' => array( 10, -80 ) ), array( 'heim' => 2, 'gast' => 87, 'tore' => array( 30, 91 ) ), array( 'heim' => 1, 'gast' => 2, 'tore' => array() ) ) );
$kurz = fn( $m, $art = '' ) => implode( ' ', array_map( fn( $z ) => $z['name'][0] . $z['punkte'] . '/' . $z['spiele'], dct_liga_tabelle( $drei, $m, $art ) ) );
$pruefe( 'Abpfiff: Tabelle nach Minute, zu Hause und auswärts', array( $kurz( 20 ), $kurz( 79 ), $kurz( 91 ), $kurz( 91, 'heim' ), $kurz( 91, 'aus' ) ), array( 'G4/2 S2/2 N1/2', 'S4/2 G3/2 N1/2', 'S4/2 N2/2 G1/2', 'S3/1 G1/1 N1/1', 'N1/1 S1/1 G0/1' ) );
$l = dct_liga();
if ( $l ) {
	$ende = dct_liga_tabelle( $l );
	$pruefe( 'Abpfiff: Jeder Verein mit so vielen Spielen wie in der Tabelle', array_diff_assoc( array_column( $ende, 'spiele', 'id' ), array_column( dct_saison()['tabelle'], 'spiele', 'id' ) ), array() );
	$platz = array_search( DCT_VEREIN, array_column( $ende, 'id' ), true ) + 1;
	$pruefe( 'Abpfiff: Die Reihe endet beim Endstand', end( $l['reihe'] ), array( $platz, $ende[ $platz - 1 ]['punkte'] ) );
	$gegen = array_sum( array_map( fn( $s ) => count( array_filter( $s['tore'], fn( $m ) => $m < 0 ) ), dct_abpfiff_spiele( $l, 91 ) ) );
	$pruefe( 'Abpfiff: Viertelstunden ergeben alle Gegentore', dct_abpfiff_viertel( $l )['gegen'], $gegen );
}

// Prognose
$pruefe( 'Prognose: Ergebnis drehen', array( dct_prognose_dreh( 1, 3, 0 ), dct_prognose_dreh( 1, 3, 1 ), dct_prognose_dreh( 1, 1, 2 ), dct_prognose_dreh( 2, 0, 0 ) ), array( array( 4, 3 ), array( 1, 1 ), array( 1, 2 ), array( 2, 0 ) ) );
$pruefe( 'Prognose: Drei Teile ergeben 100', array_map( fn( $w ) => array_sum( dct_prognose_teile( ...$w ) ), array( array( .333, .333 ), array( .6573, .1607 ), array( 0, 0 ), array( 1, 0 ), array( .005, .005 ) ) ), array( 100, 100, 100, 100, 100 ) );
$pruefe( 'Prognose: Knapp über null ist nicht null', array( dct_hundert( 0 ), dct_hundert( .002 ), dct_hundert( .5 ), dct_hundert( .998 ), dct_hundert( 1 ) ), array( '0', 'unter 1', '50', 'über 99', '1' . '00' ) );
$vier  = array( array( 1, 2, 5, 0 ), array( 3, 4, 1, 1 ), array( 2, 3, 0, 2 ), array( 4, 1, 1, 3 ) );
$basis = dct_prognose_basis_aus( $vier );
$pruefe( 'Prognose: Wer mehr trifft, greift besser an', $basis['staerken'][1][0] > $basis['staerken'][3][0] && $basis['staerken'][3][0] > $basis['staerken'][2][0], true );
$pruefe( 'Prognose: Angriff liegt im Schnitt bei 1', round( array_sum( array_column( $basis['staerken'], 0 ) ) / 4, 6 ), 1.0 );
$offen = array( array( 1, 3 ), array( 2, 4 ), array( 3, 1 ), array( 4, 2 ) );
$tore  = dct_prognose_tore( array( 1, 2, 3, 4 ), $vier, $offen, $basis );
$eins  = dct_prognose_laeufe( array( 1, 2, 3, 4 ), $vier, $offen, $tore, 2, array( 1 ), 500 );
$pruefe( 'Prognose: Jeder Durchlauf hat genau einen Platz', array_sum( $eins['plaetze'] ), 500 );
$pruefe( 'Prognose: Gleiche Zahlen, gleiches Ergebnis', $eins, dct_prognose_laeufe( array( 1, 2, 3, 4 ), $vier, $offen, $tore, 2, array( 1 ), 500 ) );
$pruefe( 'Prognose: Ein Sieg schadet nie', $eins['spiele'][1][0][0] <= $eins['spiele'][1][1][0] && $eins['spiele'][1][1][0] <= $eins['spiele'][1][2][0], true );
$pruefe( 'Prognose: Ohne offene Spiele steht der Platz fest', array_keys( array_filter( dct_prognose_laeufe( array( 1, 2, 3, 4 ), $vier, array(), array(), 1, array(), 10 )['plaetze'] ) ), array( 1 ) );
$p = dct_prognose();
if ( $p ) {
	$pruefe( 'Prognose: Zwei von achtzehn steigen direkt ab', round( array_sum( array_column( $p['vereine'], 'ab' ) ), 2 ), 2.0 );
	$pruefe( 'Prognose: Einer wird Erster', round( array_sum( array_column( $p['vereine'], 'erster' ) ), 2 ), 1.0 );
	$pruefe( 'Prognose: Verlauf ohne Lücken', array_keys( $p['verlauf'] ), range( 0, $p['fertig'] ) );
	$v = dct_prognose_vergleich( array( 'jahr' => 2026, 'verlauf' => array( 13 => array( .5662, .2 ), 14 => array( .6573, .16 ) ) ) );
	$pruefe( 'Prognose: Vergleich mit einem Wert', array( array_keys( $v ), $v['tag'], round( $v['ab'], 4 ), $v['wir'] ), array( array( 'tag', 'ab', 'relegation', 'wir', 'link' ), 14, .6928, .6573 ) );
	$pruefe( 'Prognose: Kein Vergleich, wenn der Spieltag fehlt', dct_prognose_vergleich( array( 'jahr' => 2026, 'verlauf' => array( 13 => array( .5662, .2 ) ) ) ), null );
	$pruefe( 'Prognose: Kein Vergleich in anderen Jahren', dct_prognose_vergleich( array( 'jahr' => 2031, 'verlauf' => array( 1 => array( .1, .1 ) ) ) ), null );
	$prog = dct_prognose_programm( $p, $l );
	if ( $prog ) {
		$pruefe( 'Prognose: Das Programm zeigt fünf Vereine mit Gladbach, schwerstes zuerst', array( count( $prog ), in_array( DCT_VEREIN, array_column( $prog, 'id' ), true ), array_column( $prog, 'punkte' ) === ( function ( $w ) { sort( $w ); return $w; } )( array_column( $prog, 'punkte' ) ) ), array( 5, true, true ) );
		$pruefe( 'Prognose: Schwere Spiele bringen weniger als leichtere', max( array( 0, ...array_column( array_filter( array_merge( ...array_column( $prog, 'spiele' ) ), fn( $s ) => 'schwer' === $s['art'] ), 'wert' ) ) ) < min( array( 3, ...array_column( array_filter( array_merge( ...array_column( $prog, 'spiele' ) ), fn( $s ) => 'leichter' === $s['art'] ), 'wert' ) ) ), true );
		$schnitt = get_option( 'dct_prognose_basis' )['schnitt'];
		$pruefe( 'Prognose: Zu Hause ist derselbe Gegner leichter, wenn die Liga daheim mehr trifft', $schnitt[0] < $schnitt[1] ? array() : array_filter( array_merge( ...array_column( $prog, 'spiele' ) ), fn( $s ) => array_filter( array_merge( ...array_column( $prog, 'spiele' ) ), fn( $x ) => $x['gegner'] === $s['gegner'] && $x['heim'] && ! $s['heim'] && $x['wert'] <= $s['wert'] ) ), array() );
	}
	$spiel5 = array_fill( 0, 5, array() );
	$drei   = fn( $a, $b, $c ) => dct_prognose_programm_text( array( array( 'id' => 1, 'name' => 'HSV', 'spiele' => $spiel5, 'punkte' => $a ), array( 'id' => DCT_VEREIN, 'name' => 'Gladbach', 'spiele' => $spiel5, 'punkte' => $b ), array( 'id' => 3, 'name' => 'Union', 'spiele' => $spiel5, 'punkte' => $c ) ) );
	$pruefe( 'Prognose: Satz zum Programm', array( $drei( 5.96, 6.7, 7.3 ), $drei( 6.71, 6.7, 6.69 )[0] ), array( array( 'Der HSV hat jetzt das schwerste Programm', 'Ein durchschnittlicher Bundesligist würde aus Gladbachs nächsten fünf Spielen 6,7 Punkte holen. Beim HSV wären es 6,0, bei Union 7,3.' ), 'Alle haben es jetzt gleich schwer' ) );
	$pruefe( 'Prognose: Restprogramm hat alle Spiele', count( dct_prognose_rest( $p, $l ) ), 34 - count( dct_abpfiff_spiele( $l, 91 ) ) );
}
// Sender: Sie hängen am Wochentag und an der Anstoßzeit, Nachholspiele unter der Woche bleiben leer.
$t_tv = fn( $wann, $liga = 1, $woche = false ) => implode( '|', array_map( 'strval', dct_sender( ( new DateTimeImmutable( $wann, wp_timezone() ) )->getTimestamp(), $liga, $woche ) ) );
$pruefe( 'Sender je Anstoßzeit', array( $t_tv( '2027-01-08 20:30' ), $t_tv( '2027-01-09 15:30' ), $t_tv( '2027-01-09 18:30' ), $t_tv( '2027-01-10 19:30' ), $t_tv( '2027-01-12 20:30', 1, true ), $t_tv( '2027-01-14 20:30', 1, true ), $t_tv( '2027-01-12 20:30' ), $t_tv( '2027-01-09 20:30', 2 ), $t_tv( '2027-01-11 20:30', 1, true ) ), array( 'Sky und WOW|', 'Sky und WOW|1', 'Sky und WOW|', 'DAZN|', 'Sky und WOW|1', 'Sky und WOW|', '|', 'Sky und WOW, frei bei RTL|', '|' ) );
$t_tage = fn( ...$tage ) => array_map( fn( $t ) => ( new DateTimeImmutable( $t . ' 18:30', wp_timezone() ) )->getTimestamp(), $tage );
$pruefe( 'Englische Woche nur, wenn der ganze Spieltag unter der Woche liegt', array( dct_englische_woche( $t_tage( '2027-01-12', '2027-01-12', '2027-01-12', '2027-01-12', '2027-01-13', '2027-01-13', '2027-01-13', '2027-01-13', '2027-01-14' ) ), dct_englische_woche( $t_tage( '2027-01-08', '2027-01-09', '2027-01-09', '2027-01-09', '2027-01-09', '2027-01-09', '2027-01-10', '2027-01-10', '2027-01-26' ) ) ), array( true, false ) );

// Das Spiel für Suchmaschinen: nur mit festem Termin und nur, wo Uhrzeit und Stadion sicher sind.
$verein = array( '@type' => 'SportsTeam', 'name' => 'Borussia Mönchengladbach' );
$naechstes = current( array_filter( dct_zettel_kommende(), fn( $s ) => ! $s['offen'] ) );
if ( $naechstes ) {
	$ereignis = dct_zettel_ereignis( $naechstes + array( 'jahr' => dct_saison()['jahr'] ), $verein );
	$pruefe( 'Ereignis: Anstoß, Vereine und Ort passen zum Spiel', array( strtotime( $ereignis['startDate'] ), $ereignis[ $naechstes['heim'] ? 'homeTeam' : 'awayTeam' ], '' !== $ereignis['location']['address']['addressLocality'] ), array( $naechstes['zeit'], $verein, true ) );
	$pruefe( 'Ereignis: Ohne festen Termin und im Archiv gibt es keins', array( dct_zettel_ereignis( array( 'offen' => true, 'jahr' => dct_saison()['jahr'] ) + $naechstes, $verein ), dct_zettel_ereignis( array( 'jahr' => 1977 ) + $naechstes, $verein ) ), array( null, null ) );
	$pruefe( 'Termin: Pokalspiele hängen nicht am Spieltag', array( dct_termin_fest( array( 'pokal' => true, 'nummer' => 0 ) ), dct_termin_fest( array( 'pokal' => false, 'nummer' => 99, 'fest' => false ) ) ), array( true, false ) );
}

// Spieltag live
$t0  = 1800000000;
$tag = DAY_IN_SECONDS;
$sp  = fn( $nr, $heim, $gast, $zeit, $tore = null ) => array( 'zeit' => $zeit, 'tag' => $nr, 'heim' => $heim, 'gast' => $gast ) + ( null === $tore ? array() : array( 'tore' => $tore ) );
$plan = array(
	'spiele' => array( $sp( 1, 1, 2, $t0, array( 5 ) ), $sp( 1, 3, 4, $t0 + $tag, array() ) ),
	'rest'   => array( $sp( 1, 5, 6, $t0 + 20 * $tag ), $sp( 2, 2, 1, $t0 + 7 * $tag ), $sp( 2, 4, 3, $t0 + 8 * $tag ), $sp( 2, 6, 5, $t0 + 8 * $tag ), $sp( 3, 1, 3, $t0 + 11 * $tag ) ),
);
$wann = fn( $tage ) => dct_spieltag_jetzt( $plan, (int) ( $t0 + $tage * $tag ) )['nr'];
$pruefe( 'Spieltag: vorher, währenddessen, danach, nah dran, englische Woche, am Ende', array( $wann( -9 ), $wann( .5 ), $wann( 2 ), $wann( 3 ), $wann( 8.4 ), $wann( 8.7 ), $wann( 90 ) ), array( 1, 1, 1, 2, 2, 3, 3 ) );
$tage = dct_spieltage( $plan );
$pruefe( 'Spieltag: Ein verlegtes Spiel hält ihn nicht auf', array( $tage[1]['bis'], count( $tage[1]['spiele'] ) ), array( $t0 + $tag, 3 ) );
$wirkt = fn( $stand, $fertig = false, $werte = array( .6, .55, .6, .66 ) ) => dct_spieltag_wirkung( array( 'heim' => 'HSV', 'gast' => 'Union', 'wir' => false, 'stand' => $stand, 'fertig' => $fertig, 'werte' => $werte ) );
$pruefe( 'Spieltag: Für wen man hält', array( $wirkt( null ), $wirkt( null, false, array( .6, .66, .6, .55 ) ), $wirkt( null, false, array( .6, .66, .5, .55 ) ), $wirkt( null, false, array( .6, .601, .6, .602 ) ), $wirkt( null, false, null ) ), array( array( 'halten', 'Halt zum HSV' ), array( 'halten', 'Halt zu Union' ), array( 'halten', 'Am besten remis' ), array( 'egal', '' ), null ) );
$pruefe( 'Spieltag: Was der Stand bewirkt', array( $wirkt( array( 1, 0 ) ), $wirkt( array( 1, 1 ) ), $wirkt( array( 0, 2 ) ), $wirkt( array( 0, 2 ), true ) ), array( array( 'gut', 'Hilft Gladbach' ), array( 'egal', '' ), array( 'schlecht', 'Schadet Gladbach' ), array( 'schlecht', 'Hat Gladbach geschadet' ) ) );
$s = dct_spieltag();
if ( $s ) {
	$pruefe( 'Spieltag: Die Tabelle zählt jedes Spiel zweimal', array_sum( array_column( $s['tabelle'], 'spiele' ) ), 2 * ( count( $l['spiele'] ) + count( array_filter( $s['spiele'], fn( $x ) => $x['stand'] && ! array_filter( $l['spiele'], fn( $y ) => $y['heim'] . '-' . $y['gast'] === $x['paar'] ) ) ) ) );
	$pruefe( 'Spieltag: Was einer steigt, fallen die anderen', array_sum( array_column( $s['tabelle'], 'mehr' ) ), 0 );
	$pruefe( 'Spieltag: Gladbach ist dabei', array( null !== $s['wir'], $s['platz']['id'] ), array( true, DCT_VEREIN ) );
}
// Jeder Spieltag hat eine Seite
$eins = fn( $heim, $gast, $stand, $lauf, $wir = false ) => array( 'heim' => $heim, 'gast' => $gast, 'wir' => $wir, 'daheim' => 'Gladbach' === $heim, 'stand' => $stand, 'fertig' => (bool) $stand, 'lauf' => $lauf, 'chancen' => null, 'verlegt' => false );
$tag_ = fn( $spiele, $platz = null ) => array( 'nr' => 9, 'spiele' => $spiele, 'wir' => array_values( array_filter( $spiele, fn( $x ) => $x['wir'] ) )[0] ?? null, 'platz' => $platz, 'tabelle' => array_fill( 0, 18, array() ), 'fertig' => true, 'angefangen' => true, 'alt' => true, 'offen' => false );
$pruefe( 'Spieltag: Der Satz zu Gladbach', array_map( fn( $x ) => str_replace( "\u{a0}", ' ', dct_spieltag_satz( $tag_( array( $x[0] ), $x[1] ) ) ), array(
	array( $eins( 'Schalke', 'Gladbach', array( 2, 1 ), array(), true ), array( 'platz' => 18, 'mehr' => -1 ) ),
	array( $eins( 'Gladbach', 'HSV', array( 2, 1 ), array(), true ), array( 'platz' => 12, 'mehr' => 3 ) ),
	array( $eins( 'HSV', 'Gladbach', array( 1, 1 ), array(), true ), array( 'platz' => 18, 'mehr' => 0 ) ),
	array( $eins( 'Gladbach', 'Köln', null, null, true ), null ),
) ), array( 'Gladbach verlor 1:2 auf Schalke und fiel von Platz 17 auf den letzten Platz.', 'Gladbach gewann 2:1 gegen den HSV und kletterte von Platz 15 auf Platz 12.', 'Gladbach spielte 1:1 beim HSV und blieb auf dem letzten Platz.', '' ) );
$pruefe( 'Spieltag: Gedreht, spät entschieden, hoch gewonnen', array_map( fn( $x ) => dct_spieltag_auffaellig( $tag_( $x ) ), array(
	array( $eins( 'Köln', 'HSV', array( 1, 2 ), array( 10, -50, -90 ) ), $eins( 'Mainz', 'Bremen', array( 2, 2 ), array( -1, -2, 88, 89 ) ) ),
	array( $eins( 'Bayern', 'Union', array( 5, 0 ), array( 1, 2, 3, 4, 90 ) ), $eins( 'Köln', 'Mainz', array( 2, 1 ), array( 30, -89, 90 ) ) ),
	array( $eins( 'Köln', 'Mainz', array( 1, 0 ), array( 30 ) ), $eins( 'Köln', 'Ulm', array( 3, 1 ), null ) ),
) ), array( 'Der HSV drehte einen Rückstand. In den letzten Minuten traf der HSV zum Sieg.', 'In den letzten Minuten traf Köln zum Sieg. Den höchsten Sieg schaffte Bayern mit 5:0 gegen Union.', '' ) );
$pruefe( 'Spieltag: Minuten nur, wenn jedes Tor eine hat', array( dct_spieltag_minuten( array( 'tore' => array( 12, -91 ) ), null ), dct_spieltag_minuten( array( 'tore' => array( 45 ), 'luecke' => true ), null ), dct_spieltag_minuten( array(), array( 'stand' => array( 1, 1 ), 'tore' => array( array( 'minute' => '45.+2', 'wir' => true ), array( 'minute' => '60.', 'wir' => false ) ) ) ), dct_spieltag_minuten( array(), array( 'stand' => array( 2, 0 ), 'tore' => array( array( 'minute' => '45.', 'wir' => true ) ) ) ), dct_spieltag_minuten( array(), array( 'stand' => null, 'tore' => array() ) ) ), array( array( 12, -90 ), null, array( 45, -60 ), null, null ) );
if ( $l && dct_seite_url( 'spieltag' ) ) {
	$alle_ = array_map( 'dct_spieltag_nummer', array_keys( dct_spieltage( $l ) ) );
	$pruefe( 'Spieltage: Jedes Spiel steht auf genau einer Seite, Gladbach auf jeder', array( array_sum( array_map( fn( $d ) => count( $d['spiele'] ), $alle_ ) ), count( array_filter( $alle_, fn( $d ) => ! $d['wir'] ) ) ), array( count( $l['spiele'] ) + count( $l['rest'] ?? array() ), 0 ) );
	$pruefe( 'Spieltage: Jede Beschreibung nennt Gladbachs Gegner und passt in die Suche', array_filter( array_map( 'dct_spieltag_beschreibung', array_merge( $alle_, array_map( fn( $d ) => array( 'offen' => true, 'alt' => false ) + $d, $alle_ ) ) ), fn( $t ) => ! preg_match( '/Gladbach .*(gegen|bei|beim|in|auf) (den |die )?\p{Lu}/u', $t ) || mb_strlen( $t ) > 160 ), array() );
	$pruefe( 'Spieltage: Chancen ergeben zusammen 100', array_filter( dct_spieltag_chancen(), fn( $c ) => 100 !== array_sum( $c ) || min( $c ) < 0 ), array() );
	$pruefe( 'Spieltage: Plätze gleichen sich aus', array_filter( $alle_, fn( $d ) => 0 !== array_sum( array_column( $d['tabelle'], 'mehr' ) ) ), array() );
	$fertig_ = array_filter( $alle_, fn( $d ) => $d['fertig'] );
	$letzter_ = $fertig_ ? end( $fertig_ ) : null;
	$pruefe( 'Spieltage: Die Tabelle nach dem letzten gespielten ist die heutige', $letzter_ && ! array_filter( $l['spiele'], fn( $x ) => $x['zeit'] > $letzter_['bis'] ) ? array_column( $letzter_['tabelle'], 'punkte', 'name' ) : 0, $letzter_ && ! array_filter( $l['spiele'], fn( $x ) => $x['zeit'] > $letzter_['bis'] ) ? array_column( dct_liga_tabelle( $l ), 'punkte', 'name' ) : 0 );
	$pruefe( 'Spieltage: Der laufende steht auf der Hauptseite, jeder andere hat eine Adresse', array( dct_spieltag_url( dct_spieltag_jetzt( $l )['nr'] ), count( array_unique( array_map( 'dct_spieltag_url', array_keys( dct_spieltage( $l ) ) ) ) ) ), array( dct_seite_url( 'spieltag' ), count( $alle_ ) ) );
}
$ics = dct_kalender();
$pruefe( 'Kalender: ein Eintrag je Spiel, jede Nummer einmal', array( substr_count( $ics, 'BEGIN:VEVENT' ), substr_count( $ics, 'END:VEVENT' ), count( array_unique( preg_match_all( '/^UID:.*$/m', $ics, $u ) ? $u[0] : array() ) ) ), array_fill( 0, 3, count( dct_saison()['spiele'] ) ) );
$pruefe( 'Kalender: keine Zeile über 75 Bytes, sauber in UTF-8', array( array_filter( explode( "\r\n", $ics ), fn( $z ) => strlen( $z ) > 75 || ! mb_check_encoding( $z, 'UTF-8' ) ), substr_count( str_replace( "\r\n", '', $ics ), "\n" ) ), array( array(), 0 ) );
$pruefe( 'Kalender: Zeichen maskiert', dct_kalender_zeile( 'SUMMARY', "a, b; c\nd" ), "SUMMARY:a\\, b\\; c\\nd\r\n" );
// Vorschaubilder: Umbruch ohne Überlauf, richtige Maße, neuer Name bei neuem Inhalt
if ( dct_tb_moeglich() ) {
	$titel = 'Wie Gladbach mit nur 29 Gegentoren zum ersten Mal Deutscher Meister wurde';
	$z     = dct_tb_zeilen( $titel, 'titel', 60, 464 );
	$pruefe( 'Vorschaubild: Zeilen passen und nichts geht verloren', array( implode( ' ', $z ), max( array_map( fn( $x ) => dct_tb_breite( $x, 'titel', 60 ), $z ) ) <= 464 ), array( $titel, true ) );
	$karte = array( 'titel' => $titel, 'rubrik' => 'Prüfung', 'jahr' => '1970', 'fuss' => 'Leszczyński, Kévin, Ömer: alle Zeichen da', 'rechts' => fn( $b ) => dct_tb_flaeche( $b, 600, 0, 600, 630, '#00803c' ) );
	$bild  = dct_tb_karte( $karte );
	$pruefe( 'Vorschaubild: Maße und Farben', array( imagesx( $bild ), imagesy( $bild ), imagecolorat( $bild, 900, 300 ), imagecolorat( $bild, 10, 620 ), imagecolorat( $bild, 564, 300 ) ), array( 1200, 630, 0x00803c, 0x0a1210, 0xffffff ) );
	$schwarz = 0;
	for ( $x = 520; $x < 560; $x++ ) {
		for ( $y = 0; $y < 630; $y++ ) {
			$schwarz += (int) ( 0x0a1210 !== imagecolorat( $bild, $x, $y ) );
		}
	}
	$pruefe( 'Vorschaubild: Text bleibt im linken Feld', $schwarz, 0 );
	$fehlt = array();
	foreach ( array( 'duelle' => array_map( 'dct_duell_kurz', array_map( 'strval', array_keys( dct_duell_vereine() ) ) ), 'spielzeiten' => array_map( fn( $z ) => $z[0] . '-' . sprintf( '%02d', ( $z[0] + 1 ) % 100 ), array_map( fn( $j ) => array( $j ), dct_spielzeit_jahre() ) ) ) as $seite => $unter ) {
		$p = get_page_by_path( $seite );
		foreach ( $p && 'publish' === get_post_status( $p ) ? $unter : array() as $u ) {
			$k       = dct_tb_angaben( $p, $u );
			$fehlt[] = $k && preg_match( '/^(duell|spielzeit)-[a-z0-9-]+-[0-9a-f]{10}\.jpg$/', $k['name'] ) ? null : "$seite/$u";
		}
		$pruefe( "Vorschaubild: Unbekannte Unterseite von $seite", $p ? dct_tb_angaben( $p, 'gibt-es-nicht' ) : null, null );
	}
	$pruefe( 'Vorschaubild: Jeder Gegner und jede fertige Spielzeit hat eines', array_values( array_diff( array_filter( $fehlt ), array( 'spielzeiten/2026-27' ) ) ), array() );
	foreach ( array_keys( dct_tb_seiten() ) as $name ) {
		$k = dct_tb_angaben( get_page_by_path( $name ) );
		if ( $k ) {
			$pruefe( "Vorschaubild: $name", array( (bool) preg_match( "/^$name-[0-9a-f]{10}\.jpg$/", $k['name'] ), imagesx( dct_tb_karte( $k ) ) ), array( true, 1200 ) );
		}
	}
}
// Spielzettel: Torfolge lesen, Minuten zählen, Überschrift ableiten
$spiel = fn( $pause, $ende, $tore, $art = 'Endergebnis' ) => array(
	'matchResults' => array( array( 'resultTypeID' => 1, 'resultName' => 'Halbzeit', 'pointsTeam1' => $pause[0], 'pointsTeam2' => $pause[1] ), array( 'resultTypeID' => 2, 'resultName' => $art, 'pointsTeam1' => $ende[0], 'pointsTeam2' => $ende[1] ) ),
	'goals'        => array_map( fn( $t ) => array( 'scoreTeam1' => $t[0], 'scoreTeam2' => $t[1], 'matchMinute' => $t[2], 'goalGetterName' => $t[3] ?? 'Heynckes', 'isPenalty' => 'Elfmeter' === ( $t[4] ?? '' ), 'isOwnGoal' => 'Eigentor' === ( $t[4] ?? '' ) ), $tore ),
);
$zettel = fn( $heim, $pause, $ende, $tore, $mehr = array() ) => $mehr + array( 'heim' => $heim, 'tore' => $ende, 'pokal' => false, 'zusatz' => '', 'zeit' => $t0 ) + dct_zettel_lauf( $spiel( $pause, $ende, $tore ) );
$lauf   = dct_zettel_lauf( $spiel( array( 1, 0 ), array( 1, 1 ), array( array( 1, 0, 47 ), array( 1, 1, 93 ) ) ) )['lauf'];
$pruefe( 'Spielzettel: Nachspielzeit beider Hälften', array_map( 'dct_zettel_minute', $lauf ), array( '45.+2', '90.+3' ) );
$pruefe( 'Spielzettel: Lücken in der Torliste fallen auf', array( dct_zettel_lauf( $spiel( array( 0, 0 ), array( 2, 0 ), array( array( 2, 0, 60 ) ) ) )['lauf'], dct_zettel_lauf( $spiel( array( 0, 0 ), array( 2, 0 ), array( array( 1, 0, 60 ) ) ) )['lauf'], dct_zettel_lauf( $spiel( array( 0, 0 ), array( 1, 0 ), array( array( 1, 0, 0 ) ) ) )['lauf'], dct_zettel_lauf( $spiel( array( 0, 0 ), array( 0, 0 ), array() ) )['lauf'] ), array( null, null, null, array() ) );
$pruefe( 'Spielzettel: Abschnitte', dct_abschnitte( array( 10, 20, -30, -45, 95 ) ), array( array( 0, 0, 10 ), array( 1, 10, 45 ), array( 0, 45, 90 ) ) );
$titel = array(
	'Kein Tor in 90 Minuten'                        => array( true, array( 0, 0 ), array( 0, 0 ), array() ),
	'Ab der 30. Minute vorn'                        => array( true, array( 1, 0 ), array( 2, 0 ), array( array( 1, 0, 30 ), array( 2, 0, 60, 'Rupp' ) ) ),
	'Beide Tore von Heynckes'                       => array( true, array( 1, 0 ), array( 2, 0 ), array( array( 1, 0, 30 ), array( 2, 0, 60 ) ) ),
	'Ein Tor von Heynckes reicht'                   => array( false, array( 0, 1 ), array( 0, 1 ), array( array( 0, 1, 30 ) ) ),
	'Ein Elfmeter von Netzer reicht'                => array( true, array( 1, 0 ), array( 1, 0 ), array( array( 1, 0, 30, 'Netzer', 'Elfmeter' ) ) ),
	'Ein Eigentor reicht'                           => array( true, array( 1, 0 ), array( 1, 0 ), array( array( 1, 0, 30, 'Netzer', 'Eigentor' ) ) ),
	'Heynckes und Rupp treffen doppelt'             => array( true, array( 2, 0 ), array( 4, 1 ), array( array( 1, 0, 30 ), array( 2, 0, 40, 'Rupp' ), array( 3, 0, 60, 'Rupp' ), array( 4, 0, 70 ), array( 4, 1, 80, 'Müller' ) ) ),
	'Heynckes trifft dreimal'                       => array( true, array( 2, 0 ), array( 4, 1 ), array( array( 1, 0, 30 ), array( 2, 0, 40, 'Rupp' ), array( 3, 0, 60 ), array( 4, 0, 70 ), array( 4, 1, 80, 'Müller' ) ) ),
	'Heynckes trifft dreimal, Gladbach dreht ein 0:1' => array( true, array( 1, 1 ), array( 3, 1 ), array( array( 0, 1, 30, 'Müller' ), array( 1, 1, 40 ), array( 2, 1, 60 ), array( 3, 1, 70 ) ) ),
	'Heynckes trifft dreimal, Gladbach verliert trotzdem' => array( false, array( 1, 2 ), array( 4, 3 ), array( array( 0, 1, 10 ), array( 0, 2, 20 ), array( 1, 2, 30, 'Müller' ), array( 2, 2, 50, 'Roth' ), array( 3, 2, 60, 'Müller' ), array( 3, 3, 65 ), array( 4, 3, 70, 'Roth' ) ) ),
	'Müller trifft dreimal gegen Gladbach'          => array( true, array( 0, 1 ), array( 0, 3 ), array( array( 0, 1, 10, 'Müller' ), array( 0, 2, 50, 'Müller' ), array( 0, 3, 60, 'Müller' ) ) ),
	'Müller trifft doppelt gegen Gladbach'          => array( true, array( 0, 1 ), array( 0, 2 ), array( array( 0, 1, 10, 'Müller' ), array( 0, 2, 50, 'Müller' ) ) ),
	'Das einzige Tor fällt in der 19. Minute'       => array( true, array( 0, 1 ), array( 0, 1 ), array( array( 0, 1, 19, 'Müller' ) ) ),
	'Gladbach dreht ein 0:1'                        => array( false, array( 1, 0 ), array( 1, 2 ), array( array( 1, 0, 30 ), array( 1, 1, 60 ), array( 1, 2, 70 ) ) ),
	'Siegtor in der Nachspielzeit'                  => array( true, array( 0, 0 ), array( 1, 0 ), array( array( 1, 0, 94 ) ) ),
	'76 Minuten geführt, trotzdem verloren'         => array( false, array( 0, 1 ), array( 3, 1 ), array( array( 0, 1, 4 ), array( 1, 1, 80 ), array( 2, 1, 89 ), array( 3, 1, 96 ) ) ),
	'Der Ausgleich hielt 24 Minuten'                => array( true, array( 0, 0 ), array( 1, 2 ), array( array( 0, 1, 50 ), array( 1, 1, 59 ), array( 1, 2, 83 ) ) ),
	'Gladbach kassiert in der 88. Minute den Ausgleich' => array( true, array( 0, 0 ), array( 1, 1 ), array( array( 1, 0, 50 ), array( 1, 1, 88 ) ) ),
	'Erst hinten, dann vorn, am Ende 2:2'           => array( true, array( 0, 1 ), array( 2, 2 ), array( array( 0, 1, 10 ), array( 1, 1, 50 ), array( 2, 1, 60 ), array( 2, 2, 70 ) ) ),
	'Zweimal geführt, trotzdem verloren'            => array( true, array( 1, 0 ), array( 2, 3 ), array( array( 1, 0, 40 ), array( 1, 1, 50, 'Müller' ), array( 2, 1, 60, 'Rupp' ), array( 2, 2, 65, 'Roth' ), array( 2, 3, 70, 'Breitner' ) ) ),
	'Heynckes und Rupp treffen dreimal'             => array( true, array( 2, 0 ), array( 6, 0 ), array( array( 1, 0, 10 ), array( 2, 0, 25, 'Rupp' ), array( 3, 0, 50 ), array( 4, 0, 60, 'Rupp' ), array( 5, 0, 70, 'Rupp' ), array( 6, 0, 85 ) ) ),
	'Zur Pause noch 0:0'                            => array( true, array( 0, 0 ), array( 0, 4 ), array( array( 0, 1, 50, 'Müller' ), array( 0, 2, 60, 'Roth' ), array( 0, 3, 75, 'Breitner' ), array( 0, 4, 89, 'Hoeneß' ) ) ),
	'Zur Pause schon 0:2'                           => array( false, array( 2, 0 ), array( 4, 0 ), array( array( 1, 0, 10, 'Müller' ), array( 2, 0, 30, 'Roth' ), array( 3, 0, 75, 'Breitner' ), array( 4, 0, 89, 'Hoeneß' ) ) ),
	'Nach 59 Minuten 4:0'                           => array( true, array( 2, 0 ), array( 5, 1 ), array( array( 1, 0, 36, 'Mill' ), array( 2, 0, 40, 'Salguero', 'Eigentor' ), array( 3, 0, 55, 'Criens' ), array( 4, 0, 59, 'Rahn' ), array( 4, 1, 69, 'Gordillo' ), array( 5, 1, 82, 'Lienen' ) ) ),
	'Van Lent trifft doppelt'                       => array( true, array( 1, 0 ), array( 3, 0 ), array( array( 1, 0, 10, 'van Lent' ), array( 2, 0, 50, 'van Lent' ), array( 3, 0, 75, 'Korell' ) ) ),
	'Gladbach verliert 1:3'                         => array( false, array( 1, 0 ), array( 3, 1 ), array( array( 1, 0, 20 ) ) ),
	'Raus in der Verlängerung'                      => array( false, array( 0, 0 ), array( 1, 0 ), array( array( 1, 0, 100 ) ), array( 'pokal' => true, 'zusatz' => 'n. V.', 'dauer' => 120 ) ),
	'Weiter nach Elfmeterschießen'                  => array( true, array( 0, 0 ), array( 4, 2 ), array(), array( 'pokal' => true, 'zusatz' => 'n. E.' ) ),
);
$pruefe( 'Spielzettel: Überschriften', array_values( array_map( fn( $z ) => str_replace( "\u{a0}", ' ', dct_zettel_titel( $zettel( ...$z ) ) ), $titel ) ), array_keys( $titel ) );
$vom = fn( $jahr, $adresse ) => str_replace( "\u{a0}", ' ', dct_zettel_titel( dct_zettel_frueher( $jahr, true )[ $adresse ] ) );
// Spiele, die mit ihrem Tag im Satz stehen, führen zum Spielzettel.
$links = fn( $text, $jahre = null ) => preg_replace( '~<a class="im-satz" href="[^"]*/([^/"]+/[^/"]+)/">([^<]*)</a>~', '[$1|$2]', html_entity_decode( str_replace( "\u{a0}", ' ', dct_mit_spielen( $text, $jahre ) ), ENT_QUOTES, 'UTF-8' ) );
$pruefe(
	'Spiele im Satz sind verlinkt',
	array( $links( 'Endstand 5:0 gegen Tasmania Berlin, 21. August 1965' ), $links( 'Davor war es ein 8:0 gegen Viersen am 30. Juli 1977.' ), $links( 'Den letzten Sieg gegen Bayern gab es am 18. Februar 2023, ein 3:2.' ), $links( 'Am 2. August 1965 war <b>nichts</b>.' ), $links( 'Am 1. März 2015 starb er.', array( 1979 ) ) ),
	array( 'Endstand [1965-66/gladbach-tasmania-berlin|5:0 gegen Tasmania Berlin, 21. August 1965]', 'Davor war es ein [1977-78/pokal-viersen-gladbach|8:0 gegen Viersen am 30. Juli 1977].', 'Den letzten Sieg gegen Bayern gab es am [2022-23/gladbach-bayern|18. Februar 2023], ein 3:2.', 'Am 2. August 1965 war <b>nichts</b>.', 'Am 1. März 2015 starb er.' )
);
$absatz = fn( $html ) => preg_replace( '~<a class="im-satz" href="[^"]*/([^/"]+/[^/"]+)/">([^<]*)</a>~', '[$1|$2]', dct_spiele_im_absatz( $html ) );
$pruefe(
	'Spiele im Absatz brauchen den Gegner oder das Ergebnis',
	array( $absatz( 'Köln musste am 29. April 1978 zu St. Pauli. Gladbach empfing Dortmund.' ), $absatz( 'Am 29. April 1978 siegt <b>Gladbach</b> 12:0.' ), $absatz( 'Am 29. April 1978 heiratet er.' ), $absatz( '<a href="/x/">Dortmund, 29. April 1978</a>' ) ),
	array( 'Köln musste am 29. April 1978 zu St. Pauli. Gladbach empfing Dortmund.', 'Am [1977-78/gladbach-dortmund|29. April 1978] siegt <b>Gladbach</b> 12:0.', 'Am 29. April 1978 heiratet er.', '<a href="/x/">Dortmund, 29. April 1978</a>' )
);
$pruefe( 'Auch Namen mit Bindestrich und Schützen ohne Ligator haben einen Link', array( substr_count( dct_namen_satz( 'Klaus-Dieter Sieloff traf, Hans-Jürgen Wittkamp auch.' ), '<a class="wer"' ), str_contains( dct_elfer_schuetze( 'Eberl', 1999 ), '/max-eberl/' ), dct_elfer_schuetze( 'Niemand', 1999 ) ), array( 2, true, 'Niemand' ) );
$pruefe( 'Heynckes ist für Rahn der Trainer, für Netzer der Mitspieler', array( in_array( 'Jupp Heynckes', dct_namen_trainer( dct_gladbacher()['uwe-rahn'] ), true ), in_array( 'Jupp Heynckes', dct_namen_trainer( dct_gladbacher()['guenter-netzer'] ), true ) ), array( true, false ) );
$pruefe( 'Spielzettel: So hoch gewann Gladbach zuletzt, der Europapokal zählt mit', array( $vom( 1970, 'gladbach-oberhausen' ), $vom( 1966, 'gladbach-schalke' ) ), array( 'Netzer trifft doppelt', 'Drei Mann treffen dreimal' ) );
$pruefe( 'Spielzettel: Überschriften nennen die Schützen', array( $vom( 1977, 'gladbach-dortmund' ), $vom( 1984, 'gladbach-braunschweig' ), $vom( 1982, 'bielefeld-gladbach' ), $vom( 1973, 'europa-gladbach-ac-mailand' ), $vom( 1977, 'hsv-gladbach' ), $vom( 1972, 'gladbach-bochum' ) ), array( 'Heynckes trifft fünfmal', '10:0, so hoch gewann Gladbach zuletzt 1978', 'Lienen trifft doppelt gegen Gladbach', 'Das einzige Tor ist ein Eigentor', 'Fünf Tore in 14 Minuten', 'Sechs Tore, sechs Torschützen' ) );
$pruefe( 'Spielzettel: Schott Mainz ist nicht Mainz 05', array( dct_archiv_verein( 'Schott Mainz' ), dct_archiv_verein( 'FSV Mainz 05' ), dct_archiv_verein( 'Viktoria Köln' ), dct_archiv_verein( '1. FC Köln' ) ), array( '', 'Mainz', '', 'Köln' ) );
$pruefe( 'Pokalgegner: „Nürnberg Amateure“ sind nicht Nürnberg, „Arminia Hannover“ ist nicht Hannover', array_values( array_filter( array_unique( array_column( dct_pokal(), 'gegner' ) ), fn( $n ) => ! in_array( dct_archiv_verein( $n ), array( '', $n ), true ) ) ), array() );
$pruefe( 'Blättern: Die Richtung wird vorgelesen', array( wp_strip_all_tags( dct_blatt_link( -1, '/a/', 'Köln' ) ), wp_strip_all_tags( dct_blatt_link( 1, '/b/', 'Bremen' ) ), dct_blatt_link( 1 ) ), array( 'Zurück: Köln', 'Weiter: Bremen', '<span></span>' ) );
$frueher = array_combine( range( DCT_ZETTEL_AB, 2025 ), array_map( fn( $j ) => array_filter( dct_zettel_frueher( $j ), fn( $z ) => ! $z['pokal'] ), range( DCT_ZETTEL_AB, 2025 ) ) );
$pruefe( 'Spielzettel seit 2009: 34 je Saison, der Gegner heißt in jeder Adresse gleich', array( array_unique( array_map( 'count', $frueher ) ), array_filter( array_keys( array_merge( ...array_values( $frueher ) ) ), fn( $k ) => ! preg_match( '/^(gladbach-[a-z-]+|[a-z-]+-gladbach)$/', $k ) ) ), array( array( DCT_ZETTEL_AB => 34 ), array() ) );
$pruefe( 'Spielzettel seit 2009: Platz nach dem Spieltag wie im Spielarchiv', array_filter( $frueher, fn( $l, $j ) => array_map( fn( $z ) => $z['tabelle']['nachher'][0], array_values( $l ) ) !== dct_spielzeit( $j )['plaetze'], ARRAY_FILTER_USE_BOTH ), array() );
$pruefe( 'Spielzettel seit 2009: Punkte passen zum Ergebnis', array_filter( array_merge( ...array_map( 'array_values', $frueher ) ), fn( $z ) => $z['tabelle']['nachher'][1] - ( $z['tabelle']['vorher'][1] ?? 0 ) !== array( 'S' => 3, 'U' => 1, 'N' => 0 )[ dct_ausgang( $z )[0] ] ), array() );
$pruefe( 'Spielzettel seit 2009: Torfolge endet beim Ergebnis', array_filter( array_merge( ...array_map( 'array_values', $frueher ) ), fn( $z ) => $z['lauf'] && end( $z['lauf'] )[5] !== implode( ':', $z['tore'] ) ), array() );
$pruefe( 'Spielzettel seit 2009: jeder hat eine Überschrift', array_filter( array_merge( ...array_map( 'array_values', $frueher ) ), fn( $z ) => strlen( dct_zettel_titel( $z ) ) < 10 ), array() );
// Spielzettel zu allen Pflichtspielen seit 1965
$je    = array_combine( range( 1965, 2025 ), array_map( 'dct_zettel_frueher', range( 1965, 2025 ) ) );
$alte  = array_merge( ...array_map( 'array_values', array_values( $je ) ) );
$wege  = array_merge( ...array_map( fn( $j, $l ) => array_map( fn( $k ) => "$j/$k", array_keys( $l ) ), array_keys( $je ), $je ) );
$nenne = fn( $z ) => $z['jahr'] . ' ' . dct_zettel_paarung( $z ) . ' ' . dct_zettel_stand( $z );
$fertig = count( array_filter( dct_alle_spiele(), fn( $s ) => empty( $s['laeuft'] ) ) );
$pruefe( 'Spielzettel seit 1965: einer je Pflichtspiel, jede Adresse nur einmal', array( count( $alte ), count( array_unique( $wege ) ) ), array_fill( 0, 2, $fertig + count( array_filter( dct_pokal(), fn( $s ) => $s['saison'] >= 1965 && $s['saison'] < 2026 ) ) + count( dct_extraspiele() ) ) );
$pruefe( 'Spielzettel seit 1965: Adressen nur aus Kleinbuchstaben, Ziffern und Strichen', array_filter( $wege, fn( $w ) => ! preg_match( '~^\d{4}/(pokal-|europa-|relegation-|ligapokal-|weltpokal-|supercup-)?(gladbach-[a-z0-9-]+|[a-z0-9-]+-gladbach)(-wiederholung)?$~', $w ) ), array() );
$pruefe( 'Spielzettel seit 1965: Torfolge endet beim Ergebnis und läuft vorwärts', array_map( $nenne, array_filter( $alte, fn( $z ) => $z['lauf'] && ( end( $z['lauf'] )[5] !== implode( ':', $z['tore'] ) || array_filter( array_keys( $z['lauf'] ), fn( $i ) => $i && array( ! $z['lauf'][ $i - 1 ][1], $z['lauf'][ $i - 1 ][0] ) > array( ! $z['lauf'][ $i ][1], $z['lauf'][ $i ][0] ) ) ) ) ), array() );
$pruefe( 'Spielzettel seit 1965: Minuten ergeben immer das ganze Spiel', array_map( $nenne, array_filter( $alte, fn( $z ) => null !== $z['lauf'] && array_sum( dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $z ), $z['dauer'] ) ) ) !== $z['dauer'] ) ), array() );
$pruefe( 'Spielzettel seit 1965: So viele haben eine Torfolge', array( count( array_filter( $alte, fn( $z ) => ! $z['pokal'] && null !== $z['lauf'] ) ), count( array_filter( $alte, fn( $z ) => $z['pokal'] && null !== $z['lauf'] ) ) ), array( 2077, 382 ) );
$eng = array();
foreach ( array_filter( $alte, fn( $z ) => $z['lauf'] && count( $z['lauf'] ) > 6 ) as $z ) {
	preg_match_all( '/--l:([\d.]+)".*?<\/div>/s', dct_zettel_uhr( $z ), $m, PREG_SET_ORDER );
	foreach ( $m as $teil ) {
		preg_match_all( '/top:([\d.-]+)%/', $teil[0], $n );
		$orte = array_map( fn( $x ) => $x * $teil[1] / 100, $n[1] );
		foreach ( $orte as $k => $y ) {
			if ( $y < 3.1 || $y > $teil[1] - 3.1 || ( $k && $y - $orte[ $k - 1 ] < 7.5 ) ) {
				$eng[] = $z['gegner'] . ' ' . wp_date( 'j.n.Y', $z['zeit'] );
			}
		}
	}
}
$pruefe( 'Spielzettel: Ging es in die Verlängerung, stand es nach 90 Minuten unentschieden', array_values( array_map( fn( $z ) => $z['gegner'] . ' ' . wp_date( 'j.n.Y', $z['zeit'] ), array_filter( $alte, fn( $z ) => $z['dauer'] > 90 && $z['lauf'] && array_sum( array_map( fn( $t ) => $t[0] > 90 ? 0 : ( $t[2] ? 1 : -1 ), $z['lauf'] ) ) ) ) ), array() );
$pruefe( 'Spielzettel: Auch bei sieben und mehr Toren in einer Hälfte steht kein Tor auf dem anderen oder auf der Pause', $eng, array() );
$pruefe( 'Spielzettel seit 1965: Namen der Torschützen sehen aus wie Namen', array_values( array_unique( array_filter( array_merge( ...array_map( fn( $z ) => array_map( fn( $t ) => dct_zettel_schuetze( $z, $t ), $z['lauf'] ?? array() ), $alte ) ), fn( $n ) => ! preg_match( '/^(\p{Lu}\. ?)?[\p{L}’\' .-]*\p{L}$/u', $n ) ) ) ), array() );
$wer = fn( $l ) => array_count_values( $l );
$anders = array();
foreach ( dct_alle_spiele() as $s ) {
	$z = array_values( array_filter( $je[ dct_spielzeit_von( (int) wp_date( 'Ymd', $s['datum'] ) ) ] ?? array(), fn( $z ) => ! $z['pokal'] && $z['zeit'] === $s['datum'] && ! empty( $z['fertig'] ) && $z['lauf'] ) )[0] ?? null;
	if ( $z && preg_match_all( '/(\D+?) (\d[^;]*)(?:; |$)/u', $s['schuetzen'], $t, PREG_SET_ORDER ) ) {
		$da   = array();
		$hier = array();
		foreach ( $t as $x ) {
			$da[ $x[1] ] = count( explode( ', ', $x[2] ) );
		}
		foreach ( $z['lauf'] as $x ) {
			$name = 'Eigentor' === $x[4] ? 'Eigentor' : $x[3];
			$hier = $x[2] === $z['heim'] ? array_merge( $hier, array( $name => ( $hier[ $name ] ?? 0 ) + 1 ) ) : $hier;
		}
		ksort( $da );
		ksort( $hier );
		if ( $da !== $hier ) {
			$anders[] = $nenne( $z ) . ': ' . implode( ', ', array_keys( $da ) ) . ' / ' . implode( ', ', array_keys( $hier ) );
		}
	}
}
$pruefe( 'Spielzettel seit 1965: Torschützen wie im Spielarchiv', $anders, array() );
$pruefe( 'Spielzettel seit 1965: Trainer wie in den Aufstellungen', array_values( array_filter( array_map( fn( $z ) => empty( $z['elf'][1] ) || str_contains( wp_strip_all_tags( dct_bank_am( $z['zeit'] ) ), $z['elf'][1] ) ? '' : $nenne( $z ), $alte ) ) ), array() );
$pruefe( 'Spielarchiv: Zu jedem Spiel mit Toren stehen alle Torschützen', array_map( fn( $s ) => wp_date( 'j.n.Y', $s['datum'] ) . ' ' . $s['schuetzen'], array_values( array_filter( dct_alle_spiele(), fn( $s ) => $s['tore'] && ( $s['schuetzen'] ? preg_match( '/\d/', $s['schuetzen'] ) : empty( $s['laeuft'] ) ) && preg_match_all( '/\d+(\+\d+)?/', $s['schuetzen'] ) !== $s['tore'] ) ) ), array() );
$pruefe( 'Spielarchiv: Minuten in der Nachspielzeit', dct_archiv_tore( 'Heynckes 1, 12 E; Kulik 45+2, 94' ), 'Heynckes (1., 12. per Elfmeter), Kulik (45.+2, 90.+4)' );
$kopf = array_map( 'dct_zettel_kurztitel', $alte );
$pruefe( 'Spielzettel seit 1965: Titel höchstens 62 Zeichen und jeder nur einmal', array( array_filter( $kopf, fn( $t ) => mb_strlen( $t ) > 62 ), count( array_unique( $kopf ) ) ), array( array(), count( $alte ) ) );
$pruefe( 'Spielzettel seit 1965: Im Suchtitel steht Europapokal', array( array_filter( $kopf, fn( $t ) => preg_match( '/Landesmeister|Pokalsieger/', $t ) ), in_array( 'Gladbach gegen Inter Mailand 7:1, Europapokal 1971/72', $kopf, true ) ), array( array(), true ) );
$pruefe( 'Spielzettel seit 1965: Beschreibungen mit 120 bis 155 Zeichen, Vereinsname und Jahr', array_map( $nenne, array_filter( $alte, fn( $z ) => ( $b = dct_zettel_beschreibung( $z ) ) && ( mb_strlen( $b ) < 120 || mb_strlen( $b ) > 155 || ! str_contains( $b, 'Borussia Mönchengladbach' ) || ! str_contains( $b, wp_date( 'Y', $z['zeit'] ) ) ) ) ), array() );
$wort = array_map( fn( $z ) => str_replace( array( "\u{a0}", "\u{2060}" ), array( ' ', '' ), html_entity_decode( wp_strip_all_tags( dct_zettel_bericht( $z ) ), ENT_QUOTES, 'UTF-8' ) ), $alte );
$pruefe( 'Spielberichte: zu jedem Spiel einer, keiner doppelt', array( count( array_filter( $wort ) ), count( array_unique( $wort ) ) ), array( count( $alte ), count( $alte ) ) );
$pruefe( 'Spielberichte: So viele Tore, wie das Ergebnis sagt', array_map( $nenne, array_filter( $alte, fn( $z ) => $z['lauf'] && preg_match_all( '/\d+\.(\+\d+)?(?=[,) ])/', implode( ' ', array_map( fn( $n ) => strrchr( $n, '(' ), array_merge( ...dct_zettel_schuetzen( $z, true ), ...dct_zettel_schuetzen( $z, false ) ) ) ) ) !== array_sum( $z['tore'] ) ) ), array() );
$satz = fn( $tag ) => $wort[ array_key_first( array_filter( $alte, fn( $z ) => wp_date( 'Ymd', $z['zeit'] ) === (string) $tag ) ) ];
$pruefe( 'Spielberichte im Wortlaut', array_map( $satz, array( 20151205, 19860412, 19780429, 19730623, 19710403, 20110525, 19700307, 19791201 ) ), array(
	'Borussia Mönchengladbach gewann am 5. Dezember 2015 in der Bundesliga zu Hause 3:1 gegen Bayern. Für Gladbach trafen Wendt (54.), Stindl (66.) und Johnson (68.), für Bayern traf Ribéry (81.). Das Rückspiel am 30. April 2016 endete 1:1. Nach dem 15. Spieltag stand Gladbach auf Platz 3, am Ende der Saison 2015/16 auf Platz 4.',
	'Borussia Mönchengladbach verlor am 12. April 1986 in der Bundesliga auswärts 1:3 gegen Leverkusen. Für Gladbach traf Rahn (74.), für Leverkusen trafen Zechel (32.) und Waas (56.), dazu kam ein Eigentor von Winkhold (28.). Zur Pause lag Gladbach 0:2 zurück. Das Hinspiel am 9. November 1985 war 2:2 ausgegangen. Nach dem 31. Spieltag stand Gladbach auf Platz 3, am Ende der Saison 1985/86 auf Platz 4.',
	'Borussia Mönchengladbach gewann am 29. April 1978 in der Bundesliga zu Hause 12:0 gegen Dortmund. Für Gladbach trafen Heynckes (1., 12., 32., 59., 77.), Nielsen (13., 61.), Del’Haye (22., 66.), Wimmer (38.), Lienen (87.) und Kulik (90.). Zur Pause führte Gladbach 6:0. Das Hinspiel am 3. Dezember 1977 war 3:3 ausgegangen. Es war das letzte Ligaspiel der Saison 1977/78. Gladbach beendete sie auf Platz 2.',
	'Borussia Mönchengladbach gewann am 23. Juni 1973 im Finale des DFB-Pokals in Düsseldorf 2:1 nach Verlängerung gegen Köln. Für Gladbach trafen Wimmer (24.) und Netzer (94.), für Köln traf Neumann (40.). Zur Pause stand es 1:1.',
	'Das Bundesligaspiel zwischen Borussia Mönchengladbach und Bremen am 3. April 1971 wurde nach dem Pfostenbruch mit 0:2 gewertet. Auf dem Platz hatte es 1:1 gestanden: Köppel (7.) traf für Gladbach, Hasebrink (17.) für Bremen. Das Hinspiel am 7. Oktober 1970 war 1:1 ausgegangen. Danach stand Gladbach auf Platz 1, am Ende der Saison 1970/71 war die Mannschaft Deutscher Meister.',
	'Borussia Mönchengladbach spielte am 25. Mai 2011 im Rückspiel der Relegation auswärts 1:1 gegen Bochum. Für Gladbach traf Reus (72.), für Bochum zählte ein Eigentor von Nordtveit (24.). Zur Pause lag Gladbach 0:1 zurück.',
	'Borussia Mönchengladbach gewann am 7. März 1970 in der Bundesliga auswärts 1:0 gegen Duisburg. Für Gladbach traf le Fevre (17.). Das Hinspiel hatte Gladbach am 15. Oktober 1969 mit 4:1 gewonnen. Danach stand Gladbach auf Platz 1, am Ende der Saison 1969/70 war die Mannschaft Deutscher Meister.',
	'Borussia Mönchengladbach verlor am 1. Dezember 1979 in der Bundesliga auswärts 0:4 gegen Stuttgart. Für Stuttgart trafen Müller (1.), Volkert (24. und 88., beide per Elfmeter) und Kelsch (72.). Zur Pause lag Gladbach 0:2 zurück. Das Rückspiel am 17. Mai 1980 endete 1:1. Nach dem 15. Spieltag stand Gladbach auf Platz 8, am Ende der Saison 1979/80 auf Platz 7.',
) );
// Am grünen Tisch: Beide Spiele erzählen ihren eigenen Verlauf, gezählt werden diese Tore nirgends. Lange stand der Pfostenbruch auch auf der Seite gegen Karlsruhe.
$tisch = array_combine( array( 19710403, 19930911 ), array_map( fn( $tag ) => array_values( array_filter( $alte, fn( $z ) => wp_date( 'Ymd', $z['zeit'] ) === (string) $tag ) )[0], array( 19710403, 19930911 ) ) );
$seite = array_map( function ( $z ) {
	ob_start();
	get_template_part( 'teile/spielzettel', null, array( 'zettel' => $z + array( 'kurz' => dct_zettel_kurz( $z ) ) ) );
	return preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( preg_replace( '/<[^>]+>/', ' ', ob_get_clean() ) ), ENT_QUOTES, 'UTF-8' ) );
}, $tisch );
$pruefe( 'Am grünen Tisch: Der Pfostenbruch endet mit dem Abbruch beim 1:1, die Kastanie steht nur bei Karlsruhe', array(
	array_map( fn( $w ) => str_contains( $seite[19710403], $w ), array( '10 Minuten in Führung', '78 Minuten unentschieden', '1:0 Köppel 7. Minute 1:1 Hasebrink 17. Minute', 'Abbruch 1:1', 'Kastanie', 'Abpfiff' ) ),
	array_map( fn( $w ) => str_contains( $seite[19930911], $w ), array( 'Warum das 5:3 nicht zählte', 'Pflipsen (115.) zum 4:3 und Peter Wynhoff (119.) zum 5:3', 'Schiedsrichter Manfred Harder', 'Torpfosten' ) ),
	array_filter( $alte, fn( $z ) => null === $z['lauf'] && ! dct_zettel_tisch( $z ) && ! dct_ist_sonderspiel( $z ) ),
	array_column( $tisch, 'lauf' ),
), array( array( true, true, true, true, false, false ), array( true, true, true, false ), array(), array( null, null ) ) );
// Ligapokal, Weltpokal und Supercup
$t_so = array_filter( $alte, 'dct_ist_sonderspiel' );
$pruefe( 'Sonderspiele: elf im Ligapokal, zwei im Weltpokal, eins im Supercup, alle mit Überschrift und Satz', array( array_count_values( array_column( $t_so, 'wett' ) ), array_filter( $t_so, fn( $z ) => '' === dct_zettel_titel( $z ) || '' === $z['satz'] ) ), array( array( 'Ligapokal' => 11, 'Weltpokal' => 2, 'Supercup' => 1 ), array() ) );
$pruefe( 'Sonderspiele: Nur zu den fünf Gruppenspielen mit Toren fehlen die Torschützen, das 0:0 braucht keine', array_values( array_map( fn( $z ) => $z['gegner'] . ' ' . $z['tore'][0] . ':' . $z['tore'][1], array_filter( $t_so, fn( $z ) => null === $z['lauf'] && ! dct_zettel_tisch( $z ) ) ) ), array( 'Rot-Weiss Essen 0:1', 'Schwarz-Weiß Essen 0:6', 'Duisburg 3:3', 'Schwarz-Weiß Essen 3:1', 'Rot-Weiss Essen 1:1' ) );
$pruefe( 'Sonderspiele: Steht nur der Monat da, nennt keine Zeile einen Tag', array_filter( $t_so, fn( $z ) => ! $z['sicher'] && ( preg_match( '/\d\. \pL/u', dct_zettel_tag( $z ) . dct_zettel_bericht( $z ) ) || in_array( 'Alle Spiele an einem', array_map( fn( $w ) => mb_substr( $w[1], 0, 20 ), dct_zettel_wege( $z ) ), true ) ) ), array() );
$pruefe( 'Sonderspiele: Die Suche findet sie ohne Jahr, das Endspiel zuerst, und die ewige Tabelle steht vor der heutigen', array_map( fn( $q ) => dct_suche_treffer( $q )[0][1] ?? '', array( 'Boca', 'Weltpokal', 'Supercup', 'Ligapokal', 'ewige Tabelle' ) ), array( 'Gladbach gegen Boca Juniors 0:3', 'Gladbach gegen Boca Juniors 0:3', 'Dortmund gegen Gladbach 1:0', 'HSV gegen Gladbach 4:0', dct_seite_url( 'ewige-tabelle' ) ? 'Ewige Tabelle' : ( dct_suche_treffer( 'ewige Tabelle' )[0][1] ?? '' ) ) );
$pruefe( 'Sonderspiele: Sie stehen nicht in Torschützenlisten und Rekorden, und Schwarz-Weiß Essen ist nicht Rot-Weiss Essen', array( count( array_filter( dct_tor_liste(), fn( $t ) => in_array( dct_tag( $t['zeit'] ), array( 19730116, 19780321, 19780801 ), true ) ) ), dct_archiv_verein( 'Schwarz-Weiß Essen' ), dct_archiv_verein( 'Rot-Weiss Essen' ) ), array( 0, '', 'Essen' ) );
$such = fn( $tag ) => str_replace( "\u{a0}", ' ', dct_zettel_beschreibung( array_values( array_filter( $alte, fn( $z ) => wp_date( 'Ymd', $z['zeit'] ) === (string) $tag ) )[0] ) );
$pruefe( 'Beschreibungen: Zwischenstände, sonst Minuten, sonst nur Namen, Heimteam zuerst', array_map( $such, array( 20151205, 20020309, 19701107 ) ), array(
	'Borussia Mönchengladbach gegen Bayern 3:1 am 5. Dezember 2015. Tore: 1:0 Wendt (54.), 2:0 Stindl (66.), 3:0 Johnson (68.), 3:1 Ribéry (81.). Mit Tabelle.',
	'Dortmund gegen Borussia Mönchengladbach 3:1 am 9. März 2002. Tore: Amoroso (63. per Elfmeter), Koller (77.), Eigentor Nielsen (10.); Eigentor Dedê (48.).',
	'Hertha gegen Borussia Mönchengladbach 4:2 am 7. November 1970. Tore: Weber, Steffenhagen, Horr, Varga; Laumen, Heynckes. Dazu: Verlauf und Tabelle.',
) );
// Das Bild zum Verschicken: Der letzte Zwischenstand ist das Ergebnis, die Minuten laufen vorwärts, jedes Spiel hat eins.
$bild = array_map( 'dct_spielbild_angaben', $alte );
$pruefe( 'Spiel als Bild: Zu jedem Spiel gibt es eins, Tore und Ergebnis passen zusammen', array_map( $nenne, array_intersect_key( $alte, array_filter( $bild, function ( $d ) {
	$minuten = array_column( $d['tore'] ?? array(), 0 );
	$sortiert = $minuten;
	sort( $sortiert );
	return ! $d || $minuten !== $sortiert || $minuten && end( $d['tore'] )[1] !== ( $d['heim'] ? 1 : -1 ) * ( $d['stand'][0] - $d['stand'][1] ) || array() === $d['tore'] && array_sum( $d['stand'] );
} ) ) ), array() );
$pruefe( 'Spielzettel seit 1965: jeder hat eine Überschrift', array_map( $nenne, array_filter( $alte, fn( $z ) => mb_strlen( dct_zettel_titel( $z ) ) < 3 ) ), array() );
$plan = array( wp_insert_post( array( 'post_status' => 'draft', 'post_title' => 'Entwurf', 'post_category' => array( get_category_by_slug( 'kull' )->term_id ) ) ) );
update_post_meta( $plan[0], 'fd_tag', '1985-11-27' );
$real = array_values( array_filter( $alte, fn( $z ) => '19851127' === wp_date( 'Ymd', $z['zeit'] ) ) )[0];
$da   = get_posts( array( 'post_status' => 'publish', 'meta_key' => 'fd_tag', 'meta_value' => '1985-11-27' ) )[0]->ID ?? null; // phpcs:ignore WordPress.DB.SlowDBQuery
$pruefe( 'Große Spiele: Eine geplante Geschichte hält das Spiel aus dem Index, noch ohne Link', array( dct_zettel_im_index( $real ), dct_zettel_geschichte( $real )->ID ?? null, in_array( dct_zettel_url( $real, 1985 ), dct_zettel_grosse(), true ) ), array( false, $da, false ) );
wp_delete_post( $plan[0], true );
$im   = array_values( array_map( fn( $z ) => dct_zettel_url( $z, $z['jahr'] ), array_filter( $alte, 'dct_zettel_im_index' ) ) );
$groß = dct_zettel_grosse();
sort( $im );
sort( $groß );
$pruefe( 'Große Spiele: Robots und Sitemap meinen dieselben, 50 bis 80, alle mit Torfolge', array( $im, count( $im ) >= 50 && count( $im ) <= 80, count( array_unique( DCT_ZETTEL_GROSS ) ), array_diff( DCT_ZETTEL_GROSS, array_map( fn( $z ) => (int) wp_date( 'Ymd', $z['zeit'] ), array_filter( $alte, fn( $z ) => null !== $z['lauf'] ) ) ) ), array( $groß, true, count( DCT_ZETTEL_GROSS ), array() ) );
$pruefe( 'Deine Spiele: abweichende Adressen führen zu einem Spielzettel', array_filter( dct_dein_anders(), fn( $w ) => ! dct_zettel_gibt( (int) $w, substr( strstr( $w, '/' ), 1 ) ) ), array() );
$pruefe( 'Namen: Akzente und Vornamen', array_map( 'dct_schuetze', array( 'H. Tabakovic', 'Perisic, Ivan', 'De Jong', 'Kevin de Bruyne', 'castro' ) ), array( 'Tabaković', 'Perišić', 'de Jong', 'de Bruyne', 'Castro' ) );
$d  = dct_saison();
$al = $d ? dct_zettel( $d['jahr'] ) : array();
if ( $al ) {
	$pruefe( 'Spielzettel: einer je beendetem Spiel', count( $al ), count( array_filter( $d['spiele'], fn( $s ) => $s['tore'] ) ) );
	$pruefe( 'Spielzettel: Minuten ergeben immer das ganze Spiel', array_filter( $al, fn( $z ) => null !== $z['lauf'] && array_sum( dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $z ), $z['dauer'] ) ) ) !== $z['dauer'] ), array() );
	$liga  = array_filter( $al, fn( $z ) => ! $z['pokal'] && $z['tabelle'] );
	$kette = array_values( $liga );
	$pruefe( 'Spielzettel: Jeder Spieltag beginnt, wo der vorige aufhörte', array_filter( array_keys( $kette ), fn( $i ) => $i && $kette[ $i ]['nummer'] === $kette[ $i - 1 ]['nummer'] + 1 && $kette[ $i ]['tabelle']['vorher'] !== $kette[ $i - 1 ]['tabelle']['nachher'] ), array() );
	$pruefe( 'Spielzettel: Punkte passen zum Ergebnis', array_filter( $liga, fn( $z ) => $z['tabelle']['vorher'] && $z['tabelle']['nachher'][1] - $z['tabelle']['vorher'][1] !== dct_punkte( ...( $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] ) ) ) ), array() );
	$kurz = $d['jahr'] . '-' . sprintf( '%02d', ( $d['jahr'] + 1 ) % 100 ) . '/' . array_key_last( $al );
	$pruefe( 'Spielzettel: Adresse führt zum richtigen Spiel', array( dct_zettel_finden( $kurz )['zeit'], dct_zettel_finden( '2026-28/x' ), dct_zettel_finden( '../x' ) ), array( end( $al )['zeit'], null, null ) );
	if ( isset( $al['gladbach-dortmund'] ) && dct_duelle_seite() ) {
		$pruefe( 'Suche: „bvb“ findet auch den Spielzettel, „Fortuna Köln“ keinen', array_map( fn( $q ) => array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Spielzettel' === $t[0] ), 1 ), array( 'bvb', 'Fortuna Köln' ) ), array( array( 'Gladbach gegen Dortmund ' . dct_zettel_stand( $al['gladbach-dortmund'] ) ), array() ) );
	}
	$k = dct_tb_moeglich() ? dct_tb_angaben( get_page_by_path( 'saison' ), $kurz ) : null;
	if ( $k ) {
		$pruefe( 'Vorschaubild: Spielzettel', array( str_starts_with( $k['name'], 'spiel-' . $d['jahr'] . '-' . array_key_last( $al ) ), imagesx( dct_tb_karte( $k ) ) ), array( true, 1200 ) );
	}
}
// Spielzettel vor dem Anpfiff: Chancen, Abstiegsgefahr und Vergleich gegen die Rechnung und die Tabelle gehalten
$summe = array_map( fn( $c ) => round( array_sum( $c ), 6 ), array( dct_spiel_chancen( 1.4, 1.4 ), dct_spiel_chancen( .6, 3.4 ) ) );
$gleich = dct_spiel_chancen( 1.4, 1.4 );
$pruefe( 'Chancen: ergeben zusammen eins, gleich starke Teams gleich viel', array( $summe, abs( $gleich[0] - $gleich[2] ) < .000001 ), array( array( 1.0, 1.0 ), true ) );
$bald = dct_zettel_kommende();
// Jedes kommende Spiel zeigt das Stadion, in dem es stattfindet, und zwei Heimspiele hintereinander nie dasselbe Foto.
$ort_foto = array_map( fn( $z ) => array( (bool) $z['heim'], dct_vorschau_ort_foto( $z )[0] ?? '', dct_vorschau_ort_foto( array( 'nummer' => $z['nummer'] + 2 ) + $z )[0] ?? '' ), array_filter( $bald, fn( $z ) => ! $z['offen'] ) );
$pruefe( 'Kommende Spiele: Zu Hause ist das Foto aus dem Borussia-Park, auswärts nie, und im Heimspiel danach ein anderes', dct_lager() ? array_keys( array_filter( $ort_foto, fn( $f ) => $f[0] ? 'borussia-park' !== ( dct_lager()[ $f[1] ]['wo'] ?? '' ) || $f[1] === $f[2] : $f[1] && 'borussia-park' === dct_lager()[ $f[1] ]['wo'] ) ) : array(), array() );
$pruefe( 'Kommende Spiele: Die Fotos vom Borussia-Park gibt es, und keins heißt nach einem Spieler', dct_lager() ? array_filter( array_merge( ...array_values( DCT_VORSCHAU_PARK ) ), fn( $k ) => 'borussia-park' !== ( dct_lager()[ $k ]['wo'] ?? '' ) || dct_lager()[ $k ]['b'] < 900 || ! empty( dct_lager()[ $k ]['wer'] ) ) : array(), array() );
if ( $bald ) {
	$vor = array_values( array_filter( get_posts( array( 'category_name' => 'vorbericht', 'numberposts' => 20 ) ), fn( $p ) => str_contains( get_the_title( $p ), 'Bayern' ) ) )[0] ?? null;
	if ( $vor ) {
		$am = get_post_timestamp( $vor );
		$pruefe( 'Vorbericht: gehört zum Spiel, wenn der Gegner im Titel steht und das Spiel bald folgt', array( dct_vorbericht( 'Bayern', $am + DAY_IN_SECONDS ), dct_vorbericht( 'Bayern', $am + 20 * DAY_IN_SECONDS ), dct_vorbericht( 'Meppen', $am + DAY_IN_SECONDS ) ), array( array( get_permalink( $vor ), 'Zum Vorbericht' ), array( '', '' ), array( '', '' ) ) );
		$sp = dct_beitrag_spiel( $vor );
		$dc = get_posts( array( 'category_name' => 'datencheck', 'numberposts' => 1 ) )[0] ?? null;
		$pruefe( 'Vorbericht: Kasten zum richtigen Spiel, in anderen Rubriken keiner', array( $sp['gegner'] ?? '', $sp && $sp['zeit'] > $am && $sp['zeit'] < $am + 14 * DAY_IN_SECONDS, substr_count( dct_spielkasten( $vor ), 'class="spielkasten"' ), $dc ? dct_spielkasten( $dc ) : '' ), array( 'Bayern', true, 1, '' ) );
	}
	$pruefe( 'Vorschau: das nächste Spiel ist dabei, kein gespieltes', array( current( array_filter( $bald, fn( $s ) => ! $s['offen'] ) )['zeit'] ?? 0, array_filter( $bald, fn( $s ) => $s['tore'] ) ), array( dct_naechstes_spiel()['zeit'], array() ) );
	$p = dct_prognose();
	foreach ( $bald as $kurz => $s ) {
		$c = dct_vorschau_chancen( $s );
		if ( ! $c ) {
			continue;
		}
		// Gewichtet man die Gefahr nach jedem Ausgang mit seiner Chance, muss die Gefahr von heute herauskommen.
		$probe = $c['ab'] ? array_sum( array_map( fn( $a, $b ) => $a / 100 * $b, $c['chancen'], $c['ab'] ) ) : $c['jetzt'];
		$pruefe( "Vorschau $kurz: Chancen ergeben 100 und passen zur Abstiegsrechnung", array( array_sum( $c['chancen'] ), abs( $probe - $c['jetzt'] ) < .015 ), array( 100, true ) );
		$z = dct_zettel_finden( $d['jahr'] . '-' . sprintf( '%02d', ( $d['jahr'] + 1 ) % 100 ) . '/' . $kurz );
		$titel = dct_zettel_suchtitel( $z );
		$pruefe( "Vorschau $kurz: Suchtitel kurz genug, mit Termin ($titel)", array( mb_strlen( $titel ) < 66, (bool) preg_match( '/ (am \d+\. \p{L}+ 20\d\d|am \d+\. Spieltag \d{4}\/\d\d|im DFB-Pokal): (Chancen und Form|Form und Duelle)$/u', str_replace( "\u{a0}", ' ', $titel ) ) ), array( true, true ) );
		$pruefe( "Vorschau $kurz: Adresse und Titel", array( $z['zeit'], str_contains( dct_zettel_url( $s ), $kurz ) ), array( $s['zeit'], true ) );
		$v = dct_vorschau_vergleich( $s, dct_liga() );
		$t = array_column( $d['tabelle'], null, 'id' );
		$pruefe( "Vorschau $kurz: Vergleich hat für beide Werte", array( count( $v ) >= 5, array_filter( $v, fn( $x ) => '' === $x[1] || '' === $x[2] ) ), array( true, array() ) );
	}
}
// Endstände, wie OpenLigaDB sie liefert: Verlängerung steht manchmal dabei, obwohl nach 90 Minuten Schluss war
$stand = fn( ...$r ) => array_map( fn( $x ) => array( 'resultTypeID' => $x[0], 'resultName' => $x[1], 'pointsTeam1' => $x[2], 'pointsTeam2' => $x[3] ), $r );
$tor   = fn( $a, $b, $m, $wer = '' ) => array( 'scoreTeam1' => $a, 'scoreTeam2' => $b, 'matchMinute' => $m, 'goalGetterName' => $wer );
foreach ( array(
	'Bundesliga'            => array( $stand( array( 1, 'Halbzeit', 1, 0 ), array( 2, 'Endergebnis', 2, 1 ) ), array(), array( array( 2, 1 ), '' ) ),
	'noch kein Ergebnis'    => array( $stand( array( 1, 'Halbzeit', 1, 0 ) ), array(), null ),
	'Sieg nach 90 Minuten'  => array( $stand( array( 1, 'Halbzeit', 1, 1 ), array( 3, 'nach 90 Minuten', 2, 1 ), array( 4, 'nach Verlängerung', 2, 1 ) ), array(), array( array( 2, 1 ), '' ) ),
	'nach Verlängerung'     => array( $stand( array( 3, 'nach 90 Minuten', 0, 0 ), array( 4, 'nach Verlängerung', 1, 0 ) ), array( $tor( 1, 0, 120 ) ), array( array( 1, 0 ), 'n. V.' ) ),
	'nach Elfmeterschießen' => array( $stand( array( 3, 'nach 90 Minuten', 1, 1 ), array( 4, 'nach Verlängerung', 1, 1 ), array( 5, 'nach Elfmeterschießen', 7, 8 ) ), array( $tor( 0, 1, 15 ), $tor( 1, 1, 45 ) ), array( array( 7, 8 ), 'n. E.' ) ),
) as $name => list( $r, $g, $soll ) ) {
	$e = dct_endstand( array( 'matchResults' => $r, 'goals' => $g ) );
	$pruefe( "Endstand: $name", $e ? array( $e['tore'], $e['zusatz'] ) : null, $soll );
}
$pruefe( 'Torschützen beim Nachnamen', array_map( 'dct_schuetze', array( 'Hee-Chan Hwang', 'M. Schmetgens', 'Poulsen, Yussuf', 'Lee Jae-sung', 'Virgil van Dijk', 'Said El Mala', 'Tim Kleindienst', 'Neymar', '' ) ), array( 'Hwang', 'Schmetgens', 'Poulsen', 'Lee', 'van Dijk', 'El Mala', 'Kleindienst', 'Neymar', '' ) );
// Überschriften der Spielzettel: aus Toren (Minute, für Gladbach?) wird der richtige Satz
foreach ( array(
	'2:1, 3:1, 3:2' => array( array( array( 13, 1 ), array( 35, 0 ), array( 55, 1 ), array( 84, 1 ), array( 93, 0 ) ), 'Ab der 55. Minute endgültig vorn' ),
	'spätes 3:2'                 => array( array( array( 28, 0 ), array( 44, 1 ), array( 51, 1 ), array( 67, 0 ), array( 86, 1 ) ), 'Aus 0:1 wird 3:2, Siegtor in der 86. Minute' ),
	'zwei Tore Vorsprung weg'    => array( array( array( 12, 1 ), array( 29, 0 ), array( 44, 1 ), array( 56, 1 ), array( 66, 0 ), array( 80, 0 ), array( 92, 0 ) ), 'Aus 3:1 wird 3:4' ),
	'zwei Tore aufgeholt'        => array( array( array( 10, 0 ), array( 20, 0 ), array( 60, 1 ), array( 89, 1 ) ), 'Aus 0:2 wird 2:2' ),
	'lange geführt'              => array( array( array( 4, 1 ), array( 80, 0 ), array( 89, 0 ), array( 96, 0 ) ), '76 Minuten geführt, trotzdem verloren' ),
	'kurz geführt, spät verloren' => array( array( array( 8, 1 ), array( 10, 0 ), array( 93, 0 ) ), 'Verloren in der Nachspielzeit' ),
	'kurz geführt'               => array( array( array( 6, 1 ), array( 13, 0 ), array( 60, 0 ) ), 'Der Vorsprung hielt sieben Minuten' ),
	'torlos'                     => array( array(), 'Kein Tor in 90 Minuten' ),
) as $name => list( $lauf, $soll ) ) {
	foreach ( array( true, false ) as $heim ) {
		$wir = count( array_filter( array_column( $lauf, 1 ) ) );
		$die = count( $lauf ) - $wir;
		$h   = 0;
		$n   = 0;
		$g   = array();
		foreach ( $lauf as list( $m, $unser ) ) {
			(bool) $unser === $heim ? ++$h : ++$n;
			$g[] = $tor( $h, $n, $m );
		}
		$e = $heim ? array( $wir, $die ) : array( $die, $wir );
		$pause = $tor( 0, 0, 0 );
		foreach ( $g as $t ) {
			$pause = $t['matchMinute'] < 46 ? $t : $pause;
		}
		$z = dct_zettel_lauf( array( 'matchResults' => $stand( array( 1, 'Halbzeit', $pause['scoreTeam1'], $pause['scoreTeam2'] ), array( 2, 'Endergebnis', $e[0], $e[1] ) ), 'goals' => $g ) );
		$pruefe( 'Spielzettel-Titel, ' . ( $heim ? 'Heim' : 'auswärts' ) . ": $name", str_replace( "\u{a0}", ' ', dct_zettel_titel( $z + array( 'heim' => $heim, 'tore' => $e, 'zusatz' => '', 'pokal' => false ) ) ), $soll );
	}
}
// Tippspiel: Punkte, der Tipp der Rechnung und was ein Tipp nach dem Anpfiff noch ändern darf.
$punkte = array();
foreach ( array( '2:1 2:1', '2:1 3:2', '2:1 1:0', '2:1 3:0', '1:1 1:1', '1:1 2:2', '0:0 1:1', '2:1 1:1', '1:1 2:1', '1:2 2:1', '0:2 1:3', '0:2 0:1', '0:0 0:0' ) as $z ) {
	$punkte[] = dct_tipp_punkte( ...array_map( fn( $x ) => array_map( 'intval', explode( ':', $x ) ), explode( ' ', $z ) ) );
}
$pruefe( 'Tippspiel: vier Punkte genau, drei für die Differenz, zwei für den Ausgang, beim Remis nie drei', $punkte, array( 4, 3, 3, 2, 4, 2, 2, 0, 0, 0, 3, 2, 4 ) );
$beste = array();
foreach ( array( array( 1.4, 1.4 ), array( 2.6, 0.7 ), array( 0.7, 2.6 ), array( 1.9, 1.1 ) ) as list( $h, $g ) ) {
	// Zweite Rechnung über die Anteile statt über alle Ergebnisse: Ausgang mal zwei, dazu Differenz und genaues Ergebnis.
	$p     = dct_tore_verteilt( $h );
	$q     = dct_tore_verteilt( $g );
	$diff  = array();
	$werte = array();
	foreach ( $p as $i => $x ) {
		foreach ( $q as $j => $y ) {
			$diff[ $i - $j ] = ( $diff[ $i - $j ] ?? 0 ) + $x * $y;
		}
	}
	for ( $i = 0; $i < 7; $i++ ) {
		for ( $j = 0; $j < 7; $j++ ) {
			$werte["$i:$j"] = 2 * array_sum( array_filter( $diff, fn( $k ) => ( $k <=> 0 ) === ( $i <=> $j ), ARRAY_FILTER_USE_KEY ) ) + ( $i === $j ? 2 : 1 ) * $p[ $i ] * $q[ $j ] + ( $i === $j ? 0 : $diff[ $i - $j ] );
		}
	}
	$beste[] = array( implode( ':', dct_tipp_rechnung( $h, $g ) ), array_search( max( $werte ), $werte, true ) );
}
$pruefe( 'Tippspiel: Die Rechnung tippt das Ergebnis mit den meisten Punkten, auch nach einer zweiten Rechnung', array_filter( $beste, fn( $b ) => $b[0] !== $b[1] ), array() );
$lauf = fn( $stand ) => array( array( 0, 0, 0, 0, 0, $stand ) );
$pruefe( 'Tippspiel: Nach einem Elfmeterschießen gilt der Stand davor', array( dct_tipp_ende( array( 'tore' => array( 5, 4 ), 'zusatz' => 'n. E.', 'lauf' => $lauf( '1:1' ) ) ), dct_tipp_ende( array( 'tore' => array( 3, 4 ), 'zusatz' => 'n. E.', 'lauf' => array() ) ), dct_tipp_ende( array( 'tore' => array( 3, 4 ), 'zusatz' => 'n. E.' ) ), dct_tipp_ende( array( 'tore' => array( 2, 1 ), 'zusatz' => 'n. V.', 'lauf' => $lauf( '2:1' ) ) ) ), array( array( 1, 1 ), array( 0, 0 ), null, array( 2, 1 ) ) );
$saison = get_option( 'dct_saison' );
$tipps  = get_option( 'dct_tipps' );
delete_option( 'dct_tipps' );
$offen = array_filter( $saison['spiele'], fn( $s ) => ! $s['tore'] && $s['zeit'] > time() );
$da    = dct_tipp_spiele();
// In den erfundenen Daten passen Spielplan und Liga nicht überall zusammen. Ein Tipp der Rechnung fehlt genau dort.
$paare = array_map( fn( $r ) => "$r[0]-$r[1]", dct_prognose()['rest'] );
$ohne  = array_filter( $offen, fn( $s ) => ! in_array( $s['heim'] ? DCT_VEREIN . '-' . $s['gegner_id'] : $s['gegner_id'] . '-' . DCT_VEREIN, $paare, true ) );
$pruefe( 'Tippspiel: Beim Start stehen genau die offenen Spiele da, mit Tipp der Rechnung, wo die Prognose das Spiel kennt', array( count( $da ), count( array_filter( $da, fn( $s ) => ! $s['rechnung'] ) ), count( $ohne ) < count( $offen ) ), array( count( $offen ), count( $ohne ), true ) );
dct_tipp_sichern();
$erste = array_key_first( array_filter( $da, fn( $s ) => $s['rechnung'] ) );
$i     = array_search( $da[ $erste ]['zeit'], array_column( $saison['spiele'], 'zeit' ), true );
$fest  = get_option( 'dct_tipps' );
$fest[ $erste ]['rechnung'] = array( 6, 6 );
update_option( 'dct_tipps', $fest );
$pruefe( 'Tippspiel: Vor dem Anpfiff rechnet die Rechnung neu', dct_tipp_spiele( true )[ $erste ]['rechnung'] === array( 6, 6 ), false );
$danach = $saison;
$danach['spiele'][ $i ]['zeit'] = time() - 60;
update_option( 'dct_saison', $danach );
$lief = dct_tipp_spiele( true )[ $erste ];
$danach['spiele'][ $i ]['tore'] = array( 1, 0 );
update_option( 'dct_saison', $danach );
$aus = dct_tipp_spiele( true )[ $erste ];
list( $e_s, $e_l ) = dct_live_eben() ?? array( null, null );
$pruefe( 'Nach dem Abpfiff bekommt eine offene Seite das Ergebnis, auch wenn es schon eingetragen ist', array( dct_live_spiel(), $e_s ? str_contains( dct_live_html( $e_s, $e_l ), 'Abgepfiffen' ) : false, $e_l['stand'] ?? null ), array( null, true, array( 1, 0 ) ) );
$pruefe( 'Tippspiel: Mit dem Anpfiff steht ihr Tipp fest, danach kommt das Ergebnis dazu', array( $lief['rechnung'], $lief['tore'], $aus['rechnung'], $aus['tore'] ), array( array( 6, 6 ), null, array( 6, 6 ), array( 1, 0 ) ) );
dct_tipp_sichern();
unset( $danach['spiele'][ $i ] );
$danach['spiele'] = array_values( $danach['spiele'] );
$danach['jahr']  += 1;
update_option( 'dct_saison', $danach );
$naechste = dct_tipp_spiele( true );
$pruefe( 'Tippspiel: In der neuen Saison bleiben die Ergebnisse der alten, die Nummern fangen bei hundert an', array( $naechste[ $erste ]['tore'] ?? null, count( array_filter( array_keys( $naechste ), fn( $n ) => $n > 100 ) ) > 0, dct_tipp_kurz( 134 ), dct_tipp_nr( array( 'nummer' => 34, 'pokal' => false ), 2027 ), dct_tipp_nr( array( 'nummer' => 2, 'pokal' => true ), 2026 ) ), array( array( 1, 0 ), true, '03q', 134, 52 ) );
update_option( 'dct_saison', $saison );
false === $tipps ? delete_option( 'dct_tipps' ) : update_option( 'dct_tipps', $tipps );
// Saisonende und Sommer: Nach 34 Spielen steht das Fazit da, vor dem ersten Spieltag kein Tabellenplatz.
$ende = $saison;
foreach ( $ende['tabelle'] as $k => $z ) {
	$ende['tabelle'][ $k ]['spiele'] = 34;
}
$ende['spiele'] = array_values( array_filter( $ende['spiele'], fn( $s ) => $s['tore'] ) );
$ende['liga']   = 'bl1';
$auf            = function ( $platz ) use ( $ende ) {
	$wir = array_splice( $ende['tabelle'], dct_platz( $ende ) - 1, 1 );
	array_splice( $ende['tabelle'], $platz - 1, 0, $wir );
	return html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', dct_saison_fazit( $ende ) ) ) );
};
$pruefe( 'Saisonende: Platz und Folgen', array( str_contains( $auf( 1 ), 'Gladbach ist Meister' ), str_contains( $auf( 12 ), 'Gladbach wird Zwölfter' ), str_contains( $auf( 12 ), 'Das heißt' ), str_contains( $auf( 16 ), 'Relegation' ), str_contains( $auf( 17 ), 'zweite Liga' ), dct_saison_fazit( $saison ) ), array( true, true, false, true, true, '' ) );
$leer = $saison;
foreach ( $leer['tabelle'] as $k => $z ) {
	$leer['tabelle'][ $k ] = array_merge( $z, array_fill_keys( array( 'spiele', 'tore', 'gegen', 'punkte' ), 0 ) );
}
$leer['spiele'] = array_map( fn( $s ) => array_merge( $s, array( 'tore' => null, 'zeit' => $s['zeit'] + YEAR_IN_SECONDS ) ), $leer['spiele'] );
update_option( 'dct_saison', $leer );
$bald = array_values( array_filter( $leer['spiele'], fn( $s ) => ! $s['pokal'] ) )[0];
$pruefe( 'Vor dem ersten Spieltag steht im Heft und unter „Danach“ kein Tabellenplatz', array( str_contains( dct_heft_lage( $bald ), 'Gladbach ist' ), str_contains( dct_danach( $leer, $bald ), 'Platz ' ), dct_saison_fazit( $leer ) ), array( false, false, '' ) );
// Schon vor dem ersten Ergebnis steht im Kalender-Abo, welcher Termin noch offen ist.
$liga = get_option( 'dct_liga' );
update_option( 'dct_liga', array_merge( $liga, array( 'spiele' => array(), 'offen' => array( 7, 8 ) ) ) );
$ics  = preg_replace( '/\r\n /', '', dct_kalender() );
$frei = count( array_filter( $leer['spiele'], fn( $s ) => ! $s['pokal'] && ( ! ( $s['fest'] ?? true ) || in_array( $s['nummer'], array( 7, 8 ), true ) ) ) );
$pruefe( 'Kalender-Abo vor der Saison: offene Termine sind gekennzeichnet', array( $frei > 1, substr_count( $ics, '(Termin offen)' ) ), array( true, $frei ) );
update_option( 'dct_liga', $liga );
update_option( 'dct_saison', $saison );
$probe = dct_tipp_probe();
$pruefe( 'Tippspiel: Die Zahlen aus der Probe sind da', array( $probe['spiele'], $probe['bis'] - $probe['von'] + 1, $probe['rechnung'] > $probe['immer'] ), array( 578, 17, true ) );
// Auswärts: Jede Fahrt der fertigen Spielzeiten hat einen Ort auf der Karte, die Entfernungen stimmen mit einer zweiten Rechnung überein.
$dein = array_column( dct_dein_alle(), null, 'tag' );
$pruefe( 'Deine Spiele: Jedes Spiel hat einen eigenen Tag', count( $dein ), count( dct_dein_alle() ) );
$pruefe( 'Deine Spiele: Zu jedem Geisterspiel gehört ein Spiel in der Liste', array( count( DCT_OHNE_ZUSCHAUER ), array_diff( DCT_OHNE_ZUSCHAUER, array_column( $dein, 'tag' ) ) ), array( 50, array() ) );
$pruefe( 'Deine Spiele: Alle Ligaspiele sind dabei', count( array_filter( $dein, fn( $s ) => ! $s['reihe'] ) ), count( dct_trainer_spiele() ) );
$pruefe( 'Deine Spiele: Pokal, Europapokal, Relegation, Weltpokal und Supercup fehlen nicht', count( array_filter( $dein, fn( $s ) => $s['reihe'] && $s['saison'] < 2026 ) ), count( array_filter( dct_pokal(), fn( $s ) => $s['saison'] < 2026 ) ) + 5 );
$ohne = array();
for ( $j = DCT_ZETTEL_AB; $j <= 2026; $j++ ) {
	foreach ( array_filter( dct_zettel( $j ), fn( $z ) => $z['tore'] ) as $k => $z ) {
		$s = $dein[ (int) wp_date( 'Ymd', $z['zeit'] ) ] ?? null;
		if ( ! $s || $s['tore'] !== $z['tore'][ $z['heim'] ? 0 : 1 ] || $s['gegen'] !== $z['tore'][ $z['heim'] ? 1 : 0 ] ) {
			$ohne[] = "$j $k";
		}
	}
}
$pruefe( 'Deine Spiele: Zu jedem Spielzettel gehört genau das Spiel in der Liste', implode( ', ', $ohne ), '' );
$reisen = array_filter( dct_reisen(), fn( $s ) => $s['saison'] < 2026 );
$je     = array_count_values( array_column( $reisen, 'wett' ) );
ksort( $je );
$pruefe( 'Auswärts: halb so viele Fahrten wie Ligaspiele, dazu Pokal und Europa', $je, array( 988, 51, 128, 89 ) );
$orte = dct_reise_orte();
$pruefe( 'Auswärts: Jede Fahrt gehört zu genau einem Ort', array_sum( array_map( fn( $o ) => count( $o['spiele'] ), $orte ) ), count( dct_reisen() ) );
$weit = function ( $breite, $laenge ) {
	list( $a, $b, $l ) = array( deg2rad( 51.18539 ), deg2rad( $breite ), deg2rad( $laenge - 6.44172 ) );
	return (int) round( 2 * 6371 * asin( sqrt( sin( ( $b - $a ) / 2 ) ** 2 + cos( $a ) * cos( $b ) * sin( $l / 2 ) ** 2 ) ), -1 );
};
foreach ( array( 'München' => array( 48.1374, 11.5755 ), 'Berlin' => array( 52.5200, 13.4050 ), 'Lissabon' => array( 38.7223, -9.1393 ), 'Skopje' => array( 41.9981, 21.4254 ), 'Köln' => array( 50.9375, 6.9603 ) ) as $stadt => $lage ) {
	$pruefe( "Auswärts: Entfernung nach $stadt", (int) round( $orte[ $stadt ]['km'] ?? 0, -1 ), $weit( ...$lage ) );
}
$pruefe( 'Auswärts: Die Stufen zählen jedes Ligaspiel einmal', array_sum( array_column( dct_reise_stufen(), 1 ) ), count( dct_reise_liga() ) );
$pruefe( 'Auswärts: Gegen Sileks Kratovo ging es 1995 nach Skopje', array( isset( $orte['Skopje'] ), isset( $orte['Kratovo'] ) ), array( true, false ) );
// Aufstellungen der Spiele aus der Kull
$elf = wp_json_file_decode( get_template_directory() . '/daten/kull-elf.json', array( 'associative' => true ) );
$pruefe( 'Kull-Elf: Elf Spiele mit je elf Namen', array_map( fn( $s ) => count( array_unique( $s['elf'] ) ), array_values( $elf ) ), array_fill( 0, 11, 11 ) );
$pruefe( 'Kull-Elf: Gewechselt wird für jemanden aus der Elf', array_filter( $elf, fn( $s ) => array_filter( $s['ein'], fn( $e ) => ! in_array( $e[1], $s['elf'], true ) || in_array( $e[0], $s['elf'], true ) || $e[2] < 1 || $e[2] > 120 ) ), array() );
$pruefe( 'Kull-Elf: Heynckes fünfmal als Spieler, zweimal als Trainer', array( count( array_filter( $elf, fn( $s ) => in_array( 'Jupp Heynckes', $s['elf'], true ) ) ), count( array_filter( $elf, fn( $s ) => 'Jupp Heynckes' === $s['trainer'] ) ) ), array( 5, 2 ) );
$pruefe( 'Kull-Elf: Netzer kommt 1973 in der 91. Minute für Kulik', $elf['1973-06-23']['ein'][0], array( 'Günter Netzer', 'Christian Kulik', 91 ) );
$doppelt = array_filter( dct_elf_spiele(), fn( $s ) => 1 < array_count_values( array_column( dct_elf_spiele(), 'jahr' ) )[ $s['jahr'] ] );
$auch    = array();
foreach ( dct_elf_leute() as $name => $rollen ) {
	foreach ( array_keys( $rollen ) as $nummer ) {
		$auch[] = dct_elf_auch( $name, $nummer );
	}
}
$pruefe( 'Kull-Elf: Bei zwei Spielen aus einem Jahr steht der Monat dabei', array_values( array_filter( $auch, fn( $a ) => array_filter( $doppelt, fn( $s ) => preg_match( '/(?<!zweimal|\.|April|März|Mai|Juni|Juli)[ \x{a0}]' . $s['jahr'] . '/u', $a ) ) ) ), array() );
$pruefe( 'Kull-Elf: ein Beispiel dafür gibt es', ! $doppelt || array_filter( $auch, fn( $a ) => preg_match( '/zweimal|Okt\.|April/', $a ) ), true );
if ( dct_prognose() ) {
	$pruefe( 'Prognose: der Satz zum Zitieren nennt Datum, Spieltag und Verein', (bool) preg_match( '/^Stand \d+\. \p{L}+ 20\d\d, (nach \d+ Spieltag(en)?|vor dem ersten Spieltag): Borussia Mönchengladbach steigt in (keinem|\d+|.+) von 100 Fällen direkt ab und kommt im Schnitt auf \d+ Punkte\.$/u', str_replace( "\u{a0}", ' ', dct_prognose_stand( dct_prognose() ) ) ), true );
	$pruefe( 'Sitemap: die Prognose ist so jung wie die letzte Rechnung', apply_filters( 'dcw_seo_stand', 1, get_page_by_path( 'prognose' ) ) >= dct_prognose()['stand'], (bool) get_page_by_path( 'prognose' ) );
}
$pruefe( 'Abschnitte: Überschriften im Kasten zählen nicht', preg_split( DCT_ABSCHNITTE, '<p>a</p><div class="wp-block-group is-style-kasten"><div class="x"><h2>b</h2></div><p>c</p></div><h2>d</h2><p>e</p><div class="y"><h2 class="z">f</h2></div>' ), array( '<p>a</p><div class="wp-block-group is-style-kasten"><div class="x"><h2>b</h2></div><p>c</p></div>', '<h2>d</h2><p>e</p><div class="y">', '<h2 class="z">f</h2></div>' ) );
$pruefe( 'Kull-Elf: Vor- und Nachname', array_map( 'dct_elf_name', array( 'Ulrik le Fevre', 'Kai Erik Herlovsen', 'Joris van Hout', 'Klaus-Dieter Sieloff' ) ), array( array( 'Ulrik', 'le Fevre' ), array( 'Kai Erik', 'Herlovsen' ), array( 'Joris', 'van Hout' ), array( 'Klaus-Dieter', 'Sieloff' ) ) );
// Startbildschirm: Manifest lesbar, alle Symbole da und so groß wie angegeben
$ordner   = get_template_directory();
$manifest = wp_json_file_decode( $ordner . '/manifest.json', array( 'associative' => true ) );
$pruefe( 'Manifest: Symbole stimmen', array_map( fn( $i ) => implode( 'x', array_slice( (array) getimagesize( "$ordner/$i[src]" ), 0, 2 ) ), $manifest['icons'] ), array_column( $manifest['icons'], 'sizes' ) );
// Merkzettel für offene Stellen
foreach ( array(
	'<p>Vorher.</p><p>[NACH DEM SPIEL ERGÄNZEN: Ergebnis, xG (siehe [1])]</p><p>Nachher.</p>' => '<p>Vorher.</p><p>Nachher.</p>',
	'<p>Vorher.</p><p>[<strong>NACH DEM SPIEL ERGÄNZEN:</strong> Ergebnis]</p>' => '<p>Vorher.</p>',
	'<p>Vorher.</p><p><strong>[KADER PRÜFEN: Wer fehlt?]</strong></p>' => '<p>Vorher.</p>',
	'<p>Vorher [STAND NEUER UND MÜLLER AM 6. JANUAR PRÜFEN], nachher.</p>' => '<p>Vorher, nachher.</p>',
	'<p>Vorher.</p><p>[BAYERN-AUSFÄLLE VOR DEM SPIEL PRÜFEN: eins.</p><p>Zwei.]</p><p>Nachher.</p>' => '<p>Vorher.</p><p>Nachher.</p>',
	'<p>Vorher. [NACH DEM SPIEL: nie zugemacht</p><p>Nachher.</p>' => '<p>Vorher. </p><p>Nachher.</p>',
	'<p>Unser Anbieter ist [E-MAIL-ANBIETER].</p>' => '<p>Unser Anbieter ist.</p>',
	'[ÜBERSICHT ERGÄNZEN] Der Rest' => 'Der Rest',
	'<p>Verein: [Mitteilung zur Verpflichtung, Link am Tag der Bestätigung einsetzen]. Größe: Spielerseite.</p>' => '<p>Größe: Spielerseite.</p>',
	'<p>[SID] Erst das, dann das. [1]</p>' => null,
	'<p>„Wir [die Mannschaft] müssen das prüfen“, sagte er.</p>' => null,
	'<p>Im Rückspiel [UEFA-Cup-Finale] sagte er: „Wir […] waren gut [sic].“ [Anm. d. Red.]</p>' => null,
	'<p>[DFB-Pokal: Die Gegner nach dem Finale]</p>' => null,
) as $vor => $soll ) {
	$pruefe( 'Merkzettel: ' . wp_strip_all_tags( $vor ), dct_ohne_offene( $vor ), $soll ?? $vor );
}
// Farben der Diagramme: Was Gladbach schadet, ist nie grün
if ( WP_Block_Type_Registry::get_instance()->is_registered( 'dcw/diagramm' ) ) {
	foreach ( array(
		array( true, 'Verlorene Punkte nach der 75. Minute', '', "Gladbach; 13\nAugsburg; 8", 'Gladbach', '' ),
		array( true, 'Nur zwei Starts waren schlechter', 'Gladbachs meiste Gegentore nach 14 Spielen', "2010/11; 40\n2026/27; 36\n1993/94; 20", '2026/27', '' ),
		array( true, 'Beide verspielen spät Punkte', '', "Augsburg; 29; 21\nGladbach; 19; 6", '', 'Nach 75 Minuten; Am Ende' ),
		array( false, 'Gewonnene und verlorene Punkte nach der 75. Minute', 'Punkte am Ende minus Punkte nach 75 Minuten', "Mainz; 7\nGladbach; -13", 'Gladbach', '' ),
		array( false, 'Gegentore pro Spiel', '', "Spieltag 1 bis 4; 4,0\nSpieltag 5 bis 14; 2,0", 'Spieltag 5 bis 14', '' ),
		array( false, 'Gladbach liegt vor Dortmund', 'Punkte pro Spiel', "Gladbach; 1,13\nDortmund; 0,94", 'Gladbach', '' ),
	) as list( $soll, $titel, $unter, $daten, $hervor, $reihen ) ) {
		$probe = render_block( array( 'blockName' => 'dcw/diagramm', 'attrs' => array( 'titel' => $titel, 'unterzeile' => $unter, 'daten' => $daten, 'hervorheben' => $hervor, 'reihen' => $reihen ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
		$pruefe( 'Diagrammfarbe: ' . $titel, str_contains( $probe, 'ist-gegen' ), $soll );
	}
	// Tore und Gegentore untereinander: Jede Zeile bekommt ihre eigene Farbe.
	$probe = render_block( array( 'blockName' => 'dcw/diagramm', 'attrs' => array( 'className' => 'is-style-zweite-gruen', 'titel' => 'Tore und Gegentore im Vergleich', 'daten' => "Eigene Tore; 22; 19\nGegentore; 31; 36", 'reihen' => 'Nach den Chancen; Wirklich gefallen' ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	$pruefe( 'Diagrammfarbe: Eigene Tore und Gegentore in einem Diagramm', array( str_contains( $probe, 'ist-gemischt' ), str_contains( $probe, 'ist-gegen ' ) || str_contains( $probe, 'ist-gegen"' ), substr_count( $probe, 'ist-gegentor' ) ), array( true, false, 1 ) );
	$probe = render_block( array( 'blockName' => 'dcw/diagramm', 'attrs' => array( 'className' => 'is-style-zweite-gruen', 'titel' => 'Gladbach gewann öfter als erwartet', 'daten' => "Siege; 39; 53\nUnentschieden; 26; 19\nNiederlagen; 36; 29", 'reihen' => 'Erwartet; Tatsächlich' ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	$pruefe( 'Diagrammfarbe: Siege grün, Unentschieden grau, Niederlagen schwarz', array( str_contains( $probe, 'ist-gemischt-drei' ), substr_count( $probe, 'ist-remis' ), substr_count( $probe, 'ist-gegentor' ) ), array( true, 1, 1 ) );
}
// Titel über einer Tabelle, aus der eine Grafik wird
$titel_probe = apply_filters( 'the_content', '<p class="tabellentitel"><strong>Eins</strong></p><figure class="wp-block-table"><table><tbody><tr><td>a</td></tr></tbody></table></figure><p>Text</p><p class="tabellentitel"><strong>Zwei</strong></p>' . "\n" . '<div class="einschub einschub--tabelle"><ul></ul></div>' );
$pruefe( 'Tabellentitel: nur der direkt davor wandert in die Grafik', array( substr_count( $titel_probe, '<strong>' ), substr_count( $titel_probe, '</strong>' ), preg_match( '#<div class="einschub einschub--tabelle"><p[^>]* class="einschub__titel">Zwei</p>\s*<ul>#', $titel_probe ) ), array( 1, 1, 1 ) );
$pruefe( 'Tabelle: Der Titel ist ihr Name, die erste Spalte benennt die Zeile', array( preg_match( '#<p id="(tabelle-\d+)" class="tabellentitel">.*?<table aria-labelledby="\1">#s', $titel_probe ), substr_count( $titel_probe, '<th scope="row">a</th>' ), substr_count( $titel_probe, 'tabindex' ) ), array( 1, 1, 0 ) );
foreach ( array( 'punkte', 'linien' ) as $stil ) {
	$probe = apply_filters( 'the_content', '<!-- wp:paragraph {"className":"tabellentitel"} --><p class="tabellentitel"><strong>Drei im Vergleich</strong></p><!-- /wp:paragraph --><!-- wp:table {"className":"is-style-' . $stil . '"} --><figure class="wp-block-table is-style-' . $stil . '"><table><thead><tr><th>Wert (je Spiel)</th><th>A</th><th>B</th></tr></thead><tbody><tr><td>1</td><td>71</td><td>60</td></tr><tr><td>2</td><td>64</td><td>58</td></tr><tr><td>3</td><td>66</td><td>61</td></tr></tbody></table><figcaption>Quelle: Test</figcaption></figure><!-- /wp:table -->' );
	$pruefe( "Tabelle: Im Aufklapper ($stil) gilt der Titel der Grafik", preg_match( '#einschub--tabelle"><p id="(tabelle-\d+)" class="einschub__titel">Drei im Vergleich</p>.*<details class="werte klapp">.*<table aria-labelledby="\1">#s', $probe ), 1 );
}
$kopf_probe = apply_filters( 'the_content', '<h2>Kapitel</h2><p>Text</p><figure class="wp-block-table"><table><thead><tr><th></th><th>Tore</th></tr></thead><tbody><tr><td>a</td><td>1</td></tr></tbody></table></figure>' );
$pruefe( 'Tabelle: Spaltenköpfe gelten nach unten, ohne Titel kein fremder Name', array( (bool) preg_match( '#<thead>\s*<tr>\s*<td></td>\s*<th scope="col">Tore</th>#', $kopf_probe ), str_contains( $kopf_probe, 'aria-labelledby' ) ), array( true, false ) );
// Geschichte: Jede Saison steht genau einmal neben einem Kapitel, und die Linie hat keine Lücke.
$ch_text = '<p>Vorweg.</p>';
foreach ( array( 1900 => 'Anfang', 1965 => 'Aufstieg', 1970 => 'Titel', 1999 => 'Abstieg', 2026 => 'Heute' ) as $j => $t ) {
	$ch_text .= "<h2 class=\"wp-block-heading\">$j: $t</h2>\n<p>Text zu $j.</p>\n<p><a href=\"/a-$j/\">eins</a> und <a href=\"/b/\">das zweite</a></p>";
}
$ch_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Chronikprobe', 'meta_input' => array( 'fd_kapitel' => "1970 | 12:0 | gegen A | B\nkaputt\n1999 | 99999999 | 50% 50%" ) ) );
list( $ch_vor, $ch, $ch_rest ) = dct_chronik( get_post( $ch_id ), $ch_text . '<h2>Ohne Jahr</h2><p>Ende.</p><section class="dcw-box dcw-quellen" id="quellen"><h2>1999: nicht verwechseln</h2></section>' );
$ch_zeiten = dct_profil_zeiten();
$pruefe( 'Geschichte: Kapitel, Vorspann und Rest', array( array_column( $ch, 'jahr' ), $ch_vor, substr_count( $ch_rest, '<h2' ), $ch[1]['titel'] ), array( array( 1900, 1965, 1970, 1999, 2026 ), '<p>Vorweg.</p>', 2, 'Aufstieg' ) );
$pruefe( 'Geschichte: Feld fd_kapitel', array( $ch[2]['zahl'], $ch[2]['dazu'], $ch[2]['foto'], $ch[3]['zahl'] ), array( '12:0', 'gegen A | B', 0, '99999999' ) );
$pruefe( 'Geschichte: Jede Saison einmal', array_values( array_filter( array_merge( ...array_map( fn( $k ) => array_column( $k['punkte'], 'jahr' ), $ch ) ) ) ), array_column( $ch_zeiten, 'jahr' ) );
$pruefe( 'Geschichte: 1969/70 steht neben 1970, vor 1965 steht nichts, der Aufstieg kommt zuerst', array( $ch[2]['punkte'][0]['jahr'], count( $ch[0]['punkte'] ), $ch[1]['punkte'][0]['platz'] ), array( 1969, 0, 0 ) );
$pruefe( 'Geschichte: Links werden zur Liste', array( substr_count( $ch[1]['text'], '<li>' ), str_contains( $ch[1]['text'], '>Das zweite</a>' ), str_contains( $ch[1]['text'], '<p>Text zu 1965.</p>' ) ), array( 2, true, true ) );
$pruefe( 'Geschichte: Ein Satz mit Link bleibt ein Satz', dct_chronik_wege( '<p>Mehr dazu <a href="/x/">hier</a>.</p>' ), '<p>Mehr dazu <a href="/x/">hier</a>.</p>' );
$ch_ende = '';
foreach ( array_keys( $ch ) as $i ) {
	$bahn = dct_chronik_bahn( $ch, $i );
	if ( '' === $bahn ) {
		continue;
	}
	preg_match_all( '/([ML])([\d.]+) ([\d.]+)/', (string) preg_replace( '#<svg class="bahn__gruen.*#s', '', $bahn ), $ch_m, PREG_SET_ORDER );
	$oben = array_values( array_filter( $ch_m, fn( $m ) => 0.0 === (float) $m[3] ) );
	if ( '' !== $ch_ende && $ch_m ) {
		$pruefe( 'Geschichte: Die Linie geht weiter bei ' . $ch[ $i ]['jahr'], $oben[0][2] ?? '', $ch_ende );
	}
	$unten   = array_values( array_filter( $ch_m, fn( $m ) => 100.0 === (float) $m[3] ) );
	$ch_ende = $unten[0][2] ?? '';
}
$pruefe( 'Geschichte: Ihre Fotos stehen auch bei den Bildnachweisen', array_values( array_diff( array_filter( array_column( dct_chronik_feld( get_post( $ch_id ) ), 0 ) ), dct_fotos( get_post( $ch_id ) ) ) ), array() );
$ch_lager = array_slice( array_keys( dct_lager() ), 0, 2 );
if ( 2 === count( $ch_lager ) ) {
	update_post_meta( $ch_id, 'fd_kapitel', "1973 | $ch_lager[0] | 50% 40%\n1973 | $ch_lager[1]\n1975 | 5:1 | in Enschede" );
	$ch_zwei = dct_chronik_feld( get_post( $ch_id ), true );
	$pruefe( 'Große Abende: Zwei Zeilen mit demselben Jahr ergeben zwei Fotos, auch aus dem Fotolager', array( array_column( $ch_zwei[1973], 0 ), $ch_zwei[1973][0][2], $ch_zwei[1975], dct_chronik_feld( get_post( $ch_id ) )[1973][0], array_values( dct_fotos( get_post( $ch_id ) ) ) ), array( $ch_lager, '50% 40%', array( array( 0, '5:1', 'in Enschede' ) ), $ch_lager[0], $ch_lager ) );
	$ch_bild = dct_abende_foto( $ch_zwei[1973][0] );
	$ch_ein  = array_values( array_filter( dct_abende(), fn( $a ) => 2021 === $a['jahr'] ) )[0];
	$pruefe( 'Große Abende: Bei einem einzigen Spiel steht das Foto neben den Toren', array( dct_abende_allein( $ch_ein ), dct_abende_allein( $florenz ), substr_count( dct_abende_partien( $ch_ein, $ch_bild ), 'partie__spiele hat-foto' ), str_contains( $ch_bild, '<figcaption class="bildtext">' ), dct_abende_foto( $ch_zwei[1975][0] ) ), array( true, false, 1, true, '' ) );
}
if ( 300 < count( dct_lager() ) ) {
	$rf = dct_reise_fotos();
	$pruefe( 'Auswärts: Zu den Städten gehört das Stadion, in dem Gladbach zuletzt dort spielte', array( count( $rf ) > 50, array_diff_key( $rf, dct_reise_orte() ), dct_lager()[ $rf['Aachen'] ]['wo'], dct_lager()[ $rf['Enschede'] ]['tag'], isset( $rf['Nikosia'] ), array_filter( $rf, fn( $k ) => 'spieler' === dct_lager()[ $k ]['art'] ), substr_count( dct_reise_bilder()['Bremen'][3], '<small' ) ), array( true, array(), 'tivoli', '1975-05-21', false, array(), 1 ) );
}
$pruefe( 'Geschichte: Jeder Punkt nennt beim Vorlesen Spielzeit und Platz', preg_match_all( '#<i class="screen-reader-text">\d{4}/\d{2}, \S#u', implode( '', array_map( fn( $i ) => dct_chronik_bahn( $ch, $i ), array_keys( $ch ) ) ) ), count( $ch_zeiten ) );
$pruefe( 'Geschichte: Satz über Titel und Abstiege', dct_chronik_satz(), 'Fünfmal Meister, dreimal Pokalsieger, zweimal UEFA-Cup-Sieger und zweimal aus der Bundesliga abgestiegen.' );
wp_delete_post( $ch_id, true );
// Verweise auf Beiträge, die erst später erscheinen
$k_id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'Spaeter', 'post_name' => 'spaeter-probe' ) );
foreach ( array(
	'<p>Das ist so. Warum, steht in <a href="/spaeter-probe/">einem Text</a>.</p>' => '<p>Das ist so.</p>',
	'<p>Am 14. Spieltag war es z. B. Bayern. Mehr <a href="' . home_url( '/spaeter-probe/#eins' ) . '">hier</a>. „Gut.“ Und Schluss.</p>' => '<p>Am 14. Spieltag war es z. B. Bayern. „Gut.“ Und Schluss.</p>',
	'<p>Vorher.</p><p>Mehr <a href="/spaeter-probe/">hier</a>.</p>' => '<p>Vorher.</p>',
	'<ul><li>Siehe <a class="x" href="/spaeter-probe/">Text</a></li></ul>' => '<ul><li>Siehe Text</li></ul>',
	'<p>Siehe <a href="/gibt-es-gar-nicht/">hier</a>, <a href="https://example.org/spaeter-probe/">da</a> und <a href="#oben">oben</a>.</p>' => null,
) as $vor => $soll ) {
	$pruefe( 'Später: ' . wp_strip_all_tags( $vor ), trim( dct_ohne_kuenftige( $vor ) ), $soll ?? $vor );
}
wp_delete_post( $k_id, true );
// Transfers: Ohne Quelle oder Stufe erscheint kein Gerücht, die Reihenfolge folgt der Stufe.
$t_seite = get_page_by_path( 'transfers' );
$t       = dct_transfers( $t_seite );
if ( 'Paul Pappel' === ( dct_transfers_kurz()['oben']['name'] ?? '' ) ) { // Nur mit den erfundenen Namen der Testwebsite
	$pruefe( 'Transfers: Namen nach Stufe, ohne den ohne Quelle und den ohne Stufe', array_column( $t['liste'], 'kurz' ), array( 'Buchenholz-E.', 'Moos', 'Immergrün', 'Nelke', 'Olive', 'Klee', 'Linde', 'Pappel', 'Quitte' ) );
	$pruefe( 'Transfers: gestiegen und gefallen', array_column( $t['liste'], 'tendenz' ), array( 1, -1, 0, 0, 0, 0, 0, 0, 0 ) );
	$pruefe( 'Transfers: Quellen, die neueste zuerst, Adresse unverändert', array( $t['liste'][0]['quelle'][0]['medium'], $t['liste'][0]['quelle'][1]['url'] ), array( 'Rundfunk Nordstadt', 'https://example.org/m%C3%BCnchen?a=1&b=2' ) );
	$pruefe( 'Transfers: Stand in deutscher Zeit', wp_date( 'j. F Y, G:i', dct_transfers_zeit( $t['stand'] ) ), "2.\u{a0}Januar 2027, 17:30" );
	$pruefe( 'Transfers: Alter aus dem Geburtstag', $t['liste'][0]['wer'], 'Innenverteidiger, ' . date_diff( date_create( '2000-02-29' ), date_create( current_time( 'Y-m-d' ) ) )->y . ', FC Nordstadt' );
	$pruefe( 'Transfers: Hinweis für andere Seiten', array( dct_transfers_kurz()['geruechte'], dct_transfers_kurz()['oben']['name'] ), array( 7, 'Paul Pappel' ) );
}
$t_wer = current( array_filter( dct_spieler_alle(), fn( $s ) => '' !== dct_spieler_url( $s['id'] ) ) );
if ( $t_wer ) {
	$pruefe( 'Transfers: Nur wer bei uns spielt und gehen könnte, führt zu seinem Profil', array_map( fn( $r, $n ) => (bool) dct_transfers_unser( array( 'name' => $n, 'richtung' => $r ) ), array( 'geht', 'kommt', 'geht' ), array( $t_wer['name'], $t_wer['name'], 'Peter Niemand' ) ), array( true, false, false ) );
}
$pruefe( 'Transfers: Der Balken zeigt, wie viele von zehn klappen', array_map( fn( $n ) => substr_count( dct_transfers_balken( $n ), '<i>' ), array( 5, 4, 3, 2, 1 ) ), array( 9, 7, 5, 3, 1 ) );
$pruefe( 'Seitentitel: keine unsichtbaren Zeichen', apply_filters( 'document_title', dct_zusammen( 'Der DFB-Pokal am 9. Januar' ) ), 'Der DFB-Pokal am 9. Januar' );
$pruefe( 'Überschrift: Was zusammenbleibt, zählt als ein Wort', array( dct_wort( 'Bayern hat 43 Großchancen vergeben' ), dct_wort( 'Die Hymne kam aus Marburg' ), dct_wort( 'Der DFB-Pokal 1995' ) ), array( 14, 7, 9 ) );
$pruefe( 'Zusammenhalt: „seit 1965“ und „1. FC“ brechen nicht um', str_replace( "\u{a0}", '_', dct_zusammen( 'Auswärts seit 1965: der 1. FC Köln, seit Mai 2009' ) ), 'Auswärts seit_1965: der 1._FC Köln, seit Mai_2009' );
$pruefe( 'Zusammenhalt: Lizenz, Abkürzung und Ergebnis vor dem Bindestrich, (H) und (A)', str_replace( array( "\u{a0}", "\u{2060}" ), array( '_', '~' ), dct_zusammen( 'CC BY-SA 3.0 DE, CC BY 2.0, CC0, im VW-Bus zum 3:1-Endstand bei Rot-Weiss, Schalke (A), U23-Spiel, 2010/11-Saison, März 1975 und 9. Mai 1975, www.limburg-bernd.de' ) ), 'CC_BY-~SA_3.0_DE, CC_BY_2.0, CC0, im VW-~Bus zum 3:1-~Endstand bei Rot-~Weiss, Schalke_(A), U23-Spiel, 2010/11-Saison, März_1975 und 9._Mai 1975, www.limburg-bernd.de' );
$nachweis = function ( $text ) {
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'Nachweisprobe', 'post_excerpt' => $text ) );
	$ist = str_replace( "\u{a0}", '_', dct_nachweis( $id, false ) );
	wp_delete_attachment( $id, true );
	return $ist;
};
$pruefe( 'Bildnachweis: „Foto:“ hält kurze Namen fest, lange dürfen in die nächste Zeile', array_map( $nachweis, array( 'Foto: Anna Beispiel', 'Foto: Vincenzo.togni, Ausschnitt', 'Foto: imago', 'Foto: -beispieler, CC BY 4.0' ) ), array( 'Foto:_Anna Beispiel', 'Foto: Vincenzo.togni, Ausschnitt', 'Foto:_imago', "Foto:_-\u{2060}beispieler, CC_BY_4.0" ) );
$rechte = function ( $text ) {
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'Der Platz &amp; die Kurve', 'post_excerpt' => $text ), 'probe.jpg' );
	$ist = dct_bildrechte( $id );
	wp_delete_attachment( $id, true );
	return $ist ? array( $ist['caption'], $ist['creditText'], implode( ' ', $ist['creator'] ), $ist['license'] ?? '', $ist['acquireLicensePage'] ?? '' ) : null;
};
$pruefe( 'Bildrechte: Fotograf, Archiv, Lizenz und Quelle für die Bildersuche', array_map( $rechte, array( 'Foto: © Anna Beispiel / Anefo, Stadtarchiv 12.3, <a href="https://example.org/lizenz" rel="license">CC BY 4.0</a>, Ausschnitt, <a href="https://example.org/satz">Datensatz</a>, <a href="https://example.org/?a=1&amp;b=2">Quelle</a>', 'Foto: Geobasis NRW, gemeinfrei, Ausschnitt, <a href="https://example.org/">Quelle</a>', 'Eigene Grafik von Fohlendaten.' ) ), array( array( 'Der Platz & die Kurve', 'Anna Beispiel / Anefo, Stadtarchiv 12.3', 'Person Anna Beispiel', 'https://example.org/lizenz', 'https://example.org/?a=1&b=2' ), array( 'Der Platz & die Kurve', 'Geobasis NRW', 'Organization Geobasis NRW', '', 'https://example.org/' ), null ) );
$zitat = fn( $html, $ort ) => preg_replace( array( '#<figure class="zitat-gross".*?</figure>#s', '/\s+/' ), array( '[Zitat]', '' ), dct_zitat_setzen( $html, 'So ist das', 'Wer', $ort ) );
$pruefe( 'Großes Zitat: vor dem gewünschten Absatz, aber nie direkt unter einer Zwischenüberschrift', array( $zitat( "<p>Eins.</p>\n<p>Zwei.</p>\n<p>„So ist das.“</p>", 'Zwei' ), $zitat( "<h2>Titel</h2>\n<p>Eins.</p>\n<p>„So ist das.“</p>", 'Eins' ), $zitat( '<p>Eins.</p>', 'Eins' ) ), array( '<p>Eins.</p>[Zitat]<p>Zwei.</p><p>„Soistdas.“</p>', '<h2>Titel</h2><p>Eins.</p>[Zitat]<p>„Soistdas.“</p>', '<p>Eins.</p>' ) );
// Zwei Bausteine mit demselben Klassennamen verstellen sich gegenseitig, ohne dass es bei der Arbeit am zweiten auffällt.
$orte = array();
foreach ( file( get_template_directory() . '/style.css' ) as $nr => $zeile ) {
	if ( ! preg_match( '/^[\s@]/', $zeile ) && preg_match_all( '/(?:^|\} )\.([\w-]+) \{/', $zeile, $m ) ) {
		foreach ( $m[1] as $klasse ) {
			$orte[ $klasse ][] = $nr;
		}
	}
}
$pruefe( 'Style: Kein Klassenname steht für zwei Bausteine', array( count( $orte ) > 200, implode( ', ', array_keys( array_filter( $orte, fn( $n ) => max( $n ) - min( $n ) > 100 ) ) ) ), array( true, '' ) );
$pruefe( 'Zusammenhalt: „e. V.“, „De Kull“, „Platz 16“, Lizenzen und „20. Spiel“', str_replace( array( "\u{a0}", "\u{2060}" ), array( '_', '~' ), dct_zusammen( 'Borussia e. V. und „De Kull“, Platz 16 nach dem 20. Spiel, ODbL 1.0, dl-de/by-2-0' ) ), 'Borussia e._V. und „De_Kull“, Platz_16 nach dem 20._Spiel, ODbL_1.0, dl-~de/by-2-0' );
$pruefe( 'Zusammenhalt: nur im Text, nie in einer Adresse', str_replace( "\u{2060}", '~', dct_zusammen( '<a href="https://example.org/DFB-Pokal_1994/95#200-mal">DFB-Pokal</a> mit S-Pulse in der Serie-A-Saison' ) ), '<a href="https://example.org/DFB-Pokal_1994/95#200-mal">DFB-~Pokal</a> mit S-~Pulse in der Serie-~A-Saison' );
$pruefe( 'Transfers: falsche Tage zählen nicht', array_map( 'dct_transfers_zeit', array( '2027-02-30', '2.1.2027', '', '2027-01-02 25:00' ) ), array( null, null, null, null ) );
$pruefe( 'Transfers: Tags fallen beim Speichern weg, Adressen bleiben ganz', sanitize_meta( 'fd_transfers', "a: <b>x</b>\r\nb: https://e.org/%C3%BC\u{7}", 'post', 'page' ), "a: x\nb: https://e.org/%C3%BC" );
$pruefe( 'Hinweisseite: liest den Start aus dem Text, Unsinn zählt nicht', array_map( fn( $t ) => dct_hinweis_zeit( $t )?->format( 'c' ), array( 'Anpfiff am 6. Januar 2027 um 18 Uhr.', 'Los geht es am 1. März 2027 um 9:30 Uhr', 'Am 31. Juni 2027 um 18 Uhr', 'Am 6. Januar 2027 um 25 Uhr', 'Bald geht es los.' ) ), array( '2027-01-06T18:00:00+01:00', '2027-03-01T09:30:00+01:00', null, null, null ) );
$pruefe( 'Hinweisseite: Tage, Stunden und angefangene Minuten', array_map( 'dct_hinweis_rest', array( 2 * 86400 + 3 * 3600 + 61, 60, 1, 0, -500 ) ), array( array( 2, 3, 2 ), array( 0, 0, 1 ), array( 0, 0, 1 ), array( 0, 0, 0 ), array( 0, 0, 0 ) ) );
// Drei schmale oder zwei breite Karten füllen eine Reihe, eine einzelne nimmt sie ganz ein.
$pruefe( 'Rubriken: Von zwei bis 20 Beiträgen bleibt keine Reihe unvollständig', array_filter( range( 2, 20 ), fn( $n ) => dct_mosaik_halbe( $n ) > $n || dct_mosaik_halbe( $n ) % 2 || ( $n - dct_mosaik_halbe( $n ) ) % 3 ), array() );
$band = dct_gegner_band();
preg_match_all( '#/duelle/([^/"]+)/#', $band, $m );
$pruefe( 'Rubriken: Die nächsten Gegner stehen einmal da, höchstens vier', array( array_unique( $m[1] ) === $m[1], '' === $band || ( count( $m[1] ) > 1 && count( $m[1] ) < 5 ), substr_count( $band, '<li>' ) === count( $m[1] ) ), array( true, true, true ) );
// Auf wartende Kommentare lässt WordPress keine Antwort zu, der Link führte auf eine Fehlerseite.
$antworten = function ( $frei ) {
	$post = get_posts( array( 'numberposts' => 1 ) )[0];
	$k    = new WP_Comment( (object) array( 'comment_ID' => '987654', 'comment_post_ID' => (string) $post->ID, 'comment_author' => 'Test', 'comment_content' => 'Text', 'comment_approved' => $frei, 'comment_date' => '2027-01-01 12:00:00', 'comment_date_gmt' => '2027-01-01 11:00:00', 'comment_type' => 'comment', 'comment_parent' => '0', 'user_id' => '0' ) );
	add_filter( 'comments_open', '__return_true' );
	ob_start();
	dct_kommentar( $k, array( 'max_depth' => 3, 'style' => 'ol' ), 1 );
	remove_filter( 'comments_open', '__return_true' );
	$html = ob_get_clean();
	return array( str_contains( $html, 'kommentar__antwort' ), str_contains( $html, 'kommentar__wartet' ) );
};
$pruefe( 'Kommentare: „Antworten“ steht nur unter freigegebenen', array( $antworten( '1' ), $antworten( '0' ) ), array( array( true, false ), array( false, true ) ) );
$pruefe( 'Fotos: Die letzte Kachel einer ungeraden Reihe geht über die ganze Breite', array( dct_kachel_form( 1, 7 ), dct_kachel_form( 5, 6 ), dct_kachel_form( 6, 7 ), dct_kachel_form( 3, 4 ), dct_kachel_form( 2, 4 ) ), array( 'mittel', 'mittel-breit', 'mittel', 'halb-breit', 'halb' ) );
$pruefe( 'Fotos: Handys mit dreifacher Dichte bekommen Dateien für die doppelte', array( str_starts_with( dct_foto_sizes( 'text' ), '(max-width:639px) and (min-resolution:2.1dppx) 63vw, ' ), dct_foto_sizes( 'klein' ), dct_foto_sizes( 'voll' ) ), array( true, '(min-width:900px) 22rem, 10rem', '100vw' ) );
$pruefe( 'Fotos: Ein Panorama wird im Rahmen vergrößert und bekommt eine größere Datei', array( dct_foto_sizes( 'mittel-breit', 2 ), dct_foto_sizes( 'klein', 1 ), dct_foto_sizes( 'klein', .5 ) ), array( '(max-width:639px) and (min-resolution:2.1dppx) 126vw, (max-width:639px) and (max-resolution:1.9dppx) 44rem, (max-width:639px) 184vw, (min-width:900px) 48rem, (min-width:640px) 100vw, 200vw', '(min-width:900px) 22rem, 10rem', '(min-width:900px) 22rem, 10rem' ) );
// Stadionheft: acht Seiten für jedes Spiel, das kommen kann, auch gegen Vereine, gegen die Gladbach noch nie gespielt hat.
$heft = function ( $dazu ) {
	$s = $dazu + array( 'id' => 1, 'zeit' => time() + DAY_IN_SECONDS, 'pokal' => 0, 'nummer' => 15, 'runde' => '15. Spieltag', 'heim' => 1, 'gegner' => 'Bayern', 'gegner_id' => 40, 'tore' => null, 'offen' => false, 'zusatz' => '' );
	return array( $s, dct_heft_seiten( $s ) );
};
$h_alle = array_map( $heft, array( array(), array( 'heim' => 0, 'gegner' => 'Köln', 'gegner_id' => 65 ), array( 'pokal' => 1, 'runde' => '2. Runde', 'heim' => 0, 'gegner' => 'Teutonia Ottensen', 'gegner_id' => 1 ) ) );
$pruefe( 'Stadionheft: Acht Seiten, jede mit Überschrift', array_map( fn( $h ) => array( count( $h[1] ), count( array_filter( $h[1], fn( $x ) => 1 === substr_count( $x[1], '<h2' ) && strlen( wp_strip_all_tags( $x[1] ) ) > 20 ) ) ), $h_alle ), array_fill( 0, 3, array( 8, 8 ) ) );
$h_damals = dct_heft_damals( $h_alle[0][0], dct_heft_duelle( $h_alle[0][0] ) );
$pruefe( 'Stadionheft: Der höchste Heimsieg gegen Bayern ist das 5:0 im Pokal 2021, mit Torschützen und dem Hinweis auf 1974', array( $h_damals['tore'], $h_damals['gegen'], wp_date( 'j.n.Y', $h_damals['datum'] ), str_contains( $h_alle[0][1][4][1], 'Embolo' ), (bool) preg_match( '/Genauso hoch: 18\.\s*Mai\s*1974/u', $h_alle[0][1][4][1] ) ), array( 5, 0, '27.10.2021', true, true ) );
$h_zahl = count( dct_heft_duelle( $h_alle[0][0] ) );
preg_match_all( '#<b>(\d+)</b> (Sieg|Remis|Niederlage)#', $h_alle[0][1][3][1], $m );
$pruefe( 'Stadionheft: So viele Kästchen wie Spiele, und die Bilanz geht auf', array( $h_zahl > 100, substr_count( $h_alle[0][1][3][1], '<i class="ist-' ), array_sum( $m[1] ) ), array( true, $h_zahl, $h_zahl ) );
$pruefe( 'Stadionheft: Im Pokal stehen statt der Chancen die fünf Endspiele, beim ersten Duell ist Platz für die Karte', array( substr_count( $h_alle[2][1][2][1], '<li' ), str_contains( $h_alle[2][1][4][1], 'heft__karte' ), str_contains( $h_alle[2][1][3][1], 'Zum ersten Mal' ) ), array( 5, true, true ) );
// Torjäger: Jedes Ligator aus dem Archiv hat genau einen Schützen, Namensvettern sind getrennt, der Pfostenbruch zählt mit und das annullierte 7:1 nicht.
$t_jetzt = max( array_column( dct_profil_zeiten(), 'jahr' ) );
$t_alt   = array_filter( dct_tor_liste(), fn( $t ) => $t['saison'] < $t_jetzt );
$t_liga  = array_filter( $t_alt, fn( $t ) => in_array( $t['wo'], array( 'liga', 'zweite' ), true ) );
$t_soll  = array_sum( array_column( array_filter( dct_trainer_spiele(), fn( $s ) => $s['saison'] < $t_jetzt ), 'tore' ) );
$pruefe( 'Torjäger: So viele Tore wie im Spielarchiv und das eine aus dem Spiel mit dem Pfostenbruch, keins ohne Schützen', array( count( $t_liga ), count( array_filter( $t_liga, fn( $t ) => '' === $t['wer'] ) ) ), array( $t_soll + 1, 0 ) );
$t_wer = dct_torjaeger();
$t_vor = fn( $wer ) => array_sum( array_filter( $t_wer[ $wer ]['saisons'], fn( $j ) => $j < $t_jetzt, ARRAY_FILTER_USE_KEY ) );
$pruefe( 'Torjäger: Die bekannten Zahlen stimmen', array_map( $t_vor, array( 'Heynckes', 'Laumen', 'Criens', 'Netzer', 'Köppel', 'Vogts', 'Herrmann' ) ), array( 195, 97, 92, 82, 39, 32, 47 ) );
$pruefe( 'Torjäger: Zwei Nielsens, zwei Kremers, zwei Schulz', array( isset( $t_wer['Nielsen'], $t_wer['Kremers'] ), dct_torjaeger_name( 'Nielsen, Peter' ), dct_torjaeger_name( 'Kremers, Erwin' ), $t_wer['Nielsen, Peter']['kurz'], count( array_filter( array_keys( $t_wer ), fn( $w ) => 'Schulz' === explode( ',', $w )[0] ) ) ), array( false, 'Peter Nielsen', 'Erwin Kremers', 'nielsen-peter', 2 ) );
$pruefe( 'Torjäger: Das annullierte 7:1 gegen Inter zählt nicht, jede Adresse gibt es einmal', array( count( array_filter( $t_alt, fn( $t ) => '19711020' === wp_date( 'Ymd', $t['zeit'] ) ) ), count( array_unique( array_column( $t_wer, 'kurz' ) ) ) ), array( 0, count( $t_wer ) ) );
$pruefe( 'Torjäger: Gleich viele Tore, gleicher Platz, und die Liste fällt', array( count( array_filter( array_values( $t_wer ), fn( $s ) => $s['platz'] !== 1 + count( array_filter( $t_wer, fn( $x ) => $x['liga'] > $s['liga'] ) ) ) ) ), array( 0 ) );
$t_frisch = array();
foreach ( dct_profil_zeiten() as $p ) {
	$t_frisch[ $p['jahr'] ] = dct_tore_saison( $p );
}
$pruefe( 'Torjäger: Der Zwischenspeicher hält dieselben Tore wie die Spielzettel, die laufende Saison fehlt darin', array( dct_tore_alt() === array_intersect_key( $t_frisch, dct_tore_alt() ), count( dct_tore_alt() ) > 59, isset( dct_tore_alt()[ $t_jetzt ] ) && dct_saison() ), array( true, true, false ) );
// Wer mindestens zehnmal in der Bundesliga traf, bei dem steht jedes Tor im Bild.
$t_seiten = dct_torseiten();
$t_summen = array_map( 'dct_torseite', $t_seiten );
$pruefe( 'Torbilder: Jeder mit mindestens zehn Ligatoren, jede Adresse einmal und ohne Umlaut', array( count( $t_seiten ), array_filter( array_keys( $t_seiten ), fn( $k ) => ! preg_match( '/^[a-z0-9-]+$/', $k ) ), isset( $t_seiten['jupp-heynckes'], $t_seiten['guenter-netzer'], $t_seiten['raffael'], $t_seiten['arie-van-lent'] ) ), array( count( array_filter( $t_wer, fn( $s ) => $s['liga'] > 9 ) ), array(), true ) );
$pruefe( 'Torseiten: Saisons, Viertelstunden, Orte und Gegner ergeben dieselbe Summe, die Bilanz so viele Spiele', array_keys( array_filter( $t_summen, function ( $d ) {
	$n = count( $d['tore'] );
	return array_sum( $d['saisons'] ) !== $n || array_sum( $d['viertel'] ) !== $n || array_sum( $d['wo'] ) !== $n || array_sum( $d['gegner'] ) !== $n || array_sum( $d['bilanz'] ) !== count( $d['spiele'] );
} ) ), array() );
$pruefe( 'Torseiten: Jedes Tor hat Minute und Spielstand, kein Punkt liegt außerhalb', array_sum( array_map( fn( $d ) => count( array_filter( $d['tore'], function ( $t ) use ( $d ) {
	$ort = dct_torseite_ort( $t, array_keys( $d['saisons'] ), $d['laenge'] );
	return ! preg_match( '/^\d+:\d+$/', $t['zum'] ) || '' === $t['min'] || min( $ort ) < 0 || max( $ort ) > 1;
} ) ), $t_summen ) ), 0 );
$t_h = dct_torseite( $t_seiten['jupp-heynckes'] );
$pruefe( 'Torseiten: Heynckes 263 Tore, fünf beim 12:0. Das Eigentor von 1972 zählt nicht für Nickel', array( count( array_filter( $t_h['tore'], fn( $t ) => $t['saison'] < $t_jetzt ) ), count( $t_h['gross'][0]['tore'] ), $t_h['gross'][0]['tor']['tore'], array_key_first( dct_torseite( $t_seiten['harald-nickel'] )['saisons'] ) ), array( 263, 5, 12, 1979 ) );
// Alle Gladbacher: Jeder Torschütze hat seine Seite, die Zahlen passen zum Archiv und jede Besonderheit ist ein ganzer Satz.
$g_alle = dct_gladbacher();
$g_jahr = dct_saison_beginn();
$pruefe( 'Gladbacher: Jeder Torschütze ist dabei, jede Adresse einmal und ohne Umlaut', array( array_values( array_diff( array_keys( $t_wer ), array_keys( dct_gladbacher_schuetzen() ), array_map( fn( $w ) => $t_wer[ $w ]['erst'] && $t_wer[ $w ]['erst']['saison'] >= $g_jahr ? $w : '', array_keys( $t_wer ) ) ) ), array_filter( array_keys( $g_alle ), fn( $k ) => ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $k ) ), count( $g_alle ) > 400 ), array( array(), array(), true ) );
$pruefe( 'Gladbacher: Zeiten laufen vorwärts, jede Spielzeit liegt in der Zeit, ein Alter steht nur bis neunzig da', array_keys( array_filter( $g_alle, function ( $e ) use ( $g_jahr ) {
	$zu = array_filter( $e['z'], fn( $z ) => $z[0] < 1900 || $z[0] > $g_jahr + 1 || ( $z[1] && $z[1] < $z[0] ) );
	$ab = $e['z'] ? array_filter( $e['j'], fn( $j ) => $j < $e['z'][0][0] - 1 || $j > ( end( $e['z'] )[1] ?? $g_jahr ) ) : array();
	return ! $e['n'] || ( ! $e['z'] && ! $e['wer'] ) || $zu || $ab || ( $e['g'] && ! $e['x'] && (int) substr( $e['g'], 0, 4 ) < $g_jahr - 90 && str_contains( dct_gladbacher_pass( $e )['Geboren'], ' Jahre' ) );
} ) ), array() );
$pruefe( 'Gladbacher: Bundesligatore weichen bei höchstens fünf vom Archiv ab, und dann nur um ein Tor', array( count( $g_ab = array_filter( $g_alle, fn( $e ) => $e['bu'] && $e['wer'] && isset( $t_wer[ $e['wer'] ] ) && ! dct_spieler_url( $e['id'] ) && ( ! $e['z'] || end( $e['z'] )[1] ) && $e['bu'][1] !== $t_wer[ $e['wer'] ]['liga'] ) ) < 6, array_filter( $g_ab, fn( $e ) => abs( $e['bu'][1] - $t_wer[ $e['wer'] ]['liga'] ) > 1 ) ), array( true, array() ) );
// Suchtitel und Beschreibung: beides passt in die Trefferliste, der Name steht vorn, der Satz bleibt ganz und jede Beschreibung nennt Gladbach.
$pruefe( 'Gladbacher: Suchtitel höchstens 62 Zeichen, Beschreibung höchstens 160 und nie abgebrochen', array_keys( array_filter( $g_alle, function ( $e ) {
	$t = dct_gladbacher_titel( $e );
	$b = dct_gladbacher_beschreibung( $e );
	return mb_strlen( $t ) > 62 || mb_strlen( $b ) > 160 || ! str_starts_with( $t, $e['n'] . ': ' ) || ! str_starts_with( $b, $e['n'] ) || ! str_contains( $b, 'ladbach' ) || ! str_contains( $b, dct_gladbacher_texte()[ $e['id'] ]['satz'] ?? '' );
} ) ), array() );
$g_vorn = fn( $id ) => array( dct_gladbacher_nach( $g_alle[ $id ] ), wp_strip_all_tags( implode( ' ', array_map( fn( $x ) => $x['wort'] . ': ' . $x['text'], dct_gladbacher_besonderes( $g_alle[ $id ], $t_wer[ $g_alle[ $id ]['wer'] ] ?? null ) ) ) ) );
$pruefe( 'Gladbacher: Nachnamen auch bei anderer Schreibweise der Tore, zwölf Trainer bei Kamps, keine Siege nach dem Abschied, kein „einziger Pass“', array( $g_vorn( 'ze-antonio' )[0], $g_vorn( 'jordan-siebatcheu' )[0], $g_vorn( 'igor-de-camargo' )[0], str_contains( $g_vorn( 'uwe-kamps' )[1], '12 Trainer' ), preg_match( '/Mai 1997/', $g_vorn( 'max-huiberts' )[1] . $g_vorn( 'michael-sternkopf' )[1] ), array_filter( array_keys( $g_alle ), fn( $id ) => preg_match( '/einzige Gladbacher mit einem Pass|stammen? auch|stammt auch/', $g_vorn( $id )[1] ) ) ), array( 'Zé António', 'Siebatcheu', 'De Camargo', true, 0, array() ) );
$pruefe( 'Gladbacher: Tore gegen Gladbach zählen vorher und nachher zusammen, und wer für einen Verein nur dieses eine schoss', array( str_contains( $g_vorn( 'max-kruse' )[1], 'Sechsmal gegen Gladbach: Dreimal traf er in der Liga, bevor er kam, zuerst' ), str_contains( $g_vorn( 'bo-svensson' )[1], 'Nur gegen Gladbach: Später machte er 109 Ligaspiele für Mainz' ), str_contains( $g_vorn( 'dietmar-hirsch' )[1], 'einziges' ) ), array( true, true, false ) );
$pruefe( 'Gladbacher: Suchtitel lässt weg, was nicht passt', array_map( fn( $id ) => dct_gladbacher_titel( $g_alle[ $id ] ), array( 'uwe-kamps', 'wolfgang-kleff', 'granit-xhaka', 'stefan-effenberg', 'patrick-herrmann' ) ), array( 'Uwe Kamps: Torwart in Gladbach, 1982 bis 2004', 'Wolfgang Kleff: Torwart in Gladbach zwischen 1968 und 1982', 'Granit Xhaka: Mittelfeldspieler in Gladbach, 2012 bis 2016', 'Stefan Effenberg: Mittelfeldspieler in Gladbach', 'Patrick Herrmann: Außenbahnspieler in Gladbach, 2010 bis 2024' ) );
$pruefe( 'Gladbacher: Jede Besonderheit hat ein Wort und einen Satz mit Punkt, keine steht zweimal da', array_keys( array_filter( $g_alle, function ( $e ) use ( $t_wer ) {
	$x = dct_gladbacher_besonderes( $e, $t_wer[ $e['wer'] ] ?? null );
	return count( array_unique( array_column( $x, 'wort' ) ) ) !== count( $x ) || array_filter( $x, fn( $y ) => '' === trim( $y['wort'] ) || ! preg_match( '/[^.]\.$/', wp_strip_all_tags( preg_replace( '~ <a href="[^"]*/ausgerechnet/[^"]*">[^<]+</a>$~', '', $y['text'] ) ) ) || str_contains( $y['text'], '  ' ) );
} ) ), array() );
// Saisonseite: Kästchen und Eigentore ergeben die Tore der Tabelle.
$pruefe( 'Saisonseite: In jeder Spielzeit ergeben Schützen und Eigentore die Ligatore', array_filter( array_column( dct_archiv()['zeiten'], 0 ), function ( $jahr ) {
	$z    = dct_spielzeit( $jahr );
	$liga = array_filter( dct_tore_saison( $z ), fn( $t ) => in_array( $t['wo'], array( 'liga', 'zweite' ), true ) );
	return ! str_contains( dct_saisontore_html( $z ), '<ol' ) || count( $liga ) !== $z['tore'] + (int) ( 1970 === $jahr );
} ), array() );
$t_kopf = fn( $jahr ) => preg_match( '#<h2[^>]*>([^<]+)</h2>#', str_replace( "\u{a0}", ' ', dct_saisontore_html( dct_spielzeit( $jahr ) ) ), $m ) ? $m[1] : '';
// „S“, „U“ und „Pkt.“ sind zum Ansehen. Vorgelesen wird das ganze Wort, denn title lesen die wenigsten Programme vor.
$t_kurz = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( get_template_directory(), FilesystemIterator::SKIP_DOTS ) ) as $datei ) {
	if ( 'php' === $datei->getExtension() && preg_match_all( '#<abbr (?![^>]*aria-hidden)[^>]*>[^<]*</abbr>#', file_get_contents( $datei->getPathname() ), $m ) ) {
		$t_kurz[ $datei->getFilename() ] = $m[0];
	}
}
$pruefe( 'Abkürzungen: Zum Vorlesen steht überall das ganze Wort daneben', $t_kurz, array() );
$pruefe( 'Saisonseite: Vorgelesen stehen Pokal und Europapokal getrennt', preg_match_all( '#, dazu ([^<]*)<#', str_replace( array( "\u{a0}", "\u{2060}" ), array( ' ', '' ), dct_saisontore_html( dct_spielzeit( 1974 ) ) ), $m ) ? array_slice( $m[1], 0, 2 ) : array(), array( '4 im DFB-Pokal und 11 im Europapokal', '1 im DFB-Pokal und 10 im Europapokal' ) );
$pruefe( 'Saisonseite: Überschrift und Kästchen', array( $t_kopf( 1973 ), $t_kopf( 2006 ), $t_kopf( 2000 ), substr_count( dct_saisontore_html( dct_spielzeit( 1973 ) ), '--l:30;--p:10' ) ), array( 'Heynckes schoss 30 der 93 Tore', 'Kahê und Neuville schossen je vier der 23 Tore', 'Van Lent schoss 14 der 62 Tore', 1 ) );
// Neben jedem Schützen steht ein Gesicht oder der Anfangsbuchstabe. Ohne ein einziges Porträt bleibt die Liste, wie sie war.
$t_falsch = array();
foreach ( range( 1965, 2025 ) as $jahr ) {
	$html = dct_saisontore_html( dct_spielzeit( $jahr ) );
	$koepfe = substr_count( $html, 'class="gesicht' );
	if ( $koepfe !== ( str_contains( $html, 'hat-gesichter' ) ? substr_count( $html, '<li' ) : 0 ) ) {
		$t_falsch[] = $jahr;
	}
}
$pruefe( 'Saisonseite: Neben jedem Torschützen ein Gesicht oder der Anfangsbuchstabe', $t_falsch, array() );
// Die laufende Saison: Am Anfang traf noch niemand zweimal, und ein fehlender Schütze lässt die Liste nicht verschwinden.
$t_lauf = array( array( 12, true, true, 'H. Bolin', '', '1:0' ), array( 30, true, true, '', '', '2:0' ), array( 50, true, false, 'M. Muster', '', '2:1' ), array( 70, true, true, 'J. Scally', '', '3:1' ) );
$t_neu  = function ( $lauf ) {
	$da = fn() => array( 'gladbach-test' => array( 'id' => 1, 'zeit' => 1914500000, 'pokal' => false, 'nummer' => 1, 'runde' => '1. Spieltag', 'heim' => true, 'gegner' => 'Test', 'tore' => array( 3, 1 ), 'zusatz' => '', 'halb' => array( 2, 0 ), 'dauer' => 90, 'lauf' => $lauf ) );
	add_filter( 'pre_option_dct_zettel_2030', $da );
	$html = str_replace( "\u{a0}", ' ', dct_saisontore_html( array( 'jahr' => 2030, 'liga' => 1, 'tore' => 3, 'neu' => true ) ) );
	remove_filter( 'pre_option_dct_zettel_2030', $da );
	return array( substr_count( $html, '<li' ), str_contains( $html, 'Wer die Tore schoss' ), str_contains( $html, 'Bei einem Ligator ist der Schütze noch nicht eingetragen.' ), str_contains( $html, 'Je ein' ) );
};
$t_alle = array_replace( $t_lauf, array( 1 => array( 30, true, true, 'H. Bolin', '', '2:0' ) ) );
$pruefe( 'Laufende Saison: Schützen am ersten Spieltag', array( $t_neu( $t_lauf ), $t_neu( $t_alle ) ), array( array( 2, true, true, false ), array( 1, false, false, false ) ) );
// Jeder Trainer mit mehr als einem Ligaspiel hat eine eigene Seite. Die Treppe endet bei Siegen minus Niederlagen, und kein Tor fehlt.
// Überraschungen: zu jedem Bundesligaspiel eine Chance, und über alle Spiele hinweg stimmt sie ungefähr.
$t_ch  = dct_chancen();
$t_erw = array_filter( dct_trainer_spiele(), fn( $s ) => 1 === $s['liga'] && ( isset( dct_chancen_datei()['spiele'][ $s['saison'] ] ) || dct_chancen_laufend( $s['saison'] ) ) );
$pruefe( 'Überraschungen: jedes Bundesligaspiel hat eine Chance, die drei ergeben 100', array( count( $t_ch ) > 1900, count( $t_ch ) - count( $t_erw ), count( array_filter( $t_ch, fn( $s ) => 1000 !== $s['sieg'] + $s['remis'] + $s['nieder'] || 100 !== array_sum( $s['prozent'] ) || min( $s['prozent'] ) < 1 ) ) ), array( true, 0, 0 ) );
$t_je = array();
foreach ( dct_trainer_spiele() as $s ) {
	if ( 1 === $s['liga'] ) {
		$t_je[ $s['saison'] ] = ( $t_je[ $s['saison'] ] ?? 0 ) + 1;
	}
}
$t_da = array_map( 'count', dct_chancen_datei()['spiele'] );
$pruefe( 'Überraschungen: die Datei hat je Spielzeit so viele Spiele wie das Archiv', array_diff_assoc( $t_da, $t_je ), array() );
$t_top = dct_chancen_liste( 's', 10 );
$pruefe( 'Überraschungen: das 2:1 in München von 2022 steht oben, das 0:2 gegen Bielefeld von 1971 bei den Niederlagen', array( count( $t_top ), $t_top[0]['prozent'][0], wp_date( 'Ymd', $t_top[0]['datum'] ), wp_date( 'Ymd', dct_chancen_liste( 'n', 1 )[0]['datum'] ) ), array( 10, 9, '20220107', '19710213' ) );
$pruefe( 'Überraschungen: gewonnen und erwartet liegen in keiner Stufe mehr als fünf von 100 auseinander', array_filter( dct_chancen_datei()['stufen'], fn( $s ) => $s[0] > 200 && abs( $s[1] - $s[2] ) / $s[0] > .05 ), array() );
$t_weg = array_map( fn( $z ) => (int) round( $z[2] - $z[1] ), dct_chancen_saisons() );
$pruefe( 'Überraschungen: 1983/84 am weitesten über, 1998/99 am weitesten unter der Erwartung', array( array_search( max( $t_weg ), $t_weg, true ), array_search( min( $t_weg ), $t_weg, true ) ), array( 1983, 1998 ) );
$t_z  = dct_zettel_finden( '2021-22/bayern-gladbach' );
$t_f  = $t_z ? dct_zettel_fakten( $t_z )[0] ?? null : null;
$pruefe( 'Überraschungen: der Spielzettel nennt dieselbe Chance und führt zur Liste', $t_f ? array( str_replace( "\u{a0}", ' ', $t_f[0] ), $t_f[1], str_contains( $t_f[2], 'Kein Gladbacher Bundesligasieg' ), $t_f[3] ) : null, array( '9 %', 'Siegchance vor dem Anpfiff', true, dct_seite_url( 'ueberraschungen' ) ) );
$t_bk = dct_bank_alle()['lucien-favre'];
$pruefe( 'Überraschungen: Saisonseite und Trainerseite nennen dieselben Punkte', array( array_column( dct_chancen_spielzeit( 1983 ), 0 ), str_starts_with( dct_chancen_spielzeit( 1998 )[0][2], '21 statt 39' ), array_filter( dct_chancen_saisons(), fn( $z, $j ) => isset( dct_chancen_datei()['spiele'][ $j ] ) && $z[2] !== array_sum( array_column( array_filter( dct_trainer_spiele(), fn( $s ) => $s['saison'] === $j ), 'punkte' ) ), ARRAY_FILTER_USE_BOTH ), str_starts_with( dct_chancen_trainer( array_column( $t_bk['zeiten'], 'nr' ) ), '248 Punkte aus 153 Bundesligaspielen, 19 mehr als' ) ), array( array( "19\u{a0}%", '+17' ), true, array(), true ) );
$pruefe( 'Überraschungen: im Pokal steht keine Chance', array_filter( dct_zettel_fakten( current( array_filter( dct_zettel( 2016 ), fn( $z ) => $z['pokal'] ) ) ), fn( $f ) => str_contains( $f[1], 'Siegchance' ) ), array() );
$pruefe( 'Überraschungen: Teilen-Bild da', (bool) dct_tb_ueberraschungen(), true );
$t_sch = dct_schal_saisons();
$pruefe( 'Saisonschal: je Saison so viele Streifen wie Spiele im Archiv, die Farben passen zu den Ergebnissen', array( array_diff_assoc( array_intersect_key( array_map( 'count', $t_sch ), $t_da + array( 1999 => 1, 2000 => 1, 2007 => 1 ) ), array_count_values( array_map( fn( $s ) => dct_spielzeit_von( abs( $s[0] ) ), dct_archiv()['spiele'] ) ) ), array_filter( array_merge( ...$t_sch ), fn( $s ) => $s['art'] !== array( 'n', 'u', '?', 's' )[ $s['punkte'] ] ) ), array( array(), array() ) );
$t_bes = array_column( dct_schal_besondere(), 2, 0 );
$pruefe( 'Saisonschal: die auffälligsten', array( array_keys( $t_bes ), str_contains( $t_bes[1969], '23 Siege' ), str_contains( $t_bes[1998], '21 Niederlagen' ), str_contains( $t_bes[1990], '17 von 34' ), $t_bes[1986], str_contains( $t_bes[2012], '30-mal' ) && str_contains( $t_bes[2012], '1966/67' ) ), array( array( 1969, 1998, 1990, 1986, 2012 ), true, true, true, 'Zehn Siege hintereinander zum Schluss.', true ) );
$t_w = dct_schal_werte( $t_sch[1970] );
$pruefe( 'Saisonschal: 1970/71 in Zahlen und Wolle', array( dct_schal_bilanz( $t_w ), str_replace( "\u{a0}", ' ', dct_schal_wolle( $t_w ) ), $t_w['wechsel'] ), array( '20 Siege, 10 Remis, 4 Niederlagen', '3 Knäuel Grün, 2 Knäuel Grau und 1 Knäuel Schwarz', 19 ) );
$pruefe( 'Saisonschal: einzelne Schals stehen nicht in der Sitemap, Beschreibung mit 120 bis 155 Zeichen', array( ! isset( wp_get_sitemap_providers()['schals'] ), array_filter( $t_sch, fn( $s, $j ) => ! in_array( mb_strlen( 'Borussia Mönchengladbach ' . dct_zeit_name( $j ) . ' als gestrickter Schal: ' . dct_schal_bilanz( dct_schal_werte( $s ) ) . '. Ein Streifen für jedes Ligaspiel, zum Teilen und Nachstricken.' ), range( 120, 155 ), true ), ARRAY_FILTER_USE_BOTH ) ), array( true, array() ) );
$sch = array_map( fn( $z ) => array( (bool) $z['pokal'], str_replace( "\u{a0}", ' ', preg_match( '~<small>(.*?)</small>~', dct_schal_stelle( $z + array( 'jahr' => 2010 ) ), $t ) ? $t[1] : '' ) ), dct_zettel( 2010 ) );
$pruefe( 'Saisonschal: Auf den Spielseiten zeigt er auf das richtige Spiel, im Pokal dazwischen', ! dct_schal_url( 2010 ) || array(
	array_values( array_column( array_filter( $sch, fn( $x ) => ! $x[0] ), 1 ) ) === array_map( fn( $n ) => "Ligaspiel $n von 34", range( 1, 34 ) ),
	array_values( array_unique( array_map( fn( $x ) => preg_replace( '/\d+ von/', 'x von', $x[1] ), array_filter( $sch, fn( $x ) => $x[0] ) ) ) ),
) === array( true, array( 'Vor dem ersten Ligaspiel', 'Nach Ligaspiel x von 34' ) ), true );
$pruefe( 'Saisonschal: Teilen-Bild für die Seite und jede Saison, keins für eine falsche', array( (bool) dct_tb_schal(), (bool) dct_tb_schal( '1970-71' ), dct_tb_schal( '1970-72' ), dct_tb_schal( '1950-51' ) ), array( true, true, null, null ) );
$t_st = array();
$t_rg = dct_regale();
array_walk_recursive( $t_rg, function ( $slug ) use ( &$t_st ) { $t_st[] = $slug; } );
$pruefe( 'Archiv: Jede Seite aus dct_werkzeuge() steht in genau einem Regal', array( array_diff( array_column( dct_werkzeuge(), 'slug' ), $t_st ), array_diff_assoc( $t_st, array_unique( $t_st ) ) ), array( array(), array() ) );
$t_rz = array_filter( array_map( fn( $w ) => html_entity_decode( dct_werkzeug_fund( $w ) ), array_filter( array_column( dct_werkzeuge(), null, 'slug' ), fn( $w ) => ! in_array( $w['slug'], array( 'jedes-spiel', 'geschichte', 'prognose', 'spieler', 'fotos', 'raetsel' ), true ) ) ), fn( $x ) => mb_strlen( $x ) > 60 || str_ends_with( $x, '.' ) || ! trim( $x ) );
$pruefe( 'Archiv: Jede Zeile ist kurz und endet ohne Punkt', array_diff_key( $t_rz, array( 'transfers' => 1 ) ), array() );
$t_rs = dct_archiv_register() . dct_stoebern_regal( 'dunkel', dct_regale()['archiv'] ) . dct_stoebern_regal( 'hell', dct_regale()['saison'], 'Diese Saison', 2 ) . dct_stoebern_regal( 'gruen', dct_regale()['raten'], 'Raten und nachlesen', 1 );
preg_match_all( '~href="#(?!faecher")([^"]+)"~', $t_rs, $t_ra );
preg_match_all( '~<section class="fach" id="([^"]+)"~', $t_rs, $t_rb );
$pruefe( 'Archiv: Der Sprung oben führt zu jedem Fach, in derselben Reihenfolge', $t_ra[1], $t_rb[1] );
$pruefe( 'Archiv: Unter jedem Fach geht es zurück zu den Fächern', array( substr_count( $t_rs, 'href="#faecher"' ), substr_count( $t_rs, 'id="faecher"' ) ), array( count( $t_rb[1] ), 1 ) );
$pruefe( 'Archiv: „Spielplan und Tabelle“ nennt denselben Platz wie die Tabelle', dct_tabelle_da( dct_saison() ) ? str_contains( preg_replace( '/[\s\x{a0}]+/u', ' ', dct_stoebern_saison() ), 'Platz ' . dct_platz( dct_saison() ) . ' nach ' ) && 1 === substr_count( dct_stoebern_saison(), 'ist-gladbach' ) : '' === dct_stoebern_saison(), true );
$pruefe( 'Archiv: Jede Seite steht dort genau einmal', array_keys( array_filter( array_column( dct_werkzeuge(), 'url', 'slug' ), fn( $u ) => 1 !== substr_count( $t_rs, '<h3><a href="' . esc_url( $u ) . '"' ) ) ), array() );
$pruefe( 'Archiv: Zu jedem Foto neben den Spielen gibt es die Spielseite', dct_lager() ? array_filter( DCT_FACH_SPIELE, fn( $id ) => ! isset( dct_lager()[ $id ] ) || ! ( dct_zettel_am( (int) strtotime( dct_lager()[ $id ]['tag'] . ' 12:00' ), true ) ?: dct_zettel_am( (int) strtotime( dct_lager()[ $id ]['tag'] . ' 12:00' ), false ) ) ) : array(), array() );
$t_sd = array_map( fn( $t ) => array_merge( array( 'jedes-spiel', 'geburtstag', 'deine-spiele' ), dct_stoebern_drei( $t ) ), range( 0, 365 ) );
$pruefe( 'Startseite: An jedem Tag sechs verschiedene Kacheln, und jede gibt es', array( array_keys( array_filter( $t_sd, fn( $d ) => 6 !== count( array_unique( $d ) ) ) ), array_values( array_diff( array_unique( array_merge( ...$t_sd ) ), $t_st ) ) ), array( array(), array() ) );
// Der Kader jeder Spielzeit: genug Leute, Tor und Abwehr besetzt, der Jüngste ist wirklich jünger als der Älteste.
$t_ms = dct_mannschaft_schnitte();
$t_ml = array_filter( array_keys( $t_ms ), fn( $j ) => count( dct_mannschaft( $j ) ) < 14 || ! array_filter( dct_mannschaft( $j ), fn( $x ) => 'Tor' === $x[0]['p'] ) || array_filter( dct_mannschaft( $j ), fn( $x ) => null !== $x[1] && ( $x[1] < 15 || $x[1] > 42 ) ) );
$pruefe( 'Kader je Spielzeit: 61 Spielzeiten, überall Torhüter, niemand unter 15 oder über 42', array( count( $t_ms ), array_values( $t_ml ) ), array( 61, array() ) );
$pruefe( 'Kader 1974/75: Vogts, Heynckes und Bonhof dabei, Netzer nicht mehr', array_map( fn( $id ) => in_array( $id, array_map( fn( $x ) => $x[0]['id'], dct_mannschaft( 1974 ) ), true ), array( 'berti-vogts', 'jupp-heynckes', 'rainer-bonhof', 'guenter-netzer' ) ), array( true, true, true, false ) );
$t_mk = fn( $jahr, $id, $wen = 'j' ) => in_array( $id, array_map( fn( $x ) => $x[0]['id'], dct_mannschaft( $jahr, $wen ) ), true );
$pruefe( 'Wer im Winter kam, steht schon in dieser Saison im Kader: ter Stegen und Fink 2010/11, Hinteregger 2015/16', array( $t_mk( 2010, 'marc-andre-ter-stegen' ), $t_mk( 2010, 'michael-fink' ), $t_mk( 2011, 'michael-fink' ), $t_mk( 2015, 'martin-hinteregger' ), $t_mk( 2016, 'martin-hinteregger' ) ), array( true, true, false, true, false ) );
$pruefe( 'Wer die ganze Saison ausgeliehen war, steht nicht im Kader, sondern darunter: Younes 2014/15', array( $t_mk( 2013, 'amin-younes' ), $t_mk( 2014, 'amin-younes' ), $t_mk( 2014, 'amin-younes', 'alle' ), str_contains( preg_replace( '/[\x{a0}\x{2060}\s]+/u', ' ', html_entity_decode( wp_strip_all_tags( dct_mannschaft_html( array_column( dct_profil_zeiten(), null, 'jahr' )[2014] ) ) ) ), 'Die ganze Saison ausgeliehen waren Amin Younes (1. FC Kaiserslautern) und Peniel Mlapa' ) ), array( true, false, true, true ) );
$t_mw = fn( $jahr, $i ) => array_column( array_map( fn( $x ) => array( $x[0]['id'], $x[1] ), dct_mannschaft_wechsel( $jahr )[ $i ] ), 1, 0 );
$t_mv = fn( $jahr, $id ) => array_map( fn( $i ) => array_merge( ...array_map( fn( $x ) => $x[0]['id'] === $id ? array( dct_verein_damals( $x[1], $x[2] ), $x[3] ) : array(), dct_mannschaft_wechsel( $jahr )[ $i ] ) ), array( 0, 1 ) );
$pruefe( 'Wer geliehen war, kam von seinem Verein und ging dorthin zurück: Wöber, Fink', array( $t_mv( 2023, 'maximilian-woeber' ), $t_mv( 2010, 'michael-fink' ) ), array( array( array( 'Leeds United', true ), array( 'Leeds United', true ) ), array( array( 'Beşiktaş Istanbul', true ), array( 'Beşiktaş Istanbul', true ) ) ) );
$pruefe( 'Ring kam geliehen aus Helsinki und ging nach Kaiserslautern', $t_mv( 2012, 'alexander-ring' ), array( array( 'HJK Helsinki', true ), array( '1. FC Kaiserslautern', false ) ) );
$pruefe( 'Vereine heißen wie damals: Bierhoff 1990, Fach 1991, Lainer 2019', array( $t_mv( 1989, 'oliver-bierhoff' )[1][0], $t_mv( 1991, 'holger-fach' )[0][0], $t_mv( 2019, 'stefan-lainer' )[0][0] ), array( 'Austria Salzburg', 'Bayer 05 Uerdingen', 'FC Red Bull Salzburg' ) );
$t_mt = fn( $id ) => dct_gladbacher_jahre( dct_gladbacher()[ $id ] )[0][0];
$pruefe( 'Wer im Winter kam, beginnt mit dem Trainer vom 1. Januar', array_map( $t_mt, array( 'martin-hinteregger', 'dante', 'filip-daems', 'kasey-keller' ) ), array( 'André Schubert', 'Hans Meyer', 'Dick Advocaat', 'Dick Advocaat' ) );
$pruefe( 'Jeder Kaderspieler der letzten Saison hat Stationen oder war nur hier', array_keys( array_filter( dct_gladbacher(), fn( $e ) => ! $e['v'] && in_array( 2025, $e['alle'], true ) && $e['z'][0][0] > 2023 ) ), array( 'wael-mohya' ) );
$pruefe( 'Kamen und gingen: Simonsen kam 1972 aus Vejle, Netzer ging 1973 zu Real Madrid, Fink kam 2011 von Beşiktaş', array( $t_mw( 1972, 0 )['allan-simonsen'] ?? '', $t_mw( 1972, 1 )['guenter-netzer'] ?? '', $t_mw( 2010, 0 )['michael-fink'] ?? '' ), array( 'Vejle BK', 'Real Madrid', 'Beşiktaş Istanbul' ) );
$t_mz = array();
foreach ( range( 1965, 2024 ) as $j ) {
	$t_mz[] = count( dct_mannschaft( $j, 'alle' ) ) - count( dct_mannschaft_wechsel( $j )[1] ) + count( dct_mannschaft_wechsel( $j + 1 )[0] ) - count( dct_mannschaft( $j + 1, 'alle' ) );
}
$pruefe( 'Kamen und gingen: Kader minus Abgänge plus Zugänge ergibt den nächsten Kader', array_values( array_unique( $t_mz ) ), array( 0 ) );
$pruefe( 'Kamen und gingen: Diese zehn gingen zu den Bayern, Göktans Ende der Leihe zählt nicht', array_map( fn( $x ) => $x[0]['id'] . ' ' . $x[2], dct_wechsel_muenchen()[1] ), array( 'karl-del-haye 1980', 'lothar-matthaeus 1984', 'stefan-effenberg 1990', 'stefan-effenberg 1998', 'patrik-andersson 1999', 'marcell-jansen 2007', 'alexander-baumjohann 2009', 'dante 2012', 'michael-cuisance 2019', 'yann-sommer 2023' ) );
$t_wz = array_map( fn( $x ) => $x[0]['id'], dct_wechsel_zurueck() );
$pruefe( 'Kamen und gingen: Heynckes, Effenberg und Kramer kamen zurück, der verliehene Löhe nicht, und jede Pause ist echt', array( array_values( array_diff( array( 'jupp-heynckes', 'stefan-effenberg', 'christoph-kramer' ), $t_wz ) ), in_array( 'frederic-loehe', $t_wz, true ), array_filter( dct_wechsel_zurueck(), fn( $x ) => count( $x[1] ) < 2 || $x[1][0][1] > $x[1][1][0] ) ), array( array(), false, array() ) );
$pruefe( 'Kamen und gingen: Das größte Jahr der Abgänge ist das nach dem Abstieg 2007', array_keys( array_map( fn( $w ) => count( $w[1] ), dct_wechsel_zeiten() ), max( array_map( fn( $w ) => count( $w[1] ), dct_wechsel_zeiten() ) ), true ), array( 2007 ) );
// Gladbacher bei WM und EM
$t_wm = array_map( fn( $t ) => array_column( $t['leute'], 0 ), dct_turniere() );
$pruefe( 'WM und EM: Kein Turnier fehlt, alle zwei Jahre eins', array( count( $t_wm ), array_unique( array_map( fn( $a, $b ) => (int) substr( $b, 2 ) - (int) substr( $a, 2 ), array_slice( array_keys( $t_wm ), 0, -1 ), array_slice( array_keys( $t_wm ), 1 ) ) ) ), array( 33, array( 2 ) ) );
$pruefe( 'WM und EM: Europameister 1972 und Weltmeister 1974', array( $t_wm['em1972'], $t_wm['wm1974'] ), array( array( 'herbert-wimmer', 'jupp-heynckes', 'guenter-netzer', 'wolfgang-kleff', 'berti-vogts', 'rainer-bonhof' ), array( 'berti-vogts', 'herbert-wimmer', 'jupp-heynckes', 'rainer-bonhof', 'wolfgang-kleff' ) ) );
$pruefe( 'WM und EM: 2014 kam nur Kramer mit dem Titel zurück, Xhaka fuhr für die Schweiz', array( dct_turnier_gold( dct_turniere()['wm2014'] ), count( $t_wm['wm2014'] ) ), array( 1, 2 ) );
$t_wf = array();
foreach ( dct_turniere() as $t_k => $t_t ) {
	foreach ( $t_t['leute'] as $t_x ) {
		if ( ! array_filter( (array) dct_gladbacher()[ $t_x[0] ]['z'], fn( $z ) => $z[0] <= $t_t['jahr'] && ( null === $z[1] || $z[1] >= $t_t['jahr'] ) ) ) {
			$t_wf[] = $t_k . ' ' . $t_x[0];
		}
	}
}
$pruefe( 'WM und EM: Jeder spielte in dem Jahr auch hier', $t_wf, array() );
$t_wb = dct_turniere_bild_html() . dct_turniere_html();
$pruefe( 'WM und EM: Ein Kästchen und ein Eintrag je Spieler, ohne Warnung', array( substr_count( $t_wb, '<i></i>' ) + substr_count( $t_wb, '<i class="ist-titel"></i>' ) - 3, substr_count( $t_wb, '<small>' ) ), array( count( array_merge( ...array_values( $t_wm ) ) ), count( array_merge( ...array_values( $t_wm ) ) ) ) );
$pruefe( 'WM und EM: Im Steckbrief stehen alle Turniere, auch die bei anderen Vereinen', array( dct_gladbacher()['lothar-matthaeus']['t'], dct_gladbacher()['valentino-lazaro']['t'] ), array( array( 'EM 1980', 'WM 1982', 'EM 1984', 'WM 1986', 'EM 1988', 'WM 1990', 'WM 1994', 'WM 1998', 'EM 2000' ), array( 'EM 2021' ) ) );
$pruefe( 'WM und EM: Wer den Titel woanders holte, steht nicht doppelt', array_intersect( array_map( fn( $x ) => strtolower( $x[0] ) . $x[1] . $x[2], dct_turniere_auch() ), array_merge( ...array_values( array_map( fn( $k, $l ) => array_map( fn( $i ) => $k . $i, $l ), array_keys( $t_wm ), $t_wm ) ) ) ), array() );
// Gladbachs Rekorde
$t_rt = dct_rekord_tage();
$pruefe( 'Rekorde: 12:0 gegen Dortmund, 7:1 in Bremen, 0:7 gegen Bremen, 4:4 gegen Stuttgart', array( array_column( $t_rt, 0 ), array_column( $t_rt, 4 ), wp_date( 'Ymd', dct_rekord_hoechster()['datum'] ) ), array( array( '12:0', '7:1', '0:7', '4:4' ), array( 1, 1, -1, 0 ), '19780429' ) );
$pruefe( 'Rekorde: Die Treppe hat zwölf Stufen, von Heynckes in der 1. bis Kulik in der 90. Minute', array( count( dct_rekord_tore( dct_rekord_hoechster() ) ), dct_rekord_tore( dct_rekord_hoechster() )[0], dct_rekord_tore( dct_rekord_hoechster() )[11] ), array( 12, array( 1, 'Heynckes' ), array( 90, 'Kulik' ) ) );
$t_rk = fn( $l ) => array_map( fn( $s ) => wp_date( 'Ymd', $s['zeit'] ), array_values( $l ) );
$pruefe( 'Rekorde: Kein Spiel ohne Torfolge, und der letzte Stand ist das Ergebnis, außer beim Pfostenbruch', array( dct_rekord_spiele()[1], $t_rk( array_filter( dct_rekord_spiele()[0], fn( $s ) => ( $s['lauf'] ? end( $s['lauf'] )[1] : 0 ) !== $s['tore'] - $s['gegen'] ) ) ), array( 0, array( '19710403' ) ) );
$pruefe( 'Rekorde: 0:3 aufgeholt in Darmstadt und Köln, 3:0 verspielt in Bochum', array( array_slice( $t_rk( dct_rekord_gedreht() ), 0, 2 ), $t_rk( dct_rekord_verspielt() )[0] ), array( array( '20230917', '19791020' ), '20090809' ) );
$pruefe( 'Rekorde: Das 4:2 in Florenz und das 3:2 gegen Bayern sind dabei', array_diff( array( '20170223', '20210108' ), $t_rk( dct_rekord_gedreht() ) ), array() );
$pruefe( 'Rekorde: Spielzeiten', array_map( fn( $r ) => array( $r[0], $r[2] ), dct_rekord_jahre() ), array( array( 74, array( 1969 ) ), array( 93, array( 1973 ) ), array( 24, array( 2011 ) ), array( 30, array( 1973 ) ), array( 21, array( 1998 ) ), array( 79, array( 1998 ) ) ) );
$t_rl = dct_rekord_leute();
$pruefe( 'Rekorde: Vogts, Heynckes, Hannes, Mohya, Neuville und Weisweiler', array_map( fn( $r ) => array( $r[0], preg_match( '/Vogts|Heynckes|Hannes|Mohya|Neuville|Weisweiler/', $r[3], $t_m ) ? $t_m[0] : '' ), $t_rl ), array( array( 419, 'Vogts' ), array( 195, 'Heynckes' ), array( 33, 'Hannes' ), array( 17, 'Mohya' ), array( 35, 'Neuville' ), array( 340, 'Weisweiler' ) ) );
$pruefe( 'Rekorde: Fünf Tore in einem Spiel schafften Heynckes und Mill', array_map( fn( $x ) => $x[2]['wer'], array_filter( dct_rekord_fuenf(), fn( $x ) => 5 === $x[0] ) ), array( 'Heynckes', 'Mill' ) );
$t_rg = fn( $i ) => array_map( fn( $x ) => wp_strip_all_tags( $x ), dct_rekord_tage()[ $i ][3] );
$pruefe( 'Rekorde: Gleich hohe Ergebnisse stehen alle da oder gar nicht', array( count( $t_rg( 0 ) ), (bool) preg_grep( '/7:0 gegen Kaiserslautern/', $t_rg( 0 ) ), count( $t_rg( 3 ) ), count( preg_grep( '/^4:4/', $t_rg( 3 ) ) ), count( array_filter( dct_rekord_fuenf(), fn( $x ) => 4 === $x[0] ) ) ), array( 5, true, 3, 3, 8 ) );
$pruefe( 'Rekorde: Pokal und Europa mit Heynckes und dem größten Heimspiel', array_map( fn( $r ) => $r[0], dct_rekord_pokal() ), array( '11:1', '0:5', '10:0', '0:5', 45, 23, '70.000', 23 ) );
$pruefe( 'Rekorde: 17 Spiele ohne Niederlage in der Bundesliga stehen neben den 19 aus der zweiten Liga', (bool) preg_grep( '/In der Bundesliga waren es 17, November 1974 bis April 1975/', array_column( dct_serien(), 3 ) ), true );
// Vom Punkt
$t_vp = dct_vompunkt_liste();
$t_va = array_filter( $t_vp, fn( $e ) => $e['saison'] < 2026 );
$t_vs = dct_vompunkt_schuetzen();
$t_vj = dct_vompunkt_saisons();
$pruefe( 'Vom Punkt: 320 verwandelte bis 2026, dazu 46 verschossene von Gladbach und 46 der Gegner', array( count( array_filter( $t_va, fn( $e ) => $e['drin'] ) ), count( array_filter( $t_vp, fn( $e ) => ! $e['drin'] ) ), count( array_filter( dct_vompunkt_daten()['fehl'], fn( $f ) => ! $f[4] ) ) ), array( 320, 46, 46 ) );
$pruefe( 'Vom Punkt: Bücker und Reinders schossen für die Gegner, Mill für Gladbach', array( isset( $t_vs['Bücker'] ), isset( $t_vs['Reinders'] ), $t_vs['Mill']['v'], $t_vs['Hannes']['n'], $t_vs['Hannes']['v'], array_key_first( $t_vs ) ), array( false, false, 4, 33, 7, 'Hannes' ) );
$pruefe( 'Vom Punkt: Jeder Schütze hat einen Vornamen und jeder Elfmeter einen Spielzettel', array( array_filter( $t_vs, fn( $s ) => ! str_contains( $s['name'], ' ' ) && 'Raffael' !== $s['name'] ), count( array_filter( $t_vp, fn( $e ) => '' === dct_tor_url( $e ) ) ) ), array( array(), 0 ) );
list( $t_vr, $t_vo ) = dct_vompunkt_plaetze();
$pruefe( 'Vom Punkt: Kein Ball liegt auf einem anderen, alle verwandelten im Tor, alle anderen über der Latte', array( count( array_unique( array_map( 'wp_json_encode', $t_vo ) ) ), count( array_filter( array_keys( $t_vp ), fn( $i ) => $t_vp[ $i ]['drin'] !== ( $t_vo[ $i ][1] > 0 && $t_vo[ $i ][1] < 10 * $t_vr && $t_vo[ $i ][0] < 30 * $t_vr ) ) ) ), array( count( $t_vp ), 0 ) );
$pruefe( 'Vom Punkt: Die Zahlen je Spielzeit passen zu den Spielzetteln', array( $t_vj[1965], $t_vj[2020], array_sum( array_column( array_filter( $t_vj, fn( $j ) => $j < 1999, ARRAY_FILTER_USE_KEY ), 0 ) ), array_sum( array_column( array_filter( $t_vj, fn( $j ) => $j < 1999, ARRAY_FILTER_USE_KEY ), 1 ) ) ), array( array( 8, 6 ), array( 10, 6 ), 160, 96 ) );
$pruefe( 'Vom Punkt: Neun entschieden bis 2026 spät ein Spiel, das erste davon in Mailand', array( count( array_filter( $t_va, 'dct_vompunkt_entscheidend' ) ), array_values( array_filter( $t_va, 'dct_vompunkt_entscheidend' ) )[0]['gegner'] ), array( 9, 'Inter Mailand' ) );
$pruefe( 'Vom Punkt: Der Steckbrief führt zu den eigenen Bällen', array( substr( dct_vompunkt_url( 'Hannes' ), -17 ), dct_vompunkt_url( 'Vogts, Niemand' ) ), array( '/elfmeter/#hannes', '' ) );
$pruefe( 'Vom Punkt: Jede Geschichte gehört zu einem Gladbacher, jeder Satz zu einem späten Elfmeter', array( array_diff_key( dct_vompunkt_erzaehlt(), dct_gladbacher() ), array_diff( array_keys( dct_vompunkt_dazu() ), array_map( fn( $e ) => dct_tag( $e['zeit'] ), array_filter( $t_va, 'dct_vompunkt_entscheidend' ) ) ) ), array( array(), array() ) );
// Die Geburtsorte
$t_wl = dct_wiege_liste();
$t_wj = dct_wiege_jahre();
$pruefe( 'Geburtsorte: Jeder bekannte Ort steht auf der Karte, jedes Land hat einen Namen', array( array_diff_key( array_filter( dct_gladbacher(), fn( $e ) => $e['o'] ), $t_wl ), array_diff( array_column( $t_wl, 'land' ), array_keys( DCT_WIEGE_LAENDER ) ), array_diff_key( DCT_WIEGE_LAENDER, dct_wiege_laender() ) ), array( array(), array(), array() ) );
$pruefe( 'Geburtsorte: Entfernungen und Richtungen', array_map( fn( $id ) => dct_wiege_ort( $t_wl[ $id ] ) . ': ' . dct_wiege_weg( $t_wl[ $id ] ), array( 'guenter-netzer', 'allan-simonsen', 'klaus-dieter-sieloff', 'craig-moore' ) ), array( 'Mönchengladbach: In der Stadt geboren', 'Vejle, Dänemark: 543 Kilometer im Norden', 'Tilsit, heute Sowetsk, Russland: 1.110 Kilometer im Nordosten', 'Sydney, Australien: 16.600 Kilometer im Osten' ) );
$pruefe( 'Geburtsorte: Zwei Punkte liegen nie aufeinander, alle im Kreis', array( count( array_unique( array_map( fn( $e ) => $e['x'] . '|' . $e['y'], $t_wl ) ) ) === count( $t_wl ), max( array_map( fn( $e ) => hypot( $e['x'], $e['y'] ), $t_wl ) ) < 504 ), array( true, true ) );
$pruefe( 'Geburtsorte: Jede Saison seit 1965, die Gruppen ergeben den Kader, früher mehr aus der Nähe', array( array_keys( $t_wj ) === range( 1965, (int) array_key_last( $t_wj ) ), array_sum( array_slice( $t_wj[1970], 0, 4 ) ), dct_wiege_nah( 1965, 1974 ) > 3 * dct_wiege_nah( 2016, 2025 ) ), array( true, count( array_filter( dct_gladbacher(), fn( $e ) => in_array( 1970, $e['j'], true ) ) ), true ) );
// Die Nationalspieler
$t_nl = dct_nation_liste();
$t_nj = dct_nation_saisons();
$t_nu = array_merge( ...DCT_NATION_ELF['heim'], ...DCT_NATION_ELF['welt'] );
$pruefe( 'Nationalspieler: Auf dem Feld stehen zweimal elf, und auf seiner Position hat keiner mehr Länderspiele', array( count( array_unique( $t_nu ) ), array_map( fn( $elf ) => array_keys( array_filter( $t_nl, fn( $e ) => $e['d'] === ( DCT_NATION_ELF['heim'] === $elf ) && ! in_array( $e['id'], $t_nu, true ) && $e['sum'] > min( array_map( fn( $id ) => $t_nl[ $id ]['sum'], array_filter( array_merge( ...$elf ), fn( $id ) => $t_nl[ $id ]['p'] === $e['p'] ) ? array_filter( array_merge( ...$elf ), fn( $id ) => $t_nl[ $id ]['p'] === $e['p'] ) : array( 'granit-xhaka' ) ) ) ) ), DCT_NATION_ELF ) ), array( 22, array( 'heim' => array(), 'welt' => array() ) ) );
$pruefe( 'Nationalspieler: Jeder hat Land, Spiele, Tore und ein Anfangsjahr, als Gladbacher nie mehr Einsätze als insgesamt', array_keys( array_filter( $t_nl, fn( $e ) => array_filter( $e['e'], fn( $l ) => ! $l[0] || ! $l[1] || ! is_int( $l[2] ) || ! $l[3] || ( $l[4] && $l[4] < $l[3] ) ) || ( $e['eh'] ?? 0 ) > array_sum( array_column( array_filter( $e['e'], fn( $l ) => 'Deutschland' === $l[0] ), 1 ) ) ) ), array() );
$pruefe( 'Nationalspieler: Was im Text steht, stimmt: zwölf Deutsche und le Fevre 1970/71, 2000 und 2001 keiner, seit 2002 mehr aus anderen Ländern', array( $t_nj[1970][0], $t_nj[1970][1], in_array( 1970, dct_gladbacher()['ulrik-le-fevre']['j'], true ), array_keys( array_filter( $t_nj, fn( $j ) => 0 === $j[0] ) ), array_filter( $t_nj, fn( $j, $k ) => $k > 2001 && $j[0] >= $j[1], ARRAY_FILTER_USE_BOTH ) ), array( 12, 1, true, array( 2000, 2001 ), array() ) );
$pruefe( 'Nationalspieler: Der Steckbrief sagt, wie viele Länderspiele es als Gladbacher waren', array_map( fn( $id ) => str_replace( "\u{a0}", ' ', dct_gladbacher_pass( dct_gladbacher()[ $id ] )['Länderspiele'] ?? '' ), array( 'jupp-heynckes', 'berti-vogts', 'hannes-wolf' ) ), array( '39 für Deutschland (14 Tore), 38 davon als Gladbacher', '96 für Deutschland (1 Tor)', '' ) );
// Ausgerechnet
$t_at = dct_ausger_tore();
$t_aw = dct_ausger_schuetzen();
$t_as = fn( $tag, $id ) => array_filter( $t_aw[ $id ] ?? array(), fn( $t ) => $t['tag'] === $tag );
$pruefe( 'Ausgerechnet: Bis zum Sommer 2026 sind es 196 Tore, 103 danach, 78 davor, 15 dazwischen, jedes mit Spiel', ( function () use ( $t_at ) {
	$da = array_filter( $t_at, fn( $t ) => $t['tag'] < 20260701 );
	return array( count( $da ), array_map( fn( $w ) => count( array_filter( $da, fn( $t ) => $t['wann'] === $w ) ), array( 'nach', 'vor', 'zwischen' ) ), array_filter( $da, fn( $t ) => ! dct_ausger_spiel( $t['tag'] ) || ! str_contains( dct_ausger_paarung( $t['tag'] ), '<a ' ) ) );
} )(), array( 196, array( 103, 78, 15 ), array() ) );
$pruefe( 'Ausgerechnet: Reus elfmal in neun Spielen, alle verloren, Rupp siebenmal, davon drei am 7. Juni 1969', array( count( $t_aw['marco-reus'] ), dct_ausger_bilanz( $t_aw['marco-reus'] ), count( $t_aw['bernd-rupp'] ), array_column( $t_as( 19690607, 'bernd-rupp' ), 'min' ) ), array( 11, array( 0, 0, 9 ), 7, array( 8, 9, 25 ) ) );
$pruefe( 'Ausgerechnet: Wer bald danach kam, auch Rückkehrer Lienen und Schmider, der im selben Herbst noch wechselte', array_intersect_key( dct_ausger_bald(), array( 'ewald-lienen' => 1, 'bernd-schmider' => 1, 'bernd-rupp' => 1, 'erwin-kremers' => 1 ) ), array( 'ewald-lienen' => 19820925, 'bernd-schmider' => 19800906 ) );
$pruefe( 'Ausgerechnet: Erwin Kremers fünfmal für Schalke, Willibert Kremer einmal für den MSV, der damals noch Meiderich hieß, Helmut Kremers nie', array( array_column( $t_aw['erwin-kremers'] ?? array(), 'min' ), array_column( $t_aw['willibert-kremer'] ?? array(), 'tag' ), isset( $t_aw['helmut-kremers'] ) ), array( array( 36, 76, 44, 74, 17 ), array( 19661217 ), false ) );
// Auf den Testwebsites spielt die laufende Saison mit erfundenen Namen, da fehlen die beiden von 2026.
$pruefe( 'Ausgerechnet: Beim ersten Wiedersehen fiel wirklich ein Tor, und vorher gab es in der Zeit beim neuen Verein kein Ligaspiel', array_filter( array_diff_key( DCT_AUSGER_SOFORT, array( 'yannik-engelhardt' => 1, 'rocco-reitz' => 1 ) ), function ( $tag, $id ) use ( $t_as ) {
	$tor = current( $t_as( $tag, $id ) );
	$e   = dct_gladbacher()[ $id ];
	if ( ! $tor ) {
		return true;
	}
	$weg = max( array_map( fn( $z ) => $z[1], array_filter( $e['z'], fn( $z ) => $z[1] && $z[1] * 10000 + 701 <= $tag ) ) );
	// Wer im Lauf einer Saison ging, zählt ab Neujahr.
	$ab   = $weg * 10000 + ( in_array( $weg, $e['j'], true ) ? 1231 : 701 );
	$dort = min( array_map( fn( $v ) => $v[1], array_filter( $e['v'], fn( $v ) => dct_archiv_verein( $v[0] ) === $tor['verein'] && ( $v[2] ?? 9999 ) * 10000 + 1231 > $tag ) ) );
	return array_filter( dct_alle_spiele(), fn( $s ) => $s['gegner'] === $tor['verein'] && dct_tag( $s['datum'] ) > max( $ab, $dort * 10000 + 701 ) && dct_tag( $s['datum'] ) < $tag ) || 'vor' === $tor['wann'];
}, ARRAY_FILTER_USE_BOTH ), array() );
$pruefe( 'Ausgerechnet: Die neun späten Tore waren Siegtore oder der letzte Ausgleich', array_filter( DCT_AUSGER_SPAET, function ( $id, $tag ) use ( $t_as ) {
	$s   = dct_ausger_spiel( $tag );
	$tor = array_values( $t_as( $tag, $id ) );
	$tor = end( $tor );
	return ! $s || ! $tor || $tor['min'] < 84 || ! in_array( $s['gegen'] - $s['tore'], array( 0, 1 ), true ) || $tor['stand'] !== ( $s['heim'] ? $s['tore'] . ':' . $s['gegen'] : $s['gegen'] . ':' . $s['tore'] );
}, ARRAY_FILTER_USE_BOTH ), array() );
$pruefe( 'Ausgerechnet: Hannover im September 2008, drei von fünf Toren durch frühere Gladbacher, Hecking auf ihrer Bank', array( count( $t_as( 20080914, 'jan-schlaudraff' ) ), count( $t_as( 20080914, 'mikael-forssell' ) ), dct_ausger_spiel( 20080914 )['gegen'], array_column( $t_as( 19991023, 'tomislav-maric' ), 'min' ) ), array( 2, 1, 5, array( 64, 67, 73 ) ) );
$pruefe( 'Ausgerechnet: Ein Tor aus der laufenden Saison zählt nur mit Nachname, erstem Buchstaben und richtigem Verein', ( function () {
	$z = dct_zettel( dct_saison_beginn() );
	return array_filter( dct_ausger_jetzt(), fn( $tore, $id ) => ! isset( dct_gladbacher()[ $id ] ) || array_filter( $tore, fn( $t ) => ! array_filter( $z, fn( $s ) => dct_tag( $s['zeit'] ) === $t[0] && dct_archiv_verein( $s['gegner'] ) === $t[1] ) ), ARRAY_FILTER_USE_BOTH );
} )(), array() );
// Über wie viele Ecken
$t_el = dct_ecken_leute();
$t_en = dct_ecken_netz();
$pruefe( 'Ecken: Mitspieler sind es immer beide, und die Zahl der gemeinsamen Spielzeiten stimmt', array_filter( array_keys( $t_en ), fn( $a ) => array_filter( $t_en[ $a ], fn( $n, $b ) => $n !== $t_en[ $b ][ $a ] || count( array_unique( array_map( fn( $h ) => intdiv( $h, 2 ), array_intersect( dct_ecken_halbe( $t_el[ $a ] ), dct_ecken_halbe( $t_el[ $b ] ) ) ) ) ) !== $n, ARRAY_FILTER_USE_BOTH ) ), array() );
$t_eh = fn( $id ) => dct_ecken_stuecke( dct_ecken_halbe( $t_el[ $id ] ) );
$pruefe( 'Ecken: Wer im Winter kam oder ging, war in der anderen Hälfte nicht da. Gaede und Daems kennen sich deshalb nicht, und Zusammen beginnt nie vor dem Späteren', array( $t_eh( 'enrico-gaede' ), $t_eh( 'filip-daems' ), $t_eh( 'hans-guenter-bruns' ), isset( $t_en['enrico-gaede']['filip-daems'] ), dct_ecken_zusammen( $t_el['peer-kluge'], $t_el['filip-daems'] ), dct_ecken_zusammen( $t_el['patrick-herrmann'], $t_el['filip-daems'] ) ), array( array( array( 4004, 4008 ) ), array( array( 4009, 4029 ) ), array( array( 3956, 3957 ), array( 3959, 3979 ) ), false, '2005 bis 2007', '2010 bis 2015' ) );
$pruefe( 'Ecken: Jeder Weg ist so kurz wie möglich, hängt zusammen und ist hin und zurück derselbe', ( function () use ( $t_el, $t_en ) {
	$ids = array_keys( $t_el );
	$weg = array();
	for ( $i = 0; $i < 60; $i++ ) {
		$a = $ids[ ( 37 * $i ) % count( $ids ) ];
		$b = $ids[ ( 101 * $i + 7 ) % count( $ids ) ];
		$w = dct_ecken_weg( $a, $b );
		if ( $a === $b || ! $t_en[ $a ] || ! $t_en[ $b ] ) {
			continue;
		}
		$ganz = array_filter( array_keys( $w ), fn( $k ) => $k && ! isset( $t_en[ $w[ $k ] ][ $w[ $k - 1 ] ] ) );
		if ( $ganz || $w[0] !== $a || end( $w ) !== $b || count( $w ) - 1 !== dct_ecken_weit( $a )[ $b ] || array_reverse( $w ) !== dct_ecken_weg( $b, $a ) || dct_ecken_wege_zahl( $a, $b ) !== dct_ecken_wege_zahl( $b, $a ) ) {
			$weg[] = "$a $b";
		}
	}
	return $weg;
} )(), array() );
$pruefe( 'Ecken: Niemand ist im Schnitt näher an allen als der in der Mitte, keiner hatte mehr Mitspieler, und die längste Kette ist wirklich die längste', ( function () use ( $t_el, $t_en ) {
	$mitte = array();
	$fern  = 0;
	foreach ( array_keys( $t_el ) as $id ) {
		$w = dct_ecken_weit( $id );
		if ( count( $w ) > 1 ) {
			$mitte[ $id ] = array_sum( $w ) / ( count( $w ) - 1 );
			$fern         = max( $fern, max( $w ) );
		}
	}
	asort( $mitte );
	$n = array_map( 'count', $t_en );
	arsort( $n );
	return array( array_key_first( $mitte ), array_key_first( $n ), count( dct_ecken_laengste() ) - 1 === $fern );
} )(), array( DCT_ECKEN_MITTE, DCT_ECKEN_MITTE, true ) );
$pruefe( 'Ecken: Netzer und Reus über vier, Netzer und Vogts kennen sich, Pulheim kennt im Archiv keinen', array( count( dct_ecken_weg( 'guenter-netzer', 'marco-reus' ) ), count( dct_ecken_weg( 'guenter-netzer', 'berti-vogts' ) ), dct_ecken_weg( 'edmund-pulheim', 'uwe-kamps' ), array_keys( array_filter( $t_en, fn( $n ) => ! $n ) ), dct_ecken_zusammen( $t_el['winfried-schaefer'], $t_el['guenter-netzer'] ) ), array( 6, 2, array(), array( 'edmund-pulheim' ), '1968 bis 1970' ) );
$pruefe( 'Ecken: Zum Ausprobieren stehen nur Paare da, zwischen denen mindestens zwei Ecken liegen', array_filter( DCT_ECKEN_PAARE, fn( $p ) => count( dct_ecken_weg( ...$p ) ) < 4 ), array() );
$t_sp = dct_sammel_plaetze();
$t_sb = dct_sammel_bilder();
$pruefe( 'Sammelalbum: Jeder Gladbacher hat genau einen Platz, auch wenn das Plugin mit den Fotos fehlt', array( count( $t_sp ), array_sum( array_map( 'count', dct_sammel_seiten() ) ), array_column( $t_sp, 'nr' ) === range( 1, count( $t_sp ) ) ), array( count( dct_gladbacher() ), count( dct_gladbacher() ), true ) );
$pruefe( 'Sammelalbum: Jedes Klebebild zeigt einen Gladbacher, der auf dem Foto genannt ist', array_filter( $t_sb, fn( $b, $w ) => ! isset( $t_sp[ $w ] ) || ! in_array( $w, dct_lager()[ $b[0] ]['wer'], true ), ARRAY_FILTER_USE_BOTH ), array() );
// Dresbach ist nur durchs Tornetz zu sehen, Insúa von hinten: Ihre Plätze bleiben leer, auf ihren Seiten stehen die Fotos trotzdem.
$pruefe( 'Sammelalbum: Wer mit Gesicht im Lager ist, klebt auch im Album', array_values( array_diff( array_filter( array_keys( $t_sp ), fn( $w ) => ! isset( $t_sb[ $w ] ) && dct_lager_von( $w ) ), array( 'friedel-dresbach', 'federico-insua' ) ) ), array() );
$pruefe( 'Sammelalbum: Die Mail bringt die Erlaubnis mit, jede Seite nennt alle Fotografen', array( str_contains( rawurldecode( dct_sammel_mail() ), 'Ich habe das Foto selbst gemacht' ), substr_count( dct_sammel_nachweise( $t_sp ), '<li>' ) ), array( true, count( $t_sb ) ) );
$pruefe( 'Geburtsorte: Jede Geschichte gehört zu einem Punkt, der Steckbrief führt hin', array( array_diff_key( dct_wiege_erzaehlt(), $t_wl ), str_contains( dct_wiege_verweis( 'allan-simonsen' ), '/geburtsorte/#allan-simonsen">543' ), str_contains( dct_wiege_verweis( 'guenter-netzer' ), 'aus der Stadt' ), dct_wiege_verweis( 'gibtesnicht' ) ), array( array(), true, true, '' ) );
$pruefe( 'Geburtsorte: Stadtteile zählen bei ihrer Stadt mit', array_map( fn( $o ) => count( dct_wiege_orte()[ $o ] ?? array() ) > count( array_filter( $t_wl, fn( $e ) => $o === $e['o'] ) ), array( 'Berlin', 'Essen', 'München', 'Duisburg', 'London' ) ), array( true, true, true, true, true ) );
// Ewige Tabelle
$t_es = dct_ewig_saisons();
$t_eb = array_filter( $t_es, fn( $j ) => $j < 2026, ARRAY_FILTER_USE_KEY );
$t_e  = dct_ewig();
$t_ez = fn( $v, $j = 2025 ) => $t_e[ $j ][ $v ];
$t_ev = fn( $v ) => array_keys( array_filter( dct_ewig_abstand( $v ), fn( $x ) => $x > 0 ) );
$pruefe( 'Ewige Tabelle: keine Saison fehlt, 16 Vereine bis 1965, 20 im Jahr 1991/92, 1971/72 ohne Bielefeld', array( array_keys( $t_eb ), array_diff( array_map( 'count', $t_eb ), array( 18 ) ) ), array( range( 1963, 2025 ), array( 1963 => 16, 1964 => 16, 1971 => 17, 1991 => 20 ) ) );
$pruefe( 'Ewige Tabelle: Jeder Verein hat in einer Saison gleich viele Spiele', array_filter( $t_eb, fn( $v ) => 1 !== count( array_unique( array_column( $v, 0 ) ) ) ), array() );
$pruefe( 'Ewige Tabelle: Tore und Gegentore gehen auf, bis auf Bielefeld 1971/72', array_sum( array_column( $t_e[2025], 3 ) ) - array_sum( array_column( $t_e[2025], 4 ) ), 34 );
$pruefe( 'Ewige Tabelle im Sommer 2026: Plätze, Punkte und Spiele wie in der Liste der englischen Wikipedia', array_map( fn( $v ) => array_slice( $t_ez( $v ), 0, 3 ), array( 'Bayern', 'Dortmund', 'Bremen', 'Stuttgart', 'Gladbach', 'HSV', 'Frankfurt', 'Leverkusen', 'Schalke', 'Köln' ) ), array( array( 1, 4238, 2078 ), array( 2, 3272, 2002 ), array( 3, 3047, 2070 ), array( 4, 2950, 2002 ), array( 5, 2879, 1976 ), array( 6, 2771, 1900 ), array( 7, 2639, 1934 ), array( 8, 2569, 1602 ), array( 9, 2563, 1832 ), array( 10, 2516, 1798 ) ) );
$pruefe( 'Ewige Tabelle: Gladbachs Tore und Jahre wie im Archiv', array( $t_ez( 'Gladbach' )[3], $t_ez( 'Gladbach' )[4], $t_ez( 'Gladbach' )[5] ), array( array_sum( array_map( fn( $j ) => array_sum( array_column( dct_spielzeit( $j )['spiele'], 'tore' ) ), array_diff( range( 1965, 2025 ), array( 1999, 2000, 2007 ) ) ) ), array_sum( array_map( fn( $j ) => array_sum( array_column( dct_spielzeit( $j )['spiele'], 'gegen' ) ), array_diff( range( 1965, 2025 ), array( 1999, 2000, 2007 ) ) ) ), 58 ) );
$pruefe( 'Ewige Tabelle: Die Punkte eines Jahres ergeben mit Sieg drei und Remis eins die Zahl im Archiv', array_filter( array_diff( range( 1965, 2025 ), array( 1999, 2000, 2007 ) ), fn( $j ) => $t_es[ $j ]['Gladbach'][3] !== array_sum( array_map( fn( $s ) => $s['tore'] > $s['gegen'] ? 3 : (int) ( $s['tore'] === $s['gegen'] ), dct_spielzeit( $j )['spiele'] ) ) ), array() );
$pruefe( 'Ewige Tabelle (fest im Text): 1966 Platz 18 von 21, 1978 Dritter und 15 hinter Bayern, näher nie, Bayern Zwölfter', array( $t_ez( 'Gladbach', 1965 )[0], count( $t_e[1965] ), dct_ewig_platz( 1977 ), max( array_slice( dct_ewig_abstand( 'Bayern' ), 1, null, true ) ), dct_ewig_abstand( 'Bayern' )[1977], array_search( 'Bayern', array_column( dct_spielzeit( 1977 )['tabelle'], 0 ), true ) + 1 ), array( 18, 21, 3, -15, -15, 12 ) );
$pruefe( 'Ewige Tabelle (fest im Text): zehn Jahre vor dem HSV, dann 40 Jahre dahinter, seit 2023 Platz 5, so gut wie seit 2000 nicht', array( array_filter( $t_ev( 'HSV' ), fn( $j ) => $j < 2026 ), dct_ewig_platz( 1982 ), dct_ewig_platz( 2022 ), min( array_map( 'dct_ewig_platz', range( 2000, 2021 ) ) ), dct_ewig_platz( 1999 ) ), array( array( ...range( 1972, 1981 ), ...range( 2022, 2025 ) ), 4, 5, 6, 5 ) );
$pruefe( 'Ewige Tabelle (fest im Text): 1999 Vierter, 2001 Siebter, erst kam Bremen vorbei, dann Stuttgart und Kaiserslautern', array( dct_ewig_platz( 1998 ), dct_ewig_platz( 2000 ), max( $t_ev( 'Bremen' ) ), max( $t_ev( 'Stuttgart' ) ), max( array_filter( $t_ev( 'Kaiserslautern' ), fn( $j ) => $j < 2005 ) ) ), array( 4, 7, 1998, 1999, 1999 ) );
$pruefe( 'Ewige Tabelle (fest im Text): Köln führt 1964 bis 1980, 1967 sind es 144 Punkte, 2006 steht Gladbach davor, Abstiege 1998, 2002, 2004 und 2006', array( array_keys( array_filter( $t_e, fn( $t ) => 'Köln' === array_key_first( $t ) ) ), array_keys( $t_es[1963] )[0], min( dct_ewig_abstand( 'Köln' ) ), dct_ewig_abstand( 'Köln' )[1966], min( $t_ev( 'Köln' ) ), array_values( array_filter( range( 1997, 2006 ), fn( $j ) => isset( $t_es[ $j - 1 ]['Köln'] ) && ! isset( $t_es[ $j ]['Köln'] ) ) ) ), array( range( 1965, 1979 ), 'Köln', -144, -144, 2005, array( 1998, 2002, 2004, 2006 ) ) );
$pruefe( 'Ewige Tabelle: Überschriften mit richtigem Fall', array( dct_ewig_titel( 'HSV', 97 ), dct_ewig_titel( 'Bayern', -1382 ), dct_ewig_titel( 'Mainz', 0 ), dct_ewig_titel( 'Köln', 1 ), dct_ewig_titel( 'Stuttgarter Kickers', 2 ) ), array( '97 Punkte vor dem HSV', '1.382 Punkte hinter Bayern', 'Punktgleich mit Mainz', '1 Punkt vor Köln', '2 Punkte vor den Stuttgarter Kickers' ) );
$pruefe( 'Ewige Tabelle: Was im Skript steht, ergibt wieder den Abstand', array_filter( dct_ewig_daten()['vereine'], fn( $v ) => array_sum( array_map( 'intval', explode( ' ', $v[1] ) ) ) !== array_slice( dct_ewig_abstand( $v[0] ), -1 )[0] || count( explode( ' ', $v[1] ) ) !== count( $t_e ) ), array() );
$pruefe( 'Ewige Tabelle: zu jedem Verein ein Text ohne Lücken', array_filter( array_column( dct_ewig_daten()['vereine'], 3 ), fn( $t ) => strlen( $t ) < 40 || preg_match( '/  | 0 |\.\.|Warning/', $t ) ), array() );
$pruefe( 'Ewige Tabelle: Bilder im Lager und Seiten zu den Jahren', array_filter( dct_ewig_geschichten(), fn( $g, $j ) => ! $t_ez( 'Gladbach', $j ) || ( dct_lager() && ! isset( dct_lager()[ $g[2] ] ) ), ARRAY_FILTER_USE_BOTH ), array() );
$pruefe( 'Ewige Tabelle: Linien für alle, die je unter den ersten 18 waren, Gladbach zuletzt', array( substr_count( dct_ewig_bild(), 'data-weg' ), (bool) preg_match( '/data-weg="koeln" class="ist-gegner"\/><path d="[^"]+" data-weg="gladbach" class="ist-gladbach"\/><\/svg>$/', dct_ewig_bild() ) ), array( count( array_filter( array_keys( end( $t_e ) ), fn( $v ) => min( array_map( fn( $t ) => $t[ $v ][0] ?? 99, $t_e ) ) <= 18 ) ), true ) );

// Wie ging das aus?
$t_wa_au  = dct_ausgang_spiele();
$t_wa_alt = array_filter( $t_wa_au, fn( $x ) => $x['tag'] < 20270101 );
$pruefe( 'Wie ging das aus: Alle Ligaspiele bis zum Sommer 2026 bis auf den Pfostenbruch, und die Tore ergeben immer das Ergebnis', array( count( array_filter( $t_wa_au, fn( $x ) => $x['tag'] < 20260701 ) ), array_filter( $t_wa_au, fn( $x ) => dct_ausgang_stand( $x, 90 ) !== $x['tore'] ) ), array( 2077, array() ) );
$t_wa_be = dct_ausgang_bei( ...DCT_AUSGANG_START );
$t_wa_bz = dct_ausgang_zaehlung( $t_wa_be );
$pruefe( 'Wie ging das aus: In jeder Minute zählt das Bild alle Spiele, beim gewählten Stand steht jedes gleich, am Ende gilt das Ergebnis', array( array_unique( array_map( 'array_sum', $t_wa_bz ) ), $t_wa_bz[ DCT_AUSGANG_START[0] ], array( array_sum( array_slice( $t_wa_bz[90], 0, 3 ) ), $t_wa_bz[90][3], array_sum( array_slice( $t_wa_bz[90], 4 ) ) ) ), array( array( count( $t_wa_be ) ), array( 0, 0, count( $t_wa_be ), 0, 0, 0, 0 ), dct_ausgang_bilanz( $t_wa_be ) ) );
$pruefe( 'Wie ging das aus: Die gemerkte Tafel sagt dasselbe wie die Rechnung', array_map( fn( $x ) => dct_ausgang_kurz( ...$x ), array( array( 45, 1, 0 ), array( 60, 0, 2 ), array( 85, 2, 2 ), array( 5, 7, 7 ) ) ), array_map( fn( $x ) => dct_ausgang_bilanz( dct_ausgang_bei( ...$x ) ), array( array( 45, 1, 0 ), array( 60, 0, 2 ), array( 85, 2, 2 ), array( 5, 7, 7 ) ) ) );
$pruefe( 'Wie ging das aus: Die Verläufe je Abstand zählen richtig', array_map( fn( $ab ) => dct_ausgang_verlauf( $ab )[75], array( 2, 1, 0, -1, -2 ) ), array_map( fn( $ab ) => dct_ausgang_abstand( 75, $ab ), array( 2, 1, 0, -1, -2 ) ) );
$t_wa_as = fn( $sieg ) => array_values( array_filter( dct_ausgang_spaet( $sieg, 60 ), fn( $x ) => $x['tag'] < 20270101 ) );
$pruefe( 'Wie ging das aus: Bis 2026 am spätesten gedreht in Oberhausen 1970, am spätesten verspielt in Frankfurt 2023', array( array( $t_wa_as( true )[0]['tag'], $t_wa_as( true )[0]['bis'], $t_wa_as( true )[1]['bis'] ), array( $t_wa_as( false )[0]['tag'], $t_wa_as( false )[0]['bis'] ), dct_ausgang_schuetzen( $t_wa_as( true )[0] ) ), array( array( 19700503, 83, 78 ), array( 20231220, 89 ), 'Danach trafen Netzer (84.) und le Fevre (90.).' ) );
$pruefe( 'Wie ging das aus: 13 Siege nach zwei Toren Rückstand, 13 Niederlagen nach zwei Toren Vorsprung bis zum Sommer 2026', array_map( fn( $sieg ) => count( array_filter( dct_ausgang_zwei( $sieg ), fn( $x ) => $x['tag'] < 20260701 ) ), array( true, false ) ), array( 13, 13 ) );
$t_wa_am = fn( $teil ) => array_values( array_filter( $t_wa_alt, fn( $x ) => $x['tag'] === $teil ) )[0]['z'];
$pruefe( 'Wie ging das aus: Der Satz zur Pause auf dem Spielzettel', array( (bool) preg_match( '/^Mit 2:1 ging Gladbach in \d+ Ligaspielen in die Pause\. \d+ davon endeten unentschieden, dieses hier mitgezählt\.$/', wp_strip_all_tags( dct_ausgang_pause( $t_wa_am( 19770521 ) ) ) ), str_contains( dct_ausgang_pause( $t_wa_am( 19770521 ) ), '#45-2-1"' ), dct_ausgang_pause( array( 'pokal' => true ) + $t_wa_am( 19770521 ) ) ), array( true, true, '' ) );
$pruefe( 'Wie ging das aus: Kein Satz auf den Spielzetteln mit Lücken', array_filter( $t_wa_au, fn( $x ) => ! preg_match( '/^Mit \d+:\d+ ging Gladbach .+ in die Pause.*\.$/', $t_wa_x = wp_strip_all_tags( dct_ausgang_pause( $x['z'] ) ) ) || str_contains( $t_wa_x, '  ' ) ), array() );
$pruefe( 'Wie ging das aus: Überschriften mit ein, zwei, zwölf und 13 Spielen', array_map( 'dct_ausgang_mal', array( 1, 2, 12, 13, 1301 ) ), array( 'Einmal', 'Zweimal', 'Zwölfmal', '13-mal', '1.301-mal' ) );
$t_wa_lv = fn( $seit, $stand, $heim = true, $dazu = array() ) => preg_replace( array( '/\x{2060}/u', '/[\s\x{a0}]+/u' ), array( '', ' ' ), wp_strip_all_tags( dct_ausgang_live( $dazu + array( 'zeit' => time() - $seit * 60, 'heim' => $heim, 'pokal' => false ), array( 'stand' => $stand, 'tore' => array_fill( 0, array_sum( $stand ), array( 'minute' => '12.', 'wir' => true ) ), 'fertig' => false, 'geholt' => time() ) ) ) );
$pruefe( 'Wie ging das aus: Während des Spiels aus Gladbacher Sicht, zur Pause eigens, nichts im Pokal, am Anfang und bei seltenen Ständen', array( (bool) preg_match( '/Liga nach gut 60 Minuten 0:1\. /', $t_wa_lv( 80, array( 1, 0 ), false ) ), (bool) preg_match( '/Liga zur Pause 1:0\. \d+ davon hat es gewonnen, \d+ endeten unentschieden\.$/', $t_wa_lv( 55, array( 1, 0 ) ) ), $t_wa_lv( 80, array( 1, 0 ), true, array( 'pokal' => true ) ), $t_wa_lv( 5, array( 0, 0 ) ), $t_wa_lv( 80, array( 5, 5 ) ) ), array( true, true, '', '', '' ) );
$pruefe( 'Wie ging das aus: Wer den Namen der Seite sucht, findet sie zuerst', array( dct_suche_werkzeuge( 'wie-ging-das-aus' )[0][1] ?? '', dct_suche_werkzeuge( 'wie-ging-das-aus' )[0][4] ?? false ), dct_seite_url( 'wie-ging-das-aus' ) ? array( 'Wie ging das aus?', true ) : array( dct_suche_werkzeuge( 'wie-ging-das-aus' )[0][1] ?? '', dct_suche_werkzeuge( 'wie-ging-das-aus' )[0][4] ?? false ) );
$pruefe( 'Wie ging das aus: Fotos im Lager', array_filter( array_column( dct_ausgang_fotos(), 0 ), fn( $f ) => dct_lager() && ! isset( dct_lager()[ $f ] ) ), array() );

// Wo stand Gladbach?
// „Heißt einer wie du?“: jeder Gladbacher steht genau einmal da, und die Sätze folgen aus den Daten.
$t_vn   = dct_vornamen();
$t_vn_h = dct_vornamen_haeufig();
$pruefe( 'Vornamen: Jeder Gladbacher steht genau einmal da', array( array_sum( $t_vn_h ), count( array_unique( array_column( array_merge( ...array_values( $t_vn ) ), 'id' ) ) ) ), array( count( dct_gladbacher() ), count( dct_gladbacher() ) ) );
$t_vn_j = array_map( fn( $l ) => $l[0]['z'][0][0], array_values( $t_vn ) );
$t_vn_s = $t_vn_j;
sort( $t_vn_s );
$pruefe( 'Vornamen: Sie stehen in der Reihenfolge der Jahre', $t_vn_j, $t_vn_s );
$pruefe( 'Vornamen: Thomas steht vorn', array( key( $t_vn_h ), current( $t_vn_h ) >= 12 ), array( 'Thomas', true ) );
$pruefe( 'Vornamen: Doppelnamen bleiben ganz, ein einzelner Name auch', array( dct_vorname( 'Hans-Jörg Criens' ), dct_vorname( 'Raffael' ) ), array( 'Hans-Jörg', 'Raffael' ) );
$t_vn_w = dct_vornamen_wand();
$pruefe( 'Vornamen: Im Bild steht jeder Name einmal', substr_count( $t_vn_w, 'data-name=' ), count( $t_vn ) );
$pruefe( 'Vornamen: Zwischen den Namen stehen die Jahrzehnte', preg_match_all( '/ist-jahr">(\d{4})</', $t_vn_w, $t_vn_m ) ? array( $t_vn_m[1][0], array_unique( $t_vn_m[1] ) === $t_vn_m[1] ) : array(), array( '1950', true ) );
list( $t_vn_t, $t_vn_p ) = dct_vornamen_elf_text();
$pruefe( 'Vornamen: Die Überschrift zur Mannschaft', $t_vn_t, 'Zwölfmal Thomas, kein Torwart' );
$pruefe( 'Vornamen: Alle mit diesem Namen stehen auf dem Feld', array_sum( array_map( 'count', dct_vornamen_elf()[1] ) ), current( $t_vn_h ) );
$pruefe( 'Vornamen: Der erste Satz zählt sie nach Posten', $t_vn_p[0], 'Neun Abwehrspieler, ein Mittelfeldspieler und zwei Stürmer: Für eine ganze Mannschaft reicht es, nur ins Tor müsste einer von ihnen.' );
$pruefe( 'Vornamen: Der letzte Thomas', end( $t_vn_p ), 'Der letzte war Thomas Kleine, er ging 2010.' );
$t_vn_z = dct_vornamen_zeiten();
$pruefe( 'Vornamen: Auf einer Bahn überschneidet sich niemand', array_filter( array_merge( ...array_column( $t_vn_z, 2 ) ), function ( $b ) {
	foreach ( array_slice( $b, 1 ) as $i => $x ) {
		if ( $b[ $i ][1] > $x[0] ) {
			return true;
		}
	}
	return false;
} ), array() );
$pruefe( 'Vornamen: Jeder Strich ist ein Spieler', array_map( fn( $x ) => array_sum( array_map( 'count', $x[2] ) ), $t_vn_z ), array_map( fn( $x ) => array_sum( array_map( fn( $e ) => count( $e['z'] ), $x[1] ) ), $t_vn_z ) );
$pruefe( 'Vornamen: Die Zeichnung hat keine Striche ohne Breite', preg_match( '/width="(?:-|0")/', implode( '', array_map( fn( $x ) => dct_vornamen_bahnen( $x[2], DCT_VORNAMEN_AB, 2027 ), $t_vn_z ) ) ), 0 );
$t_vn_f = dct_vornamen_sippen();
$pruefe( 'Vornamen: Johannes gewinnt mit seinen Verwandten', array( $t_vn_f[0][0], $t_vn_f[0][1] > current( $t_vn_h ), isset( $t_vn_f[0][2]['Hans-Jürgen'], $t_vn_f[0][2]['Jan'] ) ), array( 'Johannes', true, true ) );
$t_vn_d = array();
foreach ( DCT_VORNAMEN_SIPPEN as $t_vn_n => $t_vn_x ) {
	foreach ( array_filter( explode( ' ', $t_vn_x[0] . ' ' . $t_vn_x[1] ) ) as $t_vn_y ) {
		$t_vn_d[ $t_vn_y ][] = $t_vn_n;
	}
}
$pruefe( 'Vornamen: Kein Name gehört zu zwei Familien, und keiner steht doppelt', array_filter( $t_vn_d, fn( $x ) => count( $x ) > 1 ), array() );
$pruefe( 'Vornamen: Jede Familie hat einen Gladbacher', count( $t_vn_f ), count( DCT_VORNAMEN_SIPPEN ) );
$t_vn_k = dct_vornamen_js();
$pruefe( 'Vornamen: Das Skript kennt alle und findet für jeden eine Seite', array( count( $t_vn_k['leute'] ), array_filter( $t_vn_k['leute'], fn( $x ) => '' === $x[0] || '' === $x[2] || str_contains( $x[1], $x[0] ) || ! str_starts_with( $x[6], '/' ) && ! str_starts_with( $x[6], '?' ) ) ), array( count( dct_gladbacher() ), array() ) );
$pruefe( 'Vornamen: Nur wer unter einem Namen spielte, steht ohne Nachnamen da', array_values( array_map( fn( $e ) => $e['n'], array_filter( dct_gladbacher(), fn( $e ) => '' === dct_vornamen_nach( $e ) ) ) ), array_values( array_map( fn( $e ) => $e['n'], array_filter( dct_gladbacher(), fn( $e ) => ! str_contains( $e['n'], ' ' ) ) ) ) );
$pruefe( 'Vornamen: Bei Zé António steht der Name nicht doppelt', dct_vornamen_nach( dct_gladbacher()['ze-antonio'] ), 'António' );
$pruefe( 'Vornamen: Karlheinz zählt wie Karl-Heinz', array( dct_vornamen_teile( 'Karlheinz' ), dct_vornamen_teile( 'Karl-Heinz' ), dct_vornamen_teile( 'Karl' ), isset( array_column( $t_vn_f, 2, 0 )['Heinrich']['Karlheinz'] ) ), array( array( 'Karl', 'Heinz' ), array( 'Karl', 'Heinz' ), array( 'Karl' ), true ) );
$pruefe( 'Vornamen: Hinter jedem Rufnamen steht ein Gladbacher', array_filter( DCT_VORNAMEN_RUFNAMEN, fn( $x ) => array_diff( explode( ' ', $x ), array_merge( array_keys( $t_vn ), array( 'Georg' ) ) ) ), array() );
$pruefe( 'Vornamen: Und kein Rufname steht schon in der Liste', array_intersect( array_keys( DCT_VORNAMEN_RUFNAMEN ), array_merge( array_keys( $t_vn ), array_keys( $t_vn_d ) ) ), array() );
$pruefe( 'Vornamen: Jede Spielerin, die auf der Seite der Frauen vorkommt, ist dabei', array_diff( array( 'Sarah Abu Sabbah', 'Sarah Schmitz', 'Emily Tichelkamp', 'Mia Giesen', 'Jil Frehse', 'Luca Graf', 'Yvonne Zielinski', 'Kerstin Bogenschütz' ), array_keys( DCT_VORNAMEN_FRAUEN ) ), array() );
$pruefe( 'Vornamen: Trainer, die hier spielten, stehen nicht doppelt da', array_intersect( array_column( $t_vn_k['dazu'], 0 ), array_column( dct_gladbacher(), 'n' ) ), array() );

// „Wäre, wäre, Fahrradkette“: Nach der Regel, die damals galt, muss jede Tabelle genau so herauskommen, wie sie war.
$t_rj  = dct_regel_jahre();
$t_neu = fn( $j, $r ) => array_column( dct_regel_tabelle( $j, $r ), 'name' );
$pruefe( 'Regeln: 61 Spielzeiten seit dem Aufstieg', array( count( $t_rj ) >= 61, $t_rj[0] ), array( true, 1965 ) );
$pruefe( 'Regeln: Mit der Regel von damals bleibt jede Tabelle, wie sie war', array_values( array_filter( $t_rj, fn( $j ) => array_column( dct_spielzeit( $j )['tabelle'], 0 ) !== $t_neu( $j, dct_regel_damals( $j ) ) ) ), array() );
$pruefe( 'Regeln: Die Punkte von damals stimmen auch', array_values( array_filter( $t_rj, fn( $j ) => array_filter( dct_regel_tabelle( $j, dct_regel_damals( $j ) ), fn( $l ) => $l['wert'] !== $l['zeile'][6] ) ) ), array() );
$pruefe( 'Regeln: Jede Tabelle hat alle Vereine genau einmal', array_sum( array_map( fn( $j ) => count( array_filter( array_keys( DCT_REGELN ), fn( $r ) => count( array_unique( $t_neu( $j, $r ) ) ) !== dct_spielzeit( $j )['vereine'] ) ), $t_rj ) ), 0 );
$pruefe( 'Regeln: 2009 hätte Gladbach mit zwei Punkten pro Sieg in die Relegation gemusst', array( dct_regel_platz( 2008, 'zwei' ), dct_regel_satz( 2008, 'zwei' )[0], str_contains( dct_regel_satz( 2008, 'zwei' )[1], 'In die Relegation hätte Gladbach gemusst und nicht Cottbus.' ), array_column( dct_regel_tabelle( 2008, 'zwei' ), 'wert', 'name' )['Bielefeld'] ), array( array( 15, 16 ), 'Gladbach wäre Sechzehnter geworden, nicht Fünfzehnter', true, 24 ) );
$pruefe( 'Regeln: 1974 sind Bayern und Gladbach mit drei Punkten pro Sieg punktgleich', array_map( fn( $l ) => array( $l['name'], $l['wert'], $l['zeile'][4] - $l['zeile'][5] ), array_slice( dct_regel_tabelle( 1973, 'drei' ), 0, 2 ) ), array( array( 'Bayern', 69, 42 ), array( 'Gladbach', 69, 41 ) ) );
$pruefe( 'Regeln: 1978 hilft Gladbach keine der sechs Regeln', array_filter( array_keys( DCT_REGELN ), fn( $r ) => dct_regel_platz( 1977, $r )[1] <= 1 + array_search( 'Köln', $t_neu( 1977, $r ), true ) - 1 ), array() );
$pruefe( 'Regeln: Die fünf Meistertitel bleiben nach jeder Punktregel', array_unique( array_map( fn( $r ) => implode( ' ', dct_regel_titel()[ $r ] ), array( 'echt', 'drei', 'zwei', 'quot' ) ) ), array( '1970 1971 1975 1976 1977' ) );
$pruefe( 'Regeln: 1983, 1984, 2000 und 2001 hätte eine andere Punktregel den Meister geändert', array_map( fn( $m ) => $m[0] . ' ' . $m[2] . ' ' . $m[3], dct_regel_meister() ), array( '1982 Bremen drei', '1983 HSV drei', '1999 Leverkusen zwei', '1999 Leverkusen quot', '2000 Schalke zwei', '2000 Schalke quot' ) );
$pruefe( 'Regeln: Ohne Gladbach in der Bundesliga stehen die ersten Zwei mit 34 Spielen da', array_merge( array_diff( array_keys( array_filter( array_combine( $t_rj, array_map( fn( $j ) => 1 !== dct_spielzeit( $j )['liga'], $t_rj ) ) ) ), array_keys( DCT_REGEL_OHNE_UNS ) ), array_filter( array_merge( ...array_values( DCT_REGEL_OHNE_UNS ) ), fn( $r ) => 34 !== $r[1] + $r[2] + $r[3] || 3 * $r[1] + $r[2] !== $r[6] ) ), array() );
$pruefe( 'Regeln: Wer Meister gewesen wäre und wer nicht, wer absteigt und wer in die Relegation muss', array( dct_regel_satz( 1973, 'siege' ), dct_regel_satz( 1981, 'tore' )[1], dct_regel_satz( 1965, 'zwei' ) ), array( array( 'Gladbach wäre Meister geworden, nicht Zweiter', 'Bayern wäre den Titel los gewesen. Zwölf von 18 Vereinen hätten auf einem anderen Platz gestanden.' ), 'Leverkusen wäre direkt abgestiegen, Darmstadt hätte in die Relegation gemusst. 14 von 18 Vereinen hätten auf einem anderen Platz gestanden.', array( 'Gladbach wurde Dreizehnter', 'Zwei Punkte für einen Sieg gab es 1965/66 wirklich. Bei gleichen Punkten zählte aber der Torquotient und nicht die Tordifferenz. Geändert hätte das nichts.' ) ) );
$pruefe( 'Regeln: Die Geschichten nennen Zahlen, die in den Tabellen stehen', array( dct_spielzeit( 2008 )['tabelle'][17], array_slice( dct_regel_tabelle( 2000, 'zwei' )[0], 0, 4 ), array_column( array_slice( dct_regel_tabelle( 1983, 'drei' ), 0, 3 ), 'wert', 'name' ) ), array( array( 'Bielefeld', 4, 16, 14, 29, 56, 28 ), array( 'name' => 'Gladbach', 'alt' => 2, 'wert' => 45, 'rang' => array( 45, 31, 62 ) ), array( 'HSV' => 69, 'Gladbach' => 69, 'Stuttgart' => 67 ) ) );
$pruefe( 'Regeln: Der Satz auf der Seite der Spielzeit', array( wp_strip_all_tags( dct_regel_zur_saison( 2008 ) ), wp_strip_all_tags( dct_regel_zur_saison( 1975 ) ), dct_regel_zur_saison( 1950 ) ), array( 'Mit zwei Punkten pro Sieg wäre Gladbach Sechzehnter geworden, nicht Fünfzehnter.', 'Mit drei Punkten pro Sieg hätte Gladbach genauso gestanden.', '' ) );

// „Das hatten wir schon mal“: Die Punkte stimmen mit den Tabellen überein, und was unter den fünf Paaren steht, stimmt noch.
$t_zw  = dct_zwilling_alle();
$t_zwl = array_filter( $t_zw, fn( $z ) => 1 === $z['l'] && $z['platz'] );
$t_zwa = fn( $a, $b, $n = 99 ) => array_map( fn( $x, $y ) => abs( $x - $y ), array_slice( $t_zw[ $a ]['r'], 0, min( $n, count( $t_zw[ $a ]['r'] ), count( $t_zw[ $b ]['r'] ) ) ), array_slice( $t_zw[ $b ]['r'], 0, min( $n, count( $t_zw[ $a ]['r'] ), count( $t_zw[ $b ]['r'] ) ) ) );
$pruefe( 'Zwilling: 3 Punkte je Sieg und einer je Remis, in jeder Spielzeit', array_keys( array_filter( $t_zw, fn( $z, $j ) => $z['platz'] && end( $z['r'] ) !== 3 * dct_spielzeit( $j )['s'] + dct_spielzeit( $j )['u'], ARRAY_FILTER_USE_BOTH ) ), array() );
$pruefe( 'Zwilling: Der Abstand ist derselbe, egal von welcher Seite', round( dct_zwilling_abstand( $t_zw[1970], $t_zw[1999] ) - dct_zwilling_abstand( $t_zw[1999], $t_zw[1970] ), 9 ), 0.0 );
$t_zwp = array();
foreach ( $t_zwl as $a => $x ) {
	foreach ( $t_zwl as $b => $y ) {
		if ( $a < $b ) {
			$t_zwp[ $a . ' ' . $b ] = round( dct_zwilling_abstand( $x, $y ), 6 );
		}
	}
}
asort( $t_zwp );
$pruefe( 'Zwilling: Die engsten Verwandten sind 1967/68 und 1984/85, genauso nah nur 2023/24 und 2025/26', array( array_keys( $t_zwp, min( $t_zwp ), true ), min( $t_zwp ), max( $t_zwa( 1967, 1984 ) ) ), array( array( '1967 1984', '2023 2025' ), 1.0, 3 ) );
$pruefe( 'Zwilling: Am weitesten auseinander sind 1969/70 und 1998/99', array( array_key_last( $t_zwp ), end( $t_zw[1969]['r'] ) - end( $t_zw[1998]['r'] ), $t_zw[1969]['r'][10] > end( $t_zw[1998]['r'] ), $t_zw[1969]['r'][9] > end( $t_zw[1998]['r'] ) ), array( '1969 1998', 53, true, false ) );
$pruefe( 'Zwilling: Zweimal zehn Punkte und Platz 18 nach der Hinrunde', array( $t_zw[1998]['r'][16], $t_zw[2010]['r'][16], $t_zw[1998]['p'][16], $t_zw[2010]['p'][16], array_sum( $t_zwa( 1998, 2010, 17 ) ), end( $t_zw[1998]['r'] ) - 10, end( $t_zw[2010]['r'] ) - 10 ), array( 10, 10, 18, 18, 17, 11, 26 ) );
$pruefe( 'Zwilling: 1970/71 und 1975/76 gleichauf vom zweiten bis zum achten und vom 15. bis zum 20. Spiel', array( implode( '', array_slice( $t_zwa( 1970, 1975 ), 0, 9 ) ), implode( '', array_slice( $t_zwa( 1970, 1975 ), 13, 8 ) ), $t_zw[1970]['r'][16], end( $t_zw[1970]['r'] ) - end( $t_zw[1975]['r'] ) ), array( '200000001', '20000003', 34, 9 ) );
$t_zwg = array();
foreach ( $t_zw as $a => $x ) {
	foreach ( $t_zw as $b => $y ) {
		if ( $a < $b ) {
			$t_zwg[ $a . ' ' . $b ] = strspn( implode( '', array_map( fn( $v ) => min( 1, $v ), $t_zwa( $a, $b ) ) ), '0' );
		}
	}
}
arsort( $t_zwg );
$pruefe( 'Zwilling: Neun Spiele im Gleichschritt, sonst höchstens sieben', array( array_slice( $t_zwg, 0, 1 ), array_values( $t_zwg )[1], dct_wostand_spiel( $t_zw[1987]['s'][9] ) === '' ), array( array( '1968 1987' => 9 ), 7, false ) );
$pruefe( 'Zwilling: Die Plätze am Ende stimmen', array( $t_zw[1967]['platz'], $t_zw[1984]['platz'], $t_zw[1970]['platz'], $t_zw[1975]['platz'], $t_zw[1968]['platz'] < $t_zw[1987]['platz'] ), array( 3, 4, 1, 1, true ) );
list( $t_zwj, $t_zwb, $t_zwn ) = dct_zwilling_start();
$pruefe( 'Zwilling: Die Seite beginnt mit der jüngsten Saison und der, die ihr am nächsten kommt', array( $t_zwj >= 2025, $t_zwj !== $t_zwb, $t_zwn <= count( $t_zw[ $t_zwj ]['r'] ), count( dct_zwilling_nah( $t_zwj ) ), count( dct_zwilling_nah( 1999 ) ) ), array( true, true, true, 5, 2 ) );
$pruefe( 'Zwilling: Sätze', array( dct_zwilling_titel( $t_zw[2010], $t_zw[1998], 17 ), dct_zwilling_titel( $t_zw[2010], $t_zw[1998], 34 ), dct_zwilling_titel( $t_zw[1970], $t_zw[1975], 9 ), str_replace( "\u{a0}", ' ', dct_zwilling_ende( $t_zw[2010] ) ), str_replace( "\u{a0}", ' ', dct_zwilling_ende( $t_zw[2008] ) ), dct_zwilling_fazit( $t_zw[1976], array( 1969 => 1, 1998 => 1, 2008 => 1 ) ), dct_zwilling_fazit( $t_zw[1976], array( 2008 => 1 ) ) ), array( 'Nach 17 Spielen stand es gleich', 'Nach 34 Spielen lag 2010/11 um 15 Punkte vorn', 'Nach 9 Spielen lag 1970/71 um einen Punkt vorn', 'Platz 16 und Rettung in der Relegation, 36 Punkte', 'Platz 15 mit 31 Punkten', 'Meister wurde Gladbach in einer davon: 1969/70. Abgestiegen ist Gladbach in einer davon: 1998/99.', 'Meister wurde Gladbach in keiner davon, abgestiegen ist es auch nie.' ) );
$pruefe( 'Zwilling: 1970/71 zog 1975/76 erst in den letzten neun Spielen davon', array( $t_zw[1970]['r'][20] - $t_zw[1975]['r'][20], $t_zw[1970]['r'][24] - $t_zw[1975]['r'][24], min( array_map( fn( $i ) => $t_zw[1970]['r'][ $i ] - $t_zw[1975]['r'][ $i ], range( 25, 33 ) ) ) ), array( -3, 0, 2 ) );
$pruefe( 'Zwilling: 628 Zuschauer im Schnitt waren es wegen Corona', array( dct_zwilling_dazu( $t_zw[2020] )[2], str_contains( dct_zwilling_dazu( $t_zw[2018] )[2], 'Corona' ), str_contains( dct_zwilling_dazu( $t_zw[2022] )[2], 'Corona' ) ), array( '628, wegen Corona', false, false ) );
$pruefe( 'Stationen: Die Tore für Gladbach zählen wir selbst, andere Vereine nicht', array( dct_stationen_tore( array( 'name' => 'Florian Neuhaus' ), array( '2023/24', 'Gladbach', 'Bundesliga', 25, 3 ) ), dct_stationen_tore( array( 'name' => 'Florian Neuhaus' ), array( '2017/18', 'Düsseldorf', '2. Bundesliga', 27, 6 ) ), dct_stationen_tore( array( 'name' => 'Gibt Es Nicht' ), array( '2023/24', 'Gladbach', 'Bundesliga', 28, 2 ) ) ), array( array( 4, true ), array( 6, false ), array( 2, false ) ) );
$pruefe( 'Zwilling: Die Zahlen nebeneinander', dct_zwilling_zahlen( $t_zw[2008], 34 ), array( 'punkte' => 31, 's' => 8, 'u' => 7, 'n' => 19, 'tore' => 39, 'gegen' => 62, 'heim' => 19, 'weg' => 12 ) );
$pruefe( 'Zwilling: Auf der Seite der Spielzeit steht die ähnlichste', array( wp_strip_all_tags( dct_zwilling_zur_saison( 1967 ) ), str_contains( dct_zwilling_zur_saison( 1967 ), '#1967-1984' ), dct_zwilling_zur_saison( 1950 ) ), array( 'Am ähnlichsten verlief 1984/85, Spiel für Spiel verglichen.', true, '' ) );

// „Ihr schon wieder“: Jedes Gegentor auf den Spielzetteln steht genau einmal in der Strichliste, mit derselben Minute und Art.
$t_st  = dct_striche();
$t_sto = array();
foreach ( $t_st['leute'] as $t_stn => $t_stt ) {
	foreach ( $t_stt as $x ) {
		$s         = $t_st['spiele'][ $x[0] ];
		$t_sto[]   = $s[0] . ' ' . $s[6] . ' ' . implode( ':', array( $s[3], $s[4] ) ) . ' ' . $s[2] . ' ' . $s[1] . ' ' . $x[1] . ' ' . $x[2];
		$t_stw[]   = array( $s[0] . ' ' . $x[1] . ' ' . $x[2], $t_stn );
	}
}
$t_stz = array();
$t_stk = array();
$t_ste = 0;
foreach ( dct_profil_zeiten() as $t_stp ) {
	if ( $t_stp['jahr'] < 1965 ) {
		continue;
	}
	foreach ( dct_zettel( $t_stp['jahr'] ) as $z ) {
		if ( 'nicht gewertet' === ( $z['hinweis'] ?? '' ) || dct_ist_sonderspiel( $z ) ) {
			continue;
		}
		foreach ( $z['lauf'] ?? dct_zettel_tisch( $z )['lauf'] ?? array() as $x ) {
			if ( (bool) $x[2] === (bool) $z['heim'] ) {
				continue;
			}
			if ( 'Eigentor' === $x[4] ) {
				++$t_ste;
				continue;
			}
			$art       = ( 'Elfmeter' === $x[4] ? 1 : 0 ) + ( $x[1] && $x[0] > 45 ? 2 : 0 ) + ( 120 === $z['dauer'] && $x[0] > 90 ? 4 : 0 );
			$t_stz[]   = dct_tag( $z['zeit'] ) . ' ' . dct_zettel_kurz( $z ) . ' ' . implode( ':', $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] ) ) . ' ' . ( $z['heim'] ? 1 : 0 ) . ' ' . ( dct_archiv_verein( $z['gegner'] ) ?: $z['gegner'] ) . ' ' . $x[0] . ' ' . $art;
			$t_stk[ dct_tag( $z['zeit'] ) . ' ' . $x[0] . ' ' . $art ][] = $x[3];
		}
	}
}
sort( $t_sto );
sort( $t_stz );
$pruefe( 'Strichliste: Jedes Gegentor steht genau einmal da', array( count( $t_stz ) > 3390, array_slice( array_diff( $t_sto, $t_stz ), 0, 3 ), array_slice( array_diff( $t_stz, $t_sto ), 0, 3 ), count( $t_sto ) === count( $t_stz ) ), array( true, array(), array(), true ) );
// Der Nachname stimmt mit dem Spielzettel überein. Ausnahmen sind andere Schreibweisen und die sieben Streitfälle.
$t_stf  = fn( $n ) => strtolower( (string) preg_replace( '/[^a-z]/i', '', remove_accents( $n ) ) );
$t_stx  = array();
foreach ( $t_stw as list( $t_sts, $t_stn ) ) {
	$da = implode( '|', array_map( $t_stf, $t_stk[ $t_sts ] ?? array() ) );
	$teile = array_filter( preg_split( '/[\s-]+/', $t_stn ), fn( $x ) => strlen( $x ) > 2 && str_contains( $da, $t_stf( $x ) ) );
	if ( ! $teile ) {
		$t_stx[] = $t_stn . ' ' . $t_sts . ' ' . $da;
	}
}
$pruefe( 'Strichliste: Die Namen passen zu den Spielzetteln (' . count( $t_stx ) . ' andere Schreibweisen: ' . implode( ', ', array_slice( $t_stx, 0, 4 ) ) . ')', count( $t_stx ) < 120, true );
$t_stu = array();
foreach ( $t_st['spiele'] as $s ) {
	$jahr = dct_striche_jahr( $s );
	if ( ! dct_zettel_finden( $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 ) . '/' . $s[6] ) ) {
		$t_stu[] = $jahr . ' ' . $s[6];
	}
}
$pruefe( 'Strichliste: Zu jedem Spiel gibt es den Spielbericht', $t_stu, array() );
$pruefe( 'Strichliste: Keine zwei Spieler teilen sich eine Adresse', count( array_unique( array_map( 'dct_striche_id', array_keys( $t_st['leute'] ) ) ) ), count( $t_st['leute'] ) );
$t_sta = function ( $wer ) use ( $t_st ) {
	$nr = array_unique( array_column( $t_st['leute'][ $wer ], 0 ) );
	return array( count( $t_st['leute'][ $wer ] ), count( $nr ) ) + array( 2 => count_chars( implode( '', array_map( fn( $n ) => dct_striche_art( $t_st['spiele'][ $n ] ), $nr ) ), 3 ) );
};
$pruefe( 'Strichliste: Die Geschichten von Müller und Reus stimmen', array( $t_sta( 'Gerd Müller' ), substr( strip_tags( dct_striche_satz( $t_st['leute']['Gerd Müller'] ) ), 0, 200 ), $t_sta( 'Marco Reus' ), dct_striche_satz( $t_st['leute']['Marco Reus'] ) ), array( array( 14, 12, 'nu' ), 'Er traf in zwölf Spielen. Gladbach spielte fünfmal unentschieden und verlor siebenmal.', array( 11, 9, 'n' ), 'Er traf in neun Spielen. Gladbach hat alle neun verloren.' ) );
$t_stm = fn( $wer ) => array_map( fn( $x ) => array( $t_st['spiele'][ $x[0] ][0], $t_st['spiele'][ $x[0] ][1], $t_st['spiele'][ $x[0] ][3] . ':' . $t_st['spiele'][ $x[0] ][4], $x[1], $x[2] & 1 ), $t_st['leute'][ $wer ] );
$pruefe( 'Strichliste: Zwei Torhüter trafen, jeder nur vom Punkt', array( $t_stm( 'Manfred Manglitz' ), $t_stm( 'Hans-Jörg Butt' ) ), array( array( array( 19670603, 'Duisburg', '3:1', 87, 1 ) ), array( array( 19990514, 'HSV', '2:2', 90, 1 ), array( 20010908, 'Leverkusen', '0:1', 3, 1 ) ) ) );
$t_std = array_map( fn( $d ) => array( $d[0], $t_st['spiele'][ $d[1][0][0] ], count( $d[1] ) ), dct_striche_dreimal() );
$t_ste = array_count_values( array_map( fn( $d ) => $d[0] . ' ' . dct_spielzeit_von( $d[1][0] ), $t_std ) );
$pruefe( 'Strichliste: Drei an einem Tag', array( array_keys( $t_ste, 2, true ), array_values( array_map( fn( $d ) => $d[0] . ' ' . intdiv( $d[1][0], 10000 ) . ' ' . $d[1][1] . ' ' . $d[2], array_filter( $t_std, fn( $d ) => $d[2] > 3 ) ) ), count( $t_std ) >= 32 ), array( array( 'Ulf Kirsten 1998', 'Lothar Emmerich 1965' ), array( 'Hugo Dausmann 1966 Bremen 4' ), true ) );
$pruefe( 'Strichliste: Die Familien stehen alle in der Liste', array( array_values( array_filter( array_merge( ...array_merge( ...array_values( DCT_STRICHE_FAMILIE ) ) ), fn( $n ) => ! isset( $t_st['leute'][ $n ] ) ) ), count( $t_st['leute']['Klaus Allofs'] ) + count( $t_st['leute']['Thomas Allofs'] ), $t_stm( 'Niels Schlotterbeck' )[0][1], intdiv( $t_stm( 'Niels Schlotterbeck' )[0][0], 10000 ), count( $t_st['leute']['Niels Schlotterbeck'] ) ), array( array(), 24, 'Rostock', 1992, 1 ) );
$pruefe( 'Strichliste: Verwandte stehen nach Toren geordnet, und die Zahlen lesen sich richtig', array( dct_striche_familie( 'Brüder' )[0], array_filter( array_keys( DCT_STRICHE_FAMILIE ), fn( $art ) => count( dct_striche_familie( $art ) ) !== count( DCT_STRICHE_FAMILIE[ $art ] ) ), dct_striche_beide( 9, 5 ), dct_striche_beide( 7, 1 ), dct_striche_beide( 1, 3 ), dct_striche_beide( 1, 1 ), dct_striche_beide( 2, 2 ) ), array( array( 'Klaus Allofs', 'Thomas Allofs', 15, 9 ), array(), '9 und 5 Tore', '7 Tore und 1 Tor', '1 Tor und 3 Tore', 'je ein Tor', 'je zwei Tore' ) );
$pruefe( 'Strichliste: „H. Kane“ vom Spielzettel ist Harry Kane, „Kane“ und „X. Kane“ bleiben stehen', array_map( fn( $n ) => dct_striche_finden( $n, $t_st, 2026 ), array( 'H. Kane', 'X. Kane', 'Kane', 'Harry Kane', 'D. Mokwa' ) ), array( 'Harry Kane', 'X. Kane', 'Kane', 'Harry Kane', 'David Mokwa' ) );
$pruefe( 'Strichliste: Jeder Verein zählt für sich, Meiderich zu Duisburg', array( array_sum( array_map( 'array_sum', dct_striche_vereine() ) ) === count( $t_sto ), isset( dct_striche_vereine()['Meiderich'] ) || isset( dct_striche_vereine()['Union'] ) || count( dct_striche_verein( 'Union Berlin' ) ) < 10, dct_striche_vereine()['Duisburg']['Manfred Manglitz'] ?? 0, dct_striche_beste( dct_striche_vereine()['Bayern'] ) ), array( true, false, 1, array( 'Gerd Müller', '14' ) ) );
$t_sts = fn( $q ) => array_map( fn( $t ) => $t[1] . ( str_contains( $t[3], '/ihr-schon-wieder/#' ) ? ' ' . (int) $t[2] : '' ), array_values( array_filter( dct_suche_treffer( $q ), fn( $t ) => in_array( $t[0], array( 'Gegenspieler', 'Torschütze' ), true ) ) ) );
$pruefe( 'Strichliste: Die Suche kennt jeden Torschützen mit vollem Namen und hält Brüder auseinander', array( $t_sts( 'Klaus Allofs' ), array_slice( $t_sts( 'Allofs' ), 0, 2 ), $t_sts( 'Gerd Müller' )[0], $t_sts( 'sané' )[0], dct_suche_treffer( 'Marco Reus' )[0][0], in_array( 'Marco Reus 11', $t_sts( 'Marco Reus' ), true ), array_slice( $t_sts( 'Niels Schlotterbeck' ), 0, 1 ) ), array( array( 'Klaus Allofs 15' ), array( 'Klaus Allofs 15', 'Thomas Allofs 9' ), 'Gerd Müller 14', 'Souleyman Sané 4', 'Gladbacher', true, array( 'Niels Schlotterbeck 1' ) ) );
$t_stg = array_filter( dct_vorschlag_zeilen(), fn( $z ) => str_contains( $z[3], '/ihr-schon-wieder/#' ) );
$pruefe( 'Strichliste: Auch die Vorschläge kennen sie, aber keinen, der selbst Gladbacher war', array( count( $t_stg ) > 90, in_array( 'Klaus Allofs', array_column( $t_stg, 1 ), true ), array_intersect( array_column( $t_stg, 1 ), array_column( dct_gladbacher(), 'n' ) ) ), array( true, true, array() ) );
$t_stv = dct_striche_satz_verein( 'Bayern' );
$pruefe( 'Strichliste: Der Satz auf den Seiten der Gegner', array( str_contains( $t_stv, 'Am häufigsten traf Gerd Müller gegen Gladbach, 14-' ), str_contains( $t_stv, '#verein-bayern' ), substr_count( $t_stv, '<path' ), dct_striche_satz_verein( 'Marburg' ), str_contains( dct_striche_satz_verein( 'Union Berlin' ), 'Danilho Doekhi' ) ), array( true, true, 14, '', true ) );

// „Am Wetter lag es nicht“: Kein Messwert darf Unsinn sein, kein Heimspiel ohne Wetter, und was die Seite behauptet, muss aus den Werten folgen.
$t_wd = dct_wetter_daten();
$t_wa = dct_wetter_spiele();
$t_wx = array_filter( $t_wd['tage'], fn( $w ) => $w[2] < -200 || $w[2] > 400 || $w[3] < 0 || $w[3] > 1000 || $w[1] > 45 || ( null !== $w[4] && ( $w[4] < 0 || $w[4] > 60 ) ) || ( null !== $w[5] && ( $w[5] < 7 || $w[5] > 160 ) ) || ( null !== $w[6] && ( $w[6] < 0 || $w[6] > 170 ) ) );
$pruefe( 'Wetter: Alle Messwerte sind möglich', array( $t_wx, count( $t_wd['tage'] ) >= 2399, count( array_unique( $t_wd['orte'] ) ) === count( $t_wd['orte'] ) ), array( array(), true, true ) );
$t_wf = array_filter( array_merge( dct_alle_spiele(), dct_pokal() ), fn( $s ) => 1 === (int) $s['heim'] && ( $s['sicher'] ?? true ) && is_int( $s['tore'] ) && ! in_array( dct_tag( $s['datum'] ), array( 20210224 ), true ) && dct_tag( $s['datum'] ) < 20260701 && ! dct_wetter_am( dct_tag( $s['datum'] ) ) );
// Gegen Manchester City spielte Gladbach 2021 sein Heimspiel in Budapest.
$pruefe( 'Wetter: Kein Heimspiel ohne Werte', array_map( fn( $s ) => dct_tag( $s['datum'] ) . ' ' . $s['gegner'], array_values( $t_wf ) ), array() );
$t_wl = fn( $feld, $auf, $n ) => array_map( fn( $s ) => $s[ $feld ] . ' ' . dct_wetter_spiel( $s )[0], dct_wetter_liste( $feld, $auf, $n ) );
$pruefe( 'Wetter: Die äußersten Werte', array( $t_wl( 'tx', true, 1 ), $t_wl( 'tx', false, 1 ), $t_wl( 'nass', false, 2 ), $t_wl( 'rs', false, 1 ), $t_wl( 'sh', false, 1 ), $t_wl( 'fx', false, 1 ) ), array( array( '-8.7 0:0 bei Hertha' ), array( '35.2 1:1 bei Bremen' ), array( '35.5 4:0 bei Köln', '26.4 1:3 bei Bayern' ), array( '9.7 2:0 gegen Bochum' ), array( '22 0:0 bei Wolfsburg' ), array( '114 1:1 bei Rostock' ) ) );
$t_wh = array_slice( array_values( array_filter( dct_alle_spiele(), fn( $s ) => dct_tag( $s['datum'] ) > 20100701 && dct_tag( $s['datum'] ) < 20110701 ) ), 0, 17 );
$pruefe( 'Wetter: Der nasse Derbysieg war einer von zwei Siegen der Hinrunde 2010/11', array( array_values( array_map( fn( $s ) => dct_tag( $s['datum'] ), array_filter( $t_wh, fn( $s ) => $s['tore'] > $s['gegen'] ) ) ), $t_wa[20101113]['rs'], $t_wa[20101113]['ab'], $t_wa[20101113]['bis'], $t_wa[20100829]['rs'] ), array( array( 20100829, 20101113 ), 4.1, 15, 18, 0.7 ) );
$t_wn = array_filter( $t_wa, fn( $s ) => null !== $s['rs'] );
$pruefe( 'Wetter: Die Stunden des Spiels passen zum Anpfiff und sind nie nasser als der Tag', array( count( $t_wn ) > 550, array_filter( $t_wn, fn( $s ) => $s['rs'] > $s['rg'] || $s['bis'] - $s['ab'] < 2 || $s['bis'] - $s['ab'] > 3 || $s['ab'] < 13 || $s['ab'] > 20 ), array_values( array_filter( dct_zettel( 2022 ), fn( $z ) => ! $z['pokal'] && abs( (int) wp_date( 'G', $z['zeit'] ) - $t_wa[ dct_tag( $z['zeit'] ) ]['ab'] ) > 1 ) ) ), array( true, array(), array() ) );
$t_wi = dct_wetter_im_regen();
$pruefe( 'Wetter: Auch während des Spiels macht Regen keinen Unterschied', array( $t_wi[0] > 50, $t_wi[2] > 220, abs( $t_wi[1] - $t_wi[3] ) < .1 ), array( true, true, true ) );
$t_wg = fn( $tag ) => isset( $t_wa[ $tag ] ) ? dct_wetter_spiel( $t_wa[ $tag ] )[0] . ' ' . (int) round( $t_wa[ $tag ]['rr'] ) : '';
$pruefe( 'Wetter: Die verlegten Spiele', array( $t_wg( 20200209 ), $t_wg( 20200311 ), $t_wg( 20240207 ), $t_wg( 20240312 ) ), array( '', '2:1 gegen Köln 4', '', '1:2 bei Saarbrücken 24' ) );
$t_wv = dct_wetter_vergleich();
$pruefe( 'Wetter: Zu Hause kommt fast immer dasselbe heraus, nur bei Wärme etwas mehr', array( count( $t_wv ), array_filter( array_slice( $t_wv, 1, 5 ), fn( $v ) => abs( $v[3] - $t_wv[0][3] ) > .07 ), $t_wv[6][3] > $t_wv[0][3] + .07, $t_wv[1][2] + $t_wv[2][2] === $t_wv[0][2] ), array( 7, array(), true, true ) );
$t_wr = dct_wetter_grade();
$pruefe( 'Wetter: Jedes Spiel steckt in genau einer Säule', array( array_sum( array_map( fn( $e ) => $e[0] + $e[1] + $e[2], $t_wr ) ), count( dct_wetter_js()['grade'] ), array_keys( $t_wr ) === range( dct_wetter_js()['von'], array_key_last( $t_wr ) ) ), array( count( $t_wa ), count( $t_wr ), true ) );
$pruefe( 'Wetter: Die Sätze', array( dct_wetter_satz( -6, array( 0, 2, 0 ) ), dct_wetter_satz( 0, array( 1, 0, 0 ) ), dct_wetter_satz( 31, array( 2, 1, 1 ) ), dct_wetter_satz( 4, array( 24, 13, 1 ) ), dct_wetter_satz( -7, array( 0, 0, 0 ) ) ), array( 'Bei minus 6 Grad hat Gladbach zweimal gespielt, und beide Spiele endeten unentschieden.', 'Bei 0 Grad hat Gladbach erst einmal gespielt: ein Sieg.', 'Bei 31 Grad hat Gladbach viermal gespielt: zwei Siege, ein Remis und eine Niederlage.', 'Bei 4 Grad hat Gladbach 38-mal gespielt: 24 Siege, 13 Remis und 1 Niederlage.', 'Bei minus 7 Grad hat Gladbach noch nie gespielt.' ) );
$pruefe( 'Wetter: Der Anteil der Siege, erst ab zehn Spielen', array( dct_wetter_quote( array( 10, 0, 0 ) ), dct_wetter_quote( array( 43, 27, 30 ) ), dct_wetter_quote( array( 5, 2, 2 ) ), dct_wetter_js()['sieg'] ), array( 'Das sind 100 Prozent Siege, über alle Spiele sind es 43.', 'Das sind 43 Prozent Siege, über alle Spiele sind es genauso viele.', '', 43 ) );
$pruefe( 'Wetter: Zwei Remis stehen beide da', array( dct_wetter_spiel( $t_wr[-6][3] )[0], dct_wetter_spiel( $t_wr[-6][4] )[0], $t_wr[35][4] ), array( '2:2 bei 1860 München', '0:0 bei Wolfsburg', null ) );
$t_wm = array( 'tx' => -2.6, 'rr' => 1.2, 'rg' => null, 'rs' => null, 'nass' => 1.2, 'sh' => 1, 'fx' => 64, 'sd' => 8.4, 'ort' => 'Tönisvorst', 'km' => 12, 'von' => array( 'sh' => '', 'fx' => 'Düsseldorf', 'sd' => 'Düsseldorf', 'rg' => '' ) );
$t_wq = array( 'tx' => 12.4, 'sh' => null, 'fx' => null, 'sd' => null, 'km' => 1, 'ab' => 15, 'bis' => 18 ) + $t_wm;
$pruefe( 'Wetter: Der Satz im Spielbericht', array( dct_wetter_text( $t_wm ), dct_wetter_wort( $t_wm ), dct_wetter_text( array( 'nass' => 0.0 ) + $t_wq ), dct_wetter_wort( array( 'nass' => 12.0 ) + $t_wq ), dct_wetter_wort( array( 'sh' => 0, 'nass' => 12.0 ) + $t_wm ) ), array( 'Am Spieltag waren es höchstens minus 3 Grad. Am Morgen lag ein Zentimeter Schnee, Böen erreichten 64 km/h und die Sonne schien acht Stunden. Bis zum nächsten Morgen fiel ein Liter Niederschlag auf den Quadratmeter. Gemessen in Tönisvorst, zwölf Kilometer entfernt, der Wind und die Sonne in Düsseldorf.', 'Schnee', 'Am Spieltag waren es höchstens 12 Grad. Es blieb trocken. Gemessen in Tönisvorst.', 'Viel Regen', 'Viel Niederschlag' ) );
$pruefe( 'Wetter: Der Regen während des Spiels', array_map( fn( $r ) => dct_wetter_wort( array( 'rg' => $r[0], 'nass' => $r[0], 'rs' => $r[1] ) + $t_wq ) . ': ' . dct_wetter_regensatz( array( 'rg' => $r[0], 'nass' => $r[0], 'rs' => $r[1] ) + $t_wq ), array( array( 35.5, 4.1 ), array( 8.1, 0.3 ), array( 26.4, 0.0 ), array( 0.4, 0.0 ), array( 0.0, 0.0 ), array( 1.2, 1.1 ), array( 11.0, null ) ) ), array( 'Viel Regen: von 15 bis 18 Uhr fielen vier Liter Regen auf den Quadratmeter, über den ganzen Tag waren es 36', 'Fast trocken: von 15 bis 18 Uhr fiel ein wenig Regen, über den ganzen Tag fielen acht Liter auf den Quadratmeter', 'Trocken: während des Spiels blieb es trocken, über den ganzen Tag fielen 26 Liter Regen auf den Quadratmeter', 'Trocken: während des Spiels blieb es trocken', 'Trocken: es blieb trocken', 'Regen: von 15 bis 18 Uhr fiel ein Liter Regen auf den Quadratmeter', 'Viel Regen: es fielen elf Liter Regen auf den Quadratmeter' ) );
$t_wz = dct_wetter_fakt( dct_zettel_finden( '2009-10/hertha-gladbach' ) );
$pruefe( 'Wetter: Die Zeile im Spielbericht führt zur Liste', array( $t_wz[0], $t_wz[1], $t_wz[4], str_ends_with( $t_wz[3], '/wetter/#kalt' ), dct_wetter_fakt( array( 'zeit' => time() + YEAR_IN_SECONDS ) ) ), array( '−9°', 'Schnee', 'Das kälteste Spiel seit 1965', true, array() ) );
$pruefe( 'Wetter: Jeder große Tag ist dabei', array_diff( array_keys( dct_wetter_tage() ), array_keys( $t_wa ) ), array() );

// „Wer trug die 10?“: Geprüft wird bis zur Spielzeit 2025/26, danach wachsen Kader und Tore mit.
$t_rn = fn( $nr ) => array_filter( array_map( fn( $p ) => array_filter( $p['jahre'], fn( $j ) => $j < 2026 ), dct_nummern()[ $nr ] ) );
$t_rt = dct_nummern_treffer();
$t_rb = function ( $nr, $wer ) use ( $t_rt ) {
	return array_sum( array_map( fn( $j ) => $j < 2026 ? $t_rt[ $j ][ $wer ] ?? 0 : 0, dct_nummern()[ $nr ][ $wer ]['jahre'] ) );
};
$pruefe( 'Nummern: Bis 2026 trugen zwölf Spieler die 10 und acht die 1', array( count( $t_rn( 10 ) ), count( $t_rn( 1 ) ) ), array( 12, 8 ) );
$pruefe( 'Nummern: Die besten mit der 10, der 11, der 13 und der 9', array( $t_rb( 10, 'marcus-thuram' ), $t_rb( 11, 'raffael' ), $t_rb( 13, 'lars-stindl' ), $t_rb( 9, 'arie-van-lent' ) ), array( 44, 71, 83, 62 ) );
$pruefe( 'Nummern: Was im Text steht', array_map( fn( $w ) => array_keys( dct_nummern_leute()[ $w ] ), array( 'marc-andre-ter-stegen', 'moritz-nicolas', 'patrick-herrmann' ) ), array( array( 41, 21, 1 ), array( 35, 33, 1 ), array( 42, 15, 7 ) ) );
$pruefe( 'Nummern: 1995/96 und das Foto vom Juli 2006', array( dct_nummern_kader()[1995][1], dct_nummern_kader()[1995][4], dct_nummern_kader()[1995][9], dct_nummern_kader()[1995][10], dct_nummern_kader()[2006][6], dct_nummern_kader()[2006][16], dct_nummern_kader()[2006][20], dct_nummern_kader()[2006][24], dct_nummern_kader()[2006][2] ), array( array( 'uwe-kamps' ), array( 'patrik-andersson' ), array( 'martin-dahlin' ), array( 'stefan-effenberg' ), array( 'eugen-polanski' ), array( 'bernd-thijs' ), array( 'kasper-bogelund' ), array( 'peer-kluge' ), array( 'bo-svensson' ) ) );
$t_r12 = array_filter( dct_nummern_kader(), fn( $n, $j ) => $j > 2002 && $j < 2026 && isset( $n[12] ), ARRAY_FILTER_USE_BOTH );
$pruefe( 'Nummern: Die 12 war von 2003 bis 2026 frei, sonst kam bis zur 49 jede vor', array( $t_r12, array_diff( range( 1, 49 ), array_keys( dct_nummern() ) ) ), array( array(), array() ) );
$t_rz = array();
foreach ( dct_nummern_kader() as $t_j => $t_n ) {
	foreach ( array_count_values( array_merge( ...array_values( $t_n ) ) ) as $t_w => $t_m ) {
		if ( $t_m > 1 || ! str_starts_with( $t_w, '=' ) && ! isset( dct_gladbacher()[ $t_w ] ) ) {
			$t_rz[] = "$t_j $t_w $t_m";
		}
	}
}
$pruefe( 'Nummern: Keiner hat in einer Spielzeit zwei, jede Kennung gibt es', $t_rz, array() );
$t_rl = 0;
foreach ( array_filter( $t_rt, fn( $j ) => $j < 2026, ARRAY_FILTER_USE_KEY ) as $t_j => $t_l ) {
	$t_rl += array_sum( array_diff_key( $t_l, array_flip( array_merge( ...array_values( dct_nummern_kader()[ $t_j ] ) ) ) ) );
}
$pruefe( 'Nummern: Bei acht Toren fehlt die Nummer des Schützen', $t_rl, 8 );
$pruefe( 'Nummern: Die Zeiten', array( dct_nummern_zeit( array( 2009 ) ), dct_nummern_zeit( array( 2009, 2010, 2011 ) ), dct_nummern_zeit( array( 2017, 2019 ) ), dct_nummern_zeit( array( dct_saison_beginn() - 1, dct_saison_beginn() ) ) ), array( '2009/10', '2009 bis 2012', '2017/18 und 2019/20', 'seit ' . ( dct_saison_beginn() - 1 ) ) );
$pruefe( 'Nummern: Steckbrief und Kader einer Spielzeit', array( dct_gladbacher_pass( dct_gladbacher()['tony-jantschke'] )['Nummern'], dct_gladbacher_pass( dct_gladbacher()['uwe-kamps'] )['Nummern'], str_contains( preg_replace( '/[\s\x{a0}]+/u', ' ', implode( '', dct_mannschaft_gruppen( dct_mannschaft( 1995 ), 1995 ) ) ), 'Nr. 10, 26 Jahre' ) ), array( '37, dann 24', '1, dann 38 (seit 1995)', true ) );

// „Auf dem Papier“: Gerechnet wird mit dem Platz vor jedem Spiel. Geprüft werden nur Spiele bis Juni 2026, danach wachsen die Zahlen mit.
$t_pa = array_filter( dct_papier_alle(), fn( $tag ) => $tag < 20260701, ARRAY_FILTER_USE_KEY );
$t_ps = array_filter( dct_papier_spiele(), fn( $tag ) => $tag < 20260701, ARRAY_FILTER_USE_KEY );
$t_pe = array_filter( $t_ps, fn( $p ) => 1 === $p['die'] );
$t_ph = fn( $heim ) => dct_papier_bilanz( array_filter( $t_pe, fn( $p ) => (bool) $p['spiel']['heim'] === $heim ) );
$pruefe( 'Papier: Spiele ab dem sechsten Spieltag, gegen den Ersten zu Hause und auswärts', array( count( $t_ps ), $t_ph( true ), $t_ph( false ) ), array( 1686, array( 19, 21, 15 ), array( 7, 10, 30 ) ) );
$pruefe( 'Papier: Als Letzter gegen den Ersten und umgekehrt', array( dct_papier_bilanz( array_filter( $t_ps, fn( $p ) => $p['wir'] > 17 && 1 === $p['die'] ) ), dct_papier_bilanz( array_filter( $t_ps, fn( $p ) => 1 === $p['wir'] && 18 === $p['die'] ) ) ), array( array( 1, 3, 5 ), array( 7, 0, 0 ) ) );
$pruefe( 'Papier: Die Plätze in den drei Geschichten', array_map( fn( $tag ) => array( $t_pa[ $tag ]['wir'], $t_pa[ $tag ]['die'] ), array( 20110423, 20110430, 19700415, 19700418, 19700421, 19680106 ) ), array( array( 18, 1 ), array( 17, 3 ), array( 1, 2 ), array( 1, 16 ), array( 1, 16 ), array( 2, 16 ) ) );
$pruefe( 'Papier: Der Platz davor ist der Platz nach dem Spiel davor', array_filter( $t_pa, fn( $p ) => ! in_array( $p['wir'], range( 1, 20 ), true ) || ! in_array( $p['die'], range( 1, 20 ), true ) ), array() );
// Diese Tage waren bei RSSSF oder engsoccerdata verrutscht, alle_spiele.py sucht jetzt den richtigen.
$pruefe( 'Papier: Spieltage, die in einer Quelle verrutscht waren', array_map( fn( $tag ) => array( $t_pa[ $tag ]['wir'], $t_pa[ $tag ]['die'] ), array( 19650918, 19651023, 19651218, 19681019, 19681026, 19750215, 19791027, 19800202, 19800301 ) ), array( array( $t_pa[19650918]['wir'], 5 ), array( $t_pa[19651023]['wir'], 10 ), array( 13, 12 ), array( $t_pa[19681019]['wir'], 13 ), array( $t_pa[19681026]['wir'], 12 ), array( 1, $t_pa[19750215]['die'] ), array( $t_pa[19791027]['wir'], 13 ), array( $t_pa[19800202]['wir'], 13 ), array( $t_pa[19800301]['wir'], 15 ) ) );
$pruefe( 'Papier: Die laufende Saison hat für jedes Spiel einen Gegnerplatz', count( dct_papier_jetzt() ), count( dct_plaetze_jetzt() ) );
$pruefe( 'Papier: Die Sätze', array( dct_papier_satz( 18, 4, array( 2, 1, 3 ) ), dct_papier_satz( 1, 18, array( 7, 0, 0 ) ), dct_papier_satz( 9, 9, array( 0, 1, 0 ) ), dct_papier_satz( 16, 11, array( 0, 0, 0 ) ), dct_papier_satz( 2, 1, array( 5, 1, 13 ) ) ), array( 'Als Achtzehnter spielte Gladbach sechsmal gegen den Vierten: zwei Siege, ein Remis und drei Niederlagen.', 'Als Erster spielte Gladbach siebenmal gegen den Achtzehnten: sieben Siege.', 'Als Neunter spielte Gladbach einmal gegen den Neunten: ein Remis.', 'Als Sechzehnter hat Gladbach noch nie gegen den Elften gespielt.', 'Als Zweiter spielte Gladbach 19-mal gegen den Ersten: fünf Siege, ein Remis und 13 Niederlagen.' ) );
$t_pf = array_map( fn( $adresse ) => array_slice( dct_papier_fakt( dct_zettel_finden( $adresse ) ), 0, 3 ), array( '2010-11/gladbach-dortmund', '2007-08/koblenz-gladbach', '1965-66/neunkirchen-gladbach' ) );
$pruefe( 'Papier: Die Zeile im Spielbericht', $t_pf, array( array( '1.', 'Platz des Gegners', 'Nach dem Spieltag davor war Dortmund Erster und Gladbach Achtzehnter.' ), array( '9.', 'Platz des Gegners', 'Nach dem Spieltag davor war Koblenz Neunter und Gladbach Zweiter der zweiten Liga.' ), array() ) );
$t_pd = dct_papier_irrtum( true );
$pruefe( 'Papier: Der größte Irrtum der Tabelle', array( dct_tag( $t_pd[0]['spiel']['datum'] ), dct_tag( dct_papier_irrtum( false )[0]['spiel']['datum'] ) ), array( 20110423, 19770305 ) );
$t_pj = dct_papier_js();
$pruefe( 'Papier: Das Skript bekommt jedes Spiel', count( $t_pj['spiele'] ), 6 * count( dct_papier_spiele() ) );
$t_pc = array_slice( dct_csv_zeilen( 'ligaspiele' ), 0 );
$pruefe( 'Papier: In der Datei steht vor jedem Spiel der Platz nach dem letzten', array_filter( array_keys( $t_pc ), fn( $i ) => $i && $t_pc[ $i ][0] === $t_pc[ $i - 1 ][0] && $t_pc[ $i ][11] !== $t_pc[ $i - 1 ][9] ), array() );

// „Daten zum Mitnehmen“: Die Dateien müssen dasselbe sagen wie die Seiten, und jede Tabellenkalkulation muss sie lesen können.
$t_cd = dct_csv_dateien();
$t_cl = array();
foreach ( $t_cd as $k => $d ) {
	$strom = fopen( 'php://memory', 'w+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- nur im Arbeitsspeicher
	fwrite( $strom, substr( dct_csv( $k ), 3 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- nur im Arbeitsspeicher
	rewind( $strom );
	$t_cl[ $k ] = array();
	while ( ( $r = fgetcsv( $strom, 0, ';', '"', '' ) ) !== false ) {
		$t_cl[ $k ][] = $r;
	}
}
$pruefe( 'Daten: Neun Dateien, jede mit dem Zeichen für UTF-8', array( count( $t_cd ), array_filter( array_keys( $t_cd ), fn( $k ) => ! str_starts_with( dct_csv( $k ), "\xEF\xBB\xBF" ) ) ), array( 9, array() ) );
$pruefe( 'Daten: Jede Zeile hat so viele Felder wie der Kopf', array_filter( array_map( fn( $l, $d ) => count( array_filter( $l, fn( $r ) => count( $r ) !== count( $d['spalten'] ) ) ), $t_cl, $t_cd ) ), array() );
$pruefe( 'Daten: Im Kopf stehen die Namen der Spalten, darunter nichts verloren', array_filter( $t_cd, fn( $d, $k ) => array_keys( $d['spalten'] ) !== $t_cl[ $k ][0] || count( $t_cl[ $k ] ) !== count( dct_csv_zeilen( $k ) ) + 1, ARRAY_FILTER_USE_BOTH ), array() );
$pruefe( 'Daten: Kein Feld wird zur Formel oder zum Datum, das keines ist', array_filter( array_merge( ...array_merge( ...array_values( $t_cl ) ) ), fn( $w ) => preg_match( '#^[=+@]|^-(?!\d+,\d$)|^\d+\.\d+$|^\d{4}/\d\d$|[\r\n\t]|\x{a0}|\x{2060}#u', $w ) ), array() );
$pruefe( 'Daten: So viele Ligaspiele, Tore und Gladbacher wie auf den Seiten', array( count( $t_cl['ligaspiele'] ) - 1, count( $t_cl['tore'] ) - 1, count( $t_cl['spieler'] ) - 1, count( $t_cl['u23'] ) - 1 ), array( array_sum( array_map( fn( $z ) => count( $z['s'] ), dct_wostand() ) ), count( dct_tor_liste() ), count( dct_gladbacher() ), count( dct_u23_spiele() ) ) );
$pruefe( 'Daten: Die Ligaspiele der Frauen aus den Berichten des Vereins fehlen, alle anderen sind da', array( array_values( array_intersect( array_map( 'dct_csv_saison', DCT_FRAUEN_BERICHTE ), array_column( $t_cl['frauen'], 0 ) ) ), count( $t_cl['frauen'] ) - 1 ), array( array(), count( array_filter( dct_spiele_liste( dct_frauen_daten()['spiele'] ?? array() ), fn( $s ) => ! in_array( $s['jahr'], DCT_FRAUEN_BERICHTE, true ) ) ) ) );
$t_ct = array();
foreach ( dct_csv_zeilen( 'ligaspiele' ) as $r ) {
	$t_ct[ $r[0] ] = array( ( $t_ct[ $r[0] ][0] ?? 0 ) + $r[6], ( $t_ct[ $r[0] ][1] ?? 0 ) + $r[7], ( $t_ct[ $r[0] ][2] ?? 0 ) + ( 'Sieg' === $r[8] ? 1 : 0 ) );
}
$pruefe( 'Daten: Tore, Gegentore und Siege der Ligaspiele ergeben die Zeile der Spielzeit', array_filter( dct_csv_zeilen( 'spielzeiten' ), fn( $z ) => isset( $t_ct[ $z[0] ] ) && array( $z[7], $z[8], $z[4] ) !== $t_ct[ $z[0] ] ), array() );
$t_cs = array();
foreach ( dct_csv_zeilen( 'tabellen' ) as $r ) {
	$t_cs[ $r[0] ] = ( $t_cs[ $r[0] ] ?? 0 ) + $r[7] - $r[8];
}
$pruefe( 'Daten: In jeder Tabelle fallen so viele Tore wie Gegentore, nur zweimal geht es schon in der Quelle nicht auf', array_filter( $t_cs ), array( '1949/1950' => 9, '1957/1958' => -1 ) );
$pruefe( 'Daten: Was die Formel über dem Blatt ergibt', array( dct_csv_ergebnis( 'spielzeiten' ), dct_csv_ergebnis( 'ligaspiele' ), dct_csv_ergebnis( 'tore' ) ), array( 5, count( array_filter( dct_heim_spiele( '' ), fn( $s ) => 'Bayern' === $s['gegner'] && $s['tore'] > $s['gegen'] ) ), count( array_filter( dct_tor_liste(), fn( $t ) => 'Jupp Heynckes' === dct_torjaeger_name( $t['wer'] ) && (int) $t['min'] > 75 ) ) ) );
$t_cs = array_column( dct_csv_zeilen( 'spieler' ), null, 0 );
$t_cg = array();
foreach ( dct_csv_zeilen( 'tore' ) as $r ) {
	$t_cg[ $r[7] ] = ( $t_cg[ $r[7] ] ?? 0 ) + (int) str_contains( $r[1], 'Bundesliga' );
}
unset( $t_cg['Eigentor'] );
$pruefe( 'Daten: Jeder Torschütze steht auch in der Datei mit den Spielern, mit derselben Zahl an Ligatoren', array_keys( array_filter( $t_cg, fn( $n, $wer ) => ! isset( $t_cs[ $wer ] ) || ( $n !== $t_cs[ $wer ][6] && $t_cs[ $wer ][3] >= 1965 && '' !== $t_cs[ $wer ][4] ), ARRAY_FILTER_USE_BOTH ) ), array( 'Karl Del’Haye' ) );
$pruefe( 'Daten: Ein Gegner heißt in jeder Datei gleich', array_diff( array_column( dct_csv_zeilen( 'tore' ), 4 ), array_column( dct_csv_zeilen( 'ligaspiele' ), 5 ), array_column( dct_csv_zeilen( 'pokal-und-europa' ), 5 ) ), array() );
$pruefe( 'Daten: Ein Feld mit Semikolon oder Anführungszeichen steht in Anführungszeichen', dct_csv_zeile( array( 'a;b', 'c"d', 1, '' ) ), '"a;b";"c""d";1;' . "\r\n" );
$pruefe( 'Daten: Das Wetter hat eine Zeile für jedes Spiel und Kommazahlen mit Komma', array( count( dct_csv_zeilen( 'wetter' ) ), dct_csv_ergebnis( 'wetter' ), dct_csv_zeile( array( -8.7, 0.0, 12.25, 3 ) ), array_slice( array_values( array_filter( dct_csv_zeilen( 'wetter' ), fn( $z ) => '2010-11-13' === $z[2] ) )[0], -4 ) ), array( count( dct_wetter_spiele() ), count( array_filter( dct_wetter_spiele(), fn( $s ) => $s['tx'] >= 30 && $s['tore'] > $s['gegen'] ) ), "-8,7;0,0;12,3;3\r\n", array( 35.5, 4.1, 15, 18 ) ) );
$pruefe( 'Daten: Die Seiten führen zu ihrer Datei', array_filter( array_keys( $t_cd ), fn( $k ) => ! str_contains( dct_csv_hinweis( $k ), '/daten/#' . $k . '"' ) ), array() );

// „Gladbachs Orte“: Punkte und Namensschilder liegen auf der Karte, und was im Text steht, ist ausgerechnet.
$t_fz = dct_frueh();
$pruefe( 'Die ersten 50 Jahre: 23 Tabellen von 1909 bis 1935, jede mit Text', array( count( $t_fz ), array_key_first( $t_fz ), array_key_last( $t_fz ), array_keys( array_diff_key( dct_frueh_texte(), $t_fz ) ), array_filter( $t_fz, fn( $z ) => '' === $z['kopf'] || '' === $z['text'] ) ), array( 23, 1909, 1935, array(), array() ) );
$pruefe( 'Die ersten 50 Jahre: Jede Tabelle geht auf', array_keys( array_filter( $t_fz, function ( $z ) {
	$summe = fn( $k ) => array_sum( array_column( $z['z'], $k ) );
	$wir   = array_filter( $z['z'], 'dct_frueh_wir' );
	return 1 !== count( $wir ) || $summe( 2 ) !== $summe( 4 ) || $summe( 5 ) !== $summe( 6 ) || array_filter( $z['z'], fn( $r ) => $r[1] !== $r[2] + $r[3] + $r[4] );
} ) ), array() );
$t_uz = array_column( dct_urzeit(), 2, 0 );
$pruefe( 'Die ersten 50 Jahre: Der Platz ist derselbe wie auf der Seite Spielzeiten', array( array_filter( $t_fz, fn( $z ) => $t_uz[ $z['j'] ] !== $z['p'] ), array_filter( dct_frueh_rest(), fn( $r ) => ( $t_uz[ $r[0] ] ?? 0 ) !== $r[2] ) ), array( array(), array() ) );
$pruefe( 'Die ersten 50 Jahre: Keine Spielzeit fehlt oder steht doppelt', array( array_diff( array_keys( $t_uz ), array_keys( $t_fz ), array_column( dct_frueh_rest(), 0 ) ), array_intersect( array_keys( $t_fz ), array_column( dct_frueh_rest(), 0 ) ) ), array( array(), array() ) );
$t_nb = dct_frueh_nachbarn();
$pruefe( 'Die ersten 50 Jahre: Die Nachbarn', array( array_key_first( $t_nb ), $t_nb['rheydt'], $t_nb['sc']['vor'], dct_frueh_vorn() ), array( 'rheydt', array( 'name' => 'Rheydter SV', 'vor' => 7, 'hinter' => 8 ), 3, array( 22, 12 ) ) );
$t_kz = array_merge( ...array_column( $t_fz, 'danach' ) );
$pruefe( 'Die ersten 50 Jahre: Die sechs Spiele gegen Köln stehen auch bei ihren Spielzeiten', array( array_filter( dct_frueh_koeln(), fn( $k ) => ! array_filter( $t_kz, fn( $s ) => array_slice( $s, 0, 3 ) === array_slice( $k, 0, 3 ) ) ), count( array_filter( dct_frueh_koeln(), fn( $k ) => $k[0] > $k[1] ) ) ), array( array(), 3 ) );
$pruefe( 'Die ersten 50 Jahre: Das nächste Mal Dritter in der höchsten Klasse erst 1968', min( array_filter( range( 1965, 1975 ), fn( $j ) => dct_spielzeit( $j )['platz'] <= 3 ) ), 1967 );
$t_or   = dct_orte();
$t_or_p = array_map( fn( $o ) => dct_orte_punkt( $o['lage'] ), $t_or );
$pruefe( 'Orte: Alle zehn liegen auf der Karte, auch ihre Namen', array( count( $t_or ), array_filter( array_merge( $t_or_p, array_map( fn( $o ) => array_slice( $o['schild'], 0, 2 ), array_values( $t_or ) ) ), fn( $p ) => $p[0] < 10 || $p[0] > 990 || $p[1] < 20 || $p[1] > DCT_ORTE_HOCH - 20 ) ), array( 10, array() ) );
$pruefe( 'Orte: Der Stadtplan ist so hoch wie angegeben', preg_match( '/viewBox="0 0 1000 ' . DCT_ORTE_HOCH . '"/', (string) file_get_contents( get_template_directory() . '/bilder/orte.svg' ) ), 1 );
$pruefe( 'Orte: Die Karte und das Werkzeug zeigen denselben Ausschnitt', is_readable( __DIR__ . '/../werkzeuge/orte.py' ) ? preg_match( '/^O, W, S, N = ([\d.]+), ([\d.]+), ([\d.]+), ([\d.]+)/m', file_get_contents( __DIR__ . '/../werkzeuge/orte.py' ), $t_or_m ) * ( array( (float) $t_or_m[2], (float) $t_or_m[1], (float) $t_or_m[3], (float) $t_or_m[4] ) === DCT_ORTE_RAHMEN ? 1 : 0 ) : 1, 1 );
$t_or_h = implode( '', array_map( function ( $id, $o ) { $war = array(); return dct_ort_html( $id, $o, $war ); }, array_keys( $t_or ), $t_or ) );
$pruefe( 'Orte: In den Texten bleibt kein Platzhalter stehen', preg_match_all( '/\{\w+\}/', $t_or_h ), 0 );
$pruefe( 'Orte: Die vier Mieter stehen mit Link da', substr_count( $t_or_h, '/gladbacher/rainer-bonhof/' ) + substr_count( $t_or_h, '/gladbacher/armin-veh/' ) + substr_count( $t_or_h, '/gladbacher/stefan-effenberg/' ) + min( 1, substr_count( $t_or_h, '/gladbacher/ludwig-mueller/' ) ), 4 );
$pruefe( 'Orte: Vier Spiele im Text führen auf ihre Seite', preg_match_all( '~/saison/(1969-70|1970-71|1977-78|2003-04|2004-05)/~', $t_or_h ), 4 );
$pruefe( 'Orte: Jedes Ligaspiel zu Hause seit 1965 fand am Bökelberg, im Park oder einmal in Rheydt oder anderswo statt', count( dct_heim_spiele( 'berg' ) ) + count( dct_heim_spiele( 'park' ) ) <= count( dct_heim_spiele( '' ) ), true );
if ( dct_lager() ) {
	$pruefe( 'Orte: Jedes Foto gibt es im Lager', array_diff( array_map( fn( $o ) => $o['foto'][0], array_filter( $t_or, fn( $o ) => $o['foto'] ) ), array_keys( dct_lager() ) ), array() );
}

// „Samstag, halb vier“: jedes Ligaspiel seit 2009 steht in genau einem Feld, und die Sätze folgen aus den Zahlen.
$t_an   = dct_anstoss_spiele();
$t_an_p = dct_anstoss_plan();
$pruefe( 'Anstoß: Jedes Spiel steht in genau einem Feld', array_sum( array_map( 'count', $t_an_p ) ), count( $t_an ) );
$pruefe( 'Anstoß: Alle fertigen Spielzeiten sind vollständig', array_filter( array_count_values( array_column( array_filter( $t_an, fn( $s ) => $s['jahr'] < ( dct_saison()['jahr'] ?? 0 ) ), 'jahr' ) ), fn( $n ) => 34 !== $n ), array() );
$pruefe( 'Anstoß: Ein Feld heißt nach Tag und Stunde', array_map( fn( $x ) => dct_anstoss_platz( ( new DateTimeImmutable( $x, wp_timezone() ) )->getTimestamp() ), array( '2027-01-09 18:30', '2027-01-12 20:30', '2027-01-16 15:30', '2019-10-06 13:30', '2017-12-03 18:00', '2025-05-09 20:30', '2026-12-20 19:30' ) ), array( 'samstag-halb-sieben', 'woche-halb-neun', 'samstag-halb-vier', 'sonntag-halb-zwei', 'sonntag-halb-sechs', 'freitag-halb-neun', 'sonntag-halb-acht' ) );
$pruefe( 'Anstoß: Keine Uhrzeit liegt weiter als eine halbe Stunde neben ihrer Zeile', array_filter( $t_an, function ( $s ) {
	list( $h, $m ) = explode( ':', DCT_ANSTOSS_ZEITEN[ explode( '-', $s['platz'], 2 )[1] ][1] );
	return abs( (int) wp_date( 'G', $s['zeit'] ) * 60 + (int) wp_date( 'i', $s['zeit'] ) - 60 * (int) $h - (int) $m ) > 30;
} ), array() );
$t_an_h = array_values( array_filter( $t_an, fn( $s ) => '2015-03-22' === wp_date( 'Y-m-d', $s['zeit'] ) ) );
$pruefe( 'Anstoß: Gladbachs Tore stehen vorn, auch auswärts', array( $t_an_h[0]['tore'] ?? 0, $t_an_h[0]['gegen'] ?? 0, $t_an_h[0]['gegner'] ?? '' ), array( 2, 0, 'Bayern' ) );
$t_an_g = array();
foreach ( range( 2009, ( dct_saison()['jahr'] ?? 2026 ) - 1 ) as $t_an_s ) {
	foreach ( array_slice( dct_spielzeit( $t_an_s )['tabelle'], 0, 4 ) as $t_an_x ) {
		$t_an_g[ $t_an_x[0] ] = ( $t_an_g[ $t_an_x[0] ] ?? 0 ) + 1;
	}
}
arsort( $t_an_g );
$t_an_v = array_slice( array_keys( $t_an_g ), 0, 4 );
sort( $t_an_v );
$pruefe( 'Anstoß: Diese vier standen am häufigsten unter den ersten vier', array( $t_an_v, array_values( $t_an_g )[3] > array_values( $t_an_g )[4] ), array( DCT_ANSTOSS_GROSSE, true ) );
$t_an_t = dct_anstoss_topspiel();
$pruefe( 'Anstoß: Die vier Gruppen überschneiden sich nicht', array( count( $t_an_t[0] ) + count( $t_an_t[2] ), array_sum( array_map( 'count', $t_an_t ) ) ), array( count( $t_an_p['samstag-halb-sieben'] ), count( $t_an ) ) );
$pruefe( 'Anstoß: Was gegen die vier am Abend fehlt, steht dabei', array( preg_match( '/gegen diese vier mehr, (\d,\d\d) statt (\d,\d\d) Punkte\. Am Samstagabend musste die Mannschaft allerdings auch öfter zu ihnen hin, in (\d+) von (\d+) Spielen/', end( dct_anstoss_topspiel_text()[1] ), $t_an_m ), (int) ( $t_an_m[4] ?? 0 ) ), array( 1, count( $t_an_t[0] ) ) );
$pruefe( 'Anstoß: Die Überschrift zum Samstagabend', dct_anstoss_topspiel_text()[0], 'Um halb sieben liegt es vor allem am Gegner' );
$pruefe( 'Anstoß: Jedes Ligaspiel seit 1965 hat einen Wochentag', array( array_sum( array_map( 'array_sum', dct_anstoss_saisons() ) ), array_sum( array_map( fn( $w ) => count( $w[1] ), dct_anstoss_wochentage() ) ), dct_anstoss_saisons()[1965], dct_anstoss_saisons()[2007][0] ), array( count( dct_alle_spiele() ), count( dct_alle_spiele() ), array( 32, 0, 0, 2 ), 0 ) );
$t_an_w = array();
foreach ( dct_anstoss_wochentage() as list( $t_an_n, $t_an_l, $t_an_x ) ) {
	preg_match_all( '/(\d{1,2})\. (\p{Lu}\p{Ll}+) (\d{4})/u', $t_an_x, $t_an_m, PREG_SET_ORDER );
	foreach ( $t_an_m as $t_an_d ) {
		$t_an_w[] = array( $t_an_n, DCT_ANSTOSS_WOCHE[ (int) ( new DateTimeImmutable( sprintf( '%d-%02d-%02d', $t_an_d[3], array_search( $t_an_d[2], array( 1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ), true ), $t_an_d[1] ) ) )->format( 'N' ) ] );
	}
}
$pruefe( 'Anstoß: Jedes genannte Spiel fiel wirklich auf diesen Wochentag', array( count( $t_an_w ), array_filter( $t_an_w, fn( $x ) => $x[0] !== $x[1] ) ), array( 11, array() ) );
$pruefe( 'Anstoß: Und jedes davon führt auf seine Seite', array_map( fn( $w ) => substr_count( dct_mit_spielen( $w[2] ), '<a ' ), dct_anstoss_wochentage() ), array( 1, 1, 1, 2, 3, 2, 1 ) );
$pruefe( 'Anstoß: Ohne Montag in der Bundesliga außer dem einen', count( array_filter( dct_anstoss_wochentage()[0][1], fn( $s ) => ! in_array( dct_spielzeit_von( dct_tag( $s['datum'] ) ), array( 1999, 2000, 2007 ), true ) ) ), 1 );
$t_an_r = dct_anstoss_reisen();
$pruefe( 'Anstoß: Die weiteste Fahrt zuerst', array( array_key_first( $t_an_r ), $t_an_r['München']['km'] ?? 0, array_column( $t_an_r, 'km' ) ), array( 'München', 501, ( function ( $k ) { rsort( $k ); return $k; } )( array_column( $t_an_r, 'km' ) ) ) );
$t_an_j = dct_anstoss_js();
$pruefe( 'Anstoß: Das Skript kennt jedes Feld mit allen Spielen und ihren Seiten', array( array_map( fn( $f ) => count( $f['spiele'] ), $t_an_j['felder'] ), array_filter( array_merge( ...array_column( array_values( $t_an_j['felder'] ), 'spiele' ) ), fn( $s ) => str_contains( $s[4], '://' ) ) ), array( array_map( 'count', $t_an_p ), array() ) );
$pruefe( 'Anstoß: Der Hinweis vor einem Spiel führt auf sein Feld, unter zehn Spielen steht keiner', array( preg_match( '~/anstosszeiten/#samstag-halb-sieben">Samstags um halb sieben gewann Gladbach (\\d+) von (\\d+) Ligaspielen<~', preg_replace( '/[\\s\\x{a0}]+/u', ' ', dct_anstoss_hinweis( ( new DateTimeImmutable( '2027-01-09 18:30', wp_timezone() ) )->getTimestamp() ) ) ), str_contains( dct_anstoss_hinweis( ( new DateTimeImmutable( '2027-01-12 20:30', wp_timezone() ) )->getTimestamp() ), 'Unter der Woche um halb neun' ), dct_anstoss_hinweis( ( new DateTimeImmutable( '2027-01-10 13:30', wp_timezone() ) )->getTimestamp() ) ), array( 1, true, '' ) );
$pruefe( 'Anstoß: Die Uhr zeigt halb vier', substr_count( dct_anstoss_uhr( 'halb-vier' ), 'rotate(105deg)' ) + substr_count( dct_anstoss_uhr( 'halb-vier' ), 'rotate(180deg)' ), 2 );

$t_ws   = dct_wostand();
$t_ws_j = array_column( $t_ws, null, 'j' );
$t_ws_e = fn( $j, $von, $n ) => implode( '', array_map( fn( $x ) => $x['tore'] > $x['gegen'] ? 'S' : ( $x['tore'] === $x['gegen'] ? 'U' : 'N' ), array_slice( $t_ws_j[ $j ]['s'], $von, $n ) ) );
$pruefe( 'Wo stand Gladbach: Jede Saison seit 1965, keine fehlt, zu jedem Spiel ein Platz', array( array_keys( $t_ws_j ), array_filter( $t_ws, fn( $z ) => count( $z['p'] ) !== count( $z['s'] ) || min( $z['p'] ) < 1 || max( $z['p'] ) > $z['v'] ) ), array( range( 1965, 1964 + count( $t_ws ) ), array() ) );
$pruefe( 'Wo stand Gladbach: Nach dem letzten Spiel stimmt der Platz mit der Abschlusstabelle', array_keys( array_filter( $t_ws_j, fn( $z ) => $z['platz'] && end( $z['p'] ) !== $z['platz'] ) ), array() );
$pruefe( 'Wo stand Gladbach: Farben gehen ohne Lücke von Platz 1 bis 20', array_map( 'dct_wostand_stufe', range( 1, 20 ) ), array( 0, 1, 1, 2, 2, 2, 3, 3, 3, 3, 3, 3, 4, 4, 4, 5, 5, 5, 5, 5 ) );
$pruefe( 'Wo stand Gladbach: Farben zusammen ergeben alle Bundesligaspiele', array_sum( dct_wostand_zahlen() ), count( array_merge( ...array_column( dct_wostand_liga(), 's' ) ) ) );
$pruefe( 'Wo stand Gladbach: 140 Spiele lang Erster, so viele wie im Titelrennen', dct_wostand_plaetze()[1] ?? 0, 140 );
$t_ws_js = dct_wostand_js();
$pruefe( 'Wo stand Gladbach: Das Skript baut dieselben Adressen und Tage wie der Server', array_filter( array_map( function ( $z, $x ) use ( $t_ws_js ) {
	$falsch = array();
	foreach ( $z['s'] as $i => $s ) {
		list( $k, $t, $g, $tage ) = array_slice( $x['s'], 4 * $i, 4 );
		$v   = $t_ws_js['vereine'][ $k >> 1 ];
		$url = home_url( $t_ws_js['adresse'] . str_replace( '/', '-', $x['t'] ) . '/' . ( $k % 2 ? 'gladbach-' . $v[2] : $v[2] . '-gladbach' ) . '/' );
		if ( dct_zettel_am( $s['datum'] ) !== ( $x['u'] ? $url : '' ) || gmdate( 'Ymd', $x['los'] + $tage * DAY_IN_SECONDS ) !== (string) dct_tag( $s['datum'] ) || array( $t, $g, $v[ $k % 2 ? 0 : 1 ] ) !== array( $s['tore'], $s['gegen'], dct_gegen( $s ) ) ) {
			$falsch[] = $z['j'] . '-' . ( $i + 1 );
		}
	}
	return $falsch;
}, $t_ws, $t_ws_js['saisons'] ) ), array() );
$t_ws_w = dct_wostand_wege();
$pruefe( 'Wo stand Gladbach: Die weitesten Wege nach oben und unten', array_map( fn( $l ) => array_map( fn( $w ) => $w['z']['j'] . ' ' . $w['z']['p'][ $w['n'] - 1 ] . '-' . $w['z']['platz'], $l ), $t_ws_w ), array( array( '2015 18-4', '1986 16-3', '1977 11-2', '1974 10-1' ), array( '2006 4-18', '1965 2-13', '1998 8-18', '1989 7-15' ) ) );
$pruefe( 'Wo stand Gladbach: Zu jedem dieser Jahre steht ein Satz', array_filter( array_merge( ...$t_ws_w ), fn( $w ) => '' === dct_wostand_warum( $w['z']['j'] ) ), array() );
$pruefe( 'Wo stand Gladbach: Die Sätze stimmen mit den Ergebnissen', array( substr_count( $t_ws_e( 1974, 10, 24 ), 'N' ), $t_ws_e( 1986, 24, 10 ), $t_ws_j[1989]['p'][15], substr_count( $t_ws_e( 2006, 7, 27 ), 'S' ), $t_ws_e( 2015, 0, 11 ), $t_ws_j[1998]['p'][0] ), array( 1, 'SSSSSSSSSS', 18, 2, 'NNNNNSSSSSS', 1 ) );
$t_ws_k = dct_wostand_laengste();
$t_ws_u = dct_wostand_laengste( true );
$pruefe( 'Wo stand Gladbach: Am längsten Erster 1975/76, am längsten Letzter 1998/99', array( $t_ws_k['z']['j'], $t_ws_k['von'], $t_ws_k['bis'], $t_ws_u['z']['j'], $t_ws_u['von'], $t_ws_u['bis'] ), array( 1975, 12, 34, 1998, 9, 34 ) );
$pruefe( 'Wo stand Gladbach: Der Abstand zum Ende wird kleiner', array( count( dct_wostand_abstand() ), dct_wostand_abstand()[0] > dct_wostand_abstand()[9], dct_wostand_abstand()[9] > dct_wostand_abstand()[32] ), array( 33, true, true ) );
$t_ws_d = fn( $platz, $tief, $j ) => dct_wostand_damals_text( array( 'n' => 14, 'platz' => $platz, 'tief' => $tief, 'wie' => array_values( array_intersect_key( $t_ws_j, array_flip( $j ) ) ), 'ab' => array_values( array_filter( array_intersect_key( $t_ws_j, array_flip( $j ) ), fn( $z ) => $z['ab'] ) ) ) )[1];
$pruefe( 'Wo stand Gladbach: Vergleich mit früheren Jahren in ganzen Sätzen', array( $t_ws_d( 18, true, array( 1991, 1992, 1998, 2010 ) ), $t_ws_d( 17, true, array( 1991 ) ), $t_ws_d( 18, true, array( 1998, 2006 ) ), $t_ws_d( 9, false, array( 1992, 2017 ) ) ), array(
	'Nach 14 Spielen steht Gladbach auf Platz 18. In der Bundesliga lag der Verein zu dieser Zeit erst viermal auf 16 oder tiefer. Abgestiegen ist Gladbach danach nur einmal, 1998/99.',
	'Nach 14 Spielen steht Gladbach auf Platz 17. In der Bundesliga lag der Verein zu dieser Zeit erst einmal auf 16 oder tiefer. Abgestiegen ist Gladbach danach nicht.',
	'Nach 14 Spielen steht Gladbach auf Platz 18. In der Bundesliga lag der Verein zu dieser Zeit erst zweimal auf 16 oder tiefer. Beide Male stieg Gladbach ab.',
	'Nach 14 Spielen steht Gladbach auf Platz 9. Auf diesem oder einem Platz daneben lag der Verein zu dieser Zeit zweimal. Am Ende wurde es beide Male Platz 9.',
) );

// Volle Hütte
$t_vh_s = dct_zuschauer_saisons();
$pruefe( 'Volle Hütte: Jede fertige Saison seit 1965 hat einen Schnitt, keine fehlt', array_column( $t_vh_s, 'j' ), range( 1965, 1964 + count( $t_vh_s ) ) );
$pruefe( 'Volle Hütte: Schnitt der Saisons mit allen Spielen passt zu den einzelnen Zahlen', array_filter( $t_vh_s, function ( $x ) {
	$l = array_column( array_filter( dct_zuschauer_spiele(), fn( $s ) => $s['saison'] === $x['j'] && in_array( $s['wo'], array( 'berg', 'park' ), true ) ), 'leute' );
	return isset( $x['v'] ) && ( abs( array_sum( $l ) / count( $l ) - $x['n'] ) > ( $x['j'] < 2009 ? .5 : 130 ) || max( $l ) !== $x['v'][0] || min( $l ) !== $x['l'][0] );
} ), array() );
$pruefe( 'Volle Hütte: Von 1965/66 bis 2008/09 kennen wir jedes Spiel', array_filter( $t_vh_s, fn( $x ) => $x['j'] < 2009 && ! isset( $x['v'] ) ), array() );
$pruefe( 'Volle Hütte: Plätze in beiden Stadien, keiner doppelt, keiner auf dem Rasen', array_map( fn( $park ) => array( count( dct_zuschauer_plaetze( $park ) ), count( array_unique( array_map( fn( $p ) => implode( ' ', $p ), dct_zuschauer_plaetze( $park ) ) ) ), count( array_filter( dct_zuschauer_plaetze( $park ), fn( $p ) => abs( $p[0] ) < 84 && abs( $p[1] ) < 56 ) ) ), array( false, true ) ), array( array( 345, 345, 0 ), array( 540, 540, 0 ) ) );
$pruefe( 'Volle Hütte: 827 in Berlin 1966, 6.000 und 35.500 am Bökelberg, 82.500 in Dortmund', array_map( fn( $r ) => array( $r[1]['leute'], $r[1]['tag'] ), dct_zuschauer_rekorde() ), array( array( 35500, 19960816 ), array( 6000, 19870425 ), array( 82500, 20040515 ), array( 827, 19660115 ) ) );
$pruefe( 'Volle Hütte: Zu Bayern kommen die meisten, dann Köln', array_column( array_slice( dct_zuschauer_gegner(), 0, 2 ), 0 ), array( 'Bayern', 'Köln' ) );
$pruefe( 'Volle Hütte: Sechs hohe Siege vor höchstens 10.000', array_column( dct_zuschauer_zeugen(), 'tag' ), array( 19870425, 19720415, 19840211, 19730223, 19730127, 19730210 ) );
$pruefe( 'Volle Hütte: Punkte fürs Stadion, auch für wenige', array_map( 'dct_zuschauer_punkte', array( 0, 30, 628, 15265, 53103 ) ), array( 0, 1, 6, 153, 531 ) );
$pruefe( 'Volle Hütte: Nicht mehr Punkte als Plätze', array_filter( $t_vh_s, fn( $x ) => dct_zuschauer_punkte( $x['n'] ) > DCT_HUETTE_PUNKTE[ (int) ( $x['j'] >= 2004 ) ] ), array() );
$pruefe( 'Volle Hütte: Sätze zu den Saisons', array( dct_zuschauer_satz( 1972 ), dct_zuschauer_satz( 1974 ), dct_zuschauer_satz( 2007 ), dct_zuschauer_satz( 2021 ), dct_zuschauer_satz( 2024 ) ), array( 'Gladbach wurde Fünfter und holte den DFB-Pokal.', 'Gladbach wurde Meister und holte den UEFA-Cup.', 'Gladbach wurde Erster der zweiten Liga.', 'Gladbach wurde Zehnter. Wegen Corona durfte oft nur ein Teil der Plätze besetzt werden.', 'Gladbach wurde Zehnter. Ausverkauft war es bei fünf von 17 Heimspielen.' ) );
$t_vh_z = fn( $tag ) => array_column( array_map( fn( $z ) => array( dct_tag( $z['zeit'] ), preg_replace( '/[\s\x{a0}]+/u', ' ', dct_zettel_rahmen( $z ) ) ), array_filter( dct_zettel( dct_spielzeit_von( $tag ) ), fn( $z ) => ! $z['pokal'] ) ), 1, 0 )[ $tag ] ?? null;
$pruefe( 'Volle Hütte: Die Zahl steht auch auf den Spielseiten ab 2009', array( $t_vh_z( 20120224 ), $t_vh_z( 20170923 ) ), array( '54.049 Zuschauer', '81.360 Zuschauer' ) );

// Titelrennen
$t_rj = array_keys( dct_rennen() );
$t_rv = array_combine( $t_rj, array_map( fn( $j ) => dct_rennen_verlauf( $j ), $t_rj ) );
$t_rn = fn( $j, $n ) => array( $t_rv[ $j ][ $n - 1 ]['platz'], $t_rv[ $j ][ $n - 1 ]['vor'], $t_rv[ $j ][ $n - 1 ]['wer']['name'] );
$t_re = fn( $j, $n ) => array( gmdate( 'Y-m-d', dct_rennen_spiel( $j, $n )['zeit'] ), dct_rennen_spiel( $j, $n )['tore'], dct_rennen_spiel( $j, $n )['gegen'], dct_rennen_spiel( $j, $n )['gegner'] );
$pruefe( 'Titelrennen: 306 Spiele je Saison, am Ende steht die Abschlusstabelle', array_filter( $t_rj, fn( $j ) => strlen( implode( '', dct_rennen()[ $j ]['spiele'] ) ) !== 4 * 306 || array_map( fn( $t ) => array( $t['name'], $t['tore'], $t['gegen'], $t['p'] ), dct_rennen_tabelle( $j, 34 ) ) !== array_map( fn( $t ) => array( $t[0], $t[4], $t[5], $t[6] ), dct_spielzeit( $j )['tabelle'] ) ), array() );
$pruefe( 'Titelrennen: Nach jedem Spiel derselbe Platz wie auf der Seite der Saison', array_filter( $t_rj, fn( $j ) => array_column( $t_rv[ $j ], 'platz' ) !== dct_spielzeit( $j )['plaetze'] ), array() );
$pruefe( 'Titelrennen: Gladbachs Spiele sind die aus dem Archiv', array_filter( $t_rj, fn( $j ) => array_map( fn( $n ) => $t_re( $j, $n ), range( 1, 34 ) ) !== array_map( fn( $s ) => array( gmdate( 'Y-m-d', $s['datum'] ), $s['tore'], $s['gegen'], $s['gegner'] ), dct_spielzeit( $j )['spiele'] ) ), array() );
$pruefe( 'Titelrennen: Zu jeder Saison gibt es eine Geschichte', array_keys( dct_rennen_geschichten() ), $t_rj );
$pruefe( 'Titelrennen 1969/70 (fest im Text): Platz 17, sechs Erste in 13 Spielen, ab dem 14. immer oben, sieben Punkte, dreimal 0:1, sicher nach dem 33.', array( $t_rn( 1969, 1 ), count( array_unique( array_map( fn( $n ) => dct_rennen_tabelle( 1969, $n )[0]['name'], range( 1, 13 ) ) ) ), array_sum( array_slice( array_column( $t_rv[1969], 'platz' ), 13 ) ), $t_rn( 1969, 29 ), $t_re( 1969, 30 ), $t_re( 1969, 31 ), $t_re( 1969, 32 ), $t_rn( 1969, 32 )[1] > 4, $t_rn( 1969, 33 )[1] > 2 ), array( array( 17, -2, 'Bayern' ), 6, 21, array( 1, 7, 'Bayern' ), array( '1970-04-15', 0, 1, 'Bayern' ), array( '1970-04-18', 0, 1, 'Hannover' ), array( '1970-04-21', 0, 1, 'Essen' ), false, true ) );
$t_rg = array_map( fn( $v ) => count( array_keys( array_column( $v, 'vor' ), 0, true ) ), $t_rv );
$pruefe( 'Titelrennen 1970/71: 15-mal punktgleich, mehr als in jedem anderen Jahr, vor dem letzten Spiel je 48 Punkte und ein Tor Unterschied', array( $t_rg[1970], max( array_diff_key( $t_rg, array( 1970 => 1 ) ) ) < 15, $t_rv[1970][32]['ich']['p'], $t_rv[1970][32]['wer']['p'], $t_rv[1970][32]['platz'], dct_rennen_dazu( $t_rv[1970][32] ) ), array( 15, true, 48, 48, 2, 'Tordifferenz +39 zu +40.' ) );
$pruefe( 'Titelrennen 1973/74: nach dem Oktober nie mehr Erster, vor dem 33. Spiel ein Punkt zurück, danach zu viele', array( array_key_last( array_keys( array_column( $t_rv[1973], 'platz' ), 1, true ) ), $t_re( 1973, 13 )[0], in_array( 1, array_slice( array_column( $t_rv[1973], 'platz' ), 13 ), true ), $t_rn( 1973, 32 ), $t_rn( 1973, 33 ), $t_rv[1973][33]['ich']['tore'] ), array( 10, '1973-10-27', false, array( 2, -1, 'Bayern' ), array( 2, -3, 'Bayern' ), 93 ) );
$pruefe( 'Titelrennen 1974/75: Zehnter nach zehn Spielen, danach nur eine Niederlage, sicher nach dem 33.', array( $t_rn( 1974, 10 )[0], array_values( array_filter( array_map( fn( $n ) => $t_re( 1974, $n ), range( 11, 34 ) ), fn( $s ) => $s[1] < $s[2] ) ), $t_rn( 1974, 32 )[1] > 4, $t_rn( 1974, 33 )[1] > 2 ), array( 10, array( array( '1975-04-19', 1, 2, 'Hertha' ) ), false, true ) );
$pruefe( 'Titelrennen 1975/76: ab dem 31. Oktober immer oben, im Februar sieben vor dem HSV und ein Spiel mehr, Ende März einer, sicher nach dem 33.', array( $t_re( 1975, 12 )[0], array_sum( array_slice( array_column( $t_rv[1975], 'platz' ), 11 ) ), $t_rn( 1975, 11 )[0], $t_rn( 1975, 21 ), dct_rennen_dazu( $t_rv[1975][20] ), $t_rn( 1975, 26 ), $t_re( 1975, 26 )[0], $t_rn( 1975, 32 )[1] > 4, $t_rn( 1975, 33 )[1] > 2 ), array( '1975-10-31', 23, 2, array( 1, 7, 'HSV' ), 'Der HSV hat ein Spiel weniger.', array( 1, 1, 'HSV' ), '1976-03-27', false, true ) );
$t_rs = dct_rennen_tabelle( 1976, 34 );
$pruefe( 'Titelrennen 1976/77: fünf Punkte Ende Januar, einer aus vier Spielen, zwei zurück, und bei einem 2:3 wäre Schalke Meister', array( $t_rn( 1976, 20 ), $t_rv[1976][23]['ich']['p'] - $t_rv[1976][19]['ich']['p'], $t_rn( 1976, 24 ), $t_re( 1976, 24 )[0], $t_rn( 1976, 33 )[1], $t_rs[0]['p'] - 1 === $t_rs[1]['p'] && $t_rs[0]['tore'] - $t_rs[0]['gegen'] - 1 < $t_rs[1]['tore'] - $t_rs[1]['gegen'] ), array( array( 1, 5, 'Braunschweig' ), 1, array( 2, -2, 'Braunschweig' ), '1977-03-12', 2, true ) );
$pruefe( 'Titelrennen 1977/78: nie Erster, sechs zurück am 14. Januar, danach keine Niederlage, vor dem letzten Spiel zehn Tore, am Ende drei', array( min( array_column( $t_rv[1977], 'platz' ) ), $t_rn( 1977, 21 ), $t_re( 1977, 21 )[0], array_filter( range( 22, 34 ), fn( $n ) => $t_re( 1977, $n )[1] < $t_re( 1977, $n )[2] ), dct_rennen_dazu( $t_rv[1977][32] ), dct_rennen_dazu( $t_rv[1977][33] ) ), array( 2, array( 5, -6, 'Köln' ), '1978-01-14', array(), 'Tordifferenz +30 zu +40.', 'Tordifferenz +42 zu +45.' ) );
$pruefe( 'Titelrennen 1983/84: nie Erster, am Ende drei mit 48 Punkten', array( min( array_column( $t_rv[1983], 'platz' ) ), array_map( fn( $t ) => array( $t['name'], $t['p'] ), array_slice( dct_rennen_tabelle( 1983, 34 ), 0, 3 ) ), dct_rennen_tabelle( 1983, 34 )[3]['p'] < 48 ), array( 2, array( array( 'Stuttgart', 48 ), array( 'HSV', 48 ), array( 'Gladbach', 48 ) ), true ) );
$pruefe( 'Titelrennen: Mit drei Punkten bleiben alle fünf Titel hier, 1974 entscheidet ein Tor, 1984 ist der HSV Meister und Gladbach Zweiter', array( array_map( fn( $j ) => dct_rennen_tabelle( $j, 34, 3 )[0]['name'], $t_rj ), dct_rennen_abstand( dct_rennen_lage( dct_rennen_tabelle( 1973, 34, 3 ) ) ), dct_rennen_dazu( dct_rennen_lage( dct_rennen_tabelle( 1973, 34, 3 ) ) ), dct_rennen_lage( dct_rennen_tabelle( 1983, 34, 3 ) )['platz'] ), array( array( 'Gladbach', 'Gladbach', 'Bayern', 'Gladbach', 'Gladbach', 'Gladbach', 'Köln', 'HSV' ), 'punktgleich mit Bayern', 'Tordifferenz +41 zu +42.', 2 ) );
$t_ro = array_map( fn( $p ) => count( array_keys( $p, 1, true ) ), array_filter( dct_rennen_oben(), fn( $j ) => $j < 2026, ARRAY_FILTER_USE_KEY ) );
$pruefe( 'Titelrennen: Bis 2026 140-mal ganz oben, zuletzt nach dem 7. Dezember 2019', array( array_sum( $t_ro ), max( $t_ro ), array_key_last( $t_ro ), gmdate( 'Y-m-d', dct_spielzeit( 2019 )['spiele'][ max( array_keys( dct_spielzeit( 2019 )['plaetze'], 1, true ) ) ]['datum'] ) ), array( 140, 27, 2019, '2019-12-07' ) );
$pruefe( 'Titelrennen: Sätze und Säulen', array( wp_strip_all_tags( dct_rennen_titel( $t_rv[1976][33], true ) ), dct_rennen_abstand( $t_rv[1974][3] ), dct_rennen_abstand( $t_rv[1977][33] ), substr_count( dct_rennen_silhouette(), '<rect' ), substr_count( dct_rennen_kurve( 1976 ), '<i ' ), dct_rennen_rahmen() ), array( 'Meister, ein Punkt vor Schalke', 'zwei Punkte hinter dem HSV', 'punktgleich mit Köln', 34, 34, array( 7, 6 ) ) );
// Die U23
$t_uz = dct_u23_spielzeiten();
$t_up = dct_u23_plaetze();
$pruefe( 'U23: In jeder Saison ergeben die Spiele genau die Zeile der Abschlusstabelle', array_keys( array_filter( $t_uz, fn( $z, $j ) => dct_u23_bilanz( dct_u23_spiele( $j ) ) !== array( $z['s'], $z['u'], $z['n'], $z['tore'][0], $z['tore'][1] ) || 3 * $z['s'] + $z['u'] !== $z['p'], ARRAY_FILTER_USE_BOTH ) ), array() );
$pruefe( 'U23: Seit 1980 fehlt keine Saison, und jede mit Spielen hat auch eine Zeile', array( array_keys( $t_up ) === range( 1980, 1979 + count( $t_up ) ), array_keys( $t_uz ) === array_map( 'intval', array_keys( dct_u23_daten()['spiele'] ) ) ), array( true, true ) );
$pruefe( 'U23: Viermal Erster, am häufigsten gegen Köln, 11:0 gegen Teveren, 86 Tore in einer Saison (so steht es fest im Text)', array( count( array_filter( $t_up, fn( $z ) => 1 === $z[1] ) ), array_key_first( dct_u23_gegner() ), dct_u23_nennen( dct_u23_hoechste( dct_u23_spiele() ) ), max( array_map( fn( $z ) => $z['tore'][0], $t_uz ) ), $t_uz[2007]['tore'][0] ), array( 4, 'Köln II', '11:0 gegen Teveren', 86, 86 ) );
$pruefe( 'U23: Die Silhouette hat für jede Saison eine Säule, grün sind die ersten Plätze', array( substr_count( dct_u23_silhouette(), '<rect' ), substr_count( dct_u23_silhouette(), 'ist-auf' ) ), array( count( $t_up ), 4 ) );
// Die Frauen
$t_fz = dct_frauen_spielzeiten();
$t_fb = dct_frauen_daten()['spiele'];
$pruefe( 'Frauen: Keine Saison fehlt, Siege und Unentschieden ergeben die Punkte', array( array_keys( $t_fz ) === range( 2003, 2002 + count( $t_fz ) ), array_filter( $t_fz, fn( $z ) => 3 * $z['s'] + $z['u'] !== $z['p'] ) ), array( true, array() ) );
$pruefe( 'Frauen: Die Spiele jeder Saison ergeben die Tabelle, nur 2014/15 steht ein Gegentor zu viel da (so steht es auf der Seite)', array_filter( array_map( fn( $j ) => array_map( fn( $a, $b ) => $a - $b, dct_frauen_bilanz( $t_fb[ $j ] ), array( $t_fz[ $j ]['s'], $t_fz[ $j ]['u'], $t_fz[ $j ]['n'], ...$t_fz[ $j ]['tore'] ) ), array_combine( array_keys( $t_fb ), array_keys( $t_fb ) ) ), 'array_filter' ), array( 2014 => array( 0, 0, 0, 0, 1 ) ) );
$t_fp = dct_frauen_daten()['pokal'];
$pruefe( 'Frauen: Im Pokal war jede Runde außer der letzten gewonnen, und die letzte ist die aus der Tabelle', array( array_filter( $t_fz, fn( $z, $j ) => $z['pokal'] !== ( isset( $t_fp[ $j ] ) ? end( $t_fp[ $j ] )[0] : '' ), ARRAY_FILTER_USE_BOTH ), array_filter( $t_fp, fn( $l ) => array_filter( $l, fn( $p, $i ) => ( $p[3][0] > $p[3][1] || isset( $p[4] ) ) !== ( $i < count( $l ) - 1 ), ARRAY_FILTER_USE_BOTH ) ) ), array( array(), array() ) );
$pruefe( 'Frauen: 348 Ligaspiele, acht Spielzeiten ohne Ergebnisse, und jede Saison hat in der Liste eine Zeile', array( count( dct_spiele_liste( $t_fb ) ), count( array_diff_key( $t_fz, $t_fb ) ), count( array_filter( $t_fz, fn( $z, $j ) => str_contains( dct_frauen_saison( $j, $z ), 'id="saison-' . str_replace( '/', '-', dct_zeit_name( $j ) ) . '"' ), ARRAY_FILTER_USE_BOTH ) ) ), array( 348, 8, count( $t_fz ) ) );
$t_fj = dct_frauen_daten()['jetzt'];
$t_ft = $t_fj['tabelle'][ dct_frauen_platz( $t_fj['tabelle'] ) - 1 ];
$pruefe( 'Frauen: Die Spiele der laufenden Saison ergeben Gladbachs Zeile, die Tabelle ist sortiert', array( dct_frauen_bilanz( $t_fj['spiele'] ), array_column( $t_fj['tabelle'], 7 ) ), array( array_slice( $t_ft, 2, 5 ), ( function ( $p ) { rsort( $p ); return $p; } )( array_column( $t_fj['tabelle'], 7 ) ) ) );
$pruefe( 'Frauen: Sechsmal rauf, viermal runter', array( count( array_filter( $t_fz, fn( $z ) => 1 === $z['dann'] ) ), count( array_filter( $t_fz, fn( $z ) => -1 === $z['dann'] ) ) ), array( 6, 4 ) );
// Die Jugend
$t_jd = dct_jugend_daten();
$t_jr = array();
foreach ( array( 'u17', 'u19' ) as $t_w ) {
	foreach ( $t_jd[ $t_w ] as $t_j => $t_l ) {
		foreach ( $t_l as $t_r ) {
			$t_jr[] = array( "$t_w $t_j {$t_r[0]}", array_slice( $t_r, 2, 5 ), $t_r[7] );
		}
	}
}
$pruefe( 'Jugend: Wo die Spiele einer Runde da sind, ergeben sie genau die Tabelle', array_column( array_filter( $t_jr, fn( $r ) => $r[2] && dct_u23_bilanz( dct_spiele_liste( array( 2000 => $r[2] ) ) ) !== $r[1] ), 0 ), array() );
$pruefe( 'Jugend: Seit 2003 und 2007 fehlt keine Saison, ohne einzelne Spiele sind zehn der U17 und zwölf der U19', array( array_map( fn( $w, $ab ) => array_keys( $t_jd[ $w ] ) === range( $ab, $ab - 1 + count( $t_jd[ $w ] ) ), array( 'u17', 'u19' ), array( 2007, 2003 ) ), dct_jugend_luecken( 'u17' ), dct_jugend_luecken( 'u19' ) ), array( array( true, true ), 10, 12 ) );
$pruefe( 'Jugend (fest im Text): U19 siebenmal Dritter, am besten 2023/24 Zweiter, U17 Erster 2008/09 und 2020/21, danach Neunter und mit der U19 Vierter', array( count( array_keys( dct_jugend_plaetze( 'u19' ), 3, true ) ), array_keys( dct_jugend_plaetze( 'u19' ), min( dct_jugend_plaetze( 'u19' ) ), true ), min( dct_jugend_plaetze( 'u19' ) ), array_keys( dct_jugend_plaetze( 'u17' ), 1, true ), dct_jugend_plaetze( 'u17' )[2010], dct_jugend_plaetze( 'u19' )[2012] ), array( 7, array( 2023 ), 2, array( 2008, 2020 ), 9, 4 ) );
$pruefe( 'Jugend (fest im Text): 2008/09 eine Niederlage in 26 Spielen mit 68 Toren, zwölf Punkte vor Köln, Herbst 2024 ohne Niederlage und 46:9', array( array_slice( $t_jd['u17'][2008][0], 2, 5 ), 3 * 21 + 4 - ( 3 * 16 + 7 ), array_slice( $t_jd['u19'][2024][0], 2, 5 ) ), array( array( 21, 4, 1, 68, 14 ), 12, array( 12, 2, 0, 46, 9 ) ) );
$pruefe( 'Jugend (fest im Text): zwölf Punkte in der Youth League, die Profis zehn, zu jedem Spiel gibt es eins der Profis', array( dct_jugend_punkte( array_column( array_merge( ...array_values( dct_jugend_europa() ) ), 'u19' ) ), dct_jugend_punkte( array_filter( array_column( array_merge( ...array_values( dct_jugend_europa() ) ), 'profis' ) ) ), count( array_filter( array_column( array_merge( ...array_values( dct_jugend_europa() ) ), 'profis' ) ) ) ), array( 12, 10, 12 ) );
$t_jg = array_column( array_filter( dct_gladbacher(), fn( $e ) => in_array( $e['n'], array( 'Jupp Heynckes', 'Herbert Laumen', 'Tony Jantschke' ), true ) ), 'bu', 'n' );
$pruefe( 'Jugend (fest im Text): Heynckes und Laumen schossen 292 Bundesligatore, Jantschke machte 247 Spiele', array( $t_jg['Jupp Heynckes'][1] + $t_jg['Herbert Laumen'][1], $t_jg['Tony Jantschke'][0] ), array( 292, 247 ) );
$t_jw = fn( $r, $i ) => null === $r[2][0][1] || array_sum( array_column( $r[2], 1 ) ) === array_sum( array_column( $r[2], 2 ) ) ? ( preg_match( '/^(\d+):(\d+) im Elf/', $r[3], $t_m ) ? $t_m[1] > $t_m[2] : null ) : array_sum( array_column( $r[2], 1 ) ) > array_sum( array_column( $r[2], 2 ) );
$t_jk = array();
foreach ( array( 'u17', 'u19' ) as $t_w ) {
	foreach ( dct_jugend_jahre( $t_w ) as $t_j ) {
		foreach ( array_intersect_key( dct_jugend_pokale( $t_w, $t_j ), array( 'Deutsche Meisterschaft' => 1, 'DFB-Pokal' => 1 ) ) as $t_n => $t_l ) {
			$t_weiter = array_map( $t_jw, $t_l, array_keys( $t_l ) );
			if ( in_array( false, array_slice( $t_weiter, 0, -1 ), true ) || in_array( null, $t_weiter, true ) || ( 2020 !== $t_j && end( $t_weiter ) && 'Deutscher Meister' !== dct_jugend_weit( array( $t_n => $t_l ) ) ) ) {
				$t_jk[] = "$t_w $t_j $t_n";
			}
		}
	}
}
$pruefe( 'Jugend: In Pokal und Endrunde war jede Runde außer der letzten gewonnen (2020/21 war der Pokal danach abgebrochen), Meister wurde die U17 zweimal', array( $t_jk, array_keys( array_filter( $t_jd['meister']['u17'], fn( $l ) => 'Endspiel' === end( $l )[0] ) ), array_filter( $t_jd['meister']['u19'], fn( $l ) => 'Endspiel' === end( $l )[0] ) ), array( array(), array( 1980, 2024 ), array() ) );
// Der Niederrheinpokal: 2019/20 brach Corona ihn ab, 2026/27 läuft er noch.
$t_nr = array( 'frauen' => dct_frauen_daten()['niederrhein'] ) + $t_jd['niederrhein'];
$t_nw = fn( $p ) => preg_match( '/^(\d+):(\d+) (?:im|nach) Elf/', $p[4], $t_m ) ? $t_m[1] > $t_m[2] : $p[3][0] > $p[3][1];
$t_ng = array();
foreach ( $t_nr as $t_w => $t_jahre ) {
	foreach ( $t_jahre as $t_j => $t_l ) {
		$t_weiter = array_map( $t_nw, $t_l );
		$t_tage   = array_column( $t_l, 5 );
		$t_folge  = $t_tage;
		sort( $t_folge );
		if ( in_array( false, array_slice( $t_weiter, 0, -1 ), true ) || $t_folge !== $t_tage || ( end( $t_weiter ) && 'Endspiel' !== end( $t_l )[0] && ! in_array( $t_j, array( 2019, 2026 ), true ) ) ) {
			$t_ng['falsch'][] = "$t_w $t_j";
		}
		if ( end( $t_weiter ) && 'Endspiel' === end( $t_l )[0] ) {
			$t_ng[ $t_w ][] = $t_j;
		}
	}
}
$pruefe( 'Niederrheinpokal: Jede Runde außer der letzten ist gewonnen, die Tage laufen vorwärts, und die Titel stimmen (bei den Frauen steht 2003 nur im Text)', $t_ng, array( 'frauen' => array( 2008, 2009, 2010, 2014 ), 'u17' => array( 2018, 2022, 2023, 2025 ), 'u19' => array( 2022 ) ) );
$pruefe( 'Niederrheinpokal: 14 Spiele der Frauen, 30 der U17 und 20 der U19, und wo nur das Elfmeterschießen bekannt ist, steht es vorn', array( array_map( fn( $l ) => array_sum( array_map( 'count', $l ) ), $t_nr ), dct_frauen_nennen( ...array_slice( $t_nr['frauen'][2007][0], 1, 4 ) ) ), array( array( 'frauen' => 14, 'u17' => 30, 'u19' => 20 ), '3:4 nach Elfmeterschießen gegen Bocholt' ) );
$t_js = '';
foreach ( array( 'u17', 'u19' ) as $t_w ) {
	foreach ( dct_jugend_jahre( $t_w ) as $t_j ) {
		$t_js .= dct_jugend_saison( $t_w, $t_j );
	}
}
preg_match_all( '/href="#([^"]+)"/', dct_jugend_latte(), $t_ja );
$pruefe( 'Jugend: Jede Marke an der Latte führt zu einer Saison in der Liste, kein Anker kommt zweimal vor', array( array_filter( $t_ja[1], fn( $a ) => 1 !== substr_count( $t_js, 'id="' . $a . '"' ) ), count( $t_ja[1] ) ), array( array(), 2 + count( dct_jugend_plaetze( 'u17' ) ) + count( dct_jugend_plaetze( 'u19' ) ) ) );
$pruefe( 'Jugend: Die kleine Latte hat für jede Saison eine Marke, grün sind Latte und erste Plätze', array( substr_count( dct_jugend_silhouette(), '<rect' ), substr_count( dct_jugend_silhouette(), 'ist-auf' ) ), array( 1 + count( dct_jugend_plaetze( 'u17' ) ) + count( dct_jugend_plaetze( 'u19' ) ), 3 ) );
// Tage der Spiele von U23, Frauen und Jugend
$t_st  = dct_spiele_mit_tag();
$t_roh = json_decode( file_get_contents( get_theme_file_path( 'daten/spieltage.json' ) ), true );
$pruefe( 'Tage der anderen Mannschaften: Zu jedem gibt es ein Spiel, 410 der U23, 195 der Frauen, 232 der U19 und 193 der U17', array( array_merge( array( 'u23' => 0, 'frauen' => 0, 'u19' => 0, 'u17' => 0 ), array_count_values( array_column( $t_st, 'wer' ) ) ), array_sum( array_map( 'count', $t_roh['u23'] ) ) - count( array_filter( dct_u23_spiele( 0, true ), fn( $s ) => 'x' === $s['art'] && isset( $t_roh['u23'][ $s['jahr'] ] ) ) ), array_sum( array_map( 'count', $t_roh['frauen'] ) ) ), array( array( 'u23' => 410, 'frauen' => 195, 'u19' => 232, 'u17' => 193 ), 410, 162 ) );
$pruefe( 'Tage der anderen Mannschaften: Kein Spiel außerhalb seiner Saison (die Endspiele der Jugend waren bis Ende Juli), keine Mannschaft zweimal am selben Tag, jede Liga vollständig', array( array_filter( $t_st, fn( $s ) => $s['tag'] < $s['jahr'] . '-07-20' || $s['tag'] > ( $s['jahr'] + 1 ) . ( in_array( $s['wer'], array( 'u19', 'u17' ), true ) ? '-07-31' : '-07-01' ) ), count( array_unique( array_map( fn( $s ) => $s['wer'] . $s['tag'], $t_st ) ) ), array_filter( array_keys( $t_roh['u23'] ), fn( $j ) => count( $t_roh['u23'][ $j ] ) !== count( dct_u23_spiele( $j, true ) ) ), array_filter( array_keys( $t_roh['frauen'] ), fn( $j ) => count( $t_roh['frauen'][ $j ] ) !== count( dct_spiele_liste( array( $j => $t_fb[ $j ] ) ) ) ) ), array( array(), count( $t_st ), array(), array() ) );
$pruefe( 'Tage der anderen Mannschaften: Was am grünen Tisch entschieden wurde, sagt es dazu', array_values( array_map( fn( $s ) => array( $s['tag'], $s['gegner'], $s['zusatz'] ), array_filter( $t_st, fn( $s ) => 'w' === $s['art'] ) ) ), array( array( '2022-10-09', 'Aachen', 'am grünen Tisch entschieden' ) ) );
// Kalender
$t_kt = dct_tage();
$pruefe( 'Kalender: 366 Tage mit eigener Adresse, jedes gewertete Spiel mit sicherem Datum genau einmal', array( count( $t_kt ), count( array_unique( array_map( 'dct_tage_kurz', dct_tage_liste() ) ) ), dct_tage_kurz( 301 ), array_sum( array_column( $t_kt, 'zahl' ) ), array_sum( array_column( $t_kt, 's' ) ) + array_sum( array_column( $t_kt, 'u' ) ) + array_sum( array_column( $t_kt, 'n' ) ) ), array( 366, 366, '1-maerz', $t_kn = count( array_filter( array_merge( dct_alle_spiele(), dct_pokal(), dct_extraspiele() ), fn( $s ) => $s['sicher'] && ( $s['zaehlt'] ?? true ) ) ), $t_kn ) );
$pruefe( 'Kalender: Nach Silvester kommt Neujahr, auf den 28. Februar folgt der 29.', array( dct_tage_nachbarn( 1231 ), dct_tage_nachbarn( 101 ), dct_tage_nachbarn( 228 )[1] ), array( array( 1230, 101 ), array( 1231, 102 ), 229 ) );
$pruefe( 'Kalender: Jeder Tag hat einen Satz, der Titel passt in 60 Zeichen, die Beschreibung in 155', array_filter( dct_tage_liste(), fn( $mt ) => ! str_ends_with( dct_tage_satz( $mt ), '.' ) || ! str_contains( dct_tage_satz( $mt ), dct_tage_name( $mt ) ) || mb_strlen( dct_tage_titel( $mt ) ) > 60 || mb_strlen( dct_tage_beschreibung( $mt ) ) > 155 || mb_strlen( dct_tage_beschreibung( $mt ) ) < 90 ), array() );
$pruefe( 'Kalender: Der 24. September ist der beste Tag, der 16. April der schlechteste', array( dct_tage_satz( 924 ), $t_kt[416]['s'], $t_kt[416]['zahl'] > 8 ), array( 'Alle elf Spiele an einem 24. September hat Gladbach gewonnen.', 0, true ) );
$pruefe( 'Kalender: Alle zehn Titel stehen an ihrem Tag, auf zwei davon am 21. Mai', array( array_filter( array_keys( DCT_TAGE_TITEL ), fn( $tag ) => ! in_array( intdiv( $tag, 10000 ), array_merge( array_column( $t_kt[ $tag % 10000 ]['spiele'], 'jahr' ), array_column( dct_tage_ereignisse( $tag % 10000 ), 0 ) ), true ) ), count( DCT_TAGE_TITEL ), str_replace( "\u{a0}", ' ', dct_tage_titel_satz( 521 ) ) ), array( array(), count( dct_titel_liste() ), '1975 UEFA-Cup gewonnen, 1977 Deutscher Meister' ) );
$pruefe( 'Kalender: Die Spiele der anderen Mannschaften sind alle untergebracht', array_sum( array_map( fn( $mt ) => count( dct_tage_zweite( $mt ) ), dct_tage_liste() ) ), count( dct_spiele_mit_tag() ) );
$pruefe( 'Kalender: Der Geburtstag im Steckbrief führt auf sein Blatt, ein bloßes Jahr nicht', array( str_contains( dct_tage_am( esc_html( dct_gladbacher_tag( '1944-09-14' ) . ' in Mönchengladbach' ), '1944-09-14' ), '/kalender/14-september/">14.' ), dct_tage_am( '1944', '1944' ) ), array( '' !== dct_seite_url( 'kalender' ), '1944' ) );
$pruefe( 'Kalender: Die Suche kennt Tage mit und ohne Namen, den 30. Februar nicht', array_map( fn( $q ) => dct_suche_kalender( $q )[0][1] ?? '', array( '31. Oktober', '31.10.', 'Heiligabend', '1. März', '30.2.', '3:1', '12. Spieltag', '1. FC Köln' ) ), dct_seite_url( 'kalender' ) ? array( '31. Oktober', '31. Oktober', '24. Dezember', '1. März', '', '', '', '' ) : array_fill( 0, 8, '' ) );
// Tore des Monats
$t_mt = dct_monatstore();
$pruefe( 'Tore des Monats: 36 von Gladbach, jedes mit Spielstand, 33 mit Minute und Link, drei Testspiele', array( count( $t_mt ), count( array_filter( $t_mt, fn( $t ) => $t['zum'] ) ), count( array_filter( $t_mt, fn( $t ) => $t['min'] && $t['url'] ) ), count( array_filter( $t_mt, fn( $t ) => 'Testspiel' === $t['wett'] ) ) ), array( 36, 36, 33, 3 ) );
$pruefe( 'Tore des Monats: sechs Tore des Jahres, jedes erzählt', array( array_column( array_filter( $t_mt, fn( $t ) => $t['jahr'] ), 'monat' ), array_keys( dct_monatstor_erzaehlt() ) ), array_fill( 0, 2, array( '1971-10', '1973-03', '1979-11', '2005-08', '2006-07', '2020-11' ) ) );
$pruefe( 'Tore des Monats: auswärts aus Gladbacher Sicht, 1:0 auf Schalke und 3:4 in Leverkusen', array_column( array_filter( $t_mt, fn( $t ) => in_array( $t['monat'], array( '2005-08', '2020-11', '1984-01' ), true ) ), 'zum' ), array( '1:4', '1:0', '3:4' ) );
$pruefe( 'Tore des Monats: 22 gegen Gladbach, jedes mit Spiel', array( count( dct_monatstore_gegen() ), count( array_filter( dct_monatstore_gegen(), fn( $t ) => $t['url'] ) ) ), array( 22, 22 ) );
$t_mf = array_merge( ...array_map( 'array_values', array_values( dct_monatstor_felder() ) ) );
$pruefe( 'Tore des Monats: Im Kalender steht jedes einmal', array( substr_count( dct_monatstor_kalender(), 'ist-wir' ) + substr_count( dct_monatstor_kalender(), 'ist-jahr' ), substr_count( dct_monatstor_kalender(), 'ist-gegen' ), count( $t_mf ) % 12 ), array( 36, 22, 0 ) );
$pruefe( 'Tore des Monats: auf der Seite des Spiels und im Steckbrief', array( wp_strip_all_tags( dct_monatstor_spiel( strtotime( '1971-10-23 14:30 UTC' ) ) ), wp_strip_all_tags( dct_monatstor_spiel( strtotime( '1974-02-02 14:30 UTC' ) ) ), dct_monatstor_spiel( strtotime( '1978-04-29 14:30 UTC' ) ), dct_monatstor_pass( 'allan-simonsen' ), dct_monatstor_pass( 'lothar-matthaeus' ) ), array( '', 'Ein Tor von Klaus Fichtel wurde zum Tor des Monats gewählt.', '', 'September und Oktober 1977', 'viermal für andere Mannschaften' ) );
// Jahrhundertelf und Auszeichnungen
$t_js = array_flip( array_filter( dct_gladbacher_schuetzen() ) );
$t_jt = array();
foreach ( dct_ehren_tore() as $t ) {
	$n      = count( array_filter( dct_tor_liste(), fn( $x ) => $x['wer'] === ( $t_js[ $t[1] ] ?? '-' ) && $x['saison'] === $t[2] && ( 'liga' === $t[5] ? 'liga' === $x['wo'] : 'europa' === $x['wo'] && $x['wett'] === $t[0] ) ) );
	$t_jt[] = $n - $t[3];
}
$pruefe( 'Jahrhundertelf: Die Tore der elf Torschützenkönige stehen so auch im Archiv', $t_jt, array_fill( 0, 11, 0 ) );
$t_je = dct_gladbacher();
$pruefe( 'Jahrhundertelf: Jeder Geehrte hat eine Seite', array_diff( array_merge( dct_jelf(), array_column( dct_ehren_tore(), 1 ), array_column( dct_ehren_wahlen(), 1 ), array_column( dct_ehren_ball(), 1 ) ), array_keys( $t_je ) ), array() );
$pruefe( 'Jahrhundertelf: Wer geehrt wurde, war in dem Jahr in Gladbach', array_filter( array_merge( dct_ehren_wahlen(), dct_ehren_ball() ), fn( $w ) => ! array_filter( $t_je[ $w[1] ]['z'], fn( $z ) => $z[0] <= $w[0] && ( null === $z[1] || $z[1] >= $w[0] ) ) ), array() );
$t_jn = dct_jelf_auswahl();
$pruefe( 'Jahrhundertelf: Jeder Gladbacher mit bekannter Position steht zur Auswahl, jeder mit eigenem Schlüssel', array( count( $t_jn['leute'] ), count( array_unique( array_column( $t_jn['leute'], 0 ) ) ), count( array_intersect( array_map( fn( $id ) => dct_jelf_schluessel( $t_je[ $id ] ), dct_jelf() ), array_column( $t_jn['leute'], 0 ) ) ) ), array( count( array_filter( $t_je, fn( $e ) => $e['p'] && $e['z'] ) ), count( array_filter( $t_je, fn( $e ) => $e['p'] && $e['z'] ) ), 11 ) );
$pruefe( 'Jahrhundertelf: Netzer traf 1971/72 17-mal, Reus 2011/12 18-mal', array_map( fn( $w ) => count( array_filter( dct_tor_liste(), fn( $x ) => 'liga' === $x['wo'] && $x['wer'] === ( $t_js[ $w[0] ] ?? '-' ) && $x['saison'] === $w[1] ) ), array( array( 'guenter-netzer', 1971 ), array( 'marco-reus', 2011 ) ) ), array( 17, 18 ) );
$pruefe( 'Jahrhundertelf: Sommer wurde dreimal gewählt, Simonsen war 1978 Achter', array( str_contains( dct_ehren_pass( 'yann-sommer' ), 'Nationalelf 2016, 2018 und 2021' ), array_values( array_filter( dct_ehren_ball(), fn( $b ) => 1978 === $b[0] ) )[0][3] ), array( true, 8 ) );
// Präsidenten und Manager
$t_ap = dct_amt_praesidenten();
$t_am = dct_amt_manager();
$pruefe( 'Präsidenten und Manager: zehn, neun und zwölf', array( count( $t_ap ), count( $t_am ), count( dct_amt_brust() ) ), array( 10, 9, 12 ) );
$t_al = function ( $paare ) {
	usort( $paare, fn( $a, $b ) => dct_amt_tag( $a[0] ) <=> dct_amt_tag( $b[0] ) );
	$aus = array();
	foreach ( $paare as $i => $z ) {
		if ( $z[1] && dct_amt_tag( $z[1] ) < dct_amt_tag( $z[0] ) || $i && dct_amt_tag( $z[0] ) < dct_amt_tag( $paare[ $i - 1 ][1] ) ) {
			$aus[] = $z;
		}
	}
	return $aus;
};
$pruefe( 'Präsidenten und Manager: Keine zwei Amtszeiten überschneiden sich', array( $t_al( array_merge( ...array_column( $t_ap, 'zeit' ) ) ), $t_al( array_merge( ...array_column( $t_am, 'zeit' ) ) ), $t_al( array_map( fn( $b ) => array( $b['von'], $b['bis'] ), dct_amt_brust() ) ) ), array( array(), array(), array() ) );
$t_at = array_filter( array_map( fn( $e ) => preg_match_all( '/\d{4}/', implode( ' ', array_diff_key( dct_amt_erfolge( $e['zeit'] ), array( 'Aufstieg' => 1, 'Abstieg' => 1 ) ) ) ), array_column( $t_ap, null, 'name' ) ) );
$pruefe( 'Präsidenten: acht Titel unter Beyer, einer unter Drygalsky und einer unter Wernecke', $t_at, array( 'Karl-Heinz Drygalsky' => 1, 'Helmut Beyer' => 8, 'Paul Wernecke' => 1 ) );
$t_ah = dct_amt_kern_html() . implode( '', array_map( 'dct_amt_eintrag', array_merge( $t_ap, $t_am ) ) );
preg_match_all( '/href="#([^"]+)"/', $t_ah, $t_aa );
$pruefe( 'Präsidenten und Manager: Jeder Name im Bohrkern führt zu einem Eintrag, nur Walterscheidt und Schulten waren zu kurz da', array( count( array_unique( $t_aa[1] ) ), array_filter( array_unique( $t_aa[1] ), fn( $a ) => 1 !== substr_count( $t_ah, 'id="' . $a . '"' ) ) ), array( 17, array() ) );
// Die Schiedsrichter
$t_pw = dct_pfeife_daten()['wer'];
$t_pk = array();
foreach ( $t_pw as $t_k => $t_p ) {
	foreach ( $t_p['s'] as $t_s ) {
		$t_pk[ $t_s[1] . '/' . $t_s[2] ] = array( $t_p['n'], $t_s[5] . ':' . $t_s[6] );
	}
}
$pruefe( 'Schiedsrichter: 314 Namen, 1.735 Spiele, 49 mit mindestens zwölf', array( count( $t_pw ), count( $t_pk ), count( dct_pfeife_viele() ), array_sum( array_map( 'count', dct_pfeife_abc() ) ) ), array( 314, 1735, 49, 314 ) );
$pruefe( 'Schiedsrichter: Der Kurzname passt zum Namen', array_filter( $t_pw, fn( $p, $k ) => dct_duell_kurz( $p['n'] ) !== $k, ARRAY_FILTER_USE_BOTH ), array() );
$t_pf = array();
foreach ( range( 1965, 2007 ) as $t_j ) {
	foreach ( dct_zettel_frueher( $t_j, true ) as $t_k => $t_z ) {
		$t_k = $t_j . '/' . $t_k;
		if ( ( $t_z['pfiff'] ?? '' ) && ! dct_ist_sonderspiel( $t_z ) && array( $t_z['pfiff'], implode( ':', $t_z['tore'] ) ) !== ( $t_pk[ $t_k ] ?? null ) && array( $t_z['pfiff'], implode( ':', array_reverse( $t_z['tore'] ) ) ) !== ( $t_pk[ $t_k ] ?? null ) ) {
			$t_pf[] = $t_k;
		}
	}
}
$pruefe( 'Schiedsrichter: Name und Ergebnis wie auf den Spielzetteln', $t_pf, array() );
$t_pm = dct_pfeife( 'markus-merk' );
$pruefe( 'Schiedsrichter: Merk 34-mal, 8 Siege, 9 Unentschieden, 17 Niederlagen, der erste Sieg beim achten Mal', array( $t_pm['zahl'], $t_pm['s'], $t_pm['u'], $t_pm['n'], array_search( 's', array_column( $t_pm['spiele'], 'art' ), true ) ), array( 34, 8, 9, 17, 7 ) );
$pruefe( 'Schiedsrichter: Wer nach 2008 weiter pfiff, bei dem steht, dass unsere Liste im Mai 2008 endet, bei Merk nicht', array_map( fn( $k ) => array( str_contains( dct_pfeife_satz( dct_pfeife( $k ) ), 'Unsere Liste endet im Mai 2008' ), str_contains( dct_pfeife_beschreibung( dct_pfeife( $k ) ), 'bis 2008' ) ), array( 'felix-brych', 'deniz-aytekin', 'markus-merk', 'gerd-meuser' ) ), array( array( true, true ), array( true, true ), array( false, false ), array( false, false ) ) );
$pruefe( 'Schiedsrichter: Zu jeder der acht Geschichten gibt es das Spiel, das Pokalfinale 1973 war nicht „bei Köln“', array( substr_count( dct_pfeife_geschichten_html(), '<li>' ), str_contains( dct_pfeife_geschichten_html(), '2:1 gegen Köln, 23.' ), dct_pfeife( 'jef-dorpmans' )['zahl'] ), array( 8, true, 0 ) );
$pruefe( 'Schiedsrichter: Jeder mit mindestens zwölf Spielen und jede Geschichte kommt in die Suchmaschinen, sonst keiner', count( array_filter( array_keys( $t_pw ), fn( $k ) => dct_pfeife_im_index( dct_pfeife( $k ) ) ) ), count( array_unique( array_merge( array_column( dct_pfeife_viele(), 'kurz' ), array_keys( dct_pfeife_geschichten() ) ) ) ) );
$pruefe( 'Schiedsrichter: Die Suche nach „Merk“ zeigt ihn zuerst, nicht Merkle', dct_suche_treffer( 'Merk' )[0][1], 'Markus Merk' );
$pruefe( 'Schiedsrichter: Beim Pokalfinale 1992 steht das Elfmeterschießen, beim annullierten Spiel der Hinweis', array( array_column( dct_pfeife( 'bernd-heynemann' )['spiele'], 'dazu', 'tag' )[19920523], array_column( dct_pfeife( 'manfred-harder' )['spiele'], 'dazu', 'tag' )[19930911], str_contains( dct_pfeife_satz( dct_pfeife( 'manfred-harder' ) ), 'von 1988 bis 1991.' ) ), array( '3:4 im Elfmeterschießen', 'nicht gewertet', true ) );
$t_sp = apply_filters( 'dcw_speicher_dauer', 300 );
$pruefe( 'Speicher: Eine fertige Seite gilt höchstens fünf Minuten und nie über einen Anpfiff hinaus', array( $t_sp >= 1, $t_sp <= 300 ), array( true, true ) );
$pruefe( 'Auswärts mit Artikel: beim HSV, auf Schalke, bei den Stuttgarter Kickers', array_map( 'dct_gegner_bei', array( 'HSV', 'Schalke', 'Köln', 'VfB Leipzig', 'Stuttgarter Kickers', 'AS Rom' ) ), array( 'beim HSV', 'auf Schalke', 'bei Köln', 'beim VfB Leipzig', 'bei den Stuttgarter Kickers', 'bei der AS Rom' ) );
$pruefe( 'Zweite Mannschaften: gegen die Amateure von Bayern, bei den Amateuren von Bayern', array( dct_gegner_den( 'Bayern Amateure' ), dct_gegner_bei( 'Bayern Amateure' ) ), array( 'die Amateure von Bayern', 'bei den Amateuren von Bayern' ) );
$pruefe( 'Suche nach Schiedsrichtern', array_map( fn( $q ) => implode( ',', array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Schiedsrichter' === $t[0] ), 1 ) ), array( 'Merk', 'Markus Merk', 'Schiri Merk', 'Hans Meyer', 'van der Kroft' ) ), array( 'Markus Merk', 'Markus Merk', 'Markus Merk', '', 'Leonardus van der Kroft' ) );
$pruefe( 'Teilen-Bilder: Trainer und Spielzeiten zeichnet das Theme, mit dem Titel der Seite', array_map( fn( $s ) => dct_tb_angaben( dct_seite( $s ) )['titel'] ?? '', array( 'trainer', 'spielzeiten' ) ), array_map( fn( $s ) => get_the_title( dct_seite( $s ) ), array( 'trainer', 'spielzeiten' ) ) );
// Der gemeinsame Vorrat an Seiten und Rubriken muss dasselbe finden wie WordPress, auch wenn eine Seite dazukommt oder nur als Entwurf da ist.
$t_sl = array_merge( array( 'gibt-es-nicht' ), array_slice( array_column( get_pages(), 'post_name' ), 0, 30 ) );
$pruefe( 'Vorladen: dieselben Seiten und Rubriken wie WordPress', array( array_map( fn( $s ) => dct_seite( $s )->ID ?? 0, $t_sl ), array_map( fn( $s ) => dct_kategorie( $s )->term_id ?? 0, array( 'kull', 'fans', 'nix' ) ) ), array( array_map( fn( $s ) => get_page_by_path( $s )->ID ?? 0, $t_sl ), array_map( fn( $s ) => get_category_by_slug( $s )->term_id ?? 0, array( 'kull', 'fans', 'nix' ) ) ) );
$t_nr = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_name' => 'vorlade-probe', 'post_title' => 'Probe' ) );
$t_da = array( dct_seite( 'vorlade-probe' )->ID ?? 0, dct_seite_url( 'vorlade-probe' ) );
wp_update_post( array( 'ID' => $t_nr, 'post_status' => 'publish' ) );
$t_da[] = '' !== dct_seite_url( 'vorlade-probe' );
wp_delete_post( $t_nr, true );
$pruefe( 'Vorladen: Entwurf gefunden, aber ohne Adresse, danach mit, gelöscht weg', array_merge( $t_da, array( dct_seite( 'vorlade-probe' ) ) ), array( $t_nr, '', true, null ) );
$t_zt = array( 0, 1e9, gmmktime( 22, 30, 0, 5, 31, 1970 ), gmmktime( 22, 30, 0, 7, 1, 1985 ), gmmktime( 23, 30, 0, 12, 31, 2026 ), gmmktime( 21, 59, 59, 7, 1, 2026 ), -2e8 );
$pruefe( 'Vorladen: Kalendertag wie wp_date, auch kurz vor Mitternacht', array( array_map( 'dct_tag', $t_zt ), array_map( 'dct_tag_iso', $t_zt ), dct_tag(), dct_tag( false ) ), array( array_map( fn( $z ) => (int) wp_date( 'Ymd', (int) $z ), $t_zt ), array_map( fn( $z ) => wp_date( 'Y-m-d', (int) $z ), $t_zt ), (int) wp_date( 'Ymd' ), 0 ) );
$pruefe( 'Präsidenten und Manager: kurze Zeiten ein Jahr, unsichere Tage ungefähr, Titel im Streifen', array( str_contains( $t_ah, '1998–1998' ), str_contains( $t_ah, 'Lienen, 2003"' ), str_contains( $t_ah, 'Anfang 1999 bis 21.' ), substr_count( $t_ah, '<em>' ), (bool) preg_match( '/<em>Meister, UEFA<span>/', $t_ah ) ), array( false, true, true, 9, true ) );
$pruefe( 'WM und EM: David Degen hat nicht die EM 2008 seines Zwillingsbruders, Konoplia die von 2024', array( dct_gladbacher()['david-degen']['t'], dct_gladbacher()['yukhym-konoplia']['t'] ), array( array( 'WM 2006' ), array( 'EM 2024' ) ) );
$pruefe( 'Vor 1965: Ditgens und Pohl stiegen 1950 auf, Sottong 1951 ab', array_map( 'dct_vorzeit_trainer', array( 1949, 1950, 1963 ) ), array( array( 'Heinz Ditgens und Paul Pohl' ), array( 'Werner Sottong' ), array( 'Fritz Langner', 'Hennes Weisweiler' ) ) );
$t_vz = dct_vorzeit();
$t_vb = array_filter( $t_vz, fn( $v ) => $v[3] );
$pruefe( 'Vor 1965: 16 Spielzeiten ohne Lücke, Spiele gehen auf, der Platz passt in die Tabelle', array( array_column( $t_vz, 0 ), array_values( array_unique( array_map( fn( $v ) => $v[4] + $v[5] + $v[6], $t_vb ) ) ), array_filter( $t_vb, fn( $v ) => $v[2] > $v[3] ) ), array( range( 1949, 1964 ), array( 30, 38, 34 ), array() ) );
$pruefe( 'Vor 1965: Punkte nach der Zwei-Punkte-Regel wie in der Abschlusstabelle', array_map( fn( $v ) => 2 * $v[4] + $v[5], array_values( $t_vb ) ), array( 25, 21, 27, 26, 26, 10, 25, 27, 31, 21, 24, 41, 52 ) );
$pruefe( 'Vor 1965: Ohne Siege stehen die Punkte da, sie passen zum Platz', array_column( array_filter( $t_vz, fn( $v ) => ! $v[3] ), 10 ), array( '40:20', '41:15', '43:17' ) );
$pruefe( 'Vor 1965: Die Linie hat einen grauen Teil und den Pokal von 1960', array( substr_count( dct_chronik_kurve(), 'chronik__vor' ), substr_count( dct_chronik_kurve(), 'ist-pokal' ) ), array( 1, 1 + count( array_filter( dct_profil_zeiten(), fn( $z ) => array_diff( $z['titel'], array( 'Meister' ) ) ) ) ) );
$t_vs = array_map( 'dct_vorzeit_spielzeit', range( 1949, 1964 ) );
$pruefe( 'Vor 1965: In jeder Tabelle steht Gladbach auf seinem Platz, mit denselben Siegen und Toren', array_values( array_filter( $t_vs, function ( $z ) {
	$t = $z['tabelle'][ $z['platz'] - 1 ];
	return 'Gladbach' !== $t[0] || array( $t[4], $t[5] ) !== array( $z['tore'], $z['gegen'] ) || ( $z['s'] && array( $t[1], $t[2], $t[3] ) !== array( $z['s'], $z['u'], $z['n'] ) );
} ) ), array() );
$pruefe( 'Vor 1965: Jede Tabelle ist sortiert und geht auf, Siege gleich Niederlagen, Tore gleich Gegentore', array_values( array_filter( $t_vs, function ( $z ) {
	$t = $z['tabelle'];
	$p = array_column( $t, 6 );
	$s = $p;
	rsort( $s );
	return $p !== $s || ( $t[0][1] && ( array_sum( array_column( $t, 1 ) ) !== array_sum( array_column( $t, 3 ) ) || array_sum( array_column( $t, 4 ) ) !== array_sum( array_column( $t, 5 ) ) || array_filter( $t, fn( $x ) => 2 * $x[1] + $x[2] !== $x[6] ) ) );
} ) ), array() );
$pruefe( 'Vor 1965: Jeder Name im Text führt zu einem Gladbacher, kein Platzhalter bleibt stehen', array_values( array_filter( $t_vs, function ( $z ) {
	$roh = implode( ' ', $z['text'] ) . ' ' . ( $z['bank'] ?? '' );
	return preg_match( '/[\\[\\]{}|]/', wp_strip_all_tags( dct_vorzeit_text( $roh ) ) ) || preg_match_all( '/\\[/', $roh ) !== preg_match_all( '/href=\"[^\"]*gladbacher/', dct_vorzeit_text( $roh ) ) && dct_seite_url( 'gladbacher' );
} ) ), array() );
$t_ba = array_slice( dct_vorzeit_baenke(), 0, -1 );
$pruefe( 'Vor 1965: Neun Amtszeiten ohne Lücke, jede Spielzeit genau einmal', array( count( $t_ba ), array_merge( ...array_map( fn( $b ) => range( $b['von'], $b['bis'] ), $t_ba ) ) ), array( 9, range( 1946, 1963 ) ) );
$pruefe( 'Vor 1965: Auf der Seite Trainer stehen 18 Kacheln, 15 davon führen zu einer Spielzeit', array( substr_count( dct_vorzeit_baenke_html(), 'Platz </span>' ), preg_match_all( '~<a href="[^"]*spielzeit[^"]*"><b>~', dct_vorzeit_baenke_html() ) ), array( 18, 15 ) );
$pruefe( 'Vor 1965: Der Trainer im Text der Spielzeit passt zur Liste', array_filter( $t_vs, fn( $z ) => $z && array_filter( dct_vorzeit_trainer( $z['jahr'] ), fn( $wer ) => ! str_contains( wp_strip_all_tags( dct_vorzeit_text( $z['bank'] ?? '' ) ), $wer ) ) ), array() );
$t_ab = fn( $tag, $z, $j ) => dct_lager_abstand( array( 'tag' => $tag, 'jahr' => (int) $tag ), $z[0], $z[1], array( 'j' => $j ) );
$pruefe( 'Archivbild: Wer im Sommer ging oder kam, war im selben Jahr nicht immer da', array( $t_ab( '2026-10-14', array( 2025, 2026 ), array( 2025 ) ), $t_ab( '2026-03-06', array( 2025, 2026 ), array( 2025 ) ), $t_ab( '1999-05-29', array( 1999, 2004 ), array( 1999, 2003 ) ), $t_ab( '1999-08-20', array( 1999, 2004 ), array( 1999, 2003 ) ), $t_ab( '1991', array( 1991, 1995 ), array( 1991, 1994 ) ), $t_ab( '2007-05-05', array( 1999, 2004 ), array( 1999, 2003 ) ) ), array( 1, 0, 1, 0, 0, 3 ) );
$pruefe( 'Suche: „Transfers Winter“ meint die Seite und nicht Thomas Winter, mit Namen bleibt der Name', dct_seite_url( 'transfers' ) ? array( dct_suche_treffer( 'Transfers Winter' )[0][1], array_column( array_filter( dct_suche_treffer( 'Gerüchte 2027' ), fn( $t ) => 'Gladbacher' === $t[0] ), 1 ) ) : array( 'Transfers und Gerüchte', array() ), array( 'Transfers und Gerüchte', array() ) );
$pruefe( 'Suche: Der Dosenwurf ist der Büchsenwurf', array_map( 'dct_suche_umlaute', array( 'Dosenwurf', 'Dosenwurf Inter', 'Doseneinwurf' ) ), array( 'Büchsenwurf', 'Büchsenwurf Inter', 'Doseneinwurf' ) );
$pruefe( 'Suche: Wer im Gespräch ist, führt auf die Seite „Transfers und Gerüchte“', array_filter( dct_suche_gerede(), fn( $e ) => ! array_filter( dct_suche_treffer( $e['name'] ), fn( $t ) => 'Transfers' === $t[0] && str_ends_with( $t[3], '#' . $e['id'] ) ) ), array() );
$pruefe( 'Suche: Wer Spieler und Trainer war, steht zweimal da, der Spieler zuerst, zwei Amtszeiten in einem Kasten', array_map( fn( $t ) => array( $t[0], $t[1], str_contains( $t['bild'] ?? '', 'gesicht' ) ), array_slice( dct_suche_treffer( 'Heynckes' ), 0, 2 ) ), dct_seite_url( 'gladbacher' ) ? array( array( 'Gladbacher', 'Jupp Heynckes', true ), array( 'Trainer', 'Jupp Heynckes', true ) ) : array_map( fn( $t ) => array( $t[0], $t[1], str_contains( $t['bild'] ?? '', 'gesicht' ) ), array_slice( dct_suche_treffer( 'Heynckes' ), 0, 2 ) ) );
$pruefe( 'Suche: Manager und Präsidenten stehen vorn, auch mit Tippfehler, und niemand sonst mit dem Nachnamen', dct_seite_url( 'praesidenten-und-manager' ) ? array_map( fn( $q ) => array( implode( ' ', array_slice( dct_suche_treffer( $q )[0], 0, 2 ) ), count( array_filter( dct_suche_treffer( $q ), fn( $t ) => in_array( $t[0], array( 'Torschütze', 'Schiedsrichter' ), true ) ) ) ), array( 'Rouven Schröder', 'Rouwen Schröder', 'Peter Pander', 'Königs' ) ) : 'ohne Seite', dct_seite_url( 'praesidenten-und-manager' ) ? array( array( 'Manager Rouven Schröder', 0 ), array( 'Manager Rouven Schröder', 0 ), array( 'Manager Peter Pander', 0 ), array( 'Präsident Rolf Königs', 0 ) ) : 'ohne Seite' );
$pruefe( 'Suche nach Trainern vor 1965', array_map( fn( $q ) => array_column( array_filter( dct_suche_treffer( $q ), fn( $t ) => 'Trainer' === ( $t[0] ?? '' ) ), 1 ), array( 'Fritz Langner', 'Oles', 'Weisweiler' ) ), array( array( 'Fritz Langner' ), array( 'Bernd Oles' ), array( 'Hennes Weisweiler' ) ) );
$pruefe( 'Vor 1965: Der Pokalsieg steht bei 1960/61, die Elf aus dem Finale hat elf Namen', array( dct_spielzeit_rang( $t_vs[11] ), count( array_intersect_key( dct_gladbacher(), array_flip( $t_vs[11]['elf'] ) ) ) ), array( "Oberliga West, Platz\u{a0}6 und Pokalsieger", 11 ) );
$pruefe( 'Vor 1965: Auf der Spielerseite stehen auch diese Jahre, mit dem Trainer von damals', array_map( fn( $b ) => array( $b[0], array_column( $b[1], 'jahr' ) ), dct_gladbacher_jahre( dct_gladbacher()['albert-bruells'] ) ), array( array( 'Klaus Dondorf', array( 1955, 1956 ) ), array( 'Fritz Pliska', array( 1957, 1958, 1959 ) ), array( 'Bernd Oles', array( 1960, 1961 ) ) ) );
$pruefe( 'Seit 1904: 39 Plätze, der Reihe nach, keiner doppelt', array( count( dct_urzeit() ), array_column( dct_urzeit(), 0 ) === array_unique( array_column( dct_urzeit(), 0 ) ), min( array_column( dct_urzeit(), 0 ) ), max( array_column( dct_urzeit(), 0 ) ) ), array( 39, true, 1904, 1948 ) );
$t_sf = dct_saisonfotos();
$t_sv = dct_saisonfoto_vorrat(); // Ohne das Foto-Plugin sind es nur wenige, dann kommt eins zwangsläufig öfter.
$pruefe( 'Saisonfotos: keins doppelt, keins zeigt den leeren Bökelberg vor dem Abriss in einer Spielzeit davor', array( count( $t_sv ) > 300 ? array_diff_assoc( $t_sf, array_unique( $t_sf ) ) : array(), array_filter( $t_sf, fn( $k, $j ) => $j < 2003 && 'boekelberg' === $t_sv[ $k ]['wo'] && $t_sv[ $k ]['tag'] > 20040522, ARRAY_FILTER_USE_BOTH ) ), array( array(), array() ) );
$t_hw = dct_hauptwege();
$pruefe( 'Menü: Aktuelles und Archiv getrennt, jede Adresse nur einmal, das Archiv steht in beiden Menüs', array( array_intersect( array_column( $t_hw['aktuell'], 0 ), array_column( $t_hw['archiv'], 0 ) ), ! dct_stoebern_seite() || str_contains( dct_menue_breit(), esc_url( get_permalink( dct_stoebern_seite() ) ) ), ! dct_stoebern_seite() || str_contains( dct_menue_schmal(), esc_url( get_permalink( dct_stoebern_seite() ) ) ), substr_count( dct_menue_breit(), 'ist-neben' ) < 2 ), array( array(), true, true, true ) );
$t_ha = dct_archiv_auftakt();
$pruefe( 'Archiv: Auftakt mit Zahlen, die Wand ist leer oder hat zwei Große und 56 Gesichter', ! dct_stoebern_seite() || array( str_contains( $t_ha, 'halle__zahlen' ), in_array( substr_count( $t_ha, 'tabindex="-1"' ), array( 0, 56 ), true ), ! str_contains( $t_ha, 'halle__wand' ) || 2 === substr_count( explode( '</ul>', explode( 'halle__wand', $t_ha )[1] )[0], '<li>' ) ) === array( true, true, true ), true );
$t_h = dct_heim_spiele();
$pruefe( 'Zu Hause: jedes Heimspiel in der Liga hat einen Platz, 628 Bundesligaspiele am Bökelberg, drei woanders', array( count( $t_h ) === count( array_filter( dct_alle_spiele(), fn( $s ) => $s['heim'] ) ), count( array_filter( dct_heim_spiele( 'berg' ), fn( $s ) => 1 === $s['liga'] ) ), array_map( fn( $s ) => $s['gegner'] . ' ' . $s['tore'] . ':' . $s['gegen'], dct_heim_spiele( 'fern' ) ) ), array( true, 628, array( 'Düsseldorf 3:2', 'Schalke 2:1', 'Dortmund 12:0' ) ) );
$t_r = dct_heim_reihen( false ) + dct_heim_reihen( true );
$pruefe( 'Zu Hause: 17 Plätze je Reihe, 1991/92 sind es 19', array_diff( array_map( 'count', array_filter( $t_r, fn( $j ) => $j < (int) ( dct_saison()['jahr'] ?? 9999 ) && $j < 2026, ARRAY_FILTER_USE_KEY ) ), array( 17 ) ), array( 1991 => 19 ) );
$t_l = dct_heim_serie();
$pruefe( 'Zu Hause: 29 Spiele ohne Niederlage, dann kam Düsseldorf', count( $t_l[0] ) > 29 || array( count( $t_l[0] ), wp_date( 'Ymd', $t_l[0][0]['datum'] ), $t_l[1]['gegner'], $t_l[1]['gegen'] ) === array( 29, '19830312', 'Düsseldorf', 2 ), true );
$t_z = dct_heim_zuschauer();
$pruefe( 'Zu Hause: Zuschauer für alle Saisons seit 1965, keine über dem, was hineinpasst, nur 2020/21 unter 10.000', array( count( $t_z ) > 60, array_filter( $t_z, fn( $n, $j ) => $n > ( $j < 2004 ? 34500 : 54067 ) || $n < 10000, ARRAY_FILTER_USE_BOTH ) ), array( true, array( 2020 => 628 ) ) );
$pruefe( 'Zu Hause: Teilen-Bild da, jede Karte zeigt auf ein anderes Spiel', array( (bool) dct_tb_zu_hause(), count( array_unique( array_map( fn( $k ) => $k[1]['tag'], dct_heim_karten() ) ) ) ), array( true, 6 ) );
$t_bank = dct_bank_alle();
$t_je   = array_map( 'dct_bank', $t_bank );
$pruefe( 'Trainerseiten: 27 oder mehr, jede Adresse ohne Umlaut, Ziege und Lichte haben keine', array( count( $t_bank ) > 26, array_filter( array_keys( $t_bank ), fn( $k ) => ! preg_match( '/^[a-z-]+$/', $k ) ), isset( $t_bank['christian-ziege'] ) || isset( $t_bank['jan-moritz-lichte'] ), isset( $t_bank['gerd-vom-bruch'], $t_bank['adi-huetter'] ) ), array( true, array(), false, true ) );
$pruefe( 'Trainerseiten: Suchtitel bis 62 Zeichen, Beschreibung mit 120 bis 155, die 2. Liga steht dabei', array( array_filter( $t_bank, fn( $b ) => mb_strlen( $b['name'] . ' als Gladbach-Trainer: Bilanz und Ergebnisse' ) > 62 ), array_filter( array_map( 'dct_bank_beschreibung', $t_bank ), fn( $t ) => mb_strlen( $t ) < 120 || mb_strlen( $t ) > 155 ), dct_bank_beschreibung( $t_bank['jos-luhukay'] ) ), array( array(), array(), 'Jos Luhukay als Trainer von Borussia Mönchengladbach: 56 Ligaspiele, davon 34 in der 2. Liga, 21 Siege, 0,59 Punkte je Bundesligaspiel. Alle Ergebnisse.' ) );
$pruefe( 'Trainerseiten: Bilanz, Saisons und Treppe passen zusammen', array_keys( array_filter( $t_je, function ( $d ) {
	$je = array();
	foreach ( $d['spiele'] as $s ) {
		$je[ $s['zeit'] ] = $s['stand'];
	}
	return array_sum( $d['bilanz'] ) !== count( $d['spiele'] ) || array_sum( $je ) !== $d['bilanz'][0] - $d['bilanz'][2] || array_sum( array_column( dct_bank_saisons( $d ), 'spiele' ) ) !== count( $d['spiele'] );
} ) ), array() );
$pruefe( 'Trainerseiten: So viele Tore wie in den Spielen, dazu das eine aus dem Spiel mit dem Pfostenbruch und zwei in der Relegation 2011', array_filter( array_map( function ( $b, $d ) use ( $t_alt, $t_jetzt ) {
	$spiele = array_filter( array_merge( $d['spiele'], dct_bank_pokal( $b ) ), fn( $s ) => $s['saison'] < $t_jetzt );
	return count( array_filter( $t_alt, fn( $t ) => dct_bank_seins( $b, $t['zeit'] ) ) ) - array_sum( array_column( $spiele, 'tore' ) );
}, $t_bank, $t_je ) ), array( 0 => 1, array_search( 'lucien-favre', array_keys( $t_bank ), true ) => 2 ) );
$t_w = $t_je['hennes-weisweiler'];
$pruefe( 'Trainerseiten: Weisweiler mit vier Titeljahren, 11:0 und 0:7', array( $t_w['bilanz'], $t_w['oben'], array_keys( $t_w['titel'] ), $t_w['hoch']['tore'] . ':' . $t_w['hoch']['gegen'], $t_w['tief']['tore'] . ':' . $t_w['tief']['gegen'], array_slice( $t_w['torschuetzen'], 0, 2 ) ), array( array( 169, 85, 86 ), 83, array( 1970, 1971, 1973, 1975 ), '11:0', '0:7', array( 'Heynckes' => 201, 'Laumen' => 112 ) ) );
$t_sp = fn( $kurz ) => array_column( dct_bank_fakten( $t_bank[ $kurz ], $t_je[ $kurz ] ), 1, 0 );
$pruefe( 'Trainerseiten: Fakten zu Favre und Meyer', array( $t_sp( 'lucien-favre' )['Übernommen'], $t_sp( 'lucien-favre' )['Relegation'], $t_sp( 'hans-meyer' )['Abgegeben 2009'], str_replace( "\u{a0}", ' ', dct_bank_verlauf( $t_bank['hans-meyer'], $t_je['hans-meyer'] ) ) ), array( "Auf Platz\u{a0}18 nach 22 Spielen", '2011: 1:0 gegen Bochum und 1:1 bei Bochum', "Auf Platz\u{a0}15 am Ende der Saison 2008/09", 'Im Juli 2001 hatte Gladbach unter Meyer 21 Siege mehr als Niederlagen, am Ende seiner ersten Zeit noch zehn. Beim zweiten Mal hatte Gladbach am Ende sechs Niederlagen mehr als Siege.' ) );
$t_tr = dct_bank_treppen();
$t_fakt = fn( $wer ) => str_replace( "\u{a0}", ' ', implode( ' ', array_column( dct_bank_fakten( $t_bank[ $wer ], dct_bank( $t_bank[ $wer ] ) ), 1 ) ) );
$pruefe( 'Trainerseiten: gleich hohe Niederlagen, 2. Liga neben dem Schnitt, Weisweiler seit April 1964', array( str_contains( $t_fakt( 'adi-huetter' ), '0:6 gegen Freiburg, 5. Dezember 2021, und bei Dortmund, 20. Februar 2022' ), str_contains( dct_bank_satz( $t_bank['jos-luhukay'], dct_bank( $t_bank['jos-luhukay'] ) ), '34 davon in der 2. Liga, sie zählen nicht zum Schnitt.' ), str_contains( $t_fakt( 'hennes-weisweiler' ), 'Im April 1964, ein Jahr vor dem Aufstieg' ), dct_bank_vor_65( $t_bank['udo-lattek'] ) ), array( true, true, true, false ) );
$t_rest = fn( $jahr ) => preg_match( '#saisontore__rest">([^<]*)#', str_replace( array( "\u{a0}", "\u{2060}" ), array( ' ', '' ), dct_saisontore_html( dct_spielzeit( $jahr ) ) ), $m ) ? $m[1] : '';
$pruefe( 'Saisonseite: Tore aus Liga und Pokal stehen getrennt', array( $t_rest( 2011 ), str_contains( $t_rest( 1985 ), 'Je zwei Tore schossen Borowka und Herbst (eins im Europapokal).' ) ), array( 'Je ein Ligator schossen Bobadilla, Jantschke und Nordtveit. Stranzl und Wendt trafen je einmal im DFB-Pokal.', true ) );
$pruefe( 'Überraschungen: Das am grünen Tisch verlorene 0:2 gegen Bremen steht nicht in der Liste', array_filter( dct_chancen_liste( 'n', 40 ), fn( $s ) => '19710403' === wp_date( 'Ymd', $s['datum'] ) ), array() );
$pruefe( 'Alle Trainer: Jede Linie endet, wo Siege minus Niederlagen liegen, seit 1987 kam Favre am höchsten', array( array_filter( $t_tr['liste'], fn( $t ) => $t['ende'] !== $t['bilanz'][0] - $t['bilanz'][2] || $t['n'] !== array_sum( $t['bilanz'] ) ), $t_tr['wahl']['nach'], $t_tr['wahl']['hoch'], array_column( $t_tr['lang'], 'nach' ) ), array( array(), 'Favre', 31, array( 'Krauss', 'Meyer', 'Favre' ) ) );
// So jung waren die Fohlen: Das Alter am Spieltag, von Hand nachgerechnet, und jede Summe aufs Tor genau.
$f_jung = array_filter( dct_fohlen(), fn( $s ) => $s['tore'][0][1] < '2026-07-01' );
uasort( $f_jung, fn( $a, $b ) => $a['tore'][0][2] <=> $b['tore'][0][2] );
$pruefe( 'Jüngste Torschützen: Mohya, Villa, Rahn, Bonhof auf den Tag genau, der Älteste ist Neuville', array( array_map( fn( $s ) => dct_fohlen_alter( $s['e']['g'], $s['tore'][0][1] ), array_slice( $f_jung, 0, 4 ) ), array_key_first( dct_fohlen_rang( 1, true ) ) ), array( array( 'wael-mohya' => '17 Jahre und 65 Tage', 'marco-villa' => '18 Jahre und 50 Tage', 'uwe-rahn' => '18 Jahre und 101 Tage', 'rainer-bonhof' => '18 Jahre und 139 Tage' ), 'oliver-neuville' ) );
$pruefe( 'Jüngste Torschützen: Am Geburtstag, einen Tag danach, im Schaltjahr', array( dct_fohlen_alter( '1980-05-10', '2000-05-10' ), dct_fohlen_alter( '1980-05-10', '2000-05-11', true ), dct_fohlen_alter( '2000-02-29', '2021-02-28' ) ), array( '20 Jahre', '20 Jahren und einem Tag', '20 Jahre und 365 Tage' ) );
$f_alle = count( array_filter( dct_tor_liste(), fn( $t ) => isset( dct_gladbacher_schuetzen()[ $t['wer'] ] ) ) );
$pruefe( 'Jüngste Torschützen: Jedes Tor steht einmal im Bild, einmal beim Lebensjahr, und 1980/81 bleibt die Saison der Teenager', array( array_sum( array_map( fn( $s ) => count( $s['tore'] ), dct_fohlen() ) ), array_sum( array_column( dct_fohlen_jahre(), 0 ) ), array_sum( array_column( dct_fohlen_saisons(), 0 ) ), dct_fohlen_saisons()[1980][0] ), array( $f_alle, $f_alle, array_sum( array_column( dct_fohlen(), 'jung' ) ), 17 ) );
$pruefe( 'Gladbacher: Wer in einer Saison traf, gehört dort zum Kader. Heynckes traf im Juli 1970 noch im Pokal der alten Saison', array_values( array_unique( array_filter( array_map( fn( $t ) => isset( dct_gladbacher_schuetzen()[ $t['wer'] ] ) && ! in_array( $t['saison'], dct_gladbacher()[ dct_gladbacher_schuetzen()[ $t['wer'] ] ]['j'], true ) ? $t['wer'] . ' ' . $t['saison'] : '', dct_tor_liste() ) ) ) ), array( 'Heynckes 1969' ) );
$pruefe( 'Gladbacher: Torschützen heißen auf dem Spielzettel wie auf ihrer Seite', array_values( array_filter( dct_gladbacher(), fn( $e ) => '' !== $e['wer'] && ! str_contains( $e['wer'], ',' ) && ! str_ends_with( mb_strtolower( $e['n'] ), mb_strtolower( $e['wer'] ) ) ) ), array() );
// Eine Schrift, die im Kopf vorgeladen wird und in style.css anders heißt, lädt der Browser doppelt.
$css = file_get_contents( get_template_directory() . '/style.css' );
preg_match_all( '#url\((fonts/[^?)]+\.woff2)\?v=\d+\)#', $css, $schrift );
ob_start();
do_action( 'wp_head' );
preg_match_all( '#rel="preload" href="[^"]*/(fonts/[^"]+)"#', ob_get_clean(), $vorab );
$pruefe( 'Schriften: Jede Datei ist da, vorgeladen wird genau die Adresse aus style.css', array( count( $schrift[1] ), array_filter( $schrift[1], fn( $d ) => ! is_readable( get_template_directory() . "/$d" ) ), count( $vorab[1] ), array_filter( $vorab[1], fn( $a ) => ! str_contains( $css, "url($a)" ) ) ), array( 8, array(), 2, array() ) );
// Klappt ein Kommentar nicht, steht der Grund auf einer eigenen Seite und der Text noch im Formular. Das Häkchen fürs Merken setzt nur der Leser.
$t_offen = get_posts( array( 'numberposts' => 1, 'post_status' => 'publish', 'comment_status' => 'open' ) );
if ( $t_offen ) {
	$t_fehler = function ( $stand, $dazu = array() ) use ( $t_offen ) {
		$_POST = wp_slash( array( 'comment_post_ID' => (string) $t_offen[0]->ID, 'comment' => 'Eins </textarea><b>zwei</b> & „drei“', 'author' => 'Käthe "K" Test', 'email' => 'falsch' ) + $dazu );
		ob_start();
		dct_kommentar_fehler( '<p><strong>Fehler:</strong> Bitte gib eine gültige E-Mail-Adresse ein.</p>', '', array( 'response' => $stand, 'exit' => false ) );
		return ob_get_clean();
	};
	$t_seite = $t_fehler( 200 );
	$pruefe( 'Kommentarfehler: Grund ohne „Fehler:“, Text und Name wieder im Formular, kein Häkchen', array( str_contains( $t_seite, '<p class="auftakt__vor">Bitte gib eine' ), str_contains( $t_seite, 'Eins &lt;/textarea&gt;&lt;b&gt;zwei&lt;/b&gt; &amp; „drei“</textarea>' ), str_contains( $t_seite, 'value="Käthe &quot;K&quot; Test"' ), (bool) preg_match( '/cookies-consent"[^>]*checked/', $t_seite ) ), array( true, true, true, false ) );
	$pruefe( 'Kommentarfehler: Mit eigenem Häkchen bleibt es gesetzt, beim doppelten Kommentar gibt es kein Formular', array( (bool) preg_match( '/cookies-consent"[^>]*checked/', $t_fehler( 200, array( 'wp-comment-cookies-consent' => 'yes' ) ) ), str_contains( $t_fehler( 409 ), '<textarea' ) ), array( true, false ) );
}
if ( dct_saison() ) {
	// In den Kästchen der Saisonleiste stehen Gladbachs Tore vorn, also muss die erste Zahl zum Buchstaben passen.
	preg_match_all( '#<b aria-hidden="true">([SUN])</b><small aria-hidden="true">(\d+):(\d+)</small>#', dct_saisonleiste( dct_saison() ), $t_k, PREG_SET_ORDER );
	$pruefe( 'Saisonleiste: Ergebnis aus Gladbachs Sicht', array( count( $t_k ) > 0, array_values( array_filter( $t_k, fn( $k ) => 'NUS'[ ( (int) $k[2] <=> (int) $k[3] ) + 1 ] !== $k[1] ) ) ), array( true, array() ) );
}
if ( dct_monatstore() ) {
	// Wer kein freies Porträt hat, bekommt wie überall eine Kachel mit dem Anfangsbuchstaben.
	$pruefe( 'Tore des Monats: jedes Tor des Jahres mit Bild oder Kachel', array_values( array_filter( dct_monatstore(), fn( $t ) => $t['jahr'] && ! str_contains( dct_monatstor_gross( $t ), 'class="gesicht' ) ) ), array() );
}
echo $fehler ? "$fehler Fehler\n" : "Alles richtig\n";
exit( $fehler ? 1 : 0 );
