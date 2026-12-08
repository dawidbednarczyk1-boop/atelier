<?php
/**
 * Animacje przy przewijaniu (Ustawienia strony → Animacje).
 *
 * - styl pojawiania się treści i zdjęć (wysunięcie, powiększenie, rozmycie, z boków, kurtyna, brak),
 * - siła efektu,
 * - nagłówki pojawiające się słowo po słowie,
 * - paralaksa zdjęć w tle,
 * - płynne przewijanie z bezwładnością (Lenis, MIT) — tylko komputery z myszą.
 *
 * Wszystko wyłącza się automatycznie u osób z włączonym „ograniczeniem ruchu” w systemie.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definicje ustawień zakładki „Animacje”.
 */
function atelier_motion_settings_fields() {
	return array(
		'hero_scroll'      => array(
			'select',
			__( 'Przewijanie ekranu powitalnego (zdjęcie na górze strony głównej)', 'atelier' ),
			__( '„Kurtyna” — zdjęcie zostaje na miejscu, a kolejna treść nasuwa się na nie i je zakrywa (zdjęcie lekko się oddala i przygasa).', 'atelier' ),
			array(
				'curtain'  => __( 'Kurtyna — treść nasuwa się na zdjęcie (zalecane)', 'atelier' ),
				'fade'     => __( 'Rozmycie — zdjęcie przygasa i rozmywa się przy przewijaniu', 'atelier' ),
				'parallax' => __( 'Paralaksa — zdjęcie przesuwa się wolniej niż strona', 'atelier' ),
				'none'     => __( 'Klasycznie (bez efektu)', 'atelier' ),
			),
		),
		'cover_window'     => array( 'checkbox', __( 'Duże zdjęcia niżej na stronie odsłaniane jak przez okno', 'atelier' ), __( 'Zdjęcie z cytatem i zdjęcie z zaproszeniem do kontaktu stoją w miejscu, a przewijana strona je odsłania i zasłania.', 'atelier' ) ),
		'reveal_style'     => array(
			'select',
			__( 'Pojawianie się treści przy przewijaniu', 'atelier' ),
			__( 'Jak sekcje, zdjęcia i karty pojawiają się, gdy wjeżdżają na ekran.', 'atelier' ),
			array(
				'fade-up' => __( 'Wysunięcie od dołu (klasyczne)', 'atelier' ),
				'curtain' => __( 'Kurtyna — zdjęcia odsłaniają się od dołu, tekst się wysuwa', 'atelier' ),
				'zoom'    => __( 'Powiększenie z lekkim oddaleniem', 'atelier' ),
				'blur'    => __( 'Z rozmycia do ostrości', 'atelier' ),
				'slide'   => __( 'Z boków, na przemian', 'atelier' ),
				'none'    => __( 'Bez animacji', 'atelier' ),
			),
		),
		'reveal_intensity' => array( 'select', __( 'Siła efektu', 'atelier' ), '', array( 'subtle' => __( 'Subtelna', 'atelier' ), 'normal' => __( 'Wyraźna', 'atelier' ), 'strong' => __( 'Mocna', 'atelier' ) ) ),
		'day_chapters'     => array( 'checkbox', __( 'Strona główna: „Dzień ślubu w rozdziałach”', 'atelier' ), __( 'Pod zdjęciem z cytatem pojawiają się pełnoekranowe zdjęcia odsłaniane kolejno przy przewijaniu (wyróżnione kadry ★). Pokazuje się tylko, gdy na stronie nie ma już tego bloku i są co najmniej 3 zdjęcia. Blok można też wstawić ręcznie.', 'atelier' ) ),
		'quote_words'      => array( 'checkbox', __( 'Cytat rozjaśnia się słowo po słowie przy przewijaniu', 'atelier' ) ),
		'photo_develop'    => array( 'checkbox', __( 'Zdjęcie otwierające historię „wywołuje się” jak odbitka', 'atelier' ), __( 'Raz, przy wejściu na stronę historii: z szarości, od cieni, do pełnego koloru.', 'atelier' ) ),
		'heading_words'    => array( 'checkbox', __( 'Nagłówki pojawiają się słowo po słowie', 'atelier' ) ),
		'parallax'         => array( 'checkbox', __( 'Paralaksa zdjęcia otwierającego historię', 'atelier' ), __( 'Duże zdjęcie na górze każdej historii ślubnej przesuwa się wolniej niż strona.', 'atelier' ) ),
		'smooth_scroll'    => array( 'checkbox', __( 'Płynne przewijanie z bezwładnością', 'atelier' ), __( 'Kółko myszy przewija stronę miękko, „z rozpędem”. Działa na komputerach; na telefonach przewijanie zostaje systemowe (tak jest najwygodniej).', 'atelier' ) ),
	);
}

