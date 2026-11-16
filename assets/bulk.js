( function () {
	var B = window.WRBB, $ = function ( id ) { return document.getElementById( id ); }, timer = null;
	function esc( s ) { var d = document.createElement( 'div' ); d.textContent = s == null ? '' : String( s ); return d.innerHTML; }
	function call( action, extra ) {
		var fd = new FormData();
		fd.append( 'action', action ); fd.append( 'nonce', B.nonce );
		Object.keys( extra || {} ).forEach( function ( k ) {
			if ( Array.isArray( extra[ k ] ) ) extra[ k ].forEach( function ( v ) { fd.append( k + '[]', v ); } );
			else fd.append( k, extra[ k ] );
		} );
		return fetch( B.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
	}

	function render( s ) {
		B.state = s;
		if ( $( 'wrbb-credits' ) && s.credits !== null ) $( 'wrbb-credits' ).textContent = s.credits;
		var pill = s.status === 'running' ? '<span class="wrbb-pill is-running">Running</span>' : s.status === 'paused' ? '<span class="wrbb-pill is-paused">Paused</span>' : '<span class="wrbb-pill">Idle</span>';
		var pct = s.total ? Math.round( 100 * s.done / s.total ) : 0, h = '';
		h += '<h2>Queue ' + pill + '</h2>';
		if ( s.total && ( s.current || s.queued ) ) {
			h += '<p><b>' + s.done + ' of ' + s.total + '</b> posts finished in this batch. About ' + Math.max( 1, Math.round( ( s.queued + ( s.current ? 1 : 0 ) ) * 4 ) ) + ' minutes left.</p>';
			h += '<div class="wrbb-bar"><i style="width:' + pct + '%"></i></div>';
		}
		if ( s.msg ) h += '<p class="' + ( s.status === 'paused' && /credit|key|connect/i.test( s.msg ) ? 'wrbb-err' : '' ) + '">' + esc( s.msg ) + ( /credit/i.test( s.msg ) ? ' <a href="' + esc( s.buy ) + '" target="_blank" rel="noopener">Buy credits</a>, then click Resume.' : '' ) + '</p>';
		if ( s.current ) h += '<div class="wrbb-now"><div class="wrbc-spinner"></div><div><b>' + esc( s.current.title ) + '</b><br><span class="s">' + esc( s.stage || 'Working' ) + '…</span></div></div>';
		if ( s.queue.length ) {
			h += '<p class="s" style="margin:14px 0 4px">Up next (' + s.queued + ')</p>';
			s.queue.slice( 0, 8 ).forEach( function ( q ) { h += '<div class="wrbb-row"><span class="t">' + esc( q.title ) + '</span><button type="button" class="button-link" data-rm="' + q.id + '">Remove</button></div>'; } );
			if ( s.queued > 8 ) h += '<p class="s">and ' + ( s.queued - 8 ) + ' more</p>';
		}
		if ( ! s.current && ! s.queue.length ) h += '<p class="description">Nothing in the queue. Pick posts below, or use “Optimize with WRB” from the Bulk actions menu on your Posts list.</p>';
		h += '<p>';
		if ( s.status === 'running' && s.queued ) h += '<button type="button" class="button" data-ctl="pause">Pause</button> ';
		if ( s.status === 'paused' && s.queued ) h += '<button type="button" class="button button-primary" data-ctl="resume">Resume</button> ';
		if ( s.queued ) h += '<button type="button" class="button-link" data-ctl="clear">Clear queue</button>';
		h += '</p>';
		$( 'wrbb-status' ).innerHTML = h;

		var r = $( 'wrbb-ready' );
		r.hidden = ! s.ready.length;
		if ( s.ready.length ) {
			var rh = '<h2>Ready to review (' + s.ready.length + ')</h2><p class="description">Open a post to see the side-by-side preview, or approve straight from here. Each original is saved so you can restore it in one click.</p>';
			s.ready.forEach( function ( p ) {
				rh += '<div class="wrbb-row" data-id="' + p.id + '"><span class="t">' + esc( p.title ) + '</span><span class="s wrbb-msg"></span>' +
					'<a class="button" href="' + esc( p.review ) + '">Review</a> <button type="button" class="button button-primary" data-apply="' + p.id + '">Approve</button> <button type="button" class="button-link" data-discard="' + p.id + '">Discard</button></div>';
			} );
			rh += '<p><button type="button" class="button button-primary" id="wrbb-apply-all">Approve all ' + s.ready.length + '</button></p>';
			r.innerHTML = rh;
		}

		var f = $( 'wrbb-failed' );
		f.hidden = ! s.failed.length;
		if ( s.failed.length ) {
			var fh = '<h2>Could not finish (' + s.failed.length + ')</h2><p class="description">Credits for these were refunded automatically.</p>';
			s.failed.forEach( function ( p ) { fh += '<div class="wrbb-row"><span class="t">' + esc( p.title ) + '</span><span class="wrbb-err">' + esc( p.error ) + '</span><button type="button" class="button" data-retry="' + p.id + '">Try again</button> <button type="button" class="button-link" data-discard="' + p.id + '">Dismiss</button></div>'; } );
			f.innerHTML = fh;
		}

		// keep the picker statuses in sync
		var busy = {}; s.queue.forEach( function ( q ) { busy[ q.id ] = 'Queued'; } ); s.ready.forEach( function ( q ) { busy[ q.id ] = 'Ready to review'; } ); if ( s.current ) busy[ s.current.id ] = 'Optimizing';
		document.querySelectorAll( '.wrbb-list tbody tr' ).forEach( function ( tr ) {
			var cb = tr.querySelector( 'input' ), id = +cb.value, st = tr.querySelector( '.wrbb-st' );
			if ( busy[ id ] ) { st.textContent = busy[ id ]; cb.checked = false; cb.disabled = true; }
			else if ( cb.disabled ) { cb.disabled = false; if ( /Queued|Optimizing|Ready/.test( st.textContent ) ) st.textContent = '—'; }
		} );
		count();

		clearTimeout( timer );
		if ( s.status === 'running' && ( s.current || s.queued ) ) timer = setTimeout( tick, 8000 );
	}
	function tick() { call( 'wrbc_bulk_tick' ).then( function ( r ) { if ( r.success ) render( r.data ); else timer = setTimeout( tick, 15000 ); } ).catch( function () { timer = setTimeout( tick, 15000 ); } ); }

	// Picker
	function rows() { return Array.prototype.slice.call( document.querySelectorAll( '.wrbb-list tbody tr' ) ); }
	function filter() {
		var q = ( $( 'wrbb-search' ).value || '' ).toLowerCase(), hide = $( 'wrbb-hide' ).checked;
		rows().forEach( function ( tr ) { tr.classList.toggle( 'is-off', ( q && tr.getAttribute( 'data-title' ).indexOf( q ) < 0 ) || ( hide && tr.getAttribute( 'data-opt' ) === '1' ) ); } );
	}
	function picked() { return rows().filter( function ( tr ) { var c = tr.querySelector( 'input' ); return c.checked && ! c.disabled; } ).map( function ( tr ) { return tr.querySelector( 'input' ).value; } ); }
	function count() {
		var n = picked().length, c = B.state.credits, t = n + ' selected · uses ' + n + ' credit' + ( n === 1 ? '' : 's' );
		if ( c !== null && n > c ) t += ' · you have ' + c + '. The queue pauses when credits run out.';
		$( 'wrbb-count' ).textContent = t;
		$( 'wrbb-start' ).disabled = ! n;
	}
	$( 'wrbb-search' ).addEventListener( 'input', filter );
	$( 'wrbb-hide' ).addEventListener( 'change', filter );
	$( 'wrbb-all' ).addEventListener( 'click', function () { rows().forEach( function ( tr ) { var c = tr.querySelector( 'input' ); if ( ! tr.classList.contains( 'is-off' ) && ! c.disabled ) c.checked = true; } ); count(); } );
	$( 'wrbb-none' ).addEventListener( 'click', function () { rows().forEach( function ( tr ) { tr.querySelector( 'input' ).checked = false; } ); count(); } );
	document.querySelector( '.wrbb-list' ).addEventListener( 'change', count );
	$( 'wrbb-start' ).addEventListener( 'click', function () {
		var ids = picked(), b = this;
		if ( ! ids.length ) return;
		b.disabled = true; b.textContent = 'Adding…';
		call( 'wrbc_bulk_add', { ids: ids } ).then( function ( r ) {
			b.textContent = 'Optimize selected posts';
			if ( r.success ) { render( r.data ); window.scrollTo( { top: 0, behavior: 'smooth' } ); }
			else alert( r.data && r.data.message || 'Could not add those posts.' );
		} );
	} );

	// Actions inside the status / ready / failed cards
	document.querySelector( '.wrbc-bulk' ).addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( t.hasAttribute( 'data-ctl' ) ) {
			if ( t.getAttribute( 'data-ctl' ) === 'clear' && ! confirm( 'Remove all posts that have not started yet?' ) ) return;
			call( 'wrbc_bulk_ctl', { do: t.getAttribute( 'data-ctl' ) } ).then( function ( r ) { if ( r.success ) render( r.data ); } );
		}
		if ( t.hasAttribute( 'data-rm' ) ) call( 'wrbc_bulk_ctl', { do: 'remove', id: t.getAttribute( 'data-rm' ) } ).then( function ( r ) { if ( r.success ) render( r.data ); } );
		if ( t.hasAttribute( 'data-retry' ) ) call( 'wrbc_bulk_add', { ids: [ t.getAttribute( 'data-retry' ) ] } ).then( function ( r ) { if ( r.success ) render( r.data ); } );
		if ( t.hasAttribute( 'data-discard' ) ) {
			if ( ! confirm( 'Discard this optimized version? The credit used for it is not refunded. If the result is faulty, send us a screenshot instead (link on this page) and we will add 1 credit back.' ) ) return;
			call( 'wrbc_bulk_discard', { id: t.getAttribute( 'data-discard' ) } ).then( function ( r ) { if ( r.success ) render( r.data ); } );
		}
		if ( t.hasAttribute( 'data-apply' ) ) applyOne( t.getAttribute( 'data-apply' ) ).then( refresh );
		if ( t.id === 'wrbb-apply-all' ) {
			if ( ! confirm( 'Approve and publish all ' + B.state.ready.length + ' optimized posts? Each original is saved so you can restore it.' ) ) return;
			t.disabled = true;
			var ids = B.state.ready.map( function ( p ) { return p.id; } ), i = 0;
			( function next() {
				if ( i >= ids.length ) { refresh(); return; }
				t.textContent = 'Approving ' + ( i + 1 ) + ' of ' + ids.length + '…';
				applyOne( ids[ i++ ] ).then( next );
			} )();
		}
	} );
	function applyOne( id ) {
		var row = document.querySelector( '#wrbb-ready .wrbb-row[data-id="' + id + '"]' ), m = row && row.querySelector( '.wrbb-msg' );
		if ( row ) row.querySelectorAll( 'button' ).forEach( function ( b ) { b.disabled = true; } );
		if ( m ) m.textContent = 'Updating…';
		return call( 'wrbc_bulk_apply', { id: id } ).then( function ( r ) {
			if ( m ) m.innerHTML = r.success ? '✓ Updated · <a href="' + esc( r.data.view ) + '" target="_blank" rel="noopener">View</a>' : '<span class="wrbb-err">' + esc( r.data && r.data.message || 'Could not update.' ) + '</span>';
		} ).catch( function () { if ( m ) m.textContent = 'Could not reach your site. Try again.'; } );
	}
	function refresh() { setTimeout( tick, 1500 ); }

	render( B.state );
	if ( B.state.status === 'running' ) tick();
	filter();
} )();
