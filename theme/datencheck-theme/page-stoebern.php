<?php
/**
 * Seite „Stöbern“: alle Seiten zum Nachschlagen und Ausprobieren als Wand aus Kacheln.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_rest = count( dct_werkzeuge() ) % 4;
?>
<main id="main" class="stoebern<?php echo 0 === $dct_rest ? ' stoebern--vier' : ( 1 === $dct_rest ? ' stoebern--band' : '' ); ?>">
	<header class="stoebern__kopf">
		<h1><?php the_title(); ?></h1>
		<p><?php echo esc_html( number_format( count( dct_alle_spiele() ), 0, ',', '.' ) . ' Ligaspiele, ' . count( dct_duell_vereine() ) . ' Gegner, ' . count( array_unique( array_column( dct_trainer_liste(), 0 ) ) ) . ' Trainer. Schwarz ist zum Nachschlagen, Grün zum Mitmachen.' ); ?></p>
	</header>
	<?php echo dct_stoebern_kacheln( array( 'prognose', 'duelle', 'abpfiff', 'pokal', 'deine-elf', 'raetsel', 'trainer', 'rettungsrechner', 'spielarchiv', 'spielzeiten', 'geburtstag', 'begriffe', 'quiz' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content"><?php the_content(); ?></div><?php endif; ?>
	<?php get_search_form(); ?>
</main>
<?php
get_footer();
