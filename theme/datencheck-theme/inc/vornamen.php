<?php
/**
 * „Heißt einer wie du?“ (/vornamen/): alle Vornamen der Gladbacher, der häufigste als Mannschaft, die Zeit jedes Namens und seine Verwandten in anderen Sprachen.
 * Gezählt wird der Name, unter dem einer spielte: Jupp statt Josef, Berti statt Hans-Hubert. Der getippte Name verlässt den Browser nicht.
 */
defined( 'ABSPATH' ) || exit;

/** Ab so vielen Trägern bekommt ein Name eine Zeile im Bild der Zeiten. */
const DCT_VORNAMEN_REIHE = 5;

/** In diesem Jahr fängt das Bild der Zeiten an. */
const DCT_VORNAMEN_AB = 1930;

/**
 * Namen, die aus demselben alten Namen entstanden sind. Vorn die Formen, die Männer tragen, hinten die für Frauen.
 * Nur, was in den Namenslexika ohne Zweifel steht. Bei Doppelnamen zählt jeder Teil.
 */
const DCT_VORNAMEN_SIPPEN = array(
	'Johannes' => array( 'Johannes Johann Hans Hannes Jan Jann Janek Jannik Jannis Yann Yannick Yannik Jannick Jens John Johnny Juan João Giovanni Gianni Ivan Iwan Ioan Jean Ian Sean Jovan Jon', 'Johanna Hanna Jana Janina Jeanne Jane Joanna Ivana' ),
	'Georg' => array( 'Georg Jörg Jürgen Jörgen Jörn Jürg Jorge Jordi Joris George Giorgio Georges Göran Gøran Jerzy Juri', 'Georgina Georgia' ),
	'Nikolaus' => array( 'Nikolaus Klaus Claus Nico Niko Nicolas Nikolas Nick Niklas Nicklas Niels Nils Nikola', 'Nicole Nicola' ),
	'Michael' => array( 'Michael Michaël Mikael Mikkel Mike Maik Michel Miguel Mika Michele', 'Michaela Michelle' ),
	'Andreas' => array( 'Andreas Andrzej Andrij André Anders Andrew Andy Andi Andrés Andrej', 'Andrea' ),
	'Markus' => array( 'Markus Marcus Marc Mark Marco Marko Marek Marcos Marcel Marcell Marcelo Marcello', 'Marcella' ),
	'Martin' => array( 'Martin Marcin Morten Mårten Maarten Márton', 'Martina Martine' ),
	'Stephan' => array( 'Stephan Stefan Stéphane Steffen Steve Steven Stephen Stefano Esteban', 'Stefanie Stephanie Stefania' ),
	'Thomas' => array( 'Thomas Tomáš Tomas Tomasz Tommaso Tom Tommy Thom', '' ),
	'Peter' => array( 'Peter Per Peer Pierre Pedro Pietro Piet Petr Pieter', 'Petra' ),
	'Bernhard' => array( 'Bernhard Bernd Bernt Bernard Bernardo', 'Bernadette' ),
	'Josef' => array( 'Josef Joseph Jupp Sepp Josip Joe José Jozef Giuseppe Zé Yusuf', 'Josefine Josephine Josefa' ),
	'Heinrich' => array( 'Heinrich Heinz Heiko Heiner Hendrik Henrik Henry Henri Enrico Enrique Harry', 'Henrike Henriette' ),
	'Dietrich' => array( 'Dietrich Dirk Dierk Thierry', '' ),
	'Lorenz' => array( 'Lorenz Lawrence Lars Laurent Lorenzo Laurenz Lasse', '' ),
	'Karl' => array( 'Karl Carl Charles Carlos Carlo Karel', 'Carla Karla Karoline Caroline Carolin Charlotte' ),
	'Franz' => array( 'Franz František Francesco Francisco François', 'Franziska Francesca' ),
	'Frank' => array( 'Frank Franck Franco', 'Franca' ),
	'Friedrich' => array( 'Friedrich Fritz Friedel Frederic Frederik Frederick Federico', 'Friederike Frederike' ),
	'Alexander' => array( 'Alexander Oleksandr Aleksandr Alessandro Sascha Alexandre Alejandro Alex Aleksandar Sandro', 'Alexandra Sandra Alessandra' ),
	'Lukas' => array( 'Lukas Lucas Luca Luka Luuk Luke Luc', '' ),
	'Ludwig' => array( 'Ludwig Luis Louis Lewis Luigi Lutz', 'Luise Louise Luisa Louisa' ),
	'Robert' => array( 'Robert Roberto Rob Robin Bob', 'Roberta' ),
	'Richard' => array( 'Richard Ricardo Riccardo Rick', '' ),
	'Ulrich' => array( 'Ulrich Uli Ulrik Ulli', 'Ulrike' ),
	'Gerhard' => array( 'Gerhard Gerd Gert Gerrit Gerardo', '' ),
	'Wilhelm' => array( 'Wilhelm Willi Willy William Wim Guillermo Guillaume Will', 'Wilma' ),
	'Rudolf' => array( 'Rudolf Rudi Rodolfo Rudy', '' ),
	'Philipp' => array( 'Philipp Filip Philip Philippe Felipe', 'Philippa' ),
	'Jakob' => array( 'Jakob Jacob Jacques James Tiago Jaap', 'Jacqueline' ),
	'Julius' => array( 'Julius Julian Julio Jules Julien', 'Julia Juliane Juliana Julie' ),
	'Raphael' => array( 'Raphael Raffael Rafael Raffaele', 'Raphaela Rafaela' ),
	'Elias' => array( 'Elias Ilias Elia Elijah Ilja', '' ),
	'Paul' => array( 'Paul Pablo Paolo Pavel', 'Paula Pauline Paola' ),
	'Christian' => array( 'Christian Kristian Carsten Karsten Kristijan', 'Christiane Christina Kristina Christine Kirsten Kerstin Christin' ),
	'Christoph' => array( 'Christoph Christof Christopher Christofer Kristoffer Christophe Chris', '' ),
	'Daniel' => array( 'Daniel Daniele Dan Danny', 'Daniela Danielle' ),
	'Denis' => array( 'Denis Dennis', 'Denise' ),
	'Erik' => array( 'Erik Eric Erich', 'Erika' ),
	'Fabian' => array( 'Fabian Fabio Fabien', 'Fabienne' ),
	'Anton' => array( 'Anton Toni Tony Antonio Antoine', 'Antonia' ),
	'Maximilian' => array( 'Maximilian Max Massimiliano', '' ),
	'Benjamin' => array( 'Benjamin Ben Benny', '' ),
	'Timotheus' => array( 'Timotheus Tim Timo Timothée Timothy', '' ),
	'Mohammed' => array( 'Mohammed Mohamed Mehmet Mohamadou Mamadou Muhammed Muhammad', '' ),
	'Abraham' => array( 'Abraham Ibrahim Ibrahima', '' ),
	'Sebastian' => array( 'Sebastian Bastian Sébastien', '' ),
	'Matthias' => array( 'Matthias Mathias Mattias Mats', '' ),
	'Matthäus' => array( 'Matthäus Matthew Mathew Mathieu Matthieu Matteo', '' ),
	'Moritz' => array( 'Moritz Maurice Mauricio', '' ),
	'Joachim' => array( 'Joachim Achim Jochen Jochem Joakim', '' ),
	'Albert' => array( 'Albert Adalbert Albrecht', '' ),
	'Konrad' => array( 'Konrad Kurt Conrad', '' ),
	'Wladimir' => array( 'Wladimir Vladimir Waldemar', '' ),
	'Patrick' => array( 'Patrick Patrik', 'Patricia' ),
	'Jonas' => array( 'Jonas Joonas Jona', '' ),
	'Manuel' => array( 'Manuel Manu Emanuel Emmanuel', 'Manuela' ),
	'Vinzenz' => array( 'Vinzenz Vincent Vincenzo', '' ),
	'Oskar' => array( 'Oskar Oscar', '' ),
);

