/* WRB Quotable Stats — find real sourced stats, approve and insert one by one. */
( function () {
	'use strict';
	var Q = window.WRBCQ || {};
	var $ = function ( id ) { return document.getElementById( id ); };

	function post( action, data ) {
		var body = new URLSearchParams();
		body.set( 'action', action );
		body.set( 'nonce', Q.nonce );
		body.set( 'post', Q.post );
		Object.keys( data || {} ).forEach( function ( k ) { body.set( k, data[ k ] == null ? '' : data[ k ] ); } );
		return fetch( Q.ajax, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() } )
			.then( function ( r ) { return r.json(); } );
	}

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : String( s );
		return d.innerHTML;
	}

	var timer = null, started = 0;
	function tick() {
		var sec = Math.floor( ( Date.now() - started ) / 1000 );
		var el = $( 'wrbcq-elapsed' );
		if ( el ) el.textContent = Math.floor( sec / 60 ) + ':' + ( '0' + ( sec % 60 ) ).slice( -2 );
	}

	function showError( msg ) {
		var e = $( 'wrbc-error' );
		if ( e ) { e.textContent = msg; e.hidden = false; }
	}

	function card( stat ) {
		var wrap = document.createElement( 'div' );
		wrap.className = 'wrbc-card wrbcq-card';
		var src = stat.source ? esc( stat.source ) + ( stat.year ? ', ' + esc( stat.year ) : '' ) : '';
		var link = stat.url
			? '<a href="' + esc( stat.url ) + '" target="_blank" rel="noopener nofollow">' + ( src || esc( stat.url ) ) + '</a>'
			: ( src || '' );
		wrap.innerHTML =
			'<div class="wrbcq-figure"><span class="wrbcq-value">' + esc( stat.value ) + '</span>' +
			'<span class="wrbcq-claim">' + esc( stat.text ) + '</span></div>' +
			( stat.sentence ? '<p class="wrbcq-spot">Goes after: &ldquo;' + esc( stat.sentence ) + '&rdquo;</p>' : '' ) +
			'<p class="wrbcq-source">' + ( link ? 'Source: ' + link + ' <span class="wrbcq-verify">— open it and confirm before you publish</span>' : '<em>No source link returned — skip this one.</em>' ) + '</p>' +
			'<div class="wrbcq-actions"><button type="button" class="button button-primary wrbcq-insert"' + ( stat.url ? '' : ' disabled' ) + '>Insert into post</button>' +
			'<button type="button" class="button-link wrbcq-skip">Skip</button>' +
			'<span class="wrbcq-status" hidden></span></div>';

		var ins = wrap.querySelector( '.wrbcq-insert' );
		var skip = wrap.querySelector( '.wrbcq-skip' );
		var status = wrap.querySelector( '.wrbcq-status' );

		ins.addEventListener( 'click', function () {
			ins.disabled = true; status.hidden = false; status.textContent = 'Inserting…';
			post( 'wrbc_quotable_insert', {
				value: stat.value, text: stat.text, source: stat.source || '', url: stat.url || '', sentence: stat.sentence || ''
			} ).then( function ( res ) {
				if ( res && res.success ) {
					wrap.classList.add( 'is-done' );
					status.textContent = '✓ Added to the post';
					ins.textContent = 'Added';
					if ( skip ) skip.remove();
				} else {
					ins.disabled = false; status.textContent = ( res && res.data && res.data.message ) || 'Could not insert.';
				}
			} ).catch( function () { ins.disabled = false; status.textContent = 'Network error.'; } );
		} );
		if ( skip ) skip.addEventListener( 'click', function () { wrap.remove(); } );
		return wrap;
	}

	function go() {
		var btn = $( 'wrbcq-go' );
		if ( btn ) btn.disabled = true;
		$( 'wrbcq-start' ).hidden = true;
		$( 'wrbc-error' ).hidden = true;
		$( 'wrbcq-none' ).hidden = true;
		$( 'wrbcq-progress' ).hidden = false;
		started = Date.now(); timer = setInterval( tick, 1000 ); tick();

		post( 'wrbc_quotable', {} ).then( function ( res ) {
			clearInterval( timer );
			$( 'wrbcq-progress' ).hidden = true;
			if ( ! res || ! res.success ) {
				showError( ( res && res.data && res.data.message ) || 'Something went wrong.' );
				$( 'wrbcq-start' ).hidden = false; if ( btn ) btn.disabled = false;
				return;
			}
			if ( typeof res.data.credits === 'number' ) {
				var cc = $( 'wrbc-credit-count' ); if ( cc ) cc.textContent = res.data.credits;
			}
			if ( typeof res.data.slots === 'number' ) {
				var sl = $( 'wrbcq-slots' ); if ( sl ) sl.textContent = res.data.slots;
			}
			var stats = res.data.stats || [];
			if ( ! stats.length ) { $( 'wrbcq-none' ).hidden = false; return; }
			var grid = $( 'wrbcq-grid' );
			grid.innerHTML = '';
			stats.forEach( function ( s ) { grid.appendChild( card( s ) ); } );
			$( 'wrbcq-out' ).hidden = false;
		} ).catch( function () {
			clearInterval( timer );
			$( 'wrbcq-progress' ).hidden = true;
			showError( 'Could not reach the server. Try again.' );
			$( 'wrbcq-start' ).hidden = false; if ( btn ) btn.disabled = false;
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var btn = $( 'wrbcq-go' );
		if ( btn ) btn.addEventListener( 'click', go );
	} );
} )();
