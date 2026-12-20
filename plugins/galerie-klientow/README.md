# Galerie Klientów — instrukcja

Prywatne galerie zdjęć dla klientów: hasło, wybór zdjęć serduszkiem, pobieranie pojedynczych zdjęć i paczek ZIP.
**Zdjęcia zostają na Google Drive.** Wtyczka pobiera z Drive tylko listę i miniatury, a na serwerze strony nic nie zapisuje.

## 1. Instalacja (raz)
1. Kokpit → **Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer** → wybierz `galerie-klientow.zip` → **Zainstaluj** → **Włącz**.
2. Kokpit → **Ustawienia → Bezpośrednie odnośniki** → **Zapisz zmiany**. To odświeża adresy `/galeria/…` (wtyczka robi to też sama).

Aktualizacja wtyczki: wgraj nowy ZIP tak samo i wybierz **„Zastąp bieżący wgranym”**.

## 2. Konto usługi Google (raz, ok. 10 minut)
1. Wejdź na https://console.cloud.google.com/ i zaloguj się dowolnym kontem Google.
2. U góry: wybór projektu → **Nowy projekt** → nazwa np. „Galerie klientów” → **Utwórz**. Wybierz ten projekt.
3. Menu → **Interfejsy API i usługi → Biblioteka** → „Google Drive API” → **Włącz**.
4. Menu → **Administracja (IAM) → Konta usługi** → **Utwórz konto usługi** → nazwa np. „galerie” → **Utwórz i kontynuuj** → role pomiń → **Gotowe**.
5. Kliknij konto → **Klucze → Dodaj klucz → Utwórz nowy klucz → JSON → Utwórz**. Pobierze się plik `.json`.
6. Kokpit → **Galerie klientów → Ustawienia** → wklej całą zawartość pliku `.json` → **Zapisz** → **Testuj połączenie**.
   Zobaczysz adres konta usługi, np. `galerie@twoj-projekt.iam.gserviceaccount.com`. **Ten adres będzie Ci potrzebny.**

Plik `.json` trzymaj tylko u siebie i nikomu go nie wysyłaj. Konto usługi ma dostęp tylko do odczytu
i widzi wyłącznie foldery, które mu udostępnisz.

## 3. Udostępnienie folderu
Na Google Drive kliknij folder prawym przyciskiem → **Udostępnij** → wpisz adres konta usługi →
rola **Przeglądający** → odznacz „Powiadom osoby” → **Udostępnij**.

Wystarczy **raz** udostępnić folder nadrzędny (np. „Klienci”): wszystkie foldery w środku dziedziczą dostęp.

## 4. Nowa galeria dla klienta
1. Na Drive: folder sesji, np. `Klienci/Kowalscy-ślub`. Podfoldery (`Ceremonia`, `Wesele`) będą zakładkami galerii.
2. Kokpit → **Galerie klientów → Dodaj galerię**:
   nazwa (np. „Anna i Tomasz”), **link do folderu**, hasło (albo **Generuj**), data sesji, opcjonalnie data wygaśnięcia,
   nazwa pliku na okładkę, opcje (wybór zdjęć, pobieranie, ZIP), limit wyboru.
3. **Opublikuj.** Pod linkiem do folderu pojawi się liczba zdjęć albo czytelny błąd (np. „Folder nie jest udostępniony dla …”).
4. **Kopiuj link + hasło** → wklej klientowi w wiadomości. Adres ma postać `twojastrona.pl/galeria/nazwa/`.
   Adres (slug) zmienisz pod tytułem galerii (Bezpośredni odnośnik → Edytuj).

Nowe zdjęcia dorzucone do folderu pojawiają się same w ciągu 10 minut, a od razu po kliknięciu **Odśwież listę zdjęć**.

## 5. Wybór klienta
Klient zaznacza zdjęcia serduszkiem i klika **Wyślij wybór do fotografa**. Dostajesz e-mail z listą plików
i gotowym ciągiem nazw do Lightrooma: **Biblioteka → Filtr biblioteki → Tekst → Nazwa pliku → Zawiera** → wklej.
(Działa najlepiej dla nazw bez spacji, np. `DSC_0123.jpg`.)

W galerii w kokpicie widzisz listę wybranych plików z przyciskami **Kopiuj**, wiadomość od klienta i datę.
**Odblokuj wybór** pozwala klientowi coś zmienić, a **Wyczyść wybór** usuwa wszystko.

## Dobrze wiedzieć
- Zalogowany administrator widzi każdą galerię bez hasła (podgląd).
- Zmiana hasła wylogowuje wszystkich, którzy znali poprzednie. Dostęp po haśle trwa 30 dni na danym urządzeniu.
- Po dacie wygaśnięcia klient widzi komunikat „Galeria wygasła”, a pobieranie przestaje działać.
- Galerie nie trafiają do wyszukiwarki strony, sitemapy ani do Google (noindex) i nigdy nie są zapisywane w cache strony.
- Zdjęcie okładki jest widoczne na ekranie hasła. Pozostałe zdjęcia widzi tylko osoba, która zna hasło.
- Paczki ZIP powstają w locie, bez kompresji (zdjęcia JPG i tak są skompresowane). Działają też powyżej 4 GB.
