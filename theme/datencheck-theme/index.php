<?php
/**
 * Übersicht, Archive und Suche.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_plural = array( 'datencheck' => 'Datenchecks', 'dossier' => 'Dossiers', 'gegner' => 'Gegner-Analysen', 'vorbericht' => 'Vorberichte', 'spiel-in-zahlen' => 'Spiele in Zahlen', 'meinung' => 'Meinungen' );
// Vorberichte und Gegner-Analysen zeigen auch ohne Beitrag, gegen wen es als Nächstes geht.
$dct_rubrik = is_category() && ( have_posts() || ( is_category( array( 'vorbericht', 'gegner' ) ) && dct_naechstes_spiel() ) );
?>
<main id="main" class="<?php echo $dct_rubrik ? 'rubrikseite' : 'liste'; ?>">
	<header class="titelkopf<?php echo $dct_rubrik ? '' : ' liste__kopf'; ?>">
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
			<?php get_search_form( array( 'aria_label' => 'Suche ändern' ) ); ?>
		<?php elseif ( is_archive() ) : ?>
			<h1><?php echo esc_html( is_category() ? ( $dct_plural[ get_queried_object()->slug ] ?? single_cat_title( '', false ) ) : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
			<?php the_archive_description( '<div class="titelkopf__satz">', '</div>' ); ?>
			<?php if ( is_category( 'gegner' ) && dct_duelle_seite() ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( dct_duelle_seite() ) ); ?>"><?php echo esc_html( 'Alle ' . count( dct_duell_vereine() ) . ' Gegner seit 1965 mit Bilanz' ); ?></a></p><?php endif; ?>
		<?php else : ?>
			<h1>Alle Beiträge</h1>
		<?php endif; ?>
	</header>
	<?php
	echo dct_suche_kasten( $dct_treffer ?? array() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
	if ( $dct_rubrik ) {
		$dct_alle = $GLOBALS['wp_query']->posts;
		dct_rubrikseite( $dct_alle );
	} elseif ( have_posts() ) {
		$dct_alle = array();
		$dct_leer = is_search() && '' === $dct_suche;
		if ( $dct_leer ) {
			echo '<h2 class="ueberschrift">Alle Beiträge</h2>';
		}
		while ( have_posts() ) {
			the_post();
			dct_zeile( get_post(), $dct_leer ? 'h3' : 'h2', true );
			$dct_alle[] = get_post();
		}
		dct_fotozeile( $dct_alle );
		the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'Neuere', 'next_text' => 'Ältere' ) );
	} else {
		$dct_meint = is_search() && empty( $dct_treffer ) ? dct_suche_meintest( $dct_suche ) : '';
		if ( '' !== $dct_meint ) {
			echo '<p class="vor">Meintest du <a href="' . esc_url( get_search_link( $dct_meint ) ) . '">' . esc_html( $dct_meint ) . '</a>?</p>';
		} else {
			echo '<p class="vor">' . ( is_search() ? ( empty( $dct_treffer ) ? 'Dazu haben wir nichts gefunden. Vielleicht hilft ein einzelner Name, ein Datum wie „7. Januar 1967“ oder ein Ergebnis wie „12:0“.' : 'Einen Beitrag dazu gibt es noch nicht.' ) : 'Hier gibt es noch nichts zu lesen.' ) . '</p>';
		}
		if ( ! is_search() ) {
			get_search_form();
		}
		$dct_nichts = is_search() && empty( $dct_treffer );
	}
	?>
</main>
<?php
if ( ! empty( $dct_nichts ) ) {
	echo dct_stoebern_reihe(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
} elseif ( is_category() && ! is_paged() && count( $dct_alle ?? array() ) < 3 ) {
	// Solange eine Rubrik fast leer ist, geht es darunter mit Gladbachs Lage weiter.
	echo dct_lage(); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped
}
get_footer();
