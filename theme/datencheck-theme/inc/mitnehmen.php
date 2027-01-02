<?php
/**
 * Seite „Daten zum Mitnehmen“ (/daten/): das Archiv als neun Tabellen im Format CSV, für Excel, LibreOffice oder eigene Programme.
 * Die Dateien entstehen bei jedem Abruf aus denselben Funktionen wie die Seiten, /daten/ligaspiele.csv wächst also nach jedem Spiel mit.
 * Drin ist nur, was aus freien Quellen stammt (RSSSF, Wikipedia, Wikidata, OpenLigaDB, Deutscher Wetterdienst). Die Ligaspiele der Frauen von 2021/22 und 2022/23
 * kommen aus Spielberichten von borussia.de, die Trainer vom DFB. Beides steht auf der Website, aber in keiner Datei.
 */
defined( 'ABSPATH' ) || exit;

/** Die Lizenzen der Quellen. */
const DCT_CSV_LIZENZ = array(
	'odbl' => array( 'ODbL 1.0', 'https://opendatacommons.org/licenses/odbl/1-0/' ),
	'cc'   => array( 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/deed.de' ),
	'dwd'  => array( 'CC BY 4.0', 'https://creativecommons.org/licenses/by/4.0/deed.de' ),
);

/**
 * Alle Dateien: Kürzel => name (für die Liste), reiter (kurz), text, von und bis (Jahre), quelle, lizenz, spalten (Name => was drinsteht) und
 * formel: array( Formel für Excel, was sie zählt, Prüfung einer Zeile, Spalte zum Zusammenzählen oder -1 zum Zählen ).
 */
function dct_csv_dateien() {
	static $d = null;
	if ( null !== $d ) {
		return $d;
	}
	$rsssf  = 'RSSSF (Gwidon Naskrent, Frank Ballesteros, Daniel Dalence Garcia, Ken Butler, Karel Stokkermans, Pierre Winkler, Lars Kubusch, Roberto di Maggio, Anthony Zea)';
	$ort    = 'Heim oder Auswärts';
	$saison = 'zum Beispiel 1965/1966';
	$datum  = 'Jahr-Monat-Tag';
	$fehlt  = dct_aufzaehlung( array_map( 'dct_zeit_name', DCT_FRAUEN_BERICHTE ) );
	$d      = array(
		'ligaspiele'       => array(
			'name'    => 'Ligaspiele seit 1965',
			'reiter'  => 'Ligaspiele',
			'text'    => 'Jedes Spiel in der Bundesliga und in der 2. Liga, mit dem Tabellenplatz davor und danach. Diese Datei wächst nach jedem Spieltag.',
			'von'     => 1965,
			'bis'     => 0,
			'quelle'  => $rsssf . ', ab 2008/09 OpenLigaDB',
			'lizenz'  => 'odbl',
			'spalten' => array( 'Saison' => $saison, 'Liga' => 'Bundesliga oder 2. Bundesliga', 'Nr' => 'das wievielte Ligaspiel der Saison', 'Datum' => $datum, 'Ort' => $ort, 'Gegner' => 'Kurzname', 'Tore' => 'Tore von Gladbach', 'Gegentore' => 'Tore des Gegners', 'Ausgang' => 'Sieg, Remis oder Niederlage', 'Platz danach' => 'Tabellenplatz nach diesem Spieltag', 'Anmerkung' => 'nur beim Spiel mit dem Pfostenbruch', 'Platz davor' => 'Tabellenplatz vor diesem Spieltag, beim ersten Spiel leer', 'Platz Gegner davor' => 'Tabellenplatz des Gegners vor diesem Spieltag' ),
			'formel'  => array( '=ZÄHLENWENNS(E:E;"Heim";F:F;"Bayern";I:I;"Sieg")', 'Heimsiege gegen die Bayern', fn( $z ) => 'Heim' === $z[4] && 'Bayern' === $z[5] && 'Sieg' === $z[8], -1 ),
		),
		'pokal-und-europa' => array(
			'name'    => 'Pokal, Europa und der Rest',
			'reiter'  => 'Pokal und Europa',
			'text'    => 'Alle anderen Pflichtspiele seit 1965: DFB-Pokal, Europapokal, Ligapokal, Supercup, Weltpokal und die Relegation.',
			'von'     => 1965,
			'bis'     => 0,
			'quelle'  => $rsssf . ', Wikipedia und OpenLigaDB',
			'lizenz'  => 'odbl',
			'spalten' => array( 'Saison' => $saison, 'Wettbewerb' => 'DFB-Pokal, UEFA-Cup und so weiter', 'Runde' => '', 'Datum' => $datum, 'Ort' => 'Heim, Auswärts oder Neutral', 'Gegner' => 'Kurzname', 'Tore' => 'mit Verlängerung, ohne Elfmeterschießen', 'Gegentore' => 'mit Verlängerung, ohne Elfmeterschießen', 'Verlängerung' => 'ja oder leer', 'Elfmeter' => 'Treffer von Gladbach im Elfmeterschießen', 'Elfmeter Gegner' => 'Treffer des Gegners im Elfmeterschießen', 'Anmerkung' => 'Heimspiele in einer anderen Stadt, unklare Tage, nicht gewertete Spiele' ),
			'formel'  => array( '=SUMMEWENNS(G:G;B:B;"UEFA-Cup")', 'Tore im UEFA-Cup', fn( $z ) => 'UEFA-Cup' === $z[1], 6 ),
		),
		'tore'             => array(
			'name'    => 'Gladbachs Tore seit 1965',
			'reiter'  => 'Tore',
			'text'    => 'Jedes Tor in Liga, Pokal, Europapokal und Relegation: wer es schoss, in welcher Minute und wie es danach stand.',
			'von'     => 1965,
			'bis'     => 0,
			'quelle'  => $rsssf . ', Wikipedia und OpenLigaDB',
			'lizenz'  => 'odbl',
			'spalten' => array( 'Saison' => $saison, 'Wettbewerb' => 'ohne Ligapokal, Supercup und Weltpokal und ohne die zwei annullierten Spiele gegen Inter (1971) und Karlsruhe (1993)', 'Datum' => $datum, 'Ort' => 'Heim, Auswärts oder Neutral', 'Gegner' => 'Kurzname', 'Minute' => 'Spielminute', 'Nachspielzeit' => 'bei 90+3 steht hier die 3', 'Schütze' => '„Eigentor“, wenn es der Gegner selbst war', 'Elfmeter' => 'ja oder leer', 'Stand' => 'Tore von Gladbach nach diesem Tor, auch beim abgebrochenen Spiel mit dem Pfostenbruch', 'Stand Gegner' => 'Tore des Gegners in diesem Moment', 'Endstand' => 'Tore von Gladbach am Ende', 'Endstand Gegner' => 'Tore des Gegners am Ende' ),
			'formel'  => array( '=ZÄHLENWENNS(H:H;"Jupp Heynckes";F:F;">75")', 'Tore von Jupp Heynckes nach der 75. Minute', fn( $z ) => 'Jupp Heynckes' === $z[7] && $z[5] > 75, -1 ),
		),
		'spielzeiten'      => array(
			'name'    => 'Spielzeiten seit 1949',
			'reiter'  => 'Spielzeiten',
			'text'    => 'Eine Zeile für jedes Jahr, mit Liga, Platz, Bilanz und Zuschauerschnitt. Die laufende Saison kommt im Sommer dazu.',
			'von'     => 1949,
			'bis'     => 1,
			'quelle'  => 'RSSSF (Gerd Heuser, Andreas Werner und andere) und Wikipedia',
			'lizenz'  => 'cc',
			'spalten' => array( 'Saison' => $saison, 'Liga' => '', 'Platz' => 'am Ende der Saison', 'Vereine' => 'wie viele mitspielten', 'Siege' => 'leer, wo wir nur Tore und Punkte kennen', 'Remis' => '', 'Niederlagen' => '', 'Tore' => '', 'Gegentore' => '', 'Punkte' => 'bis 1995 zwei für einen Sieg', 'Minuspunkte' => 'nur bis 1995', 'Zuschauer' => 'im Schnitt bei den Heimspielen in der Liga, seit 1965' ),
			'formel'  => array( '=ZÄHLENWENNS(B:B;"Bundesliga";C:C;1)', 'Meisterschaften', fn( $z ) => 'Bundesliga' === $z[1] && 1 === $z[2], -1 ),
		),
		'spieler'          => array(
			'name'    => 'Alle Gladbacher',
			'reiter'  => 'Spieler',
			'text'    => 'Jeder, den wir auf der Website haben, mit Position, Land, seinen Jahren in Gladbach, Ligaspielen und Ligatoren.',
			'von'     => 1949,
			'bis'     => 0,
			'quelle'  => 'Wikidata (CC0) und Wikipedia, Tore auch RSSSF und OpenLigaDB',
			'lizenz'  => 'cc',
			'spalten' => array( 'Name' => '', 'Position' => 'Tor, Abwehr, Mittelfeld oder Sturm', 'Land' => '', 'Von' => 'erstes Jahr in Gladbach', 'Bis' => 'letztes Jahr, leer bei allen, die noch da sind', 'Ligaspiele' => 'für Gladbach, Stand ' . dct_gladbacher_stand() . ', leer, wo wir die Zahl nicht kennen', 'Ligatore' => 'für Gladbach, mit demselben Stand. Bei Karl Del’Haye sind sich die Quellen nicht einig, die Datei mit den Toren zählt bei ihm eins mehr', 'Seite' => 'mehr über ihn auf Fohlendaten' ),
			'formel'  => array( '=ZÄHLENWENNS(C:C;"Dänemark")', 'Dänen', fn( $z ) => 'Dänemark' === $z[2], -1 ),
		),
		'frauen'           => array(
			'name'    => 'Ligaspiele der Frauen',
			'reiter'  => 'Frauen',
			'text'    => 'Jedes Ergebnis, das in der Wikipedia steht. ' . $fehlt . ' fehlen hier, weil wir diese Spiele aus Berichten des Vereins haben. Auf der Seite über die Frauen sind sie drin.',
			'von'     => 0,
			'bis'     => 1,
			'quelle'  => 'Wikipedia',
			'lizenz'  => 'cc',
			'spalten' => array( 'Saison' => $saison, 'Liga' => '', 'Ort' => $ort, 'Gegner' => '', 'Tore' => 'Tore von Gladbach', 'Gegentore' => '', 'Ausgang' => 'Sieg, Remis oder Niederlage', 'Anmerkung' => 'wenn am grünen Tisch entschieden wurde' ),
			'formel'  => array( '=ZÄHLENWENNS(G:G;"Sieg";F:F;0)', 'Siege ohne Gegentor', fn( $z ) => 'Sieg' === $z[6] && 0 === $z[5], -1 ),
		),
		'u23'              => array(
			'name'    => 'Ligaspiele der U23',
			'reiter'  => 'U23',
			'text'    => 'Die zweite Mannschaft, früher die Amateure. Die laufende Saison kommt im Sommer dazu.',
			'von'     => 0,
			'bis'     => 1,
			'quelle'  => 'Wikipedia',
			'lizenz'  => 'cc',
			'spalten' => array( 'Saison' => $saison, 'Liga' => '', 'Ort' => $ort, 'Gegner' => '', 'Tore' => 'Tore von Gladbach', 'Gegentore' => '', 'Ausgang' => 'Sieg, Remis oder Niederlage', 'Anmerkung' => 'wenn am grünen Tisch entschieden wurde' ),
			'formel'  => array( '=ZÄHLENWENNS(E:E;0;F:F;0)', 'Spiele ohne Tore', fn( $z ) => 0 === $z[4] && 0 === $z[5], -1 ),
		),
		'tabellen'         => array(
			'name'    => 'Abschlusstabellen seit 1909',
			'reiter'  => 'Tabellen',
			'text'    => 'Jede Tabelle, in der Gladbach am Ende einer Saison stand und die wir komplett gefunden haben, mit allen Vereinen.',
			'von'     => 1909,
			'bis'     => 1,
			'quelle'  => 'RSSSF (Adri van Veen, Gerd Heuser, Andreas Werner und andere) und Wikipedia',
			'lizenz'  => 'cc',
			'spalten' => array( 'Saison' => $saison, 'Liga' => '', 'Platz' => '', 'Verein' => 'Borussia heißt immer Gladbach, auch als VfTuR', 'Siege' => 'leer, wo wir nur Tore und Punkte kennen', 'Remis' => '', 'Niederlagen' => '', 'Tore' => '1949/50 und 1957/58 gehen Tore und Gegentore aller Vereine schon in der Quelle nicht auf', 'Gegentore' => '', 'Punkte' => 'bis 1995 zwei für einen Sieg', 'Minuspunkte' => 'nur bis 1995' ),
			'formel'  => array( '=ZÄHLENWENNS(D:D;"Rheydter SV")', 'Spielzeiten in einer Liga mit dem Rheydter SV', fn( $z ) => 'Rheydter SV' === $z[3], -1 ),
		),
		'wetter'           => array(
			'name'    => 'Das Wetter bei jedem Spiel',
			'reiter'  => 'Wetter',
			'text'    => 'Temperatur, Regen, Schnee, Wind und Sonne an jedem Spieltag in Deutschland seit 1965, gemessen an der nächsten Station des Wetterdienstes. Neue Spiele kommen nach und nach dazu.',
			'von'     => 1965,
			'bis'     => 0,
			'quelle'  => 'Deutscher Wetterdienst (umgerechnet und gerundet), ' . $rsssf . ', Wikipedia und OpenLigaDB',
			'lizenz'  => 'odbl',
			'spalten' => array( 'Saison' => $saison, 'Wettbewerb' => 'Bundesliga, DFB-Pokal, UEFA-Cup und so weiter', 'Datum' => $datum, 'Ort' => 'Heim, Auswärts oder Neutral', 'Gegner' => 'Kurzname', 'Tore' => 'Tore von Gladbach', 'Gegentore' => 'Tore des Gegners', 'Ausgang' => 'Sieg, Remis oder Niederlage, auch im Pokal ohne das Elfmeterschießen', 'Grad' => 'Höchsttemperatur des Tages in Grad Celsius, mit Komma', 'Regen' => 'Liter je Quadratmeter vom Morgen bis zum nächsten Morgen, geschmolzener Schnee zählt mit', 'Schnee' => 'Zentimeter, so hoch lag er am Morgen', 'Böe' => 'stärkste des Tages in km/h', 'Sonne' => 'Stunden mit Sonnenschein', 'Station' => 'hier wurden Temperatur und Regen gemessen, Schnee, Wind und Sonne manchmal an der nächsten, die das misst', 'Entfernung' => 'von der Stadtmitte zur Station, in Kilometern', 'Regen bis Mitternacht' => 'nur der Regen am Spieltag selbst, seit 1995, wo es Stundenwerte gibt', 'Regen im Spiel' => 'Liter je Quadratmeter in den Stunden des Spiels, seit 2009', 'Ab Uhr' => 'Beginn der ersten dieser Stunden', 'Bis Uhr' => 'Ende der letzten' ),
			'formel'  => array( '=ZÄHLENWENNS(I:I;">=30";H:H;"Sieg")', 'Siege bei 30 Grad und mehr', fn( $z ) => $z[8] >= 30 && 'Sieg' === $z[7], -1 ),
		),
	);
	return $d;
}

/** „1965/1966“. Kurz geschrieben hielte Excel „2011/12“ für den Dezember 2011. */
function dct_csv_saison( $jahr ) {
	return $jahr . '/' . ( $jahr + 1 );
}

function dct_csv_ausgang( $tore, $gegen ) {
	return array( 'Niederlage', 'Remis', 'Sieg' )[ 1 + ( $tore <=> $gegen ) ];
}

/** Die Zeilen einer Datei ohne den Kopf, die älteste zuerst. */
function dct_csv_zeilen( $kurz ) {
	static $da = array();
	if ( isset( $da[ $kurz ] ) ) {
		return $da[ $kurz ];
	}
	$aus = array();
	$ort = array( 'Auswärts', 'Heim', 'Neutral' );
	switch ( $kurz ) {
		case 'ligaspiele':
			$papier = dct_papier_alle();
			foreach ( dct_wostand() as $z ) {
				foreach ( $z['s'] as $i => $s ) {
					$tag   = dct_tag_iso( $s['datum'] );
					$davor = $papier[ dct_tag( $s['datum'] ) ] ?? array();
					$aus[] = array( dct_csv_saison( $z['j'] ), 1 === $z['l'] ? 'Bundesliga' : '2. Bundesliga', $i + 1, $tag, $ort[ (int) $s['heim'] ], $s['gegner'], $s['tore'], $s['gegen'], dct_csv_ausgang( $s['tore'], $s['gegen'] ), $z['p'][ $i ], '1971-04-03' === $tag ? 'nach dem Pfostenbruch so gewertet, auf dem Platz 1:1' : '', $davor['wir'] ?? '', $davor['die'] ?? '' );
				}
			}
			break;
		case 'pokal-und-europa':
			$alle = array_merge( dct_pokal(), dct_extraspiele() );
			usort( $alle, fn( $a, $b ) => $a['datum'] <=> $b['datum'] );
			foreach ( $alle as $s ) {
				$mehr  = array_filter( array( $s['ort'] && 1 === (int) $s['heim'] ? 'in ' . $s['ort'] : '', $s['sicher'] ? '' : 'Tag unklar, ' . ( $s['wann'] ?? '' ), $s['zaehlt'] ? '' : 'nicht gewertet' ) );
				$aus[] = array( dct_csv_saison( $s['saison'] ), $s['wett'], $s['runde'], $s['sicher'] ? dct_tag_iso( $s['datum'] ) : '', $ort[ (int) $s['heim'] ], $s['gegner'], $s['tore'], $s['gegen'], $s['lang'] ? 'ja' : '', $s['elfer'][0] ?? '', $s['elfer'][1] ?? '', implode( ', ', $mehr ) );
			}
			break;
		case 'tore':
			$wo = array( 'liga' => 'Bundesliga', 'zweite' => '2. Bundesliga', 'pokal' => 'DFB-Pokal', 'relegation' => 'Relegation' );
			foreach ( dct_tor_liste() as $t ) {
				$zum   = array_pad( explode( ':', $t['zum'] ), 2, '' );
				$aus[] = array( dct_csv_saison( $t['saison'] ), $wo[ $t['wo'] ] ?? $t['wett'], dct_tag_iso( $t['zeit'] ), $ort[ $t['neutral'] ? 2 : (int) $t['heim'] ], 'Union' === $t['gegner'] ? 'Union Berlin' : $t['gegner'], (int) $t['min'], preg_match( '/\+(\d+)/', $t['min'], $m ) ? (int) $m[1] : '', 'Eigentor' === $t['wer'] ? 'Eigentor' : dct_torjaeger_name( $t['wer'] ), $t['elfer'] ? 'ja' : '', '' === $zum[0] ? '' : (int) $zum[0], '' === $zum[1] ? '' : (int) $zum[1], $t['tore'], $t['gegen'] );
			}
			break;
		case 'spielzeiten':
			foreach ( array_column( dct_vorzeit(), 0 ) as $jahr ) {
				$z     = dct_vorzeit_spielzeit( $jahr );
				$p     = explode( ':', $z['punkte'] );
				$ohne  = ! $z['s'];
				$aus[] = array( dct_csv_saison( $jahr ), $z['klasse'], $z['platz'], $z['vereine'], $ohne ? '' : $z['s'], $ohne ? '' : $z['u'], $ohne ? '' : $z['n'], $z['tore'], $z['gegen'], (int) $p[0], (int) $p[1], '' );
			}
			$leute = dct_heim_zuschauer();
			foreach ( array_filter( dct_profil_zeiten(), fn( $p ) => ! $p['neu'] ) as $p ) {
				$aus[] = array( dct_csv_saison( $p['jahr'] ), 1 === $p['liga'] ? 'Bundesliga' : '2. Bundesliga', $p['platz'], count( dct_spielzeit( $p['jahr'] )['tabelle'] ), $p['s'], $p['u'], $p['n'], $p['tore'], $p['gegen'], $p['punkte'], $p['jahr'] < 1995 ? 2 * ( $p['s'] + $p['u'] + $p['n'] ) - $p['punkte'] : '', $leute[ $p['jahr'] ] ?? '' );
			}
			break;
		case 'spieler':
			foreach ( dct_gladbacher() as $e ) {
				$letzt = $e['z'] ? $e['z'][ count( $e['z'] ) - 1 ] : array( '', '' );
				$aus[] = array( $e['n'], $e['p'], implode( ', ', $e['l'] ? $e['l'] : array( 'Deutschland' ) ), $e['z'][0][0] ?? '', $letzt[1] ?? '', $e['sp'] ?? '', $e['to'] ?? '', dct_gladbacher_url( $e['id'] ) );
			}
			break;
		case 'frauen':
		case 'u23':
			$frauen = 'frauen' === $kurz;
			$zeiten = $frauen ? dct_frauen_spielzeiten() : dct_u23_spielzeiten();
			foreach ( $frauen ? dct_spiele_liste( dct_frauen_daten()['spiele'] ?? array() ) : dct_u23_spiele() as $s ) {
				if ( ! $frauen || ! in_array( $s['jahr'], DCT_FRAUEN_BERICHTE, true ) ) {
					$aus[] = array( dct_csv_saison( $s['jahr'] ), $zeiten[ $s['jahr'] ][ $frauen ? 'name' : 'liga' ] ?? '', $ort[ (int) $s['heim'] ], $s['gegner'], $s['tore'], $s['gegen'], dct_csv_ausgang( $s['tore'], $s['gegen'] ), 'w' === $s['art'] ? 'am grünen Tisch entschieden' : '' );
				}
			}
			usort( $aus, fn( $a, $b ) => strcmp( $a[0], $b[0] ) );
			break;
		case 'tabellen':
			foreach ( dct_frueh() as $jahr => $z ) {
				foreach ( $z['z'] as $i => $r ) {
					$aus[] = array( dct_csv_saison( $jahr ), $z['k'], $i + 1, dct_frueh_wir( $r ) ? 'Gladbach' : $r[0], $r[2], $r[3], $r[4], $r[5], $r[6], 2 * $r[2] + $r[3], 2 * $r[4] + $r[3] );
				}
			}
			foreach ( array_column( dct_vorzeit(), 0 ) as $jahr ) {
				$z = dct_vorzeit_spielzeit( $jahr );
				foreach ( $z['tabelle'] as $i => $r ) {
					$aus[] = array( dct_csv_saison( $jahr ), $z['klasse'], $i + 1, $r[0], $r[1] ?? '', $r[2] ?? '', $r[3] ?? '', $r[4], $r[5], $r[6], $r[7] );
				}
			}
			foreach ( array_filter( dct_profil_zeiten(), fn( $p ) => ! $p['neu'] ) as $p ) {
				foreach ( dct_spielzeit( $p['jahr'] )['tabelle'] as $i => $r ) {
					$aus[] = array( dct_csv_saison( $p['jahr'] ), 1 === $p['liga'] ? 'Bundesliga' : '2. Bundesliga', $i + 1, $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $p['jahr'] < 1995 ? 2 * ( $r[1] + $r[2] + $r[3] ) - $r[6] : '' );
				}
			}
			break;
		case 'wetter':
			$liga = array_column( dct_wostand(), 'l', 'j' );
			foreach ( dct_wetter_spiele() as $s ) {
				$aus[] = array( dct_csv_saison( $s['saison'] ), $s['pokal'] ? $s['wett'] : ( 1 === ( $liga[ $s['saison'] ] ?? 1 ) ? 'Bundesliga' : '2. Bundesliga' ), dct_tag_iso( $s['datum'] ), $ort[ $s['platz'] ], $s['gegner'], $s['tore'], $s['gegen'], dct_csv_ausgang( $s['tore'], $s['gegen'] ), (float) $s['tx'], (float) $s['rr'], $s['sh'] ?? '', $s['fx'] ?? '', null === $s['sd'] ? '' : (float) $s['sd'], $s['ort'], $s['km'], $s['rg'] ?? '', $s['rs'] ?? '', null === $s['rs'] ? '' : $s['ab'], null === $s['rs'] ? '' : $s['bis'] );
			}
			break;
	}
	$da[ $kurz ] = $aus;
	return $aus;
}

/** Ein Feld als Text. Kommazahlen mit Komma, aus 12.3 macht Excel in Deutschland sonst den 12. März. */
function dct_csv_wert( $w ) {
	return is_float( $w ) ? number_format( $w, 1, ',', '' ) : (string) $w;
}

/** Eine Zeile nach RFC 4180, mit Semikolon, damit Excel in Deutschland die Spalten erkennt. */
function dct_csv_zeile( $werte ) {
	return implode( ';', array_map( fn( $w ) => preg_match( '/[;"\r\n]/', $w ) ? '"' . str_replace( '"', '""', $w ) . '"' : $w, array_map( 'dct_csv_wert', $werte ) ) ) . "\r\n";
}

/** Der Inhalt einer Datei. Die drei Bytes am Anfang sagen Excel, dass die Umlaute in UTF-8 stehen. */
function dct_csv( $kurz ) {
	return "\xEF\xBB\xBF" . dct_csv_zeile( array_keys( dct_csv_dateien()[ $kurz ]['spalten'] ) ) . implode( '', array_map( 'dct_csv_zeile', dct_csv_zeilen( $kurz ) ) );
}

/** Die Adresse einer Datei, leer, solange die Seite nicht veröffentlicht ist. */
function dct_csv_url( $kurz ) {
	if ( ! dct_seite_url( 'daten' ) ) {
		return '';
	}
	return get_option( 'permalink_structure' ) ? home_url( '/daten/' . ( 'liesmich' === $kurz ? 'liesmich.txt' : "$kurz.csv" ) ) : add_query_arg( 'dct_csv', $kurz, home_url( '/' ) );
}

/** „96 KB“ */
function dct_csv_groesse( $kurz ) {
	return max( 1, (int) round( strlen( dct_csv( $kurz ) ) / 1000 ) ) . ' KB';
}

/** Was die Formel über dem Blatt ergibt. */
function dct_csv_ergebnis( $kurz ) {
	list( , , $passt, $spalte ) = dct_csv_dateien()[ $kurz ]['formel'];
	$da = array_filter( dct_csv_zeilen( $kurz ), $passt );
	return $spalte < 0 ? count( $da ) : array_sum( array_column( $da, $spalte ) );
}

/** Alle Zeilen in allen Dateien. */
function dct_csv_summe() {
	return array_sum( array_map( fn( $k ) => count( dct_csv_zeilen( $k ) ), array_keys( dct_csv_dateien() ) ) );
}

/** Die Lizenzen einer Datei, jede als [was davor steht, Name, Adresse]. Was aus der Wikipedia oder vom Wetterdienst stammt, bleibt unter deren Lizenz. */
function dct_csv_lizenzen( $d ) {
	$aus = array( array( '', ...DCT_CSV_LIZENZ[ $d['lizenz'] ] ) );
	if ( str_contains( $d['quelle'], 'Wetterdienst' ) ) {
		$aus[] = array( 'Wetterdaten ', ...DCT_CSV_LIZENZ['dwd'] );
	}
	if ( 'odbl' === $d['lizenz'] && str_contains( $d['quelle'], 'Wikipedia' ) ) {
		$aus[] = array( 'Angaben aus der Wikipedia ', ...DCT_CSV_LIZENZ['cc'] );
	}
	return $aus;
}

/** Die Beschreibung zum Herunterladen: was in den Spalten steht, woher es kommt und was man damit darf. */
function dct_csv_liesmich() {
	$t = "DATEN ZUM MITNEHMEN\r\n\r\n" . 'Von ' . home_url( '/daten/' ) . "\r\n\r\n"
		. "Alle Dateien sind CSV in UTF-8, die Spalten trennt ein Semikolon, Kommazahlen haben ein Komma.\r\nDu darfst sie frei benutzen, auch beruflich. Nenne dabei Fohlendaten und die Quellen, die bei der Datei stehen.\r\nGibst du eine veränderte Fassung weiter, dann unter derselben Lizenz.\r\n";
	foreach ( dct_csv_dateien() as $kurz => $d ) {
		$t .= "\r\n\r\n" . mb_strtoupper( $d['name'] ) . "\r\n" . dct_csv_url( $kurz ) . "\r\n" . dct_zuschauer_zahl( count( dct_csv_zeilen( $kurz ) ) ) . ' Zeilen. ' . $d['text'] . "\r\nQuellen: " . $d['quelle'] . "\r\nLizenz: " . implode( "\r\n", array_map( fn( $l ) => ( $l[0] ? ucfirst( $l[0] ) . 'unter ' : '' ) . $l[1] . ', ' . $l[2], dct_csv_lizenzen( $d ) ) ) . "\r\n\r\nSpalten:\r\n";
		foreach ( $d['spalten'] as $name => $was ) {
			$t .= "- $name" . ( $was ? ": $was" : '' ) . "\r\n";
		}
	}
	return $t;
}

/* ---------- Die Adressen /daten/….csv ---------- */

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'dct_csv' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^daten/([a-z0-9-]+)\.(?:csv|txt)$', 'index.php?dct_csv=$matches[1]', 'top' );
}, 5 );
// Eine Datei bekommt keinen Schrägstrich ans Ende.
add_filter( 'redirect_canonical', fn( $ziel ) => get_query_var( 'dct_csv' ) ? false : $ziel );

