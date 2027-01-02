# Revisi Sinkronisasi Website ↔ Draft Skripsi

Sumber audit: draft laporan skripsi (128 hlm.), dicocokkan dengan kode pada 2026-12-11.

**Lingkup skripsi:** hanya Diskominfostandi. Super Admin dan BKPSDM **tidak** masuk skripsi, tetapi tetap ada di sistem utama. Rencana penggabungan untuk sidang akhir: lihat D15.

Centang `[x]` setiap butir yang sudah selesai.

---

## 0. Keputusan yang belum diambil

Diputuskan 2026-12-16.

- [x] **Hak Admin OPD di sistem utama:** Admin OPD mengelola pegawai, periode, dan instrumen untuk unitnya sendiri secara permanen (bukan mode khusus). Super Admin tetap bisa mengelola semuanya.
- [x] **Aktor Pimpinan = Kadis:** tetap menilai seperti biasa, ditambah akses baca-saja ke dashboard evaluasi dan laporan.

### Alur kerja dua room (disepakati 2026-12-16)

| | Room SIKAP | Room LaTeX |
|---|---|---|
| Folder | repo ini | folder skripsi LaTeX |
| Tugas | Item **W** (kode, test, commit); menambah item W/D baru di file ini | Item **D** (edit `.tex`, compile, commit di repo skripsi) |
| Repo lain | Tidak perlu | Membaca kode SIKAP; tidak mengedit kode |
| File ini | Mengedit dan commit | Hanya mencentang item D (beserta catatan file `.tex`) atau menambah item "usulan W"; tidak commit |

1. **Website berubah, draf perlu menyesuaikan:** room SIKAP mengerjakan W dan commit, lalu menambah item D baru yang menyebut apa yang berubah dan di file/method mana.
2. **Revisi draf:** room LaTeX membaca file ini dan kode, mengedit `.tex`, compile, mencentang D, lalu commit di repo skripsi.
3. **Draf membutuhkan perubahan website:** room LaTeX menulis item "usulan W". Item itu kemudian dikerjakan di room SIKAP.

Aturan: jangan mengedit file ini dari dua room sekaligus. Teks pengganti untuk draf ditulis langsung di `.tex` oleh room LaTeX. Room SIKAP cukup menambahkan **fakta kode** di bawah item D (file, method, perilaku), bukan teks bab.

---

## 1. Revisi website

Diurutkan berdasarkan prioritas.

- [x] **W1. Admin OPD mengelola data sendiri.** Pindahkan route pegawai, import, periode, instrumen, dan pengingat dari grup `EnsureSuperAdmin` ke grup Admin, dibatasi ke unitnya lewat `OpdScope`. Kelola unit kerja/OPD tetap khusus Super Admin. *(UC-03, 04, 06, 07)*
  - Selesai 2026-12-16. Admin OPD juga bisa mengelola bidang/subunit di unitnya (menu "Bidang / Subunit"), sesuai D1.
  - Instrumen umum (berlaku semua OPD) hanya bisa dilihat Admin OPD, tidak bisa diubah.
  - Admin tidak bisa memberi peran Super Admin, memindahkan pegawai ke OPD lain, atau menonaktifkan/mengubah perannya sendiri.
  - Test: `test_local_admin_manages_only_own_unit` (114 test lulus).
- [x] **W2. Akses Pimpinan.** Pimpinan dapat membuka dashboard evaluasi dan laporan secara baca-saja, tanpa melihat identitas penilai. *(UC-02, UC-10)*
  - Selesai 2026-12-16. Kadis membuka Visualisasi, Rekap & Laporan, dan ekspor (CSV/cetak) untuk unitnya sendiri. Akses diatur middleware `EnsureReportViewer`.
  - Dashboard Kadis: tugas penilaian tetap ada, ditambah bagian "Ringkasan Evaluasi" yang hanya berisi angka agregat.
  - Rincian per penilai di Rekap hanya tampil untuk Admin. Pimpinan melihat catatan kerahasiaan sebagai gantinya.
  - Monitoring dan menu pengelolaan tetap khusus Admin.
  - Test: `test_leader_reads_reports_of_own_unit_without_evaluator_identity` (115 test lulus).
- [x] **W3. Riwayat penilaian.** Halaman berisi kiriman milik pegawai sendiri (periode, target, status, waktu kirim), tanpa tombol ubah. *(UC-09)*
  - Selesai 2026-12-16. Halaman `/assessments/history`, menu "Riwayat Penilaian" untuk pegawai dan Kadis. Alamat lama `/admin/history` dialihkan ke sini.
  - Kolom: periode, pegawai yang dinilai, bidang, status (Terkirim / Belum dikirim / Tidak dikirim), tanggal kirim, rata-rata nilai yang diberikan, dan rekomendasi Ya/Tidak. Ada filter per periode.
  - Tugas yang belum dikirim pada periode berjalan punya tautan "Nilai sekarang". Kiriman terkirim tidak bisa diubah.
  - Halaman ini tidak menampilkan siapa yang menilai pengguna. Admin tidak punya halaman ini karena Admin tidak menilai.
  - Test: `test_history_lists_only_own_submissions_and_public_landing_has_no_data` (115 test lulus).
- [x] **W4. Log aktivitas.** Buat tabel `activity_logs`, catat aksi penting (login, CRUD pegawai/periode/instrumen, kirim penilaian, ekspor), lalu sediakan halaman baca untuk Admin. Log tidak boleh memuat skor individual atau identitas penilai. *(UC-11)*
  - Selesai 2026-12-16. Tabel `activity_logs` (migration `2026_12_16_000001`), model `ActivityLog` yang append-only (update/hapus ditolak), dan halaman Admin "Log Aktivitas" di bagian "Pengendalian" dengan filter kategori, tanggal, dan nama.
  - Yang dicatat: login, login gagal (email yang dicoba tidak disimpan), logout, ubah akun sendiri, tambah/ubah/import pegawai, OPD dan subunit, instrumen (simpan, terbitkan, nonaktifkan, status), periode (simpan, jadwal, status, pengingat), kirim penilaian (hanya nama periode, tanpa target dan skor), dan ekspor rekap.
  - Admin OPD melihat log unitnya sendiri. Super Admin melihat semua log dengan filter OPD.
  - Test: `test_activity_log_records_key_actions_without_assessment_content_and_is_scoped` (116 test lulus).
  - **Untuk PDM (D5):** tabel aktualnya `activity_logs(id, user_id, user_name, work_unit_id, category, action, description, subject_type, subject_id, ip_address, created_at)`.
- [x] **W5 (opsional). Ekspor Excel (.xlsx)** sebagai tambahan di samping CSV dan cetak. *(UC-10)*
  - Selesai 2026-12-16. Tombol "Unduh Excel" di halaman Rekap. CSV dan Excel dibuat dari baris data yang sama, sehingga isinya identik.
  - Pengaman formula: CSV diberi awalan apostrof, Excel menyimpan teks mentah (tidak pernah jadi formula).
  - Format keluaran sekarang tiga: Cetak/PDF, CSV, Excel.
  - Test: `test_excel_export_matches_csv_content_and_never_stores_formulas`. Bisa menjadi bukti BB-21 (konsistensi isi antarformat).
- [x] **W6. Data demo khusus skripsi.** Seeder yang hanya berisi Diskominfostandi, untuk screenshot BAB 4.
  - Selesai 2026-12-16: `database/seeders/ThesisDemoSeeder.php`.
  - Isi: satu OPD (DISKOMINFOSTANDI), **tanpa akun Super Admin/BKPSDM**. Ada 1 Admin, 1 Kadis, 4 Kabid, dan 20 staff dengan nama, email `@sikap.test`, serta NIP yang semuanya sintetis.
  - Dua periode: "Semester Lalu" (ditutup, semua tugas terisi) dan "Semester Berjalan" (dibuka, sekitar 65% terisi). Skor dibuat deterministik dan bervariasi, sehingga grafik dan rekap tidak kosong.
  - **Cara pakai (menghapus seluruh isi database yang aktif):**
    `php artisan migrate:fresh --seeder=ThesisDemoSeeder`
    Gunakan database terpisah, misalnya salin `.env` dan ganti `DB_DATABASE`. Jangan dijalankan di database yang berisi data asli.
  - Akun login (password semua: `password`): `admin@sikap.test`, `kadis@sikap.test`, `kabid1@sikap.test`, `staff1.1@sikap.test`.
  - Test: `ThesisDemoSeederTest` (118 test lulus).

### Perbaikan visualisasi (dari audit 2026-12-16)

Rincian lengkap ada di [AUDIT-VISUALISASI-2026-12-16.md](AUDIT-VISUALISASI-2026-12-16.md).

- [x] **W7. Hilangkan pesan `Deprecated: PDO::MYSQL_ATTR_SSL_CA`** yang tercetak di atas setiap halaman (PHP 8.5). Wajib selesai sebelum mengambil screenshot BAB 4. *(V1)*
  - Selesai: `bootstrap/app.php` mematikan E_DEPRECATED hanya di PHP ≥ 8.5. Hapus setelah upgrade ke Laravel 12.
Keputusan 2026-12-16: halaman dipecah menurut mode. Radar hanya untuk **satu pegawai** (sesuai konsep awal). Mode **Seluruh Pegawai/bidang** memakai grafik lain.

- [x] **W8. Mode satu pegawai: radar dipertahankan, dengan penyesuaian.** *(V2–V4)*
  - Insight dan tabel menampilkan selisih terhadap rata-rata periode, misalnya "Tanggung Jawab 6,50 (−0,78)". Bila selisih antaraspek kecil (di bawah 0,5), tampilkan "Perbedaan antaraspek kecil".
  - Tabel aspek diurutkan dari selisih paling negatif, dan kolom selisih ditambahkan.
  - Sumbu radar tetap mengikuti skala instrumen (tidak dipotong).
  - Di layar sempit (ponsel), radar diganti batang horizontal.
  - Selesai: selisih dihitung di `VisualizationProfile` (mode pembanding aktif bila pegawai/bidang dipilih). Sebaran per pertanyaan juga tampil di bawah tabel.
