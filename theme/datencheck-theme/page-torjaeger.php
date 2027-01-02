<?php
/**
 * Seite „Gladbachs Torjäger“: Jedes Ligator seit 1965 ist ein Kästchen, die des gewählten Spielers leuchten. Darunter die Rangliste.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle    = dct_torjaeger();
$dct_saisons = dct_torjaeger_saisons();
$dct_jahre   = array_keys( $dct_saisons );
$dct_s       = $dct_alle ? current( $dct_alle ) : null;
$dct_zahl    = fn( $n ) => number_format( $n, 0, ',', '.' );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="torjaeger">
		<?php
		if ( $dct_s && count( $dct_alle ) > 50 ) :
			$dct_jahr    = dct_torjaeger_beste( $dct_s );
			$dct_liste   = dct_torjaeger_saison( $dct_jahr );
			$dct_liga    = array_sum( array_column( $dct_alle, 'liga' ) );
			$dct_eigen   = count( array_filter( dct_tor_liste(), fn( $t ) => 'liga' === $t['wo'] && 'Eigentor' === $t['wer'] ) );
			$dct_gross   = array_filter( $dct_alle, fn( $s ) => $s['liga'] > 9 );
			$dct_hoch    = max( array_map( fn( $s ) => max( $s['saisons'] ), $dct_gross ) );
			$dct_kader   = dct_torjaeger_kader();
			$dct_viele   = dct_torjaeger_viele();
			$dct_achse   = implode( '', array_map( fn( $j ) => '<span style="--x:' . (int) array_search( $j, $dct_jahre, true ) . '">' . (int) $j . '</span>', array_filter( $dct_jahre, fn( $j ) => 0 === $j % 10 ) ) );
			$dct_drei    = fn( $l ) => implode( ', ', array_map( fn( $w, $n ) => explode( ',', $w )[0] . ' ' . $n, array_keys( $l ), $l ) );
			$dct_pfosten = array_values( array_filter( dct_tag_geschichten()['0403'] ?? array(), fn( $p ) => 1971 === $p[1] ) )[0][0] ?? null;
			?>
		<div class="torjaeger__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( $dct_zahl( $dct_liga + $dct_eigen ) . ' Bundesligatore seit 1965, und zu jedem steht fest, wer es war. Jedes ist ein Kästchen. Wähl einen Spieler, dann leuchten seine.' ); ?></p>
			</header>
			<section class="torjaeger__wahl" aria-labelledby="t-name">
				<span class="torjaeger__gesicht" data-gesicht><?php echo str_replace( 'loading="lazy"', 'loading="eager"', dct_lager_gesicht_wer( $dct_s['wer'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span>
				<h2 id="t-name" data-name><?php echo dct_torseite_link( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h2>
				<p class="torjaeger__zahl" data-zahl><?php echo (int) $dct_s['liga']; ?></p>
				<div>
					<p data-zeile><?php echo esc_html( dct_torjaeger_unterzeile( $dct_s ) ); ?></p>
					<p data-satz><?php echo esc_html( dct_torjaeger_satz( $dct_s ) ); ?></p>
					<p><a class="pfeil" data-weg href="<?php echo esc_url( dct_torseite_url( $dct_s['wer'] ) ); ?>">Alle <span data-gesamt><?php echo (int) ( $dct_s['liga'] + $dct_s['zweite'] + $dct_s['pokal'] + $dct_s['europa'] + $dct_s['relegation'] ); ?></span> Tore<span class="screen-reader-text" data-von><?php echo esc_html( ' von ' . $dct_s['name'] ); ?></span></a></p>
				</div>
				<p class="torjaeger__auswahl mit-js"><button type="button" data-schritt="-1" aria-label="Einen Platz nach oben"><i class="winkel winkel--links"></i></button><label><span class="screen-reader-text">Spieler</span><select data-spieler></select></label><button type="button" data-schritt="1" aria-label="Einen Platz nach unten"><i class="winkel"></i></button></p>
			</section>
			<section class="torjaeger__feld" aria-labelledby="t-saison" style="--i:<?php echo (int) array_search( $dct_jahr, $dct_jahre, true ); ?>;--anzahl:<?php echo count( $dct_jahre ); ?>">
				<div class="torjaeger__bild">
					<div class="torjaeger__saeulen" aria-hidden="true"><?php foreach ( $dct_saisons as $dct_i => $dct_n ) { echo dct_torjaeger_saeule( $dct_n, $dct_s['saisons'][ $dct_i ] ?? 0, 1 !== dct_torjaeger_liga( $dct_i ), $dct_i === $dct_jahr ); } // phpcs:ignore WordPress.Security.EscapeOutput,Squiz.ControlStructures.ControlSignature -- nur Zahlen ?></div>
					<i class="torjaeger__zeiger" aria-hidden="true"></i>
					<input type="range" min="0" max="<?php echo count( $dct_jahre ) - 1; ?>" value="<?php echo (int) array_search( $dct_jahr, $dct_jahre, true ); ?>" aria-label="Saison" autocomplete="off" class="mit-js">
				</div>
				<p class="torjaeger__achse" aria-hidden="true"><?php echo wp_kses( $dct_achse, array( 'span' => array( 'style' => array() ) ) ); ?></p>
				<div class="torjaeger__saison">
					<h2 id="t-saison" data-saison><?php echo esc_html( dct_torjaeger_zeit( $dct_jahr ) . ': ' . $dct_saisons[ $dct_jahr ] . ' Tore' ); ?></h2>
					<p data-schuetzen><?php echo esc_html( $dct_drei( array_slice( $dct_liste, 0, 5, true ) ) ); ?></p>
				</div>
				<ul class="torjaeger__legende"><li class="ist-wahl" data-legende><?php echo esc_html( 'Tore von ' . $dct_s['wer'] ); ?></li><li>Tore der anderen</li><li class="ist-zweite">In der 2. Liga</li></ul>
				<p class="torjaeger__knopf"><button type="button" class="mit-js" data-bild>Als Bild teilen</button></p>
			</section>
		</div>
		<section class="torjaeger__liste" aria-labelledby="t-liste">
			<h2 class="ueberschrift" id="t-liste"><?php echo esc_html( $dct_alle['Heynckes']['liga'] > 2 * array_values( $dct_alle )[1]['liga'] ? 'Heynckes traf doppelt so oft wie der Zweite' : 'Die Rangliste' ); ?></h2>
			<p class="unterzeile">Tore in der Bundesliga. Die Streifen reichen von 1965 bis heute, je höher, desto mehr Tore in der Saison. Hinter dem Namen stehen die Jahre vom ersten bis zum letzten Tor.</p>
			<p class="torjaeger__jahre" aria-hidden="true"><span style="--anzahl:<?php echo count( $dct_jahre ); ?>"><?php echo wp_kses( $dct_achse, array( 'span' => array( 'style' => array() ) ) ); ?></span></p>
			<ol><?php foreach ( array_slice( $dct_gross, 0, 20 ) as $dct_x ) { echo dct_torjaeger_zeile( $dct_x, $dct_jahre, $dct_hoch, $dct_kader ); } // phpcs:ignore WordPress.Security.EscapeOutput,Squiz.ControlStructures.ControlSignature -- in der Funktion escaped ?></ol>
			<details>
				<summary><?php echo esc_html( 'Alle ' . count( $dct_gross ) . ' mit zehn und mehr Toren' ); ?></summary>
				<ol><?php foreach ( array_slice( $dct_gross, 20 ) as $dct_x ) { echo dct_torjaeger_zeile( $dct_x, $dct_jahre, $dct_hoch, $dct_kader ); } // phpcs:ignore WordPress.Security.EscapeOutput,Squiz.ControlStructures.ControlSignature -- in der Funktion escaped ?></ol>
			</details>
		</section>
		<div class="torjaeger__pokale">
			<?php $dct_pokale = array( 'europa' => dct_torjaeger_wettbewerb( 'europa', 8 ), 'pokal' => dct_torjaeger_wettbewerb( 'pokal', 8 ) ); // Beide Listen stehen nebeneinander, also gilt für beide dasselbe Maß. ?>
			<?php foreach ( array( 'europa' => 'Im Europapokal', 'pokal' => 'Im DFB-Pokal' ) as $dct_w => $dct_titel ) : ?>
				<?php $dct_l = $dct_pokale[ $dct_w ]; ?>
			<section aria-labelledby="t-<?php echo esc_attr( $dct_w ); ?>">
				<h2 class="ueberschrift" id="t-<?php echo esc_attr( $dct_w ); ?>"><?php echo esc_html( $dct_titel ); ?></h2>
				<ol style="--hoch:<?php echo (int) max( array_merge( ...array_values( array_map( 'array_values', $dct_pokale ) ) ) ); ?>"><?php foreach ( $dct_l as $dct_wer => $dct_n ) : ?><li style="--n:<?php echo (int) $dct_n; ?>"><b><?php echo (int) $dct_n; ?></b> <span data-wer="<?php echo esc_attr( $dct_alle[ $dct_wer ]['kurz'] ); ?>"><?php echo dct_torseite_link( $dct_alle[ $dct_wer ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span><i aria-hidden="true"></i></li><?php endforeach; ?></ol>
			</section>
			<?php endforeach; ?>
		</div>
		<section class="torjaeger__viele" aria-labelledby="t-viele">
			<h2 class="ueberschrift" id="t-viele">Vier Tore und mehr in einem Spiel</h2>
			<p class="unterzeile">Liga, Pokal und Europapokal, jedes Kästchen ein Tor</p>
			<ol>
				<?php foreach ( $dct_viele as list( $dct_wer, $dct_n, $dct_t ) ) : ?>
				<li><i class="torjaeger__tore" aria-hidden="true"><?php echo wp_kses( str_repeat( '<i></i>', $dct_n ), array( 'i' => array() ) ); ?></i><p><b><?php echo esc_html( $dct_alle[ $dct_wer ]['name'] ); ?><span class="screen-reader-text"><?php echo esc_html( ', ' . $dct_n . ' Tore' ); ?></span></b> <small><?php $dct_url = dct_tor_url( $dct_t ); echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' : ''; ?><?php echo esc_html( $dct_t['tore'] . ':' . $dct_t['gegen'] . ' ' . dct_gegen( $dct_t ) ); ?><?php echo $dct_url ? '</a>' : ''; ?><?php echo esc_html( ', ' . wp_date( 'j. F Y', $dct_t['zeit'] ) ); ?></small></p></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="torjaeger__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<details>
				<summary>Jede Saison als Tabelle</summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Saison</th><th scope="col">Tore</th><th scope="col">Die meisten</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_saisons, true ) as $dct_i => $dct_n ) : ?>
					<tr><th scope="row"><?php echo esc_html( dct_torjaeger_zeit( $dct_i ) . ( 1 === dct_torjaeger_liga( $dct_i ) ? '' : ', 2. Liga' ) ); ?></th><td><?php echo (int) $dct_n; ?></td><td><?php echo esc_html( $dct_drei( array_slice( dct_torjaeger_saison( $dct_i ), 0, 3, true ) ) ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			</details>
			<p class="klein"><?php echo esc_html( 'In der Rangliste zählt nur die Bundesliga. Die drei Jahre in der 2. Liga stehen im Bild dunkler. ' . $dct_eigen . ' Bundesligatore waren Eigentore der Gegner und zählen für keinen. Das annullierte 7:1 gegen Inter Mailand fehlt.' ); ?> <?php echo $dct_pfosten ? wp_kses( 'Horst Köppels 1:0 gegen Bremen im Spiel mit dem <a href="' . esc_url( get_permalink( $dct_pfosten ) ) . '">Pfostenbruch</a> zählt mit: Gewertet wurde das Spiel mit 0:2, beim DFB blieb das Tor stehen.', array( 'a' => array( 'href' => array() ) ) ) : esc_html( 'Horst Köppels 1:0 gegen Bremen im Spiel mit dem Pfostenbruch zählt mit: Gewertet wurde das Spiel mit 0:2, beim DFB blieb das Tor stehen.' ); ?></p>
			<p class="klein">Torschützen: RSSSF, Wikipedia und OpenLigaDB, bis 2015 abgeglichen mit den <a href="https://rsssf.org/players/dp-borussia-mg.html" rel="noopener">Spielerdaten der RSSSF</a>. Bei Berti Vogts zählen wir wie der DFB 32 Tore, die RSSSF kommt auf 33. <?php echo dct_archiv_quelle() . dct_csv_hinweis( 'tore' ) . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<script type="application/json" id="t-daten"><?php echo wp_json_encode( dct_torjaeger_daten(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
