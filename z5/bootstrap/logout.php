<?php
declare(strict_types=1);

require __DIR__ . '/sesja.php';
wymagajLogowania();
sprawdzFormularz('index.php');

$_SESSION = [];
$parametry = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $parametry['path'], $parametry['domain'], $parametry['secure'], $parametry['httponly']);
session_destroy();
przekieruj('login.php');
