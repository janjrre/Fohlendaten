<?php
/**
 * Ein Tag im Kalender: das Blatt, alle Spiele an diesem Datum, wer Geburtstag hat, was sonst war, Fotos und das ganze Jahr zum Weiterblättern.
 */
defined( 'ABSPATH' ) || exit;
$dct_mt     = $args['tag'];
$dct_t      = dct_tage()[ $dct_mt ];
$dct_name   = dct_tage_name( $dct_mt );
$dct_wer    = dct_tage_geboren( $dct_mt );
$dct_war    = dct_tage_ereignisse( $dct_mt );
$dct_fotos  = dct_tage_fotos( $dct_mt );
$dct_gross  = $dct_fotos && dct_lager()[ $dct_fotos[0] ]['wir'] ? array_shift( $dct_fotos ) : '';
$dct_fotos  = array_slice( $dct_fotos, 0, 3 );
$dct_bald   = array_values( array_filter( dct_zettel_kommende(), fn( $z ) => $z['fest'] && dct_tag( $z['zeit'] ) % 10000 === $dct_mt ) );
$dct_kommt  = dct_tage_nachbarn( $dct_mt );
$dct_geb    = trim( dct_tage_tor_satz( $dct_mt ) . ' ' . dct_tage_geboren_satz( $dct_mt ) );
$dct_figur  = function ( $id, $form, $eilig = false ) {
	// Trägt er auf dem Foto ein anderes Trikot oder gar keins, steht dabei, wann er in Gladbach war.
	$f = dct_lager()[ $id ];
	$e = ! $f['wir'] && 1 === count( $f['wer'] ) ? dct_gladbacher()[ $f['wer'][0] ] ?? null : null;
	return '<figure>' . dct_foto_html( $id, $form, '', $eilig ) . '<figcaption class="bildtext">' . ( $e ? '<span class="kal__wann">' . dct_gladbacher_link( $e, dct_satzanfang( dct_gladbacher_nach( $e ) ) ) . esc_html( ( str_starts_with( dct_gladbacher_zeit( $e ), 'seit' ) ? ' spielt ' : ' spielte ' ) . dct_gladbacher_zeit( $e ) . ' in Gladbach.' ) . '</span> ' : '' ) . dct_unterschrift( $id ) . '</figcaption></figure>';
};
$dct_blatt  = fn( $d, $mt ) => dct_tage_url( $mt ) ? dct_blatt_link( $d, dct_tage_url( $mt ), dct_tage_name( $mt ) ) : '';
$dct_zweite = dct_tage_zweite( $dct_mt );
$dct_bild   = $dct_gross ? null : dct_tage_gesicht( $dct_mt );
$dct_fotos  = array_values( array_diff( $dct_fotos, array( $dct_bild[0] ?? '' ) ) );
// Ein, zwei Fotos passen neben eine lange Liste, sonst bekommen sie ihre eigene Zeile.
$dct_lang   = count( $dct_t['spiele'] ) + count( $dct_zweite );
$dct_seite  = $dct_fotos && count( $dct_fotos ) < 3 && $dct_lang > 4 * count( $dct_fotos ) + 2 * count( $dct_war ) + count( $dct_wer );
$dct_allein = ! $dct_wer && ! $dct_war && ! $dct_seite;
$dct_galerie = $dct_fotos ? '<section class="kal__fotos" aria-labelledby="k-fotos"><h2 class="ueberschrift" id="k-fotos">' . esc_html( ( $dct_gross ? 'Noch mehr Fotos' : ( count( $dct_fotos ) > 1 ? 'Fotos' : 'Ein Foto' ) ) . ' von einem ' . $dct_name ) . '</h2><div>' . implode( '', array_map( fn( $id ) => $dct_figur( $id, 'drittel' ), $dct_fotos ) ) . '</div></section>' : '';
?>
<main id="main" class="kal kal--tag">
	<header class="kal__kopf<?php echo $dct_gross || $dct_bild ? ' hat-foto' : ''; ?>">
		<p class="rubrik"><a href="<?php echo esc_url( dct_seite_url( 'kalender' ) ); ?>">Kalender</a></p>
		<h1 class="kal__zettel"><b><?php echo (int) ( $dct_mt % 100 ); ?><span class="screen-reader-text">.</span></b> <span><?php echo esc_html( DCT_MONATE[ intdiv( $dct_mt, 100 ) ] ); ?></span></h1>
		<div class="kal__was">
			<p class="kal__satz"><?php echo esc_html( dct_tage_satz( $dct_mt ) ); ?></p>
			<?php if ( $dct_t['zahl'] ) : ?>
			<ol class="kal__streifen" aria-hidden="true"><?php foreach ( array_reverse( $dct_t['spiele'] ) as $dct_s ) : ?><li class="ist-<?php echo esc_attr( $dct_s['art'] ); ?>"><?php echo esc_html( substr( $dct_s['jahr'], 2 ) ); ?></li><?php endforeach; ?></ol>
			<p class="kal__bilanz"><?php echo esc_html( 'Seit dem Aufstieg 1965: ' . preg_replace( '/^\d+ \S+, /', '', dct_tage_bilanz( $dct_mt ) ) . ', ' . $dct_t['tore'] . ':' . $dct_t['gegen'] . ' Tore' ); ?></p>
			<?php endif; ?>
			<?php if ( dct_tage_titel_satz( $dct_mt ) ) : ?><p class="kal__titel"><?php echo esc_html( dct_tage_titel_satz( $dct_mt ) ); ?></p><?php endif; ?>
			<?php if ( $dct_geb ) : ?><p class="kal__geb"><?php echo esc_html( $dct_geb ); ?></p><?php endif; ?>
		</div>
		<?php echo $dct_gross ? $dct_figur( $dct_gross, 'halb', true ) : ( $dct_bild ? dct_lager_figur( $dct_bild, 'kal__bild', $dct_bild[2], '', 'halb', true ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
		<nav class="kal__weiter" aria-label="Tage"><?php echo $dct_blatt( -1, $dct_kommt[0] ) . $dct_blatt( 1, $dct_kommt[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></nav>
	</header>
	<?php if ( $dct_t['spiele'] || $dct_zweite || $dct_bald || ! $dct_allein ) : ?>
	<div class="kal__inhalt<?php echo $dct_allein || ! $dct_t['spiele'] && ! $dct_bald && ! $dct_zweite ? ' ist-eins' : ''; ?>">
		<?php if ( $dct_t['spiele'] || $dct_bald || $dct_zweite ) : ?>
		<div class="kal__listen">
		<?php if ( $dct_t['spiele'] || $dct_bald ) : ?>
		<section class="kal__spiele" aria-labelledby="k-spiele">
			<h2 class="ueberschrift" id="k-spiele"><?php echo esc_html( count( $dct_t['spiele'] ) + count( $dct_bald ) > 1 ? 'Die Spiele am ' . $dct_name : 'Das Spiel am ' . $dct_name ); ?></h2>
			<ol>
				<?php foreach ( $dct_bald as $dct_z ) : ?>
				<li class="ist-bald"><b><?php echo esc_html( wp_date( 'Y', $dct_z['zeit'] ) ); ?></b><span class="kal__stand"><?php echo esc_html( wp_date( 'H:i', $dct_z['zeit'] ) ); ?></span><div><a href="<?php echo esc_url( dct_zettel_url( $dct_z, dct_spielzeit_von( dct_tag( $dct_z['zeit'] ) ) ) ); ?>"><?php echo esc_html( dct_satzanfang( dct_gegen( $dct_z ) ) ); ?></a><small><?php echo esc_html( $dct_z['runde'] ); ?></small></div></li>
				<?php endforeach; ?>
				<?php
				foreach ( $dct_t['spiele'] as $dct_s ) :
					$dct_url   = dct_zettel_am( $dct_s['datum'], isset( $dct_s['wett'] ) );
					$dct_wem   = esc_html( dct_satzanfang( dct_tage_gegner( $dct_s ) ) );
					$dct_titel = DCT_TAGE_TITEL[ $dct_s['jahr'] * 10000 + $dct_mt ] ?? '';
					$dct_dazu  = dct_tage_dazu( $dct_s );
					?>
				<li class="ist-<?php echo esc_attr( $dct_s['art'] ); ?>"><b><?php echo (int) $dct_s['jahr']; ?></b><span class="kal__stand"><?php echo (int) $dct_s['tore'] . ':' . (int) $dct_s['gegen']; ?></span><div><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . $dct_wem . '</a>' : '<span>' . $dct_wem . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped ?><?php if ( $dct_titel ) : ?><strong><?php echo esc_html( $dct_titel ); ?></strong><?php endif; ?><?php if ( $dct_dazu ) : ?><small><?php echo esc_html( $dct_dazu ); ?></small><?php endif; ?></div></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php endif; ?>
		<?php if ( $dct_zweite ) : ?>
		<section class="kal__spiele" aria-labelledby="k-zweite">
			<h2 class="ueberschrift" id="k-zweite"><?php echo esc_html( array( 'u23' => 'Die U23', 'frauen' => 'Die Frauen', 'beide' => 'U23 und Frauen' )[ count( array_unique( array_column( $dct_zweite, 'wer' ) ) ) > 1 ? 'beide' : $dct_zweite[0]['wer'] ] . ' am ' . $dct_name ); ?></h2>
			<ol>
				<?php
				foreach ( $dct_zweite as $dct_s ) :
					$dct_url = dct_seite_url( 'u23' === $dct_s['wer'] ? 'die-u23' : 'frauen' );
					$dct_wem = esc_html( ( 'u23' === $dct_s['wer'] ? 'Die U23 ' : 'Die Frauen ' ) . dct_gegen( $dct_s ) );
					?>
				<li class="ist-<?php echo esc_attr( $dct_s['art'] ); ?>"><b><?php echo (int) $dct_s['tag']; ?></b><span class="kal__stand"><?php echo (int) $dct_s['tore'] . ':' . (int) $dct_s['gegen']; ?></span><div><?php echo $dct_url ? '<a href="' . esc_url( $dct_url . ( 'frauen' === $dct_s['wer'] && ( dct_frauen_daten()['jetzt']['jahr'] ?? 0 ) === $dct_s['jahr'] ? '#f-jetzt' : '#saison-' . str_replace( '/', '-', dct_zeit_name( $dct_s['jahr'] ) ) ) ) . '">' . $dct_wem . '</a>' : '<span>' . $dct_wem . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped ?><small><?php echo esc_html( $dct_s['wett'] . ( $dct_s['zusatz'] ? ', ' . $dct_s['zusatz'] : '' ) ); ?></small></div></li>
				<?php endforeach; ?>
			</ol>
			<p class="klein">Diese Spiele: OpenLigaDB (ODbL 1.0), Wikipedia (CC BY-SA 4.0)</p>
		</section>
		<?php endif; ?>
		</div>
		<?php endif; ?>
		<?php if ( ! $dct_allein ) : ?>
		<div class="kal__neben">
			<?php if ( $dct_war ) : ?>
			<section class="kal__war" aria-labelledby="k-war">
				<h2 class="ueberschrift" id="k-war"><?php echo $dct_t['spiele'] ? 'Außerdem' : esc_html( 'Was am ' . $dct_name . ' war' ); ?></h2>
				<ul><?php foreach ( $dct_war as list( $dct_j, $dct_text, $dct_art ) ) : ?><li><b><?php echo (int) $dct_j; ?></b><p><?php echo $dct_text; // phpcs:ignore WordPress.Security.EscapeOutput -- in dct_tage_ereignisse() escaped ?></p></li><?php endforeach; ?></ul>
			</section>
			<?php endif; ?>
			<?php if ( $dct_wer ) : ?>
			<section class="kal__leute" aria-labelledby="k-leute">
				<h2 class="ueberschrift" id="k-leute"><?php echo esc_html( 'Geboren am ' . $dct_name ); ?></h2>
				<ul><?php foreach ( $dct_wer as $dct_e ) : ?><li><?php echo dct_lager_gesicht_immer( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><div><?php echo dct_gladbacher_link( $dct_e ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><small><?php echo esc_html( 'Jahrgang ' . (int) $dct_e['g'] . ', in Gladbach ' . dct_gladbacher_zeit( $dct_e ) ); ?></small></div></li><?php endforeach; ?></ul>
			</section>
			<?php endif; ?>
			<?php echo $dct_seite ? $dct_galerie : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- oben escaped ?>
		</div>
		<?php endif; ?>
	</div>
	<?php endif; ?>
	<?php echo $dct_seite ? '' : $dct_galerie; // phpcs:ignore WordPress.Security.EscapeOutput -- oben escaped ?>
	<section class="kal__jahr" aria-labelledby="k-jahr">
		<h2 class="ueberschrift" id="k-jahr">Das ganze Jahr</h2>
		<?php echo dct_tage_gitter( $dct_mt ) . dct_tage_legende(); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
	</section>
</main>
