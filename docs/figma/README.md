# Instruksi Agent Figma: Lengkapi Prototipe UI

Tanggal: 12 November 2026.
Produk: Sistem Penilaian Perilaku Pegawai Lintas Perangkat Daerah.
Cakupan dokumen: instruksi untuk agent yang mengerjakan prototipe React/Vite di Figma, bukan perintah mengubah backend produksi.

Berikan dokumen ini dan file pendamping `seed-demo.json` kepada agent. PRD project bagian 10 tetap menjadi acuan jika tersedia. Jangan menafsirkan bagian baseline PRD sebagai perilaku terbaru.

## 1. Koreksi Konteks

Repository prototipe React/Vite memang bisa hanya berisi frontend. Namun, SISTEM UTAMA SUDAH MEMILIKI backend Laravel 11, database MySQL, autentikasi berbasis sesi, hak akses, validasi, impor Excel, serta penyimpanan laporan.

Jangan membuat Supabase, Firebase, PostgreSQL, backend baru, atau database pengganti untuk tugas ini. Jangan meminta data pegawai asli, password produksi, token, atau salinan database.

Tujuan saat ini adalah mengganti menu Placeholder dengan halaman dan alur frontend yang lengkap menggunakan data simulasi. Pertahankan desain Figma yang sudah ada: layout, komponen, warna, dan tipografinya. Lengkapi perilaku halaman, bukan mendesain ulang seluruh produk.

Backend Laravel saat ini merender Blade dan menerima form berbasis sesi/CSRF. Route yang disebut di bawah BUKAN kontrak REST/JSON yang siap dipanggil React. Integrasi API memerlukan pekerjaan terpisah setelah desain disetujui.

## 2. Batas Pekerjaan

- Gunakan React/Vite dan pola komponen/router yang sudah dipakai repository prototipe.
- Semua menu yang diizinkan harus menuju halaman berbeda, bukan anchor scroll pada satu dashboard.
- Semua operasi demo mengubah satu state bersama. Perubahan pada satu halaman harus terlihat pada halaman terkait.
- Gunakan adapter/repository data simulasi agar kelak dapat diganti dengan integrasi Laravel. Jangan membuat framework atau abstraksi besar yang tidak diperlukan.
- State cukup tersimpan selama sesi aplikasi dibuka; refresh mengembalikan seed. Jangan mengklaim penyimpanan permanen.
- Beri penanda singkat "Mode Demo - Data Simulasi". Pemilihan akun demo boleh disediakan khusus preview, bukan dianggap autentikasi produksi.
- Pemeriksaan akses pada frontend adalah SIMULASI, bukan pengamanan produksi. Backend tetap harus memeriksa setiap request setelah integrasi.
- Jangan menambahkan akses tulis kepada Admin OPD agar demo terlihat lengkap.
- Jangan menambahkan audit log, draft jawaban penilaian, lupa password, pembinaan, payroll, absensi, atau cuti. Backlog pengembangan baru sedang ditunda.
- Riwayat Penilaian tetap nonaktif. Tidak boleh diaktifkan kembali hanya karena tersedia data periode lama.
- Jangan menyediakan pengaturan logo, tema global, rumus resmi, atau hak akses baru yang tidak ada pada cakupan ini.

## 3. Peran dan Hak Akses

| Peran | Cakupan data | Menu |
| --- | --- | --- |
| super_admin / BKPSDM | Seluruh OPD | Dashboard, Perangkat Daerah, Manajemen Pegawai, Instrumen, Periode, Monitoring, Visualisasi, Rekap, Laporan, Profil Saya |
| opd_admin | Satu OPD milik akun | Dashboard, Monitoring, Visualisasi, Rekap, Laporan, Profil Saya |
| kadis, kabid, staff | Tugas dalam OPD sendiri | Dashboard Tugas, Penilaian Pegawai, Form Penilaian yang ditugaskan, Profil Saya |

Level penilaian: Kadis = 1, Kabid = 2, Staff = 3. Role administratif tidak ikut menilai.

Aturan bersama:

