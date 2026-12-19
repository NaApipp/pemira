# PRD: Web Pemira (Pemilihan Ketua)

## 1. Ringkasan
Satu aplikasi web untuk memilih ketua BEM, HIMASIF, himadef, dan HIMATEK. Tiap organisasi punya area voting sendiri yang dibedakan lewat path URL.

## 2. Batasan Teknis (WAJIB)
- Hosting: InfinityFree.
- Backend: **PHP native** (tanpa framework) + **MySQL** (InnoDB) lewat PDO.
- Frontend: HTML, CSS, JavaScript biasa, tanpa proses build di server.
- DILARANG: Node.js, Composer di server, cron job, WebSocket.
- Routing path memakai `.htaccess` (mod_rewrite).
- Zona waktu aplikasi: `Asia/Jakarta`.

## 3. Area dan Hak Pilih
| Kode area | URL | Yang boleh memilih |
|---|---|---|
| `bem` | pemira.com/bem | Semua mahasiswa di DPT |
| `himasif` | pemira.com/himasif | DPT dengan `hima = himasif` |
| `himadef` | pemira.com/himadef | DPT dengan `hima = himadef` |
| `himatek` | pemira.com/himatek | DPT dengan `hima = himatek` |

- Setiap mahasiswa memilih maksimal 2 kali: 1 kali di BEM dan 1 kali di Hima miliknya.
- Hima tiap mahasiswa ditentukan dari kolom `hima` di DPT (diisi sesuai fakultasnya), bukan dipilih oleh mahasiswa.
- DPT = Daftar Pemilih Tetap.

## 4. Peran
| Peran | Jumlah | Akses |
|---|---|---|
| Pemilih | Banyak | Halaman voting, masuk dengan NIM |
| Admin | **Hanya 1** | Dashboard `/admin`, masuk dengan username + password |

## 5. Alur Pemilih
1. Buka URL area, misalnya `/bem`.
2. Masukkan NIM.
3. Sistem memeriksa berurutan: area sedang dibuka, NIM ada di DPT, NIM berhak di area ini, NIM belum memilih di area ini.
4. Tampilkan nama pemilih untuk konfirmasi, lalu daftar kandidat.
5. Pilih satu kandidat, lalu konfirmasi.
6. Simpan suara, tampilkan pesan berhasil, dan hapus session pemilih.

| Kondisi gagal | Pesan |
|---|---|
| Voting belum dibuka / sudah ditutup | "Voting belum dibuka" / "Voting sudah ditutup" |
| NIM tidak ada di DPT | "NIM tidak terdaftar" |
| Salah area Hima | "Kamu tidak terdaftar sebagai pemilih di area ini" |
| Sudah memilih | "Kamu sudah memilih di area ini" |

## 6. Fitur Dashboard Admin
- Login dan logout.
- Kandidat per area: tambah, ubah, hapus (nomor urut, nama, foto, visi, misi).
- DPT: import CSV (`nim,nama,hima`), tambah, ubah, hapus, cari.
- Jadwal: atur waktu buka dan tutup untuk tiap area.
- Hasil: jumlah suara per kandidat, total DPT, sudah memilih, belum memilih, persentase partisipasi.
- Export hasil ke CSV.

Hasil suara **hanya tampil di dashboard admin**. Tidak ada halaman hasil publik.

## 7. Database
File: if0_43694964_pemira.sql

## 8. Aturan Wajib
- **Satu suara per area:** dijamin oleh UNIQUE(nim, area_id), bukan hanya pengecekan di PHP.
- **Atomik:** insert `voter_status` dan `votes` dalam satu transaksi. Jika salah satu gagal, rollback.
- **Rahasia:** `votes` tidak boleh menyimpan NIM, waktu, atau hal lain yang menghubungkan suara dengan pemilih. `id` dibuat acak agar urutannya tidak bisa dicocokkan dengan `voted_at`.
- **Validasi server:** hak pilih, jadwal, dan kesesuaian kandidat dengan area dicek ulang saat submit.
- **Keamanan:** prepared statement, token CSRF, escape output, `password_hash()` untuk admin, batasi percobaan NIM dan login admin yang gagal.
- **Upload foto:** hanya JPG/PNG, maksimal 1 MB, nama file diacak.
- **Data terkunci:** kandidat yang sudah menerima suara tidak bisa dihapus.
- **Mobile first:** semua halaman nyaman dipakai di HP.

## 9. Risiko yang Diterima
Verifikasi hanya memakai NIM, sehingga orang yang mengetahui NIM orang lain bisa memilih atas namanya. Panitia sebaiknya mengawasi proses voting dan menyiapkan prosedur untuk aduan "NIM saya sudah dipakai".

## 10. Di Luar Cakupan
OTP, token, registrasi mandiri, multi admin, hasil publik, dan hasil realtime.

## 11. Kriteria Selesai
- [ ] Keempat URL area menampilkan kandidatnya masing-masing.
- [ ] NIM yang sama tidak bisa memilih dua kali di satu area, termasuk saat submit bersamaan.
- [ ] Mahasiswa bisa memilih di BEM dan di Hima miliknya.
- [ ] Mahasiswa ditolak di Hima lain.
- [ ] Voting ditolak di luar jadwal.
- [ ] Dashboard dan export tidak bisa diakses tanpa login admin.
- [ ] Total suara tiap area sama dengan jumlah `voter_status` area tersebut.