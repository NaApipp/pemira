<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

if (isset($_GET['action'])) {
   switch ($_GET['action']) {
      case 'tambah':
         include('./kandidat/add.php');
         break;

      case 'edit':
         include('./kandidat/edit.php');
         break;

      case 'view':
         include('./kandidat/view.php');
         break;

      case 'hapus':
         if (isset($_GET['id']) && csrf_cocok()) {
            $id = (int)$_GET['id'];

            $sql = $con->prepare("SELECT foto FROM t_kandidat WHERE id_kandidat = ?");
            $sql->bind_param('i', $id);
            $sql->execute();
            $sql->store_result();
            $sql->bind_result($f);
            if ($sql->fetch() && $f !== '') {
               $file = dirname(__DIR__, 2) . '/assets/img/kandidat/' . basename($f);
               if (is_file($file)) {
                  @unlink($file);
               }
            }
            $sql->close();

            $del = $con->prepare("DELETE FROM t_kandidat WHERE id_kandidat = ?");
            $del->bind_param('i', $id);
            $del->execute();
            $del->close();
            pesan('sukses', 'Kandidat sudah dihapus.');

            header('Location: ?page=kandidat');
            exit;
         } else {
            header('Location: ./');
            exit;
         }
         break;

      default:
         include('./kandidat/list.php');
         break;
   }
} else {
   include('./kandidat/list.php');
}
?>
