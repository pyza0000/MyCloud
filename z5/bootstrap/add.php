<?php
declare(strict_types=1);

require __DIR__ . '/sesja.php';
sprawdzFormularz('rejestruj.php');

$user = trim(pole('user'));
$pass = pole('pass');

if (!preg_match('/\A[a-zA-Z0-9_]{1,20}\z/', $user)) {
    bladFormularza('rejestruj.php', 'Login musi mieć 1–20 znaków. Użyj liter bez polskich znaków, cyfr lub podkreślenia.');
}

if (strlen($pass) < 8 || strlen($pass) > 72 || strpos($pass, "\0") !== false) {
    bladFormularza('rejestruj.php', 'Podaj hasło o długości co najmniej 8 znaków i maksymalnie 72 bajtów.');
}

if ($pass !== pole('pass2')) {
    bladFormularza('rejestruj.php', 'Wpisane hasła są różne.');
}

$avatar = null;
$mime = null;
$plik = $_FILES['avatar'] ?? null;
if ($plik && $plik['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($plik['error'] !== UPLOAD_ERR_OK || $plik['size'] > 1024 * 1024 || !is_uploaded_file($plik['tmp_name'])) {
        bladFormularza('rejestruj.php', 'Wybierz obraz o rozmiarze do 1 MB.');
    }

    $obraz = @getimagesize($plik['tmp_name']);
    if (!$obraz || !in_array($obraz['mime'], ['image/jpeg', 'image/png'], true)) {
        bladFormularza('rejestruj.php', 'Wybierz plik JPG lub PNG.');
    }

    $mime = $obraz['mime'];
    $avatar = file_get_contents($plik['tmp_name']);
    if ($avatar === false) {
        bladFormularza('rejestruj.php', 'Nie udało się odczytać obrazka.');
    }
}

try {
    require __DIR__ . '/db.php';
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $db->prepare('INSERT INTO users (username, password, avatar, avatar_mime) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('ssss', $user, $hash, $avatar, $mime);
    $stmt->execute();

    // Katalog macierzysty użytkownika w prywatnym magazynie plików.
    $storageRoot = __DIR__ . '/storage';
    if (!is_dir($storageRoot)) {
        @mkdir($storageRoot, 0755, true);
    }
    $home = $storageRoot . '/' . $user;
    if (!is_dir($home)) {
        @mkdir($home, 0755, true);
    }
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        bladFormularza('rejestruj.php', 'Ten login jest już zajęty.');
    }
    bladFormularza('rejestruj.php', 'Nie udało się zapisać konta. Sprawdź db.php i zaimportuj baza_z2.sql do bazy Zadania 2.');
}

$_SESSION['komunikat'] = 'Konto zostało utworzone. Możesz się zalogować.';
przekieruj('login.php');
