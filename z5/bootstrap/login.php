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
    <meta name="author" content="Filip Pezacki">
    <title>Lab 5 – Logowanie</title>

    <!-- Bootstrap core CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom styles for this template -->
    <link href="signin.css?v=2" rel="stylesheet">
  </head>
  <body class="text-center">
    
<main class="form-signin container mx-auto px-3" style="max-width: 330px">
  <form method="post" action="weryfikuj3.php">
    <input type="hidden" name="csrf" value="<?= tekst(tokenFormularza()) ?>">
    <svg class="text-primary mb-4" width="72" height="64" viewBox="0 0 72 64"
         fill="currentColor" aria-hidden="true">
      <circle cx="36" cy="18" r="13"/>
      <path d="M10 53c0-12 9-22 21-22h10c12 0 21 10 21 22v3a5 5 0 0 1-5 5H15a5 5 0 0 1-5-5z"/>
    </svg>
    <h1 class="h3 mb-3 fw-normal">Zaloguj się</h1>

    <?php if ($komunikat !== ''): ?>
      <div class="alert alert-info" role="status"><?= tekst($komunikat) ?></div>
    <?php endif; ?>

    <div class="form-floating text-start">
      <input type="text" class="form-control" id="floatingInput" name="user" placeholder="Login" maxlength="20" autocomplete="username" required>
      <label for="floatingInput">Login</label>
    </div>
    <div class="form-floating text-start">
      <input type="password" class="form-control" id="floatingPassword" name="pass" placeholder="Hasło" autocomplete="current-password" required>
      <label for="floatingPassword">Hasło</label>
    </div>

    <button class="w-100 btn btn-lg btn-primary" type="submit">Zaloguj</button>
  </form>
  <p class="mt-3 mb-0"><a href="rejestruj.php">Utwórz konto</a></p>
</main>

  </body>
</html>
