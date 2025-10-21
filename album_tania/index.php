<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require __DIR__.'/guard.php';
require_auth();
$config = require __DIR__.'/config.php';
$BASE = '/album_tania';

$dirFs = __DIR__.'/assets';
$WEB   = $BASE.'/assets';

$imgs = array();
foreach (glob($dirFs.'/*.{jpg,jpeg,png,gif,bmp,webp,avif}', GLOB_BRACE) as $f) { $imgs[] = basename($f); }
sort($imgs);
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($config['site_name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= $BASE ?>/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg bg-body-tertiary shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="<?= $BASE ?>/index.php"><?= htmlspecialchars($config['site_name']) ?></a>
    <div class="ms-auto d-flex gap-2">
      <a class="btn btn-outline-success btn-sm" href="<?= $BASE ?>/upload.php">Enviar arquivos</a>
      <a class="btn btn-outline-secondary btn-sm" href="<?= $BASE ?>/logout.php">Sair</a>
    </div>
  </div>
</nav>

<main class="container py-4">
  <section class="mb-4 hero position-relative">
    <img src="<?= $BASE ?>/assets/cover.jpg" alt="Capa do Álbum">
    <div class="hero-overlay"></div>
    <div class="hero-text">
      <div>
        <h1 class="display-5 hero-title mb-2"><?= htmlspecialchars($config['site_name']) ?></h1>
        <p class="lead hero-sub">Folheie as páginas e assista ao vídeo final da turma</p>
      </div>
    </div>
  </section>

  <div class="flipbook-root">
    <div class="book mb-3 position-relative border rounded-4 overflow-hidden bg-white">
      <?php if (empty($imgs)): ?>
        <div class="d-flex align-items-center justify-content-center h-100">
          <div class="text-center p-4">
            <h5>Nenhuma foto encontrada.</h5>
            <p class="text-muted">Envie imagens para <code>assets/</code> (JPG/PNG/GIF/BMP/WEBP/AVIF) ou use o botão <em>Enviar arquivos</em>.</p>
          </div>
        </div>
      <?php else: ?>
        <?php
          // Capa
          $cover = array_shift($imgs);
          echo '<div class="page right">';
          echo '  <div class="side front"><img src="'.$WEB.'/'.rawurlencode($cover).'" alt="Capa"></div>';
          echo '  <div class="side back"><img src="'.$WEB.'/'.rawurlencode($cover).'" style="opacity:0" alt=""></div>';
          echo '</div>';

          // Se ímpar, completa com página em branco (null)
          if (count($imgs) % 2 === 1) { $imgs[] = null; }

          // Demais páginas
          $faces = array_chunk($imgs, 2);
          foreach ($faces as $i => $face) {
            $side  = ($i % 2 === 0) ? 'left' : 'right';
            $front = $face[0];
            $back  = $face[1];
            echo '<div class="page '.$side.'">';
            echo '  <div class="side front"><img src="'.$WEB.'/'.rawurlencode($front).'" alt="Foto"></div>';
            if ($back !== null) {
              echo '  <div class="side back"><img src="'.$WEB.'/'.rawurlencode($back).'" alt="Foto"></div>';
            } else {
              echo '  <div class="side back"><div style="width:100%;height:100%;background:#fafafa;"></div></div>';
            }
            echo '</div>';
          }
        ?>
      <?php endif; ?>
    </div>
    <div class="book-controls">
      <button class="btn btn-outline-secondary" data-action="prev">⟵ Página anterior</button>
      <button class="btn btn-primary" data-action="next">Próxima página ⟶</button>
    </div>
  </div>

  <hr class="my-5">

  <section class="video-wrapper">
    <h5 class="mb-3">Vídeo final da turma</h5>
    <?php
      $videoMp4  = file_exists($dirFs.'/video.mp4')  ? $WEB.'/video.mp4'  : '';
      $videoWebm = file_exists($dirFs.'/video.webm') ? $WEB.'/video.webm' : '';
      $videoOgv  = file_exists($dirFs.'/video.ogv')  ? $WEB.'/video.ogv'  : '';

      if (!$videoMp4 && !$videoWebm && !$videoOgv) {
        $cand = glob($dirFs.'/*.{mp4,webm,ogv}', GLOB_BRACE);
        if ($cand) {
          usort($cand, function($a, $b){ return filemtime($b) - filemtime($a); });
          $latest = basename($cand[0]);
          $ext = strtolower(pathinfo($latest, PATHINFO_EXTENSION));
          $src = $WEB.'/'.rawurlencode($latest);
          if     ($ext === 'mp4')  $videoMp4  = $src;
          elseif ($ext === 'webm') $videoWebm = $src;
          else                     $videoOgv  = $src;
        }
      }

      if ($videoMp4 || $videoWebm || $videoOgv):
    ?>
      <div class="ratio ratio-16x9">
        <video controls preload="metadata" style="width:100%;height:100%;display:block;">
          <?php if ($videoMp4):  ?><source src="<?= $videoMp4  ?>" type="video/mp4"><?php  endif; ?>
          <?php if ($videoWebm): ?><source src="<?= $videoWebm ?>" type="video/webm"><?php endif; ?>
          <?php if ($videoOgv):  ?><source src="<?= $videoOgv  ?>" type="video/ogg"><?php  endif; ?>
          Seu navegador não suporta vídeo HTML5.
        </video>
      </div>
    <?php elseif (!empty($config['fallback_video'])): ?>
      <div class="ratio ratio-16x9">
        <iframe
          src="<?= htmlspecialchars($config['fallback_video']) ?>"
          title="<?= htmlspecialchars($config['site_name']) ?> — Vídeo"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
          allowfullscreen
          referrerpolicy="strict-origin-when-cross-origin"></iframe>
      </div>
    <?php else: ?>
      <div class="alert alert-light border">Nenhum vídeo local encontrado. Envie um MP4/WEBM/OGV pela página de upload.</div>
    <?php endif; ?>
  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $BASE ?>/flip.js"></script>
</body>
</html>
