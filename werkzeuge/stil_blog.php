<?php
/**
 * Welche Klassen können auf der Startseite, in Beiträgen, Rubriken, der Suche und auf der Fehlerseite vorkommen?
 *
 * Folgt den Vorlagen des Blogs in jede Funktion, die sie erreichen, und sammelt alle Wörter ein, die dort stehen. Klassen,
 * die nur in den Seiten zum Stöbern vorkommen (page-*.php), bleiben übrig. werkzeuge/stil.py lässt sie in stil-blog.css weg.
 *
 *     php werkzeuge/stil_blog.php theme/datencheck-theme    gibt JSON aus: { "blog": […], "seiten": […] }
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

// Los geht es bei den Vorlagen des Blogs und bei allem, was in den Dateien außerhalb von Funktionen steht (Haken und Filter).
$offen = array();
foreach ( array_keys( $worte ) as $name ) {
	if ( str_starts_with( $name, 'datei:' ) && ! preg_match( '/^datei:(?:page|teile\/)/', $name ) ) {
		$offen[] = $name;
	}
}
// page.php zeigt Impressum und Datenschutz. Die beiden Skripte bindet functions.php über einen zusammengesetzten Namen ein.
array_push( $offen, 'datei:page.php', 'dct-beitrag', 'dct-geschichte' );
$da      = array();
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
$blog   = array_unique( array_merge( ...array_values( array_intersect_key( $worte, $da ) ) ) );
$seiten = array_unique( array_merge( ...array_values( array_diff_key( $worte, $da ) ) ) );
echo json_encode( array( 'blog' => array_values( $blog ), 'seiten' => array_values( array_diff( $seiten, $blog ) ) ) );
