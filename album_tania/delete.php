<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require __DIR__.'/guard.php';
require_auth();
$BASE = '/album_tania';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('HTTP/1.1 405 Method Not Allowed'); echo 'Método não permit
ido.'; exit; }
if (!isset($_SESSION['csrf']) || !isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) { header('Location: '.$BASE.'/upload.php?msg=csrf'); exit; }
$file = isset($_POST['file']) ? $_POST['file'] : ''; if (!$file || strpos($file,'/')!==false || strpos($file,'\\')!==false) { header('Location: '.$BASE.'/upload.php?msg=nome'); exit; }
$dirFs = __DIR__.'/assets'; $path = $dirFs.'/'.$file; $allowed = array('jpg','jpeg','png','gif','bmp','webp','avif','mp4','webm','ogv');
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)); if (!in_array($ext, $allowed)) { header('Location: '.$BASE.'/upload.php?msg=ext'); exit; }
$realDir = realpath($dirFs); $realFile = realpath($path); if (!$realFile || strpos($realFile,$realDir)!==0) { header('Location: '.$BASE.'/upload.php?msg=path'); exit; }
@unlink($realFile); header('Location: '.$BASE.'/upload.php?apagado=1'); exit;