- [x] **W9. Mode keseluruhan/bidang: radar disembunyikan, diganti batang bertumpuk 100% per aspek** (Rendah/Menengah/Tinggi), diurutkan dari porsi Rendah terbesar. Grafik ini juga menggantikan bubble "Sebaran Jawaban per Pertanyaan". Tabel distribusi skor 1–10 tetap ada. *(V2, V5)*
  - Selesai: partial `admin/partials/aspect-bands.blade.php` (HTML, tanpa Chart.js). Di mode keseluruhan, kolom "Rata-rata Periode" disembunyikan karena nilainya sama dengan skor profil.
- [x] **W10. Ganti bubble "Sebaran Penilaian Pegawai" dengan daftar batang terurut**: satu baris per pegawai, diurutkan dari rata-rata terendah, dengan garis rata-rata periode dan jumlah laporan rendah dalam angka. Tampilkan 10 terbawah dengan opsi "tampilkan semua". Disembunyikan di mode satu pegawai. *(V6)*
  - Selesai: `#employee-ranking`. Batas laporan rendah dan angka KPI tetap ikut berubah. `question-chart.js` yang sudah tidak dipakai dihapus.
- [x] **W11. Teks lama "dikelola BKPSDM" di halaman Manajemen Pegawai.** Subjudulnya masih berbunyi "Akun administratif dan peserta penilaian dikelola BKPSDM.", padahal sejak W1 Admin OPD mengelola pegawainya sendiri. Teks ini juga akan terlihat di screenshot BAB 4. Sesuaikan teksnya menurut peran yang login, lalu cek halaman lain yang masih menyebut BKPSDM. Ditemukan saat menyiapkan D3.
  - Selesai: subjudul Manajemen Pegawai mengikuti peran (Admin OPD: "Data pegawai dan akun {nama unit}."), petunjuk impor ("ditetapkan admin"), lencana instrumen umum ("hanya dapat dilihat"), dan catatan validasi ambang ("instansi yang berwenang"). Fallback "BKPSDM" untuk akun Super Admin dan branding SIKAP/BKPSDM (sidebar, login, landing) **sengaja tidak diubah**, karena keduanya identitas sistem utama. Lihat W12.
- [x] **W12. Branding di screenshot skripsi.** Sidebar menampilkan "SIKAP · BKPSDM KOTA BEKASI", dan halaman login serta landing juga menyebut BKPSDM, sedangkan lingkup skripsi hanya Diskominfostandi. Pilihan: (a) dibiarkan dan dijelaskan di skripsi bahwa SIKAP adalah sistem milik BKPSDM yang diterapkan di Diskominfostandi; (b) branding dibuat bisa diatur lewat konfigurasi (misalnya `.env`), sehingga demo skripsi menampilkan Diskominfostandi.
  - Diputuskan 2026-12-16: **(a) dibiarkan.** Di skripsi (room LaTeX), jelaskan bahwa SIKAP adalah sistem milik BKPSDM Kota Bekasi yang diterapkan dan diuji di Diskominfostandi, sehingga branding BKPSDM pada screenshot wajar. Kalimat ini cocok diletakkan di Batasan Masalah (D12) atau 4.5.

- [x] **W13. Lencana kategori di Log Aktivitas terpotong** ("Autentikas / i"). Ditemukan saat mengambil screenshot D6. Selesai: lencana diberi `text-nowrap` di `admin/activity.blade.php`.
- [x] **W14. Pesan validasi bawaan masih berbahasa Inggris.** Ditemukan saat Black Box BB-05 (D10): formulir Tambah Pegawai yang kosong menampilkan "The name field is required." dan "The email field must be a valid email address.". Penyebabnya, `APP_LOCALE=en` dan belum ada berkas bahasa Indonesia (`lang/id/validation.php`). Pesan yang ditulis sistem sendiri (misalnya "Email atau Password salah.", "Anda sudah menilai pegawai ini.") sudah berbahasa Indonesia. Perbaikan: tambah `lang/id/validation.php` beserta nama atribut (name → nama, email → email, dan seterusnya), ubah locale ke `id`, lalu sesuaikan test yang mencocokkan teks pesan. Setelah selesai, jalankan ulang BB-05 dan perbarui `HASIL.md`.
  - Selesai (2026-12-17): ditambahkan `lang/id/validation.php` (seluruh aturan dan nama kolom sesuai label formulir), `lang/id/auth.php`, `lang/id/pagination.php`, dan `lang/id.json` (teks paginasi "Menampilkan 1 sampai 15 dari 27 data"). Locale diubah ke `id` di `config/app.php` dan `.env.example`. Test baru: `test_default_validation_messages_are_in_indonesian`. BB-05 dijalankan ulang dan kini menampilkan "Nama wajib diisi." dan "Email harus berupa alamat email yang valid."; hasil keseluruhan tetap 22/22.
  - Singkatan bulan juga sudah diperbaiki: 12 tanggal di 10 view berganti dari `format('d M Y')` ke `translatedFormat('d M Y')`, jadi tampil "17 Des 2026", bukan "17 Dec 2026".
- [x] **W15. Halaman 429 dan test pembatasan login.** Ditemukan saat menyusun D11: login dibatasi 10 kali per menit (`throttle:10,1`), tetapi (a) belum ada test otomatis untuk batas ini, dan (b) bila batas terlampaui, pengguna melihat halaman bawaan Laravel berbahasa Inggris ("429 Too Many Requests"). Perbaikan: tambah `resources/views/errors/429.blade.php` berbahasa Indonesia (mengikuti gaya halaman 403) dan test yang memastikan percobaan ke-11 dijawab 429.
  - Selesai (2026-12-17): `resources/views/errors/429.blade.php` berbahasa Indonesia ("Terlalu banyak percobaan", lengkap dengan sisa waktu tunggu dari header `Retry-After` dan tombol kembali ke halaman masuk). Test baru: `test_login_is_limited_to_ten_attempts_per_minute_with_an_indonesian_notice`, yang memastikan percobaan ke-11 dalam satu menit dijawab HTTP 429. Total 123 test lulus.

### Usulan W dari room LaTeX (2026-12-23)

- [ ] **W16. Kasus Black Box untuk Monitoring Penilaian** (usulan dari D19). BAB 4 kini memuat Monitoring Penilaian sebagai use case sendiri, tetapi `blackbox/HASIL.md` belum punya kasusnya. Usulan: tambah kasus buka halaman dengan periode berjalan, filter bidang/jenjang/status, dan bidang di luar unit (403), lalu catat hasilnya. Tabel Black Box di draf belum diubah sampai ada bukti.
- [ ] **W17. Judul halaman Visualisasi** (usulan dari D20). Menu bernama "Visualisasi Penilaian", tetapi judul halamannya "Analisis Perilaku Pegawai". Draf memakai "Visualisasi Penilaian". Usulan: samakan judul halaman dengan nama menu saat redesign halaman ini.
- [ ] **W18. Skala bawaan 1–5, rumus batas kategori, dan pengali 20** (usulan room LaTeX, 2026-12-30). BAB 2 subbab 2.4–2.5 kini memakai skala lima titik, PAP, dan batas kategori dari rumus Azwar hipotetik / interval kelas: batas bawah = X min + R/3, batas atas = X min + 2R/3, dengan R = X maks − X min. Nilai akhir ditulis sebagai persentase terhadap skor maksimum. Kustomisasi skala dan batas tetap ada di sistem, tetapi tidak disebut di skripsi.
  - **Fakta kode (dicek 2026-12-30):**
    - `InstrumentController::create` (baris 37): instrumen baru diberi bawaan skala 1–10 dengan batas 6 dan 8.
    - `InstrumentController` baris 83–84: batas yang belum ada diisi 60% dan 80% dari `scale_max`.
    - Migrasi `2026_10_14_000001`: instrumen demo tersimpan 1–10, batas 6/8, `conversion_multiplier` 10.
    - `conversion_multiplier` termasuk `$guarded` di `InstrumentVersion` dan kolomnya nullable, sehingga versi yang dibuat lewat formulir tersimpan tanpa pengali dan nilai akhir tidak muncul (`AssessmentCalculator::summarize`).
    - Kategori dihitung dari rerata mentah tanpa pembulatan (`AssessmentInsights::category`, `VisualizationProfile::category`), sedangkan `average_score` yang tampil dibulatkan dua desimal.
  - **Usulan:**
    1. Bawaan instrumen baru skala 1–5. Batas diisi otomatis dengan rumus di atas (1–5 → 2,33 dan 3,67; 1–10 → 4 dan 7). Admin tetap boleh mengubah batas.
    2. `conversion_multiplier` diisi otomatis = 100 / `scale_max` (1–5 → 20), sehingga nilai akhir = rerata / skor maksimum × 100 dengan rentang 20–100.
    3. Rerata dibulatkan dua desimal sebelum dibandingkan dengan batas, agar kategori sama dengan angka yang tampil (contoh: 3,6667 tampil 3,67 dan masuk Tinggi; 6,996 tampil 7,00).
    4. Instrumen demo diubah ke skala 1–5 dengan batas 2,33/3,67 dan pengali 20.
    5. Test: batas bawaan untuk skala 1–5 dan 1–10, pengali otomatis, dan skor tepat di batas (3,6667 → Tinggi; 2,33 → Sedang).
    6. Kasus Black Box yang menyangkut skor, nilai akhir, atau kategori (termasuk BB-18) diuji ulang dengan data 1–5. Tabel Black Box di draf tidak diubah sampai ada bukti.
  - **Status skripsi (room LaTeX, 2026-12-30):**
    - BAB 2 (commit `5c43469`) dan BAB 4 paragraf kategori UC-09 (commit `e6709c5`) sudah ditulis mengikuti W18: skala bawaan 1–5, batas 2,33/3,67, rerata dibulatkan dua desimal sebelum dibandingkan, pengali 20, nilai akhir 20–100, batas setara 46,60/73,40 (batas tersimpan dua desimal × 20). Lencana "Aturan sementara" dan kalimat validasi instansi di `insights.blade.php` tetap dirujuk di BAB 4.
    - Test `test_categories_use_raw_values_and_inclusive_lower_boundaries` sudah dicabut dari bukti BAB 4 karena bertentangan dengan usulan 3; ubah atau ganti test ini. Laporkan nama test baru (batas bawaan, pengali otomatis, skor tepat di batas) agar dicantumkan sebagai bukti di BAB 4.
    - Baris Black Box BB-09, BB-13, BB-18, dan BB-22 di draf diberi komentar `% BUKTI DIPERLUKAN` karena masih memakai data 1–10/pengali 10. Setelah kode berubah, uji ulang keempatnya dengan data 1–5 dan catat hasil nyatanya di sini.

