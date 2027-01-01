<?php
/**
 * Ein Schiedsrichter: seine Karte mit allen Gladbach-Spielen, die Eckdaten, die Geschichte dazu und die Spiele als Liste.
 */
defined( 'ABSPATH' ) || exit;
$dct_p      = $args['pfeife'];
$dct_fakten = dct_pfeife_fakten( $dct_p );
$dct_g      = dct_pfeife_geschichten()[ $dct_p['kurz'] ] ?? null;
$dct_abc    = array_merge( ...array_values( dct_pfeife_abc() ) );
$dct_nr     = (int) array_search( $dct_p['kurz'], array_column( $dct_abc, 'kurz' ), true );
$dct_nach   = array( $dct_abc[ $dct_nr - 1 ] ?? null, $dct_abc[ $dct_nr + 1 ] ?? null );
?>
<main id="main" class="pfeife pfeife--einer">
	<header class="pfeife__kopf">
		<div class="pfeife__titel">
			<p class="rubrik"><a href="<?php echo esc_url( dct_seite_url( 'schiedsrichter' ) ); ?>">Die Schiedsrichter</a></p>
			<h1><?php echo esc_html( $dct_p['name'] ); ?></h1>
			<p class="titelkopf__satz"><?php echo esc_html( dct_pfeife_satz( $dct_p ) ); ?></p>
		</div>
		<section class="pfeife__erster" aria-label="Alle Ergebnisse">
			<?php echo dct_pfeife_karte( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<?php if ( count( $dct_p['spiele'] ) > 1 ) : ?><ul class="pfeife__legende"><li class="ist-s">Sieg für Gladbach</li><li class="ist-u">Remis</li><li class="ist-n">Niederlage</li></ul><?php endif; ?>
		</section>
	</header>
	<?php if ( $dct_g ) : ?>
	<section class="pfeife__story">
		<h2 class="ueberschrift"><?php echo esc_html( $dct_g[1] ); ?></h2>
		<p><?php echo dct_namen_satz( $dct_g[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		<p class="quelle"><?php echo 'Quelle: ' . implode( ', ', array_map( fn( $name, $url ) => '<a href="' . esc_url( $url ) . '" rel="noopener">' . esc_html( $name ) . '</a>', array_keys( $dct_g[3] ), $dct_g[3] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped ?></p>
	</section>
	<?php endif; ?>
	<?php if ( $dct_fakten ) : ?>
	<section class="pfeife__fakten">
		<h2 class="ueberschrift">In Zahlen</h2>
		<dl><?php foreach ( $dct_fakten as list( $dct_k, $dct_w ) ) : ?><div><dt><?php echo esc_html( $dct_k ); ?></dt><dd><?php echo dct_mit_spielen( $dct_w ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div><?php endforeach; ?></dl>
		<?php if ( null !== $dct_p['mehr'] ) : ?><p class="pfeife__klein">„Als sonst“ heißt: verglichen mit dem, was Gladbach in denselben Jahren zu Hause oder auswärts im Schnitt holte. Dass <a href="<?php echo esc_url( dct_seite_url( 'schiedsrichter' ) . '#p-glueck' ); ?>">solche Unterschiede Zufall sind</a>, haben wir nachgerechnet.</p><?php endif; ?>
	</section>
	<?php endif; ?>
	<section class="pfeife__spiele<?php echo count( $dct_p['spiele'] ) > 9 ? ' ist-lang' : ''; ?>">
		<h2 class="ueberschrift"><?php echo 1 === count( $dct_p['spiele'] ) ? 'Das Spiel' : 'Die Spiele'; ?></h2>
		<ol>
		<?php
		foreach ( array_reverse( $dct_p['spiele'] ) as $dct_s ) :
			$dct_u = dct_zettel_adresse( $dct_s['kurz'], $dct_s['saison'] );
			$dct_t = esc_html( ucfirst( dct_gegen( $dct_s ) ) );
			?>
			<li class="ist-<?php echo esc_attr( $dct_s['art'] ); ?>"><b><?php echo (int) $dct_s['tore'] . ':' . (int) $dct_s['gegen']; ?></b><span><?php echo $dct_u ? '<a href="' . esc_url( $dct_u ) . '">' . $dct_t . '</a>' : $dct_t; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped ?></span><small><?php echo esc_html( wp_date( 'j. F Y', $dct_s['zeit'] ) . ( $dct_s['wett'] ? ', ' . dct_pokal_name( $dct_s['wett'] ) : '' ) . ( $dct_s['dazu'] ? ', ' . $dct_s['dazu'] : '' ) ); ?></small></li>
		<?php endforeach; ?>
		</ol>
	</section>
	<nav class="blaettern pfeife__weiter" aria-label="Andere Schiedsrichter">
		<?php foreach ( array( -1, 1 ) as $dct_i => $dct_d ) : ?>
			<?php echo $dct_nach[ $dct_i ] ? dct_blatt_link( $dct_d, dct_pfeife_url( $dct_nach[ $dct_i ]['kurz'] ), $dct_nach[ $dct_i ]['name'] ) : dct_blatt_link( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<?php if ( $dct_d < 0 ) : ?><a href="<?php echo esc_url( dct_seite_url( 'schiedsrichter' ) ); ?>">Alle Schiedsrichter</a><?php endif; ?>
		<?php endforeach; ?>
	</nav>
</main>
