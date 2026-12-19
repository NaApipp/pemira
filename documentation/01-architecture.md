# System Architecture & Routing

Dokumen ini menjelaskan arsitektur aplikasi **Pemira Polifurneka**, struktur direktori, mekanisme routing untuk 4 organisasi, serta siklus pemrosesan request antara sisi pemilih dan meja panitia (`/admin`).

---

## 1. Gambaran Umum Arsitektur

Pemira Polifurneka dibangun menggunakan **PHP native** (tanpa framework atau dependency manager server-side) dengan database **MySQL / MariaDB (InnoDB)** melalui ekstensi `mysqli`, serta frontend HTML, CSS, dan vanilla JavaScript (ditambah jQuery, Bootstrap, AdminLTE, dan Chart.js pada panel admin). Desain ini ditujukan agar aplikasi dapat berjalan langsung di shared hosting seperti **InfinityFree** maupun lingkungan lokal **Laragon / Apache**.

```mermaid
flowchart TB
    Client["Browser Pemilih / Panitia"] --> Apache["Apache HTTP Server (.htaccess)"]

    subgraph Routing["Entry Points & Routing"]
        Root["/ (portal.php)"]
        OrgURL["/bem, /himasif, /himatek, /himadef"]
        AdminURL["/admin/ (admin/index.php, dashboard.php)"]
    end

    Apache --> Root
    Apache --> OrgURL
    Apache --> AdminURL

    OrgURL -->|"index.php, vote.php, detail.php, submit.php, thanks.php, logout.php"| AppCore["Core Modules (include/)"]
    Root --> AppCore
    AdminURL --> AppCore

    subgraph Core["include/ Modules"]
        Org["organisasi.php (Konfigurasi & Mapping HIMA)"]
        Sesi["sesi.php (Session, Cookie, CSRF, Headers)"]
        Suara["suara.php (AES-256-GCM Vote Cipher)"]
        Masuk["masuk.php (Rate Limit & Hitung Pemilih)"]
        Skema["skema.php (Auto-sync Kolom DB)"]
        Conn["connection.php (Koneksi mysqli)"]
    end

    AppCore --> DB[("MySQL / MariaDB InnoDB")]
```

---

## 2. Struktur Direktori

```text
pemira/
├── .htaccess                     # Proteksi file sensitif & rewrite rule 4 organisasi
├── .github/workflows/deploy.yml  # Auto-deploy FTP ke InfinityFree saat push ke master
├── index.php                     # Router portal (/) dan form login NIM per organisasi
├── portal.php                    # Halaman portal utama berisi kartu link ke 4 organisasi
├── form.php                      # Form login NIM pemilih untuk organisasi aktif
├── vote.php                      # Bilik suara (daftar kandidat & bandingkan visi/misi)
├── detail.php                    # Halaman profil lengkap & misi kandidat
├── submit.php                    # Penyimpanan suara atomik (transaksi + enkripsi)
├── thanks.php                    # Bukti pencoblosan sekali tampil & arahkan ke hak suara ke-2
├── logout.php                    # Keluar dari sesi bilik suara organisasi
├── if0_43694964_pemira.sql       # Skema & dump database produksi terbaru
├── pemira.sql                    # Skema SQL historis awal
├── bem/, himasif/, himatek/, himadef/
│   ├── index.php                 # Stub entry point -> /index.php?org=<kode>
│   ├── vote/index.php            # Stub -> /vote.php?org=<kode>
│   ├── detail/index.php          # Stub -> /detail.php?org=<kode>
│   ├── submit/index.php          # Stub -> /submit.php?org=<kode>
│   ├── thanks/index.php          # Stub -> /index.php?org=<kode>&page=thanks
│   └── logout/index.php          # Stub -> /logout.php?org=<kode>
├── admin/
│   ├── index.php                 # Login admin + rate limiting + deteksi sandi lemah
│   ├── dashboard.php             # Layout utama meja panitia (AdminLTE modern)
│   ├── welcome.php               # Halaman Pantauan partisipasi
│   ├── partisipasi.php           # Agregasi partisipasi per organisasi
│   ├── live.php                  # Endpoint JSON polling partisipasi (tiap 10 detik)
│   ├── perolehan.php             # Rekap suara per organisasi + grafik & export PNG/CSV
│   ├── ajax.php                  # Endpoint daftar kandidat (filter periode & organisasi)
│   ├── edit.php                  # Edit profil admin yang sedang login
│   ├── pass.php                  # Ganti password admin
│   ├── kandidat/                 # CRUD kandidat (_foto.php, list, add, edit, view, simpan, update)
│   ├── user/                     # CRUD pemilih, import DPT, reset suara, & riwayat reset
│   └── kelola/                   # Manajemen akun admin (list, add, simpan, hapus)
├── include/
│   ├── .htaccess                 # Require all denied
│   ├── connection.php            # Koneksi mysqli + timezone Asia/Jakarta + auto-skema
│   ├── kunci-suara.php           # Kunci hex 256-bit (32 byte) untuk AES-256-GCM
│   ├── masuk.php                 # Rate limiter t_percobaan & penghitungan pemilih
│   ├── organisasi.php            # Daftar 4 organisasi, mapping fakultas->HIMA, helper URL
│   ├── sesi.php                  # mulai_sesi(), CSRF admin, flash message, security headers
│   ├── skema.php                 # Pemeriksaan & sinkronisasi otomatis kolom multi-org
│   ├── suara.php                 # Enkripsi/dekripsi pilihan & format waktu_indonesia()
│   └── tampilan.php              # Helper HTML pemilih (header, maskot, dialog tahan-pilih, footer)
├── database/
│   ├── .htaccess                 # Require all denied
│   ├── pasang-multi-org.php      # Skrip CLI migrasi skema multi-organisasi
│   ├── pasang-reset.php          # Skrip CLI migrasi fitur reset & generate kunci-suara.php
│   └── pasang-tanggal-lahir.php  # Skrip CLI historis (sebelum login NIM-only)
└── assets/                       # CSS, JS, font, gambar maskot, dan foto kandidat terunggah
```

