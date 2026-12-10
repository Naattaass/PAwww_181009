# Dane środowiska

Autor: Dariusz Tylza
Data: 8.12.2026
Projekt: demo-sklep
Wersja: v1.7
Środowisko: LAMP - http://localhost/lab8/ - Linux (CachyOS), Apache, MariaDB, PHP, composer (Manager zależności dla PHP), phpmailer v7.5.0
Przeglądarka: Mozilla LibreWolf 153.0.3-1
Wersja jQuery: 4.0.0.

# Stan wujściowy

Stan z lab7 (http://localhost/lab7/index.php)
Wszystkie podstrony (a w zasadzie ich zawartość) znajdują się w bazie danych moja_strona, w tabeli page_list. Baza posiada użytkownika 'u_moja_strona' z pwami odczytu rekordów oraz admin_ms z prawami do wszystkiego. Konfiguracja strony zawarta jest w pliku cfg.php (plik dopisany do .gitignore, w repo tylko szblon.)
Działający panel administratora admin/admin.php

# Uruchamianie środowiska

1. Celem upewnienia się, że wszystkie wymagane procesy są uruchomione:
``sh``
- `sudo systemctl enable --now httpd`
- `sudo systemctl enable --now mariadb`
- `sudo systemctl enable --now php-fpm`
2. Dodanie PHPMailer przez Composer (uruchomione z katalogu lab8):
``sh``
`composer require phpmailer/phpmailer`
3. Uruchomienie Mailpit:
``sh``
`mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025`
4. Dodanie tabeli admin_accounts, urzytkownika z prawami SELECT i UPDATE to nowej tabeli, oraz wpisu zawierającego dane konta administratora w bazie moja strona zgodnie z plikiem 08_admin.sql.
- W razie potrzeby wygenerować hash hasła przy pomocy `php -r "echo password_hash('SilneHasloAdministratora', PASSWORD_DEFAULT), PHP_EOL;"`

# Testy

## Kontakt i odświeżanie

### Oczekiwany wynik

Wyślij wiadomość z polskimi znakami. Jest jeden e-mail z poprawnymi From, To i Reply-To. Po POST 303 następuje GET; odświeżenie nie wysyła drugi raz.

### Rzeczywisty wynik

Polskie znaki pokazują się poprawnie, Post zwraca 303. Jeden wysłany mail to jeden otrzymany mail, również po odświeżeniu (odświeżenie nie wysyła drugiego maila). Email nadawcy i temat wiadomości zawarte w treści maila z odpowiednimi opisami.

## Błędy i awaria poczty

### Oczekiwany wynik

Błędny e-mail lub puste pole: 400. Brak CSRF: 403. Zbyt szybka ponowna wysyłka: 429. Przy wyłączonym Mailpit, po upływie limitu, kontakt daje 503.

### Rzeczywisty wynik

Niepoprawna treść (zbyt krótka) zwraca 400. Po wyłączeniu Mailpit wyświetla się komunikat o błędzie, POST zwraca 503. Próba wysłania dwóch wiadomości jednej po drugiej zwraca POST 429 i wyświetla odpowiedni komunikat.

## Prośba o link

### Oczekiwany wynik

Znany i nieznany adres dają ten sam komunikat i kod odpowiedzi. Mailpit odbiera link tylko dla istniejącego konta. W bazie jest skrót kodu; w wiadomości nie ma hasła.

### Rzeczywisty wynik

Znany i nieznany mail powodują wyświetlenie identycznego komunikatu. Wiadomość z linkiem przychodzi tylko dla konta z poprawnym adresem. Wiadomośc nie zawiera hasła.

## Zmiana hasła i sesja

### Oczekiwany wynik

Dwa wejścia przez GET nie zużywają linku. Po zmianie stare hasło jest odrzucane, a nowe pozwala się zalogować. Sesja sprzed resetu traci dostęp do CMS, ale zachowuje wybór produktu.

### Rzeczywisty wynik

Po zmianie hasła, stare hasło przestaje działać. Próba ponownego użycia liku skutkuje wyświetleniem odpowiedniego komunikatu. Sesja sprzed resetu traci ważność i próba przejścia na jakąkolwiek podstronę panelu skutkuje komunikatem 'Brak dostępu'.

## Ważność linku

### Oczekiwany wynik

Użyty i zastąpiony link dają 400. Ustaw lokalnie termin ważności na czas przeszły. Próba z wygasłym linkiem też daje 400 i nie zmienia hasła.

### Rzeczywisty wynik

Po upływie terminu ważności link nie działa. Raz wykorzystany link traci ważność.

## Funkcje z poprzednich zajęć

### Oczekiwany wynik

Panel nadal zapisuje podstrony, szkic jest ukryty, a katalog, filmy i AJAX działają. Przywróć ustawienia i dane testowe po próbach.

### Rzeczywisty wynik

Panel nadal zapisuje podstrony, szkic jest ukryty, a katalog, filmy i AJAX działają. Opisy filmów nadal nie poprawione, może w przyszłym tygodniu.

# Uwagi
Udało się uruchomic favicon. Za dziesiątym razem zauważyłem w końcu literówkę w href.
