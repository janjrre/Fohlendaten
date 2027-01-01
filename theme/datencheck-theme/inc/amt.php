<?php
/**
 * Seite „Präsidenten und Manager“: wer den Verein seit 1948 führt, wer die Spieler holt und was auf dem Trikot steht.
 * Quellen: Wikipedia, „Borussia Mönchengladbach/Namen und Zahlen“ und die Artikel über die Personen. Trikotsponsoren und Ausrüster gegen Football Kit Archive geprüft,
 * der Wechsel von Jever zu Kyocera am 1. Januar 2005 steht beim Unternehmen selbst.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Die Präsidenten, der heutige zuerst. „zeit“ sind Paare array( erster Tag, letzter Tag ), JJJJMMTT oder nur das Jahr, 0 heißt bis heute.
 * „wer“ ist die Seite des Gladbachers, wenn er hier gespielt hat.
 */
function dct_amt_praesidenten() {
	$p = fn( $name, $zeit, $satz, $wer = '' ) => compact( 'name', 'zeit', 'satz', 'wer' );
	return array(
		$p( 'Rainer Bonhof', array( array( 20240319, 0 ) ), 'Mit 18 kam er als Stürmer, mit 71 wurde er Präsident. Dazwischen wurde er mit Gladbach viermal Meister und 1974 Weltmeister, und ab November 1998 war er zehn Monate lang Trainer.', 'rainer-bonhof' ),
		$p( 'Rolf Königs', array( array( 20040406, 20240319 ) ), 'Als er anfing, hatte der Verein mehr als 20 Millionen Euro Schulden. In seiner Amtszeit wurden sie abgebaut. Seit April 2024 ist er Ehrenpräsident.' ),
		$p( 'Adalbert Jordan', array( array( 19990908, 20040327 ) ), 'Der Bauunternehmer trieb den Bau des neuen Stadions voran. Er starb im März 2004, vier Monate vor der Eröffnung. Eine Straße am Borussia-Park heißt nach ihm.' ),
		$p( 'Wilfried Jacobs', array( array( 19971001, 19990908 ) ), 'Im Hauptberuf leitete er die AOK Rheinland. Gut drei Monate nach dem Abstieg bat er darum, das Amt aus beruflichen Gründen abgeben zu dürfen.' ),
		$p( 'Karl-Heinz Drygalsky', array( array( 19920827, 19970930 ) ), 'Zwanzig Jahre lang brachte er als Konditionstrainer die Mannschaften von Weisweiler bis Gelsdorf in Form. Danach wählte ihn der Verein zum Präsidenten. Nach mehreren Auseinandersetzungen mit Manager Rüssmann hörte er auf.' ),
		$p( 'Helmut Beyer', array( array( 19620425, 19920717 ) ), 'Der Sohn eines Textilfabrikanten hatte einen Grundsatz: nie mehr ausgeben, als hereinkommt. Acht von zehn Titeln holte Gladbach in seinen dreißig Jahren. Als im Juli 1992 Manager Rüssmann beurlaubt wurde, trat er neun Tage später zurück.' ),
		$p( 'Udo Schulten', array( array( 1961, 19620425 ) ), 'Er blieb eine Saison. Gladbach wurde Dreizehnter der Oberliga West.' ),
		$p( 'Paul Wernecke', array( array( 1957, 1961 ) ), 'In seine Zeit fällt der erste deutschlandweite Titel: Im Oktober 1960 gewann Gladbach den Pokal.' ),
		$p( 'Theo Grams', array( array( 1953, 1954 ) ), 'Ein Jahr lang Präsident, dann übernahm wieder sein Vorgänger.' ),
		$p( 'Edmund Pulheim', array( array( 1954, 1957 ), array( 1948, 1953 ) ), 'Der erste Präsident nach dem Krieg. In den zwanziger Jahren hatte er selbst für Gladbach gespielt. 1949 schloss sich der Verein unter ihm den Klubs an, die ihre Spieler bezahlen durften.', 'edmund-pulheim' ),
	);
}

