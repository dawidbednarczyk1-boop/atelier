/**
 * Atelier — pełnoekranowy lightbox.
 * Klawiatura (←/→/Esc/Home/End), gesty na telefonie (przesunięcie w bok / w dół, aby zamknąć),
 * pułapka fokusu, wczytywanie wersji dopasowanej do ekranu (srcset), wstępne ładowanie sąsiednich zdjęć.
 */
( function () {
	'use strict';
	var t = window.atelierLightbox || { close: 'Zamknij', prev: 'Poprzednie', next: 'Następne', of: 'z', label: 'Podgląd zdjęcia' };
	var icon = function ( d ) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + d + '"/></svg>';
	};
	var root, img, caption, counter, thumbsBox, playBtn, playTimer = null, items = [], index = 0, opener = null, cache = {};

	function setPlaying( on ) {
		if ( playTimer ) { clearInterval( playTimer ); playTimer = null; }
		if ( on ) { playTimer = setInterval( function () { go( index + 1 ); }, 4000 ); }
		if ( playBtn ) {
			playBtn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			playBtn.innerHTML = on ? icon( 'M8 5v14M16 5v14' ) : icon( 'M8 5v14l11-7z' );
		}
	}

	function build() {
		root = document.createElement( 'div' );
		root.className = 'atelier-lb';
		root.hidden = true;
		root.setAttribute( 'role', 'dialog' );
		root.setAttribute( 'aria-modal', 'true' );
		root.setAttribute( 'aria-label', t.label );
		root.innerHTML =
			'<div class="atelier-lb__bar"><span class="atelier-lb__counter" aria-live="polite"></span>' +
			'<span class="atelier-lb__tools"><button type="button" class="atelier-lb__play" aria-pressed="false" aria-label="' + ( t.play || 'Pokaz slajdów' ) + '" hidden>' + icon( 'M8 5v14l11-7z' ) + '</button>' +
			'<button type="button" class="atelier-lb__close" aria-label="' + t.close + '">' + icon( 'm5 5 14 14M19 5 5 19' ) + '</button></span></div>' +
			'<div class="atelier-lb__stage">' +
			'<button type="button" class="atelier-lb__nav atelier-lb__prev" aria-label="' + t.prev + '">' + icon( 'M15 5l-7 7 7 7' ) + '</button>' +
			'<span class="atelier-lb__spinner" aria-hidden="true"></span>' +
			'<img class="atelier-lb__img" alt="" decoding="async">' +
			'<button type="button" class="atelier-lb__nav atelier-lb__next" aria-label="' + t.next + '">' + icon( 'M9 5l7 7-7 7' ) + '</button>' +
			'</div><p class="atelier-lb__caption"></p><div class="atelier-lb__thumbs" hidden></div>';
		document.body.appendChild( root );
		img = root.querySelector( '.atelier-lb__img' );
		caption = root.querySelector( '.atelier-lb__caption' );
		counter = root.querySelector( '.atelier-lb__counter' );
		thumbsBox = root.querySelector( '.atelier-lb__thumbs' );
		playBtn = root.querySelector( '.atelier-lb__play' );
		playBtn.addEventListener( 'click', function () { setPlaying( ! playTimer ); } );
		thumbsBox.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.atelier-lb__thumb' );
			if ( b ) { setPlaying( false ); go( parseInt( b.getAttribute( 'data-index' ), 10 ) ); }
		} );

		root.querySelector( '.atelier-lb__close' ).addEventListener( 'click', close );
		root.querySelector( '.atelier-lb__prev' ).addEventListener( 'click', function () { setPlaying( false ); go( index - 1 ); } );
		root.querySelector( '.atelier-lb__next' ).addEventListener( 'click', function () { setPlaying( false ); go( index + 1 ); } );
		root.querySelector( '.atelier-lb__stage' ).addEventListener( 'click', function ( e ) {
			if ( e.target === this ) close();
		} );
		root.addEventListener( 'keydown', onKey );

		// Gesty.
		var x0 = null, y0 = null, dx = 0, dy = 0;
		root.addEventListener( 'touchstart', function ( e ) {
			if ( e.touches.length !== 1 ) { x0 = null; return; }
			x0 = e.touches[ 0 ].clientX; y0 = e.touches[ 0 ].clientY; dx = dy = 0;
		}, { passive: true } );
		root.addEventListener( 'touchmove', function ( e ) {
			if ( x0 === null || e.touches.length !== 1 ) return;
			dx = e.touches[ 0 ].clientX - x0; dy = e.touches[ 0 ].clientY - y0;
			if ( Math.abs( dx ) > Math.abs( dy ) ) img.style.transform = 'translateX(' + dx * 0.6 + 'px)';
			else if ( dy > 0 ) { img.style.transform = 'translateY(' + dy * 0.6 + 'px)'; root.style.opacity = Math.max( 0.4, 1 - dy / 600 ); }
		}, { passive: true } );
		root.addEventListener( 'touchend', function () {
			if ( x0 === null ) return;
			img.style.transform = ''; root.style.opacity = '';
			if ( Math.abs( dx ) > 60 && Math.abs( dx ) > Math.abs( dy ) ) go( index + ( dx < 0 ? 1 : -1 ) );
			else if ( dy > 120 ) close();
			x0 = null;
		} );
	}

	function onKey( e ) {
		if ( e.key === 'Escape' ) { e.preventDefault(); close(); }
		else if ( e.key === ' ' && e.target === root ) { e.preventDefault(); setPlaying( ! playTimer ); }
		else if ( e.key === 'ArrowRight' ) { e.preventDefault(); go( index + 1 ); }
		else if ( e.key === 'ArrowLeft' ) { e.preventDefault(); go( index - 1 ); }
		else if ( e.key === 'Home' ) { e.preventDefault(); go( 0 ); }
		else if ( e.key === 'End' ) { e.preventDefault(); go( items.length - 1 ); }
		else if ( e.key === 'Tab' ) {
			var f = Array.prototype.filter.call( root.querySelectorAll( 'button' ), function ( b ) { return b.offsetParent !== null; } );
			if ( ! f.length ) return;
			var first = f[ 0 ], last = f[ f.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) { e.preventDefault(); last.focus(); }
			else if ( ! e.shiftKey && document.activeElement === last ) { e.preventDefault(); first.focus(); }
		}
	}

	function data( a ) {
		var thumb = a.querySelector( 'img' );
		return {
			src: a.getAttribute( 'href' ),
			srcset: a.getAttribute( 'data-srcset' ) || '',
			w: parseInt( a.getAttribute( 'data-w' ), 10 ) || 0,
			h: parseInt( a.getAttribute( 'data-h' ), 10 ) || 0,
			alt: thumb ? thumb.getAttribute( 'alt' ) : '',
			caption: a.getAttribute( 'data-caption' ) || '',
			thumb: a.getAttribute( 'data-thumb' ) || ( thumb ? thumb.currentSrc || thumb.src : '' ),
		};
	}

	function preload( n ) {
		var it = items[ ( n + items.length ) % items.length ];
		if ( ! it || cache[ it.src ] ) return;
		var p = new Image();
		p.sizes = '100vw';
		if ( it.srcset ) p.srcset = it.srcset;
		p.src = it.src;
		cache[ it.src ] = p;
	}

	function go( n ) {
		if ( ! items.length ) return;
		index = ( n + items.length ) % items.length;
		var it = items[ index ];
		root.classList.add( 'is-busy' );
		img.classList.add( 'is-loading' );
		var loader = new Image();
		loader.sizes = '100vw';
		if ( it.srcset ) loader.srcset = it.srcset;
		loader.src = it.src;
		var done = function () {
			if ( items[ index ] !== it ) return;
			img.sizes = '100vw';
			img.srcset = it.srcset;
			img.src = it.src;
			if ( it.w && it.h ) { img.width = it.w; img.height = it.h; }
			img.alt = it.alt;
			img.classList.remove( 'is-loading' );
			root.classList.remove( 'is-busy' );
		};
		if ( loader.decode ) loader.decode().then( done, done ); else { loader.onload = done; loader.onerror = done; }
		caption.textContent = it.caption;
		counter.textContent = ( index + 1 ) + ' ' + t.of + ' ' + items.length;
		if ( ! thumbsBox.hidden ) {
			var prevActive = thumbsBox.querySelector( '.is-active' );
			if ( prevActive ) prevActive.classList.remove( 'is-active' );
			var active = thumbsBox.children[ index ];
			if ( active ) {
				active.classList.add( 'is-active' );
				thumbsBox.scrollTo( { left: active.offsetLeft - thumbsBox.clientWidth / 2 + active.clientWidth / 2, behavior: 'smooth' } );
			}
		}
		preload( index + 1 );
		preload( index - 1 );
	}

	function open( group, start, trigger ) {
		if ( ! root ) build();
		items = group.map( data );
		var box = trigger.closest( '[data-gallery]' );
		var cfg = box ? box.dataset : {};
		root.classList.toggle( 'atelier-lb--light', cfg.lbTheme === 'light' );
		var showThumbs = cfg.lbThumbs === '1' && items.length > 1;
		root.classList.toggle( 'has-thumbs', showThumbs );
		thumbsBox.hidden = ! showThumbs;
		thumbsBox.innerHTML = showThumbs ? items.map( function ( it, n ) {
			return '<button type="button" class="atelier-lb__thumb" data-index="' + n + '" aria-label="' + ( n + 1 ) + '"><img src="' + it.thumb.replace( /"/g, '&quot;' ) + '" alt="" loading="lazy"></button>';
		} ).join( '' ) : '';
		playBtn.hidden = ! ( cfg.lbAutoplay === '1' && items.length > 1 );
		setPlaying( false );
		opener = trigger;
		root.hidden = false;
		document.body.classList.add( 'atelier-lb-open' );
		go( start );
		window.requestAnimationFrame( function () { root.classList.add( 'is-open' ); } );
		root.querySelector( '.atelier-lb__close' ).focus();
	}

	function close() {
		if ( ! root || root.hidden ) return;
		setPlaying( false );
		root.classList.remove( 'is-open' );
		document.body.classList.remove( 'atelier-lb-open' );
		window.setTimeout( function () { root.hidden = true; img.removeAttribute( 'src' ); img.removeAttribute( 'srcset' ); }, 300 );
		if ( opener ) opener.focus( { preventScroll: true } );
	}

	/* ---------- Galerie przewijane: taśma filmowa i pokaz slajdów ---------- */
	function initScrollers() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-scroller]' ), function ( box ) {
			var track = box.querySelector( '.atelier-scroller__track' );
			var prev = box.querySelector( '.atelier-scroller__prev' );
			var next = box.querySelector( '.atelier-scroller__next' );
			var thumbs = Array.prototype.slice.call( box.querySelectorAll( '.atelier-gslider__thumb' ) );
			var count = box.querySelector( '.atelier-gslider__count' );
			var slides = Array.prototype.slice.call( track.children );
			var slider = box.classList.contains( 'atelier-gallery__slider' );
			var smooth = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth';
			function current() {
				var mid = track.scrollLeft + track.clientWidth / 2, best = 0, dist = Infinity;
				slides.forEach( function ( s, n ) { var c = s.offsetLeft + s.offsetWidth / 2; var d = Math.abs( c - mid ); if ( d < dist ) { dist = d; best = n; } } );
				return best;
			}
			function goTo( n ) {
				n = Math.max( 0, Math.min( slides.length - 1, n ) );
				var s = slides[ n ];
				track.scrollTo( { left: slider ? s.offsetLeft : s.offsetLeft - parseFloat( getComputedStyle( track ).paddingLeft || 0 ), behavior: smooth } );
			}
			function update() {
				var n = current();
				if ( prev ) prev.disabled = track.scrollLeft < 8;
				if ( next ) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
				if ( count ) count.textContent = ( n + 1 ) + ' / ' + slides.length;
				thumbs.forEach( function ( b, i ) { b.classList.toggle( 'is-active', i === n ); if ( i === n ) b.setAttribute( 'aria-current', 'true' ); else b.removeAttribute( 'aria-current' ); } );
				var active = thumbs[ n ];
				if ( active && active.parentNode ) {
					var tb = active.parentNode;
					if ( active.offsetLeft < tb.scrollLeft || active.offsetLeft + active.offsetWidth > tb.scrollLeft + tb.clientWidth ) tb.scrollLeft = active.offsetLeft - tb.clientWidth / 2;
				}
			}
			function step( dir ) {
				if ( slider ) { goTo( current() + dir ); return; }
				track.scrollBy( { left: dir * track.clientWidth * 0.8, behavior: smooth } );
			}
			if ( prev ) prev.addEventListener( 'click', function () { step( -1 ); } );
			if ( next ) next.addEventListener( 'click', function () { step( 1 ); } );
			thumbs.forEach( function ( b ) { b.addEventListener( 'click', function () { goTo( parseInt( b.getAttribute( 'data-index' ), 10 ) ); } ); } );
			track.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'ArrowRight' ) { e.preventDefault(); step( 1 ); }
				if ( e.key === 'ArrowLeft' ) { e.preventDefault(); step( -1 ); }
			} );
			var raf = null;
			track.addEventListener( 'scroll', function () { if ( ! raf ) raf = requestAnimationFrame( function () { raf = null; update(); } ); }, { passive: true } );
			window.addEventListener( 'resize', update );
			update();
		} );
	}
	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', initScrollers ); else initScrollers();

	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( 'a[data-lightbox]' );
		if ( ! a || e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0 ) return;
		e.preventDefault();
		var name = a.getAttribute( 'data-lightbox' );
		var group = Array.prototype.slice.call( document.querySelectorAll( 'a[data-lightbox="' + name + '"]' ) );
		open( group, Math.max( 0, group.indexOf( a ) ), a );
	} );
} )();
