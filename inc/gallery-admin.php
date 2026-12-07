<?php
/**
 * Menedżer galerii w kokpicie (bez płatnych wtyczek).
 *
 * - Przeciągnij i upuść dziesiątki/setki plików wprost na panel albo wybierz z biblioteki mediów.
 * - Zmiana kolejności metodą „przeciągnij”, sortowanie wg nazwy pliku lub daty wykonania (EXIF).
 * - Dla każdego zdjęcia: układ (auto / pełny ekran / szerokie / pojedyncze / para / mozaika),
 *   podpis, wyróżnienie na stronie głównej, ustawienie jako okładki.
 * - Bloki tekstu (rozdziały) pomiędzy zdjęciami.
 *
 * Dane: meta `_atelier_gallery` (JSON) — lista elementów { type: image|text, ... }.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dozwolone układy pojedynczego zdjęcia.
 */
function atelier_gallery_layouts() {
	return array(
		'auto'   => __( 'Automatycznie', 'atelier' ),
		'full'   => __( 'Pełny ekran', 'atelier' ),
		'wide'   => __( 'Szerokie', 'atelier' ),
		'single' => __( 'Pojedyncze (wyśrodkowane)', 'atelier' ),
		'pair'   => __( 'Para — z następnym obok', 'atelier' ),
		'mosaic' => __( 'Mozaika — z dwoma następnymi', 'atelier' ),
	);
}

/**
 * Pobranie galerii (znormalizowanej, bez usuniętych plików).
 *
 * @param int $post_id ID realizacji.
 * @return array
 */
function atelier_get_gallery( $post_id ) {
	$raw   = get_post_meta( $post_id, '_atelier_gallery', true );
	$items = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
	if ( ! is_array( $items ) ) {
		return array();
	}
	$ids = array();
	foreach ( $items as $item ) {
		if ( isset( $item['type'], $item['id'] ) && 'image' === $item['type'] ) {
			$ids[] = (int) $item['id'];
		}
	}
	if ( $ids ) {
		// Jedno zapytanie zamiast setek — prime cache dla załączników i ich metadanych.
		_prime_post_caches( $ids, false, true );
	}
	$out = array();
	foreach ( $items as $item ) {
		$clean = atelier_sanitize_gallery_item( $item );
		if ( $clean ) {
			$out[] = $clean;
		}
	}
	return $out;
}

/**
 * Sanitizacja elementu galerii.
 *
 * @param mixed $item Element.
 * @return array|null
 */
function atelier_sanitize_gallery_item( $item ) {
	if ( ! is_array( $item ) || empty( $item['type'] ) ) {
		return null;
	}
	if ( 'image' === $item['type'] ) {
		$id = absint( $item['id'] ?? 0 );
		if ( ! $id || 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) ) {
			return null;
		}
		$layout = sanitize_key( $item['layout'] ?? 'auto' );
		return array(
			'type'     => 'image',
			'id'       => $id,
			'layout'   => array_key_exists( $layout, atelier_gallery_layouts() ) ? $layout : 'auto',
			'caption'  => sanitize_text_field( $item['caption'] ?? '' ),
			'featured' => empty( $item['featured'] ) ? 0 : 1,
		);
	}
	if ( 'text' === $item['type'] ) {
		$title = sanitize_text_field( $item['title'] ?? '' );
		$text  = wp_kses( (string) ( $item['text'] ?? '' ), array( 'em' => array(), 'strong' => array(), 'br' => array(), 'a' => array( 'href' => array() ) ) );
		if ( '' === $title && '' === trim( $text ) ) {
			return null;
		}
		return array( 'type' => 'text', 'title' => $title, 'text' => $text );
	}
	return null;
}

add_action( 'add_meta_boxes', 'atelier_gallery_metabox' );
/**
 * Panel galerii.
 */
function atelier_gallery_metabox() {
	add_meta_box( 'atelier_gallery', __( 'Galeria zdjęć', 'atelier' ), 'atelier_render_gallery_metabox', atelier_gallery_post_types(), 'normal', 'high' );
}

/**
 * Render panelu galerii.
 *
 * @param WP_Post $post Wpis.
 */
