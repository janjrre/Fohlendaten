<?php
/**
 * Für die Seite einer Spielzeit: ein Foto aus der Saison oder aus diesen Jahren und alle, die damals im Kader standen.
 * Die Namen kommen aus gladbacher.json, die Bilder aus der Mediathek und dem Fotolager.
 */
defined( 'ABSPATH' ) || exit;

/** Von Hand gewählt, wo die Rechnung ein schwächeres Foto nähme. Fehlt es im Fotolager, wählt sie wieder selbst. */
const DCT_SAISONFOTO = array(
	1986 => 'uwe-kamps-2015',
	1988 => 'frantisek-straka-2011',
	1989 => 'oliver-bierhoff-2006',
	1990 => 'boekelberg-luft-1991',
	1991 => 'horst-steffen-2024',
	1992 => 'martin-dahlin-2014',
	1993 => 'heiko-herrlich-2018',
	1994 => 'patrik-andersson-2012',
	1996 => 'karlheinz-pflipsen-2011',
	1997 => 'andrij-woronin-2006',
	2000 => 'max-eberl-2020',
	2009 => 'marco-reus-2009',
	2010 => 'igor-de-camargo-2011',
	2013 => 'mainz-gladbach-2013',
	2016 => 'ibrahima-traore-ball',
	2018 => 'thorgan-hazard-wm2018',
	2019 => 'alassane-plea-2022',
	2020 => 'breel-embolo-2022',
	2022 => 'jonas-hofmann-zweikampf',
	2025 => 'haris-tabakovic-2026',
);

/** In welcher Spielzeit liegt ein Tag wie 19700521? Ohne Monat null, dann passt das Jahr zu zwei Spielzeiten. */
function dct_saison_vom_tag( $tag ) {
	$monat = intdiv( $tag, 100 ) % 100;
	return $monat ? intdiv( $tag, 10000 ) - (int) ( $monat < 7 ) : null;
}

/** Alle Fotos, die zu einer Spielzeit passen könnten: Kürzel oder Nummer => tag, jahr, art, wir, wer, tr, wo und b (Breite). */
function dct_saisonfoto_vorrat() {
	static $vorrat = null;
	if ( null !== $vorrat ) {
		return $vorrat;
	}
	$aus = array();
	foreach ( dct_lager() as $k => $f ) {
		$aus[ $k ] = array( 'tag' => (int) str_pad( str_replace( '-', '', (string) $f['tag'] ), 8, '0' ) ) + array_intersect_key( $f, array_flip( array( 'jahr', 'art', 'wir', 'gast', 'wer', 'tr', 'wo', 'b' ) ) );
	}
	foreach ( dct_album() as $f ) {
		if ( is_int( $f['id'] ) && preg_match( '/Gladbach|Borussia|Bökelberg|Nordkurve/u', $f['text'] ) ) {
			$wo = str_contains( $f['text'], 'Bökelberg' ) ? 'boekelberg' : ( str_contains( $f['text'], 'Borussia-Park' ) ? 'borussia-park' : '' );
			$aus[ $f['id'] ] = array( 'tag' => $f['tag'], 'jahr' => intdiv( $f['tag'], 10000 ), 'art' => $wo ? 'stadion' : 'spiel', 'wir' => true, 'wer' => array(), 'tr' => '', 'wo' => $wo, 'b' => dct_foto_groesse( $f['id'] )['width'] ?? 1200 );
		}
	}
	$vorrat = array_filter( $aus, fn( $f ) => $f['jahr'] > 1900 );
	return $vorrat;
}

/**
 * Je Spielzeit das beste Foto. Was in der Saison aufgenommen ist, geht vor. Danach kommt das Nächste aus diesen Jahren: die Mannschaft, das Stadion,
 * der Trainer oder einer aus dem Kader. Jedes Foto soll möglichst nur einmal drankommen, deshalb entsteht die Liste für alle Spielzeiten zusammen.
 */
