/**
 * Atelier — rejestracja bloków w edytorze (bez kroku build).
 * Panel ustawień jest generowany z definicji w inc/blocks.php, a podgląd renderuje serwer —
 * dzięki temu edytor pokazuje dokładnie to, co zobaczą odwiedzający.
 */
( function ( wp, defs ) {
	'use strict';
	if ( ! wp || ! defs ) return;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;

	function imagesControl( props, key, def ) {
		var ids = props.attributes[ key ] || [];
		return el( be.MediaUploadCheck, { key: key },
			el( 'div', { className: 'atelier-images-control' },
				el( 'p', { className: 'components-base-control__label' }, def.label ),
				el( 'div', { className: 'atelier-images-control__list' },
					ids.map( function ( id ) {
						var media = wp.data.select( 'core' ).getMedia( id );
						var url = media && media.media_details && media.media_details.sizes && media.media_details.sizes.thumbnail ? media.media_details.sizes.thumbnail.source_url : ( media ? media.source_url : '' );
						return el( 'span', { key: id, className: 'atelier-images-control__thumb', style: url ? { backgroundImage: 'url(' + url + ')' } : {} } );
					} )
				),
				el( be.MediaUpload, {
					allowedTypes: [ 'image' ],
					multiple: true,
					gallery: true,
					value: ids,
					onSelect: function ( media ) {
						var obj = {};
						obj[ key ] = media.map( function ( m ) { return m.id; } );
						props.setAttributes( obj );
					},
					render: function ( o ) {
						return el( Fragment, null,
							el( c.Button, { variant: 'secondary', onClick: o.open }, ids.length ? 'Zmień / ustaw kolejność' : 'Wybierz zdjęcia' ),
							ids.length ? el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { var o2 = {}; o2[ key ] = []; props.setAttributes( o2 ); } }, 'Wyczyść' ) : null
						);
					},
				} )
			)
		);
	}

	function control( props, key, def ) {
		var value = props.attributes[ key ];
		var set = function ( v ) { var o = {}; o[ key ] = v; props.setAttributes( o ); };
		switch ( def.type ) {
			case 'images': return imagesControl( props, key, def );
			case 'toggle': return el( c.ToggleControl, { key: key, label: def.label, checked: !! value, onChange: set, __nextHasNoMarginBottom: true } );
			case 'range': return el( c.RangeControl, { key: key, label: def.label, value: value, min: def.min, max: def.max, onChange: set, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } );
			case 'select':
				return el( c.SelectControl, {
					key: key, label: def.label, value: value, onChange: set, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true,
					options: Object.keys( def.options ).map( function ( k ) { return { value: k, label: def.options[ k ] }; } ),
				} );
			case 'textarea': return el( c.TextareaControl, { key: key, label: def.label, value: value || '', onChange: set, rows: 3, __nextHasNoMarginBottom: true } );
			default: return el( c.TextControl, { key: key, label: def.label, value: value || '', onChange: set, type: def.type === 'url' ? 'url' : 'text', __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } );
		}
	}

	Object.keys( defs ).forEach( function ( name ) {
		var def = defs[ name ];
		var controls = def.controls || {};
		wp.blocks.registerBlockType( name, {
			apiVersion: 3,
			title: def.title,
			description: def.description,
			category: 'atelier',
			icon: def.icon,
			supports: { align: [ 'wide', 'full' ], html: false, anchor: true },
			edit: function ( props ) {
				var blockProps = be.useBlockProps( { className: 'atelier-editor-block' } );
				var keys = Object.keys( controls );
				var attrs = {};
				Object.keys( props.attributes ).forEach( function ( k ) { if ( k !== 'className' && k !== 'anchor' ) attrs[ k ] = props.attributes[ k ]; } );
				return el( 'div', blockProps,
					keys.length ? el( be.InspectorControls, null, ( function () {
						// Grupowanie ustawień w panele (np. Treść / Zdjęcia / Animacja pokazu / Wygląd).
						var panels = [], byName = {};
						keys.forEach( function ( k ) {
							var name = controls[ k ].panel || 'Ustawienia';
							if ( ! byName[ name ] ) { byName[ name ] = []; panels.push( name ); }
							byName[ name ].push( k );
						} );
						return panels.map( function ( name, idx ) {
							return el( c.PanelBody, { key: name, title: name, initialOpen: idx === 0 }, byName[ name ].map( function ( k ) { return control( props, k, controls[ k ] ); } ) );
						} );
					} )() ) : null,
					el( c.Disabled, null,
						el( SSR, {
							block: name,
							attributes: attrs,
							urlQueryArgs: props.context && props.context.postId ? { post_id: props.context.postId } : {},
							EmptyResponsePlaceholder: function () {
								return el( c.Placeholder, { icon: def.icon, label: def.title, instructions: def.description } );
							},
						} )
					)
				);
			},
			save: function () { return null; },
		} );
	} );
} )( window.wp, window.atelierBlocks );
