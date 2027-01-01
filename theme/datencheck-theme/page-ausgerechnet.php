<?php
/**
 * Seite „Ausgerechnet“: Ligatore gegen Gladbach von früheren und späteren Gladbachern.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_ausger_tore();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="ausger">
		<?php
		if ( count( $dct_alle ) > 100 ) :
			$dct_wer    = dct_ausger_schuetzen();
			$dct_treppe = dct_ausger_treppe();
			$dct_bis    = dct_saison_beginn() + 1;
			$dct_teile  = array(
				'nach'     => 'von Spielern, die früher hier waren',
				'vor'      => 'von Spielern, die später noch kamen',
				'zwischen' => 'von späteren Rückkehrern',
			);
			$dct_bald   = dct_ausger_bald();
			$dct_bilanz = dct_ausger_bilanz( $dct_alle );
			$dct_fuer   = array_count_values( array_map( fn( $t ) => dct_gegner_heute( $t['verein'] ), $dct_alle ) );
			arsort( $dct_fuer );
			?>
		<div class="ausger__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( count( $dct_alle ) . '-mal traf in der Liga einer gegen Gladbach, der selbst Gladbacher war oder es noch wurde. ' . count( $dct_wer ) . ' Spieler haben das geschafft.' ); ?></p>
			</header>
			<ul class="ausger__zahlen">
				<?php foreach ( $dct_teile as $dct_k => $dct_satz ) : ?>
				<li><b><?php echo count( array_filter( $dct_alle, fn( $t ) => $t['wann'] === $dct_k ) ); ?></b> <span><?php echo esc_html( $dct_satz ); ?></span></li>
				<?php endforeach; ?>
			</ul>
			<section class="ausger__treppe" aria-labelledby="a-treppe">
				<h2 id="a-treppe"><?php echo esc_html( dct_zahlwort( count( $dct_treppe ), true ) . ' trafen mindestens dreimal' ); ?></h2>
				<ul class="ausger__legende"><li><i></i>Jahre in Gladbach</li><li><i class="ist-ball"></i>Tor gegen Gladbach</li></ul>
				<p class="ausger__achse" aria-hidden="true"><span><?php for ( $dct_j = 1960; $dct_j < $dct_bis - 3; $dct_j += 10 ) : ?><i style="--x:<?php echo esc_attr( round( 100 * ( $dct_j - 1960 ) / ( $dct_bis - 1960 ), 2 ) ); ?>"><?php echo (int) $dct_j; ?></i><?php endfor; ?></span></p>
				<ol style="--zehn:<?php echo esc_attr( round( 1000 / ( $dct_bis - 1960 ), 3 ) ); ?>%">
					<?php foreach ( $dct_treppe as $dct_id => $dct_z ) : ?>
						<?php $dct_e = dct_gladbacher()[ $dct_id ]; ?>
					<li id="a-<?php echo esc_attr( $dct_id ); ?>">
						<?php echo dct_lager_gesicht_immer( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
						<div class="ausger__name"><h3><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p>für <?php echo esc_html( str_replace( '1860 ', "1860\u{a0}", dct_aufzaehlung( array_unique( array_column( $dct_z['tore'], 'verein' ) ) ) ) ); ?></p></div>
						<b><?php echo count( $dct_z['tore'] ); ?><span class="screen-reader-text"> Tore gegen Gladbach, hier war er <?php echo esc_html( dct_gladbacher_zeit( $dct_e ) ); ?></span></b>
						<div class="ausger__bahn" aria-hidden="true" style="--hoch:<?php echo (int) max( 2, $dct_z['hoch'] ); ?>"><?php foreach ( $dct_z['zeiten'] as $dct_b ) : ?><i style="left:<?php echo esc_attr( $dct_b[0] ); ?>%;width:<?php echo esc_attr( $dct_b[1] ); ?>%"></i><?php endforeach; ?><?php foreach ( $dct_z['baelle'] as $dct_b ) : ?><i class="ist-ball" style="--x:<?php echo esc_attr( $dct_b[0] ); ?>%;--k:<?php echo (int) $dct_b[1]; ?>"></i><?php endforeach; ?></div>
					</li>
					<?php endforeach; ?>
				</ol>
			</section>
		</div>
		<section class="ausger__text">
			<p><?php echo dct_namen_satz( 'Marco Reus ging 2012 nach Dortmund und traf danach elfmal gegen Gladbach, so oft wie kein anderer. Die Tore fielen in neun Spielen, und Gladbach hat alle neun verloren.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			<p><?php echo dct_namen_satz( 'Bernd Rupp spielte zweimal hier. Dazwischen war er fünf Jahre in Bremen und Köln und schoss sieben Tore gegen Gladbach, drei davon am letzten Spieltag 1969 in den ersten 25 Minuten. Bremen gewann 6:5, und Gladbach rutschte noch von Platz zwei auf drei.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			<p><?php echo dct_namen_satz( 'Im Sommer 2026 gingen Rocco Reitz nach Leipzig und Yannik Engelhardt nach Freiburg. Am ersten Spieltag traf Reitz gegen Gladbach, zwei Wochen später Engelhardt gleich zweimal.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<section class="ausger__paar">
			<div>
				<h2 class="ueberschrift">Kaum weg, schon getroffen</h2>
				<p class="unterzeile"><?php echo esc_html( 'Gleich beim ersten Wiedersehen in der Liga schossen ' . count( DCT_AUSGER_SOFORT ) . ' Spieler ein Tor' ); ?></p>
				<?php echo dct_ausger_liste( DCT_AUSGER_SOFORT, dct_zahlwort( count( DCT_AUSGER_SOFORT ) - 8, true ) . ' weitere, von ' . intdiv( array_values( DCT_AUSGER_SOFORT )[8], 10000 ) . ' bis ' . intdiv( min( DCT_AUSGER_SOFORT ), 10000 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			</div>
			<div>
				<h2 class="ueberschrift">Erst das Tor, dann der Wechsel</h2>
				<p class="unterzeile"><?php echo esc_html( count( $dct_bald ) . ' trafen und spielten spätestens in der Saison danach selbst hier' ); ?></p>
				<?php echo dct_ausger_liste( $dct_bald, dct_zahlwort( count( $dct_bald ) - 8, true ) . ' weitere, von ' . intdiv( array_values( $dct_bald )[8], 10000 ) . ' bis ' . intdiv( min( $dct_bald ), 10000 ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			</div>
		</section>
		<section class="ausger__tage" aria-labelledby="a-tage">
			<h2 class="ueberschrift" id="a-tage">Drei, die besonders wehtaten</h2>
			<div>
				<?php
				foreach ( array(
					array( 'jan-schlaudraff-2013', '50% 12%', 20080914, '14. September 2008', 'Fünf Tore kassierte Gladbach an diesem Sonntag in Hannover, drei davon von alten Bekannten. Jan Schlaudraff traf zweimal, es waren seine ersten Ligatore für 96. Mikael Forssell verwandelte kurz vor Schluss einen Elfmeter, auch für ihn war es das erste. Auf der Bank von Hannover saß Dieter Hecking. Acht Jahre später wurde er Trainer in Gladbach.' ),
					array( 'andrij-woronin-2006', '50% 12%', 20070318, '18. März 2007', 'Bis kurz vor dem Abpfiff stand es 0:0. Dann traf Andrij Woronin für Leverkusen, und Gladbach blieb Letzter. Als Jugendlicher war er aus Odessa hierhergekommen, in Gladbach machte er sein erstes Bundesligaspiel. Gejubelt hat er ausgerechnet vor der Gladbacher Kurve. Das sei seine Schuld gewesen, sagte er später, aber nicht gegen die Fans gerichtet.' ),
					array( 'tomislav-maric-2013', '50% 12%', 19991023, '23. Oktober 1999', 'Zweite Liga, bei den Stuttgarter Kickers. Tomislav Marić trifft in der 64. Minute, Toni Polster gleicht aus, Marić trifft vom Elfmeterpunkt, und in der 73. Minute trifft er noch einmal. Drei Tore in neun Minuten. Im Frühjahr darauf schoss er auch in Mönchengladbach eins. Im Januar 2004 kam er selbst.' ),
				) as $dct_s ) :
					?>
				<article>
					<figure><?php echo dct_foto_html( $dct_s[0], 'mittel-breit', $dct_s[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_s[0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
					<h3><?php echo esc_html( $dct_s[3] ); ?></h3>
					<p class="ausger__spiel"><?php echo dct_ausger_paarung( $dct_s[2] ) . ' ' . dct_ausger_ergebnis( $dct_s[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
					<p><?php echo dct_namen_satz( $dct_s[4] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				</article>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="ausger__spaet" aria-labelledby="a-spaet">
			<div>
				<h2 id="a-spaet"><?php echo esc_html( 'Von ' . array_sum( $dct_bilanz ) . ' Spielen gewann Gladbach ' . $dct_bilanz[0] ); ?></h2>
				<p>Gezählt sind die Ligaspiele, in denen ein früherer oder späterer Gladbacher gegen uns traf.</p>
				<ul class="ausger__bilanz" style="--n:<?php echo (int) array_sum( $dct_bilanz ); ?>"><?php foreach ( array( 'Siege', 'Remis', 'Niederlagen' ) as $dct_i => $dct_wort ) : ?><li style="--z:<?php echo (int) $dct_bilanz[ $dct_i ]; ?>"><i aria-hidden="true"></i><b><?php echo (int) $dct_bilanz[ $dct_i ]; ?></b> <span><?php echo esc_html( $dct_wort ); ?></span></li><?php endforeach; ?></ul>
			</div>
			<div>
				<h3><?php echo esc_html( dct_mal( count( DCT_AUSGER_SPAET ), true ) . ' war es kurz vor Schluss' ); ?></h3>
				<p>Siegtore und letzte Ausgleichstreffer ab der 84. Minute</p>
				<ol>
					<?php
					$dct_spaet = array_filter( $dct_alle, fn( $t ) => ( DCT_AUSGER_SPAET[ $t['tag'] ] ?? '' ) === $t['id'] && $t['min'] > 83 );
					usort( $dct_spaet, fn( $a, $b ) => array( $b['min'], $b['tag'] ) <=> array( $a['min'], $a['tag'] ) );
					foreach ( $dct_spaet as $dct_t ) :
						?>
					<li><b><?php echo esc_html( dct_zettel_minute( array( $dct_t['min'], false ) ) ); ?></b><div><h4><?php echo dct_gladbacher_link( dct_gladbacher()[ $dct_t['id'] ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h4><p><?php echo esc_html( 'zum ' . $dct_t['stand'] . ' für ' . dct_gegner_den( $dct_t['verein'] ) ); ?> <span><?php echo dct_ausger_paarung( $dct_t['tag'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span> <span><?php echo esc_html( wp_date( 'j. F Y', dct_ausger_zeit( $dct_t['tag'] ) ) ); ?></span></p></div></li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
		<section class="ausger__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<details>
				<summary><?php echo esc_html( 'Alle ' . count( $dct_alle ) . ' Tore als Tabelle' ); ?></summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Tag</th><th scope="col">Spieler</th><th scope="col">Minute</th><th scope="col">Spiel</th><th scope="col">Ergebnis</th><th scope="col">Hier war er</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_alle ) as $dct_t ) : ?>
						<?php
						$dct_e = dct_gladbacher()[ $dct_t['id'] ];
						$dct_s = dct_ausger_spiel( $dct_t['tag'] );
						?>
					<tr><td><?php echo esc_html( wp_date( 'j.n.Y', dct_ausger_zeit( $dct_t['tag'] ) ) ); ?></td><th scope="row"><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></th><td><?php echo esc_html( dct_zettel_minute( array( $dct_t['min'], false ) ) . ( $dct_t['elf'] ? ', Elfmeter' : '' ) ); ?></td><td><?php echo dct_ausger_paarung( $dct_t['tag'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></td><td><?php echo esc_html( $dct_s ? ( $dct_s['heim'] ? $dct_s['tore'] . ':' . $dct_s['gegen'] : $dct_s['gegen'] . ':' . $dct_s['tore'] ) : '' ); ?></td><td><?php echo esc_html( dct_gladbacher_zeit( $dct_e ) ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			</details>
			<p class="klein"><?php echo esc_html( 'Die meisten dieser Tore fielen für ' . dct_aufzaehlung( array_map( fn( $v ) => $v . ' (' . $dct_fuer[ $v ] . ')', array_slice( array_keys( $dct_fuer ), 0, 5 ) ) ) . '. Gezählt sind Bundesliga und 2. Bundesliga seit 1965, ohne Eigentore. Pokal und Europacup sind nicht dabei.' ); ?></p>
			<p class="klein">Torschützen: RSSSF und OpenLigaDB. <?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> Ob einer früher oder später hier spielte, steht in unserem Archiv der <?php echo count( dct_gladbacher() ); ?> Gladbacher.<?php echo dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text, Adressen escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Tore sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
