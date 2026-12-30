<?php
/**
 * Ein Spielzettel: Ergebnis und Tabelle, wer wann vorn lag, was am Ergebnis auffällt, alle Duelle mit diesem Gegner.
 */
defined( 'ABSPATH' ) || exit;
$dct_z     = $args['zettel'];
$dct_tab   = $dct_z['tabelle'];
$dct_wir   = $dct_z['tore'][ $dct_z['heim'] ? 0 : 1 ];
$dct_die   = $dct_z['tore'][ $dct_z['heim'] ? 1 : 0 ];
$dct_seite = get_queried_object();
$dct_name  = dct_gegner_heute( dct_archiv_verein( $dct_z['gegner'] ) ?: $dct_z['gegner'] );
$dct_fakt  = dct_zettel_fakten( $dct_z );
$dct_dazu  = dct_duell_beitraege( $dct_name );
$dct_alle  = dct_zettel( $dct_z['jahr'] );
$dct_folge = array_keys( $dct_alle );
$dct_stelle = array_search( $dct_z['kurz'], $dct_folge, true );
$dct_archiv = get_page_by_path( 'spielarchiv' );
$dct_archiv = $dct_archiv && 'publish' === get_post_status( $dct_archiv ) && ! $dct_z['pokal'] ? get_permalink( $dct_archiv ) . '#' . http_build_query( array( 'ergebnis' => "$dct_wir-$dct_die" ) ) : '';
$dct_blatt = function ( $ort ) use ( $dct_alle, $dct_folge, $dct_stelle, $dct_seite, $dct_z ) {
	$html = '';
	foreach ( array( -1 => 'zurueck', 1 => 'weiter' ) as $d => $klasse ) {
		$s     = $dct_alle[ $dct_folge[ $dct_stelle + $d ] ?? '' ] ?? null;
		$html .= $s ? '<a class="' . $klasse . '" href="' . esc_url( dct_zettel_url( $s, $dct_z['jahr'] ) ) . '" rel="' . ( $d < 0 ? 'prev' : 'next' ) . '">' . esc_html( $s['gegner'] ) . '</a>' : '<span></span>';
		$html .= $d < 0 ? '<a href="' . esc_url( get_permalink( $dct_seite ) ) . '">' . 'Alle Spiele' . '</a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . esc_attr( 'Spiele' . ( 'unten' === $ort ? ', unten' : '' ) ) . '">' . $html . '</nav>';
};
?>
<main id="main" class="zettel">
	<header class="zettel__kopf">
		<?php echo $dct_blatt( 'oben' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="zettel__spiel">
			<p class="rubrik"><?php echo esc_html( dct_zettel_runde( $dct_z ) . ', ' . wp_date( 'l, j. F Y', $dct_z['zeit'] ) ); ?></p>
			<h1><?php echo esc_html( dct_zettel_titel( $dct_z ) ); ?></h1>
			<p class="spieltag__tafel"><?php foreach ( $dct_z['heim'] ? array( 'Gladbach', $dct_z['gegner'] ) : array( $dct_z['gegner'], 'Gladbach' ) as $dct_i => $dct_wer ) : ?><span<?php echo $dct_z['heim'] === ! $dct_i ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?> <b><?php echo (int) $dct_z['tore'][ $dct_i ]; ?></b></span> <?php endforeach; ?></p>
			<?php if ( $dct_z['zusatz'] ) : ?><p class="zettel__zusatz"><?php echo 'n. E.' === $dct_z['zusatz'] ? 'nach Elfmeterschießen' : 'nach Verlängerung'; ?></p><?php endif; ?>
		</div>
		<?php if ( $dct_tab ) : $dct_nach = $dct_tab['nachher']; $dct_vor = $dct_tab['vorher']; $dct_ab = $dct_tab['ab']; ?>
		<ul class="spieltag__werte">
			<li><b><?php echo (int) $dct_nach[0]; ?>.</b> <span>Platz<?php echo $dct_vor ? esc_html( $dct_vor[0] === $dct_nach[0] ? ', wie vorher' : ', vorher ' . $dct_vor[0] . '.' ) : ''; ?></span></li>
			<li><b><?php echo (int) $dct_nach[1]; ?></b> <span><?php echo 1 === $dct_nach[1] ? 'Punkt' : 'Punkte'; ?><?php echo $dct_vor ? esc_html( $dct_vor[1] === $dct_nach[1] ? ', wie vorher' : ', vorher ' . $dct_vor[1] ) : ''; ?></span></li>
			<?php if ( $dct_ab ) : ?><li><b><?php echo esc_html( str_replace( array( 'unter ', 'über ' ), array( '<', '>' ), dct_hundert( $dct_ab[1] ) ) ); ?></b> <span>von 100 Fällen: direkter Abstieg<?php echo null !== $dct_ab[0] ? esc_html( '. Vor dem Spieltag waren es ' . dct_hundert( $dct_ab[0] ) . '.' ) : ''; ?></span></li><?php endif; ?>
		</ul>
		<?php elseif ( ! $dct_z['pokal'] && $dct_z['zeit'] > time() - 4 * DAY_IN_SECONDS ) : ?>
		<p class="zettel__pokal">Platz und Punkte stehen hier, sobald der Spieltag zu Ende ist.</p>
		<?php elseif ( $dct_z['pokal'] ) : ?>
		<p class="zettel__pokal"><?php echo $dct_wir > $dct_die ? ( 'Finale' === $dct_z['runde'] ? 'Gladbach gewinnt den DFB-Pokal.' : 'Gladbach ist eine Runde weiter.' ) : 'Damit war der Pokal für Gladbach vorbei.'; ?></p>
		<?php endif; ?>
	</header>
	<?php if ( $dct_z['lauf'] || $dct_fakt ) : ?>
	<div class="zettel__raster">
		<?php if ( $dct_z['lauf'] ) : ?>
		<section class="zettel__verlauf" aria-labelledby="z-verlauf">
			<h2 class="ueberschrift" id="z-verlauf">Wer wann vorn lag</h2>
			<?php echo dct_minuten_legende( dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $dct_z ), $dct_z['dauer'] ) ) ) . dct_zettel_uhr( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
		</section>
		<?php endif; ?>
		<?php if ( $dct_fakt ) : ?>
		<section class="zettel__fakten" aria-labelledby="z-fakten">
			<h2 class="ueberschrift" id="z-fakten">Was dazu im Archiv steht</h2>
			<ul><?php foreach ( $dct_fakt as $dct_f ) : ?><li><b><?php echo esc_html( $dct_f[0] ); ?></b><p><strong><?php echo esc_html( $dct_f[1] ); ?></strong> <span><?php echo esc_html( $dct_f[2] ); ?></span></p></li><?php endforeach; ?></ul>
			<?php if ( $dct_archiv ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_archiv ); ?>"><?php echo esc_html( "Alle Ligaspiele, die $dct_wir:$dct_die endeten" ); ?></a></p><?php endif; ?>
		</section>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	<?php echo dct_duelle( $dct_z['gegner'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php if ( $dct_dazu ) : ?>
	<section class="zettel__dazu" aria-labelledby="z-dazu">
		<h2 class="ueberschrift" id="z-dazu">Dazu im Blog</h2>
		<?php foreach ( $dct_dazu as $dct_p ) { dct_zeile( $dct_p, 'h3' ); } ?>
		<?php dct_fotozeile( $dct_dazu ); ?>
	</section>
	<?php endif; ?>
	<div class="zettel__fuss">
		<?php echo str_replace( 'Beitrag teilen', 'Spielzettel teilen', dct_teilen() ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>
		<p class="klein"><?php echo $dct_z['lauf'] ? 'Die Nachspielzeit zählt bei den Minuten nicht mit. ' : ''; ?><?php echo null === $dct_z['lauf'] ? 'Die Torfolge fehlt in der Quelle' . ( $dct_z['zeit'] > time() - 2 * DAY_IN_SECONDS ? ' noch. ' : '. ' ) : ''; ?>Tore und Tabelle: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Lizenz <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL 1.0</a>.<?php echo $dct_tab ? ' Rechnung: Fohlendaten.' : ''; ?></p>
	</div>
	<?php echo $dct_blatt( 'unten' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
