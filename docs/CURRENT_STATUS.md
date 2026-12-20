# Aktualny stan projektu (2026-12-07)

## Stan
- Motyw **ukończony i działający na produkcji** (https://dawidbednarczyk.pl, wersja 1.9.3; 1.9.4 = nagłówki Git Updater, czeka na jednorazowe ręczne wgranie).
- Kod w repozytorium = kod na produkcji (wersja 1.9.3; jedyna różnica: `README.md` — poprawione nieaktualne opisy).
- Na produkcji są prawdziwe zdjęcia, historie, opinie i ceny właściciela. Zostały **2 obrazy demonstracyjne z motywu**
  (`demo-09.jpg` w sekcji z cytatem, `demo-08.jpg` w „Opowiedzcie mi swoją historię”) — do podmiany w edytorze strony Start.

## Historia wersji (z sesji rozwojowej)
| Wersja | Zmiany |
|---|---|
| 1.0.0 | Pierwsza wersja: typy treści, galerie z menedżerem, bloki, wzorce, formularz, SEO, zgody, demo |
| 1.1.0 | „Układ strony” — wdrożenie układu na stronie z istniejącymi treściami, z kopią i cofaniem |
| 1.2.0 | Jakość miniatur (domyślnie 90), „Ostrość miniatur”, diagnostyka, „Odśwież miniatury” |
| 1.3.0 | Powiadomienia na telefon (ntfy / Telegram) |
| 1.4.0 | Odznaki partnerów (Wesele z Klasą) w rogu stopki i pod opiniami |
| 1.5.0 | Ochrona zdjęć (prawy przycisk, przeciąganie, przytrzymanie na telefonie) |
| 1.6.0 | 8 stylów galerii, opcje wyglądu, lightbox: jasny motyw, miniatury, pokaz slajdów |
| 1.6.1 | Karuzela opinii: całe karty, krok o jedną kartę |
| 1.7.0 | Ekran powitalny: przejścia, Ken Burns, wysokość, przyciemnienie, wskaźnik, strzałki |
| 1.8.0 | Animacje przy przewijaniu (style, siła, słowa w nagłówkach, paralaksa, Lenis) |
| 1.9.0 | Kurtyna na ekranie powitalnym, „okno” dla dużych zdjęć, komunikat dla admina o ograniczeniu ruchu |
| 1.9.1 | Spokojniejszy układ kart „Wybrane historie” |
| 1.9.2 | Naprawa: warstwa przyciemnienia nad treścią okładki blokowała kliknięcia (błąd z 1.9.0) |
| 1.9.3 | SEO: pola SEO strony Blog, H2 dla usług na stronie Oferta, preload czcionki z polskimi znakami, „Strona główna” w menu (nowe instalacje) |
| 1.9.4 | Nagłówki Git Updater (`GitHub Theme URI`, `Primary Branch: main`) — bez zmian w działaniu |
| 1.9.5 | Baner cookies: kompaktowy, w prawym dolnym rogu (komputer) i niski pasek u dołu (telefon) — nie zasłania tytułu i przycisku ekranu powitalnego |
| 1.9.6 | Przyklejony przycisk „Zapytaj o termin” na telefonie (po pierwszym ekranie; chowa się przy formularzu, stopce, banerze cookies, menu i na stronie Kontakt); opcja w Ustawienia strony → Firma i kontakt |
| 1.9.7 | Czytelność: drobne napisy (nadtytuły, metryczki, etykiety, stopka) 10,5–11,5 px → 12–13 px; tekst Inter 300 → 400 (theme.json, lead, podtytuł ekranu powitalnego, formularz); rozmiar „Bardzo mały” 0,75 → 0,8 rem |
| 1.9.8 | Komunikat „Motyw Atelier jest gotowy” w kokpicie: tylko raz, po pierwszej instalacji (nie po aktualizacji ani ponownej aktywacji) |
| 1.10.0 | Trzy efekty przewijania (domyślnie włączone, wyłączalne w Animacje): „Dzień ślubu w rozdziałach” (nowy blok `atelier/day-chapters`, wstrzykiwany na stronie głównej pod cytatem — bez edycji strony w kokpicie), „wywoływanie” zdjęcia otwierającego historię, cytat rozjaśniany słowo po słowie. Wszystkie szanują `prefers-reduced-motion` |
| 1.10.1 | Poprawki z audytu wizualnego: nagłówek na telefonie (nazwa nie nachodzi na menu, przycisk w nagłówku zastąpiony przyklejonym paskiem), czytelność tekstu na ekranie powitalnym, widoczne ramki pól formularza, większe etykiety, nazwa marki w stopce z ustawień (`[atelier_brand]`) |
| 1.10.2 | Poprawki z audytu, część 2: karty oferty równej wysokości z ceną w jednym rzędzie, spokojniejszy cudzysłów w opiniach, cele dotykowe ≥ 44 px na telefonach |
| — | Osobna wtyczka **Galerie Klientów 1.0.0** (`plugins/galerie-klientow/`, poza motywem): prywatne galerie z Google Drive. Opis: `docs/GALERIE-KLIENTOW.md` |

## Ostatni audyt (wersja 1.9.3, czysta instalacja z treściami demo)
- Składnia: 40 plików PHP, 4 JS (bez vendor), `theme.json` — bez błędów. `debug.log` motywu pusty.
- 37 podstron, 61–66 linków wewnętrznych: 0 zepsutych, 0 błędów JS, jeden H1 na stronie, poprawne JSON-LD,
  canonical, Open Graph, sitemap i robots.txt; 404 z `noindex`.
- Lighthouse (serwer testowy bez kompresji): dostępność 100, dobre praktyki 100, SEO 92–100;
  wydajność komputer 94–100, telefon 67–83; CLS 0–0,034.

## Obserwacje z produkcji (przegląd 2026-12-07, tylko odczyt)
- Baner cookies przy pierwszej wizycie zasłania podtytuł i przycisk ekranu powitalnego (desktop, lewy dół). **Naprawione w 1.9.5.**
- Te same zdjęcia pojawiają się 3× na stronie głównej; Beata & Paweł oraz Marta & Dawid są w dwóch sekcjach.
- H1 „Historie, które zostają na zawsze.” bez frazy „fotograf ślubny Koszalin” i bez twardego faktu.
- Długa nazwa witryny w nagłówku; menu nadal „START” (instalacja sprzed 1.9.3).
- Obraz odznaki Wesele z Klasą nie wczytał się w środowisku testowym (możliwa blokada sieci po naszej stronie — niezweryfikowane).
- Brak `og:image` na stronie głównej, jeśli nie ustawiono „Domyślnego obrazu udostępniania”.

## Czego nie wiemy (do potwierdzenia z właścicielem)
Hosting, wersje PHP/WordPressa, wtyczki, cache, SMTP, kopie zapasowe, staging, dostęp SFTP/SSH;
czy wpisano GA4, Search Console, Turnstile, ntfy/Telegram; czy w Edytorze witryny zmieniano szablony/części
(takie zmiany są w bazie i mają pierwszeństwo przed plikami motywu); czy Git Updater został zainstalowany i działa (`docs/DEPLOYMENT.md`).

## Jak zacząć w nowej sesji
1. Przeczytaj `CLAUDE.md`, ten plik i `TODO.md`.
2. `bash tools/check.sh`, potem `bash tools/dev-setup.sh /tmp/wp-atelier 8080` i demo (komenda w `CLAUDE.md`).
3. Zmiany na gałęzi → test → PR → po akceptacji `tools/build-zip.sh` i wdrożenie wg `docs/DEPLOYMENT.md`.
