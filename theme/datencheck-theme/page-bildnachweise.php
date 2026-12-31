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
				<nav class="begriffe__liste" aria-label="Auf dieser Seite"><ul><?php if ( $dct_fotos ) : ?><li><a href="#fotos"><?php echo count( $dct_fotos ) + 2; ?> Fotos</a></li><?php endif; ?><?php if ( dct_lager() ) : ?><li><a href="#lager">Fotos bei Spielern und Spielen</a></li><?php endif; ?><li><a href="#zahlen">Woher die Zahlen kommen</a></li><?php echo in_array( 'fotos', array_column( dct_werkzeuge(), 'slug' ), true ) ? '<li><a href="' . esc_url( home_url( '/fotos/' ) ) . '">Gladbach in Bildern</a></li>' : ''; ?></ul></nav>
			</header>
			<div class="entry-content">
				<?php the_content(); ?>
				<?php if ( $dct_fotos ) : ?>
					<ul class="nachweise" id="fotos">
						<?php foreach ( array( 'abend' => array( home_url( '/' ), 'Startseite' ), 'nordkurve' => array( home_url( '/ueber/' ), 'Über den Blog' ) ) as $dct_m => $dct_wo ) : ?>
							<li><?php echo dct_motiv( $dct_m, 'klein' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p><?php echo dct_motiv_nachweis( $dct_m ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?><br>In: <a href="<?php echo esc_url( $dct_wo[0] ); ?>"><?php echo esc_html( $dct_wo[1] ); ?></a></p></li>
						<?php endforeach; ?>
						<?php foreach ( $dct_fotos as $dct_id => $dct_wo ) : ?>
							<li><?php echo is_int( $dct_id ) ? wp_get_attachment_image( $dct_id, 'medium', false, array( 'sizes' => '9rem', 'loading' => 'lazy' ) ) : dct_foto_html( $dct_id, '(min-width:1px) 9rem' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><p><b><?php echo esc_html( is_int( $dct_id ) ? get_the_title( $dct_id ) : dct_foto_inhalt( $dct_id ) ); ?></b><br><?php echo dct_nachweis( $dct_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion bereinigt ?><br>In: <?php echo implode( ', ', array_map( fn( $p ) => '<a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</a>', $dct_wo ) ); // phpcs:ignore ?></p></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( dct_lager() ) : $dct_leute = array_count_values( preg_replace( '/^(Stadtarchiv Mönchengladbach), .*$/u', '$1', array_column( dct_lager(), 'u' ) ) ); arsort( $dct_leute ); ?>
					<h2 id="lager">Fotos bei Spielern und Spielen</h2>
					<p><?php echo esc_html( 'Auf den Seiten der Gladbacher und der einzelnen Spiele stehen ' . count( dct_lager() ) . ' weitere Fotos. Fotograf, Lizenz und Quelle nennt die Zeile unter jedem Bild. „Ausschnitt“ heißt, dass wir das Bild beschnitten haben. An drei Luftbildern aus dem Stadtarchiv Mönchengladbach haben wir auch Helligkeit und Kontrast angepasst. Mehr ist an keinem verändert.' ); ?></p>
					<p><?php echo esc_html( 'Die Fotos stammen von ' . dct_aufzaehlung( array_map( fn( $n, $z ) => $n . ( $z > 1 ? " ($z)" : '' ), array_keys( $dct_leute ), $dct_leute ) ) . '. Danke dafür.' ); ?></p>
					<h3 id="portraets">Kleine Porträts</h3>
					<?php $dct_koepfe = dct_lager_portraets(); ?>
					<p><?php echo esc_html( 'In „Alle Gladbacher“ und in der Trainerliste stehen kleine Porträts neben den Namen. Es sind Ausschnitte aus diesen Fotos, hier alle ' . count( $dct_koepfe ) . ' mit Fotograf, Lizenz und Quelle.' ); ?></p>
					<ul class="koepfe"><?php foreach ( $dct_koepfe as $dct_k ) : ?><li><b><?php echo esc_html( $dct_k[1] ); ?></b> <?php echo dct_lager_nachweis( array( 'x' => false ) + $dct_k[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li><?php endforeach; ?></ul>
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
