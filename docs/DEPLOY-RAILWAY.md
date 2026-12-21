# Deploy SIKAP ke Railway

Panduan ini untuk **demo skripsi**: data sintetis `ThesisDemoSeeder`, satu instansi. Untuk penerapan resmi, data pegawai sebaiknya disimpan di server milik instansi (lihat catatan di akhir).

Disusun 2026-12-21 dari dokumentasi Railway saat itu. Railway sering memperbarui tampilan dan nama menu, jadi bila ada yang berbeda, ikuti nama terdekat di dashboard.

## Yang sudah disiapkan di repo

| Berkas | Fungsi |
|---|---|
| `scripts/railway-predeploy.sh` | Menjalankan `php artisan migrate --force` setiap deploy. Bila `SIKAP_SEED_DEMO=true`, juga mengisi data demo. Kalau gagal, deploy dibatalkan dan versi lama tetap jalan. |
| `bootstrap/app.php` | Mempercayai proxy HTTPS Railway bila `TRUSTED_PROXIES=*`, sehingga tautan dan formulir memakai `https://`. |
| `database/seeders/ThesisDemoSeeder.php` | Dilewati otomatis bila database sudah berisi akun, jadi data tidak tertimpa walau seeder terpanggil lagi. |

Railway membangun aplikasi dengan **Railpack**, yang mengenali Laravel dari berkas `artisan`. Railpack otomatis menjalankan `composer install`, `npm run build` (aset Vite), dan cache konfigurasi/route/view, lalu menyajikan aplikasi dengan FrankenPHP dari folder `public/`. Tidak perlu Dockerfile.

## Langkah 1: Buat proyek dan database

