<?php
/**
 * Übersicht: alle Profis nach Mannschaftsteil, der Balken ist so lang wie die Zeit auf dem Platz.
 */
defined( 'ABSPATH' ) || exit;
$dct_daten = dct_spieler_daten();
$dct_alle  = $dct_daten['spieler'];
$dct_max   = max( 1, ...array_values( array_column( $dct_alle, 'min' ) ) );
$dct_satz  = dct_spieler_spitze();
$dct_vor   = dct_spieler_texte()[''];
$dct_tore  = fn( $s ) => implode( '', array( $s['t'] ? ', ' . dct_menge( $s['t'], 'Tor', 'Tore' ) : '', $s['v'] ? ', ' . dct_menge( $s['v'], 'Vorlage', 'Vorlagen' ) : '' ) );
$dct_dann = dct_spieler_vergleich_url( '' );
?>
<main id="main" class="profis">
	<header class="titelkopf">
		<h1><?php the_title(); ?></h1>
		<?php if ( $dct_satz ) : ?><p class="titelkopf__fazit"><?php echo esc_html( $dct_satz ); ?></p><?php endif; ?>
		<?php if ( $dct_vor ) : ?><div class="titelkopf__satz"><?php echo wp_kses_post( $dct_vor ); ?></div><?php endif; ?>
		<?php if ( $dct_dann ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_dann ); ?>">Zwei Spieler vergleichen</a></p><?php endif; ?>
	</header>
	<section class="profis__liste" aria-label="Alle Spieler">
		<p class="trainer__sort" role="group" aria-label="Reihenfolge" hidden><button type="button" data-sort="teil" aria-pressed="true">Position</button><button type="button" data-sort="min" aria-pressed="false">Minuten</button><button type="button" data-sort="note" aria-pressed="false">Note</button><button type="button" data-sort="alter" aria-pressed="false">Alter</button><button type="button" data-sort="vertrag" aria-pressed="false">Vertrag</button></p>
		<p class="klein" data-hinweis hidden></p>
		<?php foreach ( dct_spieler_teile() as $dct_teil => $dct_liste ) : ?>
		<h2><?php echo esc_html( 'Torwart' === $dct_teil ? 'Tor' : $dct_teil ); ?></h2>
		<ol>
			<?php foreach ( $dct_liste as $dct_s ) : ?>
			<li data-nr="<?php echo (int) $dct_s['nr']; ?>" data-min="<?php echo (int) $dct_s['min']; ?>" data-note="<?php echo esc_attr( $dct_s['note'] && $dct_s['min'] >= DCT_SPIELER_AB ? $dct_s['note'] : 0 ); ?>" data-alter="<?php echo esc_attr( strtr( (string) $dct_s['geboren'], array( '-' => '' ) ) ); ?>" data-jahre="<?php echo (int) dct_spieler_alter( $dct_s ); ?>" data-vertrag="<?php echo (int) substr( (string) $dct_s['vertrag'], 0, 4 ); ?>"><a href="<?php echo esc_url( dct_spieler_url( $dct_s['id'] ) ); ?>"><b><?php echo (int) $dct_s['nr']; ?></b><strong><?php echo esc_html( $dct_s['name'] ); ?></strong><small><?php echo esc_html( dct_spieler_pos( $dct_s ) . $dct_tore( $dct_s ) ); ?></small><i aria-hidden="true" style="--w:<?php echo esc_attr( round( $dct_s['min'] / $dct_max * 100, 1 ) ); ?>%"></i><em><?php echo esc_html( dct_spieler_zahl( $dct_s['min'], 0 ) ); ?><small><?php echo 1 === $dct_s['min'] ? ' Minute' : ' Minuten'; ?></small></em></a></li>
			<?php endforeach; ?>
		</ol>
		<?php endforeach; ?>
	</section>
	<div class="zeiten__fuss">
		<?php if ( $dct_daten['dazu'] ) : ?><p class="klein"><?php echo esc_html( $dct_daten['dazu'] ); ?></p><?php endif; ?>
		<p class="klein"><?php echo dct_spieler_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
	</div>
</main>
