<?php
/**
 * Proxy zdjęć (miniatury i oryginały) oraz strumieniowy ZIP.
 * Wydaje WYŁĄCZNIE pliki z listy folderu danej galerii i tylko osobie z dostępem.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'parse_request',
	static function ( $wp ) {
		if ( ! empty( $wp->query_vars['gk_media'] ) ) {
			gk_serve_media( (int) $wp->query_vars['gk_media'], (string) ( $wp->query_vars['gk_file'] ?? '' ), (string) ( $wp->query_vars['gk_size'] ?? '' ) );
		}
		if ( ! empty( $wp->query_vars['gk_zip'] ) ) {
			gk_serve_zip( (int) $wp->query_vars['gk_zip'] );
		}
	},
	1
);

/**
 * Zakończenie żądania błędem.
 *
 * @param int    $code Kod HTTP.
 * @param string $msg  Treść.
 */
function gk_http_error( $code, $msg ) {
	status_header( $code );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: no-store' );
	echo esc_html( $msg );
	exit;
}

/**
 * Wspólne sprawdzenie galerii i dostępu dla endpointów.
 *
 * @param int    $id          ID galerii.
 * @param string $public_file ID pliku, który może być okładką ekranu hasła.
 * @return array Galeria.
 */
function gk_endpoint_gallery( $id, $public_file = '' ) {
	gk_no_page_cache( false );
	if ( GK_CPT !== get_post_type( $id ) ) {
		gk_http_error( 404, 'Nie znaleziono.' );
	}
	$g = gk_gallery( $id );
	if ( gk_is_expired( $g ) && ! gk_is_admin_preview( $id ) ) {
		gk_http_error( 410, 'Galeria wygasła.' );
	}
	if ( ! gk_has_access( $g ) ) {
		// Wyjątek: zdjęcie okładki jest widoczne na ekranie hasła (tylko miniatura, tylko ten jeden plik).
		$cover = $public_file && 'publish' === get_post_status( $id ) ? gk_cover_file( get_post_meta( $id, '_gk_list', true ), $g ) : null;
		if ( ! $cover || $cover['id'] !== $public_file ) {
			gk_http_error( 403, 'Brak dostępu.' );
		}
	}
	return $g;
}

/**
 * Plik z listy galerii; jeśli go nie ma, jednorazowo odśwież listę (np. właśnie dodane zdjęcie).
 *
 * @param int    $id  ID galerii.
 * @param string $fid ID pliku.
 * @return array|null
 */
function gk_find_file( $id, $fid ) {
	$data = GK_Drive::gallery_data( $id, 'stale' );
	if ( is_array( $data ) && isset( $data['files'][ $fid ] ) ) {
		return $data['files'][ $fid ];
	}
	$data = gk_refresh_list_once( $id );
	return ( is_array( $data ) && isset( $data['files'][ $fid ] ) ) ? $data['files'][ $fid ] : null;
}

/**
 * Wymuszone odświeżenie listy, ale nie częściej niż raz na minutę:
 * gdy wiele miniatur naraz trafi na wygasłe linki, Drive jest pytany tylko raz.
 *
 * @param int $id ID galerii.
 * @return array|WP_Error|null
 */
function gk_refresh_list_once( $id ) {
	// Inne żądanie właśnie odświeża — poczekaj na nie (maks. 5 s).
	for ( $i = 0; $i < 20 && get_transient( 'gk_lock_' . $id ); $i++ ) {
		usleep( 250000 );
	}
	wp_cache_delete( $id, 'post_meta' );
	$list = get_post_meta( $id, '_gk_list', true );
	if ( is_array( $list ) && ( time() - (int) $list['time'] ) < MINUTE_IN_SECONDS ) {
		return $list;
	}
	return GK_Drive::gallery_data( $id, true );
}

/**
 * Wyłączenie buforowania i kompresji wyjścia (strumieniowanie dużych plików).
 */
