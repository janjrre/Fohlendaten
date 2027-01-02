<?php
/**
 * Seite „Die Jugend“: U17 und U19 an der Messlatte, beide Meisterschaften, große Tage, die Youth League neben den Profis und jede Saison zum Aufklappen. Aufbau und Farben kommen von der Seite „Die U23“.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_d = dct_jugend_daten();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="zweite jugend">
		<?php
		if ( count( $dct_d['u19'] ?? array() ) > 20 ) :
			$dct_u19    = dct_jugend_plaetze( 'u19' );
			$dct_u17    = dct_jugend_plaetze( 'u17' );
			$dct_dritte = count( array_keys( $dct_u19, 3, true ) );
			$dct_europa = dct_jugend_europa();
			$dct_alle   = array_merge( ...array_values( $dct_europa ) );
			?>
		<div class="zweite__kopf">
			<header>
				<div>
					<h1><?php the_title(); ?></h1>
					<p class="titelkopf__satz">Die U17 war zweimal Deutscher Meister, die U19 noch nie. Hier stehen alle Spielzeiten der beiden, seit es die Junioren-Bundesliga gibt, und jedes Spiel, das wir gefunden haben. <a href="#j-spiele">Bisher sind es <?php echo (int) dct_jugend_anzahl(); ?></a>.</p>
				</div>
			</header>
			<p class="zweite__vorn">Jede Marke ist eine Saison in der Bundesliga West. Je höher sie sitzt, desto besser war der Platz am Ende.</p>
			<?php echo dct_jugend_latte(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<p class="zweite__satz"><?php echo esc_html( dct_mal( $dct_dritte, true ) . ' wurde die U19 Dritter, besser war sie nur 2023/24. Die U17 stand 2008/09 am Ende ganz oben, 2010/11 nur auf Platz ' . dct_zahlwort( $dct_u17[2010] ) . '. Zwei Jahre später kamen dieselben Jahrgänge mit der U19 auf Platz ' . dct_zahlwort( $dct_u19[2012] ) . '. Die gestrichelte Saison 2020/21 brach Corona ab, nach vier Spielen der U17 und zwei der U19.' ); ?></p>
			<p class="zweite__satz">Seit 2024 gibt es statt der Bundesliga die Nachwuchsliga. Gespielt wird dort in kleinen Gruppen, deshalb endet die Latte 2023/24.</p>
		</div>
		<section class="jugend__titel" aria-labelledby="j-titel">
			<h2 class="ueberschrift" id="j-titel">Zweimal Meister, zweimal daheim</h2>
			<p class="unterzeile">Beide Titel holte die U17, 1981 hieß sie noch B-&#8288;Jugend. Und beide Endspiele fanden in Mönchengladbach statt.</p>
			<div>
				<?php foreach ( dct_jugend_titel() as list( $dct_j, $dct_f, $dct_h, $dct_t, $dct_q ) ) : ?>
				<article>
					<?php if ( isset( dct_lager()[ $dct_f ] ) ) : ?><figure><?php echo dct_foto_html( $dct_f, 'halb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_f ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
					<h3><?php echo esc_html( $dct_h ); ?></h3>
					<p><?php echo esc_html( $dct_t ); ?></p>
					<?php echo dct_jugend_runden( 'Der Weg zum Titel ' . dct_zeit_name( $dct_j ), dct_jugend_pokale( 'u17', $dct_j )['Deutsche Meisterschaft'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
					<p class="klein"><?php echo count( $dct_q ) > 1 ? 'Quellen: ' : 'Quelle: '; ?><?php foreach ( $dct_q as $dct_n => $dct_u ) : ?><?php echo array_key_first( $dct_q ) === $dct_n ? '' : ', '; ?><a href="<?php echo esc_url( $dct_u ); ?>"><?php echo esc_html( $dct_n ); ?></a><?php endforeach; ?></p>
				</article>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="zweite__tage" aria-labelledby="j-tage">
			<h2 class="ueberschrift" id="j-tage">Große Jahrgänge, verlorene Endspiele</h2>
			<ul>
				<?php
				foreach ( dct_jugend_tage() as $dct_t ) :
					$dct_f = isset( dct_lager()[ $dct_t[6] ] );
					?>
				<li<?php echo $dct_f ? ' class="hat-foto"' : ''; ?>>
					<?php if ( $dct_f ) : ?><figure><?php echo dct_foto_html( $dct_t[6], 'halb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_t[6] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
					<p class="zweite__wann"><?php echo esc_html( $dct_t[0] ); ?></p>
					<?php if ( $dct_t[1] ) : ?><p class="zweite__zahl<?php echo preg_match( '/^(\d+):(\d+)$/', $dct_t[1], $dct_m ) && $dct_m[1] < $dct_m[2] ? ' ist-n' : ''; ?>"><b><?php echo esc_html( $dct_t[1] ); ?></b> <?php echo esc_html( $dct_t[2] ); ?></p><?php endif; ?>
					<h3><?php echo esc_html( $dct_t[3] ); ?></h3>
					<p><?php echo esc_html( $dct_t[4] ); ?></p>
					<p class="klein"><?php echo count( $dct_t[5] ) > 1 ? 'Quellen: ' : 'Quelle: '; ?><?php foreach ( $dct_t[5] as $dct_i => $dct_q ) : ?><?php echo $dct_i ? ', ' : ''; ?><a href="<?php echo esc_url( $dct_q[1] ); ?>"><?php echo esc_html( $dct_q[0] ); ?></a><?php endforeach; ?></p>
				</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="jugend__europa" aria-labelledby="j-europa">
			<h2 class="ueberschrift" id="j-europa">Gegen Barcelona gewann nur die U19</h2>
			<p class="unterzeile">Zweimal spielte die U19 in der Youth League mit, immer gegen dieselben Vereine wie die Profis in der Champions League.</p>
			<div>
				<?php foreach ( $dct_europa as $dct_j => $dct_s ) : ?>
				<table class="zweite__tafel"><caption><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></caption><thead><tr><th scope="col"><span class="screen-reader-text">Gegner</span></th><th scope="col">U19</th><th scope="col">Profis</th></tr></thead><tbody>
					<?php foreach ( $dct_s as $dct_t ) : ?>
					<tr><th scope="row"><?php echo esc_html( dct_satzanfang( dct_gegen( $dct_t ) ) ); ?> <small><?php echo esc_html( wp_date( 'j. F Y', strtotime( $dct_t['tag'] . ' 12:00' ) ) ); ?></small></th><?php echo dct_u23_ergebnis( $dct_t['u19'] ) . dct_u23_ergebnis( $dct_t['profis'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></tr>
					<?php endforeach; ?>
				</tbody></table>
				<?php endforeach; ?>
				<div class="jugend__dazu">
					<p>Am 6. Dezember 2016 verloren die Profis in Barcelona 0:4. Die U19 spielte am selben Tag bei Barças Jugend und gewann 2:1.</p>
					<p><?php echo esc_html( 'Zusammengerechnet holte die U19 aus den zwölf Spielen ' . dct_zahlwort( dct_jugend_punkte( array_column( $dct_alle, 'u19' ) ) ) . ' Punkte, die Profis ' . dct_zahlwort( dct_jugend_punkte( array_column( $dct_alle, 'profis' ) ) ) . '. Für die K.-o.-Runde der Youth League reichte es beide Male nicht.' ); ?></p>
					<p>Auch 2020/21 waren die Profis in der Champions League. Die Youth League fiel in dieser Saison wegen Corona aus.</p>
					<p class="klein">Quellen: <a href="https://de.wikipedia.org/wiki/UEFA_Youth_League_2015/16">Wikipedia zu 2015/16</a>, <a href="https://de.wikipedia.org/wiki/UEFA_Youth_League_2016/17">zu 2016/17</a>, <a href="https://de.wikipedia.org/wiki/UEFA_Youth_League_2020/21">zu 2020/21</a>. Die Profis spielten in Manchester 2016 einen Tag später.</p>
				</div>
			</div>
		</section>
		<section class="zweite__liste jugend__liste" aria-labelledby="j-spiele">
			<h2 class="ueberschrift" id="j-spiele">Jede Saison und was wir von ihr haben</h2>
			<p class="unterzeile">Gladbachs Tore stehen immer vorn. Seit 2019 ist auch der Niederrheinpokal dabei, seitdem gewann ihn die U17 viermal und die U19 einmal. Tipp auf eine Saison, dann klappt sie auf.</p>
			<ul class="zweite__legende" aria-hidden="true"><li><i class="ist-s"></i>gewonnen</li><li><i class="ist-u"></i>unentschieden</li><li><i class="ist-n"></i>verloren</li></ul>
			<div>
				<?php foreach ( array( 'u17' => 2007, 'u19' => 2003 ) as $dct_w => $dct_ab ) : ?>
				<div>
					<h3 id="<?php echo esc_attr( 'j-' . $dct_w ); ?>"><?php echo esc_html( strtoupper( $dct_w ) ); ?></h3>
					<div class="zweite__saisons">
						<?php
						$dct_vor = false;
						foreach ( dct_jugend_jahre( $dct_w ) as $dct_j ) {
							if ( $dct_j < $dct_ab && ! $dct_vor ) {
								$dct_vor = true;
								echo '<p class="jugend__vorher">' . esc_html( 'Bis ' . $dct_ab . ' gab es keine Bundesliga. Aus dieser Zeit haben wir nur ' . ( 'u19' === $dct_w ? 'den DFB-Pokal und die Endrunden.' : 'die Endrunden.' ) ) . '</p>';
							}
							echo dct_jugend_saison( $dct_w, $dct_j ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
						}
						?>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
			<p class="frauen__fehlt"><?php echo esc_html( 'Uns fehlen die einzelnen Ligaspiele aus ' . dct_zahlwort( dct_jugend_luecken( 'u17' ) ) . ' Spielzeiten der U17 und ' . dct_zahlwort( dct_jugend_luecken( 'u19' ) ) . ' der U19, dazu der Niederrheinpokal vor 2019 und alles, was vor der Bundesliga am Niederrhein gespielt wurde.' ); ?> Du hast noch alte Spielberichte, Tabellen oder ein Stadionheft? <a href="<?php echo esc_attr( dct_jugend_mail() ); ?>">Schreib uns, was darin steht.</a></p>
		</section>
		<section class="jugend__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Tabellen und ältere Ergebnisse stammen aus der <a href="https://de.wikipedia.org/wiki/A-Junioren-Bundesliga">Wikipedia</a> (<a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de">CC BY-SA 4.0</a>), die Spiele seit 2019 aus Spielplan und Spielberichten von <a href="https://www.borussia.de/news">borussia.de</a>. Verglichen haben wir sie mit dfb.de und dem Kicker. Wo wir die Spiele einer Saison haben, ergeben sie genau die Tabelle. In der Nachwuchsliga gilt der Platz für Gladbachs Gruppe, oben steht der aus der letzten Runde. Wer heute in der U17 oder U19 spielt, steht hier mit Absicht nicht mit Namen.</p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Zahlen der Jugend sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
