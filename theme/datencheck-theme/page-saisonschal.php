<?php
/**
 * Seite „Der Saisonschal“: ein Schal groß mit jedem Spiel, die auffälligsten, alle nebeneinander und eine Anleitung zum Nachstricken.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle  = dct_schal_saisons();
$dct_jahr  = $dct_alle ? (int) dct_schal_gewaehlt() : 0;
$dct_reihe = array_keys( $dct_alle );
while ( have_posts() ) :
	the_post();
	$dct_foto = dct_foto( get_post() );
	?>
	<main id="main" class="strick">
		<?php
		if ( $dct_jahr ) :
			$dct_name   = dct_zeit_name( $dct_jahr );
			$dct_spiele = $dct_alle[ $dct_jahr ];
			$dct_w      = dct_schal_werte( $dct_spiele );
			$dct_da     = max( $dct_w['s'], $dct_w['u'], $dct_w['n'] );
			$dct_offen  = dct_schal_laeuft( $dct_jahr );
			$dct_weg    = $dct_offen ? dct_seite_url( 'saison' ) : dct_spielzeit_url( $dct_jahr );
			?>
		<header class="titelkopf trainer__kopf<?php echo $dct_foto ? ' hat-foto' : ''; ?>">
			<div class="trainer__text">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__fazit">Ein Streifen für jedes Ligaspiel. Grün ist ein Sieg, Grau ein Remis, Schwarz eine Niederlage.</p>
				<p class="titelkopf__satz">So sehen Gladbachs Saisons seit <?php echo (int) $dct_reihe[0]; ?> aus, wenn man sie strickt. Such dir einen Schal aus, teil ihn oder strick ihn nach.</p>
			</div>
			<?php if ( $dct_foto ) : ?>
				<figure class="trainer__foto"><?php echo dct_foto_html( $dct_foto[0], 'halb-breit', $dct_foto[1], true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption></figure>
			<?php endif; ?>
		</header>
		<section class="strick__buehne" id="schal" aria-labelledby="s-saison" data-name="<?php echo esc_attr( $dct_name ); ?>" data-bilanz="<?php echo esc_attr( dct_schal_bilanz( $dct_w ) ); ?>">
			<div class="strick__text">
				<div class="strick__wahl mit-js">
					<button type="button" data-schritt="-1" aria-label="Eine Saison zurück"><i class="winkel winkel--links"></i></button>
					<select aria-label="Saison" autocomplete="off"><?php foreach ( array_reverse( $dct_reihe ) as $dct_j ) : ?><option value="<?php echo esc_url( dct_schal_url( $dct_j ) ); ?>"<?php selected( $dct_j, $dct_jahr ); ?>><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></option><?php endforeach; ?></select>
					<button type="button" data-schritt="1" aria-label="Eine Saison weiter"><i class="winkel"></i></button>
				</div>
				<div data-neu="text">
					<h2 id="s-saison"><?php echo str_replace( '/', '/<wbr>', esc_html( $dct_name ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped, nur eine Umbruchstelle dazu ?></h2>
					<p class="strick__rang"><?php echo esc_html( dct_schal_satz( $dct_jahr, $dct_spiele ) ); ?></p>
					<ul class="strick__wolle">
						<?php foreach ( array( 's' => array( 'Sieg', 'Siege' ), 'u' => array( 'Remis', 'Remis' ), 'n' => array( 'Niederlage', 'Niederlagen' ) ) as $dct_art => $dct_wort ) : ?>
						<li class="ist-<?php echo esc_attr( $dct_art ); ?>"><?php echo dct_schal_knaeuel( $dct_w[ $dct_art ] / $dct_da ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><b><?php echo (int) $dct_w[ $dct_art ]; ?></b> <span><?php echo esc_html( $dct_wort[ 1 === $dct_w[ $dct_art ] ? 0 : 1 ] ); ?></span><?php if ( $dct_w['lang'][ $dct_art ] > 1 ) : ?> <small><?php echo esc_html( 'höchstens ' . dct_zahlwort( $dct_w['lang'][ $dct_art ] ) . ' hintereinander' ); ?></small><?php endif; ?></li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $dct_weg ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_weg ); ?>"><?php echo esc_html( $dct_offen ? 'Zur laufenden Saison' : 'Alles zur Saison ' . $dct_name ); ?></a></p><?php endif; ?>
				</div>
				<p class="strick__knoepfe mit-js"><button type="button" class="knopf" data-bild>Als Bild teilen</button> <button type="button" data-hintergrund>Als Handy-Hintergrund</button></p>
				<p class="screen-reader-text" role="status" data-ansage></p>
			</div>
			<div class="strick__bild" data-neu="bild">
				<?php echo dct_schal_liste( $dct_jahr, $dct_spiele ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<?php echo $dct_offen ? dct_schal_nadel( end( $dct_spiele )['art'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			</div>
		</section>
			<?php $dct_oben = dct_schal_besondere(); ?>
			<?php if ( $dct_oben ) : ?>
		<section class="strick__besondere" aria-labelledby="s-besondere">
			<h2 class="ueberschrift" id="s-besondere"><?php echo esc_html( 'Der grünste Schal ist von ' . dct_zeit_name( $dct_oben[0][0] ) ); ?></h2>
			<ol>
				<?php foreach ( $dct_oben as list( $dct_j, $dct_titel, $dct_text ) ) : ?>
				<li><h3><a href="<?php echo esc_url( dct_schal_url( $dct_j ) ); ?>" data-schal><?php echo esc_html( $dct_titel ); ?><span><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></span></a></h3><div class="strick__quer"><?php echo dct_schal_svg( $dct_alle[ $dct_j ], true ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div><p><?php echo esc_html( $dct_text ); ?></p></li>
				<?php endforeach; ?>
			</ol>
		</section>
			<?php endif; ?>
		<section class="strick__wand" id="alle" aria-labelledby="s-alle">
			<h2 class="ueberschrift" id="s-alle"><?php echo esc_html( 'Alle ' . count( $dct_alle ) . ' Schals' ); ?></h2>
			<p class="unterzeile">Oben das erste Spiel, unten das letzte. Grün ist ein Sieg, Grau ein Remis, Schwarz eine Niederlage. Tipp auf einen, dann hängt er groß da.</p>
			<div>
				<?php
				$dct_jahrzehnte = array();
				foreach ( $dct_alle as $dct_j => $dct_s ) {
					$dct_jahrzehnte[ intdiv( $dct_j, 10 ) * 10 ][ $dct_j ] = $dct_s;
				}
				foreach ( $dct_jahrzehnte as $dct_z => $dct_liste ) :
					?>
				<section aria-label="<?php echo esc_attr( $dct_z . 'er' ); ?>"><h3><?php echo esc_html( $dct_z . 'er' ); ?></h3><ul>
					<?php foreach ( $dct_liste as $dct_j => $dct_s ) : ?>
					<li<?php echo dct_schal_laeuft( $dct_j ) ? ' class="ist-offen"' : ''; ?> style="--n:<?php echo count( $dct_s ); ?>"><a href="<?php echo esc_url( dct_schal_url( $dct_j ) ); ?>" data-schal<?php echo $dct_j === $dct_jahr ? ' aria-current="true"' : ''; ?>><?php echo dct_schal_svg( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><span class="screen-reader-text"><?php echo esc_html( dct_zeit_name( $dct_j ) ); ?></span><span aria-hidden="true"><?php echo str_replace( '/', '/<wbr>', esc_html( substr( dct_zeit_name( $dct_j ), 2 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped, nur eine Umbruchstelle dazu ?></span></a></li>
					<?php endforeach; ?>
				</ul></section>
				<?php endforeach; ?>
				<?php if ( 38 === count( $dct_alle[1991] ?? array() ) ) : ?><p class="strick__lang">1991/92 hängt tiefer als die anderen. Nach der Wiedervereinigung spielten 20 Vereine in der Bundesliga, deshalb gab es 38 Spiele statt 34.</p><?php endif; ?>
			</div>
		</section>
		<section class="strick__anleitung" id="anleitung" aria-labelledby="s-anleitung">
			<h2 class="ueberschrift" id="s-anleitung">Zum Nachstricken</h2>
			<div class="strick__schritte">
				<div>
					<div data-neu="wolle">
						<h3><?php echo esc_html( 'Für ' . $dct_name . ' brauchst du' ); ?></h3>
						<p><?php echo esc_html( dct_schal_wolle( $dct_w ) . '.' . ( $dct_offen ? ' So weit reicht es bis heute, bis zum Ende der Saison sind es rund sechs Knäuel.' : '' ) ); ?></p>
						<p>Ein Knäuel sind 50 Gramm mit 120 Metern Lauflänge. Dazu Nadeln in Stärke 4,5.</p>
					</div>
					<p class="strick__druck mit-js"><button type="button" class="knopf" data-drucken>Strickvorlage drucken</button></p>
				</div>
				<ol>
					<li><b>60 Maschen anschlagen</b> und im Wechsel zwei rechts, zwei links stricken. Das wird knapp 20 Zentimeter breit.</li>
					<li><b>Zwölf Reihen je Spiel.</b> Fang mit dem ersten Spieltag an und nimm die Farbe des Ergebnisses. Weil zwölf gerade ist, wechselst du immer am selben Rand.</li>
					<li><b>Gleiche Ergebnisse gehen ineinander über.</b> Drei Siege hintereinander sind ein grünes Stück aus 36 Reihen.</li>
					<li><b>Nach dem letzten Spiel abketten</b> und an beiden Enden Fransen einknüpfen. Bei 34 Spielen misst der Schal ohne Fransen ungefähr 1,65 Meter.</li>
				</ol>
			</div>
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Maschenzahl, Nadeln und Garn nach der <a href="https://omasforfuture.de/wp-content/uploads/2024/02/DER-KLIMASCHAL.pdf">Anleitung für den Klimaschal</a> der Omas for Future. Länge und Wolle haben wir daraus auf zwölf Reihen je Spiel umgerechnet, wer fester strickt, braucht mehr. Dabei sind alle Spiele der Bundesliga und der 2.&nbsp;Liga, ohne Relegation und Pokal. <?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
