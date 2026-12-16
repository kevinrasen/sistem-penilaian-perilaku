# D8. Fakta implementasi per use case (untuk 4.5.2)

Dokumen ini berisi **fakta kode** untuk mencocokkan setiap use case dengan implementasinya. Room LaTeX memakainya untuk menulis 4.5.2, yaitu implementasi fungsi dan aturan bisnis.
Dicek dari kode pada 2026-12-16 (commit `a983609`).

Konvensi:
- **Route** memakai nama route Laravel; URL lengkap bisa dilihat dengan `php artisan route:list`.
- **Gambar** merujuk ke `docs/draf-skripsi/screenshots/` (D6).
- **Test** adalah nama method di `tests/Feature` atau `tests/Unit`. Semuanya lulus: 121 test PHP dan 19 test JS.

Penomoran UC mengikuti draf lama. Setelah D2 (UC-03 dan UC-04 digabung) dan D3 (dua UC baru), room LaTeX menyesuaikan nomornya.

---

## Ringkasan pemetaan

| UC | Nama (setelah D1–D3) | Aktor | Controller utama | Gambar |
|---|---|---|---|---|
| 01 | Login | Semua | `AuthController@showLogin`, `@login` | 01, 02 |
| 02 | Dashboard | Semua | `AssessmentController@dashboard` | 10, 30, 40 |
| 03+04 | Kelola Data Pegawai dan Akun | Admin | `EmployeeController`, `EmployeeWriter` | 11, 12 |
| baru | Impor Data Pegawai | Admin | `EmployeeImportController` | 13, 14 |
| 05 | Kelola Bidang dan Jenjang Jabatan | Admin | `WorkUnitController@index`, `@department`; `PeriodWorkflow` | 15 |
| 06 | Kelola Periode Penilaian | Admin | `PeriodController`, `PeriodWorkflow::transition` | 18, 19 |
| baru | Monitoring Progres & Kirim Pengingat | Admin | `MonitoringController` | 20 |
| 07 | Kelola Instrumen Penilaian | Admin | `InstrumentController` | 16, 17 |
| 08 | Isi Penilaian Perilaku | Pegawai, Pimpinan | `AssessmentController@index`, `@create`, `@store` | 41, 42 |
| 09 | Riwayat Penilaian | Pegawai, Pimpinan | `AssessmentController@history` | 43 |
| 10 | Lihat dan Ekspor Laporan | Admin, Pimpinan | `AssessmentController@adminPage`, `@export`; `AssessmentCalculator`, `VisualizationProfile` | 21, 22, 23, 31, 50 |
| 11 | Log Aktivitas | Admin | `ActivityLogController@index`; `ActivityLog::record` | 24 |
| 12 | Logout | Semua | `AuthController@logout` | (tombol di sidebar) |
| (D11) | Profil dan akun sendiri | Semua | `ProfileController` | 44 |

Akses dikendalikan middleware:
- `auth` dan `EnsureActiveUser`: semua halaman setelah login.
- `EnsureAdmin`: halaman pengelolaan.
- `EnsureReportViewer`: visualisasi, rekap, dan ekspor (Admin dan Pimpinan).

Setiap data juga dibatasi ke unit Admin oleh `OpdScope`.

---

## UC-01 Login

- **Route:** `login` (GET, form) dan `POST /login`.
- **Aturan bisnis:**
  - Email dan kata sandi wajib diisi. Login hanya berhasil untuk akun **aktif** (`Auth::attempt` dengan syarat `is_active = true`).
  - Pesan gagal dibuat umum, "Email atau Password salah.", agar tidak membocorkan apakah email terdaftar.
  - Percobaan dibatasi **10 kali per menit** (`throttle:10,1`).
  - Sesi dibuat ulang setelah login berhasil (`session()->regenerate()`), untuk mencegah session fixation.
  - Akun yang dinonaktifkan saat masih login akan dikeluarkan pada permintaan berikutnya (`EnsureActiveUser`).
  - Login berhasil dan gagal dicatat di log. Untuk percobaan gagal, email yang diketik tidak disimpan.
