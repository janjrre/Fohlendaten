<?php
/**
 * Ein Gegner: Bilanz, jedes Duell als Kästchen, was auffällt, alle Spiele als Liste.
 */
defined( 'ABSPATH' ) || exit;
$dct_name    = $args['gegner'];
$dct_spiele  = dct_duell_vereine()[ $dct_name ];
$dct_n       = count( $dct_spiele );
$dct_b       = dct_bilanz( $dct_spiele );
$dct_wahl    = dct_duell_erstes( $dct_spiele );
$dct_s       = $dct_spiele[ $dct_wahl ];
$dct_von     = wp_date( 'Y', $dct_spiele[0]['datum'] );
$dct_bis     = wp_date( 'Y', end( $dct_spiele )['datum'] );
$dct_wann    = $dct_von === $dct_bis ? ' im Jahr ' . $dct_von : ( (int) $dct_bis < (int) wp_date( 'Y' ) - 9 ? " von $dct_von bis $dct_bis" : ' seit ' . $dct_von );
$dct_naechst = dct_naechstes_spiel();
$dct_naechst = $dct_naechst && dct_gegner_heute( dct_archiv_verein( $dct_naechst['gegner'] ) ?: $dct_naechst['gegner'] ) === $dct_name ? $dct_naechst : null;
$dct_saison  = dct_seite( 'saison' );
$dct_dazu    = dct_duell_beitraege( $dct_name );
$dct_alle    = array_map( 'strval', array_keys( dct_duell_vereine() ) );
$dct_stelle  = array_search( $dct_name, $dct_alle, true );
$dct_storys  = array();
foreach ( dct_tag_geschichten() as $dct_t => $dct_g ) {
	foreach ( $dct_g as $dct_p ) {
		$dct_storys[ $dct_p[1] . $dct_t ] = $dct_p[0];
	}
}
$dct_text  = fn( $s ) => wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] ) . ( dct_archiv_wer( $s ) ? ', ' . dct_archiv_wer( $s ) : '' );
$dct_blatt = function ( $ort ) use ( $dct_alle, $dct_stelle ) {
	$html = '';
	foreach ( array( -1, 1 ) as $d ) {
		$wer   = $dct_alle[ $dct_stelle + $d ] ?? '';
		$html .= dct_blatt_link( $d, '' !== $wer ? dct_duell_url( $wer ) : '', $wer );
		$html .= $d < 0 ? '<a href="' . esc_url( get_permalink( dct_duelle_seite() ) ) . '">Alle Gegner</a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . esc_attr( 'Gegner' . ( 'unten' === $ort ? ', unten' : '' ) ) . '">' . $html . '</nav>';
};
?>
<main id="main" class="gegen">
	<?php $dct_foto = dct_duell_foto( $dct_name, array_map( fn( $p ) => (string) ( dct_foto( $p )[0] ?? '' ), $dct_dazu ) ); ?>
	<div class="gegen__kopf<?php echo $dct_foto ? ' hat-foto' : ''; ?>">
		<?php echo $dct_blatt( 'oben' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div>
		<h1><span>Gladbach gegen</span> <?php echo esc_html( dct_gegner_den( $dct_name ) ); ?></h1>
		<?php echo dct_bilanz_html( $dct_b[0], $dct_b[1], $dct_b[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<p><?php echo esc_html( dct_menge( $dct_n, 'Ligaspiel', 'Ligaspiele' ) . $dct_wann . ', ' . $dct_b[3] . ':' . $dct_b[4] . ' Tore.' ) . dct_ewig_satz( $dct_name ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><?php if ( $dct_naechst ) : ?> <?php echo esc_html( 'Das nächste Duell: ' . wp_date( 'l, j. F, G:i', $dct_naechst['zeit'] ) . "\u{a0}Uhr, " . $dct_naechst['ort'] . '.' ); ?><?php endif; ?></p>
		<?php echo dct_vorschau_link( $dct_naechst, false ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<?php if ( $dct_foto ) : $dct_f = dct_lager_foto( $dct_foto[0] ); ?>
		<figure class="gegen__foto" style="--v:<?php echo esc_attr( dct_foto_mass( $dct_foto[0], 1.4 ) ); ?>"><?php echo dct_lager_html( $dct_f, 'halb-breit', '', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><span><?php echo esc_html( rtrim( $dct_f['t'], '.' ) . '. ' . $dct_foto[1] ); ?></span> <small><?php echo dct_lager_nachweis( $dct_f ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></small></figcaption></figure>
		<?php endif; ?>
	</div>
	<section class="gegen__spiele" aria-labelledby="d-feld">
		<h2 class="ueberschrift" id="d-feld"><?php echo esc_html( 1 === $dct_n ? 'Das einzige Duell' : ( 2 === $dct_n ? 'Beide Duelle' : 'Jedes Duell' ) ); ?></h2>
		<?php if ( $dct_n > 2 ) : ?>
		<p class="unterzeile">Oben das Heimspiel, unten das Auswärtsspiel. Grün hat Gladbach gewonnen.</p>
		<?php endif; ?>
		<div class="gegen__karte">
			<p><b><?php echo (int) $dct_s['tore'] . ':' . (int) $dct_s['gegen']; ?></b> <span data-ort><?php echo $dct_s['heim'] ? 'zu Hause' : 'auswärts'; ?></span></p>
			<p data-text><?php echo esc_html( $dct_text( $dct_s ) ); ?></p>
		</div>
		<?php if ( $dct_n > 2 ) : ?>
		<?php echo dct_duell_feld( $dct_spiele, $dct_wahl ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php endif; ?>
	</section>
	<?php if ( $dct_n > 2 ) : ?>
	<section class="zeit__auf" aria-label="Auffällig"><ul><?php foreach ( dct_duell_auffaellig( $dct_spiele ) as $dct_a ) : ?><li><b><?php echo esc_html( $dct_a[0] ); ?></b><p><strong><?php echo esc_html( $dct_a[1] ); ?></strong><span><?php echo dct_mit_spielen( $dct_a[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span></p></li><?php endforeach; ?></ul><?php echo dct_striche_satz_verein( $dct_name ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></section>
	<?php endif; ?>
	<section class="gegen__alle archiv__liste zeit__spiele" aria-label="Alle Spiele als Liste">
		<details<?php echo $dct_n < 9 ? ' open' : ''; ?>>
			<summary><?php echo esc_html( dct_alle( $dct_n, 'Ligaspiel', 'Ligaspiele' ) . ( 1 === $dct_n ? '' : ' als Liste' ) ); ?></summary>
			<ol reversed><?php foreach ( array_reverse( $dct_spiele, true ) as $dct_i => $dct_t ) : $dct_p = $dct_storys[ dct_tag( $dct_t['datum'] ) ] ?? null; $dct_u = dct_zettel_am( $dct_t['datum'] ); ?><li class="ist-<?php echo esc_attr( dct_duell_art( $dct_t ) ); ?>" id="d-<?php echo (int) $dct_i; ?>"><b><?php echo (int) $dct_t['tore'] . ':' . (int) $dct_t['gegen']; ?></b><p><?php if ( $dct_u ) : ?><a class="gegen__weg" href="<?php echo esc_url( $dct_u ); ?>"><?php endif; ?><?php echo $dct_t['heim'] ? 'zu Hause' : 'auswärts'; ?><small><?php echo esc_html( $dct_text( $dct_t ) ); ?></small><?php echo $dct_u ? '</a>' : ''; ?><?php if ( $dct_p ) : ?><a class="pfeil" href="<?php echo esc_url( get_permalink( $dct_p ) ); ?>"><?php echo esc_html( dct_kurztitel( $dct_p ) ); ?></a><?php endif; ?></p></li><?php endforeach; ?></ol>
		</details>
	</section>
	<?php $dct_pokal = dct_pokal_duelle( $dct_name ); echo $dct_pokal; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php if ( $dct_dazu ) : ?>
	<section class="gegen__dazu" aria-labelledby="d-dazu">
		<h2 class="ueberschrift" id="d-dazu">Dazu im Blog</h2>
		<?php foreach ( $dct_dazu as $dct_p ) { dct_zeile( $dct_p, 'h3' ); } ?>
	</section>
	<?php endif; ?>
	<div class="gegen__fuss">
		<p class="klein"><?php echo $dct_pokal ? 'Alles aus Gladbacher Sicht.' : 'Aus Gladbacher Sicht. Im Pokal und in Europa trafen sich beide seit 1965 nie.'; ?><?php echo array_filter( $dct_spiele, fn( $s ) => $s['tore'] > 0 && ! dct_archiv_wer( $s ) ) ? ' Stehen keine Torschützen dabei, fehlen sie in der Quelle.' : ''; ?><?php echo 'Duisburg' === $dct_name ? ' Der MSV hieß bis Anfang 1967 Meidericher SV.' : ''; ?> <?php echo dct_archiv_quelle() . ( $dct_pokal ? ' ' . dct_pokal_quelle() : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		<?php dct_fotozeile( $dct_dazu ); ?>
	</div>
	<?php echo $dct_blatt( 'unten' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
