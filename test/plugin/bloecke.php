<?php
/** Prüft die Ausgabe der Blöcke. Aufruf: php bloecke.php <ordner> */
require __DIR__ . '/laden.php';
$html = do_blocks( '<!-- wp:dcw/kurzfazit {"leitfrage":"Wer trifft?"} --><!-- wp:paragraph --><p>Alle.</p><!-- /wp:paragraph --><!-- /wp:dcw/kurzfazit -->' );
gleich( 'Kasten heißt „Das Wichtigste“', str_contains( $html, 'Das Wichtigste' ), true );
gleich( 'Alte Überschrift ist weg', str_contains( $html, 'Kurzfazit' ), false );
gleich( 'Leitfrage und Inhalt stehen drin', str_contains( $html, 'Wer trifft?' ) && str_contains( $html, 'Alle.' ), true );
$html = do_blocks( '<!-- wp:dcw/kurzfazit {"leitfrage":"\u003cscript\u003ealert(1)\u003c/script\u003e"} --><!-- /wp:dcw/kurzfazit -->' );
gleich( 'Leitfrage wird maskiert', str_contains( $html, '<script>alert' ), false );
$html = do_blocks( '<!-- wp:dcw/diagramm {"titel":"Tore","quelle":"Testdaten","daten":"Rot; 3\nBlau; 5","dezimalen":0} /-->' );
gleich( 'Diagramm zeigt Titel, Reihen und Quelle', str_contains( $html, 'Tore' ) && str_contains( $html, 'Rot' ) && str_contains( $html, 'Blau' ) && str_contains( $html, 'Testdaten' ), true );
gleich( 'Tabelle nennt keinen Platzhalter als Spaltennamen', str_contains( $html, 'Wert 1' ), false );
$html = do_blocks( '<!-- wp:dcw/diagramm {"titel":"\u003cimg src=x onerror=alert(1)\u003e","daten":"\u003cb\u003eA\u003c/b\u003e; 1"} /-->' );
gleich( 'Diagramm maskiert Eingaben', str_contains( $html, '<img src=x' ) || str_contains( $html, '<b>A</b>' ), false );
$html = do_blocks( '<!-- wp:dcw/diagramm {"titel":"Tore","daten":"Rot; 3","className":"is-style-gegner \u0022onclick=x"} /-->' );
gleich( 'Diagramm übernimmt die CSS-Klasse und maskiert sie', str_contains( $html, 'dcw-diagramm is-style-gegner' ) && ! str_contains( $html, '"onclick' ), true );
ende();
