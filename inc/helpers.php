<?php
/**
 * Funkcje pomocnicze.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Typy treści, które są „realizacjami” (mają galerię i trafiają do portfolio).
 */
function atelier_gallery_post_types() {
	return apply_filters( 'atelier_gallery_post_types', array( 'historia', 'sesja' ) );
}

/**
 * Domyślne ustawienia strony.
 */
function atelier_default_settings() {
	return array(
		'brand_name'        => get_bloginfo( 'name' ),
		'person_name'       => '',
		'contact_email'     => get_option( 'admin_email' ),
		'public_email'      => '',
		'phone'             => '',
		'city'              => 'Koszalin',
		'region'            => 'zachodniopomorskie',
		'street'            => '',
		'postal_code'       => '',
		'area_served'       => "Koszalin\nwojewództwo zachodniopomorskie\nPomorze\ncała Polska",
		'price_range'       => '',
		'instagram'         => '',
		'facebook'          => '',
		'pinterest'         => '',
		'youtube'           => '',
		'tiktok'            => '',
		'instagram_handle'  => '',
		'instagram_embed'   => '',
		'session_types'     => "Reportaż ślubny\nSesja narzeczeńska\nSesja poślubna\nSesja rodzinna\nSesja portretowa\nInna sesja",
		'form_consent'      => 'Wyrażam zgodę na przetwarzanie moich danych osobowych w celu odpowiedzi na zapytanie, zgodnie z polityką prywatności.',
		'form_success'      => 'Dziękuję za wiadomość! Odpowiem najszybciej, jak to możliwe — zwykle w ciągu 24–48 godzin.',
		'form_autoreply'    => 0,
		'form_autoreply_text' => "Dzień dobry,\n\ndziękuję za wiadomość — Twoje zapytanie dotarło, odpowiem wkrótce.\n\nPozdrawiam serdecznie",
		'turnstile_site'    => '',
		'turnstile_secret'  => '',
		'inquiry_retention' => 365,
		'ga4_id'            => '',
		'gsc_verification'  => '',
		'default_og_image'  => 0,
		'cookie_text'       => 'Używamy niezbędnych plików cookies, aby strona działała poprawnie. Za Twoją zgodą użyjemy także cookies analitycznych (Google Analytics), aby lepiej rozumieć, jak korzystasz ze strony.',
		'image_format'      => 'webp',
		'jpeg_quality'      => 90,
		'thumb_sharpness'   => 'high',
		'disable_seo'       => 0,
		'cta_label'         => 'Zapytaj o termin',
		'sticky_cta'        => 1,
		'day_chapters'      => 1,
		'quote_words'       => 1,
		'photo_develop'     => 1,
		'contact_page'      => 0,
		'privacy_page'      => 0,
		'transitions'       => 1,
		'protect_images'    => 1,
		'hero_scroll'       => 'curtain',
		'cover_window'      => 1,
		'reveal_style'      => 'fade-up',
		'reveal_intensity'  => 'normal',
		'heading_words'     => 1,
		'parallax'          => 1,
		'smooth_scroll'     => 0,
		'gallery_style'     => 'editorial',
		'g_columns'         => '3',
		'g_gap'             => 'medium',
		'g_ratio'           => '4x5',
		'g_hover'           => 'zoom',
		'g_lightbox'        => 'on',
		'g_captions'        => 'show',
		'lb_theme'          => 'dark',
		'lb_thumbs'         => 1,
		'lb_autoplay'       => 1,
		'protect_message'   => 'Zdjęcia są chronione prawem autorskim.',
		'notify_service'    => '',
		'ntfy_server'       => 'https://ntfy.sh',
		'ntfy_topic'        => '',
		'ntfy_token'        => '',
		'telegram_token'    => '',
		'telegram_chat'     => '',
		'notify_details'    => 0,
		'partner_badges'    => '',
		'partner_badges_footer'  => 1,
		'partner_badges_reviews' => 1,
		'partner_scripts'   => '',
	);
}

/**
 * Odczyt pojedynczego ustawienia z Wygląd → Ustawienia strony.
 *
 * @param string $key     Klucz.
 * @param mixed  $default Wartość domyślna.
 */
function atelier_option( $key, $default = null ) {
	$cache = wp_parse_args( (array) get_option( 'atelier_settings', array() ), atelier_default_settings() );
	if ( isset( $cache[ $key ] ) && '' !== $cache[ $key ] ) {
		return $cache[ $key ];
	}
	return null !== $default ? $default : ( $cache[ $key ] ?? '' );
}

/**
 * Lista rodzajów sesji (z ustawień), jako [slug => etykieta].
 */
