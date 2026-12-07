<?php
/**
 * Typy treści i taksonomie.
 *
 * Kokpit:
 *  - Historie ślubne  (historia)  → /historie-slubne/anna-i-bartosz/
 *  - Portfolio        (sesja)     → /portfolio/nazwa-sesji/
 *  - Kategorie portfolio (wspólne dla obu)  → /portfolio/kategoria/sesje-narzeczenskie/
 *  - Oferta           (usluga)    → /oferta/reportaz-slubny/
 *  - Opinie           (opinia)    — bez własnych podstron
 *  - FAQ              (pytanie)   — bez własnych podstron
 *  - Zapytania        (zapytanie) — prywatne archiwum wiadomości z formularza
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'atelier_register_content_types', 5 );
/**
 * Rejestracja typów treści.
 */
function atelier_register_content_types() {
	$common = array(
		'public'       => true,
		'show_in_rest' => true,
		'menu_position' => 5,
		'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields', 'page-attributes' ),
	);

	// Taksonomia rejestrowana przed typami treści — jej adresy (/portfolio/kategoria/…) mają pierwszeństwo.
	register_taxonomy(
		'kategoria_portfolio',
		atelier_gallery_post_types(),
		array(
			'labels'            => array(
				'name'          => __( 'Kategorie portfolio', 'atelier' ),
				'singular_name' => __( 'Kategoria portfolio', 'atelier' ),
				'menu_name'     => __( 'Kategorie portfolio', 'atelier' ),
				'add_new_item'  => __( 'Dodaj kategorię', 'atelier' ),
				'edit_item'     => __( 'Edytuj kategorię', 'atelier' ),
				'search_items'  => __( 'Szukaj kategorii', 'atelier' ),
				'all_items'     => __( 'Wszystkie kategorie', 'atelier' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'portfolio/kategoria', 'with_front' => false ),
		)
	);

	register_post_type(
		'historia',
		array_merge(
			$common,
			array(
				'labels'        => atelier_labels( 'Historie ślubne', 'Historia ślubna', 'historię', 'historii' ),
				'menu_icon'     => 'dashicons-heart',
				'menu_position' => 4,
				'has_archive'   => 'historie-slubne',
				'rewrite'       => array( 'slug' => 'historie-slubne', 'with_front' => false ),
				'description'   => __( 'Kompletne reportaże ślubne.', 'atelier' ),
				'template'      => array(
					array( 'core/paragraph', array( 'placeholder' => __( 'Opowiedz krótko ich historię — kim są, co było w tym dniu wyjątkowe…', 'atelier' ) ) ),
				),
			)
		)
	);

	register_post_type(
		'sesja',
		array_merge(
			$common,
			array(
				'labels'      => atelier_labels( 'Portfolio', 'Realizacja', 'realizację', 'realizacji', 'Sesje i realizacje' ),
				'menu_icon'   => 'dashicons-camera',
				'has_archive' => false, // Archiwum to strona „Portfolio” z filtrowaną galerią.
				'rewrite'     => array( 'slug' => 'portfolio', 'with_front' => false ),
				'description' => __( 'Sesje narzeczeńskie, plenerowe, rodzinne, portretowe i inne realizacje.', 'atelier' ),
				'template'    => array(
					array( 'core/paragraph', array( 'placeholder' => __( 'Krótki opis sesji…', 'atelier' ) ) ),
				),
			)
		)
	);

	register_post_type(
		'usluga',
		array(
			'labels'        => atelier_labels( 'Oferta', 'Usługa', 'usługę', 'usługi', 'Usługi' ),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-tag',
			'menu_position' => 6,
			'has_archive'   => false,
			'rewrite'       => array( 'slug' => 'oferta', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions', 'custom-fields' ),
		)
	);

	register_post_type(
		'opinia',
		array(
			'labels'              => atelier_labels( 'Opinie', 'Opinia', 'opinię', 'opinii' ),
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'exclude_from_search' => true,
			'menu_icon'           => 'dashicons-format-quote',
			'menu_position'       => 7,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'custom-fields' ),
		)
	);

	register_post_type(
		'pytanie',
		array(
			'labels'              => atelier_labels( 'FAQ', 'Pytanie', 'pytanie', 'pytania', 'Pytania i odpowiedzi' ),
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'exclude_from_search' => true,
			'menu_icon'           => 'dashicons-editor-help',
			'menu_position'       => 8,
			'supports'            => array( 'title', 'editor', 'page-attributes', 'custom-fields' ),
		)
	);

	register_post_type(
		'zapytanie',
		array(
			'labels'              => atelier_labels( 'Zapytania', 'Zapytanie', 'zapytanie', 'zapytania' ),
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'menu_icon'           => 'dashicons-email-alt',
			'menu_position'       => 9,
			'supports'            => array( 'title' ),
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
		)
	);
}

