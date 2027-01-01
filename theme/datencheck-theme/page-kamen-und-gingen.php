<?php
/**
 * Seite „Kamen und gingen“: woher die Gladbacher seit 1965 kamen, wohin sie gingen, wer zurückkam.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_da = count( dct_wechsel_vereine() ) > 12;
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="kommen">
		<?php
		if ( $dct_da ) :
			$dct_zeiten  = dct_wechsel_zeiten();
			$dct_kam     = dct_wechsel_spitze( 0 );
			$dct_ging    = dct_wechsel_spitze( 1 );
			$dct_bayern  = dct_wechsel_muenchen();
			$dct_wieder  = count( dct_wechsel_zurueck() );
			$dct_ab      = array_map( fn( $w ) => count( $w[1] ), $dct_zeiten );
			$dct_bruch   = array_search( max( $dct_ab ), $dct_ab, true );
			$dct_abstieg = str_contains( dct_spielzeit_rang( dct_spielzeit( $dct_bruch - 1 ) ), 'Abstieg' );
			$dct_summe   = fn( $i, $mit ) => array_sum( array_map( fn( $w ) => count( array_filter( $w[ $i ], fn( $x ) => ! $mit || '' !== $x[1] ) ), $dct_zeiten ) );
			?>
		<div class="kommen__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Seit 1965 kamen, soweit bekannt, die meisten von ' . dct_aufzaehlung( $dct_kam[1] ) . '. Die meisten gingen zu ' . dct_aufzaehlung( $dct_ging[1] ) . '. Tipp auf einen Verein, dann siehst du die Namen.' ); ?></p>
			</header>
			<h2 class="screen-reader-text">Die Vereine mit den meisten Wechseln</h2>
			<p class="tausch__kopf" aria-hidden="true"><span>Kamen</span><span>Gingen</span></p>
			<?php echo dct_wechsel_tausch_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
			<?php if ( $dct_bayern[1] ) : ?>
		<section class="kommen__muenchen" aria-labelledby="w-bayern">
			<h2 class="ueberschrift" id="w-bayern"><?php echo esc_html( dct_mal( count( $dct_bayern[1] ), true ) . ' ging es nach München' ); ?></h2>
			<ol role="list">
				<?php foreach ( $dct_bayern[1] as $dct_x ) : ?>
				<li><p><b><?php echo (int) $dct_x[2]; ?></b> <?php echo dct_gladbacher_link( $dct_x[0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php echo dct_lager_gesicht( $dct_x[0]['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li>
				<?php endforeach; ?>
			</ol>
				<?php if ( $dct_bayern[0] ) : ?>
			<p><?php echo esc_html( 'Von den Bayern ' . ( 1 === count( $dct_bayern[0] ) ? 'kam' : 'kamen' ) . ' ' ) . dct_aufzaehlung( array_map( fn( $x ) => dct_gladbacher_link( $x[0] ) . ' ' . (int) $x[2], $dct_bayern[0] ) ) . '.'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				<?php endif; ?>
		</section>
			<?php endif; ?>
		<section class="kommen__zurueck" aria-labelledby="w-zurueck">
			<h2 class="ueberschrift" id="w-zurueck"><?php echo esc_html( dct_zahlwort( $dct_wieder, true ) . ' kamen zurück' ); ?></h2>
			<p class="unterzeile">Der grüne Balken zeigt die Jahre bei Gladbach. Wer nur verliehen war, zählt nicht.</p>
			<?php echo dct_wechsel_zurueck_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="kommen__umbruch" aria-labelledby="w-umbruch">
			<h2 class="ueberschrift" id="w-umbruch"><?php echo esc_html( ( $dct_abstieg ? 'Nach dem Abstieg ' . $dct_bruch : 'Nach der Saison ' . dct_zeit_name( $dct_bruch - 1 ) ) . ' gingen ' . dct_zahlwort( $dct_ab[ $dct_bruch ] ) ); ?></h2>
			<p class="unterzeile">Jede Spalte ist eine Spielzeit. Oben stehen die Neuen, unten alle, die im Jahr davor noch dabei waren.</p>
			<?php echo dct_wechsel_zeiten_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<div class="kommen__listen">
				<div><h3>Die meisten Neuen</h3><?php echo dct_wechsel_liste( 0 ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
				<div><h3>Die meisten Abgänge</h3><?php echo dct_wechsel_liste( 1 ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
			</div>
		</section>
		<section class="kommen__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<?php $dct_neu = dct_seite_url( 'transfers' ); ?>
			<?php if ( $dct_neu ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_neu ); ?>">Wer jetzt kommt und geht</a></p><?php endif; ?>
			<p class="klein"><?php echo esc_html( 'Gezählt sind alle, die irgendwann ein Pflichtspiel für Gladbach machten. Der Verein davor ist bei ' . $dct_summe( 0, true ) . ' von ' . $dct_summe( 0, false ) . ' Zugängen bekannt, der Verein danach bei ' . $dct_summe( 1, true ) . ' von ' . $dct_summe( 1, false ) . ' Abgängen. Die anderen stehen nur in der Zählung der Spielzeiten. Zweite Mannschaften zählen nicht als Verein, und wer nach einer Leihe zurückmusste, zählt bei seinem Verein nicht als Abgang. Daten: Wikidata (CC0) und Wikipedia.' ) . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spielerdaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
