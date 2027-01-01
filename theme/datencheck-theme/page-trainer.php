<?php
/**
 * Seite „Trainer“: jede Amtszeit seit 1965 mit allen Ligaspielen als Kästchen, darunter die Trainer von 1946 bis 1964 und was ein Wechsel gebracht hat.
 */
defined( 'ABSPATH' ) || exit;
get_header();
if ( dct_bank_gewaehlt() ) {
	the_post();
	get_template_part( 'teile/bank', null, array( 'trainer' => dct_bank_gewaehlt() ) );
	get_footer();
	return;
}
$dct_alle    = dct_trainer_amtszeiten();
$dct_wechsel = dct_trainer_wechsel();
$dct_punkte  = fn( $n ) => number_format( $n, 2, ',', '' );
while ( have_posts() ) :
	the_post();
	$dct_foto = dct_foto( get_post() );
	?>
	<main id="main" class="trainer">
		<header class="titelkopf trainer__kopf<?php echo $dct_foto ? ' hat-foto' : ''; ?>">
			<div class="trainer__text">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__fazit"><?php echo esc_html( 'Von 1965 bis 1987 kam Borussia Mönchengladbach mit drei Trainern aus. Seitdem hat der Verein ' . dct_mal( count( $dct_alle ) - 3 ) . ' gewechselt.' ); ?></p>
				<p class="titelkopf__satz">Alle, die länger als ein Spiel blieben, haben hier eine eigene Seite.</p>
			</div>
			<?php if ( $dct_foto ) : ?>
				<figure class="trainer__foto"><?php echo dct_foto_html( $dct_foto[0], 'halb-breit', $dct_foto[1], true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption></figure>
			<?php endif; ?>
		</header>
		<?php echo dct_bank_treppen_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<section class="trainer__zeiten" aria-labelledby="t-zeiten">
			<div class="trainer__leiste">
				<h2 class="ueberschrift" id="t-zeiten"><?php echo esc_html( count( $dct_alle ) . ' Amtszeiten' ); ?></h2>
				<p class="trainer__sort mit-js" role="group" aria-label="Reihenfolge"><button type="button" data-sort="zeit" aria-pressed="true">Nach Zeit</button><button type="button" data-sort="punkte" aria-pressed="false">Nach Punkten</button></p>
			</div>
			<p class="unterzeile">Jedes Kästchen ist ein Ligaspiel, jede Zeile eine Spielzeit. Wer mitten in der Saison kam, fängt weiter rechts an.</p>
			<p class="trainer__folge" role="status"></p>
			<ul class="trainer__legende" aria-hidden="true"><li class="ist-s">Sieg</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage</li><li class="ist-s ist-zweite">in der zweiten Liga</li><li class="ist-zahl"><b>1,74</b> Punkte je Spiel</li></ul>
			<ol class="trainer__liste">
				<?php
				foreach ( $dct_alle as $dct_a ) :
					$dct_n    = count( $dct_a['spiele'] );
					$dct_eins = $dct_a['spiele'][0];
					?>
					<li id="t-<?php echo (int) $dct_a['nr']; ?>" data-punkte="<?php echo esc_attr( $dct_a['schnitt'] ?? -1 ); ?>">
						<?php
						$dct_gesicht = dct_lager_gesicht_trainer( $dct_a['name'], (int) wp_date( 'Y', $dct_eins['datum'] ) );
						$dct_gesicht = $dct_gesicht || ! dct_lager() ? $dct_gesicht : '<span class="gesicht gesicht--ohne" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( (string) strrchr( ' ' . $dct_a['name'], ' ' ), 1, 1 ) ) ) . '</span>';
						?>
						<div class="trainer__wer<?php echo $dct_gesicht ? ' hat-gesicht' : ''; ?>">
							<?php echo $dct_gesicht; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><div><h3><?php echo dct_bank_link( $dct_a['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( $dct_a['zeit'] ); ?></p></div>
							<p class="trainer__zahl"><b><?php echo esc_html( null === $dct_a['schnitt'] ? $dct_eins['tore'] . ':' . $dct_eins['gegen'] : $dct_punkte( $dct_a['schnitt'] ) ); ?></b><small<?php echo null === $dct_a['schnitt'] ? '' : ' class="screen-reader-text"'; ?>><?php echo esc_html( null === $dct_a['schnitt'] ? dct_gegen( $dct_eins ) : 'Punkte je Spiel' ); ?></small></p>
						</div>
						<?php echo dct_trainer_bild( $dct_a['spiele'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
						<?php if ( $dct_n > 1 ) : ?>
							<p class="trainer__bilanz"><?php echo esc_html( $dct_n . ' Spiele: ' . dct_menge( $dct_a['bilanz'][0], 'Sieg', 'Siege' ) . ', ' . $dct_a['bilanz'][1] . ' Remis, ' . dct_menge( $dct_a['bilanz'][2], 'Niederlage', 'Niederlagen' ) . ( $dct_a['zweite'] ? '. ' . $dct_a['zweite'] . ' davon zweite Liga, nicht im Schnitt' : '' ) ); ?></p>
						<?php else : ?>
							<p class="trainer__bilanz"><?php echo count( array_keys( array_column( $dct_alle, 'name' ), $dct_a['name'], true ) ) > 1 ? 'Ein Ligaspiel als Aushilfe' : 'Sein einziges Ligaspiel, er half nur aus'; ?></p>
						<?php endif; ?>
						<?php if ( $dct_a['erfolge'] ) : ?><p class="trainer__titel<?php echo str_starts_with( $dct_a['erfolge'][0], 'Abstieg' ) ? ' ist-ab' : ''; ?>"><?php echo esc_html( implode( ', ', $dct_a['erfolge'] ) ); ?></p><?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php echo dct_vorzeit_baenke_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php if ( $dct_wechsel ) : ?>
		<section class="wechsel" aria-labelledby="t-wechsel">
			<div class="wechsel__text">
				<h2 id="t-wechsel">Mit neuem Trainer wird es besser. Ohne auch.</h2>
				<p><?php echo esc_html( 'Gladbach hat ' . dct_mal( count( $dct_wechsel['liste'] ) ) . ' mitten in der Saison einen neuen Trainer geholt, der dann mindestens fünf Ligaspiele blieb. In den fünf Spielen davor gab es im Schnitt ' . $dct_punkte( $dct_wechsel['davor'] ) . ' Punkte, in den fünf danach ' . $dct_punkte( $dct_wechsel['danach'] ) . '.' ); ?></p>
				<p><?php echo esc_html( 'Das sieht nach Wirkung aus. Wir haben aber nachgesehen, wie es nach genauso schwachen fünf Spielen weiterging, wenn der Trainer bleiben durfte: mit ' . $dct_punkte( $dct_wechsel['ohne'] ) . ' Punkten. Auf eine schlechte Phase folgt meistens eine bessere, wer auch immer auf der Bank sitzt.' ); ?></p>
				<?php if ( $dct_wechsel['frueh'] ) : $dct_neu = end( $dct_wechsel['frueh'] ); ?><p><?php echo esc_html( ( 1 === count( $dct_wechsel['frueh'] ) ? 'Nicht dabei ist ' : 'Nicht dabei sind ' ) . dct_aufzaehlung( array_map( fn( $w ) => $w['trainer'][0] . ' ' . $w['jahr'], $dct_wechsel['frueh'] ) ) . ', da war die Saison noch keine fünf Spiele alt. ' . $dct_neu['trainer'][1] . 's erste fünf Spiele brachten ' . $dct_punkte( $dct_neu['punkte'] / 5 ) . ' Punkte im Schnitt.' ); ?></p><?php endif; ?>
				<?php $dct_check = get_page_by_path( 'trainerwechsel-datencheck', OBJECT, 'post' ); if ( $dct_check && 'publish' === get_post_status( $dct_check ) ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( $dct_check ) ); ?>"><?php echo esc_html( 'Zum Datencheck: ' . get_the_title( $dct_check ) ); ?></a></p><?php endif; ?>
			</div>
			<dl class="wechsel__zahlen">
				<?php foreach ( array( 'Fünf Spiele davor' => 'davor', 'Mit neuem Trainer' => 'danach', 'Ohne Wechsel' => 'ohne' ) as $dct_name => $dct_k ) : ?>
					<div class="ist-<?php echo esc_attr( $dct_k ); ?>" style="--p:<?php echo esc_attr( round( $dct_wechsel[ $dct_k ] / 1.5 * 100, 1 ) ); ?>%"><dt><?php echo esc_html( $dct_name ); ?></dt><dd><?php echo esc_html( $dct_punkte( $dct_wechsel[ $dct_k ] ) ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
			<p class="unterzeile">Jedes Kästchen ist ein Spiel: links die fünf vor dem Wechsel, rechts die fünf danach. Daneben stehen die Punkte.</p>
			<ol class="wechsel__liste">
				<?php foreach ( $dct_wechsel['liste'] as $dct_w ) : ?>
					<li><p><b><?php echo esc_html( $dct_w['trainer'][1] ); ?></b> <?php echo esc_html( wp_date( 'Y', $dct_w['datum'] ) ); ?></p><span class="fuenf" aria-hidden="true"><?php echo dct_trainer_fuenf( $dct_w['davor'] ) . '<em></em>' . dct_trainer_fuenf( $dct_w['danach'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></span><p class="wechsel__punkte"><span class="screen-reader-text">Punkte davor und danach: </span><?php echo (int) $dct_w['punkte'][0]; ?> <i aria-hidden="true">→</i><span class="screen-reader-text"> und </span> <b><?php echo (int) $dct_w['punkte'][1]; ?></b></p></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php endif; ?>
		<section class="trainer__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<h2 class="ueberschrift">So rechnen wir</h2>
			<p>Ein Sieg zählt in allen Jahren drei Punkte, auch vor 1995. Der Schnitt gilt nur für die Bundesliga und steht erst ab zehn Spielen da. Relegation, Pokal und Europapokal sind nicht dabei.</p>
			<p>Für den Vergleich ohne Wechsel zählen alle Abschnitte von zehn Bundesligaspielen einer Saison unter demselben Trainer. Verglichen wird nur, was in den ersten fünf Spielen gleich viele Punkte brachte.<?php echo esc_html( $dct_wechsel ? ' Zählt man auch die Phasen mit, nach denen der Trainer erst etwas später gehen musste, sind es ' . $dct_punkte( $dct_wechsel['mit_spaeter'] ) . ' statt ' . $dct_punkte( $dct_wechsel['ohne'] ) . ' Punkte.' : '' ); ?></p>
			<p class="klein">Amtszeiten: <a href="https://datencenter.dfb.de/">DFB-Datencenter</a>, August 1999 und 2019 bis 2023 nach <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach/Namen_und_Zahlen#Trainer">Wikipedia</a>. Auch die Trainer vor 1964 haben wir von dort. Nur 1949 bis 1951 ist die Reihenfolge getauscht, so steht es in den Artikeln über Ditgens und Sottong. <?php echo dct_archiv_quelle() . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</section>
	</main>
	<?php
endwhile;
get_footer();
