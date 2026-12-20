<?php
/**
 * Google Drive API v3 przez konto usługi (tylko odczyt).
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

/**
 * Połączenie z Google Drive.
 */
final class GK_Drive {

	const SCOPE      = 'https://www.googleapis.com/auth/drive.readonly';
	const FOLDER     = 'application/vnd.google-apps.folder';
	const LIST_TTL   = 600;  // Lista zdjęć: 10 minut.
	const TOKEN_TTL  = 3000; // Token: 50 minut (Google wydaje na 60).
	const FILE_FIELDS = 'id,name,mimeType,size,modifiedTime,thumbnailLink,imageMediaMetadata(width,height,rotation)';

	/**
	 * Adres API (filtr na potrzeby testów).
	 */
	public static function api() {
		return untrailingslashit( apply_filters( 'gk_drive_api_base', 'https://www.googleapis.com/drive/v3' ) );
	}

	/**
	 * Dane klucza JSON konta usługi albo null.
	 */
	public static function credentials() {
		$raw = get_option( 'gk_service_account', '' );
		if ( ! $raw ) {
			return null;
		}
		$json = json_decode( $raw, true );
		return ( is_array( $json ) && ! empty( $json['client_email'] ) && ! empty( $json['private_key'] ) ) ? $json : null;
	}

	/**
	 * E-mail konta usługi (do udostępniania folderów).
	 */
	public static function client_email() {
		$c = self::credentials();
		return $c ? (string) $c['client_email'] : '';
	}

	/**
	 * Base64 URL.
	 *
	 * @param string $s Dane.
	 */
	private static function b64( $s ) {
		return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' );
	}

