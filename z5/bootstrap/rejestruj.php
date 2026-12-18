<?php
declare(strict_types=1);

require __DIR__ . '/sesja.php';
if (($_SESSION['loggedin'] ?? false) === true) {
    przekieruj('index.php');
}
$komunikat = $_SESSION['komunikat'] ?? '';
unset($_SESSION['komunikat']);
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lab 5 – Rejestracja</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="signin.css?v=2">
</head>
<body>
<main class="form-signup container mx-auto px-3" style="max-width: 486px">
    <header class="text-center mb-5">
        <svg class="text-primary" width="72" height="64" viewBox="0 0 72 64"
         fill="currentColor" aria-hidden="true">
      <circle cx="36" cy="18" r="13"/>
      <path d="M10 53c0-12 9-22 21-22h10c12 0 21 10 21 22v3a5 5 0 0 1-5 5H15a5 5 0 0 1-5-5z"/>
    </svg>
        <h1 class="h2 mt-3 mb-2">Rejestracja</h1>
        <p class="lead mb-0">Załóż konto, aby korzystać z portalu.</p>
    </header>

    <?php if ($komunikat !== ''): ?>
        <div class="alert alert-info" role="status"><?= tekst($komunikat) ?></div>
    <?php endif; ?>

    <form method="post" action="add.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= tekst(tokenFormularza()) ?>">

        <div class="mb-3">
            <label class="form-label" for="user">Login</label>
            <div class="input-group">
                <span class="input-group-text" aria-hidden="true">@</span>
                <input class="form-control" id="user" name="user" type="text"
                       maxlength="20" autocomplete="username" required>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label class="form-label" for="pass">Hasło</label>
                <input class="form-control" id="pass" name="pass" type="password"
                       autocomplete="new-password" minlength="8" required>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="pass2">Potwierdź hasło</label>
                <input class="form-control" id="pass2" name="pass2" type="password"
                       autocomplete="new-password" minlength="8" required>
            </div>
        </div>

        <div>
            <label class="form-label" for="avatar">Awatar (opcjonalnie)</label>
            <input class="form-control" id="avatar" name="avatar" type="file"
                   accept="image/jpeg,image/png" aria-describedby="avatar-help">
            <div class="form-text" id="avatar-help">
                PNG lub JPG do 1 MB. Bez pliku zostanie użyta domyślna ikona.
            </div>
        </div>

        <hr class="my-4">
        <button class="btn btn-primary btn-lg w-100" type="submit">Zarejestruj</button>
    </form>

    <p class="text-center mt-3 mb-0">Masz już konto? <a href="login.php">Zaloguj się</a></p>
</main>
</body>
</html>
