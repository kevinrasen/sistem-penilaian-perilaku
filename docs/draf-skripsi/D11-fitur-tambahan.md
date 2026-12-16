# D11. Fakta fitur tambahan yang belum ditulis (untuk 4.5)

Dokumen ini berisi **fakta kode** lima fitur yang sudah ada di SIKAP tetapi belum dibahas di draf. Room LaTeX memakainya untuk memutuskan apa yang masuk 4.5 dan menulisnya.
Dicek dari kode pada 2026-12-17 (commit `a1efb98`).

Konvensi sama dengan D8: **Test** adalah nama method di `tests/Feature`, dan semuanya lulus (123 test PHP setelah W15).

---

## Rekomendasi penempatan

| No | Fitur | Layak masuk? | Tempat yang disarankan |
|---|---|---|---|
| 1 | Snapshot nama dan bidang saat penilaian | **Ya, wajib** | 4.5.2, aturan lintas UC (melengkapi "snapshot" di D8) dan alasan kolom snapshot di PDM (D5) |
| 2 | Interpretasi hasil (kategori Rendah/Sedang/Tinggi) | **Ya**, dengan catatan "aturan sementara" | 4.5.2, UC Lihat dan Ekspor Laporan |
| 3 | Profil dan foto pegawai | Cukup singkat | 4.5.2, satu paragraf atau tabel fitur pendukung (bukan UC baru) |
| 4 | Pembatasan percobaan login | **Ya** | 4.5.2, UC Login, bagian keamanan |
| 5 | Perlindungan CSV/Excel injection | **Ya** | 4.5.2, UC Lihat dan Ekspor Laporan dan UC Impor, bagian keamanan |

Alasan: fitur 1, 4, dan 5 menjawab pertanyaan yang biasa diajukan penguji, yaitu "bagaimana kalau nama pegawai berubah?", "bagaimana kalau ada yang menebak password?", dan "apakah file ekspor aman dibuka?". Fitur 2 sudah tampil di screenshot laporan, jadi lebih aman dijelaskan daripada dibiarkan. Fitur 3 tidak terkait langsung dengan tujuan penelitian, jadi cukup disebut singkat.

Bila ruang terbatas, fitur 4 dan 5 bisa digabung dalam satu subbagian "Keamanan aplikasi" bersama aturan yang sudah ada di D8 (CSRF, pembatasan unit, kerahasiaan penilai).

---

## 1. Snapshot nama dan bidang saat penilaian

**Masalah yang diselesaikan:** pegawai bisa berganti nama, pindah bidang, atau pindah OPD setelah dinilai. Tanpa snapshot, laporan periode lama akan ikut berubah dan tidak lagi mencerminkan keadaan saat penilaian.

**Cara kerja:**
- Saat periode dibuka, `PeriodWorkflow::transition` membuat `assessment_tasks` dan menyimpan salinan: `evaluator_name`, `evaluatee_name`, `evaluator_department`, `evaluatee_department`, `evaluatee_department_id`, `evaluator_level`, `evaluatee_level`.
- Saat penilaian dikirim, `AssessmentController@store` menyalin data dari tugas tersebut ke `assessments`: `evaluator_name`, `evaluatee_name`, `department_name`, `department_id_snapshot`.
- Laporan memakai salinan ini, bukan data pegawai saat ini:
  - Rekap menampilkan nama dari snapshot (`AssessmentCalculator::summarize`: `$employee->name = $reports->first()->evaluatee_name ?? $employee->name`).
  - Filter bidang di laporan memakai `department_id_snapshot`.
  - Riwayat penilai menampilkan `evaluatee_name` dari tugas atau laporan.
  - Filter jenjang di Monitoring memakai jenjang snapshot pada tugas.
- Instrumen juga "dibekukan": setiap laporan menyimpan `instrument_version_id`, dan versi yang sudah terbit tidak bisa diubah (BB-08: halaman ubah versi terbit dijawab HTTP 403). Perubahan butir dibuat sebagai versi baru.

**Test:**
- `test_historical_data_remains_owned_by_original_opd_after_employee_moves`: setelah pegawai dinilai, lalu nama, OPD, bidang, dan NIP-nya diubah, laporan periode itu tetap menampilkan nama lama dan tidak menampilkan nama atau NIP baru. Admin OPD baru tidak bisa melihat laporan OPD lama.
- `test_monitoring_groups_evaluators_paginates_groups_and_filters_snapshot_level`.
- `test_legacy_migration_preserves_reports_details_and_user_data`: migrasi mengisi snapshot untuk laporan lama.