- **Test:** `test_login_validation_errors_are_associated_with_the_inputs`, `test_login_uses_sikap_brand_and_real_authentication_form`, `test_employee_creation_validation_and_inactive_session_enforcement`.

## UC-02 Dashboard

- **Route:** `dashboard` → `AssessmentController@dashboard`. Isinya berbeda per peran:
  - **Admin** (`dashboard/admin`): ringkasan periode, progres, dan insight hasil.
  - **Pegawai** (`dashboard/user`): status periode, jumlah target / sudah / belum dinilai, notifikasi pengingat, dan tombol menuju daftar target.
  - **Pimpinan**: tampilan Pegawai ditambah bagian **Ringkasan Evaluasi** unitnya.
- **Aturan bisnis:** target yang dihitung di dashboard memakai aturan yang sama dengan halaman penilaian (`canEvaluate` dan tugas periode), sehingga angkanya selalu konsisten.
- **Test:** `test_dashboard_uses_the_same_target_rules`, `test_dashboard_sections_insights_and_recommendation_order`, `test_leader_reads_reports_of_own_unit_without_evaluator_identity`.

## UC-03+04 Kelola Data Pegawai dan Akun

Lihat fakta lengkap di item D2 pada `REVISI-SKRIPSI-SYNC.md`. Ringkasnya:

- **Route:** `admin.employees.index`, `.create`, `.store`, `.edit`, `.update`. Tidak ada route hapus.
- **Aturan bisnis:**
  - Satu formulir menyimpan identitas, akun, dan struktur (`EmployeeWriter::save`).
  - Email dan NIP unik.
  - Kabid dan Staf wajib memiliki bidang aktif.
  - Struktur pegawai yang menjadi peserta periode dibuka terkunci.
  - Admin tidak dapat menonaktifkan diri sendiri.
  - Penggantian password mengakhiri sesi lain milik pegawai itu.
- **Test:** `test_local_admin_manages_only_own_unit`, `test_creation_with_photo_and_local_admin_is_limited_to_own_unit`, `test_employee_redesign_preserves_filters_and_pagination`, `test_nip_is_unique_read_only_to_owner_hidden_from_peer_and_bio_removed`.

## UC baru: Impor Data Pegawai

Lihat item D3. Ringkasnya:

- **Alur:** unggah .xlsx → pratinjau dengan kesalahan per baris → konfirmasi.
- **Aturan bisnis:**
  - Seluruh baris divalidasi ulang dalam satu transaksi. Bila ada satu yang gagal, tidak ada yang tersimpan.
  - Akun baru selalu nonaktif sampai Admin menetapkan password awal.
- **Test:** `test_excel_import_previews_then_confirms_atomic_inactive_accounts_and_preserves_nip`, `test_excel_rejects_duplicate_rows_and_revalidates_before_commit_without_partial_writes`, `test_excel_disallows_elevated_roles_other_opds_numeric_nip_and_formulas`, `test_import_update_preserves_password_and_batch_limits_never_truncate_silently`.

## UC-05 Kelola Bidang dan Jenjang Jabatan

Lihat `D1-UC05-bidang-dan-jenjang.md`. Ringkasnya:

- **Route:** `admin.units.index` dan `admin.units.department` (simpan bidang).
- **Aturan bisnis:**
  - Kode bidang unik dalam instansi.
  - Bidang yang masih memiliki peserta di periode dibuka tidak dapat dinonaktifkan.
  - Pasangan penilai–target **dihitung otomatis** oleh `User::canEvaluate` saat periode dibuka.
- **Test:** `test_units_subunits_and_period_assignments_enforce_hierarchy_and_active_status`, `test_unit_directory_selects_one_opd_and_keeps_other_subunits_out_of_detail`.

## UC-06 Kelola Periode Penilaian

