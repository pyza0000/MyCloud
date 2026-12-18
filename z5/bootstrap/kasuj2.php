<?php
declare(strict_types=1);

require_once __DIR__ . '/sesja.php';
wymagajLogowania();
sprawdzFormularz('kasuj1.php');
require_once __DIR__ . '/db.php';

$username = $_SESSION['username'] ?? '';
if (!is_string($username) || $username === '') {
    przekieruj('login.php');
}

$stmtUser = $db->prepare('SELECT id, username FROM users WHERE username = ? LIMIT 1');
$stmtUser->bind_param('s', $username);
$stmtUser->execute();
$currentUser = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if (!$currentUser) {
    przekieruj('login.php');
}

$serviceId = filter_var(pole('service_id'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);
if ($serviceId === false) {
    $_SESSION['komunikat'] = 'Wybierz poprawną usługę do usunięcia.';
    przekieruj('kasuj1.php');
}

// Ponownie pobieramy host i port z bazy. Nie ufamy wartościom przesłanym przez formularz.
if (strtolower((string) $currentUser['username']) === 'admin') {
    $find = $db->prepare('SELECT host, port FROM domeny WHERE id = ? LIMIT 1');
    $find->bind_param('i', $serviceId);
} else {
    $userId = (int) $currentUser['id'];
    $find = $db->prepare('SELECT host, port FROM domeny WHERE id = ? AND user_id = ? LIMIT 1');
    $find->bind_param('ii', $serviceId, $userId);
}
$find->execute();
$service = $find->get_result()->fetch_assoc();
$find->close();

if (!$service) {
    $_SESSION['komunikat'] = 'Wybrana usługa nie istnieje albo nie należy do Twojego konta.';
    przekieruj('kasuj1.php');
}

$host = (string) $service['host'];
$port = (int) $service['port'];

if (strtolower((string) $currentUser['username']) === 'admin') {
    // Administrator może usunąć dowolną usługę; identyfikujemy ją również hostem i portem.
    $delete = $db->prepare('DELETE FROM domeny WHERE id = ? AND host = ? AND port = ?');
    $delete->bind_param('isi', $serviceId, $host, $port);
} else {
    // Zwykły użytkownik usuwa wyłącznie własny rekord, wskazany przez ID, host i port.
    $userId = (int) $currentUser['id'];
    $delete = $db->prepare('DELETE FROM domeny WHERE id = ? AND host = ? AND port = ? AND user_id = ?');
    $delete->bind_param('isii', $serviceId, $host, $port, $userId);
}
$delete->execute();
$deleted = $delete->affected_rows;
$delete->close();

$_SESSION['komunikat'] = $deleted === 1
    ? 'Wybrana usługa została usunięta z monitorowania.'
    : 'Nie usunięto rekordu. Może nie istnieć albo nie należeć do Twojego konta.';

przekieruj('index1.php?usunieto=1');
