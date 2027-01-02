<?php
/**
 * Der Spielzettel vor dem Anpfiff: Chancen, Form, Vergleich und Duelle. Während des Spiels steht oben der Stand.
 */
defined( 'ABSPATH' ) || exit;
$dct_z     = $args['zettel'];
$dct_l     = dct_liga();
$dct_c     = dct_vorschau_chancen( $dct_z );
$dct_teams = $dct_z['heim'] ? array( 'Gladbach', $dct_z['gegner'] ) : array( $dct_z['gegner'], 'Gladbach' );
$dct_ids   = $dct_z['heim'] ? array( DCT_VEREIN, $dct_z['gegner_id'] ) : array( $dct_z['gegner_id'], DCT_VEREIN );
$dct_vgl   = $dct_l && ! $dct_z['pokal'] ? dct_vorschau_vergleich( $dct_z, $dct_l ) : array();
$dct_form  = $dct_l ? array_filter( array_combine( $dct_teams, array_map( fn( $id ) => dct_vorschau_form( $id, $dct_l ), $dct_ids ) ) ) : array();
$dct_knapp = $dct_l && min( array_map( fn( $id ) => count( dct_vorschau_spiele( $id, $dct_l ) ), $dct_ids ) ) < 5;
$dct_name  = dct_gegner_heute( dct_archiv_verein( $dct_z['gegner'] ) ?: $dct_z['gegner'] );
$dct_dazu  = dct_duell_beitraege( $dct_name );
$dct_live  = dct_live_spiel();
$dct_lauf  = $dct_live && $dct_live['id'] === $dct_z['id'];
$dct_vor   = $dct_z['zeit'] > time();
$dct_erst  = dct_naechstes_spiel();
$dct_erst  = $dct_lauf || ( $dct_erst && $dct_vor && $dct_erst['zeit'] === $dct_z['zeit'] );
$dct_wort  = dct_zettel_wort( $dct_z );
$dct_satz  = $dct_wort[1] ? $dct_wort[1] : ( $dct_z['pokal'] ? '' : dct_vorschau_satz( $dct_z ) );
$dct_beitrag = $dct_vor ? dct_naechstes_spiel() : null;
$dct_beitrag = $dct_beitrag && $dct_beitrag['zeit'] === $dct_z['zeit'] ? array( $dct_beitrag['link'], $dct_beitrag['wort'] ) : ( $dct_vor ? dct_vorbericht( $dct_z['gegner'], $dct_z['zeit'] ) : array( '', '' ) );
$dct_h1    = $dct_vor ? ( $dct_wort[0] ? $dct_wort[0] : dct_vorschau_titel( $dct_z ) ) : ( $dct_lauf ? dct_live_titel( $dct_z, dct_live( $dct_z ) ) : dct_zettel_paarung( $dct_z ) );
$dct_ort   = $dct_z['offen'] ? null : dct_vorschau_ort_foto( $dct_z );
ob_start();
?>
<p class="spieltag__tafel"><?php foreach ( $dct_teams as $dct_i => $dct_wer ) : ?><span<?php echo $dct_z['heim'] === ! $dct_i ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?></span> <?php endforeach; ?></p>
<?php
// Ohne Chancen steht die Paarung schon in der Überschrift.
$dct_tafel = ob_get_clean();
$dct_tafel = $dct_c ? $dct_tafel : '';
?>
<main id="main" class="zettel zettel--vor">
	<header class="zettel__kopf<?php echo $dct_ort ? ' hat-ort' : ''; ?>">
		<?php echo dct_zettel_blaettern( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="zettel__spiel">
			<p class="rubrik"><?php echo esc_html( dct_zettel_runde( $dct_z ) . ( $dct_z['offen'] ? ', angesetzt für ' : ', ' ) . wp_date( 'l, j. F, G:i', $dct_z['zeit'] ) . "\u{a0}Uhr, " . dct_spielort( $dct_z ) ); ?></p>
			<?php if ( dct_fernsehen( $dct_z ) && ( $dct_vor || $dct_lauf ) ) : ?><p class="zettel__sender"><?php echo esc_html( dct_fernsehen( $dct_z ) ); ?></p><?php endif; ?>
			<h1<?php echo $dct_erst ? ' data-live-titel' : ''; ?>><?php echo esc_html( $dct_h1 ); ?></h1>
			<?php if ( $dct_vor && $dct_satz ) : ?><p class="zettel__satz"><?php echo dct_mit_spielen( $dct_satz ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php endif; ?>
			<?php if ( ! $dct_vor && ! $dct_lauf ) : ?><p class="zettel__satz"><?php echo $dct_z['offen'] ? 'Bis heute ohne Ergebnis, also verlegt oder in der Quelle noch nicht eingetragen.' : 'Das Ergebnis kommt, sobald es in der Quelle steht.'; ?></p><?php endif; ?>
			<?php echo $dct_erst ? dct_live_huelle( $dct_tafel ) : $dct_tafel; // phpcs:ignore WordPress.Security.EscapeOutput -- oben und in der Funktion escaped ?>
		</div>
		<?php if ( $dct_c && ! $dct_z['offen'] ) : ?>
		<div class="zettel__chancen">
			<h2 class="rubrik"><?php echo $dct_vor ? 'Chancen in Prozent' : 'So standen die Chancen vor dem Anpfiff'; ?></h2>
			<?php echo dct_chancen_html( $dct_c['chancen'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen und feste Wörter ?>
			<?php $dct_tipp = dct_tipp_link( $dct_z['zeit'] ) . dct_heft_link( $dct_z['zeit'] ); ?>
			<?php if ( $dct_vor && ( $dct_beitrag[0] || dct_elf_link() || $dct_tipp ) ) : ?><div class="zettel__wege"><?php echo ( $dct_beitrag[0] ? '<p class="zettel__los"><a class="knopf" href="' . esc_url( $dct_beitrag[0] ) . '">' . esc_html( $dct_beitrag[1] ) . '</a></p>' : '' ) . $dct_tipp . dct_elf_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- beides escaped ?></div><?php endif; ?>
			<?php echo dct_spielbild( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<?php endif; ?>
		<?php echo $dct_ort ? dct_lager_figur( $dct_ort, 'zettel__foto zettel__foto--archiv', $dct_vor ? 'Hier wird gespielt.' : 'Hier spielen sie.', '', 'halb-breit', true ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</header>
	<?php if ( $dct_form || $dct_vgl ) : ?>
	<div class="zettel__raster">
		<?php if ( $dct_form ) : ?>
		<section class="vor__form" aria-labelledby="v-form">
			<h2 class="ueberschrift" id="v-form"><?php echo $dct_knapp ? 'Die bisherigen Ligaspiele' : 'Die letzten fünf Ligaspiele'; ?></h2>
			<?php if ( str_contains( implode( $dct_form ), '"ausschlag"' ) ) : ?><p class="unterzeile">Jede Zeile ist ein Spiel vom Anpfiff bis zum Abpfiff, H zu Hause, A auswärts. Oben liegt die Führung, unten der Rückstand. Je dicker der Balken, desto klarer.</p><?php endif; ?>
			<?php foreach ( $dct_form as $dct_wer => $dct_html ) : ?>
			<h3<?php echo 'Gladbach' === $dct_wer ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?><?php echo str_contains( $dct_html, '"ausschlag"' ) ? '<span aria-hidden="true"><i class="ist-vorn"></i>vorn <i class="ist-hinten"></i>hinten</span>' : ''; ?></h3>
				<?php echo $dct_html; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<?php endforeach; ?>
		</section>
		<?php endif; ?>
		<?php if ( $dct_vgl ) : ?>
		<section class="vor__vergleich" aria-labelledby="v-vergleich">
			<h2 class="ueberschrift" id="v-vergleich">Der Vergleich</h2>
			<div class="rolle"><table>
				<thead><tr><th scope="col"><span class="screen-reader-text">Wert</span></th><?php foreach ( $dct_teams as $dct_wer ) : ?><th scope="col"<?php echo 'Gladbach' === $dct_wer ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?></th><?php endforeach; ?></tr></thead>
				<tbody><?php foreach ( $dct_vgl as $dct_v ) : ?><tr><th scope="row"><?php echo esc_html( $dct_v[0] ); ?></th><?php foreach ( array( 0, 1 ) as $dct_i ) : ?><td<?php echo $dct_v[3] === $dct_i ? ' class="ist-besser' . ( 'Gladbach' === $dct_teams[ $dct_i ] ? ' ist-wir' : '' ) . '"' : ''; ?>><?php echo esc_html( $dct_v[ $dct_i + 1 ] ); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
			</table></div>
			<p class="klein">Fett ist der bessere Wert.</p>
			<?php echo $dct_vor && ! $dct_z['pokal'] && ! $dct_z['offen'] ? dct_papier_hinweis( $dct_z ) . dct_anstoss_hinweis( $dct_z['zeit'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	<?php if ( $dct_c && $dct_c['ab'] && ( $dct_vor || $dct_z['offen'] ) ) : ?>
	<section class="vor__folge" aria-labelledby="v-folge">
		<div>
			<h2 class="ueberschrift" id="v-folge">Was dieses Spiel wert ist</h2>
			<p><?php echo esc_html( 'So groß ist die Gefahr des direkten Abstiegs danach, in Prozent. Jetzt sind es ' . dct_hundert( $dct_c['jetzt'] ) . '.' ); ?></p>
			<?php if ( dct_prognose_seite() ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( dct_prognose_seite() ) ); ?>">Wie die Rechnung geht</a></p><?php endif; ?>
		</div>
		<dl><?php foreach ( array( 'Nach einem Sieg', 'Nach einem Remis', 'Nach einer Niederlage' ) as $dct_i => $dct_w ) : ?><div><dt><?php echo esc_html( $dct_w ); ?></dt><dd><b><?php echo esc_html( dct_hundert( $dct_c['ab'][ $dct_i ] ) ); ?></b> <?php echo esc_html( dct_prognose_abstand( $dct_c['ab'][ $dct_i ], $dct_c['jetzt'] ) ); ?></dd></div><?php endforeach; ?></dl>
	</section>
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
		<p class="klein"><?php echo $dct_c ? 'Die Chancen kommen aus den Ergebnissen dieser und der vorigen Saison. Verletzte und Neuzugänge kennt die Rechnung nicht. ' . esc_html( dct_vorschau_probe( $dct_c['genau'] ) . ' ' ) : ''; ?>Nach dem Abpfiff stehen hier die Tore und wer wann vorn lag. <?php echo dct_fernsehen( $dct_z ) && ! $dct_z['pokal'] ? dct_fernsehen_quelle() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>Ergebnisse: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Lizenz <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>.<?php echo $dct_c ? ' Rechnung: Fohlendaten.' : ''; ?></p>
		<?php dct_fotozeile( $dct_dazu ); ?>
	</div>
	<?php echo dct_zettel_blaettern( $dct_z, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
