<?php
/**
 * Seite „Prognose“: wie oft Gladbach absteigt, wenn man den Rest der Saison 20.000-mal durchspielt.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_p = dct_prognose();
$dct_l = dct_liga( true );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="prognose">
		<?php
		if ( $dct_p ) :
			$dct_teile   = dct_prognose_jetzt( $dct_p );
			$dct_wir     = $dct_p['vereine'][ DCT_VEREIN ];
			$dct_tag     = dct_prognose_spieltag( $dct_p, $dct_l );
			$dct_rest    = dct_prognose_rest( $dct_p, $dct_l );
			$dct_verlauf = $dct_p['verlauf'];
			$dct_probe   = dct_prognose_probe( $dct_p['fertig'] );
			?>
		<div class="titelkopf prognose__kopf" data-prognose="<?php echo esc_attr( wp_json_encode( dct_prognose_daten( $dct_p ) ) ); ?>">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__fazit"><?php echo esc_html( dct_prognose_satz( $dct_p ) ); ?></p>
				<p class="titelkopf__satz"><?php echo esc_html( dct_prognose_stand( $dct_p ) . ' Dafür haben wir ' . ( $dct_p['gespielt'] ? 'die restlichen ' : 'alle ' ) . count( $dct_p['rest'] ) . ' Ligaspiele ' . number_format( DCT_LAEUFE, 0, ',', '.' ) . '-mal durchgespielt.' ); ?></p>
				<p class="prognose__knopf"><button type="button" class="mit-js" data-bild>Als Bild teilen</button><?php echo dct_spieltag_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			</header>
			<?php echo dct_prognose_bild( $dct_teile ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>

		<?php if ( $dct_tag['wichtig'] ) : ?>
		<section class="halten" aria-labelledby="p-halten">
			<div class="halten__kopf">
				<h2 class="ueberschrift" id="p-halten"><?php echo esc_html( 'Wem du am ' . $dct_p['tag'] . '. Spieltag die Daumen drückst' ); ?></h2>
				<p>Unter jedem Ausgang steht, in wie vielen von 100 Fällen Gladbach dann direkt absteigt. Je kleiner die Zahl, desto besser, Grün hilft am meisten. <span class="nur-js mit-js">Jede Zahl gilt für dieses eine Spiel. Tipp mehrere an, dann rechnet die Leiste sie zusammen.</span></p>
			</div>
			<div class="halten__stand mit-js" aria-live="polite"><p><b data-wert><?php echo esc_html( dct_hundert( $dct_wir['ab'] ) ); ?></b> <span data-text>von 100 Fällen enden im direkten Abstieg</span></p><button type="button" data-bild hidden>Teilen</button><button type="button" data-leer hidden>Leeren</button></div>
			<ol<?php echo 0 === ( count( $dct_tag['wichtig'] ) - 1 ) % 2 && ( count( $dct_tag['wichtig'] ) - 1 ) % 3 ? ' class="zu-zweit"' : ''; ?>>
				<?php foreach ( $dct_tag['wichtig'] as $dct_s ) : ?>
				<li data-spiel="<?php echo (int) $dct_s['nr']; ?>"<?php echo $dct_s['wir'] ? ' class="ist-wir"' : ''; ?>><div role="group" aria-label="<?php echo esc_attr( $dct_s['heim'] . ' gegen ' . $dct_s['gast'] ); ?>">
					<?php foreach ( array( $dct_s['heim'], 'Remis', $dct_s['gast'] ) as $dct_o => $dct_wort ) : ?><button type="button" aria-pressed="false" data-aus="<?php echo (int) $dct_o; ?>" class="<?php $dct_um = (int) round( $dct_s['werte'][ $dct_o ] * 100 ) <=> (int) round( $dct_wir['ab'] * 100 ); echo ( $dct_um < 0 ? 'hilft' : ( $dct_um ? 'schadet' : 'gleich' ) ) . ( $dct_o === $dct_s['gut'] ? ' ist-gut' : '' ); ?>" disabled><span><?php echo esc_html( $dct_wort ); ?></span><b><?php echo esc_html( dct_hundert( $dct_s['werte'][ $dct_o ] ) ); ?></b><small><?php echo esc_html( dct_prognose_abstand( $dct_s['werte'][ $dct_o ], $dct_wir['ab'] ) ); ?></small></button><?php endforeach; ?>
				</div></li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $dct_tag['egal'] ) : ?><p class="klein"><?php echo esc_html( 'Für Gladbach fast egal: ' . dct_aufzaehlung( array_map( fn( $s ) => $s['heim'] . ' gegen ' . $s['gast'], $dct_tag['egal'] ) ) . '.' ); ?></p><?php endif; ?>
		</section>
		<?php endif; ?>

		<?php
		if ( count( $dct_verlauf ) > 1 ) :
			$dct_erster = reset( $dct_verlauf );
			$dct_start  = array_key_first( $dct_verlauf );
			$dct_andere = dct_prognose_vergleich( $dct_p );
			// Mitten im Spieltag steht oben schon die neue Zahl, die Kurve endet aber beim letzten ganzen Spieltag.
			$dct_bis    = dct_hundert( end( $dct_verlauf )[0] ) === dct_hundert( $dct_wir['ab'] ) ? 'jetzt' : 'nach dem ' . array_key_last( $dct_verlauf ) . '. Spieltag';
			?>
		<section class="weg100" aria-labelledby="p-weg">
			<h2 class="ueberschrift" id="p-weg"><?php echo esc_html( ( 0 === $dct_start ? 'Vor der Saison ' : 'Nach dem ' . $dct_start . '. Spieltag ' ) . dct_hundert( $dct_erster[0] ) . ' von 100, ' . $dct_bis . ' ' . dct_hundert( end( $dct_verlauf )[0] ) ); ?></h2>
			<p class="unterzeile">Wie oft Gladbach direkt absteigt, vor der Saison und nach jedem Spieltag</p>
			<?php echo dct_weg100( $dct_verlauf ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<?php if ( $dct_andere ) : ?>
			<p class="weg100__opta"><?php echo esc_html( 'Zum Vergleich: Das Modell von Opta ließ Gladbach ' . ( $dct_andere['tag'] ? 'nach dem ' . $dct_andere['tag'] . '. Spieltag' : 'vor dem ersten Spieltag' ) . ' in ' . dct_hundert( $dct_andere['ab'] ) . ' von 100 Fällen direkt absteigen, unsere Rechnung in ' . dct_hundert( $dct_andere['wir'] ) . '.' ); ?> Quelle: <a href="<?php echo esc_url( $dct_andere['link'] ); ?>" rel="noopener">Opta bei <?php echo esc_html( preg_replace( '/^www\./', '', (string) wp_parse_url( $dct_andere['link'], PHP_URL_HOST ) ) ); ?></a>.</p>
			<?php endif; ?>
		</section>
		<?php endif; ?>

		<?php
		if ( $dct_rest ) :
			$dct_spannen = array_map( fn( $s ) => $s['nieder'] - $s['sieg'], $dct_rest );
			$dct_top     = $dct_rest[ array_search( max( $dct_spannen ), $dct_spannen, true ) ];
			// Gerundet gleichauf? Dann nennt die Überschrift alle.
			$dct_gerund  = fn( $s ) => round( $s['nieder'] * 100 ) - round( $s['sieg'] * 100 );
			$dct_gleich  = array_values( array_filter( $dct_rest, fn( $s ) => $dct_gerund( $s ) === $dct_gerund( $dct_top ) ) );
			$dct_satz    = 'Gewinnt Gladbach am ' . $dct_top['tag'] . '. Spieltag gegen ' . dct_gegner_den( $dct_top['gegner'] ) . ', sinkt der Wert auf ' . dct_hundert( $dct_top['sieg'] ) . '. Nach einer Niederlage wären es ' . dct_hundert( $dct_top['nieder'] ) . '.';
			$dct_titel   = 'Am meisten hängt am Spiel ' . dct_gegen( $dct_top );
			if ( count( $dct_gleich ) > 1 && count( $dct_gleich ) < 7 ) {
				$dct_wer   = array_count_values( array_map( fn( $s ) => dct_gegner_den( $s['gegner'] ), $dct_gleich ) );
				$dct_wer   = array_map( fn( $n, $k ) => $n . ( $k > 1 ? ' (zweimal)' : '' ), array_keys( $dct_wer ), $dct_wer );
				$dct_titel = 'An ' . dct_zahlwort( count( $dct_gleich ) ) . ' Spielen hängt am meisten';
				$dct_satz  = 'Gegen ' . dct_aufzaehlung( $dct_wer ) . ' liegen zwischen Sieg und Niederlage jeweils ' . (int) $dct_gerund( $dct_top ) . ' Prozentpunkte.';
			}
			// Gerechnet wird mit den gerundeten Werten, die auf den Punkten stehen. Gleiche Zahlen stehen so genau untereinander.
			$dct_von     = round( min( array_column( $dct_rest, 'sieg' ) ) * 100 );
			$dct_bis     = round( max( array_column( $dct_rest, 'nieder' ) ) * 100 );
			// Oben stehen die Spiele, von denen die Überschrift spricht, sonst die ersten fünf. Der Rest klappt auf.
			$dct_reihe = $dct_spannen;
			arsort( $dct_reihe );
			$dct_oben  = array_slice( array_keys( $dct_reihe ), 0, count( $dct_rest ) > 7 ? 5 : 7 );
			if ( count( $dct_rest ) > 7 && count( $dct_gleich ) > 1 && count( $dct_gleich ) < 7 ) {
				$dct_oben = array_keys( array_filter( $dct_rest, fn( $s ) => in_array( $s, $dct_gleich, true ) ) );
			}
			$dct_teil  = array( array_intersect_key( $dct_rest, array_flip( $dct_oben ) ), array_diff_key( $dct_rest, array_flip( $dct_oben ) ) );
			$dct_x     = fn( $w ) => round( ( round( $w * 100 ) - $dct_von ) / max( 1, $dct_bis - $dct_von ) * 100, 2 );
			?>
		<section class="hanteln" aria-labelledby="p-rest">
			<div>
				<h2 class="ueberschrift" id="p-rest"><?php echo esc_html( 1 === count( $dct_rest ) ? 'Das letzte Spiel' : $dct_titel ); ?></h2>
				<p><?php echo esc_html( $dct_satz ); ?></p>
				<p class="hanteln__legende"><span>nach einem Sieg</span><span>nach einer Niederlage</span></p>
			</div>
			<div class="hanteln__spiele">
			<?php foreach ( array_filter( $dct_teil ) as $dct_k => $dct_liste ) : ?>
			<?php echo $dct_k ? '<details><summary>' . esc_html( 'Die anderen ' . count( $dct_liste ) . ' Spiele' ) . '</summary>' : ''; ?>
			<ol>
				<?php foreach ( $dct_liste as $dct_s ) : ?>
				<li<?php echo in_array( $dct_s, $dct_gleich, true ) ? ' class="ist-top"' : ''; ?>><p><b><?php echo esc_html( $dct_s['gegner'] ); ?></b><small><?php echo (int) $dct_s['tag']; ?>. Spieltag<span>, <?php echo $dct_s['heim'] ? 'zu Hause' : 'auswärts'; ?></span></small></p><div style="--s:<?php echo esc_attr( $dct_x( $dct_s['sieg'] ) ); ?>;--n:<?php echo esc_attr( $dct_x( $dct_s['nieder'] ) ); ?>"><i><span class="screen-reader-text">Nach einem Sieg </span><?php echo esc_html( dct_hundert( $dct_s['sieg'] ) ); ?></i><i><span class="screen-reader-text">, nach einer Niederlage </span><?php echo esc_html( dct_hundert( $dct_s['nieder'] ) ); ?></i></div></li>
				<?php endforeach; ?>
			</ol>
			<?php echo $dct_k ? '</details>' : ''; ?>
			<?php endforeach; ?>
			</div>
		</section>
		<?php endif; ?>

		<?php
		$dct_programm = dct_prognose_programm( $dct_p, $dct_l );
		if ( $dct_programm ) :
			list( $dct_titel, $dct_satz ) = dct_prognose_programm_text( $dct_programm );
			?>
		<section class="programm" aria-labelledby="p-programm">
			<div class="programm__kopf">
				<h2 class="ueberschrift" id="p-programm"><?php echo esc_html( $dct_titel ); ?></h2>
				<p><?php echo esc_html( $dct_satz ); ?></p>
				<ul class="programm__legende" aria-hidden="true"><li class="ist-schwer">schwer</li><li class="ist-mittel">mittel</li><li class="ist-leichter">leichter</li></ul>
			</div>
			<ol class="programm__liste">
				<?php foreach ( $dct_programm as $dct_z ) : ?>
				<li<?php echo DCT_VEREIN === $dct_z['id'] ? ' class="ist-wir"' : ''; ?>>
					<h3><?php echo esc_html( $dct_z['name'] ); ?></h3>
					<p><b><?php echo esc_html( number_format( $dct_z['punkte'], 1, ',', '' ) ); ?></b> Punkte</p>
					<ol>
						<?php foreach ( $dct_z['spiele'] as $dct_s ) : ?>
						<li class="ist-<?php echo esc_attr( $dct_s['art'] ); ?>"><b><?php echo esc_html( $dct_s['gegner'] ); ?></b><small><?php echo $dct_s['heim'] ? 'zu Hause' : 'auswärts'; ?></small><span class="screen-reader-text">, <?php echo esc_html( $dct_s['art'] ); ?></span></li>
						<?php endforeach; ?>
					</ol>
				</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php endif; ?>

		<div class="prognose__rest">
			<section aria-labelledby="p-tabelle">
				<h2 class="ueberschrift" id="p-tabelle">So endet die Saison im Schnitt</h2>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col"><abbr title="Platz" aria-hidden="true">Pl.</abbr><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col"><abbr title="Punkte" aria-hidden="true">Pkt.</abbr><span class="screen-reader-text">Punkte</span></th><th scope="col"><abbr title="Relegation, in 100 Fällen" aria-hidden="true">Rel.</abbr><span class="screen-reader-text">Relegation, in 100 Fällen</span></th><th scope="col"><abbr title="Direkter Abstieg, in 100 Fällen" aria-hidden="true">Abstieg</abbr><span class="screen-reader-text">Direkter Abstieg, in 100 Fällen</span></th></tr></thead><tbody>
					<?php
					$dct_alle = $dct_p['vereine'];
					uasort( $dct_alle, fn( $a, $b ) => $b['punkte'] <=> $a['punkte'] );
					$dct_i = 0;
					foreach ( $dct_alle as $dct_id => $dct_v ) :
						?>
					<tr<?php echo DCT_VEREIN === $dct_id ? ' class="ist-wir"' : ''; ?>><td><?php echo (int) ++$dct_i; ?></td><th scope="row"><?php echo esc_html( $dct_l['vereine'][ $dct_id ] ?? '' ); ?></th><td><b><?php echo (int) round( $dct_v['punkte'] ); ?></b></td><td><?php echo esc_html( $dct_v['relegation'] > 0 ? str_replace( array( 'unter ', 'über ' ), array( '<', '>' ), dct_hundert( $dct_v['relegation'] ) ) : '0' ); ?></td><td><?php echo esc_html( $dct_v['ab'] > 0 ? str_replace( array( 'unter ', 'über ' ), array( '<', '>' ), dct_hundert( $dct_v['ab'] ) ) : '0' ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
				<p class="klein">Rel. steht für die Relegation. Sie und der direkte Abstieg gelten für 100 Fälle.</p>
			</section>
			<?php
			if ( $dct_probe && $dct_probe['liste'] && $dct_teile[0] >= 25 ) :
				$dct_n     = count( $dct_probe['liste'] );
				$dct_unten = array_filter( $dct_probe['liste'], fn( $z ) => $z[3] > 16 );
				$dct_davon = array_filter( $dct_probe['liste'], fn( $z ) => $z[3] < 17 );
				$dct_zahl  = count( $dct_davon );
				?>
			<section class="probe" aria-labelledby="p-probe">
				<h2 class="ueberschrift" id="p-probe"><?php echo esc_html( $dct_zahl ? ( 1 === $dct_zahl ? 'Einer' : dct_zahlwort( $dct_zahl, true ) ) . ' von ' . $dct_n . ( 1 === $dct_zahl ? ' hat' : ' haben' ) . ' es noch gedreht' : 'Gedreht hat es bisher keiner' ); ?></h2>
				<p><?php echo esc_html( 'Seit ' . dct_zeit_name( $dct_probe['von'] ) . ( 1 === $dct_n ? ' gab es einen Verein, für den' : ' gab es ' . dct_zahlwort( $dct_n ) . ' Vereine, für die' ) . ' unsere Rechnung nach dem ' . $dct_p['fertig'] . '. Spieltag in mehr als 50 von 100 Fällen den direkten Abstieg sah.' . ( $dct_unten ? ' ' . dct_zahlwort( count( $dct_unten ), true ) . ( 1 === $dct_n ? ' stieg' : ' von ihnen ' . ( 1 === count( $dct_unten ) ? 'stieg' : 'stiegen' ) ) . ' wirklich direkt ab.' : '' ) ); ?></p>
				<?php foreach ( array( array( $dct_davon, 'ist-drin', 'Kamen davon' ), array( $dct_unten, '', 'Stiegen ab' ) ) as list( $dct_liste, $dct_klasse, $dct_wort ) ) : ?>
					<?php if ( $dct_liste ) : ?>
				<h3><?php echo esc_html( $dct_wort ); ?></h3>
				<ul<?php echo $dct_klasse ? ' class="' . esc_attr( $dct_klasse ) . '"' : ''; ?>>
						<?php foreach ( $dct_liste as $dct_z ) : ?><li><b><?php echo (int) $dct_z[2]; ?></b><span><?php echo esc_html( $dct_z[1] ); ?><small><?php echo esc_html( dct_zeit_name( $dct_z[0] ) . ', Platz ' . $dct_z[3] ); ?></small></span></li><?php endforeach; ?>
				</ul>
					<?php endif; ?>
				<?php endforeach; ?>
			</section>
			<?php endif; ?>
		</div>

		<section class="prognose__weg" aria-labelledby="p-methode">
			<h2 class="ueberschrift" id="p-methode">So rechnen wir</h2>
			<div>
				<div class="entry-content pokale__text">
					<?php if ( trim( get_the_content() ) !== '' ) : ?>
						<?php the_content(); ?>
					<?php else : ?>
						<p>Jeder Verein bekommt einen Wert für den Angriff und einen für die Abwehr. Beide kommen aus den Toren dieser Saison und zu einem Teil aus der vorigen. Daraus folgt für jedes offene Spiel, wie viele Tore beide Seiten im Schnitt schießen. Den Rest macht der Zufall, <?php echo esc_html( number_format( DCT_LAEUFE, 0, ',', '.' ) ); ?>-mal. Verletzungen, Transfers und Trainerwechsel kennt die Rechnung nicht.</p>
					<?php endif; ?>
					<?php if ( $dct_probe ) : ?><p><?php echo esc_html( 'Geprüft haben wir das an allen Bundesliga-Spielzeiten von ' . dct_zeit_name( $dct_probe['von'] ) . ' bis ' . dct_zeit_name( $dct_probe['bis'] ) . '. Vereine, denen sie ein Risiko von 20 bis 40 Prozent gab, im Schnitt ' . $dct_probe['mitte'][0] . ', stiegen zu ' . $dct_probe['mitte'][1] . ' Prozent tatsächlich ab.' ); ?></p><?php endif; ?>
				</div>
				<p class="klein"><?php echo dct_saison_stand( dct_saison() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>. Lizenz: <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>. Rechnung: Fohlendaten.</p>
			</div>
			<?php echo dct_wege( array( array( dct_rechner_link(), 'Restprogramm tippen' ), array( dct_seite_url( 'spieltag' ), 'Spieltag live' ), array( dct_seite_url( 'saison' ), 'Alle Spiele und die ganze Tabelle' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<?php
		else :
			// Nach dem letzten Spieltag steht hier die Antwort und wie die Zahl über die Saison gelaufen ist.
			$dct_d       = dct_saison();
			$dct_platz   = dct_platz( $dct_d );
			$dct_fertig  = ( $dct_d['liga'] ?? 'bl1' ) === 'bl1' && dct_saison_fertig( $dct_d );
			$dct_alt     = get_option( 'dct_prognose' );
			$dct_verlauf = $dct_fertig && is_array( $dct_alt ) && ( $dct_alt['jahr'] ?? 0 ) === $dct_d['jahr'] ? ( $dct_alt['verlauf'] ?? array() ) : array();
			$dct_erster  = reset( $dct_verlauf );
			?>
		<div class="titelkopf"><header>
			<h1><?php the_title(); ?></h1>
			<?php if ( $dct_fertig ) : ?>
			<p class="titelkopf__fazit"><?php echo esc_html( $dct_platz < 16 ? "Nein, Gladbach wird $dct_platz." : ( 16 === $dct_platz ? 'Platz 16, das heißt Relegation.' : "Ja, Gladbach wird $dct_platz." ) ); ?></p>
			<p class="titelkopf__satz"><?php echo esc_html( 'Die Saison ' . dct_zeit_name( $dct_d['jahr'] ) . ' ist gespielt, ' . dct_menge( $dct_d['tabelle'][ $dct_platz - 1 ]['punkte'], 'Punkt', 'Punkte' ) . ' sind es geworden. Sobald der neue Spielplan steht, rechnen wir hier weiter.' ); ?></p>
			<?php else : ?>
			<p class="titelkopf__satz">Gerade gibt es nichts zu rechnen. Sobald Gladbach in der Bundesliga wieder Spiele vor sich hat, steht hier die neue Rechnung.</p>
			<?php endif; ?>
		</header></div>
			<?php if ( count( $dct_verlauf ) > 1 && 0 === array_key_first( $dct_verlauf ) ) : ?>
		<section class="weg100" aria-labelledby="p-weg">
			<h2 class="ueberschrift" id="p-weg"><?php echo esc_html( 'Vor der Saison waren es ' . dct_hundert( $dct_erster[0] ) . ' von 100' ); ?></h2>
			<p class="unterzeile">Wie oft Gladbach direkt absteigt, vor der Saison und nach jedem Spieltag</p>
				<?php echo dct_weg100( $dct_verlauf ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
			<?php endif; ?>
		<div class="prognose__weg prognose__weg--kurz"><?php echo dct_wege( array( array( dct_seite_url( 'saison' ), 'Alle Spiele und die ganze Tabelle' ), array( dct_seite_url( 'abpfiff' ), 'Wann müsste Schluss sein?' ), array( dct_seite_url( 'spielzeiten' ), 'Alle Spielzeiten seit 1904' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
