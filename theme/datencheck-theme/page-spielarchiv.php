<?php
/**
 * Seite „Spielarchiv“: Ergebnisfeld zum Antippen, Filter nach Gegner, Ort und Zeit, darunter Serien und Rekorde.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle    = dct_alle_spiele();
$dct_n       = count( $dct_alle );
$dct_zahl    = array( 0, 0, 0, 0, 0 );
$dct_gegner  = array();
$dct_storys  = array();
foreach ( $dct_alle as $dct_s ) {
	++$dct_zahl[ $dct_s['tore'] > $dct_s['gegen'] ? 0 : ( $dct_s['tore'] === $dct_s['gegen'] ? 1 : 2 ) ];
	$dct_zahl[3] += $dct_s['tore'];
	$dct_zahl[4] += $dct_s['gegen'];
	$dct_v                = dct_gegner_heute( $dct_s['gegner'] );
	$dct_gegner[ $dct_v ] = ( $dct_gegner[ $dct_v ] ?? 0 ) + 1;
}
ksort( $dct_gegner, SORT_NATURAL | SORT_FLAG_CASE );
foreach ( dct_tag_geschichten() as $dct_t => $dct_g ) {
	foreach ( $dct_g as $dct_p ) {
		$dct_storys[ $dct_p[1] . $dct_t ] = $dct_p[0];
	}
}
$dct_neu   = array_values( array_map( fn( $s ) => array( dct_tag( $s['datum'] ), (int) $s['heim'], $s['gegner'], $s['tore'], $s['gegen'], $s['schuetzen'] ), array_filter( $dct_alle, fn( $s ) => ! empty( $s['laeuft'] ) ) ) );
$dct_hoch  = $dct_alle;
usort( $dct_hoch, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'] ) );
$dct_tief  = array_reverse( $dct_hoch );
usort( $dct_tief, fn( $a, $b ) => array( $b['gegen'] - $b['tore'], $b['gegen'] ) <=> array( $a['gegen'] - $a['tore'], $a['gegen'] ) );
$dct_punkt = fn( $n ) => number_format( $n, 0, ',', '.' );
$dct_bilanz = dct_gegner_bilanzen();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="archiv" data-daten="<?php echo esc_url( get_template_directory_uri() . '/daten/alle-spiele.json?ver=' . DCT_VERSION ); ?>">
		<header class="titelkopf">
			<h1><?php the_title(); ?></h1>
			<p class="titelkopf__satz"><?php echo esc_html( 'Alle ' . $dct_punkt( $dct_n ) . ' Ligaspiele von Borussia Mönchengladbach seit dem Aufstieg 1965. Tipp auf ein Ergebnis und sieh nach, wann es das gab.' ); ?></p>
		</header>
		<?php if ( $dct_n ) : ?>
		<section class="archiv__suche" aria-label="Spiele suchen">
			<noscript><p>Zum Antippen und Filtern braucht diese Seite JavaScript. Die Zahlen im Feld stimmen auch so.</p></noscript>
			<form class="archiv__filter mit-js" autocomplete="off">
				<p><label for="a-gegner">Gegner</label><select id="a-gegner"><option value="">Alle Gegner</option><?php foreach ( $dct_gegner as $dct_g => $dct_m ) : ?><option value="<?php echo esc_attr( $dct_g ); ?>"><?php echo esc_html( $dct_g . ' (' . $dct_m . ')' ); ?></option><?php endforeach; ?></select></p>
				<p><label for="a-zeit">Zeit</label><select id="a-zeit"><option value="">Seit 1965</option><?php foreach ( array( '2020er' => 2020, '2010er' => 2010, '2000er' => 2000, '90er' => 1990, '80er' => 1980, '70er' => 1970, '60er' => 1960 ) as $dct_name => $dct_j ) : ?><option value="<?php echo (int) $dct_j; ?>"><?php echo esc_html( $dct_name ); ?></option><?php endforeach; ?></select></p>
				<fieldset><legend>Wo</legend><button type="button" class="archiv__leeren archiv__leeren--filter" data-leer hidden>Filter löschen</button><?php foreach ( array( '' => 'Überall', 'h' => 'Zu Hause', 'a' => 'Auswärts' ) as $dct_w => $dct_name ) : ?><label><input type="radio" name="a-ort" value="<?php echo esc_attr( $dct_w ); ?>"<?php checked( $dct_w, '' ); ?>><span><?php echo esc_html( $dct_name ); ?></span></label><?php endforeach; ?></fieldset>
			</form>
			<div class="archiv__bild">
				<h2 class="archiv__titel" aria-live="polite" tabindex="-1"><?php echo esc_html( $dct_punkt( $dct_n ) . ' Spiele, ' . $dct_zahl[0] . ' Siege' ); ?></h2>
				<p class="unterzeile" data-summe><?php echo esc_html( $dct_zahl[1] . ' Remis, ' . $dct_zahl[2] . ' Niederlagen, ' . $dct_punkt( $dct_zahl[3] ) . ':' . $dct_punkt( $dct_zahl[4] ) . ' Tore' ); ?></p>
				<p class="ergebnisse__oben" aria-hidden="true">Tore Gladbach</p>
				<div class="ergebnisse__rahmen"><p class="ergebnisse__seite" aria-hidden="true">Gegentore</p><?php echo dct_ergebnisfeld( $dct_alle ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
				<ul class="ergebnisse__legende" aria-hidden="true"><li class="ist-s">Sieg</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage</li><li>je dunkler, desto öfter</li></ul>
			</div>
			<div class="archiv__liste">
				<h2 class="ueberschrift" tabindex="-1">Die letzten Spiele</h2>
				<ol><?php foreach ( array_slice( array_reverse( $dct_alle ), 0, 8 ) as $dct_s ) { echo dct_spielzeile( $dct_s, $dct_storys[ gmdate( 'Ymd', $dct_s['datum'] ) ] ?? null ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
				<p class="archiv__mehr"><button type="button" class="knopf" hidden>Mehr zeigen</button> <button type="button" class="archiv__leeren" data-bild hidden>Als Bild teilen</button> <button type="button" class="archiv__leeren" data-leer hidden>Auswahl aufheben</button></p>
			</div>
		</section>
		<section class="serien" aria-labelledby="a-serien">
			<div class="serien__innen">
				<h2 class="ueberschrift" id="a-serien">Die längsten Serien</h2>
				<p class="unterzeile">In allen Ligaspielen seit 1965, egal wonach du oben suchst</p>
				<ul><?php foreach ( dct_serien() as $dct_r ) : ?><li<?php echo preg_match( '/ohne (Sieg|eigenes)|^Niederlagen/', $dct_r[1] ) ? ' class="ist-schwach"' : ''; ?>><b><?php echo (int) $dct_r[0]; ?></b><p><strong><?php echo esc_html( $dct_r[1] ); ?></strong><span><?php echo esc_html( $dct_r[2] . ( $dct_r[3] ? ', ' . $dct_r[3] : '' ) ); ?></span></p></li><?php endforeach; ?></ul>
			</div>
		</section>
		<section class="extreme">
			<?php foreach ( array( 'Die höchsten Siege' => $dct_hoch, 'Die höchsten Niederlagen' => $dct_tief ) as $dct_name => $dct_l ) : ?>
			<div><h2 class="ueberschrift"><?php echo esc_html( $dct_name ); ?></h2><ol><?php foreach ( array_slice( $dct_l, 0, $dct_l === $dct_hoch ? 6 : 5 ) as $dct_s ) : $dct_p = $dct_storys[ gmdate( 'Ymd', $dct_s['datum'] ) ] ?? null; $dct_z = dct_zettel_am( $dct_s['datum'] ); $dct_wer = ( $dct_s['heim'] ? 'zu Hause' : 'auswärts' ) . ' gegen ' . dct_gegner_den( $dct_s['gegner'] ); ?><li class="ist-<?php echo $dct_s['tore'] > $dct_s['gegen'] ? 's' : 'n'; ?>"><b><?php echo (int) $dct_s['tore'] . ':' . (int) $dct_s['gegen']; ?></b><p><?php echo $dct_z ? '<a href="' . esc_url( $dct_z ) . '">' . esc_html( $dct_wer ) . '</a>' : esc_html( $dct_wer ); ?><small><?php echo esc_html( wp_date( $dct_s['sicher'] ? 'j. F Y' : 'F Y', $dct_s['datum'] ) ); ?></small><?php if ( $dct_p ) : ?><a class="pfeil" href="<?php echo esc_url( get_permalink( $dct_p ) ); ?>"><?php echo esc_html( dct_kurztitel( $dct_p ) ); ?></a><?php endif; ?></p></li><?php endforeach; ?></ol></div>
			<?php endforeach; ?>
		</section>
		<?php if ( count( $dct_bilanz ) > 9 ) : ?>
		<section class="bilanzen" aria-labelledby="a-gegner-titel">
			<h2 class="ueberschrift" id="a-gegner-titel"><?php echo esc_html( 'Am liebsten gegen ' . dct_gegner_den( array_key_first( $dct_bilanz ) ) . ', am wenigsten gern gegen ' . dct_gegner_den( array_key_last( $dct_bilanz ) ) ); ?></h2>
			<p class="unterzeile">So oft gewann Gladbach, alle Gegner mit mindestens 20 Ligaspielen</p>
			<ol><?php foreach ( $dct_bilanz as $dct_g => $dct_b ) : $dct_q = (int) round( $dct_b[0] / array_sum( $dct_b ) * 100 ); ?><li><button type="button" data-gegner="<?php echo esc_attr( $dct_g ); ?>"><?php echo esc_html( $dct_g ); ?></button><i style="--w:<?php echo (int) $dct_q; ?>%"></i><b><?php echo (int) $dct_q; ?> %</b><small><?php echo esc_html( $dct_b[0] . ' von ' . array_sum( $dct_b ) ); ?></small></li><?php endforeach; ?></ol>
			<?php if ( dct_duelle_seite() ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( dct_duelle_seite() ) ); ?>">Alle <?php echo count( dct_duell_vereine() ); ?> Gegner mit jedem Duell</a></p><?php endif; ?>
		</section>
		<?php endif; ?>
		<div class="rechner__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?> Ohne Pokal und Europapokal. Der MSV Duisburg hieß bis Anfang 1967 Meidericher SV und zählt hier als ein Gegner.<?php echo dct_csv_hinweis( 'ligaspiele' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			<?php echo dct_wege( array( array( dct_zufall_url(), 'Irgendein Spiel seit 1965', 'nofollow' ), array( dct_spielzeiten_seite() ? get_permalink( dct_spielzeiten_seite() ) : '', 'Alle Spielzeiten seit 1904' ), array( dct_seite_url( 'rekorde' ), 'Alle Rekorde, auch aus Pokal und Europa' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<script type="application/json" id="a-extra"><?php echo wp_json_encode( array( 'laufend' => $dct_neu, 'zettel' => get_option( 'permalink_structure' ) && dct_zufall_url() ? home_url( '/saison/' ) : '', 'storys' => (object) array_map( fn( $p ) => array( dct_kurztitel( $p ), get_permalink( $p ) ), $dct_storys ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
