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
		<p class="titelkopf__satz"><?php echo esc_html( count( $dct_fertig ) . ' Spielzeiten, ' . dct_zahlwort( $dct_meister ) . ' Meistertitel, ' . dct_zahlwort( $dct_ab ) . ' Abstiege. Jede Linie zeigt Gladbachs Weg durch die Tabelle, vom ersten bis zum letzten Spiel. Je höher sie verläuft, desto besser stand Gladbach.' ); ?></p>
		<ul class="zeiten__legende" aria-hidden="true"><li class="ist-meister">Meister</li><li class="ist-pokal">Pokal oder UEFA-Cup gewonnen</li><li class="ist-zweite">Zweite Liga</li></ul>
	</header>
	<ol class="zeiten__raster">
		<?php foreach ( $dct_zeiten as $dct_z ) { echo dct_zeit_kachel( $dct_z ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</ol>
	<div class="zeiten__fuss">
		<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content"><?php the_content(); ?></div><?php endif; ?>
		<h2 class="ueberschrift">Woher die Zahlen kommen</h2>
		<p>Den Platz nach jedem Spieltag rechnen wir aus allen Ergebnissen der Liga aus. Es zählt der Stand am Abend vor Gladbachs nächstem Spiel. Die Abschlusstabellen haben wir Zeile für Zeile mit einer zweiten Quelle verglichen.</p>
		<?php if ( dct_trainer_seite() ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( dct_trainer_seite() ) ); ?>">Alle Trainer seit 1965</a></p><?php endif; ?>
		<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
	</div>
</main>