---

## 2. Revisi draft skripsi

### BAB 4.3: Rancangan

- [x] **D1. UC-05 Kelola Relasi Jenjang.** Ubah agar sesuai kode: target **dihitung otomatis** dari level jabatan (Kadis/Kabid/Staff) dan bidang. Selisih maksimal satu level, satu bidang, kecuali Kadis yang lintas bidang. Admin cukup mengelola data jabatan dan bidang. Hapus kalimat "hubungan setingkat tidak ditentukan melalui asumsi sistem". Perbarui juga narasi (Tabel 4.7), activity diagram (Gbr 4.8), dan sequence diagram (Gbr 4.20).
  - Teks pengganti siap: [draf-skripsi/D1-UC05-bidang-dan-jenjang.md](draf-skripsi/D1-UC05-bidang-dan-jenjang.md). Diterapkan ke `.tex` oleh room LaTeX; diagramnya digambar ulang.
- [ ] **D2. UC-03 + UC-04.** Gabungkan, atau jelaskan bahwa akun pengguna dibuat bersamaan dengan data pegawai.
  - **Rekomendasi (room SIKAP):** gabungkan menjadi satu use case, misalnya "Kelola Data Pegawai dan Akun". Tabel 4.5 dan 4.6, Gbr 4.6 dan 4.7, serta Gbr 4.18 dan 4.19 dilebur menjadi satu narasi, satu activity diagram, dan satu sequence diagram. Penomoran tabel dan gambar berikutnya ikut bergeser.
  - **Fakta kode** (dicek 2026-12-16):
    - Pegawai dan akun adalah **satu record** di tabel `users`. Tidak ada tabel pegawai terpisah. Satu formulir di menu "Manajemen Pegawai" (`EmployeeController` → `EmployeeWriter::save`) menyimpan identitas (nama, NIP, email), akun (password, status aktif), dan struktur (jabatan/peran, bidang) sekaligus.
    - Route: `admin.employees.index/create/store/edit/update`. **Tidak ada route hapus**: pegawai hanya dinonaktifkan, dan riwayat penilaian tetap tersimpan. Tidak ada registrasi publik.
    - Validasi (`EmployeeController::save`):
      - nama wajib (maks. 150);
      - email wajib dan unik;
      - NIP opsional, hanya angka, unik;
      - password wajib saat tambah (min. 8, dengan konfirmasi) dan opsional saat ubah;
      - peran, bidang, dan status aktif wajib.
    - Aturan bisnis (`EmployeeWriter::save`):
      - Kabid dan Staf wajib memiliki bidang aktif di instansi yang sama. Kadis dan Admin tidak memiliki bidang.
      - Jabatan atau bidang pegawai yang menjadi peserta periode **yang sedang dibuka** tidak dapat diubah. Pesannya: "Tutup periode terkait sebelum mengubah struktur pegawai."
      - Admin tidak dapat menonaktifkan atau mengubah perannya sendiri.
      - Akun hasil impor harus diberi password awal sebelum diaktifkan.
      - Saat password diganti, sesi lain milik pegawai tersebut diakhiri.
      - Saat email diganti, status verifikasi email di-reset.
    - Setiap simpan tercatat di log aktivitas (kategori pegawai).
    - Data tambahan di formulir: foto pegawai (opsional, `IdentityPhoto`).
    - Impor dari Excel adalah use case terpisah (`<<extend>>`), lihat D3.
  - Kalimat "...tersedia untuk pemetaan jenjang" pada pasca kondisi Tabel 4.6 perlu diganti mengikuti D1: jabatan dan bidang menjadi dasar perhitungan target otomatis.
- [ ] **D3. Use case baru:** *Import Data Pegawai* (`<<extend>>` Kelola Data Pegawai) dan *Monitoring Progres & Kirim Pengingat* (`<<extend>>` Kelola Periode). Tambahkan narasi, activity diagram, dan sequence diagram untuk masing-masing.
  - Catatan: draf belum menyebut impor maupun monitoring sama sekali, jadi keduanya ditulis dari nol. Gunakan nama UC induk yang dipakai setelah D2 (UC gabungan pegawai dan akun) dan nama di Tabel 4.8 (kelola periode penilaian).
  - **Fakta kode: Import Data Pegawai** (`EmployeeImportController`, dicek 2026-12-16)
    - Route:
      - `admin.employees.import` (halaman);
      - `admin.employees.template` (unduh template .xlsx);
      - `admin.employees.preview` (unggah dan pratinjau);
      - `admin.employees.confirm` (simpan).
      - Menu: tombol impor di Manajemen Pegawai.
    - Alurnya dua tahap: **unggah → pratinjau → konfirmasi**. Tidak ada data yang tersimpan sebelum Admin mengonfirmasi.
    - Input:
      - OPD tujuan (terkunci ke unit Admin);
      - mode **tambah** (akun baru) atau **perbarui** (akun yang sudah ada);
      - file .xlsx maks. 2 MB, 1–500 baris data.
      - Header wajib persis: `nama, nip, email, kode_opd, kode_subunit, level_dinas, status_akun`.
    - Keamanan file: file dibaca di proses PHP terpisah (batas memori 64 MB, waktu 15 detik), dan file unggahan langsung dihapus setelah dibaca. File yang tidak bisa dibaca atau mengandung formula ditolak.
    - Validasi per baris: semua kesalahan ditampilkan di pratinjau, per nomor baris Excel.
      - nama/email/NIP sama seperti formulir pegawai (email unik, NIP angka unik);
      - `kode_opd` harus sama dengan OPD tujuan;
      - `level_dinas` hanya kadis/kabid/staff;
      - kabid/staff wajib memiliki `kode_subunit` yang terdaftar dan aktif;
      - `status_akun` aktif/nonaktif;
      - email atau NIP ganda di dalam file;
      - sel NIP harus berformat teks agar angka nol di depan tidak hilang;
      - baris harus sesuai mode (mode tambah menolak akun yang sudah ada, mode perbarui menolak akun yang belum ada);
      - akun milik OPD lain ditolak;
      - jabatan/bidang pegawai yang menjadi peserta periode dibuka tidak dapat diubah.
    - Pratinjau berlaku 30 menit dan terikat ke Admin pengunggah (token). Setelah kedaluwarsa, file harus diunggah ulang.
    - Saat konfirmasi, semua baris **divalidasi ulang di dalam satu transaksi**. Bila ada satu baris yang tidak valid, seluruh impor dibatalkan (tidak ada penyimpanan sebagian).
    - Akun baru hasil impor selalu **nonaktif** dan ditandai `requires_password_setup`. Akun baru aktif setelah Admin menetapkan password awal lewat formulir pegawai (lihat D2).
    - Penyimpanan per baris memakai `EmployeeWriter::save` yang sama dengan formulir. Impor dicatat di log aktivitas (jumlah baris dan mode).
    - Test: `test_excel_import_previews_then_confirms_atomic_inactive_accounts_and_preserves_nip`, `test_excel_rejects_duplicate_rows_and_revalidates_before_commit_without_partial_writes`, `test_excel_disallows_elevated_roles_other_opds_numeric_nip_and_formulas`, `test_import_preview_keeps_batch_context_and_recovers_from_expiry`.
  - **Fakta kode: Monitoring Progres & Kirim Pengingat** (`MonitoringController`, `PeriodWorkflow::progress`)
    - Route: `admin.monitoring` (halaman Monitoring Penilaian) dan `admin.monitoring.remind` (POST per periode).
    - Progres dihitung dari **tugas penilaian** periode (dibentuk saat periode dibuka, lihat D1). Satu tugas dinyatakan selesai bila sudah ada laporan penilaian dari penilai tersebut untuk target tersebut.
    - Tampilan:
      - ringkasan progres periode;
      - daftar **dikelompokkan per penilai**, berisi target, status Selesai/Belum Selesai, dan waktu pengingat terakhir;
      - penanda bila akun penilai atau target nonaktif.
      - Filter: periode, bidang, jenjang, status, pencarian nama. Paginasi: 10/25/50/100 per halaman.
    - Pengingat:
      - Hanya bisa dikirim saat periode **menerima penilaian** (status dibuka dan tanggal hari ini berada di rentang periode).
      - Sistem menandai `reminded_at` pada semua tugas yang belum selesai dengan penilai dan target aktif.
      - **Pengingat berupa notifikasi di dalam aplikasi, bukan email.** Penilai melihat pesan "Admin mengingatkan Anda untuk menyelesaikan N tugas penilaian yang masih tertunda" di dashboard (`assessment/period-status.blade.php`).
      - Pengiriman pengingat dicatat di log aktivitas.
    - Akses: Admin, dibatasi ke unitnya (`OpdScope`). Pimpinan tidak membuka halaman monitoring.
    - Test: `test_monitoring_groups_evaluators_paginates_groups_and_filters_snapshot_level`, `test_monitoring_reminders_and_frozen_history_match_saved_reports`, `test_monitoring_redesign_retains_scope_progress_and_filtered_group_details`, `test_monitoring_does_not_invent_legacy_task_progress`.
  - Draf tidak menyebut pengingat lewat email, jadi tidak ada kalimat lama yang bertentangan. Saat menulis, sebutkan dengan jelas bahwa pengingat berupa notifikasi di dalam aplikasi.
