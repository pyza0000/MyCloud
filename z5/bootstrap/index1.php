<?php
declare(strict_types=1);

require_once __DIR__ . '/sesja.php';
wymagajLogowania();
require_once __DIR__ . '/db.php';

date_default_timezone_set('Europe/Warsaw');
$username = $_SESSION['username'] ?? '';
if (!is_string($username) || $username === '') {
    przekieruj('login.php');
}

$stmtUser = $db->prepare('SELECT id, username, worker FROM users WHERE username = ? LIMIT 1');
$stmtUser->bind_param('s', $username);
$stmtUser->execute();
$currentUser = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();
if (!$currentUser) {
    $_SESSION = [];
    session_destroy();
    przekieruj('login.php');
}

$userId = (int)$currentUser['id'];
$isAdmin = strtolower((string)$currentUser['username']) === 'admin';
$_SESSION['user_id'] = $userId;
$_SESSION['worker'] = (int)$currentUser['worker'];
$_SESSION['is_admin'] = $isAdmin;

$sql = $isAdmin
    ? 'SELECT d.id, d.host, d.port, d.errors, d.failure, d.total_errors, d.worker_id, u.username AS worker_name FROM domeny d LEFT JOIN users u ON u.id=d.worker_id ORDER BY d.id'
    : 'SELECT d.id, d.host, d.port, d.errors, d.failure, d.total_errors, d.worker_id, u.username AS worker_name FROM domeny d LEFT JOIN users u ON u.id=d.worker_id WHERE d.user_id=? ORDER BY d.id';
$stmt = $db->prepare($sql);
if (!$isAdmin) $stmt->bind_param('i', $userId);
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function duration(int $seconds): string {
    $seconds = max(0, $seconds);
    return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
}

$updateFailure = $db->prepare('UPDATE domeny SET errors=errors+1, total_errors=total_errors+1, failure=COALESCE(failure, ?) WHERE id=?');
$updateSuccess = $db->prepare('UPDATE domeny SET errors=0, failure=NULL WHERE id=?');
$checkedAt = date('d.m.Y H:i:s');

foreach ($services as &$service) {
    $host = trim((string)$service['host']);
    $port = (int)$service['port'];
    $online = false;
    $errorText = '';

    if ($host === '' || $port < 1 || $port > 65535) {
        $errorText = 'Nieprawidłowy host lub port';
    } elseif (preg_match('/\.invalid\.?$/i', $host)) {
        $errorText = 'Domena testowa .invalid – host niedostępny';
    } else {
        $lastErrno = 0; $lastErrstr = '';
        // Dla HTTP/HTTPS sprawdzamy również odpowiedź serwera WWW.
        // Dzięki temu można odróżnić poprawną stronę od odpowiedzi 403/404.
        if ($port === 80 || $port === 443) {
            $scheme = $port === 443 ? 'tls' : 'tcp';
            $context = $port === 443 ? stream_context_create(['ssl' => [
                'verify_peer' => true, 'verify_peer_name' => true,
                'peer_name' => $host, 'SNI_enabled' => true
            ]]) : null;
            $target = $scheme . '://' . $host . ':' . $port;
            $socket = @stream_socket_client($target, $lastErrno, $lastErrstr, 3, STREAM_CLIENT_CONNECT, $context);
            if ($socket !== false) {
                stream_set_timeout($socket, 3);
                $requestHost = preg_match('/^[0-9.]+$/', $host) ? $host : $host;
                fwrite($socket, "GET / HTTP/1.1\r\nHost: {$requestHost}\r\nConnection: close\r\nUser-Agent: Z4-Monitor/1.0\r\n\r\n");
                $statusLine = fgets($socket, 512);
                fclose($socket);
                if (is_string($statusLine) && preg_match('/^HTTP\/\d(?:\.\d)?\s+(\d{3})/', $statusLine, $match)) {
                    $httpCode = (int)$match[1];
                    $online = $httpCode >= 200 && $httpCode < 400;
                    if (!$online) $errorText = 'Serwer WWW zwrócił HTTP ' . $httpCode;
                } else {
                    $errorText = 'Brak prawidłowej odpowiedzi HTTP';
                }
            } else {
                $errorText = trim($lastErrstr) !== '' ? $lastErrstr . ' (' . $lastErrno . ')' : 'Brak połączenia (' . $lastErrno . ')';
            }
        } else {
            $socket = @fsockopen($host, $port, $lastErrno, $lastErrstr, 3);
            if ($socket !== false) { $online = true; fclose($socket); }
            else $errorText = trim($lastErrstr) !== '' ? $lastErrstr . ' (' . $lastErrno . ')' : 'Brak połączenia (' . $lastErrno . ')';
        }
    }

    if ($online) {
        $id = (int)$service['id'];
        $updateSuccess->bind_param('i', $id); $updateSuccess->execute();
        $service['errors'] = 0; $service['failure'] = null;
        $service['status'] = 'OK'; $service['errorText'] = '';
        $service['failureAge'] = 0; $service['downtime'] = '00:00:00';
    } else {
        $now = date('Y-m-d H:i:s'); $id = (int)$service['id'];
        $updateFailure->bind_param('si', $now, $id); $updateFailure->execute();
        $service['errors'] = (int)$service['errors'] + 1;
        $service['total_errors'] = (int)$service['total_errors'] + 1;
        if (empty($service['failure'])) $service['failure'] = $now;
        $start = strtotime((string)$service['failure']);
        $age = $start === false ? 0 : max(0, time() - $start);
        $service['status'] = 'Awaria'; $service['errorText'] = $errorText;
        $service['failureAge'] = $age; $service['downtime'] = duration($age);
    }
    // Zgodnie z instrukcją: liczba nieudanych kontroli × interwał 10 sekund.
    $service['totalDowntime'] = duration((int)$service['total_errors'] * 10);
}
unset($service);
$updateFailure->close(); $updateSuccess->close();

