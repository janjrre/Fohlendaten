<?php
/**
 * Jedes Elfmeterschießen Schuss für Schuss: als Leiter auf der Spielseite, als Punkte auf „Pokal und Europa“ und mit
 * [elfmeterschiessen] als Liste zum Aufklappen in einem Beitrag.
 *
 * daten/elfmeter.json, je Spiel unter dem Tag: „ab“ (1 Gladbach schoss zuerst, 0 der Gegner, null: nicht überliefert) und
 * „s“, die Schüsse in ihrer Reihenfolge: 1 für Gladbach oder 0, Name, 1 drin oder 0, was sonst geschah (gehalten, Pfosten, …),
 * dazu bei manchen „satz“.
 * Gebaut wird die Datei mit werkzeuge/elfmeter.py, das auch prüft, ob die Summen zum Ergebnis passen.
 */
defined( 'ABSPATH' ) || exit;

function dct_elfer_daten() {
	static $d = null;
	return $d ??= wp_json_file_decode( get_template_directory() . '/daten/elfmeter.json', array( 'associative' => true ) )['spiele'] ?? array();
}

/**
 * Die Schüsse eines Spiels, null ohne Liste. Der Tag ist die Zeit aus dct_pokal() oder von einem Spielzettel.
 */
function dct_elfer( $zeit ) {
	return dct_elfer_daten()[ dct_tag( $zeit ) ] ?? null;
}

/** „vorbei“, „gehalten“, „an den Pfosten“. Wo keine Quelle mehr sagt, nur „vergeben“. */
function dct_elfer_wort( $schuss ) {
	$worte = array( 'Pfosten' => 'an den Pfosten', 'Latte' => 'an die Latte', 'drüber' => 'drüber' );
	return $schuss[2] ? '' : ( $worte[ $schuss[3] ?? '' ] ?? ( ( $schuss[3] ?? '' ) ?: 'vergeben' ) );
}

/**
 * Zwei Reihen Bälle, oben Gladbach, unten der Gegner. Ein voller Ball war drin. Nur zum Ansehen, die Zahlen stehen daneben.
 */
function dct_elfer_punkte( $spiel ) {
	$html = '';
	foreach ( array( 1, 0 ) as $wer ) {
		$html .= '<span' . ( $wer ? ' class="ist-wir"' : '' ) . '>' . implode( '', array_map( fn( $s ) => $s[2] ? '<i></i>' : '<i class="ist-daneben"></i>', array_filter( $spiel['s'], fn( $s ) => $s[0] === $wer ) ) ) . '</span>';
	}
	return '<span class="baelle" aria-hidden="true">' . $html . '</span>';
}

/** Ein Gladbacher Schütze mit Link auf seine Seite. Max Eberl traf in keinem Spiel, steht also nicht bei den Torschützen, aber im Kader. */
function dct_elfer_schuetze( $nach, $jahr ) {
	$html = dct_torseite_name( $nach, $jahr );
	$wer  = str_contains( $html, '<a ' ) ? array() : array_values( array_filter( dct_gladbacher(), fn( $e ) => in_array( (int) $jahr, $e['j'], true ) && str_ends_with( mb_strtolower( $e['n'] ), ' ' . mb_strtolower( $nach ) ) ) );
	return 1 === count( $wer ) ? dct_gladbacher_link( $wer[0], $nach ) : $html;
}

/**
 * Die Leiter: je Runde eine Zeile, links Gladbach, rechts der Gegner, dazwischen der Stand nach der Runde. $jahr: die Spielzeit, für die Links der Schützen.
 */
