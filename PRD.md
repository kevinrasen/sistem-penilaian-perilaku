# Product Requirements Document (PRD)
## Sistem Penilaian Perilaku Pegawai Lintas Perangkat Daerah

| Informasi | Keterangan |
| --- | --- |
| Versi dokumen | 3.0 |
| Tanggal peninjauan | 14 Oktober 2026 |
| Acuan | Implementasi pada repository serta kebutuhan BKPSDM dan perangkat daerah yang disepakati dalam pengembangan produk |
| Status | Implementasi multi-OPD, BKPSDM, instrumen dinamis, landing page, impor Excel, monitoring berkelompok, dan revisi profil |

Dokumen ini menjelaskan kebutuhan produk serta implementasi yang telah dikembangkan. **Bagian 1-9 dipertahankan sebagai catatan historis baseline satu OPD, bukan deskripsi perilaku aplikasi terbaru. Bagian 10 menjadi acuan implementasi saat ini dan menggantikan ketentuan baseline yang bertentangan.** Bagian 11 memuat kebijakan instansi yang masih perlu dikonfirmasi dan usulan tambahan; bagian 12 mencatat revisi.

Kewenangan pengelolaan akun/periode pada baseline telah beralih ke **Super Admin BKPSDM**. **Admin Perangkat Daerah hanya memonitor data OPD yang ditugaskan kepadanya**. Admin lama dipetakan menjadi Admin OPD DISKOMINFOSTANDI; akun BKPSDM dibuat terpisah tanpa mengubah kredensial akun lama.

Spider chart per pegawai, NIP, penghapusan bio dari antarmuka, serta penonaktifan sementara halaman Riwayat Penilaian telah diterapkan. Bio lama tetap tersimpan di database untuk menjaga data historis, tetapi tidak ditampilkan atau dapat diubah lewat profil.

### Revisi Operasional Halaman Instrumen - 27 November 2026

Ketentuan berikut menggantikan alur pengelolaan versi dan batas kategori pada halaman instrumen yang dijelaskan di bagian lain dokumen:

- Pengaturan batas kategori sementara dinonaktifkan: formulir dan detail instrumen tidak menampilkan batas rendah/tinggi. Kiriman batas kategori dari klien diabaikan.
- Pengguna membuat instrumen baru untuk perubahan terhadap instrumen yang sudah diterbitkan. Pemilih versi dan pembuatan versi baru dinonaktifkan; akses lama pembuatan versi diarahkan ke form instrumen baru tanpa menambah data.
- Draft masih dapat diedit sebelum diterbitkan. Instrumen terbit tetap terkunci. Aktivasi/nonaktivasi dan penerbitan tetap tersedia.
- Struktur penyimpanan versi tetap dipertahankan untuk relasi periode dan laporan historis. Halaman instrumen menampilkan rekaman terbaru tiap instrumen; data lama tidak dihapus.
- Penonaktifan pengaturan kategori berlaku pada halaman instrumen, bukan penghapusan kategori pada visualisasi/laporan. Batas internal lama dipertahankan pada draft selama masih berada dalam skala. Instrumen baru memakai batas sementara 60% dan 80% dari nilai maksimum, dibatasi rentang skala, untuk kompatibilitas perhitungan yang masih memerlukan batas. Angka tersebut bukan kebijakan resmi instansi.

### Revisi Identitas OPD dan Pegawai - 27 November 2026

- BKPSDM dapat menambah, mengganti, dan menghapus foto pegawai serta foto/logo OPD melalui formulir tambah/edit. Pegawai tetap dapat mengelola foto sendiri melalui Profil Saya; Admin OPD tetap hanya monitoring data kepegawaian dan OPD.
- Foto menerima JPG, PNG, dan WebP, maksimal 2 MB dengan dimensi maksimal 4096 x 4096 piksel. File disimpan pada penyimpanan privat; database menyimpan lokasi file. Akses gambar mengikuti hak akses profil dan cakupan OPD. Penggantian foto tidak mengubah aset merek SIKAP pada landing page/sidebar.
- `work_units.institution_code` adalah kode instansi opsional yang unik dan terpisah dari `work_units.code`. Kode OPD untuk relasi dan template impor tetap berlaku. Kode instansi dapat diedit BKPSDM.
- Untuk demonstrasi, `demo:fill-identities` mengisi NIP kosong pada akun Kadis/Kabid/Staff dengan 18 digit berawalan `00000000`, serta kode instansi kosong dengan `DEMO-OPD-XXXX`. Identitas tersebut sintetis, bukan NIP/kode resmi instansi.
- Perintah tidak menimpa identitas yang sudah terisi dan dapat diulang. Opsi `--dry-run` menampilkan jumlah tanpa mengubah database. Rencana perubahan beserta nilai sebelumnya disimpan secara privat sebelum penulisan data.

## 1. Ringkasan dan Tujuan Produk

Sistem Penilaian Perilaku Pegawai adalah aplikasi web untuk mengelola evaluasi perilaku pegawai DISKOMINFOSTANDI Kota Bekasi melalui penilaian dari atasan, rekan sejawat, dan bawahan sesuai aturan jenjang jabatan serta bidang.

Target pengembangan memperluas penggunaan ke perangkat daerah lain dengan pengelolaan terpusat oleh BKPSDM. DISKOMINFOSTANDI menjadi unit kerja/OPD awal; Dinas Pendidikan (Disdik) merupakan contoh OPD lain yang dapat ditambahkan. Instrumen dan skala penilaian ditentukan oleh BKPSDM, sedangkan pemantauan lokal dilakukan oleh Admin OPD.

Tujuan produk:

1. Memusatkan pengelolaan akun, peserta, jadwal, dan tugas penilaian.
2. Mengumpulkan penilaian 10 aspek secara konsisten dan mencegah pengiriman ganda dalam periode yang sama.
3. Memberikan gambaran penyelesaian tugas dan hasil penilaian kepada admin.
4. Menyediakan rekap, visualisasi, riwayat antarperiode, dan keluaran laporan untuk bahan pembahasan instansi.

Istilah *360-degree feedback* digunakan untuk menggambarkan penilaian dari beberapa arah dalam hierarki. Cakupan implementasi dibatasi oleh matriks pada bagian 3: penilaian diri sendiri tidak diperbolehkan, dan tidak semua pasangan antarjabatan dapat saling menilai. Identitas penilai terlihat pada laporan individual admin; sistem belum menerapkan penilaian anonim.

Hasil berupa nilai sementara dan pendapat penilai tentang kenaikan jabatan. Sistem tidak menetapkan keputusan promosi atau kelayakan jabatan secara otomatis.

### 1.1 Istilah Utama

| Istilah | Definisi |
| --- | --- |
| Penilai / evaluator | Pegawai yang mengisi formulir penilaian. |
| Pegawai yang dinilai / evaluatee | Pegawai target pada formulir. |
| Bidang / department | Unit kerja yang membatasi sebagian hubungan penilaian. |
| Periode | Jadwal, peserta, dan status pelaksanaan penilaian. |
| Tugas penilaian | Satu pasangan penilai dan pegawai yang dinilai dalam satu periode. |
| Laporan penilaian | Satu pengiriman formulir beserta rincian skor dan rekomendasi. |
| Snapshot | Salinan nama dan bidang pada suatu waktu untuk menjaga konteks riwayat. |
| Laporan valid | Laporan dengan tepat 10 aspek yang sesuai konfigurasi dan seluruh skor dalam rentang 1-10. |
| BKPSDM / Super Admin | Peran pengelola pusat pada rancangan target, dengan kewenangan konfigurasi dan pengelolaan lintas OPD. |
| Perangkat daerah / OPD / unit kerja | Satu entitas tingkat organisasi, misalnya DISKOMINFOSTANDI atau Disdik. Istilah ini tidak membentuk tiga tingkatan terpisah. |
| Subunit kerja | Bagian di bawah satu unit kerja, misalnya Bidang E-Government atau Bidang Statistik. |
| Admin Perangkat Daerah / Admin OPD | Peran monitoring pada satu OPD yang ditetapkan BKPSDM, tanpa kewenangan konfigurasi sistem. |
| Instrumen penilaian | Sekumpulan pertanyaan beserta petunjuk dan skala yang digunakan dalam penilaian. |
| Versi instrumen | Salinan konfigurasi instrumen yang ditetapkan untuk suatu periode dan dipertahankan untuk riwayat. |
| Level dinas / jenjang jabatan | Kategori Kadis/pimpinan unit kerja, Kabid/pimpinan subunit, dan Staff/Pegawai; berbeda dari pilihan OPD serta peran Super Admin/Admin OPD. |

Definisi laporan valid dengan 10 aspek/skala 1-10 berlaku pada baseline. Pada rancangan target, validitas mengikuti jumlah pertanyaan dan skala dari versi instrumen periode yang bersangkutan.

## 2. Ruang Lingkup

### 2.1 Fitur yang Tersedia

- Autentikasi berbasis email dan password, logout, serta pembatasan akun nonaktif.
- Profil pribadi dan profil pegawai dengan otorisasi akses.
- Manajemen akun pegawai oleh admin.
- Periode penilaian manual dan pemilihan peserta.
- Pembentukan pasangan tugas saat periode pertama kali dibuka.
- Penilaian 10 aspek dan rekomendasi Ya/Tidak.
- Monitoring tugas, progres per bidang, dan pengingat di dashboard.
- Bubble chart per pertanyaan dan per pegawai.
- Rekap agregat, laporan individual, dan riwayat antarperiode.
- Ekspor CSV untuk Excel dan halaman cetak untuk penyimpanan PDF.
- Sidebar dengan halaman terpisah dan tampilan responsif.
- Penayangan logo Diskominfo yang sudah disimpan pada project.

### 2.2 Batasan Cakupan Saat Ini

- Alamat utama `/` masih mengarahkan pengguna ke login; landing page pengantar belum tersedia.
- Bidang dan aspek merupakan data konfigurasi; belum ada halaman tambah/ubah/hapus bidang atau aspek.
- Akun belum memiliki NIP dan relasi atasan langsung seperti `supervisor_id`.
- Admin memilih peserta; pasangan penilai dibentuk otomatis, bukan ditetapkan satu per satu melalui editor matriks.
- Laporan yang sudah dikirim tidak memiliki fitur edit, hapus, atau revisi melalui website.
- Pengingat tersedia di dashboard, belum melalui email atau WhatsApp.
- Ekspor Excel berbentuk CSV, bukan workbook `.xlsx`. PDF disimpan melalui dialog cetak browser.
- Logo dan nama instansi tidak dapat dikustomisasi melalui menu website. Logo saat ini ditampilkan di dashboard; halaman cetak memuat nama instansi, belum gambar logo.
- Belum ada modul pembinaan, log aktivitas administratif, absensi, cuti, atau penggajian.
- Pengguna non-admin belum memiliki halaman untuk melihat hasil agregat atau riwayat penilaian dirinya.

## 3. Pengguna dan Aturan Hak Akses

Peran dan level numerik pada bagian ini adalah implementasi lama. Matriks hak akses target BKPSDM/Admin OPD dijelaskan pada bagian 10.2; level numerik baru belum ditetapkan.

| Peran | Level | Hak utama |
| --- | --- | --- |
| Admin | `0` | Mengelola akun dan periode; membuka monitoring, visualisasi, rekap, laporan individual, riwayat, dan ekspor. Dapat membuka profil pegawai. Tidak mengisi penilaian dan tidak menjadi peserta penilaian. |
| Kepala Dinas / Kadis | `1` | Mengelola profil pribadi dan mengisi tugas penilaian yang memenuhi aturan jabatan serta periode. Hubungan dengan Kadis/Kabid dapat lintas bidang. |
| Kepala Bidang / Kabid | `2` | Mengelola profil pribadi; menilai Kadis atau pasangan Kabid/staff yang memenuhi aturan bidang. |
| Staff / Pegawai | `3` | Mengelola profil pribadi; menilai Kabid dan staff lain pada bidang yang sama jika memiliki tugas aktif. |

Login menggunakan `email`, bukan nama tampilan. Contoh nama tampilan akun adalah `Kabid E-Government` dan `Staff 1 E-Government`. Nama tersebut tidak menjadi identitas unik untuk autentikasi.

### 3.1 Matriks Hubungan Penilaian

Baris menunjukkan peran penilai; kolom menunjukkan peran pegawai yang dinilai.