**Kalimat yang bisa dipakai:** "Data identitas yang tampil pada laporan merupakan salinan saat penilaian, sehingga perubahan data pegawai setelahnya tidak mengubah hasil periode yang sudah berjalan."

---

## 2. Interpretasi hasil (kategori Rendah/Sedang/Tinggi)

**Lokasi:** `app/Services/AssessmentInsights.php`, ditampilkan oleh `admin/partials/insights.blade.php` (ringkasan seluruh pegawai) dan `admin/partials/employee-insight.blade.php` (per pegawai). Kategori yang sama dipakai pita warna di visualisasi (`VisualizationProfile`).

**Aturan:**
- Dasar kategori adalah rata-rata skor laporan valid, dihitung **sebelum pembulatan**, pada skala asli instrumen.
- Rendah: skor < batas bawah. Sedang: batas bawah ≤ skor < batas atas. Tinggi: skor ≥ batas atas.
- Batas disimpan per versi instrumen (`low_boundary`, `high_boundary`). Untuk instrumen baru, nilainya otomatis 60% dan 80% dari skala maksimum (`InstrumentController`, baris 82–83). Pada skala 1–10, artinya batas 6 dan 8. Admin tidak mengisinya sendiri.
- Bila belum ada laporan valid, kategorinya "belum tersedia", bukan "rendah". Teks di layar: "Nilai kosong tidak dianggap rendah."
- Setiap pegawai mendapat saran tindak lanjut sesuai kategori. Contoh untuk kategori rendah: "Prioritaskan dialog umpan balik dan rencana pengembangan pada aspek dengan skor terendah." Sistem juga menyebut aspek terendah dan tertinggi.
- Hasil ditandai **sementara** (`provisional`) bila periode belum ditutup atau jumlah penilai belum lengkap.
- Halaman memasang lencana "Aturan sementara" dan bagian "Dasar interpretasi dan batas kategori", yang menyatakan bahwa ambang ini bukan standar yang telah disahkan dan masih perlu divalidasi oleh instansi yang berwenang.

**Test:**
- `test_dashboard_sections_insights_and_recommendation_order`.
- `test_empty_scores_are_not_zero_and_do_not_generate_insights`.

**Wajib ditulis jujur:** kategori dan saran ini adalah bantuan membaca hasil, **bukan keputusan**. Ambang 60%/80% adalah aturan sementara buatan penulis, bukan ketentuan BKPSDM. Sama halnya dengan kolom "Pendapat penilai" (BB-22), yang tidak disajikan sebagai keputusan akhir.

---

## 3. Profil dan foto pegawai

**Route:** `profile.edit`, `profile.update`, `profile.account` (dibatasi 6 kali per menit), `profile.show`, `profile.photo`. Controller: `ProfileController`. Penyimpanan foto memakai `app/Services/IdentityPhoto.php`.

**Yang bisa diubah sendiri oleh pegawai:**
- Nama panggilan (maks. 60 karakter) dan nomor telepon (8–25 karakter, hanya angka dan tanda telepon).
- Foto: JPG, PNG, atau WebP, maks. 2 MB dan 4096 × 4096 piksel. Foto juga bisa dihapus.
- Email dan password, dengan syarat memasukkan password saat ini. Password baru minimal 8 karakter dan harus dikonfirmasi. Setelah berhasil, sesi dibuat ulang dan kejadian dicatat di log aktivitas ("Memperbarui email/kata sandi akun sendiri").
- Nama resmi, NIP, peran, dan bidang **tidak** bisa diubah sendiri. Data ini dikelola Admin di Manajemen Pegawai.

**Kerahasiaan foto:** foto disimpan di penyimpanan privat (`storage/app`, bukan folder publik) dan hanya dikirim lewat route `profile.photo` setelah izin diperiksa (`User::canViewProfile`). Yang boleh melihat profil dan foto: pemiliknya, pengguna yang boleh menilainya, serta Admin dan Pimpinan di unit yang sama. Foto lama dihapus saat diganti. Bila penyimpanan gagal, foto baru ikut dibatalkan.