1. Masuk ke [railway.com](https://railway.com) dengan akun GitHub.
2. **New Project → Deploy from GitHub repo →** pilih `kevinrasen/sistem-penilaian-perilaku`, branch `main`. Railway langsung mencoba build; build pertama boleh gagal karena variabel belum diisi.
3. Di kanvas proyek: **+ New → Database → MySQL**. Biarkan namanya `MySQL`, karena nama ini dipakai di referensi variabel di bawah.

## Langkah 2: Buat APP_KEY

Jalankan di laptop (root repo), lalu salin hasilnya:

```bash
php artisan key:generate --show
```

Hasilnya berbentuk `base64:...`. Jangan pakai `APP_KEY` dari `.env` lokal, dan jangan commit kunci ini.

## Langkah 3: Isi variabel service aplikasi

Buka service aplikasi → **Variables → Raw Editor**, tempel lalu sesuaikan `APP_KEY`:

```env
APP_NAME=SIKAP
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GANTI_DENGAN_HASIL_LANGKAH_2
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
APP_LOCALE=id
TRUSTED_PROXIES=*

LOG_CHANNEL=stderr
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_EXPIRE_ON_CLOSE=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

RAILPACK_SKIP_MIGRATIONS=true
SIKAP_SEED_DEMO=true
```

Penjelasan singkat:
- `APP_DEBUG=false` wajib. Kalau `true`, pesan error menampilkan isi konfigurasi, termasuk password database.
- `${{MySQL.MYSQLHOST}}` dan sejenisnya adalah referensi Railway ke variabel service MySQL. Railway mengisinya otomatis.
- `LOG_CHANNEL=stderr`: log tampil di tab **Logs** Railway. Berkas log di server tidak permanen.
- `RAILPACK_SKIP_MIGRATIONS=true`: Railpack bawaannya menjalankan migrasi saat container mulai. Migrasi sudah dijalankan oleh skrip pre-deploy, jadi yang bawaan dimatikan agar tidak dobel.
- `SIKAP_SEED_DEMO=true` **hanya untuk deploy pertama** (lihat Langkah 7).

## Langkah 4: Atur deploy

Buka service aplikasi → **Settings**:

| Pengaturan | Isi |
|---|---|
| Pre-Deploy Command | `sh scripts/railway-predeploy.sh` |
| Healthcheck Path | `/up` |
| Restart Policy | On Failure |

`/up` adalah route kesehatan bawaan Laravel 11 (`bootstrap/app.php`). Railway baru mengalihkan pengunjung ke versi baru setelah `/up` menjawab.

## Langkah 5: Volume untuk foto pegawai

Foto profil dan berkas impor disimpan di `storage/app`. Tanpa volume, berkas itu hilang setiap deploy ulang.

1. Klik kanan kanvas → **Volume**, hubungkan ke service aplikasi.
2. **Mount path:** `/app/storage/app` (Railway menaruh kode aplikasi di `/app`).

## Langkah 6: Domain publik

Service aplikasi → **Settings → Networking → Generate Domain**. Hasilnya berbentuk `nama-acak.up.railway.app`. `APP_URL` otomatis mengikuti domain ini lewat `${{RAILWAY_PUBLIC_DOMAIN}}`.

## Langkah 7: Deploy dan isi data demo

1. Klik **Deploy** (atau push ke `main`). Pantau tab **Deployments**: build → pre-deploy (migrasi dan seeder) → healthcheck.
2. Setelah berhasil, buka domain dan uji alur: landing → Login (`admin@sikap.test` / `password`) → Dashboard → Keluar.
3. **Hapus variabel `SIKAP_SEED_DEMO`**. Seeder sudah aman bila terpanggil lagi, tetapi variabel ini tidak perlu dibiarkan.

## Langkah 8: Amankan akun demo

Semua akun demo memakai password `password` dan alamat Railway bisa dibuka siapa saja. Sebelum membagikan tautan:
- Ganti password akun yang akan dipakai saat demo (minimal `admin@sikap.test` dan `kadis@sikap.test`) lewat menu **Profil Saya**.
- Bagikan tautan hanya ke dosen atau penguji.

Login tetap dibatasi 10 percobaan per menit (W15).

## Deploy berikutnya

Setiap push ke `main` otomatis memicu build dan deploy. Migrasi baru ikut dijalankan oleh skrip pre-deploy, jadi kejadian tabel `activity_logs` yang belum dibuat (2026-12-18) tidak akan terulang di server.

## Bila ada masalah

| Gejala | Kemungkinan penyebab dan solusi |
|---|---|
| Halaman 500 setelah deploy | Buka tab **Logs**. Paling sering: `APP_KEY` kosong atau variabel database salah. |
| Error "could not find driver" | Ekstensi MySQL PHP belum terpasang. Tambah variabel `RAILPACK_PHP_EXTENSIONS=pdo_mysql`, lalu deploy ulang. |
| Gaya tampilan hilang, atau formulir ditolak dengan pesan "mixed content" di konsol browser | `TRUSTED_PROXIES=*` atau `APP_URL` belum diisi. |
| Halaman 419 (sesi kedaluwarsa) setiap kali login | `SESSION_SECURE_COOKIE=true` tetapi situs dibuka lewat `http://`. Buka dengan `https://`. |
| Gagal unggah foto ("Foto gagal disimpan") | Volume terpasang sebagai root sehingga aplikasi tidak bisa menulis. Tambah `RAILWAY_RUN_UID=0`, deploy ulang. |
| Pre-deploy gagal di migrasi | Database belum siap, atau ada migrasi yang error. Lihat log pre-deploy; versi lama tetap berjalan. |

Belum diuji langsung di Railway: izin tulis volume, versi PHP yang dipilih Railpack, dan perlu tidaknya `RAILPACK_PHP_EXTENSIONS`. Railpack memilih versi PHP dari `composer.json` (`^8.2`); cek baris versi PHP di log build. Laravel 11 resminya mendukung PHP 8.2–8.4, tetapi PHP 8.5 juga berjalan berkat penyesuaian di `bootstrap/app.php` (W7).

## Biaya

Railway menagih sesuai pemakaian (CPU, memori, penyimpanan) untuk aplikasi dan MySQL. Untuk demo dengan sedikit pengunjung, biayanya kecil, tetapi cek harga dan paket terbaru di halaman Pricing Railway sebelum mulai. Bila demo selesai, hapus proyek agar tagihan berhenti.

## Untuk penerapan resmi di instansi

Railway menyimpan data di luar negeri. Untuk data penilaian pegawai sungguhan, gunakan server instansi atau pusat data Pemkot Bekasi, yang biasanya dikelola Diskominfostandi. Langkahnya serupa: PHP 8.2–8.4, MySQL, `npm run build`, `php artisan migrate --force` setiap pembaruan, `storage/app` di disk permanen, dan HTTPS. Yang berbeda: `ThesisDemoSeeder` **tidak** dipakai, akun dibuat lewat Manajemen Pegawai atau impor Excel.
