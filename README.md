# Pemira Polifurneka

Aplikasi pemungutan suara mahasiswa (PHP dan MySQL).

## Memasang di server baru

1. Impor `pemira.sql` ke database kosong, lalu sesuaikan `include/connection.php`.
2. Jalankan `php database/pasang-reset.php` dan `php database/pasang-tanggal-lahir.php`.
   Kalau memindahkan pemilihan yang sudah berjalan, salin juga `include/kunci-suara.php` dari server lama.
3. Masuk ke `/admin/` dan ganti password. Password bawaan tidak bisa dipakai untuk bekerja.
4. Isi kelas, pemilih, dan kandidat, lalu isi tanggal lahir di menu Pemilih. Peserta masuk dengan NIM dan tanggal lahir.

Simpan salinan `include/kunci-suara.php` di tempat aman. Tanpa file itu
peserta tidak bisa memilih dan reset berhenti bekerja.
