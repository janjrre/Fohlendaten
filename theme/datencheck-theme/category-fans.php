<?php
/**
 * Alle Beiträge der Rubrik „Fans“, der neueste zuerst.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_liste = dct_fans_beitraege();
?>
<main id="main" class="fans fans--seite">
	<?php echo dct_schal( 'h1', 'Fans' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php the_archive_description( '<div class="titelkopf__satz">', '</div>' ); ?>
	<?php if ( $dct_liste ) : ?>
		<div class="fans__reihe" style="--n:<?php echo count( $dct_liste ); ?>">
			<?php
			foreach ( $dct_liste as $dct_i => $dct_p ) {
				dct_kachel( $dct_p, false, 'h2', $dct_i ? ( $dct_i % 2 && count( $dct_liste ) - 1 === $dct_i ? 'halb-breit' : 'halb' ) : 'gross', ! $dct_i );
			}
			?>
		</div>
		<?php dct_fotozeile( $dct_liste ); ?>
	<?php else : ?>
		<p class="titelkopf__satz">Hier gibt es noch nichts zu lesen.</p>
	<?php endif; ?>
	<?php echo dct_wege( array( array( dct_seite_url( 'auswaerts' ), 'Alle Auswärtsfahrten auf der Karte' ), array( ( get_category_by_slug( 'kull' ) && dct_kull_geschichten() ) ? get_category_link( get_category_by_slug( 'kull' ) ) : '', 'Geschichten aus der Kull' ), array( dct_seite_url( 'geschichte' ), 'Gladbachs Geschichte seit 1900' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
<?php
get_footer();