| Penilai | Kadis | Kabid | Staff |
| --- | --- | --- | --- |
| Kadis | Boleh lintas bidang | Boleh lintas bidang | Tidak diperbolehkan |
| Kabid | Boleh lintas bidang | Hanya bidang yang sama | Hanya bidang yang sama |
| Staff | Tidak diperbolehkan | Hanya bidang yang sama | Hanya bidang yang sama |

Ketentuan tambahan:

1. Penilai dan target harus aktif serta memiliki peran yang sah pada level 1-3.
2. Penilaian diri sendiri dan penilaian terhadap admin selalu ditolak.
3. Selisih level jabatan maksimal satu.
4. Hubungan Kabid/staff harus memiliki bidang yang terisi dan sama.
5. Hak hubungan jabatan saja belum cukup: pasangan harus tercatat sebagai tugas pada periode yang sedang berlangsung.
6. Jika tidak ada periode berlangsung atau pasangan tidak ditugaskan, formulir tidak dapat dibuka atau dikirim.

Matriks ini mendokumentasikan aturan implementasi, bukan pengesahan kebijakan organisasi. Aturan resminya tetap perlu dikonfirmasi kepada instansi.

## 4. Kebutuhan Fungsional

### FR-01. Autentikasi dan Status Akun

- Pengguna login dengan email dan password.
- Login berhasil memperbarui ID sesi; logout menghapus autentikasi dan menginvalidasi sesi.
- Akun nonaktif tidak dapat login.
- Jika akun yang sudah login kemudian dinonaktifkan, akses berikutnya ke halaman terproteksi mengakhiri sesi dan mengarahkan pengguna ke login.
- Halaman admin dibatasi berdasarkan peran, termasuk endpoint perubahan data dan ekspor.

### FR-02. Profil Pribadi dan Profil Pegawai

Pemilik akun dapat mengubah:

- Nama panggilan, maksimal 60 karakter.
- Nomor telepon, 8-25 karakter jika diisi, dengan karakter nomor yang diperbolehkan.
- Bio singkat, maksimal 500 karakter.
- Foto profil JPG, JPEG, PNG, atau WebP, maksimal 2 MB dan 4096 x 4096 piksel.
- Email login yang unik.
- Password baru, minimal 8 dan maksimal 128 karakter, dengan konfirmasi.

Perubahan email/password oleh pemilik akun meminta password saat ini. Password tidak ditampilkan kembali pada formulir. Nama utama, jabatan, dan bidang dikelola melalui manajemen pegawai oleh admin.

Profil dapat dibuka oleh pemilik akun, admin, atau pegawai yang memenuhi aturan hubungan penilaian. Foto mengikuti otorisasi yang sama. Pada halaman profil, email dan nomor telepon hanya tampil kepada pemilik akun; admin tetap dapat melihat dan mengubah email melalui manajemen pegawai.

Foto disimpan pada penyimpanan privat dan disajikan melalui endpoint terautentikasi. Foto lama dihapus setelah penggantian berhasil; pemilik akun dapat menghapus foto profilnya.

### FR-03. Manajemen Pegawai

Admin dapat:

- Mencari pegawai berdasarkan nama atau email.
- Memfilter berdasarkan bidang dan status aktif/nonaktif.
- Menambah akun dengan nama, email, password, jabatan, dan bidang.
- Mengubah nama, email, jabatan, bidang, status akun, serta password jika diperlukan.
- Menampilkan daftar dengan pagination.

Aturan:

1. Email harus unik.
2. Kabid dan staff wajib memiliki bidang. Admin dan Kadis menggunakan cakupan lintas bidang.
3. Admin tidak dapat menonaktifkan atau menurunkan peran akunnya sendiri.
4. Jabatan/bidang peserta tidak dapat diubah selama ada periode berstatus `open` yang melibatkan pegawai tersebut.
5. Nama dan status aktif masih dapat diubah; riwayat menggunakan snapshot untuk menjaga konteks penilaian.
6. Penonaktifan tidak menghapus akun, laporan, atau tugas lama. Tidak tersedia tombol hapus permanen akun.

Data awal menyediakan empat bidang: E-Government, Statistik, Komunikasi Publik, serta Persandian dan Keamanan Informasi. Seeder menyediakan satu admin, satu Kadis, satu Kabid dan lima staff per bidang, sehingga total data demo adalah 26 akun. Jumlah ini bukan batas kapasitas sistem.

### FR-04. Periode Penilaian dan Peserta

Admin membuat periode dengan nama maksimal 120 karakter, tanggal mulai, tanggal selesai, dan minimal dua peserta yang berbeda. Peserta harus merupakan akun aktif dengan peran Kadis, Kabid, atau staff. Tanggal selesai tidak boleh mendahului tanggal mulai.

| Status teknis | Label tampilan | Perubahan yang tersedia |
| --- | --- | --- |
| `draft` | Draft | Ubah nama/jadwal/peserta; buka menjadi `open`. |
| `open` | Dibuka | Tutup menjadi `closed`. |
| `closed` | Ditutup | Buka kembali menjadi `open` jika memenuhi syarat; arsipkan menjadi `archived`. |
| `archived` | Diarsipkan | Tidak dapat dibuka kembali atau diubah melalui website. |

Aturan periode:

1. Hanya satu periode dapat berstatus `open` pada satu waktu.
2. Periode berlangsung jika statusnya `open` dan tanggal WIB berada di antara tanggal mulai dan selesai, termasuk tanggal selesai.
3. Periode dengan tanggal mulai di masa depan dapat dibuka, tetapi pengisian baru tersedia saat tanggal mulai tercapai.
4. Setelah tanggal selesai berlalu, pengisian ditolak meskipun status masih `open`. Perubahan status penutupan dilakukan oleh admin; belum ada penutupan otomatis.
5. Periode yang tanggal selesainya sudah berlalu tidak dapat dibuka atau dibuka kembali.
6. Saat pertama kali dibuka, sistem membentuk tugas untuk seluruh pasangan peserta yang memenuhi matriks pada bagian 3.
7. Pembukaan ditolak jika konfigurasi tidak berisi tepat 10 aspek atau tidak menghasilkan pasangan tugas yang sah.
8. Nama dan bidang disalin ke tugas saat pembukaan. Membuka kembali periode tertutup memakai tugas yang sudah ada; hak penilaian tetap diperiksa berdasarkan kondisi akun saat pengisian. Perubahan jabatan/bidang selama periode ditutup dapat membuat sebagian tugas lama tidak lagi dapat diisi.
9. Nama, jadwal, dan daftar peserta hanya dapat diedit selama draft.
10. Pemilihan peserta tidak berarti semua peserta pasti memiliki tugas; hubungan pasangan tetap mengikuti matriks.

### FR-05. Formulir Penilaian

Sepuluh aspek awal:

| No. | Aspek |
| --- | --- |
| 1 | Kedisiplinan |
| 2 | Tanggung Jawab |
| 3 | Kerjasama |
| 4 | Komunikasi |
| 5 | Inisiatif |
| 6 | Kejujuran |
| 7 | Etika |
| 8 | Kualitas Kerja |
| 9 | Adaptasi |
| 10 | Kepemimpinan |

Ketentuan pengisian:

- Semua 10 aspek harus dijawab dengan bilangan bulat 1-10.
- ID aspek harus tepat sesuai konfigurasi; aspek hilang, asing, tambahan, atau skor di luar rentang ditolak.
- Rekomendasi kenaikan jabatan wajib dipilih sebagai Ya atau Tidak.
- Form memuat ID periode. Form lama tidak dapat dialihkan ke periode baru.
- Setiap pasangan penilai-target hanya dapat mengirim satu laporan per periode; pasangan yang sama dapat menilai lagi pada periode berbeda.
- Penyimpanan laporan dan rincian aspek berlangsung dalam satu transaksi. Jika penyimpanan rincian gagal, laporan tidak disimpan sebagian.
- Status periode dan hak penilaian diperiksa kembali saat penyimpanan. Pembatasan unik database menangani pengiriman ganda, termasuk pengiriman bersamaan.
- Form menampilkan nama, jabatan, bidang, dan tautan profil target. Setelah pengiriman berhasil, tugas ditandai selesai.

### FR-06. Dashboard dan Navigasi

- Dashboard admin menampilkan identitas instansi, filter periode/bidang, statistik laporan, progres periode, dan penilaian terbaru.
- Dashboard pegawai menampilkan periode berlangsung, tenggat, jumlah target yang dapat dinilai, target selesai/belum selesai, dan pengingat jika ada.
- Jika tidak ada periode berlangsung, dashboard pegawai menampilkan keadaan kosong yang sesuai.
- Sidebar mengarah ke halaman dengan URL terpisah, menandai menu aktif, dan tersedia sebagai navigasi yang dapat dibuka pada layar kecil.
- Logo Diskominfo yang sudah disimpan tetap ditampilkan di dashboard admin dan pegawai. Penggantian logo dilakukan melalui project; tidak ada endpoint unggah/hapus logo pada website.

### FR-07. Monitoring dan Pengingat

- Admin memilih periode dan memfilter tugas berdasarkan nama atau status selesai/belum selesai.
- Progres dihitung berdasarkan pasangan tugas, bukan jumlah akun:

```text
Persentase penyelesaian = jumlah tugas selesai / jumlah seluruh tugas x 100
```

- Tugas selesai jika laporan untuk pasangan dan periode tersebut sudah tersimpan. Ini berbeda dari validitas laporan untuk perhitungan agregat.
- Progres per bidang dikelompokkan berdasarkan snapshot bidang penilai. Penilai tanpa bidang masuk kelompok lintas bidang.
- Tugas yang melibatkan akun nonaktif tetap tampil, dengan penanda akun nonaktif.
- Admin dapat memperbarui pengingat untuk tugas tertunda selama periode berlangsung jika penilai dan target masih aktif.
- Pengingat beserta jumlah tugas tertunda ditampilkan di dashboard penilai. Pengingat ini merupakan fitur di dalam aplikasi, bukan pengiriman pesan eksternal.

### FR-08. Perhitungan Nilai Sementara

Perhitungan berlaku per pegawai dan per periode. Hanya laporan valid yang dimasukkan. Laporan tidak lengkap, aspek ganda/tidak sesuai, atau skor di luar rentang dikecualikan dan jumlah pengecualiannya ditampilkan.

Jika `n` adalah jumlah laporan valid:

```text
Rata-rata pegawai (1-10) = jumlah skor seluruh laporan valid / (n x 10)
Nilai sementara (10-100) = rata-rata sebelum pembulatan x 10
Rata-rata aspek = jumlah skor aspek tersebut pada laporan valid / n
```

Seluruh aspek dan penilai memiliki bobot sama. Rata-rata dan nilai sementara dibulatkan masing-masing setelah perhitungan. Jika tidak ada laporan valid, nilai ditampilkan sebagai tidak tersedia, bukan nol.

Contoh: dua laporan masing-masing memberi skor 6 dan 8 pada seluruh aspek. Rata-rata pegawai adalah 7 dan nilai sementaranya 70. Kedua laporan tetap dihitung; batas rendah hanya memengaruhi statistik eksplorasi.

Jumlah rekomendasi Ya/Tidak dihitung dari laporan valid dan disajikan terpisah dari skor. Istilah `final_score` pada kode/keluaran perhitungan tetap berarti nilai sementara dalam konteks produk.

### FR-09. Visualisasi dan Batas Skor

**Sebaran jawaban per pertanyaan**

- Sumbu X adalah skor 1-10; sumbu Y adalah aspek.
- Luas bubble sebanding dengan jumlah jawaban pada skor yang sama.
- Filter menyediakan seluruh pegawai atau satu pegawai dalam data periode/bidang yang dipilih.
- Tabel distribusi memuat frekuensi skor, jumlah jawaban, rata-rata aspek, dan persentase jawaban di bawah 6.

| Rentang skor jawaban | Warna | Label sementara |
| --- | --- | --- |
| 1-5 | Merah | Di bawah batas |
| 6-7 | Kuning | Menengah |
| 8-10 | Hijau | Tinggi |

Warna ini juga digunakan pada pilihan skor formulir. Batas warna tetap 6 dan 8.

**Sebaran penilaian per pegawai**

