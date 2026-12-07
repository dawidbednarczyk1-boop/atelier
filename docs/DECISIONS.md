# Decyzje techniczne i ograniczenia

## Decyzje (dlaczego tak)
1. **Motyw blokowy (FSE) zamiast klasycznego + kreatora.** Kolory, typografia, nagłówek, stopka i menu edytowalne w
   Edytorze witryny bez kodu; brak zależności od płatnych kreatorów.
2. **Bez ACF i bez płatnych wtyczek.** Własne panele pól (`meta-fields.php`) i własny menedżer galerii — galeria ACF jest płatna (PRO).
3. **Bloki dynamiczne renderowane w PHP + generyczna rejestracja w JS.** Brak kroku build; edytor pokazuje podgląd z serwera
   (`ServerSideRender`), więc front i podgląd są identyczne. Kontrolki panelu generowane z definicji w `blocks.php`.
4. **Historie i realizacje w edytorze klasycznym**: w WordPress 7.1 panele meta w edytorze blokowym są domyślnie
   zwinięte, a menedżer 150 zdjęć musi być od razu widoczny. Przełącznik: filtr `atelier_story_block_editor`.
5. **Galeria jako JSON w jednym polu meta** (`_atelier_gallery`) — kolejność, układy, podpisy, ★ i rozdziały w jednym
   miejscu; metadane zdjęć wczytywane jednym zapytaniem (`_prime_post_caches`).
6. **Układ edytorski liczony na serwerze** z proporcji zdjęć (pary pionów, szerokie poziomy, pełny ekran dla 3., 10., 17.… poziomego,
   mozaiki) — bez JS, bez przesunięć układu (width/height przy każdym obrazie).
7. **Jedna opcja `atelier_settings`** dla wszystkich ustawień; zapis zakładki scala się z resztą (nie kasuje innych zakładek).
8. **SEO wbudowane, ale ustępuje wtyczkom** (Yoast, Rank Math, SEOPress, AIOSEO, TSF) — bez dublowania znaczników.
   Brak zbiorczej oceny gwiazdkowej z własnych opinii (wytyczne Google o „self-serving reviews”).
9. **Formularz zgodny z cache stron:** brak nonce w HTML; antyspam po stronie przeglądarki (token JS, honeypot) + limit
   na serwerze; REST z fallbackiem admin-post.
10. **Zgody cookies po stronie przeglądarki**, baner tylko gdy są cookies opcjonalne; GA4 ładowany dopiero po zgodzie.
11. **Czcionki lokalne** (RODO, wydajność) — bez Google Fonts.
12. **Animacje tylko przy `prefers-reduced-motion: no-preference`**; kurtyna i „okno” to układ (sticky, clip-path),
    więc działają zawsze. Lenis wyłącznie na urządzeniach z myszą.
13. **Treści demo wyraźnie oznaczone i usuwalne** (`_atelier_demo`), bez fikcyjnych opinii podawanych jako prawdziwe.
14. **Aktywacja niczego nie nadpisuje** (istniejące strony/menu zostają); świadome wdrożenie układu przez „Układ strony” z kopią.
15. **Repozytorium = katalog motywu**, pliki deweloperskie wyłączone z paczek (`.gitattributes`, `tools/build-zip.sh`).
16. **Wdrażanie przez Git Updater z publicznego repozytorium** (decyzja właściciela 2026-12-07: bez płatnych licencji).
    Konsekwencja: kod i dokumentacja są publiczne — żadnych danych osobowych ani sekretów w repozytorium.

## Ograniczenia i pułapki (zweryfikowane)
- **Folder motywu musi zostać `atelier`.** Zmiany z Edytora witryny i style globalne są przypisane do slugu motywu.
- **Wzorce ≠ istniejące strony.** Zmiana `patterns/*.php` nie zmienia stron już zapisanych w bazie (Start, Oferta…).
- **Zgodność z zapisem bloków danej wersji WP.** W WP 7.1 blok Okładka zapisuje `<img>` przed warstwą przyciemnienia;
  inny układ = „nieprawidłowa zawartość bloku” w edytorze.
- **Linki względne w wzorcach i częściach** (`/kontakt/`, `/oferta/`, `/historie-slubne/`) — psują się przy WordPressie w podkatalogu.
- **Obrazy demo we wzorcach** to pliki motywu bez `srcset`/`width`/`height` — do zastąpienia zdjęciami z biblioteki mediów.
- **„Okno” (cover-window)** używa `position: fixed` wewnątrz `clip-path`; przodkowie nie mogą mieć `transform`.
  Warstwy: zdjęcie z-index 0, przyciemnienie 1 (`pointer-events: none`), treść 2 (błąd z 1.9.0 naprawiony w 1.9.2).
- **Kurtyna** działa tylko, gdy blok `atelier/hero` jest pierwszym blokiem treści strony.
- **Zależność Lenis** dopisywana przez `wp_scripts()->registered['atelier']->deps[]` (motion.php) — kruche, ale proste.
- **Lenis w `assets/vendor` jest zmodyfikowany:** zawinięty w IIFE (bez zmiennych globalnych poza `window.Lenis`). Przy aktualizacji powtórzyć.
- **Limit zapytań po `REMOTE_ADDR`:** za proxy/CDN (np. Cloudflare) wszyscy mogą mieć ten sam adres → limit 5/h wspólny.
- **Sekrety w `atelier_settings` jawnym tekstem** (Turnstile secret, tokeny ntfy/Telegram) — standard WordPressa; nie eksportować opcji.
- **`atelier_settings` niedostępne przez REST** — zdalna zmiana ustawień motywu wymaga nowego, zabezpieczonego endpointu.
- **Brak pliku `.pot`** (katalog `languages/` pusty) — teksty źródłowe po polsku; tłumaczenie na inne języki wymaga przygotowania.
- **Brak testów automatycznych w repozytorium** — kontrola przez `tools/check.sh`, `tools/audit-crawl.js` i ręczne zrzuty Playwright.
- **Niezweryfikowane w realnym świecie** (brak sieci w środowisku testowym): dostarczenie powiadomień ntfy/Telegram,
  Turnstile, GA4, kanał Instagram (Smash Balloon) w szablonie po zgodzie, wysyłka e-maili (wymaga SMTP na produkcji).
- **Git Updater:** slug = nazwa repozytorium, więc repozytorium MUSI nazywać się `atelier`; repozytorium publiczne,
  bo prywatne wymaga płatnej licencji po okresie próbnym. Scalenie do `main` z wyższą wersją = aktualizacja na produkcji.