/** Die Manager, der heutige zuerst. Sie hießen auch Sportdirektor, Geschäftsführer Sport oder Sportchef, die Aufgabe blieb dieselbe. */
function dct_amt_manager() {
	$m = fn( $name, $zeit, $satz, $wer = '', $jahre = '' ) => compact( 'name', 'zeit', 'satz', 'wer', 'jahre' );
	return array(
		$m( 'Rouven Schröder', array( array( 20251014, 0 ) ), 'Er kam aus Salzburg, zwei Wochen nach dem Rücktritt seines Vorgängers.' ),
		$m( 'Roland Virkus', array( array( 20220214, 20250930 ) ), 'Der Mönchengladbacher hatte seit 1990 im Nachwuchs des Vereins gearbeitet, bevor er auf Eberl folgte. Zwei Wochen nach der Trennung von Trainer Seoane trat er zurück. Seit Juli 2026 ist er wieder da und sucht für den Verein nach Trainern.' ),
		$m( 'Max Eberl', array( array( 20081019, 20220128 ) ), 'Gekommen war er 1999 als Rechtsverteidiger. Als Sportdirektor holte er 2011 Lucien Favre, und dreimal ging es in die Champions League. Im Januar 2022 hörte er erschöpft auf.', 'max-eberl' ),
		$m( 'Christian Ziege', array( array( 20070308, 20081018 ) ), 'Den Abstieg 2007 konnte er nicht mehr verhindern. Die Mannschaft, die er danach fast komplett neu zusammenstellte, stieg sofort wieder auf. Im Herbst darauf gab er den Posten ab und wurde Co-Trainer.', 'christian-ziege' ),
		$m( 'Peter Pander', array( array( 20050421, 20070308 ) ), 'Als Manager des VfL Wolfsburg hatte er 1995 das Pokalfinale gegen Gladbach 0:3 verloren. Zehn Jahre später kam er selbst.' ),
		$m( 'Christian Hochstätter', array( array( 19990201, 20050421 ) ), 'Sechzehn Jahre lang spielte er nur für Gladbach, danach war er sechs Jahre lang Sportdirektor.', 'christian-hochstaetter' ),
		$m( 'Edgar Walterscheidt', array( array( 19981201, 19990131 ) ), 'Er überbrückte zwei Monate, mitten in der ersten Abstiegssaison der Bundesligazeit.', '', '2 Monate' ),
		$m( 'Rolf Rüssmann', array( array( 19920903, 19981110 ), array( 19910115, 19920708 ) ), 'Im Juli 1992 beurlaubt, im September wieder eingestellt, eine Woche nach der Wahl des neuen Präsidenten. Er holte Heiko Herrlich, Patrik Andersson und Stefan Effenberg, und 1995 gewann die Mannschaft den Pokal.' ),
		$m( 'Helmut Grashoff', array( array( 1966, 19910115 ) ), 'Der Garngroßhändler spielte mit Präsident Beyer Skat. So kam er zur Borussia und wurde 1966 ihr erster Manager. Sein Buch über diese Jahre heißt „Meine launische Diva“. Nicht weit vom Stadion gibt es eine Helmut-Grashoff-Straße.', '', '25 Jahre' ),
	);
}

/** Was auf der Brust stand, das erste Trikot zuerst: Schriftzug, von, bis, was die Firma macht. */
function dct_amt_brust() {
	$b = fn( $wort, $von, $bis, $was, $zeit ) => compact( 'wort', 'von', 'bis', 'was', 'zeit' );
	return array(
		$b( 'erdgas', 19760701, 19800630, 'bezahlt von Ruhrgas', '1976 bis 1980' ),
		$b( 'Datsun', 19800701, 19830630, 'Autos aus Japan', '1980 bis 1983' ),
		$b( 'erdgas', 19830701, 19900630, 'noch einmal Ruhrgas', '1983 bis 1990' ),
		$b( 'Tuborg', 19900701, 19920630, 'Bier aus Dänemark', '1990 bis 1992' ),
		$b( 'Trigema', 19920701, 19940630, 'Sportkleidung', '1992 bis 1994' ),
		$b( 'Diebels', 19940701, 19970630, 'Altbier vom Niederrhein', '1994 bis 1997' ),
		$b( 'Belinea', 19970701, 20020630, 'Monitore für Computer', '1997 bis 2002' ),
		$b( 'Jever', 20020701, 20041231, 'Bier aus Friesland', '2002 bis 2004' ),
		$b( 'Kyocera', 20050101, 20090630, 'Drucker und Kopierer', '2005 bis 2009' ),
		$b( 'Postbank', 20090701, 20200630, 'eine Bank', '2009 bis 2020' ),
		$b( 'flatex', 20200701, 20240630, 'Aktienhandel im Netz', '2020 bis 2024' ),
		$b( 'Reuter', 20240701, 0, 'Bäder, aus Gladbach', 'seit 2024' ),
	);
}