- Sumbu X adalah jumlah laporan/penilai valid; sumbu Y adalah rata-rata pegawai.
- Luas bubble sebanding dengan jumlah laporan yang rata-ratanya di bawah batas eksplorasi.
- Batas default adalah `< 6/10`, dengan kontrol eksplorasi 1-10 dan langkah 0,5 pada antarmuka.
- Laporan tepat pada batas tidak dihitung sebagai laporan rendah.
- Bubble dengan laporan rendah berwarna merah; tanpa laporan rendah ditampilkan sebagai lingkaran kosong.
- Peringkat menampilkan maksimal lima pegawai dengan jumlah laporan rendah terbanyak, disertai persentasenya.
- Klik bubble atau nama pada peringkat membuka rekap pegawai terkait dengan periode, bidang, dan batas eksplorasi yang dipilih.

Perubahan batas eksplorasi tidak mengubah skor sumber, bobot, batas warna per pertanyaan, atau keputusan jabatan. Statistik jawaban rendah per pertanyaan berbeda dari statistik rata-rata laporan rendah.

### FR-10. Rekap, Laporan Individual, dan Riwayat

- Rekap dan laporan individual berada pada satu halaman Rekap & Laporan tanpa tab/switch tampilan. Satu baris utama mewakili pegawai; rincian pegawai memuat ringkasan per aspek dan laporan para penilai. Setiap laporan dapat dibuka untuk melihat jawaban per aspek.
- Filter berlaku sekaligus pada rekap dan laporan pendukungnya. Laporan tidak valid tetap dapat ditelusuri di kelompok pegawai terkait, tetapi dikecualikan dari perhitungan. Tautan lama laporan mengarah ke halaman gabungan dengan scope akses tetap diperiksa.

**Rekap agregat**

- Satu baris per pegawai yang memiliki laporan pada periode/bidang terpilih, termasuk pegawai yang semua laporannya dikecualikan.
- Menampilkan jumlah penilai valid, rata-rata, nilai sementara, laporan di bawah batas, rekomendasi Ya/Tidak, dan rincian rata-rata per aspek.
- Pegawai tanpa laporan belum dimunculkan sebagai baris nilai; status tugasnya tersedia di monitoring.

**Laporan individual**

- Menampilkan tanggal, snapshot nama penilai dan target, total skor, rekomendasi Ya/Tidak, dan rincian per aspek.
- Laporan individual dapat tetap terlihat meskipun dikecualikan dari rekap agregat.
- Tampilan laporan menunjukkan rata-rata pada skala versi instrumen; warna kategori mengikuti batas rendah/menengah/tinggi versi tersebut. Laporan tidak valid diberi status netral. Kategori bersifat sementara dan bukan indikator kelayakan promosi.

**Riwayat antarperiode**

- Admin memilih pegawai dan melihat grafik nilai sementara, jumlah penilai valid, snapshot nama, serta perubahan nilai antarperiode.
- Riwayat mencakup periode non-draft yang memiliki laporan untuk pegawai tersebut, termasuk periode yang masih dibuka.
- Laporan terkait pegawai nonaktif atau pegawai yang kemudian berganti peran tetap dapat ditelusuri.
- Perbandingan perlu mempertimbangkan perubahan jumlah dan komposisi penilai; belum ada normalisasi berdasarkan kelompok penilai.

Filter bidang pada rekap/laporan/visualisasi mengacu pada snapshot bidang pegawai yang dinilai. Tanpa pemilihan periode, sistem memakai periode berlangsung jika ada, atau periode non-draft terbaru berdasarkan ID.

### FR-11. Ekspor dan Cetak

- Ekspor dilakukan dari rekap admin dan mengikuti filter periode serta bidang.
- CSV menggunakan UTF-8 dengan BOM dan dapat dibuka di Excel.
- CSV memuat periode, nama, bidang, jumlah penilai valid, laporan dikecualikan, rata-rata, nilai sementara, rekomendasi Ya/Tidak, serta rata-rata setiap aspek.
- Teks data yang dapat diperlakukan sebagai formula spreadsheet diberi pengaman.
- Halaman cetak memuat nama instansi, periode, bidang, waktu cetak WIB, ringkasan nilai, dan penjelasan bahwa rumus masih sementara.
- Pengguna memilih cetak atau simpan PDF melalui dialog browser. Keluaran cetak berupa rekap ringkas, bukan seluruh tabel aspek yang tersedia pada CSV.
- Format workbook Excel dan file PDF yang dihasilkan langsung oleh server belum tersedia.

### FR-12. Migrasi Data Historis

- Laporan sebelum fitur periode ditempatkan pada `Arsip Penilaian Awal` dengan `is_legacy = true` dan status `archived`.
- ID laporan, tanggal, rekomendasi, dan rincian skor dipertahankan.
- Snapshot nama/bidang arsip awal diambil dari data akun pada saat migrasi; bukan bukti struktur organisasi pada tanggal laporan lama.
- Arsip awal tidak memiliki daftar tugas historis. Sistem tidak merekonstruksi atau mengarang persentase penyelesaian arsip.
- Tidak ada periode baru yang dibuka otomatis setelah migrasi.

## 5. Alur Penggunaan Utama

### 5.1 Admin

1. Memeriksa akun, jabatan, bidang, dan status aktif.
2. Membuat draft periode dengan jadwal dan peserta.
3. Membuka periode; sistem memvalidasi konfigurasi dan membentuk tugas.
4. Memantau penyelesaian serta memperbarui pengingat jika diperlukan.
5. Membaca rekap, laporan, dan visualisasi pada periode/bidang yang dipilih.
6. Menutup periode; dapat membuka kembali jika belum kedaluwarsa.
7. Mengarsipkan periode tertutup dan mengakses riwayat atau ekspor.

### 5.2 Penilai

1. Login dengan akun aktif.
2. Membuka dashboard dan daftar target pada periode berlangsung.
3. Membuka profil atau formulir target yang ditugaskan.
4. Mengisi 10 skor dan rekomendasi.
5. Mengirim formulir dan melihat status tugas selesai.

## 6. Peta Halaman

| Halaman / URL | Pengguna | Fungsi |
| --- | --- | --- |
| `/` | Publik | Pada baseline, mengarahkan ke login; pada target FR-19 menjadi landing page. |
| `/login` | Pengguna belum login | Autentikasi. |
| `/dashboard` | Semua akun aktif | Ringkasan sesuai peran. |
| `/profile` | Semua akun aktif | Pengaturan profil sendiri. |
| `/employees/{user}/profile` | Akun yang berhak | Profil pegawai. |
| `/assessments` | Kadis, Kabid, staff | Daftar target periode berlangsung. |
| `/assessment/{target}` | Penilai yang ditugaskan | Formulir penilaian. |
| `/admin/employees` | Admin | Manajemen pegawai. |
| `/admin/periods` | Admin | Periode dan peserta. |
| `/admin/monitoring` | Admin | Progres dan pengingat. |
| `/admin/visualizations` | Admin | Bubble chart dan eksplorasi. |
| `/admin/summary` | Admin | Rekap dan akses ekspor. |
| `/admin/reports` | Admin | Laporan individual. |
| `/admin/history` | Admin | Riwayat antarperiode pada baseline; halaman ini dinonaktifkan sementara pada target FR-24. |
| `/admin/summary/export` | Admin | CSV atau halaman cetak berdasarkan parameter format. |

Endpoint foto dan logo merupakan endpoint pembacaan terautentikasi, bukan halaman pengelolaan identitas organisasi. Rincian metode HTTP dan endpoint perubahan data mengacu pada [routes/web.php](routes/web.php).

## 7. Arsitektur dan Model Data

### 7.1 Teknologi

- Laravel 11; kebutuhan minimum PHP pada Composer adalah 8.2, dengan PHP 8.3 digunakan dan direkomendasikan untuk lingkungan lokal project.
- Blade, Bootstrap 5, Bootstrap Icons, CSS/JavaScript, Vite, dan Chart.js.
- MySQL untuk lingkungan lokal yang telah digunakan; SQLite untuk pengujian terisolasi. Konfigurasi database lainnya mengikuti dukungan Laravel, tetapi validasinya perlu dilakukan pada lingkungan yang dipilih.
- Penyimpanan privat untuk foto dan logo; file disajikan melalui controller.
- Sebagian aset antarmuka memakai CDN/layanan font eksternal. Ketersediaan penuh secara offline belum menjadi jaminan implementasi.

### 7.2 Entitas Bisnis

| Entitas | Kolom / relasi utama | Keterangan |
| --- | --- | --- |
| `users` | `name`, `email`, `password`, `role_id`, `department_id`, `is_active`, `nickname`, `phone`, `bio`, `photo_path` | Akun dan profil. NIP serta `supervisor_id` belum tersedia. |
| `roles` | `name`, `level` | Admin 0, Kadis 1, Kabid 2, staff 3. |
| `departments` | `name` | Konfigurasi bidang. |
| `aspects` | `name`, `description` | Konfigurasi 10 aspek. |
| `assessment_periods` | `name`, `starts_on`, `ends_on`, `status`, `is_legacy` | Jadwal dan siklus periode. |
| `assessment_period_user` | `assessment_period_id`, `user_id` | Daftar peserta; pasangan kolom menjadi primary key. |
| `assessment_tasks` | Periode, penilai, target, snapshot nama/bidang, `reminded_at` | Matriks tugas yang dibentuk saat pembukaan. |
| `assessments` | Periode, penilai, target, `recommendation_status`, snapshot nama/bidang, waktu pengiriman | Laporan utama. |
| `assessment_details` | `assessment_id`, `aspect_id`, `score` | Skor setiap aspek. |
| `organization_settings` | `logo_path` | Lokasi logo tersimpan; tidak memiliki fitur edit melalui website. |

Tabel autentikasi, sesi, cache, dan antrean merupakan tabel pendukung, bukan modul bisnis tambahan.

Relasi utama: periode memiliki peserta, tugas, dan laporan; laporan memiliki rincian aspek; akun memiliki peran dan bidang. Nilai agregat dihitung oleh layanan saat dibaca, bukan disimpan sebagai keputusan final pada akun.

### 7.3 Integritas Data dan Snapshot

- Tugas dan laporan memiliki pembatasan unik `(assessment_period_id, evaluator_id, evaluatee_id)`.
- Pembukaan/perubahan periode dan pengiriman laporan menggunakan transaksi serta penguncian yang sesuai.
- Snapshot nama dan bidang tugas disalin ke laporan ketika pengiriman berhasil.
- Riwayat tetap menggunakan ID akun yang sama meskipun nama, bidang, atau status berubah.
- Snapshot nama/deskripsi aspek dan versi rumus per periode belum tersedia. Agregasi masih mengacu pada konfigurasi aspek saat ini; perubahan konfigurasi tersebut perlu dirancang sebelum didukung sebagai fitur admin.

## 8. Kebutuhan Non-Fungsional dan Batas Verifikasi

| Area | Ketentuan implementasi / penerimaan |
| --- | --- |
| Otorisasi | Semua halaman bisnis membutuhkan autentikasi dan akun aktif. Fitur admin serta profil/foto memerlukan hak akses yang sesuai. |
| Keamanan data | Password disimpan menggunakan hashing Laravel; formulir perubahan data memakai CSRF; teks tampilan di-escape; unggahan foto divalidasi. |
| Keamanan sesi | ID sesi diperbarui saat login/perubahan akun; akun nonaktif diputus pada permintaan berikutnya. Perubahan password admin merotasi remember token dan membersihkan sesi lain jika memakai session driver database. |
| Pembatasan permintaan | Perubahan email/password pribadi dibatasi enam permintaan per menit. Rate limit khusus login belum didefinisikan pada route saat ini. |
| Integritas | Pengiriman gagal tidak meninggalkan rincian parsial. Pengiriman ganda tidak menambah laporan untuk pasangan/periode yang sama. |
| Privasi | Hasil agregat, identitas penilai, dan ekspor tersedia bagi admin; akses profil/foto dibatasi. Belum ada mekanisme anonimisasi laporan. |
| Responsivitas | Navigasi dapat dipakai di desktop dan layar kecil; tabel lebar memiliki scrolling lokal; kontrol utama memakai label. |
| Ketersediaan data | Tampilan menyediakan keadaan kosong untuk periode/tugas/hasil yang belum tersedia. Laporan invalid tidak diperlakukan sebagai nilai nol. |
| Performa | Daftar pegawai dan periode memiliki pagination; kapasitas maksimum dan target waktu respons belum ditetapkan atau diuji sebagai SLA. |
| Operasional | Pengujian memakai database terisolasi. HTTPS, konfigurasi produksi, jadwal backup, retensi, dan pemulihan data perlu ditetapkan untuk lingkungan penerapan. |

