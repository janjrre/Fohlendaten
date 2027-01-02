<?php
/**
 * Seite „Pokal“: wie weit Gladbach im DFB-Pokal und in Europa in jedem Jahr kam, alle Endspiele, alle Elfmeterschießen.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_foto    = dct_foto( get_post() );
$dct_zwei    = dct_foto( get_post(), 'foto_2' );
$dct_jahre   = dct_pokal_jahre();
$dct_ab      = array_key_first( $dct_jahre );
$dct_n       = count( $dct_jahre );
$dct_wahl    = array_search( 1972, array_keys( $dct_jahre ), true );
$dct_da      = $dct_jahre[1972];
$dct_ende    = dct_pokal_endspiele();
$dct_titel   = count( array_filter( $dct_ende, fn( $e ) => $e[2] ) );
$dct_elfer   = dct_pokal_elfmeter();
$dct_drin    = count( array_filter( $dct_elfer, fn( $s ) => $s['elfer'][0] > $s['elfer'][1] ) );
$dct_europa  = dct_pokal_europa();
$dct_dfb     = dct_pokal_dfb();
$dct_wie     = array_map( 'count', $dct_dfb );
$dct_oft     = array_map( 'count', $dct_europa );
arsort( $dct_oft );
$dct_oft     = array_keys( $dct_oft );
$dct_zehner  = array();
foreach ( $dct_jahre as $dct_j => $dct_w ) {
	$dct_zehner[ intdiv( $dct_j, 10 ) * 10 ][ $dct_j ] = $dct_w;
}
?>
<main id="main" class="pokale">
	<header class="titelkopf pokale__kopf trainer__kopf<?php echo $dct_foto ? ' hat-foto' : ''; ?>">
		<div class="trainer__text">
		<h1><?php the_title(); ?></h1>
		<p class="titelkopf__fazit"><?php echo esc_html( dct_zahlwort( count( $dct_ende ), true ) . ' Endspiele in DFB-Pokal und Europapokal, ' . dct_zahlwort( $dct_titel ) . ' Titel. Nur ins Elfmeterschießen sollte es besser nicht gehen.' ); ?></p>
		</div>
		<?php if ( $dct_foto ) : ?>
			<figure class="trainer__foto"><?php echo dct_foto_html( $dct_foto[0], 'halb-breit', $dct_foto[1], true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption></figure>
		<?php endif; ?>
	</header>
	<section class="jahre" aria-labelledby="p-jahre" style="--n:<?php echo (int) $dct_n; ?>;--i:<?php echo (int) $dct_wahl; ?>">
		<h2 class="ueberschrift" id="p-jahre">Wie weit kam Gladbach?</h2>
		<div class="jahre__innen">
			<div class="jahre__bild">
				<p class="unterzeile">Je länger die Säule, desto weiter kam Gladbach. Weiß ist ein Titel.</p>
				<p class="jahre__halb" aria-hidden="true">DFB-Pokal</p>
				<div class="jahre__feld">
					<ul class="jahre__marken" aria-hidden="true"><?php foreach ( array( 7 => 'Titel', 6 => 'Finale', 5 => 'Halbfinale', 4 => 'Viertelfinale', 3 => 'Achtelfinale', 2 => 'früher raus' ) as $dct_s => $dct_t ) : ?><li style="--s:<?php echo (int) $dct_s; ?>"><span><?php echo esc_html( $dct_t ); ?></span></li><li class="ist-unten" style="--s:<?php echo (int) $dct_s; ?>"><span><?php echo esc_html( $dct_t ); ?></span></li><?php endforeach; ?></ul>
					<div class="jahre__saeulen" role="img" aria-label="<?php echo esc_attr( 'Für jede Spielzeit seit ' . $dct_ab . ' eine Säule. Alle Jahre stehen weiter unten auch als Liste.' ); ?>"><?php foreach ( $dct_jahre as $dct_j => $dct_w ) : $dct_p = dct_pokal_stufe( $dct_w['dfb'] ); $dct_e = isset( $dct_w['europa'] ) ? dct_pokal_stufe( $dct_w['europa'] ) : 0; ?><i class="<?php echo esc_attr( trim( ( 7 === $dct_p ? 'ist-pokal ' : '' ) . ( 7 === $dct_e ? 'ist-europa' : '' ) ) ); ?>" style="--p:<?php echo (int) $dct_p; ?>;--e:<?php echo (int) $dct_e; ?>"><?php echo 0 === $dct_j % 10 ? '<small' . ( $dct_j % 20 ? ' class="ist-zwischen"' : '' ) . '>' . (int) $dct_j . '</small>' : ''; ?></i><?php endforeach; ?></div>
					<i class="lauf__zeiger" aria-hidden="true"></i><i class="jahre__da mit-js" aria-hidden="true"></i>
					<input type="range" min="0" max="<?php echo (int) ( $dct_n - 1 ); ?>" value="<?php echo (int) $dct_wahl; ?>" aria-label="Spielzeit" autocomplete="off" hidden>
				</div>
				<p class="jahre__halb" aria-hidden="true">Europa</p>
			</div>
			<div class="jahre__karte">
				<p class="jahre__zahl" data-jahr><?php echo esc_html( dct_zeit_name( 1972 ) ); ?></p>
				<p class="rubrik">DFB-Pokal</p>
				<p data-dfb><?php echo dct_pokal_zeile( $dct_da['dfb'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				<p class="rubrik" data-wett><?php echo esc_html( $dct_da['europa']['name'] ); ?></p>
				<p data-europa><?php echo dct_pokal_zeile( $dct_da['europa'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				<?php if ( dct_spielzeiten_seite() ) : ?><p><a class="pfeil" data-link href="<?php echo esc_url( dct_spielzeit_url( 1972 ) ); ?>">Alle Runden dieser Saison</a></p><?php endif; ?>
			</div>
		</div>
	</section>
	<section class="endspiele" aria-labelledby="p-ende">
		<h2 class="ueberschrift" id="p-ende"><?php echo esc_html( dct_zahlwort( count( $dct_ende ), true ) . ' Endspiele' ); ?></h2>
		<ol>
			<?php foreach ( $dct_ende as $dct_e ) : $dct_url = $dct_e[6] ? dct_pokal_zettel_url( $dct_e[6] ) : dct_spielzeit_url( $dct_e[0] ); ?>
			<li class="<?php echo $dct_e[2] ? 'ist-titel' : 'ist-aus'; ?>"><b><?php echo (int) $dct_e[0]; ?></b><p><strong><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( $dct_e[1] ) . '</a>' : esc_html( $dct_e[1] ); ?></strong> <span><?php echo esc_html( ( $dct_e[2] ? 'Gewonnen, ' : 'Verloren, ' ) . $dct_e[3] ); ?></span></p></li>
			<?php endforeach; ?>
		</ol>
	</section>
	<?php if ( $dct_zwei ) : ?>
		<figure class="pokale__breit"><?php echo dct_foto_html( $dct_zwei[0], 'gross', $dct_zwei[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_zwei[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption></figure>
	<?php endif; ?>
	<section class="elfmeter" aria-labelledby="p-elf">
		<div>
			<h2 class="ueberschrift" id="p-elf">Bloß kein Elfmeterschießen</h2>
			<p><?php echo esc_html( dct_mal( count( $dct_elfer ), true ) . ' musste Gladbach seit ' . $dct_ab . ' vom Punkt. ' . dct_mal( $dct_drin, true ) . ' ging es gut, ' . dct_mal( count( $dct_elfer ) - $dct_drin ) . ' nicht.' ); ?></p>
			<?php list( $dct_a, $dct_b, $dct_c, $dct_d ) = dct_elfer_quote(); if ( count( dct_elfer_daten() ) === count( $dct_elfer ) ) : ?><p class="elfmeter__quote"><?php echo esc_html( "Gladbach traf mit $dct_a von $dct_b Schüssen, die Gegner mit $dct_c von $dct_d. In den Kacheln stehen oben Gladbachs Schützen, unten die des Gegners. Ein voller Ball war drin." ); ?></p><?php endif; ?>
		</div>
		<ol><?php foreach ( $dct_elfer as $dct_s ) : $dct_url = dct_pokal_zettel_url( $dct_s ); ?><li class="<?php echo $dct_s['elfer'][0] > $dct_s['elfer'][1] ? 'ist-titel' : 'ist-aus'; ?>"><b><?php echo (int) $dct_s['elfer'][0] . ':' . (int) $dct_s['elfer'][1]; ?></b><?php echo dct_elfer( $dct_s['datum'] ) ? dct_elfer_punkte( dct_elfer( $dct_s['datum'] ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?><p><strong><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( $dct_s['gegner'] ) . '</a>' : esc_html( $dct_s['gegner'] ); ?></strong> <span><?php echo esc_html( ( 'DFB-Pokal' === $dct_s['wett'] ? '' : 'Europa, ' ) . str_replace( 'telfinale', "tel\u{ad}finale", $dct_s['runde'] ) . ' ' . wp_date( 'Y', $dct_s['datum'] ) ); ?></span></p></li><?php endforeach; ?></ol>
	</section>
	<section class="zeit__auf" aria-label="Auffällig"><ul><?php foreach ( dct_pokal_auffaellig() as $dct_a ) : ?><li><b><?php echo esc_html( $dct_a[0] ); ?></b><p><strong><?php echo esc_html( $dct_a[1] ); ?></strong><span><?php echo dct_mit_spielen( $dct_a[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></span></p></li><?php endforeach; ?></ul></section>
	<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content pokale__text"><?php the_content(); ?></div><?php endif; ?>
	<?php echo dct_sonder_abschnitt(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	<section class="jahrfuerjahr" aria-labelledby="p-liste">
		<h2 class="ueberschrift" id="p-liste">Jahr für Jahr</h2>
		<?php foreach ( array_reverse( $dct_zehner, true ) as $dct_z => $dct_l ) : ?>
		<details<?php echo array_key_last( $dct_zehner ) === $dct_z ? ' open' : ''; ?>>
			<summary><?php echo esc_html( 'Ab ' . array_key_first( $dct_l ) ); ?></summary>
			<ol>
				<?php foreach ( array_reverse( $dct_l, true ) as $dct_j => $dct_w ) : $dct_url = dct_spielzeit_url( $dct_j ); ?>
				<li data-jahr="<?php echo (int) $dct_j; ?>"><h3><?php echo $dct_url ? '<a href="' . esc_url( $dct_url . '#z-pokal' ) . '">' . esc_html( dct_zeit_name( $dct_j ) ) . '</a>' : esc_html( dct_zeit_name( $dct_j ) ); ?></h3><div<?php echo $dct_w['dfb']['titel'] ? ' class="ist-titel"' : ''; ?>><small>DFB-Pokal</small><p><?php echo dct_pokal_zeile( $dct_w['dfb'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></div><?php if ( isset( $dct_w['europa'] ) ) : ?><div<?php echo $dct_w['europa']['titel'] ? ' class="ist-titel"' : ''; ?>><small><?php echo esc_html( $dct_w['europa']['name'] ); ?></small><p><?php echo dct_pokal_zeile( $dct_w['europa'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></div><?php endif; ?></li>
				<?php endforeach; ?>
			</ol>
		</details>
		<?php endforeach; ?>
	</section>
	<section class="europaweit" aria-labelledby="p-dfb">
		<h2 class="ueberschrift" id="p-dfb"><?php echo esc_html( count( $dct_dfb ) . ' Gegner im DFB-Pokal' ); ?></h2>
		<p><?php echo esc_html( 'Am häufigsten ging es gegen ' . array_search( max( $dct_wie ), $dct_wie, true ) . ', nämlich ' . dct_mal( max( $dct_wie ) ) . '. Gegen ' . count( dct_pokal_nie_liga() ) . ' der ' . count( $dct_dfb ) . ' hat Gladbach seit ' . $dct_ab . ' nie in der Liga gespielt.' ); ?></p>
		<?php echo dct_pokal_gegnerliste( $dct_dfb, 'd-' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section>
	<section class="europaweit" aria-labelledby="p-europa">
		<h2 class="ueberschrift" id="p-europa"><?php echo esc_html( count( $dct_europa ) . ' Gegner in Europa' ); ?></h2>
		<p><?php echo esc_html( 'Am häufigsten ging es gegen ' . implode( ', ', array_slice( $dct_oft, 0, 3 ) ) . ' und ' . $dct_oft[3] . '. Ein Tipp auf den Namen zeigt die Spiele.' ); ?></p>
		<?php echo dct_pokal_gegnerliste( $dct_europa, 'g-' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section>
	<div class="pokale__fuss">
		<p class="klein"><?php echo esc_html( 'Alle Spiele seit ' . $dct_ab . ' aus Gladbacher Sicht. Der erste Pokalsieg von 1960 ist nur bei den Endspielen dabei, mehr steht auf der Seite zur Saison 1960/61. Wo bloß der Monat steht, nennen die Quellen verschiedene Tage. „n. V.“ heißt nach Verlängerung, „i. E.“ im Elfmeterschießen. Stand es nach Hin- und Rückspiel gleich, zählten im Europapokal bis 2021 die Tore auswärts mehr.' ); ?> <?php echo dct_pokal_quelle( true ) . dct_csv_hinweis( 'pokal-und-europa' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
	</div>
</main>
<?php
get_footer();
