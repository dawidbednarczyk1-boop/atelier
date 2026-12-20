/* Galerie Klientów — widok klienta: układ, filtry, serduszka, lightbox, wysyłka wyboru. */
( function () {
	'use strict';
	var el = document.getElementById( 'gk-data' );
	if ( ! el ) return;
	var D = JSON.parse( el.textContent );
	var T = D.i18n;
	var $ = function ( s, c ) { return ( c || document ).querySelector( s ); };
	var $$ = function ( s, c ) { return Array.prototype.slice.call( ( c || document ).querySelectorAll( s ) ); };
	var grid = $( '.gk-grid' );
	var items = $$( '.gk-item' );
	var files = {};
	D.files.forEach( function ( f ) { files[ f[ 0 ] ] = { id: f[ 0 ], name: f[ 1 ], w: f[ 2 ], h: f[ 3 ] }; } );
	var selected = {};
	( D.selection || [] ).forEach( function ( id ) { selected[ id ] = true; } );
	var section = '*';
	var onlySelected = false;
	var icon = {
		heart: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.3 4.9 13.4a4.6 4.6 0 0 1 6.5-6.5l.6.6.6-.6a4.6 4.6 0 0 1 6.5 6.5Z"/></svg>',
		dl: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11m0 0 4.5-4.5M12 15l-4.5-4.5M5 19.5h14"/></svg>',
		close: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>',
		prev: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>',
		next: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>'
	};

	function url( id, size ) { return D.media + encodeURIComponent( id ) + '/' + size + '/'; }
	function count() { return Object.keys( selected ).length; }

	/* ---------- Komunikat ---------- */
	var toastEl = $( '.gk-toast' ), toastT;
	function toast( msg ) {
		if ( ! toastEl ) return;
		toastEl.textContent = msg;
		toastEl.hidden = false;
		clearTimeout( toastT );
		toastT = setTimeout( function () { toastEl.hidden = true; }, 3800 );
	}

	/* ---------- Ładowanie miniatur ---------- */
	items.forEach( function ( it ) {
		var img = $( 'img', it );
		if ( ! img ) return;
		var done = function () { img.classList.add( 'is-loaded' ); };
		if ( img.complete && img.naturalWidth ) done(); else { img.addEventListener( 'load', done ); img.addEventListener( 'error', done ); }
	} );

	/* ---------- Masonry z proporcji (nic nie skacze przy ładowaniu) ---------- */
	var cols = 0;
	function colCount() { var w = window.innerWidth; return w >= 1280 ? 4 : ( w >= 768 ? 3 : 2 ); }
	function visible() { return items.filter( function ( it ) { return ! it.hidden; } ); }
	function layout( force ) {
		if ( ! grid ) return;
		var n = colCount();
		if ( n === cols && ! force ) return;
		cols = n;
		var columns = [], heights = [], frag = document.createDocumentFragment();
		for ( var i = 0; i < n; i++ ) {
			var c = document.createElement( 'div' );
			c.className = 'gk-col';
			columns.push( c );
			heights.push( 0 );
			frag.appendChild( c );
		}
		var hidden = [];
		items.forEach( function ( it ) {
			if ( it.hidden ) { hidden.push( it ); return; }
			var f = files[ it.getAttribute( 'data-id' ) ] || { w: 3, h: 2 };
			var k = heights.indexOf( Math.min.apply( null, heights ) );
			columns[ k ].appendChild( it );
			heights[ k ] += f.h / f.w + 0.02;
		} );
		hidden.forEach( function ( it ) { columns[ 0 ].appendChild( it ); } );
		grid.innerHTML = '';
		grid.appendChild( frag );
		grid.classList.add( 'is-masonry' );
	}
	var rt;
	window.addEventListener( 'resize', function () { clearTimeout( rt ); rt = setTimeout( function () { layout( false ); }, 120 ); } );

	/* ---------- Filtry ---------- */
	var emptyNote = $( '.gk-notice--empty' );
	function applyFilters() {
		items.forEach( function ( it ) {
			var id = it.getAttribute( 'data-id' );
			var ok = ( section === '*' || it.getAttribute( 'data-section' ) === section ) && ( ! onlySelected || selected[ id ] );
			it.hidden = ! ok;
		} );
		if ( emptyNote ) {
			var none = onlySelected && ! visible().length;
			emptyNote.hidden = ! none;
			emptyNote.textContent = none ? T.empty : '';
		}
		layout( true );
	}
	$$( '.gk-tab' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			section = b.getAttribute( 'data-section' );
			$$( '.gk-tab' ).forEach( function ( x ) { x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' ); } );
			applyFilters();
			var bar = $( '.gk-bar' );
			if ( bar && bar.getBoundingClientRect().top > 1 ) bar.scrollIntoView();
		} );
	} );
	var filterBtn = $( '[data-filter-selected]' );
	if ( filterBtn ) {
		filterBtn.addEventListener( 'click', function () {
			onlySelected = ! onlySelected;
			filterBtn.setAttribute( 'aria-pressed', onlySelected ? 'true' : 'false' );
			applyFilters();
		} );
	}

	/* ---------- Wybór (serduszka) ---------- */
	function updateCounter() {
		var n = count();
		var txt = T.selected + ' ' + n + ( D.limit > 0 ? ' / ' + D.limit : '' );
		$$( '[data-count]' ).forEach( function ( e ) { e.textContent = txt; } );
		$$( '[data-count-text]' ).forEach( function ( e ) { e.textContent = txt + '.'; } );
		var zipSel = $( '[data-zip-selected]' );
		if ( zipSel ) zipSel.hidden = ! n;
		var send = $( '[data-open-submit]' );
		if ( send ) send.disabled = ! n;
	}
	function paintHeart( btn, on, name ) {
		btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		btn.setAttribute( 'aria-label', ( on ? T.unlike : T.like ) + ( name ? ': ' + name : '' ) );
	}
	function paintAll( id ) {
		var on = !! selected[ id ];
		var it = $( '.gk-item[data-id="' + id + '"]' );
		var b = it && $( '[data-heart]', it );
		if ( b ) paintHeart( b, on, files[ id ] && files[ id ].name );
		if ( lb.open && lb.list[ lb.i ] === id ) paintHeart( lb.heart, on );
	}
	function post( action, extra ) {
		var fd = new FormData();
		fd.append( 'action', action );
		fd.append( 'gallery', D.gallery );
		fd.append( 'nonce', D.nonce );
		Object.keys( extra || {} ).forEach( function ( k ) { fd.append( k, extra[ k ] ); } );
		return fetch( D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json().catch( function () { return { success: false }; } );
		} );
	}
	function toggle( id, btn ) {
		if ( ! D.select ) return;
		if ( D.locked ) { toast( T.locked ); return; }
		var on = ! selected[ id ];
		if ( on && D.limit > 0 && count() >= D.limit ) {
			toast( T.selected + ' ' + count() + ' / ' + D.limit );
			return;
		}
		if ( on ) selected[ id ] = true; else delete selected[ id ];
		paintAll( id );
		updateCounter();
		if ( btn && on ) { btn.classList.remove( 'is-pop' ); void btn.offsetWidth; btn.classList.add( 'is-pop' ); }
		post( 'gk_toggle', { file: id, on: on ? 1 : 0 } ).then( function ( res ) {
			if ( res && res.success ) return;
			if ( on ) delete selected[ id ]; else selected[ id ] = true;
			paintAll( id );
			updateCounter();
			toast( ( res && res.data && res.data.message ) || T.error );
		} ).catch( function () {
			if ( on ) delete selected[ id ]; else selected[ id ] = true;
			paintAll( id );
			updateCounter();
			toast( T.error );
		} );
		if ( onlySelected && ! on ) applyFilters();
	}
	items.forEach( function ( it ) {
		var b = $( '[data-heart]', it );
		if ( b ) b.addEventListener( 'click', function () { toggle( it.getAttribute( 'data-id' ), b ); } );
	} );
	updateCounter();

	/* ---------- Wysyłka wyboru ---------- */
	var dlg = document.getElementById( 'gk-submit' );
	var openBtn = $( '[data-open-submit]' );
	if ( dlg && openBtn ) {
		openBtn.addEventListener( 'click', function () {
			if ( ! count() ) { toast( T.empty ); return; }
			updateCounter();
			if ( dlg.showModal ) dlg.showModal(); else dlg.setAttribute( 'open', '' );
		} );
		var sendBtn = $( '[data-submit]', dlg );
		var errEl = $( '[data-submit-error]', dlg );
		sendBtn.addEventListener( 'click', function () {
			sendBtn.disabled = true;
			errEl.hidden = true;
			post( 'gk_submit', { message: $( '#gk-message' ).value } ).then( function ( res ) {
				if ( res && res.success ) {
					D.locked = true;
					dlg.close ? dlg.close() : dlg.removeAttribute( 'open' );
					document.body.classList.add( 'gk--locked' );
					toast( res.data.message );
					setTimeout( function () { window.location.reload(); }, 2200 );
					return;
				}
				sendBtn.disabled = false;
				errEl.textContent = ( res && res.data && res.data.message ) || T.error;
				errEl.hidden = false;
			} ).catch( function () {
				sendBtn.disabled = false;
				errEl.textContent = T.error;
				errEl.hidden = false;
			} );
		} );
	}

	/* ---------- Lightbox ---------- */
	var lb = { open: false, list: [], i: 0 };
	function srcset( f ) {
		var out = [];
		[ 1200, 1600, 2048, 2560 ].forEach( function ( s ) {
			var w = f.w >= f.h ? s : Math.round( s * f.w / f.h );
			out.push( url( f.id, s ) + ' ' + w + 'w' );
		} );
		return out.join( ', ' );
	}
	function buildLb() {
		var root = document.createElement( 'div' );
		root.className = 'gk-lb';
		root.setAttribute( 'role', 'dialog' );
		root.setAttribute( 'aria-modal', 'true' );
		root.hidden = true;
		root.innerHTML =
			'<div class="gk-lb__top"><span class="gk-lb__count"></span><p class="gk-lb__name"></p><div class="gk-lb__tools">' +
			( D.select ? '<button type="button" class="gk-lb__btn" data-lb-heart>' + icon.heart + '</button>' : '' ) +
			( D.download ? '<a class="gk-lb__btn" data-lb-dl aria-label="' + T.download + '" title="' + T.download + '">' + icon.dl + '</a>' : '' ) +
			'<button type="button" class="gk-lb__btn" data-lb-close aria-label="' + T.close + '" title="' + T.close + '">' + icon.close + '</button></div></div>' +
			'<div class="gk-lb__stage"><img class="gk-lb__img" alt="" sizes="100vw">' +
			'<button type="button" class="gk-lb__btn gk-lb__nav gk-lb__nav--prev" data-lb-prev aria-label="' + T.prev + '">' + icon.prev + '</button>' +
			'<button type="button" class="gk-lb__btn gk-lb__nav gk-lb__nav--next" data-lb-next aria-label="' + T.next + '">' + icon.next + '</button></div>';
		document.body.appendChild( root );
		lb.root = root;
		lb.img = $( '.gk-lb__img', root );
		lb.count = $( '.gk-lb__count', root );
		lb.name = $( '.gk-lb__name', root );
		lb.heart = $( '[data-lb-heart]', root );
		lb.dl = $( '[data-lb-dl]', root );
		$( '[data-lb-close]', root ).addEventListener( 'click', closeLb );
		$( '[data-lb-prev]', root ).addEventListener( 'click', function () { go( -1 ); } );
		$( '[data-lb-next]', root ).addEventListener( 'click', function () { go( 1 ); } );
		if ( lb.heart ) lb.heart.addEventListener( 'click', function () { toggle( lb.list[ lb.i ], lb.heart ); } );
		lb.img.addEventListener( 'load', function () { lb.img.classList.remove( 'is-loading' ); } );
		var x0 = null, y0 = 0;
		root.addEventListener( 'touchstart', function ( e ) { if ( e.touches.length === 1 ) { x0 = e.touches[ 0 ].clientX; y0 = e.touches[ 0 ].clientY; } }, { passive: true } );
		root.addEventListener( 'touchend', function ( e ) {
			if ( x0 === null ) return;
			var dx = e.changedTouches[ 0 ].clientX - x0, dy = e.changedTouches[ 0 ].clientY - y0;
			x0 = null;
			if ( Math.abs( dx ) > 45 && Math.abs( dx ) > Math.abs( dy ) ) go( dx < 0 ? 1 : -1 );
		} );
	}
	function show() {
		var id = lb.list[ lb.i ], f = files[ id ];
		lb.img.classList.add( 'is-loading' );
		lb.img.removeAttribute( 'srcset' );
		lb.img.src = url( id, 2048 );
		lb.img.srcset = srcset( f );
		lb.img.alt = f.name;
		lb.count.textContent = ( lb.i + 1 ) + ' / ' + lb.list.length;
		lb.name.textContent = f.name;
		if ( lb.heart ) paintHeart( lb.heart, !! selected[ id ] );
		if ( lb.dl ) { lb.dl.href = url( id, 'full' ); lb.dl.setAttribute( 'download', f.name ); }
		[ 1, -1 ].forEach( function ( d ) {
			var n = lb.list[ ( lb.i + d + lb.list.length ) % lb.list.length ];
			if ( n ) { var p = new Image(); p.sizes = '100vw'; p.srcset = srcset( files[ n ] ); p.src = url( n, 2048 ); }
		} );
	}
	function go( d ) { lb.i = ( lb.i + d + lb.list.length ) % lb.list.length; show(); }
	function openLb( id ) {
		if ( ! lb.root ) buildLb();
		lb.list = visible().sort( function ( a, b ) { return a.getAttribute( 'data-index' ) - b.getAttribute( 'data-index' ); } ).map( function ( it ) { return it.getAttribute( 'data-id' ); } );
		lb.i = Math.max( 0, lb.list.indexOf( id ) );
		lb.last = document.activeElement;
		lb.open = true;
		lb.root.hidden = false;
		document.documentElement.classList.add( 'gk-noscroll' );
		show();
		$( '[data-lb-close]', lb.root ).focus();
	}
	function closeLb() {
		lb.open = false;
		lb.root.hidden = true;
		document.documentElement.classList.remove( 'gk-noscroll' );
		var it = $( '.gk-item[data-id="' + lb.list[ lb.i ] + '"] .gk-item__link' );
		( it || lb.last || document.body ).focus( { preventScroll: false } );
	}
	document.addEventListener( 'keydown', function ( e ) {
		if ( ! lb.open ) return;
		if ( e.key === 'Escape' ) closeLb();
		else if ( e.key === 'ArrowRight' ) go( 1 );
		else if ( e.key === 'ArrowLeft' ) go( -1 );
		else if ( e.key === 'Tab' ) {
			var f = $$( 'button, a[href]', lb.root ).filter( function ( x ) { return x.offsetParent !== null; } );
			if ( ! f.length ) return;
			var first = f[ 0 ], last = f[ f.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) { e.preventDefault(); last.focus(); }
			else if ( ! e.shiftKey && document.activeElement === last ) { e.preventDefault(); first.focus(); }
		}
	} );
	items.forEach( function ( it ) {
		var a = $( '.gk-item__link', it );
		if ( a ) a.addEventListener( 'click', function ( e ) { e.preventDefault(); openLb( it.getAttribute( 'data-id' ) ); } );
	} );

	/* ---------- Menu pobierania: zamknij po kliknięciu obok ---------- */
	document.addEventListener( 'click', function ( e ) {
		$$( 'details.gk-menu[open]' ).forEach( function ( d ) { if ( ! d.contains( e.target ) ) d.removeAttribute( 'open' ); } );
	} );

	/* ---------- Pasek wyboru chowa się na okładce ---------- */
	var cover = $( '.gk-cover' );
	if ( cover && 'IntersectionObserver' in window ) {
		new IntersectionObserver( function ( en ) {
			document.body.classList.toggle( 'gk-on-cover', en[ 0 ].intersectionRatio > 0.5 );
		}, { threshold: [ 0, 0.5, 1 ] } ).observe( cover );
	}

	layout( true );
}() );
