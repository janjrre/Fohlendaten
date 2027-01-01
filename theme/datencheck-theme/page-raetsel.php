<?php
/**
 * Seite „Rätsel“: jeden Tag eine andere Spielzeit an ihrer Tabellenlinie erkennen, einen Gladbacher auf einem Foto und einen Torjäger an seinen Toren je Saison.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_r = dct_raetsel();
$dct_w = $dct_r ? dct_werwars( $dct_r['nr'] ) : null;
$dct_b = $dct_r ? dct_werist( $dct_r['nr'] ) : null;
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
			$dct_g     = $dct_alt && $dct_w ? dct_werwars( $dct_r['nr'] - 1 ) : null;
			$dct_bg    = $dct_alt && $dct_b ? dct_werist( $dct_r['nr'] - 1 ) : null;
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
						<?php foreach ( dct_spielzeit_geschichten( $dct_z['jahr'] ) as $dct_p ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( $dct_p ) ); ?>"><?php echo esc_html( 'Die Geschichte dazu: ' . dct_kurztitel( $dct_p ) ); ?></a></p><?php endforeach; ?>
						<p class="raetsel__knoepfe" hidden><button type="button" class="knopf" data-teilen>Ergebnis teilen</button> <span role="status"></span></p>
						<p class="raetsel__bilanz" hidden></p>
					</div>
				</details>
			</div>
		</div>
			<?php
			if ( $dct_b ) :
				$dct_f = $dct_b['foto'];
				$dct_m = dct_gladbacher_texte()[ $dct_b['kurz'] ]['satz'] ?? '';
				?>
		<section class="werwars werwars--bild" id="gesicht" aria-labelledby="b-titel" data-werwars="<?php echo esc_attr( wp_json_encode( array( 'nr' => $dct_b['nr'], 'loesung' => $dct_b['kurz'], 'feld' => 'bild', 'frage' => 'Welcher Gladbacher ist das?', 'ueber' => 'Ein Gladbacher auf einem Foto, zwölf Namen', 'datei' => 'gladbach-gesicht-raetsel' ) ) ); ?>">
			<header class="werwars__kopf">
				<h2 class="ueberschrift" id="b-titel">Und wer ist das?</h2>
				<p>Er hat für Gladbach gespielt. Das Foto kann auch später entstanden sein oder bei einem anderen Verein. <span class="mit-js">Zwölf Namen, vier Versuche.</span></p>
			</header>
			<figure class="werwars__foto">
				<?php echo dct_lager_html( $dct_f, '(min-width:960px) 32rem, (min-width:640px) 50vw, 100vw', $dct_b['ausschnitt'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<figcaption><b><?php echo esc_html( 'Aufgenommen ' . $dct_f['jahr'] ); ?></b> <small><?php echo dct_werist_nachweis( $dct_f ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></small></figcaption>
			</figure>
			<div class="werwars__spiel">
				<div class="werwars__wahl mit-js" role="group" aria-label="Wer ist es?"><?php foreach ( $dct_b['wahl'] as $dct_k => $dct_n ) : ?><button type="button" data-wer="<?php echo esc_attr( $dct_k ); ?>"><?php echo esc_html( $dct_n ); ?></button><?php endforeach; ?></div>
				<p class="screen-reader-text" role="status" data-ansage></p>
				<dl class="raetsel__hinweise"><?php foreach ( $dct_b['hinweise'] as $dct_h ) : ?><div hidden><dt><?php echo esc_html( $dct_h[0] ); ?></dt><dd><?php echo esc_html( $dct_h[1] ); ?></dd></div><?php endforeach; ?></dl>
				<details class="werwars__loesung klapp">
					<summary>Auflösung</summary>
					<div>
						<p class="rubrik" data-urteil>Es ist</p>
						<h3 tabindex="-1"><?php echo esc_html( $dct_b['wer']['n'] ); ?></h3>
						<p><?php echo esc_html( $dct_m ? $dct_m : dct_gladbacher_position( $dct_b['wer'] ) . ', in Gladbach ' . dct_gladbacher_zeit( $dct_b['wer'] ) . '.' ); ?></p>
						<p><a class="pfeil" href="<?php echo esc_url( dct_gladbacher_url( $dct_b['kurz'] ) ); ?>"><?php echo esc_html( 'Alles über ' . $dct_b['wer']['n'] ); ?></a></p>
						<p class="klein"><?php echo esc_html( 'Das Foto: ' . rtrim( $dct_f['t'], '.' ) . '.' ); ?> <a href="<?php echo esc_url( $dct_f['q'] ); ?>" rel="noopener">Quelle</a></p>
						<p class="raetsel__knoepfe mit-js"><button type="button" class="knopf" data-teilen>Ergebnis teilen</button> <span role="status"></span></p>
					</div>
				</details>
			</div>
		</section>
			<?php endif; ?>
			<?php
			if ( $dct_w ) :
				$dct_s = $dct_w['schuetze'];
				$dct_t = array_sum( $dct_s['saisons'] );
				$dct_d = count( array_filter( $dct_s['saisons'] ) );
				$dct_l = dct_torseite_url( $dct_s['wer'] );
				?>
		<section class="werwars" id="torjaeger" aria-labelledby="w-titel" data-werwars="<?php echo esc_attr( wp_json_encode( array( 'nr' => $dct_w['nr'], 'loesung' => $dct_w['kurz'], 'feld' => 'wer', 'frage' => 'Welcher Gladbacher traf so?', 'ueber' => 'Ein Gladbacher Torjäger, jede Säule eine Saison', 'datei' => 'gladbach-torjaeger-raetsel' ) ) ); ?>">
			<header class="werwars__kopf">
				<h2 class="ueberschrift" id="w-titel">Welcher Torjäger ist das?</h2>
				<p>Jede Säule ist eine Saison eines Torjägers. Die Zahl sagt, wie oft er in der Liga für Gladbach traf. <span class="mit-js">Zwölf Namen, vier Versuche.</span></p>
			</header>
			<figure class="werwars__bild">
				<?php echo dct_werwars_saeulen( $dct_s ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<figcaption><b><?php echo esc_html( dct_menge( $dct_t, 'Tor', 'Tore' ) . ' in ' . ( 1 === $dct_d ? 'einer Saison' : dct_zahlwort( $dct_d ) . ' Spielzeiten' ) ); ?></b><?php echo ( $dct_s['zweite'] ? '<span class="werwars__zweite">2. Liga</span>' : '' ) . ( $dct_d > count( $dct_s['saisons'] ) ? '<span>Lücke: kein Ligator für Gladbach</span>' : '' ); ?></figcaption>
			</figure>
			<div class="werwars__spiel">
				<div class="werwars__wahl mit-js" role="group" aria-label="Wer war es?"><?php foreach ( $dct_w['wahl'] as $dct_k => $dct_n ) : ?><button type="button" data-wer="<?php echo esc_attr( $dct_k ); ?>"><?php echo esc_html( $dct_n ); ?></button><?php endforeach; ?></div>
				<p class="screen-reader-text" role="status" data-ansage></p>
				<dl class="raetsel__hinweise"><?php foreach ( $dct_w['hinweise'] as $dct_h ) : ?><div hidden><dt><?php echo esc_html( $dct_h[0] ); ?></dt><dd><?php echo esc_html( $dct_h[1] ); ?></dd></div><?php endforeach; ?></dl>
				<details class="werwars__loesung klapp">
					<summary>Auflösung</summary>
					<div>
						<p class="rubrik" data-urteil>Es war</p>
						<h3 tabindex="-1"><?php echo esc_html( $dct_s['name'] ); ?></h3>
						<p><?php echo esc_html( dct_torjaeger_unterzeile( $dct_s ) . '. ' . dct_torjaeger_satz( $dct_s ) ); ?></p>
						<?php if ( $dct_l ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_l ); ?>"><?php echo esc_html( 'Alle Tore von ' . $dct_s['name'] ); ?></a></p><?php endif; ?>
						<p class="raetsel__knoepfe mit-js"><button type="button" class="knopf" data-teilen>Ergebnis teilen</button> <span role="status"></span></p>
					</div>
				</details>
			</div>
		</section>
			<?php endif; ?>
		<div class="raetsel__fuss">
			<?php if ( $dct_alt ) : ?>
			<p><b>Gestern</b> war es <?php echo $dct_url ? '<a href="' . esc_url( dct_spielzeit_url( $dct_alt['zeit']['jahr'] ) ) . '">' . esc_html( dct_zeit_name( $dct_alt['zeit']['jahr'] ) ) . '</a>' : esc_html( dct_zeit_name( $dct_alt['zeit']['jahr'] ) ); ?>. <?php echo esc_html( dct_spielzeit_rang( $dct_alt['zeit'] ) ); ?>.<?php echo $dct_bg ? ' Das Gesicht gehörte <a href="' . esc_url( dct_gladbacher_url( $dct_bg['kurz'] ) ) . '">' . esc_html( $dct_bg['wer']['n'] ) . '</a>.' : ''; ?><?php echo $dct_g ? ' Der Torjäger war ' . dct_torseite_link( $dct_g['schuetze'] ) . '.' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			<?php endif; ?>
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Gesucht wird eine Saison in der Bundesliga, seit <?php echo (int) $dct_daten['von']; ?>. Um Mitternacht kommt <?php echo $dct_b ? 'alles neu' : ( $dct_w ? 'beides neu' : 'die nächste' ); ?>. Dein Stand bleibt auf deinem Gerät, wir bekommen ihn nicht. <?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</div>
		<?php else : ?>
		<div class="raetsel__innen"><header class="titelkopf titelkopf--gruen raetsel__kopf"><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Heute gibt es kein Rätsel. Schau morgen wieder vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