- **Route:** `admin.periods.index`, `.create`, `.store`, `.edit`, `.update`, dan `.transition` (ubah status).
- **Status:** `draft` → `open` → `closed` → (`open` kembali atau `archived`). Arsip bersifat final.
- **Aturan bisnis** (`PeriodController`, `PeriodWorkflow::transition`):
  - **Saat membuat periode draf:**
    - Nama, versi instrumen, tanggal mulai dan selesai, serta peserta wajib diisi.
    - Peserta harus aktif dan berasal dari instansi yang sama.
    - Versi instrumen harus berstatus terbit dan berlaku untuk instansi.
  - **Saat membuka periode:**
    - Instansi tidak boleh memiliki periode lain yang sedang dibuka.
    - Tanggal selesai belum lewat.
    - Instrumen memiliki butir.
    - Sistem membentuk **tugas penilaian** dari peserta. Bila tidak ada pasangan yang sah, pembukaan ditolak.
  - **Saat membuka kembali periode yang ditutup:** ditolak bila jabatan atau bidang peserta sudah berubah ("Buat periode baru untuk mempertahankan riwayat tugas").
  - **Saat mengubah jadwal periode yang sedang berjalan:**
    - Jadwal harus tetap mencakup tanggal semua laporan yang sudah masuk (WIB).
    - Tanggal selesai tidak boleh sebelum hari ini.
    - Tugas dan laporan yang ada tidak dibangun ulang.
  - Hanya periode draf yang dapat diubah isinya. Periode arsip tidak dapat diubah sama sekali.
- **Test:** `test_draft_participants_dates_and_lifecycle_are_validated`, `test_dates_and_assigned_participants_control_access`, `test_open_period_schedule_can_change_without_rebuilding_tasks_or_reports`, `test_closed_period_can_be_rescheduled_but_archive_remains_immutable`, `test_schedule_preserves_report_dates_in_wib`, `test_period_cards_show_real_progress_filter_and_unknown_draft_progress`.

## UC baru: Monitoring Progres & Kirim Pengingat

Lihat item D3. Ringkasnya:

- Progres dihitung per tugas.
- Pengingat berupa notifikasi di dashboard penilai (bukan email) dan hanya dapat dikirim selama periode menerima penilaian.
- **Test:** `test_monitoring_reminders_and_frozen_history_match_saved_reports`, `test_monitoring_groups_evaluators_paginates_groups_and_filters_snapshot_level`, `test_monitoring_redesign_retains_scope_progress_and_filtered_group_details`.

## UC-07 Kelola Instrumen Penilaian

- **Route:** `admin.instruments.index`, `.create`, `.store`, `.edit`, `.update`, `.publish`, `.clone`, `.retire`, dan `.status`.
- **Konsep versi:** setiap instrumen memiliki versi bernomor (`instrument_versions`).
  - Versi **draf** dapat diubah.
  - Versi **terbit** dikunci, agar laporan lama tetap dapat dibaca dengan instrumen yang sama.
  - Untuk mengubah isi instrumen yang sudah terbit, Admin **menyalin** versinya menjadi draf baru.
  - Versi terbit dapat **dipensiunkan**: tidak bisa dipakai periode baru, tetapi periode yang sedang berjalan tetap memakainya.
- **Aturan bisnis** (`InstrumentController`):
  - Kode hanya huruf besar, angka, `_`, dan `-`, dan harus unik.
  - Versi hanya dapat diubah bila masih draf dan belum dipakai periode mana pun.
  - Penerbitan mensyaratkan versi draf yang memiliki minimal satu butir.
  - Label skor harus berada dalam rentang skala.
  - Cakupan instansi instrumen yang sudah terbit tidak dapat diubah.
  - Admin hanya dapat mengelola instrumen unitnya. Instrumen umum hanya dapat dilihat (`User::canManageInstrument`).
