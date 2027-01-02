<?php
/**
 * Seite „Titelrennen“: acht Saisons zum Abspielen, dazu ihre Geschichten, dieselben Rennen mit drei Punkten und alle Spieltage ganz oben.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_jahre = dct_rennen();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="rennen">
		<?php
		if ( isset( $dct_jahre[ DCT_RENNEN_START ] ) ) :
			$dct_verlauf = dct_rennen_verlauf( DCT_RENNEN_START );
			$dct_n       = count( $dct_verlauf );
			$dct_l       = end( $dct_verlauf );
			$dct_rahmen  = dct_rennen_rahmen();
			$dct_oben    = dct_rennen_oben();
			$dct_mal     = fn( $p ) => count( array_keys( $p, 1, true ) );
			$dct_summe   = array_sum( array_map( $dct_mal, $dct_oben ) );
			$dct_frueh   = array_sum( array_map( $dct_mal, array_filter( $dct_oben, fn( $j ) => $j < 1977, ARRAY_FILTER_USE_KEY ) ) );
			$dct_zuletzt = (int) array_key_last( $dct_oben );
			$dct_spiele  = array_sum( array_map( fn( $r ) => strlen( implode( '', $r['spiele'] ) ) / 4, $dct_jahre ) );
			?>
		<div class="rennen__kopf" data-rennen>
			<script type="application/json"><?php echo wp_json_encode( dct_rennen_daten(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Fünfmal wurde Gladbach Meister, dreimal fehlte fast nichts. Hier läuft jedes dieser acht Rennen noch einmal, vom ersten bis zum letzten Spieltag.</p>
			</header>
			<div class="rennen__wahl mit-js" role="group" aria-label="Saison wählen"><?php foreach ( array_keys( $dct_jahre ) as $dct_j ) : ?><button type="button" data-jahr="<?php echo (int) $dct_j; ?>" aria-pressed="<?php echo DCT_RENNEN_START === $dct_j ? 'true' : 'false'; ?>"<?php echo 'Meister' === dct_rennen_ende( $dct_j ) ? ' class="ist-meister"' : ''; ?>><b><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></b> <small><?php echo esc_html( dct_rennen_ende( $dct_j ) ); ?></small></button><?php endforeach; ?></div>
			<section class="rennen__buehne" aria-labelledby="r-stand">
				<div class="rennen__stand">
					<p class="rennen__wann"><b><?php echo esc_html( dct_zeit_name( DCT_RENNEN_START ) ); ?></b> <span>nach <?php echo (int) $dct_n; ?> Spielen</span></p>
					<h2 id="r-stand"><?php echo dct_rennen_titel( $dct_l, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h2>
					<p class="rennen__spiel"><?php echo dct_rennen_spielzeile( DCT_RENNEN_START, $dct_n ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
					<p class="rennen__dazu"><?php echo esc_html( dct_rennen_dazu( $dct_l ) ); ?></p>
				</div>
				<p class="rennen__los mit-js"><button type="button" class="knopf" data-los>Rennen starten</button></p>
				<div class="rennen__feld">
					<p class="rennen__legende" aria-hidden="true"><span>Punkte</span><span>Rückstand</span></p>
					<div class="rennen__tafel"><?php echo dct_rennen_bahn( DCT_RENNEN_START, $dct_n ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
				</div>
				<div class="rennen__lauf">
					<p class="rennen__vorn" id="r-kurve">Vorsprung und Rückstand nach jedem Spiel</p>
					<div class="rennen__bild"><?php echo dct_rennen_kurve( DCT_RENNEN_START, 2, $dct_rahmen ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
					<input class="mit-js" type="range" min="1" max="<?php echo (int) $dct_n; ?>" value="<?php echo (int) $dct_n; ?>" aria-label="Spieltag">
					<div class="rennen__wo"><?php echo dct_rennen_leiste( DCT_RENNEN_START ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
				</div>
				<div class="rennen__tasten mit-js">
					<label><input type="checkbox" data-drei> Drei Punkte für einen Sieg, wie heute</label>
					<p><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
				</div>
				<p class="rennen__status" role="status"></p>
			</section>
		</div>
		<section class="rennen__jahre" aria-labelledby="r-jahre">
			<h2 class="ueberschrift" id="r-jahre">Acht Jahre, acht Geschichten</h2>
			<ul class="rennen__farben" aria-hidden="true"><li><i class="ist-vorn"></i>Gladbach vorn</li><li><i class="ist-gleich"></i>punktgleich</li><li><i class="ist-hinten"></i>ein anderer vorn</li></ul>
			<?php
			foreach ( dct_rennen_geschichten() as $dct_j => list( $dct_t, $dct_text, $dct_foto, $dct_ab ) ) :
				if ( ! isset( $dct_jahre[ $dct_j ] ) ) {
					continue;
				}
				$dct_war  = array();
				$dct_foto = isset( dct_lager()[ $dct_foto ] ) ? $dct_foto : '';
				$dct_hoch = $dct_foto && dct_foto_groesse( $dct_foto )['height'] > dct_foto_groesse( $dct_foto )['width'];
				$dct_url  = dct_spielzeit_url( $dct_j );
				$dct_ende = dct_rennen_ende( $dct_j );
				?>
			<article class="rennen__jahr<?php echo $dct_foto ? ' hat-foto' . ( $dct_hoch ? ' ist-hoch' : '' ) : ''; ?>" aria-labelledby="r-<?php echo (int) $dct_j; ?>">
				<p class="rennen__saison<?php echo 'Meister' === $dct_ende ? ' ist-meister' : ''; ?>"><b><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></b> <span><?php echo esc_html( $dct_ende ); ?></span></p>
				<h3 id="r-<?php echo (int) $dct_j; ?>"><?php echo esc_html( $dct_t ); ?></h3>
				<div class="rennen__bogen"><p class="screen-reader-text"><?php echo esc_html( dct_rennen_worte( $dct_j ) ); ?></p><?php echo dct_rennen_kurve( $dct_j ) . dct_rennen_leiste( $dct_j ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></div>
				<div class="rennen__text">
					<?php foreach ( $dct_text as $dct_a ) : ?>
					<p><?php echo dct_namen_absatz( dct_mit_spielen( $dct_a, array( $dct_j ) ), $dct_war, array( 'Udo Lattek', 'Hennes Weisweiler' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></p>
					<?php endforeach; ?>
					<p class="rennen__mehr"><button type="button" class="mit-js" data-lauf="<?php echo (int) $dct_j; ?>">Rennen ansehen<span class="screen-reader-text"> <?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></span></button><?php if ( $dct_url ) : ?> <a href="<?php echo esc_url( $dct_url ); ?>">Die ganze Saison<span class="screen-reader-text"> <?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></span></a><?php endif; ?></p>
				</div>
				<?php if ( $dct_foto ) : ?><figure><?php echo dct_foto_html( $dct_foto, 'halb', $dct_ab ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
			</article>
			<?php endforeach; ?>
		</section>
		<section class="rennen__drei" aria-labelledby="r-drei">
			<div>
				<h2 class="ueberschrift" id="r-drei">Und mit drei Punkten für einen Sieg?</h2>
				<p>Bis 1995 gab es in der Bundesliga zwei Punkte für einen Sieg, seitdem sind es drei. An den fünf Meisterschaften würde das nichts ändern, die wären alle in Gladbach geblieben.</p>
				<p>1974 wären Gladbach und Bayern punktgleich gewesen, und Bayern hätte den Titel wegen eines einzigen Tores geholt. 1984 wäre der HSV Meister geworden und nicht Stuttgart. Gladbach wäre auf Platz 2 gekommen.</p>
				<?php if ( dct_seite_url( 'andere-regeln' ) ) : ?><p><a href="<?php echo esc_url( dct_seite_url( 'andere-regeln' ) ); ?>">So hätten alle anderen Tabellen ausgesehen</a></p><?php endif; ?>
			</div>
			<table>
				<caption class="screen-reader-text">Wer oben gestanden hätte, mit zwei und mit drei Punkten für einen Sieg</caption>
				<thead><tr><th scope="col">Saison</th><th scope="col">Zwei Punkte</th><th scope="col">Drei Punkte</th></tr></thead>
				<tbody>
					<?php
					foreach ( array_keys( $dct_jahre ) as $dct_j ) :
						$dct_zwei = dct_rennen_tabelle( $dct_j, 34 );
						$dct_drei = dct_rennen_tabelle( $dct_j, 34, 3 );
						?>
					<tr><th scope="row"><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></th><?php foreach ( array( $dct_zwei, $dct_drei ) as $dct_tab ) : ?><td><?php foreach ( array_slice( $dct_tab, 0, max( 2, dct_rennen_lage( $dct_tab )['platz'] ) ) as $dct_z ) : ?><span<?php echo 'Gladbach' === $dct_z['name'] ? ' class="ist-gladbach"' : ''; ?>><?php echo esc_html( $dct_z['name'] ); ?> <b><?php echo (int) $dct_z['p']; ?></b><?php echo $dct_tab[0]['p'] === $dct_tab[1]['p'] ? ' <small>' . esc_html( dct_rennen_zahl( $dct_z['tore'] - $dct_z['gegen'] ) ) . '</small>' : ''; ?></span><?php endforeach; ?></td><?php endforeach; ?></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="klein">Die kleine Zahl ist die Tordifferenz. Sie steht nur da, wo die Punkte gleich waren.</p>
		</section>
		<section class="rennen__oben" aria-labelledby="r-oben">
			<h2 class="ueberschrift" id="r-oben"><?php echo (int) $dct_summe; ?>-mal ganz oben</h2>
			<p class="unterzeile"><?php echo esc_html( 'So oft war Gladbach nach einem Spieltag Erster der Bundesliga, ' . $dct_frueh . '-mal davon zwischen 1969 und 1977. Zuletzt ' . ( 2019 === $dct_zuletzt ? 'war es am 7. Dezember 2019 so, nach einem 2:1 gegen Bayern.' : 'war es ' . dct_zeit_name( $dct_zuletzt ) . ' so.' ) ); ?></p>
			<ul>
				<?php foreach ( $dct_oben as $dct_j => $dct_p ) : ?>
					<?php $dct_url = dct_spielzeit_url( $dct_j ); ?>
				<li><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( dct_zeit_name( $dct_j ) ) . '</a>' : '<span>' . esc_html( dct_zeit_name( $dct_j ) ) . '</span>'; ?><span class="rennen__tage" aria-hidden="true"><?php foreach ( $dct_p as $dct_x ) : ?><i<?php echo 1 === $dct_x ? ' class="ist-vorn"' : ''; ?>></i><?php endforeach; ?></span><b><?php echo (int) $dct_mal( $dct_p ); ?><span class="screen-reader-text"><?php echo 1 === $dct_mal( $dct_p ) ? ' Spieltag' : ' Spieltage'; ?></span></b></li>
				<?php endforeach; ?>
			</ul>
			<p class="klein">Jedes Kästchen ist ein Spieltag, grün heißt Platz 1.</p>
		</section>
		<section class="rennen__quelle" aria-labelledby="r-quelle">
			<h2 class="ueberschrift" id="r-quelle">So haben wir gerechnet</h2>
			<p><?php echo esc_html( number_format( $dct_spiele, 0, ',', '.' ) . ' Spiele stecken in den acht Rennen, alle Ergebnisse aller Vereine. Sie stammen aus den Archiven von RSSSF und engsoccerdata und sind in beiden gleich. Die Abschlusstabellen stimmen auch.' ); ?></p>
			<p>Gezeigt ist der Stand am Ende des Spieltags, so wie er damals in der Zeitung stand. Nachholspiele zählen erst ab dem Tag, an dem sie gespielt wurden. Gerechnet ist mit zwei Punkten für einen Sieg, und bei gleichen Punkten entscheidet die Tordifferenz. Eine Ausnahme ist das Spiel gegen Bremen vom 3. April 1971: Es steht hier von Anfang an als 0:2 da, obwohl das Urteil erst später kam.</p>
		</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
