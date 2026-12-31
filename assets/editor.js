( function ( wp ) {
	if ( ! wp || ! wp.plugins ) return;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var Slot = ( wp.editor && wp.editor.PluginPostStatusInfo ) || ( wp.editPost && wp.editPost.PluginPostStatusInfo );
	if ( ! Slot ) return;

	var C = window.WRBC_EDITOR || {};

	wp.plugins.registerPlugin( 'wrb-optimizer', {
		render: function () {
			var id = wp.data.useSelect( function ( s ) { return s( 'core/editor' ).getCurrentPostId(); } );
			var dirty = wp.data.useSelect( function ( s ) { return s( 'core/editor' ).isEditedPostDirty(); } );
			var working = useState( false );
			var busy = working[ 0 ], setBusy = working[ 1 ];

			function redo( confirm ) {
				setBusy( true );
				var body = 'action=wrbc_redo_audio&post=' + encodeURIComponent( C.post ) + '&nonce=' + encodeURIComponent( C.nonce ) + ( confirm ? '&confirm=1' : '' );
				fetch( C.ajax, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: body
				} ).then( function ( r ) { return r.json(); } ).then( function ( j ) {
					if ( ! j || ! j.success ) {
						var d = ( j && j.data ) || {};
						if ( d.needs_confirm ) {
							setBusy( false );
							if ( window.confirm( d.message ) ) redo( true );
							return;
						}
						setBusy( false );
						window.alert( d.message || 'Could not refresh the read-aloud audio.' );
						return;
					}
					var d = j.data || {};
					var msg;
					if ( d.charged ) {
						msg = 'Read-aloud refreshed. 1 credit used — ' + d.pack_left + ' refresh' + ( 1 === d.pack_left ? '' : 'es' ) + ' left on this post.';
					} else {
						msg = 'Read-aloud refreshed — ' + d.free_left + ' free refresh' + ( 1 === d.free_left ? '' : 'es' ) + ' left on this post.';
					}
					window.alert( msg );
					window.location.reload();
				} ).catch( function () {
					setBusy( false );
					window.alert( 'Could not reach Write Rank Build. Please try again.' );
				} );
			}

			var children = [
				el( wp.components.Button, {
					key: 'opt',
					variant: 'secondary',
					style: { width: '100%', justifyContent: 'center' },
					onClick: function () {
						if ( dirty && ! window.confirm( 'Save your changes first? Unsaved changes will not be included.' ) ) return;
						window.location.href = C.url + id;
					}
				}, 'Optimize with WRB' )
			];

			if ( C.hasAudio ) {
				children.push( el( wp.components.Button, {
					key: 'redo',
					variant: 'secondary',
					disabled: busy,
					style: { width: '100%', justifyContent: 'center' },
					onClick: function () {
						if ( busy ) return;
						if ( dirty ) { window.alert( 'Please save your post first, then refresh the read-aloud. The audio is recorded from your saved text.' ); return; }
						redo( false );
					}
				}, busy ? 'Refreshing read-aloud…' : 'Redo read-aloud' ) );
			}

			return el( Slot, null, el( 'div', { style: { display: 'flex', flexDirection: 'column', gap: '8px', width: '100%' } }, children ) );
		}
	} );
} )( window.wp );
