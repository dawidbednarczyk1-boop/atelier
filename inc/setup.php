<?php
/**
 * Konfiguracja motywu, zdjęcia i zasoby.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'atelier_setup' );
/**
 * Wsparcie motywu.
 */
function atelier_setup() {
	load_theme_textdomain( 'atelier', ATELIER_DIR . '/languages' );

	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 400, 'flex-height' => true, 'flex-width' => true ) );
	add_editor_style( array( 'assets/css/main.css', 'assets/css/editor.css' ) );

	/*
	 * Rozmiary zdjęć — generowane automatycznie przy wgrywaniu.
	 * Fotograf wgrywa pełne pliki z aparatu/Lightrooma; WordPress tworzy pomniejszone wersje,
	 * a przeglądarka (srcset/sizes) wybiera najmniejszą wystarczającą.
	 */
	add_image_size( 'atelier-s', 640, 0 );
	add_image_size( 'atelier-m', 1024, 0 );
	add_image_size( 'atelier-l', 1600, 0 );
	add_image_size( 'atelier-xl', 2200, 0 );
	add_image_size( 'atelier-portrait', 900, 1200, true );
}

/* Pełne pliki większe niż 2560 px są automatycznie skalowane (oryginał zachowany). */
add_filter( 'big_image_size_threshold', static fn() => 2560 );

/* Jakość kompresji (Ustawienia strony → Zdjęcia). */
add_filter(
	'wp_editor_set_quality',
	static function ( $quality, $mime ) {
		$q = (int) atelier_option( 'jpeg_quality', 90 );
		return ( $q >= 50 && $q <= 100 ) ? $q : $quality;
	},
	10,
	2
);

/*
 * Automatyczna konwersja JPEG/PNG do WebP lub AVIF dla wygenerowanych miniatur
 * (WordPress 6.5+). AVIF tylko, gdy serwer (Imagick/GD) go obsługuje — w innym razie WebP.
 */
add_filter(
	'image_editor_output_format',
	static function ( $formats ) {
		$target = atelier_option( 'image_format', 'webp' );
		if ( 'original' === $target ) {
			return $formats;
		}
		$mime = 'avif' === $target ? 'image/avif' : 'image/webp';
		if ( 'image/avif' === $mime && ! wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) ) ) {
			$mime = 'image/webp';
		}
		if ( ! wp_image_editor_supports( array( 'mime_type' => $mime ) ) ) {
			return $formats;
		}
		$formats['image/jpeg'] = $mime;
		$formats['image/png']  = $mime;
		return $formats;
	}
);

/* Miniatury bez metadanych EXIF (np. GPS); profil kolorów ICC jest zachowywany przez Imagick (domyślne zachowanie WordPressa). */

add_action( 'wp_enqueue_scripts', 'atelier_assets' );
/**
 * Style i skrypty frontendu. JavaScript ładowany z atrybutem defer;
 * skrypt lightboxa dołączany jest tylko na stronach z galerią.
 */
function atelier_assets() {
	$ver = ATELIER_VERSION . ( defined( 'WP_DEBUG' ) && WP_DEBUG ? '.' . filemtime( ATELIER_DIR . '/assets/css/main.css' ) : '' );
	wp_enqueue_style( 'atelier', ATELIER_URI . '/assets/css/main.css', array(), $ver );
	wp_enqueue_script( 'atelier', ATELIER_URI . '/assets/js/main.js', array(), $ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( (int) atelier_option( 'protect_images', 1 ) ) {
		wp_add_inline_script( 'atelier', 'window.atelierProtect=' . wp_json_encode( array( 'message' => (string) atelier_option( 'protect_message' ) ) ) . ';', 'before' );
	}
	wp_register_script( 'atelier-lightbox', ATELIER_URI . '/assets/js/lightbox.js', array(), $ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'atelier-lightbox',
		'atelierLightbox',
		array(
			'close' => __( 'Zamknij', 'atelier' ),
			'prev'  => __( 'Poprzednie zdjęcie', 'atelier' ),
			'next'  => __( 'Następne zdjęcie', 'atelier' ),
			'of'    => __( 'z', 'atelier' ),
			'label' => __( 'Podgląd zdjęcia', 'atelier' ),
			'play'  => __( 'Pokaz slajdów', 'atelier' ),
		)
	);
	// Wyłączenie zbędnych skryptów dla odwiedzających.
	if ( ! is_singular( 'post' ) || ! comments_open() ) {
		wp_dequeue_script( 'comment-reply' );
	}
}

add_action( 'wp_head', 'atelier_head_early', 1 );
/**
 * Wczesne elementy <head>: klasa „js” (animacje tylko z JS), preload fontu nagłówków,
 * płynne przejścia między podstronami (View Transitions API).
 */
function atelier_head_early() {
	echo "<script>document.documentElement.classList.add('js');</script>\n";
	if ( (int) atelier_option( 'protect_images', 1 ) ) {
		echo "<script>document.documentElement.classList.add('atelier-protect');</script>\n";
	}
	foreach ( array( 'cormorant-garamond-latin-wght-normal.woff2', 'cormorant-garamond-latin-ext-wght-normal.woff2' ) as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( ATELIER_URI . '/assets/fonts/' . $font )
		);
	}
	if ( (int) atelier_option( 'transitions', 1 ) ) {
		echo '<style id="atelier-vt">@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}</style>' . "\n";
	}
}