Keberadaan tabel reset password, antrean, atau sesi tidak berarti fitur lupa password, notifikasi eksternal, atau audit log sudah tersedia.

## 9. Kriteria Penerimaan dan Ketertelusuran

| ID | Skenario | Hasil yang diharapkan | Acuan pengujian |
| --- | --- | --- | --- |
| AC-01 | Tamu/non-admin meminta fitur admin | Akses ditolak atau diarahkan ke login sesuai status autentikasi. | `AdminWorkflowTest`, `AssessmentTest` |
| AC-02 | Akun nonaktif login atau melanjutkan sesi | Tidak dapat mengakses fitur bisnis. | `AdminWorkflowTest` |
| AC-03 | Admin mengubah bidang/jabatan peserta periode dibuka atau menonaktifkan akun sendiri | Perubahan ditolak dengan pesan validasi. | `AdminWorkflowTest` |
| AC-04 | Periode memiliki peserta/tanggal tidak sah atau periode lain masih dibuka | Penyimpanan/pembukaan yang tidak sah ditolak. | `AdminWorkflowTest` |
| AC-05 | Penilai menilai diri sendiri, admin, beda bidang yang dilarang, atau tidak ditugaskan | Form dan pengiriman ditolak. | `AssessmentTest`, `AdminWorkflowTest` |
| AC-06 | Form lama dikirim setelah periode ditutup atau periode baru dibuka | Tidak tersimpan pada periode baru. | `AdminWorkflowTest` |
| AC-07 | Skor tidak lengkap/tidak sah atau rincian gagal disimpan | Tidak ada laporan parsial. | `AssessmentTest` |
| AC-08 | Pasangan yang sama mengirim ulang pada satu periode, kemudian menilai pada periode baru | Duplikat ditolak; laporan periode berbeda dapat tersimpan. | `AssessmentTest`, `AdminWorkflowTest` |
| AC-09 | Data agregat memiliki laporan invalid | Laporan dikecualikan; pembulatan dan rata-rata sesuai rumus sementara. | `AssessmentTest` |
| AC-10 | Skor tepat 6 atau 8; jumlah laporan rendah berubah | Batas warna/hitungan dan luas bubble sesuai definisi. | `dashboard-metrics.test.mjs` |
| AC-11 | Pengingat diperbarui dan nama/bidang kemudian berubah | Pengingat tampil untuk tugas tertunda; konteks riwayat tetap menggunakan snapshot. | `AdminWorkflowTest` |
| AC-12 | Ekspor memakai filter dan teks yang menyerupai formula | CSV/halaman cetak mengikuti filter; teks CSV diamankan. | `AdminWorkflowTest` |
| AC-13 | Unggahan invalid atau profil diakses akun yang tidak berhak | Unggahan/akses ditolak; penggantian foto membersihkan file lama. | `ProfileTest` |
| AC-14 | Migrasi periode dijalankan terhadap laporan lama | ID, rincian skor, dan data akun dipertahankan dalam arsip awal. | `PeriodMigrationTest` |
| AC-15 | Pengguna mencoba mengubah logo melalui fitur lama | Endpoint penggantian tidak tersedia; logo tersimpan tetap dapat ditampilkan. | `ProfileTest` |

Acuan implementasi:

- [Aturan akses akun](app/Models/User.php).
- [Alur periode](app/Services/PeriodWorkflow.php).
- [Pengisian, filter laporan, riwayat, dan ekspor](app/Http/Controllers/AssessmentController.php).
- [Perhitungan agregat](app/Services/AssessmentCalculator.php).
- [Metrik grafik](resources/js/dashboard-metrics.js).
- [Pengujian fitur](tests/Feature/) dan [pengujian metrik JavaScript](tests/js/dashboard-metrics.test.mjs).
- [Panduan instalasi dan operasi lokal](README.md).

Kriteria ini merujuk pada kode dan pengujian yang tersedia. Peninjauan dokumen tidak menggantikan UAT instansi, uji beban, atau pemeriksaan lingkungan produksi.

## 10. Implementasi BKPSDM, Multi-OPD, dan Landing Page

Status kebutuhan FR-13 sampai FR-24: **diimplementasikan**. Ketentuan ini menggantikan batasan satu OPD, Admin pengelola lokal, tepat 10 pertanyaan, serta skala tetap 1-10. Detail operasional implementasi dicatat pada bagian 10.8; rumus resmi dan kebijakan instansi tetap menunggu konfirmasi.

### 10.1 Struktur Organisasi

Hierarki organisasi yang digunakan:

```text
Pengelolaan pusat: Super Admin BKPSDM
|
+-- Unit kerja / OPD: DISKOMINFOSTANDI
|   +-- Subunit: Bidang E-Government
|   +-- Subunit: Bidang Statistik
|   +-- Subunit: Bidang Komunikasi Publik
|   +-- Subunit: Bidang Persandian dan Keamanan Informasi
|
+-- Unit kerja / OPD: Disdik
    +-- Subunit yang ditetapkan untuk Disdik
```

BKPSDM adalah konteks pengelolaan pusat; kedudukannya pada diagram tidak berarti setiap OPD menjadi subunit dari OPD BKPSDM. Setiap subunit memiliki tepat satu unit kerja induk. Nama dan susunan subunit suatu OPD tidak harus sama dengan DISKOMINFOSTANDI.

Pegawai terhubung ke unit kerja dan, jika jabatannya memerlukan, ke subunit. Kepala perangkat daerah menggunakan cakupan unit kerja; Kabid/pimpinan subunit dan staff menggunakan subunit yang ditetapkan. Penyebutan Kadis/Kabid pada baseline dapat disesuaikan dengan sebutan jabatan OPD, tanpa mengubah aturan penilaian yang telah disetujui.

### 10.2 Peran dan Matriks Hak Akses Target

| Peran | Cakupan | Kewenangan target |
| --- | --- | --- |
| Super Admin BKPSDM | Seluruh OPD yang dikelola sistem | Mengelola unit/subunit, penugasan Admin OPD, akun dan keanggotaan pegawai, instrumen, skala, penerapan instrumen, serta periode. Memantau hasil lintas OPD. |
| Admin Perangkat Daerah | Satu OPD yang ditetapkan pada akunnya | Membaca dashboard, progres, visualisasi, rekap, laporan, dan ekspor monitoring untuk OPD sendiri. Halaman riwayat sementara nonaktif. |
| Pimpinan unit/subunit dan staff sebagai penilai | OPD dan tugas yang ditetapkan | Mengisi penilaian berdasarkan versi instrumen periode serta mengelola profil sendiri. |

| Aktivitas | Super Admin BKPSDM | Admin OPD | Penilai |
| --- | --- | --- | --- |
| Menambah/mengubah/menonaktifkan unit dan subunit | Ya | Tidak | Tidak |
| Membuat/menugaskan akun Admin OPD | Ya | Tidak | Tidak |
| Mengelola akun, jabatan, status, dan keanggotaan pegawai | Ya | Tidak | Tidak |
| Mengimpor data pegawai dari Excel | Ya | Tidak | Tidak |
| Mengubah instrumen dan skala penilaian | Ya | Tidak | Tidak |
| Menentukan instrumen yang diterapkan pada OPD/periode | Ya | Tidak | Tidak |
| Membuat periode, memilih peserta, membuka/menutup/mengarsipkan | Ya | Tidak | Tidak |
| Memperbarui pengingat penilaian | Ya, pada periode yang dikelola | Tidak | Tidak |
| Melihat monitoring dan hasil | Lintas OPD, dengan filter | OPD sendiri | Belum menjadi akses hasil pribadi pada rancangan ini |
| Membuka halaman Riwayat Penilaian | Sementara nonaktif | Sementara nonaktif | Tidak tersedia |
| Membaca/mengekspor laporan monitoring | Lintas OPD, dengan filter | OPD sendiri | Tidak |
| Mengisi penilaian | Tidak melalui peran administratif ini | Tidak melalui peran administratif ini | Sesuai tugas periode |
| Mengubah profil pribadi/email/password sendiri | Ya | Ya | Ya |

Ketentuan:

1. Admin OPD bersifat **monitoring/read-only** untuk data operasional. Admin OPD tidak boleh mengubah data pegawai, peserta, periode, instrumen, skala, atau struktur organisasi, termasuk melalui permintaan langsung ke endpoint.
2. Filter, pembacaan rincian, dan ekspor dalam cakupan OPD merupakan aktivitas monitoring. Pengaturan profil pribadi bukan kustomisasi sistem dan tetap tersedia bagi pemilik akun.
3. Peran administratif dan jenjang jabatan penilaian harus dibedakan. Penambahan Super Admin tidak boleh membuatnya otomatis menjadi penilai berdasarkan selisih angka level.
4. Kode konseptual peran baru adalah `super_admin` dan `opd_admin`; mapping database dan migrasi level lama ditentukan pada desain implementasi.
5. Pengelolaan akun, peserta, periode, dan pengingat oleh BKPSDM merupakan rancangan operasional awal karena Admin OPD hanya memiliki akses monitoring. Delegasi penulisan data kepada Admin OPD tidak termasuk cakupan yang disepakati.

### FR-13. Manajemen Perangkat Daerah dan Subunit Kerja

Super Admin BKPSDM dapat:

- Menambah unit kerja/OPD dengan kode, nama, dan status aktif/nonaktif.
- Menambah subunit dengan kode, nama, unit kerja induk, dan status aktif/nonaktif.
- Memperbarui metadata organisasi serta menentukan OPD yang menggunakan sistem.
- Menetapkan akun Admin OPD dan mengaitkan pegawai dengan OPD/subunit yang sesuai.

Aturan:

1. Kode OPD unik dalam sistem; kode subunit unik dalam OPD induknya.
2. Subunit yang dipilih untuk pegawai harus merupakan anak dari OPD pegawai tersebut.
3. Subunit dengan nama sama pada dua OPD tetap merupakan entitas berbeda.
4. OPD/subunit nonaktif tidak menerima penugasan atau pembukaan periode baru. Penonaktifan unit dengan periode terbuka memerlukan penyelesaian/penutupan periode terlebih dahulu.
5. Struktur yang sudah dipakai pada laporan tidak dihapus permanen melalui fitur administrasi; riwayat dipertahankan.
6. Pemindahan pegawai ke OPD lain tidak memindahkan kepemilikan laporan lama. Subunit yang sudah memiliki riwayat tidak dapat dipindahkan begitu saja ke OPD lain.

### FR-14. Manajemen Instrumen Penilaian

Super Admin BKPSDM dapat membuat instrumen, mengubah draft, menambah/mengubah/mengurutkan pertanyaan, serta menerbitkan atau menonaktifkan versi untuk pemakaian baru.

Setiap instrumen sekurangnya memuat kode, nama, deskripsi/petunjuk, daftar pertanyaan, skala penilaian, dan status versi. Setiap pertanyaan memiliki identitas, teks pertanyaan, serta urutan; deskripsi/aspek dapat ditambahkan untuk menjelaskan perilaku yang dinilai.

Ketentuan:

1. Jumlah pertanyaan tidak lagi harus 10. Instrumen yang digunakan harus memiliki minimal satu pertanyaan penilaian dan urutan yang jelas.
2. Cakupan awal tetap pertanyaan dengan jawaban skor numerik. Pertanyaan esai atau jenis respons lain bukan bagian dari perubahan yang telah ditentukan ini.
3. Instrumen dapat digunakan ulang pada beberapa OPD atau ditetapkan khusus untuk OPD tertentu oleh BKPSDM.
4. Instrumen yang diterapkan dipilih untuk setiap periode OPD. Daftar instrumen yang tersedia tidak otomatis menjadi instrumen periode berlangsung.
5. Draft dapat diedit. Konfigurasi yang sudah dikunci untuk periode tidak dapat diubah langsung; perubahan dibuat sebagai versi baru.
6. Pertanyaan yang sudah digunakan tetap tersedia pada versi historis meskipun dihapus dari draft berikutnya atau instrumen dinonaktifkan untuk pemakaian baru.
7. Admin OPD dapat membaca instrumen yang digunakan pada periode OPD-nya, tetapi tidak mengubah pertanyaan atau penerapannya.

