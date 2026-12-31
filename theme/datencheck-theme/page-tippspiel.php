<?php
/**
 * Seite „Tippspiel“: oben die Anzeigetafel mit dem eigenen Tipp und der Stand gegen die Rechnung, darunter die nächsten Spiele und die Bilanz.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_daten = dct_tipp_daten();
$dct_s     = dct_tipp_naechstes( $dct_daten );
$dct_probe = dct_tipp_probe();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="tipp">
		<div class="tipp__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Tipp jedes Spiel von Gladbach bis zum Anpfiff. Du spielst gegen unsere Rechnung, die dieselben Spiele tippt.</p>
				<noscript><p class="titelkopf__satz">Zum Tippen braucht diese Seite JavaScript.</p></noscript>
			</header>
			<div class="tipp__fremd" data-fremd hidden>
				<p data-fremdsatz></p>
				<p><button type="button" class="knopf" data-nimm>Hier speichern</button> <button type="button" class="tipp__leise" data-lass>Nicht übernehmen</button></p>
			</div>
			<?php if ( $dct_s ) : ?>
			<form class="tipp__zettel" data-zettel autocomplete="off" novalidate>
				<h2 class="rubrik" data-wann><?php echo esc_html( $dct_s['wann'] ); ?></h2>
				<fieldset class="tipp__tafel" disabled>
					<legend class="screen-reader-text" data-paarung><?php echo esc_html( ( $dct_s['heim'] ? 'Gladbach gegen ' . $dct_s['gegner'] : $dct_s['gegner'] . ' gegen Gladbach' ) . ', dein Tipp' ); ?></legend>
					<?php foreach ( $dct_s['heim'] ? array( 'Gladbach', $dct_s['gegner'] ) : array( $dct_s['gegner'], 'Gladbach' ) as $dct_i => $dct_wer ) : ?>
					<div class="tipp__team<?php echo 'Gladbach' === $dct_wer ? ' ist-wir' : ''; ?>">
						<label for="t-<?php echo (int) $dct_i; ?>"><i class="screen-reader-text">Tore </i><b><?php echo esc_html( $dct_wer ); ?></b></label>
						<span><button type="button" data-um="-1" aria-label="<?php echo esc_attr( 'Ein Tor weniger für ' . $dct_wer ); ?>">−</button><input type="number" inputmode="numeric" id="t-<?php echo (int) $dct_i; ?>" min="0" max="12" step="1" value="0"><button type="button" data-um="1" aria-label="<?php echo esc_attr( 'Ein Tor mehr für ' . $dct_wer ); ?>">+</button></span>
					</div>
					<?php endforeach; ?>
				</fieldset>
				<span class="screen-reader-text" role="status" data-ansage></span>
				<p class="tipp__knoepfe" data-abgabe><button class="knopf" disabled>Tipp abgeben</button></p>
				<div class="tipp__steht" data-steht role="group" aria-labelledby="t-antwort" tabindex="-1" hidden>
					<p data-antwort id="t-antwort"></p>
					<p class="tipp__knoepfe"><button type="button" class="knopf" data-weiter></button> <button type="button" class="tipp__leise" data-teilen>Als Bild teilen</button> <button type="button" class="tipp__leise" data-weg>Tipp zurücknehmen</button></p>
				</div>
				<p class="tipp__hinweis" data-hinweis role="alert" hidden></p>
				<p class="tipp__zuletzt" data-zuletzt><?php echo esc_html( $dct_s['zuletzt'] ); ?></p>
			</form>
			<?php else : ?>
			<p class="titelkopf__satz tipp__pause">Gerade steht kein Spiel an. Sobald der neue Spielplan da ist, geht es hier weiter.</p>
			<?php endif; ?>
			<section class="tipp__stand" data-stand aria-labelledby="t-stand" tabindex="-1">
				<h2 class="rubrik" id="t-stand">Der Stand</h2>
				<dl class="tipp__duell"><div class="ist-wir"><dt>Du</dt><dd data-du>0</dd></div><div><dt>Die Rechnung</dt><dd data-die>0</dd></div></dl>
				<p data-eben hidden></p>
				<p data-liga hidden>Hier zählen nur die Ligaspiele. Im Pokal tippt die Rechnung nicht mit.</p>
				<p>Punkte gibt es nach dem Abpfiff:</p>
				<ul class="tipp__regel"><li class="ist-4"><b>4</b> für das genaue Ergebnis</li><li class="ist-3"><b>3</b> für die richtige Tordifferenz</li><li class="ist-2"><b>2</b> für den richtigen Ausgang</li></ul>
				<p class="tipp__frei">Spiel ohne Geld und ohne Preise.</p>
			</section>
		</div>
		<section class="tipp__plan" data-plan aria-labelledby="t-plan" hidden>
			<h2 id="t-plan">Die nächsten Spiele</h2>
			<ol class="tipp__liste" data-liste></ol>
			<p class="tipp__mehr" data-mehr hidden><button type="button"></button></p>
		</section>
		<section class="tipp__bilanz" data-bilanz id="t-bilanz" aria-labelledby="t-bilanz-titel" tabindex="-1" hidden>
			<h2 id="t-bilanz-titel"></h2>
			<div class="tipp__leiste" data-leiste role="img"></div>
			<p class="tipp__legende" aria-hidden="true"><span class="ist-wir">Deine Punkte, Spiel für Spiel</span> <span>Punkte der Rechnung</span></p>
			<ul class="tipp__fakten" data-fakten></ul>
			<div class="rolle"><table class="tipp__tabelle"><thead><tr><th scope="col">Spiel</th><th scope="col">Du</th><th scope="col">Rechnung</th></tr></thead><tbody data-tabelle></tbody></table></div>
			<p class="tipp__mehr" data-alle hidden><button type="button"></button></p>
			<p class="klein" data-frueher hidden></p>
		</section>
		<p class="tipp__verwalten" data-verwalten hidden><button type="button" class="knopf" data-bild>Bilanz als Bild teilen</button> <button type="button" class="tipp__leise" data-mit>Link für ein anderes Gerät</button> <button type="button" class="tipp__leise" data-leer>Alles löschen</button> <span role="status" data-meldung></span></p>
		<p class="tipp__verwalten" data-zurueck hidden><span id="t-weg">Alle Tipps gelöscht.</span> <button type="button" class="tipp__leise" aria-describedby="t-weg">Rückgängig machen</button></p>
		<section class="tipp__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<div>
				<h2>So wird gezählt</h2>
				<p>Für einen Tipp gibt es einmal Punkte, und zwar die höchste Zahl, die passt. Beim Remis bringt die Tordifferenz nichts extra, denn die stimmt dann immer: Wer 1:1 tippt und ein 2:2 sieht, bekommt zwei Punkte.</p>
				<p>Im Pokal gilt der Stand nach 90 Minuten oder nach der Verlängerung. Ein Elfmeterschießen zählt nicht mit.</p>
				<p>Deine Tipps bleiben in diesem Browser. Wir bekommen sie nicht, deshalb gibt es auch keine Rangliste. Mit „Alles löschen“ sind sie weg.</p>
			</div>
			<div>
				<h2>So tippt die Rechnung</h2>
				<p>Sie kennt die Tore aller Bundesligisten aus dieser und der vorigen Saison und tippt das Ergebnis, das ihr im Schnitt die meisten Punkte bringt. Verletzte, Trainerwechsel und Neuzugänge kennt sie nicht. Mit dem Anpfiff steht ihr Tipp fest. Im Pokal setzt sie aus.</p>
				<p><?php echo esc_html( "Geprüft an Gladbachs {$dct_probe['spiele']} Ligaspielen von " . dct_zeit_name( $dct_probe['von'] ) . ' bis ' . dct_zeit_name( $dct_probe['bis'] ) . ': Dort hätte sie ' . number_format( $dct_probe['rechnung'], 2, ',', '' ) . ' Punkte pro Tipp geholt. Wer immer ' . $dct_probe['tipp'] . ' für Gladbach getippt hätte, käme auf ' . number_format( $dct_probe['immer'], 2, ',', '' ) . '.' . ( $dct_probe['remis'] ? '' : ' Ein Remis hätte sie kein einziges Mal getippt, weil das zu selten Punkte bringt.' ) ); ?></p>
				<?php if ( dct_prognose_seite() ) : ?><p><a class="pfeil" href="<?php echo esc_url( get_permalink( dct_prognose_seite() ) ); ?>">Wie die Rechnung geht</a></p><?php endif; ?>
			</div>
			<p class="klein">Spielplan und Ergebnisse: <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Lizenz <a href="https://www.openligadb.de/lizenz" rel="license noopener">ODbL&nbsp;1.0</a>. Frühere Duelle: <?php echo wp_kses_post( str_replace( 'Ergebnisse: ', '', dct_archiv_quelle() ) ); ?></p>
		</section>
		<script type="application/json" id="t-daten"><?php echo wp_json_encode( $dct_daten, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	</main>
	<?php
endwhile;
get_footer();
