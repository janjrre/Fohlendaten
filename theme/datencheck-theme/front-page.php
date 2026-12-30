<?php
/**
 * Startseite: Aufmacher, nächstes Spiel, neue Beiträge, Geschichten aus der Kull, Saison in einer Kurve.
 */
defined( 'ABSPATH' ) || exit;

get_header();

$dct_kat  = get_category_by_slug( 'kull' );
$dct_ohne = $dct_kat ? array( $dct_kat->term_id ) : array();

// Ein oben gehaltener Beitrag gewinnt, sonst der neueste, der keine Geschichte ist.
$dct_oben = get_option( 'sticky_posts' );
$dct_oben = $dct_oben ? dct_beitraege( array( 'numberposts' => 1, 'post__in' => $dct_oben ) ) : array();
$dct_oben = $dct_oben ?: dct_beitraege( array( 'numberposts' => 1, 'category__not_in' => $dct_ohne ) );
$dct_oben = $dct_oben ? $dct_oben[0] : null;
$dct_neu  = dct_beitraege( array( 'numberposts' => 5, 'category__not_in' => $dct_ohne, 'post__not_in' => $dct_oben ? array( $dct_oben->ID ) : array() ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams

$dct_kull = $dct_kat ? dct_beitraege( array( 'numberposts' => 7, 'category' => $dct_kat->term_id ) ) : array();
if ( $dct_oben ) {
	$dct_kull = array_values( array_filter( $dct_kull, fn( $p ) => $p->ID !== $dct_oben->ID ) );
}
// Die hervorgehobene Geschichte bekommt die große Kachel, sonst die neueste.
usort( $dct_kull, fn( $a, $b ) => ( dct_feld( $b, 'gross' ) !== '' ) <=> ( dct_feld( $a, 'gross' ) !== '' ) );

// Der neueste Beitrag mit einer Kurve über die Saison.
$dct_kurve = null;
foreach ( array_merge( $dct_oben ? array( $dct_oben ) : array(), $dct_neu ) as $dct_p ) {
	$dct_g = dct_feld( $dct_p, 'treppe_2' ) !== '' ? dct_grafik( $dct_p ) : null;
	if ( $dct_g && 'verlauf' === $dct_g[0] ) {
		$dct_kurve = array( $dct_p, $dct_g[1] );
		break;
	}
}
?>
<main id="main">
	<?php if ( $dct_oben ) : ?>
		<?php dct_aufmacher( $dct_oben ); ?>
	<?php else : ?>
		<section class="aufmacher aufmacher--leer"><div class="aufmacher__innen"><div class="aufmacher__text"><h1>Hier geht es bald los</h1><p class="aufmacher__vor"><?php bloginfo( 'description' ); ?></p></div></div></section>
	<?php endif; ?>

	<?php dct_spielbereich(); ?>

	<?php if ( $dct_neu ) : ?>
		<?php $dct_form = array( 1 => '', 2 => ' neu--paar', 3 => ' neu--spitze neu--drei' )[ count( $dct_neu ) ] ?? ' neu--spitze'; ?>
		<section class="neu<?php echo esc_attr( $dct_form ); ?>" style="--n:<?php echo count( $dct_neu ) - 1; ?>" aria-labelledby="neu-titel">
			<h2 class="ueberschrift" id="neu-titel">Neu im Blog</h2>
			<?php
			foreach ( $dct_neu as $dct_i => $dct_p ) {
				dct_zeile( $dct_p, 'h3', false, $dct_form && ( ! $dct_i || count( $dct_neu ) === 2 ) ? 'spitze' : 'klein' );
			}
			dct_fotozeile( $dct_neu );
			?>
		</section>
	<?php endif; ?>

	<?php echo dct_raetsel_hinweis(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>

	<?php if ( $dct_kull ) : ?>
		<section class="kull" aria-labelledby="kull-titel">
			<div class="kull__innen">
				<h2 class="ueberschrift" id="kull-titel"><a href="<?php echo esc_url( get_category_link( $dct_kat ) ); ?>">Aus der Kull</a></h2>
				<p class="kull__text">„De Kull“ hieß bei den Leuten die Kiesgrube, in der später der Bökelberg stand. Hier stehen die Geschichten von dort.</p>
				<?php dct_zeitstrahl(); ?>
				<?php echo dct_kalenderblatt(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<div class="kacheln<?php echo count( $dct_kull ) < 3 ? ' kacheln--wenige' : ''; ?>">
					<?php
					foreach ( $dct_kull as $dct_i => $dct_p ) {
						dct_kachel( $dct_p, 0 === $dct_i, 'h3', in_array( count( $dct_kull ), array( 4, 5, 8 ), true ) ? 'halb' : 'mittel' );
					}
					?>
				</div>
				<?php echo dct_quiz_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<?php dct_fotozeile( $dct_kull ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php echo dct_rechner_hinweis( 'h2', 'hell' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>

	<?php if ( $dct_kurve ) : ?>
		<section class="kurve" aria-labelledby="kurve-titel">
			<div class="kurve__text">
				<h2 class="ueberschrift" id="kurve-titel">Die Saison in einer Kurve</h2>
				<p><?php echo esc_html( dct_kurztext( $dct_kurve[0] ) ); ?></p>
				<p><a class="pfeil" href="<?php echo esc_url( get_permalink( $dct_kurve[0] ) ); ?>">Zum Datencheck</a></p>
			</div>
			<div class="kurve__grafik"><?php echo $dct_kurve[1]; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Grafik escaped ?></div>
		</section>
	<?php endif; ?>

	<?php echo dct_spielarchiv_hinweis(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>

	<?php echo dct_stoebern_reihe(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>

	<?php if ( dct_newsletter_bereit() ) : ?>
		<div class="anmelden"><?php echo dcw_nl_formular(); // phpcs:ignore WordPress.Security.EscapeOutput -- im Plugin escaped ?></div>
	<?php endif; ?>
</main>
<?php
get_footer();