/** Wer die Trikots liefert: Name, von, bis. */
function dct_amt_ausruester() {
	return array(
		array( 'Puma', 20180701, 0 ),
		array( 'Kappa', 20130701, 20180630 ),
		array( 'Lotto', 20030701, 20130630 ),
		array( 'Reebok', 19950701, 20030630 ),
		array( 'Asics', 19920701, 19950630 ),
		array( 'Puma', 19760701, 19920630 ),
	);
}

/** Zwei Tage, bei denen sich die Quellen nicht einig sind. Gerechnet wird mit dem Tag aus der Liste, auf der Seite steht es so. */
const DCT_AMT_ETWA = array( 19990131 => 'Ende Januar 1999', 19990201 => 'Anfang 1999' );

/** Ein Tag als Zahl JJJJMMTT. Wo nur das Jahr bekannt ist, zählt der 1. Juli, 0 ist heute. */
function dct_amt_tag( $tag ) {
	return $tag ? ( $tag < 10000 ? $tag * 10000 + 701 : $tag ) : dct_tag();
}

/** Jahre zwischen zwei Tagen, mit Nachkommastellen. */
function dct_amt_jahre( $von, $bis ) {
	$zeit = fn( $t ) => gmmktime( 12, 0, 0, intdiv( $t, 100 ) % 100, $t % 100, intdiv( $t, 10000 ) );
	return ( $zeit( dct_amt_tag( $bis ) ) - $zeit( dct_amt_tag( $von ) ) ) / DAY_IN_SECONDS / 365.25;
}

/** Nur die Jahre, die erste Amtszeit zuerst: „1991 bis 1992 und 1992 bis 1998“, „seit 2025“. */
function dct_amt_nur_jahre( $e ) {
	$jahr = fn( $tag ) => $tag < 10000 ? $tag : intdiv( $tag, 10000 );
	return dct_aufzaehlung( array_map( fn( $z ) => $z[1] ? $jahr( $z[0] ) . ' bis ' . $jahr( $z[1] ) : 'seit ' . $jahr( $z[0] ), array_reverse( $e['zeit'] ) ) );
}

/** „25. April 1962 bis 17. Juli 1992“, „1957 bis 1961“, „seit 19. März 2024“. */
function dct_amt_zeit( $paar ) {
	$sag = fn( $t ) => DCT_AMT_ETWA[ $t ] ?? ( $t < 10000 ? (string) $t : wp_date( 'j. F Y', gmmktime( 12, 0, 0, intdiv( $t, 100 ) % 100, $t % 100, intdiv( $t, 10000 ) ) ) );
	return $paar[1] ? $sag( $paar[0] ) . ' bis ' . $sag( $paar[1] ) : 'seit ' . $sag( $paar[0] );
}

/** Wie lange jemand im Amt war: array( „30“, „Jahre“ ). Unter fünf Jahren zählen auch halbe. */
function dct_amt_dauer( $e ) {
	if ( ! empty( $e['jahre'] ) ) {
		return explode( ' ', $e['jahre'] );
	}
	$jahre = array_sum( array_map( fn( $z ) => dct_amt_jahre( $z[0], $z[1] ), $e['zeit'] ) );
	$halbe = (int) ( $e['zeit'][0][1] ? round( $jahre * 2 ) : floor( $jahre * 2 ) );
	$zahl  = $jahre >= 5 ? (string) round( $jahre ) : intdiv( $halbe, 2 ) . ( $halbe % 2 ? '½' : '' );
	return array( $zahl, '1' === $zahl ? 'Jahr' : 'Jahre', $jahre );
}

/** Anker für eine Person auf der Seite. */
function dct_amt_anker( $name ) {
	return sanitize_title( dct_duell_kurz( $name ) );
}

