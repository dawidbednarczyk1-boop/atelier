# Struktura danych (baza WordPressa)

Motyw **nie tworzy własnych tabel**. Używa standardowych tabel WordPressa (`wp_posts`, `wp_postmeta`,
`wp_options`, `wp_terms`/`wp_term_taxonomy`/`wp_term_relationships`). Prefiks tabel na produkcji: nieznany.

## Typy treści (`wp_posts.post_type`) — `inc/post-types.php`
| post_type | Kokpit | Publiczny | Adres | Uwagi |
|---|---|---|---|---|
| `historia` | Historie ślubne | tak | `/historie-slubne/<slug>/`, archiwum `/historie-slubne/` | edycja w **klasycznym** edytorze; automatycznie w kategorii `historie-slubne` |
| `sesja` | Portfolio | tak | `/portfolio/<slug>/` | bez archiwum (strona „Portfolio” z blokiem) |
| `usluga` | Oferta | tak | `/oferta/<slug>/` | kolejność: `menu_order` |
| `opinia` | Opinie | nie (tylko UI) | — | tytuł = imię, treść = opinia |
| `pytanie` | FAQ | nie | — | tytuł = pytanie, treść = odpowiedź, `menu_order` |
| `zapytanie` | Zapytania | nie | — | status `private`; tworzenie ręczne zablokowane (`create_posts => do_not_allow`) |
| `page`, `post`, `attachment` | standard | | | strony z wzorców, blog, zdjęcia |
| `wp_navigation`, `wp_template`, `wp_template_part`, `wp_global_styles` | standard FSE | | | menu i zmiany z Edytora witryny (przypisane do motywu `atelier`) |

## Taksonomie
| Taksonomia | Dla | Adres | Terminy tworzone przy aktywacji |
|---|---|---|---|
| `kategoria_portfolio` (hierarchiczna) | `historia`, `sesja` | `/portfolio/kategoria/<slug>/` | `historie-slubne`, `sesje-narzeczenskie`, `sesje-plenerowe`, `fotografia-rodzinna`, `sesje-portretowe`, `inne-realizacje` |
| `category` (blog) | `post` | standard | „Poradnik pary młodej”, „Miejsca na sesję”, „Za kulisami”, „Inspiracje” |

Taksonomia jest rejestrowana **przed** typami treści — inaczej reguły `/portfolio/<slug>/` przechwyciłyby `/portfolio/kategoria/…`.

## Meta wpisów (`wp_postmeta`, klucze z prefiksem `_atelier_` = ukryte)
**`historia` / `sesja`** (`inc/meta-fields.php`, `inc/gallery-admin.php`, `inc/gallery-options.php`)
| Klucz | Typ | Opis |
|---|---|---|
| `_atelier_gallery` | JSON (string) | lista elementów: `{type:"image", id, layout:auto\|full\|wide\|single\|pair\|mosaic, caption, featured:0\|1}` lub `{type:"text", title, text}` |
| `_atelier_gallery_rev` | string | znacznik zmiany (aktywuje „Zapisz” w edytorze); bez znaczenia biznesowego |
| `_atelier_photo_count` | int | liczba zdjęć (kolumna w kokpicie) |
| `_atelier_couple`, `_atelier_date` (Y-m-d), `_atelier_venue`, `_atelier_location` | string | szczegóły realizacji |
| `_atelier_featured`, `_atelier_private` | 0/1 | wyróżnienie na stronie głównej; galeria prywatna (ukryta + noindex) |
| `_atelier_gallery_style`, `_atelier_g_columns`, `_atelier_g_gap`, `_atelier_g_ratio`, `_atelier_g_hover`, `_atelier_g_lightbox`, `_atelier_g_captions` | string | wygląd galerii; pusty = ustawienie globalne |

**`usluga`**: `_atelier_price`, `_atelier_individual` (0/1), `_atelier_tagline`, `_atelier_features` (linie), `_atelier_session` (slug rodzaju sesji), `_atelier_cta`.
**`opinia`**: `_atelier_occasion`, `_atelier_source` (google\|facebook\|instagram\|email\|other), `_atelier_source_url`, `_atelier_story` (ID realizacji), `_atelier_featured`.
**`pytanie`**: `_atelier_featured`.
**`zapytanie`**: `_atelier_email`, `_atelier_phone`, `_atelier_type`, `_atelier_event_date`, `_atelier_venue`, `_atelier_message`, `_atelier_consent` (data + treść zgody). Tytuł: „Imię — Rodzaj sesji”.
**SEO** (`post`, `page`, `historia`, `sesja`, `usluga`): `_atelier_seo_title`, `_atelier_seo_desc`, `_atelier_seo_noindex`.
**Treści demo** (dowolny typ, także `attachment`): `_atelier_demo = 1` — po tym kluczu usuwa je „Usuń treści demonstracyjne”.
**Zdjęcia**: `_wp_attachment_image_alt` uzupełniany automatycznie („<tytuł> — reportaż ślubny”), gdy pusty.
Standardowe: `_thumbnail_id` (okładka; ustawiana z pierwszego zdjęcia galerii, gdy brak), `_wp_page_template` (`page-wide`, `page-cover`).

## Opcje (`wp_options`)
| Opcja | Zawartość |
|---|---|
| `atelier_settings` | **wszystkie ustawienia motywu** (tablica): dane firmy i kontakt, social media, formularz, SEO/GA4, galerie, animacje, zdjęcia, powiadomienia, partnerzy, cookies. Lista kluczy i wartości domyślnych: `atelier_default_settings()` w `inc/helpers.php`. **Zawiera sekrety** wpisane przez właściciela: `turnstile_secret`, `ntfy_token`, `telegram_token` (jawnym tekstem — standard WP). Nie eksportuj tej opcji publicznie. |
| `atelier_installed` | wersja przy pierwszej aktywacji (blokuje ponowne tworzenie stron) |
| `atelier_welcome_pending` | komunikat powitalny czeka na pokazanie (ustawiane przy pierwszej instalacji, usuwane po pierwszym wyświetleniu; od 1.9.8). Stara opcja `atelier_welcome_dismissed` (do 1.9.7) nie jest już używana |
| `atelier_layout_backup` | kopia zapasowa narzędzia „Układ strony”: `time`, `options` (show_on_front, page_on_front, page_for_posts, wp_page_for_privacy_policy), `settings`, `pages` (treść + meta szablonu/kreatora), `created`, `nav`. Usuwana po „Przywróć”. |
| standardowe zmieniane przez motyw | `permalink_structure` (`/%postname%/`, gdy puste), `show_on_front`, `page_on_front`, `page_for_posts`, `wp_page_for_privacy_policy`, `blogdescription` (tylko gdy domyślne) |

## Transienty i cron
- `atelier_featured_photos` — lista wyróżnionych zdjęć (12 h; czyszczony przy zapisie wpisu).
- `atelier_rl_<hash>` — licznik zapytań z formularza (limit 5/h); hash z IP i godziny, sam adres IP nie jest zapisywany.
- Cron `atelier_cleanup_inquiries` (codziennie) — usuwa zapytania starsze niż `inquiry_retention` dni (domyślnie 365).

## Ciasteczka (przeglądarka)
`atelier_consent` — wybór zgód (JSON: `analytics`, `marketing`, `v`, `t`), 12 miesięcy, `SameSite=Lax`.

## Prywatność danych
Zapytania obsługują narzędzia WordPressa „Eksportuj/Usuń dane osobowe” (exporter/eraser `atelier-inquiries`).
