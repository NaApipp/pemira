# Security Model & Vote Secrecy

Dokumen ini merangkum kontrol keamanan, proteksi integritas suara, dan mekanisme kerahasiaan pilihan pemilih yang diterapkan dalam aplikasi Pemira Polifurneka.

---

## 1. Kerahasiaan Pilihan & Mekanisme Enkripsi Reset

Pemira memisahkan penyimpanan **total perolehan suara** (`t_kandidat.suara`) dengan **status partisipasi pemilih** (`t_pemilih`).

- **Algoritma**: `AES-256-GCM` (`openssl_encrypt` / `openssl_decrypt` dengan `OPENSSL_RAW_DATA`) di `include/suara.php`.
- **Kunci Enkripsi**: Disimpan di luar database pada `include/kunci-suara.php` (32 byte / 64 karakter hex acak).
- **IV & Tag**: Setiap enkripsi menghasilkan IV acak 12 byte (`random_bytes(12)`) dan authentication tag 16 byte.
- **Fixed-Length Plaintext**: ID kandidat diformat tetap 10 digit (`sprintf('%010d', $idKandidat)`) agar panjang ciphertext tidak membocorkan besar/kecilnya ID kandidat.
- **Additional Authenticated Data (AAD)**: Mengikat `nis . '|' . $periode . '|' . $slot` (di mana `$slot` bernilai `'bem'` atau `'hima'`). Ciphertext tidak dapat dipindahkan ke NIM lain, periode lain, atau ditukar antara slot BEM dan HIMA.
- **Pembatasan Dekripsi**: Fungsi `buka_pilihan()` hanya dipanggil di `admin/user/reset.php` untuk menarik suara saat reset, tidak pernah dipanggil untuk menampilkan pilihan pemilih di UI admin maupun publik.

> **Penting:** Jangan mengganti `include/kunci-suara.php` selama periode pemilihan berlangsung. Jika file ini hilang atau berubah, suara yang sudah masuk tidak dapat didekripsi saat panitia perlu melakukan reset suara.

---

## 2. Integritas & Anti-Double Voting

1. **Database Constraint**: `UNIQUE KEY satu_suara (nis, periode)` pada `t_pemilih` menjamin satu NIM hanya memiliki satu baris per periode.
2. **Row-Level Locking & Transaksi Atomik**: Pada `submit.php`, pengecekan status aktif (`t_user`), hak pilih organisasi, dan status slot (`pilihan_bem` / `pilihan_hima`) menggunakan `SELECT ... FOR UPDATE` dalam `begin_transaction()` / `commit()`.
3. **Conditional Update**: `UPDATE t_pemilih SET ... WHERE nis = ? AND periode = ? AND pilihan_<slot> IS NULL` memastikan permintaan serentak (race condition) untuk slot yang sama tetap hanya meloloskan tepat 1 suara.
4. **Validasi Silang Organisasi**: `UPDATE t_kandidat SET suara = suara + 1 WHERE id_kandidat = ? AND periode = ? AND kandidat_for = ?` menolak ID kandidat dari organisasi atau periode lain.

---

## 3. Proteksi Sesi, CSRF, dan HTTP Headers

Diatur terpusat di `include/sesi.php` melalui `mulai_sesi()`:
- **Strict Mode**: `session.use_strict_mode = 1`.
- **Cookie Flags**: `httponly = true`, `samesite = 'Lax'`, dan `secure = true` otomatis aktif ketika request memakai HTTPS.
- **Session Fixation Protection**: `session_regenerate_id(true)` dipanggil setiap kali pemilih berhasil masuk bilik (`index.php`), admin berhasil login (`admin/index.php`), admin ganti password (`admin/pass.php`), dan logout admin.
- **Security Headers**:
  - `X-Frame-Options: DENY` (mencegah clickjacking).
  - `X-Content-Type-Options: nosniff` (mencegah MIME sniffing).
  - `Referrer-Policy: same-origin`.
- **CSRF Protection**:
  - Sisi pemilih: token per organisasi di `$_SESSION['pemilih'][$org]['csrf']`, diverifikasi via `hash_equals()` di `submit.php`.
  - Sisi admin: `csrf_admin()` / `csrf_cocok()` dengan `hash_equals()`, ditegakkan pada seluruh form POST di `admin/dashboard.php` dan endpoint aksi langsung lewat `jaga_aksi_admin()`.

---

## 4. Rate Limiting & Keamanan Akun Admin

- **Rate Limiter (`include/masuk.php`, `t_percobaan`)**:
  - Login pemilih (`index.php`): maksimal 30 percobaan gagal per IP dalam 10 menit.
  - Login admin (`admin/index.php`): maksimal 8 percobaan gagal per `(IP + username)` dan 60 per `username` dalam 10 menit.
  - Kunci disimpan sebagai hash `SHA-256` sehingga IP/username tidak tersimpan dalam bentuk plaintext di `t_percobaan`.
- **Password Hashing**: Password admin di-hash menggunakan `password_hash(..., PASSWORD_BCRYPT)` dan diverifikasi via `password_verify()`.
- **Konfirmasi Password Aksi Sensitif**: Penambahan admin (`admin/kelola/simpan.php`), penghapusan admin (`admin/kelola/hapus.php`), dan edit profil (`admin/edit.php`) mewajibkan konfirmasi password admin yang sedang login.

---

## 5. Proteksi File, Upload, dan Query

- **Prepared Statements & Output Escaping**: Seluruh query berparameter memakai prepared statement `mysqli`; seluruh output HTML memakai `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` / `e()`.
- **Upload Foto Kandidat (`admin/kandidat/_foto.php`)**:
  - Batas ukuran file maksimal **2 MB**.
  - Validasi konten gambar asli menggunakan `getimagesize()`, hanya menerima `IMAGETYPE_JPEG`, `IMAGETYPE_PNG`, atau `IMAGETYPE_WEBP` (bukan dari ekstensi atau `$_FILES['type']`).
  - Nama file diacak (`bin2hex(random_bytes(12)) . '.' . $ext`) dan penghapusan memakai `basename()`.
- **Pembatasan Akses Direktori via `.htaccess`**:
  - Root `.htaccess`: `Options -Indexes` dan memblokir file `.sql`, `.md`, `.log`, `.bak`, serta file berawalan titik (`.`).
  - `include/.htaccess` & `database/.htaccess`: `Require all denied`.
  - `assets/img/kandidat/.htaccess`: memblokir eksekusi atau unduhan file skrip (`php`, `phtml`, `phar`, `cgi`, `pl`, `py`, `htaccess`).
