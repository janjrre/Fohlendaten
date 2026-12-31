<?php
/**
 * Seite „Jedes Spiel“: Das Bild aller Ligaspiele bleibt stehen, daneben läuft der Text. Am Ende kann man selbst suchen.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle     = dct_trainer_spiele();
$dct_schritte = dct_feld_schritte();
$dct_b        = dct_feld_bilanz( $dct_alle );
$dct_zahl     = fn( $n ) => number_format( $n, 0, ',', '.' );
$dct_hoch     = dct_feld_hoch();
$dct_gegner   = array();
foreach ( $dct_alle as $dct_s ) {
	$dct_v                = dct_gegner_heute( $dct_s['gegner'] );
	$dct_gegner[ $dct_v ] = ( $dct_gegner[ $dct_v ] ?? 0 ) + 1;
}
ksort( $dct_gegner, SORT_NATURAL | SORT_FLAG_CASE );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="jedes" data-daten="<?php echo esc_url( get_template_directory_uri() . '/daten/alle-spiele.json?ver=' . DCT_VERSION ); ?>">
		<div class="jedes__raster">
			<header class="jedes__kopf">
				<h1><?php the_title(); ?></h1>
				<p class="jedes__satz"><?php echo esc_html( $dct_zahl( count( $dct_alle ) ) . ' Ligaspiele in einem Bild. Jede Zeile ist eine Spielzeit, jedes Kästchen ein Spiel, links das erste und rechts das letzte.' ); ?></p>
				<ul class="jedes__legende"><li class="ist-s"><?php echo esc_html( $dct_b[0] . ' Siege' ); ?></li><li class="ist-u"><?php echo esc_html( $dct_b[1] . ' Remis' ); ?></li><li class="ist-n"><?php echo esc_html( $dct_b[2] . ' Niederlagen' ); ?></li></ul>
			</header>
			<div class="jedes__bild">
				<p class="jedes__achse" aria-hidden="true"><span>Erstes Spiel</span><span>Letztes Spiel</span></p>
				<div class="jedes__feld">
					<?php echo dct_feld_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
					<?php foreach ( dct_feld_zeilen() as $dct_j => $dct_y ) : ?>
						<?php if ( 0 === $dct_j % 10 || 1965 === $dct_j ) : ?><span class="jedes__jahr" data-jahr="<?php echo (int) $dct_j; ?>" style="top:<?php echo esc_attr( round( ( $dct_y + .4 ) / $dct_hoch * 100, 3 ) ); ?>%" aria-hidden="true"><?php echo (int) $dct_j; ?></span><?php endif; ?>
					<?php endforeach; ?>
				</div>
				<p class="jedes__zeile" role="status"></p>
			</div>
			<div class="jedes__schritte">
				<?php foreach ( $dct_schritte as $dct_s ) : ?>
					<section class="jedes__schritt" data-bild="<?php echo esc_attr( wp_json_encode( $dct_s[2] ) ); ?>">
						<h2><?php echo esc_html( $dct_s[0] ); ?></h2>
						<p><?php echo esc_html( $dct_s[1] ); ?></p>
						<?php if ( ! empty( $dct_s[3] ) ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_s[3][0] ); ?>"><?php echo esc_html( $dct_s[3][1] ); ?></a></p><?php endif; ?>
					</section>
				<?php endforeach; ?>
				<section class="jedes__schritt jedes__schritt--selbst" data-bild="{}" hidden>
					<h2>Jetzt du</h2>
					<p>Such dir einen Gegner oder einen Trainer aus. Oder tippe auf ein Kästchen, dann steht unter dem Bild, welches Spiel das war.</p>
					<form class="jedes__wahl" autocomplete="off">
						<p><label for="j-gegner">Gegner</label><select id="j-gegner"><option value="">Alle Gegner</option><?php foreach ( $dct_gegner as $dct_g => $dct_m ) : ?><option value="<?php echo esc_attr( $dct_g ); ?>"><?php echo esc_html( $dct_g . ' (' . $dct_m . ')' ); ?></option><?php endforeach; ?></select></p>
						<p><label for="j-trainer">Trainer</label><select id="j-trainer"><option value="">Alle Trainer</option></select></p>
						<fieldset><legend>Ordnen nach</legend><?php foreach ( array( 'zeit' => 'Datum', 'ort' => 'Ort', 'ergebnis' => 'Ergebnis' ) as $dct_w => $dct_name ) : ?><label><input type="radio" name="j-ordnung" value="<?php echo esc_attr( $dct_w ); ?>"<?php checked( $dct_w, 'zeit' ); ?>><span><?php echo esc_html( $dct_name ); ?></span></label><?php endforeach; ?></fieldset>
					</form>
					<p class="jedes__summe" role="status"></p>
				</section>
			</div>
		</div>
		<section class="jedes__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<h2>Woher die Zahlen kommen</h2>
			<p>Dabei sind alle Spiele in der Bundesliga und in der zweiten Liga seit dem Aufstieg 1965, in der Reihenfolge, in der sie gespielt wurden. Pokal, Europapokal und die Relegation 2011 fehlen. Eine Zeile ist länger als die anderen: 1991/92 spielten nach der Wiedervereinigung 20 Vereine in der Bundesliga, also gab es 38 Spieltage.</p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<script type="application/json" id="j-extra"><?php echo wp_json_encode( dct_feld_extra(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
	</main>
	<?php
endwhile;
get_footer();
