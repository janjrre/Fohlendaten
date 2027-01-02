<?php
/**
 * Seite „Volle Hütte“: das Stadion von oben, ein Punkt für 100 Zuschauer, dazu ein Regler durch alle Saisons seit 1965.
 * Darunter: zweite Liga gegen Meisterjahre, hohe Siege vor wenigen Leuten, 827 in Berlin und das erste Geisterspiel, wer die Ränge füllt, alle Saisons als Tabelle.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_s = dct_zuschauer_saisons();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="huette">
		<?php
		if ( count( $dct_s ) > 40 ) :
			$dct_z   = 'dct_zuschauer_zahl';
			$dct_x   = array_column( $dct_s, null, 'j' )[ DCT_HUETTE_START ];
			$dct_nr  = array_search( DCT_HUETTE_START, array_column( $dct_s, 'j' ), true );
			$dct_mio = number_format( dct_zuschauer_summe() / 1000000, 0, ',', '.' );
			?>
		<div class="huette__kopf" data-huette>
			<script type="application/json"><?php echo wp_json_encode( dct_zuschauer_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( "Rund $dct_mio Millionen Besucher kamen seit 1965 zu Gladbachs Heimspielen in der Liga. Jeder Punkt im Stadion steht für 100 von ihnen, jede Säule für eine Saison." ); ?></p>
			</header>
			<div class="huette__buehne">
				<div class="huette__stadion">
					<?php foreach ( array( false, true ) as $dct_park ) : ?>
					<figure<?php echo $dct_park ? ' hidden' : ''; ?>><?php echo dct_zuschauer_stadion( $dct_park, $dct_park ? 0 : $dct_x['n'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><figcaption><?php echo $dct_park ? 'Borussia-Park, gut 54.000 Plätze' : 'Bökelberg, zuletzt 34.500 Plätze'; ?></figcaption></figure>
					<?php endforeach; ?>
				</div>
				<section class="huette__saison" aria-labelledby="h-saison">
					<h2 id="h-saison"><span class="screen-reader-text">Saison </span><span data-zeigt="t"><?php echo esc_html( $dct_x['t'] ); ?></span></h2>
					<p class="huette__zahl"><b data-zeigt="n"><?php echo esc_html( $dct_z( $dct_x['n'] ) ); ?></b> <span data-zeigt="was">Zuschauer im Schnitt</span></p>
					<div class="huette__wahl mit-js" role="group" aria-label="Was das Stadion zeigt"><button type="button" data-was="n" aria-pressed="true">Schnitt</button><button type="button" data-was="v" aria-pressed="false">Vollstes Spiel</button><button type="button" data-was="l" aria-pressed="false">Leerstes Spiel</button></div>
				</section>
				<div class="huette__zeit">
					<div class="huette__feld" style="--i:<?php echo (int) $dct_nr; ?>;--n:<?php echo count( $dct_s ); ?>">
						<div class="huette__saeulen"><?php echo dct_zuschauer_saeulen( $dct_s, DCT_HUETTE_START ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
						<i class="huette__zeiger mit-js" aria-hidden="true"></i>
						<input class="mit-js" type="range" min="0" max="<?php echo count( $dct_s ) - 1; ?>" value="<?php echo (int) $dct_nr; ?>" aria-label="Saison" autocomplete="off">
					</div>
					<p class="huette__achse" aria-hidden="true"><?php foreach ( $dct_s as $dct_i => $dct_e ) { echo 0 === $dct_e['j'] % 10 ? '<span style="--i:' . (int) $dct_i . ';--n:' . count( $dct_s ) . '">' . (int) $dct_e['j'] . '</span>' : ''; } ?></p>
					<ul class="huette__legende"><li class="ist-m">Meisterjahre</li><li>andere Saisons</li></ul>
					<p class="huette__satz" data-zeigt="s"><?php echo esc_html( $dct_x['s'] ); ?></p>
					<p class="huette__tasten mit-js"><button type="button" data-schritt="-1" aria-label="Eine Saison zurück">←</button><button type="button" data-schritt="1" aria-label="Eine Saison weiter">→</button><button type="button" data-spielen>Alle Saisons abspielen</button></p>
					<p class="huette__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
					<p class="huette__status" role="status"></p>
				</div>
			</div>
		</div>
			<?php
			$dct_n      = dct_heim_zuschauer();
			$dct_reihen = array_map( fn( $j ) => array( $j, $dct_n[ $j ], in_array( $j, dct_heim_meister(), true ) ), array( 2007, 1969, 1976, 1975, 2000, 1999, 1974, 1970, 1972 ) );
			usort( $dct_reihen, fn( $a, $b ) => $b[1] <=> $a[1] );
			$dct_was = fn( $r ) => $r[2] ? 'Meister' : ( 1972 === $r[0] ? 'Pokalsieger' : 'zweite Liga' );
			?>
		<section class="huette__vergleich" aria-labelledby="h-vergleich">
			<div>
				<h2 class="ueberschrift" id="h-vergleich">In der zweiten Liga kamen mehr als zum Meister</h2>
				<p><?php echo esc_html( '2007/08 spielte Gladbach in der zweiten Liga und im Schnitt vor ' . $dct_z( $dct_n[2007] ) . ' Leuten. So viele Plätze hatte der Bökelberg nicht einmal. Aber schon die beiden Zweitligajahre ab 1999 waren besser besucht als die Meisterjahre 1970/71 und 1974/75.' ); ?></p>
				<p><?php echo esc_html( 'In der Saison, in der Gladbach 1973 den Pokal holte, kamen im Schnitt nur ' . $dct_z( $dct_n[1972] ) . '. Nach dem Bundesligaskandal blieben damals in der ganzen Liga Leute weg.' ); ?></p>
			</div>
			<ol class="huette__balken">
				<?php foreach ( $dct_reihen as $dct_r ) : ?>
				<li class="<?php echo $dct_r[2] ? 'ist-m' : ''; ?>" style="--w:<?php echo esc_attr( round( $dct_r[1] / $dct_reihen[0][1], 3 ) ); ?>"><p><a href="<?php echo esc_url( dct_spielzeit_url( $dct_r[0] ) ); ?>"><?php echo esc_html( dct_zeit_name( $dct_r[0] ) ); ?></a> <span><?php echo esc_html( $dct_was( $dct_r ) ); ?></span></p><i aria-hidden="true"></i><b><?php echo esc_html( $dct_z( $dct_r[1] ) ); ?></b></li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php $dct_l = dct_zuschauer_zeugen(); ?>
		<section class="huette__zeugen" aria-labelledby="h-zeugen">
			<div>
				<h2 class="ueberschrift" id="h-zeugen">Große Siege, kaum Zeugen</h2>
				<p><?php echo esc_html( 'Sieben Tore gegen Mannheim, und nur ' . $dct_z( $dct_l[0]['leute'] ) . ' sahen zu. Gegen Dortmund fielen 1972 auch sieben, da waren es ' . $dct_z( $dct_l[1]['leute'] ) . '. Ein Punkt steht wieder für 100 Leute.' ); ?></p>
			</div>
			<ol>
				<?php foreach ( $dct_l as $dct_e ) : $dct_p = dct_zuschauer_punkte( $dct_e['leute'] ); ?>
				<li>
					<b class="huette__stand"><?php echo (int) $dct_e['tore'] . ':' . (int) $dct_e['gegen']; ?></b>
					<div><h3><?php echo preg_replace( '/>\d+:\d+ /', '>', dct_zuschauer_spiel( $dct_e, false ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( wp_date( 'j. F Y', $dct_e['datum'] ) . ', ' . $dct_z( $dct_e['leute'] ) . ' Zuschauer' ); ?></p></div>
					<?php echo dct_zuschauer_block( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
				</li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php
			$dct_bilder = array_filter( array( 'berlin' => array( 'olympia-berlin-2020', '50% 60%' ), 'geister' => array( 'park2021-luftbild', '50% 50%' ) ), fn( $f ) => isset( dct_lager()[ $f[0] ] ) );
			$dct_bild   = fn( $k ) => isset( $dct_bilder[ $k ] ) ? '<figure>' . dct_foto_html( $dct_bilder[ $k ][0], 'halb', $dct_bilder[ $k ][1] ) . '<figcaption>' . dct_unterschrift( $dct_bilder[ $k ][0] ) . '</figcaption></figure>' : '';
			$dct_tas    = dct_zettel_am( strtotime( '1966-01-15 12:00 UTC' ) );
			$dct_gei    = dct_zettel_am( strtotime( '2020-03-11 12:00 UTC' ) );
			$dct_ver    = fn( $url, $text ) => $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
			?>
		<section class="huette__leere" aria-labelledby="h-leere">
			<h2 class="ueberschrift" id="h-leere">Zweimal Bundesliga-Geschichte vor leeren Rängen</h2>
			<div class="huette__paar">
				<div>
					<h3>827 im Olympiastadion</h3>
					<p>Am 15. Januar 1966 spielte Gladbach in Berlin <?php echo $dct_ver( $dct_tas, '0:0 gegen Tasmania' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>. 827 Zuschauer kamen. Weniger waren es in der Bundesliga erst wieder, als wegen Corona kaum jemand ins Stadion durfte.</p>
					<p>Zum ersten Heimspiel der Saison waren noch 81.524 ins selbe Stadion gekommen. Ein Punkt sind wieder 100 von ihnen, die acht hellen stehen für die Leute gegen Gladbach.</p>
					<?php echo dct_zuschauer_menge( 815, 8 ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
					<?php echo $dct_bild( 'berlin' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</div>
				<div>
					<h3>Das erste Geisterspiel</h3>
					<p>Am 11. März 2020 war im Borussia-Park Derby, und die Ränge blieben leer. Das <?php echo $dct_ver( $dct_gei, '2:1 gegen Köln' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> war das erste Bundesligaspiel überhaupt ohne Publikum.</p>
					<p><?php echo esc_html( 'In der Saison danach durften nur zu zwei Heimspielen ein paar Leute hinein. Auf 17 Spiele verteilt sind das im Schnitt ' . $dct_z( $dct_n[2020] ) . ' Zuschauer. So sähe das aus: 540 Punkte wären ein volles Haus, sechs sind hell.' ); ?></p>
					<?php echo dct_zuschauer_menge( DCT_HUETTE_PUNKTE[1], dct_zuschauer_punkte( $dct_n[2020] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
					<?php echo $dct_bild( 'geister' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</div>
			</div>
		</section>
			<?php
			$dct_alle = dct_zuschauer_gegner();
			$dct_mehr = array_slice( $dct_alle, 0, 6 );
			$dct_wen  = array_slice( $dct_alle, -6 );
			$dct_max  = max( $dct_mehr[0][1], -end( $dct_wen )[1] );
			$dct_bek  = count( dct_zuschauer_spiele( 'berg' ) ) + count( dct_zuschauer_spiele( 'park' ) );
			?>
		<section class="huette__gaeste" aria-labelledby="h-gaeste">
			<div>
				<h2 class="ueberschrift" id="h-gaeste">Wer die Hütte voll macht</h2>
				<p><?php echo esc_html( 'Kommen die Bayern, kommen ' . $dct_mehr[0][1] . ' Prozent mehr Leute als im Schnitt derselben Saison. Das Derby gegen Köln liegt auf Platz zwei. Die meisten Plätze blieben gegen ' . $dct_wen[5][0] . ' frei.' ); ?></p>
				<p class="klein"><?php echo esc_html( 'Gerechnet aus ' . $dct_z( $dct_bek ) . ' Heimspielen, deren Zuschauerzahl wir kennen, ohne die Corona-Jahre. Dabei sind Gegner mit mindestens zehn Spielen.' ); ?></p>
			</div>
			<div class="huette__spalten">
				<?php foreach ( array( array( 'Da wurde es voll', $dct_mehr, 'ist-mehr' ), array( 'Da blieb Platz', array_reverse( $dct_wen ), 'ist-weniger' ) ) as list( $dct_t, $dct_liste, $dct_k ) ) : ?>
				<div class="<?php echo esc_attr( $dct_k ); ?>">
					<h3><?php echo esc_html( $dct_t ); ?></h3>
					<ol><?php foreach ( $dct_liste as $dct_g ) : ?><li style="--w:<?php echo esc_attr( round( abs( $dct_g[1] ) / $dct_max, 3 ) ); ?>"><p><?php echo $dct_ver( dct_duell_url( $dct_g[0] ), $dct_g[0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><i aria-hidden="true"></i><b><?php echo esc_html( ( $dct_g[1] > 0 ? '+' : '−' ) . abs( $dct_g[1] ) . "\u{a0}%" ); ?></b></li><?php endforeach; ?></ol>
				</div>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="huette__rekorde" aria-labelledby="h-rekorde">
			<h2 class="ueberschrift" id="h-rekorde">Die vollsten und die leersten</h2>
			<ul>
				<?php foreach ( dct_zuschauer_rekorde() as list( $dct_t, $dct_e, $dct_auch ) ) : ?>
				<li><h3><?php echo esc_html( $dct_t ); ?></h3><b><?php echo esc_html( $dct_z( $dct_e['leute'] ) ); ?></b><p><?php echo dct_zuschauer_spiel( $dct_e ) . ( 1 === count( $dct_auch ) ? ', genauso viele beim ' . dct_zuschauer_spiel( $dct_auch[0] ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="huette__tafel" aria-labelledby="h-tafel">
			<details>
				<summary><h2 class="ueberschrift" id="h-tafel"><?php echo esc_html( 'Alle ' . count( $dct_s ) . ' Saisons als Tabelle' ); ?></h2></summary>
				<div class="rolle" tabindex="0" role="region" aria-labelledby="h-tafel">
					<table>
						<thead><tr><th scope="col">Saison</th><th scope="col">Schnitt</th><th scope="col">Vollstes Heimspiel</th><th scope="col">Leerstes Heimspiel</th></tr></thead>
						<tbody>
							<?php foreach ( array_reverse( $dct_s ) as $dct_e ) : ?>
							<tr><th scope="row"><a href="<?php echo esc_url( dct_spielzeit_url( $dct_e['j'] ) ); ?>"><?php echo esc_html( $dct_e['t'] ); ?></a></th><td><?php echo esc_html( $dct_z( $dct_e['n'] ) ); ?></td><?php foreach ( array( 'v', 'l' ) as $dct_k ) : ?><td><?php echo isset( $dct_e[ $dct_k ] ) ? '<b>' . esc_html( $dct_z( $dct_e[ $dct_k ][0] ) ) . '</b> ' . $dct_e[ $dct_k ][1] : '<span class="screen-reader-text">nicht für alle Spiele bekannt</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></td><?php endforeach; ?></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</details>
		</section>
		<section class="huette__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Bundesliga und zweite Liga, die laufende Saison kommt im Sommer dazu. Drei Heimspiele fanden im Frühjahr 1978 wegen des Umbaus am Bökelberg woanders statt und zählen nicht mit. Das Stadion ist immer mit den Plätzen von zuletzt gezeichnet, in den ersten Jahren passten weniger hinein.</p>
			<p class="klein"><?php echo dct_zuschauer_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Zuschauerzahlen sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
