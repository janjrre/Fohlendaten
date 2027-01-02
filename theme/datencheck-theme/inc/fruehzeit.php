<?php
/**
 * Seite „Die ersten 50 Jahre“: 23 ganze Tabellen von 1909 bis 1936 aus daten/fruehzeit.json, die Vergleiche mit den Nachbarn in der Stadt und die Endspiele gegen Köln.
 * Die Tabellen stammen aus dem Archiv von RSSSF und sind mit den Saisonartikeln der Wikipedia verglichen. Jede geht auf: gleich viele Siege wie Niederlagen, gleich viele Tore wie Gegentore.
 */
defined( 'ABSPATH' ) || exit;

/** Mit dieser Spielzeit geht die Seite auf: der Westdeutsche Meister. */
const DCT_FRUEH_START = 1919;

/** Die vier Abschnitte über den Türmen, je mit dem ersten Jahr. */
const DCT_FRUEH_ZEITEN = array(
	1909 => 'Kaiserzeit',
	1919 => 'Nach dem Krieg',
	1926 => 'Rheinbezirk',
	1933 => 'Gauliga',
);

/**
 * Zu jeder Spielzeit: Klasse, Gruppe, Überschrift, Sätze und die Spiele danach.
 * Ein Spiel: Tore, Gegentore, Gegner, was es war. 1922/23 und 1924/25 sind Halbzeitstände, weil eine Meisterschaft damals zwei Jahre dauerte.
 */
