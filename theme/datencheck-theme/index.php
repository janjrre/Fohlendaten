<?php
/**
 * Übersicht, Archive und Suche.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_plural = array( 'datencheck' => 'Datenchecks', 'dossier' => 'Dossiers', 'gegner' => 'Gegner-Analysen', 'vorbericht' => 'Vorberichte', 'spiel-in-zahlen' => 'Spiele in Zahlen', 'meinung' => 'Meinungen' );
?>
<main id="main" class="liste">
	<header class="liste__kopf">
		<?php if ( is_search() ) : ?>
			<?php $dct_suche = trim( get_search_query( false ) ); ?>
			<?php if ( $dct_suche === '' ) : ?>
				<h1>Suche</h1>
			<?php else : ?>
				<p class="rubrik">Suche</p>
				<h1>„<?php echo esc_html( $dct_suche ); ?>“</h1>
				<?php $dct_treffer = is_paged() ? array() : dct_suche_treffer( $dct_suche ); ?>
				<?php if ( have_posts() ) : ?><p class="meta"><?php echo esc_html( $GLOBALS['wp_query']->found_posts . ( 1 === (int) $GLOBALS['wp_query']->found_posts ? ' Beitrag' : ' Beiträge' ) ); ?></p><?php endif; ?>
			<?php endif; ?>
		<?php elseif ( is_archive() ) : ?>
			<h1><?php echo esc_html( is_category() ? ( $dct_plural[ get_queried_object()->slug ] ?? single_cat_title( '', false ) ) : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
			<?php the_archive_description( '<div class="vor">', '</div>' ); ?>
		<?php else : ?>
			<h1>Alle Beiträge</h1>
		<?php endif; ?>
	</header>
	<?php
	echo dct_suche_kasten( $dct_treffer ?? array() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
	if ( have_posts() ) {
		$dct_alle = array();
		while ( have_posts() ) {
			the_post();
			dct_zeile( get_post(), 'h2', true );
			$dct_alle[] = get_post();
		}
		dct_fotozeile( $dct_alle );
		the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'Neuere', 'next_text' => 'Ältere' ) );
	} else {
		echo '<p class="vor">' . ( is_search() ? ( empty( $dct_treffer ) ? 'Dazu gibt es hier noch nichts.' : 'Einen Beitrag dazu gibt es noch nicht.' ) : 'Hier gibt es noch nichts zu lesen.' ) . '</p>';
		get_search_form();
	}
	?>
</main>
<?php
get_footer();
