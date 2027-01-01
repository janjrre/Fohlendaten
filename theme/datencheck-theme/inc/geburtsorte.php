<?php
/**
 * Seite „Die Geburtsorte“: eine Weltkarte, in deren Mitte Mönchengladbach liegt. Jeder Punkt ist ein Gladbacher an dem Ort, an dem er geboren wurde.
 * Entfernungen, Punkte und Umrisse stehen in daten/geburtsorte.json (gebaut mit werkzeuge/geburtsorte.py), die Orte selbst in daten/gladbacher.json.
 */
defined( 'ABSPATH' ) || exit;

const DCT_WIEGE_LAENDER = array(
	'AO' => 'Angola',
	'AR' => 'Argentinien',
	'AT' => 'Österreich',
	'AU' => 'Australien',
	'BA' => 'Bosnien-Herzegowina',
	'BE' => 'Belgien',
	'BR' => 'Brasilien',
	'CA' => 'Kanada',
	'CG' => 'Republik Kongo',
	'CH' => 'Schweiz',
	'CI' => 'Elfenbeinküste',
	'CM' => 'Kamerun',
	'CZ' => 'Tschechien',
	'DE' => 'Deutschland',
	'DK' => 'Dänemark',
	'DZ' => 'Algerien',
	'ES' => 'Spanien',
	'FI' => 'Finnland',
	'FR' => 'Frankreich',
	'GB' => 'England',
	'GH' => 'Ghana',
	'HR' => 'Kroatien',
	'HU' => 'Ungarn',
	'IL' => 'Israel',
	'IT' => 'Italien',
	'JP' => 'Japan',
	'LB' => 'Libanon',
	'LU' => 'Luxemburg',
	'MA' => 'Marokko',
	'ML' => 'Mali',
	'NG' => 'Nigeria',
	'NL' => 'Niederlande',
	'NO' => 'Norwegen',
	'PL' => 'Polen',
	'PT' => 'Portugal',
	'PY' => 'Paraguay',
	'RO' => 'Rumänien',
	'RS' => 'Serbien',
	'RU' => 'Russland',
	'SE' => 'Schweden',
	'SK' => 'Slowakei',
	'SN' => 'Senegal',
	'SY' => 'Syrien',
	'TG' => 'Togo',
	'TN' => 'Tunesien',
	'UA' => 'Ukraine',
	'US' => 'USA',
	'VE' => 'Venezuela',
	'XK' => 'Kosovo',
	'ZA' => 'Südafrika',
);

/** Was in der Datei steht, oder leere Listen: orte (Name => Kilometer, Land, Richtung in Grad), leute (Kürzel => x, y), ringe (Kilometer und Platz für die Zahl) und land (Umrisse als SVG-Pfad). */
function dct_wiege_daten() {
	static $aus = null;
	if ( null === $aus ) {
		$datei = get_template_directory() . '/daten/geburtsorte.json';
		$aus   = ( is_readable( $datei ) ? (array) wp_json_file_decode( $datei, array( 'associative' => true ) ) : array() ) + array( 'orte' => array(), 'leute' => array(), 'ringe' => array(), 'land' => '' );
	}
	return $aus;
}

/** Jeder Gladbacher mit bekanntem Geburtsort, der aus der größten Nähe zuerst: alles aus dct_gladbacher(), dazu km, land (Kürzel), grad, x und y. */
function dct_wiege_liste() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	$d   = dct_wiege_daten();
	foreach ( dct_gladbacher() as $id => $e ) {
		if ( $e['o'] && isset( $d['leute'][ $id ], $d['orte'][ $e['o'] ] ) ) {
			list( $x, $y )            = $d['leute'][ $id ];
			list( $km, $land, $grad ) = $d['orte'][ $e['o'] ];
			$aus[ $id ]               = array( 'km' => $km, 'land' => $land, 'grad' => $grad, 'x' => $x, 'y' => $y ) + $e;
		}
	}
	uasort( $aus, fn( $a, $b ) => array( $a['km'], $a['n'] ) <=> array( $b['km'], $b['n'] ) );
	return $aus;
}

/** Wer in einer Spielzeit dabei war, der aus der größten Nähe zuerst. */
function dct_wiege_saison( $jahr ) {
	return array_filter( dct_wiege_liste(), fn( $e ) => in_array( $jahr, $e['j'], true ) );
}

