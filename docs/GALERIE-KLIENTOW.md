# Wtyczka „Galerie Klientów” — opis techniczny

Osobna wtyczka WordPress w `plugins/galerie-klientow/` (nie jest częścią motywu Atelier). Instrukcja dla właściciela:
`plugins/galerie-klientow/README.md`. Paczka: `bash tools/build-plugin-zip.sh` → `dist/galerie-klientow.zip`.

## Założenia
- Zdjęcia leżą na Google Drive. Wtyczka nie zapisuje ich na serwerze: ani miniatur, ani oryginałów, ani ZIP-ów.
- Drive API v3 przez **konto usługi** (`drive.readonly`). JWT RS256 podpisywany `openssl_sign`, token w transiencie 50 min.
  Klucz JSON w opcji `gk_service_account` (bez autoload), wklejany w Galerie klientów → Ustawienia.
- Bez Composera i zewnętrznych bibliotek. PHP 8.1+ (produkcja: 8.5). Nie używa `curl_close` (przestarzałe w 8.5).

## Struktura
| Plik | Zadanie |
|---|---|
| `galerie-klientow.php` | nagłówek, stałe, aktywacja (flush reguł) |
| `includes/helpers.php` | `gk_gallery()` (meta z domyślnymi), `gk_parse_folder_id()`, `gk_is_expired()`, adresy, `gk_no_page_cache()`, `gk_photos()` |
| `includes/class-gk-drive.php` | token, zapytania, paginacja (`pageSize=1000`, `orderBy=name_natural`, dyski współdzielone), lista galerii, miniatury, strumieniowanie `alt=media` przez cURL |
| `includes/class-gk-zip.php` | ZIP64 w locie: store, bit 3 (deskryptor), bit 11 (UTF-8), duplikaty `-2`, `-3` |
| `includes/post-type.php` | CPT `galeria_klienta` (slug `galeria`, `exclude_from_search`, poza sitemapami WP/Yoast/Rank Math/SEOPress/AIOSEO, wykluczenia WP Rocket), reguły `gk-media`, `gk-zip` |
| `includes/access.php` | hasło → ciasteczko `gk_access_{ID}` = HMAC(ID\|hasło, `wp_salt('auth')`), 30 dni, httponly, SameSite=Lax; blokada 10 prób / 15 min na IP i galerię |
| `includes/media.php` | proxy `/gk-media/{galeria}/{plik}/{rozmiar|full}/` i `/gk-zip/{galeria}/?zakres=all|selected|section:{id}` |
| `includes/selection.php` | AJAX `gk_toggle`, `gk_submit` (nonce `gk_gallery_{ID}` + dostęp), e-mail z listą i ciągiem do Lightrooma |
| `includes/frontend.php` + `templates/` | samodzielne strony (bez `wp_head`, bez motywu): hasło, galeria, „Galeria wygasła” (410) |
| `includes/admin.php`, `includes/settings.php`, `assets/admin.*` | metaboksy, kolumny, odświeżanie listy, odblokuj/wyczyść wybór, ustawienia, test połączenia, instrukcja |

## Dane
- Meta galerii: `_gk_folder` (ID folderu), `_gk_password`, `_gk_date`, `_gk_expires` (Y-m-d), `_gk_cover` (nazwa pliku),
  `_gk_allow_select`, `_gk_dl_single`, `_gk_dl_zip`, `_gk_limit`, `_gk_list` (ostatnia lista z Drive: sekcje + pliki),
  `_gk_list_error`, `_gk_selection` (ID plików), `_gk_sel_locked`, `_gk_sel_sent`, `_gk_sel_message`.
- Transienty: `gk_token_*` (50 min), `gk_fresh_{ID}` (lista świeża przez 10 min), `gk_lock_{ID}` (30 s), `gk_fail_*` (15 min).
- Opcje: `gk_service_account` (autoload: nie), `gk_notify_email`, `gk_rewrite_version`.

## Bezpieczeństwo
- Proxy wydaje **tylko pliki z zapisanej listy folderu danej galerii** i tylko osobie z dostępem. Jeśli pliku nie ma na
  liście, wtyczka raz odświeża listę (najwyżej raz na minutę), a potem zwraca 404. Dowolnego pliku udostępnionego kontu
  usługi nie da się pobrać.
- Jedyny wyjątek bez hasła: **miniatura zdjęcia okładki** (ekran hasła ją pokazuje). Oryginał okładki wymaga hasła.
- Strony galerii: `DONOTCACHEPAGE`, `nocache_headers()`, `X-LiteSpeed-Cache-Control: no-cache`, akcja
  `litespeed_control_set_nocache`, `X-Robots-Tag: noindex, nofollow`, meta robots. Miniatury: `Cache-Control: private,
  max-age=604800`, ETag, 304, `Vary: Cookie` (tylko przeglądarka klienta, żadnych wspólnych cache).
- Wygasła galeria: strona 410, proxy, ZIP i AJAX 410 (administrator nadal widzi podgląd).

## Testy (lokalnie, na atrapie API Google)
Atrapa (`php -S 127.0.0.1:8091`) sprawdzała podpis JWT kluczem publicznym, zakres `drive.readonly`, paginację, wygasanie
linków miniatur i `alt=media`. Wtyczkę kieruje się na atrapę filtrem `gk_drive_api_base` (mu-plugin, tylko lokalnie).
Wynik 2026-12-20: 51/51 testów HTTP (dostęp, ciasteczka, nagłówki cache, 304, cudze pliki → 404, wygasłe linki,
pobieranie, ZIP całość/sekcja/wybrane, limit, blokada po wysłaniu, zmiana hasła, wygaśnięcie, wyszukiwarka, sitemapa),
testy Playwright 1440 i 390 px bez błędów JS, plik 200 MB przez proxy i przez ZIP przy 6 MB pamięci PHP.
**Nie testowano na prawdziwym Google Drive** — to pierwszy krok po instalacji (Testuj połączenie + galeria testowa).
