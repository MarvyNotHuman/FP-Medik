# CampusWell

CampusWell adalah aplikasi web untuk membantu mahasiswa memantau kebiasaan sehat, melakukan skrining risiko awal, dan terhubung dengan dokter klinik kampus.

> Hasil skrining hanya merupakan indikasi awal dan bukan pengganti diagnosis atau konsultasi dokter.

## Fitur

- Registrasi mahasiswa, verifikasi NIM, dan autentikasi berbasis peran (mahasiswa, dokter, dan administrator).
- Pencatatan kebiasaan sehat harian dan riwayatnya.
- Skrining risiko kelelahan dan gangguan lambung menggunakan aturan CDS, termasuk peringatan tanda bahaya.
- Permintaan konsultasi dan chat teks antara mahasiswa dan dokter klinik.
- Pengelolaan status serta jadwal dokter.
- Panel administrator untuk mengelola akun, konfigurasi CDS, dan log audit.

## Teknologi

- PHP 8.3 atau lebih baru dan Laravel 13.
- MySQL.
- Blade, Alpine.js, Tailwind CSS 4, dan Vite.
- Node.js dan npm untuk dependensi serta aset frontend.

## Menjalankan Secara Lokal dengan Laragon (Windows)

### Persyaratan

- Laragon dengan PHP 8.3+ dan MySQL.
- Composer.
- Node.js dan npm.

### Instalasi

1. Buka Laragon dan jalankan MySQL.
2. Buat database MySQL bernama `campuswell` (misalnya melalui HeidiSQL/phpMyAdmin dari Laragon).
3. Buka Laragon Terminal (CMD) dan masuk ke folder proyek:

   ```cmd
   cd /d E:\laragon\www\campuswell
   ```

4. Pasang dependensi PHP dan JavaScript:

   ```cmd
   composer install
   npm.cmd install
   ```

5. Jika file `.env` belum ada, salin file contoh dan sesuaikan konfigurasi database:

   ```cmd
   if not exist .env copy .env.example .env
   ```

   Pastikan nilai `DB_CONNECTION=mysql`, `DB_DATABASE=campuswell`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` sesuai dengan pengaturan Laragon. File contoh menggunakan pengguna `root` tanpa kata sandi.

6. Buat application key, tabel database, dan data demo:

   ```cmd
   php artisan key:generate
   php artisan migrate --seed
   ```

7. Tambahkan skenario demo skrining CDS (normal, perhatian mandiri, risiko kelelahan, dan tanda bahaya):

   ```cmd
   php artisan db:seed --class=CdsDemoSeeder
   ```

### Menjalankan aplikasi

Buka dua jendela Laragon Terminal di folder proyek.

Di terminal pertama, jalankan server Laravel:

```cmd
php artisan serve
```

Di terminal kedua, jalankan Vite:

```cmd
npm.cmd run dev
```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000) di browser.

## Akun Demo

Perintah `php artisan migrate --seed` membuat akun demo lokal berikut. Kata sandi semua akun adalah `password`.

| Peran | Email |
| --- | --- |
| Administrator | `admin@campuswell.ac.id` |
| Dokter | `dr.sarah@campuswell.ac.id` |
| Dokter | `dr.budi@campuswell.ac.id` |
| Mahasiswa terverifikasi | `ahmad.fauzi@student.ac.id` |

Akun ini hanya untuk demo lokal. Jangan gunakan di lingkungan produksi.

Skenario CDS memakai data sintetis. Jalankan `php artisan db:seed --class=CdsDemoSeeder` untuk membuat akun mahasiswa berikut; kata sandi semua akun adalah `password`.

| Skenario | Email |
| --- | --- |
| Normal | `demo.normal@student.ac.id` |
| Perhatian mandiri | `demo.mandiri@student.ac.id` |
| Risiko kelelahan | `demo.fatigue@student.ac.id` |
| Tindak lanjut keluhan lambung | `demo.followup@student.ac.id` |
| Tanda bahaya (SEGERA) | `demo.safety@student.ac.id` |

## Pengujian dan Build Aset

Jalankan pengujian dengan:

```cmd
php artisan test
```

Build aset frontend untuk produksi dengan:

```cmd
npm.cmd run build
```
