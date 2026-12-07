# TODO — pomysły i znane problemy

Priorytety: **P1** — wpływa na zlecenia/wizerunek, **P2** — warto, **P3** — kiedyś.
„Treść” = właściciel robi w kokpicie bez zmian w kodzie.

## Decyzje do podjęcia z właścicielem
- [ ] **Sposób wdrażania** (`docs/DEPLOYMENT.md`): Git Updater wymaga (a) nagłówka `GitHub Theme URI`,
      (b) repozytorium o nazwie `atelier` (obecnie `fotograf_www`), (c) przy prywatnym repo — płatnej licencji po okresie próbnym.
      Alternatywy: GitHub Actions + SFTP (darmowe, wymaga danych serwera w GitHub Secrets) lub ręczna paczka.
- [ ] Konto **Redaktor** + Hasło aplikacji do zdalnej edycji treści (właściciel tworzy; hasło tylko w formularzu sekretów środowiska).
- [ ] Informacje o hostingu (PHP/WP, wtyczki, cache, SMTP, kopie, staging) — uzupełnić `docs/DEPLOYMENT.md`.

## P1
- [ ] (Treść) Podmienić 2 obrazy demo na stronie Start: sekcja z cytatem (`demo-09.jpg`) i zaproszenie do kontaktu (`demo-08.jpg`).
- [ ] (Treść) „Domyślny obraz udostępniania” w Ustawienia strony → SEO (brak `og:image` na stronie głównej).
- [ ] (Kod) Baner cookies zasłania podtytuł i przycisk ekranu powitalnego przy pierwszej wizycie — przenieść w prawy róg / zmniejszyć.
- [ ] (Treść) H1 z „fotograf ślubny Koszalin” + jeden prawdziwy fakt na pierwszym ekranie (fakt podaje właściciel).
- [ ] (Treść) Strona główna: zdjęcia powtarzają się 3×; usunąć jedną z sekcji portfolio („Świeżo z reportażu” lub „Kadry…”) albo zmienić okładki.

## P2
- [ ] (Kod) Przyklejony przycisk „Zapytaj o termin” na telefonie.
- [ ] (Kod) Czytelność: drobne napisy 10,5–11 px (nadtytuły, metryczki, nagłówki stopki) → 12–13 px; tekst Inter 300 → 400 na ciemnym tle.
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
