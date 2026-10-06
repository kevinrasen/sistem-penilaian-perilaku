# Sistem Penilaian Perilaku

Aplikasi penilaian perilaku pegawai DISKOMINFOSTANDI Kota Bekasi berbasis Laravel 11.

## Fitur

- Login dan logout pegawai.
- Peran Admin, Kadis, Kabid, dan Pegawai.
- Daftar pegawai yang dapat dinilai berdasarkan level jabatan dan bidang.
- Penilaian 10 aspek perilaku dengan skor 1 sampai 10.
- Rekomendasi kenaikan jabatan.
- Rekapitulasi penilaian dan rincian skor untuk admin.

## Teknologi

PHP 8.2 atau lebih baru, Laravel 11, Blade, Bootstrap 5, Vite, dan database yang didukung Laravel.

## Instalasi Lokal

1. Clone repository dan masuk ke folder project.
2. Jalankan `composer install` dan `npm ci`.
3. Salin `.env.example` menjadi `.env` (PowerShell: `Copy-Item .env.example .env`).
4. Jalankan `php artisan key:generate`.
5. Konfigurasikan database di `.env`. Untuk SQLite bawaan, buat file dengan `New-Item database/database.sqlite -ItemType File`.
6. Jalankan `php artisan migrate`. Untuk data demo pada database baru, jalankan `php artisan db:seed`.
7. Jalankan `npm run build`, lalu `php artisan serve`.
8. Buka `http://127.0.0.1:8000`.

Seeder menyediakan akun demo admin dengan email `admin@bekasi.go.id` dan password `password`. Gunakan akun tersebut hanya untuk pengembangan; ubah kredensial demo sebelum digunakan di lingkungan nyata.

## Pengembangan

Jalankan `npm run dev` untuk perubahan aset frontend selama pengembangan.
Jalankan `php artisan test` untuk pengujian.

## Sinkronisasi GitHub

Setelah remote `origin` dikonfigurasi, unggah perubahan dengan:

```sh
git add .
git commit -m "Update Sistem Penilaian Perilaku"
git push origin main
```

File `.env`, database SQLite lokal, dependensi, cache, dan log tidak disertakan dalam repository. Instal dependensi dan konfigurasikan `.env` pada setiap mesin yang menggunakan project ini.