1. Super Admin boleh mengelola akun dan penugasan Admin OPD. Jangan mengasumsikan semua akun dengan kata "Admin" adalah Super Admin.
2. Admin OPD hanya membaca data operasional; ia boleh mengubah profil/email/password miliknya sendiri.
3. Admin OPD tidak melihat menu pengelolaan, tombol tambah/edit/status, impor, atau tombol kirim pengingat.
4. URL pengelolaan yang dibuka langsung oleh role tanpa izin menampilkan keadaan akses ditolak, bukan membuka data lalu menyembunyikan tombol.
5. Daftar pilihan, pencarian, statistik, grafik, laporan, ekspor, profil, dan foto mengikuti cakupan OPD. Menyembunyikan sidebar saja tidak cukup.
6. Perubahan filter OPD pada BKPSDM mereset subunit dan pegawai yang tidak relevan. Perubahan periode memuat konteks versi yang sesuai.
7. Perhitungan dan hasil dua OPD dengan instrumen/skala berbeda tidak dicampur menjadi satu peringkat.

## 4. Halaman Publik dan Navigasi

- Landing page: judul sistem, pengantar singkat, Login di navigasi atas, Masuk ke Sistem sebagai tombol utama.
- Pengguna demo yang sudah masuk melihat Dashboard/Buka Dashboard.
- Tidak ada data personal, daftar pegawai, skor, atau registrasi publik di landing page.
- Login demo dapat memakai pemilih akun dari seed, tanpa mengambil kredensial aplikasi utama.
- Aplikasi memiliki sidebar desktop dan navigasi yang dapat dibuka/tutup pada mobile.
- Profil Saya dan Keluar tersedia untuk setiap role.
- Jangan menampilkan menu "Pengaturan Sistem" generik yang hanya berisi placeholder. Pengaturan instrumen/skala berada di Manajemen Instrumen dan pengaturan akun berada di Profil Saya.

## 5. Perangkat Daerah

Khusus BKPSDM.

- Tampilkan daftar OPD: kode, nama, aktif/nonaktif, subunit, aksi edit.
- Tampilkan daftar subunit milik OPD; tambah/edit kode, nama, dan status.
- Kode OPD unik global. Kode subunit unik dalam OPD induknya.
- Kode maksimal 40 karakter, huruf kapital/angka/underscore/tanda hubung; nama maksimal 150 karakter.
- Subunit yang sama namanya pada dua OPD bukan entitas yang sama.
- Jangan menyediakan hapus permanen OPD/subunit yang memiliki riwayat.
- Tolak nonaktivasi OPD dengan periode open. Tolak nonaktivasi subunit yang memiliki peserta dalam periode open.
- Subunit tidak dapat dipindahkan ke OPD lain melalui edit.
- Logo mengikuti aset yang disediakan pemilik project, bukan fitur unggah/kustomisasi. Pertahankan logo Diskom yang sudah disetujui; jangan mengganti logo seluruh OPD menjadi logo Diskom.

## 6. Manajemen Pegawai

Khusus BKPSDM.

Daftar: nama, NIP, email, peran/jabatan, OPD, subunit, status, dan aksi edit. Sediakan pencarian nama/NIP/email dan filter OPD/subunit/jenjang/status.

Form tambah/edit:

| Field | Aturan |
| --- | --- |
| name | Wajib, maksimal 150 karakter |
| email | Wajib, format email, unik, maksimal 255 karakter |
| nip | Opsional, string digit 1-40 karakter, unik bila terisi; pertahankan nol awal |
| role | super_admin, opd_admin, kadis, kabid, staff |
| work_unit_id | Wajib untuk selain super_admin; pilih OPD aktif |
| department_id | Wajib untuk kabid/staff; harus subunit aktif dalam OPD terpilih; kadis/opd_admin tidak memerlukan subunit |
| is_active | Boolean |
| password | Wajib pada tambah, opsional pada edit; 8-128 karakter dan konfirmasi |

- Default peran akun baru adalah staff, bukan super_admin.
- Jangan tampilkan password lama, termasuk pada editor akun.
- Akun nonaktif tidak dapat masuk atau mengisi penilaian.
- Super Admin tidak dapat menonaktifkan/menurunkan perannya sendiri.
- Perubahan role/OPD/subunit peserta ditolak selama terikat periode open.
- Nonaktivasi akun tidak menghapus tugas atau laporan; monitoring tetap menampilkan tugas tertundanya.

## 7. Impor Excel

Khusus BKPSDM. Bukan tombol unggah yang hanya menampilkan toast sukses.

Alur: pilih OPD tujuan -> pilih mode tambah/perbarui -> unggah .xlsx -> pratinjau -> perbaiki jika ada error -> konfirmasi -> daftar pegawai diperbarui.