---

## 3. Mekanisme Dual-Routing (4 Organisasi + Admin)

Aplikasi melayani 5 jalur utama:

| Path URL | Tujuan | Penanganan |
|---|---|---|
| `/` | Portal utama pemilihan | `index.php` (saat `org` kosong) memuat `portal.php` |
| `/bem/` | Bilik BEM | `bem/index.php` atau rewrite rule ke `index.php?org=bem` |
| `/himasif/` | Bilik HIMASIF | `himasif/index.php` atau rewrite rule ke `index.php?org=himasif` |
| `/himatek/` | Bilik HIMATEK | `himatek/index.php` atau rewrite rule ke `index.php?org=himatek` |
| `/himadef/` | Bilik himadef | `himadef/index.php` atau rewrite rule ke `index.php?org=himadef` |
| `/admin/` | Meja Panitia | Direktori fisik `admin/` |

### Mengapa Menggunakan Kombinasi `.htaccess` dan Folder Stub?

1. **Rewrite `.htaccess`**: Pada server produksi atau virtual host dengan `AllowOverride All`, rule di `.htaccess` memetakan `/<org>`, `/<org>/vote`, `/<org>/detail`, `/<org>/submit`, `/<org>/thanks`, dan `/<org>/logout` langsung ke file PHP di root sebelum pengecekan `-f` / `-d`.
2. **Folder Stub (`bem/`, `himasif/`, `himatek/`, `himadef/`)**: Pada konfigurasi Apache lokal yang memakai `AllowOverride None` untuk subfolder (misalnya `http://localhost/pemira/bem/`), `.htaccess` diabaikan oleh Apache. Keberadaan stub `index.php` di tiap subfolder memastikan semua URL tetap berjalan mulus tanpa error `403 Forbidden` atau `404 Not Found`.

---

## 4. Resolusi Base Path Dinamis

Karena aplikasi dapat dipasang di root domain (`https://pemira.com/bem/`) maupun di subdirektori (`http://localhost/pemira/bem/`), fungsi `app_base_path()` dan `org_url()` di `include/organisasi.php` menghitung prefix URL dari `$_SERVER['SCRIPT_NAME']`:

- Memangkas segmen `/admin`, `/bem`, `/himasif`, `/himatek`, atau `/himadef` beserta sub-path-nya.
- Menghasilkan `''` (root domain) atau `'/pemira'` (subdirektori).
- `aset()` dan `aset_url()` di `include/tampilan.php` memakai `app_base_path()` agar file CSS, JS, dan gambar selalu dimuat benar baik dari `/bem/`, `/bem/vote/`, maupun `/bem/detail/`.
