# Multi-Organization Voting Flow & Business Rules

Dokumen ini menjelaskan aturan hak pilih, pemetaan organisasi berdasarkan fakultas, serta alur lengkap pemilih dari saat membuka link organisasi hingga suara tersimpan secara atomik.

---

## 1. Matriks Organisasi & Hak Pilih

Setiap mahasiswa aktif (`t_user.pemilih = 'Y'`) berhak memilih **maksimal 2 kali** dalam satu periode akademik (`YYYY/YYYY+1`, dihitung oleh `periode_aktif()`):
1. **1 kali** di area **BEM** (`/bem`).
2. **1 kali** di area **HIMA** (`/himasif`, `/himatek`, atau `/himadef`) sesuai nilai kolom `t_user.fakultas`.

| Kode | Nama | URL Voting | Hak Pilih |
|---|---|---|---|
| `bem` | Badan Eksekutif Mahasiswa | `/bem` | Seluruh mahasiswa aktif di `t_user` |
| `himasif` | Himpunan Mahasiswa Sistem Informasi | `/himasif` | Mahasiswa aktif dengan `fakultas` terpetakan ke `himasif` |
| `himatek` | Himpunan Mahasiswa Teknik | `/himatek` | Mahasiswa aktif dengan `fakultas` terpetakan ke `himatek` |
| `himadef` | Himpunan Mahasiswa Desain Furnitur | `/himadef` | Mahasiswa aktif dengan `fakultas` terpetakan ke `himadef` |

---

## 2. Aturan Pemetaan Fakultas ke HIMA

Fungsi `petakan_fakultas_ke_hima(?string $fakultas)` di `include/organisasi.php` menormalkan teks (`mb_strtolower(trim(...))`) dan memetakan ke salah satu kode HIMA:

| Input `t_user.fakultas` (case-insensitive) | Kode HIMA Hasil |
|---|---|
| `himatek`, atau mengandung kata `himatek` / `teknik` (mis. `Fakultas Teknik`) | `himatek` |
| `himasif`, atau mengandung `himasif` / `sistem informasi`, atau persis `sif` / `si` | `himasif` |
| `himadef`, atau mengandung `himadef` / `desain` / `furnitur`, atau persis `df` | `himadef` |
| Selain di atas / kosong | `null` (hanya berhak memilih di `/bem`) |

Pemeriksaan akses dilakukan lewat `user_boleh_org($fakultas, $org)`:
- Jika `$org === 'bem'` → selalu `true`.
- Jika `$org` adalah HIMA → `true` hanya apabila `petakan_fakultas_ke_hima($fakultas) === $org`.

---

## 3. Alur Pemilih (End-to-End)

```mermaid
sequenceDiagram
    actor Mhs as Mahasiswa
    participant idx as "/<org> (index.php)"
    participant vote as "/<org>/vote (vote.php)"
    participant sub as "/<org>/submit (submit.php)"
    participant db as "MySQL (InnoDB)"

    Mhs->>idx: GET /<org> (mis. /bem)
    idx-->>Mhs: Hapus sesi lama org ini, tampilkan form input NIM
    Mhs->>idx: POST NIM
    idx->>db: Cek t_user & t_pemilih (periode aktif)
    alt NIM tidak ada / non-aktif
        idx-->>Mhs: Alert "NIM tidak terdaftar" + catat rate limit IP
    else Bukan HIMA miliknya
        idx-->>Mhs: Alert "Kamu tidak terdaftar sebagai pemilih di area ini"
    else Sudah memilih di <org>
        idx-->>Mhs: Alert "Kamu sudah memilih di area ini" (+ info hak pilih satunya)
    else Lolos validasi
        idx->>idx: Buat $_SESSION['pemilih'][$org] & token CSRF
        idx-->>Mhs: Redirect 302 -> /<org>/vote
    end

    Mhs->>vote: GET /<org>/vote
    vote->>db: Verifikasi ulang status aktif & belum memilih + ambil kandidat org ini
    vote-->>Mhs: Tampilkan surat suara, fitur Bandingkan, & detail visi/misi

    Mhs->>sub: Tahan tombol kirim -> POST /<org>/submit (id_kandidat + csrf_token)
    sub->>db: BEGIN TRANSACTION
    sub->>db: SELECT ... FROM t_user FOR UPDATE (cek aktif & hak org)
    sub->>db: SELECT ... FROM t_pemilih FOR UPDATE (cek slot belum terisi)
    sub->>db: INSERT/UPDATE t_pemilih (simpan pilihan_bem / pilihan_hima terenkripsi)
    sub->>db: UPDATE t_kandidat SET suara = suara + 1 WHERE id_kandidat=? AND periode=? AND kandidat_for=?
    sub->>db: COMMIT
    sub->>sub: Simpan bukti sekali tampil di $_SESSION['vote_receipt'][$org], hapus $_SESSION['pemilih'][$org]
    sub-->>Mhs: Redirect 302 -> /<org>/thanks
```