- [ ] **D4. Tabel 4.2 Aktor.** Sesuaikan hak Admin dan Pimpinan dengan hasil keputusan di bagian 0.
  - **Rekomendasi:** tiga aktor (Admin, Pegawai, Pimpinan) dan uraian 4.3.2 tetap dipakai, karena sudah sesuai sistem. Yang diubah hanya isi Tabel 4.2 dan dua kalimat yang masih bersifat "usulan/memerlukan validasi" untuk fitur yang sekarang sudah dibangun.
  - Pemetaan aktor ke peran di sistem (`roles.code`):

    | Aktor skripsi | Peran di sistem | Catatan |
    |---|---|---|
    | Admin | `opd_admin` (level 0) | Tidak menilai dan tidak dinilai. |
    | Pegawai | `kabid` (level 2), `staff` (level 3) | Kepala Bidang dan Staf. |
    | Pimpinan | `kadis` (level 1) | Juga menjalankan peran Pegawai (menilai dan dinilai). |
    | *(di luar skripsi)* | `super_admin` | BKPSDM; tidak ditulis di skripsi. |

  - **Admin** (grup route `EnsureAdmin`, dibatasi ke unitnya oleh `OpdScope`):
    - mengelola data pegawai dan akun, termasuk impor Excel (D2, D3);
    - mengelola bidang/subunit (D1);
    - mengelola instrumen milik unitnya (buat, ubah draf, terbitkan, salin versi, pensiunkan, aktif/nonaktif); instrumen umum hanya dapat dilihat;
    - mengelola periode (buat, ubah, buka, tutup, arsipkan);
    - memantau progres dan mengirim pengingat (D3);
    - membuka visualisasi dan rekap, termasuk **rincian per penilai** (identitas penilai hanya terlihat oleh Admin), lalu mengekspor rekap ke CSV, Excel, atau cetak;
    - membaca log aktivitas unitnya.
    - Admin **tidak** dapat: menilai atau dinilai, mengisi penilaian (halaman penilaian ditolak dengan 403), mengubah peran atau menonaktifkan dirinya sendiri, mengubah struktur pegawai yang menjadi peserta periode dibuka, atau mengubah laporan penilaian yang sudah terkirim.
  - **Pegawai** (Kabid, Staf):
    - membuka dashboard yang berisi status periode, daftar tugas penilaian, dan notifikasi pengingat dari Admin;
    - mengisi penilaian hanya untuk target yang ada di tugasnya, selama periode menerima penilaian;
    - melihat riwayat penilaian yang pernah dikirimnya (`assessment.history`: status terkirim/belum/terlewat, rata-rata, rekomendasi);
    - mengelola profil sendiri (foto, email, password).
    - Pegawai **tidak** dapat: menilai diri sendiri, mengirim ulang atau mengubah penilaian yang sudah terkirim, melihat hasil penilaian dirinya atau pegawai lain, maupun mengetahui siapa yang menilainya.
  - **Pimpinan** (Kepala Dinas):
    - memiliki seluruh hak Pegawai (menilai Kabid lintas bidang, dan dinilai oleh Kabid);
    - di dashboard, melihat bagian tambahan **Ringkasan Evaluasi** unitnya;
    - membuka Visualisasi dan Rekap & Laporan secara **baca-saja**, lalu mengekspor CSV, Excel, atau cetak (middleware `EnsureReportViewer`);
    - **tidak** melihat identitas penilai: rincian per penilai diganti dengan pesan "Rincian per penilai tidak ditampilkan untuk menjaga kerahasiaan penilai".
    - Pimpinan **tidak** dapat membuka monitoring, log aktivitas, atau mengelola data apa pun.
  - Keputusan kepegawaian (misalnya kenaikan jabatan) **tidak dicatat** di sistem. Sistem hanya menyajikan skor dan opini rekomendasi Ya/Tidak sebagai bahan pertimbangan. Kalimat draf tentang hal ini sudah sesuai.
  - Kalimat yang perlu diubah di 4.3.2 dan 4.3.3:
    - "Penetapan petugas, lingkup akses, dan penggabungan peran memerlukan validasi instansi." → Peran sudah ditetapkan seperti di atas, dan Kepala Dinas menjalankan peran Pimpinan sekaligus Pegawai. Validasi instansi tetap dapat disebut untuk penerapan resmi.
    - "Dashboard, manajemen pengguna, periode, instrumen, riwayat dan log aktivitas merupakan pengembangan rancangan yang memerlukan validasi." → Semuanya sudah dibangun, jadi kalimat ini disesuaikan.
  - Bukti test: `test_leader_reads_reports_of_own_unit_without_evaluator_identity`, `test_local_admin_manages_only_own_unit`, `test_history_lists_only_own_submissions_and_public_landing_has_no_data`, `test_activity_log_records_key_actions_without_assessment_content_and_is_scoped`.
- [ ] **D5. PDM, CDM, dan class diagram** (Gbr 4.28–4.30). Lihat tabel perbedaan di bagian 3.
  - **Fakta skema lengkap:** [draf-skripsi/D5-model-data.md](draf-skripsi/D5-model-data.md). Isinya: tabel yang masuk dan tidak masuk skripsi, kolom dengan tipe MySQL dan kunci, kardinalitas CDM, method penting untuk class diagram, dan 7 perubahan dari diagram draf. Diambil dari skema hasil migrasi pada 2026-12-16.
  - Uraian 4.3.6–4.3.8 di draf masih memakai kata "diusulkan". Ganti dengan "diterapkan", karena diagram sekarang menggambarkan sistem yang sudah dibangun.

### BAB 4.4 – 4.6: Implementasi dan pengujian

- [ ] **D6. 4.4 Perancangan antarmuka.** Ganti spesifikasi usulan dengan screenshot aktual.
  - **Screenshot siap:** 25 gambar di `docs/draf-skripsi/screenshots/`. Daftar dan keterangannya, termasuk pemetaan ke UC, ada di [DAFTAR.md](draf-skripsi/screenshots/DAFTAR.md). Cara membuat ulang ada di [README.md](draf-skripsi/screenshots/README.md). Data demo sintetis (ThesisDemoSeeder).
  - Cakupan: login (normal dan gagal); Admin (dashboard, pegawai, tambah pegawai, impor dan pratinjau kesalahan, bidang, instrumen, periode, monitoring setelah pengingat, visualisasi keseluruhan dan per pegawai, rekap, log); Pimpinan (dashboard dengan ringkasan, rekap tanpa identitas penilai); Pegawai (dashboard dengan notifikasi pengingat, daftar target, formulir, riwayat, profil); serta satu tampilan ponsel.
  - Saran isi 4.4: kalimat "Spesifikasi berikut belum berupa tangkapan layar..." dan penanda [RANCANGAN DIPERLUKAN] dihapus. Tabel 4.15 diubah menjadi daftar halaman → gambar → UC (bisa memakai DAFTAR.md). Bila screenshot ditempatkan di 4.5.2 (D8), 4.4 cukup memuat beberapa gambar utama per aktor agar tidak berulang.
  - Tidak ada wireframe terpisah di repo. Screenshot inilah antarmuka finalnya.
- [ ] **D7. 4.5.1 Lingkungan.** Isi bagian yang masih *[BUKTI DIPERLUKAN]*: Laravel 11, PHP, MySQL, dan daftar dependensi dari `composer.json`.
  - **Fakta lingkungan** (dicek 2026-12-16 dari `composer.lock`, `package-lock.json`, `.env` tanpa rahasia, dan server lokal):

    | Komponen | Versi / nilai | Sumber |
    |---|---|---|
    | Framework | Laravel **11.51.0** | `composer.lock` |
    | Bahasa server | PHP **8.5.8** (dikembangkan dan diuji); syarat minimum PHP **8.2** | `php -v`, `composer.json` |
    | Basis data | MySQL **8.4.3** (pengembangan); SQLite in-memory untuk test otomatis | `php artisan db:show`, `phpunit.xml` |
    | Lingkungan lokal | Laragon di Windows 11 (PHP, MySQL, web server) | path `php.ini` |
    | Tampilan | Blade (Laravel), Bootstrap **5.3.2** dan Bootstrap Icons **1.11.1** via CDN, font Inter, CSS sendiri di `public/css/` (sikap, landing, monitoring, reports, visualizations) | `layouts/app.blade.php` |
    | Grafik | Chart.js **4.5.1**, di-bundle dengan Vite **6.4.1** (laravel-vite-plugin 1.3.0) | `package-lock.json` |
    | Baca/tulis Excel | shuchkin/simplexlsx **1.1.19** (impor), shuchkin/simplexlsxgen **1.5.17** (template dan ekspor) | `composer.lock` |
    | Autentikasi UI | laravel/ui **4.6.3** | `composer.lock` |
    | Pengujian | PHPUnit **11.5.55** (121 test fitur/unit), `node:test` bawaan Node.js **22** (19 test JS), Playwright Python (screenshot D6) | `composer.lock`, `tests/` |
    | Gaya kode | Laravel Pint 1.29.0 | `composer.lock` |
    | Pengendalian versi | Git (17 commit sejak 2026-10-06) | `git log` |

  - Konfigurasi penting (tanpa rahasia):
    - `SESSION_DRIVER`, `CACHE_STORE`, dan `QUEUE_CONNECTION` = `database`.
    - `APP_TIMEZONE` = UTC; waktu ditampilkan dalam **WIB (Asia/Jakarta)** di kode.
    - Login dibatasi **10 percobaan per menit**. Perubahan akun di profil dibatasi 6 per menit.
  - Ekstensi PHP yang dibutuhkan: pdo_mysql (pdo_sqlite untuk test), mbstring, openssl, fileinfo (validasi unggahan foto/Excel), gd.
  - Langkah instalasi untuk lampiran: `composer install`, `npm install`, salin `.env.example` ke `.env` dan atur DB, `php artisan key:generate`, `php artisan migrate`, `npm run build`, lalu `php artisan serve`. Data demo skripsi: `php artisan db:seed --class=ThesisDemoSeeder` (di database kosong).
  - **Jangan ditulis:** Tailwind CSS. Sisa kerangka Laravel ini (Tailwind, PostCSS, axios, `welcome.blade.php`) sudah dihapus pada 2026-12-21. Antarmuka memakai Bootstrap 5.3.2 dari CDN dan CSS sendiri di `public/css/`; Vite hanya membangun `resources/js/admin-dashboard.js` (Chart.js).
  - Catatan: `run.ps1` (skrip `npm run dev`) masih mengarah ke PHP 8.3, sedangkan pengembangan saat ini memakai PHP 8.5.8. Pada PHP 8.5, Laravel 11 memunculkan peringatan *deprecated* yang diredam di `bootstrap/app.php` (W7). Bila ditanya penguji, versi yang aman disebut adalah PHP 8.2–8.4, sesuai dukungan resmi Laravel 11.
