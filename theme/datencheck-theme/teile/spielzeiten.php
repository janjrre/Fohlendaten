<?php
/**
 * Übersicht: eine Kachel je Spielzeit, zehn in einer Reihe.
 */
defined( 'ABSPATH' ) || exit;
$dct_zeiten  = dct_profil_zeiten();
$dct_fertig  = array_values( array_filter( $dct_zeiten, fn( $z ) => ! $z['neu'] ) );
$dct_meister = count( array_filter( $dct_fertig, fn( $z ) => in_array( 'Meister', $z['titel'], true ) ) );
$dct_ab      = 0;
foreach ( $dct_fertig as $dct_i => $dct_z ) {
	$dct_ab += 1 === $dct_z['liga'] && 2 === ( $dct_fertig[ $dct_i + 1 ]['liga'] ?? 0 ) ? 1 : 0;
}
?>
<main id="main" class="zeiten">
	<header class="titelkopf">
		<h1><?php the_title(); ?></h1>
		<p class="titelkopf__satz"><?php echo esc_html( count( $dct_zeiten ) . ' Spielzeiten seit dem Aufstieg 1965' . ( count( $dct_zeiten ) > count( $dct_fertig ) ? ', die laufende mitgezählt. Dazu ' : ', ' ) . dct_zahlwort( $dct_meister ) . ' Meistertitel, ' . dct_zahlwort( $dct_ab ) . ' Abstiege. Jede Linie zeigt den Weg von Borussia Mönchengladbach durch die Tabelle, vom ersten bis zum letzten Spiel. Je höher sie verläuft, desto besser stand Gladbach. Weiter unten geht es zurück bis 1904.' ); ?></p>
		<ul class="zeiten__legende" aria-hidden="true"><li class="ist-meister">Meister</li><li class="ist-pokal">Pokal oder UEFA-Cup gewonnen</li><li class="ist-zweite">Zweite Liga</li></ul>
	</header>
	<ol class="zeiten__raster">
		<?php foreach ( $dct_zeiten as $dct_z ) { echo dct_zeit_kachel( $dct_z ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</ol>
	<section class="vorzeit" id="vorher" aria-labelledby="z-vorher">
		<h2 class="ueberschrift" id="z-vorher">Davor: viermal rauf, zweimal runter</h2>
		<p>Bis zum Aufstieg 1965 spielte Borussia im Westen. Die Oberliga war bis 1963 die höchste Klasse, in Deutschland gab es fünf davon. Jedes Kästchen ist ein Ligaspiel.</p>
		<ul class="vorzeit__legende" aria-hidden="true"><li class="ist-s">Sieg</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage</li></ul>
		<?php echo dct_vorzeit_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<p class="klein">Abschlusstabellen: RSSSF, Gerd Heuser und Andreas Werner. Von den drei Spielzeiten in der 2. Liga West nennt Wikipedia Platz, Tore und Punkte, aber keine Siege. In den ersten beiden davon gab es zwei Gruppen. Bei gleichen Punkten zählte damals der Torquotient.</p>
	</section>
	<?php echo dct_urzeit_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<div class="zeiten__fuss">
		<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
		<h2 class="ueberschrift">Woher die Zahlen kommen</h2>
		<p>Den Platz nach jedem Spieltag rechnen wir aus allen Ergebnissen der Liga aus. Es zählt der Stand am Abend vor Gladbachs nächstem Spiel. Die Abschlusstabellen haben wir Zeile für Zeile mit einer zweiten Quelle verglichen.</p>
		<p class="klein"><?php echo dct_archiv_quelle() . dct_csv_hinweis( 'spielzeiten' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
	</div>
</main>
