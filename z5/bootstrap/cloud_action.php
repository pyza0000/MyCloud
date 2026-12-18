<?php
declare(strict_types=1);
require __DIR__ . '/sesja.php';
wymagajLogowania();
sprawdzFormularz('cloud.php');

$user = (string)($_SESSION['username'] ?? '');
if (!preg_match('/\A[a-zA-Z0-9_]{1,20}\z/', $user)) { http_response_code(403); exit('Brak dostępu.'); }
$root = __DIR__ . '/storage/' . $user;
if (!is_dir($root) && !mkdir($root,0755,true) && !is_dir($root)) { http_response_code(500); exit('Nie można utworzyć katalogu.'); }
$dir = isset($_POST['dir']) && is_string($_POST['dir']) ? $_POST['dir'] : '';
if ($dir !== '' && !preg_match('/\A[a-zA-Z0-9_\- ]{1,80}\z/',$dir)) { http_response_code(400); exit('Nieprawidłowy katalog.'); }
$targetDir = $dir === '' ? $root : $root.'/'.$dir;
if (!is_dir($targetDir) || is_link($targetDir)) { http_response_code(404); exit('Katalog nie istnieje.'); }
$action = $_POST['action'] ?? '';
function backCloud(string $message, string $dir=''): never {
    $_SESSION['cloud_message'] = $message;
    header('Location: cloud.php'.($dir!==''?'?dir='.rawurlencode($dir):''),true,303); exit;
}
function removeTree(string $path): void {
    if (is_link($path)) return;
    if (is_dir($path)) {
        foreach (scandir($path) ?: [] as $child) {
            if ($child==='.' || $child==='..') continue;
            removeTree($path.'/'.$child);
        }
        rmdir($path);
    } elseif (is_file($path)) unlink($path);
}
if ($action === 'mkdir') {
    $folder = trim(is_string($_POST['folder'] ?? null) ? $_POST['folder'] : '');
    if (!preg_match('/\A[A-Za-z0-9_ -]{1,80}\z/',$folder)) { backCloud('Nazwa folderu zawiera niedozwolone znaki.'); }
    if (file_exists($root.'/'.$folder)) { backCloud('Folder o takiej nazwie już istnieje.'); }
    if (!mkdir($root.'/'.$folder,0755)) { backCloud('Nie udało się utworzyć folderu.'); }
    backCloud('Utworzono folder: '.$folder);
}
if ($action === 'upload') {
    $f = $_FILES['fileToUpload'] ?? null;
    if (!$f || !isset($f['error']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        backCloud('Nie udało się przesłać pliku. Sprawdź limit uploadu hostingu.',$dir);
    }
    $name = basename((string)$f['name']);
    $name = preg_replace('/[\x00-\x1F\/\\\\]/u','_', $name) ?? '';
    if ($name === '' || $name === '.' || $name === '..') { backCloud('Nieprawidłowa nazwa pliku.',$dir); }
    $dest = $targetDir.'/'.$name;
    if (file_exists($dest)) {
        $ext = pathinfo($name,PATHINFO_EXTENSION); $stem = pathinfo($name,PATHINFO_FILENAME);
        $name = $stem.'_'.date('Ymd_His').($ext!==''?'.'.$ext:''); $dest=$targetDir.'/'.$name;
    }
    if (!move_uploaded_file($f['tmp_name'],$dest)) { backCloud('Błąd zapisu pliku na serwerze.',$dir); }
    backCloud('Przesłano plik: '.$name,$dir);
}
if ($action === 'delete') {
    $name = is_string($_POST['name'] ?? null) ? $_POST['name'] : '';
    if ($name==='' || $name==='.' || $name==='..' || basename($name)!==$name || str_contains($name,'/') || str_contains($name,'\\')) {
        backCloud('Nieprawidłowa nazwa elementu.',$dir);
    }
    $path = $targetDir.'/'.$name;
    if (!file_exists($path) || is_link($path)) { backCloud('Element nie istnieje.',$dir); }
    removeTree($path);
    backCloud('Usunięto: '.$name,$dir);
}
http_response_code(400); echo 'Nieznana operacja.';
