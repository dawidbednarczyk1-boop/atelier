<?php
/**
 * Atelier — motyw blokowy dla fotografa ślubnego.
 *
 * Moduły motywu są w katalogu /inc. Każdy z nich jest niezależny
 * i dokumentuje swoje działanie w nagłówku pliku.
 *
 * @package Atelier
 */

defined( 'ABSPATH' ) || exit;

define( 'ATELIER_VERSION', '1.10.1' );
define( 'ATELIER_DIR', get_template_directory() );
define( 'ATELIER_URI', get_template_directory_uri() );

$atelier_modules = array(
	'helpers',          // Funkcje pomocnicze, odczyt ustawień.
	'setup',            // Wsparcie motywu, rozmiary zdjęć, WebP/AVIF, skrypty i style.
	'post-types',       // Historie ślubne, Portfolio, Oferta, Opinie, FAQ, Zapytania + taksonomia.
	'meta-fields',      // Pola niestandardowe (data, miejsce, cena, źródło opinii…).
	'gallery-options',  // Style galerii i opcje wyświetlania (globalne i dla każdej historii).
	'gallery-admin',    // Menedżer galerii: masowe dodawanie, sortowanie, układy.
	'image-tools',      // Ostrość miniatur, diagnostyka, odświeżanie miniatur.
	'gallery-render',   // Renderowanie galerii (edytorski układ, masonry, siatka) + lightbox.
	'blocks',           // Bloki dynamiczne Gutenberga — rejestracja.
	'block-render',     // Bloki dynamiczne — renderowanie HTML.
	'settings',         // Wygląd → Ustawienia strony.
	'contact-form',     // Formularz zapytań: walidacja, antyspam, e-mail, archiwum zapytań.
	'motion',           // Animacje przy przewijaniu, paralaksa, płynne przewijanie.
	'partners',         // Odznaki partnerów (np. Wesele z Klasą) i kody partnerskie.
	'notifications',    // Powiadomienia na telefon (ntfy / Telegram) o nowych zapytaniach.
	'seo',              // Meta title/description, Open Graph, canonical, Schema.org, sitemap.
	'consent',          // Baner zgód cookies + Google Analytics 4 (Consent Mode v2).
	'patterns',         // Kategorie wzorców bloków.
	'activation',       // Strony startowe, menu, kategorie po aktywacji motywu.
	'demo-import',      // Opcjonalne treści demonstracyjne (wyraźnie oznaczone).
	'layout-setup',     // Zastosowanie układu Atelier na stronie z istniejącymi treściami (z kopią i cofaniem).
);

foreach ( $atelier_modules as $atelier_module ) {
	require_once ATELIER_DIR . '/inc/' . $atelier_module . '.php';
}
unset( $atelier_modules, $atelier_module );
