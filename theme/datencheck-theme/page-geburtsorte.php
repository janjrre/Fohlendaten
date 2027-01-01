<?php
/**
 * Seite „Die Geburtsorte“: die Weltkarte mit Mönchengladbach in der Mitte, dazu wer aus der Stadt kommt, wer von ganz weit weg und wie sich das verschoben hat.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_liste = dct_wiege_liste();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="wiege">
		<?php
		if ( count( $dct_liste ) > 50 ) :
			list( $dct_jahr, $dct_da ) = dct_wiege_start();
			$dct_jahre                 = dct_wiege_jahre();
			$dct_z                     = $dct_jahre[ $dct_jahr ];
			$dct_e                     = $dct_liste[ $dct_da ];
			$dct_team                  = dct_wiege_saison( $dct_jahr );
			$dct_stadt                 = array_filter( $dct_liste, fn( $e ) => 0 === $e['km'] );
			$dct_weit                  = array_slice( array_reverse( $dct_liste, true ), 0, 10, true );
			$dct_erster                = current( $dct_weit );
			$dct_laender               = dct_wiege_laender();
			$dct_orte                  = dct_wiege_orte();
			$dct_ohne                  = count( dct_gladbacher() ) - count( $dct_liste );
			$dct_frueh                 = dct_wiege_nah( 1965, 1974 );
			$dct_spaet                 = dct_wiege_nah( $dct_jahr - 9, $dct_jahr );
			$dct_bayern                = 501;
			?>
		<div class="wiege__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'In der Mitte liegt Mönchengladbach, und jeder Punkt ist ein Gladbacher. ' . count( $dct_stadt ) . ' wurden in der Stadt geboren, ' . $dct_erster['n'] . ' in ' . $dct_erster['o'] . '.' ); ?> <span class="mit-js">Schieb den Regler durch die Jahre oder tipp auf einen Punkt.</span></p>
			</header>
			<figure class="wiege__bild">
				<?php echo dct_wiege_karte( $dct_jahr, $dct_da ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen und feste Klassen ?>
				<figcaption>Jeder Ring ist zehnmal so weit weg wie der davor, deshalb sieht die Welt so verbogen aus. Die Himmelsrichtungen stimmen. Grün ist die gewählte Saison, grau sind alle anderen.</figcaption>
			</figure>
			<div class="wiege__wer<?php echo dct_lager_gesicht( $dct_da ) ? '' : ' ohne-bild'; ?>">
				<span class="wiege__gesicht" data-gesicht><?php echo str_replace( 'loading="lazy"', 'loading="eager"', dct_lager_gesicht( $dct_da ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span>
				<div>
					<h2 data-name><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h2>
					<p data-ort><?php echo esc_html( dct_wiege_ort( $dct_e ) ); ?></p>
					<p data-weg><?php echo esc_html( dct_wiege_weg( $dct_e ) ); ?></p>
					<p data-hier><?php echo esc_html( 'In Gladbach ' . dct_gladbacher_zeit( $dct_e ) ); ?></p>
				</div>
			</div>
			<section class="wiege__wahl" aria-labelledby="w-saison">
				<h2 id="w-saison" data-saison><?php echo esc_html( dct_zeit_name( $dct_jahr ) ); ?></h2>
				<p class="wiege__satz" data-satz><?php echo esc_html( 'Die Hälfte der Mannschaft ist' . ( $dct_z[3] ? ', soweit wir es wissen,' : '' ) . ' höchstens ' . dct_wiege_km( $dct_z[4] ) . ' entfernt geboren.' ); ?></p>
				<div class="wiege__regler mit-js"><button type="button" data-schritt="-1" aria-label="Eine Saison früher"><i class="winkel winkel--links"></i></button><input type="range" min="1965" max="<?php echo (int) $dct_jahr; ?>" value="<?php echo (int) $dct_jahr; ?>" aria-label="Saison" aria-valuetext="<?php echo esc_attr( dct_zeit_name( $dct_jahr ) ); ?>" autocomplete="off"><button type="button" data-schritt="1" aria-label="Eine Saison später" aria-disabled="true"><i class="winkel"></i></button></div>
				<p class="screen-reader-text" role="status" data-ansage></p>
			</section>
			<details class="wiege__team klapp" open>
				<summary data-team><?php echo esc_html( count( $dct_team ) . ' Spieler, von nah nach fern' ); ?></summary>
				<ol data-liste><?php echo implode( '', array_map( 'dct_wiege_zeile', $dct_team ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
				<p class="klein" data-ohne<?php echo $dct_z[3] ? '' : ' hidden'; ?>><?php echo esc_html( dct_wiege_ohne( $dct_z[3] ) ); ?></p>
			</details>
		</div>
		<section class="wiege__nah" aria-labelledby="w-nah">
			<h2 class="ueberschrift" id="w-nah">Immer weniger von nebenan</h2>
			<p class="unterzeile">Wie weit weg von Mönchengladbach die Spieler geboren sind, für jede Saison in Prozent</p>
			<div class="wiege__saeulen" aria-hidden="true" style="--anzahl:<?php echo count( $dct_jahre ); ?>"><?php foreach ( $dct_jahre as $dct_n ) : $dct_s = max( 1, $dct_n[0] + $dct_n[1] + $dct_n[2] ); // phpcs:ignore Squiz.ControlStructures.ControlSignature,Generic.Formatting.DisallowMultipleStatements ?><i style="--a:<?php echo esc_attr( round( 100 * $dct_n[0] / $dct_s, 1 ) ); ?>%;--b:<?php echo esc_attr( round( 100 * ( $dct_n[0] + $dct_n[1] ) / $dct_s, 1 ) ); ?>%"></i><?php endforeach; ?></div>
			<p class="wiege__jahre" aria-hidden="true" style="--anzahl:<?php echo count( $dct_jahre ); ?>"><?php foreach ( array_keys( $dct_jahre ) as $dct_i => $dct_j ) : ?><?php if ( 0 === $dct_j % 10 ) : ?><span style="--i:<?php echo (int) $dct_i; ?>"><?php echo (int) $dct_j; ?></span><?php endif; ?><?php endforeach; ?></p>
			<ul class="wiege__legende"><li><i></i>bis 100 Kilometer</li><li><i class="ist-mittel"></i>100 bis 600 Kilometer</li><li><i class="ist-weit"></i>noch weiter weg</li></ul>
			<p><?php echo esc_html( 'In den ersten zehn Jahren in der Bundesliga waren ' . $dct_frueh . ' von 100 Spielern höchstens 100 Kilometer entfernt geboren. In den letzten zehn sind es noch ' . $dct_spaet . '. Gezählt sind alle, deren Geburtsort wir kennen. Am Anfang fehlen uns einige, 1965/66 ' . dct_zahlwort( $dct_jahre[1965][3] ) . ' von ' . array_sum( array_slice( $dct_jahre[1965], 0, 4 ) ) . '.' ); ?></p>
			<p>Von nebenan kamen schon Ende der achtziger Jahre weniger. Im Dezember 1995 folgte das Bosman-Urteil, und der DFB hob die Begrenzung für Spieler aus ganz Europa auf. <?php echo esc_html( 'In den vier Jahren davor waren ' . dct_wiege_nah( 1992, 1995, 2 ) . ' von 100 mehr als 600 Kilometer entfernt geboren, in den fünf danach ' . dct_wiege_nah( 1996, 2000, 2 ) . '.' ); ?> Wer weit weg geboren ist, kann trotzdem um die Ecke aufgewachsen sein.</p>
		</section>
		<section class="wiege__stadt" aria-labelledby="w-stadt">
			<h2 class="ueberschrift" id="w-stadt"><?php echo esc_html( count( $dct_stadt ) . ' aus der Stadt' ); ?></h2>
			<p class="unterzeile">Geboren in Mönchengladbach, sortiert nach der ersten Saison</p>
			<?php uasort( $dct_stadt, fn( $a, $b ) => array( min( $a['j'] ), $a['n'] ) <=> array( min( $b['j'] ), $b['n'] ) ); ?>
			<ul><?php foreach ( $dct_stadt as $dct_x ) : ?><li><?php echo dct_gladbacher_link( $dct_x ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <small><?php echo (int) min( $dct_x['j'] ); ?></small></li><?php endforeach; ?></ul>
		</section>
		<section class="wiege__weit" aria-labelledby="w-weit">
			<h2 class="ueberschrift" id="w-weit">Die weitesten Wege</h2>
			<p class="unterzeile">Luftlinie vom Geburtsort nach Mönchengladbach in Kilometern. Diesmal ist nichts verbogen.</p>
			<ol>
				<?php foreach ( $dct_weit as $dct_id => $dct_x ) : ?>
				<li style="--w:<?php echo esc_attr( round( $dct_x['km'] / $dct_erster['km'], 4 ) ); ?>"><span class="wiege__gesicht"><?php echo dct_lager_gesicht_immer( $dct_x ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span><div><h3><?php echo dct_gladbacher_link( $dct_x ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <small><?php echo esc_html( dct_wiege_ort( $dct_x ) ); ?></small></h3><p><i aria-hidden="true"></i><b><?php echo esc_html( number_format( round( $dct_x['km'], -1 ), 0, ',', '.' ) ); ?></b></p></div></li>
				<?php endforeach; ?>
				<li class="ist-vergleich" style="--w:<?php echo esc_attr( round( $dct_bayern / $dct_erster['km'], 4 ) ); ?>"><span></span><div><h3>Zum Vergleich: München</h3><p><i aria-hidden="true"></i><b><?php echo (int) $dct_bayern; ?></b></p></div></li>
			</ol>
		</section>
		<section class="wiege__erzaehlt" aria-labelledby="w-erzaehlt">
			<h2 class="ueberschrift" id="w-erzaehlt">Sechs Anfänge</h2>
			<ul>
				<?php
				foreach ( dct_wiege_erzaehlt() as $dct_id => $dct_text ) :
					$dct_x = $dct_liste[ $dct_id ] ?? null;
					if ( ! $dct_x ) {
						continue;
					}
					?>
				<li><p class="wiege__ort"><?php echo esc_html( $dct_x['o'] ); ?></p><h3><?php echo dct_lager_gesicht_immer( $dct_x ) . dct_gladbacher_link( $dct_x ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( $dct_text ); ?></p></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="wiege__laender" aria-labelledby="w-laender">
			<div>
				<h2 class="ueberschrift" id="w-laender"><?php echo esc_html( count( $dct_laender ) . ' Länder' ); ?></h2>
				<p class="unterzeile">Gezählt nach den Grenzen von heute, jeder Punkt ein Spieler</p>
				<ol>
					<?php foreach ( $dct_laender as $dct_k => $dct_l ) : ?><?php if ( count( $dct_l ) > 2 ) : ?>
					<li><b><?php echo count( $dct_l ); ?></b><div><h3><?php echo esc_html( DCT_WIEGE_LAENDER[ $dct_k ] ); ?></h3><p aria-hidden="true"><?php echo str_repeat( '<i></i>', count( $dct_l ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p></div></li>
					<?php endif; ?><?php endforeach; ?>
				</ol>
				<?php
				foreach ( array( 2 => 'Je zwei aus: ', 1 => 'Je einer aus: ' ) as $dct_n => $dct_vorn ) {
					$dct_k = array_map( fn( $k ) => DCT_WIEGE_LAENDER[ $k ], array_keys( array_filter( $dct_laender, fn( $l ) => count( $l ) === $dct_n ) ) );
					echo $dct_k ? '<p class="wiege__rest">' . esc_html( $dct_vorn . dct_aufzaehlung( $dct_k ) . '.' ) . '</p>' : '';
				}
				?>
			</div>
			<div>
				<h2 class="ueberschrift">Orte, die öfter vorkommen</h2>
				<p class="unterzeile">Mindestens drei Gladbacher, ohne die Stadt selbst</p>
				<?php $dct_mal = array_count_values( array_map( 'dct_gladbacher_nach', $dct_liste ) ); ?>
				<ol>
					<?php foreach ( $dct_orte as $dct_o => $dct_l ) : ?>
					<li><b><?php echo count( $dct_l ); ?></b><div><h3><?php echo esc_html( $dct_o ); ?></h3><p><?php echo implode( ', ', array_map( fn( $id ) => dct_gladbacher_link( $dct_liste[ $id ], $dct_mal[ dct_gladbacher_nach( $dct_liste[ $id ] ) ] > 1 ? $dct_liste[ $id ]['n'] : dct_gladbacher_nach( $dct_liste[ $id ] ) ), $dct_l ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></div></li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
		<section class="wiege__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<details>
				<summary><?php echo esc_html( 'Alle ' . count( $dct_liste ) . ' Geburtsorte als Tabelle' ); ?></summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Spieler</th><th scope="col">Geboren in</th><th scope="col">Kilometer</th></tr></thead><tbody>
					<?php foreach ( $dct_liste as $dct_x ) : ?><tr><th scope="row"><?php echo dct_gladbacher_link( $dct_x ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></th><td><?php echo esc_html( dct_wiege_ort( $dct_x ) ); ?></td><td><?php echo esc_html( number_format( $dct_x['km'], 0, ',', '.' ) ); ?></td></tr><?php endforeach; ?>
				</tbody></table></div>
			</details>
			<details>
				<summary>Jede Saison als Tabelle</summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Saison</th><th scope="col">Bis 100 Kilometer</th><th scope="col">100 bis 600</th><th scope="col">Weiter weg</th><th scope="col">Unbekannt</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_jahre, true ) as $dct_j => $dct_n ) : ?><tr><th scope="row"><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></th><td><?php echo (int) $dct_n[0]; ?></td><td><?php echo (int) $dct_n[1]; ?></td><td><?php echo (int) $dct_n[2]; ?></td><td><?php echo (int) $dct_n[3]; ?></td></tr><?php endforeach; ?>
				</tbody></table></div>
			</details>
			<p class="klein"><?php echo esc_html( 'Auf der Karte steht jeder der ' . count( dct_gladbacher() ) . ' Gladbacher aus unserem Archiv, dessen Geburtsort wir kennen. ' . ( $dct_ohne ? 'Bei ' . $dct_ohne . ' kennen wir ihn nicht, die meisten von ihnen spielten vor 1970. ' : '' ) ); ?>Der Geburtsort sagt nicht, wo jemand aufgewachsen ist. Kommen mehrere aus demselben Ort, liegen ihre Punkte nebeneinander. Gemessen ist die Luftlinie von Ort zu Ort.</p>
			<p class="klein">Geburtsorte: Wikidata und Wikipedia, einige von uns berichtigt. Lage der Orte: <a href="https://www.geonames.org/">GeoNames</a>, <a href="https://creativecommons.org/licenses/by/4.0/deed.de">CC BY 4.0</a>. Umrisse: Natural Earth, gemeinfrei.<?php echo dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text, Adressen escaped ?></p>
		</section>
		<script type="application/json" id="w-daten"><?php echo wp_json_encode( dct_wiege_skript(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Geburtsorte sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
