<?php
/**
 * Seite „Rettungsrechner“: das Restprogramm zum Durchtippen, daneben alle früheren Spielzeiten.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_d       = dct_saison();
$dct_platz   = dct_platz( $dct_d );
$dct_wir     = $dct_platz ? $dct_d['tabelle'][ $dct_platz - 1 ] : null;
$dct_offen   = $dct_d && ( $dct_d['liga'] ?? 'bl1' ) === 'bl1' ? dct_ligaspiele( $dct_d, false ) : array();
$dct_grenzen = dct_grenzen();
$dct_jahre   = count( $dct_grenzen );
$dct_seit    = dct_zeit_name( array_key_first( $dct_grenzen ) );
$dct_ziel    = dct_ziel( $dct_grenzen );
$dct_n       = count( $dct_offen );
$dct_p       = dct_prognose();
$dct_paare   = $dct_p ? array_flip( array_map( fn( $r ) => $r[0] . '-' . $r[1], $dct_p['rest'] ) ) : array();
$dct_vorlagen = array_filter( array(
	'Wie Mainz 2020/21'    => dct_endspurt( 2020, 81, $dct_n ),
	'Wie Gladbach 2010/11' => dct_endspurt( 2010, DCT_VEREIN, $dct_n ),
) );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="rechner">
		<header class="titelkopf rechner__kopf">
				<h1><?php the_title(); ?></h1>
				<?php if ( $dct_wir && $dct_n ) : ?>
					<p class="titelkopf__satz"><?php echo esc_html( ( $dct_wir['spiele'] ? 'Borussia Mönchengladbach hat ' . dct_menge( $dct_wir['punkte'], 'Punkt', 'Punkte' ) . ' aus ' . dct_menge( $dct_wir['spiele'], 'Spiel', 'Spielen' ) : 'Die neue Saison beginnt bei null' ) . '. Tipp ' . ( 1 === $dct_n ? 'das letzte Spiel' : ( $dct_wir['spiele'] ? 'die restlichen ' : 'alle ' ) . "$dct_n Spiele" ) . ' durch und sieh, wie oft diese Punkte seit ' . $dct_seit . ' gereicht hätten.' ); ?></p>
				<?php else : ?>
					<p class="titelkopf__satz">Gerade gibt es nichts zu rechnen. Der Rechner ist wieder da, sobald Gladbach in der Bundesliga noch Spiele vor sich hat.</p>
				<?php endif; ?>
		</header>
		<?php if ( $dct_wir && $dct_n ) : ?>
			<form class="rechner__innen" data-punkte="<?php echo (int) $dct_wir['punkte']; ?>" data-seit="<?php echo esc_attr( $dct_seit ); ?>" data-ziel="<?php echo (int) $dct_ziel[0]; ?>"<?php echo $dct_p ? ' data-prognose="' . esc_attr( wp_json_encode( dct_prognose_daten( $dct_p ) ) ) . '"' : ''; ?> autocomplete="off">
				<div class="rechner__tafel">
				<div class="rechner__stand">
					<p class="rechner__zahl"><output><b><?php echo (int) $dct_wir['punkte']; ?></b> <span>Punkte</span></output></p>
					<p class="rechner__urteil" aria-live="polite"><?php echo esc_html( "Noch $dct_n Spiele offen." ); ?></p>
					<?php if ( $dct_p ) : ?><p class="rechner__prognose">Direkter Abstieg: <b><?php echo esc_html( dct_hundert( $dct_p['vereine'][ DCT_VEREIN ]['ab'] ) ); ?></b> Prozent<?php if ( dct_prognose_seite() ) : ?><a href="<?php echo esc_url( get_permalink( dct_prognose_seite() ) ); ?>">Wie die Rechnung geht</a><?php endif; ?></p><?php endif; ?>
				</div>
				<section class="rechner__frueher" aria-labelledby="r-frueher">
					<h2 id="r-frueher">So viele Punkte hatte der 15. am Ende</h2>
					<p class="unterzeile">Der 15. ist der Letzte, der sicher drinbleibt. Jedes Kästchen ist eine Spielzeit seit <?php echo esc_html( $dct_seit ); ?>, darunter stehen die Punkte.</p>
					<?php echo dct_grenzbild( $dct_grenzen, $dct_wir['punkte'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
					<ul class="grenze__legende"><li class="ist-drin">drin</li><li class="ist-relegation">Platz 16</li><li>abgestiegen</li></ul>
					<p class="rechner__ziel"><?php echo esc_html( "{$dct_ziel[0]} Punkte hätten in {$dct_ziel[1]} von $dct_jahre Spielzeiten direkt gereicht." . dct_ziel_satz( $dct_ziel[0] - $dct_wir['punkte'], $dct_n, $dct_wir['punkte'] / max( 1, $dct_wir['spiele'] ) ) ); ?></p>
				</section>
				</div>
				<section class="rechner__spiele" aria-labelledby="r-spiele">
					<h2 id="r-spiele">Dein Tipp</h2>
					<button type="button" class="archiv__leeren" data-leer>Leeren</button>
					<p class="unterzeile">S ist ein Sieg, U ein Unentschieden, N eine Niederlage. Oder übernimm einen Endspurt:</p>
					<p class="rechner__vorlagen mit-js">
						<?php foreach ( $dct_vorlagen as $dct_text => $dct_folge ) : ?><button type="button" data-folge="<?php echo esc_attr( $dct_folge ); ?>"><?php echo esc_html( $dct_text ); ?></button><?php endforeach; ?>
						<button type="button" data-heim>Alle Heimspiele gewinnen</button>
					</p>
					<ol class="tipps">
						<?php foreach ( $dct_offen as $dct_s ) : $dct_id = 't' . $dct_s['nummer']; ?>
							<li data-tag="<?php echo (int) $dct_s['nummer']; ?>"<?php echo $dct_s['heim'] ? ' data-heim' : ''; ?><?php $dct_paar = $dct_s['heim'] ? DCT_VEREIN . '-' . ( $dct_s['gegner_id'] ?? 0 ) : ( $dct_s['gegner_id'] ?? 0 ) . '-' . DCT_VEREIN; echo isset( $dct_paare[ $dct_paar ] ) ? ' data-spiel="' . (int) $dct_paare[ $dct_paar ] . '"' : ''; ?>><div role="group" aria-labelledby="<?php echo esc_attr( $dct_id ); ?>">
								<p id="<?php echo esc_attr( $dct_id ); ?>"><b><?php echo esc_html( $dct_s['gegner'] ); ?></b><small><?php echo esc_html( $dct_s['nummer'] . '. Spieltag, ' . ( $dct_s['heim'] ? 'zu Hause' : 'auswärts' ) ); ?></small></p>
								<?php foreach ( array( 'S' => 'Sieg', 'U' => 'Unentschieden', 'N' => 'Niederlage' ) as $dct_k => $dct_wort ) : ?>
									<label class="mit-js ist-<?php echo esc_attr( strtolower( $dct_k ) ); ?>" title="<?php echo esc_attr( $dct_wort ); ?>"><input type="radio" name="<?php echo esc_attr( $dct_id ); ?>" value="<?php echo esc_attr( $dct_k ); ?>" aria-label="<?php echo esc_attr( $dct_wort ); ?>"><span aria-hidden="true"><?php echo esc_html( $dct_k ); ?></span></label>
								<?php endforeach; ?>
							</div></li>
						<?php endforeach; ?>
					</ol>
					<p class="rechner__teilen"><button type="button" class="knopf" data-teilen hidden>Tipp teilen</button> <span role="status"></span></p>
				</section>
			</form>
			<?php
			$dct_gleich = dct_aehnliche( (int) $dct_wir['spiele'], (int) $dct_wir['punkte'] );
			$dct_drin   = count( array_filter( $dct_gleich, fn( $z ) => $z[4] <= 15 ) );
			if ( count( $dct_gleich ) >= 2 && $dct_wir['spiele'] >= 8 ) :
				$dct_erste = dct_zeit_name( dct_zeiten()['zeiten'][0]['jahr'] );
				?>
				<section class="aehnlich" aria-labelledby="r-aehnlich">
					<div class="aehnlich__innen">
						<h2 class="ueberschrift" id="r-aehnlich"><?php echo esc_html( dct_zahlwort( count( $dct_gleich ), true ) . ' Vereine starteten so schlecht, ' . ( $dct_drin ? ( 1 === $dct_drin ? 'einer blieb' : dct_zahlwort( $dct_drin ) . ' blieben' ) . ' drin' : 'keiner blieb direkt drin' ) ); ?></h2>
						<p class="unterzeile"><?php echo esc_html( 'Höchstens ' . dct_menge( (int) $dct_wir['punkte'], 'Punkt', 'Punkte' ) . ' nach ' . (int) $dct_wir['spiele'] . ' Spielen, Bundesliga seit ' . $dct_erste ); ?></p>
						<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Verein</th><th scope="col">Nach <?php echo (int) $dct_wir['spiele']; ?></th><th scope="col">Ende</th><th scope="col">Platz</th></tr></thead><tbody>
							<?php foreach ( array_slice( $dct_gleich, 0, 10 ) as $dct_z ) : ?>
								<tr<?php echo $dct_z[4] <= 15 ? ' class="ist-drin"' : ''; ?>><th scope="row"><?php echo esc_html( $dct_z[0] ); ?> <small><?php echo esc_html( dct_zeit_name( $dct_z[1] ) ); ?></small></th><td><?php echo (int) $dct_z[2]; ?></td><td><b><?php echo (int) $dct_z[3]; ?></b></td><td><?php echo (int) $dct_z[4]; ?></td></tr>
							<?php endforeach; ?>
						</tbody></table></div>
						<?php if ( count( $dct_gleich ) > 10 ) : ?><p class="klein">Die zehn mit den meisten Punkten am Ende.</p><?php endif; ?>
					</div>
				</section>
			<?php endif; ?>
			<div class="rechner__fuss">
				<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
				<h2 class="ueberschrift">So rechnen wir</h2>
				<p>„Drin“ heißt: mehr Punkte als der damalige 15. Den 16. zu überholen reicht nicht, denn wer von unten kommt, schiebt ihn nur einen Platz weiter und steht dann selbst dort. „Platz&nbsp;16“ heißt: mehr Punkte als der damalige 16., aber nicht mehr als der 15. Dafür gibt es seit 2008/09 die Relegation, davor stieg man auch als 16. ab.</p>
				<p>Bei gleich vielen Punkten zählen wir Gladbach dahinter. Dann entscheidet die Tordifferenz, und die steht bei <?php echo esc_html( ( $dct_wir['tore'] < $dct_wir['gegen'] ? '−' : '+' ) . abs( $dct_wir['tore'] - $dct_wir['gegen'] ) ); ?>. Der Rechner speichert nichts, dein Tipp steht nur in der Adresse dieser Seite.</p>
				<details class="rechner__liste klapp"><summary>Alle Spielzeiten als Tabelle</summary>
					<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Saison</th><th scope="col">Platz 15</th><th scope="col">Platz 16</th><th scope="col">Platz 17</th></tr></thead><tbody>
						<?php foreach ( array_reverse( $dct_grenzen, true ) as $dct_jahr => $dct_g ) : ?><tr><th scope="row"><?php echo esc_html( dct_zeit_name( $dct_jahr ) ); ?></th><td><?php echo (int) $dct_g[0]; ?></td><td><?php echo (int) $dct_g[1]; ?></td><td><?php echo (int) $dct_g[2]; ?></td></tr><?php endforeach; ?>
					</tbody></table></div>
				</details>
				<p class="klein"><?php echo dct_saison_stand( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>. Lizenz: <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>. <?php echo dct_zeiten_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
			</div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
