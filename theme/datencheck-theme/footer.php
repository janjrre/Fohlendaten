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
		<?php
		$dct_wege = dct_geschlossen() ? array() : dct_hauptwege();
		foreach ( array( 'aktuell' => array( 'Aktuell', dct_menuepunkte( $dct_wege['aktuell'] ?? array() ) ), 'archiv' => array( 'Das Gladbach-Archiv', dct_menuepunkte( $dct_wege['archiv'] ?? array() ) ), 'mit' => array( 'Mitmachen', dct_extralinks() ) ) as $dct_k => $dct_g ) :
			if ( '' !== $dct_g[1] ) :
				?>
		<nav aria-labelledby="fuss-<?php echo esc_attr( $dct_k ); ?>"><p class="fuss__titel" id="fuss-<?php echo esc_attr( $dct_k ); ?>"><?php echo esc_html( $dct_g[0] ); ?></p><ul><?php echo $dct_g[1]; // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></ul></nav>
				<?php
			endif;
		endforeach;
		?>
		<nav aria-labelledby="fuss-blog">
			<p class="fuss__titel" id="fuss-blog">Der Blog</p>
			<?php
			if ( has_nav_menu( 'fuss' ) ) {
				wp_nav_menu( array( 'theme_location' => 'fuss', 'container' => false, 'depth' => 1 ) );
			} else {
				echo '<ul>' . dct_menuepunkte( $dct_wege['blog'] ?? array() ) . dct_pflichtlinks() . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped
			}
			?>
		</nav>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
