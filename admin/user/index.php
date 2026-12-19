<?php
if (!isset($_SESSION['id_admin'])) {
   header('location: ../');
   exit;
}

if (isset($_GET['action'])) {
   switch ($_GET['action']) {
      case 'tambah':
         include __DIR__ . '/add.php';
         break;

      case 'edit':
         include __DIR__ . '/edit.php';
         break;

      case 'import':
         include __DIR__ . '/import.php';
         break;

      case 'riwayat':
         include __DIR__ . '/riwayat.php';
         break;

      case 'hapus':
         if (isset($_GET['id']) && csrf_cocok()) {
            $nis = trim((string)$_GET['id']);

            $sql = $con->prepare("DELETE FROM t_user WHERE id_user = ?");
            $sql->bind_param('s', $nis);
            $sql->execute();
            $sql->close();
            pesan('sukses', 'Mahasiswa sudah dihapus.');

            header('location: ?page=user');
            exit;
         } else {
            header('location: ./');
            exit;
         }
         break;

      default:
         include __DIR__ . '/list.php';
         break;
   }
} else {
   include __DIR__ . '/list.php';
}
