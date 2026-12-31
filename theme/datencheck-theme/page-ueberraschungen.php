<?php
/**
 * Seite „Gladbachs größte Überraschungen“: jedes Bundesligaspiel seit 1965 nach seiner Siegchance vor dem Anpfiff.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_saeulen = dct_chancen_saeulen();
$dct_siege   = dct_chancen_liste( 's', 10 );
$dct_nieder  = dct_chancen_liste( 'n', 10 );
$dct_zahl    = fn( $n ) => number_format( $n, 0, ',', '.' );
while ( have_posts() ) :
	the_post();
	$dct_foto = dct_foto( get_post() );
	?>
	<main id="main" class="chance">
		<?php
		if ( $dct_siege && count( $dct_saeulen ) > 20 ) :
			$dct_erst    = $dct_siege[0];
			$dct_wahl    = $dct_erst['prozent'][0];
			$dct_traf    = dct_bank_zettel( $dct_erst );
			$dct_traf    = $dct_traf ? dct_zettel_torsatz( $dct_traf ) : '';
			$dct_stelle  = array_flip( array_keys( $dct_saeulen ) );
			$dct_next    = dct_chancen_naechstes();
			$dct_saisons = dct_chancen_saisons();
			$dct_voll    = array_filter( $dct_saisons, fn( $z ) => $z[0] > 30 );
			$dct_weg     = array_map( fn( $z ) => $z[2] - $z[1], $dct_voll );
			$dct_oben    = array_keys( $dct_weg, max( $dct_weg ), true )[0];
			$dct_unten   = array_keys( $dct_weg, min( $dct_weg ), true )[0];
			$dct_jetzt   = array_filter( array_diff_key( $dct_saisons, $dct_voll ), fn( $z ) => $z[0] > 4 );
			$dct_offen   = array_slice( $dct_jetzt, -1, 1, true );
			$dct_jetzt   = end( $dct_jetzt );
			$dct_stufen  = array_filter( dct_chancen_datei()['stufen'], fn( $s ) => $s[0] > 99 );
			$dct_je100   = fn( $s, $i ) => (int) round( 100 * $s[ $i ] / $s[0] );
			$dct_probe   = $dct_stufen[7] ?? end( $dct_stufen );
			$dct_link    = fn( $jahr ) => dct_spielzeit_url( $jahr ) ? '<a href="' . esc_url( dct_spielzeit_url( $jahr ) ) . '">' . esc_html( dct_zeit_name( $jahr ) ) . '</a>' : esc_html( dct_zeit_name( $jahr ) );
			?>
		<header class="titelkopf trainer__kopf<?php echo $dct_foto ? ' hat-foto' : ''; ?>">
			<div class="trainer__text">
				<h1><?php echo str_replace( 'Überraschungen', '<span class="ganz">Über&shy;raschungen</span>', esc_html( get_the_title() ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- vor dem Einsetzen escaped ?></h1>
				<p class="titelkopf__fazit"><?php echo esc_html( $dct_erst['tore'] . ':' . $dct_erst['gegen'] . ' ' . dct_gegen( $dct_erst ) . ' ' . ( $dct_erst['sicher'] ? 'am ' : 'im ' ) . str_replace( ' ', "\u{a0}", dct_chancen_tag( $dct_erst ) ) . ". Vor dem Anpfiff standen die Chancen bei $dct_wahl\u{a0}Prozent." ); ?></p>
				<p class="titelkopf__satz"><?php echo esc_html( ( $dct_traf ? $dct_traf . ' ' : '' ) . 'Wir haben für alle ' . $dct_zahl( count( dct_chancen() ) ) . ' Bundesligaspiele seit 1965 nachgerechnet, wie es vor dem Anpfiff aussah.' ); ?></p>
			</div>
			<?php if ( $dct_foto ) : ?>
				<figure class="trainer__foto"><?php echo dct_foto_html( $dct_foto[0], 'halb-breit', $dct_foto[1], true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption></figure>
			<?php endif; ?>
		</header>
		<section class="chance__feld" aria-labelledby="c-feld" style="--i:<?php echo (int) $dct_stelle[ $dct_wahl ]; ?>;--anzahl:<?php echo count( $dct_saeulen ); ?>">
			<div class="chance__tafel">
				<h2 id="c-feld"><b data-zahl><?php echo (int) $dct_wahl; ?></b> <span>Prozent Siegchance</span></h2>
				<p class="chance__knoepfe mit-js"><button type="button" data-schritt="-1" aria-label="Kleinere Chance"><i class="winkel winkel--links"></i></button><button type="button" data-schritt="1" aria-label="Größere Chance"><i class="winkel"></i></button></p>
				<div class="chance__wer">
					<p data-satz><?php echo esc_html( dct_chancen_satz( $dct_saeulen[ $dct_wahl ] ) ); ?></p>
					<h3 data-trotz><?php echo esc_html( dct_chancen_trotz( $dct_wahl ) ); ?></h3>
					<ul data-wer><?php echo dct_chancen_wer( $dct_wahl, $dct_saeulen[ $dct_wahl ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul>
				</div>
			</div>
			<div class="torjaeger__bild chance__bild">
				<div class="chance__saeulen" aria-hidden="true"><?php echo dct_chancen_feld( $dct_saeulen, $dct_wahl ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
				<?php if ( $dct_next && isset( $dct_stelle[ $dct_next['prozent'] ] ) ) : ?><p class="chance__naechstes<?php echo $dct_stelle[ $dct_next['prozent'] ] > count( $dct_saeulen ) / 2 ? ' ist-links' : ''; ?>" style="--x:<?php echo (int) $dct_stelle[ $dct_next['prozent'] ]; ?>" aria-hidden="true"><span><?php echo esc_html( 'Nächstes Spiel: ' . $dct_next['prozent'] . "\u{a0}%" ); ?></span></p><?php endif; ?>
				<i class="torjaeger__zeiger" aria-hidden="true"></i>
				<input type="range" min="0" max="<?php echo count( $dct_saeulen ) - 1; ?>" value="<?php echo (int) $dct_stelle[ $dct_wahl ]; ?>" aria-label="Siegchance" autocomplete="off" class="mit-js">
			</div>
			<p class="torjaeger__achse" aria-hidden="true"><?php foreach ( $dct_stelle as $dct_p => $dct_x ) : ?><?php if ( 0 === $dct_p % 10 ) : ?><span style="--x:<?php echo (int) $dct_x; ?>"><?php echo (int) $dct_p . ( 10 === $dct_p ? "\u{a0}%" : '' ); ?></span><?php endif; ?><?php endforeach; ?></p>
			<ul class="torjaeger__legende chance__legende" aria-hidden="true"><li class="ist-s">Sieg</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage</li></ul>
			<p class="screen-reader-text">Ein Bild zeigt jedes Bundesligaspiel nach seiner Siegchance. Mit dem Regler oder den Knöpfen gehst du von Chance zu Chance.</p>
			<p class="chance__lesen" aria-hidden="true">Jedes Kästchen ist ein Bundesligaspiel. Links standen Gladbachs Chancen schlecht, rechts gut.</p>
			<p class="torjaeger__knopf"><button type="button" class="mit-js" data-bild>Als Bild teilen</button></p>
			<?php if ( $dct_next ) : ?>
			<p class="chance__jetzt"><?php echo esc_html( 'Am ' . wp_date( 'j. F', $dct_next['spiel']['zeit'] ) . ' ' . dct_gegen( $dct_next['spiel'] ) . ' sind es ' . $dct_next['prozent'] . "\u{a0}Prozent. Bei " . $dct_next['prozent'] . ' oder ' . ( $dct_next['prozent'] < 50 ? 'weniger' : 'mehr' ) . ' gewann Gladbach bisher ' . $dct_next['siege'] . ' von ' . $dct_next['spiele'] . ' Spielen.' ); ?> <?php if ( dct_zettel_url( $dct_next['spiel'] ) ) : ?><a class="pfeil" href="<?php echo esc_url( dct_zettel_url( $dct_next['spiel'] ) ); ?>"><?php echo esc_html( dct_vorschau_inhalt( $dct_next['spiel'] ) ); ?></a><?php endif; ?></p>
			<?php endif; ?>
		</section>
		<div class="chance__listen">
			<?php foreach ( array( array( 'c-siege', 'Da rechnete keiner mit', 'Siege mit der kleinsten Chance', $dct_siege ), array( 'c-nieder', 'Das hätte reichen müssen', 'Niederlagen, die am wenigsten zu erwarten waren. Die Zahl zeigt, wie wahrscheinlich sie waren', $dct_nieder ) ) as list( $dct_id, $dct_titel, $dct_unter, $dct_liste ) ) : ?>
			<section aria-labelledby="<?php echo esc_attr( $dct_id ); ?>">
				<h2 class="ueberschrift" id="<?php echo esc_attr( $dct_id ); ?>"><?php echo esc_html( $dct_titel ); ?></h2>
				<p class="unterzeile"><?php echo esc_html( $dct_unter ); ?><?php if ( 'c-siege' === $dct_id ) : ?><span aria-hidden="true">. Im Balken von links: Sieg, Remis, Niederlage</span><?php endif; ?></p>
				<ol><?php echo implode( '', array_map( 'dct_chancen_zeile', $dct_liste ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
			</section>
			<?php endforeach; ?>
		</div>
		<section class="chance__saisons" aria-labelledby="c-saisons">
			<h2 class="ueberschrift" id="c-saisons"><?php echo esc_html( dct_zeit_name( $dct_oben ) . ' holte Gladbach ' . round( $dct_weg[ $dct_oben ] ) . ' Punkte mehr als erwartet' ); ?></h2>
			<p class="unterzeile">Punkte über und unter der Erwartung, jede Saison in der Bundesliga eine Säule. Ein Sieg zählt überall drei Punkte. In den Lücken spielte Gladbach in der 2.&nbsp;Liga<?php echo $dct_offen ? ', die umrandete Säule ist diese Saison' : ''; ?>.</p>
			<?php echo dct_chancen_bild( $dct_voll, $dct_offen ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<p class="chance__text"><?php echo wp_kses( $dct_link( $dct_unten ) . ' waren es ' . round( -$dct_weg[ $dct_unten ] ) . ' weniger, so weit lag Gladbach in keiner anderen Saison darunter. ' . ( $dct_jetzt ? 'In dieser Saison hat Gladbach nach ' . $dct_jetzt[0] . ' Spielen ' . dct_menge( $dct_jetzt[2], 'Punkt', 'Punkte' ) . ', zu erwarten waren ' . round( $dct_jetzt[1] ) . '. ' : '' ) . 'Die Rechnung lernt mit: Wer lange gut spielt, von dem erwartet sie auch mehr.', array( 'a' => array( 'href' => array() ) ) ); ?></p>
			<details>
				<summary>Jede Saison als Tabelle</summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Saison</th><th scope="col">Erwartet</th><th scope="col">Geholt</th><th scope="col">Unterschied</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_voll, true ) as $dct_jahr => $dct_z ) : ?>
					<tr><th scope="row"><?php echo $dct_link( $dct_jahr ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></th><td><?php echo (int) round( $dct_z[1] ); ?></td><td><?php echo (int) $dct_z[2]; ?></td><td><?php echo esc_html( dct_chancen_plus( $dct_z[2] - $dct_z[1] ) ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			</details>
		</section>
		<section class="chance__probe" aria-labelledby="c-probe">
			<div>
				<h2 class="ueberschrift" id="c-probe"><?php echo esc_html( 'Bei ' . $dct_je100( $dct_probe, 1 ) . ' Prozent Chance gewannen ' . $dct_je100( $dct_probe, 2 ) . ' von 100' ); ?></h2>
				<p><?php echo esc_html( 'So gut trifft die Rechnung. Geprüft haben wir sie an allen ' . $dct_zahl( dct_chancen_datei()['liga'] ) . ' Bundesligaspielen von 1965 bis zum Sommer ' . ( 1 + max( array_keys( dct_chancen_datei()['spiele'] ) ) ) . ', auch an denen ohne Gladbach.' ); ?></p>
			</div>
			<ol><?php foreach ( $dct_stufen as $dct_k => $dct_s ) : ?><li style="--ist:<?php echo (int) $dct_je100( $dct_s, 2 ); ?>;--soll:<?php echo (int) $dct_je100( $dct_s, 1 ); ?>"><span><?php echo esc_html( ( $dct_k ? $dct_k * 10 . ' bis ' . ( $dct_k * 10 + 9 ) : 'unter 10' ) . "\u{a0}%" ); ?></span><i aria-hidden="true"></i><b><span class="screen-reader-text">Siege von 100: </span><?php echo (int) $dct_je100( $dct_s, 2 ); ?></b></li><?php endforeach; ?></ol>
			<p class="chance__zeichen" aria-hidden="true"><span class="ist-ist">Siege von 100</span><span class="ist-soll">Erwartet</span></p>
		</section>
		<section class="chance__fuss" aria-labelledby="c-wie">
			<h2 class="ueberschrift" id="c-wie">So rechnen wir</h2>
			<div class="entry-content">
				<?php if ( trim( get_the_content() ) !== '' ) : ?>
					<?php the_content(); ?>
				<?php else : ?>
				<p>Es ist dieselbe Rechnung, mit der wir jede Woche die Chancen für das nächste Spiel bestimmen. Sie kennt die Tore dieser Saison bis zum Tag vor dem Spiel und die der vorigen, und sie weiß, wer zu Hause spielt.</p>
				<p>Wer verletzt oder gesperrt war, weiß sie nicht. Ein Verein, der gerade aufgestiegen ist, fängt mit dem Schnitt früherer Aufsteiger an. Spiele in der zweiten Liga, im Pokal und im Europapokal sind nicht dabei.</p>
				<?php endif; ?>
			</div>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> Rechnung: Fohlendaten.</p>
		</section>
		<script type="application/json" id="c-daten"><?php echo wp_json_encode( dct_chancen_daten( $dct_saeulen ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
