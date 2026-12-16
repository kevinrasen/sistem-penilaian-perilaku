# D9. Bukti iterasi pengembangan (untuk 4.5.3)

Dokumen ini berisi **fakta** dari riwayat Git dan dokumen di `docs/`. Room LaTeX memakainya untuk menulis 4.5.3 Iterasi Pengembangan dan Perbaikan.
Dicek pada 2026-12-16. Riwayat lengkap bisa dilihat dengan `git log --stat`.

## Catatan kejujuran (penting untuk ditulis)

- **Tanggal commit ≠ tanggal kerja.** Pekerjaan 12–26 November (UI, evaluasi fitur, audit) baru di-commit sekaligus pada 2026-11-27 (`8d553e2`, 150 file). Gunakan **tanggal yang tertulis di dalam dokumen** sebagai bukti waktu iterasi, dan commit sebagai bukti isi.
- **Umpan balik berasal dari pemilik proyek** (penulis) dan dari audit/evaluasi yang terdokumentasi, **bukan** dari pengguna Diskominfostandi. Dokumen menyebutnya "permintaan pemilik" atau "owner instruction".
- **Tahap review (UAT) dan launch belum dilakukan.** Sistem berjalan di lingkungan lokal (Laragon) dengan data sintetis. `PANDUAN-DEMO-DOSEN.md` adalah skenario demo, bukan catatan uji pengguna. 4.5.3 sebaiknya membedakan penerapan lokal dari uji coba atau launch di instansi, sesuai yang sudah diminta draf.

## Tabel iterasi

Kolom tahap memakai enam tahap Agile di BAB 3 (planning, design, development, testing, review, launch).

| # | Waktu | Planning (kebutuhan/pemicu) | Design dan development (hasil) | Testing dan evaluasi | Bukti |
|---|---|---|---|---|---|
| 1 | s.d. 2026-10-06 | Membangun ulang alur dasar website penilaian yang sudah ada | Login, dashboard Admin dan Pegawai, formulir penilaian (`AssessmentController`, `AuthController`) | Uji fungsi dasar | commit `0c99c03` (80 file) |
| 2 | 2026-10-07 s.d. 10-14 | PRD direvisi: periode penilaian, instrumen berversi, impor pegawai, monitoring | Tabel periode, tugas, versi instrumen, bidang; controller Pegawai, Impor, Instrumen, Periode, Monitoring, Profil; service `PeriodWorkflow`, `AssessmentCalculator`, `EmployeeWriter`, `OpdScope` | Test fitur untuk alur baru | commit `e18fb09` (93 file); migrasi `2026_10_07_*`, `2026_10_14_*` |
| 3 | 2026-11-12 | Tampilan dinilai sederhana (selaras dengan PIECES *Information/Service*); referensi desain Figma dari pemilik | Adaptasi UI SIKAP; aturan interpretasi hasil (prototipe) | Verifikasi UI terhadap referensi | commit `fa623ab`; `UI-SIKAP.md`, `UI-ANTISLOP-VERIFICATION.md`, `INTERPRETASI-HASIL.md` |
| 4 | 2026-11-18 s.d. 11-19 | Evaluasi fitur dan UI/UX batch 1 (prompt evaluasi terdokumentasi) | Perbaikan **3 bug terbukti**: nilai nol terpilih tanpa aksi (P1), makna nilai ganda menghalangi simpan (P2), tanggal laporan bergeser sehari terhadap WIB (P2). **7 perbaikan aksesibilitas** (fieldset/legend, aria pada error login, ukuran teks, fokus, reduced motion). Desain ulang monitoring, visualisasi, dan rekap | Test regresi per bug; pemeriksaan sumber | `EVALUASI-FITUR-2026-11-19.md`, `EVALUASI-UI-UX.md`, `UI-MONITORING.md`, `UI-VISUALIZATIONS.md`, `UI-REPORTS.md`, `superpowers/plans/2026-11-19-merged-reports.md` |
| 5 | 2026-11-26 s.d. 11-27 | Audit sistem, audit visual, dan audit browser | Temuan: advisory keamanan dependensi (P1); pratinjau impor kedaluwarsa masih bisa dikonfirmasi, konteks impor tidak tampil, kembali dari profil kehilangan filter (P2); paginasi monitoring (P3). Perbaikan: kontras, halaman 403 berbahasa Indonesia, konteks dan kedaluwarsa impor, tautan kembali yang aman | **106 test PHP (887 assertion) dan 17 test JS lulus**; Playwright + axe: 40 pemeriksaan halaman/peran/viewport, 0 pelanggaran | `AUDIT-SISTEM-2026-11-26.md`, `AUDIT-VISUAL-INTERNAL-2026-11-26.md`, `AUDIT-BROWSER-2026-11-26.md`, `REVISI-AUDIT-2026-11-26.md`; commit `8d553e2` |
| 6 | 2026-12-09 | Kemudahan menjalankan aplikasi saat pengembangan | Satu perintah `npm run dev` menjalankan Laravel dan Vite | – | commit `6914485` |
| 7 | 2026-12-11 s.d. 12-16 | **Sinkronisasi dengan draf skripsi**: draf (128 halaman) diaudit terhadap kode, menghasilkan daftar W (website) dan D (draf) | W1 hak Admin OPD; W2 akses Pimpinan; W3 riwayat penilaian; W4 log aktivitas; W5 ekspor Excel; W6 data demo skripsi; W11–W13 perbaikan teks dan tampilan | Baseline 112 test → **121 test PHP dan 19 test JS lulus**; test baru per fitur | `REVISI-SKRIPSI-SYNC.md`; commit `622f85c` s.d. `a6dd83b` |
| 7a | 2026-12-16 | Audit halaman visualisasi (metode dataviz): radar kurang tepat untuk mode keseluruhan, bubble chart sulit dibaca | W7–W10: radar khusus per pegawai beserta selisih; batang 100% per butir; peringkat pegawai; tampilan ponsel | Validator palet, screenshot sebelum dan sesudah, test unit dan fitur | `AUDIT-VISUALISASI-2026-12-16.md`; commit `815b19d`, `6ef627c` |