/** Je Spielzeit seit 1965: array( bis 100 Kilometer, bis 600, weiter, unbekannt, Kilometer in der Mitte ). */
function dct_wiege_jahre() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	$km  = array();
	foreach ( dct_gladbacher() as $id => $e ) {
		foreach ( $e['j'] as $j ) {
			if ( $j >= 1965 ) {
				$aus[ $j ] ??= array( 0, 0, 0, 0, 0 );
				$k           = dct_wiege_liste()[ $id ]['km'] ?? null;
				++$aus[ $j ][ null === $k ? 3 : ( $k <= 100 ? 0 : ( $k <= 600 ? 1 : 2 ) ) ];
				if ( null !== $k ) {
					$km[ $j ][] = $k;
				}
			}
		}
	}
	foreach ( $km as $j => $liste ) {
		sort( $liste );
		$n             = count( $liste );
		$aus[ $j ][4] = (int) round( ( $liste[ intdiv( $n - 1, 2 ) ] + $liste[ intdiv( $n, 2 ) ] ) / 2 );
	}
	ksort( $aus );
	return $aus;
}

/** Wie viel Prozent in diesen Spielzeiten höchstens 100 Kilometer entfernt geboren wurden, mit $gruppe 2 mehr als 600. */
function dct_wiege_nah( $von, $bis, $gruppe = 0 ) {
	$j = array_filter( dct_wiege_jahre(), fn( $k ) => $k >= $von && $k <= $bis, ARRAY_FILTER_USE_KEY );
	$n = array_sum( array_map( fn( $z ) => $z[0] + $z[1] + $z[2], $j ) );
	return $n ? (int) round( 100 * array_sum( array_column( $j, $gruppe ) ) / $n ) : 0;
}

/** „12 Kilometer“, ab tausend auf zehn gerundet. */
function dct_wiege_km( $km ) {
	return number_format( $km >= 1000 ? round( $km, -1 ) : $km, 0, ',', '.' ) . ' Kilometer';
}

/** Wie der Ort dasteht: „Vejle, Dänemark“, in Deutschland nur der Ort, beim Ort mit neuem Namen „Tilsit, heute Sowetsk, Russland“. */
function dct_wiege_ort( $e ) {
	$heute = array( 'Königsberg' => 'heute Kaliningrad', 'Tilsit' => 'heute Sowetsk', 'Loubomo' => 'heute Dolisie', 'Dnipropetrowsk' => 'heute Dnipro', 'Tarnowitz' => 'heute Tarnowskie Góry' );
	$land  = 'DE' === $e['land'] || $e['o'] === DCT_WIEGE_LAENDER[ $e['land'] ] ? '' : DCT_WIEGE_LAENDER[ $e['land'] ];
	return implode( ', ', array_filter( array( $e['o'], $heute[ $e['o'] ] ?? '', str_contains( $e['o'], ', ' ) ? '' : $land ) ) );
}

/** In welcher Richtung von Mönchengladbach aus: „im Nordosten“. */
function dct_wiege_richtung( $e ) {
	return 'im ' . array( 'Norden', 'Nordosten', 'Osten', 'Südosten', 'Süden', 'Südwesten', 'Westen', 'Nordwesten' )[ (int) round( $e['grad'] / 45 ) % 8 ];
}

/** „9.360 Kilometer im Nordosten“, in der Stadt selbst „Aus der Stadt“. */
function dct_wiege_weg( $e ) {
	return $e['km'] ? dct_wiege_km( $e['km'] ) . ' ' . dct_wiege_richtung( $e ) : 'In der Stadt geboren';
}

/** „Bei drei Spielern kennen wir den Geburtsort nicht.“ */
function dct_wiege_ohne( $n ) {
	return 'Bei ' . ( 1 === $n ? 'einem Spieler' : dct_zahlwort( $n ) . ' Spielern' ) . ' dieser Saison kennen wir den Geburtsort nicht.';
}

/** Länder mit ihren Spielern, die meisten zuerst: Kürzel => array( Kürzel der Spieler ). */
function dct_wiege_laender() {
	$aus = array();
	foreach ( dct_wiege_liste() as $id => $e ) {
		$aus[ $e['land'] ][] = $id;
	}
	uksort( $aus, fn( $a, $b ) => array( count( $aus[ $b ] ), DCT_WIEGE_LAENDER[ $a ] ) <=> array( count( $aus[ $a ] ), DCT_WIEGE_LAENDER[ $b ] ) );
	return $aus;
}

