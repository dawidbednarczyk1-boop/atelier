<?php
/**
 * Panel: edycja galerii, kolumny listy, odświeżanie listy, zarządzanie wyborem.
 *
 * @package GalerieKlientow
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nowe hasło (bez mylących znaków).
 */
function gk_generate_password() {
	$chars = 'abcdefghjkmnpqrstuvwxyz23456789';
	$out   = '';
	for ( $i = 0; $i < 10; $i++ ) {
		$out .= $chars[ random_int( 0, strlen( $chars ) - 1 ) ];
	}
	return $out;
}

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || GK_CPT !== $screen->post_type ) {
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
				'confirmClear'  => __( 'Na pewno wyczyścić cały wybór klienta? Tego nie da się cofnąć.', 'galerie-klientow' ),
				'confirmUnlock' => __( 'Odblokować wybór? Klient znów będzie mógł zmieniać zaznaczenia i wysłać wybór ponownie.', 'galerie-klientow' ),
				'working' => __( 'Pobieram listę z Google Drive…', 'galerie-klientow' ),
				'error'   => __( 'Coś poszło nie tak. Spróbuj ponownie.', 'galerie-klientow' ),
			)
		);
	}
);

add_action(
	'add_meta_boxes_' . GK_CPT,
	static function () {
		add_meta_box( 'gk-settings', __( 'Ustawienia galerii', 'galerie-klientow' ), 'gk_metabox_settings', GK_CPT, 'normal', 'high' );
		add_meta_box( 'gk-selection', __( 'Wybór klienta', 'galerie-klientow' ), 'gk_metabox_selection', GK_CPT, 'normal', 'default' );
	}
);

/**
 * Komunikat o stanie listy zdjęć.
 *
 * @param int $id ID galerii.
 */
function gk_list_status( $id ) {
	$err  = get_post_meta( $id, '_gk_list_error', true );
	$list = get_post_meta( $id, '_gk_list', true );
	if ( $err ) {
		return array( 'error', $err );
	}
	if ( is_array( $list ) ) {
		$secs = array_filter( wp_list_pluck( $list['sections'], 'name' ) );
		/* translators: 1 liczba zdjęć, 2 data */
		$msg = sprintf( __( '%1$s, lista pobrana %2$s.', 'galerie-klientow' ), ucfirst( gk_photos( count( $list['files'] ) ) ), wp_date( 'j.m.Y H:i', $list['time'] ) );
		if ( $secs ) {
			/* translators: %s sekcje */
			$msg .= ' ' . sprintf( __( 'Sekcje: %s.', 'galerie-klientow' ), implode( ', ', $secs ) );
		}
		return array( 'ok', $msg );
	}
	return array( 'info', __( 'Lista zdjęć nie była jeszcze pobrana. Zapisz galerię albo kliknij „Odśwież listę zdjęć”.', 'galerie-klientow' ) );
}

/**
 * Metabox: ustawienia.
 *
 * @param WP_Post $post Galeria.
 */
