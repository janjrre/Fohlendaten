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
			<?php the_content(); ?>
			<noscript><p>Zum Mitspielen braucht das Quiz JavaScript. Die Auflösungen lassen sich auch so aufklappen.</p></noscript>
		</div>
		<?php $dct_foto = dct_foto( get_post() ); if ( $dct_foto ) : ?>
			<figure class="quizseite__bild"><?php echo dct_foto_html( $dct_foto[0], 'text', $dct_foto[1], true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption></figure>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