/** Alle Trainer ab dieser Spielzeit als array( Name, kurz, von, bis ), der heutige zuerst. Vor 1964 sind nur die Spielzeiten bekannt. */
function dct_amt_trainer( $ab = 1949 ) {
	$aus = array();
	foreach ( dct_vorzeit_baenke() as $b ) {
		if ( $b['bis'] >= $ab && 1964 > $b['von'] ) {
			$kurz  = implode( ', ', array_map( fn( $w ) => dct_gladbacher_nach( array( 'n' => $w ) ), $b['wer'] ) );
			$aus[] = array( implode( ' und ', $b['wer'] ), $kurz, $b['von'] * 10000 + 701, 1963 === $b['bis'] ? 19640426 : ( $b['bis'] + 1 ) * 10000 + 630 );
		}
	}
	return array_reverse( array_merge( $aus, dct_trainer_liste() ) );
}

/** Die Trainer, die in diesen Zeiten mindestens drei Wochen auf der Bank saßen, der erste zuerst, jeder einmal. */
function dct_amt_trainer_in( $zeiten ) {
	$namen = array();
	foreach ( array_reverse( dct_amt_trainer( 1946 ) ) as $t ) {
		foreach ( $zeiten as $z ) {
			if ( dct_amt_jahre( max( $t[2], dct_amt_tag( $z[0] ) ), min( dct_amt_tag( $t[3] ), dct_amt_tag( $z[1] ) ) ) > 21 / 365 ) {
				foreach ( explode( ' und ', $t[0] ) as $wer ) {
					$id            = array_search( $wer, array_column( dct_gladbacher(), 'n', 'id' ), true );
					$url           = dct_bank_url( $wer ) ?: ( $id ? dct_gladbacher_url( $id ) : '' );
					$kurz          = esc_html( count( explode( ' und ', $t[0] ) ) > 1 ? dct_gladbacher_nach( array( 'n' => $wer ) ) : $t[1] );
					$namen[ $wer ] = $url ? '<a href="' . esc_url( $url ) . '">' . $kurz . '</a>' : $kurz;
				}
			}
		}
	}
	return array_values( $namen );
}

/** Auf- und Abstiege seit 1949: array( Tag, „Aufstieg“ oder „Abstieg“ ). Den Abstieg 1957 lassen wir weg, in dem Sommer wechselte auch der Präsident. */
function dct_amt_wege() {
	$aus = array( array( 19500630, 'Aufstieg' ), array( 19510531, 'Abstieg' ), array( 19520531, 'Aufstieg' ), array( 19580531, 'Aufstieg' ), array( 19650630, 'Aufstieg' ) );
	$vor = 1;
	foreach ( dct_profil_zeiten() as $z ) {
		if ( $z['liga'] !== $vor ) {
			$aus[] = array( $z['jahr'] * 10000 + 531, $z['liga'] > $vor ? 'Abstieg' : 'Aufstieg' );
		}
		$vor = $z['liga'];
	}
	return $aus;
}

/** „Meister 1970 und 1971“, „Abstieg 1999“ … aus einer oder mehreren Amtszeiten. */
function dct_amt_erfolge( $zeiten ) {
	$jahre = array();
	foreach ( array_merge( dct_titel_liste(), dct_amt_wege() ) as $e ) {
		foreach ( $zeiten as $z ) {
			if ( $e[0] >= dct_amt_tag( $z[0] ) && $e[0] <= dct_amt_tag( $z[1] ) ) {
				$jahre[ $e[1] ][] = intdiv( $e[0], 10000 );
			}
		}
	}
	$aus   = array();
	$erst  = ( $jahre['Abstieg'][0] ?? 9999 ) < ( $jahre['Aufstieg'][0] ?? 0 );
	foreach ( array_merge( array( 'Meister', 'Pokalsieger', 'UEFA-Cup-Sieger' ), $erst ? array( 'Abstieg', 'Aufstieg' ) : array( 'Aufstieg', 'Abstieg' ) ) as $was ) {
		if ( isset( $jahre[ $was ] ) ) {
			$aus[ $was ] = $was . ' ' . dct_aufzaehlung( $jahre[ $was ] );
		}
	}
	return $aus;
}