function dct_saisonfotos() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus   = array();
	$oft   = array();
	$wahl  = array();
	$alle  = dct_saisonfoto_vorrat();
	$bis   = dct_spielzeit_von( dct_tag() );
	$kader = array();
	foreach ( dct_gladbacher() as $id => $e ) {
		foreach ( $e['j'] as $jahr ) {
			$kader[ $jahr ][ $id ] = $e['sp'];
		}
	}
	$still   = array_keys( array_filter( dct_gladbacher_texte(), fn( $t ) => ! empty( $t['hinweis'] ) ) );
	$trainer = array();
	foreach ( dct_trainer_spiele() as $s ) {
		$name = dct_trainer_liste()[ $s['trainer'] ][0];
		$trainer[ $s['saison'] ][ $name ] = ( $trainer[ $s['saison'] ][ $name ] ?? 0 ) + 1;
	}
	$leer = fn( $f, $jahr ) => 'boekelberg' === $f['wo'] && $f['tag'] > 20040522 && $jahr < 2003; // Die leeren Ränge kurz vor dem Abriss.
	// Was am Foto selbst liegt, einmal klären und nicht für jede Spielzeit neu. Wo nur Leute zu sehen sind, deren Geschichte traurig endet, bleibt es draußen.
	$moeglich = array();
	foreach ( $alle as $k => $f ) {
		if ( ! array_intersect( $f['wer'], $still ) ) {
			$moeglich[ $k ] = $f + array( 'saison' => dct_saison_vom_tag( $f['tag'] ), 'viele' => count( $f['wer'] ), 'leute' => array_flip( $f['wer'] ) );
		}
	}
	for ( $jahr = 1965; $alle && $jahr <= $bis; $jahr++ ) {
		$schon = array_merge( array(), ...array_map( 'dct_fotos', dct_spielzeit_geschichten( $jahr ) ) );
		foreach ( $moeglich as $k => $f ) {
			$fern = dct_lager_fern( $f['jahr'], $jahr, $jahr + 1 );
			if ( $fern > 14 || in_array( $k, $schon, true ) || $leer( $f, $jahr ) ) {
				continue; // Die Geschichten stehen auf derselben Seite und bringen ihre Fotos mit.
			}
			$dann   = $f['saison'] === $jahr;
			$dabei  = $f['viele'] ? array_intersect_key( $kader[ $jahr ] ?? array(), $f['leute'] ) : array();
			$fremde = $f['viele'] - count( $dabei );
			$heim   = in_array( $f['wo'], array( 'boekelberg', 'borussia-park' ), true ) && ( 'boekelberg' === $f['wo'] ) === $jahr < 2004;
			$punkte = 0;
			if ( $fremde && $fremde * 4 > $f['viele'] ) {
				continue;
			}
			if ( $f['wir'] && empty( $f['gast'] ) && in_array( $f['art'], array( 'spiel', 'fans', 'stadion' ), true ) && ( $dann || $fern < 3 ) && ( $heim || 'stadion' !== $f['art'] ) ) {
				$punkte = $dann ? ( 1 === $f['viele'] ? 112 : 120 ) : 84 - 8 * $fern;
			} elseif ( $heim ) {
				$punkte = $dann ? 110 : ( $fern < 4 ? 80 - 5 * $fern : 60 - $fern );
			}
			if ( 1 === count( $dabei ) && ! $fremde ) {
				$punkte = max( $punkte, ( $dann ? 96 : 74 - 1.5 * $fern ) - ( $f['wir'] ? 0 : 8 ) + min( 10, reset( $dabei ) / 35 ) );
			}
			if ( $f['tr'] && isset( $trainer[ $jahr ][ $f['tr'] ] ) ) {
				$punkte = max( $punkte, ( $dann ? 92 : 72 - 2.5 * $fern ) + min( 6, $trainer[ $jahr ][ $f['tr'] ] / 5 ) );
			}
			if ( $punkte ) {
				$wahl[ $jahr ][ $k ] = $punkte - ( $f['b'] < 600 ? 14 : 0 );
			}
		}
	}
	foreach ( array_intersect_key( DCT_SAISONFOTO, $wahl ) as $jahr => $k ) {
		if ( isset( $alle[ $k ] ) ) {
			$wahl[ $jahr ] = array( $k => 200 );
		}
	}
	// Wer ein Foto aus der eigenen Saison hat, wählt zuerst.
	uksort( $wahl, fn( $a, $b ) => array( max( $wahl[ $b ] ) > 90, $a ) <=> array( max( $wahl[ $a ] ) > 90, $b ) );
	foreach ( $wahl as $jahr => $liste ) {
		foreach ( $liste as $k => $punkte ) {
			$liste[ $k ] = $punkte - 26 * ( $oft[ $k ] ?? 0 );
		}
		arsort( $liste );
		$k            = array_key_first( $liste );
		$aus[ $jahr ] = $k;
		$oft[ $k ]    = ( $oft[ $k ] ?? 0 ) + 1;
	}
	ksort( $aus );
	return $aus;
}

