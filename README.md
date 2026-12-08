# Atelier — motyw WordPress dla fotografa ślubnego

Ciemny, edytorski motyw blokowy (Full Site Editing) dla fotografa ślubnego i portretowego.
Wszystkie treści — teksty, zdjęcia, menu, stopka, kolory, typografia, historie, usługi, ceny,
opinie, FAQ i formularz — edytuje się w kokpicie WordPressa, bez kodu.

**Wymagania:** WordPress 6.6+ (testowane na 7.1), PHP 8.0+. Bez płatnych wtyczek i bez ACF.

---

## Spis treści

1. [Instalacja i pierwsza konfiguracja](#1-instalacja-i-pierwsza-konfiguracja)
2. [Jak dodać nową historię ślubną — krok po kroku](#2-jak-dodać-nową-historię-ślubną--krok-po-kroku)
3. [Działy kokpitu — co gdzie edytować](#3-działy-kokpitu--co-gdzie-edytować)
4. [Wtyczki — co jest potrzebne, a co opcjonalne](#4-wtyczki--co-jest-potrzebne-a-co-opcjonalne)
5. [Galerie: układy, wydajność, zdjęcia](#5-galerie-układy-wydajność-zdjęcia)
6. [SEO](#6-seo)
7. [Prywatność, zgody, bezpieczeństwo](#7-prywatność-zgody-bezpieczeństwo)
8. [Struktura plików motywu](#8-struktura-plików-motywu)
9. [Treści demonstracyjne](#9-treści-demonstracyjne)
10. [Lista kontrolna przed publikacją](#10-lista-kontrolna-przed-publikacją)

---

## 1. Instalacja i pierwsza konfiguracja

1. **Wygląd → Motywy → Dodaj nowy → Wyślij motyw na serwer** → wybierz `atelier.zip` → *Zainstaluj* → *Włącz*.
2. Przy aktywacji motyw jednorazowo (niczego nie nadpisuje, jeśli już istnieje):
   - ustawia przyjazne adresy URL (`/%postname%/`),
   - tworzy strony: **Start, Portfolio, Oferta, O mnie, Blog, Kontakt, Polityka prywatności**,
   - ustawia stronę Start jako stronę główną, a Blog jako stronę wpisów,
   - tworzy menu: `STRONA GŁÓWNA | PORTFOLIO | HISTORIE ŚLUBNE | OFERTA | O MNIE | BLOG | KONTAKT`
     (instalacje sprzed wersji 1.9.3 mają pierwszą pozycję „Start” — nazwę zmienisz w Wygląd → Edytor → Nawigacja),
   - tworzy kategorie portfolio i kategorie bloga.
3. **Ustawienia strony** (w menu kokpitu) — uzupełnij:
   - *Firma i kontakt*: nazwa, imię i nazwisko, **e-mail do zapytań**, telefon, miasto, obszar działania,
     tekst przycisku „Zapytaj o termin” i **przyklejony przycisk na telefonie** (po przewinięciu pierwszego ekranu
     u dołu ekranu pojawia się przycisk do formularza; chowa się przy formularzu, w stopce i na stronie Kontakt — można go wyłączyć),
   - *Social media*: Instagram, Facebook (pojawią się w stopce, na stronie kontaktu i w danych Schema.org),
   - *SEO i analityka*: kod Google Search Console, identyfikator GA4, domyślny obraz udostępniania.
4. **Wygląd → Edytor → Style** — logo (blok „Logo witryny” w nagłówku), kolory i fonty.
5. Zainstaluj wtyczkę do wysyłki poczty (patrz [sekcja 4](#4-wtyczki--co-jest-potrzebne-a-co-opcjonalne)) i wyślij testowe zapytanie z formularza.
6. Opcjonalnie: **Ustawienia strony → Treści demonstracyjne → Importuj**, żeby zobaczyć stronę z przykładową treścią (usuniesz ją jednym kliknięciem).

### Masz już stronę z treściami?

Przy aktywacji motyw **niczego nie nadpisuje** — jeśli istniała strona główna, „Kontakt” czy menu,
zostają bez zmian i tylko zmienia się ich wygląd. Aby przejść na pełny układ Atelier:

**Ustawienia strony → Układ strony** — dla każdej roli (Strona główna, Portfolio, Oferta, O mnie,
Kontakt, Blog, Polityka prywatności) wybierasz: *zostaw bez zmian*, *wstaw układ Atelier do tej strony*
(dotychczasowa treść trafia do kopii zapasowej i do „Wersji” strony; kreator typu Elementor zostaje
wyłączony tylko dla tej strony) albo *utwórz nową stronę*. Opcjonalnie: ustawienie strony głównej
i utworzenie menu Atelier (stare menu zostaje w Wygląd → Edytor → Nawigacja).
Przycisk **Przywróć poprzedni stan** cofa wszystkie te zmiany. Wtyczki nie są modyfikowane.

**Aktualizacja motywu** do nowszej wersji: Wygląd → Motywy → Dodaj nowy → Wyślij motyw na serwer →
wybierz nowy `atelier.zip` → **Zastąp bieżący wgranym**. Treści i ustawienia zostają.

**Aktualizacje jednym kliknięciem (od wersji 1.9.4):** po zainstalowaniu bezpłatnej wtyczki **Git Updater**
(plik z git-updater.com → Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer) nowe wersje motywu pojawiają się
w kokpicie jak zwykłe aktualizacje — wystarczy kliknąć **Aktualizuj** (wcześniej zrób kopię zapasową).

> Jeśli WordPress jest zainstalowany w podkatalogu (np. `domena.pl/strona/`), sprawdź linki przycisków
> w nagłówku i stopce (Wygląd → Edytor → Wzorce → Nagłówek/Stopka) — domyślnie wskazują `/kontakt/`.

---

## 2. Jak dodać nową historię ślubną — krok po kroku

1. W kokpicie kliknij **Historie ślubne → Dodaj nową historię**.
2. **Tytuł** — imiona pary, np. `Anna i Bartosz`. Adres strony utworzy się sam: `/historie-slubne/anna-i-bartosz/`.
3. **Opis** — kilka zdań o ich historii (pole tekstowe pod tytułem).
4. **Krótki opis (zajawka)** — 1–2 zdania widoczne na kartach i w Google.
5. Panel **Szczegóły realizacji** (z prawej): data ślubu, miejsce uroczystości, miejscowość. Opcjonalnie: imiona w zapisie „Anna & Bartosz”, zaznaczenie **Wyróżnij na stronie głównej**.
6. Panel **Galeria zdjęć**:
   - kliknij **Wgraj z komputera** (lub przeciągnij pliki na pole galerii) i zaznacz od razu 50–150 zdjęć — wgrywają się kolejno, z paskiem postępu; albo **Dodaj z biblioteki**, jeśli zdjęcia już są w mediach,
   - **kolejność**: przeciągnij miniatury myszą lub wybierz *Sortuj zdjęcia → wg nazwy pliku / wg daty wykonania (EXIF)*,
   - **okładka**: najedź na miniaturę → ikona obrazka „Ustaw jako okładkę” (bez tego okładką zostanie pierwsze zdjęcie),
   - **rozdziały**: *Dodaj tekst / rozdział* (np. „Przygotowania”, „Ceremonia”) i przeciągnij blok w odpowiednie miejsce,
   - **układy (opcjonalnie)**: zostaw „Automatycznie” — motyw sam łączy pionowe zdjęcia w pary, poziome pokazuje szeroko, co kilka kadrów wstawia pełny ekran i mozaikę. Możesz to nadpisać dla wybranych zdjęć (pełny ekran, szerokie, pojedyncze, para, mozaika). Kliknij miniatury, aby zaznaczyć kilka (Shift = zakres), i zmień układ wszystkim naraz,
   - **★** — oznacza zdjęcie jako wyróżnione (sekcja „Kadry, do których wracam” na stronie głównej).
7. Kliknij **Opublikuj**.

To wszystko — strona historii (zdjęcie otwierające, imiona, data, miejsce, opis, galeria, lightbox,
wezwanie do kontaktu, nawigacja do poprzedniej/następnej historii, powiązane historie) generuje się
automatycznie. Historia trafia sama do kategorii **Historie ślubne** w portfolio, a jej zdjęcia
dostają tekst alternatywny (ALT) na podstawie tytułu, jeśli go nie miały.

**Inne realizacje** (sesje narzeczeńskie, rodzinne, portretowe…) dodaje się identycznie w dziale
**Portfolio → Dodaj nową realizację**; kategorię wybierasz w panelu „Kategorie portfolio”.

**Galeria prywatna dla klienta:** w panelu *Opublikuj → Widoczność → Zabezpieczone hasłem* ustaw hasło
i zaznacz „Galeria prywatna” w szczegółach realizacji. Taka galeria nie pojawi się w portfolio, na
stronie głównej, w sitemapie ani w Google (`noindex`); klient zobaczy ją po podaniu hasła.

---

## 3. Działy kokpitu — co gdzie edytować

| Dział kokpitu | Co zawiera |
|---|---|
| **Ustawienia strony** | Układ strony (zastosowanie układu Atelier na istniejącej witrynie, z cofaniem), dane kontaktowe, social media, formularz (rodzaje sesji, zgody, komunikaty, antyspam), SEO/GA4, format zdjęć (WebP/AVIF), tekst banera cookies, import/usunięcie demo, skróty do edytora i instrukcja |
| **Historie ślubne** | Reportaże ślubne z galeriami |
| **Portfolio** | Pozostałe sesje i realizacje + **Kategorie portfolio** (dodawanie, zmiana nazw, opisy kategorii = opisy w Google) |
| **Oferta** | Usługi: zdjęcie, opis, cena lub „Oferta indywidualna”, lista „co zawiera”, tekst przycisku, rodzaj sesji wybierany automatycznie w formularzu. Kolejność = pole „Kolejność” |
| **Opinie** | Imię, treść, zdjęcie (opcjonalnie), źródło (Google/Facebook/…), link, powiązana historia, „Pokaż na stronie głównej” |
| **FAQ** | Pytanie = tytuł, odpowiedź = treść, „Pokaż na stronie głównej”, kolejność |
| **Zapytania** | Archiwum wiadomości z formularza (kopia e-maili), automatycznie czyszczone po N dniach |
| **Wpisy** (Blog) | Wpisy z kategoriami, zdjęciami wyróżniającymi, przyjaznymi adresami |
| **Strony** | Start, Oferta, O mnie, Kontakt… — edycja w edytorze blokowym (teksty, zdjęcia, kolejność sekcji) |
| **Wygląd → Edytor** | Nagłówek, stopka, menu, szablony (np. wygląd strony historii), **Style: kolory i typografia** |

**Ekran powitalny (slider na stronie głównej):** Strony → Start → kliknij pierwszy blok → panel z prawej:
*Zdjęcia* (1–6, kolejność ustawisz w oknie wyboru), *Treść* (nagłówek, podtytuł, przyciski),
*Animacja pokazu* (przejście: przenikanie / przesunięcie w bok / przenikanie z przybliżeniem / kurtyna /
rozmycie → ostrość / bez animacji; szybkość; ruch zdjęcia Ken Burns: oddalanie / przybliżanie / przesuwanie / brak;
autoodtwarzanie, czas wyświetlania, pauza po najechaniu; pojawianie się tekstu),
*Wygląd* (wysokość, położenie tekstu, rodzaj i siła przyciemnienia, wskaźnik: kreski / numery / ukryty,
strzałki, napis „Przewiń”). Animacje widać na opublikowanej stronie (w edytorze podgląd jest statyczny);
osoby z włączonym ograniczeniem ruchu w systemie zobaczą wersję bez animacji.

**Animacje przy przewijaniu** (Ustawienia strony → Animacje): styl pojawiania się treści i zdjęć
(wysunięcie od dołu, **kurtyna** — zdjęcia odsłaniają się od dołu, powiększenie, z rozmycia, z boków na przemian, brak),
siła efektu (subtelna/wyraźna/mocna), **nagłówki słowo po słowie**, **paralaksa** zdjęć w tle oraz **płynne
przewijanie z bezwładnością** (biblioteka Lenis, MIT, ~14 kB — ładowana tylko gdy włączona; działa na komputerach,
na telefonach przewijanie zostaje systemowe). Przy systemowym „ograniczeniu ruchu” wszystkie animacje są wyłączone.

**Sekcje i ich widoczność:** strona główna składa się z wzorców bloków. Każdą sekcję można przesunąć,
usunąć, zduplikować lub dodać ponownie (przycisk **+** → Wzorce → *Atelier — sekcje*).
Bloki motywu (kategoria **Atelier — fotografia**) mają ustawienia w panelu bocznym:
*Ekran powitalny, Historie/realizacje, Portfolio z filtrami, Oferta, Opinie, FAQ, Formularz,
Wyróżnione kadry, Przyciski kontaktu, Instagram*.

---

## Powiadomienia na telefon o nowych zapytaniach

**Ustawienia strony → Powiadomienia.** Oprócz e-maila strona może wysłać powiadomienie push:

- **ntfy** (zalecane, bezpłatne, bez konta): zainstaluj aplikację *ntfy* (Google Play / App Store),
  stuknij „+”, wpisz nazwę kanału podpowiedzianą w ustawieniach (długa, losowa — działa jak hasło),
  zapisz ustawienia i kliknij *Wyślij powiadomienie testowe*. Stuknięcie powiadomienia otwiera zapytanie w kokpicie.
- **Telegram**: bot z @BotFather (token) + Twój Chat ID (@userinfobot).

Domyślnie powiadomienie zawiera tylko rodzaj sesji i termin — dane klienta zostają na Twoim serwerze.
Opcja „Pokazuj imię, e-mail i treść” dodaje szczegóły i przycisk „Odpowiedz” (wtedy dopisz usługę do polityki prywatności).

## Partnerzy i odznaki (np. Wesele z Klasą)

**Ustawienia strony → Partnerzy i odznaki.** Wklej kod odznaki z panelu portalu (link z obrazkiem) i zapisz.
Odznaka pojawi się mała w prawym dolnym rogu stopki i pod opiniami klientów (oba miejsca można wyłączyć),
a blokiem **„Odznaki i rekomendacje”** wstawisz ją w dowolne miejsce strony. Skrypty z tego pola są usuwane;
kody partnerów ze skryptami (np. śledzące) wklejasz w osobne pole — uruchamiają się dopiero po zgodzie na cookies.

## 4. Wtyczki — co jest potrzebne, a co opcjonalne

Motyw **nie wymaga żadnej wtyczki** — typy treści, galerie, formularz, SEO, zgody i schema są wbudowane.
Nie używa płatnych rozwiązań ani ACF (galeria to własny, lekki menedżer).

| Wtyczka | Status | Po co |
|---|---|---|
| **WP Mail SMTP** (bezpłatna) | **Zalecana** | Niezawodne dostarczanie e-maili z formularza (wysyłka przez SMTP skrzynki/serwera zamiast funkcji `mail()` hostingu, która często trafia do spamu). Każde zapytanie jest też zapisywane w kokpicie → *Zapytania*. |
| **Wtyczka cache:** LiteSpeed Cache (na serwerach LiteSpeed), WP Super Cache lub W3 Total Cache (bezpłatne) | Zalecana | Cache stron. Motyw jest z nim zgodny: formularz, zgody cookies i filtry działają po stronie przeglądarki (brak nonce w HTML, brak sesji PHP). |
| **UpdraftPlus** (bezpłatna) | Zalecana | Kopie zapasowe bazy i zdjęć. |
| Yoast SEO / Rank Math (wersje bezpłatne) | Opcjonalna | Tylko jeśli wolisz rozbudowane narzędzia SEO. Po aktywacji moduł SEO motywu wyłącza się automatycznie (bez dublowania meta i schema). |
| Smash Balloon Social Photo Feed (bezpłatna) | Opcjonalna | Aktualne posty z Instagrama: wklej jej kod skrótu w *Ustawienia strony → Social media*. Kanał ładuje się dopiero po zgodzie na cookies. Bez wtyczki motyw pokazuje elegancki odnośnik do profilu. |
| Wordfence lub Solid Security (bezpłatne) | Opcjonalna | Zapora i ochrona logowania. |

Płatne wtyczki nie są potrzebne. Dla bardziej zaawansowanych galerii klienckich (wybór zdjęć przez
klienta, sprzedaż odbitek) można rozważyć zewnętrzne usługi, ale nie są one wymagane przez motyw.

---

## 5. Galerie: układy, wydajność, zdjęcia

- **Jeden uniwersalny szablon galerii z 8 stylami** — domyślny ustawiasz w *Ustawienia strony → Galerie*,
  a w każdej historii możesz go zmienić w panelu **„Wygląd galerii”** (z prawej strony ekranu edycji):
  - **Edytorski** — automatyczna kompozycja magazynowa (pary, pełny ekran, mozaiki; układ pojedynczych zdjęć do nadpisania),
  - **Masonry** — kolumny, pełne kadry,
  - **Rzędy** — równe wiersze jak w albumie, pełne kadry bez przycinania,
  - **Siatka** — równe kafelki (proporcje 4:5, 1:1, 3:2 lub oryginalne),
  - **Kolaż** — mozaika dużych i małych kafelków,
  - **Kolumna** — duże zdjęcia jedno pod drugim,
  - **Taśma filmowa** — przewijana w poziomie (strzałki, gesty, klawiatura),
  - **Pokaz slajdów** — jedno duże zdjęcie z paskiem miniatur.
- Dodatkowe opcje (globalnie lub per historia): liczba kolumn 2/3/4, odstępy (brak/małe/średnie/duże),
  efekt po najechaniu (powiększenie, czarno-białe → kolor, wyróżnienie, brak), podpisy, lightbox wł./wył.
- **Lightbox**: ciemne lub jasne tło, pasek miniatur, przycisk pokazu slajdów (autoodtwarzanie co 4 s).
- Proporcje zdjęć są zachowywane (poza świadomie kadrowanymi kafelkami mozaiki i siatki).
- **Lightbox**: pełny ekran, strzałki ←/→, Esc, Home/End, gesty na telefonie (przesunięcie w bok, w dół = zamknij),
  licznik, podpisy, wstępne wczytywanie sąsiednich zdjęć, pułapka fokusu dla czytników ekranu.
- **Nie trzeba zmniejszać plików przed wgraniem.** WordPress tworzy rozmiary 640/1024/1600/2200 px
  (+ kadr 900×1200 do kart), a pliki powyżej 2560 px skaluje (oryginał zostaje w bibliotece).
- **WebP / AVIF**: miniatury są automatycznie zapisywane jako WebP (lub AVIF, jeśli serwer obsługuje —
  *Ustawienia strony → Zdjęcia*). Jakość kompresji: domyślnie 90 (zmiana działa dla nowych plików; dla wgranych użyj „Odśwież miniatury”).
- `srcset`/`sizes` dobrane do każdego układu, `width`/`height` przy każdym obrazie (brak przesunięć układu — CLS),
  `loading="lazy"` poniżej pierwszego ekranu, `fetchpriority="high"` dla zdjęcia otwierającego (LCP).
- Historie ze 150+ zdjęciami: metadane zdjęć wczytywane jednym zapytaniem, obrazy leniwie,
  lightbox pobiera wyłącznie oglądane zdjęcie i dwa sąsiednie.

**Miniatury słabszej jakości niż powiększenie?** Ustawienia strony → *Zdjęcia i wydajność*:
podnieś *Jakość kompresji* (domyślnie 90), ustaw *Ostrość miniatur* na „Wysoka” lub „Maksymalna”,
zapisz i kliknij **Odśwież miniatury** (zmiany jakości dotyczą tylko nowych plików, dopóki nie odświeżysz
już wgranych). Panel pokazuje też silnik obróbki zdjęć na serwerze — przy GD eksportuj zdjęcia w sRGB.
Jeśli używasz wtyczki optymalizującej zdjęcia (Smush, Imagify, ShortPixel, EWWW, LiteSpeed Image
Optimization), ustaw w niej kompresję „bezstratną/glossy” zamiast „lossy/ultra” — inaczej dodatkowo
ściska miniatury.

**Ochrona zdjęć** (Ustawienia strony → Zdjęcia i wydajność, domyślnie włączona): blokuje prawy przycisk myszy
na zdjęciach, przeciąganie zdjęć i menu „Zapisz obraz” po przytrzymaniu palcem na telefonie; pokazuje krótki
komunikat (do edycji). Prawy przycisk na tekście działa normalnie. Uwaga: żadna strona nie zablokuje zrzutu ekranu.

**Wydajność ogólnie:** fonty hostowane lokalnie (bez Google Fonts — także zgodnie z RODO), WOFF2,
`font-display: swap`, preload fontu nagłówków; jeden plik CSS (~17 kB po kompresji gzip) i główny skrypt ~28 kB (~8 kB gzip, `defer`); biblioteka płynnego przewijania (Lenis, ~14 kB) tylko gdy włączona; lightbox ładowany
tylko na stronach z galerią; brak jQuery na froncie; wyłączone emoji WordPressa.

---

## 6. SEO

- Przyjazne adresy: `/historie-slubne/anna-i-bartosz/`, `/portfolio/kategoria/sesje-narzeczenskie/`, `/oferta/reportaz-slubny/`.
- Panel **SEO — wygląd w Google** przy stronach, wpisach, historiach, realizacjach i usługach:
  meta title, meta description (z licznikiem znaków), `noindex`. Puste pola = rozsądne wartości automatyczne
  (np. „Anna i Bartosz — reportaż ślubny, Pałac X | Nazwa”).
- Hierarchia nagłówków: jeden H1 na stronę, sekcje H2, karty H3.
- Sitemap XML: wbudowana `/wp-sitemap.xml` (bez galerii prywatnych, stron `noindex` i profili autorów).
- Canonical, Open Graph (Facebook/Messenger/WhatsApp), Twitter Card.
- Schema.org (JSON-LD): `LocalBusiness`/`ProfessionalService` (adres, obszar działania, social media),
  `WebSite`, `WebPage`, `BreadcrumbList`, `ImageGallery` dla historii, `BlogPosting`, `Service`, `FAQPage`.
  Motyw celowo **nie** generuje zbiorczej oceny gwiazdkowej z opinii własnych (wytyczne Google zabraniają „self-serving reviews”).
- Google Search Console (kod weryfikacyjny) i GA4 — w Ustawieniach strony.
- Linkowanie wewnętrzne: historie ↔ powiązane historie, usługi → portfolio, wpisy → historie, wszystko → kontakt.
- Teksty demonstracyjne są naturalne i nie są „napchane” słowami kluczowymi — frazy typu „fotograf ślubny Koszalin”
  warto wplatać we własne teksty (strona Start, O mnie, Oferta, opisy historii z nazwami miejsc).

---

## 7. Prywatność, zgody, bezpieczeństwo

- **Baner cookies** pojawia się tylko wtedy, gdy strona używa cookies opcjonalnych (GA4 lub kanał Instagram).
  Na komputerze jest niewielkim okienkiem w prawym dolnym rogu, na telefonie — niskim paskiem u dołu ekranu.
  Przyciski „Tylko niezbędne” i „Akceptuję wszystkie” są równorzędne, jest też „Dostosuj”.
  GA4 ładuje się wyłącznie po zgodzie (Consent Mode v2). Zmiana decyzji: link „Ustawienia cookies” w stopce.
- **Polityka prywatności**: utworzona strona-szablon z polami [do uzupełnienia] — wymaga dostosowania (najlepiej z prawnikiem).
- **Formularz**: obowiązkowa zgoda z linkiem do polityki, walidacja po stronie przeglądarki i serwera,
  sanitizacja wszystkich pól, honeypot, token JS z minimalnym czasem wypełnienia, limit 5 wysyłek/h z jednego IP
  (przechowywany jest tylko skrót, nie adres IP), limit linków, opcjonalnie Cloudflare Turnstile.
  Zapytania w kokpicie usuwane automatycznie po 365 dniach (ustawienie). Obsługa narzędzi WordPressa
  *Eksport/Usuwanie danych osobowych*.
- Bezpieczeństwo kodu: weryfikacja nonce i uprawnień w każdym zapisie, escapowanie wyjścia, `wp_kses` dla tekstów
  w galerii, brak wykonywania kodu z ustawień, strony załączników wyłączone.
- Dostępność (WCAG 2.2 AA w praktycznym zakresie): semantyczne znaczniki, link „przejdź do treści”, widoczny fokus,
  obsługa klawiatury (menu, filtry, karuzela, lightbox, menedżer galerii: Alt+←/→), przycisk pauzy pokazu slajdów,
  `prefers-reduced-motion` (wyłącza animacje i autoodtwarzanie), kontrast tekstu na ciemnym tle ≥ 4.5:1.

---

## 8. Struktura plików motywu

```
atelier/
├── style.css, theme.json          — nagłówek motywu; paleta, fonty, odstępy (edytowalne w Wygląd → Edytor → Style)
├── functions.php                  — ładuje moduły z /inc
├── inc/
│   ├── post-types.php             — Historie ślubne, Portfolio, Oferta, Opinie, FAQ, Zapytania, Kategorie portfolio
│   ├── meta-fields.php            — pola: data, miejsce, cena, źródło opinii… (bez ACF)
│   ├── gallery-options.php        — 8 stylów galerii i opcje wyglądu (globalne + dla każdej historii)
│   ├── gallery-admin.php          — menedżer galerii (masowe wgrywanie, sortowanie, układy, ★, okładka)
│   ├── gallery-render.php         — algorytm układu edytorskiego i pozostałych stylów, obrazy responsywne
│   ├── image-tools.php            — ostrość miniatur, diagnostyka serwera, „Odśwież miniatury”
│   ├── blocks.php, block-render.php — bloki dynamiczne Gutenberga
│   ├── contact-form.php           — formularz, antyspam, e-mail, archiwum, RODO
│   ├── seo.php, consent.php       — SEO/Schema/sitemap; zgody cookies i GA4
│   ├── motion.php                 — animacje przy przewijaniu, kurtyna, okno, paralaksa, płynne przewijanie
│   ├── notifications.php          — powiadomienia na telefon (ntfy / Telegram)
│   ├── partners.php               — odznaki partnerów (np. Wesele z Klasą) i kody partnerskie
│   ├── layout-setup.php           — „Układ strony”: wdrożenie układu na stronie z istniejącymi treściami (z cofaniem)
│   ├── settings.php               — Ustawienia strony + instrukcja w kokpicie
│   ├── activation.php, demo-import.php, patterns.php, setup.php, helpers.php
├── templates/                     — szablony: strona główna (strona), historia, archiwum historii, kategoria portfolio, usługa, blog, 404…
├── parts/                         — nagłówek, stopka, wezwanie do kontaktu pod historią
├── patterns/                      — wzorce sekcji i całych stron
├── assets/css, assets/js          — front (main.css, main.js, lightbox.js)
├── assets/admin, assets/editor    — kokpit (menedżer galerii) i edytor bloków
├── assets/fonts                   — Cormorant Garamond + Inter (WOFF2, licencja OFL)
├── assets/vendor                  — Lenis 1.1.20 (płynne przewijanie, licencja MIT)
└── assets/demo                    — abstrakcyjne obrazy demonstracyjne z napisem „DEMO”
```

Bez kroku kompilacji (brak `npm build`) — motyw można edytować i aktualizować bezpośrednio.

---

## 9. Treści demonstracyjne

*Ustawienia strony → Treści demonstracyjne*. Import dodaje: 4 historie ślubne `[DEMO]`, 5 realizacji `[DEMO]`,
6 usług (cena „od X XXX zł (cena przykładowa)”), 3 opinie wyraźnie opisane jako „opinia demonstracyjna”,
6 pytań FAQ, 5 szkiców wpisów blogowych na podane tematy i 16 abstrakcyjnych zdjęć z napisem „DEMO”.
**Nie są to prawdziwe realizacje ani opinie klientów.** Przycisk „Usuń treści demonstracyjne”
kasuje je wszystkie wraz z plikami (Twoje własne treści pozostają nietknięte).

Zdjęcia w sekcjach strony głównej i „O mnie” (obraz przy powitaniu, cytat, wezwanie do kontaktu, portret)
to również obrazy demonstracyjne z motywu — kliknij blok w edytorze i wybierz **Zastąp**.

---

## 10. Lista kontrolna przed publikacją

- [ ] Usunięte treści demonstracyjne, zastąpione zdjęcia w sekcjach strony głównej i „O mnie”
- [ ] Własne teksty: Start, O mnie, Oferta (ceny), FAQ
- [ ] Prawdziwe opinie (za zgodą klientów) ze źródłem
- [ ] Uzupełniona polityka prywatności (dane administratora, użyte narzędzia)
- [ ] Ustawienia strony: e-mail do zapytań, telefon, social media, miasto/obszar działania
- [ ] WP Mail SMTP + testowe zapytanie (sprawdź skrzynkę i *Kokpit → Zapytania*)
- [ ] Logo / nazwa w nagłówku, favicon (Wygląd → Edytor → Style / Ustawienia → Ogólne → Ikona witryny)
- [ ] Google Search Console: weryfikacja + zgłoszenie `/wp-sitemap.xml`
- [ ] GA4 (jeśli używasz) — sprawdź baner zgód
- [ ] Ustawienia → Czytanie: „Proś wyszukiwarki o nieindeksowanie” **odznaczone**
- [ ] Wtyczka cache i kopii zapasowych


## Efekty przy przewijaniu (od wersji 1.10)
Na stronie głównej, pod zdjęciem z cytatem, pojawia się sekcja **„Dzień ślubu w rozdziałach”** (zdjęcia z Twoich wyróżnionych kadrów ★ odsłaniane jedno po drugim). Cytat rozjaśnia się słowo po słowie, a zdjęcie otwierające historię „wywołuje się” jak odbitka. Wszystko włączysz lub wyłączysz w **Ustawienia strony → Animacje**. Osoby z włączonym ograniczeniem ruchu w systemie widzą wszystko od razu, bez animacji.