add_action( 'template_redirect', function () {
	$kurz = (string) get_query_var( 'dct_csv' );
	if ( '' === $kurz ) {
		return;
	}
	if ( ! dct_csv_url( $kurz ) || ( 'liesmich' !== $kurz && ! isset( dct_csv_dateien()[ $kurz ] ) ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		return;
	}
	$text = 'liesmich' === $kurz ? dct_csv_liesmich() : dct_csv( $kurz );
	status_header( 200 );
	header( 'Content-Type: text/' . ( 'liesmich' === $kurz ? 'plain' : 'csv' ) . '; charset=utf-8' );
	header( 'Content-Disposition: ' . ( 'liesmich' === $kurz ? 'inline; filename="fohlendaten-liesmich.txt"' : 'attachment; filename="fohlendaten-' . $kurz . '.csv"' ) );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Access-Control-Allow-Origin: *' ); // Frei zugängliche Zahlen ohne Anmeldung, auch für Programme im Browser anderer Leute.
	echo $text; // phpcs:ignore WordPress.Security.EscapeOutput -- reiner Text
	exit;
} );

/* ---------- Für die Seite ---------- */

/** Ein Blatt wie in einer Tabellenkalkulation: Buchstaben oben, Nummern links, vorn und hinten ein paar Zeilen. */
function dct_csv_blatt( $kurz, $vorn = 6, $hinten = 5 ) {
	$d      = dct_csv_dateien()[ $kurz ];
	$zeilen = dct_csv_zeilen( $kurz );
	$kopf   = array_keys( $d['spalten'] );
	$zahl   = array_map( fn( $i ) => ! array_filter( $zeilen, fn( $z ) => '' !== $z[ $i ] && ! is_int( $z[ $i ] ) && ! is_float( $z[ $i ] ) ), array_keys( $kopf ) );
	$art    = fn( $i ) => $zahl[ $i ] ? ' class="ist-zahl"' : '';
	$zelle  = fn( $w, $i ) => '<td' . $art( $i ) . '>' . esc_html( (string) preg_replace( '#^https?://[^/]+#', '', dct_csv_wert( $w ) ) ) . '</td>';
	$zeile  = fn( $n ) => '<tr><th scope="row">' . ( $n + 2 ) . '</th>' . implode( '', array_map( $zelle, $zeilen[ $n ], array_keys( $kopf ) ) ) . '</tr>';
	$viel   = count( $zeilen );
	$oben   = range( 0, min( $vorn, $viel ) - 1 );
	return '<table><caption class="screen-reader-text">' . esc_html( $d['name'] . ', die ersten und die letzten Zeilen' ) . '</caption><thead><tr aria-hidden="true"><td></td>'
		. implode( '', array_map( fn( $i ) => '<td' . ( str_contains( $d['formel'][0], chr( 65 + $i ) . ':' ) ? ' class="ist-dran"' : '' ) . '>' . chr( 65 + $i ) . '</td>', array_keys( $kopf ) ) ) . '</tr><tr><th scope="col"><span aria-hidden="true">1</span><span class="screen-reader-text">Zeile</span></th>'
		. implode( '', array_map( fn( $k, $i ) => '<th scope="col"' . $art( $i ) . '>' . esc_html( $k ) . '</th>', $kopf, array_keys( $kopf ) ) ) . '</tr></thead><tbody>'
		. implode( '', array_map( $zeile, $oben ) )
		. ( $viel > $vorn + $hinten ? '<tr class="csv__luecke"><td><span aria-hidden="true">⋮</span></td><td colspan="' . count( $kopf ) . '">' . esc_html( dct_zuschauer_zahl( $viel - $vorn - $hinten ) . ' weitere Zeilen' ) . '</td></tr>' . implode( '', array_map( $zeile, range( $viel - $hinten, $viel - 1 ) ) ) : '' )
		. '</tbody></table>';
}

/** Für die Kachel: die letzten sieben Ligaspiele als Zeilen. Die Balken rechts sind so lang wie die Zahl der Tore, grün die von Gladbach. */
function dct_csv_silhouette() {
	$html = '';
	foreach ( array_slice( dct_csv_zeilen( 'ligaspiele' ), -7 ) as $i => $z ) {
		$feld  = fn( $x, $b, $art ) => '<rect class="' . $art . '" x="' . $x . '" y="' . ( 5 + $i * 12 ) . '" width="' . $b . '" height="8"/>';
		$html .= $feld( 6, 16, 'ist-nr' ) . $feld( 27, 10 + 3 * mb_strlen( $z[5] ), 'ist-name' ) . $feld( 86, 3 + 7 * min( 4, $z[6] ), 'ist-gladbach' ) . $feld( 122, 3 + 7 * min( 4, $z[7] ), 'ist-sie' );
	}
	return '<svg class="csv__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false">' . $html . '</svg>';
}

/** Ein kleiner Link unter den Quellen anderer Seiten: dieselben Zahlen als Datei. */
function dct_csv_hinweis( $kurz ) {
	$url = dct_seite_url( 'daten' );
	return $url ? ' <a href="' . esc_url( $url . '#' . $kurz ) . '">Als Tabelle zum Mitnehmen</a>.' : '';
}

/** Für Suchmaschinen: die neun Dateien als Datensätze, so findet sie auch die Datensatzsuche von Google. */
add_filter( 'dcw_seo_graph', function ( $graph ) {
	if ( ! is_page( 'daten' ) || ! dct_csv_url( 'tore' ) ) {
		return $graph;
	}
	$seite = get_permalink( get_queried_object_id() );
	foreach ( dct_csv_dateien() as $kurz => $d ) {
		$zeilen  = dct_csv_zeilen( $kurz );
		$graph[] = array(
			'@type'                 => 'Dataset',
			'@id'                   => $seite . '#' . $kurz,
			'name'                  => 'Borussia Mönchengladbach: ' . $d['name'],
			'description'           => $d['text'] . ' ' . dct_zuschauer_zahl( count( $zeilen ) ) . ' Zeilen mit den Spalten ' . dct_aufzaehlung( array_keys( $d['spalten'] ) ) . '.',
			'url'                   => $seite . '#' . $kurz,
			'inLanguage'            => 'de',
			'isAccessibleForFree'   => true,
			'license'               => DCT_CSV_LIZENZ[ $d['lizenz'] ][1],
			'creator'               => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) ),
			'citation'              => $d['quelle'],
			'temporalCoverage'      => ( $d['von'] ? $d['von'] : (int) ( $zeilen[0][0] ?? 0 ) ) . '/' . ( $d['bis'] && $zeilen ? 1 + (int) $zeilen[ count( $zeilen ) - 1 ][0] : '..' ),
			'keywords'              => array( 'Borussia Mönchengladbach', 'Bundesliga', 'Fußball', $d['reiter'] ),
			'variableMeasured'      => array_keys( $d['spalten'] ),
			'includedInDataCatalog' => array( '@type' => 'DataCatalog', 'name' => 'Daten zum Mitnehmen', 'url' => $seite ),
			'distribution'          => array( '@type' => 'DataDownload', 'encodingFormat' => 'text/csv', 'contentUrl' => dct_csv_url( $kurz ) ),
		);
	}
	return $graph;
} );
