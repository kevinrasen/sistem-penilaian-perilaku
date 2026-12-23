# D5. Fakta model data untuk Class Diagram, CDM, dan PDM (Gbr 4.28–4.30)

Dokumen ini berisi **fakta skema**, bukan teks bab. Room LaTeX memakainya untuk menggambar ulang ketiga diagram dan menulis uraiannya.
Sumber: skema hasil migrasi (diambil dari database demo pada 2026-12-16), `database/migrations/*`, dan `app/Models/*`.

## 1. Tabel yang masuk dan tidak masuk skripsi

**Masuk (13 tabel):** `roles`, `work_units`, `departments`, `users`, `instruments`, `instrument_versions`, `aspects`, `assessment_periods`, `assessment_period_user`, `assessment_tasks`, `assessments`, `assessment_details`, `activity_logs`.

> `work_units` tetap digambar karena banyak tabel memiliki foreign key ke sana. Beri catatan bahwa tabel ini berisi satu instansi (DISKOMINFOSTANDI). Kalau ingin diagram lebih sederhana, tabel ini boleh dihilangkan, tetapi kolom `work_unit_id` di tabel lain lalu harus dijelaskan.

**Tidak digambar:**

| Tabel / kolom | Alasan |
|---|---|
| `migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` | Tabel bawaan Laravel, bukan data domain. |
| `organization_settings` | Sisa versi lama; model ada tetapi tidak dipakai lagi (logo kini di `work_units.logo_path`). |
| `users.bio` | Kolom lama, sudah tidak dipakai di aplikasi. |
| `work_units.institution_code`, peran `super_admin` | Khusus sistem multi-OPD (BKPSDM), di luar lingkup skripsi. |
| `assessment_periods.is_legacy` | Penanda teknis untuk data sebelum fitur periode ada. Boleh digambar tanpa dijelaskan, atau dihilangkan. |

## 2. PDM: tabel, kolom, dan kunci (tipe MySQL)

Konvensi: PK = primary key, FK = foreign key, UQ = unique, NN = not null. Kolom `created_at`/`updated_at` (timestamp, nullable) ada di semua tabel kecuali `assessment_period_user` dan `activity_logs` (yang hanya memiliki `created_at`).

**roles**
- `id` bigint PK
- `code` varchar(255) UQ: `opd_admin`, `kadis`, `kabid`, `staff`
- `name` varchar(255) NN
- `level` int NN: 0 Admin, 1 Kepala Dinas, 2 Kepala Bidang, 3 Staf

**work_units**
- `id` bigint PK
- `code` varchar(255) UQ NN
- `name` varchar(255) NN
- `is_active` tinyint(1) NN
- `logo_path` varchar(255) null

**departments** (bidang/subunit)
- `id` bigint PK
- `work_unit_id` FK → work_units.id NN
- `code` varchar(40), dengan UQ(work_unit_id, code)
- `name` varchar(255) NN
- `is_active` tinyint(1) NN

**users** (pegawai sekaligus akun, lihat D2)
- `id` bigint PK
- `name` varchar(255) NN
- `nip` varchar(40) UQ null
- `email` varchar(255) UQ NN
- `email_verified_at` timestamp null
- `password` varchar(255) NN (hash)
- `remember_token` varchar(100) null
- `role_id` FK → roles.id null (on delete SET NULL)
- `work_unit_id` FK → work_units.id null
- `department_id` FK → departments.id null (on delete SET NULL); wajib untuk Kabid/Staf, kosong untuk Kadis/Admin
- `is_active` tinyint(1) NN
- `requires_password_setup` tinyint(1) NN: akun hasil impor yang belum diberi password awal
- `nickname` varchar(255) null, `phone` varchar(255) null, `photo_path` varchar(255) null: data profil

**instruments**
- `id` bigint PK
- `code` varchar(40) UQ NN
- `name` varchar(255) NN
- `description` text null
- `work_unit_id` FK → work_units.id null; null berarti instrumen umum
- `is_active` tinyint(1) NN

**instrument_versions**
- `id` bigint PK
- `instrument_id` FK → instruments.id NN, dengan UQ(instrument_id, number)
- `number` int unsigned NN
- `title` varchar(150) NN
- `instructions` text null
- `scale_min` int NN, `scale_max` int NN
- `low_boundary` decimal(10,2) NN, `high_boundary` decimal(10,2) NN: batas kategori Rendah/Menengah/Tinggi
- `score_labels` json null: label per nilai skala
- `conversion_multiplier` decimal(10,4) null: pengali konversi skor
- `status` varchar(16) NN: `draft`, `published`, `retired`

