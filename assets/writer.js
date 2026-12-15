(function () {
	var W = window.WRBCW || {};
	function $( id ) { return document.getElementById( id ); }
	function post( action, data, cb, err ) {
		data = data || {}; data.action = action; data.nonce = W.nonce;
		fetch( W.ajax, {
			method: 'POST', credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: new URLSearchParams( data ).toString()
		} ).then( function ( r ) { return r.json(); } )
		.then( function ( j ) { if ( j && j.success ) { cb( j.data || {} ); } else { err( ( j && j.data && j.data.message ) || 'Something went wrong.' ); } } )
		.catch( function () { err( 'Could not reach the server. Try again.' ); } );
	}
	function addSecondary( k ) {
		var inp = $( 'wrbw-secondary' );
		var cur = ( inp.value || '' ).trim();
		var parts = cur ? cur.split( ',' ).map( function ( s ) { return s.trim(); } ).filter( Boolean ) : [];
		if ( parts.indexOf( k ) === -1 ) { parts.push( k ); inp.value = parts.join( ', ' ); }
	}

	var sug = $( 'wrbw-suggest' );
	if ( sug ) sug.addEventListener( 'click', function () {
		var kw = ( $( 'wrbw-keyword' ).value || '' ).trim();
		if ( ! kw ) { $( 'wrbw-keyword' ).focus(); return; }
		sug.disabled = true; var orig = sug.textContent; sug.textContent = 'Finding…';
		post( 'wrbc_writer_suggest', { keyword: kw }, function ( d ) {
			sug.disabled = false; sug.textContent = orig;
			var box = $( 'wrbw-chips' ); box.innerHTML = '';
			( d.keywords || [] ).forEach( function ( k ) {
				var b = document.createElement( 'button' );
				b.type = 'button'; b.className = 'wrbw-chip'; b.textContent = k;
				b.addEventListener( 'click', function () { addSecondary( k ); b.classList.add( 'added' ); } );
				box.appendChild( b );
			} );
			var has = !! ( d.keywords && d.keywords.length );
			box.hidden = ! has; $( 'wrbw-suggest-help' ).hidden = ! has;
		}, function ( m ) { sug.disabled = false; sug.textContent = orig; alert( m ); } );
	} );

	var go = $( 'wrbw-go' );
	if ( go ) go.addEventListener( 'click', function () {
		var kw = ( $( 'wrbw-keyword' ).value || '' ).trim();
		var about = ( $( 'wrbw-about' ).value || '' ).trim();
		var err = $( 'wrbw-error' ); err.hidden = true;
		if ( ! kw ) { $( 'wrbw-keyword' ).focus(); return; }
		if ( about.length < 10 ) { $( 'wrbw-about' ).focus(); return; }
		$( 'wrbw-form' ).style.opacity = '.5';
		$( 'wrbw-bar' ).hidden = true;
		$( 'wrbw-progress' ).hidden = false;
		post( 'wrbc_writer_generate', {
			keyword: kw, about: about,
			highlights: ( $( 'wrbw-highlights' ).value || '' ),
			secondary: ( $( 'wrbw-secondary' ).value || '' ),
			audience: ( $( 'wrbw-audience' ).value || '' ),
			avoid: ( $( 'wrbw-avoid' ).value || '' ),
			length: $( 'wrbw-length' ).value,
			format: $( 'wrbw-format' ).value,
			pov: $( 'wrbw-pov' ).value,
			experience: $( 'wrbw-experience' ).checked ? '1' : ''
		}, function ( d ) {
			$( 'wrbw-progress' ).hidden = true;
			$( 'wrbw-edit' ).href = d.edit || '#';
			$( 'wrbw-optimize' ).href = d.optimize || '#';
			$( 'wrbw-done-sub' ).textContent = '“' + ( d.title || 'Your post' ) + '” was created as a draft'
				+ ( d.credits != null ? ' · ' + d.credits + ' credits left' : '' ) + '.';
			$( 'wrbw-done' ).hidden = false;
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		}, function ( m ) {
			$( 'wrbw-progress' ).hidden = true;
			$( 'wrbw-form' ).style.opacity = '1';
			$( 'wrbw-bar' ).hidden = false;
			err.textContent = m; err.hidden = false;
		} );
	} );

	var again = $( 'wrbw-another' );
	if ( again ) again.addEventListener( 'click', function () {
		$( 'wrbw-done' ).hidden = true;
		$( 'wrbw-form' ).style.opacity = '1';
		$( 'wrbw-bar' ).hidden = false;
		[ 'wrbw-keyword', 'wrbw-about', 'wrbw-highlights', 'wrbw-secondary', 'wrbw-audience', 'wrbw-avoid' ].forEach( function ( id ) { $( id ).value = ''; } );
		$( 'wrbw-chips' ).hidden = true; $( 'wrbw-suggest-help' ).hidden = true;
		window.scrollTo( { top: 0, behavior: 'smooth' } );
	} );
})();
