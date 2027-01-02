<?php
/**
 * Seite „Titelrennen“: acht Saisons, in denen Gladbach bis zuletzt um die Meisterschaft spielte, Spiel für Spiel.
 * Die Ergebnisse aller Vereine stehen in daten/titelrennen.json, gebaut von werkzeuge/titelrennen.py.
 * js/titelrennen.js rechnet genauso. Wer hier etwas ändert, ändert es dort mit.
 */
defined( 'ABSPATH' ) || exit;

/** Mit diesem Rennen geht die Seite auf, am Ende der Saison. */
const DCT_RENNEN_START = 1976;
/** So viele Mannschaften laufen mit. */
const DCT_RENNEN_BAHNEN = 6;
const DCT_RENNEN_AB     = 'abcdefghijklmnopqr';

/** Jahr => vereine (Gladbach zuerst), tage und spiele, je Spiel von Gladbach ein Schritt. */
function dct_rennen() {
	static $jahre = null;
	$jahre ??= (array) ( wp_json_file_decode( get_template_directory() . '/daten/titelrennen.json', array( 'associative' => true ) )['jahre'] ?? array() );
	return $jahre;
}

/** Die Tabelle nach Gladbachs $n-tem Spiel: name, sp, tore, gegen, p. Bei gleichen Punkten zählt die Tordifferenz, dann die Tore. */
function dct_rennen_tabelle( $jahr, $n, $sieg = 2 ) {
	$r = dct_rennen()[ $jahr ];
	$t = array_map( fn( $name ) => array( 'name' => $name, 'sp' => 0, 'tore' => 0, 'gegen' => 0, 'p' => 0 ), $r['vereine'] );
	foreach ( str_split( implode( '', array_slice( $r['spiele'], 0, $n ) ), 4 ) as $s ) {
		$a = (int) strpos( DCT_RENNEN_AB, $s[0] );
		$b = (int) strpos( DCT_RENNEN_AB, $s[1] );
		$x = (int) hexdec( $s[2] );
		$y = (int) hexdec( $s[3] );
		foreach ( array( array( $a, $x, $y ), array( $b, $y, $x ) ) as list( $i, $tore, $gegen ) ) {
			++$t[ $i ]['sp'];
			$t[ $i ]['tore']  += $tore;
			$t[ $i ]['gegen'] += $gegen;
			$t[ $i ]['p']     += $tore > $gegen ? $sieg : (int) ( $tore === $gegen );
		}
	}
	usort( $t, fn( $a, $b ) => $b['p'] <=> $a['p'] ?: $b['tore'] - $b['gegen'] <=> $a['tore'] - $a['gegen'] ?: $b['tore'] <=> $a['tore'] );
	return $t;
}

/**
 * Wie Gladbach dasteht: Platz, Punkte Vorsprung (oder mit Minus Rückstand) und auf wen. Wer oben ist, misst sich am Zweiten, sonst am Ersten.
 */
function dct_rennen_lage( $tabelle ) {
	$ich   = (int) array_search( 'Gladbach', array_column( $tabelle, 'name' ), true );
	$wer   = $tabelle[ $ich ? 0 : 1 ];
	return array( 'platz' => $ich + 1, 'vor' => $tabelle[ $ich ]['p'] - $wer['p'], 'ich' => $tabelle[ $ich ], 'wer' => $wer );
}

/** Die Lage nach jedem der 34 Spiele. */
function dct_rennen_verlauf( $jahr, $sieg = 2 ) {
	static $fertig = array();
	return $fertig[ "$jahr-$sieg" ] ??= array_map( fn( $n ) => dct_rennen_lage( dct_rennen_tabelle( $jahr, $n, $sieg ) ), range( 1, count( dct_rennen()[ $jahr ]['tage'] ) ) );
}

