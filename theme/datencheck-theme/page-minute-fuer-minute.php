<?php
/**
 * Seite „Minute für Minute“: Wann Gladbachs Tore fielen. Der Regler wählt eine Minute, darunter stehen alle Tore dazu.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_tore   = dct_minuten_tore();
$dct_warten = dct_minuten_warten( 6 );
$dct_m      = $dct_warten[0];
$dct_daten  = dct_minuten_daten();
$dct_um     = dct_minuten_umfang();
$dct_v      = dct_minuten_viertel();
$dct_zahl   = fn( $n ) => number_format( $n, 0, ',', '.' );
$dct_zeigen = 12;
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="torzeit">
		<?php if ( $dct_um[1] > 2000 ) : ?>
		<div class="torzeit__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( $dct_zahl( $dct_um[1] ) . ' Ligatore von Borussia Mönchengladbach seit 1965, sortiert nach der Spielminute. Jedes Kästchen ist ein Tor. Stell die Uhr und schau, wer getroffen hat.' ); ?></p>
			</header>
			<section class="torzeit__feld" aria-labelledby="m-satz" style="--i:<?php echo (int) $dct_m - 1; ?>">
				<div class="torzeit__anzeige">
					<p class="torzeit__uhr"><button type="button" data-schritt="-1" aria-label="Eine Minute früher" hidden>−</button><b data-minute><?php echo (int) $dct_m; ?>.</b><button type="button" data-schritt="1" aria-label="Eine Minute später" hidden>+</button> <span>Minute</span></p>
					<h2 id="m-satz" data-satz><?php echo esc_html( dct_minuten_satz( $dct_m ) ); ?></h2>
					<p data-wer><?php echo esc_html( dct_minuten_name( $dct_tore[ $dct_m ][0] ) . ' ' . dct_minuten_spiel( $dct_tore[ $dct_m ][0] ) ); ?></p>
				</div>
				<div class="torzeit__bild">
					<div class="torzeit__saeulen" aria-hidden="true">
					<?php
					foreach ( $dct_tore as $dct_i => $dct_l ) {
						$dct_neu = count( array_filter( $dct_l, fn( $t ) => $t['saison'] >= DCT_MINUTEN_AB ) );
						echo '<i' . ( $dct_i === $dct_m ? ' class="ist-da"' : '' ) . ' style="--a:' . (int) ( count( $dct_l ) - $dct_neu ) . ';--b:' . (int) $dct_neu . '"></i>';
					}
					?>
					</div>
					<i class="torzeit__zeiger" aria-hidden="true"></i>
					<input type="range" min="1" max="90" value="<?php echo (int) $dct_m; ?>" aria-label="Spielminute" autocomplete="off" hidden>
				</div>
				<p class="torzeit__achse" aria-hidden="true"><?php foreach ( array( 1, 15, 30, 45, 60, 75, 90 ) as $dct_x ) : ?><span style="--x:<?php echo (int) $dct_x; ?>"<?php echo in_array( $dct_x, array( 15, 30, 60, 75 ), true ) ? ' class="ist-zwischen"' : ''; ?>><?php echo 45 === $dct_x ? 'Pause' : ( 90 === $dct_x ? '90.+' : (int) $dct_x . '.' ); ?></span><?php endforeach; ?></p>
				<ul class="torzeit__legende"><li class="ist-alt">1965 bis 1999</li><li class="ist-neu">Seit 2009</li><li class="ist-luecke">Von 1999 bis 2009 fehlen die Minuten</li></ul>
				<p class="torzeit__knopf"><button type="button" data-bild hidden>Als Bild teilen</button></p>
			</section>
		</div>
		<section class="torzeit__liste" aria-labelledby="m-liste">
			<h2 class="ueberschrift" id="m-liste" data-titel><?php echo esc_html( 'Alle Tore in der ' . $dct_m . '. Minute' ); ?></h2>
			<p class="unterzeile">Die Zahl vorn ist das Endergebnis, Gladbachs Tore zuerst</p>
			<ol>
				<?php
				foreach ( array_slice( $dct_tore[ $dct_m ], 0, $dct_zeigen ) as $dct_t ) {
					echo dct_minuten_zeile( $dct_t, $dct_daten ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
				}
				?>
			</ol>
			<p class="torzeit__mehr"><button type="button" class="pfeil" data-mehr="<?php echo (int) $dct_zeigen; ?>" hidden><?php echo esc_html( 'Alle ' . count( $dct_tore[ $dct_m ] ) . ' zeigen' ); ?></button></p>
		</section>
		<section class="torzeit__warten" aria-labelledby="m-warten">
			<h2 class="ueberschrift" id="m-warten">Auf diese Minuten wartet Gladbach am längsten</h2>
			<p class="unterzeile">Jeder Balken reicht vom letzten Tor in dieser Minute bis heute</p>
			<ol>
				<?php
				$dct_heute = time();
				$dct_weit  = $dct_heute - dct_minuten_zeit( $dct_tore[ $dct_m ][0]['tag'] );
				foreach ( $dct_warten as $dct_i ) :
					$dct_t = $dct_tore[ $dct_i ][0];
					?>
				<li style="--w:<?php echo esc_attr( round( ( $dct_heute - dct_minuten_zeit( $dct_t['tag'] ) ) / $dct_weit * 100, 1 ) ); ?>%"><b><?php echo (int) $dct_i; ?>.<span class="screen-reader-text"> Minute</span></b><p><?php echo esc_html( dct_minuten_name( $dct_t ) ); ?> <small><?php echo esc_html( dct_minuten_spiel( $dct_t ) ); ?></small></p><i aria-hidden="true"></i></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="torzeit__viertel" aria-labelledby="m-viertel">
			<div>
				<h2 class="ueberschrift" id="m-viertel"><?php echo esc_html( $dct_v[5][1] > $dct_v[5][0] ? 'In der Schlussphase liegt der Gegner vorn' : 'Am Ende fallen die meisten Tore' ); ?></h2>
				<p><?php echo esc_html( 'Seit 2009 schoss Gladbach in der ersten Halbzeit ' . array_sum( array_column( array_slice( $dct_v, 0, 3 ), 0 ) ) . ' Tore und kassierte ' . array_sum( array_column( array_slice( $dct_v, 0, 3 ), 1 ) ) . '. Ab der 76. Minute steht es ' . $dct_v[5][0] . ' zu ' . $dct_v[5][1] . '.' ); ?></p>
				<ul class="torzeit__legende"><li class="ist-wir">Tore für Gladbach</li><li class="ist-die">Gegentore</li></ul>
			</div>
			<ol style="--hoch:<?php echo (int) max( array_map( 'max', $dct_v ) ); ?>">
				<?php foreach ( $dct_v as $dct_i => $dct_t ) : ?>
				<li><b><?php echo (int) ( $dct_i * 15 + 1 ) . '–' . (int) ( $dct_i * 15 + 15 ); ?><span class="screen-reader-text">. Minute:</span></b><i class="ist-wir" style="--n:<?php echo (int) $dct_t[0]; ?>"><?php echo (int) $dct_t[0]; ?><span class="screen-reader-text"> Tore,</span></i><i style="--n:<?php echo (int) $dct_t[1]; ?>"><?php echo (int) $dct_t[1]; ?><span class="screen-reader-text"> Gegentore</span></i></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="torzeit__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content"><?php the_content(); ?></div><?php endif; ?>
			<details>
				<summary>Alle 90 Minuten als Tabelle</summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Minute</th><th scope="col">Tore</th><th scope="col">Zuletzt</th></tr></thead><tbody>
					<?php foreach ( $dct_tore as $dct_i => $dct_l ) : ?>
					<tr><th scope="row"><?php echo (int) $dct_i; ?>.</th><td><?php echo count( $dct_l ); ?></td><td><?php echo esc_html( dct_minuten_name( $dct_l[0] ) . ' ' . dct_minuten_spiel( $dct_l[0] ) ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			</details>
			<p class="klein"><?php echo esc_html( 'Bundesliga und zweite Liga seit 1965. Gladbach schoss dort ' . $dct_zahl( $dct_um[0] ) . ' Tore, bei ' . $dct_zahl( $dct_um[1] ) . ' kennen wir die Minute. Von 1999 bis 2009 fehlt sie in unserer Quelle. Nachspielzeit zählt zur 45. und zur 90. Minute. Andere Quellen zählen manche Tore eine Minute früher oder später.' ); ?></p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<script type="application/json" id="m-daten"><?php echo wp_json_encode( array_diff_key( $dct_daten, array( 'kurz' => 0 ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
