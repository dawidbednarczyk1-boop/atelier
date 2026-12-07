<?php
/**
 * Powiadomienia na telefon o nowych zapytaniach z formularza.
 *
 * Obsługiwane (bezpłatne) aplikacje:
 *  - ntfy (Android / iOS, bez zakładania konta) — https://ntfy.sh
 *  - Telegram (bot)
 *
 * Domyślnie powiadomienie NIE zawiera danych osobowych (tylko rodzaj sesji i termin) — szczegóły
 * są w kokpicie (Zapytania). Pełne dane można włączyć świadomie w ustawieniach.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

add_action( 'atelier_inquiry_received', 'atelier_notify_inquiry', 10, 3 );
/**
 * Wysłanie powiadomienia po nowym zapytaniu.
 *
 * @param int    $post_id    ID zapytania (Kokpit → Zapytania).
 * @param array  $data       Dane z formularza.
 * @param string $type_label Rodzaj sesji.
 */
function atelier_notify_inquiry( $post_id, $data, $type_label ) {
	$title = sprintf( /* translators: %s rodzaj sesji */ __( 'Nowe zapytanie: %s', 'atelier' ), $type_label );
	$lines = array();
	if ( ! empty( $data['date'] ) ) {
		$lines[] = __( 'Termin:', 'atelier' ) . ' ' . atelier_format_date( $data['date'] );
	}
	if ( (int) atelier_option( 'notify_details' ) ) {
		$lines[] = __( 'Od:', 'atelier' ) . ' ' . $data['name'] . ' <' . $data['email'] . '>' . ( $data['phone'] ? ', ' . $data['phone'] : '' );
		if ( ! empty( $data['venue'] ) ) {
			$lines[] = __( 'Miejsce:', 'atelier' ) . ' ' . $data['venue'];
		}
		$lines[] = '';
		$lines[] = mb_substr( $data['message'], 0, 600 );
	} else {
		$lines[] = __( 'Szczegóły w kokpicie → Zapytania.', 'atelier' );
	}
	$link = $post_id ? admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ) : admin_url( 'edit.php?post_type=zapytanie' );
	atelier_send_push( $title, implode( "\n", $lines ), $link, (int) atelier_option( 'notify_details' ) ? $data['email'] : '' );
}

/**
 * Wysyłka powiadomienia wybraną usługą.
 *
 * @param string $title    Tytuł.
 * @param string $message  Treść.
 * @param string $link     Adres otwierany po stuknięciu.
 * @param string $reply_to E-mail do przycisku „Odpowiedz” (opcjonalnie).
 * @param bool   $blocking Czy czekać na odpowiedź serwera (test w kokpicie).
 * @return true|WP_Error|null
 */
function atelier_send_push( $title, $message, $link = '', $reply_to = '', $blocking = false ) {
	$service = atelier_option( 'notify_service' );

	if ( 'ntfy' === $service && atelier_option( 'ntfy_topic' ) ) {
		$server  = untrailingslashit( atelier_option( 'ntfy_server', 'https://ntfy.sh' ) );
		$payload = array(
			'topic'    => atelier_option( 'ntfy_topic' ),
			'title'    => $title,
			'message'  => $message,
			'priority' => 4,
			'tags'     => array( 'camera' ),
		);
		if ( $link ) {
			$payload['click'] = $link;
		}
		if ( $reply_to && is_email( $reply_to ) ) {
			$payload['actions'] = array( array( 'action' => 'view', 'label' => __( 'Odpowiedz', 'atelier' ), 'url' => 'mailto:' . $reply_to ) );
		}
		$headers = array( 'Content-Type' => 'application/json' );
		if ( atelier_option( 'ntfy_token' ) ) {
			$headers['Authorization'] = 'Bearer ' . atelier_option( 'ntfy_token' );
		}
		$res = wp_remote_post( $server, array( 'timeout' => $blocking ? 10 : 3, 'blocking' => $blocking, 'headers' => $headers, 'body' => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
		return atelier_push_result( $res, $blocking );
	}

	$tg_token = (string) atelier_option( 'telegram_token' );
	if ( 'telegram' === $service && preg_match( '/^\d+:[A-Za-z0-9_-]+$/', $tg_token ) && atelier_option( 'telegram_chat' ) ) {
		$text = $title . "\n\n" . $message . ( $link ? "\n\n" . $link : '' );
		$res  = wp_remote_post(
			'https://api.telegram.org/bot' . $tg_token . '/sendMessage',
			array(
				'timeout'  => $blocking ? 10 : 3,
				'blocking' => $blocking,
				'body'     => array( 'chat_id' => atelier_option( 'telegram_chat' ), 'text' => $text, 'disable_web_page_preview' => 'true' ),
			)
		);
		return atelier_push_result( $res, $blocking );
	}
	return null;
}

/**
 * Wynik wysyłki (dla testu w kokpicie).
 *
 * @param array|WP_Error $res      Odpowiedź.
 * @param bool           $blocking Tryb.
 */
function atelier_push_result( $res, $blocking ) {
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	if ( $blocking ) {
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'atelier_push', sprintf( 'HTTP %d: %s', $code, mb_substr( wp_strip_all_tags( wp_remote_retrieve_body( $res ) ), 0, 200 ) ) );
		}
	}
	return true;
}

