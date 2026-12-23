# SIKAP: Sistem Penilaian Perilaku

Aplikasi Laravel 11 untuk penilaian perilaku pegawai antarrekan di perangkat daerah Kota Bekasi. Kebutuhan produk ada di [PRD.md](PRD.md); dokumentasi lain diindeks di [docs/README.md](docs/README.md).

Lingkup skripsi: satu instansi, Diskominfostandi, dengan aktor Admin OPD, Pimpinan (Kepala Dinas), dan Pegawai. Fitur tingkat BKPSDM (Super Admin, kelola OPD) tetap ada di sistem, tetapi di luar lingkup skripsi.

## Peran dan akses

| Peran | Hak |
|---|---|
| **Super Admin (BKPSDM)** | Semua hak Admin OPD untuk seluruh OPD, ditambah menambah dan mengubah OPD |
| **Admin OPD** | Mengelola data unitnya sendiri: pegawai dan akun, impor Excel, bidang/subunit, instrumen, periode, monitoring, visualisasi, rekap dan ekspor, log aktivitas |
| **Kadis (Pimpinan)** | Menilai Kabid, serta melihat dashboard evaluasi, visualisasi, dan rekap secara baca-saja, tanpa identitas penilai |
| **Kabid, Staf** | Menilai pasangan yang ditugaskan sesuai aturan jenjang dan bidang, serta melihat riwayat penilaian sendiri |

Aturan menilai (`User::canEvaluate`): selisih jenjang paling banyak satu tingkat, bidang sama (kecuali Kadis), satu unit, akun aktif, dan bukan diri sendiri. Setiap peran bisa mengubah foto, nama panggilan, telepon, email, dan password sendiri; email dan password memerlukan password saat ini.

## Fitur utama

- Landing page publik, login dengan pembatasan 10 percobaan per menit, sesi berakhir saat browser ditutup.
- Manajemen pegawai dan akun dalam satu tabel `users`, termasuk impor Excel dengan pratinjau dan konfirmasi atomik.
- Instrumen berversi: draf bisa diubah, versi terbit dikunci; perubahan dibuat sebagai versi baru.
- Periode penilaian per OPD (draf → dibuka → ditutup → diarsipkan). Tugas penilaian dibuat saat periode dibuka, beserta snapshot nama, bidang, dan jenjang.
- Monitoring progres per penilai, dengan tautan langsung ke Laporan Penilaian.
- Visualisasi: radar untuk satu pegawai, pita sebaran jawaban per aspek, dan daftar peringkat pegawai.
- Rekap dan ekspor CSV, Excel, serta cetak/PDF, dengan perlindungan formula injection.
- Riwayat penilaian untuk penilai dan log aktivitas (hanya tambah, tidak bisa diubah) untuk Admin.
- Antarmuka dan pesan berbahasa Indonesia.

## Menjalankan lokal

Prasyarat: Laragon dengan PHP **8.3** dan MySQL, serta Node.js. Jalankan dari PowerShell di folder project.

| Perintah | Fungsi |
|---|---|
| `npm run dev` | Laravel (port 8000) dan Vite sekaligus, memakai MySQL `sisfor_perilaku` dari `.env`. Migrasi baru dijalankan otomatis sebelum server menyala. Nyalakan MySQL Laragon terlebih dahulu. |
| `npm run dev:demo` | Laravel (port **8001**) dan Vite dengan database demo `database/demo.sqlite` berisi `MultiOpdDemoSeeder` (tiga OPD dan Super Admin). Dibuat otomatis saat pertama kali; database demo lama satu OPD ditambah otomatis. MySQL kerja tidak tersentuh. |
| `npm run demo:reset` | Mengosongkan dan mengisi ulang database demo. |
| `npm run build` | Membangun aset Vite (grafik) ke `public/build`. |

Jalankan `npm run dev` atau `npm run dev:demo`, jangan keduanya sekaligus. Tekan `Ctrl+C` untuk menghentikan Laravel dan Vite. Server saja: `.\run.ps1` (opsi `-Port`, `-Demo`, `-ResetDemo`, `-NoServe`).

Akun demo (`npm run dev:demo` dan situs Railway), semuanya dengan password `password`. Seluruh data demo sintetis.

