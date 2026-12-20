<?php
/**
 * Dostęp do galerii: hasło → ciasteczko HMAC (30 dni), podgląd dla administratora.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nazwa ciasteczka galerii.
 *
 * @param int $id ID galerii.
 */
function gk_cookie_name( $id ) {
	return 'gk_access_' . (int) $id;
}

/**
 * Wartość ciasteczka: HMAC(id + hasło). Zmiana hasła unieważnia stare dostępy.
 *
 * @param array $g Galeria.
 */
function gk_access_token( $g ) {
	return hash_hmac( 'sha256', $g['id'] . '|' . $g['password'], wp_salt( 'auth' ) );
}

/**
 * Czy bieżąca osoba to administrator z podglądem galerii.
 *
 * @param int $id ID galerii.
 */
function gk_is_admin_preview( $id ) {
	return is_user_logged_in() && current_user_can( 'edit_post', (int) $id );
}

/**
 * Czy bieżąca osoba ma dostęp do galerii.
 *
 * @param array $g Galeria.
 */
function gk_has_access( $g ) {
	if ( gk_is_admin_preview( $g['id'] ) ) {
		return true;
	}
	if ( 'publish' !== get_post_status( $g['id'] ) || '' === $g['password'] ) {
		return false;
	}
	$c = isset( $_COOKIE[ gk_cookie_name( $g['id'] ) ] ) ? (string) wp_unslash( $_COOKIE[ gk_cookie_name( $g['id'] ) ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return '' !== $c && hash_equals( gk_access_token( $g ), $c );
}

/**
 * Ustawienie ciasteczka dostępu.
 *
 * @param array $g Galeria.
 */
function gk_grant_access( $g ) {
	$path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	setcookie(
		gk_cookie_name( $g['id'] ),
		gk_access_token( $g ),
		array(
			'expires'  => time() + 30 * DAY_IN_SECONDS,
			'path'     => $path ? $path : '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);
}

/**
 * Adres IP odwiedzającego. Gdy serwer stoi za lokalnym proxy (np. zapora WAF), bierze adres z X-Forwarded-For,
 * żeby blokada po błędnych hasłach nie objęła wszystkich klientów naraz.
 */
function gk_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( $ip && ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
		foreach ( array( 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP' ) as $h ) {
			if ( ! empty( $_SERVER[ $h ] ) ) {
				$first = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ) )[0] );
				if ( filter_var( $first, FILTER_VALIDATE_IP ) ) {
					return $first;
				}
			}
		}
	}
	return $ip;
}

/**
 * Prosta ochrona przed zgadywaniem hasła: 10 prób na 15 minut z jednego adresu IP i galerii.
 *
 * @param int  $id  ID galerii.
 * @param bool $add Zapisz nieudaną próbę.
 */
function gk_rate_limited( $id, $add = false ) {
	$key = 'gk_fail_' . md5( gk_client_ip() . '|' . $id );
	$n   = (int) get_transient( $key );
	if ( $add ) {
		set_transient( $key, ++$n, 15 * MINUTE_IN_SECONDS );
	}
	return $n >= 10;
}

/**
 * Obsługa formularza hasła (POST na adres galerii).
 *
 * @param array $g Galeria.
 * @return string Komunikat błędu albo ''.
 */
function gk_handle_password( $g ) {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['gk_password'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return '';
	}
	if ( gk_rate_limited( $g['id'] ) ) {
		return __( 'Zbyt wiele prób. Spróbuj ponownie za kilkanaście minut.', 'galerie-klientow' );
	}
	$pass = trim( (string) wp_unslash( $_POST['gk_password'] ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	if ( '' !== $g['password'] && hash_equals( $g['password'], $pass ) ) {
		gk_grant_access( $g );
		wp_safe_redirect( get_permalink( $g['id'] ) );
		exit;
	}
	gk_rate_limited( $g['id'], true );
	return __( 'Nieprawidłowe hasło. Sprawdź wiadomość od fotografa i spróbuj ponownie.', 'galerie-klientow' );
}
