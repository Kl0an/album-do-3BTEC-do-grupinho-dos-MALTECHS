<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$BASE = '/album_tania';

function require_auth() {
  global $BASE;
  if (empty($_SESSION['auth'])) {
    header('Location: '.$BASE.'/login.php');
    exit;
  }
}
