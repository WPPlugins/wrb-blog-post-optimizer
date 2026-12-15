/* WRB GBP Post Autopilot — connect, pick location, configure, post now. */
( function () {
	'use strict';
	var G = window.WRBCG || {};
	var $ = function ( id ) { return document.getElementById( id ); };

	function post( action, data ) {
		var body = new URLSearchParams();
		body.set( 'action', action );
		body.set( 'nonce', G.nonce );
		Object.keys( data || {} ).forEach( function ( k ) { body.set( k, data[ k ] == null ? '' : data[ k ] ); } );
		return fetch( G.ajax, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() } )
			.then( function ( r ) { return r.json(); } );
	}
	function esc( s ) { var d = document.createElement( 'div' ); d.textContent = s == null ? '' : String( s ); return d.innerHTML; }
	function reload() { window.location.href = G.page; }

	// Connect
	var connect = $( 'wrbcg-connect' );
	if ( connect ) connect.addEventListener( 'click', function () {
		connect.disabled = true; connect.textContent = 'Opening Google…';
		post( 'wrbc_gbp_connect', {} ).then( function ( res ) {
			if ( res && res.success && res.data.url ) { window.location.href = res.data.url; }
			else { connect.disabled = false; connect.textContent = 'Connect Google Business Profile'; alert( ( res && res.data && res.data.message ) || 'Could not start the connection.' ); }
		} ).catch( function () { connect.disabled = false; connect.textContent = 'Connect Google Business Profile'; } );
	} );

	// Change location (reveal picker)
	var change = $( 'wrbcg-change-loc' );
	if ( change ) change.addEventListener( 'click', function () { var w = $( 'wrbcg-loc-wrap' ); if ( w ) w.hidden = false; } );

	// Load locations
	var loadBtn = $( 'wrbcg-load-loc' );
	if ( loadBtn ) loadBtn.addEventListener( 'click', function () {
		loadBtn.disabled = true; loadBtn.textContent = 'Loading…';
		post( 'wrbc_gbp_locations', {} ).then( function ( res ) {
			loadBtn.disabled = false; loadBtn.textContent = 'Reload locations';
			var wrap = $( 'wrbcg-loc-list' );
			if ( ! res || ! res.success ) { wrap.innerHTML = '<p class="notice notice-error inline">' + esc( ( res && res.data && res.data.message ) || 'Could not load locations.' ) + '</p>'; return; }
			var locs = res.data.locations || [];
			if ( ! locs.length ) { wrap.innerHTML = '<p>No Business Profile locations were found on this Google account.</p>'; return; }
			wrap.innerHTML = locs.map( function ( l ) {
				return '<label class="wrbcg-loc"><input type="radio" name="wrbcg-loc" value="' + esc( l.id ) + '" data-title="' + esc( l.title ) + '"> <strong>' + esc( l.title ) + '</strong>' + ( l.addr ? ' <span class="description">' + esc( l.addr ) + '</span>' : '' ) + '</label>';
			} ).join( '' ) + '<p><button type="button" class="button button-primary" id="wrbcg-pick">Use this location</button></p>';
			$( 'wrbcg-pick' ).addEventListener( 'click', function () {
				var sel = document.querySelector( 'input[name=wrbcg-loc]:checked' );
				if ( ! sel ) { alert( 'Pick a location first.' ); return; }
				this.disabled = true; this.textContent = 'Saving…';
				post( 'wrbc_gbp_save', { location: sel.value, location_title: sel.getAttribute( 'data-title' ) } ).then( function ( res ) {
					if ( res && res.success ) reload(); else { alert( ( res && res.data && res.data.message ) || 'Could not save.' ); }
				} );
			} );
		} ).catch( function () { loadBtn.disabled = false; loadBtn.textContent = 'Load my locations'; } );
	} );

	// Save settings
	var save = $( 'wrbcg-save' );
	if ( save ) save.addEventListener( 'click', function () {
		var st = $( 'wrbcg-savestatus' );
		save.disabled = true; st.textContent = 'Saving…';
		post( 'wrbc_gbp_save', {
			cadence: $( 'wrbcg-cadence' ).value,
			use_recent: $( 'wrbcg-recent' ).checked ? '1' : '0',
			use_products: $( 'wrbcg-products' ).checked ? '1' : '0',
			use_evergreen: $( 'wrbcg-evergreen' ).checked ? '1' : '0',
			enabled: $( 'wrbcg-enabled' ).checked ? '1' : '0'
		} ).then( function ( res ) {
			save.disabled = false;
			if ( res && res.success ) { st.textContent = '✓ Saved'; setTimeout( reload, 600 ); }
			else { st.textContent = ( res && res.data && res.data.message ) || 'Could not save.'; }
		} ).catch( function () { save.disabled = false; st.textContent = 'Network error.'; } );
	} );

	// Post one now
	var run = $( 'wrbcg-run' );
	if ( run ) run.addEventListener( 'click', function () {
		var st = $( 'wrbcg-savestatus' );
		run.disabled = true; st.textContent = 'Posting…';
		post( 'wrbc_gbp_run', {} ).then( function ( res ) {
			run.disabled = false;
			if ( res && res.success ) { st.textContent = '✓ Posted to your Business Profile'; setTimeout( reload, 900 ); }
			else { st.textContent = ( res && res.data && res.data.message ) || 'Could not post.'; }
		} ).catch( function () { run.disabled = false; st.textContent = 'Network error.'; } );
	} );

	// Disconnect
	var dis = $( 'wrbcg-disconnect' );
	if ( dis ) dis.addEventListener( 'click', function () {
		if ( ! window.confirm( 'Disconnect this Business Profile? Autopilot will stop and the connection will be removed.' ) ) return;
		post( 'wrbc_gbp_disconnect', {} ).then( function ( res ) { if ( res && res.success ) reload(); } );
	} );
} )();