Header template, urutan persis:

```text
nama,nip,email,kode_opd,kode_subunit,level_dinas,status_akun
```

- Satu sheet .xlsx, maksimal 2 MB dan 500 baris data, tanpa formula.
- Gunakan parser XLSX tepercaya sesuai dependency project. Jangan mengganti ekstensi CSV menjadi .xlsx.
- NIP pada sel Excel harus teks agar nol awal/digit panjang tidak rusak.
- level_dinas: kadis/kabid/staff saja. Impor tidak dapat membuat atau mengubah akun administratif.
- status_akun: aktif/nonaktif.
- Validasi relasi OPD/subunit, format, duplikasi dalam file, dan konflik dengan data demo.
- Mode tambah menolak email yang sudah ada; perbarui memerlukan akun yang sudah ada dalam OPD tujuan.
- Pratinjau menampilkan nomor baris, nilai terkait, dan pesan kesalahan spesifik. Jangan tampilkan NIP/email akun OPD lain pada pesan konflik.
- Konfirmasi hanya jika semua baris valid. Tidak ada perubahan data saat pratinjau dan tidak ada impor sebagian.
- Validasi ulang saat konfirmasi; pratinjau terikat akun demo, berlaku 30 menit, sekali pakai, dan diganti saat unggah ulang.
- Akun baru hasil impor selalu nonaktif dan requires_password_setup = true, walaupun file meminta aktif.
- BKPSDM menetapkan password awal lewat edit pegawai sebelum aktivasi. Impor perbarui tidak mereset password lama atau mengaktifkan akun yang masih memerlukan password awal.
- Untuk demo, password input cukup divalidasi lalu dibuang; simulasikan perubahan flag provisioning. Jangan menyimpan password mentah pada seed/localStorage.
- Sediakan skenario file valid, email ganda, NIP numerik, subunit salah, role terlarang, file terlalu besar, dan token pratinjau kedaluwarsa.

## 8. Manajemen Instrumen

Khusus BKPSDM. Pemantau OPD boleh membaca konteks instrumen yang digunakan melalui visualisasi/laporan, tetapi tidak membuka editor.

- Daftar instrumen: kode, nama, cakupan global/OPD tertentu, status aktif, dan versi-versinya.
- Editor draft: metadata, petunjuk, pertanyaan dinamis, deskripsi pertanyaan, urutan, tambah/hapus/geser pertanyaan, skala dan label nilai.
- Minimal 1 dan maksimal 100 pertanyaan. Nama pertanyaan maksimal 255 karakter, deskripsi maksimal 1000.
- Minimum/maksimum skor integer dalam batas teknis -1000 sampai 1000; minimum harus lebih kecil dari maksimum. Langkah jawaban = 1.
- low_boundary dan high_boundary berada dalam rentang, low <= high, maksimal 2 angka desimal.
- Label makna nilai opsional, maksimal 100 karakter per label; kunci label harus skor integer sah.
- Warna: skor < low merah; low <= skor < high kuning; skor >= high hijau.
- Draft dapat diedit. Published dan retired terkunci; perubahan melalui aksi Versi Baru/clone.
- Clone menghasilkan ID pertanyaan baru dan tidak membawa conversion_multiplier lama.
- Published dapat menjadi retired untuk pemakaian baru. Retire tidak mengubah skor lama dan tidak menghentikan periode yang sudah open.
- Status aktif template terpisah dari status versi. Template nonaktif tidak tersedia pada periode baru.
- Cakupan OPD jangan diubah pada instrumen yang telah diterbitkan.
- Tidak ada editor rumus/bobot resmi pada cakupan sekarang.

## 9. Periode Penilaian

Khusus BKPSDM untuk pengelolaan.

Form: nama, OPD aktif, versi instrumen published yang berlaku untuk OPD itu, tanggal mulai/selesai WIB, dan peserta aktif dalam OPD yang sama. Minimal dua peserta, tanpa duplikasi.

Versi harus published bahkan saat menyimpan periode draft; daftar versi draft/retired tidak boleh menjadi pilihan penerapan baru.

Transisi yang sah:

```text
draft -> open -> closed -> archived
                  |
                  +-> open (hanya bila belum kedaluwarsa dan pasangan masih sah)
```

