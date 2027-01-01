<?php
/**
 * Seite „Das Gladbach-Archiv“: vorn die Wand mit den Gesichtern, darunter alles zum Nachschlagen und Ausprobieren in drei Regalen.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<main id="main" class="stoebern">
	<?php
	// phpcs:disable WordPress.Security.EscapeOutput -- in den Funktionen escaped
	echo dct_archiv_auftakt( 'h1' );
	echo dct_stoebern_regal( 'Zum Nachschlagen', 'dunkel', dct_regale()['archiv'], '', 2 );
	echo dct_stoebern_regal( 'Diese Saison', 'hell', dct_regale()['saison'], '', 2 );
	echo dct_stoebern_regal( 'Zum Mitraten und Nachlesen', 'gruen', dct_regale()['raten'], dct_stoebern_zufall() );
	// phpcs:enable
	?>
	<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
</main>
<?php
get_footer();