## Angka yang bisa dikutip

- Rentang pengembangan yang tercatat: **2026-10-06 s.d. 2026-12-16**, dengan 19 commit sampai `aee7149` (belum termasuk commit dokumen D9 ini).
- Pertumbuhan test otomatis: **106** (26 Nov) → **112** (11 Des) → **121** test PHP; JS **17** → **19**.
- Jumlah temuan yang terdokumentasi dan ditindaklanjuti:
  - iterasi 4: 3 bug dan 7 perbaikan UI/aksesibilitas;
  - iterasi 5: 5 temuan audit berprioritas;
  - iterasi 7: 13 butir W dan 7 temuan visualisasi (V1–V7).

## Saran struktur 4.5.3

1. Satu paragraf pengantar yang menyebut tabel iterasi beserta catatan kejujuran di atas: tanggal di dokumen, sumber umpan balik, dan bahwa review/launch belum dilakukan.
2. Tabel iterasi (versi ringkas dari tabel di atas).
3. Satu contoh siklus lengkap **temuan → perbaikan → uji ulang** sebagai ilustrasi. Kandidat terbaik: bug "tanggal laporan bergeser sehari terhadap WIB" (iterasi 4, ada test `test_individual_report_date_uses_wib_at_the_utc_day_boundary`), atau audit visualisasi (iterasi 7a, ada screenshot sebelum dan sesudah).
4. Penutup: tahap review (UAT di instansi) dan launch dijelaskan di 4.6.2 dan 4.6.3, atau dinyatakan sebagai tahap berikutnya.

Penanda [BUKTI DIPERLUKAN] di 4.5.3 meminta "backlog, riwayat perubahan, umpan balik, hasil uji ulang dan status penerapan". Pemenuhannya:
- **backlog:** `REVISI-SKRIPSI-SYNC.md` beserta daftar temuan di dokumen audit;
- **riwayat perubahan:** `git log`;
- **umpan balik:** dokumen evaluasi dan audit;
- **hasil uji ulang:** jumlah test yang lulus per iterasi;
- **status penerapan:** lokal, belum launch.
