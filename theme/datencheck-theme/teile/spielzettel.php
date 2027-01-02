<?php
/**
 * Ein Spielzettel: Ergebnis und Tabelle, wer wann vorn lag, was am Ergebnis auffällt, alle Duelle mit diesem Gegner.
 * Bei Spielen von früher dazu Aufstellung, Zuschauer, der Weg durch den Pokal und die Geschichte zum Spiel, soweit es sie gibt.
 */
defined( 'ABSPATH' ) || exit;
$dct_z     = $args['zettel'];
$dct_tab   = $dct_z['tabelle'];
$dct_wir   = $dct_z['tore'][ $dct_z['heim'] ? 0 : 1 ];
$dct_die   = $dct_z['tore'][ $dct_z['heim'] ? 1 : 0 ];
$dct_name  = dct_gegner_heute( dct_archiv_verein( $dct_z['gegner'] ) ?: $dct_z['gegner'] );
$dct_wett  = $dct_z['tore'] ? dct_wetter_fakt( $dct_z ) : array();
$dct_fakt  = array_merge( dct_zettel_fakten( $dct_z ), array_filter( array( dct_papier_fakt( $dct_z ), $dct_wett ) ) );
$dct_dazu  = dct_duell_beitraege( $dct_name );
$dct_alt   = dct_zettel_alt( $dct_z );
$dct_ende  = $dct_alt && ! $dct_z['pokal'] ? dct_spielzeit( $dct_z['jahr'] ) : null;
$dct_fertig = ! empty( $dct_z['fertig'] );
$dct_story  = $dct_alt ? dct_zettel_geschichte( $dct_z ) : null;
$dct_abend  = $dct_alt ? dct_abende_zu( $dct_z ) : '';
$dct_rahmen = $dct_fertig || ! empty( $dct_z['leute'] ) ? dct_zettel_rahmen( $dct_z ) : '';
$dct_elfer  = ! empty( $dct_z['elfer'] ) ? dct_elfer( $dct_z['zeit'] ) : null;
$dct_lage   = $dct_fertig ? dct_zettel_lage( $dct_z ) : null;
// Steht oben schon in eigenen Worten, wie es war, erzählt es unten niemand noch einmal.
$dct_bericht = dct_zettel_wort( $dct_z )[1] || $dct_story ? '' : dct_zettel_bericht( $dct_z );
$dct_dazu   = $dct_story ? array_filter( $dct_dazu, fn( $p ) => $p->ID !== $dct_story->ID ) : $dct_dazu;
$dct_fotos  = dct_zettel_fotos( $dct_z );
$dct_album  = dct_album_seite();
// Gibt es kein Foto vom Spiel selbst, führt eins zur Geschichte.
$dct_blick  = $dct_story && ! $dct_fotos ? dct_foto( $dct_story ) : null;
$dct_lager  = $dct_fotos || $dct_blick ? null : dct_lager_zum_spiel( $dct_z );
$dct_schal  = $dct_fotos || $dct_blick || $dct_lager ? '' : dct_schal_stelle( $dct_z );
$dct_archiv = dct_seite( 'spielarchiv' );
$dct_archiv = $dct_archiv && 'publish' === get_post_status( $dct_archiv ) && ! $dct_z['pokal'] ? get_permalink( $dct_archiv ) . '#' . http_build_query( array( 'ergebnis' => "$dct_wir-$dct_die" ) ) : '';
?>
<main id="main" class="zettel">
	<header class="zettel__kopf<?php echo $dct_fotos || $dct_blick || $dct_lager ? ' hat-bild' : ( $dct_schal ? ' hat-schal' : '' ); ?>">
		<?php echo dct_zettel_blaettern( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="zettel__spiel">
			<p class="rubrik"><?php echo esc_html( dct_zettel_runde( $dct_z ) . ', ' . dct_zettel_tag( $dct_z ) ); ?></p>
			<h1><span class="screen-reader-text"><?php echo esc_html( dct_zettel_paarung( $dct_z ) . ' ' . dct_zettel_stand( $dct_z ) . ': ' ); ?></span><?php echo esc_html( dct_zettel_titel( $dct_z ) ); ?></h1>
			<?php if ( dct_zettel_wort( $dct_z )[1] ) : ?><p class="zettel__satz"><?php echo dct_namen_satz( dct_zettel_wort( $dct_z )[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php endif; ?>
			<p class="spieltag__tafel"><?php foreach ( $dct_z['heim'] ? array( 'Gladbach', $dct_z['gegner'] ) : array( $dct_z['gegner'], 'Gladbach' ) as $dct_i => $dct_wer ) : ?><span<?php echo $dct_z['heim'] === ! $dct_i ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?> <b><?php echo (int) $dct_z['tore'][ $dct_i ]; ?></b></span> <?php endforeach; ?></p>
			<?php if ( $dct_z['zusatz'] ) : ?><p class="zettel__zusatz"><?php echo ! empty( $dct_z['elfer'] ) ? esc_html( str_replace( ' i. E.', ' im Elfmeterschießen', dct_zettel_stand( $dct_z ) ) ) : ( 'n. E.' === $dct_z['zusatz'] ? 'nach Elfmeterschießen' : 'nach Verlängerung' ); ?></p><?php endif; ?>
			<p class="zettel__zusatz"><?php echo ( $dct_rahmen ? $dct_rahmen . ', ' : '' ) . dct_bank_am( $dct_z['zeit'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			<?php if ( $dct_story || $dct_abend ) : ?><div class="zettel__wege"><?php if ( $dct_story && ! $dct_blick ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( $dct_story ) ); ?>"><?php echo esc_html( 'Die Geschichte dazu: ' . dct_kurztitel( $dct_story ) ); ?></a></p><?php endif; ?><?php if ( $dct_abend ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_abend ); ?>">Einer der großen Abende</a></p><?php endif; ?></div><?php endif; ?>
			<?php echo dct_tipp_link( $dct_z['zeit'] ) . '<div class="zettel__tun">' . dct_dabei( $dct_z ) . dct_spielbild( $dct_z ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<?php if ( $dct_z['pokal'] && ! $dct_tab ) : ?>
		<p class="zettel__pokal"><?php echo esc_html( dct_zettel_pokalsatz( $dct_z ) ); ?></p>
		<?php endif; ?>
		<?php if ( $dct_fotos ) : ?>
		<figure class="zettel__foto" style="--v:<?php echo esc_attr( dct_foto_mass( $dct_fotos[0], 1.25 ) ); ?>">
			<?php echo dct_foto_html( $dct_fotos[0], 'halb-breit', '', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<figcaption><?php echo dct_unterschrift( $dct_fotos[0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption>
		</figure>
		<?php elseif ( $dct_blick ) : ?>
		<figure class="zettel__foto zettel__foto--weg" style="--v:<?php echo esc_attr( dct_foto_mass( $dct_blick[0], 1.6 ) ); ?>">
			<?php echo dct_foto_html( $dct_blick[0], 'halb-breit', $dct_blick[1], true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<figcaption><a href="<?php echo esc_url( get_permalink( $dct_story ) ); ?>"><i>Die Geschichte dazu</i> <b><?php echo esc_html( dct_kurztitel( $dct_story ) ); ?></b></a><?php echo dct_unterschrift( $dct_blick[0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption>
		</figure>
		<?php elseif ( $dct_lager ) : echo dct_lager_figur( $dct_lager, 'zettel__foto zettel__foto--archiv', 'Archivbild, nicht von diesem Spiel.', '', 'halb-breit', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php endif; ?>
		<?php echo $dct_schal; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php if ( $dct_tab ) : $dct_nach = $dct_tab['nachher']; $dct_vor = $dct_tab['vorher']; $dct_ab = $dct_tab['ab']; ?>
		<ul class="spieltag__werte">
			<li><b><?php echo (int) $dct_nach[0]; ?>.</b> <span>Platz<?php echo $dct_vor ? esc_html( $dct_vor[0] === $dct_nach[0] ? ', wie vorher' : ", vorher\u{a0}" . $dct_vor[0] . '.' ) : ''; ?></span></li>
			<li><b><?php echo (int) $dct_nach[1]; ?></b> <span><?php echo 1 === $dct_nach[1] ? 'Punkt' : 'Punkte'; ?><?php echo $dct_vor ? esc_html( $dct_vor[1] === $dct_nach[1] ? ', wie vorher' : ", vorher\u{a0}" . $dct_vor[1] ) : ''; ?></span></li>
			<?php if ( $dct_ab ) : ?><li><b><?php echo esc_html( str_replace( array( 'unter ', 'über ' ), array( '<', '>' ), dct_hundert( $dct_ab[1] ) ) . "\u{a0}%" ); ?></b> <span>direkter Abstieg<?php echo null !== $dct_ab[0] ? esc_html( ', vorher ' . dct_hundert( $dct_ab[0] ) ) : ''; ?></span></li><?php elseif ( $dct_ende ) : ?><li><b><?php echo (int) $dct_ende['platz']; ?>.</b> <span>Platz am Ende der Saison</span></li><?php endif; ?>
		</ul>
		<?php elseif ( ! $dct_z['pokal'] && $dct_z['zeit'] > time() - 6 * DAY_IN_SECONDS ) : ?>
		<p class="zettel__pokal">Platz und Punkte stehen hier, sobald der Spieltag zu Ende ist.</p>
		<?php endif; ?>
	</header>
	<?php if ( $dct_z['lauf'] || $dct_elfer || $dct_fakt || $dct_bericht || ! empty( $dct_z['elf'] ) ) : ?>
	<div class="zettel__raster<?php echo $dct_elfer && $dct_z['lauf'] ? ' hat-elfer' : ''; ?>">
		<?php if ( $dct_z['lauf'] ) : ?>
		<section class="zettel__verlauf" aria-labelledby="z-verlauf">
			<h2 class="ueberschrift" id="z-verlauf">Wer wann vorn lag</h2>
			<?php echo dct_minuten_legende( dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $dct_z ), $dct_z['dauer'] ) ) ) . dct_zettel_uhr( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
			<?php $dct_mehr = trim( dct_zettel_offene_folge( $dct_z ) . ' ' . dct_zettel_beiwerk( $dct_z ) ); if ( $dct_mehr ) : ?><p class="zettel__mehr"><?php echo esc_html( $dct_mehr ); ?></p><?php endif; ?>
			<?php $dct_pause = dct_ausgang_pause( $dct_z ); if ( $dct_pause ) : ?><p class="zettel__mehr"><?php echo $dct_pause; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php endif; ?>
			<?php if ( $dct_alt && dct_monatstor_spiel( $dct_z['zeit'] ) ) : ?><p class="zettel__mehr"><?php echo dct_monatstor_spiel( $dct_z['zeit'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php endif; ?>
		</section>
		<?php elseif ( null === $dct_z['lauf'] && $dct_fertig ) : $dct_tisch = dct_zettel_tisch( $dct_z ); ?>
		<section class="zettel__verlauf" aria-labelledby="z-verlauf">
			<h2 class="ueberschrift" id="z-verlauf"><?php echo esc_html( $dct_tisch['titel'] ?? 'Die Torschützen fehlen uns' ); ?></h2>
			<?php if ( ! empty( $dct_tisch['lauf'] ) ) { $dct_bis = array_merge( $dct_z, $dct_tisch ); echo dct_minuten_legende( dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $dct_bis ), $dct_bis['abbruch'] ) ) ) . dct_zettel_uhr( $dct_bis ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
			<?php foreach ( $dct_tisch['text'] ?? array( 'Wer wann traf, steht in keiner der Quellen, aus denen dieses Archiv besteht.' ) as $dct_satz ) : ?><p class="zettel__mehr"><?php echo esc_html( $dct_satz ); ?></p><?php endforeach; ?>
		</section>
		<?php endif; ?>
		<?php if ( $dct_elfer ) : ?>
		<section class="zettel__elfer" aria-labelledby="z-elfer">
			<h2 class="ueberschrift" id="z-elfer"><?php echo esc_html( $dct_z['elfer'][0] . ':' . $dct_z['elfer'][1] . ' vom Punkt' ); ?></h2>
			<div><?php echo dct_elfer_leiter( $dct_elfer, $dct_z['gegner'], $dct_z['jahr'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
		</section>
		<?php endif; ?>
		<?php if ( $dct_fakt || $dct_bericht ) : ?>
		<div class="zettel__neben">
		<?php if ( $dct_fakt ) : ?>
		<section class="zettel__fakten" aria-labelledby="z-fakten">
			<h2 class="ueberschrift" id="z-fakten">Zahlen zum Spiel</h2>
			<ul><?php foreach ( $dct_fakt as $dct_f ) : ?><li><b><?php echo esc_html( $dct_f[0] ); ?></b><p><strong><?php echo esc_html( $dct_f[1] ); ?></strong> <span><?php echo dct_mit_spielen( $dct_f[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span><?php if ( ! empty( $dct_f[3] ) ) : ?><a class="pfeil" href="<?php echo esc_url( $dct_f[3] ); ?>"><?php echo esc_html( empty( $dct_f[4] ) ? 'Gladbachs größte Überraschungen' : $dct_f[4] ); ?></a><?php endif; ?></p></li><?php endforeach; ?></ul>
			<?php if ( $dct_archiv ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_archiv ); ?>"><?php echo esc_html( "Alle Ligaspiele, die $dct_wir:$dct_die endeten" ); ?></a></p><?php endif; ?>
		</section>
		<?php endif; ?>
		<?php if ( $dct_bericht ) : ?>
		<section class="zettel__bericht" aria-labelledby="z-bericht">
			<h2 class="ueberschrift" id="z-bericht">Kurz erzählt</h2>
			<p><?php echo $dct_bericht; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php endif; ?>
		</div>
		<?php endif; ?>
		<?php if ( ! empty( $dct_z['elf'] ) ) : ?>
		<section class="zettel__elf" aria-labelledby="z-elf">
			<h2 class="ueberschrift" id="z-elf">So spielte Gladbach</h2>
			<p><?php echo esc_html( $dct_z['elf'][0] ); ?></p>
		</section>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	<?php if ( count( $dct_fotos ) > 1 ) : ?>
	<section class="zettel__bilder" aria-labelledby="z-bilder">
		<h2 class="ueberschrift" id="z-bilder"><?php echo 2 === count( $dct_fotos ) ? 'Noch ein Foto' : 'Noch mehr Fotos'; ?> von diesem Spiel</h2>
		<?php
		// Die Reihen wie im Fotoalbum: links und rechts bündig, keins bleibt allein übrig.
		$dct_rest   = array_slice( $dct_fotos, 1 );
		$dct_masse  = array_map( 'dct_foto_mass', $dct_rest );
		$dct_reihen = array( dct_album_reihen( $dct_masse, 3.2 ), dct_album_reihen( $dct_masse, 4.6 ) );
		?>
		<ul<?php echo count( $dct_rest ) > 2 ? ' class="in-reihen"' : ''; ?>>
			<?php foreach ( $dct_rest as $dct_i => $dct_f ) : ?>
			<li style="<?php echo esc_attr( vsprintf( '--ta:%s;--tl:%d;--ba:%s;--bl:%d;', array_merge( $dct_reihen[0][ $dct_i ], $dct_reihen[1][ $dct_i ] ) ) ); ?>--v:<?php echo esc_attr( dct_foto_mass( $dct_f ) ); ?>;--b:<?php echo (int) max( 320, dct_foto_groesse( $dct_f )['width'] ?? 640 ); ?>px"><figure>
				<?php echo dct_foto_html( $dct_f, 'halb-breit' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<figcaption><?php echo dct_unterschrift( $dct_f ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption>
			</figure></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $dct_album ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( $dct_album ) . '#ab-' . intdiv( (int) wp_date( 'Y', $dct_z['zeit'] ), 10 ) * 10 ); ?>">Gladbach in Bildern: die <?php echo (int) ( intdiv( (int) wp_date( 'Y', $dct_z['zeit'] ), 10 ) * 10 ); ?>er</a></p><?php endif; ?>
	</section>
	<?php endif; ?>
	<?php if ( $dct_lage ) : ?>
	<section class="zettel__weg" aria-label="Der Weg durch den Wettbewerb"><?php echo dct_pokal_treppe( $dct_lage['weg'], 'h2', $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></section>
	<?php endif; ?>
	<?php echo dct_duelle( $dct_z['gegner'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php if ( $dct_dazu ) : ?>
	<section class="neu" aria-labelledby="z-dazu">
		<h2 class="ueberschrift" id="z-dazu">Dazu im Blog</h2>
		<?php foreach ( $dct_dazu as $dct_p ) { dct_zeile( $dct_p, 'h3' ); } ?>
	</section>
	<?php endif; ?>
	<div class="zettel__fuss">
		<?php echo str_replace( 'Beitrag teilen', 'Spielzettel teilen', dct_teilen() ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>
		<?php if ( $dct_fertig ) : ?>
		<p class="klein"><?php echo ( $dct_z['lauf'] ? 'Die Nachspielzeit zählt bei den Minuten nicht mit. ' : '' ) . dct_zettel_quelle( $dct_z ) . ( $dct_wett ? ' Wetter: ' . dct_wetter_quelle() . '.' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		<?php else : ?>
		<p class="klein"><?php echo $dct_z['lauf'] ? 'Die Nachspielzeit zählt bei den Minuten nicht mit. ' : ''; ?><?php echo null === $dct_z['lauf'] ? 'Die Torfolge fehlt in der Quelle' . ( $dct_z['zeit'] > time() - 2 * DAY_IN_SECONDS ? ' noch. ' : '. ' ) : ''; ?>Tore und Tabelle: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Lizenz <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>.<?php echo ( $dct_tab ? ' Rechnung: Fohlendaten.' : '' ) . ( empty( $dct_z['leute'] ) ? '' : ' Zuschauer: ' . ( in_array( dct_tag( $dct_z['zeit'] ), dct_zuschauer_daten()['ol'], true ) ? 'OpenLigaDB.' : '<a href="https://en.wikipedia.org/wiki/' . rawurlencode( $dct_z['jahr'] . '–' . substr( (string) ( $dct_z['jahr'] + 1 ), 2 ) . '_Borussia_Mönchengladbach_season' ) . '" rel="noopener">Wikipedia</a>, Lizenz <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a>.' ) ) . ( $dct_wett ? ' Wetter: ' . dct_wetter_quelle() . '.' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		<?php endif; ?>
		<?php dct_fotozeile( $dct_dazu ); ?>
	</div>
	<?php echo dct_zettel_blaettern( $dct_z, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