/**
 * Polskie etykiety typów treści.
 *
 * @param string $plural   Liczba mnoga (menu).
 * @param string $singular Pojedyncza.
 * @param string $acc      Biernik („Dodaj nową historię”).
 * @param string $gen      Dopełniacz l.mn. („Brak historii”).
 * @param string $all      Etykieta „Wszystkie…”.
 */
function atelier_labels( $plural, $singular, $acc, $gen, $all = '' ) {
	$is_fem = in_array( mb_substr( $acc, -1 ), array( 'ę', 'ą' ), true );
	/* translators: %s: nazwa w bierniku */
	$add_new = $is_fem ? sprintf( __( 'Dodaj nową %s', 'atelier' ), $acc ) : sprintf( __( 'Dodaj nowe %s', 'atelier' ), $acc );
	return array(
		'name'               => $plural,
		'singular_name'      => $singular,
		'menu_name'          => $plural,
		'add_new'            => $add_new,
		'add_new_item'       => $add_new,
		'edit_item'          => sprintf( __( 'Edytuj: %s', 'atelier' ), mb_strtolower( $singular ) ),
		'new_item'           => $singular,
		'view_item'          => __( 'Zobacz', 'atelier' ),
		'view_items'         => __( 'Zobacz wszystkie', 'atelier' ),
		'search_items'       => __( 'Szukaj', 'atelier' ),
		'not_found'          => sprintf( __( 'Brak %s.', 'atelier' ), $gen ),
		'not_found_in_trash' => sprintf( __( 'Brak %s w koszu.', 'atelier' ), $gen ),
		'all_items'          => $all ? $all : sprintf( __( 'Wszystkie %s', 'atelier' ), mb_strtolower( $plural ) ),
		'featured_image'     => __( 'Zdjęcie okładkowe', 'atelier' ),
		'set_featured_image' => __( 'Ustaw zdjęcie okładkowe', 'atelier' ),
		'remove_featured_image' => __( 'Usuń zdjęcie okładkowe', 'atelier' ),
		'use_featured_image' => __( 'Użyj jako okładki', 'atelier' ),
		'item_published'     => __( 'Opublikowano.', 'atelier' ),
		'item_updated'       => __( 'Zaktualizowano.', 'atelier' ),
		'archives'           => $plural,
	);
}

/*
 * Każda historia ślubna trafia automatycznie do kategorii „Historie ślubne” w portfolio.
 * Gdy realizacja nie ma okładki, okładką zostaje pierwsze zdjęcie z galerii.
 */
add_action( 'save_post_historia', 'atelier_assign_wedding_term', 20 );
/**
 * @param int $post_id ID historii.
 */
function atelier_assign_wedding_term( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$term = get_term_by( 'slug', 'historie-slubne', 'kategoria_portfolio' );
	if ( ! $term ) {
		$created = wp_insert_term( __( 'Historie ślubne', 'atelier' ), 'kategoria_portfolio', array( 'slug' => 'historie-slubne' ) );
		if ( is_wp_error( $created ) ) {
			return;
		}
		$term_id = (int) $created['term_id'];
	} else {
		$term_id = (int) $term->term_id;
	}
	wp_set_object_terms( $post_id, array( $term_id ), 'kategoria_portfolio', true );
}

/*
 * Kolejność: usługi, opinie i FAQ wg pola „Kolejność” (menu_order). W kokpicie również.
 */
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}
		$type = $query->get( 'post_type' );
		if ( in_array( $type, array( 'usluga', 'pytanie', 'opinia' ), true ) && ! $query->get( 'orderby' ) ) {
			$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
		}
	}
);

