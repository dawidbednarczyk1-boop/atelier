<?php
/**
 * Typ wpisu „Galerie klientów”, adresy i wykluczenia z wyszukiwarki/sitemapy.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'gk_register_post_type' );
add_action( 'init', 'gk_register_rewrites' );

/**
 * Rejestracja CPT.
 */
function gk_register_post_type() {
	register_post_type(
		GK_CPT,
		array(
			'labels'              => array(
				'name'               => __( 'Galerie klientów', 'galerie-klientow' ),
				'singular_name'      => __( 'Galeria klienta', 'galerie-klientow' ),
				'menu_name'          => __( 'Galerie klientów', 'galerie-klientow' ),
				'add_new'            => __( 'Dodaj galerię', 'galerie-klientow' ),
				'add_new_item'       => __( 'Nowa galeria klienta', 'galerie-klientow' ),
				'edit_item'          => __( 'Edytuj galerię', 'galerie-klientow' ),
				'new_item'           => __( 'Nowa galeria', 'galerie-klientow' ),
				'view_item'          => __( 'Zobacz galerię', 'galerie-klientow' ),
				'search_items'       => __( 'Szukaj galerii', 'galerie-klientow' ),
				'not_found'          => __( 'Brak galerii', 'galerie-klientow' ),
				'not_found_in_trash' => __( 'Brak galerii w koszu', 'galerie-klientow' ),
				'all_items'          => __( 'Wszystkie galerie', 'galerie-klientow' ),
			),
			'public'              => false,
			'publicly_queryable'  => true,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_icon'           => 'dashicons-format-gallery',
			'menu_position'       => 22,
			'supports'            => array( 'title' ),
			'rewrite'             => array( 'slug' => 'galeria', 'with_front' => false, 'feeds' => false, 'pages' => false ),
			'query_var'           => true,
		)
	);
}

/**
 * Adresy proxy zdjęć i paczek ZIP.
 */
function gk_register_rewrites() {
	add_rewrite_rule( '^gk-media/(\d+)/([A-Za-z0-9_-]+)/(\d+|full)/?$', 'index.php?gk_media=$matches[1]&gk_file=$matches[2]&gk_size=$matches[3]', 'top' );
	add_rewrite_rule( '^gk-zip/(\d+)/?$', 'index.php?gk_zip=$matches[1]', 'top' );
}

add_filter(
	'query_vars',
	static function ( $vars ) {
		return array_merge( $vars, array( 'gk_media', 'gk_file', 'gk_size', 'gk_zip' ) );
	}
);

// Po aktualizacji wtyczki odśwież reguły adresów jeden raz.
add_action(
	'init',
	static function () {
		if ( get_option( 'gk_rewrite_version' ) !== GK_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'gk_rewrite_version', GK_VERSION, false );
		}
	},
	99
);

/* ---- Poza wyszukiwarką WP i sitemapami (WordPress, Yoast, Rank Math, SEOPress, AIOSEO) ---- */

add_filter(
	'wp_sitemaps_post_types',
	static function ( $types ) {
		unset( $types[ GK_CPT ] );
		return $types;
	}
);
add_filter( 'wpseo_sitemap_exclude_post_type', static fn( $skip, $type ) => GK_CPT === $type ? true : $skip, 10, 2 );
add_filter( 'rank_math/sitemap/exclude_post_type', static fn( $skip, $type ) => GK_CPT === $type ? true : $skip, 10, 2 );
add_filter(
	'seopress_sitemaps_single_query',
	static function ( $args ) {
		if ( isset( $args['post_type'] ) && GK_CPT === $args['post_type'] ) {
			$args['post__in'] = array( 0 );
		}
		return $args;
	}
);
add_filter(
	'aioseo_sitemap_post_types',
	static function ( $types ) {
		return array_values( array_diff( (array) $types, array( GK_CPT ) ) );
	}
);
add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( is_singular( GK_CPT ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

// WP Rocket: nigdy nie zapisuj w cache stron galerii ani plików.
add_filter(
	'rocket_cache_reject_uri',
	static function ( $uris ) {
		$uris[] = '/galeria/(.*)';
		$uris[] = '/gk-media/(.*)';
		$uris[] = '/gk-zip/(.*)';
		return $uris;
	}
);
