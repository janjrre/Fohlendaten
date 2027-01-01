<?php
/**
 * Seite „Gladbachs Rekorde“: das 12:0 als Treppe, die höchsten Siege, gedrehte und verspielte Spiele, Serien, Spielzeiten, Spieler, Pokal und Europa.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_tage = dct_profil_zeiten() ? dct_rekord_tage() : array();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="rekord">
		<?php
		if ( count( $dct_tage ) > 3 ) :
			$dct_hoch  = dct_rekord_hoechster();
			// Ist der höchste Sieg ein Heimsieg, steht er schon groß oben. Dann wandern auch die nächsten dorthin.
			$dct_danach = $dct_hoch['heim'] ? array_shift( $dct_tage )[3] : array();
			$dct_fuenf = dct_rekord_fuenf();
			$dct_dreh  = dct_rekord_gedreht();
			$dct_weg   = dct_rekord_verspielt();
			$dct_jahre = dct_rekord_jahre();
			$dct_pokal = dct_rekord_pokal();
			$dct_titel = array_count_values( array_column( dct_titel_liste(), 1 ) );
			$dct_zuletzt = max( array_map( fn( $t ) => 'Meister' === $t[1] ? intdiv( $t[0], 10000 ) : 0, dct_titel_liste() ) );
			$dct_ist78 = '1978-04-29' === wp_date( 'Y-m-d', $dct_hoch['datum'] );
			$dct_link  = dct_zettel_am( $dct_hoch['datum'] );
			?>
		<header class="rekord__kopf">
			<div class="rekord__titel">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Jeder Rekord auf dieser Seite ist aus den Spielen selbst gezählt, seit dem Aufstieg 1965. Fällt einer, steht der neue nach dem Abpfiff hier.</p>
			</div>
			<div class="rekord__hoch">
				<p class="rekord__riesig"><?php echo (int) $dct_hoch['tore'] . ':' . (int) $dct_hoch['gegen']; ?></p>
				<p class="rekord__dazu"><?php echo esc_html( wp_date( 'j. F Y', $dct_hoch['datum'] ) . ' ' . dct_gegen( $dct_hoch ) . '.' . ( $dct_ist78 ? ' Höher hat in der Bundesliga nie jemand gewonnen. Meister wurde trotzdem Köln, es fehlten drei Tore.' : ' Höher hat Gladbach in der Liga nie gewonnen.' ) ); ?><?php if ( $dct_link ) : ?> <a href="<?php echo esc_url( $dct_link ); ?>">Zum&nbsp;Spiel</a><?php endif; ?></p>
				<?php if ( $dct_danach ) : ?><ul class="rekord__danach" aria-label="Die nächsthöchsten Heimsiege"><?php echo '<li>' . implode( '</li><li>', $dct_danach ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul><?php endif; ?>
				<?php echo dct_rekord_treppe( $dct_hoch ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			</div>
		</header>
		<section class="rekord__tage" aria-labelledby="r-tage">
			<h2 class="ueberschrift" id="r-tage">An einem Nachmittag</h2>
			<p class="unterzeile">Die Ergebnisse sind aus der ersten und zweiten Liga, die Tore eines Spielers aus allen Wettbewerben.</p>
			<ol>
			<?php foreach ( $dct_tage as $dct_r ) : ?>
				<li<?php echo array( ' class="ist-schwach"', ' class="ist-remis"', '' )[ $dct_r[4] + 1 ]; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?>><b class="rekord__zahl"><?php echo esc_html( $dct_r[0] ); ?></b><div><h3><?php echo esc_html( $dct_r[1] ); ?></h3><p><?php echo $dct_r[2]; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></div><ul><?php echo '<li>' . implode( '</li><li>', $dct_r[3] ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></li>
			<?php endforeach; ?>
			<?php
			if ( $dct_fuenf ) :
				$dct_erste = array_filter( $dct_fuenf, fn( $x ) => $x[0] === $dct_fuenf[0][0] );
				?>
				<li><b class="rekord__zahl"><?php echo (int) $dct_fuenf[0][0]; ?></b><div><h3>Die meisten Tore eines Spielers</h3><?php echo '<p>' . implode( '</p><p>', array_column( $dct_erste, 1 ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div><ul><?php echo implode( '', array_map( fn( $x ) => '<li><b>' . $x[0] . '</b> <span>' . $x[1] . '</span></li>', array_slice( $dct_fuenf, count( $dct_erste ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></li>
			<?php endif; ?>
			</ol>
		</section>
			<?php if ( $dct_dreh && $dct_weg ) : ?>
		<section class="rekord__kipp" aria-labelledby="r-dreh">
			<h2 class="ueberschrift" id="r-dreh">Schon verloren, dann doch nicht</h2>
			<p class="unterzeile"><?php echo esc_html( dct_mal( count( $dct_dreh ), true ) . ' lag Gladbach zwei Tore zurück und gewann noch, oder drei zurück und holte einen Punkt. Links ist Anpfiff, rechts Abpfiff, über der Linie führt Gladbach, darunter der Gegner.' ); ?></p>
			<?php echo dct_rekord_karten( $dct_dreh, 'tief' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<h2 class="ueberschrift">Schon gewonnen, dann doch nicht</h2>
			<p class="unterzeile"><?php echo esc_html( count( $dct_weg ) === count( $dct_dreh ) ? 'Umgekehrt kam es genauso oft vor.' : 'Umgekehrt kam es ' . dct_mal( count( $dct_weg ) ) . ' vor.' ); ?></p>
			<?php echo dct_rekord_karten( $dct_weg, 'hoch' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
			<?php endif; ?>
		<section class="serien" aria-labelledby="r-serien">
			<div class="serien__innen">
				<h2 class="ueberschrift" id="r-serien">Am Stück</h2>
				<p class="unterzeile">Die längsten Serien in der Liga</p>
				<ul><?php foreach ( dct_serien() as $dct_r ) : ?><li<?php echo preg_match( '/ohne (Sieg|eigenes)|^Niederlagen/', $dct_r[1] ) ? ' class="ist-schwach"' : ''; ?>><b><?php echo (int) $dct_r[0]; ?></b><p><strong><?php echo esc_html( $dct_r[1] ); ?></strong><span><?php echo esc_html( $dct_r[2] . ( $dct_r[3] ? ', ' . $dct_r[3] : '' ) ); ?></span></p></li><?php endforeach; ?></ul>
			</div>
		</section>
		<section class="rekord__jahre" aria-labelledby="r-jahre">
			<h2 class="ueberschrift" id="r-jahre">In einer Spielzeit</h2>
			<p class="unterzeile">Nur die Bundesliga. <?php echo esc_html( dct_mal( $dct_titel['Meister'], true ) . ' wurde Gladbach Meister, zuletzt ' . $dct_zuletzt . '.' ); ?> Jede Säule ist eine Spielzeit, die Lücken sind die drei Jahre in der zweiten Liga.</p>
			<ol>
			<?php foreach ( $dct_jahre as $dct_r ) : ?>
				<li<?php echo $dct_r[5] ? ' class="ist-schwach"' : ''; ?>><b class="rekord__zahl"><?php echo (int) $dct_r[0]; ?></b><div><h3><?php echo esc_html( $dct_r[1] ); ?></h3><p><?php echo dct_aufzaehlung( array_map( fn( $j ) => '<a href="' . esc_url( dct_spielzeit_url( $j ) ) . '">' . esc_html( dct_zeit_name( $j ) ) . '</a>', $dct_r[2] ) ) . '. ' . esc_html( $dct_r[3] ); // phpcs:ignore WordPress.Security.EscapeOutput -- Adressen und Namen escaped ?></p></div><?php echo dct_rekord_saeulen( $dct_r[4], $dct_r[2], $dct_r[5] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></li>
			<?php endforeach; ?>
			</ol>
		</section>
		<section class="rekord__leute" aria-labelledby="r-leute">
			<h2 class="ueberschrift" id="r-leute">In einem Fußballerleben</h2>
			<ol>
			<?php foreach ( dct_rekord_leute() as $dct_r ) : ?>
				<li><div class="rekord__oben<?php echo $dct_r[2] ? ' hat-gesicht' : ''; ?>"><?php echo $dct_r[2]; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><h3><b class="rekord__zahl"><?php echo (int) $dct_r[0]; ?></b> <span><?php echo esc_html( $dct_r[1] ); ?></span></h3></div><p><?php echo $dct_r[3]; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p><ul><?php echo '<li>' . implode( '</li><li>', $dct_r[4] ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></li>
			<?php endforeach; ?>
			</ol>
		</section>
			<?php if ( count( $dct_pokal ) > 3 ) : ?>
		<section class="serien rekord__pokal" aria-labelledby="r-pokal">
			<div class="serien__innen">
				<h2 class="ueberschrift" id="r-pokal">In Pokal und Europa</h2>
				<p class="unterzeile"><?php echo esc_html( dct_mal( $dct_titel['Pokalsieger'], true ) . ' holte Gladbach den DFB-Pokal, ' . dct_mal( $dct_titel['UEFA-Cup-Sieger'] ) . ' den UEFA-Cup.' ); ?></p>
				<ul><?php foreach ( $dct_pokal as $dct_r ) : ?><li<?php echo str_contains( $dct_r[1], 'Niederlage' ) ? ' class="ist-schwach"' : ''; ?>><b><?php echo esc_html( $dct_r[0] ); ?></b><p><strong><?php echo esc_html( $dct_r[1] ); ?></strong><span><?php echo empty( $dct_r[3] ) ? esc_html( $dct_r[2] ) : '<a href="' . esc_url( $dct_r[3] ) . '">' . esc_html( $dct_r[2] ) . '</a>'; ?></span></p></li><?php endforeach; ?></ul>
			</div>
		</section>
			<?php endif; ?>
		<section class="rekord__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein"><?php echo dct_archiv_quelle() . ' Was vor 1965 war, steht bei den <a href="' . esc_url( dct_seite_url( 'spielzeiten' ) ) . '">Spielzeiten</a>.' . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text, Adressen escaped ?></p>
		</section>
		<?php else : ?>
		<div class="titelkopf"><header><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Rekorde sind gerade nicht da. Schau später noch einmal vorbei.</p></header></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
