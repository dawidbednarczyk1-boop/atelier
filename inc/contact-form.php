<?php
/**
 * Formularz zapytania o termin.
 *
 * Bezpieczeństwo i antyspam (zgodne z cache stron — bez nonce w HTML):
 *  - pułapka „honeypot” (pole niewidoczne dla ludzi),
 *  - token ustawiany przez JavaScript po kilku sekundach (boty bez JS / zbyt szybkie odrzucane),
 *  - limit 5 zapytań na godzinę z jednego adresu IP (skrót IP, bez przechowywania adresu),
 *  - limit linków w treści, walidacja i sanitizacja wszystkich pól,
 *  - opcjonalnie Cloudflare Turnstile (darmowy, bez „klikania obrazków”).
 *
 * Wiadomość trafia na e-mail z Ustawień strony (Reply-To: klient) i do archiwum Kokpit → Zapytania.
 * Archiwum jest automatycznie czyszczone po N dniach (RODO — ograniczenie przechowywania).
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render formularza (blok atelier/contact-form).
 *
 * @param array $a Atrybuty.
 */
function atelier_render_contact_form( $a ) {
	$types    = atelier_session_types();
	$selected = isset( $_GET['rodzaj'] ) ? sanitize_title( wp_unslash( $_GET['rodzaj'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$privacy  = (int) atelier_option( 'privacy_page' ) ? get_permalink( (int) atelier_option( 'privacy_page' ) ) : get_privacy_policy_url();
	$consent  = esc_html( atelier_option( 'form_consent' ) );
	if ( $privacy ) {
		$consent .= ' <a href="' . esc_url( $privacy ) . '" target="_blank">' . esc_html__( 'Polityka prywatności', 'atelier' ) . '</a>.';
	}
	$site_key = atelier_option( 'turnstile_site' );
	if ( $site_key && atelier_option( 'turnstile_secret' ) ) {
		wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}

	$field = static function ( $name, $label, $input, $required = false, $hint = '' ) {
		return '<div class="atelier-form__field atelier-form__field--' . esc_attr( $name ) . '"><label for="af-' . esc_attr( $name ) . '">' . esc_html( $label ) . ( $required ? ' <span class="atelier-form__req" aria-hidden="true">*</span>' : ' <span class="atelier-form__opt">' . esc_html__( '(opcjonalnie)', 'atelier' ) . '</span>' ) . '</label>' . $input . ( $hint ? '<p class="atelier-form__hint" id="af-' . esc_attr( $name ) . '-hint">' . esc_html( $hint ) . '</p>' : '' ) . '<p class="atelier-form__error" id="af-' . esc_attr( $name ) . '-error" hidden></p></div>';
	};

	$options = '<option value="">' . esc_html__( '— wybierz —', 'atelier' ) . '</option>';
	foreach ( $types as $slug => $label ) {
		$options .= '<option value="' . esc_attr( $slug ) . '"' . selected( $selected, $slug, false ) . '>' . esc_html( $label ) . '</option>';
	}

	$html  = '<form class="atelier-form" id="formularz" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" novalidate data-endpoint="' . esc_url( rest_url( 'atelier/v1/contact' ) ) . '">';
	$html .= '<input type="hidden" name="action" value="atelier_contact">';
	$html .= '<input type="hidden" name="atelier_check" value="">';
	$html .= '<input type="hidden" name="atelier_return" value="">';
	$html .= '<div class="atelier-form__hp" aria-hidden="true"><label for="af-website">Website</label><input type="text" id="af-website" name="website" tabindex="-1" autocomplete="off"></div>';
	$html .= '<div class="atelier-form__grid">';
	$html .= $field( 'name', __( 'Imię i nazwisko', 'atelier' ), '<input type="text" id="af-name" name="name" required maxlength="100" autocomplete="name" aria-describedby="af-name-error">', true );
	$html .= $field( 'email', __( 'Adres e-mail', 'atelier' ), '<input type="email" id="af-email" name="email" required maxlength="150" autocomplete="email" aria-describedby="af-email-error">', true );
	$html .= $field( 'phone', __( 'Numer telefonu', 'atelier' ), '<input type="tel" id="af-phone" name="phone" maxlength="30" autocomplete="tel" aria-describedby="af-phone-error">' );
	$html .= $field( 'type', __( 'Rodzaj sesji', 'atelier' ), '<select id="af-type" name="type" required aria-describedby="af-type-error">' . $options . '</select>', true );
	$html .= $field( 'date', __( 'Data ślubu lub sesji', 'atelier' ), '<input type="date" id="af-date" name="date" min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '" aria-describedby="af-date-hint af-date-error">', false, __( 'Jeśli jeszcze nie znacie dokładnej daty, wpiszcie przybliżony termin w wiadomości.', 'atelier' ) );
	$html .= $field( 'venue', __( 'Miejsce uroczystości', 'atelier' ), '<input type="text" id="af-venue" name="venue" maxlength="200" aria-describedby="af-venue-error">' );
	$html .= $field( 'message', __( 'Wiadomość', 'atelier' ), '<textarea id="af-message" name="message" rows="6" required maxlength="5000" aria-describedby="af-message-error" placeholder="' . esc_attr__( 'Opowiedzcie trochę o sobie i Waszych planach…', 'atelier' ) . '"></textarea>', true );
	$html .= '</div>';
	$html .= '<div class="atelier-form__field atelier-form__field--consent"><label class="atelier-form__check"><input type="checkbox" name="consent" value="1" required aria-describedby="af-consent-error"> <span>' . $consent . ' <span class="atelier-form__req" aria-hidden="true">*</span></span></label><p class="atelier-form__error" id="af-consent-error" hidden></p></div>';
	if ( $site_key && atelier_option( 'turnstile_secret' ) ) {
		$html .= '<div class="cf-turnstile" data-sitekey="' . esc_attr( $site_key ) . '" data-theme="dark" data-language="pl"></div>';
	}
	if ( ! empty( $a['intro'] ) ) {
		$html .= '<p class="atelier-form__intro">' . esc_html( $a['intro'] ) . '</p>';
	}
	$html .= '<div class="atelier-form__submit"><button type="submit" class="atelier-btn atelier-btn--solid"><span>' . esc_html( $a['buttonText'] ? $a['buttonText'] : __( 'Wyślij zapytanie', 'atelier' ) ) . '</span></button><p class="atelier-form__note">' . esc_html__( 'Pola oznaczone * są wymagane.', 'atelier' ) . '</p></div>';
	$html .= '<div class="atelier-form__status" role="status" aria-live="polite" tabindex="-1" data-success="' . esc_attr( atelier_option( 'form_success' ) ) . '"></div>';
	$html .= '<noscript><p class="atelier-form__nojs">' . esc_html__( 'Formularz wymaga włączonej obsługi JavaScript (ochrona przed spamem). Możesz też napisać bezpośrednio na adres e-mail podany na stronie.', 'atelier' ) . '</p></noscript>';
	return $html . '</form>';
}

/**
 * Walidacja i obsługa zgłoszenia.
 *
 * @param array $in Dane (już wp_unslash).
 * @return array{ok:bool,errors:array,message:string}
 */
function atelier_handle_contact( $in ) {
	$errors = array();
	$fail   = static fn( $msg, $errs = array() ) => array( 'ok' => false, 'errors' => $errs, 'message' => $msg );

	// Honeypot i token JS — ciche odrzucenie (bot widzi „sukces”).
	$check = (string) ( $in['atelier_check'] ?? '' );
	if ( ! empty( $in['website'] ) || ! preg_match( '/^ok-(\d{10,13})-(\d+)$/', $check, $m ) ) {
		return array( 'ok' => true, 'errors' => array(), 'message' => atelier_option( 'form_success' ), 'spam' => true );
	}
	// Formularz wypełniony szybciej niż w 4 sekundy = bot.
	if ( (int) $m[2] < 4000 ) {
		return array( 'ok' => true, 'errors' => array(), 'message' => atelier_option( 'form_success' ), 'spam' => true );
	}

	// Limit zapytań z jednego IP (skrót, bez zapisu adresu).
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'atelier_rl_' . substr( wp_hash( $ip . gmdate( 'YmdH' ) ), 0, 20 );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		return $fail( __( 'Wysłano zbyt wiele wiadomości. Spróbuj ponownie za godzinę lub napisz bezpośrednio e-mailem.', 'atelier' ) );
	}

	// Turnstile (opcjonalnie).
	$secret = atelier_option( 'turnstile_secret' );
	if ( $secret && atelier_option( 'turnstile_site' ) ) {
		$resp = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 8,
				'body'    => array( 'secret' => $secret, 'response' => (string) ( $in['cf-turnstile-response'] ?? '' ), 'remoteip' => $ip ),
			)
		);
		$body = is_wp_error( $resp ) ? array() : json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( empty( $body['success'] ) ) {
			return $fail( __( 'Weryfikacja antyspamowa nie powiodła się. Odśwież stronę i spróbuj ponownie.', 'atelier' ) );
		}
	}

	$types = atelier_session_types();
	$data  = array(
		'name'    => sanitize_text_field( mb_substr( (string) ( $in['name'] ?? '' ), 0, 100 ) ),
		'email'   => sanitize_email( (string) ( $in['email'] ?? '' ) ),
		'phone'   => sanitize_text_field( mb_substr( (string) ( $in['phone'] ?? '' ), 0, 30 ) ),
		'type'    => sanitize_title( (string) ( $in['type'] ?? '' ) ),
		'date'    => sanitize_text_field( (string) ( $in['date'] ?? '' ) ),
		'venue'   => sanitize_text_field( mb_substr( (string) ( $in['venue'] ?? '' ), 0, 200 ) ),
		'message' => sanitize_textarea_field( mb_substr( (string) ( $in['message'] ?? '' ), 0, 5000 ) ),
		'consent' => ! empty( $in['consent'] ),
	);

	if ( mb_strlen( $data['name'] ) < 2 ) {
		$errors['name'] = __( 'Podaj imię i nazwisko.', 'atelier' );
	}
	if ( ! is_email( $data['email'] ) ) {
		$errors['email'] = __( 'Podaj poprawny adres e-mail.', 'atelier' );
	}
	if ( $data['phone'] && ! preg_match( '/^[0-9+()\s.\-]{6,30}$/', $data['phone'] ) ) {
		$errors['phone'] = __( 'Numer telefonu może zawierać tylko cyfry, spacje i znak +.', 'atelier' );
	}
	if ( ! isset( $types[ $data['type'] ] ) ) {
		$errors['type'] = __( 'Wybierz rodzaj sesji.', 'atelier' );
	}
	if ( $data['date'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $data['date'] ) ) {
		$errors['date'] = __( 'Podaj datę w formacie RRRR-MM-DD.', 'atelier' );
	}
	if ( mb_strlen( $data['message'] ) < 10 ) {
		$errors['message'] = __( 'Napisz kilka słów o swoich planach (min. 10 znaków).', 'atelier' );
	} elseif ( preg_match_all( '#https?://#i', $data['message'] ) > 2 ) {
		$errors['message'] = __( 'Wiadomość zawiera zbyt wiele linków.', 'atelier' );
	}
	if ( ! $data['consent'] ) {
		$errors['consent'] = __( 'Zgoda jest wymagana, aby można było odpowiedzieć na wiadomość.', 'atelier' );
	}
	if ( $errors ) {
		return $fail( __( 'Popraw zaznaczone pola.', 'atelier' ), $errors );
	}

	set_transient( $key, $count + 1, HOUR_IN_SECONDS );
	$type_label = $types[ $data['type'] ];

	// Archiwum zapytań w kokpicie.
	$post_id = wp_insert_post(
		array(
			'post_type'   => 'zapytanie',
			'post_status' => 'private',
			'post_title'  => $data['name'] . ' — ' . $type_label,
		)
	);
	if ( $post_id && ! is_wp_error( $post_id ) ) {
		foreach ( array( 'email', 'phone', 'date', 'venue', 'message' ) as $k ) {
			update_post_meta( $post_id, '_atelier_' . ( 'date' === $k ? 'event_date' : $k ), $data[ $k ] );
		}
		update_post_meta( $post_id, '_atelier_type', $type_label );
		update_post_meta( $post_id, '_atelier_consent', current_time( 'mysql' ) . ' — ' . atelier_option( 'form_consent' ) );
	}

	/**
	 * Nowe zapytanie zapisane (np. powiadomienie na telefon).
	 *
	 * @param int    $post_id    ID zapytania.
	 * @param array  $data       Dane formularza.
	 * @param string $type_label Rodzaj sesji.
	 */
	do_action( 'atelier_inquiry_received', is_wp_error( $post_id ) ? 0 : (int) $post_id, $data, $type_label );

	// E-mail do fotografa.
	$to      = atelier_option( 'contact_email', get_option( 'admin_email' ) );
	$subject = sprintf( /* translators: 1 rodzaj, 2 data */ __( 'Nowe zapytanie: %1$s%2$s', 'atelier' ), $type_label, $data['date'] ? ' — ' . atelier_format_date( $data['date'] ) : '' );
	$lines   = array(
		__( 'Imię i nazwisko', 'atelier' ) => $data['name'],
		__( 'E-mail', 'atelier' )          => $data['email'],
		__( 'Telefon', 'atelier' )         => $data['phone'] ? $data['phone'] : '—',
		__( 'Rodzaj sesji', 'atelier' )    => $type_label,
		__( 'Data', 'atelier' )            => $data['date'] ? atelier_format_date( $data['date'] ) : '—',
		__( 'Miejsce', 'atelier' )         => $data['venue'] ? $data['venue'] : '—',
	);
	$body = '';
	foreach ( $lines as $label => $value ) {
		$body .= $label . ': ' . $value . "\n";
	}
	$body   .= "\n" . __( 'Wiadomość', 'atelier' ) . ":\n" . $data['message'] . "\n\n---\n" . __( 'Zgoda na przetwarzanie danych: TAK', 'atelier' ) . ' (' . current_time( 'Y-m-d H:i' ) . ")\n";
	$body   .= admin_url( 'edit.php?post_type=zapytanie' ) . "\n";
	$headers = array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . str_replace( array( "\r", "\n", ',' ), '', $data['name'] ) . ' <' . $data['email'] . '>' );
	$sent    = wp_mail( $to, $subject, $body, $headers );

	if ( (int) atelier_option( 'form_autoreply' ) ) {
		wp_mail( $data['email'], sprintf( __( 'Dziękuję za wiadomość — %s', 'atelier' ), atelier_option( 'brand_name' ) ), atelier_option( 'form_autoreply_text' ), array( 'Content-Type: text/plain; charset=UTF-8' ) );
	}

	if ( ! $sent ) {
		// Zapytanie jest zapisane w kokpicie, ale e-mail nie wyszedł — informujemy użytkownika uczciwie.
		return array( 'ok' => true, 'errors' => array(), 'message' => atelier_option( 'form_success' ), 'mail_failed' => true );
	}
	return array( 'ok' => true, 'errors' => array(), 'message' => atelier_option( 'form_success' ) );
}

