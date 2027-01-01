<?php
/**
 * Seite „Die Jahrhundertelf“: die im Jahr 2000 gewählte Elf auf dem Feld, zum Umstellen, dazu Torschützenkönige, Fußballer des Jahres, Goldener Ball und Hall of Fame.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_leute = array_filter( array_map( fn( $id ) => dct_gladbacher()[ $id ] ?? null, dct_jelf() ) );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="jelf">
		<?php
		if ( 11 === count( $dct_leute ) ) :
			$dct_alle   = dct_jelf_auswahl();
			$dct_plaetze = dct_jelf_formationen()['4-4-2'];
			$dct_daten  = $dct_alle + array( 'formationen' => dct_jelf_formationen(), 'wahl' => array_map( 'dct_jelf_schluessel', $dct_leute ) );
			$dct_zeit   = dct_jelf_zeit();
			$dct_tore   = dct_ehren_tore();
			$dct_liga   = array_filter( $dct_tore, fn( $t ) => 'liga' === $t[5] );
			$dct_europa = array_filter( $dct_tore, fn( $t ) => 'europa' === $t[5] );
			$dct_hier   = array_filter( dct_ehren_wahlen(), fn( $w ) => '' === $w[2] || 'Europa' === $w[2] );
			$dct_dort   = array_filter( dct_ehren_wahlen(), fn( $w ) => '' !== $w[2] && 'Europa' !== $w[2] );
			$dct_zahl   = fn( $n ) => number_format( $n, 0, ',', '.' );
			?>
		<div class="jelf__innen" data-jelf>
			<script type="application/json"><?php echo wp_json_encode( $dct_daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header class="jelf__kopf">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Als der Verein im Jahr 2000 hundert wurde, wählten die Fans ihre beste Elf. Reus, Sommer und Stindl kamen erst danach.<span class="mit-js"> Tipp einen an, um ihn zu tauschen.</span></p>
			</header>
			<div class="jelf__tafel">
				<div class="jelf__formation mit-js" role="group" aria-label="Formation"><?php foreach ( array_keys( dct_jelf_formationen() ) as $dct_f ) : ?><button type="button" data-formation="<?php echo esc_attr( $dct_f ); ?>" aria-pressed="<?php echo '4-4-2' === $dct_f ? 'true' : 'false'; ?>"><?php echo esc_html( $dct_f ); ?></button><?php endforeach; ?></div>
				<div class="feld feld--hoch jelf__feld">
					<svg viewBox="-1 -21 70 74.5" aria-hidden="true"><path d="M0 -60V52.5H68V-60M0 0H68M13.84 52.5V36H54.16V52.5M26.69 36A9.15 9.15 0 0 1 41.31 36"/><circle cx="34" cy="0" r="9.15"/><circle class="punkt" cx="34" cy="0" r=".5"/><circle class="punkt" cx="34" cy="41.5" r=".5"/></svg>
					<ol aria-label="Die Elf auf dem Feld, hinten angefangen">
					<?php foreach ( array_values( $dct_leute ) as $dct_i => $dct_e ) : ?>
						<li style="--x:<?php echo (float) $dct_plaetze[ $dct_i ][1]; ?>%;--y:<?php echo (float) $dct_plaetze[ $dct_i ][2]; ?>%"><a href="<?php echo esc_url( dct_gladbacher_url( $dct_e['id'] ) ); ?>"><?php echo dct_lager_gesicht( $dct_e['id'] ) ?: '<i aria-hidden="true">' . esc_html( mb_substr( $dct_e['n'], 0, 1 ) . mb_substr( dct_gladbacher_nach( $dct_e ), 0, 1 ) ) . '</i>'; // phpcs:ignore WordPress.Security.EscapeOutput,Universal.Operators.DisallowShortTernary -- in der Funktion escaped ?><b><?php echo esc_html( dct_jelf_kurz( $dct_e ) ); ?></b></a></li>
					<?php endforeach; ?>
					</ol>
				</div>
			</div>
			<div class="jelf__seite">
				<section class="jelf__liste" aria-labelledby="je-liste">
					<h2 id="je-liste" tabindex="-1" data-titel>Gewählt im Jahr 2000</h2>
					<p class="jelf__summe" data-summe><?php echo esc_html( 'Zusammen ' . $dct_zahl( array_sum( array_column( $dct_leute, 'sp' ) ) ) . ' Ligaspiele und ' . $dct_zahl( array_sum( array_column( $dct_leute, 'to' ) ) ) . ' Tore für Gladbach.' ); ?></p>
					<div class="jelf__knoepfe mit-js"><button type="button" class="knopf" data-bild>Als Bild teilen</button><button type="button" data-link>Link kopieren</button><button type="button" data-zurueck hidden>Zurück zur Wahl von 2000</button><span role="status"></span></div>
					<ul data-leute><?php echo implode( '', array_map( 'dct_jelf_zeile', $dct_leute ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul>
					<p class="jelf__trainer">Trainer: <?php echo dct_bank_link( 'Hennes Weisweiler' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				</section>
				<section class="jelf__wahl" aria-labelledby="je-wahl" hidden>
					<h2 id="je-wahl" tabindex="-1"></h2>
					<p class="jelf__wer"></p>
					<p class="jelf__doch"><button type="button" data-doch>Doch niemanden tauschen</button></p>
					<div class="jelf__suche"><label for="je-suche">Name suchen</label><input type="search" id="je-suche" autocomplete="off" autocapitalize="words" spellcheck="false"></div>
					<div class="jelf__zeiten" role="group" aria-label="Zeit"><button type="button" data-zeit="" aria-pressed="true">Alle</button><button type="button" data-zeit="0-1979" aria-pressed="false">bis 1979</button><button type="button" data-zeit="1980-1999" aria-pressed="false">1980 bis 1999</button><button type="button" data-zeit="2000-9999" aria-pressed="false">seit 2000</button></div>
					<ul class="jelf__leute"></ul>
					<p class="jelf__mehr"><button type="button" data-mehr></button></p>
				</section>
			</div>
		</div>
		<section class="jelf__nie" aria-labelledby="je-nie">
			<h2 class="ueberschrift" id="je-nie">Nie zusammen</h2>
			<p class="unterzeile"><?php echo esc_html( 'Höchstens ' . dct_zahlwort( $dct_zeit[3] ) . ' von ihnen waren gleichzeitig in Gladbach: ' . dct_jelf_spannen( $dct_zeit[4] ) . ', hier grau hinterlegt. Als Andersson 1993 kam, war der letzte Meister aus dieser Elf schon sieben Jahre weg.' ); ?></p>
			<?php echo dct_jelf_zeit_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="ehren__tore" aria-labelledby="je-tore">
			<h2 class="ueberschrift" id="je-tore">Torschützenkönige</h2>
			<p class="unterzeile"><?php echo esc_html( dct_mal( count( $dct_liga ), true ) . ' war ein Gladbacher der beste Torschütze der Bundesliga, ' . dct_mal( count( $dct_europa ) ) . ' der beste in einem Europapokal. Jeder Punkt ist ein Tor.' ); ?></p>
			<div><?php foreach ( array( 'Bundesliga' => $dct_liga, 'Europapokal' => $dct_europa ) as $dct_w => $dct_z ) : ?><div><h3><?php echo esc_html( $dct_w ); ?></h3><ol><?php echo implode( '', array_map( 'dct_ehren_tor_zeile', $dct_z ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol></div><?php endforeach; ?></div>
		</section>
		<section class="ehren__wahlen" aria-labelledby="je-jahr">
			<h2 class="ueberschrift" id="je-jahr">Fußballer des Jahres</h2>
			<p class="unterzeile">Die deutschen Sportjournalisten wählen ihn seit 1960. Sechsmal war es ein Gladbacher, und 1977 kam auch Europas Bester vom Bökelberg.</p>
			<ol><?php echo implode( '', array_map( 'dct_ehren_wahl_zeile', $dct_hier ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
			<h3 class="ehren__zwischen">Und in ihrer Heimat</h3>
			<ol><?php echo implode( '', array_map( fn( $w ) => dct_ehren_wahl_zeile( $w, 'h4' ), $dct_dort ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
		</section>
		<section class="ehren__gold" aria-labelledby="je-ball">
			<div>
				<h2 class="ueberschrift" id="je-ball">Der Goldene Ball</h2>
				<p>1977 stimmten 25 Reporter aus 25 Ländern ab, und es wurde knapp: 74 Punkte für Allan Simonsen, 71 für Kevin Keegan, 70 für Michel Platini.</p>
				<p>Fünf Jahre vorher fehlten Günter Netzer zwei Punkte. Franz Beckenbauer bekam 81, Netzer und Gerd Müller bekamen je 79.</p>
				<p class="klein">Die Liste zeigt alle Jahre, in denen ein Gladbacher Punkte bekam. Wer schon woanders spielte, zählt nicht mit.</p>
			</div>
			<?php echo dct_ehren_ball_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="ehren__halle" aria-labelledby="je-halle">
			<h2 class="ueberschrift" id="je-halle">Hall of Fame</h2>
			<p class="unterzeile">Das Deutsche Fußballmuseum in Dortmund nimmt seit 2018 die Größten auf. Diese sechs waren in Gladbach.</p>
			<?php echo dct_ehren_ruhm_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="ehren__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<h2 class="ueberschrift">Und die ganze Mannschaft</h2>
			<p>1971 und 1975 war Gladbach die „Mannschaft des Jahres“ bei der Wahl der deutschen Sportjournalisten. <?php echo dct_seite_url( 'tore-des-monats' ) ? 'Sechs Gladbacher schossen außerdem ein <a href="' . esc_url( dct_seite_url( 'tore-des-monats' ) ) . '">Tor des Jahres</a>.' : ''; ?></p>
			<p class="klein"><?php echo 'Jahrhundertelf und Mannschaft des Jahres: <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach/Namen_und_Zahlen" rel="noopener">Wikipedia</a>. Torschützenkönige, Fußballer des Jahres und Goldener Ball: <a href="https://www.rsssf.org/miscellaneous/duitpoy.html" rel="noopener">RSSSF</a>. Hall of Fame: DFB. ' . dct_gladbacher_quelle() . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></p>
		</section>
		<?php else : ?>
		<header class="titelkopf"><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Daten fehlen gerade. Schau bitte später noch einmal vorbei.</p></header>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