### FR-15. Manajemen Skala Penilaian

Super Admin BKPSDM menentukan batas minimum dan maksimum skala untuk versi instrumen. Contoh rentang yang dapat dipilih adalah 1-5, 1-10, atau 0-4; contoh ini tidak menjadi batas pilihan produk.

Ketentuan skala:

1. Minimum harus lebih kecil dari maksimum. Skala harus menghasilkan setidaknya dua pilihan nilai yang sah.
2. Langkah nilai menentukan pilihan skor yang tersedia. Rancangan awal menggunakan langkah 1 untuk skor bilangan bulat; dukungan langkah desimal perlu ditetapkan sebelum implementasi.
3. Label makna setiap nilai dapat disertakan pada instrumen untuk memberi acuan yang konsisten bagi penilai.
4. Formulir, validasi server, rincian laporan, sumbu grafik, dan ekspor mengikuti skala versi periode. Tidak ada validasi atau tampilan tetap 1-10 pada alur baru.
5. Jika label kategori, batas rendah, atau warna digunakan, nilainya harus sesuai rentang versi instrumen. Konfigurasi kategori dikelola BKPSDM; Admin OPD tidak mengubah kategori resmi.
6. Filter atau batas eksplorasi monitoring, jika tetap tersedia, hanya memengaruhi tampilan dalam rentang yang sah; perubahan eksplorasi bukan perubahan konfigurasi instrumen.
7. Mengubah rentang pada versi baru tidak mengubah skor maupun kategori historis periode sebelumnya.

### FR-16. Penerapan Instrumen dan Periode per OPD

1. Setiap periode memiliki tepat satu OPD dan satu versi instrumen yang ditetapkan BKPSDM.
2. Peserta harus merupakan pegawai yang terdaftar pada OPD periode. Subunit peserta digunakan untuk membentuk hubungan penilaian sesuai kebijakan jabatan.
3. Aturan lintas bidang pada baseline menjadi lintas **subunit dalam OPD yang sama**. Penilaian lintas OPD tidak dibuka secara default, termasuk bagi Kadis/pimpinan OPD.
4. Rancangan target membatasi maksimal satu periode berstatus `open` **per OPD**, sehingga OPD berbeda dapat melaksanakan penilaian secara bersamaan.
5. Status `draft`, `open`, `closed`, dan `archived`, aturan tanggal WIB, serta pencegahan pengiriman ganda per pasangan/periode dipertahankan.
6. Saat periode pertama kali dibuka, versi instrumen, daftar pertanyaan, skala, kategori yang digunakan, serta konteks OPD/subunit dan jenjang jabatan peserta dikunci untuk periode tersebut.
7. Pembukaan tidak lagi mensyaratkan tepat 10 aspek; validasi mengikuti instrumen yang dipilih dan tetap memerlukan pasangan penilaian yang sah.
8. Laporan valid memiliki jawaban lengkap untuk daftar pertanyaan versi periode, dengan nilai dalam rentang dan langkah yang diizinkan.
9. Form lama harus ditolak jika periode/versi yang dikirim tidak sesuai tugas yang diizinkan. Form tidak boleh dialihkan ke OPD atau versi instrumen lain.
10. Pembukaan kembali menggunakan konfigurasi historis yang sama dan harus meninjau kembali kelayakan peserta/tugas bila struktur kepegawaian berubah selama penutupan.

### FR-17. Monitoring dan Isolasi Data per OPD

- BKPSDM memiliki dashboard lintas OPD dengan pilihan OPD, subunit, periode, dan versi instrumen yang relevan.
- Admin OPD memiliki dashboard lokal, progres per subunit, visualisasi, rekap, laporan individual, dan ekspor untuk OPD sendiri. Halaman Riwayat Penilaian sementara nonaktif sesuai FR-24.
- Ruang lingkup OPD ditentukan oleh penugasan akun yang terautentikasi dan diperiksa pada server. Mengganti parameter URL, ID laporan, ID pegawai, atau ID periode tidak memberikan akses OPD lain.
- Isolasi berlaku pada halaman, endpoint, hasil pencarian, daftar pilihan, statistik, data chart/JSON, ekspor, halaman cetak, serta akses profil/foto terkait.
- Nama/identitas OPD pada dashboard dan laporan mengikuti OPD yang sedang dipantau. Logo Diskominfo yang telah disimpan dipertahankan untuk DISKOMINFOSTANDI; pengaturan logo melalui website tetap di luar cakupan perubahan ini.
- Riwayat laporan dimiliki OPD pada saat penilaian. Admin OPD lama dapat membaca laporan historis OPD-nya, tetapi tidak otomatis berhak membuka profil aktif pegawai yang sudah pindah ke OPD lain.
- Perbandingan hasil lintas OPD atau versi harus menyertakan konteks instrumen, skala, dan komposisi penilai; skor mentah dengan rentang berbeda tidak boleh diperlakukan sebagai ukuran yang setara.

### 10.3 Perhitungan pada Instrumen Dinamis

Untuk instrumen dengan `m` pertanyaan berskala sama dan `n` laporan valid, rata-rata mentah sementara dengan bobot sama dapat dihitung sebagai:

```text
Rata-rata mentah = jumlah skor seluruh laporan valid / (n x m)
```

Rumus tersebut hanya menjelaskan rata-rata pada skala asal instrumen. Rumus baseline `rata-rata x 10` tidak otomatis berlaku pada rentang baru. Konversi ke skala 100, bobot, kategori resmi, dan ambang rekomendasi harus mengikuti ketentuan instansi, lalu dicatat sebagai konfigurasi/versi perhitungan periode.

Jika belum ada rumus konversi yang disetujui untuk suatu instrumen, laporan harus menampilkan skor/rata-rata pada skala asal beserta batas skalanya. Sistem tidak membuat nilai skala 100 dengan pengali tetap atau mengklaim kesetaraan antar-OPD tanpa dasar yang disepakati.

Rekomendasi Ya/Tidak tetap diperlakukan sebagai pendapat penilai, bukan keputusan promosi otomatis. Keberlakuan rekomendasi tersebut untuk instrumen/OPD lain perlu dikonfirmasi kepada BKPSDM.

### 10.4 Alur Target

**Super Admin BKPSDM**

1. Mendaftarkan OPD/unit kerja dan subunitnya.
2. Menetapkan Admin OPD dan keanggotaan pegawai.
3. Membuat versi instrumen, menentukan pertanyaan dan skala, kemudian menerbitkannya.
4. Membuat periode untuk OPD, memilih versi instrumen dan peserta.
5. Membuka periode sehingga konfigurasi dikunci dan tugas dibentuk.
6. Memantau pelaksanaan lintas OPD, mengelola pengingat, serta menutup/mengarsipkan periode.

**Admin Perangkat Daerah**

1. Login dengan penugasan OPD yang sah.
2. Membaca progres dan hasil OPD sendiri melalui halaman monitoring, visualisasi, rekap, dan laporan yang tersedia.
3. Memilih filter, membuka rincian, serta mengekspor laporan monitoring lokal.

**Penilai**

1. Membuka tugas dalam OPD dan periode yang ditetapkan.
2. Membaca petunjuk dan pilihan nilai dari versi instrumen yang digunakan.
3. Menjawab pertanyaan lalu mengirim laporan sesuai skala dan periode tersebut.

### 10.5 Rancangan Halaman Target

Halaman berikut telah tersedia sesuai cakupan peran. Route teknis dan langkah menjalankan aplikasi dicatat pada README.

| Kelompok | Halaman | Cakupan |
| --- | --- | --- |
| Publik | Landing Page (`/`) | Judul, pengantar sistem, dan akses ke login. |
| BKPSDM | Dashboard Lintas OPD | Ringkasan penerapan, progres, dan hasil per OPD. |
| BKPSDM | Manajemen Perangkat Daerah | Tambah/ubah/status unit kerja dan subunit. |
| BKPSDM | Manajemen Akun dan Penugasan OPD | Data/keanggotaan pegawai, input manual atau impor Excel, serta penugasan Admin OPD. |
| BKPSDM | Manajemen Instrumen | Pertanyaan, petunjuk, urutan, versi, dan status instrumen. |
| BKPSDM | Pengaturan Skala Instrumen | Minimum, maksimum, pilihan nilai, dan kategori yang digunakan. |
| BKPSDM | Periode dan Penerapan Instrumen | OPD, versi instrumen, peserta, jadwal, dan status. |
| BKPSDM | Monitoring, Hasil, dan Ekspor Lintas OPD | Pemantauan dengan pilihan OPD/subunit/periode. |
| Admin OPD | Dashboard dan Monitoring OPD | Progres lokal, filter, pilihan jumlah penilai per halaman, dan rincian target yang dapat dibuka per penilai. |
| Admin OPD | Visualisasi, Rekap, dan Laporan OPD | Pembacaan/ekspor hasil OPD sendiri. |
| BKPSDM / Admin OPD | Riwayat Penilaian | Sementara nonaktif; tidak ditampilkan sebagai menu/halaman yang dapat dibuka. |
| Semua pengguna | Profil Pribadi | Pengaturan data pribadi sesuai kebijakan yang berlaku. |
| Penilai | Tugas dan Form Penilaian | Form dinamis berdasarkan versi instrumen periode. |

### 10.6 Rancangan Model Data Target

Nama entitas/kolom bersifat konseptual dan perlu dipastikan pada desain migrasi.

| Entitas / perubahan | Isi utama | Aturan |
| --- | --- | --- |
| Unit kerja / OPD | Kode, nama, status | Satu entitas untuk perangkat daerah; terpisah dari subunit. |
| Subunit kerja | Unit kerja induk, kode, nama, status | Harus berada di satu OPD. `departments` lama dipetakan sebagai subunit DISKOMINFOSTANDI. |
| Akun dan penugasan pegawai | NIP, peran administratif, OPD, subunit, jenjang jabatan | NIP disimpan sebagai teks dan unik jika terisi; bio tidak menjadi bagian antarmuka profil target. Kewenangan Super Admin/Admin OPD terpisah dari hierarki penilaian. |
| Instrumen | Kode, nama, tujuan/petunjuk, status | Template yang dapat dipakai pada OPD yang ditetapkan. |
| Versi instrumen | Instrumen induk, nomor versi, skala, kategori, status | Konfigurasi yang diterbitkan dan dipertahankan untuk periode. |
| Pertanyaan versi | ID, teks, urutan, petunjuk/aspek | Mengacu ke versi; jumlahnya dinamis. |
| Periode | OPD, versi instrumen, jadwal, peserta, status | Tidak mencampur peserta OPD berbeda. |
| Tugas dan laporan | Periode, konteks OPD/subunit, penilai, target, snapshot nama/bidang/jenjang jabatan | Kepemilikan OPD dan konteks filter historis tetap jelas. |
| Jawaban / rincian skor | Laporan, pertanyaan versi, nilai | Validasi mengikuti konfigurasi versi, bukan batas tetap 1-10. |
| Versi aturan perhitungan | Rumus/bobot/kategori yang disetujui dan keterkaitan periode | Diperlukan saat aturan resmi diterapkan agar hasil lama dapat direproduksi. |

### FR-18. Migrasi Baseline ke Rancangan Multi-OPD

1. Membuat DISKOMINFOSTANDI sebagai unit kerja awal dan memetakan empat bidang yang sudah ada menjadi subunitnya.
2. Mengaitkan akun, periode, tugas, dan laporan lama dengan unit kerja tersebut, tanpa mengubah ID dan nilai historis.
3. Mencatat 10 aspek/skala 1-10 lama sebagai versi instrumen awal. Jika versi konfigurasi historis belum tersimpan, salinan awal bersumber dari konfigurasi baseline saat migrasi dan ditandai sebagai konteks arsip; sistem tidak mengarang versi sebelumnya. Skor lama tidak boleh diubah, dan salinan tersebut tidak boleh diganti oleh konfigurasi baru setelah migrasi.
4. Memetakan admin lama ke Admin OPD DISKOMINFOSTANDI dengan hak monitoring setelah migrasi peran dilaksanakan.
5. Menyiapkan akun BKPSDM tersendiri berdasarkan penetapan pengelola; nama akun lama yang pernah memakai istilah Super Admin tidak otomatis memberikan hak BKPSDM.
6. Mempertahankan arsip awal dan logo Diskominfo. Migrasi tidak membuka periode baru atau menerbitkan instrumen baru tanpa tindakan pengelola.
7. Menguji pembatasan akses dan penghitungan ulang berdasarkan versi sebelum rancangan target digunakan pada OPD lain.

