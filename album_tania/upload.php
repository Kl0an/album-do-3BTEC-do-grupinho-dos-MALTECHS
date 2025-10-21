<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require __DIR__.'/guard.php';
require_auth();
$config = require __DIR__.'/config.php';

$BASE = '/album_tania';

$dirFs = __DIR__.'/assets';
$dirWeb = $BASE.'/assets';

$mensagem = '';
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$erros = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['fotos'])) {
  $permitidos = array(
    'image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/bmp'=>'bmp','image/webp'=>'webp','image/avif'=>'avif',
    'video/mp4'=>'mp4','video/webm'=>'webm','video/ogg'=>'ogv'
  );
  $maxSize = 200 * 1024 * 1024;
  $total = count($_FILES['fotos']['name']);
  $ok = 0;

  for ($i=0; $i<$total; $i++) {
    $name = $_FILES['fotos']['name'][$i] ?? '';
    $tmp  = $_FILES['fotos']['tmp_name'][$i] ?? '';
    $err  = $_FILES['fotos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
    $size = $_FILES['fotos']['size'][$i] ?? 0;

    if ($err === UPLOAD_ERR_NO_FILE) { continue; }
    if ($err !== UPLOAD_ERR_OK) { $erros[] = $name.' — erro no upload ('.$err.').'; continue; }

    $finfo = @finfo_open(FILEINFO_MIME_TYPE);
    $type  = $finfo ? @finfo_file($finfo, $tmp) : @mime_content_type($tmp);
    if ($finfo) { @finfo_close($finfo); }

    if (!isset($permitidos[$type])) { $erros[] = $name.' — formato não permitido ('.$type.').'; continue; }
    if ($size > $maxSize) { $erros[] = $name.' — excede 200MB.'; continue; }

    $ext  = $permitidos[$type];
    $safe = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', pathinfo($name, PATHINFO_FILENAME));

    // >>> IMPORTANT: use '.' for concatenation (never '+')
    $dest = $dirFs.'/'.$safe.'-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.'.$ext;

    if (!is_dir($dirFs)) { @mkdir($dirFs, 0775, true); }
    if (@move_uploaded_file($tmp, $dest)) {
      $ok++;

      // Vídeos: renomeia para video.<ext> para evitar duplicação
      if (in_array($ext, array('mp4','webm','ogv'))) {
        $alias = $dirFs.'/video.'.$ext;
        @unlink($alias);
        @rename($dest, $alias);
        $dest = $alias;
      }
    } else {
      $erros[] = $name.' — não foi possível salvar.';
    }
  }

  if ($ok > 0) { $mensagem = '✅ '.$ok.' arquivo(s) enviado(s) com sucesso.'; }
  if (!empty($erros)) { $mensagem .= ($mensagem ? ' ' : '').'⚠️ Alguns arquivos falharam.'; }
}

// Listagem
$imgs = array();
foreach (glob($dirFs.'/*.{jpg,jpeg,png,gif,bmp,webp,avif}', GLOB_BRACE) as $f) { $imgs[] = basename($f); }
sort($imgs);

$vids = array();
foreach (glob($dirFs.'/*.{mp4,webm,ogv}', GLOB_BRACE) as $f) { $vids[] = basename($f); }
sort($vids);
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Enviar Arquivos — <?= htmlspecialchars($config['site_name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= $BASE ?>/style.css" rel="stylesheet">
<style>
.thumb{width:100%;height:160px;object-fit:cover;border-radius:.5rem;}
.dropzone{border:2px dashed rgba(0,0,0,.2);border-radius:.75rem;padding:1.25rem;background:#fafafa;text-align:center;}
.dropzone.dragover{background:#eef7ff;border-color:#7bb8ff;}
.badge-video{font-size:.75rem;}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-body-tertiary shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="<?= $BASE ?>/index.php"><?= htmlspecialchars($config['site_name']) ?></a>
    <div class="ms-auto d-flex gap-2">
      <a class="btn btn-outline-primary btn-sm" href="<?= $BASE ?>/index.php">Voltar ao Álbum</a>
      <a class="btn btn-outline-secondary btn-sm" href="<?= $BASE ?>/logout.php">Sair</a>
    </div>
  </div>
</nav>

<main class="container py-4">
  <h4 class="mb-3">Enviar imagens e vídeos</h4>

  <?php if ($mensagem): ?>
    <div class="alert alert-info"><?= htmlspecialchars($mensagem) ?></div>
  <?php endif; ?>
  <?php if (!empty($erros)): ?>
    <div class="alert alert-warning"><ul class="mb-0">
      <?php foreach($erros as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="mb-4">
    <div class="dropzone mb-3" id="dz">
      <p class="mb-1"><strong>Arraste e solte</strong> arquivos aqui, ou clique abaixo.</p>
      <p class="text-muted small mb-0">Imagens: JPG/JPEG/PNG/GIF/BMP/WEBP/AVIF • Vídeos: MP4/WEBM/OGV • Até 200MB por arquivo.</p>
    </div>
    <div class="mb-3">
      <input class="form-control" type="file" name="fotos[]" accept="image/*,video/*" multiple id="fileInput">
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary" type="submit">Enviar</button>
      <a class="btn btn-outline-secondary" href="<?= $BASE ?>/index.php">Cancelar</a>
    </div>
  </form>

  <h5 class="mb-2">Imagens (<?= count($imgs) ?>)</h5>
  <?php if (!$imgs): ?>
    <div class="alert alert-light border">Nenhuma imagem enviada ainda.</div>
  <?php else: ?>
    <div class="row g-3 mb-4">
      <?php foreach($imgs as $img): ?>
        <div class="col-6 col-md-3 col-lg-2">
          <img class="thumb" src="<?= $dirWeb.'/'.rawurlencode($img) ?>" alt="Imagem">
          <div class="small text-truncate mt-1"><?= htmlspecialchars($img) ?></div>
          <form method="post" action="<?= $BASE ?>/delete.php" class="mt-1" onsubmit="return confirm('Apagar este arquivo?');">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
            <input type="hidden" name="file" value="<?= htmlspecialchars($img) ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <h5 class="mb-2">Vídeos (<?= count($vids) ?>)</h5>
  <?php if (!$vids): ?>
    <div class="alert alert-light border">Nenhum vídeo enviado ainda.</div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach($vids as $v): ?>
        <div class="col-12 col-md-6 col-lg-4">
          <div class="border rounded-3 p-3 h-100">
            <div class="ratio ratio-16x9 mb-2">
              <video src="<?= $dirWeb.'/'.rawurlencode($v) ?>" controls preload="metadata" style="width:100%;height:100%;display:block;"></video>
            </div>
            <div class="d-flex align-items-center justify-content-between">
              <div class="small text-truncate"><?= htmlspecialchars($v) ?></div>
              <span class="badge text-bg-dark badge-video">vídeo</span>
            </div>
            <form method="post" action="<?= $BASE ?>/delete.php" class="mt-2" onsubmit="return confirm('Apagar este arquivo?');">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
              <input type="hidden" name="file" value="<?= htmlspecialchars($v) ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<script>
const dz=document.getElementById('dz'); const fi=document.getElementById('fileInput');
['dragenter','dragover'].forEach(evt=>dz.addEventListener(evt,e=>{e.preventDefault();e.stopPropagation();dz.classList.add('dragover');}));
['dragleave','drop'].forEach(evt=>dz.addEventListener(evt,e=>{e.preventDefault();e.stopPropagation();dz.classList.remove('dragover');}));
dz.addEventListener('drop',e=>{ if(e.dataTransfer&&e.dataTransfer.files){ fi.files=e.dataTransfer.files; }});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