/** Das Foto einer Spielzeit mit Unterschrift. Vorn steht, ob es wirklich aus dieser Saison ist. */
function dct_saisonfoto_html( $z ) {
	$k = empty( $z['alt'] ) ? dct_saisonfotos()[ $z['jahr'] ] ?? null : dct_vorzeit_foto( $z['jahr'] );
	$f = null === $k ? null : dct_saisonfoto_vorrat()[ $k ] ?? null;
	if ( ! $f ) {
		return '';
	}
	$dann = dct_saison_vom_tag( $f['tag'] ) === $z['jahr'];
	$fern = dct_lager_fern( $f['jahr'], $z['jahr'], $z['jahr'] + 1 );
	$satz = '';
	$wer  = 1 === count( $f['wer'] ) ? dct_gladbacher()[ $f['wer'][0] ] ?? null : null;
	if ( $wer && in_array( $z['jahr'], $wer['j'], true ) ) {
		$tore = '' === $wer['wer'] ? 0 : count( array_filter( dct_tore_saison( $z ), fn( $t ) => $t['wer'] === $wer['wer'] && in_array( $t['wo'], array( 'liga', 'zweite' ), true ) ) );
		// Die Spielzeit steht im Satz, denn das Foto davor ist oft aus einem anderen Jahr.
		$satz = $tore > 4 ? dct_satzanfang( dct_zahlwort( $tore ) ) . ' Ligatore schoss ' . dct_gladbacher_nach( $wer ) . ' ' . dct_zeit_name( $z['jahr'] ) . '.' : dct_satzanfang( dct_gladbacher_nach( $wer ) ) . ' gehörte ' . dct_zeit_name( $z['jahr'] ) . ' zum Kader.';
		// „Ganz rechts Uli Stielike“, im Jahr selbst aufgenommen: Mehr muss man nicht dazu sagen.
		$satz = $dann && $tore < 5 ? '' : $satz;
	} elseif ( $f['tr'] ) {
		$satz = $f['tr'] . ( $z['neu'] ? ' ist' : ' war ' . dct_zeit_name( $z['jahr'] ) ) . ' Gladbachs Trainer.';
	} elseif ( ! $dann && in_array( $f['wo'], array( 'boekelberg', 'borussia-park' ), true ) ) {
		$satz = dct_lager_zuhause( $f['wo'] );
	}
	$text = rtrim( dct_foto_titel( $k ), '.' ) . '.';
	return '<figure class="zeit__foto" style="--v:' . esc_attr( dct_foto_mass( $k, 1 ) ) . ';--w:' . (int) round( 1.34 * $f['b'] ) . 'px">' . dct_foto_html( $k, 'halb-breit', '', true )
		. '<figcaption><span><b>' . ( $dann ? 'Aus dieser Saison.' : ( $fern < 3 ? 'Aus diesen Jahren.' : 'Archivbild, nicht aus dieser Saison.' ) ) . '</b> ' . esc_html( $text . ( $satz ? ' ' . $satz : '' ) ) . '</span> <small>' . dct_nachweis( $k ) . '</small></figcaption></figure>';
}