function gk_prepare_stream() {
	if ( function_exists( 'apache_setenv' ) ) {
		@apache_setenv( 'no-gzip', '1' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	@ini_set( 'zlib.output_compression', 'Off' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.IniSet
	@ini_set( 'output_buffering', 'Off' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.IniSet
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	ignore_user_abort( false );
	header( 'X-Accel-Buffering: no' );
}

/**
 * Nagłówek Content-Disposition z nazwą w UTF-8.
 *
 * @param string $name Nazwa pliku.
 */
function gk_disposition( $name ) {
	$ascii = preg_replace( '/[^A-Za-z0-9._ -]/', '_', remove_accents( $name ) );
	return 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode( $name );
}

/**
 * Proxy pojedynczego zdjęcia.
 *
 * @param int    $id   ID galerii.
 * @param string $fid  ID pliku.
 * @param string $size Rozmiar lub 'full'.
 */
function gk_serve_media( $id, $fid, $size ) {
	$g    = gk_endpoint_gallery( $id, 'full' !== $size ? $fid : '' );
	$file = gk_find_file( $id, $fid );
	if ( ! $file ) {
		gk_http_error( 404, 'Nie znaleziono zdjęcia w tej galerii.' );
	}

	// Oryginał do pobrania.
	if ( 'full' === $size ) {
		if ( ! $g['dl_single'] && ! gk_is_admin_preview( $id ) ) {
			gk_http_error( 403, 'Pobieranie jest wyłączone.' );
		}
		gk_prepare_stream();
		header( 'Content-Type: ' . ( $file['mime'] ? $file['mime'] : 'application/octet-stream' ) );
		header( 'Content-Disposition: ' . gk_disposition( $file['name'] ) );
		header( 'Cache-Control: private, no-store' );
		if ( $file['size'] ) {
			header( 'Content-Length: ' . $file['size'] );
		}
		$res = GK_Drive::stream(
			$fid,
			static function ( $chunk ) {
				echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput
				flush();
			}
		);
		if ( is_wp_error( $res ) && ! headers_sent() ) {
			gk_http_error( 502, 'Nie udało się pobrać pliku z Google Drive.' );
		}
		exit;
	}

	$size = (int) $size;
	if ( ! in_array( $size, GK_SIZES, true ) ) {
		gk_http_error( 404, 'Nieprawidłowy rozmiar.' );
	}
	$etag = '"' . md5( $fid . '|' . $file['mod'] . '|' . $size . '|' . $file['size'] ) . '"';
	header( 'Cache-Control: private, max-age=604800' );
	header( 'ETag: ' . $etag );
	header( 'Vary: Cookie' );
	$inm = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? trim( (string) wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( $inm && in_array( $etag, array_map( 'trim', explode( ',', $inm ) ), true ) ) {
		status_header( 304 );
		exit;
	}

	$img = GK_Drive::thumbnail( $file, $size );
	if ( is_wp_error( $img ) && 'gk_no_thumb' !== $img->get_error_code() ) {
		// Link miniatury wygasł — odśwież listę i spróbuj ponownie.
		$data = gk_refresh_list_once( $id );
		if ( is_array( $data ) && isset( $data['files'][ $fid ] ) ) {
			$file = $data['files'][ $fid ];
			$img  = GK_Drive::thumbnail( $file, $size );
		}
	}
	if ( ! is_wp_error( $img ) ) {
		header( 'Content-Type: ' . $img['type'] );
		header( 'Content-Length: ' . strlen( $img['body'] ) );
		echo $img['body']; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	// Brak miniatury (np. świeżo wgrany plik) — wyślij oryginał.
	gk_prepare_stream();
	header( 'Content-Type: ' . ( $file['mime'] ? $file['mime'] : 'image/jpeg' ) );
	if ( $file['size'] ) {
		header( 'Content-Length: ' . $file['size'] );
	}
	$res = GK_Drive::stream(
		$fid,
		static function ( $chunk ) {
			echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput
			flush();
		}
	);
	if ( is_wp_error( $res ) && ! headers_sent() ) {
		gk_http_error( 502, 'Nie udało się pobrać zdjęcia z Google Drive.' );
	}
	exit;
}

/**
 * Strumieniowy ZIP: całość, sekcja albo wybrane.
 *
 * @param int $id ID galerii.
 */
function gk_serve_zip( $id ) {
	$g = gk_endpoint_gallery( $id );
	if ( ! $g['dl_zip'] && ! gk_is_admin_preview( $id ) ) {
		gk_http_error( 403, 'Pobieranie ZIP jest wyłączone.' );
	}
	$data = GK_Drive::gallery_data( $id, 'stale' );
	if ( is_wp_error( $data ) ) {
		gk_http_error( 502, $data->get_error_message() );
	}
	$scope    = isset( $_GET['zakres'] ) ? sanitize_text_field( wp_unslash( $_GET['zakres'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
	$selected = array_flip( gk_get_selection( $id ) );
	$names    = array();
	foreach ( $data['sections'] as $sec ) {
		$names[ $sec['id'] ] = $sec['name'];
	}
	$title = sanitize_file_name( remove_accents( get_the_title( $id ) ) );
	$title = $title ? $title : 'galeria';
	$list  = array();
	$fold  = true;
	if ( 0 === strpos( $scope, 'section:' ) ) {
		$sid  = substr( $scope, 8 );
		$fold = false;
		foreach ( $data['sections'] as $sec ) {
			if ( $sec['id'] === $sid ) {
				$list   = $sec['files'];
				$title .= $sec['name'] ? '-' . sanitize_file_name( remove_accents( $sec['name'] ) ) : '';
			}
		}
	} else {
		foreach ( $data['sections'] as $sec ) {
			foreach ( $sec['files'] as $fid ) {
				if ( 'selected' !== $scope || isset( $selected[ $fid ] ) ) {
					$list[] = $fid;
				}
			}
		}
		if ( 'selected' === $scope ) {
			$title .= '-wybrane';
		}
	}
	if ( ! $list ) {
		gk_http_error( 404, 'Brak zdjęć do pobrania.' );
	}

	gk_prepare_stream();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: ' . gk_disposition( $title . '.zip' ) );
	header( 'Cache-Control: private, no-store' );

	$zip = new GK_Zip();
	foreach ( $list as $fid ) {
		if ( connection_aborted() ) {
			exit;
		}
		$f    = $data['files'][ $fid ];
		$path = ( $fold && '' !== $f['section'] && isset( $names[ $f['section'] ] ) ) ? $names[ $f['section'] ] . '/' . $f['name'] : $f['name'];
		$zip->begin_file( $zip->unique_name( $path ), $f['mod'] ? (int) strtotime( $f['mod'] ) : time() );
		$res = GK_Drive::stream( $fid, array( $zip, 'write' ) );
		$zip->end_file();
		if ( is_wp_error( $res ) ) {
			error_log( 'Galerie Klientów: ZIP ' . $id . ', plik ' . $f['name'] . ': ' . $res->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		}
	}
	$zip->finish();
	exit;
}
