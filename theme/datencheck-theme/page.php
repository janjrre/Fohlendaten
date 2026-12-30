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
			<?php if ( is_page( 'ueber' ) ) : ?>
				<header class="auftakt auftakt--dunkel">
					<div class="auftakt__text"><h1><?php the_title(); ?></h1><?php if ( has_excerpt() ) : ?><p class="auftakt__vor"><?php echo esc_html( dct_auszug( get_post() ) ); ?></p><?php endif; ?></div>
					<figure class="auftakt__bild" style="--ausschnitt:50% 78%"><div class="auftakt__foto"><?php echo dct_motiv( 'nordkurve', 'gross', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div><figcaption class="bildtext"><?php echo dct_motiv_nachweis( 'nordkurve' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></figcaption></figure>
				</header>
			<?php else : ?>
				<header class="auftakt auftakt--seite"><div class="auftakt__text"><h1><?php the_title(); ?></h1></div></header>
			<?php endif; ?>
			<div class="entry-content"><?php the_content(); ?><?php wp_link_pages(); ?></div>
		</article>
	</main>
	<?php
endwhile;

get_footer();
