<?php
/**
 * Einzelner Beitrag. Geschichten aus der Kull beginnen dunkel und haben den mitlaufenden Spielstand.
 */
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$dct_p       = get_post();
	$dct_kull    = dct_ist_kull( $dct_p );
	$dct_fans    = ! $dct_kull && dct_ist_fans( $dct_p );
	$dct_jahr    = dct_erzaehljahr( $dct_p );
	$dct_rubrik  = dct_rubrik( $dct_p );
	$dct_foto    = dct_foto( $dct_p );
	$dct_stand   = $dct_kull ? dct_stand( $dct_p ) : null;
	$dct_partner = dct_gegenstueck( $dct_p );
	// Ohne Foto steht dort eine große Zahl, aber nicht das Jahr: Das steht schon über dem Titel.
	$dct_tafel   = $dct_foto || ! $dct_kull ? '' : dct_bild( $dct_p, 'gross', true );
	$dct_tafel   = wp_strip_all_tags( $dct_tafel ) === $dct_jahr ? '' : $dct_tafel;
	$dct_format  = $dct_foto ? trim( dct_foto_format( $dct_foto[0] ) ) : '';
	?>
	<main id="main" class="beitrag<?php echo $dct_kull ? ' geschichte' : ''; ?>">
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<?php if ( $dct_stand ) : ?>
				<noscript><style>.stand{display:none!important}</style></noscript>
				<div class="stand"><p aria-live="off"><b><span><?php echo esc_html( $dct_stand['heim'] ); ?></span> <span class="tore ist-leer" data-tore>–</span> <span><?php echo esc_html( $dct_stand['gast'] ); ?></span></b><span data-ort><?php echo esc_html( $dct_stand['ort'] ); ?></span></p></div>
			<?php endif; ?>
			<header class="auftakt auftakt--dunkel<?php echo $dct_format ? ' auftakt--hoch' : ''; ?>">
				<div class="auftakt__text">
					<?php if ( $dct_rubrik[0] ) : ?><p class="rubrik<?php echo $dct_fans ? ' schal schal--klein' : ''; ?>"><a href="<?php echo esc_url( $dct_rubrik[1] ); ?>"><?php echo esc_html( $dct_rubrik[0] ); ?></a></p><?php endif; ?>
					<?php if ( '' !== $dct_jahr ) : ?><p class="auftakt__jahr" aria-hidden="true"><?php echo esc_html( $dct_jahr ); ?></p><?php endif; ?>
					<h1 style="--wort:<?php echo (int) dct_wort( dct_kurztitel( $dct_p ) ); ?>"><?php if ( '' !== $dct_jahr ) : ?><span class="screen-reader-text"><?php echo esc_html( $dct_jahr ); ?>: </span><?php endif; ?><?php echo esc_html( dct_kurztitel( $dct_p ) ); ?></h1>
					<?php if ( has_excerpt() ) : ?><p class="auftakt__vor"><?php echo esc_html( dct_auszug( $dct_p ) ); ?></p><?php endif; ?>
					<p class="meta"><?php echo dct_metasatz( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				</div>
				<?php if ( $dct_foto || $dct_tafel ) : ?>
					<figure class="auftakt__bild"><div class="auftakt__foto"><?php echo $dct_foto ? dct_foto_html( $dct_foto[0], 'gross', $dct_foto[1], true ) : $dct_tafel; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div><?php if ( $dct_foto ) : ?><figcaption class="bildtext"><?php echo dct_unterschrift( $dct_foto[0], null, $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figcaption><?php endif; ?></figure>
				<?php endif; ?>
			</header>
			<?php echo dct_spielkasten( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<div class="entry-content"><?php the_content(); ?><?php wp_link_pages(); ?><?php echo comments_open() || get_comments_number() ? '' : dct_teilen(); // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></div>
			<?php echo dct_begriff_karten(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		if ( $dct_kull ) :
			echo dct_elf_mannschaft( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
			$dct_liste  = array_reverse( dct_kull_geschichten() );
			$dct_stelle = array_search( $dct_p->ID, wp_list_pluck( $dct_liste, 'ID' ), true );
			// Die erste und die letzte Geschichte haben nur einen Nachbarn, dann kommt der übernächste dazu.
			$dct_nah    = 0 === $dct_stelle ? array( 1, 2 ) : ( count( $dct_liste ) - 1 === $dct_stelle ? array( $dct_stelle - 2, $dct_stelle - 1 ) : array( $dct_stelle - 1, $dct_stelle + 1 ) );
			$dct_danach = $dct_stelle === false ? array() : array_filter( array( $dct_liste[ $dct_nah[0] ] ?? null, $dct_liste[ $dct_nah[1] ] ?? null ) );
			?>
			<section class="kull" aria-labelledby="mehr-titel">
				<div class="kull__innen">
					<h2 class="ueberschrift" id="mehr-titel"><?php echo 0 === $dct_stelle ? 'Wie es weiterging' : ( count( $dct_liste ) - 1 === $dct_stelle ? 'Was davor geschah' : 'Davor und danach' ); ?></h2>
					<?php dct_zeitstrahl( $dct_p->ID ); ?>
					<div class="kacheln kacheln--nachbarn">
						<?php
						foreach ( $dct_danach as $dct_g ) {
							dct_kachel( $dct_g, false, 'h3', count( $dct_danach ) > 1 ? 'halb' : 'halb-breit' );
						}
						?>
					</div>
					<?php dct_fotozeile( $dct_danach ); ?>
				</div>
			</section>
			<?php
		endif;
		$dct_mehr   = $dct_fans ? array_slice( array_values( array_filter( dct_fans_beitraege(), fn( $p ) => $p->ID !== $dct_p->ID ) ), 0, 3 ) : array();
		if ( $dct_mehr ) {
			dct_fans_reihe( $dct_mehr, dct_schal( 'h2', 'Mehr von den Fans', $dct_rubrik[1], 'mehr-titel' ), 'mehr-titel' );
		}
		$dct_kat    = array_filter( array( dct_kategorie( 'kull' ), $dct_mehr ? dct_kategorie( 'fans' ) : null ) );
		$dct_andere = dct_beitraege( array( 'numberposts' => 60, 'post__not_in' => array( $dct_p->ID, $dct_partner && ! dct_ist_kull( $dct_partner ) ? $dct_partner->ID : 0 ), 'category__not_in' => array_column( $dct_kat, 'term_id' ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		$dct_andere = array_slice( array_merge( $dct_partner ? array( $dct_partner ) : array(), dct_verwandte( $dct_p, $dct_andere ) ), 0, $dct_kull ? 2 : 3 );
		if ( $dct_andere ) :
			?>
			<section class="neu" aria-labelledby="weiter-titel">
				<h2 class="ueberschrift" id="weiter-titel">Weiterlesen</h2>
				<?php
				foreach ( $dct_andere as $dct_a ) {
					dct_zeile( $dct_a, 'h3' );
				}
				echo dct_weiter_ausprobieren( $dct_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped
				dct_fotozeile( $dct_andere );
				?>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

get_footer();
