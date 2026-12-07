<?php
/**
 * Ustawienia strony → Układ strony.
 *
 * Dla stron, które JUŻ mają treści: pozwala świadomie zastosować układ Atelier
 * (strona główna z sekcjami, Portfolio, Oferta, O mnie, Kontakt…) bez utraty dotychczasowej treści.
 *
 * Dla każdej roli można: zostawić istniejącą stronę, wstawić do niej układ Atelier
 * (stara treść trafia do kopii zapasowej i do Wersji/rewizji) albo utworzyć nową stronę.
 * Przycisk „Przywróć poprzedni stan” cofa wszystkie zmiany tego narzędzia.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Role stron: slug => [tytuł, wzorzec, szablon].
 */
function atelier_layout_roles() {
	return array(
		'start'                => array( __( 'Strona główna', 'atelier' ), 'page-home', 'page-wide', 'Start' ),
		'portfolio'            => array( __( 'Portfolio', 'atelier' ), 'page-portfolio', 'page-wide', 'Portfolio' ),
		'oferta'               => array( __( 'Oferta', 'atelier' ), 'page-offer', 'page-wide', 'Oferta' ),
		'o-mnie'               => array( __( 'O mnie', 'atelier' ), 'page-about', 'page-wide', 'O mnie' ),
		'kontakt'              => array( __( 'Kontakt', 'atelier' ), 'page-contact', 'page-wide', 'Kontakt' ),
		'blog'                 => array( __( 'Blog (lista wpisów)', 'atelier' ), '', '', 'Blog' ),
		'polityka-prywatnosci' => array( __( 'Polityka prywatności', 'atelier' ), 'page-privacy', '', 'Polityka prywatności' ),
	);
}

/**
 * Meta kreatorów stron (Elementor, Divi, Beaver, WPBakery…), które przejmują wyświetlanie treści.
 */
function atelier_builder_meta_keys() {
	return array( '_elementor_edit_mode', '_et_pb_use_builder', '_fl_builder_enabled', '_wpb_vc_js_status', '_brizy_post_uid', '_oxygen_lock_post_edit_mode' );
}

/**
 * Domyślnie wybrana strona dla roli.
 *
 * @param string $slug Rola.
 */
function atelier_layout_current_page( $slug ) {
	$id = 0;
	if ( 'start' === $slug && 'page' === get_option( 'show_on_front' ) ) {
		$id = (int) get_option( 'page_on_front' );
	} elseif ( 'blog' === $slug ) {
		$id = (int) get_option( 'page_for_posts' );
	} elseif ( 'kontakt' === $slug ) {
		$id = (int) atelier_option( 'contact_page' );
	} elseif ( 'polityka-prywatnosci' === $slug ) {
		$id = (int) get_option( 'wp_page_for_privacy_policy' );
	}
	if ( ! $id || 'page' !== get_post_type( $id ) ) {
		$page = get_page_by_path( $slug );
		$id   = $page ? (int) $page->ID : 0;
	}
	return $id;
}

/**
 * Czy strona korzysta już z układu Atelier.
 *
 * @param int $id ID strony.
 */
function atelier_layout_is_atelier( $id ) {
	$content = (string) get_post_field( 'post_content', $id );
	return false !== strpos( $content, 'wp:atelier/' ) || false !== strpos( $content, 'atelier-page-header' ) || false !== strpos( $content, 'atelier-about-hero' );
}

/**
 * Czy stroną zarządza kreator (np. Elementor).
 *
 * @param int $id ID strony.
 */
function atelier_layout_builder( $id ) {
	foreach ( atelier_builder_meta_keys() as $key ) {
		$val = get_post_meta( $id, $key, true );
		if ( $val && 'off' !== $val ) {
			return $key;
		}
	}
	return '';
}

/**
 * Panel w Ustawieniach strony.
 */
