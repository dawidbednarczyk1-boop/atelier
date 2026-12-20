/* Galerie Klientów — panel: generowanie hasła, kopiowanie, odświeżanie listy, wybór, test połączenia. */
( function () {
	'use strict';
	var A = window.gkAdmin || {};
	var $ = function ( s, c ) { return ( c || document ).querySelector( s ); };
	var $$ = function ( s, c ) { return Array.prototype.slice.call( ( c || document ).querySelectorAll( s ) ); };

	function fallback( text ) {
		var t = document.createElement( 'textarea' );
		t.value = text;
		t.style.position = 'fixed';
		t.style.opacity = '0';
		document.body.appendChild( t );
		t.select();
		try { document.execCommand( 'copy' ); } catch ( e ) {}
		document.body.removeChild( t );
	}
	function copy( text, btn ) {
		var done = function () {
			if ( ! btn ) return;
			var old = btn.textContent;
			btn.textContent = A.copied + ' ✓';
			setTimeout( function () { btn.textContent = old; }, 1600 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done, function () { fallback( text ); done(); } );
		} else {
			fallback( text );
			done();
		}
	}
	function post( action, data ) {
		var fd = new FormData();
		fd.append( 'action', action );
		fd.append( 'nonce', A.nonce );
		Object.keys( data || {} ).forEach( function ( k ) { fd.append( k, data[ k ] ); } );
		return fetch( A.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
	}
	function status( el, ok, msg ) {
		el.className = 'gk-status gk-status--' + ( ok ? 'ok' : 'error' );
		el.textContent = msg;
	}

	var gen = $( '[data-gk-generate]' );
	if ( gen ) {
		gen.addEventListener( 'click', function () {
			var chars = 'abcdefghjkmnpqrstuvwxyz23456789', out = '', rnd = new Uint32Array( 10 );
			crypto.getRandomValues( rnd );
			for ( var i = 0; i < 10; i++ ) out += chars[ rnd[ i ] % chars.length ];
			$( '#gk_password' ).value = out;
		} );
	}

	$$( '[data-gk-copy]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () { copy( $( b.getAttribute( 'data-gk-copy' ) ).value, b ); } );
	} );

	var acc = $( '[data-gk-copy-access]' );
	if ( acc ) {
		acc.addEventListener( 'click', function () {
			var title = ( $( '#title' ) || {} ).value || '';
			var text = ( title ? title + '\n' : '' ) + 'Link do galerii: ' + acc.getAttribute( 'data-link' ) + '\nHasło: ' + $( '#gk_password' ).value;
			copy( text, acc );
		} );
	}

	var ref = $( '[data-gk-refresh]' );
	if ( ref ) {
		ref.addEventListener( 'click', function () {
			var st = $( '[data-gk-status]' );
			ref.disabled = true;
			st.className = 'gk-status gk-status--info';
			st.textContent = A.working;
			post( 'gk_admin_refresh', { gallery: ref.getAttribute( 'data-gk-refresh' ) } ).then( function ( r ) {
				ref.disabled = false;
				status( st, r.success, ( r.data && r.data.message ) || A.error );
			} ).catch( function () { ref.disabled = false; status( st, false, A.error ); } );
		} );
	}

	$$( '[data-gk-sel-action]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var what = b.getAttribute( 'data-gk-sel-action' );
			if ( ! window.confirm( what === 'clear' ? A.confirmClear : A.confirmUnlock ) ) return;
			b.disabled = true;
			post( 'gk_admin_selection', { gallery: b.closest( '[data-gk-selection]' ).getAttribute( 'data-gk-selection' ), do: what } ).then( function ( r ) {
				if ( r.success ) window.location.reload();
				else { b.disabled = false; window.alert( ( r.data && r.data.message ) || A.error ); }
			} );
		} );
	} );

	var test = $( '[data-gk-test]' );
	if ( test ) {
		test.addEventListener( 'click', function () {
			var st = $( '[data-gk-status]' );
			test.disabled = true;
			st.className = 'gk-status gk-status--info';
			st.textContent = A.working;
			post( 'gk_test_connection', {} ).then( function ( r ) {
				test.disabled = false;
				status( st, r.success, ( r.data && r.data.message ) || A.error );
			} ).catch( function () { test.disabled = false; status( st, false, A.error ); } );
		} );
	}
}() );
