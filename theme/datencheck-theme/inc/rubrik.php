<?php
/**
 * Übersicht einer Rubrik: der neueste Beitrag groß mit Foto, die übrigen als Karten. Vorberichte und Gegner-Analysen zeigen
 * dazu, gegen wen es als Nächstes geht.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Der große Beitrag am Anfang: Foto bis an den Rand, darüber die Tafel mit dem Titel.
 */
function dct_auftritt( $post ) {
	$foto  = dct_foto( $post );
	$titel = dct_grosstitel( $post );
	?>
	<article class="auftritt">
		<div class="auftritt__bild"><?php echo dct_bild( $post, 'gross', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
		<div class="auftritt__tafel">
			<h2 style="--wort:<?php echo (int) $titel[1]; ?>"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo $titel[0]; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></a></h2>
			<p><?php echo esc_html( dct_kurztext( $post ) ); ?></p>
			<p class="meta"><?php echo dct_metasatz( $post, false ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		</div>
		<?php if ( $foto ) : ?><p class="bildtext"><?php echo dct_im_bild( $foto[0], $post ) . dct_nachweis( $foto[0], false ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
	</article>
	<?php
}

/**
 * Wie viele Karten halb so breit wie die Seite sind, der Rest steht zu dritt. So bleibt keine Reihe unvollständig.
 */
function dct_mosaik_halbe( $zahl ) {
	return $zahl < 2 ? $zahl : array( 0, 4, 2 )[ $zahl % 3 ];
}

function dct_mosaik( $liste ) {
	$halbe = dct_mosaik_halbe( count( $liste ) );
	echo '<div class="mosaik' . ( 1 === count( $liste ) ? ' mosaik--1' : '' ) . '">';
	foreach ( $liste as $i => $p ) {
		// Die breiten Karten stehen oben, bei sieben Beiträgen zwei oben und zwei unten.
		$breit = $i < min( 2, $halbe ) || ( 4 === $halbe && $i >= count( $liste ) - 2 );
		dct_zeile( $p, 'h2', true, $breit ? 'halb-breit' : 'mittel-breit' );
	}
	echo '</div>';
}

/**
 * Die nächsten Gegner aus der Liga mit Gladbachs Bilanz seit 1965.
 */
function dct_gegner_band() {
	$html = '';
	$zahl = 0;
	foreach ( dct_zettel_kommende() as $s ) {
		$name = dct_gegner_heute( dct_archiv_verein( $s['gegner'] ) ?: $s['gegner'] );
		$alle = dct_duell_vereine()[ $name ] ?? array();
		$url  = $s['pokal'] ? '' : dct_duell_url( $s['gegner'] );
		if ( ! $alle || ! $url || str_contains( $html, 'href="' . esc_url( $url ) . '"' ) ) {
			continue;
		}
		$b     = dct_bilanz( $alle );
		$html .= '<li><p>' . esc_html( ( $s['offen'] ? '' : wp_date( 'D, ', $s['zeit'] ) ) . wp_date( 'j. F', $s['zeit'] ) . ( $s['heim'] ? ', zu Hause' : ', auswärts' ) ) . '</p>'
			. '<h3><a href="' . esc_url( $url ) . '">' . esc_html( $s['gegner'] ) . '</a></h3>'
			. '<div class="gegnerband__balken" aria-hidden="true">' . dct_bilanz_balken( $b, true ) . '</div>'
			. '<p class="klein">' . esc_html( dct_menge( $b[0], 'Sieg', 'Siege' ) . ', ' . $b[1] . ' Remis, ' . dct_menge( $b[2], 'Niederlage', 'Niederlagen' ) ) . '</p></li>';
		if ( ++$zahl === 4 ) {
			break;
		}
	}
	return $zahl > 1 ? '<section class="gegnerband" aria-labelledby="gegnerband-titel" style="--n:' . $zahl . '"><h2 id="gegnerband-titel">Die nächsten Gegner</h2><p class="unterzeile">So oft hat Gladbach in der Bundesliga gegen sie gewonnen und verloren.</p><ol>' . $html . '</ol></section>' : '';
}

/**
 * Bei Vorberichten und Gegner-Analysen steht der Beitrag zum nächsten Gegner vorn, auch wenn ein anderer neuer ist.
 */
function dct_rubrik_ordnen( $liste ) {
	$n = is_category( array( 'vorbericht', 'gegner' ) ) ? dct_naechstes_spiel() : null;
	if ( ! $n || ! $liste ) {
		return $liste;
	}
	$muster = '/(?<!\pL)' . preg_quote( dct_gegner_heute( dct_archiv_verein( $n['gegner'] ) ?: $n['gegner'] ), '/' ) . '(?!\pL)/u';
	$passt  = array_filter( $liste, fn( $p ) => preg_match( $muster, html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) ) );
	$erster = $passt ? array_key_first( $passt ) : 0;
	return array_merge( array( $liste[ $erster ] ), array_values( array_diff_key( $liste, array( $erster => 1 ) ) ) );
}

/**
 * Alles unter dem Kopf der Rubrik.
 */
function dct_rubrikseite( $liste ) {
	$liste = is_paged() ? $liste : dct_rubrik_ordnen( $liste );
	$erste = is_paged() ? null : array_shift( $liste );
	if ( $erste ) {
		dct_auftritt( $erste );
	} elseif ( ! is_paged() ) {
		echo '<p class="rubrikseite__leer">Hier gibt es noch nichts zu lesen. Für Gladbach geht es so weiter:</p>';
	}
	if ( is_category( 'vorbericht' ) && ! is_paged() ) {
		dct_spielbereich();
	}
	if ( is_category( 'gegner' ) && ! is_paged() ) {
		echo dct_gegner_band(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
	}
	if ( $liste ) {
		echo '<div class="rubrikseite__liste">';
		dct_mosaik( $liste );
		dct_fotozeile( $liste );
		the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'Neuere', 'next_text' => 'Ältere' ) );
		echo '</div>';
	}
}
