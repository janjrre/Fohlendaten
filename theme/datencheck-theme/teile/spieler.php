<?php
/**
 * Ein Spieler: wer das ist, jedes Spiel der Saison als Säule, Tore und Vorlagen, die Mannschaft mit und ohne ihn, die Stationen davor.
 * Stärken und Schwächen im Vergleich mit der Liga stehen da, sobald die Datei Werte aus Spieldaten hat.
 */
defined( 'ABSPATH' ) || exit;
$dct_s     = $args['spieler'];
$dct_daten = dct_spieler_daten();
$dct_tw    = 'tw' === $dct_s['gruppe'];
$dct_text  = dct_spieler_texte()[ $dct_s['id'] ] ?? '';
$dct_wahl  = dct_spieler_erstes( $dct_s );
$dct_stark = dct_spieler_stark( $dct_s );
$dct_dazu  = dct_spieler_beitraege( $dct_s );
$dct_weg   = dct_spieler_weg( $dct_s );
$dct_spiele = dct_spieler_spiele( $dct_s );
$dct_fazit = dct_spieler_fazit( $dct_s );
$dct_quelle = $dct_s[ $dct_weg ? 'meldung' : 'quelle' ];
$dct_neben = ! $dct_weg && dct_spieler_vergleich_url( $dct_s['id'] ) ? dct_spieler_neben( $dct_s ) : array();
$dct_wer   = DCT_SPIELER_POSTEN[ $dct_s['gruppe'] ][0] ?? '';
$dct_nenn  = dct_spieler_nachname( $dct_s );
$dct_fremd = $dct_wer && ! in_array( $dct_s['gruppe'], array( 'Torwart' => array( 'tw' ), 'Abwehr' => array( 'iv', 'av' ), 'Mittelfeld' => array( 'mf', 'om' ), 'Sturm' => array( 'st' ) )[ $dct_s['teil'] ] ?? array( $dct_s['gruppe'] ), true );
$dct_lexikon = dct_seite_url( 'begriffe' );
$dct_treffer = dct_spieler_treffer( $dct_s );
$dct_mit   = dct_spieler_mit( $dct_s );
$dct_noten = (bool) array_filter( $dct_s['spiele'], fn( $e ) => ! empty( $e[1] ) );
$dct_vorl  = max( array( 0, ...array_map( 'count', $dct_s['jahre'] ) ) ) > 5;
$dct_seite = array_filter( array_map( fn( $n ) => isset( $dct_daten['spieler'][ $n[0] ] ) ? '<a href="' . esc_url( dct_spieler_url( $n[0] ) ) . '">' . esc_html( dct_spieler_ganz( $dct_daten['spieler'][ $n[0] ] ) ) . '</a> (' . esc_html( str_replace( ' ', "\u{a0}", dct_spieler_zahl( $n[1], 0 ) . ( 1 === $n[1] ? ' Minute' : ' Minuten' ) ) ) . ')' : '', $dct_s['neben'] ) );
$dct_alle  = array_keys( $dct_daten['spieler'] );
$dct_stelle = array_search( $dct_s['id'], $dct_alle, true );
$dct_blatt = function ( $ort ) use ( $dct_alle, $dct_stelle, $dct_daten ) {
	$html = '';
	foreach ( array( -1, 1 ) as $d ) {
		$wer   = false === $dct_stelle ? null : $dct_daten['spieler'][ $dct_alle[ $dct_stelle + $d ] ?? '' ] ?? null;
		$html .= $wer ? dct_blatt_link( $d, dct_spieler_url( $wer['id'] ), dct_spieler_nachname( $wer ) ) : dct_blatt_link( $d );
		$html .= $d < 0 ? '<a href="' . esc_url( (string) get_permalink( get_queried_object_id() ) ) . '">Alle Spieler</a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . esc_attr( 'Spieler' . ( 'unten' === $ort ? ', unten' : '' ) ) . '">' . $html . '</nav>';
};
// Gegentore und Spiele ohne Gegentor zählen beim Torwart, was beim Stürmer Tore und Vorlagen sind.
$dct_zahlen = array( array( $dct_s['sp'], 1 === $dct_s['sp'] ? 'Spiel' : 'Spiele' ), array( dct_spieler_zahl( $dct_s['min'], 0 ), 1 === $dct_s['min'] ? 'Minute' : 'Minuten' ) );
if ( $dct_tw ) {
	$dct_gegen    = $dct_s['auf'][1] ?? $dct_s['werte']['gegentor'][0] ?? null;
	$dct_null     = $dct_s['zunull'] ?? $dct_s['werte']['zunull'][0] ?? null;
	$dct_zahlen[] = null === $dct_gegen ? null : array( (int) $dct_gegen, 1 === (int) $dct_gegen ? 'Gegentor' : 'Gegentore' );
	$dct_zahlen[] = null === $dct_null ? null : array( (int) $dct_null, 'zu null' );
} else {
	$dct_zahlen[] = array( $dct_s['t'], 1 === $dct_s['t'] ? 'Tor' : 'Tore' );
	$dct_zahlen[] = array( $dct_s['v'], 1 === $dct_s['v'] ? 'Vorlage' : 'Vorlagen' );
}
$dct_zahlen[] = $dct_s['note'] ? array( dct_spieler_zahl( $dct_s['note'], 2 ), 'Note' ) : null;
$dct_ort      = dct_gladbacher()[ dct_spieler_gladbacher( $dct_s['id'] ) ]['o'] ?? '';
$dct_pass     = array_filter( array(
	'Geboren'              => $dct_s['geboren'] ? wp_date( 'j. F Y', dct_spieler_zeit( $dct_s['geboren'] ) ) . ( $dct_ort ? ' in ' . $dct_ort : '' ) : '',
	'Nationalität'         => $dct_s['land'],
	'Länderspiele'         => isset( dct_gladbacher()[ dct_spieler_gladbacher( $dct_s['id'] ) ] ) ? dct_gladbacher_pass( dct_gladbacher()[ dct_spieler_gladbacher( $dct_s['id'] ) ] )['Länderspiele'] ?? '' : '',
	'Größe'                => $dct_s['groesse'] ? dct_spieler_zahl( $dct_s['groesse'] / 100, 2 ) . ' Meter' : '',
	'Starker Fuß'          => $dct_s['fuss'],
	'Von Beginn an'        => $dct_s['sp'] ? $dct_s['st'] . ' von ' . dct_menge( $dct_s['sp'], 'Spiel', 'Spielen' ) : '',
	'Karten'               => $dct_s['gelb'] || $dct_s['rot'] ? implode( ', ', array_filter( array( $dct_s['gelb'] ? $dct_s['gelb'] . "\u{a0}Gelbe" : '', $dct_s['rot'] ? $dct_s['rot'] . "\u{a0}Platzverweis" . ( $dct_s['rot'] > 1 ? 'e' : '' ) : '' ) ) ) : '',
	'Höchsttempo'          => $dct_s['tempo'] ? dct_spieler_zahl( $dct_s['tempo'], 1 ) . "\u{a0}km/h" : '',
	'Laufweg je 90 Minuten' => $dct_s['km'] && $dct_s['min'] >= 90 ? dct_spieler_zahl( $dct_s['km'] / $dct_s['min'] * 90, 1 ) . "\u{a0}km" : '',
	'WM und EM'            => implode( ', ', array_map( fn( $t ) => str_replace( ' ', "\u{a0}", $t ), dct_gladbacher()[ dct_spieler_gladbacher( $dct_s['id'] ) ]['t'] ?? array() ) ),
	'Früher bei'           => implode( ', ', $dct_s['vereine'] ),
) );
?>
<main id="main" class="profi">
	<header class="profi__kopf">
		<?php echo $dct_blatt( 'oben' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="profi__name" style="--n:<?php echo (int) dct_wort( $dct_nenn ); ?>">
			<p aria-hidden="true"><?php echo (int) $dct_s['nr']; ?></p>
			<h1><span><?php echo esc_html( trim( substr( $dct_s['name'], 0, -strlen( $dct_nenn ) ) ) ); ?></span> <?php echo esc_html( $dct_nenn ); ?></h1>
		</div>
		<div class="profi__wer">
			<?php if ( $dct_fazit ) : ?><p class="titelkopf__fazit"><?php echo esc_html( $dct_fazit ); ?></p><?php endif; ?>
			<p><?php echo esc_html( dct_spieler_wer( $dct_s ) ); ?></p>
		</div>
		<?php if ( $dct_s['min'] ) : ?><div class="profi__zahlen"><p><?php echo esc_html( trim( 'Bundesliga ' . $dct_daten['saison'] ) ); ?></p><ul><?php foreach ( array_filter( $dct_zahlen ) as $dct_z ) : ?><li><b><?php echo esc_html( $dct_z[0] ); ?></b> <?php echo esc_html( $dct_z[1] ); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
	</header>
	<?php if ( null !== $dct_wahl ) : $dct_e = $dct_s['spiele'][ $dct_wahl ]; $dct_g = $dct_daten['spiele'][ $dct_wahl ]; $dct_u = dct_spieler_zettel( $dct_g ); ?>
	<section class="profi__saison" aria-labelledby="p-saison">
		<h2 class="ueberschrift" id="p-saison">Spiel für Spiel</h2>
		<div class="profi__karte">
			<p><b><?php echo (int) $dct_g[3] . ':' . (int) $dct_g[4]; ?></b> <span data-gegen><?php echo esc_html( ( $dct_g[2] ? 'zu Hause gegen ' : 'auswärts gegen ' ) . dct_gegner_den( dct_spieler_gegner( $dct_g[1] ) ) ); ?></span></p>
			<p data-text><?php echo esc_html( wp_date( 'j. F', dct_spieler_zeit( $dct_g[0] ) ) . ( $dct_g[5] ? ', DFB-Pokal' : '' ) . ': ' . dct_spieler_einsatz( $dct_e, $dct_g, $dct_s['id'] ) ); ?><?php if ( $dct_u ) : ?><br><a class="pfeil" href="<?php echo esc_url( $dct_u ); ?>">Zum Spielzettel</a><?php endif; ?></p>
		</div>
		<?php echo dct_spieler_leiste( $dct_s, $dct_wahl ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="profi__lesen"><p class="unterzeile">Je höher die Säule, desto länger auf dem Platz.<?php if ( $dct_noten ) : ?><span class="nur-breit"> Darunter steht die Note.</span><?php endif; ?></p><?php echo dct_spieler_zeichen( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></div>
	</section>
	<?php endif; ?>
	<?php if ( $dct_text ) : ?>
	<section class="profi__text entry-content" aria-label="<?php echo esc_attr( 'Über ' . $dct_s['name'] ); ?>"><?php echo $dct_text; // phpcs:ignore WordPress.Security.EscapeOutput -- Inhalt der Seite ?></section>
	<?php endif; ?>
	<?php if ( $dct_treffer ) : ?>
	<section class="profi__stark profi__tore" aria-labelledby="p-tore">
		<h2 class="ueberschrift" id="p-tore"><?php echo esc_html( implode( ' und ', array_keys( $dct_treffer ) ) ); ?></h2>
		<p class="unterzeile">Der Spielstand nach dem Tor, das letzte zuerst. Gladbachs Tore stehen vorn.</p>
		<div>
			<?php $dct_war = array(); foreach ( $dct_treffer as $dct_t => $dct_liste ) : // phpcs:ignore Generic.Formatting.DisallowMultipleStatements -- jeder Name führt einmal zu seiner Seite ?>
			<div class="<?php echo 'Tore' === $dct_t ? 'ist-stark' : 'ist-vorlage'; ?>"><?php if ( count( $dct_treffer ) > 1 ) : ?><h3><?php echo esc_html( $dct_t ); ?></h3><?php endif; ?><ol>
				<?php foreach ( $dct_liste as list( $dct_g, $dct_z ) ) : ?><li><b><?php echo (int) $dct_z[1] . ':' . (int) $dct_z[2]; ?></b><p><strong><?php echo esc_html( $dct_z[0] > 90 ? 'in der Nachspielzeit' : 'in der ' . $dct_z[0] . '. Minute' ); ?></strong><span><?php echo dct_namen_absatz( esc_html( dct_spieler_treffer_satz( $dct_g, $dct_z, $dct_t ) ), $dct_war ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span></p></li><?php endforeach; ?>
			</ol></div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>
	<?php if ( $dct_mit ) : ?>
	<section class="profi__mit" aria-labelledby="p-mit">
		<h2 class="ueberschrift" id="p-mit"><?php echo esc_html( ( $dct_mit[1][0] ? 'Mit und ohne ' : 'Mit ' ) . $dct_nenn ); ?></h2>
		<p class="unterzeile"><?php echo esc_html( 'Alle Ligatore ' . ( $dct_weg ? 'bis zum Abgang' : 'dieser Saison' ) . ', in Grün die von Gladbach, in Schwarz die Gegentore. Das sagt mehr über die Mannschaft als über einen Einzelnen.' ); ?></p>
		<div>
			<?php foreach ( $dct_mit as $dct_i => $dct_z ) : if ( $dct_z[0] ) : ?>
			<div><h3><?php echo esc_html( ( $dct_i ? 'Ohne ' : 'Mit ' ) . $dct_nenn ); ?></h3>
				<?php if ( $dct_z[1] + $dct_z[2] ) : ?><div class="zweikampf__strich" aria-hidden="true"><?php foreach ( array( 1 => 'links', 2 => 'rechts' ) as $dct_k => $dct_t ) : if ( $dct_z[ $dct_k ] ) : ?><b class="ist-<?php echo esc_attr( $dct_t ); ?>" style="flex-grow:<?php echo (int) $dct_z[ $dct_k ]; ?>"><?php echo (int) $dct_z[ $dct_k ]; ?></b><?php endif; endforeach; ?></div><?php endif; ?>
				<p><?php echo esc_html( dct_spieler_zahl( $dct_z[0], 0 ) . ( 1 === $dct_z[0] ? ' Minute, ' : ' Minuten, ' ) . dct_menge( $dct_z[1], 'Tor', 'Tore' ) . ' und ' . dct_menge( $dct_z[2], 'Gegentor', 'Gegentore' ) . '.' . ( min( $dct_mit[0][0], $dct_mit[1][0] ?: DCT_SPIELER_AB ) >= DCT_SPIELER_AB ? ' Je 90 Minuten sind das ' . dct_spieler_zahl( $dct_z[1] / $dct_z[0] * 90, 1 ) . ' und ' . dct_spieler_zahl( $dct_z[2] / $dct_z[0] * 90, 1 ) . '.' : '' ) ); ?></p>
			</div>
			<?php endif; endforeach; ?>
		</div>
		<?php if ( $dct_seite ) : ?><p>Am längsten zusammen auf dem Platz mit <?php echo dct_aufzaehlung( $dct_seite ); // phpcs:ignore WordPress.Security.EscapeOutput -- oben escaped ?>.</p><?php endif; ?>
		<?php if ( $dct_neben && ! $dct_s['werte'] ) : ?>
		<h3><?php echo esc_html( $dct_nenn . ' im Vergleich' ); ?></h3>
		<?php echo dct_wege( array_map( fn( $n ) => array( dct_spieler_vergleich_url( $dct_s['id'], $n['id'] ), 'Mit ' . $n['name'] ), array_values( $dct_neben ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php endif; ?>
	</section>
	<?php endif; ?>
	<?php if ( $dct_stark[0] || $dct_stark[1] ) : ?>
	<section class="profi__stark" aria-labelledby="p-stark">
		<h2 class="ueberschrift" id="p-stark">Stärken und Schwächen</h2>
		<p class="unterzeile"><?php echo esc_html( 'Die große Zahl sagt, wie viele von 100 anderen ' . $dct_wer . ' der Bundesliga ' . $dct_nenn . ' übertrifft' . ( $dct_weg ? ', Stand beim Abgang.' : '.' ) . ( $dct_fremd ? ' Zu dieser Gruppe zählen ihn die Spieldaten in dieser Saison.' : '' ) ); ?></p>
		<div>
			<?php foreach ( array( 'Weit vorn', 'Weit hinten' ) as $dct_i => $dct_t ) : if ( $dct_stark[ $dct_i ] ) : ?>
			<div class="<?php echo $dct_i ? 'ist-schwach' : 'ist-stark'; ?>"><h3><?php echo esc_html( $dct_t ); ?></h3><ul>
				<?php foreach ( $dct_stark[ $dct_i ] as $dct_k ) : $dct_w = $dct_s['werte'][ $dct_k[0] ]; ?><li><b><?php echo (int) $dct_k[1]; ?></b><p><strong><?php echo esc_html( dct_spieler_heisst( $dct_k[0], $dct_i ) ); ?></strong><span><?php echo esc_html( null === $dct_w[1] || 'zunull' === $dct_k[0] ? dct_spieler_wert( $dct_w, $dct_k[0] ) : dct_spieler_zahl( $dct_w[1] ) . ' je 90 Minuten' ); ?></span></p></li><?php endforeach; ?>
			</ul></div>
			<?php endif; endforeach; ?>
		</div>
	</section>
	<?php endif; ?>
	<?php if ( $dct_s['min'] && $dct_s['min'] < DCT_SPIELER_AB && dct_spieler_hat( 'werte' ) ) : ?>
	<section class="profi__stark"><h2 class="ueberschrift">Stärken und Schwächen</h2><p class="unterzeile"><?php echo esc_html( 'Bisher ' . dct_menge( $dct_s['min'], 'Minute', 'Minuten' ) . ' in der Bundesliga, das ist zu wenig für einen fairen Vergleich. Ab ' . DCT_SPIELER_AB . ' Minuten, also drei vollen Spielen, stehen hier Stärken und Schwächen.' ); ?></p></section>
	<?php elseif ( $dct_s['werte'] ) : ?>
	<section class="profi__werte" aria-labelledby="p-werte">
		<h2 class="ueberschrift" id="p-werte">Alle Werte</h2>
		<p class="unterzeile"><?php echo esc_html( 'Der Balken zeigt den Platz unter allen ' . $dct_wer . ' der Liga, der Strich ist die Mitte. Grün heißt: unter den besten 35 von 100, Schwarz: unter den letzten 35. Dahinter der Wert je 90 Minuten oder die Quote.' ); ?><?php if ( $dct_lexikon ) : ?> <a href="<?php echo esc_url( $dct_lexikon ); ?>">Was die Begriffe bedeuten</a><?php endif; ?></p>
		<div>
		<?php foreach ( DCT_SPIELER_GRUPPEN as $dct_g => $dct_t ) : $dct_liste = array_filter( $dct_s['werte'], fn( $w, $k ) => DCT_SPIELER_WERTE[ $k ][2] === $dct_g, ARRAY_FILTER_USE_BOTH ); if ( $dct_liste ) : ?>
			<table class="messwerte">
				<caption><?php echo esc_html( $dct_t ); ?></caption>
				<thead class="screen-reader-text"><tr><th scope="col">Wert</th><th scope="col">Besser als so viele von 100</th><th scope="col">Je 90 Minuten oder Quote</th></tr></thead>
				<tbody><?php foreach ( $dct_liste as $dct_k => $dct_w ) : $dct_r = $dct_w[2]; ?><tr><th scope="row"><?php echo esc_html( DCT_SPIELER_WERTE[ $dct_k ][0] ); ?></th><td><?php if ( is_int( $dct_r ) ) : ?><i class="<?php echo $dct_r >= 65 ? 'ist-stark' : ( $dct_r <= 35 ? 'ist-schwach' : '' ); ?>" style="--p:<?php echo (int) $dct_r; ?>%"></i><span class="screen-reader-text"><?php echo (int) $dct_r; ?></span><?php else : ?><small>ohne Vergleich</small><?php endif; ?></td><td><?php echo esc_html( dct_spieler_wert( $dct_w, $dct_k ) ); ?></td></tr><?php endforeach; ?></tbody>
			</table>
		<?php endif; endforeach; ?>
		</div>
		<?php if ( $dct_neben ) : ?>
		<h3><?php echo esc_html( $dct_nenn . ' im Vergleich' ); ?></h3>
		<?php echo dct_wege( array_map( fn( $n ) => array( dct_spieler_vergleich_url( $dct_s['id'], $n['id'] ), 'Mit ' . $n['name'] ), array_values( $dct_neben ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php endif; ?>
	</section>
	<?php endif; ?>
	<?php
	$dct_gid  = dct_spieler_gladbacher( $dct_s['id'] );
	$dct_foto = isset( dct_gladbacher()[ $dct_gid ] ) ? dct_gladbacher_foto( dct_gladbacher()[ $dct_gid ], null ) : 0;
	$dct_erz  = dct_gladbacher_geschichte( $dct_gid, $dct_foto );
	?>
	<?php // Ohne Foto steht der Steckbrief am Rechner neben der Geschichte, sonst bliebe die rechte Hälfte leer. ?>
	<?php $dct_paar = $dct_erz && ! $dct_foto; ?>
	<?php if ( $dct_paar ) : ?><div class="profi__paar"><?php endif; ?>
	<?php if ( $dct_erz || $dct_foto ) : ?><section class="mann__geschichte profi__geschichte" aria-label<?php echo $dct_erz ? 'ledby="m-geschichte"' : '="Foto"'; ?>>
		<?php if ( $dct_foto ) : ?><figure class="profi__foto<?php echo esc_attr( dct_foto_klassen( $dct_foto ) ); ?>"><?php echo dct_foto_html( $dct_foto, 'mittel-breit' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Bild aus WordPress ?><figcaption><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
		<?php echo $dct_erz; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section><?php endif; ?>
	<?php ob_start(); ?>
	<section class="profi__pass" aria-labelledby="p-pass">
		<div>
			<h2 class="ueberschrift" id="p-pass">Steckbrief</h2>
			<dl><?php foreach ( $dct_pass as $dct_k => $dct_w ) : ?><div><dt><?php echo esc_html( $dct_k ); ?></dt><dd><?php echo ( 'Geboren' === $dct_k ? dct_tage_am( esc_html( $dct_w ), (string) $dct_s['geboren'] ) : esc_html( $dct_w ) ) . ( 'Geboren' === $dct_k ? dct_wiege_verweis( dct_spieler_gladbacher( $dct_s['id'] ) ) : ( 'Länderspiele' === $dct_k ? dct_nation_verweis( dct_spieler_gladbacher( $dct_s['id'] ) ) : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div><?php endforeach; ?></dl>
			<?php if ( ! $dct_foto && ! isset( dct_sammel_bilder()[ $dct_gid ] ) && dct_sammel_bitte() ) : ?><p class="profi__suche"><?php echo esc_html( 'Ein freies Foto von ' . $dct_nenn . ' haben wir noch nicht gefunden.' ); ?> <a href="<?php echo esc_url( dct_sammel_bitte() ); ?>">Hast du eins gemacht?</a></p><?php endif; ?>
		</div>
		<?php if ( $dct_s['jahre'] ) : ?>
		<div>
			<h2 class="ueberschrift">Stationen</h2>
			<table class="stationen">
				<thead><tr><th scope="col">Saison</th><th scope="col">Verein</th><th scope="col">Spiele</th><?php if ( ! $dct_tw ) : ?><th scope="col">Tore</th><?php if ( $dct_vorl ) : ?><th scope="col"><abbr title="Vorlagen" aria-hidden="true">Vorl.</abbr><span class="screen-reader-text">Vorlagen</span></th><?php endif; endif; ?></tr></thead>
				<tbody><?php foreach ( $dct_s['jahre'] as $dct_j ) : ?><tr><td><?php echo esc_html( $dct_j[0] ); ?></td><th scope="row"><?php echo esc_html( $dct_j[1] ); ?><small><?php echo esc_html( $dct_j[2] ); ?></small></th><td><?php echo (int) $dct_j[3]; ?></td><?php if ( ! $dct_tw ) : ?><td><?php echo (int) dct_stationen_tore( $dct_s, $dct_j )[0]; ?></td><?php if ( $dct_vorl ) : ?><td><?php echo (int) ( $dct_j[5] ?? 0 ); ?></td><?php endif; endif; ?></tr><?php endforeach; ?></tbody>
			</table>
			<p class="klein">Nur Spiele in der Liga, ohne die laufende Saison in der Bundesliga.<?php echo ! $dct_tw && array_filter( $dct_s['jahre'], fn( $j ) => dct_stationen_tore( $dct_s, $j )[1] ) ? ' Die Tore für Gladbach haben wir selbst gezählt.' : ''; ?></p>
			<?php echo dct_torjaeger_weg( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<?php endif; ?>
	</section>
	<?php
	$dct_stationen = (string) ob_get_clean();
	echo $dct_paar ? $dct_stationen . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- oben escaped
	$dct_t = dct_spieler_schuetze( $dct_s );
	if ( $dct_t ) {
		get_template_part( 'teile/tore', null, array( 'schuetze' => $dct_t ) );
	}
	echo $dct_paar ? '' : $dct_stationen; // phpcs:ignore WordPress.Security.EscapeOutput -- oben escaped
	?>
	<section class="profi__liste archiv__liste zeit__spiele" aria-label="Alle Spiele als Liste">
		<?php if ( null !== $dct_wahl ) : ?>
		<details>
			<summary><?php echo esc_html( dct_alle( count( $dct_spiele ), 'Pflichtspiel', 'Pflichtspiele' ) . ' ' . ( $dct_weg ? 'bis zum Abgang ' : '' ) . 'als Liste' ); ?></summary>
			<ol reversed><?php foreach ( array_reverse( $dct_spiele, true ) as $dct_i => $dct_g ) : $dct_u = dct_spieler_zettel( $dct_g ); ?><li class="ist-<?php echo esc_attr( dct_duell_art( array( 'tore' => (int) $dct_g[3], 'gegen' => (int) $dct_g[4] ) ) ); ?>" id="p-<?php echo (int) $dct_i; ?>"><b><?php echo (int) $dct_g[3] . ':' . (int) $dct_g[4]; ?></b><p><?php echo esc_html( ( $dct_g[2] ? 'zu Hause gegen ' : 'auswärts gegen ' ) . dct_gegner_den( dct_spieler_gegner( $dct_g[1] ) ) ); ?><small><?php echo esc_html( wp_date( 'j. F', dct_spieler_zeit( $dct_g[0] ) ) . ( $dct_g[5] ? ', DFB-Pokal' : '' ) . ': ' . dct_spieler_einsatz( $dct_s['spiele'][ $dct_i ] ?? null, $dct_g, $dct_s['id'] ) ); ?></small><?php if ( $dct_u ) : ?><a class="pfeil" href="<?php echo esc_url( $dct_u ); ?>">Zum Spielzettel</a><?php endif; ?><?php if ( ! empty( $dct_g[7] ) ) : ?> <a class="pfeil" data-bericht href="<?php echo esc_url( $dct_g[7] ); ?>">Bericht des Vereins</a><?php endif; ?></p></li><?php endforeach; ?></ol>
		</details>
		<?php endif; ?>
		<p class="klein"><?php echo dct_spieler_quelle( $dct_weg ? $dct_s : array_intersect_key( $dct_s, array( 'id' => 1, 'wiki' => 1 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?><?php echo $dct_s['hinweis'] ? ' ' . esc_html( $dct_s['hinweis'] ) : ''; ?><?php if ( $dct_quelle ) : ?> <a href="<?php echo esc_url( $dct_quelle ); ?>"><?php echo $dct_weg ? 'Meldung des Vereins zum Abgang' : 'Meldung des Vereins zum Vertrag'; ?></a>.<?php endif; ?></p>
	</section>
	<?php if ( $dct_dazu ) : ?>
	<section class="profi__dazu" aria-labelledby="p-dazu">
		<h2 class="ueberschrift" id="p-dazu">Dazu im Blog</h2>
		<?php foreach ( $dct_dazu as $dct_p ) { dct_zeile( $dct_p, 'h3' ); } ?>
		<?php dct_fotozeile( $dct_dazu ); ?>
	</section>
	<?php endif; ?>
	<?php echo $dct_blatt( 'unten' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