- **Isi versi:** judul, petunjuk, skala minimum dan maksimum, batas kategori rendah/tinggi, label per nilai, pengali konversi (opsional), dan daftar butir berurutan.
- **Test:** `test_dynamic_version_scale_questions_raw_mean_and_immutable_published_versions`, `test_scale_boundaries_labels_and_opd_specific_instruments_are_validated`, `test_retiring_version_preserves_running_period_and_rejects_new_application`, `test_instrument_can_be_saved_without_category_fields_and_ignores_category_overrides`.

## UC-08 Isi Penilaian Perilaku

- **Route:** `assessment.index` (daftar target), `assessment.create` (formulir), `assessment.store` (kirim).
- **Aturan bisnis** (`AssessmentController@create`, `@store`):
  - Target harus ada di **tugas penilaian** penilai pada periode berjalan **dan** lolos `canEvaluate`. Target lain ditolak (403), baik saat membuka formulir maupun saat mengirim.
  - Periode harus menerima penilaian: status dibuka dan tanggal hari ini berada dalam rentang (WIB).
  - Semua butir wajib dinilai dalam rentang skala instrumen. Opini rekomendasi Ya/Tidak wajib dipilih. Pilihan skala tidak terisi otomatis, sehingga nilai 0 tidak bisa terkirim tanpa sengaja.
  - Penyimpanan laporan dan seluruh skornya dilakukan dalam **satu transaksi**. Bila satu detail gagal, tidak ada yang tersimpan.
  - **Satu kali per pasangan per periode:** dijaga oleh unique index (periode, penilai, target). Kiriman ulang ditolak dengan pesan "Anda sudah menilai pegawai ini." dan skor awal tidak berubah.
  - Nama dan bidang penilai serta target **disalin** ke laporan, agar riwayat tidak berubah bila pegawai pindah bidang.
  - Log mencatat bahwa penilaian dikirim, **tanpa** target dan skor.
- **Test:** `test_allowed_targets_accept_complete_assessments`, `test_forbidden_targets_are_blocked_on_get_and_post`, `test_invalid_payloads_save_nothing`, `test_detail_failure_rolls_back_the_entire_assessment`, `test_repeat_submission_preserves_the_original_scores`, `test_database_rejects_duplicate_evaluator_target_pairs`, `test_same_pair_can_submit_in_new_period_and_stale_forms_are_rejected`, `test_zero_scale_starts_unselected_and_preserves_an_explicit_zero_after_validation`.

## UC-09 Riwayat Penilaian

- **Route:** `assessment.history` (`/admin/history` lama dialihkan ke sini).
- **Aturan bisnis:**
  - Hanya menampilkan kiriman milik pengguna yang login.
  - Status per tugas: terkirim, belum (periode masih menerima penilaian), atau terlewat (periode sudah tidak menerima penilaian: ditutup atau tanggalnya lewat).
  - Menampilkan rata-rata dan rekomendasi yang diberikan, dengan filter periode.
  - Periode milik unit lain ditolak (403).
  - Admin tidak memiliki riwayat (403), karena tidak menilai.
  - Tidak ada aksi mengubah kiriman.
- **Test:** `test_history_lists_only_own_submissions_and_public_landing_has_no_data`.

## UC-10 Lihat dan Ekspor Laporan

- **Route:** `admin.visualizations`, `admin.summary`, `admin.summary.export` (format `csv`, `xlsx`, `print`).
- **Perhitungan** (`AssessmentCalculator::summarize`):
  - Hanya laporan **valid** yang dihitung, yaitu laporan yang semua butirnya terisi dalam rentang skala versi instrumen. Laporan lain dihitung sebagai "dikecualikan" dan ditampilkan jumlahnya.
  - Rata-rata pegawai = total skor ÷ (jumlah laporan valid × jumlah butir). Artinya setiap laporan berbobot sama.
  - Nilai konversi = rata-rata × pengali konversi versi. Pembulatan 2 desimal **dilakukan di akhir**.
  - Rekomendasi dihitung sebagai jumlah Ya dan Tidak dari laporan valid.
  - Kategori Rendah/Menengah/Tinggi memakai batas versi instrumen terhadap nilai mentah (belum dibulatkan), dengan batas bawah inklusif.
  - Data kosong tidak dianggap nol.
