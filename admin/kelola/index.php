<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

$action = (string)($_GET['action'] ?? '');
switch ($action) {
   case 'tambah':
      include('./kelola/add.php');
      break;
   default:
      include('./kelola/list.php');
      break;
}
