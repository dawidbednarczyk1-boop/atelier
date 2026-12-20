# CLAUDE.md — motyw WordPress „Atelier” (dawidbednarczyk.pl)

Ten plik czyta Claude Code na początku każdej sesji. Krótko: co to jest, jak pracować, czego nie psuć.
Szczegóły są w `docs/` — zacznij od `docs/CURRENT_STATUS.md`.

## Czym jest ten projekt
- Blokowy motyw WordPress (Full Site Editing) **„Atelier”** dla fotografa ślubnego z Koszalina.
  Działa na żywej stronie **https://dawidbednarczyk.pl** z folderu `wp-content/themes/atelier/`.
- **Katalog główny repozytorium = katalog motywu** (tu leżą `style.css`, `theme.json`, `functions.php`).
  Na serwerze folder motywu MUSI nazywać się `atelier` (zmiana nazwy = WordPress widzi nowy motyw
  i gubi zmiany z Edytora witryny).
- Bez kroku kompilacji: PHP, czysty JS (bez bundlera), CSS. Bez ACF i bez płatnych wtyczek.
- Język interfejsu i treści: **polski** (teksty źródłowe w kodzie są po polsku, text domain `atelier`).
- Wersja motywu: nagłówek `Version:` w `style.css` + stała `ATELIER_VERSION` w `functions.php`
  — zawsze zmieniaj obie naraz.

## Mapa kodu
- `functions.php` — ładuje moduły z `inc/` w ustalonej kolejności (lista z opisami).
- `inc/` — 21 modułów PHP (typy treści, galerie, bloki, formularz, SEO, zgody, animacje…). Opis: `docs/MODULES.md`.
- `templates/`, `parts/` — szablony blokowe (HTML), `patterns/` — wzorce sekcji i całych stron (PHP).
- `assets/css/main.css` — cały front; `assets/js/main.js` + `lightbox.js`; `assets/admin/` — menedżer galerii;
  `assets/editor/blocks.js` — rejestracja bloków w edytorze; `assets/vendor/` — Lenis 1.1.20 (MIT).
- `README.md` — **instrukcja dla właściciela strony** (po polsku, nietechniczna). Aktualizuj ją przy zmianach funkcji.
- `docs/instrukcja-kokpit.html` — instrukcja wyświetlana w kokpicie (Ustawienia strony → Instrukcja). Część motywu!
- `docs/*.md`, `CLAUDE.md`, `TODO.md`, `tools/` — dokumentacja i narzędzia deweloperskie (nie trafiają do paczki).
- `plugins/galerie-klientow/` — **osobna wtyczka** „Galerie Klientów” (prywatne galerie z Google Drive). NIE jest częścią
  motywu: wyłączona z paczki motywu i z archiwów GitHuba (`.gitattributes`), instalowana z `dist/galerie-klientow.zip`.
  Opis: `docs/GALERIE-KLIENTOW.md` i `plugins/galerie-klientow/README.md`.

## Komendy
```bash
bash tools/check.sh                        # składnia: PHP, JS, theme.json (szybko, bez WordPressa)
bash tools/dev-setup.sh /tmp/wp-atelier 8080   # lokalny WordPress + SQLite + ten motyw (ok. 45 s)
php -S 127.0.0.1:8080 -t /tmp/wp-atelier/site /tmp/wp-atelier/router.php       # serwer testowy
BASE=http://localhost:8080 node tools/audit-crawl.js   # audyt SEO/linków/błędów JS całej strony (wymaga playwright)
bash tools/build-zip.sh                    # paczka do wgrania: dist/atelier.zip (folder atelier/)
bash tools/build-plugin-zip.sh             # paczka wtyczki: dist/galerie-klientow.zip
```
Testowy kokpit: `admin` / `admin` — tylko lokalnie. Log błędów: `<katalog>/site/wp-content/debug.log`.
Treści demonstracyjne do testów: `php <katalog>/wp.phar --allow-root --path=<katalog>/site eval 'wp_set_current_user(1); atelier_demo_import();'`.

