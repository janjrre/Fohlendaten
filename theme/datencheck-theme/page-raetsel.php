<?php
/**
 * Seite „Rätsel“: jeden Tag eine andere Spielzeit an ihrer Tabellenlinie erkennen.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_r = dct_raetsel();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="raetsel">
		<?php
		if ( $dct_r ) :
			$dct_z     = $dct_r['zeit'];
			$dct_n     = count( $dct_z['plaetze'] );
			$dct_name  = dct_zeit_name( $dct_z['jahr'] );
			$dct_jahre = dct_raetsel_jahre();
			$dct_url   = dct_spielzeit_url( $dct_z['jahr'] );
			$dct_rang  = dct_raetsel_satz( $dct_z );
			$dct_alt   = $dct_r['nr'] > 1 ? dct_raetsel( $dct_r['nr'] - 1 ) : null;
			$dct_daten = array(
				'nr'      => $dct_r['nr'],
				'tag'     => wp_date( 'Y-m-d' ),
				'von'     => $dct_jahre[0],
				'bis'     => end( $dct_jahre ),
				'nie'     => array_values( array_diff( range( $dct_jahre[0], end( $dct_jahre ) ), $dct_jahre ) ),
				'loesung' => $dct_z['jahr'],
			);
			?>
		<div class="raetsel__innen" data-raetsel="<?php echo esc_attr( wp_json_encode( $dct_daten ) ); ?>">
			<header class="titelkopf titelkopf--gruen raetsel__kopf">
				<p class="rubrik">Rätsel des Tages, <?php echo esc_html( wp_date( 'j. F' ) ); ?></p>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Die Linie zeigt, wo Gladbach nach jedem Spiel in der Tabelle stand. Du hast vier Versuche. Nach jedem falschen gibt es einen Hinweis.</p>
			</header>
			<figure class="raetsel__bild">
				<?php echo dct_raetsel_linie( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<figcaption><?php echo esc_html( 'Nach ' . $dct_n . ' Spielen ' . ( 1 === $dct_z['platz'] ? 'Meister' : "Platz\u{a0}" . $dct_z['platz'] ) ); ?></figcaption>
			</figure>
			<div class="raetsel__spiel">
				<form class="raetsel__tipp" hidden>
					<p class="raetsel__wahl"><output for="r-jahr"></output></p>
					<div class="raetsel__regler">
						<button type="button" data-schritt="-1" aria-label="Eine Saison früher">−</button>
						<div class="raetsel__leiste"><label class="screen-reader-text" for="r-jahr">Saison</label><input type="range" id="r-jahr" min="<?php echo (int) $dct_daten['von']; ?>" max="<?php echo (int) $dct_daten['bis']; ?>" step="1"><p aria-hidden="true"><?php for ( $dct_j = 1970; $dct_j <= $dct_daten['bis']; $dct_j += 10 ) : ?><span style="--x:<?php echo esc_attr( round( ( $dct_j - $dct_daten['von'] ) / ( $dct_daten['bis'] - $dct_daten['von'] ) * 100, 2 ) ); ?>%"><?php echo (int) $dct_j; ?></span><?php endfor; ?></p></div>
						<button type="button" data-schritt="1" aria-label="Eine Saison später">+</button>
					</div>
					<button class="knopf">Tipp abgeben</button>
				</form>
				<ol class="raetsel__versuche" aria-label="Deine Versuche" hidden></ol>
				<p class="screen-reader-text" role="status" data-ansage></p>
				<dl class="raetsel__hinweise"><?php foreach ( $dct_r['hinweise'] as $dct_h ) : ?><div><dt><?php echo esc_html( $dct_h[0] ); ?></dt><dd><?php echo esc_html( $dct_h[1] ); ?></dd></div><?php endforeach; ?></dl>
				<details class="raetsel__loesung klapp">
					<summary>Auflösung</summary>
					<div>
						<p class="rubrik" data-urteil>Es war</p>
						<h2 tabindex="-1"><?php echo esc_html( $dct_name ); ?></h2>
						<p><?php echo esc_html( $dct_rang ); ?></p>
						<?php if ( $dct_url ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_url ); ?>"><?php echo esc_html( 'Alle Spiele der Saison ' . $dct_name ); ?></a></p><?php endif; ?>
						<?php foreach ( dct_spielzeit_geschichten( $dct_z['jahr'] ) as $dct_g ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( $dct_g ) ); ?>"><?php echo esc_html( 'Die Geschichte dazu: ' . dct_kurztitel( $dct_g ) ); ?></a></p><?php endforeach; ?>
						<p class="raetsel__knoepfe" hidden><button type="button" class="knopf" data-teilen>Ergebnis teilen</button> <span role="status"></span></p>
						<p class="raetsel__bilanz" hidden></p>
					</div>
				</details>
			</div>
		</div>
		<div class="raetsel__fuss">
			<?php if ( $dct_alt ) : ?>
			<p><b>Gestern</b> war es <?php echo $dct_url ? '<a href="' . esc_url( dct_spielzeit_url( $dct_alt['zeit']['jahr'] ) ) . '">' . esc_html( dct_zeit_name( $dct_alt['zeit']['jahr'] ) ) . '</a>' : esc_html( dct_zeit_name( $dct_alt['zeit']['jahr'] ) ); ?>. <?php echo esc_html( dct_spielzeit_rang( $dct_alt['zeit'] ) ); ?>.</p>
			<?php endif; ?>
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Gesucht wird eine Saison in der Bundesliga, seit <?php echo (int) $dct_daten['von']; ?>. Um Mitternacht kommt die nächste. Dein Stand bleibt auf deinem Gerät, wir bekommen ihn nicht. <?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</div>
		<?php else : ?>
		<div class="raetsel__innen"><header class="titelkopf titelkopf--gruen raetsel__kopf"><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Heute gibt es kein Rätsel. Schau morgen wieder vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
