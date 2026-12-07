# Hosting i wdrażanie

## Produkcja — co wiadomo (zweryfikowane 2026-12-07)
- Domena: **https://dawidbednarczyk.pl** (HTTPS działa).
- Motyw w folderze **`wp-content/themes/atelier/`**, wersja **1.9.3** (z adresu `main.css?ver=1.9.3`).
- **Nieznane** (nie zgadywać — zapytać właściciela): firma hostingowa, wersja PHP i WordPressa, lista wtyczek
  (właściciel wspominał o wielu wtyczkach; wcześniej strona mogła używać kreatora typu Elementor),
  wtyczka cache, sposób wysyłki poczty (SMTP?), kopie zapasowe, dostęp SFTP/SSH, środowisko staging,
  czy włączone są GA4, Turnstile i powiadomienia.

## Repozytorium
- GitHub: `dawidbednarczyk1-boop/fotograf_www` (prywatne), gałąź domyślna `main`.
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

## Wdrożenie automatyczne — OTWARTA DECYZJA
Właściciel wybrał wstępnie wtyczkę **Git Updater** (aktualizacja motywu z GitHuba przyciskiem w kokpicie).
Sprawdzone w kodzie Git Updater 15.0.1 (2026-12):
- motyw musi mieć nagłówek `GitHub Theme URI: https://github.com/<owner>/<repo>` (bez `.git`) — **jeszcze nie dodany**;
- Git Updater identyfikuje motyw po **nazwie repozytorium** (`slug = repo`, plik `<repo>/style.css`) — repozytorium
  `fotograf_www` ≠ folder `atelier`, więc trzeba albo **zmienić nazwę repozytorium na `atelier`**, albo zmienić folder
  motywu (odradzane: WordPress potraktuje to jak nowy motyw i zgubi zmiany z Edytora witryny);
- repozytorium jest **prywatne** → wymaga zapytań z uwierzytelnieniem (token GitHub w ustawieniach Git Updater),
  a według README wtyczki po okresie próbnym zapytania uwierzytelnione wymagają **płatnej licencji**.
Alternatywy bez opłat: (B) GitHub Actions wgrywa motyw przez SFTP/SSH po zatwierdzeniu w `main` — dane serwera
właściciel wpisuje w *Settings → Secrets and variables → Actions*; (C) obecny ręczny sposób z paczką z `tools/build-zip.sh`.
Szczegóły i status: `TODO.md`.

## Zdalna edycja treści (planowana)
- Właściciel tworzy użytkownika z rolą **Redaktor** i **Hasło aplikacji** (Profil → Hasła aplikacji).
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
