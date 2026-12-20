<?php
/**
 * Funkcje pomocnicze: ustawienia galerii, adresy, wyłączanie cache.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

/** Dozwolone rozmiary miniatur (dłuższy bok w px). */
const GK_SIZES = array( 400, 800, 1200, 1600, 2048, 2560 );

/**
 * Ustawienia jednej galerii (meta) z wartościami domyślnymi.
 *
 * @param int $id ID galerii.
 */
function gk_gallery( $id ) {
	$id  = (int) $id;
	$get = static fn( $k, $d = '' ) => ( '' !== ( $v = get_post_meta( $id, $k, true ) ) ) ? $v : $d;
	return array(
		'id'         => $id,
		'folder'     => (string) $get( '_gk_folder' ),
		'password'   => (string) $get( '_gk_password' ),
		'date'       => (string) $get( '_gk_date' ),
		'expires'    => (string) $get( '_gk_expires' ),
		'cover'      => (string) $get( '_gk_cover' ),
		'select'     => (int) $get( '_gk_allow_select', 1 ),
		'limit'      => (int) $get( '_gk_limit', 0 ),
		'dl_single'  => (int) $get( '_gk_dl_single', 1 ),
		'dl_zip'     => (int) $get( '_gk_dl_zip', 1 ),
	);
}

/**
 * Wyciąga ID folderu z linku Google Drive albo zwraca samo ID.
 *
 * @param string $value Link lub ID.
 */
function gk_parse_folder_id( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '~/folders/([A-Za-z0-9_-]{10,})~', $value, $m ) ) {
		return $m[1];
	}
	if ( preg_match( '~[?&]id=([A-Za-z0-9_-]{10,})~', $value, $m ) ) {
		return $m[1];
	}
	return preg_match( '~^[A-Za-z0-9_-]{10,}$~', $value ) ? $value : '';
}

/**
 * Czy galeria wygasła (po końcu dnia wygaśnięcia, w strefie czasowej strony).
 *
 * @param array $g Galeria.
 */
function gk_is_expired( $g ) {
	if ( empty( $g['expires'] ) ) {
		return false;
	}
	$end = date_create_immutable( $g['expires'] . ' 23:59:59', wp_timezone() );
	return $end && time() > $end->getTimestamp();
}

/**
 * Adres zdjęcia przez proxy wtyczki.
 *
 * @param int        $gallery ID galerii.
 * @param string     $file    ID pliku na Drive.
 * @param int|string $size    Rozmiar albo 'full' (oryginał do pobrania).
 */
function gk_media_url( $gallery, $file, $size ) {
	return home_url( '/gk-media/' . (int) $gallery . '/' . rawurlencode( $file ) . '/' . $size . '/' );
}

/**
 * Adres paczki ZIP.
 *
 * @param int    $gallery ID galerii.
 * @param string $scope   all | selected | section:<id>.
 */
function gk_zip_url( $gallery, $scope ) {
	return add_query_arg( 'zakres', rawurlencode( $scope ), home_url( '/gk-zip/' . (int) $gallery . '/' ) );
}

/**
 * Strony galerii i pliki nie mogą trafić do cache serwera/wtyczek cache.
 *
 * @param bool $browser_nocache Czy wyłączyć też cache przeglądarki.
 */
function gk_no_page_cache( $browser_nocache = true ) {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( ! defined( 'DONOTCACHEOBJECT' ) ) {
		define( 'DONOTCACHEOBJECT', true );
	}
	if ( ! defined( 'DONOTCDN' ) ) {
		define( 'DONOTCDN', true );
	}
	do_action( 'litespeed_control_set_nocache', 'galerie-klientow' );
	if ( ! headers_sent() ) {
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'X-Robots-Tag: noindex, nofollow', true );
		if ( $browser_nocache ) {
			nocache_headers();
		}
	}
}

/**
 * Nazwa pliku bez rozszerzenia.
 *
 * @param string $name Nazwa.
 */
function gk_basename_noext( $name ) {
	return preg_replace( '/\.[^.]+$/', '', (string) $name );
}

/**
 * E-mail do powiadomień.
 */
function gk_notify_email() {
	$e = (string) get_option( 'gk_notify_email', '' );
	return is_email( $e ) ? $e : get_option( 'admin_email' );
}

/**
 * Liczba ze słowem w poprawnej formie (1 zdjęcie, 2 zdjęcia, 5 zdjęć).
 *
 * @param int $n Liczba.
 */
function gk_photos( $n ) {
	$n = (int) $n;
	if ( 1 === $n ) {
		return '1 zdjęcie';
	}
	$m10  = $n % 10;
	$m100 = $n % 100;
	return $n . ( $m10 >= 2 && $m10 <= 4 && ( $m100 < 12 || $m100 > 14 ) ? ' zdjęcia' : ' zdjęć' );
}