/** Alle aus dem Kader einer Spielzeit mit ihrem Alter am 1. August: je array( Eckdaten, volle Jahre oder null, neu dabei, Tage ). Die mit den meisten Spielen zuerst. Mit „alle“ auch, wer die ganze Saison ausgeliehen war. */
function dct_mannschaft( $jahr, $wen = 'j' ) {
	$aus = array();
	foreach ( dct_gladbacher() as $e ) {
		if ( in_array( $jahr, $e[ $wen ], true ) ) {
			$jahre = dct_gladbacher_alter( $e['g'], $jahr . '-08-01' );
			$aus[] = array( $e, $jahre, min( $e['alle'] ) === $jahr, null === $jahre ? 0 : (int) date_diff( date_create( $e['g'] ), date_create( $jahr . '-08-01' ) )->days );
		}
	}
	usort( $aus, fn( $a, $b ) => array( $b[0]['sp'], $a[0]['id'] ) <=> array( $a[0]['sp'], $b[0]['id'] ) );
	return $aus;
}

/** Wie alt der Kader im Schnitt war, für jede fertige Spielzeit seit 1965. */
function dct_mannschaft_schnitte() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_profil_zeiten() as $z ) {
			$tage = empty( $z['neu'] ) ? array_filter( array_column( dct_mannschaft( $z['jahr'] ), 3 ) ) : array();
			if ( count( $tage ) > 10 ) {
				$aus[ $z['jahr'] ] = array_sum( $tage ) / count( $tage ) / 365.25;
			}
		}
		ksort( $aus );
	}
	return $aus;
}

/** Wo dieser Kader unter allen seit 1965 steht, als Satz. */
function dct_mannschaft_rang( $jahr ) {
	$alle = array_map( fn( $s ) => round( $s, 1 ), dct_mannschaft_schnitte() );
	$jung = count( array_filter( $alle, fn( $s ) => $s < $alle[ $jahr ] ) );
	$alt  = count( array_filter( $alle, fn( $s ) => $s > $alle[ $jahr ] ) );
	$nur  = fn( $n ) => $n ? 'nur in ' . ( 1 === $n ? 'einer anderen Spielzeit' : dct_zahlwort( $n ) . ' anderen Spielzeiten' ) : 'nie';
	if ( min( $jung, $alt ) < 10 ) {
		return ( $jung < $alt ? 'Jünger' : 'Älter' ) . ' war der Kader seit 1965 ' . $nur( min( $jung, $alt ) ) . '.';
	}
	return 'In ' . dct_zahlwort( $jung ) . ' Spielzeiten seit 1965 war der Kader jünger, in ' . dct_zahlwort( $alt ) . ' älter.';
}

/** Der Altersschnitt aller Spielzeiten als Punkte, die eigene hervorgehoben. Was er sagt, steht im Satz daneben. */
function dct_mannschaft_punkte( $jahr ) {
	$alle  = dct_mannschaft_schnitte();
	$unten = (int) floor( min( $alle ) );
	$oben  = (int) ceil( max( $alle ) );
	$erst  = array_key_first( $alle );
	$weit  = max( 1, array_key_last( $alle ) - $erst );
	$html  = '';
	foreach ( $alle as $j => $s ) {
		$html .= '<i' . ( $j === $jahr ? ' class="ist-hier"' : '' ) . ' style="--x:' . round( ( $j - $erst ) / $weit, 4 ) . ';--y:' . round( ( $s - $unten ) / ( $oben - $unten ), 3 ) . '"></i>';
	}
	return '<div class="altersband" aria-hidden="true"><p>So alt war der Kader im Schnitt in jeder Spielzeit, grün ist ' . dct_zeit_name( $jahr ) . '</p><div>' . $html . '<b>' . $oben . '</b><b>' . $unten . '</b></div><p><span>' . dct_zeit_name( $erst ) . '</span><span>' . dct_zeit_name( array_key_last( $alle ) ) . '</span></p></div>';
}

