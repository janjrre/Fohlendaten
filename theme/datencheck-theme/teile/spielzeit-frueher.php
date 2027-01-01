<?php
/**
 * Eine Spielzeit vor der Bundesliga, 1949/50 bis 1964/65. Aus diesen Jahren gibt es die Abschlusstabelle, aber keine Liste aller Spiele.
 */
defined( 'ABSPATH' ) || exit;
$dct_z     = dct_vorzeit_spielzeit( $args['jahr'] );
$dct_foto  = dct_saisonfoto_html( $dct_z );
$dct_voll  = null !== $dct_z['tabelle'][0][1];
$dct_wege  = dct_vorzeit_wege( $dct_z );
$dct_blatt = function ( $ort ) use ( $dct_z ) {
	$html = '';
	foreach ( array( -1, 1 ) as $d ) {
		$html .= dct_blatt_link( $d, dct_spielzeit_url( $dct_z['jahr'] + $d ), dct_zeit_name( $dct_z['jahr'] + $d ) );
		$html .= $d < 0 ? '<a href="' . esc_url( get_permalink( dct_spielzeiten_seite() ) . '#vorher' ) . '">Alle Spielzeiten</a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . esc_attr( 'Spielzeiten' . ( 'unten' === $ort ? ', unten' : '' ) ) . '">' . $html . '</nav>';
};
// phpcs:disable WordPress.Security.EscapeOutput -- Die Funktionen liefern fertiges HTML und escapen selbst.
?>
<main id="main" class="zeit ist-frueher">
	<div class="zeit__kopf<?php echo $dct_foto ? ' hat-bild' : ''; ?>">
		<?php echo $dct_blatt( 'oben' ); ?>
		<h1><span>Gladbach in der Saison</span> <?php echo str_replace( '/', '/<wbr>', esc_html( dct_zeit_name( $dct_z['jahr'] ) ) ); ?></h1>
		<p class="zeit__rang<?php echo $dct_z['ab'] ? ' ist-ab' : ''; ?>"><?php echo esc_html( dct_spielzeit_rang( $dct_z ) ); ?></p>
		<p class="zeit__satz"><?php echo esc_html( dct_vorzeit_satz( $dct_z ) ) . ( isset( $dct_z['bank'] ) ? ' ' . dct_vorzeit_text( $dct_z['bank'] ) : '' ); ?></p>
		<?php echo $dct_foto; ?>
	</div>
	<div class="zeit__rest">
		<div class="frueher">
			<section aria-labelledby="z-text">
				<h2 class="ueberschrift" id="z-text"><?php echo esc_html( $dct_z['kopf'] ); ?></h2>
				<?php foreach ( $dct_z['text'] as $dct_t ) : ?><p><?php echo dct_vorzeit_text( $dct_t ); ?></p><?php endforeach; ?>
			</section>
			<?php if ( ! empty( $dct_z['spiele'] ) ) : ?>
			<section class="archiv__liste zeit__spiele" aria-labelledby="z-spiele">
				<h2 class="ueberschrift" id="z-spiele"><?php echo esc_html( $dct_z['partien'] ); ?></h2>
				<ol><?php foreach ( $dct_z['spiele'] as $dct_s ) : ?><li class="ist-<?php echo $dct_s[0] > $dct_s[1] ? 's' : ( $dct_s[0] === $dct_s[1] ? 'u' : 'n' ); ?>"><b><?php echo (int) $dct_s[0] . ':' . (int) $dct_s[1]; ?></b><p><?php echo esc_html( $dct_s[2] ); ?><small><?php echo esc_html( $dct_s[3] ); ?></small></p></li><?php endforeach; ?></ol>
				<?php if ( ! empty( $dct_z['elf'] ) ) : ?><p class="frueher__elf"><b>Die Elf im Finale:</b> <?php echo dct_aufzaehlung( array_map( fn( $id ) => dct_gladbacher_link( dct_gladbacher()[ $id ] ), $dct_z['elf'] ) ); ?>.</p><?php endif; ?>
			</section>
			<?php endif; ?>
			<section class="frueher__zahlen" aria-labelledby="z-zahlen">
				<h2 class="ueberschrift" id="z-zahlen">Spiele und Tore</h2>
				<?php if ( $dct_voll ) : ?>
				<h3><?php echo esc_html( $dct_z['s'] + $dct_z['u'] + $dct_z['n'] . ' Spiele' ); ?></h3>
				<ul role="list"><li class="ist-s"><?php echo esc_html( dct_menge( $dct_z['s'], 'Sieg', 'Siege' ) ); ?></li><li class="ist-u"><?php echo (int) $dct_z['u']; ?> Unentschieden</li><li class="ist-n"><?php echo esc_html( dct_menge( $dct_z['n'], 'Niederlage', 'Niederlagen' ) ); ?></li></ul>
				<?php echo dct_kaestchen( array( 's' => $dct_z['s'], 'u' => $dct_z['u'], 'n' => $dct_z['n'] ) ); ?>
				<?php endif; ?>
				<h3><?php echo (int) $dct_z['tore']; ?> Tore</h3>
				<?php echo dct_kaestchen( array( 's' => $dct_z['tore'] ) ); ?>
				<h3><?php echo (int) $dct_z['gegen']; ?> Gegentore</h3>
				<?php echo dct_kaestchen( array( 'n' => $dct_z['gegen'] ) ); ?>
			</section>
		</div>
		<section class="zeit__tabelle" aria-labelledby="z-tabelle">
			<h2 class="ueberschrift" id="z-tabelle">Die Tabelle am Ende</h2>
			<div class="rolle"><table class="tabelle"><thead><tr><th scope="col"><abbr title="Platz" aria-hidden="true">Pl.</abbr><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><?php if ( $dct_voll ) : ?><th scope="col"><abbr title="Siege" aria-hidden="true">S</abbr><span class="screen-reader-text">Siege</span></th><th scope="col"><abbr title="Unentschieden" aria-hidden="true">U</abbr><span class="screen-reader-text">Unentschieden</span></th><th scope="col"><abbr title="Niederlagen" aria-hidden="true">N</abbr><span class="screen-reader-text">Niederlagen</span></th><?php endif; ?><th scope="col">Tore</th><th scope="col">Punkte</th></tr></thead><tbody>
				<?php foreach ( $dct_z['tabelle'] as $dct_i => $dct_t ) : ?><tr<?php echo 'Gladbach' === $dct_t[0] ? ' class="ist-wir"' : ''; ?>><td><?php echo (int) $dct_i + 1; ?></td><th scope="row"><?php echo esc_html( $dct_t[0] ); ?></th><?php if ( $dct_voll ) : ?><td><?php echo (int) $dct_t[1]; ?></td><td><?php echo (int) $dct_t[2]; ?></td><td><?php echo (int) $dct_t[3]; ?></td><?php endif; ?><td><?php echo (int) $dct_t[4] . ':' . (int) $dct_t[5]; ?></td><td><b><?php echo (int) $dct_t[6] . ':' . (int) $dct_t[7]; ?></b></td></tr><?php endforeach; ?>
			</tbody></table></div>
			<?php if ( $dct_wege ) : ?><p><?php echo esc_html( $dct_wege ); ?></p><?php endif; ?>
			<p class="klein">Ein Sieg brachte zwei Punkte. Hinter dem Doppelpunkt stehen die verlorenen. Bei gleichen Punkten zählte der Torquotient, also Tore geteilt durch Gegentore.</p>
			<p class="klein"><?php echo $dct_voll ? 'Tabelle: <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a>, Gerd Heuser und Andreas Werner. Alles andere: Wikipedia.' : 'Tabelle und alles andere: Wikipedia. Siege und Niederlagen sind dort für diese Liga nicht angegeben.'; ?></p>
		</section>
	</div>
	<?php $dct_storys = array_values( dct_spielzeit_geschichten( $dct_z['jahr'] ) ); ?>
	<?php if ( $dct_storys ) : ?>
	<section class="kull zeit__storys"><h2 class="ueberschrift">Aus dieser Spielzeit</h2><div class="kacheln"><?php foreach ( $dct_storys as $dct_i => $dct_p ) { dct_kachel( $dct_p, false, 'h3', count( $dct_storys ) > 1 ? dct_kachel_form( $dct_i, count( $dct_storys ) ) : 'halb-breit' ); } ?></div><?php dct_fotozeile( $dct_storys ); ?></section>
	<?php endif; ?>
	<?php $dct_k = dct_vorzeit_kacheln( $dct_z ); ?>
	<section class="zeit__auf" aria-label="Auffällig"><ul class="sind-<?php echo count( $dct_k ); ?>"><?php foreach ( $dct_k as $dct_a ) : ?><li><b><?php echo esc_html( $dct_a[0] ); ?></b><p><strong><?php echo esc_html( $dct_a[1] ); ?></strong><span><?php echo esc_html( $dct_a[2] ); ?></span></p></li><?php endforeach; ?></ul></section>
	<?php echo dct_vorzeit_kader( $dct_z ); ?>
	<?php echo dct_vorzeit_wand( $dct_z['jahr'] ); ?>
	<?php echo $dct_blatt( 'unten' ); ?>
</main>
