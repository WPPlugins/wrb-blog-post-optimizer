/* WRB Review Reply Autopilot — settings, check now, approve/skip queued replies. */
( function () {
	'use strict';
	var R = window.WRBCR2 || {};
	var $ = function ( id ) { return document.getElementById( id ); };

	function post( action, data ) {
		var body = new URLSearchParams();
		body.set( 'action', action );
		body.set( 'nonce', R.nonce );
		Object.keys( data || {} ).forEach( function ( k ) { body.set( k, data[ k ] == null ? '' : data[ k ] ); } );
		return fetch( R.ajax, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() } )
			.then( function ( r ) { return r.json(); } );
	}
	function reload() { window.location.href = R.page; }
	function mode() { var m = document.querySelector( 'input[name=wrbcr2-mode]:checked' ); return m ? m.value : 'auto_positive'; }

	var save = $( 'wrbcr2-save' );
	if ( save ) save.addEventListener( 'click', function () {
		var st = $( 'wrbcr2-savestatus' );
		save.disabled = true; st.textContent = 'Saving…';
		post( 'wrbc_reviews_save', { mode: mode(), cadence: $( 'wrbcr2-cadence' ).value, enabled: $( 'wrbcr2-enabled' ).checked ? '1' : '0' } ).then( function ( res ) {
			save.disabled = false;
			if ( res && res.success ) { st.textContent = '✓ Saved'; setTimeout( reload, 600 ); }
			else { st.textContent = ( res && res.data && res.data.message ) || 'Could not save.'; }
		} ).catch( function () { save.disabled = false; st.textContent = 'Network error.'; } );
	} );

	var run = $( 'wrbcr2-run' );
	if ( run ) run.addEventListener( 'click', function () {
		var st = $( 'wrbcr2-savestatus' );
		run.disabled = true; st.textContent = 'Checking Google for new reviews…';
		post( 'wrbc_reviews_run', {} ).then( function ( res ) {
			run.disabled = false;
			if ( res && res.success ) { st.textContent = '✓ Checked'; setTimeout( reload, 800 ); }
			else { st.textContent = ( res && res.data && res.data.message ) || 'Could not check.'; }
		} ).catch( function () { run.disabled = false; st.textContent = 'Network error.'; } );
	} );

	document.querySelectorAll( '.wrbcr2-item' ).forEach( function ( item ) {
		var id = item.getAttribute( 'data-id' );
		var st = item.querySelector( '.wrbcr2-st' );
		var approve = item.querySelector( '.wrbcr2-approve' );
		var skip = item.querySelector( '.wrbcr2-skip' );
		approve.addEventListener( 'click', function () {
			var text = item.querySelector( '.wrbcr2-reply' ).value.trim();
			if ( ! text ) { st.textContent = 'Write a reply first.'; return; }
			approve.disabled = true; st.textContent = 'Posting…';
			post( 'wrbc_reviews_approve', { id: id, text: text } ).then( function ( res ) {
				if ( res && res.success ) { item.classList.add( 'is-done' ); st.textContent = '✓ Posted'; approve.textContent = 'Posted'; if ( skip ) skip.remove(); }
				else { approve.disabled = false; st.textContent = ( res && res.data && res.data.message ) || 'Could not post.'; }
			} ).catch( function () { approve.disabled = false; st.textContent = 'Network error.'; } );
		} );
		if ( skip ) skip.addEventListener( 'click', function () {
			post( 'wrbc_reviews_skip', { id: id } ).then( function ( res ) { if ( res && res.success ) item.remove(); } );
		} );
	} );
} )();
