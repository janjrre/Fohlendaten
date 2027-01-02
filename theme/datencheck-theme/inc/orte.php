<?php
/**
 * Seite „Gladbachs Orte“ (/orte/): zehn Orte in der Stadt, an denen der Verein seine Geschichte hat, auf einer Karte und einzeln erzählt.
 * Die Karte bilder/orte.svg zeichnet werkzeuge/orte.py aus Daten von OpenStreetMap. Wo jemand wohnt, steht nur die Straße, und der Punkt ist ungefähr gesetzt.
 */
defined( 'ABSPATH' ) || exit;

/** Ausschnitt der Karte: West, Ost, Süd, Nord. werkzeuge/orte.py rechnet genauso. */
const DCT_ORTE_RAHMEN = array( 6.372, 6.462, 51.158, 51.218 );
const DCT_ORTE_HOCH   = 1063;

/**
 * Alle Orte in der Reihenfolge der Geschichte. lage: Breite und Länge. schild: wo der Name auf der Karte steht, gemessen in Tausendsteln der Breite,
 * und ob er dort endet (r) oder beginnt (l). Danach, wenn nötig, wo der Strich zum Punkt ansetzt. In {} steht, was dct_orte_werte() ausrechnet.
 */
function dct_orte() {
	return array(
		'gruendung'   => array(
			'lage'   => array( 51.20108, 6.44944 ),
			'schild' => array( 985, 212, 'r', 884, 238 ),
			'name'   => 'Gründungslokal',
			'wann'   => '1899',
			'titel'  => 'Ein Lokal in Eicken',
			'wo'     => 'Alsstraße, Eicken',
			'text'   => array(
				'Am 17. November 1899 treffen sich ein paar junge Fußballer in einer Wirtschaft und gründen einen Verein. In den einen Quellen heißt das Lokal Anton Schmitz, in den anderen Jägerhof. Die meisten nennen die Alsstraße, sicher ist auch das nicht. Der Punkt auf der Karte ist deshalb nur ungefähr gesetzt.',
				'Zu sehen gibt es in Eicken dafür etwas anderes. In der Fußgängerzone, Ecke Schwogenstraße, stehen seit 1975 die Fohlen-Kicker: Berti Vogts, Herbert Wimmer und Günter Netzer in Bronze. Ein paar Schritte weiter liegt ein Fußball aus Granit, rund zehn Tonnen schwer. Den hat der Verein der Stadt 2010 geschenkt.',
			),
			'foto'   => array( 'eickener-strasse-2010', 'So baute man in Eicken um 1900: ein Haus an der Eickener Straße, ganz in der Nähe der Alsstraße. Das Foto ist von 2010.' ),
			'wege'   => array( array( 'geschichte', 'Die ganze Geschichte' ) ),
		),
		'kirche'      => array(
			'lage'   => array( 51.20164, 6.44605 ),
			'schild' => array( 795, 282, 'r' ),
			'name'   => 'St. Maria Rosenkranz',
			'wann'   => '1900 bis 1903',
			'titel'  => 'Der Kaplan hat einen Platz',
			'wo'     => 'Kirche St. Maria Rosenkranz, Eicken',
			'text'   => array(
				'Die jungen Fußballer haben einen Verein, aber keinen Platz. Den hat der Kaplan von St. Maria Rosenkranz. Anfang 1900 treten sie geschlossen in die Marianische Jünglingskongregation der Gemeinde ein. Am 1. August wird aus der Gruppe offiziell der FK Borussia 1900.',
				'Lange geht das nicht gut. Gespielt wird am Sonntag, und dann fehlen die Leute in der Kirche. Am 24. Mai 1903 treten die Borussen wieder aus, einstimmig. Vergessen haben sie den Anfang nicht: 1951 gibt der Verein die Einnahmen aus einem Freundschaftsspiel dazu, als die Kriegsschäden in der Kirche beseitigt werden. Und als Gladbach am 30. April 1970 zum ersten Mal Meister wird, läuten in Eicken um 21.48 Uhr die Glocken.',
			),
			'foto'   => array( 'eicken-kirche-2018', null ),
			'wege'   => array(),
		),
		'boekelberg'  => array(
			'lage'   => array( 51.20966, 6.44119 ),
			'schild' => array( 738, 148, 'r' ),
			'name'   => 'Bökelberg',
			'wann'   => '1919 bis 2004',
			'titel'  => 'Aus der Kull wird ein Stadion',
			'wo'     => 'Bökelstraße, Eicken',
			'text'   => array(
				'Im März 1914 kauft der Verein eine alte Kiesgrube, die Kull. Am 20. September 1919 wird dort das Stadion eröffnet. Vom Aufstieg 1965 bis 2004 hat Gladbach hier {berg} Ligaspiele gespielt und {bergsiege} gewonnen, das letzte am 22. Mai 2004 mit 3:1 gegen 1860 München.',
				'Heute stehen auf dem Gelände rund 70 Häuser. Ein Teil der alten Ränge ist als Grünanlage geblieben. An der Bökelstraße erinnert seit Dezember 2019 eine Gedenkstätte mit Flutlichtmast, Stufen und Anzeigetafel. Auf der Tafel führt Borussia 1:0, für immer.',
			),
			'foto'   => array( 'boekelberg-eicken-1973', null ),
			'wege'   => array( array( 'zu-hause', 'Jedes Heimspiel am Bökelberg' ), array( 'kull-1919', 'Wie aus der Kiesgrube ein Stadion wurde' ) ),
		),
		'titti'       => array(
			'lage'   => array( 51.18926, 6.41637 ),
			'schild' => array( 460, 522, 'r' ),
			'name'   => 'Tante Titti',
			'wann'   => 'Ab den Sechzigern',
			'titel'  => 'Ein Zimmer bei Tante Titti',
			'wo'     => 'Karstraße, Waldhausen',
			'text'   => array(
				'Wer jung nach Gladbach kam, zog oft zu Mathilde Bückmann. Alle nannten sie Tante Titti. Mehr als 50 Spieler sollen im Lauf der Jahre bei ihr gewohnt haben. Zu ihrem 70. Geburtstag machte der Verein sie zum Ehrenmitglied.',
				'Ihre Jungs vergaßen sie nicht. Als sie 1978 aus dem Krankenhaus kam, holte Ludwig Müller sie für zehn Tage zu sich nach Haßfurt. Da hatte er Gladbach schon sechs Jahre verlassen. Tante Titti starb 1987.',
			),
			'leute'  => array( 'Hier wohnten zum Beispiel', array( 'ludwig-mueller', 'rainer-bonhof', 'armin-veh', 'stefan-effenberg' ) ),
			'foto'   => null,
			'wege'   => array(),
		),
		'netzer'      => array(
			'lage'   => array( 51.19392, 6.42861 ),
			'schild' => array( 690, 362, 'l' ),
			'name'   => 'Bei Netzers',
			'wann'   => 'Ab 1944',
			'titel'  => 'Unten der Laden, oben Günter',
			'wo'     => 'Gasthausstraße, Innenstadt',
			'text'   => array(
				'In der Gasthausstraße ist Günter Netzer aufgewachsen. Die Mutter führte im Erdgeschoss einen Lebensmittelladen, der Vater verkaufte als Vertreter Blumensamen. Mit fünf bekam der Junge einen Lederball geschenkt. Deshalb durfte er bei den Großen mitspielen, erst einmal im Tor.',
				'Weit weg hat es ihn später nicht gezogen: Seine Diskothek eröffnete er {disco} Meter weiter.',
			),
			'foto'   => array( 'kiel1965-heynckes-netzer', null ),
			'wege'   => array(),
		),
		'lovers-lane' => array(
			'lage'   => array( 51.19521, 6.42804 ),
			'schild' => array( 592, 398, 'r' ),
			'name'   => 'Lovers’ Lane',
			'wann'   => '1971',
			'titel'  => '„Das ist das Ende“',
			'nacht'  => true,
			'wo'     => 'Waldhausener Straße, Altstadt',
			'text'   => array(
				'Im April 1971 eröffnet Netzer in einem früheren Friseursalon eine Diskothek, die Lovers’ Lane. Hennes Weisweiler erfährt es zwei Tage vorher. „Das ist das Ende“, sagt der Trainer, so erzählt es Netzer. Er sieht seinen Spielmacher schon jede Nacht hinter der Theke stehen. Im Juni ist Gladbach wieder Meister.',
				'1980 wurde daraus der Sunrise Club, 1988 war auch damit Schluss. Seit dem Sommer 2021 sieht das Haus von außen wieder aus wie damals: Die Altstadt-Initiative hat die Fassade schwarz gestrichen, und an der Tür hängt ein Nachbau des alten Schilds.',
			),
			'foto'   => null,
			'wege'   => array( array( 'spielzeiten/1970-71', 'Die Meistersaison 1970/71' ) ),
		),
		'rathaus'     => array(
			'lage'   => array( 51.19300, 6.43103 ),
			'schild' => array( 690, 452, 'l' ),
			'name'   => 'Rathaus',
			'wann'   => '4. Mai 1970',
			'titel'  => 'Der Meister kommt im Cabrio',
			'wo'     => 'Rathaus Abtei und Alter Markt, Innenstadt',
			'text'   => array(
				'Am Tag nach dem letzten Spiel der ersten Meistersaison rollt ein Autokorso durch die Stadt. Ganz vorn im Cabrio: Hennes Weisweiler, Günter Netzer und Berti Vogts mit der Schale. 30.000 bis 40.000 Menschen feiern sie auf dem Weg zum Rathaus, so steht es beim Vereinsmuseum. Dort trägt sich die Mannschaft ins Goldene Buch der Stadt ein.',
				'Spätere Fahrten mit Schale oder Pokal endeten am Alten Markt, ein paar Schritte weiter. Dort zeigte die Mannschaft sie von einem Balkon neben der Polizeiwache.',
			),
			'foto'   => array( 'rathaus-abtei-2010', null ),
			'wege'   => array( array( 'spielzeiten/1969-70', 'Die Meistersaison 1969/70' ) ),
		),
		'grenzland'   => array(
			'lage'   => array( 51.17626, 6.44671 ),
			'schild' => array( 800, 738, 'r' ),
			'name'   => 'Grenzlandstadion',
			'wann'   => 'Frauen und U23',
			'titel'  => 'Die anderen Heimspiele',
			'wo'     => 'Grenzlandstadion, Rheydt',
			'text'   => array(
				'Im Grenzlandstadion in Rheydt spielen die Frauen und die U23. 10.000 Menschen passen hinein.',
				'Gleich daneben liegt das Jahnstadion, und dort war einmal die Bundesliga zu Gast. Im Frühjahr 1978 wurde der Bökelberg umgebaut, also trug Gladbach das Spiel gegen Düsseldorf in Rheydt aus und gewann 3:2. Das war am 25. März 1978.',
			),
			'foto'   => array( 'jahnstadion-luft-1979', null ),
			'wege'   => array( array( 'frauen', 'Die Frauen' ), array( 'die-u23', 'Die U23' ) ),
		),
		'friedhof'    => array(
			'lage'   => array( 51.16860, 6.41880 ),
			'schild' => array( 552, 875, 'l' ),
			'name'   => 'Friedhof Rheydt',
			'wann'   => 'Seit 2018',
			'titel'  => 'Für immer bei Gladbach',
			'wo'     => 'Friedhof Preyerstraße, Rheydt',
			'text'   => array(
				'Auf dem städtischen Friedhof steht seit Mai 2018 eine Urnenwand für Fans, das Borussia-Kolumbarium. Es hat 48 Kammern hinter schwarzen Marmorplatten, in jede passen bis zu zwei Urnen. Der Boden ist eine Raute in Schwarz und Weiß. Eine Eibenhecke fasst sie ein.',
			),
			'foto'   => null,
			'wege'   => array(),
		),
		'park'        => array(
			'lage'   => array( 51.17462, 6.38541 ),
			'schild' => array( 184, 786, 'l' ),
			'name'   => 'Borussia-Park',
			'wann'   => 'Seit 2004',
			'titel'  => 'Was vom Bökelberg mitkam',
			'wo'     => 'Borussia-Park, Nordpark',
			'text'   => array(
				'Im Sommer 2004 zieht Gladbach um, {umzug} Kilometer nach Südwesten auf ein früheres Gelände der britischen Armee. Das erste Ligaspiel am 14. August 2004 gewinnt Dortmund mit 3:2. Seitdem waren es {park} Ligaspiele und {parksiege} Siege.',
				'Zwei Dinge sind mitgezogen. Die Meistereiche haben die Meister von 1970 zehn Jahre später am Bökelberg gepflanzt und aus der Mannschaftskasse bezahlt. Dazu kam das Mahnmal für die Mitglieder, die in den beiden Weltkriegen starben.',
			),
			'foto'   => array( 'park2021-luftbild', null ),
			'wege'   => array( array( 'zu-hause', 'Jedes Heimspiel im Park' ), array( 'zuschauer', 'Wie voll es war' ) ),
		),
	);
}