/** Wie ein Verein damals hieß: Bierhoff ging 1990 zu Austria Salzburg, nicht zu Red Bull. In den Daten steht immer der heutige Name. */
function dct_verein_damals( $verein, $jahr ) {
	$alt = array( 'KFC Uerdingen 05' => array( 1995, 'Bayer 05 Uerdingen' ), 'FC Red Bull Salzburg' => array( 2005, 'Austria Salzburg' ), 'Rot Weiss Ahlen' => array( 2006, 'LR Ahlen' ) )[ $verein ] ?? null;
	return $alt && $jahr && $jahr < $alt[0] ? $alt[1] : $verein;
}

/** Der Verein vor oder nach einer Gladbacher Zeit, ohne zweite Mannschaften. Wer nur geliehen war, kam von seinem Verein und ging dorthin zurück. Zurück kommt array( Verein, Jahr, geliehen ), fehlt der Verein in den Daten, ist er leer. */
function dct_mannschaft_verein( $e, $jahr, $neu ) {
	$zeit  = array_filter( $e['z'], fn( $z ) => in_array( $neu ? $z[0] : $z[1], array( $jahr, $jahr + 1 ), true ) );
	$z     = $neu ? reset( $zeit ) : end( $zeit );
	$von   = $z && isset( $e['lv'] ) && $e['lv'][1] === $z[0] && ( $neu || $e['lv'][3] ) ? $e['lv'][0] : '';
	if ( $von || ( $neu && $z && isset( $e['kam'][ $z[0] ] ) ) ) {
		return array( $von ? $von : $e['kam'][ $z[0] ], $z[ $neu ? 0 : 1 ], (bool) $von ); // Von Hand geprüft, wo die Stationen allein in die Irre führen.
	}
	$alle  = array_filter( $z ? $e['v'] : array(), fn( $v ) => ! $v[5] && ! str_ends_with( $v[0], ' II' ) && ! str_contains( $v[0], 'Mönchengladbach' ) );
	$leihe = array_filter( $alle, fn( $v ) => $v[1] < $z[0] && $v[2] && $z[1] && $v[2] > $z[1] );
	$da    = $leihe ? $leihe : array_filter( $alle, fn( $v ) => $neu ? $v[1] < $z[0] && ( ! $v[2] || $v[2] >= $z[0] - 1 ) : $v[1] >= $z[1] && $v[1] <= $z[1] + 1 );
	usort( $da, fn( $a, $b ) => $neu || $leihe ? array( $b[1], $b[2] ) <=> array( $a[1], $a[2] ) : $a[1] <=> $b[1] );
	return array( $da ? $da[0][0] : '', $z ? $z[ $neu ? 0 : 1 ] : null, (bool) $leihe );
}

/** Wer neu kam und wer danach ging: je array( Eckdaten, Verein, Jahr, geliehen ), die mit den meisten Spielen zuerst. */
function dct_mannschaft_wechsel( $jahr ) {
	$aus = array( array(), array() );
	foreach ( dct_mannschaft( $jahr, 'alle' ) as $x ) {
		foreach ( array( $jahr - 1, $jahr + 1 ) as $i => $nachbar ) {
			if ( ! in_array( $nachbar, $x[0]['alle'], true ) ) {
				$aus[ $i ][] = array( $x[0], ...dct_mannschaft_verein( $x[0], $jahr, 0 === $i ) );
			}
		}
	}
	return $aus;
}