/**
 * Panel z instrukcją i testem (zakładka „Powiadomienia”).
 */
function atelier_notify_panel() {
	$msg   = isset( $_GET['atelier_push'] ) ? sanitize_text_field( wp_unslash( $_GET['atelier_push'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$topic = atelier_option( 'ntfy_topic' );
	if ( 'ok' === $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Wysłano powiadomienie testowe — sprawdź telefon.', 'atelier' ) . '</p></div>';
	} elseif ( $msg ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Nie udało się wysłać powiadomienia:', 'atelier' ) . ' ' . esc_html( $msg ) . '</p></div>';
	}
	?>
	<div class="atelier-demo-panel">
		<h2><?php esc_html_e( 'Jak włączyć powiadomienia na telefonie (ntfy — zalecane)', 'atelier' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Zainstaluj bezpłatną aplikację „ntfy” z Google Play lub App Store (nie trzeba zakładać konta).', 'atelier' ); ?></li>
			<li><?php esc_html_e( 'W aplikacji stuknij „+” (Subscribe to topic) i wpisz dokładnie nazwę kanału z pola „ntfy — nazwa kanału” powyżej.', 'atelier' ); ?>
				<?php if ( $topic ) : ?><br><strong><?php echo esc_html( $topic ); ?></strong><?php endif; ?></li>
			<li><?php esc_html_e( 'Zapisz ustawienia i kliknij „Wyślij powiadomienie testowe”.', 'atelier' ); ?></li>
		</ol>
		<p class="description"><?php esc_html_e( 'Nazwa kanału działa jak hasło — każdy, kto ją zna, może czytać powiadomienia. Używaj długiej, losowej nazwy (motyw ją podpowiada) i nie udostępniaj jej. Dlatego domyślnie powiadomienie nie zawiera danych klienta.', 'atelier' ); ?></p>
		<h3><?php esc_html_e( 'Telegram (alternatywa)', 'atelier' ); ?></h3>
		<ol>
			<li><?php esc_html_e( 'W Telegramie napisz do @BotFather → /newbot → skopiuj token bota do pola „Telegram — token bota”.', 'atelier' ); ?></li>
			<li><?php esc_html_e( 'Napisz dowolną wiadomość do swojego nowego bota, potem napisz do @userinfobot — poda Twój numer (Chat ID). Wpisz go w pole „Telegram — Chat ID”.', 'atelier' ); ?></li>
		</ol>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'atelier_push_test' ); ?>
			<input type="hidden" name="action" value="atelier_push_test">
			<?php submit_button( __( 'Wyślij powiadomienie testowe', 'atelier' ), 'secondary', 'submit', false ); ?>
		</form>
		<p class="description"><?php esc_html_e( 'Pamiętaj, aby dopisać używaną usługę (ntfy lub Telegram) do polityki prywatności jako odbiorcę danych, jeśli włączysz pełne szczegóły w powiadomieniach.', 'atelier' ); ?></p>
	</div>
	<?php
}

add_action(
	'admin_post_atelier_push_test',
	static function () {
		check_admin_referer( 'atelier_push_test' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'atelier' ) );
		}
		$res    = atelier_send_push( __( 'Test powiadomień ✓', 'atelier' ), __( 'Tak będą wyglądać powiadomienia o nowych zapytaniach ze strony.', 'atelier' ), admin_url( 'edit.php?post_type=zapytanie' ), '', true );
		$result = true === $res ? 'ok' : ( is_wp_error( $res ) ? $res->get_error_message() : __( 'najpierw wybierz usługę i uzupełnij jej pola, potem zapisz ustawienia', 'atelier' ) );
		wp_safe_redirect( add_query_arg( array( 'page' => 'atelier-settings', 'tab' => 'notify', 'atelier_push' => rawurlencode( $result ) ), admin_url( 'admin.php' ) ) );
		exit;
	}
);
