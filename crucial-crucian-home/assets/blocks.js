( function ( blocks, element, serverSideRender, blockEditor, components ) {
	var el = element.createElement;

	function editWithPreview( name ) {
		return function ( props ) {
			return el(
				'div',
				blockEditor.useBlockProps(),
				el( serverSideRender, { block: name, attributes: props.attributes } )
			);
		};
	}

	blocks.registerBlockType( 'cc/home-search', {
		apiVersion: 3,
		title: 'Homepage search',
		icon: 'search',
		category: 'widgets',
		attributes: {
			buttonLabel: { type: 'string', default: 'Search' },
			placeholder: { type: 'string', default: 'Beach, bakery, ferry' }
		},
		edit: function ( props ) {
			return el(
				'div',
				blockEditor.useBlockProps(),
				el( components.TextControl, {
					label: 'Button label',
					value: props.attributes.buttonLabel,
					onChange: function ( value ) {
						props.setAttributes( { buttonLabel: value } );
					}
				} ),
				el( components.TextControl, {
					label: 'Search placeholder',
					value: props.attributes.placeholder,
					onChange: function ( value ) {
						props.setAttributes( { placeholder: value } );
					}
				} ),
				el( serverSideRender, { block: 'cc/home-search', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		}
	} );

	blocks.registerBlockType( 'cc/annual-events', {
		apiVersion: 3,
		title: 'Annual events',
		icon: 'calendar-alt',
		category: 'widgets',
		edit: editWithPreview( 'cc/annual-events' ),
		save: function () {
			return null;
		}
	} );

	blocks.registerBlockType( 'cc/listing-card', {
		apiVersion: 3,
		title: 'Listing card',
		icon: 'index-card',
		category: 'widgets',
		usesContext: [ 'postId', 'postType' ],
		edit: editWithPreview( 'cc/listing-card' ),
		save: function () {
			return null;
		}
	} );

	blocks.registerBlockType( 'cc/activity', {
		apiVersion: 3,
		title: 'Activity',
		icon: 'admin-comments',
		category: 'widgets',
		edit: editWithPreview( 'cc/activity' ),
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.blockEditor, window.wp.components );