add_action( 'rest_api_init', 'atelier_contact_route' );
/**
 * REST: POST /wp-json/atelier/v1/contact
 */
function atelier_contact_route() {
	register_rest_route(
		'atelier/v1',
		'/contact',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true', // Publiczny formularz — zabezpieczenia w atelier_handle_contact().
			'callback'            => static function ( WP_REST_Request $request ) {
				$result = atelier_handle_contact( (array) $request->get_body_params() );
				unset( $result['spam'], $result['mail_failed'] );
				return new WP_REST_Response( $result, $result['ok'] ? 200 : 422 );
			},
		)
	);
}

add_action( 'admin_post_nopriv_atelier_contact', 'atelier_contact_fallback' );
add_action( 'admin_post_atelier_contact', 'atelier_contact_fallback' );
/**
 * Wysyłka bez JavaScript/fetch (np. błąd sieci) — przekierowanie z komunikatem.
 */
function atelier_contact_fallback() {
	$result = atelier_handle_contact( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$back   = wp_get_referer() ? wp_get_referer() : atelier_contact_url();
	$back   = remove_query_arg( array( 'wyslano', 'blad' ), $back );
	$back   = $result['ok'] ? add_query_arg( 'wyslano', '1', $back ) : add_query_arg( 'blad', '1', $back );
	wp_safe_redirect( $back . '#formularz' );
	exit;
}

/* Szczegóły zapytania w kokpicie (tylko do odczytu). */
add_action(
	'add_meta_boxes_zapytanie',
	static function () {
		add_meta_box(
			'atelier_inquiry',
			__( 'Treść zapytania', 'atelier' ),
			static function ( $post ) {
				$rows = array(
					__( 'E-mail', 'atelier' )       => get_post_meta( $post->ID, '_atelier_email', true ),
					__( 'Telefon', 'atelier' )      => get_post_meta( $post->ID, '_atelier_phone', true ),
					__( 'Rodzaj sesji', 'atelier' ) => get_post_meta( $post->ID, '_atelier_type', true ),
					__( 'Termin', 'atelier' )       => atelier_format_date( get_post_meta( $post->ID, '_atelier_event_date', true ) ),
					__( 'Miejsce', 'atelier' )      => get_post_meta( $post->ID, '_atelier_venue', true ),
					__( 'Zgoda', 'atelier' )        => get_post_meta( $post->ID, '_atelier_consent', true ),
				);
				echo '<table class="widefat striped"><tbody>';
				foreach ( $rows as $k => $v ) {
					echo '<tr><th style="width:160px">' . esc_html( $k ) . '</th><td>' . esc_html( $v ? $v : '—' ) . '</td></tr>';
				}
				echo '</tbody></table><h3>' . esc_html__( 'Wiadomość', 'atelier' ) . '</h3><div style="white-space:pre-wrap;font-size:14px;line-height:1.6">' . esc_html( get_post_meta( $post->ID, '_atelier_message', true ) ) . '</div>';
				$email = get_post_meta( $post->ID, '_atelier_email', true );
				if ( $email ) {
					echo '<p><a class="button button-primary" href="mailto:' . esc_attr( $email ) . '">' . esc_html__( 'Odpowiedz e-mailem', 'atelier' ) . '</a></p>';
				}
			},
			'zapytanie',
			'normal',
			'high'
		);
	}
);

/* Automatyczne usuwanie starych zapytań (RODO). */
add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( 'atelier_cleanup_inquiries' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'atelier_cleanup_inquiries' );
		}
	}
);
add_action(
	'atelier_cleanup_inquiries',
	static function () {
		$days = (int) atelier_option( 'inquiry_retention', 365 );
		if ( $days < 1 ) {
			return;
		}
		$old = get_posts(
			array(
				'post_type'      => 'zapytanie',
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'date_query'     => array( array( 'before' => $days . ' days ago' ) ),
			)
		);
		foreach ( $old as $id ) {
			wp_delete_post( $id, true );
		}
	}
);

