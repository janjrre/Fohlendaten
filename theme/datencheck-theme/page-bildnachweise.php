<?php
/**
 * Seite „Bildnachweise“: Text der Seite und darunter alle Fotos aus Beiträgen und Seiten mit Urheber,
 * Lizenz und Quelle. Die Liste entsteht aus den Beschriftungen in der Mediathek.
 */
defined( 'ABSPATH' ) || exit;
get_header();

$dct_fotos = dct_fotos_alle();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="beitrag beitrag--seite nachweisseite">
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<header class="titelkopf">
				<h1><?php the_title(); ?></h1>
				<nav class="begriffe__liste" aria-label="Auf dieser Seite"><ul><?php if ( $dct_fotos ) : ?><li><a href="#fotos"><?php echo count( $dct_fotos ) + 2; ?> Fotos</a></li><?php endif; ?><li><a href="#zahlen">Woher die Zahlen kommen</a></li><?php echo in_array( 'fotos', array_column( dct_werkzeuge(), 'slug' ), true ) ? '<li><a href="' . esc_url( home_url( '/fotos/' ) ) . '">Gladbach in Bildern</a></li>' : ''; ?></ul></nav>
			</header>
			<div class="entry-content">
				<?php the_content(); ?>
				<?php if ( $dct_fotos ) : ?>
					<ul class="nachweise" id="fotos">
						<?php foreach ( array( 'abend' => array( home_url( '/' ), 'Startseite' ), 'nordkurve' => array( home_url( '/ueber/' ), 'Über den Blog' ) ) as $dct_m => $dct_wo ) : ?>
							<li><?php echo dct_motiv( $dct_m, 'klein' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p><?php echo dct_motiv_nachweis( $dct_m ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?><br>In: <a href="<?php echo esc_url( $dct_wo[0] ); ?>"><?php echo esc_html( $dct_wo[1] ); ?></a></p></li>
						<?php endforeach; ?>
						<?php foreach ( $dct_fotos as $dct_id => $dct_wo ) : ?>
							<li><?php echo wp_get_attachment_image( $dct_id, 'medium', false, array( 'sizes' => '9rem', 'loading' => 'lazy' ) ); ?><p><b><?php echo esc_html( get_the_title( $dct_id ) ); ?></b><br><?php echo dct_nachweis( $dct_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion bereinigt ?><br>In: <?php echo implode( ', ', array_map( fn( $p ) => '<a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</a>', $dct_wo ) ); // phpcs:ignore ?></p></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<h2 id="zahlen">Woher die Zahlen kommen</h2>
				<?php foreach ( array( dct_archiv_quelle_lang(), dct_zeiten_quelle(), dct_pokal_quelle(), dct_zettel_quelle_lang() ) as $dct_q ) : ?>
					<p><?php echo dct_zusammen( $dct_q ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
				<?php endforeach; ?>
				<p>Aufstellungen der Spiele aus der Kull: <a href="https://datencenter.dfb.de/" rel="noopener">DFB-Datencenter</a>, <a href="https://de.wikipedia.org/wiki/B%C3%BCchsenwurfspiel" rel="noopener">Wikipedia</a> für das 7:1 gegen Inter und <a href="https://rsssf.org/tablesd/duitec-borussiam86.html" rel="noopener">RSSSF</a> für das 5:1 gegen Real.</p>
				<p>Orte und Entfernungen auf der Seite „Auswärts“: <a href="https://www.geonames.org/" rel="noopener">GeoNames</a>, Lizenz <a href="https://creativecommons.org/licenses/by/4.0/deed.de" rel="license noopener">CC BY 4.0</a>. Umrisse der Karte: <a href="https://www.naturalearthdata.com/" rel="noopener">Natural Earth</a>, gemeinfrei.</p>
				<p>Spielstände und Tabellen der laufenden Saison: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Lizenz <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>. Die Werte in den Datenchecks nennt jeder Beitrag selbst.</p>
			</div>
		</article>
	</main>
	<?php
endwhile;

get_footer();