- Maksimal satu periode open per OPD; OPD berbeda boleh open bersamaan.
- Tanggal selesai >= mulai; pembukaan ditolak jika tanggal selesai sudah lewat.
- Periode dapat open sebelum tanggal mulai, tetapi pengiriman hanya diterima pada rentang tanggal WIB, inklusif tanggal selesai.
- Jadwal, peserta, OPD, dan versi hanya dapat diubah saat draft.
- Pada pembukaan pertama, buat seluruh pasangan tugas sah dan bekukan snapshot konteksnya. Jangan membuat ulang tugas saat membuka kembali.
- Minimal dua peserta belum tentu menghasilkan pasangan sah; tolak pembukaan jika tidak ada pasangan.
- Reopen ditolak bila peran, bidang, OPD, atau kelayakan pasangan telah berubah. Buat periode baru, jangan tulis ulang snapshot.
- Archived tidak bisa dibuka kembali. Tidak ada auto-close yang diklaim sudah tersedia.

## 10. Aturan Pasangan Penilaian

Semua syarat berikut harus terpenuhi:

1. Kedua akun aktif, bukan akun administratif, dan bukan orang yang sama.
2. Keduanya berada dalam OPD yang sama dan subunit terkait aktif.
3. Selisih level maksimal satu.
4. Jika salah satunya Kadis, relasi boleh lintas subunit dalam OPD itu.
5. Jika tidak melibatkan Kadis, subunit kedua pihak harus sama dan tidak kosong.
6. Pasangan tercatat dalam tugas periode, bukan hanya cocok berdasarkan jabatannya.

Contoh: Kadis <-> Kabid boleh dalam satu OPD; Staff <-> Kadis tidak boleh; Staff <-> Kabid dan Staff <-> Staff hanya pada bidang yang sama. Kadis tetap tidak boleh menilai lintas OPD.

## 11. Dashboard dan Form Penilai

- Dashboard: periode berlangsung, tanggal akhir, jumlah tugas, selesai, belum selesai, dan pengingat yang relevan.
- Daftar target berasal dari tugas, bukan seluruh direktori pegawai.
- Profil target dapat dibuka bila diizinkan; jangan tampilkan NIP, email, atau telepon pribadi kepada rekan penilai.
- Form menampilkan target, periode, versi, petunjuk, dan pertanyaan sesuai versi.
- Pilihan skor mengikuti minimum/maksimum dan label versi, bukan hardcode 10 pertanyaan atau skor 1-10.
- Rentang kecil dapat memakai radio. Rentang besar memakai input angka integer yang dibatasi agar tidak menghasilkan ribuan tombol.
- Semua pertanyaan wajib dijawab; hanya ID pertanyaan versi itu yang diterima; skor integer dalam rentang.
- Rekomendasi Ya/Tidak wajib sebagai pendapat penilai, bukan keputusan promosi otomatis.
- Satu pasangan hanya mengirim sekali per periode. Pengiriman ulang tidak menimpa jawaban lama.
- Tolak periode/versi dari form lama, periode ditutup/kedaluwarsa, pasangan bukan tugas, serta akun nonaktif.
- Pengiriman sukses membuat laporan dan seluruh jawaban sekaligus; dashboard, monitoring, rekap, dan chart langsung memakai state yang sama.
- Tidak ada tombol simpan draft jawaban dalam tahap ini; draft instrumen/periode adalah konsep yang berbeda.

## 12. Dashboard Pemantau dan Monitoring

- BKPSDM: overview OPD beserta periode/instrumen/skala/progres masing-masing, tanpa menyamakan skor lintas skala.
- Admin OPD: hanya ringkasan OPD sendiri, tanpa menu pengelolaan.
- Monitoring difilter OPD (BKPSDM), periode, bidang PENILAI, jenjang PENILAI, nama penilai/target, dan status tugas.
- Satu baris utama untuk satu penilai. Rincian target dibuka inline dengan disclosure/accordion, bukan select/filter dropdown.
- Rincian: nama pegawai yang dinilai, status selesai/belum, pengingat terakhir, dan penanda akun terkait nonaktif.
- Pagination menghitung kelompok penilai, bukan jumlah anak/target. Pilihan 10/25/50/100; default 10. Filter baru mereset halaman.
- Statistik penyelesaian memakai seluruh tugas pada cakupan periode/bidang/jenjang, bukan hanya halaman aktif atau hasil pencarian nama/status.
- Nama, bidang, dan jenjang monitoring berasal dari snapshot tugas. Jangan menebak jenjang historis yang tidak tersimpan.
- Pengingat hanya dapat dikirim BKPSDM kepada tugas pending dengan akun terkait aktif selama periode menerima pengisian; hasilnya terlihat pada dashboard penilai.
- Tidak ada pengiriman email/WhatsApp aktual.

