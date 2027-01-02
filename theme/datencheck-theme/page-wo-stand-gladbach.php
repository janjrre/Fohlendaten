<?php
/**
 * Seite „Wo stand Gladbach?“: alle Tabellenplätze seit 1965 in einem Bild, eine Säule je Saison, ein Kästchen je Spiel.
 * Darunter: wie es ausging, wenn Gladbach so dastand wie jetzt, die weitesten Wege, wie viel ein Platz im Herbst sagt, alle Saisons als Tabelle.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_wostand();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="wostand">
		<?php
		$dct_x = array_search( DCT_WOSTAND_START[0], array_column( $dct_alle, 'j' ), true );
		if ( count( $dct_alle ) > 40 && false !== $dct_x ) :
			$dct_z     = $dct_alle[ $dct_x ];
			$dct_k     = DCT_WOSTAND_START[1];
			$dct_n     = dct_wostand_plaetze();
			$dct_zahl  = fn( $n ) => number_format( $n, 0, ',', '.' );
			$dct_liste = dct_wostand_zahlen();
			?>
		<div class="wostand__kopf" data-wostand>
			<script type="application/json"><?php echo wp_json_encode( dct_wostand_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( $dct_zahl( array_sum( $dct_n ) ) . ' Bundesligaspiele, und nach jedem ein Tabellenplatz: ' . $dct_n[1] . '-mal stand Gladbach ganz oben. Jede Säule ist eine Saison, oben das erste Spiel, unten das letzte.' ); ?></p>
			</header>
			<div class="wostand__buehne">
				<section class="wostand__stelle" aria-labelledby="w-stelle">
					<h2 id="w-stelle"><span data-zeigt="t"><?php echo esc_html( $dct_z['t'] ); ?></span> <small data-zeigt="nach"><?php echo esc_html( dct_wostand_nach( $dct_k ) ); ?></small></h2>
					<p class="wostand__platz"><span>Platz</span> <b data-zeigt="p" class="<?php echo esc_attr( 'st-' . dct_wostand_stufe( $dct_z['p'][ $dct_k - 1 ] ) ); ?>"><?php echo (int) $dct_z['p'][ $dct_k - 1 ]; ?></b></p>
					<p class="wostand__satz" data-zeigt="s"><?php echo dct_wostand_satz( $dct_z, $dct_k ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				</section>
				<div class="wostand__bild">
					<div class="wostand__feld" style="--x:<?php echo (int) $dct_x; ?>;--y:<?php echo (int) $dct_k - 1; ?>;--n:<?php echo count( $dct_alle ); ?>;--h:<?php echo (int) DCT_WOSTAND_HOCH; ?>">
						<?php echo dct_wostand_bild(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
						<i class="wostand__marke mit-js" aria-hidden="true"></i>
					</div>
					<p class="wostand__achse" aria-hidden="true" style="--n:<?php echo count( $dct_alle ); ?>"><?php foreach ( $dct_alle as $dct_i => $dct_e ) { echo 0 === $dct_e['j'] % 10 ? '<span style="--x:' . (int) $dct_i . '">' . (int) $dct_e['j'] . '</span>' : ''; } ?></p>
				</div>
				<div class="wostand__tasten mit-js">
					<p role="group" aria-label="Saison"><button type="button" data-saison="-1" aria-label="Eine Saison zurück">←</button><span aria-hidden="true">Saison</span><button type="button" data-saison="1" aria-label="Eine Saison weiter">→</button></p>
					<p role="group" aria-label="Spiel"><button type="button" data-spiel="-1" aria-label="Ein Spiel zurück">↑</button><span aria-hidden="true">Spiel</span><button type="button" data-spiel="1" aria-label="Ein Spiel weiter">↓</button></p>
					<p><button type="button" data-laufen>Saison abspielen</button></p>
				</div>
				<div class="wostand__farben">
					<h3 id="w-farben">So viele Spiele lang stand Gladbach dort</h3>
					<ul aria-labelledby="w-farben">
						<?php foreach ( dct_wostand_stufen() as $dct_i => $dct_t ) : ?>
						<li class="st-<?php echo (int) $dct_i; ?>"><button type="button" data-nur="<?php echo (int) $dct_i; ?>" aria-pressed="false" disabled><i aria-hidden="true"></i><span><?php echo esc_html( $dct_t ); ?></span> <b><?php echo (int) $dct_liste[ $dct_i ]; ?></b></button></li>
						<?php endforeach; ?>
					</ul>
					<p class="klein"><span class="mit-js-satz">Tipp auf eine Farbe, dann bleibt nur sie stehen.</span> Die drei schmalen Säulen sind die Jahre in der zweiten Liga, sie zählen hier nicht mit. 1991/92 reicht tiefer als die anderen: Nach der Einheit spielten 20 Vereine mit, das machte 38 Spiele.</p>
				</div>
				<p class="wostand__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
				<p class="wostand__status" role="status"></p>
			</div>
		</div>
			<?php
			$dct_d    = dct_wostand_damals();
			$dct_link = fn( $z ) => '<a href="' . esc_url( dct_spielzeit_url( $z['j'] ) ) . '">' . esc_html( $z['t'] ) . '</a>';
			if ( $dct_d ) :
				list( $dct_t, $dct_s ) = dct_wostand_damals_text( $dct_d );
				?>
		<section class="wostand__damals" aria-labelledby="w-damals">
			<div>
				<h2 class="ueberschrift" id="w-damals"><?php echo esc_html( $dct_t ); ?></h2>
				<p><?php echo esc_html( $dct_s ); ?></p>
				<?php if ( dct_seite_url( 'prognose' ) ) : ?><p class="weiter"><a href="<?php echo esc_url( dct_seite_url( 'prognose' ) ); ?>">Und diesmal? Zur Prognose</a></p><?php endif; ?>
			</div>
			<ol class="wostand__liste">
				<?php foreach ( $dct_d['wie'] as $dct_e ) : ?>
				<li><h3><?php echo $dct_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( 'Platz ' . $dct_e['p'][ $dct_d['n'] - 1 ] . ', am Ende: ' . $dct_e['ende'] ); ?></p><?php echo dct_wostand_kurve( $dct_e, $dct_d['n'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></li>
				<?php endforeach; ?>
			</ol>
		</section>
				<?php
			endif;
			$dct_w      = dct_wostand_wege();
			$dct_bilder = array( array( 'enschede1975-runde', '50% 50%' ), array( 'park2006-abend', '50% 50%' ) );
			?>
		<section class="wostand__wege" aria-labelledby="w-wege">
			<h2 class="ueberschrift" id="w-wege">Die weitesten Wege durch die Tabelle</h2>
			<p class="unterzeile">Gerechnet vom dritten Spiel an. Davor springt jeder durch die Tabelle.</p>
			<div class="wostand__paar">
				<?php foreach ( array( 'Nach oben', 'Nach unten' ) as $dct_r => $dct_t ) : ?>
				<div class="<?php echo $dct_r ? 'ist-runter' : 'ist-rauf'; ?>">
					<h3><?php echo esc_html( $dct_t ); ?></h3>
					<?php if ( isset( dct_lager()[ $dct_bilder[ $dct_r ][0] ] ) ) : ?>
					<figure><?php echo dct_foto_html( $dct_bilder[ $dct_r ][0], 'halb', $dct_bilder[ $dct_r ][1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_bilder[ $dct_r ][0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
					<?php endif; ?>
					<ol class="wostand__liste">
						<?php foreach ( $dct_w[ $dct_r ] as $dct_e ) : ?>
						<li><h4><?php echo $dct_link( $dct_e['z'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <b><?php echo esc_html( $dct_e['z']['p'][ $dct_e['n'] - 1 ] . ' → ' . $dct_e['z']['platz'] ); ?></b></h4><p><?php echo esc_html( dct_wostand_nach( $dct_e['n'] ) . ' Platz ' . $dct_e['z']['p'][ $dct_e['n'] - 1 ] . ', am Ende ' . ( 1 === $dct_e['z']['platz'] ? 'Meister' : dct_platz_wort( $dct_e['z']['platz'], $dct_e['z']['v'] ) ) . '. ' . dct_wostand_warum( $dct_e['z']['j'] ) ); ?></p><?php echo dct_wostand_kurve( $dct_e['z'], $dct_e['n'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
				<?php endforeach; ?>
			</div>
		</section>
			<?php
			$dct_a   = dct_wostand_abstand();
			$dct_kom = fn( $x ) => preg_replace( '/,0$/', '', number_format( $x, 1, ',', '.' ) );
			$dct_h   = $dct_d['n'] ?? 17;
			?>
		<section class="wostand__herbst" aria-labelledby="w-herbst">
			<div>
				<h2 class="ueberschrift" id="w-herbst">Was ein Platz im Herbst wert ist</h2>
				<p><?php echo esc_html( 'Nach dem ersten Spiel sagt die Tabelle fast nichts: Im Schnitt lag Gladbach am Ende ' . $dct_kom( $dct_a[0] ) . ' Plätze höher oder tiefer. Nach zehn Spielen waren es noch ' . $dct_kom( $dct_a[9] ) . ', nach der Hinrunde ' . $dct_kom( $dct_a[16] ) . '.' ); ?></p>
				<?php if ( $dct_d ) : ?><p><?php echo esc_html( 'Gespielt sind jetzt ' . $dct_h . ' Spiele. Zu dieser Zeit lag der Platz im Schnitt noch ' . $dct_kom( $dct_a[ $dct_h - 1 ] ) . ' Plätze neben dem am Ende.' ); ?></p><?php endif; ?>
			</div>
			<figure>
				<ol class="wostand__balken" aria-label="Plätze Unterschied zum Ende, nach jedem Spiel">
					<?php foreach ( $dct_a as $dct_i => $dct_y ) : ?>
					<li class="<?php echo $dct_i + 1 === $dct_h && $dct_d ? 'ist-jetzt' : ''; ?>" style="--h:<?php echo esc_attr( round( $dct_y / max( $dct_a ), 3 ) ); ?>"><span class="screen-reader-text"><?php echo esc_html( dct_wostand_nach( $dct_i + 1 ) . ': ' . $dct_kom( $dct_y ) ); ?></span></li>
					<?php endforeach; ?>
				</ol>
				<figcaption aria-hidden="true"><span>nach dem 1. Spiel<br><b><?php echo esc_html( $dct_kom( $dct_a[0] ) ); ?> Plätze</b></span><span>nach dem 33.<br><b><?php echo esc_html( $dct_kom( end( $dct_a ) ) ); ?></b></span></figcaption>
			</figure>
		</section>
		<section class="wostand__marken" aria-labelledby="w-marken">
			<h2 class="ueberschrift" id="w-marken">Ganz oben und ganz unten</h2>
			<ul>
				<?php foreach ( dct_wostand_marken() as list( $dct_t, $dct_b, $dct_s ) ) : ?>
				<li><h3><?php echo esc_html( $dct_t ); ?></h3><b><?php echo esc_html( $dct_b ); ?></b><p><?php echo $dct_s; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="wostand__tafel" aria-labelledby="w-tafel">
			<details>
				<summary><h2 class="ueberschrift" id="w-tafel"><?php echo esc_html( 'Alle ' . count( $dct_alle ) . ' Saisons als Tabelle' ); ?></h2></summary>
				<div class="rolle" tabindex="0" role="region" aria-labelledby="w-tafel">
					<table>
						<thead><tr><th scope="col">Saison</th><th scope="col">Nach dem 1. Spiel</th><th scope="col">Bester Platz</th><th scope="col">Schlechtester Platz</th><th scope="col">Spiele auf Platz 1</th><th scope="col">Am Ende</th></tr></thead>
						<tbody>
							<?php foreach ( array_reverse( $dct_alle ) as $dct_e ) : ?>
							<tr><th scope="row"><?php echo dct_spielzeit_url( $dct_e['j'] ) ? $dct_link( $dct_e ) : esc_html( $dct_e['t'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></th><td><?php echo (int) $dct_e['p'][0]; ?></td><td><?php echo (int) min( $dct_e['p'] ); ?></td><td><?php echo (int) max( $dct_e['p'] ); ?></td><td><?php echo count( array_keys( $dct_e['p'], 1, true ) ); ?></td><td><?php echo esc_html( $dct_e['ende'] ? $dct_e['ende'] : 'läuft noch' ); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</details>
		</section>
		<section class="wostand__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Gezählt wird nach Gladbachs Ligaspielen, nicht nach Spieltagen: Lag ein Spiel später, rückt auch der Platz nach hinten. Es gilt die Tabelle am Ende des Spieltags, spätestens am Abend vor Gladbachs nächstem Spiel, mit den Regeln der jeweiligen Zeit. In den frühen Jahren nennen die Quellen für manche Spiele verschiedene Tage, dann kann ein Platz zwischendurch um einen danebenliegen.</p>
			<p class="klein">Gerechnet aus allen Ergebnissen der Liga. Quellen: bis 2007/08 <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a>, seitdem <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a> (<a href="https://opendatacommons.org/licenses/odbl/1-0/" rel="license noopener">ODbL</a>).</p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Tabellenplätze sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
