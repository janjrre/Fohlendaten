<?php
/**
 * Fotograf und Lizenz der Fotos für Suchmaschinen. Die Google-Bildersuche zeigt sie neben dem Bild, mit Weg zur Quelle.
 * Alles kommt aus der Beschriftung in der Mediathek, genau wie die Zeile unter dem Foto.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Ein Foto als ImageObject. Null ohne „Foto:“ in der Beschriftung, dann ist es kein fremdes Bild.
 */
function dct_bildrechte( $id ) {
	$lager = dct_lager_foto( $id );
	$roh   = $lager ? dct_lager_nachweis( $lager ) : trim( (string) wp_get_attachment_caption( $id ) );
	$url   = dct_foto_url( $id, '2048x2048' );
	if ( ! $url || ! preg_match( '/^Foto:\s*(?:©\s*)?(.+)$/us', $roh, $t ) ) {
		return null;
	}
	// Der Nachweis endet dort, wo die Lizenz beginnt. Danach folgt nur noch, was am Bild verändert ist.
	$wer   = preg_split( '/,\s*(?=<a\b|gemeinfrei|CC[0 ]|Datenlizenz)/u', $t[1] )[0];
	$wer   = trim( html_entity_decode( wp_strip_all_tags( $wer ), ENT_QUOTES, 'UTF-8' ) );
	$links = function ( $muster ) use ( $roh ) {
		return preg_match( $muster, $roh, $l ) ? html_entity_decode( $l[1], ENT_QUOTES, 'UTF-8' ) : '';
	};
	// „Rob Mieremet / Anefo, Nationaal Archief“: Vorn steht, wer fotografiert hat, dahinter Agentur und Archiv.
	$name = trim( preg_split( '/,| \/ /u', $wer )[0] );
	return array_filter( array(
		'@type'              => 'ImageObject',
		'contentUrl'         => $url,
		'caption'            => $lager ? $lager['t'] : trim( wp_strip_all_tags( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) ) ),
		'creditText'         => $wer,
		'creator'            => array( '@type' => preg_match( '/NRW|^Anefo$|Stadium Guide|Diario/u', $name ) ? 'Organization' : 'Person', 'name' => $name ),
		'license'            => $links( '/<a\b[^>]*href="([^"]+)"[^>]*rel="[^"]*\blicense\b/u' ),
		'acquireLicensePage' => $links( '/<a\b[^>]*href="([^"]+)"[^>]*>Quelle<\/a>/u' ),
	) );
}

/**
 * Das große Foto der Seite, die gerade zu sehen ist, 0 ohne. Unterseiten zeigen nicht das Foto ihrer Seite, sondern eins vom Gladbacher, vom Trainer oder vom Spiel.
 */
function dct_seitenfoto( $post ) {
	if ( '' === dct_tb_unterseite() ) {
		return dct_foto( $post )[0] ?? 0;
	}
	$z = dct_zettel_gewaehlt();
	if ( $z ) {
		return dct_zettel_fotos( $z )[0] ?? 0;
	}
	$e       = dct_gladbacher_kopf();
	$trainer = dct_bank_kopf();
	return $e ? dct_gladbacher_foto( $e, $e['wer'] ? dct_torjaeger()[ $e['wer'] ] ?? null : null ) : ( $trainer ? dct_bank_foto( $trainer ) : 0 );
}

/**
 * Google will die Angaben auf jeder Seite, auf der das Foto steht. Als Hauptbild einer Seite zählt ihr Foto, nicht die Karte mit Text zum Teilen.
 */
add_filter( 'dcw_seo_graph', function ( $graph, $post = null ) {
	if ( ! $post instanceof WP_Post || ! is_singular() || post_password_required( $post ) ) {
		return $graph;
	}
	$foto  = dct_seitenfoto( $post );
	$unter = '' !== dct_tb_unterseite();
	$album = is_page( 'fotos' );
	foreach ( is_page() ? $graph : array() as $i => $teil ) {
		if ( ! str_ends_with( $teil['@id'] ?? '', '#seite' ) ) {
			continue;
		}
		if ( $album ) {
			$graph[ $i ]['@type'] = 'ImageGallery';
		}
		if ( $foto ) {
			$graph[ $i ]['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => dct_foto_url( $foto, 'dct-teilen-16x9' ) );
		} elseif ( $unter ) {
			unset( $graph[ $i ]['primaryImageOfPage'] );
		}
	}
	$fotos = $album ? array_column( dct_album(), 'id' ) : ( $unter ? array_filter( array( $foto ) ) : dct_fotos( $post ) );
	return array_merge( $graph, array_values( array_filter( array_map( 'dct_bildrechte', $fotos ) ) ) );
}, 20, 2 );