function gk_metabox_settings( $post ) {
	$g        = gk_gallery( $post->ID );
	$password = '' !== $g['password'] ? $g['password'] : gk_generate_password();
	$link     = 'publish' === $post->post_status ? get_permalink( $post ) : '';
	$folder   = $g['folder'] ? 'https://drive.google.com/drive/folders/' . $g['folder'] : '';
	$status   = gk_list_status( $post->ID );
	$email    = GK_Drive::client_email();
	wp_nonce_field( 'gk_save', 'gk_nonce' );
	?>
	<div class="gk-admin">
		<?php if ( ! $email ) : ?>
			<p class="gk-admin__warn">
				<?php
				printf(
					/* translators: %s link */
					wp_kses_post( __( 'Najpierw połącz wtyczkę z Google Drive: <a href="%s">Galerie klientów → Ustawienia</a>.', 'galerie-klientow' ) ),
					esc_url( admin_url( 'edit.php?post_type=' . GK_CPT . '&page=gk-settings' ) )
				);
				?>
			</p>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Zdjęcia z Google Drive', 'galerie-klientow' ); ?></h3>
		<p>
			<label for="gk_folder"><strong><?php esc_html_e( 'Link do folderu na Google Drive', 'galerie-klientow' ); ?></strong></label><br>
			<input type="text" class="large-text code" id="gk_folder" name="gk_folder" value="<?php echo esc_attr( $folder ); ?>" placeholder="https://drive.google.com/drive/folders/…">
			<span class="description">
				<?php
				if ( $email ) {
					/* translators: %s e-mail */
					printf( esc_html__( 'Wklej link do folderu (albo samo ID). Folder udostępnij adresowi %s z rolą „Przeglądający”. Podfoldery (np. Ceremonia, Wesele) będą sekcjami galerii.', 'galerie-klientow' ), '<code>' . esc_html( $email ) . '</code>' );
				} else {
					esc_html_e( 'Wklej link do folderu (albo samo ID). Podfoldery (np. Ceremonia, Wesele) będą sekcjami galerii.', 'galerie-klientow' );
				}
				?>
			</span>
		</p>
		<p class="gk-admin__refresh">
			<button type="button" class="button" data-gk-refresh="<?php echo (int) $post->ID; ?>"><?php esc_html_e( 'Odśwież listę zdjęć', 'galerie-klientow' ); ?></button>
			<span class="gk-status gk-status--<?php echo esc_attr( $status[0] ); ?>" data-gk-status><?php echo esc_html( $status[1] ); ?></span>
		</p>

		<h3><?php esc_html_e( 'Dostęp dla klienta', 'galerie-klientow' ); ?></h3>
		<div class="gk-admin__grid">
			<p>
				<label for="gk_password"><strong><?php esc_html_e( 'Hasło', 'galerie-klientow' ); ?></strong></label><br>
				<span class="gk-admin__inline">
					<input type="text" id="gk_password" name="gk_password" value="<?php echo esc_attr( $password ); ?>" autocomplete="off" spellcheck="false" required>
					<button type="button" class="button" data-gk-generate><?php esc_html_e( 'Generuj', 'galerie-klientow' ); ?></button>
				</span>
				<span class="description"><?php esc_html_e( 'Zmiana hasła wylogowuje wszystkich, którzy znali poprzednie.', 'galerie-klientow' ); ?></span>
			</p>
			<p>
				<label for="gk_date"><strong><?php esc_html_e( 'Data sesji', 'galerie-klientow' ); ?></strong></label><br>
				<input type="date" id="gk_date" name="gk_date" value="<?php echo esc_attr( $g['date'] ); ?>">
			</p>
			<p>
				<label for="gk_expires"><strong><?php esc_html_e( 'Galeria wygasa', 'galerie-klientow' ); ?></strong></label><br>
				<input type="date" id="gk_expires" name="gk_expires" value="<?php echo esc_attr( $g['expires'] ); ?>">
				<span class="description"><?php esc_html_e( 'Puste = bez daty. Po tym dniu klient zobaczy „Galeria wygasła”.', 'galerie-klientow' ); ?></span>
			</p>
			<p>
				<label for="gk_cover"><strong><?php esc_html_e( 'Zdjęcie na okładkę (nazwa pliku)', 'galerie-klientow' ); ?></strong></label><br>
				<input type="text" id="gk_cover" name="gk_cover" value="<?php echo esc_attr( $g['cover'] ); ?>" placeholder="np. DSC_0123.jpg">
				<span class="description"><?php esc_html_e( 'Puste = pierwsze zdjęcie.', 'galerie-klientow' ); ?></span>
			</p>
		</div>
		<p>
			<strong><?php esc_html_e( 'Link dla klienta', 'galerie-klientow' ); ?></strong><br>
			<?php if ( $link ) : ?>
				<span class="gk-admin__inline">
					<input type="text" class="large-text code" readonly value="<?php echo esc_attr( $link ); ?>" onfocus="this.select()">
					<button type="button" class="button button-primary" data-gk-copy-access data-link="<?php echo esc_attr( $link ); ?>"><?php esc_html_e( 'Kopiuj link + hasło', 'galerie-klientow' ); ?></button>
					<a class="button" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Podgląd', 'galerie-klientow' ); ?></a>
				</span>
			<?php else : ?>
				<span class="description"><?php esc_html_e( 'Link pojawi się po opublikowaniu galerii.', 'galerie-klientow' ); ?></span>
			<?php endif; ?>
		</p>

		<h3><?php esc_html_e( 'Opcje', 'galerie-klientow' ); ?></h3>
		<p class="gk-admin__checks">
			<label><input type="checkbox" name="gk_allow_select" value="1" <?php checked( $g['select'] ); ?>> <?php esc_html_e( 'Klient może wybierać zdjęcia (serduszka)', 'galerie-klientow' ); ?></label>
			<label><input type="checkbox" name="gk_dl_single" value="1" <?php checked( $g['dl_single'] ); ?>> <?php esc_html_e( 'Pobieranie pojedynczych zdjęć', 'galerie-klientow' ); ?></label>
			<label><input type="checkbox" name="gk_dl_zip" value="1" <?php checked( $g['dl_zip'] ); ?>> <?php esc_html_e( 'Pobieranie paczki ZIP (całość, sekcja, wybrane)', 'galerie-klientow' ); ?></label>
		</p>
		<p>
			<label for="gk_limit"><strong><?php esc_html_e( 'Limit wybieranych zdjęć', 'galerie-klientow' ); ?></strong></label><br>
			<input type="number" id="gk_limit" name="gk_limit" min="0" step="1" value="<?php echo (int) $g['limit']; ?>" class="small-text">
			<span class="description"><?php esc_html_e( '0 = bez limitu.', 'galerie-klientow' ); ?></span>
		</p>
	</div>
	<?php
}