- [ ] **D8. 4.5.2 Implementasi.** Cocokkan setiap UC dengan controller/halaman beserta screenshot-nya.
  - **Fakta implementasi per UC:** [draf-skripsi/D8-implementasi-per-uc.md](draf-skripsi/D8-implementasi-per-uc.md). Isinya: tabel ringkas UC → aktor → controller → nomor gambar D6; untuk setiap UC, route, aturan bisnis beserta lokasinya di kode, dan nama test sebagai bukti; ditambah lima aturan lintas UC (pembatasan unit, snapshot, WIB, kerahasiaan penilai, transaksi).
  - Kalimat di 4.5.2 yang perlu dihapus: "fungsi baru masih berstatus usulan" dan penanda [BUKTI DIPERLUKAN].
- [ ] **D9. 4.5.3 Iterasi.** Gunakan riwayat commit dan dokumen di `docs/` (audit, evaluasi) sebagai bukti iterasi Agile.
  - **Fakta iterasi:** [draf-skripsi/D9-iterasi-agile.md](draf-skripsi/D9-iterasi-agile.md). Isinya: 7 iterasi (2026-10-06 s.d. 2026-12-16) yang dipetakan ke tahap Agile BAB 3, lengkap dengan commit dan dokumen bukti; angka pertumbuhan test; saran struktur 4.5.3.
  - **Wajib ditulis jujur:** umpan balik berasal dari pemilik proyek dan audit, bukan dari pengguna instansi. Tahap review (UAT) dan launch belum dilakukan, dan sistem masih berjalan lokal. Sebagian pekerjaan November di-commit sekaligus pada 27 November, jadi tanggal iterasi diambil dari dokumen.
- [ ] **D10. 4.6.1 Black Box.** Jalankan BB-01 s.d. BB-22 dan isi hasil aktual. Test otomatis di `tests/Feature` bisa menjadi bukti pendukung.
  - **Hasil (2026-12-16):** [draf-skripsi/blackbox/HASIL.md](draf-skripsi/blackbox/HASIL.md). **22 dari 22 skenario berhasil.** Setiap baris berisi skenario dan masukan yang benar-benar dipakai, keluaran yang diharapkan (dari Tabel 4.16 draf), hasil aktual dengan angka atau kode HTTP, status, dan nama berkas tangkapan layar. Cara pengujian dan cara menjalankan ulang ada di [draf-skripsi/blackbox/README.md](draf-skripsi/blackbox/README.md).
  - **Cara pengujian untuk paragraf pembuka 4.6.1:** dijalankan dari luar sistem lewat browser Chromium (Playwright) dan permintaan HTTP yang sama dengan browser, memakai akun dan data demo `ThesisDemoSeeder` (data sintetis 26 akun Diskominfostandi). Keberhasilan diperiksa dua kali: dari tampilan, dan dari isi database (apakah data tersimpan atau tidak). Angka rekap dan visualisasi dibandingkan dengan perhitungan ulang memakai rumus BAB 3: BB-13 mencocokkan 25 dari 25 pegawai, dan BB-18 menampilkan 6,90 dengan acuan 6,90.
  - **Wajib ditulis jujur:** BB-17 (gagal simpan di tengah transaksi) tidak bisa dipicu dari browser. Bagian itu dibuktikan dengan test otomatis `test_detail_failure_rolls_back_the_entire_assessment`. Pengujian dijalankan oleh penulis terhadap data demo, bukan oleh pengguna instansi.
  - **Temuan selama pengujian:** pesan validasi bawaan Laravel masih berbahasa Inggris (BB-05). Skenario tetap berhasil karena data ditolak dan pesan tampil, tetapi bahasanya belum sesuai. Dicatat sebagai W14 dan sudah diperbaiki; `HASIL.md` sudah memuat hasil BB-05 setelah perbaikan. Bila ingin, temuan ini boleh disebut di 4.6.1 sebagai contoh perbaikan dari hasil pengujian.
  - **Bukti tambahan yang boleh dikutip:** pembatasan login 10 percobaan per menit ikut teramati saat pengujian (HTTP 429 ketika skrip login berulang dengan cepat). Ini mendukung fitur "pembatasan percobaan login" di D11.
  - Gambar bukti `BB-*.png` tidak di-commit. Buat ulang dengan skrip, lalu salin yang dibutuhkan ke folder gambar skripsi. Tidak semua 22 gambar perlu masuk; cukup beberapa yang mewakili (misalnya BB-05, BB-06, BB-13, BB-14).
- [ ] **D11. Fitur tambahan yang belum ditulis:** snapshot nama/bidang saat penilaian, interpretasi hasil, profil dan foto pegawai, pembatasan percobaan login, dan perlindungan CSV injection. Pilih mana yang layak masuk 4.5.
  - **Fakta fitur:** [draf-skripsi/D11-fitur-tambahan.md](draf-skripsi/D11-fitur-tambahan.md). Isinya: cara kerja, lokasi kode, dan test untuk kelima fitur, ditambah rekomendasi penempatan. Disarankan: snapshot, pembatasan login, dan perlindungan CSV/Excel injection masuk 4.5.2 (bisa digabung dalam subbagian keamanan); interpretasi hasil masuk dengan catatan "aturan sementara"; profil dan foto cukup disebut singkat.
  - **Wajib ditulis jujur:** ambang kategori Rendah/Sedang/Tinggi (60% dan 80% dari skala maksimum) adalah aturan sementara buatan penulis, bukan ketentuan instansi. Kategori dan saran tindak lanjut hanya membantu membaca hasil, bukan keputusan.
- [ ] **D12. BAB 1.3 Batasan Masalah.** Tegaskan bahwa sistem diterapkan di satu instansi, yaitu Diskominfostandi.
  - **Fakta lingkup dari kode (2026-12-17).** Setiap butir di bawah bisa menjadi satu poin batasan. Room LaTeX memilih dan merumuskan kalimatnya.
    1. **Tempat:** satu instansi, yaitu Diskominfostandi Kota Bekasi. Data demo yang dipakai untuk screenshot dan pengujian berisi satu OPD dengan 26 akun sintetis: 1 Admin, 1 Kepala Dinas, 4 Kepala Bidang, dan 20 staf di 4 bidang (`ThesisDemoSeeder`).
    2. **Branding (keputusan W12):** SIKAP adalah sistem milik BKPSDM Kota Bekasi yang diterapkan dan diuji di Diskominfostandi. Karena itu, tulisan "BKPSDM KOTA BEKASI" di sidebar dan halaman login wajar muncul di screenshot. Fitur tingkat BKPSDM (Super Admin, kelola OPD, laporan lintas OPD) ada di sistem tetapi berada di luar lingkup penelitian.
    3. **Pengguna:** tiga aktor, yaitu Admin OPD, Pimpinan (Kepala Dinas), dan Pegawai (Kepala Bidang dan staf). Lihat D4.
    4. **Yang dinilai:** perilaku kerja, bukan capaian kinerja atau SKP. Penilaian dilakukan antarpegawai dengan aturan `User::canEvaluate`: selisih jenjang paling banyak satu tingkat, dalam bidang yang sama (kecuali Kepala Dinas), bukan diri sendiri, dan akun aktif.
    5. **Instrumen dan perhitungan:** satu versi instrumen terbit dipakai per periode. Skor berupa bilangan bulat dalam skala instrumen (data demo 1–10). Semua butir berbobot sama. Nilai akhir adalah rata-rata dikali pengali konversi (data demo ×10), dan ditandai "sementara" di layar karena rumus resminya belum ditetapkan instansi.
    6. **Fungsi hasil:** rekap, visualisasi, kategori Rendah/Sedang/Tinggi, dan "Pendapat penilai" adalah bahan pertimbangan bagi pimpinan, bukan keputusan. Sistem tidak terhubung dengan tunjangan, SKP, atau keputusan kepegawaian.
    7. **Pengingat:** hanya di dalam aplikasi (kolom `reminded_at` pada tugas penilaian). Tidak ada pengiriman email, WhatsApp, atau notifikasi push (tidak ada pemanggilan `Mail` atau `notify` di `app/`).
    8. **Integrasi:** tidak terhubung dengan sistem lain (misalnya SIASN, e-Kinerja, atau SSO pemerintah). Tidak ada pemanggilan API eksternal di `app/`, dan tidak ada `routes/api.php`. Data pegawai diisi manual atau diimpor dari berkas `.xlsx` (D3).
    9. **Platform:** aplikasi web (Laravel 11, MySQL) yang diakses lewat peramban, tanpa aplikasi mobile. Saat penelitian, sistem dijalankan di lingkungan lokal dan belum dipasang di server instansi (D7, D9). Waktu mengikuti WIB.
    10. **Pengujian:** Black Box (D10) dijalankan oleh penulis dengan data sintetis. Pengujian penerimaan oleh pengguna instansi (UAT) belum dilakukan (D9). Butir ini bisa ditulis di Batasan Masalah atau cukup di 4.6, asalkan konsisten.

### Penamaan halaman dan lingkup (2026-12-23)

