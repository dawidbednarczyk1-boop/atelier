<?php
/**
 * Ustawienia: klucz konta usługi Google, e-mail powiadomień, test połączenia, instrukcja.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'edit.php?post_type=' . GK_CPT,
			__( 'Ustawienia galerii', 'galerie-klientow' ),
			__( 'Ustawienia', 'galerie-klientow' ),
			'manage_options',
			'gk-settings',
			'gk_settings_page'
		);
	}
);

add_action(
	'admin_post_gk_save_settings',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Brak uprawnień.', 'galerie-klientow' ) );
		}
		check_admin_referer( 'gk_settings' );
		$back = admin_url( 'edit.php?post_type=' . GK_CPT . '&page=gk-settings' );
		$msg  = 'saved';
		if ( ! empty( $_POST['gk_remove_key'] ) ) {
			delete_option( 'gk_service_account' );
		}
		$raw = isset( $_POST['gk_key'] ) ? trim( (string) wp_unslash( $_POST['gk_key'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSON klucza zapisujemy bez zmian, po walidacji.
		if ( '' !== $raw ) {
			$json = json_decode( $raw, true );
			if ( ! is_array( $json ) || empty( $json['client_email'] ) || empty( $json['private_key'] ) || 'service_account' !== ( $json['type'] ?? '' ) ) {
				$msg = 'badkey';
			} elseif ( ! openssl_pkey_get_private( $json['private_key'] ) ) {
				$msg = 'badpem';
			} else {
				$keep = array_intersect_key( $json, array_flip( array( 'type', 'project_id', 'private_key_id', 'private_key', 'client_email', 'client_id', 'token_uri' ) ) );
				delete_option( 'gk_service_account' );
				add_option( 'gk_service_account', wp_json_encode( $keep ), '', false ); // Bez autoload.
			}
		}
		$email = sanitize_email( wp_unslash( $_POST['gk_notify_email'] ?? '' ) );
		update_option( 'gk_notify_email', $email, false );
		wp_safe_redirect( add_query_arg( 'gk_msg', $msg, $back ) );
		exit;
	}
);

add_action(
	'wp_ajax_gk_test_connection',
	static function () {
		check_ajax_referer( 'gk_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Brak uprawnień.', 'galerie-klientow' ) ), 403 );
		}
		$token = GK_Drive::token( true );
		if ( is_wp_error( $token ) ) {
			wp_send_json_error( array( 'message' => $token->get_error_message() ) );
		}
		$about = GK_Drive::get( '/about', array( 'fields' => 'user(emailAddress)' ) );
		if ( is_wp_error( $about ) ) {
			wp_send_json_error( array( 'message' => $about->get_error_message() ) );
		}
		wp_send_json_success(
			array(
				/* translators: %s e-mail */
				'message' => sprintf( __( 'Połączenie działa. Udostępniaj foldery z sesjami temu adresowi (rola „Przeglądający”): %s', 'galerie-klientow' ), GK_Drive::client_email() ),
				'email'   => GK_Drive::client_email(),
			)
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( false === strpos( (string) $hook, 'gk-settings' ) ) {
			return;
		}
		wp_enqueue_style( 'gk-admin', GK_URL . 'assets/admin.css', array(), GK_VERSION );
		wp_enqueue_script( 'gk-admin', GK_URL . 'assets/admin.js', array(), GK_VERSION, true );
		wp_localize_script(
			'gk-admin',
			'gkAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'gk_admin' ),
				'copied'  => __( 'Skopiowano', 'galerie-klientow' ),
				'working' => __( 'Łączę z Google…', 'galerie-klientow' ),
				'error'   => __( 'Coś poszło nie tak. Spróbuj ponownie.', 'galerie-klientow' ),
			)
		);
	}
);

/**
 * Strona ustawień.
 */
