# Dane środowiska

Autor: Dariusz Tylza
Data: 15.12.2026
Projekt: demo-sklep
Wersja: v1.8
Środowisko: LAMP - http://localhost/lab9/ - Linux (CachyOS), Apache, MariaDB, PHP, composer (Manager zależności dla PHP), phpmailer v7.5.0
Przeglądarka: Mozilla LibreWolf 153.0.3_1-1
Wersja jQuery: 4.0.0.

# Stan wyjściowy

Stan z lab8 (http://localhost/lab8/index.php)
Strona korzysta z oryginalnej bazy `moja_strona`, panel administratora nie pokazuje się jako podstrona, Mailpit obsługuje wiadomości z podstrony "Kontakt" i zapytania o reset hasła.

# Próby przed wprowadzeniem zmian

| Próba                      | Oczekiwany wynik                                                                                                                                                                                                   | Rzeczywisty wynik                                         |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------- |
| 1. Widoki i katalog        | Strona główna, Filmy, style i AJAX do status.php działają. Nieznany alias daje 404. Katalog filtruje produkty i zapamiętuje wybór.                                                                                 | Zgodny z oczekiwanym                                      |
| 2. Edycja i dostęp do CMS  | Zapisz treść szkicu. Strona pojawia się w menu dopiero po publikacji. Po wylogowaniu ten sam adres edycji nie pokazuje formularza.                                                                                 | Zgodny z oczekiwanym                                      |
| 3. Kontakt i poczta        | Poprawne zgłoszenie daje 303 i jedną wiadomość w Mailpit. Odświeżenie nie ponawia wysyłki. Przy wyłączonym Mailpit po upływie limitu widzisz 503. Włącz pocztę po próbie.                                          | Włączono pocztę na próbę, wynik próby zgodny z oczekinym. |
| 4. Reset hasła i sesja     | Zaloguj się i zapisz wybór w katalogu w pierwszym profilu przeglądarki. W drugim zresetuj hasło. Użyty link daje 400, nowe hasło działa. W pierwszym profilu po odświeżeniu dostęp do panelu znika, wybór zostaje. | Zgodny z oczekiwanym                                      |
| 5. Błąd danych przy edycji | W zalogowanym panelu otwórz własny adres edycji z id równym 0. Serwer odrzuca ten identyfikator kodem 400. Treści w bazie pozostają bez zmian.                                                                     | Zgodny z oczekiwanym                                      |

W trakcie testów zauważono, że link "Powrót do logowania" w `reset_hasla.php` został błędnie zaadresowany do `admin.php` zamiast `admin/admin.php` i prowadzi do 404. Błąd ten poprawiono.

# Uruchamianie środowiska

1. Katalog `lab9` umieścić w `/srv/httpd/`.
2. Z katalogu `lab9` uruchomić `composer install` celem zaistalowania HTML Purifier i PHPMailer.
3. Utworzyć bazę danych poprzez `sudo mariadb < ./sql/plik.sql` w następującej kolejności:
   - `schema.sql`
   - `seed.sql`
   - `08_admin.sql`
   - `09_konta.sql`
     W plikach `08_admin.sql` i `09_konta.sql` zmienić `HasloUrzytkownika*` na hasło odpowiadające urzytkownikowi.
4. Wygenerować hash hasła konta administratora i dopisać go do odpowiedniego rekordu tabeli `admin_accounts`:
   `php -r 'echo password_hash("HasloAdministratora", PASSWORD_DEFAULT), "\n";'`
   `UPDATE admin_accounts SET password_hash = 'HashHasla' WHERE login = 'admin';`
5. Utworzyć pliki `cfg*.php` na podstawie plików `*.example.php` uzupełniając je o hasła z punktu 3. W `cfg_mail.php` `bazowy_adres` to adres strony/aplikacji.
6. Uruchomić Mailpit: `mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025 `

# Zmiany, t.j. refaktoryzacja

## PHP-FIG

W zmienianych plikach starano się zachowywać 4 spacje na poziom wcięcia, unikać tabulatorów, w jednym wierszu umieszczać tylko jadnę instrukcję, porządkować klamry otwierające i zamykacjące, oraz zastawiać pusty wiersz po `<?php`. Nie gearantuję, że wszystko ostało się na miejscu ponieważ jedna z używanych przeze mnie wtyczek neovim odpowiada za pilnowanie formatu dokumentów, więc w trakcie zapisu mogło się poprzestawiać. Nie mniej nowe funkcje mają nazwy jasno opisujące działanie.

## contact.php

`WyslijMailKontakt()` była odpowiedzialna w zasadzie za wszystko: CSRF, limit, walidację trzech pól, złożenie treści i wysyłkę. Walidację przeniesiono `SprawdzDaneKontaktu($email, $temat, $tresc)`, która zamiast czytać `$_POST` i nie zmieniać stan, zwraca `['dane' => [...], 'bledy' => []]` albo `['dane' => null, 'bledy' => [...]]`.
Na podstawie wyniku `WyslijMailKontakt()` pokazuje błędy (400) albo wysyła pocztę z pomocą `WyslijMailSMTP()` (303/503). Same reguły walidacji pozostają bez zmian (e-mail `FILTER_VALIDATE_EMAIL`, temat 3–120, treść 10–2000 znaków, odrzucanie tablic).
Zachowane: `PokazKontakt()`, `WyslijMailKontakt()`, `PrzypomnijHaslo()`.

## Panel i sesja

Dotychczas sprawdzanie zalogowania i `session_version` już znajdowało się w jednej funkcji
(`admin_sesja_ok()`) wywoływanej przed widokami i zapisami. W zamian: - zajęto się wielokrotnym czyszczeniem stanu logowania (ten sam `unset()` czterech kluczy znajdował się w trzech miejscach) - `WyczyscLogowaniePanelu()` usuwa tylko klucze panelu, więc `$_SESSION['ostatni_wybor']` (wybór produktu) zostaje.
Funkcja sesji ma nazwę `SprawdzSesjeAdministratora()`. - pozbyto się powtórnego pobierania podstrony po id – walidacja `id` (400), odczyt (500) i brak rekordu (404) były skopiowane przy zapisie, usuwaniu i widoku GET, teraz jest `PobierzPodstroneLubZakoncz()`. - `waliduj_dane()` nie zagląda już sama do `$_POST['status']`, dostaje wartość w argumencie.

Kolejność w POST pozostaje ta sama: lista dozwolonych akcji (400) → token CSRF (403) → `SprawdzSesjeAdministratora()` (403) → walidacja → zapis.

## Inne powtórzenia

- `includes/csrf.php`- trzy kopie funkcji CSRF (kontakt, reset, panel) → jedna trójka funkcji z kluczem sesji w argumencie, każdy formularz nadal ma osobny token.
- `includes/poczta.php` - `WyslijMailSMTP()` została wyciągnięta z `contact.php` jako funkcja wysyłki.
- `includes/projekt.php` i `includes/stopka.php`: wersja v1.8 w jednym miejscu, a z racji, że wszystko miało być na zmiennych, to jest na zmiennych.

# Przepływ danych

## Odczyt podstrony

- Żądanie: `GET index.php?idp=filmy`
- Wejście: `idp` (opcjonalny, brak lub pusty → `glowna`)
- Sprawdzenie: `index.php` – `is_string`, `trim`, format `^[a-z0-9-]{1,20}$`
- Baza danych `PokazPodstrone()` w `showpage.php` – `SELECT ... WHERE alias = :alias AND status = 1 LIMIT 1`
  (konto tylko do odczytu); `PobierzMenu()` – opublikowane strony `ORDER BY id`
- Sukces: 200, strona z menu; treść HTML z bazy była oczyszczona przy zapisie w CMS
- Błąd: zły format albo brak opublikowanego rekordu → 404, wyjątek PDO → 500 (szczegóły tylko w `error_log`)

## Edycja w CMS

- Żądanie: `POST admin/admin.php`
- Wejście: `akcja=zapisz_edytuj`, `csrf`, `id`, `tytul`, `tresc`, `status` (checkbox, opcjonalny)
- Sprawdzenie: akcje w liście (400) → `TokenCsrfPoprawny('csrf_admin')` (403) → `SprawdzSesjeAdministratora()` (403) → `PobierzPodstroneLubZakoncz()` (`id` ≥ 1: 400, brak: 404) → `waliduj_dane()` (tytuł 1–255, treść przez `OczyscHtml()` niepusta i ≤ 60 000 B, status 0/1: 400) → strona główna nie może być szkicem (409)
- Baza danych: `ZapiszPodstrone()` – `UPDATE page_list SET ... WHERE id = :id` (konto panelu)
- Sukces: 303 → `admin.php?akcja=edytuj&id=N` z komunikatem „Zapisano zmiany”
- Błąd: 400/403/404/409 z komunikatem, 500 przy awarii bazy; dane w bazie bez zmian

## Wysyłka formularza kontaktowego

- Żądanie: `POST index.php?idp=kontakt`
- Wejście: `akcja=wyslij_kontakt`, `csrf`, `email`, `temat`, `tresc`
- Sprawdzenie:\*\* `TokenCsrfPoprawny('csrf_kontakt')` (403) → limit 30 s w sesji (429) → `SprawdzDaneKontaktu()` (400)
- Poczta: `WyslijMailSMTP()` – From i To z `cfg_mail.php`, stały temat, adres klienta po walidacji wyłącznie w `Reply-To`, treść tekstowa
- Sukces: 303 → `index.php?idp=kontakt&wyslano=1` (odświeżenie to GET, bez ponownej wysyłki)
- Błąd: 400 z listą błędów i wpisanymi wartościami (zakodowanymi `htmlspecialchars`), 503 przy awarii SMTP

## Ustawienie nowego hasła

- Żądanie: `POST reset_hasla.php` (formularz otwarty z linku `GET reset_hasla.php?token=...`)
- Wejście: `akcja=zmien_haslo`, `csrf`, `token`, `haslo`, `haslo2`
- Sprawdzenie: akcja na liście (400) → `TokenCsrfPoprawny('csrf_reset')` (403) → `KodResetuMaPoprawnyFormat()` (64 znaki hex, 400) → hasła zgodne, ≥ 12 znaków, ≤ 72 bajty (400)
- Baza: `UstawNoweHasloKodem()` – jeden `UPDATE admin_accounts SET password_hash, reset_token_hash = NULL, reset_expires_at = NULL, session_version = session_version + 1 WHERE reset_token_hash = :skrot AND reset_expires_at > UTC_TIMESTAMP()`
- Sukces: dokładnie 1 zmieniony wiersz → 303 → `admin/admin.php?reset=ok`, inne sesje panelu tracą dostęp przy następnym żądaniu (inna `session_version`)
- Błąd: 0 wierszy (kod zły, zużyty, wygasły) → 400 „Kod jest niepoprawny, zużyty albo wygasł”

## Kontrola danych wejściowych

- `$_GET`: `idp` (typ, format), `akcja` (lista dozwolonych), `id` (`FILTER_VALIDATE_INT`, `min_range` 1), `token` (format), `kategoria` w `lab4.php` (lista), `wyslano`, `info`, `reset` (porównanie z jedną stałą wartością).
- `$_POST`: każde pole sprawdzane `is_string`/`filter_var` przed użyciem, tablice odrzucane.
- Pliki PHP nie są wybierane ręcznie: `require_once __DIR__ . '/...'` ze stałych ścieżek, alias wskazuje tylko rekord w bazie.
- Zapis (panel, kontakt, reset) wymaga tokenu CSRF zgodnego z sesją (`hash_equals`), zapis z panelu wymaga dodatkowo ważnej sesji administratora.
- Wszystkie zapytania z danymi: `prepare()`, `execute()`, `PDO::ATTR_EMULATE_PREPARES = false`.
- Zwykły tekst w HTML przez `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, treść HTML z CMS przez HTML Purifier przy zapisie.

# Zapytania i LIMIT

| Zapytanie                                                                                                            | Ilość wierszy                        | Co to daje                                                                                                                                 |
| -------------------------------------------------------------------------------------------------------------------- | ------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------ |
| `PokazPodstrone()`: `SELECT id, page_title, page_content FROM page_list WHERE alias = :alias AND status = 1 LIMIT 1` | 0 lub 1                              | `alias` z kluczem unikalnym `alias_key` wskazuje najwyżej na 1 wiersz, `LIMIT 1` dodatkowo ogranicza wynik odczytu                         |
| `PobierzMenu()`: `SELECT alias, page_title FROM page_list WHERE status = 1 ORDER BY id`                              | wszystkie opublikowane (u nas 4 z 5) | bez `LIMIT` bo menu ma pokazać wszystkie opublikowane strony, `WHERE status = 1` pomija szkice, `ORDER BY id` ustala kolejność             |
| `ZapiszPodstrone()`: `UPDATE page_list SET ... WHERE id = :id`                                                       | 0 lub 1                              | `id` to klucz główny, wskazuje najwyżej 1 wiersz. O wyborze rekordu decyduje `WHERE`, a `id` jest wcześniej sprawdzone czy rekord istnieje |
| `UsunPodstrone()`: `DELETE FROM page_list WHERE id = : id`                                                           | 0 lub 1                              | J.W. dodatkowo nie można usunąć strony `glowna` (409)                                                                                      |

## EXPLAIN

`EXPLAIN SELECT id, page_title, page_content FROM page_list WHERE alias = 'filmy' AND status = 1 LIMIT 1;`

| id  | select_type | table     | type  | possible_keys | key           | key_len | ref   | rows |
| --- | ----------- | --------- | ----- | ------------- | ------------- | ------- | ----- | ---- |
| 1   | SIMPLE      | page_list | const | alias_key     | **alias_key** | 82      | const | 1    |

Kolumna `key` = `alias_key` - baza używa unikalnego indeksu na `alias`. Typ `const` oznacza, że przy dopasowaniu klucza unikalnego optymalizator wie, że pasuje najwyżej jeden wiersz, i odczytuje go 1 raz (`rows` = 1). `key_len` 82 wynika z `VARCHAR(20)` × 4 bajty utf8mb4 + 2 bajty na długość. Warunek `status = 1` jest sprawdzany na tym jednym wierszu.

Dla porównania menu (`WHERE status = 1 ORDER BY id`): `type = index`, `key = PRIMARY` –
na `status` nie ma indeksu, więc baza czyta indeks główny po kolei (dzięki czemu nie trzeba sortować) i filtruje `status` (`Using where`) - właściwe dla wielu wierszy.

# Porządki

- Usunięte: puste porzucone zrzuty `moja_strona_backup_lab7.sql` i `moja_strona_backup_lab7_1.sql`
  (brak odwołań w kodzie), nieużywane stałe `ADMIN_LOGIN`/`ADMIN_HASH` w `cfg_admin.example.php`
  (od labu 8 konto jest w bazie).
- Przeniesione do `includes/`: `poczta.php`, `csrf.php`, `projekt.php`, `stopka.php`.
  Po przeniesieniu sprawdzone ścieżki `require`, CSS, JS, obrazów i AJAX (próba 1).
- Zachowane adresy: `index.php?idp=...`, `admin/admin.php`, `reset_hasla.php`, `lab4.php`, `status.php`;
  zostały skrypty SQL, `*.example.php`, `composer.json`, `composer.lock`.
- `.gitignore`: lokalne konfiguracje, `vendor/` Composera (poza jQuery), kopie bazy, logi, poczta testowa.

## Podsumowanie plików

| Plik                                             | Co robi                                                                                                                        |
| ------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------ |
| `index.php`                                      | Kontroluje część publiczną - sprawdza alias `idp`, pobiera stronę i menu, ustawia 404/500, renderuje widok                     |
| `showpage.php`                                   | Daje dostęp do bazy części publicznej: `PokazPodstrone()` (strona po aliasie), `PobierzMenu()`                                 |
| `contact.php`                                    | Formularz kontaktowy (`PokazKontakt()`, `SprawdzDaneKontaktu()`, `WyslijMailKontakt()`) i prośba o reset (`PrzypomnijHaslo()`) |
| `reset_hasla.php`                                | Widok resetu hasła, sprawdzenie kodu (`KodResetuAktywny()`) i zmiana hasła (`UstawNoweHasloKodem()`)                           |
| `admin/admin.php`                                | Panel CMS: logowanie, sesja (`SprawdzSesjeAdministratora()`), widoki i zapisy podstron                                         |
| `admin/podstrony.php`                            | Dostęp do bazy dla panelu: lista, odczyt, zapis, dodanie, usunięcie podstrony                                                  |
| `admin/oczyszczanie.php`                         | `OczyscHtml()` - HTML Purifier dla treści edytowanej w CMS                                                                     |
| `includes/poczta.php`                            | Wspólna funkcja `WyslijMailSMTP()` (PHPMailer, SMTP z `cfg_mail.php`)                                                          |
| `includes/csrf.php`                              | Tokeny CSRF dla formularzy                                                                                                     |
| `includes/sesja.php`                             | Parametry ciasteczka sesji i `session_start()`                                                                                 |
| `includes/projekt.php`, `includes/stopka.php`    | Nazwa i wersja projektu, wspólna stopka                                                                                        |
| `includes/naglowek.php`, `includes/produkty.php` | Nagłówek i dane katalogu `lab4.php`                                                                                            |
| `lab4.php`                                       | Katalog PHP: filtr kategorii (GET), zapis wyboru w sesji (POST)                                                                |
| `status.php`                                     | Odpowiedź tekstowa dla AJAX z `js/lab3.js`                                                                                     |
| `cfg*.php`, `admin/cfg_admin.php`                | Połączenia PDO i konfiguracja poczty (lokalne; w repo `*.example.php`)                                                         |
| `sql/`                                           | Wszystko do bazy: schemat, dane testowe, konta MySQL                                                                           |

# Testy po

| Próba                      | Oczekiwany wynik                                                                                                                                                                                                   | Rzeczywisty wynik                                         |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------- |
| 1. Widoki i katalog        | Strona główna, Filmy, style i AJAX do status.php działają. Nieznany alias daje 404. Katalog filtruje produkty i zapamiętuje wybór.                                                                                 | Zgodny z oczekiwanym                                      |
| 2. Edycja i dostęp do CMS  | Zapisz treść szkicu. Strona pojawia się w menu dopiero po publikacji. Po wylogowaniu ten sam adres edycji nie pokazuje formularza.                                                                                 | Zgodny z oczekiwanym                                      |
| 3. Kontakt i poczta        | Poprawne zgłoszenie daje 303 i jedną wiadomość w Mailpit. Odświeżenie nie ponawia wysyłki. Przy wyłączonym Mailpit po upływie limitu widzisz 503. Włącz pocztę po próbie.                                          | Włączono pocztę na próbę, wynik próby zgodny z oczekinym. |
| 4. Reset hasła i sesja     | Zaloguj się i zapisz wybór w katalogu w pierwszym profilu przeglądarki. W drugim zresetuj hasło. Użyty link daje 400, nowe hasło działa. W pierwszym profilu po odświeżeniu dostęp do panelu znika, wybór zostaje. | Zgodny z oczekiwanym                                      |
| 5. Błąd danych przy edycji | W zalogowanym panelu otwórz własny adres edycji z id równym 0. Serwer odrzuca ten identyfikator kodem 400. Treści w bazie pozostają bez zmian.                                                                     | Zgodny z oczekiwanym                                      |
| 6. Start z czystej kopii   | W nowej kopii z Git wykonaj composer install. Odtwórz bazę, konto, konfiguracje i pocztę według README. Sklep, panel i wysyłka działają z tej kopii.                                                               | Zgodny z oczekiwanym                                      |

# Uwagi

Nie tym razem.
