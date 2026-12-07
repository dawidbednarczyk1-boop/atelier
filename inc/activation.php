<?php
/**
 * Pierwsza konfiguracja po aktywacji motywu (jednorazowo; nic nie jest nadpisywane).
 *
 * - przyjazne adresy URL (/%postname%/),
 * - kategorie portfolio i bloga,
 * - strony: Start, Portfolio, Oferta, O mnie, Blog, Kontakt, Polityka prywatności,
 * - menu główne: START | PORTFOLIO | HISTORIE ŚLUBNE | OFERTA | O MNIE | BLOG | KONTAKT.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_switch_theme', 'atelier_activate' );
/**
 * Aktywacja.
 */
function atelier_activate() {
	atelier_register_content_types();

	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}

	if ( ! get_option( 'atelier_installed' ) ) {
		atelier_install_defaults();
		update_option( 'atelier_installed', ATELIER_VERSION );
		// Komunikat powitalny: tylko po pierwszej instalacji, jeden raz (zob. niżej).
		update_option( 'atelier_welcome_pending', 1, false );
	}
	flush_rewrite_rules();
}

/**
 * Domyślne treści struktury strony.
 */
function atelier_install_defaults() {
	// Kategorie portfolio.
	$terms = array(
		'historie-slubne'      => 'Historie ślubne',
		'sesje-narzeczenskie'  => 'Sesje narzeczeńskie',
		'sesje-plenerowe'      => 'Sesje plenerowe',
		'fotografia-rodzinna'  => 'Fotografia rodzinna',
		'sesje-portretowe'     => 'Sesje portretowe',
		'inne-realizacje'      => 'Inne realizacje',
	);
	foreach ( $terms as $slug => $name ) {
		if ( ! term_exists( $slug, 'kategoria_portfolio' ) ) {
			wp_insert_term( $name, 'kategoria_portfolio', array( 'slug' => $slug ) );
		}
	}

	// Kategorie bloga.
	foreach ( array( 'Poradnik pary młodej', 'Miejsca na sesję', 'Za kulisami', 'Inspiracje' ) as $cat ) {
		if ( ! term_exists( $cat, 'category' ) ) {
			wp_insert_term( $cat, 'category' );
		}
	}

	if ( in_array( get_option( 'blogdescription' ), array( '', 'Just another WordPress site', 'Kolejna witryna oparta na WordPressie' ), true ) ) {
		update_option( 'blogdescription', 'Fotograf ślubny Koszalin i Pomorze' );
	}

	// Strony.
	$pages = array(
		'start'                => array( 'Start', 'page-home', 'page-wide' ),
		'portfolio'            => array( 'Portfolio', 'page-portfolio', 'page-wide' ),
		'oferta'               => array( 'Oferta', 'page-offer', 'page-wide' ),
		'o-mnie'               => array( 'O mnie', 'page-about', 'page-wide' ),
		'blog'                 => array( 'Blog', '', '' ),
		'kontakt'              => array( 'Kontakt', 'page-contact', 'page-wide' ),
		'polityka-prywatnosci' => array( 'Polityka prywatności', 'page-privacy', '' ),
	);
	$ids   = array();
	foreach ( $pages as $slug => $def ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$ids[ $slug ] = $existing->ID;
			continue;
		}
		$ids[ $slug ] = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $def[0],
				'post_name'    => $slug,
				'post_content' => $def[1] ? atelier_pattern_content( $def[1] ) : '',
				'meta_input'   => $def[2] ? array( '_wp_page_template' => $def[2] ) : array(),
			)
		);
	}

	if ( ! empty( $ids['start'] ) && 'page' !== get_option( 'show_on_front' ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $ids['start'] );
		update_option( 'page_for_posts', (int) $ids['blog'] );
	}
	if ( ! empty( $ids['polityka-prywatnosci'] ) ) {
		update_option( 'wp_page_for_privacy_policy', (int) $ids['polityka-prywatnosci'] );
	}

	$settings = (array) get_option( 'atelier_settings', array() );
	$settings += array(
		'contact_page' => (int) ( $ids['kontakt'] ?? 0 ),
		'privacy_page' => (int) ( $ids['polityka-prywatnosci'] ?? 0 ),
		'brand_name'   => get_bloginfo( 'name' ),
	);
	update_option( 'atelier_settings', $settings );

	atelier_create_navigation( $ids );
}

