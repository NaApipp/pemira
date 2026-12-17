<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ./');
   exit;
}

require_once __DIR__ . '/../include/organisasi.php';
require_once __DIR__ . '/../include/masuk.php';

$defaultPeriode  = periode_aktif();
$selectedPeriode = isset($_GET['periode']) && $_GET['periode'] !== '' ? (string)$_GET['periode'] : $defaultPeriode;
$selectedOrg     = strtolower(trim((string)($_GET['org'] ?? 'bem')));
if (!org_valid($selectedOrg)) {
   $selectedOrg = 'bem';
}
$orgInfo = org_info($selectedOrg);

// Ambil daftar semua periode unik dari database + periode aktif
$periodes = [$defaultPeriode];
$resPer = $con->query("SELECT DISTINCT periode FROM t_kandidat ORDER BY periode DESC");
if ($resPer) {
   while ($r = $resPer->fetch_assoc()) {
      if (!in_array($r['periode'], $periodes, true)) {
         $periodes[] = $r['periode'];
      }
   }
}

// Ambil kandidat & suara untuk organisasi dan periode terpilih
$rows       = [];
$totalSuara = 0;
$topNama    = '-';
$topSuara   = -1;

try {
   $stmt = @$con->prepare("SELECT id_kandidat, nama_calon, foto, suara FROM t_kandidat WHERE periode = ? AND kandidat_for = ? ORDER BY suara DESC, id_kandidat ASC");
   if ($stmt) {
      $stmt->bind_param('ss', $selectedPeriode, $selectedOrg);
      $stmt->execute();
      $stmt->bind_result($kId, $kNama, $kFoto, $kSuara);
      while ($stmt->fetch()) {
         $imgPath = '../assets/img/kandidat/' . $kFoto;
         if ($kFoto === '' || !is_file(dirname(__DIR__) . '/assets/img/kandidat/' . $kFoto)) {
            $imgPath = '../assets/img/default.png';
         }
         $kSuara = (int)$kSuara;
         $totalSuara += $kSuara;
         if ($kSuara > $topSuara) {
            $topSuara = $kSuara;
            $topNama  = $kNama;
         }
         $rows[] = [
            'id'    => $kId,
            'nama'  => $kNama,
            'foto'  => $imgPath,
            'suara' => $kSuara,
         ];
      }
      $stmt->close();
   }
} catch (Throwable $e) {
   $rows = [];
}

$totalPemilih = jumlah_pemilih($con, $selectedPeriode, $selectedOrg);
$partisipasi  = $totalPemilih > 0 ? min(100, round(($totalSuara / $totalPemilih) * 100, 1)) : 0;
?>
<div class="page-header-bar">
   <div>
      <h3>Perolehan suara — <?php echo htmlspecialchars($orgInfo['nama']); ?></h3>
      <span style="color: var(--adm-text-muted); font-size: 13px;"><?php echo htmlspecialchars($orgInfo['panjang']); ?> · Periode <?php echo htmlspecialchars($selectedPeriode); ?></span>
   </div>

   <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
      <form method="get" action="" style="display: inline-flex; gap: 6px; align-items: center;">
         <input type="hidden" name="page" value="perolehan">
         <input type="hidden" name="org" value="<?php echo htmlspecialchars($selectedOrg); ?>">
         <select name="periode" class="form-control" onchange="this.form.submit()" aria-label="Filter periode">
            <?php foreach ($periodes as $p): ?>
               <option value="<?php echo htmlspecialchars($p); ?>" <?php if ($p === $selectedPeriode) echo 'selected'; ?>>
                  Periode <?php echo htmlspecialchars($p); ?>
               </option>
            <?php endforeach; ?>
         </select>
      </form>

      <div class="btn-group" role="group" aria-label="Tipe grafik">
         <button type="button" class="btn btn-primary btn-sm" data-chart-type="bar"><i class="fa fa-bar-chart"></i> Batang</button>
         <button type="button" class="btn btn-default btn-sm" data-chart-type="doughnut"><i class="fa fa-pie-chart"></i> Donat</button>
      </div>

      <button type="button" id="save-img" class="btn btn-success btn-sm"><i class="fa fa-download"></i> PNG</button>
      <button type="button" id="export-csv" class="btn btn-info btn-sm"><i class="fa fa-file-excel-o"></i> Export CSV</button>
   </div>
</div>

