/* Editor side of the Members-only block. Plain JS, no build step. */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	wp.blocks.registerBlockType( 'aoir/members-only', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = be.useBlockProps( { className: 'aoir-members-only-editor' } );
			return el( wp.element.Fragment, null,
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Who can see this', 'aoir-classic' ) },
						el( c.TextControl, {
							label: __( 'Only these roles (optional)', 'aoir-classic' ),
							help: __( 'Comma-separated. Leave empty to use Settings → AoIR members.', 'aoir-classic' ),
							value: a.roles,
							onChange: function ( v ) { props.setAttributes( { roles: v } ); }
						} ),
						el( c.TextareaControl, {
							label: __( 'Message for everyone else', 'aoir-classic' ),
							help: __( 'Leave empty for the standard message.', 'aoir-classic' ),
							value: a.message,
							onChange: function ( v ) { props.setAttributes( { message: v } ); }
						} ),
						el( c.ToggleControl, {
							label: __( 'Show the log-in window to non-members', 'aoir-classic' ),
							help: __( 'Turn off to hide this part completely instead.', 'aoir-classic' ),
							checked: a.showGate,
							onChange: function ( v ) { props.setAttributes( { showGate: v } ); }
						} )
					)
				),
				el( 'div', blockProps,
					el( 'div', { className: 'aoir-members-only-label' }, '🔒 ' + __( 'Members only', 'aoir-classic' ) + ( a.roles ? ' · ' + a.roles : '' ) ),
					el( be.InnerBlocks, { templateLock: false } )
				)
			);
		},
		save: function () {
			return el( be.InnerBlocks.Content );
		}
	} );
} )( window.wp );