function atelier_render_gallery_metabox( $post ) {
	$items = atelier_get_gallery( $post->ID );
	wp_nonce_field( 'atelier_gallery_save', 'atelier_gallery_nonce' );

	$data = array();
	foreach ( $items as $item ) {
		if ( 'image' === $item['type'] ) {
			$item = array_merge( $item, atelier_gallery_admin_image_data( $item['id'] ) );
		}
		$data[] = $item;
	}
	?>
	<div class="atelier-gm" data-post="<?php echo (int) $post->ID; ?>">
		<input type="hidden" name="atelier_gallery" class="atelier-gm__input" value="<?php echo esc_attr( wp_json_encode( $items ) ); ?>">
		<script type="application/json" class="atelier-gm__data"><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>

		<div class="atelier-gm__toolbar">
			<button type="button" class="button button-primary atelier-gm__add"><span class="dashicons dashicons-format-gallery"></span> <?php esc_html_e( 'Dodaj z biblioteki', 'atelier' ); ?></button>
			<button type="button" class="button atelier-gm__upload"><span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Wgraj z komputera', 'atelier' ); ?></button>
			<button type="button" class="button atelier-gm__add-text"><span class="dashicons dashicons-editor-paragraph"></span> <?php esc_html_e( 'Dodaj tekst / rozdział', 'atelier' ); ?></button>
			<span class="atelier-gm__sep"></span>
			<label class="screen-reader-text" for="atelier-gm-sort"><?php esc_html_e( 'Sortuj', 'atelier' ); ?></label>
			<select id="atelier-gm-sort" class="atelier-gm__sort">
				<option value=""><?php esc_html_e( 'Sortuj zdjęcia…', 'atelier' ); ?></option>
				<option value="filename"><?php esc_html_e( 'wg nazwy pliku (A→Z)', 'atelier' ); ?></option>
				<option value="taken"><?php esc_html_e( 'wg daty wykonania (EXIF)', 'atelier' ); ?></option>
				<option value="reverse"><?php esc_html_e( 'odwróć kolejność', 'atelier' ); ?></option>
			</select>
			<span class="atelier-gm__count" aria-live="polite"></span>
		</div>

		<div class="atelier-gm__bulk" hidden>
			<strong class="atelier-gm__bulk-count"></strong>
			<label class="screen-reader-text" for="atelier-gm-bulk-layout"><?php esc_html_e( 'Układ zaznaczonych', 'atelier' ); ?></label>
			<select id="atelier-gm-bulk-layout" class="atelier-gm__bulk-layout">
				<option value=""><?php esc_html_e( 'Ustaw układ…', 'atelier' ); ?></option>
				<?php foreach ( atelier_gallery_layouts() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="button" class="button atelier-gm__bulk-feature"><?php esc_html_e( '★ Wyróżnij / usuń wyróżnienie', 'atelier' ); ?></button>
			<button type="button" class="button button-link-delete atelier-gm__bulk-remove"><?php esc_html_e( 'Usuń z galerii', 'atelier' ); ?></button>
			<button type="button" class="button-link atelier-gm__bulk-clear"><?php esc_html_e( 'Odznacz', 'atelier' ); ?></button>
		</div>

		<div class="atelier-gm__drop">
			<ul class="atelier-gm__list" aria-label="<?php esc_attr_e( 'Zdjęcia w galerii — przeciągnij, aby zmienić kolejność', 'atelier' ); ?>"></ul>
			<div class="atelier-gm__empty">
				<span class="dashicons dashicons-upload"></span>
				<p><strong><?php esc_html_e( 'Przeciągnij tutaj zdjęcia z komputera', 'atelier' ); ?></strong><br><?php esc_html_e( 'możesz wgrać od razu 50–150 plików; WordPress sam przygotuje wszystkie rozmiary', 'atelier' ); ?></p>
			</div>
			<div class="atelier-gm__progress" hidden><span class="atelier-gm__progress-bar"></span><span class="atelier-gm__progress-text"></span></div>
		</div>

		<details class="atelier-gm__help">
			<summary><?php esc_html_e( 'Jak działają układy?', 'atelier' ); ?></summary>
			<p><?php esc_html_e( '„Automatycznie” — motyw sam komponuje reportaż: zdjęcia pionowe łączy w pary, poziome pokazuje szeroko, co kilka kadrów wstawia zdjęcie na pełny ekran lub mozaikę. Możesz nadpisać układ wybranych zdjęć. Kliknij miniaturę, aby ją zaznaczyć (Shift — zakres), i zmień układ wielu zdjęć naraz. Gwiazdka ★ oznacza zdjęcie wyróżnione (blok „Wyróżnione kadry” na stronie głównej).', 'atelier' ); ?></p>
		</details>
	</div>
	<?php
}

/**
 * Dane zdjęcia dla menedżera (miniatura, proporcje, nazwa pliku).
 *
 * @param int $id ID załącznika.
 */
function atelier_gallery_admin_image_data( $id ) {
	$src  = wp_get_attachment_image_src( $id, 'medium' );
	$meta = wp_get_attachment_metadata( $id );
	return array(
		'thumb'    => $src ? $src[0] : '',
		'w'        => (int) ( $meta['width'] ?? ( $src[1] ?? 1 ) ),
		'h'        => (int) ( $meta['height'] ?? ( $src[2] ?? 1 ) ),
		'filename' => wp_basename( (string) get_attached_file( $id ) ),
		'taken'    => (int) ( $meta['image_meta']['created_timestamp'] ?? 0 ),
		'alt'      => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
	);
}

add_action( 'wp_ajax_atelier_gallery_info', 'atelier_ajax_gallery_info' );
/**
 * AJAX: dane EXIF/nazwy plików dla sortowania.
 */
function atelier_ajax_gallery_info() {
	check_ajax_referer( 'atelier_gallery_ajax', 'nonce' );
	if ( ! current_user_can( 'upload_files' ) ) {
		wp_send_json_error( null, 403 );
	}
	$ids = array_filter( array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) ) );
	$out = array();
	foreach ( array_slice( $ids, 0, 1000 ) as $id ) {
		if ( wp_attachment_is_image( $id ) ) {
			$out[ $id ] = atelier_gallery_admin_image_data( $id );
		}
	}
	wp_send_json_success( $out );
}

