<?php
/**
 * Seite „Über wie viele Ecken?“: Zwei Gladbacher wählen und sehen, über welche Mitspieler sie sich kennen.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_leute = dct_ecken_leute();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="ecken">
		<?php
		if ( count( $dct_leute ) > 300 && isset( $dct_leute[ DCT_ECKEN_START[0] ], $dct_leute[ DCT_ECKEN_START[1] ], $dct_leute[ DCT_ECKEN_MITTE ], $dct_leute[ DCT_ECKEN_ERSTER ] ) ) :
			$dct_weg   = dct_ecken_weg( ...DCT_ECKEN_START );
			$dct_zahl  = dct_ecken_wege_zahl( ...DCT_ECKEN_START );
			$dct_mitte = $dct_leute[ DCT_ECKEN_MITTE ];
			$dct_ringe = dct_ecken_ringe( DCT_ECKEN_MITTE );
			$dct_lang  = dct_ecken_laengste();
			$dct_ende  = $dct_leute[ end( $dct_lang ) ];
			$dct_viele = array_map( 'count', dct_ecken_netz() );
			$dct_ohne  = array_filter( $dct_viele, fn( $n ) => ! $n );
			arsort( $dct_viele );
			$dct_zehn = array_slice( $dct_viele, 0, 10, true );
			$dct_foto = isset( dct_lager()['uwe-kamps-2015'] ) ? 'uwe-kamps-2015' : '';
			$dct_tsd  = fn( $n ) => number_format( $n, 0, ',', '.' );
			?>
		<div class="ecken__kopf" data-ecken>
			<script type="application/json"><?php echo wp_json_encode( dct_ecken_auswahl(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Als Netzer ging, war Reus noch lange nicht geboren. Trotzdem kennen sich die beiden über ein paar Ecken. Jeder Mann dazwischen stand mit dem vorigen und mit dem nächsten im selben Kader.</p>
			</header>
			<div class="ecken__wahl mit-js">
				<div class="ecken__zwei">
					<?php foreach ( DCT_ECKEN_START as $dct_i => $dct_id ) : ?>
						<?php $dct_e = $dct_leute[ $dct_id ]; ?>
					<button type="button" data-wer="<?php echo (int) $dct_i; ?>" aria-expanded="false" aria-controls="e-suchen"><?php echo dct_lager_gesicht_immer( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><span><small><?php echo $dct_i ? 'Zu' : 'Von'; ?></small><b><?php echo esc_html( $dct_e['n'] ); ?></b><small><?php echo esc_html( dct_gladbacher_zeit( $dct_e ) ); ?></small></span></button>
					<?php endforeach; ?>
				</div>
				<div class="ecken__suchen" id="e-suchen" hidden>
					<h2 id="e-frage" tabindex="-1">Wer steht am Anfang?</h2>
					<p class="ecken__feld"><label for="e-suche">Name suchen</label><input type="search" id="e-suche" autocomplete="off" autocapitalize="off" spellcheck="false"></p>
					<ul class="ecken__leute"></ul>
					<p class="ecken__mehr"><button type="button" data-mehr hidden>Mehr zeigen</button> <button type="button" data-doch>Schließen</button></p>
				</div>
				<div class="ecken__proben" role="group" aria-label="Zum Ausprobieren"><?php foreach ( DCT_ECKEN_PAARE as $dct_p ) : ?><?php if ( isset( $dct_leute[ $dct_p[0] ], $dct_leute[ $dct_p[1] ] ) ) : ?><button type="button" data-paar="<?php echo esc_attr( implode( '+', $dct_p ) ); ?>"><?php echo esc_html( dct_gladbacher_nach( $dct_leute[ $dct_p[0] ] ) . ' und ' . dct_gladbacher_nach( $dct_leute[ $dct_p[1] ] ) ); ?></button><?php endif; ?><?php endforeach; ?><button type="button" data-zufall>Zwei zufällige</button></div>
			</div>
			<section class="ecken__weg" aria-labelledby="e-zahl">
				<h2 id="e-zahl" tabindex="-1"><?php echo esc_html( dct_ecken_titel( $dct_weg ) ); ?></h2>
				<p class="ecken__satz"><?php echo esc_html( 'So weit ist es von ' . $dct_leute[ DCT_ECKEN_START[0] ]['n'] . ' zu ' . $dct_leute[ DCT_ECKEN_START[1] ]['n'] . '. ' . $dct_tsd( $dct_zahl ) . ' Wege sind gleich kurz, das ist einer davon.' ); ?></p>
				<div class="ecken__plan"><?php echo dct_ecken_kette( $dct_weg ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
				<p class="ecken__legende"><span><i></i>Jahre in Gladbach</span><span><i class="ist-bruecke"></i>zusammen im Kader</span></p>
				<p class="ecken__knoepfe mit-js"><button type="button" class="knopf" data-anders>Anderer Weg</button> <button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
				<p class="ecken__status" role="status"></p>
			</section>
		</div>
		<section class="ecken__mitte<?php echo $dct_foto ? ' hat-foto' : ''; ?>" aria-labelledby="e-mitte">
			<div>
				<h2 class="ueberschrift" id="e-mitte"><?php echo esc_html( $dct_mitte['n'] . ' kennt sie fast alle' ); ?></h2>
				<p><?php echo esc_html( dct_zahlwort( count( $dct_mitte['j'] ) ) . ' Spielzeiten lang stand er im Kader, und ' . $dct_ringe[0] . ' Gladbacher mit ihm. So viele Mitspieler hatte kein anderer. Von ihm aus ist fast jeder höchstens ' . dct_zahlwort( max( array_keys( $dct_ringe ) ) ) . ' Ecken weit weg. Im Schnitt ist niemand so nah an allen.' ); ?></p>
				<ul class="ecken__ringe">
					<?php foreach ( $dct_ringe as $dct_n => $dct_wie ) : ?>
					<li><?php echo dct_ecken_kaestchen( $dct_wie ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><b><?php echo (int) $dct_wie; ?></b> <span><?php echo esc_html( $dct_n ? 'über ' . ( 1 === $dct_n ? 'eine Ecke' : dct_zahlwort( $dct_n ) . ' Ecken' ) : 'mit ihm im Kader' ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php if ( $dct_foto ) : ?>
			<figure><?php echo dct_foto_html( $dct_foto, 'mittel-breit', '50% 20%' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
			<?php endif; ?>
		</section>
		<section class="ecken__lang" aria-labelledby="e-lang">
			<h2 id="e-lang"><?php echo esc_html( 'In ' . dct_zahlwort( count( $dct_lang ) ) . ' Mann von ' . $dct_leute[ DCT_ECKEN_ERSTER ]['j'][0] . ' bis heute' ); ?></h2>
			<p><?php echo esc_html( $dct_leute[ DCT_ECKEN_ERSTER ]['n'] . ' wurde 1936 Gladbachs erster Nationalspieler. Zu ' . $dct_ende['n'] . ' sind es ' . dct_zahlwort( count( $dct_lang ) - 2 ) . ' Ecken. Weiter auseinander liegen in unserem Archiv keine zwei.' ); ?></p>
			<?php echo dct_ecken_kette( $dct_lang ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="ecken__viele" aria-labelledby="e-viele">
			<div>
				<h2 class="ueberschrift" id="e-viele">Die meisten Mitspieler</h2>
				<p class="unterzeile">So viele andere Gladbacher standen in ihren Jahren im Kader</p>
				<ol>
					<?php foreach ( $dct_zehn as $dct_id => $dct_n ) : ?>
					<li><?php echo dct_lager_gesicht_immer( $dct_leute[ $dct_id ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><div><h3><?php echo dct_gladbacher_link( $dct_leute[ $dct_id ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></h3><p><?php echo esc_html( dct_gladbacher_zeit( $dct_leute[ $dct_id ] ) ); ?></p></div><b><?php echo (int) $dct_n; ?></b><i aria-hidden="true" style="width:<?php echo esc_attr( round( 100 * $dct_n / max( $dct_zehn ), 1 ) ); ?>%"></i></li>
					<?php endforeach; ?>
				</ol>
			</div>
			<div class="ecken__wie">
				<h2 class="ueberschrift">So zählen wir</h2>
				<p>Zwei kennen sich, wenn sie zur selben Zeit im Kader standen. Ob sie auch zusammen auf dem Platz waren, sagt das nicht. Bei vielen wissen wir nur, in welchem Jahr sie kamen oder gingen, und nicht den Monat.</p>
				<p>Aus der Zeit vor 1963 haben wir längst nicht jeden Spieler. Ein Weg dorthin kann deshalb in Wirklichkeit kürzer sein.</p>
				<?php if ( array( 'edmund-pulheim' ) === array_keys( $dct_ohne ) ) : ?>
				<p><?php echo dct_gladbacher_link( $dct_leute[ array_key_first( $dct_ohne ) ] ) . esc_html( ' ist der Einzige, zu dem kein Weg führt. Von denen, die Ende der Zwanziger mit ihm spielten, steht noch keiner in unserem Archiv.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				<?php endif; ?>
				<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
				<p class="klein"><?php echo esc_html( 'Wer wann im Kader stand, kommt aus unserem Archiv der ' . count( dct_gladbacher() ) . ' Gladbacher, nach Wikidata (CC0) und Wikipedia.' ) . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			</div>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieler sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
