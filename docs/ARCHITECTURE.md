# Architektura i technologie

## Technologie
| Warstwa | Technologia |
|---|---|
| CMS | WordPress, motyw blokowy (FSE), `theme.json` v3. Wymagania w `style.css`: WP ≥ 6.6, testowane do 7.1, PHP ≥ 8.0 |
| Back-end | PHP (moduły w `inc/`, bez Composera, bez klas — funkcje z prefiksem `atelier_`) |
| Front-end | Szablony blokowe (HTML) + bloki dynamiczne renderowane w PHP; czysty JS (ES5/ES2015, bez bundlera); jeden arkusz `assets/css/main.css` |
| Edytor | `assets/editor/blocks.js` — rejestruje wszystkie bloki `atelier/*` generycznie z definicji PHP (podgląd przez `ServerSideRender`) |
| Kokpit | Menedżer galerii: jQuery + jQuery UI Sortable + `wp.media` + `wp.Uploader` (plupload) — wszystko z rdzenia WP |
| Czcionki | Cormorant Garamond, Inter — pliki WOFF2 lokalnie (`assets/fonts`, licencja OFL), deklarowane w `theme.json` |
| Biblioteki | Lenis 1.1.20 (MIT, `assets/vendor/`) — tylko przy włączonym „płynnym przewijaniu” |
| Usługi zewnętrzne (opcjonalne) | Google Analytics 4 (po zgodzie), Cloudflare Turnstile, ntfy.sh / Telegram (powiadomienia), Smash Balloon (kod skrótu Instagrama) |

Brak kroku build, brak testów automatycznych w repozytorium (testy były wykonywane skryptami Playwright — patrz `tools/`).

## Struktura katalogów
```
/ (repozytorium = motyw „atelier”)
├── style.css            nagłówek motywu (Version!)
├── theme.json           paleta, czcionki, rozmiary, style elementów/bloków, części szablonu, szablony własne
├── functions.php        stałe ATELIER_VERSION/DIR/URI + lista modułów inc/ (kolejność ma znaczenie)
├── inc/                 21 modułów (docs/MODULES.md)
├── templates/           14 szablonów: index, home, archive, search, 404, page, page-wide, page-cover,
│                        single, single-historia, single-sesja, single-usluga, archive-historia,
│                        taxonomy-kategoria_portfolio
├── parts/               header, footer, story-cta
├── patterns/            18 wzorców: sekcje (hero, intro, featured-stories, quote, offer, approach,
│                        featured-photos, testimonials, latest, faq, cta, instagram) i strony (page-*)
├── assets/css           main.css (front + edytor), editor.css, editor-ui.css
├── assets/js            main.js (front), lightbox.js (tylko strony z galerią)
├── assets/admin         gallery.js (menedżer galerii), admin.css
├── assets/editor        blocks.js
├── assets/fonts|vendor|demo   czcionki, Lenis, 16 obrazów demonstracyjnych („DEMO”)
├── docs/                instrukcja-kokpit.html (część motywu) + dokumentacja deweloperska *.md
├── tools/               skrypty deweloperskie (nie trafiają do paczki)
└── README.md            instrukcja dla właściciela strony
```

## Przepływ: jak powstaje strona
1. `functions.php` ładuje moduły → rejestracja typów treści (`init` 5), meta (`init` 20), bloków (`init` 30).
2. WordPress wybiera szablon z `templates/` (lub zmodyfikowaną kopię z bazy, jeśli edytowano go w Edytorze witryny).
3. Szablon zawiera bloki rdzenia + bloki `atelier/*`. Bloki dynamiczne renderuje `atelier_render_<slug>()`
   (`inc/block-render.php`; formularz w `contact-form.php`, odznaki w `partners.php`) owinięte w
   `<div class="atelier-block atelier-block--<slug>">`.
4. Strony (Start, Oferta…) mają treść zapisaną w bazie (z wzorców przy aktywacji) — edytowalną w edytorze bloków.
5. `wp_head`: wczesny skrypt (`html.js`, `atelier-protect`), preload czcionek, View Transitions, SEO (`seo.php`),
   ustawienia JS (`window.atelierMotion`, `window.atelierProtect`).
6. Front JS (`main.js`, `defer`): nagłówek, animacje, pokaz zdjęć, portfolio, karuzela opinii, formularz (REST),
   zgody cookies/GA4, ochrona zdjęć. `lightbox.js` dołączany przez `wp_enqueue_script` w rendererze galerii.

## Konwencje
- Prefiks `atelier_` dla funkcji, opcji, meta (`_atelier_*`), hooków; klasy CSS `atelier-*`; text domain `atelier`.
- Wszystkie ustawienia motywu w jednej opcji `atelier_settings` (tablica), odczyt przez `atelier_option( $key, $default )`;
  wartości domyślne w `atelier_default_settings()` (`inc/helpers.php`).
- Zapis w kokpicie: nonce + `current_user_can` + sanitizacja per typ pola; wyjście escapowane (`esc_*`, `wp_kses`).
- Kolory w CSS wyłącznie przez zmienne `--wp--preset--color--*` (aliasy `--a-*` na `:root`) — zmiana palety w
  Wygląd → Edytor → Style zmienia całą stronę.
- Animacje tylko w `@media (prefers-reduced-motion: no-preference)`; ukrywanie treści do animacji tylko przy `html.js`.
- Własne filtry: `atelier_gallery_post_types`, `atelier_seo_plugin_active`, `atelier_consent_needed`,
  `atelier_story_block_editor`; akcja `atelier_inquiry_received( $post_id, $data, $type_label )`.

## Integracje i punkty wejścia
| Typ | Nazwa | Moduł |
|---|---|---|
| REST | `POST /wp-json/atelier/v1/contact` (publiczny; zabezpieczenia w kodzie) | contact-form |
| admin-post | `atelier_contact` (fallback bez JS), `atelier_demo_import`, `atelier_demo_remove`, `atelier_layout_apply`, `atelier_layout_restore`, `atelier_push_test` | różne |
| AJAX (zalogowani) | `atelier_gallery_info`, `atelier_regen_list`, `atelier_regen_batch` | gallery-admin, image-tools |
| Shortcody | `[atelier_year]`, `[atelier_cookie_settings]` | patterns, consent |
| Cron | `atelier_cleanup_inquiries` (codziennie) | contact-form |
| Globalne JS | `atelierMotion`, `atelierProtect`, `atelierLightbox`, `atelierGM`, `atelierBlocks`, `atelierLenis`, `atelierGA` | — |

Bezpieczeństwo i decyzje projektowe: `docs/DECISIONS.md`.
