<?php
/**
 * Seite „Begriffe“: oben alle Begriffe zum Springen, darunter die Erklärungen.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="beitrag beitrag--seite begriffe">
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="auftakt auftakt--seite"><div class="auftakt__text"><h1><?php the_title(); ?></h1></div></header>
			<nav class="begriffe__liste" aria-label="Begriffe"><ul>
				<?php foreach ( dct_begriffe() as $dct_b ) : ?><li><a href="#<?php echo esc_attr( $dct_b['id'] ); ?>"><?php echo esc_html( $dct_b['name'] ); ?></a></li><?php endforeach; ?>
			</ul></nav>
			<div class="entry-content"><?php the_content(); ?></div>
		</article>
	</main>
	<?php
endwhile;
get_footer();