function atelier_layout_panel() {
	$backup = get_option( 'atelier_layout_backup' );
	$msg    = isset( $_GET['atelier_layout'] ) ? sanitize_key( $_GET['atelier_layout'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'applied' === $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Układ Atelier został zastosowany. Poprzednie treści są zachowane w kopii zapasowej.', 'atelier' ) . ' <a href="' . esc_url( home_url( '/' ) ) . '" target="_blank">' . esc_html__( 'Zobacz stronę', 'atelier' ) . '</a></p></div>';
	} elseif ( 'restored' === $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Przywrócono poprzedni stan stron, menu i strony głównej.', 'atelier' ) . '</p></div>';
	}
	$builder_found = false;
	?>
	<div class="atelier-demo-panel atelier-layout-panel">
		<h2><?php esc_html_e( 'Układ strony — dla witryn, które mają już treści', 'atelier' ); ?></h2>
		<p><?php esc_html_e( 'Przy aktywacji motyw niczego nie nadpisuje: jeśli strona główna, „Kontakt” czy menu już istniały, zostają bez zmian i tylko dostają nowy wygląd. Tutaj możesz świadomie zastosować układ Atelier.', 'atelier' ); ?></p>
		<p><strong><?php esc_html_e( 'Bezpiecznie:', 'atelier' ); ?></strong> <?php esc_html_e( 'nic nie jest usuwane. Dotychczasowa treść każdej zmienionej strony trafia do kopii zapasowej (i do „Wersji” strony), a przycisk „Przywróć poprzedni stan” cofa wszystkie zmiany. Wtyczki nie są zmieniane.', 'atelier' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'atelier_layout' ); ?>
			<input type="hidden" name="action" value="atelier_layout_apply">
			<table class="widefat striped atelier-layout-table">
				<thead><tr><th><?php esc_html_e( 'Rola', 'atelier' ); ?></th><th><?php esc_html_e( 'Strona', 'atelier' ); ?></th><th><?php esc_html_e( 'Co zrobić', 'atelier' ); ?></th></tr></thead>
				<tbody>
				<?php
				foreach ( atelier_layout_roles() as $slug => $role ) :
					$current  = atelier_layout_current_page( $slug );
					$is_at    = $current && atelier_layout_is_atelier( $current );
					$builder  = $current ? atelier_layout_builder( $current ) : '';
					$builder_found = $builder_found || $builder;
					$has_tpl  = '' !== $role[1];
					$default  = $current ? ( $is_at || ! $has_tpl || 'polityka-prywatnosci' === $slug ? 'keep' : 'replace' ) : 'new';
					?>
					<tr>
						<td><strong><?php echo esc_html( $role[0] ); ?></strong>
							<?php if ( $is_at ) : ?><br><span class="description"><?php esc_html_e( '✓ już w układzie Atelier', 'atelier' ); ?></span><?php endif; ?>
							<?php if ( $builder ) : ?><br><span class="description" style="color:#b32d2e"><?php esc_html_e( 'Strona zbudowana kreatorem (np. Elementor)', 'atelier' ); ?></span><?php endif; ?>
						</td>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'atelier_layout[' . esc_attr( $slug ) . '][page]',
									'selected'          => $current,
									'show_option_none'  => __( '— brak —', 'atelier' ),
									'option_none_value' => 0,
									'post_status'       => array( 'publish', 'draft', 'private' ),
								)
							);
							if ( $current ) {
								echo ' <a href="' . esc_url( get_permalink( $current ) ) . '" target="_blank">' . esc_html__( 'podgląd', 'atelier' ) . '</a>';
							}
							?>
						</td>
						<td>
							<select name="atelier_layout[<?php echo esc_attr( $slug ); ?>][action]">
								<option value="keep" <?php selected( $default, 'keep' ); ?>><?php esc_html_e( 'Zostaw tę stronę bez zmian', 'atelier' ); ?></option>
								<?php if ( $has_tpl ) : ?>
									<option value="replace" <?php selected( $default, 'replace' ); ?>><?php esc_html_e( 'Wstaw układ Atelier do tej strony (stara treść → kopia)', 'atelier' ); ?></option>
								<?php endif; ?>
								<option value="new" <?php selected( $default, 'new' ); ?>><?php esc_html_e( 'Utwórz nową stronę', 'atelier' ); ?><?php echo $has_tpl ? esc_html__( ' z układem Atelier', 'atelier' ) : ''; ?></option>
							</select>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $builder_found ) : ?>
				<p class="description" style="color:#b32d2e"><?php esc_html_e( 'Strony zbudowane kreatorem (Elementor, Divi itp.) wyświetlają treść kreatora zamiast układu motywu. Wybranie „Wstaw układ Atelier” wyłączy kreator dla tej strony (da się to cofnąć przyciskiem „Przywróć”).', 'atelier' ); ?></p>
			<?php endif; ?>
			<p><label><input type="checkbox" name="atelier_layout_front" value="1" checked> <?php esc_html_e( 'Ustaw stronę z roli „Strona główna” jako stronę główną witryny, a „Blog” jako stronę wpisów', 'atelier' ); ?></label></p>
			<p><label><input type="checkbox" name="atelier_layout_menu" value="1" checked> <?php esc_html_e( 'Utwórz menu Atelier (STRONA GŁÓWNA | PORTFOLIO | HISTORIE ŚLUBNE | OFERTA | O MNIE | BLOG | KONTAKT) i pokaż je w nagłówku i stopce', 'atelier' ); ?></label><br><span class="description"><?php esc_html_e( 'Twoje dotychczasowe menu nie zostanie usunięte — możesz do niego wrócić w Wygląd → Edytor → Nawigacja.', 'atelier' ); ?></span></p>
			<?php submit_button( __( 'Zastosuj układ Atelier', 'atelier' ), 'primary', 'submit', false ); ?>
		</form>

		<?php if ( $backup ) : ?>
			<hr>
			<h3><?php esc_html_e( 'Kopia zapasowa', 'atelier' ); ?></h3>
			<p>
				<?php
				/* translators: %s: data */
				printf( esc_html__( 'Stan sprzed zastosowania układu z dnia %s.', 'atelier' ), esc_html( wp_date( 'j.m.Y H:i', (int) $backup['time'] ) ) );
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Przywrócić poprzednią treść stron, stronę główną i menu? Strony utworzone przez to narzędzie trafią do kosza.', 'atelier' ) ); ?>')">
				<?php wp_nonce_field( 'atelier_layout' ); ?>
				<input type="hidden" name="action" value="atelier_layout_restore">
				<?php submit_button( __( 'Przywróć poprzedni stan', 'atelier' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_atelier_layout_apply', 'atelier_layout_apply' );
/**
 * Zastosowanie układu.
 */
function atelier_layout_apply() {
	check_admin_referer( 'atelier_layout' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Brak uprawnień.', 'atelier' ) );
	}
	$input  = isset( $_POST['atelier_layout'] ) ? (array) wp_unslash( $_POST['atelier_layout'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$backup = get_option( 'atelier_layout_backup' );
	if ( ! $backup ) {
		// Kopia tworzona raz — przy pierwszym użyciu (stan „sprzed Atelier”).
		$backup = array(
			'time'     => time(),
			'options'  => array(
				'show_on_front'              => get_option( 'show_on_front' ),
				'page_on_front'              => get_option( 'page_on_front' ),
				'page_for_posts'             => get_option( 'page_for_posts' ),
				'wp_page_for_privacy_policy' => get_option( 'wp_page_for_privacy_policy' ),
			),
			'settings' => get_option( 'atelier_settings', array() ),
			'pages'    => array(),
			'created'  => array(),
			'nav'      => array(),
		);
	}

	$ids = array();
	foreach ( atelier_layout_roles() as $slug => $role ) {
		$row    = (array) ( $input[ $slug ] ?? array() );
		$page   = absint( $row['page'] ?? 0 );
		$action = sanitize_key( $row['action'] ?? 'keep' );
		if ( $page && 'page' !== get_post_type( $page ) ) {
			$page = 0;
		}
		$content = $role[1] ? atelier_pattern_content( $role[1] ) : '';

		if ( 'replace' === $action && $page && $content ) {
			if ( ! isset( $backup['pages'][ $page ] ) ) {
				$meta = array();
				foreach ( array_merge( array( '_wp_page_template' ), atelier_builder_meta_keys() ) as $key ) {
					$meta[ $key ] = get_post_meta( $page, $key, true );
				}
				$backup['pages'][ $page ] = array( 'content' => get_post_field( 'post_content', $page ), 'meta' => $meta );
			}
			foreach ( atelier_builder_meta_keys() as $key ) {
				delete_post_meta( $page, $key );
			}
			wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => $content ) ) ); // Tworzy też rewizję.
			update_post_meta( $page, '_wp_page_template', $role[2] ? $role[2] : 'default' );
			$ids[ $slug ] = $page;
		} elseif ( 'new' === $action ) {
			$new = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => $role[3],
						'post_name'    => get_page_by_path( $slug ) ? $slug . '-atelier' : $slug,
						'post_content' => $content,
						'meta_input'   => $role[2] ? array( '_wp_page_template' => $role[2] ) : array(),
					)
				)
			);
			if ( $new && ! is_wp_error( $new ) ) {
				$backup['created'][] = (int) $new;
				$ids[ $slug ]        = (int) $new;
			}
		} elseif ( $page ) {
			$ids[ $slug ] = $page;
		}
	}

	if ( ! empty( $_POST['atelier_layout_front'] ) ) {
		if ( ! empty( $ids['start'] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $ids['start'] );
		}
		if ( ! empty( $ids['blog'] ) && ( $ids['blog'] ?? 0 ) !== ( $ids['start'] ?? -1 ) ) {
			update_option( 'page_for_posts', (int) $ids['blog'] );
		}
	}
	if ( ! empty( $ids['polityka-prywatnosci'] ) ) {
		update_option( 'wp_page_for_privacy_policy', (int) $ids['polityka-prywatnosci'] );
	}
	$settings = (array) get_option( 'atelier_settings', array() );
	if ( ! empty( $ids['kontakt'] ) ) {
		$settings['contact_page'] = (int) $ids['kontakt'];
	}
	if ( ! empty( $ids['polityka-prywatnosci'] ) ) {
		$settings['privacy_page'] = (int) $ids['polityka-prywatnosci'];
	}
	update_option( 'atelier_settings', $settings );

	if ( ! empty( $_POST['atelier_layout_menu'] ) ) {
		$nav = atelier_create_navigation( $ids, true );
		if ( $nav ) {
			$backup['nav'][] = (int) $nav;
		}
	}

	update_option( 'atelier_layout_backup', $backup, false );
	flush_rewrite_rules();
	wp_safe_redirect( admin_url( 'admin.php?page=atelier-settings&tab=layout&atelier_layout=applied' ) );
	exit;
}

