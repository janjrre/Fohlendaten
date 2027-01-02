<?php
/**
 * Seite „Kalender“: das ganze Jahr als Bild, jeder Tag mit allen Gladbach-Spielen seit 1965. Dahinter steckt für jeden Tag ein eigenes Blatt.
 */
defined( 'ABSPATH' ) || exit;
get_header();
if ( dct_tage_gewaehlt() ) {
	the_post();
	get_template_part( 'teile/tag', null, array( 'tag' => dct_tage_gewaehlt() ) );
	get_footer();
	return;
}
$dct_heute = dct_tage_heute();
$dct_monat = dct_tage_monate();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="kal">
		<div class="kal__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Ein ganzes Jahr Gladbach, jeder Tag mit allen Spielen, Geburtstagen und Fotos von genau diesem Datum. Grün sind die Tage, an denen öfter gewonnen als verloren wurde.' ); ?></p>
			</header>
			<a class="kal__heute" href="<?php echo esc_url( dct_tage_url( $dct_heute ) ); ?>">
				<span class="kal__zettel"><b><?php echo (int) ( $dct_heute % 100 ); ?><span class="screen-reader-text">.</span></b> <span><?php echo esc_html( DCT_MONATE[ intdiv( $dct_heute, 100 ) ] ); ?></span></span>
				<span class="kal__dazu"><strong>Heute</strong> <span><?php echo esc_html( dct_tage_satz( $dct_heute ) ); ?></span></span>
			</a>
			<section class="kal__jahr" aria-labelledby="k-jahr">
				<h2 class="screen-reader-text" id="k-jahr">Alle Tage</h2>
				<?php echo dct_tage_gitter() . dct_tage_legende(); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
			</section>
		</div>
		<section class="kal__besondere" aria-labelledby="k-besondere">
			<h2 class="ueberschrift" id="k-besondere">Tage, die auffallen</h2>
			<ul>
				<?php foreach ( dct_tage_besondere() as list( $dct_t, $dct_u, $dct_s ) ) : ?>
				<li><span class="kal__zettel" aria-hidden="true"><b><?php echo (int) ( $dct_t % 100 ); ?></b> <span><?php echo esc_html( DCT_MONATE[ intdiv( $dct_t, 100 ) ] ); ?></span></span><div><h3><a href="<?php echo esc_url( dct_tage_url( $dct_t ) ); ?>"><span class="screen-reader-text"><?php echo esc_html( dct_tage_name( $dct_t ) ); ?>: </span><?php echo esc_html( $dct_u ); ?></a></h3><p><?php echo esc_html( $dct_s ); ?></p></div></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
		if ( $dct_monat ) :
			$dct_gut   = array_search( max( $dct_monat ), $dct_monat, true );
			$dct_mies  = array_search( min( $dct_monat ), $dct_monat, true );
			$dct_zahl  = fn( $w ) => number_format( $w, 2, ',', '' );
			$dct_hoch  = max( array_column( $dct_monat, 0 ) );
			?>
		<section class="kal__monate" aria-labelledby="k-monate">
			<div>
				<h2 class="ueberschrift" id="k-monate"><?php echo esc_html( 'Der ' . DCT_MONATE[ $dct_mies ] . ' ist der schlechteste Monat' ); ?></h2>
				<p><?php echo esc_html( 'Im ' . DCT_MONATE[ $dct_mies ] . ' holt Gladbach in der Liga im Schnitt ' . $dct_zahl( $dct_monat[ $dct_mies ][0] ) . ' Punkte je Spiel, im ' . DCT_MONATE[ $dct_gut ] . ' sind es ' . $dct_zahl( $dct_monat[ $dct_gut ][0] ) . '.' ); ?></p>
				<p class="klein"><?php echo esc_html( 'Alle Ligaspiele seit 1965, ein Sieg zählt immer drei Punkte. Im Juni und Juli gab es dafür zu wenige Spiele.' ); ?></p>
			</div>
			<ol>
				<?php foreach ( $dct_monat as $dct_m => list( $dct_w, $dct_n ) ) : ?>
				<li class="<?php echo $dct_m === $dct_gut ? 'ist-gut' : ( $dct_m === $dct_mies ? 'ist-mies' : 'ist-mitte' ); ?>"><span><?php echo esc_html( DCT_MONATE[ $dct_m ] ); ?></span><i style="--w:<?php echo esc_attr( round( $dct_w / $dct_hoch, 4 ) ); ?>" aria-hidden="true"></i><b><?php echo esc_html( $dct_zahl( $dct_w ) ); ?></b></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php endif; ?>
		<section class="kal__quelle">
			<h2 class="ueberschrift">Was im Kalender steht</h2>
			<p><?php echo esc_html( 'Alle Ligaspiele der Profis seit 1965 und alle Spiele in DFB-Pokal, Europapokal und Relegation, bei denen wir den genauen Tag kennen, dazu Ligapokal, Weltpokal und Supercup. Von der U23 stehen die Spielzeiten 2008 bis 2013 und 2019 bis 2026 darin, von den Frauen die Liga seit 2019 und der DFB-Pokal, von U19 und U17 die Bundesliga seit 2019 und die Endrunden davor. Die Ligaspiele der laufenden Saison von U23 und Frauen kommen im Sommer dazu. Außerdem die Geburtstage der Gladbacher, der erste Tag jedes Trainers seit 1964 und ein paar Daten aus der Zeit davor. Der Kalender wächst nach jedem Spiel.' ); ?></p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</section>
	</main>
	<?php
endwhile;
get_footer();
