<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/sesja.php';
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/cfg_mail.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

const KONTAKT_AKCJA          = 'wyslij_kontakt';
const KONTAKT_TEMAT_NAGLOWEK = 'Zapytanie z formularza kontaktowego — Cheap-ish Audio';
const KONTAKT_LIMIT_SEKUND   = 30;
const RESET_LIMIT_SEKUND = 30;
const RESET_TEMAT        = 'Reset hasła — Cheap-ish Audio';

// stan prośby o reset 
$reset_form = ['bledy' => [], 'ogolny' => '', 'email' => ''];

// wysyla wiadomosc
function WyslijMailSMTP(
    string $odbiorca,
    string $temat,
    string $tresc,
    ?string $replyTo = null
): bool {
    global $cfg_mail;

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host         = $cfg_mail['smtp_host'];
        $mail->Port         = $cfg_mail['smtp_port'];
        $mail->SMTPAuth     = false;   // Mailpit bez logowania
        $mail->SMTPAutoTLS  = false;   // lokalnie bez STARTTLS
        $mail->CharSet      = 'UTF-8';
        $mail->Encoding     = 'base64';
        $mail->Timeout      = 5;

        $mail->setFrom($cfg_mail['from_adres'], $cfg_mail['from_nazwa']);
        $mail->addAddress($odbiorca);
        if ($replyTo !== null && $replyTo !== '') {
            $mail->addReplyTo($replyTo);
        }

        $mail->isHTML(false);          // tylko tekst
        $mail->Subject = $temat;
        $mail->Body    = $tresc;

        return $mail->send();
    } catch (PHPMailerException $e) {
        // log bez treści wiadomości
        error_log('[demo-sklep][mail] Awaria SMTP: ' . $e->getMessage());
        return false;
    }
}

