<?php
/**
 * Seite „Spieltag live“: alle Stände, die Tabelle dazu und was sie für Gladbach bedeuten. Unter /spieltag/13/ jeder andere Spieltag der Saison.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_nr = dct_spieltag_gewaehlt();
$dct_d  = $dct_nr ? dct_spieltag_kopf() : dct_spieltag();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="spieltag">
		<?php
		if ( $dct_d ) :
			$dct_a = $dct_nr ? null : dct_spieltag_antwort( $dct_d );
			$dct_w = array( ! $dct_nr && $dct_d['wir'] ? dct_zettel_link( (int) $dct_d['nr'], $dct_d['wir']['fertig'] ) : array( $dct_nr ? dct_spieltag_url( (int) dct_spieltag_jetzt( dct_liga( true ) )['nr'] ) : '', 'Der aktuelle Spieltag' ), array( dct_prognose_seite() ? get_permalink( dct_prognose_seite() ) : '', 'Steigt Gladbach ab?' ), array( dct_rechner_link(), 'Restprogramm tippen' ) );
			$dct_s = $dct_nr ? dct_spieltag_vorspann( $dct_d ) : ( ! $dct_d['angefangen'] ? 'Ab dem ersten Anpfiff laufen hier alle Stände mit, dazu die Tabelle in diesem Moment. Und wie es um Borussia Mönchengladbach stünde, wenn es dabei bliebe.' : ( $dct_d['fertig'] && $dct_d['weiter'] ? dct_spieltag_satz( $dct_d ) . ' Der ' . $dct_d['weiter']['nr'] . '. Spieltag beginnt am ' . wp_date( 'l, j. F, \u\m G:i', $dct_d['weiter']['von'] ) . "\u{a0}Uhr." : '' ) );
			?>
		<header class="titelkopf spieltag__titel">
			<?php echo dct_spieltag_blaettern( (int) $dct_d['nr'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<h1><?php echo (int) $dct_d['nr']; ?>. Spieltag</h1>
			<?php if ( $dct_s ) : ?><p class="titelkopf__satz"><?php echo esc_html( trim( $dct_s ) ); ?></p><?php endif; ?>
		</header>
		<?php if ( $dct_nr ) : ?>
			<?php echo dct_spieltag_html( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php else : ?>
		<div data-spieltag="<?php echo esc_url( home_url( '/?dct_spieltag=1' ) ); ?>" data-stand="<?php echo esc_attr( wp_json_encode( array_diff_key( $dct_a, array( 'html' => 1 ) ) ) ); ?>"><?php echo $dct_a['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
		<p class="screen-reader-text" aria-live="polite" data-ansage></p>
		<?php endif; ?>
		<?php echo dct_spieltag_alle( (int) $dct_d['nr'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="spieltag__fuss">
			<?php if ( ! $dct_nr && trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<?php if ( $dct_a ) : ?><p class="klein" data-uhr<?php echo $dct_a['uhr'] ? '' : ' hidden'; ?>><?php echo esc_html( $dct_a['uhr'] ); ?></p><?php endif; ?>
			<p class="klein"><?php echo dct_saison_stand( dct_saison() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>. Lizenz: <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>. <?php echo ! $dct_d['fertig'] && empty( $dct_d['offen'] ) && dct_fernsehen_gruppe( end( $dct_d['spiele'] )['zeit'], $dct_d['spiele'] ) ? dct_fernsehen_quelle() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>Rechnung: Fohlendaten.</p>
			<?php echo dct_wege( $dct_w ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<?php else : ?>
		<header class="titelkopf"><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Gerade gibt es keinen Spieltag. Sobald die Saison läuft, stehen hier alle Spiele.</p></header>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
