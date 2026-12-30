<?php
/**
 * Seite „Große Abende“: Spiele im DFB-Pokal und im Europapokal, jedes mit seinem Spielstand als Kurve. Oben alle Kurven klein als Verzeichnis.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
list( $dct_vor, $dct_abende, $dct_rest ) = dct_abende_kapitel( apply_filters( 'the_content', get_the_content() ) );
$dct_mit   = array_filter( $dct_abende, fn( $a ) => $a['daten'] );
$dct_fotos = dct_chronik_feld( get_post() );
?>
<main id="main" class="abende">
	<header class="titelkopf abende__kopf">
		<div>
			<h1><?php the_title(); ?></h1>
			<?php if ( $dct_mit ) : ?><p class="titelkopf__fazit"><?php echo esc_html( dct_abende_satz( array_column( $dct_mit, 'daten' ) ) ); ?></p><?php endif; ?>
			<?php if ( trim( $dct_vor ) !== '' ) : ?><div class="titelkopf__satz"><?php echo wp_kses_post( $dct_vor ); ?></div><?php endif; ?>
		</div>
		<?php if ( $dct_mit ) : ?>
			<nav aria-label="Alle Abende"><ol><?php foreach ( $dct_mit as $dct_a ) : ?><li><a href="#<?php echo esc_attr( $dct_a['id'] ); ?>"><b><?php echo (int) $dct_a['jahr']; ?></b> <span><?php echo esc_html( $dct_a['daten']['name'] ); ?></span><?php echo dct_abende_klein( $dct_a['daten'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- nur Zahlen ?></a></li><?php endforeach; ?></ol></nav>
		<?php endif; ?>
	</header>
	<?php foreach ( $dct_abende as $dct_a ) : ?>
		<?php
		// Hat ein Jahr zwei Abende, gehört das Foto zum ersten.
		$dct_foto = $dct_fotos[ $dct_a['jahr'] ] ?? array( 0, '', '' );
		unset( $dct_fotos[ $dct_a['jahr'] ] );
		?>
		<section class="festabend<?php echo $dct_a['daten'] ? ' ist-' . esc_attr( dct_abende_art( $dct_a['daten'] ) ) : ''; ?>" id="<?php echo esc_attr( $dct_a['id'] ); ?>">
			<div class="festabend__text">
				<h2><span class="festabend__jahr"><?php echo (int) $dct_a['jahr']; ?><i class="screen-reader-text">: </i></span><?php echo wp_kses_post( $dct_a['titel'] ); ?></h2>
				<?php echo $dct_a['text']; // phpcs:ignore WordPress.Security.EscapeOutput -- Inhalt der Seite ?>
				<?php if ( $dct_foto[0] ) : ?><figure class="festabend__foto"><?php echo dct_foto_html( $dct_foto[0], 'halb-breit', $dct_foto[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption></figure><?php endif; ?>
			</div>
			<?php echo $dct_a['daten'] ? dct_abende_partien( $dct_a['daten'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</section>
	<?php endforeach; ?>
	<?php if ( trim( $dct_rest ) !== '' ) : ?><div class="abende__rest"><div class="entry-content"><?php echo $dct_rest; // phpcs:ignore WordPress.Security.EscapeOutput -- Inhalt der Seite ?></div></div><?php endif; ?>
</main>
<?php
get_footer();