**aspects** (butir/aspek penilaian dalam satu versi instrumen)
- `id` bigint PK
- `instrument_version_id` FK → instrument_versions.id NN
- `name` varchar(255) NN
- `description` text null
- `position` int unsigned NN: urutan tampil

**assessment_periods**
- `id` bigint PK
- `work_unit_id` FK → work_units.id NN
- `instrument_version_id` FK → instrument_versions.id NN
- `name` varchar(255) NN
- `starts_on` date NN, `ends_on` date NN
- `status` varchar NN: `draft`, `open`, `closed`, `archived`
- `is_legacy` tinyint(1) NN

**assessment_period_user** (peserta periode; tabel pivot)
- PK gabungan (`assessment_period_id`, `user_id`)
- `assessment_period_id` FK → assessment_periods.id
- `user_id` FK → users.id

**assessment_tasks** (pasangan penilai–target; dibentuk otomatis saat periode dibuka, lihat D1)
- `id` bigint PK
- `assessment_period_id` FK → assessment_periods.id NN
- `evaluator_id` FK → users.id NN
- `evaluatee_id` FK → users.id NN
- UQ(assessment_period_id, evaluator_id, evaluatee_id)
- Salinan (snapshot) saat periode dibuka: `evaluator_name`, `evaluatee_name`, `evaluator_department`, `evaluatee_department` (varchar), `evaluator_department_id`, `evaluatee_department_id`, `evaluator_level`, `evaluatee_level` (int)
- ~~`reminded_at`~~: dihapus 2026-12-23 bersama fitur Kirim Pengingat (migrasi `2026_12_23_000001_drop_reminded_at_from_assessment_tasks`). Jangan dimasukkan ke PDM.

**assessments** (satu laporan penilaian)
- `id` bigint PK
- `assessment_period_id` FK → assessment_periods.id NN
- `evaluator_id` FK → users.id NN
- `evaluatee_id` FK → users.id NN
- UQ(assessment_period_id, evaluator_id, evaluatee_id): satu penilai hanya bisa menilai satu target satu kali per periode
- `recommendation_status` tinyint(1) NN: opini rekomendasi Ya/Tidak
- Salinan: `evaluator_name`, `evaluatee_name`, `department_name` (varchar), `department_id_snapshot` (bigint)
- Waktu kirim diambil dari `created_at`. **Tidak ada kolom status**: adanya baris berarti penilaian sudah terkirim.

**assessment_details** (skor per aspek)
- `id` bigint PK
- `assessment_id` FK → assessments.id NN (on delete CASCADE)
- `aspect_id` FK → aspects.id NN
- `score` int NN

**activity_logs** (append-only; tidak dapat diubah atau dihapus lewat aplikasi)
- `id` bigint PK
- `user_id` FK → users.id null (on delete SET NULL)
- `user_name` varchar(255) null: salinan nama pelaku
- `work_unit_id` FK → work_units.id null (on delete SET NULL)
- `category` varchar(30) NN: auth, employee, structure, instrument, period, assessment, report (`ActivityLog::CATEGORIES`)
- `action` varchar(60) NN
- `description` varchar(255) NN
- `subject_type` varchar(60) null, `subject_id` bigint null: objek yang dikenai aksi
- `ip_address` varchar(45) null
- `created_at` timestamp NN
- Index: (category, created_at)

## 3. CDM: entitas dan relasi (kardinalitas)

