<?php
/**
 * Kategorie wzorców bloków (pliki wzorców: /patterns/*.php — rejestrowane automatycznie przez WordPress).
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_block_pattern_category( 'atelier-sections', array( 'label' => __( 'Atelier — sekcje', 'atelier' ) ) );
		register_block_pattern_category( 'atelier-pages', array( 'label' => __( 'Atelier — całe strony', 'atelier' ) ) );
	}
);

/**
 * Treść wzorca z pliku (np. do utworzenia stron przy aktywacji).
 *
 * @param string $slug Nazwa pliku bez .php.
 */
function atelier_pattern_content( $slug ) {
	$file = ATELIER_DIR . '/patterns/' . sanitize_file_name( $slug ) . '.php';
	if ( ! is_readable( $file ) ) {
		return '';
	}
	ob_start();
	include $file;
	return trim( (string) ob_get_clean() );
}

/**
 * Adres obrazu demonstracyjnego z motywu (do wzorców).
 *
 * @param int $n Numer 1–16.
 */
function atelier_demo_img( $n ) {
	return esc_url( ATELIER_URI . '/assets/demo/demo-' . str_pad( (string) (int) $n, 2, '0', STR_PAD_LEFT ) . '.jpg' );
}

/* Bieżący rok w stopce: [atelier_year] */
/* Nazwa marki w stopce: [atelier_brand] (Ustawienia strony → nazwa, a gdy pusta — tytuł witryny) */
add_shortcode( 'atelier_brand', static fn() => esc_html( (string) ( atelier_option( 'brand_name', '' ) ?: get_bloginfo( 'name' ) ) ) );
add_shortcode( 'atelier_year', static fn() => esc_html( wp_date( 'Y' ) ) );
