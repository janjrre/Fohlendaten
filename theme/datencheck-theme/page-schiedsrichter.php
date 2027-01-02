<?php
/**
 * Seite „Die Schiedsrichter“: wer Gladbach am häufigsten pfiff, ob jemand Glück oder Pech brachte, bekannte Namen und alle von A bis Z.
 */
defined( 'ABSPATH' ) || exit;
get_header();
if ( dct_pfeife_gewaehlt() ) {
	the_post();
	get_template_part( 'teile/pfeife', null, array( 'pfeife' => dct_pfeife_gewaehlt() ) );
	get_footer();
	return;
}
$dct_viele = dct_pfeife_viele();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="pfeife">
		<?php
		if ( $dct_viele ) :
			$dct_wer    = dct_pfeife_daten()['wer'];
			$dct_einmal = count( array_filter( $dct_wer, fn( $p ) => 1 === count( $p['s'] ) ) );
			$dct_erst   = $dct_viele[0];
			$dct_gut    = $dct_viele;
			usort( $dct_gut, fn( $a, $b ) => $b['mehr'] <=> $a['mehr'] );
			$dct_mies  = end( $dct_gut );
			$dct_gut   = $dct_gut[0];
			$dct_lange = 16;
			?>
		<header class="pfeife__kopf">
			<div class="pfeife__titel">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( number_format( array_sum( array_map( fn( $p ) => count( $p['s'] ), $dct_wer ) ), 0, ',', '.' ) . ' Spiele hat Gladbach zwischen 1965 und 2008 gespielt, und ' . count( $dct_wer ) . ' verschiedene Schiedsrichter haben sie gepfiffen. ' . $dct_einmal . ' von ihnen kamen genau einmal.' ); ?></p>
			</div>
			<section class="pfeife__erster" aria-labelledby="p-erster">
				<h2 id="p-erster"><?php echo dct_pfeife_link( $dct_erst['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h2>
				<p><?php echo esc_html( $dct_erst['zahl'] . ' Spiele, bis 2008 mehr als jeder andere. Der Zahnarzt aus Kaiserslautern war dreimal Weltschiedsrichter des Jahres. Gladbach gewann mit ihm erst beim achten Mal.' ); ?></p>
				<?php echo dct_pfeife_karte( $dct_erst ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<ul class="pfeife__legende"><li class="ist-s">Sieg für Gladbach</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage</li></ul>
			</section>
		</header>
		<section class="pfeife__glueck" aria-labelledby="p-glueck">
			<div class="pfeife__frage"><div>
			<h2 class="ueberschrift" id="p-glueck">Bringt ein Schiedsrichter Unglück?</h2>
			<div class="pfeife__text">
				<p><?php echo esc_html( count( $dct_viele ) . ' Schiedsrichter pfiffen mindestens zwölf Spiele von Gladbach. Wir haben bei jedem gezählt, wie viele Punkte es gab, und das mit dem verglichen, was die Mannschaft in derselben Saison zu Hause oder auswärts sonst holte.' ); ?></p>
				<p><?php echo esc_html( 'Bei ' . $dct_gut['name'] . ' war es ein halber Punkt je Spiel mehr, bei ' . $dct_mies['name'] . ' mehr als ein halber weniger. Sieht nach Freund und Feind aus. Also haben wir dieselben Spiele 10.000-mal neu unter den Schiedsrichtern verlost. Die Unterschiede waren danach im Schnitt genauso groß.' ); ?></p>
				<p class="pfeife__fazit">Es war Zufall.</p>
			</div></div>
			<?php echo dct_pfeife_vergleich(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur feste Texte und Klassen ?>
			<div class="pfeife__raender">
				<div><h3>Mehr Punkte als sonst</h3><?php echo dct_pfeife_rand( $dct_viele ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
				<div><h3>Weniger Punkte als sonst</h3><?php echo dct_pfeife_rand( $dct_viele, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
			</div></div>
			<p class="pfeife__klein">Ein Sieg zählt überall drei Punkte, auch in den Jahren mit der alten Regel. Spiele, die im Elfmeterschießen entschieden wurden, zählen als Unentschieden. Ligapokal, Weltpokal und Supercup sind nicht dabei.</p>
		</section>
		<section class="pfeife__bekannt" aria-labelledby="p-bekannt">
			<h2 class="ueberschrift" id="p-bekannt">Von der Büchse bis zum Phantomtor</h2>
			<?php echo dct_pfeife_geschichten_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="pfeife__rang" aria-labelledby="p-rang">
			<h2 class="ueberschrift" id="p-rang">Die Stammgäste</h2>
			<p class="unterzeile">Alle mit mindestens zwölf Spielen. Jedes Kästchen ist ein Spiel, von links nach rechts: Grün hat Gladbach gewonnen, Schwarz verloren, Grau ist ein Unentschieden.</p>
			<ol><?php echo implode( '', array_map( 'dct_pfeife_zeile', array_slice( $dct_viele, 0, $dct_lange ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
			<details class="pfeife__mehr klapp"><summary><?php echo esc_html( 'Die anderen ' . ( count( $dct_viele ) - $dct_lange ) . ' zeigen' ); ?></summary><ol><?php echo implode( '', array_map( 'dct_pfeife_zeile', array_slice( $dct_viele, $dct_lange ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol></details>
		</section>
		<section class="pfeife__abc" aria-labelledby="p-abc">
			<h2 class="ueberschrift" id="p-abc">Alle von A bis Z</h2>
			<p class="unterzeile">Die Zahl sagt, wie viele Spiele es waren. Jeder Name führt zu den Ergebnissen.</p>
			<details class="pfeife__mehr klapp"><summary><?php echo esc_html( 'Alle ' . count( $dct_wer ) . ' Namen zeigen' ); ?></summary><dl>
			<?php foreach ( dct_pfeife_abc() as $dct_b => $dct_liste ) : ?>
				<div><dt><?php echo esc_html( $dct_b ); ?></dt><dd><?php echo implode( ', ', array_map( fn( $p ) => dct_pfeife_link( $p['name'] ) . '&nbsp;<small>' . count( $p['spiele'] ) . '</small>', $dct_liste ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div>
			<?php endforeach; ?>
			</dl></details>
		</section>
		<p class="quelle pfeife__quelle"><?php echo 'Die Namen kommen von ' . '<a href="https://www.rsssf.org/" rel="noopener">RSSSF</a> und aus der <a href="https://it.wikipedia.org/wiki/Borussia_Verein_f%C3%BCr_Leibes%C3%BCbungen_1900_M%C3%B6nchengladbach" rel="noopener">italienischen Wikipedia</a>. Ab 2008 nennt unsere Quelle für die Ligaspiele keinen Schiedsrichter mehr, deshalb hört die Liste dort auf. Zu den Geschichten: '; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>
			<?php echo dct_pfeife_quellen(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
