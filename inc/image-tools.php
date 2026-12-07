<?php
/**
 * Jakość miniatur: rozdzielczość pobieranych wersji, diagnostyka serwera, odświeżanie miniatur.
 *
 * Miniatury (zdjęcia w galerii, kafelki portfolio, karty historii) to pomniejszone kopie tworzone
 * przez WordPress przy wgrywaniu. Zmiana jakości/formatu działa dla NOWYCH plików — dla już wgranych
 * trzeba je odświeżyć przyciskiem w Ustawienia strony → Zdjęcia i wydajność.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Przeskalowanie atrybutu sizes wg ustawienia „Ostrość miniatur”.
 * standard = dokładnie wg układu; high = ×1,5 (przeglądarka pobiera większy plik); max = pełna szerokość ekranu.
 *
 * @param string $sizes Atrybut sizes.
 */
function atelier_scale_sizes( $sizes ) {
	$level = atelier_option( 'thumb_sharpness', 'high' );
	if ( 'max' === $level ) {
		return '100vw';
	}
	if ( 'high' !== $level || ! $sizes ) {
		return $sizes;
	}
	return preg_replace_callback(
		'/(?<![\w-])(\d+(?:\.\d+)?)(vw|px)(?=\s*(?:,|$))/',
		static function ( $m ) {
			$v = (float) $m[1] * 1.5;
			return 'vw' === $m[2] ? min( 100, round( $v ) ) . 'vw' : round( $v ) . 'px';
		},
		$sizes
	);
}

add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr ) {
		if ( ! is_admin() && ! empty( $attr['sizes'] ) && ! empty( $attr['class'] ) && false === strpos( (string) $attr['class'], 'avatar' ) ) {
			$attr['sizes'] = atelier_scale_sizes( $attr['sizes'] );
		}
		return $attr;
	},
	20
);

/**
 * Informacje o obsłudze zdjęć na serwerze.
 */
function atelier_image_diagnostics() {
	$editor = _wp_image_editor_choose( array( 'mime_type' => 'image/jpeg' ) );
	$ids    = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'posts_per_page' => 400, 'fields' => 'ids' ) );
	$miss   = 0;
	foreach ( $ids as $id ) {
		$meta = wp_get_attachment_metadata( $id );
		if ( ! empty( $meta['width'] ) && $meta['width'] > 1100 && empty( $meta['sizes']['atelier-l'] ) && empty( $meta['sizes']['atelier-m'] ) ) {
			++$miss;
		}
	}
	return array(
		'editor'  => $editor ? $editor : '—',
		'webp'    => wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ),
		'avif'    => wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) ),
		'total'   => count( $ids ),
		'missing' => $miss,
	);
}

/**
 * Panel pod ustawieniami zdjęć.
 */
function atelier_image_tools_panel() {
	$d = atelier_image_diagnostics();
	?>
	<div class="atelier-demo-panel atelier-image-tools">
		<h2><?php esc_html_e( 'Odśwież miniatury już wgranych zdjęć', 'atelier' ); ?></h2>
		<p><?php esc_html_e( 'Jakość, format i rozmiary miniatur ustalane są w chwili wgrania zdjęcia. Po zmianie ustawień powyżej (albo jeśli zdjęcia wgrano przed włączeniem motywu) kliknij przycisk — WordPress utworzy miniatury od nowa z oryginałów. Oryginały nie są zmieniane.', 'atelier' ); ?></p>
		<table class="widefat striped" style="max-width:640px;margin:1em 0">
			<tbody>
				<tr><th><?php esc_html_e( 'Silnik obróbki zdjęć na serwerze', 'atelier' ); ?></th><td><?php echo esc_html( str_replace( 'WP_Image_Editor_', '', $d['editor'] ) ); ?>
					<?php if ( false !== strpos( $d['editor'], 'GD' ) ) : ?><br><span class="description" style="color:#b32d2e"><?php esc_html_e( 'GD nie zachowuje profilu kolorów. Eksportuj zdjęcia w sRGB (nie Adobe RGB / ProPhoto) — inaczej miniatury będą wyblakłe. Imagick daje też ostrzejsze pomniejszenia (zapytaj hosting o jego włączenie).', 'atelier' ); ?></span><?php endif; ?>
				</td></tr>
				<tr><th>WebP / AVIF</th><td><?php echo esc_html( ( $d['webp'] ? 'WebP ✓' : 'WebP ✗' ) . ' · ' . ( $d['avif'] ? 'AVIF ✓' : 'AVIF ✗' ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Zdjęcia bez rozmiarów motywu', 'atelier' ); ?></th><td><?php echo (int) $d['missing']; ?> / <?php echo (int) $d['total']; ?></td></tr>
			</tbody>
		</table>
		<p>
			<label><input type="checkbox" id="atelier-regen-gallery" checked> <?php esc_html_e( 'Tylko zdjęcia z historii i portfolio (szybciej)', 'atelier' ); ?></label>
		</p>
		<p>
			<button type="button" class="button button-primary" id="atelier-regen"><?php esc_html_e( 'Odśwież miniatury', 'atelier' ); ?></button>
			<span id="atelier-regen-status" style="margin-left:10px" aria-live="polite"></span>
		</p>
		<div style="max-width:640px;height:8px;background:#f0f0f1;border-radius:4px;overflow:hidden"><div id="atelier-regen-bar" style="height:100%;width:0;background:#2271b1;transition:width .3s"></div></div>
		<p class="description"><?php esc_html_e( 'Przy kilkuset zdjęciach może to potrwać kilka–kilkanaście minut. Nie zamykaj tej karty. Po zakończeniu wyczyść cache strony (jeśli używasz wtyczki cache).', 'atelier' ); ?></p>
	</div>
	<script>
	( function () {
		var btn = document.getElementById( 'atelier-regen' ), st = document.getElementById( 'atelier-regen-status' ), bar = document.getElementById( 'atelier-regen-bar' );
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'atelier_regen' ) ); ?>, ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		function post( data ) {
			var fd = new FormData(); Object.keys( data ).forEach( function ( k ) { fd.append( k, data[ k ] ); } ); fd.append( 'nonce', nonce );
			return fetch( ajax, { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } );
		}
		btn.addEventListener( 'click', function () {
			btn.disabled = true; st.textContent = 'Przygotowanie…';
			post( { action: 'atelier_regen_list', gallery: document.getElementById( 'atelier-regen-gallery' ).checked ? 1 : 0 } ).then( function ( res ) {
				var ids = ( res && res.data ) || [], done = 0, errors = 0;
				if ( ! ids.length ) { st.textContent = 'Brak zdjęć do odświeżenia.'; btn.disabled = false; return; }
				( function next() {
					if ( ! ids.length ) { bar.style.width = '100%'; st.textContent = 'Gotowe: ' + done + ' zdjęć' + ( errors ? ', błędy: ' + errors : '' ) + '.'; btn.disabled = false; return; }
					var batch = ids.splice( 0, 2 );
					post( { action: 'atelier_regen_batch', ids: batch.join( ',' ) } ).then( function ( r ) {
						done += batch.length; if ( ! r || ! r.success ) errors += batch.length; else errors += ( r.data && r.data.errors ) || 0;
						var total = done + ids.length; bar.style.width = ( done / total * 100 ) + '%'; st.textContent = done + ' / ' + total; next();
					} ).catch( function () { errors += batch.length; done += batch.length; next(); } );
				} )();
			} );
		} );
	} )();
	</script>
	<?php
}