add_filter( 'body_class', 'atelier_body_class' );
/**
 * Klasy body — nagłówek przezroczysty nad zdjęciem otwierającym.
 *
 * @param array $classes Klasy.
 */
function atelier_body_class( $classes ) {
	if ( is_front_page() || is_singular( atelier_gallery_post_types() ) || is_page_template( 'page-cover' ) ) {
		$classes[] = 'has-overlay-header';
	}
	return $classes;
}

/* Krótsze zajawki. */
add_filter( 'excerpt_length', static fn() => 28 );
add_filter( 'excerpt_more', static fn() => '…' );

/* Emoji — zbędny skrypt (przeglądarki obsługują emoji natywnie). */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );

/* Mniej szumu w <head>. */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );

/*
 * Automatyczny tekst alternatywny dla zdjęć wgrywanych bezpośrednio do historii
 * (np. „Anna i Bartosz — reportaż ślubny”). Można go nadpisać w bibliotece mediów.
 */
add_action(
	'add_attachment',
	static function ( $attachment_id ) {
		$parent = (int) wp_get_post_parent_id( $attachment_id );
		if ( ! $parent || ! in_array( get_post_type( $parent ), atelier_gallery_post_types(), true ) ) {
			return;
		}
		if ( get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) {
			return;
		}
		$title = get_the_title( $parent );
		if ( $title && __( 'Auto Draft' ) !== $title ) {
			$type = 'historia' === get_post_type( $parent ) ? __( 'reportaż ślubny', 'atelier' ) : __( 'sesja zdjęciowa', 'atelier' );
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $title . ' — ' . $type ) );
		}
	}
);

/*
 * Zabezpieczenie wgrywania: tylko formaty obrazów w galeriach, bez SVG od nieuprawnionych.
 * (WordPress domyślnie blokuje SVG; ten filtr dodatkowo usuwa nietypowe typy dla autorów.)
 */
add_filter(
	'upload_mimes',
	static function ( $mimes ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			unset( $mimes['swf'], $mimes['exe'], $mimes['svg'] );
		}
		return $mimes;
	}
);

add_action( 'enqueue_block_editor_assets', 'atelier_editor_assets' );
/**
 * Style edytora.
 */
function atelier_editor_assets() {
	wp_enqueue_style( 'atelier-editor-ui', ATELIER_URI . '/assets/css/editor-ui.css', array(), ATELIER_VERSION );
}

add_action( 'wp_footer', 'atelier_sticky_cta', 4 );
/**
 * Przyklejony przycisk „Zapytaj o termin” na telefonie (widoczność steruje main.js, wygląd — main.css).
 * Nie pojawia się na stronie kontaktowej (tam formularz jest na miejscu).
 */
function atelier_sticky_cta() {
	if ( ! (int) atelier_option( 'sticky_cta', 1 ) || is_customize_preview() ) {
		return;
	}
	$contact = (int) atelier_option( 'contact_page' );
	if ( ( $contact && is_page( $contact ) ) || is_page( 'kontakt' ) ) {
		return;
	}
	echo '<div class="atelier-sticky-cta" id="atelier-sticky-cta" hidden><a class="atelier-btn atelier-btn--solid" href="' . esc_url( atelier_contact_url() . '#formularz' ) . '"><span>' . esc_html( atelier_option( 'cta_label', __( 'Zapytaj o termin', 'atelier' ) ) ) . '</span></a></div>' . "\n";
}
