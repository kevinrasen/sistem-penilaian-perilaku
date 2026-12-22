# Deploy SIKAP ke Railway

Panduan ini untuk **situs demo**: data sintetis `MultiOpdDemoSeeder`, yaitu data skripsi (Diskominfostandi) ditambah Super Admin BKPSDM dan dua OPD lain. Untuk penerapan resmi, data pegawai sebaiknya disimpan di server milik instansi (lihat catatan di akhir).

**Status:** sudah dipakai untuk deploy sungguhan pada 2026-12-21 (Railway CLI 5.91.2, commit `a96fc8a`) dan berhasil. Alur landing → login → dashboard → visualisasi → unggah foto → logout diuji di situs live tanpa error. Bagian "Hasil deploy 2026-12-21" mencatat apa yang terjadi saat itu.

Railway sering memperbarui tampilan dan nama menu. Bila ada yang berbeda, ikuti nama terdekat di dashboard.

Ada dua cara: lewat **dashboard** (klik-klik, Langkah 1–8), atau lewat **CLI** (perintah terminal, bagian "Cara cepat lewat CLI"). Hasilnya sama.

## Yang sudah disiapkan di repo

| Berkas | Fungsi |
|---|---|
| `scripts/railway-predeploy.sh` | Menjalankan `php artisan migrate --force` setiap deploy. Bila `SIKAP_SEED_DEMO=true`, juga mengisi data demo. Kalau gagal, deploy dibatalkan dan versi lama tetap jalan. |
| `bootstrap/app.php` | Mempercayai proxy HTTPS Railway bila `TRUSTED_PROXIES=*`, sehingga tautan dan formulir memakai `https://`. |
| `database/seeders/MultiOpdDemoSeeder.php` | Mengisi database kosong, atau menambah Super Admin dan dua OPD ke data demo skripsi yang sudah ada. Dilewati bila Super Admin sudah ada atau database berisi akun selain demo, jadi data tidak tertimpa walau seeder terpanggil lagi. |

Railway membangun aplikasi dengan **Railpack**, yang mengenali Laravel dari berkas `artisan`. Tanpa pengaturan tambahan, Railpack:
- memilih **PHP 8.2** (versi terendah yang cocok dengan `"php": "^8.2"` di `composer.json`);
- memasang ekstensi yang dibutuhkan Laravel, **termasuk `pdo_mysql`**;
- menjalankan `composer install`, `npm install`, dan `npm run build` (aset Vite);
- menyimpan cache konfigurasi, event, route, dan view **saat build**;
- menyajikan aplikasi dengan FrankenPHP dari folder `public/`.

Tidak perlu Dockerfile. Karena cache konfigurasi dibuat saat build, **perubahan variabel baru berlaku setelah build ulang**, bukan sekadar restart.

## Langkah 1: Buat proyek dan database