**Test:**
- `test_profile_edits_only_owned_personal_fields_and_ignores_removed_bio`.
- `test_profile_and_photo_visibility_respects_assessment_permissions`.
- `test_photo_replacement_and_removal_delete_only_the_old_photo`.
- `test_invalid_profile_data_and_disguised_or_large_uploads_are_rejected`: berkas palsu yang menyamar sebagai gambar dan berkas yang terlalu besar ditolak.
- `test_guests_cannot_read_or_update_profiles_or_read_logo`.

---

## 4. Pembatasan percobaan login

**Lokasi:** `routes/web.php` baris 22: `Route::post('/login', ...)->middleware(['guest', 'throttle:10,1'])`. Logika login ada di `AuthController@login`.

**Aturan:**
- Maksimal 10 percobaan login per menit dari alamat IP yang sama. Percobaan ke-11 dalam menit itu dijawab HTTP 429 (terlalu banyak permintaan) tanpa memeriksa password.
- Setiap login gagal dicatat di log aktivitas sebagai "Percobaan masuk gagal". Email yang dicoba **tidak** disimpan; bila emailnya milik akun yang ada, log ditautkan ke akun dan unitnya.
- Pesan kesalahan sengaja sama untuk email yang tidak terdaftar dan password yang salah ("Email atau Password salah."), sehingga penyerang tidak bisa menebak email mana yang terdaftar.
- Akun nonaktif tidak bisa login, dan sesi yang sedang berjalan langsung diputus oleh middleware `EnsureActiveUser` (BB-04).
- Perubahan email/password di profil dibatasi 6 kali per menit.

**Bukti:**
- Black Box D10: pembatasan ini teramati ketika skrip pengujian login berulang dengan cepat dan mendapat HTTP 429. Lihat catatan di `docs/draf-skripsi/blackbox/README.md`.
- BB-01: password salah ditolak dengan pesan di atas.
- Test formulir login: `test_login_validation_errors_are_associated_with_the_inputs` (pesan kesalahan terhubung ke kolom isian).
- Test batas: `test_login_is_limited_to_ten_attempts_per_minute_with_an_indonesian_notice` (ditambahkan di W15): percobaan ke-11 dalam satu menit dijawab HTTP 429 dengan halaman berbahasa Indonesia "Terlalu banyak percobaan".

---

## 5. Perlindungan CSV/Excel injection

**Masalah yang diselesaikan:** teks yang diawali `=`, `+`, `-`, atau `@` bisa dijalankan sebagai formula ketika berkas CSV atau Excel dibuka di aplikasi spreadsheet. Nama pegawai atau nama bidang yang sengaja diisi teks seperti itu bisa menjadi celah.

**Cara kerja:**
- **Ekspor CSV** (`AssessmentController@export`, baris 288): setiap teks yang diawali `=`, `+`, `-`, atau `@` (boleh didahului spasi) diberi awalan tanda kutip `'`, sehingga dibaca sebagai teks biasa. Pola: `/^[\s]*[=+@-]/`.
- **Ekspor Excel:** setiap teks diberi awalan `\0`, sehingga pustaka SimpleXLSXGen menyimpannya sebagai teks mentah, tidak pernah sebagai formula.
- CSV dan Excel dibuat dari baris data yang sama, jadi isinya identik (BB-21).
- **Impor Excel** (`app/Support/read_employee_xlsx.php`): berkas yang memuat formula di sel mana pun ditolak seluruhnya ("Gunakan satu sheet tanpa formula, maksimal 500 baris data."). Batasan lain: hanya `.xlsx`, satu sheet, maks. 500 baris, maks. 2 MB. Berkas dibaca di proses terpisah dengan batas memori 64 MB dan waktu 15 detik.

**Test:**
- `test_exports_respect_filters_and_spreadsheet_formula_text_is_escaped`.
- `test_excel_export_matches_csv_content_and_never_stores_formulas`.
- `test_excel_disallows_elevated_roles_other_opds_numeric_nip_and_formulas` (impor).

---

## Temuan saat menyusun D11

- Pembatasan login belum punya test otomatis, dan halaman HTTP 429 masih memakai halaman bawaan Laravel yang berbahasa Inggris ("Too Many Requests"). Sudah diperbaiki sebagai **W15** di checklist (halaman 429 berbahasa Indonesia dan test baru).