/** Stadtteile, die bei ihrer Stadt mitzählen. */
const DCT_WIEGE_STADTTEILE = array( 'West-Berlin' => 'Berlin', 'Berlin-Buch' => 'Berlin', 'Altenessen' => 'Essen', 'Pasing' => 'München', 'Wanheimerort' => 'Duisburg', 'Enfield (London)' => 'London' );

/** Orte mit mindestens so vielen Spielern, ohne Mönchengladbach: Ort => array( Kürzel der Spieler ). */
function dct_wiege_orte( $ab = 3 ) {
	$aus = array();
	foreach ( dct_wiege_liste() as $id => $e ) {
		if ( $e['km'] ) {
			$aus[ DCT_WIEGE_STADTTEILE[ $e['o'] ] ?? $e['o'] ][] = $id;
		}
	}
	$aus = array_filter( $aus, fn( $l ) => count( $l ) >= $ab );
	uasort( $aus, fn( $a, $b ) => count( $b ) <=> count( $a ) );
	return $aus;
}

/** Wie weit ein Ring auf der Karte von der Mitte weg ist, genauso gerechnet wie in werkzeuge/geburtsorte.py. */
function dct_wiege_ring( $km ) {
	return 500 * log( max( $km, 3 ) / 3 ) / log( 20037 / 3 );
}

/** Punkte für runde Linienenden. */
function dct_wiege_punkte( $liste ) {
	return implode( '', array_map( fn( $e ) => 'M' . $e['x'] . ' ' . $e['y'] . 'h0', $liste ) );
}

/** Linien aus der Mitte zu jedem Ort. */
function dct_wiege_strahlen( $liste ) {
	return implode( '', array_map( fn( $e ) => 'M0 0L' . $e['x'] . ' ' . $e['y'], $liste ) );
}

/** Die Karte: hell leuchtet, wer in $jahr dabei war, weiß umrandet ist $da. */
function dct_wiege_karte( $jahr, $da ) {
	$hell = dct_wiege_saison( $jahr );
	$e    = dct_wiege_liste()[ $da ] ?? null;
	$html = '<clipPath id="wiege-rund"><circle r="500"/></clipPath><circle class="wiege__meer" r="500"/><path class="wiege__land" clip-path="url(#wiege-rund)" d="' . dct_wiege_daten()['land'] . '"/>';
	foreach ( array( 10, 100, 1000, 10000 ) as $km ) {
		$html .= '<circle class="wiege__ring" r="' . round( dct_wiege_ring( $km ), 1 ) . '"/>';
	}
	$html .= '<path class="wiege__punkte" d="' . dct_wiege_punkte( dct_wiege_liste() ) . '"/><path class="wiege__strahlen" d="' . dct_wiege_strahlen( $hell ) . '"/><path class="wiege__punkte ist-hell" d="' . dct_wiege_punkte( $hell ) . '"/>';
	foreach ( dct_wiege_daten()['ringe'] as list( $km, $x, $y ) ) {
		$html .= '<text class="wiege__km" x="' . (int) $x . '" y="' . (int) $y . '" dy=".35em">' . number_format( $km, 0, ',', '.' ) . ' km</text>';
	}
	return '<svg class="wiege__karte" viewBox="-504 -504 1008 1008" aria-hidden="true" focusable="false">' . $html . '<circle class="wiege__da" r="11"' . ( $e ? ' cx="' . $e['x'] . '" cy="' . $e['y'] . '"' : ' hidden' ) . '/></svg>';
}

/** Womit die Seite beginnt: array( Spielzeit, Kürzel des Spielers, der damals am weitesten weg geboren war ). */
function dct_wiege_start() {
	$jahr = (int) array_key_last( dct_wiege_jahre() );
	return array( $jahr, (string) array_key_last( dct_wiege_saison( $jahr ) ) );
}

/** Eine Zeile unter der Karte. */
function dct_wiege_zeile( $e ) {
	return '<li data-wer="' . esc_attr( $e['id'] ) . '"><b>' . esc_html( $e['km'] ? number_format( $e['km'] >= 1000 ? round( $e['km'], -1 ) : $e['km'], 0, ',', '.' ) : '0' ) . '<span> km</span></b><span>' . dct_gladbacher_link( $e ) . '<small>' . esc_html( dct_wiege_ort( $e ) ) . '</small></span></li>';
}

