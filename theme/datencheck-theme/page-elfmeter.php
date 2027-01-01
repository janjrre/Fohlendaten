<?php
/**
 * Seite „Vom Punkt“: alle verwandelten Elfmeter seit 1965 in einem Tor, die verschossenen darüber, die Schützen, die spätesten und der Vergleich mit den Gegnern.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_liste = dct_vompunkt_liste();
$dct_leute = dct_vompunkt_schuetzen();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="vompunkt">
		<?php
		if ( count( $dct_liste ) > 50 ) :
			$dct_drin   = count( array_filter( $dct_liste, fn( $e ) => $e['drin'] ) );
			$dct_fehl   = count( $dct_liste ) - $dct_drin;
			$dct_da     = dct_vompunkt_start();
			$dct_s      = $dct_leute[ $dct_liste[ $dct_da ]['wer'] ];
			$dct_t      = dct_vompunkt_text( $dct_liste[ $dct_da ] );
			$dct_seine  = array_keys( array_filter( $dct_liste, fn( $e ) => $e['wer'] === $dct_s['wer'] ) );
			$dct_gross  = array_slice( $dct_leute, 0, 10 );
			$dct_spaet  = array_filter( $dct_liste, 'dct_vompunkt_entscheidend' );
			$dct_jahre  = dct_vompunkt_saisons();
			$dct_mehr   = count( array_filter( $dct_jahre, fn( $j ) => $j[0] > $j[1] ) );
			$dct_hoch   = max( array_merge( ...array_values( $dct_jahre ) ) );
			$dct_meist  = array_search( max( array_column( $dct_jahre, 0 ) ), array_map( fn( $j ) => $j[0], $dct_jahre ), true );
			$dct_bis    = array_filter( $dct_jahre, fn( $j ) => $j < 1999, ARRAY_FILTER_USE_KEY );
			$dct_ihre   = count( array_filter( dct_vompunkt_daten()['fehl'], fn( $f ) => ! $f[4] ) );
			$dct_pause  = dct_vompunkt_pause();
			$dct_tag    = fn( $e ) => wp_date( 'j. F Y', $e['zeit'] );
			$dct_zettel = function ( $datum, $text ) {
				$url = dct_zettel_am( $datum, true );
				return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
			};
			$dct_foto   = isset( dct_lager()['jupp-heynckes-1973'] );
			?>
		<div class="vompunkt__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( $dct_drin . '-mal traf Gladbach seit 1965 per Elfmeter. Jeder davon ist ein Ball in diesem Tor, links die ältesten, und rechts ist noch Platz.' ); ?> <span class="mit-js">Tipp einen an.</span></p>
			</header>
			<figure class="vompunkt__bild">
				<?php echo dct_vompunkt_tor( $dct_s['wer'], $dct_da ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen und feste Klassen ?>
				<p class="vompunkt__achse" aria-hidden="true"><?php $dct_vor = -1; foreach ( dct_vompunkt_achse() as $dct_j => $dct_x ) : ?><?php $dct_eng = $dct_x - $dct_vor < .11; ?><span<?php echo $dct_eng ? ' class="ist-eng"' : ''; ?> style="--x:<?php echo esc_attr( round( $dct_x, 4 ) ); ?>"><?php echo (int) $dct_j; ?></span><?php $dct_vor = $dct_eng ? $dct_vor : $dct_x; endforeach; ?></p>
				<figcaption><ul class="vompunkt__legende"><li><i class="ist-wahl"></i><span data-legende><?php echo esc_html( 'von ' . dct_torseite_nach( $dct_s ) ); ?></span></li><li><i></i>von den anderen</li><li><i class="ist-fehl"></i>über der Latte: verschossen, bekannt nur aus der Bundesliga bis 1999</li></ul></figcaption>
			</figure>
			<section class="vompunkt__wahl" aria-labelledby="v-name">
				<div class="vompunkt__wer">
					<span class="vompunkt__gesicht" data-gesicht><?php echo str_replace( 'loading="lazy"', 'loading="eager"', dct_lager_gesicht_wer( $dct_s['wer'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span>
					<h2 id="v-name" data-name><?php echo dct_torseite_link( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h2>
					<p class="vompunkt__zahl"><b data-zahl><?php echo (int) $dct_s['n']; ?></b> <span>verwandelt<span data-fehl><?php echo esc_html( $dct_s['v'] ? ', ' . $dct_s['v'] . ' verschossen' : '' ); ?></span></span></p>
				</div>
				<div class="vompunkt__ball">
					<p class="vompunkt__min"><b data-min><?php echo esc_html( $dct_t[0] ); ?></b> <span>Minute</span></p>
					<div>
						<h3 data-was><?php echo esc_html( $dct_t[1] ); ?></h3>
						<p>Endstand <span data-spiel><?php echo $dct_t[3] ? '<a href="' . esc_url( $dct_t[3] ) . '">' . esc_html( $dct_t[2] ) . '</a>' : esc_html( $dct_t[2] ); ?></span></p>
						<p data-tag><?php echo esc_html( $dct_t[4] ); ?></p>
					</div>
				</div>
				<div class="vompunkt__tasten mit-js">
					<label><span class="screen-reader-text">Schütze</span><select data-schuetze autocomplete="off">
						<?php foreach ( array( 'Fünf und mehr' => array_filter( $dct_leute, fn( $s ) => $s['n'] > 4 ), 'Alle anderen von A bis Z' => array_filter( $dct_leute, fn( $s ) => $s['n'] < 5 ) ) as $dct_g => $dct_l ) : ?>
							<?php
							if ( 'Fünf und mehr' !== $dct_g ) {
								uasort( $dct_l, fn( $a, $b ) => strcoll( remove_accents( dct_torseite_nach( $a ) ), remove_accents( dct_torseite_nach( $b ) ) ) );
							}
							?>
						<optgroup label="<?php echo esc_attr( $dct_g ); ?>"><?php foreach ( $dct_l as $dct_x ) : ?><option value="<?php echo esc_attr( $dct_x['kurz'] ); ?>" data-name="<?php echo esc_attr( $dct_x['name'] ); ?>" data-nach="<?php echo esc_attr( dct_torseite_nach( $dct_x ) ); ?>" data-url="<?php echo esc_url( dct_torseite_url( $dct_x['wer'] ) ); ?>" data-bild="<?php echo esc_url( preg_match( '/src="([^"]+)"/', dct_lager_gesicht_wer( $dct_x['wer'] ), $dct_m ) ? html_entity_decode( $dct_m[1] ) : '' ); ?>"<?php selected( $dct_x['wer'], $dct_s['wer'] ); ?>><?php echo esc_html( $dct_x['name'] . ', ' . $dct_x['n'] ); ?></option><?php endforeach; ?></optgroup>
						<?php endforeach; ?>
					</select></label>
					<p class="vompunkt__blaettern"><button type="button" data-schritt="-1" aria-label="Sein voriger Elfmeter"><i class="winkel winkel--links"></i></button><span data-stelle><?php echo esc_html( ( array_search( $dct_da, $dct_seine, true ) + 1 ) . '. von ' . count( $dct_seine ) ); ?></span><button type="button" data-schritt="1" aria-label="Sein nächster Elfmeter"><i class="winkel"></i></button></p>
					<button type="button" class="vompunkt__teilen" data-bild>Als Bild teilen</button>
				</div>
				<p class="screen-reader-text" role="status" data-ansage></p>
			</section>
		</div>
		<section class="vompunkt__liste" aria-labelledby="v-liste">
			<h2 class="ueberschrift" id="v-liste"><?php echo esc_html( max( array_column( $dct_leute, 'v' ) ) === $dct_s['v'] ? dct_torseite_nach( $dct_s ) . ' traf am häufigsten und verschoss am häufigsten' : 'Die Schützen' ); ?></h2>
			<p class="unterzeile">Jeder Punkt ist ein Elfmeter, der erste steht links. Ein leerer ging nicht hinein, das wissen wir aber nur aus der Bundesliga bis 1999.</p>
			<ol><?php echo implode( '', array_map( 'dct_vompunkt_zeile', $dct_gross ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
			<details>
				<summary><?php echo esc_html( 'Die anderen ' . ( count( $dct_leute ) - count( $dct_gross ) ) . ' Schützen' ); ?></summary>
				<ol><?php echo implode( '', array_map( 'dct_vompunkt_zeile', array_slice( $dct_leute, count( $dct_gross ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
			</details>
		</section>
		<section class="vompunkt__fehlen" aria-labelledby="v-fehlen">
			<?php if ( $dct_foto ) : ?>
			<figure><?php echo dct_foto_html( 'jupp-heynckes-1973', '(min-width:60rem) 60vw, 100vw', '40% 55%' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( 'jupp-heynckes-1973' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
			<?php endif; ?>
			<div>
				<h2 class="ueberschrift" id="v-fehlen">Fünf Fehlschüsse, die im Bild oben fehlen</h2>
				<p>Wer im Pokal oder in Europa verschoss, steht in unserer Quelle nicht. Von einigen wissen wir trotzdem, zum Beispiel von diesen.</p>
				<ol>
					<li><h3>Berlin, 1. Dezember 1971</h3><p>Das 7:1 gegen Inter Mailand zählte nicht, es wurde neu gespielt. Früh gab es Elfmeter, Klaus-Dieter Sieloff schoss, Ivano Bordon hielt. Es blieb beim <?php echo $dct_zettel( strtotime( '1971-12-01 12:00 UTC' ), '0:0' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>, und Gladbach war draußen.</p></li>
					<li><h3>Enschede, 25. April 1973</h3><p>Halbfinale im UEFA-Cup. Torwart Piet Schrijvers hält, der Fotograf sitzt hinter dem Netz. Gladbach <?php echo $dct_zettel( strtotime( '1973-04-25 12:00 UTC' ), 'gewann trotzdem 2:1' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> und stand im Finale.</p></li>
					<li><h3>Düsseldorf, 23. Juni 1973</h3><p>Pokalfinale gegen Köln, es steht 1:1. Jupp Heynckes wird gefoult, schießt selbst und scheitert am Torwart. In der Verlängerung wechselte sich Günter Netzer ein und <?php echo $dct_zettel( strtotime( '1973-06-23 12:00 UTC' ), 'schoss das 2:1' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>.</p></li>
					<li><h3>Mönchengladbach, 14. Februar 2013</h3><p>Drei Elfmeter an einem Abend gegen Lazio Rom. Martin Stranzl verwandelt den ersten, den zweiten hält Federico Marchetti. Den dritten schießt Thorben Marx, und am Ende <?php echo $dct_zettel( strtotime( '2013-02-14 12:00 UTC' ), 'steht es 3:3' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>.</p></li>
					<li><h3>Mönchengladbach, 30. September 2015</h3><p>Das erste Heimspiel in der Champions League. Raffael scheitert früh an Joe Hart, und Manchester City <?php echo $dct_zettel( strtotime( '2015-09-30 12:00 UTC' ), 'gewinnt noch 2:1' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>.</p></li>
				</ol>
			</div>
		</section>
			<?php if ( $dct_spaet ) : ?>
		<section class="vompunkt__spaet" aria-labelledby="v-spaet">
			<h2 class="ueberschrift" id="v-spaet">Ganz zum Schluss</h2>
			<p class="unterzeile"><?php echo esc_html( dct_zahlwort( count( $dct_spaet ), true ) . ' Elfmeter ab der 88. Minute, ohne die das Spiel anders ausgegangen wäre.' ); ?></p>
			<ol>
				<?php foreach ( $dct_spaet as $dct_e ) : $dct_t = dct_vompunkt_text( $dct_e ); // phpcs:ignore Squiz.ControlStructures.ControlSignature,Generic.Formatting.DisallowMultipleStatements ?>
				<li><p class="vompunkt__gross"><?php echo esc_html( $dct_e['min'] ); ?><span class="screen-reader-text"> Minute</span></p>
				<h3><?php echo dct_torseite_link( $dct_leute[ $dct_e['wer'] ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3>
				<p><?php echo $dct_t[3] ? '<a href="' . esc_url( $dct_t[3] ) . '">' . esc_html( $dct_t[2] ) . '</a>' : esc_html( $dct_t[2] ); ?></p><p><?php echo esc_html( $dct_t[4] ); ?></p><?php $dct_x = dct_vompunkt_dazu()[ dct_tag( $dct_e['zeit'] ) ] ?? ''; echo $dct_x ? '<p>' . dct_namen_satz( $dct_x ) . '</p>' : ''; // phpcs:ignore Generic.Formatting.DisallowMultipleStatements,WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php endif; ?>
		<section class="vompunkt__gegner" aria-labelledby="v-gegner">
			<h2 class="ueberschrift" id="v-gegner"><?php echo esc_html( 'In ' . $dct_mehr . ' von ' . count( $dct_jahre ) . ' Spielzeiten traf Gladbach öfter vom Punkt als die Gegner' ); ?></h2>
			<p class="unterzeile">Verwandelte Elfmeter in der Liga, nach oben für Gladbach, nach unten gegen Gladbach</p>
			<div class="vompunkt__saeulen" aria-hidden="true" style="--anzahl:<?php echo count( $dct_jahre ); ?>;--hoch:<?php echo (int) $dct_hoch; ?>;--tief:<?php echo (int) max( array_column( $dct_jahre, 1 ) ); ?>"><?php foreach ( $dct_jahre as $dct_j ) : ?><i style="--a:<?php echo (int) $dct_j[0]; ?>;--b:<?php echo (int) $dct_j[1]; ?>"></i><?php endforeach; ?></div>
			<p class="vompunkt__jahre" aria-hidden="true" style="--anzahl:<?php echo count( $dct_jahre ); ?>"><?php foreach ( array_keys( $dct_jahre ) as $dct_i => $dct_j ) : ?><?php if ( 0 === $dct_j % 10 ) : ?><span style="--i:<?php echo (int) $dct_i; ?>"><?php echo (int) $dct_j; ?></span><?php endif; ?><?php endforeach; ?></p>
			<div class="vompunkt__daneben">
				<div>
					<p><?php echo esc_html( 'Am meisten waren es ' . dct_torjaeger_zeit( $dct_meist ) . ' mit ' . dct_zahlwort( $dct_jahre[ $dct_meist ][0] ) . ' Treffern. Am längsten wartete Gladbach nach dem ' . $dct_tag( $dct_pause[0] ) . ': Erst am ' . $dct_tag( $dct_pause[1] ) . ' ging wieder einer hinein.' ); ?></p>
					<p><?php echo esc_html( 'Bis 1999 wissen wir auch, wer verschoss, und da steht es ' . $dct_fehl . ' zu ' . $dct_ihre . '. Weil Gladbach mehr Elfmeter bekam, ist die Quote trotzdem besser: ' . array_sum( array_column( $dct_bis, 0 ) ) . ' von ' . ( array_sum( array_column( $dct_bis, 0 ) ) + $dct_fehl ) . ' waren drin, bei den Gegnern ' . array_sum( array_column( $dct_bis, 1 ) ) . ' von ' . ( array_sum( array_column( $dct_bis, 1 ) ) + $dct_ihre ) . '.' ); ?></p>
					<?php $dct_65 = get_page_by_path( 'kull-1965', OBJECT, 'post' ); if ( $dct_65 && 'publish' === get_post_status( $dct_65 ) ) : // phpcs:ignore Generic.Formatting.DisallowMultipleStatements ?><p>Fünf Elfmeter in einem einzigen Spiel gab es im September 1965 am Bökelberg, drei für Gladbach und zwei für Dortmund. <a href="<?php echo esc_url( get_permalink( $dct_65 ) ); ?>">Wie das kam, steht hier</a>.</p><?php endif; ?>
					<p>Elfmeterschießen zählen hier nicht mit. <?php echo dct_seite_url( 'pokal' ) ? 'Die stehen alle bei <a href="' . esc_url( dct_seite_url( 'pokal' ) ) . '">Pokal und Europa</a>.' : ''; ?></p>
				</div>
				<?php if ( isset( dct_lager()['kiel1963-dresbach'] ) ) : ?><figure><?php echo dct_foto_html( 'kiel1963-dresbach', '(min-width:60rem) 40vw, 100vw' ) . '<figcaption>' . dct_unterschrift( 'kiel1963-dresbach' ) . '</figcaption>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figure><?php endif; ?>
			</div>
		</section>
		<section class="vompunkt__leute" aria-labelledby="v-leute">
			<h2 class="ueberschrift" id="v-leute">Sechs Geschichten vom Punkt</h2>
			<ul>
				<?php
				foreach ( dct_vompunkt_erzaehlt() as $dct_id => list( $dct_titel, $dct_text ) ) :
					$dct_e = dct_gladbacher()[ $dct_id ] ?? null;
					if ( ! $dct_e || ! dct_lager_gesicht( $dct_id ) ) {
						continue;
					}
					?>
				<li><?php echo dct_lager_gesicht( $dct_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><div><h3><?php echo esc_html( $dct_titel ); ?></h3><p class="vompunkt__name"><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><p><?php echo dct_namen_satz( $dct_text ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></div></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="vompunkt__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<details>
				<summary><?php echo esc_html( 'Alle ' . count( $dct_liste ) . ' Elfmeter als Tabelle' ); ?></summary>
				<div class="rolle"><table class="tabelle" data-elfmeter><thead><tr><th scope="col">Tag</th><th scope="col">Schütze</th><th scope="col">Minute</th><th scope="col">Elfmeter</th><th scope="col">Spiel</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_liste ) as $dct_e ) : $dct_t = dct_vompunkt_text( $dct_e ); // phpcs:ignore Squiz.ControlStructures.ControlSignature,Generic.Formatting.DisallowMultipleStatements ?>
					<tr data-w="<?php echo esc_attr( $dct_leute[ $dct_e['wer'] ]['kurz'] ); ?>"<?php echo $dct_e['drin'] ? '' : ' data-fehl'; ?>><td><?php echo esc_html( $dct_t[4] ); ?></td><th scope="row"><?php echo esc_html( $dct_leute[ $dct_e['wer'] ]['name'] ); ?></th><td><?php echo esc_html( $dct_t[0] ); ?></td><td><?php echo esc_html( $dct_t[1] ); ?></td><td><?php echo $dct_t[3] ? '<a href="' . esc_url( $dct_t[3] ) . '">' . esc_html( $dct_t[2] ) . '</a>' : esc_html( $dct_t[2] ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			</details>
			<details>
				<summary>Jede Spielzeit als Tabelle</summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Spielzeit</th><th scope="col">Für Gladbach</th><th scope="col">Gegen Gladbach</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_jahre, true ) as $dct_j => $dct_n ) : ?><tr><th scope="row"><?php echo esc_html( dct_torjaeger_zeit( $dct_j ) ); ?></th><td><?php echo (int) $dct_n[0]; ?></td><td><?php echo (int) $dct_n[1]; ?></td></tr><?php endforeach; ?>
				</tbody></table></div>
			</details>
			<p class="klein">Im Tor sind alle Elfmeter aus Bundesliga, 2. Liga, Relegation, DFB-Pokal und Europapokal, die in der Spielzeit oder der Verlängerung verwandelt wurden. Die Bälle liegen der Reihe nach. Wohin sie wirklich gingen, weiß die Quelle nicht, und auch nicht, ob ein verschossener gehalten wurde oder am Tor vorbeiging. Das Verhältnis des Tors stimmt: 7,32 Meter breit, 2,44 Meter hoch.</p>
			<p class="klein"><?php echo 'Verschossene Elfmeter: RSSSF. ' . dct_archiv_quelle() . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text, Adressen escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