- [x] **D13. Samakan nama halaman web dan UML.** Web sudah diganti (room SIKAP, 2026-12-23); room LaTeX menyesuaikan nama di BAB 4 (narasi use case, Tabel 4.16 Spesifikasi Antarmuka, keterangan screenshot).
  - **Nama akhir** (menu, judul halaman, dan judul use case/antarmuka):

    | Use case | Nama halaman di web |
    |---|---|
    | UC-01 Login | Login (tombol "Masuk") |
    | UC-02 Dashboard | Dashboard |
    | UC-03 Kelola Data Pegawai dan Akun | **Data Pegawai**; fitur pendukung **Impor Data Pegawai** |
    | UC-04 Kelola Bidang dan Jenjang Jabatan | **Bidang** (lihat D14) |
    | UC-05 Kelola Periode Penilaian | Periode Penilaian; fitur pendukung **Monitoring Penilaian** (dulu "Monitoring Progres dan Kirim Pengingat") |
    | UC-06 Kelola Instrumen Penilaian | **Instrumen Penilaian** |
    | UC-07 Isi Penilaian Perilaku | **Penilaian Perilaku**, formulirnya **Form Penilaian Perilaku** |
    | UC-08 Riwayat Penilaian | Riwayat Penilaian |
    | UC-09 Lihat dan Ekspor Laporan | **Laporan Penilaian** (dulu "Rekap & Laporan" / "Rekap Hasil Penilaian") |
    | UC-10 Log Aktivitas | Log Aktivitas |
    | UC-11 Logout | tombol "Keluar" |
    | (bukan use case) | Visualisasi Penilaian: belum diubah, menunggu keputusan desain dashboard |
    | (bukan use case) | Profil Saya: cukup disebut fitur pendukung |

  - Breadcrumb di atas halaman sekarang memakai nama grup sidebar: Utama, Penilaian, Hasil, Pengendalian, Akun.
  - **Inkonsistensi di draf:** Tabel 4.16 Spesifikasi Antarmuka masih memakai penomoran lama UC-03 s.d. UC-12 dan nama lama ("Manajemen pengguna", "Data pegawai dan jenjang"), sedangkan tabel "Pemetaan use case ke implementasi" sudah UC-01 s.d. UC-11. Samakan ke UC-01 s.d. UC-11.
  - Kode: `resources/views/layouts/app.blade.php` (sidebar, breadcrumb), judul di `resources/views/admin/*`, `resources/views/assessment/*`.
  - Selesai (room LaTeX, 2026-12-23): `Skripsi_LaTeX/bab/bab4.tex` Tabel Spesifikasi Antarmuka (kini tercetak sebagai Tabel 4.17 karena dua tabel narasi baru) ditulis ulang memakai nama halaman web (Data Pegawai, Bidang, Periode Penilaian, Monitoring Penilaian, Instrumen Penilaian, Penilaian Perilaku, Riwayat Penilaian, Laporan Penilaian, Visualisasi Penilaian, Log Aktivitas, tombol Keluar) dan nama use case tanpa nomor (penomoran menunggu D21). Narasi dan uraian sequence: "Manajemen Pegawai" → Data Pegawai, "Bidang/Subunit" → Bidang, "Kelola Periode/Instrumen Penilaian" → Periode/Instrumen Penilaian, "Isi Penilaian Perilaku" → Penilaian Perilaku, "Lihat Laporan Penilaian" → Laporan Penilaian; halaman profil disebut Profil Saya. Keterangan screenshot belum diubah (D16 ditunda).
- [ ] **D14. UC-04 Kelola Bidang dan Jenjang Jabatan: usulan dijadikan fitur pendukung UC-03.** Belum diputuskan pengguna; rekomendasi room SIKAP:
  - Di lingkup skripsi (satu OPD), Admin OPD hanya menambah, mengubah nama, dan menonaktifkan bidang di unitnya (`WorkUnitController::department`, route `admin.units.department`). Menambah OPD hanya untuk Super Admin (`EnsureSuperAdmin`).
  - **Tidak ada halaman jenjang jabatan:** Kadis/Kabid/Staff adalah peran tetap (`RoleSeeder`) yang dipilih di formulir Data Pegawai. Kata "jenjang jabatan" di nama use case tidak punya halaman sendiri.
  - Usulan: hapus UC-04 sebagai use case berdiri sendiri, jadikan fitur pendukung UC-03 bernama "Kelola Data Bidang" (seperti Impor Data Pegawai). Jumlah use case menjadi 10. Penomoran sesudahnya ikut bergeser.
  - Saat Super Admin masuk skripsi (lihat D15), use case "Kelola Perangkat Daerah dan Bidang" bisa berdiri sendiri lagi.
- [ ] **D15. Lingkup Super Admin BKPSDM: belum masuk skripsi.** Pengguna (BKPSDM) meminta lingkup lebih luas: Super Admin BKPSDM dan banyak OPD. Super Admin dan BKPSDM adalah **satu aktor** (peran `super_admin`, nama "Super Admin BKPSDM").
  - Rencana bertahap: presentasi ke pengguna dengan lingkup luas dulu; setelah disetujui, Super Admin digabung ke skripsi untuk sidang akhir. **Sampai ada keputusan itu, jangan ubah aktor, use case, atau batasan masalah di `.tex`.**
  - Data demo situs: `MultiOpdDemoSeeder` (Super Admin + DISKOMINFOSTANDI, BKPSDM, DISDUKCAPIL; 55 akun sintetis). Data DISKOMINFOSTANDI sama persis dengan `ThesisDemoSeeder`, yang tetap dipakai untuk screenshot dan pengujian skripsi.
  - Aturan kata sandi baru: hanya Super Admin yang mengganti kata sandi sendiri (`User::canChangeOwnPassword()`). Admin OPD, Kadis, Kabid, dan Staf tidak; kata sandi mereka diatur lewat Data Pegawai. Bila BAB 4 menyebut pengguna mengganti kata sandi di Profil, sesuaikan.
- [ ] **D16. Screenshot BAB 4 diambil ulang** setelah redesign tampilan (2026-12-22) dan penggantian nama halaman (D13). Pakai `ThesisDemoSeeder` seperti sebelumnya.
- [x] **D17. UC-06 Kelola Instrumen Penilaian: instrumen terbit masih dapat diedit sampai dipakai periode** (diubah room SIKAP 2026-12-23, commit `026dd03`). Bila narasi, activity diagram, atau sequence diagram UC-06 menyebut instrumen terbit langsung dikunci, sesuaikan.
  - **Aturan baru** (`InstrumentVersion::isEditable()`):
    - Draft: selalu dapat diedit.
    - Terbit dan **belum** dipakai periode mana pun: dapat diedit langsung (tombol "Edit Instrumen", tombol simpan "Simpan Perubahan"); status tetap terbit. Tidak ada versi baru.
    - Terbit dan **sudah** dipakai periode: dikunci agar laporan lama tetap memakai butir yang sama. Halaman menampilkan "Sudah dipakai N periode" dan label "Dikunci · untuk perubahan, pakai Tambah Instrumen". Untuk perubahan, admin membuat instrumen baru.
    - Nonaktif (pensiun): dikunci.
  - Server ikut menolak pengeditan yang tidak diizinkan (`InstrumentController::edit` dan `save` → 403), bukan hanya menyembunyikan tombol.
  - Log Aktivitas: "Mengubah instrumen terbit {kode}" (aksi `updated`); draft tetap "Menyimpan draft instrumen {kode}".
  - Hak akses tidak berubah: Admin OPD mengelola instrumen unitnya; instrumen umum (semua OPD) hanya dapat diubah Super Admin, jadi di lingkup skripsi Admin OPD hanya melihatnya.
  - Tombol duplikat "Buat Instrumen Baru" dihapus; membuat instrumen hanya lewat "Tambah Instrumen".
  - Bukti test: `test_dynamic_version_scale_questions_raw_mean_and_immutable_published_versions`, `test_instrument_workspace_disables_version_creation_and_category_configuration`.
  - Selesai (room LaTeX, 2026-12-23): `Skripsi_LaTeX/bab/bab4.tex` narasi kelola instrumen penilaian (skenario utama/alternatif dan pasca kondisi), uraian activity dan sequence diagram, serta subbagian implementasi kelola instrumen (`InstrumentVersion::isEditable`, 403 dari server, Edit Instrumen/Tambah Instrumen). Gambar activity/sequence instrumen tidak diubah karena labelnya umum ("Operasi versi diizinkan?").
- [x] **D18. UC-02 Dashboard berubah** (room SIKAP, 2026-12-23).
  - Admin OPD: cincin progres periode (tugas selesai/total, "sisa N hari", tanggal periode) dan batang progres per bidang, dengan tautan ke Monitoring Penilaian.
  - Super Admin: cincin progres gabungan periode berjalan semua OPD dan progres per OPD (di luar lingkup skripsi, lihat D15).
  - Staf/Kabid/Kadis: cincin kecil progres tugas sendiri di kotak periode, plus "sisa N hari".
  - Bagian "Penilaian Terbaru" **dihapus** dari dashboard Admin. Grafik hasil tidak ditaruh di dashboard; grafik hasil ada di Visualisasi Penilaian (D20).
  - Notifikasi pengingat di dashboard pegawai sudah tidak ada (D22).
  - Kode: `AssessmentController::dashboard` dan `dashboardInsights`, `resources/views/dashboard/admin.blade.php`, `resources/views/assessment/period-status.blade.php`.
  - Screenshot dashboard di BAB 4 diambil ulang (D16).
  - Selesai (room LaTeX, 2026-12-23): `Skripsi_LaTeX/bab/bab4.tex` narasi lihat dashboard (cincin progres, sisa hari, progres per bidang, tautan Monitoring Penilaian; cincin progres tugas sendiri untuk Pegawai/Pimpinan), tabel aktor, subbagian implementasi dashboard (tanpa Penilaian Terbaru, tanpa pengingat, grafik dipindah ke Visualisasi Penilaian), baris Dashboard pada Tabel Spesifikasi Antarmuka dan tabel keterlacakan.
