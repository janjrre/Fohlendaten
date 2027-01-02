<?php
/**
 * Seite „Ihr schon wieder“: die Strichliste der Spieler, die am häufigsten gegen Gladbach trafen. Jede Zeile lässt sich aufklappen.
 * Ohne JavaScript stehen alle mit sieben und mehr Toren da, dazu die besten Schützen jedes Vereins. Die Suche nach allen anderen braucht js/gegenspieler.js.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_d      = dct_striche();
$dct_alle   = $dct_d['leute'];
$dct_viele  = array_filter( $dct_alle, fn( $t ) => count( $t ) >= DCT_STRICHE_AB );
$dct_vorn   = array_filter( $dct_viele, fn( $t ) => count( $t ) >= DCT_STRICHE_VORN );
$dct_mehr   = array_diff_key( $dct_viele, $dct_vorn );
$dct_erster = array_key_first( $dct_alle );
$dct_summe  = array_sum( array_map( 'count', $dct_alle ) );
$dct_einmal = count( array_filter( $dct_alle, fn( $t ) => 1 === count( $t ) ) );
$dct_drei   = dct_striche_dreimal();
$dct_liga   = array_map( fn( $z ) => dct_gegner_heute( dct_archiv_verein( $z['name'] ) ?: $z['name'] ), dct_saison()['tabelle'] ?? array() );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="striche" data-striche>
		<script type="application/json"><?php echo wp_json_encode( dct_striche_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
		<header class="striche__kopf">
			<div>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Diese Spieler haben am häufigsten gegen Gladbach getroffen. Seit dem Aufstieg 1965, in der Liga, im Pokal und in Europa.</p>
			</div>
			<p class="striche__deckel"><strong><?php echo esc_html( $dct_erster ); ?></strong><?php echo dct_striche_zu( $dct_alle[ $dct_erster ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><small><?php echo esc_html( count( $dct_alle[ $dct_erster ] ) . ' Tore gegen Gladbach' ); ?></small></p>
		</header>
		<section class="striche__liste" aria-labelledby="g-liste">
			<div class="striche__vor">
				<h2 class="ueberschrift" id="g-liste">Die Strichliste</h2>
				<p><?php echo esc_html( dct_zuschauer_zahl( $dct_summe ) . ' Gegentore, Eigentore nicht mitgezählt, verteilen sich auf ' . dct_zuschauer_zahl( count( $dct_alle ) ) . ' Spieler. ' . dct_zuschauer_zahl( $dct_einmal ) . ' von ihnen trafen nur ein einziges Mal. Und dann gibt es die hier.' ); ?></p>
				<ul class="striche__farben"><li>Ein Strich ist ein Tor.</li><li class="ist-n">Gladbach verlor</li><li class="ist-u">Remis</li><li class="ist-s">Gladbach gewann trotzdem</li></ul>
				<form class="striche__suche mit-js">
					<p><label for="g-name">Spieler suchen</label><input type="search" id="g-name" autocomplete="off" autocapitalize="words" spellcheck="false" enterkeyhint="search"></p>
					<p><label for="g-verein">Oder einen Verein</label><select id="g-verein" autocomplete="off"><option value="">Alle Vereine</option>
						<?php foreach ( dct_striche_vereine() as $dct_v => $dct_l ) : ?>
						<option value="<?php echo esc_attr( dct_striche_id( $dct_v ) ); ?>"><?php echo esc_html( $dct_v ); ?></option>
						<?php endforeach; ?>
					</select></p>
				</form>
				<p class="striche__status" role="status"></p>
			</div>
			<div class="striche__zeilen" data-liste>
				<?php foreach ( $dct_vorn as $dct_name => $dct_t ) { echo dct_striche_zeile( $dct_name, $dct_t ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<details><summary><?php echo esc_html( count( $dct_mehr ) . ' Spieler mit ' . dct_aufzaehlung( array_map( 'dct_zahlwort', array_values( array_unique( array_map( 'count', $dct_mehr ) ) ) ) ) . ' Toren' ); ?></summary>
				<?php foreach ( $dct_mehr as $dct_name => $dct_t ) { echo dct_striche_zeile( $dct_name, $dct_t ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</details>
			</div>
		</section>
		<section class="striche__drei" aria-labelledby="g-drei">
			<h2 class="ueberschrift" id="g-drei">Drei Geschichten vom Deckel</h2>
			<div>
				<?php
				foreach ( array(
					array( 'udo-lattek-training-1973', '50% 30%', 'Gerd Müller', 'Vierzehn Tore in zwölf Spielen, und nach keinem davon hat Gladbach gewonnen. Fünfmal wurde es ein Remis, siebenmal siegten die Bayern. Dabei war es die Zeit, in der Gladbach selbst fünfmal Meister wurde.' ),
					array( 'marco-reus-2012', '50% 20%', 'Marco Reus', 'Traf Marco Reus gegen Gladbach, war das Spiel verloren: elf Tore in neun Spielen, neun Niederlagen. Vorher hatte er drei Jahre lang selbst hier gespielt.' ),
					array( '', '', 'Zwei Torhüter', 'Auch zwei Torhüter stehen auf der Liste, beide vom Elfmeterpunkt. Manfred Manglitz traf 1967 für Duisburg, als Gladbach schon 3:0 führte. Hans-Jörg Butt glich 1999 auf dem Bökelberg in der letzten Minute für den HSV aus. Gut zwei Jahre später traf er mit Leverkusen noch einmal, nach drei Minuten, und es blieb beim 0:1.' ),
				) as list( $dct_foto, $dct_ab, $dct_wer, $dct_text ) ) :
					$dct_foto = $dct_foto && isset( dct_lager()[ $dct_foto ] ) ? $dct_foto : '';
					?>
				<article<?php echo $dct_foto ? ' class="hat-foto"' : ''; ?>>
					<?php if ( $dct_foto ) : ?>
					<figure><?php echo dct_foto_html( $dct_foto, 'drittel', $dct_ab ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
					<?php endif; ?>
					<div>
						<h3><?php echo esc_html( $dct_wer ); ?></h3>
						<?php echo isset( $dct_alle[ $dct_wer ] ) ? dct_striche_zu( $dct_alle[ $dct_wer ] ) : dct_striche_zu( array_merge( $dct_alle['Manfred Manglitz'], $dct_alle['Hans-Jörg Butt'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
						<p><?php echo dct_namen_satz( $dct_text ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
					</div>
				</article>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="striche__dreimal" aria-labelledby="g-dreimal">
			<div class="striche__vor">
				<h2 class="ueberschrift" id="g-dreimal">Drei an einem Tag</h2>
				<p><?php echo esc_html( count( $dct_drei ) . '-mal hat ein Gegner in einem Spiel mindestens drei Tore gegen Gladbach geschossen. Hugo Dausmann schaffte 1966 für Bremen sogar vier. Und zweien gelang es in einer Saison gleich in beiden Spielen: Lothar Emmerich 1965/66 und Ulf Kirsten 1998/99.' ); ?></p>
			</div>
			<?php
			$dct_zeile = function ( $d ) use ( $dct_d ) {
				$s   = $dct_d['spiele'][ $d[1][0][0] ];
				$url = dct_striche_url( $s );
				$wie = $s[3] . ':' . $s[4] . ' ' . ( $s[2] ? 'gegen ' . dct_gegner_den( $s[1] ) : dct_gegner_bei( $s[1] ) );
				return '<li>' . dct_striche_zu( $d[1] ) . '<div><strong>' . esc_html( $d[0] ) . '</strong> ' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $wie ) . '</a>' : esc_html( $wie ) ) . ' <small>' . esc_html( ( $s[5] ? $s[5] . ', ' : '' ) . dct_striche_tag( $s[0] ) ) . '</small></div></li>';
			};
			?>
			<div>
				<ol reversed><?php echo implode( '', array_map( $dct_zeile, array_slice( $dct_drei, 0, 9 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
				<details><summary><?php echo esc_html( dct_menge( count( $dct_drei ) - 9, 'weiterer', 'weitere' ) . ', bis zurück ins Jahr ' . intdiv( $dct_d['spiele'][ end( $dct_drei )[1][0][0] ][0], 10000 ) ); ?></summary><ol reversed start="<?php echo count( $dct_drei ) - 9; ?>"><?php echo implode( '', array_map( $dct_zeile, array_slice( $dct_drei, 9 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol></details>
			</div>
		</section>
		<section class="striche__familie" aria-labelledby="g-familie">
			<div class="striche__vor">
				<h2 class="ueberschrift" id="g-familie">In der Familie</h2>
				<p>Klaus Allofs führt die Liste an, und sein Bruder Thomas steht nicht weit dahinter. Zusammen kommen sie auf 24 Tore. Bei anderen dauerte es eine Generation: Erst traf der Vater, dann der Sohn. Die Schlotterbecks waren sogar zu dritt. Onkel Niels traf 1992 für Rostock, da waren Nico und Keven noch gar nicht geboren.</p>
			</div>
			<div class="striche__paare">
				<?php foreach ( DCT_STRICHE_FAMILIE as $dct_art => $dct_paare ) : ?>
				<div>
					<h3><?php echo esc_html( $dct_art ); ?></h3>
					<ul>
						<?php
						foreach ( $dct_paare as list( $dct_x, $dct_y ) ) :
							$dct_n = array( count( $dct_alle[ $dct_x ] ?? array() ), count( $dct_alle[ $dct_y ] ?? array() ) );
							if ( ! min( $dct_n ) ) {
								continue;
							}
							$dct_nach = substr( strrchr( $dct_x, ' ' ), 1 );
							?>
						<li><b><?php echo (int) array_sum( $dct_n ); ?></b> <span><strong><?php echo esc_html( substr( $dct_x, 0, -strlen( $dct_nach ) - 1 ) . ' und ' . $dct_y ); ?></strong> <small><?php echo esc_html( 2 === array_sum( $dct_n ) ? 'je ein Tor' : $dct_n[0] . ' und ' . $dct_n[1] . ' Tore' ); ?></small></span><span class="striche__beide"><?php echo dct_striche_zu( $dct_alle[ $dct_x ] ) . dct_striche_zu( $dct_alle[ $dct_y ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></span></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="striche__vereine" aria-labelledby="g-vereine">
			<h2 class="ueberschrift" id="g-vereine">Bei jedem Verein ein anderer</h2>
			<p class="unterzeile">Wer für welchen Gegner am häufigsten gegen Gladbach traf</p>
			<?php
			$dct_heute = array_filter( dct_striche_vereine(), fn( $v ) => in_array( $v, $dct_liga, true ), ARRAY_FILTER_USE_KEY );
			$dct_sonst = array_filter( array_diff_key( dct_striche_vereine(), $dct_heute ), fn( $l ) => reset( $l ) > 1 );
			$dct_reihe = function ( $v, $l ) {
				list( $wer, $n ) = dct_striche_beste( $l );
				$url             = dct_duell_url( $v );
				return '<li>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $v ) . '</a>' : '<span>' . esc_html( $v ) . '</span>' ) . ' <strong>' . esc_html( $wer ) . '</strong> <b>' . esc_html( $n ) . '<span class="screen-reader-text"> Tore</span></b></li>';
			};
			?>
			<ul><?php foreach ( $dct_heute as $dct_v => $dct_l ) { echo $dct_reihe( $dct_v, $dct_l ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul>
			<details><summary><?php echo esc_html( count( $dct_sonst ) . ' weitere Vereine' ); ?></summary><ul><?php foreach ( $dct_sonst as $dct_v => $dct_l ) { echo $dct_reihe( $dct_v, $dct_l ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></details>
		</section>
		<section class="striche__quelle" aria-labelledby="g-quelle">
			<h2 class="ueberschrift" id="g-quelle">So haben wir gezählt</h2>
			<p>Alle Pflichtspiele seit dem ersten Bundesligaspiel am 14. August 1965: Bundesliga, 2. Liga, DFB-Pokal, Europapokal und Relegation. Eigentore zählen nicht, Tore im Elfmeterschießen auch nicht. Spiele aus dem Ligapokal und dem Supercup sind nicht dabei.</p>
			<p>Die Torschützen stehen bei RSSSF und OpenLigaDB nur mit dem Nachnamen. Die Vornamen haben wir aus den Saisonartikeln über Gladbach in der italienischen Wikipedia, Spiel für Spiel nach Minute und Nachname zugeordnet. In sieben Fällen nennen die Quellen verschiedene Schützen. Dann gilt der Name aus unserem Spielbericht.</p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?> Vornamen: <a href="https://it.wikipedia.org/wiki/Borussia_Verein_f%C3%BCr_Leibes%C3%BCbungen_1900_M%C3%B6nchengladbach_2025-2026" rel="noopener">italienische Wikipedia</a>, Lizenz <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a></p>
		</section>
	</main>
	<?php
endwhile;
get_footer();
