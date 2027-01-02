<?php
/**
 * Seite „Die ersten 50 Jahre“: jede Spielzeit mit bekannter Tabelle als Turm, darunter die Tabelle dazu. Dann die Nachbarn, die Endspiele gegen Köln, die Jahre ab 1933 und der Rest als Liste.
 * Ohne JavaScript sind die Türme Sprungmarken, und alle Tabellen stehen untereinander.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_alle = dct_frueh();
while ( have_posts() ) :
	the_post();
	$dct_war     = array();
	$dct_nachbar = dct_frueh_nachbarn();
	$dct_vorn    = dct_frueh_vorn();
	$dct_meist   = $dct_nachbar ? max( array_map( fn( $n ) => max( $n['vor'], $n['hinter'] ), $dct_nachbar ) ) : 1;
	$dct_ersten  = count( array_filter( dct_frueh_rest(), fn( $r ) => $r[0] > 1935 && $r[0] < 1944 && 1 === $r[2] ) );
	?>
	<main id="main" class="frueh" data-frueh>
		<div class="frueh__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Als die Gegner Odenkirchen und Lürrip hießen und der große Klub der Stadt ein anderer war. Jeder Turm ist eine Tabelle, oben steht der Erste.</p>
			</header>
			<nav class="frueh__band" aria-label="Spielzeiten">
				<?php foreach ( DCT_FRUEH_ZEITEN as $dct_ab => $dct_name ) : ?>
					<?php
					$dct_bis  = min( array_filter( array_merge( array_keys( DCT_FRUEH_ZEITEN ), array( 2000 ) ), fn( $j ) => $j > $dct_ab ) );
					$dct_teil = array_filter( $dct_alle, fn( $z ) => $z['j'] >= $dct_ab && $z['j'] < $dct_bis );
					?>
				<div class="frueh__zeit" style="--t:<?php echo count( $dct_teil ); ?>">
					<p id="f-<?php echo (int) $dct_ab; ?>"><?php echo esc_html( $dct_name ); ?></p>
					<ol aria-labelledby="f-<?php echo (int) $dct_ab; ?>">
						<?php foreach ( $dct_teil as $dct_z ) : ?>
						<li><a href="#s-<?php echo (int) $dct_z['j']; ?>" data-jahr="<?php echo (int) $dct_z['j']; ?>"><span><?php echo esc_html( $dct_z['t'] ); ?></span><span class="screen-reader-text">, <?php echo esc_html( dct_frueh_platz( $dct_z ) ); ?></span><?php echo dct_frueh_turm( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></a></li>
						<?php endforeach; ?>
					</ol>
				</div>
				<?php endforeach; ?>
			</nav>
			<div class="frueh__leiste">
				<ul class="frueh__farben" aria-hidden="true"><li class="ist-wir">Borussia</li><li class="ist-nah">Nachbarn</li><li>alle übrigen</li></ul>
				<p class="frueh__tasten mit-js"><button type="button" data-weiter="-1">Davor</button><button type="button" data-weiter="1">Danach</button></p>
			</div>
			<div class="frueh__jahre">
				<?php foreach ( $dct_alle as $dct_z ) : ?>
				<article class="frueh__jahr<?php echo DCT_FRUEH_START === $dct_z['j'] ? ' ist-da' : ''; ?>" id="s-<?php echo (int) $dct_z['j']; ?>" aria-labelledby="t-<?php echo (int) $dct_z['j']; ?>">
					<div class="frueh__text">
						<p class="frueh__wann"><b><?php echo esc_html( $dct_z['t'] ); ?></b> <?php echo esc_html( $dct_z['k'] . ( $dct_z['g'] ? ', ' . $dct_z['g'] : '' ) ); ?></p>
						<h2 id="t-<?php echo (int) $dct_z['j']; ?>"><?php echo esc_html( $dct_z['kopf'] ); ?></h2>
						<p><?php echo dct_namen_satz( $dct_z['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
						<?php echo $dct_z['danach'] ? '<h3>' . ( 1 === count( $dct_z['danach'] ) ? 'Das Spiel danach' : 'Die Spiele danach' ) . '</h3>' . dct_frueh_spiele( $dct_z['danach'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
					</div>
					<div><div class="frueh__tabelle rolle"><?php echo dct_frueh_tabelle( $dct_z ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div><p class="frueh__beleg"><a href="https://www.rsssf.org/tablesd/duit<?php echo (int) $dct_z['j'] + 1; ?>.html" rel="noopener">Diese Tabelle bei RSSSF</a></p></div>
				</article>
				<?php endforeach; ?>
			</div>
			<p class="frueh__teilen mit-js"><button type="button" data-bild>Als Bild teilen</button> <button type="button" data-link>Link kopieren</button></p>
			<p class="frueh__status" role="status"></p>
		</div>
		<section class="frueh__stadt" aria-labelledby="f-stadt">
			<div>
				<h2 class="ueberschrift" id="f-stadt">Der große Klub der Stadt war ein anderer</h2>
				<p>Den FC München-Gladbach gab es schon 1894, sechs Jahre vor Borussia. 1909 wurde er Westdeutscher Meister. Borussia spielte da noch in der B-Klasse.</p>
				<p><?php echo esc_html( 'In ' . dct_zahlwort( $dct_vorn[0] ) . ' dieser Tabellen steht mindestens ein Nachbar. ' . dct_mal( $dct_vorn[1], true ) . ' war einer von ihnen besser als Borussia, am häufigsten der Rheydter SV.' ); ?></p>
				<p>1950 schlossen sich der SC und die Eintracht zusammen. Den 1. FC Mönchengladbach gibt es noch, er spielt heute in der Kreisliga.</p>
			</div>
			<figure>
				<table class="frueh__vergleich">
					<caption class="screen-reader-text">Wie oft ein Nachbar in derselben Tabelle vor und wie oft er hinter Borussia stand</caption>
					<thead><tr><th scope="col"><span class="screen-reader-text">Verein</span></th><th scope="col">vor Borussia</th><th scope="col">dahinter</th></tr></thead>
					<tbody>
						<?php foreach ( $dct_nachbar as $dct_n ) : ?>
						<tr><th scope="row"><?php echo esc_html( $dct_n['name'] ); ?></th><td class="ist-vor" style="--w:<?php echo esc_attr( round( $dct_n['vor'] / $dct_meist, 3 ) ); ?>"><b><?php echo (int) $dct_n['vor']; ?></b></td><td class="ist-hinter" style="--w:<?php echo esc_attr( round( $dct_n['hinter'] / $dct_meist, 3 ) ); ?>"><b><?php echo (int) $dct_n['hinter']; ?></b></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<figcaption class="bildtext">Gezählt sind Spielzeiten, in denen beide in derselben Tabelle standen.</figcaption>
			</figure>
		</section>
		<section class="frueh__koeln" aria-labelledby="f-koeln">
			<div>
				<h2 class="ueberschrift" id="f-koeln">Gegen Köln ging es schon 1912 um den Titel</h2>
				<p>Den 1. FC Köln gibt es seit 1948. Damals taten sich der Kölner BC 01 und die SpVgg Sülz 07 zusammen. Gegen die beiden hatte Gladbach da schon sechs entscheidende Spiele hinter sich. Drei gingen verloren, drei hat Gladbach gewonnen.</p>
				<?php echo dct_wege( array( array( dct_duell_url( 'Köln' ), 'Alle Ligaspiele gegen Köln seit 1965' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			</div>
			<?php echo dct_frueh_spiele( dct_frueh_koeln() ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="frueh__krieg" aria-labelledby="f-krieg">
			<div>
				<h2 class="ueberschrift" id="f-krieg">1933 bis 1945</h2>
				<p>Die Nationalsozialisten bauten auch den Sport um. In den Vereinen bestimmte nur noch der Vorsitzende. Ihre jüdischen Mitglieder schlossen die deutschen Vereine 1933 innerhalb weniger Wochen aus, und kaum jemand setzte sich für sie ein. Spätestens ab 1935 führten Nationalsozialisten auch Borussia. Im Vorstand saßen ein SS-&#8288;Mann und der Polizeipräsident der Stadt.</p>
				<p>Alfred Rosen hatte nach dem Ersten Weltkrieg für Borussia gespielt. Nach 1933 musste er sich dem jüdischen Sportverein Schild anschließen. Im Dezember 1941 wurde er nach Riga verschleppt, einen Monat später wurde er ermordet. Dass Borussia selbst einen jüdischen Spieler ausgeschlossen hätte, ist laut Verein nicht bekannt.</p>
				<p><?php echo dct_namen_satz( 'Wilhelm Brocke, früher im Vorstand, half Juden bei der Flucht in die Niederlande. 1942 verhaftete ihn die Gestapo, im April 1943 starb er im Konzentrationslager Sachsenhausen. Seine Tochter heiratete nach dem Krieg Heinz Ditgens, Borussias ersten Nationalspieler.' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
				<p>1933 musste Borussia mit dem SC zusammengehen und hieß ein Jahr lang SC Borussia. 1936 stieg die Mannschaft aus der Gauliga ab. <?php echo esc_html( dct_mal( $dct_ersten, true ) ); ?> wurde sie danach Erster ihrer Gruppe, wieder aufgestiegen ist sie nie. In der Spielzeit 1944/45 wurde gar nicht mehr gespielt.</p>
				<p>Im Stadion war zwischendurch eine Panzerwerkstatt. Britische Soldaten halfen, den Platz wieder herzurichten. Das erste Spiel nach dem Krieg war 1946, der Gegner kam aus Rheydt.</p>
				<?php echo dct_wege( array( array( dct_orte_weg( 'kull-1919' ), 'Wie aus der Kiesgrube ein Stadion wurde' ), array( dct_spielzeit_url( 1949 ), 'Wie es 1949 weiterging' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			</div>
			<?php if ( wp_attachment_is_image( 278 ) ) : ?>
			<figure><?php echo dct_foto_html( 278, 'halb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( 278 ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure>
			<?php endif; ?>
		</section>
		<section class="frueh__rest" aria-labelledby="f-rest">
			<h2 class="ueberschrift" id="f-rest">Die Jahre ohne ganze Tabelle</h2>
			<p class="unterzeile">Von diesen Spielzeiten kennen wir nur, was Borussia geholt hat.</p>
			<ol>
				<?php foreach ( dct_frueh_rest() as list( $dct_j, $dct_k, $dct_p, $dct_pkt, $dct_tore ) ) : ?>
				<li<?php echo 1 === $dct_p ? ' class="ist-erster"' : ''; ?>><b><span class="screen-reader-text">Platz </span><?php echo (int) $dct_p; ?></b><p><?php echo esc_html( 1945 === $dct_j ? '1946' : dct_zeit_name( $dct_j ) ); ?><small><?php echo esc_html( $dct_k ); ?></small><small><?php echo esc_html( $dct_pkt . ' Punkte' ); ?></small><?php echo $dct_tore ? '<small>' . esc_html( $dct_tore . ' Tore' ) . '</small>' : ''; ?></p></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<section class="frueh__quelle" aria-labelledby="f-quelle">
			<h2 class="ueberschrift" id="f-quelle">Woher die Zahlen kommen</h2>
			<p>Die Tabellen stammen aus dem Archiv von <a href="https://www.rsssf.org/tablesd/duit1920.html" rel="noopener">RSSSF</a>, zusammengetragen hat sie Adri van Veen. Wir haben jede mit der Wikipedia verglichen und nachgezählt, ob Siege und Niederlagen, Tore und Gegentore zusammenpassen.</p>
			<p>Ganz einig sind sich die Quellen nicht. 1910/11 führt die Wikipedia Borussia auf Platz 5. Und das Endspiel gegen Düren im Frühjahr 1920 hat dort Düren gewonnen, obwohl danach Gladbach weiterspielte. 1922/23 und 1924/25 sind Halbzeitstände.</p>
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein">Quellen: RSSSF (Tabellen 1909 bis 1936), <a href="https://www.borussia.de/news/geschichte-die-sich-nicht-wiederholen-darf" rel="noopener">borussia.de</a> (Rosen, Brocke und der Vorstand nach 1933), <a href="https://www.bpb.de/shop/zeitschriften/izpb/fussball-mehr-als-ein-spiel-290/8763/juden-im-deutschen-fussball/" rel="noopener">Bundeszentrale für politische Bildung</a> (Ausschlüsse 1933), Wikipedia: <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach" rel="noopener">Borussia Mönchengladbach</a>, <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach/Namen_und_Zahlen" rel="noopener">Namen und Zahlen</a>, <a href="https://de.wikipedia.org/wiki/SC_M%C3%BCnchen-Gladbach" rel="noopener">SC München-Gladbach</a>, <a href="https://de.wikipedia.org/wiki/Westdeutsche_Fu%C3%9Fballmeisterschaft_1919/20" rel="noopener">Westdeutsche Fußballmeisterschaft 1919/20</a> und die Artikel der anderen Jahre (<a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC BY-SA 4.0</a>).<?php echo dct_csv_hinweis( 'tabellen' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></p>
		</section>
	</main>
	<?php
endwhile;
get_footer();
