<?php
/**
 * Seite „Das hatten wir schon mal“: zwei Spielzeiten nebeneinander, Spiel für Spiel. Darunter die Zahlen, die ähnlichsten Spielzeiten und fünf Paare.
 * Ohne JavaScript stehen die laufende Saison und ihre ähnlichste da.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_zwilling_alle();
list( $dct_ja, $dct_jb, $dct_n ) = dct_zwilling_start();
$dct_a    = $dct_alle[ $dct_ja ];
$dct_b    = $dct_alle[ $dct_jb ];
$dct_lang = max( count( $dct_a['r'] ), count( $dct_b['r'] ) );
$dct_hoch = dct_zwilling_hoch( $dct_a, $dct_b );
$dct_lage = dct_zwilling_lage( $dct_a, $dct_b );
$dct_nah  = dct_zwilling_nah( $dct_ja );
$dct_zahl = array( dct_zwilling_zahlen( $dct_a, $dct_n ), dct_zwilling_zahlen( $dct_b, $dct_n ) );
$dct_voll = dct_zwilling_voll( ...$dct_zahl );
$dct_dazu = array( dct_zwilling_dazu( $dct_a ), dct_zwilling_dazu( $dct_b ) );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="zwilling" data-zwilling>
		<div class="zwilling__kopf">
			<script type="application/json"><?php echo wp_json_encode( dct_zwilling_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Zwei Gladbacher Saisons nebeneinander, Spiel für Spiel. Und darunter steht, welche sich am ähnlichsten waren.</p>
			</header>
			<section class="zwilling__buehne" aria-labelledby="w-vorn">
				<div class="zwilling__stand">
					<?php foreach ( array( 'a' => $dct_a, 'b' => $dct_b ) as $dct_k => $dct_z ) : ?>
					<div class="zwilling__seite ist-<?php echo esc_attr( $dct_k ); ?>">
						<p class="zwilling__saison"><label class="screen-reader-text" for="z-<?php echo esc_attr( $dct_k ); ?>"><?php echo 'a' === $dct_k ? 'Erste Saison' : 'Zweite Saison'; ?></label>
							<select id="z-<?php echo esc_attr( $dct_k ); ?>" autocomplete="off" disabled>
							<?php foreach ( array_reverse( $dct_alle, true ) as $dct_j => $dct_s ) : ?>
								<option value="<?php echo (int) $dct_j; ?>"<?php selected( $dct_j, $dct_z['j'] ); ?>><?php echo esc_html( $dct_s['t'] ); ?></option>
							<?php endforeach; ?>
							</select></p>
						<p class="zwilling__zahl"><b data-punkte><?php echo (int) $dct_z['r'][ $dct_n - 1 ]; ?></b><span class="screen-reader-text"> Punkte</span></p>
						<p class="zwilling__platz" data-platz><?php echo esc_html( "Platz\u{a0}" . $dct_z['p'][ $dct_n - 1 ] . ( 2 === $dct_z['l'] ? ', 2. Liga' : '' ) ); ?></p>
					</div>
					<?php endforeach; ?>
				</div>
				<h2 id="w-vorn"><?php echo esc_html( dct_zwilling_titel( $dct_a, $dct_b, $dct_n ) ); ?></h2>
				<div class="zwilling__bild" style="--n:<?php echo (int) $dct_lang; ?>;--m:<?php echo (int) min( count( $dct_a['r'] ), count( $dct_b['r'] ) ); ?>;--x:<?php echo (int) $dct_n; ?>">
					<p class="zwilling__einheit">Punkte nach jedem Spiel, drei pro Sieg</p>
					<div class="zwilling__flaeche">
						<div class="zwilling__feld">
							<div class="zwilling__hilfe" aria-hidden="true"><?php for ( $dct_y = 20; $dct_y <= $dct_hoch; $dct_y += 20 ) : ?><span style="bottom:<?php echo esc_attr( round( $dct_y / $dct_hoch * 100, 2 ) ); ?>%"><?php echo (int) $dct_y; ?></span><?php endfor; ?></div>
							<?php echo dct_zwilling_svg( $dct_a, $dct_b ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
							<span class="zwilling__ende ist-a" aria-hidden="true" style="--w:<?php echo count( $dct_a['r'] ); ?>;bottom:<?php echo esc_attr( $dct_lage[0] ); ?>%"><?php echo (int) end( $dct_a['r'] ); ?></span>
							<span class="zwilling__ende ist-b" aria-hidden="true" style="--w:<?php echo count( $dct_b['r'] ); ?>;bottom:<?php echo esc_attr( $dct_lage[1] ); ?>%"><?php echo (int) end( $dct_b['r'] ); ?></span>
						</div>
						<div class="zwilling__reihen"><?php foreach ( array( 'a' => $dct_a, 'b' => $dct_b ) as $dct_k => $dct_z ) : ?><p class="zwilling__name ist-<?php echo esc_attr( $dct_k ); ?>" aria-hidden="true" data-t="<?php echo esc_attr( $dct_k ); ?>"><?php echo esc_html( $dct_z['t'] ); ?></p><?php echo dct_zwilling_streifen( $dct_z, $dct_lang ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><?php endforeach; ?></div>
					</div>
					<input class="mit-js" type="range" min="1" max="<?php echo (int) $dct_n; ?>" value="<?php echo (int) $dct_n; ?>" aria-label="Nach wie vielen Spielen">
					<p class="zwilling__farben"><span class="ist-s">Sieg</span> <span class="ist-u">Remis</span> <span class="ist-n">Niederlage</span></p>
				</div>
				<ul class="zwilling__spiele">
					<?php foreach ( array( 'a' => $dct_a, 'b' => $dct_b ) as $dct_k => $dct_z ) : ?>
					<li class="ist-<?php echo esc_attr( $dct_k ); ?>"><?php echo dct_zwilling_spiel( $dct_z, $dct_n ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li>
					<?php endforeach; ?>
				</ul>
				<p class="zwilling__teilen mit-js"><button type="button" data-schritt="-1" aria-label="Ein Spiel zurück"></button> <button type="button" data-schritt="1" aria-label="Ein Spiel weiter"></button> <button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
				<p class="zwilling__status" role="status"></p>
			</section>
		</div>
		<section class="zwilling__zahlen" aria-labelledby="w-zahlen">
			<h2 class="ueberschrift" id="w-zahlen"><?php echo esc_html( dct_wostand_nach( $dct_n ) ); ?></h2>
			<table>
				<thead><tr><th scope="col" data-t="a"><?php echo esc_html( $dct_a['t'] ); ?></th><td></td><th scope="col" data-t="b"><?php echo esc_html( $dct_b['t'] ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( dct_zwilling_zeilen() as $dct_k => list( $dct_name, $dct_mass ) ) : ?>
					<tr data-zeile="<?php echo esc_attr( $dct_k ); ?>"><td style="--v:<?php echo esc_attr( round( $dct_zahl[0][ $dct_k ] / $dct_voll[ $dct_mass ], 3 ) ); ?>"><b><?php echo (int) $dct_zahl[0][ $dct_k ]; ?></b></td><th scope="row"><?php echo esc_html( $dct_name ); ?></th><td style="--v:<?php echo esc_attr( round( $dct_zahl[1][ $dct_k ] / $dct_voll[ $dct_mass ], 3 ) ); ?>"><b><?php echo (int) $dct_zahl[1][ $dct_k ]; ?></b></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<table class="zwilling__dazu">
				<caption>Die ganze Saison</caption>
				<thead><tr><th scope="col" data-t="a"><?php echo esc_html( $dct_a['t'] ); ?></th><td></td><th scope="col" data-t="b"><?php echo esc_html( $dct_b['t'] ); ?></th></tr></thead>
				<tbody>
					<tr data-dazu="ende"><td><?php echo esc_html( dct_zwilling_ende( $dct_a ) ); ?></td><th scope="row">Am Ende</th><td><?php echo esc_html( dct_zwilling_ende( $dct_b ) ); ?></td></tr>
					<?php foreach ( array( 'Trainer', 'Die meisten Tore', 'Zuschauer im Schnitt' ) as $dct_i => $dct_name ) : ?>
					<tr data-dazu="<?php echo (int) $dct_i; ?>"><td><?php echo esc_html( $dct_dazu[0][ $dct_i ] ? $dct_dazu[0][ $dct_i ] : '–' ); ?></td><th scope="row"><?php echo esc_html( $dct_name ); ?></th><td><?php echo esc_html( $dct_dazu[1][ $dct_i ] ? $dct_dazu[1][ $dct_i ] : '–' ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="zwilling__wege"><?php foreach ( array( 'a' => $dct_a, 'b' => $dct_b ) as $dct_k => $dct_z ) : ?><a data-zeit="<?php echo esc_attr( $dct_k ); ?>" href="<?php echo esc_url( $dct_z['platz'] ? dct_spielzeit_url( $dct_z['j'] ) : dct_seite_url( 'saison' ) ); ?>"><?php echo esc_html( 'Zur Saison ' . $dct_z['t'] ); ?></a> <?php endforeach; ?></p>
		</section>
		<section class="zwilling__nah" aria-labelledby="w-nah">
			<h2 class="ueberschrift" id="w-nah"><?php echo esc_html( 'Diese Saisons ähneln ' . $dct_a['t'] . ' am meisten' ); ?></h2>
			<p class="zwilling__fazit"><?php echo esc_html( dct_zwilling_fazit( $dct_a, $dct_nah ) ); ?></p>
			<ol>
				<?php foreach ( $dct_nah as $dct_j => $dct_weit ) : ?>
				<li><?php echo dct_zwilling_svg( $dct_a, $dct_alle[ $dct_j ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><p><b><?php echo esc_html( $dct_alle[ $dct_j ]['t'] ); ?></b> <span><?php echo esc_html( dct_zwilling_ende( $dct_alle[ $dct_j ] ) ); ?></span> <small><?php echo esc_html( 'Im Schnitt ' . dct_zwilling_schnitt( $dct_weit ) . ' Punkte auseinander' ); ?></small></p><button type="button" class="mit-js" data-zeig="<?php echo esc_attr( $dct_ja . ' ' . $dct_j ); ?>">Vergleichen<span class="screen-reader-text"><?php echo esc_html( ' mit ' . $dct_alle[ $dct_j ]['t'] ); ?></span></button></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="zwilling__paare" aria-labelledby="w-paare">
			<h2 class="ueberschrift" id="w-paare">Fünf Paare</h2>
			<?php
			foreach ( dct_zwilling_paare() as list( $dct_x, $dct_y, $dct_m, $dct_t, $dct_absaetze, $dct_foto, $dct_ab ) ) :
				$dct_war  = array();
				$dct_foto = $dct_foto && isset( dct_lager()[ $dct_foto ] ) ? $dct_foto : '';
				$dct_zx   = $dct_alle[ $dct_x ];
				$dct_zy   = $dct_alle[ $dct_y ];
				?>
			<article class="zwilling__paar<?php echo $dct_foto ? ' hat-foto' : ''; ?>" aria-labelledby="w-<?php echo (int) $dct_x; ?>">
				<div class="zwilling__text">
					<p class="zwilling__jahre"><span class="ist-a"><?php echo esc_html( $dct_zx['t'] ); ?></span> und <span class="ist-b"><?php echo esc_html( $dct_zy['t'] ); ?></span></p>
					<h3 id="w-<?php echo (int) $dct_x; ?>"><?php echo esc_html( $dct_t ); ?></h3>
					<?php foreach ( $dct_absaetze as $dct_p ) : ?>
					<p><?php echo dct_namen_absatz( esc_html( $dct_p ), $dct_war, array() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></p>
					<?php endforeach; ?>
					<p class="mit-js"><button type="button" data-zeig="<?php echo esc_attr( $dct_x . ' ' . $dct_y . ' ' . $dct_m ); ?>">Oben vergleichen<span class="screen-reader-text"><?php echo esc_html( ': ' . $dct_zx['t'] . ' und ' . $dct_zy['t'] ); ?></span></button></p>
				</div>
				<div class="zwilling__mini" role="img" aria-label="<?php echo esc_attr( $dct_zx['t'] . ': ' . end( $dct_zx['r'] ) . ' Punkte am Ende. ' . $dct_zy['t'] . ': ' . end( $dct_zy['r'] ) . ' Punkte.' ); ?>" style="--n:<?php echo (int) max( count( $dct_zx['r'] ), count( $dct_zy['r'] ) ); ?>"><?php echo dct_zwilling_svg( $dct_zx, $dct_zy ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><?php foreach ( dct_zwilling_lage( $dct_zx, $dct_zy ) as $dct_i => $dct_v ) : ?><span class="ist-<?php echo $dct_i ? 'b' : 'a'; ?>" style="bottom:<?php echo esc_attr( $dct_v ); ?>%"><?php echo (int) end( $dct_alle[ $dct_i ? $dct_y : $dct_x ]['r'] ); ?></span><?php endforeach; ?></div>
				<?php if ( $dct_foto ) : ?>
				<figure><?php echo dct_foto_html( $dct_foto, 'halb', $dct_ab ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
				<?php endif; ?>
			</article>
			<?php endforeach; ?>
		</section>
		<section class="zwilling__quelle" aria-labelledby="w-quelle">
			<h2 class="ueberschrift" id="w-quelle">So haben wir verglichen</h2>
			<p>Nach jedem Spiel zählen wir, wie viele Punkte die beiden Saisons trennen, und nehmen davon den Durchschnitt. Je kleiner er ist, desto ähnlicher waren sie. Von der laufenden Saison zählen die Spiele bis heute. Ein Sieg bringt überall drei Punkte, auch vor 1995, als es nur zwei gab. Abzüge vom grünen Tisch bleiben außen vor.</p>
			<p>Die Bundesliga vergleichen wir nur mit der Bundesliga und die drei Jahre in der zweiten Liga nur miteinander. Die Plätze sind die von damals, nach der Punktregel von damals.</p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</section>
	</main>
	<?php
endwhile;
get_footer();
