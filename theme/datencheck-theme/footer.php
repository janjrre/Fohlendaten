<?php defined( 'ABSPATH' ) || exit; ?>
<?php echo dct_wege_dazu(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
<footer class="fuss">
	<?php if ( is_front_page() ) : ?>
		<figure class="fuss__bild"><?php echo dct_motiv( 'abend' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><figcaption class="bildtext"><?php echo dct_motiv_nachweis( 'abend' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></figcaption></figure>
	<?php endif; ?>
	<div class="fuss__innen">
		<div class="fuss__blog">
			<p><a class="marke" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a></p>
			<p>Datenchecks und Geschichten über Borussia Mönchengladbach. In jedem Beitrag steht, woher die Zahlen kommen.</p>
			<p class="klein">Unabhängiger Fanblog, nicht verbunden mit Borussia Mönchengladbach.</p>
			<?php if ( dct_vorschau() ) : ?><p class="klein">Vorschau mit Entwürfen. Alle anderen sehen bis zum Start nur die Hinweisseite.</p><?php endif; ?>
		</div>
		<?php $dct_links = dct_geschlossen() ? '' : dct_hauptlinks(); if ( $dct_links ) : ?><nav aria-label="Rubriken"><ul><?php echo $dct_links; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></nav><?php endif; ?>
		<?php $dct_links = dct_extralinks(); if ( $dct_links ) : ?><nav aria-label="Ausprobieren und nachschlagen"><ul><?php echo $dct_links; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></nav><?php endif; ?>
		<nav aria-label="Fußzeile">
			<?php
			if ( has_nav_menu( 'fuss' ) ) {
				wp_nav_menu( array( 'theme_location' => 'fuss', 'container' => false, 'depth' => 1 ) );
			} else {
				echo '<ul>' . dct_pflichtlinks() . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
			}
			?>
		</nav>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
