# SiPakar: Sistem Pakar Deteksi Penyakit Tipes, DBD, Campak, dan Diare

Aplikasi web sistem pakar dengan metode backward chaining dan certainty factor.
Basis pengetahuan dari Abdullah, Nugroho, dan Kusrini (2019), Jurnal INFORMA 5(2).
Dibuat dengan PHP native (PDO) dan MySQL, tanpa framework dan tanpa CDN.

## Menjalankan

### Laragon
1. Folder ini sudah ada di `D:\laragon\www\sistem-pakar`.
2. Klik **Start All** di Laragon.
3. Impor database: buka HeidiSQL atau phpMyAdmin, lalu jalankan `database/sistem_pakar.sql`.
   Bisa juga lewat terminal Laragon: `mysql -u root < database/sistem_pakar.sql`
4. Buka `http://localhost/sistem-pakar` (atau `http://sistem-pakar.test` jika auto virtual host aktif).

### XAMPP
1. Salin folder `sistem-pakar` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, tab **Import**, pilih `database/sistem_pakar.sql`.
4. Buka `http://localhost/sistem-pakar`.

Jika MySQL memakai password atau port lain, ubah `config/koneksi.php`.

> **Perhatian:** `sistem_pakar.sql` menghapus lalu membuat ulang semua tabel. Jangan impor ulang jika data lama masih dibutuhkan.

## Akun awal

| Role | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `admin123` |

Pasien mendaftar sendiri lewat halaman Daftar. Ganti password admin sebelum aplikasi dipakai orang lain
(lewat **Pengguna → Reset password**).

## Struktur

```
config/koneksi.php        koneksi PDO
includes/app.php          session, helper, CSRF, format
includes/auth.php         login, logout, cek role
includes/inferensi.php    mesin inferensi (fungsi hitung_cf) untuk presentasi
includes/hasil_view.php   tampilan hasil, dipakai pasien dan admin
includes/header.php, footer.php
assets/css/style.css, assets/js/app.js
admin/                    dashboard, penyakit, gejala, rule, riwayat, users
index.php, register.php, login.php, logout.php
diagnosa.php, hasil.php, riwayat.php
database/sistem_pakar.sql skema + data jurnal + akun admin
tests/uji_inferensi.php   uji kasus jurnal (CLI)
```

## Logika diagnosa (backward chaining)

Penalaran dimulai dari tujuan, bukan dari fakta. Fungsinya `telusuri()` di `includes/inferensi.php`.

1. Hipotesis diperiksa berurutan: P1 Tipes, P2 DBD, P3 Campak, P4 Diare.
2. Gejala di rule hipotesis aktif ditanyakan satu per satu, mulai dari bobot terbesar.
3. Gejala yang sudah dijawab dipakai lagi tanpa ditanya ulang. Di jalur penalaran, gejala ini ditandai "sudah diketahui".
4. Jawaban Ya menambah MB sebesar bobot gejala:
   ```
   CF(P) = MB - MD = jumlah bobot gejala yang dijawab Ya   (MD = 0)
   ```
5. MB ≥ bobot penyakit → hipotesis **terbukti**, dan sistem berhenti bertanya.
6. MB + sisa bobot yang belum dicek < bobot penyakit → hipotesis **gugur**, lalu pindah ke hipotesis berikutnya.
7. Semua gugur → tidak ada yang terbukti. MB tertinggi ditampilkan sebagai **indikasi lemah**.

Contoh kasus 1: Widal Ya → Demam Ya → Lemah Ya, Tipes terbukti 85% setelah 3 pertanyaan.
Kalau ingin CF penuh, ubah `LENGKAPI_GEJALA_TERBUKTI` menjadi `true`. Sisa gejala hipotesis
yang terbukti tetap ditanyakan, dan kasus 1 jadi 100% dengan 5 pertanyaan.

`telusuri()` tidak menyimpan state. Setiap request, penelusuran diulang dari hipotesis pertama memakai
jawaban di session, jadi hasilnya selalu sama untuk jawaban yang sama. Server hanya menerima jawaban
untuk pertanyaan yang memang sedang diajukan, sehingga klik ganda atau form lama yang terkirim ulang diabaikan.
Pasien bisa mengubah jawaban sebelumnya atau mulai ulang.

Setiap diagnosa menyimpan jawaban yang ditanyakan (`detail_diagnosa`) dan snapshot jalur penalaran
(kolom `diagnosa.ringkasan`). `diagnosa.kode_penyakit` hanya diisi kalau ada penyakit yang terbukti.
Riwayat lama tidak berubah ketika admin mengubah bobot. Perubahan bobot berlaku untuk diagnosa berikutnya,
termasuk urutan pertanyaannya.

## Pengujian

```
php tests/uji_inferensi.php        # pakai bobot jurnal
php tests/uji_inferensi.php --db   # pakai isi database saat ini
```

Setiap kasus disimulasikan seperti pasien sungguhan, yang menjawab pertanyaan satu per satu.
Kasus 1 dan 2 dicek sama persis dengan jalur di PRD. Ke-15 kasus Tabel 4 jurnal ada di `$kasusJurnal`.
Hasil yang diharapkan ada di `$harapanJurnal`, yaitu status, penyakit, persen, dan jumlah pertanyaan.
Dengan `LENGKAPI_GEJALA_TERBUKTI = false`, rekapnya **7 cocok, 1 salah, 7 tidak terbukti**.
Kasus 14 terbaca Campak 80% karena Campak diperiksa sebelum Diare.

## Keamanan

- Password memakai `password_hash()` dan `password_verify()`.
- Semua query memakai prepared statement PDO.
- Semua output di-escape dengan `htmlspecialchars()`.
- Setiap form POST memakai token CSRF. Logout hanya lewat POST.
- Halaman dicek login dan role, dan akun dicek ulang ke database setiap request.
- Pasien hanya bisa membuka diagnosa miliknya sendiri.
- Folder `config`, `includes`, `database`, dan `tests` diblokir dari browser lewat `.htaccess` (Apache).

Belum ada pembatasan percobaan login (rate limiting). Ini cukup untuk tugas kuliah di lokal,
tetapi perlu ditambahkan sebelum aplikasi dipasang di hosting publik.