function atelier_session_types() {
	$lines = preg_split( '/\r\n|\r|\n/', (string) atelier_option( 'session_types' ) );
	$types = array();
	foreach ( $lines as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$types[ sanitize_title( $line ) ] = $line;
		}
	}
	return $types;
}

/**
 * Adres podstrony kontaktowej.
 *
 * @param string $session Opcjonalny rodzaj sesji do wstępnego wybrania w formularzu.
 */
function atelier_contact_url( $session = '' ) {
	$page_id = (int) atelier_option( 'contact_page' );
	$url     = $page_id ? get_permalink( $page_id ) : '';
	if ( ! $url ) {
		$page = get_page_by_path( 'kontakt' );
		$url  = $page ? get_permalink( $page ) : home_url( '/kontakt/' );
	}
	if ( $session ) {
		$url = add_query_arg( 'rodzaj', rawurlencode( $session ), $url );
	}
	return $url . ( $session ? '#formularz' : '' );
}

/**
 * Lista profili społecznościowych z ustawień.
 */
function atelier_social_profiles() {
	$out = array();
	foreach ( array( 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'pinterest' => 'Pinterest', 'youtube' => 'YouTube', 'tiktok' => 'TikTok' ) as $key => $label ) {
		$url = atelier_option( $key );
		if ( $url ) {
			$out[ $key ] = array( 'url' => esc_url_raw( $url ), 'label' => $label );
		}
	}
	return $out;
}

/**
 * Ikony SVG (inline, bez zewnętrznych bibliotek).
 *
 * @param string $name Nazwa ikony.
 */
function atelier_icon( $name ) {
	$icons = array(
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r=".9" fill="currentColor" stroke="none"/>',
		'facebook'  => '<path d="M14 8.5h2.5V5H14c-2.2 0-3.5 1.6-3.5 3.7V11H8v3.4h2.5V21H14v-6.6h2.4l.6-3.4h-3V9.3c0-.5.3-.8 1-.8Z"/>',
		'pinterest' => '<circle cx="12" cy="12" r="9"/><path d="M10.5 20.5 12 14m0 0c.5 1 1.5 1.5 2.6 1.5 2.4 0 3.9-2.4 3.9-5 0-3-2.6-5-6-5-3.9 0-6 2.6-6 5.3 0 1.3.6 2.6 1.6 3.1M12 14l1-4.5"/>',
		'youtube'   => '<rect x="2.5" y="5.5" width="19" height="13" rx="3.5"/><path d="m10 9 5 3-5 3Z" fill="currentColor"/>',
		'tiktok'    => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.4 2.6 2.2 4.4 5 4.6"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="m3.5 6 8.5 7 8.5-7"/>',
		'phone'     => '<path d="M5 4h3.5l1.7 4.3-2.2 1.4a11 11 0 0 0 6.3 6.3l1.4-2.2L20 15.5V19a1 1 0 0 1-1 1A16 16 0 0 1 4 5a1 1 0 0 1 1-1Z"/>',
		'arrow'     => '<path d="M4 12h15m-5-5 5 5-5 5"/>',
		'arrow-left'=> '<path d="M20 12H5m5-5-5 5 5 5"/>',
		'close'     => '<path d="m5 5 14 14M19 5 5 19"/>',
		'plus'      => '<path d="M12 4v16M4 12h16"/>',
		'pin'       => '<path d="M12 21s-6.5-6.2-6.5-11a6.5 6.5 0 0 1 13 0c0 4.8-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.3"/>',
		'calendar'  => '<rect x="3.5" y="5" width="17" height="15" rx="1"/><path d="M3.5 10h17M8 3v4m8-4v4"/>',
		'lock'      => '<rect x="5" y="10.5" width="14" height="10" rx="1"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
	);
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="atelier-icon atelier-icon--' . esc_attr( $name ) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * Formatowanie daty z meta (Y-m-d) do formatu polskiego.
 *
 * @param string $ymd Data.
 */
function atelier_format_date( $ymd ) {
	if ( ! $ymd || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
		return '';
	}
	$ts = strtotime( $ymd . ' 12:00:00' );
	return $ts ? wp_date( 'j F Y', $ts ) : '';
}

/**
 * Czy aktywna jest zewnętrzna wtyczka SEO (wtedy motyw nie dubluje meta i schema).
 */
function atelier_seo_plugin_active() {
	$active = defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
	return (bool) apply_filters( 'atelier_seo_plugin_active', $active || (int) atelier_option( 'disable_seo' ) );
}

/**
 * Bezpieczne wyświetlenie meta danych realizacji.
 *
 * @param int    $post_id ID.
 * @param string $key     Klucz bez prefiksu.
 */
function atelier_meta( $post_id, $key ) {
	return get_post_meta( $post_id, '_atelier_' . $key, true );
}
