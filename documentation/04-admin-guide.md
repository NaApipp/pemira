# Admin Dashboard & Operations Guide

Meja Panitia (`/admin/`) adalah pusat kendali operasional Pemira untuk memantau partisipasi, mengelola kandidat dan Daftar Pemilih Tetap (DPT), melihat perolehan suara, melakukan reset suara, serta mengelola akun admin.

---

## 1. Autentikasi & Kebijakan Password Admin

- **URL Login**: `/admin/` (`admin/index.php`).
- **Rate Limiting**: Maksimal **8 kali gagal** per `(IP + username)` dalam 10 menit, dan **60 kali gagal** per `username` dalam 10 menit (`t_percobaan`).
- **Kebijakan Sandi Lemah**: Jika password yang dipakai login panjangnya `< 8` karakter (atau masih memakai password bawaan `admin`), `$_SESSION['sandi_lemah']` diset `true` dan seluruh menu selain **Ganti Password** (`?page=change_password`) dan **Keluar** (`?page=logout`) diblokir hingga password diganti.

---

## 2. Modul Dashboard

### 2.1 Pantauan (`admin/welcome.php`, `admin/partisipasi.php`, `admin/live.php`)
- Menampilkan jumlah pemilih BEM yang sudah mencoblos dibandingkan total pemilih aktif periode berjalan beserta maskot indikator persentase.
- Menampilkan daftar partisipasi per organisasi (`BEM`, `HIMASIF`, `HIMATEK`, `himadef`) yang diurutkan dari persentase terendah ke tertinggi.
- Diperbarui otomatis setiap **10 detik** melalui `fetch('./live.php')` di `assets/js/admin-modern.js` (hanya ketika tab browser aktif).
- **Kerahasiaan terjaga**: Endpoint `live.php` dan halaman Pantauan hanya mengirim angka partisipasi, tidak pernah memuat perolehan kandidat.

### 2.2 Pemilih / DPT (`admin/user/`)
- **Daftar Pemilih (`list.php`)**:
  - Pencarian berdasarkan NIM, nama, atau fakultas.
  - Filter berdasarkan HIMA (`himasif`, `himatek`, `himadef`).
  - Menampilkan status memilih **BEM** dan **HIMA** secara terpisah pada periode berjalan.
  - Menampilkan peringatan jika terdapat pemilih aktif yang kolom `fakultas`-nya belum dapat dipetakan ke salah satu HIMA.
- **Tambah & Edit Pemilih (`add.php`, `edit.php`, `update.php`)**:
  - Input NIM (maks 15 karakter), Nama Lengkap (maks 50 karakter), Jenis Kelamin (`L`/`P`), Fakultas/HIMA (`himasif`, `himatek`, `himadef`), dan Status Pemilih (`Y`/`N`).
- **Import DPT Massal (`import.php`)**:
  - Mendukung tempel langsung dari Excel atau CSV dengan format `NIM, Nama, Fakultas/HIMA, JK (opsional, default L)`.
  - Pemisah kolom otomatis mendukung koma (`,`), titik koma (`;`), atau tab (`\t`).
  - Header kolom di baris pertama (jika diawali `nim`, `nis`, atau `id_user`) dilewati otomatis.
  - Menggunakan `INSERT ... ON DUPLICATE KEY UPDATE` dalam satu transaksi sehingga aman untuk memperbarui data pemilih yang sudah ada sekaligus menambahkan yang baru.
- **Reset Pilihan per Organisasi (`reset.php`) & Riwayat (`riwayat.php`)**:
  - Admin dapat mereset suara **BEM** dan suara **HIMA** secara terpisah dari kolom aksi pada daftar pemilih.
  - Wajib mengisi **alasan reset** (maks 255 karakter).
  - Sistem mendekripsi `pilihan_bem` atau `pilihan_hima`, mengurangi `suara` kandidat terkait sebesar `1` (jika kandidat masih ada), mengosongkan kolom slot tersebut di `t_pemilih` (atau menghapus baris `t_pemilih` jika kedua slot menjadi `NULL`), dan mencatat log ke `t_reset`.

### 2.3 Kandidat (`admin/kandidat/` & `admin/ajax.php`)
- **Daftar Kandidat**: Dimuat dinamis melalui `admin/ajax.php` dengan filter **Periode** dan **Organisasi** (`BEM`, `HIMASIF`, `HIMATEK`, `himadef`).
- **Tambah & Edit Kandidat**: Mengelola organisasi pemilik (`kandidat_for`), nomor urut/nama (maks 50 karakter), foto (JPG/PNG/WebP maks 2 MB), visi (maks 255 karakter), dan misi (maks 255 karakter, poin dipisahkan baris baru).
- **Hapus Kandidat**: Menghapus data kandidat beserta file foto di `assets/img/kandidat/` melalui dialog konfirmasi `#modalYakin` dengan token CSRF.

### 2.4 Perolehan Suara (`admin/perolehan.php` & `admin/dashboard.php`)
- **Hanya tampil di dashboard admin** (tidak ada halaman hasil publik).
- Menyediakan tab pemilih organisasi (`BEM`, `HIMASIF`, `HIMATEK`, `himadef`) dan dropdown filter **Periode**.
- Menampilkan KPI: Total Suara Masuk, Persentase Partisipasi (dihitung relatif terhadap pemilih yang berhak pada organisasi tersebut melalui `jumlah_pemilih()`), serta Perolehan Teratas.
- Grafik interaktif **Batang (Bar)** dan **Donat (Doughnut)** berbasis Chart.js.
- Tombol **PNG** (mengunduh gambar grafik) dan **Export CSV** (mengunduh file `rekap-<org>-<periode>.csv` berisi kolom `Organisasi, Kandidat, Jumlah Suara, Periode`).

### 2.5 Manajemen Akun Admin (`admin/kelola/`)
- **Daftar Admin (`list.php`)**: Menampilkan semua akun di `t_admin` dan menandai akun yang sedang digunakan login.
- **Tambah Admin (`add.php`, `simpan.php`)**:
  - Username: 3–35 karakter (`[A-Za-z0-9._-]`), unik case-insensitive.
  - Nama Lengkap: maks 50 karakter.
  - Password baru: 8–72 karakter + konfirmasi ulang.
  - **Wajib verifikasi password admin yang sedang login** sebelum akun baru disimpan.
- **Hapus Admin (`hapus.php`)**:
  - Tidak diizinkan menghapus akun yang sedang dipakai login.
  - **Wajib verifikasi password admin yang sedang login** di modal `#modalHapusAdmin` sebelum penghapusan dieksekusi.

### 2.6 Profil & Ganti Password Pribadi (`admin/edit.php`, `admin/pass.php`)
- **Edit Profil**: Mengubah `username` dan `fullname` akun sendiri dengan konfirmasi password saat ini.
- **Ganti Password**: Mengubah password akun sendiri (8–72 karakter, harus berbeda dari password lama) lalu otomatis logout agar login ulang dengan password baru.
