<?php
/**
 * Seite „Vergleich“: zwei Spieler nebeneinander. Wer gemeint ist, steht in der Adresse: ?a=dirk-dorn&b=finn-farn.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_alle = dct_spieler_daten()['spieler'];
$dct_zwei = $dct_alle ? dct_spieler_zwei() : array();
$dct_zeilen = $dct_zwei ? dct_spieler_zeilen( $dct_zwei[0], $dct_zwei[1] ) : array();
$dct_kurz = array_values( array_filter( $dct_zwei, fn( $s ) => $s['min'] < DCT_SPIELER_AB ) );
$dct_paare = array_filter( dct_spieler_paare(), fn( $p ) => array_diff( array_column( $p, 'id' ), array_column( $dct_zwei, 'id' ) ) );
if ( count( $dct_paare ) > 1 && count( $dct_paare ) % 2 ) {
	// Die Liste steht in zwei Spalten. Bei ungerader Zahl fehlt das Paar, das am wenigsten gespielt hat.
	$dct_minuten = array_map( fn( $p ) => array_sum( array_column( $p, 'min' ) ), $dct_paare );
	unset( $dct_paare[ array_search( min( $dct_minuten ), $dct_minuten, true ) ] );
}
// Ist die Seite selbst noch ein Entwurf, gibt es keine Links und auch keine Überschrift dafür.
$dct_wege    = dct_wege( array_map( fn( $p ) => array( dct_spieler_vergleich_url( $p[0]['id'], $p[1]['id'] ), $p[0]['name'] . ' und ' . $p[1]['name'] ), array_values( $dct_paare ) ) );
$dct_wertung = (bool) dct_spieler_gewertet( $dct_zeilen );
$dct_fett    = (bool) array_filter( array_merge( array(), ...array_map( fn( $l ) => array_column( $l, 5 ), array_values( $dct_zeilen ) ) ) );
$dct_eine    = $dct_zwei && $dct_zwei[0]['gruppe'] === $dct_zwei[1]['gruppe'];
?>
<main id="main" class="zweikampf">
	<header class="titelkopf zweikampf__kopf">
		<h1><?php the_title(); ?></h1>
		<p class="titelkopf__satz">Wähl zwei Spieler. Der längere Balken gehört zum höheren Wert<?php echo $dct_fett ? ', fett steht der bessere' : ''; ?>.</p>
		<?php if ( $dct_zwei ) : ?>
		<form action="<?php echo esc_url( (string) get_permalink() ); ?>" method="get" class="ist-flink">
			<?php foreach ( array( 'a' => 'Erster Spieler', 'b' => 'Zweiter Spieler' ) as $dct_k => $dct_t ) : $dct_s = $dct_zwei[ 'a' === $dct_k ? 0 : 1 ]; ?>
			<div>
				<label for="w-<?php echo esc_attr( $dct_k ); ?>" class="screen-reader-text"><?php echo esc_html( $dct_t ); ?></label>
				<select id="w-<?php echo esc_attr( $dct_k ); ?>" name="<?php echo esc_attr( $dct_k ); ?>">
					<?php foreach ( dct_spieler_teile() as $dct_teil => $dct_namen ) : ?><optgroup label="<?php echo esc_attr( $dct_teil ); ?>"><?php foreach ( $dct_namen as $dct_n ) : ?><option value="<?php echo esc_attr( $dct_n['id'] ); ?>"<?php selected( $dct_n['id'], $dct_s['id'] ); ?>><?php echo esc_html( $dct_n['name'] ); ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
				</select>
			</div>
			<?php endforeach; ?>
			<button type="submit" class="knopf">Vergleichen</button>
		</form>
		<?php endif; ?>
	</header>
	<?php if ( $dct_zwei ) : ?>
	<section class="zweikampf__werte" aria-labelledby="z-wer">
		<h2 class="screen-reader-text" id="z-wer"><?php echo esc_html( $dct_zwei[0]['name'] . ' und ' . $dct_zwei[1]['name'] ); ?></h2>
		<div class="zweikampf__namen">
			<?php foreach ( $dct_zwei as $dct_s ) : ?><p><b aria-hidden="true">Nr. <?php echo (int) $dct_s['nr']; ?></b> <a href="<?php echo esc_url( dct_spieler_url( $dct_s['id'] ) ); ?>"><?php echo esc_html( dct_spieler_nachname( $dct_s ) ); ?></a> <small><?php echo esc_html( dct_spieler_pos( $dct_s ) ) . ( dct_spieler_alter( $dct_s ) ? ', <span class="fest">' . (int) dct_spieler_alter( $dct_s ) . ' Jahre</span>' : '' ); ?></small></p><?php endforeach; ?>
			<div class="zweikampf__urteil"><p data-urteil><?php echo esc_html( dct_spieler_urteil( $dct_zwei[0], $dct_zwei[1], $dct_zeilen ) ); ?></p><?php echo dct_spieler_strich( $dct_zeilen ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
		</div>
		<?php if ( $dct_kurz && $dct_wertung ) : ?><p class="unterzeile"><?php echo esc_html( implode( ' und ', array_map( fn( $s ) => dct_spieler_ganz( $s ) . ' (' . dct_menge( $s['min'], 'Minute', 'Minuten' ) . ')', $dct_kurz ) ) . ( 1 === count( $dct_kurz ) ? ' hat' : ' haben' ) . ' noch wenig gespielt. Da reicht ein guter Tag, um die Werte zu drehen.' ); ?></p><?php endif; ?>
		<?php if ( ! $dct_eine && $dct_wertung ) : ?><p class="unterzeile">Die beiden spielen auf verschiedenen Positionen und haben verschiedene Aufgaben. Wer vorn spielt, schießt öfter, wer hinten spielt, erobert mehr Bälle.</p><?php endif; ?>
		<?php
		// Bei drei Tabellen steht die längste allein: die erste links, die zweite rechts.
		$dct_lang    = array_map( 'count', array_values( $dct_zeilen ) );
		$dct_rechts  = 3 === count( $dct_lang ) && $dct_lang[1] > $dct_lang[0];
		$dct_spalten = 3 === count( $dct_lang ) && ! $dct_rechts ? array( array_slice( $dct_zeilen, 0, 1, true ), array_slice( $dct_zeilen, 1, null, true ) ) : array_chunk( $dct_zeilen, 2, true );
		?>
		<div class="zweikampf__spalten<?php echo $dct_rechts ? ' ist-drei' : ''; ?>">
		<?php foreach ( $dct_spalten as $dct_spalte ) : ?>
		<div>
		<?php foreach ( $dct_spalte as $dct_titel => $dct_liste ) : ?>
		<table class="gegenueber">
			<caption><?php echo esc_html( $dct_titel ); ?><?php if ( ! in_array( $dct_titel, array( 'Diese Saison in der Bundesliga', 'Alle Jahre in der Bundesliga' ), true ) ) : ?> <small>je 90 Minuten</small><?php endif; ?></caption>
			<thead><tr><th scope="col"><?php echo esc_html( dct_spieler_nachname( $dct_zwei[0] ) ); ?></th><th scope="col"><span class="screen-reader-text">Wert</span></th><th scope="col"><?php echo esc_html( dct_spieler_nachname( $dct_zwei[1] ) ); ?></th></tr></thead>
			<tbody>
				<?php
				foreach ( $dct_liste as $dct_z ) :
					// Steht links und rechts dieselbe Zahl, sind auch die Balken gleich lang: 1,72 und 1,68 heißen beide „1,7“.
					$dct_z[2] = $dct_z[3] === $dct_z[4] ? $dct_z[1] : $dct_z[2];
					$dct_hoch = max( 0.0001, (float) $dct_z[1], (float) $dct_z[2] );
					?>
				<tr>
					<?php foreach ( array( 1, 2 ) as $dct_i ) : ?>
					<?php if ( 2 === $dct_i ) : ?><th scope="row"><?php echo esc_html( $dct_z[0] ); ?><?php if ( ! empty( $dct_z[6] ) ) : ?> <small>weniger ist besser</small><?php endif; ?></th><?php endif; ?>
					<td class="<?php echo ( 1 === $dct_i ? -1 : 1 ) === $dct_z[5] ? 'ist-besser' : ''; ?>"><b><?php echo esc_html( $dct_z[ $dct_i + 2 ] ); ?></b><i aria-hidden="true" style="--w:<?php echo esc_attr( round( max( 0, (float) $dct_z[ $dct_i ] ) / $dct_hoch * 100, 1 ) ); ?>%"></i></td>
					<?php endforeach; ?>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php endforeach; ?>
		</div>
		<?php endforeach; ?>
		</div>
		<p><button type="button" class="archiv__leeren" data-bild data-saison="<?php echo esc_attr( dct_spieler_daten()['saison'] ); ?>" hidden>Als Bild teilen</button></p>
	</section>
	<?php if ( $dct_wege ) : ?>
	<section class="zweikampf__paare" aria-labelledby="z-paare">
		<h2 class="ueberschrift" id="z-paare">Andere Duelle im Kader</h2>
		<?php echo $dct_wege; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section>
	<?php endif; ?>
	<div class="zeiten__fuss">
		<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
		<p class="klein"><?php echo dct_spieler_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
	</div>
	<?php endif; ?>
</main>
<?php
get_footer();
