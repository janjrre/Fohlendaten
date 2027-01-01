<?php
/**
 * Übersicht: eine Zeile je Gegner, der Balken ist so lang wie die Zahl der Spiele.
 */
defined( 'ABSPATH' ) || exit;
$dct_liste = array();
foreach ( dct_duell_vereine() as $dct_name => $dct_spiele ) {
	$dct_liste[] = array( (string) $dct_name, count( $dct_spiele ), dct_bilanz( $dct_spiele ) );
}
usort( $dct_liste, fn( $a, $b ) => array( $b[1], $b[2][0] ) <=> array( $a[1], $a[2][0] ) );
$dct_max   = $dct_liste ? $dct_liste[0][1] : 1;
$dct_abc   = array_flip( array_map( 'strval', array_keys( dct_duell_vereine() ) ) );
$dct_bilanz = dct_gegner_bilanzen();
?>
<main id="main" class="duelle-alle">
	<header class="titelkopf">
		<h1><?php the_title(); ?></h1>
		<p class="titelkopf__fazit"><?php echo esc_html( count( $dct_liste ) . ' Gegner seit 1965. Am liebsten spielt Borussia Mönchengladbach gegen ' . dct_gegner_den( (string) array_key_first( $dct_bilanz ) ) . ', am wenigsten gern gegen ' . dct_gegner_den( (string) array_key_last( $dct_bilanz ) ) . '.' ); ?></p>
		<p class="titelkopf__satz">Je länger der Balken, desto öfter ging es gegeneinander. Dahinter steht, wie viel Prozent der Spiele Gladbach gewann. Lieblingsgegner und Angstgegner kommen auf mindestens 20 Spiele.</p>
	</header>
	<section class="duelle-alle__liste" aria-label="Alle Gegner">
		<p class="trainer__sort mit-js" role="group" aria-label="Reihenfolge"><button type="button" data-sort="n" aria-pressed="true">Meiste Spiele</button><button type="button" data-sort="q" aria-pressed="false">Beste Bilanz</button><button type="button" data-sort="abc" aria-pressed="false">A bis Z</button></p>
		<ul class="trainer__legende" aria-hidden="true"><li class="ist-s">Sieg</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage</li></ul>
		<p class="klein" data-hinweis hidden>Siege in Prozent, ab 20 Ligaspielen. Wer seltener da war, steht unter dem Strich.</p>
		<ol>
			<?php foreach ( $dct_liste as $dct_l ) : $dct_q = round( $dct_l[2][0] / $dct_l[1] * 100 ); ?>
			<li<?php echo $dct_l[1] < 10 ? ' class="ist-selten"' : ''; ?> data-n="<?php echo (int) $dct_l[1]; ?>" data-q="<?php echo esc_attr( $dct_l[1] < 20 ? -1 : round( $dct_l[2][0] / $dct_l[1], 5 ) ); ?>" data-p="<?php echo esc_attr( round( $dct_l[2][0] / $dct_l[1], 5 ) ); ?>" data-abc="<?php echo (int) $dct_abc[ $dct_l[0] ]; ?>"><a href="<?php echo esc_url( dct_duell_url( $dct_l[0] ) ); ?>"><b><?php echo esc_html( $dct_l[0] ); ?></b><span class="balken" aria-hidden="true" style="--w:<?php echo esc_attr( round( $dct_l[1] / $dct_max * 100, 1 ) ); ?>%"><?php echo dct_bilanz_balken( $dct_l[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span><em><?php echo (int) $dct_q; ?><small> %</small></em><span class="zahlen"><?php echo esc_html( dct_menge( $dct_l[1], 'Spiel', 'Spiele' ) . ', ' . dct_menge( $dct_l[2][0], 'Sieg', 'Siege' ) ); ?></span></a></li>
			<?php endforeach; ?>
		</ol>
	</section>
	<div class="zeiten__fuss">
		<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
		<p class="klein">Alle Ligaspiele, auch die aus der zweiten Liga. Pokal, Europapokal und Relegation sind nicht dabei. Der MSV Duisburg hieß bis Anfang 1967 Meidericher SV. <?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
	</div>
</main>
