# Moduły i funkcje

Kolejność ładowania: `functions.php` (`$atelier_modules`). Każdy plik ma nagłówek z opisem.

| Moduł (`inc/`) | Odpowiada za |
|---|---|
| `helpers.php` | `atelier_option()`, `atelier_default_settings()` (wszystkie klucze ustawień), rodzaje sesji, URL kontaktu (`?rodzaj=`), ikony SVG, formatowanie dat, wykrywanie wtyczek SEO |
| `setup.php` | wsparcie motywu, rozmiary zdjęć (`atelier-s` 640, `-m` 1024, `-l` 1600, `-xl` 2200, `-portrait` 900×1200 crop), próg 2560 px, jakość, konwersja do WebP/AVIF, ładowanie CSS/JS, wczesny `<head>` (klasy `js`/`atelier-protect`, preload 2 czcionek, View Transitions), klasa `has-overlay-header`, auto-ALT przy wgrywaniu, ograniczenie typów plików dla nie-adminów; przyklejony przycisk „Zapytaj o termin” na telefonie (`atelier_sticky_cta`, opcja `sticky_cta`; widoczność: `initStickyCta()` w `main.js`) |
| `post-types.php` | typy treści i taksonomia, przypisanie historii do kategorii, ukrywanie galerii prywatnych/z hasłem w archiwach i wyszukiwarce, kolumny w kokpicie |
| `meta-fields.php` | grupy pól (szczegóły realizacji, wygląd galerii, cena usługi, opinia, FAQ) — jeden mechanizm renderu i zapisu, rejestracja meta w REST |
| `gallery-options.php` | 8 stylów galerii + opcje (kolumny, odstępy, proporcje, efekt hover, lightbox, podpisy); rozstrzyganie: historia → ustawienie globalne → domyślne |
| `gallery-admin.php` | panel „Galeria zdjęć”: wgrywanie przeciągnij-upuść (plupload), biblioteka mediów, sortowanie (ręczne, nazwa pliku, data EXIF), układy, ★, okładka, rozdziały tekstowe, zaznaczanie zbiorcze; po zapisie: okładka, przypięcie plików, ALT; **historia/sesja edytowane w edytorze klasycznym** (filtr `atelier_story_block_editor`) |
| `image-tools.php` | „Ostrość miniatur” (skalowanie atrybutu `sizes`, wyłączenie `sizes=auto`), diagnostyka serwera (GD/Imagick, WebP/AVIF), „Odśwież miniatury” (AJAX, partiami, usuwa stare pliki rozmiarów) |
| `gallery-render.php` | render galerii: algorytm układu edytorskiego (`atelier_gallery_rows`), masonry, rzędy, siatka, kolaż, kolumna, taśma filmowa, pokaz slajdów; `atelier_gallery_figure()` (srcset, lazy, link do lightboxa); okładka realizacji; wyróżnione zdjęcia |
| `blocks.php` | definicje 17 bloków `atelier/*` (atrybuty + kontrolki panelu, grupowane w panele), rejestracja, kategoria „Atelier — fotografia”, style bloków rdzenia (`atelier-solid`, `atelier-cta`, `atelier-text`, `atelier-frame`, `atelier-reveal`, `atelier-eyebrow`) |
| `block-render.php` | render bloków: hero, stories, portfolio, services, testimonials, faq (+ FAQPage), featured-photos, day-chapters, contact-links, instagram, story-header, story-gallery, story-nav, related, service-details, story-meta |
| `settings.php` | menu „Ustawienia strony” (zakładki: Firma i kontakt, Social media, Formularz, SEO i analityka, Galerie, Animacje, Zdjęcia i wydajność, Powiadomienia, Partnerzy i odznaki, Cookies i prywatność, Układ strony, Treści demonstracyjne) + strona „Instrukcja”; zapis zakładki scala się z resztą ustawień |
| `contact-form.php` | formularz (blok `contact-form`), walidacja, antyspam (honeypot `website`, token JS ≥ 4 s, limit 5/h/IP, limit linków, opcjonalnie Turnstile), e-mail do właściciela (Reply-To klienta), autoodpowiedź, zapis w „Zapytaniach”, REST + fallback admin-post, cron czyszczący, eksport/usuwanie danych osobowych |
| `motion.php` | zakładka „Animacje”: styl pojawiania się, siła, nagłówki słowo po słowie, paralaksa, płynne przewijanie (Lenis), przewijanie ekranu powitalnego (kurtyna/rozmycie/paralaksa/brak), „okno” dla dużych zdjęć; klasy na `<body>` i `window.atelierMotion` |
| `partners.php` | odznaki partnerów (HTML link+obraz, oczyszczany; w stopce, pod opiniami, blok `partner-badges`); kody partnerów ze skryptami ładowane po zgodzie „marketing” |
| `notifications.php` | powiadomienia push o nowym zapytaniu: ntfy (JSON, domyślnie bez danych osobowych) lub Telegram; przycisk testu |
| `seo.php` | panel SEO, tytuł/opis/robots/canonical/Open Graph/Twitter, JSON-LD (WebSite, LocalBusiness+ProfessionalService, WebPage, ImageGallery, BlogPosting, Service, BreadcrumbList), strona Blog z własnymi polami SEO, filtry sitemapy; wyłącza się przy Yoast/Rank Math/SEOPress/AIOSEO/TSF |
| `consent.php` | baner zgód (tylko gdy są cookies opcjonalne: GA4, Instagram, skrypty partnerów), shortcode `[atelier_cookie_settings]` |
| `patterns.php` | kategorie wzorców, `atelier_pattern_content()`, `atelier_demo_img()`, `[atelier_year]` |
| `activation.php` | pierwsza aktywacja: permalinki, kategorie, strony z wzorców, menu (`wp_navigation`), komunikat powitalny (jednorazowy, tylko po pierwszej instalacji — opcja `atelier_welcome_pending`) |
| `demo-import.php` | import/usunięcie treści demo (16 obrazów, 4 historie, 5 realizacji, 6 usług, 3 opinie, 6 FAQ, 5 wpisów) |
| `layout-setup.php` | „Układ strony”: wdrożenie układu Atelier na stronie z istniejącymi treściami (zostaw / wstaw z kopią / nowa strona), wyłączanie kreatorów (Elementor, Divi…), menu, pełne cofnięcie |

