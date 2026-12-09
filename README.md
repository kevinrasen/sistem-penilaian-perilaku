# Sistem Penilaian Perilaku

Aplikasi Laravel 11 untuk penilaian perilaku pegawai lintas perangkat daerah Kota Bekasi, dengan pengelolaan terpusat BKPSDM. Kebutuhan dan kebijakan produk berada pada [PRD.md](PRD.md), khususnya bagian 10.

## Peran dan Akses

- **BKPSDM / Super Admin**: mengelola OPD/subunit, akun dan penugasan Admin OPD, pegawai, impor Excel, instrumen/skala, versi, periode, dan pengingat; monitoring lintas OPD.
- **Admin OPD**: hanya membaca dashboard, monitoring, visualisasi, rekap, laporan, dan ekspor OPD sendiri. Tidak dapat mengelola pegawai, periode, instrumen, atau organisasi.
- **Kadis, Kabid, Staff**: menilai pasangan yang ditugaskan dalam OPD sendiri sesuai matriks jabatan/bidang; mengubah profil pribadi.
- Semua peran dapat mengubah foto, nama panggilan, telepon, email, dan password sendiri. Perubahan email/password memerlukan password saat ini. NIP dikelola BKPSDM, bersifat unik bila terisi, dan read-only pada profil pribadi.

Admin lama tetap memakai kredensial yang sama, tetapi menjadi **Admin OPD DISKOMINFOSTANDI** setelah migrasi. Akun BKPSDM terpisah; tidak ada konversi otomatis akun lama menjadi Super Admin.

## Fitur

- Landing page publik dengan Login dan Masuk ke Sistem; sidebar pada halaman aplikasi.
- Manajemen unit kerja/OPD dan subunit/bidang, status aktif/nonaktif, serta penugasan pegawai.
- Instrumen global atau khusus OPD, pertanyaan dinamis dan berurutan, skala integer, label nilai, dan kategori warna.
- Versi draft dapat diedit; versi terbit/nonaktif dikunci. Perubahan menggunakan versi baru tanpa mengubah jawaban historis.
- Satu periode terbuka per OPD. OPD berbeda dapat membuka periode bersamaan; peserta dan tugas tidak melintasi OPD.
- Monitoring dikelompokkan per penilai dengan rincian target inline, filter bidang/jenjang, serta pagination 10/25/50/100 penilai.
- Filter pegawai menyelaraskan statistik, spider chart per aspek, dan bubble chart per pertanyaan maupun pegawai.
- Impor Excel: template, pratinjau, validasi seluruh baris, lalu konfirmasi atomik.
- Rekap, laporan individual, ekspor CSV untuk Excel, dan cetak/simpan PDF melalui browser.
- Profil NIP tanpa bio. Riwayat Penilaian sementara nonaktif; data arsip tetap tersedia melalui filter periode.
- Logo Diskom yang sudah diunggah tetap dipakai dan tidak dapat diubah melalui website.

## Menjalankan Lokal

Gunakan PHP **8.3** dari Laragon pada laptop ini, agar tidak memakai PHP 8.5 yang menghasilkan peringatan konstanta PDO pada dependensi Laravel lama.

1. Nyalakan MySQL melalui Laragon, XAMPP, atau Windows service sesuai instalasi database yang digunakan.
2. Buka PowerShell pada folder project:

~~~powershell
cd "D:\Sistem Penilaian Perilaku"
npm run dev
~~~

