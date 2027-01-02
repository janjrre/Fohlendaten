<?php
/**
 * Seite „Wie ging das aus?“: Minute und Spielstand einstellen und sehen, wie Gladbachs Ligaspiele von da an weitergingen.
 * Darunter, ab wann ein Vorsprung reicht, und die Spiele, die am spätesten kippten.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = count( dct_ausgang_spiele() );
$dct_tsd  = fn( $n ) => number_format( $n, 0, ',', '.' );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="ausgang">
		<?php
		if ( $dct_alle > 1000 ) :
			list( $dct_m, $dct_wir, $dct_die ) = DCT_AUSGANG_START;
			$dct_da   = dct_ausgang_bei( $dct_m, $dct_wir, $dct_die );
			$dct_satz = dct_ausgang_satz( $dct_m, $dct_wir, $dct_die, $dct_da );
			$dct_b    = dct_ausgang_bilanz( $dct_da );
			$dct_end  = dct_ausgang_endstaende( $dct_da );
			$dct_zeigen = 10;
			$dct_taste = function ( $feld, $schritt, $wort ) {
				return '<button type="button" data-feld="' . $feld . '" data-schritt="' . $schritt . '" aria-label="' . $wort . '">' . ( $schritt < 0 ? '−' : '+' ) . '</button>';
			};
			?>
		<div class="ausgang__kopf" data-ausgang>
			<script type="application/json"><?php echo wp_json_encode( dct_ausgang_daten(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Stell Minute und Spielstand ein. ' . $dct_tsd( $dct_alle ) . ' Ligaspiele von Gladbach seit 1965 zeigen, was danach noch passierte.' ); ?></p>
			</header>
			<div class="ausgang__buehne">
				<div class="ausgang__wahl mit-js">
					<div class="ausgang__tafel">
						<p role="group" aria-label="Minute"><span>Minute</span><?php echo $dct_taste( 'm', -1, 'Eine Minute früher' ); // phpcs:ignore WordPress.Security.EscapeOutput -- feste Wörter ?><b data-zeigt="m"><?php echo (int) $dct_m; ?></b><?php echo $dct_taste( 'm', 1, 'Eine Minute später' ); // phpcs:ignore WordPress.Security.EscapeOutput -- feste Wörter ?></p>
						<p role="group" aria-label="Tore für Gladbach" class="ist-wir"><span>Gladbach</span><?php echo $dct_taste( 'wir', -1, 'Ein Tor weniger für Gladbach' ); // phpcs:ignore WordPress.Security.EscapeOutput -- feste Wörter ?><b data-zeigt="wir"><?php echo (int) $dct_wir; ?></b><?php echo $dct_taste( 'wir', 1, 'Ein Tor mehr für Gladbach' ); // phpcs:ignore WordPress.Security.EscapeOutput -- feste Wörter ?></p>
						<p role="group" aria-label="Tore für den Gegner" class="ist-die"><span>Gegner</span><?php echo $dct_taste( 'die', -1, 'Ein Tor weniger für den Gegner' ); // phpcs:ignore WordPress.Security.EscapeOutput -- feste Wörter ?><b data-zeigt="die"><?php echo (int) $dct_die; ?></b><?php echo $dct_taste( 'die', 1, 'Ein Tor mehr für den Gegner' ); // phpcs:ignore WordPress.Security.EscapeOutput -- feste Wörter ?></p>
					</div>
					<div class="ausgang__ort" role="group" aria-label="Welche Spiele"><button type="button" data-ort="" aria-pressed="true">Alle</button><button type="button" data-ort="h" aria-pressed="false">Zu Hause</button><button type="button" data-ort="a" aria-pressed="false">Auswärts</button></div>
				</div>
				<section class="ausgang__bild" aria-labelledby="a-titel">
					<p class="ausgang__stand"><?php echo esc_html( dct_satzanfang( dct_ausgang_wann( $dct_m ) ) . " $dct_wir:$dct_die" ); ?></p>
					<h2 id="a-titel"><?php echo esc_html( $dct_satz[0] ); ?></h2>
					<p class="ausgang__satz"><?php echo esc_html( $dct_satz[1] ); ?></p>
					<div class="ausgang__feld" style="--m:<?php echo (int) $dct_m; ?>">
						<div class="ausgang__strom"><?php echo dct_ausgang_strom( $dct_da ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
						<i class="ausgang__zeiger" aria-hidden="true"></i>
						<input class="mit-js" type="range" min="1" max="89" value="<?php echo (int) $dct_m; ?>" aria-label="Spielminute" autocomplete="off">
					</div>
					<p class="ausgang__achse" aria-hidden="true"><span>Anpfiff</span><span>Halbzeit</span><span>Abpfiff</span></p>
					<ul class="ausgang__zahlen"><li class="ist-s"><b><?php echo (int) $dct_b[0]; ?></b> <span>gewonnen</span></li><li class="ist-u"><b><?php echo (int) $dct_b[1]; ?></b> <span>unentschieden</span></li><li class="ist-n"><b><?php echo (int) $dct_b[2]; ?></b> <span>verloren</span></li></ul>
					<p class="ausgang__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
					<p class="ausgang__status" role="status"></p>
				</section>
				<div class="ausgang__neben">
					<p class="ausgang__lesen">So liest du das Bild: Von links nach rechts läuft das Spiel. Die Höhe der Farben zeigt, in wie vielen dieser Spiele Gladbach vorn lag (Grün), in wie vielen es gleich stand (Hellgrau) und in wie vielen der Gegner führte (Dunkelgrau). Je heller das Grün, desto höher die Führung, je dunkler das Grau, desto größer der Rückstand.</p>
					<ul class="ausgang__proben mit-js" aria-label="Zum Ausprobieren">
						<li><button type="button" data-stand="45-0-2"><b>Zur Pause 0:2.</b> Geht da noch was?</button></li>
						<li><button type="button" data-stand="89-1-0"><b>1:0 in der 89. Minute.</b> Reicht das?</button></li>
						<li><button type="button" data-stand="20-0-1"><b>Nach 20 Minuten 0:1.</b> Schon schlimm?</button></li>
						<li><button type="button" data-stand="45-3-0"><b>Zur Pause 3:0.</b> Kann das noch schiefgehen?</button></li>
					</ul>
				</div>
			</div>
		</div>
		<section class="ausgang__danach" aria-labelledby="a-danach">
			<div class="ausgang__ergebnisse">
				<h2 class="ueberschrift" id="a-danach">So endeten diese Spiele</h2>
				<p class="unterzeile">Die häufigsten Ergebnisse, Gladbachs Tore zuerst</p>
				<ol data-enden><?php foreach ( $dct_end as $dct_e => $dct_n ) { echo dct_ausgang_endzeile( $dct_e, $dct_n, reset( $dct_end ) ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
			</div>
			<div class="ausgang__spiele">
				<h2 class="ueberschrift" data-listentitel><?php echo esc_html( 'Alle ' . $dct_tsd( count( $dct_da ) ) . ' Spiele' ); ?></h2>
				<div class="ausgang__filter mit-js" role="group" aria-label="Nur Spiele, die so endeten"><button type="button" data-wie="0" aria-pressed="false">Gewonnen</button><button type="button" data-wie="1" aria-pressed="false">Unentschieden</button><button type="button" data-wie="2" aria-pressed="false">Verloren</button></div>
				<ol data-liste><?php foreach ( array_slice( $dct_da, 0, $dct_zeigen ) as $dct_s ) { echo dct_ausgang_zeile( $dct_s, $dct_m ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
				<p class="ausgang__mehr"><button type="button" class="pfeil" data-mehr="<?php echo (int) $dct_zeigen; ?>" hidden>Alle zeigen</button></p>
			</div>
		</section>
			<?php
			$dct_q  = fn( $ab, $m ) => dct_ausgang_abstand( $m, $ab );
			$dct_v1 = $dct_q( 1, 45 );
			$dct_h1 = $dct_q( -1, 45 );
			$dct_v2 = $dct_q( 2, 45 );
			$dct_h2 = $dct_q( -2, 45 );
			?>
		<section class="ausgang__reicht" aria-labelledby="a-reicht">
			<div class="ausgang__reicht-kopf">
				<h2 class="ueberschrift" id="a-reicht">Ab wann reicht ein Vorsprung?</h2>
				<div>
					<p><?php echo esc_html( 'Mit einem Tor vorn ging Gladbach in ' . $dct_tsd( array_sum( $dct_v1 ) ) . ' Ligaspielen in die Pause und gewann ' . $dct_v1[0] . ' davon. Mit einem Tor hinten waren es ' . array_sum( $dct_h1 ) . ' Spiele, und ' . $dct_h1[0] . ' hat Gladbach noch gedreht.' ); ?></p>
					<p><?php echo esc_html( 'Zwei Tore sind viel mehr wert als eins: ' . $dct_v2[0] . ' von ' . array_sum( $dct_v2 ) . ' Spielen mit so einer Pausenführung gingen gut aus. Aus zwei Toren Rückstand zur Pause wurden in ' . array_sum( $dct_h2 ) . ' Versuchen nur ' . dct_ausgang_zahl( $dct_h2[0] ) . ' Siege.' ); ?></p>
				</div>
			</div>
			<ul class="ausgang__farben" aria-hidden="true"><li class="ist-s">am Ende gewonnen</li><li class="ist-u">unentschieden</li><li class="ist-n">verloren</li></ul>
			<ol class="ausgang__felder">
				<?php
				foreach ( dct_ausgang_abstaende() as $dct_ab => $dct_wort ) :
					$dct_lauf = dct_ausgang_verlauf( $dct_ab );
					$dct_von  = (int) array_key_first( $dct_lauf );
					?>
				<li>
					<h3><?php echo esc_html( $dct_wort ); ?></h3>
					<div class="ausgang__anteil" aria-hidden="true" style="--von:<?php echo (int) $dct_von; ?>"><svg viewBox="0 0 90 100" preserveAspectRatio="none"><?php echo dct_ausgang_baender( array_diff_key( $dct_lauf, array( 90 => 0 ) ), array( 'ist-s', 'ist-u', 'ist-n' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></svg></div>
					<p class="ausgang__achse" aria-hidden="true"><span>Anpfiff</span><span>Pause</span><span>90.</span></p>
					<dl>
						<?php foreach ( array( 45 => 'Zur Pause', 75 => 'Nach 75 Minuten', 85 => 'Nach 85 Minuten' ) as $dct_x => $dct_t ) : $dct_k = $dct_lauf[ $dct_x ]; ?>
						<div><dt><?php echo esc_html( $dct_t ); ?></dt><dd><?php echo esc_html( str_replace( array( 'weniger als 1 Prozent', ' Prozent' ), array( "<\u{a0}1\u{a0}%", "\u{a0}%" ), dct_ausgang_prozent( $dct_k[0], array_sum( $dct_k ) ) ) ); ?><span class="screen-reader-text"> gewonnen</span></dd></div>
						<?php endforeach; ?>
					</dl>
				</li>
				<?php endforeach; ?>
			</ol>
			<p class="klein">Die Zahlen sagen, wie oft Gladbach solche Spiele am Ende gewann. Wo das Feld links leer ist, stand es so früh in weniger als <?php echo (int) DCT_AUSGANG_QUOTE; ?> Spielen so.</p>
		</section>
			<?php
			$dct_gedreht  = dct_ausgang_spaet( true );
			$dct_verloren = dct_ausgang_spaet( false );
			$dct_acht     = count( array_filter( $dct_gedreht, fn( $s ) => $s['bis'] >= 80 ) );
			$dct_auf      = dct_ausgang_zwei( true );
			$dct_ab       = dct_ausgang_zwei( false );
			$dct_bilder   = array_filter( dct_ausgang_fotos(), fn( $f ) => isset( dct_lager()[ $f[0] ] ) );
			?>
		<section class="ausgang__spaet" aria-labelledby="a-spaet">
			<h2 class="ueberschrift" id="a-spaet"><?php echo esc_html( 1 === $dct_acht ? 'In den letzten zehn Minuten drehte Gladbach erst ein Ligaspiel' : ( $dct_acht ? 'In den letzten zehn Minuten drehte Gladbach erst ' . dct_zahlwort( $dct_acht ) . ' Ligaspiele' : 'So spät kippten Gladbachs Spiele' ) ); ?></h2>
			<p class="ausgang__dazu"><?php echo dct_mit_spielen( esc_html( dct_satzanfang( dct_zahlwort( count( $dct_auf ) ) ) . '-mal gewann Gladbach in der Liga nach zwei Toren Rückstand, zuletzt beim ' . $dct_auf[0]['tore'][0] . ':' . $dct_auf[0]['tore'][1] . ' ' . dct_gegen( $dct_auf[0] ) . ' am ' . wp_date( 'j. F Y', dct_minuten_zeit( $dct_auf[0]['tag'] ) ) . '. ' . dct_satzanfang( dct_zahlwort( count( $dct_ab ) ) ) . '-mal ging es andersherum, zuletzt beim ' . $dct_ab[0]['tore'][0] . ':' . $dct_ab[0]['tore'][1] . ' ' . dct_gegen( $dct_ab[0] ) . ' am ' . wp_date( 'j. F Y', dct_minuten_zeit( $dct_ab[0]['tag'] ) ) . '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- vorher escaped ?></p>
			<div class="ausgang__spalten">
				<?php foreach ( array( 'gedreht' => array( 'Am spätesten gedreht', 'So lange lag Gladbach hinten und gewann trotzdem', $dct_gedreht ), 'verspielt' => array( 'Am spätesten verspielt', 'So lange lag Gladbach vorn und verlor trotzdem', $dct_verloren ) ) as $dct_k => list( $dct_t, $dct_u, $dct_l ) ) : ?>
				<div class="ausgang__spalte ist-<?php echo esc_attr( $dct_k ); ?>">
					<h3><?php echo esc_html( $dct_t ); ?></h3>
					<p class="unterzeile"><?php echo esc_html( $dct_u ); ?></p>
					<?php if ( isset( $dct_bilder[ $dct_k ] ) ) : list( $dct_f, $dct_schnitt, $dct_vor ) = $dct_bilder[ $dct_k ]; ?>
					<figure><?php echo dct_foto_html( $dct_f, 'halb', $dct_schnitt ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_f, $dct_vor ? rtrim( dct_lager()[ $dct_f ]['t'], '.' ) . '. ' . $dct_vor . '.' : null ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
					<?php endif; ?>
					<ol><?php echo implode( '', array_map( 'dct_ausgang_eintrag', $dct_l ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
				</div>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="ausgang__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein"><?php echo esc_html( 'Bundesliga und zweite Liga seit 1965. Von ' . $dct_tsd( count( dct_trainer_spiele() ) ) . ' Ligaspielen kennen wir bei ' . $dct_tsd( $dct_alle ) . ' die Minute jedes Tores. Nachspielzeit zählt zur 45. und zur 90. Minute. Andere Quellen zählen manche Tore eine Minute früher oder später.' ); ?></p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
