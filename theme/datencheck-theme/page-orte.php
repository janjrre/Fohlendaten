<?php
/**
 * Seite „Gladbachs Orte“: links bleibt die Karte stehen, rechts kommen die zehn Orte nacheinander. Am Handy steht die Karte darüber.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$dct_orte = dct_orte();
	$dct_war  = array();
	?>
	<main id="main" class="orte" data-orte>
		<header class="orte__kopf">
			<h1><?php the_title(); ?></h1>
			<p class="titelkopf__satz"><?php echo esc_html( dct_orte_satz() ); ?></p>
		</header>
		<div class="orte__buehne">
			<nav class="orte__karte" id="karte" aria-label="Die Orte auf der Karte">
				<div class="orte__blatt">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/bilder/orte.svg?v=' . DCT_VERSION ); ?>" width="1000" height="<?php echo (int) DCT_ORTE_HOCH; ?>" alt="">
					<?php echo dct_orte_striche(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
					<ol>
						<?php
						foreach ( $dct_orte as $dct_id => $dct_o ) :
							$dct_p = dct_orte_punkt( $dct_o['lage'] );
							?>
						<li class="<?php echo esc_attr( 'r' === $dct_o['schild'][2] ? 'endet' : 'beginnt' ); ?>" style="<?php echo esc_attr( '--x:' . $dct_p[0] / 10 . '%;--y:' . round( $dct_p[1] / DCT_ORTE_HOCH * 100, 2 ) . '%;--sx:' . $dct_o['schild'][0] / 10 . '%;--sy:' . round( $dct_o['schild'][1] / DCT_ORTE_HOCH * 100, 2 ) . '%' ); ?>"><i></i><a href="#<?php echo esc_attr( $dct_id ); ?>"><?php echo esc_html( $dct_o['name'] ); ?></a></li>
						<?php endforeach; ?>
					</ol>
					<p class="orte__mass" aria-hidden="true">1 km</p>
				</div>
				<p class="orte__quelle"><span class="orte__strich">Umzug 2004</span> <span>Karte: <a href="https://www.openstreetmap.org/copyright" rel="license noopener">© OpenStreetMap-Mitwirkende</a></span></p>
			</nav>
			<div class="orte__liste">
			<?php
			foreach ( $dct_orte as $dct_id => $dct_o ) {
				echo dct_ort_html( $dct_id, $dct_o, $dct_war ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
			}
			?>
			<section class="orte__fuss">
				<h2>Einmal rundherum</h2>
				<p><?php echo esc_html( 'Von Ort zu Ort sind es in dieser Reihenfolge Luftlinie ' . number_format( dct_orte_runde(), 0, ',', '.' ) . ' Kilometer. Mit dem Rad schaffst du das an einem Nachmittag. In den Wohnhäusern leben heute andere Leute, deshalb steht dort nur die Straße.' ); ?></p>
				<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
				<p class="klein">Quellen: <a href="https://www.domradio.de/artikel/wie-die-borussia-bei-der-maria-aus-moenchengladbach-laufen-lernt" rel="noopener">domradio.de</a>, <a href="https://www.t-online.de/sport/id_87773992/-waren-wie-heilige-gladbach-vor-50-jahren-erstmals-meister.html" rel="noopener">t-online</a> und <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach" rel="noopener">Wikipedia</a> (Gründung, Kirche, Fohlen-Kicker), <a href="https://urbano-portal.de/elf-kilometer-fohlenelf/" rel="noopener">urbano</a> (Borussia-Ball, Alter Markt, Karstraße), <a href="https://www.kuladig.de/Objektansicht/O-63986-20130408-2" rel="noopener">KuLaDig</a> (Bökelberg), <a href="https://artsandculture.google.com/story/bgXBvkQb5wjRAQ" rel="noopener">Vereinsmuseum bei Google Arts &amp; Culture</a> (Autokorso) und dessen <a href="https://artsandculture.google.com/story/SQUB6qLyy34fEg" rel="noopener">Geschichte über Netzer</a> (Elternhaus, Lovers’ Lane), <a href="https://www.t-online.de/sport/fussball/id_70991282/guenter-netzer-feiert-koenig-vom-boekelberg-wird-70-jahre-alt.html" rel="noopener">t-online</a> (Weisweilers Satz), <a href="https://ran.joyn.de/sports/fussball/bundesliga/fussballer-manager-geschaeftsmann-die-leben-des-guenter-netzer-75528" rel="noopener">ran</a> (der Lederball), <a href="https://www.11-km.de/lovers-lane/" rel="noopener">11km.de</a> (Lovers’ Lane heute), <a href="https://bildungsparkmg.de/uv06/" rel="noopener">BildungsPark Mönchengladbach</a> (Tante Titti), <a href="http://glubberer.de/m/muller__ludwig/muller__ludwig.html" rel="noopener">Glubberer</a> nach dem Kicker von 1978 (Ludwig Müller in Haßfurt), <a href="https://de.wikipedia.org/wiki/Lothar_Matth%C3%A4us" rel="noopener">Wikipedia über Lothar Matthäus</a> (Armin Veh), <a href="https://mags.de/friedhoefe/" rel="noopener">mags</a> (Friedhof), <a href="https://deinmg.de/2024/06/21/7-orte-fuer-fussballfans-in-moenchengladbach/" rel="noopener">deinmg.de</a> (Park). Die Spiele zählen wir selbst.</p>
			</section>
			</div>
		</div>
	</main>
	<?php
endwhile;
get_footer();
