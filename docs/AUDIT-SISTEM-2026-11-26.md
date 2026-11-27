# Audit SIKAP - 26 November 2026

Lingkup: audit kode alur BKPSDM, admin OPD dan pegawai, tes regresi, serta audit dependency terpasang. Tujuan pengguna: mengelola periode, menyelesaikan tugas dan menelusuri hasil tanpa kehilangan konteks. Ini laporan audit, belum implementasi perbaikannya.

## Temuan berprioritas

### P1 - Dependency memiliki advisory keamanan

`npm audit --json` melaporkan 12 paket terdampak: 2 critical, 7 high, 3 moderate. Paket langsung mencakup axios, concurrently, postcss dan vite; shell-quote merupakan salah satu paket transitif critical. Seluruh paket bermasalah tercatat di pohon devDependencies, tetapi kode dev dependency yang diimpor dapat ikut bundle browser. Label dev bukan bukti tidak ada dampak runtime. Sebagian advisory khusus Node/dev server tidak otomatis berlaku pada aplikasi browser.

`php composer.phar audit --format=summary` melaporkan 58 advisory pada 12 paket: guzzlehttp/guzzle (9), guzzlehttp/psr7 (4), laravel/framework (6), league/commonmark (12), league/flysystem (1), symfony/http-foundation (7), symfony/http-kernel (3), symfony/mailer (3), symfony/mime (2), symfony/polyfill-intl-idn (1), symfony/routing (5), symfony/yaml (5).

Sumber bukti adalah respons registry audit pada saat perintah dijalankan; ini bukan pembuktian exploit atau penilaian semua jalur aplikasi terpapar. Rekomendasi: simpan baseline lockfile, petakan advisory ke penggunaan aktual, lakukan pembaruan kompatibel dalam batch terpisah, lalu tes/build. Hindari `audit fix --force` dan upgrade major otomatis. Tidak ada paket diperbarui pada audit ini.

### P2 - Pratinjau impor kedaluwarsa masih tampak dapat dikonfirmasi

Lokasi: `app/Http/Controllers/EmployeeImportController.php:147`, `resources/views/admin/employees/import.blade.php:10`.

Langkah: buat preview valid, biarkan lewat 30 menit, buka ulang halaman impor, tekan Konfirmasi. Halaman membaca preview dari sesi tanpa memeriksa expiry, dan tombol hanya memeriksa `valid`. Server menolak token kedaluwarsa dengan 419. Kontrol keamanan benar, tetapi antarmuka memberi tindakan yang sudah tidak dapat diselesaikan.

Rekomendasi: tampilkan status kedaluwarsa dan tindakan unggah ulang; pertahankan validasi token/actor/expiry server. Uji dengan waktu sintetis sebelum/tepat/setelah batas expiry. Bukti audit berupa penelusuran kode, belum klik browser nyata.

### P2 - Tujuan OPD dan mode impor tidak ditampilkan pada preview

Lokasi: `resources/views/admin/employees/import.blade.php:5-10`, preview controller menyimpan `unit` dan `mode`.

Langkah: pilih OPD kedua dan mode Perbarui, unggah file valid. Redirect kembali menampilkan form dengan pilihan default (tanpa old/preview selected), sementara konfirmasi tetap memakai unit/mode pada sesi preview. Tabel preview tidak menampilkan konteks tersebut. Pilihan form yang terlihat bisa berbeda dari batch yang akan dikonfirmasi.

Rekomendasi: tampilkan OPD tujuan dan mode sebagai konteks preview, pulihkan pilihan sesuai batch, dan jelaskan bahwa perubahan form perlu pratinjau ulang. Jangan mengganti unit/mode konfirmasi dari input browser tanpa validasi ulang. Uji dua OPD dan kedua mode.

### P2 - Kembali dari profil menghilangkan konteks daftar asal

Lokasi: `resources/views/profile/show.blade.php:27`, tautan profil dari `resources/views/admin/employees/index.blade.php`.

