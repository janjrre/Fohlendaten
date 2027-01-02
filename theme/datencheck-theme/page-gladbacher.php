<?php
/**
 * Seite „Alle Gladbacher“: jeder Name an einer Wand, nach Jahrzehnten, je mehr Spiele, desto größer. Darunter hat jeder seine eigene Seite.
 */
defined( 'ABSPATH' ) || exit;
get_header();
if ( dct_gladbacher_gewaehlt() ) {
	the_post();
	get_template_part( 'teile/gladbacher', null, array( 'mann' => dct_gladbacher_gewaehlt() ) );
	get_footer();
	return;
}
$dct_alle  = dct_gladbacher();
$dct_zehn  = array();
foreach ( $dct_alle as $dct_e ) {
	$dct_zehn[ intdiv( max( 1955, $dct_e['z'][0][0] ?? 1955 ), 10 ) * 10 ][] = $dct_e;
}
ksort( $dct_zehn );
$dct_meiste = $dct_alle;
uasort( $dct_meiste, fn( $a, $b ) => $b['sp'] <=> $a['sp'] );
$dct_meiste = array_slice( $dct_meiste, 0, 3 );
$dct_gross   = fn( $e ) => $e['sp'] > 299 ? 6 : ( $e['sp'] > 199 ? 5 : ( $e['sp'] > 99 ? 4 : ( $e['sp'] > 49 ? 3 : ( $e['sp'] > 19 ? 2 : 1 ) ) ) );
while ( have_posts() ) :
	the_post();
	?>
<main id="main" class="wand">
	<header class="titelkopf">
		<h1><?php the_title(); ?></h1>
		<p class="titelkopf__satz"><?php echo esc_html( count( $dct_alle ) . ' Spieler von früher bis heute. Je mehr Ligaspiele, desto größer steht der Name. Tipp auf einen, dann erzählt er dir seine Geschichte.' ); ?></p>
		<p class="wand__regel">Wir zählen jeden mit mindestens einem Pflichtspiel für die erste Mannschaft. Aus der Zeit vor 1965 fehlen noch viele, deshalb findest du anderswo auch höhere Zahlen.</p>
	</header>
	<?php $dct_heute = dct_gladbacher_heute(); ?>
	<?php if ( 4 === count( $dct_heute ) ) : ?>
	<section class="wand__lang" aria-labelledby="w-lang">
		<h2 id="w-lang">Ausführlich erzählt</h2>
		<?php echo dct_gladbacher_karten( $dct_heute ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php dct_fotozeile_zu( $dct_heute ); ?>
	</section>
	<?php endif; ?>
	<p class="wand__zufall"><a class="pfeil" href="<?php echo esc_url( trailingslashit( get_permalink() ) . 'zufall/' ); ?>" rel="nofollow">Überrasch mich mit irgendeinem</a></p>
	<form class="wand__wahl mit-js" role="search" aria-label="Gladbacher finden">
		<label for="w-name">Name</label>
		<input id="w-name" type="search" autocomplete="off" autocapitalize="off" spellcheck="false">
		<p role="group" aria-label="Auswahl"><?php foreach ( array( '' => 'Alle', 'Tor' => 'Tor', 'Abwehr' => 'Abwehr', 'Mittelfeld' => 'Mittelfeld', 'Sturm' => 'Sturm', 'lang' => 'Ausführlich erzählt' ) as $dct_k => $dct_t ) : ?><button type="button" data-pos="<?php echo esc_attr( $dct_k ); ?>" aria-pressed="<?php echo '' === $dct_k ? 'true' : 'false'; ?>"><?php echo esc_html( $dct_t ); ?></button><?php endforeach; ?></p>
		<p class="wand__stand" role="status" data-stand></p>
	</form>
	<nav class="wand__sprung" aria-label="Zu den Jahrzehnten"><ol><?php foreach ( array_keys( $dct_zehn ) as $dct_jahr ) : ?><li><a href="#w-<?php echo (int) $dct_jahr; ?>"><?php echo esc_html( 1950 === $dct_jahr ? 'Vor 1960' : $dct_jahr . 'er' ); ?></a></li><?php endforeach; ?></ol></nav>
	<?php foreach ( $dct_zehn as $dct_jahr => $dct_liste ) : ?>
	<section class="wand__zeit" aria-labelledby="w-<?php echo (int) $dct_jahr; ?>">
		<h2 id="w-<?php echo (int) $dct_jahr; ?>"><?php echo esc_html( 1950 === $dct_jahr ? 'Vor 1960' : $dct_jahr . 'er' ); ?></h2>
		<ul><?php foreach ( $dct_liste as $dct_e ) : ?><li class="ist-<?php echo (int) $dct_gross( $dct_e ); ?>" data-pos="<?php echo esc_attr( $dct_e['p'] ); ?>"<?php echo dct_gladbacher_gross( $dct_e['id'] ) ? ' data-lang' : ''; ?>><?php echo dct_gladbacher_link( $dct_e, '', dct_lager_gesicht( $dct_e['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li> <?php endforeach; ?></ul>
	</section>
	<?php endforeach; ?>
	<p class="klein wand__quelle"><?php echo dct_gladbacher_quelle() . dct_csv_hinweis( 'spieler' ) . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
</main>
	<?php
endwhile;
get_footer();
