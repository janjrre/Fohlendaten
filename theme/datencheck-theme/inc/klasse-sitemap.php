<?php
/**
 * Seiten, die das Theme selbst erzeugt, für /wp-sitemap.xml: jede Spielzeit und jeder Gegner.
 */
defined( 'ABSPATH' ) || exit;

class DCT_Sitemap extends WP_Sitemaps_Provider {
	private $adressen;

	/**
	 * $adressen liefert die Liste der Adressen, leer solange es die Seite nicht gibt.
	 */
	public function __construct( $name, $adressen ) {
		$this->name        = $name;
		$this->object_type = $name;
		$this->adressen    = $adressen;
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		return 1 === (int) $page_num ? array_map( fn( $url ) => array( 'loc' => $url ), array_values( array_filter( ( $this->adressen )() ) ) ) : array();
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		return ( $this->adressen )() ? 1 : 0;
	}
}
