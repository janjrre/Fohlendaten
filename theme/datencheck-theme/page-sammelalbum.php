<?php
/**
 * Seite „Das Sammelalbum“: alle Gladbacher als Klebebilder nach Jahrzehnten, mit freien Plätzen für die, von denen es noch kein freies Foto gibt.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_seiten = dct_sammel_seiten();
$dct_alle   = dct_sammel_plaetze();
$dct_da     = dct_sammel_da( $dct_alle );
$dct_fehlt  = count( $dct_alle ) - $dct_da;
$dct_stapel = array_filter( DCT_SAMMEL_STAPEL, fn( $id ) => isset( dct_sammel_bilder()[ $id ] ) );
while ( have_posts() ) :
	the_post();
	?>
<main id="main" class="sammel">
	<header class="sammel__kopf">
		<div class="sammel__vorn">
			<h1><?php the_title(); ?></h1>
			<p class="titelkopf__satz"><?php echo esc_html( 'Für jeden der ' . count( $dct_alle ) . ' Gladbacher, die wir kennen, ist hier ein Platz. ' . $dct_da . ' sind schon eingeklebt, ' . $dct_fehlt . ' fehlen uns noch. Tipp auf einen, dann kommst du zu seiner Seite.' ); ?></p>
			<p><a class="knopf" href="#mitmachen">Hast du einen, der uns fehlt?</a></p>
		</div>
		<?php if ( count( $dct_stapel ) > 3 ) : ?>
		<ul class="sammel__stapel"><?php foreach ( $dct_stapel as $dct_id ) : ?><li><a href="<?php echo esc_url( dct_gladbacher_url( $dct_id ) ); ?>"><?php echo dct_sammel_bild( $dct_id, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><span class="screen-reader-text"><?php echo esc_html( $dct_alle[ $dct_id ]['e']['n'] ); ?></span></a></li><?php endforeach; ?></ul>
		<?php endif; ?>
		<nav class="sammel__inhalt" aria-label="Seiten im Album">
			<ol><?php foreach ( $dct_seiten as $dct_jahr => $dct_p ) : ?><li><a href="#s-<?php echo (int) $dct_jahr; ?>"><b><?php echo esc_html( dct_sammel_name( $dct_jahr ) ); ?></b> <span><?php echo esc_html( dct_sammel_da( $dct_p ) . ' von ' . count( $dct_p ) ); ?></span><?php echo dct_sammel_klein( $dct_p, 8 ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></a></li><?php endforeach; ?></ol>
		</nav>
	</header>
	<form class="sammel__wahl mit-js" aria-label="Plätze im Album auswählen">
		<p role="group" aria-label="Auswahl"><?php foreach ( array( '' => 'Alle ' . count( $dct_alle ), 'da' => 'Eingeklebt ' . $dct_da, 'leer' => 'Fehlen ' . $dct_fehlt ) as $dct_k => $dct_t ) : ?><button type="button" data-zeig="<?php echo esc_attr( $dct_k ); ?>" aria-pressed="<?php echo '' === $dct_k ? 'true' : 'false'; ?>"><?php echo esc_html( $dct_t ); ?></button><?php endforeach; ?></p>
	</form>
	<?php foreach ( $dct_seiten as $dct_jahr => $dct_p ) : $dct_n = dct_sammel_da( $dct_p ); ?>
	<section class="sammel__seite" id="s-<?php echo (int) $dct_jahr; ?>" aria-labelledby="h-<?php echo (int) $dct_jahr; ?>">
		<header><h2 id="h-<?php echo (int) $dct_jahr; ?>"><?php echo esc_html( dct_sammel_name( $dct_jahr ) ); ?></h2> <p><b><?php echo (int) $dct_n; ?></b> von <?php echo count( $dct_p ); ?> eingeklebt</p></header>
		<?php if ( 1950 === $dct_jahr ) : ?><p class="sammel__hinweis">Aus diesen Jahren fehlen uns nicht nur Bilder, sondern auch noch Namen.</p><?php endif; ?>
		<ul><?php foreach ( $dct_p as $dct_id => $dct_x ) { echo dct_sammel_platz( $dct_id, $dct_x ) . ' '; } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul>
		<?php if ( $dct_n ) : ?><details class="klapp sammel__wer"><summary><?php echo esc_html( 1 === $dct_n ? 'Von wem das Foto ist' : 'Von wem diese ' . dct_zahlwort( $dct_n ) . ' Fotos sind' ); ?></summary><p>Alle Bilder sind Ausschnitte.</p><ul><?php echo dct_sammel_nachweise( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></details><?php endif; ?>
	</section>
	<?php endforeach; ?>
	<section class="sammel__bitte" id="mitmachen" aria-labelledby="h-bitte">
		<div>
			<h2 id="h-bitte">Hast du einen, der&nbsp;uns fehlt?</h2>
			<p><?php echo esc_html( 'Vielleicht liegt bei dir ein Foto vom Training am Bökelberg oder aus dem Trainingslager. Von ' . $dct_fehlt . ' Gladbachern haben wir noch keins gefunden, das wir zeigen dürfen. Schick uns deins, dann kommt er ins Album und auf seine eigene Seite.' ); ?></p>
			<p><a class="knopf" href="<?php echo esc_attr( dct_sammel_mail() ); ?>">Foto per Mail schicken</a></p>
			<p class="klein"><?php echo esc_html( 'An ' . dct_sammel_adresse() . '. Die Mail ist schon vorbereitet.' ); ?></p>
		</div>
		<dl>
			<div><dt>Ein eigenes Foto</dt><dd>Du hast es selbst gemacht, ein Scan vom Papierbild geht auch. Zeitungsbilder, Autogrammkarten und alte Sammelbilder gehen leider nicht, die Rechte daran haben andere.</dd></div>
			<div><dt>Wer, wann und wo</dt><dd>Eine Zeile reicht, zum Beispiel: Peter Wynhoff beim Training am Bökelberg, Sommer 1994.</dd></div>
			<div><dt>Ein Name fürs Bild</dt><dd>Er steht daneben, wie bei allen Fotos hier. Ein Spitzname geht auch.</dd></div>
			<div><dt>Deine Erlaubnis</dt><dd>Das Foto bleibt deins. Du erlaubst uns, es hier zu zeigen und dafür zuzuschneiden, auch wenn auf der Seite später einmal Werbung steht. Das kannst du jederzeit zurücknehmen.</dd></div>
		</dl>
	</section>
	<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="sammel__text entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
</main>
	<?php
endwhile;
get_footer();
