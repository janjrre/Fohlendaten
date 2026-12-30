<?php
/**
 * Alle Geschichten aus der Kull mit Zeitstrahl, das jüngste Jahr zuerst.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_liste = dct_kull_geschichten();
?>
<main id="main" class="kull kull--seite">
	<div class="kull__innen">
		<div class="kull__oben">
		<div>
		<h1 class="ueberschrift">Aus der Kull</h1>
		<?php if ( category_description() ) : ?>
			<div class="kull__text"><?php echo wp_kses_post( category_description() ); ?></div>
		<?php else : ?>
			<p class="kull__text">„De Kull“ nannten die Leute in der Gegend die Kiesgrube, aus der der Bökelberg wurde, Gladbachs Stadion bis 2004. Hier stehen Geschichten aus dieser Zeit.</p>
		<?php endif; ?>
		</div>
		<?php echo dct_kalenderblatt( 'h2' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<?php dct_zeitstrahl(); ?>
		<div class="kacheln kacheln--alle">
			<?php
			foreach ( $dct_liste as $dct_i => $dct_p ) {
				dct_kachel( $dct_p, 0 === $dct_i, 'h2', in_array( count( $dct_liste ), array( 4, 5, 8 ), true ) ? 'halb' : 'mittel', 0 === $dct_i );
			}
			?>
		</div>
		<?php echo dct_elf_dabei(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php echo dct_titel_spielzeiten(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php echo dct_wege( array( array( dct_seite_url( 'geschichte' ), 'Rauf und runter: Gladbachs Geschichte seit 1900' ), array( dct_seite_url( 'spielzeiten' ), 'Alle Spielzeiten seit 1965' ), array( dct_seite_url( 'quiz' ), 'Quiz: Wie gut kennst du die Kull?' ), array( dct_seite_url( 'geburtstag' ), 'Gladbach an deinem Geburtstag' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php dct_fotozeile( $dct_liste ); ?>
	</div>
</main>
<?php
get_footer();
