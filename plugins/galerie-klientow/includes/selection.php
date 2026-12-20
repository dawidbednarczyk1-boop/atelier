<?php
/**
 * Wybór zdjęć przez klienta (serduszka), wysyłka wyboru do fotografa.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wybrane pliki (ID z Drive).
 *
 * @param int $id ID galerii.
 */
function gk_get_selection( $id ) {
	$s = get_post_meta( (int) $id, '_gk_selection', true );
	return is_array( $s ) ? array_values( array_unique( array_map( 'strval', $s ) ) ) : array();
}

/**
 * Stan wyboru.
 *
 * @param int $id ID galerii.
 */
function gk_selection_state( $id ) {
	return array(
		'locked'  => (bool) get_post_meta( $id, '_gk_sel_locked', true ),
		'sent'    => (string) get_post_meta( $id, '_gk_sel_sent', true ),
		'message' => (string) get_post_meta( $id, '_gk_sel_message', true ),
	);
}

/**
 * Wspólne sprawdzenie żądania AJAX: nonce + dostęp + galeria aktywna.
 *
 * @return array Galeria.
 */
function gk_ajax_gallery() {
	$id = isset( $_POST['gallery'] ) ? (int) $_POST['gallery'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	gk_no_page_cache();
	if ( ! $id || GK_CPT !== get_post_type( $id ) || ! check_ajax_referer( 'gk_gallery_' . $id, 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Sesja wygasła. Odśwież stronę.', 'galerie-klientow' ) ), 403 );
	}
	$g = gk_gallery( $id );
	if ( gk_is_expired( $g ) && ! gk_is_admin_preview( $id ) ) {
		wp_send_json_error( array( 'message' => __( 'Galeria wygasła.', 'galerie-klientow' ) ), 410 );
	}
	if ( ! gk_has_access( $g ) ) {
		wp_send_json_error( array( 'message' => __( 'Brak dostępu.', 'galerie-klientow' ) ), 403 );
	}
	if ( ! $g['select'] ) {
		wp_send_json_error( array( 'message' => __( 'Wybór zdjęć jest wyłączony.', 'galerie-klientow' ) ), 403 );
	}
	return $g;
}

foreach ( array( 'gk_toggle', 'gk_submit' ) as $gk_action ) {
	add_action( 'wp_ajax_' . $gk_action, 'gk_ajax_' . substr( $gk_action, 3 ) );
	add_action( 'wp_ajax_nopriv_' . $gk_action, 'gk_ajax_' . substr( $gk_action, 3 ) );
}

/**
 * Zaznaczenie / odznaczenie zdjęcia.
 */
function gk_ajax_toggle() {
	$g   = gk_ajax_gallery();
	$id  = $g['id'];
	$fid = isset( $_POST['file'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) wp_unslash( $_POST['file'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$on  = ! empty( $_POST['on'] ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( gk_selection_state( $id )['locked'] ) {
		wp_send_json_error( array( 'message' => __( 'Wybór został już wysłany do fotografa.', 'galerie-klientow' ) ), 409 );
	}
	$data = GK_Drive::gallery_data( $id, 'stale' );
	if ( ! is_array( $data ) || ! isset( $data['files'][ $fid ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Nie ma takiego zdjęcia w galerii.', 'galerie-klientow' ) ), 404 );
	}
	$sel = gk_get_selection( $id );
	$has = in_array( $fid, $sel, true );
	if ( $on && ! $has ) {
		if ( $g['limit'] > 0 && count( $sel ) >= $g['limit'] ) {
			/* translators: %d limit */
			wp_send_json_error( array( 'message' => sprintf( __( 'Osiągnięto limit %d zdjęć. Odznacz inne zdjęcie, aby wybrać to.', 'galerie-klientow' ), $g['limit'] ), 'selection' => $sel ), 409 );
		}
		$sel[] = $fid;
	} elseif ( ! $on && $has ) {
		$sel = array_values( array_diff( $sel, array( $fid ) ) );
	}
	update_post_meta( $id, '_gk_selection', $sel );
	wp_send_json_success( array( 'selection' => $sel ) );
}

/**
 * Wysłanie wyboru do fotografa.
 */
function gk_ajax_submit() {
	$g  = gk_ajax_gallery();
	$id = $g['id'];
	if ( gk_selection_state( $id )['locked'] ) {
		wp_send_json_error( array( 'message' => __( 'Wybór został już wysłany.', 'galerie-klientow' ) ), 409 );
	}
	$sel = gk_get_selection( $id );
	if ( ! $sel ) {
		wp_send_json_error( array( 'message' => __( 'Najpierw zaznacz zdjęcia serduszkiem.', 'galerie-klientow' ) ), 400 );
	}
	$msg = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$msg = mb_substr( $msg, 0, 5000 );
	update_post_meta( $id, '_gk_sel_locked', 1 );
	update_post_meta( $id, '_gk_sel_sent', current_time( 'mysql' ) );
	update_post_meta( $id, '_gk_sel_message', $msg );

	$names = gk_selection_names( $id );
	$title = get_the_title( $id );
	$body  = sprintf( /* translators: 1 galeria, 2 liczba */ __( 'Klient wysłał wybór zdjęć z galerii „%1$s” (%2$s).', 'galerie-klientow' ), $title, gk_photos( count( $names ) ) ) . "\n\n";
	if ( '' !== $msg ) {
		$body .= __( 'Wiadomość od klienta:', 'galerie-klientow' ) . "\n" . $msg . "\n\n";
	}
	$body .= __( 'Do Lightrooma (Filtr biblioteki → Tekst → Nazwa pliku → Zawiera):', 'galerie-klientow' ) . "\n" . implode( ' ', array_map( 'gk_basename_noext', array_filter( $names, static fn( $n ) => 0 !== strpos( $n, '(' ) ) ) ) . "\n\n";
	$body .= __( 'Lista plików:', 'galerie-klientow' ) . "\n" . implode( "\n", $names ) . "\n\n";
	$body .= __( 'Galeria w panelu:', 'galerie-klientow' ) . ' ' . admin_url( 'post.php?post=' . $id . '&action=edit' ) . "\n";
	/* translators: 1 galeria, 2 liczba */
	$sent = wp_mail( gk_notify_email(), sprintf( __( 'Wybór zdjęć: %1$s (%2$d)', 'galerie-klientow' ), $title, count( $names ) ), $body );
	if ( ! $sent ) {
		error_log( 'Galerie Klientów: nie udało się wysłać e-maila z wyborem (galeria ' . $id . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}
	wp_send_json_success( array( 'message' => __( 'Dziękujemy! Wybór został wysłany do fotografa.', 'galerie-klientow' ) ) );
}

/**
 * Nazwy wybranych plików w kolejności galerii.
 *
 * @param int $id ID galerii.
 */
function gk_selection_names( $id ) {
	$sel  = array_flip( gk_get_selection( $id ) );
	$data = get_post_meta( $id, '_gk_list', true );
	$out  = array();
	if ( is_array( $data ) ) {
		foreach ( $data['sections'] as $sec ) {
			foreach ( $sec['files'] as $fid ) {
				if ( isset( $sel[ $fid ] ) ) {
					$out[] = $data['files'][ $fid ]['name'];
					unset( $sel[ $fid ] );
				}
			}
		}
	}
	// Pliki usunięte już z Drive: zostaw ID, żeby nie zgubić informacji.
	foreach ( array_keys( $sel ) as $fid ) {
		$out[] = '(usunięty z Drive) ' . $fid;
	}
	return $out;
}
