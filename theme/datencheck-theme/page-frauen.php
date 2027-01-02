<?php
/**
 * Seite „Die Frauen“: Gladbachs Frauenmannschaft als Treppe durch vier Ligen, große Tage, die beiden Jahre in der Bundesliga, der Stand zur Winterpause und jede Saison zum Aufklappen.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_z = dct_frauen_spielzeiten();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="frauen">
		<?php
		if ( count( $dct_z ) > 20 ) :
			$dct_d       = dct_frauen_daten();
			$dct_wechsel = count( array_filter( array_column( $dct_z, 'dann' ) ) );
			$dct_erste   = dct_frauen_bilanz( $dct_d['spiele']['2016'] );
			$dct_zweite  = dct_frauen_bilanz( $dct_d['spiele']['2018'] );
			$dct_jetzt   = $dct_d['jetzt'];
			$dct_platz   = dct_frauen_platz( $dct_jetzt['tabelle'] );
			$dct_wir     = $dct_jetzt['tabelle'][ $dct_platz - 1 ];
			$dct_zuletzt = $dct_z[ $dct_jetzt['jahr'] - 1 ]['platz'];
			$dct_hoch    = $dct_z[2008]['tore'];
			$dct_tief    = $dct_z[2018]['tore'];
			$dct_pause   = dct_frauen_pause();
			$dct_bild    = isset( dct_lager()['frauen-grenzlandstadion-2013'] ) ? 'frauen-grenzlandstadion-2013' : 'borussia-park-frauen-2011';
			$dct_wer     = dct_frauen_gesichter();
			$dct_liga    = count( dct_spiele_liste( $dct_d['spiele'] ) );
			$dct_klub    = count( dct_spiele_liste( array_intersect_key( $dct_d['spiele'], array_flip( DCT_FRAUEN_BERICHTE ) ) ) );
			$dct_cup     = array_sum( array_map( 'count', $dct_d['pokal'] ) );
			$dct_offen   = count( $dct_z ) - count( $dct_d['spiele'] );
			?>
		<div class="frauen__kopf">
			<header>
				<div>
					<h1><?php the_title(); ?></h1>
					<p class="titelkopf__satz">Seit 1995 spielen bei Gladbach auch Frauen. Angefangen haben sie in der Kreisliga, zweimal waren sie in der Bundesliga. <?php echo 2 === $dct_pause ? 'Zur Winterpause standen sie' : 'Gerade stehen sie'; ?> in der zweiten Liga <a href="#f-jetzt"><?php echo esc_html( 'auf Platz ' . dct_zahlwort( $dct_platz ) ); ?></a>.</p>
				</div>
				<?php if ( isset( dct_lager()[ $dct_bild ] ) ) : ?><figure><?php echo dct_foto_html( $dct_bild, 'halb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_bild ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
			</header>
			<p class="frauen__vorn">Jedes Kästchen ist eine Saison, die Zahl darin der Platz am Ende.</p>
			<?php echo dct_frauen_treppe(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<ul class="frauen__legende" aria-hidden="true"><li><i class="ist-auf"></i>danach aufgestiegen</li><li><i class="ist-da"></i>in der Liga geblieben</li><li><i class="ist-ab"></i>danach abgestiegen</li><li><i class="ist-offen"></i>läuft noch</li></ul>
			<p class="frauen__satz"><?php echo esc_html( ucfirst( dct_mal( $dct_wechsel ) ) . ' in ' . count( $dct_z ) . ' Jahren ging es eine Liga rauf oder runter.' ); ?> 2012 stieg Gladbach ab, weil Würzburg mit gleich vielen Punkten um ein Tor besser war. 2016 stieg Gladbach als Zweiter auf, denn Meister Hoffenheim II durfte nicht: Die erste Mannschaft spielte schon in der Bundesliga. Und als die Saison 2019/20 wegen Corona abgebrochen wurde, standen auf Platz zwei und drei wieder zweite Mannschaften. Also stieg der Vierte auf, Meppen. Gladbach war Fünfter, mit einem Punkt weniger.</p>
		</div>
		<section class="frauen__tage" aria-labelledby="f-tage">
			<h2 class="ueberschrift" id="f-tage">Von Abu Sabbah bis Giesen</h2>
			<ul>
				<?php
				foreach ( dct_frauen_tage() as $dct_t ) :
					$dct_f = dct_lager()[ $dct_t[6] ] ?? null;
					?>
				<li>
					<p class="frauen__wann"><?php echo esc_html( $dct_t[0] ); ?> <span class="frauen__zahl"><b><?php echo esc_html( $dct_t[1] ); ?></b> <?php echo esc_html( $dct_t[2] ); ?></span></p>
					<div>
						<h3><?php echo esc_html( $dct_t[3] ); ?></h3>
						<p><?php echo esc_html( $dct_t[4] ); ?></p>
						<p class="klein"><?php echo count( $dct_t[5] ) > 1 ? 'Quellen: ' : 'Quelle: '; ?><?php foreach ( $dct_t[5] as $dct_i => $dct_q ) : ?><?php echo $dct_i ? ', ' : ''; ?><a href="<?php echo esc_url( $dct_q[1] ); ?>"><?php echo esc_html( $dct_q[0] ); ?></a><?php endforeach; ?></p>
						<?php if ( $dct_f ) : ?><figure><?php echo dct_foto_html( $dct_t[6], 'mittel' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_t[6] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
					</div>
				</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="frauen__oben" aria-labelledby="f-oben">
			<h2 class="ueberschrift" id="f-oben">Zwei Jahre Bundesliga</h2>
			<p class="unterzeile">Alle 44 Spiele, Gladbachs Tore stehen vorn. <a href="#f-spiele">Die anderen Jahre findest du weiter unten.</a></p>
			<div class="frauen__tafeln">
				<?php echo dct_frauen_tafel( $dct_d['spiele']['2016'], '2016/17' ) . dct_frauen_tafel( $dct_d['spiele']['2018'], '2018/19' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<div class="frauen__dazu">
					<p><?php echo esc_html( 'Im ersten Jahr gewann Gladbach zweimal und verlor ' . $dct_erste[2] . '-mal. Im zweiten gelangen ' . dct_zahlwort( $dct_zweite[3] ) . ' Tore, vier davon an einem Nachmittag: beim 4:4 gegen Leverkusen. Es blieb der einzige Punkt.' ); ?></p>
					<p>Dabei war Gladbach gerade erst Meister der zweiten Liga Nord geworden, mit 75:25 Toren. So weit liegen die beiden Ligen auseinander.</p>
					<p>Ins Grenzlandstadion in Rheydt passen 10.000 Menschen. In der zweiten Bundesligasaison kamen im Schnitt 230.</p>
					<?php if ( isset( dct_lager()['jahnstadion-luft-1979'] ) ) : ?><figure><?php echo dct_foto_html( 'jahnstadion-luft-1979', 'mittel' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( 'jahnstadion-luft-1979' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
				</div>
			</div>
		</section>
		<?php if ( count( $dct_wer ) > 2 ) : ?>
		<section class="frauen__wer" aria-labelledby="f-wer">
			<h2 class="ueberschrift" id="f-wer">Richtige Spielerin, falsches Trikot</h2>
			<p class="unterzeile">Ein freies Foto aus einem Gladbacher Spiel haben wir nicht gefunden. Deshalb tragen hier alle etwas anderes.</p>
			<ul>
				<?php foreach ( $dct_wer as $dct_f => $dct_aus ) : ?>
				<li><figure><?php echo dct_foto_html( $dct_f, 'mittel', $dct_aus ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_f ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php endif; ?>
		<section class="frauen__tore" aria-labelledby="f-tore">
			<h2 class="ueberschrift" id="f-tore"><?php echo esc_html( implode( ':', $dct_hoch ) . ' und ' . implode( ':', $dct_tief ) ); ?></h2>
			<p class="unterzeile">Jeder Punkt ist ein Tor. Zwischen den beiden Spielzeiten liegen zehn Jahre und drei Ligen.</p>
			<div>
				<div><h3>2008/09 in der Niederrheinliga</h3><?php echo dct_frauen_punkte( $dct_hoch ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?><p><?php echo esc_html( $dct_hoch[0] . ' Tore für Gladbach, ' . $dct_hoch[1] . ' dagegen' ); ?></p></div>
				<div><h3>2018/19 in der Bundesliga</h3><?php echo dct_frauen_punkte( $dct_tief ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?><p><?php echo esc_html( $dct_tief[0] . ' Tore für Gladbach, ' . $dct_tief[1] . ' dagegen' ); ?></p></div>
			</div>
		</section>
		<section class="frauen__jetzt" aria-labelledby="f-jetzt">
			<h2 class="ueberschrift" id="f-jetzt"><?php echo esc_html( 'Platz ' . $dct_platz . ( $dct_pause ? ' zur Winterpause' : ' nach ' . $dct_wir[1] . ' Spielen' ) ); ?></h2>
			<p class="unterzeile"><?php echo esc_html( '2. Bundesliga ' . dct_zeit_name( $dct_jetzt['jahr'] ) . ", Stand\u{a0}" . wp_date( 'j. F Y', strtotime( $dct_d['stand'] . ' 12:00' ) ) ); ?></p>
			<div class="frauen__stand">
				<div>
					<p><?php echo esc_html( 'Nach ' . $dct_wir[1] . ' von 26 Spielen ' . ( 2 === $dct_pause ? 'stand' : 'steht' ) . ' Gladbach ' . ( 1 === abs( $dct_zuletzt - $dct_platz ) ? 'einen Platz' : dct_zahlwort( abs( $dct_zuletzt - $dct_platz ) ) . ' Plätze' ) . ( $dct_platz < $dct_zuletzt ? ' besser' : ' schlechter' ) . ' als am Ende der vorigen Saison. Die ersten beiden steigen auf, bis dahin ' . ( 2 === $dct_pause ? 'fehlten' : 'fehlen' ) . ' ' . ( $dct_jetzt['tabelle'][1][7] - $dct_wir[7] ) . ' Punkte. Trainer ist seit dem Sommer 2022 Jonas Spengler.' . ( $dct_pause ? ( 1 === $dct_pause ? ' Weiter geht es am ' : ' Weiter ging es am ' ) . wp_date( 'j. F', strtotime( $dct_jetzt['weiter'] . ' 12:00' ) ) . '.' : '' ) ); ?></p>
					<div class="rolle"><table class="tabelle frauen__liga"><thead><tr><th scope="col"><span class="screen-reader-text">Platz</span></th><th scope="col">Mannschaft</th><th scope="col"><span aria-hidden="true">Sp.</span><span class="screen-reader-text">Spiele</span></th><th scope="col">Tore</th><th scope="col">Punkte</th></tr></thead><tbody>
						<?php foreach ( $dct_jetzt['tabelle'] as $dct_i => $dct_t ) : ?>
						<tr<?php echo 'Gladbach' === $dct_t[0] ? ' class="ist-wir"' : ''; ?>><td><?php echo (int) $dct_i + 1; ?></td><th scope="row"><?php echo esc_html( $dct_t[0] ); ?></th><td><?php echo (int) $dct_t[1]; ?></td><td><?php echo esc_html( $dct_t[5] . ':' . $dct_t[6] ); ?></td><td><?php echo (int) $dct_t[7]; ?></td></tr>
						<?php endforeach; ?>
					</tbody></table></div>
				</div>
				<div>
					<?php echo dct_frauen_tafel( $dct_jetzt['spiele'], 'Gladbachs Spiele' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
					<?php if ( isset( $dct_d['pokal'][ $dct_jetzt['jahr'] ] ) ) : ?><p class="frauen__cup"><?php echo implode( '<br>', array_map( fn( $p ) => esc_html( 'DFB-Pokal, ' . $p[0] . ': ' . dct_frauen_nennen( $p[1], $p[2], $p[3] ) ), $dct_d['pokal'][ $dct_jetzt['jahr'] ] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped ?></p><?php endif; ?>
				</div>
			</div>
		</section>
		<section class="frauen__alle zweite__liste" aria-labelledby="f-spiele">
			<h2 class="ueberschrift" id="f-spiele">Jede Saison und fast jedes Spiel</h2>
			<p class="unterzeile"><?php echo esc_html( $dct_liga . ' Ligaspiele und ' . $dct_cup . ' Spiele im DFB-Pokal, Gladbachs Tore stehen vorn. Dazu kommt der Niederrheinpokal, den die Frauen fünfmal gewannen: 2003, 2009, 2010, 2011 und 2015. Tipp auf eine Saison, dann klappt sie auf.' ); ?></p>
			<ul class="zweite__legende" aria-hidden="true"><li><i class="ist-s"></i>gewonnen</li><li><i class="ist-u"></i>unentschieden</li><li><i class="ist-n"></i>verloren</li></ul>
			<div class="zweite__saisons">
				<?php
				foreach ( array_reverse( $dct_z, true ) as $dct_j => $dct_s ) {
					echo dct_frauen_saison( $dct_j, $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
				}
				?>
			</div>
			<p class="frauen__fehlt"><?php echo esc_html( 'Von ' . dct_zahlwort( $dct_offen ) . ' Spielzeiten kennen wir nur die Tabelle, aus der Zeit vor 2003 nicht einmal die. Vom Niederrheinpokal bis 2015 haben wir nur die Endspiele.' ); ?> Du hast noch alte Spielberichte, Tabellen oder ein Stadionheft? <a href="<?php echo esc_attr( dct_frauen_mail() ); ?>">Schreib uns, was darin steht.</a></p>
		</section>
		<section class="frauen__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Zahlen und Ergebnisse stammen aus der <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach_(Frauenfu%C3%9Fball)">Wikipedia</a> (<a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de">CC BY-SA 4.0</a>). Nur die <?php echo (int) $dct_klub; ?> Ligaspiele von 2021/22 und 2022/23 und den Niederrheinpokal dieser beiden Jahre haben wir aus den Spielberichten auf <a href="https://www.borussia.de/news">borussia.de</a>. Von den übrigen <?php echo (int) $dct_liga - $dct_klub; ?> stehen 166 in der deutschen und der englischen Ausgabe gleich, 55 haben wir mit <a href="https://www.openligadb.de/">OpenLigaDB</a> verglichen. Bis auf 2014/15 ergeben die Spiele jeder Saison genau die Abschlusstabelle. Ein Stern heißt, dass am grünen Tisch entschieden wurde. Bis 2018 und noch einmal 2020/21 spielte die zweite Liga in zwei Staffeln, der Platz gilt dann für Gladbachs Staffel.<?php echo dct_csv_hinweis( 'frauen' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Zahlen der Frauen sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