/** Kamen und gingen als zwei Listen. Wer ohne Verein in den Daten steht, kommt in einen Satz darunter. */
function dct_mannschaft_wechsel_html( $jahr ) {
	$html = '';
	foreach ( dct_mannschaft_wechsel( $jahr ) as $i => $alle ) {
		$mit  = array_filter( $alle, fn( $x ) => '' !== $x[1] );
		$ohne = array_filter( $alle, fn( $x ) => '' === $x[1] );
		// Wer vorher in der zweiten Mannschaft spielte, kam aus dem eigenen Verein.
		$haus = $i ? array() : array_filter( $ohne, fn( $x ) => $x[2] && array_filter( $x[0]['v'], fn( $v ) => str_contains( $v[0], 'Mönchengladbach' ) && $v[1] <= $x[2] ) );
		$wer  = fn( $liste ) => dct_aufzaehlung( array_map( fn( $x ) => dct_gladbacher_link( $x[0] ), array_values( $liste ) ) );
		$rest = array_diff_key( $ohne, $haus );
		if ( ! $alle ) {
			continue;
		}
		$html .= '<div><h3>' . ( $i ? 'Danach weg' : 'Neu im Kader' ) . '</h3>';
		if ( $mit ) {
			$html .= '<ul role="list">' . implode( '', array_map( fn( $x ) => '<li><p>' . dct_gladbacher_link( $x[0] ) . '</p><span><span class="screen-reader-text">' . ( $i ? 'zu: ' : 'von: ' ) . '</span>' . esc_html( dct_verein_damals( $x[1], $x[2] ) . ( $x[3] ? ( $i ? ', Leihe zu Ende' : ', geliehen' ) : '' ) ) . '</span></li>', $mit ) ) . '</ul>';
		}
		$html .= $haus ? '<p class="saisonkader__ohne">Aus dem eigenen Verein: ' . $wer( $haus ) . '.</p>' : '';
		$html .= $rest ? '<p class="saisonkader__ohne">' . ( $mit || $haus ? 'Außerdem ' : '' ) . $wer( $rest ) . '.</p>' : '';
		$html .= '</div>';
	}
	return $html ? '<div class="saisonkader__wechsel" id="z-wechsel">' . $html . '</div>' : '';
}

/** Die Namen als Listenpunkte nach Mannschaftsteil, wer ein Gesicht hat zuerst: array( 'Tor' => html, … ), leere Teile fehlen. $alle aus dct_mannschaft(). Mit $jahr steht bei Porträts aus einer ganz anderen Zeit das Jahr. */
function dct_mannschaft_gruppen( $alle, $jahr = 0 ) {
	$teile = array( 'Tor' => '', 'Abwehr' => '', 'Mittelfeld' => '', 'Sturm' => '' );
	$bild  = fn( $x ) => dct_lager_gesicht( $x[0]['id'] );
	usort( $alle, fn( $a, $b ) => (bool) $bild( $b ) <=> (bool) $bild( $a ) );
	// Hat ein gutes Drittel ein Gesicht, bekommen die anderen ihren Anfangsbuchstaben, sonst stünden die Namen mal eingerückt und mal nicht.
	$viele = 3 * count( array_filter( $alle, $bild ) ) >= count( $alle );
	foreach ( $alle as $x ) {
		$da   = $bild( $x );
		$g    = $viele ? dct_lager_gesicht_immer( $x[0] ) : $da;
		$foto = $jahr && $da ? dct_lager_gesicht_foto( $x[0]['id'] )['jahr'] : 0;
		$nr   = $jahr ? array_keys( array_filter( dct_nummern_leute()[ $x[0]['id'] ] ?? array(), fn( $j ) => in_array( $jahr, $j, true ) ) ) : array();
		$dazu = implode( ', ', array_filter( array( $nr ? "Nr.\u{a0}$nr[0]" : '', null === $x[1] ? '' : $x[1] . ' Jahre', $x[2] ? 'neu' : '', $foto && abs( $foto - $jahr ) > 12 ? "Foto\u{a0}von\u{a0}" . $foto : '' ) ) );
		$teile[ $x[0]['p'] && isset( $teile[ $x[0]['p'] ] ) ? $x[0]['p'] : 'Mittelfeld' ] .= '<li' . ( $g ? ' class="hat-gesicht"' : '' ) . '>' . $g . '<p>' . dct_gladbacher_link( $x[0] ) . ( $dazu ? '<small>' . esc_html( $dazu ) . '</small>' : '' ) . '</p></li>';
	}
	return array_filter( $teile );
}