- [x] **D19. Monitoring Penilaian menjadi use case sendiri** (diputuskan pengguna 2026-12-23; sebelumnya fitur pendukung UC-05 Kelola Periode).
  - **Aktor:** Admin OPD (Super Admin juga, di luar lingkup skripsi). Pimpinan dan Staf tidak punya akses (`EnsureAdmin`).
  - **Tujuan:** memastikan semua tugas penilaian dalam periode diselesaikan.
  - **Alur utama** (`MonitoringController::index`, route `admin.monitoring`):
    1. Admin membuka Monitoring Penilaian; periode berjalan terpilih otomatis.
    2. Sistem menampilkan progres periode (tugas selesai/total, persen), jumlah kelompok penilai, dan skala versi instrumen.
    3. Admin menyaring menurut periode, bidang penilai, jenjang penilai, status tugas (tertunda/selesai), atau nama penilai/target.
    4. Sistem menampilkan daftar penilai (10/25/50/100 per halaman) dengan progres tugas masing-masing; tiap baris dapat dibuka untuk melihat target yang sudah dan belum dinilai.
    5. Admin dapat mencetak halaman atau membuka "Lihat hasil periode ini" (ke Laporan Penilaian dengan filter yang sama). Laporan Penilaian punya tautan balik "Pantau progres".
  - **Tidak ada Kirim Pengingat** (dihapus 2026-12-23, lihat D22). Use case ini hanya memantau; tidak ada «include»/«extend».
  - Admin OPD hanya melihat periode unitnya (`OpdScope`); bidang di luar unit ditolak (403).
  - **Pengujian:** belum ada kasus Black Box khusus Monitoring di `blackbox/HASIL.md`. Room SIKAP dapat menambahkannya (usulan W) bila diminta.
  - Selesai (room LaTeX, 2026-12-23): `Skripsi_LaTeX/bab/bab4.tex` narasi "monitoring penilaian" (tabel `tab:4-uc-monitoring`), activity diagram (`fig:4-act-monitoring`, Activity_13) dan sequence diagram (`fig:4-seq-monitoring`, Sequence_13, `MonitoringController`), subbagian implementasi "Monitoring penilaian", baris tabel pemetaan dan Tabel Spesifikasi Antarmuka. Use case ditambahkan ke diagram use case (Admin), tanpa include/extend. Bukti test diganti ke `test_monitoring_progress_without_reminders_and_frozen_history_match_saved_reports`. Ditulis tanpa nomor UC (D21 ditunda).
- [x] **D20. Visualisasi Penilaian menjadi use case sendiri** (diputuskan pengguna 2026-12-23). Alasan: rumusan masalah BAB 1 meminta "visualisasi hasil", dan halaman ini sudah diuji (BB-18 s.d. BB-20) tetapi belum ada di UML.
  - **Nama usulan:** "Lihat Visualisasi Hasil Penilaian". Nama menu di web tetap "Visualisasi Penilaian"; judul halaman "Analisis Perilaku Pegawai" (bila ingin disamakan, minta room SIKAP mengganti judul halaman).
  - **Aktor:** Admin OPD dan Pimpinan (Kadis, baca-saja untuk unitnya sendiri; `User::canViewReports`, middleware `EnsureReportViewer`). Staf tidak punya akses.
  - **Alur utama** (`AssessmentController::adminPage`, route `admin.visualizations`; data profil dari `VisualizationProfile::build`):
    1. Pengguna membuka Visualisasi Penilaian; periode terpilih otomatis.
    2. Pengguna menyaring periode, bidang yang dinilai, dan pegawai (atau "Seluruh Pegawai").
    3. Sistem menampilkan (didesain ulang 2026-12-23), di tab **OPD & Bidang**: keterangan "hasil sementara" bila periode masih berjalan; angka utama (Rata-rata Skor, Pegawai Dinilai, Laporan Valid, Pendapat Naik Jabatan); grafik **Rata-rata per Aspek** (batang horizontal) bersebelahan dengan donat **Komposisi Kategori Pegawai** (jumlah dan persen pegawai Rendah/Menengah/Tinggi menurut batas instrumen); dan **Rata-rata per Bidang** (tanpa pimpinan, dengan garis rata-rata seluruh bidang). Tab ini tidak membandingkan dengan periode sebelumnya. Spider chart, Insight Utama, Kategori Pegawai per Bidang, dan Tabel Rincian Skor dihapus dari tab ini.
    3a. **Tab Per Pegawai**: daftar pegawai dengan laporan valid (batang rata-rata, garis rata-rata periode, kategori), default urut rata-rata tertinggi, dengan pencarian nama/bidang dan pilihan urutan; seluruh baris dapat diklik. Memilih pegawai membuka tampilan satu pegawai: angka utama, grafik aspek dibandingkan rata-rata seluruh pegawai dan **periode sebelumnya dengan versi instrumen sama**, Tabel Rincian Skor per Aspek, dan tautan "Kembali ke daftar pegawai". Dropdown Pegawai di filter dihapus.
    4. Bila tidak ada laporan valid, sistem menampilkan kondisi kosong, bukan nilai nol.
  - Identitas penilai tidak ditampilkan. Pegawai di luar unit atau di luar kewenangan ditolak (403).
  - Kode tampilan: `resources/views/admin/visualizations.blade.php` (grafik HTML/CSS, `public/css/visualizations.css`), data `VisualizationProfile::build` dan `departments`, pembanding `AssessmentController::previousComparablePeriod`; pencarian/urutan daftar `resources/js/admin-dashboard.js` dan `resources/js/employee-list.js`; parameter tab `view=opd|pegawai`. Chart.js dan `radar-profile.js` tidak dipakai lagi.
  - Selesai (room LaTeX, 2026-12-23): `Skripsi_LaTeX/bab/bab4.tex` use case "Lihat Visualisasi Hasil Penilaian" (Admin dan Pimpinan) di diagram use case, narasi (`tab:4-uc-visualisasi`), activity diagram (`fig:4-act-visualisasi`, Activity_14) dan sequence diagram (`fig:4-seq-visualisasi`, Sequence_14), subbagian implementasi, baris tabel pemetaan, Tabel Spesifikasi Antarmuka, dan tabel keterlacakan. Hanya alur umum (buka → filter periode/bidang/pegawai → ringkasan hasil dan grafik → kondisi kosong); jenis grafik tidak dirinci dan kalimat radar/batang dihapus dari uraian laporan. Halaman disebut "Visualisasi Penilaian" sesuai menu (lihat usulan W17).
- [ ] **D21. Penomoran use case baru.** Setelah D19 dan D20, samakan penomoran di diagram use case, narasi, activity/sequence diagram, Tabel 4.16, tabel pemetaan use case, dan `blackbox/HASIL.md`.
  - **Bila D14 diterima** (Bidang jadi fitur pendukung UC-03), 12 use case:
    UC-01 Login · UC-02 Dashboard · UC-03 Kelola Data Pegawai dan Akun (fitur pendukung: Impor Data Pegawai, Kelola Data Bidang) · UC-04 Kelola Periode Penilaian · UC-05 Monitoring Penilaian · UC-06 Kelola Instrumen Penilaian · UC-07 Isi Penilaian Perilaku · UC-08 Riwayat Penilaian · UC-09 Lihat dan Ekspor Laporan · UC-10 Lihat Visualisasi Hasil Penilaian · UC-11 Log Aktivitas · UC-12 Logout.
  - **Bila D14 ditolak**, 13 use case: sama seperti di atas, dengan Kelola Bidang dan Jenjang Jabatan disisipkan sebagai UC-04 dan nomor sesudahnya bergeser satu.
  - **Catatan:** `blackbox/HASIL.md` masih memakai penomoran lama (misalnya BB-02 → UC-12 Logout, BB-13/14 → UC-10 laporan). Room SIKAP memperbarui kolom UC di file itu setelah penomoran final disepakati.
- [x] **D22. Fitur Kirim Pengingat dihapus dari sistem dan dari draf** (diputuskan pengguna 2026-12-23: tidak ada di rencana awal skripsi, dan menambah beban penulisan). Hapus atau sesuaikan di `.tex`:
  - `bab1.tex` Batasan Masalah: kalimat "Pengingat hanya disampaikan sebagai notifikasi di dalam aplikasi, tanpa email atau pesan instan." Hapus kalimatnya; kalimat sesudahnya (tidak terintegrasi dengan sistem lain) tetap.
  - `bab4.tex` tabel aktor: Admin "memantau progres dan mengirim pengingat" menjadi "memantau progres"; Pegawai: hapus "dan notifikasi pengingat" dari isi dashboard.
  - `bab4.tex` tabel pemetaan use case: "Fitur pendukung UC-05: Monitoring Progres dan Kirim Pengingat" menjadi use case sendiri "Monitoring Penilaian" (D19, D21).
  - `bab4.tex` uraian dashboard: hapus "notifikasi pengingat" dari isi dashboard Pegawai.
  - `bab4.tex` subbagian "Fitur pendukung UC-05: monitoring progres dan kirim pengingat": ganti judul dan isi sesuai D19; hapus kalimat "Admin dapat mengirim pengingat kepada penilai ...".
  - `bab4.tex` paragraf transaksi dan penguncian baris: hapus "dan pengiriman pengingat" dari daftar operasi.
  - PDM/class diagram: kolom `reminded_at` pada `assessment_tasks` tidak ada lagi (dihapus lewat migrasi `2026_12_23_000001_drop_reminded_at_from_assessment_tasks`); method `MonitoringController::remind` tidak ada.
  - Item lama yang menyebut pengingat (D3, D4 butir aktor, batasan butir 7 di bagian D10–D12) sudah tidak berlaku untuk bagian pengingatnya.
  - **Kode (sudah dikerjakan room SIKAP):** route `admin.monitoring.remind`, tombol Kirim Pengingat, kolom "Pengingat Terakhir" di Monitoring, dan pesan "Admin mengingatkan Anda ..." di dashboard pegawai dihapus. Test: `test_monitoring_progress_without_reminders_and_frozen_history_match_saved_reports`.
  - Selesai (room LaTeX, 2026-12-23): `bab1.tex` Batasan Masalah (kalimat pengingat dihapus); `Skripsi_LaTeX/bab/bab4.tex` tabel aktor, paragraf use case diagram, tabel pemetaan (baris jadi "Monitoring Penilaian"), uraian dashboard, subbagian monitoring, paragraf transaksi, dan uraian Log Aktivitas (kata "pengingat" dihapus). `reminded_at` dihapus dari class diagram (`Skripsi_UML.mdj`) dan PDM; `waktu_pengingat` dihapus dari CDM (`CDM_PDM_Penilaian_Perilaku.mdj`); gambar diekspor ulang. Audit: `Skripsi_LaTeX/audit/d13-d23-2026-12-23`.
