# SelectMyPhotos

**Prosta galeria, w której klient sam wybiera zdjęcia.**

Wgrywasz zdjęcia na swój serwer i wysyłasz klientowi link z hasłem. Klient zaznacza zdjęcia, a Ty dostajesz listę nazw plików. To wersja podstawowa, darmowa.

### [⬇ Pobierz najnowszą wersję](../../releases/latest)

Na stronie, która się otworzy, kliknij **Source code (zip)**.

**Spis treści:** [Co potrafi](#co-potrafi) · [Wymagania](#wymagania) · [Instalacja](#instalacja-krok-po-kroku) · [Pierwsza galeria](#pierwsza-galeria) · [Problemy](#coś-nie-działa) · [Kopia zapasowa](#kopia-zapasowa) · [Aktualizacja](#aktualizacja)

---

## Co potrafi

- Dowolna liczba galerii, w każdej jeden klient z własnym hasłem i limitem zdjęć.
- Wgrywanie wielu zdjęć naraz (JPG).
- Klient wybiera zdjęcia kliknięciem i wysyła wybór. Wybór zapisuje się od razu, więc można go dokończyć później.
- W panelu widzisz nazwy wybranych plików.
- Zdjęcia zobaczy tylko osoba zalogowana.

Skrypt nie ma powiększania zdjęć, znaku wodnego, komentarzy do zdjęć ani pobierania zdjęć przez klienta. Nie wysyła e-maili i nie obsługuje plików RAW.

## Wymagania

Potrzebujesz **hostingu z PHP** i adresu strony (domeny). Wystarczy zwykły hosting współdzielony, taki jak pod WordPressa.

**Nie musisz zakładać bazy danych.** Skrypt sam tworzy ją w pliku.

| Co | Ile |
|---|---|
| PHP | 8.1 lub nowsze |
| Serwer WWW | Apache 2.4 z `mod_rewrite` albo LiteSpeed, z obsługą plików `.htaccess` |
| Rozszerzenia PHP | `gd` (z obsługą JPG), `exif`, `pdo_sqlite`, `openssl`, `mbstring` |
| Limit wielkości pliku | większy niż Twoje największe zdjęcie, np. 64 MB |
| Pamięć PHP | zalecane 512 MB |
| Miejsce na dysku | tyle, ile ważą zdjęcia, plus zapas na miniatury |
| Certyfikat SSL (adres z `https://`) | zdecydowanie zalecany, zwykle darmowy w panelu hostingu |

Nie wiesz, czy Twój hosting to spełnia? Wyślij do jego pomocy technicznej taką wiadomość:

> Dzień dobry, chcę zainstalować skrypt PHP. Czy na moim koncie są dostępne: PHP 8.1 lub nowsze, rozszerzenia gd, exif, pdo_sqlite, openssl i mbstring oraz obsługa plików .htaccess z mod_rewrite? Czy mogę ustawić upload_max_filesize i post_max_size na 64 MB, a memory_limit na 512 MB? Jeśli coś trzeba włączyć, proszę o pomoc.

## Instalacja krok po kroku

Nie musisz znać się na programowaniu. Przyda Ci się tylko login do panelu hostingu. Nazwy przycisków mogą się trochę różnić w zależności od firmy.

### Krok 1. Pobierz skrypt

Wejdź na stronę [najnowszej wersji](../../releases/latest) i kliknij **Source code (zip)**. Na razie nie rozpakowuj pliku.

### Krok 2. Ustaw PHP

W panelu hostingu znajdź ustawienia PHP („Wersja PHP”, „Konfiguracja PHP” lub podobnie) i ustaw:

- wersję PHP: 8.1 lub nowszą,
- `upload_max_filesize`: 64M,
- `post_max_size`: 64M,
- `memory_limit`: 512M.

Nie widzisz tych opcji? Poproś o to pomoc techniczną hostingu.

### Krok 3. Wgraj pliki na serwer

1. W panelu hostingu otwórz **Menedżer plików**.
2. Wejdź do folderu swojej strony. Często nazywa się `public_html`, `www` albo `htdocs`.
3. Utwórz w nim nowy folder o nazwie `galeria` i wejdź do niego. Jeśli masz już w tej domenie inną stronę, np. WordPressa, ten osobny folder jest konieczny, bo inaczej nadpiszesz jej pliki.
4. Wgraj pobrany ZIP i wybierz **Rozpakuj**.
5. Pliki rozpakują się do dodatkowego folderu z numerem wersji w nazwie. Przenieś **całą jego zawartość** poziom wyżej, prosto do `galeria`.
6. Usuń ZIP i pusty folder.

Na końcu w folderze `galeria` powinny być:

```
galeria/
├── .htaccess      ← ważny plik, często ukryty
├── index.php
├── app/
├── assets/
└── storage/
```

> **Nie widzisz pliku `.htaccess`?** Pliki z kropką na początku są często ukryte. Włącz w menedżerze plików „Pokaż ukryte pliki”. Bez `.htaccess` skrypt nie będzie działał, a Twoje dane nie będą chronione.

### Krok 4. Od razu ustaw hasło administratora

Otwórz w przeglądarce adres (wpisz swoją domenę):

```
https://twoja-domena.pl/galeria/admin
```

Zobaczysz napis **Ustaw hasło administratora**. Wpisz hasło, co najmniej 10 znaków, i je zapamiętaj.

> **Nie odkładaj tego na później.** Hasło ustawia pierwsza osoba, która wejdzie na tę stronę.

### Krok 5. Sprawdź, czy dane są chronione

Otwórz adres:

```
https://twoja-domena.pl/galeria/storage/galeria.sqlite
```

- **Widzisz błąd „403” lub „Forbidden”?** Świetnie, tak ma być. Wszystko gotowe!
- **Plik się pobrał?** Nie wgrywaj jeszcze zdjęć. Sprawdź, czy na serwerze jest plik `.htaccess`. Jeśli jest, napisz do pomocy technicznej, że hosting nie uwzględnia plików `.htaccess`.

## Pierwsza galeria

1. Wejdź do panelu (`/galeria/admin`), wpisz nazwę i kliknij **Utwórz galerię**.
2. Wskaż zdjęcia w polu **Dodaj zdjęcia**. Nie zamykaj strony, dopóki się wgrywają.
3. Wpisz imię klienta i limit zdjęć, a potem kliknij **Dodaj klienta**. Hasło wylosuje się samo.
4. Skopiuj link i hasło i wyślij je klientowi.
5. Gdy zobaczysz **Wybór wysłany**, skopiuj nazwy z pola **Wybrane pliki**.

## Coś nie działa?

| Objaw | Co zrobić |
|---|---|
| Błąd 404 po wejściu na `/admin` | Brakuje pliku `.htaccess` albo hosting nie ma włączonego `mod_rewrite`. Zobacz krok 3. |
| Błąd 500 lub pusta strona | Sprawdź wersję PHP (8.1 lub nowsza) i rozszerzenia z tabeli wymagań. Jeśli są w porządku, hosting może nie akceptować linii `Options -Indexes` w pliku `.htaccess`. Usuń ją i spróbuj ponownie. |
| „Coś poszło nie tak po stronie serwera” | Szczegóły są w pliku `storage/error.log`. Częsta przyczyna to brak prawa zapisu w folderze `storage`. Ustaw mu w menedżerze plików uprawnienia 755 lub 775. |
| „Plik przekracza limit serwera” | Zwiększ `upload_max_filesize` i `post_max_size`. Zobacz krok 2. |
| „Błąd serwera (500)” przy dużych zdjęciach | Zwykle brakuje pamięci. Zwiększ `memory_limit` albo wgraj mniejsze pliki JPG. |
| Klient nie może się zalogować | Sprawdź, czy wielkość liter w haśle się zgadza. Po 10 błędach trzeba poczekać do 15 minut. |

### Nie pamiętam hasła administratora

W terminalu (SSH), w folderze skryptu, uruchom:

```
php app/reset-hasla.php
```

Potem **od razu** wejdź na `/admin` i ustaw nowe hasło. Galerie i zdjęcia zostaną bez zmian. Nie wiesz, czym jest terminal? Poproś pomoc techniczną hostingu o uruchomienie tego polecenia.

## Kopia zapasowa

Wszystko, co ważne, jest w folderze `storage`: zdjęcia, wybory klientów, hasła i ustawienia. Pobierz od czasu do czasu cały ten folder na swój komputer.

Trzymaj kopię w bezpiecznym miejscu i nikomu jej nie udostępniaj. Są w niej zdjęcia klientów oraz klucz do ich haseł.

## Aktualizacja

Masz już zainstalowaną wcześniejszą wersję, w której jest znak wodny i komentarze? **Nie wgrywaj na nią tych plików.** To inna, prostsza wersja i nie otworzy tamtych galerii. Zainstaluj ją w osobnym folderze.

## Dla osób technicznych

- Czysty PHP, SQLite i JavaScript. Bez Composera, npm i procesu budowania.
- Skrypt działa w katalogu głównym domeny, w subdomenie i w podfolderze.
- Uruchomienie lokalne: `php -S localhost:8000 index.php`, potem `http://localhost:8000/admin`.
- Zmienna środowiskowa `GALERIA_STORAGE` pozwala przenieść dane poza katalog publiczny.
- Na nginx pliki `.htaccess` nie działają. Trzeba samodzielnie zablokować dostęp do `app/` i `storage/`, a pozostałe żądania poza `assets/` skierować do `index.php`.

## Pomysły i błędy

Znalazłeś lub znalazłaś błąd? Opisz go w zakładce [Issues](../../issues). Podaj wersję PHP i treść komunikatu. Nie wklejaj haseł ani zdjęć klientów.