/** Amtszeiten als Sekunden, vom Anfang des ersten bis zum Ende des letzten Tages. Das spart bei tausenden Toren das Umrechnen jedes Datums. */
function dct_amt_sekunden( $zeiten ) {
	return array_map( fn( $z ) => array( ( new DateTimeImmutable( (string) dct_amt_tag( $z[0] ), wp_timezone() ) )->getTimestamp(), ( new DateTimeImmutable( dct_amt_tag( $z[1] ) . ' 23:59:59', wp_timezone() ) )->getTimestamp() ), $zeiten );
}

/** Punkte je Bundesligaspiel in einer oder mehreren Amtszeiten, mit drei Punkten für einen Sieg. array( Spiele, Schnitt ), Schnitt null unter 30 Spielen. */
function dct_amt_schnitt( $zeiten ) {
	$n = 0;
	$p = 0;
	foreach ( dct_amt_sekunden( $zeiten ) as $z ) {
		foreach ( dct_trainer_spiele() as $s ) {
			if ( 1 === $s['liga'] && $s['datum'] >= $z[0] && $s['datum'] <= $z[1] ) {
				++$n;
				$p += $s['punkte'];
			}
		}
	}
	return array( $n, $n < 30 ? null : $p / $n );
}

/** Ein Eintrag in den beiden Listen. */
function dct_amt_eintrag( $e ) {
	$dauer   = dct_amt_dauer( $e );
	$jahre   = $dauer[2] ?? ( 'Jahre' === $dauer[1] ? (int) $dauer[0] : 0 );
	$da      = '' !== $e['wer'] && isset( dct_gladbacher()[ $e['wer'] ] );
	$bild    = dct_lager_gesicht_trainer( $e['name'], intdiv( dct_amt_tag( $e['zeit'][0][0] ), 10000 ) );
	$erfolge = dct_amt_erfolge( $e['zeit'] );
	$trainer = dct_amt_trainer_in( $e['zeit'] );
	$wert    = dct_amt_schnitt( $e['zeit'] );
	$zahlen  = '';
	$war     = array( $e['name'] => true );
	if ( $erfolge ) {
		$zahlen .= '<div><dt>' . ( array_diff( array_keys( $erfolge ), array( 'Aufstieg', 'Abstieg' ) ) ? 'Erfolge' : 'In der Zeit' ) . '</dt><dd>' . esc_html( implode( ', ', $erfolge ) ) . '</dd></div>';
	}
	if ( $trainer ) {
		$zahlen .= '<div><dt>' . ( count( $trainer ) > 1 ? count( $trainer ) . "\u{a0}Trainer" : 'Trainer' ) . '</dt><dd>' . dct_aufzaehlung( $trainer ) . '</dd></div>';
	}
	if ( $wert[0] ) {
		$zahlen .= '<div><dt>Bundesliga</dt><dd>' . esc_html( null === $wert[1] ? dct_menge( $wert[0], 'Spiel', 'Spiele' ) . ', zu wenige für einen Schnitt' : number_format( $wert[1], 2, ',', '.' ) . ' Punkte je Spiel' ) . '</dd></div>';
	}
	return '<li id="' . esc_attr( dct_amt_anker( $e['name'] ) ) . '" tabindex="-1"' . ( $bild ? ' class="hat-gesicht"' : '' ) . ' style="--j:' . round( min( 30, $jahre ), 1 ) . '"><p class="amt__dauer"><b>' . esc_html( $dauer[0] ) . '</b> <span>' . esc_html( $dauer[1] ) . '</span></p>'
		. '<div class="amt__wer"><h3>' . ( $da ? dct_gladbacher_link( dct_gladbacher()[ $e['wer'] ], $e['name'] ) : esc_html( $e['name'] ) ) . '</h3><p class="amt__zeit">' . esc_html( implode( ' und ', array_map( 'dct_amt_zeit', array_reverse( $e['zeit'] ) ) ) ) . '</p>'
		. '<p>' . dct_namen_absatz( esc_html( $e['satz'] ), $war ) . '</p><dl>' . $zahlen . '</dl></div>' . $bild . '</li>';
}

/* ---------- Der Bohrkern ---------- */

