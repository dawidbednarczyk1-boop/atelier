/**
 * Atelier — menedżer galerii w kokpicie.
 * Masowe wgrywanie (przeciągnij i upuść), sortowanie, układy, wyróżnienia, okładka, bloki tekstu.
 */
( function ( $, wp, cfg ) {
	'use strict';

	var t = cfg.i18n;
	var uid = 0;

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function GalleryManager( root ) {
		this.$root = $( root );
		this.$list = this.$root.find( '.atelier-gm__list' );
		this.$input = this.$root.find( '.atelier-gm__input' );
		this.items = [];
		this.selected = {};
		this.lastClicked = null;
		this.postId = parseInt( this.$root.data( 'post' ), 10 ) || 0;

		var data = [];
		try {
			data = JSON.parse( this.$root.find( '.atelier-gm__data' ).text() || '[]' );
		} catch ( e ) {}
		data.forEach( function ( item ) {
			item.key = ++uid;
			this.items.push( item );
		}, this );

		this.bind();
		this.render();
		this.initUploader();
	}

	GalleryManager.prototype = {
		bind: function () {
			var self = this;

			this.$root.on( 'click', '.atelier-gm__add', function () {
				self.openMedia();
			} );
			this.$root.on( 'click', '.atelier-gm__add-text', function () {
				self.items.push( { key: ++uid, type: 'text', title: '', text: '' } );
				self.render();
				self.$list.find( 'li' ).last().find( 'input' ).trigger( 'focus' );
			} );
			this.$root.on( 'change', '.atelier-gm__sort', function () {
				var mode = this.value;
				this.value = '';
				if ( mode ) {
					self.sort( mode );
				}
			} );

			// Pola wewnątrz kafelków.
			this.$list.on( 'change', '.atelier-gm__layout', function () {
				self.get( this ).layout = this.value;
				self.save();
				$( this ).closest( 'li' ).attr( 'data-layout', this.value );
			} );
			this.$list.on( 'input', '.atelier-gm__caption, .atelier-gm__t-title, .atelier-gm__t-text', function () {
				var item = self.get( this );
				var field = $( this ).data( 'field' );
				item[ field ] = this.value;
				self.save();
			} );
			this.$list.on( 'click', '.atelier-gm__star', function ( e ) {
				e.stopPropagation();
				var item = self.get( this );
				item.featured = item.featured ? 0 : 1;
				$( this ).toggleClass( 'is-on', !! item.featured ).attr( 'aria-pressed', item.featured ? 'true' : 'false' );
				self.save();
			} );
			this.$list.on( 'click', '.atelier-gm__cover', function ( e ) {
				e.stopPropagation();
				self.setCover( self.get( this ).id );
			} );
			this.$list.on( 'click', '.atelier-gm__remove', function ( e ) {
				e.stopPropagation();
				var key = $( this ).closest( 'li' ).data( 'key' );
				self.items = self.items.filter( function ( i ) {
					return i.key !== key;
				} );
				delete self.selected[ key ];
				self.render();
			} );
			this.$list.on( 'click', '.atelier-gm__thumb', function ( e ) {
				self.toggleSelect( $( this ).closest( 'li' ).data( 'key' ), e.shiftKey );
			} );
			this.$list.on( 'keydown', '.atelier-gm__thumb', function ( e ) {
				if ( e.key === ' ' || e.key === 'Enter' ) {
					e.preventDefault();
					self.toggleSelect( $( this ).closest( 'li' ).data( 'key' ), e.shiftKey );
				}
				// Przesuwanie klawiaturą: Alt + strzałki.
				if ( e.altKey && ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) ) {
					e.preventDefault();
					self.move( $( this ).closest( 'li' ).data( 'key' ), e.key === 'ArrowLeft' ? -1 : 1 );
				}
			} );

			// Operacje zbiorcze.
			this.$root.on( 'change', '.atelier-gm__bulk-layout', function () {
				var v = this.value;
				this.value = '';
				if ( ! v ) {
					return;
				}
				self.eachSelected( function ( item ) {
					if ( item.type === 'image' ) {
						item.layout = v;
					}
				} );
				self.render();
			} );
			this.$root.on( 'click', '.atelier-gm__bulk-feature', function () {
				var anyOff = false;
				self.eachSelected( function ( i ) {
					if ( i.type === 'image' && ! i.featured ) {
						anyOff = true;
					}
				} );
				self.eachSelected( function ( i ) {
					if ( i.type === 'image' ) {
						i.featured = anyOff ? 1 : 0;
					}
				} );
				self.render();
			} );
			this.$root.on( 'click', '.atelier-gm__bulk-remove', function () {
				if ( ! window.confirm( t.confirmDel ) ) {
					return;
				}
				self.items = self.items.filter( function ( i ) {
					return ! self.selected[ i.key ];
				} );
				self.selected = {};
				self.render();
			} );
			this.$root.on( 'click', '.atelier-gm__bulk-clear', function () {
				self.selected = {};
				self.render();
			} );

			this.$list.sortable( {
				items: '> li',
				tolerance: 'pointer',
				cursor: 'grabbing',
				placeholder: 'atelier-gm__placeholder',
				forcePlaceholderSize: true,
				cancel: 'input,textarea,select,button',
				update: function () {
					var map = {};
					self.items.forEach( function ( i ) {
						map[ i.key ] = i;
					} );
					self.items = self.$list.children( 'li' ).map( function () {
						return map[ $( this ).data( 'key' ) ];
					} ).get();
					self.save();
				},
			} );
		},

		get: function ( el ) {
			var key = $( el ).closest( 'li' ).data( 'key' );
			for ( var i = 0; i < this.items.length; i++ ) {
				if ( this.items[ i ].key === key ) {
					return this.items[ i ];
				}
			}
			return {};
		},

		move: function ( key, dir ) {
			var idx = -1;
			this.items.forEach( function ( it, i ) {
				if ( it.key === key ) {
					idx = i;
				}
			} );
			var to = idx + dir;
			if ( idx < 0 || to < 0 || to >= this.items.length ) {
				return;
			}
			var tmp = this.items[ to ];
			this.items[ to ] = this.items[ idx ];
			this.items[ idx ] = tmp;
			this.render();
			this.$list.find( 'li[data-key="' + key + '"] .atelier-gm__thumb' ).trigger( 'focus' );
		},

		eachSelected: function ( fn ) {
			var self = this;
			this.items.forEach( function ( i ) {
				if ( self.selected[ i.key ] ) {
					fn( i );
				}
			} );
		},

		toggleSelect: function ( key, range ) {
			var self = this;
			if ( range && this.lastClicked !== null ) {
				var keys = this.items.map( function ( i ) {
					return i.key;
				} );
				var a = keys.indexOf( this.lastClicked );
				var b = keys.indexOf( key );
				var from = Math.min( a, b ),
					to = Math.max( a, b );
				for ( var i = from; i <= to; i++ ) {
					self.selected[ keys[ i ] ] = true;
				}
			} else if ( this.selected[ key ] ) {
				delete this.selected[ key ];
			} else {
				this.selected[ key ] = true;
			}
			this.lastClicked = key;
			this.renderSelection();
		},

		renderSelection: function () {
			var self = this;
			var n = Object.keys( this.selected ).length;
			this.$list.children( 'li' ).each( function () {
				var on = !! self.selected[ $( this ).data( 'key' ) ];
				$( this ).toggleClass( 'is-selected', on ).find( '.atelier-gm__thumb' ).attr( 'aria-pressed', on ? 'true' : 'false' );
			} );
			this.$root.find( '.atelier-gm__bulk' ).prop( 'hidden', n === 0 );
			this.$root.find( '.atelier-gm__bulk-count' ).text( t.selected + ' ' + n );
		},

		coverId: function () {
			try {
				if ( wp.data && wp.data.select( 'core/editor' ) ) {
					return wp.data.select( 'core/editor' ).getEditedPostAttribute( 'featured_media' ) || 0;
				}
			} catch ( e ) {}
			return parseInt( $( '#_thumbnail_id' ).val(), 10 ) || 0;
		},

		setCover: function ( id ) {
			try {
				if ( wp.data && wp.data.dispatch( 'core/editor' ) ) {
					wp.data.dispatch( 'core/editor' ).editPost( { featured_media: id } );
					this.render();
					return;
				}
			} catch ( e ) {}
			if ( wp.media && wp.media.featuredImage ) {
				wp.media.featuredImage.set( id );
			}
			this.render();
		},

		render: function () {
			var self = this;
			var cover = this.coverId();
			var html = '';
			var photos = 0,
				texts = 0;

			this.items.forEach( function ( item ) {
				if ( item.type === 'text' ) {
					texts++;
					html +=
						'<li class="atelier-gm__item atelier-gm__item--text" data-key="' + item.key + '">' +
						'<div class="atelier-gm__thumb atelier-gm__thumb--text" tabindex="0" role="button" aria-pressed="false"><span class="dashicons dashicons-editor-paragraph"></span></div>' +
						'<input type="text" class="atelier-gm__t-title" data-field="title" placeholder="' + esc( t.textTitle ) + '" value="' + esc( item.title ) + '" aria-label="' + esc( t.textTitle ) + '">' +
						'<textarea class="atelier-gm__t-text" data-field="text" rows="3" placeholder="' + esc( t.textBody ) + '" aria-label="' + esc( t.textBody ) + '">' + esc( item.text ) + '</textarea>' +
						'<button type="button" class="atelier-gm__remove" aria-label="' + esc( t.remove ) + '">×</button>' +
						'</li>';
					return;
				}
				photos++;
				var ratio = item.w && item.h ? item.w / item.h : 1.5;
				var orient = ratio < 0.95 ? 'portrait' : 'landscape';
				var uploading = ! item.id;
				var options = '';
				Object.keys( cfg.layouts ).forEach( function ( k ) {
					options += '<option value="' + k + '"' + ( item.layout === k ? ' selected' : '' ) + '>' + esc( cfg.layouts[ k ] ) + '</option>';
				} );
				html +=
					'<li class="atelier-gm__item atelier-gm__item--' + orient + ( uploading ? ' is-uploading' : '' ) + ( self.selected[ item.key ] ? ' is-selected' : '' ) + '" data-key="' + item.key + '" data-layout="' + esc( item.layout || 'auto' ) + '" style="--r:' + ratio.toFixed( 3 ) + '">' +
					'<div class="atelier-gm__thumb" tabindex="0" role="button" aria-pressed="' + ( self.selected[ item.key ] ? 'true' : 'false' ) + '" title="' + esc( item.filename || '' ) + '">' +
					( item.thumb ? '<img src="' + esc( item.thumb ) + '" alt="" loading="lazy" draggable="false">' : '<span class="atelier-gm__spinner" style="--p:' + ( item.percent || 0 ) + '%"></span>' ) +
					( item.id && item.id === cover ? '<span class="atelier-gm__badge">' + esc( t.isCover ) + '</span>' : '' ) +
					( item.id && ! item.alt ? '<span class="atelier-gm__noalt" title="' + esc( t.noAlt ) + '">ALT</span>' : '' ) +
					'<span class="atelier-gm__orient" title="' + esc( orient === 'portrait' ? t.portrait : t.landscape ) + '"></span>' +
					'</div>' +
					'<div class="atelier-gm__actions">' +
					'<button type="button" class="atelier-gm__star' + ( item.featured ? ' is-on' : '' ) + '" aria-pressed="' + ( item.featured ? 'true' : 'false' ) + '" title="' + esc( t.feature ) + '" aria-label="' + esc( t.feature ) + '">★</button>' +
					'<button type="button" class="atelier-gm__cover dashicons dashicons-format-image" title="' + esc( t.cover ) + '" aria-label="' + esc( t.cover ) + '"></button>' +
					'<button type="button" class="atelier-gm__remove" title="' + esc( t.remove ) + '" aria-label="' + esc( t.remove ) + '">×</button>' +
					'</div>' +
					'<select class="atelier-gm__layout" aria-label="' + esc( t.layout ) + '">' + options + '</select>' +
					'<input type="text" class="atelier-gm__caption" data-field="caption" value="' + esc( item.caption ) + '" placeholder="' + esc( t.caption ) + '" aria-label="' + esc( t.caption ) + '">' +
					'</li>';
			} );

			this.$list.html( html );
			this.$root.toggleClass( 'is-empty', this.items.length === 0 );
			this.$root.find( '.atelier-gm__count' ).text( photos + ' ' + t.photos + ( texts ? ' · ' + texts + ' ' + t.texts : '' ) );
			this.renderSelection();
			this.save();
			if ( this.uploader && this.uploader.refresh ) {
				this.uploader.refresh();
			}
		},

		save: function () {
			var out = this.items
				.filter( function ( i ) {
					return i.type === 'text' || i.id;
				} )
				.map( function ( i ) {
					return i.type === 'text'
						? { type: 'text', title: i.title || '', text: i.text || '' }
						: { type: 'image', id: i.id, layout: i.layout || 'auto', caption: i.caption || '', featured: i.featured ? 1 : 0 };
				} );
			var json = JSON.stringify( out );
			if ( this.$input.val() !== json ) {
				this.$input.val( json ).trigger( 'change' );
				this.markDirty();
			}
		},

		// Poinformuj edytor blokowy, że są niezapisane zmiany (aktywuje przycisk „Zapisz/Aktualizuj”).
		markDirty: function () {
			if ( ! this.ready ) {
				this.ready = true;
				return;
			}
			try {
				var ed = wp.data && wp.data.dispatch( 'core/editor' );
				if ( ed && ed.editPost ) {
					var sel = wp.data.select( 'core/editor' );
					var meta = sel.getEditedPostAttribute( 'meta' ) || {};
					ed.editPost( { meta: Object.assign( {}, meta, { _atelier_gallery_rev: String( Date.now() ) } ) } );
				}
			} catch ( e ) {}
		},

		fromAttachment: function ( a ) {
			var sizes = a.sizes || {};
			var thumb = ( sizes.medium || sizes.large || sizes.full || {} ).url || a.url || '';
			return {
				id: a.id,
				thumb: thumb,
				w: a.width,
				h: a.height,
				filename: a.filename,
				alt: a.alt || '',
				layout: 'auto',
				caption: '',
				featured: 0,
				type: 'image',
			};
		},

		openMedia: function () {
			var self = this;
			if ( ! this.frame ) {
				this.frame = wp.media( {
					title: t.title,
					button: { text: t.button },
					library: { type: 'image' },
					multiple: 'add',
				} );
				this.frame.on( 'select', function () {
					self.frame.state().get( 'selection' ).each( function ( att ) {
						var item = self.fromAttachment( att.toJSON() );
						item.key = ++uid;
						self.items.push( item );
					} );
					self.frame.state().get( 'selection' ).reset();
					self.render();
				} );
			}
			this.frame.open();
		},

		initUploader: function () {
			var self = this;
			if ( ! wp.Uploader ) {
				return;
			}
			var $drop = this.$root.find( '.atelier-gm__drop' );
			var $progress = this.$root.find( '.atelier-gm__progress' );
			var pending = {};
			var total = 0,
				done = 0;

			var uploader = new wp.Uploader( {
				container: $drop,
				dropzone: $drop,
				browser: this.$root.find( '.atelier-gm__upload' ),
				params: { post_id: this.postId },
				plupload: { filters: { mime_types: [ { title: 'Images', extensions: 'jpg,jpeg,png,webp,avif,heic' } ] } },
				added: function ( attachment ) {
					var item = { key: ++uid, type: 'image', id: 0, thumb: '', w: 3, h: 2, layout: 'auto', caption: '', featured: 0, percent: 0 };
					pending[ attachment.cid ] = item;
					self.items.push( item );
					total++;
					self.renderSoon();
				},
				progress: function ( attachment ) {
					var item = pending[ attachment.cid ];
					if ( item ) {
						item.percent = attachment.get( 'percent' );
						self.$list.find( 'li[data-key="' + item.key + '"] .atelier-gm__spinner' ).css( '--p', item.percent + '%' );
					}
					$progress.prop( 'hidden', false );
					$progress.find( '.atelier-gm__progress-bar' ).css( 'width', ( total ? ( done / total ) * 100 : 0 ) + '%' );
					$progress.find( '.atelier-gm__progress-text' ).text( t.uploading + ' ' + ( done + 1 ) + ' / ' + total );
				},
				success: function ( attachment ) {
					var item = pending[ attachment.cid ];
					done++;
					if ( item ) {
						$.extend( item, self.fromAttachment( attachment.toJSON() ), { key: item.key } );
						delete pending[ attachment.cid ];
					}
					self.renderSoon();
					if ( done >= total ) {
						$progress.prop( 'hidden', true );
						total = done = 0;
					}
				},
				error: function ( message, data, file ) {
					done++;
					if ( file && file.attachment ) {
						var item = pending[ file.attachment.cid ];
						if ( item ) {
							self.items = self.items.filter( function ( i ) {
								return i !== item;
							} );
						}
					}
					window.console && console.warn( message );
					self.renderSoon();
				},
			} );

			$drop.on( 'dragenter dragover', function () {
				$drop.addClass( 'is-dragover' );
			} ).on( 'dragleave drop', function () {
				$drop.removeClass( 'is-dragover' );
			} );
			this.uploader = uploader;
			// Klik w pusty obszar = wybór plików.
			this.$root.on( 'click', '.atelier-gm__empty', function () {
				self.$root.find( '.atelier-gm__upload' ).trigger( 'click' );
			} );
		},

		renderSoon: function () {
			var self = this;
			clearTimeout( this._t );
			this._t = setTimeout( function () {
				self.render();
			}, 120 );
		},

		sort: function ( mode ) {
			var self = this;
			if ( mode === 'reverse' ) {
				this.items.reverse();
				this.render();
				return;
			}
			var ids = this.items.filter( function ( i ) {
				return i.id;
			} ).map( function ( i ) {
				return i.id;
			} );
			$.post( cfg.ajax, { action: 'atelier_gallery_info', nonce: cfg.nonce, ids: ids } ).done( function ( res ) {
				if ( ! res || ! res.success ) {
					return;
				}
				var info = res.data;
				// Bloki tekstu zostają „przyklejone” do zdjęcia, które je poprzedzało.
				var groups = [],
					current = null;
				self.items.forEach( function ( i ) {
					if ( i.type === 'image' ) {
						current = { img: i, tail: [] };
						groups.push( current );
					} else if ( current ) {
						current.tail.push( i );
					} else {
						groups.push( { img: null, tail: [ i ] } );
					}
				} );
				var head = groups.filter( function ( g ) {
					return ! g.img;
				} );
				var body = groups.filter( function ( g ) {
					return g.img;
				} );
				body.sort( function ( a, b ) {
					var A = info[ a.img.id ] || {},
						B = info[ b.img.id ] || {};
					if ( mode === 'taken' && ( A.taken || B.taken ) && A.taken !== B.taken ) {
						return ( A.taken || 0 ) - ( B.taken || 0 );
					}
					return String( A.filename || '' ).localeCompare( String( B.filename || '' ), undefined, { numeric: true } );
				} );
				var out = [];
				head.concat( body ).forEach( function ( g ) {
					if ( g.img ) {
						out.push( g.img );
					}
					out = out.concat( g.tail );
				} );
				self.items = out;
				self.render();
			} );
		},
	};

	$( function () {
		$( '.atelier-gm' ).each( function () {
			this.atelierGM = new GalleryManager( this );
		} );
		// Odśwież znacznik okładki po zmianie zdjęcia wyróżniającego w edytorze blokowym.
		if ( wp.data && wp.data.subscribe ) {
			var last = null;
			wp.data.subscribe( function () {
				try {
					var id = wp.data.select( 'core/editor' ).getEditedPostAttribute( 'featured_media' );
					if ( id !== last ) {
						last = id;
						$( '.atelier-gm' ).each( function () {
							if ( this.atelierGM ) {
								this.atelierGM.render();
							}
						} );
					}
				} catch ( e ) {}
			} );
		}
	} );
} )( jQuery, window.wp, window.atelierGM );
