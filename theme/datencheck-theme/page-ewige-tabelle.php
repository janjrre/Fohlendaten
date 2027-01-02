<?php
/**
 * Seite „Ewige Tabelle“: Gladbachs Weg durch alle Bundesligajahre, der Vergleich mit jedem anderen Verein und die ganze Tabelle.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_ewig();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="ewig">
		<?php
		if ( $dct_alle ) :
			$dct_bis    = array_key_last( $dct_alle );
			$dct_von    = array_key_first( $dct_alle );
			$dct_jetzt  = $dct_alle[ $dct_bis ];
			$dct_wir    = $dct_jetzt['Gladbach'];
			$dct_laeuft = dct_ewig_laeuft();
			$dct_weg    = dct_ewig_abstand( DCT_EWIG_GEGNER );
			$dct_liga   = dct_ewig_saisons()[ $dct_bis ];
			$dct_meiste = reset( $dct_jetzt )[1];
			$dct_teilt  = dct_duell_url( DCT_EWIG_GEGNER );
			$dct_gefahr = dct_ewig_gefahr();
			$dct_neu    = array_keys( array_diff_key( $dct_jetzt, $dct_alle[ $dct_bis - 1 ] ) );
			?>
		<div class="ewig__kopf" data-ewig>
			<script type="application/json"><?php echo wp_json_encode( dct_ewig_daten(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Jedes Bundesligaspiel seit 1963 in einer Tabelle, drei Punkte für jeden Sieg. Gladbach kam zwei Jahre später dazu und ist heute ' . dct_platz_wort( $dct_wir[0], 0 ) . ' von ' . count( $dct_jetzt ) . '.' ); ?></p>
			</header>
			<div class="ewig__buehne">
				<section class="ewig__bild" aria-labelledby="e-bild">
					<h2 id="e-bild"><?php echo esc_html( 'Von Platz ' . $dct_alle[ $dct_von ]['Gladbach'][0] . ' auf Platz ' . $dct_wir[0] ); ?></h2>
					<p class="screen-reader-text"><?php echo esc_html( dct_ewig_worte() ); ?></p>
					<div class="ewig__feld">
						<div class="ewig__linien"><?php echo dct_ewig_bild(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
						<ol class="ewig__namen" aria-label="Die ersten <?php echo (int) DCT_EWIG_ZEIGT; ?> heute">
							<?php foreach ( array_slice( $dct_jetzt, 0, DCT_EWIG_ZEIGT, true ) as $dct_name => $dct_z ) : ?>
							<li><?php if ( 'Gladbach' === $dct_name ) : ?><b><span><?php echo (int) $dct_z[0]; ?></span> Gladbach</b><?php else : ?><button type="button" data-wer="<?php echo esc_attr( dct_duell_kurz( $dct_name ) ); ?>" aria-pressed="<?php echo DCT_EWIG_GEGNER === $dct_name ? 'true' : 'false'; ?>"><span><?php echo (int) $dct_z[0]; ?></span> <?php echo esc_html( $dct_name ); ?></button><?php endif; ?></li>
							<?php endforeach; ?>
						</ol>
						<p class="ewig__zeit" aria-hidden="true"><?php for ( $dct_j = $dct_von; $dct_j < $dct_bis; $dct_j += 0 === $dct_j % 10 ? 10 : 10 - $dct_j % 10 ) : ?><?php if ( $dct_j === $dct_von || $dct_j - $dct_von > 9 ) : ?><span style="left:<?php echo esc_attr( $dct_j === $dct_von ? 0 : round( ( $dct_j - $dct_von - 1 ) / ( $dct_bis - $dct_von ) * 100, 2 ) ); ?>%"><?php echo (int) ( $dct_j === $dct_von ? $dct_j + 1 : $dct_j ); ?></span><?php endif; ?><?php endfor; ?></p>
					</div>
				</section>
				<section class="ewig__stand" aria-labelledby="e-stand">
					<p class="ewig__wahl mit-js"><label for="e-wer">Gladbach und</label> <select id="e-wer" data-vereine><?php foreach ( dct_ewig_vereine() as $dct_name ) : ?><option value="<?php echo esc_attr( dct_duell_kurz( $dct_name ) ); ?>"<?php selected( $dct_name, DCT_EWIG_GEGNER ); ?>><?php echo esc_html( $dct_name ); ?></option><?php endforeach; ?></select></p>
					<div aria-live="polite">
						<h2 id="e-stand"><?php echo esc_html( dct_ewig_titel( DCT_EWIG_GEGNER, end( $dct_weg ) ) ); ?></h2>
						<p class="ewig__text"><?php echo esc_html( dct_ewig_text( DCT_EWIG_GEGNER ) ); ?></p>
					</div>
					<div class="ewig__verlauf">
						<p class="ewig__was"><span class="ist-vorn">Gladbach vorn</span> <span class="ist-hinten">dahinter</span></p>
						<div class="ewig__saeulenfeld"><?php echo dct_ewig_saeulen( DCT_EWIG_GEGNER ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
						<p class="ewig__enden" aria-hidden="true"><span><?php echo (int) $dct_von + 1; ?></span><span><?php echo $dct_laeuft ? 'heute' : (int) $dct_bis + 1; ?></span></p>
					</div>
					<p class="ewig__mehr"><?php if ( $dct_teilt ) : ?><a href="<?php echo esc_url( $dct_teilt ); ?>" data-duell>Alle Spiele gegen <?php echo esc_html( dct_gegner_den( DCT_EWIG_GEGNER ) ); ?></a> <?php endif; ?><button type="button" class="mit-js" data-bild>Als Bild teilen</button> <button type="button" class="mit-js" data-link>Link kopieren</button></p>
					<p class="ewig__status" role="status"></p>
				</section>
			</div>
		</div>
		<section class="ewig__jahre" aria-labelledby="e-jahre">
			<h2 class="ueberschrift" id="e-jahre">Sechs Sommer, in denen sich etwas verschob</h2>
			<ol>
				<?php
				foreach ( dct_ewig_geschichten() as $dct_j => list( $dct_t, $dct_text, $dct_foto, $dct_ab ) ) :
					$dct_war = array();
					$dct_url = dct_spielzeit_url( $dct_j );
					$dct_da  = isset( dct_lager()[ $dct_foto ] );
					?>
				<li<?php echo $dct_da ? ' class="hat-foto"' : ''; ?>>
					<p class="ewig__sommer"><b><?php echo (int) $dct_j + 1; ?></b> <span>Platz <?php echo (int) dct_ewig_platz( $dct_j ); ?></span></p>
					<h3><?php echo esc_html( $dct_t ); ?></h3>
					<p><?php echo dct_namen_absatz( esc_html( $dct_text ), $dct_war, array( 'Udo Lattek' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped, die Funktion setzt nur Links ?></p>
					<?php if ( $dct_url ) : ?><p class="ewig__ganz"><a href="<?php echo esc_url( $dct_url ); ?>">Gladbachs Saison <?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></a></p><?php endif; ?>
					<?php if ( $dct_da ) : ?><figure><?php echo dct_foto_html( $dct_foto, 'mittel-breit', $dct_ab ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
				</li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php
			$dct_reihe = $dct_gefahr ? dct_ewig_abstieg() : array();
			if ( $dct_reihe ) :
				$dct_erste = array_key_first( $dct_reihe );
				$dct_lang  = max( array_column( $dct_reihe, 2 ) );
				?>
		<section class="ewig__abstieg" aria-labelledby="e-abstieg">
			<div>
				<h2 class="ueberschrift" id="e-abstieg"><?php echo esc_html( 'Ohne Bundesliga hält Platz ' . $dct_wir[0] . ' ' . ( 1 === $dct_reihe[ $dct_erste ][2] ? 'ein Jahr' : dct_zahlwort( $dct_reihe[ $dct_erste ][2] ) . ' Jahre' ) ); ?></h2>
				<p><?php echo esc_html( 'In der Saison ' . dct_zeit_name( $dct_bis ) . ' ist Gladbach gerade ' . dct_platz_wort( $dct_gefahr ) . '. Nach einem Abstieg blieben alle Punkte in der ewigen Tabelle stehen, es kämen nur keine neuen dazu. So lange bräuchten die Verfolger, bis sie vorbei wären.' ); ?></p>
				<p class="klein">Gerechnet mit dem, was jeder Verein in den letzten zehn Jahren pro Bundesligasaison geholt hat.</p>
			</div>
			<ol>
				<?php foreach ( $dct_reihe as $dct_name => list( $dct_fehlt, $dct_schnitt, $dct_dauer ) ) : ?>
				<li><b><?php echo esc_html( $dct_name ); ?></b><span class="ewig__dauer" aria-hidden="true"><i style="width:<?php echo esc_attr( round( $dct_dauer / $dct_lang * 100, 1 ) ); ?>%"></i></span><strong><?php echo esc_html( dct_menge( $dct_dauer, 'Jahr', 'Jahre' ) ); ?></strong><small><?php echo esc_html( dct_menge( $dct_fehlt, 'Punkt', 'Punkte' ) . ' zurück, holt ' . $dct_schnitt . ' pro Jahr' ); ?></small></li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php endif; ?>
		<section class="ewig__tafel" aria-labelledby="e-tafel" data-tafel>
			<h2 class="ueberschrift" id="e-tafel">Alle <?php echo count( $dct_jetzt ); ?> Vereine</h2>
			<p class="unterzeile"><?php echo esc_html( ( $dct_laeuft ? 'Die laufende Saison ist schon mitgezählt.' : 'Stand nach der Saison ' . dct_zeit_name( $dct_bis ) . '.' ) . ' Fett steht, wer gerade in der Bundesliga spielt.' . ( $dct_laeuft && $dct_neu ? ' Zum ersten Mal dabei: ' . dct_aufzaehlung( $dct_neu ) . '.' : '' ) ); ?></p>
			<div class="rolle"><table>
				<thead><tr><th scope="col"><abbr title="Platz" aria-hidden="true">Pl.</abbr><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col">Jahre</th><th scope="col" class="ist-lang">Spiele</th><th scope="col" class="ist-lang">Tore</th><th scope="col" aria-sort="descending"><span>Punkte</span></th><th scope="col"><span>je Spiel</span></th></tr></thead>
				<tbody>
					<?php
					foreach ( $dct_jetzt as $dct_name => list( $dct_p, $dct_punkte, $dct_spiele, $dct_tore, $dct_gegen, $dct_dabei ) ) :
						$dct_url = dct_duell_url( $dct_name );
						?>
					<tr class="<?php echo 'Gladbach' === $dct_name ? 'ist-wir' : ( isset( $dct_liga[ $dct_name ] ) ? 'ist-dabei' : 'ist-weg' ); ?>"><td><?php echo (int) $dct_p; ?></td><th scope="row"><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( $dct_name ) . '</a>' : esc_html( $dct_name ); ?></th><td><?php echo (int) $dct_dabei; ?></td><td class="ist-lang"><?php echo esc_html( dct_ewig_zahl( $dct_spiele ) ); ?></td><td class="ist-lang"><?php echo (int) $dct_tore . ':' . (int) $dct_gegen; ?></td><td class="ewig__p" data-w="<?php echo (int) $dct_punkte; ?>"><b><?php echo esc_html( dct_ewig_zahl( $dct_punkte ) ); ?></b><i style="--w:<?php echo esc_attr( round( $dct_punkte / $dct_meiste, 4 ) ); ?>" aria-hidden="true"></i></td><td data-w="<?php echo esc_attr( round( $dct_punkte / max( 1, $dct_spiele ), 4 ) ); ?>"><?php echo esc_html( number_format( $dct_punkte / max( 1, $dct_spiele ), 2, ',', '' ) ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table></div>
		</section>
		<section class="ewig__quelle" aria-labelledby="e-quelle">
			<h2 class="ueberschrift" id="e-quelle">So haben wir gerechnet</h2>
			<p>Bis 1995 gab es für einen Sieg zwei Punkte. Damit alle Jahre gleich viel zählen, bekommt hier jeder Sieg drei. Die Tabellen stammen von RSSSF, aus engsoccerdata und seit 2008 von OpenLigaDB, die laufende Saison auch.</p>
			<p>Punktabzüge gelten: vier für Dresden 1993/94, zwei für Frankfurt 1999/2000, drei für Kaiserslautern 2003/04. Bielefelds Saison 1971/72 zählt nach dem Bundesliga-Skandal gar nicht. Duisburg hieß am Anfang Meiderich, es ist derselbe Verein.</p>
			<?php if ( $dct_laeuft ) : ?><p class="klein"><?php echo dct_saison_stand( dct_saison() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php endif; ?>
		</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
