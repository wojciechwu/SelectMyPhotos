# SelectMyPhotos

**Galeria dla fotografów, w której klient sam wybiera zdjęcia do obróbki.**

Wgrywasz zdjęcia na swój serwer i wysyłasz klientowi link z hasłem. Klient klika zdjęcia, które mu się podobają, a Ty dostajesz gotową listę plików. Koniec z mailami w stylu „poproszę to trzecie od lewej”.

Skrypt działa na Twoim hostingu. Nie ma abonamentu ani zewnętrznej firmy, która przechowuje Twoje zdjęcia. Panel i strona dla klienta są po polsku.

### [⬇ Pobierz najnowszą wersję](../../releases/latest)

Na stronie, która się otworzy, kliknij **Source code (zip)**.

**Spis treści:** [Jak to działa](#jak-to-działa) · [Możliwości](#możliwości) · [Wymagania](#wymagania) · [Instalacja](#instalacja-krok-po-kroku) · [Pierwsza galeria](#pierwsza-galeria) · [Problemy](#coś-nie-działa) · [Kopia zapasowa](#kopia-zapasowa) · [Aktualizacja](#aktualizacja)

---

## Jak to działa

1. Tworzysz galerię, np. „Ślub Ani i Tomka”, i wrzucasz do niej zdjęcia.
2. Dodajesz osoby. Każda ma własne hasło i własny limit, np. 30 zdjęć.
3. Klikasz **Kopiuj zaproszenie** i wklejasz gotową wiadomość do maila, SMS-a lub komunikatora.
4. Klient wybiera zdjęcia na telefonie lub komputerze i klika **Wyślij wybór**.
5. W panelu widzisz, co wybrał. Kopiujesz listę nazw plików albo pobierasz wybrane oryginały w jednym pliku ZIP.

## Możliwości

### Dla klienta

- Wchodzi przez link i hasło. Nie zakłada konta i nie podaje adresu e-mail.
- Wybiera zdjęcie jednym kliknięciem, a drugim cofa wybór. Licznik pokazuje, ile zdjęć jeszcze zostało.
- Wybór zapisuje się od razu, więc można go dokończyć innego dnia.
- Ogląda zdjęcia w dużym podglądzie, przesuwa je palcem lub strzałkami na klawiaturze.
- Może wyświetlić tylko wybrane zdjęcia.
- Jeśli mu pozwolisz, dopisuje do wybranych zdjęć życzenia co do obróbki, np. „ciepłe kolory”.
- Jeśli mu pozwolisz, pobiera zdjęcia w pełnej rozdzielczości.

### Dla fotografa

- Dowolna liczba galerii, zdjęć i osób. Ogranicza Cię tylko miejsce na serwerze.
- Wgrywanie wielu zdjęć naraz przez przeciągnięcie ich do okna przeglądarki (JPG, PNG, WebP).
- Powtórzone zdjęcia są pomijane, a pionowe kadry obracane automatycznie.
- Kilka osób w jednej galerii, np. para młoda i rodzice. Każda wybiera osobno.
- Podgląd stanu: kto jeszcze nie wszedł, kto jest w trakcie, kto już wysłał wybór.
- Po wysłaniu wybór jest zablokowany. Możesz go odblokować jednym kliknięciem.
- **Wejdź jako klient**: widzisz galerię jego oczami i możesz zaznaczyć swoje propozycje. Klient zobaczy przy nich gwiazdkę.
- Wybrane zdjęcia jako lista nazw do skopiowania, plik CSV (do Excela) albo ZIP z oryginałami.
- Galerię można w każdej chwili zamknąć bez usuwania zdjęć.

### Znak wodny

- Napis albo własne logo (SVG lub PNG).
- Położenie, wielkość i krycie ustawiasz na podglądzie prawdziwego zdjęcia.
- Włączasz go dla całej galerii albo tylko dla wybranych osób.
- Oryginały zawsze zostają czyste.

### Bezpieczeństwo

- Zdjęcia zobaczy tylko osoba zalogowana. Sam adres zdjęcia nie wystarczy.
- Po 10 błędnych hasłach logowanie z danego adresu jest blokowane do 15 minut.
- Skrypt prosi wyszukiwarki (np. Google), aby nie pokazywały galerii w wynikach.
- Skrypt nie wysyła żadnych danych na zewnątrz.

### Czego skrypt nie robi

- Nie wysyła e-maili. Zaproszenie wysyłasz samodzielnie, a czy klient skończył, sprawdzasz w panelu.
- Nie obsługuje plików RAW. Wgraj JPG wyeksportowane z programu do zdjęć.
- Nie przyjmuje płatności.
- Ma jedno konto administratora.

## Wymagania

Potrzebujesz **hostingu z PHP** i adresu strony (domeny). Wystarczy zwykły hosting współdzielony, taki jak pod WordPressa.

**Nie musisz zakładać bazy danych.** Skrypt sam tworzy ją w pliku.

| Co | Ile |
|---|---|
| PHP | 8.1 lub nowsze |
| Serwer WWW | Apache 2.4 z `mod_rewrite` albo LiteSpeed, z obsługą plików `.htaccess` |
| Rozszerzenia PHP | `gd` (z obsługą JPG, PNG i WebP), `exif`, `pdo_sqlite`, `openssl`, `zip`, `mbstring` |
| Limit wielkości pliku | większy niż Twoje największe zdjęcie, np. 64 MB |
| Pamięć PHP | zalecane 512 MB |
| Miejsce na dysku | tyle, ile ważą zdjęcia, plus zapas na miniatury |
| Certyfikat SSL (adres z `https://`) | zdecydowanie zalecany, zwykle darmowy w panelu hostingu |

Nie wiesz, czy Twój hosting to spełnia? Wyślij do jego pomocy technicznej taką wiadomość:

> Dzień dobry, chcę zainstalować skrypt PHP. Czy na moim koncie są dostępne: PHP 8.1 lub nowsze, rozszerzenia gd (z obsługą WebP), exif, pdo_sqlite, openssl, zip i mbstring oraz obsługa plików .htaccess z mod_rewrite? Czy mogę ustawić upload_max_filesize i post_max_size na 64 MB, a memory_limit na 512 MB? Jeśli coś trzeba włączyć, proszę o pomoc.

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
2. Przeciągnij zdjęcia do ramki. Nie zamykaj strony, dopóki się wgrywają.
3. W części **Dodawanie osoby do galerii** wpisz imię i limit zdjęć. Hasło możesz zostawić puste, skrypt sam je wylosuje.
4. Kliknij **Kopiuj zaproszenie** i wyślij je klientowi. Jest w nim link, hasło i limit.
5. Gdy przy osobie pojawi się **Wysłany**, kliknij **Lista zdjęć** i skopiuj nazwy albo pobierz ZIP.

Wskazówka: najpierw dodaj siebie jako osobę testową i przejdź całą drogę tak jak klient.

## Coś nie działa?

| Objaw | Co zrobić |
|---|---|
| Błąd 404 po wejściu na `/admin` | Brakuje pliku `.htaccess` albo hosting nie ma włączonego `mod_rewrite`. Zobacz krok 3. |
| Błąd 500 lub pusta strona | Sprawdź wersję PHP (8.1 lub nowsza) i rozszerzenia z tabeli wymagań. Jeśli są w porządku, hosting może nie akceptować linii `Options -Indexes` w pliku `.htaccess`. Usuń ją i spróbuj ponownie. |
| „Coś poszło nie tak po stronie serwera” | Szczegóły są w pliku `storage/error.log`. Częsta przyczyna to brak prawa zapisu w folderze `storage`. Ustaw mu w menedżerze plików uprawnienia 755 lub 775. |
| „Plik przekracza limit serwera” | Zwiększ `upload_max_filesize` i `post_max_size`. Zobacz krok 2. |
| „Błąd serwera (500)” przy dużych zdjęciach | Zwykle brakuje pamięci. Zwiększ `memory_limit` albo wgraj mniejsze pliki JPG. |
| Klient nie może się zalogować | Sprawdź, czy galeria jest otwarta i czy wielkość liter w haśle się zgadza. Po 10 błędach trzeba poczekać do 15 minut. |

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

1. Zrób kopię folderu `storage`.
2. Pobierz nową wersję i rozpakuj ją na komputerze.
3. Podmień na serwerze `app`, `assets`, `index.php` i `.htaccess`.
4. **Nie usuwaj i nie podmieniaj folderu `storage`.** Są w nim Twoje zdjęcia.

## Dla osób technicznych

- Czysty PHP, SQLite i JavaScript. Bez Composera, npm i procesu budowania.
- Skrypt działa w katalogu głównym domeny, w subdomenie i w podfolderze.
- Uruchomienie lokalne: `php -S localhost:8000 index.php`, potem `http://localhost:8000/admin`.
- Zmienna środowiskowa `GALERIA_STORAGE` pozwala przenieść dane poza katalog publiczny.
- Na nginx pliki `.htaccess` nie działają. Trzeba samodzielnie zablokować dostęp do `app/` i `storage/`, a pozostałe żądania poza `assets/` skierować do `index.php`.

## Pomysły i błędy

Znalazłeś lub znalazłaś błąd? Opisz go w zakładce [Issues](../../issues). Podaj wersję PHP i treść komunikatu. Nie wklejaj haseł ani zdjęć klientów.
