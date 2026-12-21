<?php
defined('BASEPATH') or die("No access direct allowed");

/**
 * Memeriksa dan menyimpan foto unggahan. Jenis file dibaca dari isinya, bukan dari
 * keterangan browser, dan namanya dibuat ulang supaya file skrip tidak bisa masuk.
 * Mengembalikan nama file baru, atau melempar RuntimeException berisi pesan untuk admin.
 */
function simpan_foto(array $foto): string {
   if (($foto['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_INI_SIZE || ($foto['size'] ?? 0) > 2097152) {
      throw new RuntimeException('Ukuran foto paling besar 2 MB.');
   }
   if (($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($foto['tmp_name'])) {
      throw new RuntimeException('Foto gagal diunggah. Pilih ulang fotonya.');
   }
   $info = @getimagesize($foto['tmp_name']);
   $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
   if ($ext === null) {
      throw new RuntimeException('Foto harus berupa gambar JPG, PNG, atau WebP.');
   }
   $nama = bin2hex(random_bytes(12)) . '.' . $ext;
   if (!move_uploaded_file($foto['tmp_name'], folder_foto() . $nama)) {
      throw new RuntimeException('Foto tidak bisa disimpan di server.');
   }
   return $nama;
}

function folder_foto(): string {
   $folder = dirname(__DIR__, 2) . '/assets/img/kandidat/';
   if (!is_dir($folder)) {
      @mkdir($folder, 0755, true);
   }
   if (!is_dir($folder)) {
      throw new RuntimeException('Folder foto kandidat tidak ada di server.');
   }
   if (!is_writable($folder)) {
      throw new RuntimeException('Folder foto kandidat tidak bisa ditulis server. Periksa permission folder assets/img/kandidat/.');
   }
   return $folder;
}

/** basename() menjaga supaya penghapusan tidak pernah keluar dari folder foto. */
function hapus_foto(?string $nama): void {
   if ($nama === null || $nama === '') {
      return;
   }
   try {
      $file = folder_foto() . basename((string)$nama);
      if (is_file($file)) {
         @unlink($file);
      }
   } catch (Throwable $e) {
      error_log('Hapus foto kandidat gagal: ' . $e->getMessage());
   }
}

function baca_isian_kandidat(): array {
   $isi = [];
   foreach (['nama' => 50, 'visi' => null, 'misi' => null] as $k => $maks) {
      $isi[$k] = trim(str_replace("\r\n", "\n", (string)($_POST[$k] ?? '')));
      if ($isi[$k] === '') {
         throw new RuntimeException('Nama, visi, dan misi wajib diisi.');
      }
      if ($maks !== null) {
         $panjang = function_exists('mb_strlen') ? mb_strlen($isi[$k]) : strlen($isi[$k]);
         if ($panjang > $maks) {
            throw new RuntimeException(ucfirst($k) . " paling panjang $maks karakter.");
         }
      }
   }
   return $isi;
}
