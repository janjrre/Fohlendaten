<?php
/**
 * Seite „Quiz“: dunkel wie die Geschichten aus der Kull.
 */
defined( 'ABSPATH' ) || exit;
get_header();
wp_enqueue_script( 'dct-quiz', get_template_directory_uri() . '/js/quiz.js', array( 'dct-bild' ), DCT_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="quizseite">
		<div class="quizseite__innen">
			<h1><?php the_title(); ?></h1>
			<?php
			$dct_inhalt = apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Filter von WordPress
			$dct_fragen = preg_match_all( '/<li[^>]*class="[^"]*\bfrage\b/', $dct_inhalt );
			?>
			<?php if ( $dct_fragen ) : ?><p class="titelkopf__satz"><?php echo esc_html( dct_zahlwort( $dct_fragen, true ) . ' Fragen zum alten Bökelberg. Jede richtige Antwort ist ein Tor für dich, jede falsche eins für die Kull.' ); ?></p><?php endif; ?>
			<?php echo $dct_inhalt; // phpcs:ignore WordPress.Security.EscapeOutput -- fertiger Inhalt der Seite ?>
			<noscript><p>Zum Mitspielen braucht das Quiz JavaScript. Die Auflösungen lassen sich auch so aufklappen.</p></noscript>
		</div>
		<?php $dct_foto = dct_foto( get_post() ); if ( $dct_foto ) : ?>
			<figure class="quizseite__bild"><?php echo dct_foto_html( $dct_foto[0], 'motiv', $dct_foto[1], true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption></figure>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