/** Ein Stück im Bohrkern: wo es anfängt und wie dick es ist, in Spielzeiten von oben. */
function dct_amt_schicht( $von, $bis, $oben, $unten ) {
	$lage = fn( $t ) => $oben + 1 - ( intdiv( $t, 10000 ) + ( gmmktime( 12, 0, 0, intdiv( $t, 100 ) % 100, $t % 100, 2001 ) - gmmktime( 12, 0, 0, 7, 1, 2001 ) ) / DAY_IN_SECONDS / 365 );
	$o    = $bis ? max( 0, $lage( dct_amt_tag( $bis ) ) ) : 0;
	$u    = min( $oben - $unten + 1, $lage( dct_amt_tag( $von ) ) );
	return $u > $o ? array( round( $o, 2 ), round( $u - $o, 2 ) ) : null;
}

/**
 * Eine Spalte. Jedes Stück: array( von, bis, kurzer Name, voller Name, Adresse, Jahre ). Ganz kurze Zeiten bekommen kleine Schrift, unter fünf Monaten bleibt
 * der Kasten leer und verrät den Namen erst mit der Maus. $leer erklärt, warum unten nichts mehr kommt, und steht dort, wo es keine bunten Streifen trifft.
 */
function dct_amt_spalte( $titel, $klasse, $stuecke, $oben, $unten, $leer = '', $ab = 0 ) {
	$html = '';
	$tief = 0;
	foreach ( $stuecke as $s ) {
		$w = dct_amt_schicht( $s[0], $s[1], $oben, $unten );
		if ( ! $w ) {
			continue;
		}
		$tief  = max( $tief, $w[0] + $w[1] );
		$vorn  = str_ends_with( $s[3], $s[2] ) && $s[3] !== $s[2] ? '<span class="screen-reader-text">' . esc_html( substr( $s[3], 0, -strlen( $s[2] ) ) ) . '</span>' : '';
		$name  = $vorn . esc_html( $s[2] );
		$kurz  = $w[1] < .72 ? ( $w[1] < .42 ? 'screen-reader-text' : 'ist-flach' ) : '';
		$html .= '<li' . ( $s[1] ? '' : ' class="ist-jetzt"' ) . ( $kurz ? ' title="' . esc_attr( $s[3] . ', ' . $s[5] ) . '"' : '' ) . ' style="--o:' . $w[0] . ';--h:' . $w[1] . '"><p' . ( $kurz ? ' class="' . $kurz . '"' : '' ) . '>' . ( $s[4] && $w[1] >= .9 ? '<a href="' . esc_url( $s[4] ) . '">' . $name . '</a>' : $name ) . ' <small' . ( $w[1] < 1.9 ? ' class="screen-reader-text"' : '' ) . '>' . esc_html( $s[5] ) . '</small></p></li>';
	}
	$rest = $oben - $unten + 1 - $tief;
	$html .= '' !== $leer && $rest > 3 ? '<li class="ist-leer" style="--o:' . round( $tief, 2 ) . ';--h:' . round( $rest, 2 ) . '"><p style="--l:' . ( $ab ? max( 0, round( $oben - $ab - $tief ) ) : 0 ) . '">' . esc_html( $leer ) . '</p></li>' : '';
	return '<div class="kern__spalte kern__spalte--' . $klasse . '"><h2 class="screen-reader-text">' . esc_html( $titel ) . '</h2><ol>' . $html . '</ol></div>';
}

