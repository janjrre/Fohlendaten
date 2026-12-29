<?php
// Prüft einzelne Bausteine ohne Browser und ohne Mailserver. Aufruf: php einheiten.php <ordner von aufbau.sh>
define( 'WP_ADMIN', true );
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/web/wp-load.php';

$zahl = $fehler = 0;
$ok   = function ( $gut, $was, $mehr = '' ) use ( &$zahl, &$fehler ) {
	++$zahl;
	if ( ! $gut ) {
		++$fehler;
		echo "  FEHLER $was ", is_string( $mehr ) ? $mehr : var_export( $mehr, true ), "\n";
	}
};
$sauber = function ( $html, $laden = false ) {
	return fdp_html_saeubern( $html, array( 'a@b' => 'data:image/png;base64,AAAA' ), $laden );
};

// HTML
$ok( $sauber( '<p onclick="x()">Größe &amp; <b>fett</b><script>x()</script></p>' )['html'] === '<p>Größe &amp; <b>fett</b></p>', 'Schlichtes HTML', $sauber( '<p onclick="x()">Größe &amp; <b>fett</b><script>x()</script></p>' ) );
$ok( $sauber( '<meta charset="iso-8859-1"><p>Übung €</p>' )['html'] === '<p>Übung €</p>', 'Falscher Zeichensatz in der Mail', $sauber( '<meta charset="iso-8859-1"><p>Übung €</p>' ) );
$ok( $sauber( '<img src="https://x.example/1.png"><img src="//x.example/2.png"><img src="cid:a@b">' )['bilder'] === 2, 'Zurückgehaltene Bilder werden gezählt' );
$ok( strpos( $sauber( '<img src="https://x.example/1.png">', true )['html'], 'src="https://x.example/1.png"' ) !== false, 'Bilder auf Wunsch' );
$ok( strpos( $sauber( '<img src="cid:a@b">' )['html'], 'data:image/png' ) !== false, 'Eingebettetes Bild' );
foreach ( array( 'javascript:x()', " java\tscript:x()", 'data:text/html,x', 'vbscript:x', 'file:///etc/passwd' ) as $ziel ) {
	$ok( strpos( $sauber( '<a href="' . $ziel . '">x</a>' )['html'], 'href' ) === false, 'Link gesperrt: ' . $ziel );
}
$ok( preg_match( '/<(?!\/?style>)/', $sauber( '<style>p{color:red}</style><style>a{}</sty<img src=x>le>' )['html'] ) !== 1, 'Stilblock endet nicht vorzeitig', $sauber( '<style>p{color:red}</style><style>a{}</sty<img src=x>le>' ) );
$beginn = microtime( true );
$tief   = $sauber( str_repeat( '<div><b>', 100000 ) . 'Innen' )['html'];
$sauber( str_repeat( '<table><tr><td>x', 60000 ) );
$ok( microtime( true ) - $beginn < 10, 'Extrem verschachteltes HTML bremst nicht', microtime( true ) - $beginn );
$ok( is_string( $tief ), 'Extrem verschachteltes HTML' );
$ok( strpos( $sauber( str_repeat( '<div>', 600 ) . 'Innen' )['html'], 'Innen' ) !== false, 'Übliche Newsletter-Tiefe bleibt lesbar' );
$ok( fdp_html_zu_text( '<table><tr><td>A</td><td>B</td></tr><tr><td>C</td></tr></table><a href="https://example.com/">example.com</a>' ) === "A  B\nC\n\nexample.com", 'HTML zu Text', fdp_html_zu_text( '<table><tr><td>A</td><td>B</td></tr><tr><td>C</td></tr></table><a href="https://example.com/">example.com</a>' ) );
foreach ( array( 1, 1900 ) as $kb ) {
	$h = '<head><title>T</title><style>' . str_repeat( 'p{color:red} ', $kb * 79 ) . '</style></head><p>Hallo</p><script>x("<b>")</script><p>Text</p>';
	$ok( fdp_html_zu_text( $h ) === "Hallo\nText", "HTML zu Text mit $kb KB Stilangaben", substr( fdp_html_zu_text( $h ), 0, 80 ) );
}
foreach ( array( 'unicode', 'ucs-2', 'utf-32', 'iso-8859-1', 'gibtsnicht' ) as $satz ) {
	$ok( $sauber( '<meta http-equiv="Content-Type" content="text/html; charset=' . $satz . '"><p>Übung €</p>' )['html'] === '<p>Übung €</p>', "Zeichensatz $satz steht in der Mail", $sauber( '<meta http-equiv="Content-Type" content="text/html; charset=' . $satz . '"><p>Übung €</p>' ) );
}
$ok( $sauber( '<style media="only screen and (max-width:600px)">.a{display:none}</style>' )['html'] === '<style media="only screen and (max-width:600px)">.a{display:none}</style>', 'Handyregeln gelten nur am Handy' );
$ok( $sauber( '<p><![if !supportLists]>·<![endif]>Punkt</p>' )['html'] === '<p>·Punkt</p>', 'Keine Reste aus Outlook' );
$ok( fdp_html_zu_text( '<p>Ich <3 euren Blog</p><?xml:namespace prefix = o ns = "x" /><p>Ende <- hier</p>' ) === "Ich <3 euren Blog\nEnde <- hier", 'HTML zu Text verliert nichts', fdp_html_zu_text( '<p>Ich <3 euren Blog</p><?xml:namespace prefix = o ns = "x" /><p>Ende <- hier</p>' ) );
$beginn = microtime( true );
$viele  = '';
for ( $i = 0; $i < 250000; $i++ ) {
	$viele .= ' a' . $i;
}
$sauber( '<p' . $viele . '>x</p>' );
$ok( microtime( true ) - $beginn < 5, 'Element mit 250.000 Angaben bremst nicht', microtime( true ) - $beginn );
$ok( substr( fdp_dateiname( str_repeat( 'ä', 200 ) . '.pdf' ), -4 ) === '.pdf' && mb_strlen( fdp_dateiname( str_repeat( 'ä', 200 ) . '.pdf' ) ) === 150, 'Lange Dateinamen behalten ihre Endung' );