/** Von den Frauen sind noch keine ganzen Listen frei zu haben. Diese hier sind geprüft: Name => wann sie für Gladbach spielte. */
const DCT_VORNAMEN_FRAUEN = array(
	'Kerstin Bogenschütz'    => '2016 bis 2019',
	'Barbara Müller'         => 'ab 2015',
	'Ana Leite'              => '2015/16',
	'Christina Bellinghoven' => '2016/17',
	'Tiffany Cameron'        => '2016/17',
	'Madeline Gier'          => '2016/17',
	'Isabel Schenk'          => 'ab 2017',
	'Madita Giehl'           => 'ab 2018',
	'Vanessa Fürst'          => '2018/19',
	'Sarah Abu Sabbah'       => '2020/21',
	'Sarah Schmitz'          => '2022/23',
	'Emily Tichelkamp'       => '2022/23',
	'Jil Frehse'             => '2024/25',
	'Yvonne Zielinski'       => 'ab 2024',
	'Luca Graf'              => '2026/27',
	'Mia Giesen'             => '2026/27',
);

/** Wie man sich am Stammtisch vorstellt: kurze Form => die Namen dahinter. */
const DCT_VORNAMEN_RUFNAMEN = array(
	'Olli'     => 'Oliver',
	'Micha'    => 'Michael',
	'Michi'    => 'Michael',
	'Mischa'   => 'Michael',
	'Basti'    => 'Sebastian',
	'Flo'      => 'Florian',
	'Tobi'     => 'Tobias',
	'Manni'    => 'Manfred',
	'Matze'    => 'Matthias',
	'Kalle'    => 'Karl Karl-Heinz',
	'Kalli'    => 'Karl Karl-Heinz',
	'Hansi'    => 'Hans',
	'Wolle'    => 'Wolfgang',
	'Jogi'     => 'Joachim',
	'Siggi'    => 'Siegfried',
	'Hotte'    => 'Horst',
	'Didi'     => 'Dieter Dietmar',
	'Günni'    => 'Günter',
	'Nobby'    => 'Norbert',
	'Winnie'   => 'Winfried',
	'Ralle'    => 'Ralf',
	'Klausi'   => 'Klaus',
	'Dani'     => 'Daniel',
	'Fabi'     => 'Fabian',
	'Phil'     => 'Philipp',
	'Schorsch' => 'Georg',
);