## 13. Visualisasi, Rekap, dan Laporan

Filter hasil memakai bidang PEGAWAI YANG DINILAI, berbeda dari filter bidang penilai pada monitoring.

- Filter OPD/periode/subunit/pegawai harus konsisten pada statistik, chart, tabel, dan ekspor.
- Pilihan pegawai mencakup pegawai tanpa hasil sehingga keadaan kosong dapat diuji.
- Ketika mengganti pegawai, jangan meninggalkan grafik pegawai lama selama pemuatan hasil baru.
- Spider/radar: rata-rata per pertanyaan seorang pegawai dalam satu periode; sumbu mengikuti skala versi.
- Kurang dari tiga pertanyaan memakai bar chart. Banyak label harus tetap terbaca; sediakan tabel angka lengkap.
- Seluruh Pegawai tidak menampilkan radar individual gabungan. Tidak ada laporan valid menampilkan keadaan kosong, bukan skor nol.
- Bubble pertanyaan: satu posisi pertanyaan/skor, luas bubble sebanding jumlah JAWABAN pada skor itu, warna menurut kategori versi.
- Bubble pegawai: luas sebanding jumlah LAPORAN dengan rata-rata di bawah batas eksplorasi, bukan jumlah jawaban buruk.
- Sumbu bubble pegawai: jumlah penilai dan rata-rata skor. Bubble tanpa laporan rendah dibedakan.
- Batas eksplorasi default low_boundary, berada dalam skala, dan tidak mengubah kategori instrumen.
- Bubble/ranking dapat membuka rekap pegawai dengan filter yang sama.
- Rekap: nama snapshot, bidang snapshot, jumlah laporan valid/dikecualikan, rata-rata mentah, konversi jika tersedia, rekomendasi Ya/Tidak, dan rincian per aspek.
- Laporan individual: penilai, target, tanggal, rincian pertanyaan/skor versi, dan rekomendasi. Identitas penilai pada pemantau masih terlihat; jangan mengarang kebijakan anonim.
- Data yang tidak lengkap/salah rentang dikecualikan dari agregasi dan ditandai, bukan diberi nol.
- Laporan lama tetap milik OPD pada periode, walaupun pegawai berpindah OPD. Akses laporan historis tidak memberi akses profil aktif pegawai pindahan.
- Ekspor yang tersedia: CSV yang benar-benar terunduh dan halaman cetak untuk Simpan PDF melalui browser, mengikuti filter dan hak akses.
- Jangan mengklaim ekspor XLSX hasil atau PDF server sudah ada. Impor XLSX/template adalah fitur berbeda.
- CSV mengamankan teks yang dapat dibaca sebagai formula; jangan ekspor password, token, atau NIP yang tidak diperlukan.

Rumus sementara, bukan kebijakan resmi:

```text
Laporan valid = tepat satu jawaban untuk seluruh pertanyaan versi + seluruh skor sah.
Rata-rata = jumlah skor semua laporan valid / (jumlah laporan valid x jumlah pertanyaan).
Konversi = rata-rata sebelum pembulatan x conversion_multiplier, HANYA jika multiplier tersedia.
Tanpa multiplier: konversi tidak tersedia; jangan otomatis dikali 10.
Laporan rendah = rata-rata laporan < batas, bukan <= batas.
Luas bubble sebanding jumlah; radius menggunakan akar kuadrat jumlah relatif.
```

Hanya versi awal 101 pada seed memakai multiplier 10 untuk mencontohkan kompatibilitas nilai lama. Versi baru/clone dan skala 1-5 tidak otomatis memiliki konversi. Bulatkan hasil tampilan di akhir, bukan tiap jawaban.

Jangan mengarang minimal penilai, bobot atasan/rekan/bawahan, nilai kelulusan, atau keputusan kenaikan jabatan. Kebijakan tersebut menunggu instansi.

## 14. Profil dan Riwayat

