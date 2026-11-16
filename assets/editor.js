( function ( wp ) {
	if ( ! wp || ! wp.plugins ) return;
	var el = wp.element.createElement;
	var Slot = ( wp.editor && wp.editor.PluginPostStatusInfo ) || ( wp.editPost && wp.editPost.PluginPostStatusInfo );
	if ( ! Slot ) return;
	wp.plugins.registerPlugin( 'wrb-optimizer', {
		render: function () {
			var id = wp.data.useSelect( function ( s ) { return s( 'core/editor' ).getCurrentPostId(); } );
			var dirty = wp.data.useSelect( function ( s ) { return s( 'core/editor' ).isEditedPostDirty(); } );
			return el( Slot, null, el( wp.components.Button, {
				variant: 'secondary',
				style: { width: '100%', justifyContent: 'center' },
				onClick: function () {
					if ( dirty && ! window.confirm( 'Save your changes first? Unsaved changes will not be included.' ) ) return;
					window.location.href = WRBC_EDITOR.url + id;
				}
			}, 'Optimize with WRB' ) );
		}
	} );
} )( window.wp );
