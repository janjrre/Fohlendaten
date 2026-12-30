/* Datencheck-Blöcke für den Editor. Ohne Build-Schritt, nur mit den WordPress-Globals. */
( function ( wp ) {
	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var be = wp.blockEditor;
	var InnerBlocks = be.InnerBlocks;
	var InspectorControls = be.InspectorControls;
	var useBlockProps = be.useBlockProps;
	var c = wp.components;

	function rahmen( props, klasse, kopf, kinder ) {
		var blockProps = useBlockProps( { className: 'dcw-box ' + klasse } );
		return el( 'div', blockProps,
			el( 'div', { className: 'dcw-box__kopf' }, kopf ),
			el( 'div', { className: 'dcw-box__inhalt' }, kinder )
		);
	}

	var absatzVorlage = [ [ 'core/paragraph', { placeholder: 'Text …' } ] ];
	var erlaubt = [ 'core/paragraph', 'core/list', 'core/heading' ];

	registerBlockType( 'dcw/kurzfazit', {
		title: 'Kurzfazit',
		description: 'Leitfrage und Antwort in drei bis fünf Sätzen, ganz oben im Datencheck.',
		icon: 'yes-alt',
		category: 'dcw',
		attributes: { leitfrage: { type: 'string', default: '' } },
		supports: { multiple: false },
		edit: function ( props ) {
			return el( wp.element.Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Leitfrage' },
						el( c.TextareaControl, {
							label: 'Die Frage, die der Datencheck beantwortet',
							value: props.attributes.leitfrage,
							onChange: function ( v ) { props.setAttributes( { leitfrage: v } ); }
						} )
					)
				),
				rahmen( props, 'dcw-kurzfazit',
					props.attributes.leitfrage ? 'Kurzfazit · ' + props.attributes.leitfrage : 'Kurzfazit (Leitfrage rechts in der Seitenleiste)',
					el( InnerBlocks, { template: absatzVorlage, allowedBlocks: erlaubt } )
				)
			);
		},
		save: function () { return el( InnerBlocks.Content ); }
	} );

	registerBlockType( 'dcw/zwischenfazit', {
		title: 'Zwischenfazit',
		description: 'Die Kernaussage eines Kapitels in zwei, drei Sätzen.',
		icon: 'flag',
		category: 'dcw',
		edit: function ( props ) {
			return rahmen( props, 'dcw-zwischenfazit', 'Zwischenfazit',
				el( InnerBlocks, { template: absatzVorlage, allowedBlocks: erlaubt } ) );
		},
		save: function () { return el( InnerBlocks.Content ); }
	} );

	registerBlockType( 'dcw/quellen', {
		title: 'Quellen',
		description: 'Quellen, Datenstand und Methodik am Ende des Beitrags.',
		icon: 'book',
		category: 'dcw',
		attributes: { stand: { type: 'string', default: '' } },
		supports: { multiple: false },
		edit: function ( props ) {
			return el( wp.element.Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Datenstand' },
						el( c.TextControl, {
							label: 'Stand der Daten, z. B. 21.12.2026',
							value: props.attributes.stand,
							onChange: function ( v ) { props.setAttributes( { stand: v } ); }
						} )
					)
				),
				rahmen( props, 'dcw-quellen',
					'Quellen und Methodik' + ( props.attributes.stand ? ' · Stand: ' + props.attributes.stand : '' ),
					el( InnerBlocks, { template: [ [ 'core/list' ] ], allowedBlocks: erlaubt } )
				)
			);
		},
		save: function () { return el( InnerBlocks.Content ); }
	} );

	registerBlockType( 'dcw/diagramm', {
		title: 'Diagramm',
		description: 'Balkendiagramm ohne externen Dienst. Eine Zeile pro Balken: Beschriftung; Wert; optional zweiter Wert.',
		icon: 'chart-bar',
		category: 'dcw',
		attributes: {
			titel: { type: 'string', default: '' },
			unterzeile: { type: 'string', default: '' },
			quelle: { type: 'string', default: '' },
			daten: { type: 'string', default: '' },
			reihen: { type: 'string', default: '' },
			einheit: { type: 'string', default: '' },
			dezimalen: { type: 'number', default: 1 },
			hervorheben: { type: 'string', default: '' },
			vorzeichen: { type: 'boolean', default: false }
		},
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( k ) { return function ( v ) { var o = {}; o[ k ] = v; props.setAttributes( o ); }; };
			var blockProps = useBlockProps( { className: 'dcw-diagramm-editor' } );
			var Vorschau = wp.serverSideRender;
			return el( wp.element.Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: 'Diagramm' },
						el( c.TextControl, { label: 'Titel', value: a.titel, onChange: set( 'titel' ) } ),
						el( c.TextControl, { label: 'Unterzeile', value: a.unterzeile, onChange: set( 'unterzeile' ) } ),
						el( c.TextareaControl, { label: 'Daten (Beschriftung; Wert; Wert 2)', rows: 10, value: a.daten, onChange: set( 'daten' ) } ),
						el( c.TextControl, { label: 'Namen der Werte, z. B. Punkte; Erwartete Punkte', value: a.reihen, onChange: set( 'reihen' ) } ),
						el( c.TextControl, { label: 'Einheit, z. B. %', value: a.einheit, onChange: set( 'einheit' ) } ),
						el( c.RangeControl, { label: 'Nachkommastellen', min: 0, max: 3, value: a.dezimalen, onChange: set( 'dezimalen' ) } ),
						el( c.ToggleControl, { label: 'Plus vor positiven Werten', checked: !! a.vorzeichen, onChange: set( 'vorzeichen' ) } ),
						el( c.TextControl, { label: 'Hervorheben (Beschriftungen, mit ; getrennt)', value: a.hervorheben, onChange: set( 'hervorheben' ) } ),
						el( c.TextControl, { label: 'Quelle, z. B. FotMob, Stand 29.12.2026', value: a.quelle, onChange: set( 'quelle' ) } )
					)
				),
				el( 'div', blockProps,
					a.daten ? el( Vorschau, { block: 'dcw/diagramm', attributes: a } ) :
						el( c.Placeholder, { icon: 'chart-bar', label: 'Diagramm', instructions: 'Daten und Titel rechts in der Seitenleiste eintragen.' } )
				)
			);
		},
		save: function () { return null; }
	} );
} )( window.wp );