### FR-19. Landing Page Publik

Landing page menjadi halaman awal pada alamat `/` dan dapat dibuka tanpa login. Halaman ini memperkenalkan sistem serta menyediakan akses yang jelas ke autentikasi bagi BKPSDM, Admin OPD, dan penilai.

**Susunan konten**

| Bagian | Konten / perilaku |
| --- | --- |
| Navigasi atas | Nama sistem dan tombol **Login** di sisi kanan pada desktop, dengan susunan yang sesuai pada ponsel. |
| Judul utama | **Sistem Penilaian Perilaku Pegawai**, tampil jelas pada bagian utama halaman. |
| Paragraf pengantar | Penjelasan singkat mengenai tujuan sistem, pengelolaan oleh BKPSDM, serta penggunaan di perangkat daerah. |
| Tombol utama | **Masuk ke Sistem**, ditempatkan setelah paragraf pengantar. |

Contoh paragraf pengantar yang menjadi acuan penulisan:

> Sistem Penilaian Perilaku Pegawai membantu pelaksanaan evaluasi perilaku kerja secara terstruktur di lingkungan perangkat daerah. Dikelola oleh BKPSDM, sistem ini mendukung pengisian penilaian, pemantauan pelaksanaan, dan penyajian hasil sebagai bahan pengembangan pegawai.

Ketentuan:

1. Tombol **Login** pada navigasi atas dan **Masuk ke Sistem** pada bagian utama sama-sama mengarah ke `/login`. Perbedaan label tidak membentuk alur autentikasi yang berbeda.
2. Setelah autentikasi berhasil, pengguna memperoleh dashboard dan hak akses sesuai perannya.
3. Bagi pengguna yang sudah login, tombol navigasi menjadi **Dashboard** dan tombol utama menjadi **Buka Dashboard**, dengan tujuan dashboard pengguna tersebut.
4. Landing page hanya menampilkan pengantar umum. Nama pegawai, skor, instrumen internal, statistik OPD, dan laporan tidak ditampilkan kepada publik.
5. Landing page tidak memakai sidebar aplikasi internal. Judul, paragraf, dan tombol utama disusun sebagai bagian halaman yang terbuka, bukan di dalam kartu formulir login.
6. Tampilan bersifat institusional, ringkas, dan responsif. Judul serta tombol mudah ditemukan pada desktop maupun ponsel; teks dapat membungkus tanpa tumpang tindih dan tombol dapat diakses melalui keyboard.
7. Halaman login tetap menjadi halaman terpisah untuk memasukkan email dan password. Landing page tidak menyediakan pendaftaran akun publik.

Status: tersedia pada route publik `/`; foto gedung bersumber dari situs Pemerintah Kota Bekasi dengan atribusi.

### FR-20. Impor Data Pegawai dari Excel

Manajemen pegawai menyediakan **input manual** dan **impor Excel** sebagai dua alternatif pemasukan data. Sesuai matriks hak akses target, impor dilakukan oleh Super Admin BKPSDM; Admin OPD tetap hanya monitoring.

Alur impor:

1. Pengelola memilih OPD tujuan dan mengunduh template Excel yang disediakan sistem.
2. Pengelola mengisi template dan mengunggah file `.xlsx` melalui tindakan **Impor Excel** pada manajemen pegawai.
3. Sistem memvalidasi struktur file dan menampilkan pratinjau baris, pemetaan data, serta kesalahan yang ditemukan.
4. Pengelola memilih mode **Tambah Pegawai Baru** atau **Perbarui Pegawai yang Ada**, lalu meninjau hasil validasi.
5. Setelah semua baris valid, pengelola mengonfirmasi impor. Unggah atau pratinjau saja belum mengubah data.
6. Sistem menampilkan jumlah baris diproses, data ditambahkan/diperbarui, serta ringkasan hasil. Jika ada kegagalan penyimpanan, perubahan batch dibatalkan.

Kolom template awal:

| Kolom | Ketentuan |
| --- | --- |
| Nama pegawai | Wajib; mengikuti batas panjang nama pada manajemen pegawai. |
| NIP | Diisi jika pegawai memiliki NIP; format teks dipertahankan dan nilai tidak boleh ganda. |
| Email | Wajib; menjadi identitas pencocokan akun pada impor, dengan aturan unik yang berlaku. |
| Kode OPD/unit kerja | Wajib; harus sesuai OPD tujuan yang dipilih. |
| Kode subunit/bidang | Wajib untuk jabatan yang memerlukan subunit; harus berada di OPD tersebut. |
| Level dinas | Wajib; Kadis, Kabid, atau Staff sesuai kategori master jabatan, bukan peran Super Admin/Admin OPD. |
| Status akun | Mengikuti nilai aktif/nonaktif yang ditetapkan pada template dan kebijakan aktivasi akun. |

Ketentuan integritas dan hak akses:

1. Sistem menerima format template resmi dan memvalidasi isi di server, bukan hanya ekstensi file. File rusak, header tidak sesuai, atau nilai tidak sah ditolak dengan pesan yang dapat ditindaklanjuti.
2. Pratinjau menunjukkan nomor baris dan kolom yang salah. Seluruh kesalahan harus diperbaiki sebelum konfirmasi; tidak ada penyimpanan sebagian tanpa pemberitahuan.
3. Email ganda dalam file ditolak. Pada mode tambah, email yang sudah terdaftar menjadi kesalahan; pada mode perbarui, akun yang tidak ditemukan menjadi kesalahan.
4. Akun pada OPD lain tidak dipindahkan atau diperbarui diam-diam melalui impor. Pemindahan OPD menggunakan alur pengelolaan keanggotaan tersendiri.
5. Kode OPD/subunit harus sudah terdaftar. Impor pegawai tidak otomatis membuat struktur organisasi baru.
6. Kolom hak Super Admin/Admin OPD, password, ID internal, dan data laporan tidak menjadi kolom yang dapat diubah melalui template pegawai.
7. Password akun yang sudah ada, laporan, tugas, dan snapshot historis tidak berubah oleh impor data pegawai.
8. Perubahan jabatan/subunit tetap mengikuti pembatasan peserta pada periode berstatus `open`; impor tidak melewati validasi pada input manual.
9. Akun baru hasil impor nonaktif dan ditandai memerlukan password awal. BKPSDM menetapkan password melalui manajemen pegawai sebelum akun dapat diaktifkan. Template tidak memuat password dalam teks biasa. Prosedur distribusi kredensial resmi tetap perlu dikonfirmasi.
10. Batas ukuran file dan jumlah baris per batch harus ditentukan pada desain implementasi serta ditampilkan di halaman unggah. Sistem tidak membaca formula atau makro sebagai perintah untuk dijalankan.
11. Email tetap menjadi kunci pencocokan mode impor pada rancangan ini; NIP divalidasi terhadap data yang sudah tersimpan. Konflik email dan NIP yang mengarah ke dua akun berbeda ditolak untuk ditinjau BKPSDM, bukan menggabungkan akun secara otomatis.

Status: tersedia untuk BKPSDM, dengan template, pratinjau, konfirmasi atomik, serta mode tambah atau perbarui berdasarkan email.

**Filter Manajemen Pegawai**

- Filter **Level Dinas / Jenjang Jabatan** menyediakan pilihan **Semua Jenjang**, **Kadis**, **Kabid**, dan **Staff**. Sebutan setara pada OPD lain dipetakan ke kategori jabatan yang sesuai.
- Filter jenjang dapat digabungkan dengan nama/email, OPD tujuan, bidang/subunit, serta status aktif/nonaktif yang sudah menjadi bagian dari pengelolaan akun.
- OPD dan jenjang jabatan merupakan filter terpisah. Bidang/subunit yang tersedia mengikuti OPD terpilih.
- Hasil manajemen pegawai menggunakan keanggotaan dan jabatan terkini. Perubahan filter mengembalikan pagination ke halaman pertama dan mempertahankan parameter saat berpindah halaman.
- Super Admin dapat mengelola hasil dalam cakupannya; penambahan filter atau impor tidak memberikan hak perubahan data kepada Admin OPD.

### FR-21. Monitoring dengan Pagination dan Pengelompokan Penilai

Monitoring menggunakan **satu baris utama per penilai**, dengan daftar **Pegawai yang Dinilai** berada di bawah baris tersebut dan dapat dibuka/tutup. Kontrol ini merupakan **expand/collapse di halaman**, bukan menu pilihan seperti filter `<select>`.

Susunan tampilan:

| Tingkat tampilan | Isi |
| --- | --- |
| Baris penilai | Nama penilai, OPD/subunit, level dinas, jumlah tugas, jumlah selesai/belum selesai, serta tombol panah untuk membuka rincian. |
| Rincian di bawah penilai | Daftar Pegawai yang Dinilai beserta status setiap tugas, penanda akun nonaktif, dan waktu pengingat terakhir jika ada. |
| Navigasi halaman | Pilihan jumlah baris utama, total penilai yang sesuai filter, rentang penilai yang tampil, serta halaman sebelumnya/berikutnya. |

Ketentuan pengelompokan:

1. Rincian penilai dalam keadaan tertutup secara default. Membuka satu penilai menampilkan targetnya di halaman yang sama tanpa membuka halaman baru.
2. Daftar anak tetap dapat menampilkan seluruh tugas penilai pada periode terpilih. Jika panjang, daftar memakai area gulir lokal agar tidak memperpanjang halaman utama secara berlebihan.
3. Setiap target tampil satu kali untuk pasangan/periode yang sama. Jumlah penilai pada halaman tidak boleh dihitung sebagai jumlah tugas.
4. Mengubah keadaan buka/tutup hanya mengubah tampilan dan tidak mengubah status penilaian atau data operasional.
5. Tombol rincian memiliki label aksesibel, keadaan buka/tutup yang jelas, dan dapat digunakan melalui keyboard. Susunan tetap dapat dipakai pada layar kecil.

Ketentuan pagination:

1. Pengguna memilih **10, 25, 50, atau 100 penilai per halaman**, dengan default 10. Label kontrol adalah **Penilai per halaman** agar satuannya jelas.
2. Pagination diterapkan pada kelompok penilai, bukan pada pasangan tugas. Rincian satu penilai tidak dipisahkan ke beberapa halaman utama.
3. Urutan default berdasarkan nama penilai dan ID sebagai pengikat urutan ketika nama sama, sehingga halaman konsisten.
4. Pilihan jumlah baris dan filter dipertahankan ketika berpindah halaman. Perubahan filter atau jumlah baris mengembalikan tampilan ke halaman pertama.
5. Total penilai dan rentang tampilan mengikuti filter. Keadaan tanpa hasil tetap menampilkan filter dan pesan kosong yang sesuai.
6. Pilihan jumlah baris diverifikasi pada server; parameter tidak boleh memaksa pemuatan data tak terbatas atau melewati batas akses OPD.

Ketentuan filter dan angka progres:

- Filter periode, pencarian nama, dan status tugas pada monitoring tetap tersedia.
- Filter **bidang/subunit** diterapkan pada bidang penilai untuk menentukan kelompok yang ditampilkan. Nama kontrol harus menyebut **Bidang Penilai** agar tidak tertukar dengan bidang target.
- Filter **Level Dinas Penilai / Jenjang Jabatan Penilai** menyediakan **Semua Jenjang**, **Kadis**, **Kabid**, dan **Staff**. Filter ini berlaku pada penilai yang menjadi baris kelompok, bukan jenjang pegawai yang dinilai.
- Filter bidang dan jenjang penilai menggunakan snapshot penugasan pada periode yang dipilih, sehingga pemindahan atau perubahan jabatan setelah penilaian tidak mengubah hasil monitoring historis. Arsip lama yang belum memiliki snapshot jenjang ditandai tidak tersedia, bukan dipetakan seolah-olah memiliki data historis lengkap.
- BKPSDM dapat memilih OPD sebelum memfilter subunitnya; Admin OPD tetap terkunci pada OPD sendiri.
- Jika filter status/pencarian target hanya cocok dengan sebagian tugas, penilai ditampilkan jika memiliki tugas yang sesuai dan rincian menampilkan target yang cocok. Jumlah target yang ditampilkan harus dibedakan dari total tugas penilai.
- Ringkasan progres periode/per bidang tetap menghitung tugas selesai dibanding seluruh tugas pada cakupan yang diberi label; bukan jumlah baris yang terlihat pada halaman pagination.
- Tugas akun nonaktif tetap tercatat dan dapat dikenali pada rincian. Hak Admin OPD tetap monitoring/read-only, termasuk ketika membuka rincian.

