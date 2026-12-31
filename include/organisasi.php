<?php
defined('BASEPATH') or die("No access direct allowed");

/**
 * Konfigurasi dan helper 4 organisasi Pemira:
 * - bem     (seluruh mahasiswa aktif di t_user)
 * - himasif (Himpunan Mahasiswa Sistem Informasi)
 * - himatek (Himpunan Mahasiswa Teknik)
 * - himadef  (Himpunan Mahasiswa Desain Furnitur)
 */
const DAFTAR_ORGANISASI = [
   'bem' => [
      'kode'      => 'bem',
      'nama'      => 'BEM',
      'panjang'   => 'Badan Eksekutif Mahasiswa',
      'jabatan'   => 'Presiden dan Wakil Presiden BEM',
      'jenis'     => 'bem',
      'deskripsi' => 'Untuk seluruh mahasiswa aktif Polifurneka.',
      'warna'     => '#2F448F',
   ],
   'himasif' => [
      'kode'      => 'himasif',
      'nama'      => 'HIMASIF',
      'panjang'   => 'Himpunan Mahasiswa Bisnis Industri Furnitur',
      'jabatan'   => 'Ketua HIMASIF',
      'jenis'     => 'hima',
      'deskripsi' => 'Khusus mahasiswa jurusan Manajemen Bisnis Industri Furnitur.',
      'warna'     => '#1B8A7A',
   ],
   'himatek' => [
      'kode'      => 'himatek',
      'slug'      => 'himateksif',
      'nama'      => 'HIMATEKSIF',
      'panjang'   => 'Himpunan Mahasiswa Teknik Produksi Furnitur',
      'jabatan'   => 'Ketua HIMATEKSIF',
      'jenis'     => 'hima',
      'deskripsi' => 'Khusus mahasiswa Jurusan Teknik Produksi Furnitur.',
      'warna'     => '#C2522D',
   ],
   'himadef' => [
      'kode'      => 'himadef',
      'nama'      => 'HIMADEF',
      'panjang'   => 'Himpunan Mahasiswa Desain Furnitur',
      'jabatan'   => 'Ketua HIMADEF',
      'jenis'     => 'hima',
      'deskripsi' => 'Khusus mahasiswa jurusan Desain Furnitur.',
      'warna'     => '#5A1EB2',
   ],
];

function org_semua(): array {
   return DAFTAR_ORGANISASI;
}

function org_hima_list(): array {
   return ['himasif', 'himatek', 'himadef'];
}

function org_valid(string $kode): bool {
   return isset(DAFTAR_ORGANISASI[$kode]);
}

function org_info(string $kode): ?array {
   return DAFTAR_ORGANISASI[$kode] ?? null;
}

/** Periode akademik berjalan, misalnya 2027/2028. */
function periode_aktif(): string {
   return '2027/2028';
}

/**
 * Memetakan isi kolom `t_user.fakultas` ke kode HIMA ('himasif', 'himatek', 'himadef').
 * Mendukung kode langsung ('himatek') maupun nama fakultas/prodi ('Fakultas Teknik', 'Teknik', dll.).
 */
function petakan_fakultas_ke_hima(?string $fakultas): ?string {
   $fakultas = trim((string)$fakultas);
   $norm = function_exists('mb_strtolower') ? mb_strtolower($fakultas) : strtolower($fakultas);
   if ($norm === '') {
      return null;
   }
   if (isset(DAFTAR_ORGANISASI[$norm]) && DAFTAR_ORGANISASI[$norm]['jenis'] === 'hima') {
      return $norm;
   }
   if (strpos($norm, 'himatek') !== false || strpos($norm, 'teknik') !== false) {
      return 'himatek';
   }
   if (strpos($norm, 'himasif') !== false || strpos($norm, 'sistem informasi') !== false || $norm === 'sif' || $norm === 'si') {
      return 'himasif';
   }
   if (strpos($norm, 'himadef') !== false || strpos($norm, 'desain') !== false || strpos($norm, 'furnitur') !== false || $norm === 'df') {
      return 'himadef';
   }
   return null;
}

function user_boleh_org(?string $fakultas, string $org): bool {
   if (!org_valid($org)) {
      return false;
   }
   if ($org === 'bem') {
      return true;
   }
   return petakan_fakultas_ke_hima($fakultas) === $org;
}

/** Label tampil untuk kolom fakultas di meja panitia. */
function label_fakultas(?string $fakultas): string {
   $asli = trim((string)$fakultas);
   $hima = petakan_fakultas_ke_hima($asli);
   if ($hima === null) {
      return $asli !== '' ? $asli : '-';
   }
   $namaHima = DAFTAR_ORGANISASI[$hima]['nama'];
   if (mb_strtolower($asli) === $hima) {
      return $namaHima;
   }
   return $asli . ' (' . $namaHima . ')';
}

/**
 * Base path URL aplikasi ('' jika di root domain, '/pemira' jika di subfolder).
 * Menghindari masalah path relatif ./ saat URL memakai /bem atau /bem/vote.
 */
function app_base_path(): string {
   $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
   $dir    = rtrim(dirname($script), '/');
   if ($dir === '' || $dir === '.') {
      return '';
   }
   // Jika dipanggil dari /admin/... atau dari stub /bem/..., /himasif/..., pangkas segmennya
   if (preg_match('#^(.*?)/(?:admin|bem|himasif|himatek|himateksif|himadef)(?:/.*)?$#', $dir, $m)) {
      return $m[1];
   }
   return $dir;
}

function org_slug(string $org): string {
   return DAFTAR_ORGANISASI[$org]['slug'] ?? $org;
}

function org_url(string $org, string $sub = ''): string {
   $base = app_base_path();
   $path = $base . '/' . org_slug($org) . '/';
   if ($sub !== '') {
      $parts = explode('?', ltrim($sub, '/'), 2);
      $seg   = rtrim($parts[0], '/');
      if ($seg !== '') {
         $path .= $seg . '/';
      }
      if (isset($parts[1]) && $parts[1] !== '') {
         $path .= '?' . $parts[1];
      }
   }
   return $path;
}