## Bloki `atelier/*`
Sekcje: `hero` (pokaz zdjęć: przejścia, Ken Burns, wysokość, przyciemnienie, wskaźnik, strzałki), `stories`, `portfolio`,
`services`, `testimonials`, `faq`, `contact-form`, `featured-photos`, `day-chapters`, `contact-links`, `instagram`, `partner-badges`.
Do szablonów (kontekst `postId`): `story-header`, `story-gallery`, `story-nav`, `related`, `service-details`, `story-meta`.
W edytorze wszystkie rejestruje `assets/editor/blocks.js` (jeden generyczny `registerBlockType` na podstawie `window.atelierBlocks`).

## JavaScript
- `assets/js/main.js` (`boot()`): `initSmooth` (Lenis), `initHeader`, `initWords`, `initReveal`, `initParallax`,
  `initHeroScroll`, `adminMotionNotice`, `initHero` (pokaz zdjęć), `initPortfolio` (filtry, „Pokaż więcej”),
  `initSliders` (opinie), `initForms` (walidacja, `?rodzaj=`, wysyłka REST), `initConsent` (zgody, GA4), `initToTop`, `initProtect`.
- `assets/js/lightbox.js`: lightbox (klawiatura, gesty, miniatury, autoodtwarzanie, jasny/ciemny) + `initScrollers` (taśma filmowa, pokaz slajdów).
- `assets/admin/gallery.js`: menedżer galerii (`GalleryManager`).

## Szablony i części
`templates/` (brak `front-page.html` — strona główna to zwykła strona „Start” z szablonem `page-wide`): `single-historia`/`single-sesja` (nagłówek historii, opis, galeria,
`story-cta`, nawigacja, powiązane), `archive-historia`, `taxonomy-kategoria_portfolio`, `single-usluga`, `home`
(blog), `single`, `page`, `page-wide`, `page-cover`, `archive`, `search`, `index`, `404`.
`parts/`: `header` (logo/nazwa, nawigacja, przycisk CTA), `footer` (kontakt, menu, social, prawne), `story-cta`.

## Efekty przewijania (1.10.0)
- `atelier/day-chapters` (render w `block-render.php`, wstrzyknięcie w `motion.php` przez `render_block` pod blokiem `atelier-quote-cover` na stronie głównej, gdy opcja `day_chapters` włączona i blok nie jest ręcznie na stronie). Zdjęcia: wyróżnione kadry ★, a gdy ich brak — okładki historii; min. 3. JS `initChapters` (przypięty ekran, kolejne zdjęcia odsłaniane od dołu); bez JS / reduced motion: zdjęcia jedno pod drugim (2 kolumny na desktopie).
- Opcje `quote_words` (JS `initQuoteWords`) i `photo_develop` (JS `initDevelop`, filtr szarości → kolor 1,6 s) — Ustawienia strony → Animacje.
