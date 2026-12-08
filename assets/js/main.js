/**
 * Atelier — skrypt główny (bez zależności, ~ kilka kB).
 * Nagłówek, animacje przy przewijaniu, pokaz zdjęć, portfolio, karuzela opinii,
 * formularz kontaktowy i zgody cookies.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var $ = function ( sel, ctx ) { return ( ctx || document ).querySelector( sel ); };
	var $$ = function ( sel, ctx ) { return Array.prototype.slice.call( ( ctx || document ).querySelectorAll( sel ) ); };

	/* ---------- Nagłówek ---------- */
	function initHeader() {
		var header = $( '.atelier-site-header' );
		if ( ! header ) return;
		var ticking = false;
		function update() {
			header.classList.toggle( 'is-scrolled', window.scrollY > 40 );
			ticking = false;
		}
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) { window.requestAnimationFrame( update ); ticking = true; }
		}, { passive: true } );
		update();
		if ( ! document.getElementById( 'top' ) ) {
			var top = document.createElement( 'span' );
			top.id = 'top';
			document.body.insertBefore( top, document.body.firstChild );
		}
	}

	/* ---------- Pojawianie się elementów ---------- */
	function initReveal() {
		var motion = window.atelierMotion || {};
		$$( '.atelier-section__head, .atelier-page-header > *, .atelier-story-cta > *, .atelier-intro .wp-block-column, .atelier-main .wp-block-image:not(.atelier-reveal), .atelier-tile, .atelier-post-card, .atelier-term-card, .atelier-testimonial, .atelier-instagram, .atelier-footer__top > .wp-block-column' ).forEach( function ( el ) {
			if ( ! el.parentNode.closest( '.atelier-reveal' ) || el.classList.contains( 'atelier-tile' ) ) el.classList.add( 'atelier-reveal' );
		} );
		if ( motion.reveal === 'slide' ) {
			// Kierunek „z boków na przemian”: liczony w obrębie wspólnego rodzica.
			$$( '.atelier-reveal' ).forEach( function ( el ) {
				var sib = el.parentNode ? $$( ':scope > .atelier-reveal', el.parentNode ) : [ el ];
				el.classList.add( sib.indexOf( el ) % 2 ? 'rv-right' : 'rv-left' );
			} );
		}
		var items = $$( '.atelier-reveal, .is-style-atelier-reveal' );
		var covers = $$( '.atelier-quote-cover, .atelier-cta' );
		if ( reduceMotion || ! ( 'IntersectionObserver' in window ) ) {
			items.forEach( function ( el ) { el.classList.add( 'is-visible' ); } );
			return;
		}
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( ! entry.isIntersecting ) return;
				var el = entry.target;
				if ( el.classList.contains( 'wp-block-cover' ) ) {
					el.classList.add( 'is-visible-cover' );
				} else {
					// Delikatne opóźnienie dla elementów-rodzeństwa widocznych jednocześnie.
					var siblings = el.parentNode ? $$( ':scope > .atelier-reveal:not(.is-visible)', el.parentNode ) : [];
					var idx = Math.max( 0, siblings.indexOf( el ) );
					el.style.setProperty( '--reveal-delay', Math.min( idx, 4 ) * 0.09 + 's' );
					el.classList.add( 'is-visible' );
				}
				io.unobserve( el );
			} );
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 } );
		items.forEach( function ( el ) { io.observe( el ); } );
		covers.forEach( function ( el ) { io.observe( el ); } );
	}

	/* ---------- Nagłówki słowo po słowie ---------- */
	function initWords() {
		var motion = window.atelierMotion || {};
		if ( ! motion.words || reduceMotion || ! ( 'IntersectionObserver' in window ) ) return;
		var heads = $$( '.atelier-main h2.wp-block-heading, .atelier-page-header h1, .atelier-main h1.wp-block-heading, .atelier-gallery__chapter, .atelier-story-hero__title' );
		var SPACE = new RegExp( '(\\s+)' );
		var ONLY_SPACE = new RegExp( '^\\s+$' );
		function split( node, counter ) {
			Array.prototype.slice.call( node.childNodes ).forEach( function ( child ) {
				if ( child.nodeType === 3 ) {
					var frag = document.createDocumentFragment();
					child.textContent.split( SPACE ).forEach( function ( part ) {
						if ( ! part ) return;
						if ( ONLY_SPACE.test( part ) ) { frag.appendChild( document.createTextNode( part ) ); return; }
						var outer = document.createElement( 'span' );
						outer.className = 'atelier-w';
						var inner = document.createElement( 'span' );
						inner.textContent = part;
						inner.style.setProperty( '--i', counter.n++ );
						outer.appendChild( inner );
						frag.appendChild( outer );
					} );
					child.parentNode.replaceChild( frag, child );
				} else if ( child.nodeType === 1 && child.tagName !== 'BR' && child.tagName !== 'svg' && ! child.classList.contains( 'atelier-icon' ) ) {
					split( child, counter );
				}
			} );
		}
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( e.isIntersecting ) { e.target.classList.add( 'is-words-visible' ); io.unobserve( e.target ); }
			} );
		}, { rootMargin: '0px 0px -10% 0px' } );
		heads.forEach( function ( h ) {
			if ( h.closest( '.atelier-hero' ) || h.querySelector( '.atelier-w' ) ) return;
			split( h, { n: 0 } );
			h.classList.add( 'atelier-words' );
			io.observe( h );
		} );
	}

	/* ---------- Paralaksa ---------- */
	function initParallax() {
		var motion = window.atelierMotion || {};
		if ( ! motion.parallax || reduceMotion ) return;
		var tops = $$( motion.hero === 'parallax' ? '.atelier-hero__slides, .atelier-story-hero__media' : '.atelier-story-hero__media' );
		var covers = motion.window ? [] : $$( '.wp-block-cover.alignfull .wp-block-cover__image-background' );
		if ( ! tops.length && ! covers.length ) return;
		var ticking = false;
		function update() {
			ticking = false;
			var vh = window.innerHeight;
			tops.forEach( function ( el ) {
				var box = el.parentNode.getBoundingClientRect();
				if ( box.bottom < 0 ) return;
				el.style.setProperty( '--py', Math.max( 0, -box.top * 0.35 ).toFixed( 1 ) + 'px' );
			} );
			covers.forEach( function ( el ) {
				var box = el.parentNode.getBoundingClientRect();
				if ( box.bottom < -50 || box.top > vh + 50 ) return;
				var off = ( box.top + box.height / 2 - vh / 2 ) * -0.12;
				var max = box.height * 0.1;
				el.style.setProperty( '--py', Math.max( -max, Math.min( max, off ) ).toFixed( 1 ) + 'px' );
			} );
		}
		window.addEventListener( 'scroll', function () { if ( ! ticking ) { ticking = true; requestAnimationFrame( update ); } }, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	}

	/* ---------- Ekran powitalny przy przewijaniu: kurtyna / rozmycie ---------- */
	function initHeroScroll() {
		var motion = window.atelierMotion || {};
		if ( motion.hero !== 'curtain' && motion.hero !== 'fade' ) return;
		var hero = $( '.atelier-main .atelier-hero' );
		if ( ! hero ) return;
		var ticking = false;
		function update() {
			ticking = false;
			var h = hero.offsetHeight || window.innerHeight;
			var p = Math.max( 0, Math.min( 1, window.scrollY / h ) );
			hero.style.setProperty( '--hp', p.toFixed( 3 ) );
		}
		window.addEventListener( 'scroll', function () { if ( ! ticking ) { ticking = true; requestAnimationFrame( update ); } }, { passive: true } );
		window.addEventListener( 'resize', update );
		update();
	}

	/* ---------- Informacja dla administratora: animacje zablokowane przez system ---------- */
	function adminMotionNotice() {
		var motion = window.atelierMotion || {};
		if ( ! motion.admin || ! reduceMotion ) return;
		try { if ( sessionStorage.getItem( 'atelierRmNotice' ) ) return; sessionStorage.setItem( 'atelierRmNotice', '1' ); } catch ( e ) {}
		var box = document.createElement( 'div' );
		box.className = 'atelier-admin-notice';
		box.setAttribute( 'role', 'status' );
		box.innerHTML = '<strong>Animacje są wyłączone w Twoim systemie.</strong> Przeglądarka zgłasza „ograniczenie ruchu”, więc motyw nie pokazuje animacji (efekt kurtyny działa). Windows: Ustawienia → Ułatwienia dostępu → Efekty wizualne → Efekty animacji. <em>Ten komunikat widzi tylko administrator.</em> <button type="button" aria-label="Zamknij">×</button>';
		box.querySelector( 'button' ).addEventListener( 'click', function () { box.remove(); } );
		document.body.appendChild( box );
		setTimeout( function () { if ( box.parentNode ) box.remove(); }, 15000 );
	}

	/* ---------- Płynne przewijanie (Lenis) ---------- */
	function initSmooth() {
		var motion = window.atelierMotion || {};
		if ( ! motion.smooth || reduceMotion || ! window.Lenis ) return;
		if ( ! window.matchMedia( '(pointer: fine)' ).matches ) return; // Telefony i tablety: przewijanie systemowe.
		var lenis = new window.Lenis( { lerp: 0.085, wheelMultiplier: 0.95, smoothWheel: true, anchors: { offset: -90 } } );
		window.atelierLenis = lenis;
		function raf( t ) { lenis.raf( t ); requestAnimationFrame( raf ); }
		requestAnimationFrame( raf );
		// Obszary z własnym przewijaniem nie są przejmowane.
		$$( '.wp-block-navigation__responsive-container, .atelier-consent, .atelier-gslider__thumbs, .atelier-testimonials__track' ).forEach( function ( el ) { el.setAttribute( 'data-lenis-prevent', '' ); } );
		// Lightbox i otwarte menu: wstrzymaj płynne przewijanie.
		new MutationObserver( function () {
			var lock = document.body.classList.contains( 'atelier-lb-open' ) || !! document.querySelector( '.wp-block-navigation__responsive-container.is-menu-open' );
			if ( lock ) lenis.stop(); else lenis.start();
		} ).observe( document.body, { attributes: true, subtree: true, attributeFilter: [ 'class' ] } );
	}

	/* ---------- Pokaz zdjęć na ekranie powitalnym ---------- */
	function initHero() {
		$$( '.atelier-hero' ).forEach( function ( hero ) {
			var slides = $$( '.atelier-hero__slide', hero );
			if ( slides.length < 2 ) return;
			var dots = $$( '.atelier-hero__dots button', hero );
			var pause = $( '.atelier-hero__pause', hero );
			var counter = $( '.atelier-hero__counter-current', hero );
			var ms = parseInt( hero.getAttribute( 'data-interval' ), 10 ) || 6000;
			var speed = parseInt( hero.getAttribute( 'data-speed' ), 10 ) || 1800;
			var autoplay = hero.getAttribute( 'data-autoplay' ) !== '0';
			var i = 0, timer = null, paused = reduceMotion || ! autoplay, hovered = false;
			hero.style.setProperty( '--interval', ms / 1000 + 's' );

			function show( n, dir ) {
				var target = ( n + slides.length ) % slides.length;
				if ( target === i ) return;
				dir = dir || ( target > i ? 1 : -1 );
				var old = slides[ i ];
				$$( '.is-leaving', hero ).forEach( function ( s ) { s.classList.remove( 'is-leaving' ); } );
				hero.classList.toggle( 'is-reverse', dir < 0 );
				void hero.offsetWidth; // Ustawienie pozycji startowej przed animacją.
				old.classList.remove( 'is-active' );
				old.classList.add( 'is-leaving' );
				old.setAttribute( 'aria-hidden', 'true' );
				window.setTimeout( function () { old.classList.remove( 'is-leaving' ); }, speed + 100 );
				if ( dots[ i ] ) dots[ i ].removeAttribute( 'aria-current' );
				i = target;
				var img = $( 'img', slides[ i ] );
				if ( img && img.loading === 'lazy' ) img.loading = 'eager';
				slides[ i ].classList.add( 'is-active' );
				slides[ i ].removeAttribute( 'aria-hidden' );
				if ( dots[ i ] ) {
					dots[ i ].setAttribute( 'aria-current', 'true' );
					var bar = dots[ i ].firstElementChild;
					if ( bar ) { bar.style.display = 'none'; void bar.offsetWidth; bar.style.display = ''; }
				}
				if ( counter ) counter.textContent = ( i < 9 ? '0' : '' ) + ( i + 1 );
				var next = $( 'img', slides[ ( i + 1 ) % slides.length ] );
				if ( next && next.loading === 'lazy' ) next.loading = 'eager';
			}
			function play() {
				stop();
				if ( ! paused && ! hovered ) timer = window.setInterval( function () { show( i + 1, 1 ); }, ms );
			}
			function stop() { if ( timer ) window.clearInterval( timer ); timer = null; }
			function setPaused( p ) {
				paused = p;
				hero.classList.toggle( 'is-paused', p );
				if ( pause ) {
					pause.setAttribute( 'aria-pressed', p ? 'true' : 'false' );
					pause.setAttribute( 'aria-label', pause.getAttribute( p ? 'data-label-play' : 'data-label-pause' ) );
				}
				play();
			}
			dots.forEach( function ( d, n ) {
				d.addEventListener( 'click', function () { show( n ); play(); } );
			} );
			var prev = $( '.atelier-hero__arrow--prev', hero ), nextBtn = $( '.atelier-hero__arrow--next', hero );
			if ( prev ) prev.addEventListener( 'click', function () { show( i - 1, -1 ); play(); } );
			if ( nextBtn ) nextBtn.addEventListener( 'click', function () { show( i + 1, 1 ); play(); } );
			if ( pause ) pause.addEventListener( 'click', function () { setPaused( ! paused ); } );
			if ( hero.getAttribute( 'data-pause-hover' ) === '1' ) {
				hero.addEventListener( 'mouseenter', function () { hovered = true; hero.classList.add( 'is-paused' ); stop(); } );
				hero.addEventListener( 'mouseleave', function () { hovered = false; hero.classList.toggle( 'is-paused', paused ); play(); } );
			}
			document.addEventListener( 'visibilitychange', function () { document.hidden ? stop() : play(); } );
			setPaused( paused );
			// Gesty na telefonie.
			var x0 = null;
			hero.addEventListener( 'touchstart', function ( e ) { x0 = e.touches[ 0 ].clientX; }, { passive: true } );
			hero.addEventListener( 'touchend', function ( e ) {
				if ( x0 === null ) return;
				var dx = e.changedTouches[ 0 ].clientX - x0;
				if ( Math.abs( dx ) > 50 ) { show( i + ( dx < 0 ? 1 : -1 ), dx < 0 ? 1 : -1 ); play(); }
				x0 = null;
			} );
		} );
	}

	/* ---------- Portfolio: filtrowanie i „Pokaż więcej” ---------- */
	function initPortfolio() {
		$$( '.atelier-portfolio' ).forEach( function ( root ) {
			var tiles = $$( '.atelier-tile', root );
			var links = $$( '.atelier-filter a', root );
			var more = $( '.atelier-portfolio__more button', root );
			var status = $( '.atelier-portfolio__status', root );
			var per = parseInt( root.getAttribute( 'data-per-page' ), 10 ) || 12;
			var shown = per;
			var filter = root.getAttribute( 'data-active' ) || '*';

			function apply( animate ) {
				var matching = tiles.filter( function ( t ) {
					return filter === '*' || ( ' ' + t.getAttribute( 'data-cats' ) + ' ' ).indexOf( ' ' + filter + ' ' ) > -1;
				} );
				tiles.forEach( function ( t ) {
					var idx = matching.indexOf( t );
					var hidden = idx === -1;
					var paged = ! hidden && idx >= shown;
					var wasHidden = t.classList.contains( 'is-hidden' ) || t.classList.contains( 'is-paged' );
					t.classList.toggle( 'is-hidden', hidden );
					t.classList.toggle( 'is-paged', paged );
					if ( animate && wasHidden && ! hidden && ! paged && ! reduceMotion ) {
						t.classList.remove( 'is-entering' ); void t.offsetWidth; t.classList.add( 'is-entering' );
					}
				} );
				if ( more ) more.hidden = matching.length <= shown;
				if ( status ) status.textContent = Math.min( shown, matching.length ) + ' / ' + matching.length;
				links.forEach( function ( a ) {
					if ( a.getAttribute( 'data-filter' ) === filter ) a.setAttribute( 'aria-current', 'true' );
					else a.removeAttribute( 'aria-current' );
				} );
			}
			links.forEach( function ( a ) {
				a.addEventListener( 'click', function ( e ) {
					if ( e.metaKey || e.ctrlKey ) return;
					e.preventDefault();
					filter = a.getAttribute( 'data-filter' );
					shown = per;
					apply( true );
					if ( window.history && history.replaceState ) {
						var url = new URL( window.location.href );
						if ( filter === '*' ) url.searchParams.delete( 'kategoria' ); else url.searchParams.set( 'kategoria', filter );
						history.replaceState( null, '', url );
					}
				} );
			} );
			if ( more ) more.addEventListener( 'click', function () {
				var firstNew = shown;
				shown += per;
				apply( true );
				var visible = tiles.filter( function ( t ) { return ! t.classList.contains( 'is-hidden' ) && ! t.classList.contains( 'is-paged' ); } );
				var target = visible[ firstNew ] && $( 'a', visible[ firstNew ] );
				if ( target ) target.focus( { preventScroll: true } );
			} );
			apply( false );
		} );
	}

	/* ---------- Karuzela opinii ---------- */
	function initSliders() {
		$$( '[data-slider]' ).forEach( function ( root ) {
			var track = $( '.atelier-testimonials__track', root );
			var prev = $( '.atelier-slider-nav__prev', root );
			var next = $( '.atelier-slider-nav__next', root );
			if ( ! track || ! prev || ! next ) return;
			// Krok = dokładnie jedna karta + rzeczywisty odstęp między kartami.
			function step() {
				var c = track.firstElementChild;
				if ( ! c ) return track.clientWidth;
				var gap = parseFloat( getComputedStyle( track ).columnGap ) || 0;
				return c.getBoundingClientRect().width + gap;
			}
			function update() {
				prev.disabled = track.scrollLeft < 8;
				next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
			}
			prev.addEventListener( 'click', function () { track.scrollBy( { left: -step(), behavior: reduceMotion ? 'auto' : 'smooth' } ); } );
			next.addEventListener( 'click', function () { track.scrollBy( { left: step(), behavior: reduceMotion ? 'auto' : 'smooth' } ); } );
			track.addEventListener( 'scroll', function () { window.requestAnimationFrame( update ); }, { passive: true } );
			track.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'ArrowRight' ) { e.preventDefault(); next.click(); }
				if ( e.key === 'ArrowLeft' ) { e.preventDefault(); prev.click(); }
			} );
			update();
		} );
	}

	/* ---------- Formularz kontaktowy ---------- */
	function initForms() {
		$$( '.atelier-form' ).forEach( function ( form ) {
			var started = Date.now();
			var check = form.querySelector( '[name="atelier_check"]' );
			var ret = form.querySelector( '[name="atelier_return"]' );
			var status = $( '.atelier-form__status', form );
			var button = $( 'button[type="submit"]', form );
			if ( ret ) ret.value = window.location.href;

			// Automatyczny wybór rodzaju sesji po przejściu z oferty (?rodzaj=…).
			var params = new URLSearchParams( window.location.search );
			var type = params.get( 'rodzaj' );
			var select = form.querySelector( '[name="type"]' );
			if ( type && select ) {
				Array.prototype.forEach.call( select.options, function ( o ) { if ( o.value === type ) select.value = type; } );
			}
			if ( params.get( 'wyslano' ) ) {
				form.classList.add( 'is-sent' );
				status.textContent = status.getAttribute( 'data-success' );
			} else if ( params.get( 'blad' ) ) {
				status.classList.add( 'is-error' );
				status.textContent = 'Nie udało się wysłać wiadomości. Sprawdź pola formularza i spróbuj ponownie.';
			}

			function token() { return 'ok-' + started + '-' + ( Date.now() - started ); }
			function setError( name, msg ) {
				var field = form.querySelector( '[name="' + name + '"]' );
				var err = document.getElementById( 'af-' + name + '-error' );
				if ( field ) { if ( msg ) field.setAttribute( 'aria-invalid', 'true' ); else field.removeAttribute( 'aria-invalid' ); }
				if ( err ) { err.textContent = msg || ''; err.hidden = ! msg; }
			}
			function validate() {
				var errors = {};
				var v = function ( n ) { var f = form.querySelector( '[name="' + n + '"]' ); return f ? f.value.trim() : ''; };
				if ( v( 'name' ).length < 2 ) errors.name = 'Podaj imię i nazwisko.';
				if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( v( 'email' ) ) ) errors.email = 'Podaj poprawny adres e-mail.';
				if ( v( 'phone' ) && ! /^[0-9+()\s.\-]{6,30}$/.test( v( 'phone' ) ) ) errors.phone = 'Numer telefonu może zawierać tylko cyfry, spacje i znak +.';
				if ( ! v( 'type' ) ) errors.type = 'Wybierz rodzaj sesji.';
				if ( v( 'message' ).length < 10 ) errors.message = 'Napisz kilka słów o swoich planach (min. 10 znaków).';
				if ( ! form.querySelector( '[name="consent"]' ).checked ) errors.consent = 'Zgoda jest wymagana, aby można było odpowiedzieć na wiadomość.';
				return errors;
			}
			function showErrors( errors ) {
				[ 'name', 'email', 'phone', 'type', 'date', 'venue', 'message', 'consent' ].forEach( function ( n ) { setError( n, errors[ n ] ); } );
				var first = Object.keys( errors )[ 0 ];
				if ( first ) { var f = form.querySelector( '[name="' + first + '"]' ); if ( f ) f.focus(); }
			}
			form.addEventListener( 'input', function ( e ) {
				if ( e.target.getAttribute( 'aria-invalid' ) ) setError( e.target.name, '' );
			} );
			form.addEventListener( 'submit', function ( e ) {
				if ( check ) check.value = token();
				var errors = validate();
				if ( Object.keys( errors ).length ) { e.preventDefault(); showErrors( errors ); return; }
				if ( ! window.fetch || ! window.FormData ) return; // Klasyczna wysyłka.
				e.preventDefault();
				button.disabled = true;
				status.classList.remove( 'is-error' );
				status.textContent = 'Wysyłanie…';
				fetch( form.getAttribute( 'data-endpoint' ), { method: 'POST', body: new FormData( form ), credentials: 'omit' } )
					.then( function ( r ) { return r.json().then( function ( data ) { return { ok: r.ok, data: data }; } ); } )
					.then( function ( res ) {
						if ( res.ok && res.data && res.data.ok ) {
							form.classList.add( 'is-sent' );
							status.textContent = res.data.message || status.getAttribute( 'data-success' );
							status.focus();
							if ( window.gtag ) window.gtag( 'event', 'generate_lead', { form: 'kontakt' } );
						} else {
							status.classList.add( 'is-error' );
							status.textContent = ( res.data && res.data.message ) || 'Nie udało się wysłać wiadomości.';
							if ( res.data && res.data.errors ) showErrors( res.data.errors );
							if ( window.turnstile ) window.turnstile.reset();
						}
					} )
					.catch( function () {
						// Problem z siecią lub REST API — wysyłka klasyczna.
						form.submit();
					} )
					.finally( function () { button.disabled = false; } );
			} );
		} );
	}

	/* ---------- Zgody cookies + Google Analytics 4 ---------- */
	var CONSENT_COOKIE = 'atelier_consent';
	function readConsent() {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + CONSENT_COOKIE + '=([^;]*)' ) );
		if ( ! m ) return null;
		try { return JSON.parse( decodeURIComponent( m[ 1 ] ) ); } catch ( e ) { return null; }
	}
	function writeConsent( c ) {
		c.t = Date.now();
		document.cookie = CONSENT_COOKIE + '=' + encodeURIComponent( JSON.stringify( c ) ) + '; Max-Age=' + 60 * 60 * 24 * 365 + '; Path=/; SameSite=Lax' + ( location.protocol === 'https:' ? '; Secure' : '' );
	}
	function loadGA( id ) {
		if ( ! id || window.atelierGA ) return;
		window.atelierGA = true;
		window.dataLayer = window.dataLayer || [];
		window.gtag = function () { window.dataLayer.push( arguments ); };
		window.gtag( 'consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' } );
		window.gtag( 'consent', 'update', { analytics_storage: 'granted' } );
		window.gtag( 'js', new Date() );
		window.gtag( 'config', id, { anonymize_ip: true } );
		var s = document.createElement( 'script' );
		s.async = true;
		s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent( id );
		document.head.appendChild( s );
	}
	function applyConsent( c, banner ) {
		if ( ! c ) return;
		if ( c.analytics && banner ) loadGA( banner.getAttribute( 'data-ga' ) );
		if ( c.marketing ) {
			$$( '[data-consent="marketing"]' ).forEach( function ( box ) {
				var tpl = $( 'template', box );
				if ( tpl && ! box.getAttribute( 'data-loaded' ) ) {
					box.setAttribute( 'data-loaded', '1' );
					var note = $( '.atelier-consent-note', box );
					if ( note ) note.remove();
					box.appendChild( document.importNode( tpl.content, true ) );
				}
			} );
		}
	}
	function initConsent() {
		var banner = document.getElementById( 'atelier-consent' );
		if ( ! banner ) return;
		var prefs = $( '.atelier-consent__prefs', banner );
		var saveBtn = $( '[data-consent-action="save"]', banner );
		var custBtn = $( '[data-consent-action="customize"]', banner );
		var current = readConsent();
		if ( current && String( current.v ) === banner.getAttribute( 'data-version' ) ) {
			applyConsent( current, banner );
		} else {
			banner.hidden = false;
		}
		function close( c ) {
			c.v = banner.getAttribute( 'data-version' );
			writeConsent( c );
			applyConsent( c, banner );
			banner.hidden = true;
			if ( c.analytics === false && window.atelierGA ) {
				// Wycofanie zgody: przeładowanie usuwa skrypt GA z bieżącej strony.
				window.location.reload();
			}
		}
		banner.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-consent-action]' );
			if ( ! btn ) return;
			var action = btn.getAttribute( 'data-consent-action' );
			if ( action === 'accept' ) close( { analytics: true, marketing: true } );
			if ( action === 'reject' ) close( { analytics: false, marketing: false } );
			if ( action === 'customize' ) {
				prefs.hidden = false; saveBtn.hidden = false; custBtn.hidden = true;
				var c = readConsent() || {};
				$$( 'input[name]', prefs ).forEach( function ( i ) { i.checked = !! c[ i.name ]; } );
				var first = $( 'input[name]', prefs ); if ( first ) first.focus();
			}
			if ( action === 'save' ) {
				var choice = { analytics: false, marketing: false };
				$$( 'input[name]', prefs ).forEach( function ( i ) { choice[ i.name ] = i.checked; } );
				close( choice );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-consent-open]' ) ) {
				e.preventDefault();
				banner.hidden = false;
				custBtn.click();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && ! banner.hidden && readConsent() ) banner.hidden = true;
		} );
	}

	/* ---------- Przyklejony przycisk „Zapytaj o termin” (telefon) ----------
	   Widoczny po przewinięciu pierwszego ekranu; chowa się, gdy na ekranie jest formularz,
	   zaproszenie do kontaktu lub stopka, a także przy otwartym banerze cookies i menu. */
	function initStickyCta() {
		var bar = document.getElementById( 'atelier-sticky-cta' );
		if ( ! bar ) return;
		var link = $( 'a', bar );
		var consent = document.getElementById( 'atelier-consent' );
		var visibleTargets = [], ticking = false;
		bar.hidden = false;
		if ( 'IntersectionObserver' in window ) {
			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( en ) {
					var i = visibleTargets.indexOf( en.target );
					if ( en.isIntersecting && i < 0 ) visibleTargets.push( en.target );
					if ( ! en.isIntersecting && i > -1 ) visibleTargets.splice( i, 1 );
				} );
				update();
			} );
			$$( '.atelier-form, .atelier-footer, .atelier-story-cta' ).forEach( function ( el ) { io.observe( el ); } );
		}
		function update() {
			ticking = false;
			var menuOpen = !! $( '.wp-block-navigation__responsive-container.is-menu-open' );
			var show = window.scrollY > window.innerHeight * 0.6 && ! visibleTargets.length && ! menuOpen && ! ( consent && ! consent.hidden );
			bar.classList.toggle( 'is-visible', show );
			bar.setAttribute( 'aria-hidden', show ? 'false' : 'true' );
			if ( link ) link.tabIndex = show ? 0 : -1;
		}
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) { window.requestAnimationFrame( update ); ticking = true; }
		}, { passive: true } );
		window.addEventListener( 'resize', update );
		document.addEventListener( 'click', function () { setTimeout( update, 60 ); } );
		update();
	}

	/* ---------- Do góry ---------- */
	function initToTop() {
		document.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( 'a.atelier-to-top' );
			if ( ! a ) return;
			e.preventDefault();
			if ( window.atelierLenis ) window.atelierLenis.scrollTo( 0 ); else window.scrollTo( { top: 0, behavior: reduceMotion ? 'auto' : 'smooth' } );
		} );
	}

	/* ---------- Ochrona zdjęć (prawy przycisk, przeciąganie, przytrzymanie na telefonie) ---------- */
	function initProtect() {
		var cfg = window.atelierProtect;
		if ( ! cfg ) return;
		var PROTECTED = 'img, picture, svg image, .atelier-fig, .atelier-tile, .atelier-hero, .atelier-story-hero, .atelier-lb__stage, .wp-block-cover, .wp-block-image, .wp-block-gallery, .atelier-story-card__media, .atelier-service__media, .wp-block-post-featured-image';
		var toast = null, timer = null;
		function notify( x, y ) {
			if ( ! cfg.message ) return;
			if ( ! toast ) {
				toast = document.createElement( 'div' );
				toast.className = 'atelier-protect-toast';
				toast.setAttribute( 'role', 'status' );
				document.body.appendChild( toast );
			}
			toast.textContent = cfg.message;
			toast.style.left = Math.min( x, window.innerWidth - 300 ) + 'px';
			toast.style.top = Math.max( 10, y - 50 ) + 'px';
			toast.classList.add( 'is-visible' );
			clearTimeout( timer );
			timer = setTimeout( function () { toast.classList.remove( 'is-visible' ); }, 2200 );
		}
		document.addEventListener( 'contextmenu', function ( e ) {
			if ( e.target.closest && e.target.closest( PROTECTED ) ) {
				e.preventDefault();
				notify( e.clientX, e.clientY );
			}
		} );
		document.addEventListener( 'dragstart', function ( e ) {
			if ( e.target.tagName === 'IMG' || ( e.target.closest && e.target.closest( PROTECTED ) ) ) e.preventDefault();
		} );
	}

	/* ---------- Dzień ślubu w rozdziałach ---------- */
	function initChapters() {
		var sec = $( '.atelier-chapters' );
		if ( ! sec || reduceMotion || ! window.requestAnimationFrame ) return;
		var figs = $$( '.atelier-chapter', sec );
		if ( figs.length < 2 ) return;
		sec.classList.add( 'is-pinned' );
		var ticking = false;
		function update() {
			ticking = false;
			var r = sec.getBoundingClientRect();
			var total = r.height - window.innerHeight;
			var p = total > 0 ? Math.min( 1, Math.max( 0, -r.top / total ) ) : 0;
			var pos = p * ( figs.length - 1 );
			figs.forEach( function ( f, i ) {
				if ( i === 0 ) { f.classList.toggle( 'is-on', pos < 0.5 ); return; }
				var local = Math.min( 1, Math.max( 0, pos - ( i - 1 ) ) );
				f.style.setProperty( '--clip', ( ( 1 - local ) * 100 ).toFixed( 2 ) + '%' );
				f.classList.toggle( 'is-on', pos >= i - 0.5 && pos < i + 0.5 );
			} );
		}
		function onScroll() { if ( ! ticking ) { ticking = true; window.requestAnimationFrame( update ); } }
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll );
		update();
	}

	/* ---------- Zdjęcie „wywołuje się” jak odbitka ---------- */
	function initDevelop() {
		var motion = window.atelierMotion || {};
		var hero = $( '.atelier-story-hero:not(.is-plain)' );
		if ( ! hero || ! motion.develop || reduceMotion ) return;
		hero.classList.add( 'atelier-develop' );
		window.setTimeout( function () { hero.classList.add( 'is-developed' ); }, 250 );
	}

	/* ---------- Cytat rozjaśnia się słowo po słowie ---------- */
	function initQuoteWords() {
		var motion = window.atelierMotion || {};
		var q = $( '.atelier-quote-cover .wp-block-pullquote p' );
		if ( ! q || ! motion.quoteWords || reduceMotion || q.querySelector( '.atelier-qw' ) ) return;
		var words = q.textContent.trim().split( /\s+/ );
		q.setAttribute( 'aria-label', q.textContent.trim() );
		q.textContent = '';
		var spans = words.map( function ( w, i ) {
			var s = document.createElement( 'span' );
			s.className = 'atelier-qw';
			s.setAttribute( 'aria-hidden', 'true' );
			s.textContent = w;
			q.appendChild( s );
			if ( i < words.length - 1 ) q.appendChild( document.createTextNode( ' ' ) );
			return s;
		} );
		var cover = q.closest( '.atelier-quote-cover' );
		var ticking = false;
		function update() {
			ticking = false;
			var r = cover.getBoundingClientRect();
			var vh = window.innerHeight;
			var p = Math.min( 1, Math.max( 0, ( vh - r.top - vh * 0.15 ) / ( r.height * 0.5 + vh * 0.2 ) ) );
			var lit = Math.round( p * spans.length );
			spans.forEach( function ( s, i ) { s.classList.toggle( 'is-lit', i < lit ); } );
		}
		function onScroll() { if ( ! ticking ) { ticking = true; window.requestAnimationFrame( update ); } }
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll );
		update();
	}

	function boot() {
		initSmooth();
		initHeader();
		initWords();
		initReveal();
		initParallax();
		initHeroScroll();
		adminMotionNotice();
		initHero();
		initPortfolio();
		initSliders();
		initForms();
		initConsent();
		initStickyCta();
		initChapters();
		initDevelop();
		initQuoteWords();
		initToTop();
		initProtect();
	}
	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', boot ); else boot();
} )();