Status: kebutuhan target; monitoring baseline masih berupa daftar pasangan tugas tanpa pagination kelompok penilai.

### FR-22. Filter Pegawai dan Spider Chart Dinamis

Menu Visualisasi Penilaian menyediakan filter pegawai yang berlaku pada statistik dan grafik terkait. Filter ini memperluas pilihan pegawai pada bubble chart per pertanyaan yang sudah ada pada baseline, dengan cakupan konsisten untuk visualisasi individual.

Ketentuan filter dan statistik:

1. Pilihan pegawai dapat dicari berdasarkan nama dan, untuk pengguna yang berhak melihat NIP, berdasarkan NIP. Daftar mengikuti cakupan OPD, bidang, dan periode yang relevan.
2. BKPSDM dapat memilih OPD lalu pegawainya; Admin OPD hanya dapat memilih pegawai dalam OPD sendiri. Manipulasi ID pegawai tidak memberikan akses hasil OPD lain.
3. Memilih atau mengganti pegawai memperbarui statistik dan grafik individual berdasarkan filter yang sama. Judul/nama pegawai serta periode yang digunakan harus terlihat jelas.
4. Statistik individual sekurangnya memuat jumlah laporan valid, rata-rata pada skala instrumen, jumlah laporan rendah sesuai kategori yang berlaku, serta rekomendasi Ya/Tidak jika digunakan pada instrumen tersebut.
5. Statistik gabungan diberi label **Seluruh Pegawai**, sedangkan statistik individual memuat nama pegawai. Pemilihan individu tidak boleh meninggalkan angka gabungan seolah-olah merupakan nilai pegawai tersebut.
6. Selama pembaruan data, tampilan menyediakan keadaan memuat; kegagalan menampilkan pesan dan pilihan mencoba lagi tanpa mempertahankan angka pegawai lama sebagai hasil baru.
7. Pegawai tanpa laporan valid memiliki keadaan kosong. Skor tidak diisi dengan nol untuk membuat grafik terlihat lengkap.

Ketentuan spider chart:

- Spider chart/radar chart menampilkan profil rata-rata skor per pertanyaan/aspek untuk **satu pegawai pada satu periode**.
- Setiap sumbu mewakili pertanyaan/aspek dari versi instrumen periode. Titik pada sumbu menunjukkan rata-rata jawaban penilai valid untuk pertanyaan/aspek tersebut.
- Jumlah sumbu, label, dan batas minimum/maksimum mengikuti instrumen serta skala yang dipilih; tidak dikunci ke 10 pertanyaan atau skala 1-10.
- Nilai menggunakan skala asal. Normalisasi atau konversi hanya digunakan jika aturan resminya telah ditetapkan, dengan keterangan skala yang jelas.
- Interaksi pada titik menampilkan nama pertanyaan/aspek, rata-rata, dan jumlah jawaban valid. Tabel angka per pertanyaan tersedia sebagai pendamping grafik.
- Jika pilihan masih **Seluruh Pegawai**, spider chart meminta pemilihan satu pegawai dan tidak membuat profil individual dari data gabungan.
- Instrumen dengan kurang dari tiga pertanyaan menggunakan tabel atau grafik batang sebagai alternatif yang mudah dibaca, tanpa mengubah konfigurasi instrumen atau skor.
- Bubble chart yang sudah direncanakan tetap tersedia; spider chart melengkapi pembacaan karakteristik individual, bukan menjadi halaman riwayat antarperiode.

Status: tersedia. Filter pegawai memuat ulang statistik dan grafik untuk pegawai/periode yang sama; instrumen dengan kurang dari tiga pertanyaan memakai bar chart.

### FR-23. Profil dengan NIP dan Penghapusan Bio Singkat

Profil pegawai menambahkan kolom **NIP** dan menghapus kolom **Bio Singkat** dari formulir pengaturan maupun halaman profil yang ditampilkan.

Ketentuan:

1. NIP disimpan sebagai teks, bukan angka, agar formatnya tidak berubah saat penyimpanan atau impor Excel. Aturan panjang dan format resmi mengikuti ketentuan instansi.
2. NIP unik jika terisi. Akun demo/pegawai lama yang datanya belum lengkap tidak diberi NIP buatan; nilainya tetap belum tersedia sampai data resmi diisi.
3. Sebagai data identitas kepegawaian, NIP ditetapkan/diperbarui BKPSDM melalui manajemen pegawai atau impor. Pada profil pribadi NIP ditampilkan sebagai data identitas, bukan isian bebas pemilik akun.
4. NIP pada profil dapat dibaca oleh pemilik akun, BKPSDM, dan Admin OPD dalam cakupannya. Akses profil oleh penilai lain tetap mengikuti kebijakan profil; NIP tidak ditampilkan otomatis kepada penilai lain atau pengunjung publik.
5. Nama panggilan, nomor telepon, foto, email, dan password pribadi tetap mengikuti ketentuan profil yang berlaku. Penghapusan bio tidak mengubah pengaturan tersebut.
6. Formulir, validasi, halaman profil, dan template impor target tidak mengumpulkan/menampilkan bio. Data bio lama tidak dipindahkan atau digunakan sebagai NIP; penanganan kolom lama ditentukan saat migrasi.
7. Data NIP mengikuti pembatasan akses OPD. Penambahan NIP tidak mengubah kunci login berbasis email.

Status: tersedia. NIP dikelola BKPSDM melalui input manual atau impor; profil pribadi menampilkan NIP read-only. Bio lama tidak dihapus dari database, tetapi tidak digunakan pada antarmuka.

### FR-24. Penonaktifan Sementara Halaman Riwayat Penilaian

Halaman **Riwayat Penilaian** dinonaktifkan sementara pada tahap pengembangan target ini untuk semua peran, termasuk BKPSDM dan Admin OPD.

Ketentuan:

1. Menu sidebar, tautan dashboard, dan pintasan menuju halaman riwayat tidak ditampilkan.
2. Akses langsung ke URL halaman riwayat tidak melayani halaman/data riwayat; pengguna terautentikasi diarahkan ke dashboard dengan pesan bahwa fitur sementara belum tersedia. Menyembunyikan menu saja tidak memenuhi ketentuan penonaktifan.
3. Laporan, skor, periode, dan snapshot historis tetap disimpan. Penonaktifan halaman tidak menghapus atau menggabungkan data antarperiode.
4. Rekap, laporan individual, dan ekspor tetap dapat menggunakan filter periode yang diizinkan sesuai cakupan OPD. Penonaktifan halaman riwayat tidak menutup akses laporan arsip melalui fitur tersebut.
5. Spider chart FR-22 menampilkan aspek dalam satu periode dan tetap tersedia pada rancangan target; grafik perbandingan antarperiode pada halaman riwayat tidak diaktifkan pada tahap ini.
6. Pengaktifan kembali halaman riwayat memerlukan keputusan tahap berikutnya; tidak terjadi otomatis pada tanggal tertentu atau melalui pergantian peran akun.

Status: dinonaktifkan. Menu tidak ditampilkan dan URL langsung mengarahkan pengguna terautentikasi ke dashboard. Laporan serta filter periode pada monitoring/rekap tetap tersedia.

### 10.7 Kriteria Penerimaan Target

Kriteria berikut menjadi acuan pengujian implementasi. Tes otomatis berada pada `PrdImplementationTest`, `MultiOpdMigrationTest`, serta tes alur penilaian/profil/periode yang disesuaikan. Pemeriksaan browser mencakup desktop dan mobile.

| ID | Skenario | Hasil yang diharapkan |
| --- | --- | --- |
| AC-T01 | BKPSDM menambah DISKOMINFOSTANDI dan Disdik beserta subunit masing-masing | Struktur terpisah; subunit terhubung ke induk yang benar. |
| AC-T02 | Pegawai diberi subunit milik OPD lain | Penyimpanan ditolak. |
| AC-T03 | Admin OPD mencoba mengubah instrumen, skala, akun, struktur, atau status periode | Semua perubahan ditolak, termasuk permintaan langsung. |
| AC-T04 | Admin DISKOMINFOSTANDI mengganti ID/filter untuk membaca data Disdik | Halaman, pencarian, grafik, ekspor, profil/foto, dan data terkait tidak membocorkan OPD lain. |
| AC-T05 | BKPSDM menerapkan instrumen 5 pertanyaan dengan skala 1-5 | Form, validasi, grafik, rekap, dan ekspor mengikuti 5 pertanyaan/skala tersebut. |
| AC-T06 | Skala tidak sah atau jawaban di luar rentang/daftar pertanyaan versi | Konfigurasi/pengiriman ditolak. |
| AC-T07 | Instrumen atau skala diubah untuk periode berikutnya | Riwayat periode terdahulu tetap memakai versi, teks pertanyaan, dan skala asal. |
| AC-T08 | Dua OPD membuka periode pada waktu bersamaan | Diperbolehkan; pembatasan satu periode dibuka tetap berlaku di masing-masing OPD. |
| AC-T09 | Peserta atau form dicampur dengan OPD/versi lain | Penugasan/pengiriman ditolak tanpa laporan parsial. |
| AC-T10 | Rata-rata skala 1-5 ditampilkan sebelum rumus konversi resmi tersedia | Skala asal tampil jelas; tidak dikalikan 10 secara otomatis. |
| AC-T11 | Pegawai pindah OPD setelah memiliki laporan | Kepemilikan laporan historis tetap di OPD asal; akses mengikuti cakupan laporan/profil yang benar. |
| AC-T12 | Migrasi peran dan organisasi dijalankan | Data serta logo lama utuh; admin lama menjadi monitoring OPD dan akun BKPSDM ditetapkan tersendiri. |
| AC-T13 | Tamu membuka alamat utama `/` | Landing page tampil dengan judul, paragraf pengantar, tombol Login di navigasi atas, dan Masuk ke Sistem setelah paragraf; kedua tombol menuju `/login`. |
| AC-T14 | Pengguna yang sudah login membuka landing page | Tombol Dashboard/Buka Dashboard menuju dashboard sesuai peran, tanpa menampilkan data internal pada halaman publik. |
| AC-T15 | Landing page dibuka pada desktop dan ponsel atau dinavigasi dengan keyboard | Konten tidak tumpang tindih; judul dan tindakan utama mudah ditemukan serta dapat diakses. |
| AC-T16 | BKPSDM mengunggah template pegawai valid dan mengonfirmasi impor | Data ditambahkan/diperbarui sesuai mode dan OPD tujuan; ringkasan hasil tersedia. |
| AC-T17 | File memiliki email ganda, kode subunit salah, akun dari OPD lain, atau perubahan jabatan yang dilarang | Kesalahan ditunjukkan per baris/kolom; tidak ada perubahan sebagian atau pelampauan kewenangan. |
| AC-T18 | Admin OPD mencoba mengimpor pegawai | Halaman/tindakan impor tidak tersedia dan permintaan perubahan ditolak. |
| AC-T19 | Pengguna membuka rincian seorang penilai pada monitoring | Daftar Pegawai yang Dinilai tampil tepat di bawah penilai tersebut pada halaman yang sama; dapat ditutup kembali. |
| AC-T20 | Pengguna memilih 25 penilai per halaman dan berpindah halaman | Jumlah kelompok mengikuti pilihan; filter tetap; tugas satu penilai tidak terpecah di halaman utama. |
| AC-T21 | Filter bidang/level dinas/status mengurangi hasil | Kelompok dan rincian sesuai filter, pagination kembali ke halaman pertama, dan angka progres memakai cakupan yang jelas. |
| AC-T22 | Filter/pagination/expand diubah melalui URL atau pada layar kecil | Isolasi OPD tetap berlaku; navigasi dan rincian dapat digunakan tanpa tumpang tindih. |
| AC-T23 | Jenjang Kabid dipilih pada manajemen pegawai atau monitoring | Manajemen menampilkan Kabid berdasarkan data terkini; monitoring menampilkan kelompok penilai Kabid pada snapshot periode. Filter tetap dapat digabungkan dengan bidang/OPD/status. |
| AC-T24 | Pegawai dipilih/diganti pada visualisasi | Statistik dan grafik individual menggunakan pegawai/periode yang sama; data pegawai sebelumnya tidak muncul sebagai data baru. |
| AC-T25 | Spider chart dibuka untuk instrumen dengan jumlah pertanyaan/skala yang berbeda | Sumbu, label, dan rentang sesuai versi instrumen; rata-rata cocok dengan tabel pendamping. |
| AC-T26 | Pegawai belum memiliki laporan valid atau masih dipilih Seluruh Pegawai | Keadaan kosong/petunjuk pemilihan tampil; tidak ada profil individual atau skor nol buatan. |
| AC-T27 | NIP diisi melalui manajemen/impor atau profil dibuka | NIP tersimpan sebagai teks dan unik jika terisi; hak perubahan/baca diterapkan; bio tidak lagi tersedia pada antarmuka target. |
| AC-T28 | Pengguna mencoba menu atau URL Riwayat Penilaian | Menu/pintasan tidak tersedia dan akses langsung diarahkan ke dashboard; data historis serta rekap arsip tetap utuh. |

