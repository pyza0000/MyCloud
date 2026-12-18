<?php
declare(strict_types=1);

require_once __DIR__ . '/sesja.php';
wymagajLogowania();
require_once __DIR__ . '/db.php';

$username = $_SESSION['username'] ?? '';
if (!is_string($username) || $username === '') {
    przekieruj('login.php');
}

$stmt = $db->prepare('SELECT id, username FROM users WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    przekieruj('login.php');
}

$komunikat = $_SESSION['komunikat'] ?? '';
unset($_SESSION['komunikat']);
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lab 5 – Dodawanie hosta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="index.php">Monitor usług</a>
        <a class="btn btn-outline-light btn-sm" href="index1.php">Powrót do monitorowania</a>
    </div>
</nav>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h3 mb-2">Dodaj host do monitorowania</h1>
                    <p class="text-secondary">Zalogowany użytkownik: <strong><?= htmlspecialchars((string)$user['username'], ENT_QUOTES, 'UTF-8') ?></strong></p>

                    <?php if ($komunikat !== ''): ?>
                        <div class="alert alert-info"><?= htmlspecialchars((string)$komunikat, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>

                    <form method="post" action="dodaj2.php">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormularza(), ENT_QUOTES, 'UTF-8') ?>">

                        <div class="mb-3">
                            <label for="host" class="form-label">Adres hosta lub IP</label>
                            <input class="form-control" id="host" name="host" type="text"
                                   maxlength="253" placeholder="np. example.com" required>
                        </div>

                        <div class="mb-3">
                            <label for="port" class="form-label">Numer portu</label>
                            <input class="form-control" id="port" name="port" type="number"
                                   min="1" max="65535" value="80" required>
                        </div>

                        <button class="btn btn-primary" type="submit">Dodaj do monitorowania</button>
                        <a class="btn btn-outline-secondary" href="index1.php">Anuluj</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
