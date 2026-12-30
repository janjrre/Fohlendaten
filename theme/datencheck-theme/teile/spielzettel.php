<?php
/**
 * Ein Spielzettel: Ergebnis und Tabelle, wer wann vorn lag, was am Ergebnis auffällt, alle Duelle mit diesem Gegner.
 */
defined( 'ABSPATH' ) || exit;
$dct_z     = $args['zettel'];
$dct_tab   = $dct_z['tabelle'];
$dct_wir   = $dct_z['tore'][ $dct_z['heim'] ? 0 : 1 ];
$dct_die   = $dct_z['tore'][ $dct_z['heim'] ? 1 : 0 ];
$dct_name  = dct_gegner_heute( dct_archiv_verein( $dct_z['gegner'] ) ?: $dct_z['gegner'] );
$dct_fakt  = dct_zettel_fakten( $dct_z );
$dct_dazu  = dct_duell_beitraege( $dct_name );
$dct_alt   = dct_zettel_alt( $dct_z );
$dct_ende  = $dct_alt && ! $dct_z['pokal'] ? dct_spielzeit( $dct_z['jahr'] ) : null;
$dct_archiv = get_page_by_path( 'spielarchiv' );
$dct_archiv = $dct_archiv && 'publish' === get_post_status( $dct_archiv ) && ! $dct_z['pokal'] ? get_permalink( $dct_archiv ) . '#' . http_build_query( array( 'ergebnis' => "$dct_wir-$dct_die" ) ) : '';
?>
<main id="main" class="zettel">
	<header class="zettel__kopf">
		<?php echo dct_zettel_blaettern( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="zettel__spiel">
			<p class="rubrik"><?php echo esc_html( dct_zettel_runde( $dct_z ) . ', ' . wp_date( 'l, j. F Y', $dct_z['zeit'] ) ); ?></p>
			<h1><?php echo esc_html( dct_zettel_titel( $dct_z ) ); ?></h1>
			<?php if ( dct_zettel_wort( $dct_z )[1] ) : ?><p class="zettel__satz"><?php echo esc_html( dct_zettel_wort( $dct_z )[1] ); ?></p><?php endif; ?>
			<p class="spieltag__tafel"><?php foreach ( $dct_z['heim'] ? array( 'Gladbach', $dct_z['gegner'] ) : array( $dct_z['gegner'], 'Gladbach' ) as $dct_i => $dct_wer ) : ?><span<?php echo $dct_z['heim'] === ! $dct_i ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?> <b><?php echo (int) $dct_z['tore'][ $dct_i ]; ?></b></span> <?php endforeach; ?></p>
			<?php if ( $dct_z['zusatz'] ) : ?><p class="zettel__zusatz"><?php echo 'n. E.' === $dct_z['zusatz'] ? 'nach Elfmeterschießen' : 'nach Verlängerung'; ?></p><?php endif; ?>
			<?php echo dct_tipp_link( $dct_z['zeit'] ) . dct_dabei( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<?php if ( $dct_tab ) : $dct_nach = $dct_tab['nachher']; $dct_vor = $dct_tab['vorher']; $dct_ab = $dct_tab['ab']; ?>
		<ul class="spieltag__werte">
			<li><b><?php echo (int) $dct_nach[0]; ?>.</b> <span>Platz<?php echo $dct_vor ? esc_html( $dct_vor[0] === $dct_nach[0] ? ', wie vorher' : ", vorher\u{a0}" . $dct_vor[0] . '.' ) : ''; ?></span></li>
			<li><b><?php echo (int) $dct_nach[1]; ?></b> <span><?php echo 1 === $dct_nach[1] ? 'Punkt' : 'Punkte'; ?><?php echo $dct_vor ? esc_html( $dct_vor[1] === $dct_nach[1] ? ', wie vorher' : ", vorher\u{a0}" . $dct_vor[1] ) : ''; ?></span></li>
			<?php if ( $dct_ab ) : ?><li><b><?php echo esc_html( str_replace( array( 'unter ', 'über ' ), array( '<', '>' ), dct_hundert( $dct_ab[1] ) ) . "\u{a0}%" ); ?></b> <span>direkter Abstieg<?php echo null !== $dct_ab[0] ? esc_html( ', vorher ' . dct_hundert( $dct_ab[0] ) ) : ''; ?></span></li><?php elseif ( $dct_ende ) : ?><li><b><?php echo (int) $dct_ende['platz']; ?>.</b> <span>Platz am Ende der Saison</span></li><?php endif; ?>
		</ul>
		<?php elseif ( ! $dct_z['pokal'] && $dct_z['zeit'] > time() - 6 * DAY_IN_SECONDS ) : ?>
		<p class="zettel__pokal">Platz und Punkte stehen hier, sobald der Spieltag zu Ende ist.</p>
		<?php elseif ( $dct_z['pokal'] ) : ?>
		<p class="zettel__pokal"><?php echo $dct_wir === $dct_die ? '' : ( $dct_wir > $dct_die ? ( 'Finale' === $dct_z['runde'] ? 'Gladbach gewinnt den DFB-Pokal.' : 'Gladbach ist eine Runde weiter.' ) : 'Damit war der Pokal für Gladbach vorbei.' ); ?></p>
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
	<section class="neu" aria-labelledby="z-dazu">
		<h2 class="ueberschrift" id="z-dazu">Dazu im Blog</h2>
		<?php foreach ( $dct_dazu as $dct_p ) { dct_zeile( $dct_p, 'h3' ); } ?>
		<?php dct_fotozeile( $dct_dazu ); ?>
	</section>
	<?php endif; ?>
	<div class="zettel__fuss">
		<?php echo str_replace( 'Beitrag teilen', 'Spielzettel teilen', dct_teilen() ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>
		<?php if ( $dct_alt ) : ?><p><a class="pfeil" href="<?php echo esc_url( dct_zufall_url() ); ?>" rel="nofollow">Irgendein anderes Spiel seit 2009</a></p><?php endif; ?>
		<p class="klein"><?php echo $dct_z['lauf'] ? 'Die Nachspielzeit zählt bei den Minuten nicht mit. ' : ''; ?><?php echo null === $dct_z['lauf'] ? 'Die Torfolge fehlt in der Quelle' . ( $dct_z['zeit'] > time() - 2 * DAY_IN_SECONDS ? ' noch. ' : '. ' ) : ''; ?>Tore und Tabelle: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Lizenz <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>.<?php echo $dct_tab ? ' Rechnung: Fohlendaten.' : ''; ?></p>
	</div>
	<?php echo dct_zettel_blaettern( $dct_z, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
