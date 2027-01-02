<?php
/**
 * Seite „Die U23“: Gladbachs zweite Mannschaft seit 1980 als Säulen, große Tage, jedes Ligaspiel seit 1997/98 zum Aufklappen und die häufigsten Gegner.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_z = dct_u23_spielzeiten();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="zweite">
		<?php
		if ( count( $dct_z ) > 20 ) :
			$dct_spiele = dct_u23_spiele();
			$dct_b      = dct_u23_bilanz( $dct_spiele );
			$dct_n      = count( $dct_spiele );
			$dct_frueh  = dct_u23_daten()['frueher'];
			$dct_gegner = dct_u23_gegner();
			$dct_oft    = array_slice( $dct_gegner, 0, 10, true );
			$dct_meist  = array_sum( array_slice( current( $dct_oft ), 0, 3 ) );
			$dct_bild   = 'frauen-grenzlandstadion-2013';
			$dct_text   = get_post( 517 );
			?>
		<div class="zweite__kopf">
			<header>
				<div>
					<h1><?php the_title(); ?></h1>
					<p class="titelkopf__satz">In Gladbachs zweiter Mannschaft spielen Talente, die zu den Profis wollen, und Profis, die nach einer langen Pause wieder Spiele brauchen. Seit 1997 waren es <?php echo (int) $dct_n; ?> Ligaspiele. <a href="#z-spiele">Hier steht jedes davon</a>.</p>
				</div>
				<?php if ( isset( dct_lager()[ $dct_bild ] ) ) : ?><figure><?php echo dct_foto_html( $dct_bild, 'halb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_bild ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
			</header>
			<p class="zweite__vorn">Jede Säule ist eine Saison. Je höher sie ist, desto besser war der Platz am Ende.</p>
			<?php echo dct_u23_saeulen(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<ul class="zweite__legende" aria-hidden="true"><li><i class="ist-erster"></i>Erster</li><li><i></i>Platz 2 und schlechter</li><li><i class="ist-oben"></i>2006/07, das eine Jahr in der dritten Liga</li></ul>
			<p class="zweite__satz">Seit 1980 wurde die Zweite viermal Meister. 1997, 2006 und 2008 ging es danach eine Liga höher. 2015 nicht, da scheiterte sie in den Aufstiegsspielen an Bremen.</p>
		</div>
		<section class="zweite__tage" aria-labelledby="z-tage">
			<h2 class="ueberschrift" id="z-tage">Große Tage und ein paar seltsame</h2>
			<ul>
				<?php
				foreach ( dct_u23_tage() as $dct_t ) :
					$dct_f = isset( dct_lager()[ $dct_t[6] ] );
					?>
				<li<?php echo $dct_f ? ' class="hat-foto"' : ''; ?>>
					<?php if ( $dct_f ) : ?><figure><?php echo dct_foto_html( $dct_t[6], 'halb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_t[6] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
					<p class="zweite__wann"><?php echo esc_html( $dct_t[0] ); ?></p>
					<?php if ( $dct_t[1] ) : ?><p class="zweite__zahl"><b><?php echo esc_html( $dct_t[1] ); ?></b> <?php echo esc_html( $dct_t[2] ); ?></p><?php endif; ?>
					<h3><?php echo esc_html( $dct_t[3] ); ?></h3>
					<p><?php echo esc_html( $dct_t[4] ); ?></p>
					<p class="klein"><?php echo count( $dct_t[5] ) > 1 ? 'Quellen: ' : 'Quelle: '; ?><?php foreach ( $dct_t[5] as $dct_i => $dct_q ) : ?><?php echo $dct_i ? ', ' : ''; ?><a href="<?php echo esc_url( $dct_q[1] ); ?>"><?php echo esc_html( $dct_q[0] ); ?></a><?php endforeach; ?></p>
				</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="zweite__liste" aria-labelledby="z-spiele">
			<h2 class="ueberschrift" id="z-spiele">Jedes Spiel, Saison für Saison</h2>
			<p class="unterzeile"><?php echo esc_html( $dct_n . ' Spiele: ' . $dct_b[0] . ' Siege, ' . $dct_b[1] . ' Unentschieden, ' . $dct_b[2] . ' Niederlagen, ' . number_format( $dct_b[3], 0, ',', '.' ) . ':' . number_format( $dct_b[4], 0, ',', '.' ) . ' Tore. Tipp auf eine Saison, dann klappt sie auf.' ); ?></p>
			<ul class="zweite__legende" aria-hidden="true"><li><i class="ist-s"></i>gewonnen</li><li><i class="ist-u"></i>unentschieden</li><li><i class="ist-n"></i>verloren</li></ul>
			<div class="zweite__saisons">
				<?php
				foreach ( array_reverse( $dct_z, true ) as $dct_j => $dct_s ) {
					echo dct_u23_saison( $dct_j, $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
				}
				?>
			</div>
		</section>
		<section class="zweite__gegner" aria-labelledby="z-gegner">
			<h2 class="ueberschrift" id="z-gegner">Am häufigsten gegen Köln</h2>
			<p class="unterzeile"><?php echo esc_html( 'Die zehn häufigsten von ' . count( $dct_gegner ) . ' Gegnern seit 1997, Bilanz aus Gladbacher Sicht' ); ?></p>
			<ol>
				<?php foreach ( $dct_oft as $dct_wer => $dct_s ) : ?>
				<li><span class="zweite__wer"><?php echo esc_html( $dct_wer ); ?></span><span class="zweite__wieoft"><?php echo (int) ( $dct_s[0] + $dct_s[1] + $dct_s[2] ); ?> Spiele</span><span class="zweite__balken" style="--breit:<?php echo esc_attr( round( 100 * ( $dct_s[0] + $dct_s[1] + $dct_s[2] ) / $dct_meist, 2 ) ); ?>%"><b class="ist-s" style="--n:<?php echo (int) $dct_s[0]; ?>"><?php echo (int) $dct_s[0]; ?><span class="screen-reader-text"> gewonnen, </span></b><b class="ist-u" style="--n:<?php echo (int) $dct_s[1]; ?>"><?php echo (int) $dct_s[1]; ?><span class="screen-reader-text"> unentschieden, </span></b><b class="ist-n" style="--n:<?php echo (int) $dct_s[2]; ?>"><?php echo (int) $dct_s[2]; ?><span class="screen-reader-text"> verloren, Tore </span></b></span><span class="zweite__tore"><?php echo esc_html( $dct_s[3] . ':' . $dct_s[4] ); ?></span></li>
				<?php endforeach; ?>
			</ol>
			<details>
				<summary><?php echo esc_html( 'Alle ' . count( $dct_gegner ) . ' Gegner' ); ?></summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Gegner</th><th scope="col">Spiele</th><th scope="col">Siege</th><th scope="col">Remis</th><th scope="col">Niederlagen</th><th scope="col">Tore</th></tr></thead><tbody>
					<?php foreach ( $dct_gegner as $dct_wer => $dct_s ) : ?><tr><th scope="row"><?php echo esc_html( $dct_wer ); ?></th><td><?php echo (int) ( $dct_s[0] + $dct_s[1] + $dct_s[2] ); ?></td><td><?php echo (int) $dct_s[0]; ?></td><td><?php echo (int) $dct_s[1]; ?></td><td><?php echo (int) $dct_s[2]; ?></td><td><?php echo esc_html( $dct_s[3] . ':' . $dct_s[4] ); ?></td></tr><?php endforeach; ?>
				</tbody></table></div>
			</details>
			<details>
				<summary><?php echo esc_html( 'Die Jahre davor, ' . dct_zeit_name( $dct_frueh[0][0] ) . ' bis ' . dct_zeit_name( end( $dct_frueh )[0] ) ); ?></summary>
				<div class="rolle"><table class="tabelle"><caption class="screen-reader-text">Verbandsliga Niederrhein</caption><thead><tr><th scope="col">Saison</th><th scope="col">Platz</th><th scope="col">Tore</th><th scope="col">Punkte</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_frueh ) as $dct_s ) : ?><tr><th scope="row"><?php echo esc_html( dct_zeit_name( $dct_s[0] ) ); ?></th><td><?php echo (int) $dct_s[3]; ?></td><td><?php echo esc_html( $dct_s[4] . ':' . $dct_s[5] ); ?></td><td><?php echo esc_html( $dct_s[6] ); ?></td></tr><?php endforeach; ?>
				</tbody></table></div>
				<p class="klein">Alle 17 Jahre spielte die Zweite in der Verbandsliga Niederrhein. Einzelne Spiele aus dieser Zeit haben wir noch nicht gefunden. Bis 1995 gab es zwei Punkte für einen Sieg.</p>
			</details>
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<?php if ( $dct_text && 'publish' === $dct_text->post_status ) : ?><p>Wie die laufende Saison aussieht: <a href="<?php echo esc_url( get_permalink( $dct_text ) ); ?>"><?php echo esc_html( get_the_title( $dct_text ) ); ?></a></p><?php endif; ?>
			<p class="klein">Alle Ergebnisse und Tabellen stammen aus der <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach#Borussia_M%C3%B6nchengladbach_II_(U23)">Wikipedia</a> (<a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de">CC BY-SA 4.0</a>). 203 Spiele haben wir mit <a href="https://www.openligadb.de/">OpenLigaDB</a> verglichen. In allen <?php echo count( $dct_z ); ?> Spielzeiten ergeben die Spiele zusammen genau die Abschlusstabelle. Gestrichene Spiele stehen in der Liste, zählen aber nicht mit. Ein Stern heißt, dass am grünen Tisch entschieden wurde. Die laufende Saison kommt nach dem letzten Spieltag dazu.<?php echo dct_csv_hinweis( 'u23' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Zahlen der U23 sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
