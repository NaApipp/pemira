# Pemira Polifurneka — Technical Documentation

Dokumentasi teknis resmi untuk aplikasi **Pemira Polifurneka**, platform e-voting multi-organisasi berbasis **PHP Native** dan **MySQL/MariaDB (InnoDB)** yang mendukung pemilihan serentak untuk **BEM**, **HIMASIF**, **HIMATEK**, dan **himadef**.

---

## Ringkasan Eksekutif

Aplikasi ini memisahkan setiap organisasi ke dalam area URL independen (`/bem`, `/himasif`, `/himatek`, `/himadef`) serta menyediakan meja panitia terpusat di `/admin/`. Setiap mahasiswa aktif yang terdaftar di Daftar Pemilih Tetap (`t_user`) memiliki hak suara maksimal **2 kali per periode**:

- **1 suara** pada pemilihan **BEM** (`/bem`).
- **1 suara** pada pemilihan **HIMA** (`/himasif`, `/himatek`, atau `/himadef`) sesuai pemetaan kolom `fakultas`.

Seluruh suara dicatat secara **atomik** (transaksi InnoDB dengan row locking), dijamin **unik per slot** melalui `UNIQUE KEY satu_suara (nis, periode)`, serta **terenkripsi AES-256-GCM** sehingga pilihan pemilih tidak ditampilkan kepada panitia maupun publik dan hanya dibuka ketika proses reset suara oleh panitia.

---

## Daftar Isi Dokumentasi

| Dokumen | Cakupan |
|---|---|
| [01 — System Architecture & Routing](01-architecture.md) | Arsitektur sistem, struktur direktori, dual-routing (`.htaccess` + stub folder), dan resolusi base path dinamis. |
| [02 — Database Schema & Migrations](02-database-schema.md) | ERD, spesifikasi seluruh tabel (`t_admin`, `t_user`, `t_kandidat`, `t_pemilih`, `t_reset`, `t_percobaan`), dan skrip migrasi/auto-sync. |
| [03 — Multi-Organization Voting Flow & Rules](03-voting-flow-and-rules.md) | Matriks 4 organisasi, pemetaan `fakultas` → HIMA, sequence diagram voting, validasi NIM, transaksi atomik, dan bukti coblos. |
| [04 — Admin Dashboard & Operations Guide](04-admin-guide.md) | Panduan operasional `/admin`: Pantauan real-time, DPT & Import CSV, Kandidat, Perolehan & Export PNG/CSV, Reset suara, dan Kelola Admin. |
| [05 — Security Model & Vote Secrecy](05-security-and-privacy.md) | Enkripsi AES-256-GCM, isolasi CSRF & sesi, HTTP security headers, rate limiting, validasi upload foto, dan proteksi `.htaccess`. |
| [06 — Installation, Deployment & Runbook](06-deployment-and-runbook.md) | Prasyarat sistem, setup lokal Laragon, CI/CD FTP deploy ke InfinityFree, checklist pra-pemilihan, dan troubleshooting. |

---

## Teknologi & Stack

| Komponen | Spesifikasi |
|---|---|
| **Backend** | PHP Native (rekomendasi PHP 8.1–8.4, kompatibel PHP 7.4+) |
| **Database** | MySQL / MariaDB (`InnoDB`) via ekstensi `mysqli` |
| **Frontend Pemilih** | HTML5, CSS3 (`pemira.css` + mode terang/gelap), Vanilla JavaScript (`pemira.js`) |
| **Frontend Admin** | AdminLTE, Bootstrap, jQuery, Chart.js, FileSaver.js, `admin-modern.css`, `admin-modern.js` |
| **Keamanan Suara** | OpenSSL `aes-256-gcm` dengan kunci eksternal di `include/kunci-suara.php` |
| **CI/CD Hosting** | GitHub Actions (`SamKirkland/FTP-Deploy-Action@v4.3.5`) → InfinityFree (`/htdocs/`) |