/**
 * Metabox: wybór klienta.
 *
 * @param WP_Post $post Galeria.
 */
function gk_metabox_selection( $post ) {
	$names = gk_selection_names( $post->ID );
	$state = gk_selection_state( $post->ID );
	$lr    = implode( ' ', array_map( 'gk_basename_noext', array_filter( $names, static fn( $n ) => 0 !== strpos( $n, '(' ) ) ) );
	?>
	<div class="gk-admin" data-gk-selection="<?php echo (int) $post->ID; ?>">
		<p>
			<?php
			/* translators: %s liczba zdjęć */
			echo esc_html( sprintf( __( 'Wybrano %s.', 'galerie-klientow' ), gk_photos( count( $names ) ) ) );
			echo ' ';
			if ( $state['locked'] ) {
				/* translators: %s data */
				echo '<strong>' . esc_html( sprintf( __( 'Wysłany do Ciebie: %s.', 'galerie-klientow' ), $state['sent'] ? mysql2date( 'j F Y, H:i', $state['sent'] ) : '—' ) ) . '</strong>';
			} else {
				esc_html_e( 'Klient jeszcze nie wysłał wyboru.', 'galerie-klientow' );
			}
			?>
		</p>
		<?php if ( '' !== $state['message'] ) : ?>
			<p><strong><?php esc_html_e( 'Wiadomość od klienta:', 'galerie-klientow' ); ?></strong></p>
			<blockquote class="gk-admin__msg"><?php echo nl2br( esc_html( $state['message'] ) ); ?></blockquote>
		<?php endif; ?>
		<?php if ( $names ) : ?>
			<p><label for="gk-lr"><strong><?php esc_html_e( 'Do Lightrooma (Filtr biblioteki → Tekst → Nazwa pliku → Zawiera)', 'galerie-klientow' ); ?></strong></label></p>
			<p class="gk-admin__inline">
				<textarea id="gk-lr" class="large-text code" rows="3" readonly><?php echo esc_textarea( $lr ); ?></textarea>
				<button type="button" class="button button-primary" data-gk-copy="#gk-lr"><?php esc_html_e( 'Kopiuj', 'galerie-klientow' ); ?></button>
			</p>
			<p><label for="gk-names"><strong><?php esc_html_e( 'Lista plików', 'galerie-klientow' ); ?></strong></label></p>
			<p class="gk-admin__inline">
				<textarea id="gk-names" class="large-text code" rows="6" readonly><?php echo esc_textarea( implode( "\n", $names ) ); ?></textarea>
				<button type="button" class="button" data-gk-copy="#gk-names"><?php esc_html_e( 'Kopiuj', 'galerie-klientow' ); ?></button>
			</p>
		<?php endif; ?>
		<p>
			<?php if ( $state['locked'] ) : ?>
				<button type="button" class="button" data-gk-sel-action="unlock"><?php esc_html_e( 'Odblokuj wybór', 'galerie-klientow' ); ?></button>
			<?php endif; ?>
			<?php if ( $names || $state['locked'] ) : ?>
				<button type="button" class="button button-link-delete" data-gk-sel-action="clear"><?php esc_html_e( 'Wyczyść wybór', 'galerie-klientow' ); ?></button>
			<?php endif; ?>
		</p>
	</div>
	<?php
}