1. Masuk ke [railway.com](https://railway.com) dengan akun GitHub.
2. **New Project → Deploy from GitHub repo →** pilih `kevinrasen/sistem-penilaian-perilaku`, branch `main`. Railway langsung membangun dan menyalakan aplikasi. Status "Online" di tahap ini belum berarti aplikasi bisa dipakai, karena variabel dan database belum ada.
3. Di kanvas proyek: **+ New → Database → MySQL**. Biarkan namanya `MySQL`, karena nama ini dipakai di referensi variabel di bawah. Railway memasang MySQL 9 lengkap dengan volume datanya sendiri.

## Langkah 2: Buat APP_KEY

Jalankan di laptop (root repo), lalu salin hasilnya dari terminal:

```bash
php artisan key:generate --show --no-ansi
```

Hasilnya berbentuk `base64:` diikuti 44 karakter (total 51 karakter). Jangan pakai `APP_KEY` dari `.env` lokal, dan jangan commit kunci ini.

`--no-ansi` penting bila hasilnya disalurkan ke perintah lain. Tanpa opsi itu, kunci ikut membawa kode warna terminal (`\x1b[33m...`) dan Laravel menolaknya. Ini terjadi saat deploy 2026-12-21.

## Langkah 3: Isi variabel service aplikasi

Buka service aplikasi → **Variables → Raw Editor**, tempel lalu sesuaikan `APP_KEY`:

```env
APP_NAME=SIKAP
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GANTI_DENGAN_HASIL_LANGKAH_2
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
APP_LOCALE=id
APP_DEMO=true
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
- `${{MySQL.MYSQLHOST}}` dan sejenisnya adalah referensi Railway ke variabel service MySQL. Hasilnya: host `mysql.railway.internal` (jaringan privat), port 3306, database `railway`, user `root`.
- `APP_URL` baru berisi `https://` saja sampai domain publik dibuat (Langkah 6). Setelah itu terisi otomatis.
- `APP_DEMO=true`: menampilkan pita kuning "Mode demo" di setiap halaman dan meminta mesin pencari tidak mengindeks situs (`<meta name="robots">` dan header `X-Robots-Tag`). Pakai untuk salinan pratinjau berisi akun demo; hapus atau isi `false` untuk penerapan resmi. Karena konfigurasi di-cache saat build, ubah variabel ini lalu jalankan `railway redeploy --from-source --yes`.
- `LOG_CHANNEL=stderr`: log tampil di tab **Logs** Railway. Berkas log di server tidak permanen.
- `RAILPACK_SKIP_MIGRATIONS=true`: Railpack bawaannya menjalankan migrasi saat container mulai. Migrasi sudah dijalankan oleh skrip pre-deploy, jadi yang bawaan dimatikan agar tidak dobel.
- `QUEUE_CONNECTION=sync`: SIKAP tidak memakai antrean, jadi tidak perlu service worker.
- `SIKAP_SEED_DEMO=true` **hanya untuk deploy pertama** (lihat Langkah 7).

## Langkah 4: Atur deploy

Buka service aplikasi → **Settings**:

| Pengaturan | Isi |
|---|---|
| Pre-Deploy Command | `sh scripts/railway-predeploy.sh` |
| Healthcheck Path | `/up` |
| Healthcheck Timeout | 300 |
| Restart Policy | On Failure, maksimal 5 kali |

`/up` adalah route kesehatan bawaan Laravel 11 (`bootstrap/app.php`). Railway baru mengalihkan pengunjung ke versi baru setelah `/up` menjawab.

## Langkah 5: Volume untuk foto pegawai

Foto profil dan berkas impor disimpan di `storage/app`. Tanpa volume, berkas itu hilang setiap deploy ulang.

1. Klik kanan kanvas → **Volume**, hubungkan ke service aplikasi.
2. **Mount path:** `/app/storage/app` (Railway menaruh kode aplikasi di `/app`).

Volume baru benar-benar terpasang pada deploy berikutnya. Sebelum itu, daftar volume bisa menampilkan "Attached to: N/A"; ini normal. Aplikasi bisa menulis ke volume tanpa pengaturan izin tambahan (`RAILWAY_RUN_UID` tidak diperlukan).

## Langkah 6: Domain publik

Service aplikasi → **Settings → Networking → Generate Domain**. Hasilnya berbentuk `nama-service-production.up.railway.app`. `APP_URL` otomatis mengikuti domain ini lewat `${{RAILWAY_PUBLIC_DOMAIN}}`.

## Langkah 7: Deploy dan isi data demo

1. Bangun ulang aplikasi dari kode terbaru: di tab **Deployments**, pilih deploy terakhir → **Redeploy**, atau push commit baru ke `main`. Pantau urutannya: build → pre-deploy (migrasi dan seeder) → healthcheck.
2. Setelah berhasil, buka domain dan uji alur: landing → **Masuk ke Sistem** → login `admin@sikap.test` / `password` → Dashboard Admin OPD → Visualisasi Penilaian → ikon **Keluar** di sidebar → kembali ke landing.
3. **Hapus variabel `SIKAP_SEED_DEMO`**. Seeder sudah aman bila terpanggil lagi, tetapi variabel ini tidak perlu dibiarkan. Menghapus variabel tidak selalu memicu deploy baru; perubahan itu ikut berlaku pada deploy berikutnya.

## Langkah 8: Amankan akun demo

Semua akun demo memakai password `password`, dan alamat Railway bisa dibuka siapa saja. Sebelum membagikan tautan:
- Ganti password akun yang akan dipakai saat demo. Hanya Super Admin yang bisa mengganti password sendiri lewat **Profil Saya**; akun lain diganti lewat **Data Pegawai → Edit** oleh Super Admin (semua OPD) atau Admin OPD (unitnya sendiri).
- Bagikan tautan hanya ke dosen atau penguji. Jangan tulis alamat situs demo di repo atau dokumen publik.

Login tetap dibatasi 10 percobaan per menit (W15).

### Menambah Super Admin dan OPD lain ke situs demo lama

Situs demo yang sudah berisi data satu OPD cukup diisi sekali lagi; data Diskominfostandi tidak berubah:

```bash
railway variable set SIKAP_SEED_DEMO=true --skip-deploys
railway redeploy --from-source --yes      # pre-deploy menjalankan MultiOpdDemoSeeder
railway variable delete SIKAP_SEED_DEMO
```

## Cara cepat lewat CLI

Ini perintah yang dipakai pada deploy 2026-12-21, dijalankan dari root repo di Git Bash. Pasang CLI sekali dengan `npm install -g @railway/cli`, lalu **login sendiri** dengan `railway login`, dan pastikan dengan `railway whoami`.

```bash
# Hubungkan folder ke proyek dan service yang dibuat di Langkah 1 (lihat ID-nya dengan: railway list --json)
railway link -p <PROJECT_ID> -e production -s sistem-penilaian-perilaku

# Database
railway add --database mysql
railway service link sistem-penilaian-perilaku   # "railway add" bisa memindahkan link ke service MySQL

# APP_KEY langsung ke Railway tanpa tampil di layar
php artisan key:generate --show --no-ansi | tr -d '\r\n' | railway variable set APP_KEY --stdin --skip-deploys

# Variabel lain (isi sama dengan Langkah 3; tanda kutip tunggal agar ${{...}} tidak diolah shell)
railway variable set --skip-deploys 'APP_NAME=SIKAP' 'APP_ENV=production' 'APP_DEBUG=false' \
  'APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}' 'APP_LOCALE=id' 'TRUSTED_PROXIES=*' \
  'DB_CONNECTION=mysql' 'DB_HOST=${{MySQL.MYSQLHOST}}' ...   # dan seterusnya

# Domain dan volume. MSYS_NO_PATHCONV=1 wajib di Git Bash: tanpa itu /app/storage/app
# diubah menjadi path Windows dan ditolak ("Mount path must start with a /").
railway domain
MSYS_NO_PATHCONV=1 railway volume add -m /app/storage/app

# Pre-deploy dan healthcheck belum punya perintah CLI; atur lewat API GraphQL Railway.
# SERVICE_ID dan ENV_ID ada di keluaran "railway status".
MSYS_NO_PATHCONV=1 railway api 'mutation($sid: String!, $eid: String!) {
  serviceInstanceUpdate(serviceId: $sid, environmentId: $eid, input: {
    preDeployCommand: ["sh scripts/railway-predeploy.sh"], healthcheckPath: "/up",
    healthcheckTimeout: 300, restartPolicyType: ON_FAILURE, restartPolicyMaxRetries: 5 }) }' \
  --raw-var sid=<SERVICE_ID> --raw-var eid=<ENV_ID>

# Bangun ulang dari kode terbaru (bukan sekadar restart), lalu pantau
railway redeploy --from-source --yes
railway deployment list
railway logs -b <DEPLOYMENT_ID>   # log build
railway logs -d <DEPLOYMENT_ID>   # log pre-deploy dan aplikasi

# Setelah data demo masuk
railway variable delete SIKAP_SEED_DEMO
```

Untuk mengecek variabel tanpa membuka nilai rahasia, gunakan `railway variables --json` dan tampilkan nama kuncinya saja.

## Deploy berikutnya

Setiap push ke `main` otomatis memicu build dan deploy, **asalkan deploy otomatis aktif** (lihat di bawah). Migrasi baru ikut dijalankan oleh skrip pre-deploy, jadi kejadian tabel `activity_logs` yang belum dibuat (2026-12-18) tidak akan terulang di server.

### Mengaktifkan deploy otomatis dari GitHub

Repo publik tetap bisa dibangun walau Railway tidak punya izin ke repo itu, tetapi push **tidak** akan memicu deploy. Ini terjadi pada deploy 2026-12-21: service terhubung ke repo, namun tidak ada *deployment trigger*.

1. Beri izin aplikasi GitHub Railway ke repo: GitHub → **Settings → Applications → Railway → Configure**, lalu tambahkan `sistem-penilaian-perilaku` di **Repository access**. Bisa juga lewat dashboard Railway → service → **Settings → Source → Connect Repo**.
2. Pastikan trigger ada. Di dashboard: **Settings → Source**, branch `main`. Lewat CLI (ID dari `railway status`):

   ```bash
   MSYS_NO_PATHCONV=1 railway api 'mutation($pid: String!, $eid: String!, $sid: String!) {
     deploymentTriggerCreate(input: { projectId: $pid, environmentId: $eid, serviceId: $sid,
       branch: "main", provider: "github", repository: "kevinrasen/sistem-penilaian-perilaku" }) { id } }' \
     --raw-var pid=<PROJECT_ID> --raw-var eid=<ENV_ID> --raw-var sid=<SERVICE_ID>
   ```

   Bila izin GitHub belum diberikan, API menolak dengan pesan "no one in the project has access to it".
3. Uji dengan push kecil ke `main`, lalu cek `railway deployment list`: harus muncul deploy baru.

## Hasil deploy 2026-12-21

| Hal | Hasil |
|---|---|
| Builder | Railpack, image `dunglas/frankenphp:php8.2.37` |
| PHP | 8.2.37, dipilih dari `composer.json` |
| Ekstensi | Terpasang otomatis, termasuk `pdo_mysql`; `RAILPACK_PHP_EXTENSIONS` tidak diperlukan |
| Aset Vite | Dibangun otomatis; `/build/manifest.json` tersedia dan grafik di halaman Visualisasi tampil |
| Database | MySQL 9, terhubung lewat `mysql.railway.internal` |
| Pre-deploy | Seluruh 16 migrasi berjalan, lalu `ThesisDemoSeeder` mengisi 26 akun demo |
| Volume | Terpasang di `/app/storage/app` dan bisa ditulis (unggah foto berhasil) |
| HTTPS | Formulir dan tautan memakai `https://` (berkat `TRUSTED_PROXIES=*`) |
| Region | `iad` (Amerika Serikat bagian timur), bawaan Railway |
| Peringatan build | "Package-lock.json detected, assuming npm", tidak berpengaruh |
| Deploy otomatis | Awalnya tidak aktif (tidak ada trigger). Aktif setelah izin GitHub diberikan dan trigger `main` dibuat lewat API |

## Bila ada masalah

| Gejala | Kemungkinan penyebab dan solusi |
|---|---|
| Halaman 500 setelah deploy | Buka tab **Logs**. Paling sering: `APP_KEY` kosong, `APP_KEY` membawa kode warna (lihat Langkah 2), atau variabel database salah. |
| Variabel sudah diubah tetapi aplikasi tetap memakai nilai lama | Konfigurasi di-cache saat build. Bangun ulang dari kode (`railway redeploy --from-source` atau Redeploy di dashboard), bukan sekadar restart. |
| Error "could not find driver" | Ekstensi MySQL PHP belum terpasang. Pada deploy 2026-12-21 tidak terjadi; bila muncul, tambah variabel `RAILPACK_PHP_EXTENSIONS=pdo_mysql`, lalu deploy ulang. |
| Gaya tampilan hilang, atau formulir ditolak dengan pesan "mixed content" di konsol browser | `TRUSTED_PROXIES=*` atau `APP_URL` belum diisi. |
| Halaman 419 (sesi kedaluwarsa) setiap kali login | `SESSION_SECURE_COOKIE=true` tetapi situs dibuka lewat `http://`. Buka dengan `https://`. |
| Gagal unggah foto ("Foto gagal disimpan") | Volume belum terpasang atau tidak bisa ditulis. Cek `railway volume list`; bila "Attached to: N/A", deploy ulang. Bila masih gagal, tambah `RAILWAY_RUN_UID=0`. |
| "Mount path must start with a /" saat membuat volume lewat CLI | Git Bash mengubah path. Awali perintah dengan `MSYS_NO_PATHCONV=1`. |
| Push ke `main` tidak memicu deploy | Trigger deploy belum ada atau izin GitHub belum diberikan. Lihat "Mengaktifkan deploy otomatis dari GitHub". |
| Pre-deploy gagal di migrasi | Database belum siap, atau ada migrasi yang error. Lihat log pre-deploy; versi lama tetap berjalan. |

Versi PHP: Railpack memakai PHP 8.2, sesuai dukungan resmi Laravel 11 (8.2–8.4). Laptop pengembangan memakai PHP 8.3 (`npm run dev`) dan 8.5; keduanya berjalan berkat penyesuaian di `bootstrap/app.php` (W7).

## Biaya

Railway menagih sesuai pemakaian (CPU, memori, penyimpanan) untuk aplikasi dan MySQL. Volume aplikasi dan MySQL masing-masing berkapasitas 500 MB. Pantau tagihan di menu **Usage** dashboard Railway, atau dengan `railway usage`. Cek harga dan paket terbaru di halaman Pricing Railway. Bila demo selesai, hapus proyek agar tagihan berhenti.

## Untuk penerapan resmi di instansi

Railway menyimpan data di luar negeri (region `iad`, Amerika Serikat). Untuk data penilaian pegawai sungguhan, gunakan server instansi atau pusat data Pemkot Bekasi, yang biasanya dikelola Diskominfostandi. Langkahnya serupa: PHP 8.2–8.4, MySQL, `npm run build`, `php artisan migrate --force` setiap pembaruan, `storage/app` di disk permanen, dan HTTPS. Yang berbeda: seeder demo **tidak** dipakai, akun dibuat lewat Data Pegawai atau impor Excel.