function dct_frueh_texte() {
	return array(
		1909 => array( 'A-Klasse', 'Nordrhein und Ruhr', 'Angekommen in der A-Klasse', 'Fünf Jahre vorher spielte der Verein noch in der dritten Klasse. A-Klasse klingt nach ganz oben, war aber nur die zweite: Darüber gab es seit diesem Jahr die Zehnerliga. Der Nachbar aus Rheydt war einen Punkt besser.' ),
		1910 => array( 'A-Klasse', 'Nordrhein und Berg, Gruppe West', 'Die Eintracht kommt und ist besser', 'Eintracht München-Gladbach war gerade erst aufgestiegen und wurde gleich Zweiter. Borussia schoss 48 Tore in 18 Spielen und landete auf Platz 4.' ),
		1911 => array(
			'A-Klasse',
			'Südrhein, Gruppe Nord',
			'Aus der zweiten Klasse ins Endspiel',
			'Eine Niederlage in 14 Spielen, 53:10 Tore. Danach gewann Borussia noch dreimal und stand als bester Zweitligist im Endspiel um die Westdeutsche Meisterschaft. Den Titel holte der Kölner BC. Aufgestiegen war Gladbach trotzdem, zum ersten Mal in die oberste Klasse.',
			array( array( 4, 2, 'Jugend Düren', 'Endspiel Südrhein' ), array( 5, 0, 'VfB Gießen', 'Halbfinale, 31. März 1912' ), array( 1, 0, 'Essener SV 1899', 'Finale der A-Klassen, 12. April 1912' ), array( 2, 4, 'Kölner BC 01', 'Endspiel um die Westdeutsche Meisterschaft, 23. April 1912' ) ),
		),
		1912 => array( 'Zehnerliga', '', 'Zum ersten Mal ganz oben', 'Platz 6 im ersten Jahr unter den besten Zehn des Westens. Drei Plätze davor stand der FC aus derselben Stadt. Der Kölner BC, der das Endspiel gegen Gladbach gewonnen hatte, wurde nur Achter.' ),
		1913 => array( 'Kreisliga', 'Nordrhein', 'Ein Punkt fehlt', 'Die Zehnerliga war schon wieder abgeschafft. So eng war keine andere Tabelle dieser Jahre: Zwischen dem Ersten und dem Siebten lagen drei Punkte, und Borussia fehlte einer. Im August begann der Krieg.' ),
		1915 => array( 'Kriegsmeisterschaft', 'Bezirk München-Gladbach', 'Gespielt wird, so gut es geht', 'Viele Spieler waren im Krieg. Nicht jeder Klub kam auf gleich viele Spiele: Krefeld hatte 13, Borussia 10, Viktoria Rheydt 8. Danach ruhte der Fußball bei Borussia bis Ende 1917.' ),
		1919 => array(
			'Kreisliga',
			'Westrhein',
			'Zweiter, und dann Westdeutscher Meister',
			'Nach dem Krieg tat sich Borussia mit dem Turnverein Germania zusammen und hieß VfTuR. In der Tabelle fehlte ein Punkt auf Düren. Die ersten vier spielten den Sieger aber noch einmal aus, und jetzt gewann Gladbach alles. Im Endspiel gegen den Kölner BC stand es nach 90 Minuten unentschieden. In der Verlängerung traf Paul Pohl mit einem Elfmeter.',
			array( array( 3, 1, 'Eintracht München-Gladbach', 'Halbfinale Westrhein' ), array( 2, 1, 'Jugend Düren', 'Endspiel Westrhein' ), array( 6, 2, 'Schwarz-Weiß Essen', 'Viertelfinale, 11. April 1920, nach Verlängerung' ), array( 1, 0, 'Hammer SpV', 'Halbfinale, 18. April 1920' ), array( 3, 1, 'Kölner BC 01', 'Endspiel um die Westdeutsche Meisterschaft, 25. April 1920, nach Verlängerung' ), array( 0, 7, 'SpVgg Fürth', 'Viertelfinale um die Deutsche Meisterschaft, 16. Mai 1920' ) ),
		),
		1920 => array( 'Kreisliga', 'Westrhein', 'Drei Klubs, gleich viele Punkte', 'Zuerst war der SC Erster, so hieß der alte FC jetzt. Später nahm der Verband ihm einen Sieg wieder ab, und drei Klubs hatten gleich viele Punkte. Sie sollten Platz 1 unter sich ausspielen. Die beiden aus Gladbach sahen darin nur noch Freundschaftsspiele, und Aachen gewann.' ),
		1921 => array( 'Rheingauliga', '', 'Wieder Borussia', 'Der VfTuR nannte sich wieder Borussia. In der neuen Liga ging es auch nach Köln und Bonn. Ganz vorn stand der Kölner BC, und Rheydt war einen Punkt besser als Gladbach.' ),
		1922 => array( 'Rheingauliga', 'Gruppe West', 'Halbzeit nach einem Jahr', 'Eine Meisterschaft dauerte jetzt zwei Jahre. Das hier ist der Stand nach der ersten Hälfte, nach zehn Spielen.' ),
		1923 => array( 'Rheingauliga', 'Gruppe West', 'Fünf Punkte hinter Rheydt', 'Die Runde lief zwei Jahre lang, hier steht das Endergebnis. Der Rheydter SV wurde Erster und danach Rheingaumeister. Der SC hatte genauso viele Punkte wie Borussia.' ),
		1924 => array( 'Rheingauliga', 'Gruppe West', 'Die meisten Tore, nur Platz 5', 'Wieder eine Runde über zwei Jahre, wieder der Stand zur Halbzeit. Keiner schoss so viele Tore wie Borussia. Davor standen trotzdem Rheydt, der SC und die Eintracht, drei Klubs aus der Nachbarschaft.' ),
		1925 => array( 'Rheingauliga', 'Gruppe West', 'Siebenmal unentschieden', '76 Tore in 20 Spielen, und trotzdem lag der Rheydter SV am Ende sieben Punkte vorn.' ),
		1926 => array( 'Rheinbezirksliga', 'Gruppe 3', 'Odenkirchen nimmt Gladbach den Platz weg', 'Beide hatten 21 Punkte. Also gab es ein Entscheidungsspiel.', array( array( 2, 3, 'SV Odenkirchen', 'Entscheidungsspiel um Platz 1' ) ) ),
		1927 => array( 'Rheinbezirksliga', 'Gruppe 2', 'Zwölf Siege reichen nicht', 'Zwölf Siege, ein Unentschieden, eine Niederlage: So stand es bei Borussia, und genauso stand es bei Sülz 07 aus Köln.', array( array( 1, 4, 'SpVgg Sülz 07', 'Entscheidungsspiel um Platz 1' ) ) ),
		1928 => array(
			'Rheinbezirksliga',
			'Gruppe 2',
			'Rheinbezirksmeister',
			'Das beste Jahr seit 1920. Drei Endspiele gegen Sülz 07 waren nötig, das letzte gewann Gladbach 1:0. In der Endrunde im Westen kam die Mannschaft unter die letzten vier. Dort gewann sie kein Spiel mehr.',
			array( array( 0, 1, 'SpVgg Sülz 07', 'Erstes Endspiel, 17. März 1929' ), array( 4, 1, 'SpVgg Sülz 07', 'Zweites Endspiel, 24. März 1929' ), array( 1, 0, 'SpVgg Sülz 07', 'Drittes Endspiel, 31. März 1929' ), array( 0, 4, 'Schalke 04', 'Endrunde im Westen' ), array( 2, 4, 'Meidericher SV', 'Endrunde im Westen' ), array( 0, 0, 'Fortuna Düsseldorf', 'Endrunde im Westen' ) ),
		),
		1929 => array( 'Rheinbezirksliga', '', 'Eine Liga für das ganze Rheinland', 'Zum ersten Mal spielten die besten Klubs von Aachen bis Bonn in einer einzigen Liga. Borussia wurde Vierter, der SC Zweiter.' ),
		1930 => array( 'Rheinbezirksliga', 'Gruppe 2', 'Nur sechs Siege', 'So schlecht stand Borussia in dieser Liga nie vorher da. Odenkirchen wurde Zweiter, mit einem 6:5 im Entscheidungsspiel gegen Mülheim.' ),
		1931 => array( 'Rheinbezirksliga', 'Gruppe 1', 'Genau die Mitte', 'Sieben Siege, sieben Niederlagen, 45:45 Tore. Aachen gewann 16 von 18 Spielen.' ),
		1932 => array( 'Rheinbezirksliga', 'Gruppe 2', 'Achter, und trotzdem dabei', 'Acht Siege, acht Niederlagen. Für die neue Gauliga reichte das. Der SC wurde Letzter.' ),
		1933 => array( 'Gauliga', 'Niederrhein', 'Ein Jahr als SC Borussia', 'Die Nationalsozialisten zwangen Borussia, sich mit dem SC zusammenzuschließen. In der Gauliga, der neuen höchsten Klasse, wurde Gladbach Fünfter.' ),
		1934 => array( 'Gauliga', 'Niederrhein', 'Dritter in der höchsten Klasse', 'Die Fusion war wieder gelöst. Nur Benrath und Düsseldorf waren besser. So weit oben stand Gladbach in der höchsten Klasse erst 1968 wieder.' ),
		1935 => array( 'Gauliga', 'Niederrhein', 'Der Absteiger fährt zu Olympia', 'Platz 9 von 10, das war der Abstieg. Heinz Ditgens spielte im Sommer trotzdem beim olympischen Turnier in Berlin. Er war Borussias erster Nationalspieler.' ),
	);
}

