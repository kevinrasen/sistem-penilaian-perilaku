# Audit visual dan walkthrough internal SIKAP

26 November 2026. Playwright + Edge headless, axe-core, screenshot dan inspeksi sumber. Mengikuti UI UX Pro Max, Accessibility Engineering dan Last-20-percent untuk keterbacaan, kondisi gagal, status, navigasi dan penyelesaian tugas. Ini laporan temuan; kode produk belum diubah pada audit ini.

## Lingkungan dan cakupan

Server audit port 8011 memakai PHP 8.3, SQLite khusus, storage/sesi/log sementara serta akun sintetis BKPSDM, admin OPD dan staff. Database operasional, akun asli dan sesi browser pribadi tidak digunakan. Server audit dihentikan setelah selesai.

40 pemeriksaan halaman/peran/viewport (390x900 dan 1366x900), bukan 40 halaman unik. BKPSDM: dashboard, OPD, pegawai, impor, instrumen, periode, monitoring, visualisasi, kedua tab rekap dan profil. Admin OPD: dashboard, monitoring, visualisasi, rekap dan percobaan akses Manajemen Pegawai. Staff: dashboard, tugas, form, profil. Pemeriksaan berjalan pada dataset satu OPD dengan sepuluh aspek dan empat peserta.

0 error JavaScript teramati dan 0 overflow horizontal seluruh dokumen. Tabel lebar memakai scroll lokal. 19 dari 40 pemeriksaan memiliki setidaknya satu temuan axe, mayoritas pengulangan warna komponen bersama. Angka ini bukan jumlah bug unik. Pada pemeriksaan desktop staff, form sudah terisi melalui walkthrough terpisah sehingga request form berakhir di dashboard; hasilnya tidak dihitung sebagai audit form desktop kosong.

Screenshot yang diperiksa langsung: dashboard BKPSDM mobile, visualisasi mobile/desktop, monitoring desktop dan form mobile. Screenshot panjang diperkecil oleh penampil; ukuran font dievaluasi bersama sumber dan hasil axe, bukan dari gambar kecil saja. Chart radar dan bubble terlihat ter-render pada screenshot; belum ada uji tooltip/semua kombinasi filter.

## Temuan

| Prioritas | Komponen/bukti | Dampak dan rekomendasi |
|---|---|---|
| P2 | Badge sekunder: #67748b di #edf0f5, rasio 4.13:1 pada teks 11px; ditemukan di periode, visualisasi, dashboard admin OPD dan daftar tugas | Status sulit dibaca. Gelapkan warna teks bersama di sikap.css, periksa seluruh pemakai dan keadaan hover/disabled |
| P2 | Tombol btn-outline-success: #198754 di #f5f6fa, rasio 4.19:1; template impor dan ekspor rekap | Label aksi perlu 4.5:1. Sesuaikan token warna/latar, ukur ulang rendered state |
| P2 | Metadata target pada form: opacity-75 menghasilkan #c9d4f5 di #2854d5, rasio 4.28:1 pada 14px | Jabatan/bidang target kurang kontras. Gunakan teks putih penuh atau kombinasi warna terukur |
| P2 | Halaman 403 bawaan: #a0aec0 di #f7fafc, rasio 2.15:1 | Penolakan akses benar, tetapi pesan sukar dibaca dan tidak memiliki navigasi aplikasi. Buat error view yang konsisten dengan tautan dashboard yang aman |
| P2 | assessment/index.blade.php:42 memakai button dengan kelas disabled tanpa atribut disabled | Status Selesai Dinilai tampak tombol, tetap memiliki semantik tombol aktif bagi keyboard/teknologi bantu. Gunakan teks status/badge noninteraktif atau disabled native jika benar-benar diperlukan. Axe juga menemukan kontras 2.52:1 pada tampilannya; jangan menganggap pengecualian disabled berlaku hanya karena nama kelas CSS |
| P3 | Visualisasi mobile screenshot sekitar 4523px tinggi pada 390px lebar untuk dataset kecil | Radar, insight, tabel, KPI dan dua sebaran menjadi rangkaian panjang. Pertimbangkan disclosure untuk analisis lanjutan, tetap sediakan grafik dan tabel yang sudah diminta. Panjang halaman bukan bug dengan sendirinya; validasi lewat tugas pengguna sebelum menyederhanakan |

Prioritas ini berdasarkan dampak keterbacaan/kegunaan. Severity serious dari axe bukan otomatis P1 produk. Tidak ada bukti kehilangan data dari temuan visual tersebut.

## Walkthrough yang berhasil

- Login berhasil untuk tiga peran sintetis.
- Sidebar mobile terbuka, Escape menutupnya, fokus kembali ke tombol Buka navigasi.
- Form baru memiliki nol radio terpilih. Klik kirim tanpa jawaban diblokir native validation.
- Staff mengisi semua aspek dengan 8 dan memilih Belum Layak; submit menghasilkan alert sukses.
- Buka kembali URL target yang telah dinilai diarahkan ke dashboard. Ini pemeriksaan GET ulang, bukan pengujian request POST bersamaan.
- Disclosure kelompok penilai terbuka di Monitoring.
- Tautan Laporan Individual membuka URL dengan tab=reports.
- Admin OPD yang mencoba membuka Manajemen Pegawai menerima 403 pada kedua viewport.

Satu laporan awal dan satu pengiriman walkthrough berada hanya dalam database audit sintetis. Pengiriman awal native diblokir tidak dijadikan bukti validasi server; tes regresi server sudah tercatat pada audit sebelumnya.

## Bukti dan pengulangan

Folder `%LOCALAPPDATA%/Temp/sikap-ui-audit`:

- internal.cjs: pemindaian route/peran/viewport dan screenshot.
- flow.cjs: walkthrough sidebar, form, detail monitoring dan tab laporan.
- results/internal-audit.json: hasil 40 pemeriksaan, selector serta rasio kontras.
- results/flow.json: hasil langkah interaksi.
- results/internal-*.png: screenshot halaman.
- server.ps1/setup.php: server/database sintetis; setup menolak database selain SQLite audit.

File sementara bukan bagian deployment dan dapat hilang saat pembersihan Windows. Untuk rerun dengan form awal, gunakan database audit baru atau reset hanya database audit yang telah diverifikasi; skrip tidak menghapus database otomatis.

## Batas dan langkah berikut

Belum diuji: NVDA, zoom 200%, 360/768/1024px, nama sangat panjang, seluruh siklus buat/edit OPD dan instrumen, impor Excel lewat browser, semua transisi periode, ekspor hasil file, sesi kedaluwarsa, jaringan putus, isolasi dua OPD melalui browser dan konkurensi MySQL. Dataset audit tidak cukup untuk menyimpulkan performa skala besar.

Urutan perbaikan yang disarankan: token kontras dan status selesai; error page akses; konteks/expiry preview impor dari audit kode; lalu walkthrough pembuatan periode dan impor pada data sintetis. Pembaruan dependency yang ditemukan audit keamanan tetap menjadi pekerjaan terpisah dengan tes kompatibilitas.
