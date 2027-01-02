<?php
/**
 * Ein Gladbacher: Laufbahn, Geschichte, Saison für Saison, Tore, Weggefährten und Steckbrief.
 */
defined( 'ABSPATH' ) || exit;
$dct_e      = $args['mann'];
$dct_alle   = dct_gladbacher();
$dct_s      = $dct_e['wer'] ? dct_torjaeger()[ $dct_e['wer'] ] ?? null : null;
$dct_d      = $dct_s ? dct_torseite( $dct_s ) : null;
$dct_nach   = dct_gladbacher_nach( $dct_e );
$dct_text   = dct_gladbacher_texte()[ $dct_e['id'] ] ?? array();
$dct_foto   = dct_gladbacher_foto( $dct_e, $dct_s );
$dct_lager  = $dct_foto ? null : dct_lager_zur_zeit( $dct_e );
$dct_rand   = dct_gladbacher_gross( $dct_e['id'] ) && dct_gladbacher_rand( $dct_e );
$dct_bahn   = dct_gladbacher_laufbahn( $dct_e );
$dct_zeiten = dct_gladbacher_jahre( $dct_e, $dct_d ? $dct_d['saisons'] : array() );
$dct_mit    = dct_gladbacher_mit( $dct_e, max( 5, min( 8, count( $dct_e['j'] ) ) ) );
$dct_einmal = $dct_mit && 1 === $dct_mit[0][1];
$dct_neue   = dct_gladbacher_neue( $dct_e );
$dct_fakten = dct_gladbacher_fakten( $dct_e, $dct_s );
$dct_pass   = dct_gladbacher_pass( $dct_e );
$dct_eigen  = dct_gladbacher_besonderes( $dct_e, $dct_s );
$dct_dazu   = dct_spieler_beitraege( array( 'name' => $dct_e['n'] ) );
$dct_wege   = dct_torseite_wege( array( 'name' => $dct_e['n'], 'wer' => $dct_e['wer'] ? $dct_e['wer'] : $dct_nach ) );
if ( isset( dct_turniere_wer()[ $dct_e['id'] ] ) && dct_seite_url( 'wm-und-em' ) ) {
	$dct_wege[] = array( dct_seite_url( 'wm-und-em' ), 'Alle Gladbacher bei WM und EM' );
}
$dct_viele  = $dct_s && $dct_s['liga'] > 9;
$dct_tore   = $dct_s ? $dct_s['liga'] + $dct_s['zweite'] + $dct_s['pokal'] + $dct_s['europa'] + $dct_s['relegation'] : 0;
$dct_vor    = $dct_nach === $dct_e['n'] ? '' : trim( substr( $dct_e['n'], 0, -strlen( $dct_nach ) ) );
$dct_reihe  = array_keys( $dct_alle );
$dct_hier   = array_search( $dct_e['id'], $dct_reihe, true );
$dct_blatt  = function ( $ort ) use ( $dct_alle, $dct_reihe, $dct_hier ) {
	$html = '';
	$nah  = array_map( fn( $d ) => $dct_alle[ $dct_reihe[ $dct_hier + $d ] ?? '' ] ?? null, array( -1 => -1, 0 => 0, 1 => 1 ) );
	$oft  = array_count_values( array_map( 'dct_gladbacher_nach', array_filter( $nah ) ) );
	foreach ( array( -1, 1 ) as $d ) {
		$wer   = $nah[ $d ];
		$name  = $wer ? dct_gladbacher_nach( $wer ) : '';
		$html .= $wer ? dct_blatt_link( $d, dct_gladbacher_url( $wer['id'] ), ( $oft[ $name ] > 1 && $name !== $wer['n'] ? mb_substr( $wer['n'], 0, 1 ) . '. ' : '' ) . $name ) : dct_blatt_link( $d );
		$html .= $d < 0 ? '<a href="' . esc_url( dct_seite_url( 'gladbacher' ) ) . '">Alle<span class="blaettern__rest"> Gladbacher</span></a>' : '';
	}
	return '<nav class="blaettern" aria-label="' . esc_attr( 'Gladbacher' . ( 'unten' === $ort ? ', unten' : '' ) ) . '">' . $html . '</nav>';
};
// Die Achse der Laufbahn: volle fünf Jahre, bei langen Laufbahnen volle Jahrzehnte.
$dct_von    = $dct_bahn ? min( array_column( $dct_bahn, 'von' ) ) : 0;
$dct_bis    = $dct_bahn ? max( array_map( fn( $b ) => $b['bis'] ?? ( $b['wir'] ? (int) current_datetime()->format( 'Y' ) : $b['von'] + 1 ), $dct_bahn ) ) : 0;
$dct_bis    = max( $dct_bis, $dct_von + 4 );
$dct_x      = fn( $jahr ) => round( ( $jahr - $dct_von ) / ( $dct_bis - $dct_von ) * 100, 2 );
$dct_schritt = $dct_bis - $dct_von > 24 ? 10 : ( $dct_bis - $dct_von > 11 ? 5 : 2 );
$dct_marken = array_filter( range( $dct_von, $dct_bis ), fn( $j ) => 0 === $j % $dct_schritt );
?>
<main id="main" class="mann">
	<header class="mann__kopf<?php echo esc_attr( dct_foto_klassen( $dct_foto ) ); ?>">
		<?php echo $dct_blatt( 'oben' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<div class="mann__name">
			<h1 style="--n:<?php echo (int) dct_wort( $dct_nach ); ?>"><?php if ( $dct_vor ) : ?><span><?php echo esc_html( $dct_vor ); ?></span> <?php endif; ?><?php echo esc_html( $dct_nach ); ?></h1>
			<?php if ( ! empty( $dct_text['satz'] ) ) : ?><p class="mann__satz"><?php echo esc_html( $dct_text['satz'] ); ?></p><?php endif; ?>
			<p class="mann__wer"><?php echo esc_html( ( dct_gladbacher_position( $dct_e ) ? dct_gladbacher_position( $dct_e ) : 'Spieler' ) . ' bei Borussia Mönchengladbach' . ( $dct_e['z'] ? ', ' . dct_gladbacher_zeit( $dct_e ) : '' ) ); ?></p>
			<?php if ( $dct_e['sp'] || $dct_tore ) : ?><ul class="mann__zahlen">
				<?php if ( $dct_e['sp'] ) : ?><li><b><?php echo (int) $dct_e['sp']; ?></b> <?php echo 1 === $dct_e['sp'] ? 'Ligaspiel' : 'Ligaspiele'; ?></li><?php endif; ?>
				<?php if ( $dct_tore ) : ?><li><b><?php echo (int) $dct_tore; ?></b> <?php echo $dct_e['z'] && $dct_e['z'][0][0] < 1965 ? 'Tore seit 1965' : ( 1 === $dct_tore ? 'Pflichtspieltor' : 'Pflichtspieltore' ); ?></li><?php endif; ?>
			</ul><?php endif; ?>
		</div>
		<?php if ( $dct_foto ) : ?><figure><?php echo dct_foto_html( $dct_foto, 'text', '', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- Bild aus WordPress ?><figcaption><?php echo dct_unterschrift( $dct_foto ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure><?php endif; ?>
	</header>
	<?php if ( count( $dct_bahn ) > 1 ) : ?>
	<section class="mann__bahn" aria-labelledby="m-bahn">
		<h2 id="m-bahn">Vor Gladbach, in&nbsp;Gladbach und danach</h2>
		<ol style="--teile:<?php echo count( $dct_marken ); ?>">
			<?php foreach ( $dct_bahn as $dct_b ) : $dct_ende = $dct_b['bis'] ?? ( $dct_b['wir'] ? $dct_bis : min( $dct_bis, $dct_b['von'] + 1 ) ); $dct_w = max( 1.5, $dct_x( $dct_ende ) - $dct_x( $dct_b['von'] ) ); ?>
			<li<?php echo $dct_b['wir'] ? ' class="ist-wir"' : ''; ?>><p><b><?php echo esc_html( preg_replace( '/ (?=[IVX\d]+$)/', "\u{a0}", $dct_b['verein'] ) ); ?></b> <span><?php echo esc_html( ( null === $dct_b['bis'] ? 'ab ' . $dct_b['von'] : ( $dct_b['bis'] === $dct_b['von'] ? $dct_b['von'] : $dct_b['von'] . ' bis ' . $dct_b['bis'] ) ) . ( $dct_b['leihe'] ? ', Leihe' : '' ) ); ?></span></p><i style="--x:<?php echo esc_attr( min( 100 - $dct_w, $dct_x( $dct_b['von'] ) ) ); ?>%;--w:<?php echo esc_attr( $dct_w ); ?>%" aria-hidden="true"></i><small><?php echo esc_html( null === $dct_b['sp'] ? '' : dct_menge( $dct_b['sp'], 'Spiel', 'Spiele' ) . ( $dct_b['t'] ? ', ' . dct_menge( $dct_b['t'], 'Tor', 'Tore' ) : '' ) ); ?></small></li>
			<?php endforeach; ?>
		</ol>
		<p class="mann__achse" aria-hidden="true"><?php foreach ( $dct_marken as $dct_j ) : ?><span style="--x:<?php echo esc_attr( $dct_x( $dct_j ) ); ?>%"><?php echo (int) $dct_j; ?></span><?php endforeach; ?></p>
	</section>
	<?php endif; ?>
	<?php
	// Ein Geburtstag oder ein geteilter Vorname gehört nicht in Riesenschrift vor die Geschichte. Hat einer nur solche Kleinigkeiten, stehen sie ruhig darunter.
	$dct_leise = $dct_eigen && $dct_eigen[0]['p'] < 54 && ! empty( $dct_text['text'] );
	$dct_dinge = function ( $leise ) use ( $dct_eigen, $dct_nach ) {
		?>
	<section class="mann__eigen<?php echo $leise ? ' ist-leise' : ''; ?>" aria-labelledby="m-eigen">
		<h2 id="m-eigen"><?php echo esc_html( 1 === count( $dct_eigen ) ? 'Eine Sache über ' . $dct_nach : dct_zahlwort( count( $dct_eigen ), true ) . ' Dinge über ' . $dct_nach ); ?></h2>
		<ol><?php foreach ( $dct_eigen as $dct_i => $dct_x3 ) : ?><?php $dct_gross = dct_gladbacher_wort( $dct_x3['wort'] ); ?><li><?php echo $dct_i || $leise ? '<b>' . esc_html( $dct_x3['wort'] ) . '</b>' : '<b style="--z:' . (int) $dct_gross[0] . '">' . $dct_gross[1] . '</b>'; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <p><?php echo $dct_x3['text']; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p></li><?php endforeach; ?></ol>
	</section>
		<?php
	};
	$dct_zeig = count( $dct_eigen ) > 1 || ( $dct_eigen && ( $dct_eigen[0]['p'] > 79 || ! dct_gladbacher_gross( $dct_e['id'] ) ) );
	if ( $dct_zeig && ! $dct_leise ) {
		$dct_dinge( false );
	}
	?>
	<?php
	// Ist die Geschichte kürzer als der Steckbrief daneben, rücken die Jahre links gleich darunter.
	$dct_kurz = ! $dct_lager && ! empty( $dct_text['text'] ) && mb_strlen( implode( '', (array) $dct_text['text'] ) ) < 130 * ( count( $dct_pass ) + count( $dct_e['f'] ) + count( $dct_fakten ) );
	?>
	<div class="mann__mitte<?php echo $dct_kurz ? ' ist-kurz' : ''; ?><?php echo empty( $dct_text['text'] ) ? ' ist-ohne-text' : ( dct_gladbacher_gross( $dct_e['id'] ) ? ' ist-gross' . ( $dct_rand ? ' hat-rand' : '' ) : '' ); ?>">
		<?php if ( ! empty( $dct_text['text'] ) ) : ?><section class="mann__geschichte" aria-labelledby="m-geschichte"><?php echo dct_gladbacher_geschichte( $dct_e['id'], $dct_foto ) . ( $dct_lager ? dct_lager_figur( $dct_lager, 'mann__archiv', dct_lager_zur_zeit_wort( $dct_e, $dct_lager[0] ), 'Ein freies Foto von ' . $dct_nach . ' haben wir noch nicht gefunden.', 'halb-breit', false, dct_sammel_bitte() ? '<a href="' . esc_url( dct_sammel_bitte() ) . '">Hast du eins gemacht?</a>' : '' ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></section><?php endif; ?>
		<section class="mann__pass" aria-labelledby="m-pass">
			<h2 class="ueberschrift" id="m-pass">Steckbrief</h2>
			<dl><?php foreach ( $dct_pass as $dct_k => $dct_w ) : ?><div><dt><?php echo esc_html( $dct_k ); ?></dt><dd><?php echo ( 'Geboren' === $dct_k ? dct_tage_am( esc_html( $dct_w ), $dct_e['g'] ) : esc_html( $dct_w ) ) . ( 'Geboren' === $dct_k ? dct_wiege_verweis( $dct_e['id'] ) : ( 'Länderspiele' === $dct_k ? dct_nation_verweis( $dct_e['id'] ) : ( str_starts_with( $dct_k, 'Nummer' ) ? dct_nummern_verweis( $dct_e['id'] ) : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div><?php endforeach; ?><?php foreach ( $dct_e['f'] as $dct_f ) : if ( isset( $dct_alle[ $dct_f[1] ] ) ) : ?><div><dt><?php echo esc_html( $dct_f[0] ); ?></dt><dd><?php echo dct_gladbacher_link( $dct_alle[ $dct_f[1] ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div><?php endif; endforeach; ?><?php foreach ( $dct_fakten as list( $dct_k, $dct_w ) ) : ?><div><dt><?php echo esc_html( $dct_k ); ?></dt><dd><?php echo esc_html( $dct_w ) . ( 'Mitspieler' === $dct_k ? dct_ecken_verweis( $dct_e['id'] ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></dd></div><?php endforeach; ?></dl>
		</section>
		<?php if ( $dct_zeiten ) : ?>
		<section class="mann__jahre" aria-labelledby="m-jahre">
			<h2 class="ueberschrift" id="m-jahre">Gladbach in seinen Jahren</h2>
			<p class="unterzeile"><?php echo esc_html( 'Der Platz am Saisonende. Je länger der Balken, desto besser' . ( $dct_tore ? '. Gezählt sind die Tore in allen Wettbewerben' . ( $dct_e['j'][0] < 1965 ? ' seit 1965' : '' ) : '' ) ); ?></p>
			<p class="mann__spalten" aria-hidden="true"><span>Platz</span><?php if ( $dct_tore ) : ?><span>Tore</span><?php endif; ?></p>
			<?php foreach ( $dct_zeiten as list( $dct_wer, $dct_liste ) ) : ?>
			<?php if ( $dct_wer ) : $dct_u = dct_bank_url( $dct_wer ); ?><h3>Trainer <?php echo $dct_u ? '<a href="' . esc_url( $dct_u ) . '">' . esc_html( $dct_wer ) . '</a>' : esc_html( $dct_wer ); ?></h3><?php endif; ?>
			<ol><?php foreach ( $dct_liste as $dct_z ) : $dct_u = dct_spielzeit_url( $dct_z['jahr'] ); ?><li<?php echo $dct_z['art'] ? ' class="ist-' . esc_attr( $dct_z['art'] ) . '"' : ''; ?>><?php echo $dct_u ? '<a href="' . esc_url( $dct_u ) . '">' . esc_html( dct_torjaeger_zeit( $dct_z['jahr'] ) ) . '</a>' : '<b>' . esc_html( dct_torjaeger_zeit( $dct_z['jahr'] ) ) . '</b>'; ?><p style="--n:<?php echo (int) round( ( 19 - min( 18, $dct_z['platz'] ) ) / 18 * 100 ); ?>%"><b><?php echo (int) $dct_z['platz']; ?>.</b><i aria-hidden="true"></i><?php $dct_was = implode( ', ', array_filter( array( $dct_z['klasse'], $dct_z['laeuft'] ? 'bisher' : '', implode( ', ', $dct_z['was'] ) ) ) ); ?><?php if ( $dct_was ) : ?> <span><?php echo esc_html( $dct_was ); ?></span><?php endif; ?><?php if ( $dct_z['dann'] ) : ?> <small><?php echo esc_html( 'Später ' . dct_aufzaehlung( $dct_z['dann'] ) ); ?></small><?php endif; ?></p><span><?php if ( $dct_z['tore'] ) : ?><?php echo (int) $dct_z['tore']; ?> <span class="screen-reader-text"><?php echo 1 === $dct_z['tore'] ? 'Tor' : 'Tore'; ?></span><?php endif; ?></span></li><?php endforeach; ?></ol>
			<?php endforeach; ?>
		</section>
		<?php endif; ?>
		<?php if ( $dct_mit ) : ?>
		<section class="mann__mit" aria-labelledby="m-mit">
			<h2 class="ueberschrift" id="m-mit"><?php echo $dct_einmal ? 'Damals im selben Kader' : 'Am längsten zusammen mit'; ?></h2>
			<ol><?php foreach ( $dct_mit as list( $dct_m, $dct_x2 ) ) : ?><li><?php echo dct_gladbacher_link( $dct_m ) . dct_lager_gesicht_immer( $dct_m ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?> <?php if ( ! $dct_einmal ) : ?><span><?php echo esc_html( 1 === $dct_x2 ? 'eine Spielzeit' : dct_zahlwort( $dct_x2 ) . ' Spielzeiten' ); ?></span><?php endif; ?></li><?php endforeach; ?></ol>
			<?php if ( $dct_neue ) : ?><p><?php echo esc_html( 'In der Saison ' . dct_torjaeger_zeit( $dct_e['j'][0] ) . ' ' . ( 1 === count( $dct_neue ) ? 'kam auch ' : 'kamen auch ' ) ); ?><?php echo dct_aufzaehlung( array_map( 'dct_gladbacher_link', $dct_neue ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>.</p><?php endif; ?>
		</section>
		<?php endif; ?>
		<?php echo $dct_rand ? dct_gladbacher_zweites( $dct_e['id'], $dct_foto, 'mann__dazu--rand' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</div>
	<?php if ( $dct_zeig && $dct_leise ) { $dct_dinge( true ); } ?>
	<?php if ( $dct_viele ) : ?>
		<?php get_template_part( 'teile/tore', null, array( 'schuetze' => $dct_s ) ); ?>
	<?php elseif ( 1 === $dct_tore ) : $dct_t = $dct_d['tore'][0]; $dct_u = dct_tor_url( $dct_t ); ?>
	<section class="torseite__gross mann__eins" aria-labelledby="m-tore">
		<h2 id="m-tore">Sein einziges Tor</h2>
		<p><b><?php echo esc_html( $dct_t['zum'] ); ?></b> <span><?php echo esc_html( dct_fest( $dct_t['min'] . ' Minute' ) . ( $dct_t['elfer'] ? ' per Elfmeter' : '' ) . '. ' . dct_torseite_spiel( $dct_t ) . ( $dct_t['wett'] ? ', ' . $dct_t['wett'] : '' ) ); ?></span></p>
		<?php if ( $dct_u ) : ?><p><a class="pfeil" href="<?php echo esc_url( $dct_u ); ?>">Zum Spielzettel</a></p><?php endif; ?>
	</section>
	<?php elseif ( $dct_tore ) : ?>
	<section class="torseite__liste mann__tore" aria-labelledby="m-tore">
		<h2 class="ueberschrift" id="m-tore"><?php echo esc_html( ( 2 === $dct_tore ? 'Beide' : 'Alle ' . dct_zahlwort( $dct_tore ) ) . ' Tore' ); ?></h2>
		<ol><?php foreach ( $dct_d['spiele'] as $dct_sp ) : $dct_t = $dct_sp['tor']; $dct_u = dct_tor_url( $dct_t ); ?><li class="ist-<?php echo esc_attr( dct_duell_art( $dct_t ) ); ?>"><b><?php echo (int) $dct_t['tore'] . ':' . (int) $dct_t['gegen']; ?></b><p><?php echo $dct_u ? '<a href="' . esc_url( $dct_u ) . '">' . esc_html( dct_gegen( $dct_t ) ) . '</a>' : esc_html( dct_gegen( $dct_t ) ); ?> <small><?php echo esc_html( wp_date( 'j. F Y', $dct_t['zeit'] ) . ( $dct_t['wett'] ? ', ' . $dct_t['wett'] : '' ) ); ?></small></p><p><?php echo esc_html( implode( ', ', array_map( fn( $t ) => $t['min'] . ' zum ' . $t['zum'] . ( $t['elfer'] ? ' (Elfmeter)' : '' ), $dct_sp['tore'] ) ) ); ?></p></li><?php endforeach; ?></ol>
	</section>
	<?php endif; ?>
	<?php if ( $dct_dazu || $dct_wege ) : ?>
	<section class="torseite__dazu" aria-labelledby="m-dazu">
		<h2 class="ueberschrift" id="m-dazu"><?php echo esc_html( $dct_dazu ? 'Wo ' . $dct_nach . ' im Blog vorkommt' : 'Mehr zu ' . $dct_nach ); ?></h2>
		<?php foreach ( $dct_dazu as $dct_p ) { dct_zeile( $dct_p, 'h3' ); } ?>
		<?php dct_fotozeile( $dct_dazu ); ?>
		<?php echo dct_wege( $dct_wege ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
	</section>
	<?php endif; ?>
	<?php $dct_weiter = dct_gladbacher_weiter( $dct_e ); ?>
	<?php if ( 4 === count( $dct_weiter ) ) : ?>
	<section class="mann__weiter" aria-labelledby="m-weiter">
		<h2 class="ueberschrift" id="m-weiter"><?php echo esc_html( dct_gladbacher_seine_zeit( $dct_e, $dct_weiter ) ? 'Andere aus seiner Zeit' : 'Auch ausführlich erzählt' ); ?></h2>
		<?php echo dct_gladbacher_karten( $dct_weiter ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		<?php dct_fotozeile_zu( $dct_weiter ); ?>
	</section>
	<?php endif; ?>
	<p class="klein mann__quelle"><?php echo dct_gladbacher_quelle( $dct_e, (bool) $dct_tore ) . ( $dct_mit ? dct_lager_portraet_satz() : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
	<?php echo $dct_blatt( 'unten' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
</main>
