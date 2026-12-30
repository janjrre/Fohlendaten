<?php
/** Lädt die Testwebsite und stellt kleine Prüfhelfer bereit. */
error_reporting( E_ALL );
$ordner = rtrim( $argv[1] ?? '', '/' );
if ( ! is_file( "$ordner/wp-load.php" ) ) {
	fwrite( STDERR, "Testwebsite fehlt: $ordner\n" );
	exit( 2 );
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8099';
require_once "$ordner/wp-load.php";
$GLOBALS['fehler'] = 0;
$GLOBALS['anzahl'] = 0;
function gleich( $name, $ist, $soll ) {
	$GLOBALS['anzahl']++;
	if ( $ist === $soll ) {
		echo "OK    $name\n";
		return;
	}
	$GLOBALS['fehler']++;
	echo "FEHL  $name\n      ist:  ", var_export( $ist, true ), "\n      soll: ", var_export( $soll, true ), "\n";
}
function ende() {
	echo "{$GLOBALS['anzahl']} Prüfungen, {$GLOBALS['fehler']} Fehler\n";
	exit( $GLOBALS['fehler'] || ! $GLOBALS['anzahl'] ? 1 : 0 );
}
function holen( $pfad, $kopf = array(), $folgen = true ) {
	$c = curl_init( ( getenv( 'BASIS' ) ?: 'http://127.0.0.1:8099' ) . $pfad );
	curl_setopt_array( $c, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => $folgen, CURLOPT_HTTPHEADER => $kopf, CURLOPT_TIMEOUT => 30, CURLOPT_PROXY => '', CURLOPT_HEADER => true ) );
	$alles = (string) curl_exec( $c );
	$laenge = curl_getinfo( $c, CURLINFO_HEADER_SIZE );
	return array( 'code' => curl_getinfo( $c, CURLINFO_RESPONSE_CODE ), 'kopf' => substr( $alles, 0, $laenge ), 'text' => substr( $alles, $laenge ) );
}
