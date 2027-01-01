<?php
/**
 * Seite „Präsidenten und Manager“: alle Amtszeiten seit 1949 als Bohrkern, die Präsidenten und Manager einzeln, die zwölf Schriftzüge auf dem Trikot.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$dct_chefs   = dct_amt_praesidenten();
	$dct_manager = dct_amt_manager();
	$dct_brust   = dct_amt_brust();
	$dct_fotos   = dct_amt_fotos();
	?>
	<main id="main" class="amt">
		<?php if ( count( dct_profil_zeiten() ) > 10 ) : ?>
		<section class="amt__oben" aria-labelledby="amt-titel">
			<header>
				<h1 id="amt-titel"><?php the_title(); ?></h1>
				<p class="titelkopf__satz">Zehn Präsidenten hatte der Verein seit 1948, neun Manager seit 1966. Hier liegt alles übereinander wie in einem Bohrkern: oben heute, ganz unten 1949.</p>
				<ul class="kern__legende"><li class="ist-titel">Saison mit Titel</li><li class="ist-zweite">Zweite Liga</li></ul>
				<p class="kern__hinweis"><span class="ist-schmal">Trainer und Ausrüster passen hier nicht hinein, auf größeren Bildschirmen stehen sie daneben.</span><span class="ist-breit">Kästen ohne Namen sind sehr kurze Amtszeiten.</span><?php echo dct_seite_url( 'trainer' ) ? ' Alle Trainer stehen auf einer <a href="' . esc_url( dct_seite_url( 'trainer' ) ) . '">eigenen Seite</a>.' : ''; ?></p>
			</header>
			<?php echo dct_amt_kern_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
		<section class="amt__liste" aria-labelledby="amt-p">
			<h2 class="ueberschrift" id="amt-p">Die Präsidenten</h2>
			<p class="unterzeile">Je größer die Zahl, desto länger die Amtszeit. Für jeden Sieg zählen wir drei Punkte, auch vor 1995.</p>
			<ol role="list"><?php echo implode( '', array_map( 'dct_amt_eintrag', $dct_chefs ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
		</section>
		<section class="amt__liste amt__liste--manager" aria-labelledby="amt-m">
			<h2 class="ueberschrift" id="amt-m">Die Manager</h2>
			<p class="unterzeile">Erst hießen sie Manager, dann Sportdirektor, heute Sportchef. Sie holen die Spieler und suchen den Trainer aus.</p>
			<ol role="list"><?php echo implode( '', array_map( 'dct_amt_eintrag', $dct_manager ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
		</section>
		<section class="leine" aria-labelledby="amt-b">
			<div class="leine__innen">
				<h2 class="ueberschrift" id="amt-b">Auf der Brust</h2>
				<p>Seit 1976 trägt Gladbach Werbung. Dreimal war es ein Bier, und nur einmal kam der Name aus der eigenen Stadt. Am längsten hielten Ruhrgas und die Postbank durch, je elf Spielzeiten.</p>
				<ol role="list"><?php foreach ( $dct_brust as $dct_i => $dct_b ) { echo dct_amt_trikot( $dct_b, $dct_i ); } // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ol>
				<p class="klein">Die Trikots sind gezeichnet, die echten sahen anders aus. Die Namen stehen hier als Geschichte, niemand hat dafür bezahlt.</p>
			</div>
		</section>
			<?php if ( $dct_fotos ) : ?>
		<section class="amt__fotos" aria-labelledby="amt-f">
			<h2 class="ueberschrift" id="amt-f">Und so sah es aus</h2>
			<ul role="list"><?php foreach ( $dct_fotos as $dct_f ) : ?><li><figure><?php echo dct_foto_html( $dct_f, 'klein' ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption><?php echo dct_unterschrift( $dct_f ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></figcaption></figure></li><?php endforeach; ?></ul>
		</section>
			<?php endif; ?>
		<section class="amt__fuss">
			<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content seitentext"><?php the_content(); ?></div><?php endif; ?>
			<p class="klein"><?php echo 'Amtszeiten, Trikotsponsoren und Ausrüster: Wikipedia, <a href="https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach/Namen_und_Zahlen" rel="noopener">Namen und Zahlen</a> und die Artikel über die Personen. Die Trikots sind mit dem <a href="https://footballkitarchive.com/borussia-monchengladbach-kits" rel="noopener">Football Kit Archive</a> verglichen. Bis 1962 und bei Helmut Grashoff kennen wir nur das Jahr, im Bohrkern beginnt es dann am 1. Juli. Für den Wechsel von Edgar Walterscheidt zu Christian Hochstätter im Winter 1999 nennen die Quellen verschiedene Tage. Wer weniger als drei Wochen auf der Bank saß, fehlt bei den Trainern. Der Abstieg 1957 steht bei niemandem, weil in dem Sommer auch der Präsident wechselte. ' . dct_archiv_quelle() . dct_lager_portraet_satz(); // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen escaped ?></p>
		</section>
		<?php else : ?>
		<header class="titelkopf"><h1><?php the_title(); ?></h1><p class="titelkopf__satz">Die Daten fehlen gerade. Schau bitte später noch einmal vorbei.</p></header>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
