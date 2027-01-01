<?php
/**
 * Seite „Auswärts“: die Karte aller Reisen, dazu was die Entfernung ausmacht, die besten und schlechtesten Ziele und die weitesten Fahrten.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_reisen = dct_reisen();
$dct_km     = dct_reise_km( $dct_reisen );
$dct_je     = array_count_values( array_map( fn( $s ) => max( 1, $s['wett'] ), $dct_reisen ) );
$dct_zahl   = fn( $n, $k = 0 ) => number_format( $n, $k, ',', '.' );
$dct_orte   = dct_reise_orte();
$dct_stufen = dct_reise_stufen();
$dct_rang   = dct_reise_rang();
$dct_weit   = dct_reise_weiteste();
$dct_enden  = array_column( $dct_stufen, 2 );
$dct_sinkt  = array_values( $dct_enden ) === ( function ( $l ) {
	rsort( $l );
	return $l;
} )( $dct_enden );
$dct_fern   = array_filter( dct_reise_liga(), fn( $s ) => $s['km'] >= 450 && 'München' !== $s['stadt'] );
$dct_bayern = array_values( array_filter( dct_reise_liga(), fn( $s ) => 'München' === $s['stadt'] ) );
$dct_weg    = min( 2, $dct_km / DCT_MOND );
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="reise" data-karte="<?php echo esc_url( get_template_directory_uri() . '/daten/landkarte.json?ver=' . DCT_VERSION ); ?>">
		<div class="reise__oben">
			<header class="reise__kopf">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( $dct_zahl( count( $dct_reisen ) ) . ' Spiele in ' . count( $dct_orte ) . ' Städten. Jede Entfernung ist von Mönchengladbach aus gemessen.' ); ?></p>
				<ul class="reise__legende"><li class="ist-s">mehr Siege</li><li class="ist-u">gleich viele</li><li class="ist-n">mehr Niederlagen</li><li class="ist-gross">größer: öfter dort</li></ul>
			</header>
			<div class="reise__bild">
				<fieldset class="reise__blick mit-js"><legend class="screen-reader-text">Ausschnitt</legend><?php foreach ( array( 'nah' => 'Rhein und Ruhr', 'land' => 'Deutschland', 'europa' => 'Europa' ) as $dct_w => $dct_name ) : ?><label><input type="radio" name="r-blick" value="<?php echo esc_attr( $dct_w ); ?>"<?php checked( $dct_w, 'land' ); ?>><span><?php echo esc_html( $dct_name ); ?></span></label><?php endforeach; ?></fieldset>
				<div class="reise__karte"><?php echo dct_reise_svg(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?><p class="reise__stand" aria-hidden="true" hidden><b></b><span></span></p></div>
				<div class="reise__lauf mit-js">
					<button type="button">Ab 1965 abspielen</button>
					<label class="screen-reader-text" for="r-bis">Reisen bis zur Saison</label>
					<input id="r-bis" type="range" min="<?php echo (int) $dct_reisen[0]['saison']; ?>" max="<?php echo (int) end( $dct_reisen )['saison']; ?>" value="<?php echo (int) end( $dct_reisen )['saison']; ?>">
				</div>
			</div>
			<div class="reise__tafel mit-js">
				<p class="reise__wahl"><label for="r-ort">Ort</label><select id="r-ort"><option value="">Auf die Karte tippen oder hier wählen</option></select></p>
				<figure class="reise__foto" hidden></figure>
				<div class="reise__ort" role="status"></div>
			</div>
		</div>
		<section class="reise__mond" aria-labelledby="r-mond">
			<div>
				<h2 id="r-mond"><?php echo esc_html( dct_reise_fazit( $dct_km ) ); ?></h2>
				<p><?php echo esc_html( $dct_zahl( $dct_km ) . ' Kilometer sind es zusammen, hin und zurück. Gerechnet ist das als Luftlinie. Auf der Straße wäre es noch mehr.' ); ?></p>
			</div>
			<svg viewBox="0 0 600 130" role="img" aria-label="<?php echo esc_attr( 'Die Strecke zwischen Erde und Mond: hin ganz, zurück zu ' . round( max( 0, $dct_weg - 1 ) * 100 ) . ' Prozent geschafft.' ); ?>">
				<circle class="reise__erde" cx="42" cy="65" r="38"/><circle class="reise__trabant" cx="582" cy="65" r="11"/>
				<path class="reise__offen" d="M88 52H564M88 78H564"/>
				<path class="reise__fertig" d="<?php echo esc_attr( 'M88 52H' . round( 88 + 476 * min( 1, $dct_weg ), 1 ) . ( $dct_weg > 1 ? 'M564 78H' . round( 564 - 476 * ( $dct_weg - 1 ), 1 ) : '' ) ); ?>"/>
				<text x="326" y="36" text-anchor="middle">hin, 384.400 km</text><text x="326" y="106" text-anchor="middle">zurück</text>
			</svg>
		</section>
		<section class="reise__weit" aria-labelledby="r-weit">
			<div>
				<h2 class="ueberschrift" id="r-weit"><?php echo $dct_sinkt ? 'Je weiter weg, desto weniger Punkte' : 'Punkte nach Entfernung'; ?></h2>
				<p><?php echo esc_html( 'In die letzte Gruppe fällt München. Dort trat Gladbach ' . dct_mal( count( $dct_bayern ) ) . ' in der Liga an und gewann ' . dct_mal( dct_bilanz( $dct_bayern )[0] ) . '. Ohne München läge der Schnitt bei ' . $dct_zahl( dct_reise_punkte( $dct_fern ), 2 ) . ' Punkten.' ); ?></p>
			</div>
			<figure>
				<p class="klein">Punkte je Auswärtsspiel in der Liga, nach Luftlinie</p>
				<ul class="reise__stufen">
					<?php foreach ( $dct_stufen as $dct_i => $dct_s ) : ?>
						<li><span><?php echo esc_html( $dct_s[0] ); ?></span><i style="--w:<?php echo esc_attr( round( $dct_s[2] / max( $dct_enden ), 3 ) ); ?>"><b><?php echo esc_html( $dct_zahl( $dct_s[2], 2 ) ); ?></b></i><small><?php echo esc_html( dct_menge( $dct_s[1], 'Spiel', 'Spiele' ) ); ?></small></li>
					<?php endforeach; ?>
				</ul>
				<figcaption class="klein"><?php echo $dct_sinkt ? 'An der langen Fahrt muss das nicht liegen. Es kommt auch darauf an, wer dort spielt. ' : ''; ?>Ein Sieg zählt überall drei Punkte, auch vor 1995.</figcaption>
			</figure>
		</section>
		<section class="reise__ziele" aria-labelledby="r-ziele">
			<h2 class="ueberschrift" id="r-ziele"><?php echo esc_html( dct_reise_rang_satz( $dct_rang ) ); ?></h2>
			<p class="klein">Punkte je Ligaspiel, Städte mit mindestens zehn Spielen</p>
			<div>
				<?php foreach ( array( 'Hier war etwas zu holen' => array_slice( $dct_rang, 0, 6 ), 'Hier meistens nicht' => array_reverse( array_slice( $dct_rang, -6 ) ) ) as $dct_titel => $dct_liste ) : ?>
					<div>
						<h3><?php echo esc_html( $dct_titel ); ?></h3>
						<ol>
							<?php foreach ( $dct_liste as $dct_o ) : ?>
								<li><b><?php echo esc_html( $dct_zahl( $dct_o['punkte'], 2 ) ); ?></b><p><strong><?php echo esc_html( $dct_o['stadt'] ); ?></strong><span><?php echo esc_html( dct_menge( $dct_o['bilanz'][0], 'Sieg', 'Siege' ) . ', ' . $dct_o['bilanz'][1] . ' Remis, ' . dct_menge( $dct_o['bilanz'][2], 'Niederlage', 'Niederlagen' ) ); ?></span></p><i class="reise__balken" aria-hidden="true"><?php echo dct_bilanz_balken( $dct_o['bilanz'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></i></li>
							<?php endforeach; ?>
						</ol>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="reise__fern" aria-labelledby="r-fern">
			<h2 id="r-fern"><?php echo esc_html( 'Am weitesten weg: ' . $dct_weit[0]['stadt'] ); ?></h2>
			<ol>
				<?php foreach ( $dct_weit as $dct_o ) : ?>
					<li><h3><?php echo esc_html( $dct_o['stadt'] ); ?></h3><p class="reise__km"><?php echo esc_html( $dct_zahl( $dct_o['km'] ) . ' km' ); ?></p>
						<ul><?php foreach ( $dct_o['spiele'] as $dct_s ) : ?><li class="ist-<?php echo esc_attr( dct_duell_art( $dct_s ) ); ?>"><b><?php echo (int) $dct_s['tore'] . ':' . (int) $dct_s['gegen']; ?></b> <?php echo esc_html( $dct_s['gegner'] . ', ' . wp_date( $dct_s['sicher'] ? 'F Y' : 'Y', $dct_s['datum'] ) ); ?></li><?php endforeach; ?></ul></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="reise__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<h2>So rechnen wir</h2>
			<p><?php echo esc_html( 'Dabei sind ' . $dct_zahl( $dct_je[1] ) . ' Auswärtsspiele in der Liga, ' . $dct_je[2] . ' im DFB-Pokal und ' . $dct_je[3] . ' im Europapokal, Endspiele auf neutralem Platz mitgezählt. Die Relegation 2011 fehlt.' ); ?> Die Strecke geht immer in die Stadt des Gegners, außer wir wissen, dass woanders gespielt wurde. Bei kleinen Vereinen im Pokal kann das im Einzelfall ein anderer Platz gewesen sein. Ein Elfmeterschießen zählt als Remis.</p>
			<p class="klein"><?php echo dct_archiv_quelle() . ' ' . dct_pokal_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?> Orte: <a href="https://www.geonames.org/" rel="noopener">GeoNames</a>, <a href="https://creativecommons.org/licenses/by/4.0/deed.de" rel="license noopener">CC BY 4.0</a>. Umrisse: <a href="https://www.naturalearthdata.com/" rel="noopener">Natural Earth</a>, gemeinfrei.</p>
		</section>
		<script type="application/json" id="r-daten"><?php echo wp_json_encode( dct_reise_daten(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	</main>
	<?php
endwhile;
get_footer();
