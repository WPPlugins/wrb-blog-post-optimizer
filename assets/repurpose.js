( function () {
	var C = window.WRBCR, $ = function ( id ) { return document.getElementById( id ); };
	var tick = null;
	function esc( s ) { var d = document.createElement( 'div' ); d.textContent = s == null ? '' : String( s ); return d.innerHTML; }
	function err( m ) { var e = $( 'wrbc-error' ); e.textContent = m || ''; e.hidden = ! m; }
	function show( id, on ) { var el = $( id ); if ( el ) el.hidden = ! on; }

	function field( label, value, limit, rows, cls ) {
		var n = String( value || '' ).length;
		return '<div class="wrbcr-field ' + ( cls || '' ) + '">' +
			( label ? '<label>' + esc( label ) + '</label>' : '' ) +
			'<textarea rows="' + ( rows || 6 ) + '"' + ( limit ? ' data-limit="' + limit + '"' : '' ) + '>' + esc( value ) + '</textarea>' +
			'<div class="wrbcr-tools">' + ( limit ? '<span class="wrbcr-count' + ( n > limit ? ' is-over' : '' ) + '">' + n + ' / ' + limit + '</span>' : '<span></span>' ) +
			'<button type="button" class="button button-small wrbcr-copy">Copy</button></div></div>';
	}
	function card( key, inner, extra ) {
		var ch = C.channels[ key ] || { label: key, hint: '' };
		return '<section class="wrbcr-card wrbcr-' + key + '"><header><h2>' + esc( ch.label ) + '</h2>' + ( extra || '' ) + '</header><p class="description">' + esc( ch.hint ) + '</p>' + inner + '</section>';
	}
	function btnLabel( b ) { return ( { LEARN_MORE: 'Learn more', CALL: 'Call now', BOOK: 'Book', ORDER: 'Order online' } )[ b ] || 'Learn more'; }

	function render( r ) {
		var h = '';
		if ( r.gbp ) h += card( 'gbp', field( '', r.gbp.text, 1500, 8 ) + '<p class="wrbcr-meta">Button: <b>' + esc( btnLabel( r.gbp.button ) ) + '</b> → ' + esc( r.gbp.link || '' ) + '</p>' );
		if ( r.facebook ) h += card( 'facebook', field( '', r.facebook.text, 0, 6 ) );
		if ( r.linkedin ) h += card( 'linkedin', field( '', r.linkedin.text, 3000, 10 ) );
		if ( r.x && r.x.posts ) h += card( 'x', r.x.posts.map( function ( p, i ) { return field( ( i + 1 ) + ' of ' + r.x.posts.length, p, 280, 3 ); } ).join( '' ) );
		if ( r.instagram ) h += card( 'instagram', field( '', r.instagram.text, 2200, 9 ) );
		if ( r.email ) h += card( 'email', field( 'Subject', r.email.subject, 60, 1, 'is-short' ) + field( 'Preview text', r.email.preview, 90, 2, 'is-short' ) + field( 'Body', r.email.body, 0, 8 ) + '<p class="wrbcr-meta">Button: <b>' + esc( r.email.cta_text ) + '</b> → ' + esc( r.email.link || '' ) + '</p>' );
		if ( r.video ) {
			var v = r.video, rows = ( v.script || [] ).map( function ( line, i ) { return '<tr><td>' + ( i + 1 ) + '</td><td>' + esc( line ) + '</td><td>' + esc( ( v.on_screen || [] )[ i ] || '' ) + '</td></tr>'; } ).join( '' );
			var audio = v.voiceover ? '<div class="wrbcr-audio"><audio controls preload="none" src="' + esc( v.voiceover ) + '"></audio> <a class="button" href="' + esc( v.voiceover ) + '" download>Download voiceover MP3</a></div>' : '<div class="wrbcr-audio" id="wrbcr-voiceslot"></div>';
			h += card( 'video',
				field( 'Title', v.title, 60, 1, 'is-short' ) +
				'<table class="widefat striped wrbcr-script"><thead><tr><th>#</th><th>Say</th><th>On-screen caption</th></tr></thead><tbody>' + rows + '</tbody></table>' +
				field( 'Full script (for a teleprompter)', ( v.script || [] ).join( '\n' ), 0, 6 ) +
				audio +
				field( 'Description and hashtags', v.description, 0, 3 ) );
		}
		$( 'wrbcr-grid' ).innerHTML = h;
		$( 'wrbcr-when' ).textContent = r.created ? 'Created ' + new Date( r.created * 1000 ).toLocaleString() + '. Edit any text below before copying.' : '';
		if ( r.warning ) err( r.warning );
		show( 'wrbcr-start', false ); show( 'wrbcr-progress', false ); show( 'wrbcr-out', true );
	}

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.wrbcr-copy' );
		if ( ! b ) return;
		var ta = b.closest( '.wrbcr-field' ).querySelector( 'textarea' );
		var done = function () { b.textContent = 'Copied'; setTimeout( function () { b.textContent = 'Copy'; }, 1500 ); };
		if ( navigator.clipboard && window.isSecureContext ) navigator.clipboard.writeText( ta.value ).then( done );
		else { ta.select(); document.execCommand( 'copy' ); done(); }
	} );
	document.addEventListener( 'input', function ( e ) {
		var ta = e.target;
		if ( ! ta.matches || ! ta.matches( '.wrbcr-field textarea[data-limit]' ) ) return;
		var c = ta.closest( '.wrbcr-field' ).querySelector( '.wrbcr-count' ), lim = +ta.getAttribute( 'data-limit' );
		c.textContent = ta.value.length + ' / ' + lim; c.classList.toggle( 'is-over', ta.value.length > lim );
	} );

	function getVoice() {
		var slot = $( 'wrbcr-voiceslot' );
		if ( slot ) slot.innerHTML = '<span class="description">Recording the voiceover... about 20 seconds.</span>';
		var fd = new FormData();
		fd.append( 'action', 'wrbc_repurpose_voice' ); fd.append( 'nonce', C.nonce ); fd.append( 'post', C.post );
		fetch( C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } ).then( function ( r ) {
			var s = $( 'wrbcr-voiceslot' ); if ( ! s ) return;
			if ( r.success && r.data && r.data.voiceover ) {
				if ( C.saved && C.saved.video ) C.saved.video.voiceover = r.data.voiceover;
				s.innerHTML = '<audio controls preload="none" src="' + esc( r.data.voiceover ) + '"></audio> <a class="button" href="' + esc( r.data.voiceover ) + '" download>Download voiceover MP3</a>';
			} else {
				s.innerHTML = '<span class="description">The voiceover could not be recorded this time. Your posts are saved — use "Create a new version" to try again.</span>';
			}
		} ).catch( function () {
			var s = $( 'wrbcr-voiceslot' ); if ( s ) s.innerHTML = '<span class="description">The voiceover could not be recorded this time, but your posts are saved.</span>';
		} );
	}

	function run() {
		err( '' ); show( 'wrbcr-start', false ); show( 'wrbcr-out', false ); show( 'wrbcr-progress', true );
		var t0 = Date.now(); clearInterval( tick );
		tick = setInterval( function () { var s = Math.floor( ( Date.now() - t0 ) / 1000 ); $( 'wrbcr-elapsed' ).textContent = Math.floor( s / 60 ) + ':' + ( '0' + s % 60 ).slice( -2 ); }, 1000 );
		var fd = new FormData();
		fd.append( 'action', 'wrbc_repurpose' ); fd.append( 'nonce', C.nonce ); fd.append( 'post', C.post );
		fd.append( 'voiceover', $( 'wrbcr-voice' ) && $( 'wrbcr-voice' ).checked ? 1 : '' );
		fetch( C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } ).then( function ( r ) {
			clearInterval( tick );
			if ( ! r.success ) { show( 'wrbcr-progress', false ); show( C.saved ? 'wrbcr-out' : 'wrbcr-start', true ); err( r.data && r.data.message || 'Something went wrong.' ); return; }
			if ( $( 'wrbc-credit-count' ) && r.data.credits != null ) $( 'wrbc-credit-count' ).textContent = r.data.credits;
			C.saved = r.data.result; render( r.data.result );
			if ( r.data.want_voice && r.data.result && r.data.result.video && ( r.data.result.video.script || [] ).length && ! r.data.result.video.voiceover ) getVoice();
		} ).catch( function () {
			clearInterval( tick ); show( 'wrbcr-progress', false ); show( C.saved ? 'wrbcr-out' : 'wrbcr-start', true );
			err( 'The connection dropped. Refresh the page in a minute; if the posts finished they will be saved here.' );
		} );
	}
	if ( $( 'wrbcr-go' ) ) $( 'wrbcr-go' ).addEventListener( 'click', run );
	if ( $( 'wrbcr-again' ) ) $( 'wrbcr-again' ).addEventListener( 'click', function () { if ( confirm( 'Create a new version? This uses a credit and replaces the current posts on this page.' ) ) run(); } );
	if ( C.saved ) render( C.saved );
} )();