- Profil Saya: foto, nama panggilan, telepon; email/password pada bagian akun.
- Nama lengkap, NIP, jabatan, OPD, dan bidang mengikuti data BKPSDM; read-only pada profil sendiri.
- NIP dapat dilihat pemilik, BKPSDM, dan Admin OPD dalam cakupannya; bukan rekan penilai.
- Bio tidak ditampilkan dan tidak ada input bio.
- Foto JPEG/PNG/WebP, maksimal 2 MB dan 4096 x 4096 piksel; pada demo gunakan preview lokal dan jangan unggah ke layanan publik.
- Nama panggilan maksimal 60 karakter. Telepon opsional, 8-25 karakter saat diisi.
- Perubahan email/password meminta password saat ini; password baru opsional, 8-128 karakter dan konfirmasi. Pada demo simulasikan validasi tanpa menyimpan kredensial nyata.
- Tidak ada link/menu Riwayat Penilaian. Route /admin/history mengarah ke dashboard dengan pesan sementara tidak tersedia.
- Laporan periode lama tetap dapat dipilih pada rekap/monitoring yang diizinkan, bukan dihapus.

## 15. Data Simulasi Pendamping

Gunakan `seed-demo.json`, bukan data produksi. Semua akun, email, NIP, skor, dan tanggal adalah contoh. Nama OPD/subunit hanya konteks desain, bukan bukti penerapan di instansi lain.

Entitas yang tersedia: roles, work_units, departments, users, instruments, instrument_versions (termasuk questions), assessment_periods, assessment_tasks, assessments (termasuk details).

Hubungan:

- User/department/period mengacu work_unit_id.
- Period mengacu instrument_version_id; version mengacu instrument_id.
- Task/report mengacu assessment_period_id, evaluator_id, evaluatee_id.
- Detail laporan memakai aspect_id yang harus cocok questions.id pada versi periode.
- Kunci satu laporan: period + evaluator + evaluatee.
- Snapshot tersimpan di task/report. Jangan mengganti snapshot berdasarkan profil saat ini.
- Flag selesai dihitung dari keberadaan laporan pasangan, bukan boolean lokal terpisah.

Seed memiliki 2 OPD, 6 subunit, 19 akun demo, 4 instrumen, 6 versi, 5 periode, 54 tugas historis/berlangsung, dan 11 laporan.

| Akun demo | Peran | Kegunaan |
| --- | --- | --- |
| user 1 | BKPSDM | Semua halaman pengelolaan |
| user 2 | Admin Diskom | Pemantau tanpa hak tulis, OPD 1 |
| user 13 | Admin Disdik | Pemantau tanpa hak tulis, OPD 2 |
| user 3 | Kadis Diskom | Relasi lintas subunit dalam OPD |
| user 4 | Kabid E-Government | Tugas terhadap Kadis/staff sesuai aturan |
| user 5 | Staff 1 E-Government | Memiliki hasil dan tugas pending |
| user 10 | Staff Komunikasi Publik | Belum memiliki laporan masuk pada periode berjalan |
| user 18 | Staff nonaktif | Tidak boleh login/mengisi |
| user 19 | Akun hasil impor | Nonaktif dan memerlukan penetapan password awal |

Nilai pengecekan seed:

- Periode Diskom 101: 20 tugas, 6 selesai, 30% penyelesaian, 10 kelompok penilai.
- Periode Disdik 201: 8 tugas, 3 selesai, 37.5% penyelesaian, 4 kelompok penilai.
- User 5 pada periode 101: dua penilai, rata-rata 6.5/10, konversi lama 65, satu laporan rendah pada batas <6.
- User 16 pada periode 201: dua penilai, rata-rata 3/5, konversi tidak tersedia, satu laporan rendah pada batas <3.
- Periode 103 adalah draft dan memakai versi published 101. Versi draft 102 tersedia untuk editor tetapi tidak boleh dipilih sebagai penerapan.
- Periode 104 memakai versi retired 103 sebagai konteks historis; versi itu tidak boleh dipilih untuk periode baru.
- Versi 301 berisi dua pertanyaan untuk uji fallback bar; template 400 nonaktif untuk uji pilihan instrumen.

`meta.expected` adalah oracle pengujian, BUKAN sumber angka dashboard. Semua angka UI harus dihitung dari entitas.

Gunakan clock demo terinjeksi `meta.demo_now` (WIB) supaya fixture tetap dapat diuji setelah bulan November. Jangan membekukan waktu aplikasi produksi. Jangan menggeser otomatis periode lama untuk membuat semua data seolah-olah aktif.