/** Alle Spielzeiten seit 1949 untereinander, die neueste oben, darüber die Amtszeiten nach Datum. */
function dct_amt_kern_html() {
	$zeiten = array();
	foreach ( dct_vorzeit() as $v ) {
		$zeiten[ $v[0] ] = array( $v[2], 'Oberliga West' === $v[1] ? 1 : 2, 1960 === $v[0] ? array( 'Pokalsieger' ) : array() );
	}
	foreach ( dct_profil_zeiten() as $z ) {
		$zeiten[ $z['jahr'] ] = array( $z['platz'], $z['liga'], $z['titel'] );
	}
	krsort( $zeiten );
	$oben  = (int) array_key_first( $zeiten );
	$unten = (int) array_key_last( $zeiten );
	$html  = '';
	foreach ( $zeiten as $jahr => $z ) {
		$url   = dct_spielzeit_url( $jahr );
		$name  = dct_zeit_name( $jahr );
		$text  = '<span>' . substr( $name, 0, 2 ) . '</span>' . substr( $name, 2 );
		// Auf dem Handy ist bei zwei Titeln nur für „Meister, UEFA“ Platz.
		sort( $z[2] );
		$titel = implode( ', ', array_map( fn( $t ) => array( 'Pokalsieger' => 'Pokal', 'UEFA-Cup-Sieger' => 'UEFA-Cup' )[ $t ] ?? $t, $z[2] ) );
		$html .= '<li' . ( $z[2] ? ' class="ist-titel"' : ( 2 === $z[1] ? ' class="ist-zweite"' : '' ) ) . '>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : '<span class="kern__ohne">' . $text . '</span>' )
			. ' <b><span class="screen-reader-text">Platz </span>' . (int) $z[0] . '.</b> ' . ( $titel ? '<em>' . ( count( $z[2] ) > 1 ? preg_replace( '/-\x{2060}?Cup/u', '<span>$0</span>', esc_html( $titel ) ) : esc_html( $titel ) ) . '</em>' : '' ) . ( 2 === $z[1] ? '<span class="screen-reader-text">zweite Liga</span>' : '' ) . '</li>';
	}
	$jahr   = fn( $t ) => intdiv( dct_amt_tag( $t ), 10000 );
	$spanne = fn( $von, $bis ) => $bis ? $jahr( $von ) . ( $jahr( $von ) === $jahr( $bis ) ? '' : '–' . $jahr( $bis ) ) : 'seit ' . $jahr( $von );
	$amt    = function ( $leute ) use ( $spanne ) {
		$aus = array();
		foreach ( $leute as $e ) {
			foreach ( $e['zeit'] as $z ) {
				$aus[] = array( $z[0], $z[1], dct_gladbacher_nach( array( 'n' => $e['name'] ) ), $e['name'], '#' . dct_amt_anker( $e['name'] ), $spanne( $z[0], $z[1] ) );
			}
		}
		usort( $aus, fn( $a, $b ) => dct_amt_tag( $b[0] ) <=> dct_amt_tag( $a[0] ) );
		return $aus;
	};
	$trainer = array_map( fn( $t ) => array( $t[2], $t[3], $t[1], $t[0], dct_bank_url( $t[0] ), $spanne( $t[2], $t[3] ) ), dct_amt_trainer() );
	$brust   = array_map( fn( $b ) => array( $b['von'], $b['bis'], $b['wort'], $b['wort'], '', $spanne( $b['von'], $b['bis'] ) ), array_reverse( dct_amt_brust() ) );
	$puma    = array_map( fn( $a ) => array( $a[1], $a[2], $a[0], $a[0], '', $spanne( $a[1], $a[2] ) ), dct_amt_ausruester() );
	return '<div class="kern" style="--n:' . count( $zeiten ) . '"><p class="kern__kopf" aria-hidden="true"><span>Saison</span><span>Präsident</span><span>Manager</span><span>Trainer</span><span>Sponsor</span><span>Ausrüster</span></p>'
		. '<div class="kern__flaeche"><h2 class="screen-reader-text">Spielzeiten und Plätze</h2><ol class="kern__jahre">' . $html . '</ol>'
		. dct_amt_spalte( 'Präsidenten', 'praesident', $amt( dct_amt_praesidenten() ), $oben, $unten )
		. dct_amt_spalte( 'Manager', 'manager', $amt( dct_amt_manager() ), $oben, $unten, 'Bis 1966 gab es keinen Manager' )
		. dct_amt_spalte( 'Trainer', 'trainer', $trainer, $oben, $unten )
		. dct_amt_spalte( 'Auf der Brust', 'brust', $brust, $oben, $unten, 'Bis 1976 stand nichts auf der Brust', 1968 )
		. dct_amt_spalte( 'Ausrüster', 'ausruester', $puma, $oben, $unten, 'Vor 1976 ist kein Vertrag belegt', 1968 )
		. '</div></div>';
}

/* ---------- Auf der Brust ---------- */

