<?php
/**
 * Zgody cookies + Google Analytics 4.
 *
 * - Baner pojawia się tylko, gdy strona faktycznie używa cookies opcjonalnych (GA4 lub osadzony kanał Instagram).
 * - „Odrzuć” jest tak samo widoczny jak „Akceptuj” (wytyczne EROD / UODO).
 * - GA4 ładuje się dopiero po zgodzie na analitykę; Consent Mode v2 z domyślną odmową.
 * - Wybór zapisywany w cookie „atelier_consent” (12 miesięcy); zmiana zawsze możliwa przez link w stopce.
 * - Całość działa po stronie przeglądarki — zgodne z cache stron (WP Super Cache, LiteSpeed, W3TC…).
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Czy potrzebny jest baner (czy są cookies opcjonalne).
 */
function atelier_consent_needed() {
	return (bool) apply_filters( 'atelier_consent_needed', (bool) atelier_option( 'ga4_id' ) || (bool) trim( (string) atelier_option( 'instagram_embed' ) ) );
}

add_action( 'wp_footer', 'atelier_consent_banner', 5 );
/**
 * Baner zgód.
 */
function atelier_consent_banner() {
	if ( ! atelier_consent_needed() || is_customize_preview() ) {
		return;
	}
	$privacy = (int) atelier_option( 'privacy_page' ) ? get_permalink( (int) atelier_option( 'privacy_page' ) ) : get_privacy_policy_url();
	$ga      = strtoupper( (string) atelier_option( 'ga4_id' ) );
	?>
	<div class="atelier-consent" id="atelier-consent" role="dialog" aria-modal="false" aria-labelledby="atelier-consent-title" aria-describedby="atelier-consent-text" hidden data-ga="<?php echo esc_attr( $ga ); ?>" data-version="1">
		<div class="atelier-consent__inner">
			<p class="atelier-consent__title" id="atelier-consent-title"><?php esc_html_e( 'Prywatność', 'atelier' ); ?></p>
			<p class="atelier-consent__text" id="atelier-consent-text">
				<?php echo esc_html( atelier_option( 'cookie_text' ) ); ?>
				<?php if ( $privacy ) : ?>
					<a href="<?php echo esc_url( $privacy ); ?>"><?php esc_html_e( 'Polityka prywatności', 'atelier' ); ?></a>
				<?php endif; ?>
			</p>
			<form class="atelier-consent__prefs" hidden>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Kategorie plików cookies', 'atelier' ); ?></legend>
					<label><input type="checkbox" checked disabled> <span><strong><?php esc_html_e( 'Niezbędne', 'atelier' ); ?></strong> — <?php esc_html_e( 'działanie strony i zapamiętanie wyboru zgód.', 'atelier' ); ?></span></label>
					<?php if ( $ga ) : ?>
						<label><input type="checkbox" name="analytics" value="1"> <span><strong><?php esc_html_e( 'Analityczne', 'atelier' ); ?></strong> — <?php esc_html_e( 'Google Analytics: anonimowe statystyki odwiedzin.', 'atelier' ); ?></span></label>
					<?php endif; ?>
					<?php if ( trim( (string) atelier_option( 'instagram_embed' ) ) ) : ?>
						<label><input type="checkbox" name="marketing" value="1"> <span><strong><?php esc_html_e( 'Zewnętrzne media', 'atelier' ); ?></strong> — <?php esc_html_e( 'wyświetlanie publikacji z Instagrama.', 'atelier' ); ?></span></label>
					<?php endif; ?>
				</fieldset>
			</form>
			<div class="atelier-consent__actions">
				<button type="button" class="atelier-btn atelier-btn--small" data-consent-action="reject"><span><?php esc_html_e( 'Tylko niezbędne', 'atelier' ); ?></span></button>
				<button type="button" class="atelier-btn atelier-btn--small atelier-consent__customize" data-consent-action="customize"><span><?php esc_html_e( 'Dostosuj', 'atelier' ); ?></span></button>
				<button type="button" class="atelier-btn atelier-btn--small" data-consent-action="save" hidden><span><?php esc_html_e( 'Zapisz wybór', 'atelier' ); ?></span></button>
				<button type="button" class="atelier-btn atelier-btn--small atelier-btn--solid" data-consent-action="accept"><span><?php esc_html_e( 'Akceptuję wszystkie', 'atelier' ); ?></span></button>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Link „Ustawienia cookies” — shortcode do wstawienia np. w stopce: [atelier_cookie_settings]
 */
add_shortcode(
	'atelier_cookie_settings',
	static function () {
		if ( ! atelier_consent_needed() ) {
			return '';
		}
		return '<button type="button" class="atelier-link-button" data-consent-open>' . esc_html__( 'Ustawienia cookies', 'atelier' ) . '</button>';
	}
);
