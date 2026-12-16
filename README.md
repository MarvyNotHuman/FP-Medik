# CampusWell

CampusWell adalah aplikasi web berbahasa Indonesia untuk pencatatan kebiasaan sehat mahasiswa, skrining risiko berbasis aturan, dan konsultasi teks dengan dokter klinik kampus. Hasil skrining bukan diagnosis medis.

## Teknologi

- PHP 8.4 dan Laravel 12
- Blade, Alpine.js, dan Tailwind CSS 4
- MySQL untuk aplikasi produksi
- SQLite in-memory untuk pengujian otomatis
- PHPUnit dan Vite

## Persyaratan

- PHP 8.4 (minimum; PHP 8.5+ belum menjadi target pengujian)
- Ekstensi PHP `mbstring`, `openssl`, `pdo_mysql`, dan `pdo_sqlite`
- Composer
- Node.js dan npm
- MySQL untuk lingkungan lokal atau produksi

## Menjalankan lokal

1. Salin `.env.example` menjadi `.env`.
2. Atur koneksi MySQL pada `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
3. Pasang dependensi dan siapkan aplikasi:

   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate --seed
   npm install
   npm run build
   ```

4. Jalankan aplikasi dan aset pada terminal terpisah:

   ```powershell
   php artisan serve
   npm run dev
   ```

## Pengujian

```powershell
php artisan test
vendor/bin/pint --dirty --format agent
npm run build
composer validate
```

Pengujian otomatis menggunakan database SQLite in-memory dan tidak memerlukan server MySQL. Pastikan perintah `php` menunjuk ke PHP 8.4.x.

## Verifikasi kualitas

Audit terakhir pada 15 Desember 2026 menggunakan PHP 8.4.28:

- 100 tes PHPUnit dan 850 assertion lulus pada verifikasi setelah audit Fase 9.
- Pint, build Vite, validasi Composer, dan audit dependensi lulus.
- 61 route aplikasi dapat dimuat; 58 route bernama dan semuanya unik.
- Pemeriksaan browser desktop/mobile pada halaman login, mahasiswa, dokter, dan admin tidak menemukan galat konsol baru.
- Tabel status implementasi dan konfigurasi CDS diselaraskan dengan kode aktual.

Angka audit Fase 9 berasal dari worktree lokal per 15 Desember 2026; perubahan audit CBR belum masuk ke `main` (`8834652`) dan konfigurasi CDS aktif di database belum diverifikasi. Jangan menganggap perilaku CBR terbaru sudah tersedia di `main` atau mengaktifkannya untuk keputusan klinis.

Check-in mingguan, pencatatan berat badan mingguan, dan konfigurasi CDS berversi tersedia. Form berat badan tersedia setiap 7 hari sejak pencatatan terakhir; untuk pencatatan pertama, waktu pembuatan akun menjadi acuan. Matcher CBR dasar tersedia, tetapi pengamanan Fase 9 masih menunggu masuk `main`; seed 30 kasus sintetis hanya untuk demo eksplisit dan bukan validasi klinis. Fitur P2 yang belum tersedia: templat balasan cepat dokter (DR-04), profil dokter (DR-08), dan pencadangan admin (AD-05).

## Dokumentasi

- [Spesifikasi kebutuhan](Software_Requirements_Specification_SRS_CampusWell_v0_2.md)
- [Spesifikasi CDS v2.2](Spesifikasi_CDS_CampusWell_v2_2.md)
- [Desain UI](DesainUI.md)
- [Urutan pengerjaan](UrutanPengerjaan.md)