/** Wie weit der Kasten für die Abstände nach oben und unten reichen muss, damit alle acht Rennen hineinpassen. */
function dct_rennen_rahmen( $sieg = 2 ) {
	$alle = array_merge( ...array_map( fn( $j ) => array_column( dct_rennen_verlauf( $j, $sieg ), 'vor' ), array_keys( dct_rennen() ) ) );
	return array( max( $alle ), -min( $alle ) );
}

/** Die Mannschaften, die auf der Bahn zu sehen sind. Fehlt Gladbach unter den ersten, steht es in der letzten Zeile. */
function dct_rennen_bahnen( $tabelle ) {
	$oben = array_slice( $tabelle, 0, DCT_RENNEN_BAHNEN, true );
	if ( ! in_array( 'Gladbach', array_column( $oben, 'name' ), true ) ) {
		array_pop( $oben );
		$oben += array_filter( $tabelle, fn( $t ) => 'Gladbach' === $t['name'] );
	}
	return $oben;
}

/** So viele Punkte ist die Bahn lang: der größte Rückstand, den in dieser Saison jemand auf der Bahn hat. */
function dct_rennen_weite( $jahr, $sieg = 2 ) {
	$weit = 0;
	foreach ( array_keys( dct_rennen()[ $jahr ]['tage'] ) as $i ) {
		$t    = dct_rennen_tabelle( $jahr, $i + 1, $sieg );
		$weit = max( $weit, $t[0]['p'] - min( array_column( dct_rennen_bahnen( $t ), 'p' ) ) );
	}
	return $weit;
}

/** „drei Punkte vor Köln“, „punktgleich mit dem HSV“, „ein Punkt hinter Bayern“ */
function dct_rennen_abstand( $l ) {
	$wer = ( 'HSV' === $l['wer']['name'] ? 'dem ' : '' ) . $l['wer']['name'];
	$n   = abs( $l['vor'] );
	return $n ? ( 1 === $n ? 'ein Punkt' : dct_zahlwort( $n ) . ' Punkte' ) . ( $l['vor'] > 0 ? ' vor ' : ' hinter ' ) . $wer : 'punktgleich mit ' . $wer;
}

/** „Meister“ groß und darunter „ein Punkt vor Schalke“, unterwegs „Siebzehnter“ und „zwei Punkte hinter Bayern“ */
function dct_rennen_titel( $l, $ende ) {
	return esc_html( $ende && 1 === $l['platz'] ? 'Meister' : dct_platz_wort( $l['platz'] ) ) . '<span class="screen-reader-text">,</span> <span class="rennen__um">' . esc_html( dct_rennen_abstand( $l ) ) . '</span>';
}

/** Was man zum Abstand noch wissen muss: wer schon öfter gespielt hat und bei gleichen Punkten die Tordifferenz. */
function dct_rennen_dazu( $l ) {
	$name = 'HSV' === $l['wer']['name'] ? 'Der HSV' : $l['wer']['name'];
	$mehr = $l['wer']['sp'] - $l['ich']['sp'];
	$diff = fn( $t ) => dct_rennen_zahl( $t['tore'] - $t['gegen'] );
	return trim( ( $l['vor'] ? '' : 'Tordifferenz ' . $diff( $l['ich'] ) . ' zu ' . $diff( $l['wer'] ) . '. ' )
		. ( $mehr ? $name . ' hat ' . ( 1 === abs( $mehr ) ? 'ein Spiel' : dct_zahlwort( abs( $mehr ) ) . ' Spiele' ) . ( $mehr > 0 ? ' mehr.' : ' weniger.' ) : '' ) );
}

/** „+5“, „−2“ mit echtem Minus, „0“ */
function dct_rennen_zahl( $n ) {
	return ( $n > 0 ? '+' : ( $n < 0 ? "\u{2212}" : '' ) ) . abs( $n );
}

