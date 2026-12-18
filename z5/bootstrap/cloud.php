<?php
declare(strict_types=1);
require __DIR__ . '/sesja.php';
wymagajLogowania();

$username = (string)($_SESSION['username'] ?? '');
if (!preg_match('/\A[a-zA-Z0-9_]{1,20}\z/', $username)) {
    http_response_code(403); exit('Nieprawidłowy login użytkownika.');
}
$storageRoot = __DIR__ . '/storage';
$home = $storageRoot . '/' . $username;
if (!is_dir($home) && !mkdir($home, 0755, true) && !is_dir($home)) {
    http_response_code(500); exit('Nie można utworzyć katalogu użytkownika.');
}
$current = isset($_GET['dir']) && is_string($_GET['dir']) ? $_GET['dir'] : '';
if ($current !== '' && !preg_match('/\A[a-zA-Z0-9_\- ]{1,80}\z/', $current)) {
    http_response_code(400); exit('Nieprawidłowa nazwa katalogu.');
}
$currentPath = $current === '' ? $home : $home . '/' . $current;
if (!is_dir($currentPath) || is_link($currentPath)) {
    http_response_code(404); exit('Katalog nie istnieje.');
}
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
$items = scandir($currentPath) ?: [];
$folders = []; $files = [];
foreach ($items as $item) {
    if ($item === '.' || $item === '..' || $item === '.htaccess' || $item === 'index.html') continue;
    $full = $currentPath . '/' . $item;
    if (is_link($full)) continue;
    if (is_dir($full)) $folders[] = $item;
    elseif (is_file($full)) $files[] = $item;
}
sort($folders, SORT_NATURAL | SORT_FLAG_CASE);
sort($files, SORT_NATURAL | SORT_FLAG_CASE);
$message = $_SESSION['cloud_message'] ?? '';
unset($_SESSION['cloud_message']);
?>
<!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>MyCloud – mój dysk</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#f5f7fb}.cloud-wrap{max-width:1050px}.file-row{background:#fff;border:1px solid #e6eaf0;border-radius:10px;padding:12px 15px;margin-bottom:9px}.file-icon{font-size:1.35rem;width:35px}.preview{max-width:180px;max-height:120px;object-fit:contain;border-radius:6px}.cloud-title{font-weight:700}
</style>
</head>
<body>
<?php require __DIR__ . '/header.php'; ?>
<main class="container cloud-wrap py-5">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div><h1 class="h2 cloud-title mb-1">MyCloud</h1><div class="text-secondary">Prywatny dysk użytkownika: <strong><?=h($username)?></strong></div></div>
  <a class="btn btn-outline-secondary" href="index.php">Powrót do menu</a>
 </div>
 <?php if ($message !== ''): ?><div class="alert alert-info"><?=h((string)$message)?></div><?php endif; ?>
 <div class="card shadow-sm mb-4"><div class="card-body">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
   <div><span class="text-secondary">Lokalizacja:</span> <strong> / <?=h($username)?><?= $current !== '' ? ' / '.h($current) : '' ?></strong></div>
   <?php if ($current !== ''): ?><a class="btn btn-sm btn-outline-primary" href="cloud.php">⬆ Poziom wyżej</a><?php endif; ?>
  </div>
  <hr>
  <div class="d-flex flex-wrap gap-2">
   <form method="post" action="cloud_action.php" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
    <input type="hidden" name="csrf" value="<?=h(tokenFormularza())?>">
    <input type="hidden" name="action" value="upload"><input type="hidden" name="dir" value="<?=h($current)?>">
    <input class="form-control" type="file" name="fileToUpload" required>
    <button class="btn btn-primary" type="submit">⬆ Prześlij plik</button>
   </form>
   <?php if ($current === ''): ?>
   <form method="post" action="cloud_action.php" class="d-flex gap-2">
    <input type="hidden" name="csrf" value="<?=h(tokenFormularza())?>">
    <input type="hidden" name="action" value="mkdir">
    <input class="form-control" name="folder" maxlength="80" placeholder="Nazwa nowego folderu" pattern="[A-Za-z0-9_ -]{1,80}" required>
    <button class="btn btn-success" type="submit">＋ Nowy folder</button>
   </form>
   <?php endif; ?>
  </div>
 </div></div>
 <h2 class="h5 mb-3">Foldery</h2>
 <?php if (!$folders): ?><p class="text-secondary">Brak podkatalogów.</p><?php endif; ?>
 <?php foreach ($folders as $folder): ?>
 <div class="file-row d-flex align-items-center justify-content-between gap-2">
  <div class="d-flex align-items-center gap-2"><span class="file-icon">📁</span><a class="fw-semibold text-decoration-none" href="cloud.php?dir=<?=rawurlencode($folder)?>"><?=h($folder)?></a></div>
  <form method="post" action="cloud_action.php" onsubmit="return confirm('Usunąć folder wraz z całą jego zawartością?')">
   <input type="hidden" name="csrf" value="<?=h(tokenFormularza())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="dir" value=""><input type="hidden" name="name" value="<?=h($folder)?>">
   <button class="btn btn-sm btn-outline-danger" type="submit">Usuń</button>
  </form>
 </div>
 <?php endforeach; ?>
 <h2 class="h5 mt-4 mb-3">Pliki</h2>
 <?php if (!$files): ?><p class="text-secondary">Brak plików w tym katalogu.</p><?php endif; ?>
 <?php foreach ($files as $file):
  $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
  $url = 'download.php?dir='.rawurlencode($current).'&file='.rawurlencode($file);
  $isImage = in_array($ext,['jpg','jpeg','png','gif','webp'],true);
  $isAudio = in_array($ext,['mp3','wav','ogg','m4a'],true);
  $isVideo = in_array($ext,['mp4','webm','ogv'],true);
  $size = filesize($currentPath.'/'.$file);
 ?>
 <div class="file-row d-flex flex-wrap align-items-center justify-content-between gap-3">
  <div class="d-flex align-items-center gap-3 flex-grow-1">
   <span class="file-icon"><?= $isImage?'🖼️':($isAudio?'🎵':($isVideo?'🎬':'📄')) ?></span>
   <div class="flex-grow-1">
    <a class="fw-semibold text-decoration-none" href="<?=h($url)?>"><?=h($file)?></a>
    <div class="small text-secondary"><?=number_format((float)$size/1024,1,',',' ')?> KB</div>
    <?php if ($isImage): ?><div class="mt-2"><a href="<?=h($url.'&inline=1')?>" target="_blank"><img class="preview" src="<?=h($url.'&inline=1')?>" alt="<?=h($file)?>"></a></div>
    <?php elseif ($isAudio): ?><audio class="d-block mt-2" controls preload="none" src="<?=h($url.'&inline=1')?>"></audio>
    <?php elseif ($isVideo): ?><video class="d-block mt-2" controls preload="none" style="max-width:260px;max-height:160px" src="<?=h($url.'&inline=1')?>"></video><?php endif; ?>
   </div>
  </div>
  <div class="d-flex gap-2">
   <a class="btn btn-sm btn-outline-primary" href="<?=h($url)?>">Pobierz</a>
   <form method="post" action="cloud_action.php" onsubmit="return confirm('Usunąć ten plik?')">
    <input type="hidden" name="csrf" value="<?=h(tokenFormularza())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="dir" value="<?=h($current)?>"><input type="hidden" name="name" value="<?=h($file)?>">
    <button class="btn btn-sm btn-outline-danger" type="submit">Usuń</button>
   </form>
  </div>
 </div>
 <?php endforeach; ?>
 <div class="small text-secondary mt-4">Każdy użytkownik widzi wyłącznie pliki zapisane w swoim katalogu macierzystym.</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