add_action( 'save_post', 'atelier_save_gallery', 10, 2 );
/**
 * Zapis galerii.
 *
 * @param int     $post_id ID.
 * @param WP_Post $post    Wpis.
 */
function atelier_save_gallery( $post_id, $post ) {
	if ( ! in_array( $post->post_type, atelier_gallery_post_types(), true ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['atelier_gallery_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['atelier_gallery_nonce'] ) ), 'atelier_gallery_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$decoded = json_decode( wp_unslash( $_POST['atelier_gallery'] ?? '[]' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanityzowane poniżej, element po elemencie.
	$items   = array();
	foreach ( (array) $decoded as $item ) {
		$clean = atelier_sanitize_gallery_item( $item );
		if ( $clean ) {
			$items[] = $clean;
		}
	}
	update_post_meta( $post_id, '_atelier_gallery', wp_slash( wp_json_encode( $items ) ) );
	atelier_after_gallery_save( $post_id, $items );
}

/**
 * Po zapisie: okładka z pierwszego zdjęcia, przypięcie plików do realizacji, czyszczenie cache.
 *
 * @param int   $post_id ID.
 * @param array $items   Elementy.
 */
function atelier_after_gallery_save( $post_id, $items ) {
	$image_ids = wp_list_pluck( array_filter( $items, static fn( $i ) => 'image' === $i['type'] ), 'id' );
	if ( $image_ids && ! has_post_thumbnail( $post_id ) ) {
		set_post_thumbnail( $post_id, (int) reset( $image_ids ) );
	}
	$title = get_the_title( $post_id );
	$type  = 'historia' === get_post_type( $post_id ) ? __( 'reportaż ślubny', 'atelier' ) : __( 'sesja zdjęciowa', 'atelier' );
	foreach ( $image_ids as $id ) {
		// Brakujący tekst alternatywny (ALT) uzupełniany opisem realizacji — można go zmienić w bibliotece mediów.
		if ( $title && '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $title . ' — ' . $type ) );
		}
		if ( ! wp_get_post_parent_id( $id ) ) {
			wp_update_post( array( 'ID' => $id, 'post_parent' => $post_id ) );
		}
	}
	update_post_meta( $post_id, '_atelier_photo_count', count( $image_ids ) );
	delete_transient( 'atelier_featured_photos' );
}

add_action( 'admin_enqueue_scripts', 'atelier_gallery_admin_assets' );
/**
 * Skrypty menedżera galerii.
 *
 * @param string $hook Ekran.
 */
function atelier_gallery_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, atelier_gallery_post_types(), true ) ) {
		return;
	}
	wp_enqueue_media( array( 'post' => get_the_ID() ) );
	wp_enqueue_script( 'atelier-gallery-admin', ATELIER_URI . '/assets/admin/gallery.js', array( 'jquery', 'jquery-ui-sortable', 'wp-plupload', 'media-views' ), ATELIER_VERSION, true );
	wp_localize_script(
		'atelier-gallery-admin',
		'atelierGM',
		array(
			'nonce'   => wp_create_nonce( 'atelier_gallery_ajax' ),
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'layouts' => atelier_gallery_layouts(),
			'i18n'    => array(
				'title'      => __( 'Wybierz lub wgraj zdjęcia do galerii', 'atelier' ),
				'button'     => __( 'Dodaj do galerii', 'atelier' ),
				'photos'     => __( 'zdjęć', 'atelier' ),
				'texts'      => __( 'bloków tekstu', 'atelier' ),
				'selected'   => __( 'zaznaczono:', 'atelier' ),
				'remove'     => __( 'Usuń', 'atelier' ),
				'cover'      => __( 'Ustaw jako okładkę', 'atelier' ),
				'isCover'    => __( 'Okładka', 'atelier' ),
				'feature'    => __( 'Wyróżnij na stronie głównej', 'atelier' ),
				'caption'    => __( 'Podpis zdjęcia (opcjonalnie)', 'atelier' ),
				'layout'     => __( 'Układ', 'atelier' ),
				'textTitle'  => __( 'Nagłówek rozdziału (np. Przygotowania)', 'atelier' ),
				'textBody'   => __( 'Krótki tekst między zdjęciami', 'atelier' ),
				'uploading'  => __( 'Wgrywanie', 'atelier' ),
				'confirmDel' => __( 'Usunąć zaznaczone zdjęcia z galerii? (Pliki pozostaną w bibliotece mediów.)', 'atelier' ),
				'portrait'   => __( 'pionowe', 'atelier' ),
				'landscape'  => __( 'poziome', 'atelier' ),
				'noAlt'      => __( 'Brak tekstu alternatywnego (ALT) — uzupełnij w bibliotece mediów dla lepszego SEO', 'atelier' ),
			),
		)
	);
}

add_action(
	'init',
	static function () {
		// Pomocnicze pole: pozwala edytorowi blokowemu wykryć zmiany w galerii (aktywny przycisk „Zapisz”).
		foreach ( atelier_gallery_post_types() as $pt ) {
			register_post_meta(
				$pt,
				'_atelier_gallery_rev',
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => static fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
				)
			);
		}
	},
	20
);

/*
 * Ekran edycji historii/realizacji: prosty formularz (tytuł → opis → galeria → szczegóły).
 * Przy 50–150 zdjęciach menedżer galerii jest od razu widoczny pod opisem, bez zwiniętych paneli.
 * Strony, wpisy blogowe i pozostałe treści nadal korzystają z edytora blokowego.
 */
add_filter(
	'use_block_editor_for_post_type',
	static function ( $use, $post_type ) {
		return in_array( $post_type, atelier_gallery_post_types(), true ) ? (bool) apply_filters( 'atelier_story_block_editor', false ) : $use;
	},
	10,
	2
);

/* Zajawka zawsze widoczna i opisana po polsku. */
add_filter(
	'default_hidden_meta_boxes',
	static function ( $hidden, $screen ) {
		if ( $screen && in_array( $screen->post_type, atelier_gallery_post_types(), true ) ) {
			$hidden = array_diff( $hidden, array( 'postexcerpt' ) );
		}
		return $hidden;
	},
	10,
	2
);
add_action(
	'add_meta_boxes',
	static function ( $post_type ) {
		if ( in_array( $post_type, atelier_gallery_post_types(), true ) ) {
			remove_meta_box( 'postexcerpt', $post_type, 'normal' );
			add_meta_box( 'postexcerpt', __( 'Krótki opis na kartach i w Google (zajawka)', 'atelier' ), 'post_excerpt_meta_box', $post_type, 'normal', 'high' );
		}
	},
	5
);
add_filter(
	'enter_title_here',
	static function ( $text, $post ) {
		if ( 'historia' === $post->post_type ) {
			return __( 'Imiona pary, np. Anna i Bartosz', 'atelier' );
		}
		return 'sesja' === $post->post_type ? __( 'Nazwa realizacji, np. Sesja narzeczeńska nad morzem', 'atelier' ) : $text;
	},
	10,
	2
);