/** Gladbachs $n-tes Spiel: Gegner, zu Hause oder nicht, Tore. */
function dct_rennen_spiel( $jahr, $n ) {
	$r = dct_rennen()[ $jahr ];
	foreach ( str_split( $r['spiele'][ $n - 1 ], 4 ) as $s ) {
		if ( 'a' === $s[0] || 'a' === $s[1] ) {
			$heim = 'a' === $s[0];
			return array(
				'zeit'   => strtotime( $r['tage'][ $n - 1 ] . ' 12:00 UTC' ),
				'heim'   => $heim,
				'gegner' => $r['vereine'][ (int) strpos( DCT_RENNEN_AB, $s[ $heim ? 1 : 0 ] ) ],
				'tore'   => (int) hexdec( $s[ $heim ? 2 : 3 ] ),
				'gegen'  => (int) hexdec( $s[ $heim ? 3 : 2 ] ),
			);
		}
	}
	return null;
}

/** „21. Mai 1977: 2:2 bei Bayern“, das Ergebnis führt zum Spiel. */
function dct_rennen_spielzeile( $jahr, $n ) {
	$s   = dct_rennen_spiel( $jahr, $n );
	$url = dct_zettel_am( $s['zeit'] );
	$wie = esc_html( $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) );
	return esc_html( wp_date( 'j. F Y', $s['zeit'] ) ) . ': ' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $wie . '</a>' : $wie );
}

/** „Meister“, „Zweiter“ oder „Dritter“, so endete die Saison. */
function dct_rennen_ende( $jahr ) {
	$l = dct_rennen_verlauf( $jahr );
	$l = end( $l );
	return 1 === $l['platz'] ? 'Meister' : dct_platz_wort( $l['platz'] );
}

/** Die Bahn: eine Zeile je Mannschaft, der Läufer steht so weit links, wie er Punkte zurückliegt. Die Zahl steht auf der Seite, auf der mehr Platz ist. */
function dct_rennen_bahn( $jahr, $n, $sieg = 2 ) {
	$t    = dct_rennen_tabelle( $jahr, $n, $sieg );
	$weit = max( 1, dct_rennen_weite( $jahr, $sieg ) );
	$html = '';
	foreach ( dct_rennen_bahnen( $t ) as $i => $z ) {
		$fern  = $t[0]['p'] - $z['p'];
		$html .= '<li' . ( 'Gladbach' === $z['name'] ? ' class="ist-gladbach"' : '' ) . ' style="--r:' . round( $fern / $weit, 4 ) . '"><span class="rennen__platz">' . ( $i + 1 ) . '</span><b>' . esc_html( $z['name'] ) . '</b><span class="rennen__punkte">' . $z['p'] . '<span class="screen-reader-text"> ' . ( 1 === $z['p'] ? 'Punkt' : 'Punkte' ) . '</span></span><span class="rennen__spur" aria-hidden="true"><i' . ( $fern > $weit / 2 ? ' class="ist-weit"' : '' ) . '>' . ( $fern ? '<em>' . dct_rennen_zahl( -$fern ) . '</em>' : '' ) . '</i></span></li>';
	}
	return '<ol class="rennen__bahn" style="--weit:' . $weit . ';--takt:' . ( $weit > 12 ? 5 : 1 ) . '">' . $html . '</ol>';
}

/** Der Abstand nach jedem Spiel als Säulen: nach oben Vorsprung, nach unten Rückstand. Ohne $rahmen gerade so hoch wie nötig, dann stehen die größten Werte dabei. */
function dct_rennen_kurve( $jahr, $sieg = 2, $rahmen = null ) {
	$vor   = array_column( dct_rennen_verlauf( $jahr, $sieg ), 'vor' );
	$hoch  = max( $vor );
	$tief  = min( $vor );
	$mit   = null === $rahmen;
	$oben  = $mit ? max( 0, $hoch ) : $rahmen[0];
	$unten = $mit ? max( 0, -$tief ) : $rahmen[1];
	$wo    = $mit ? array_filter( array( (int) array_search( $hoch, $vor, true ) => $hoch, (int) array_search( $tief, $vor, true ) => $tief ) ) : array();
	$html  = '';
	foreach ( $vor as $i => $v ) {
		$html .= '<i class="' . ( $v ? ( $v > 0 ? 'ist-vorn' : 'ist-hinten' ) : 'ist-gleich' ) . '" style="--v:' . abs( $v ) . '">' . ( isset( $wo[ $i ] ) ? '<b>' . dct_rennen_zahl( $v ) . '</b>' : '' ) . '</i>';
	}
	return '<div class="rennen__kurve" style="--o:' . $oben . ';--u:' . $unten . '" aria-hidden="true">' . $html . '</div>';
}

