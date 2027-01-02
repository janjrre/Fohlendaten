<?php
/**
 * Seite „Samstag, halb vier“: ein Stundenplan mit allen Anstoßzeiten in der Liga seit 2009, jedes Kästchen ein Spiel.
 * Darunter: warum am Samstagabend so wenig herauskommt, wie der Samstag weniger wurde, die sieben Wochentage und die weiten Fahrten vor einem Arbeitstag.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_plan = dct_anstoss_plan();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="stundenplan">
		<?php
		if ( count( dct_anstoss_spiele() ) > 300 && isset( $dct_plan['samstag-halb-vier'] ) ) :
			$dct_bald  = dct_anstoss_naechstes();
			$dct_hier  = $dct_bald && isset( $dct_plan[ $dct_bald[0] ] ) ? $dct_bald[0] : 'samstag-halb-vier';
			$dct_f     = dct_anstoss_feld( $dct_hier, $dct_plan[ $dct_hier ] );
			$dct_l     = array_reverse( $dct_plan[ $dct_hier ] );
			$dct_worte = array( 'gewonnen', 'unentschieden', 'verloren' );
			?>
		<div class="stundenplan__kopf" data-stundenplan>
			<script type="application/json"><?php echo wp_json_encode( dct_anstoss_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Wann spielt Gladbach, und wann lohnt es sich? ' . count( dct_anstoss_spiele() ) . ' Ligaspiele seit 2009, einsortiert wie in einen Stundenplan. Jedes Kästchen ist ein Spiel.' ); ?></p>
				<p class="stundenplan__farben"><span class="ist-s">gewonnen</span> <span class="ist-u">unentschieden</span> <span class="ist-n">verloren</span></p>
			</header>
			<div class="stundenplan__buehne">
				<div class="stundenplan__plan">
					<p class="stundenplan__tage" aria-hidden="true"><?php foreach ( DCT_ANSTOSS_TAGE as $dct_t ) { echo '<span><span>' . esc_html( $dct_t[1] ) . '</span></span>'; } ?></p>
					<?php foreach ( DCT_ANSTOSS_ZEITEN as $dct_z => $dct_zeit ) : ?>
					<div class="stundenplan__zeile" role="group" aria-label="<?php echo esc_attr( $dct_zeit[0] ); ?>">
						<p aria-hidden="true"><?php echo dct_anstoss_uhr( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><span><?php echo str_replace( ' ', ' <b>', esc_html( $dct_zeit[0] ) ) . '</b>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped ?></span></p>
						<?php
						foreach ( DCT_ANSTOSS_TAGE as $dct_t => $dct_tag ) :
							$dct_p = "$dct_t-$dct_z";
							if ( empty( $dct_plan[ $dct_p ] ) ) :
								?>
						<span class="stundenplan__frei" aria-hidden="true"></span>
								<?php
							else :
								$dct_b    = dct_anstoss_bilanz( $dct_plan[ $dct_p ] );
								$dct_dran = $dct_bald && $dct_bald[0] === $dct_p;
								?>
						<button type="button" data-feld="<?php echo esc_attr( $dct_p ); ?>" aria-pressed="<?php echo $dct_p === $dct_hier ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( dct_anstoss_name( $dct_p ) . ': ' . dct_menge( count( $dct_plan[ $dct_p ] ), 'Spiel', 'Spiele' ) . ', ' . implode( ', ', array_map( fn( $i ) => $dct_b[ $i ] . ' ' . $dct_worte[ $i ], array( 0, 1, 2 ) ) ) . ( $dct_dran ? ', hier liegt das nächste Spiel' : '' ) ); ?>" disabled><?php echo dct_anstoss_kaestchen( $dct_plan[ $dct_p ], $dct_tag[2], $dct_dran ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></button>
								<?php
							endif;
						endforeach;
						?>
					</div>
					<?php endforeach; ?>
					<p class="klein"><span class="mit-js-satz">Tipp auf ein Feld.</span> Spiele um 18 Uhr stehen bei halb sechs, Spiele um 20 Uhr bei halb neun.<?php if ( $dct_bald ) : ?> Das leere Kästchen ist das nächste Spiel.<?php endif; ?></p>
				</div>
				<section class="stundenplan__tafel" aria-labelledby="s-feld">
					<div class="stundenplan__oben">
						<div>
							<h2 id="s-feld" data-zeigt="titel" tabindex="-1"><?php echo esc_html( $dct_f['titel'] ); ?></h2>
							<p data-zeigt="uhr"><?php echo esc_html( $dct_f['uhr'] ); ?></p>
						</div>
						<?php echo dct_anstoss_uhr( explode( '-', $dct_hier, 2 )[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
					</div>
					<ul class="stundenplan__bilanz">
						<?php foreach ( $dct_worte as $dct_i => $dct_w ) : ?>
						<li class="<?php echo esc_attr( array( 'ist-s', 'ist-u', 'ist-n' )[ $dct_i ] . ( $dct_f['b'][ $dct_i ] ? '' : ' ist-leer' ) ); ?>" style="--w:<?php echo (int) $dct_f['b'][ $dct_i ]; ?>"><b><?php echo (int) $dct_f['b'][ $dct_i ]; ?></b> <span><?php echo esc_html( $dct_w ); ?></span></li>
						<?php endforeach; ?>
					</ul>
					<p class="stundenplan__satz" data-zeigt="satz"><?php echo esc_html( $dct_f['satz'] ); ?></p>
					<?php if ( $dct_bald ) : ?>
					<p class="stundenplan__bald" data-bald="<?php echo esc_attr( $dct_bald[0] ); ?>"<?php echo $dct_hier === $dct_bald[0] ? '' : ' hidden'; ?>><?php echo esc_html( 'Hier liegt das nächste Spiel: ' ); ?><?php echo dct_anstoss_link( $dct_bald[2], dct_gegen( $dct_bald[1] ) . ' am ' . wp_date( 'j. F', $dct_bald[1]['zeit'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
					<?php endif; ?>
					<h3 id="s-liste">Zuletzt</h3>
					<ol class="stundenplan__liste" aria-labelledby="s-liste">
						<?php echo implode( '', array_map( 'dct_anstoss_zeile', array_slice( $dct_l, 0, 5 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
					</ol>
					<p class="stundenplan__tasten mit-js"><button type="button" data-mehr>25 weitere zeigen</button> <button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
					<p class="stundenplan__status" role="status"></p>
				</section>
			</div>
		</div>
			<?php
			$dct_vier = array_map( 'dct_anstoss_bilanz', dct_anstoss_topspiel() );
			list( $dct_t, $dct_s ) = dct_anstoss_topspiel_text();
			?>
		<section class="stundenplan__abend" aria-labelledby="s-abend">
			<div>
				<h2 class="ueberschrift" id="s-abend"><?php echo esc_html( $dct_t ); ?></h2>
				<?php foreach ( $dct_s as $dct_x ) : ?><p><?php echo esc_html( $dct_x ); ?></p><?php endforeach; ?>
			</div>
			<div class="stundenplan__drei">
				<?php foreach ( array( 'Gegen ' . dct_aufzaehlung( DCT_ANSTOSS_GROSSE ), 'Gegen alle anderen' ) as $dct_i => $dct_w ) : ?>
				<div>
					<h3><?php echo esc_html( $dct_w ); ?></h3>
					<?php
					foreach ( array( 'am Samstagabend', 'zu den übrigen Zeiten' ) as $dct_k => $dct_wann ) :
						$dct_b = $dct_vier[ 2 * $dct_i + $dct_k ];
						?>
					<div><p><b><?php echo esc_html( dct_anstoss_zahl( $dct_b[3] ) ); ?></b> <span>Punkte im Schnitt <?php echo esc_html( $dct_wann ); ?></span></p><?php echo dct_anstoss_balken( $dct_b ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
					<?php endforeach; ?>
				</div>
				<?php endforeach; ?>
			</div>
		</section>
			<?php
			list( $dct_t, $dct_s ) = dct_anstoss_frueher();
			$dct_jahre             = dct_anstoss_saisons();
			?>
		<section class="stundenplan__frueher" aria-labelledby="s-frueher">
			<div>
				<h2 class="ueberschrift" id="s-frueher"><?php echo esc_html( $dct_t ); ?></h2>
				<?php foreach ( array_filter( $dct_s ) as $dct_x ) : ?><p><?php echo esc_html( $dct_x ); ?></p><?php endforeach; ?>
			</div>
			<figure>
				<div class="stundenplan__saeulen"><?php echo dct_anstoss_saeulen(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
				<p class="stundenplan__achse" aria-hidden="true" style="--n:<?php echo count( $dct_jahre ); ?>"><?php foreach ( array_keys( $dct_jahre ) as $dct_i => $dct_j ) { echo 0 === $dct_j % 10 ? '<span style="--x:' . (int) $dct_i . '">' . (int) $dct_j . '</span>' : ''; } ?></p>
				<figcaption><span class="tag-0">Samstag</span> <span class="tag-1">Sonntag</span> <span class="tag-2">Freitag</span> <span class="tag-3">Montag bis Donnerstag</span></figcaption>
			</figure>
		</section>
		<section class="stundenplan__woche" aria-labelledby="s-woche">
			<h2 class="ueberschrift" id="s-woche">Sieben Tage, sieben Geschichten</h2>
			<p class="unterzeile"><?php echo esc_html( 'Alle ' . number_format( count( dct_alle_spiele() ), 0, ',', '.' ) . ' Ligaspiele seit 1965 nach Wochentag. Die Punkte sind mit drei pro Sieg gerechnet.' ); ?></p>
			<ol>
				<?php
				foreach ( dct_anstoss_wochentage() as list( $dct_t, $dct_l, $dct_s ) ) :
					$dct_b = dct_anstoss_bilanz( $dct_l );
					?>
				<li><h3><?php echo esc_html( $dct_t ); ?></h3><div><?php echo dct_anstoss_balken( $dct_b ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><p class="klein"><?php echo esc_html( number_format( count( $dct_l ), 0, ',', '.' ) . ' Spiele' . ', ' . dct_anstoss_zahl( $dct_b[3] ) . ' Punkte im Schnitt' ); ?></p></div><p><?php echo dct_mit_spielen( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php
			$dct_reisen = dct_anstoss_reisen();
			$dct_viele  = array_sum( array_map( fn( $r ) => count( $r['spiele'] ), $dct_reisen ) );
			$dct_weit   = max( array_column( $dct_reisen, 'km' ) );
			?>
		<section class="stundenplan__morgen" aria-labelledby="s-morgen">
			<div>
				<h2 class="ueberschrift" id="s-morgen">Und morgen früh wieder zur Arbeit</h2>
				<p><?php echo esc_html( $dct_viele . '-mal spielte Gladbach seit 2009 auswärts unter der Woche oder am Sonntag erst ab halb sechs. Wer mitfuhr, kam nachts heim. Die weitesten Fahrten:' ); ?></p>
				<?php if ( isset( dct_lager()['park2012-heimweg'] ) ) : ?>
				<figure><?php echo dct_foto_html( 'park2012-heimweg', 'halb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( 'park2012-heimweg', 'Hier geht es nur vom Borussia-Park nach Hause: nach dem 1:1 gegen den HSV am Freitag, 24. Februar 2012.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
				<?php endif; ?>
			</div>
			<ol>
				<?php foreach ( array_slice( $dct_reisen, 0, 6, true ) as $dct_ort => $dct_r ) : ?>
				<li><h3><?php echo esc_html( $dct_ort ); ?> <b><?php echo (int) $dct_r['km']; ?><span> km</span></b></h3><i style="--w:<?php echo esc_attr( round( $dct_r['km'] / $dct_weit, 3 ) ); ?>" aria-hidden="true"></i>
					<ul><?php foreach ( array_reverse( $dct_r['spiele'] ) as $dct_x ) : ?><li><?php echo str_replace( '</a>', '<span class="screen-reader-text"> ' . esc_html( dct_gegen( $dct_x ) ) . '</span></a>', dct_anstoss_link( $dct_x['url'], $dct_x['tore'] . ':' . $dct_x['gegen'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped ?> <span><?php echo esc_html( wp_date( 'l, j. F Y, G:i', $dct_x['zeit'] ) . ' Uhr' ); ?></span></li><?php endforeach; ?></ul></li>
				<?php endforeach; ?>
			</ol>
			<p class="klein">Luftlinie von Mönchengladbach, eine Richtung. Die Straße ist länger. Gladbachs Tore stehen vorn.</p>
		</section>
		<section class="stundenplan__alle" aria-labelledby="s-alle">
			<details>
				<summary><h2 class="ueberschrift" id="s-alle">Alle Anstoßzeiten als Tabelle</h2></summary>
				<div class="rolle" tabindex="0" role="region" aria-labelledby="s-alle">
					<table>
						<thead><tr><th scope="col">Anpfiff</th><th scope="col">Spiele</th><th scope="col">Siege</th><th scope="col">Unentschieden</th><th scope="col">Niederlagen</th><th scope="col">Punkte im Schnitt</th></tr></thead>
						<tbody>
							<?php
							foreach ( dct_anstoss_tabelle() as $dct_wann => $dct_l ) :
								$dct_b = dct_anstoss_bilanz( $dct_l );
								?>
							<tr><th scope="row"><?php echo esc_html( $dct_wann ); ?></th><td><?php echo count( $dct_l ); ?></td><td><?php echo (int) $dct_b[0]; ?></td><td><?php echo (int) $dct_b[1]; ?></td><td><?php echo (int) $dct_b[2]; ?></td><td><?php echo esc_html( dct_anstoss_zahl( $dct_b[3] ) ); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</details>
		</section>
		<section class="stundenplan__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Uhrzeiten und Ergebnisse seit 2009: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a> (<a href="https://opendatacommons.org/licenses/odbl/1-0/" rel="license noopener">ODbL</a>). Die Tage davor: <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a>. Für die Zeit vor 2009 haben wir keine vollständige Liste der Uhrzeiten, deshalb beginnt der Stundenplan dort. Pokal und Europapokal zählen nicht mit.</p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Anstoßzeiten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
