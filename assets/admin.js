( function () {
	var C = window.WRBC, $ = function ( id ) { return document.getElementById( id ); };
	C.pending = +C.pending; C.job = +C.job;
	C.costs = { post: +C.costs.post || 0, audio: +C.costs.audio || 0, images: +C.costs.images || 0 };
	var timer = null;

	function post( action, extra ) {
		var fd = new FormData();
		fd.append( 'action', action ); fd.append( 'nonce', C.nonce ); fd.append( 'post', C.post );
		Object.keys( extra || {} ).forEach( function ( k ) { fd.append( k, extra[ k ] ); } );
		return fetch( C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
	}
	function show( id, on ) { var el = $( id ); if ( el ) el.hidden = ! on; }
	function err( msg ) { var e = $( 'wrbc-error' ); e.textContent = msg; e.hidden = ! msg; }
	function cost() {
		if ( ! $( 'wrbc-cost' ) ) return;
		var c = C.costs.post + ( $( 'wrbc-audio' ).checked ? C.costs.audio : 0 ) + ( $( 'wrbc-images' ).checked ? C.costs.images : 0 );
		$( 'wrbc-cost' ).textContent = c; if ( $( 'wrbc-cost' ).nextSibling ) $( 'wrbc-cost' ).nextSibling.textContent = c === 1 ? ' credit' : ' credits';
	}
	function compare() {
		show( 'wrbc-start', false ); show( 'wrbc-progress', false );
		$( 'wrbc-f1' ).src = C.links.current;
		$( 'wrbc-f2' ).src = C.links.optimized;
		show( 'wrbc-compare', true );
	}
	function poll() {
		post( 'wrbc_status' ).then( function ( r ) {
			if ( ! r.success ) { clearInterval( timer ); show( 'wrbc-progress', false ); show( 'wrbc-start', true ); err( r.data && r.data.message || 'Something went wrong.' ); return; }
			var d = r.data;
			if ( $( 'wrbc-credit-count' ) && typeof d.credits !== 'undefined' ) $( 'wrbc-credit-count' ).textContent = d.credits;
			$( 'wrbc-msg' ).textContent = ( d.message || 'Working' ) + '…';
			steps( d.stage, d.status );
			if ( d.status === 'done' ) { clearInterval( timer ); clearInterval( tick ); compare(); if ( d.warning ) err( d.warning ); }
			if ( d.status === 'failed' ) {
				clearInterval( timer ); show( 'wrbc-progress', false ); show( 'wrbc-start', true );
				err( ( d.error || 'The optimization could not finish.' ) + ' Your credits were refunded.' );
			}
		} ).catch( function () { /* keep polling */ } );
	}
	var t0 = 0, tick = null, order = [ 'write', 'img', 'audio', 'render' ];
	function steps( stage, status ) {
		var cur = status === 'done' ? 99 : order.indexOf( String( stage || 'write' ).split( ':' )[0] );
		document.querySelectorAll( '#wrbc-steps li' ).forEach( function ( li ) {
			var i = order.indexOf( li.getAttribute( 'data-s' ) );
			li.className = i < cur ? 'is-done' : ( i === cur ? 'is-now' : '' );
		} );
	}
	function startPolling() {
		t0 = Date.now(); clearInterval( tick );
		tick = setInterval( function () { var s = Math.floor( ( Date.now() - t0 ) / 1000 ); if ( $( 'wrbc-elapsed' ) ) $( 'wrbc-elapsed' ).textContent = Math.floor( s / 60 ) + ':' + ( '0' + s % 60 ).slice( -2 ); }, 1000 );
		steps( 'write' );
		show( 'wrbc-start', false ); show( 'wrbc-progress', true ); err( '' );
		poll(); timer = setInterval( poll, 4000 );
	}

	if ( $( 'wrbc-audio' ) ) { $( 'wrbc-audio' ).addEventListener( 'change', cost ); $( 'wrbc-images' ).addEventListener( 'change', cost ); cost(); }

	if ( $( 'wrbc-go' ) ) $( 'wrbc-go' ).addEventListener( 'click', function () {
		var b = this; b.disabled = true; err( '' );
		$( 'wrbc-msg' ).textContent = 'Starting…';
		post( 'wrbc_start', { audio: $( 'wrbc-audio' ).checked ? 1 : '', images: $( 'wrbc-images' ).checked ? 1 : '' } ).then( function ( r ) {
			b.disabled = false;
			if ( ! r.success ) { err( r.data && r.data.message || 'Could not start.' ); return; }
			if ( $( 'wrbc-credit-count' ) ) $( 'wrbc-credit-count' ).textContent = r.data.credits;
			startPolling();
		} ).catch( function () { b.disabled = false; err( 'Could not reach the server. Please try again.' ); } );
	} );

	if ( $( 'wrbc-apply' ) ) $( 'wrbc-apply' ).addEventListener( 'click', function () {
		var b = this; b.disabled = true; b.textContent = 'Updating…';
		post( 'wrbc_apply' ).then( function ( r ) {
			if ( ! r.success ) { b.disabled = false; b.textContent = 'Approve and update post'; err( r.data && r.data.message || 'Could not update.' ); return; }
			var w = document.querySelector( '.wrbc' );
			w.innerHTML = '<div class="wrbc-card wrbc-done"><h1>Your post is updated.</h1><p>The original was saved as a revision.</p><p><a class="button button-primary button-hero" href="' + r.data.view + '">View post</a> <a class="button button-hero" href="' + r.data.edit + '">Edit post</a></p><p><a href="' + C.repurpose + '"><strong>Next: turn it into social posts, an email and a video script →</strong></a></p></div>';
		} );
	} );

	if ( $( 'wrbc-discard' ) ) $( 'wrbc-discard' ).addEventListener( 'click', function () {
		if ( ! confirm( 'Discard this optimized version? The credit used for it is not refunded. If the result is faulty, send us a screenshot instead (link on this page) and we will add 1 credit back.' ) ) return;
		post( 'wrbc_discard' ).then( function () { location.reload(); } );
	} );

	if ( $( 'wrbc-restore' ) ) $( 'wrbc-restore' ).addEventListener( 'click', function () {
		if ( ! confirm( 'Restore the original version of this post?' ) ) return;
		post( 'wrbc_restore' ).then( function ( r ) { if ( r.success ) location.reload(); else err( r.data.message ); } );
	} );

	if ( C.pending ) compare();
	else if ( C.job ) startPolling();
} )();