3. Buka [http://127.0.0.1:8000](http://127.0.0.1:8000).
4. Tekan `Ctrl+C` pada terminal untuk menghentikan Laravel dan Vite sekaligus. Hentikan server project yang sebelumnya berjalan sebelum menjalankan perintah ini agar tidak ada server ganda.

`npm run dev` menjalankan Laravel melalui `run.ps1` (PHP 8.3 dari Laragon) dan Vite sekaligus. Buka port Laravel yang tercetak pada terminal, biasanya 8000; port 5173 melayani aset frontend. MySQL tetap perlu dinyalakan terlebih dahulu.

Untuk menjalankan backend saja, gunakan `.\run.ps1`; untuk Vite saja, gunakan `npm run dev:assets`. Jika membutuhkan port backend lain, gunakan `.\run.ps1 -Port 8001` dengan `npm run dev:assets` pada terminal terpisah.

## Instalasi pada Database Baru

1. `composer install` dan `npm ci`.
2. Salin `.env.example` menjadi `.env`, lalu `php artisan key:generate`.
3. Konfigurasikan database pada `.env`; untuk SQLite buat file `database/database.sqlite`.
4. `php artisan migrate`.
5. Opsional `php artisan db:seed` **hanya pada database demo baru**. Jangan memakai `migrate:fresh` atau seed ulang pada database yang memiliki data nyata.
6. Buat akun pengelola pusat:

~~~powershell
php artisan app:create-bkpsdm bkpsdm@bekasi.go.id
~~~

Perintah menampilkan password acak sekali saat akun dibuat. Password tidak dicatat dalam repository. Akun yang sudah ada tidak ditimpa.

7. `npm run build` lalu `php artisan serve`.

Seeder demo menyediakan `admin@bekasi.go.id` / `password` sebagai **Admin OPD**, bukan BKPSDM. Akun demo hanya untuk pengembangan.

## Alur BKPSDM

1. **Perangkat Daerah**: tambah OPD dan subunit dengan kode unik.
2. **Manajemen Pegawai**: tambah akun, pilih peran, OPD, subunit, dan NIP; gunakan role Admin OPD untuk pemantau lokal.
3. **Manajemen Instrumen**: buat draft, tentukan pertanyaan/skala/kategori, lalu terbitkan.
4. **Periode Penilaian**: pilih OPD, versi instrumen terbit, peserta, serta tanggal WIB; simpan draft lalu buka.
5. Pantau tugas/hasil dan kirim pengingat; tutup lalu arsipkan periode.

Tidak ada periode baru yang dibuka otomatis. Periode awal dan instrumen lama dipertahankan sebagai arsip/versi awal. Instrumen yang dinonaktifkan tidak dapat diterapkan pada periode baru, tetapi periode yang sudah berlangsung dan hasil lama tetap tersedia.

Pembukaan kembali ditolak bila struktur/kelayakan pasangan berubah sejak tugas dibuat. Buat periode baru agar snapshot lama tidak ditulis ulang. Snapshot jenjang historis yang belum diketahui tetap kosong.

## Impor Excel

Route `/admin/employees/import` hanya untuk BKPSDM. Unduh template dengan kolom:

~~~text
nama | nip | email | kode_opd | kode_subunit | level_dinas | status_akun
~~~

- Satu sheet `.xlsx`, maksimal 2 MB dan 500 baris data, tanpa formula.
- NIP disimpan sebagai teks untuk menjaga nol awal/digit panjang. NIP opsional, hanya digit, maksimal 40 karakter, dan unik bila terisi.
- `level_dinas`: `kadis`, `kabid`, atau `staff`; akun administratif tidak dibuat/diubah lewat impor.
- `status_akun`: `aktif` atau `nonaktif`.
- Kode OPD harus sesuai tujuan, kode subunit terdaftar/aktif dan wajib untuk Kabid/Staff.
- Mode tambah menolak email yang sudah ada; mode perbarui memerlukan email yang sudah ada pada OPD tujuan.
- Pratinjau berlaku 30 menit, terikat akun/sesi, dan divalidasi ulang sebelum konfirmasi. Tidak ada penyimpanan sebagian.
- Akun baru **selalu nonaktif** sampai BKPSDM menetapkan password awal pada form Ubah Pegawai dan mengaktifkannya. Distribusikan kredensial melalui prosedur resmi instansi.
- Mode perbarui tidak mengganti password lama. Akun yang masih memerlukan password awal tidak dapat diaktifkan melalui impor.

## Nilai dan Visualisasi

Jumlah pertanyaan mengikuti versi, antara 1 dan 100. Skor integer langkah 1, rentang operasional -1000 sampai 1000, dengan minimum < maksimum. Ini batas teknis, bukan kebijakan nilai resmi instansi.

Rata-rata sementara: jumlah skor seluruh laporan valid / (jumlah penilai valid x jumlah pertanyaan). Versi baru menampilkan rata-rata skala asli dan **tidak otomatis dikalikan 10**. Hanya versi awal mempertahankan konversi sementara lama ke skala 100.

Warna mengikuti batas versi; versi awal memakai merah <6, kuning 6-<8, hijau >=8. Batas eksplorasi pada visualisasi tidak mengubah konfigurasi resmi. Bubble per pertanyaan menghitung jawaban mentah; bubble pegawai memperbesar luas berdasarkan jumlah laporan rendah. Spider chart memakai rata-rata per aspek; instrumen dengan kurang dari tiga pertanyaan memakai bar chart. Laporan invalid dikecualikan, bukan diberi nilai nol.

Rumus, bobot, kategori, dan aturan rekomendasi resmi masih harus dikonfirmasi kepada instansi. Rekomendasi Ya/Tidak adalah pendapat penilai, bukan keputusan promosi otomatis. Tidak ada klaim kesetaraan antar-OPD dengan skala berbeda.

## Halaman

| Route | Akses |
| --- | --- |
| `/`, `/login` | Publik |
| `/dashboard`, `/profile` | Sesuai peran / profil sendiri |
| `/admin/units`, `/admin/instruments` | BKPSDM |
| `/admin/employees`, `/admin/employees/import`, `/admin/periods` | BKPSDM |
| `/admin/monitoring`, `/admin/visualizations`, `/admin/summary`, `/admin/reports` | BKPSDM atau Admin OPD dalam cakupannya |
| `/admin/summary/export` | Ekspor sesuai cakupan/filter |
| `/admin/history` | Nonaktif; redirect ke dashboard |
| `/assessments`, `/assessment/{target}` | Penilai dengan tugas sah |
| `/employees/{user}/profile`, `/employees/{user}/photo` | Pemilik, pengelola sesuai cakupan, atau pasangan penilaian sah |

## File dan Pengujian

Foto profil privat menerima JPG/PNG/WebP, maksimal 2 MB dan 4096 x 4096 piksel. NIP tidak ditampilkan kepada rekan penilai; profil aktif pegawai pindahan tidak otomatis dapat diakses Admin OPD asal. Bio lama tetap tersimpan tetapi tidak ditampilkan/diedit.

Logo per OPD mengikuti `work_units.logo_path` pada disk privat, diubah lewat pemeliharaan project, bukan website. Foto landing berada di `public/images/pemkot-bekasi.jpeg`, dengan sumber/atribusi pada footer.

~~~powershell
php artisan test
node --test tests/js/*.test.mjs
npm run build
~~~

Tes PHP memakai SQLite terisolasi, termasuk migrasi dan penjagaan data historis. Tes JavaScript memeriksa batas warna, distribusi skor, filter pegawai, dan luas bubble.

Aset grafik dapat dipakai dari hasil build tanpa menjalankan Vite. Untuk pengembangan frontend dan backend bersama, gunakan `npm run dev`. Jika backend sudah berjalan sendiri, gunakan `npm run dev:assets` di terminal lain. Jika Vite sudah berhenti tetapi browser masih mencari port 5173, hapus hanya penanda cache `public/hot` lalu jalankan `npm run build`.

Cadangan migrasi lokal tersimpan di disk privat dan tidak masuk Git. Jangan commit `.env`, password, data backup, atau berkas profil.
