<?php
/**
 * Seite „Stadionheft“: das nächste Spiel auf acht kleinen Seiten, zum Blättern auf dem Bildschirm und zum Drucken auf ein Blatt A4.
 */
defined( 'ABSPATH' ) || exit;
$dct_s = dct_heft_spiel();
if ( $dct_s ) {
	// Nur mit dieser Klasse druckt die Seite allein das Heft.
	add_filter( 'body_class', fn( $k ) => array_merge( $k, array( 'druckt-heft' ) ) );
}
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="heft">
		<div class="titelkopf heft__oben">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( $dct_s ? 'Ein Blatt A4, ein Schnitt, ein paar Falze: So kommt das Spiel gegen ' . dct_gegner_den( dct_heft_gegner( $dct_s ) ) . ' in die Hosentasche. ' . ( dct_tabelle_da( dct_saison() ) ? 'Mit Tabelle, allen Duellen' : 'Mit allen Duellen' ) . ' und Platz für deine Elf.' : 'Ein Blatt A4, ein Schnitt, ein paar Falze: So kommt das nächste Spiel in die Hosentasche. Das Heft erscheint wieder, sobald der nächste Anpfiff feststeht.' ); ?></p>
			</header>
			<?php if ( $dct_s ) : ?>
			<div>
			<p class="heft__drucken mit-js"><button type="button" class="knopf" data-drucken>Heft drucken</button></p>
			<p class="heft__sparen mit-js"><label><input type="checkbox" data-sparen autocomplete="off"> Tinte sparen</label></p>
			<p class="heft__rat ohne-js">Drucken kannst du es über das Menü deines Browsers.</p>
			<p class="heft__rat">A4, ohne Ränder, 100&nbsp;Prozent. Hintergründe mitdrucken, sonst fehlt das Grün.</p>
			</div>
			<?php endif; ?>
		</div>
		<?php if ( $dct_s ) : ?>
		<?php // Am Papierformat hängt der Druck. Safari kennt nur den Rand, deshalb liegt das Blatt hochkant. ?>
		<style>@page { size: A4 portrait; margin: 0; }</style>
		<div class="heft__schau">
			<div class="heft__rolle" tabindex="0" role="region" aria-label="Die acht Seiten des Hefts">
				<ol class="heft__bogen">
					<?php foreach ( dct_heft_seiten( $dct_s ) as $dct_i => $dct_h ) : ?>
					<li class="heft__platz ist-<?php echo (int) $dct_i + 1; ?>"><div class="heft__seite heft__seite--<?php echo esc_attr( $dct_h[0] ); ?>"><?php echo $dct_h[1]; // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></div></li>
					<?php endforeach; ?>
				</ol>
			</div>
			<p class="heft__blaettern mit-js"><button type="button" data-weg="-1">Zurück</button><button type="button" data-weg="1">Weiter</button></p>
		</div>
		<section class="heft__falten" aria-labelledby="h-falten">
			<h2 class="ueberschrift" id="h-falten">Vom Blatt zum Heft</h2>
			<ol>
				<?php foreach ( dct_heft_schritte() as $dct_w ) : ?>
				<li><svg viewBox="0 0 120 84" aria-hidden="true" focusable="false"><?php echo $dct_w[2]; // phpcs:ignore WordPress.Security.EscapeOutput -- feste Zeichnung ?></svg><h3><?php echo esc_html( $dct_w[0] ); ?></h3><p><?php echo esc_html( $dct_w[1] ); ?></p></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php endif; ?>
		<?php if ( trim( get_the_content() ) ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
