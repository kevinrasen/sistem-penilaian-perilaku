# Evaluasi Fitur SIKAP

Batch 1, 19 November 2026. Mengikuti PROMPT-EVALUASI-FITUR.md: Systematic Debugging untuk bukti, Ponytail untuk perubahan minimum, UI UX Pro Max untuk umpan balik pengiriman. Ini evaluasi terarah, bukan sertifikasi seluruh sistem bebas bug.

## Bug Terbukti dan Diperbaiki

### P1 - Jawaban nol terpilih tanpa tindakan penilai

- Reproduksi: gunakan versi instrumen dengan minimum 0, lalu buka form penilaian baru tanpa old input. Tes menemukan 10 radio sudah checked pada 10 pertanyaan.
- Harapan: semua pertanyaan kosong sampai penilai memilih; nol yang sengaja dipilih tetap sah.
- Penyebab: assessment/form membandingkan old input null dengan integer 0 memakai perbandingan longgar PHP.
- Perbaikan: pencocokan ketat terhadap representasi integer/string nilai. Tidak mengubah skala atau validasi server.
- Pengecekan: form awal tanpa pilihan; pemulihan pilihan nol; pengiriman sepuluh nilai nol tersimpan. Tes wajib-lengkap, skor tidak sah dan rollback lama tetap berjalan.

### P2 - Duplikasi makna nilai tetap menghalangi simpan setelah dikoreksi

- Reproduksi: buat dua label dengan nilai 1; picu validasi pada input pertama; ubah input kedua menjadi 2. Reproduksi handler lama menghasilkan values [1,2] tetapi error input pertama tetap 'Nilai sudah memiliki label.'. Menghapus input kedua juga tidak membersihkan input pertama.
- Harapan: semua input bebas error duplikasi setelah konflik diperbaiki/dihapus, tanpa mengabaikan batas rentang dan kewajiban isi.
- Penyebab: setCustomValidity hanya dihitung ulang pada input yang sedang diketik; penghapusan tidak memvalidasi ulang input lain.
- Perbaikan: validasi ulang seluruh input nilai saat edit, tambah, dan hapus. Perbandingan numerik juga mengenali 0 dan 00 sebagai konflik. Validasi range/required native dan validasi server tetap dipertahankan.
- Pengecekan: konflik, koreksi salah satu input, penghapusan, nol, negatif, dan input kosong. Tidak ada dependency baru.

### P2 - Tanggal laporan bergeser sehari terhadap WIB

- Reproduksi: timestamp sintetis 12 November 2026 pukul 20.30 UTC tampil 12 November, bukan 13 November WIB.
- Harapan: dashboard dan laporan individual mengikuti WIB seperti jadwal periode.
- Penyebab: dua tampilan langsung memformat created_at tanpa konversi zona waktu.
- Perbaikan: konversi Asia/Jakarta pada kedua tampilan dan beri label WIB. Timestamp database tidak ditulis ulang.
- Pengecekan: tanggal melewati batas hari UTC diuji pada dashboard serta tab laporan. Aturan revisi jadwal WIB yang sudah ada tetap diuji suite.

## Perbaikan Umpan Balik, Bukan Klaim Bug Data Ganda

Form penilaian sebelumnya tidak menampilkan status pengiriman dan tombol tetap aktif saat request berjalan. Server sudah memiliki unique constraint, pemeriksaan duplikasi dan transaksi; tidak ditemukan bukti penilaian ganda tersimpan melalui alur tersebut.

Sekarang submit valid menonaktifkan tombol, memberi aria-busy dan status 'Mengirim penilaian...'. Status berada di luar form busy agar tidak ikut ditunda pengumumannya. Submit berikutnya dicegah di browser; form tidak terkunci jika validasi gagal/dibatalkan. pageshow memulihkan tombol saat kembali melalui browser. Hasil sukses/error dan rollback tetap milik server. Tidak ada timeout otomatis yang bisa mengundang kirim ulang ketika status penyimpanan belum pasti.

Tes JavaScript mencakup pending, submit ulang, validasi gagal, event yang dibatalkan dan pageshow. Tes PHP lama memastikan pengiriman ulang tidak mengubah skor asli serta kegagalan detail membatalkan seluruh transaksi. Simulasi bukan pengujian klik nyata atau konkurensi jaringan/MySQL.

## Fitur yang Ditinjau, Dipertahankan

| Area | Bukti yang ditinjau | Batas kesimpulan |
|---|---|---|
| Penilaian | Controller, assignment, validasi, transaksi, constraint dan tes ulang/rollback | Tidak dilakukan stress test request paralel MySQL |
| Instrumen/periode | Editor, controller, batas/skala, versi terkunci, revisi jadwal dan lifecycle tests | Tidak semua kombinasi form/browser diperiksa |
| Impor pegawai | Pratinjau/token/expiry, validasi ulang dalam transaksi, akun baru nonaktif; suite impor | Tidak mengimpor atau mengubah file/data pegawai aktif |
| Monitoring/hasil | Scope OPD, filter/tab, valid report summaries, ekspor dan suite regresi | Belum profiling data besar atau audit semua output |
| Profil/akun | Kepemilikan profil/foto, validasi akun, EmployeeWriter, suite akses | Bukan penetration test atau audit sesi menyeluruh |

## Evaluasi Lanjutan yang Disarankan

1. P1, verifikasi: request penilaian bersamaan dengan penutupan periode, konfirmasi impor ganda dan revisi pegawai pada MySQL staging. Ukur hasil transaksi; jangan mengasumsikan tes SQLite membuktikan lock MySQL.
2. P1, keputusan instansi: sahkan rumus, bobot, kategori, makna nilai, dan penggunaan rekomendasi jabatan sebelum sistem dipakai untuk keputusan nyata. Belum diubah oleh batch ini.
3. P2, verifikasi UX: jaringan lambat/putus, sesi kedaluwarsa, kembali browser, dan koreksi makna nilai pada browser nyata. Uji keyboard, pembaca layar serta mobile.
4. P2, evaluasi performa: ukur rekap/laporan dan visualisasi dengan data sintetis besar sebelum memilih paging/agregasi tambahan. Belum ada bukti angka latency pada batch ini.
5. Opsional, memerlukan persetujuan: pencatatan audit perubahan admin dan riwayat versi aturan yang lebih mudah ditinjau. Jangan menambahkan modul audit otomatis pada tugas perbaikan ini.

## Verifikasi Batch

- PHP: 101 tes, 854 assertions lolos.
- JavaScript: 17 tes lolos, termasuk dua modul baru dan regresi chart/filter/monitoring.
- Build Vite berhasil; peringatan data Browserslist lama bersifat nonblocking, dependency tidak diubah.
- git diff --check lolos. Kedua modul JavaScript dapat diambil dari server lokal dengan HTTP 200.
- Pengujian memakai database uji dan data sintetis. Tidak ada perubahan skema, data aktif, password, rumus, hak akses, commit atau push.
- Browser visual/interaksi langsung, MySQL concurrency, jaringan nyata, dan aksesibilitas menyeluruh belum diverifikasi.
