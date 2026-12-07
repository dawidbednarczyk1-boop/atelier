<?php
/**
 * Kokpit → Ustawienia strony.
 *
 * Dane kontaktowe, media społecznościowe, formularz, SEO/analityka, zdjęcia, prywatność.
 * Teksty stron, menu, stopka, kolory i typografia edytuje się w edytorze WordPressa
 * (Wygląd → Edytor) — z tej strony prowadzą do nich skróty.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definicja pól ustawień pogrupowana w zakładki.
 */
function atelier_settings_schema() {
	$pages = array( 0 => __( '— wybierz stronę —', 'atelier' ) );
	foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $p ) {
		$pages[ $p->ID ] = $p->post_title;
	}
	return array(
		'business' => array(
			'title'  => __( 'Firma i kontakt', 'atelier' ),
			'fields' => array(
				'brand_name'    => array( 'text', __( 'Nazwa marki / studia', 'atelier' ) ),
				'person_name'   => array( 'text', __( 'Imię i nazwisko fotografa', 'atelier' ), __( 'Używane w danych strukturalnych (Schema.org) i podpisie.', 'atelier' ) ),
				'contact_email' => array( 'email', __( 'E-mail do odbierania zapytań', 'atelier' ), __( 'Na ten adres przychodzą wiadomości z formularza (niewidoczny publicznie).', 'atelier' ) ),
				'public_email'  => array( 'email', __( 'E-mail publiczny', 'atelier' ), __( 'Wyświetlany na stronie (zabezpieczony przed botami).', 'atelier' ) ),
				'phone'         => array( 'text', __( 'Telefon', 'atelier' ) ),
				'street'        => array( 'text', __( 'Ulica (opcjonalnie)', 'atelier' ) ),
				'postal_code'   => array( 'text', __( 'Kod pocztowy', 'atelier' ) ),
				'city'          => array( 'text', __( 'Miasto', 'atelier' ) ),
				'region'        => array( 'text', __( 'Województwo', 'atelier' ) ),
				'area_served'   => array( 'textarea', __( 'Obszar działania (każdy w nowej linii)', 'atelier' ), __( 'Dla lokalnego SEO, np. Koszalin, Kołobrzeg, Mielno, zachodniopomorskie.', 'atelier' ) ),
				'price_range'   => array( 'text', __( 'Przedział cenowy (Schema.org)', 'atelier' ), __( 'Np. „$$” lub „4000–9000 PLN”. Opcjonalnie.', 'atelier' ) ),
				'cta_label'     => array( 'text', __( 'Tekst przycisku w menu', 'atelier' ) ),
				'sticky_cta'    => array( 'checkbox', __( 'Przyklejony przycisk na telefonie', 'atelier' ), __( 'Na telefonie, po przewinięciu pierwszego ekranu, u dołu pojawia się przycisk z tekstem jak wyżej, prowadzący do formularza. Chowa się przy formularzu, w stopce i na stronie kontaktowej.', 'atelier' ) ),
				'contact_page'  => array( 'select', __( 'Strona kontaktowa', 'atelier' ), '', $pages ),
				'privacy_page'  => array( 'select', __( 'Polityka prywatności', 'atelier' ), '', $pages ),
			),
		),
		'social'   => array(
			'title'  => __( 'Social media', 'atelier' ),
			'fields' => array(
				'instagram'        => array( 'url', 'Instagram (URL profilu)' ),
				'instagram_handle' => array( 'text', __( 'Nazwa profilu Instagram (bez @)', 'atelier' ) ),
				'facebook'         => array( 'url', 'Facebook (URL)' ),
				'pinterest'        => array( 'url', 'Pinterest (URL)' ),
				'youtube'          => array( 'url', 'YouTube (URL)' ),
				'tiktok'           => array( 'url', 'TikTok (URL)' ),
				'instagram_embed'  => array( 'text', __( 'Kod skrótu kanału Instagram (opcjonalnie)', 'atelier' ), __( 'Np. [instagram-feed] z darmowej wtyczki „Smash Balloon Social Photo Feed”. Wyświetlany dopiero po zgodzie na cookies marketingowe.', 'atelier' ) ),
			),
		),
		'form'     => array(
			'title'  => __( 'Formularz', 'atelier' ),
			'fields' => array(
				'session_types'       => array( 'textarea', __( 'Rodzaje sesji (każdy w nowej linii)', 'atelier' ), __( 'Lista wyboru w formularzu. Usługi w „Ofercie” mogą automatycznie wybierać jedną z nich.', 'atelier' ) ),
				'form_consent'        => array( 'textarea', __( 'Treść zgody na przetwarzanie danych', 'atelier' ) ),
				'form_success'        => array( 'textarea', __( 'Komunikat po wysłaniu', 'atelier' ) ),
				'form_autoreply'      => array( 'checkbox', __( 'Wysyłaj automatyczne potwierdzenie do klienta', 'atelier' ) ),
				'form_autoreply_text' => array( 'textarea', __( 'Treść potwierdzenia', 'atelier' ) ),
				'inquiry_retention'   => array( 'number', __( 'Przechowuj zapytania w kokpicie (dni)', 'atelier' ), __( 'Starsze zapytania są usuwane automatycznie (RODO). 0 = bez usuwania.', 'atelier' ) ),
				'turnstile_site'      => array( 'text', __( 'Cloudflare Turnstile — Site key (opcjonalnie)', 'atelier' ), __( 'Darmowa, dodatkowa ochrona antyspamowa. Bez kluczy formularz chronią honeypot, token JS i limit wysyłek.', 'atelier' ) ),
				'turnstile_secret'    => array( 'password', __( 'Cloudflare Turnstile — Secret key', 'atelier' ) ),
			),
		),
		'seo'      => array(
			'title'  => __( 'SEO i analityka', 'atelier' ),
			'fields' => array(
				'gsc_verification' => array( 'text', __( 'Google Search Console — kod weryfikacyjny', 'atelier' ), __( 'Tylko wartość „content” z metatagu google-site-verification.', 'atelier' ) ),
				'ga4_id'           => array( 'text', __( 'Google Analytics 4 — identyfikator (G-XXXXXXX)', 'atelier' ), __( 'Skrypt ładuje się wyłącznie po zgodzie na cookies analityczne (Consent Mode v2).', 'atelier' ) ),
				'default_og_image' => array( 'image', __( 'Domyślny obraz udostępniania (Open Graph)', 'atelier' ), __( 'Używany, gdy strona nie ma zdjęcia wyróżniającego. Zalecane 1200×630 px.', 'atelier' ) ),
				'disable_seo'      => array( 'checkbox', __( 'Wyłącz moduł SEO motywu (używam wtyczki SEO)', 'atelier' ), __( 'Przy aktywnym Yoast SEO / Rank Math / SEOPress moduł wyłącza się automatycznie.', 'atelier' ) ),
			),
		),
		'gallery'  => array(
			'title'  => __( 'Galerie', 'atelier' ),
			'fields' => atelier_gallery_settings_fields(),
		),
		'motion'   => array(
			'title'  => __( 'Animacje', 'atelier' ),
			'fields' => atelier_motion_settings_fields(),
		),
		'images'   => array(
			'title'  => __( 'Zdjęcia i wydajność', 'atelier' ),
			'fields' => array(
				'image_format' => array( 'select', __( 'Format generowanych miniatur', 'atelier' ), __( 'Oryginały zostają bez zmian; WordPress tworzy lżejsze wersje w wybranym formacie (jeśli serwer go obsługuje).', 'atelier' ), array( 'webp' => 'WebP (zalecane)', 'avif' => __( 'AVIF (najlżejszy, wymaga wsparcia serwera)', 'atelier' ), 'original' => __( 'Bez konwersji (JPEG)', 'atelier' ) ) ),
				'jpeg_quality' => array( 'number', __( 'Jakość kompresji miniatur (50–100)', 'atelier' ), __( 'Domyślnie 90 — wysoka jakość dla fotografii. 82 = mniejsze pliki, 95 = niemal bez strat. Po zmianie kliknij „Odśwież miniatury” poniżej.', 'atelier' ) ),
				'thumb_sharpness' => array( 'select', __( 'Ostrość miniatur', 'atelier' ), __( 'Jak duże wersje zdjęć pobiera przeglądarka. „Wysoka” — większe pliki, wyraźnie ostrzejsze zdjęcia (zalecane dla fotografa). „Maksymalna” — zawsze wersja na pełną szerokość ekranu (najcięższa).', 'atelier' ), array( 'standard' => __( 'Standardowa (najszybsza)', 'atelier' ), 'high' => __( 'Wysoka (zalecana)', 'atelier' ), 'max' => __( 'Maksymalna', 'atelier' ) ) ),
				'transitions'  => array( 'checkbox', __( 'Płynne przejścia między podstronami (View Transitions)', 'atelier' ) ),
				'protect_images'  => array( 'checkbox', __( 'Ochrona zdjęć przed pobieraniem', 'atelier' ), __( 'Blokuje prawy przycisk myszy na zdjęciach, przeciąganie zdjęć i menu „zapisz obraz” po przytrzymaniu palcem na telefonie. Nie zablokuje zrzutu ekranu — żadna strona tego nie potrafi.', 'atelier' ) ),
				'protect_message' => array( 'text', __( 'Komunikat po kliknięciu prawym przyciskiem', 'atelier' ), __( 'Puste = bez komunikatu.', 'atelier' ) ),
			),
		),
		'notify'   => array(
			'title'  => __( 'Powiadomienia', 'atelier' ),
			'fields' => array(
				'notify_service' => array( 'select', __( 'Powiadomienia na telefon o nowych zapytaniach', 'atelier' ), __( 'E-mail wysyłany jest zawsze; powiadomienie push to dodatek.', 'atelier' ), array( '' => __( 'Wyłączone', 'atelier' ), 'ntfy' => __( 'ntfy (zalecane, bezpłatne)', 'atelier' ), 'telegram' => 'Telegram' ) ),
				'ntfy_topic'     => array( 'text', __( 'ntfy — nazwa kanału', 'atelier' ), __( 'Długa, losowa nazwa (działa jak hasło). Taką samą wpisz w aplikacji ntfy.', 'atelier' ) ),
				'ntfy_server'    => array( 'url', __( 'ntfy — serwer', 'atelier' ), __( 'Zostaw https://ntfy.sh, chyba że masz własny serwer ntfy.', 'atelier' ) ),
				'ntfy_token'     => array( 'password', __( 'ntfy — token dostępu (opcjonalnie)', 'atelier' ), __( 'Tylko dla kanałów zabezpieczonych (konto ntfy lub własny serwer).', 'atelier' ) ),
				'telegram_token' => array( 'password', __( 'Telegram — token bota', 'atelier' ) ),
				'telegram_chat'  => array( 'text', __( 'Telegram — Chat ID', 'atelier' ) ),
				'notify_details' => array( 'checkbox', __( 'Pokazuj w powiadomieniu imię, e-mail i treść wiadomości', 'atelier' ), __( 'Domyślnie wyłączone (dane klienta nie trafiają do zewnętrznej usługi). Po włączeniu w ntfy pojawi się też przycisk „Odpowiedz”.', 'atelier' ) ),
			),
		),
		'partners' => array(
			'title'  => __( 'Partnerzy i odznaki', 'atelier' ),
			'fields' => array(
				'partner_badges'         => array( 'badges', __( 'Kody odznak (np. Wesele z Klasą)', 'atelier' ), __( 'Wklej kod HTML odznaki z panelu portalu (link z obrazkiem). Kilka odznak — jedna pod drugą. Skrypty są tu usuwane — na nie jest pole niżej.', 'atelier' ) ),
				'partner_badges_footer'  => array( 'checkbox', __( 'Pokaż odznaki w stopce', 'atelier' ) ),
				'partner_badges_reviews' => array( 'checkbox', __( 'Pokaż odznaki pod opiniami klientów', 'atelier' ) ),
				'partner_scripts'        => array( 'scripts', __( 'Kody partnerów ze skryptami (opcjonalnie)', 'atelier' ), __( 'Np. kod śledzący programu partnerskiego. Uruchamia się dopiero po zgodzie odwiedzającego na cookies — dopisz partnera do polityki prywatności.', 'atelier' ) ),
			),
		),
		'privacy'  => array(
			'title'  => __( 'Cookies i prywatność', 'atelier' ),
			'fields' => array(
				'cookie_text' => array( 'textarea', __( 'Tekst banera cookies', 'atelier' ) ),
			),
		),
	);
}

