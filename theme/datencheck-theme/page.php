<?php
/**
 * Statische Seite (Über den Blog, Impressum, Datenschutz).
 */
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="beitrag beitrag--seite">
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="auftakt auftakt--seite">
				<div class="auftakt__text"><h1><?php the_title(); ?></h1></div>
				<?php if ( is_page( 'ueber' ) ) : ?><figure class="auftakt__bild"><?php echo dct_motiv( 'nordkurve', 'gross', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?><figcaption class="bildtext"><?php echo dct_motiv_nachweis( 'nordkurve' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></figcaption></figure><?php endif; ?>
			</header>
			<div class="entry-content"><?php the_content(); ?><?php wp_link_pages(); ?></div>
		</article>
	</main>
	<?php
endwhile;

get_footer();
