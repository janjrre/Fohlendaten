<?php
/**
 * Seite „Saison“: Platz und Bilanz, das nächste Spiel, alle Spieltage, Tabelle und Ergebnisse. Jede Stunde neu geholt.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_zettel = dct_zettel_gewaehlt();
if ( $dct_zettel ) {
	the_post();
	get_template_part( $dct_zettel['tore'] ? 'teile/spielzettel' : 'teile/vorschau', null, array( 'zettel' => $dct_zettel ) );
	get_footer();
	return;
}
$dct_d        = dct_saison();
$dct_spiele   = $dct_d['spiele'] ?? array();
$dct_gespielt = array_reverse( array_filter( $dct_spiele, fn( $s ) => $s['tore'] ) );
$dct_bald     = array_values( array_filter( $dct_spiele, 'dct_offen' ) );
$dct_spaeter  = count( $dct_bald ) > 7 ? array_splice( $dct_bald, 6 ) : array(); // Für ein einziges Spiel lohnt kein Aufklappen.
$dct_n        = dct_naechstes_spiel();
$dct_platz    = dct_tabelle_da( $dct_d ) ? dct_platz( $dct_d ) : 0;
$dct_wir      = $dct_platz ? $dct_d['tabelle'][ $dct_platz - 1 ] : null;
$dct_wir      = $dct_wir && $dct_wir['spiele'] ? $dct_wir : null;
$dct_duelle   = $dct_n && ! dct_vorschau_link( $dct_n, false ) ? dct_duelle( $dct_n['gegner'] ) : ''; // Sonst stehen die Duelle schon auf der Seite zum Spiel.
$dct_bilanz   = array_count_values( array_map( fn( $s ) => dct_ausgang( $s )[0], array_filter( $dct_gespielt, fn( $s ) => ! $s['pokal'] ) ) ) + array( 'S' => 0, 'U' => 0, 'N' => 0 );

$dct_reihe = function ( $s, $offen ) {
	$paarung = $s['heim'] ? 'Gladbach – ' . $s['gegner'] : $s['gegner'] . ' – Gladbach';
	$a       = $offen ? null : dct_ausgang( $s );
	$url     = dct_zettel_url( $s );
	$zettel  = $offen ? null : ( dct_zettel( $s['jahr'] ?? dct_saison()['jahr'] )[ dct_zettel_kurz( $s ) ] ?? null );
	printf(
		'<li%s><time datetime="%s">%s</time><span><b>%s</b><small>%s</small></span><i>%s</i></li>',
		$a ? ' class="ist-' . esc_attr( strtolower( $a[0] ) ) . '"' : '',
		esc_attr( wp_date( 'c', $s['zeit'] ) ),
		esc_html( wp_date( 'j.n.', $s['zeit'] ) ),
		$url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $paarung ) . '</a>' : esc_html( $paarung ), // phpcs:ignore WordPress.Security.EscapeOutput -- beides escaped
		esc_html( $zettel ? ( $s['pokal'] ? 'Pokal' . ( $s['zusatz'] ? ', ' . $s['zusatz'] : '' ) . ': ' : '' ) . dct_zettel_titel( $zettel ) : ( $s['pokal'] ? 'DFB-Pokal, ' : '' ) . $s['runde'] . ( $offen ? ( dct_termin_fest( $s ) ? wp_date( ', l, G:i', $s['zeit'] ) . "\u{a0}Uhr" : ', genauer Termin noch offen' ) : ( empty( $s['zusatz'] ) ? '' : ', ' . $s['zusatz'] ) ) ),
		$a ? '<b role="img" aria-label="' . esc_attr( $a[1] ) . '" title="' . esc_attr( $a[1] ) . '">' . esc_html( $a[0] ) . '</b> ' . esc_html( $s['tore'][0] . ':' . $s['tore'][1] ) : ''
	);
};
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="saison">
		<header class="saison__kopf">
			<div class="saison__innen">
				<?php if ( $dct_wir ) : ?><p class="saison__platz<?php echo $dct_platz > 15 ? ' ist-unten' : ''; ?>" aria-hidden="true"><small>Tabellenplatz</small><?php echo (int) $dct_platz; ?>.</p><?php endif; ?>
				<div class="saison__text">
					<h1><?php the_title(); ?><?php if ( $dct_d ) : ?> <span><?php echo esc_html( $dct_d['jahr'] . '/' . substr( (string) ( $dct_d['jahr'] + 1 ), 2 ) ); ?></span><?php endif; ?></h1>
					<?php if ( $dct_wir ) : ?>
						<p class="saison__satz"><?php echo esc_html( 'Borussia Mönchengladbach ' . ( dct_saison_fertig( $dct_d ) ? 'beendet die Saison' : 'steht nach ' . dct_menge( $dct_wir['spiele'], 'Spiel', 'Spielen' ) ) . ( ( $dct_d['liga'] ?? 'bl1' ) === 'bl1' ? '' : ' in der 2. Bundesliga' ) . " auf Platz\u{a0}" . $dct_platz . ': ' . dct_menge( $dct_wir['punkte'], 'Punkt', 'Punkte' ) . ', ' . dct_menge( $dct_bilanz['S'], 'Sieg', 'Siege' ) . ', ' . $dct_bilanz['U'] . ' Unentschieden, ' . dct_menge( $dct_bilanz['N'], 'Niederlage', 'Niederlagen' ) . ', ' . $dct_wir['tore'] . ':' . $dct_wir['gegen'] . ' Tore.' ); ?></p>
					<?php endif; ?>
					<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="vor"><?php the_content(); ?></div><?php endif; ?>
				</div>
				<?php if ( $dct_d ) : ?>
					<div class="saison__leiste">
						<?php echo dct_saisonleiste( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
						<p class="saison__legende" aria-hidden="true"><span>1. Spieltag</span><span class="saison__zuerst">Gladbachs Tore zuerst</span><span>34. Spieltag</span></p>
					</div>
				<?php endif; ?>
				<?php if ( $dct_n ) : ?>
					<div class="saison__naechstes">
						<?php ob_start(); ?>
						<h2 class="rubrik"><?php echo esc_html( dct_spiel_wort( $dct_n['zeit'] ) ); ?></h2>
						<p class="spiel__paarung"><?php echo esc_html( $dct_n['heim'] ); ?> <span>gegen</span> <?php echo esc_html( $dct_n['gast'] ); ?></p>
						<p><?php echo esc_html( ucfirst( dct_spieltag_zeit( $dct_n['zeit'] ) ) . ', ' . preg_replace( '/^(im|in|am|auf) /u', "$1\u{a0}", $dct_n['ort'] ) ); ?><?php echo dct_fernsehen_naechstes( $dct_n ) ? '<br>' . esc_html( dct_fernsehen_naechstes( $dct_n ) ) : ''; ?></p>
						<?php echo dct_live_huelle( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput -- oben escaped ?>
						<?php if ( $dct_n['link'] ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_n['link'] ); ?>"><?php echo esc_html( $dct_n['wort'] ); ?></a></p><?php endif; ?>
						<?php echo dct_vorschau_link( $dct_n ) . dct_heft_link( $dct_n['zeit'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
						<?php if ( dct_spieltag_link() ) : ?><p class="saison__spieltag"><?php echo dct_spieltag_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</header>
		<?php if ( $dct_d ) : ?>
			<?php $dct_abo = count( $dct_gespielt ) > 20 ? array( dct_kalender_hinweis(), '' ) : array( '', dct_kalender_hinweis() ); // Der Kalender steht unter der kürzeren Spalte. ?>
			<div class="saison__raster">
				<div class="saison__spalte">
				<?php if ( $dct_platz ) : ?>
					<section class="saison__tabelle" aria-labelledby="s-tabelle">
						<h2 class="ueberschrift" id="s-tabelle">Tabelle</h2>
						<?php echo dct_tabellen( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
						<?php if ( dct_seite_url( 'spieltag' ) && dct_liga( true ) ) : ?><p><a class="pfeil" href="<?php echo esc_url( dct_seite_url( 'spieltag' ) . '#spieltage' ); ?>">Alle <?php echo count( dct_spieltage( dct_liga( true ) ) ); ?> Spieltage</a></p><?php endif; ?>
					</section>
				<?php endif; ?>
				<?php if ( count( $dct_bald ) > 1 ) : ?>
					<section class="saison__bald" aria-labelledby="s-bald">
						<h2 class="ueberschrift" id="s-bald">Die nächsten Spiele</h2>
						<ol class="spiele"><?php foreach ( $dct_bald as $dct_s ) { $dct_reihe( $dct_s, true ); } ?></ol>
						<?php if ( $dct_spaeter ) : ?>
							<details><summary><?php echo esc_html( 'Die restlichen ' . count( $dct_spaeter ) . ' Spiele' ); ?></summary>
							<ol class="spiele" start="7"><?php foreach ( $dct_spaeter as $dct_s ) { $dct_reihe( $dct_s, true ); } ?></ol></details>
						<?php endif; ?>
					</section>
				<?php endif; ?>
				<?php echo $dct_abo[0]; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</div>
				<div class="saison__spalte">
				<?php if ( $dct_gespielt ) : ?>
					<section class="saison__ergebnisse" aria-labelledby="s-ergebnisse">
						<h2 class="ueberschrift" id="s-ergebnisse">Ergebnisse</h2>
						<ol class="spiele" reversed><?php foreach ( $dct_gespielt as $dct_s ) { $dct_reihe( $dct_s, false ); } ?></ol>
					</section>
				<?php endif; ?>
				<?php echo $dct_abo[1]; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</div>
			</div>
			<?php
			$dct_profil = array_column( dct_profil_zeiten(), null, 'jahr' )[ $dct_d['jahr'] ] ?? null;
			echo dct_prognose_hinweis(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
			echo $dct_profil ? dct_saisontore_html( $dct_profil ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
			echo dct_saison_minuten( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
			echo dct_saisonvergleich( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
			echo $dct_duelle; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
			?>
			<p class="klein saison__stand"><?php echo dct_saison_stand( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>. Lizenz: <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>. Offene Termine stehen hier, sobald die DFL sie festlegt.<?php echo $dct_profil ? dct_lager_portraet_satz() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		<?php else : ?>
			<p class="vor saison__stand">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
