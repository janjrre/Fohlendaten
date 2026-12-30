<?php
/**
 * Seite nicht gefunden.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_neu = dct_beitraege( array( 'numberposts' => 3 ) );
?>
<main id="main" class="fehlt">
	<header class="auftakt auftakt--dunkel">
		<div class="auftakt__text">
			<p class="auftakt__jahr" aria-hidden="true">404</p>
			<h1>Diese Seite steht im Abseits</h1>
			<p class="auftakt__vor">Vielleicht hat sich die Adresse geändert. Such nach dem Beitrag oder geh zurück zur <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Startseite</a>.</p>
		</div>
	</header>
	<div class="liste">
		<?php get_search_form(); ?>
		<?php if ( $dct_neu ) : ?>
			<section class="fehlt__neu" aria-labelledby="neu-titel">
				<h2 class="ueberschrift" id="neu-titel">Neu im Blog</h2>
				<?php
				foreach ( $dct_neu as $dct_p ) {
					dct_zeile( $dct_p, 'h3' );
				}
				dct_fotozeile( $dct_neu );
				?>
			</section>
		<?php endif; ?>
	</div>
	<?php echo dct_stoebern_reihe(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
<?php
get_footer();
