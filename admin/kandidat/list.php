<?php
if (!isset($_SESSION['id_admin'])) {
   header('Location: ../');
   exit;
}

require_once __DIR__ . '/../../include/organisasi.php';

$defaultPeriode = periode_aktif();
$periodes       = [$defaultPeriode];
$resPer         = $con->query("SELECT DISTINCT periode FROM t_kandidat ORDER BY periode DESC");
if ($resPer) {
   while ($rp = $resPer->fetch_assoc()) {
      if (!in_array($rp['periode'], $periodes, true)) {
         $periodes[] = $rp['periode'];
      }
   }
}
$selectedOrg = strtolower(trim((string)($_GET['org'] ?? '')));
if ($selectedOrg !== '' && !org_valid($selectedOrg)) {
   $selectedOrg = '';
}
?>
<div class="page-header-bar">
   <div>
      <h3>Daftar Kandidat</h3>
      <span style="color: var(--adm-text-muted); font-size: 13px;">Kelola kandidat BEM, HIMASIF, HIMATEKSIF, dan HIMADEF</span>
   </div>
   <a class="btn btn-primary" href="?page=kandidat&action=tambah<?php echo $selectedOrg !== '' ? '&org=' . urlencode($selectedOrg) : ''; ?>">
      <i class="fa fa-plus"></i> Tambah Kandidat
   </a>
</div>

<div class="row" style="margin-bottom: 18px;">
   <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
      <label for="periode" style="font-size: 13px; color: var(--adm-text-muted);">Filter Periode</label>
      <select id="periode" class="form-control">
         <?php foreach ($periodes as $p): ?>
            <option value="<?php echo htmlspecialchars($p); ?>" <?php if ($p === $defaultPeriode) echo 'selected'; ?>>
               Periode <?php echo htmlspecialchars($p); ?>
            </option>
         <?php endforeach; ?>
         <?php
         for ($i = 16; $i < 30; $i++) {
            $k   = $i + 1;
            $val = '20' . $i . '/20' . $k;
            if (!in_array($val, $periodes, true)) {
               echo '<option value="' . htmlspecialchars($val) . '">Periode ' . htmlspecialchars($val) . '</option>';
            }
         }
         ?>
      </select>
   </div>
   <div class="col-md-4 col-sm-6" style="margin-bottom: 8px;">
      <label for="org-filter" style="font-size: 13px; color: var(--adm-text-muted);">Filter Organisasi</label>
      <select id="org-filter" class="form-control">
         <option value="">-- Semua Organisasi --</option>
         <?php foreach (org_semua() as $kode => $info): ?>
            <option value="<?php echo htmlspecialchars($kode); ?>" <?php if ($selectedOrg === $kode) echo 'selected'; ?>>
               <?php echo htmlspecialchars($info['nama'] . ' — ' . $info['panjang']); ?>
            </option>
         <?php endforeach; ?>
      </select>
   </div>
</div>

<div id="data">
   <p style="color: var(--adm-text-muted);">Memuat daftar kandidat...</p>
</div>
