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
$dct_name  = dct_gegner_heute( dct_archiv_verein( $dct_z['gegner'] ) ?: $dct_z['gegner'] );
$dct_dazu  = dct_duell_beitraege( $dct_name );
$dct_lauf  = dct_live_spiel();
$dct_lauf  = $dct_lauf && $dct_lauf['id'] === $dct_z['id'];
$dct_naech = dct_zettel_kommende();
$dct_erst  = array_key_first( $dct_naech ) === $dct_z['kurz'];
ob_start();
?>
<p class="spieltag__tafel"><?php foreach ( $dct_teams as $dct_i => $dct_wer ) : ?><span<?php echo $dct_z['heim'] === ! $dct_i ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?></span> <?php endforeach; ?></p>
<?php
// Ohne Chancen steht die Paarung schon in der Überschrift.
$dct_tafel = ob_get_clean();
$dct_tafel = $dct_c ? $dct_tafel : '';
?>
<main id="main" class="zettel zettel--vor">
	<header class="zettel__kopf">
		<?php echo dct_zettel_blaettern( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="zettel__spiel">
			<p class="rubrik"><?php echo esc_html( dct_zettel_runde( $dct_z ) . ', ' . wp_date( 'l, j. F, G:i', $dct_z['zeit'] ) . "\u{a0}Uhr, " . ( $dct_z['heim'] ? 'im Borussia-Park' : 'auswärts' ) ); ?></p>
			<h1><?php echo esc_html( $dct_lauf ? 'Gladbach spielt gerade' : dct_vorschau_titel( $dct_z ) ); ?></h1>
			<?php echo $dct_erst ? dct_live_huelle( $dct_tafel ) : $dct_tafel; // phpcs:ignore WordPress.Security.EscapeOutput -- oben und in der Funktion escaped ?>
		</div>
		<?php if ( $dct_c ) : ?>
		<div class="chancen">
			<h2 class="rubrik"><?php echo $dct_lauf ? 'So standen die Chancen vor dem Anpfiff' : 'Von 100 Fällen'; ?></h2>
			<ol><?php foreach ( array( array( 's', 'Sieg' ), array( 'u', 'Remis' ), array( 'n', 'Niederlage' ) ) as $dct_i => $dct_w ) : ?><li class="ist-<?php echo esc_attr( $dct_w[0] ); ?>" style="flex-grow:<?php echo (int) $dct_c['chancen'][ $dct_i ]; ?>"><b><?php echo (int) $dct_c['chancen'][ $dct_i ]; ?></b> <span><?php echo esc_html( $dct_w[1] ); ?></span></li><?php endforeach; ?></ol>
			<p><?php echo esc_html( dct_vorschau_probe( $dct_c['genau'] ) ); ?></p>
		</div>
		<?php endif; ?>
	</header>
	<?php if ( $dct_form || $dct_vgl ) : ?>
	<div class="zettel__raster">
		<?php if ( $dct_form ) : ?>
		<section class="vor__form" aria-labelledby="v-form">
			<h2 class="ueberschrift" id="v-form">Die letzten fünf Ligaspiele</h2>
			<p class="unterzeile">Vom Anpfiff links bis zum Abpfiff rechts. <span class="vor__farben"><span class="vor__farbe ist-vorn">vorn</span> <span class="vor__farbe ist-gleich">unentschieden</span> <span class="vor__farbe ist-hinten">hinten</span></span></p>
			<?php foreach ( $dct_form as $dct_wer => $dct_html ) : ?>
			<h3<?php echo 'Gladbach' === $dct_wer ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?></h3>
				<?php echo $dct_html; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<?php endforeach; ?>
		</section>
		<?php endif; ?>
		<?php if ( $dct_vgl ) : ?>
		<section class="vor__vergleich" aria-labelledby="v-vergleich">
			<h2 class="ueberschrift" id="v-vergleich">Der Vergleich</h2>
			<table>
				<thead><tr><th scope="col"><span class="screen-reader-text">Wert</span></th><?php foreach ( $dct_teams as $dct_wer ) : ?><th scope="col"<?php echo 'Gladbach' === $dct_wer ? ' class="ist-wir"' : ''; ?>><?php echo esc_html( $dct_wer ); ?></th><?php endforeach; ?></tr></thead>
				<tbody><?php foreach ( $dct_vgl as $dct_v ) : ?><tr><th scope="row"><?php echo esc_html( $dct_v[0] ); ?></th><?php foreach ( array( 0, 1 ) as $dct_i ) : ?><td<?php echo $dct_v[3] === $dct_i ? ' class="ist-besser"' : ''; ?>><?php echo esc_html( $dct_v[ $dct_i + 1 ] ); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
			</table>
			<p class="klein">Unterstrichen ist der bessere Wert.</p>
		</section>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	<?php if ( $dct_c && $dct_c['ab'] ) : ?>
	<section class="vor__folge" aria-labelledby="v-folge">
		<div>
			<h2 class="ueberschrift" id="v-folge">Was der Ausgang ändert</h2>
			<p><?php echo esc_html( 'So oft steigt Gladbach danach in 100 Fällen direkt ab. Jetzt sind es ' . dct_hundert( $dct_c['jetzt'] ) . '.' ); ?></p>
			<?php if ( dct_prognose_seite() ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( dct_prognose_seite() ) ); ?>">Wie die Rechnung geht</a></p><?php endif; ?>
		</div>
		<dl><?php foreach ( array( 'Nach einem Sieg', 'Nach einem Remis', 'Nach einer Niederlage' ) as $dct_i => $dct_w ) : ?><div><dt><?php echo esc_html( $dct_w ); ?></dt><dd><b><?php echo esc_html( dct_hundert( $dct_c['ab'][ $dct_i ] ) ); ?></b> <?php echo esc_html( dct_prognose_abstand( $dct_c['ab'][ $dct_i ], $dct_c['jetzt'] ) ); ?></dd></div><?php endforeach; ?></dl>
	</section>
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
		<p class="klein"><?php echo $dct_c ? 'Die Chancen kommen aus den Ergebnissen dieser und der vorigen Saison. Verletzte und Neuzugänge kennt die Rechnung nicht. ' : ''; ?>Nach dem Abpfiff stehen hier die Tore und wer wann vorn lag. Ergebnisse: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Lizenz <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL 1.0</a>.<?php echo $dct_c ? ' Rechnung: Fohlendaten.' : ''; ?></p>
	</div>
	<?php echo dct_zettel_blaettern( $dct_z, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
