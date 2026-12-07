# TODO — pomysły i znane problemy

Priorytety: **P1** — wpływa na zlecenia/wizerunek, **P2** — warto, **P3** — kiedyś.
„Treść” = właściciel robi w kokpicie bez zmian w kodzie.

## Decyzje do podjęcia z właścicielem
- [x] **Sposób wdrażania:** Git Updater, repozytorium `atelier`, publiczne (2026-12-07). Nagłówki w 1.9.4.
- [ ] Właściciel: wgrać ręcznie 1.9.4, zainstalować Git Updater, potwierdzić, że widzi motyw „Atelier” (`docs/DEPLOYMENT.md`).
- [x] Zdalna edycja treści przez konto Redaktor: **nie działa** (401, prawdopodobnie zapora BitNinja gubi nagłówek `Authorization`); właściciel edytuje treści sam — `docs/DEPLOYMENT.md`.
- [ ] Informacje o hostingu (PHP/WP, wtyczki, cache, SMTP, kopie, staging) — uzupełnić `docs/DEPLOYMENT.md`.

## P1
- [ ] (Treść) Podmienić 2 obrazy demo na stronie Start: sekcja z cytatem (`demo-09.jpg`) i zaproszenie do kontaktu (`demo-08.jpg`).
- [ ] (Treść) „Domyślny obraz udostępniania” w Ustawienia strony → SEO (brak `og:image` na stronie głównej).
- [x] (Kod, 1.9.5) Baner cookies zasłania podtytuł i przycisk ekranu powitalnego przy pierwszej wizycie — przenieść w prawy róg / zmniejszyć.
- [ ] (Treść) H1 z „fotograf ślubny Koszalin” + jeden prawdziwy fakt na pierwszym ekranie (fakt podaje właściciel).
- [ ] (Treść) Strona główna: zdjęcia powtarzają się 3×; usunąć jedną z sekcji portfolio („Świeżo z reportażu” lub „Kadry…”) albo zmienić okładki.

- [x] (Kod, 1.9.8) Baner „Motyw Atelier jest gotowy” w kokpicie pokazywany tylko raz, po pierwszej instalacji (wcześniej wisiał do kliknięcia „Ukryj”).

## P2
- [x] (Kod, 1.9.6) Przyklejony przycisk „Zapytaj o termin” na telefonie.
- [x] (Kod, 1.9.7) Czytelność: drobne napisy 10,5–11 px (nadtytuły, metryczki, nagłówki stopki) → 12–13 px; tekst Inter 300 → 400 na ciemnym tle.
- [ ] (Kod) Długa nazwa witryny bez logo nachodzi w nagłówku na telefonie (360–390 px) na ikonę menu i przycisk — tytuł ma `white-space: nowrap`. Problem sprzed 1.9.7; na produkcji sprawdzić (może jest logo).
- [ ] (Treść) Krótsza nazwa witryny (tytuły w Google ucinane); menu „START” → „Strona główna”.
- [ ] (Kod) Opcjonalny `og:image` strony głównej z pierwszego zdjęcia bloku `hero`, gdy brak domyślnego.
- [ ] (Kod) Bezpieczny endpoint REST do wybranych ustawień motywu (tylko administrator) — jeśli zdalna edycja ma obejmować `atelier_settings`.
- [ ] (Kod) Linki względne we wzorcach/częściach (`/kontakt/` itd.) → dynamiczne (problem tylko przy WP w podkatalogu).
- [ ] (Kod) Limit zapytań formularza za proxy/CDN — rozważyć `CF-Connecting-IP` (tylko gdy strona faktycznie stoi za Cloudflare).
- [ ] (Treść/SEO) Profil Firmy w Google, opinie, linki z sal weselnych, opisy historii z nazwą sali i miejscowości (zalecenia SEO z sesji).
- [ ] Sprawdzić na produkcji: wczytywanie odznaki Wesele z Klasą, dostarczanie e-maili (SMTP), powiadomienie testowe ntfy/Telegram.

## P3
- [ ] Plik `.pot` i przygotowanie do tłumaczeń.
- [ ] Testy automatyczne (np. Playwright w CI: `tools/check.sh` + `tools/audit-crawl.js` na środowisku z `tools/dev-setup.sh`).
- [ ] Ograniczenie animacji do 1–2 „momentów” (sugestia z przeglądu projektowego; decyzja właściciela — dziś ustawialne w Animacje).
- [ ] Wariant jasnej palety (wizualizacje 6 palet powstały w sesji; nie wdrożono — właściciel zdecydował „nie zmieniamy”).
- [ ] Usunąć zależność przez `wp_scripts()->registered[...]->deps[]` (Lenis) na rzecz rejestracji zależności przy `wp_register_script`.

## Znane problemy (bez planu naprawy)
- Wydajność na telefonie w testach 67–83 (serwer testowy bez kompresji; realny wynik zależy od hostingu i cache).
- Lighthouse: link „Start” oceniany jako mało opisowy (kosmetyka).