| Relasi | Kardinalitas | Keterangan |
|---|---|---|
| Role – User | 1 : N | Satu peran dimiliki banyak pegawai. |
| WorkUnit – Department | 1 : N | |
| Department – User | 1 : N | Kadis/Admin tidak memiliki bidang (0..1 di sisi User). |
| WorkUnit – User | 1 : N | |
| Instrument – InstrumentVersion | 1 : N | Setiap perubahan isi instrumen menjadi versi baru. |
| InstrumentVersion – Aspect | 1 : N | |
| InstrumentVersion – AssessmentPeriod | 1 : N | Satu periode memakai tepat satu versi. |
| WorkUnit – AssessmentPeriod | 1 : N | Hanya satu periode berstatus `open` sekaligus. |
| AssessmentPeriod – User (peserta) | M : N | Melalui `assessment_period_user`. |
| AssessmentPeriod – AssessmentTask | 1 : N | |
| User – AssessmentTask | 1 : N (dua kali) | Sebagai penilai (`evaluator_id`) dan sebagai target (`evaluatee_id`). |
| AssessmentPeriod – Assessment | 1 : N | |
| User – Assessment | 1 : N (dua kali) | Sebagai penilai dan sebagai target. |
| Assessment – AssessmentDetail | 1 : N | Satu detail per aspek. |
| Aspect – AssessmentDetail | 1 : N | |
| User – ActivityLog | 1 : N | Pelaku boleh kosong (misalnya percobaan login gagal). |

Catatan CDM: AssessmentTask dan Assessment berpasangan secara logika (pasangan periode, penilai, dan target yang sama), tetapi **tidak ada foreign key** di antara keduanya. Tugas dianggap selesai bila ada Assessment untuk pasangan yang sama (`PeriodWorkflow::progress`).

## 4. Class diagram: kelas model dan method penting

Atribut kelas = kolom di bagian 2. Method yang layak digambar (method lain adalah relasi Eloquent dan cukup ditunjukkan sebagai asosiasi):

| Kelas | Method | Fungsi |
|---|---|---|
| `User` | `canEvaluate(User): bool` | Aturan hubungan penilaian (D1). |
| | `isMonitor(): bool` | Admin (pemantau). |
| | `isLeader(): bool` | Kepala Dinas. |
| | `canViewReports(): bool` | Admin atau Kepala Dinas. |
| | `canManageInstrument(Instrument): bool` | Instrumen milik unit sendiri. |
| | `canViewProfile(User): bool` | Hak melihat profil pegawai lain. |
| `AssessmentPeriod` | `current(unitId): ?AssessmentPeriod` | Periode yang sedang berjalan. |
| | `acceptsSubmissions(): bool` | Status dibuka dan tanggal hari ini masuk rentang. |
| `ActivityLog` | `record(category, action, description, subject, workUnitId)` (static) | Mencatat log; `save()` atas data lama dan `delete()` ditolak. |

Bila class diagram juga memuat lapisan logika (opsional, berguna untuk menghubungkan ke sequence diagram):

| Kelas | Method | Fungsi |
|---|---|---|
| `PeriodWorkflow` | `transition(period, status)` | Membuka/menutup/mengarsipkan periode dan membentuk tugas. |
| | `progress(period)` | Status selesai per tugas (monitoring). |
| `EmployeeWriter` | `save(user, data)` | Aturan simpan pegawai dan akun (D2). |
| `AssessmentCalculator` | `summarize(reports, aspects, version)` | Rata-rata, kategori, dan rekomendasi per pegawai. |
| `VisualizationProfile` | `build(...)` | Profil aspek dan selisih terhadap periode. |
| `OpdScope` | `unitId()`, `authorizeUnit()`, ... | Pembatasan data ke unit Admin. |

## 5. Perbedaan dengan diagram draf (ringkasan)

Rinciannya ada di tabel "Perbedaan PDM draft vs skema aktual" di `REVISI-SKRIPSI-SYNC.md` bagian 3. Satu baris di tabel itu sudah usang: `log_aktivitas` **sekarang ada** sebagai `activity_logs` (W4). Yang perlu diubah di diagram draf:

1. Gabungkan `users` dan `pegawai` menjadi `users`.
2. Ganti `unit_kerja` (teks) dengan tabel `departments`.
3. Hapus `relasi_jenjang`, lalu tambahkan `assessment_tasks` dan `assessment_period_user`.
4. Pecah instrumen menjadi `instruments` dan `instrument_versions`, lalu pindahkan skala dan batas kategori ke versi.
5. Hapus `penilaian.status` dan `dikirim_at` (status ditentukan dari keberadaan baris; waktu dari `created_at`).
6. Tambahkan kolom salinan nama/bidang pada `assessments` dan `assessment_tasks`, lalu jelaskan tujuannya: riwayat tidak berubah ketika pegawai pindah bidang atau ganti nama.
7. Sesuaikan `log_aktivitas` dengan kolom `activity_logs` di atas.