/**
 * Menu główne (blok Nawigacja — edytowalne w Wygląd → Edytor → Nawigacja).
 *
 * Bez ref w szablonie blok Nawigacja pokazuje najnowsze menu — nowe menu Atelier staje się więc aktywne.
 *
 * @param array $ids   ID stron.
 * @param bool  $force Utwórz nawet, gdy istnieje inne menu.
 * @return int ID menu (0, gdy nie utworzono).
 */
function atelier_create_navigation( $ids, $force = false ) {
	$existing = get_posts( array( 'post_type' => 'wp_navigation', 'numberposts' => 1, 'post_status' => 'publish' ) );
	if ( $existing && ! $force ) {
		return 0;
	}
	$link = static function ( $label, $id = 0, $url = '' ) {
		$attrs = array( 'label' => $label, 'url' => $id ? get_permalink( $id ) : $url, 'kind' => $id ? 'post-type' : 'custom', 'isTopLevelLink' => true );
		if ( $id ) {
			$attrs['type'] = 'page';
			$attrs['id']   = (int) $id;
		}
		return '<!-- wp:navigation-link ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
	};
	$content = implode(
		"\n",
		array(
			$link( 'Strona główna', 0, home_url( '/' ) ),
			$link( 'Portfolio', $ids['portfolio'] ?? 0 ),
			$link( 'Historie ślubne', 0, home_url( '/historie-slubne/' ) ),
			$link( 'Oferta', $ids['oferta'] ?? 0 ),
			$link( 'O mnie', $ids['o-mnie'] ?? 0 ),
			$link( 'Blog', $ids['blog'] ?? 0 ),
			$link( 'Kontakt', $ids['kontakt'] ?? 0 ),
		)
	);
	$nav = wp_insert_post(
		array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => $force ? 'Menu Atelier' : 'Menu główne',
			'post_content' => $content,
		)
	);
	return is_wp_error( $nav ) ? 0 : (int) $nav;
}

/*
 * Komunikat powitalny — pokazywany JEDEN raz, na pierwszym ekranie kokpitu po pierwszej instalacji motywu
 * (flaga `atelier_welcome_pending` ustawiana w atelier_activate()). Aktualizacje motywu, ponowna aktywacja
 * i instalacje sprzed 1.9.8 go nie pokazują. Skróty z komunikatu są stale w Ustawienia strony.
 */
add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'manage_options' ) || ! get_option( 'atelier_welcome_pending' ) ) {
			return;
		}
		delete_option( 'atelier_welcome_pending' );
		$settings = admin_url( 'admin.php?page=atelier-settings' );
		$demo     = admin_url( 'admin.php?page=atelier-settings&tab=demo' );
		$help     = admin_url( 'admin.php?page=atelier-help' );
		echo '<div class="notice notice-info is-dismissible atelier-welcome"><p><strong>' . esc_html__( 'Motyw Atelier jest gotowy.', 'atelier' ) . '</strong> ' . esc_html__( 'Utworzono strony, menu i kategorie portfolio.', 'atelier' ) . '</p><p>';
		echo '<a class="button button-primary" href="' . esc_url( $settings ) . '">' . esc_html__( '1. Uzupełnij dane kontaktowe', 'atelier' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=historia' ) ) . '">' . esc_html__( '2. Dodaj pierwszą historię ślubną', 'atelier' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=atelier-settings&tab=layout' ) ) . '">' . esc_html__( 'Masz już treści? Zastosuj układ Atelier', 'atelier' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( $demo ) . '">' . esc_html__( 'Podgląd z treściami demo', 'atelier' ) . '</a> ';
		echo '<a class="button-link" href="' . esc_url( $help ) . '">' . esc_html__( 'Instrukcja', 'atelier' ) . '</a></p></div>';
	}
);
