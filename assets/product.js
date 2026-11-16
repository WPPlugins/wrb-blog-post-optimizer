/* Product Optimizer screen: run one or many products, review each side by side, approve or discard. */
( function () {
	var C = window.WRBCP;
	if ( ! C ) return;
	var list = document.getElementById( 'wrbcp-list' );
	var go = document.getElementById( 'wrbcp-go' );
	var status = document.getElementById( 'wrbcp-status' );

	function esc( s ) { var d = document.createElement( 'div' ); d.textContent = s == null ? '' : String( s ); return d.innerHTML; }
	function post( action, data ) {
		var fd = new FormData();
		fd.append( 'action', action ); fd.append( 'nonce', C.nonce );
		Object.keys( data ).forEach( function ( k ) { fd.append( k, data[ k ] ); } );
		return fetch( C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
	}
	function counts( d ) {
		if ( d.credits != null ) document.getElementById( 'wrbcp-credits' ).textContent = d.credits;
		if ( d.slots != null ) document.getElementById( 'wrbcp-slots' ).textContent = d.slots;
	}
	function newShort( r ) {
		var h = r.summary ? '<p>' + esc( r.summary ) + '</p>' : '';
		if ( r.bullets && r.bullets.length ) h += '<ul>' + r.bullets.map( function ( b ) { return '<li>' + esc( b ) + '</li>'; } ).join( '' ) + '</ul>';
		return h;
	}
	function newLong( r ) {
		var h = r.description_html || '';
		if ( r.specs && r.specs.length ) h += '<h2>Specifications</h2><table class="wrbcp-specs">' + r.specs.map( function ( s ) { return '<tr><th>' + esc( s.label ) + '</th><td>' + esc( s.value ) + '</td></tr>'; } ).join( '' ) + '</table>';
		if ( r.comparison_html ) h += '<h2>How it compares</h2>' + r.comparison_html;
		if ( r.faqs && r.faqs.length ) h += '<h2>Frequently asked questions</h2>' + r.faqs.map( function ( f ) { return '<details><summary>' + esc( f.q ) + '</summary><p>' + esc( f.a ) + '</p></details>'; } ).join( '' );
		return h;
	}
	function card( it ) {
		var el = document.createElement( 'div' );
		el.className = 'wrbc-card wrbcp-item';
		el.id = 'wrbcp-' + it.id;
		list.appendChild( el );
		paint( it );
	}
	function paint( it ) {
		var el = document.getElementById( 'wrbcp-' + it.id );
		var head = '<div class="wrbcp-top"><h2>' + esc( it.title ) + '</h2><span class="wrbcp-state">' + esc( it.state || ( it.pending ? 'Ready to review' : ( it.optimized ? 'Optimized' : 'Not optimized yet' ) ) ) + '</span>'
			+ ' <a href="' + esc( it.view ) + '" target="_blank" rel="noopener">View</a> · <a href="' + esc( it.edit ) + '">Edit</a>'
			+ ( it.optimized && ! it.pending ? ' · <button type="button" class="button-link wrbcp-restore">Restore the original</button>' : '' ) + '</div>';
		if ( it.error ) { el.innerHTML = head + '<p class="notice notice-error inline">' + esc( it.error ) + '</p>'; return; }
		if ( ! it.pending ) { el.innerHTML = head; bind( el, it ); return; }
		var r = it.pending, o = it.original;
		var missing = r.missing && r.missing.length ? '<div class="wrbcp-missing"><strong>To make this page even stronger, add:</strong><ul>' + r.missing.map( function ( m ) { return '<li>' + esc( m ) + '</li>'; } ).join( '' ) + '</ul></div>' : '';
		var schema = r.schema ? Object.keys( r.schema ).map( function ( k ) { return '<li><b>' + esc( k ) + ':</b> ' + esc( r.schema[ k ] ) + '</li>'; } ).join( '' ) : '';
		el.innerHTML = head
			+ '<div class="wrbcp-cols">'
			+ '<div class="wrbcp-col"><p class="wrbc-kicker">Original</p><h3>' + esc( o.title ) + '</h3><div class="wrbcp-box">' + ( o.short || '<em>No short description</em>' ) + '</div><div class="wrbcp-box">' + ( o.description || '<em>No description</em>' ) + '</div></div>'
			+ '<div class="wrbcp-col is-new"><p class="wrbc-kicker">Optimized</p><h3>' + esc( r.title ) + '</h3><div class="wrbcp-box">' + newShort( r ) + '</div><div class="wrbcp-box">' + newLong( r ) + '</div>'
			+ '<div class="wrbcp-box wrbcp-seo"><p><b>SEO title:</b> ' + esc( r.meta_title ) + '</p><p><b>Meta description:</b> ' + esc( r.meta_description ) + '</p><p><b>Focus keyword:</b> ' + esc( r.focus_keyword ) + '</p>'
			+ ( r.image_alts && r.image_alts.length ? '<p><b>Image alt text:</b></p><ul>' + r.image_alts.map( function ( a ) { return '<li>' + esc( a.alt ) + '</li>'; } ).join( '' ) + '</ul>' : '' )
			+ ( schema ? '<p><b>Added to product structured data:</b></p><ul>' + schema + '</ul>' : '' ) + '</div>' + missing + '</div>'
			+ '</div>'
			+ '<div class="wrbcp-apply"><label><input type="checkbox" data-k="use_title" checked> Product name</label> <label><input type="checkbox" data-k="use_short" checked> Short description</label> <label><input type="checkbox" data-k="use_desc" checked> Description, specs, comparison and FAQs</label> <label><input type="checkbox" data-k="use_seo" checked> SEO title and description</label> <label><input type="checkbox" data-k="use_alts" checked> Image alt text</label> <label><input type="checkbox" data-k="use_schema" checked> Structured data</label>'
			+ '<p><button type="button" class="button button-primary wrbcp-approve">Approve and update product</button> <button type="button" class="button wrbcp-discard">Discard</button></p></div>';
		bind( el, it );
	}
	function bind( el, it ) {
		var a = el.querySelector( '.wrbcp-approve' ), d = el.querySelector( '.wrbcp-discard' ), rs = el.querySelector( '.wrbcp-restore' );
		if ( a ) a.onclick = function () {
			var data = { product: it.id };
			el.querySelectorAll( '.wrbcp-apply input' ).forEach( function ( c ) { if ( c.checked ) data[ c.getAttribute( 'data-k' ) ] = 1; } );
			a.disabled = true; a.textContent = 'Updating…';
			post( 'wrbc_product_apply', data ).then( function ( res ) {
				if ( ! res.success ) { a.disabled = false; a.textContent = 'Approve and update product'; alert( res.data && res.data.message || 'Could not update.' ); return; }
				it.pending = null; it.optimized = 1; it.state = 'Updated'; paint( it );
			} );
		};
		if ( d ) d.onclick = function () { post( 'wrbc_product_discard', { product: it.id } ).then( function () { it.pending = null; it.state = 'Discarded'; paint( it ); } ); };
		if ( rs ) rs.onclick = function () {
			if ( ! confirm( 'Restore the original product name, descriptions, SEO fields and alt text?' ) ) return;
			post( 'wrbc_product_restore', { product: it.id } ).then( function ( res ) { if ( res.success ) { it.optimized = 0; it.state = 'Original restored'; paint( it ); } else alert( res.data.message ); } );
		};
	}
	C.items.forEach( card );

	function run( i, todo ) {
		if ( i >= todo.length ) { go.disabled = false; status.textContent = 'Done. Review each product below.'; return; }
		var it = todo[ i ];
		it.state = 'Optimizing… (about a minute)'; it.error = null; paint( it );
		status.textContent = 'Working on ' + ( i + 1 ) + ' of ' + todo.length + '…';
		post( 'wrbc_product', { product: it.id } ).then( function ( res ) {
			if ( res.success ) { it.pending = res.data.result; it.state = 'Ready to review'; counts( res.data ); }
			else { it.error = res.data && res.data.message || 'Something went wrong.'; it.state = 'Not optimized'; }
			paint( it );
			if ( ! res.success && /credit/i.test( it.error ) ) { go.disabled = false; status.innerHTML = 'Out of credits. <a href="' + esc( C.buy ) + '" target="_blank" rel="noopener">Buy more</a> to continue.'; return; }
			run( i + 1, todo );
		} ).catch( function () { it.error = 'Connection problem. Try again.'; paint( it ); run( i + 1, todo ); } );
	}
	if ( go ) go.onclick = function () {
		var todo = C.items.filter( function ( it ) { return ! it.pending; } );
		if ( ! todo.length ) { status.textContent = 'Everything here is already waiting for your review.'; return; }
		go.disabled = true;
		run( 0, todo );
	};
} )();