- [x] **D23. Tata kelola akun: batas Admin OPD dan log perubahan akun yang rinci** (room SIKAP, 2026-12-23, hasil audit Super Admin).
  - **UC-03 Kelola Data Pegawai dan Akun:** Admin OPD hanya mengelola akun **Kadis, Kabid, dan Staf** di unitnya. Akun Admin OPD (termasuk akunnya sendiri dan admin lain di OPD yang sama) dan akun Super Admin hanya dikelola Super Admin. Pilihan peran "Admin OPD" dan "Super Admin" tidak muncul di formulir Admin OPD, dan server menolak (403) bila tetap dikirim (`User::canManageAccount`, `OpdScope::authorizeEmployee`, `EmployeeController::form/save`). Di daftar Data Pegawai, baris akun admin menampilkan "Dikelola Super Admin", bukan tombol Edit.
  - **UC Log Aktivitas:** perubahan akun sensitif dicatat sebagai kejadian terpisah dengan nilai sebelum → sesudah (kolom baru `activity_logs.diff`, JSON; migrasi `2026_12_23_000002_add_diff_to_activity_logs`):
    - `created`: "Menambah pegawai {nama} sebagai {peran}", beserta data awal;
    - `role_changed`: "Mengubah peran {nama}: Staff → Kabid";
    - `activated` / `deactivated`: "Mengaktifkan/Menonaktifkan akun {nama}" (Status: Aktif → Nonaktif);
    - `password_reset`: "Mengatur ulang kata sandi {nama}" (kata sandi tidak pernah disimpan di log);
    - `updated`: perubahan lain (nama, email, NIP, bidang).
    Halaman Log Aktivitas menampilkan ringkasan di bawah deskripsi, misalnya "Peran: Staff → Kabid".
  - PDM/class diagram: tambah kolom `diff` (JSON, nullable) pada `activity_logs`.
  - Di luar lingkup skripsi (D15): Super Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya (`EmployeeWriter::save`).
  - Test: `tests/Feature/AccountGovernanceTest.php`.
  - Selesai (room LaTeX, 2026-12-23): `Skripsi_LaTeX/bab/bab4.tex` tabel aktor, narasi kelola data pegawai (hanya akun Kadis/Kabid/Staf; akun Admin "di luar wewenang Admin OPD", tanpa menyebut Super Admin), uraian sequence kelola data pegawai, subbagian implementasi (`User::canManageAccount`, 403, `AccountGovernanceTest`), narasi dan uraian Log Aktivitas (nilai sebelum → sesudah, kolom `diff`). Kolom `diff: json` ditambahkan ke class ActivityLog dan PDM `activity_logs` (JSON, null); CDM LogAktivitas mendapat atribut `rincian_perubahan`.
- [ ] **D24. Tampilan "laporan rendah" dihapus dari Dashboard, Visualisasi, dan Laporan Penilaian** (diputuskan pengguna 2026-12-23: belum ada landasan teori untuk batas laporan rendah).
  - Dihapus: kartu "Laporan di Bawah Batas" dan "Pegawai dengan Laporan Rendah" (partial `resources/views/admin/partials/statistics.blade.php`, dipakai di dashboard Admin OPD, dashboard Pimpinan, dan Visualisasi Penilaian). Kartu yang tersisa: Total Laporan dan Pegawai dengan Nilai Valid.
  - Visualisasi Penilaian: isian "Batas laporan rendah" dan label "x/y laporan rendah" di Peringkat Rata-rata Pegawai dihapus. Peringkat tetap diurutkan dari rata-rata terendah, dengan garis rata-rata periode (`resources/js/admin-dashboard.js`).
  - Bila BAB 4 (narasi UC-02 Dashboard, Visualisasi, Tabel 4.16, kasus Black Box BB-18 s.d. BB-20) atau BAB 2 menyebut "laporan rendah" / "laporan di bawah batas" di dashboard atau visualisasi, hapus.
  - Laporan Penilaian: baris "Laporan di bawah batas X: n / m" per pegawai dan kalimat "Batas laporan rendah" di catatan dasar perhitungan dihapus (`resources/views/admin/summary.blade.php`). Parameter filter `threshold` tidak ada lagi (`AssessmentController::adminData`, `report-filters.blade.php`).
  - Visualisasi Penilaian: **Tabel Distribusi Jawaban per Pertanyaan dihapus** (diputuskan pengguna 2026-12-23). Bila BAB 4 atau kasus Black Box menyebut tabel ini, hapus.
  - **Tetap ada:** kategori Rendah/Menengah/Tinggi dari batas versi instrumen (`low_boundary`, `high_boundary`), karena mengikuti instrumen, bukan batas yang diatur pengguna.
- [ ] **D25. Status UAT tidak konsisten di BAB 1** (dicatat room SIKAP, 2027-01-02).
  - **Pertentangan:** Batasan Masalah `bab1.tex` baris 57 menulis "Pengujian penerimaan oleh pengguna instansi (UAT) belum dilakukan dalam penelitian ini." Tujuan penelitian nomor 3 di baris 73 menulis "... menilai kesesuaian fungsi dan penerimaan pengguna melalui Black Box Testing dan UAT." Keduanya tidak bisa benar sekaligus.
  - **Kalimat lain yang menganggap UAT dilakukan:**
    - `bab1.tex`: baris 16 ("Setelah pengujian fungsional, sistem dievaluasi melalui UAT"), baris 20 ("penerimaan pengguna dievaluasi melalui UAT"), baris 106 ("dievaluasi melalui pengujian fungsi dan penerimaan pengguna").
    - `bab2.tex`: baris 435 (tahap review melakukan UAT), 453, 455–533 (subbab UAT dengan skala Likert, rumus persentase, kriteria interpretasi, pelaksanaan), 639 dan 650 (posisi penelitian: UAT pada tahap review).
    - `bab3.tex`: baris 89, 123, 129, 211.
    - `bab4.tex`: baris 116, subbab UAT mulai baris 1828, baris 1840, 1859, 1875.
  - **Fakta dari room SIKAP:** per 2027-01-02 belum ada data UAT di repo (tidak ada kuesioner, responden, atau hasil). Butir 10 bagian "Penamaan halaman dan lingkup" dan D9 juga mencatat UAT belum dilakukan.
  - **Keputusan pengguna (2027-01-02): Opsi A, UAT akan dilakukan sebelum sidang.** Room LaTeX mengerjakan Opsi A. Opsi B dicatat hanya sebagai arsip.
    - **Opsi A, UAT akan dilakukan sebelum sidang (dipilih):** hapus kalimat kedua di baris 57 (atau ganti dengan pelaksana dan waktu UAT, misalnya "UAT dilakukan oleh pengguna di DISKOMINFOSTANDI"). Baris 73 dan bagian lain tetap. Subbab UAT di BAB 4 diisi setelah data ada.
    - **Opsi B, UAT tidak dilakukan (tidak dipilih):** baris 57 tetap. Baris 73 menjadi "... dan menilai kesesuaian fungsi melalui Black Box Testing." Baris 16, 20, 106 dan bagian BAB 2–4 di atas ditulis ulang: UAT disebut sebagai tahap lanjutan atau saran, bukan bagian penelitian. Subbab UAT di BAB 4 dihapus atau dipindah ke Saran di BAB 5.
  - **Metode pengujian fungsional tetap Black Box saja** (diputuskan pengguna 2027-01-02). Jangan menambah White Box Testing di BAB 2–4.

---

## 3. Referensi

### Status per use case

Diperbarui 2026-12-16 setelah W1–W11.

| UC | Use case | Status | Catatan | Butir revisi |
|---|---|---|---|---|
| 01 | Login | ✅ | Ada pembatasan percobaan login dan penolakan akun nonaktif | — |
| 02 | Dashboard | ✅ | Pimpinan mendapat Ringkasan Evaluasi; Pegawai mendapat notifikasi pengingat | W2 |
| 03 | Kelola pengguna | 🟡 | Menyatu dengan data pegawai (digabung di draf); Admin OPD sudah berwenang | W1 ✅, D2 |
| 04 | Kelola data pegawai | 🟡 | Admin OPD sudah berwenang; impor Excel belum ditulis di draf | W1 ✅, D2, D3 |
| 05 | Kelola relasi jenjang | 🟡 | Otomatis, bukan input manual | D1 |
| 06 | Kelola periode | ✅ | Admin OPD sudah berwenang; monitoring & pengingat belum ditulis di draf | W1 ✅, D3 |
| 07 | Kelola instrumen | ✅ | Admin OPD mengelola instrumen unitnya; instrumen umum hanya dilihat | W1 ✅ |
| 08 | Isi penilaian | ✅ | Validasi jenjang/periode, tolak kiriman ganda, kiriman terkunci | — |
| 09 | Riwayat penilaian | ✅ | Riwayat kiriman milik penilai sendiri | W3 ✅ |
| 10 | Lihat & ekspor laporan | ✅ | Admin dan Pimpinan (tanpa identitas penilai); CSV, Excel, cetak | W2 ✅, W5 ✅ |
| 11 | Log aktivitas | ✅ | Append-only, dibatasi per unit | W4 ✅ |
| 12 | Logout | ✅ | — | — |

Legenda: ✅ cocok · 🟡 berbeda · 🔴 belum ada / akses salah.

**Di luar lingkup skripsi (tidak perlu ditulis):** role Super Admin BKPSDM, kelola unit kerja/OPD, filter lintas OPD, kode instansi, dan perintah `CreateBkpsdm`.

### Perbedaan PDM draft vs skema aktual

| Draft | Website |
|---|---|
| `users` dan `pegawai` terpisah | Satu tabel `users` (NIP, role, bidang, status aktif) |
| `pegawai.unit_kerja` berupa teks | Tabel `departments` (bidang) |
| `relasi_jenjang` | Tidak ada; diganti `assessment_tasks` yang dibuat otomatis per periode |
| `instrumen.versi` berupa kolom | Tabel `instruments` + `instrument_versions` (skala, label skor, batas kategori, pengali konversi) |
| `aspek.skor_min` / `skor_max` | Skala disimpan di tingkat versi instrumen |
| `penilaian.status`, `dikirim_at` | Tidak ada kolom status; baris yang ada berarti terkirim, waktunya dari `created_at` |
| — | `assessment_period_user` (peserta periode) |
| `log_aktivitas` | `activity_logs` (W4); kolomnya lihat [D5-model-data.md](draf-skripsi/D5-model-data.md) |
| — | `work_units`: tulis dengan catatan "berisi satu instansi", atau hilangkan dari diagram |
