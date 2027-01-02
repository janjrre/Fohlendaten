<?php
/**
 * Welche Klassen können im Blog vorkommen, also auf der Startseite, in Beiträgen, Rubriken, der Suche und auf der Fehlerseite?
 * Und welche auf den einzelnen Blättern im Archiv, zum Beispiel bei einem Gladbacher oder auf einem Spielzettel?
 *
 * Folgt den Vorlagen in jede Funktion, die sie erreichen, und sammelt alle Wörter ein, die dort stehen. Was nur woanders
 * vorkommt, bleibt übrig. werkzeuge/stil.py lässt es in stil-blog.css und stil-blatt.css weg.
 *
 *     php werkzeuge/stil_blog.php theme/datencheck-theme    gibt JSON aus: { "blog": { "da": […], "fehlt": […] }, "blatt": … }
 */

$ort      = rtrim( $argv[1], '/' ) . '/';
$worte    = array(); // Funktion => Wörter in ihr. Alles außerhalb von Funktionen steht unter „datei:…“.
$dateien  = array_merge( glob( $ort . '*.php' ), glob( $ort . 'inc/*.php' ), glob( $ort . 'teile/*.php' ) );
$sammle   = fn( $text ) => preg_match_all( '/[A-Za-z_][\w-]*/', $text, $m ) ? $m[0] : array();
foreach ( $dateien as $datei ) {
	$teil  = 'datei:' . substr( $datei, strlen( $ort ) );
	$jetzt = $teil;
	$tiefe = 0;
	$ab    = null;
	$tok   = token_get_all( file_get_contents( $datei ) );
	foreach ( $tok as $i => $t ) {
		$art  = is_array( $t ) ? $t[0] : null;
		$text = is_array( $t ) ? $t[1] : $t;
		if ( T_COMMENT === $art || T_DOC_COMMENT === $art ) {
			continue;
		}
		// Eine Funktion mit Namen, keine anonyme.
		if ( T_FUNCTION === $art && null === $ab && is_array( $tok[ $i + 2 ] ?? '' ) && T_STRING === $tok[ $i + 2 ][0] ) {
			$jetzt = $tok[ $i + 2 ][1];
			$ab    = -1;
		}
		if ( '{' === $text || T_CURLY_OPEN === $art || T_DOLLAR_OPEN_CURLY_BRACES === $art ) {
			$ab = -1 === $ab ? $tiefe : $ab;
			++$tiefe;
		} elseif ( '}' === $text ) {
			--$tiefe;
		}
		$worte[ $jetzt ] = array_merge( $worte[ $jetzt ] ?? array(), $sammle( $text ) );
		if ( '}' === $text && $ab === $tiefe ) {
			$jetzt = $teil;
			$ab    = null;
		}
	}
}
foreach ( glob( $ort . 'js/*.js' ) as $datei ) {
	$worte[ 'dct-' . basename( $datei, '.js' ) ] = $sammle( file_get_contents( $datei ) );
}

/** Alle Wörter, die von diesen Anfängen aus zu erreichen sind, und alle übrigen. */
$folge = function ( $offen ) use ( $worte ) {
	$da = array();
	while ( $offen ) {
		$name = array_pop( $offen );
		if ( isset( $da[ $name ] ) ) {
			continue;
		}
		$da[ $name ] = true;
		foreach ( $worte[ $name ] as $w ) {
			if ( isset( $worte[ $w ] ) && ! isset( $da[ $w ] ) ) {
				$offen[] = $w;
			}
		}
	}
	$hier  = array_unique( array_merge( ...array_values( array_intersect_key( $worte, $da ) ) ) );
	$sonst = array_unique( array_merge( ...array_values( array_diff_key( $worte, $da ) ) ) );
	return array( 'da' => array_values( $hier ), 'fehlt' => array_values( array_diff( $sonst, $hier ) ) );
};

// Der Blog: seine Vorlagen und alles, was in den Dateien außerhalb von Funktionen steht (Haken und Filter).
$vorlagen = preg_grep( '/^datei:(?!page|teile\/)/', array_keys( $worte ) );
// page.php zeigt Impressum und Datenschutz. Zwei Skripte bindet functions.php über einen zusammengesetzten Namen ein, die Vorschläge zur Suche holt js/seite.js.
$blog = array_merge( $vorlagen, array( 'datei:page.php', 'dct-beitrag', 'dct-geschichte', 'dct-suche' ) );
// Die Blätter: je eine Seite für einen Gladbacher, ein Spiel, eine Saison, einen Trainer, einen Gegner, einen Schiedsrichter oder einen Tag (dct_ist_blatt).
$blatt = array_merge(
	preg_grep( '/^datei:(?:inc\/|(?:header|footer|functions|searchform)\.php)/', $vorlagen ),
	array_map( fn( $t ) => "datei:teile/$t.php", array( 'bank', 'duell', 'gladbacher', 'pfeife', 'spieler', 'spielzeit', 'spielzeit-frueher', 'spielzettel', 'tag', 'tore', 'vorschau' ) ),
	array( 'dct-bank', 'dct-duelle', 'dct-saison', 'dct-spieler', 'dct-spielzeit', 'dct-suche' )
);
echo json_encode( array( 'blog' => $folge( $blog ), 'blatt' => $folge( $blatt ) ) );
