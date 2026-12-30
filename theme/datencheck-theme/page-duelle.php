<?php
/**
 * Seite „Duelle“: alle Gegner seit 1965, dahinter je Gegner eine eigene Ansicht.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_name = dct_duell_gewaehlt();
get_template_part( '' !== $dct_name && null !== $dct_name ? 'teile/duell' : 'teile/duelle', null, array( 'gegner' => $dct_name ) );
get_footer();