add_action(
	'save_post_' . GK_CPT,
	static function ( $post_id ) {
		if ( ! isset( $_POST['gk_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['gk_nonce'] ) ), 'gk_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$old_folder = (string) get_post_meta( $post_id, '_gk_folder', true );
		$folder     = gk_parse_folder_id( sanitize_text_field( wp_unslash( $_POST['gk_folder'] ?? '' ) ) );
		$password   = trim( sanitize_text_field( wp_unslash( $_POST['gk_password'] ?? '' ) ) );
		$date_ok    = static fn( $d ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : '';
		update_post_meta( $post_id, '_gk_folder', $folder );
		update_post_meta( $post_id, '_gk_password', '' !== $password ? $password : gk_generate_password() );
		update_post_meta( $post_id, '_gk_date', $date_ok( sanitize_text_field( wp_unslash( $_POST['gk_date'] ?? '' ) ) ) );
		update_post_meta( $post_id, '_gk_expires', $date_ok( sanitize_text_field( wp_unslash( $_POST['gk_expires'] ?? '' ) ) ) );
		update_post_meta( $post_id, '_gk_cover', sanitize_file_name( wp_unslash( $_POST['gk_cover'] ?? '' ) ) );
		update_post_meta( $post_id, '_gk_allow_select', empty( $_POST['gk_allow_select'] ) ? 0 : 1 );
		update_post_meta( $post_id, '_gk_dl_single', empty( $_POST['gk_dl_single'] ) ? 0 : 1 );
		update_post_meta( $post_id, '_gk_dl_zip', empty( $_POST['gk_dl_zip'] ) ? 0 : 1 );
		update_post_meta( $post_id, '_gk_limit', max( 0, (int) ( $_POST['gk_limit'] ?? 0 ) ) );

		if ( $folder !== $old_folder ) {
			delete_post_meta( $post_id, '_gk_list' );
			delete_transient( 'gk_fresh_' . $post_id );
		}
		if ( $folder && GK_Drive::credentials() ) {
			GK_Drive::gallery_data( $post_id, true ); // Od razu pobierz listę, żeby pokazać liczbę zdjęć albo błąd.
		}
	}
);

/**
 * Sprawdzenie żądania AJAX z panelu.
 *
 * @return int ID galerii.
 */
function gk_admin_ajax_check() {
	check_ajax_referer( 'gk_admin', 'nonce' );
	$id = isset( $_POST['gallery'] ) ? (int) $_POST['gallery'] : 0;
	if ( ! $id || GK_CPT !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_send_json_error( array( 'message' => __( 'Brak uprawnień.', 'galerie-klientow' ) ), 403 );
	}
	return $id;
}

add_action(
	'wp_ajax_gk_admin_refresh',
	static function () {
		$id = gk_admin_ajax_check();
		if ( ! get_post_meta( $id, '_gk_folder', true ) ) {
			wp_send_json_error( array( 'message' => __( 'Najpierw wpisz link do folderu i zapisz galerię.', 'galerie-klientow' ) ) );
		}
		$data = GK_Drive::gallery_data( $id, true );
		$st   = gk_list_status( $id );
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( array( 'message' => $data->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => $st[1] ) );
	}
);

add_action(
	'wp_ajax_gk_admin_selection',
	static function () {
		$id = gk_admin_ajax_check();
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'unlock' === $do ) {
			delete_post_meta( $id, '_gk_sel_locked' );
		} elseif ( 'clear' === $do ) {
			foreach ( array( '_gk_selection', '_gk_sel_locked', '_gk_sel_sent', '_gk_sel_message' ) as $k ) {
				delete_post_meta( $id, $k );
			}
		}
		wp_send_json_success();
	}
);

/* ---- Kolumny listy galerii ---- */

add_filter(
	'manage_' . GK_CPT . '_posts_columns',
	static function ( $cols ) {
		$date = $cols['date'] ?? null;
		unset( $cols['date'] );
		$cols['gk_selected'] = __( 'Wybrane zdjęcia', 'galerie-klientow' );
		$cols['gk_status']   = __( 'Wybór', 'galerie-klientow' );
		$cols['gk_expires']  = __( 'Wygasa', 'galerie-klientow' );
		if ( $date ) {
			$cols['date'] = $date;
		}
		return $cols;
	}
);

add_action(
	'manage_' . GK_CPT . '_posts_custom_column',
	static function ( $col, $id ) {
		if ( 'gk_selected' === $col ) {
			$n     = count( gk_get_selection( $id ) );
			$limit = (int) get_post_meta( $id, '_gk_limit', true );
			echo esc_html( $n . ( $limit ? ' / ' . $limit : '' ) );
		} elseif ( 'gk_status' === $col ) {
			$s = gk_selection_state( $id );
			echo $s['locked']
				? '<span class="gk-badge gk-badge--sent">' . esc_html( sprintf( /* translators: %s data */ __( 'Wysłany %s', 'galerie-klientow' ), $s['sent'] ? mysql2date( 'j.m.Y', $s['sent'] ) : '' ) ) . '</span>'
				: '<span class="gk-badge">' . esc_html__( 'Nie wysłany', 'galerie-klientow' ) . '</span>';
		} elseif ( 'gk_expires' === $col ) {
			$g = gk_gallery( $id );
			if ( ! $g['expires'] ) {
				echo '—';
			} else {
				$label = mysql2date( 'j.m.Y', $g['expires'] . ' 00:00:00' );
				echo gk_is_expired( $g ) ? '<span class="gk-badge gk-badge--expired">' . esc_html( sprintf( /* translators: %s data */ __( 'Wygasła %s', 'galerie-klientow' ), $label ) ) . '</span>' : esc_html( $label );
			}
		}
	},
	10,
	2
);

// Galerie nie mają edytora treści — wyłącz edytor blokowy (prostszy ekran).
add_filter( 'use_block_editor_for_post_type', static fn( $use, $type ) => GK_CPT === $type ? false : $use, 10, 2 );

// Podpowiedź w polu tytułu.
add_filter( 'enter_title_here', static fn( $t, $post ) => GK_CPT === $post->post_type ? __( 'Nazwa galerii, np. Anna i Tomasz — ślub', 'galerie-klientow' ) : $t, 10, 2 );
