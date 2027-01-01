<?php
/**
 * Seite „Tore des Monats“: der Kalender seit 1971, die Tore des Jahres, alle Tore von Gladbach nach Jahrzehnten, wie sie fielen, und die gegen Gladbach.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_tore = dct_monatstore();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="monatstor">
		<?php
		if ( count( $dct_tore ) > 9 ) :
			$dct_roh   = dct_monatstor_daten();
			$dct_best  = array_values( array_filter( $dct_tore, fn( $t ) => $t['jahr'] ) );
			$dct_gegen = dct_monatstore_gegen();
			$dct_73    = count( array_filter( $dct_tore, fn( $t ) => 1973 === (int) $t['monat'] ) );
			$dct_wahl  = count( array_filter( dct_monatstor_felder()[1973], fn( $x ) => 'leer' !== $x ) );
			$dct_ende  = end( $dct_tore );
			$dct_arten = dct_monatstor_arten();
			$dct_rang  = dct_monatstor_vereine();
			list( $dct_land, $dct_rest ) = dct_monatstor_anderswo();
			?>
		<header class="monatstor__kopf">
			<div class="monatstor__titel">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Seit März 1971 wählen die Zuschauer der Sportschau das schönste Tor des Monats. ' . dct_mal( count( $dct_tore ), true ) . ' schoss es ein Gladbacher.' ); ?></p>
			</div>
			<?php echo dct_monatstor_kalender(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen und feste Klassen ?>
			<ul class="monatstor__legende"><li><i class="ist-wir"></i><?php echo (int) ( count( $dct_tore ) ); ?> von Gladbach</li><li><i class="ist-jahr"></i>davon <?php echo (int) count( $dct_best ); ?> Tore des Jahres</li><li><i class="ist-gegen"></i><?php echo (int) count( $dct_gegen ); ?> gegen Gladbach</li><li><i></i>alle anderen</li></ul>
			<p class="monatstor__satz"><?php echo esc_html( '1973 wurde ' . dct_mal( $dct_wahl ) . ' gewählt, und ' . dct_mal( $dct_73 ) . ' gewann ein Gladbacher. So oft in einem Jahr war keine andere Mannschaft dran, auch die Nationalelf nicht. Das bisher letzte ist von ' . $dct_ende['name'] . ', ' . dct_monatstor_name( $dct_ende['monat'] ) . '.' ); ?></p>
		</header>
		<section class="monatstor__best" aria-labelledby="m-jahr">
			<h2 class="ueberschrift" id="m-jahr"><?php echo esc_html( dct_mal( count( $dct_best ), true ) . ' Tor des Jahres' ); ?></h2>
			<ol><?php echo implode( '', array_map( 'dct_monatstor_gross', $dct_best ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
		</section>
		<section class="monatstor__alle" aria-labelledby="m-alle">
			<h2 class="ueberschrift" id="m-alle"><?php echo esc_html( 'Alle ' . count( $dct_tore ) ); ?></h2>
			<?php foreach ( dct_monatstor_jahrzehnte() as $dct_jz => $dct_z ) : ?>
			<div class="monatstor__jahrzehnt"><h3><?php echo esc_html( $dct_jz . 'er' ); ?> <span><?php echo esc_html( dct_menge( count( $dct_z ), 'Tor', 'Tore' ) ); ?></span></h3><ol><?php echo implode( '', $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol></div>
			<?php endforeach; ?>
		</section>
		<section class="monatstor__zahlen">
			<div>
				<h2 class="ueberschrift">Wie sie fielen</h2>
				<ul class="monatstor__punkte"><?php foreach ( $dct_arten as $dct_a => $dct_n ) : ?><li><span><?php echo esc_html( $dct_a ); ?></span><b><?php echo (int) $dct_n[0]; ?></b><i aria-hidden="true"><?php echo str_repeat( '<i class="ist-jahr"></i>', (int) $dct_n[1] ) . str_repeat( '<i></i>', (int) ( $dct_n[0] - $dct_n[1] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- feste Zeichen ?></i></li><?php endforeach; ?></ul>
				<p class="klein">Die Kreise mit weißem Kern sind Tore des Jahres.</p>
			</div>
			<div>
				<h2 class="ueberschrift">Wer am häufigsten gewann</h2>
				<ul class="monatstor__balken"><?php foreach ( $dct_rang as $dct_r ) : ?><li<?php echo $dct_r[2] ? ' class="ist-wir"' : ''; ?>><span><?php echo esc_html( $dct_r[0] ); ?></span><b><?php echo (int) $dct_r[1]; ?></b><i aria-hidden="true" style="--w:<?php echo esc_attr( round( $dct_r[1] / max( 1, $dct_rang[0][1] ), 3 ) ); ?>"></i></li><?php endforeach; ?></ul>
				<p class="klein"><?php echo esc_html( 'Nur Vereine, und von denen nur die erste Mannschaft der Männer. Die Nationalmannschaften der Männer und Frauen kommen zusammen auf ' . ( array_column( $dct_roh['meiste'], 1, 0 )['Deutschland'] ?? 0 ) . '.' ); ?></p>
			</div>
		</section>
		<section class="monatstor__gegen" aria-labelledby="m-gegen">
			<h2 class="ueberschrift" id="m-gegen">Und die gegen Gladbach</h2>
			<p class="unterzeile"><?php echo esc_html( dct_mal( count( $dct_gegen ), true ) . ' war Gladbach die Mannschaft, die nur zusehen konnte. Häufiger traf es nur die Bayern, ' . dct_mal( $dct_roh['gegentore'][0][1] ?? 0 ) . '.' ); ?></p>
			<ol>
			<?php foreach ( $dct_gegen as $dct_g ) : ?>
				<li><p class="monatstor__wann"><?php echo esc_html( dct_monatstor_kurz( $dct_g['monat'] ) ); ?> <b><?php echo (int) $dct_g['monat']; ?></b></p><div><h3><?php echo $dct_g['name'] . ( $dct_g['jahr'] ? ' <em>Tor des Jahres</em>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( $dct_g['art'] ); ?>, <a href="<?php echo esc_url( $dct_g['url'] ); ?>"><?php echo esc_html( $dct_g['stand'] . ' gegen ' . dct_gegner_den( $dct_g['gegner'] ) ); ?></a></p></div></li>
			<?php endforeach; ?>
			</ol>
		</section>
			<?php if ( $dct_land && $dct_rest ) : ?>
		<section class="monatstor__dort" aria-labelledby="m-dort">
			<h2 class="ueberschrift" id="m-dort">Gladbacher in anderen Trikots</h2>
			<p class="unterzeile">Diese Tore zählen oben nicht mit.</p>
			<div><h3>Als Gladbacher in der Nationalelf</h3><ul><?php echo '<li>' . implode( '</li><li>', $dct_land ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></div>
			<div><h3>Bevor sie kamen oder nachdem sie gingen</h3><ul class="ist-breit"><?php echo '<li>' . implode( '</li><li>', $dct_rest ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></div>
		</section>
			<?php endif; ?>
		<section class="monatstor__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein"><?php echo 'Gewählte Tore: <a href="' . esc_url( $dct_roh['quelle'] ) . '" rel="noopener">Wikipedia, Liste der Tore des Monats</a>, Stand ' . esc_html( dct_monatstor_name( $dct_roh['bis'] ) ) . '. In manchen Monaten wurde nicht gewählt, meistens im Dezember. ' . dct_archiv_quelle() . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text, Adressen escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Liste ist gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
