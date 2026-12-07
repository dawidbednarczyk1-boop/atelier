# Hosting i wdrażanie

## Produkcja — co wiadomo (zweryfikowane 2026-12-07)
- Domena: **https://dawidbednarczyk.pl** (HTTPS działa).
- Motyw w folderze **`wp-content/themes/atelier/`**, wersja **1.9.3** (z adresu `main.css?ver=1.9.3`).
- **Nieznane** (nie zgadywać — zapytać właściciela): firma hostingowa, wersja PHP i WordPressa, lista wtyczek
  (właściciel wspominał o wielu wtyczkach; wcześniej strona mogła używać kreatora typu Elementor),
  wtyczka cache, sposób wysyłki poczty (SMTP?), kopie zapasowe, dostęp SFTP/SSH, środowisko staging,
  czy włączone są GA4, Turnstile i powiadomienia.

## Repozytorium
- GitHub: **`dawidbednarczyk1-boop/atelier`** (od 2026-12-07 **publiczne**; wcześniej `fotograf_www`, prywatne — GitHub przekierowuje starą nazwę), gałąź domyślna `main`.
- **Katalog główny repozytorium = katalog motywu.** Pliki deweloperskie (`CLAUDE.md`, `TODO.md`, `docs/*.md`,
  `tools/`, `.git*`) są wyłączone z paczek: `.gitattributes` (export-ignore, dla archiwów GitHuba) i `tools/build-zip.sh`.
  `docs/instrukcja-kokpit.html` **jest** częścią motywu i zostaje w paczce.

## Wdrożenie — obecny, sprawdzony sposób (ręczny)
1. `bash tools/check.sh` i testy w lokalnym WordPressie (patrz niżej).
2. Podnieś wersję: `Version:` w `style.css` + `ATELIER_VERSION` w `functions.php`.
3. `bash tools/build-zip.sh` → `dist/atelier.zip` (w środku folder `atelier/`).
4. Właściciel: kopia zapasowa → **Wygląd → Motywy → Dodaj nowy → Wyślij motyw na serwer → `atelier.zip`
   → „Zastąp bieżący wgranym”** → wyczyszczenie cache → kontrola strony (Ctrl+F5).
Treści, ustawienia (`atelier_settings`) i zmiany z Edytora witryny zostają (są w bazie).

## Wdrożenie przez Git Updater (wybrane 2026-12-07)
Decyzja właściciela: bez płatnej licencji → repozytorium nazwane `atelier` (= folder motywu) i **publiczne**.
Sprawdzone w kodzie Git Updater 15.0.1: slug motywu = nazwa repozytorium; domyślna gałąź wtyczki to `master`,
dlatego `style.css` ma nagłówki:
```
GitHub Theme URI: https://github.com/dawidbednarczyk1-boop/atelier
Primary Branch: main
```
Publiczne repozytorium = zapytania do API GitHuba bez uwierzytelnienia (bez licencji; limit API GitHuba dla
zapytań anonimowych, wtyczka korzysta z pamięci podręcznej).

**Jednorazowa konfiguracja (właściciel):**
1. Kopia zapasowa strony.
2. Wgrać ręcznie `atelier.zip` w wersji ≥ 1.9.4 (pierwsza z nagłówkami) — „Zastąp bieżący wgranym”.
3. Zainstalować wtyczkę Git Updater (nie ma jej w katalogu WordPress.org — plik z https://git-updater.com,
   Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer) i włączyć.
4. Bez tokenu GitHub (repozytorium publiczne).

**Każda kolejna aktualizacja:** zmiana na gałęzi → testy → PR → scalenie do `main` z podniesioną wersją →
w kokpicie pojawia się aktualizacja motywu „Atelier” (Git Updater sprawdza okresowo; w ustawieniach wtyczki można
wymusić sprawdzenie) → właściciel klika „Aktualizuj”.
**Status (2026-12-07):** nagłówki dodane w 1.9.4; instalacja wtyczki i pierwsza aktualizacja przez nią **niezweryfikowane**
(środowisko testowe nie miało pobranej wtyczki ani dostępu do produkcji).

## Zdalna edycja treści (planowana)
- Użytkownik z rolą **Redaktor** istnieje (2026-12-07). Właściciel tworzy dla niego **Hasło aplikacji** (Profil → Hasła aplikacji).
- Hasło zapisuje się wyłącznie w bezpiecznym formularzu środowiska Claude Code (network secret dla hosta
  `dawidbednarczyk.pl`, Basic auth) — nigdy w czacie ani w repozytorium.
- Zakres: REST API WordPressa (`/wp-json/wp/v2/pages`, `posts`, `historia`, `sesja`, `usluga`, `opinia`, `pytanie`
  — typy treści mają `show_in_rest`). **Ustawienia motywu (`atelier_settings`) nie są dostępne przez REST.**
- Rola Redaktor nie zmieni ustawień motywu ani wtyczek — to celowe ograniczenie.

## Lokalne środowisko testowe (sprawdzone)
```bash
bash tools/dev-setup.sh /tmp/wp-atelier 8080       # WordPress (Composer: johnpbloch/wordpress-core) + SQLite + WP-CLI
php -S 127.0.0.1:8080 -t /tmp/wp-atelier/site /tmp/wp-atelier/router.php
```
- Wymaga PHP 8 (pdo_sqlite, gd), Composera, gita, dostępu do packagist.org i github.com.
  W środowisku Claude Code wordpress.org był zablokowany (brak polskiego pakietu językowego → kokpit i daty po angielsku,
  `lang="en-US"` — to nie błąd motywu).
- Wbudowany serwer PHP nie kompresuje plików i jest jednowątkowy — wyniki wydajności (Lighthouse) są zaniżone.
- Playwright + Chromium są dostępne w środowisku Claude Code (`require('playwright')`), Lighthouse instalowany przez npm.

## Kopie i bezpieczeństwo
- Przed każdym wdrożeniem: kopia (zalecany UpdraftPlus) — stan na produkcji nieznany.
- Narzędzie „Układ strony” ma własną kopię (`atelier_layout_backup`) i przycisk „Przywróć poprzedni stan”.