/** Die Zeitleiste unter den Säulen: erster und letzter Spieltag, dazwischen das neue Jahr. */
function dct_rennen_leiste( $jahr ) {
	$tage = dct_rennen()[ $jahr ]['tage'];
	$neu  = count( array_filter( $tage, fn( $t ) => (int) $t === $jahr ) );
	$tag  = fn( $t ) => wp_date( '08' === substr( $t, 5, 2 ) ? 'j. \A\u\g.' : 'j. F', strtotime( $t . ' 12:00 UTC' ) );
	return '<p class="rennen__zeit" style="--neu:' . round( $neu / count( $tage ), 4 ) . '" aria-hidden="true"><span>' . esc_html( $tag( $tage[0] ) ) . '</span><span>' . ( $jahr + 1 ) . '</span><span>' . esc_html( $tag( end( $tage ) ) ) . '</span></p>';
}

/** Dasselbe in Worten für alle, die die Säulen nicht sehen. */
function dct_rennen_worte( $jahr ) {
	$l    = dct_rennen_verlauf( $jahr );
	$vor  = array_column( $l, 'vor' );
	$oben = count( array_filter( $l, fn( $z ) => 1 === $z['platz'] ) );
	$wann = fn( $w ) => wp_date( 'j. F Y', dct_rennen_spiel( $jahr, 1 + (int) array_search( $w, $vor, true ) )['zeit'] );
	return ( $oben ? 'Erster nach ' . $oben . ' von ' . count( $l ) . ' Spieltagen.' : 'Nach keinem Spieltag Erster.' ) . ( max( $vor ) > 0 ? ' Größter Vorsprung: ' . dct_menge( max( $vor ), 'Punkt', 'Punkte' ) . ' am ' . $wann( max( $vor ) ) . '.' : '' ) . ( min( $vor ) < 0 ? ' Größter Rückstand: ' . dct_menge( -min( $vor ), 'Punkt', 'Punkte' ) . ' am ' . $wann( min( $vor ) ) . '.' : '' );
}

