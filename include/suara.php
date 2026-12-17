<?php
defined('BASEPATH') or die("No access direct allowed");

/*
 * Pilihan pemilih disimpan terenkripsi (AES-256-GCM) hanya supaya satu suara bisa
 * ditarik saat reset. Kuncinya ada di include/kunci-suara.php, bukan di database.
 */

function kunci_suara(): string {
   $file  = __DIR__ . '/kunci-suara.php';
   $kunci = is_file($file) ? hex2bin((string)require $file) : false;
   if ($kunci === false || strlen($kunci) !== 32) {
      throw new RuntimeException('Kunci suara tidak ada. Jalankan database/pasang-reset.php.');
   }
   return $kunci;
}

/** NIM, periode, dan jenis slot ('bem' atau 'hima') ikut diikat, jadi isi kolom tidak bisa dipindah ke pemilih, periode, atau area lain. */
function kunci_pilihan(int $idKandidat, string $nis, string $periode, string $slot = 'bem'): string {
   $iv    = random_bytes(12);
   $tag   = '';
   // panjang tetap supaya hasil enkripsi tidak membocorkan besar ID
   $sandi = openssl_encrypt(sprintf('%010d', $idKandidat), 'aes-256-gcm', kunci_suara(), OPENSSL_RAW_DATA, $iv, $tag, $nis . '|' . $periode . '|' . $slot);
   if ($sandi === false) {
      throw new RuntimeException('Gagal mengenkripsi pilihan.');
   }
   return base64_encode($iv . $tag . $sandi);
}

function buka_pilihan(string $isi, string $nis, string $periode, string $slot = 'bem'): int {
   $biner = base64_decode($isi, true);
   $hasil = $biner !== false && strlen($biner) > 28
      ? openssl_decrypt(substr($biner, 28), 'aes-256-gcm', kunci_suara(), OPENSSL_RAW_DATA, substr($biner, 0, 12), substr($biner, 12, 16), $nis . '|' . $periode . '|' . $slot)
      : false;
   if ($hasil === false) {
      throw new RuntimeException('Pilihan tidak bisa dibuka dengan kunci yang terpasang.');
   }
   return (int)$hasil;
}

/** Contoh: Minggu, 13 Des 2026, 17.55.08 */
function waktu_indonesia(?string $waktu): string {
   if ($waktu === null || $waktu === '') {
      return '';
   }
   $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
   $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
   $t     = new DateTime($waktu);
   return $hari[(int)$t->format('w')] . ', ' . $t->format('j') . ' ' . $bulan[(int)$t->format('n') - 1] . ' ' . $t->format('Y, H.i.s');
}