/** Der Vorname, unter dem einer spielte: „Hans-Jörg“, bei „Raffael“ der ganze Name. */
function dct_vorname( $name ) {
	return explode( ' ', $name )[0];
}

/** Der Nachname, auch bei „Zé António“. Leer, wenn einer nur unter einem Namen spielte wie Dante. */
function dct_vornamen_nach( $e ) {
	$vor  = dct_vorname( $e['n'] );
	$nach = dct_gladbacher_nach( $e );
	return $vor === $nach ? '' : ( str_starts_with( $nach, "$vor " ) ? substr( $nach, strlen( $vor ) + 1 ) : $nach );
}

/** Die Namen in einem Doppelnamen. „Karlheinz“ zählt wie „Karl-Heinz“. */
function dct_vornamen_teile( $form ) {
	return array_map( fn( $t ) => mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 ), explode( '-', preg_replace( '/^(Karl|Hans|Heinz|Klaus|Franz|Ernst)(heinz|dieter|georg|jörg|jürgen|peter|josef|werner|joachim|günter|günther)$/u', '$1-$2', $form ) ) );
}

/** Ob einer heute im Kader steht. Wer nur verliehen ist, hat zwar kein Ende in der Liste, ist aber nicht da. */
function dct_vornamen_da( $e ) {
	static $kader = null;
	$anders       = dct_gladbacher_kader();
	$kader      ??= array_intersect( array_map( fn( $id ) => $anders[ $id ] ?? $id, array_keys( dct_gladbacher() ) ), array_keys( dct_spieler_alle() ) );
	return null === end( $e['z'] )[1] && ( count( $kader ) < 11 || in_array( $anders[ $e['id'] ] ?? $e['id'], $kader, true ) );
}

/** Alle Vornamen in der Reihenfolge, in der sie zu Gladbach kamen: Name => die Einträge, der früheste zuerst. */
function dct_vornamen() {
	static $aus = null;
	if ( null === $aus ) {
		$wer = dct_gladbacher();
		uasort( $wer, fn( $a, $b ) => $a['z'][0][0] <=> $b['z'][0][0] ? $a['z'][0][0] <=> $b['z'][0][0] : strcmp( $a['id'], $b['id'] ) );
		$aus = array();
		foreach ( $wer as $e ) {
			$aus[ dct_vorname( $e['n'] ) ][] = $e;
		}
	}
	return $aus;
}

/** Name => wie oft, der häufigste zuerst. */
function dct_vornamen_haeufig() {
	$n = array_map( 'count', dct_vornamen() );
	arsort( $n );
	return $n;
}

