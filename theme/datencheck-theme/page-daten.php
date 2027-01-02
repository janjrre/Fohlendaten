<?php
/**
 * Seite „Daten zum Mitnehmen“: eine Arbeitsmappe mit neun Blättern, jedes zum Herunterladen, darunter alle Dateien als Liste und was man damit darf.
 * Ohne JavaScript stehen die Blätter untereinander, und die Reiter sind Sprungmarken.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$dct_dateien = dct_csv_dateien();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="csv" data-csv>
		<div class="csv__kopf">
			<header>
				<h1><?php the_title(); ?></h1>
				<p class="titelkopf__satz"><?php echo esc_html( dct_zuschauer_zahl( dct_csv_summe() ) . ' Zeilen Gladbach in ' . dct_zahlwort( count( $dct_dateien ) ) . ' Dateien, für Excel, LibreOffice oder dein eigenes Programm. Kostet nichts, und anmelden musst du dich auch nicht.' ); ?></p>
			</header>
			<nav class="csv__reiter" aria-label="Dateien">
				<ul>
					<?php foreach ( $dct_dateien as $dct_k => $dct_d ) : ?>
					<li><a href="#<?php echo esc_attr( $dct_k ); ?>"<?php echo 'ligaspiele' === $dct_k ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $dct_d['reiter'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<?php foreach ( $dct_dateien as $dct_k => $dct_d ) : ?>
			<section class="csv__datei<?php echo 'ligaspiele' === $dct_k ? ' ist-offen' : ''; ?>" id="<?php echo esc_attr( $dct_k ); ?>" aria-labelledby="c-<?php echo esc_attr( $dct_k ); ?>">
				<p class="csv__formel"><span aria-hidden="true">fx</span><code translate="no"><?php echo str_replace( ';', ';<wbr>', str_replace( array( '&quot;', "\u{2060}" ), array( '"', '' ), esc_html( $dct_d['formel'][0] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- davor maskiert ?></code> <span class="csv__ergebnis"><span class="screen-reader-text">ergibt </span><b><?php echo esc_html( dct_zuschauer_zahl( dct_csv_ergebnis( $dct_k ) ) ); ?></b> <?php echo esc_html( $dct_d['formel'][1] ); ?></span></p>
				<div class="csv__blatt" tabindex="0" role="region" aria-label="<?php echo esc_attr( 'Ausschnitt aus der Datei ' . $dct_d['name'] ); ?>"><?php echo dct_csv_blatt( $dct_k ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion maskiert ?></div>
				<div class="csv__dazu">
					<div>
						<h2 class="ueberschrift" id="c-<?php echo esc_attr( $dct_k ); ?>"><?php echo esc_html( $dct_d['name'] ); ?></h2>
						<p><?php echo esc_html( $dct_d['text'] ); ?></p>
						<?php if ( dct_csv_url( $dct_k ) ) : ?>
						<p><a class="knopf" href="<?php echo esc_url( dct_csv_url( $dct_k ) ); ?>" download><?php echo esc_html( dct_zuschauer_zahl( count( dct_csv_zeilen( $dct_k ) ) ) . ' Zeilen herunterladen' ); ?></a> <span class="csv__mass"><?php echo esc_html( 'CSV, ' . dct_csv_groesse( $dct_k ) ); ?></span></p>
						<?php endif; ?>
					</div>
					<div>
						<details>
							<summary>Was in den Spalten steht</summary>
							<dl><?php foreach ( array_filter( $dct_d['spalten'] ) as $dct_s => $dct_was ) : ?><div><dt><?php echo esc_html( $dct_s ); ?></dt><dd><?php echo esc_html( $dct_was ); ?></dd></div><?php endforeach; ?></dl>
						</details>
						<p class="klein"><?php echo esc_html( 'Quellen: ' . $dct_d['quelle'] . '. Lizenz: ' ); ?><?php foreach ( dct_csv_lizenzen( $dct_d ) as $dct_i => $dct_l ) : echo esc_html( ( $dct_i ? ', ' : '' ) . $dct_l[0] ); ?><a href="<?php echo esc_url( $dct_l[2] ); ?>" rel="license noopener"><?php echo esc_html( $dct_l[1] ); ?></a><?php endforeach; ?></p>
					</div>
				</div>
			</section>
			<?php endforeach; ?>
		</div>
		<section class="csv__alle" aria-labelledby="c-alle">
			<h2 class="ueberschrift" id="c-alle"><?php echo esc_html( 'Alle ' . dct_zahlwort( count( $dct_dateien ) ) . ' Dateien' ); ?></h2>
			<ul>
				<?php foreach ( $dct_dateien as $dct_k => $dct_d ) : ?>
				<li><a href="<?php echo esc_url( dct_csv_url( $dct_k ) ); ?>" download><span><?php echo esc_html( $dct_d['name'] ); ?></span> <b><?php echo esc_html( dct_zuschauer_zahl( count( dct_csv_zeilen( $dct_k ) ) ) ); ?> <small>Zeilen</small></b> <i><?php echo esc_html( dct_csv_groesse( $dct_k ) ); ?></i></a></li>
				<?php endforeach; ?>
			</ul>
			<p class="klein">Alle Spalten und Quellen stehen auch in einer <a href="<?php echo esc_url( dct_csv_url( 'liesmich' ) ); ?>">Textdatei zum Dazulegen</a>. Die Adressen bleiben gleich, du kannst sie also fest in ein Programm schreiben.</p>
		</section>
		<section class="csv__regeln">
			<div>
				<h2 class="ueberschrift">Was du damit darfst</h2>
				<p>Fast alles: Listen bauen, Grafiken zeichnen, eine Hausarbeit schreiben, auch beruflich und auf deiner eigenen Website.</p>
				<p>Nenne dabei Fohlendaten mit einem Link und die Quellen, die bei der Datei stehen. Gibst du eine veränderte Fassung weiter, dann unter derselben Lizenz. So haben wir die Zahlen auch bekommen.</p>
			</div>
			<div>
				<h2 class="ueberschrift">Was du wissen solltest</h2>
				<p><strong>Alle Tore sind aus Gladbacher Sicht.</strong> Ein 1:2 in München steht als 1 und 2 da, nicht als 2 und 1.</p>
				<p><strong>Die Jahre sind ausgeschrieben.</strong> Aus 2011/12 macht Excel sonst den Dezember 2011.</p>
				<p><strong>Leer heißt unbekannt.</strong> Wo wir etwas nicht wissen, steht keine Null.</p>
				<p><strong>Einen Fehler gefunden?</strong> Schreib uns an <a href="mailto:<?php echo esc_attr( antispambot( 'kontakt@fohlendaten.de' ) ); ?>"><?php echo esc_html( antispambot( 'kontakt@fohlendaten.de' ) ); ?></a>, dann ist er bald auch aus der Datei verschwunden.</p>
			</div>
		</section>
	</main>
	<?php
endwhile;
get_footer();
