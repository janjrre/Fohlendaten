<?php
/**
 * Seite „Spieltag live“: alle Stände, die Tabelle dazu und was sie für Gladbach bedeuten.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_d = dct_spieltag();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="spieltag">
		<?php
		if ( $dct_d ) :
			$dct_a = dct_spieltag_antwort( $dct_d );
			$dct_w = array( $dct_d['wir'] ? dct_zettel_link( (int) $dct_d['nr'], $dct_d['wir']['fertig'] ) : array( '', '' ), array( dct_prognose_seite() ? get_permalink( dct_prognose_seite() ) : '', 'Steigt Gladbach ab?' ), array( dct_rechner_link(), 'Restprogramm tippen' ) );
			?>
		<header class="titelkopf spieltag__titel">
			<h1><?php echo (int) $dct_d['nr']; ?>. Spieltag</h1>
			<?php if ( ! $dct_d['angefangen'] ) : ?><p class="titelkopf__satz">Ab dem ersten Anpfiff laufen hier alle Stände mit, dazu die Tabelle in diesem Moment. Und wie es um Borussia Mönchengladbach stünde, wenn es dabei bliebe.</p><?php elseif ( $dct_d['fertig'] && $dct_d['weiter'] ) : ?><p class="titelkopf__satz"><?php echo esc_html( 'Alle Spiele, alle Tore und was sie für Borussia Mönchengladbach bedeuten. Der ' . $dct_d['weiter']['nr'] . '. Spieltag beginnt am ' . wp_date( 'l, j. F, \u\m G:i', $dct_d['weiter']['von'] ) . "\u{a0}Uhr." ); ?></p><?php endif; ?>
		</header>
		<div data-spieltag="<?php echo esc_url( home_url( '/?dct_spieltag=1' ) ); ?>" data-stand="<?php echo esc_attr( wp_json_encode( array_diff_key( $dct_a, array( 'html' => 1 ) ) ) ); ?>"><?php echo $dct_a['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
		<p class="screen-reader-text" aria-live="polite" data-ansage></p>
		<div class="spieltag__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein" data-uhr<?php echo $dct_a['uhr'] ? '' : ' hidden'; ?>><?php echo esc_html( $dct_a['uhr'] ); ?></p>
			<p class="klein"><?php echo dct_saison_stand( dct_saison() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>. Lizenz: <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>. <?php echo $dct_d && ! $dct_d['fertig'] && dct_fernsehen_gruppe( end( $dct_d['spiele'] )['zeit'], $dct_d['spiele'] ) ? dct_fernsehen_quelle() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>Rechnung: Fohlendaten.</p>
			<?php echo dct_wege( $dct_w ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<?php else : ?>
		<header class="titelkopf"><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Gerade gibt es keinen Spieltag. Sobald die Saison läuft, stehen hier alle Spiele.</p></header>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
