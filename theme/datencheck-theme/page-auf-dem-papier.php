<?php
/**
 * Seite „Auf dem Papier“: alle Bundesligaspiele danach, wo Gladbach und der Gegner vorher standen, als Bild auf Karopapier.
 * Darunter: was das Stadion gegen die Tabelle ausrichtet, die Spiele gegen Tabellenführer, die größten Irrtümer, drei Geschichten.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_papier_spiele();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="papier">
		<?php
		if ( $dct_alle ) :
			list( $dct_wir, $dct_die, $dct_naechstes ) = dct_papier_start();
			$dct_liste = dct_papier_felder()[ $dct_wir ][ $dct_die ] ?? array();
			$dct_b     = dct_papier_bilanz( $dct_liste );
			$dct_tag   = fn( $p ) => wp_date( 'j. F Y', $p['spiel']['datum'] );
			$dct_komma = fn( $z ) => number_format( $z, 2, ',', '.' );
			?>
		<div class="papier__kopf" data-papier>
			<script type="application/json"><?php echo wp_json_encode( dct_papier_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Der Letzte gegen den Ersten, da ist doch alles klar? ' . number_format( count( $dct_alle ), 0, ',', '.' ) . ' Bundesligaspiele, sortiert danach, wo Gladbach und der Gegner vorher standen.' ); ?></p>
			</header>
			<div class="papier__bild">
				<p class="papier__wie">Jedes Feld ist eine Paarung. Je größer es ist, desto öfter gab es sie, und die Farben zeigen, wie sie ausging.</p>
				<p class="papier__legende"><span class="ist-s">Siege</span> <span class="ist-u">Remis</span> <span class="ist-n">Niederlagen</span></p>
				<p class="papier__oben" aria-hidden="true">Platz des Gegners</p>
				<div class="papier__feld" style="--x:<?php echo (int) $dct_die; ?>;--y:<?php echo (int) $dct_wir; ?>">
					<p class="papier__links" aria-hidden="true">Platz von Gladbach</p>
					<i class="papier__spalte" aria-hidden="true"></i><i class="papier__zeile" aria-hidden="true"></i>
					<?php echo dct_papier_bild(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
					<?php for ( $dct_i = 1; $dct_i <= DCT_PAPIER_PLAETZE; $dct_i++ ) : $dct_k = in_array( $dct_i, array( 1, 5, 10, 15, 18 ), true ) ? ' class="ist-gross"' : ''; ?>
					<b aria-hidden="true"<?php echo $dct_k; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?> style="--i:<?php echo (int) $dct_i; ?>"><?php echo (int) $dct_i; ?></b><b aria-hidden="true"<?php echo $dct_k; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?> style="--j:<?php echo (int) $dct_i; ?>"><?php echo (int) $dct_i; ?></b>
					<?php endfor; ?>
					<svg class="papier__kreis" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="M24 4C11 1 2 11 3 22S15 38 25 36 38 24 36 15 24 2 12 7"/><path d="M24 4C11 1 2 11 3 22S15 38 25 36 38 24 36 15 24 2 12 7"/></svg>
				</div>
			</div>
			<section class="papier__zettel" aria-labelledby="p-wahl">
				<h2 id="p-wahl">Wer gegen wen?</h2>
				<p class="papier__wahl mit-js">
					<?php foreach ( array( 'wir' => array( 'Gladbach auf Platz', $dct_wir ), 'die' => array( 'Gegner auf Platz', $dct_die ) ) as $dct_k => $dct_w ) : ?>
					<label><?php echo esc_html( $dct_w[0] ); ?> <select data-platz="<?php echo esc_attr( $dct_k ); ?>"><?php for ( $dct_i = 1; $dct_i <= DCT_PAPIER_PLAETZE; $dct_i++ ) : ?><option<?php selected( $dct_i, $dct_w[1] ); ?>><?php echo (int) $dct_i; ?></option><?php endfor; ?></select></label>
					<?php endforeach; ?>
				</p>
				<p class="papier__satz" data-zeigt="s"><?php echo esc_html( dct_papier_satz( $dct_wir, $dct_die, $dct_b ) ); ?></p>
				<ol class="papier__liste" data-zeigt="l"><?php echo implode( '', array_map( 'dct_papier_zeile', array_slice( $dct_liste, 0, DCT_PAPIER_KURZ ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
				<p class="papier__zwanzig" data-zeigt="z"><?php echo esc_html( dct_papier_zwanzig( $dct_liste ) ); ?></p>
				<button type="button" class="papier__mehr mit-js" data-mehr<?php echo count( $dct_liste ) > DCT_PAPIER_KURZ ? '' : ' hidden'; ?>><?php echo esc_html( 'Alle ' . dct_zahlwort( count( $dct_liste ) ) . ' zeigen' ); ?></button>
				<?php if ( $dct_naechstes ) : $dct_url = dct_zettel_adresse( dct_zettel_kurz( $dct_naechstes ) ); $dct_text = dct_gegen( $dct_naechstes ) . ' am ' . wp_date( 'j. F', $dct_naechstes['zeit'] ); ?>
				<p class="papier__jetzt"><?php echo esc_html( 'Platz ' . $dct_wir . ' gegen Platz ' . $dct_die . ': So steht es vor dem Spiel ' ); ?><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( $dct_text ) . '</a>' : esc_html( $dct_text ); ?>.</p>
				<?php endif; ?>
				<p class="papier__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
				<p class="papier__status" role="status"></p>
			</section>
			<ul class="papier__proben mit-js"><?php foreach ( dct_papier_proben() as $dct_p ) : ?><li><a href="<?php echo esc_url( $dct_p[0] ); ?>"><?php echo esc_html( $dct_p[1] ); ?></a> <span><?php echo esc_html( $dct_p[2] ); ?></span></li><?php endforeach; ?></ul>
		</div>
			<?php
			$dct_a      = dct_papier_abstand();
			$dct_gleich = abs( $dct_a[0][1] - $dct_a[5][2] ) < 0.1;
						?>
		<section class="papier__stadion" aria-labelledby="p-stadion">
			<div>
				<h2 class="ueberschrift" id="p-stadion">Das Stadion zählt mehr als die Tabelle</h2>
				<p><?php echo esc_html( 'Kam ein Verein, der zehn Plätze oder mehr über Gladbach stand, holte Gladbach zu Hause trotzdem ' . $dct_komma( $dct_a[0][1] ) . ' Punkte pro Spiel. ' . ( $dct_gleich ? 'So viel holte Gladbach auswärts nur gegen Vereine, die mindestens zehn Plätze tiefer standen.' : 'Auswärts waren es selbst bei Vereinen, die zehn Plätze oder mehr unter Gladbach standen, ' . $dct_komma( $dct_a[5][2] ) . '.' ) ); ?></p>
				<p class="klein">Punkte pro Spiel, ein Sieg zählt in jeder Saison drei Punkte.</p>
			</div>
			<div>
				<p class="papier__legende"><span class="ist-s">zu Hause</span> <span class="ist-u">auswärts</span></p>
				<ol class="papier__stufen">
					<?php foreach ( $dct_a as $dct_z ) : ?>
					<li><p><?php echo esc_html( $dct_z[0] ); ?></p><div style="--h:<?php echo esc_attr( (string) round( $dct_z[1] / 3, 4 ) ); ?>;--a:<?php echo esc_attr( (string) round( $dct_z[2] / 3, 4 ) ); ?>"><i></i><b class="ist-a"><span class="screen-reader-text">auswärts </span><?php echo esc_html( $dct_komma( $dct_z[2] ) ); ?></b> <b class="ist-h"><span class="screen-reader-text">zu Hause </span><?php echo esc_html( $dct_komma( $dct_z[1] ) ); ?></b></div></li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
			<?php
			$dct_erste = dct_papier_erste();
			$dct_heim  = array_filter( $dct_erste, fn( $p ) => $p['spiel']['heim'] );
			$dct_h     = dct_papier_bilanz( $dct_heim );
			$dct_siege = array_reverse( array_filter( $dct_erste, fn( $p ) => $p['spiel']['tore'] > $p['spiel']['gegen'] ) );
			$dct_bay   = array_filter( $dct_siege, fn( $p ) => 'Bayern' === $p['spiel']['gegner'] );
			?>
		<section class="papier__erste" aria-labelledby="p-erste">
			<h2 class="ueberschrift" id="p-erste"><?php echo esc_html( $dct_h[0] > $dct_h[2] ? 'Der Tabellenführer verlor in Gladbach öfter, als er gewann' : 'Wenn der Tabellenführer kommt' ); ?></h2>
			<p><?php echo esc_html( dct_mal( count( $dct_heim ), true ) . " kam der Erste zu Gladbach: {$dct_h[0]} Siege, {$dct_h[1]} Remis, {$dct_h[2]} Niederlagen. Dazu kommen " . dct_zahlwort( count( $dct_siege ) - $dct_h[0] ) . ' Siege beim Tabellenführer. ' . count( $dct_bay ) . ' der ' . count( $dct_siege ) . ' Siege gelangen gegen die Bayern.' ); ?></p>
			<p class="papier__legende"><span class="ist-s">Siege</span> <span class="ist-u">Remis</span> <span class="ist-n">Niederlagen</span></p>
			<ol class="papier__kette" aria-hidden="true"><?php foreach ( $dct_heim as $dct_p ) { echo '<li class="ist-' . esc_attr( array( 'n', 'u', 's' )[ 1 + ( $dct_p['spiel']['tore'] <=> $dct_p['spiel']['gegen'] ) ] ) . '"></li>'; } ?></ol>
			<p class="papier__jahre" aria-hidden="true"><span><?php echo esc_html( wp_date( 'Y', reset( $dct_heim )['spiel']['datum'] ) ); ?></span><span>Jedes Kästchen ist ein Heimspiel gegen den Ersten</span><span><?php echo esc_html( wp_date( 'Y', end( $dct_heim )['spiel']['datum'] ) ); ?></span></p>
			<h3><?php echo esc_html( 'Alle ' . count( $dct_siege ) . ' Siege gegen den Ersten' ); ?></h3>
			<ol class="papier__siege">
				<?php foreach ( $dct_siege as $dct_p ) : ?>
				<li><?php echo dct_papier_link( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <span><span class="papier__tag"><?php echo esc_html( wp_date( 'j. F', $dct_p['spiel']['datum'] ) ); ?> </span><?php echo esc_html( wp_date( 'Y', $dct_p['spiel']['datum'] ) . ', als ' . dct_papier_wort( $dct_p['wir'] ) ); ?></span></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="papier__irrtum" aria-labelledby="p-irrtum">
			<h2 class="ueberschrift" id="p-irrtum">Wo sich die Tabelle am meisten irrte</h2>
			<div>
				<?php foreach ( array( array( 'siege', 'Siege von unten', true ), array( 'pleiten', 'Ausgerechnet gegen die', false ) ) as $dct_r ) : ?>
				<section id="<?php echo esc_attr( $dct_r[0] ); ?>" aria-labelledby="p-<?php echo esc_attr( $dct_r[0] ); ?>">
					<h3 id="p-<?php echo esc_attr( $dct_r[0] ); ?>"><?php echo esc_html( $dct_r[1] ); ?></h3>
					<ol>
						<?php foreach ( dct_papier_irrtum( $dct_r[2] ) as $dct_p ) : ?>
						<li><p class="papier__paar"><b><?php echo (int) $dct_p['wir']; ?>.</b> gegen <b><?php echo (int) $dct_p['die']; ?>.</b></p><p><?php echo dct_papier_link( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <span><?php echo esc_html( $dct_tag( $dct_p ) ); ?></span></p></li>
						<?php endforeach; ?>
					</ol>
				</section>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="papier__geschichten" aria-labelledby="p-geschichten">
			<h2 class="ueberschrift" id="p-geschichten">Drei Spiele, die auf dem Papier klar waren</h2>
			<div>
			<?php
			foreach ( array(
				array( 'park2011-daemmerung', '50% 50%', 'Der Letzte schlägt den Ersten', 'Genau einmal hat Gladbach als Letzter den Tabellenführer geschlagen. Am 23. April 2011 kam Dortmund, der spätere Meister, und verlor 0:1. Idrissou traf in der 35. Minute. Eine Woche später gewann Gladbach auch beim Dritten in Hannover 1:0. Am Ende reichte es für die Relegation, und die überstand Gladbach.' ),
				array( 'georg-melches-luft-1969', '50% 50%', 'Zwei Pleiten auf dem Weg zum Titel', 'Im April 1970 war Gladbach Erster und verlor trotzdem dreimal in einer Woche 0:1. Erst am 15. April 1970 beim Zweiten in München, das kann passieren. Dann am 18. April 1970 in Hannover und am 21. April 1970 in Essen, und beide standen auf Platz 16. Neun Tage danach war Gladbach zum ersten Mal Deutscher Meister.' ),
				array( 'boekelberg-eicken-1973', '50% 50%', 'Der Zweite verliert 1:6', 'Am 6. Januar 1968 begann die Rückrunde auf dem Bökelberg. Gladbach war Zweiter, Schalke stand auf Platz 16 und gewann 6:1. Eine Woche später holte Gladbach ein 3:1 in Stuttgart und war wieder Zweiter.' ),
			) as list( $dct_f, $dct_wo, $dct_t, $dct_s ) ) :
				?>
				<article><?php if ( isset( dct_lager()[ $dct_f ] ) ) : ?><figure><?php echo dct_foto_html( $dct_f, 'drittel', $dct_wo ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_f ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?><h3><?php echo esc_html( $dct_t ); ?></h3><p><?php echo dct_mit_spielen( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></article>
			<?php endforeach; ?>
			</div>
		</section>
		<section class="papier__fuss" aria-labelledby="p-quelle">
			<h2 id="p-quelle">Wie wir gezählt haben</h2>
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Es gilt die Tabelle nach dem Spieltag davor. Die ersten fünf Spieltage jeder Saison fehlen, weil die Tabelle da noch wenig sagt, und die drei Jahre in der zweiten Liga auch. 1991/92 hatte die Liga 20 Vereine: Wer damals auf Platz 19 oder 20 stand, steht im Bild bei 18.</p>
			<p class="klein">Die Plätze haben wir aus allen Ergebnissen der Liga selbst gerechnet, Spieltag für Spieltag, mit den Punktabzügen für Dresden 1993/94 und Kaiserslautern 2003/04. <?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spiele sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
