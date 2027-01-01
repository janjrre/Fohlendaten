<?php
/**
 * Seite „Nationalspieler“: Deutschland gegen die Weltauswahl, jede Saison, die Länderspiele als Gladbacher, die Ranglisten und alle Länder.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_nation_liste();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="nation">
		<?php
		if ( count( $dct_alle ) > 50 ) :
			$dct_d       = array_filter( $dct_alle, fn( $e ) => $e['d'] );
			$dct_hier    = dct_nation_hier();
			$dct_laender = dct_nation_laender();
			$dct_jahre   = dct_nation_saisons();
			$dct_hoch    = max( array_column( $dct_jahre, 2 ) );
			$dct_anteil  = array_map( fn( $j ) => ( $j[0] + $j[1] ) / max( 1, $j[2] ), $dct_jahre );
			$dct_spitze  = array_search( max( $dct_anteil ), $dct_anteil, true );
			$dct_ohne    = array_keys( array_filter( $dct_jahre, fn( $j ) => 0 === $j[0] ) );
			$dct_tore    = $dct_alle;
			$dct_einmal  = array_filter( $dct_alle, fn( $e ) => 1 === $e['sum'] );
			$dct_heim    = dct_nation_summe( 'heim' );
			$dct_welt    = dct_nation_summe( 'welt' );
			uasort( $dct_tore, fn( $a, $b ) => array( $b['tore'], $a['sum'] ) <=> array( $a['tore'], $b['sum'] ) );
			uasort( $dct_einmal, fn( $a, $b ) => $a['von'] <=> $b['von'] );
			?>
		<div class="nation__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Von allen ' . count( dct_gladbacher() ) . " Glad\u{ad}bachern haben " . count( $dct_alle ) . " für ihr Land gespielt, vor ihrer Zeit hier, währenddessen oder danach. " . count( $dct_d ) . ' waren es für Deutschland, zusammen kommen ' . count( $dct_laender ) . ' Länder heraus, von Albanien bis Venezuela.' ); ?></p>
			</header>
			<section class="nation__spiel" aria-labelledby="n-spiel">
				<div class="nation__tafel">
				<h2 id="n-spiel">Deutschland gegen die Weltauswahl</h2>
				<p class="nation__stand"><span><b><?php echo esc_html( number_format( $dct_heim, 0, ',', '.' ) ); ?></b> <span>Deutschland</span></span> <span><b><?php echo esc_html( number_format( $dct_welt, 0, ',', '.' ) ); ?></b> <span>Weltauswahl</span></span></p>
				<p class="nation__regel">Auf jeder Position steht der Gladbacher mit den meisten Länderspielen. Die große Zahl ist die Summe der Elf.</p>
				</div>
				<div class="nation__feld"><?php echo dct_nation_elf( 'heim' ) . dct_nation_elf( 'welt' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
				<div class="nation__bank">
					<p><b>Auf der Bank bei Deutschland:</b> <?php echo dct_nation_bank( 'heim' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
					<p><b>Auf der Bank der Weltauswahl:</b> <?php echo dct_nation_bank( 'welt' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				</div>
			</section>
		</div>
		<section class="nation__saisons" aria-labelledby="n-saisons">
			<h2 class="ueberschrift" id="n-saisons"><?php echo esc_html( dct_zeit_name( $dct_spitze ) . ' waren es ' . ( $dct_jahre[ $dct_spitze ][0] + $dct_jahre[ $dct_spitze ][1] ) . ' von ' . $dct_jahre[ $dct_spitze ][2] ); ?></h2>
			<p class="unterzeile">Jedes Kästchen ist ein Spieler im Kader dieser Saison</p>
			<div class="nation__saeulen" aria-hidden="true" style="--anzahl:<?php echo count( $dct_jahre ); ?>;--hoch:<?php echo (int) $dct_hoch; ?>"><?php foreach ( $dct_jahre as $dct_n ) : ?><i style="--d:<?php echo (int) $dct_n[0]; ?>;--w:<?php echo (int) ( $dct_n[0] + $dct_n[1] ); ?>;--k:<?php echo (int) $dct_n[2]; ?>"></i><?php endforeach; ?></div>
			<p class="nation__achse" aria-hidden="true" style="--anzahl:<?php echo count( $dct_jahre ); ?>"><?php foreach ( array_keys( $dct_jahre ) as $dct_i => $dct_j ) : ?><?php if ( 0 === $dct_j % 10 ) : ?><span style="--i:<?php echo (int) $dct_i; ?>"><?php echo (int) $dct_j; ?></span><?php endif; ?><?php endforeach; ?></p>
			<ul class="nation__legende"><li><i></i>für Deutschland</li><li><i class="ist-welt"></i>für ein anderes Land</li><li><i class="ist-ohne"></i>nie in einer A-Nationalelf</li></ul>
			<div class="nation__text">
				<p><?php echo esc_html( 'In der zweiten Meistersaison waren fast alle, die hier spielten, irgendwann Nationalspieler: ' . dct_zahlwort( $dct_jahre[1970][0] ) . ' für Deutschland, dazu Ulrik le Fevre für Dänemark. Gezählt ist auch, wer es erst später wurde.' ); ?></p>
				<p><?php echo esc_html( 'Dreißig Jahre danach war es umgekehrt. ' . dct_aufzaehlung( array_map( 'dct_zeit_name', $dct_ohne ) ) . ' stand kein einziger Deutscher im Kader, der je ein Länderspiel machte. Kurz darauf kamen viele Nationalspieler aus anderen Ländern, und seitdem sind sie immer in der Überzahl.' ); ?></p>
			</div>
		</section>
		<section class="nation__hier" aria-labelledby="n-hier">
			<h2 class="ueberschrift" id="n-hier"><?php echo esc_html( array_sum( array_column( $dct_hier, 'eh' ) ) . '-mal für Deutschland' ); ?></h2>
			<p class="unterzeile"><?php echo esc_html( 'So oft spielten ' . count( $dct_hier ) . ' Gladbacher in der deutschen Elf, solange sie hier spielten' ); ?></p>
			<ul class="nation__legende"><li><i></i>als Gladbacher</li><li><i class="ist-welt"></i>bei anderen Vereinen</li></ul>
			<ol class="nation__balken" style="--voll:<?php echo (int) max( array_column( $dct_hier, 'sum' ) ); ?>">
				<?php foreach ( $dct_hier as $dct_e ) : ?>
				<?php $dct_sonst = $dct_e['e'][0][1] - $dct_e['eh']; ?>
				<li><span class="nation__wer"><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span><b><?php echo (int) $dct_e['eh']; ?></b><span class="nation__strich"><i style="--n:<?php echo (int) $dct_e['eh']; ?>"></i><?php echo $dct_sonst ? '<i style="--n:' . (int) $dct_sonst . '"></i><small><span class="screen-reader-text">, bei anderen Vereinen </span>' . (int) $dct_sonst . '</small>' : ''; ?></span></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="nation__sieben" aria-labelledby="n-sieben">
			<div>
				<h2 id="n-sieben">Sieben Gladbacher an einem Abend</h2>
				<p>Am 12. Juni 1971 spielte Deutschland in Karlsruhe gegen Albanien. Sechs Gladbacher standen in der ersten Elf. Günter Netzer traf in der 18. Minute zum 1:0, am Ende hieß es 2:0. Kurz vor Schluss kam Hartwig Bleidick für Berti Vogts, damit hatten sieben gespielt. So viele waren es in keinem anderen Länderspiel seit 1968.</p>
				<p>Eine Woche vorher hatte Gladbach die Meisterschaft verteidigt.</p>
			</div>
			<ol><?php foreach ( DCT_NATION_SIEBEN as $dct_id ) : ?><li><?php echo dct_lager_gesicht_immer( $dct_alle[ $dct_id ] ) . dct_gladbacher_link( $dct_alle[ $dct_id ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li><?php endforeach; ?></ol>
		</section>
		<section class="nation__listen">
			<?php foreach ( array( array( 'sum', 'Die meisten Länderspiele', $dct_alle, 'tore' ), array( 'tore', 'Die meisten Tore', $dct_tore, 'sum' ) ) as $dct_l ) : ?>
			<div>
				<h2 class="ueberschrift"><?php echo esc_html( $dct_l[1] ); ?></h2>
				<p class="unterzeile"><?php echo 'sum' === $dct_l[0] ? 'In der ganzen Laufbahn, egal bei welchem Verein' : 'Ebenfalls in der ganzen Laufbahn'; ?></p>
				<ol>
					<?php foreach ( array_slice( $dct_l[2], 0, 12 ) as $dct_e ) : ?>
					<li><b><?php echo (int) $dct_e[ $dct_l[0] ]; ?></b><?php echo dct_lager_gesicht_immer( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><div><h3><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( dct_nation_land( $dct_e ) . ', ' . dct_nation_jahre( $dct_e['von'], $dct_e['bis'] ) ); ?><span><?php echo esc_html( 'sum' === $dct_l[0] ? ( $dct_e['tore'] ? dct_menge( $dct_e['tore'], 'Tor', 'Tore' ) : '' ) : dct_menge( $dct_e['sum'], 'Spiel', 'Spiele' ) ); ?></span></p></div></li>
					<?php endforeach; ?>
				</ol>
			</div>
			<?php endforeach; ?>
		</section>
		<section class="nation__einmal" aria-labelledby="n-einmal">
			<h2 class="ueberschrift" id="n-einmal">Nur ein einziges Mal</h2>
			<p class="unterzeile"><?php echo esc_html( dct_zahlwort( count( $dct_einmal ), true ) . ' Gladbacher mit genau einem Länderspiel' ); ?></p>
			<ul>
				<?php foreach ( $dct_einmal as $dct_e ) : ?>
				<li><?php echo dct_lager_gesicht_immer( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><div><h3><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( dct_nation_land( $dct_e ) . ', ' . ( $dct_e['von'] >= dct_saison_beginn() - 1 ? 'zum ersten Mal ' : '' ) . $dct_e['von'] . ( $dct_e['tore'] ? ', mit einem Tor' : '' ) ); ?></p></div></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="nation__laender" aria-labelledby="n-laender">
			<h2 class="ueberschrift" id="n-laender"><?php echo esc_html( count( $dct_laender ) . ' Länder' ); ?></h2>
			<p class="unterzeile">Hinter jedem Namen steht die Zahl der Länderspiele. Staaten, die es nicht mehr gibt, haben eine eigene Zeile.</p>
			<ol>
				<?php foreach ( $dct_laender as $dct_land => $dct_wer ) : ?><?php if ( count( $dct_wer ) > 2 ) : ?>
				<li<?php echo 'Deutschland' === $dct_land ? ' class="ist-breit"' : ''; ?>><b><?php echo count( $dct_wer ); ?></b><div><h3><?php echo esc_html( $dct_land ); ?></h3><p><?php echo dct_nation_namen( $dct_wer ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></div></li>
				<?php endif; ?><?php endforeach; ?>
			</ol>
			<?php foreach ( array( 2 => 'Je zwei', 1 => 'Je einer' ) as $dct_n => $dct_vorn ) : ?>
			<div class="nation__rest">
				<h3><?php echo esc_html( $dct_vorn ); ?></h3>
				<ul><?php foreach ( array_filter( $dct_laender, fn( $w ) => count( $w ) === $dct_n ) as $dct_land => $dct_wer ) : ?><li><strong><?php echo esc_html( $dct_land ); ?></strong> <span><?php echo dct_nation_namen( $dct_wer ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span></li><?php endforeach; ?></ul>
			</div>
			<?php endforeach; ?>
		</section>
		<section class="nation__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<details>
				<summary><?php echo esc_html( 'Alle ' . count( $dct_alle ) . ' Nationalspieler als Tabelle' ); ?></summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Spieler</th><th scope="col">Land</th><th scope="col">Jahre</th><th scope="col">Spiele</th><th scope="col">Tore</th></tr></thead><tbody>
					<?php foreach ( $dct_alle as $dct_e ) : ?><tr><th scope="row"><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></th><td><?php echo esc_html( dct_nation_land( $dct_e ) ); ?></td><td><?php echo esc_html( dct_nation_jahre( $dct_e['von'], $dct_e['bis'] ) ); ?></td><td><?php echo (int) $dct_e['sum']; ?></td><td><?php echo (int) $dct_e['tore']; ?></td></tr><?php endforeach; ?>
				</tbody></table></div>
			</details>
			<details>
				<summary>Jede Saison als Tabelle</summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Saison</th><th scope="col">Für Deutschland</th><th scope="col">Für andere Länder</th><th scope="col">Im Kader</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_jahre, true ) as $dct_j => $dct_n ) : ?><tr><th scope="row"><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></th><td><?php echo (int) $dct_n[0]; ?></td><td><?php echo (int) $dct_n[1]; ?></td><td><?php echo (int) $dct_n[2]; ?></td></tr><?php endforeach; ?>
				</tbody></table></div>
			</details>
			<p class="klein"><?php echo esc_html( 'Gezählt sind A-Länderspiele in der ganzen Laufbahn, keine Jugend- und keine Olympiaauswahl. Dabei ist jeder der ' . count( dct_gladbacher() ) . ' Gladbacher aus unserem Archiv, auch wer nur kurz hier war. ' ); ?>Verbände und Archive zählen manchmal verschieden, dann weicht eine Zahl um ein oder zwei Spiele ab. Stand ist der 1. Januar 2027.</p>
			<p class="klein">Länderspiele: Wikipedia auf Deutsch und Englisch und die <a href="https://www.rsssf.org/miscellaneous/century.html">Länderlisten bei RSSSF</a>, für Deutschland abgeglichen mit der <a href="https://de.wikipedia.org/wiki/Liste_der_deutschen_Fu%C3%9Fballnationalspieler">Liste der deutschen Fußballnationalspieler</a>. Einsätze als Gladbacher: von uns gezählt nach den <a href="https://www.rsssf.org/tablesd/duit-intres.html">Aufstellungen von Matthias Arnhold bei RSSSF</a>, vor 1968 nach Wikipedia.<?php echo dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text, Adressen escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Nationalspieler sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
