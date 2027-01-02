<?php
/**
 * Seite „Deine Spiele“: Spiele antippen, bei denen man im Stadion war, darüber und darunter steht die eigene Bilanz.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle     = dct_dein_alle();
$dct_beispiel = dct_dein_beispiel();
$dct_hoch     = dct_feld_hoch();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="deine">
		<header class="deine__kopf">
			<div class="deine__text">
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Bei welchen Spielen warst du im Stadion? Tipp sie an, dann siehst du, was du alles gesehen hast.</p>
				<noscript><p class="titelkopf__satz">Zum Antippen braucht diese Seite JavaScript.</p></noscript>
				<div class="deine__stand" data-stand tabindex="-1" hidden>
					<p class="deine__zahl"><b data-zahl></b> <span data-wort></span></p>
					<div class="deine__balken" aria-hidden="true"><i class="ist-s"></i><i class="ist-u"></i><i class="ist-n"></i></div>
					<ul class="deine__legende"><li class="ist-s" data-s></li><li class="ist-u" data-u></li><li class="ist-n" data-n></li></ul>
				</div>
				<div class="deine__fremd" data-fremd hidden>
					<p>Diese Auswahl kommt aus einem geteilten Link. Gespeichert ist davon noch nichts.</p>
					<p><button type="button" class="knopf" data-nimm></button> <button type="button" class="deine__leise" data-lass></button></p>
				</div>
				<p class="deine__los" data-los hidden><a class="knopf" href="#d-wahl">Spiele auswählen</a></p>
			</div>
			<figure class="deine__bild">
				<p class="deine__achse" aria-hidden="true"><span>Liga</span><span>Pokal, Europa</span></p>
				<div class="deine__feld">
					<?php echo dct_dein_feld( $dct_beispiel[0] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
					<?php foreach ( dct_feld_zeilen() as $dct_j => $dct_y ) : ?>
						<?php if ( 0 === $dct_j % 10 || 1965 === $dct_j ) : ?><span class="deine__jahr" data-jahr="<?php echo (int) $dct_j; ?>" style="top:<?php echo esc_attr( round( ( $dct_y + .4 ) / $dct_hoch * 100, 3 ) ); ?>%" aria-hidden="true"><?php echo (int) $dct_j; ?></span><?php endif; ?>
					<?php endforeach; ?>
				</div>
				<figcaption data-dazu><?php echo esc_html( $dct_beispiel[1] ); ?></figcaption>
			</figure>
		</header>
		<section class="deine__wahl mit-js" data-wahl aria-labelledby="d-wahl">
			<h2 id="d-wahl">Wo warst du dabei?</h2>
			<form class="deine__filter" autocomplete="off">
				<fieldset class="deine__nach"><legend>Suchen nach</legend><label><input type="radio" name="d-nach" value="saison" checked><span>Saison</span></label><label><input type="radio" name="d-nach" value="gegner"><span>Gegner</span></label></fieldset>
				<div class="deine__was" data-nach="saison">
					<label for="d-saison">Saison</label>
					<p><button type="button" data-schritt="-1" aria-label="Eine Saison früher"><i class="winkel winkel--links"></i></button><select id="d-saison"></select><button type="button" data-schritt="1" aria-label="Eine Saison später"><i class="winkel"></i></button></p>
				</div>
				<div class="deine__was" data-nach="gegner" hidden><label for="d-gegner">Gegner</label><p><select id="d-gegner"></select></p></div>
				<fieldset class="deine__wo"><legend>Wo</legend><label><input type="radio" name="d-wo" value="" checked><span>Überall</span></label><label><input type="radio" name="d-wo" value="h"><span>Zu Hause</span></label><label><input type="radio" name="d-wo" value="a"><span>Auswärts</span></label></fieldset>
			</form>
			<div class="deine__leiste"><p role="status" data-summe></p><a href="#d-bilanz" data-hin hidden>Zur Bilanz</a></div>
			<p class="deine__alle"><button type="button" data-alle></button></p>
			<ol class="deine__liste" data-liste></ol>
			<p class="deine__weiter" data-weiter><button type="button" data-schritt="-1"></button><button type="button" data-schritt="1"></button></p>
			<p class="klein" data-hinweis hidden></p>
		</section>
		<section class="deine__bilanz" id="d-bilanz" aria-labelledby="d-bilanz-titel" tabindex="-1" hidden>
			<h2 id="d-bilanz-titel">Das hast du gesehen</h2>
			<div class="deine__glueck" data-glueck hidden></div>
			<ul class="deine__fakten" data-fakten></ul>
			<div data-storys hidden><h3>Dazu gibt es eine Geschichte</h3><ul class="wege"></ul></div>
			<p class="deine__knoepfe"><button type="button" class="knopf" data-bild>Als Bild teilen</button> <button type="button" class="deine__leise" data-link>Link für ein anderes Gerät</button> <button type="button" class="deine__leise" data-leer>Alles löschen</button></p>
			<p class="klein" data-meldung role="status">Wer den Link bekommt, sieht deine Auswahl.</p>
		</section>
		<p class="deine__zurueck" data-zurueck hidden><span id="d-weg">Alles gelöscht.</span> <button type="button" class="deine__leise" aria-describedby="d-weg">Rückgängig machen</button></p>
		<section class="deine__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<h2>Was mitzählt</h2>
			<p><?php echo esc_html( 'Alle ' . number_format( count( $dct_alle ), 0, ',', '.' ) . ' Pflichtspiele seit dem Aufstieg 1965: Bundesliga, zweite Liga, DFB-Pokal, Europapokal, Weltpokal, Supercup und die Relegation 2011. Freundschaftsspiele und Turniere fehlen, der Ligapokal von 1972/73 auch. Ein Elfmeterschießen zählt als Remis. Das 7:1 gegen Inter Mailand ist dabei, obwohl es später gestrichen wurde.' ); ?></p>
			<p><?php echo esc_html( 'Bei ' . count( DCT_OHNE_ZUSCHAUER ) . ' Spielen zwischen März 2020 und Januar 2022 durfte wegen Corona niemand ins Stadion. Sie stehen in der Liste, „ohne Zuschauer“ steht dabei.' ); ?></p>
			<p>Deine Auswahl bleibt in diesem Browser. Wir bekommen sie nicht. Mit „Alles löschen“ ist sie weg.</p>
			<p class="klein"><?php echo dct_archiv_quelle(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
		<script type="application/json" id="d-daten"><?php echo wp_json_encode( dct_dein_daten(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
	</main>
	<?php
endwhile;
get_footer();