/** Ein Punkt auf der Karte in Tausendsteln der Breite. */
function dct_orte_punkt( $lage ) {
	list( $w, $o, $s, $n ) = DCT_ORTE_RAHMEN;
	return array( round( ( $lage[1] - $w ) / ( $o - $w ) * 1000, 1 ), round( ( $n - $lage[0] ) / ( $n - $s ) * DCT_ORTE_HOCH, 1 ) );
}

/** Luftlinie zwischen zwei Orten in Kilometern. */
function dct_orte_km( $a, $b ) {
	$o = dct_orte();
	$f = deg2rad( $o[ $b ]['lage'][0] - $o[ $a ]['lage'][0] );
	$l = deg2rad( $o[ $b ]['lage'][1] - $o[ $a ]['lage'][1] );
	return 2 * 6371 * asin( sqrt( sin( $f / 2 ) ** 2 + cos( deg2rad( $o[ $a ]['lage'][0] ) ) * cos( deg2rad( $o[ $b ]['lage'][0] ) ) * sin( $l / 2 ) ** 2 ) );
}

/** Die ganze Runde von Ort zu Ort, Luftlinie in Kilometern. */
function dct_orte_runde() {
	$ids = array_keys( dct_orte() );
	return array_sum( array_map( 'dct_orte_km', array_slice( $ids, 0, -1 ), array_slice( $ids, 1 ) ) );
}

