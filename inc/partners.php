<?php
/**
 * Odznaki partnerów i portali (np. Wesele z Klasą) oraz kody partnerskie.
 *
 * - „Odznaki” — kod HTML z obrazkiem i linkiem (bez skryptów); wyświetlany w stopce, pod opiniami
 *   i w dowolnym miejscu blokiem „Odznaki i rekomendacje”.
 * - „Kody partnerów ze skryptami” — ładowane dopiero po zgodzie na cookies (RODO).
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dozwolony HTML odznak (linki + obrazki, bez skryptów).
 */
function atelier_badge_kses() {
	return array(
		'a'   => array( 'href' => true, 'target' => true, 'title' => true, 'rel' => true ),
		'img' => array( 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'title' => true ),
		'br'  => array(),
		'span' => array(),
	);
}

/**
 * Oczyszczenie kodu odznak: usuwa skrypty i style razem z zawartością, zostawia linki i obrazki.
 *
 * @param string $code Kod.
 */
function atelier_clean_badges( $code ) {
	$code = preg_replace( '#<(script|style|iframe|noscript)\b[^>]*>.*?</\1>#is', '', (string) $code );
	return trim( wp_kses( $code, atelier_badge_kses() ) );
}

/**
 * HTML odznak (oczyszczony, z bezpiecznymi atrybutami linków i leniwym ładowaniem).
 */
function atelier_badges_html() {
	$code = trim( (string) atelier_option( 'partner_badges' ) );
	if ( '' === $code ) {
		return '';
	}
	$html = atelier_clean_badges( $code );
	$html = preg_replace( '/<a\s(?![^>]*\brel=)/i', '<a rel="noopener" ', $html );
	$html = preg_replace( '/<img\s/i', '<img loading="lazy" decoding="async" ', $html );
	return '' === trim( wp_strip_all_tags( $html, true ) ) && false === stripos( $html, '<img' ) ? '' : '<div class="atelier-badges">' . $html . '</div>';
}

/**
 * Blok „Odznaki i rekomendacje”.
 */
function atelier_render_partner_badges() {
	return atelier_badges_html();
}

/*
 * Automatyczne wyświetlanie: w stopce (także gdy stopka była edytowana w Edytorze witryny)
 * oraz pod blokiem opinii.
 */
add_filter(
	'render_block',
	static function ( $html, $block ) {
		if ( is_admin() || atelier_is_editor_preview() ) {
			return $html;
		}
		if ( 'core/template-part' === $block['blockName'] && 'footer' === ( $block['attrs']['slug'] ?? '' ) && (int) atelier_option( 'partner_badges_footer', 1 ) ) {
			$badges = atelier_badges_html();
			if ( $badges ) {
				$row = '<div class="atelier-footer__badges alignwide">' . $badges . '</div>';
				$pos = strrpos( $html, '<div class="wp-block-group alignwide atelier-footer__bottom' );
				$html = false !== $pos ? substr_replace( $html, $row, $pos, 0 ) : $html . $row;
			}
		}
		if ( 'atelier/testimonials' === $block['blockName'] && (int) atelier_option( 'partner_badges_reviews', 1 ) && '' !== trim( $html ) ) {
			$badges = atelier_badges_html();
			if ( $badges ) {
				$html .= '<div class="atelier-reviews-badges">' . $badges . '</div>';
			}
		}
		return $html;
	},
	10,
	2
);

/* Kody partnerów ze skryptami — wyłącznie po zgodzie „marketing”. */
add_action(
	'wp_footer',
	static function () {
		$code = trim( (string) atelier_option( 'partner_scripts' ) );
		if ( '' === $code ) {
			return;
		}
		echo '<div hidden data-consent="marketing"><template>' . $code . '</template></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- zapisywane wyłącznie przez administratora z uprawnieniem unfiltered_html.
	},
	20
);
add_filter( 'atelier_consent_needed', static fn( $needed ) => $needed || '' !== trim( (string) atelier_option( 'partner_scripts' ) ) );