function dct_elfer_leiter( $spiel, $gegner, $jahr = 0 ) {
	$runden = array();
	foreach ( array( 1, 0 ) as $wer ) {
		$nr = 0;
		foreach ( $spiel['s'] as $i => $s ) {
			if ( $s[0] === $wer ) {
				$runden[ $nr++ ][ $wer ] = $s + array( 'nr' => $i );
			}
		}
	}
	// Auf den schmalsten Handys brauchen sehr lange Namen eine Stelle zum Trennen.
	$lang  = array( 'Karl-' => "Karl-\u{200b}", 'Schriewersmann' => "Schriewers\u{ad}mann", 'Tausendpfund' => "Tausend\u{ad}pfund", 'Schittenhelm' => "Schitten\u{ad}helm", 'Kılıçarslan' => "Kılıç\u{ad}arslan" );
	$zelle = function ( $s, $wer ) use ( $lang, $jahr ) {
		if ( ! $s ) {
			return '<td class="' . ( $wer ? 'ist-wir' : 'ist-die' ) . ' ist-leer"></td>';
		}
		$wort = dct_elfer_wort( $s );
		return '<td class="' . ( $wer ? 'ist-wir' : 'ist-die' ) . ( $s[2] ? '' : ' ist-daneben' ) . '" style="--k:' . (int) $s['nr'] . '"><i aria-hidden="true"></i><span>' . strtr( $wer && $jahr ? dct_elfer_schuetze( $s[1], $jahr ) : esc_html( $s[1] ), $lang ) . ( $wort ? '<small>' . esc_html( $wort ) . '</small>' : '<small class="screen-reader-text">, drin</small>' ) . '</span></td>';
	};
	$html = '';
	$wir  = 0;
	$die  = 0;
	$klar = null !== $spiel['ab'];
	foreach ( $runden as $r ) {
		$wir  += $r[1][2] ?? 0;
		$die  += $r[0][2] ?? 0;
		$html .= '<tr>' . $zelle( $r[1] ?? null, 1 ) . ( $klar ? '<th scope="row">' . $wir . ':' . $die . '</th>' : '<td></td>' ) . $zelle( $r[0] ?? null, 0 ) . '</tr>';
	}
	$satz = $klar ? ( $spiel['ab'] ? 'Gladbach' : $gegner ) . ' schoss zuerst.' : 'In welcher Reihenfolge geschossen wurde, geht aus der Quelle nicht hervor.';
	$satz = trim( ( $spiel['satz'] ?? '' ) . ' ' . $satz );
	return '<table class="elfertafel"><thead><tr><th scope="col">Gladbach</th><th scope="col"><span class="screen-reader-text">Stand</span></th><th scope="col">' . esc_html( $gegner ) . '</th></tr></thead><tbody>' . $html . '</tbody></table><p class="elfertafel__satz">' . dct_namen_satz( $satz ) . '</p>';
}

/**
 * Wie viele Schüsse drin waren: array( Gladbach drin, Gladbach alle, Gegner drin, Gegner alle ).
 */
function dct_elfer_quote() {
	$q = array( 0, 0, 0, 0 );
	foreach ( dct_elfer_daten() as $spiel ) {
		foreach ( $spiel['s'] as $s ) {
			$q[ $s[0] ? 0 : 2 ] += $s[2];
			++$q[ $s[0] ? 1 : 3 ];
		}
	}
	return $q;
}

/**
 * [elfmeterschiessen titel="…" quelle="…"]: alle Elfmeterschießen, jedes zum Aufklappen.
 */
add_shortcode( 'elfmeterschiessen', function ( $a ) {
	$a    = shortcode_atts( array( 'titel' => '', 'unterzeile' => '', 'quelle' => '' ), $a, 'elfmeterschiessen' );
	$html = '';
	foreach ( dct_pokal_elfmeter() as $s ) {
		$spiel = dct_elfer( $s['datum'] );
		$runde = ( 'DFB-Pokal' === $s['wett'] ? '' : 'Europapokal, ' ) . $s['runde'];
		$kopf  = '<span class="elferliste__jahr">' . esc_html( wp_date( 'Y', $s['datum'] ) ) . '</span> <span class="elferliste__wer"><strong>' . esc_html( $s['gegner'] ) . '</strong> <small>' . esc_html( $runde ) . '</small></span> ' . ( $spiel ? dct_elfer_punkte( $spiel ) : '<span class="baelle"></span>' ) . ' <b>' . (int) $s['elfer'][0] . ':' . (int) $s['elfer'][1] . '</b>';
		$url   = dct_pokal_zettel_url( $s );
		$html .= '<li' . ( $s['elfer'][0] > $s['elfer'][1] ? ' class="ist-sieg"' : '' ) . '>' . ( $spiel
			? '<details><summary>' . $kopf . '</summary><div>' . dct_elfer_leiter( $spiel, $s['gegner'], dct_spielzeit_von( dct_tag( $s['datum'] ) ) ) . ( $url ? '<p><a class="pfeil" href="' . esc_url( $url ) . '">Das ganze Spiel</a></p>' : '' ) . '</div></details>'
			: '<p>' . $kopf . '</p>' ) . '</li>';
	}
	return '<figure class="elferliste">' . ( $a['titel'] ? '<p class="elferliste__titel">' . esc_html( $a['titel'] ) . '</p>' : '' ) . ( $a['unterzeile'] ? '<p class="unterzeile">' . esc_html( $a['unterzeile'] ) . '</p>' : '' )
		. '<ul class="legende elferliste__legende" aria-hidden="true"><li><i class="ist-wir"></i>oben Gladbach</li><li><i></i>unten der Gegner</li><li><i class="ist-daneben"></i>nicht drin</li></ul><ol>' . $html . '</ol>' . ( $a['quelle'] ? '<figcaption>' . esc_html( 'Quelle: ' . $a['quelle'] ) . '</figcaption>' : '' ) . '</figure>';
} );
