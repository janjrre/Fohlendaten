<?php
/**
 * Ein Trainer: jedes Ligaspiel als Stufe, was daran auffällt, wer für ihn traf, sein höchster Sieg und die Bilanz je Saison.
 */
defined( 'ABSPATH' ) || exit;
$dct_b     = $args['trainer'];
$dct_d     = dct_bank( $dct_b );
$dct_nach  = $dct_b['nach'];
$dct_n     = count( $dct_d['spiele'] );
$dct_erst  = $dct_d['spiele'][0];
$dct_ort   = dct_bank_ort( $dct_erst, $dct_d );
$dct_foto  = dct_bank_foto( $dct_b );
$dct_dazu  = dct_spieler_beitraege( $dct_b );
$dct_wege  = dct_bank_wege( $dct_b );
$dct_alle  = array_values( dct_bank_alle() );
$dct_hier  = array_search( $dct_b['kurz'], array_column( $dct_alle, 'kurz' ), true );
$dct_leute = $dct_d['torschuetzen'];
$dct_grenze = max( 2, array_values( $dct_leute )[6] ?? 2 );
$dct_vorn  = array_filter( $dct_leute, fn( $x ) => $x >= $dct_grenze );
$dct_vorn  = count( $dct_vorn ) > 7 ? array_filter( $dct_vorn, fn( $x ) => $x > $dct_grenze ) : $dct_vorn;
$dct_hoch  = $dct_d['hoch'];
$dct_jetzt = ! dct_trainer_liste()[ end( $dct_b['zeiten'] )['nr'] ][3];
$dct_hoehe = $dct_d['oben'] - $dct_d['unten'] + 1;
$dct_y     = fn( $stand ) => round( ( $dct_d['oben'] + .5 - $stand ) / $dct_hoehe * 100, 2 );
$dct_blatt = function ( $ort ) use ( $dct_alle, $dct_hier ) {
	$html = '';
	foreach ( array( -1, 1 ) as $d ) {
		$wer   = $dct_alle[ $dct_hier + $d ] ?? null;
		$html .= $wer ? dct_blatt_link( $d, dct_bank_url( $wer['name'] ), $wer['nach'] ) : dct_blatt_link( $d );
		$html .= $d < 0 ? '<a href="' . esc_url( dct_seite_url( 'trainer' ) ) . '">Alle Trainer</a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . esc_attr( 'Trainer' . ( 'unten' === $ort ? ', unten' : '' ) ) . '">' . $html . '</nav>';
};
$dct_url    = dct_zettel_am( $dct_erst['datum'] );
$dct_punkte = fn( $n ) => number_format( $n, 2, ',', '' );
$dct_alt    = array_merge( ...array_column( $dct_b['zeiten'], 'erfolge' ) );
?>
<main id="main" class="torseite bank">
	<header class="torseite__kopf">
		<?php echo $dct_blatt( 'oben' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="torseite__name">
			<h1 style="--n:<?php echo (int) dct_wort( $dct_nach ); ?>"><span><?php echo esc_html( trim( substr( $dct_b['name'], 0, -strlen( $dct_nach ) ) ) ); ?></span> <?php echo esc_html( $dct_nach ); ?></h1>
			<p class="torseite__zahl"><b><?php echo esc_html( $dct_punkte( dct_bank_schnitt( $dct_b ) ) ); ?></b> <span>Punkte je Bundesligaspiel</span></p>
		</div>
		<p class="torseite__satz"><?php echo esc_html( dct_bank_satz( $dct_b, $dct_d ) ); ?></p>
	</header>
	<section class="torseite__tore bank__weg" aria-labelledby="b-weg">
		<div class="torseite__tafel">
			<h2 id="b-weg"><?php echo esc_html( 'Alle ' . $dct_n . ' Ligaspiele' ); ?></h2>
			<p class="torseite__schritt mit-js"><button type="button" data-schritt="-1" aria-label="Ein Spiel zurück" aria-disabled="true"><i class="winkel winkel--links"></i></button><button type="button" data-schritt="1" aria-label="Ein Spiel weiter"><i class="winkel"></i></button></p>
			<p class="torseite__stand" data-stand><?php echo (int) $dct_erst['tore'] . ':' . (int) $dct_erst['gegen']; ?></p>
			<div>
				<p><b data-wer<?php echo mb_strlen( dct_gegen( $dct_erst ) ) > 20 ? ' class="ist-lang"' : ''; ?>><?php echo esc_html( dct_gegen( $dct_erst ) ); ?></b> <span data-nr><?php echo esc_html( 'Spiel 1 von ' . $dct_n ); ?></span></p>
				<p data-danach><?php echo esc_html( dct_bank_danach( $dct_erst ) ); ?></p>
				<p><?php if ( $dct_url ) : ?><a class="pfeil" data-zettel href="<?php echo esc_url( $dct_url ); ?>">Zum Spielzettel</a><?php endif; ?></p>
			</div>
		</div>
		<div class="bank__bild" style="--spalten:<?php echo (int) $dct_d['breit']; ?>;--stufen:<?php echo (int) $dct_hoehe; ?>" aria-hidden="true">
			<p class="bank__marken"><?php foreach ( dct_bank_marken( $dct_d['oben'], $dct_d['unten'] ) as $dct_m ) : ?><span style="--y:<?php echo esc_attr( $dct_y( $dct_m ) ); ?>%"><?php echo esc_html( $dct_m > 0 ? '+' . $dct_m : ( $dct_m ? '−' . -$dct_m : '0' ) ); ?></span><?php endforeach; ?></p>
			<div class="bank__feld" data-feld>
				<?php echo dct_bank_bild( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
				<?php foreach ( $dct_d['titel'] as $dct_j => $dct_t ) : $dct_x = ( $dct_t['x'] + .5 ) / $dct_d['breit']; ?><span class="bank__titel<?php echo $dct_x < .12 ? ' ist-links' : ''; ?>" style="--x:<?php echo esc_attr( round( $dct_x * 100, 2 ) ); ?>%;--y:<?php echo esc_attr( $dct_y( $dct_t['stand'] ) ); ?>%"><?php echo (int) $dct_j; ?></span><?php endforeach; ?>
				<i class="torseite__wahl" style="--x:<?php echo esc_attr( round( $dct_ort[0] * 100, 2 ) ); ?>%;--y:<?php echo esc_attr( round( $dct_ort[1] * 100, 2 ) ); ?>%"></i>
			</div>
			<p class="bank__jahre"><?php foreach ( dct_bank_jahre( $dct_d ) as list( $dct_x, $dct_j, $dct_k ) ) : ?><span<?php echo $dct_k ? ' class="' . esc_attr( $dct_k ) . '"' : ''; ?> style="--x:<?php echo esc_attr( round( $dct_x * 100, 2 ) ); ?>%"><?php echo esc_html( $dct_j ); ?></span><?php endforeach; ?></p>
		</div>
		<ul class="trainer__legende bank__legende" aria-hidden="true"><li class="ist-s">Sieg, eine Stufe hoch</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage, eine Stufe runter</li><?php if ( $dct_d['titel'] ) : ?><li class="ist-titel"><?php echo esc_html( array_filter( $dct_b['zeiten'], fn( $a ) => $a['auf'] ) ? ( array_filter( $dct_alt, fn( $e ) => ! preg_match( '/^(Auf|Ab)stieg/', $e ) ) ? 'Titel oder Aufstieg' : 'Aufstieg' ) : 'Titel' ); ?></li><?php endif; ?><?php if ( array_filter( $dct_d['spiele'], fn( $s ) => 2 === $s['liga'] ) ) : ?><li class="ist-liga2">2. Liga</li><?php endif; ?></ul>
		<p class="screen-reader-text">Ein Bild zeigt jedes Ligaspiel als Stufe: ein Sieg geht nach oben, eine Niederlage nach unten.</p>
		<p class="bank__verlauf"><?php echo esc_html( dct_bank_verlauf( $dct_b, $dct_d ) ); ?></p>
	</section>
	<section class="torseite__wenn" aria-labelledby="b-bilanz">
		<h2 class="ueberschrift" id="b-bilanz"><?php echo esc_html( $dct_d['bilanz'][0] ? 'Gladbach gewann ' . $dct_d['bilanz'][0] . ' von ' . $dct_n . ' Ligaspielen' : 'Noch kein Sieg in ' . $dct_n . ' Ligaspielen' ); ?></h2>
		<?php echo dct_bilanz_html( ...$dct_d['bilanz'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section>
	<div class="torseite__mitte<?php echo esc_attr( dct_foto_klassen( $dct_foto ) ); ?>">
		<?php if ( $dct_foto ) : ?><figure><?php echo dct_foto_html( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- Bild aus WordPress ?><figcaption><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
		<section class="torseite__fakten" aria-labelledby="b-fakten">
			<h2 class="ueberschrift" id="b-fakten">Was auffällt</h2>
			<dl><?php foreach ( dct_bank_fakten( $dct_b, $dct_d ) as list( $dct_k, $dct_w ) ) : ?><div><dt><?php echo esc_html( $dct_k ); ?></dt><dd><?php echo dct_mit_spielen( $dct_w ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div><?php endforeach; ?></dl>
		</section>
		<?php if ( count( $dct_vorn ) > 1 ) : ?>
		<?php $dct_ges = array_filter( array_map( 'dct_lager_gesicht_wer', array_keys( $dct_vorn ) ) ); ?>
		<section class="torseite__gegner<?php echo $dct_ges ? ' hat-gesichter' : ''; ?>" aria-labelledby="b-tore">
			<h2 class="ueberschrift" id="b-tore"><?php echo esc_html( 'Wer unter ' . $dct_nach . ' traf' ); ?></h2>
			<p class="unterzeile"><?php echo esc_html( 'Tore in allen Pflichtspielen' . ( dct_bank_vor_65( $dct_b ) ? ' seit August 1965' : '' ) ); ?></p>
			<ol style="--hoch:<?php echo (int) max( $dct_vorn ); ?>"><?php foreach ( $dct_vorn as $dct_w => $dct_x ) : ?><li style="--n:<?php echo (int) $dct_x; ?>"><b><?php echo (int) $dct_x; ?></b> <?php echo ( $dct_ges ? dct_lager_gesicht_wer( $dct_w, true ) : '' ) . '<span>' . dct_torseite_link( array( 'wer' => $dct_w, 'name' => dct_torjaeger_name( $dct_w ) ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><i aria-hidden="true"></i></li><?php endforeach; ?></ol>
		</section>
		<?php endif; ?>
	</div>
	<?php if ( $dct_hoch ) : $dct_z = dct_bank_zettel( $dct_hoch ); $dct_tore = $dct_z ? array_filter( (array) $dct_z['lauf'], fn( $t ) => (bool) $t[2] === (bool) $dct_z['heim'] ) : array(); ?>
	<section class="torseite__gross bank__gross" aria-labelledby="b-gross">
		<h2 id="b-gross"><?php echo esc_html( $dct_jetzt ? 'Der höchste Sieg bisher' : 'Der höchste Sieg' ); ?></h2>
		<p><b><?php echo (int) $dct_hoch['tore'] . ':' . (int) $dct_hoch['gegen']; ?></b> <span><?php echo esc_html( dct_gegen( $dct_hoch ) . ', ' . wp_date( 'j. F Y', $dct_hoch['datum'] ) . ( empty( $dct_hoch['wett'] ) ? '' : ', ' . $dct_hoch['wett'] ) ); ?></span></p>
		<?php if ( $dct_d['hoch_auch'] ) : ?><p><?php echo dct_mit_spielen( 'Genauso hoch: ' . implode( '; ', array_map( 'dct_bank_spiel', $dct_d['hoch_auch'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php endif; ?>
		<?php if ( $dct_tore ) : ?>
			<ol style="--dauer:<?php echo (int) $dct_z['dauer']; ?>" aria-hidden="true"><?php foreach ( $dct_tore as $dct_t ) : ?><li style="--m:<?php echo (int) min( $dct_t[0], $dct_z['dauer'] ); ?>"></li><?php endforeach; ?></ol>
			<p class="bank__tore"><?php echo esc_html( implode( ', ', array_map( fn( $t ) => str_replace( ' ', "\u{a0}", dct_zettel_minute( $t, $dct_z['dauer'] ) . ' ' . ( 'Eigentor' === $t[4] ? 'Eigentor ' : '' ) . dct_zettel_schuetze( $dct_z, $t ) ), $dct_tore ) ) ); ?></p>
		<?php endif; ?>
		<?php $dct_url = dct_zettel_am( $dct_hoch['datum'], ! empty( $dct_hoch['wett'] ) ); if ( $dct_url ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_url ); ?>">Zum Spielzettel</a></p><?php endif; ?>
	</section>
	<?php endif; ?>
	<section class="torseite__liste bank__saisons" aria-labelledby="b-saisons">
		<h2 class="ueberschrift" id="b-saisons">Saison für Saison</h2>
		<table>
			<thead><tr><th scope="col">Saison</th><th scope="col"><abbr title="Siege" aria-hidden="true">S</abbr><span class="screen-reader-text">Siege</span></th><th scope="col"><abbr title="Unentschieden" aria-hidden="true">U</abbr><span class="screen-reader-text">Unentschieden</span></th><th scope="col"><abbr title="Niederlagen" aria-hidden="true">N</abbr><span class="screen-reader-text">Niederlagen</span></th><th scope="col"><span class="bank__lang">Punkte je Spiel</span><abbr class="bank__kurz" title="Punkte je Spiel" aria-hidden="true">Schnitt</abbr></th><th scope="col">Platz</th></tr></thead>
			<tbody>
			<?php
			foreach ( dct_bank_saisons( $dct_d ) as $dct_s ) :
				$dct_url  = dct_spielzeit_url( $dct_s['jahr'] ) ?: dct_seite_url( 'saison' ); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- die laufende Saison hat ihre eigene Seite
				$dct_teil = array_filter( array( 2 === $dct_s['liga'] ? '2. Liga' : '', $dct_s['von'] > 1 ? 'ab Spiel ' . $dct_s['von'] : '', $dct_s['bis'] < $dct_s['alle'] ? 'bis Spiel ' . $dct_s['bis'] : '' ) );
				?>
				<tr><th scope="row"><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( dct_torjaeger_zeit( $dct_s['jahr'] ) ) . '</a>' : esc_html( dct_torjaeger_zeit( $dct_s['jahr'] ) ); ?><?php if ( $dct_teil ) : ?> <small><?php echo esc_html( implode( ', ', $dct_teil ) ); ?></small><?php endif; ?></th><td><?php echo (int) $dct_s['bilanz'][0]; ?></td><td><?php echo (int) $dct_s['bilanz'][1]; ?></td><td><?php echo (int) $dct_s['bilanz'][2]; ?></td><td><?php echo esc_html( $dct_punkte( $dct_s['punkte'] ) ); ?></td><td><b><?php echo $dct_s['platz'] ? (int) $dct_s['platz'] . '.' : ''; ?></b></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</section>
	<?php if ( $dct_dazu || $dct_wege ) : ?>
	<section class="torseite__dazu" aria-labelledby="b-dazu">
		<h2 class="ueberschrift" id="b-dazu"><?php echo esc_html( 'Wo ' . $dct_nach . ' im Blog vorkommt' ); ?></h2>
		<?php foreach ( $dct_dazu as $dct_p ) { dct_zeile( $dct_p, 'h3' ); } ?>
		<?php dct_fotozeile( $dct_dazu ); ?>
		<?php echo dct_wege( $dct_wege ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section>
	<?php endif; ?>
	<p class="klein torseite__quelle">Ein Sieg zählt in allen Jahren drei Punkte, auch vor 1995. Der Platz gilt nach seinem letzten Spiel der Saison. Im Pokal zählt ein Elfmeterschießen als Remis. Amtszeiten: <a href="https://datencenter.dfb.de/">DFB-Datencenter</a> und <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach/Namen_und_Zahlen#Trainer">Wikipedia</a>. Torschützen: RSSSF, Wikipedia und OpenLigaDB. <?php echo dct_archiv_quelle() . ( empty( $dct_ges ) ? '' : dct_lager_portraet_satz() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
	<?php echo $dct_blatt( 'unten' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<script type="application/json" id="b-daten"><?php echo wp_json_encode( dct_bank_daten( $dct_d ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
</main>