/** Was in den Texten ausgerechnet wird. */
function dct_orte_werte() {
	$siege = fn( $wo ) => count( array_filter( dct_heim_spiele( $wo ), fn( $s ) => 's' === $s['art'] ) );
	return array(
		'{berg}'       => count( dct_heim_spiele( 'berg' ) ),
		'{bergsiege}'  => $siege( 'berg' ),
		'{park}'       => count( dct_heim_spiele( 'park' ) ),
		'{parksiege}'  => $siege( 'park' ),
		'{disco}'      => 10 * (int) round( 100 * dct_orte_km( 'netzer', 'lovers-lane' ) ),
		'{umzug}'      => number_format( dct_orte_km( 'boekelberg', 'park' ), 1, ',', '.' ),
	);
}

/** Der Satz unter dem Titel. */
function dct_orte_satz() {
	return 'Vom Gründungslokal in Eicken bis zum Borussia-Park sind es Luftlinie gut ' . dct_zahlwort( (int) floor( dct_orte_km( 'gruendung', 'park' ) ) ) . ' Kilometer. Dazwischen liegen eine Kirche, eine Kiesgrube, eine Diskothek und fast alles, was Gladbach ausmacht.';
}

/** Die Adresse zu einem Weg: eine Seite, eine Spielzeit oder ein Beitrag. Leer, solange es sie nicht gibt. */
function dct_orte_weg( $ziel ) {
	if ( str_starts_with( $ziel, 'spielzeiten/' ) ) {
		return dct_seite_url( 'spielzeiten' ) ? dct_spielzeit_url( (int) substr( $ziel, 12, 4 ) ) : '';
	}
	$url = dct_seite_url( $ziel );
	if ( '' === $url ) {
		$p   = get_page_by_path( $ziel, OBJECT, 'post' );
		$url = $p && 'publish' === get_post_status( $p ) ? get_permalink( $p ) : '';
	}
	return $url;
}