	/**
	 * Token dostępu (JWT RS256 → OAuth), cache 50 minut.
	 *
	 * @param bool $force Pobierz nowy.
	 * @return string|WP_Error
	 */
	public static function token( $force = false ) {
		$c = self::credentials();
		if ( ! $c ) {
			return new WP_Error( 'gk_no_key', __( 'Brak klucza konta usługi Google. Wklej go w Galerie klientów → Ustawienia.', 'galerie-klientow' ) );
		}
		$key = 'gk_token_' . md5( $c['client_email'] . ( $c['private_key_id'] ?? '' ) );
		if ( ! $force ) {
			$cached = get_transient( $key );
			if ( $cached ) {
				return $cached;
			}
		}
		$aud   = ! empty( $c['token_uri'] ) ? $c['token_uri'] : 'https://oauth2.googleapis.com/token';
		$now   = time();
		$head  = self::b64( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
		$claim = self::b64(
			wp_json_encode(
				array(
					'iss'   => $c['client_email'],
					'scope' => self::SCOPE,
					'aud'   => $aud,
					'iat'   => $now - 30,
					'exp'   => $now + 3570,
				)
			)
		);
		$pkey = openssl_pkey_get_private( $c['private_key'] );
		if ( ! $pkey ) {
			return new WP_Error( 'gk_bad_key', __( 'Klucz prywatny w pliku JSON jest nieprawidłowy. Wklej cały, nieedytowany plik klucza.', 'galerie-klientow' ) );
		}
		$sig = '';
		if ( ! openssl_sign( $head . '.' . $claim, $sig, $pkey, OPENSSL_ALGO_SHA256 ) ) {
			return new WP_Error( 'gk_sign', __( 'Nie udało się podpisać tokenu (openssl).', 'galerie-klientow' ) );
		}
		$res = wp_remote_post(
			$aud,
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $head . '.' . $claim . '.' . self::b64( $sig ),
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'gk_net', sprintf( /* translators: %s błąd */ __( 'Brak połączenia z Google: %s', 'galerie-klientow' ), $res->get_error_message() ) );
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $body['access_token'] ) ) {
			$msg = $body['error_description'] ?? ( $body['error'] ?? wp_remote_retrieve_response_code( $res ) );
			return new WP_Error( 'gk_token', sprintf( /* translators: %s opis */ __( 'Google odrzucił klucz konta usługi: %s. Sprawdź, czy klucz nie został usunięty w Google Cloud.', 'galerie-klientow' ), $msg ) );
		}
		set_transient( $key, $body['access_token'], min( self::TOKEN_TTL, max( 60, (int) ( $body['expires_in'] ?? 3600 ) - 600 ) ) );
		return $body['access_token'];
	}

	/**
	 * Zapytanie GET do API (JSON).
	 *
	 * @param string $path  Ścieżka, np. /files.
	 * @param array  $query Parametry.
	 * @return array|WP_Error
	 */
	public static function get( $path, $query = array() ) {
		$token = self::token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$query += array( 'supportsAllDrives' => 'true' );
		$url    = self::api() . $path . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
		for ( $try = 0; $try < 2; $try++ ) {
			$res = wp_remote_get( $url, array( 'timeout' => 25, 'headers' => array( 'Authorization' => 'Bearer ' . $token ) ) );
			if ( is_wp_error( $res ) ) {
				return new WP_Error( 'gk_net', sprintf( /* translators: %s błąd */ __( 'Brak połączenia z Google Drive: %s', 'galerie-klientow' ), $res->get_error_message() ) );
			}
			$code = (int) wp_remote_retrieve_response_code( $res );
			if ( 401 === $code && 0 === $try ) {
				$token = self::token( true ); // Token unieważniony — pobierz nowy i powtórz.
				if ( is_wp_error( $token ) ) {
					return $token;
				}
				continue;
			}
			break;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 400 ) {
			return self::api_error( $code, is_array( $body ) ? $body : array() );
		}
		return is_array( $body ) ? $body : new WP_Error( 'gk_json', __( 'Nieczytelna odpowiedź Google Drive.', 'galerie-klientow' ) );
	}

	/**
	 * Czytelny komunikat błędu API.
	 *
	 * @param int   $code Kod HTTP.
	 * @param array $body Odpowiedź.
	 */
	private static function api_error( $code, $body ) {
		$reason = $body['error']['errors'][0]['reason'] ?? '';
		$msg    = $body['error']['message'] ?? '';
		if ( 404 === $code ) {
			return new WP_Error(
				'gk_not_shared',
				sprintf(
					/* translators: %s e-mail konta usługi */
					__( 'Folder nie jest udostępniony dla %s (albo link jest błędny). Na Google Drive: Udostępnij → wpisz ten adres → rola „Przeglądający”.', 'galerie-klientow' ),
					self::client_email()
				),
				array( 'status' => 404 )
			);
		}
		if ( in_array( $reason, array( 'accessNotConfigured', 'SERVICE_DISABLED' ), true ) || false !== stripos( $msg, 'has not been used' ) || false !== stripos( $msg, 'is disabled' ) ) {
			return new WP_Error( 'gk_api_off', __( 'Google Drive API nie jest włączone w projekcie Google Cloud. Włącz je: Interfejsy API i usługi → Biblioteka → Google Drive API → Włącz.', 'galerie-klientow' ) );
		}
		if ( 403 === $code ) {
			return new WP_Error( 'gk_forbidden', sprintf( /* translators: %s opis */ __( 'Google Drive odmówił dostępu: %s', 'galerie-klientow' ), $msg ), array( 'status' => 403 ) );
		}
		return new WP_Error( 'gk_api', sprintf( /* translators: 1 kod, 2 opis */ __( 'Błąd Google Drive (%1$d): %2$s', 'galerie-klientow' ), $code, $msg ), array( 'status' => $code ) );
	}

	/**
	 * Wszystkie elementy folderu (zdjęcia i podfoldery), z paginacją.
	 *
	 * @param string $folder ID folderu.
	 * @param bool   $with_folders Także podfoldery.
	 * @return array|WP_Error
	 */
	public static function list_folder( $folder, $with_folders = true ) {
		$types = "mimeType contains 'image/'" . ( $with_folders ? " or mimeType = '" . self::FOLDER . "'" : '' );
		$items = array();
		$page  = '';
		do {
			$q = array(
				'q'                         => "'" . $folder . "' in parents and trashed = false and (" . $types . ')',
				'pageSize'                  => 1000,
				'orderBy'                   => 'name_natural',
				'fields'                    => 'nextPageToken,files(' . self::FILE_FIELDS . ')',
				'includeItemsFromAllDrives' => 'true',
			);
			if ( $page ) {
				$q['pageToken'] = $page;
			}
			$res = self::get( '/files', $q );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$items = array_merge( $items, $res['files'] ?? array() );
			$page  = $res['nextPageToken'] ?? '';
		} while ( $page && count( $items ) < 20000 );
		return $items;
	}

	/**
	 * Uproszczony opis pliku do zapisania w cache.
	 *
	 * @param array  $f       Plik z API.
	 * @param string $section ID sekcji.
	 */
	private static function file_row( $f, $section ) {
		$m = $f['imageMediaMetadata'] ?? array();
		$w = (int) ( $m['width'] ?? 0 );
		$h = (int) ( $m['height'] ?? 0 );
		if ( in_array( (int) ( $m['rotation'] ?? 0 ), array( 1, 3 ), true ) ) {
			list( $w, $h ) = array( $h, $w );
		}
		return array(
			'id'      => (string) $f['id'],
			'name'    => (string) $f['name'],
			'mime'    => preg_match( '~^image/[a-z0-9.+-]+$~i', (string) ( $f['mimeType'] ?? '' ) ) ? $f['mimeType'] : 'image/jpeg',
			'size'    => (int) ( $f['size'] ?? 0 ),
			'mod'     => (string) ( $f['modifiedTime'] ?? '' ),
			'thumb'   => (string) ( $f['thumbnailLink'] ?? '' ),
			'w'       => $w ? $w : 3,
			'h'       => $h ? $h : 2,
			'section' => $section,
		);
	}

	/**
	 * Lista zdjęć galerii: sekcje (podfoldery, 1 poziom) i pliki.
	 *
	 * @param int         $gallery ID galerii.
	 * @param bool|string $mode    false = cache 10 min; true = wymuś odświeżenie; 'stale' = zgoda na starszą listę.
	 * @return array|WP_Error
	 */
	public static function gallery_data( $gallery, $mode = false ) {
		$gallery = (int) $gallery;
		$stored  = get_post_meta( $gallery, '_gk_list', true );
		$fresh   = get_transient( 'gk_fresh_' . $gallery );
		if ( true !== $mode && is_array( $stored ) && ( $fresh || 'stale' === $mode ) ) {
			return $stored;
		}
		// Ktoś już odświeża — nie dubluj zapytań (np. 40 miniatur naraz).
		if ( true !== $mode && is_array( $stored ) && get_transient( 'gk_lock_' . $gallery ) ) {
			return $stored;
		}
		set_transient( 'gk_lock_' . $gallery, 1, 30 );
		$data = self::fetch_gallery( $gallery );
		delete_transient( 'gk_lock_' . $gallery );
		if ( is_wp_error( $data ) ) {
			update_post_meta( $gallery, '_gk_list_error', $data->get_error_message() );
			return ( true !== $mode && is_array( $stored ) ) ? $stored : $data;
		}
		update_post_meta( $gallery, '_gk_list', $data );
		delete_post_meta( $gallery, '_gk_list_error' );
		set_transient( 'gk_fresh_' . $gallery, 1, self::LIST_TTL );
		return $data;
	}

	/**
	 * Pobranie listy z Drive.
	 *
	 * @param int $gallery ID galerii.
	 * @return array|WP_Error
	 */
	private static function fetch_gallery( $gallery ) {
		$folder = gk_gallery( $gallery )['folder'];
		if ( ! $folder ) {
			return new WP_Error( 'gk_no_folder', __( 'Wpisz link do folderu Google Drive.', 'galerie-klientow' ) );
		}
		$meta = self::get( '/files/' . rawurlencode( $folder ), array( 'fields' => 'id,name,mimeType' ) );
		if ( is_wp_error( $meta ) ) {
			return $meta;
		}
		if ( self::FOLDER !== ( $meta['mimeType'] ?? '' ) ) {
			return new WP_Error( 'gk_not_folder', __( 'Ten link prowadzi do pliku, a nie do folderu. Wklej link do folderu z sesją.', 'galerie-klientow' ) );
		}
		$items = self::list_folder( $folder );
		if ( is_wp_error( $items ) ) {
			return $items;
		}
		$main     = array( 'id' => '', 'name' => '', 'files' => array() );
		$sections = array();
		$files    = array();
		foreach ( $items as $it ) {
			if ( self::FOLDER === ( $it['mimeType'] ?? '' ) ) {
				$sub = self::list_folder( $it['id'], false );
				if ( is_wp_error( $sub ) ) {
					return $sub;
				}
				$sec = array( 'id' => (string) $it['id'], 'name' => (string) $it['name'], 'files' => array() );
				foreach ( $sub as $f ) {
					$row                  = self::file_row( $f, $sec['id'] );
					$files[ $row['id'] ]  = $row;
					$sec['files'][]       = $row['id'];
				}
				if ( $sec['files'] ) {
					$sections[] = $sec;
				}
			} else {
				$row                 = self::file_row( $it, '' );
				$files[ $row['id'] ] = $row;
				$main['files'][]     = $row['id'];
			}
		}
		if ( $main['files'] ) {
			array_unshift( $sections, $main );
		}
		return array(
			'name'     => (string) ( $meta['name'] ?? '' ),
			'sections' => $sections,
			'files'    => $files,
			'time'     => time(),
		);
	}

	/**
	 * Miniatura w wybranym rozmiarze (bajty i typ).
	 *
	 * @param array $file Plik z listy.
	 * @param int   $size Rozmiar.
	 * @return array|WP_Error [ 'body' => ..., 'type' => ... ]
	 */
	public static function thumbnail( $file, $size ) {
		if ( empty( $file['thumb'] ) ) {
			return new WP_Error( 'gk_no_thumb', 'no thumbnail' );
		}
		$token = self::token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$url = preg_replace( '/=s\d+(-[a-z0-9-]*)?$/i', '', $file['thumb'] ) . '=s' . (int) $size;
		$res = wp_remote_get( $url, array( 'timeout' => 30, 'headers' => array( 'Authorization' => 'Bearer ' . $token ) ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$type = (string) wp_remote_retrieve_header( $res, 'content-type' );
		if ( 200 !== $code || 0 !== strpos( $type, 'image/' ) ) {
			return new WP_Error( 'gk_thumb_expired', 'thumbnail ' . $code, array( 'status' => $code ) );
		}
		return array( 'body' => wp_remote_retrieve_body( $res ), 'type' => $type );
	}

	/**
	 * Strumieniowanie oryginału (alt=media) kawałkami do funkcji $out — bez trzymania pliku w pamięci.
	 *
	 * @param string   $file_id ID pliku.
	 * @param callable $out     Wywoływana z każdym kawałkiem danych.
	 * @return true|WP_Error
	 */
	public static function stream( $file_id, callable $out ) {
		$token = self::token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$url    = self::api() . '/files/' . rawurlencode( $file_id ) . '?alt=media&supportsAllDrives=true';
		$status = 0;
		$error  = '';
		$ch     = curl_init( $url );
		$opts   = array(
			CURLOPT_HTTPHEADER     => array( 'Authorization: Bearer ' . $token ),
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 5,
			CURLOPT_CONNECTTIMEOUT => 20,
			CURLOPT_TIMEOUT        => 0,
			CURLOPT_BUFFERSIZE     => 256 * 1024,
			CURLOPT_HEADERFUNCTION => static function ( $ch, $line ) use ( &$status ) {
				if ( preg_match( '~^HTTP/\S+\s+(\d{3})~', $line, $m ) ) {
					$status = (int) $m[1];
				}
				return strlen( $line );
			},
			CURLOPT_WRITEFUNCTION  => static function ( $ch, $data ) use ( &$status, &$error, $out ) {
				if ( $status >= 400 ) {
					$error .= substr( $data, 0, 2000 );
				} else {
					$out( $data );
				}
				return strlen( $data );
			},
		);
		$bundle = ABSPATH . WPINC . '/certificates/ca-bundle.crt';
		if ( is_readable( $bundle ) ) {
			$opts[ CURLOPT_CAINFO ] = $bundle;
		}
		curl_setopt_array( $ch, $opts );
		$ok  = curl_exec( $ch );
		$err = curl_error( $ch );
		if ( false === $ok || $status >= 400 ) {
			return new WP_Error( 'gk_stream', $err ? $err : 'HTTP ' . $status . ' ' . $error, array( 'status' => $status ) );
		}
		return true;
	}
}