// tokeny
function kontakt_token(): string {
    if (!isset($_SESSION['csrf_kontakt']) || !is_string($_SESSION['csrf_kontakt'])) {
        $_SESSION['csrf_kontakt'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_kontakt'];
}

function kontakt_pole(): string {
    return '<input type="hidden" name="csrf" value="'
        . htmlspecialchars(kontakt_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

function kontakt_csrf_ok(): bool {
    $wyslany = $_POST['csrf'] ?? null;
    return is_string($wyslany)
        && isset($_SESSION['csrf_kontakt'])
        && is_string($_SESSION['csrf_kontakt'])
        && hash_equals($_SESSION['csrf_kontakt'], $wyslany);
}

$kontakt_form = ['bledy' => [], 'ogolny' => '', 'email' => '', 'temat' => '', 'tresc' => ''];

function WyslijMailKontakt(): void {
    global $cfg_mail, $kontakt_form;

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    if (($_POST['akcja'] ?? '') !== KONTAKT_AKCJA) {
        return;
    }

    // CSRF — brak lub błąd: 403
    if (!kontakt_csrf_ok()) {
        http_response_code(403);
        $kontakt_form['ogolny'] = 'Dostęp zabroniony.';
        return;
    }

    // limit proby 1/30 sekund
    $ostatnia = $_SESSION['kontakt_limit_czas'] ?? null;
    if (is_int($ostatnia) && (time() - $ostatnia) < KONTAKT_LIMIT_SEKUND) {
        http_response_code(429);
        $kontakt_form['ogolny'] = 'Kolejną wiadomość można wysłać za chwilę. Spróbuj ponownie później.';
        return;
    }

    // sprawdza tresc
    $bledy = [];

    $email_raw = $_POST['email'] ?? null;
    if (!is_string($email_raw)) {
        $bledy[] = 'Błędny adres e-mail.';
        $email = '';
    } else {
        $email = trim($email_raw);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $bledy[] = 'Podaj poprawny adres e-mail.';
            $email = '';
        }
    }

    $temat_raw = $_POST['temat'] ?? null;
    if (!is_string($temat_raw)) {
        $bledy[] = 'Błędny temat.';
        $temat = '';
    } else {
        $temat = trim($temat_raw);
        $dl = mb_strlen($temat, 'UTF-8');
        if ($dl < 3 || $dl > 120) {
            $bledy[] = 'Temat musi mieć od 3 do 120 znaków.';
        }
    }

    $tresc_raw = $_POST['tresc'] ?? null;
    if (!is_string($tresc_raw)) {
        $bledy[] = 'Błędna treść wiadomości.';
        $tresc = '';
    } else {
        $tresc = trim($tresc_raw);
        $dl = mb_strlen($tresc, 'UTF-8');
        if ($dl < 10 || $dl > 2000) {
            $bledy[] = 'Treść musi mieć od 10 do 2000 znaków.';
        }
    }

    if ($bledy !== []) {
        http_response_code(400);
        $kontakt_form['bledy'] = $bledy;
        $kontakt_form['email'] = is_string($email_raw) ? $email_raw : '';
        $kontakt_form['temat'] = is_string($temat_raw) ? $temat_raw : '';
        $kontakt_form['tresc'] = is_string($tresc_raw) ? $tresc_raw : '';
        return;
    }

    // format wiadomosci
    $tresc_maila =
        "Wiadomość z formularza kontaktowego\n" .
        "-----------------------------------\n" .
        'E-mail nadawcy: ' . $email . "\n" .
        'Temat: ' . $temat . "\n\n" .
        $tresc . "\n";

    $ok = WyslijMailSMTP(
        $cfg_mail['kontakt_odbiorca'],
        KONTAKT_TEMAT_NAGLOWEK,
        $tresc_maila,
        $email
    );

    if (!$ok) {
        http_response_code(503);
        $kontakt_form['ogolny'] = 'Nie udało się wysłać wiadomości. Spróbuj ponownie później.';
        $kontakt_form['email'] = $email_raw;
        $kontakt_form['temat'] = $temat_raw;
        $kontakt_form['tresc'] = $tresc_raw;
        return;
    }

    $_SESSION['kontakt_limit_czas'] = time();
    $kontakt_form = ['bledy' => [], 'ogolny' => '', 'email' => '', 'temat' => '', 'tresc' => ''];
    header('Location: index.php?idp=kontakt&wyslano=1', true, 303);
    exit;
}

// prosba haslo
function PrzypomnijHaslo(): void {
    global $pdo_auth, $cfg_mail, $reset_form;

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    if (($_POST['akcja'] ?? '') !== 'prosba_reset') {
        return;
    }

    // nowy token sesji
    $wyslany = $_POST['csrf'] ?? null;
    if (!is_string($wyslany)
        || !isset($_SESSION['csrf_reset'])
        || !is_string($_SESSION['csrf_reset'])
        || !hash_equals($_SESSION['csrf_reset'], $wyslany)) {
        http_response_code(403);
        $reset_form['ogolny'] = 'Dostęp zabroniony.';
        return;
    }

    // limit
    $ostatnia = $_SESSION['reset_limit_czas'] ?? null;
    if (is_int($ostatnia) && (time() - $ostatnia) < RESET_LIMIT_SEKUND) {
        http_response_code(429);
        $reset_form['ogolny'] = 'Kolejną prośbę można wysłać za chwilę. Spróbuj ponownie później.';
        return;
    }

    // sprawdza adres
    $email_raw = $_POST['email'] ?? null;
    $email = is_string($email_raw) ? trim($email_raw) : '';
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        http_response_code(400);
        $reset_form['bledy'][] = 'Podaj poprawny adres e-mail.';
        $reset_form['email'] = is_string($email_raw) ? $email_raw : '';
        return;
    }

    // zapisuje kiedy przeszedl reste
    $_SESSION['reset_limit_czas'] = time();

    $stmt = $pdo_auth->prepare(
        'SELECT id, email FROM admin_accounts
         WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $konto = $stmt->fetch();

    if ($konto !== false) {
        $kod  = bin2hex(random_bytes(32));
        $hash = hash('sha256', $kod);

        // termin waznosci i kasowanie starego kodu po wyslaniu nowego
        $upd = $pdo_auth->prepare(
            'UPDATE admin_accounts
             SET reset_token_hash = :hash,
                 reset_expires_at = UTC_TIMESTAMP() + INTERVAL 15 MINUTE
             WHERE id = :id'
        );
        $upd->execute([':hash' => $hash, ':id' => (int) $konto['id']]);

        $tresc =
            "Otrzymano prośbę o ustawienie nowego hasła.\n" .
            "Link ważny 15 minut:\n" .
            $cfg_mail['bazowy_adres'] . '/reset_hasla.php?token=' . $kod . "\n\n" .
            "Jeśli to nie Ty prosiłeś o zmianę, zignoruj tę wiadomość.\n";

        WyslijMailSMTP((string) $konto['email'], RESET_TEMAT, $tresc);
    }

    // niezmienny komunikat
    header('Location: reset_hasla.php?info=1', true, 303);
    exit;
}

// formularz kontaktowy
function PokazKontakt(): void {
    global $kontakt_form;
    ?>
    <section class="contact">
      <h2 class="section_title">Napisz do nas</h2>

      <?php if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
                && ($_GET['wyslano'] ?? '') === '1'): ?>
        <p class="f_status" role="status">
          Wiadomość została wysłana. Odpowiemy na podany adres e-mail.
        </p>
      <?php endif; ?>

      <?php if ($kontakt_form['ogolny'] !== ''): ?>
        <p class="f_error" role="alert">
          <?php echo htmlspecialchars($kontakt_form['ogolny'], ENT_QUOTES, 'UTF-8'); ?>
        </p>
      <?php endif; ?>

      <?php if ($kontakt_form['bledy'] !== []): ?>
        <ul class="f_error" role="alert">
          <?php foreach ($kontakt_form['bledy'] as $b): ?>
            <li><?php echo htmlspecialchars($b, ENT_QUOTES, 'UTF-8'); ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form method="post" action="index.php?idp=kontakt" class="form_kontakt">
        <?php echo kontakt_pole(); ?>
        <input type="hidden" name="akcja" value="<?php echo KONTAKT_AKCJA; ?>" />

        <label for="k-email">Twój adres e-mail:</label>
        <input type="email" id="k-email" name="email"
               value="<?php echo htmlspecialchars($kontakt_form['email'], ENT_QUOTES, 'UTF-8'); ?>"
               required />

        <label for="k-temat">Temat (3–120 znaków):</label>
        <input type="text" id="k-temat" name="temat" maxlength="120"
               value="<?php echo htmlspecialchars($kontakt_form['temat'], ENT_QUOTES, 'UTF-8'); ?>"
               required />

        <label for="k-tresc">Treść wiadomości (10–2000 znaków):</label>
        <textarea id="k-tresc" name="tresc" rows="8"
                  required><?php echo htmlspecialchars($kontakt_form['tresc'], ENT_QUOTES, 'UTF-8'); ?></textarea>

        <button type="submit">Wyślij wiadomość</button>
      </form>
    </section>
    <?php
}

// obsługa POST zaraz po dołączeniu, przed wyjściem HTML
WyslijMailKontakt();
