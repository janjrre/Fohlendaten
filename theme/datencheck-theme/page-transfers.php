<?php
/**
 * Seite „Transfers und Gerüchte“: wer kommt, wer geht, wie wahrscheinlich das ist und woher die Meldung stammt.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$dct_t     = dct_transfers( get_post() );
	$dct_stand = dct_transfers_zeit( $dct_t['stand'] );
	$dct_teile = array(
		array( 'bestaetigt', 'Bestätigt', dct_transfers_von( $dct_t, 'bestätigt' ) ),
		array( 'kommt', 'Wer kommt?', dct_transfers_von( $dct_t, 'gerücht', 'kommt' ) ),
		array( 'geht', 'Wer geht?', dct_transfers_von( $dct_t, 'gerücht', 'geht' ) ),
	);
	$dct_weg   = dct_transfers_von( $dct_t, 'erledigt' );
	?>
	<main id="main" class="transfers">
		<header class="titelkopf transfers__kopf">
			<div>
				<h1><?php the_title(); ?></h1>
				<?php if ( $dct_t['fazit'] ) : ?><p class="titelkopf__fazit"><?php echo esc_html( $dct_t['fazit'] ); ?></p><?php endif; ?>
				<?php if ( $dct_t['satz'] ) : ?><p class="titelkopf__satz"><?php echo esc_html( $dct_t['satz'] ); ?></p><?php endif; ?>
				<?php if ( $dct_stand ) : ?><p class="meta">Stand: <?php echo esc_html( wp_date( 'j. F Y, G:i', $dct_stand ) . "\u{a0}Uhr" ); ?></p><?php endif; ?>
			</div>
			<?php echo $dct_t['liste'] ? dct_transfers_leiter( $dct_t ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</header>
		<?php if ( $dct_t['lage'] ) : ?>
			<section class="transfers__lage" aria-labelledby="t-lage">
				<h2 class="ueberschrift" id="t-lage"><?php echo esc_html( $dct_t['lagetitel'] ? $dct_t['lagetitel'] : 'Die Ausgangslage' ); ?></h2>
				<div><p><?php echo implode( '</p><p>', array_map( 'esc_html', $dct_t['lage'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped ?></p>
				<?php echo $dct_t['quelle'] ? '<h3>Quellen</h3>' . dct_transfers_quellen( $dct_t['quelle'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			</section>
		<?php endif; ?>
		<?php foreach ( $dct_teile as list( $dct_id, $dct_titel, $dct_liste ) ) : ?>
			<?php if ( $dct_liste ) : ?>
				<section class="transfers__teil" aria-labelledby="t-<?php echo esc_attr( $dct_id ); ?>">
					<h2 class="ueberschrift" id="t-<?php echo esc_attr( $dct_id ); ?>"><?php echo esc_html( $dct_titel ); ?></h2>
					<?php if ( 'bestaetigt' !== $dct_id ) : ?><p class="unterzeile"><?php echo esc_html( ( count( $dct_liste ) > 1 ? 'Alles Gerüchte' : 'Ein Gerücht' ) . ', bis ein Verein den Wechsel meldet.' . ( count( $dct_liste ) > 1 ? ' Das wahrscheinlichste steht oben.' : '' ) ); ?></p><?php endif; ?>
					<?php echo dct_transfers_eintraege( $dct_liste ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
					<?php echo array_filter( $dct_liste, 'dct_transfers_unser' ) ? '<p class="klein transfers__bilder">' . trim( dct_lager_portraet_satz() ) . '</p>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
				</section>
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( $dct_weg ) : ?>
			<section class="transfers__teil transfers__weg" aria-labelledby="t-weg">
				<h2 class="ueberschrift" id="t-weg">Vom Tisch</h2>
				<?php echo implode( '', array_map( 'dct_transfers_eintrag', $dct_weg ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</section>
		<?php endif; ?>
		<?php if ( trim( get_the_content() ) !== '' ) : ?><div class="entry-content transfers__inhalt"><?php the_content(); ?></div><?php endif; ?>
		<section class="transfers__regeln" aria-labelledby="t-regeln">
			<h2 class="ueberschrift" id="t-regeln" tabindex="-1">So schätzen wir ein</h2>
			<p>Jedes Gerücht bekommt eine von fünf Stufen. Sie gilt bis zum Ende der laufenden Transferphase. Genauere Prozentzahlen wären geraten. Wenn wir richtig liegen, klappen von zehn Wechseln einer Stufe am Ende etwa so viele, wie der Balken zeigt.</p>
			<dl class="stufen">
				<?php foreach ( DCT_STUFEN as $dct_nr => $dct_s ) : ?>
					<div><dt><?php echo esc_html( dct_satzanfang( $dct_s[0] ) ); ?></dt><dd class="stufen__zehn"><b><?php echo esc_html( $dct_s[1] ); ?></b><?php echo dct_transfers_balken( $dct_nr ); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></dd><dd><?php echo esc_html( $dct_s[2] ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
			<p>Schreibt ein Portal nur ab, zählt das nicht als weitere Quelle. Wir nennen dann auch, wer es zuerst gemeldet hat. Bestätigt ist ein Wechsel erst, wenn einer der Vereine ihn meldet. Was nach dem Ende der Transferphase aus unseren Einschätzungen geworden ist, steht danach hier.</p>
		</section>
	</main>
	<?php
endwhile;
get_footer();
