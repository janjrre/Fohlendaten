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
		</div>
	</main>
	<?php
endwhile;
get_footer();
