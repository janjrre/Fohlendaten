<?php
/**
 * Suchfeld. Einen eigenen Namen für Vorlesegeräte gibt get_search_form( array( 'aria_label' => … ) ) mit, eine andere Zeile darüber 'frage'.
 */
defined( 'ABSPATH' ) || exit;
$dct_id   = wp_unique_id( 'suche-' );
$dct_name = $args['aria_label'] ?? '';
?>
<form role="search" method="get" class="suche"<?php echo $dct_name ? ' aria-label="' . esc_attr( $dct_name ) . '"' : ''; ?><?php echo dct_vorschlag_adresse() ? ' data-vorschlag="' . esc_url( dct_vorschlag_adresse() ) . '"' : ''; ?> action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $dct_id ); ?>"><?php echo esc_html( $args['frage'] ?? 'Wonach suchst du?' ); ?></label>
	<div class="suche__zeile">
		<input type="search" id="<?php echo esc_attr( $dct_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" enterkeyhint="search">
		<button type="submit">Suchen</button>
	</div>
</form>