/**
 * Pola zakładki „Galerie” (domyślny wygląd galerii we wszystkich historiach).
 */
function atelier_gallery_settings_fields() {
	$fields = array();
	foreach ( atelier_gallery_option_defs() as $key => $def ) {
		$fields[ $key ] = array( 'select', $def[0], '', $def[1] );
	}
	$fields['gallery_style'][2] = __( 'Domyślny styl dla wszystkich historii i realizacji. W każdej historii możesz go zmienić w panelu „Wygląd galerii” (z prawej strony ekranu edycji).', 'atelier' );
	$fields['lb_theme']    = array( 'select', __( 'Tło powiększenia (lightbox)', 'atelier' ), '', array( 'dark' => __( 'Ciemne', 'atelier' ), 'light' => __( 'Jasne', 'atelier' ) ) );
	$fields['lb_thumbs']   = array( 'checkbox', __( 'Pasek miniatur w powiększeniu', 'atelier' ) );
	$fields['lb_autoplay'] = array( 'checkbox', __( 'Przycisk pokazu slajdów (autoodtwarzanie) w powiększeniu', 'atelier' ) );
	return $fields;
}

add_action( 'admin_menu', 'atelier_settings_menu' );
/**
 * Menu kokpitu.
 */
function atelier_settings_menu() {
	add_menu_page( __( 'Ustawienia strony', 'atelier' ), __( 'Ustawienia strony', 'atelier' ), 'manage_options', 'atelier-settings', 'atelier_settings_page', 'dashicons-admin-customizer', 3 );
	add_submenu_page( 'atelier-settings', __( 'Ustawienia strony', 'atelier' ), __( 'Ustawienia', 'atelier' ), 'manage_options', 'atelier-settings', 'atelier_settings_page' );
	add_submenu_page( 'atelier-settings', __( 'Instrukcja', 'atelier' ), __( 'Instrukcja', 'atelier' ), 'edit_posts', 'atelier-help', 'atelier_help_page' );
}

