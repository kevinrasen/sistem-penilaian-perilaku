# Revisi hasil audit SIKAP

26 November 2026. Menindaklanjuti AUDIT-VISUAL-INTERNAL-2026-11-26.md dan temuan alur impor/navigasi pada AUDIT-SISTEM-2026-11-26.md.

## Perubahan

- Gelapkan teks badge sekunder menjadi #485369 dan tombol outline success menjadi #146c43. Perbaikan di CSS bersama menjangkau template, ekspor, status versi/periode dan daftar pegawai yang dinilai.
- Metadata jabatan/bidang di header form tidak lagi memakai opacity-75.
- Selesai Dinilai menjadi badge teks noninteraktif, menggantikan button yang hanya diberi kelas disabled.
- Tambahkan error view 403 dengan bahasa Indonesia, kontras sesuai tema aplikasi dan tautan kembali dashboard/login. Status HTTP dan pembatasan server tetap 403.
- Pratinjau impor menampilkan OPD, mode, dan batas waktu WIB. Pilihan form pulih dari input sebelumnya atau konteks preview. Pengguna diberi tahu bahwa perubahan pilihan memerlukan pratinjau ulang.
- Preview kedaluwarsa tidak menampilkan tombol konfirmasi. Jika kedaluwarsa setelah halaman dibuka, POST dengan token/actor yang sah menghapus preview dan kembali ke impor dengan pesan unggah ulang. Token/actor salah tetap ditolak; validasi ulang dan transaksi tidak berubah.
- Profil yang dibuka dari Manajemen Pegawai menyediakan tautan kembali dengan filter/page asal. Route kembali hanya dibangun dari route internal yang tetap; parameter dibatasi dan tidak menerima URL redirect bebas. Admin OPD tidak mendapat akses pengelolaan melalui parameter tersebut.

## Verifikasi

- 106 tes PHP / 887 assertions lolos. Dua tes baru direproduksi gagal sebelum perbaikan konteks/expiry dan halaman 403. Regresi tambahan memeriksa navigasi profil dan scope admin OPD.
- 17 tes JavaScript lolos. Build Vite berhasil dengan peringatan Browserslist lama yang sudah ada.
- Playwright/Edge dan axe: 40 pemeriksaan halaman/peran/viewport 390x900 dan 1366x900, nol pelanggaran terdeteksi, nol error JavaScript, nol overflow dokumen. Form kosong memakai target lain yang belum dinilai sehingga benar-benar diperiksa pada kedua ukuran.
- Browser tambahan: unggah XLSX sintetis untuk preview mode update; konteks tampil, mode tetap update, konfirmasi tersedia untuk batch valid, axe tidak mendeteksi pelanggaran. Tidak mengonfirmasi batch pada pemeriksaan ini.
- Browser tambahan: daftar pegawai dengan q=Staff -> profil -> kembali; filter Staff tetap ada.
- Screenshot preview mobile diperiksa. Semua data dan transaksi percobaan memakai database/storage audit terpisah di folder sementara; data operasional tidak diubah. Server audit dihentikan setelah verifikasi.

## Belum selesai

Ini bukan sertifikasi WCAG atau audit keamanan menyeluruh. NVDA, zoom 200%, seluruh ukuran layar, kegagalan jaringan, konkurensi MySQL dan uji pengguna/dosen masih perlu dilakukan. Pemulihan expiry diuji dengan waktu sintetis pada tes PHP, bukan menunggu 30 menit di browser.

Pembaruan dependency yang dilaporkan audit keamanan dan profiling monitoring data besar belum dilakukan. Penyederhanaan visualisasi mobile belum diterapkan karena panjang halaman merupakan hipotesis kegunaan yang perlu diuji terhadap tugas pengguna; grafik dan tabel yang diminta tetap tersedia.

Bukti browser terbaru ada di `%LOCALAPPDATA%/Temp/sikap-ui-audit/results/internal-audit.json`, `revision.json`, dan screenshot internal/revised-import-preview. File sementara dapat hilang jika Windows melakukan pembersihan.
