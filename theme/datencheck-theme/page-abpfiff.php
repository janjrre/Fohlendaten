<?php
/**
 * Seite „Abpfiff“: die Tabelle der laufenden Saison, wenn jedes Spiel nach einer frei gewählten Minute zu Ende wäre.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_l = dct_liga();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="abpfiff">
		<?php
		if ( $dct_l ) :
			$dct_m      = dct_abpfiff_minute( $dct_l );
			$dct_tab    = dct_liga_tabelle( $dct_l, $dct_m );
			$dct_ende   = array_flip( array_column( dct_liga_tabelle( $dct_l ), 'id' ) );
			$dct_spiele = dct_abpfiff_spiele( $dct_l, $dct_m );
			$dct_n      = count( $dct_l['vereine'] );
			$dct_v      = dct_abpfiff_viertel( $dct_l );
			$dct_spaet  = $dct_v['viertel'][5][1];
			$dct_weg    = array_sum( array_column( $dct_spiele, 'mehr' ) );
			$dct_daten  = array(
				'wir'     => DCT_VEREIN,
				'reihe'   => $dct_l['reihe'],
				'vereine' => $dct_l['vereine'],
				'worte'   => array_map( fn( $p ) => dct_platz_wort( $p, $dct_n ), range( 1, $dct_n ) ),
				'spiele'  => array_map( fn( $s ) => array( $s['heim'], $s['gast'], $s['tore'] ), $dct_l['spiele'] ),
			);
			?>
		<div class="titelkopf titelkopf--gruen abpfiff__kopf" data-abpfiff="<?php echo esc_attr( wp_json_encode( $dct_daten ) ); ?>">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">So stünde Gladbach, wenn jedes Ligaspiel dieser Saison früher abgepfiffen worden wäre. Stell die Uhr.</p>
			</header>
			<div class="abpfiff__tafel">
				<button type="button" class="mit-js" data-schritt="-1" aria-label="Eine Minute früher">−</button>
				<p><b data-minute><?php echo (int) $dct_m; ?></b><span>Minuten</span></p>
				<button type="button" class="mit-js" data-schritt="1" aria-label="Eine Minute später">+</button>
				<p><b data-platz><?php echo (int) $dct_l['reihe'][ $dct_m - 1 ][0]; ?>.</b><span>Platz</span></p>
				<p><b data-punkte><?php echo (int) $dct_l['reihe'][ $dct_m - 1 ][1]; ?></b><span>Punkte</span></p>
			</div>
			<section class="abpfiff__lauf" aria-labelledby="a-satz" style="--n:<?php echo (int) DCT_ABPFIFF; ?>;--i:<?php echo (int) $dct_m - 1; ?>">
				<h2 id="a-satz" data-satz><?php echo esc_html( dct_abpfiff_satz( $dct_l, $dct_m ) ); ?></h2>
				<p class="unterzeile">Gladbachs Platz, wenn nach dieser Minute Schluss wäre</p>
				<div class="abpfiff__feld">
					<?php foreach ( array( 1, (int) round( $dct_n / 2 ), $dct_n ) as $dct_p ) : ?><span aria-hidden="true" style="top:<?php echo esc_attr( round( ( $dct_p - .5 ) / $dct_n * 100, 2 ) ); ?>%"><?php echo (int) $dct_p; ?>.</span><?php endforeach; ?>
					<svg viewBox="0 0 <?php echo (int) DCT_ABPFIFF . ' ' . (int) $dct_n; ?>" preserveAspectRatio="none" role="img" aria-label="<?php echo esc_attr( 'Zur Pause Platz ' . $dct_l['reihe'][44][0] . ', nach ' . (int) $dct_m . ' Minuten Platz ' . $dct_l['reihe'][ $dct_m - 1 ][0] . ', am Ende Platz ' . end( $dct_l['reihe'] )[0] . '.' ); ?>"><path class="hilfe" d="<?php echo esc_attr( 'M0 .5H91M0 ' . ( round( $dct_n / 2 ) - .5 ) . 'H91M0 ' . ( $dct_n - .5 ) . 'H91M45 0V' . $dct_n ); ?>"/><path class="ist-danach" d="<?php echo esc_attr( dct_platzlinie( array_column( $dct_l['reihe'], 0 ) ) ); ?>"/></svg>
					<svg class="ist-bisher" viewBox="0 0 <?php echo (int) DCT_ABPFIFF . ' ' . (int) $dct_n; ?>" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="<?php echo esc_attr( dct_platzlinie( array_column( $dct_l['reihe'], 0 ) ) ); ?>"/></svg>
					<i class="lauf__zeiger" aria-hidden="true"></i>
					<input type="range" min="1" max="<?php echo (int) DCT_ABPFIFF; ?>" value="<?php echo (int) $dct_m; ?>" aria-label="Minute" autocomplete="off" class="mit-js">
				</div>
				<p class="abpfiff__achse" aria-hidden="true"><?php foreach ( array( 15, 30, 45, 60, 75, 90 ) as $dct_x ) : ?><span style="--x:<?php echo (int) $dct_x; ?>"><?php echo 45 === $dct_x ? 'Halbzeit' : (int) $dct_x; ?></span><?php endforeach; ?></p>
				<p class="abpfiff__knopf"><button type="button" class="mit-js" data-bild>Als Bild teilen</button></p>
			</section>
		</div>
		<div class="abpfiff__rest">
			<section class="abpfiff__spiele" aria-labelledby="a-spiele">
				<h2 class="ueberschrift" id="a-spiele" data-weg><?php echo esc_html( dct_abpfiff_weg( $dct_weg ) ); ?></h2>
				<ol>
					<?php foreach ( array_reverse( $dct_spiele ) as $dct_s ) : ?>
					<li<?php echo $dct_s['mehr'] ? ' class="' . ( $dct_s['mehr'] < 0 ? 'ist-weg' : 'ist-mehr' ) . '"' : ''; ?>><b><?php echo (int) $dct_s['da'][0] . ':' . (int) $dct_s['da'][1]; ?></b><p><?php echo esc_html( dct_gegen( $dct_s ) ); ?><small><?php echo esc_html( 'Am Ende ' . $dct_s['ende'][0] . ':' . $dct_s['ende'][1] . ', ' . wp_date( 'j. F', $dct_s['zeit'] ) ); ?></small></p><i><?php echo esc_html( dct_abpfiff_mehr( $dct_s['mehr'] ) ); ?></i></li>
					<?php endforeach; ?>
				</ol>
			</section>
			<section class="abpfiff__tabelle" aria-labelledby="a-tabelle">
				<h2 class="ueberschrift" id="a-tabelle">Die Tabelle <span data-nach><?php echo esc_html( "nach $dct_m Minuten" ); ?></span></h2>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col"><abbr title="Platz" aria-hidden="true">Pl.</abbr><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col">Tore</th><th scope="col"><abbr title="Punkte" aria-hidden="true">Pkt.</abbr><span class="screen-reader-text">Punkte</span></th><th scope="col">Am Ende</th></tr></thead><tbody>
					<?php foreach ( $dct_tab as $dct_i => $dct_t ) : ?>
					<tr data-id="<?php echo (int) $dct_t['id']; ?>" data-ende="<?php echo (int) $dct_ende[ $dct_t['id'] ] + 1; ?>"<?php echo DCT_VEREIN === $dct_t['id'] ? ' class="ist-wir"' : ''; ?>><td><?php echo (int) $dct_i + 1; ?></td><th scope="row"><?php echo esc_html( $dct_t['name'] ); ?></th><td><?php echo (int) $dct_t['tore'] . ':' . (int) $dct_t['gegen']; ?></td><td><b><?php echo (int) $dct_t['punkte']; ?></b></td><td><?php echo (int) $dct_ende[ $dct_t['id'] ] + 1; ?>.</td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			</section>
		</div>
		<section class="viertel" aria-labelledby="a-viertel">
			<div>
				<h2 class="ueberschrift" id="a-viertel"><?php echo esc_html( $dct_spaet . ' von ' . $dct_v['gegen'] . ' Gegentoren ' . ( 1 === $dct_spaet ? 'fiel' : 'fielen' ) . ' ab der 76. Minute' ); ?></h2>
				<p><?php echo esc_html( $dct_v['meiste'] ? 'So viele wie bei keinem anderen Verein der Liga, der nächste kommt auf ' . $dct_v['zweite'] . '.' : 'Tore in der Nachspielzeit zählen zur letzten Viertelstunde.' ); ?></p>
			</div>
			<div class="viertel__bild">
				<p class="unterzeile">Jeder Strich ist ein Tor: oben Gladbach, unten der Gegner</p>
				<ol style="--oben:<?php echo (int) max( 1, ...array_column( $dct_v['viertel'], 0 ) ); ?>;--unten:<?php echo (int) max( 1, ...array_column( $dct_v['viertel'], 1 ) ); ?>">
					<?php foreach ( $dct_v['viertel'] as $dct_i => $dct_t ) : ?>
					<li style="--t:<?php echo (int) $dct_t[0]; ?>;--g:<?php echo (int) $dct_t[1]; ?>"><i class="ist-wir"></i><b aria-hidden="true"><?php echo (int) ( $dct_i * 15 + 1 ) . '–' . (int) ( $dct_i * 15 + 15 ); ?></b><i></i><span class="screen-reader-text"><?php echo esc_html( 'Minute ' . ( $dct_i * 15 + 1 ) . ' bis ' . ( $dct_i * 15 + 15 ) . ': ' . dct_menge( $dct_t[0], 'Tor', 'Tore' ) . ', ' . dct_menge( $dct_t[1], 'Gegentor', 'Gegentore' ) ); ?></span></li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
		<div class="abpfiff__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content pokale__text"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Tore in der Nachspielzeit der ersten Hälfte zählen zur 45. Minute, die der zweiten erst zum Abpfiff. <?php echo $dct_l['luecken'] ? esc_html( 'In ' . dct_menge( $dct_l['luecken'], 'Spiel', 'Spielen' ) . ' fehlt die Minute eines Tores, es zählt dort zur Pause oder zum Abpfiff. ' ) : ''; ?><?php echo dct_saison_stand( dct_saison() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>. Lizenz: <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>.</p>
		</div>
		<?php else : ?>
		<div class="titelkopf titelkopf--gruen"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz"><?php echo dct_saison() ? 'Die neue Saison hat noch nicht begonnen. Nach dem ersten Spieltag kannst du hier wieder die Uhr stellen.' : 'Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.'; ?></p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
