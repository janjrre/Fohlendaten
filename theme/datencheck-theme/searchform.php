<?php defined( 'ABSPATH' ) || exit; $dct_id = wp_unique_id( 'suche-' ); ?>
<form role="search" method="get" class="suche" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $dct_id ); ?>">Wonach suchst du?</label>
	<div class="suche__zeile">
		<input type="search" id="<?php echo esc_attr( $dct_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
		<button type="submit">Suchen</button>
	</div>
</form>