/*
 * Galerie prywatne (oznaczone w panelu „Galeria prywatna”) i zabezpieczone hasłem
 * nie pojawiają się w archiwach, portfolio, wyszukiwarce ani na stronie głównej.
 */
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_post_type_archive( 'historia' ) || $query->is_tax( 'kategoria_portfolio' ) || $query->is_search() ) {
			$query->set( 'has_password', false );
			$meta   = (array) $query->get( 'meta_query' );
			$meta[] = atelier_public_meta_query();
			$query->set( 'meta_query', $meta );
		}
		if ( $query->is_post_type_archive( 'historia' ) || $query->is_tax( 'kategoria_portfolio' ) ) {
			$query->set( 'posts_per_page', 12 );
		}
		if ( $query->is_tax( 'kategoria_portfolio' ) ) {
			$query->set( 'post_type', atelier_gallery_post_types() );
		}
	}
);

/**
 * Warunek meta: realizacja nie jest prywatna.
 */
function atelier_public_meta_query() {
	return array(
		'relation' => 'OR',
		array( 'key' => '_atelier_private', 'compare' => 'NOT EXISTS' ),
		array( 'key' => '_atelier_private', 'value' => '1', 'compare' => '!=' ),
	);
}

/* Kolumny listy zapytań. */
add_filter(
	'manage_zapytanie_posts_columns',
	static function ( $cols ) {
		return array(
			'cb'      => $cols['cb'],
			'title'   => __( 'Nadawca', 'atelier' ),
			'z_type'  => __( 'Rodzaj sesji', 'atelier' ),
			'z_date'  => __( 'Termin', 'atelier' ),
			'z_email' => __( 'E-mail', 'atelier' ),
			'date'    => __( 'Wysłano', 'atelier' ),
		);
	}
);
add_action(
	'manage_zapytanie_posts_custom_column',
	static function ( $col, $post_id ) {
		$map = array( 'z_type' => 'type', 'z_date' => 'event_date', 'z_email' => 'email' );
		if ( isset( $map[ $col ] ) ) {
			$val = get_post_meta( $post_id, '_atelier_' . $map[ $col ], true );
			if ( 'z_email' === $col ) {
				printf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $val ) );
			} elseif ( 'z_date' === $col ) {
				echo esc_html( atelier_format_date( $val ) );
			} else {
				echo esc_html( $val );
			}
		}
	},
	10,
	2
);

/* Kolumny: okładka i wyróżnienie dla historii/realizacji. */
foreach ( array( 'historia', 'sesja' ) as $atelier_pt ) {
	add_filter(
		"manage_{$atelier_pt}_posts_columns",
		static function ( $cols ) {
			$new = array();
			foreach ( $cols as $k => $v ) {
				if ( 'title' === $k ) {
					$new['a_cover'] = '<span class="screen-reader-text">' . esc_html__( 'Okładka', 'atelier' ) . '</span>';
				}
				$new[ $k ] = $v;
				if ( 'title' === $k ) {
					$new['a_photos']   = __( 'Zdjęcia', 'atelier' );
					$new['a_featured'] = '★';
				}
			}
			return $new;
		}
	);
	add_action(
		"manage_{$atelier_pt}_posts_custom_column",
		static function ( $col, $post_id ) {
			if ( 'a_cover' === $col ) {
				echo get_the_post_thumbnail( $post_id, array( 60, 60 ), array( 'style' => 'width:60px;height:60px;object-fit:cover' ) );
			} elseif ( 'a_photos' === $col ) {
				echo (int) count( array_filter( atelier_get_gallery( $post_id ), static fn( $i ) => 'image' === $i['type'] ) );
			} elseif ( 'a_featured' === $col ) {
				echo atelier_meta( $post_id, 'featured' ) ? '<span title="' . esc_attr__( 'Wyróżniona na stronie głównej', 'atelier' ) . '">★</span>' : '—';
				if ( atelier_meta( $post_id, 'private' ) || post_password_required( $post_id ) ) {
					echo ' <span class="dashicons dashicons-lock" title="' . esc_attr__( 'Galeria prywatna', 'atelier' ) . '"></span>';
				}
			}
		},
		10,
		2
	);
}
unset( $atelier_pt );

/*
 * Domyślne strony podglądu: sesja/historia z galeriami w portfolio — CPT „usluga” nie wymaga archiwum.
 * Wyszukiwarka obejmuje historie, realizacje, wpisy i strony.
 */
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_search() && ! $query->get( 'post_type' ) ) {
			$query->set( 'post_type', array( 'post', 'page', 'historia', 'sesja', 'usluga' ) );
		}
	}
);
