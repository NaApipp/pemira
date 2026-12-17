<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../include/sesi.php';
mulai_sesi();

if (isset($_SESSION['id_admin'])) {
   header('Location: ./dashboard.php');
   exit;
}

$loginError = '';
$lastUser   = '';

if (isset($_POST['submit'])) {
   require __DIR__ . '/../include/connection.php';
   require __DIR__ . '/../include/masuk.php';

   $user     = trim((string)($_POST['username'] ?? ''));
   $pass     = (string)($_POST['pass'] ?? '');
   $lastUser = $user;
   $ip       = (string)($_SERVER['REMOTE_ADDR'] ?? '');
   $aturan   = ['admin|' . $ip . '|' . strtolower($user) => [8, 600], 'admin|' . strtolower($user) => [60, 600]];
  
   if ($user === '' || $pass === '') {
      $loginError = 'Username dan password wajib diisi.';
   } elseif (terlalu_sering($con, $aturan)) {
      $loginError = 'Terlalu banyak percobaan. Tunggu 10 menit, lalu coba lagi.';
   } else {
      $log = $con->prepare("SELECT id_admin, fullname, password FROM t_admin WHERE username = ?");
      $log->bind_param('s', $user);
      $log->execute();
      $log->bind_result($id, $fullname, $password);
      $ada = $log->fetch();
      $log->close();

      if ($ada && password_verify($pass, $password)) {
         session_regenerate_id(true);
         $_SESSION['id_admin']    = $id;
         $_SESSION['user']        = $fullname;
         // Password bawaan atau terlalu pendek harus diganti dulu sebelum bisa bekerja
         $_SESSION['sandi_lemah'] = strlen($pass) < 8;

         header('Location: ./dashboard.php');
         exit;
      }
      catat_gagal($con, $aturan);
      $loginError = 'Username atau password salah.';
   }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Pemira Polifurneka — Admin Login</title>
  <meta content="width=device-width, initial-scale=1" name="viewport">
  <link rel="icon" type="image/webp" href="../assets/img/maskot/avatar.webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Sofia+Sans+Extra+Condensed:wght@800;900&family=Sofia+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="../assets/css/AdminLTE.min.css">
  <script>
    (() => {
      const saved = localStorage.getItem('pemira-theme');
      const theme = (saved === 'light' || saved === 'dark')
        ? saved
        : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>
  <link rel="stylesheet" href="../assets/css/admin-modern.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/admin-modern.css'); ?>">
</head>
<body class="hold-transition login-page">
<div class="adm-masuk">
<div class="adm-masuk__maskot" aria-hidden="true"><img src="../assets/img/maskot/penuh.webp" alt=""></div>
<div class="admin-login-card">
  <div class="admin-login-brand">
    <img src="../assets/img/logopemira.png" alt="">
    <div>
      <h1>Meja panitia</h1>
      <p>Pemira Polifurneka</p>
    </div>
  </div>

  <?php if ($loginError !== ''): ?>
    <div class="alert alert-danger" role="alert" style="border-radius: 10px; margin-bottom: 18px;">
      <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
      <?php echo htmlspecialchars($loginError); ?>
    </div>
  <?php endif; ?>

  <form action="" method="post">
    <div class="form-group">
      <label for="adm-username">Username</label>
      <input id="adm-username" type="text" class="form-control" placeholder="Masukkan username" name="username" value="<?php echo htmlspecialchars($lastUser); ?>" autocomplete="username" required autofocus>
    </div>

    <div class="form-group">
      <label for="adm-password">Password</label>
      <div class="pw-wrap">
        <input id="adm-password" type="password" class="form-control" placeholder="Masukkan password" name="pass" autocomplete="current-password" required>
        <button type="button" class="pw-toggle" data-pw-toggle aria-label="Lihat password">
          <i class="fa fa-eye" aria-hidden="true"></i>
        </button>
      </div>
    </div>

    <button type="submit" name="submit" value="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 20px;">
      Masuk
    </button>
  </form>

  <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--adm-border); display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
    <a href="../" style="color: var(--adm-text-muted); text-decoration: none;">
      <i class="fa fa-arrow-left" aria-hidden="true"></i> Halaman pemilih
    </a>
    <button type="button" class="btn btn-default btn-xs" data-admin-theme-toggle aria-label="Ganti tema warna">
      <i class="fa fa-moon-o" aria-hidden="true"></i>
    </button>
  </div>
</div>
</div>

<script src="../assets/js/jquery-2.2.3.min.js"></script>
<script src="../assets/js/bootstrap.min.js"></script>
<script src="../assets/js/admin-modern.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/admin-modern.js'); ?>"></script>
</body>
</html>
