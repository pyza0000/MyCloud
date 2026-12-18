<?php
declare(strict_types=1);

require_once __DIR__ . '/sesja.php';
wymagajLogowania();
sprawdzFormularz('dodaj1.php');
require_once __DIR__ . '/db.php';

$username = $_SESSION['username'] ?? '';
if (!is_string($username) || $username === '') {
    przekieruj('login.php');
}

$stmtUser = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
$stmtUser->bind_param('s', $username);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if (!$user) {
    przekieruj('login.php');
}

$host = strtolower(trim(pole('host')));
$portText = trim(pole('port'));

$validHost = false;
if (filter_var($host, FILTER_VALIDATE_IP)) {
    $validHost = true;
} elseif (
    strlen($host) <= 253 &&
    preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*\z/i', $host)
) {
    $validHost = true;
}

$port = filter_var($portText, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535]
]);

if (!$validHost) {
    $_SESSION['komunikat'] = 'Podaj poprawną nazwę hosta lub adres IP.';
    przekieruj('dodaj1.php');
}

if ($port === false) {
    $_SESSION['komunikat'] = 'Port musi być liczbą z zakresu 1–65535.';
    przekieruj('dodaj1.php');
}

try {
    $stmt = $db->prepare(
        'INSERT INTO domeny (host, port, user_id, errors, failure, total_errors)
         VALUES (?, ?, ?, 0, NULL, 0)'
    );
    $userId = (int)$user['id'];
    $stmt->bind_param('sii', $host, $port, $userId);
    $stmt->execute();
    $stmt->close();

    $_SESSION['komunikat'] = 'Host został dodany do monitorowania.';
    przekieruj('index1.php?dodano=1');
} catch (mysqli_sql_exception $e) {
    error_log('Błąd dodawania hosta: ' . $e->getMessage());
    $_SESSION['komunikat'] = 'Nie udało się dodać hosta. Sprawdź strukturę tabeli domeny.';
    przekieruj('dodaj1.php');
}