/** Die Jahre, aus denen keine ganze Tabelle da ist: Startjahr, Klasse, Platz, Punkte, Tore. */
function dct_frueh_rest() {
	return array(
		array( 1904, '3. Klasse', 1, '3:1', '' ),
		array( 1906, '2. Klasse', 1, '16:0', '25:8' ),
		array( 1907, '2. Klasse', 3, '11:9', '19:13' ),
		array( 1908, 'B-Klasse', 1, '9:3', '10:7' ),
		array( 1936, 'Bezirksklasse', 2, '29:11', '58:22' ),
		array( 1937, 'Bezirksklasse', 3, '24:12', '55:28' ),
		array( 1938, 'Bezirksklasse', 1, '35:5', '66:8' ),
		array( 1939, 'Bezirksklasse', 1, '45:7', '98:31' ),
		array( 1940, '1. Klasse Niederrhein', 1, '41:7', '92:30' ),
		array( 1941, '1. Klasse Niederrhein', 3, '28:16', '70:56' ),
		array( 1942, '1. Klasse Niederrhein', 2, '27:9', '56:37' ),
		array( 1943, 'Bezirksklasse', 1, '28:8', '75:26' ),
		array( 1945, 'Kurze Runde in und um Gladbach', 1, '15:5', '34:16' ),
		array( 1946, 'Bezirksliga', 1, '24:8', '39:27' ),
		array( 1947, 'Landesliga', 6, '18:18', '40:35' ),
		array( 1948, 'Landesliga', 4, '25:19', '47:24' ),
	);
}