add_action( 'admin_init', 'atelier_register_settings' );
/**
 * Rejestracja opcji.
 */
function atelier_register_settings() {
	register_setting( 'atelier_settings', 'atelier_settings', array( 'type' => 'array', 'sanitize_callback' => 'atelier_sanitize_settings', 'default' => array() ) );
}

/**
 * Sanitizacja (łączy z istniejącymi wartościami — zapis jednej zakładki nie kasuje pozostałych).
 *
 * @param array $input Dane.
 */
function atelier_sanitize_settings( $input ) {
	$current = (array) get_option( 'atelier_settings', array() );
	$input   = (array) $input;
	$tab     = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
	$schema  = atelier_settings_schema();
	if ( ! isset( $schema[ $tab ] ) ) {
		return $current;
	}
	foreach ( $schema[ $tab ]['fields'] as $key => $def ) {
		$type = $def[0];
		$val  = $input[ $key ] ?? '';
		switch ( $type ) {
			case 'checkbox':
				$current[ $key ] = empty( $val ) ? 0 : 1;
				break;
			case 'email':
				$current[ $key ] = sanitize_email( $val );
				break;
			case 'url':
				$current[ $key ] = esc_url_raw( $val );
				break;
			case 'textarea':
				$current[ $key ] = sanitize_textarea_field( $val );
				break;
			case 'number':
			case 'image':
				$current[ $key ] = absint( $val );
				break;
			case 'select':
				$current[ $key ] = array_key_exists( $val, $def[3] ) ? ( is_numeric( $val ) ? (int) $val : sanitize_key( $val ) ) : '';
				break;
			case 'badges':
				$current[ $key ] = atelier_clean_badges( $val );
				break;
			case 'scripts':
				$current[ $key ] = current_user_can( 'unfiltered_html' ) ? trim( (string) $val ) : trim( wp_kses_post( (string) $val ) );
				break;
			case 'text':
				$current[ $key ] = 'instagram_embed' === $key ? wp_kses( $val, array() ) : sanitize_text_field( $val );
				break;
			default:
				$current[ $key ] = sanitize_text_field( $val );
		}
	}
	if ( 'seo' === $tab && ! empty( $current['ga4_id'] ) && ! preg_match( '/^G-[A-Z0-9]{4,15}$/', strtoupper( $current['ga4_id'] ) ) ) {
		add_settings_error( 'atelier_settings', 'ga4', __( 'Identyfikator GA4 powinien mieć postać G-XXXXXXXX.', 'atelier' ) );
		$current['ga4_id'] = '';
	}
	if ( 'images' === $tab && ( $current['jpeg_quality'] < 50 || $current['jpeg_quality'] > 100 ) ) {
		$current['jpeg_quality'] = 90;
	}
	return $current;
}