/** Jahr => Überschrift, Absätze, Foto, Ausschnitt. Die festen Zahlen darin prüft test/theme.php. */
function dct_rennen_geschichten() {
	return array(
		1969 => array(
			'Sieben Punkte vorn, dann dreimal 0:1',
			array(
				'Die Saison begann mit einem 0:2 auf Schalke und Platz 17. Nach den ersten 13 Spielen hatten schon sechs verschiedene Mannschaften oben gestanden. Dann schoss Ulrik le Fevre am 29. November 1969 in Köln zwei Minuten vor Schluss das 1:0, und von da an blieb Gladbach bis zum Ende Erster.',
				'Nach dem 2:0 gegen Köln am 11. April 1970 waren es sieben Punkte Vorsprung. Innerhalb einer Woche ging es danach dreimal 0:1 aus, in München, Hannover und Essen. Gegen den HSV stand es am 30. April 1970 nach 47 Minuten 4:0 und am Ende nur 4:3. Es reichte trotzdem, ein Spiel vor Schluss war die erste Meisterschaft sicher.',
			),
			'hennes-weisweiler-1970',
			'50% 20%',
		),
		1970 => array(
			'Punktgleich in den letzten Tag',
			array(
				'So eng blieb es in keinem anderen Jahr. 15-mal lag Gladbach nach einem Spieltag mit dem schärfsten Rivalen punktgleich. Am 3. April 1971 brach gegen Bremen beim Stand von 1:1 ein Torpfosten, und aus dem Spiel wurde am grünen Tisch ein 0:2.',
				'Vor dem letzten Tag hatten Gladbach und Bayern je 48 Punkte, Bayern lag wegen eines einzigen Tores vorn. Am 5. Juni 1971 gewann Gladbach 4:1 in Frankfurt, und Bayern verlor 0:2 in Duisburg. Damit verteidigte zum ersten Mal ein Bundesligist seinen Titel.',
			),
			'boekelberg-eicken-1973',
			'50% 60%',
		),
		1973 => array(
			'93 Tore und trotzdem Zweiter',
			array(
				'Bis Ende Oktober stand Gladbach meistens oben, danach kein einziges Mal mehr. Am 8. Dezember 1973 fielen in München in den ersten 23 Minuten fünf Tore, am Ende hatte Bayern 4:3 gewonnen.',
				'Vor dem vorletzten Spiel fehlte noch ein Punkt. Am 11. Mai 1974 gab es ein 0:1 in Düsseldorf, und Bayern war Meister. Am letzten Spieltag, dem 18. Mai 1974, kam der neue Meister nach Gladbach. Am Abend vorher hatte er in Brüssel auch den Europapokal gewonnen. Gladbach schlug ihn 5:0.',
			),
			'rainer-bonhof-1974',
			'50% 30%',
		),
		1974 => array(
			'Im Oktober noch Zehnter',
			array(
				'Am 18. Oktober 1974 traf Allan Simonsen in Offenbach dreimal. Gladbach führte 3:2, verlor 3:4 und stand nach zehn Spielen auf Platz 10. In den 24 Ligaspielen danach gab es nur noch eine Niederlage, am 19. April 1975 bei Hertha.',
				'Am 21. Mai 1975 gewann die Mannschaft in Enschede den UEFA-Cup, und 17 Tage später war sie auch Meister. Gegen Braunschweig stand es am 7. Juni 1975 lange 0:0. Dann traf Henning Jensen in der 88. Minute und in der 90. gleich noch einmal.',
			),
			'enschede1975-pokal',
			'50% 12%',
		),
		1975 => array(
			'Ab dem zwölften Spiel immer oben',
			array(
				'Hennes Weisweiler war zum FC Barcelona gegangen. Für ihn kam Udo Lattek, der bis Januar 1975 noch Bayern trainiert hatte. Ab dem 31. Oktober 1975 stand Gladbach nach jedem Spieltag oben, insgesamt 27-mal. Mehr waren es in keiner anderen Saison.',
				'Im Februar hatte Gladbach sieben Punkte mehr als der HSV und schon ein Spiel mehr. Ende März war davon ein einziger Punkt übrig. Am 4. Juni 1976 glich Allan Simonsen in Offenbach in der 81. Minute zum 1:1 aus. Damit war der vierte Titel sicher.',
			),
			'udo-lattek-1973',
			'50% 25%',
		),
		1976 => array(
			'Fünf Punkte verspielt und trotzdem Meister',
			array(
				'Ende Januar hatte Gladbach fünf Punkte Vorsprung. Aus den nächsten vier Ligaspielen kam ein einziger Punkt, und am 12. März 1977 lag Braunschweig zwei Punkte vorn.',
				'Am letzten Spieltag, dem 21. Mai 1977, brauchte Gladbach in München noch einen Punkt. Jupp Heynckes und Uli Stielike trafen in den ersten 22 Minuten, Gerd Müller verkürzte noch vor der Pause. In der 90. Minute traf Hans-Jürgen Wittkamp ins eigene Tor, und es stand 2:2. Noch ein Tor für Bayern, und Schalke wäre Meister gewesen.',
			),
			'ajax1976-kopfball',
			'60% 40%',
		),
		1977 => array(
			'Drei Tore haben gefehlt',
			array(
				'In dieser Saison war Gladbach nach keinem einzigen Spieltag Erster. Am 14. Januar 1978 lag Köln sechs Punkte vorn. Danach verlor Gladbach kein Ligaspiel mehr und holte alles auf, nur die Tordifferenz nicht. Vor dem letzten Tag war Köln um zehn Tore besser.',
				'Am 29. April 1978 gewann Gladbach 12:0 gegen Dortmund. Gespielt wurde in Düsseldorf, weil der Bökelberg umgebaut wurde, und Jupp Heynckes traf fünfmal. Köln gewann zur selben Zeit 5:0 bei St. Pauli. Am Ende waren es noch drei Tore.',
			),
			'rheinstadion-1977',
			'50% 50%',
		),
		1983 => array(
			'Drei Mannschaften mit 48 Punkten',
			array(
				'Am letzten Spieltag, dem 26. Mai 1984, gewann Gladbach 3:0 gegen Bielefeld. Stuttgart verlor zu Hause 0:1 gegen den HSV, und damit hatten alle drei 48 Punkte. Meister wurde Stuttgart, weil es die beste Tordifferenz hatte. Gladbach war Dritter.',
				'Ein Punkt mehr hätte für den Titel gereicht. Drei Wochen vorher, am 5. Mai 1984, stand es in Dortmund bis zur 74. Minute 1:1, dann fielen noch drei Tore gegen Gladbach. Für Lothar Matthäus war es die letzte Saison hier, im Sommer ging er zu Bayern.',
			),
			'lothar-matthaeus-1982',
			'50% 30%',
		),
	);
}

