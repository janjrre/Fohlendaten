<?php
/**
 * Seite „Heißt einer wie du?“: Namen eintippen und sehen, wer bei Gladbach so hieß. Darunter alle Vornamen in einem Bild, der häufigste als Mannschaft,
 * die Zeit der großen Namen, ihre Verwandten in anderen Sprachen und die ganze Liste von A bis Z.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$dct_alle = dct_vornamen();
	?>
	<main id="main" class="heisst">
		<?php if ( count( $dct_alle ) > 20 ) : ?>
		<div class="heisst__kopf" data-heisst>
			<script type="application/json"><?php echo wp_json_encode( dct_vornamen_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( dct_vornamen_satz() ); ?></p>
			</header>
			<form class="heisst__form mit-js" novalidate>
				<label for="h-name">Ich heiße</label>
				<input id="h-name" type="text" autocomplete="off" autocapitalize="words" spellcheck="false" enterkeyhint="search" maxlength="40" aria-describedby="h-hinweis">
				<p id="h-hinweis" class="klein">Vorname oder Nachname. Er bleibt in deinem Browser.</p>
			</form>
			<p class="heisst__proben mit-js"><span>Zum Beispiel</span> <?php foreach ( array( 'Jan', 'Andrea', 'Mike', 'Schulz' ) as $dct_n ) : ?><button type="button" data-probe><?php echo esc_html( $dct_n ); ?></button> <?php endforeach; ?></p>
			<div class="heisst__ergebnis" hidden></div>
			<p class="screen-reader-text" role="status"></p>
		</div>
		<section class="heisst__bild" aria-labelledby="h-wand">
			<h2 class="ueberschrift" id="h-wand"><?php echo esc_html( 'Von ' . array_key_first( $dct_alle ) . ' bis ' . array_key_last( $dct_alle ) ); ?></h2>
			<p><?php echo esc_html( 'Alle Vornamen in der Reihenfolge, in der sie zu Gladbach kamen. Je größer, desto öfter.' ); ?> <span class="mit-js-satz">Tipp auf einen Namen, dann steht oben, wer so hieß.</span> <span class="heisst__farbe">Grün: So heißt heute noch einer im Kader.</span></p>
			<?php echo dct_vornamen_wand(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
			<?php
			list( $dct_oft, $dct_feld ) = dct_vornamen_elf();
			list( $dct_t, $dct_s )      = dct_vornamen_elf_text();
			?>
		<section class="heisst__elf" aria-labelledby="h-elf">
			<div>
				<h2 class="ueberschrift" id="h-elf"><?php echo esc_html( $dct_t ); ?></h2>
				<?php foreach ( $dct_s as $dct_p ) : ?><p><?php echo dct_namen_satz( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php endforeach; ?>
				<?php if ( 'Thomas' === $dct_oft && isset( dct_lager()['thomas-kleine-2012'] ) ) : ?>
				<figure><?php echo dct_foto_html( 'thomas-kleine-2012', 'mittel', '50% 30%' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( 'thomas-kleine-2012' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
				<?php endif; ?>
			</div>
			<div class="heisst__feld">
				<?php foreach ( array_reverse( $dct_feld, true ) as $dct_wo => $dct_reihe ) : ?>
				<div class="heisst__reihe">
					<h3><?php echo esc_html( $dct_wo ); ?></h3>
					<?php if ( $dct_reihe ) : ?>
					<ul>
						<?php foreach ( $dct_reihe as $dct_e ) : ?>
						<li><?php echo dct_gladbacher_link( $dct_e, dct_gladbacher_nach( $dct_e ) ) . ' <small>' . esc_html( dct_gladbacher_zeit( $dct_e ) ) . '</small>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></li>
						<?php endforeach; ?>
					</ul>
					<?php else : ?>
					<p class="heisst__leer">Keiner</p>
					<?php endif; ?>
				</div>
				<?php endforeach; ?>
			</div>
		</section>
			<?php
			$dct_zeiten = dct_vornamen_zeiten();
			$dct_bis    = (int) wp_date( 'Y' ) + 1;
			?>
		<section class="heisst__zeiten" aria-labelledby="h-zeiten">
			<h2 class="ueberschrift" id="h-zeiten">Jeder Name hatte seine Zeit</h2>
			<p>Jeder Strich ist ein Spieler, so lang wie seine Jahre bei Gladbach. Grün ist, wer noch da ist.</p>
			<ol style="--n:<?php echo (int) ( $dct_bis - DCT_VORNAMEN_AB ); ?>">
				<?php foreach ( $dct_zeiten as list( $dct_n, $dct_leute, $dct_bahnen ) ) : ?>
				<li><h3><?php echo esc_html( $dct_n ); ?></h3><p><?php echo esc_html( dct_mal( count( $dct_leute ), true ) . ', ' . dct_vornamen_spanne( $dct_leute ) ); ?></p><?php echo dct_vornamen_bahnen( $dct_bahnen, DCT_VORNAMEN_AB, $dct_bis ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></li>
				<?php endforeach; ?>
			</ol>
			<p class="heisst__achse" aria-hidden="true"><?php foreach ( array( 1950, 1970, 1990, 2010 ) as $dct_j ) { echo '<span style="--x:' . esc_attr( round( ( $dct_j - DCT_VORNAMEN_AB ) / ( $dct_bis - DCT_VORNAMEN_AB ), 4 ) ) . '">' . (int) $dct_j . '</span>'; } ?></p>
		</section>
			<?php $dct_sippen = array_slice( dct_vornamen_sippen(), 0, 6 ); ?>
		<section class="heisst__sippen" aria-labelledby="h-sippen">
			<h2 class="ueberschrift" id="h-sippen"><?php echo esc_html( $dct_sippen[0][0] === $dct_oft ? 'Ein Name, viele Sprachen' : 'Eigentlich gewinnt ' . $dct_sippen[0][0] ); ?></h2>
			<p><?php echo esc_html( 'Hans, Jan, Juan und Giovanni sind alle derselbe Name. Zählt man solche Verwandten zusammen, liegt ' . $dct_sippen[0][0] . ' mit ' . $dct_sippen[0][1] . ' Gladbachern vorn.' ); ?></p>
			<ol>
				<?php foreach ( $dct_sippen as list( $dct_n, $dct_x, $dct_formen ) ) : ?>
				<li><h3><b><?php echo (int) $dct_x; ?></b> <?php echo esc_html( $dct_n ); ?></h3><p><?php echo implode( ', ', array_map( fn( $f, $x ) => '<span>' . esc_html( $f ) . ( $x > 1 ? ' <small>' . $x . '</small>' : '' ) . '</span>', array_keys( $dct_formen ), $dct_formen ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Namen escaped, sonst nur Zahlen ?></p></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="heisst__liste" aria-labelledby="h-liste">
			<details>
				<summary><h2 class="ueberschrift" id="h-liste"><?php echo esc_html( 'Alle ' . count( $dct_alle ) . ' Vornamen von A bis Z' ); ?></h2></summary>
				<?php
				$dct_abc = $dct_alle;
				uksort( $dct_abc, fn( $a, $b ) => strcasecmp( remove_accents( $a ), remove_accents( $b ) ) );
				?>
				<dl>
					<?php foreach ( $dct_abc as $dct_n => $dct_leute ) : ?>
					<div><dt><?php echo esc_html( $dct_n ); ?></dt><dd><?php echo implode( ', ', array_map( fn( $e ) => dct_gladbacher_link( $e, dct_vornamen_nach( $e ) ? dct_vornamen_nach( $e ) : 'spielte ohne Nachnamen' ), $dct_leute ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</details>
		</section>
		<section class="heisst__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Gezählt wird der Name, unter dem einer spielte: Jupp statt Josef, Berti statt Hans-Hubert. Dabei sind alle Spieler, die bei uns eine <a href="<?php echo esc_url( dct_seite_url( 'gladbacher' ) ); ?>">eigene Seite</a> haben. Von den Frauen sind noch keine ganzen Listen frei zu haben, deshalb findet die Suche dort erst <?php echo esc_html( dct_zahlwort( count( DCT_VORNAMEN_FRAUEN ) ) ); ?> Namen.</p>
			<p class="klein">Welche Namen zusammengehören, steht in den Artikeln der <a href="https://de.wikipedia.org/wiki/Kategorie:M%C3%A4nnlicher_Vorname" rel="noopener">Wikipedia zu den Vornamen</a>. <?php echo wp_kses_post( dct_gladbacher_quelle( null, false ) ); ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Namen sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
