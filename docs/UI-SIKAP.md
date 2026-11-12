# Adaptasi UI SIKAP

Referensi visual: https://draft-dun-98994579.figma.site/

Implementasi pada Laravel mempertahankan autentikasi, database, route, validasi, skala nilai, serta pembatasan OPD. Tidak ada pemilih akun demo, data simulasi, perubahan password, atau migrasi database pada perubahan UI ini.

## Cakupan

- Identitas visual SIKAP dengan sidebar gelap, navigasi berkelompok, latar terang, aksen biru, dan kontrol/tabel yang konsisten.
- Landing page dan login memakai identitas yang sama. Login tetap formulir autentikasi Laravel, bukan pemilih akun demo.
- Dashboard BKPSDM/Admin OPD memakai angka database, progres per OPD, dan akses cepat sesuai peran.
- Dashboard penilai tetap menampilkan tugas akun sendiri.
- Monitoring mempertahankan filter snapshot, pagination penilai, dan rincian target inline, dengan indikator progres per penilai.
- Halaman organisasi, pegawai, impor, instrumen, periode, profil, rekap, laporan, dan visualisasi menggunakan stylesheet bersama.
- Grafik dan formulir tetap mengikuti versi instrumen. Warna kategori skor tidak diganti dengan warna tema aplikasi.
- Logo Diskom tetap memakai file privat dan route yang sudah ada.
- Rekap dan laporan tetap terpisah agar navigasi aplikasi lama tidak berubah.
- Landing mempertahankan foto Pemerintah Kota Bekasi, judul sistem, dan atribusi foto. Tata letaknya diadaptasi untuk menjaga keterbacaan dan responsivitas, bukan salinan identik hero prototipe.

## File Utama

| File | Kegunaan |
| --- | --- |
| public/css/sikap.css | Token warna, layout, navigasi, tabel, kontrol, grafik, dan breakpoint mobile |
| resources/views/layouts/app.blade.php | Shell aplikasi serta menu berdasarkan hak akses |
| resources/views/components/sikap-brand.blade.php | Identitas SIKAP |
| resources/views/components/metric.blade.php | Statistik ringkas dengan ikon |
| resources/views/dashboard/admin.blade.php | Dashboard pemantau |
| resources/views/dashboard/user.blade.php | Dashboard penilai |
| resources/views/auth/login.blade.php | Login akun asli |
| resources/views/landing.blade.php | Landing publik |

Nama aplikasi pada konfigurasi tetap Sistem Penilaian Perilaku. SIKAP digunakan sebagai identitas visual sesuai referensi.

## Pemeriksaan

- Tes fitur PHP, termasuk portal autentikasi tanpa akun simulasi.
- Build Vite dan kompilasi Blade.
- Browser desktop dan viewport mobile 390 x 844.
- Pemeriksaan halaman pengelolaan, monitoring, rekap, profil, grafik, dan form penilai.
- Data demo untuk pemeriksaan browser dimuat pada SQLite sementara yang terpisah dari database MySQL pengguna.

Jalankan aplikasi dengan run.ps1. Stylesheet UI disajikan langsung oleh Laravel dengan versi berdasarkan waktu modifikasi; tidak memerlukan Vite aktif untuk menampilkan tema.
