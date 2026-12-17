<?php
if (!isset($_SESSION['id_admin'])) {
   header('location: ../');
   exit;
}

if (isset($_GET['action'])) {

   switch ($_GET['action']) {
      case 'tambah':
         include('./user/add.php');
         break;

      case 'edit':
         include('./user/edit.php');
         break;

      case 'tanggal':
         include('./user/tanggal.php');
         break;

      case 'riwayat':
         include('./user/riwayat.php');
         break;

      case 'hapus':

         if (isset($_GET['id']) && csrf_cocok()) {

            $nis   = strip_tags(mysqli_real_escape_string($con, $_GET['id']));

            $sql   = $con->prepare("DELETE FROM t_user WHERE id_user = ?");
            $sql->bind_param('s', $nis);
            $sql->execute();
            pesan('sukses', 'Mahasiswa sudah dihapus.');

            header('location: ?page=user');
            exit;

         } else {

            header('location: ./');
            exit;

         }

         break;
      default:
         include('./user/list.php');
         break;
   }

} else {

   include('./user/list.php');

}
?>
