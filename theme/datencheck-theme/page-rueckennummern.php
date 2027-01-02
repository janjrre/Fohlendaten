<?php
/**
 * Seite „Wer trug die 10?“: eine Nummer wählen, das Trikot zeigt sie mit Namen, daneben stehen alle, die sie seit 1995 trugen.
 * Darunter: warum Netzer fehlt, welche Nummer am häufigsten traf, wer seiner Nummer treu blieb und wer sich nach vorn arbeitete, am Ende die ganze Liste.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$dct_alle = dct_nummern();
	?>
	<main id="main" class="rn">
		<?php
		if ( isset( $dct_alle[ DCT_NUMMERN_START ] ) ) :
			$dct_hier = $dct_alle[ DCT_NUMMERN_START ];
			$dct_bild = fn( $id, $form, $wo, $text ) => isset( dct_lager()[ $id ] ) ? '<figure>' . dct_foto_html( $id, $form, $wo ) . '<figcaption>' . dct_unterschrift( $id, $text ) . '</figcaption></figure>' : '';
			?>
		<div class="rn__kopf" data-nummern>
			<script type="application/json"><?php echo wp_json_encode( dct_nummern_js(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, spitze Klammern sind umgeschrieben ?></script>
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( 'Und wer die 7, die 24, die 39? Alle Rückennummern seit ' . DCT_NUMMERN_AB . ' und die Tore, die mit ihnen fielen.' ); ?></p>
			</header>
			<div class="rn__hinten">
				<?php echo dct_nummern_trikot( reset( $dct_hier )['nach'], DCT_NUMMERN_START ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				<form class="rn__selbst mit-js" novalidate>
					<label for="rn-name">Dein Name</label>
					<input id="rn-name" type="text" maxlength="16" autocomplete="off" autocapitalize="words" spellcheck="false" enterkeyhint="done" aria-describedby="rn-hinweis">
					<p id="rn-hinweis">Er bleibt in deinem Browser.</p>
				</form>
			</div>
			<fieldset class="rn__wahl mit-js">
				<legend>Such dir eine Nummer aus</legend>
				<?php foreach ( array_keys( $dct_alle ) as $dct_nr ) : ?><label><input type="radio" name="rn" value="<?php echo (int) $dct_nr; ?>"<?php checked( $dct_nr, DCT_NUMMERN_START ); ?>><span><?php echo (int) $dct_nr; ?></span></label><?php endforeach; ?>
			</fieldset>
			<section class="rn__leute" aria-labelledby="rn-wer">
				<h2 id="rn-wer" data-zeigt="s"><?php echo esc_html( dct_nummern_satz( DCT_NUMMERN_START ) ); ?></h2>
				<ul role="list" data-zeigt="l"><?php echo implode( '', array_map( 'dct_nummern_zeile', $dct_hier ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul>
				<p class="mit-js"><button type="button" data-mehr<?php echo count( $dct_hier ) > DCT_NUMMERN_KURZ ? '' : ' hidden'; ?>><?php echo esc_html( 'Alle ' . dct_zahlwort( count( $dct_hier ) ) . ' zeigen' ); ?></button> <button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
				<p class="rn__status" role="status"></p>
			</section>
		</div>
		<section class="rn__netzer" aria-labelledby="rn-netzer">
			<div>
				<h2 class="ueberschrift" id="rn-netzer">Und wo ist Netzer?</h2>
				<p><?php echo dct_namen_satz( 'Günter Netzer war Gladbachs berühmtester Zehner. Eine eigene Nummer hatte er nie: Bis 1994/95 wurden sie in der Bundesliga für jedes Spiel neu verteilt, je nach Position. Im Pokalfinale 1973 wechselte er sich selbst ein und schoss das 2:1 mit der 12 auf dem Rücken. Die 10 trug an diesem Tag Christian Kulik, und ausgerechnet für ihn kam Netzer aufs Feld.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				<p><?php echo dct_namen_satz( 'Seit der Saison 1995/96 hat jeder seine eigene. Uwe Kamps nahm damals die 1, Patrik Andersson die 4, Martin Dahlin die 9 und Stefan Effenberg die 10.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				<?php echo dct_wege( array_filter( array( array( dct_orte_weg( 'kull-1973' ), 'Als Netzer sich selbst einwechselte' ) ), fn( $w ) => $w[0] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			</div>
			<?php echo $dct_bild( 'enschede1975-jubel', 'halb', '66% 38%', 'Die 10 gratuliert: Jupp Heynckes nach seinem dritten Tor im Endspiel, Enschede am 21. Mai 1975.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
		</section>
			<?php
			$dct_tore  = array_slice( dct_nummern_tore(), 0, 10, true );
			$dct_meist = reset( $dct_tore )[0];
			?>
		<section class="rn__tafel" aria-labelledby="rn-tore">
			<h2 class="ueberschrift" id="rn-tore"><?php echo esc_html( 'Am häufigsten traf die ' . array_key_first( $dct_tore ) ); ?></h2>
			<p><?php echo esc_html( 'Tore in allen Pflichtspielen seit ' . DCT_NUMMERN_AB . '. Jedes Stück Balken ist ein Spieler.' ); ?></p>
			<ol role="list">
				<?php
				foreach ( $dct_tore as $dct_nr => list( $dct_n, $dct_wer ) ) :
					$dct_namen = array_map( fn( $p ) => $p['nach'] . ' ' . $p['tore'], $dct_wer );
					$dct_rest  = count( $dct_namen ) - 3;
					?>
				<li><a href="#<?php echo (int) $dct_nr; ?>" aria-label="<?php echo esc_attr( "Nummer $dct_nr" ); ?>"><?php echo (int) $dct_nr; ?></a>
					<div><span class="rn__balken" aria-hidden="true" style="--b:<?php echo esc_attr( (string) round( $dct_n / $dct_meist, 4 ) ); ?>"><?php foreach ( $dct_wer as $dct_p ) : ?><i style="flex-grow:<?php echo (int) $dct_p['tore']; ?>"></i><?php endforeach; ?></span>
					<p><b><?php echo esc_html( dct_menge( $dct_n, 'Tor', 'Tore' ) ); ?></b> <?php echo esc_html( dct_aufzaehlung( $dct_rest > 1 ? array_merge( array_slice( $dct_namen, 0, 3 ), array( dct_zahlwort( $dct_rest ) . ' andere' ) ) : $dct_namen ) ); ?></p></div></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="rn__wege" aria-labelledby="rn-weg">
			<?php echo $dct_bild( 'testspiel2006-ruecken', 'halb', '50% 20%', null ); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?>
			<div>
				<h2 class="ueberschrift" id="rn-weg">Von der 41 zur 1</h2>
				<p><?php echo dct_namen_satz( 'Junge Spieler fangen hinten an. Marc-André ter Stegen stand 2009/10 mit der 41 im Kader, ein Jahr später mit der 21, seit 2011 mit der 1. Moritz Nicolas ging denselben Weg über die 35 und die 33. Und Patrick Herrmann trug erst die 42, dann die 15, bevor er sich die 7 nahm und sie nicht mehr hergab.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				<h3>Zehn Spielzeiten und mehr dieselbe Nummer</h3>
				<ol class="rn__treue" role="list">
					<?php foreach ( dct_nummern_treue() as list( $dct_nr, $dct_p ) ) : ?>
					<li><b><?php echo (int) $dct_nr; ?></b> <span><?php echo ( $dct_p['id'] ? dct_gladbacher_link( dct_gladbacher()[ $dct_p['id'] ] ) : esc_html( $dct_p['name'] ) ) . '<small>' . esc_html( dct_nummern_zeit( $dct_p['jahre'] ) ) . '</small>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></span></li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
		<section class="rn__alle" aria-labelledby="rn-alle">
			<h2 class="ueberschrift" id="rn-alle"><?php echo esc_html( 2002 === dct_nummern_zuletzt( 12 ) ? 'Die 12 bleibt frei' : 'Alle Nummern' ); ?></h2>
			<p><?php echo dct_namen_satz( ( 2002 === dct_nummern_zuletzt( 12 ) ? 'Zuletzt stand Joris van Hout mit der 12 im Kader, 2002/03. In vielen Vereinen gehört sie den Fans, dem zwölften Mann: 2018/19 verzichteten 16 der 18 Bundesligisten auf die Nummer. ' : '' ) . 'Seit 1995 war von der 1 bis zur 49 jede Nummer mindestens einmal vergeben.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
			<details>
				<summary>Alle Nummern und ihre Spieler</summary>
				<dl>
					<?php foreach ( $dct_alle as $dct_nr => $dct_leute ) : ?>
					<div><dt><?php echo (int) $dct_nr; ?></dt><dd><?php echo implode( ', ', array_map( fn( $p ) => ( dct_nummern_url( $p ) ? '<a href="' . esc_url( dct_nummern_url( $p ) ) . '">' . esc_html( $p['name'] ) . '</a>' : esc_html( $p['name'] ) ) . ' <small>' . esc_html( dct_nummern_zeit( $p['jahre'] ) ) . '</small>', $dct_leute ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</details>
			<p class="klein"><?php echo dct_nummern_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text mit Link ?></p>
			<?php echo dct_wege( array_filter( array( array( dct_seite_url( 'praesidenten-und-manager' ) ? dct_seite_url( 'praesidenten-und-manager' ) . '#amt-b' : '', 'Was vorne auf dem Trikot stand' ), array( dct_seite_url( 'sammelalbum' ), 'Das Sammelalbum' ), array( dct_seite_url( 'deine-elf' ), 'Stell deine Elf auf' ) ), fn( $w ) => $w[0] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
			<?php
		endif;
		the_content();
		?>
	</main>
	<?php
endwhile;
get_footer();
