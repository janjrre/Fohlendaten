<?php
/**
 * Seite „Stöbern“: alle Seiten zum Nachschlagen und Ausprobieren als Wand aus Kacheln.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_oben = array( 'prognose', 'spieltag' );
$dct_da   = array_intersect( $dct_oben, array_column( dct_werkzeuge(), 'slug' ) );
?>
<main id="main" class="stoebern<?php echo ( count( dct_werkzeuge() ) - count( $dct_da ) ) % 4 ? '' : ' stoebern--vier'; ?>">
	<header class="stoebern__kopf">
		<h1><?php the_title(); ?></h1>
		<p><?php echo esc_html( number_format( count( dct_alle_spiele() ), 0, ',', '.' ) . ' Ligaspiele, ' . count( dct_duell_vereine() ) . ' Gegner, ' . count( array_unique( array_column( dct_trainer_liste(), 0 ) ) ) . ' Trainer. Schwarz ist zum Nachschlagen, Grün zum Mitmachen.' ); ?></p>
	</header>
	<?php echo dct_stoebern_kacheln( $dct_oben, 'h2', ' stoebern__oben' . ( 1 === count( $dct_da ) ? ' stoebern__oben--eins' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php echo dct_stoebern_kacheln( array( 'duelle', 'abpfiff', 'pokal', 'deine-elf', 'raetsel', 'trainer', 'rettungsrechner', 'spielarchiv', 'spielzeiten', 'geburtstag', 'begriffe', 'quiz' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content"><?php the_content(); ?></div><?php endif; ?>
	<?php get_search_form(); ?>
</main>
<?php
get_footer();
