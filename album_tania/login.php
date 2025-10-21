<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$config = require __DIR__.'/config.php';
$BASE = '/album_tania';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
  if (hash_equals($config['password'], $senha)) {
    $_SESSION['auth'] = true;
    header('Location: '.$BASE.'/index.php');
    exit;
  } else {
    $erro = 'Senha incorreta.';
  }
}
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar — <?= htmlspecialchars($config['site_name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title mb-3"><?= htmlspecialchars($config['site_name']) ?></h5>
          <?php if ($erro): ?><div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
          <form method="post">
            <div class="mb-3">
              <label class="form-label">Senha da turma</label>
              <input type="password" name="senha" class="form-control" required>
            </div>
            <div class="d-grid gap-2">
              <button class="btn btn-primary" type="submit">Entrar</button>
            </div>
          </form>
        </div>
      </div>
      <div class="text-center small text-muted mt-3">Edite o título/senha em <code>config.php</code>.</div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
