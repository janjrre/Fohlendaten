<?php
/**
 * Für den eingebauten Server von PHP (php -S 127.0.0.1:8099 server.php): Adressen mit einer Dateiendung, die WordPress selbst beantwortet,
 * hält er sonst für fehlende Dateien. Alles andere läuft wie ohne diese Datei.
 */
if ( ! preg_match( '#^/(?:spielplan\.ics|daten/[a-z0-9-]+\.(?:csv|txt))$#', (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) ) ) {
	return false;
}
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'] . '/index.php';
chdir( $_SERVER['DOCUMENT_ROOT'] );
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