Langkah: BKPSDM menyaring Manajemen Pegawai, membuka nama pegawai, lalu menekan tombol kembali dalam halaman. Semua pengguna monitor diarahkan ke Rekap & Laporan tanpa filter sebelumnya, meskipun berasal dari daftar pegawai. Ini memutus alur pemeriksaan data pegawai.

Rekomendasi: konteks kembali eksplisit yang dibatasi pada route internal yang diizinkan; pertahankan filter/page dari asal. Jangan mengandalkan redirect URL bebas atau mengubah otorisasi profil. Uji asal daftar pegawai, rekap, tugas, dan akses langsung.

### P3 - Monitoring melakukan pagination setelah semua data dimuat

Lokasi: `MonitoringController.php:25-31`, `PeriodWorkflow.php:66-68`.

Semua laporan, tugas dan relasi pengguna pada periode diambil sebelum filter/group/slice. `per_page=10` membatasi hasil render, tetapi bukan jumlah data yang dimuat. Pengelompokan juga mencari ulang tugas tiap penilai. Belum ada pengukuran latency/memory; ini risiko skala, bukan klaim lambat pada data sekarang.

Rekomendasi: ukur dataset sintetis bertingkat dan query/memory sebelum mengganti menjadi agregasi serta paging penilai di database. Pertahankan progres keseluruhan vs hasil filter, snapshot dan grouping yang sudah disepakati.

## Kontrol yang sudah ditemukan dan diuji regresi

- Route pengelolaan dilindungi EnsureSuperAdmin; monitoring/hasil oleh EnsureAdmin; pengguna aktif diwajibkan.
- OpdScope memeriksa OPD dan periode pada server, termasuk ekspor dan halaman hasil. Tes akses lintas OPD tersedia.
- Login membatasi percobaan dan meregenerasi sesi; perubahan akun memerlukan password sekarang; foto diproteksi kepemilikan akses dan private no-store.
- Impor memakai preview dan konfirmasi, token/actor/expiry, validasi ulang dan transaksi; NIP teks dan peran dibatasi; akun baru nonaktif sampai password ditetapkan.
- Periode mengunci snapshot/versi, menolak pasangan tidak sah dan struktur berubah saat dibuka ulang; revisi tanggal melindungi laporan WIB.
- Penilaian memvalidasi assignment, versi/periode, kelengkapan/rentang, duplikasi dan rollback. Nilai nol diuji.
- Visualisasi memiliki tes raw score, laporan valid, null, batas dinamis, benchmark periode, dan fallback radar di bawah tiga aspek. Rekap dan laporan individual tetap satu menu.

103 tes PHP / 865 assertions lolos pada audit ini. Kelulusan suite tidak berarti seluruh fitur atau keamanan sudah tercakup.

## Batas dan kelanjutan audit

Browser tool gagal terhubung: native pipe unavailable. Tidak ada bypass atau instalasi browser untuk melewati kendala tool. Tidak dilakukan screenshot, pengukuran kontras rendered, navigasi keyboard/NVDA, zoom/mobile, pengujian pengguna/dosen, atau simulasi jaringan nyata. Skill last-20-percent dipakai untuk menelusuri kehilangan konteks dan kondisi gagal; walkthrough nyata belum selesai.

Tidak ada dependency/skill tambahan yang dibutuhkan untuk pemeriksaan yang berhasil dilakukan. Izin instalasi pengguna dicatat, tetapi tidak menjadi alasan menambah paket tanpa kebutuhan. Tidak ada perubahan fitur, skema, data aktif, akun, commit atau push.

Urutan tindak lanjut: petakan dan perbarui dependency yang relevan, perbaiki preview impor dan navigasi kembali dengan regresi, lanjutkan walkthrough browser tiga peran, lalu ukur performa pada data sintetis. Rumus/kategori dan penggunaan rekomendasi jabatan tetap perlu keputusan instansi.