/**
 * Strona ustawień.
 */
function atelier_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$schema = atelier_settings_schema();
	$tab    = isset( $_GET['tab'] ) && isset( $schema[ sanitize_key( $_GET['tab'] ) ] ) ? sanitize_key( $_GET['tab'] ) : 'business'; // phpcs:ignore WordPress.Security.NonceVerification
	$values = wp_parse_args( (array) get_option( 'atelier_settings', array() ), atelier_default_settings() );
	if ( 'notify' === $tab && empty( $values['ntfy_topic'] ) ) {
		$values['ntfy_topic'] = 'zapytania-' . strtolower( wp_generate_password( 20, false ) ); // Podpowiedź — zapisuje się po kliknięciu „Zapisz”.
	}
	wp_enqueue_media();
	?>
	<div class="wrap atelier-settings">
		<h1><?php esc_html_e( 'Ustawienia strony', 'atelier' ); ?></h1>

		<div class="atelier-shortcuts">
			<a class="atelier-shortcut" href="<?php echo esc_url( get_option( 'page_on_front' ) ? get_edit_post_link( (int) get_option( 'page_on_front' ) ) : admin_url( 'edit.php?post_type=page' ) ); ?>"><span class="dashicons dashicons-admin-home"></span><?php esc_html_e( 'Edytuj stronę główną', 'atelier' ); ?></a>
			<a class="atelier-shortcut" href="<?php echo esc_url( admin_url( 'site-editor.php?p=%2Fnavigation' ) ); ?>"><span class="dashicons dashicons-menu"></span><?php esc_html_e( 'Menu', 'atelier' ); ?></a>
			<a class="atelier-shortcut" href="<?php echo esc_url( admin_url( 'site-editor.php?p=%2Fpattern&postType=wp_template_part&categoryId=footer' ) ); ?>"><span class="dashicons dashicons-align-wide"></span><?php esc_html_e( 'Nagłówek i stopka', 'atelier' ); ?></a>
			<a class="atelier-shortcut" href="<?php echo esc_url( admin_url( 'site-editor.php?p=%2Fstyles' ) ); ?>"><span class="dashicons dashicons-art"></span><?php esc_html_e( 'Kolory i typografia', 'atelier' ); ?></a>
			<a class="atelier-shortcut" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=historia' ) ); ?>"><span class="dashicons dashicons-heart"></span><?php esc_html_e( 'Dodaj historię ślubną', 'atelier' ); ?></a>
			<a class="atelier-shortcut" href="<?php echo esc_url( admin_url( 'admin.php?page=atelier-help' ) ); ?>"><span class="dashicons dashicons-book"></span><?php esc_html_e( 'Instrukcja', 'atelier' ); ?></a>
		</div>

		<?php settings_errors( 'atelier_settings' ); ?>

		<nav class="nav-tab-wrapper">
			<?php foreach ( $schema as $key => $section ) : ?>
				<a class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'atelier-settings', 'tab' => $key ), admin_url( 'admin.php' ) ) ); ?>"><?php echo esc_html( $section['title'] ); ?></a>
			<?php endforeach; ?>
			<a class="nav-tab <?php echo 'layout' === ( isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '' ) ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'atelier-settings', 'tab' => 'layout' ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Układ strony', 'atelier' ); ?></a>
			<a class="nav-tab <?php echo 'demo' === ( isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '' ) ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'atelier-settings', 'tab' => 'demo' ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Treści demonstracyjne', 'atelier' ); ?></a>
		</nav>

		<?php
		$atelier_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'layout' === $atelier_tab ) {
			atelier_layout_panel();
			echo '</div>';
			return;
		}
		if ( 'demo' === $atelier_tab ) {
			atelier_demo_panel();
			echo '</div>';
			return;
		}
		?>

		<form method="post" action="options.php">
			<?php settings_fields( 'atelier_settings' ); ?>
			<input type="hidden" name="atelier_settings[_tab]" value="<?php echo esc_attr( $tab ); ?>">
			<table class="form-table" role="presentation"><tbody>
			<?php
			foreach ( $schema[ $tab ]['fields'] as $key => $def ) {
				$type  = $def[0];
				$label = $def[1];
				$help  = $def[2] ?? '';
				$name  = 'atelier_settings[' . $key . ']';
				$id    = 'atelier-' . $key;
				$val   = $values[ $key ] ?? '';
				echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
				switch ( $type ) {
					case 'badges':
					case 'scripts':
						echo '<textarea class="large-text code" rows="5" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
						if ( 'badges' === $type && $val ) {
							echo '<div style="margin:10px 0;padding:12px;background:#fff;border:1px solid #dcdcde;display:inline-block">' . atelier_badges_html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- oczyszczone wp_kses.
						}
						break;
					case 'textarea':
						echo '<textarea class="large-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
						break;
					case 'checkbox':
						echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( (int) $val, 1, false ) . '> ' . esc_html__( 'Tak', 'atelier' ) . '</label>';
						break;
					case 'select':
						echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
						foreach ( $def[3] as $opt => $opt_label ) {
							echo '<option value="' . esc_attr( $opt ) . '" ' . selected( (string) $val, (string) $opt, false ) . '>' . esc_html( $opt_label ) . '</option>';
						}
						echo '</select>';
						break;
					case 'image':
						$src = $val ? wp_get_attachment_image_url( (int) $val, 'medium' ) : '';
						echo '<div class="atelier-image-field"><input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '"><img src="' . esc_url( (string) $src ) . '" alt="" style="max-width:240px;display:' . ( $src ? 'block' : 'none' ) . ';margin-bottom:8px"><button type="button" class="button atelier-image-pick">' . esc_html__( 'Wybierz obraz', 'atelier' ) . '</button> <button type="button" class="button-link atelier-image-clear">' . esc_html__( 'Usuń', 'atelier' ) . '</button></div>';
						break;
					default:
						$html_type = in_array( $type, array( 'email', 'url', 'number', 'password' ), true ) ? $type : 'text';
						echo '<input class="regular-text" type="' . esc_attr( $html_type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '"' . ( 'password' === $type ? ' autocomplete="new-password"' : '' ) . '>';
				}
				if ( $help ) {
					echo '<p class="description">' . esc_html( $help ) . '</p>';
				}
				echo '</td></tr>';
			}
			?>
			</tbody></table>
			<?php submit_button( __( 'Zapisz ustawienia', 'atelier' ) ); ?>
		</form>
		<?php
		if ( 'images' === $tab ) {
			atelier_image_tools_panel();
		}
		if ( 'motion' === $tab ) {
			echo '<div class="atelier-demo-panel"><h2>' . esc_html__( 'Nie widzisz animacji?', 'atelier' ) . '</h2><p>' . esc_html__( 'Jeśli w systemie wyłączone są efekty animacji, przeglądarka prosi strony o ich wyłączenie — motyw to respektuje (to ważne dla osób z chorobą lokomocyjną). Sprawdź: Windows → Ustawienia → Ułatwienia dostępu → Efekty wizualne → „Efekty animacji”; macOS → Ustawienia systemowe → Dostępność → Monitor → „Ogranicz ruch”; iPhone → Ustawienia → Dostępność → Ruch. Efekt „Kurtyna” i „okno” działają zawsze, bo to układ strony, nie animacja. Po zmianie ustawień wyczyść cache strony i odśwież ją (Ctrl+F5).', 'atelier' ) . '</p></div>';
		}
		if ( 'notify' === $tab ) {
			atelier_notify_panel();
		}
		?>
	</div>
	<script>
	( function ( $ ) {
		$( document ).on( 'click', '.atelier-image-pick', function () {
			var $w = $( this ).closest( '.atelier-image-field' );
			var frame = wp.media( { title: 'Obraz', library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				$w.find( 'input' ).val( a.id );
				$w.find( 'img' ).attr( 'src', ( a.sizes.medium || a.sizes.full ).url ).show();
			} );
			frame.open();
		} );
		$( document ).on( 'click', '.atelier-image-clear', function () {
			var $w = $( this ).closest( '.atelier-image-field' );
			$w.find( 'input' ).val( '' );
			$w.find( 'img' ).hide();
		} );
	} )( jQuery );
	</script>
	<?php
}

/**
 * Instrukcja w kokpicie (skrót najważniejszych kroków; pełna wersja w docs/).
 */
function atelier_help_page() {
	$file = ATELIER_DIR . '/docs/instrukcja-kokpit.html';
	echo '<div class="wrap atelier-help">';
	if ( is_readable( $file ) ) {
		echo wp_kses_post( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	echo '</div>';
}
