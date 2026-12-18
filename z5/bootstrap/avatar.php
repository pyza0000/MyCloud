<?php
declare(strict_types=1);

require __DIR__ . '/sesja.php';
wymagajLogowania();
$login = $_SESSION['username'];
$mime = null;
$avatar = null;

try {
    require __DIR__ . '/db.php';
    $stmt = $db->prepare('SELECT avatar, avatar_mime FROM users WHERE username = ?');
    $stmt->bind_param('s', $login);
    $stmt->execute();
    $stmt->bind_result($avatar, $mime);
    $stmt->fetch();
} catch (mysqli_sql_exception $e) {
    // Domyślna ikona pozostaje dostępna przy błędzie bazy.
}

if (!$avatar || !in_array($mime, ['image/jpeg', 'image/png'], true)) {
    przekieruj('media/avatar.svg');
}

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
echo $avatar;
