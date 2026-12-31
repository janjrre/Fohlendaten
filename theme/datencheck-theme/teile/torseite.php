<?php
/**
 * Ein Torjäger: jedes Tor als Punkt, was daran auffällt, sein größtes Spiel und alle Tore als Liste.
 */
defined( 'ABSPATH' ) || exit;
$dct_s     = $args['schuetze'];
$dct_d     = dct_torseite( $dct_s );
$dct_nach  = dct_torseite_nach( $dct_s );
$dct_n     = count( $dct_d['tore'] );
$dct_jahre = array_keys( $dct_d['saisons'] );
$dct_alle  = array_values( dct_torseiten() );
$dct_hier  = array_search( $dct_s['wer'], array_column( $dct_alle, 'wer' ), true );
$dct_foto  = dct_torseite_foto( $dct_s );
$dct_dazu  = dct_spieler_beitraege( $dct_s );
$dct_wege  = dct_torseite_wege( $dct_s );
$dct_gross = $dct_d['gross'][0] ?? null;
$dct_vorn  = array_filter( $dct_d['gegner'], fn( $x ) => $x >= max( 2, array_values( $dct_d['gegner'] )[4] ?? 2 ) );
$dct_vorn  = count( $dct_vorn ) > 7 ? array_filter( $dct_vorn, fn( $x ) => $x > min( $dct_vorn ) ) : $dct_vorn;
$dct_erst  = $dct_d['tore'][0];
$dct_blatt = function ( $ort ) use ( $dct_alle, $dct_hier ) {
	$html = '';
	foreach ( array( -1, 1 ) as $d ) {
		$wer   = $dct_alle[ $dct_hier + $d ] ?? null;
		$html .= $wer ? dct_blatt_link( $d, dct_torseite_url( $wer['wer'] ), dct_torseite_nach( $wer ) ) : dct_blatt_link( $d );
		$html .= $d < 0 ? '<a href="' . esc_url( dct_seite_url( 'torjaeger' ) ) . '">Alle Torjäger</a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . esc_attr( 'Torjäger' . ( 'unten' === $ort ? ', unten' : '' ) ) . '">' . $html . '</nav>';
};
$dct_ort   = dct_torseite_ort( $dct_erst, $dct_jahre, $dct_d['laenge'] );
$dct_marken = array_filter( array( 1, 15, 30, 45, 60, 75, 90, 105, 120 ), fn( $m ) => $m <= $dct_d['laenge'] );
?>
<main id="main" class="torseite">
	<header class="torseite__kopf">
		<?php echo $dct_blatt( 'oben' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="torseite__name">
			<h1 style="--n:<?php echo (int) dct_wort( $dct_nach ); ?>"><?php if ( $dct_s['name'] !== $dct_nach ) : ?><span><?php echo esc_html( trim( substr( $dct_s['name'], 0, -strlen( $dct_nach ) ) ) ); ?></span> <?php endif; ?><?php echo esc_html( $dct_nach ); ?></h1>
			<p class="torseite__zahl"><b><?php echo (int) $dct_s['liga']; ?></b> <span>Bundesligatore</span></p>
		</div>
		<p class="torseite__satz"><?php echo esc_html( dct_torjaeger_unterzeile( $dct_s ) . '. ' . dct_torjaeger_satz( $dct_s, false ) ); ?></p>
	</header>
	<section class="torseite__tore" aria-labelledby="s-tore">
		<div class="torseite__tafel">
			<h2 id="s-tore"><?php echo esc_html( 'Alle ' . $dct_n . ' Tore' ); ?></h2>
			<p class="torseite__schritt mit-js"><button type="button" data-schritt="-1" aria-label="Ein Tor zurück" aria-disabled="true"><i class="winkel winkel--links"></i></button><button type="button" data-schritt="1" aria-label="Ein Tor weiter"><i class="winkel"></i></button></p>
			<p class="torseite__stand"><span class="screen-reader-text">Zum </span><span data-stand><?php echo esc_html( $dct_erst['zum'] ); ?></span></p>
			<div>
				<p><b data-wann><?php echo esc_html( $dct_erst['min'] . ' Minute' . ( $dct_erst['elfer'] ? ' per Elfmeter' : '' ) ); ?></b> <span data-nr><?php echo esc_html( 'Tor 1 von ' . $dct_n ); ?></span></p>
				<p data-spiel><?php echo esc_html( dct_torseite_spiel( $dct_erst ) . ( $dct_erst['wett'] ? ', ' . $dct_erst['wett'] : '' ) ); ?></p>
				<p><?php $dct_url = dct_tor_url( $dct_erst ); if ( $dct_url ) : ?><a class="pfeil" data-zettel href="<?php echo esc_url( $dct_url ); ?>">Zum Spielzettel</a><?php endif; ?></p>
			</div>
		</div>
		<div class="torseite__bild" style="--jahre:<?php echo count( $dct_jahre ); ?>;--viertel:<?php echo count( $dct_d['viertel'] ); ?>" aria-hidden="true">
			<p class="torseite__saisons<?php echo count( $dct_jahre ) > 6 ? ' ist-eng' : ( count( $dct_jahre ) > 2 ? ' ist-mittel' : '' ); ?>"><?php foreach ( $dct_d['saisons'] as $dct_j => $dct_x ) : ?><span><b><?php echo $dct_x ? (int) $dct_x : ''; ?></b><i><?php echo esc_html( substr( dct_torjaeger_zeit( $dct_j ), 2 ) ); ?></i></span><?php endforeach; ?></p>
			<p class="torseite__minuten"><?php foreach ( $dct_marken as $dct_m ) : ?><span style="--y:<?php echo esc_attr( round( ( $dct_m + 1 ) / ( $dct_d['laenge'] + 3 ) * 100, 2 ) ); ?>%"><?php echo (int) $dct_m; ?>.</span><?php endforeach; ?></p>
			<div class="torseite__feld<?php echo $dct_n > 50 ? '' : ' hat-wenig'; ?>" data-feld><?php echo dct_torseite_bild( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><i class="torseite__wahl" style="--x:<?php echo esc_attr( round( $dct_ort[0] * 100, 2 ) ); ?>%;--y:<?php echo esc_attr( round( $dct_ort[1] * 100, 2 ) ); ?>%"></i></div>
			<p class="torseite__viertel"><?php foreach ( $dct_d['viertel'] as $dct_x ) : ?><span style="--n:<?php echo esc_attr( round( $dct_x / max( $dct_d['viertel'] ) * 100 ) ); ?>%"><?php echo (int) $dct_x; ?></span><?php endforeach; ?></p>
		</div>
		<?php if ( $dct_s['pokal'] + $dct_s['europa'] + $dct_s['relegation'] ) : ?><ul class="torseite__legende" aria-hidden="true"><li>Tor in der Liga</li><li class="ist-ring"><?php echo esc_html( $dct_s['europa'] ? ( $dct_s['pokal'] ? 'Im Pokal und im Europapokal' : 'Im Europapokal' ) : ( $dct_s['pokal'] ? 'Im DFB-Pokal' : 'In der Relegation' ) ); ?></li></ul><?php endif; ?>
		<p class="screen-reader-text"><?php echo esc_html( 'Ein Bild zeigt jedes Tor nach Jahr und Spielminute. Weiter unten stehen dieselben Tore als Liste. Tore je Viertelstunde, von der ersten an: ' . implode( ', ', $dct_d['viertel'] ) . '.' ); ?></p>
		<p class="torseite__lesen" aria-hidden="true">Von links nach rechts die Jahre, von oben nach unten die Spielminute. Oben steht die Zahl der Tore je Saison, rechts die je Viertelstunde.<?php echo in_array( 0, array_map( 'intval', $dct_d['saisons'] ), true ) ? esc_html( ' In leeren Spalten steht kein Tor für Gladbach.' ) : ''; ?></p>
	</section>
	<section class="torseite__wenn" aria-labelledby="s-wenn">
		<h2 class="ueberschrift" id="s-wenn"><?php echo esc_html( 'Wenn ' . $dct_nach . ' traf' ); ?></h2>
		<p class="unterzeile"><?php echo esc_html( 'So gingen die ' . count( $dct_d['spiele'] ) . ' Pflichtspiele aus, in denen mindestens ein Tor von ' . $dct_nach . ' fiel' ); ?></p>
		<?php echo dct_bilanz_html( ...$dct_d['bilanz'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section>
	<div class="torseite__mitte<?php echo esc_attr( dct_foto_klassen( $dct_foto ) ); ?>">
		<?php if ( $dct_foto ) : ?><figure><?php echo dct_foto_html( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- Bild aus WordPress ?><figcaption><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
		<section class="torseite__fakten" aria-labelledby="s-fakten">
			<h2 class="ueberschrift" id="s-fakten">Was auffällt</h2>
			<dl><?php foreach ( dct_torseite_fakten( $dct_s, $dct_d ) as list( $dct_k, $dct_w ) ) : ?><div><dt><?php echo esc_html( $dct_k ); ?></dt><dd><?php echo esc_html( $dct_w ); ?></dd></div><?php endforeach; ?></dl>
		</section>
		<?php if ( count( $dct_vorn ) > 1 ) : ?>
		<section class="torseite__gegner" aria-labelledby="s-gegner">
			<h2 class="ueberschrift" id="s-gegner">Die meisten Tore gegen</h2>
			<p class="unterzeile">In allen Pflichtspielen</p>
			<ol style="--hoch:<?php echo (int) max( $dct_vorn ); ?>"><?php foreach ( $dct_vorn as $dct_g => $dct_x ) : $dct_u = dct_duell_url( $dct_g ); ?><li style="--n:<?php echo (int) $dct_x; ?>"><b><?php echo (int) $dct_x; ?></b> <?php echo $dct_u ? '<a href="' . esc_url( $dct_u ) . '">' . esc_html( $dct_g ) . '</a>' : esc_html( $dct_g ); ?><i aria-hidden="true"></i></li><?php endforeach; ?></ol>
		</section>
		<?php endif; ?>
	</div>
	<?php if ( $dct_gross ) : $dct_t = $dct_gross['tor']; ?>
	<section class="torseite__gross" aria-labelledby="s-gross">
		<h2 id="s-gross"><?php echo esc_html( dct_zahlwort( count( $dct_gross['tore'] ), true ) . ' Tore an einem Tag' ); ?></h2>
		<p><b><?php echo (int) $dct_t['tore'] . ':' . (int) $dct_t['gegen']; ?></b> <span><?php echo esc_html( dct_gegen( $dct_t ) . ', ' . wp_date( 'j. F Y', $dct_t['zeit'] ) . ( $dct_t['wett'] ? ', ' . $dct_t['wett'] : '' ) ); ?></span></p>
		<ol style="--dauer:<?php echo (int) $dct_t['dauer']; ?>"><?php $dct_vor = -99; foreach ( $dct_gross['tore'] as $dct_x ) : $dct_tief = $dct_x['bei'] - $dct_vor < 10; $dct_vor = $dct_tief ? -99 : $dct_x['bei']; ?><li<?php echo $dct_tief ? ' class="ist-tief"' : ''; ?> style="--m:<?php echo (int) $dct_x['bei']; ?>"><?php echo esc_html( $dct_x['min'] ); ?><span class="screen-reader-text"><?php echo esc_html( ' Minute zum ' . $dct_x['zum'] ); ?></span></li><?php endforeach; ?></ol>
		<?php $dct_url = dct_tor_url( $dct_t ); if ( $dct_url ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_url ); ?>">Zum Spielzettel</a></p><?php endif; ?>
		<?php if ( count( $dct_d['gross'] ) > 1 ) : ?><p class="torseite__weitere"><?php echo esc_html( ( 2 === count( $dct_d['gross'] ) ? 'In einem weiteren Spiel waren' : 'In ' . dct_zahlwort( count( $dct_d['gross'] ) - 1 ) . ' weiteren Spielen waren' ) . ' es mindestens drei.' ); ?></p><?php endif; ?>
	</section>
	<?php endif; ?>
	<section class="torseite__liste" aria-labelledby="s-liste">
		<h2 class="ueberschrift" id="s-liste">Jedes Tor, Saison für Saison</h2>
		<?php $dct_i = 0; ?>
		<?php foreach ( array_filter( $dct_d['saisons'] ) as $dct_j => $dct_x ) : ?>
		<details<?php echo $dct_j === $dct_erst['saison'] ? ' open' : ''; ?>>
			<summary><b><?php echo esc_html( dct_torjaeger_zeit( $dct_j ) ); ?></b> <span><?php echo esc_html( dct_menge( $dct_x, 'Tor', 'Tore' ) . ( 1 === dct_torjaeger_liga( $dct_j ) ? '' : ', 2. Liga' ) ); ?></span></summary>
			<ol><?php foreach ( $dct_d['spiele'] as $dct_sp ) : if ( $dct_sp['tor']['saison'] !== $dct_j ) { continue; } $dct_t = $dct_sp['tor']; $dct_url = dct_tor_url( $dct_t ); ?><li class="ist-<?php echo esc_attr( dct_duell_art( $dct_t ) ); ?>"><b><?php echo (int) $dct_t['tore'] . ':' . (int) $dct_t['gegen']; ?></b><p><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( dct_gegen( $dct_t ) ) . '</a>' : esc_html( dct_gegen( $dct_t ) ); ?> <small><?php echo esc_html( wp_date( 'j. F Y', $dct_t['zeit'] ) . ( $dct_t['wett'] ? ', ' . $dct_t['wett'] : '' ) ); ?></small></p><p><?php echo esc_html( implode( ', ', array_map( fn( $t ) => $t['min'] . ( $t['elfer'] ? ' per Elfmeter' : '' ) . ' zum ' . $t['zum'], $dct_sp['tore'] ) ) ); ?></p></li><?php endforeach; ?></ol>
		</details>
		<?php endforeach; ?>
	</section>
	<?php if ( $dct_dazu || $dct_wege ) : ?>
	<section class="torseite__dazu" aria-labelledby="s-dazu">
		<h2 class="ueberschrift" id="s-dazu"><?php echo esc_html( 'Wo ' . $dct_nach . ' im Blog vorkommt' ); ?></h2>
		<?php foreach ( $dct_dazu as $dct_p ) { dct_zeile( $dct_p, 'h3' ); } ?>
		<?php dct_fotozeile( $dct_dazu ); ?>
		<?php echo dct_wege( $dct_wege ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section>
	<?php endif; ?>
	<p class="klein torseite__quelle">Torschützen: RSSSF, Wikipedia und OpenLigaDB, bis 2015 abgeglichen mit den <a href="https://rsssf.org/players/dp-borussia-mg.html" rel="noopener">Spielerdaten der RSSSF</a>. Zu einem Spiel gehört alles bis zum Ende der Verlängerung, das Elfmeterschießen nicht. <?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
	<?php echo $dct_blatt( 'unten' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<script type="application/json" id="s-daten"><?php echo wp_json_encode( dct_torseite_daten( $dct_d ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
</main>
