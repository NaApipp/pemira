# Installation, Deployment & Operations Runbook

Dokumen ini memandu proses instalasi lokal, konfigurasi database, deployment otomatis ke InfinityFree, serta langkah troubleshooting operasional.

---

## 1. Prasyarat Lingkungan

- **Web Server**: Apache HTTP Server dengan `mod_rewrite` aktif (disarankan `AllowOverride All`, namun folder stub `bem/`, `himasif/`, `himatek/`, `himadef/` tetap menjaga kompatibilitas jika `AllowOverride None`).
- **PHP**: Disarankan **PHP 8.1 – 8.4** (kompatibel mulai PHP 7.4+) dengan ekstensi:
  - `mysqli`
  - `openssl` (wajib untuk AES-256-GCM di `include/suara.php`)
  - `mbstring`
  - `gd` / `exif` (`getimagesize()` untuk upload foto kandidat)
- **Database**: MySQL 5.7+ / MariaDB 10.4+ dengan storage engine **InnoDB**.

---

## 2. Instalasi Lokal (Laragon / XAMPP)

1. **Clone / letakkan repository** ke root web server, misalnya `C:\laragon\www\pemira`.
2. **Buat database kosong** (misalnya bernama `pemira`), lalu impor file `if0_43694964_pemira.sql`.
   - Jika meng-upgrade dari database versi lama, jalankan:
     ```bash
     php database/pasang-multi-org.php
     ```
     (Aplikasi juga menjalankan `pastikan_skema_multi_org()` secara otomatis lewat `include/skema.php`).
3. **Pastikan `include/kunci-suara.php` tersedia**:
   - File ini berisi return string hex 64 karakter (32 byte).
   - Untuk server baru yang belum memiliki `include/kunci-suara.php`, jalankan `php database/pasang-reset.php`.
4. **Sesuaikan `include/connection.php`** untuk koneksi lokal:
   ```php
   $host = 'localhost';
   $user = 'root';
   $pass = '';
   $db   = 'pemira';
   ```
   > **Perhatian:** Jangan meng-commit kredensial lokal ke branch `master` jika branch tersebut terhubung ke auto-deploy production.
5. **Akses aplikasi**:
   - Portal pemilih: `http://localhost/pemira/`
   - Bilik BEM / HIMA: `http://localhost/pemira/bem/`, `/himasif/`, `/himatek/`, `/himadef/`
   - Meja Panitia: `http://localhost/pemira/admin/`

---

## 3. Deployment ke Production (InfinityFree)

Repository ini menggunakan **GitHub Actions** (`.github/workflows/deploy.yml`) dengan `SamKirkland/FTP-Deploy-Action@v4.3.5` yang berjalan otomatis setiap kali ada `push` ke branch `master`.

### GitHub Secrets yang Wajib Terkonfigurasi
| Secret | Fungsi |
|---|---|
| `FTP_SERVER` | Hostname server FTP InfinityFree |
| `FTP_USERNAME` | Username akun FTP |
| `FTP_PASSWORD` | Password akun FTP |

Target direktori server adalah `/htdocs/`. Pastikan `include/connection.php` di branch `master` selalu menggunakan kredensial database InfinityFree.

---

## 4. Checklist Sebelum Hari Pemilihan

1. **Login ke `/admin/`** dan pastikan password bawaan sudah diganti (minimal 8 karakter).
2. **Cadangkan `include/kunci-suara.php`** di tempat aman (offline).
3. **Tambahkan akun admin panitia** tambahan bila diperlukan melalui menu **Admin** (`?page=admin`).
4. **Import / verifikasi DPT** melalui menu **Pemilih → Import CSV** (`?page=user&action=import`):
   - Pastikan tidak ada peringatan pemilih aktif yang kolom `fakultas`-nya belum dipetakan ke `himasif`, `himatek`, atau `himadef`.
5. **Input kandidat lengkap untuk keempat organisasi** (`BEM`, `HIMASIF`, `HIMATEK`, `himadef`) di menu **Kandidat**.
6. **Uji end-to-end dengan 1 NIM uji coba**:
   - Masuk ke `/bem` → pilih kandidat → cek tombol **Lanjut pilih \<HIMA\>** → pilih kandidat di HIMA miliknya → coba masuk ke HIMA lain (harus ditolak) → cek rekap di **Perolehan suara** → lakukan **Reset pilihan** pada NIM uji coba atau hapus data uji sebelum pemilihan dibuka.

---

## 5. Troubleshooting

| Gejala | Penyebab Umum | Solusi |
|---|---|---|
| `403 Forbidden` saat membuka `/bem`, `/himasif`, `/himatek`, `/himadef` | Direktori fisik organisasi kosong dan `AllowOverride None` menonaktifkan `.htaccess` | Pastikan seluruh stub `index.php` di dalam folder `bem/`, `himasif/`, `himatek/`, `himadef/` dan subfoldernya sudah terunggah. |
| Halaman **Pantauan** atau **Perolehan suara** blank di production | Ketidakcocokan kolom database lama (`t_pemilih.pilihan_bem` / `hima_org`) atau error PHP dengan `display_errors=Off` | Pastikan `include/skema.php`, `include/masuk.php`, `admin/partisipasi.php`, `admin/welcome.php`, dan `admin/perolehan.php` versi terbaru sudah terdeploy, atau jalankan query sinkronisasi dari `if0_43694964_pemira.sql`. |
| Pemilih ditolak di link HIMA miliknya | Isi kolom `t_user.fakultas` tidak cocok dengan aturan pemetaan | Ubah kolom `fakultas` pemilih ke `himasif`, `himatek`, `himadef`, atau nama fakultas standar (mis. `Teknik`, `Sistem Informasi`, `Desain Furnitur`). |
| Gagal reset pilihan (`Pilihan tidak bisa dibuka...`) | `include/kunci-suara.php` berbeda atau hilang dibanding saat suara masuk | Pulihkan file `include/kunci-suara.php` asli dari server tempat suara tersebut direkam. |
| Menu admin selain Ganti Password tidak bisa dibuka | Admin login memakai password di bawah 8 karakter (terdeteksi `sandi_lemah`) | Ganti password akun admin tersebut melalui halaman `?page=change_password` minimal 8 karakter. |
