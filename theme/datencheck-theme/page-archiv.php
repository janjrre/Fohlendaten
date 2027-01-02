<?php
/**
 * Seite „Das Gladbach-Archiv“: vorn die Suche und ein Sprung zu jedem Fach, darunter alles zum Nachschlagen und Ausprobieren in sechs Fächern.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<main id="main" class="stoebern">
	<?php
	// phpcs:disable WordPress.Security.EscapeOutput -- in den Funktionen escaped
	echo dct_archiv_auftakt( 'h1' );
	echo dct_archiv_register();
	echo dct_stoebern_regal( 'dunkel', dct_regale()['archiv'] );
	echo dct_stoebern_regal( 'hell', dct_regale()['saison'], 'Diese Saison', 2, '', dct_stoebern_saison() );
	echo dct_stoebern_regal( 'gruen', dct_regale()['raten'], 'Raten und nachlesen', 1, dct_stoebern_zufall() );
	// phpcs:enable
	?>
	<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
</main>
<?php
get_footer();
