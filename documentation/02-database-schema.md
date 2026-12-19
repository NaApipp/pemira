# Database Schema & Migrations

Dokumen ini mendefinisikan struktur skema database MySQL/MariaDB (`InnoDB`) berdasarkan `if0_43694964_pemira.sql` serta mekanisme migrasi yang menjaga kompatibilitas antar versi.

---

## 1. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    t_admin {
        tinyint id_admin PK "AUTO_INCREMENT"
        varchar username "max 35"
        varchar fullname "max 50"
        varchar password "bcrypt hash (255)"
    }

    t_user {
        varchar id_user PK "NIM (max 15)"
        varchar fullname "max 50"
        varchar fakultas "Kode/nama fakultas (200)"
        enum jk "L | P"
        enum pemilih "Y | N (default Y)"
    }

    t_kandidat {
        smallint id_kandidat PK "AUTO_INCREMENT"
        varchar nama_calon "max 50"
        varchar foto "nama file acak (255)"
        varchar visi "max 255"
        varchar misi "max 255"
        smallint suara "default 0"
        varchar periode "format YYYY/YYYY"
        enum kandidat_for "bem | himatek | himadef | himasif"
    }

    t_pemilih {
        varchar nis "NIM pemilih (UNIQUE dgn periode)"
        varchar periode "format YYYY/YYYY (UNIQUE dgn nis)"
        datetime waktu "waktu pilih terakhir"
        datetime waktu_bem "waktu pilih BEM"
        datetime waktu_hima "waktu pilih HIMA"
        varchar pilihan_bem "AES-256-GCM base64 (NULL = belum)"
        varchar pilihan_hima "AES-256-GCM base64 (NULL = belum)"
        enum hima_org "himasif | himatek | himadef | NULL"
    }

    t_reset {
        int id_reset PK "AUTO_INCREMENT"
        varchar nis "NIM pemilih"
        varchar periode "format YYYY/YYYY"
        enum kandidat_for "bem | himatek | himadef | himasif"
        datetime waktu_memilih "waktu coblos sebelum reset"
        datetime waktu_reset "waktu reset dilakukan"
        varchar alasan "max 255"
        int id_admin "ID admin pelaksana"
        varchar nama_admin "Nama admin pelaksana"
    }

    t_percobaan {
        bigint id PK "AUTO_INCREMENT"
        char kunci "SHA-256 (64 char ascii)"
        datetime waktu "waktu percobaan gagal"
    }

    t_user ||--o{ t_pemilih : "nis = id_user (per periode)"
    t_user ||--o{ t_reset : "nis = id_user"
    t_admin ||--o{ t_reset : "id_admin"
```

---

## 2. Detail Tabel

### 2.1 `t_admin`
Menyimpan akun panitia yang memiliki akses ke `/admin`.
- `id_admin` (`tinyint(1)`, PK, `AUTO_INCREMENT`)
- `username` (`varchar(35)`): dicek unik secara case-insensitive di aplikasi saat penambahan admin baru.
- `fullname` (`varchar(50)`): ditampilkan di header admin dan dicatat pada kolom `nama_admin` saat reset suara.
- `password` (`varchar(255)`): hash bcrypt (`password_hash(..., PASSWORD_BCRYPT)`).

### 2.2 `t_user` (Daftar Pemilih Tetap / DPT)
Menyimpan daftar mahasiswa yang berhak memilih.
- `id_user` (`varchar(15)`, PK): NIM mahasiswa.
- `fullname` (`varchar(50)`): nama lengkap mahasiswa.
- `fakultas` (`varchar(200)`): menentukan keanggotaan HIMA (`himasif`, `himatek`, `himadef`, atau nama fakultas/jurusan yang dipetakan oleh `petakan_fakultas_ke_hima()`).
- `jk` (`enum('L','P')`): jenis kelamin.
- `pemilih` (`enum('Y','N')`, default `'Y'`): status aktif pemilih. Pemilih `'N'` ditolak saat login dan submit.

### 2.3 `t_kandidat`
Menyimpan kandidat per periode dan per organisasi.
- `id_kandidat` (`smallint(4)`, PK, `AUTO_INCREMENT`)
- `nama_calon`, `foto`, `visi`, `misi`
- `suara` (`smallint(4)`, default `0`): total suara teragregasi (di-increment secara atomik saat `submit.php` dan di-decrement saat `reset.php`).
- `periode` (`varchar(9)`): contoh `2026/2027`.
- `kandidat_for` (`enum('bem','himatek','himadef','himasif')`): pemilik surat suara.
- Index tambahan: `KEY per_org (periode, kandidat_for)`.

### 2.4 `t_pemilih` (Status Kehadiran & Pilihan Terenkripsi)
Satu baris per `(nis, periode)` yang menampung status hak suara **BEM** dan **HIMA** sekaligus.
- `UNIQUE KEY satu_suara (nis, periode)`: menjamin tidak ada duplikasi baris untuk NIM yang sama pada satu periode.
- `pilihan_bem` (`varchar(255)` ascii, `NULL`): `NULL` berarti belum memilih BEM; terisi ciphertext AES-256-GCM jika sudah memilih BEM.
- `pilihan_hima` (`varchar(255)` ascii, `NULL`): `NULL` berarti belum memilih HIMA; terisi ciphertext AES-256-GCM jika sudah memilih HIMA.
- `hima_org` (`enum('himasif','himatek','himadef')`, `NULL`): mencatat HIMA mana yang dipilih mahasiswa pada slot `pilihan_hima`.
- `waktu_bem`, `waktu_hima`, `waktu` (`datetime`, `NULL`): timestamp pencoblosan per slot.

> **Catatan Kerahasiaan:** Kolom `pilihan_bem` dan `pilihan_hima` dienkripsi menggunakan AES-256-GCM dengan kunci di `include/kunci-suara.php` dan tidak pernah didekripsi untuk ditampilkan di halaman admin. Dekripsi hanya dilakukan oleh `admin/user/reset.php` ketika panitia menarik suara pemilih.

### 2.5 `t_reset` (Audit Trail Pembatalan Suara)
Mencatat setiap aksi reset suara agar akuntabel:
- Menyimpan `nis`, `periode`, `kandidat_for` (organisasi yang di-reset), `waktu_memilih`, `waktu_reset`, `alasan`, `id_admin`, dan `nama_admin`.
- Index: `KEY per_periode (periode, waktu_reset)`.

### 2.6 `t_percobaan` (Rate Limiter)
Mencatat percobaan gagal (login admin maupun percobaan NIM invalid/dilarang):
- `kunci` (`char(64)` ascii): hash SHA-256 dari IP atau `admin|<ip>|<username>`.
- `waktu` (`datetime`): waktu percobaan gagal.
- Dibersihkan secara probabilistik (1 dari 50 pencatatan gagal menghapus baris yang lebih lama dari 48 jam).

### 2.7 `t_kelas` (Legacy)
Masih terdapat pada file dump SQL untuk kompatibilitas mundur, namun sudah tidak digunakan dalam alur voting maupun dashboard admin setelah transisi ke pemetaan berbasis `t_user.fakultas`.

---

## 3. Skrip Migrasi & Sinkronisasi Skema

### 3.1 Dump Produksi Lengkap
- File: `if0_43694964_pemira.sql`
- Berisi struktur tabel lengkap terbaru untuk instalasi baru.

### 3.2 Migrasi CLI
- `database/pasang-multi-org.php` (hanya berjalan via CLI `php database/pasang-multi-org.php`):
  - Menambahkan `t_kandidat.kandidat_for` & index `per_org`.
  - Menambahkan `t_user.fakultas`.
  - Mengonversi `t_pemilih.pilihan` → `pilihan_bem`, mengubah `pilihan_hima` dari `INT` ke `VARCHAR(255) NULL` (mengubah `0`/`''` menjadi `NULL`), serta menambah `waktu_bem`, `waktu_hima`, dan `hima_org`.
  - Menambahkan `t_reset.kandidat_for`.

### 3.3 Auto-Sync Runtime (`include/skema.php`)
- Dipanggil sekali per request melalui `include/connection.php` (`pastikan_skema_multi_org($con)`).
- Memeriksa kolom via `SHOW COLUMNS FROM ...` dan secara aman melengkapi kolom multi-organisasi yang hilang menggunakan `try/catch` agar aplikasi tetap tahan terhadap database lama di lingkungan hosting tanpa akses shell/CLI.