/** Ein Trikot auf der Leine: gezeichnet, ohne Wappen und Logo, der Schriftzug in unserer Schrift. */
function dct_amt_trikot( $b, $i ) {
	$lang = mb_strlen( $b['wort'] );
	$von  = dct_spielzeit_von( $b['von'] );
	$bis  = dct_spielzeit_von( dct_amt_tag( $b['bis'] ) );
	$tage = array( array( $b['von'], $b['bis'] ) );
	$tore = array();
	list( list( $ab, $ende ) ) = dct_amt_sekunden( $tage );
	foreach ( dct_tor_liste() as $t ) {
		if ( $t['zeit'] >= $ab && $t['zeit'] <= $ende && '' !== $t['wer'] && 'Eigentor' !== $t['wer'] ) {
			$tore[ $t['wer'] ] = ( $tore[ $t['wer'] ] ?? 0 ) + 1;
		}
	}
	arsort( $tore );
	$beste  = $tore ? array_keys( $tore, max( $tore ), true ) : array();
	$titel  = array_diff_key( dct_amt_erfolge( $tage ), array( 'Aufstieg' => 1, 'Abstieg' => 1 ) );
	$plaetze = array_filter( dct_profil_zeiten(), fn( $z ) => 1 === $z['liga'] && $z['jahr'] >= $von && $z['jahr'] <= $bis && ! $z['laeuft'] );
	$platz  = $plaetze ? min( array_column( $plaetze, 'platz' ) ) : 0;
	$oben   = $titel ? implode( ', ', $titel ) : ( $platz ? 'Bester Platz: ' . $platz . '.' : '' );
	$wer    = array_map( fn( $w ) => dct_torseite_link( array( 'wer' => $w, 'name' => dct_torjaeger_name( $w ) ) ), $beste );
	return '<li style="--w:' . array( -1.6, .9, -.5, 1.7, -1.1, .6 )[ $i % 6 ] . 'deg"><svg viewBox="0 0 120 118" aria-hidden="true" focusable="false"><path class="leine__seil" d="M0 6Q60 14 120 6"/><path class="leine__seil leine__links" d="M0 6Q-30 12 -60 0"/><path class="leine__seil leine__rechts" d="M120 6Q150 12 180 0"/><g><path class="leine__stoff" d="M42 11 20 20 3 47 21 59 29 48V112H91V48L99 59 117 47 100 20 78 11Q60 24 42 11Z"/><path class="leine__naht" d="M42 11Q60 24 78 11M29 48 31 30M91 48 89 30"/><path class="leine__klammer" d="M33 4h5v13h-5zM82 4h5v13h-5z"/><text x="60" y="66" font-size="' . round( min( 20, 112 / $lang ), 1 ) . '">' . esc_html( $b['wort'] ) . '</text></g></svg>'
		. '<h3>' . esc_html( $b['wort'] ) . '</h3><p>' . esc_html( $b['zeit'] ) . '<br>' . esc_html( $b['was'] ) . '</p><p>' . esc_html( $oben ) . ( $wer ? '<br>Meiste Tore:<br>' . dct_aufzaehlung( $wer ) . ', ' . (int) max( $tore ) : '' ) . '</p></li>';
}

/** Echte Fotos zu den Trikots, soweit es freie gibt. */
function dct_amt_fotos() {
	return array_values( array_filter( array( 'uli-stielike-1976', 'dillenburg-matthaeus-1981', 'marvin-compper-2006', 'marco-reus-2009', 'raffael-2015', 'alassane-plea-2022' ), fn( $id ) => isset( dct_lager()[ $id ] ) ) );
}

/** Fürs Archiv: sechs Trikots auf der Leine. */
function dct_amt_silhouette() {
	$html = '';
	foreach ( array( 'erdgas', 'Datsun', 'Diebels', 'Kyocera', 'Postbank', 'Reuter' ) as $i => $w ) {
		$html .= '<g transform="translate(' . ( $i % 3 * 53 ) . ' ' . intdiv( $i, 3 ) * 48 . ') scale(.44)"><path class="leine__seil" d="M0 6Q60 14 120 6"/><path class="leine__stoff" d="M42 11 20 20 3 47 21 59 29 48V100H91V48L99 59 117 47 100 20 78 11Q60 24 42 11Z"/><text x="60" y="66" style="font-size:' . round( min( 20, 112 / strlen( $w ) ), 1 ) . 'px">' . $w . '</text></g>';
	}
	return '<svg class="silhouette amt__klein" viewBox="-1 -1 161 97" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">' . $html . '</svg>';
}
