<?php
/**
 * Legt alle kleinen Porträts für die Seite „Geburtstag“ in ein einziges Bild, den Bogen: plugin/fohlendaten-fotos/bilder/gesichter.webp und gesichter.json.
 *
 * Aufruf: php werkzeuge/gesichter.php /pfad/zu/wordpress
 *
 * Warum ein Bogen? Auf der Seite steht „Dein Datum bleibt in deinem Browser“. Lüde sie nur die Porträts der Spieler, die am eingegebenen Tag
 * Geburtstag haben, verrieten die Abrufe dem Server dieses Datum. Den Bogen holt jeder Besuch ganz, egal welcher Tag gefragt ist.
 * Nach neuen oder geänderten Porträts neu bauen. Wer drauf ist, steht in „wer“, der Reihe nach: Kürzel der Gladbacher, bei Trainern „t:“ und der Name.
 */
if ( empty( $argv[1] ) ) {
	exit( "Aufruf: php werkzeuge/gesichter.php /pfad/zu/wordpress\n" );
}
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';

const KANTE  = 112;
const SPALTE = 16;
$ziel = dirname( __DIR__ ) . '/plugin/fohlendaten-fotos/';
$wer  = array();
foreach ( dct_gladbacher_geburtstage() as $leute ) {
	foreach ( $leute as $e ) {
		$wer[ $e['id'] ] = dct_lager_gesicht_foto( $e['id'] );
	}
}
ksort( $wer );
foreach ( dct_trainer_liste() as $t ) {
	$wer[ 't:' . $t[0] ] ??= dct_lager_gesicht_trainer_foto( $t[0], intdiv( $t[2], 10000 ) );
}
$wer   = array_filter( $wer );
$bogen = imagecreatetruecolor( SPALTE * KANTE, (int) ceil( count( $wer ) / SPALTE ) * KANTE );
foreach ( array_values( $wer ) as $i => $f ) {
	// Der Ordner des Fotos steht in „pfad“, die Endung in der Adresse: „-160.webp“ oder „-2-160.webp“ beim zweiten Gesicht.
	$bild = imagecreatefromwebp( dirname( $f['pfad'] ) . '/' . basename( strtok( dct_lager_url( $f, '160' ), '?' ) ) );
	imagecopyresampled( $bogen, $bild, $i % SPALTE * KANTE, intdiv( $i, SPALTE ) * KANTE, 0, 0, KANTE, KANTE, imagesx( $bild ), imagesy( $bild ) );
}
imagewebp( $bogen, $ziel . 'bilder/gesichter.webp', 58 );
file_put_contents( $ziel . 'gesichter.json', wp_json_encode( array( 'v' => substr( md5_file( $ziel . 'bilder/gesichter.webp' ), 0, 6 ), 'spalten' => SPALTE, 'wer' => array_keys( $wer ) ), JSON_UNESCAPED_UNICODE ) );
echo count( $wer ) . ' Gesichter, ' . round( filesize( $ziel . 'bilder/gesichter.webp' ) / 1024 ) . " KB\n";
