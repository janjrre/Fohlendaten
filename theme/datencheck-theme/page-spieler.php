<?php
/**
 * Seite „Spieler“: alle Profis, dahinter jeder mit einer eigenen Ansicht.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_profi = dct_spieler_gewaehlt();
get_template_part( $dct_profi ? 'teile/spieler' : 'teile/spieler-alle', null, array( 'spieler' => $dct_profi ) );
get_footer();