### 10.8 Detail Operasional Implementasi

| Bagian | Keputusan implementasi |
| --- | --- |
| Peran | Kode `super_admin` (level -1), `opd_admin` (0), `kadis` (1), `kabid` (2), `staff` (3). Administrasi tidak menjadi penilai. |
| OPD awal | DISKOMINFOSTANDI dengan empat subunit lama; OPD lain ditambahkan BKPSDM, tidak dibuat otomatis pada database utama. |
| Versi instrumen | `draft`, `published`, dan `retired`. Versi terbit/nonaktif terkunci. Penonaktifan menghalangi penerapan baru, tidak menghentikan periode terbuka atau menghapus laporan. |
| Cakupan instrumen | Global atau satu OPD. Cakupan tidak diubah setelah ada versi terbit; gunakan instrumen baru untuk cakupan berbeda. |
| Batas operasional | 1-100 pertanyaan; skor integer langkah 1, minimum >= -1000 dan maksimum <= 1000; minimum < maksimum. Ini batas implementasi, bukan ketentuan nilai resmi instansi. |
| Perhitungan | Bobot sama dan rata-rata mentah sesuai skala versi. Hanya versi awal mempertahankan konversi sementara x10 untuk kompatibilitas laporan lama; versi baru tanpa konversi otomatis. |
| Warna | Batas rendah/tinggi tersimpan pada versi. Versi awal: <6 merah, 6-<8 kuning, >=8 hijau. Eksplorasi tidak mengubah kategori versi. |
| Impor | Satu sheet `.xlsx`, maksimal 2 MB dan 500 baris data, tanpa formula. NIP berbentuk teks bila diisi. Semua baris divalidasi ulang sebelum satu transaksi penyimpanan. |
| Kredensial impor | Akun baru nonaktif dan wajib diberi password awal BKPSDM sebelum aktivasi; password tidak dimuat dalam template. |
| Pratinjau impor | Terikat sesi dan akun pengelola, berlaku 30 menit, token sekali pakai. Unggah ulang menggantikan pratinjau sebelumnya. |
| Monitoring | 10/25/50/100 penilai per halaman; rincian target inline. Statistik tidak terbatas halaman aktif. Jenjang/bidang memakai snapshot penilai. |
| Pembukaan kembali | Ditolak jika struktur atau kelayakan pasangan berubah; pengelola membuat periode baru. Snapshot historis yang belum diketahui tetap kosong. |
| Identitas | NIP digit 1-40 karakter, unik bila terisi dan tetap string. Panjang NIP resmi perlu dikonfirmasi. Bio lama dipertahankan tanpa akses UI. Logo Diskom tidak diubah. |
| Migrasi | Backup dibuat sebelum penerapan; identitas akun, hash password lama, ID/tanggal laporan, skor, aspek, dan berkas logo diverifikasi tetap utuh. |

## 11. Keputusan Instansi dan Pengembangan Berikutnya

Hak konfigurasi BKPSDM dan hak monitoring Admin OPD telah ditetapkan pada rancangan target. Tabel berikut merangkum kebijakan penilaian yang masih perlu dikonfirmasi serta detail implementasi yang perlu diputuskan sebelum pengembangan.

### 11.1 Keputusan yang Harus Dikonfirmasi

| Topik | Implementasi sementara | Keputusan yang diperlukan |
| --- | --- | --- |
| Rumus nilai | Rata-rata mentah dengan bobot sama; x10 hanya pada versi awal | Rumus resmi, konversi, serta bobot aspek dan kelompok penilai. |
| Hubungan penilaian | Matriks level/bidang pada bagian 3 | Persetujuan pasangan yang boleh menilai dan kebutuhan relasi atasan langsung. |
| Kelengkapan penilai | Semua laporan valid yang tersedia dihitung | Minimal penilai dan komposisi atasan/rekan/bawahan untuk hasil yang dapat digunakan. |
| Skala dan warna | Batas pertanyaan 6/8; eksplorasi laporan default 6 | Definisi setiap skor, kategori warna resmi, dan penyamaan indikator total laporan. |
| Rekomendasi jabatan | Pendapat Ya/Tidak dari penilai | Pihak yang memutuskan, kriteria keputusan, dan alur persetujuan. |
| Periode | Jadwal manual BKPSDM, tanggal WIB, satu periode terbuka per OPD | Frekuensi, tenggat, dan kebijakan keterlambatan. |
| Kerahasiaan | Admin melihat identitas penilai | Kebijakan anonimitas dan siapa yang boleh melihat hasil. |
| Pengelolaan data | Riwayat dipertahankan | Retensi, backup, pemulihan, dan kewenangan koreksi laporan. |
| Penerapan instrumen | BKPSDM dapat menetapkan instrumen per OPD/periode | Instrumen mana yang seragam lintas OPD dan mana yang khusus; kewajiban rekomendasi jabatan pada masing-masing instrumen. |
| Skala dinamis | Minimum/maksimum ditetapkan BKPSDM; rancangan awal memakai langkah 1 | Label makna skor, kebutuhan nilai desimal, aturan konversi, dan dasar perbandingan rentang berbeda. |
| Operasional pusat | BKPSDM mengelola akun, peserta, periode, dan pengingat; Admin OPD hanya monitoring | Tata kerja pengajuan kebutuhan OPD kepada BKPSDM, termasuk penetapan pengelola BKPSDM pertama. |
| Impor pegawai | `.xlsx`, 2 MB/500 baris, pratinjau dan konfirmasi BKPSDM; akun baru nonaktif | Prosedur resmi distribusi password awal dan persetujuan batas operasional. |
| NIP | Kolom identitas teks, unik jika terisi, dikelola BKPSDM | Format resmi, kewajiban pengisian untuk tiap jenis pegawai, serta penanganan bio lama saat migrasi. |

### 11.2 Status Cakupan dan Backlog

Kebutuhan pada bagian 10 merupakan cakupan target yang sudah diminta. Backlog di bawah mencantumkan keterkaitannya dan usulan tambahan; status usulan tidak mengurangi kewajiban pengembangan yang telah ditetapkan pada bagian 10.

| Usulan | Tujuan | Status |
| --- | --- | --- |
| Filter pegawai dan spider chart dinamis | Statistik dan rata-rata per aspek dalam satu periode. | Diimplementasikan, FR-22. |
| NIP pada profil dan penghapusan bio | Identitas kepegawaian serta privasi profil. | Diimplementasikan, FR-23. |
| Penonaktifan halaman riwayat | Menunda perbandingan antarperiode tanpa menghapus laporan. | Diimplementasikan, FR-24. |
| Impor Excel dan filter manajemen pegawai | Pemasukan dan pencarian pegawai. | Diimplementasikan, FR-20. |
| Pagination dan grouping monitoring | Jumlah penilai per halaman dan rincian target. | Diimplementasikan, FR-21. |
| Landing page publik | Pengantar dan akses login. | Diimplementasikan, FR-19. |
| Warna laporan mengikuti skala versi | Menyelaraskan indikator laporan dengan kategori versi instrumen. | Diimplementasikan; batas resmi tetap menunggu instansi. |
| BKPSDM dan monitoring Admin OPD | Pengelolaan pusat dan pembatasan pemantauan lokal. | Diimplementasikan, bagian 10.2. |
| Unit/subunit dan isolasi OPD | Penggunaan lintas perangkat daerah. | Diimplementasikan, FR-13 dan FR-17. |
| Instrumen, skala, dan versi per periode | Konfigurasi historis yang tetap utuh. | Diimplementasikan, FR-14 sampai FR-16. |
| Peninjauan pembukaan kembali | Menjaga snapshot tugas saat struktur berubah. | Diimplementasikan; struktur berubah memerlukan periode baru. |
| Tindak lanjut pembinaan | Menyimpan catatan pembahasan, target perbaikan, penanggung jawab, dan tenggat. | Usulan pengembangan. |
| Log aktivitas administratif | Menelusuri perubahan akun, periode, serta tindakan administratif penting. | Usulan pengembangan. |
| Atasan langsung | Memperluas hubungan kepegawaian bila dibutuhkan. | Usulan tambahan; NIP sudah menjadi kebutuhan FR-23. |
| Lupa password dan notifikasi eksternal | Mendukung pemulihan akun serta pengingat di luar dashboard. | Belum tersedia. |
| Ekspor XLSX/PDF langsung dan logo pada cetakan | Menambah format serta identitas visual laporan. | Usulan pengembangan. |
| Portal hasil pribadi atau laporan anonim | Membuka hasil kepada pihak yang disetujui instansi. | Menunggu kebijakan akses/kerahasiaan. |

FR-13 sampai FR-24 telah diterapkan. Usulan tambahan seperti pembinaan, audit log, atasan langsung, pemulihan password, notifikasi eksternal, serta ekspor XLSX/PDF langsung tetap di luar implementasi tahap ini. Konfirmasi instansi diperlukan sebelum menerapkan rumus/kategori resmi.

## 12. Catatan Revisi

Versi 1.1 menyesuaikan dokumen awal dengan kode saat ini: memisahkan empat peran, merinci aturan hubungan penilaian, memperbaiki status periode, mengoreksi klaim NIP/atasan langsung/pengelolaan bidang/custom logo, menjelaskan rumus sementara serta bentuk ekspor, dan menambahkan privasi, arsip, model data, kriteria penerimaan, serta backlog.

Versi 2.0 menambahkan rancangan Super Admin BKPSDM, Admin OPD yang hanya monitoring, hierarki unit/subunit kerja, instrumen dan skala dinamis, penerapan per OPD/periode, isolasi data, versi historis, serta kriteria penerimaan migrasi. Bagian baseline tetap dipertahankan agar kebutuhan target tidak dianggap sudah tersedia dalam aplikasi.

Versi 2.1 menambahkan landing page publik dengan judul sistem, paragraf pengantar singkat, tombol Login pada navigasi atas, serta Masuk ke Sistem pada bagian utama. Dokumen juga mencatat alur bagi pengguna yang sudah login, batas informasi publik, dan kriteria penerimaan tampilan responsif.

Versi 2.2 menambahkan alternatif impor Excel pegawai, filter level dinas (Kadis/Kabid/Staff), pilihan jumlah penilai per halaman, pengelompokan monitoring per penilai dengan rincian target di halaman, serta filter bidang dan kriteria penerimaan terkait. Monitoring historis menggunakan snapshot jenjang penilai. Seluruh tambahan tetap merupakan kebutuhan target pada PRD.

Versi 2.3 menambahkan filter pegawai dan spider chart dengan statistik dinamis, kolom NIP serta penghapusan bio dari profil, dan penonaktifan sementara halaman Riwayat Penilaian. Hak akses target, model data, template impor, peta halaman, dan kriteria penerimaan diselaraskan. Laporan historis tetap dipertahankan; perubahan masih berupa kebutuhan PRD.

Versi 3.0 mencatat implementasi kebutuhan bagian 10, migrasi aman data lama, pemisahan akses BKPSDM/Admin OPD, versi instrumen terkunci dan skala dinamis, landing page, impor Excel, pengelompokan monitoring, visualisasi pegawai, serta profil NIP. Batas operasional dan provisioning akun impor dicatat pada bagian 10.8. Bagian baseline tetap sebagai rekaman historis; kebijakan resmi instansi dan usulan tambahan tetap menunggu tahap berikutnya.
