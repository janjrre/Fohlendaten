<?php
/**
 * Seite „Gladbacher bei WM und EM“: wer als Gladbacher mitfuhr, für welches Land und wer den Titel holte.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_turniere();
$dct_wer  = dct_turniere_wer();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="turnier">
		<?php
		if ( $dct_wer ) :
			$dct_land = dct_turniere_laender();
			$dct_oft  = array_filter( $dct_wer, fn( $x ) => count( $x ) > 2 );
			$dct_auch = dct_turniere_auch();
			$dct_viel = max( array_map( fn( $t ) => count( $t['leute'] ), $dct_alle ) );
			$dct_wo   = array_values( array_filter( $dct_alle, fn( $t ) => count( $t['leute'] ) === $dct_viel ) );
			$dct_gold = array_sum( array_map( 'dct_turnier_gold', $dct_alle ) );
			$dct_name = fn( $id ) => dct_gladbacher_link( dct_gladbacher()[ $id ] );
			?>
		<header class="turnier__kopf">
			<div>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( count( $dct_wer ) . ' Spieler fuhren als Gladbacher zu einer Welt- oder Europameisterschaft. ' . dct_mal( $dct_gold, true ) . ' kam einer mit dem Titel zurück. Die meisten auf einmal waren es ' . dct_aufzaehlung( array_map( fn( $t ) => 'bei der ' . $t['art'] . "\u{a0}" . $t['jahr'], $dct_wo ) ) . ': ' . dct_zahlwort( $dct_viel ) . '.' ); ?></p>
			</div>
			<?php echo dct_turniere_bild_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</header>
		<section class="turnier__alle" aria-labelledby="w-alle">
			<h2 class="ueberschrift" id="w-alle">Turnier für Turnier</h2>
			<p class="unterzeile">Gezählt wird, wer damals für Gladbach spielte, auch auf Leihbasis. Wer gerade an einen anderen Verein verliehen war, fehlt.</p>
			<?php echo dct_turniere_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<div class="turnier__mitte">
			<section class="turnier__laender" aria-labelledby="w-land">
				<h2 class="ueberschrift" id="w-land"><?php echo esc_html( 'Für ' . dct_zahlwort( count( $dct_land ) ) . ' Länder' ); ?></h2>
				<ol style="--hoch:<?php echo (int) count( reset( $dct_land ) ); ?>">
				<?php
				foreach ( $dct_land as $dct_l => $dct_ids ) :
					if ( count( $dct_ids ) < 2 ) {
						continue;
					}
					?>
					<li style="--n:<?php echo count( $dct_ids ); ?>"><b><?php echo count( $dct_ids ); ?></b> <div><h3><?php echo esc_html( $dct_l ); ?></h3><i aria-hidden="true"></i><p><?php echo count( $dct_ids ) < 8 ? dct_aufzaehlung( array_map( $dct_name, $dct_ids ) ) : 'Der erste war ' . $dct_name( $dct_ids[0] ) . ', der bisher letzte ' . $dct_name( end( $dct_ids ) ) . '.'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></div></li>
				<?php endforeach; ?>
					<li style="--n:1"><b>1</b> <div><h3>Je ein Spieler</h3><i aria-hidden="true"></i><ul>
						<?php foreach ( array_filter( $dct_land, fn( $x ) => 1 === count( $x ) ) as $dct_l => $dct_ids ) : ?>
						<li><?php echo esc_html( $dct_l ) . ': ' . $dct_name( $dct_ids[0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li>
						<?php endforeach; ?>
					</ul></div></li>
				</ol>
			</section>
			<section class="turnier__oft" aria-labelledby="w-oft">
				<h2 class="ueberschrift" id="w-oft">Immer wieder dabei</h2>
				<ol>
				<?php foreach ( $dct_oft as $dct_id => $dct_x ) : ?>
					<li><b><?php echo count( $dct_x ); ?></b> <div><h3><?php echo $dct_name( $dct_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( dct_aufzaehlung( $dct_x ) ); ?></p></div></li>
				<?php endforeach; ?>
					<li><b>2</b> <div><h3>Zweimal dabei</h3><p><?php echo dct_aufzaehlung( array_map( $dct_name, array_keys( array_filter( $dct_wer, fn( $x ) => 2 === count( $x ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></div></li>
				</ol>
			</section>
		</div>
			<?php if ( $dct_auch ) : ?>
		<section class="turnier__auch" aria-labelledby="w-auch">
			<h2 class="ueberschrift" id="w-auch">Den Titel gab es woanders</h2>
			<p class="unterzeile">Diese Gladbacher wurden Weltmeister oder Europameister, bevor sie kamen oder nachdem sie gegangen waren.</p>
			<ul>
				<?php foreach ( $dct_auch as $dct_x ) : ?>
				<li><p><b><?php echo esc_html( $dct_x[0] . "\u{a0}" . $dct_x[1] ); ?></b> <?php echo $dct_name( $dct_x[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <small><?php echo esc_html( $dct_x[3] ); ?></small></p></li>
				<?php endforeach; ?>
			</ul>
		</section>
			<?php endif; ?>
		<section class="turnier__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein"><?php echo wp_kses_post( 'Jeder Spieler im Kader zählt, auch wenn er nicht eingesetzt wurde. Kader und Vereine: <a href="https://en.wikipedia.org/wiki/Lists_of_FIFA_World_Cup_squads">Wikipedia</a>. Olympische Spiele, Afrika-Cup und andere Turniere sind nicht dabei.' ) . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Liste ist gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
