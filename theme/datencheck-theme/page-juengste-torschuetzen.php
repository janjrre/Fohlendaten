<?php
/**
 * Seite „Die jüngsten Torschützen“: wie alt Gladbachs Torschützen und Kader seit 1965 waren.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_da = count( dct_fohlen() ) > 20;
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="fohlen">
		<?php
		if ( $dct_da ) :
			$dct_n    = array_sum( array_map( fn( $s ) => count( $s['tore'] ), dct_fohlen() ) );
			$dct_jung = dct_fohlen_rang( 10 );
			$dct_alt  = dct_fohlen_rang( 10, true );
			$dct_kind = reset( $dct_jung );
			$dct_opa  = reset( $dct_alt );
			$dct_sz   = dct_fohlen_saisons();
			$dct_viel = array_search( max( $dct_sz ), $dct_sz, true );
			$dct_teen = array_filter( array_map( fn( $s ) => $s['jung'], dct_fohlen() ) );
			arsort( $dct_teen );
			// Wer gleich viele hat wie der Achte, steht auch da.
			$dct_teen = array_filter( $dct_teen, fn( $n ) => $n >= max( 2, array_values( $dct_teen )[7] ?? 1 ) );
			$dct_kurz = fn( $id ) => dct_gladbacher_link( dct_gladbacher()[ $id ] );
			?>
		<div class="fohlen__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( $dct_kind[0]['n'] . ' war ' . dct_fohlen_alter( $dct_kind[0]['g'], $dct_kind[1][1] ) . ' alt, als er für Gladbach traf. So jung war seit 1965 kein anderer Torschütze. Der älteste war ' . $dct_opa[0]['n'] . ' mit ' . $dct_opa[1][0] . '.' ); ?></p>
			</header>
			<?php echo dct_fohlen_bild_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<div class="fohlen__listen">
			<section aria-labelledby="f-jung">
				<h2 class="ueberschrift" id="f-jung">Die jüngsten Torschützen</h2>
				<ol>
				<?php
				foreach ( $dct_jung as $dct_x ) {
					echo dct_fohlen_zeile( $dct_x[0], $dct_x[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
				}
				?>
				</ol>
			</section>
			<section aria-labelledby="f-alt">
				<h2 class="ueberschrift" id="f-alt">Die ältesten Torschützen</h2>
				<ol>
				<?php
				foreach ( $dct_alt as $dct_x ) {
					echo dct_fohlen_zeile( $dct_x[0], $dct_x[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
				}
				?>
				</ol>
			</section>
		</div>
		<section class="fohlen__alter-wand" aria-labelledby="f-jahre">
			<h2 class="ueberschrift" id="f-jahre">Wer in deinem Alter am meisten traf</h2>
			<p class="unterzeile">Der Balken zählt alle Gladbacher Tore von Spielern in diesem Alter. Daneben steht, wer davon die meisten schoss.</p>
			<?php echo dct_fohlen_jahre_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="fohlen__teens" aria-labelledby="f-teens">
			<h2 class="ueberschrift" id="f-teens"><?php echo esc_html( dct_zeit_name( $dct_viel ) . ' schossen Teenager ' . dct_zahlwort( $dct_sz[ $dct_viel ][0] ) . ' Tore' ); ?></h2>
			<p>
			<?php
			$dct_teile = array();
			foreach ( $dct_sz[ $dct_viel ][1] as $dct_id => $dct_k ) {
				$dct_teile[] = $dct_kurz( $dct_id ) . ' ' . dct_zahlwort( $dct_k );
			}
			echo dct_aufzaehlung( $dct_teile ) . '. ' . esc_html( 'So viele waren es seit 1965 in keiner anderen Saison.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Namen und Adressen in der Funktion escaped
			?>
			</p>
			<h3>Die meisten Tore vor dem 20. Geburtstag</h3>
			<ol>
				<?php foreach ( $dct_teen as $dct_id => $dct_k ) : ?>
				<li><b><?php echo (int) $dct_k; ?></b> <?php echo $dct_kurz( $dct_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php $dct_kader = dct_fohlen_kader_html(); ?>
			<?php if ( $dct_kader ) : ?>
		<section class="fohlen__schnitt<?php echo str_contains( $dct_kader, '<figure' ) ? ' mit-foto' : ''; ?>" aria-labelledby="f-kader">
			<h2 class="ueberschrift" id="f-kader">So alt war der ganze Kader</h2>
				<?php echo $dct_kader; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
			<?php endif; ?>
		<section class="fohlen__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein"><?php echo esc_html( number_format( $dct_n, 0, ',', '.' ) . ' Tore in Bundesliga, zweiter Liga, Relegation, DFB-Pokal und Europapokal seit 1965, ohne Eigentore. Das Alter gilt am Tag des Spiels. Beim Kader ist es das Alter am 1. August, gezählt sind alle, die irgendwann ein Pflichtspiel für Gladbach machten. Geburtstage: Wikidata (CC0) und Wikipedia.' ) . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
