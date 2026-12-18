<?php
declare(strict_types=1);
require_once __DIR__ . '/sesja.php';
wymagajLogowania();
require_once __DIR__ . '/db.php';

$username = $_SESSION['username'] ?? '';
if (!is_string($username) || strtolower($username) !== 'admin') {
    http_response_code(403);
    exit('Ta funkcja jest dostępna wyłącznie dla administratora.');
}
$adminStmt = $db->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
$adminStmt->bind_param('s', $username); $adminStmt->execute();
$admin = $adminStmt->get_result()->fetch_assoc(); $adminStmt->close();
if (!$admin) przekieruj('login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sprawdzFormularz('staff.php');
    $host = strtolower(trim(pole('host')));
    $port = filter_var(pole('port'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>65535]]);
    $workerId = filter_var(pole('worker_id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $validHost = filter_var($host, FILTER_VALIDATE_IP) || (strlen($host)<=253 && preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*\z/i',$host));
    if (!$validHost || $port === false || $workerId === false) {
        $_SESSION['komunikat']='Uzupełnij poprawny host, port i pracownika.'; przekieruj('staff.php');
    }
    $check = $db->prepare('SELECT id FROM users WHERE id=? AND worker=1 LIMIT 1');
    $check->bind_param('i',$workerId); $check->execute(); $worker=$check->get_result()->fetch_assoc(); $check->close();
    if (!$worker) { $_SESSION['komunikat']='Wybrany użytkownik nie jest oznaczony jako pracownik.'; przekieruj('staff.php'); }
    $ownerId=(int)$admin['id'];
    $insert=$db->prepare('INSERT INTO domeny (host,port,user_id,errors,failure,total_errors,worker_id) VALUES (?,?,?,0,NULL,0,?)');
    $insert->bind_param('siii',$host,$port,$ownerId,$workerId); $insert->execute(); $insert->close();
    $_SESSION['komunikat']='Host został dodany i przypisany do wybranego pracownika.'; przekieruj('staff.php');
}
$workers=$db->query('SELECT id,username FROM users WHERE worker=1 ORDER BY username')->fetch_all(MYSQLI_ASSOC);
$komunikat=$_SESSION['komunikat']??''; unset($_SESSION['komunikat']);
function staff_h(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lab 5 – Przydzielanie hostów</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light"><nav class="navbar navbar-dark bg-primary"><div class="container"><a class="navbar-brand" href="index1.php">Monitor usług</a><a class="btn btn-outline-light btn-sm" href="index1.php">Powrót</a></div></nav><main class="container py-4"><div class="row justify-content-center"><div class="col-lg-7"><div class="card shadow-sm"><div class="card-body p-4"><h1 class="h3">Dodawanie hosta i przydział pracownika</h1><p class="text-secondary">Lista zawiera wyłącznie użytkowników, dla których kolumna <code>worker</code> ma wartość 1.</p><?php if($komunikat!==''):?><div class="alert alert-info"><?=staff_h((string)$komunikat)?></div><?php endif;?><?php if(!$workers):?><div class="alert alert-warning">W tabeli users nie ma jeszcze użytkowników oznaczonych jako pracownicy (worker = 1). Nie zmieniam danych automatycznie.</div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=staff_h(tokenFormularza())?>"><div class="mb-3"><label class="form-label" for="host">Adres hosta</label><input class="form-control" id="host" name="host" maxlength="253" placeholder="np. example.com" required></div><div class="mb-3"><label class="form-label" for="port">Port</label><input class="form-control" id="port" name="port" type="number" min="1" max="65535" value="443" required></div><div class="mb-3"><label class="form-label" for="worker_id">Pracownik odpowiedzialny</label><select class="form-select" id="worker_id" name="worker_id" required <?= !$workers?'disabled':''?>><option value="">-- wybierz pracownika --</option><?php foreach($workers as $w):?><option value="<?= (int)$w['id']?>"><?=staff_h((string)$w['username'])?></option><?php endforeach;?></select></div><button class="btn btn-primary" type="submit" <?= !$workers?'disabled':''?>>Dodaj i przypisz</button><a class="btn btn-outline-secondary" href="index1.php">Anuluj</a></form></div></div></div></div></main></body></html>
