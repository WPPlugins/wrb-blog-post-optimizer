/* WRB FAQ Builder — draft FAQs for a page, review/edit, then insert one section.
   Add-on: pull the real questions this page shows up for from Google Search Console
   and have WRB answer them from the page.
   Add-on: find real, verified sources to back up factual answers (citations). */
( function () {
	'use strict';
	var F = window.WRBCF || {};
	var $ = function ( id ) { return document.getElementById( id ); };

	function post( action, data ) {
		var body = new URLSearchParams();
		body.set( 'action', action );
		body.set( 'nonce', F.nonce );
		if ( F.kind === 'term' ) { body.set( 'term', F.term ); body.set( 'tax', F.tax ); }
		else { body.set( 'post', F.post ); }
		Object.keys( data || {} ).forEach( function ( k ) { body.set( k, data[ k ] == null ? '' : data[ k ] ); } );
		return fetch( F.ajax, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() } )
			.then( function ( r ) { return r.json(); } );
	}

	function esc( s ) { var d = document.createElement( 'div' ); d.textContent = s == null ? '' : String( s ); return d.innerHTML; }

	var timer = null, started = 0;
	function tick() {
		var sec = Math.floor( ( Date.now() - started ) / 1000 );
		var el = $( 'wrbcf-elapsed' );
		if ( el ) el.textContent = Math.floor( sec / 60 ) + ':' + ( '0' + ( sec % 60 ) ).slice( -2 );
	}
	function showError( msg ) { var e = $( 'wrbc-error' ); if ( e ) { e.textContent = msg; e.hidden = false; } }

	/* ---- reference helpers (internal links + external sources) ---- */
	function getRefs( wrap ) {
		if ( ! wrap.dataset.refs ) return [];
		try { var v = JSON.parse( wrap.dataset.refs ); return Array.isArray( v ) ? v : []; } catch ( e ) { return []; }
	}
	function drawRefs( wrap ) {
		var box = wrap.querySelector( '.wrbcf-src' );
		if ( ! box ) return;
		var refs = getRefs( wrap );
		if ( ! refs.length ) { box.hidden = true; box.innerHTML = ''; return; }
		box.innerHTML = refs.map( function ( c, i ) {
			var label = esc( c.source || '' ) + ( c.year ? ' (' + esc( c.year ) + ')' : '' );
			if ( ! label ) label = esc( c.url );
			var tag = c.internal ? 'On this site' : 'Source';
			return '<span class="wrbcf-ref">' +
				'<span class="wrbcf-src-tag' + ( c.internal ? ' is-internal' : '' ) + '">' + tag + '</span> ' +
				'<a href="' + esc( c.url ) + '" target="_blank" rel="noopener">' + label + '</a> ' +
				'<button type="button" class="button-link wrbcf-src-x" data-i="' + i + '">remove</button></span>';
		} ).join( '' );
		box.hidden = false;
		box.querySelectorAll( '.wrbcf-src-x' ).forEach( function ( x ) {
			x.addEventListener( 'click', function () {
				var refs2 = getRefs( wrap );
				refs2.splice( parseInt( x.getAttribute( 'data-i' ), 10 ), 1 );
				setRefs( wrap, refs2, true );
			} );
		} );
	}
	// Merge refs into the item (dedupe by url). Pass replace=true to set exactly.
	function setRefs( wrap, refs, replace ) {
		var list = replace ? [] : getRefs( wrap );
		( refs || [] ).forEach( function ( c ) {
			if ( ! c || ! c.url ) return;
			if ( list.some( function ( r ) { return r.url === c.url; } ) ) return;
			list.push( { source: c.source || '', url: c.url, year: c.year || '', internal: !! c.internal } );
		} );
		if ( list.length ) wrap.dataset.refs = JSON.stringify( list );
		else delete wrap.dataset.refs;
		drawRefs( wrap );
	}
	// Legacy single-cite shim (saved FAQs from before the refs array).
	function setCite( wrap, cite ) {
		if ( ! cite || ! cite.url ) return;
		setRefs( wrap, [ { source: cite.source || '', url: cite.url, year: cite.year || '', internal: !! cite.internal } ] );
	}

	function row( f, idx ) {
		var grounded = !! f.grounded && f.a;
		var wrap = document.createElement( 'div' );
		wrap.className = 'wrbc-card wrbcf-item' + ( grounded ? '' : ' is-blank' );
		wrap.dataset.idx = idx;
		wrap.innerHTML =
			'<label class="wrbcf-use"><input type="checkbox" class="wrbcf-chk" checked> Include this question</label>' +
			'<label class="wrbcf-lbl">Question</label>' +
			'<input type="text" class="wrbcf-q widefat" value="' + esc( f.q ) + '">' +
			'<label class="wrbcf-lbl">Answer' + ( grounded ? '' : ' <span class="wrbcf-need">— the page didn’t answer this; add your own answer or leave it unchecked</span>' ) + '</label>' +
			'<textarea class="wrbcf-a widefat" rows="3" placeholder="' + ( grounded ? '' : 'Type the real answer here' ) + '">' + esc( f.a || '' ) + '</textarea>' +
			'<div class="wrbcf-src" hidden></div>';
		if ( f.refs && f.refs.length ) setRefs( wrap, f.refs, true );
		else if ( f.cite && f.cite.url ) setCite( wrap, f.cite );
		return wrap;
	}

	function collect() {
		var items = [];
		document.querySelectorAll( '.wrbcf-item' ).forEach( function ( el ) {
			if ( ! el.querySelector( '.wrbcf-chk' ).checked ) return;
			var q = el.querySelector( '.wrbcf-q' ).value.trim();
			var a = el.querySelector( '.wrbcf-a' ).value.trim();
			if ( ! q || ! a ) return;
			var it = { q: q, a: a };
			var refs = getRefs( el );
			if ( refs.length ) it.refs = refs;
			items.push( it );
		} );
		return items;
	}

	function render( faqs ) {
		var list = $( 'wrbcf-list' );
		list.innerHTML = '';
		faqs.forEach( function ( f, i ) { list.appendChild( row( f, i ) ); } );
		$( 'wrbcf-out' ).hidden = false;
	}

	// Run a build. Pass an array of seed questions (from Search Console) to answer those first.
	function go( seed ) {
		var btn = $( 'wrbcf-go' );
		if ( btn ) btn.disabled = true;
		var gbuild = $( 'wrbcf-gsc-build' ); if ( gbuild ) gbuild.disabled = true;
		if ( $( 'wrbcf-start' ) ) $( 'wrbcf-start' ).hidden = true;
		$( 'wrbc-error' ).hidden = true;
		$( 'wrbcf-none' ).hidden = true;
		$( 'wrbcf-out' ).hidden = true;
		$( 'wrbcf-progress' ).hidden = false;
		started = Date.now(); timer = setInterval( tick, 1000 ); tick();

		var payload = {};
		if ( seed && seed.length ) payload.questions = JSON.stringify( seed );

		post( 'wrbc_faqs', payload ).then( function ( res ) {
			clearInterval( timer );
			$( 'wrbcf-progress' ).hidden = true;
			if ( btn ) btn.disabled = false;
			if ( gbuild ) gbuild.disabled = false;
			if ( $( 'wrbcf-start' ) ) $( 'wrbcf-start' ).hidden = false;
			if ( ! res || ! res.success ) {
				showError( ( res && res.data && res.data.message ) || 'Something went wrong.' );
				return;
			}
			if ( typeof res.data.credits === 'number' ) { var cc = $( 'wrbc-credit-count' ); if ( cc ) cc.textContent = res.data.credits; }
			var faqs = res.data.faqs || [];
			if ( res.data.none || ! faqs.length ) { $( 'wrbcf-none' ).hidden = false; return; }
			render( faqs );
			if ( btn ) btn.textContent = 'Build FAQs again';
			// Auto-find sources if the option is on.
			var sc = $( 'wrbcf-sources' );
			if ( sc && sc.checked ) findSources( true );
		} ).catch( function () {
			clearInterval( timer );
			$( 'wrbcf-progress' ).hidden = true;
			showError( 'Could not reach the server. Try again.' );
			if ( btn ) btn.disabled = false;
			if ( gbuild ) gbuild.disabled = false;
			if ( $( 'wrbcf-start' ) ) $( 'wrbcf-start' ).hidden = false;
		} );
	}

	/* ---- find verified sources for the drafted answers ---- */
	function srcStatus( msg ) { var s = $( 'wrbcf-srcstatus' ); if ( s ) s.textContent = msg || ''; }

	function findSources( auto ) {
		var items = [];
		document.querySelectorAll( '.wrbcf-item' ).forEach( function ( el ) {
			if ( ! el.querySelector( '.wrbcf-chk' ).checked ) return;
			var q = el.querySelector( '.wrbcf-q' ).value.trim();
			var a = el.querySelector( '.wrbcf-a' ).value.trim();
			if ( q && a ) items.push( { id: parseInt( el.dataset.idx, 10 ) || 0, q: q, a: a } );
		} );
		if ( ! items.length ) { if ( ! auto ) srcStatus( 'Add an answer to at least one question first.' ); return; }

		var btn = $( 'wrbcf-findsrc' );
		if ( btn ) { btn.disabled = true; btn.textContent = 'Finding sources…'; }
		srcStatus( 'Searching for real sources and relevant pages on your own site to back these up… about a minute. Only verified links are added.' );

		post( 'wrbc_faqs_cite', { faqs: JSON.stringify( items ) } ).then( function ( res ) {
			if ( btn ) { btn.disabled = false; btn.textContent = 'Find sources'; }
			if ( ! res || ! res.success ) { srcStatus( ( res && res.data && res.data.message ) || 'Could not fetch sources.' ); return; }
			var cites = res.data.cites || [];
			var n = 0;
			cites.forEach( function ( c ) {
				var el = document.querySelector( '.wrbcf-item[data-idx="' + c.id + '"]' );
				if ( ! el ) return;
				// New shape: { id, refs:[...] }. Legacy shape: { id, source, url, year }.
				var refs = ( c.refs && c.refs.length ) ? c.refs : ( c.url ? [ c ] : [] );
				if ( refs.length ) { setRefs( el, refs ); n++; }
			} );
			srcStatus( n
				? ( 'Added references to ' + n + ' answer' + ( n === 1 ? '' : 's' ) + '. Remove any you don’t want before inserting.' )
				: 'No verifiable references were found for these answers, so none were added.' );
		} ).catch( function () {
			if ( btn ) { btn.disabled = false; btn.textContent = 'Find sources'; }
			srcStatus( 'Could not reach the server. Try again.' );
		} );
	}

	function save() {
		var items = collect();
		var st = $( 'wrbcf-savestatus' );
		if ( ! items.length ) { st.textContent = 'Add an answer to at least one question first.'; return; }
		var btn = $( 'wrbcf-insert' );
		btn.disabled = true; st.textContent = 'Inserting…';
		post( 'wrbc_faqs_save', { faqs: JSON.stringify( items ) } ).then( function ( res ) {
			if ( res && res.success ) {
				var w = F.word || 'page';
				st.innerHTML = '✓ Added ' + res.data.count + ' FAQ' + ( res.data.count === 1 ? '' : 's' ) + ' to this ' + esc( w ) + '. ' +
					'<a href="' + esc( res.data.view ) + '" target="_blank" rel="noopener">View ' + esc( w ) + '</a>' +
					( res.data.edit ? ' · <a href="' + esc( res.data.edit ) + '">Edit</a>' : '' );
				btn.textContent = 'Saved';
			} else {
				btn.disabled = false; st.textContent = ( res && res.data && res.data.message ) || 'Could not save.';
			}
		} ).catch( function () { btn.disabled = false; st.textContent = 'Network error.'; } );
	}

	/* ---- Search Console add-on ---- */
	function gscStatus( msg, isErr ) {
		var s = $( 'wrbcf-gsc-status' );
		if ( ! s ) return;
		s.hidden = false; s.textContent = msg; s.style.color = isErr ? '#b32d2e' : '';
	}

	function gscRow( item ) {
		var wrap = document.createElement( 'label' );
		wrap.className = 'wrbcf-gscq';
		var opp = item.opportunity ? '<span class="wrbcf-gsc-opp">big opportunity</span>' : '';
		var metrics = esc( item.impressions ) + ' impressions · ' + esc( item.ctr ) + '% clicked · avg position ' + esc( item.position );
		wrap.innerHTML =
			'<input type="checkbox" class="wrbcf-gsc-chk"' + ( item.opportunity ? ' checked' : '' ) + '>' +
			'<span class="wrbcf-gscq-main"><span class="wrbcf-gscq-q">' + esc( item.q ) + '</span> ' + opp +
			'<span class="wrbcf-gscq-m">' + metrics + '</span></span>';
		wrap.querySelector( 'input' ).value = item.q;
		return wrap;
	}

	function gscFind() {
		var find = $( 'wrbcf-gsc-find' );
		if ( find ) { find.disabled = true; find.textContent = 'Checking Search Console…'; }
		gscStatus( 'Reading the questions this page shows up for…', false );
		$( 'wrbcf-gsc-list' ).hidden = true;
		$( 'wrbcf-gsc-bar' ).hidden = true;
		post( 'wrbc_gsc_questions', {} ).then( function ( res ) {
			if ( find ) { find.disabled = false; find.textContent = 'Find the questions people search'; }
			if ( ! res || ! res.success ) { gscStatus( ( res && res.data && res.data.message ) || 'Could not read Search Console.', true ); return; }
			var qs = res.data.questions || [];
			var list = $( 'wrbcf-gsc-list' );
			list.innerHTML = '';
			if ( ! qs.length ) { gscStatus( 'No question-style searches found for this page in the last 90 days. Pages with more search history show more here.', false ); return; }
			gscStatus( qs.length + ' question' + ( qs.length === 1 ? '' : 's' ) + ' found. The ones you show up for most but rarely get clicked are ticked for you.', false );
			qs.forEach( function ( item ) { list.appendChild( gscRow( item ) ); } );
			list.hidden = false;
			$( 'wrbcf-gsc-bar' ).hidden = false;
		} ).catch( function () {
			if ( find ) { find.disabled = false; find.textContent = 'Find the questions people search'; }
			gscStatus( 'Could not reach the server. Try again.', true );
		} );
	}

	function gscSelected() {
		var out = [];
		document.querySelectorAll( '.wrbcf-gsc-chk:checked' ).forEach( function ( c ) { if ( c.value ) out.push( c.value ); } );
		return out;
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var go1 = $( 'wrbcf-go' ); if ( go1 ) go1.addEventListener( 'click', function () { go(); } );
		var ins = $( 'wrbcf-insert' ); if ( ins ) ins.addEventListener( 'click', save );
		var fsb = $( 'wrbcf-findsrc' ); if ( fsb ) fsb.addEventListener( 'click', function () { findSources( false ); } );

		var conn = $( 'wrbcf-gsc-connect' );
		if ( conn ) conn.addEventListener( 'click', function () {
			conn.disabled = true; conn.textContent = 'Opening Google…';
			post( 'wrbc_gsc_connect', {} ).then( function ( res ) {
				if ( res && res.success && res.data.url ) { window.location.href = res.data.url; }
				else { conn.disabled = false; conn.textContent = 'Connect Google Search Console'; alert( ( res && res.data && res.data.message ) || 'Could not start the connection.' ); }
			} ).catch( function () { conn.disabled = false; conn.textContent = 'Connect Google Search Console'; } );
		} );

		var find = $( 'wrbcf-gsc-find' ); if ( find ) find.addEventListener( 'click', gscFind );

		var gbuild = $( 'wrbcf-gsc-build' );
		if ( gbuild ) gbuild.addEventListener( 'click', function () {
			var sel = gscSelected();
			if ( ! sel.length ) { gscStatus( 'Tick at least one question first.', true ); return; }
			go( sel );
		} );

		var disc = $( 'wrbcf-gsc-disconnect' );
		if ( disc ) disc.addEventListener( 'click', function () {
			if ( ! window.confirm( 'Disconnect Google Search Console from this site?' ) ) return;
			disc.disabled = true;
			post( 'wrbc_gsc_disconnect', {} ).then( function () { window.location.reload(); } )
				.catch( function () { disc.disabled = false; } );
		} );

		// If this page already has saved FAQs, show them for editing right away (with any saved sources).
		if ( F.existing && F.existing.length ) {
			render( F.existing.map( function ( f ) { return { q: f.q, a: f.a, grounded: true, refs: f.refs || null, cite: f.cite || null }; } ) );
		}
	} );
} )();
