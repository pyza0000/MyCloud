<?php
declare(strict_types=1);
require __DIR__ . '/sesja.php';
wymagajLogowania();
$user = (string)($_SESSION['username'] ?? '');
if (!preg_match('/\A[a-zA-Z0-9_]{1,20}\z/',$user)) { http_response_code(403); exit; }
$dir = isset($_GET['dir']) && is_string($_GET['dir']) ? $_GET['dir'] : '';
$file = isset($_GET['file']) && is_string($_GET['file']) ? $_GET['file'] : '';
if (($dir!=='' && !preg_match('/\A[a-zA-Z0-9_\- ]{1,80}\z/',$dir)) || $file==='' || basename($file)!==$file || str_contains($file,'\\')) {
    http_response_code(400); exit('Nieprawidłowa ścieżka.');
}
$root = realpath(__DIR__.'/storage/'.$user);
$path = realpath(__DIR__.'/storage/'.$user.($dir!==''?'/'.$dir:'').'/'.$file);
if ($root===false || $path===false || !is_file($path) || is_link($path) || !str_starts_with($path,$root.DIRECTORY_SEPARATOR)) {
    http_response_code(404); exit('Nie znaleziono pliku.');
}
$mime = 'application/octet-stream';
if (function_exists('finfo_open')) {
    $fi = finfo_open(FILEINFO_MIME_TYPE);
    if ($fi) { $detected=finfo_file($fi,$path); if (is_string($detected)) $mime=$detected; finfo_close($fi); }
}
$inline = isset($_GET['inline']) && $_GET['inline']==='1' && (str_starts_with($mime,'image/') || str_starts_with($mime,'audio/') || str_starts_with($mime,'video/'));
header('Content-Type: '.$mime);
header('Content-Length: '.(string)filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: '.($inline?'inline':'attachment').'; filename="'.rawurlencode(basename($path)).'"');
readfile($path);
exit;