Untuk uji pagination lebih dari satu halaman, tambahkan akun staff sintetis dan pasangan tugas sah pada salinan skenario terpisah. Jangan mengubah angka expected seed dasar.

## 16. Pemetaan Halaman ke Sistem Utama

Gunakan sebagai peta fungsi, bukan endpoint JSON:

| Fungsi | Route Laravel saat ini |
| --- | --- |
| Landing / login | / dan /login |
| Dashboard | /dashboard |
| OPD/subunit | /admin/units |
| Pegawai | /admin/employees |
| Impor / template | /admin/employees/import dan /admin/employees/template |
| Instrumen/versi | /admin/instruments |
| Periode | /admin/periods |
| Monitoring | /admin/monitoring |
| Visualisasi | /admin/visualizations |
| Rekap / ekspor | /admin/summary dan /admin/summary/export |
| Laporan individual | /admin/reports |
| Profil pribadi | /profile |
| Daftar target | /assessments |
| Form penilaian | /assessment/{target} |
| Profil target | /employees/{user}/profile |
| Riwayat nonaktif | /admin/history, redirect dashboard |

Keputusan integrasi nanti: terapkan desain pada Blade yang ada ATAU buat lapisan API Laravel untuk React. Jangan memilih migrasi framework/database tanpa persetujuan.

## 17. Kriteria Selesai dan Pengujian Preview

- [ ] Tidak ada menu aktif yang menuju Placeholder, Coming Soon, atau halaman kosong.
- [ ] Menu, URL langsung, data, pilihan filter, chart, dan ekspor mengikuti role/OPD.
- [ ] BKPSDM dapat menambah OPD/subunit/pegawai dan perubahan langsung terlihat pada pilihan terkait.
- [ ] Kode/email/NIP duplikat dan relasi subunit salah menampilkan validasi yang jelas.
- [ ] Admin OPD tidak dapat mengubah data pengelolaan atau mengirim pengingat.
- [ ] Impor valid mengubah state setelah konfirmasi; file invalid tidak menyimpan sebagian.
- [ ] Versi published tidak dapat diedit; clone tidak mengubah periode/laporan lama.
- [ ] Draft/retired/nonaktif tidak tersedia untuk penerapan baru.
- [ ] Dua OPD dapat open bersamaan; dua periode open dalam satu OPD ditolak.
- [ ] Periode tanpa pasangan sah, kedaluwarsa, atau pasangan lintas OPD ditolak.
- [ ] Pengiriman penilaian memperbarui monitoring, rekap, statistik, dan grafik.
- [ ] Pengiriman ganda/form lama tidak mengubah laporan.
- [ ] Grouping monitoring membuka daftar target inline; pagination menghitung penilai.
- [ ] Penggantian pegawai/periode menyelaraskan seluruh visualisasi dan tabel.
- [ ] User tanpa laporan menampilkan kosong, bukan nilai nol atau data pegawai sebelumnya.
- [ ] Skala 1-5 tidak dikonversi menjadi /100 tanpa aturan.
- [ ] Tabel angka dan tooltip mendukung pembacaan grafik; warna bukan satu-satunya pembeda.
- [ ] Profil tidak memiliki bio atau editor NIP pribadi; rekan tidak melihat NIP target.
- [ ] Riwayat tetap nonaktif; arsip dapat difilter pada rekap yang berizin.
- [ ] Tombol batal tidak menyimpan, submit ganda dicegah, form tetap berisi saat validasi gagal.
- [ ] State loading/error/kosong/sukses/akses ditolak tersedia tanpa berpura-pura sudah tersambung backend.
- [ ] Desktop/mobile tidak memiliki teks bertumpuk; tabel lebar memakai scroll internal, sidebar mobile dapat dibuka/tutup.
- [ ] Preview diuji dengan akun BKPSDM, kedua Admin OPD, Kadis, Kabid, Staff, serta akun nonaktif.
- [ ] Tidak ada password/NIP/foto produksi, token, atau secret pada repository/preview.

Hasil akhir yang diminta dari agent: prototipe interaktif seluruh menu yang disetujui, daftar halaman yang diselesaikan, hasil uji per role, daftar simulasi yang belum terhubung backend, dan catatan kebutuhan integrasi Laravel. Jangan menyebut prototipe sebagai sistem produksi.
