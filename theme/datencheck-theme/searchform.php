<?php
/**
 * Suchfeld. Einen eigenen Namen für Vorlesegeräte gibt get_search_form( array( 'aria_label' => … ) ) mit.
 */
defined( 'ABSPATH' ) || exit;
$dct_id   = wp_unique_id( 'suche-' );
$dct_name = $args['aria_label'] ?? '';
?>
<form role="search" method="get" class="suche"<?php echo $dct_name ? ' aria-label="' . esc_attr( $dct_name ) . '"' : ''; ?> action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $dct_id ); ?>">Wonach suchst du?</label>
	<div class="suche__zeile">
		<input type="search" id="<?php echo esc_attr( $dct_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
		<button type="submit">Suchen</button>
	</div>
</form>
