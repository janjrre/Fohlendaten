<?php
/**
 * Seite „Stöbern“: alles zum Nachschlagen und Ausprobieren, sortiert in drei Regale.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<main id="main" class="stoebern">
	<header class="titelkopf">
		<h1><?php the_title(); ?></h1>
		<p class="titelkopf__satz"><?php echo esc_html( 'Zum Nachschlagen und Ausprobieren: ' . number_format( count( dct_alle_spiele() ), 0, ',', '.' ) . ' Ligaspiele, ' . count( dct_duell_vereine() ) . ' Gegner, ' . count( array_unique( array_column( dct_trainer_liste(), 0 ) ) ) . ' Trainer' . ( dct_seite_url( 'gladbacher' ) ? ' und ' . count( dct_gladbacher() ) . ' Spieler' : '' ) . '.' ); ?></p>
	</header>
	<?php
	// phpcs:disable WordPress.Security.EscapeOutput -- in der Funktion escaped
	echo dct_stoebern_regal( 'Diese Saison', 'hell', array( 'prognose', 'spieler', 'spieltag', 'vergleich', 'transfers', 'abpfiff', 'rettungsrechner', 'deine-elf', 'stadionheft' ), '', 2 );
	echo dct_stoebern_regal( 'Seit 1965', 'dunkel', array( 'jedes-spiel', 'geschichte', 'saisonschal', 'Spiele' => array( 'deine-spiele', 'zu-hause', 'auswaerts', 'ueberraschungen', 'minute-fuer-minute', 'spielarchiv', 'geburtstag' ), 'Köpfe und Gegner' => array( 'gladbacher', 'torjaeger', 'trainer', 'duelle' ), 'Jahre und Pokale' => array( 'spielzeiten', 'pokal', 'grosse-abende', 'fotos' ) ), '', 3 );
	echo dct_stoebern_regal( 'Zum Mitraten und Nachlesen', 'gruen', array( 'raetsel', 'tippspiel', 'quiz', 'begriffe' ), dct_stoebern_zufall() );
	// phpcs:enable
	?>
	<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
	<?php get_search_form(); ?>
</main>
<?php
get_footer();