## Zasady pracy (ważne)
1. **Nie zmieniaj zachowania bez prośby właściciela.** Strona jest produkcyjna i przynosi zlecenia.
2. **Po każdej zmianie:** `tools/check.sh`, potem test w lokalnym WordPressie (strony 200, pusty debug.log,
   zrzut ekranu Playwright na 1440 i 390 px), przy zmianach SEO/szablonów także `tools/audit-crawl.js`.
3. **Wersja:** podnieś `Version` w `style.css` i `ATELIER_VERSION` w `functions.php`; dopisz wpis w `docs/CURRENT_STATUS.md` (historia wersji).
4. **Wdrożenie: Git Updater** (od 1.9.4). Repozytorium `dawidbednarczyk1-boop/atelier` jest **publiczne**; wtyczka
   na stronie porównuje `Version` w `style.css` na gałęzi `main` z wersją zainstalowaną. **Każde scalenie do `main`
   z wyższą wersją = aktualizacja dostępna na produkcji** (właściciel klika „Aktualizuj”). Dlatego: podnoś wersję
   tylko w zmianach gotowych do wdrożenia, a na `main` trafia wyłącznie przetestowany kod (przez PR).
   Awaryjnie: `tools/build-zip.sh` i ręczne „Zastąp bieżący wgranym”. Szczegóły: `docs/DEPLOYMENT.md`.
5. **Git:** pracuj na gałęzi i otwieraj Pull Request; nie wypychaj prosto na `main` bez zgody właściciela.
6. **Sekrety:** nigdy nie zapisuj haseł, tokenów ani kluczy w repozytorium ani w czacie. Klucze (Turnstile, ntfy,
   Telegram, GA4) wpisuje właściciel w kokpicie; dostęp do API strony — przez bezpieczny formularz środowiska (network secret).
7. **Wzorce bloków (patterns/*.php) muszą odpowiadać temu, co zapisuje edytor bloków danej wersji WordPressa**
   (np. w WP 7.1 blok Okładka: `<img>` przed `<span class="wp-block-cover__background">`), inaczej edytor pokaże
   „nieprawidłową zawartość bloku”. Sprawdzaj w edytorze po zmianie wzorca.
8. **Zmiany wzorców nie zmieniają istniejących stron** (treść stron jest zapisana w bazie przy aktywacji).
   Na żywej stronie treści edytuje się w kokpicie, nie w kodzie.
9. Nie twórz fikcyjnych opinii klientów ani realizacji; treści demo muszą być wyraźnie oznaczone (`_atelier_demo`).
10. Animacje respektują `prefers-reduced-motion` — nie usuwaj tego.

## Nie zapisuj w repozytorium
Repozytorium jest **publiczne**: żadnych haseł, tokenów, danych klientów, treści zapytań, adresów e-mail i telefonów
właściciela, kopii bazy ani zrzutów kokpitu z danymi osobowymi.

## Gdzie co jest opisane
- `docs/PROJECT_OVERVIEW.md` — cel, odbiorcy, zakres, strony.
- `docs/ARCHITECTURE.md` — technologie, struktura, przepływ żądania, konwencje.
- `docs/DATABASE.md` — typy treści, meta, opcje, taksonomie, transienty, cron.
- `docs/MODULES.md` — każdy moduł `inc/`, bloki, wzorce, szablony, JS.
- `docs/DEPLOYMENT.md` — hosting, wdrażanie, środowisko testowe, kopie.
- `docs/CURRENT_STATUS.md` — stan, historia wersji, wyniki audytu, czego nie wiemy.
- `docs/DECISIONS.md` — decyzje techniczne i ograniczenia (dlaczego coś jest tak, a nie inaczej).
- `TODO.md` — pomysły i znane problemy.
