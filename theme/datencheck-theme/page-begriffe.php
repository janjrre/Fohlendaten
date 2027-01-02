<?php
/**
 * Seite „Begriffe“: oben alle Begriffe zum Springen, darunter die Erklärungen.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	// Der erste Absatz steht im Kopf über den Knöpfen: erst worum es geht, dann die Auswahl.
	$dct_text = apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Filter von WordPress
	$dct_satz = preg_match( '#^\s*<p[^>]*>(.*?)</p>#s', $dct_text, $dct_m ) ? $dct_m[1] : '';
	$dct_text = $dct_satz ? substr( $dct_text, strlen( $dct_m[0] ) ) : $dct_text;
	?>
	<main id="main" class="beitrag beitrag--seite begriffe">
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="titelkopf"><h1><?php the_title(); ?></h1>
			<?php if ( $dct_satz ) : ?><p class="titelkopf__satz"><?php echo wp_kses_post( $dct_satz ); ?></p><?php endif; ?>
			<nav class="begriffe__liste begriffe__liste--viele" aria-label="Begriffe"><ul>
				<?php foreach ( dct_begriffe() as $dct_b ) : ?><li><a href="#<?php echo esc_attr( $dct_b['id'] ); ?>"><?php echo esc_html( $dct_b['name'] ); ?></a></li><?php endforeach; ?>
			</ul></nav></header>
			<div class="entry-content"><?php echo $dct_text; // phpcs:ignore WordPress.Security.EscapeOutput -- der Text der Seite, wie the_content() ihn ausgibt ?></div>
		</article>
	</main>
	<?php
endwhile;
get_footer();