add_action( 'admin_post_atelier_layout_restore', 'atelier_layout_restore' );
/**
 * Przywrócenie stanu sprzed zastosowania układu.
 */
function atelier_layout_restore() {
	check_admin_referer( 'atelier_layout' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Brak uprawnień.', 'atelier' ) );
	}
	$backup = get_option( 'atelier_layout_backup' );
	if ( $backup ) {
		foreach ( (array) $backup['pages'] as $id => $data ) {
			if ( 'page' !== get_post_type( $id ) ) {
				continue;
			}
			wp_update_post( wp_slash( array( 'ID' => (int) $id, 'post_content' => $data['content'] ) ) );
			foreach ( (array) $data['meta'] as $key => $val ) {
				if ( '' === $val || null === $val ) {
					delete_post_meta( $id, $key );
				} else {
					update_post_meta( $id, $key, $val );
				}
			}
		}
		foreach ( (array) $backup['options'] as $key => $val ) {
			update_option( $key, $val );
		}
		update_option( 'atelier_settings', $backup['settings'] );
		foreach ( array_merge( (array) $backup['created'], (array) $backup['nav'] ) as $id ) {
			wp_trash_post( (int) $id );
		}
		delete_option( 'atelier_layout_backup' );
		flush_rewrite_rules();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=atelier-settings&tab=layout&atelier_layout=restored' ) );
	exit;
}
