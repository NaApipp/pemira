# Pemira Polifurneka

Aplikasi pemungutan suara mahasiswa berbasis **PHP Native** dan **MySQL/MariaDB (InnoDB)** yang dirancang untuk menyelenggarakan Pemilihan Raya **4 organisasi sekaligus** (**BEM**, **HIMASIF**, **HIMATEK**, dan **himadef**) dalam satu aplikasi terintegrasi.

---

## Fitur Utama

- **Portal & Routing Multi-Organisasi**:
  - `/` — Halaman portal utama berisi ringkasan & tautan ke seluruh bilik suara.
  - `/bem` — Bilik suara BEM (untuk seluruh mahasiswa aktif di DPT).
  - `/himasif`, `/himatek`, `/himadef` — Bilik suara HIMA khusus mahasiswa sesuai jurusan/fakultasnya.
  - `/admin` — Dashboard panitia terpusat.
- **2 Hak Suara Terisolasi per NIM**: Setiap mahasiswa aktif berhak memilih **1x di BEM** dan **1x di HIMA** miliknya, dengan validasi otomatis berdasarkan kolom `t_user.fakultas`.
- **Transaksi Atomik & Anti-Double Vote**: Menggunakan `UNIQUE KEY satu_suara (nis, periode)`, penguncian baris `FOR UPDATE`, serta validasi ulang kesesuaian `kandidat_for` saat submit.
- **Kerahasiaan Pilihan (AES-256-GCM)**: Pilihan pemilih (`pilihan_bem` & `pilihan_hima`) disimpan terenkripsi dengan kunci di `include/kunci-suara.php` dan tidak ditampilkan ke panitia.
- **Dashboard Panitia Lengkap**:
  - **Pantauan Real-Time** partisipasi per organisasi (polling tiap 10 detik).
  - **Pemilih (DPT)** dengan filter HIMA, **Import CSV/Excel**, **Reset pilihan** terpisah untuk BEM/HIMA, serta audit log **Riwayat reset**.
  - **Kandidat** per organisasi & periode dengan validasi unggah foto aman.
  - **Perolehan Suara** per organisasi (grafik Batang/Donat) serta **Export PNG & CSV** (hanya di dashboard admin).
  - **Kelola Admin** untuk menambah/menghapus akun panitia dengan konfirmasi password.

---

## Struktur Link & Hak Pilih

| Organisasi | Link | Yang Berhak Memilih |
|---|---|---|
| **BEM** | `/bem` | Semua mahasiswa aktif (`pemilih = 'Y'`) |
| **HIMASIF** | `/himasif` | Mahasiswa aktif jurusan/fakultas Sistem Informasi (`himasif`) |
| **HIMATEK** | `/himatek` | Mahasiswa aktif jurusan/fakultas Teknik (`himatek`) |
| **himadef** | `/himadef` | Mahasiswa aktif jurusan/fakultas Desain Furnitur (`himadef`) |
| **Panitia** | `/admin/` | Akun admin terdaftar di `t_admin` |

---

## Memasang di Server Baru / Lokal

1. **Siapkan database MySQL/MariaDB** lalu impor [if0_43694964_pemira.sql](if0_43694964_pemira.sql) ke database kosong.
   - Jika memperbarui dari database versi lama, jalankan `php database/pasang-multi-org.php` (atau biarkan sinkronisasi otomatis di `include/skema.php` melengkapi kolom yang belum ada).
2. **Atur koneksi database** di [include/connection.php](include/connection.php).
3. **Pastikan kunci enkripsi tersedia** di `include/kunci-suara.php`. Jika belum ada, jalankan `php database/pasang-reset.php`.
   > Simpan cadangan `include/kunci-suara.php` di tempat aman. Jangan mengubah file ini selama pemilihan berjalan karena suara yang sudah masuk tidak akan bisa di-reset tanpanya.
4. **Masuk ke `/admin/`** dan ganti password bawaan (minimal 8 karakter) sebelum menggunakan menu lain.
5. **Isi DPT & Kandidat**: Tambahkan/impor pemilih di menu **Pemilih → Import CSV** dan tambahkan kandidat untuk tiap organisasi di menu **Kandidat**.

---

## Dokumentasi Lengkap

Dokumentasi teknis terperinci tersedia di direktori [`documentation/`](documentation/README.md):

- [Universal Documentation](https://docs.google.com/document/d/1x7DIxo4z6OG7k1Ryj1-gxaLixeUEBU-EVl3UNLR20kY/edit?usp=drivesdk)
- [Indeks Dokumentasi](documentation/README.md)
- [01 — System Architecture & Routing](documentation/01-architecture.md)
- [02 — Database Schema & Migrations](documentation/02-database-schema.md)
- [03 — Multi-Organization Voting Flow & Rules](documentation/03-voting-flow-and-rules.md)
- [04 — Admin Dashboard & Operations Guide](documentation/04-admin-guide.md)
- [05 — Security Model & Vote Secrecy](documentation/05-security-and-privacy.md)
- [06 — Installation, Deployment & Runbook](documentation/06-deployment-and-runbook.md)
