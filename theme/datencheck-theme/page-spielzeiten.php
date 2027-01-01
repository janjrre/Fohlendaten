<?php
/**
 * Seite „Spielzeiten“: alle Spielzeiten seit 1965 als kleine Tabellenkurven, dahinter je Spielzeit eine eigene Ansicht.
 */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$dct_jahr = dct_spielzeit_gewaehlt();
get_template_part( ! $dct_jahr ? 'teile/spielzeiten' : ( dct_spielzeit( $dct_jahr ) ? 'teile/spielzeit' : 'teile/spielzeit-frueher' ), null, array( 'jahr' => $dct_jahr ) );
get_footer();
