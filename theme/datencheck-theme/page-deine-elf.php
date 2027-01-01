<?php
/**
 * Seite „Deine Elf“: Formation wählen, elf Plätze besetzen, als Bild oder Link teilen. Ohne JavaScript steht hier der Kader.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_kader = dct_kader( get_post() );
$dct_leute = dct_spieler_daten()['spieler'];
if ( count( $dct_leute ) > 17 ) {
	$dct_kader           = dct_elf_abgleich( $dct_kader, $dct_leute );
	$dct_kader['quelle'] = implode( ' und ', array_unique( array_filter( array( $dct_kader['quelle'], 'borussia.de' ) ) ) );
	$dct_kader['stand']  = wp_date( 'j. F Y', strtotime( dct_spieler_daten()['stand'] . ' 12:00' ) );
}
$dct_n     = dct_elf_spiel();
$dct_gegen = dct_elf_gegen();
$dct_daten = array( 'formationen' => dct_formationen(), 'plaetze' => dct_elf_plaetze(), 'gegen' => $dct_gegen, 'gegner' => $dct_n ? $dct_n['gegner'] : '', 'alle' => array_values( array_unique( array_column( dct_saison()['spiele'] ?? array(), 'gegner' ) ) ) );
// Rückennummer und Name führen zum Profil, von dort kommt das kleine Porträt.
$dct_bild  = array();
foreach ( dct_spieler_alle() as $dct_id => $dct_s ) {
	$dct_foto = dct_lager_gesicht_foto( dct_spieler_gladbacher( $dct_id ) );
	if ( $dct_foto ) {
		$dct_bild[ $dct_s['name'] ] = dct_lager_url( $dct_foto, '160' );
	}
}
$dct_fuss  = array_filter( array( $dct_kader['quelle'] ? 'Kader laut ' . $dct_kader['quelle'] : '', $dct_kader['stand'] ? 'Stand ' . $dct_kader['stand'] : '' ) );
?>
<main id="main" class="elf">
	<div class="elf__innen" data-elf="<?php echo esc_attr( wp_json_encode( $dct_daten ) ); ?>">
		<header class="titelkopf elf__kopf">
			<?php if ( $dct_n ) : ?><p class="rubrik"><?php echo esc_html( ucfirst( dct_spieltag_zeit( $dct_n['zeit'] ) ) . ', ' . $dct_n['ort'] ); ?></p><?php endif; ?>
			<h1><?php echo esc_html( trim( get_the_title() . ' ' . $dct_gegen ) ); ?></h1>
			<p class="titelkopf__satz mit-js">Stell elf Spieler auf und schick die Aufstellung deinen Leuten.</p>
		</header>
		<div class="elf__tafel mit-js">
			<div class="elf__formation" role="group" aria-label="Formation"><?php foreach ( array_keys( $dct_daten['formationen'] ) as $dct_f ) : ?><button type="button" data-formation="<?php echo esc_attr( $dct_f ); ?>"><?php echo esc_html( $dct_f ); ?></button><?php endforeach; ?></div>
			<div class="feld feld--hoch elf__feld">
				<svg viewBox="-1 -21 70 74.5" aria-hidden="true"><path d="M0 -60V52.5H68V-60M0 0H68M13.84 52.5V36H54.16V52.5M26.69 36A9.15 9.15 0 0 1 41.31 36"/><circle cx="34" cy="0" r="9.15"/><circle class="punkt" cx="34" cy="0" r=".5"/><circle class="punkt" cx="34" cy="41.5" r=".5"/></svg>
				<ol aria-label="Deine Aufstellung, hinten angefangen"></ol>
			</div>
		</div>
		<div class="elf__seite mit-js">
			<section class="elf__fertig" aria-labelledby="elf-steht" hidden>
				<h2 id="elf-steht" tabindex="-1">Deine Elf steht</h2>
				<p>Tausche noch jemanden aus oder zeig sie den anderen.</p>
				<div><button type="button" class="knopf" data-bild>Als Bild teilen</button><button type="button" data-link>Link kopieren</button><button type="button" data-neu>Neu anfangen</button><span role="status"></span></div>
			</section>
			<section class="elf__wahl" aria-labelledby="elf-wer">
				<p class="elf__luecke" data-luecke hidden></p>
				<h2 id="elf-wer" tabindex="-1"></h2>
				<p class="elf__doch"><button type="button" data-doch hidden>Doch niemanden tauschen</button><button type="button" data-zurueck hidden>Letzte Elf zurückholen</button></p>
				<ul class="elf__leute" data-passend></ul>
				<details><summary></summary><ul class="elf__leute" data-andere></ul></details>
			</section>
		</div>
		<section class="elf__kader ohne-js">
			<?php foreach ( $dct_kader['gruppen'] as $dct_teil => $dct_leute ) : ?>
			<h2><?php echo esc_html( $dct_teil ); ?></h2>
			<ul><?php foreach ( $dct_leute as $dct_l ) : ?><li data-nr="<?php echo (int) $dct_l['nr']; ?>" data-kurz="<?php echo esc_attr( $dct_l['kurz'] ); ?>" data-pos="<?php echo esc_attr( implode( ' ', $dct_l['pos'] ) ); ?>"<?php echo isset( $dct_bild[ $dct_l['name'] ] ) ? ' data-kopf="' . esc_url( $dct_bild[ $dct_l['name'] ] ) . '"' : ''; ?>><b><?php echo (int) $dct_l['nr']; ?></b> <span><?php echo esc_html( $dct_l['name'] ); ?></span></li><?php endforeach; ?></ul>
			<?php endforeach; ?>
		</section>
		<p class="elf__fuss klein"><?php echo esc_html( $dct_fuss ? implode( ', ', $dct_fuss ) . '. ' : '' ); ?><span class="mit-js" data-hinweis>Gespeichert wird nichts, deine Aufstellung steckt nur im Link.</span><?php echo $dct_bild ? '<span class="mit-js">' . dct_lager_portraet_satz() . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
	</div>
</main>
<?php
get_footer();
