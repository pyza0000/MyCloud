<?php
declare(strict_types=1);

require_once __DIR__ . '/sesja.php';
wymagajLogowania();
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

$userId = (int) $currentUser['id'];
$isAdmin = strtolower((string) $currentUser['username']) === 'admin';

if ($isAdmin) {
    $stmt = $db->prepare('SELECT id, host, port FROM domeny ORDER BY host, port');
} else {
    $stmt = $db->prepare(
        'SELECT id, host, port FROM domeny WHERE user_id = ? ORDER BY host, port'
    );
    $stmt->bind_param('i', $userId);
}
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$komunikat = $_SESSION['komunikat'] ?? '';
unset($_SESSION['komunikat']);
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lab 5 – Usuwanie hosta</title>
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
        <div class="col-md-8 col-lg-7">
            <div class="card shadow-sm"><div class="card-body p-4">
                <h1 class="h3 mb-2">Usuń host z monitorowania</h1>
                <p class="text-secondary">Konto: <strong><?= htmlspecialchars((string) $currentUser['username'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                <?php if ($komunikat !== ''): ?>
                    <div class="alert alert-info"><?= htmlspecialchars((string) $komunikat, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if (!$services): ?>
                    <div class="alert alert-secondary">Nie ma hostów do usunięcia.</div>
                <?php else: ?>
                    <form method="post" action="kasuj2.php" onsubmit="return confirm('Czy na pewno usunąć wybraną usługę z monitorowania?');">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenFormularza(), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label for="service_id" class="form-label">Wybierz adres hosta i numer portu</label>
                            <select class="form-select" id="service_id" name="service_id" required>
                                <option value="">-- wybierz usługę --</option>
                                <?php foreach ($services as $service): ?>
                                    <option value="<?= (int) $service['id'] ?>">
                                        <?= htmlspecialchars((string) $service['host'], ENT_QUOTES, 'UTF-8') ?>:<?= (int) $service['port'] ?> (ID: <?= (int) $service['id'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-danger" type="submit">Usuń wybraną usługę</button>
                        <a class="btn btn-outline-secondary" href="index1.php">Anuluj</a>
                    </form>
                <?php endif; ?>
            </div></div>
        </div>
    </div>
</main>
</body>
</html>
