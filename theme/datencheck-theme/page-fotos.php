<?php
/**
 * Seite „Gladbach in Bildern“: die Fotos nach Jahrzehnten, auf dem Handy je Jahrzehnt ein Streifen zum Wischen.
 * Ein Tipp macht ein Foto groß. Ohne Skript öffnet er das Bild selbst.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_album  = dct_album();
$dct_zehner = array();
foreach ( $dct_album as $dct_f ) {
	$dct_zehner[ intdiv( $dct_f['tag'], 100000 ) * 10 ][] = $dct_f;
}
// Ein Jahrzehnt fängt mit Gladbach an. Die Stadien der anderen stehen am Ende.
foreach ( $dct_zehner as $dct_z => $dct_l ) {
	usort( $dct_zehner[ $dct_z ], fn( $a, $b ) => dct_album_fremd( $a ) <=> dct_album_fremd( $b ) );
}
?>
<main id="main" class="album">
	<header class="titelkopf">
		<h1><?php the_title(); ?></h1>
		<?php if ( $dct_album ) : ?>
			<p class="titelkopf__fazit"><?php echo esc_html( count( $dct_album ) . ' Fotos von ' . intdiv( $dct_album[0]['tag'], 10000 ) . ' bis ' . intdiv( end( $dct_album )['tag'], 10000 ) . '. Tipp eins an, dann wird es groß.' ); ?></p>
			<nav class="begriffe__liste" aria-label="Jahrzehnte"><ul><?php foreach ( $dct_zehner as $dct_z => $dct_l ) : ?><li><a href="#ab-<?php echo (int) $dct_z; ?>"><?php echo (int) $dct_z; ?>er</a></li><?php endforeach; ?></ul></nav>
		<?php endif; ?>
	</header>
	<?php foreach ( $dct_zehner as $dct_z => $dct_l ) : $dct_t = dct_album_taten( $dct_z ); ?>
		<?php for ( $dct_leer = ( $dct_davor ?? $dct_z ) + 10; $dct_leer < $dct_z; $dct_leer += 10 ) : ?>
	<section class="album__zeit album__zeit--leer" aria-labelledby="t-<?php echo (int) $dct_leer; ?>"><div class="album__wann"><h2 id="t-<?php echo (int) $dct_leer; ?>"><?php echo (int) $dct_leer; ?>er</h2></div><p>Aus diesen Jahren haben wir noch kein Foto gefunden, das wir zeigen dürfen.</p></section>
		<?php endfor; $dct_davor = $dct_z; ?>
	<section class="album__zeit" id="ab-<?php echo (int) $dct_z; ?>" aria-labelledby="t-<?php echo (int) $dct_z; ?>">
		<div class="album__wann"><h2 id="t-<?php echo (int) $dct_z; ?>"><?php echo (int) $dct_z; ?>er</h2><p class="album__zahl"><?php echo esc_html( 1 === count( $dct_l ) ? 'Ein Foto' : count( $dct_l ) . ' Fotos' ); ?></p><?php if ( $dct_t ) : ?><ul><?php foreach ( $dct_t as $dct_w ) : ?><li<?php echo str_starts_with( $dct_w, 'Ab' ) ? ' class="ist-abstieg"' : ''; ?>><?php echo esc_html( $dct_w ); ?></li><?php endforeach; ?></ul><?php endif; ?></div>
		<ul class="album__fotos">
			<?php
			// Hochformate zeigt die Übersicht als Quadrat, sonst wird der Text darunter zu schmal und zu lang. Groß ist das ganze Foto zu sehen.
			$dct_masse  = array_map( fn( $f ) => (float) dct_foto_mass( $f['id'] ), $dct_l );
			$dct_tablet = dct_album_reihen( $dct_masse, 3.9, 3 );
			$dct_breit  = dct_album_reihen( $dct_masse, 4.4 );
			foreach ( $dct_l as $dct_i => $dct_f ) :
				$dct_v = $dct_masse[ $dct_i ];
				$dct_w = $dct_f['tag'] % 100 ? strtotime( $dct_f['tag'] . ' 12:00' ) : 0;
				$dct_w = $dct_w && $dct_w < time() ? ( dct_zettel_am( $dct_w ) ?: dct_zettel_am( $dct_w, true ) ) : '';
				?>
			<li id="foto-<?php echo esc_attr( $dct_f['id'] ); ?>" style="<?php echo esc_attr( vsprintf( '--v:%s;--ta:%s;--tl:%d;--ba:%s;--bl:%d', array( $dct_v, ...$dct_tablet[ $dct_i ], ...$dct_breit[ $dct_i ] ) ) ); ?>"><figure>
				<a href="<?php echo esc_url( dct_foto_url( $dct_f['id'], 'full' ) ); ?>" data-ort="<?php echo esc_url( $dct_f['url'] ); ?>"<?php echo $dct_w ? ' data-spiel="' . esc_url( $dct_w ) . '"' : ''; ?> data-titel="<?php echo esc_attr( $dct_f['titel'] ); ?>"><?php
				$dct_groesse = '(max-width:639px) and (min-resolution:2.1dppx) ' . ( 1 === count( $dct_l ) ? '63vw, (max-width:639px) 100vw, ' : round( $dct_v * 9 ) . 'rem, (max-width:639px) ' . round( $dct_v * 13.5 ) . 'rem, ' ) . '(min-width:960px) ' . round( ( 1 === count( $dct_l ) ? .6 : $dct_breit[ $dct_i ][0] ) * 61 ) . 'rem, ' . round( ( 1 === count( $dct_l ) ? .6 : $dct_tablet[ $dct_i ][0] ) * 92 ) . 'vw';
				$dct_erstes  = $dct_f === $dct_album[0];
				echo is_int( $dct_f['id'] ) ? wp_get_attachment_image( $dct_f['id'], '2048x2048', false, ( trim( (string) get_post_meta( $dct_f['id'], '_wp_attachment_image_alt', true ) ) === '' ? array( 'alt' => get_the_title( $dct_f['id'] ) ) : array() ) + ( $dct_erstes ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' ) ) + array( 'sizes' => $dct_groesse ) ) : dct_lager_html( dct_lager()[ $dct_f['id'] ], $dct_groesse, '', $dct_erstes ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
				?></a>
				<figcaption><?php echo dct_unterschrift( $dct_f['id'], 'kiel-1957' === $dct_f['id'] ? 'Das Holstein-Stadion in Kiel am 29. Juni 1957. Hier spielte Gladbach 1965 um den Aufstieg.' : null ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption>
			</figure></li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php endforeach; ?>
	<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content album__text"><?php the_content(); ?></div><?php endif; ?>
	<dialog class="gross" aria-label="Foto in groß" aria-describedby="gross-nr gross-foto gross-text">
		<div class="gross__oben"><span id="gross-nr"></span><button type="button" data-zu>Schließen</button></div>
		<div class="gross__bild"><img id="gross-foto" alt=""></div>
		<div class="gross__text"><div class="gross__was"></div><p class="gross__ort"><a class="pfeil" href="#"></a></p><p class="gross__ort gross__spiel" hidden><a class="pfeil" href="#">Das Spiel an diesem Tag</a></p></div>
		<div class="gross__knoepfe"><button type="button" data-weg="-1">Zurück</button><button type="button" data-weg="1" autofocus>Weiter</button></div>
		<p class="screen-reader-text" role="status"></p>
	</dialog>
</main>
<?php
get_footer();
