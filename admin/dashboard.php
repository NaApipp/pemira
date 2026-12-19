<?php
ob_start();
define('BASEPATH', dirname(__FILE__));
require __DIR__ . '/../include/sesi.php';
mulai_sesi();

if (!isset($_SESSION['id_admin'])) {
   header('Location: ./');
   exit;
}

include('../include/connection.php');
require_once __DIR__ . '/../include/organisasi.php';

$currentPage = $_GET['page'] ?? '';

// Sesi dari sebelum pemeriksaan ini ada: cek sekali apakah masih memakai password bawaan
if (!isset($_SESSION['sandi_lemah'])) {
   $cek = $con->prepare("SELECT password FROM t_admin WHERE id_admin = ?");
   $cek->bind_param('i', $_SESSION['id_admin']);
   $cek->execute();
   $cek->bind_result($hashAdmin);
   $cek->fetch();
   $cek->close();
   $_SESSION['sandi_lemah'] = password_verify('admin', (string)$hashAdmin);
}
if ($_SESSION['sandi_lemah'] && !in_array($currentPage, ['change_password', 'logout'], true)) {
   pindah('?page=change_password');
}

// Semua perubahan data wajib lewat formulir dari meja panitia ini
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_cocok()) {
   pesan('gagal', 'Permintaan kedaluwarsa dan tidak diproses. Coba lagi.');
   pindah('?page=' . urlencode((string)$currentPage));
}
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Meja panitia, Pemira Polifurneka</title>
    <meta content="width=device-width, initial-scale=1" name="viewport">
    <link rel="icon" type="image/webp" href="../assets/img/maskot/avatar.webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sofia+Sans+Extra+Condensed:wght@800;900&family=Sofia+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assets/css/AdminLTE.min.css">
    <link rel="stylesheet" href="../assets/css/skins/_all-skins.min.css">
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
  <body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">

      <header class="main-header">
        <a href="./dashboard.php" class="logo">
          <span class="logo-mini"><img src="../assets/img/maskot/avatar.webp" alt="Pemira"></span>
          <span class="logo-lg"><img src="../assets/img/maskot/avatar.webp" alt=""> Meja panitia</span>
        </a>

        <nav class="navbar navbar-static-top">
          <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
            <span class="sr-only">Toggle navigation</span>
          </a>

          <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">
              <li>
                <a href="../" target="_blank" rel="noopener" title="Buka Portal Pemilih">
                  <i class="fa fa-external-link"></i> <span class="hidden-xs">Halaman pemilih</span>
                </a>
              </li>
              <li>
                <a href="#" data-admin-theme-toggle title="Ganti tema warna">
                  <i class="fa fa-moon-o"></i>
                </a>
              </li>
              <li class="dropdown">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                  <i class="fa fa-user"></i>
                  <span class="hidden-xs"> <?php echo htmlspecialchars($_SESSION['user'] ?? 'Administrator'); ?></span>
                  &nbsp;<i class="fa fa-caret-down"></i>
                </a>
                <ul class="dropdown-menu">
                  <li><a href="?page=edit_profil"><i class="fa fa-pencil"></i> Edit Profil</a></li>
                  <li><a href="?page=change_password"><i class="fa fa-key"></i> Ganti Password</a></li>
                  <li role="separator" class="divider"></li>
                  <li><a href="?page=logout" data-yakin="Keluar dari meja panitia?" data-yakin-teks="Kamu perlu login lagi untuk masuk." data-yakin-tombol="Keluar"><i class="fa fa-sign-out"></i> Keluar</a></li>
                </ul>
              </li>
            </ul>
          </div>
        </nav>
      </header>

      <aside class="main-sidebar">
        <section class="sidebar">
          <ul class="sidebar-menu">
            <li <?php if ($currentPage === '') { echo 'class="active"'; } ?>>
              <a href="./dashboard.php"><i class="fa fa-dashboard"></i> <span>Pantauan</span></a>
            </li>
            <li <?php if ($currentPage === 'user') { echo 'class="active"'; } ?>>
              <a href="?page=user"><i class="fa fa-users"></i> <span>Pemilih</span></a>
            </li>
            <li <?php if ($currentPage === 'kandidat') { echo 'class="active"'; } ?>>
              <a href="?page=kandidat"><i class="fa fa-user"></i> <span>Kandidat</span></a>
            </li>
            <li <?php if ($currentPage === 'perolehan') { echo 'class="active"'; } ?>>
              <a href="?page=perolehan"><i class="fa fa-bar-chart"></i> <span>Perolehan suara</span></a>
            </li>
            <li <?php if ($currentPage === 'admin') { echo 'class="active"'; } ?>>
              <a href="?page=admin"><i class="fa fa-shield"></i> <span>Admin</span></a>
            </li>
          </ul>
        </section>
      </aside>

      <div class="content-wrapper">
        <div class="modal fade" id="modalYakin" tabindex="-1" role="dialog" aria-labelledby="modalYakinJudul" aria-hidden="true">
          <div class="modal-dialog modal-sm">
            <form method="post" action="" class="modal-content yakin" data-yakin-form>
              <?php echo input_csrf(); ?>
              <img src="../assets/img/maskot/avatar.webp" alt="" width="96" height="96">
              <h4 id="modalYakinJudul" data-yakin-judul></h4>
              <p data-yakin-isi></p>
              <button type="submit" class="btn btn-danger btn-block" data-yakin-ok></button>
              <button type="button" class="btn btn-default btn-block" data-dismiss="modal">Batal</button>
            </form>
          </div>
        </div>

        <section class="content">
          <div class="row">
            <div class="col-md-12">
              <div class="box box-success">
                <?php if ($_SESSION['sandi_lemah']): ?>
                  <div class="alert alert-danger" role="alert">Password ini terlalu mudah ditebak. Ganti dulu, baru menu lain bisa dibuka.</div>
                <?php endif; ?>
                <?php
                // Ditaruh di penampung dulu, supaya pesan dari halaman yang berpindah tidak hilang
                ob_start();
                try {
                  switch ($currentPage) {
                    case 'user':
                      include __DIR__ . '/user/index.php';
                      break;
                    case 'kandidat':
                      include __DIR__ . '/kandidat/index.php';
                      break;
                    case 'perolehan':
                      include __DIR__ . '/perolehan.php';
                      break;
                    case 'admin':
                      $kelolaFile = __DIR__ . '/kelola/index.php';
                      if (!is_file($kelolaFile) || filesize($kelolaFile) === 0) {
                        echo '<div class="alert alert-danger" role="alert">File modul kelola admin belum terunggah di server.</div>';
                      } else {
                        include $kelolaFile;
                      }
                      break;
                    case 'edit_profil':
                      include __DIR__ . '/edit.php';
                      break;
                    case 'change_password':
                      include __DIR__ . '/pass.php';
                      break;
                    case 'logout':
                      unset($_SESSION['id_admin'], $_SESSION['user'], $_SESSION['csrf_admin'], $_SESSION['sandi_lemah']);
                      session_regenerate_id(true);
                      header('Location: ./');
                      exit;
                    default:
                      include __DIR__ . '/welcome.php';
                      break;
                  }
                } catch (Throwable $err) {
                  error_log('Dashboard page error (' . $currentPage . '): ' . $err->getMessage());
                  echo '<div class="alert alert-danger" role="alert">Terjadi kesalahan saat memuat halaman ini: ' . htmlspecialchars($err->getMessage()) . '</div>';
                }
                $isiHalaman = ob_get_clean();
                if (!empty($_SESSION['pesan'])) {
                   $sukses = $_SESSION['pesan']['jenis'] === 'sukses';
                   echo '<div class="alert tanpa-cetak ' . ($sukses ? 'alert-sukses' : 'alert-danger') . '" role="' . ($sukses ? 'status' : 'alert') . '">' . htmlspecialchars($_SESSION['pesan']['teks']) . '</div>';
                   unset($_SESSION['pesan']);
                }
                echo $isiHalaman;
                ?>
              </div>
            </div>
          </div>
        </section>
      </div>

      <footer class="main-footer">
        Pemira Polifurneka, <?php echo date('Y'); ?>
      </footer>
    </div>

    <script src="../assets/js/jquery-2.2.3.min.js"></script>
    <script src="../assets/js/bootstrap.min.js"></script>
    <script src="../assets/js/app.min.js"></script>
    <script src="../assets/js/admin-modern.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/admin-modern.js'); ?>"></script>

    <?php if ($currentPage === 'perolehan') { ?>
    <script type="text/javascript" src="../assets/js/chart-bundle.js"></script>
    <script type="text/javascript" src="../assets/js/utils.js"></script>
    <script type="text/javascript" src="../assets/js/FileSaver.min.js"></script>
    <script type="text/javascript" src="../assets/js/canvas-toBlob.js"></script>
    <?php } ?>

    <script type="text/javascript">
    <?php if ($currentPage === 'kandidat') { ?>
      function loadKandidat(periodeVal, orgVal) {
        $.ajax({
          url: 'ajax.php',
          method: 'POST',
          data: { periode: periodeVal || '', org: orgVal || '' },
          success: function(data) {
            $('#data').html(data);
          }
        });
      }

      $(document).ready(function() {
        loadKandidat($('#periode').val(), $('#org-filter').val());
        $('#periode, #org-filter').change(function() {
          loadKandidat($('#periode').val(), $('#org-filter').val());
        });
      });
    <?php } ?>

    <?php if ($currentPage === 'perolehan') {
      $defaultPeriode  = periode_aktif();
      $selectedPeriode = isset($_GET['periode']) && $_GET['periode'] !== '' ? $_GET['periode'] : $defaultPeriode;
      $selectedOrg     = strtolower(trim((string)($_GET['org'] ?? 'bem')));
      if (!org_valid($selectedOrg)) {
        $selectedOrg = 'bem';
      }
      $selectedOrgNama = org_info($selectedOrg)['nama'];

      $chartLabels = [];
      $chartValues = [];
      try {
        $kan = @$con->prepare("SELECT nama_calon, suara FROM t_kandidat WHERE periode = ? AND kandidat_for = ? ORDER BY id_kandidat ASC");
        if ($kan) {
          $kan->bind_param('ss', $selectedPeriode, $selectedOrg);
          $kan->execute();
          $kan->bind_result($cNama, $cSuara);
          while ($kan->fetch()) {
            $chartLabels[] = $cNama;
            $chartValues[] = (int)$cSuara;
          }
          $kan->close();
        }
      } catch (Throwable $e) {
        $chartLabels = [];
        $chartValues = [];
      }
      $palette = ['#4F68B8', '#F2B200', '#1B8A7A', '#C2522D', '#8A8FB5', '#A63D6F', '#2F448F'];
      $bgColors = [];
      foreach ($chartLabels as $i => $_) {
        $bgColors[] = $palette[$i % count($palette)];
      }
    ?>
      var pemiraLabels = <?php echo json_encode($chartLabels); ?>;
      var pemiraData   = <?php echo json_encode($chartValues); ?>;
      var pemiraColors = <?php echo json_encode($bgColors); ?>;
      var activeChartType = 'bar';
      var activeChart = null;

      function buildChart(type) {
        var canvasEl = document.getElementById('canvas');
        if (!canvasEl || pemiraLabels.length === 0) return;
        if (activeChart) activeChart.destroy();

        var ctx = canvasEl.getContext('2d');
        var isBar = type === 'bar';

        var gaya = getComputedStyle(document.documentElement);
        var warnaTeks = gaya.getPropertyValue('--adm-text').trim();
        var warnaGaris = gaya.getPropertyValue('--adm-border').trim();
        Chart.defaults.global.defaultFontFamily = "'Sofia Sans', sans-serif";
        Chart.defaults.global.defaultFontColor = warnaTeks;

        activeChart = new Chart(ctx, {
          type: type,
          data: {
            labels: pemiraLabels,
            datasets: [{
              label: 'Jumlah Suara',
              backgroundColor: pemiraColors,
              borderColor: '#FFFFFF',
              borderWidth: isBar ? 0 : 2,
              data: pemiraData
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            title: {
              display: true,
              text: 'Perolehan Suara <?php echo htmlspecialchars($selectedOrgNama, ENT_QUOTES); ?> — Periode <?php echo htmlspecialchars($selectedPeriode, ENT_QUOTES); ?>',
              fontSize: 18
            },
            legend: {
              display: !isBar,
              position: 'bottom'
            },
            scales: isBar ? {
              xAxes: [{ maxBarThickness: 96, gridLines: { display: false }, ticks: { fontSize: 14 } }],
              yAxes: [{ gridLines: { color: warnaGaris, zeroLineColor: warnaTeks }, ticks: { fontSize: 13, min: 0, beginAtZero: true, precision: 0 } }]
            } : {}
          }
        });
      }

      $(document).ready(function() {
        buildChart(activeChartType);
        $(document).on('temaganti', function() { buildChart(activeChartType); });

        $('[data-chart-type]').on('click', function() {
          $('[data-chart-type]').removeClass('btn-primary').addClass('btn-default');
          $(this).removeClass('btn-default').addClass('btn-primary');
          activeChartType = $(this).data('chart-type');
          buildChart(activeChartType);
        });

        $('#save-img').on('click', function() {
          var canvasEl = document.getElementById('canvas');
          if (!canvasEl) return;
          canvasEl.toBlob(function(blob) {
            saveAs(blob, 'perolehan-<?php echo htmlspecialchars($selectedOrg, ENT_QUOTES); ?>-<?php echo preg_replace("/[^0-9A-Za-z_-]/", "-", $selectedPeriode); ?>.png');
          });
        });

        $('#export-csv').on('click', function() {
          var rows = [['Organisasi', 'Kandidat', 'Jumlah Suara', 'Periode']];
          for (var i = 0; i < pemiraLabels.length; i++) {
            rows.push([
              '<?php echo htmlspecialchars($selectedOrgNama, ENT_QUOTES); ?>',
              '"' + String(pemiraLabels[i]).replace(/"/g, '""') + '"',
              pemiraData[i],
              '<?php echo htmlspecialchars($selectedPeriode, ENT_QUOTES); ?>'
            ]);
          }
          var csv = rows.map(function(r) { return r.join(','); }).join('\n');
          var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
          saveAs(blob, 'rekap-<?php echo htmlspecialchars($selectedOrg, ENT_QUOTES); ?>-<?php echo preg_replace("/[^0-9A-Za-z_-]/", "-", $selectedPeriode); ?>.csv');
        });
      });
    <?php } ?>
    </script>
  </body>
</html>
<?php ob_end_flush(); ?>