/** Jede Saison, in der Gladbach nach einem Spieltag Erster der Bundesliga war: Jahr => die Plätze nach jedem Spieltag. Die laufende zählt mit. */
function dct_rennen_oben() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_spielzeit_jahre() as $jahr ) {
			$z = $jahr < 1965 ? null : dct_spielzeit( $jahr );
			if ( $z && 1 === $z['liga'] ) {
				$aus[ $jahr ] = $z['plaetze'];
			}
		}
		$d = dct_saison();
		if ( $d && ! isset( $aus[ $d['jahr'] ] ) && 1 === ( array_column( dct_profil_zeiten(), 'liga', 'jahr' )[ $d['jahr'] ] ?? 1 ) ) {
			$aus[ $d['jahr'] ] = dct_plaetze_jetzt();
		}
		$aus = array_filter( $aus, fn( $p ) => in_array( 1, $p, true ) );
	}
	return $aus;
}

/** Was js/titelrennen.js braucht: die Spiele, dazu die Kurznamen der Vereine für die Adressen der Spiele. */
function dct_rennen_daten() {
	$alle  = array_unique( array_merge( ...array_column( dct_rennen(), 'vereine' ) ) );
	$basis = dct_zettel_am( dct_rennen_spiel( DCT_RENNEN_START, 34 )['zeit'] );
	return array(
		'jahre' => dct_rennen(),
		'start' => DCT_RENNEN_START,
		'zeigt' => DCT_RENNEN_BAHNEN,
		'kurz'  => array_combine( $alle, array_map( 'dct_duell_kurz', $alle ) ),
		'basis' => preg_match( '#^(.+/)\d{4}-\d\d/[a-z0-9-]+/$#', $basis, $m ) ? $m[1] : '',
	);
}

/** Die Säulen von 1976/77 klein, fürs Archiv. */
function dct_rennen_silhouette() {
	$html = '';
	foreach ( array_column( dct_rennen_verlauf( DCT_RENNEN_START ), 'vor' ) as $i => $v ) {
		$html .= '<rect x="' . round( 5 + 6.8 * $i, 1 ) . '" y="' . ( $v > 0 ? 80 - 15 * $v : ( $v ? 80 : 78 ) ) . '" width="5.4" height="' . ( $v ? 15 * abs( $v ) : 4 ) . '"' . ( $v > 0 ? ' class="ist-auf"' : '' ) . '/>';
	}
	return '<svg class="frauen__klein" viewBox="0 0 240 120" aria-hidden="true" focusable="false">' . $html . '</svg>';
}
