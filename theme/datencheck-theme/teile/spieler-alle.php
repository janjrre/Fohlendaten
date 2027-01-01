<?php
/**
 * Übersicht: alle Profis nach Mannschaftsteil, dahinter eine Säule je Ligaspiel.
 */
defined( 'ABSPATH' ) || exit;
$dct_daten = dct_spieler_daten();
$dct_alle  = $dct_daten['spieler'];
$dct_wie   = dct_spieler_ausgaenge();
$dct_satz  = dct_spieler_spitze();
$dct_vor   = dct_spieler_texte()[''];
$dct_tore  = fn( $s ) => implode( '', array( $s['t'] ? ', ' . dct_menge( $s['t'], 'Tor', 'Tore' ) : '', $s['v'] ? ', ' . dct_menge( $s['v'], 'Vorlage', 'Vorlagen' ) : '' ) );
$dct_noten = dct_spieler_hat( 'note' );
$dct_dann  = dct_spieler_vergleich_url( '' );
$dct_bild  = 'mannschaft-' . dct_spielzeit_von( dct_tag() ); // Mannschaftsfoto der laufenden Saison, wenn es eins mit freier Lizenz gibt
$dct_fort  = array_filter( $dct_daten['ehemalige'], fn( $s ) => $s['bis'] >= ( $dct_daten['spiele'][0][0] ?? '' ) );
?>
<main id="main" class="profis" style="--n:<?php echo count( dct_spieler_liga() ); ?>">
	<header class="titelkopf">
		<h1><?php the_title(); ?></h1>
		<?php if ( $dct_satz ) : ?><p class="titelkopf__fazit"><?php echo esc_html( $dct_satz ); ?></p><?php endif; ?>
		<?php if ( $dct_vor ) : ?><div class="titelkopf__satz"><?php echo wp_kses_post( $dct_vor ); ?></div><?php endif; ?>
		<?php if ( $dct_dann ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_dann ); ?>">Zwei Spieler vergleichen</a></p><?php endif; ?>
	</header>
	<?php if ( dct_lager_foto( $dct_bild ) ) : ?><figure class="profis__bild"><?php echo dct_foto_html( $dct_bild, '(min-width: 84rem) 76rem, 92vw', '', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_bild ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
	<?php if ( ! $dct_alle ) : ?><p class="profis__leer">Die Zahlen zum Kader werden gerade neu ausgezählt. Bald stehen hier wieder alle Spieler.</p><?php else : ?>
	<section class="profis__liste" aria-label="Alle Spieler">
		<p class="trainer__sort mit-js" role="group" aria-label="Reihenfolge"><button type="button" data-sort="teil" aria-pressed="true">Position</button><button type="button" data-sort="min" aria-pressed="false">Minuten</button><?php if ( $dct_noten ) : ?><button type="button" data-sort="note" aria-pressed="false">Note</button><?php else : ?><button type="button" data-sort="tore" aria-pressed="false">Tore</button><?php endif; ?><button type="button" data-sort="alter" aria-pressed="false">Alter</button><button type="button" data-sort="vertrag" aria-pressed="false">Vertrag</button></p>
		<?php if ( $dct_wie ) : ?><p class="klein">Jede Säule ist ein Ligaspiel, links das erste der Saison. Voll heißt 90 Minuten, ein Punkt heißt Tor. Darüber steht, wie das Spiel ausging<?php echo count( dct_spieler_liga() ) > 20 ? ', auf schmalen Bildschirmen als Balken: hoch für Sieg, halb für Remis, flach für Niederlage' : ''; ?>.</p><?php endif; ?>
		<p class="klein" data-hinweis hidden></p>
		<?php foreach ( dct_spieler_teile() as $dct_teil => $dct_liste ) : ?>
		<div class="profis__teil"><h2><?php echo esc_html( 'Torwart' === $dct_teil ? 'Tor' : $dct_teil ); ?></h2><?php echo $dct_wie; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></div>
		<ol>
			<?php foreach ( $dct_liste as $dct_s ) : ?>
			<li data-nr="<?php echo (int) $dct_s['nr']; ?>" data-min="<?php echo (int) $dct_s['min']; ?>" data-tore="<?php echo (int) ( $dct_s['t'] * 100 + $dct_s['v'] ); ?>" data-note="<?php echo esc_attr( $dct_s['note'] && $dct_s['min'] >= DCT_SPIELER_AB ? $dct_s['note'] : 0 ); ?>" data-alter="<?php echo esc_attr( strtr( (string) $dct_s['geboren'], array( '-' => '' ) ) ); ?>" data-jahre="<?php echo (int) dct_spieler_alter( $dct_s ); ?>" data-vertrag="<?php echo (int) substr( (string) $dct_s['vertrag'], 0, 4 ); ?>"><a href="<?php echo esc_url( dct_spieler_url( $dct_s['id'] ) ); ?>"><?php $dct_k = dct_sammel_bild( (string) dct_spieler_gladbacher( $dct_s['id'] ) ); ?><span class="profis__kopf<?php echo $dct_k ? ' hat-bild' : ''; ?>"><?php echo $dct_k; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><b><?php echo (int) $dct_s['nr']; ?></b></span><strong><?php echo esc_html( $dct_s['name'] ); ?></strong><small><?php echo esc_html( dct_spieler_pos( $dct_s ) . $dct_tore( $dct_s ) ); ?></small><?php echo dct_spieler_streifen( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><em><?php echo esc_html( dct_spieler_zahl( $dct_s['min'], 0 ) ); ?><small><?php echo 1 === $dct_s['min'] ? ' Minute' : ' Minuten'; ?></small></em></a></li>
			<?php endforeach; ?>
		</ol>
		<?php endforeach; ?>
	</section>
	<div class="zeiten__fuss">
		<?php if ( $dct_fort ) : ?><p class="klein">Nicht mehr im Kader: <?php echo dct_aufzaehlung( array_map( fn( $s ) => '<a href="' . esc_url( dct_spieler_url( $s['id'] ) ) . '">' . esc_html( dct_spieler_ganz( $s ) ) . '</a> (bis ' . esc_html( wp_date( 'F Y', dct_spieler_zeit( $s['bis'] ) ) ) . ')', array_values( $dct_fort ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>.</p><?php endif; ?>
		<?php if ( $dct_daten['dazu'] ) : ?><p class="klein"><?php echo esc_html( $dct_daten['dazu'] ); ?></p><?php endif; ?>
		<p class="klein"><?php echo dct_spieler_quelle() . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
	</div>
	<?php endif; ?>
</main>
