/* WRB Blog Post Optimizer: brand-colored audio player (progressive enhancement over the native player). */
( function () {
	var PLAY = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>';
	var PAUSE = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>';
	function fmt( t ) { if ( ! isFinite( t ) ) return '0:00'; t = Math.floor( t ); return Math.floor( t / 60 ) + ':' + ( '0' + ( t % 60 ) ).slice( -2 ); }
	document.querySelectorAll( '.wrb-opt-audio' ).forEach( function ( box ) {
		var audio = box.querySelector( 'audio' );
		if ( ! audio || box.classList.contains( 'wrb-has-player' ) ) return;
		var ui = document.createElement( 'div' );
		ui.className = 'wrb-player';
		ui.innerHTML = '<button type="button" class="wrb-pp" aria-label="Play audio">' + PLAY + '</button>' +
			'<div class="wrb-track" role="slider" tabindex="0" aria-label="Seek" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="wrb-fill"></div><div class="wrb-knob"></div></div>' +
			'<span class="wrb-time">0:00 / 0:00</span>' +
			'<button type="button" class="wrb-speed" aria-label="Playback speed">1×</button>';
		audio.parentNode.insertBefore( ui, audio );
		box.classList.add( 'wrb-has-player' );
		audio.preload = 'metadata';
		var pp = ui.querySelector( '.wrb-pp' ), track = ui.querySelector( '.wrb-track' ), fill = ui.querySelector( '.wrb-fill' ),
			knob = ui.querySelector( '.wrb-knob' ), time = ui.querySelector( '.wrb-time' ), speed = ui.querySelector( '.wrb-speed' ),
			rates = [ 1, 1.25, 1.5, 2, 0.75 ], ri = 0;
		function draw() {
			var p = audio.duration ? ( audio.currentTime / audio.duration ) * 100 : 0;
			fill.style.width = p + '%'; knob.style.left = p + '%';
			track.setAttribute( 'aria-valuenow', Math.round( p ) );
			time.textContent = fmt( audio.currentTime ) + ' / ' + fmt( audio.duration );
		}
		pp.addEventListener( 'click', function () { audio.paused ? audio.play() : audio.pause(); } );
		audio.addEventListener( 'play', function () { pp.innerHTML = PAUSE; pp.setAttribute( 'aria-label', 'Pause audio' ); } );
		audio.addEventListener( 'pause', function () { pp.innerHTML = PLAY; pp.setAttribute( 'aria-label', 'Play audio' ); } );
		[ 'timeupdate', 'loadedmetadata', 'durationchange', 'ended' ].forEach( function ( e ) { audio.addEventListener( e, draw ); } );
		function seek( clientX ) {
			var r = track.getBoundingClientRect();
			var x = Math.min( Math.max( 0, clientX - r.left ), r.width );
			if ( audio.duration ) audio.currentTime = ( x / r.width ) * audio.duration;
		}
		var drag = false;
		track.addEventListener( 'pointerdown', function ( e ) { drag = true; track.setPointerCapture( e.pointerId ); seek( e.clientX ); } );
		track.addEventListener( 'pointermove', function ( e ) { if ( drag ) seek( e.clientX ); } );
		track.addEventListener( 'pointerup', function () { drag = false; } );
		track.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowRight' ) { audio.currentTime = Math.min( audio.duration || 0, audio.currentTime + 10 ); e.preventDefault(); }
			if ( e.key === 'ArrowLeft' ) { audio.currentTime = Math.max( 0, audio.currentTime - 10 ); e.preventDefault(); }
		} );
		speed.addEventListener( 'click', function () { ri = ( ri + 1 ) % rates.length; audio.playbackRate = rates[ ri ]; speed.textContent = rates[ ri ] + '×'; } );
		draw();
	} );
} )();