add_action(
	'wp_ajax_atelier_regen_list',
	static function () {
		check_ajax_referer( 'atelier_regen', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( ! empty( $_POST['gallery'] ) ) {
			$ids   = array();
			$posts = get_posts( array( 'post_type' => atelier_gallery_post_types(), 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
			foreach ( $posts as $pid ) {
				foreach ( atelier_get_gallery( $pid ) as $item ) {
					if ( 'image' === $item['type'] ) {
						$ids[] = (int) $item['id'];
					}
				}
				if ( has_post_thumbnail( $pid ) ) {
					$ids[] = (int) get_post_thumbnail_id( $pid );
				}
			}
			foreach ( get_posts( array( 'post_type' => array( 'usluga', 'post', 'page', 'opinia' ), 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $pid ) {
				if ( has_post_thumbnail( $pid ) ) {
					$ids[] = (int) get_post_thumbnail_id( $pid );
				}
			}
			$ids = array_values( array_unique( $ids ) );
		} else {
			$ids = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'posts_per_page' => -1, 'fields' => 'ids' ) );
		}
		wp_send_json_success( array_map( 'intval', $ids ) );
	}
);

add_action(
	'wp_ajax_atelier_regen_batch',
	static function () {
		check_ajax_referer( 'atelier_regen', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 );
		}
		$errors = 0;
		foreach ( array_slice( array_filter( array_map( 'absint', explode( ',', (string) ( $_POST['ids'] ?? '' ) ) ) ), 0, 5 ) as $id ) {
			if ( ! atelier_regenerate_image( $id ) ) {
				++$errors;
			}
		}
		wp_send_json_success( array( 'errors' => $errors ) );
	}
);

/**
 * Odtworzenie miniatur jednego zdjęcia z oryginału (stare pliki miniatur są usuwane).
 *
 * @param int $id ID załącznika.
 * @return bool
 */
function atelier_regenerate_image( $id ) {
	if ( ! wp_attachment_is_image( $id ) ) {
		return false;
	}
	$original = wp_get_original_image_path( $id );
	$original = $original && file_exists( $original ) ? $original : get_attached_file( $id );
	if ( ! $original || ! file_exists( $original ) ) {
		return false;
	}
	$old  = wp_get_attachment_metadata( $id );
	$dir  = dirname( $original );
	$keep = array( wp_basename( $original ), wp_basename( (string) get_attached_file( $id ) ) );

	$new = wp_generate_attachment_metadata( $id, $original );
	if ( empty( $new ) || is_wp_error( $new ) ) {
		return false;
	}
	wp_update_attachment_metadata( $id, $new );

	// Usuń miniatury, których już nie ma w nowych metadanych (np. stare JPEG po przejściu na WebP).
	$fresh = array_merge( $keep, wp_list_pluck( (array) ( $new['sizes'] ?? array() ), 'file' ), array( wp_basename( (string) ( $new['file'] ?? '' ) ) ) );
	foreach ( (array) ( $old['sizes'] ?? array() ) as $size ) {
		if ( ! empty( $size['file'] ) && ! in_array( $size['file'], $fresh, true ) ) {
			wp_delete_file( path_join( $dir, $size['file'] ) );
		}
	}
	return true;
}

/*
 * WordPress 6.7+ dopisuje „sizes=auto” do leniwie ładowanych zdjęć — wtedy przeglądarka ignoruje
 * podwyższoną rozdzielczość. Przy ustawieniu „Wysoka/Maksymalna” wyłączamy to zachowanie.
 */
add_filter( 'wp_img_tag_add_auto_sizes', static fn( $add ) => 'standard' === atelier_option( 'thumb_sharpness', 'high' ) ? $add : false );