- **Visualisasi** (`VisualizationProfile`, W8–W10):
  - Radar hanya untuk satu pegawai, dibandingkan dengan rata-rata periode dan dilengkapi selisih.
  - Mode keseluruhan menampilkan batang 100% per butir dan peringkat rata-rata pegawai.
  - Di layar sempit, radar diganti batang horizontal.
- **Kerahasiaan:** rincian per penilai hanya untuk Admin. Pimpinan melihat pesan bahwa rincian disembunyikan.
- **Ekspor:**
  - Kolomnya: OPD, periode, instrumen, skala, pegawai, bidang, penilai valid, dikecualikan, rata-rata, nilai konversi, jumlah Ya/Tidak, dan rata-rata per butir.
  - CSV dan Excel berisi data yang sama.
  - Teks yang diawali `= + - @` diamankan agar tidak dijalankan sebagai rumus (CSV/formula injection). Di Excel, teks selalu disimpan sebagai teks.
  - Setiap ekspor dicatat di log.
- **Test:** `test_admin_summary_averages_all_evaluators_and_separates_employees`, `test_summary_excludes_incomplete_and_duplicate_aspect_reports`, `test_summary_rounds_only_after_calculating_the_final_score`, `test_categories_use_raw_values_and_inclusive_lower_boundaries`, `test_missing_data_is_not_low_and_incomplete_or_open_results_are_provisional`, `test_exports_respect_filters_and_spreadsheet_formula_text_is_escaped`, `test_excel_export_matches_csv_content_and_never_stores_formulas`, `test_visualization_uses_radar_only_for_one_employee_and_ranks_employees_otherwise`, `test_leader_reads_reports_of_own_unit_without_evaluator_identity`. Unit: `VisualizationProfileTest`, `AssessmentInsightsTest`.

## UC-11 Log Aktivitas

- **Route:** `admin.activity`.
- **Aturan bisnis:**
  - Log bersifat **append-only**: model `ActivityLog` menolak perubahan dan penghapusan. Tidak ada route ubah atau hapus.
  - Yang dicatat: login dan logout, perubahan pegawai, impor, bidang, instrumen, periode, pengingat, ekspor, dan pengiriman penilaian (tanpa isi).
  - Filter: kategori, rentang tanggal (WIB), dan pencarian nama atau aktivitas. Data dibatasi ke unit Admin.
- **Test:** `test_activity_log_records_key_actions_without_assessment_content_and_is_scoped`.

## UC-12 Logout

- **Route:** `logout` (POST, dengan token CSRF).
- **Aturan bisnis:** logout dicatat di log, sesi diakhiri (`invalidate`), token CSRF diperbarui, lalu pengguna diarahkan ke halaman awal.

---

## Aturan lintas UC (layak dijadikan subbab tersendiri di 4.5.2)

1. **Pembatasan data per unit:** `OpdScope` dipakai di semua controller Admin. Akses ke ID milik unit lain ditolak (403). Test: `test_local_admin_cannot_read_other_opd_pages_ids_exports_profiles_or_logo`.
2. **Snapshot riwayat:** nama, bidang, dan jenjang disalin ke tugas dan laporan. Data historis tetap benar walaupun pegawai pindah. Test: `test_historical_data_remains_owned_by_original_opd_after_employee_moves`.
3. **Zona waktu:** disimpan dalam UTC dan ditampilkan serta dibandingkan dalam WIB. Test: `test_individual_report_date_uses_wib_at_the_utc_day_boundary`.
4. **Kerahasiaan penilai:** identitas penilai hanya untuk Admin. Pegawai tidak dapat melihat hasil dirinya, dan log tidak memuat isi penilaian.
5. **Transaksi dan penguncian baris:** operasi penting (buka periode, simpan penilaian, impor, pengingat) memakai transaksi database dan `lockForUpdate`, untuk mencegah data ganda saat diakses bersamaan.
