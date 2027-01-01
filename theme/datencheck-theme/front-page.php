<?php
/**
 * Startseite in zwei Teilen. Erst das Aktuelle: Aufmacher, nächstes Spiel, Transfers, neue Beiträge, Gladbachs Lage, Fans.
 * Dann das Gladbach-Archiv: Gesichter und Zahlen, sechs Kacheln, Geschichten aus der Kull, Rätsel. Ganz unten die Nachweise aller Fotos.
 */
defined( 'ABSPATH' ) || exit;

get_header();

$dct_kat  = dct_kategorie( 'kull' );
$dct_ohne = $dct_kat ? array( $dct_kat->term_id ) : array();

// Ein oben gehaltener Beitrag gewinnt, sonst der neueste, der keine Geschichte ist.
$dct_oben = get_option( 'sticky_posts' );
$dct_oben = $dct_oben ? dct_beitraege( array( 'numberposts' => 1, 'post__in' => $dct_oben ) ) : array();
$dct_oben = $dct_oben ?: dct_beitraege( array( 'numberposts' => 1, 'category__not_in' => $dct_ohne ) );
$dct_oben = $dct_oben ? $dct_oben[0] : null;
// Die Fans haben weiter unten ihre eigene Reihe.
$dct_schal = dct_kategorie( 'fans' );
$dct_fans  = array_slice( array_values( array_filter( $dct_schal ? dct_fans_beitraege() : array(), fn( $p ) => ! $dct_oben || $p->ID !== $dct_oben->ID ) ), 0, 3 );
$dct_neu   = dct_beitraege( array( 'numberposts' => 5, 'category__not_in' => array_merge( $dct_ohne, $dct_schal ? array( $dct_schal->term_id ) : array() ), 'post__not_in' => $dct_oben ? array( $dct_oben->ID ) : array() ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams

$dct_kull = $dct_kat ? dct_beitraege( array( 'numberposts' => 9, 'category' => $dct_kat->term_id ) ) : array();
// Was schon ganz oben oder im Kalenderblatt steht, kommt nicht noch einmal als Kachel.
$dct_blatt = dct_tag_finden()['geschichte'][0] ?? null;
$dct_kull  = array_slice( array_values( array_filter( $dct_kull, fn( $p ) => ( ! $dct_oben || $p->ID !== $dct_oben->ID ) && ( ! $dct_blatt || $p->ID !== $dct_blatt->ID ) ) ), 0, 5 );
// Die hervorgehobene Geschichte bekommt die große Kachel, sonst die neueste. Die anderen stehen in der Reihenfolge der Jahre.
usort( $dct_kull, fn( $a, $b ) => ( dct_feld( $b, 'gross' ) !== '' ) <=> ( dct_feld( $a, 'gross' ) !== '' ) );
$dct_rest = array_slice( $dct_kull, 1 );
usort( $dct_rest, fn( $a, $b ) => array( dct_jahr( $a ), dct_monat( $a ) ) <=> array( dct_jahr( $b ), dct_monat( $b ) ) );
$dct_kull = array_merge( array_slice( $dct_kull, 0, 1 ), $dct_rest );
?>
<main id="main">
	<?php if ( $dct_oben ) : ?>
		<?php dct_aufmacher( $dct_oben ); ?>
	<?php else : ?>
		<section class="aufmacher aufmacher--leer"><div class="aufmacher__innen"><div class="aufmacher__text"><h1>Hier geht es bald los</h1><p class="aufmacher__vor"><?php bloginfo( 'description' ); ?></p></div></div></section>
	<?php endif; ?>

	<?php dct_spielbereich(); ?>

	<?php echo dct_transfers_hinweis(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>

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

	<?php echo dct_lage(); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>

	<?php $dct_fans ? dct_fans_reihe( $dct_fans, dct_schal( 'h2', 'Fans', get_category_link( $dct_schal ), 'fans-titel' ), 'fans-titel' ) : null; ?>

	<?php echo dct_archiv_auftakt(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>

	<?php echo dct_stoebern_reihe(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>

	<?php if ( $dct_kull ) : ?>
		<section class="kull" aria-labelledby="kull-titel">
			<div class="kull__innen">
				<div class="kull__oben">
					<div>
						<h2 class="ueberschrift" id="kull-titel"><a href="<?php echo esc_url( get_category_link( $dct_kat ) ); ?>">Aus der Kull</a></h2>
						<p class="kull__text">„De Kull“ hieß bei den Leuten die Kiesgrube, in der später der Bökelberg stand, bis 2004 das Stadion von Borussia Mönchengladbach. Hier stehen die Geschichten von dort.</p>
					</div>
					<?php echo dct_kalenderblatt(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</div>
				<div class="kacheln<?php echo count( $dct_kull ) < 3 ? ' kacheln--wenige' : ''; ?>">
					<?php
					foreach ( $dct_kull as $dct_i => $dct_p ) {
						dct_kachel( $dct_p, 0 === $dct_i, 'h3', dct_kachel_form( $dct_i, count( $dct_kull ) ) );
					}
					?>
				</div>
				<?php echo dct_quiz_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<?php dct_fotozeile( $dct_kull ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php echo dct_raetsel_hinweis(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>

	<?php if ( dct_newsletter_bereit() ) : ?>
		<div class="anmelden"><?php echo dcw_nl_formular(); // phpcs:ignore WordPress.Security.EscapeOutput -- im Plugin escaped ?></div>
	<?php endif; ?>

	<?php ob_start(); dct_fotozeile_zu( array(), true ); $dct_fotos = ob_get_clean(); ?>
	<?php if ( '' !== $dct_fotos ) : ?><div class="start__fotos"><?php echo $dct_fotos; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div><?php endif; ?>
</main>
<?php
get_footer();