/** Ein Ort mit Jahr, Text, Foto und Wegen. */
function dct_ort_html( $id, $o, &$war ) {
	$html = '<section class="orte__ort' . ( empty( $o['nacht'] ) ? '' : ' orte__ort--nacht' ) . '" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-titel"><p class="orte__wann">' . esc_html( $o['wann'] ) . '</p><h2 id="' . esc_attr( $id ) . '-titel">' . esc_html( $o['titel'] ) . '</h2><p class="orte__wo">' . esc_html( $o['wo'] ) . ' <a class="orte__zurueck" href="#karte">Auf der Karte<span class="screen-reader-text">: ' . esc_html( $o['name'] ) . '</span></a></p>';
	foreach ( $o['text'] as $t ) {
		$html .= '<p>' . dct_namen_absatz( dct_mit_spielen( strtr( $t, dct_orte_werte() ) ), $war, array( 'Hennes Weisweiler' ) ) . '</p>';
	}
	if ( ! empty( $o['leute'] ) ) {
		$alle  = dct_gladbacher();
		$html .= '<h3>' . esc_html( $o['leute'][0] ) . '</h3><ul class="orte__leute">' . implode( '', array_map( fn( $x ) => isset( $alle[ $x ] ) ? '<li>' . dct_lager_gesicht_immer( $alle[ $x ] ) . dct_gladbacher_link( $alle[ $x ] ) . '</li>' : '', $o['leute'][1] ) ) . '</ul>';
	}
	if ( $o['foto'] && isset( dct_lager()[ $o['foto'][0] ] ) ) {
		$html .= '<figure>' . dct_foto_html( $o['foto'][0], '(min-width:960px) 46vw, 100vw' ) . '<figcaption>' . dct_unterschrift( $o['foto'][0], $o['foto'][1] ) . '</figcaption></figure>';
	}
	return $html . dct_wege( array_map( fn( $w ) => array( dct_orte_weg( $w[0] ), $w[1] ), $o['wege'] ) ) . '</section>';
}

