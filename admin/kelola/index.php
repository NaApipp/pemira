<?php
if (!defined('BASEPATH') || !isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

$action = (string)($_GET['action'] ?? '');
$target = $action === 'tambah' ? __DIR__ . '/add.php' : __DIR__ . '/list.php';

if (!is_file($target) || filesize($target) === 0) {
   echo '<div class="alert alert-danger" role="alert">File modul admin (<code>' . htmlspecialchars(basename($target)) . '</code>) belum terunggah lengkap di server. Silakan deploy ulang.</div>';
   return;
}

include $target;
