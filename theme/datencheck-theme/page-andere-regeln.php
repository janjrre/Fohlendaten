<?php
/**
 * Seite „Wäre, wäre, Fahrradkette“: eine Saison und eine Regel wählen, und die Abschlusstabelle sortiert sich neu. Darunter fünf Geschichten und die Meistertitel nach jeder Regel.
 * Ohne JavaScript steht 2008/09 mit zwei Punkten pro Sieg da.
 */
defined( 'ABSPATH' ) || exit;
get_header();
list( $dct_jahr, $dct_regel ) = DCT_REGEL_START;
$dct_jahre = dct_regel_jahre();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="regel" data-regeln>
		<div class="regel__kopf">
			<script type="application/json"><?php echo wp_json_encode( dct_regel_daten(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( count( $dct_jahre ) . ' Abschlusstabellen, sechs Regeln: Wo hätte Gladbach gestanden, wenn anders gezählt worden wäre? Der Spruch ist von Lothar Matthäus, der Rest ist nachgerechnet.' ); ?></p>
			</header>
			<div class="regel__wahl mit-js" role="group" aria-label="Regel wählen">
				<?php foreach ( DCT_REGELN as $dct_k => $dct_r ) : ?>
				<button type="button" data-regel="<?php echo esc_attr( $dct_k ); ?>" aria-pressed="<?php echo $dct_k === $dct_regel ? 'true' : 'false'; ?>"><b><?php echo esc_html( $dct_r[0] ); ?></b> <small><?php echo esc_html( $dct_r[1] ); ?></small></button>
				<?php endforeach; ?>
			</div>
			<section class="regel__buehne" aria-labelledby="w-stand">
				<div class="regel__links">
					<div class="regel__stand">
						<p class="regel__wann"><button type="button" class="mit-js" data-weiter="-1" aria-label="Saison davor"></button> <b><?php echo esc_html( dct_zeit_name( $dct_jahr ) ); ?></b> <button type="button" class="mit-js" data-weiter="1" aria-label="Saison danach"></button></p>
						<p class="regel__wie"><?php echo esc_html( DCT_REGELN[ $dct_regel ][2] ); ?></p>
						<?php list( $dct_titel, $dct_text ) = dct_regel_satz( $dct_jahr, $dct_regel ); ?>
						<h2 id="w-stand" aria-live="polite"><?php echo esc_html( $dct_titel ); ?></h2>
						<p class="regel__text"><?php echo esc_html( $dct_text ); ?></p>
						<p class="regel__hinweis"><?php echo esc_html( dct_spielzeit( $dct_jahr )['hinweis'] ); ?></p>
					</div>
					<div class="regel__zeit">
						<p class="regel__bilanz"><?php echo dct_regel_bilanz_satz( $dct_regel ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen und feste Wörter ?></p>
						<?php echo dct_regel_saeulen( $dct_regel, $dct_jahr ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
						<input class="mit-js" type="range" min="<?php echo (int) $dct_jahre[0]; ?>" max="<?php echo (int) end( $dct_jahre ); ?>" value="<?php echo (int) $dct_jahr; ?>" aria-label="Saison">
						<p class="regel__achse" aria-hidden="true"><span><?php echo esc_html( dct_zeit_name( $dct_jahre[0] ) ); ?></span><span><?php echo esc_html( dct_zeit_name( end( $dct_jahre ) ) ); ?></span></p>
					</div>
				</div>
				<div class="regel__rechts">
					<?php echo dct_regel_tafel( $dct_jahr, $dct_regel ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
					<p class="regel__strich" aria-hidden="true">Unter der gestrichelten Linie ging es um den Abstieg.</p>
					<p class="regel__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
					<p class="regel__status" role="status"></p>
				</div>
			</section>
		</div>
		<section class="regel__faelle" aria-labelledby="w-faelle">
			<h2 class="ueberschrift" id="w-faelle">Fünfmal wäre, wäre</h2>
			<?php
			foreach ( dct_regel_geschichten() as list( $dct_j, $dct_r, $dct_t, $dct_absaetze, $dct_von, $dct_foto, $dct_ab ) ) :
				$dct_war  = array();
				$dct_foto = $dct_foto && isset( dct_lager()[ $dct_foto ] ) ? $dct_foto : '';
				$dct_url  = dct_spielzeit_url( $dct_j );
				$dct_teil = array_filter( dct_regel_tabelle( $dct_j, $dct_r ), fn( $l ) => $l['neu'] >= $dct_von[0] && $l['neu'] <= $dct_von[1] );
				?>
			<article class="regel__fall<?php echo $dct_foto ? ' hat-foto' : ''; ?>" aria-labelledby="w-<?php echo (int) $dct_j; ?>">
				<p class="regel__saison"><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></p>
				<h3 id="w-<?php echo (int) $dct_j; ?>"><?php echo esc_html( $dct_t ); ?></h3>
				<div class="regel__worte">
					<?php foreach ( $dct_absaetze as $dct_a ) : ?>
					<p><?php echo dct_namen_absatz( dct_mit_spielen( $dct_a, array( $dct_j ) ), $dct_war, array() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></p>
					<?php endforeach; ?>
					<p class="regel__mehr"><button type="button" class="mit-js" data-zeig="<?php echo esc_attr( $dct_j . ' ' . $dct_r ); ?>">Die ganze Tabelle zeigen<span class="screen-reader-text"> <?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></span></button><?php if ( $dct_url ) : ?> <a href="<?php echo esc_url( $dct_url ); ?>">Die Saison<span class="screen-reader-text"> <?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></span></a><?php endif; ?></p>
				</div>
				<table>
					<caption class="screen-reader-text"><?php echo esc_html( dct_zeit_name( $dct_j ) . ', ' . DCT_REGELN[ $dct_r ][0] ); ?></caption>
					<thead><tr><th scope="col"><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col"><abbr aria-hidden="true">S</abbr><span class="screen-reader-text">Siege</span></th><th scope="col"><abbr aria-hidden="true">U</abbr><span class="screen-reader-text">Remis</span></th><th scope="col"><abbr aria-hidden="true">N</abbr><span class="screen-reader-text">Niederlagen</span></th><th scope="col">Tore</th><th scope="col">damals</th><th scope="col"><?php echo esc_html( array( 'zwei' => 'mit 2', 'drei' => 'mit 3' )[ $dct_r ] ?? DCT_REGELN[ $dct_r ][4] ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $dct_teil as $dct_l ) : ?>
						<tr<?php echo 'Gladbach' === $dct_l['name'] ? ' class="ist-gladbach"' : ''; ?>><td><?php echo (int) $dct_l['neu']; ?></td><th scope="row"><?php echo esc_html( $dct_l['name'] ); ?></th><td><?php echo (int) $dct_l['zeile'][1]; ?></td><td><?php echo (int) $dct_l['zeile'][2]; ?></td><td><?php echo (int) $dct_l['zeile'][3]; ?></td><td><?php echo esc_html( $dct_l['zeile'][4] . ':' . $dct_l['zeile'][5] ); ?></td><td><?php echo (int) $dct_l['zeile'][6]; ?></td><td><b><?php echo (int) $dct_l['wert']; ?></b></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( $dct_foto ) : ?><figure><?php echo dct_foto_html( $dct_foto, 'halb', $dct_ab ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
			</article>
			<?php endforeach; ?>
		</section>
		<section class="regel__schalen" aria-labelledby="w-schalen">
			<?php
			$dct_titel  = dct_regel_titel();
			$dct_spalte = array_values( array_unique( array_merge( ...array_values( $dct_titel ) ) ) );
			sort( $dct_spalte );
			$dct_immer = array_values( array_intersect( ...array_values( $dct_titel ) ) );
			?>
			<div>
				<h2 class="ueberschrift" id="w-schalen">Fünf Titel, nach jeder Punktregel</h2>
				<p><?php echo esc_html( 'Zwei Punkte, drei Punkte, Torquotient: An den fünf Meisterschaften ändert das nichts. Nur wer gar keine Punkte mehr zählt, kommt auf andere Jahre.' . ( 1 === count( $dct_immer ) ? ' ' . $dct_immer[0] . ' wäre Gladbach sogar nach allen sechs Regeln Meister gewesen.' : '' ) ); ?></p>
				<?php $dct_meister = dct_regel_meister(); ?>
				<p>Sonst hätten andere Punktregeln nur zweimal den Meister geändert. Mit drei Punkten pro Sieg wäre <?php echo esc_html( 'Bremen 1983 an der Stelle des HSV Meister geworden und der HSV 1984 an der Stelle von Stuttgart.' ); ?></p>
			</div>
			<table>
				<caption class="screen-reader-text">In welchen Jahren Gladbach nach welcher Regel Meister gewesen wäre</caption>
				<thead><tr><td></td><?php foreach ( $dct_spalte as $dct_j ) : ?><th scope="col"><span class="screen-reader-text"><?php echo (int) $dct_j; ?></span><span aria-hidden="true">’<?php echo esc_html( substr( (string) $dct_j, 2 ) ); ?></span></th><?php endforeach; ?></tr></thead>
				<tbody>
					<?php foreach ( $dct_titel as $dct_k => $dct_liste ) : ?>
					<tr<?php echo 'echt' === $dct_k ? ' class="ist-echt"' : ''; ?>><th scope="row"><?php echo esc_html( 'echt' === $dct_k ? 'So war es' : DCT_REGELN[ $dct_k ][0] ); ?> <b aria-hidden="true"><?php echo count( $dct_liste ); ?></b></th><?php foreach ( $dct_spalte as $dct_j ) : ?><td><?php echo in_array( $dct_j, $dct_liste, true ) ? '<i></i><span class="screen-reader-text">Meister</span>' : '<span class="screen-reader-text">nein</span>'; ?></td><?php endforeach; ?></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<section class="regel__quelle" aria-labelledby="w-quelle">
			<h2 class="ueberschrift" id="w-quelle">So haben wir gerechnet</h2>
			<p>Grundlage sind die Abschlusstabellen aller <?php echo count( $dct_jahre ); ?> Spielzeiten seit dem Aufstieg. Umsortiert wird nur das, was am Ende da stand: Siege, Remis, Tore und Gegentore. Bis 1995 gab es in der Bundesliga zwei Punkte für einen Sieg, seitdem sind es drei. Bei gleichen Punkten zählte bis 1969 der Torquotient, also Tore geteilt durch Gegentore, und danach die Tordifferenz.</p>
			<p>Bei den Regeln ohne Punkte entscheidet im Gleichstand die Tordifferenz, bei den Toren die Zahl der Gegentore und umgekehrt. Punktabzüge vom grünen Tisch bleiben in gleicher Höhe stehen.</p>
			<p>Mehr als eine Rechnung ist das nicht. Mit einer anderen Regel hätten alle auch anders gespielt, und ein Remis kurz vor Schluss wäre mehr oder weniger wert gewesen.</p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</section>
	</main>
	<?php
endwhile;
get_footer();