add_filter(
	'body_class',
	static function ( $classes ) {
		$style       = atelier_option( 'reveal_style', 'fade-up' );
		$intensity   = atelier_option( 'reveal_intensity', 'normal' );
		$classes[]   = 'atelier-rv-' . sanitize_html_class( $style );
		$classes[]   = 'atelier-rv-' . sanitize_html_class( $intensity );
		if ( (int) atelier_option( 'parallax', 1 ) ) {
			$classes[] = 'atelier-parallax';
		}
		$hero      = atelier_option( 'hero_scroll', 'curtain' );
		$classes[] = 'atelier-hero-' . sanitize_html_class( $hero );
		if ( (int) atelier_option( 'cover_window', 1 ) ) {
			$classes[] = 'atelier-cover-window';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$cfg = array(
			'words'    => (int) atelier_option( 'heading_words', 1 ),
			'parallax' => (int) atelier_option( 'parallax', 1 ),
			'reveal'   => atelier_option( 'reveal_style', 'fade-up' ),
			'smooth'   => (int) atelier_option( 'smooth_scroll', 0 ),
			'hero'     => atelier_option( 'hero_scroll', 'curtain' ),
			'window'   => (int) atelier_option( 'cover_window', 1 ),
			'quoteWords' => (int) atelier_option( 'quote_words', 1 ),
			'develop'  => (int) atelier_option( 'photo_develop', 1 ),
			'admin'    => current_user_can( 'manage_options' ) ? 1 : 0,
		);
		if ( $cfg['smooth'] ) {
			wp_enqueue_script( 'atelier-lenis', ATELIER_URI . '/assets/vendor/lenis.min.js', array(), '1.1.20', array( 'strategy' => 'defer', 'in_footer' => true ) );
			wp_enqueue_style( 'atelier-lenis', ATELIER_URI . '/assets/vendor/lenis.css', array(), '1.1.20' );
			// main.js musi zainicjować Lenis po jego wczytaniu.
			wp_scripts()->registered['atelier']->deps[] = 'atelier-lenis';
		}
		wp_add_inline_script( 'atelier', 'window.atelierMotion=' . wp_json_encode( $cfg ) . ';', 'before' );
	},
	20
);


/**
 * Wstrzyknięcie „Dnia ślubu w rozdziałach” na stronę główną, pod zdjęciem z cytatem
 * (treść strony zapisana w bazie nie wymaga ręcznej edycji).
 */
add_filter(
	'render_block',
	static function ( $html, $block ) {
		static $done = false;
		if ( $done || ! is_front_page() || is_admin() || ! (int) atelier_option( 'day_chapters', 1 ) ) {
			return $html;
		}
		if ( 'core/cover' !== ( $block['blockName'] ?? '' ) || false === strpos( (string) ( $block['attrs']['className'] ?? '' ), 'atelier-quote-cover' ) ) {
			return $html;
		}
		$post = get_post();
		if ( $post && has_block( 'atelier/day-chapters', $post ) ) {
			return $html;
		}
		$def = atelier_block_definitions()['day-chapters']['controls']['chapters']['default'];
		$out = atelier_render_day_chapters( array( 'chapters' => $def ) );
		if ( '' === $out ) {
			return $html;
		}
		$done = true;
		return $html . '<div class="atelier-block atelier-block--day-chapters alignfull">' . $out . '</div>';
	},
	10,
	2
);
