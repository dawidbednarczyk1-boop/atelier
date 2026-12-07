# Opis projektu

## Co to jest
**Atelier** — dedykowany blokowy motyw WordPress dla fotografa ślubnego z Koszalina
(fotografia ślubna, sesje narzeczeńskie, plenerowe, rodzinne, portretowe). Działa na
**https://dawidbednarczyk.pl** (motyw w folderze `atelier`, wersja 1.9.3 — potwierdzone 2026-12-07
w kodzie strony: `themes/atelier/assets/css/main.css?ver=1.9.3`).

Cel strony: ekskluzywne portfolio + magazyn ślubny + skuteczne pozyskiwanie zapytań
(główna akcja: **„Zapytaj o termin”** → formularz kontaktowy).

## Odbiorcy
- **Pary planujące ślub** (głównie Koszalin, województwo zachodniopomorskie, Pomorze; także cała Polska).
- **Właściciel strony** (fotograf) — edytuje wszystko w kokpicie WordPressa bez znajomości kodu.

## Główne założenia (z pierwotnego briefu)
- Wszystkie treści edytowalne z kokpitu (teksty, zdjęcia, menu, stopka, kolory, typografia, usługi, ceny,
  opinie, FAQ, formularz, SEO, widoczność sekcji).
- Historie ślubne jako osobne podstrony `/historie-slubne/<slug>/`, dodawane w kilku krokach
  (tytuł, opis, masowe wgranie 50–150 zdjęć, kolejność, publikacja) — strona generuje się sama.
- Styl „modern luxury / editorial”: ciemne tło (#121212), złamana biel, akcent szampański (#c9b18a),
  Cormorant Garamond (nagłówki) + Inter (tekst).
- Szybkość (Core Web Vitals), SEO lokalne („fotograf ślubny Koszalin”), RODO (zgody cookies, polityka),
  dostępność (WCAG 2.2 AA w praktycznym zakresie), bezpieczeństwo formularzy.
- Bez płatnych wtyczek i bez ACF; treści demonstracyjne wyraźnie oznaczone.

## Strony i sekcje
| Adres | Źródło |
|---|---|
| `/` (strona „Start”) | strona z wzorca `patterns/page-home.php`, szablon `page-wide` |
| `/portfolio/` | strona z wzorca `page-portfolio` (blok portfolio z filtrami) |
| `/historie-slubne/` | archiwum typu `historia` (`templates/archive-historia.html`) |
| `/historie-slubne/<slug>/` | `templates/single-historia.html` |
| `/portfolio/<slug>/` | realizacje typu `sesja` (`templates/single-sesja.html`) |
| `/portfolio/kategoria/<slug>/` | taksonomia `kategoria_portfolio` |
| `/oferta/`, `/oferta/<slug>/` | strona z wzorca `page-offer`; usługi typu `usluga` (`single-usluga.html`) |
| `/o-mnie/`, `/kontakt/`, `/polityka-prywatnosci/` | strony z wzorców |
| `/blog/` + wpisy | strona wpisów (`templates/home.html`, `single.html`) |

Strona główna (wzorzec): ekran powitalny (pokaz zdjęć) → przedstawienie → wybrane historie → zdjęcie z cytatem
→ oferta → podejście → wyróżnione kadry → opinie → najnowsze realizacje → FAQ → zaproszenie do kontaktu.
Na żywej stronie kolejność i treść sekcji mogą się różnić — są zapisane w bazie, nie w kodzie.

## Kokpit (działy)
Ustawienia strony · Historie ślubne · Portfolio (+ Kategorie portfolio) · Oferta · Opinie · FAQ · Zapytania
· Wpisy (Blog) · Strony · Wygląd → Edytor (nagłówek, stopka, menu, style).

## Dokumentacja dla właściciela
`README.md` (instalacja, dodawanie historii krok po kroku, wtyczki, SEO, prywatność, lista kontrolna)
oraz `docs/instrukcja-kokpit.html` (skrót w kokpicie).