/** Ob einer mit diesem Namen heute im Kader steht. */
function dct_vornamen_heute( $leute ) {
	return (bool) array_filter( $leute, 'dct_vornamen_da' );
}

/** Die Stufe der Schrift im großen Bild, 1 bis 6. */
function dct_vornamen_stufe( $n ) {
	return 1 + ( $n > 1 ) + ( $n > 2 ) + ( $n > 3 ) + ( $n > 5 ) + ( $n > 7 );
}

/** Das große Bild: jeder Name einmal, groß nach Zahl, in der Reihenfolge der Jahre. Dazwischen stehen die Jahrzehnte. */
function dct_vornamen_wand() {
	$html = '';
	$alt  = 0;
	foreach ( dct_vornamen() as $name => $leute ) {
		$n   = count( $leute );
		$jz  = intdiv( $leute[0]['z'][0][0], 10 ) * 10;
		$vor = '';
		if ( $jz > $alt && $jz >= 1950 ) {
			$vor = '<li class="ist-jahr">' . $jz . '</li>';
		}
		$alt   = max( $alt, $jz );
		$html .= $vor . '<li class="n-' . dct_vornamen_stufe( $n ) . ( dct_vornamen_heute( $leute ) ? ' ist-heute' : '' ) . '" data-name="' . esc_attr( $name ) . '">' . esc_html( $name ) . ( $n > 1 ? '<sup><span class="screen-reader-text">, </span>' . $n . '<span class="screen-reader-text">-mal</span></sup>' : '' ) . '</li>';
	}
	return '<ol class="heisst__wand">' . $html . '</ol>';
}

/** Der Anfang: wie viele Namen, der erste, der neueste und der häufigste. */
function dct_vornamen_satz() {
	$alle = dct_vornamen();
	$n    = dct_vornamen_haeufig();
	$oft  = array_key_first( $n );
	return dct_menge( count( dct_gladbacher() ), 'Gladbacher', 'Gladbacher' ) . ', ' . count( $alle ) . ' Vornamen. Am häufigsten war ' . $oft . ', ' . dct_mal( $n[ $oft ] ) . '.';
}

/** Die Männer mit dem häufigsten Namen, nach dem Platz auf dem Feld: array( Name, array( Tor, Abwehr, Mittelfeld, Sturm ) ). */
function dct_vornamen_elf() {
	$name = array_key_first( dct_vornamen_haeufig() );
	$feld = array_fill_keys( array( 'Tor', 'Abwehr', 'Mittelfeld', 'Sturm' ), array() );
	foreach ( dct_vornamen()[ $name ] ?? array() as $e ) {
		if ( isset( $feld[ $e['p'] ] ) ) {
			$feld[ $e['p'] ][] = $e;
		}
	}
	return array( $name, $feld );
}

/** Überschrift und Sätze zu dieser Mannschaft. Aus den Daten, damit sie auch nach dem nächsten Transfer stimmen. */
function dct_vornamen_elf_text() {
	list( $name, $feld ) = dct_vornamen_elf();
	$leute = dct_vornamen()[ $name ];
	$n     = count( $leute );
	$wie   = fn( $x, $eins, $viele ) => ( 1 === $x ? 'ein' : dct_zahlwort( $x ) ) . ' ' . ( 1 === $x ? $eins : $viele );
	$teile = array();
	foreach ( array( 'Tor' => array( 'Torwart', 'Torhüter' ), 'Abwehr' => array( 'Abwehrspieler', 'Abwehrspieler' ), 'Mittelfeld' => array( 'Mittelfeldspieler', 'Mittelfeldspieler' ), 'Sturm' => array( 'Stürmer', 'Stürmer' ) ) as $wo => $w ) {
		if ( $feld[ $wo ] ) {
			$teile[] = $wie( count( $feld[ $wo ] ), $w[0], $w[1] );
		}
	}
	$text = array( dct_satzanfang( dct_aufzaehlung( $teile ) ) . ': ' . ( $feld['Tor'] ? 'So sähe eine Mannschaft aus lauter ' . $name . ' aus.' : ( $n > 10 ? 'Für eine ganze Mannschaft reicht es, nur ins Tor müsste einer von ihnen.' : 'Ein Torwart ist nicht dabei.' ) ) );
	// Die Saison, in der die meisten zugleich da waren.
	$je = array_count_values( array_merge( ...array_map( fn( $e ) => array_unique( $e['alle'] ), $leute ) ) );
	ksort( $je );
	$jahr = array_search( max( $je ), $je, true );
	if ( $je[ $jahr ] > 2 ) {
		$da     = array_filter( $leute, fn( $e ) => in_array( $jahr, $e['alle'], true ) );
		$text[] = dct_zahlwort( $je[ $jahr ], true ) . ' standen in der Saison ' . dct_zeit_name( $jahr ) . ' zugleich im Kader: ' . dct_aufzaehlung( array_map( 'dct_gladbacher_nach', array_values( $da ) ) ) . '.';
	}
	$bis = array_map( fn( $e ) => end( $e['z'] )[1], $leute );
	if ( ! in_array( null, $bis, true ) ) {
		$letzter = $leute[ array_search( max( $bis ), $bis, true ) ];
		$text[]  = 'Der letzte war ' . $letzter['n'] . ', er ging ' . max( $bis ) . '.';
	}
	return array( dct_mal( $n, true ) . ' ' . $name . ( $feld['Tor'] ? '' : ', kein Torwart' ), $text );
}