$komunikat = $_SESSION['komunikat'] ?? '';
unset($_SESSION['komunikat']);
$hasLongFailure = false;
foreach ($services as $s) if (($s['status'] ?? '') === 'Awaria' && (int)$s['failureAge'] > 40) $hasLongFailure = true;
?>
<!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="refresh" content="10"><title>Lab 5 – Monitorowanie usług sieciowych</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="monitor.css?v=2" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-primary"><div class="container">
<a class="navbar-brand" href="index.php">Monitor usług</a>
<div class="d-flex align-items-center gap-3 text-white"><span>Konto: <strong><?=h((string)$currentUser['username'])?></strong><?= $isAdmin ? ' · Administrator' : '' ?></span><a class="btn btn-outline-light btn-sm" href="index.php">Powrót do menu</a></div>
</div></nav>
<main class="container py-4">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h3 mb-1">Monitorowanie usług sieciowych</h1><div class="text-secondary small">Ostatnie sprawdzenie: <?=h($checkedAt)?> · odświeżanie co 10 sekund</div></div><span class="badge text-bg-secondary">Monitorowanych usług: <?=count($services)?></span></div>
<?php if ($komunikat !== ''): ?><div class="alert alert-info"><?=h((string)$komunikat)?></div><?php endif; ?>
<div class="d-flex flex-wrap gap-2 mb-3"><a class="btn btn-primary" href="dodaj1.php">Dodaj host</a><a class="btn btn-danger" href="kasuj1.php">Usuń host</a><a class="btn btn-outline-secondary" href="index.php">Menu główne</a><?php if ($isAdmin): ?><a class="btn btn-outline-primary" href="staff.php">Przydziel host pracownikowi</a><?php endif; ?></div>
<div class="d-flex flex-wrap align-items-center gap-3 mb-3 sound-panel"><strong>Alarm dźwiękowy:</strong><label class="form-check-label"><input class="form-check-input" type="checkbox" id="soundEnabled" checked> Włączony</label><label for="soundType" class="form-label mb-0">Rodzaj:</label><select class="form-select form-select-sm" id="soundType" style="width:auto"><option value="alarm1">Alarm 1</option><option value="alarm2">Alarm 2</option><option value="alarm3">Alarm 3</option></select><button class="btn btn-sm btn-outline-primary" id="soundTest" type="button">Test dźwięku</button><span class="small text-secondary" id="soundHint">Dźwięk uruchamia się przy awarii trwającej ponad 40 sekund.</span></div>
<?php if (!$services): ?><div class="alert alert-info">Nie masz jeszcze żadnych hostów przypisanych do monitorowania.</div><?php else: ?>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-striped table-hover align-middle mb-0"><thead class="table-dark"><tr><th>ID</th><th>Host</th><th>Port</th><th>Stan</th><th>Kolejne błędy</th><th>Początek awarii</th><th>Czas bieżącej awarii</th><th>Łączny czas niedostępności</th><?php if ($isAdmin): ?><th>Pracownik</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($services as $s): $failed = $s['status'] === 'Awaria'; $age = (int)$s['failureAge']; $level = !$failed ? 'ok' : ($age > 20 ? 'critical' : 'warning'); ?>
<tr>
<td><?= (int)$s['id'] ?></td>
<td class="fw-semibold"><span class="service-icon <?= $level ?>"><img src="media/icons/<?= !$failed ? 'service-ok.svg' : ($age > 20 ? 'service-error-urgent.svg' : 'service-error.svg') ?>" alt=""></span><?=h((string)$s['host'])?><?php if ($failed): ?><div class="small text-secondary"><?=h((string)$s['errorText'])?></div><?php endif; ?></td>
<td><?= (int)$s['port'] ?></td>
<td><?php if (!$failed): ?><span class="badge text-bg-success">OK</span><?php elseif ($age > 20): ?><span class="badge text-bg-danger <?= $age > 20 ? 'pulse-badge' : '' ?>">Awaria</span><?php else: ?><span class="badge text-bg-danger">Awaria</span><?php endif; ?></td>
<td><?= (int)$s['errors'] ?></td>
<td><?= !empty($s['failure']) ? h(date('d.m.Y H:i:s', strtotime((string)$s['failure']))) : '—' ?></td>
<td><?=h((string)$s['downtime'])?></td><td><?=h((string)$s['totalDowntime'])?></td>
<?php if ($isAdmin): ?><td><?=h((string)($s['worker_name'] ?? '—') ?: '—')?></td><?php endif; ?>
</tr><?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
<div class="alert alert-secondary mt-3 mb-0"><strong>Informacja:</strong> licznik kolejnych błędów zeruje się po odzyskaniu połączenia. Łączna liczba błędów nie jest zerowana. Łączny czas niedostępności jest szacowany według interwału odświeżania 10 sekund, zgodnie z instrukcją.</div>
</main>
<?php require_once __DIR__ . '/footer.php'; ?>
<audio id="alarmAudio" preload="auto"></audio>
<script>window.MONITOR_LONG_FAILURE = <?= $hasLongFailure ? 'true' : 'false' ?>;</script>
<script src="monitor.js?v=2"></script>
</body></html>
