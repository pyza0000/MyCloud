<?php
declare(strict_types=1);

require __DIR__ . '/sesja.php';
sprawdzFormularz('login.php');

$user = trim(pole('user'));
$pass = pole('pass');

try {
    require __DIR__ . '/db.php';

    // Rejestr prób logowania w tabeli goscieportalu (kolumny dodaje migracja SQL).
    $logAttempt = static function (mysqli $db, string $login, bool $success): void {
        try {
            $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            $browser = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            $ok = $success ? 1 : 0;
            $stmt = $db->prepare(
                "INSERT INTO goscieportalu (ipaddress, datetime, browser, login_name, login_success, event_type)
                 VALUES (?, NOW(), ?, ?, ?, 'login')"
            );
            $stmt->bind_param('sssi', $ip, $browser, $login, $ok);
            $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            error_log('Nie udało się zapisać zdarzenia logowania: ' . $e->getMessage());
        }
    };

    if ($user === '' || $pass === '' || strlen($pass) > 72 || strpos($pass, "\0") !== false) {
        $logAttempt($db, substr($user, 0, 20), false);
        bladFormularza('login.php', 'Nieprawidłowy login lub hasło.');
    }

    $stmt = $db->prepare(
        'SELECT id, username, password, worker FROM users WHERE username = ?'
    );
    $stmt->bind_param('s', $user);
    $stmt->execute();
    $stmt->bind_result($id, $login, $hash, $worker);
    $konto = $stmt->fetch();
    $stmt->close();

    if ($konto !== true || !password_verify($pass, (string)$hash)) {
        $logAttempt($db, substr($user, 0, 20), false);
        bladFormularza('login.php', 'Nieprawidłowy login lub hasło.');
    }

    $logAttempt($db, (string)$login, true);
    session_regenerate_id(true);

    $_SESSION = [
        'loggedin' => true,
        'user_id' => (int)$id,
        'username' => (string)$login,
        'worker' => (int)$worker,
        'is_admin' => ($login === 'admin'),
    ];

    przekieruj('index.php');

} catch (mysqli_sql_exception $e) {
    error_log('Błąd logowania do bazy: ' . $e->getMessage());
    bladFormularza('login.php', 'Błąd połączenia z bazą.');
}