/* Eksport / usuwanie danych osobowych (Narzędzia → Eksportuj/Usuń dane osobowe). */
add_filter(
	'wp_privacy_personal_data_erasers',
	static function ( $erasers ) {
		$erasers['atelier-inquiries'] = array(
			'eraser_friendly_name' => __( 'Zapytania z formularza', 'atelier' ),
			'callback'             => static function ( $email ) {
				$ids = get_posts( array( 'post_type' => 'zapytanie', 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => -1, 'meta_key' => '_atelier_email', 'meta_value' => $email ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
				foreach ( $ids as $id ) {
					wp_delete_post( $id, true );
				}
				return array( 'items_removed' => count( $ids ) > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
			},
		);
		return $erasers;
	}
);
add_filter(
	'wp_privacy_personal_data_exporters',
	static function ( $exporters ) {
		$exporters['atelier-inquiries'] = array(
			'exporter_friendly_name' => __( 'Zapytania z formularza', 'atelier' ),
			'callback'               => static function ( $email ) {
				$ids  = get_posts( array( 'post_type' => 'zapytanie', 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => -1, 'meta_key' => '_atelier_email', 'meta_value' => $email ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
				$data = array();
				foreach ( $ids as $id ) {
					$fields = array();
					foreach ( array( 'email', 'phone', 'type', 'event_date', 'venue', 'message', 'consent' ) as $k ) {
						$fields[] = array( 'name' => $k, 'value' => (string) get_post_meta( $id, '_atelier_' . $k, true ) );
					}
					$data[] = array( 'group_id' => 'atelier-inquiries', 'group_label' => __( 'Zapytania', 'atelier' ), 'item_id' => 'inquiry-' . $id, 'data' => $fields );
				}
				return array( 'data' => $data, 'done' => true );
			},
		);
		return $exporters;
	}
);
