<?php
/**
 * Eine Spielzeit: Weg durch die Tabelle, alle Tore, alle Spiele, Abschlusstabelle.
 */
defined( 'ABSPATH' ) || exit;
$dct_z      = dct_spielzeit( $args['jahr'] );
$dct_n      = count( $dct_z['spiele'] );
$dct_oben   = max( array_column( $dct_z['spiele'], 'tore' ) );
$dct_unten  = max( array_column( $dct_z['spiele'], 'gegen' ) );
$dct_art    = in_array( 'Meister', $dct_z['titel'], true ) ? ' ist-meister' : ( 2 === $dct_z['liga'] ? ' ist-zweite' : '' );
$dct_storys = dct_spielzeit_geschichten( $dct_z['jahr'] );
$dct_haelfte = intdiv( $dct_n, 2 );
// Durch verlegte Spiele ist die erste Hälfte nicht immer die Hinrunde.
$dct_teilen = count( array_unique( array_column( array_slice( $dct_z['spiele'], 0, $dct_haelfte ), 'gegner' ) ) ) === $dct_haelfte ? array( 'Hinrunde', 'Rückrunde' ) : array( 'Spiele 1 bis ' . $dct_haelfte, 'Spiele ' . ( $dct_haelfte + 1 ) . ' bis ' . $dct_n );
$dct_teilen = array_combine( $dct_teilen, array( array( 0, $dct_haelfte ), array( $dct_haelfte, $dct_n ) ) );
$dct_wahl   = 0;
foreach ( $dct_z['spiele'] as $dct_i => $dct_s ) {
	$dct_b    = $dct_z['spiele'][ $dct_wahl ];
	$dct_wahl = array( $dct_s['tore'] - $dct_s['gegen'], $dct_s['tore'] ) > array( $dct_b['tore'] - $dct_b['gegen'], $dct_b['tore'] ) ? $dct_i : $dct_wahl;
}
$dct_minuten = dct_minuten_kopf( $dct_z['jahr'] );
$dct_zettel  = array_column( array_map( fn( $z ) => array( dct_tag( $z['zeit'] ), $z ), array_filter( dct_zettel( $dct_z['jahr'] ), fn( $z ) => ! $z['pokal'] ) ), 1, 0 );
$dct_zeile   = function ( $s, $i ) use ( $dct_z, $dct_zettel, $dct_minuten ) {
	$zettel = $dct_zettel[ dct_tag( $s['datum'] ) ] ?? null;
	$url    = $zettel ? dct_zettel_url( $zettel, $dct_z['jahr'] ) : '';
	$art = $s['tore'] > $s['gegen'] ? 's' : ( $s['tore'] === $s['gegen'] ? 'u' : 'n' );
	return '<li class="ist-' . $art . '" data-platz="' . (int) $dct_z['plaetze'][ $i ] . '"><b>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b><p>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( dct_gegen( $s ) ) . '</a>' : esc_html( dct_gegen( $s ) ) ) . ( $dct_minuten ? dct_zettel_streifen( $zettel ) : '' ) . '<small>' . esc_html( wp_date( 'j. F Y', $s['datum'] ) . ( dct_archiv_wer( $s ) ? ', ' . dct_archiv_wer( $s ) : '' ) ) . '</small></p></li>';
};
// Nur wenn Gladbach dort unten stand, sonst wäre der Streifen leer.
$dct_ab    = dct_abstiegsraum( $dct_z );
$dct_ab    = $dct_ab && max( $dct_z['plaetze'] ) >= $dct_ab ? $dct_ab : 0;
$dct_blatt = function ( $ort ) use ( $dct_z ) {
	$html = '';
	foreach ( array( -1, 1 ) as $d ) {
		$url   = dct_spielzeit_url( $dct_z['jahr'] + $d );
		$html .= dct_blatt_link( $d, $url, dct_zeit_name( $dct_z['jahr'] + $d ) );
		$html .= $d < 0 ? '<a href="' . esc_url( get_permalink( dct_spielzeiten_seite() ) ) . '">Alle Spielzeiten</a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . esc_attr( 'Spielzeiten' . ( 'unten' === $ort ? ', unten' : '' ) ) . '">' . $html . '</nav>';
};
$dct_s    = $dct_z['spiele'][ $dct_wahl ];
$dct_foto = dct_saisonfoto_html( $dct_z );
?>
<main id="main" class="zeit<?php echo esc_attr( $dct_art ); ?>">
	<div class="zeit__kopf<?php echo $dct_foto ? ' hat-bild' : ''; ?>">
		<?php echo $dct_blatt( 'oben' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<h1><span>Gladbach in der Saison</span> <?php echo str_replace( '/', '/<wbr>', esc_html( dct_zeit_name( $dct_z['jahr'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped, nur eine Umbruchstelle dazu ?></h1>
		<p class="zeit__rang<?php echo str_contains( dct_spielzeit_rang( $dct_z ), 'Abstieg' ) ? ' ist-ab' : ''; ?>"><?php echo esc_html( dct_spielzeit_rang( $dct_z ) ); ?></p>
		<p class="zeit__satz"><?php echo esc_html( dct_spielzeit_satz( $dct_z ) ) . ' ' . dct_trainer_satz( $dct_z['jahr'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		<?php echo $dct_foto; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</div>
	<section class="lauf" aria-labelledby="z-lauf" style="--n:<?php echo (int) $dct_n; ?>;--oben:<?php echo (int) $dct_oben; ?>;--unten:<?php echo (int) $dct_unten; ?>;--i:<?php echo (int) $dct_wahl; ?>">
		<h2 class="ueberschrift" id="z-lauf"><?php echo esc_html( dct_spielzeit_kurventitel( $dct_z ) ); ?></h2>
		<div class="lauf__innen">
			<div class="lauf__bild">
				<p class="unterzeile">Tabellenplatz nach jedem Spieltag<?php echo $dct_ab ? ', unten hell die ' . ( ( $dct_z['jahr'] > 1980 && $dct_z['jahr'] < 1991 ) || $dct_z['jahr'] > 2007 ? 'Plätze für Relegation und Abstieg' : 'Abstiegsplätze' ) : ''; ?>. <span class="mit-js">Tipp auf die Linie, dann siehst du das Spiel.</span></p>
				<div class="lauf__feld">
					<div class="lauf__plaetze">
						<?php foreach ( array_unique( array( 1, (int) round( $dct_z['vereine'] / 2 ), $dct_z['vereine'] ) ) as $dct_p ) : ?><span aria-hidden="true" style="top:<?php echo esc_attr( round( ( $dct_p - .5 ) / $dct_z['vereine'] * 100, 2 ) ); ?>%"><?php echo (int) $dct_p; ?></span><?php endforeach; ?>
						<svg viewBox="0 0 <?php echo (int) $dct_n . ' ' . (int) $dct_z['vereine']; ?>" preserveAspectRatio="none" role="img" aria-label="<?php echo esc_attr( 'Platz ' . $dct_z['plaetze'][0] . ' nach dem ersten Spiel, Platz ' . end( $dct_z['plaetze'] ) . ' am Ende.' ); ?>"><?php if ( $dct_ab ) : ?><rect y="<?php echo (int) $dct_ab - 1; ?>" width="<?php echo (int) $dct_n; ?>" height="<?php echo (int) ( $dct_z['vereine'] - $dct_ab + 1 ); ?>"/><?php endif; ?><path class="hilfe" d="<?php echo esc_attr( 'M0 .5H' . $dct_n . 'M0 ' . ( round( $dct_z['vereine'] / 2 ) - .5 ) . 'H' . $dct_n . 'M0 ' . ( $dct_z['vereine'] - .5 ) . 'H' . $dct_n ); ?>"/><path d="<?php echo esc_attr( dct_platzlinie( $dct_z['plaetze'] ) ); ?>"/></svg>
					</div>
					<p class="unterzeile">Jedes Kästchen ist ein Tor: oben Gladbach, unten der Gegner</p>
					<div class="lauf__tore" aria-hidden="true"><?php foreach ( $dct_z['spiele'] as $dct_t ) : ?><i style="--t:<?php echo (int) $dct_t['tore']; ?>;--g:<?php echo (int) $dct_t['gegen']; ?>"></i><?php endforeach; ?></div>
					<i class="lauf__zeiger" aria-hidden="true"></i>
					<input type="range" min="0" max="<?php echo (int) ( $dct_n - 1 ); ?>" value="<?php echo (int) $dct_wahl; ?>" aria-label="Spiel" autocomplete="off" hidden>
				</div>
				<p class="lauf__achse" aria-hidden="true"><?php foreach ( array( 1, 10, 20, $dct_n ) as $dct_x ) : ?><span style="--x:<?php echo (int) $dct_x; ?>"><?php echo (int) $dct_x . ( 1 === $dct_x ? '. Spiel' : '.' ); ?></span><?php endforeach; ?></p>
			</div>
			<div class="lauf__karte">
				<p class="rubrik" data-nummer><?php echo esc_html( ( $dct_wahl + 1 ) . '. Spiel' ); ?></p>
				<p class="lauf__ergebnis"><b><?php echo (int) $dct_s['tore'] . ':' . (int) $dct_s['gegen']; ?></b> <span><?php echo esc_html( dct_gegen( $dct_s ) ); ?></span></p>
				<p data-text><?php echo esc_html( wp_date( 'j. F Y', $dct_s['datum'] ) . ( dct_archiv_wer( $dct_s ) ? ', ' . dct_archiv_wer( $dct_s ) : '' ) ); ?></p>
				<p data-platz><?php echo esc_html( 'Danach Platz ' . $dct_z['plaetze'][ $dct_wahl ] ); ?></p>
				<?php if ( dct_zettel_am( $dct_s['datum'] ) ) : ?><p><a class="pfeil" data-zettel href="<?php echo esc_url( dct_zettel_am( $dct_s['datum'] ) ); ?>">Zum Spielzettel</a></p><?php endif; ?>
				<p><button type="button" class="archiv__leeren" data-bild hidden data-saison="<?php echo esc_attr( dct_zeit_name( $dct_z['jahr'] ) ); ?>" data-platz-ende="<?php echo (int) $dct_z['platz']; ?>" data-satz="<?php echo esc_attr( dct_spielzeit_kurz( $dct_z ) ); ?>">Als Bild teilen</button></p>
			</div>
		</div>
	</section>
	<?php if ( $dct_storys ) : ?>
	<section class="kull zeit__storys"><h2 class="ueberschrift">Aus dieser Spielzeit</h2><div class="kacheln"><?php foreach ( array_values( $dct_storys ) as $dct_i => $dct_p ) { dct_kachel( $dct_p, false, 'h3', count( $dct_storys ) > 1 ? dct_kachel_form( $dct_i, count( $dct_storys ) ) : 'halb-breit' ); } ?></div><?php dct_fotozeile( $dct_storys ); ?></section>
	<?php endif; ?>
	<section class="zeit__auf" aria-label="Auffällig"><ul><?php foreach ( dct_spielzeit_auffaellig( $dct_z ) as $dct_a ) : ?><li><b><?php echo esc_html( $dct_a[0] ); ?></b><p><strong><?php echo esc_html( $dct_a[1] ); ?></strong><span><?php echo dct_mit_spielen( $dct_a[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span></p></li><?php endforeach; ?></ul></section>
	<?php echo dct_saisontore_html( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php echo dct_mannschaft_html( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<?php echo dct_pokal_abschnitt( $dct_z['jahr'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<div class="zeit__rest">
		<section class="archiv__liste zeit__spiele" aria-labelledby="z-spiele">
			<h2 class="ueberschrift" id="z-spiele"><?php echo esc_html( 'Alle ' . $dct_n . ' Spiele' ); ?></h2>
			<?php echo dct_schal_band( $dct_z['jahr'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<?php echo $dct_minuten; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<div><?php foreach ( $dct_teilen as $dct_name => $dct_r ) : ?><div><h3><?php echo esc_html( $dct_name ); ?></h3><ol start="<?php echo (int) $dct_r[0] + 1; ?>"><?php for ( $dct_i = $dct_r[0]; $dct_i < $dct_r[1]; $dct_i++ ) { echo $dct_zeile( $dct_z['spiele'][ $dct_i ], $dct_i ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol></div><?php endforeach; ?></div>
		</section>
		<?php if ( $dct_z['tabelle'] ) : ?>
		<section class="zeit__tabelle" aria-labelledby="z-tabelle">
			<h2 class="ueberschrift" id="z-tabelle">Die Tabelle am Ende</h2>
			<div class="rolle"><table class="tabelle"><thead><tr><th scope="col"><abbr title="Platz" aria-hidden="true">Pl.</abbr><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col"><abbr title="Siege" aria-hidden="true">S</abbr><span class="screen-reader-text">Siege</span></th><th scope="col"><abbr title="Unentschieden" aria-hidden="true">U</abbr><span class="screen-reader-text">Unentschieden</span></th><th scope="col"><abbr title="Niederlagen" aria-hidden="true">N</abbr><span class="screen-reader-text">Niederlagen</span></th><th scope="col">Tore</th><th scope="col"><abbr title="Punkte" aria-hidden="true">Pkt.</abbr><span class="screen-reader-text">Punkte</span></th></tr></thead><tbody>
				<?php foreach ( $dct_z['tabelle'] as $dct_i => $dct_t ) : ?><tr<?php echo 'Gladbach' === $dct_t[0] ? ' class="ist-wir"' : ''; ?>><td><?php echo (int) $dct_i + 1; ?></td><th scope="row"><?php echo esc_html( $dct_t[0] ); ?></th><td><?php echo (int) $dct_t[1]; ?></td><td><?php echo (int) $dct_t[2]; ?></td><td><?php echo (int) $dct_t[3]; ?></td><td><?php echo (int) $dct_t[4] . ':' . (int) $dct_t[5]; ?></td><td><b><?php echo (int) $dct_t[6]; ?></b></td></tr><?php endforeach; ?>
			</tbody></table></div>
			<?php if ( $dct_z['hinweis'] ) : ?><p class="klein"><?php echo esc_html( $dct_z['hinweis'] ); ?></p><?php endif; ?>
			<?php if ( isset( dct_rennen()[ $dct_z['jahr'] ] ) && dct_seite_url( 'titelrennen' ) ) : ?><p class="zeit__rennen"><a href="<?php echo esc_url( dct_seite_url( 'titelrennen' ) . '#' . str_replace( '/', '-', dct_zeit_name( $dct_z['jahr'] ) ) ); ?>">So lief das Titelrennen, Spieltag für Spieltag</a></p><?php endif; ?>
			<?php if ( dct_ewig_platz( $dct_z['jahr'] ) && dct_seite_url( 'ewige-tabelle' ) ) : ?><p>In der ewigen Tabelle der Bundesliga stand Gladbach danach auf <a href="<?php echo esc_url( dct_seite_url( 'ewige-tabelle' ) ); ?>">Platz <?php echo (int) dct_ewig_platz( $dct_z['jahr'] ); ?></a>.</p><?php endif; ?>
			<?php echo dct_regel_zur_saison( $dct_z['jahr'] ) . dct_zwilling_zur_saison( $dct_z['jahr'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</section>
		<?php endif; ?>
	</div>
	<?php echo $dct_blatt( 'unten' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
