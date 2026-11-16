/* Category Optimizer screen: run one or many categories, review side by side, approve or discard. */
( function () {
	var C = window.WRBCC;
	if ( ! C ) return;
	var list = document.getElementById( 'wrbcp-list' ), go = document.getElementById( 'wrbcp-go' ), status = document.getElementById( 'wrbcp-status' );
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
	function below( r ) {
		var h = '';
		if ( r.top_picks && r.top_picks.length ) h += '<h2>Top picks</h2><ul>' + r.top_picks.map( function ( p ) { return '<li><b>' + esc( p.best_for ) + ':</b> ' + esc( p.name ) + '. ' + esc( p.reason ) + '</li>'; } ).join( '' ) + '</ul>';
		h += r.guide_html || '';
		if ( r.faqs && r.faqs.length ) h += '<h2>Frequently asked questions</h2>' + r.faqs.map( function ( f ) { return '<details><summary>' + esc( f.q ) + '</summary><p>' + esc( f.a ) + '</p></details>'; } ).join( '' );
		return h;
	}
	function paint( it ) {
		var el = document.getElementById( 'wrbcp-' + it.id );
		var head = '<div class="wrbcp-top"><h2>' + esc( it.title ) + ' <small>(' + esc( it.count ) + ' products)</small></h2><span class="wrbcp-state">' + esc( it.state || ( it.pending ? 'Ready to review' : ( it.optimized ? 'Optimized' : 'Not optimized yet' ) ) ) + '</span>'
			+ ' <a href="' + esc( it.view ) + '" target="_blank" rel="noopener">View</a> · <a href="' + esc( it.edit ) + '">Edit</a>'
			+ ( it.optimized && ! it.pending ? ' · <button type="button" class="button-link wrbcp-restore">Restore the original</button>' : '' ) + '</div>';
		if ( it.error ) { el.innerHTML = head + '<p class="notice notice-error inline">' + esc( it.error ) + '</p>'; return; }
		if ( ! it.pending ) { el.innerHTML = head; bind( el, it ); return; }
		var r = it.pending;
		var missing = r.missing && r.missing.length ? '<div class="wrbcp-missing"><strong>To make this category even stronger, add:</strong><ul>' + r.missing.map( function ( m ) { return '<li>' + esc( m ) + '</li>'; } ).join( '' ) + '</ul></div>' : '';
		el.innerHTML = head
			+ '<div class="wrbcp-cols">'
			+ '<div class="wrbcp-col"><p class="wrbc-kicker">Original</p><h3>Category description</h3><div class="wrbcp-box">' + ( it.original.description || '<em>No description</em>' ) + '</div><div class="wrbcp-box"><em>Nothing below the product grid</em></div></div>'
			+ '<div class="wrbcp-col is-new"><p class="wrbc-kicker">Optimized</p><h3>Intro above the product grid</h3><div class="wrbcp-box">' + ( r.intro_html || '' ) + '</div>'
			+ '<h3>Below the product grid</h3><div class="wrbcp-box">' + below( r ) + '</div>'
			+ '<div class="wrbcp-box wrbcp-seo"><p><b>Suggested heading:</b> ' + esc( r.h1 ) + '</p><p><b>SEO title:</b> ' + esc( r.meta_title ) + '</p><p><b>Meta description:</b> ' + esc( r.meta_description ) + '</p><p><b>Focus keyword:</b> ' + esc( r.focus_keyword ) + '</p><p><b>Structured data:</b> FAQPage and ItemList of the products on the page</p></div>' + missing + '</div>'
			+ '</div>'
			+ '<div class="wrbcp-apply"><label><input type="checkbox" data-k="use_intro" checked> Intro (category description)</label> <label><input type="checkbox" data-k="use_guide" checked> Top picks, buying guide and FAQs</label> <label><input type="checkbox" data-k="use_seo" checked> SEO title and description</label>'
			+ '<p><button type="button" class="button button-primary wrbcp-approve">Approve and update category</button> <button type="button" class="button wrbcp-discard">Discard</button></p></div>';
		bind( el, it );
	}
	function bind( el, it ) {
		var a = el.querySelector( '.wrbcp-approve' ), d = el.querySelector( '.wrbcp-discard' ), rs = el.querySelector( '.wrbcp-restore' );
		if ( a ) a.onclick = function () {
			var data = { term: it.id };
			el.querySelectorAll( '.wrbcp-apply input' ).forEach( function ( c ) { if ( c.checked ) data[ c.getAttribute( 'data-k' ) ] = 1; } );
			a.disabled = true; a.textContent = 'Updating…';
			post( 'wrbc_category_apply', data ).then( function ( res ) {
				if ( ! res.success ) { a.disabled = false; a.textContent = 'Approve and update category'; alert( res.data && res.data.message || 'Could not update.' ); return; }
				it.pending = null; it.optimized = 1; it.state = 'Updated'; paint( it );
			} );
		};
		if ( d ) d.onclick = function () { post( 'wrbc_category_discard', { term: it.id } ).then( function () { it.pending = null; it.state = 'Discarded'; paint( it ); } ); };
		if ( rs ) rs.onclick = function () {
			if ( ! confirm( 'Restore the original category description and SEO fields, and remove the added content?' ) ) return;
			post( 'wrbc_category_restore', { term: it.id } ).then( function ( res ) { if ( res.success ) { it.optimized = 0; it.state = 'Original restored'; paint( it ); } else alert( res.data.message ); } );
		};
	}
	C.items.forEach( function ( it ) { var el = document.createElement( 'div' ); el.className = 'wrbc-card wrbcp-item'; el.id = 'wrbcp-' + it.id; list.appendChild( el ); paint( it ); } );
	function run( i, todo ) {
		if ( i >= todo.length ) { go.disabled = false; status.textContent = 'Done. Review each category below.'; return; }
		var it = todo[ i ];
		it.state = 'Optimizing… (about a minute)'; it.error = null; paint( it );
		status.textContent = 'Working on ' + ( i + 1 ) + ' of ' + todo.length + '…';
		post( 'wrbc_category', { term: it.id } ).then( function ( res ) {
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
		go.disabled = true; run( 0, todo );
	};
} )();