function gk_settings_page() {
	$creds = GK_Drive::credentials();
	$msg   = isset( $_GET['gk_msg'] ) ? sanitize_key( wp_unslash( $_GET['gk_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$notes = array(
		'saved'  => array( 'success', __( 'Zapisano ustawienia.', 'galerie-klientow' ) ),
		'badkey' => array( 'error', __( 'To nie jest plik klucza konta usługi. Wklej całą zawartość pobranego pliku .json (zaczyna się od { "type": "service_account" …).', 'galerie-klientow' ) ),
		'badpem' => array( 'error', __( 'Klucz prywatny w pliku jest uszkodzony. Pobierz nowy klucz JSON i wklej go bez zmian.', 'galerie-klientow' ) ),
	);
	?>
	<div class="wrap gk-admin gk-settings">
		<h1><?php esc_html_e( 'Galerie klientów — ustawienia', 'galerie-klientow' ); ?></h1>
		<?php if ( isset( $notes[ $msg ] ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notes[ $msg ][0] ); ?> is-dismissible"><p><?php echo esc_html( $notes[ $msg ][1] ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="gk_save_settings">
			<?php wp_nonce_field( 'gk_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="gk_key"><?php esc_html_e( 'Klucz konta usługi Google (JSON)', 'galerie-klientow' ); ?></label></th>
					<td>
						<?php if ( $creds ) : ?>
							<p class="gk-status gk-status--ok">
								<?php
								/* translators: 1 e-mail, 2 projekt */
								printf( esc_html__( 'Klucz zapisany: %1$s (projekt %2$s).', 'galerie-klientow' ), '<code>' . esc_html( $creds['client_email'] ) . '</code>', esc_html( $creds['project_id'] ?? '—' ) );
								?>
							</p>
							<p><label><input type="checkbox" name="gk_remove_key" value="1"> <?php esc_html_e( 'Usuń zapisany klucz', 'galerie-klientow' ); ?></label></p>
						<?php endif; ?>
						<textarea id="gk_key" name="gk_key" rows="6" class="large-text code" spellcheck="false" autocomplete="off" placeholder="<?php echo esc_attr( $creds ? __( 'Zostaw puste, żeby zachować zapisany klucz. Wklej nowy, żeby go zastąpić.', 'galerie-klientow' ) : '{ "type": "service_account", … }' ); ?>"></textarea>
						<p class="description"><?php esc_html_e( 'Wklej całą zawartość pliku .json pobranego z Google Cloud. Klucz nie jest nigdzie wyświetlany i nie jest wczytywany przy każdym otwarciu strony.', 'galerie-klientow' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="gk_notify_email"><?php esc_html_e( 'E-mail do powiadomień', 'galerie-klientow' ); ?></label></th>
					<td>
						<input type="email" id="gk_notify_email" name="gk_notify_email" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'gk_notify_email', '' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Tu przyjdzie wiadomość, gdy klient wyśle wybór zdjęć. Puste = e-mail administratora strony.', 'galerie-klientow' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Zapisz ustawienia', 'galerie-klientow' ) ); ?>
		</form>

		<h2><?php esc_html_e( 'Test połączenia', 'galerie-klientow' ); ?></h2>
		<p>
			<button type="button" class="button button-secondary" data-gk-test <?php disabled( ! $creds ); ?>><?php esc_html_e( 'Testuj połączenie', 'galerie-klientow' ); ?></button>
			<span class="gk-status" data-gk-status></span>
		</p>
		<?php if ( $creds ) : ?>
			<p class="gk-admin__inline">
				<input type="text" class="regular-text code" id="gk-sa-email" readonly value="<?php echo esc_attr( $creds['client_email'] ); ?>">
				<button type="button" class="button" data-gk-copy="#gk-sa-email"><?php esc_html_e( 'Kopiuj adres konta usługi', 'galerie-klientow' ); ?></button>
			</p>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Jak połączyć z Google Drive (jednorazowo, ok. 10 minut)', 'galerie-klientow' ); ?></h2>
		<ol class="gk-steps">
			<li><?php echo wp_kses_post( __( 'Otwórz <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">Google Cloud Console</a> i zaloguj się kontem Google, na którym trzymasz zdjęcia (może być inne — to bez znaczenia).', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'U góry kliknij wybór projektu → <strong>Nowy projekt</strong>. Nazwa np. „Galerie klientów” → <strong>Utwórz</strong>. Upewnij się, że ten projekt jest wybrany.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Menu → <strong>Interfejsy API i usługi → Biblioteka</strong> → wyszukaj <strong>Google Drive API</strong> → <strong>Włącz</strong>.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Menu → <strong>Administracja (IAM) → Konta usługi</strong> → <strong>Utwórz konto usługi</strong>. Nazwa np. „galerie” → <strong>Utwórz i kontynuuj</strong>. Role pomiń (nic nie zaznaczaj) → <strong>Gotowe</strong>.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Kliknij nowe konto usługi → zakładka <strong>Klucze</strong> → <strong>Dodaj klucz → Utwórz nowy klucz → JSON</strong> → <strong>Utwórz</strong>. Pobierze się plik .json.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Otwórz plik .json w Notatniku, skopiuj całość i wklej powyżej w pole „Klucz konta usługi”. Zapisz i kliknij <strong>Testuj połączenie</strong>.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Jeśli Google pokaże błąd „Tworzenie kluczy konta usługi jest wyłączone” (zasada organizacji), to dotyczy kont firmowych Google Workspace — użyj zwykłego konta Gmail albo poproś administratora o wyłączenie zasady <code>iam.disableServiceAccountKeyCreation</code>.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Plik .json trzymaj w bezpiecznym miejscu i nie wysyłaj go nikomu. Wtyczka ma tylko uprawnienie do odczytu i widzi wyłącznie foldery, które udostępnisz adresowi konta usługi.', 'galerie-klientow' ) ); ?></li>
		</ol>
		<h2><?php esc_html_e( 'Nowa galeria dla klienta', 'galerie-klientow' ); ?></h2>
		<ol class="gk-steps">
			<li><?php echo wp_kses_post( __( 'Na Google Drive utwórz folder sesji (np. „Klienci/Kowalscy-ślub”). Podfoldery (np. „Ceremonia”, „Wesele”) staną się zakładkami galerii.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Kliknij folder prawym przyciskiem → <strong>Udostępnij</strong> → wpisz adres konta usługi (powyżej) → rola <strong>Przeglądający</strong> → odznacz „Powiadom” → <strong>Udostępnij</strong>. Wystarczy raz udostępnić folder nadrzędny „Klienci” — podfoldery dziedziczą dostęp.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( '<strong>Galerie klientów → Dodaj galerię</strong>: nazwa, link do folderu, hasło (lub „Generuj”), data sesji, opcje → <strong>Opublikuj</strong>.', 'galerie-klientow' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Kliknij <strong>Kopiuj link + hasło</strong> i wyślij klientowi. Gdy dorzucisz zdjęcia do folderu, pojawią się w galerii w ciągu 10 minut (albo od razu po „Odśwież listę zdjęć”).', 'galerie-klientow' ) ); ?></li>
		</ol>
	</div>
	<?php
}