/** Der Abschnitt mit dem Kader: Porträts, soweit es freie gibt, das Alter und der Trainer. */
function dct_mannschaft_html( $z ) {
	$alle = empty( $z['neu'] ) ? dct_mannschaft( $z['jahr'] ) : array(); // Den heutigen Kader zeigt die Seite „Kader“.
	$alt  = array_filter( $alle, fn( $x ) => null !== $x[1] );
	if ( ! isset( dct_mannschaft_schnitte()[ $z['jahr'] ] ) ) {
		return '';
	}
	usort( $alt, fn( $a, $b ) => $b[0]['g'] <=> $a[0]['g'] );
	$jung  = $alt[0];
	$lang  = end( $alt );
	$bank = array();
	foreach ( dct_trainer_spiele() as $s ) {
		if ( $s['saison'] === $z['jahr'] ) {
			$bank[ dct_trainer_liste()[ $s['trainer'] ][0] ] = true;
		}
	}
	$html = '';
	foreach ( dct_mannschaft_gruppen( $alle, $z['jahr'] ) as $name => $liste ) {
		$html .= '<div><h3>' . $name . '</h3><ul role="list">' . $liste . '</ul></div>';
	}
	if ( $bank ) {
		$html .= '<div class="saisonkader__bank"><h3>' . ( count( $bank ) > 1 ? 'Die Trainer' : 'Trainer' ) . '</h3><ul role="list">';
		foreach ( array_keys( $bank ) as $wer ) {
			$g     = dct_lager_gesicht_trainer( $wer, $z['jahr'] );
			$url   = dct_bank_url( $wer );
			$html .= '<li' . ( $g ? ' class="hat-gesicht"' : '' ) . '>' . $g . '<p>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $wer ) . '</a>' : esc_html( $wer ) ) . '</p></li>';
		}
		$html .= '</ul></div>';
	}
	$leihe  = array_values( array_filter( dct_mannschaft( $z['jahr'], 'alle' ), fn( $x ) => isset( $x[0]['a'][ $z['jahr'] ] ) ) );
	$leihe  = array_map( fn( $x ) => dct_gladbacher_link( $x[0] ) . ' (' . esc_html( $x[0]['a'][ $z['jahr'] ] ) . ')', $leihe );
	$mittel = number_format( dct_mannschaft_schnitte()[ $z['jahr'] ], 1, ',', '.' );
	return '<section class="saisonkader" aria-labelledby="z-mannschaft"><div class="saisonkader__kopf"><div><h2 class="ueberschrift" id="z-mannschaft">' . esc_html( 'Der Kader: ' . count( $alle ) . ' Mann, im Schnitt ' . $mittel . ' Jahre alt' ) . '</h2><p>'
		. esc_html( dct_mannschaft_rang( $z['jahr'] ) . ' Der Jüngste war ' . $jung[0]['n'] . ' mit ' . $jung[1] . ', der Älteste ' . $lang[0]['n'] . ' mit ' . $lang[1] . '.' ) . '</p></div>' . dct_mannschaft_punkte( $z['jahr'] ) . '</div><div class="saisonkader__teile">' . $html . '</div>' . ( $leihe ? '<p class="saisonkader__ohne">Die ganze Saison ausgeliehen ' . ( 1 === count( $leihe ) ? 'war ' : 'waren ' ) . dct_aufzaehlung( $leihe ) . '.</p>' : '' ) . dct_mannschaft_wechsel_html( $z['jahr'] ) . '<p class="klein">'
		. 'Alter am 1. August. Hier stehen alle, die in dieser Saison zum Kader gehörten und irgendwann ein Pflichtspiel für Gladbach machten. Daten: Wikidata (CC0) und Wikipedia.' . dct_lager_portraet_satz() . '</p>'
		. ( dct_seite_url( 'gladbacher' ) ? '<p><a class="pfeil" href="' . esc_url( dct_seite_url( 'gladbacher' ) ) . '">Alle Gladbacher</a></p>' : '' ) . '</section>';
}