/** Alle 23 Spielzeiten: j Startjahr, t Name, k Klasse, g Gruppe, kopf, text, danach Spiele, p Platz, n Vereine, z Zeilen (Name, Spiele, S, U, N, Tore, Gegentore, Nachbar). */
function dct_frueh() {
	static $alle = null;
	if ( null !== $alle ) {
		return $alle;
	}
	$alle = array();
	$da   = json_decode( (string) file_get_contents( get_theme_file_path( 'daten/fruehzeit.json' ) ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- eigene Datei im Theme
	foreach ( dct_frueh_texte() as $j => $t ) {
		if ( empty( $da[ $j ] ) ) {
			continue;
		}
		$z          = $da[ $j ];
		$alle[ $j ] = array(
			'j'      => $j,
			't'      => dct_zeit_name( $j ),
			'k'      => $t[0],
			'g'      => $t[1],
			'kopf'   => $t[2],
			'text'   => $t[3],
			'danach' => $t[4] ?? array(),
			'p'      => 1 + (int) array_search( true, array_map( 'dct_frueh_wir', $z ), true ),
			'n'      => count( $z ),
			'z'      => $z,
		);
	}
	return $alle;
}

/** Ob eine Zeile Borussia ist. Von 1919 bis 1921 hieß der Verein VfTuR. */
function dct_frueh_wir( $zeile ) {
	return in_array( $zeile[0], array( 'Borussia', 'VfTuR' ), true );
}

/** Platz in Worten: „Platz 2 von 12“. */
function dct_frueh_platz( $z ) {
	return 'Platz ' . $z['p'] . ' von ' . $z['n'];
}

/** Ein Turm: oben Platz 1, grün Gladbach, hell die Nachbarn. */
function dct_frueh_turm( $z ) {
	$html = '<i class="frueh__turm" style="--n:' . $z['n'] . '" aria-hidden="true">';
	foreach ( $z['z'] as $i => $r ) {
		if ( dct_frueh_wir( $r ) || isset( $r[7] ) ) {
			$html .= '<' . ( dct_frueh_wir( $r ) ? 'b' : 'u' ) . ' style="--p:' . $i . '"></' . ( dct_frueh_wir( $r ) ? 'b' : 'u' ) . '>';
		}
	}
	return $html . '</i>';
}

/** Die Tabelle einer Spielzeit. */
function dct_frueh_tabelle( $z ) {
	$html = '<table><caption class="screen-reader-text">' . esc_html( 'Tabelle ' . $z['t'] ) . '</caption><thead><tr><th scope="col"><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col"><abbr aria-hidden="true">Sp.</abbr><span class="screen-reader-text">Spiele</span></th>';
	foreach ( array( array( 'S', 'Siege' ), array( 'U', 'Unentschieden' ), array( 'N', 'Niederlagen' ) ) as $k ) {
		$html .= '<th scope="col" class="frueh__sun"><abbr aria-hidden="true">' . $k[0] . '</abbr><span class="screen-reader-text">' . $k[1] . '</span></th>';
	}
	$html .= '<th scope="col">Tore</th><th scope="col">Punkte</th></tr></thead><tbody>';
	foreach ( $z['z'] as $i => $r ) {
		$html .= '<tr' . ( dct_frueh_wir( $r ) ? ' class="ist-gladbach"' : ( isset( $r[7] ) ? ' class="ist-nachbar"' : '' ) ) . '><td>' . ( $i + 1 ) . '</td><th scope="row">' . esc_html( $r[0] ) . '</th><td>' . (int) $r[1] . '</td><td class="frueh__sun">' . (int) $r[2] . '</td><td class="frueh__sun">' . (int) $r[3] . '</td><td class="frueh__sun">' . (int) $r[4] . '</td><td>' . (int) $r[5] . ':' . (int) $r[6] . '</td><td>' . ( 2 * $r[2] + $r[3] ) . ':' . ( 2 * $r[4] + $r[3] ) . '</td></tr>';
	}
	return $html . '</tbody></table>';
}

/** Eine Liste von Spielen: Ergebnis, Gegner, was es war. */
function dct_frueh_spiele( $spiele ) {
	$html = '<ol class="frueh__spiele">';
	foreach ( $spiele as list( $tore, $gegen, $wer, $was ) ) {
		$html .= '<li><b class="' . ( $tore > $gegen ? 'ist-s' : ( $tore < $gegen ? 'ist-n' : 'ist-u' ) ) . '">' . (int) $tore . ':' . (int) $gegen . '</b><p>' . esc_html( $wer ) . '<small>' . esc_html( $was ) . '</small></p></li>';
	}
	return $html . '</ol>';
}

/** Die Klubs aus dem heutigen Mönchengladbach: id, Name, wie oft vor und wie oft hinter Borussia, sortiert nach gemeinsamen Tabellen. */
function dct_frueh_nachbarn() {
	$namen = array( 'rheydt' => 'Rheydter SV', 'sc' => 'FC, später SC', 'eintracht' => 'Eintracht', 'luerrip' => 'SV Lürrip', 'viktoria' => 'Viktoria Rheydt', 'odenkirchen' => 'SV Odenkirchen', 'waldhausen' => 'SV Waldhausen', 'dohr' => 'SV Dohr' );
	$wer   = array_map( fn( $n ) => array( 'name' => $n, 'vor' => 0, 'hinter' => 0 ), $namen );
	foreach ( dct_frueh() as $z ) {
		foreach ( $z['z'] as $i => $r ) {
			if ( isset( $r[7], $wer[ $r[7] ] ) ) {
				++$wer[ $r[7] ][ $i + 1 < $z['p'] ? 'vor' : 'hinter' ];
			}
		}
	}
	uasort( $wer, fn( $a, $b ) => $b['vor'] + $b['hinter'] <=> $a['vor'] + $a['hinter'] );
	return $wer;
}

/** In wie vielen Tabellen ein Nachbar mitspielte, und in wie vielen mindestens einer vor Borussia stand. */
function dct_frueh_vorn() {
	$nachbar = fn( $zeilen ) => array() !== array_filter( $zeilen, fn( $r ) => isset( $r[7] ) );
	return array( count( array_filter( dct_frueh(), fn( $z ) => $nachbar( $z['z'] ) ) ), count( array_filter( dct_frueh(), fn( $z ) => $nachbar( array_slice( $z['z'], 0, $z['p'] - 1 ) ) ) ) );
}

/** Die Spiele gegen die beiden Klubs, aus denen 1948 der 1. FC Köln wurde. */
function dct_frueh_koeln() {
	return array(
		array( 2, 4, 'Kölner BC 01', '23. April 1912: Endspiel um die Westdeutsche Meisterschaft in Gladbach' ),
		array( 3, 1, 'Kölner BC 01', '25. April 1920: Endspiel um die Westdeutsche Meisterschaft in Neuss, nach Verlängerung' ),
		array( 1, 4, 'SpVgg Sülz 07', '1928: Entscheidungsspiel um den Gruppensieg' ),
		array( 0, 1, 'SpVgg Sülz 07', '17. März 1929: erstes Endspiel um die Rheinbezirksmeisterschaft' ),
		array( 4, 1, 'SpVgg Sülz 07', '24. März 1929: zweites Endspiel' ),
		array( 1, 0, 'SpVgg Sülz 07', '31. März 1929: drittes Endspiel, Gladbach ist Meister' ),
	);
}

/** Kleines Bild fürs Archiv: die Türme, grün der Platz von Gladbach. */
function dct_frueh_silhouette() {
	$html = '';
	$x    = 5;
	foreach ( dct_frueh() as $z ) {
		$html .= '<rect x="' . $x . '" y="6" width="5" height="' . ( $z['n'] * 6 ) . '"/><rect class="ist-gladbach" x="' . $x . '" y="' . ( $z['p'] * 6 ) . '" width="5" height="6"/>';
		$x    += 6.55;
	}
	return '<svg class="frueh__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false">' . $html . '</svg>';
}
