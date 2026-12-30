<?php
defined( 'ABSPATH' ) || exit;

/**
 * Eigene Blöcke für Datenchecks.
 *
 * Die Blöcke speichern nur ihren Inhalt. Der äußere Rahmen wird beim Ausliefern
 * per PHP gebaut, damit sich das Aussehen später ändern lässt, ohne dass alte
 * Beiträge im Editor als "ungültig" markiert werden.
 */
add_action( 'init', 'dcw_bloecke_registrieren' );
function dcw_bloecke_registrieren() {
	wp_register_script(
		'dcw-bloecke',
		DCW_URL . 'assets/blocks.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
		DCW_VERSION,
		true
	);
	wp_register_style( 'dcw-bloecke-editor', DCW_URL . 'assets/editor.css', array(), DCW_VERSION );

	$gemeinsam = array(
		'api_version'   => 3,
		'category'      => 'dcw',
		'editor_script' => 'dcw-bloecke',
		'editor_style'  => 'dcw-bloecke-editor',
	);

	register_block_type( 'dcw/kurzfazit', $gemeinsam + array(
		'title'           => 'Kurzfazit',
		'attributes'      => array(
			'leitfrage' => array( 'type' => 'string', 'default' => '' ),
		),
		'render_callback' => 'dcw_render_kurzfazit',
	) );

	register_block_type( 'dcw/zwischenfazit', $gemeinsam + array(
		'title'           => 'Zwischenfazit',
		'render_callback' => 'dcw_render_zwischenfazit',
	) );

	register_block_type( 'dcw/quellen', $gemeinsam + array(
		'title'           => 'Quellen',
		'attributes'      => array(
			'stand' => array( 'type' => 'string', 'default' => '' ),
		),
		'render_callback' => 'dcw_render_quellen',
	) );
}

add_filter( 'block_categories_all', function ( $kategorien ) {
	array_unshift( $kategorien, array( 'slug' => 'dcw', 'title' => 'Datencheck' ) );
	return $kategorien;
} );

function dcw_render_kurzfazit( $attr, $inhalt ) {
	$frage = trim( (string) ( $attr['leitfrage'] ?? '' ) );
	$html  = '<aside class="dcw-box dcw-kurzfazit" aria-label="Das Wichtigste">';
	if ( $frage !== '' ) {
		$html .= '<p class="dcw-kurzfazit__frage"><span>Die Frage</span>' . esc_html( $frage ) . '</p>';
	}
	$html .= '<div class="dcw-box__kopf">Das Wichtigste</div><div class="dcw-box__inhalt">' . $inhalt . '</div></aside>';
	return $html;
}

function dcw_render_zwischenfazit( $attr, $inhalt ) {
	return '<aside class="dcw-box dcw-zwischenfazit" aria-label="Zwischenfazit"><div class="dcw-box__kopf">Zwischenfazit</div><div class="dcw-box__inhalt">' . $inhalt . '</div></aside>';
}

function dcw_render_quellen( $attr, $inhalt ) {
	$stand = trim( (string) ( $attr['stand'] ?? '' ) );
	$kopf  = 'Quellen und Methodik';
	if ( $stand !== '' ) {
		$kopf .= ' <span class="dcw-quellen__stand">Stand: ' . esc_html( $stand ) . '</span>';
	}
	return '<section class="dcw-box dcw-quellen" id="quellen"><div class="dcw-box__kopf">' . $kopf . '</div><div class="dcw-box__inhalt">' . $inhalt . '</div></section>';
}
