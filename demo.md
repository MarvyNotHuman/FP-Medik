# Panduan Demo CampusWell

Panduan ini merangkum persiapan dan alur presentasi singkat menggunakan data sintetis dari `CdsDemoSeeder`.

## Status Data Demo

| Akun | Yang bisa ditampilkan |
| --- | --- |
| `demo.normal@student.ac.id` | Kondisi normal |
| `demo.mandiri@student.ac.id` | Perhatian mandiri |
| `demo.fatigue@student.ac.id` | Risiko kelelahan dan riwayat 5 log dalam rentang minggu berjalan |
| `demo.followup@student.ac.id` | Episode keluhan lambung yang berlanjut ke hari ini |
| `demo.safety@student.ac.id` | Peringatan keselamatan RF-04 dan form detail keluhan lambung awal |

Kata sandi semua akun adalah `password`.

**Check-in mingguan:** sudah tersedia melalui `demo.fatigue`. Seeder membuat log pada hari ini dan empat hari sebelumnya, sehingga halaman Riwayat dapat menampilkan tren minggu berjalan. Data ini mencakup lima hari, bukan tujuh hari penuh.

**Form tindak lanjut keluhan lambung:** tersedia melalui `demo.followup`. Akun ini memiliki detail awal pada log kemarin dan episode aktif dengan durasi tersimpan. Log hari ini adalah tindak lanjut dengan keparahan yang berubah satu tingkat; form cukup meminta pembaruan keparahan, muntah, dan tanda bahaya, tanpa meminta durasi atau mengulang detail lengkap. Riwayat menampilkan detail awal dari hari sebelumnya.

## Persiapan Sebelum Presentasi

Lakukan persiapan di komputer demo sebelum audiens hadir:

1. Pastikan Laragon dan MySQL berjalan, lalu buka Laragon Terminal di folder proyek.
2. Jika database lokal belum dimigrasikan, jalankan:

   ```cmd
   php artisan migrate --seed
   ```

3. Buat atau perbarui skenario mahasiswa:

   ```cmd
   php artisan db:seed --class=CdsDemoSeeder
   ```

4. Jalankan aplikasi dan Vite di dua terminal Laragon:

   Terminal pertama:

   ```cmd
   php artisan serve
   ```

   Terminal kedua:

   ```cmd
   npm.cmd run dev
   ```

5. Buka `http://127.0.0.1:8000`, lalu uji login dan halaman yang akan ditampilkan.
6. Pastikan tanggal komputer sesuai tanggal demo. Seeder membuat data relatif terhadap tanggal saat perintah dijalankan.

Seeder mengisi atau memperbarui akun, log, evaluasi, dan episode demo; seeder tidak menghapus seluruh data lama. Jika database pernah dipakai untuk demo pada tanggal berbeda, periksa halaman Riwayat dan episode keluhan terlebih dahulu karena data lama mungkin masih ada.

## Alur Presentasi Singkat (Sekitar 5 Menit)

### 1. Tindak lanjut keluhan lambung — 2 menit

- Login sebagai `demo.followup@student.ac.id`.
- Di Beranda, klik **Ubah log hari ini** dan tunjukkan bahwa form tindak lanjut tidak meminta durasi atau detail lengkap lagi.
- Buka **Riwayat** untuk menunjukkan detail episode awal pada log kemarin.

### 2. Check-in mingguan — 1 menit

- Logout, lalu login sebagai `demo.fatigue@student.ac.id`.
- Tunjukkan ringkasan hasil dan tren tidur di Beranda.
- Buka menu **Riwayat**.
- Gunakan rentang **Minggu ini** (rentang bawaan halaman).
- Tunjukkan grafik dan ringkasan kebiasaan dari lima log yang disiapkan.

### 3. Peringatan keselamatan — 1 menit

- Logout, lalu login sebagai `demo.safety@student.ac.id`.
- Tunjukkan peringatan keselamatan pada Beranda. Skenario ini memuat RF-04.
- Jika waktu cukup, klik **Ubah log hari ini** untuk menunjukkan form detail keluhan lambung awal pada skenario ini.

### 4. Penutup — 1 menit

- Tekankan bahwa hasil CampusWell adalah skrining awal, bukan diagnosis.
- Sebutkan bahwa pengguna dapat melihat riwayat dan berkonsultasi melalui fitur klinik.

## Catatan Kelancaran Demo

- Siapkan akun dan halaman sebelum presentasi; jangan habiskan waktu presentasi untuk migrasi atau instalasi.
- Gunakan akun demo khusus dan data sintetis. Jangan gunakan data mahasiswa sungguhan.
- Skenario episode dan log bergantung pada tanggal saat seeder dijalankan. Jalankan seeder pada hari demo agar episode keluhan tetap aktif.
- Jika data pada akun demo berubah saat latihan, seeder dapat dijalankan kembali pada tanggal yang sama untuk memperbarui log, evaluasi, dan episode demo. Seeder bukan reset database: log dan episode dari tanggal lain tidak dihapus.
