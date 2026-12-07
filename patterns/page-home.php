<?php
/**
 * Title: Strona główna — komplet sekcji
 * Slug: atelier/page-home
 * Categories: atelier-pages
 * Description: Ekran powitalny, przedstawienie, historie, cytat, oferta, podejście, opinie, najnowsze, FAQ i kontakt.
 * Viewport Width: 1400
 * Post Types: page
 */
foreach ( array( 'hero', 'intro', 'featured-stories', 'quote', 'offer', 'approach', 'featured-photos', 'testimonials', 'latest', 'faq', 'cta' ) as $atelier_section ) {
	echo atelier_pattern_content( $atelier_section ) . "\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
