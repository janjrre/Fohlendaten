<?php
/**
 * Die Seiten der einzelnen Spielzeiten für /wp-sitemap.xml.
 */
defined( 'ABSPATH' ) || exit;

class DCT_Sitemap_Spielzeiten extends WP_Sitemaps_Provider {
	public function __construct() {
		$this->name        = 'spielzeiten';
		$this->object_type = 'spielzeiten';
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		$liste = array();
		foreach ( 1 === (int) $page_num ? dct_archiv()['zeiten'] : array() as $z ) {
			$url = dct_spielzeit_url( $z[0] );
			if ( $url ) {
				$liste[] = array( 'loc' => $url );
			}
		}
		return $liste;
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		return dct_spielzeiten_seite() ? 1 : 0;
	}
}