// Eingegebene Adressen
$ok( fdp_eingabe_adressen( 'Anna <a@example.org> Bernd <b@example.org>' )[1] !== array(), 'Fehlendes Komma fällt auf' );
$ok( fdp_eingabe_adressen( 'a@example.org Bernd <b@example.org>' )[1] !== array(), 'Fehlendes Komma ohne Namen fällt auf' );
$ok( array_column( fdp_eingabe_adressen( '"Tor <Shop> @ Co, KG" <s@example.org>; b@example.org' )[0], 'adresse' ) === array( 's@example.org', 'b@example.org' ), 'Zeichen in Anführungszeichen sind erlaubt' );

// Zeichensätze und Kopfzeilen
$ok( fdp_kopf( '=?utf-8?Q?Gr=C3=BC=C3?=' ) === 'Grü?' || fdp_kopf( '=?utf-8?Q?Gr=C3=BC=C3?=' ) === "Grü\u{FFFD}", 'Mitten im Umlaut abgeschnitten', fdp_kopf( '=?utf-8?Q?Gr=C3=BC=C3?=' ) );
$ok( fdp_utf8( "\x84Gr\xfc\xdfe\x93 5 \x80", 'iso-8859-1' ) === '„Grüße“ 5 €', 'Windows-Zeichen' );
$ok( fdp_utf8( "\x1b\$B%F%9%H\x1b(B", 'iso-2022-jp' ) === 'テスト', 'Japanisch', fdp_utf8( "\x1b\$B%F%9%H\x1b(B", 'iso-2022-jp' ) );
$ok( fdp_kennungen( "<a@b>\r\n Bcc: x <c@d> <kaputt mit leer> <ü@d>" ) === array( '<a@b>', '<c@d>' ), 'Nur saubere Kennungen', fdp_kennungen( "<a@b>\r\n Bcc: x <c@d> <kaputt mit leer> <ü@d>" ) );

