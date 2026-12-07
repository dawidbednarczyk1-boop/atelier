<?php
/**
 * Opcje wyglądu galerii: domyślne (Ustawienia strony → Galerie) i nadpisywane w każdej historii
 * (panel „Wygląd galerii” przy edycji historii/realizacji).
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dostępne opcje: klucz => [etykieta, [wartość => opis]].
 */
function atelier_gallery_option_defs() {
	return array(
		'gallery_style' => array(
			__( 'Styl galerii', 'atelier' ),
			array(
				'editorial' => __( 'Edytorski — magazynowa kompozycja (automatyczna)', 'atelier' ),
				'masonry'   => __( 'Masonry — kolumny, pełne kadry', 'atelier' ),
				'justified' => __( 'Rzędy — równe wiersze, pełne kadry', 'atelier' ),
				'grid'      => __( 'Siatka — równe kafelki', 'atelier' ),
				'mosaic'    => __( 'Kolaż — mozaika dużych i małych kafelków', 'atelier' ),
				'column'    => __( 'Kolumna — zdjęcia jedno pod drugim, duże', 'atelier' ),
				'filmstrip' => __( 'Taśma filmowa — przewijana w poziomie', 'atelier' ),
				'slider'    => __( 'Pokaz slajdów — duże zdjęcie + miniatury', 'atelier' ),
			),
		),
		'g_columns'     => array( __( 'Liczba kolumn (masonry, siatka, kolaż, rzędy)', 'atelier' ), array( '2' => '2', '3' => '3', '4' => '4' ) ),
		'g_gap'         => array( __( 'Odstępy między zdjęciami', 'atelier' ), array( 'none' => __( 'Brak', 'atelier' ), 'small' => __( 'Małe', 'atelier' ), 'medium' => __( 'Średnie', 'atelier' ), 'large' => __( 'Duże', 'atelier' ) ) ),
		'g_ratio'       => array( __( 'Proporcje kafelków (siatka)', 'atelier' ), array( '4x5' => __( 'Pionowe 4:5', 'atelier' ), '1x1' => __( 'Kwadrat 1:1', 'atelier' ), '3x2' => __( 'Poziome 3:2', 'atelier' ), 'original' => __( 'Oryginalne (bez kadrowania)', 'atelier' ) ) ),
		'g_hover'       => array( __( 'Efekt po najechaniu', 'atelier' ), array( 'zoom' => __( 'Delikatne powiększenie', 'atelier' ), 'bw' => __( 'Czarno-białe → kolor', 'atelier' ), 'dim' => __( 'Wyróżnienie (pozostałe przygasają)', 'atelier' ), 'none' => __( 'Brak', 'atelier' ) ) ),
		'g_lightbox'    => array( __( 'Powiększanie po kliknięciu (lightbox)', 'atelier' ), array( 'on' => __( 'Włączone', 'atelier' ), 'off' => __( 'Wyłączone', 'atelier' ) ) ),
		'g_captions'    => array( __( 'Podpisy pod zdjęciami', 'atelier' ), array( 'show' => __( 'Pokazuj', 'atelier' ), 'hide' => __( 'Ukryj (tylko w powiększeniu)', 'atelier' ) ) ),
	);
}

/**
 * Domyślne wartości (globalne).
 */
function atelier_gallery_option_defaults() {
	return array(
		'gallery_style' => 'editorial',
		'g_columns'     => '3',
		'g_gap'         => 'medium',
		'g_ratio'       => '4x5',
		'g_hover'       => 'zoom',
		'g_lightbox'    => 'on',
		'g_captions'    => 'show',
		'lb_theme'      => 'dark',
		'lb_thumbs'     => 1,
		'lb_autoplay'   => 1,
	);
}

/**
 * Opcje galerii danej realizacji (ustawienia historii → domyślne → wartości motywu).
 *
 * @param int $post_id ID realizacji.
 */
function atelier_gallery_options( $post_id = 0 ) {
	$defs = atelier_gallery_option_defs();
	$out  = array();
	foreach ( atelier_gallery_option_defaults() as $key => $fallback ) {
		$global = atelier_option( $key, $fallback );
		$val    = isset( $defs[ $key ] ) && $post_id ? (string) get_post_meta( $post_id, '_atelier_' . $key, true ) : '';
		if ( '' === $val || ( isset( $defs[ $key ] ) && ! isset( $defs[ $key ][1][ $val ] ) ) ) {
			$val = $global;
		}
		if ( isset( $defs[ $key ] ) && ! isset( $defs[ $key ][1][ (string) $val ] ) ) {
			$val = $fallback;
		}
		$out[ $key ] = $val;
	}
	return $out;
}
