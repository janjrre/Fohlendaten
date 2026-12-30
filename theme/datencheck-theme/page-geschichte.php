<?php
/**
 * Seite „Geschichte“: Kapitel von 1900 bis heute, daneben läuft Gladbachs Tabellenplatz als Linie nach unten.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	list( $dct_vor, $dct_kapitel, $dct_rest ) = dct_chronik( get_post(), apply_filters( 'the_content', get_the_content() ) );
	$dct_ausblick = dct_chronik_ausblick( $dct_kapitel );
	$dct_letztes  = count( $dct_kapitel ) - 1;
	$dct_erstes   = array_key_first( array_filter( $dct_kapitel, fn( $k ) => $k['foto'] ) );
	$dct_begonnen = false;
	?>
	<main id="main" class="chronik">
		<header class="chronik__kopf">
			<h1><?php the_title(); ?></h1>
			<div class="chronik__satz"><p><?php echo esc_html( ( $dct_kapitel ? 'Die Geschichte von Borussia Mönchengladbach seit ' . (int) $dct_kapitel[0]['jahr'] . ': ' . lcfirst( dct_chronik_satz() ) : dct_chronik_satz() ) ); ?></p><?php echo wp_kses_post( $dct_vor ); ?></div>
			<?php echo dct_chronik_kurve(); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?>
			<?php if ( $dct_kapitel ) : ?>
				<nav class="chronik__jahre" aria-label="Kapitel"><ul><?php foreach ( $dct_kapitel as $dct_k ) : ?><li><a href="#jahr-<?php echo (int) $dct_k['jahr']; ?>"><?php echo (int) $dct_k['jahr']; ?></a></li><?php endforeach; ?></ul></nav>
			<?php endif; ?>
		</header>
		<?php foreach ( $dct_kapitel as $dct_i => $dct_k ) : ?>
			<?php $dct_bahn = dct_chronik_bahn( $dct_kapitel, $dct_i ); ?>
			<?php if ( $dct_bahn && ! $dct_begonnen ) : ?>
				<?php $dct_begonnen = true; ?>
				<div class="chronik__lauf">
				<div class="chronik__achse" aria-hidden="true"><p><span>1.</span><span>18.</span><span>2. Liga</span></p></div>
			<?php endif; ?>
			<section class="kapitel<?php echo $dct_bahn ? '' : ' kapitel--vor'; ?><?php echo $dct_i === $dct_letztes ? ' kapitel--ende' : ''; ?>" id="jahr-<?php echo (int) $dct_k['jahr']; ?>" style="--n:<?php echo (int) count( $dct_k['punkte'] ); ?>">
				<div class="kapitel__text">
					<h2><span class="kapitel__jahr"><?php echo (int) $dct_k['jahr']; ?><i class="screen-reader-text">: </i></span><?php echo wp_kses_post( $dct_k['titel'] ); ?></h2>
					<?php if ( 0 === ( $dct_k['punkte'][0]['platz'] ?? 1 ) ) : ?><p class="kapitel__lies">Hier beginnt die Linie. Links steht Platz 1, rechts geht es in die 2. Liga. Jeder Punkt ist eine Saison, die Zahl darin der Platz am Ende.</p><?php endif; ?>
					<?php echo $dct_i === $dct_letztes ? dct_chronik_vor_wegen( $dct_k['text'], $dct_ausblick ) : $dct_k['text']; // phpcs:ignore WordPress.Security.EscapeOutput -- Inhalt der Seite ?>
				</div>
				<?php echo dct_chronik_bild( $dct_k, $dct_i === $dct_erstes ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo $dct_bahn; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</section>
		<?php endforeach; ?>
		<?php echo $dct_begonnen ? '</div>' : ''; ?>
		<?php if ( trim( $dct_rest ) !== '' ) : ?><div class="chronik__rest"><div class="entry-content"><?php echo $dct_rest; // phpcs:ignore WordPress.Security.EscapeOutput -- Inhalt der Seite ?></div></div><?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
