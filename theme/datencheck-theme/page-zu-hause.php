<?php
/**
 * Seite „Zu Hause“: zwei Tribünen aus allen Heimspielen, dazu Bökelberg gegen Borussia-Park, die längste Serie, die Gegner, sechs Eintrittskarten und die Zuschauer.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_heim_spiele();
$dct_berg = dct_heim_spiele( 'berg' );
$dct_park = dct_heim_spiele( 'park' );
$dct_zahl = fn( $n, $k = 0 ) => number_format( $n, $k, ',', '.' );
while ( have_posts() ) :
	the_post();
	if ( ! $dct_berg || ! $dct_park ) :
		?>
	<main id="main" class="daheim"><div class="titelkopf"><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Spieldaten sind gerade nicht da. Schau später noch einmal vorbei.</p></div></main>
		<?php
		continue;
	endif;
	$dct_b      = dct_bilanz( $dct_alle );
	$dct_offen  = count( dct_heim_offen() );
	$dct_fotos  = array( dct_foto( get_post() ), dct_foto( get_post(), 'foto_2' ) );
	$dct_weg    = dct_heim_auswaerts();
	$dct_rang   = dct_heim_rang();
	$dct_nie    = dct_heim_nie();
	$dct_serie  = dct_heim_serie();
	$dct_leute  = dct_heim_zuschauer();
	$dct_titel  = array_intersect_key( $dct_leute, array_flip( dct_heim_meister() ) );
	$dct_gegner = dct_heim_gegner();
	uksort( $dct_gegner, fn( $a, $b ) => strcasecmp( remove_accents( $a ), remove_accents( $b ) ) );
	?>
	<main id="main" class="daheim">
		<div class="daheim__oben">
			<header class="daheim__kopf">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( $dct_zahl( count( $dct_alle ) ) . ' Heimspiele auf zwei Tribünen. Jeder Platz ist ein Spiel, jede Reihe eine Saison. Unten am Tor sitzt die älteste.' ); ?> <span class="mit-js">Tipp auf einen Platz, dann siehst du das Spiel.</span></p>
			</header>
			<div class="daheim__wahl mit-js">
				<p><label for="h-gegner">Gegner</label><select id="h-gegner" autocomplete="off"><option value="">alle Gegner</option><?php foreach ( $dct_gegner as $dct_name => $dct_l ) : ?><option><?php echo esc_html( $dct_name ); ?></option><?php endforeach; ?></select></p>
				<p><label for="h-art">Ergebnis</label><select id="h-art" autocomplete="off"><option value="">alle Ergebnisse</option><option value="s">Siege</option><option value="u">Remis</option><option value="n">Niederlagen</option><option value="null">ohne Gegentor</option><option value="fuenf">fünf Tore und mehr</option></select></p>
			</div>
			<div role="status"><ul class="daheim__legende">
				<li class="ist-s"><b><?php echo (int) $dct_b[0]; ?></b> Siege</li><li class="ist-u"><b><?php echo (int) $dct_b[1]; ?></b> Remis</li><li class="ist-n"><b><?php echo (int) $dct_b[2]; ?></b> Niederlagen</li>
			</ul></div>
			<div class="daheim__tafel mit-js" aria-live="polite" aria-label="Das gewählte Spiel" role="group"></div>
			<?php foreach ( array( false, true ) as $dct_neu ) : ?>
			<section class="daheim__stadion daheim__stadion--<?php echo $dct_neu ? 'park' : 'berg'; ?>" aria-labelledby="h-<?php echo $dct_neu ? 'park' : 'berg'; ?>">
				<h2 id="h-<?php echo $dct_neu ? 'park' : 'berg'; ?>"><?php echo $dct_neu ? 'Borussia-Park' : 'Bökelberg'; ?> <span><?php echo $dct_neu ? 'Ligaspiele seit 2004' : 'Ligaspiele 1965 bis 2004'; ?></span></h2>
				<div class="daheim__raenge"><?php echo dct_heim_tribuene( $dct_neu ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div>
				<ul class="daheim__zeichen">
					<?php if ( $dct_neu ) : ?>
						<?php if ( $dct_offen ) : ?><li class="ist-offen"><?php echo esc_html( 'noch frei: ' . dct_menge( $dct_offen, 'Heimspiel', 'Heimspiele' ) . ' in dieser Saison' ); ?></li><?php endif; ?>
					<?php else : ?>
						<li class="ist-meister">am Ende Meister</li><li class="ist-fern">1978 umgebaut, drei Heimspiele in Rheydt und Düsseldorf</li>
					<?php endif; ?>
				</ul>
			</section>
			<?php endforeach; ?>
			<p class="daheim__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button></p>
		</div>
		<section class="daheim__vergleich" aria-labelledby="h-vergleich">
			<div class="daheim__text">
				<h2 class="ueberschrift" id="h-vergleich"><?php echo esc_html( dct_heim_urteil() ); ?></h2>
				<p>Alle fünf Meisterschaften fallen in die Zeit am Bökelberg, zwei der drei Jahre in der zweiten Liga auch. <?php echo esc_html( 'Auswärts holte Gladbach bis 2004 im Schnitt ' . $dct_zahl( $dct_weg[0], 2 ) . ' Punkte, seitdem ' . $dct_zahl( $dct_weg[1], 2 ) . '. Zu Hause waren es am Bökelberg ' . $dct_zahl( dct_heim_schnitt( $dct_berg ) - $dct_weg[0], 2 ) . ' mehr, im Borussia-Park sind es ' . $dct_zahl( dct_heim_schnitt( $dct_park ) - $dct_weg[1], 2 ) . ' mehr.' ); ?></p>
				<?php if ( $dct_fotos[0] && $dct_fotos[1] ) : ?>
				<div class="daheim__fotos">
					<?php foreach ( $dct_fotos as $dct_f ) : ?>
					<figure><?php echo dct_foto_html( $dct_f[0], 'halb', $dct_f[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_f[0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
			<table class="daheim__tabelle">
				<caption class="screen-reader-text">Heimspiele in der Liga am Bökelberg und im Borussia-Park</caption>
				<thead><tr><th scope="col">Bökelberg</th><td></td><th scope="col">Borussia-Park</th></tr></thead>
				<tbody>
					<?php foreach ( dct_heim_vergleich() as list( $dct_was, $dct_l, $dct_r, $dct_vorn ) ) : ?>
					<tr><td<?php echo 1 === $dct_vorn ? ' class="ist-vorn"' : ''; ?>><?php echo esc_html( $dct_l ); ?></td><th scope="row"><?php echo esc_html( $dct_was ); ?></th><td<?php echo 2 === $dct_vorn ? ' class="ist-vorn"' : ''; ?>><?php echo esc_html( $dct_r ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<?php if ( count( $dct_serie[0] ) > 9 ) : ?>
		<section class="daheim__serie" aria-labelledby="h-serie">
			<h2 class="ueberschrift" id="h-serie"><?php echo esc_html( count( $dct_serie[0] ) . ' Heimspiele, keine Niederlage' ); ?></h2>
			<p><?php echo esc_html( 'Von ' . dct_zeitspanne( $dct_serie[0][0]['datum'], end( $dct_serie[0] )['datum'] ) . ' gewann in der Liga niemand in Mönchengladbach.' . ( $dct_serie[1] ? ' Dann kam am ' . wp_date( 'j. F', $dct_serie[1]['datum'] ) . ' ' . $dct_serie[1]['gegner'] . ' und gewann ' . $dct_serie[1]['gegen'] . ':' . $dct_serie[1]['tore'] . '.' : '' ) ); ?></p>
			<ol><?php echo dct_heim_kette( $dct_serie[0], $dct_serie[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
		</section>
		<?php endif; ?>
		<?php if ( count( $dct_rang ) > 9 ) : ?>
		<section class="daheim__gaeste" aria-labelledby="h-gaeste">
			<h2 class="ueberschrift" id="h-gaeste"><?php echo esc_html( 'Kein Gast ist so unangenehm wie ' . ( 'HSV' === $dct_rang[0]['name'] ? 'der HSV' : $dct_rang[0]['name'] ) ); ?></h2>
			<p class="unterzeile">Gladbachs Punkte je Heimspiel, Gegner mit mindestens 15 Spielen in Mönchengladbach</p>
			<div>
				<?php foreach ( array( 'Hier blieb oft etwas liegen' => array_slice( $dct_rang, 0, 5 ), 'Gern gesehene Gäste' => array_reverse( array_slice( $dct_rang, -5 ) ) ) as $dct_titelzeile => $dct_liste ) : ?>
				<div>
					<h3><?php echo esc_html( $dct_titelzeile ); ?></h3>
					<ol>
						<?php foreach ( $dct_liste as $dct_g ) : ?>
							<?php $dct_url = dct_duell_url( $dct_g['name'] ); ?>
						<li><b><?php echo esc_html( $dct_zahl( $dct_g['punkte'], 2 ) ); ?></b><p><strong><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( $dct_g['name'] ) . '</a>' : esc_html( $dct_g['name'] ); ?></strong><span><?php echo esc_html( dct_menge( $dct_g['bilanz'][0], 'Sieg', 'Siege' ) . ', ' . $dct_g['bilanz'][1] . ' Remis, ' . dct_menge( $dct_g['bilanz'][2], 'Niederlage', 'Niederlagen' ) ); ?></span></p><div class="daheim__balken" aria-hidden="true"><?php echo dct_bilanz_balken( $dct_g['bilanz'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></div></li>
						<?php endforeach; ?>
					</ol>
				</div>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $dct_nie ) > 3 ) : ?>
			<p class="daheim__nie"><?php echo esc_html( 'Nie gewonnen haben hier ' . dct_aufzaehlung( array_map( fn( $n, $k ) => $n . ' (' . $k . ' Spiele)', array_keys( array_slice( $dct_nie, 0, 4, true ) ), array_slice( $dct_nie, 0, 4 ) ) ) . '.' ); ?></p>
			<?php endif; ?>
		</section>
		<?php endif; ?>
		<section class="daheim__karten" aria-labelledby="h-karten">
			<h2 id="h-karten">Sechs Karten zum Aufheben</h2>
			<ul>
				<?php foreach ( dct_heim_karten() as list( $dct_was, $dct_s, $dct_auch ) ) : ?>
					<?php $dct_url = dct_zettel_am( $dct_s['datum'] ); ?>
				<li class="billett">
					<div><h3><?php echo $dct_url ? '<a href="' . esc_url( $dct_url ) . '">' . esc_html( $dct_was ) . '</a>' : esc_html( $dct_was ); ?></h3>
					<p class="billett__stand"><?php echo (int) $dct_s['tore'] . ':' . (int) $dct_s['gegen']; ?></p>
					<p><?php echo esc_html( dct_gegen( $dct_s ) ); ?><br><?php echo esc_html( wp_date( 'j. F Y', $dct_s['datum'] ) ); ?></p><?php if ( $dct_auch ) : ?><p class="klein"><?php echo esc_html( $dct_auch ); ?></p><?php endif; ?></div>
					<p class="billett__abriss"><span>Reihe</span> <b><?php echo esc_html( dct_zeit_name( $dct_s['saison'] ) ); ?></b> <span>Platz</span> <b><?php echo (int) ( 1 + array_search( $dct_s['tag'], array_column( array_values( array_filter( $dct_alle, fn( $s ) => $s['saison'] === $dct_s['saison'] ) ), 'tag' ), true ) ); ?></b></p>
				</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php if ( count( $dct_leute ) > 40 && count( $dct_titel ) > 4 ) : $dct_berg = array_filter( $dct_leute, fn( $j ) => $j < 2004, ARRAY_FILTER_USE_KEY ); ?>
		<section class="daheim__leute" aria-labelledby="h-leute">
			<div class="daheim__text">
				<h2 class="ueberschrift" id="h-leute">Fünfmal Meister, und trotzdem war Platz</h2>
				<p><?php echo esc_html( 'In den Meisterjahren kamen im Schnitt ' . $dct_zahl( round( array_sum( $dct_titel ) / count( $dct_titel ), -2 ) ) . ' Zuschauer an den Bökelberg, rund 35.000 passten hinein. Am leersten war es dort ' . dct_zeit_name( (int) array_search( min( $dct_berg ), $dct_berg, true ) ) . ' mit ' . $dct_zahl( min( $dct_berg ) ) . '. Mehr als 30.000 im Schnitt kamen erst in den Neunzigern.' ); ?></p>
				<?php if ( dct_seite_url( 'zuschauer' ) ) : ?><p><a class="pfeil" href="<?php echo esc_url( dct_seite_url( 'zuschauer' ) ); ?>">Jede Saison als Blick ins Stadion</a></p><?php endif; ?>
			</div>
			<figure>
				<p class="unterzeile">Zuschauer je Heimspiel in der Liga, im Schnitt der Saison</p>
				<ol class="daheim__saeulen" style="--n:<?php echo count( $dct_leute ); ?>;--voll:<?php echo esc_attr( round( 34500 / DCT_HUETTE_HOCH * 100, 1 ) ); ?>%;--berg:<?php echo esc_attr( round( count( array_filter( array_keys( $dct_leute ), fn( $j ) => $j < 2004 ) ) / count( $dct_leute ) * 100, 2 ) ); ?>%">
					<?php foreach ( $dct_leute as $dct_j => $dct_n ) : ?>
					<li<?php echo isset( $dct_titel[ $dct_j ] ) ? ' class="ist-meister"' : ( $dct_j >= 2004 ? ' class="ist-park"' : '' ); ?> style="--h:<?php echo esc_attr( round( $dct_n / DCT_HUETTE_HOCH * 100, 1 ) ); ?>%"><i></i><span class="screen-reader-text"><?php echo esc_html( dct_zeit_name( $dct_j ) . ': ' . $dct_zahl( $dct_n ) ); ?></span></li>
					<?php endforeach; ?>
				</ol>
				<p class="daheim__jahre" aria-hidden="true" style="--n:<?php echo count( $dct_leute ); ?>"><?php foreach ( array_keys( $dct_leute ) as $dct_i => $dct_j ) : ?><?php if ( 0 === $dct_j % 10 ) : ?><span style="grid-column:<?php echo (int) $dct_i + 1; ?>/span <?php echo (int) min( 10, count( $dct_leute ) - $dct_i ); ?>"><?php echo (int) $dct_j; ?></span><?php endif; ?><?php endforeach; ?></p>
				<ul class="daheim__leutelegende"><li class="ist-meister">Meisterjahre</li><li>Bökelberg</li><li class="ist-park">Borussia-Park</li></ul>
				<figcaption class="klein">Von 2019/20 bis 2021/22 blieben wegen Corona viele Plätze leer. Die alten Zahlen sind oft gerundet. Ohne die drei Spiele, die 1978 woanders stattfanden.</figcaption>
			</figure>
		</section>
		<?php endif; ?>
		<section class="daheim__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<h2>So zählen wir</h2>
			<p>Dabei sind alle Heimspiele in der Bundesliga und der zweiten Liga seit dem Aufstieg 1965, ohne Pokal, Europapokal und Relegation. Ein Sieg zählt überall drei Punkte, auch vor 1995. 1991/92 hat zwei Plätze mehr, weil damals 20 Vereine in der Bundesliga spielten. Der Vergleich der beiden Stadien lässt die drei Spiele aus dem Frühjahr 1978 weg.</p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> Zuschauer: bis 2008/09 <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a>, danach die Saisonartikel der <a href="https://de.wikipedia.org/wiki/Fu%C3%9Fball-Bundesliga" rel="noopener">Wikipedia</a>. Spielorte und Fassungsvermögen: <a href="https://de.wikipedia.org/wiki/Liste_der_Fu%C3%9Fball-Bundesliga-Spielst%C3%A4tten" rel="noopener">Wikipedia</a>.</p>
		</section>
		<script type="application/json" id="h-daten"><?php echo wp_json_encode( dct_heim_daten(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	</main>
	<?php
endwhile;
get_footer();