---

## 4. Detail Perilaku Halaman Pemilih

1. **Portal (`/`) — `portal.php`**:
   - Menampilkan kartu ringkasan jumlah kandidat dan progres suara masuk untuk keempat organisasi (`/bem`, `/himasif`, `/himatek`, `/himadef`) serta tautan ke `/admin/`.
2. **Halaman Masuk Organisasi (`/<org>`) — `index.php` + `form.php`**:
   - Setiap akses `GET` ke `/<org>` membersihkan `$_SESSION['pemilih'][$org]` sehingga pengunjung selalu memulai dari pengisian NIM.
   - Sesi dipisahkan per kunci `$org` (`$_SESSION['pemilih']['bem']`, `$_SESSION['pemilih']['himatek']`, dll.), sehingga login di satu organisasi tidak mengganggu organisasi lain.
3. **Bilik Suara (`/<org>/vote` & `/<org>/detail`) — `vote.php` & `detail.php`**:
   - Hanya menampilkan kandidat dengan `periode = periode_aktif()` dan `kandidat_for = $org`.
   - Mendukung perbandingan visi dan misi berdampingan (`#compareDialog`) bila kandidat berjumlah $\ge 2$.
   - Dialog konfirmasi (`tampil_dialog_pilih()`) mewajibkan aksi tekan-dan-tahan selama 1,3 detik (`pemira.js`, `data-tahan`) sebelum form dikirim (dengan fallback klik keyboard/screen-reader).
4. **Penyimpanan Atomik (`/<org>/submit`) — `submit.php`**:
   - Mengunci baris `t_user` dan `t_pemilih` dengan `FOR UPDATE` di dalam transaksi InnoDB.
   - Jika baris `t_pemilih` untuk `(nis, periode)` belum ada → `INSERT` mengisi kolom slot terkait (`pilihan_bem`/`waktu_bem` atau `pilihan_hima`/`waktu_hima`/`hima_org`).
   - Jika baris sudah ada (karena sudah memilih di organisasi pasangannya) → `UPDATE ... WHERE ... AND pilihan_<slot> IS NULL` dan memastikan `affected_rows === 1`.
   - `UPDATE t_kandidat` memfilter `id_kandidat`, `periode`, dan `kandidat_for` sekaligus untuk mencegah submit lintas organisasi.
5. **Halaman Bukti (`/<org>/thanks`) — `thanks.php`**:
   - Menampilkan kode bukti acak 8 karakter hex (`strtoupper(bin2hex(random_bytes(4)))`), organisasi, periode, dan timestamp WIB.
   - `$_SESSION['vote_receipt'][$org]` langsung di-`unset` setelah dibaca sehingga bukti hanya muncul sekali.
   - Jika slot organisasi pasangannya (`BEM` atau `HIMA`) masih `NULL`, ditampilkan tombol **"Lanjut pilih \<Organisasi\>"**.
