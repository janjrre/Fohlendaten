<?php
// Prüft, was das Theme ausrechnet: Grenzen, frühere Spielzeiten, Spielstand. Aufruf: php test/theme.php <ordner der Testwebsite>
$_SERVER['HTTP_HOST'] = '127.0.0.1:8099';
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
$pruefe( 'Gladbach in 28 Spielzeiten', count( dct_gladbach_zeiten( 2026 ) ), 28 );
$pruefe( 'Gladbach 2014/15', array( end( dct_gladbach_zeiten( 2026 )[2014][0] ), dct_gladbach_zeiten( 2026 )[2014][1] ), array( 66, 3 ) );
$pruefe( 'Gegen Bayern seit 2008/09', count( array_filter( dct_duell_liste( 40 ), fn( $s ) => $s[2] > $s[3] ) ) . ' von ' . count( dct_duell_liste( 40 ) ), '10 von 36' );
$pruefe( 'Zahlwort', array( dct_zahlwort( 7, true ), dct_zahlwort( 12 ), dct_zahlwort( 13 ) ), array( 'Sieben', 'zwölf', '13' ) );

$tor   = fn( $a, $b, $m, $n, $e = false, $o = false ) => array( 'scoreTeam1' => $a, 'scoreTeam2' => $b, 'matchMinute' => $m, 'goalGetterName' => $n, 'isPenalty' => $e, 'isOwnGoal' => $o );
$spiel = array( 'heim' => false, 'gegner' => 'Nordstadt', 'pokal' => false );
$l     = dct_live_lesen( array( 'goals' => array( $tor( 1, 1, 93, '', false, true ), $tor( 1, 0, 12, 'Eins', true ) ), 'matchResults' => array(), 'matchIsFinished' => false ), $spiel );
$pruefe( 'Zwischenstand', array( $l['stand'], $l['fertig'], array_column( $l['tore'], 'wir' ), array_column( $l['tore'], 'minute' ), array_column( $l['tore'], 'name' ) ), array( array( 1, 1 ), false, array( false, true ), array( '12.', '90.+3' ), array( 'Eins (Elfmeter)', '(Eigentor)' ) ) );
$pruefe( 'Ohne gemeldetes Tor bleibt der Stand leer', dct_live_lesen( array( 'goals' => array() ), $spiel )['stand'], null );
$pruefe( 'Nur die Halbzeit ist noch kein Ergebnis', dct_live_lesen( array( 'goals' => array(), 'matchIsFinished' => true, 'matchResults' => array( array( 'resultTypeID' => 1, 'pointsTeam1' => 0, 'pointsTeam2' => 0 ) ) ), $spiel )['fertig'], false );
$e = dct_live_lesen( array( 'goals' => array(), 'matchIsFinished' => true, 'matchResults' => array( array( 'resultTypeID' => 2, 'pointsTeam1' => 0, 'pointsTeam2' => 0 ) ) ), $spiel );
$pruefe( 'Endstand 0:0', array( $e['stand'], $e['fertig'] ), array( array( 0, 0 ), true ) );
$pruefe( 'Namen werden sicher ausgegeben', str_contains( dct_live_html( $spiel, dct_live_lesen( array( 'goals' => array( $tor( 1, 0, 3, '<img src=x>A' ) ) ), $spiel ) ), '<img' ), false );
echo $fehler ? "$fehler Fehler\n" : "Alles richtig\n";
exit( $fehler ? 1 : 0 );
