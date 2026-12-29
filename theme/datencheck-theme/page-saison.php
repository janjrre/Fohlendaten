<?php
/**
 * Seite „Saison“: alle Spiele von Gladbach und die Tabelle, jede Stunde neu geholt.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_d = dct_saison();
$dct_gespielt = array_reverse( array_filter( $dct_d['spiele'] ?? array(), fn( $s ) => $s['tore'] ) );
$dct_bald     = array_slice( array_filter( $dct_d['spiele'] ?? array(), fn( $s ) => ! $s['tore'] && $s['zeit'] > time() - 2 * HOUR_IN_SECONDS ), 0, 5 );

$dct_reihe = function ( $s, $offen ) {
	$paarung = $s['heim'] ? 'Gladbach – ' . $s['gegner'] : $s['gegner'] . ' – Gladbach';
	$a       = $offen ? null : dct_ausgang( $s );
	printf(
		'<li%s><time datetime="%s">%s</time><span><b>%s</b><small>%s</small></span><i>%s</i></li>',
		$a ? ' class="ist-' . esc_attr( strtolower( $a[0] ) ) . '"' : '',
		esc_attr( wp_date( 'c', $s['zeit'] ) ),
		esc_html( wp_date( 'j.n.', $s['zeit'] ) ),
		esc_html( $paarung ),
		esc_html( ( $s['pokal'] ? 'DFB-Pokal, ' : '' ) . $s['runde'] . ( $offen ? ( $s['fest'] ?? true ? wp_date( ', l, G:i', $s['zeit'] ) . ' Uhr' : ', genauer Termin noch offen' ) : '' ) ),
		$a ? '<b title="' . esc_attr( $a[1] ) . '">' . esc_html( $a[0] ) . '</b> ' . esc_html( $s['tore'][0] . ':' . $s['tore'][1] ) : ''
	);
};
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="saison">
		<header class="liste__kopf">
			<h1><?php the_title(); ?><?php if ( $dct_d ) : ?> <span><?php echo esc_html( $dct_d['jahr'] . '/' . substr( (string) ( $dct_d['jahr'] + 1 ), 2 ) ); ?></span><?php endif; ?></h1>
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="vor"><?php the_content(); ?></div><?php endif; ?>
		</header>
		<?php if ( $dct_d ) : ?>
			<div class="saison__raster">
				<div>
				<section aria-labelledby="s-tabelle">
					<h2 class="ueberschrift" id="s-tabelle">Tabelle</h2>
					<?php echo dct_tabelle_html( $dct_d, 1, 18, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</section>
					<?php if ( $dct_bald ) : ?>
						<section aria-labelledby="s-bald">
							<h2 class="ueberschrift" id="s-bald">Die nächsten Spiele</h2>
							<ol class="spiele"><?php foreach ( $dct_bald as $dct_s ) { $dct_reihe( $dct_s, true ); } ?></ol>
						</section>
					<?php endif; ?>
				</div>
				<div>
					<?php if ( $dct_gespielt ) : ?>
						<section aria-labelledby="s-ergebnisse">
							<h2 class="ueberschrift" id="s-ergebnisse">Ergebnisse</h2>
							<ol class="spiele" reversed><?php foreach ( $dct_gespielt as $dct_s ) { $dct_reihe( $dct_s, false ); } ?></ol>
						</section>
					<?php endif; ?>
				</div>
			</div>
			<p class="klein saison__stand"><?php echo dct_saison_stand( $dct_d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>. Lizenz: <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL 1.0</a>. Spätere Termine stehen hier, sobald sie näher rücken.</p>
		<?php else : ?>
			<p class="vor">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
