<?php
declare(strict_types=1);

session_name('BOOTSTRAPLAB');
session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
header('Cache-Control: no-store');

function przekieruj(string $strona): void
{
    header('Location: ' . $strona, true, 303);
    exit;
}

function wymagajLogowania(): void
{
    if (($_SESSION['loggedin'] ?? false) !== true) {
        przekieruj('login.php');
    }
}

function tokenFormularza(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function sprawdzFormularz(string $powrot): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        przekieruj($powrot);
    }

    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals(tokenFormularza(), $token)) {
        http_response_code(403);
        exit('Odśwież formularz i spróbuj ponownie.');
    }
}

function pole(string $nazwa): string
{
    $wartosc = $_POST[$nazwa] ?? '';
    return is_string($wartosc) ? $wartosc : '';
}

function tekst(string $wartosc): string
{
    return htmlspecialchars($wartosc, ENT_QUOTES, 'UTF-8');
}

function bladFormularza(string $strona, string $komunikat): void
{
    $_SESSION['komunikat'] = $komunikat;
    przekieruj($strona);
}