/** Die Punkte, die Striche zu den Namen und der Umzug von 2004, im Maß der Karte. */
function dct_orte_striche() {
	$html = '';
	$orte = dct_orte();
	$von  = dct_orte_punkt( $orte['boekelberg']['lage'] );
	$nach = dct_orte_punkt( $orte['park']['lage'] );
	foreach ( $orte as $o ) {
		$p     = dct_orte_punkt( $o['lage'] );
		$html .= 'M' . $p[0] . ' ' . $p[1] . 'L' . ( $o['schild'][3] ?? $o['schild'][0] ) . ' ' . ( $o['schild'][4] ?? $o['schild'][1] );
	}
	return '<svg viewBox="0 0 1000 ' . DCT_ORTE_HOCH . '" aria-hidden="true" focusable="false"><path class="orte__umzug" d="M' . implode( ' ', $von ) . 'L' . implode( ' ', $nach ) . '"/><path d="' . $html . '"/></svg>';
}

/** Kleines Bild fürs Archiv: die Runde von Ort zu Ort, der Park in Grün. */
function dct_orte_silhouette() {
	$weg = '';
	$rund = '';
	foreach ( dct_orte() as $id => $o ) {
		$p     = dct_orte_punkt( $o['lage'] );
		$x     = round( 14 + $p[0] * .148, 1 );
		$y     = round( $p[1] * .085, 1 );
		$weg  .= ( '' === $weg ? 'M' : 'L' ) . "$x $y";
		$rund .= '<circle' . ( 'park' === $id ? ' class="ist-gladbach"' : '' ) . ' cx="' . $x . '" cy="' . $y . '" r="' . ( 'park' === $id ? 6 : 3.6 ) . '"/>';
	}
	return '<svg class="orte__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false"><path d="' . $weg . '"/>' . $rund . '</svg>';
}
