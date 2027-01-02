<?php
/**
 * Seite „Am Wetter lag es nicht“: alle Spiele seit 1965 nach der Temperatur des Tages, als Säulen über einem Thermometer.
 * Darunter: Punkte bei Regen, Schnee und Hitze, das Wetter an den großen Tagen, die äußersten Werte, drei Geschichten.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_g = dct_wetter_grade();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="wetter">
		<?php
		if ( isset( $dct_g[ DCT_WETTER_START ] ) ) :
			$dct_e    = $dct_g[ DCT_WETTER_START ];
			$dct_von  = array_key_first( $dct_g );
			$dct_bis  = array_key_last( $dct_g );
			$dct_alle = dct_wetter_spiele();
			$dct_n    = number_format( count( $dct_alle ), 0, ',', '.' );
			$dct_tag  = fn( $s ) => wp_date( 'j. F Y', $s['datum'] );
			$dct_bild = fn( $id, $form, $wo = '50% 50%', $text = null, $eilig = false ) => isset( dct_lager()[ $id ] ) ? '<figure>' . dct_foto_html( $id, $form, $wo, $eilig ) . '<figcaption>' . dct_unterschrift( $id, $text ) . '</figcaption></figure>' : '';
			?>
		<div class="wetter__kopf" data-wetter>
			<script type="application/json"><?php echo wp_json_encode( dct_wetter_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( "$dct_n Spiele in Deutschland seit 1965, und zu jedem das Wetter von damals: Temperatur, Regen, Schnee, Wind und Sonne, gemessen an der nächsten Station." ); ?></p>
			</header>
			<?php echo $dct_bild( 'park2012-heimweg', 'halb-breit', '50% 62%', 'Nasses Pflaster vor dem Borussia-Park nach dem 1:1 gegen den HSV am 24. Februar 2012. Von 20 bis 23 Uhr fiel ein Liter Regen auf den Quadratmeter.', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
			<section class="wetter__rohr" aria-labelledby="w-frage" style="--n:<?php echo count( $dct_g ); ?>;--x:<?php echo (int) ( DCT_WETTER_START - $dct_von ); ?>">
				<h2 id="w-frage">Wie warm wird es heute bei dir?</h2>
				<p class="wetter__klar">Jede Säule ist ein Grad. Je höher sie ist, desto mehr Spiele gab es bei dieser Temperatur. Gemeint ist die höchste des Spieltags.</p>
				<p class="wetter__legende"><span class="ist-s">Siege</span> <span class="ist-u">Remis</span> <span class="ist-n">Niederlagen</span></p>
				<div class="wetter__saeulen"><?php echo dct_wetter_saeulen(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><i class="wetter__marke" aria-hidden="true"></i></div>
				<div class="wetter__glas mit-js"><input type="range" min="<?php echo (int) $dct_von; ?>" max="<?php echo (int) $dct_bis; ?>" value="<?php echo (int) DCT_WETTER_START; ?>" aria-label="Höchste Temperatur des Tages" aria-valuetext="<?php echo esc_attr( dct_wetter_grad( DCT_WETTER_START ) ); ?>"></div>
				<p class="wetter__achse" aria-hidden="true"><?php foreach ( array_keys( $dct_g ) as $dct_i => $dct_k ) { echo 0 === $dct_k % 5 ? '<span style="--i:' . (int) $dct_i . '">' . esc_html( dct_wetter_kurz( $dct_k ) ) . '</span>' : ''; } ?></p>
				<div class="wetter__stand">
					<div class="wetter__zahl"><button type="button" class="mit-js" data-schritt="-1" aria-label="Ein Grad kälter">−</button><b data-zeigt="g"><?php echo esc_html( dct_wetter_kurz( DCT_WETTER_START ) ); ?></b><button type="button" class="mit-js" data-schritt="1" aria-label="Ein Grad wärmer">+</button></div>
					<p class="wetter__satz"><span data-zeigt="s"><?php echo esc_html( dct_wetter_satz( DCT_WETTER_START, $dct_e ) ); ?></span> <span data-zeigt="p"><?php echo esc_html( dct_wetter_quote( $dct_e ) ); ?></span></p>
					<dl>
						<?php foreach ( array( 3 => 'Am schönsten', 4 => 'Am schlimmsten' ) as $dct_i => $dct_t ) : ?>
						<div data-zeigt="<?php echo (int) $dct_i; ?>"<?php echo $dct_e[ $dct_i ] ? '' : ' hidden'; ?>><dt><?php echo esc_html( $dct_t ); ?></dt><dd><?php echo $dct_e[ $dct_i ] ? dct_wetter_link( $dct_e[ $dct_i ] ) . ' <span>' . esc_html( $dct_tag( $dct_e[ $dct_i ] ) ) . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div>
						<?php endforeach; ?>
					</dl>
				</div>
				<p class="wetter__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
				<p class="wetter__status" role="status"></p>
			</section>
		</div>
			<?php
			$dct_v   = dct_wetter_vergleich();
			$dct_r   = dct_wetter_im_regen();
			$dct_zwei = fn( $z ) => number_format( $z, 2, ',', '.' );
			$dct_h   = array_shift( $dct_v );
			$dct_w   = end( $dct_v );
			$dct_mehr = (int) round( ( $dct_w[3] - $dct_h[3] ) * $dct_w[2] );
			?>
		<section class="wetter__punkte" aria-labelledby="w-punkte">
			<div>
				<h2 class="ueberschrift" id="w-punkte">Ob Regen oder Schnee, zu Hause macht es keinen Unterschied</h2>
				<p><?php echo esc_html( 'Aus seinen ' . number_format( $dct_h[2], 0, ',', '.' ) . ' Heimspielen in der Liga hat Gladbach im Schnitt ' . $dct_zwei( $dct_h[3] ) . ' Punkte geholt, den Sieg überall mit drei Punkten gerechnet. Bei fast jedem Wetter kommt ungefähr dasselbe heraus.' ); ?></p>
				<p><?php echo esc_html( 'Nur an warmen Tagen sieht es besser aus. Das sind aber gerade einmal ' . dct_zahlwort( $dct_mehr ) . " Punkte mehr als üblich, verteilt auf $dct_w[2] Spiele in gut sechzig Jahren." ); ?></p>
				<?php if ( $dct_r[0] && $dct_r[2] ) : ?><p class="wetter__probe"><?php echo esc_html( "Seit 2009 wissen wir auch, ob es während des Spiels geregnet hat. In $dct_r[0] Heimspielen im Regen holte Gladbach " . $dct_zwei( $dct_r[1] ) . " Punkte im Schnitt, in $dct_r[2] trockenen " . $dct_zwei( $dct_r[3] ) . '.' ); ?></p><?php endif; ?>
			</div>
			<div>
			<ul style="--m:<?php echo esc_attr( round( $dct_h[3] / 3, 4 ) ); ?>">
				<?php foreach ( $dct_v as $dct_z ) : ?>
				<li><h3><?php echo esc_html( $dct_z[0] ); ?></h3><p><?php echo esc_html( $dct_z[1] . ', ' . dct_menge( $dct_z[2], 'Spiel', 'Spiele' ) ); ?></p><div><i style="--b:<?php echo esc_attr( round( $dct_z[3] / 3, 4 ) ); ?>"></i><b><?php echo esc_html( $dct_zwei( $dct_z[3] ) ); ?></b></div></li>
				<?php endforeach; ?>
			</ul>
			<p class="klein"><?php echo esc_html( 'Punkte pro Heimspiel. Der senkrechte Strich ist der Schnitt aus allen: ' . $dct_zwei( $dct_h[3] ) . '.' ); ?></p>
			</div>
		</section>
		<section class="wetter__tage" aria-labelledby="w-tage">
			<h2 class="ueberschrift" id="w-tage">So war das Wetter an den großen Tagen</h2>
			<ol>
				<?php
				foreach ( dct_wetter_tage() as $dct_k => $dct_t ) :
					if ( ! isset( $dct_alle[ $dct_k ] ) ) {
						continue;
					}
					$dct_s = $dct_alle[ $dct_k ];
					?>
				<li><b><?php echo esc_html( dct_wetter_kurz( $dct_s['tx'] ) ); ?></b><div><h3><?php echo esc_html( $dct_t ); ?></h3><p><?php echo dct_wetter_link( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>, <?php echo esc_html( $dct_tag( $dct_s ) ); ?></p><p class="wetter__dazu"><?php echo esc_html( dct_satzanfang( dct_wetter_dazu( $dct_s ) ) ); ?></p></div></li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php
			$dct_guss = dct_wetter_liste( 'rs', false, 1 )[0] ?? null;
			?>
		<section class="wetter__rekorde" aria-labelledby="w-rekorde">
			<h2 class="ueberschrift" id="w-rekorde">Kälter, heißer, nasser wurde es nie</h2>
			<p><?php echo esc_html( $dct_guss ? 'Bei der Temperatur zählt der höchste Wert des Tages, beim Regen alles bis Mitternacht. Während des Spiels selbst fiel seit 2009 am meisten beim ' . dct_wetter_spiel( $dct_guss )[0] . ' am ' . $dct_tag( $dct_guss ) . ': ' . dct_zahlwort( (int) round( $dct_guss['rs'] ) ) . ' Liter auf den Quadratmeter.' : 'Bei der Temperatur zählt der höchste Wert des Tages.' ); ?></p>
			<div>
				<?php foreach ( dct_wetter_rekorde() as $dct_k => $dct_r ) : ?>
				<section id="<?php echo esc_attr( $dct_k ); ?>" aria-labelledby="w-<?php echo esc_attr( $dct_k ); ?>">
					<h3 id="w-<?php echo esc_attr( $dct_k ); ?>"><?php echo esc_html( $dct_r[0] ); ?></h3>
					<ol>
						<?php foreach ( dct_wetter_liste( $dct_r[1], $dct_r[2] ) as $dct_s ) : ?>
						<li><b><?php echo esc_html( $dct_r[4]( $dct_s[ $dct_r[1] ] ) ); ?> <small><?php echo esc_html( $dct_r[3] ); ?></small></b><p><?php echo dct_wetter_link( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <span><?php echo esc_html( $dct_tag( $dct_s ) . ( 'regen' === $dct_k && null === $dct_s['rg'] ? ', gezählt bis zum nächsten Morgen' : '' ) ); ?></span></p></li>
						<?php endforeach; ?>
					</ol>
				</section>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="wetter__geschichten" aria-labelledby="w-geschichten">
			<h2 class="ueberschrift" id="w-geschichten">Und manchmal spielt das Wetter doch mit</h2>
			<?php
			foreach ( array(
				array( 'muengersdorf-2020-fans', '50% 60%', 'Der nasse Derbysieg', 'In der Hinrunde 2010/11 gewann Gladbach nur zwei von 17 Spielen. Eines davon war das 4:0 in Köln am 13. November 2010. Bis zum Anpfiff waren dort schon 22 Liter Regen auf den Quadratmeter gefallen, und es regnete weiter. Kein anderer Spieltag in unserer Liste war so nass. Im Mai rettete sich Gladbach über die Relegation.' ),
				array( '', '', 'Ein Gewitter über Manchester', 'Am 13. September 2016 blitzte und donnerte es über dem Stadion von Manchester City, und es schüttete seit Stunden. 20 Minuten vor dem Anpfiff wurde Gladbachs erstes Spiel der Champions League abgesagt. Gespielt wurde einen Tag später. Rund 500 Gladbacher blieben dafür in der Stadt, und für ihre Chefs gab es ein Attest vom Verein.', 'manchester-2016', 'Ein Attest für den Chef' ),
				array( 'park2021-luftbild', '50% 50%', 'Ein Orkan, und dann keine Zuschauer', 'Am 9. Februar 2020 sollte Köln zum Derby kommen, aber Orkan Sabine zog auf, und die Partie wurde verschoben. Nachgeholt wurde sie am 11. März 2020. Da hatte das Coronavirus die Bundesliga erreicht, und das Derby wurde zu ihrem ersten Geisterspiel. Gladbach gewann 2:1.' ),
				array( 'ludwigspark-neu-2021', '50% 50%', 'Zweimal Regen in Saarbrücken', 'Im Viertelfinale des Pokals standen die Mannschaften am 7. Februar 2024 schon zum Aufwärmen auf dem Platz. Sieben Minuten vor dem Anpfiff wurde das Spiel abgesagt, nach dem vielen Regen war der Rasen nicht bespielbar. Beim Nachholtermin am 12. März 2024 fielen bis Mitternacht wieder 14 Liter Regen auf den Quadratmeter. Diesmal wurde gespielt, und Gladbach verlor beim Drittligisten 1:2.' ),
			) as $dct_x ) :
				$dct_mehr = isset( $dct_x[4] ) ? dct_orte_weg( $dct_x[4] ) : '';
				?>
			<article<?php echo $dct_x[0] ? '' : ' class="ist-text"'; ?>><?php echo $dct_bild( $dct_x[0], 'drittel', $dct_x[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?><div><h3><?php echo esc_html( $dct_x[2] ); ?></h3><p><?php echo dct_mit_spielen( $dct_x[3] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php if ( $dct_mehr ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_mehr ); ?>"><?php echo esc_html( $dct_x[5] ); ?></a></p><?php endif; ?></div></article>
			<?php endforeach; ?>
		</section>
		<section class="wetter__tafel" aria-labelledby="w-tafel">
			<details>
				<summary><h2 class="ueberschrift" id="w-tafel">Alle Temperaturen als Tabelle</h2></summary>
				<div class="rolle" tabindex="0" role="region" aria-labelledby="w-tafel">
					<table>
						<thead><tr><th scope="col">Grad</th><th scope="col">Spiele</th><th scope="col">Siege</th><th scope="col">Remis</th><th scope="col">Niederlagen</th></tr></thead>
						<tbody>
							<?php foreach ( $dct_g as $dct_k => $dct_z ) : ?>
							<tr><th scope="row"><?php echo esc_html( dct_wetter_kurz( $dct_k ) ); ?></th><td><?php echo (int) ( $dct_z[0] + $dct_z[1] + $dct_z[2] ); ?></td><td><?php echo (int) $dct_z[0]; ?></td><td><?php echo (int) $dct_z[1]; ?></td><td><?php echo (int) $dct_z[2]; ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</details>
		</section>
		<section class="wetter__fuss" aria-labelledby="w-quelle">
			<h2 id="w-quelle">Woher die Werte kommen</h2>
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Der Deutsche Wetterdienst hat an jedem Tag gemessen, fast immer weniger als 20 Kilometer von der Stadtmitte entfernt. Die Temperatur ist die höchste des Tages, der Schnee lag am Morgen, der Wind ist die stärkste Böe. Nicht jede Station misst alles: Fehlen Wind, Schnee oder Sonne, gilt die nächste in ähnlicher Höhe, die sie hat.</p>
			<p class="klein">Der Regen eines Tages wird beim Wetterdienst bis zum nächsten Morgen gezählt, und damit rechnet der Vergleich der Heimspiele. Seit 1995 gibt es für die meisten Orte auch Werte für jede Stunde, dann zählt in den Listen nur der Regen bis Mitternacht. Seit 2009 kennen wir außerdem die Anstoßzeiten. Als Zeit des Spiels gelten die vollen Stunden vom Anpfiff bis zum Abpfiff.</p>
			<p class="klein">Dabei sind alle Pflichtspiele in Deutschland, von denen der genaue Tag bekannt ist, also Liga, zweite Liga, Pokale, Europapokal und Relegation. Spiele im Ausland fehlen.</p>
			<p class="klein">Wetter: <?php echo dct_wetter_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>, umgerechnet und gerundet von Fohlendaten. Ergebnisse: <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a>, Wikipedia (<a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a>) und <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a> (<a href="https://opendatacommons.org/licenses/odbl/1-0/" rel="license noopener">ODbL</a>).<?php echo dct_csv_hinweis( 'wetter' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion maskiert ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Wetterdaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