<div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 22px;">
   <?php foreach (org_semua() as $kode => $info): ?>
      <a href="?page=perolehan&amp;org=<?php echo urlencode($kode); ?>&amp;periode=<?php echo urlencode($selectedPeriode); ?>"
         class="btn <?php echo $kode === $selectedOrg ? 'btn-primary' : 'btn-default'; ?>">
         <?php echo htmlspecialchars($info['nama']); ?>
      </a>
   <?php endforeach; ?>
</div>

<div class="kpi-grid">
   <div class="kpi-card">
      <div class="kpi-card__top">
         <span class="kpi-card__label">Total Suara Masuk (<?php echo htmlspecialchars($orgInfo['nama']); ?>)</span>
         <span class="kpi-card__icon" style="background: rgba(21, 128, 61, 0.14); color: #15803D;"><i class="fa fa-check-square-o"></i></span>
      </div>
      <div class="kpi-value"><?php echo $totalSuara; ?></div>
      <div class="kpi-sub">Dari <?php echo $totalPemilih; ?> pemilih <?php echo htmlspecialchars($orgInfo['nama']); ?></div>
   </div>

   <div class="kpi-card">
      <div class="kpi-card__top">
         <span class="kpi-card__label">Partisipasi</span>
         <span class="kpi-card__icon" style="background: rgba(37, 99, 235, 0.14); color: #2563EB;"><i class="fa fa-percent"></i></span>
      </div>
      <div class="kpi-value"><?php echo $partisipasi; ?>%</div>
      <div class="kpi-sub">Rasio suara masuk <?php echo htmlspecialchars($orgInfo['nama']); ?></div>
   </div>

   <div class="kpi-card">
      <div class="kpi-card__top">
         <span class="kpi-card__label">Perolehan Teratas</span>
         <span class="kpi-card__icon" style="background: rgba(196, 30, 36, 0.14); color: #C41E24;"><i class="fa fa-trophy"></i></span>
      </div>
      <div class="kpi-value" style="font-size: 20px;"><?php echo htmlspecialchars($topNama); ?></div>
      <div class="kpi-sub"><?php echo $topSuara >= 0 ? $topSuara . ' suara' : 'Belum ada kandidat'; ?></div>
   </div>
</div>

<?php if (count($rows) > 0): ?>
<div class="row">
   <div class="col-md-7" style="margin-bottom: 20px;">
      <div style="background: var(--adm-subtle); border: 1px solid var(--adm-border); border-radius: 14px; padding: 16px; height: 380px; position: relative;">
         <canvas id="canvas"></canvas>
      </div>
   </div>

   <div class="col-md-5">
      <div class="table-responsive">
         <table class="table table-striped">
            <thead>
               <tr>
                  <th>Kandidat</th>
                  <th style="text-align: center;">Suara</th>
                  <th style="width: 40%;">Persentase</th>
               </tr>
            </thead>
            <tbody>
               <?php foreach ($rows as $r):
                  $pct = $totalSuara > 0 ? round(($r['suara'] / $totalSuara) * 100, 1) : 0;
               ?>
               <tr>
                  <td>
                     <div style="display: flex; align-items: center; gap: 10px;">
                        <img src="<?php echo htmlspecialchars($r['foto']); ?>" alt="<?php echo htmlspecialchars($r['nama']); ?>" style="width: 38px; height: 38px; border-radius: 8px; object-fit: cover;">
                        <strong><?php echo htmlspecialchars($r['nama']); ?></strong>
                     </div>
                  </td>
                  <td style="text-align: center; font-weight: 700;"><?php echo $r['suara']; ?></td>
                  <td>
                     <div style="display: flex; align-items: center; gap: 8px;">
                        <div class="progress-modern" style="flex: 1;">
                           <div class="progress-modern__bar" style="width: <?php echo $pct; ?>%;"></div>
                        </div>
                        <span style="font-size: 12px; font-weight: 700; min-width: 42px; text-align: right;"><?php echo $pct; ?>%</span>
                     </div>
                  </td>
               </tr>
               <?php endforeach; ?>
            </tbody>
         </table>
      </div>
   </div>
</div>
<?php else: ?>
<div class="alert alert-warning" style="text-align:center; padding:28px;">
   <img class="kosong" src="../assets/img/maskot/avatar.webp" alt="">
   Belum ada data kandidat <strong><?php echo htmlspecialchars($orgInfo['nama']); ?></strong> untuk periode <strong><?php echo htmlspecialchars($selectedPeriode); ?></strong>.
</div>
<?php endif; ?>