// Mailserver mit sehr vielen Mails
$leitung = function ( array $kann, $antwort ) {
	list( $wir, $server ) = stream_socket_pair( STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0 );
	fwrite( $server, $antwort );
	$imap = ( new ReflectionClass( 'FDP_Imap' ) )->newInstanceWithoutConstructor();
	foreach ( array( 'draht' => $wir, 'kann' => $kann ) as $n => $w ) {
		$e = new ReflectionProperty( 'FDP_Imap', $n );
		$e->setAccessible( true );
		$e->setValue( $imap, $w );
	}
	$imap->anzahl = 1;
	$GLOBALS['fdp_test_halten'][] = $server;
	return $imap;
};
$nummern = range( 20000, 1 );
$ok( $leitung( array( 'SORT' ), '* SORT ' . implode( ' ', $nummern ) . "\r\nF1 OK fertig\r\n" )->suchen() === $nummern, '20.000 Mails mit SORT' );
sort( $nummern );
$ok( $leitung( array(), '* SEARCH ' . implode( ' ', $nummern ) . "\r\nF1 OK fertig\r\n" )->suchen() === array_reverse( $nummern ), '20.000 Mails ohne SORT' );
$ok( $leitung( array( 'SORT' ), "* SORT\r\nF1 OK fertig\r\n" )->suchen() === array(), 'Keine Treffer' );
$art = function ( $antwort ) use ( $leitung ) {
	try {
		$leitung( array(), $antwort )->anmelden( 'a', 'b' );
	} catch ( FDP_Fehler $e ) {
		return $e->art;
	}
	return 'drin';
};
$ok( $art( "F1 NO [UNAVAILABLE] Temporary failure\r\n" ) === 'verbindung', 'Störung ist kein falsches Passwort' );
$ok( $art( "F1 NO [AUTHENTICATIONFAILED] nein\r\n" ) === 'anmeldung', 'Falsches Passwort' );

// Ordner am Namen erkennen
$ordner = new class() extends FDP_Imap {
	public function ordner() {
		$aus = array();
		foreach ( array( 'Archiv/Papierkorb', 'INBOX', 'INBOX/Gesendet', 'Papierkorb' ) as $n ) {
			$aus[] = array( 'name' => $n, 'titel' => $n, 'trenner' => '/', 'merkmale' => array() );
		}
		return $aus;
	}
};
$liste = fdp_ordner( $ordner );
$ok( fdp_ordner_mit_rolle( $liste, 'papierkorb' ) === 'Papierkorb', 'Unterordner im Archiv ist nicht der Papierkorb', $liste );
$ok( fdp_ordner_mit_rolle( $liste, 'gesendet' ) === 'INBOX/Gesendet', 'Ordner unter dem Posteingang', $liste );

// Schlüssel
$probe = function ( array $werte ) {
	$code = 'define("ABSPATH","/");';
	foreach ( array_combine( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT' ), $werte ) as $n => $w ) {
		$code .= 'define(' . var_export( $n, true ) . ',' . var_export( $w, true ) . ');';
	}
	return shell_exec( 'php -r ' . escapeshellarg( $code . 'require ' . var_export( dirname( __DIR__, 2 ) . '/plugin/fohlendaten-postfach/inc/tresor.php', true ) . ';echo fdp_schluessel()===null?"nein":"ja";' ) );
};
$ok( $probe( array_fill( 0, 4, 'Füge hier deine Zeichenkette ein' ) ) === 'nein', 'Deutsche Platzhalter zählen nicht als Schlüssel' );
$ok( $probe( array( str_repeat( 'a', 64 ), str_repeat( 'b', 64 ), str_repeat( 'c', 64 ), str_repeat( 'd', 64 ) ) ) === 'ja', 'Echte Schlüssel' );

echo $zahl - $fehler, " von $zahl Bausteinen in Ordnung.\n";
exit( $fehler ? 1 : 0 );