| OPD | Akun |
|---|---|
| Pusat | `superadmin@sikap.test` (Super Admin BKPSDM, melihat dan mengelola semua OPD) |
| DISKOMINFOSTANDI (lingkup skripsi) | `admin@sikap.test`, `kadis@sikap.test`, `kabid1@sikap.test` s.d. `kabid4@sikap.test`, `staff{bidang}.{nomor}@sikap.test` (misalnya `staff1.2@sikap.test`) |
| BKPSDM | `admin.bkpsdm@sikap.test`, `kadis.bkpsdm@sikap.test`, `kabid{1-3}.bkpsdm@sikap.test`, `staff{1-3}.{1-3}.bkpsdm@sikap.test` |
| DISDUKCAPIL | `admin.dukcapil@sikap.test`, `kadis.dukcapil@sikap.test`, `kabid{1-3}.dukcapil@sikap.test`, `staff{1-3}.{1-3}.dukcapil@sikap.test` |

Screenshot dan pengujian skripsi tetap memakai `ThesisDemoSeeder` (satu OPD). Data DISKOMINFOSTANDI di kedua seeder sama.

## Instalasi pada database baru

1. `composer install` dan `npm ci`.
2. Salin `.env.example` menjadi `.env`, lalu `php artisan key:generate`.
3. Atur koneksi database di `.env`, lalu `php artisan migrate`.
4. Data demo: `php artisan db:seed --class=MultiOpdDemoSeeder` (tiga OPD dan Super Admin) atau `--class=ThesisDemoSeeder` (satu OPD, lingkup skripsi). Keduanya hanya mengisi database kosong atau database demo; database berisi akun lain dilewati. Jangan memakai `migrate:fresh` pada database berisi data nyata.
5. Akun pengelola pusat (opsional, di luar lingkup skripsi): `php artisan app:create-bkpsdm <email>`. Password acak ditampilkan sekali dan tidak disimpan di repo.
6. `npm run build`.

## Deploy

Panduan deploy ke Railway untuk demo skripsi: [docs/DEPLOY-RAILWAY.md](docs/DEPLOY-RAILWAY.md). Setiap push ke `main` otomatis ter-deploy, dan migrasi dijalankan oleh `scripts/railway-predeploy.sh`. Untuk penerapan resmi, gunakan server instansi.

## Impor Excel

Menu Manajemen Pegawai → Impor Excel. Unduh template dengan kolom:

~~~text
nama | nip | email | kode_opd | kode_subunit | level_dinas | status_akun
~~~

- Satu sheet `.xlsx`, maksimal 2 MB dan 500 baris data, tanpa formula.
- NIP disimpan sebagai teks, opsional, hanya digit, dan unik bila terisi.
- `level_dinas`: `kadis`, `kabid`, atau `staff`. Akun administratif tidak dibuat lewat impor.
- Mode tambah menolak email yang sudah ada; mode perbarui memerlukan email yang sudah ada di OPD tujuan.
- Pratinjau berlaku 30 menit dan divalidasi ulang saat konfirmasi. Tidak ada penyimpanan sebagian.
- Akun baru selalu nonaktif sampai Admin menetapkan password awal di Manajemen Pegawai dan mengaktifkannya.

## Nilai dan visualisasi

Rata-rata = jumlah skor laporan valid / (jumlah laporan valid × jumlah butir), semua butir berbobot sama, dibulatkan di akhir. Nilai konversi = rata-rata × pengali versi instrumen (versi awal ×10; versi baru tanpa pengali sampai ditetapkan). Laporan tidak lengkap dikecualikan, bukan diberi nilai nol.

Kategori Rendah/Sedang/Tinggi memakai batas per versi (bawaan 60% dan 80% dari skala maksimum) dan berstatus **sementara**. Rumus, bobot, kategori, dan aturan rekomendasi resmi masih harus dikonfirmasi instansi. "Pendapat penilai" (Ya/Tidak) adalah opini, bukan keputusan.

## Pengujian

~~~powershell
php artisan test
node --test tests/js/<berkas>.test.mjs
~~~

Test PHP memakai SQLite di memori. Test JavaScript dijalankan per berkas. Black Box BB-01 s.d. BB-22 bisa dijalankan ulang dengan skrip di [docs/draf-skripsi/blackbox/](docs/draf-skripsi/blackbox/README.md).

Jangan commit `.env`, password, cadangan database, atau berkas pribadi pegawai.
