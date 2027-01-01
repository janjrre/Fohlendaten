<?php
/**
 * Seite „Geburtstag“: Tabellenplatz und Spiele rund um ein eigenes Datum, dazu alle Spielzeiten als Höhenprofil.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_zeiten = dct_profil_zeiten();
$dct_n      = count( $dct_zeiten );
$dct_fertig = array_values( array_filter( $dct_zeiten, fn( $z ) => ! $z['neu'] ) );
$dct_letzte = end( $dct_zeiten );
$dct_umfang = dct_archiv_umfang();
$dct_oben   = count( array_filter( $dct_zeiten, fn( $z ) => 1 === $z['liga'] ) );
$dct_stelle = fn( $jahr ) => $jahr - $dct_umfang[0];
$dct_storys = array();
$dct_spiele = array_merge( dct_ligaspiele( dct_saison() ), dct_ligaspiele( dct_saison(), false ) );
$dct_start  = $dct_letzte && $dct_letzte['neu'] && $dct_spiele ? dct_tag( $dct_spiele[0]['zeit'] ) : 99999999;
$dct_neu    = 99999999 === $dct_start ? array() : array_map( fn( $s ) => array( dct_tag( $s['zeit'] ), (int) $s['heim'], $s['gegner'], $s['tore'][ $s['heim'] ? 0 : 1 ], $s['tore'][ $s['heim'] ? 1 : 0 ], dct_laufende_schuetzen( $s ) ), dct_ligaspiele( dct_saison() ) );
$dct_bogen  = dct_gesichter_bogen();
$dct_wer    = $dct_bogen['wer'] ?? array();
foreach ( dct_tag_geschichten() as $dct_t => $dct_g ) {
	foreach ( $dct_g as $dct_p ) {
		$dct_storys[ $dct_p[1] - ( (int) $dct_t < 700 ? 1 : 0 ) ][] = array( dct_kurztitel( $dct_p[0] ), get_permalink( $dct_p[0] ) );
	}
}
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="geburt" data-daten="<?php echo esc_url( get_template_directory_uri() . '/daten/alle-spiele.json?ver=' . DCT_VERSION ); ?>">
		<div class="geburt__innen">
			<header class="titelkopf">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Gib ein Datum ein. Wir suchen den Tabellenplatz von diesem Tag, die Spiele davor und danach und alle Gladbacher, die mit dir Geburtstag haben.</p>
				<form class="geburt__form mit-js" novalidate>
					<p><label for="g-tag">Tag</label><input id="g-tag" type="text" inputmode="numeric" autocomplete="bday-day" maxlength="2" placeholder="TT" required></p>
					<p><label for="g-monat">Monat</label><input id="g-monat" type="text" inputmode="numeric" autocomplete="bday-month" maxlength="2" placeholder="MM" required></p>
					<p><label for="g-jahr">Jahr</label><input id="g-jahr" type="text" inputmode="numeric" autocomplete="bday-year" maxlength="4" placeholder="JJJJ" required></p>
					<button class="knopf">Nachsehen</button>
				</form>
				<p class="geburt__fehler" id="g-fehler" role="alert"></p>
				<noscript><p>Dafür braucht die Seite JavaScript. Die Tabelle mit allen Spielzeiten weiter unten geht auch ohne.</p></noscript>
				<p class="geburt__privat">Dein Datum bleibt in deinem Browser.</p>
			</header>
			<section class="geburt__ergebnis" aria-labelledby="g-titel" hidden>
				<p class="geburt__zahl" aria-hidden="true"></p>
				<h2 id="g-titel" tabindex="-1"></h2>
				<div class="geburt__spiele"><dl></dl></div>
				<div class="geburt__seit"></div>
				<p class="rechner__teilen"><button type="button" class="knopf" data-teilen hidden>Weitersagen</button> <span role="status"></span></p>
			</section>
			<section class="profil" aria-labelledby="g-profil" style="--n:<?php echo (int) $dct_n; ?>">
				<h2 id="g-profil"><?php echo esc_html( $dct_n . ' Spielzeiten, ' . $dct_oben . ' davon in der Bundesliga' ); ?></h2>
				<p class="unterzeile">Jede Säule ist eine Spielzeit. Je höher, desto besser der Platz am Ende. <span class="profil__hinweis mit-js">Tipp auf eine Säule oder zieh darüber.</span></p>
				<ul class="profil__legende"><li class="ist-meister">Meister</li><li class="ist-zweite">Zweite Liga</li><?php if ( $dct_letzte['laeuft'] ) : ?><li class="ist-laufend">Läuft noch</li><?php endif; ?></ul>
				<div class="profil__bild">
					<p class="profil__titel" style="--i:<?php echo (int) $dct_stelle( 1969 ); ?>"><span>Fünf Meistertitel, 1970 bis 1977</span></p>
					<div class="profil__feld">
						<?php echo dct_profil( $dct_zeiten ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
						<i class="profil__du" hidden>du</i>
						<input type="range" min="0" max="<?php echo (int) ( $dct_n - 1 ); ?>" value="<?php echo (int) ( $dct_n - 1 ); ?>" aria-label="Spielzeit" aria-valuetext="<?php echo esc_attr( dct_zeit_name( $dct_letzte['jahr'] ) . ', Platz ' . $dct_letzte['platz'] ); ?>" hidden>
					</div>
					<p class="profil__achse" aria-hidden="true"><?php foreach ( array( 1965, 1975, 1985, 1995, 2005, 2015, 2025 ) as $dct_j ) : if ( $dct_stelle( $dct_j ) < $dct_n ) : ?><span style="--i:<?php echo (int) $dct_stelle( $dct_j ); ?>"><?php echo (int) $dct_j; ?></span><?php endif; endforeach; ?></p>
					<p class="profil__trainer" aria-hidden="true"><?php foreach ( array( array( 1965, 10, 'Weisweiler' ), array( 1975, 4, 'Lattek', 1 ), array( 1979, 8, 'Heynckes' ), array( 2011, 4, 'Favre' ) ) as $dct_t ) : ?><span<?php echo isset( $dct_t[3] ) ? ' class="ist-kurz"' : ''; ?> style="--i:<?php echo (int) $dct_stelle( $dct_t[0] ); ?>;--b:<?php echo (int) $dct_t[1]; ?>"><?php echo esc_html( $dct_t[2] ); ?></span><?php endforeach; ?></p>
				</div>
				<div class="profil__karte">
					<p><b><?php echo esc_html( dct_zeit_name( $dct_letzte['jahr'] ) ); ?></b> <strong><?php echo esc_html( 'Platz ' . $dct_letzte['platz'] ); ?></strong></p>
					<p><?php echo esc_html( $dct_letzte['laeuft'] ? 'Die Saison läuft noch. ' . dct_menge( $dct_letzte['punkte'], 'Punkt', 'Punkte' ) . ', ' . $dct_letzte['tore'] . ':' . $dct_letzte['gegen'] . ' Tore.' : dct_menge( $dct_letzte['punkte'], 'Punkt', 'Punkte' ) . ', ' . $dct_letzte['tore'] . ':' . $dct_letzte['gegen'] . ' Tore.' ); ?></p>
				</div>
			</section>
		</div>
		<div class="rechner__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<h2 class="ueberschrift">Was dahintersteckt</h2>
			<p><?php echo esc_html( 'Wir haben alle ' . number_format( count( dct_alle_spiele() ), 0, ',', '.' ) . ' Ligaspiele von Borussia seit dem Aufstieg 1965 gesammelt, mitsamt den drei Jahren in der zweiten Liga. Den Tabellenplatz an deinem Tag rechnen wir aus allen Ergebnissen bis zum Abend dieses Tages aus. Stehen zwei Plätze da, kennen wir von einem anderen Spiel nicht sicher den Tag. Bis 1995 gab es zwei Punkte für einen Sieg, bis 1969 entschied der Torquotient.' ); ?></p>
			<p>Jedes Ergebnis steht in zwei voneinander unabhängigen Quellen, die Abschlusstabellen haben wir mit einer dritten verglichen. Wo zwei Quellen verschiedene Spieltage nannten, das war 42-mal so, gilt der Spielplan des DFB.</p>
			<details class="rechner__liste klapp"><summary>Alle Spielzeiten als Tabelle</summary>
				<div class="rolle"><table class="tabelle"><thead><tr><th scope="col">Saison</th><th scope="col">Platz</th><th scope="col">Tore</th><th scope="col">Punkte</th></tr></thead><tbody>
					<?php foreach ( array_reverse( $dct_zeiten ) as $dct_z ) : ?><tr<?php echo $dct_z['titel'] ? ' class="ist-drin"' : ''; ?>><th scope="row"><?php $dct_u = $dct_z['neu'] ? '' : dct_spielzeit_url( $dct_z['jahr'] ); echo $dct_u ? '<a href="' . esc_url( $dct_u ) . '">' . esc_html( dct_zeit_name( $dct_z['jahr'] ) ) . '</a>' : esc_html( dct_zeit_name( $dct_z['jahr'] ) ); ?><?php echo $dct_z['titel'] || 2 === $dct_z['liga'] || $dct_z['laeuft'] ? ' <small>' . esc_html( $dct_z['laeuft'] ? 'läuft' : ( 2 === $dct_z['liga'] ? 'zweite Liga' : implode( ', ', $dct_z['titel'] ) ) ) . '</small>' : ''; ?></th><td><b><?php echo (int) $dct_z['platz']; ?></b></td><td><?php echo (int) $dct_z['tore'] . ':' . (int) $dct_z['gegen']; ?></td><td><?php echo (int) $dct_z['punkte']; ?></td></tr><?php endforeach; ?>
				</tbody></table></div>
			</details>
			<p class="klein"><?php echo dct_archiv_quelle() . ( $dct_bogen ? dct_lager_portraet_satz() : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></p>
		</div>
		<script type="application/json" id="g-extra"><?php echo wp_json_encode( array( 'zeiten' => array_map( fn( $z ) => array( $z['jahr'], $z['liga'], $z['platz'], $z['s'], $z['u'], $z['n'], $z['tore'], $z['gegen'], $z['punkte'], $z['titel'], $z['laeuft'] ), $dct_zeiten ), 'titel' => dct_titel_liste(), 'storys' => (object) $dct_storys, 'start' => $dct_start, 'laufend' => $dct_neu, 'pokal' => dct_pokal_zeilen(), 'abende' => (object) dct_abende_tage(), 'trainer' => array_map( fn( $t ) => array( $t[2], $t[3], $t[0], dct_bank_url( $t[0] ), $dct_wer[ 't:' . $t[0] ] ?? -1 ), dct_trainer_liste() ), 'bogen' => $dct_bogen ? array( $dct_bogen['url'], $dct_bogen['spalten'], $dct_bogen['zeilen'] ) : null, 'zettel' => get_option( 'permalink_structure' ) && dct_zufall_url() ? home_url( '/saison/' ) : '', 'adresse' => dct_spielzeit_url( 1970 ), 'leute' => (object) dct_gladbacher_geburtsliste(), 'bis' => $dct_fertig ? end( $dct_fertig )['jahr'] : 0 ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
	</main>
	<?php
endwhile;
get_footer();