/** Für das Skript: „ohne“ zählt je Saison, von wem der Ort fehlt, „leute“ in der Reihenfolge von dct_wiege_liste(): Kürzel, Name, Ort, Kilometer, x, y, Adresse, Porträt, Spielzeiten, Weg, Zeit in Gladbach. */
function dct_wiege_skript() {
	$aus = array();
	foreach ( dct_wiege_liste() as $id => $e ) {
		$bild  = preg_match( '/src="([^"]+)"/', dct_lager_gesicht( $id ), $m ) ? html_entity_decode( $m[1] ) : '';
		$url   = dct_gladbacher_url( $id );
		$aus[] = array( $id, $e['n'], dct_wiege_ort( $e ), $e['km'], $e['x'], $e['y'], $url ? wp_make_link_relative( $url ) : '', $bild ? wp_make_link_relative( $bild ) : '', array_values( array_filter( $e['j'], fn( $j ) => $j >= 1965 ) ), dct_wiege_weg( $e ), dct_gladbacher_zeit( $e ) );
	}
	return array( 'ohne' => (object) array_filter( array_map( fn( $z ) => $z[3], dct_wiege_jahre() ) ), 'leute' => $aus );
}

/** Für den Steckbrief: „543 Kilometer von Mönchengladbach“ mit Verweis auf den Punkt auf der Karte, leer solange die Seite oder der Ort fehlt. */
function dct_wiege_verweis( $id ) {
	$e     = dct_wiege_liste()[ $id ] ?? null;
	$seite = $e ? dct_seite_url( 'geburtsorte' ) : '';
	return $seite ? '<br><a href="' . esc_url( $seite . '#' . $id ) . '">' . esc_html( $e['km'] ? dct_wiege_km( $e['km'] ) . ' von Mönchengladbach' : 'Einer von ' . count( array_filter( dct_wiege_liste(), fn( $x ) => 0 === $x['km'] ) ) . ' aus der Stadt' ) . '</a>' : '';
}

/** Besondere Geburtsorte, jeder mit einem Satz dazu: Kürzel => Text. */
function dct_wiege_erzaehlt() {
	return array(
		'marcus-thuram'      => 'Sein Vater Lilian spielte dort in der Abwehr. Er habe wohl gleich nach der Geburt mit dem Fußball angefangen, sagte Marcus, es hätten ja überall Bälle herumgelegen.',
		'giovanni-reyna'     => 'Auch hier war es der Arbeitsplatz des Vaters. Claudio Reyna spielte damals in Sunderland. Der Sohn wurde später Nationalspieler der USA, wie der Vater.',
		'uli-kohn'           => 'Mit ungefähr acht Jahren floh er mit der Familie über das Eis des Haffs. Drei Jahre lebten sie in einem Flüchtlingslager in Dänemark, danach bei einer Tante in Hessen.',
		'breel-embolo'       => 'Als er drei war, ging seine Mutter in die Schweiz. Ungefähr zwei Jahre später durfte er nachkommen. Aufgewachsen ist er in Basel.',
		'jordan-siebatcheu'  => 'Noch vor seinem ersten Geburtstag zog die Familie nach Reims. Er spielte zuerst für Frankreichs U21 und dann für das Land, in dem er geboren ist.',
		'karl-heinz-muelhausen' => 'Er hat nie für einen anderen Oberligaklub gespielt. 1964 ging er zu Hannover 96, war dort mit 30 Jahren Cheftrainer und saß später unter zwei Präsidenten im Vorstand.',
	);
}

/** Fürs Archiv: die Karte mit allen Punkten, hell die aktuelle Mannschaft. */
function dct_wiege_silhouette() {
	if ( ! dct_wiege_liste() ) {
		return '';
	}
	$hell = dct_wiege_saison( dct_wiege_start()[0] );
	return '<svg class="silhouette wiege__klein" viewBox="-500 -500 1000 1000" aria-hidden="true" focusable="false"><path class="ist-rest" d="' . dct_wiege_punkte( dct_wiege_liste() ) . '"/><path class="ist-strahl" d="' . dct_wiege_strahlen( $hell ) . '"/><path class="ist-wahl" d="' . dct_wiege_punkte( $hell ) . '"/></svg>';
}