/** Die Zeilen des Bildes: die häufigsten Namen nach ihrer Zeit, je array( Name, Leute, Bahnen ). Wer zugleich da war, liegt auf einer eigenen Bahn. */
function dct_vornamen_zeiten() {
	$aus = array();
	foreach ( dct_vornamen() as $name => $leute ) {
		if ( count( $leute ) < DCT_VORNAMEN_REIHE && ! ( count( $leute ) > 2 && count( array_filter( $leute, 'dct_vornamen_da' ) ) > 1 ) ) {
			continue;
		}
		$bahnen = array();
		foreach ( $leute as $e ) {
			foreach ( $e['z'] as $z ) {
				$bis = $z[1] ? $z[1] : (int) wp_date( 'Y' );
				$b   = 0;
				while ( isset( $bahnen[ $b ] ) && end( $bahnen[ $b ] )[1] > $z[0] ) {
					++$b;
				}
				$bahnen[ $b ][] = array( $z[0], max( $bis, $z[0] + 1 ), null === $z[1] && dct_vornamen_da( $e ) );
			}
		}
		$aus[] = array( $name, $leute, $bahnen );
	}
	$mitte = fn( $x ) => array_sum( array_map( fn( $e ) => $e['z'][0][0], $x[1] ) ) / count( $x[1] );
	usort( $aus, fn( $a, $b ) => $mitte( $a ) <=> $mitte( $b ) );
	return $aus;
}

/** Eine Zeile als Zeichnung: jeder Strich ein Spieler, so lang wie seine Jahre hier. */
function dct_vornamen_bahnen( $bahnen, $von, $bis ) {
	$hoch = count( $bahnen );
	$svg  = '';
	for ( $j = 1950; $j < $bis; $j += 20 ) {
		$svg .= '<path d="M' . ( $j - $von ) . ' 0V' . ( $hoch * 10 ) . '" vector-effect="non-scaling-stroke"/>';
	}
	foreach ( $bahnen as $y => $bahn ) {
		foreach ( $bahn as list( $a, $b, $da ) ) {
			$a    = max( $a, $von );
			$svg .= '<rect' . ( $da ? ' class="ist-heute"' : '' ) . ' x="' . ( $a - $von ) . '" y="' . ( $y * 10 + 1 ) . '" width="' . round( $b - $a - .25, 2 ) . '" height="8"/>';
		}
	}
	return '<svg viewBox="0 0 ' . ( $bis - $von ) . ' ' . ( $hoch * 10 ) . '" preserveAspectRatio="none" style="--h:' . $hoch . '" aria-hidden="true" focusable="false">' . $svg . '</svg>';
}

/** „von 1932 bis 1974“ oder „seit 2008“: wann der erste kam und der letzte ging. */
function dct_vornamen_spanne( $leute ) {
	$ab  = min( array_map( fn( $e ) => $e['z'][0][0], $leute ) );
	$bis = array_map( fn( $e ) => end( $e['z'] )[1], $leute );
	return in_array( null, $bis, true ) ? "seit $ab" : "$ab bis " . max( $bis );
}

/** Die Sippen mit den Gladbachern darin, die größte zuerst: je array( Name, Zahl, array( Form => Zahl ) ). */
function dct_vornamen_sippen() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( DCT_VORNAMEN_SIPPEN as $name => $formen ) {
		$maenner = array_unique( explode( ' ', $formen[0] ) );
		$da      = array();
		foreach ( dct_vornamen_haeufig() as $form => $n ) {
			if ( array_intersect( dct_vornamen_teile( $form ), $maenner ) ) {
				$da[ $form ] = $n;
			}
		}
		if ( $da ) {
			$aus[] = array( $name, array_sum( $da ), $da );
		}
	}
	usort( $aus, fn( $a, $b ) => $b[1] <=> $a[1] ? $b[1] <=> $a[1] : strcmp( $a[0], $b[0] ) );
	return $aus;
}

/** Alles für die Suche im Browser: Leute, Namen, Sippen, Trainer, die nie hier spielten, und der Bogen mit den Gesichtern. */
function dct_vornamen_js() {
	$bogen = dct_gesichter_bogen();
	$leute = array();
	foreach ( dct_vornamen() as $gruppe ) {
		foreach ( $gruppe as $e ) {
			$leute[] = array( $e['n'], dct_vornamen_nach( $e ), dct_gladbacher_zeit( $e ), dct_gladbacher_position( $e ), $bogen['wer'][ $e['id'] ] ?? -1, (int) $e['sp'], str_replace( home_url(), '', dct_gladbacher_url( $e['id'] ) ) );
		}
	}
	$spieler = array_column( dct_gladbacher(), 'n' );
	$zeiten  = array();
	foreach ( dct_trainer_liste() as $x ) {
		if ( ! in_array( $x[0], $spieler, true ) ) {
			$zeiten[ $x[0] ][] = array( intdiv( $x[2], 10000 ), isset( $x[3] ) && $x[3] ? intdiv( $x[3], 10000 ) : 0 );
		}
	}
	$dazu = array();
	foreach ( $zeiten as $name => $z ) {
		$dazu[] = array( $name, 'Trainer ' . dct_aufzaehlung( array_map( fn( $x ) => ! $x[1] ? "seit $x[0]" : ( $x[0] === $x[1] ? $x[0] : "$x[0] bis $x[1]" ), $z ) ), str_replace( home_url(), '', dct_bank_url( $name ) ) );
	}
	$frauen = str_replace( home_url(), '', dct_seite_url( 'frauen' ) );
	foreach ( DCT_VORNAMEN_FRAUEN as $name => $zeit ) {
		$dazu[] = array( $name, 'Bei den Frauen, ' . $zeit, $frauen );
	}
	$sippen = array();
	foreach ( DCT_VORNAMEN_SIPPEN as $name => $formen ) {
		$sippen[] = array( $name, array_values( array_unique( explode( ' ', $formen[0] ) ) ), '' === $formen[1] ? array() : array_values( array_unique( explode( ' ', $formen[1] ) ) ) );
	}
	return array(
		'leute'  => $leute,
		'dazu'   => $dazu,
		'sippen' => $sippen,
		'ruf'    => array_map( fn( $x ) => explode( ' ', $x ), DCT_VORNAMEN_RUFNAMEN ),
		'frauen' => count( DCT_VORNAMEN_FRAUEN ),
		'heim'   => home_url(),
		'bogen'  => $bogen ? array( $bogen['url'], $bogen['spalten'], $bogen['zeilen'] ) : null,
	);
}

/** Das Zeichen im Archiv: drei Namen, groß nach Zahl. */
function dct_vornamen_silhouette() {
	$n = array_slice( dct_vornamen_haeufig(), 0, 3, true );
	$y = 0;
	$a = '';
	foreach ( array_keys( $n ) as $i => $name ) {
		$px = min( array( 60, 36, 22 )[ $i ], 330 / max( 1, mb_strlen( $name ) ) );
		$y += $px * .73 + ( $i ? 4 : 0 );
		$a .= '<text x="0" y="' . round( $y, 1 ) . '" class="heisst__zug' . ( $i ? '' : ' ist-vorn' ) . '" style="font-size:' . round( $px, 1 ) . 'px">' . esc_html( $name ) . '</text>';
	}
	return $a;
}
